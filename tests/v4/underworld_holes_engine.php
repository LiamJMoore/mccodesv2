<?php
/**
 * LMCodes: somebody tries to lose by the underworld, to gain by it, and to be in its way. tests/v4/underworld_holes.py runs this against a fresh game.
 *   (nothing)   players in every awkward place, every act there is, and every row of theirs before and after it, in every table that has a player or a gang in it
 *   town        a few gangs and a bureau for the pages to be read with, and their numbers as JSON
 *   secret      everything nobody may know about those gangs, all at once: the pages must be the same after it
 * Nothing here asks how a throw of the dice came out: only what has to be so however they fall.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
require __DIR__ . '/underworld_base.php';
$do = $argv[1] ?? '';
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$boss = fn (int $g): int => $one('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$g]);
$GLOBALS['mcc_bureau_luck'] = $quiet = ['ear' => false, 'offer' => false, 'takes' => false, 'lose' => false, 'present' => false, 'juror' => false, 'forget' => false, 'found' => true, 'hire' => false, 'retire' => false, 'old hand' => false];

if ($do === 'town') {
    $G = uw_test_city([[1, 16, 200000], [1, 15, 150000], [2, 14, 150000], [2, 13, 150000], [3, 12, 150000], [3, 12, 150000]]);
    $db->exec('DELETE FROM `v4_pacts`');
    uw_bureau_found(time());
    foreach ([0, 1] as $i) {
        uw_case_open($G[$i], time(), '');
        uw_case_add($G[$i], 'war', 12, 'They were seen fighting.', 900 + $i);
    }
    uw_plan_start($G[2], 'revenge', ['target' => $G[3]], time());
    uw_plan_start($G[4], 'name', [], time());
    uw_befriend($G[0], $G[2], '', time());
    uw_trust($G[1], $G[3], -60);
    $db->exec('UPDATE `v4_pacts` SET `hidden` = 0');
    exit(json_encode(['g' => $G, 'plan' => uw_plan($G[2]) !== null]));
}
if ($do === 'secret') {
    [$now, $G] = [time(), array_map('intval', array_column($db->all('SELECT `gang` FROM `v4_uw_gangs` ORDER BY `gang`'), 'gang'))];
    [$cop, $member] = [array_key_last(uw_cops()), fn (int $g, int $n): int => $one('SELECT `userid` FROM `users` WHERE `gang` = ? AND `userid` <> ? ORDER BY `userid` LIMIT 1 OFFSET ' . $n, [$g, $boss($g)])];
    $did = [
        'an ear for the law' => uw_ear_plant($G[0], 'law', uw_case($G[0])['cop'], $now, $member($G[0], 1)),
        'an ear for a gang' => uw_ear_plant($G[1], 'gang', $G[3], $now, $member($G[1], 2)),
        'a detective on a payroll' => $db->exec('UPDATE `v4_uw_cops` SET `bent` = ?, `purse` = 5000 WHERE `id` = ?', [$G[1], $cop]) === 1 ? null : 'no',
        'a warrant' => uw_bureau_with(uw_case($G[1])['id'], $now, function (array &$c) use ($now): string {
            [$c['stage'], $c['next']] = ['warrant', $now + 7200];
            uw_bureau_says($c, $now, uw_bureau_line('warrant', $c['id'], uw_bureau_names($c)), 0);
            return 'ok';
        }) === 'ok' ? null : 'no',
        'a word on the telephone' => uw_hand_tip($G[1], 1),
        'a friend who means to turn' => uw_turn_plan($G[0], $G[2], $now + 86400),
        'a push' => uw_hand_push($G[2], true, 1),
        'two set against each other' => (function () use ($G): ?string { uw_trust($G[1], $G[3], -20, 'a word in the ear'); return null; })(),
        'a grudge' => (function () use ($G, $now): ?string { uw_grudge($G[4], $G[5], $now); return null; })(),
        'arms' => uw_hand_arm($G[4], 'lent', 1),
        'a quiet treaty' => (function () use ($db, $G, $now): ?string {
            for ($n = 0; $n < 300; $n++) {                           // their own terms are drawn by lot: until it is one nobody is to know of, and the others never were
                try {
                    return $db->transaction(fn (): ?string => ($no = uw_befriend($G[1], $G[4], '', $now)) !== null || uw_tie($G[1], $G[4])['quiet'] ? $no : throw new DomainException('not this one'));
                } catch (DomainException) {
                }
            }
            return 'they never keep one quiet';
        })(),
    ];
    exit(json_encode($did));
}

/* ---- players in every awkward place ---- */

$db->run('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
$db->run('ALTER TABLE `gangs` AUTO_INCREMENT = 5001');               // so that no gang has the number of a player
$G = uw_test_city([[1, 14, 200000], [1, 14, 200000], [1, 14, 200000], [2, 14, 200000], [2, 14, 200000], [2, 14, 200000], [3, 14, 200000], [1, 30, 900000], [1, 28, 800000], [2, 26, 700000], [2, 24, 600000], [3, 22, 500000]]);
$db->exec('DELETE FROM `v4_pacts`');
$db->exec("UPDATE `users` SET `level` = 30, `money` = 100000, `location` = 1, `laston` = ? WHERE `userid` BETWEEN 1 AND 13", [time()]);
[$member, $vice, $asked, $behind, $signed, $spied, $cast] = array_slice($G, 0, 7);
[$five, $i, $j, $k, $l] = array_slice($G, 7);                           // these are free to be done things to, and there are players about all the same
$firm = [];
foreach (['garage', 'press', 'stand', 'laundry'] as $kind) {
    $firm[] = resident_quietly(fn (): int => resident_firm_open($kind));
}
$db->exec("UPDATE `v4_firms` SET `opened` = `opened` - 30 * 86400, `till` = 90000, `city` = 1 WHERE `npc` = 1");
$people = fn (int $g): array => array_values(array_diff(array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `gang` = ? AND `user_level` = 0 ORDER BY `userid`', [$g]), 'userid')), [$boss($g)]));
$P1 = $db->insert('gangs', ['gangNAME' => 'The Zinc Marmots', 'gangDESC' => '', 'gangPREF' => 'ZINC', 'gangPRESIDENT' => 2, 'gangVICEPRES' => 3, 'gangCAPACITY' => 9, 'gangRESPECT' => 700, 'gangAMENT' => '', 'gangMONEY' => 54321, 'gangCRYSTALS' => 9]);
$db->insert('v4_gang', ['gang' => $P1, 'week' => turf_week()]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` IN (2, 3)', [$P1]);
turf_add(1, $P1, 40, null, 2);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 4', [$member]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 5', [$vice]);
$db->exec('UPDATE `gangs` SET `gangVICEPRES` = 5 WHERE `gangID` = ?', [$vice]);
$db->insert('applications', ['appUSER' => 6, 'appGANG' => $asked, 'appTEXT' => 'x']);
$db->insert('v4_king_patrons', ['userid' => 7, 'climber' => $boss($behind)]);
$db->insert('v4_pacts', ['a' => $signed, 'b' => $P1, 'a_name' => 'x', 'b_name' => 'The Zinc Marmots', 'by_a' => 1, 'state' => 'on', 'terms' => '{"war":1}', 'length' => 28, 'held_b' => 777, 'offered' => time(), 'signed' => time(), 'ends' => time() + 28 * 86400]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 8', [$spied]);
$db->insert('v4_spies', ['userid' => 8, 'live' => 1, 'home' => $P1, 'handler' => 2, 'target' => $spied, 'home_name' => 'The Zinc Marmots', 'target_name' => 'x', 'state' => 'in', 'asked' => time(), 'went' => time(), 'joined' => time(), 'level' => 30, 'purse' => 500]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 9', [$cast]);
$db->run('REPLACE INTO `v4_cast` SET `key` = ?, `userid` = 9, `state` = ?', [(string)$db->value('SELECT `key` FROM `v4_cast` ORDER BY `key` LIMIT 1', [], 'x'), 'on']);
// and in the free ones: a lodger, a hand, somebody backed who has not the chair, a price on a head, a debt, things left in the armoury, a side in a robbery, a job at a company, a precinct night, a cell
[$hp, $ip, $jp] = [$people($five), $people($i), $people($j)];
[$lodger, $hand, $backed, $priced, $odd] = [$hp[0], $hp[1], $hp[2], $hp[3], $hp[4]];
$db->exec("DELETE FROM `v4_firm_staff` WHERE `userid` IN (10, 13, {$hand})");              // some have found work by themselves
$db->insert('v4_lodgings', ['deed' => 900001, 'owner' => 10, 'since' => time(), 'resident' => $lodger, 'rent' => 100, 'began' => time(), 'paid' => time(), 'ends' => time() + 90 * 86400]);
$shop = firm_begin(10, 'garage', 'Ten Garages', 1);
$db->insert('v4_firm_staff', ['userid' => $hand, 'firm' => $shop, 'post' => 'hand', 'wage' => 500, 'since' => time()]);
$db->insert('v4_king_patrons', ['userid' => 11, 'climber' => $backed]);
$db->exec('UPDATE `gangs` SET `gangVICEPRES` = ? WHERE `gangID` = ?', [$backed, $five]);
$db->insert('v3_bounties', ['target' => $priced, 'placer' => 12, 'amount' => 25000, 'placed' => time(), 'status' => 'open']);
$db->insert('v4_resident_jobs', ['userid' => 12, 'day' => date('Y-m-d'), 'resident' => $odd, 'kind' => 'fetch', 'pay' => 100, 'state' => 'open', 'taken' => time(), 'ends' => time() + 86400]);
$db->insert('v4_gang_debts', ['gang' => $five, 'userid' => 11, 'live' => 1, 'state' => 'owed', 'sum' => 9000, 'why' => 'x', 'asked' => time(), 'given' => time(), 'lender' => $boss($five), 'due' => time() + 9 * 86400]);
$db->insert('v4_gang_stock', ['gang' => $five, 'item' => 1, 'giver' => 11, 'qty' => 3]);
$job = $db->transaction(fn (): int => big_job_put('till', 1, ['gang' => $i] + big_gangs($i)[$i], $firm[0], 'The Till', $ip[0], time() + 36000));
$db->insert('v4_big_sides', ['userid' => 13, 'day' => date('Y-m-d'), 'job' => $job, 'side' => 'crew']);
$db->insert('v4_firm_staff', ['userid' => 13, 'firm' => $firm[1], 'post' => 'hand', 'wage' => 500, 'since' => time()]);
$db->insert('v4_big_covers', ['firm' => $firm[1], 'gang' => $i, 'city' => 1, 'rate' => 5, 'since' => time(), 'next' => time() + 9 * 86400]);
$block = $one('SELECT `id` FROM `v4_blocks` WHERE `city` = 1 ORDER BY `id` LIMIT 1');
$db->exec('UPDATE `v4_blocks` SET `userid` = 2, `since` = ? WHERE `id` = ?', [time() - 9 * 86400, $block]);
$db->exec("UPDATE `users` SET `jail` = 50, `jail_reason` = 'x' WHERE `userid` = 12");

/* ---- every row of theirs, in every table ---- */

$P = implode(', ', range(1, 13));
$frozen = implode(', ', [$member, $vice, $asked, $behind, $signed, $spied, $cast]);
$of = [];                                                            // table => conditions
$names = ['userid', 'owner', 'placer', 'target', 'collector', 'giver', 'lender', 'climber', 'buyer', 'seller', 'holder', 'handler', 'victim', 'visitor', 'mentor', 'friend', 'sender', 'boss', 'who', 'other', 'attacker', 'defender', 'a', 'b', 'evUSER', 'mail_to', 'mail_from', 'appUSER', 'inv_userid', 'to_user', 'from_user', 'cxFROM', 'cxTO', 'by_user'];
foreach ($db->all("SELECT `c`.`TABLE_NAME` AS `t`, `c`.`COLUMN_NAME` AS `c` FROM `information_schema`.`COLUMNS` AS `c` INNER JOIN `information_schema`.`TABLES` AS `t` ON `t`.`TABLE_SCHEMA` = `c`.`TABLE_SCHEMA` AND `t`.`TABLE_NAME` = `c`.`TABLE_NAME` AND `t`.`TABLE_TYPE` = 'BASE TABLE'
    WHERE `c`.`TABLE_SCHEMA` = DATABASE() AND `c`.`DATA_TYPE` IN ('int', 'bigint', 'mediumint') AND `c`.`TABLE_NAME` NOT LIKE 'v4\\_uw\\_%'") as $c) {
    if (in_array($c['c'], $names, true)) {
        $of[$c['t']][] = "`{$c['c']}` IN ({$P}, {$P1})";
    } elseif (in_array($c['c'], ['gang', 'gangID', 'home', 'appGANG', 'warDECLARER', 'warDECLARED', 'gevGANG', 'against'], true)) {
        $of[$c['t']][] = "`{$c['c']}` IN ({$P1}, {$frozen})";
    }
}
/** All of it, as it is now: table => its rows. A gang's own strength for war is read off its people, who have lives of their own, but nobody lives here while this runs. */
$rows = function () use ($db, $of, $P1, $frozen, $lodger, $hand, $backed, $priced, $odd): array {
    $out = [];
    foreach ($of as $t => $by) {
        $all = array_map(fn (array $r): string => (string)json_encode($r, JSON_PARTIAL_OUTPUT_ON_ERROR), $db->all("SELECT * FROM `{$t}` WHERE " . implode(' OR ', $by)));
        sort($all);
        $out[$t] = $all;
    }
    $out['whoever they count on'] = array_map(json_encode(...), $db->all("SELECT `userid`, `gang`, `jail`, `hospital`, `money`, `location` FROM `users` WHERE `userid` IN ({$lodger}, {$hand}, {$backed}, {$odd}) ORDER BY `userid`"));
    return $out;
};
/** What is not as it was: table => [gone, new]. */
$moved = function (array $was, array $is): array {
    $out = [];
    foreach ($is as $t => $all) {
        if ($all !== $was[$t]) {
            $out[$t] = [array_values(array_diff($was[$t], $all)), array_values(array_diff($all, $was[$t]))];
        }
    }
    return $out;
};
/** Do it, whoever did the same a moment ago. */
$again = function (callable $do) use ($db): ?string {
    $db->exec('DELETE FROM `v4_staff_once`');
    uw_gangs(true);
    unset($GLOBALS['mcc_resident_fighting'], $GLOBALS['mcc_pact_manners']);
    return $do();
};
check(count($of) > 250 && isset($of['users'], $of['events'], $of['mail'], $of['v4_pacts'], $of['v3_bounties'], $of['v4_gang_debts'], $of['v4_big_sides'], $of['v4_spies']), 'every table with a player or a gang in it is looked at', count($of));
uw_bureau_found(time());
war_news_out(1000);

echo "# nothing is done where a player is\n";
/** Every act of the owner's hand on this gang, $o being another. */
$acts = function (int $g, int $o) use ($people): array {
    $who = $people($g)[5];
    return [
        'tip' => fn () => uw_hand_tip($g, 1), 'raid' => fn () => uw_hand_raid($g, 1), 'warn' => fn () => uw_hand_warn($g, 1), 'bend' => fn () => uw_hand_cop((int)array_key_first(uw_cops()), 'bend', $g, 1), 'lend' => fn () => uw_hand_arm($g, 'lent', 1), 'harrow' => fn () => uw_hand_arm($g, 'harrow', 1),
        'arms from another' => fn () => uw_hand_arm($g, (string)$o, 1), 'arms for another' => fn () => uw_hand_arm($o, (string)$g, 1), 'aim' => fn () => uw_hand_aim($g, 'name', [], 1), 'revenge on it' => fn () => uw_hand_aim($o, 'revenge', ['target' => $g], 1), 'push' => fn () => uw_hand_push($g, true, 1),
        'grip' => fn () => uw_hand_grip($g, false, 1), 'heir' => fn () => uw_hand_heir($g, $who, 1), 'coup' => fn () => uw_hand_blow($g, 'coup', $who, 1), 'split' => fn () => uw_hand_blow($g, 'split', $who, 1), 'ear for the law' => fn () => uw_hand_ear($g, 'law', 1), 'ear for another' => fn () => uw_hand_ear($g, (string)$o, 1),
        'ear in another' => fn () => uw_hand_ear($o, (string)$g, 1), 'peace' => fn () => uw_hand_peace($g, $o, 7, 1), 'apart' => fn () => uw_hand_apart($g, $o, 1), 'betray' => fn () => uw_hand_betray($g, $o, 1),
        // and what the engine does by itself, asked for as it asks
        'a war' => fn () => uw_war($g, $o, 'over nothing'), 'a war on it' => fn () => uw_war($o, $g, 'over nothing'), 'a coup' => fn () => uw_coup($g, $who, 'x'), 'a walk out' => fn () => uw_split($g, $who, 'x'), 'the door' => fn () => uw_house_out($g, $who), 'a file' => fn () => uw_case_open($g, time(), 'x'), 'an ear' => fn () => uw_ear_plant($g, 'law', 0, time(), $who),
        'a round' => fn () => uw_house_rounds(uw_gang($g)), 'a hunt' => fn () => uw_house_hunt(uw_gang($g), uw_house_people(uw_gang($g))), 'an example' => fn () => uw_house_example(uw_gang($g), uw_house_people(uw_gang($g))), 'the tin' => fn () => uw_levy(1, $o, [$g], time()) === 0 ? 'nothing' : null, 'the tin for it' => fn () => uw_levy(1, $g, [$o], time()) === 0 ? 'nothing' : null,
        'a loan' => fn () => uw_loan($o, $g, time()), 'a peace' => fn () => uw_peace([$g, $o], 7, 'x', time()),
    ];
};
foreach (['a member' => $member, 'a vice-president' => $vice, 'somebody who has asked' => $asked, 'a patron' => $behind, 'a treaty' => $signed, 'a spy' => $spied, 'one of the Twelve' => $cast] as $what => $g) {
    $was = $rows();
    $did = [];
    foreach ($acts($g, $l) as $act => $do) {
        $again($do) === null && $did[] = $act;
    }
    check($did === [], "{$what}: every act is refused, whoever asks for it", $did);
    $diff = $moved($was, $rows());
    unset($diff['stafflog'], $diff['v4_staff_acts'], $diff['v4_power_log']);         // the last is what the city hears, and it is read below
    check($diff === [], "{$what}: and not a row of theirs, or of that gang, is another one", $diff);
}
check(uw_hand_table(0, 1) !== null || !array_intersect(array_keys(uw_table()['st']['in']), array_map('intval', explode(', ', $frozen))), 'nor are they asked to a table', uw_table());
uw_table() !== null && uw_table_end('off', '', time());

echo "# what is done next door does not reach them\n";
$harm = $refused = $done = [];
/** One act that has to go through, with everything of the players' before and after. $may: tables that are allowed to be another. */
$try = function (string $what, callable $do, array $may = []) use ($again, $rows, $moved, &$harm, &$refused, &$done): void {
    $was = $rows();
    $no = $again($do);
    $no === null ? $done[] = $what : $refused[$what] = $no;
    $diff = array_diff_key($moved($was, $rows()), array_flip([...$may, 'stafflog', 'v4_staff_acts', 'v4_power_log']));
    $diff !== [] && $harm[$what] = $diff;
};
$file = function (int $g, string $stage) use ($db): void {
    uw_case($g) ?? uw_case_open($g, time(), 'x');
    uw_bureau_with(uw_case($g)['id'], time(), function (array &$c) use ($stage): void {
        [$c['stage'], $c['next']] = [$stage, time()];
        $c['st']['shops'] = time();
        $c['st']['pieces'] = array_map(fn (string $kind, int $n): array => uw_bureau_piece($kind, 30, "Thing {$n}", "The {$n} place", 500 + $n, true, time()), ['job', 'war', 'cover', 'caught', 'betrayed', 'plan'], range(1, 6));
    });
};
$rest = function () use ($db): void {
    $db->exec("UPDATE `users` SET `jail` = 0, `jail_reason` = '', `hospital` = 0, `hp` = `maxhp`, `energy` = `maxenergy` WHERE `user_level` = 0");
};
for ($n = 0; $n < 4; $n++) {                                         // whoever is taken along is drawn by lot: four times, everybody there but those players count on in reach of it
    $try('raid ' . $n, function () use ($file, $five): ?string {
        $file($five, 'build');
        return uw_raid($five, time());
    });
    $db->exec("UPDATE `v4_uw_cases` SET `slot` = NULL, `ended` = ?, `stage` = 'closed' WHERE `slot` = ?", [time(), $five]);
}
$in = array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `jail` > 0 AND `user_level` = 0'), 'userid'));
check(count($in) > 3 && !array_intersect($in, [$lodger, $hand, $backed, $priced, $odd]), 'four raids: nobody who lodges with a player, works for one, has one behind them, a job open or a price on them is taken along', $in);
$rest();
foreach (['tip' => fn () => uw_hand_tip($five, 1), 'lend' => fn () => uw_hand_arm($five, 'lent', 1), 'grip' => fn () => uw_hand_grip($five, false, 1), 'apart' => fn () => uw_hand_apart($five, $i, 1), 'war' => fn () => uw_war($five, $i, 'over nothing'), 'peace' => fn () => uw_hand_peace($five, $i, 7, 1),
    'levy' => fn () => uw_levy(1, $five, [$i, $j, $k], time()) > 0 ? null : 'nothing', 'loan' => fn () => (function () use ($five, $l, $db): ?string { $db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 1000 WHERE `gang` = ?', [$l]); return uw_loan($five, $l, time()); })(), 'round' => fn () => uw_house_rounds(uw_gang($five)),
    'friends' => fn () => uw_befriend($j, $k, '', time()), 'ear' => fn () => uw_ear_plant($j, 'gang', $k, time(), $jp[3]), 'ear found' => fn () => (function () use ($jp, $one): ?string { uw_ear_lose($jp[3], 'found'); return $one('SELECT COUNT(*) FROM `v4_uw_ears` WHERE `userid` = ?', [$jp[3]]) === 0 ? null : 'no'; })(),
    'betrayal' => fn () => uw_turn_plan($j, $k, time()) ?? uw_turn_now($j, $k, time()), 'heir' => fn () => uw_hand_heir($five, $hp[8], 1), 'door' => fn () => uw_house_out($five, $hp[9]), 'coup' => fn () => uw_hand_blow($five, 'coup', $hp[8], 1), 'coup, and a robbery on' => fn () => uw_hand_blow($i, 'coup', $ip[0], 1),
    'table' => fn () => uw_war($k, $l, 'x') ?? uw_war($j, $i, 'x') ?? uw_table_call(0, 0, time())] as $what => $act) {
    $try($what, $act);
}
check(count($done) >= 18, 'a raid, a war, a peace, a loan, an ear, a coup and the rest all go through in a gang that players only have something to do with', $refused);
$no = [];
foreach (['the lodger' => $lodger, 'the hand' => $hand, 'the one with a player behind them' => $backed, 'the one with a job open' => $odd] as $what => $who) {
    foreach (['coup' => fn () => uw_coup($five, $who, 'x'), 'split' => fn () => uw_split($five, $who, 'x'), 'door' => fn () => uw_house_out($five, $who), 'ear' => fn () => uw_ear_plant($five, 'law', 0, time(), $who), 'heir' => fn () => uw_hand_heir($five, $who, 1)] as $act => $f) {
        $try("{$act}: {$what}", fn (): ?string => $f() ?? $no[] = "{$act}: {$what}");
    }
}
check($no === [], 'and nothing is ever done to somebody a player counts on', $no);
/** The last day of a trial, with enough in the file for any jury. */
$guilty = function (int $g) use ($db, $file, $boss): ?string {
    $file($g, 'trial');
    uw_bureau_with(uw_case($g)['id'], time(), function (array &$c) use ($boss, $g, $db): void {
        $c['st'] = ['charges' => ['x', 'y', 'z'], 'boss' => $boss($g), 'boss_name' => 'X', 'day' => 2, 'days' => 2, 'jury' => array_map(fn (array $r): array => ['id' => (int)$r['userid'], 'name' => 'x', 'paid' => 0], $db->all('SELECT `userid` FROM `users` WHERE `gang` = 0 AND `user_level` = 0 LIMIT 7'))] + $c['st'];
    });
    uw_bureau_turn(uw_case($g), time());
    return uw_case($g) === null ? null : 'it goes on';
};
$db->exec('UPDATE `users` SET `jail` = 300 WHERE `userid` IN (' . implode(', ', array_slice($jp, 4, 4)) . ')');
$try('the cells, with a player in one', function (): ?string {
    [$st, $all] = [[], ''];
    for ($n = 0; $n < 6; $n++) {
        $all .= uw_wings_turn($st, time() + $n * 4 * 3600);
    }
    return $all === '' ? 'nothing' : null;
});
$rest();
[$old, $was] = [$boss($five), $boss($i)];
$try('a verdict', fn (): ?string => $guilty($five));
check($boss($five) !== $old && in_array('a verdict', $done, true), 'a president is convicted, and somebody else has the chair', $refused['a verdict'] ?? '');
// and one where whoever is next has a player behind them: they may rise by it, and nothing else of the player's is another
$db->insert('v4_king_patrons', ['userid' => 13, 'climber' => $ip[2]]);
$db->exec('UPDATE `gangs` SET `gangVICEPRES` = ? WHERE `gangID` = ?', [$ip[2], $i]);
$try('a verdict, with a player behind whoever is next', fn (): ?string => $guilty($i));
check($boss($i) !== $was, 'and where a player stands behind the vice-president, the same', $refused);
check($harm === [], 'not one row of a player, their gang, their people or any gang they are near changed in all of that, and nobody was sent a line', $harm);
check($one("SELECT COUNT(*) FROM `v4_big_jobs` WHERE `id` = ? AND `state` = 'plan'", [$job]) === 1, 'the robbery somebody keeps watch for is still on');

$aloud = strip_tags(implode("\n", array_column($db->all("SELECT `line` FROM `v4_power_log` WHERE `kind` = 'under'"), 'line')));
$them = [...array_map('strval', array_column($db->all("SELECT `username` FROM `users` WHERE `userid` IN ({$P})"), 'username')), 'The Zinc Marmots', 'staff', 'Harrow\'s vault'];
check($aloud !== '' && !array_filter($them, fn (string $w): bool => preg_match('/\b' . preg_quote($w, '/') . '\b/i', $aloud) === 1), 'what the city heard of it names no player, no gang of theirs and nobody of the house', $aloud);

echo "# nothing in it for anybody\n";
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 5000000 WHERE `gang` = ?', [$l]);
$db->exec('DELETE FROM `gangwars`');
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 13', [$l]);
check(uw_free([$l]) !== null, 'somebody goes in where there is money coming');
$had = $db->row('SELECT `u`.`money`, `u`.`crystals`, `g`.`gangMONEY` FROM `users` AS `u` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` WHERE `u`.`userid` = 13');
$again(fn (): ?string => uw_levy(3, $l, [$i, $j], time()) > 0 ? null : 'no');
$again(fn (): ?string => uw_loan($i, $l, time()));
check($one('SELECT `kitty` FROM `v4_resident_gangs` WHERE `gang` = ?', [$l]) === 5000000, 'and then none comes');
resident_gang_fold($l, true);
$is = $db->row('SELECT `u`.`money`, `u`.`crystals`, `g`.`gangMONEY`, `g`.`gangPRESIDENT` FROM `users` AS `u` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` WHERE `u`.`userid` = 13');
check((int)$is['gangPRESIDENT'] === 13 && $is['money'] === $had['money'] && $is['crystals'] === $had['crystals'] && (int)$is['gangMONEY'] <= (int)$had['gangMONEY'], 'whoever is left the gang is not left the kitty', [$had, $is]);

echo "# and two days of it by itself\n";
unset($GLOBALS['mcc_bureau_luck']);
$rest();
$harm = $refused = $done = [];
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` = 13');
$db->exec('DELETE FROM `v4_gang_left`');
$turns = 0;
$try('two days', function () use (&$turns): ?string {
    for ($at = time(), $end = $at + 2 * 86400; $at < $end; $at += 600) {
        foreach (['under', 'bureau'] as $step) {
            $turns += uw_turn($step, $at) === '' ? 0 : 1;
        }
    }
    return null;
});
check($turns > 100 && $harm === [], 'a hundred turns and more, and everything of the players is as it was', [$turns, $harm]);

echo "# what gives it away\n";
$rest();
$db->exec("UPDATE `v4_uw_cases` SET `slot` = NULL, `ended` = 1, `stage` = 'closed'");
$db->exec('DELETE FROM `v4_uw_ears`');
[$x, $y] = uw_test_city([[4, 14, 300000], [4, 14, 300000]]);
$purse = fn (array $who): array => array_column($db->all('SELECT `userid`, `money` FROM `users` WHERE `userid` IN (' . implode(', ', $who) . ')'), 'money', 'userid');
$charges = function (string $kind) use ($db, $x): string {               // every word it can be read out in
    return implode(' / ', array_unique(array_map(fn (int $n): string => uw_bureau_charge(uw_bureau_piece($kind, 5, 'x', '', $n, true, time())), range(1, 40))));
};
$plain = array_merge(...array_values(array_filter(require 'engine/underworld/bureau.php', fn (string $k): bool => str_starts_with($k, 'charge_') && !in_array($k, ['charge_ear', 'charge_other'], true), ARRAY_FILTER_USE_KEY)));
check(!array_diff(explode(' / ', $charges('ear')), $plain), 'what somebody inside has told is read out in court in words that are used for other things too', $charges('ear'));
check(!array_diff(explode(' / ', $charges('tip')), $plain), 'and so is what came by telephone', $charges('tip'));
$who = $people($x)[2];
$was = $purse([$who]);
$no = uw_ear_plant($x, 'gang', $y, time(), $who);
check($no === null && $purse([$who]) === $was, 'whoever talks to another gang has no more on them after it: everybody can read that on their page', [$no, $was, $purse([$who])]);
$file($x, 'charge');
$GLOBALS['mcc_bureau_luck'] = ['present' => true, 'juror' => true] + $quiet;
uw_bureau_with(uw_case($x)['id'], time(), function (array &$c) use ($boss, $x): void {
    $c['st'] = ['charges' => ['x', 'y', 'z'], 'boss' => $boss($x), 'boss_name' => 'X'] + $c['st'];
});
uw_bureau_turn(uw_case($x), time());
$jury = array_column(uw_case($x)['st']['jury'], 'id');
$was = $purse($jury);
uw_bureau_turn(uw_case($x), time() + 60);
check(array_sum(array_column(uw_case($x)['st']['jury'], 'paid')) > 0 && $purse($jury) === $was, 'nor has one of the jury, who are named', [$was, $purse($jury)]);
for ($n = $gone = 0; $n < 60; $n++) {                                    // one treaty in three is a quiet one
    $db->exec('DELETE FROM `v4_pacts` WHERE `a` IN (?, ?)', [$x, $y]);
    uw_tie_set($x, $y, ['kind' => 'friend', 'trust' => 60, 'pact' => 0, 'since' => time() - 2 * 86400]);
    uw_paper($x, $y, time());
    $gone += array_filter(uw_ties_shown(), fn (array $t): bool => $t['a'] === min($x, $y) && $t['b'] === max($x, $y)) ? 0 : 1;
}
check($gone === 0, 'two who have been friends for all to read do not vanish from the page the day they sign', $gone);
$db->exec('UPDATE `v4_resident_gangs` SET `foe` = 0, `foe_why` = "", `feud` = ? WHERE `gang` = ?', [$long = time() + 8 * 86400, $member]);
foreach ([[$x, $y], [$x, $member]] as [$by, $on]) {
    uw_tie_set($by, $on, ['kind' => 'truce', 'trust' => 0, 'since' => time() - 86400, 'until' => time() + 9 * 86400]);
}
uw_truce_broken($x, $y, time());
check($one('SELECT `feud` FROM `v4_resident_gangs` WHERE `gang` = ?', [$member]) === $long, 'a gang with a player in it is not sent to war a week sooner over somebody else\'s truce', $one('SELECT `feud` FROM `v4_resident_gangs` WHERE `gang` = ?', [$member]) - time());

echo "\n" . ($failed ? "{$failed} failed" : 'all good') . "\n";
exit($failed ? 1 : 0);
