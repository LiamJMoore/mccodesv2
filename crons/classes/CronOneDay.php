<?php
declare(strict_types=1);

if (!defined('CRON_FILE_INC') || CRON_FILE_INC !== true) {
    exit;
}

/**
 *
 */
final class CronOneDay extends CronHandler
{
    private static ?self $instance = null;

    /**
     * @param database|null $db
     * @return self|null
     */
    public static function getInstance(?database $db): ?self
    {
        parent::getInstance($db);
        if (self::$instance === null) {
            self::$instance = new self($db);
        }
        return self::$instance;
    }

    public function getClassName(): string
    {
        return __CLASS__;
    }

    /**
     * @param int $increments
     * @return void
     * @throws Throwable
     */
    public function doFullRun(int $increments): void
    {
        $this->pendingIncrements = max(1, $increments);
        parent::doFullRunActual([
            'updatePunishments',
            'updateDailyTicks',
            'processCourses',
            'payJobWages',
            'updateBankInterests',
            'clearVotes',
        ], $this);
    }

    /**
     * @return void
     */
    public function clearVotes(): void
    {
        $this->db->run('TRUNCATE TABLE votes');
    }

    /**
     * @return void
     */
    public function processCourses(): void
    {
        $course_cache = [];
        foreach ($this->db->all('SELECT userid, course FROM users WHERE cdays <= 0 AND course > 0') as $r) {
            if (!array_key_exists($r['course'], $course_cache)) {
                $course_cache[$r['course']] = $this->db->row(
                    'SELECT crSTR, crGUARD, crLABOUR, crAGIL, crIQ, crNAME FROM courses WHERE crID = ?', [$r['course']]);
            }
            $coud = $course_cache[$r['course']];
            if ($coud === null) {
                // staff removed the course while it was being studied: free the player to pick another
                $this->db->run('UPDATE users SET course = 0, cdays = 0 WHERE userid = ? AND course = ?', [$r['userid'], $r['course']]);
                $this->updateAffectedRowCnt();
                continue;
            }
            $upd = [];
            $ev  = [];
            foreach (['crSTR' => 'strength', 'crGUARD' => 'guard', 'crLABOUR' => 'labour', 'crAGIL' => 'agility', 'crIQ' => 'IQ'] as $column => $stat) {
                if ($coud[$column] > 0) {
                    $upd[$stat] = (int)$coud[$column];
                    $ev[]       = $coud[$column] . ' ' . $stat;
                }
            }
            $this->db->attempt(function () use ($r, $coud, $upd, $ev): bool {
                // Leaving the course is what earns the reward, so a second run finds nobody left to reward.
                if ($this->db->exec('UPDATE users SET course = 0 WHERE userid = ? AND course = ? AND cdays <= 0', [$r['userid'], $r['course']]) !== 1) {
                    return false;
                }
                $this->updateAffectedRowCnt();
                $this->db->insert('coursesdone', ['userid' => $r['userid'], 'courseid' => $r['course']]);
                $this->updateAffectedRowCnt();
                if ($upd) {
                    $this->db->run(
                        'UPDATE userstats SET ' . implode(', ', array_map(static fn($stat) => "{$stat} = {$stat} + ?", array_keys($upd))) . ' WHERE userid = ?',
                        [...array_values($upd), $r['userid']]);
                    $this->updateAffectedRowCnt();
                }
                event_add((int)$r['userid'], 'Congratulations, you completed the ' . e($coud['crNAME']) . ($ev ? ' and gained ' . implode(', ', $ev) : '') . '!');
                $this->updateAffectedRowCnt();
                return true;
            });
        }
    }

    public function updateDailyTicks(): void
    {
        $n = $this->pendingIncrements;
        $this->updateInBatches(
            'UPDATE users SET 
             daysingang = daysingang + IF(gang > 0, ?, 0),
             boxes_opened = 0,
             mailban = mailban - IF(mailban > 0, LEAST(mailban, ?), 0),
             donatordays = donatordays - IF(donatordays > 0, LEAST(donatordays, ?), 0),
             cdays = cdays - IF(course > 0, ?, 0)
             WHERE (gang > 0 OR mailban > 0 OR donatordays > 0 OR cdays > 0 OR boxes_opened <> 0) AND {range}', [$n, $n, $n, $n]);
        $this->updateInBatches('UPDATE users SET daysold = daysold + ? WHERE user_level > 0 AND {range}', [$n]);
    }

    /**
     * @throws Exception
     */
    public function updatePunishments(): void
    {
        $this->db->transaction(function (): void {
            $this->db->run('UPDATE fedjail SET fed_days = GREATEST(fed_days - ?, 0)', [$this->pendingIncrements]);
            $this->updateAffectedRowCnt();
            $this->db->run('UPDATE users AS u INNER JOIN fedjail AS f ON f.fed_userid = u.userid SET u.fedjail = 0 WHERE f.fed_days <= 0');
            $this->updateAffectedRowCnt();
            $this->db->run('DELETE FROM fedjail WHERE fed_days <= 0');
            $this->updateAffectedRowCnt();
        });
    }

    /**
     * @throws Exception
     */
    public function payJobWages(): void
    {
        // INNER JOIN jobranks: with v2's LEFT JOIN, a player whose rank staff had deleted was "paid" nothing at all,
        // which wiped the money they had on hand.
        foreach ($this->playerRanges() as $range) {
            $this->db->transaction(function () use ($range): void {
                $this->db->run(
                    'UPDATE users AS u
                    INNER JOIN userstats AS us ON u.userid = us.userid
                    INNER JOIN jobranks AS jr ON jr.jrID = u.jobrank
                    SET u.money = u.money + (jr.jrPAY * ?), u.exp = u.exp + ((jr.jrPAY / 20) * ?),
                    us.strength = us.strength + jr.jrSTRG,
                    us.labour = us.labour + jr.jrLABOURG,
                    us.IQ = us.IQ + jr.jrIQG
                    WHERE u.job > 0 AND u.jobrank > 0 AND u.userid BETWEEN ? AND ?',
                    [$this->pendingIncrements, $this->pendingIncrements, ...$range]);
                $this->updateAffectedRowCnt();
                $this->db->run(
                    'INSERT INTO v3_ledger (userid, wallet, delta, at, page, note)
                    SELECT u.userid, \'money\', jr.jrPAY * ?, ?, \'job.php\', \'Wages\'
                    FROM users AS u INNER JOIN jobranks AS jr ON jr.jrID = u.jobrank
                    WHERE u.job > 0 AND u.jobrank > 0 AND jr.jrPAY <> 0 AND u.userid BETWEEN ? AND ?',
                    [$this->pendingIncrements, time(), ...$range]);
            });
        }
    }

    /**
     * @throws Exception
     */
    public function updateBankInterests(): void
    {
        // 2% a year in the bank, 7% in the cyber bank, compounded daily
        $bank  = pow(1 + 2 / 100, $this->pendingIncrements / 365.2425);
        $cyber = pow(1 + 7 / 100, $this->pendingIncrements / 365.2425);
        $this->updateInBatches(
            'UPDATE users SET 
            bankmoney = IF(bankmoney > 0, ? * bankmoney, bankmoney),
            cybermoney = IF(cybermoney > 0, ? * cybermoney, cybermoney)
            WHERE (bankmoney > 0 OR cybermoney > 0) AND {range}', [$bank, $cyber]);
    }
}
