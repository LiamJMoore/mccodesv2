<?php
// Run by tests/v4/scenes.py: a chance taken apart, what would help, the best to do now, and the drawings (engine/mods/CrimeScene.php).
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$MCC_BOOT = 'public';
$_SERVER += ['REMOTE_ADDR' => '127.0.0.1', 'SCRIPT_NAME' => '/index.php', 'REQUEST_METHOD' => 'GET'];
chdir(dirname(__DIR__, 2));
require 'engine/boot.php';
$bad = 0;
$check = function (bool $ok, string $what, mixed $more = '') use (&$bad): void {
    echo $ok ? 'ok    ' : 'FAIL  ', $what, $ok ? '' : "\n      " . json_encode($more), "\n";
    $bad += $ok ? 0 : 1;
};
mt_srand(4);
$pick = fn (array $of): mixed => $of[mt_rand(0, count($of) - 1)];

// every kind of sum staff might write, for every kind of player, comes to the chance exactly
$sums = ['50', '100', '0-50', '500', '100+(LEVEL*0)', '((WILL*0.8)/2.5)+(LEVEL/4)', 'min(95, 43 + LEVEL*1.2 + min(CRIMEXP/312, 12) + min(WILL/20, 8))', 'min(60, LEVEL*3)', 'min(LEVEL, 40) + IQ/3.3', '100/LEVEL', 'max(5, WILL/3) + EXP/1000', '96.7', 'min(80, 20) + min(9, LEVEL)', '33.333333*LEVEL/7'];
$wrong = $names = [];
$n = 0;
for ($i = 0; $i < 4000; $i++) {
    $who = ['level' => mt_rand(1, 100), 'crimexp' => mt_rand(0, 9000), 'exp' => mt_rand(0, 90000) / 7, 'will' => mt_rand(0, 300), 'maxwill' => 300, 'IQ' => mt_rand(1, 900) / 7, 'strength' => mt_rand(1, 90000), 'agility' => mt_rand(1, 90000), 'guard' => mt_rand(1, 90000), 'labour' => mt_rand(1, 9000)];
    $trade = $pick(array_keys(MCC_CAPER_TRADES));
    $c = ['crimePERCFORM' => $pick($sums)];
    $parts = array_slice([['A storm', 'x', 3], ['A tip', 'x', $pick([3, 8, 15])], ['Being seen', 'x', $pick([-1, -9, -40])]], 0, mt_rand(0, 3));
    $points = ['stats' => mt_rand(-5, 6), 'skill' => mt_rand(0, 5), 'kit' => $pick([0, 3]), 'hour' => $pick([0, 2]), 'town' => $pick([0, 2]), 'set' => $pick([0, 1])];
    $done = $pick([0, 10, 49, 400, 1000]);
    $bonus = max(MCC_BONUS_FLOOR, min(MCC_BONUS_KINDS['crime_success'], array_sum(array_column($parts, 2))));
    $extra = crime_extra(0, $bonus, $done, 0)['chance'];
    $real = crime_chance($c['crimePERCFORM'], $who, $extra, array_sum($points));
    $why = crime_why($c, $who, $trade, $parts, $points, $done);
    if ($why['chance'] !== $real || array_sum(array_column($why['lines'], 1)) !== $real) {
        $wrong[] = [$c, $real, $why, $parts, $points];
    }
    $n += count($why['lines']);
    $names += array_flip(array_column($why['lines'], 0));
    foreach (crime_lifts($c, $who, $trade, ['skill' => [], 'finds' => []], $extra, $points, $done, $real) as [$what, $more]) {
        if ($more < 1 || $real + $more > 100) {
            $wrong[] = [$what, $more, $real];
        }
    }
}
$check($wrong === [] && $n > 20000, 'four thousand chances, taken apart, come to exactly what is rolled against', array_slice($wrong, 0, 2));
$check(isset($names['This job is never better than 95%'], $names['Help of that kind stops there'], $names['A trade lifts nothing past 97%'], $names['More than certain'], $names['It cannot be worse than this']), 'and every limit that takes something away is said', array_keys($names));
$who = ['level' => 10, 'crimexp' => 0, 'exp' => 0, 'will' => 100, 'maxwill' => 200, 'IQ' => 45, 'strength' => 230, 'agility' => 230, 'guard' => 230, 'labour' => 150, 'location' => 1];
$none = ['stats' => 0, 'skill' => 0, 'kit' => 0, 'hour' => 0, 'town' => 0, 'set' => 0];
$why = crime_why(['crimePERCFORM' => 'min(95, 40 + LEVEL*1.2 + min(WILL/20, 8))'], $who, 'locks', [['Fog', 'weather.php', 4]], ['stats' => 2, 'kit' => 3] + $none, 10);
$check($why['lines'] === [['The job itself', 40], ['Level 10', 12], ['Will, 100 left', 5], ['Fog', 4], ['Rank in this crime: rookie', 1], ['Agility and labour', 2], ['Roll of picks', 3]] && $why['chance'] === 67, 'a chance in words: the job, you, the weather, rank, stats and tools', $why);
$rand = crime_why(['crimePERCFORM' => 'rand(40, 60)'], $who, 'locks', [['Fog', 'x', 4]], ['kit' => 3] + $none, 0);
$check($rand['about'] && abs($rand['chance'] - 57) < 6 && array_sum(array_column($rand['lines'], 1)) === $rand['chance'], 'a sum with luck in it is given as its average, and still adds up', $rand);
$check(crime_limit('min(95, 4 + min(LEVEL, 3))') === [' 4 + min(LEVEL, 3)', 95] && crime_limit('min(9, 1) + min(2, 3)')[1] === null && crime_limit('min(9, 1, 2)')[1] === null, 'only a limit round the whole sum is taken for one');

// what would help is what happens
$c = ['crimePERCFORM' => '40+WILL/20'];
$lifts = array_column(crime_lifts($c, $who, 'locks', ['skill' => [], 'finds' => []], 0, $none, 0, 45), 1, 0);
$check($lifts['roll of picks'] === MCC_CAPER_KIT['points'] && $lifts['a full bar of will'] === 5 && count($lifts) <= 4, 'what would help is worked out with the real sum', $lifts);
$check(crime_lifts(['crimePERCFORM' => '100'], ['will' => 200] + $who, 'locks', ['skill' => [], 'finds' => []], 0, $none, 0, 100) === [], 'and nothing helps what cannot fail');

// the best now
$row = fn (int $id, int $chance, int $money, int $brave, bool $can = true): array => compact('id', 'chance', 'money', 'brave', 'can');
$check(crime_best([$row(1, 90, 100, 2), $row(2, 60, 1000, 10), $row(3, 90, 9000, 10, false)])['id'] === 2 && crime_best([$row(1, 90, 100, 2), $row(2, 30, 9000, 10)])['id'] === 1 && crime_best([$row(2, 30, 9000, 10)])['id'] === 2 && crime_best([$row(1, 0, 5, 1), $row(2, 90, 5, 1, false)]) === null,
    'the best is the most for each brave, of what can be done and is likelier than not to come off');
$check(crime_wait(15, 12, 27) === 5 && crime_wait(26, 1, 27) === 40 && crime_wait(30, 1, 27) === 0, 'and how long until there is brave for it');

// the drawings
$crimes = file_get_contents('images/crimes.svg');
$places = file_get_contents('images/places.svg');
$has = fn (string $file, string $id): bool => str_contains($file, " id='{$id}'");
require_once 'engine/world/World.php';
$ids = $gone = [];
foreach (world_data()['crimes'] as $group => $list) {
    $gone[] = isset(MCC_CRIME_PLACES[$group]) ? '' : $group;
    foreach ($list as $c) {
        $gone[] = isset(MCC_CRIME_ART[$c[0]]) && $has($crimes, MCC_CRIME_ART[$c[0]]) ? '' : $c[0];
        $ids[] = MCC_CRIME_ART[$c[0]] ?? '';
    }
}
$check(array_filter($gone) === [] && count($ids) === count(array_unique($ids)) && count($ids) >= 70, 'every crime of the city has a drawing of its own, and every kind of crime a place', array_filter($gone));
$gone = array_filter(MCC_CRIME_PLACES, fn (array $p): bool => !$has($places, $p[0]) || !$has($places, $p[0] . '-l'));
$gone += array_filter(array_keys(MCC_CAPER_TRADES), fn (string $t): bool => !$has($crimes, "t-{$t}") || !isset(MCC_CRIME_PLACES[MCC_CRIME_PLACE_OF[$t]]));
$check($gone === [] && count(array_unique(array_column(MCC_CRIME_PLACES, 0))) === 18, 'eighteen places, no two the same, and one for whatever staff add', $gone);
$light = ['falls' => 'rain', 'shade' => .3, 'lit' => 1, 'orb' => '', 'phase' => 'night', 'style' => ''];
$seen = $gone = [];
foreach (['win', 'drop', 'seen', 'hurt', 'slip', 'jail', 'cell', 'walk', ''] as $did) {
    foreach (range(0, 4) as $tier) {
        $svg = crime_scene(crime_place('No such group', 'locks'), $light, $tier, $did);
        $seen[$did . $tier] = $svg;
        preg_match_all('/#([a-z0-9-]+)\'/', $svg, $m);
        $gone += array_filter($m[1], fn (string $id): bool => !$has($places, $id));
    }
}
$check($gone === [] && count(array_unique($seen)) === 45, 'nine things can happen in a place, each looks different at each of five standings, and every part of it is drawn', $gone);
$check(array_map('crime_did', [['result' => 'win', 'part' => ''], ['result' => 'fail', 'part' => ''], ['result' => 'fail', 'part' => 'seen'], ['result' => 'jail', 'part' => ''], ['result' => 'brave'], ['end' => 'run'], ['end' => 'leave'], ['end' => 'off'], ['why' => 'x']]) === ['win', 'slip', 'seen', 'jail', '', 'slip', 'win', '', ''], 'the picture is of what happened');
$check(array_map('crime_tier', [0, 9, 10, 30, 60, 99, 100]) === [0, 0, 1, 2, 3, 3, 4], 'and of how far you have come');
exit($bad ? 1 : 0);
