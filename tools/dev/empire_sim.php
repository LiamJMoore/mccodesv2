<?php
/**
 * What a company's own line and its tenders are worth:  php tools/dev/empire_sim.php [--runs=6] [--only=line|tender]
 *
 * The line: the same company for a year, tended daily, first without a line and then with one after another, by an owner
 * who chooses well and by one who chooses blindly. The tenders: a company that bids whenever it may, knowing its client or
 * not, against the house's own bidders. It needs no database. Dollars a day are of net profit; nothing here gives experience.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
foreach (['FirmKinds', 'FirmMarket', 'FirmDay', 'FirmRig', 'FirmEvents', 'FirmLine', 'FirmTender'] as $file) {
    if (is_file("{$root}/engine/mods/{$file}.php")) {
        require "{$root}/engine/mods/{$file}.php";
    }
}
if (!function_exists('money_formatter')) {
    function money_formatter(int|float|string $n, string $s = '$'): string
    {
        return $s . number_format((float)$n);
    }
}
if (!function_exists('patron_extra')) {
    function patron_extra(int $userid, string $key): int
    {
        return 0;
    }
}
$opt = getopt('', ['runs::', 'only::']);
$runs = (int)($opt['runs'] ?? 6);

/** The best answer to a turn of events, roughly, or any. */
function sim_pick(array $picks, bool $good): int
{
    if (!$good) {
        return random_int(0, 2);
    }
    $worth = fn (array $d): float => ($d['cash'] ?? 0) + ($d['fame'] ?? 0) * 0.9 + ($d['q'] ?? 0) * 6 - ($d['flaw'] ?? 0) * 0.8 - ($d['cop'] ?? 0) * 2 + ($d['soul'] ?? 0) * 0.8 + ($d['rep'] ?? 0) * 0.3 - ($d['heat'] ?? 0) * 0.4 + (isset($d['lie']) ? 20 : 0) + (isset($d['took']) ? 20 : 0);
    $best = array_map(fn (array $p): float => is_int($p[1]) ? $p[1] / 100 * $worth($p[2]) + (1 - $p[1] / 100) * $worth($p[4]) : $worth($p[1]), $picks);
    return (int)array_search(max($best), $best, true);
}

/** A year with lines and nothing else: what they put into the till, and what the workshop took out, in days of ordinary trade. */
function sim_lines(string $kind, bool $good, int $days): array
{
    $f = ['id' => random_int(1, 99999), 'kind' => $kind, 'size' => 1, 'wa' => 0, 'wb' => 0, 'till' => firm_gross(['kind' => $kind, 'size' => 1]) * 60, 'stars' => $good ? 9 : 6, 'rep' => 500, 'heat' => 0, 'state' => 'open', 'st' => []];
    $start = $f['till'];
    $s = null;
    $lines = $classics = 0;
    $from = 20000 + random_int(0, 300);
    $wait = 0;
    for ($d = $from; $d < $from + $days; $d++) {
        if (isset($f['st']['line'])) {
            $r = ['other' => 0, 'running' => 0, 'losses' => 0, 'in' => 0, 'out' => 0, 'notes' => [], 'wire' => []];
            line_day($f, $r, ['day' => $d], false);
            $f['till'] += $r['in'] - $r['out'];
            $l = &$f['st']['line'];
            if (($l['ask'] ?? null) !== null && ($good || random_int(1, 7) <= 5)) {
                line_answer($f, sim_pick(MCC_LINE_LIFE[$l['ask']][2], $good));
            }
            if ($good) {
                $l['run'] = $l['fame'] > 480 ? 'flood' : 'steady';
                if ($l['stale'] >= 75 && line_mend($f, $l, ['cash' => -MCC_LINE_REFRESH[1], 'fame' => 60]) !== null) {
                    $l['new'] = ($l['new'] ?? 0) + 1;
                    $l['stale'] = min(55, 14 * $l['new']);
                }
            }
            if (!empty($l['over'])) {
                unset($f['st']['line']);
            }
            unset($l);
        }
        if ($s === null && (!isset($f['st']['line']) || (!$good && $f['st']['line']['fame'] < 250 && $f['st']['line']['age'] > 60) || ($good && ($f['st']['line']['cls'] || ($f['st']['line']['fame'] < 400 && $f['st']['line']['age'] > 100))))) {
            $s = ['q' => 12, 'soul' => 10, 'flaw' => 12, 'lie' => 0, 'took' => 0, 'fame' => 0];
            $wait = 0;
            foreach (MCC_LINE_STAGES as $n => $stage) {
                $pick = $good ? [1 => 1, 2 => 0, 3 => 2, 4 => 0][$n] : random_int(0, 2);
                $way = $stage[2][$pick];
                line_mend($f, $s, ['cash' => -$way[0], 'q' => $way[2], 'soul' => $way[4]] + ($way[3] < 0 ? [] : ['flaw' => $way[3]]));
                if ($way[3] < 0) {
                    $s['flaw'] = (int)round($s['flaw'] * (100 + $way[3]) / 100);
                }
                $s['took'] = ($way[5] ?? null) === 'took' ? 1 : $s['took'];
                $s['lie'] = is_int($way[5] ?? null) ? $way[5] : $s['lie'];
                $s['q'] += $n === 2 && $pick === 0 ? min(12, $f['stars']) : 0;
                $wait += $way[1] + ($good ? 0 : random_int(0, 2));
                if ($n < 4 && firm_chance(55)) {
                    $p = MCC_LINE_SNAGS[array_rand(MCC_LINE_SNAGS)][1];
                    line_mend($f, $s, $p[sim_pick($p, $good)][1]);
                }
            }
        }
        if ($s !== null && $wait-- <= 0) {
            $place = MCC_LINE_PLACES[$good ? 'hall' : ['door', 'hall', 'grand'][random_int(0, 2)]];
            line_mend($f, $s, ['cash' => -$place[2]]);
            $talk = $place[3] + intdiv($s['soul'], 3) + 7 * $s['lie'];
            $s['night'] = ['who' => 'press'];
            foreach ((array)array_rand(MCC_LINE_MOMENTS, 3) as $key) {
                $m = MCC_LINE_MOMENTS[$key];
                $odds = line_odds($s, $key);
                $bold = $good ? $odds / 100 * $m[2][2] + (1 - $odds / 100) * $m[2][3] * $place[4] > $m[1][1] : random_int(0, 1) === 1;
                $talk += $bold ? (firm_chance($odds) ? $m[2][2] : (int)round($m[2][3] * $place[4])) : $m[1][1];
            }
            $old = !empty($f['st']['line']['cls']);
            $t = $good ? line_vogue(line_month($d))[0] : array_rand(MCC_LINE_TEMPERS);
            $f['st']['line'] = ['n' => 'It', 'p' => "0.0.0.{$t}", 'fame' => max(150, min(850, 130 + $talk * 5 + $s['q'] * 2)), 'age' => 0, 'stale' => 0, 'run' => 'steady', 'sum' => 0, 'cop' => 0, 'ask' => null, 'cls' => 0, 'was' => []] + $s;
            if ($old) {
                $f['st']['kept'] = array_slice([1, ...($f['st']['kept'] ?? [])], 0, MCC_LINE_KEPT[0]);
            }
            $s = null;
            $lines++;
        }
        $classics = max($classics, (int)($f['st']['line']['cls'] ?? 0));
    }
    return [($f['till'] - $start) / $days, $lines, $classics];
}

$base = ['stand' => [2174, 3599], 'garage' => [7619, 15916], 'club' => [40001, 81182], 'ships' => [111557, 242266], 'casino' => [234986, 436056]];   // tools/dev/firms.php, average and excellent
if (($opt['only'] ?? 'line') === 'line') {
    echo "A line of your own, 800 days, a day (and beside the profit of the company without it):\n";
    foreach ($base as $kind => [$avg, $best]) {
        foreach ([['chooses blindly', false, $avg], ['chooses well', true, $best]] as [$who, $good, $had]) {
            $sum = $n = $c = 0;
            for ($i = 0; $i < $runs; $i++) {
                [$a, $b, $x] = sim_lines($kind, $good, 800);
                [$sum, $n, $c] = [$sum + $a, $n + $b, $c + $x];
            }
            printf("  %-9s %-16s %9s a day, %+5.1f%% on %s; %.1f lines, a classic in %d%%\n", $kind, $who, number_format($sum / $runs), $sum / $runs / $had * 100, number_format($had), $n / $runs, $c / $runs * 100);
        }
    }
}

/** A thousand tenders in a group: how often this company wins, how it ends, and what it makes, in days of its trade. */
function sim_tenders(int $grp, string $who, int $n): array
{
    $kind = tender_words()['groups'][$grp]['kinds'][0];
    $won = $made = $spent = 0;
    $grades = [0, 0, 0, 0, 0];
    $knows = $who !== 'blind';           // 'reads' goes by the notice and by losing now and then; 'knows' has asked the clerk
    for ($k = 0; $k < $n; $k++) {
        $client = array_rand(tender_words()['clients']);
        $wants = tender_wants($client, 20000 + 91 * random_int(0, 400));
        $worth = (int)(tender_worth($grp) * random_int(85, 118) / 100);
        $houses = array_keys(array_filter(tender_words()['houses'], fn (array $h): bool => in_array($grp, $h[7], true)));
        shuffle($houses);
        $most = 0;
        foreach (array_slice($houses, 0, 3) as $h) {
            $b = tender_house_bid($h, $worth, $wants['word']);
            $most = max($most, tender_score($b, $worth, $wants, ['name' => tender_words()['houses'][$h][5], 'lean' => MCC_TENDER_COLD])['sum']);
        }
        $rank = array_flip($wants['order']);
        $bid = $who === 'reads' ? ['price' => (int)($worth * ($rank['price'] < 2 ? 0.94 : 1.0)), 'pace' => $rank['speed'] === 1 ? 'fast' : 'usual', 'promise' => array_rand(tender_words()['promises'])] : ['price' => (int)($worth * ($knows ? ($rank['price'] < 2 ? 0.96 : 1.12) : 0.98)), 'pace' => $knows ? ($rank['speed'] < 2 ? 'fast' : 'slow') : 'usual', 'promise' => $knows ? $wants['word'] : array_rand(tender_words()['promises'])];
        $cost = $worth * (MCC_TENDER_FEE + ($who === 'knows' ? 2 * MCC_TENDER_CLERK['tea'] / 3 : 0)) / 100;      // what is learned serves for a quarter: about three tenders a client
        $spent += $cost;
        if (tender_score($bid, $worth, $wants, ['stars' => $who === 'knows' ? 9 : ($knows ? 8 : 6), 'rep' => $knows ? 800 : 550, 'trust' => $who === 'knows' ? 25 : 0, 'fame' => $who === 'knows' ? 500 : 0])['sum'] <= $most) {
            continue;
        }
        $won++;
        $stake = tender_stake($worth, 1);
        $st = tender_begin($stake + intdiv($bid['price'] * MCC_TENDER_ADVANCE, 100), $bid['pace'], $bid['promise'], 0, $knows ? 8 : 2);
        while ($st['i'] < 5) {
            tender_next($st, $worth, $bid['pace']);
            $can = array_values(array_filter(array_keys(tender_ways($st, $worth)), fn (int $i): bool => tender_can($st, $worth, $i)));
            $pick = $can[random_int(0, count($can) - 1)];
            if ($knows) {
                $value = function (int $i) use ($st, $worth): float {
                    if ($st['ask'] === 'test') {
                        return $i === 0 ? 1 : 0;
                    }
                    $w = tender_words()['work'][$st['ask']][2][$i];
                    $v = fn (int $c, int $q, int $l): float => $q * ($st['q'] < 60 ? 1.1 : 0.45) - $c - 4 * $l;
                    return isset($w[5]) ? $w[1] / 100 * $v($w[2], $w[3], $w[4]) + (1 - $w[1] / 100) * $v($w[6], $w[7], $w[8]) : $v($w[1], $w[2], $w[3]);
                };
                usort($can, fn (int $a, int $b): int => $value($b) <=> $value($a));
                $pick = $can[0];
            }
            tender_take($st, $worth, $pick);
        }
        $g = tender_grade($st);
        $grades[$g]++;
        $rest = ($bid['price'] - intdiv($bid['price'] * MCC_TENDER_ADVANCE, 100)) * MCC_TENDER_GRADES[$g][1] * max(0.7, 1 - 0.03 * $st['late']);
        $made += $st['pot'] + $rest - $stake;
    }
    return ['win' => $won / $n, 'each' => $won ? $made / $won / (tender_worth($grp) / MCC_TENDER_DAYS) : 0, 'grades' => $grades, 'net' => ($made - $spent) / $n, 'won' => $won];
}

if (($opt['only'] ?? 'tender') === 'tender') {
    $n = 300 * $runs;
    echo "\nTenders, {$n} of each group. A bid every five days, two at a time at most; a day is what that comes to:\n";
    $best = [1 => [2174, 3599], [7619, 15916], [40001, 81182], [111557, 242266], [234986, 436056], [238737, 391245]];
    foreach ([1, 2, 3, 4, 5, 6] as $g) {
        foreach (['blind', 'reads', 'knows'] as $i => $who) {
            $r = sim_tenders($g, $who, $n);
            printf("  group %d %-6s wins %2.0f%%; each won brings %+5.2f days of trade; splendid/sound/poor/botched %s; %s a day, %+5.1f%% on %s\n", $g, $who, 100 * $r['win'], $r['each'],
                implode('/', array_map(fn (int $k): string => $r['won'] ? (string)round(100 * $r['grades'][$k] / $r['won']) : '-', [4, 3, 2, 1])), number_format($r['net'] / 5), $r['net'] / 5 / $best[$g][min(1, $i)] * 100, number_format($best[$g][min(1, $i)]));
        }
    }
}
