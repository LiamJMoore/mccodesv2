<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
/**
 * A year of the living city, without a database: does any power die out or win for good, do prices keep within bounds,
 * and can anybody make money out of the swings?
 *
 *     php tools/dev/living_year.php            5, 50 and 500 made-up players, several cities each
 *     php tools/dev/living_year.php --log      also prints one city's year, line by line
 *
 * It runs living_step() and the market's own sums, exactly as the game does; only the players are made up. Exits 1 if
 * anything is out of bounds, so tests/v4/living.py runs it too (with --quick).
 */
chdir(dirname(__DIR__, 2));
foreach (['helpers', 'Ui', 'Art', 'Play', 'Bonus', 'Progress', 'Combat'] as $f) {
    require_once "engine/{$f}.php";
}
foreach (['Skills', 'Happenings', 'Living', 'LivingMarket', 'LivingFolk'] as $f) {
    require_once "engine/mods/{$f}.php";
}
$quick = in_array('--quick', $argv, true);
$cities = [1 => 'Harrow Cross', 2 => 'Saltgate', 3 => 'Vesper', 4 => 'Cinderford', 5 => 'Highmere', 6 => 'Port Meridian'];
$start = living_day(strtotime('2027-01-01'));
$bad = [];

/** A made-up player's habits: which deeds they do and how often a day. */
$habits = [
    'crook' => ['crimes' => 14, 'mug' => 2, 'heists' => 0.3, 'cars_stolen' => 2, 'spend' => 1],
    'straight' => ['crafted' => 3, 'courses' => 0.05, 'votes_cast' => 0.14, 'trade_profit' => 2, 'spend' => 3],
    'hunter' => ['bounties' => 1, 'boss_damage' => 3, 'bosses' => 0.2, 'cases' => 0.7, 'hospitalise' => 1],
    'brewer' => ['barrels' => 4, 'crimes' => 5, 'races_won' => 2, 'spend' => 1],
    'digger' => ['relics' => 2, 'leave' => 2, 'crimes' => 4, 'trade_profit' => 1],
];
$runs = [];
foreach ([5, 50, 500] as $players) {
    foreach ($quick ? [11] : [11, 222, 3333, 44444] as $seed) {
        mt_srand($seed);
        $s = living_new($cities, $start - 14, $seed);
        $in = ['cities' => $cities, 'n' => 0, 'op' => [], 'weight' => [0, 0]];
        while ($s['day'] < $start) {
            [$s] = living_step($s, $in);
        }
        $people = [];
        $kinds = array_keys($habits);
        for ($i = 0; $i < $players; $i++) {
            $people[] = ['kind' => $kinds[mt_rand(0, 4)], 'city' => mt_rand(1, 6), 'busy' => mt_rand(20, 130) / 100, 's' => array_fill_keys(array_keys(MCC_POWERS), 0), 'a' => 0.0, 'b' => 0.0];
        }
        $push = $seen = $held = $low = $high = $ends = $acts = $band = [];
        $x = [9, 0, 0, 0];
        $turns = $faces = 0;
        $GLOBALS['mcc_living_ended'] = [];
        for ($d = 0; $d < 365; $d++) {
            // the players' day
            foreach ($push as $c => $goods) {
                foreach ($goods as $g => $p) {
                    $push[$c][$g] = $p * 0.25;                              // two half-lives
                }
            }
            foreach ($people as &$p) {
                $me = ['s' => $p['s']];
                foreach ($me['s'] as $f => $v) {
                    $me['s'][$f] = $v > 0 ? max(0, $v - MCC_STANDING_FADE) : min(0, $v + MCC_STANDING_FADE);
                }
                if (mt_rand(1, 40) === 1) {
                    $p['city'] = mt_rand(1, 6);
                }
                foreach ($habits[$p['kind']] as $deed => $rate) {
                    $want = $rate * $p['busy'];
                    $n = (int)floor($want) + (mt_rand(1, 1000) <= ($want - floor($want)) * 1000 ? 1 : 0);
                    if ($n < 1) {
                        continue;
                    }
                    $def = MCC_DEEDS[$deed];
                    $m = living_move($me, array_map(fn ($w) => $w * min($n, $def['most']), living_ripple($s, $def['who'])));
                    foreach (['a', 'b'] as $side) {
                        $p[$side] += max(0, $m[$s['arc'][$side]] ?? 0) / 100;
                    }
                    if (isset($def['push'])) {
                        [$g, $by] = $def['push'];
                        $push[$p['city']][$g] = market_pushed($push[$p['city']][$g] ?? 0.0, $by * min(10, $n), $s['n']);
                    }
                }
                $p['s'] = $me['s'];
            }
            unset($p);
            // the city's
            $op = [];
            foreach (array_keys(MCC_POWERS) as $f) {
                $op[$f] = array_sum(array_map(fn ($p) => $p['s'][$f], $people)) / count($people) / 100;
            }
            $month = $s['arc']['month'];
            $in = ['cities' => $cities, 'n' => $players, 'op' => $op, 'weight' => [array_sum(array_map(fn ($p) => sqrt($p['a']), $people)), array_sum(array_map(fn ($p) => sqrt($p['b']), $people))]];
            [$s, $said] = living_step($s, $in);
            if ($s['arc']['month'] !== $month) {
                foreach ($people as &$p) {
                    $p['a'] = $p['b'] = 0.0;
                }
                unset($p);
            }
            foreach ($said as $l) {
                $acts[$l['kind']] = ($acts[$l['kind']] ?? 0) + 1;
                if (in_array('--log', $argv, true) && $players === 50 && $seed === 11) {
                    echo living_date($l['day'], 'D j M') . "  {$l['text']}  [{$l['why']}]\n";
                }
            }
            foreach (MCC_POWERS as $f => $_) {
                $h = count(living_held($s, $f));
                $held[$f][] = $h;
                $low[$f] = min($low[$f] ?? 100, $s['f'][$f]['s']);
                $high[$f] = max($high[$f] ?? 0, $s['f'][$f]['s']);
            }
            foreach ($cities as $c => $_) {
                foreach (MCC_MARKET_GOODS as $g => $_g) {
                    $v = market_sum(market_parts_of($s, $g, $c, $s['day'], $push[$c][$g] ?? 0.0, array_keys(MCC_HAPPENINGS)[mt_rand(0, 9)]));
                    $x[0] = min($x[0], $v);
                    $x[1] = max($x[1], $v);
                    $x[2] += $v;
                    $x[3]++;
                    if ($v < 0.6 || $v > 1.6 || !is_finite($v)) {
                        $bad[] = "{$players} players: {$g} in city {$c} at {$v}";
                    }
                }
            }
        }
        foreach ($people as $p) {
            foreach ($p['s'] as $v) {
                $b = living_band($v / 100);
                $band[$b ?? 'none'] = ($band[$b ?? 'none'] ?? 0) + 1;
            }
            if (min($p['s']) >= MCC_STANDING_FRIEND * 100) {
                $bad[] = 'somebody is friends with everybody';
            }
        }
        foreach (MCC_POWERS as $f => $_) {
            $most = max($held[$f]);
            $none = 0;                                                       // the longest run of days with nothing
            $run = 0;
            foreach ($held[$f] as $h) {
                $run = $h === 0 ? $run + 1 : 0;
                $none = max($none, $run);
            }
            if ($most > 4) {
                $bad[] = "{$players} players, seed {$seed}: {$f} held {$most} cities at once";
            }
            if ($none > 150) {
                $bad[] = "{$players} players, seed {$seed}: {$f} held nothing for {$none} days running";
            }
            $runs[] = [$players, $seed, $f, round($low[$f]), round($high[$f]), round(array_sum($held[$f]) / 365, 2), $most, $none];
        }
        $e = array_count_values(array_column($GLOBALS['mcc_living_ended'], 'ending'));
        ksort($acts);
        printf("%3d players, seed %-6d prices %.2f to %.2f, average %.3f | endings %s | %s | bands %s\n", $players, $seed, $x[0], $x[1], $x[2] / $x[3], json_encode($e), json_encode($acts), json_encode($band));
    }
}
echo "\nplayers  power    strength      cities held on average, at most, longest with none (days)\n";
foreach ([5, 50, 500] as $n) {
    foreach (MCC_POWERS as $f => $_) {
        $r = array_values(array_filter($runs, fn ($r) => $r[0] === $n && $r[2] === $f));
        printf("%7d  %-7s  %3d to %3d    %.2f  %d  %d\n", $n, $f, min(array_column($r, 3)), max(array_column($r, 4)), array_sum(array_column($r, 5)) / count($r), max(array_column($r, 6)), max(array_column($r, 7)));
    }
}

// ---- can the swings be milked? Every item and recipe in the ready-made city, bought at the cheapest a shop can ever be and sold at the dearest
$items = (require 'engine/world/items.php');
$margin = 0;
foreach ($items['items'] as $key => $i) {
    [$name, , $buy, $sell] = $i;
    $least = $buy > 0 ? (int)ceil($buy * MCC_MARKET_BUY[0]) : null;
    $most = (int)floor($sell * ($buy > 0 ? MCC_MARKET_SELL[1] : 1));
    if ($least !== null && market_fair($buy, $sell, true)) {
        $margin = max($margin, $most / $least);
        if ($most >= $least && $sell >= 10) {
            $bad[] = "{$name} can be bought for {$least} and sold for {$most}";
        }
    }
}
foreach ($items['recipes'] as [$name, $makes, $qty, , $fee, $needs]) {
    $spent = $fee;
    foreach ($needs as $k => $n) {
        $i = $items['items'][$k];
        $spent += $n * ($i[2] > 0 ? $i[2] * MCC_MARKET_BUY[0] : $i[3]);
    }
    $i = $items['items'][$makes];
    $got = $qty * $i[3] * ($i[2] > 0 ? MCC_MARKET_SELL[1] : 1);
    $margin = max($margin, $got / $spent);
    if ($got >= $spent) {
        $bad[] = "{$name} costs {$spent} to make and sells for {$got}";
    }
}
printf("\nBest possible round trip through the shops: %d%% of the money comes back.\n", $margin * 100);
if (function_exists('folk_worth')) {
    foreach (folk_worth() as $line) {
        echo $line . "\n";
        if (str_starts_with($line, 'BAD')) {
            $bad[] = $line;
        }
    }
}
foreach (array_unique($bad) as $b) {
    echo "BAD   {$b}\n";
}
echo $bad ? '' : "Everything stayed within bounds.\n";
exit($bad ? 1 : 0);
