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
            'keepSecondWind',
            'updateUserStatBars',
        ], $this);
    }

    /**
     * Whoever has a full bar as the turn comes round keeps part of it for later (engine/mods/SecondWind.php). Before the bars move, so a
     * bar that fills this turn is not counted as full already.
     * @return void
     */
    public function keepSecondWind(): void
    {
        $this->updateInBatches(wind_sql(), [$this->pendingIncrements, MCC_WIND_TICKS, time() - MCC_WIND_DAYS * 86400]);
    }

    /**
     * @return void
     */
    public function updateUserStatBars(): void
    {
        $n = $this->pendingIncrements;
        // Energy is a whole number, and a turn's share of a small bar is not: 1.44 rounded to 1 every turn would take a bar of 18
        // ninety minutes instead of sixty-five. So the bar has marks, one for each turn, and a turn moves it from one to the next.
        $energy = fn (int|float $turns): string => "LEAST(maxenergy, energy
            + FLOOR(maxenergy * (CEIL((energy + 1) * {$turns} / GREATEST(maxenergy, 1)) - 1 + ?) / {$turns})
            - FLOOR(maxenergy * (CEIL((energy + 1) * {$turns} / GREATEST(maxenergy, 1)) - 1) / {$turns}))";
        // Players whose bars are already full are left alone, so an idle account costs nothing.
        $this->updateInBatches(
            'UPDATE users SET
            brave = LEAST(brave + (((maxbrave / 10) + 0.5) * ?), maxbrave),
            hp = LEAST(hp + ((maxhp / 3) * ?), maxhp),
            will = LEAST(will + (10 * ?), maxwill),
            energy = IF(donatordays > 0, ' . $energy(MCC_ENERGY_TURNS_MEMBER) . ', ' . $energy(MCC_ENERGY_TURNS) . '),
            verified = 0
            WHERE (brave <> maxbrave OR hp <> maxhp OR will <> maxwill OR energy <> maxenergy OR verified <> 0) AND {range}',
            [$n, $n, $n, $n, $n]);
    }
}
