<?php
declare(strict_types=1);

if (!defined('CRON_FILE_INC') || CRON_FILE_INC !== true) {
    exit;
}

/**
 *
 */
final class CronOneMinute extends CronHandler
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
            'updateJailHospitalTimes',
        ], $this);
        if (function_exists('backroom_duel_sweep')) {
            backroom_duel_sweep();             // dice games whose clock has run out, engine/mods/Backroom.php
        }
        if (function_exists('tables_sweep')) {
            tables_sweep();                    // card tables nobody is watching, engine/mods/Tables.php
        }
        if (function_exists('resident_ride')) {
            resident_ride();                   // the residents, where nothing better winds them: engine/mods/Clock.php
        }
    }

    /**
     * Only those who are in, found by the keys on both columns: it runs every minute, and nearly everybody is out.
     * @return void
     * @throws Throwable
     */
    public function updateJailHospitalTimes(): void
    {
        $n  = $this->pendingIncrements;
        $in = array_column($this->db->all('SELECT userid FROM users WHERE hospital > 0 UNION SELECT userid FROM users WHERE jail > 0 ORDER BY userid'), 'userid');
        foreach (array_chunk($in, self::BATCH) as $ids) {
            $this->db->exec('UPDATE users SET hospital = GREATEST(hospital - ?, 0), jail = GREATEST(jail - ?, 0) WHERE userid IN (' . implode(',', array_fill(0, count($ids), '?')) . ') AND (jail > 0 OR hospital > 0)', [$n, $n, ...$ids]);
            $this->updateAffectedRowCnt();
        }
        foreach (['hospital', 'jail'] as $place) {
            $inside = (int)$this->db->value("SELECT COUNT(*) FROM users WHERE {$place} > 0 AND user_level <> 0" . cast_not_sql('userid'));
            $this->db->exec('UPDATE settings SET conf_value = ? WHERE conf_name = ?', [(string)$inside, $place . '_count']);
            $this->updateAffectedRowCnt();
        }
    }
}
