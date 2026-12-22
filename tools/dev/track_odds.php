<?php
/**
 * LMCodes: what the races do to money:  php tools/dev/track_odds.php [--races=6000] [--quick]
 *
 * Makes a stable of horses with the game's own code and runs races through it: what a dollar comes back as for somebody who guesses, who
 * backs favourites, who reads the form as the paper prints it, who listens to each kind of tipster and who knows everything;
 * whether the horses win as often as their chances say; what an owner makes; and what the crooked jobs are worth.
 * It reads no database. --quick is for the tests: it prints one line of figures as JSON.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
foreach (['helpers', 'Art', 'mods/Backroom', 'mods/Track', 'mods/TrackDay', 'mods/TrackBets', 'mods/TrackCrook', 'mods/TrackYard'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
$o = getopt('', ['races::', 'quick']);
$quick = isset($o['quick']);
$n = (int)($o['races'] ?? ($quick ? 1500 : 6000));
$set = ['engine_track_key' => bin2hex(random_bytes(8))];
$db = new class { public function all(): array { return []; } };
once('track_cities', fn (): array => array_combine(range(1, 14), range(1, 14)));
$now = 1790000000;

$stock = function () use ($now): array {
    $studs = [];
    foreach (track_words()['lines'] as $i => $l) {
        $studs[] = ['id' => 0, 'sire' => 0, 'dam' => 0, 'line' => $i, 'coat' => 'bay', 'speed' => 86.0, 'trip' => track_clamp(8.5 + $l[2] * 1.3, 5, 14), 'ground' => track_clamp(1.6 + $l[3] * 1.2, 0, 4), 'temper' => 45 + $l[4], 'style' => 's'];
    }
    $out = [];
    for ($i = 1; $i <= MCC_TRACK_HOUSE; $i++) {
        $out[$i] = ['id' => $i, 'owner' => 0, 'state' => 'in', 'barred' => 0, 'yr_wins' => 1, 'lot' => 0] + track_house_horse($studs, $now) + ['wins' => 0, 'runs' => 0, 'last_run' => 0];
    }
    return $out;
};
/** What a careful reader makes of a horse from what is printed: its mark, the trip and ground it is said to like (to the nearest that is said), the weight, who is up, and who will lead. */
$read = function (array $h, array $r, int $jockey, int $weight, string $orders): float {
    $j = track_words()['jockeys'][$jockey];
    $t = track_words()['trainers'][$h['trainer']];
    $known = $h['runs'] >= MCC_TRACK_KNOWN;
    return $h['mark'] - ($known ? track_trip_cost(round($h['trip']), $r['dist']) + track_ground_cost(round($h['ground']), $r['ground']) : 5) - 0.42 * ($weight - 112) + 0.9 * $j[1]
        + (track_knack($j[2], $h, $r, $orders) ? 2 : 0) + (track_knack($t[3], $h, $r, $orders) ? 2 : 0) + ($orders === 'f' && $r['leaders'] <= 1 ? 2 : ($orders === 'f' && $r['leaders'] >= 3 ? -2 : 0));
};
$take = ['guess' => 0, 'favourite' => 0, 'reader' => 0, 'knows' => 0, 'liar' => 0, 'honest' => 0, 'place' => 0, 'two' => 0];
$won = ['favourite' => 0, 'reader' => 0];
$bands = [];
$worst = 0.0;
$nobble = ['n' => 0, 'back' => 0.0];
$ringer = ['n' => 0, 'back' => 0.0, 'win' => 0.0, 'was' => 0.0];
$own = [];
$run = 0;
$horses = [];
for ($i = 0; $i < $n; $i++) {
    if ($i % 300 === 0) {
        $horses = $stock();
    }
    $slot = intdiv($i, 5) + 100000;
    [$kind, $class, $dist] = track_programme($slot)[$i % 5 + 1];
    $r = ['id' => $i, 'kind' => $kind, 'class' => $class, 'dist' => $dist, 'ground' => track_ground($slot, track_slot_city($slot)), 'off' => $now, 'city' => track_slot_city($slot)];
    $cap = MCC_TRACK_CLASSES[$class][0];
    $pick = [];
    foreach ($horses as $id => $h) {
        if (track_barred($h, $r) === null) {
            $pick[$id] = track_trip_cost($h['trip'], $dist) * 1.3 + track_ground_cost($h['ground'], $r['ground']) * 0.35 + max(0, ($cap === 999 ? 98 : $cap) - 9 - $h['mark']) * 0.9 - ($class <= 1 ? $h['mark'] * 0.5 : 0) + 7 * track_luck();
        }
    }
    asort($pick);
    $field = array_map(function (int $id) use ($horses): array {
        return ['fit' => random_int(80, 100), 'tired' => random_int(0, 25)] + $horses[$id];
    }, array_slice(array_keys($pick), 0, MCC_TRACK_FIELD));
    if (count($field) < 5) {
        continue;
    }
    $run++;
    $line = array_column(track_line_up($r, $field), null, 'horse');
    $r['leaders'] = count(array_filter($line, fn ($x) => $x['orders'] === 'f'));
    $r['field'] = count($field);
    $by = array_column($field, null, 'id');
    $ids = array_keys($line);
    $worth = $est = [];
    foreach ($line as $id => $x) {
        $worth[$id] = $x['p'] / 1e6 * $x['win'] / 100;
        $est[$id] = $read($by[$id], $r, $x['jockey'], $x['weight'], $x['orders']);
        $worst = max($worst, $worth[$id], track_place_chances(array_map(fn ($y) => $y['p'] / 1e6, $line), track_places(count($line)))[$id] * $x['place'] / 100);
    }
    // nobody who reads the paper ignores the prices in it: they are half of what is known
    $mix = [];
    foreach ($est as $id => $e) {
        $mix[$id] = 0.5 * $e + 0.5 * MCC_TRACK_LUCK * log(100 / max(100, $line[$id]['win']));
    }
    $sure = track_chances($mix);
    $value = [];
    foreach ($sure as $id => $p) {
        $value[$id] = min(1.0, $p * $line[$id]['win'] / 100) + $p;
    }
    arsort($value);
    arsort($worth);
    $home = array_keys(track_simulate(array_map(fn ($x) => $x['score'] / 1000, $line)));
    $fav = track_favourite($line)['horse'];
    $any = $ids[random_int(0, count($ids) - 1)];
    $other = $ids[random_int(0, count($ids) - 1)];
    $real = array_filter($worth, fn ($w, $id) => $line[$id]['p'] >= 70000, ARRAY_FILTER_USE_BOTH);
    $tip = array_key_first($real);
    $lie = array_keys($worth)[random_int(intdiv(count($worth), 2), count($worth) - 1)];
    $first = $home[0];
    $take['guess'] += $worth[$any];                                  // the exact expectation where there is one: less noise for the same races
    $take['favourite'] += $worth[$fav];
    $take['reader'] += $worth[array_key_first($value)];
    $take['knows'] += reset($worth);
    $take['honest'] += $worth[$tip];
    $take['liar'] += $worth[$lie];
    $take['place'] += track_place_chances(array_map(fn ($y) => $y['p'] / 1e6, $line), track_places(count($line)))[$any] * $line[$any]['place'] / 100;
    if ($other !== $any) {
        $pa = $line[$any]['p'] / 1e6;
        $pb = $line[$other]['p'] / 1e6;
        $two = $pa * $pb / (1 - $pa) * track_price_two($line[$any], $line[$other]) / 100;
        $take['two'] += $two;
        $worst = max($worst, $two);
    } else {
        $take['two'] += 0.8;
    }
    $won['favourite'] += $first === $fav ? 1 : 0;
    $won['reader'] += $first === array_key_first($value) ? 1 : 0;
    foreach ($line as $id => $x) {
        $b = min(9, (int)floor($x['p'] / 50000));
        $bands[$b] ??= [0, 0.0, 0];
        $bands[$b][0]++;
        $bands[$b][1] += $x['p'] / 1e6;
        $bands[$b][2] += $first === $id ? 1 : 0;
    }
    // stop the favourite, and put everything on what is then the best of the rest
    $sc = array_map(fn ($x) => $x['score'] / 1000, $line);
    $sc[$fav] -= MCC_TRACK_NOBBLE['points'];
    $p2 = track_chances($sc);
    $nobble['n']++;
    $nobble['back'] += max(array_map(fn ($id) => $p2[$id] * $line[$id]['win'] / 100, $ids));
    // and what somebody would gain by swapping one that has a middling chance
    $mid = $ids[0];
    $sc = array_map(fn ($x) => $x['score'] / 1000, $line);
    $sc[$mid] += MCC_TRACK_RINGER['points'];
    $p3 = track_chances($sc)[$mid];
    $ringer['n']++;
    $ringer['back'] += $p3 * $line[$mid]['win'] / 100;
    $ringer['win'] += $p3;
    $ringer['was'] += $line[$mid]['p'] / 1e6;
    // an owner of an ordinary horse of the class, in a race that suits it, as the trainers choose
    $own[$class] ??= [0, 0.0, 0.0];
    foreach ($line as $id => $x) {
        $pl = [$x['p'] / 1e6];
        $k3 = track_place_chances(array_map(fn ($y) => $y['p'] / 1e6, $line), 3)[$id];
        $k2 = track_place_chances(array_map(fn ($y) => $y['p'] / 1e6, $line), 2)[$id];
        $purse = MCC_TRACK_CLASSES[$class][1];
        $own[$class][0]++;
        $own[$class][1] += $purse * (0.6 * $pl[0] + 0.25 * ($k2 - $pl[0]) + 0.15 * ($k3 - $k2));
        $own[$class][2] += track_value($by[$id]);
    }
}
$pct = array_map(fn ($x): float => round($x / $run, 3), $take);
$off = 0.0;
foreach ($bands as $b => [$c, $p, $w]) {
    $off = max($off, $c < 200 ? 0 : abs($w - $p) / sqrt(max(1, $p * (1 - $p / $c))));
}
if ($quick) {
    echo json_encode($pct + ['best' => round($worst, 4), 'off' => round($off, 2), 'fav_wins' => round($won['favourite'] / $run, 3)]), "\n";
    exit;
}
echo "{$run} races. What \$1 comes back as, on average:\n";
foreach (['guess' => 'any horse, to win', 'place' => 'any horse, for a place', 'two' => 'any two, first and second', 'favourite' => 'the favourite', 'reader' => 'reading the form', 'liar' => 'a tip that is a lie', 'honest' => 'a tip that is true', 'knows' => 'knowing everything'] as $k => $w) {
    printf("  %-28s %.3f\n", $w, $pct[$k]);
}
printf("The best single price anywhere returned %.4f. Favourites win %.0f%%, the reader's pick %.0f%%.\n\nChance said, times it happened:\n", $worst, 100 * $won['favourite'] / $run, 100 * $won['reader'] / $run);
ksort($bands);
foreach ($bands as $b => [$c, $p, $w]) {
    printf("  %2d%% and up  %6d runners  said %5.1f%%  won %5.1f%%\n", $b * 5, $c, 100 * $p / $c, 100 * $w / $c);
}
echo "\nAn owner, by class: a run a day, with an average rider, no better than the trainers:\n";
ksort($own);
foreach ($own as $c => [$k, $m, $v]) {
    $fee = MCC_TRACK_CLASSES[$c][1] * 0.022 + 40 + 100 + $v / $k * 0.002;
    printf("  class %d  horse %9s  prizes %7s a run  costs %6s  clear %7s  %.2f%% of its price; a share clears %s\n", $c, number_format($v / $k), number_format($m / $k), number_format($fee), number_format($m / $k - $fee), 100 * ($m / $k - $fee) / ($v / $k), number_format($m / $k * 0.08));
}
printf("\nNobbling: the best of the rest then returns %.2f. Ringer: wins %.0f%% in place of %.0f%%, returns %.2f.\n", $nobble['back'] / $nobble['n'], 100 * $ringer['win'] / $ringer['n'], 100 * $ringer['was'] / $ringer['n'], $ringer['back'] / $ringer['n']);
foreach ([5, 20, 50] as $l) {
    $stake = backroom_level($l) * MCC_BACK_STAKE_PER_LEVEL;
    $spot = MCC_TRACK_NOBBLE['spot'] / 100;
    $after = MCC_TRACK_NOBBLE['after'] / 100 + 0.08;
    $a = (1 - $spot) * ((1 - $after) * $nobble['back'] / $nobble['n'] * $stake - $stake) - $spot * 0 - (1 - $spot) * $after * MCC_TRACK_FINE * $l - track_nobble_price($l);
    $after = MCC_TRACK_RINGER['after'] / 100 + 0.05;
    $purse = MCC_TRACK_CLASSES[$l < 10 ? 5 : ($l < 40 ? 3 : 1)][1];
    $back = min(MCC_TRACK_PAYOUT * $l, $ringer['back'] / $ringer['win'] * $stake) * $ringer['win'] / $ringer['n'];
    $b = (1 - $after) * ($back + 0.6 * $purse * ($ringer['win'] - $ringer['was']) / $ringer['n']) - $stake - $after * (MCC_TRACK_FINE * $l + 0.6 * $purse) - track_ringer_price($l, $purse);
    printf("  level %2d: a nobbled favourite clears %6s on average, a ringer %6s\n", $l, number_format($a), number_format($b));
}
