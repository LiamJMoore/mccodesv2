<?php
declare(strict_types=1);

if (!defined('CRON_FILE_INC') || CRON_FILE_INC !== true) {
    exit;
}

/**
 *
 */
final class CronFiveMinute extends CronHandler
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
            'updateUserStatBars',
        ], $this);
    }

    /**
     * @return void
     */
    public function updateUserStatBars(): void
    {
        $n = $this->pendingIncrements;
        // Players whose bars are already full are left alone, so an idle account costs nothing.
        $this->updateInBatches(
            'UPDATE users SET
            brave = LEAST(brave + (((maxbrave / 10) + 0.5) * ?), maxbrave),
            hp = LEAST(hp + ((maxhp / 3) * ?), maxhp),
            will = LEAST(will + (10 * ?), maxwill),
            energy = IF(donatordays > 0,
                LEAST(energy + ((maxenergy / 6) * ?), maxenergy),
                LEAST(energy + ((maxenergy / 12.5) * ?), maxenergy)
            ),
            verified = 0
            WHERE (brave <> maxbrave OR hp <> maxhp OR will <> maxwill OR energy <> maxenergy OR verified <> 0) AND {range}',
            [$n, $n, $n, $n, $n]);
    }
}
