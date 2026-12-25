<?php
declare(strict_types=1);

const CRON_FILE_INC = true;

if (PHP_SAPI === 'cli' && ($argc ?? 1) > 1) {
    parse_str(implode('&', array_slice($argv, 1)), $params);
    $cron   = is_string($params['cron'] ?? null) ? $params['cron'] : null;
    $code   = is_string($params['code'] ?? null) ? $params['code'] : null;
    $is_cli = true;
} else {
    $cron   = array_key_exists('cron', $_GET) && in_array($_GET['cron'], CronHandler::$crons) ? $_GET['cron'] : null;
    $code   = array_key_exists('code', $_GET) && is_string($_GET['code']) && ctype_alnum($_GET['code']) ? $_GET['code'] : null;
    $is_cli = false;
}
global $db, $_CONFIG, $set;
if (empty($db)) {
    require_once dirname(__DIR__) . '/globals_nonauth.php';
}
if ((!defined('CRON_OVERRIDE') || CRON_OVERRIDE !== true) && ($code === null || !hash_equals((string)$_CONFIG['code'], $code))) {
    echo 'Access denied';
    exit;
}
spl_autoload_register(static function ($class) {
    $file = __DIR__ . '/classes/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

/**
 *
 */
class CronHandler
{
    public static array $crons = ['minute-1', 'minute-5', 'hour-1', 'day-1'];
    /** How long each cron's turn lasts, in seconds. */
    public const TURNS = ['minute-1' => 60, 'minute-5' => 300, 'hour-1' => 3600, 'day-1' => 86400];
    /**
     * Players changed by one statement. The big updates walk the table in ranges of this many rather than in one go,
     * so a player pressing a button waits for a thousand rows at most, not for the whole game.
     */
    protected const BATCH = 1000;
    /**
     * How often a day's job may be stopped by the host with nothing saved, before that counts as going wrong. `tries` begins this far
     * below nothing: a few pages cut off one after another must not cost everybody a day's wages.
     */
    protected const CUTS = 20;
    public static array $cronStats = [];
    protected static string $cron;
    protected static ?self $inst = null;
    public array $lastRuns = [];
    protected int $pendingIncrements = 0;
    protected ?database $db = null;
    protected array $settings = [];
    protected bool $timerStarted = false;
    protected int $affectedRows = 0;
    /** The row of v4_cron_left being worked on, and which of its method's updates is next. */
    protected ?array $left = null;
    protected int $part = 0;

    /**
     * @param database|null $db
     */
    public function __construct(?database $db = null)
    {
        $this->setDb($db);
        $this->setSettings();
        $this->setLastRuns();
    }

    /**
     * @param database|null $db
     * @return void
     */
    private function setDb(?database $db): void
    {
        if (!empty($db) || empty($this->db)) {
            $this->db = $db;
        }
    }

    /**
     * @return void
     */
    private function setSettings(): void
    {
        if (empty($this->settings)) {
            $this->settings = get_site_settings();
        }
    }

    /**
     * @return void
     */
    private function setLastRuns(): void
    {
        foreach ($this->db->all('SELECT name, last_run FROM cron_times ORDER BY name') as $row) {
            $this->lastRuns[$row['name']] = $row['last_run'];
        }
    }

    /**
     * Take a cron's current turn. The turn is taken in one statement, before any work is done, so when two runs
     * arrive together (two page loads, or a crontab line entered twice) one gets it and the other does nothing.
     * The database's own clock decides, because last_run is written with it.
     * @param string $cron
     * @return bool Whether the turn was free. False also when the cron already ran in this minute (hour, day).
     */
    public static function claim(database $db, string $cron): bool
    {
        if (!isset(self::TURNS[$cron])) {
            return false;
        }
        $turn = self::TURNS[$cron];
        // five seconds' grace, for a crontab whose clock is a little ahead of the database's
        $now   = 'NOW() + INTERVAL 5 SECOND';
        $start = "DATE({$now}) + INTERVAL (TIME_TO_SEC({$now}) DIV {$turn}) * {$turn} SECOND";
        return $db->exec("UPDATE cron_times SET last_run = {$start} WHERE name = ? AND (last_run IS NULL OR last_run < {$start})", [$cron]) === 1;
    }

    /**
     * Take the day's turn and write down everything there is to do for it, together, so that none of it can be lost
     * when the host stops PHP in the middle. catchUp() does it.
     */
    public static function claimDay(database $db, int $days): bool
    {
        return $db->transaction(function () use ($db, $days): bool {
            if (!self::claim($db, 'day-1')) {
                return false;
            }
            foreach (CronOneDay::JOBS as $method) {
                $db->insert('v4_cron_left', ['method' => $method, 'n' => max(1, $days), 'day' => career_day(), 'tries' => -self::CUTS]);
            }
            return true;
        });
    }

    /**
     * Do what is left of the day's jobs, one request at a time. A job goes when it is finished. One that was cut short goes on
     * from the last players it had seen to, and one that went wrong is tried again a minute later, three times in all. One the host has
     * stopped again and again in the same place is let go in the end too (CUTS), or it would keep the rest from ever being done.
     */
    public static function catchUp(database $db): void
    {
        if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_cronleft_', LEFT(MD5(DATABASE()), 16)), 0)") !== 1) {
            return;
        }
        try {
            self::$cron = 'day-1';
            $day = CronOneDay::getInstance($db);
            $day->generateCronStats();
            $day->startTimer();
            foreach ($db->all('SELECT * FROM v4_cron_left WHERE due <= UNIX_TIMESTAMP() ORDER BY id') as $row) {
                if ($db->value('SELECT 1 FROM v4_cron_left WHERE id = ? AND due <= UNIX_TIMESTAMP()', [$row['id']]) !== null) {       // one before it may have put it off
                    $day->finish($row);
                }
            }
            $day->endTimer();
        } finally {
            $db->run("DO RELEASE_LOCK(CONCAT('mcc_cronleft_', LEFT(MD5(DATABASE()), 16)))");
        }
    }

    private function finish(array $row): void
    {
        $id     = (int)$row['id'];
        $method = (string)$row['method'];
        $done   = fn (): int => $this->db->exec('DELETE FROM v4_cron_left WHERE id = ?', [$id]);
        if ((int)$row['tries'] >= 3 || !in_array($method, CronOneDay::JOBS, true)) {
            $done();
            $this->logError($method, 'Given up after three tries.');
            return;
        }
        $this->db->exec('UPDATE v4_cron_left SET tries = tries + 1 WHERE id = ?', [$id]);
        $this->left = $row;
        $this->part = 0;
        $this->pendingIncrements = max(1, (int)$row['n']);
        try {
            if (in_array($method, CronOneDay::WHOLE, true)) {
                $this->db->transaction(function () use ($method, $done): void {
                    $this->$method();
                    $done();
                });
            } else {
                $this->$method();
                $done();
            }
        } catch (Throwable $e) {
            $this->logError($method, $e->getMessage());
            $this->db->exec('UPDATE v4_cron_left SET due = UNIX_TIMESTAMP() + 60, tries = GREATEST(tries, 1) WHERE id = ?', [$id]);
            if ($method === 'updateDailyTicks') {
                $this->db->exec('UPDATE v4_cron_left SET due = UNIX_TIMESTAMP() + 60 WHERE id > ? AND method IN (?, ?)', [$id, ...CronOneDay::AFTER_TICKS]);
            }
        } finally {
            $this->left = null;
        }
    }

    /** How far this job has got, saved with the work itself: call it inside the same transaction. */
    protected function upTo(int $part, int $userid): void
    {
        if ($this->left !== null) {
            $this->db->exec('UPDATE v4_cron_left SET part = ?, upto = ?, tries = ? WHERE id = ?', [$part, $userid, -self::CUTS, (int)$this->left['id']]);
        }
    }

    /** The last player this part of the job has seen to already, or null when all of it is done. */
    protected function doneTo(int $part): ?int
    {
        return match (true) {
            $this->left === null || $part > (int)$this->left['part'] => 0,
            $part < (int)$this->left['part'] => null,
            default => (int)$this->left['upto'],
        };
    }

    /**
     * Run an UPDATE over the players a range at a time. {range} in the statement stands for the range of ids.
     * @param string $sql
     * @param array $params The values for the statement's other placeholders, all of which come before {range}
     * @param string $column The id column to walk by, as the statement names it
     * @return void
     */
    protected function updateInBatches(string $sql, array $params = [], string $column = 'userid'): void
    {
        $sql  = str_replace('{range}', "{$column} BETWEEN ? AND ?", $sql);
        $part = $this->part++;
        $done = $this->doneTo($part);
        if ($done === null) {
            return;
        }
        foreach ($this->playerRanges($done + 1) as [$from, $to]) {
            $this->affectedRows += $this->left === null ? $this->db->exec($sql, [...$params, $from, $to]) : $this->db->transaction(function () use ($sql, $params, $from, $to, $part): int {
                $n = $this->db->exec($sql, [...$params, $from, $to]);
                $this->upTo($part, $to);
                return $n;
            });
        }
    }

    /**
     * The players' ids from $first on, cut into ranges of BATCH players, as [first, last] pairs. Looked up once for a run, which may have
     * five jobs that ask: whoever joins in the meantime is new, and has nothing to catch up on.
     * @return Generator
     */
    protected function playerRanges(int $first = 1): Generator
    {
        static $ranges = [], $read = 0.0;
        if (microtime(true) - $read > 20) {
            $ranges = iterator_to_array($this->lookUpRanges(), false);
            $read   = microtime(true);
        }
        foreach ($ranges as [$from, $to]) {
            if ($to >= $first) {
                yield [max($from, $first), $to];
            }
        }
    }

    private function lookUpRanges(): Generator
    {
        $from = (int)$this->db->value('SELECT MIN(userid) FROM users', [], 0);
        $end  = (int)$this->db->value('SELECT MAX(userid) FROM users', [], -1);
        while ($from <= $end) {
            $next = (int)$this->db->value('SELECT userid FROM users WHERE userid >= ? ORDER BY userid LIMIT 1 OFFSET ' . self::BATCH, [$from], $end + 1);
            yield [$from, $next - 1];
            $from = $next;
        }
    }

    /**
     * @param string $cron
     * @param int $increments
     * @return void
     */
    public function run(string $cron, int $increments): void
    {
        self::$cron              = $cron;
        $this->pendingIncrements = $increments;
        if (!in_array(self::$cron, self::$crons, true)) {
            return;
        }
        $this->generateCronStats();
        if (!defined('SILENT_CRONS') || SILENT_CRONS !== true) {
            echo PHP_EOL . 'Beginning: ' . $cron . PHP_EOL;
        }
        try {
            $op = match (self::$cron) {
                'minute-1' => CronOneMinute::getInstance($this->db),
                'minute-5' => CronFiveMinute::getInstance($this->db),
                'minute-60', 'hour-1' => CronOneHour::getInstance($this->db),
                'hour-24', 'day-1' => CronOneDay::getInstance($this->db),
                default => throw new RuntimeException('Invalid cron ID'),
            };
            $op->doFullRun($increments);
            $runtime = CronHandler::$cronStats[self::$cron]['end_mil'] - CronHandler::$cronStats[self::$cron]['start_mil'];
            if (!defined('SILENT_CRONS') || SILENT_CRONS !== true) {
                echo 'Complete: ' . self::$cron . ' in ' . number_format($runtime, 5) . 's' . PHP_EOL;
            }
        } catch (Exception|Throwable $e) {
            if (!defined('SILENT_CRONS') || SILENT_CRONS !== true) {
                echo $e->getMessage() . PHP_EOL . 'Fail: ' . self::$cron . PHP_EOL;
            }
        }
    }

    /**
     * @return void
     */
    private function generateCronStats(): void
    {
        $default_stat                 = '1970-01-01 00:00:01.000';
        self::$cronStats[self::$cron] = [
            'start' => $default_stat,
            'end' => $default_stat,
        ];
    }

    /**
     * @return self|null
     */
    public static function getInstance(?database $db): ?self
    {
        if (self::$inst === null) {
            self::$inst = new self($db);
        }
        return self::$inst;
    }

    /**
     * @return void
     */
    protected function updateAffectedRowCnt(): void
    {
        $this->affectedRows += max(0, (int)$this->db->prepared_affected);
    }

    /**
     * @param array $methods
     * @param CronOneMinute|CronFiveMinute|CronOneHour|CronOneDay $class
     * @return void
     * @throws Throwable
     */
    protected function doFullRunActual(array $methods, CronOneMinute|CronFiveMinute|CronOneHour|CronOneDay $class): void
    {
        if (empty($methods)) {
            return;
        }
        $this->startTimer();
        foreach ($methods as $method) {
            try {
                ($class::getInstance($this->db))->$method();
                if (!defined('SILENT_CRONS') || SILENT_CRONS !== true) {
                    echo 'Running: ' . $class->getClassName() . ': ' . $method . PHP_EOL;
                }
            } catch (Exception|Throwable $e) {
                $this->logError($method, $e->getMessage());
            }
        }
        $this->endTimer();
    }

    /**
     * @return void
     * @throws Exception
     */
    protected function startTimer(): void
    {
        if ($this->timerStarted !== true) {
            self::$cronStats[self::$cron]['start']     = $this->getTimestamp();
            self::$cronStats[self::$cron]['start_mil'] = microtime(true);
        }
        $this->timerStarted = true;
    }

    /**
     * @return string
     * @throws Exception
     */
    private function getTimestamp(): string
    {
        return (string)$this->db->value('SELECT NOW(3)');
    }

    /**
     * @param string $section
     * @param string|null $message
     * @return void
     * @throws Exception
     */
    protected function logError(string $section, ?string $message = null): void
    {
        $this->db->insert('logs_cron_fails', [
            'cron' => self::$cron, 'method' => $section, 'message' => $message,
            'time_started' => self::$cronStats[self::$cron]['start'], 'time_finished' => $this->getTimestamp(),
        ]);
    }

    /**
     * @return void
     * @throws Throwable
     */
    protected function endTimer(): void
    {
        if ($this->timerStarted === true) {
            self::$cronStats[self::$cron]['end']     = $this->getTimestamp();
            self::$cronStats[self::$cron]['end_mil'] = microtime(true);
            $this->logCronRuntime();
        }
        $this->timerStarted = false;
    }

    /**
     * @return void
     * @throws Throwable
     */
    private function logCronRuntime(): void
    {
        // last_run is not touched here: it was moved when the turn was taken. v2 wrote it again at the end, so a run
        // that finished after the next turn had begun marked that turn as done and it was skipped.
        $this->db->insert('logs_cron_runtimes', [
            'cron' => self::$cron,
            'time_started' => self::$cronStats[self::$cron]['start'],
            'time_finished' => self::$cronStats[self::$cron]['end'],
            'updated_cnt' => $this->affectedRows,
        ]);
        $this->affectedRows = 0;
    }
}

if ($is_cli && schema_behind()) {
    schema_upgrade();       // the crontab may be the first to call after an upgrade, before any page has
}
if (!$is_cli && !defined('CRON_OVERRIDE')) {
    http_response_code(410);
    echo "Nothing was done. Fetch clock.php with the same code instead, once a minute: it does all four jobs, and the rest of the city.\n";
}
if ($cron !== null && $is_cli) {
    backstage(function () use ($db, $cron): void {
        if ($cron === 'day-1') {
            CronHandler::claimDay($db, 1);
        } elseif (CronHandler::claim($db, $cron)) {
            (CronHandler::getInstance($db))->run($cron, 1);
        }
        // any of the four lines takes up what is left of the day: with them alone it would wait until tomorrow
        if ($db->value('SELECT 1 FROM v4_cron_left WHERE due <= UNIX_TIMESTAMP() LIMIT 1') !== null) {
            CronHandler::catchUp($db);
        }
    });
}
