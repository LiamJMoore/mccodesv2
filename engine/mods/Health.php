<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/Questions.php';

/**
 * How the game itself is doing, for staff_health.php: timed jobs, faults, slow pages, table sizes, backups, and what
 * to do about each thing that is not right.
 *
 * Three things are written down as the game runs: a fault, when a page breaks (lib/basic_error_handler.php), a page that took longer than
 * MCC_HEALTH_SLOW, and of one page in a few what it asked of the database (engine/Questions.php), once it has been sent where PHP can do that.
 */
const MCC_HEALTH_SLOW = 1.0;               // seconds before a page is written down as slow
const MCC_HEALTH_KEEP = 30;                // days a fault or a slow page is remembered after it was last seen
const MCC_HEALTH_JOB_LOG = 30;             // days of the timed jobs' own log worth keeping
const MCC_HEALTH_BACKUP_OLD = 2;           // days before the newest backup is too old
const MCC_HEALTH_BIG_TABLE = 500 * 1048576;
const MCC_HEALTH_JOBS = ['minute-1' => ['Every minute', 60], 'minute-5' => ['Every five minutes', 300], 'hour-1' => ['Every hour', 3600], 'day-1' => ['Every day', 86400]];
/** What the first page load after a certain moment does: setting => [name, how to read it]. */
const MCC_HEALTH_CHORES = ['engine_snapshot_day' => ['Daily totals for the dashboard', 'day'], 'engine_lotto_day' => ['Lottery draw', 'day'], 'engine_turf_week' => ['Territory pay', 'week'], 'engine_hall_week' => ['City Hall elections', 'week'],
    'engine_stock_tick' => ['Stock prices', 'time']];

/** After the page has been sent: if it was slow, write it down, and of some what they asked of the database. */
function health_time(): void
{
    $took = microtime(true) - (float)($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true));
    $db   = $GLOBALS['db'] ?? null;
    if (!defined('MCC_CITY_CLOCK') && questions_turn()) {
        // whatever else waits for the end of the page (a round of the residents, say) asks questions too: registered now, this comes after all of it
        register_shutdown_function(static function () use ($db): void {
            clock_finish();
            questions_note($db->connection_id ?? null, ui_here() === 'live.php' ? 'live' : 'page');
        });
    }
    if ($took < MCC_HEALTH_SLOW || !is_object($db) || !(($db->connection_id ?? null) instanceof mysqli)) {
        return;
    }
    set_error_handler(static fn (): bool => true);
    try {
        $st = $db->connection_id->prepare('INSERT INTO `v4_slow` (`page`, `times`, `total_ms`, `worst_ms`, `queries`, `last_at`) VALUES (?, 1, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE `times` = `times` + 1, `total_ms` = `total_ms` + VALUES(`total_ms`), `queries` = IF(VALUES(`worst_ms`) > `worst_ms`, VALUES(`queries`), `queries`), `worst_ms` = GREATEST(`worst_ms`, VALUES(`worst_ms`)), `last_at` = VALUES(`last_at`)');
        $page = substr(ui_here(), 0, 60);
        $ms   = (int)round($took * 1000);
        $n    = (int)$db->num_queries;
        $now  = time();
        $st->bind_param('siiii', $page, $ms, $ms, $n, $now);
        $st->execute();
    } catch (Throwable) {
        // the page is out; a note about it is not worth breaking anything for
    }
    restore_error_handler();
}

/** Forget faults and slow pages nobody has met for a month. */
function health_forget(): void
{
    global $db;
    $old = time() - MCC_HEALTH_KEEP * 86400;
    $db->exec('DELETE FROM `v4_faults` WHERE `last_at` < ?', [$old]);
    $db->exec('DELETE FROM `v4_slow` WHERE `last_at` < ?', [$old]);
    questions_forget();
}

function questions_forget(): void
{
    $GLOBALS['db']->exec('DELETE FROM `v4_questions` WHERE `hour` < ?', [intdiv(time(), 3600) - MCC_QUESTIONS_HOURS]);
}

/** What the host allows in an hour: 0 for no limit, null when the database will not say. */
function questions_limit(): ?int
{
    global $db;
    foreach (['SHOW CREATE USER CURRENT_USER()', 'SHOW GRANTS'] as $ask) {        // the first is not for everybody on every server; MySQL leaves the limit out of the second
        try {
            $r = $db->connection_id->query($ask);
            $said = $r instanceof mysqli_result ? (string)($r->fetch_row()[0] ?? '') : '';
            if ($said !== '' && ($ask !== 'SHOW GRANTS' || questions_limit_in($said) > 0)) {
                return questions_limit_in($said);
            }
        } catch (Throwable) {
            // then the other
        }
    }
    return null;
}

/** The line on the health page about what the database is asked. $limit: as questions_limit() has it. */
function questions_health(?int $limit): array
{
    global $db;
    $hours = [];
    foreach ($db->all('SELECT `hour`, `kind`, `n` FROM `v4_questions` WHERE `hour` >= ?', [intdiv(time(), 3600) - MCC_QUESTIONS_HOURS]) as $r) {
        $hours[(int)$r['hour']][$r['kind']] = (int)$r['n'];
    }
    $what = 'Database questions';
    if (!$hours) {
        return ['ok', $what, 'None counted yet.' . ($limit > 0 ? ' Your host allows ' . number_format($limit) . ' an hour.' : ''), ''];
    }
    // not the busiest: these are estimates, and the highest of many is the one that is furthest out
    usort($hours, fn (array $x, array $y): int => array_sum($y) <=> array_sum($x));
    $top  = $hours[min(2, count($hours) - 1)];
    $most = array_sum($top);
    $says = 'About ' . number_format($most) . ' in a busy hour (the third busiest of the last two days): pages ' . number_format($top['page'] ?? 0) . ', open tabs asking for news ' . number_format($top['live'] ?? 0)
        . ', the city\'s clock ' . number_format($top['clock'] ?? 0) . '.';
    if ($limit === null) {
        return ['ok', $what, $says . ' The database will not say whether your host sets a limit.', 'Ask your host for max_questions, if pages are ever turned away as busy for the rest of an hour.'];
    }
    if ($limit === 0) {
        return ['ok', $what, $says . ' Your host sets no limit.', ''];
    }
    $part = (int)round($most * 100 / $limit);
    return [$part >= 80 ? 'bad' : ($part >= 50 ? 'warn' : 'ok'), $what, $says . ' That is ' . number_format($part) . '% of the ' . number_format($limit) . ' your host allows.',
        $part >= 50 ? 'Past the limit nobody gets a page until the hour is over. Ask your host to raise max_questions, or have fewer residents.' : ''];
}

/** The timed jobs: name, words, last_run, ago (seconds, by the database's clock), late, runs, slowest (whole seconds). */
function health_jobs(): array
{
    global $db;
    $took = [];
    foreach ($db->all('SELECT `cron`, COUNT(*) AS `n`, MAX(TIMESTAMPDIFF(SECOND, `time_started`, `time_finished`)) AS `slowest` FROM (SELECT `cron`, `time_started`, `time_finished` FROM `logs_cron_runtimes` ORDER BY `id` DESC LIMIT 2000) AS `r` GROUP BY `cron`') as $r) {
        $took[$r['cron']] = (int)$r['slowest'];
    }
    $out = [];
    foreach ($db->all('SELECT `name`, `last_run`, TIMESTAMPDIFF(SECOND, `last_run`, NOW()) AS `ago` FROM `cron_times` ORDER BY `id`') as $c) {
        [$words, $every] = MCC_HEALTH_JOBS[$c['name']] ?? [$c['name'], 0];
        $out[$c['name']] = ['words' => $words, 'last_run' => $c['last_run'], 'ago' => $c['last_run'] === null ? null : (int)$c['ago'],
            'late' => $every > 0 && ($c['last_run'] === null || (int)$c['ago'] > $every * 3), 'slowest' => $took[$c['name']] ?? null];
    }
    return $out;
}

/** The largest tables: name, bytes, rows (the database's own estimate). */
function health_tables(int $limit = 12): array
{
    global $db;
    return $db->all('SELECT `TABLE_NAME` AS `name`, COALESCE(`DATA_LENGTH` + `INDEX_LENGTH`, 0) AS `bytes`, COALESCE(`TABLE_ROWS`, 0) AS `rows` FROM `information_schema`.`TABLES`
        WHERE `TABLE_SCHEMA` = DATABASE() ORDER BY `bytes` DESC, `name` LIMIT ?', [$limit]);
}

/**
 * Whether backups are being made. The game cannot see what a host does, so it only knows if config.php names the
 * folder they land in: $_CONFIG['backup_dir'] = '/home/me/backups'; or if tools/backup.sh has made the folder it uses, beside the game's own.
 * Returns ['state' => 'ok', 'bad' or 'unknown', 'says' => ..., 'do' => ...].
 */
function health_backups(): array
{
    global $_CONFIG;
    $dir = (string)($_CONFIG['backup_dir'] ?? '');
    if ($dir === '' && @is_dir(dirname(__DIR__, 3) . '/backups')) {
        $dir = dirname(__DIR__, 3) . '/backups';
    }
    if ($dir === '') {
        return ['state' => 'unknown', 'says' => 'The game cannot tell whether anybody backs it up.',
            'do' => "Run tools/backup.sh every night from your host's Cron Jobs. If the copies land anywhere but a folder called backups beside the game's own, name it in config.php, as \$_CONFIG['backup_dir'] = '/path/to/backups'; and this page will watch it."];
    }
    if (!is_dir($dir) || !is_readable($dir)) {
        return ['state' => 'bad', 'says' => 'The backup folder named in config.php cannot be read.', 'do' => 'Check the path in config.php, and that the web server may read the folder. Some hosts also limit PHP to its own folder (open_basedir).'];
    }
    $newest = 0;
    $size   = 0;
    foreach (new DirectoryIterator($dir) as $f) {
        if ($f->isFile() && $f->getMTime() > $newest) {
            [$newest, $size] = [$f->getMTime(), (int)$f->getSize()];
        }
    }
    $root = realpath(dirname(__DIR__, 2));
    if ($root !== false && str_starts_with(realpath($dir) . '/', $root . '/')) {
        return ['state' => 'bad', 'says' => 'Backups are kept inside the game\'s own folder, where anybody can download them.', 'do' => 'Move them outside the folder the web server shows, and change backup_dir in config.php.'];
    }
    if ($newest === 0) {
        return ['state' => 'bad', 'says' => 'The backup folder is empty.', 'do' => 'Run the backup by hand once and read what it says.'];
    }
    if ($size < 1024) {
        return ['state' => 'bad', 'says' => 'The newest backup is all but empty (' . $size . ' bytes).', 'do' => 'Run the backup by hand once and read what it says. A wrong password makes a file like that.'];
    }
    $days = intdiv(time() - $newest, 86400);
    return $days >= MCC_HEALTH_BACKUP_OLD
        ? ['state' => 'bad', 'says' => "The newest backup is {$days} days old.", 'do' => 'Whatever makes them has stopped. Check its schedule, and whether the disk is full.']
        : ['state' => 'ok', 'says' => 'The newest backup was made ' . health_ago(time() - $newest) . ' (' . health_size($size) . '). Try restoring one now and then: a backup nobody has restored is a hope.', 'do' => ''];
}

function health_ago(int $s): string
{
    $s = max(0, $s);
    return match (true) {
        $s < 60 => 'just now',
        $s < 5400 => ($n = (int)round($s / 60)) . ($n === 1 ? ' minute' : ' minutes') . ' ago',
        $s < 129600 => ($n = (int)round($s / 3600)) . ($n === 1 ? ' hour' : ' hours') . ' ago',
        default => ($n = (int)round($s / 86400)) . ($n === 1 ? ' day' : ' days') . ' ago',
    };
}

function health_size(int|float $bytes): string
{
    return match (true) {
        $bytes >= 1073741824 => number_format($bytes / 1073741824, 1) . ' GB',
        $bytes >= 1048576 => number_format($bytes / 1048576, 1) . ' MB',
        default => number_format(max(1, $bytes / 1024)) . ' KB',
    };
}

/** Everything that is checked: [['state' => 'ok', 'warn', 'bad' or 'unknown', 'what', 'says', 'do'], ...], worst first. Plain text. */
function health_checks(array $jobs, array $tables): array
{
    global $db, $set;
    $out  = [];
    $add  = function (string $state, string $what, string $says, string $do = '') use (&$out): void {
        $out[] = ['state' => $state, 'what' => $what, 'says' => $says, 'do' => $do];
    };
    $root = dirname(__DIR__, 2);

    $late = array_filter($jobs, fn (array $j): bool => $j['late']);
    if ($late) {
        $add('bad', 'Timed jobs', 'Overdue: ' . strtolower(implode(', ', array_column($late, 'words'))) . '. While they stand still nobody heals, leaves jail or gets energy back.',
            !empty($set['use_timestamps_over_crons']) ? 'They run when somebody opens a page. If they are late although people are playing, look under Failed jobs below.'
                : 'The server is meant to run them. Check its crontab, or turn on "Run timed jobs from page loads" in Settings.');
    } else {
        $add('ok', 'Timed jobs', 'All of them have run when they should.');
    }
    $fails = (int)$db->value('SELECT COUNT(*) FROM `logs_cron_fails` WHERE `handled` = 0');
    if ($fails > 0) {
        $add('bad', 'Failed jobs', number_format($fails) . ($fails === 1 ? ' part of a timed job has' : ' parts of timed jobs have') . ' failed and nobody has dealt with it.', 'Read what each one says in the Failed jobs log, put it right, and mark it as handled there.');
    }
    $faults = $db->row('SELECT COUNT(*) AS `kinds`, COALESCE(SUM(`last_at` > ?), 0) AS `day` FROM `v4_faults`', [time() - 86400]);
    if ((int)$faults['day'] > 0) {
        $add('bad', 'Broken pages', $faults['day'] . ((int)$faults['day'] === 1 ? ' fault has' : ' faults have') . ' stopped somebody\'s page in the last day.', 'They are listed below. The place given is where to look; send the whole line to whoever looks after the code.');
    } else {
        $add('ok', 'Broken pages', (int)$faults['kinds'] > 0 ? 'None in the last day. Older ones are listed below.' : 'None on record.');
    }
    $at = (int)($set['engine_schema'] ?? 0);
    if (schema_behind()) {
        $add('bad', 'Database', "It is on step {$at} of " . schema_latest() . '.', 'The game brings itself up to date on the next page load. If this stays, the database user may not be allowed to change tables: give it ALTER and CREATE.');
    } else {
        $add('ok', 'Database', "Up to date, on step {$at}.");
    }
    $add(...clock_health());
    $add(...dirt_health());
    $add(...questions_health(questions_limit()));
    $b = health_backups();
    $add($b['state'], 'Backups', $b['says'], $b['do']);
    if (defined('DEBUG') && DEBUG) {
        $add('bad', 'Debug mode', 'It is on, so players are shown file names and queries when a page breaks.', 'Set DEBUG to false at the top of lib/basic_error_handler.php.');
    }
    if (is_file($root . '/installer.php') && !is_file($root . '/installer.lock')) {
        $add('warn', 'Installer', 'installer.php is still on the server. It refuses to touch a game that is installed, but it has no business being there.', 'Delete installer.php, installer_head.php and installer_foot.php.');
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    if (!$https) {
        $add('warn', 'Encryption', 'This page did not come over https, so passwords cross the network in the open.', 'Turn on a certificate at your host (most give one free) and send every visitor to https.');
    }
    $free = function_exists('disk_free_space') ? disk_free_space($root) : false;
    if ($free !== false && $free < 1073741824) {
        $add($free < 268435456 ? 'bad' : 'warn', 'Disk', 'Only ' . health_size($free) . ' left.', 'When it runs out the database stops. Clear old logs and backups, or ask your host for more room.');
    }
    $big = array_filter($tables, fn (array $t): bool => (int)$t['bytes'] > MCC_HEALTH_BIG_TABLE);
    if ($big) {
        $add('warn', 'Table sizes', implode(', ', array_column($big, 'name')) . (count($big) === 1 ? ' has' : ' have') . ' grown past ' . health_size(MCC_HEALTH_BIG_TABLE) . '.', 'If it is a log, clear its oldest lines. The timed jobs\' own log can be cleared below.');
    }
    $rank = ['bad' => 0, 'warn' => 1, 'unknown' => 2, 'ok' => 3];
    usort($out, fn (array $x, array $y): int => $rank[$x['state']] <=> $rank[$y['state']]);
    return $out;
}

if (PHP_SAPI !== 'cli') {
    register_shutdown_function('health_time');
}
