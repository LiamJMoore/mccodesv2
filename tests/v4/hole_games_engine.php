<?php
/** The parts of tests/v4/hole_games.py that no page can be made to show in a fixed order: two at one door, an envelope at the last moment, and the Corner's hidden side. */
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
include 'config.php';
require "class/class_db_{$_CONFIG['driver']}.php";
$db = new class extends database {
    public array $then = [];                                   // [a piece of a statement, what happens in the city straight after somebody has read that]
    public function row(string $sql, array $params = []): ?array
    {
        $r = parent::row($sql, $params);
        if ($this->then && str_contains($sql, $this->then[0])) {
            [, $do] = $this->then;
            $this->then = [];
            $do();
        }
        return $r;
    }
};
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');

// ---- one of two at once: started below, says what it was told and goes
if (($argv[1] ?? '') === 'home') {
    exit(is_array(spy_go_home((int)$argv[2])) ? 'in' : 'no room');
}
if (($argv[1] ?? '') === 'open') {
    exit(rig_open_bids((int)$argv[2]) ? 'opened' : 'not yet');
}

if (($argv[1] ?? '') === 'give') {
    exit(gang_donate((int)$argv[2], 2, 1000000, 500)['ok'] ? 'given' : 'refused');
}

$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok ? '' : "\n      " . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}

/** Start one of the above beside us. */
$start = function (string $do, int $id): array {
    $p = proc_open([PHP_BINARY, __FILE__, $do, (string)$id], [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes);
    return [$p, $pipes[1]];
};
$said = function (array $p): string {
    $out = trim(stream_get_contents($p[1]));
    proc_close($p[0]);
    return $out;
};
$other = new mysqli($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);      // the one who holds the door
/** Until $n statements like $like are waiting. They wait for $other and nobody else, so they stay there. */
$waiting = function (string $like, int $n, int $looks = 400) use ($db): bool {
    for ($i = 0; $i < $looks; $i++) {
        $there = array_filter($db->all('SHOW FULL PROCESSLIST'), fn (array $r): bool => ($r['db'] ?? '') === $GLOBALS['_CONFIG']['database'] && ($r['Command'] ?? '') !== 'Sleep' && preg_match($like, (string)$r['Info']) === 1);
        if (count($there) >= $n) {
            return true;
        }
        usleep(25000);
    }
    return false;
};

// ---- one chair, and two who were promised theirs back
$db->exec('DELETE FROM `v4_spies`');
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` IN (2, 3, 4)');
$gang = $db->insert('gangs', ['gangNAME' => 'One Chair', 'gangPREF' => 'OC', 'gangDESC' => '', 'gangPRESIDENT' => 4, 'gangVICEPRES' => 4, 'gangCAPACITY' => 2, 'gangRESPECT' => 100]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 4', [$gang]);
foreach ([2, 3] as $u) {
    $db->insert('v4_spies', ['userid' => $u, 'live' => null, 'role' => 'spy', 'home' => $gang, 'target' => 999, 'home_name' => 'One Chair', 'state' => 'over', 'how' => 'left', 'asked' => time() - 9000, 'went' => time() - 8000, 'ended' => time() - 100]);
}
$other->query('START TRANSACTION');
$other->query("SELECT * FROM `gangs` WHERE `gangID` = {$gang} FOR UPDATE");
$two = [$start('home', 2), $start('home', 3)];
$both = $waiting('/FROM `gangs` WHERE `gangID` = .* FOR UPDATE/', 2);
$other->query('COMMIT');
$told = array_map($said, $two);
sort($told);
$in = (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$gang]);
check($both && $in === 2 && $told === ['in', 'no room'], 'two spies come home at once to one empty chair: one of them has it', [$both, $in, $told]);
check((int)$db->value('SELECT COUNT(*) FROM `v4_spies` WHERE `home` = ? AND `back` = 0', [$gang]) === 1, 'and the place of the other is still being kept');
$db->exec('UPDATE `gangs` SET `gangCAPACITY` = 3 WHERE `gangID` = ?', [$gang]);
$late = (int)$db->value('SELECT `userid` FROM `v4_spies` WHERE `home` = ? AND `back` = 0', [$gang]);
check(is_array(spy_go_home($late)) && (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$gang]) === 3, 'with a chair more they are home as well');
$db->exec('UPDATE `users` SET `gang` = 0, `daysingang` = 0 WHERE `userid` IN (2, 3, 4)');
$db->exec('DELETE FROM `v4_spies`');
$db->exec('DELETE FROM `gangs` WHERE `gangID` = ?', [$gang]);

// ---- a residents' gang goes over its books while a player puts something in the vault
$row = $db->row('SELECT * FROM `users` WHERE `userid` = 4');
foreach ([901, 902] as $id) {
    $db->insert('users', ['userid' => $id, 'username' => "Clerk {$id}", 'login_name' => "clerk{$id}", 'email' => "c{$id}@example.test", 'user_level' => 0, 'gang' => 0, 'jail' => 0, 'hospital' => 0] + $row);
}
$gang = $db->insert('gangs', ['gangNAME' => 'The Clerks', 'gangPREF' => 'CL', 'gangDESC' => '', 'gangPRESIDENT' => 901, 'gangVICEPRES' => 902, 'gangCAPACITY' => 20, 'gangRESPECT' => 100]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` IN (2, 901, 902)', [$gang]);
$db->exec('UPDATE `users` SET `money` = 1000000, `crystals` = 500, `jail` = 0, `hospital` = 0, `laston` = ? WHERE `userid` = 2', [time() - 3 * 86400]);       // not about lately, or the president plans a job for them and pays for it into the same vault
$db->insert('v4_resident_gangs', ['gang' => $gang, 'charter' => 'none', 'city' => 1, 'made' => time(), 'week' => '2020-W01', 'due' => 1, 'feud' => time() + 86400, 'rent_at' => time(), 'chair_at' => time(), 'members' => 3, 'near' => 5]);
$beside = null;
$came = false;
$db->then = ['AS `theirs`', function () use ($start, $gang, $waiting, &$beside, &$came): void {
    $beside = $start('give', $gang);
    for ($i = 0; $i < 400 && !$came; $i++) {                   // until it is in the vault, or in front of it
        $came = !proc_get_status($beside[0])['running'] || $waiting('/FROM `gangs` WHERE `gangID` IN .* FOR UPDATE/', 1, 1);
    }
}];
$marks = ['fell' => time()];
resident_gang_due($db->row('SELECT `x`.*, `g`.`gangPRESIDENT`, `g`.`gangRESPECT`, `g`.`gangPRESIDENT` AS `boss` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE `x`.`gang` = ?', [$gang]), $marks);
$told = $beside === null ? 'nobody came' : $said($beside);
$have = $db->row('SELECT `g`.`gangMONEY`, `g`.`gangCRYSTALS`, `x`.`kitty`, `x`.`week` FROM `gangs` AS `g` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` WHERE `g`.`gangID` = ?', [$gang]);
check($came && $told === 'given' && $have['week'] === turf_week() && (int)$have['gangMONEY'] === 1000000 && (int)$have['gangCRYSTALS'] === 500 && (int)$have['kitty'] === 0, 'what a player puts in the vault while the residents go over their books stays in it', [$came, $told, $have]);
$db->exec('UPDATE `users` SET `gang` = 0, `daysingang` = 0 WHERE `userid` = 2');
$db->exec('DELETE FROM `users` WHERE `userid` IN (901, 902)');
foreach (['gangs' => 'gangID', 'v4_resident_gangs' => 'gang', 'v4_gang_deeds' => 'gang', 'v4_gang_book' => 'gang'] as $t => $key) {
    $db->exec("DELETE FROM `{$t}` WHERE `{$key}` = ?", [$gang]);
}

// ---- what is put down for a contract has left the store
$db->exec('DELETE FROM `v4_firms`');
$db->exec('DELETE FROM `v4_firm_deals`');
$firm = [];
foreach ([2 => ['press', ['papers' => 500]], 3 => ['stand', []]] as $u => [$kind, $stock]) {
    $firm[$u] = $db->insert('v4_firms', ['owner' => $u, 'class' => 1, 'kind' => $kind, 'name' => "Firm {$u}", 'city' => 1, 'opened' => time() - 864000, 'till' => 100000000, 'day' => firm_today(), 'tended' => firm_today(), 'st' => json_encode(['stock' => $stock] + firm_state_new($kind))]);
}
$f = firm_get($firm[2]);
$f['st']['stock']['papers'] = $n = firm_store_room($f, true);
$seen = firm_seen_crew($f);
$q = intdiv($n, 100);
$deal = firm_deal_offer($f, $firm[3], $q, (int)ceil($q * firm_prices()['papers']));
firm_save($f);
$out = [is_array($deal), firm_stripped($f, $seen)];
$last = fn (): int => (int)$db->value('SELECT MAX(`id`) FROM `v4_firm_deals`');
$out[] = firm_deal_end($last(), 2);
$out[] = firm_stripped(firm_get($firm[2]), $seen);
check($out === [true, true, true, false], 'goods put down for a contract are gone from what somebody offered for, until they come back', $out);
$f = firm_get($firm[2]);
$f['st']['stock']['papers'] = intdiv($n * 70, 100);
check(!firm_stripped($f, $seen), 'and once they are back the nights may sell from the store as they always do', [$f['st']['stock'], $f['st']['hand'] ?? 0, $seen]);
$b = firm_get($firm[3]);
$b['st']['stock'] = [];
$want = min($q, firm_store_room($b));
$total = (int)ceil($want * firm_prices()['papers']);
$deal = firm_deal_offer($b, $firm[2], $want, $total);
firm_save($b);
$sold = is_array($deal) ? firm_deal_take($last(), 2, $total) : $deal;
$have = firm_get($firm[2]);
check(is_array($sold) && firm_stripped($have, $seen) && !firm_stripped($have, firm_seen_crew($have)), 'and so are those that went on somebody else\'s contract', [$sold, $have['st']['stock']]);
$db->exec('DELETE FROM `v4_firm_deals`');

// ---- a store that kept everything back when somebody offered for the place, and then does not
$f = firm_get($firm[2]);
$room = firm_store_room($f, true);
$dear = MCC_FIRM_GOODS['papers']['base'] * 3;
$f['st']['stock']['papers'] = intdiv($room * 88, 100);
firm_store_rule($f, $dear, $room);
$seen = firm_seen_crew($f);
$less = function (int $ask, int $floor) use ($f, $seen, $room): array {          // told that, and then the night takes some of it; and before it has
    $told = firm_store_rule($f, $ask, $floor);
    $before = firm_stripped($f, $seen);
    $f['st']['stock']['papers'] = intdiv($room * 70, 100);
    return [$told, $before, firm_stripped($f, $seen), firm_stripped($f, firm_seen_crew($f))];
};
$out = [$less(0, $room), $less($dear, intdiv($room * 60, 100)), $less($dear, $room)];
check($out === [[[], false, true, false], [[], false, true, false], [[], false, false, false]], 'an owner who lets the nights sell what was kept back has sold it, and one who leaves the rule alone has not', $out);

// ---- the envelopes, and one that comes in while they are being opened
$db->exec('DELETE FROM `v4_firms`');
$db->exec('DELETE FROM `v4_firm_bids`');
$db->exec('DELETE FROM `v4_firm_plots`');
$rig = [];
foreach ([2 => 5000000, 3 => 6000000, 4 => 9000000] as $u => $bid) {
    $id = $db->insert('v4_firms', ['owner' => $u, 'class' => 2, 'kind' => 'rig', 'name' => "Rig {$u}", 'city' => 1, 'opened' => time() - 864000, 'till' => 20000000 - $bid, 'day' => firm_today(), 'tended' => firm_today(), 'st' => json_encode(firm_state_new('rig'))]);
    $rig[$u] = [$id, $bid];
}
$plot = $db->insert('v4_firm_plots', ['name' => 'The Last Minute', 'state' => 'open', 'opens' => time() - 5]);
$post = fn (int $u): string => "INSERT INTO `v4_firm_bids` (`plot`, `firm`, `amount`, `at`) VALUES ({$plot}, {$rig[$u][0]}, {$rig[$u][1]}, " . (time() - 10) . ')';
$sum = fn (): int => (int)$db->value('SELECT SUM(`till`) FROM `v4_firms`') + (int)$db->value('SELECT IFNULL(SUM(`amount`), 0) FROM `v4_firm_bids`');
$db->exec($post(2));
$db->exec($post(3));
$other->query('START TRANSACTION');
$other->query("SELECT * FROM `v4_firms` WHERE `id` = {$rig[2][0]} FOR UPDATE");
$p = $start('open', $plot);
$there = $waiting('/FROM `v4_firms`.* FOR UPDATE/', 1);         // they have looked who bid, and wait for the first of them
$other->query($post(4));
$other->query('COMMIT');
$first = $said($p);
for ($i = 0; $i < 3 && $db->value('SELECT `state` FROM `v4_firm_plots` WHERE `id` = ?', [$plot]) === 'open'; $i++) {
    rig_open_bids($plot);                                      // the next look
}
$tills = array_map(fn (array $r): int => (int)$db->value('SELECT `till` FROM `v4_firms` WHERE `id` = ?', [$r[0]]), $rig);
check($there && $sum() === 60000000 - 9000000, 'three envelopes, one of them at the last moment: only what the winner bid has been paid', [$there, $first, $sum(), $tills]);
check($tills === [2 => 20000000, 3 => 20000000, 4 => 11000000] && (int)$db->value('SELECT `firm` FROM `v4_firm_plots` WHERE `id` = ?', [$plot]) === $rig[4][0], 'the highest of all three has the lease, and the others have their money back', $tills);
foreach (['v4_firms', 'v4_firm_bids', 'v4_firm_plots', 'v4_firm_books', 'v4_firm_log'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}

// ---- the Corner: what nobody can see is not to be had from the number a person is made of
$was = $_CONFIG['code'] ?? '';
$hidden = ['ceiling' => 1, 'habit' => 1, 'gift' => 1];
$made = function (string $code) use ($hidden): array {
    $GLOBALS['_CONFIG']['code'] = $code;
    $open = $shut = [];
    foreach (['gym', 'jail', 'street', 'find', 'house'] as $where) {
        for ($n = 1; $n <= 12; $n++) {
            $f = corner_make($n * 7919, 32, $where, 1700000000);
            $open[] = array_diff_key($f, $hidden);
            $shut[] = array_intersect_key($f, $hidden);
        }
    }
    return [$open, $shut];
};
$one = $made('one secret');
$two = $made('another');
$again = $made('one secret');
$_CONFIG['code'] = $was;
check($one === $again, 'the same number is the same person every time');
check($one[0] === $two[0], 'what the page shows of them is the number\'s');
$same = count(array_filter($one[1], fn (array $f, int $i): bool => $f === $two[1][$i], ARRAY_FILTER_USE_BOTH));
check($same < 10, 'what it does not show is the game\'s own secret', "{$same} of 60 are the same with another secret");

// ---- booked, called off, booked again
foreach (['v4_corner_bouts', 'v4_corner_bets', 'v4_corner_managers', 'v4_marks'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
$db->exec("DELETE FROM `v4_corner_fighters` WHERE `userid` > 0");
$db->exec("UPDATE `users` SET `level` = 20, `money` = 1000000, `jail` = 0, `hospital` = 0, `location` = 1, `lastip` = '127.0.0.1', `lastip_login` = '127.0.0.1' WHERE `userid` IN (2, 3)");
$own = function (int $u, array $as = []) use ($db): int {
    $now = time();
    $f = $as + ['userid' => $u, 'state' => 'own', 'habit' => '', 'gift' => '', 'standing' => 340, 'fresh' => 1000, 'over' => 0, 'morale' => 50, 'form' => 0, 'trust' => 60, 'focus' => 'rest', 'camp_at' => $now, 'signed' => $now, 'city' => 1] + corner_make(4242 + $u, 34, 'gym', $now, 3);
    return $db->insert('v4_corner_fighters', $f);
};
$f = $own(2, ['habit' => 'cards']);
$night = array_values(array_filter(corner_ahead(5), fn (array $c): bool => $c['slot'] === 0 && $c['opens'] > time() + 54 * 3600))[0];         // far enough off for anybody to rest up in full, whatever the time is now
$offer = function (int $f, int $u, ?array $on = null) use ($db, $night): string {
    $who = corner_camp($db->row('SELECT * FROM `v4_corner_fighters` WHERE `id` = ?', [$f]), corner_help($u, null));
    $o = array_filter(corner_offers($who, $on ?? $night, corner_manager($u), corner_feuds($u), []), fn (array $o): bool => $o['chance'] >= 420);
    usort($o, fn (array $a, array $b): int => ($a['pick'][0] === 'j' ? 0 : 1) <=> ($b['pick'][0] === 'j' ? 0 : 1));       // off the train, if there is one: those are the rows that were left behind
    return $o ? $o[0]['pick'] : '';
};
$town = fn (): int => (int)$db->value("SELECT COUNT(*) FROM `v4_corner_fighters` WHERE `state` = 'house'");
$before = $town();
$asked = $done = 0;
$why = null;
for ($i = 0; $i < 41; $i++) {
    $db->exec('UPDATE `v4_corner_fighters` SET `camp_at` = ? WHERE `id` = ?', [time(), $f]);
    $bout = 0;
    $why = corner_book(2, $f, $night['card'], 0, $offer($f, 2), $bout);
    if ($bout < 1) {
        break;
    }
    $done++;
    if ($i === 0) {
        $db->exec("UPDATE `v4_corner_bouts` SET `fix` = '' WHERE `id` = ?", [$bout]);
    }
    $asked += $db->value('SELECT `fix` FROM `v4_corner_bouts` WHERE `id` = ?', [$bout]) === 'offered' ? 1 : 0;
    corner_pull_out(2, $bout);
}
check($done === 41 && $asked === 0, 'a match called off and made again forty times brings nobody round with an offer', [$done, $asked, $why]);
$left = [(int)$db->value("SELECT COUNT(*) FROM `v4_corner_bouts` WHERE `a_user` = 2 AND `state` = 'off'"), $town() - $before];
check($left[0] === 1 && $left[1] <= 3, 'and leaves one line behind it, not forty, and nobody standing about', $left);
// nor does going from one date to the next
$later = $asked = 0;
for ($i = 0; $i < 20; $i++) {
    $db->exec("DELETE FROM `v4_corner_bouts` WHERE `a_user` = 2");
    $first = true;
    $had = [];
    foreach (corner_ahead(7) as $on) {
        if (isset($had[$on['card']]) || $on['opens'] <= time() + 7200) {
            continue;
        }
        $db->exec('UPDATE `v4_corner_fighters` SET `camp_at` = ?, `booked` = 0 WHERE `id` = ?', [time(), $f]);
        $bout = 0;
        corner_book(2, $f, $on['card'], $on['slot'], $offer($f, 2, $on), $bout);
        if ($bout < 1) {
            continue;
        }
        $had[$on['card']] = true;
        if ($first) {
            $db->exec("UPDATE `v4_corner_bouts` SET `fix` = '' WHERE `id` = ?", [$bout]);
        } else {
            $later++;
            $asked += $db->value('SELECT `fix` FROM `v4_corner_bouts` WHERE `id` = ?', [$bout]) === 'offered' ? 1 : 0;
        }
        $first = false;
        corner_pull_out(2, $bout);
    }
}
check($later >= 40 && $asked === 0, 'nor does calling one off on every date in turn', [$later, $asked]);
$got = 0;
for ($i = 0; $i < 400 && $got === 0; $i++) {                   // the first match on a card is as it always was: about one in three for somebody who plays cards
    $db->exec("DELETE FROM `v4_corner_bouts` WHERE `a_user` = 2");
    $db->exec('UPDATE `v4_corner_fighters` SET `camp_at` = ?, `booked` = 0 WHERE `id` = ?', [time(), $f]);
    $bout = 0;
    corner_book(2, $f, $night['card'], 0, $offer($f, 2), $bout);
    $got = $db->value('SELECT `fix` FROM `v4_corner_bouts` WHERE `id` = ?', [$bout]) === 'offered' ? 1 : 0;
    $db->exec("UPDATE `v4_corner_bouts` SET `fix` = '' WHERE `id` = ?", [$bout]);
    if ($got === 0) {
        corner_pull_out(2, $bout);
    }
}
check($got === 1, 'the first match on a card can still be asked about');
$db->exec("DELETE FROM `v4_corner_bouts` WHERE `a_user` = 2");
$db->exec("DELETE FROM `v4_corner_fighters` WHERE `userid` = 2");

// ---- the price of a ticket on your own
$f = $own(2, ['fresh' => 60]);
$bout = 0;
$who = $offer($f, 2);
if ($who === '') {
    $who = corner_offers($db->row('SELECT * FROM `v4_corner_fighters` WHERE `id` = ?', [$f]), $night, corner_manager(2), [], [])[0]['pick'];
}
$why = corner_book(2, $f, $night['card'], 0, $who, $bout);
$db->exec("UPDATE `v4_corner_bouts` SET `fix` = '' WHERE `id` = ?", [$bout]);
$b = $db->row('SELECT * FROM `v4_corner_bouts` WHERE `id` = ?', [$bout]);
$true = function (array $b): int {                             // what they are worth on the night, once they have rested
    $p = corner_pair($b);
    return corner_chance(['fresh' => 1000] + $p['a'], $p['b'], (int)$b['rounds'], 0, (int)$p['b']['city'] === (int)$b['city'] ? 1 : 0);
};
$pays = 0;
$tired = corner_bet(2, $bout, $f, 100, $pays);
check($why === null && $tired === null && $true($b) > (int)$b['chance'] + 40 && $pays <= corner_pays($true($b)), 'a match made while they are worn out does not pay more on them than they are worth on the night', [$why, $tired, (int)$b['chance'], $true($b), $pays]);
$db->exec('DELETE FROM `v4_corner_bets` WHERE `userid` = 2');
$db->exec('UPDATE `v4_corner_fighters` SET `fresh` = 1000 WHERE `id` = ?', [$f]);
$rested = corner_bet(2, $bout, $f, 100, $pays);
check($rested === null && $pays === corner_pays($true($b)), 'nor when they have rested', [$rested, $true($b), $pays]);
$db->exec('DELETE FROM `v4_corner_bets` WHERE `userid` = 2');
$db->exec('UPDATE `v4_corner_bouts` SET `chance` = ? WHERE `id` = ?', [$true($b), $bout]);
corner_bet(2, $bout, $f, 100, $pays);
check($pays === corner_pays($true($b)), 'and one made when they were fresh pays what it always did', $pays);
$db->exec('DELETE FROM `v4_corner_bets`');
$db->exec('DELETE FROM `v4_corner_bouts` WHERE `a_user` = 2');
$db->exec('UPDATE `v4_corner_fighters` SET `booked` = 0, `fresh` = 1000 WHERE `id` = ?', [$f]);

// ---- a match between two managers who are one
$g = $own(3);
$at = fn (string $a, string $b): int => $db->exec("UPDATE `users` SET `lastip` = IF(`userid` = 2, ?, ?), `lastip_login` = `lastip` WHERE `userid` IN (2, 3)", [$a, $b]);
$match = fn (): int => (int)$db->value("SELECT IFNULL(MAX(`id`), 0) FROM `v4_corner_bouts` WHERE `slot` = 9 AND `state` = 'asked'");
$at('203.0.113.7', '203.0.113.7');
$why = corner_ask(2, $f, $g);
check($why !== null && $match() === 0, 'two accounts from one address cannot match their fighters', $why);
$db->exec("DELETE FROM `v4_corner_bouts` WHERE `slot` = 9");
$at('203.0.113.7', '203.0.113.8');
$why = corner_ask(2, $f, $g);
$n = $match();
check($why === null && $n > 0, 'two strangers can', $why);
$at('203.0.113.7', '203.0.113.7');
$why = corner_answer(3, $n, true);
check($why !== null && $match() === $n, 'one that was asked before is not made either', $why);
$at('203.0.113.7', '203.0.113.8');
check(corner_answer(3, $n, true) === null && $db->value('SELECT `state` FROM `v4_corner_bouts` WHERE `id` = ?', [$n]) === 'booked', 'and strangers shake hands on it');
$at('127.0.0.1', '127.0.0.1');
$db->exec("DELETE FROM `v4_corner_bouts` WHERE `a_user` = 2");
$db->exec("DELETE FROM `v4_corner_fighters` WHERE `userid` > 0");
// ---- every chip that goes into a pot comes out of it
$wrong = [];
$n = 0;
$cards = [[0, 13], [1, 14], [2, 15], [3, 16]];
for ($i = 0; $i < 6 ** 4; $i++) {                              // four chairs, each with nothing, a little or a lot in, and still there or not
    $s = tables_blank(250, 500);
    for ($c = 0, $k = $i; $c < 4; $c++, $k = intdiv($k, 6)) {
        $s['seats'][$c] = ['in' => 1, 'fold' => intdiv($k % 6, 3), 'put' => [0, 500, 20000][$k % 3]] + tables_chair('r', MCC_REG_EXTRA + $c, "Chair {$c}", 1000);
    }
    if (!tables_live($s)) {
        continue;
    }
    $s = ['btn' => 0, 'board' => [30, 32, 34, 49, 51], 'street' => 3] + $s;
    $pot = tables_pot($s);
    tables_award($s, ['hole' => $cards], [5, 1000]);
    $n++;
    if (array_sum($s['end']['won']) + $s['rake'] !== $pot || array_sum(array_map(fn (?array $p): int => $p['chips'] ?? 0, $s['seats'])) !== 4000 + $pot - $s['rake']) {
        $wrong[] = array_map(fn (array $p): string => ($p['fold'] ? 'folded ' : 'in ') . $p['put'], array_slice($s['seats'], 0, 4));
    }
}
check($n === 1296 - 81 && !$wrong, 'whoever has put in what, and whoever is left, the whole pot is paid', [$n, count($wrong), $wrong[0] ?? null]);

$tables = function () use ($db): void {
    foreach (['tables', 'table_chairs', 'table_regulars', 'table_people', 'table_flow', 'table_hands', 'table_hand_of', 'table_markers', 'backroom_days', 'backroom_players', 'marks', 'heat'] as $t) {
        $db->exec("DELETE FROM `v4_{$t}`");
    }
    $db->exec("UPDATE `users` SET `money` = 1000000, `level` = 20, `jail` = 0, `hospital` = 0, `lastip` = '127.0.0.1', `lastip_login` = '127.0.0.1' WHERE `userid` IN (2, 3, 4, 905)");
};
$db->insert('users', ['userid' => 905, 'username' => 'Clerk 905', 'login_name' => 'clerk905', 'email' => 'c905@example.test', 'user_level' => 1, 'gang' => 0] + $db->row('SELECT * FROM `users` WHERE `userid` = 4'));       // one more for the last chair
$as = fn (int $u): array => $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$u]);
$due = function (int $id) use ($db): array {                   // the next thing at the table, now
    $db->exec('UPDATE `v4_tables` SET `due` = ? WHERE `id` = ? AND `due` > 0', [tables_ms() - 1, $id]);
    tables_tick($id);
    return tables_get($id)['s'];
};
/** A table with these in its six chairs (a player's number, or 0 for one of the house), dealt: chair 3 is first to speak. */
$deal = function (array $who) use ($db, $tables): int {
    $tables();
    $s = tables_blank(5, 10);
    foreach ($who as $n => $u) {
        $s['seats'][$n] = ['owes' => 0, 'since' => time() - 60 + $n, 'bought' => 1000] + ($u > 0 ? tables_seat_for($u, 1000) : tables_chair('r', MCC_REG_EXTRA + 1 + $n, "House player {$n}", 1000));
    }
    $s = ['btn' => 5, 'sbs' => 0, 'bbs' => 1] + $s;
    $x = [];
    tables_deal($s, $x, array_keys($who), range(0, 51));
    $t = ['room' => 'k', 's' => $s, 'x' => $x];
    tables_when($t, tables_ms());
    $id = tables_open('k', 'open', $t['s'], '', $t['due']);
    $db->exec('UPDATE `v4_tables` SET `secret` = ?, `people` = ? WHERE `id` = ?', [tables_pack($x), count(array_filter($who)), $id]);
    foreach (array_filter($who) as $u) {
        $db->insert('v4_table_chairs', ['userid' => $u, 'spot' => 'cash', 'table_id' => $id, 'day' => date('Y-m-d'), 'paid' => 1000, 'at' => time()]);
    }
    return $id;
};
$put = function (int $id, callable $do) use ($db): void {       // the table as it might have come to be
    $t = tables_get($id);
    $do($t['s'], $t['x']);
    $db->exec('UPDATE `v4_tables` SET `state` = ?, `secret` = ? WHERE `id` = ?', [tables_pack($t['s']), tables_pack($t['x']), $id]);
};

// ---- the last player gets up in the middle of a hand, and another sits down before the regulars have finished it
$id = $deal([0, 0, 0, 0, 2]);
$first = tables_leave(2, $id);
$was = tables_get($id)['s'];
$sat = tables_sit($as(3), 'k', 1000);
$now = tables_get($id)['s'];
$chair = tables_chair_of($now, 3);
check($first === null && ($sat['table'] ?? 0) === $id && $was['next'] === 'act' && [$now['next'], $now['hand'], $now['turn']] === [$was['next'], $was['hand'], $was['turn']]
    && array_filter($now['seats'], fn (?array $p): bool => ($p['k'] ?? '') === 'r') == array_filter($was['seats'], fn (?array $p): bool => ($p['k'] ?? '') === 'r'), 'the regulars go on with the hand they are in', [$first, $sat, $was['next'], $now['next']]);
for ($i = 0; $i < 90 && $now['end'] === null && $now['hand'] === $was['hand']; $i++) {
    $now = $due($id);
}
check($now['end'] !== null && $now['hand'] === $was['hand'] && array_sum($now['end']['won']) + $now['rake'] === tables_pot($now) && $now['seats'][$chair]['chips'] === 1000, 'and somebody is paid for it, and whoever has just sat down is no worse off', [$now['hand'], $now['end'], $now['rake'], tables_pot($now)]);
$now = $due($id);
check($now['hand'] === $was['hand'] + 1 && ($now['seats'][$chair]['in'] ?? 0) === 1, 'they are dealt into the next one', [$now['hand'], $now['seats'][$chair]]);

// ---- nobody is asked for money in a hand they have no cards in
$out = [];
foreach (['in' => 0, 'fold' => 1] as $k => $v) {
    $id = $deal([0, 0, 0, 2, 3]);
    $put($id, function (array &$s) use ($k, $v): void {
        $s['seats'][3][$k] = $v;
    });
    $tn = tables_get($id)['s']['tn'];
    $out[] = [tables_move(2, $id, $tn, 'raise', 500) !== null, tables_move(2, $id, $tn, 'call', 0) !== null, tables_get($id)['s']['seats'][3]['chips']];
    $out[] = $due($id)['turn'] === 3;                          // and the table does not wait for them for ever
}
check($out === [[true, true, 1000], false, [true, true, 1000], false], 'a chair without cards cannot put anything into a pot', $out);

// ---- what staff are shown of a hand is who was in it
$id = $deal([0, 0, 0, 2, 3, 4]);
$hole = tables_get($id)['x']['hole'][3];
$out = [tables_move(2, $id, tables_get($id)['s']['tn'], 'fold', 0), tables_leave(2, $id), (int)$db->value('SELECT COUNT(*) FROM `v4_table_chairs` WHERE `userid` = 2')];
$sat = tables_sit($as(905), 'k', 1000);
$put($id, function (array &$s): void {                         // everybody but one lets it go
    foreach ($s['seats'] as $n => $p) {
        $s['seats'][$n]['fold'] = $n === 4 ? 0 : 1;
    }
    $s = ['next' => 'show', 'turn' => -1] + $s;
});
$due($id);
$kept = tables_unpack((string)$db->value('SELECT `data` FROM `v4_table_hands` WHERE `table_id` = ?', [$id], '[]'));
$who = array_column($kept['who'] ?? [], 2, 1);
$name = (string)$as(2)['username'];
check($out === [null, null, 0] && isset($sat['table']) && ($who[2] ?? null) === $hole && !isset($who[905]) && in_array([0, $name, 'fold', 0], $kept['log'] ?? [], true), 'somebody who folds with nothing in and gets up is still in the record of the hand, and nobody else in their place', [$out, $sat, $who, $kept['log'] ?? null]);
check(array_column($db->all('SELECT `userid` FROM `v4_table_hand_of` ORDER BY `userid`'), 'userid') == [2, 3, 4], 'and it is found under all three names');

// ---- the only player goes broke: there is nobody left to deal to
$id = $deal([0, 0, 0, 2]);
$put($id, function (array &$s): void {
    foreach ([0, 1, 2, 3] as $n) {
        $s['seats'][$n] = ['put' => $n === 1 || $n === 3 ? 1000 : 0, 'fold' => $n === 1 || $n === 3 ? 0 : 1, 'chips' => $n === 1 || $n === 3 ? 0 : 1000] + $s['seats'][$n];
    }
    $s = ['next' => 'show', 'turn' => -1, 'street' => 3, 'run' => 1, 'board' => [13, 26, 39, 40, 41]] + $s;
});
$put($id, function (array &$s, array &$x): void {
    $x['hole'][1] = [0, 12];
    $x['hole'][3] = [5, 20];
});
$due($id);
$now = $due($id);
check($now['hand'] === 1 && !array_filter($now['seats']) && $db->value('SELECT COUNT(*) FROM `v4_table_chairs`') == 0, 'when the last player has lost it all the regulars go home, and do not play a hand to an empty chair', [$now['hand'], $now['next']]);
$tables();
$db->exec('DELETE FROM `users` WHERE `userid` = 905');

// ---- somebody who asked for a post, or was asked to take one, and then bought the place
$post = array_key_first(MCC_FIRMS['press']['posts']);
$staff = [];
foreach (['asks', 'invited'] as $side) {
    foreach (['firms', 'firm_asks', 'firm_staff', 'firm_offers', 'firm_owed', 'firm_deals'] as $t) {
        $db->exec("DELETE FROM `v4_{$t}`");
    }
    $db->exec('UPDATE `users` SET `money` = 20000000, `level` = 50 WHERE `userid` IN (2, 3)');
    $new = fn () => $db->insert('v4_firms', ['owner' => 2, 'class' => 1, 'kind' => 'press', 'name' => 'Small Ads', 'city' => 1, 'opened' => time() - 864000, 'till' => 100000, 'day' => firm_today() - 1, 'tended' => firm_today(), 'ask' => 5000, 'st' => json_encode(firm_state_new('press'))]);
    $firm = $new();
    $wage = 2000;
    $asked = fn (): int => (int)$db->value('SELECT `id` FROM `v4_firm_asks` WHERE `firm` = ? AND `userid` = 3', [$firm], 0);
    $side === 'asks' ? firm_ask(3, $firm, $post, $wage) : firm_invite(firm_get($firm), 2, (string)$as(3)['username'], $post, $wage);
    $a = $asked();
    firm_offer(3, $firm, 5000);
    $f = firm_get($firm);
    $sold = firm_offer_take($f, 2, (int)$db->value('SELECT `id` FROM `v4_firm_offers` WHERE `firm` = ?', [$firm], 0), 5000);
    firm_save($f);
    $left = $asked();
    // and one that is still about, from a sale before today
    $old = $left ?: $db->insert('v4_firm_asks', ['firm' => $firm, 'userid' => 3, 'post' => $post, 'wage' => $wage, 'side' => $side, 'at' => time()]);
    $why = $side === 'asks' ? firm_take_on(firm_get($firm), 3, $old, $wage) : firm_accept(3, $old, $wage);
    $staff[] = [$a > 0, is_array($sold), (int)firm_get($firm)['owner'], $left, is_string($why), (int)$db->value('SELECT COUNT(*) FROM `v4_firm_staff`')];
}
check($staff === [[true, true, 3, 0, true, 0], [true, true, 3, 0, true, 0]], 'nobody works for themselves in a company they have bought, whichever side had asked', $staff);
foreach (['firms', 'firm_asks', 'firm_staff', 'firm_offers', 'firm_books', 'firm_log'] as $t) {
    $db->exec("DELETE FROM `v4_{$t}`");
}

// ---- the big medals for fights wait for somebody to be somebody
$medals = function (int $level, int $won) use ($db): void {
    $db->exec('DELETE FROM `v3_progress` WHERE `userid` = 2');
    $db->exec('DELETE FROM `v3_achievements` WHERE `userid` = 2');
    $db->exec('UPDATE `users` SET `level` = ?, `money` = 0 WHERE `userid` = 2', [$level]);
    progress_add(2, 'fights_won', $won);
};
$has = fn (string $k): bool => $db->value('SELECT 1 FROM `v3_achievements` WHERE `userid` = 2 AND `ach` = ?', [$k]) !== null;
$cash = fn (): int => (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = 2');
$medals(5, 250);
check($has('fights_25') && !$has('fights_250') && $cash() === 10500, 'two hundred and fifty fights at level 5 are worth the small medals', $cash());
$db->exec('UPDATE `users` SET `level` = 10 WHERE `userid` = 2');
progress_max(2, 'level', 10);
progress_add(2, 'fights_won', 1);
$paid = (int)$db->value("SELECT COUNT(*) FROM `v3_achievements` WHERE `userid` = 2 AND `ach` = 'fights_250'");
check($paid === 1 && $cash() === 10500 + 100000 + 2500 + 10000, 'and the big one is theirs at level 10, once', $cash());
$medals(24, 2500);
$out = [$has('fights_250'), $has('fights_2500')];
progress_max(2, 'level', 25);
$out[] = $has('fights_2500');
check($out === [true, false, true], 'the greatest of them waits for level 25', $out);
check(str_contains(achievement_goal(MCC_ACHIEVEMENTS['fights_250']), 'and reach level 10') && str_contains(achievement_goal(MCC_ACHIEVEMENTS['fights_2500']), 'and reach level 25') && !str_contains(achievement_goal(MCC_ACHIEVEMENTS['fights_25']), 'level'), 'and the wall says so');
$db->exec('DELETE FROM `v3_progress` WHERE `userid` = 2');
$db->exec('DELETE FROM `v3_achievements` WHERE `userid` = 2');

// ---- the clock of the races with nothing on the card
$was = $db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_track_due'");
$at = time();
track_publish($at);
$db->exec("UPDATE `v4_track_meetings` SET `state` = 'off'");
$db->exec("UPDATE `v4_track_races` SET `state` = 'off'");
$db->exec("UPDATE `settings` SET `conf_value` = '1' WHERE `conf_name` = 'engine_track_due'");
try {
    $ran = track_tick($at);
} catch (Throwable $e) {
    $ran = $e->getMessage();
}
check($ran === true && (int)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_track_due'") === max($at + 1, (int)strtotime('tomorrow', $at)), 'with no meeting ahead the races look again tomorrow', $ran);
foreach (['v4_track_meetings', 'v4_track_races'] as $t) {
    $db->exec("DELETE FROM `{$t}`");
}
$db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_track_due'", [(string)$was]);

// a game at somebody's table that is over and cleared away just as a guest takes a chair at it
$tid = tables_open('call', 'wait', ['seats' => array_fill(0, 6, null), 'step' => 1], '', 4000000000000);
$game = (int)$db->insert('v4_table_calls', ['host' => 3, 'list' => 'open', 'fee' => 100, 'starts' => time() + 600, 'state' => 'door', 'table_id' => $tid, 'made' => time()]);
$db->then = ['FROM `v4_tables` WHERE `id` = ? FOR UPDATE', fn () => $db->exec('DELETE FROM `v4_table_calls` WHERE `id` = ?', [$game])];
try {
    $sat = tables_call_sit(['jail' => 0, 'hospital' => 0] + $db->row('SELECT * FROM `users` WHERE `userid` = 2'), $game);
} catch (Throwable $e) {
    $sat = $e->getMessage();
}
check(is_array($sat) && isset($sat['why']) && $db->then === [], 'a chair at a game that has just been cleared away is refused in words', $sat);
$db->exec('DELETE FROM `v4_tables` WHERE `id` = ?', [$tid]);
echo $bad === 0 ? "The engine holds.\n" : "{$bad} FAILED.\n";
exit($bad === 0 ? 0 : 1);
