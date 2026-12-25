<?php
// LMCodes: the sums behind City Hall's campaign and the great works, asked of the engine itself. Run by up_ballot.py.
//   php up_ballot_engine.php ROOT                       the checks
//   php up_ballot_engine.php ROOT favour CITY DEED DAY  one deed by player 2, for the test that sends several at once
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir($argv[1]);
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$MCC_BOOT = 'public';
ob_start();
require 'engine/boot.php';
ob_end_clean();
require_once 'engine/WorksArt.php';
if (($argv[2] ?? '') === 'favour') {
    hall_favour(2, (int)$argv[3], $argv[4], (int)$argv[5]);
    exit;
}
$ok = function (bool $right, string $what, mixed $more = ''): void {
    echo ($right ? 'ok    ' : 'FAIL  ') . $what . ($right || $more === '' ? '' : "\n      " . substr(json_encode($more) ?: '', 0, 500)) . "\n";
};
$w = hall_words();
$bad = [];
foreach ($w['folk'] as $id => $p) {
    $real = souls_person($id);
    if ($real === null || $real['home'] !== $p['city'] || !str_contains(str_replace('"Nib" ', '', $real['name']), $p['name']) || count(array_unique($p['crowds'])) !== 2 || array_diff($p['crowds'], array_keys(hall_crowds($p['city'])))
        || (MCC_HALL_WORKS[$p['signs']]['hours'] ?? 0) < 1 || $p['signs'] === 'feast' || count($p['says']) !== 2 || array_diff_key($p['says'], MCC_HALL_POLICIES) || max(array_map(strlen(...), $p['says'])) > MCC_HALL_PLEDGE_LENGTH) {
        $bad[] = $id;
    }
}
$ok($bad === [] && count(array_unique(array_column($w['folk'], 'n'))) === count($w['folk']) && min(array_column($w['folk'], 'n')) > 0, 'everybody who may stand is a known character of that city, with a number of their own, two crowds and two pledges', $bad);
$bad = [];
foreach ($w['cities'] as $city => $crowds) {
    count($crowds) === 4 && !array_diff_key($crowds, $w['crowds']) && count(array_filter($w['folk'], fn ($p) => $p['city'] === $city)) >= 2 || $bad[] = $city;
}
foreach ($w['crowds'] as $k => $c) {
    array_diff_key($c['deeds'], MCC_PROGRESS + ['site' => 1]) && $bad[] = $k;
}
$ok($bad === [] && count($w['cities']) === 14, 'fourteen cities, four crowds in each, two people ready to stand, and only deeds the game counts', $bad);

// a year of elections in every city
$me = ['userid' => 2, 'username' => 'me', 'policy' => 'wage', 'pledge' => 'x', 'at' => 5, 'votes' => 1];
$her = ['userid' => 3, 'username' => 'her', 'at' => 6, 'votes' => 0] + $me;
$him = ['userid' => 4, 'username' => 'him', 'at' => 7, 'votes' => 0] + $me;
$n = $alone = $two = $same = $empty = $over = $least = 0;
$most = 0;
foreach (range(1, 52) as $i) {
    $week = sprintf('2031-W%02d', $i);
    foreach (array_keys($w['cities']) as $city) {
        $n++;
        $r = hall_count($city, $week, [], [], [], 7);
        $names = array_column($r['posters'], 'policy');
        $empty += count($r['posters']) === 2 && ($r['won']['soul'] ?? '') !== '' && $names[0] !== $names[1] ? 1 : 0;
        $r = hall_count($city, $week, [$me], [], [], 7);
        $alone += count($r['posters']) === 2 && $r['won']['key'] !== 'u2' ? 1 : 0;
        $keys = array_keys(hall_crowds($city));
        $r = hall_count($city, $week, [$me], [], [$keys[$i % 4] => [2 => 99], $keys[($i + 1) % 4] => [2 => 99]], 7);
        $two += $r['won']['key'] === 'u2' && $r['won']['score'] === 7 && $r['total'] === 11 ? 1 : 0;
        $r = hall_count($city, $week, [$me], [], [$keys[$i % 4] => [2 => 99]], 7);
        $same += $r['won']['key'] !== 'u2' ? 1 : 0;
        foreach (hall_ticket($city, $week) as $who => $policy) {
            foreach ($keys as $k) {
                $most = max($most, hall_folk_favour($who, $k, $week, 7));
                $least += hall_folk_favour($who, $k, $week, 0) === 0 && hall_folk_favour($who, $k, $week, 3.5) <= hall_folk_favour($who, $k, $week, 7) ? 0 : 1;
            }
        }
    }
}
$ok($empty === $n, 'in an empty city two of its own stand on two policies, and one of them wins', [$empty, $n]);
$ok($alone === $n, 'nobody who stands and votes for themself alone ever wins', [$alone, $n]);
$ok($same === $n && $two === $n, 'one crowd is not enough against a character; your own vote and two crowds are', [$same, $two, $n]);
$ok($least === 0 && $most <= 42 && $most < 7 * MCC_HALL_FAVOUR_DAY, 'a character gains with each crowd by the day, and less in a week than a player can', [$most, $least]);

$week = '2031-W07';
[$a, $b] = array_keys(hall_ticket(1, $week));
$on = fn (array $posters, array $folk = []): array => array_values(array_filter(array_column(hall_count(1, $week, $posters, $folk, [], 7)['posters'], 'soul')));
$ok(count($on([])) === 2 && $on([$me]) === [$a] && $on([$me, $her, $him]) === [$a] && $on([['votes' => 5] + $me, $her, $him]) === [], 'one steps back when a player stands, and the other when three stand and five have voted');
$ok($on([$me], [$b => 1]) === [$b] && $on([['votes' => 9] + $me, $her, $him], [$b => 1]) === [$b], 'nobody steps back whom somebody has voted for', $on([$me], [$b => 1]));
$ok(MCC_HALL_VOTE > hall_crowd_size(0) && array_map(hall_crowd_size(...), [4, 5, 9, 10, 500]) === [2, 1, 1, 0, 0], 'a player\'s vote is worth more than a crowd, and with ten voters the crowds count for nothing');
$r = hall_count(1, $week, [['votes' => 4] + $me, ['votes' => 6] + $her], [], array_fill_keys(array_keys(hall_crowds(1)), [2 => 99]), 7);
$ok($r['won']['key'] === 'u3' && $r['total'] === 30, 'so a busy city is decided by its players', $r['total']);
$r = hall_count(999, $week, [$me], [], [], 7);
$ok($r['won'] === null && $r['crowds'] === [], 'and in a city with nobody of its own, one vote is still not enough');
$ok(hall_count(1, $week, [$me], [], ['docks' => [3 => 500]], 7)['crowds']['docks']['to'] === $a, 'what somebody who is not standing has done sways nobody');
$r = hall_count(1, $week, [['votes' => 0] + $me, $her], [], ['docks' => [2 => 60, 3 => 60]], 7);
$ok($r['crowds']['docks']['to'] === 'u2', 'a tie goes to the older poster');

// ---- great works
$ok(works_stage_price('statue', 1) === 6000000 && works_upkeep('statue', 'firm') === 100000 && works_stage_price('statue', 1, 10) === 600000 && works_upkeep('statue', 'firm', 10) === 10000, 'a work costs a tenth to build and to keep in the smallest city, and what it always did at full size');
$sum = fn (string $k, int $s): int => array_sum(array_map(fn (int $i): int => works_stage_price($k, $i, $s), [1, 2, 3]));
$ok($sum('fountain', 100) === 240000 && $sum('bridge', 37) === works_price('bridge', 37) && works_size('fountain') === 100, 'the three stages add up to the price');
$ok(works_level('fountain') === 3 && works_level('statue') >= 15 && works_level('statue') <= 40, 'a newcomer can start the fountain');
$ok(array_diff_key(MCC_WORKS_SITES, array_flip(array_column(MCC_WORKS, 'site'))) === [] && works_picture('fountain', 4, 'x') !== '' && works_skyline('fountain4', '#111', '#222', '#333') !== '', 'every plot has something that can stand on it, and the fountain is drawn');
$ok(count(array_unique(array_map(fn (): string => works_thanks(), range(1, 200)))) >= 8, 'and there is more than one way to be thanked');
