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
    /** What a day brings, in order. Each is either whole or not at all (WHOLE), or keeps its place as it goes (updateInBatches(), payJobWages()), or looks for whatever is due and so does no harm twice. */
    public const JOBS = ['updatePunishments', 'updateDailyTicks', 'processCourses', 'payJobWages', 'updateBankInterests', 'clearVotes', 'patronDay', 'minderDay', 'doorsDay'];
    public const WHOLE = ['updatePunishments'];
    /** What waits for updateDailyTicks to have counted the day, when that has to be tried again. */
    public const AFTER_TICKS = ['processCourses', 'patronDay'];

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
        parent::doFullRunActual(self::JOBS, $this);
    }

    /**
     * Pages of the city that were not there yesterday are written down with today's date (engine/mods/Affairs.php).
     * @return void
     */
    public function doorsDay(): void
    {
        backstage(fn () => doors_look(['userid' => 0, 'location' => 1, 'gang' => 0, 'donatordays' => 0]));
    }

    /** Wages and tempers of everybody's guards: engine/mods/Minders.php. */
    public function minderDay(): void
    {
        minders_daily();
    }

    /** Members, renewals and orders: engine/mods/Members.php. */
    public function patronDay(): void
    {
        patron_daily();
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
        $this->affectedRows += course_finish_due();          // engine/mods/Work.php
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
        $this->affectedRows += work_pay_wages($this->pendingIncrements, (int)$this->doneTo(0), fn (int $userid) => $this->upTo(0, $userid), (int)($this->left['day'] ?? 0));          // engine/mods/Work.php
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
