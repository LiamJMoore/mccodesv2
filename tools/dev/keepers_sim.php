<?php
/**
 * LMCodes: what the people behind the counters are worth in money to somebody who never misses a day of them:  php tools/dev/keepers_sim.php
 *
 * A haggle only saves on what is bought, so this supposes a player who buys one thing in each of four shops a day, dear enough that the
 * talk is worth having (up to a fifth of a day's work), and who works out what is true, as a careful player does: three true things out of five,
 * one of them liked by one temper in two, the soft spot on one day in three. Things up a sleeve can come from one shop once in a fortnight, so
 * four shops give eight in twenty-eight days; what goes up the sleeve is sold for a third. Uses the rules themselves; no database.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
foreach (['helpers', 'Bonus', 'mods/Payday', 'mods/LivingMarket', 'mods/KeepersTrade'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
mt_srand(7);
printf("%8s%16s%16s%16s%16s%14s\n", 'Level', 'saved a day', 'most in a day', 'sleeve a day', 'both', '% of a day');
foreach ([5, 20, 50] as $level) {
    $all = 0;
    $n = 4000;
    for ($d = 0; $d < $n; $d++) {
        $saved = 0;
        for ($shop = 0; $shop < 4; $shop++) {
            $price = max(20, (int)(days_work($level) * mt_rand(5, 200) / 1000));
            $pct = MCC_KEEPERS_OFF[mt_rand(1, 3) === 1 ? 'soft' : 'true'] + MCC_KEEPERS_OFF[mt_rand(0, 1) ? 'liked' : 'true'] + MCC_KEEPERS_OFF[mt_rand(0, 1) ? 'true' : 'some'];
            $saved += $price - keepers_price(['itmsellprice' => intdiv($price, 3)], $price, $pct, $level, $saved);
        }
        $all += $saved;
    }
    $sleeve = days_share(MCC_KEEPERS_SLEEVE[0], $level) / 3 * 8 / 28;
    printf("%8d%16s%16s%16s%16s%14s\n", $level, number_format($all / $n), number_format(days_share(MCC_KEEPERS_SAVE[1], $level)), number_format($sleeve), number_format($all / $n + $sleeve), number_format(100 * ($all / $n + $sleeve) / ordinary_day($level), 1));
}
