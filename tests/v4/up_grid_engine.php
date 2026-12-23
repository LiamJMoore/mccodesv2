<?php
/** The Grid by itself: half hours of a year that is over, under a secret of the test's own. No database, no clock. Run by tests/v4/up_grid.py. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
foreach (['helpers', 'Bonus', 'Art', 'mods/Travel', 'mods/Weather', 'mods/Happenings', 'mods/Payday', 'mods/Grid', 'mods/GridMarket', 'mods/GridArt'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
$GLOBALS['set'] = ['engine_weather' => '', 'engine_weather_key' => 'a test', 'engine_weather_cities' => '1,2,3', 'engine_happening' => 'off'];
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : ' ' . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}
$jan = grid_slot_of((int)strtotime('2025-01-07'));               // a Tuesday
$jul = grid_slot_of((int)strtotime('2025-07-08'));               // and another

// ---- the merit order, on sums anybody can do
$stack = [[10, 100, 'nuke', 'a'], [50, 100, 'gas', 'b'], [90, 100, 'gas', 'c'], [200, 1000, 'peak', 'd']];
$c = grid_clear(150, $stack);
check($c['by'] === ['a' => 100, 'b' => 50.0] && $c['last'] === 'b' && $c['price'] >= 50 && $c['price'] < 55 && $c['room'] == 1150.0, 'the cheapest runs first and the last one needed sets the price', $c);
$fell = [];
$near = [[10, 100, 'nuke', 'a'], [50, 100, 'gas', 'b'], [51, 100, 'gas', 'c'], [53, 400, 'peak', 'd']];
for ($w = 10, $was = -999; $w < 800; $w += 10) {
    $p = grid_clear($w, $near, [[50.5, 30, 'cable']])['price'];
    $p < $was ? $fell[] = $w : null;
    $was = $p;
}
check(!$fell && grid_clear(90, $stack)['price'] < 12 && grid_clear(250, $stack)['price'] >= 90, 'wanting more never makes it cheaper, however close the next one asks', $fell);
$c = grid_clear(2000, $stack);
check($c['price'] === MCC_GRID_TOP && $c['supply'] == 1300 && $c['room'] < 0, 'when there is not enough it is the top price, and what there is', $c);
$c = grid_clear(150, $stack, [[60, 40, 'store'], [5, 30, 'cable']]);
check(round($c['taken']['store'] ?? 0) == 40 && !isset($c['taken']['cable']) && round(array_sum($c['made'])) == 190, 'who buys under a price buys under it, and not over it', $c);
$c = grid_clear(100, [[-40, 300, 'nuke', 'a'], [50, 100, 'gas', 'b']]);
check($c['price'] < 0, 'too much of what cannot stop, and the price is under nothing', $c);

// ---- half hours
$sky = fn (float $wind, float $sun, float $temp): array => ['wind' => array_fill(1, 14, $wind), 'sun' => array_fill(1, 14, $sun), 'temp' => $temp];
$evening = $jan + 35;
$still = grid_work($evening, [], ['sky' => $sky(0, 0, -1)]);
$windy = grid_work($evening, [], ['sky' => $sky(1.1, 0, 9)]);
check($still['price'] > $windy['price'] + 20 && $still['demand'] > $windy['demand'] && $still['room'] < $windy['room'], 'a still frozen evening is dearer than a mild windy one', [$still['price'], $windy['price']]);
check(!isset(grid_work($evening, [], ['sky' => $sky(1.9, 0, 9)])['mix']['wind']), 'past a certain wind the blades stop');
$a = grid_work($jul + 26, [], ['sky' => $sky(1, .9, 20)]);
check($a['price'] <= 0, 'a bright windy summer lunch is worth less than nothing', $a['price']);
check(grid_work($evening) === grid_work($evening), 'the same half hour is always the same');
$lab = grid_work($evening, [], ['lab' => 700]);
$plain = grid_work($evening);
check($lab['demand'] === $plain['demand'] + 700 && $lab['price'] >= $plain['price'], 'what the laboratories draw is wanted like anything else', [$lab['demand'], $plain['demand']]);
check(grid_work($evening, [], ['deeds' => ['stolen' => 100000]])['demand'] === $plain['demand'] + MCC_GRID_DEEDS['stolen'][0], 'thieves are felt, up to a point');
$own = ['wind' => [7 => 500.0], 'peak' => [[1, 300.0]], 'batt' => array_fill(0, 48, 100.0), 'reserve' => 0.0];
$more = grid_work($evening, $own);
check($more['room'] > $plain['room'] && $more['price'] <= $plain['price'], 'what players own is there with the rest, and makes it cheaper', [$more['price'], $plain['price']]);
$dark = grid_work($evening, [], ['dark' => 0.5, 'dark_why' => 'Out.']);
check($dark['state'] === 2 && $dark['supply'] < $dark['demand'] && $dark['why'] === 'Out.', 'a night without lights is short, whatever the stations could do');
$odd = [];
$trips = [];
$states = [0, 0, 0];
foreach ([$jan, $jul] as $from) {
    for ($s = $from; $s < $from + 48 * 45; $s++) {
        $r = grid_work($s);
        $states[$r['state']]++;
        $sum = array_sum($r['mix']);
        if ($r['price'] < MCC_GRID_LOW || $r['price'] > MCC_GRID_TOP || abs($sum - $r['supply']) > 6 || $r['supply'] > $r['demand'] || $r['hz'] < 48700 || $r['hz'] > 50050 || $r['why'] === '' || strlen($r['why']) > 200 || strlen(grid_pack($r)[14]) > 400 || strlen(grid_pack($r)[9]) > 64) {
            $odd[] = [$s, $r['price'], $sum, $r['supply'], $r['hz'], $r['why']];
        }
        $r['trip'] !== '' && $trips[] = $r;
        if ($s % 97 === 0) {
            $back = grid_unpack(array_combine(['slot', 'demand', 'supply', 'room', 'price', 'hz', 'state', 'trip', 'trip_at', 'wind', 'sun', 'far', 'gas', 'res', 'mix', 'why'], array_map(strval(...), grid_pack($r))));
            if ($back['mix'] !== $r['mix'] || $back['price'] !== $r['price'] || abs($back['wind'][7] - $r['wind'][7]) > .006) {
                $odd[] = ['packed', $s];
            }
        }
    }
}
check(!$odd, 'in ninety days what is made is what is used, every half hour, and every figure fits its place', array_slice($odd, 0, 3));
check(count($trips) > 3 && $states[0] > $states[1] && $states[1] > 0, 'most of them are easy, and now and then something trips', [$states, count($trips)]);
$t = $trips[0];
$held = grid_work($t['slot'], ['reserve' => 2000.0]);
check($held['trip'] === $t['trip'] && $held['hz'] > $t['hz'] && $held['res'] < $t['res'], 'more plant standing by catches it higher up, and is paid less each', [$t['hz'], $held['hz']]);
$start = $t['slot'] * MCC_GRID_SLOT + $t['trip_at'] * 60;
check(grid_hz($t, $start - 5) > 49.85 && grid_hz($t, $start + 10) < 49.8 && grid_hz($t, $start + 900) > 49.8, 'the needle falls in seconds and is back in a quarter of an hour', [grid_hz($t, $start - 5), grid_hz($t, $start + 10), grid_hz($t, $start + 900)]);
$lost = [];
foreach ([$plain, $windy, $a] as $r) {
    $by = array_fill(1, 14, 0.0);                                  // what each city makes, summed here a second time
    foreach ($r['by'] as $key => $mw) {
        $by[$key === 'hollow' ? 5 : (MCC_GRID_STATIONS[$key][2] ?? 1)] += $mw;
    }
    foreach ($by as $city => $mw) {
        $by[$city] += (MCC_GRID_WIND[$city] ?? 0) * grid_wind_share($r['wind'][$city]) + (MCC_GRID_SUN[$city] ?? 0) * $r['sun'][$city];
    }
    $by[7] += $r['mix']['cable'] ?? 0;
    $all = array_sum($by);
    foreach (grid_flows($r) as [$p, $q, , , $mw]) {
        $by[$p] -= $mw;
        $by[$q] += $mw;
    }
    foreach ($by as $city => $mw) {
        abs($mw - $all * MCC_GRID_USE[$city] / 100) > 20 ? $lost[] = [$city, $mw, $all * MCC_GRID_USE[$city] / 100] : null;
    }
}
check(!$lost, 'round the ring every city gets just what it uses', $lost);
$later = grid_slot_of(time()) + 30;
check(grid_work($later, [], ['guess' => true])['trip'] === '', 'a guess never says that something is going to trip');

// ---- plant
$year = [];
for ($s = $jan; $s < $jan + 48 * 20; $s++) {
    $year[] = grid_unpack(array_combine(['slot', 'demand', 'supply', 'room', 'price', 'hz', 'state', 'trip', 'trip_at', 'wind', 'sun', 'far', 'gas', 'res', 'mix', 'why'], grid_pack(grid_work($s))));
}
$new = function (string $kind, array $with = []) use ($jan): array {
    [$mode, $bid, $plan] = grid_starts_as($kind);
    return $with + ['id' => 5, 'kind' => $kind, 'city' => array_key_first(MCC_GRID_KINDS[$kind]['cities']), 'kw' => 1000, 'paid' => 100000, 'mode' => $mode, 'bid' => $bid, 'plan' => $plan, 'fix' => 0, 'fix_to' => 0, 'cond' => 100000, 'soc' => 0, 'hot' => 0,
        'out_from' => 0, 'out_to' => 0, 'out_why' => '', 'due' => 0, 'earned' => 0, 'mwh' => 0, 'book' => '', 'settled' => $jan - 1];
};
$one = [];
foreach (array_keys(MCC_GRID_KINDS) as $kind) {
    foreach ([[], ['mode' => 'reserve'], ['cond' => 30000]] as $with) {
        $whole = $steps = $new($kind, $with);
        $whole = grid_run($whole, $year, $jan + 400);
        for ($to = $jan + 6; $to < $jan + 407; $to += 7) {
            $steps = grid_run($steps, $year, min($to, $jan + 400));
        }
        unset($whole['log'], $steps['log']);
        $whole === $steps ?: $one[] = [$kind, $with, array_diff_assoc($whole, $steps)];
    }
}
check(!$one, 'paid a little at a time or all at once, it comes to the same cent', $one);
$row = fn (int $s, array $with): array => $with + ['slot' => $s, 'price' => 100, 'far' => 60, 'gas' => 50, 'res' => 200, 'trip' => '', 'wind' => array_fill(1, 14, 0.5), 'sun' => array_fill(1, 14, 0.5), 'by' => ['anchorb' => 1200], 'mix' => []];
$get = fn (array $p, array $with, int $s = 0): int => grid_run($p, [$row($jan + $s, $with)], $jan + $s)['earned'];
check($get($new('solar'), []) === 2500 && $get($new('wind'), []) === 2500 && $get($new('nuke'), []) === 4700, 'half an hour of a megawatt at $100, by hand', [$get($new('solar'), []), $get($new('wind'), []), $get($new('nuke'), [])]);
check($get($new('solar'), ['price' => -20]) === 0 && $get($new('wind'), ['price' => -20]) === 0 && $get($new('nuke'), ['price' => -20]) < 0, 'under nothing, panels and blades switch off, and a great set cannot');
check($get($new('peak', ['bid' => 120]), []) === MCC_GRID_STANDS && $get($new('peak', ['bid' => 90]), []) === MCC_GRID_STANDS + 1500 - 900 && $get($new('peak', ['bid' => 10]), ['price' => 30]) < 0, 'a peaker starts at its price, pays for its gas and for starting, and loses under its fuel');
check($get($new('cable', ['plan' => 'i---']), []) === 1950 && $get($new('cable', ['plan' => 'o---']), []) === -2050 && $get($new('cable', ['plan' => '-iii']), []) === 0, 'the cable pays the difference one way and takes it the other');
check($get($new('nuke', ['mode' => 'ahead', 'fix' => 70, 'fix_to' => $jan + 9]), []) === 3290, 'a week sold ahead is paid what it was sold for');
$late = ['wind' => array_fill(1, 14, 1.3)];
check($get($new('wind'), $late) === 0 && $get($new('wind', ['mode' => 'late']), $late) === 5000 && grid_run($new('wind', ['mode' => 'late']), [$row($jan, $late)], $jan)['cond'] < 99700, 'in a gale one stops and the other earns and is shaken');
check($get($new('batt', ['mode' => 'reserve']), []) === 100 && $get($new('batt', ['mode' => 'reserve']), ['trip' => 'dam']) === 5100, 'standing by is paid, and being called on is paid well');
$p = $new('batt', ['plan' => '00-10']);
$in = $out = 0.0;
foreach (range(0, 47) as $s) {
    $was = $p['soc'];
    $p = grid_run($p, [$row($jan + $s, [])], $jan + $s);
    $p['soc'] > $was ? $in += $p['soc'] - $was : $out += $was - $p['soc'];
}
check($p['soc'] === 0 && $in === $out && $in == 100000 && $p['earned'] < 0 && $p['mwh'] === 2000, 'a battery gives back what it was given and no more, and a flat day costs it a little', [$p['soc'], $in, $p['earned'], $p['mwh']]);
$p = grid_run($new('nuke'), $year, $jan + 48 * 19);
$q = grid_run($new('nuke'), $year, $jan - 1 + MCC_GRID_AWAY);
check($p['earned'] === $q['earned'] && $p['slept'] && !$q['slept'] && $p['settled'] === $jan + 48 * 19, 'after a fortnight alone it shuts itself down, and the clock goes on', [$p['earned'], $q['earned']]);
$p = $new('cable', ['plan' => 'oooo', 'paid' => 1000]);
for ($s = 0; $s < 96; $s++) {
    $p = grid_run($p, [$row($jan + $s, [])], $jan + $s);
}
check($p['due'] <= -3000 && $p['due'] > -3000 - 2100, 'one set to lose money stops when it owes three percent of its price, and never goes further', $p['due']);
$p = grid_run($new('wind', ['cond' => 40000, 'out_from' => $jan + 2, 'out_to' => $jan + 26, 'out_why' => 'works']), array_map(fn (int $s): array => $row($jan + $s, []), range(0, 40)), $jan + 40);
check($p['out_why'] === '' && $p['cond'] > 99000 && count($p['log']) === 1 && $p['earned'] < 17 * 2500 + 1 && $p['earned'] > 14 * 2500, 'works take a day of its earnings and bring it back as new', [$p['cond'], $p['earned']]);
check(grid_plant_name(['id' => 7, 'kind' => 'solar', 'city' => 13]) === grid_plant_name(['id' => 7, 'kind' => 'solar', 'city' => 13]) && grid_cap(20) > grid_cap(5), 'names stay, and ceilings rise');
exit($bad ? 1 : 0);
