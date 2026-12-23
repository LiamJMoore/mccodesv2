<?php
/** Blackmoor's words and sums: every scene can be read and done, the rounds hold, the hands are fair, and every night has an end. Run by tests/v4/yard.py. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
foreach (['helpers', 'Ui', 'Art', 'Play', 'Person', 'mods/Payday', 'mods/Inside', 'mods/Yard', 'mods/YardTrade', 'mods/YardTogether', 'mods/YardSpring', 'mods/YardArt'] as $f) {
    require_once "engine/{$f}.php";
}
$_CONFIG = ['code' => 'test'];
$bad = 0;
function check(bool $ok, string $what, mixed $more = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $more === '' ? '' : "\n      " . substr(json_encode($more, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 500)) . "\n";
    $bad += $ok ? 0 : 1;
}
$folk = yard_words('folk');
$scenes = yard_words('scenes');
$words = yard_words('words');
$night = yard_words('night');

// ---- the small writing: every piece of it is understood, and nothing in it is money, experience or minutes
$wrong = [];
$fx = function (string $fx, string $at) use (&$wrong, $folk): void {
    foreach (preg_split('/ +/', $fx, -1, PREG_SPLIT_NO_EMPTY) as $t) {
        $ok = preg_match('/^(?:(?:sm|nv|ht|hp|wl|cr|kn)[+-]\d+|(g|p|c):([a-z]+)[+-]\d+|(tb):([a-z]+))$/', $t, $m);
        $list = ['g' => MCC_YARD_GOODS, 'p' => $folk, 'c' => MCC_YARD_CROWDS, 'tb' => MCC_YARD_CROWDS][($m[1] ?? '') ?: ($m[3] ?? '')] ?? null;
        if (!$ok || $list !== null && !isset($list[($m[2] ?? '') ?: $m[4]])) {
            $wrong[] = "{$at}: {$t}";
        }
    }
};
foreach ($scenes as $k => $s) {
    if (!isset(MCC_YARD_PLACES[$s[0]]) || array_diff($s[1], array_keys($folk)) || count($s[3]) < 2 || strlen($k) > 20) {
        $wrong[] = $k;
    }
    foreach ($s[3] as $i => $w) {
        $fx($w[4], "{$k}.{$i}");
        $fx($w[6], "{$k}.{$i}");
        $w[1] > 0 && $w[5] === '' || $w[7] === '' || $w[2] !== '' && !isset($folk[$w[2]]) ? $wrong[] = "{$k}.{$i}" : null;
    }
}
foreach ($folk as $k => $p) {
    count($p['arc']) === count(MCC_YARD_TIERS[$p['crowd'] === '' ? 1 : 0]) ? null : $wrong[] = $k;
    foreach ($p['arc'] as $i => $step) {
        foreach ([1, 2] as $w) {
            $fx($step[$w][1], "{$k}.{$i}");
            $fx($step[$w][3], "{$k}.{$i}");
            yard_memory(['m' => "a.{$k}.{$i}." . ($w - 1)]) !== '' ? null : $wrong[] = "{$k}.{$i} is not remembered";
        }
    }
    $p['crowd'] !== '' && !isset($night['turns'][$p['night'][0]], $night['turns'][$p['night'][1]]) ? $wrong[] = "{$k} on the night" : null;
}
foreach ([...$words['tonight'], ...array_map(fn (array $j): array => [$j[0], $j[5]], $words['jobs'])] as $t) {
    $fx($t[1], $t[0]);
}
foreach (MCC_YARD_PARCELS as $k => $p) {
    $p[4] === 'rope' ? null : $fx($p[4], $k);
}
check($wrong === [], count($scenes) . ' scenes and ' . array_sum(array_map(fn (array $p): int => count($p['arc']), $folk)) . ' conversations can be read, done and remembered', $wrong);
$all = file_get_contents('engine/yard/folk.php') . file_get_contents('engine/yard/scenes.php') . file_get_contents('engine/yard/words.php') . file_get_contents('engine/yard/night.php');
check(!preg_match('/[^\x00-\x7F]/', $all) && !str_contains($all, ' -- '), 'the words are plain letters, with no long dashes');

// ---- the rounds
$wrong = [];
for ($w = 2900; $w < 3100; $w++) {
    foreach (yard_rounds($w) as $on) {
        count(array_unique($on)) === 5 && in_array('', $on, true) ? null : $wrong[] = $w;
    }
}
check($wrong === [], 'every bell, four guards are at four posts and one post is empty', $wrong);
$monday = strtotime('2026-06-08 00:00:00 UTC');
check(yard_week(yard_bell($monday)) === yard_week(yard_bell($monday + 7 * 86400 - 1)) && yard_week(yard_bell($monday - 1)) === yard_week(yard_bell($monday)) - 1 && yard_guard(yard_bell($monday), 'yard') === yard_guard(yard_bell($monday + 3600), 'yard'), 'the rounds are the same each hour from Monday to Monday');
$y = yard_blank(2);
yard_learn($y, 3000000, 'pen');
check(yard_knows($y, 3000000, 'pen') && yard_knows($y, 3000006, 'pen') && !yard_knows($y, 3000001, 'pen') && !yard_knows($y, 3000000, 'yard') && !yard_knows($y, 3000000 + 1008, 'pen'), 'a post that has been seen is known at that bell of every hour, and not next week');

// ---- the scenes on offer
$wrong = [];
$seen = [];
for ($b = 3000000; $b < 3006000; $b += 5) {
    $deal = yard_deal($y, $b);
    $deal === yard_deal($y, $b) ? null : $wrong[] = 'changes';
    $who = array_merge(...array_map(fn (string $k): array => $scenes[$k][1], array_values($deal)));
    foreach ($deal as $place => $k) {
        $seen[$k] = 1;
        foreach ($scenes[$k][1] as $w) {
            $scenes[$k][0] === $place && ($folk[$w]['crowd'] !== '' || yard_guard($b, $place) === $w) ? null : $wrong[] = "{$k} at {$place}";
        }
    }
    count($who) === count(array_unique($who)) ? null : $twice = ($twice ?? 0) + 1;
}
check($wrong === [] && ($twice ?? 0) < 120, 'the same bell always offers the same scenes, a guard is only where his round puts him, and hardly anybody is in two places', [$wrong, $twice ?? 0]);
check(count($seen) === count($scenes), 'every scene comes up', array_values(array_diff(array_keys($scenes), array_keys($seen))));
$out = ['folk' => ['tick' => ['o' => time() + 1000]]] + $y;
$found = false;
for ($b = 3000000; $b < 3000200; $b++) {
    foreach (yard_deal($out, $b) as $k) {
        $found = $found || in_array('tick', $scenes[$k][1], true);
    }
}
check(!$found, 'somebody who is out is not met in the yard');

// ---- the trade: nothing can be bought and sold at one bell, and the hatch cannot be milked
$wrong = [];
for ($b = 3000000; $b < 3000900; $b += 7) {
    foreach (MCC_YARD_GOODS as $g => [$usual]) {
        foreach (array_keys(MCC_YARD_CROWDS) as $c) {
            $bid = yard_bid($c, $g, $b);
            $bid >= 1 && $bid <= ceil($usual * 1.45 * MCC_YARD_TASTE[0] / 100) + 1 ? null : $wrong[] = [$g, $c, $b, $bid];
        }
    }
    [$a, $z] = yard_taste('window', yard_week($b));
    $a !== $z ? null : $wrong[] = 'taste';
}
check($wrong === [], 'prices stay in bounds', $wrong);
$empty = array_search('', yard_rounds(yard_week(3000000))[3000000 % 6], true);
check(yard_search($y, 3000000, $empty) === 0, 'nobody is searched at an empty post');

// ---- cards
check(yard_turnover('195', '915') === 0 - 1 + 2 + 0 && yard_turnover('555', '555') === 0 && yard_turnover('191', '818') === 0 && yard_turnover('189', '978') === 2, 'the middle pair counts double', [yard_turnover('195', '915'), yard_turnover('191', '818'), yard_turnover('189', '978')]);
check(yard_lay('13579', '042') === '195' && yard_lay('13579', '002') === null && yard_lay('13579', '05') === null && yard_lay('13579', '056') === null, 'three different cards are laid out of five, and no others');
$n = array_fill(1, 9, 0);
for ($i = 0; $i < 6000; $i++) {
    foreach (str_split(yard_hand()) as $c) {
        $n[(int)$c]++;
    }
}
check(min($n) > 3333 * 0.9 && max($n) < 3333 * 1.1, 'the deal is even', $n);

// ---- jobs: each guard has one right watch and one wrong one, and so has each pair of hands
$right = array_column($words['watch'], 1);
$best = array_map(fn (array $h): string => $h[1], $words['hands']);
check(count(array_unique($right)) === 4 && count(array_unique(array_column($words['watch'], 2))) === 4 && count(array_unique($best)) === 4, 'every guard has a watch that suits him, and every watch has hands that suit it');
check(yard_job_odds('prewett', 'whistle', 'slow', 0)['odds'] === 86 && yard_job_odds('ferrule', 'whistle', 'quick', 0)['odds'] === 10, 'the best job is 86 in 100 and the worst is 10', [yard_job_odds('prewett', 'whistle', 'slow', 0), yard_job_odds('ferrule', 'whistle', 'quick', 0)]);

// ---- the nights
$wrong = [];
foreach ($night['ways'] as $k => $w) {
    $t = spring_turns($k);
    count($t) === 5 && in_array($w[3], $t, true) ? null : $wrong[] = $k;
}
foreach ($night['turns'] as $k => $t) {
    foreach ($t['turns'] as $i => $c) {
        count($c) === 4 && count($c[1]) === 3 && count($c[2]) === 3 && count($c[3]) === 2 ? null : $wrong[] = "{$k}.{$i}";
    }
}
$left = [];
foreach (array_keys(array_filter($folk, fn (array $p): bool => $p['crowd'] !== '')) as $who) {
    array_walk_recursive($night, function ($v) use ($who, &$left): void {
        is_string($v) && preg_match('/\{[a-zA-Z]+\}/', spring_say($v, $who)) ? $left[] = $v : null;
    });
    yard_memory(['m' => 'b.clean']) !== '' ? null : $wrong[] = 'memory';
}
check($wrong === [] && $left === [], 'three ways out of five turns each, and every line can be said of all eight', [$wrong, $left]);
foreach (array_keys($night['ends']) as $e) {
    for ($i = 1; $i < 7; $i++) {
        [$title, $told] = spring_told(['id' => $i, 'ending' => $e, 'who' => 'tick', 'log' => [['door', 9]]], [9 => ['username' => 'Holder']]);
        $title !== '' && $told !== '' && (!str_contains("{$title}{$told}", 'Somebody held') || $e !== 'door') && yard_memory(['m' => "b.{$e}"]) !== '' ? null : $wrong[] = $e;
    }
}
check($wrong === [] && count($night['ends']) === 7, 'seven ends, all of them told and remembered', $wrong);
$watches = spring_watches(1780000000);
check(min($watches) >= 1780000000 + MCC_SPRING_SOON && max($watches) <= 1780000000 + 4 * 86400 && count(array_unique($watches)) === MCC_SPRING_NIGHTS, 'the watches to choose from are all most of a day ahead');
$s = ['way' => 'gate', 'who' => 'halfpenny', 'night' => 0, 'ready' => array_fill_keys(spring_turns('gate'), 3), 'talk' => 0];
check(spring_odds(spring_parts($s, [], 'count', 'steady')) <= 92 && spring_odds(spring_parts(['ready' => [], 'talk' => 6] + $s, [], 'landing', 'bold')) === 8, 'odds stay between 8 and 92');

// ---- what it is worth: less than a fiftieth of a day's work, a day, and a loss for whoever does it alone
foreach ([5, 20, 50] as $level) {
    $cycle = MCC_SPRING_REST / 86400;
    $most = days_share(MCC_SPRING_THANKS, $level) / $cycle / days_work($level) * 100;
    $alone = days_share(MCC_SPRING_THANKS, $level) - spring_cost($level) - 3 * days_share(MCC_SPRING_HAND, $level);
    check($most < 2 && $alone < 0, "level {$level}: at best " . round($most, 2) . ' percent of a day\'s work a day, and ' . number_format($alone) . ' for somebody who does it alone', [$most, $alone]);
}
echo $bad === 0 ? "\nThe yard adds up.\n" : "\n{$bad} failed.\n";
exit($bad === 0 ? 0 : 1);
