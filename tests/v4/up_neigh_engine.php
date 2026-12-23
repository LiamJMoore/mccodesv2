<?php
/** LMCodes: who comes to the door and who lodges in a player's house, with the clock and the dice in our own hands. Run by tests/v4/up_neigh.py. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'Person', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require_once "engine/{$f}.php";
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
$_SERVER['SCRIPT_NAME'] ??= '/dossier.php';
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail), 0, 900)) . "\n";
    $bad += $ok ? 0 : 1;
}
$day = 86400;
$now = time();
$ir = null;
$db->exec("UPDATE `users` SET `level` = 20, `money` = 1000000, `bankmoney` = 0, `energy` = 100, `maxenergy` = 100, `brave` = 60, `maxbrave` = 60, `jail` = 0, `hospital` = 0, `gang` = 0, `location` = 1, `maxwill` = 100, `will` = 100, `laston` = ? WHERE `userid` IN (2, 3)", [$now]);
$scenes = folk_scenes();
$who = folk_who(2, 20, 0, living_me(2, true));
$low = fn (int $a, int $b): int => $a;

// ------------------------------------------------------------------------------------------------ the words
$worth = folk_worth();
check(!preg_grep('/^BAD/', $worth), 'every scene is whole', array_values(preg_grep('/^BAD/', $worth)));
preg_match('/worth ([\d.]+) units/', implode("\n", $worth), $m);
check((float)$m[1] >= 4.0 && (float)$m[1] <= 4.7, 'and the best answer is worth what it was before there were so many: about four and a half', $m);
$first = array_filter($scenes, fn (array $s): bool => !in_array($s[0], ['next', 'arc', 'again'], true) && !str_contains($s[1], 'them') && !str_contains($s[1], 'met'));
$here = array_keys(require 'engine/living/callers.php');
$gone = array_filter($here, fn (string $k): bool => !in_array($scenes[$k][0], ['next', 'arc'], true) && !isset($scenes[$k . '2']));
check(!$gone, 'everybody who was there from the start has a second visit in them', array_values($gone));
$wrong = [];
foreach ($scenes as $k => $s) {
    if (preg_match('/who:([a-z]+)/', $s[1], $m) && con_mark($m[1]) === null && yard_person($m[1]) === null) {
        $wrong[] = $k;
    }
    $all = json_encode($s);
    if (!in_array($k, $here, true) && preg_match('/\x{2014}|\x{2013}|!/u', (string)$all) || preg_match('/\{(?!p\}|f\}|who\}|city\}|last\}|side\})/', implode(' ', array_map(fn ($x): string => is_array($x) ? implode(' ', array_map(fn ($y): string => is_array($y) ? implode(' ', $y) : (string)$y, $x)) : (string)$x, $s)))) {
        $wrong[] = $k;
    }
    if (in_array($s[0], ['conned', 'house', 'returned', 'sprung'], true) && !str_contains($s[1], 'them')) {
        $wrong[] = "{$k}: could be said by anybody";
    }
}
check(!$wrong, 'every name in them is somebody, and every gap in them can be filled', $wrong);

// ------------------------------------------------------------------------------------------------ who it is
$wrong = [];
$looks = [];
foreach (array_keys(con_book('marks')) as $k) {
    foreach (['never' => 'fond', 'clean' => 'fond', 'proud' => 'knew', 'sent' => 'knew'] as $end => $way) {
        $db->exec('DELETE FROM `v4_callers`');
        $p = guest_pick(2, 'conned', "con:{$k}:{$end}:", con_mark($k)['short'], $who, $now, $low);
        $id = folk_send(2, $p['scene'], $now - 5, $p['about'], 1, $now, $p['last'], $p['whom'], $p['after']);
        $c = folk_waiting(2, $now);
        $says = folk_say($scenes[$c['scene']][3], $c);
        if ($p['scene'] !== "con_{$k}" || $c['person'] !== con_mark($k)['name'] || $says !== folk_say($scenes["con_{$k}"][3][$way], $c) || stripos($says, e(con_mark($k)['short'])) === false) {
            $wrong[] = [$k, $end, $p['scene'], $c['person']];
        }
        $looks[$k] = guest_face($c, 88);
    }
    $p = guest_pick(2, 'conned', "con:{$k}:never:h", con_mark($k, true)['short'], $who, $now, $low);
    if (str_contains($scenes[$p['scene']][1], 'who:') || guest_row($p['whom'])['person'] !== con_mark($k, true)['name']) {
        $wrong[] = [$k, 'in disguise', $p['scene']];
    }
}
check(!$wrong && count(array_unique($looks)) === 12, 'whoever was conned comes themselves, as somebody who knows or somebody who does not, and in disguise they keep to it', $wrong);
$db->exec('DELETE FROM `v4_callers`');
$wrong = [];
foreach (['halfpenny', 'vetch', 'marlow', 'gussie', 'tick', 'deacon', 'fisk', 'pellet'] as $k) {
    $p = guest_pick(2, 'sprung', "yard:{$k}", yard_person($k)['name'], $who, $now, $low);
    if ($p['scene'] !== "out_{$k}" || guest_row($p['whom'])['person'] !== yard_person($k)['name']) {
        $wrong[] = [$k, $p];
    }
}
check(!$wrong, 'so does whoever was got out of Blackmoor', $wrong);
$wrong = [];
foreach (array_keys(prowl_book()) as $k) {
    $r = guest_row("home:{$k}:Penhallow");
    $soft = art_random($r['face'] * 131 + 17);
    $soft(0, 9);
    if ($r === null || str_contains($r['person'], '{') || !preg_match('/^(Mrs?\.|Miss|Dr\.|Sister|Madame|Captain|Colonel) /', $r['person']) || ($soft(0, 1) === 1) !== (preg_match('/^(Mrs|Miss|Sister|Madame)/', $r['person']) === 1) || $r !== guest_row("home:{$k}:Penhallow")) {
        $wrong[] = [$k, $r];
    }
}
check(!$wrong, 'every household has somebody to send, by name, always with the same face, and one that goes with the name', $wrong);

for ($i = (int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1'); $i < 30; $i++) {
    resident_arrive($i);
}
$db->exec('UPDATE `v4_residents` SET `due` = 4000000000');
$folk = $db->row("SELECT `r`.`userid`, `u`.`username` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` USING (`userid`) WHERE `r`.`state` = 1 ORDER BY `r`.`userid` LIMIT 1");
$rid = (int)$folk['userid'];
$db->exec('DELETE FROM `v4_resident_bonds`');
foreach (['hospitalise' => 'beat', 'mug' => 'mugged', 'leave' => 'spared'] as $how => $seed) {
    $GLOBALS['mcc_living_queue'] = [];
    living_fight(['userid' => 2, 'username' => 'player1'], ['userid' => $rid, 'username' => $folk['username']], $how, []);
    $q = $GLOBALS['mcc_living_queue'][2][$how];
    $p = guest_pick(2, $seed, $q['whom'], $q['about'], $who, $now, $low);
    $c = ['who' => $p['whom'], 'face' => $rid, 'person' => resident_plain($folk['username'])];
    check($p['whom'] === "res:{$rid}" && $scenes[$p['scene']][0] === $seed && str_contains($scenes[$p['scene']][1], 'them') && str_contains(guest_role($c), 'Resident'), "a resident can come round about it ({$how}), marked as one", $p);
    living_fight(['userid' => 2, 'username' => 'player1'], ['userid' => 3, 'username' => 'player3'], $how, []);
    $q = $GLOBALS['mcc_living_queue'][2][$how];
    $said = [];
    for ($i = 0; $i < 40; $i++) {
        $p = guest_pick(2, $seed, $q['whom'], $q['about'], $who, $now, fn (int $a, int $b): int => $i % ($b + 1));
        $said[$p['scene']] = $p['whom'];
    }
    check($q['about'] === 'player3' && $q['whom'] === '' && array_unique(array_values($said)) === [''] && !array_intersect(array_keys($said), ['hired', 'warned']) && !preg_grep('/^res_/', array_keys($said)), 'a real player never does, and nobody says what a real player has said', $said);
}
$GLOBALS['mcc_living_queue'] = [];

// ------------------------------------------------------------------------------------------------ what other pages pass on
$home = null;
foreach (range(0, MCC_PROWL_DOORS - 1) as $door) {
    $h = prowl_home(1, $door, $now);
    $home = $home ?? ($h['event'] !== 'let' ? $h : null);
}
$db->exec('DELETE FROM `v4_prowl_jobs`');
$db->exec('DELETE FROM `v4_prowl_things`');
$db->exec('DELETE FROM `v4_prowl`');
$db->exec('DELETE FROM `v4_prowl_doors`');
$night = prowl_start(2, $home['door'], 0, [], $now);
$dull = array_key_first(array_filter(prowl_things(), fn (array $t): bool => $t['kind'] !== 'cash' && $t['v'] >= 16));
$end = is_int($night) ? prowl_do(2, $night, 0, function (array &$x) use ($home, $dull): ?string {
    [$x['end'], $x['way'], $x['bag']] = ['clear', 'door', [['', '', $home['dear']['id']], ['', '', $dull]]];
    return null;
}, $now) : $night;
$q = $GLOBALS['mcc_living_queue'][2]['prowl'] ?? null;
check($end === null && $q !== null && $q['whom'] === "home:{$home['kind']}:{$home['s']}" && $q['about'] === lcfirst(strtok($home['dear']['name'], ',')), 'a house that was broken into says who lives there, and what they will miss most', [$end, $q]);
$GLOBALS['mcc_living_queue'] = [];
$thing = (int)$db->value('SELECT `id` FROM `v4_prowl_things` WHERE `userid` = 2 AND `thing` = ?', [$home['dear']['id']]);
$back = prowl_part(2, $thing, 'back', $now);
$q = $GLOBALS['mcc_living_queue'][2]['returned'] ?? null;
check(is_array($back) && $q !== null && $q['whom'] === "home:{$home['kind']}:{$home['s']}", 'and so does giving it back', [$back, $q]);
$GLOBALS['mcc_living_queue'] = [];
$db->exec('DELETE FROM `v4_con_known`');
$db->transaction(function () use ($db, $now): void {
    foreach (['proud' => 0, 'never' => 1] as $end => $hat) {
        $c = ['id' => 0, 'userid' => 2, 'mark' => 'gant', 'hat' => $hat, 'persona' => (string)array_key_first(con_personas()), 'state' => 'sting', 'data' => ['used' => [], 'facts' => [], 'lies' => [], 's' => ['crew' => []]]];
        con_finish($c, ['level' => 20, 'userid' => 2], $end, 100, 'Over.');
        check(($GLOBALS['mcc_living_queue'][2]['conned']['whom'] ?? '') === "con:gant:{$end}:" . ($hat ? 'h' : ''), "a con says who it was, how it ended ({$end}) and whether they were in disguise", $GLOBALS['mcc_living_queue']);
        $GLOBALS['mcc_living_queue'] = [];
    }
});
$spring = $db->insert('v4_springs', ['by_id' => 2, 'who' => 'marlow', 'way' => 'gate', 'made' => $now, 'night' => $now, 'ready' => json_encode((object)[])]);
$db->insert('v4_spring_crew', ['spring' => $spring, 'userid' => 2, 'part' => (string)(spring_turns('gate')[0] ?? 'gate')]);
$after = [];
$s = spring_row($spring);
$db->transaction(function () use (&$s, $spring, &$after): void {
    spring_end($s, spring_crew($spring), MCC_SPRING_GOOD[0], 0, $after);
});
foreach ($after as $do) {
    $do();
}
check(($GLOBALS['mcc_living_queue'][2]['sprung']['whom'] ?? '') === 'yard:marlow', 'and a night at Blackmoor says who got out', $GLOBALS['mcc_living_queue']);
$GLOBALS['mcc_living_queue'] = [];

// ------------------------------------------------------------------------------------------------ what they remember
/** A visit that has been and gone. */
$was = function (string $scene, int $choice, int $ago, string $whom = '') use ($db, $now, $day): int {
    $id = folk_send(2, $scene, $now - $ago * $day - 60, 'player3', 1, $now - $ago * $day - 60, null, $whom);
    $db->exec("UPDATE `v4_callers` SET `state` = 'done', `choice` = ?, `worked` = 1, `done_at` = ? WHERE `id` = ?", [$choice, $now - $ago * $day, $id]);
    return $id;
};
$db->exec('DELETE FROM `v4_callers`');
$old = $was('house_list', 2, 20, 'home:doctor:Lovell');
$p = guest_pick(2, 'house', 'home:doctor:Lovell', 'a snuff box', $who, $now, $low);
$id = folk_send(2, $p['scene'], $now - 5, $p['about'], 1, $now, $p['last'], $p['whom'], $p['after']);
$c = folk_waiting(2, $now);
check($p['scene'] === 'house_met' && (int)$c['came_from'] === $old && str_contains(folk_say($scenes['house_met'][3], $c), e('"' . $scenes['house_list'][4][2][0] . '"')), 'somebody who has been before remembers what you said to them', $p);
check(guest_pick(2, 'house', 'home:doctor:Fenwick', 'a snuff box', $who, $now, $low)['scene'] !== 'house_met', 'and somebody else of the same sort does not');
$wrong = [];
foreach ($scenes as $k => $s) {
    if ($s[0] !== 'again') {
        continue;
    }
    $one = substr($k, 0, -1);
    $lines = [];
    foreach ($scenes[$one][4] as $i => $x) {
        $db->exec('DELETE FROM `v4_callers`');
        $v = $was($one, $i, 30);
        $first = $db->row('SELECT * FROM `v4_callers` WHERE `id` = ?', [$v]);
        folk_send(2, $k, $now - 5, '', 0, $now, $first);
        $c = folk_waiting(2, $now);
        $says = folk_say($s[3], $c);
        $lines[] = $says;
        if ($c['person'] !== $first['person'] || $c['face'] !== $first['face'] || $c['about'] !== $first['about'] || !str_contains($says, folk_say($s[5][$i], $c)) || str_contains($says, '{')) {
            $wrong[] = [$k, $i, $says];
        }
    }
    if (count(array_unique($lines)) !== count($lines)) {
        $wrong[] = $k;
    }
}
check(!$wrong, 'a second visit is the same person, and says which of the answers they were given', $wrong);

// everything new comes first, then second visits from whoever came longest ago, then nobody
$db->exec('DELETE FROM `v4_callers`');
$order = [];
for ($i = 0; $i < 60; $i++) {
    $p = guest_pick(2, 'mugged', '', 'player3', $who, $now, $low);
    if ($p === null) {
        break;
    }
    $order[] = $p['scene'];
    $id = folk_send(2, $p['scene'], $now, $p['about'], 1, $now, $p['last'], $p['whom'], $p['after']);
    $db->exec("UPDATE `v4_callers` SET `state` = 'done', `choice` = 0, `worked` = 1, `done_at` = ? WHERE `id` = ?", [$now - 40 * $day + $i * $day, $id]);
}
$new = array_values(array_filter($order, fn (string $k): bool => $scenes[$k][0] === 'mugged'));
$then = array_values(array_filter($order, fn (string $k): bool => $scenes[$k][0] === 'again'));
check($order === [...$new, ...$then] && count($new) > 2 && array_map(fn (string $k): string => $k . '2', $new) === $then && count(array_unique($order)) === count($order), 'nothing is said twice: first everything new, then whoever came longest ago comes back', $order);
$db->exec('UPDATE `v4_callers` SET `done_at` = ? - 91 * 86400 WHERE `scene` = ?', [$now, $new[1]]);
check((guest_pick(2, 'mugged', '', 'player3', $who, $now, $low)['scene'] ?? '') === $new[1], 'and only after three months the same again');
$db->exec('DELETE FROM `v4_callers`');
foreach ($new as $i => $k) {
    $was($k, 0, 3);
}
check(guest_pick(2, 'mugged', '', 'player3', $who, $now, $low) === null, 'nobody comes back within the week');

// ------------------------------------------------------------------------------------------------ no more of them than there were
$db->exec('DELETE FROM `v4_callers`');
$db->exec('DELETE FROM `v4_standing` WHERE `userid` = 2');
$most = 0;
for ($i = 0; $i < 30; $i++) {
    living_deed(2, ['prowl', 'conned', 'crimes', 'sprung', 'outran', 'returned'][$i % 6], 1, 'a snuff box', ['home:doctor:Lovell', 'con:gant:proud:', '', 'yard:marlow', '', 'home:judge:Hale'][$i % 6]);
    living_flush(2);
}
$n = (int)$db->value("SELECT COUNT(*) FROM `v4_callers` WHERE `userid` = 2");
check($n === 1, 'one new visitor in a day, whatever is done in it', $n);
for ($i = 0; $i < 60; $i++) {
    $db->exec("UPDATE `v4_standing` SET `seeded` = ?, `today` = '' WHERE `userid` = 2", [living_day($now) - 1]);
    living_deed(2, 'prowl', 1, 'a snuff box', "home:doctor:Lovell{$i}");
    living_flush(2);
}
$n = (int)$db->value("SELECT COUNT(*) FROM `v4_callers` WHERE `userid` = 2 AND `state` = 'waiting'");
check($n === MCC_FOLK_AT_ONCE, 'and never more than three waiting', $n);
$db->exec('DELETE FROM `v4_callers`');
folk_send(2, 'out_marlow', $now - 3600, 'Marlow', 1, $now, null, 'yard:marlow');
check(folk_waiting(2, $now) !== null && folk_waiting(2, $now + 7 * $day + 1) === null && guest_until(folk_waiting(2, $now)) === $now + 7 * $day, 'somebody who is out of prison is only out for the week');
$db->exec('DELETE FROM `v4_callers`');
$db->exec("INSERT INTO `v4_callers` (`userid`, `scene`, `face`, `person`, `about`, `city`, `made`, `due`) VALUES (2, 'wallet', 4242, 'Ada Fenn', 'player3', 1, ?, ?)", [$now - $day, $now - 60]);
$c = folk_waiting(2, $now);
check($c !== null && $c['who'] === '' && str_contains(living_caller($c, $db->row('SELECT * FROM `users` WHERE `userid` = 2'), living_me(2, true)), 'Ada Fenn') && str_contains(folk_answer(2, (int)$c['id'], 0, $now), e($scenes['wallet'][4][0][0])), 'visits that were waiting before all this still open, and can be answered');

// every new scene, as the person it is about, answered every way
$wrong = [];
foreach ($scenes as $k => $s) {
    if (!str_contains(' ' . $s[1] . ' ', ' them ')) {
        continue;
    }
    $whom = preg_match('/who:([a-z]+)/', $s[1], $m) ? ($s[0] === 'conned' ? "con:{$m[1]}:sent:" : "yard:{$m[1]}") : ['conned' => 'con:gant:never:', 'sprung' => 'yard:tick', 'house' => 'home:judge:Hale', 'returned' => 'home:judge:Hale'][$s[0]] ?? "res:{$rid}";
    foreach ($s[4] as $i => $x) {
        for ($t = 0; $t < 2; $t++) {
            $db->exec('DELETE FROM `v4_callers`');
            $db->exec('DELETE FROM `v4_resident_bonds`');
            $db->exec('UPDATE `users` SET `energy` = 100, `brave` = 60, `jail` = 0, `hospital` = 0, `money` = 10000000 WHERE `userid` = 2');
            $id = folk_send(2, $k, $now - 5, 'a snuff box', 1, $now, null, $whom);
            $c = folk_waiting(2, $now);
            $says = folk_say($s[3], $c) . folk_answer(2, $id, $i, $now);
            $bond = $db->value('SELECT `standing` FROM `v4_resident_bonds` WHERE `resident` = ? AND `userid` = 2', [$rid]);
            if (preg_match('/\{[a-z]+\}/', $says) || $db->value('SELECT `state` FROM `v4_callers` WHERE `id` = ?', [$id]) !== 'done' || (str_starts_with($whom, 'res:') && $bond === null && !str_contains($x[1], 'odds'))) {
                $wrong[] = [$k, $i, $says];
            }
        }
    }
}
check(!$wrong, 'each of them can be answered every way, and a resident thinks better or worse of you for it', $wrong[0] ?? '');

// ================================================================================================ lodgers
$db->exec('DELETE FROM `houses`');
foreach ([[100, 0, 'Room'], [150, 12000, 'Bedsit'], [220, 40000, 'Flat'], [320, 110000, 'Terrace'], [450, 280000, 'Lifeboat'], [1000, 2700000, 'Lock House']] as [$w, $p, $n]) {
    $db->insert('houses', ['hWILL' => $w, 'hPRICE' => $p, 'hNAME' => $n]);
}
$db->exec('UPDATE `v4_residents` SET `state` = 1');
$clear = function () use ($db, $now): void {
    foreach (['v4_deeds', 'v4_mortgages', 'v4_lodgings', 'v4_resident_bonds', 'v3_spouses', 'events', 'v3_loans', 'v3_ledger'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec("UPDATE `users` SET `level` = 20, `money` = 1000000, `bankmoney` = 0, `maxwill` = 100, `will` = 100, `jail` = 0, `hospital` = 0, `laston` = ?, `lastip` = CONCAT('10.9.', `userid`, '.1'), `lastip_login` = CONCAT('10.9.', `userid`, '.1'), `lastip_signup` = CONCAT('10.9.', `userid`, '.1') WHERE `userid` IN (2, 3, 4)", [$now]);
};
$row = fn (int $deed): ?array => ($l = $db->row('SELECT * FROM `v4_lodgings` WHERE `deed` = ?', [$deed])) === null ? null : lodging_read($l);
$money = fn (int $u): int => (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$u]);
$told = fn (int $u): string => implode(' | ', array_column($db->all('SELECT `evTEXT` FROM `events` WHERE `evUSER` = ? ORDER BY `evID`', [$u]), 'evTEXT'));
$fine = fn (int $a, int $b): int => $b;                                    // nothing late, nothing comes up, everybody asks
/** A house on the board, and who has asked about it by the next morning. */
$let = function (int $will, int $user = 2) use ($db, $now, $fine): int {
    $id = $db->insert('v4_deeds', ['owner' => $user, 'will' => $will, 'at' => $now]);
    deed_list($user, $id, deed_rents(deed_houses()[$will]['price'])[1], 7);
    lodgers_tick($now, $fine);
    lodgers_tick($now + MCC_LODGE_WAIT, $fine);
    return $id;
};
$clear();
$id = $db->insert('v4_deeds', ['owner' => 2, 'will' => 320, 'at' => $now]);
lodgers_tick($now, $fine);
check($row($id) === null, 'nobody asks about a house that is not to let');
deed_list(2, $id, 660, 7);
lodgers_tick($now, $fine);
lodgers_tick($now + MCC_LODGE_WAIT - 60, $fine);
check($row($id)['asks'] === [], 'or before players have had a day at it');
lodgers_tick($now + MCC_LODGE_WAIT, $fine);
$asks = $row($id)['asks'];
$kinds = array_map(fn (array $a): string => lodger_kind($a['h']), $asks);
check($kinds === ['safe', 'steady', 'loud'] && count(array_unique(array_column($asks, 'r'))) === 3 && $asks[0]['p'] < $asks[1]['p'] && $asks[1]['p'] < $asks[2]['p'], 'then three do: the careful one offers least, and the loud one most', $asks);
check(str_contains($told(2), 'Three residents have asked about the Terrace') && substr_count($told(2), '<a') === 1, 'and the owner hears of it once', $told(2));
$wrong = [];
foreach ([5, 10, 20, 50, 100] as $level) {
    foreach (deed_houses() as $h) {
        foreach (lodger_offers($h['price'], lodger_cap($level)) as $kind => $p) {
            $bank = $h['price'] * (100 - MCC_MORTGAGE_DOWN) / 100 * MCC_MORTGAGE_RATE / 1000 / 7;
            if ($p >= deed_rents($h['price'])[0] || $p >= $bank || $p > lodger_cap($level)) {
                $wrong[] = [$level, $h['name'], $kind, $p, $bank];
            }
        }
    }
}
check(!$wrong, 'none of them pays what a player has to, or what the bank asks for the same house', $wrong);
preg_match("/'Letting to residents' => ([\d.]+)/", (string)file_get_contents('tools/dev/income.php'), $m);
check(abs((float)($m[1] ?? 0) - MCC_LODGE_CAP * (100 - MCC_RENT_TAX) / 100) < 0.001, 'and tools/dev/income.php counts all that they may pay', $m);

check(lodger_take(3, $id, $asks[0]['r'], $asks[0]['p'], $now) !== null && lodger_take(2, $id, $asks[0]['r'], $asks[2]['p'], $now) !== null && lodger_take(2, $id, 3, $asks[0]['p'], $now) !== null && $row($id)['resident'] === null, 'nobody else can let it, nor at another price, nor to somebody who did not ask');
$had = $money(2);
$pay = $asks[1]['p'];
$net = $pay - intdiv($pay * MCC_RENT_TAX, 100);
check(lodger_take(2, $id, $asks[1]['r'], $pay, $now) === null && $money(2) === $had + $net && $row($id)['resident'] === $asks[1]['r'], 'the one who is chosen pays a day at the door, less the city\'s part');
check((int)$db->value('SELECT COUNT(*) FROM `v4_deeds` WHERE `tenant` IS NOT NULL') === 0 && (int)$db->value('SELECT `maxwill` FROM `users` WHERE `userid` = ?', [$asks[1]['r']]) !== 0, 'and is no tenant: that is only ever a player');
lodgers_tick($now + 2 * $day + 10, $fine);
lodgers_tick($now + 2 * $day + 10, $fine);
check($money(2) === $had + 3 * $net && $row($id)['earned'] === 3 * $net, 'each day is paid once, however often the hour is struck', [$money(2) - $had, $net]);
lodgers_tick($now + 20 * $day, $fine);
$paid = $asks[1]['d'];
check($money(2) === $had + $paid * $net && $row($id)['resident'] === null && str_contains($told(2), 'has moved out') && $row($id)['last'] === $asks[1]['r'], 'their time is up after as many days as they said', [$paid, ($money(2) - $had) / $net]);
$db->exec('UPDATE `users` SET `laston` = ? WHERE `userid` = 2', [$now + 20 * $day]);
lodgers_tick($now + 20 * $day + MCC_LODGE_WAIT, $fine);
$again = array_values(array_filter($row($id)['asks'], fn (array $a): bool => $a['b'] === 1));
check(count($again) === 1 && $again[0]['r'] === $asks[1]['r'] && $again[0]['h'] === $asks[1]['h'], 'and somebody who liked it there asks again', $row($id)['asks']);

// all their houses together
$clear();
$db->exec('UPDATE `users` SET `level` = 5 WHERE `userid` = 2');
$a = $let(450);
$b = $let(450);
$cap = lodger_cap(5);
[$x, $y] = [$row($a)['asks'][2], $row($b)['asks']];
$y = array_values(array_filter($y, fn (array $k): bool => $k['r'] !== $x['r']))[0] ?? $y[1];
$r1 = lodger_take(2, $a, $x['r'], $x['p'], $now);
$r2 = lodger_take(2, $b, $y['r'], $y['p'], $now);
$sum = (int)$db->value('SELECT COALESCE(SUM(`rent`), 0) FROM `v4_lodgings` WHERE `resident` IS NOT NULL');
check($r1 === null && $sum <= $cap && ($r2 === null || str_contains($r2, 'at the most')), 'however many houses, a day\'s rent from residents stays under the cap for the level', [$cap, $sum, $r2]);
check(lodger_offers(2700000, 3) === [] && lodger_offers(100, 1000) === [], 'and nobody asks when there is nothing left of it, or for pennies');

// a player first
$clear();
$id = $let(320);
$ask = $row($id)['asks'][0];
lodger_take(2, $id, $ask['r'], $ask['p'], $now);
check(count(deed_board(3, 100, 450)[0]) === 1 && deed_rent(3, $id, 320, 660, 7, false, $now) === null, 'a house with a resident in it is still on the board, and a player can have it');
check($row($id)['resident'] === null && (int)$db->value('SELECT `tenant` FROM `v4_deeds` WHERE `id` = ?', [$id]) === 3 && str_contains($told(2), 'to make room'), 'the resident goes the same minute', $told(2));
lodgers_tick($now + 2 * $day, $fine);
check($row($id)['asks'] === [], 'and nobody asks while a player lives there');
foreach (['deed_sell' => fn (int $id): ?string => deed_sell(2, $id), 'deed_move' => fn (int $id): ?string => deed_move(2, $id), 'lodger_ask_out' => fn (int $id): ?string => lodger_ask_out(2, $id)] as $how => $do) {
    $clear();
    $db->exec('UPDATE `users` SET `maxwill` = 150 WHERE `userid` = 2');
    $id = $let(320);
    $ask = $row($id)['asks'][0];
    lodger_take(2, $id, $ask['r'], $ask['p'], $now);
    $out = $do($id);
    check($out === null && ($row($id)['resident'] ?? null) === null && (int)$db->value('SELECT `standing` FROM `v4_resident_bonds` WHERE `resident` = ? AND `userid` = 2', [$ask['r']]) === -1, "they go when the owner says so ({$how}), and remember it", $out);
}
$clear();
$id = $let(320);
$ask = $row($id)['asks'][0];
lodger_take(2, $id, $ask['r'], $ask['p'], $now);
$db->exec('DELETE FROM `v4_deeds` WHERE `id` = ?', [$id]);
lodgers_tick($now + 60, $fine);
check($row($id) === null && str_contains($told(2), 'not yours any more'), 'when the bank takes the house, that is the end of it');
$clear();
$id = $let(320);
$ask = $row($id)['asks'][0];
lodger_take(2, $id, $ask['r'], $ask['p'], $now);
$db->exec('UPDATE `v4_residents` SET `state` = 0 WHERE `userid` = ?', [$ask['r']]);
lodgers_tick($now + 60, $fine);
check($row($id)['resident'] === null && str_contains($told(2), 'has left the city'), 'or when they leave the city');
$db->exec('UPDATE `v4_residents` SET `state` = 1');

// late, and gone
$clear();
$id = $let(320);
$ask = $row($id)['asks'][2];
lodger_take(2, $id, $ask['r'], $ask['p'], $now);
$had = $money(2);
$net = $ask['p'] - intdiv($ask['p'] * MCC_RENT_TAX, 100);
$late = fn (int $a, int $b): int => $b === 100 ? 1 : $a;
$db->exec("UPDATE `v4_lodgings` SET `matters` = 'a b ' WHERE `deed` = ?", [$id]);              // nothing comes up this time
lodgers_tick($now + $day, $late);
check($money(2) === $had && $row($id)['owes'] === $ask['p'] && str_contains($told(2), 'did not have the rent'), 'the loud one can be late');
lodgers_tick($now + 2 * $day, $fine);
$two = 2 * $ask['p'] - intdiv(2 * $ask['p'] * MCC_RENT_TAX, 100);
check($money(2) === $had + $two && $row($id)['owes'] === 0, 'and pays both days the next time', $money(2) - $had);
lodgers_tick($now + 5 * $day, $late);
check($row($id)['resident'] === null && $money(2) === $had + $two && str_contains($told(2), 'in the night'), 'or goes in the night after three', $told(2));
$clear();
$id = $let(320);
$ask = $row($id)['asks'][0];
lodger_take(2, $id, $ask['r'], $ask['p'], $now);
$db->exec("UPDATE `v4_lodgings` SET `matters` = 'a b ' WHERE `deed` = ?", [$id]);
lodgers_tick($now + 3 * $day, $late);
check($row($id)['owes'] === 0, 'the careful one never is');

// something comes up
$wrong = [];
foreach (lodger_words('matters') as $k => $m) {
    if (end($m[3])[1] !== 0 || strlen($k) > 12 || array_diff($m[0], array_keys(MCC_LODGE_OFFER))) {
        $wrong[] = $k;
    }
    foreach ($m[3] as $i => $x) {
        $clear();
        $id = $let(320);
        $ask = $row($id)['asks'][array_search($m[0][0], ['safe', 'steady', 'loud'], true)];
        lodger_take(2, $id, $ask['r'], $ask['p'], $now);
        $db->exec('UPDATE `v4_lodgings` SET `matter` = ?, `matter_at` = ? WHERE `deed` = ?', [$k, $now, $id]);
        [$had, $was_end] = [$money(2), $row($id)['ends']];
        $said = null;
        $why = lodger_settle(2, $id, $k, $i, $said);
        $l = $row($id);
        $more = preg_match('/stay\+(\d+)/', $x[2], $g) ? (int)$g[1] : 0;
        if ($why !== null || $money(2) !== $had - $x[1] * $ask['p'] || str_contains((string)$said, '{') || ($l['resident'] === null) !== str_contains($x[2], 'leave') || $l['matter'] !== '' || ($l['resident'] !== null && $l['ends'] !== $was_end + $more * $day) || lodger_settle(2, $id, $k, $i, $said) === null) {
            $wrong[] = [$k, $i, $why, $said];
        }
        foreach ([$m[2], $x[0], $x[3], $m[1]] as $t) {
            preg_match('/!|\{(?!n\}|h\})/', $t) && $wrong[] = $t;
        }
    }
}
check(!$wrong, 'whatever comes up can be answered every way, once, for what it says on the button', $wrong);
$clear();
$id = $let(320);
$ask = $row($id)['asks'][0];
lodger_take(2, $id, $ask['r'], $ask['p'], $now);
$db->exec("UPDATE `v4_lodgings` SET `ends` = ? WHERE `deed` = ?", [$now + 28 * $day, $id]);
$up = fn (int $a, int $b): int => 1;
lodgers_tick($now + $day, $up);
$one = $row($id)['matter'];
check($one !== '' && str_contains($told(2), 'would like a word'), 'now and then something does come up', $one);
lodgers_tick($now + 2 * $day, $up);
check($row($id)['matter'] === $one, 'one thing at a time');
lodgers_tick($now + 3 * $day + 60, $fine);
check($row($id)['matter'] === '' && $row($id)['resident'] === $ask['r'], 'and saying nothing is an answer');
for ($i = 4; $i < 27; $i++) {
    lodgers_tick($now + $i * $day + 60, $up);
    $db->exec("UPDATE `v4_lodgings` SET `matter` = '' WHERE `deed` = ?", [$id]);
}
check(substr_count($row($id)['matters'], ' ') === 2, 'twice in a stay at the most', $row($id)['matters']);
$clear();
exit($bad ? 1 : 0);
