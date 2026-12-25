<?php
/**
 * A year of every kind of company under three owners:  php tools/dev/firms.php [--runs=20] [--days=365] [--kind=rig] [--size=1] [--rivals=0] [--loops] [--turns=one|help|spite] [--residents]
 *
 *   neglect    looks in once a week, touches nothing but what has stopped, hired hands only
 *   average    looks in five days in seven, half the posts held by decent players, sensible settings, no timing
 *   excellent  looks in every day, every post held by a good player on good pay, reads the forecast and the prices
 * --turns adds what players who work there see to each day (engine/mods/FirmTurn.php): one of them choosing as it comes, the most that all of them together can add, or the most they can spoil.
 *
 * It runs engine/mods/Firm*.php as the game does and needs no database. --loops tries to make money out of nothing.
 * --residents plays the companies residents run (engine/mods/ResidentFirms.php) instead: what they earn, and when they close.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
foreach (['FirmKinds', 'FirmMarket', 'FirmDay', 'FirmRig', 'FirmEvents', 'FirmPeople', 'FirmTurn'] as $file) {
    require "{$root}/engine/mods/{$file}.php";
}
if (!function_exists('money_formatter')) {
    function money_formatter(int|float|string $n, string $s = '$'): string
    {
        return $s . number_format((float)$n);
    }
}
if (!function_exists('patron_extra')) {                              // no database here, so nobody has bought anything
    function patron_extra(int $userid, string $key): int
    {
        return 0;
    }
}
$opt = getopt('', ['runs::', 'days::', 'kind::', 'size::', 'rivals::', 'loops', 'turns::', 'residents']);
[$runs, $days, $size, $rivals] = [(int)($opt['runs'] ?? 20), (int)($opt['days'] ?? 365), (int)($opt['size'] ?? 1), (float)($opt['rivals'] ?? 0)];

/** What a choice is worth, roughly, in ordinary days' takings: how a good owner picks. */
function sim_worth(array $effects): float
{
    $sum = 0.0;
    foreach ($effects as $x) {
        $sum += match ($x[0]) { 'till' => $x[1] / 100, 'trade' => $x[1] / 100 * $x[2] * 0.6, 'odds' => $x[1] / 100 * sim_worth($x[2]) + (1 - $x[1] / 100) * sim_worth($x[3]), 'rep' => $x[1] / 1000 * 4, 'cond' => $x[1] / 1000 * 2, 'morale' => $x[1] / 100 * 1.2, 'heat' => -$x[1] / 1000 * 1.5, 'stock' => $x[1] * 0.2, default => 0 };
    }
    return $sum;
}

/** One owner's morning. */
function sim_tend(array &$f, string $who, int $day, array $env, array $next, float $crew): void
{
    $k = $f['kind'];
    $f['tended'] = $day;
    $good = $who === 'excellent';
    $u = &$f['st']['units'];
    if (($ev = $f['st']['event'] ?? null) !== null && $who !== 'neglect') {
        $picks = MCC_FIRM_EVENTS[$ev['key']]['picks'];
        if ($good) {
            usort($picks, fn ($a, $b) => sim_worth($b[1]) <=> sim_worth($a[1]));
        }
        firm_event_apply($f, $picks[$good ? 0 : random_int(0, 2)][1]);
        $f['st']['event'] = null;
        $f['st']['event_day'] = $day;
    }
    if ($good && MCC_FIRMS[$k]['uses'] !== null) {                                     // buys ahead when goods are cheap
        $g = MCC_FIRMS[$k]['uses'][0];
        $need = firm_goods_for($g, firm_gross($f) * MCC_FIRMS[$k]['uses'][1]);
        $want = ($env['price'][$g] < MCC_FIRM_GOODS[$g]['base'] * 0.95 ? 11 : 3) * $need - (int)($f['st']['stock'][$g] ?? 0);
        $n = max(0, min($want, (int)($f['till'] * 0.5 / ($env['price'][$g] * MCC_FIRM_WHOLESALE))));
        $f['till'] -= (int)ceil($n * $env['price'][$g] * MCC_FIRM_WHOLESALE);
        $f['st']['stock'][$g] = (int)($f['st']['stock'][$g] ?? 0) + $n;
    }
    if ($good && ($m = MCC_FIRMS[$k]['makes']) !== null) {
        $f['usual'] = ($f['usual'] ?? $env['price'][$m]) * 0.93 + $env['price'][$m] * 0.07;          // holds out for what has been usual lately, not for what it was before there were rivals
        $f['st']['ask'] = $f['till'] > firm_gross($f) ? (int)($f['usual'] * 0.98) : 0;
    }
    if ($who === 'neglect') {
        if ($k === 'rig') {
            sim_rig($f, $who, $day, $env, $crew);
        }
        return;
    }
    switch ($k) {
        case 'stand': $f['st']['plan'] = $good ? ['thin', 'usual', 'tall'][$next['news']] : 'usual'; break;
        case 'cart': $f['st']['roster'] = 'sssdttp';
            if (!$good) { $f['st']['roster'] = 'ssddtpp'; }
            elseif (in_array($next['sky'], ['rain', 'storm'], true)) { $f['st']['roster'][firm_dow($day + 1) - 1] = 's'; }
            break;
        case 'garage': $f['st']['plan'] = $good ? ($f['heat'] < 280 ? 'night' : ($f['rep'] < 800 ? 'fine' : 'quick')) : 'honest'; break;
        case 'laundry': $f['st']['plan'] = $good ? 'late' : 'day'; $f['wash'] = $good ? ($f['heat'] < 300 ? 2 : 0) : 1; break;
        case 'press': foreach ($u as $i => &$m) { if (($m['left'] ?? 0) <= 0 || $m['t'] !== 'book') { $m = ['t' => $good ? ['posters', 'book', 'papers', 'book', 'papers', 'book', 'papers'][$i] : ['papers', 'posters', 'papers', 'book', 'papers', 'papers', 'papers'][$i], 'left' => 5]; } } break;
        case 'brewery': foreach ($u as $i => &$m) { $m['next'] = $good && ($i % 2 || $day > 20040) ? 'reserve' : 'stout'; } break;
        case 'club': $f['st']['roster'] = $good ? 'bbssnns' : 'bbbssnb'; $f['wash'] = $good ? ($f['heat'] < 300 ? 2 : 0) : 0; break;
        case 'trucks': foreach ($u as $i => &$m) { $m['t'] = $m['t'] === 'yard' && $m['c'] < 90 ? 'yard' : ($m['c'] < ($good ? 45 : 30) ? 'yard' : ($good ? 'night' : ($i % 2 ? 'coast' : 'town'))); } break;
        case 'studio': foreach ($u as &$m) { if ($m['t'] === 'rent') { $g = $good ? array_search(max($v = array_intersect_key($env['price'], MCC_FIRM_TITLES)), $v, true) : array_rand(MCC_FIRM_TITLES); $m = firm_picture($g, $good ? 'lavish' : 'proper'); } } break;
        case 'ships': foreach ($u as $i => &$m) { $lanes = ['coast' => 0.95, 'channel' => 1.04, 'ocean' => 1.16]; foreach ($lanes as $l => &$v) { $v *= $env['price'][$l] / 100; } unset($v);
            $m['t'] = $m['c'] < ($good ? 50 : 30) ? 'dock' : ($good ? array_search(max($lanes), $lanes, true) : ['coast', 'channel', 'ocean'][$i % 3]); $m['under'] = $good && $f['heat'] < 200 ? 1 : 0; } break;
        case 'mine': foreach ($u as &$m) { if ($m['t'] !== 'deepen') { $m['t'] = $m['g'] < ($good ? 92 : 65) ? 'deepen' : ($m['props'] < ($good ? 58 : 40) ? 'prop' : ($m['props'] > 85 || $m['t'] === 'dig' ? 'dig' : 'prop')); } } break;
        case 'airline': foreach (['capital', 'overseas'] as $n => $l) { $c = (int)(MCC_FIRMS['airline']['price'] * MCC_FIRM_TASKS['airline'][$l]['licence'] / 100); if (!in_array($l, $f['st']['licences'], true) && $f['till'] > $c * 1.5) { $f['till'] -= $c; $f['st']['licences'][] = $l; $f['licence'] = ($f['licence'] ?? 0) + $c; } }
            $can = [...array_reverse($f['st']['licences']), 'hop']; foreach ($u as $i => &$m) { $m['t'] = $m['t'] === 'hangar' && $m['c'] < 88 ? 'hangar' : ($m['c'] < ($good ? 55 : 35) ? 'hangar' : $can[$i % count($can)]); } break;
        case 'casino': foreach ($u as $i => &$m) { $m['t'] = $good ? ['salon', 'cards', 'wheel', 'cards', 'slots', 'wheel', 'salon', 'slots'][$i] : ['slots', 'cards', 'wheel'][$i % 3]; } $f['st']['limit'] = $good ? 'high' : 'mid'; $f['wash'] = $good && $f['heat'] < 300 ? 2 : 0; break;
        case 'rig': sim_rig($f, $who, $day, $env, $crew); break;
    }
}

function sim_rig(array &$f, string $who, int $day, array $env, float $crew): void
{
    $good = $who === 'excellent';
    foreach ($f['st']['units'] as $i => $w) {
        if ($i > 0 && empty($f['st']['oil'])) {
            continue;                                                                     // one well at a time until the first oil
        }
        if ($w['s'] === 'kick') {
            [$a, $b] = [[], []];
            rig_answer($f, $i, false, $crew, $a, $b);
            $w = $f['st']['units'][$i];
        }
        if ($w['s'] === 'blown' && $f['till'] > $w['cost']) {
            $f['till'] -= $w['cost'];
            $w = $f['st']['units'][$i] = ['s' => 'empty'];
        }
        if ($w['s'] === 'dry' || ($w['s'] === 'flow' && $w['left'] < ($good ? 90000 : 80000))) {
            $w = $f['st']['units'][$i] = ['s' => 'empty'];
        }
        if ($w['s'] === 'empty' && $f['till'] > (empty($f['st']['oil']) ? 1800000 : 2300000)) {
            $best = null;                                                                 // looks at some plots, with readings, and takes the one that promises most for its price
            for ($n = 0; $n < ($good ? 6 : ($who === 'average' ? 3 : 1)); $n++) {
                $p = rig_plot_new() + ['id' => 1, 'name' => 'A plot'];
                $reads = $good ? 3 : ($who === 'average' ? 1 : 0);
                $est = ['poor' => 90000, 'fair' => 260000, 'good' => 420000][$p['word']];
                for ($s = 0, $sum = 0; $s < $reads; $s++) {
                    $sum += rig_reading($p['size'], $good ? 1.08 : MCC_FIRM_HAND);
                }
                $f['till'] -= MCC_RIG_SURVEY * $reads;
                $est = $reads ? $sum / $reads : $est;
                $value = $est * 24 - MCC_RIG_ASK[$p['word']] * ($good ? 1.15 : MCC_RIG_NOW);
                if ($best === null || $value > $best[0]) {
                    $best = [$value, $p, (int)(MCC_RIG_ASK[$p['word']] * ($good ? 1.15 : MCC_RIG_NOW))];
                }
            }
            $f['till'] -= $best[2];
            $f['st']['units'][$i] = rig_well($best[1]) + ['on' => 1];
            $w = $f['st']['units'][$i];
        }
        if ($w['s'] === 'drill' && $w['ready'] === 0) {
            rig_drill($f, $i, 'steady', firm_midnight($day) - 43200);
            $f['st']['units'][$i]['on'] = 1;
        }
        if ($w['s'] === 'flow') {
            $f['st']['units'][$i]['choke'] = $good && $env['price']['oil'] > 88 ? 'hard' : 'steady';
        }
    }
}

/** One worker, one day: any of the things that come up at the trade's first post, and any of the choices. */
function sim_turn(string $kind): string
{
    static $pool = [];
    $pool[$kind] ??= array_values(array_merge(...array_values(firm_turn_pool($kind, array_key_first(MCC_FIRMS[$kind]['posts'])))));
    $t = $pool[$kind][array_rand($pool[$kind])];
    $c = $t[random_int(3, count($t) - 1)];
    return is_int($c[2]) ? (firm_chance($c[2]) ? $c[3] : $c[4]) : $c[2];
}

/** Play a company. Returns its profit for each day; the owner takes nothing out, so the till shows it all. */
function sim_year(string $kind, string $who, int $size, int $days, float $rivals): array
{
    global $opt;
    $k = MCC_FIRMS[$kind];
    $f = ['kind' => $kind, 'name' => 'The Works', 'size' => $size, 'wa' => $size > 1 ? 2 : 0, 'wb' => $size > 1 ? 2 : 0, 'price' => 100, 'ads' => 0, 'upkeep' => 1, 'train' => 0, 'cover' => 0, 'wash' => 0, 'rough' => 0, 'rep' => 400, 'cond' => 900,
        'morale' => 50, 'heat' => 0, 'stars' => 5, 'pull' => 100, 'state' => 'open', 'till' => intdiv($k['price'] * $k['float'], 100), 'tended' => 20000, 'st' => firm_state_new($kind, $size)];
    $float = $f['till'];
    if ($who !== 'neglect') {
        $f = array_merge($f, $who === 'average' ? ['ads' => 1, 'train' => 1, 'cover' => 1, 'price' => 100] : ['ads' => 2, 'train' => 1, 'cover' => 1, 'upkeep' => 2, 'price' => in_array($kind, ['garage', 'airline', 'club'], true) ? 100 : 98]);
    }
    $staff = [];
    $uid = 1;
    foreach (firm_places($kind, $size) as $post => $n) {
        for ($i = 0; $i < $n; $i++, $uid++) {
            if ($who === 'excellent' || ($who === 'average' && $uid % 2 === 1)) {
                $staff[] = ['userid' => $uid, 'post' => $post, 'wage' => (int)($k['posts'][$post][4] * ($who === 'excellent' ? 1.45 : 1.25)), 'q' => $who === 'excellent' ? 1.08 : 0.93];
            }
        }
    }
    $price = firm_prices_next([]);
    $news = [firm_throw_news(), firm_throw_news()];
    $sky = [firm_throw_sky(), firm_throw_sky()];
    $out = ['net' => [], 'stars' => [], 'floatless' => 0, 'worst' => 0, 'quiet' => 0];
    $week = $black = 0;
    for ($d = 20000; $d < 20000 + $days; $d++) {
        $env = ['day' => $d, 'dow' => firm_dow($d), 'sky' => $sky[0], 'news' => $news[0], 'price' => $price, 'crowd' => firm_crowd(1 + $rivals, 20)];
        if ($kind === 'rig' && $f['till'] < 1900000 && empty($f['st']['oil'])) {                 // a dry start: the owner digs into their own pocket
            $out['put'] = ($out['put'] ?? 0) + 2000000;
            $f['till'] += 2000000;
        }
        $before = $f['till'];
        $crew = firm_crew($f, $staff);
        $looks = $who === 'excellent' || ($who === 'average' && firm_dow($d) <= 5) || ($d - 20000) % 7 === 0;
        if ($looks) {
            sim_tend($f, $who, $d, $env, firm_forecast($d, ['news' => $news[0], 'sky' => $sky[0]]), $crew);
        }
        if ($kind === 'rig') {
            rig_due_all($f, firm_midnight($d), $env['sky'], $crew);
        }
        $here = $kind === 'rig' && empty($f['st']['oil']) ? [] : $staff;       // nobody signs people on for a rig with no oil
        if (($opt['turns'] ?? '') !== '') {                       // what players who work there see to: as much as they are let, every day of the year, or as badly as they can
            firm_turns_count($f, match ($opt['turns']) { 'one' => [sim_turn($kind)], 'help' => [['T3', 'R3', 'C3'][$d % 3]], default => ['t2', 'r2', 'c2', 'm2', 'h2'] }, $d);
        }
        [$f, $r] = firm_day($f, $here, $env);
        $notes = [];
        firm_event_turn($f, $d, $notes);
        $net = $f['till'] - $before;
        $out['net'][] = $net;
        $week += $net;
        $black += $net >= 0 ? 1 : 0;
        if (firm_dow($d) === 7) {
            $f['stars'] = firm_standing($f, $week, $black, $crew);
            $out['stars'][] = $f['stars'];
            $week = $black = 0;
        }
        if ($f['state'] !== 'open') {
            $out['quiet']++;
            $f['state'] = 'open';
        }
        $price = firm_prices_next($price, [$kind => firm_crowd(1 + $rivals, 20)]);
        array_shift($news); $news[] = firm_throw_news();
        array_shift($sky); $sky[] = firm_throw_sky();
    }
    $out['licence'] = $f['licence'] ?? 0;
    $out['f'] = $f;
    return $out;
}

if (isset($opt['loops'])) {
    echo "What two friends get back for every $1,000 they put in between them. All must be under $1,000.\n";
    $worst = 0;
    $row = function (string $what, float $back) use (&$worst): void {
        $worst = max($worst, $back);
        printf("  %-86s $%s\n", $what, number_format($back));
    };
    $row('goods ordered from the city and sold back to it, if any one company could do both', 1000 * MCC_FIRM_CITY_PAYS / MCC_FIRM_WHOLESALE);
    $row('goods ordered from the city, and the company closed for what its store fetches', 1000 * MCC_FIRM_STOCK_BACK / 100 / MCC_FIRM_WHOLESALE);
    $row('made goods sold to a friend by contract, who closes with them (the city would pay ' . 1000 * MCC_FIRM_CITY_PAYS . ')', 1000 * MCC_FIRM_STOCK_BACK / 100);
    foreach (MCC_FIRMS as $key => $k) {                          // the opening float comes out again, and half of the price
        $row('open a ' . strtolower($k['name']) . ', empty the till and close it', 10 * $k['float'] + 10 * MCC_FIRM_CLOSE_PERCENT);
        if ($k['uses'] !== null) {                               // filled when goods are as cheap as they ever get, closed when they are back
            $store = firm_store_room(['kind' => $key, 'size' => 1, 'wa' => 0, 'wb' => 0]) * MCC_FIRM_GOODS[$k['uses'][0]]['base'];
            $row('  with its store filled at the lowest price there can be', 1000 * ($k['price'] * ($k['float'] + MCC_FIRM_CLOSE_PERCENT) / 100 + $store * MCC_FIRM_STOCK_BACK / 100) / ($k['price'] + $store * 0.4 * MCC_FIRM_WHOLESALE));
        }
        $f = ['kind' => $key, 'size' => MCC_FIRM_SIZE_MAX, 'wa' => 3, 'wb' => 3];
        $paid = $k['price'] + array_sum(MCC_FIRM_SIZE_COST) * $k['price'] / 100 + 2 * array_sum(MCC_FIRM_WORK_COST) * $k['price'] / 100;
        $row('  the same, built up as far as it goes', 1000 * (firm_worth($f) * MCC_FIRM_CLOSE_PERCENT / 100 + $k['price'] * $k['float'] / 100) / $paid);
    }
    echo "A contract, a wage, a guard's price and the sale of a company move money from one player to another: what one gets is what the other put down.\n",
        $worst < 1000 ? "Nothing prints money.\n" : "SOMETHING PRINTS MONEY.\n";
    exit($worst < 1000 ? 0 : 1);
}
if (isset($opt['residents'])) {
    require "{$root}/engine/helpers.php";
    require "{$root}/engine/ResidentHooks.php";
    require "{$root}/engine/mods/FirmDesk.php";
    require "{$root}/engine/mods/ResidentSway.php";
    require "{$root}/engine/mods/ResidentFirms.php";
    printf("%d companies of each, for up to %d days, with one person on the books. 'A day' is profit; the rest are companies closed: badly, because the owner had enough, or shuttered.\n%-18s", $runs, $days, 'kind');
    foreach (['a good owner', 'a slack one'] as $who) {
        printf('| %-14s %8s %5s %7s %5s %7s ', $who, 'a day', 'bad', 'enough', 'shut', 'median');
    }
    echo "\n";
    foreach (array_keys(MCC_RESIDENT_FIRM_NAMES) as $kind) {
        printf('%-18s', MCC_FIRMS[$kind]['name']);
        foreach ([0, 1] as $slack) {
            $ends = ['bad' => 0, 'enough' => 0, 'shut' => 0];
            $lived = [];
            $net = $n = 0;
            for ($i = 0; $i < $runs; $i++) {
                $f = ['kind' => $kind, 'name' => 'The Works', 'size' => 1, 'wa' => 0, 'wb' => 0, 'price' => 100, 'ads' => 0, 'upkeep' => 1, 'train' => 0, 'cover' => 0, 'wash' => 0, 'rough' => 0, 'rep' => 400, 'cond' => 900, 'morale' => 50, 'heat' => 0,
                    'stars' => 5, 'pull' => 100, 'state' => 'open', 'till' => intdiv(MCC_FIRMS[$kind]['price'] * MCC_FIRMS[$kind]['float'], 100), 'tended' => 20000, 'st' => ['slack' => $slack] + firm_state_new($kind, 1)];
                $post = array_key_first(MCC_FIRMS[$kind]['posts']);
                $staff = [['userid' => 1, 'post' => $post, 'wage' => MCC_FIRMS[$kind]['posts'][$post][4], 'q' => 0.85]];
                resident_firm_run($f);
                $price = firm_prices_next([]);
                $weeks = [];
                $week = $black = 0;
                for ($d = 20001; $d <= 20000 + $days; $d++) {
                    $price = firm_prices_next($price);
                    [$f, $r] = firm_day($f, $staff, ['day' => $d, 'dow' => firm_dow($d), 'sky' => firm_throw_sky(), 'news' => firm_throw_news(), 'price' => $price, 'crowd' => 1.0]);
                    $x = $r['sales'] + $r['other'] - $r['goods'] - $r['wages'] - $r['hands'] - $r['running'] - $r['fees'] - $r['upkeep'] - $r['losses'];
                    [$net, $n, $week, $black] = [$net + $x, $n + 1, $week + $x, $black + ($x >= 0 ? 1 : 0)];
                    if (firm_dow($d) === 7) {
                        $f['stars'] = firm_standing($f, (int)$week, $black, firm_crew($f, $staff));
                        $weeks = [$f['stars'], ...array_slice($weeks, 0, 1)];
                        $week = $black = 0;
                    }
                    if ($f['state'] !== 'open') {
                        $ends['shut']++;
                        break;
                    }
                    $why = resident_firm_fails($f, $d - 20000, $weeks, false);
                    if ($why !== '') {
                        $ends[str_contains($why, 'well enough') ? 'enough' : 'bad']++;
                        break;
                    }
                    if (!$slack || $d - $f['tended'] >= 5) {
                        $f['tended'] = $d;
                        resident_firm_run($f);
                        if (!$slack && $f['cond'] < 600) {
                            $f['till'] -= (int)round(firm_gross($f) * (950 - $f['cond']) / 1000 * 1.6);
                            $f['cond'] = 950;
                        }
                        $keep = resident_firm_float($f, $staff[0]['wage']);
                        if ((int)($f['st']['arrears'] ?? 0) === 0 && $f['till'] - $keep >= firm_gross($f) / 4) {
                            $f['till'] = $keep;
                        }
                    }
                }
                $lived[] = $d - 20000;
            }
            sort($lived);
            printf('| %-14s %8s %5d %7d %5d %6dd ', '', number_format($net / max(1, $n)), $ends['bad'], $ends['enough'], $ends['shut'], min($days, $lived[intdiv($runs, 2)]));
        }
        echo "\n";
    }
    exit(0);
}
printf("%d years of each, size %d, %.0f rivals of the same size. Profit a day over the whole year, in the till after everything; 'back' is the day the opening price has been earned.\n", $runs, $size, $rivals);
printf("%-17s %5s %11s | %-31s | %-31s | %-31s\n%-35s | %9s %10s %5s %4s | %9s %10s %5s %4s | %9s %10s %5s %4s\n", 'kind', 'level', 'price', 'neglect', 'average', 'excellent', '', 'a day', 'a year', 'back', 'std', 'a day', 'a year', 'back', 'std', 'a day', 'a year', 'back', 'std');
foreach (MCC_FIRMS as $key => $k) {
    if (isset($opt['kind']) && $opt['kind'] !== $key) {
        continue;
    }
    $cost = firm_worth(['kind' => $key, 'size' => $size, 'wa' => $size > 1 ? 2 : 0, 'wb' => $size > 1 ? 2 : 0]);
    $puts = [];
    printf('%-17s %5d %11s', $k['name'], $k['level'], number_format($cost));
    foreach (['neglect', 'average', 'excellent'] as $who) {
        $sum = 0;
        $back = [];
        $stars = [];
        $quiet = $put = 0;
        for ($i = 0; $i < $runs; $i++) {
            $y = sim_year($key, $who, $size, $days, $rivals);
            $sum += array_sum($y['net']);
            $run = -$cost;
            $put += $y['put'] ?? 0;
            $at = null;
            foreach ($y['net'] as $d => $n) {
                $run += $n;
                if ($run >= 0) {
                    $at = $d + 1;
                    break;
                }
            }
            $back[] = $at ?? 9999;
            $stars[] = array_sum($y['stars']) / max(1, count($y['stars']));
            $quiet += $y['quiet'];
        }
        sort($back);
        printf(' | %9s %10s %5s %4.1f%s', number_format($sum / $runs / $days), number_format($sum / $runs), $back[intdiv($runs, 2)] === 9999 ? '-' : $back[intdiv($runs, 2)] . 'd', array_sum($stars) / $runs, $quiet ? '!' : '');
        $puts[] = $put / $runs;
    }
    echo array_sum($puts) > 0 ? '   put in on top: ' . implode(' / ', array_map(fn ($n) => number_format($n), $puts)) : '', "\n";
}
