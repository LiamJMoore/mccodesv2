<?php
/** LMCodes: the cards and the numbers of Your Club that no page shows directly. Run by tests/v4/club.py. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $f) {
    require_once $f;
}
require 'global_func.php';
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok ? '' : "\n      " . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}

$cast = club_cast();
$cards = club_cards();
$when = array_count_values(array_column($cards, 'when'));
check(count($cards) >= 70 && $when['door'] >= 12 && $when['show'] >= 12 && $when['late'] >= 10, 'there are at least 70 cards, and plenty for each part of a night', $when);
$d = ['act' => 'rook', 'staff' => ['door' => 'mags', 'bar' => 'sal', 'host' => 'edie'], 'who' => 'sal', 'star' => 'dace', 'club' => '<b>', 'city' => 'X', 'drink' => 'gin', 'here' => true, 'plan' => ['door' => 'open'], 'fx' => ['act' => 5, 'door' => 5, 'critic' => 5], 'nerve' => 3, 'bond' => 5, 'standing' => 100];
$wrong = [];
foreach ($cards as $id => $card) {
    if (!in_array($card['when'], ['door', 'show', 'late', 'raid', 'critic', 'star', 'deal', 'echo', 'plot'], true) || count(array_diff_key($card['ways'], ['z' => 1])) < 2) {
        $wrong[] = "{$id}: when, or too few ways";
    }
    foreach ($card['ways'] as $k => $w) {
        $p = club_odds($d, $id, $k);
        $all = club_words($card['text'] . $w['label'] . $w['good'] . $w['bad'], $d);
        if ($p < 1 || $p > 100 || str_contains($all, '{') || str_contains($all, '<b>') || ($k !== 'z' && ($w['label'] === '' || $w['good'] === '' || ($w['chance'] < 100 && $w['bad'] === '')))) {
            $wrong[] = "{$id} {$k}";
        }
        foreach ([$w['win'], $w['lose']] as $e) {
            foreach ($e as $what => $v) {
                $fine = is_int($v) || match ($what) { 'echo' => ($cards[$v]['when'] ?? '') === 'echo', 'lead' => isset(MCC_CLUB_LEADS[$v]), 'cat', 'trust' => true, default => false };
                $fine || $wrong[] = "{$id} {$k} {$what}:{$v}";
            }
        }
    }
}
check($wrong === [], 'every card has its ways, its words and effects that exist, and says nothing raw', $wrong);

$ok = true;
foreach (range(1, 14) as $city) {
    foreach (range(0, 59) as $i) {
        $m = club_mood($city, date('Y-m-d', 1800000000 + $i * 86400));
        $fits = array_filter(MCC_CLUB_THEMES, fn (array $t): bool => in_array($m['want'], $t['tags'], true) && in_array($m['also'], $t['tags'], true));
        $ok = $ok && count($fits) === 1 && !in_array($m['sick'], [$m['want'], $m['also']], true);
    }
}
check($ok, 'whatever a city wants, one theme is just right for it, and it is never sick of what it wants');
$ok = true;
foreach (MCC_CLUB_TIERS as $t => $_) {
    foreach (['door', 'bar', 'host'] as $post) {
        foreach (range(1, 40) as $u) {
            $h = club_for_hire($u, $post, "2027-W{$t}");
            $ok = $ok && count(array_unique($h)) === 3 && array_filter($h, fn (string $k): bool => $cast['staff'][$k]['skill'] === 1 && $cast['staff'][$k]['post'] === $post);
        }
    }
}
check($ok, 'three different people are looking for each post, and one of them is always cheap');
$ok = true;
foreach ($cast['acts'] as $k => $a) {
    $ok = $ok && isset($cast['acts'][$a['foe']]) && !in_array($a['hates'], $a['likes'], true) && strlen(club_bill(['key' => $k] + $a)) > 500;
}
check($ok, 'every act has a rival, does not hate what it likes, and has a bill');
check(club_name_key('The  Lit-Match!') === club_name_key('the lit match') && club_sign_from(['style' => 'evil', 'colour' => 'red;}', 'dead' => 99], 'Ab') === ['style' => 'tube', 'colour' => '#F2555A', 'frame' => 'none', 'motif' => 'none', 'dead' => 0], 'names are compared without their punctuation, and a sign takes only what is on the list');
exit($bad ? 1 : 0);
