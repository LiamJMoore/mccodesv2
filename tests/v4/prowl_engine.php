<?php
/** Housebreaking: the people and their week, the night as a sum, and the rows. Run by tests/v4/prowl.py. */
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
$_SERVER['SCRIPT_NAME'] ??= '/prowl.php';
$ir = ['userid' => 2, 'location' => 1, 'username' => 'player1', 'lastip' => ''];
$now = (int)strtotime('2027-03-10 14:20:00');                               // a Wednesday; nothing below reads the real clock for the street

// ---- the words
$wrong = [];
foreach (prowl_book() as $id => $b) {
    $rooms = MCC_PROWL_PLANS[$b['plan']]['rooms'];
    $n = 0;
    foreach ($b['loot'] as $room => $things) {
        foreach ($things as $t) {
            $n++;
            if (!isset($rooms[$room]) || prowl_thing($t['id'], $id) === null) {
                $wrong[] = "{$id}: {$room} {$t['id']}";
            }
        }
    }
    if ($n < 8 || count($b['talk']) !== 3 || count($b['bluff']) !== 2 || count($b['scene']['ways']) !== 2 || !isset($rooms[$b['weak']['room']]) || strlen($b['dear']['id']) > 12 || strlen($id) > 12) {
        $wrong[] = $id;
    }
}
check(count(prowl_book()) === 36 && $wrong === [], 'thirty-six households, every thing and every room of theirs exists', $wrong);
$text = '';
foreach (['homes', 'things', 'words'] as $f) {
    $text .= file_get_contents("engine/prowl/{$f}.php");
}
check(preg_match('/[^\x00-\x7F]/', $text) === 0, 'the words are plain letters');

// ---- the street
$kinds = [];
$ok = true;
$shut = $hours = 0;
$moved = false;
foreach (range(1, 14) as $city) {
    $s = array_map(fn (int $d): array => prowl_home($city, $d, $now), range(0, 11));
    $ok = $ok && count(array_unique(array_column($s, 's'))) === 12 && count(array_unique(array_column($s, 'kind'))) === 12;
    foreach ($s as $d => $h) {
        for ($i = 0; $i < 56; $i++) {
            $hours++;
            $shut += prowl_house(prowl_home($city, $d, $now + $i * 3 * 3600), $now + $i * 3 * 3600) === 'e' ? 1 : 0;
        }
        $moved = $moved || prowl_home($city, $d, $now + 40 * 86400)['stay'] !== $h['stay'];
    }
}
check($ok, 'twelve different households in every street, with twelve names');
check($shut > $hours * 0.12 && $shut < $hours * 0.6, 'houses are empty some of the time and not most of it', [$shut, $hours]);
check($moved, 'people move away in the end');
check(prowl_home(3, 5, $now) === prowl_home(3, 5, $now + 60), 'a household is the same household a minute later');

// ---- a night with nothing behind it: the same presses, the same night
$pickh = function (string $state, int $from) : array {
    for ($i = 0; $i < 24 * 7; $i++) {
        foreach (range(1, 14) as $c) {
            foreach (range(0, 11) as $d) {
                $h = prowl_home($c, $d, $from + $i * 3600);
                if ($h['event'] === '' && $h['dog'] === null && prowl_house($h, $from + $i * 3600) === $state && prowl_house($h, $from + $i * 3600 + 3600) === $state && (int)date('G', $from + $i * 3600) < 4) {
                    return [$h, $from + $i * 3600];
                }
            }
        }
    }
    return [];
};
$with = ['tools' => ['picks', 'soles'], 'locks' => [1, 1], 'gone' => [], 'know' => ['stair', 'weak', 'sleep', 'bluff', 'in'], 'nosy' => false, 'beside' => [], 'beat' => [50], 'sky' => 'clear', 'wary' => 0, 'dog' => null];
[$home, $when] = $pickh('a', $now - $now % 3600);
$go = function () use ($home, $when, $with): array {
    $x = prowl_begin($home, $when, $with);
    foreach ([['enter', 'back'], ['slow', ''], ['still', ''], ['leave', '']] as [$do, $what]) {
        prowl_act($x, $do, $what);
        $x['step']++;
    }
    return $x;
};
$x = $go();
check($x === $go() && in_array($x['end'] ?? '', ['empty', 'clear'], true), 'there is no luck in it: the same presses make the same night', $x['end'] ?? $x['stage']);
$x = prowl_begin($home, $when, $with);
prowl_act($x, 'enter', 'back');
check(prowl_act($x, 'go', 'nowhere') !== null && prowl_act($x, 'take', '0') !== null && prowl_act($x, 'put', '9') !== null && prowl_act($x, 'bluff', '') !== null, 'nothing that is not there can be done');
$loud = $x;
prowl_noise($loud, 90);
check($loud['woken'] >= 1, 'a noise like that wakes somebody');
for ($i = 0; $i < 12 && $loud['stage'] === 'in' && !isset($loud['end']); $i++) {
    prowl_wait($loud, 1);
}
check($loud['stage'] === 'met', 'and they come to where it was made', $loud['stage']);
$said = $loud;
check(prowl_act($said, 'bluff', '') === null && $said['stage'] === 'in' && prowl_act($said, 'bluff', '') !== null, 'the right thing can be said once');
$dumb = $loud;
$dumb['know'] = [];
check(prowl_act($dumb, 'bluff', '') !== null, 'and not by somebody who does not know it');
$run = $loud;
$run['bag'] = [['', -1, 'opal', 20]];
$run['people'][$run['by']]['grip'] = true;
prowl_act($run, 'run', '');
check($run['end'] === 'jail', 'too much in the bag and a grip like a gate: the cells');
$late = $x;
prowl_wait($late, MCC_PROWL_LONG - $late['m']);
check($late['police'] !== null || $late['stage'] !== 'in', 'nobody lives there for ever');

// ---- hours on the step do not make a house safe
$slow = [];
for ($i = 0; $i < 24 * 7 && !$slow; $i++) {
    foreach (range(1, 14) as $c) {
        foreach (range(0, 11) as $d) {
            $t = $now - $now % 3600 + $i * 3600;
            $h = prowl_home($c, $d, $t);
            $all = array_filter(prowl_changes($h, $t, $t + 8 * 3600), fn (array $z): bool => $z[0] > $t + 315 * 60);
            if ($h['event'] !== 'let' && $all && prowl_house($h, $t + 240 * 60) === 'e' && prowl_house($h, $t + 315 * 60) === 'e' && reset($all)[3] !== '.') {
                $slow = [$h, $t, intdiv(reset($all)[0] - $t, 60)];
                break 2;
            }
        }
    }
}
[$h, $t, $due] = $slow;
$x = prowl_begin($h, $t, $with);
for ($i = 0; $i < 30 && prowl_act($x, 'wait', '') === null; $i++) {
    $x['step']++;
}
check($i === MCC_PROWL_LONG / 15 && !str_contains(prowl_step_html($x, fn (string $do): string => "[{$do}]"), '[wait]') && prowl_act($x, 'home', '') === null, 'nobody waits in a doorway all night, and the button goes when it does nothing', [$i, $x['m']]);
unset($x['end']);
prowl_act($x, 'enter', 'back');
$x['people'] = array_map(fn (array $p): array => ['kn' => false] + $p, $x['people']);
while ($x['stage'] === 'in' && $x['m'] < $due) {
    prowl_act($x, 'still', '');
}
check($x['stage'] === 'met' || array_filter($x['people'], fn (array $p): bool => $p['s'] !== '.'), 'whoever is due home comes home, however long the burglar stood outside', [$x['stage'], $x['m'], $due]);
$x = prowl_begin($h, $t, $with);
for ($i = 0; $i < MCC_PROWL_LONG / 15; $i++) {
    prowl_act($x, 'wait', '');
}
$x['people'] = [];
prowl_act($x, 'enter', 'back');
prowl_wait($x, 60);
$early = $x['police'];
for ($i = 0; $i < 60 && $x['stage'] === 'in'; $i++) {
    prowl_act($x, 'still', '');
}
check($early === null && $x['stage'] === 'law' && $x['why'] === 'late' && $x['m'] - $x['in'] < MCC_PROWL_LONG + 20, 'and the street wonders about four hours in a house, whenever they began', [$early, $x['stage'], $x['m']]);

// ---- the notebook
$note = ['stay' => 1, 'squares' => 1 << prowl_square($now), 'facts' => 0, 'visits' => 0, 'last' => 0, 'face' => 0, 'soft' => 0, 'taken' => []];
check(prowl_sure($note, $now) === 2 && prowl_sure($note, $now + 86400) === 1 && prowl_sure($note, $now + 6 * 3600) === 0 && prowl_sure($note, $now + 3 * 86400) === 0, 'what was watched is known, the same hours on another weekday are a guess, a Saturday is not');

// ---- the rows
$wipe = function () use ($db): void {
    foreach (['v4_prowl', 'v4_prowl_doors', 'v4_prowl_jobs', 'v4_prowl_things', 'v4_heat', 'v4_chases'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec('UPDATE `users` SET `level` = 20, `energy` = 200, `maxenergy` = 200, `brave` = 60, `maxbrave` = 60, `hp` = 500, `maxhp` = 500, `jail` = 0, `hospital` = 0, `money` = 100000, `location` = 1 WHERE `userid` = 2');
};
$me = fn (string $c): int => (int)$GLOBALS['db']->value("SELECT `{$c}` FROM `users` WHERE `userid` = 2");
$wipe();
$got = prowl_watch(2, 0, 0, 3, $now);
check(is_array($got) && $me('energy') === 194 && prowl_me(2)['memo']['beat'][1] === prowl_week($now), 'an evening in the tea room: four doors, the constable, and some energy', $got);
check(is_string(prowl_watch(2, 0, 0, 3, $now)) && $me('energy') === 194, 'the same press again is nothing');
$notes = prowl_notes(2, 1, $now);
$door = 0;
while (prowl_home(1, $door, $now)['event'] === 'let') {
    $door++;
}
check((bool)(($notes[$door]['squares'] >> prowl_square($now + 5 * 3600)) & 1), 'and it is in the notebook');
$k = is_array(prowl_ask(2, 1, $door, 'char', $now));
$notes = prowl_notes(2, 1, $now);
check($k && prowl_knows($notes[$door], 'loot') && prowl_knows($notes[$door], 'stair') && $me('money') === 100000 - prowl_drink(20), 'a drink for Mrs. Tibbs');
prowl_ask(2, 2, $door, 'pub', $now);
prowl_ask(2, 3, $door, 'milk', $now);
prowl_knock(2, 4, $door, $now);
check(is_string(prowl_knock(2, 5, $door, $now)), 'five a day');
$db->exec("UPDATE `v4_prowl` SET `used` = 0 WHERE `userid` = 2");
$db->exec('UPDATE `users` SET `energy` = 2 WHERE `userid` = 2');
$cash = $me('money');
check(is_string(prowl_ask(2, 0, $door, 'pub', $now)) && $me('money') === $cash, 'too tired: and the drink is not paid for either');
$db->exec('UPDATE `users` SET `energy` = 200, `brave` = 1 WHERE `userid` = 2');
check(is_string(prowl_start(2, $door, 0, ['picks'])) && $me('energy') === 200, 'no nerve: and no energy lost');
$db->exec('UPDATE `users` SET `brave` = 60 WHERE `userid` = 2');
check(is_string(prowl_start(2, $door, 0, ['picks', 'soles', 'sack'])), 'two pockets');

$t = time();                                                                 // from here on the real clock: the rows are read by it
$city = 1;
$d = 0;
while (prowl_home($city, $d, $t)['event'] === 'let') {
    $d++;
}
$h = prowl_home($city, $d, $t);
$id = prowl_start(2, $d, 0, ['picks', 'sack']);
check(is_int($id) && $me('energy') === 170 && $me('brave') === 48, 'out for the night', $id);
check(is_string(prowl_start(2, $d, 0, [])), 'one house at a time');
/** Put the night where a test wants it. */
$set_scene = function (array $change) use ($db, &$id): array {
    $x = json_decode((string)$db->value('SELECT `scene` FROM `v4_prowl_jobs` WHERE `id` = ?', [$id]), true);
    $x = $change + $x;
    $db->exec('UPDATE `v4_prowl_jobs` SET `scene` = ? WHERE `id` = ?', [prowl_pack($x), $id]);
    return $x;
};
$exit = MCC_PROWL_PLANS[$h['plan']]['exit'];
$first = array_key_first($h['loot']);
$dear = $h['dear']['id'];
$bag = [[$first, 0, 'tiara', 2], [$first, 1, 'opal', 1], ['', -1, $dear, 1]];
$x = $set_scene(['stage' => 'in', 'way' => 'back', 'room' => $exit, 'been' => [$exit], 'people' => [], 'dog' => null, 'bag' => $bag, 'end' => null]);
$db->exec('UPDATE `v4_prowl_jobs` SET `scene` = REPLACE(`scene`, \',"end":null\', \'\') WHERE `id` = ?', [$id]);
$exp = (float)$db->value('SELECT `exp` FROM `users` WHERE `userid` = 2');
check(prowl_press(2, $id, 99, 'leave', '') !== null && prowl_press(3, $id, 0, 'leave', '') !== null, 'not with an old press, and not by somebody else');
$why = prowl_press(2, $id, 0, 'leave', '');
$j = prowl_last(2, $id);
check($why === null && $j !== null && $j['state'] === 'clear' && $j['named'] === 'tiara', 'home with it, and the best of it is in the paper', [$why, $j['state'] ?? '']);
check(prowl_press(2, $id, 0, 'leave', '') !== null && prowl_press(2, $id, 1, 'leave', '') !== null && (int)$db->value('SELECT COUNT(*) FROM `v4_prowl_things`') === 3, 'once');
check((float)$db->value('SELECT `exp` FROM `users` WHERE `userid` = 2') > $exp && heat_facts(2)['points'] > 0, 'some EXP and some heat', heat_facts(2));
check((int)$db->value("SELECT COUNT(*) FROM `v4_prowl_jobs` WHERE `state` = 'on'") === 0 && is_string(prowl_start(2, ($d + 1) % 12, 0, [])), 'one night in a day');
$notes = prowl_notes(2, $city, $t);
$recent = prowl_recent($city, 2, $t);
check($notes[$d]['visits'] === 1 && prowl_locks($h, $notes[$d], $recent)[0] >= min(3, $h['locks'][0] + 1) && $recent[0]['by'] === 'you', 'they have bought a lock, and the street knows');
check(prowl_recent($city, 3, $t)[0]['by'] === 'somebody', 'and nobody else is told who');
$hoard = prowl_hoard(2);
$by = array_column($hoard, null, 'thing');
$r = prowl_me(2);
$hot = prowl_offer($by['tiara'], $r, $t);
$cold = prowl_offer(['hot' => 0] + $by['tiara'], $r, $t);
check($hot[0] < $cold[0] && $cold[0] <= $by['tiara']['worth'] * (MCC_PROWL_RATE + 10 + MCC_PROWL_WANT) / 100, 'half for what is in the paper, and never what it is worth', [$hot, $cold]);
$cash = $me('money');
$got = prowl_part(2, $by['opal']['id'], 'sell');
check(is_array($got) && $me('money') === $cash + $got['money'] && is_string(prowl_part(2, $by['opal']['id'], 'sell')), 'sold, once');
check(is_string(prowl_part(3, $by['tiara']['id'], 'sell')) && is_string(prowl_part(2, $by['tiara']['id'], 'back')), 'not by somebody else, and a tiara is not a thing to give back');
$db->exec('UPDATE `users` SET `location` = 2 WHERE `userid` = 2');
check(is_string(prowl_part(2, $by[$dear]['id'], 'back')), 'it has to be put back where it came from');
$db->exec('UPDATE `users` SET `location` = 1 WHERE `userid` = 2');
prowl_part(2, $by[$dear]['id'], 'keep');
$got = prowl_part(2, $by[$dear]['id'], 'back');
$notes = prowl_notes(2, $city, $t);
check(is_array($got) && $notes[$d]['soft'] === 1 && max(array_column($notes, 'facts')) === 255 && prowl_me(2)['given'] === 1, 'kept, thought better of, and given back: a page about another door comes of it', $got);
$db->exec("UPDATE `v4_prowl_things` SET `state` = 'held' WHERE `thing` = ?", [$dear]);
check(is_array(prowl_part(2, $by[$dear]['id'], 'ask')) && is_string(prowl_part(2, $by[$dear]['id'], 'collect')) && is_string(prowl_part(2, $by[$dear]['id'], 'back')), 'a price asked: the money takes its time');
$cash = $me('money');
$got = prowl_part(2, $by[$dear]['id'], 'collect', $t + MCC_PROWL_POST + 60);
check(is_array($got) && $me('money') === $cash + $by[$dear]['worth'] * MCC_PROWL_ASK && is_string(prowl_part(2, $by[$dear]['id'], 'collect', $t + MCC_PROWL_POST + 60)), 'and is there once');

// ---- caught, and forgotten about
$wipe();
$id = prowl_start(2, $d, 0, []);
$set_scene(['stage' => 'law', 'way' => 'back', 'room' => $exit, 'why' => 'sent', 'bag' => [[$first, 0, 'tiara', 2]]]);
check(prowl_press(2, $id, 0, 'sit', '') === null && $me('jail') > 0 && (int)$db->value('SELECT COUNT(*) FROM `v4_prowl_things`') === 0, 'the cells, and nothing to show for it', $me('jail'));
$wipe();
$id = prowl_start(2, $d, 0, []);
$set_scene(['stage' => 'law', 'way' => 'back', 'room' => $exit, 'why' => 'sent', 'bag' => [[$first, 0, 'tiara', 2]]]);
check(prowl_press(2, $id, 0, 'over', '') === null && heat_facts(2)['chase'] !== null, 'over the wall, with the police behind');
$wipe();
$id = prowl_start(2, $d, 0, []);
$set_scene(['last' => $t - MCC_PROWL_IDLE - 5, 'stage' => 'in', 'way' => 'back', 'room' => $exit, 'bag' => [[$first, 0, 'tiara', 2]]]);
check(prowl_open(2) === null && (string)$db->value('SELECT `state` FROM `v4_prowl_jobs` WHERE `id` = ?', [$id]) === 'away' && (int)$db->value('SELECT COUNT(*) FROM `v4_prowl_things`') === 0, 'a night that is left lying about is over, with nothing');
foreach (['met', 'law'] as $stage) {
    $wipe();
    $id = prowl_start(2, $d, 0, []);
    $set_scene(['last' => $t - MCC_PROWL_IDLE - 5, 'stage' => $stage, 'way' => 'back', 'room' => $exit, 'why' => 'sent', 'by' => 0, 'bag' => [[$first, 0, 'tiara', 2]]]);
    prowl_open(2);
    $left = [(string)$db->value('SELECT `state` FROM `v4_prowl_jobs` WHERE `id` = ?', [$id]), prowl_notes(2, $city, $t)[$d]['face'], heat_facts(2)['points'], (int)$db->value('SELECT COUNT(*) FROM `v4_prowl_things`')];
    $wipe();
    $id = prowl_start(2, $d, 0, []);
    $set_scene(['stage' => $stage, 'way' => 'back', 'room' => $exit, 'why' => 'sent', 'by' => 0, 'bag' => [[$first, 0, 'tiara', 2]]]);
    prowl_press(2, $id, 0, 'drop', '');
    $gap = abs($left[2] - heat_facts(2)['points']);              // heat cools by the second, and a second may pass between the two
    check([$left[0], $left[1], $left[3]] === ['seen', 1, 0] && $gap < 0.05, "to shut the page on them is no better than to drop the bag and run: {$stage}", [$left, heat_facts(2)['points']]);
}

// ---- the hour on the button is the hour that is meant, and nobody is robbed before they have moved in
$base = (int)strtotime('2027-03-10 13:59:50');
$door = 0;
while (prowl_home(1, $door, $base)['event'] === 'let') {
    $door++;
}
$note = prowl_notes(2, 1, $base)[$door];
preg_match_all("/value='(\\d+)' id='h\\d+'( checked)?[^>]*><label[^>]*><b>([^<]+)/", prowl_hours_html(prowl_home(1, $door, $base), $note, 1, $base, 0), $m);
$at = (int)$m[1][6];
$begins = [];
foreach ([0, 20, 1800] as $later) {
    $wipe();
    $id = prowl_start(2, $door, $at, [], $base + $later);
    $begins[] = date('H:i', (int)json_decode((string)$db->value('SELECT `scene` FROM `v4_prowl_jobs` WHERE `id` = ?', [$id]), true)['at']);
}
check($begins === [$m[3][6], $m[3][6], $m[3][6]] && $m[2] === [' checked', ...array_fill(0, 23, '')], 'the clock may strike while they choose', [$begins, $m[3][6]]);
$wipe();
check(is_int(prowl_start(2, $door, (int)$m[1][1], [], $base + 20)), 'and the hour that has just struck will still do');
$wipe();
check(is_string(prowl_start(2, $door, (int)$m[1][1], [], $base + 4000)) && is_string(prowl_start(2, $door, $at + 60, [], $base)) && is_string(prowl_start(2, $door, $at + 86400, [], $base)) && $me('energy') === 200, 'one that is over, or was never on the page, will not, and costs nothing');
preg_match_all("/value='(\\d+)' id='h\\d+' checked/", prowl_hours_html(prowl_home(1, $door, $base), $note, 1, $base + 20, $at), $m);
check($m[1] === [(string)$at], 'and it is still the one chosen when the page comes back', $m[1]);
$move = [];
for ($w = 0; $w < 20 && !$move; $w++) {
    $sunday = (int)strtotime('2027-03-14 20:30') + $w * 7 * 86400;
    for ($k = 0; $k < 12 && !$move; $k++) {
        $move = prowl_home(1, $k, $sunday)['event'] === 'let' ? [$k, $sunday] : [];
    }
}
[$k, $sunday] = $move;
$one = (int)strtotime(date('Y-m-d', $sunday + 86400) . ' 01:00');
check(is_string(prowl_start(2, $k, $one, [], $sunday)) && $me('energy') === 200 && is_int(prowl_start(2, $k, 0, [], $one)), 'a house to let is empty until Monday comes, whatever hour is asked for');
$wipe();
$db->exec("INSERT INTO `v4_prowl` (`userid`, `day`, `memo`) VALUES (2, '2020-01-01', '')");
$db->exec("INSERT INTO `v4_prowl_doors` (`userid`, `city`, `door`, `stay`, `taken`) VALUES (2, 1, 0, ?, '')", [prowl_home(1, 0, $t)['stay']]);
check(prowl_me(2)['used'] === 0 && prowl_notes(2, 1, $t)[0]['taken'] === [], 'empty rows are read as nothing yet');
$wipe();
echo $bad === 0 ? "prowl done\n" : "{$bad} failed\n";
exit($bad === 0 ? 0 : 1);
