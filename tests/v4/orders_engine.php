<?php
declare(strict_types=1);
/**
 * LMCodes: standing orders and the words of a fight, below the pages: what a review makes of a log, what the other side may see, and
 * every line there is. tests/v4/up_orders.py runs this against a fresh game:  php tests/v4/orders_engine.php
 */
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'ItemArt', 'CityMap', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require_once "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $mod) {
    require_once $mod;
}
require 'global_func.php';
require 'class/class_db_mysqli.php';
require 'config.php';
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 700)) . "\n";
    $bad += $ok ? 0 : 1;
}

// ---- every line, both ways round
$sets = MCC_BLOWS_ANY + ['nearly' => MCC_BLOWS_NEARLY];
foreach (MCC_BLOWS as $kind => $moments) {
    check(array_keys($moments) === ['strike', 'heavy', 'aim', 'crit', 'down', 'miss'], "{$kind}: a set for every moment");
    foreach ($moments as $m => $lines) {
        $sets["{$kind} {$m}"] = $lines;
    }
}
check(!array_diff(array_unique(array_map(fn ($s) => arms_class($s, 'weapon'), array_keys(MCC_ITEM_SHAPES))), array_keys(MCC_BLOWS)), 'every kind of weapon the game knows has words');
$wrong = $few = $long = $nobody = [];
$count = 0;
foreach ($sets as $set => $lines) {
    if (count($lines) < 3 || count(array_unique($lines)) !== count($lines)) {
        $few[] = $set;
    }
    foreach ($lines as $line) {
        $count++;
        foreach ([['you', 'Ada Voss'], ['Ada Voss', 'you']] as [$a, $b]) {
            $s = fight_say($line, $a, $b, 'Crowbar');
            if (preg_match('/[{}\[\]<>|]|\byou is\b|\byou was\b|\bVoss are\b|\bVoss were\b|(?<!let Ada )\bVoss have\b|\byou has\b|\bVoss do\b|\bYou [a-z]+es\b(?<!does)|  /', $s) || $s[0] !== strtoupper($s[0]) || preg_match('/[^ -~]/', $s)) {
                $wrong[] = $s;
            }
            if (strlen($s) > 125) {
                $long[] = $s;
            }
        }
        if (!preg_match('/\{[Bb](?:\}|\'s\}|_)/', $line) && !in_array($set, ['guard', 'slips', 'jams'], true)) {
            $nobody[] = "{$set}: {$line}";
        }
    }
}
check(!$wrong, "{$count} lines read properly whoever strikes", $wrong);
check(!$few, 'no set has fewer than three, or one twice', $few);
check(!$long, 'none is longer than a phone has room for', $long);
check(!$nobody, 'and every blow says whom it is about', $nobody);
check(fight_say('{W} jams', 'you', 'Ada', 'The Nightingale') === 'The Nightingale jams' && fight_say('with {w}', 'Ada', 'you', 'Crowbar') === 'with their Crowbar', 'a thing with a name of its own is not "your The" anything');

// ---- a whole fight told
$kit = ['level' => 5, 'strength' => 300, 'agility' => 300, 'guard' => 300, 'max' => 300, 'weapons' => ['primary' => [1, 20, ['base' => 'Crowbar', 'name' => 'Crowbar']]], 'armour_id' => 0, 'armour' => 5, 'damage_bonus' => 0, 'guard_bonus' => 0];
$blow = fn (int $turn, string $side, string $move, string $result, int $damage, int $left, array $more = []): array => $more + ['turn' => $turn, 'side' => $side, 'move' => $move, 'slot' => 'primary', 'result' => $result, 'damage' => $damage, 'left' => $left];
$log = [
    $blow(1, 'a', 'strike', 'hit', 40, 260), $blow(1, 'd', 'aim', 'miss', 0, 300),                 // an aim spoiled
    $blow(2, 'a', 'guard', 'guard', 0, 260), $blow(2, 'd', 'heavy', 'hit', 30, 270),               // seen coming
    $blow(3, 'a', 'heavy', 'hit', 60, 200, ['stopped' => 1]), $blow(3, 'd', 'guard', 'guard', 0, 270),   // held
    $blow(4, 'a', 'aim', 'crit', 90, 110), $blow(4, 'd', 'guard', 'guard', 0, 270),                // gone round
    $blow(5, 'a', 'strike', 'miss', 0, 110, ['near' => 1]), $blow(5, 'd', 'aim', 'crit', 180, 90), // the weak spot, from somebody badly hurt
    $blow(6, 'a', 'strike', 'hit', 60, 50), $blow(6, 'd', 'strike', 'hit', 10, 80),
    $blow(7, 'a', 'strike', 'hit', 70, 0),
];
$f = ['id' => 77, 'attacker' => 1, 'defender' => 2, 'state' => 'done', 'ending' => 'mug', 'city' => 1, 'turn' => 7, 'a_hp' => 80, 'a_max' => 300, 'd_hp' => 0, 'd_max' => 300, 'a_edge' => 0, 'd_edge' => 0, 'tell' => 'strike', 'slot' => 'primary', 'ended' => 1,
    'kit' => ['a' => $kit + ['userid' => 1], 'd' => $kit + ['orders' => ['first' => 'spot', 'hurt' => 'guard', 'them' => 'hard']], 'from' => [300, 300], 'place' => ['rain' => true, 'in' => false, 'night' => true]], 'log' => $log];
$told = fight_told($f, 'Ada Voss', 'you');
check(count($told) === count($log) && $told === fight_told($f, 'Ada Voss', 'you'), 'a line for every blow, and the same ones every time');
$plain = array_map(fn (array $b): string => fight_line($b, $f['kit'], 'Ada Voss', 'you'), $log);
$agree = 0;
foreach ($log as $i => $b) {
    $agree += $b['damage'] > 0 ? (int)(preg_match('/<b>' . $b['damage'] . '<\/b>/', $told[$i]) && str_contains($plain[$i], (string)$b['damage'])) : (int)!str_contains($told[$i], '<b>');
}
check($agree === count($log), 'the plain wording for staff and the one players read give the same figures', [$told, $plain]);
$in = fn (string $set, string $line, string $a, string $b): bool => (bool)array_filter($sets[$set], fn ($l) => str_starts_with($line, fight_say($l, $a, $b, 'Crowbar')));
check($in('spoiled', $told[1], 'you', 'Ada Voss') && $in('waited', $told[2], 'Ada Voss', 'you') && $in('stopped', $told[4], 'Ada Voss', 'you') && $in('near', $told[8], 'Ada Voss', 'you') && $in('club down', $told[12], 'Ada Voss', 'you'), 'a spoiled aim, a big one waited for, a coat that takes it, a near miss and the last blow each have words of their own', $told);
$out = array_map(fn (string $s): string => (string)preg_replace('/^.*<i>|<\/i>.*$/', '', $s), array_filter($told, fn ($s) => str_contains($s, '<i>')));
check(!array_diff($out, MCC_BLOWS_PLACE['rain']) && count($out) <= 3, 'in the rain it is the rain that is mentioned, and not in every line', $out);
$f['kit']['place']['in'] = true;
check(!str_contains(implode('', fight_told($f, 'Ada Voss', 'you')), '<i>'), 'and indoors there is no weather');
$many = $f;
$many['log'] = array_map(fn (int $t): array => $blow($t, 'a', 'strike', 'hit', 1, 250), range(1, 5));
check(count(array_unique(fight_told($many, 'Ada', 'you'))) === 5, 'five plain strikes in a fight are five different lines');
$made = $f['kit']['a'];
$made['weapons'] = ['primary' => [9999, 30, ['base' => 'Wobbling Thingummy', 'name' => '']]];
check(isset(MCC_BLOWS[fight_kind($made, 'primary')]), 'a weapon staff have made up has words too: ' . fight_kind($made, 'primary'));
$kinds = [];
foreach (['Crowbar' => 'club', 'Knife' => 'blade', 'Katana' => 'long', 'Pistol' => 'hand', 'Rifle' => 'rifle'] as $name => $is) {
    $kinds[$name] = fight_kind(['weapons' => ['primary' => [9, 10, ['base' => $name]]]], 'primary') === $is;
}
check(!in_array(false, $kinds, true) && fight_kind(['weapons' => ['fists' => [0, 5]]], 'fists') === 'fists', 'a knife is not a rifle', $kinds);

// ---- what a review makes of it
$r = orders_review($f);
check($r['rounds'] === 7 && $r['cost'] === 73, 'seven rounds, and what they cost the other one in percent', [$r['rounds'], $r['cost']]);
check($r['by'] === ['first' => ['spot', 4, 30, 190], 'hurt' => ['guard', 3, 190, 130]], 'each round is under the plan it was fought by', $r['by']);
$words = implode(' ', array_column($r['said'], 1));
foreach (['You found their weak spot once', 'Your guard took the worst out of one blow', 'They saw one heavy swing coming', 'They went round your guard once', 'A plain strike spoiled your aim once'] as $w) {
    check(str_contains($words, $w), $w, $words);
}
check(!str_contains($words, 'winding up') && !str_contains($words, 'weak spot of yours'), 'and nothing that did not happen');
check(orders_alert($f) === " Your orders held for 7 rounds and cost them 73% of their health. <a href='stance.php?fight=77'>See the fight</a>", 'the message says how it went and where to see it', orders_alert($f));
$bare = $f;
unset($bare['kit']['d']['orders'], $bare['kit']['from'], $bare['kit']['place']);
check(str_starts_with(orders_alert($bare), ' You lasted 7 rounds and cost them 73%') && orders_alert(['id' => 0] + $f) === '' && count(fight_told($bare, 'Ada', 'you')) === 13, 'a fight from before there were orders is told and reviewed as well');

// ---- the other one's figures stay their own
$seen = orders_seen($f);
$html = fight_ring($seen, 'Ada Voss', 'You There', ['a' => 100, 'd' => 300]) . fight_rounds($seen, 'you', 'Ada Voss', true);
check($seen['a_hp'] === 27 && $seen['a_max'] === 100 && $seen['kit']['a']['max'] === 100, 'their health is a share of a hundred');
check(!preg_match('/data-left="?80\b|"left":(80|270|90),|>80<|of 300.*of 300/', $html), 'and the real figure is not in the page');
[$down, $up] = [fight_rounds($seen, 'you', 'Ada Voss', true), fight_rounds($seen, 'you', 'Ada Voss')];
check(strpos($down, $told[0]) < strpos($down, $told[12]) && strpos($up, $told[0]) > strpos($up, $told[12]), 'the whole fight reads from the first round down, one being fought from the last');

// ---- the tent, on paper
foreach (MCC_TENT_HABITS as $k => $h) {
    if (!isset($h['name'], $h['icon'], $h['rumour'], $h['answer']) || str_contains($h['rumour'], $h['name'])) {
        check(false, "{$k} is all there and the rumour does not give it away", $h);
    }
}
check(tent_habit(5, 'Nobody Known', 'picker') === 'picker' && tent_habit(5, 'Dusty Pete', 'nonsense') === 'swinger' && tent_habit(5, 'Nobody Known') === tent_habit(5, 'Nobody Known', null) && !array_diff(MCC_TENT_WHO, array_keys(MCC_TENT_HABITS)), 'what staff pick comes first, then the name, then the number');
check(count(array_unique(array_map(fn ($i) => tent_habit($i, 'x'), range(1, 40)))) === count(MCC_TENT_HABITS), 'numbers reach every habit');
check(tent_week(strtotime('2024-12-30')) === 202501 && tent_week(strtotime('2027-01-03')) === 202653 && tent_week(strtotime('2026-06-07')) + 1 === tent_week(strtotime('2026-06-08')), 'the week turns on Monday, at New Year as well');
foreach ([5, 20, 50] as $l) {
    $week = tent_prize($l) * MCC_TENT_RETURNS;
    check($week * 50 <= 7 * ordinary_day($l), "level {$l}: a week of return matches, " . number_format($week) . ', is under two parts in a hundred of an ordinary week, ' . number_format(7 * ordinary_day($l)));
}
exit($bad ? 1 : 0);
