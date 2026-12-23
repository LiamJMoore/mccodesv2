<?php
/**
 * LMCodes: what Blackmoor comes to, by playing it:  php tools/dev/yard_sim.php [rounds]
 *
 * Plays the wing, the trade and the cards of engine/mods/Yard*.php without a database for somebody inside for an hour, and counts smokes.
 * Then plays nights over the wall, and prints how they end and what they come to in money. A day's work is days_work() of Payday.php.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
foreach (['helpers', 'Ui', 'Art', 'Play', 'Person', 'mods/Payday', 'mods/Inside', 'mods/Yard', 'mods/YardTrade', 'mods/YardTogether', 'mods/YardSpring'] as $f) {
    require_once "engine/{$f}.php";
}
$_CONFIG = ['code' => 'sim'];
$db = new class {                                                    // the only thing asked of it here is a player's health and will
    public function row(string $q, array $v = []): array { return ['now' => 60, 'max' => 100]; }
    public function exec(string $q, array $v = []): int { return 1; }
};
$rounds = max(200, (int)($argv[1] ?? 2000));
$new = fn (int $id): array => [['turn' => 0, 'nerve' => 12, 'smokes' => 10, 'heat' => 0, 'day_smokes' => 0, 'jail' => 60, 'userid' => $id], ['sentence' => 1] + yard_blank($id)];

// an hour in the four places, taking the way with the best odds; six bells
$got = $lost = 0;
for ($i = 1; $i <= $rounds; $i++) {
    [$p, $y] = $new($i);
    $bell = yard_bell() + $i * 6;
    for ($b = 0; $b < 6; $b++) {
        $key = yard_deal($y, $bell + $b)[array_keys(MCC_YARD_PLACES)[random_int(0, 3)]];
        $ways = yard_words('scenes')[$key][3];
        $best = null;
        foreach ($ways as $n => $w) {
            $odds = $w[1] === 0 ? (yard_short($p, $y, $w[4]) === null ? 100 : -1) : yard_odds($y, $w)[0];
            $best = $best === null || $odds > $best[1] ? [$n, $odds] : $best;
        }
        $w = $ways[$best[0]];
        yard_apply($p, $y, $best[1] >= 100 || random_int(1, 100) <= $best[1] ? $w[4] : $w[6]);
        $y['seen'] = trim($y['seen'] . ' ' . $key);
        $w[1] === 0 ? $lost++ : null;
    }
    $got += $p['smokes'] - 10;
}
printf("Scenes, an hour of six:       %+.1f smokes\n", $got / $rounds);

// the trade: the best buy at one bell and the best sale at the next, by somebody who knows the rounds and by somebody who does not
foreach (['knows the rounds' => true, 'does not' => false] as $who => $knows) {
    $sum = $taken = $n = 0;
    for ($i = 0; $i < $rounds; $i++) {
        $bell = yard_bell() + $i * 7;
        [, $y] = $new(1);
        for ($b = 0; $b < 5; $b++) {
            $best = null;
            $risk = fn (int $at, string $post): float => $knows ? yard_search($y, $at, $post) / 100 : 0.2;
            foreach (array_keys(MCC_YARD_GOODS) as $g) {
                foreach (MCC_YARD_CROWDS as $c => [, $post]) {
                    $worth = (1 - $risk($bell + $b, 'yard')) * (1 - $risk($bell + $b + 1, $post)) * yard_bid($c, $g, $bell + $b + 1) - yard_ask($y, $g, $bell + $b);
                    $best = $best === null || $worth > $best[0] ? [$worth, $g, $c, $post] : $best;
                }
            }
            if ($best[0] <= 0) {
                continue;
            }
            $sum -= MCC_YARD_LOT * yard_ask($y, $best[1], $bell + $b);
            $n++;
            $seen = random_int(1, 100) <= yard_search($y, $bell + $b, 'yard') || random_int(1, 100) <= yard_search($y, $bell + $b + 1, $best[3]);
            $taken += $seen ? 1 : 0;
            $sum += $seen ? 0 : MCC_YARD_LOT * yard_bid($best[2], $best[1], $bell + $b + 1);
        }
    }
    printf("Trade, an hour, %-17s %+.1f smokes, seen %d times in 100\n", $who . ':', $sum / $rounds, $taken * 100 / max(1, $n));
}
echo 'Whatever the hour, no more than ' . MCC_INSIDE_SMOKES_A_DAY . " smokes can come in a day, and they buy nothing that can be sold.\n\n";

// nights over the wall
$play = function (int $ready, string $guard, int $crew, bool $bold): array {
    static $watch = [];
    if (!$watch) {
        for ($w = MCC_SPRING_WATCH; count($watch) < 4; $w += MCC_SPRING_WATCH) {
            $watch[spring_guard($w)] ??= $w;
        }
    }
    $way = array_rand(yard_words('night')['ways']);
    $s = ['id' => 1, 'who' => ['halfpenny', 'vetch', 'marlow', 'gussie', 'tick', 'deacon', 'fisk', 'pellet'][random_int(0, 7)], 'way' => $way, 'night' => $watch[$guard], 'ready' => array_fill_keys(spring_turns($way), $ready), 'talk' => 1, 'trouble' => 0, 'spare' => MCC_SPRING_MINUTES + ($ready >= MCC_SPRING_READY ? 1 : 0)];
    $odds = [];
    foreach (spring_turns($way) as $t) {
        $odds[$t] = spring_odds(spring_parts($s, [], $t, $bold ? 'bold' : 'steady'));
    }
    asort($odds);
    foreach ($odds as $o) {                                          // the sure way for the worst of them
        if ($s['spare'] > 0) {
            $s['spare']--;
        } elseif (random_int(1, 100) > $o) {
            $s['trouble'] += $bold ? 2 : 1;
        } elseif ($bold) {
            $s['trouble'] = max(0, $s['trouble'] - 1);
        }
    }
    return [$s['trouble'] <= MCC_SPRING_AWAY ? spring_quiet_end($s) : (random_int(1, 100) <= spring_run_odds($s) ? 'loud' : 'caught'), $s['trouble']];
};
printf("%-34s%8s%8s%8s%8s%8s\n", 'A night, running if it comes to it', 'clean', 'loud', 'caught', 'stayed', 'wrong');
$good = [];
foreach ([0, 1, 2, 3] as $ready) {
    foreach (['ferrule', 'prewett'] as $guard) {
        $e = array_count_values(array_map(fn (): string => $play($ready, $guard, 4, false)[0], range(1, $rounds)));
        $pc = fn (string $k): string => sprintf('%7.0f%%', ($e[$k] ?? 0) * 100 / $rounds);
        printf("%-34s%s%s%s%s%s\n", "all {$ready} ready, " . $guard, $pc('clean'), $pc('loud'), $pc('caught'), $pc('stayed'), $pc('wrong'));
        $good["{$ready}{$guard}"] = (($e['clean'] ?? 0) + ($e['loud'] ?? 0)) / $rounds;
    }
}
echo "\nMoney a day for each player, once every " . MCC_SPRING_REST / 86400 . " days with everything ready 2 of 3 and Ferrule on. Experience: none.\n";
printf("%-8s%14s%16s%16s%16s%16s\n", 'Level', "a day's work", 'starts it, 4 in', 'joins, 4 in', 'does it alone', '40 smokes');
foreach ([5, 20, 50] as $level) {
    $cycle = (MCC_SPRING_REST + 43200) / 86400;
    $thanks = days_share(MCC_SPRING_THANKS, $level) * $good['2ferrule'];
    printf("%-8d%14s%16s%16s%16s%16s\n", $level, number_format(days_work($level)), number_format(($thanks - spring_cost($level)) / $cycle), number_format($thanks / $cycle), number_format(($thanks - spring_cost($level) - 3 * days_share(MCC_SPRING_HAND, $level)) / $cycle),
        number_format(-inside_price($level) * MCC_INSIDE_SMOKES_A_DAY / MCC_INSIDE_COMMISSARY['smokes']));
}
