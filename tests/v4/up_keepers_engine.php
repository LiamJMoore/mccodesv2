<?php
/** The people behind the counters: the books and the rules, without the pages. Run by tests/v4/up_keepers.py. */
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
$set = $_SESSION = [];
include 'config.php';
require "class/class_db_{$_CONFIG['driver']}.php";
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : ' ' . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}
$ir = ['userid' => 2, 'location' => 1, 'username' => 'player1', 'level' => 10, 'money' => 100000, 'maxbrave' => 20, 'jail' => 0, 'hospital' => 0, 'lastip' => ''];
$_SERVER['SCRIPT_NAME'] ??= '/shops.php';
$set = ['engine_weather' => 'clear:99999999999', 'engine_living' => 'off', 'engine_keepers' => 'in', 'engine_happening' => 'off:99999999999'];
$one = fn (string $q, array $p = []): mixed => $GLOBALS['db']->value($q, $p);
$cash = fn (int $u = 2): int => (int)$GLOBALS['db']->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$u]);
$held = fn (int $i, int $u = 2): int => (int)$GLOBALS['db']->value('SELECT COALESCE(SUM(`inv_qty`), 0) FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = ?', [$u, $i]);
$noon = 1930824000;                                          // a Sunday in March 2031, 12:00 UTC: every rule takes the time from us
$noon += 12 * 3600 - (int)date('G', $noon) * 3600;
$days = fn (int $n): int => $noon + $n * 86400;

// ---- the books
$b = keepers_books();
$w = keepers_words();
$wrong = [];
$lines = 0;
$every = [];
foreach ($b['people'] as $id => $p) {
    $bad_ = [];
    preg_match_all('/(\w+)=(\w+)/', $p['look'], $m);
    foreach (array_combine($m[1], $m[2]) as $k => $v) {
        $k = $k === 'smoke' ? 'mouth' : $k;
        $bad_[] = isset(MCC_PERSON[$k]) ? (isset(MCC_PERSON[$k][1][$v]) || $k === 'mouth' && clothes_piece($v) !== null ? '' : "{$k}={$v}") : (isset(MCC_CLOTHES_SLOTS[$k]) && clothes_piece($v) !== null ? '' : "wear {$k}={$v}");
    }
    $bad_[] = isset($w['claims'][$p['soft']], $w['claims'][$p['sore']]) && $p['soft'] !== $p['sore'] ? '' : 'soft and sore';
    $bad_[] = strlen($id) <= 12 && ($p['soul'] !== '' ? souls_person($p['soul']) !== null : isset($w['tastes'][$p['temper']])) ? '' : 'temper';
    $bad_[] = isset(MCC_KEEPERS_ROOMS[$p['kind']], MCC_KEEPERS_GOODS[$p['kind']]) ? '' : "kind {$p['kind']}";
    $bad_[] = count($p['hi']) >= 3 && count($p['thanks']) >= 2 && count($p['scenes']) >= 2 && $p['is'] !== '' && $p['name'] !== '' && ($p['off_line'] !== '' || (int)$p['off'] === 0) ? '' : 'short of words';
    foreach ($p['of'] as $o => $_) {
        $bad_[] = isset($b['people'][$o]) ? '' : "of {$o}";
    }
    $of = array_column($p['of'], 1);
    foreach ([...$p['hi'], ...$p['thanks'], ...$of] as $l) {
        $every[] = $l;
    }
    foreach ($p['scenes'] as $s) {
        $bad_[] = count($s['ways']) === 3 && $s['text'] !== '' && max(array_column($s['ways'], 1)) > 0 ? '' : "scene {$s['title']}";
        $every[] = $s['text'];
        foreach ($s['ways'] as [$say, , $then, $later]) {
            array_push($every, $say, $then, ...($later === '' ? [] : [$later]));
        }
    }
    if ($bad_ = array_filter($bad_)) {
        $wrong[$id] = array_values($bad_);
    }
}
check(count($b['people']) >= 51 && !$wrong, count($b['people']) . ' people, each with a face that can be drawn, a temper, a greeting, a goodbye and something to talk about', $wrong);
check(count($every) > 900 && count(array_unique($every)) === count($every), count($every) . ' lines of theirs, and no two the same', array_slice(array_keys(array_filter(array_count_values($every), fn (int $n): bool => $n > 1)), 0, 5));
$text = '';
foreach (glob('engine/keepers/*.php') as $f) {
    $text .= file_get_contents($f);
}
check(!preg_match('/[^\x00-\x7f]/', $text), 'the books are plain ASCII, which any page can print');
$no = [];
foreach ($b['quarrels'] as $pair => $q) {
    $no = [...$no, ...array_map(fn (string $k): string => "{$pair} {$k}", array_diff(['a', 'b', 'over', 'sore', 'fine', 'ab', 'ab-', 'ab+', 'ba', 'ba-', 'ba+', 'mend'], array_keys(array_filter($q))))];
    $no = isset($b['people'][$q['a']], $b['people'][$q['b']]) ? $no : [...$no, "{$pair}: who?"];
}
check(count($b['quarrels']) >= 14 && !$no, 'fourteen quarrels, and each has all its words', $no);
$world = implode('', array_map('file_get_contents', ['engine/world/places.php', ...glob('engine/world/more/*.php')]));
$no = array_filter(array_keys($b['shops']), fn (string $n): bool => stripos($world, "'{$n}'") === false);
check(count($b['shops']) - count($no) >= 51, 'the shops of the world have somebody of their own', array_values($no));
$greets = [];
foreach (['pike', 'lamb', 'allhours'] as $id) {
    $p = $b['people'][$id] + ['shop' => 999, 'city' => 1];
    $k = keepers_row(2, 999, null);
    $week = array_map(fn (int $d): string => keepers_greeting(2, $p, $k, null, $days($d)), range(0, 6));
    $greets[$id] = count(array_unique($week));
}
check(array_unique($greets) === ['pike' => 7], 'nobody says the same good morning twice in a week', $greets);

// ---- somebody for a shop that nobody wrote about
$seen = [];
for ($i = 100; $i < 160; $i++) {
    $s = keepers_stranger($i, ['any', 'food', 'guns', 'nonsense'][$i % 4]);
    $seen[] = $s['name'] . $s['temper'];
    if (keepers_stranger($i, ['any', 'food', 'guns', 'nonsense'][$i % 4]) != $s || $s['soft'] === $s['sore'] || !$s['hi'] || $s['soft'] === 'rival' || !isset($w['claims'][$s['soft']]) || !str_contains(keepers_scene_svg($s + ['shop' => $i, 'city' => 1], $noon), '<svg')) {
        check(false, 'a made up keeper is whole', $s);
    }
}
check(count(array_unique($seen)) > 40, 'a shop that staff open gets somebody made up, always the same one, and not the one from next door', count(array_unique($seen)));
check([keepers_kind(['Food and Drink', 'Food and Drink', 'Medical']), keepers_kind([]), keepers_kind([null, 'Gibberish'])] === ['grocer', 'any', 'any'], 'who keeps it follows from what is on the shelves');
$p = keepers_of(['shopID' => 7, 'shopNAME' => ' pike AND daughter pawnbrokers ', 'shopLOCATION' => 1, 'who' => '']);
check($p['id'] === 'pike' && keepers_of(['shopID' => 7, 'shopNAME' => 'Renamed <b>', 'shopLOCATION' => 1, 'who' => 'pike'])['id'] === 'pike' && keepers_of(['shopID' => 7, 'shopNAME' => 'Renamed', 'shopLOCATION' => 1, 'who' => 'gone'])['id'] === 'x7', 'a keeper goes with the name, stays when the name is changed, and one that is no longer written about is replaced');

// ---- a street to work in: two shops with a quarrel, one that staff made up, and one elsewhere
$db->exec("DELETE FROM `shopitems`");
$db->exec("DELETE FROM `shops`");
$db->exec("DELETE FROM `v4_keepers_shops`");
foreach ([[1, 1, 'Pike and Daughter Pawnbrokers'], [2, 1, 'Lamb the Chemist'], [3, 1, 'All Hours Corner Shop'], [4, 1, "<b>Nobody's</b> & Sons"], [5, 2, 'Far Shop']] as [$id, $city, $name]) {
    $db->run('INSERT INTO `shops` (`shopID`, `shopLOCATION`, `shopNAME`, `shopDESCRIPTION`) VALUES (?, ?, ?, ?)', [$id, $city, $name, 'A shop.']);
}
$type = $db->insert('itemtypes', ['itmtypename' => 'Testing']);
$thing = fn (string $name, int $buy, int $sell): int => (int)$GLOBALS['db']->insert('items', ['itmtype' => $type, 'itmname' => $name, 'itmdesc' => 'A thing.', 'itmbuyprice' => $buy, 'itmsellprice' => $sell, 'itmbuyable' => 1, 'effect1' => '', 'effect2' => '', 'effect3' => '']);
$mug = $thing('Mug', 40, 10);
$clock = $thing('Clock', 1000, 300);
$tight = $thing('Tight Thing', 1000, 900);
$piano = $thing('Piano', 9000000, 100);
$odd = $thing("<i>Odd</i> 'thing'", 50, 5);
$far = $thing('Far Thing', 900, 200);
$stock = [];
foreach ([[1, $mug], [1, $clock], [1, $tight], [1, $piano], [1, $odd], [2, $mug], [2, $clock], [3, $mug], [4, $mug], [5, $far], [5, $mug]] as [$s, $i]) {
    $stock[$s][$i] = (int)$db->insert('shopitems', ['sitemSHOP' => $s, 'sitemITEMID' => $i]);
}
keepers_shops(true);
$fresh = function (int $money = 100000) use ($db): void {
    foreach (['v4_keepers_known', 'v4_keepers_day', 'v4_keepers_ties', 'v4_kit_stars'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    unset($GLOBALS['mcc_kit_stars'], $GLOBALS['mcc_heat']);
    $db->exec('DELETE FROM `inventory` WHERE `inv_userid` IN (2, 3)');
    $db->exec('DELETE FROM `v4_heat` WHERE `userid` IN (2, 3)');
    $db->exec("UPDATE `users` SET `money` = {$money}, `brave` = 20, `maxbrave` = 20, `level` = 10, `location` = 1 WHERE `userid` IN (2, 3)");
};
$who = fn (int $shop): array => keepers_of(keepers_shops()[$shop]);
$q = fn (int $shop, int $now): ?array => keepers_quarrel_of(keepers_of(keepers_shops()[$shop]), keepers_quarrels(1, $now));
$fresh();

// ---- the haggle: what it can come to
$worst = [];
foreach ([1, 5, 20, 50, 100] as $level) {
    foreach ([[10, 0], [10, 8], [1000, 300], [1000, 865], [1000, 1000], [9000000, 100], [77, 60]] as [$buy, $sell]) {
        for ($pct = -20; $pct <= 40; $pct++) {
            foreach ([0, days_share(MCC_KEEPERS_SAVE[1], $level) - 1, days_share(MCC_KEEPERS_SAVE[1], $level) * 2] as $saved) {
                $c = keepers_price(['itmsellprice' => $sell], $buy, $pct, $level, $saved);
                if ($c > $buy || $c < 1 || ($c < $buy && $c <= ceil($sell * 1.15)) || $buy - $c > $buy * 0.12 || $buy - $c > days_share(MCC_KEEPERS_SAVE[0], $level) || $buy - $c > max(0, days_share(MCC_KEEPERS_SAVE[1], $level) - $saved)) {
                    $worst[] = [$level, $buy, $sell, $pct, $saved, $c];
                }
            }
        }
    }
}
check(!$worst, 'never under what any shop would pay for it, never more than an eighth off, and never past the limit of a haggle or of a day', array_slice($worst, 0, 3));
$bad_hands = [];
foreach (range(0, 1023) as $bits) {
    $true = [];
    foreach (array_diff(array_keys($w['claims']), ['quiet']) as $n => $c) {
        $true[$c] = (bool)($bits >> $n & 1);
    }
    $true['quiet'] = true;
    foreach ([true, false] as $quarrel) {
        $hand = keepers_hand($who(1), $true, $quarrel, (string)$bits);
        $can = count(array_filter($true)) - (!$quarrel && $true['rival'] ? 1 : 0);
        $has = count(array_filter($hand, fn (string $c): bool => $true[$c]));
        if (count($hand) !== 5 || count(array_unique($hand)) !== 5 || !in_array('quiet', $hand, true) || $has < min(3, $can) || (!$quarrel && in_array('rival', $hand, true)) || ($true[$who(1)['soft']] && !in_array($who(1)['soft'], $hand, true)) || ($has > 4 && count($true) - count(array_filter($true)) - ($quarrel || $true['rival'] ? 0 : 1) > 0)) {
            $bad_hands[] = [$bits, $quarrel, $hand];
        }
    }
}
check(!$bad_hands, 'in every state of the world there are five things to say: as many true ones as can be, up to three and a silence, the soft spot among them, and one that is not so where there is one', array_slice($bad_hands, 0, 2));

// what is true is looked up
$k = keepers_row(2, 1, null);
$item = keepers_stock(1, $stock[1][$clock]);
$t = fn (array $kk, int $price, int $money, int $now): array => array_keys(array_filter(keepers_true(2, $who(1), $kk, $item, $price, $money, $q(1, $now), $now)));
check($t($k, 1000, 100000, $noon) === ['sold', 'rival', 'fresh', 'quiet'], 'at noon in the sun, new here and rich: only what is so', $t($k, 1000, 100000, $noon));
$set['engine_weather'] = 'rain:99999999999';
item_add(2, $clock, 1);
$db->run("INSERT INTO `v4_heat` (`userid`, `at`, `points`, `file`) VALUES (2, ?, 6000, '')", [time()]);
unset($GLOBALS['mcc_heat']);
$got = $t(['days' => 4] + $k, 1001, 1500, $noon + 9 * 3600);
check($got === ['dear', 'sold', 'regular', 'weather', 'late', 'purse', 'another', 'rival', 'heat', 'quiet'], 'and on a wet night, a poor and hunted regular with one at home has everything to say but that it is the first time', $got);
$set['engine_weather'] = 'clear:99999999999';
$fresh();

// one played through
$open = fn (int $shop, int $i, int $now): string => keepers_haggle_open($ir, $who($shop), $stock[$shop][$i], $q($shop, $now), $now);
$row = fn (int $shop, int $u = 2): array => keepers_known($u, $shop);
check($open(1, $clock, $noon) === '' && count($row(1)['hag']['hand']) === 5, 'something goes on the counter');
check(str_contains($open(1, $mug, $noon), 'No haggling'), 'and nothing else today');
$hand = $row(1)['hag']['hand'];
$out = array_values(array_diff(array_keys($w['claims']), $hand))[0];
check(str_contains(keepers_haggle_say($ir, $who(1), $out, $q(1, $noon), $noon), 'Nothing said') && str_contains(keepers_haggle_say($ir, $who(1), "' OR 1", $q(1, $noon), $noon), 'Nothing said') && $row(1)['hag']['said'] === [], 'a thing that was not among the five cannot be said by forging it');
$say = array_values(array_intersect($hand, ['sold', 'rival', 'fresh', 'quiet']));
usort($say, fn (string $a, string $c): int => MCC_KEEPERS_OFF[keepers_heard($who(1), $c, true)] <=> MCC_KEEPERS_OFF[keepers_heard($who(1), $a, true)]);
$sum = 0;
foreach (array_slice($say, 0, 3) as $c) {
    keepers_haggle_say($ir, $who(1), $c, $q(1, $noon), $noon);
    $sum += MCC_KEEPERS_OFF[keepers_heard($who(1), $c, true)];
}
$h = $row(1)['hag'];
check($h['pct'] === min(12, $sum) && $h['pct'] >= 7 && $h['end'] === 'turns', 'three true things take off just what they are worth', [$h, $sum]);
check(str_contains(keepers_haggle_say($ir, $who(1), $say[0], $q(1, $noon), $noon), 'Nothing said'), 'there is no fourth, and nothing said twice');
$cost = keepers_price($item, 1000, $h['pct'], 10, 0);
$was = $cash();
foreach ([1, $cost - 1, 0, $cost + 1] as $forged) {
    keepers_haggle_buy($ir, $who(1), $forged, $noon);
}
check($cash() === $was && $held($clock) === 0, 'a price written in by hand buys nothing');
$out = keepers_haggle_buy($ir, $who(1), $cost, $noon);
check(str_contains($out, 'You bought 1 Clock') && $cash() === $was - $cost && $held($clock) === 1 && $cost < 1000, 'the one that was agreed does');
keepers_haggle_buy($ir, $who(1), $cost, $noon);
check($held($clock) === 1 && $cash() === $was - $cost, 'once');
check(keepers_today(2, keepers_day($noon))['saved'] === 1000 - $cost && $row(1)['days'] === 1 && $row(1)['likes'] >= 4 && count($row(1)['slips']) === 1, 'it is written down: what was saved, that you were in, and a slip');
check($open(1, $clock, $days(1)) === '', 'tomorrow there is another haggle');
$lie = null;
foreach ($row(1)['hag']['hand'] as $c) {
    $lie ??= keepers_true(2, $who(1), $row(1), $item, 1000, 100000, $q(1, $days(1)), $days(1))[$c] ? null : $c;
}
$likes = $row(1)['likes'];
keepers_haggle_say($ir, $who(1), (string)$lie, $q(1, $days(1)), $days(1));
check($row(1)['hag']['pct'] === 0 && $row(1)['likes'] === $likes - 2 && $row(1)['hag']['said'][0][1] === 'lie', 'something that is not so is found out, and costs a little regard');
$liar = ['temper' => 'sharp'] + $who(3);
$open(3, $mug, $noon);
$h3 = $row(3)['hag'];
$db->run('UPDATE `v4_keepers_known` SET `hag` = ? WHERE `userid` = 2 AND `shop` = 3', [json_encode(['hand' => ['late', 'weather', 'regular', 'quiet', 'heat'], 'pct' => 9] + $h3)]);
keepers_haggle_say($ir, $liar, 'late', null, $noon);
check($row(3)['hag']['end'] === 'lies' && $row(3)['hag']['pct'] === 0, 'somebody sharp ends it at the first, and all that had been won is gone');
check(str_contains($open(1, $tight, $days(2)), 'Nothing to take off') && $row(1)['hag_day'] === keepers_day($days(1)), 'a thing with no room in its price is not haggled over, and the day is not spent');
$set['engine_keepers'] = '';
$sunday = $who(1);
check(!keepers_in($sunday, $noon) && keepers_in($sunday, $days(1)) && str_contains($open(1, $clock, $noon + 7 * 86400), 'No bargains today') && str_contains(keepers_say(2, $sunday, '1', 0, $noon), 'Not in today'), 'on the day they are not in there is no talk and no bargain');
$set['engine_keepers'] = 'in';

// ---- an opinion
$fresh();
$i = keepers_stock(1, $stock[1][$mug]);
keepers_bought(2, 1, $i, 1, 40, $noon);
keepers_bought(2, 1, $i, 5, 40, $noon + 60);
check([$row(1)['likes'], $row(1)['days'], count($row(1)['slips'])] === [3, 1, 2], 'they like a customer more for the first thing in a day, and not for ten', $row(1));
foreach (range(1, 9) as $d) {
    keepers_bought(2, 1, $i, 1, 40, $days($d));
}
check(keepers_regular($row(1)) && keepers_terms($row(1), $days(9))[1] === 4, 'ten days of it make a regular');
$line = keepers_greeting(2, $who(1), $row(1), null, $days(10));
check(stripos($line, 'mug') !== false && keepers_greeting(2, $who(1), $row(1), null, $days(10) + 60) === $line, 'who is asked, as they come in, about what they bought; and hears the same if they step out and in again', $line);
check(count($row(1)['mem']) <= 10, 'and nobody remembers for ever');
$s = keepers_scene($who(1), $row(1));
$before = $row(1)['likes'];
check(str_contains(keepers_say(2, $who(1), $s['key'], 9, $days(10)), 'moved on') && str_contains(keepers_say(2, $who(1), 'x', 0, $days(10)), 'moved on') && $row(1)['talk_day'] === 0, 'an answer that was not offered is not an answer');
keepers_say(2, $who(1), $s['key'], 0, $days(10));
keepers_say(2, $who(1), $s['key'], 0, $days(10));
check($row(1)['likes'] === min(100, $before + $s['ways'][0][1]) && $row(1)['talk_day'] === keepers_day($days(10)), 'small talk counts once a day');
$heard = [$s['key']];
foreach (range(11, 11 + count($who(1)['scenes']) + count($b['shared']) - 2) as $d) {
    $s = keepers_scene($who(1), $row(1));
    $heard[] = $s['key'];
    keepers_say(2, $who(1), $s['key'], 1, $days($d));
}
check(count($heard) >= 18 && count(array_unique($heard)) === count($heard), 'and it is ' . count($heard) . ' days before anything comes round again');
$db->run("INSERT INTO `v4_keepers_known` (`userid`, `shop`, `likes`, `met`, `days`, `heard`, `hag`, `mem`, `slips`) VALUES (3, 1, 40, 1, 5, 'not json', '{\"a\":', '[]', 'null')");
check(keepers_row(3, 1, $db->row('SELECT * FROM `v4_keepers_known` WHERE `userid` = 3'))['heard'] === [] && keepers_greeting(3, $who(1), $row(1, 3), null, $noon) !== '', 'a row with rubbish in it is an empty one');

// ---- bringing back
$fresh();
$ir['money'] = 100000;
item_add(2, $clock, 9);
keepers_bought(2, 1, $item, 9, 1000, $noon);
$sl = keepers_slips(2, $who(1), $row(1), $noon + 3600);
check(array_map(fn (array $x): array => [$x[1], $x[2]], $sl) === [[5, 900]], 'nine tenths, and five at the most', $sl);
$was = $cash();
foreach ([[0, 6, 900], [0, 0, 900], [0, 1, 1000], [0, 1, 100000], [1, 1, 900]] as [$n, $qty, $quoted]) {
    keepers_return($ir, $who(1), $n, $qty, $quoted, $noon + 3600);
}
check($cash() === $was && $held($clock) === 9, 'no more, not for another price, and not on another slip');
keepers_return($ir, $who(1), 0, 2, 900, $noon + 3600);
keepers_return($ir, $who(1), 0, 2, 900, $noon + 3601);
check($cash() === $was + 1800 && $held($clock) === 7 && $row(1)['slips'][0][1] === 7, 'once a day in a shop');
check(keepers_slips(2, $who(1), $row(1), $days(1) + 60) === [], 'and within a day of buying it');
$fresh();
item_add(2, $clock, 1);
keepers_bought(2, 1, $item, 1, 1000, $noon);
kit_star(2, $clock, true);
unset($GLOBALS['mcc_kit_stars']);
check(keepers_slips(2, $who(1), $row(1), $noon + 60) === [], 'a thing with a star on it stays');
kit_star(2, $clock, false);
$db->exec('DELETE FROM `inventory` WHERE `inv_userid` = 2');
check(keepers_slips(2, $who(1), $row(1), $noon + 60) === [], 'and one that is gone cannot go back');

// ---- up a sleeve
$fresh();
$ok = [];
foreach (range(0, 200) as $d) {
    $r = keepers_room(2, $who(1), $d);
    $ok[] = count(array_unique($r['ways'])) === 3 && in_array($r['safe'], $r['ways'], true) && count($r['clues']) === 2 && !array_intersect($r['clues'], $w['moments'][$r['safe']][1])
        && count(array_filter(array_diff($r['ways'], [$r['safe']]), fn (string $x): bool => (bool)array_intersect($r['clues'], $w['moments'][$x][1]))) === 2;
}
check(!in_array(false, $ok, true), 'the room always shows why the other two will not come, and nothing against the one that will');
$room = keepers_room(2, $who(1), keepers_day($noon));
check(str_contains(keepers_pocket($ir, $who(1), $stock[1][$piano], $room['safe'], $noon), 'Not that') && str_contains(keepers_pocket($ir, $who(1), $stock[2][$mug], $room['safe'], $noon), 'Not that') && str_contains(keepers_pocket($ir, $who(1), $stock[1][$mug], array_values(array_diff(array_keys($w['moments']), $room['ways']))[0], $noon), 'Not that') && (int)$one('SELECT `brave` FROM `users` WHERE `userid` = 2') === 20, 'not a piano, not from another shop, and not at a moment that was not there');
check(str_contains(keepers_pocket($ir, $who(1), $stock[1][$mug], $room['safe'], $noon), 'up your sleeve') && $held($mug) === 1 && (int)$one('SELECT `brave` FROM `users` WHERE `userid` = 2') === 18 && $row(1)['likes'] === 0, 'at the right one it is yours, for two brave, and nobody the wiser');
check(str_contains(keepers_pocket($ir, $who(2), $stock[2][$mug], keepers_room(2, $who(2), keepers_day($noon))['safe'], $noon), 'Not now') && $held($mug) === 1, 'once a day, in all the shops together');
check(stripos(keepers_greeting(2, $who(1), $row(1), null, $days(1)), 'mug') !== false, 'the next day they are one short, and say so to the shelf');
$out = keepers_pocket($ir, $who(1), $stock[1][$mug], keepers_room(2, $who(1), keepers_day($days(3)))['safe'], $days(3));
check(str_contains($out, 'It had been counted') && $held($mug) === 1 && keepers_barred($row(1), $days(5)) && !keepers_barred($row(1), $days(7)), 'a second from the same shop within a fortnight is found out, however well it is done');
check($row(1)['likes'] === -30 && heat_facts(2)['points'] > 0, 'that costs thirty, and brings the law');
check(str_contains($open(1, $clock, $days(4)), 'No haggling') && str_contains(keepers_say(2, $who(1), keepers_scene($who(1), $row(1))['key'], 0, $days(4)), 'for today') && $row(1)['likes'] === -30, 'they do not talk to you for three days');
$db->exec('UPDATE `users` SET `money` = 5000 WHERE `userid` = 2');
$ir['money'] = 5000;
check(str_contains(shop_buy(2, $stock[1][$mug], 1, 40), 'You bought 1 Mug'), 'but anybody can always buy what is on the shelf');
$fresh();
$room = keepers_room(2, $who(3), keepers_day($noon));
$miss = array_values(array_diff($room['ways'], [$room['safe']]))[0];
keepers_pocket($ir, $who(3), $stock[3][$mug], $miss, $noon);
check($held($mug) === 0 && $row(3)['likes'] === -30 && $row(2)['likes'] === -8, 'the wrong moment is being caught, and their friends hear of it', [$row(3)['likes'], $row(2)['likes']]);
$db->exec('UPDATE `users` SET `brave` = 0 WHERE `userid` = 2');
check(str_contains(keepers_pocket($ir, $who(1), $stock[1][$mug], keepers_room(2, $who(1), keepers_day($days(1)))['safe'], $days(1)), 'nerve') && keepers_today(2, keepers_day($days(1)))['took_day'] !== keepers_day($days(1)), 'it takes nerve, and without it the day is not spent');

// ---- quarrels
$fresh();
$run = function (int $u, string $how, int $now, int $from = 1) use ($who, $q): string {
    $to = 3 - $from;
    keepers_carry($u, $who($from), $q($from, $now), $now);
    return keepers_word($u, $who($to), $q($to, $now), $how, $now);
};
check($q(1, $noon)['val'] === -40 && !$q(1, $noon)['mended'] && $q(3, $noon) === null && $q(2, $noon)['other']['id'] === 'pike', 'Miss Lamb and Mr. Pike are not speaking');
check(str_contains(keepers_word(2, $who(2), $q(2, $noon), 'soft', $noon), 'Nothing to deliver'), 'a message that nobody gave cannot be delivered');
check(str_contains($run(2, 'soft', $noon), 'edges off') && $q(1, $noon)['val'] === -32 && $row(1)['likes'] === 1 && $row(2)['likes'] === 3, 'one with the edges off does some good');
check(str_contains($run(2, 'soft', $noon), 'Nothing to deliver') && $q(1, $noon)['val'] === -32, 'one a day');
$run(3, 'plain', $noon);
check($q(1, $noon)['val'] === -38, 'word for word does harm');
$run(3, 'soft', $days(1), 2);
$run(2, 'soft', $days(1));
$was = $q(1, $days(1))['val'];
check($was === -38 - 1 + 16, 'a grudge comes back by itself, one a day; and either of them can send', $was);
$n = 1;
while (!$q(1, $days($n))['mended'] && $n < 40) {
    $n++;
    $last = $run(2, 'soft', $days($n));
    $last .= $q(1, $days($n))['mended'] ? '' : $run(3, 'soft', $days($n), 2);
}
check($q(1, $days($n))['mended'] && $n < 12 && str_contains($last, 'They are speaking') && in_array($q(1, $days($n))['mender'], [2, 3], true), "two people with some tact make peace in {$n} days");
check(str_contains(keepers_carry(2, $who(1), $q(1, $days($n)), $days($n + 1)), 'Nothing to carry') && (int)$one("SELECT COUNT(*) FROM `v4_wire` WHERE `text` LIKE '%Pike%speaking again%'") === 1, 'it is in the news, once, and there is nothing more to carry');
check($q(1, $days($n + 14))['mended'] && !$q(1, $days($n + 16))['mended'] && $q(1, $days($n + 16))['val'] === -40, 'a fortnight later they have found something else to be cross about');
$news = keepers_news_of('of', $ir, $who(2), keepers_quarrels(1, $days($n)), $days($n));
check(count(array_filter($news, fn (array $x): bool => str_contains($x[0][0], 'Enoch Pike gave me'))) === 0 && count(array_filter(keepers_news_of('of', $ir, $who(2), keepers_quarrels(1, $days($n + 20)), $days($n + 20)), fn (array $x): bool => str_contains($x[0][0], 'Enoch Pike gave me'))) === 1, 'and what they say of one another goes by how things stand');
$run(2, 'none', $days($n + 20));
check($q(1, $days($n + 20))['val'] === -40, 'a message lost in the post changes nothing between them');
keepers_carry(2, $who(1), $q(1, $days($n + 21)), $days($n + 21));
$has = fn (int $n): string => keepers_today(2, keepers_day($days($n)))['word'];
check($has($n + 40) === 'pike>lamb', 'a message is carried for as long as it takes', $has($n + 40));
$db->exec('UPDATE `shops` SET `shopLOCATION` = 2 WHERE `shopID` = 2');
keepers_shops(true);
check($has($n + 40) === '', 'but not to somebody whose shop staff have closed or moved: the player is free to take another');
$db->exec('UPDATE `shops` SET `shopLOCATION` = 1 WHERE `shopID` = 2');
keepers_shops(true);

// ---- the news is true
$fresh();
$plain = [];
foreach (range(0, 11) as $d) {
    foreach ([1, 2, 3, 4] as $shop) {
        foreach (keepers_news($ir, $who($shop), $row($shop), keepers_quarrels(1, $days($d)), $days($d)) as $l) {
            $plain[] = $l;
        }
    }
}
check(count($plain) === 48 && !array_filter($plain, fn (string $l): bool => $l === '' || preg_match('/\{\w+\}|\bof \.|  /', $l) === 1), 'twelve days of news from four shops, and no hole in any of it', array_values(array_filter($plain, fn (string $l): bool => $l === '' || preg_match('/\{\w+\}|  /', $l) === 1)));
check(count(array_unique($plain)) > 24, 'and they do not all tell the same', count(array_unique($plain)));
$law = fn (): array => keepers_news_of('law', $ir, $who(1), [], $noon)[0];
$calm = $law();
$db->run("INSERT INTO `v4_heat` (`userid`, `at`, `points`, `file`) VALUES (2, ?, 6000, '')", [time()]);
unset($GLOBALS['mcc_heat']);
check($calm[0] === $w['news']['clear'] && $law()[0] === $w['news']['law'] && (int)$law()[1]['lamps'] === heat_facts(2)['level'], 'the law asks after you only when it does');
$else = keepers_news_of('sellers', $ir, $who(1), [], $noon);
check(count($else) === 1 && $else[0][1]['thing'] === 'Far Thing' && $else[0][1]['shop'] === 'Far Shop', 'what another shop has got is what it has got', $else);
$off = array_column(array_column(keepers_news_of('off', $ir, $who(3), [], $noon), 1), 'day', 'who');
check(($off['Mr. Pike'] ?? '') === 'Sunday' && !isset($off['Mr. Pettifer']), 'and they know who is off, and when', $off);

// ---- under the counter
$fresh();
check(keepers_kept(2, 10, $who(1), $noon)['itmname'] === 'Far Thing', 'kept by is something of their sort that nobody in the city sells');
$db->exec("UPDATE `cities` SET `cityminlevel` = 11 WHERE `cityid` = 2");
check(keepers_kept(2, 10, $who(1), $noon) === null && keepers_kept(2, 11, $who(1), $noon) !== null, 'from no further than you could have gone for it');
$db->exec("UPDATE `cities` SET `cityminlevel` = 1 WHERE `cityid` = 2");
keepers_kept_buy($ir, $who(1), 900, $noon);
check($held($far) === 0, 'it is not for strangers, whatever they send');
foreach (range(0, 9) as $d) {
    keepers_bought(2, 1, $i, 1, 40, $days($d - 12));
}
foreach ([1, 899, 901] as $forged) {
    keepers_kept_buy($ir, $who(1), $forged, $days(1));
}
check($held($far) === 0, 'nor at a price of their own');
$was = $cash();
keepers_kept_buy($ir, $who(1), 900, $days(1));
keepers_kept_buy($ir, $who(1), 900, $days(1));
check($held($far) === 1 && $cash() === $was - 900, 'a regular gets one, once a week');
keepers_kept_buy($ir, $who(1), 900, $days(8));
check($held($far) === 2, 'and one the week after');

// ---- a game from before all this
foreach (['v4_keepers_known', 'v4_keepers_day', 'v4_keepers_ties', 'v4_keepers_shops'] as $table) {
    $db->run("DROP TABLE `{$table}`");
}
$steps = array_map(intval(...), explode(',', (string)$one("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_schema_steps'")));
$less = implode(',', array_diff($steps, [400]));
$db->run("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_schema_steps'", [$less]);
check(in_array(400, $steps, true) && schema_upgrade() === [400] && $row(1)['new'] && count(keepers_shops(true)) === 5 && keepers_shops()[1]['who'] === '', 'an older game is brought up to date, and its shops have somebody in them');
$db->run("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_schema_steps'", [$less]);
keepers_change(2, 1, fn (array $k): array => ['likes' => 12]);
check(schema_upgrade() === [400] && $row(1)['likes'] === 12, 'and a step that is started twice does no harm, and loses nothing');
$fresh();
echo $bad === 0 ? "keepers done\n" : "{$bad} wrong\n";
exit($bad === 0 ? 0 : 1);
