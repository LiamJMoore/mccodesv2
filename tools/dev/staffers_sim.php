<?php
/**
 * What hiring people by name does to a company's money:  php tools/dev/staffers_sim.php [--runs=8] [--days=365] [--kind=club] [--size=1] [--tell]
 *
 * Each kind of company is played for years, twice, by the same owner with no players working there: once with hired hands without names, as it always was,
 * and once with every place filled from the bench, a foreman when one has served long enough, and an answer to every matter that comes up.
 *   plain     asks two questions, answers whatever comes at random but never the worst road
 *   careful   hires on skill, looks into things before deciding, pays people what they are worth
 * The figures should stay within a few percent of each other, and players must be worth more than either (the last column has half the posts held by decent players).
 * --tell prints what happened in the first year. No database.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$opt = getopt('', ['runs::', 'days::', 'kind::', 'size::', 'tell']);
$keep = $_SERVER['argv'];
$argv = $_SERVER['argv'] = ['firms.php'];
$mine = [(int)($opt['runs'] ?? 8), (int)($opt['days'] ?? 365), (int)($opt['size'] ?? 1), $opt['kind'] ?? ''];
if (!function_exists('patron_extra')) {
    function patron_extra(...$x): int
    {
        return 0;
    }
}
$root = dirname(__DIR__, 2);
require "{$root}/engine/Art.php";
foreach (['FirmKinds', 'FirmMarket', 'FirmDay', 'FirmRig', 'FirmEvents', 'FirmPeople', 'FirmThreads'] as $file) {
    require_once "{$root}/engine/mods/{$file}.php";
}
function money_formatter(int|float|string $n, string $s = '$'): string
{
    return $s . number_format((float)$n);
}
/** The owner's morning is the one in firms.php: its functions, without its table. */
$src = file_get_contents(__DIR__ . '/firms.php');
$from = strpos($src, '/** What a choice is worth');
eval(substr($src, $from, strpos($src, '/** Play a company.') - $from));

/** The owner sees to their people. */
function staff_tend(array &$f, string $who, int $day, int &$seed, array $players, array &$did): void
{
    $careful = $who === 'careful';
    foreach (firm_places($f['kind'], (int)$f['size']) as $post => $n) {
        $have = count(array_filter(firm_hands($f), fn (array $h): bool => $h['p'] === $post && $h['id'] !== (int)($f['st']['fore'] ?? 0)));
        for ($i = $have; $i < $n - ($players[$post] ?? 0); $i++) {
            $bench = [];
            for ($j = 0; $j < ($careful ? 4 : 1); $j++) {
                $bench[] = hand_new(++$seed * 7919, $f['kind'], $day, $post);
            }
            usort($bench, fn (array $a, array $b): int => $b['k'] - $b['v'] <=> $a['k'] - $a['v']);
            $h = $bench[0];
            $h['id'] = $seed;
            $f['st']['hands'][] = $h;
        }
    }
    foreach (firm_hands($f) as $i => $h) {
        $am = (int)($f['st']['fore'] ?? 0) === $h['id'];
        if ($careful && $h['w'] < hand_fair($h, $f['kind'], $am) * 0.97) {
            $f['st']['hands'][$i]['w'] = hand_fair($h, $f['kind'], $am);
        }
        if ($careful && empty($f['st']['fore']) && $day - $h['d'] >= MCC_HAND_FORE_DAYS && $h['l'] >= 60) {
            $f['st']['fore'] = $h['id'];
            $f['st']['fore_day'] = $day;
            $did['foreman'] = ($did['foreman'] ?? 0) + 1;
        }
    }
    if ($careful && firm_hands($f) && $day % 2 === 0) {
        hand_feel($f, firm_hands($f)[$day % count(firm_hands($f))]['id'], 4, 'word', $day);
    }
    if (($v = firm_thread_view($f)) === null || !$v['picks']) {
        return;
    }
    $key = $f['st']['thread']['key'];
    $picks = $v['picks'];
    $bad = ['no', 'heavy', 'scab', 'self', 'blame', 'police', 'pay', 'none', 'law'];
    $go = array_values(array_diff(array_keys($picks), $bad)) ?: array_keys($picks);
    $pick = $go[random_int(0, count($go) - 1)];
    if ($careful) {
        $pick = match ($key) { 'theft' => isset($picks['ask']) && count($f['st']['thread']['got']) < 2 ? 'ask' : 'notice', 'accident' => 'own', 'poach' => 'talk', 'caught' => 'keep', 'strike' => 'settle', default => $pick };
        $pick = isset($picks[$pick]) ? $pick : $go[0];
    }
    $list = array_keys($picks[$pick]['who'] ?? [0 => '']);
    $on = $pick === 'offer' ? (int)round($f['st']['thread']['ask'] * ($careful ? 0.6 : random_int(25, 100) / 100)) : $list[random_int(0, count($list) - 1)];
    $said = firm_thread_do($f, $pick, max($pick === 'offer' ? 1 : 0, $on), $day);
    $did[$key] = ($did[$key] ?? 0) + 1;
    if (isset($GLOBALS['opt']['tell'])) {
        echo firm_date($day), "  {$v['title']}: {$v['text']}\n      > {$picks[$pick]['say']}\n        {$said}\n";
    }
}

function staff_year(string $kind, string $who, int $size, int $days, int $run): array
{
    $k = MCC_FIRMS[$kind];
    $f = ['id' => $run, 'kind' => $kind, 'name' => 'The Works', 'size' => $size, 'wa' => $size > 1 ? 2 : 0, 'wb' => $size > 1 ? 2 : 0, 'price' => 100, 'ads' => 1, 'upkeep' => 1, 'train' => 1, 'cover' => 1, 'wash' => 0, 'rough' => 0, 'rep' => 400, 'cond' => 900, 'morale' => 50, 'heat' => 0, 'stars' => 5, 'pull' => 100,
        'state' => 'open', 'till' => intdiv($k['price'] * $k['float'], 100), 'tended' => 20000, 'st' => firm_state_new($kind, $size)];
    $players = [];
    $staff = [];
    if ($who === 'players') {
        $uid = 1;
        foreach (firm_places($kind, $size) as $post => $n) {
            for ($i = 0; $i < $n; $i++, $uid++) {
                if ($uid % 2) {
                    $staff[] = ['userid' => $uid, 'post' => $post, 'wage' => (int)($k['posts'][$post][4] * 1.25), 'q' => 0.93];
                }
            }
        }
    }
    $price = firm_prices_next([]);
    [$news, $sky] = [[firm_throw_news(), firm_throw_news()], [firm_throw_sky(), firm_throw_sky()]];
    $sum = $week = $black = $quality = $n = $skill = $mood = 0;
    $did = [];
    $seed = $run * 100003;
    for ($d = 20000; $d < 20000 + $days; $d++) {
        $env = ['day' => $d, 'dow' => firm_dow($d), 'sky' => $sky[0], 'news' => $news[0], 'price' => $price, 'crowd' => firm_crowd(1, 20)];
        if ($kind === 'rig' && $f['till'] < 1900000 && empty($f['st']['oil'])) {
            $f['till'] += 2000000;
        }
        $before = $f['till'];
        if (firm_dow($d) <= 5) {
            if (in_array($who, ['plain', 'careful'], true)) {
                $f['tended'] = $d;
                staff_tend($f, $who, $d, $seed, $players, $did);
            }
            sim_tend($f, 'average', $d, $env, firm_forecast($d, ['news' => $news[0], 'sky' => $sky[0]]), firm_crew($f, $staff));
        }
        $crew = firm_crew($f, $staff);
        if ($kind === 'rig') {
            rig_due_all($f, firm_midnight($d), $env['sky'], $crew);
        }
        [$f, $r] = firm_day($f, $staff, $env);
        $notes = [];
        firm_event_turn($f, $d, $notes);
        if (isset($GLOBALS['opt']['tell'])) {
            foreach (array_merge($r['notes'], $notes) as $x) {
                echo firm_date($d), "  . {$x}\n";
            }
            foreach ($f['st']['heard'] ?? [] as $x) {
                echo firm_date($d), "    \" {$x}\n";
            }
        }
        unset($f['st']['tell'], $f['st']['gone']);
        $net = $f['till'] - $before;
        [$sum, $week, $black] = [$sum + $net, $week + $net, $black + ($net >= 0 ? 1 : 0)];
        foreach (firm_hands($f) as $h) {
            [$quality, $skill, $mood, $n] = [$quality + hand_quality($h, firm_led($f)), $skill + $h['k'], $mood + $h['m'], $n + 1];
        }
        if (firm_dow($d) === 7) {
            $f['stars'] = firm_standing($f, $week, $black, $crew);
            $week = $black = 0;
        }
        $f['state'] = 'open';
        $price = firm_prices_next($price, [$kind => firm_crowd(1, 20)]);
        array_shift($news);
        $news[] = firm_throw_news();
        array_shift($sky);
        $sky[] = firm_throw_sky();
    }
    return [$sum / $days, $n ? $quality / $n : 0, $n ? $skill / $n : 0, $n ? $mood / $n : 0, $did, count($f['st']['wall'] ?? [])];
}

[$runs, $days, $size, $only] = $mine;
printf("%d runs of %d days, size %d, an owner who looks in five days in seven. Dollars a day; none of this gives experience.\n%-17s %5s %11s | %11s %6s | %11s %6s | %11s\n", $runs, $days, $size, 'kind', 'level', 'no names', 'plain', '', 'careful', '', 'half players');
$all = ['theft' => 0];
$say = [];
foreach (MCC_FIRMS as $key => $k) {
    if ($only !== '' && $only !== $key) {
        continue;
    }
    $got = [];
    foreach (isset($opt['tell']) ? ['careful'] : ['none', 'plain', 'careful', 'players'] as $who) {
        $sum = 0;
        for ($i = 1; $i <= $runs; $i++) {
            $y = staff_year($key, $who, $size, $days, $i);
            $sum += $y[0];
            if ($y[1] > 0) {
                $say[$who][] = [$y[1], $y[2], $y[3], $y[5]];
                foreach ($y[4] as $what => $n) {
                    $all[$what] = ($all[$what] ?? 0) + $n;
                }
            }
        }
        $got[$who] = $sum / $runs;
    }
    if (!isset($opt['tell'])) {
        $p = fn (string $who): string => sprintf('%+.1f%%', ($got[$who] / $got['none'] - 1) * 100);
        printf("%-17s %5d %11s | %11s %6s | %11s %6s | %11s\n", $k['name'], $k['level'], number_format($got['none']), number_format($got['plain']), $p('plain'), number_format($got['careful']), $p('careful'), number_format($got['players']));
    }
}
foreach ($say as $who => $rows) {
    $mean = fn (int $i): float => array_sum(array_column($rows, $i)) / count($rows);
    printf("%s: one of them is worth %.3f (a hand without a name 0.67, a player from 0.78), skill %.0f, feeling %.0f, %.1f gone in a year\n", $who, $mean(0), $mean(1), $mean(2), $mean(3));
}
ksort($all);
echo 'answers given: ', implode(', ', array_map(fn (string $a, int $b): string => "{$a} {$b}", array_keys($all), $all)), "\n";
