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
$db->exec('UPDATE `users` SET `money` = 1000000, `crystals` = 500, `jail` = 0, `hospital` = 0 WHERE `userid` = 2');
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
$night = array_values(array_filter(corner_ahead(5), fn (array $c): bool => $c['slot'] === 0 && $c['opens'] > time() + 40 * 3600))[0];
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
echo $bad === 0 ? "The engine holds.\n" : "{$bad} FAILED.\n";
exit($bad === 0 ? 0 : 1);
