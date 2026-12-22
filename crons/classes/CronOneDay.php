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
        if (!empty($increments) && empty($this->pendingIncrements)) {
            $this->pendingIncrements = $increments;
        }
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
        $this->db->query('TRUNCATE TABLE votes');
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
        $this->db->query(
            'UPDATE users SET 
             daysingang = daysingang + IF(gang > 0, ' . $this->pendingIncrements . ', 0),
             boxes_opened = 0,
             mailban = mailban - IF(mailban > 0, GREATEST(' . $this->pendingIncrements . ', 1), 0),
             donatordays = donatordays - IF(donatordays > 0, GREATEST(' . $this->pendingIncrements . ', 1), 0),
             cdays = cdays - IF(course > 0, GREATEST(' . $this->pendingIncrements . ', 1), 0)
             WHERE gang > 0 OR mailban > 0 OR donatordays > 0 OR cdays > 0 OR boxes_opened <> 0'
        );
        $this->updateAffectedRowCnt();
        $this->db->query(
            'UPDATE users SET daysold = daysold + ' . $this->pendingIncrements . ' WHERE user_level > 0',
        );
        $this->updateAffectedRowCnt();
    }

    /**
     * @throws Exception
     */
    public function updatePunishments(): void
    {
        $this->db->query(
            'UPDATE fedjail SET fed_days = GREATEST(fed_days - ' . $this->pendingIncrements . ', 0)',
        );
        $this->updateAffectedRowCnt();
        $q   = $this->db->query('SELECT * FROM fedjail WHERE fed_days <= 0');
        $ids = [];
        while ($r = $this->db->fetch_row($q)) {
            $ids[] = $r['fed_userid'];
        }
        $this->db->free_result($q);
        if (count($ids) > 0) {
            $this->db->query(
                'UPDATE users SET fedjail = 0 WHERE userid IN(' . implode(',', $ids) . ')',
            );
            $this->updateAffectedRowCnt();
        }
        $this->db->query('DELETE FROM fedjail WHERE fed_days <= 0');
        $this->updateAffectedRowCnt();
    }

    /**
     * @throws Exception
     */
    public function payJobWages(): void
    {
        $this->affectedRows += work_pay_wages($this->pendingIncrements);          // engine/mods/Work.php
    }

    /**
     * @throws Exception
     */
    public function updateBankInterests(): void
    {
        $rates    = [
            'bank' => pow(1 + 2 / 100, 1 / 365.2425),
            'cyber' => pow(1 + 7 / 100, 1 / 365.2425),
        ];
        $partials = [
            'bank' => pow($rates['bank'], $this->pendingIncrements),
            'cyber' => pow($rates['cyber'], $this->pendingIncrements),
        ];
        $this->db->query(
            'UPDATE users SET 
            bankmoney = IF(bankmoney > 0, ' . $partials['bank'] . ' * bankmoney, bankmoney),
            cybermoney = IF(cybermoney > 0, ' . $partials['cyber'] . ' * cybermoney, cybermoney)
            WHERE bankmoney > 0 OR cybermoney > 0',
        );
        $this->updateAffectedRowCnt();
    }
}
