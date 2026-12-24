<?php
declare(strict_types=1);

if (!defined('CRON_FILE_INC')) {
    exit;
}

/**
 *
 */
final class CronOneHour extends CronHandler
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

    /**
     * @param int $increments
     * @return void
     * @throws Throwable
     */
    public function doFullRun(int $increments): void
    {
        $this->pendingIncrements = max(1, $increments);
        parent::doFullRunActual([
            'processGangCrimes',
            'resetVerifiedStatus',
            'collectRents',
        ], $this);
    }

    /** Rents and mortgages that have come due: engine/mods/EstateDeeds.php, EstateLodgers.php and EstateMortgage.php. */
    public function collectRents(): void
    {
        ledger_as('deeds.php', deeds_tick(...));
        ledger_as('deeds.php', lodgers_tick(...));
        ledger_as('deeds.php', mortgages_tick(...));
        ledger_as('showroom.php', showroom_hour(...));
    }

    /**
     * @return void
     */
    public function processGangCrimes(): void
    {
        $this->db->run('UPDATE gangs SET gangCHOURS = GREATEST(gangCHOURS - ?, 0) WHERE gangCRIME > 0', [$this->pendingIncrements]);
        $this->updateAffectedRowCnt();
        $due = $this->db->all(
            'SELECT gangID, ocSTARTTEXT, ocSUCCTEXT, ocFAILTEXT, ocMINMONEY, ocMAXMONEY, ocID, ocNAME
            FROM gangs AS g
            INNER JOIN orgcrimes AS oc ON g.gangCRIME = oc.ocID
            WHERE g.gangCRIME > 0 AND g.gangCHOURS <= 0'
        );
        foreach ($due as $r) {
            $suc  = random_int(0, 1) === 1;
            $muny = $suc ? random_int(min($r['ocMINMONEY'], $r['ocMAXMONEY']), max($r['ocMINMONEY'], $r['ocMAXMONEY'])) : 0;
            $log  = str_replace('{muny}', (string)$muny, $r['ocSTARTTEXT'] . ($suc ? $r['ocSUCCTEXT'] : $r['ocFAILTEXT']));
            // One gang at a time: the crime is over, the money is paid and the members are told, or none of it is.
            $this->db->attempt(function () use ($r, $suc, $muny, $log): bool {
                if ($this->db->exec(
                    'UPDATE gangs SET gangMONEY = gangMONEY + ?, gangCRIME = 0 WHERE gangID = ? AND gangCRIME = ? AND gangCHOURS <= 0',
                    [$muny, $r['gangID'], $r['ocID']]) !== 1) {
                    return false;
                }
                $this->updateAffectedRowCnt();
                $i = $this->db->insert('oclogs', [
                    'oclOC' => $r['ocID'], 'oclGANG' => $r['gangID'], 'oclLOG' => $log, 'oclRESULT' => $suc ? 'success' : 'failure',
                    'oclMONEY' => $muny, 'ocCRIMEN' => $r['ocNAME'], 'ocTIME' => time(),
                ]);
                $this->updateAffectedRowCnt();
                $this->db->run(
                    'INSERT INTO events (evUSER, evTIME, evREAD, evTEXT) SELECT userid, ?, 0, ? FROM users WHERE gang = ?',
                    [time(), 'Your Gang\'s Organised Crime ' . ($suc ? 'Succeeded' : 'Failed') . '. Go <a href="oclog.php?ID=' . $i . '">here</a> to view the details.', $r['gangID']]);
                $this->updateAffectedRowCnt();
                $this->db->run('UPDATE users SET new_events = new_events + 1 WHERE gang = ?', [$r['gangID']]);
                return true;
            });
        }
    }

    public function resetVerifiedStatus(): void
    {
        $this->updateInBatches('UPDATE users SET verified = 0 WHERE verified > 0 AND {range}');
    }

    public function getClassName(): string
    {
        return __CLASS__;
    }
}
