<?php
declare(strict_types=1);

/**
 * LMCodes: nights. One gang calls another out over a precinct, a day or more ahead; both choose ground, sign on, prepare and leave
 * orders; then the night is played in rounds, an hour or an evening of them, whether or not anybody is awake. The rules of the
 * fighting, and why numbers do not win it by themselves, are in SiegeRules.php. The drawing and the page's pieces are in SiegeView.php.
 *
 * WHO CAN BE CALLED. A mob, whose precinct it is until a gang wins it, and which comes back for it a week later; a gang of
 * residents; another gang of players, within limits: it must have MCC_SIEGE_ABLE people who play, the caller no more than
 * MCC_SIEGE_TIMES as many as that nor far above them in level, there must be no treaty against it, one night at a time, and then
 * MCC_SIEGE_REST days in which nobody may call them again, whether or not anybody came to it. A precinct a gang has won can only be
 * called from that gang, so nobody loses one in a night they were not asked to. People under MCC_SIEGE_GROWN, or here less than MCC_SIEGE_DAYS days, are not
 * counted, so a gang of newcomers cannot be called at all.
 *
 * WHAT CAN BE LOST. The stake a side agreed to put up, and nobody has to meet one. MCC_SIEGE_RESPECT respect, if the two are at war.
 * For somebody who signed on, the energy, and MCC_SIEGE_WARD minutes in hospital if they are carried off. For somebody who did not
 * sign on: nothing. A night nobody turns up to is lost, and that is all it is.
 *
 * MONEY. A stake is one vault's until it is the other's, and a tenth goes on glass and doctors, so two friends who pass one to and
 * fro lose by it; two gangs led from one address cannot stake at all. Only the city's own side pays, by siege_purse(): once in
 * MCC_SIEGE_EVERY_DAYS days for each person, for the energy, and after what the preparations cost. By tools/dev/siege_sim.php that is about
 * 2.4 percent of an ordinary day at every level: $330 a day at level 5, $2,100 at 20, $6,800 at 50.
 *
 * For other parts of the game: siege_scores($gang) and siege_marks($precinct) read; siege_fold($gang) is called when a gang closes.
 */
const MCC_SIEGE_FIELD = 15;                // people on each side
const MCC_SIEGE_GROWN = 5;                 // from here a member counts towards the size of their gang, and can be hurt in full
const MCC_SIEGE_DAYS = 3;
const MCC_SIEGE_ABLE = 2;
const MCC_SIEGE_TIMES = 3;                 // a gang can call one a third its size, and no smaller
const MCC_SIEGE_REACH = [2, 10];           // the best of theirs may be so many times the best of the others, and so many levels more
const MCC_SIEGE_AWAY = 7 * 86400;          // not seen for this long: not counted
const MCC_SIEGE_AHEAD = [1, 4];            // days ahead a night can be called
const MCC_SIEGE_PACES = ['hour' => [600, 'An hour', 'a round every ten minutes'], 'evening' => [1800, 'An evening', 'a round every half hour']];
const MCC_SIEGE_REST = 3;                  // days before a gang that has been called can be called again by anybody...
const MCC_SIEGE_AGAIN = 7;                 // ...and by the same gang
const MCC_SIEGE_STAKE_MAX = 2000000;       // and never more than a quarter of the vault
const MCC_SIEGE_CUT = 10;                  // percent of a stake that goes on glass and doctors
const MCC_SIEGE_ENERGY = [20, 10];         // percent of a full bar to sign on, and to go and look
const MCC_SIEGE_LOOKS = 2;                 // times one person can go and look
const MCC_SIEGE_COURAGE = 15;              // percent of a full bar of brave, for the one brave thing
const MCC_SIEGE_WARD = [20, 8, 5];         // minutes in hospital for somebody carried off; for one a friend dragged out; for somebody new
const MCC_SIEGE_READY = ['a' => 2, 'b' => 3];      // preparations: one more for the side whose streets they are
const MCC_SIEGE_ALLIES = 3;                // people an ally who signed to come when called may send
const MCC_SIEGE_TURF = [15, 8];            // influence in the city for winning, against a gang and against the city's own
const MCC_SIEGE_WAR = 10;                  // points in the war, if there is one between the two
const MCC_SIEGE_RESPECT = 5;
const MCC_SIEGE_BACK = [5, 8];             // days before a mob comes back for what it lost
const MCC_SIEGE_MARK_DAYS = 30;            // how long a mark makes a difference. It is on the plan for good

/* ---- reading ---- */

function siege_row(int $id, bool $lock = false): ?array
{
    global $db;
    return $db->row('SELECT * FROM `v4_sieges` WHERE `id` = ?' . ($lock ? ' FOR UPDATE' : ''), [$id]);
}

/** The night a gang is in, or an ally of theirs is, called or going on. One query. */
function siege_of(int $gang): ?array
{
    global $db;
    return $gang > 0 ? $db->row("SELECT * FROM `v4_sieges` WHERE `state` IN ('called', 'on') AND (`a` = ? OR `b` = ?) ORDER BY `id` DESC LIMIT 1", [$gang, $gang]) : null;
}

/** 'a' or 'b' if this gang is one of the two, or ''. */
function siege_side(array $row, int $gang): string
{
    return $gang > 0 ? ((int)$row['a'] === $gang ? 'a' : ((int)$row['b'] === $gang ? 'b' : '')) : '';
}

/** A side's plan: ['ground' => [three places], 'prep' => [[kind, place], ...]]. */
function siege_plan_of(array $row, string $side): array
{
    $p = json_decode((string)$row["{$side}_plan"], true);
    return ['ground' => array_values((array)($p['ground'] ?? [])), 'prep' => array_values((array)($p['prep'] ?? []))];
}

/** The people who have signed on, best first: userid => row. */
function siege_men(int $id): array
{
    global $db;
    return array_column($db->all('SELECT * FROM `v4_siege_men` WHERE `siege` = ? ORDER BY `side`, `level` DESC, `userid`', [$id]), null, 'userid');
}

/** Whether this person may give the orders for a gang: whoever may decide on war, and the vice-president. */
function siege_leads(?array $gang, int $userid): bool
{
    return $gang !== null && (gang_role($gang, $userid) !== 'member' || gang_can(gang_powers($gang, $userid), 'war'));
}

/** The people of a gang who play, as limits count them: ['n', 'top' => the best level]. Residents all count. */
function siege_able(int $gang): array
{
    global $db;
    $now = time();
    $r = $db->row('SELECT COUNT(*) AS `n`, COALESCE(MAX(`level`), 0) AS `top` FROM `users` WHERE `gang` = ? AND (`user_level` = 0 OR (`level` >= ? AND `signedup` < ? AND `laston` > ?))', [$gang, MCC_SIEGE_GROWN, $now - MCC_SIEGE_DAYS * 86400, $now - MCC_SIEGE_AWAY]);
    return ['n' => (int)$r['n'], 'top' => (int)$r['top']];
}

/** Who has a precinct: ['gang' => id or 0, 'name' => plain, 'mob' => the mob it belongs to, 'since', 'back']. */
function siege_holder(int $precinct, array|null|false $row = false): array
{
    global $db;
    $row = $row === false ? $db->row('SELECT * FROM `v4_precincts` WHERE `id` = ?', [$precinct]) : $row;
    $mob = racket_city(intdiv($precinct, 10))['mobs'][$precinct % 10];
    $gang = (int)($row['gang'] ?? 0);
    return ['gang' => $gang, 'name' => $gang > 0 ? gang_plain($row['name']) : $mob['name'], 'mob' => $mob, 'since' => (int)($row['since'] ?? 0), 'back' => (int)($row['back_at'] ?? 0)];
}

/** What nights have left on a precinct, latest first. */
function siege_marks(int $precinct, int $limit = 12): array
{
    global $db;
    return $db->all('SELECT * FROM `v4_siege_marks` WHERE `precinct` = ? ORDER BY `id` DESC LIMIT ' . max(1, min(40, $limit)), [$precinct]);
}

/** How a gang has done: ['won', 'lost']. */
function siege_scores(int $gang): array
{
    global $db;
    $r = $db->row("SELECT COALESCE(SUM((`a` = ? AND `winner` = 'a') OR (`b` = ? AND `winner` = 'b')), 0) AS `won`, COUNT(*) AS `n` FROM `v4_sieges` WHERE `state` = 'over' AND `winner` <> '' AND (`a` = ? OR `b` = ?)", [$gang, $gang, $gang, $gang]);
    return ['won' => (int)$r['won'], 'lost' => (int)$r['n'] - (int)$r['won']];
}

/** Which gang each place of a precinct is on the street of: place => gang, 0 for the mob. */
function siege_streets(array $ground): array
{
    global $db;
    $blocks = array_values(array_filter(racket_city($ground['city'])['blocks'], fn (array $b): bool => $b['mob'] === $ground['mob']));
    $who = array_column($db->all('SELECT `b`.`id`, `u`.`gang` FROM `v4_blocks` AS `b` LEFT JOIN `users` AS `u` ON `u`.`userid` = `b`.`userid` WHERE `b`.`city` = ?', [$ground['city']]), 'gang', 'id');
    $out = [];
    foreach ($ground['places'] as $k => $p) {
        $b = $blocks[$p['block'] % count($blocks)];
        $out[$k] = ['block' => $b['id'], 'name' => $b['name'], 'gang' => (int)($who[$b['id']] ?? 0)];
    }
    return $out;
}

/** Who brings what they carry: userid => 0, 1 or 2, for a weapon and for armour, their own or on loan from the armoury. */
function siege_kits(array $ids): array
{
    global $db;
    $out = [];
    foreach ($ids ? $db->all('SELECT `u`.`userid`, `u`.`equip_primary` > 0 OR `u`.`equip_secondary` > 0 AS `w`, `u`.`equip_armor` > 0 AS `a`, MAX(COALESCE(`i`.`weapon`, 0)) > 0 AS `lw`, MAX(COALESCE(`i`.`armor`, 0)) > 0 AS `la` FROM `users` AS `u`
        LEFT JOIN `v4_gang_loans` AS `l` ON `l`.`userid` = `u`.`userid` AND `l`.`gang` = `u`.`gang` AND `l`.`back` = 0 AND `l`.`until` > ? LEFT JOIN `items` AS `i` ON `i`.`itmid` = `l`.`item`
        WHERE `u`.`userid` IN (' . implode(', ', array_map('intval', $ids)) . ') GROUP BY `u`.`userid`, `u`.`equip_primary`, `u`.`equip_secondary`, `u`.`equip_armor`', [time()]) : [] as $r) {
        $out[(int)$r['userid']] = ((int)$r['w'] || (int)$r['lw'] ? 1 : 0) + ((int)$r['a'] || (int)$r['la'] ? 1 : 0);
    }
    return $out;
}

/** The side nobody sits at a desk for: [id => man]. Always the same people for the same night and the same number against them. */
function siege_bots(array $row, int $n, float $level): array
{
    global $db;
    $side = (string)$row['bot'];
    $want = siege_mob_size(max(1, $n));
    $r = art_random((int)$row['seed'] % 1000003 + 7);
    $r(0, 1);
    $out = [];
    if ((int)$row[$side] > 0) {
        foreach ($db->all('SELECT `userid`, `username`, `level` FROM `users` WHERE `gang` = ? AND `user_level` = 0 ORDER BY `level` DESC, `userid` LIMIT ' . $want, [(int)$row[$side]]) as $u) {
            $out[(int)$u['userid']] = siege_man($side, resident_plain((string)$u['username']), (int)$u['level'], 1);
        }
    }
    $w = racket_words();
    for ($i = 1; count($out) < $want; $i++) {
        $out[-$i] = siege_man($side, $w['first'][$r(0, count($w['first']) - 1)] . ' ' . $w['last'][$r(0, count($w['last']) - 1)], max(1, (int)round($level) + $r(-2, 2)), $r(0, 2));
    }
    return $out;
}

/** The night as it would begin if it began now: everybody signed on, both plans, the streets and the marks. $rand chooses for whoever did not. */
function siege_assemble(array $row, array $men, ?callable $rand = null): array
{
    $ground = siege_ground((int)$row['precinct']);
    $all = [];
    foreach ($men as $id => $m) {
        if ($m['state'] === '') {
            $all[$id] = siege_man($m['side'], (string)$m['name'], (int)$m['level'], (int)$m['kit'], (string)$m['post'], (string)$m['stance'], (string)$m['fall'], (string)$m['quiet']);
        }
    }
    $n = count($all);
    $bot = (string)$row['bot'];
    if ($bot !== '') {
        $all += siege_bots($row, $n, $n ? array_sum(array_column($all, 'level')) / $n : 5.0);
    }
    $s = siege_new($all);
    foreach (['a', 'b'] as $side) {
        $s[$side] = siege_plan_of($row, $side);
    }
    if ($bot !== '') {
        $dice = art_random((int)$row['seed'] % 999983 + 11);
        $dice(0, 1);
        $s = siege_plan($s, $ground, $bot, (string)$row['temper'], $dice);
    }
    foreach ($rand === null ? [] : ['a', 'b'] as $side) {
        $s = $side === $bot ? $s : siege_plan($s, $ground, $side, 'mixed', $rand, false);
    }
    foreach (siege_streets($ground) as $p => $x) {
        $s['blocks'][$p] = $x['gang'] === (int)$row['a'] ? ($x['gang'] > 0 || $bot === 'a' ? 'a' : '') : ($x['gang'] === (int)$row['b'] ? 'b' : '');
    }
    foreach (siege_marks((int)$row['precinct'], 40) as $m) {
        if ((int)$m['until'] > time()) {
            $s['marks'][$m['place']][$m['kind']] ??= $m['kind'] === 'plaque' ? siege_side($row, (int)$m['gang']) : 1;
        }
    }
    return $s;
}

/* ---- calling one ---- */

/** Why these two cannot have a night now, or null. $us and $them are rows of `gangs`; $them null is a mob. Both are locked, or it is only for show. A night nobody came to counts like any other; one that a gang's closing put an end to does not. */
function siege_bar(array $us, ?array $them, int $precinct): ?string
{
    global $db;
    $now = time();
    $a = (int)$us['gangID'];
    $b = (int)($them['gangID'] ?? 0);
    $r = $db->row("SELECT COALESCE(MAX(`state` IN ('called', 'on') AND (`a` = ? OR `b` = ?)), 0) AS `ours`, COALESCE(MAX(`state` IN ('called', 'on') AND ? > 0 AND (`a` = ? OR `b` = ?)), 0) AS `theirs`, COALESCE(MAX(`state` IN ('called', 'on') AND `precinct` = ?), 0) AS `here`,
        COALESCE(MAX(IF(`a` = ? AND `how` <> 'folded', `called`, 0)), 0) AS `last`, COALESCE(MAX(IF(? > 0 AND `b` = ? AND `a` > 0 AND `how` <> 'folded', `ended`, 0)), 0) AS `rest`, COALESCE(MAX(IF(? > 0 AND `a` = ? AND `b` = ? AND `how` <> 'folded', `ended`, 0)), 0) AS `same`
        FROM `v4_sieges` WHERE `a` IN (?, ?) AND `a` > 0 OR `b` IN (?, ?) AND `b` > 0 OR (`precinct` = ? AND `state` IN ('called', 'on'))", [$a, $a, $b, $b, $b, $precinct, $a, $b, $b, $b, $a, $b, $a, $b, $a, $b, $precinct]);
    if ((int)$r['ours'] === 1) {
        return 'You have a night coming already. One at a time.';
    }
    if ((int)$r['here'] === 1) {
        return 'Somebody else has called a night there. Two at once would be a riot.';
    }
    if ((int)$r['last'] + MCC_SIEGE_EVERY_DAYS * 86400 > $now) {
        return 'Your people have only just put their boots away. You can call another from ' . date('l H:i', (int)$r['last'] + MCC_SIEGE_EVERY_DAYS * 86400) . '.';
    }
    if ($them === null) {
        return null;
    }
    $name = gang_plain($them['gangNAME']);
    if ((int)$r['theirs'] === 1) {
        return "{$name} have a night coming already.";
    }
    if ((int)$r['rest'] + MCC_SIEGE_REST * 86400 > $now) {
        return "{$name} have had one lately. Nobody may call them out before " . date('l H:i', (int)$r['rest'] + MCC_SIEGE_REST * 86400) . '.';
    }
    if ((int)$r['same'] + MCC_SIEGE_AGAIN * 86400 > $now) {
        return "You had {$name} out less than a week ago. You can call them again from " . date('l H:i', (int)$r['same'] + MCC_SIEGE_AGAIN * 86400) . '.';
    }
    $p = pact_between($a, $b);
    if ($p !== null && array_intersect_key(pact_terms($p), ['war' => 1, 'blocks' => 1])) {
        return "You have signed a treaty with {$name}, and it covers this. The Exchange is where treaties end.";
    }
    if (resident_named($name)) {
        return spy_residents_may() ? null : 'The residents are not taking callers at the moment.';
    }
    [$we, $they] = [siege_able($a), siege_able($b)];
    return match (true) {
        $they['n'] < MCC_SIEGE_ABLE => "{$name} have fewer than " . MCC_SIEGE_ABLE . ' people who could turn out. Leave them be.',
        $we['n'] > $they['n'] * MCC_SIEGE_TIMES => "There are {$we['n']} of you and {$they['n']} of them. Nobody would sing about it, and the city will not have it: no more than " . MCC_SIEGE_TIMES . ' to one.',
        $we['top'] > $they['top'] * MCC_SIEGE_REACH[0] + MCC_SIEGE_REACH[1] => "Your best is level {$we['top']} and theirs is level {$they['top']}. Pick on somebody nearer.",
        default => null,
    };
}

/** The moments a night can start, as day => words. The hour is chosen beside it. */
function siege_days(?int $now = null): array
{
    $now ??= time();
    $out = [];
    for ($d = MCC_SIEGE_AHEAD[0]; $d <= MCC_SIEGE_AHEAD[1]; $d++) {
        $out[$d] = date($d === 1 ? '\T\o\m\o\r\r\o\w, l' : 'l j F', strtotime("today +{$d} days", $now));
    }
    return $out;
}

/** One night at a time is called, in the whole game: two gangs that want the same precinct share no row to lock. Null if the others would not finish. Not inside a transaction. */
function siege_alone(callable $work): mixed
{
    global $db;
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_siege_call', '_', LEFT(MD5(DATABASE()), 16)), 10)") !== 1) {
        return null;
    }
    try {
        return $work();
    } finally {
        $db->run("SELECT RELEASE_LOCK(CONCAT('mcc_siege_call', '_', LEFT(MD5(DATABASE()), 16)))");
    }
}

/**
 * Call a night. $foe is a gang, or 0 for the mob whose precinct it is. The ground counts as that of whoever is called, though the
 * flag may still be the mob's: you go to them. Returns gang_act()'s answer, with 'id'.
 */
function siege_call(int $gang, int $by, int $precinct, int $foe, int $day, int $hour, string $pace, string $reason, int $stake): array
{
    global $db;
    if ($foe === $gang) {
        return ['ok' => false, 'why' => 'You cannot call yourselves out.'];
    }
    $out = siege_alone(fn (): array => gang_act($gang, $by, 'war', function (array $g, array $people, array $gangs) use ($db, $gang, $by, $precinct, $foe, $day, $hour, $pace, $reason, $stake): array {
        $city = $db->row('SELECT `cityid`, `cityname`, `cityminlevel` FROM `cities` WHERE `cityid` = ?', [intdiv($precinct, 10)]);
        if ($city === null || $precinct % 10 > 1) {
            gang_refuse('There is no such precinct.');
        }
        if ((int)$city['cityminlevel'] > (int)$people[$by]['level']) {
            gang_refuse("You need level {$city['cityminlevel']} to set foot in " . $city['cityname'] . '.');
        }
        if ($foe > 0 && !isset($gangs[$foe])) {
            gang_refuse('There is no such gang.');
        }
        if (!isset(siege_words()['reasons'][$reason], MCC_SIEGE_PACES[$pace], siege_days()[$day]) || $hour > 23) {
            gang_refuse('Say when, and why.');
        }
        $starts = (int)strtotime("today +{$day} days {$hour}:00");
        if ($starts < time() + 86400) {
            gang_refuse('Give them a day. It is manners, and it is the rule.');
        }
        $held = siege_holder($precinct);
        if ($foe === 0 && $held['gang'] === $gang) {
            gang_refuse("{$held['mob']['name']} are not in it any more. You are. They will come to you.");
        }
        if ($held['gang'] > 0 && $held['gang'] !== $foe && $held['gang'] !== $gang) {
            gang_refuse($held['name'] . ' have that precinct now' . ($foe === 0 ? ', not the mob' : '') . '. It is them you would have to call.');
        }
        $why = siege_bar($g, $foe > 0 ? $gangs[$foe] : null, $precinct);
        if ($why !== null) {
            gang_refuse($why);
        }
        $theirs = $foe > 0 && resident_named(gang_plain($gangs[$foe]['gangNAME']));
        if ($stake < 0 || $stake > MCC_SIEGE_STAKE_MAX) {
            gang_refuse('A stake is a plain amount, up to ' . money_formatter(MCC_SIEGE_STAKE_MAX) . '.');
        }
        if ($stake > 0) {
            if ($foe === 0 || $theirs) {
                gang_refuse('They will not put money on it. What they pay is what is in their pockets on the night.');
            }
            if ($stake > intdiv((int)$g['gangMONEY'], 4)) {
                gang_refuse('No more than a quarter of the vault goes on one night. That is ' . money_formatter(intdiv(max(0, (int)$g['gangMONEY']), 4)) . '.');
            }
            if (kin_same_hand((int)$g['gangPRESIDENT'], (int)$gangs[$foe]['gangPRESIDENT'])) {
                gang_refuse('The two of you seem to share a front door. Call it without a stake.');
            }
            vault_why('war', $by);
            if (!vault_take($gang, $stake)) {
                gang_refuse('The vault does not hold that much.');
            }
        }
        $temper = 'mixed';
        if ($foe === 0) {
            $temper = $held['mob']['temper'];
        } elseif ($theirs) {
            $temper = ['tally' => 'rich', 'lamps' => 'loyal', 'choir' => 'hot', 'eels' => 'sly', 'widow' => 'rich'][(string)$db->value('SELECT `charter` FROM `v4_resident_gangs` WHERE `gang` = ?', [$foe], '')] ?? 'mixed';
        }
        $ground = siege_ground($precinct);
        $them = $foe > 0 ? $gangs[$foe]['gangNAME'] : e($held['mob']['name']);
        $id = $db->insert('v4_sieges', ['precinct' => $precinct, 'city' => $ground['city'], 'a' => $gang, 'b' => $foe, 'a_name' => $g['gangNAME'], 'b_name' => $them, 'bot' => $foe === 0 || $theirs ? 'b' : '', 'temper' => $temper, 'reason' => $reason, 'stake' => $stake,
            'by_user' => $by, 'called' => time(), 'starts' => $starts, 'every' => MCC_SIEGE_PACES[$pace][0], 'next_at' => $starts, 'seed' => random_int(1, 2000000000), 'a_plan' => '{}', 'b_plan' => '{}', 'night' => '']);
        $where = e($ground['name']) . ', ' . e($city['cityname']);
        $line = gang_link($g) . ' called ' . ($foe > 0 ? gang_link($gangs[$foe]) : $them) . " out over {$where}, for " . date('l H:i', $starts) . ($stake > 0 ? ', with ' . money_formatter($stake) . ' on it' : '') . ". <a href='siege.php?night={$id}'>The plan of it</a>";
        gang_log($gang, $line);
        if ($foe > 0) {
            gang_log($foe, $line);
        }
        siege_due();
        return ['id' => $id, 'name' => gang_plain($them), 'ground' => $ground['name'], 'starts' => $starts, 'bot' => $foe === 0 || $theirs];
    }, array_filter([$foe > 0 ? (int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$foe], 0) : 0]), $foe > 0 ? [$foe] : [])) ?? ['ok' => false, 'why' => 'Everybody is calling everybody out. Try again.'];
    if ($out['ok']) {
        siege_tell($gang, $by, 'Your gang fights for ' . e($out['ground']) . ' ' . date('l \a\t H:i', $out['starts']) . ". Sign on, and leave orders. <a href='siege.php'>The plan</a>");
        if (!$out['bot']) {
            siege_tell($foe, 0, 'Your gang has been called out: ' . e($out['ground']) . ', ' . date('l \a\t H:i', $out['starts']) . ". Sign on, and leave orders. You need not be awake for it. <a href='siege.php'>The plan</a>");
        }
        wire_post('gang', $by, 'called out ' . $out['name'] . ' over ' . $out['ground'] . ', for ' . date('l H:i', $out['starts']), intdiv($precinct, 10));
    }
    return $out;
}

/** Word to everybody in a gang who has been about in the last fortnight, but not to $not. */
function siege_tell(int $gang, int $not, string $html): void
{
    global $db;
    foreach ($db->all('SELECT `userid` FROM `users` WHERE `gang` = ? AND `userid` <> ? AND `user_level` > 0 AND `laston` > ? ORDER BY `laston` DESC LIMIT 60', [$gang, $not, time() - 14 * 86400]) as $u) {
        event_add((int)$u['userid'], $html);
    }
    chat_notice("g{$gang}", trim(text_from_html((string)preg_replace('~<a\\b.*?</a>~s', '', $html))), 'siege');
}

/** Do something to one night: the player, then the gang, then the night are locked, in that order, and $do gets ($me, $row, $gang row). A sentence comes back when it will not do. */
function siege_do(int $userid, int $id, callable $do): array|string
{
    global $db;
    try {
        return $db->transaction(function () use ($db, $userid, $id, $do): array|string {
            $me = $db->row('SELECT * FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
            $g = (int)$me['gang'] > 0 ? $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [(int)$me['gang']]) : null;
            $row = siege_row($id, true) ?? gang_refuse('There is no such night.');
            $out = $do($me, $row, $g);
            return is_string($out) ? gang_refuse($out) : $out;
        });
    } catch (DomainException $no) {
        return $no->getMessage();
    }
}

/** The side this player leads in a night, or a refusal. */
function siege_lead(array $me, array $row, ?array $g): string
{
    $side = siege_side($row, (int)$me['gang']);
    if ($side === '' || !siege_leads($g, (int)$me['userid'])) {
        gang_refuse('That is for whoever gives the orders: the president, the vice-president, or a rank that decides on war.');
    }
    if (gang_role($g, (int)$me['userid']) !== 'president' && spy_hands_off((int)$me['userid'], (int)$me['gang'])) {
        gang_refuse('You could move them all to the wrong end of town. And tomorrow everybody would be asking who did it.');
    }
    return $side;
}

/** The side that was called puts up as much. */
function siege_meet(int $userid, int $id): array|string
{
    return siege_do($userid, $id, function (array $me, array $row, ?array $g) use ($userid): array {
        global $db;
        $side = siege_lead($me, $row, $g);
        if ($side !== 'b' || $row['state'] !== 'called' || (int)$row['stake'] === 0 || (int)$row['met'] === 1 || (int)$row['starts'] - 3600 < time()) {
            gang_refuse('There is no stake to meet, or it is too late to.');
        }
        if ((int)$row['stake'] > intdiv((int)$g['gangMONEY'], 4)) {
            gang_refuse('No more than a quarter of the vault goes on one night.');
        }
        vault_why('war', $userid);
        if (!chair_spares($g, (int)$row['stake']) || !vault_take((int)$g['gangID'], (int)$row['stake'])) {
            gang_refuse('The vault does not hold that much.');
        }
        $db->exec('UPDATE `v4_sieges` SET `met` = 1 WHERE `id` = ?', [(int)$row['id']]);
        $line = gang_link($g) . ' met the stake for ' . e(siege_ground((int)$row['precinct'])['name']) . ': ' . money_formatter((int)(2 * $row['stake'])) . ' on the night';
        gang_log((int)$row['a'], $line);
        gang_log((int)$row['b'], $line);
        return ['pot' => 2 * (int)$row['stake']];
    });
}

/* ---- signing on, orders, preparing ---- */

/** The side somebody could sign on for: their own gang's, or that of an ally who has signed to come when called. */
function siege_may_join(array $row, int $gang): string
{
    global $db;
    $side = siege_side($row, $gang);
    if ($side !== '' || $gang === 0 || $row['state'] !== 'called') {
        return $side;
    }
    foreach (['b', 'a'] as $x) {
        $p = (int)$row[$x] > 0 && $row['bot'] !== $x ? pact_between($gang, (int)$row[$x]) : null;
        $arms = $p !== null ? pact_terms($p)['arms'] ?? '' : '';
        if ($arms === 'any' || ($arms !== '' && $x === 'b')) {
            $q = (int)$row[siege_other($x)] > 0 ? pact_between($gang, (int)$row[siege_other($x)]) : null;
            return $q === null ? $x : '';
        }
    }
    return '';
}

/** Orders off a form: the words this file knows, or what was there. */
function siege_orders(array $in, array $ground, array $was = []): array
{
    $pick = fn (string $k, array $of, string $or): string => in_array($in[$k] ?? '', $of, true) ? $in[$k] : ($was[$k] ?? $or);
    return ['post' => $pick('post', array_keys($ground['places']), ''), 'stance' => $pick('stance', array_keys(MCC_SIEGE_STANCES), 'hold'), 'fall' => $pick('fall', ['stand', 'back'], 'back'), 'quiet' => $pick('quiet', ['stay', 'help'], 'help')];
}

function siege_sign(int $userid, int $id, array $orders): array|string
{
    return siege_do($userid, $id, function (array $me, array $row, ?array $g) use ($userid, $id, $orders): array {
        global $db;
        $side = siege_may_join($row, (int)$me['gang']);
        if ($side === '') {
            gang_refuse('That is not your quarrel.');
        }
        if ($row['state'] !== 'called' || (int)$row['starts'] <= time()) {
            gang_refuse('It has begun. Whoever is there is there.');
        }
        $men = siege_men($id);
        if (isset($men[$userid])) {
            gang_refuse('Your name is down already.');
        }
        $of = array_filter($men, fn (array $m): bool => $m['side'] === $side);
        if (count($of) >= MCC_SIEGE_FIELD) {
            gang_refuse('There are ' . MCC_SIEGE_FIELD . ' of you already, and there is no room on those streets for more.');
        }
        if (siege_side($row, (int)$me['gang']) === '') {
            $guests = $of ? (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `userid` IN (' . implode(', ', array_keys($of)) . ') AND `gang` <> ?', [(int)$row[$side]], 0) : 0;
            if ($guests >= MCC_SIEGE_ALLIES) {
                gang_refuse('They have ' . MCC_SIEGE_ALLIES . ' people from other gangs already. More than that and nobody would know whose night it was.');
            }
        }
        if ($db->value("SELECT 1 FROM `v4_siege_men` AS `m` INNER JOIN `v4_sieges` AS `s` ON `s`.`id` = `m`.`siege` WHERE `m`.`userid` = ? AND `s`.`state` IN ('called', 'on') LIMIT 1", [$userid]) !== null) {
            gang_refuse('Your name is down for another night. You cannot be in two places.');
        }
        $energy = racket_energy($me, MCC_SIEGE_ENERGY[0]);
        if (!bar_spend($userid, 'energy', $energy)) {
            gang_refuse("Signing on takes {$energy} energy, for the walking and the waiting, and you do not have it.");
        }
        $ground = siege_ground((int)$row['precinct']);
        $o = siege_orders($orders, $ground);
        if ($o['post'] === '') {                         // where there are fewest of them, on the ground they named
            $n = array_count_values(array_column($of, 'post'));
            $named = siege_plan_of($row, $side)['ground'] ?: array_slice(array_keys($ground['places']), 0, 3);
            usort($named, fn (string $x, string $y): int => ($n[$x] ?? 0) <=> ($n[$y] ?? 0));
            $o['post'] = $named[0];
        }
        $db->insert('v4_siege_men', ['siege' => $id, 'userid' => $userid, 'side' => $side, 'name' => substr(resident_plain((string)$me['username']), 0, 60), 'level' => (int)$me['level'], 'kit' => siege_kits([$userid])[$userid] ?? 0, 'at' => time()] + $o);
        return ['energy' => $energy, 'post' => $o['post'], 'side' => $side];
    });
}

/** Take a name off the list again, while there is an hour left. The energy went on the walking. */
function siege_leave(int $userid, int $id): array|string
{
    return siege_do($userid, $id, function (array $me, array $row) use ($userid, $id): array {
        global $db;
        if ($row['state'] !== 'called' || (int)$row['starts'] - 3600 < time()) {
            gang_refuse('There is less than an hour to go. You are in it.');
        }
        return $db->exec('DELETE FROM `v4_siege_men` WHERE `siege` = ? AND `userid` = ?', [$id, $userid]) === 1 ? ['off' => true] : gang_refuse('Your name is not down.');
    });
}

/** Somebody is out of their gang, one way or another: their name comes off a night that has not begun, and what the plan is stops being their business. Called by gang_remove(), with them locked. */
function siege_gone(int $who): void
{
    global $db;
    $id = $db->value("SELECT `s`.`id` FROM `v4_siege_men` AS `m` INNER JOIN `v4_sieges` AS `s` ON `s`.`id` = `m`.`siege` WHERE `m`.`userid` = ? AND `s`.`state` = 'called' LIMIT 1", [$who]);
    if ($id !== null) {
        $db->exec('DELETE FROM `v4_siege_men` WHERE `siege` = ? AND `userid` = ?', [(int)$id, $who]);
    }
}

/** Give somebody orders: yourself, or anybody on the side you lead. Before the night they are a line in a table; during it they are in the night itself. */
function siege_order(int $userid, int $id, int $who, array $orders): array|string
{
    return siege_do($userid, $id, function (array $me, array $row, ?array $g) use ($userid, $id, $who, $orders): array {
        global $db;
        $man = $db->row('SELECT * FROM `v4_siege_men` WHERE `siege` = ? AND `userid` = ?', [$id, $who]) ?? gang_refuse('They are not down for it.');
        if ($who !== $userid && siege_lead($me, $row, $g) !== $man['side']) {
            gang_refuse('They are not yours to send anywhere.');
        }
        $ground = siege_ground((int)$row['precinct']);
        if ($row['state'] === 'called') {
            $o = siege_orders($orders, $ground, $man);
            $db->exec('UPDATE `v4_siege_men` SET `post` = ?, `stance` = ?, `fall` = ?, `quiet` = ? WHERE `siege` = ? AND `userid` = ?', [$o['post'], $o['stance'], $o['fall'], $o['quiet'], $id, $who]);
            return ['name' => $man['name'], 'post' => $o['post'], 'far' => false];
        }
        $s = siege_live($row);
        $m = $s['men'][$who] ?? null;
        if ($m === null || $m['out'] !== '') {
            gang_refuse($who === $userid ? 'You are out of it. Lie still.' : 'They are out of it. Let them lie.');
        }
        $o = siege_orders($orders, $ground, $m);
        $s = siege_move($s, $ground, $who, $o['post']);
        $s['men'][$who] = array_merge($s['men'][$who], $o);
        siege_keep($id, $s);
        return ['name' => $m['name'], 'post' => $o['post'], 'far' => (bool)$s['men'][$who]['tired']];
    });
}

/** Orders for many at once, from whoever leads: $posts and $stances are userid => word. With $auto, somebody who knows how places everybody. */
function siege_order_all(int $userid, int $id, array $posts, array $stances, bool $auto = false): array|string
{
    return siege_do($userid, $id, function (array $me, array $row, ?array $g) use ($userid, $id, $posts, $stances, $auto): array {
        global $db;
        $side = siege_lead($me, $row, $g);
        $ground = siege_ground((int)$row['precinct']);
        $men = array_filter(siege_men($id), fn (array $m): bool => $m['side'] === $side);
        if ($auto) {
            if ($row['state'] !== 'called' || !$men) {
                gang_refuse('There is nobody to place, or it is too late for it.');
            }
            $s = siege_assemble($row, $men);
            if (count($s[$side]['ground']) !== MCC_SIEGE_NAMED) {
                gang_refuse('Name your three places first. People are put round those.');
            }
            $s = siege_posts($s, $ground, $side, 'mixed', random_int(...));
            foreach ($men as $who => $_) {
                [$posts[$who], $stances[$who]] = [$s['men'][$who]['post'], $s['men'][$who]['stance']];
            }
        }
        $s = $row['state'] === 'called' ? null : siege_live($row);
        $n = 0;
        foreach ($men as $who => $m) {
            $was = $s === null ? $m : ($s['men'][$who] ?? null);
            if ($was === null || ($s !== null && $was['out'] !== '')) {
                continue;
            }
            $o = siege_orders(['post' => $posts[$who] ?? '', 'stance' => $stances[$who] ?? ''], $ground, $was);
            if ($o['post'] === $was['post'] && $o['stance'] === $was['stance']) {
                continue;
            }
            $n++;
            if ($s === null) {
                $db->exec('UPDATE `v4_siege_men` SET `post` = ?, `stance` = ? WHERE `siege` = ? AND `userid` = ?', [$o['post'], $o['stance'], $id, $who]);
            } else {
                $s = siege_move($s, $ground, $who, $o['post']);
                $s['men'][$who]['stance'] = $o['stance'];
            }
        }
        if ($s !== null && $n > 0) {
            siege_keep($id, $s);
        }
        return ['n' => $n];
    });
}

/** The night while it is fought, or a refusal. */
function siege_live(array $row): array
{
    $s = $row['state'] === 'on' ? json_decode((string)$row['night'], true) : null;
    return is_array($s) ? $s : gang_refuse('It is not going on now.');
}

function siege_keep(int $id, array $s): void
{
    global $db;
    $db->exec('UPDATE `v4_sieges` SET `night` = ? WHERE `id` = ?', [json_encode($s, JSON_INVALID_UTF8_SUBSTITUTE), $id]);
}

/** Name the three places. It is nobody else's business until the night begins, and can be changed until then. */
function siege_name(int $userid, int $id, array $places): array|string
{
    return siege_do($userid, $id, function (array $me, array $row, ?array $g) use ($id, $places): array {
        global $db;
        $side = siege_lead($me, $row, $g);
        if ($row['state'] !== 'called') {
            gang_refuse('The flags are up. It is too late to move them.');
        }
        $places = array_values(array_unique(array_intersect($places, array_keys(siege_ground((int)$row['precinct'])['places']))));
        if (count($places) !== MCC_SIEGE_NAMED) {
            gang_refuse('Name three places. No more, no fewer.');
        }
        $p = ['ground' => $places] + siege_plan_of($row, $side);
        $db->exec("UPDATE `v4_sieges` SET `{$side}_plan` = ? WHERE `id` = ?", [json_encode($p), $id]);
        return ['places' => $places];
    });
}

/** Make a preparation. The vault pays; if it will not stretch, whoever asked for it does. */
function siege_prep(int $userid, int $id, string $kind, string $place): array|string
{
    return siege_do($userid, $id, function (array $me, array $row, ?array $g) use ($userid, $id, $kind, $place): array {
        global $db;
        $side = siege_lead($me, $row, $g);
        $what = MCC_SIEGE_PREPS[$kind] ?? gang_refuse('Prepare what?');
        if ($row['state'] !== 'called') {
            gang_refuse('It has begun. What is done is done.');
        }
        $ground = siege_ground((int)$row['precinct']);
        if ($what[2] && !isset($ground['places'][$place])) {
            gang_refuse('Say where.');
        }
        $place = $what[2] ? $place : '';
        $p = siege_plan_of($row, $side);
        if (count($p['prep']) >= MCC_SIEGE_READY[$side]) {
            gang_refuse('That is all there is time for: ' . MCC_SIEGE_READY[$side] . ' preparations.');
        }
        foreach ($p['prep'] as [$k, $at]) {
            if ($k === $kind && ($kind !== 'block' || $at === $place)) {
                gang_refuse('That is done already.');
            }
        }
        $price = siege_prep_price((int)$me['level']);
        vault_why('war', $userid);
        $vault = (int)$g['gangMONEY'] >= $price && gang_can(gang_powers($g, $userid), 'vault') && chair_spares($g, $price) && vault_take((int)$g['gangID'], $price);
        if (!$vault && !wallet_take($userid, 'money', $price)) {
            gang_refuse('That costs ' . money_formatter($price) . ', and neither the vault nor your pocket has it.');
        }
        $p['prep'][] = [$kind, $place];
        $db->exec("UPDATE `v4_sieges` SET `{$side}_plan` = ? WHERE `id` = ?", [json_encode($p), $id]);
        if ($vault) {
            gang_log((int)$g['gangID'], gang_player_link($userid, (string)$me['username']) . ' spent ' . money_formatter($price) . ' of the vault on getting ready for ' . e($ground['name']) . '.');
        }
        return ['price' => $price, 'vault' => $vault];
    });
}

/** Go and look at one place. What is seen is true when it is seen, and no later. */
function siege_look(int $userid, int $id, string $place): array|string
{
    return siege_do($userid, $id, function (array $me, array $row) use ($userid, $id, $place): array {
        global $db;
        $ground = siege_ground((int)$row['precinct']);
        $men = siege_men($id);
        $man = $men[$userid] ?? gang_refuse('Sign on first. They do not send just anybody.');
        if ($row['state'] !== 'called') {
            gang_refuse('You can see for yourself now.');
        }
        if (!isset($ground['places'][$place])) {
            gang_refuse('Look where?');
        }
        if ((int)$man['looks'] >= MCC_SIEGE_LOOKS) {
            gang_refuse('You have been past ' . MCC_SIEGE_LOOKS . ' times. Once more and they will wave. Send somebody else.');
        }
        $energy = racket_energy($me, MCC_SIEGE_ENERGY[1]);
        if (!bar_spend($userid, 'energy', $energy)) {
            gang_refuse("That takes {$energy} energy, and you do not have it.");
        }
        $db->exec('UPDATE `v4_siege_men` SET `looks` = `looks` + 1 WHERE `siege` = ? AND `userid` = ?', [$id, $userid]);
        $text = siege_seen(siege_assemble($row, $men), $ground, siege_other($man['side']), $place, (int)$row['id'] + (int)$man['looks'] + $userid);
        $db->insert('v4_siege_looks', ['siege' => $id, 'side' => $man['side'], 'userid' => $userid, 'name' => $man['name'], 'at' => time(), 'place' => $place, 'text' => $text]);
        return ['text' => $text, 'energy' => $energy];
    });
}

/** What can be seen of a side at a place: how many, in what mood, and what has been built. */
function siege_seen(array $s, array $ground, string $of, string $place, int $turn): string
{
    $w = siege_words()['look'];
    $p = $ground['places'][$place];
    $here = array_filter($s['men'], fn (array $m): bool => $m['side'] === $of && $m['post'] === $place);
    $extra = '';
    foreach ($s[$of]['prep'] as [$kind, $at]) {
        $extra .= $at !== $place ? '' : ['block' => ' There is a wall of crates across the way in.', 'law' => ' The constable has a chair put out for him, and he did not pay for it.', 'feint' => ' Somebody is collecting dustbins, and will not say what for.'][$kind] ?? '';
    }
    $say = function (string $kind, string $n = '') use ($w, $p, $turn, $here): string {
        $ways = array_count_values(array_column($here, 'stance'));
        arsort($ways);
        $how = $here ? $w[(string)array_key_first($ways)] : '';
        $t = strtr($w[$kind][$turn % count($w[$kind])], ['{n}' => $n, '{place}' => $p['name'], '{how}' => $how, '{How}' => ucfirst($how)]);
        return ucfirst($t);
    };
    if ($place === 'yard') {
        return $say('dark');
    }
    return (!$here ? $say('none') : (siege_has($s, $of, 'hide') ? $say('hide') : $say('some', ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven'][count($here)] ?? (string)count($here)))) . $extra;
}

/** An agent in the other house writes home the night before: the ground they named, and who is where. It leaves a trace, as any letter does. */
function siege_letter(int $userid, int $id): array|string
{
    return siege_do($userid, $id, function (array $me, array $row) use ($userid, $id): array {
        global $db;
        $m = spy_live($userid, true);
        $side = siege_side($row, (int)$me['gang']);
        if ($m === null || $m['state'] !== 'in' || $side === '' || (int)$m['target'] !== (int)$me['gang'] || (int)$row[siege_other($side)] !== (int)$m['home'] || $row['state'] !== 'called') {
            gang_refuse('There is nobody at home who is waiting to hear about it.');
        }
        if ($db->value("SELECT 1 FROM `v4_siege_looks` WHERE `siege` = ? AND `place` = 'letter' LIMIT 1", [$id]) !== null) {
            gang_refuse('One letter. A second would be a correspondence.');
        }
        $ground = siege_ground((int)$row['precinct']);
        $plan = siege_plan_of($row, $side);
        $on = array_count_values(array_column(array_filter(siege_men($id), fn (array $x): bool => $x['side'] === $side), 'post'));
        arsort($on);
        $name = fn (string $p): string => $ground['places'][$p]['name'] ?? 'nowhere yet';
        $text = 'A letter, not signed. ' . ($plan['ground'] ? 'They mean to have ' . implode(', ', array_map($name, $plan['ground'])) . '. ' : 'They have not agreed what they want. ')
            . ($on ? 'Most of them are for ' . implode(' and ', array_map($name, array_slice(array_keys($on), 0, 2))) . '.' : 'Nobody has signed on.');
        $db->insert('v4_siege_looks', ['siege' => $id, 'side' => siege_other($side), 'userid' => 0, 'name' => 'Somebody inside', 'at' => time(), 'place' => 'letter', 'text' => substr($text, 0, 400)]);
        spy_trace($m, 'plan', time());
        return ['text' => $text];
    });
}

/* ---- on the night: what somebody who is there can do ---- */

/** The one brave thing. It happens in the next round, wherever they are then, if there is anybody to do it to. */
function siege_brave(int $userid, int $id, string $what): array|string
{
    return siege_do($userid, $id, function (array $me, array $row) use ($userid, $id, $what): array {
        if (!isset(MCC_SIEGE_BRAVE[$what])) {
            gang_refuse('That is not brave, it is only odd.');
        }
        $s = siege_live($row);
        $m = $s['men'][$userid] ?? gang_refuse('You are not in this one.');
        if ($m['out'] !== '' || !empty($m['braved'])) {
            gang_refuse($m['out'] !== '' ? 'You are out of it. Lie still.' : 'You have had your moment.');
        }
        $brave = max(1, (int)ceil((int)$me['maxbrave'] * MCC_SIEGE_COURAGE / 100));
        if (!bar_spend($userid, 'brave', $brave)) {
            gang_refuse("That takes {$brave} brave, and you do not have it.");
        }
        $s['men'][$userid]['act'] = $what;
        $s['men'][$userid]['braved'] = 1;
        siege_keep($id, $s);
        return ['brave' => $brave];
    });
}

/** Drag a friend who is down out of it. They have a shorter stay in hospital; you miss the next round. */
function siege_drag(int $userid, int $id, int $friend): array|string
{
    return siege_do($userid, $id, function (array $me, array $row) use ($userid, $id, $friend): array {
        $s = siege_live($row);
        $m = $s['men'][$userid] ?? gang_refuse('You are not in this one.');
        $f = $s['men'][$friend] ?? null;
        if ($m['out'] !== '' || $m['idle']) {
            gang_refuse($m['out'] !== '' ? 'You are out of it. Lie still.' : 'You have your hands full.');
        }
        if ($f === null || $f['side'] !== $m['side'] || $f['out'] !== 'hurt') {
            gang_refuse('They are not lying about anywhere.');
        }
        $s['men'][$friend]['out'] = 'dragged';
        $s['men'][$userid]['idle'] = 1;
        $s['men'][$userid]['feats'] += 2;
        siege_write($s, $row, (int)$s['round'], time(), [['place' => $f['post'], 'kind' => 'drag', 'side' => $m['side'], 'who' => [$userid], 'them' => [$friend]]]);
        siege_keep($id, $s);
        return ['name' => $f['name']];
    });
}

/* ---- the clock ---- */

/** Names in a row, for the middle of a sentence. */
function siege_names(array $s, array $ids): string
{
    $n = array_map(fn ($id): string => (string)($s['men'][$id]['name'] ?? 'somebody'), $ids);
    $more = count($n) - 3;
    if ($more > 0) {
        $n = [...array_slice($n, 0, 3), $more === 1 ? 'one other' : ['', '', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve'][$more] . ' others'];
    }
    $last = array_pop($n);
    return $n ? implode(', ', $n) . ' and ' . $last : (string)$last;
}

/** The words for one thing that happened. Each list is gone through in turn, from a different start each night, the place's own words first. */
function siege_line(array &$s, int $night, array $e, array $row, array $ground): string
{
    $w = siege_words()[$e['kind']] ?? [];
    $own = array_values($w[$e['place']] ?? []);
    $any = array_values($w['']);
    $key = "{$e['kind']}:{$e['place']}";
    $n = $s['used'][$key] = ($s['used'][$key] ?? -1) + 1;
    if ($n < count($own) && ($n === 0 || ($night + $n) % 3 !== 0)) {
        $t = $own[($night + $n) % count($own)];
    } else {
        $m = $s['used'][$e['kind']] = ($s['used'][$e['kind']] ?? -1) + 1;
        $t = $any[($night * 3 + $m) % count($any)];
    }
    $side = $e['side'] ?: 'b';
    $names = ['a' => gang_plain($row['a_name']), 'b' => gang_plain($row['b_name'])];
    $cap = !preg_match('/^\{(who|them|us|foe)\}/', $t);         // a name is written as its owner writes it
    $t = strtr($t, ['{who}' => siege_names($s, $e['who'] ?: [0]), '{them}' => $e['them'] ? siege_names($s, $e['them']) : $names[siege_other($side)], '{place}' => $ground['places'][$e['place']]['name'] ?? 'the street', '{us}' => $names[$side], '{foe}' => $names[siege_other($side)], '{was}' => count($e['who']) === 1 ? 'was' : 'were']);
    return $cap ? ucfirst($t) : $t;
}

/** Put what happened into the story. Not all of it: a place where nobody came is worth a line once, and never more than two in a round. */
function siege_write(array &$s, array $row, int $n, int $at, array $events): void
{
    global $db;
    $ground = siege_ground((int)$row['precinct']);
    $worth = siege_worth($s);
    $dull = 0;
    foreach ($events as $e) {
        if (in_array($e['kind'], ['quiet', 'walkin', 'help'], true)) {
            $seen = $s['told'][$e['kind'] . $e['place']] ?? false;
            if ($seen || (!isset($worth[$e['place']]) && $dull > 0) || ++$dull > 3) {
                continue;
            }
            $s['told'][$e['kind'] . $e['place']] = true;
        }
        $db->insert('v4_siege_log', ['siege' => (int)$row['id'], 'n' => $n, 'at' => $at, 'place' => $e['place'], 'kind' => $e['kind'], 'side' => $e['side'], 'text' => substr(siege_line($s, (int)$row['id'], $e, $row, $ground), 0, 600)]);
    }
}

/** A line of the opening or the ending. */
function siege_tale(array $row, int $n, int $at, string $kind, string $text, string $side = ''): void
{
    global $db;
    $db->insert('v4_siege_log', ['siege' => (int)$row['id'], 'n' => $n, 'at' => $at, 'kind' => $kind, 'side' => $side, 'text' => substr($text, 0, 600)]);
}

/** The next moment anything is due, kept in the settings, which every page has read already. */
function siege_due(): void
{
    global $db, $set;
    $at = min((int)$db->value("SELECT COALESCE(MIN(`next_at`), 4000000000) FROM `v4_sieges` WHERE `state` IN ('called', 'on')", [], 4000000000), (int)$db->value('SELECT COALESCE(MIN(`back_at`), 4000000000) FROM `v4_precincts` WHERE `back_at` > 0', [], 4000000000));
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_siege_due'", [(string)$at]);
    $set['engine_siege_due'] = (string)$at;
}

/** One step of one night, if it is due: the start, or a round. True if there was one. */
function siege_step(int $id, int $now): bool
{
    global $db;
    $row = siege_row($id);
    if ($row === null || !in_array($row['state'], ['called', 'on'], true) || (int)$row['next_at'] > $now) {
        return false;
    }
    $ids = array_keys(siege_men($id));
    $later = [];
    $did = $db->transaction(function () use ($db, $id, $ids, $now, $row, &$later): bool {
        $later = [];
        $people = $ids ? gang_lock('SELECT `userid`, `username`, `level`, `gang`, `hospital`, `jail`, `signedup`, `fedjail` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', $ids) : [];
        $gangs = gang_lock('SELECT * FROM `gangs` WHERE `gangID` IN (%s) ORDER BY `gangID` FOR UPDATE', 'gangID', [(int)$row['a'], (int)$row['b']]);
        $row = siege_row($id, true);
        if ($row === null || !in_array($row['state'], ['called', 'on'], true) || (int)$row['next_at'] > $now) {
            return false;
        }
        $at = (int)$row['next_at'];
        $row['state'] === 'called' ? siege_begin($row, $people, $at, $later) : siege_play($row, $people, $gangs, $at, $later);
        return true;
    });
    foreach ($later as $do) {
        backstage($do);
    }
    return $did;
}

/** The roll is called, the flags go up, and it begins. Somebody in hospital is missed; but a side is not beaten by its beds, so if that would leave nobody at all, those in them get up and come as they are, hurt. */
function siege_begin(array $row, array $people, int $at, array &$later): void
{
    global $db;
    $id = (int)$row['id'];
    $men = siege_men($id);
    $kits = siege_kits(array_keys($men));
    $missing = $beds = $up = ['a' => [], 'b' => []];
    foreach ($men as $uid => $m) {
        $u = $people[$uid] ?? null;
        $why = $u === null || ((int)$u['gang'] !== (int)$row[$m['side']] && siege_may_join($row, (int)$u['gang']) !== $m['side']) ? 'left' : ((int)$u['hospital'] > 0 || (int)$u['jail'] > 0 || (int)$u['fedjail'] > 0 ? 'away' : '');
        $men[$uid]['state'] = $why;
        $men[$uid]['level'] = (int)($u['level'] ?? $m['level']);
        $men[$uid]['kit'] = $kits[$uid] ?? 0;
        if ($why === 'away') {
            $missing[$m['side']][] = $uid;
            if ((int)$u['jail'] === 0 && (int)$u['fedjail'] === 0) {
                $beds[$m['side']][] = $uid;
            }
        }
    }
    foreach ($beds as $side => $list) {
        if ($list && !array_filter($men, fn (array $m): bool => $m['side'] === $side && $m['state'] === '')) {
            $up[$side] = $list;
            $missing[$side] = array_diff($missing[$side], $list);
            foreach ($list as $uid) {
                $men[$uid]['state'] = '';
            }
        }
    }
    foreach ($men as $uid => $m) {
        $db->exec('UPDATE `v4_siege_men` SET `state` = ?, `level` = ?, `kit` = ? WHERE `siege` = ? AND `userid` = ?', [$m['state'], $m['level'], $m['kit'], $id, $uid]);
    }
    $s = siege_assemble($row, $men, random_int(...));
    foreach ([...$up['a'], ...$up['b']] as $uid) {
        $s['men'][$uid]['wounds'] = 1;
    }
    foreach ($missing as $list) {                        // their names are in the story, if not their boots
        foreach ($list as $uid) {
            $s['gone'][$uid] = true;
        }
    }
    foreach (['a', 'b'] as $side) {
        $s['n'][$side] = count(array_filter($s['men'], fn (array $m): bool => $m['side'] === $side));
    }
    $ground = siege_ground((int)$row['precinct']);
    foreach (array_keys($ground['places']) as $p) {
        $s['hold'][$p] = siege_first($s, $p);
    }
    if ($s['n']['a'] === 0 || $s['n']['b'] === 0) {      // somebody did not come
        $row['state'] = 'on';
        $row['night'] = json_encode($s, JSON_INVALID_UTF8_SUBSTITUTE);
        siege_settle($row, $s, $people, $at, $s['n']['a'] + $s['n']['b'] === 0 ? '' : ($s['n']['a'] > 0 ? 'a' : 'b'), 'walk', $later);
        return;
    }
    $w = siege_words();
    $kind = (int)$row['a'] === 0 ? 'back' : ((int)$row['b'] === 0 ? 'mob' : 'gang');
    siege_tale($row, 0, $at, 'open', strtr($w['open'][$kind][$id % count($w['open'][$kind])], ['{a}' => gang_plain($row['a_name']), '{b}' => gang_plain($row['b_name']), '{ground}' => $ground['name'], '{time}' => date('H:i', $at), '{about}' => $w['reasons'][$row['reason']][1] ?? 'old business']));
    foreach ($missing as $side => $list) {
        foreach (array_slice($list, 0, 3) as $uid) {
            $n = $s['used']['missing'] = ($s['used']['missing'] ?? -1) + 1;
            siege_tale($row, 0, $at, 'missing', strtr($w['missing'][''][($id + $n) % 2], ['{who}' => $men[$uid]['name'], '{was}' => 'were']), $side);
        }
    }
    foreach (array_filter($up) as $side => $list) {
        siege_tale($row, 0, $at, 'missing', siege_names($s, $list) . ' came straight from the hospital, because there was nobody else.', $side);
    }
    $db->exec("UPDATE `v4_sieges` SET `state` = 'on', `night` = ?, `next_at` = ? WHERE `id` = ?", [json_encode($s, JSON_INVALID_UTF8_SUBSTITUTE), $at + (int)$row['every'], $id]);
    $later[] = function () use ($men, $id, $ground): void {
        foreach ($men as $uid => $m) {
            if ($m['state'] === '') {
                event_add($uid, 'It has begun at ' . e($ground['name']) . ". Your orders stand, whether you do or not. <a href='siege.php?night={$id}'>Be there</a>");
            }
        }
    };
}

/** One round, and the end if that was the last. */
function siege_play(array $row, array $people, array $gangs, int $at, array &$later): void
{
    global $db;
    $s = json_decode((string)$row['night'], true);
    $ground = siege_ground((int)$row['precinct']);
    $was = $s;
    [$s, $events] = siege_round($s, $ground, random_int(...));
    siege_write($s, $row, (int)$s['round'], $at, $events);
    foreach ($events as $e) {                            // what the marks and the last page are made of
        if (in_array($e['kind'], ['take', 'held', 'close'], true)) {
            $s['book'][$e['place']][] = [$e['kind'], $e['side'], $e['who']];
        }
    }
    foreach ($s['men'] as $i => $m) {
        $s['men'][$i]['score'] = 0;
    }
    if ((string)$row['bot'] !== '' && siege_going($s)) {
        $s = siege_think($s, $ground, (string)$row['bot'], (string)$row['temper'], siege_shown($was, $events, siege_other((string)$row['bot'])), random_int(...));
    }
    if (siege_going($s)) {
        $db->exec('UPDATE `v4_sieges` SET `night` = ?, `next_at` = ? WHERE `id` = ?', [json_encode($s, JSON_INVALID_UTF8_SUBSTITUTE), $at + (int)$row['every'], (int)$row['id']]);
        return;
    }
    $s = siege_rest($s);
    siege_settle($row, $s, $people, $at, siege_winner($s), 'fought', $later);
}

/** It is over: the stake, the purse, the wounds, the war, the streets, the mark, and the last page. $won is '' when nobody came at all. */
function siege_settle(array $row, array $s, array $people, int $at, string $won, string $how, array &$later): void
{
    global $db;
    [$id, $precinct, $city] = [(int)$row['id'], (int)$row['precinct'], (int)$row['city']];
    $ground = siege_ground($precinct);
    $w = siege_words();
    $name = ['a' => gang_plain($row['a_name']), 'b' => gang_plain($row['b_name'])];
    $gang = ['a' => (int)$row['a'], 'b' => (int)$row['b']];
    $lost = $won === '' ? '' : siege_other($won);
    $bot = (string)$row['bot'];
    $fought = $how === 'fought';
    // the stake
    $pot = (int)$row['stake'] * (1 + (int)$row['met']);
    if ($pot > 0) {
        vault_why('war');
        if ($won === '') {
            vault_give($gang['a'], (int)$row['stake']);
            if ((int)$row['met'] === 1) {
                vault_why('war');
                vault_give($gang['b'], (int)$row['stake']);
            }
            $pot = 0;
        } else {
            // a stake nobody met goes back to whoever put it up if they win, whole; if they lose it, it is gone
            $pot = $won === 'a' && (int)$row['met'] === 0 ? $pot : $pot - intdiv($pot * MCC_SIEGE_CUT, 100);
            vault_give($gang[$won], $pot);
        }
    }
    // the last lines
    $score = max($s['score']) . ' to ' . min($s['score']);
    if ($won !== '') {
        $kind = !$fought ? 'walk' : ($s['score']['a'] === $s['score']['b'] ? 'level' : (abs($s['score']['a'] - $s['score']['b']) <= 6 ? 'near' : 'wide'));
        siege_tale($row, 99, $at, 'end', strtr($w['end'][$kind][$id % count($w['end'][$kind])], ['{w}' => $name[$won], '{l}' => $name[$lost], '{ground}' => $ground['name'], '{score}' => $score]), $won);
    } else {
        siege_tale($row, 99, $at, 'end', "Nobody came. {$ground['name']} had the quietest night of the winter, and the two gangs have not mentioned it.");
    }
    // the people
    $best = 0;
    $paid = [];
    $done = $fought ? siege_paid_lately(array_keys($people), $id) : [];
    foreach ($s['men'] as $uid => $m) {
        $uid = (int)$uid;
        if (!isset($people[$uid])) {
            continue;
        }
        $new = (int)$m['level'] < MCC_SIEGE_GROWN || (int)$people[$uid]['signedup'] > $at - MCC_SIEGE_DAYS * 86400;
        $ward = $m['out'] === '' ? 0 : ($new ? MCC_SIEGE_WARD[2] : MCC_SIEGE_WARD[$m['out'] === 'dragged' ? 1 : 0]);
        if ($ward > 0) {
            $db->exec('UPDATE `users` SET `hospital` = GREATEST(`hospital`, ?), `hospreason` = ? WHERE `userid` = ?', [$ward, "Carried off from <a href='siege.php?night={$id}'>" . e($ground['name']) . '</a>', $uid]);
            face_mark($uid, 'stitches', 3 * 86400, 'the night at ' . $ground['name']);
        } elseif ((int)$m['wounds'] > 0) {
            face_mark($uid, 'eye', 2 * 86400, 'the night at ' . $ground['name']);
        }
        $purse = ['money' => 0, 'exp' => 0];
        if ($fought && (int)$m['stood'] > 0 && !isset($done[$uid])) {
            $purse = siege_purse((int)$people[$uid]['level'], $m['side'] === $won);
            $purse['money'] = $bot === '' ? 0 : $purse['money'];
            $purse['exp'] = (int)bonus_apply($purse['exp'], $uid, 'exp_gain');
            if ($purse['money'] > 0) {
                ledger_as('siege.php', fn () => wallet_give($uid, 'money', $purse['money']));
            }
            $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$purse['exp'], $uid]);
        }
        $db->exec('UPDATE `v4_siege_men` SET `state` = ?, `wounds` = ?, `stood` = ?, `feats` = ?, `post` = ?, `stance` = ?, `paid` = ? WHERE `siege` = ? AND `userid` = ?', [$m['out'] ?: 'stood', (int)$m['wounds'], (int)$m['stood'], (int)$m['feats'], $m['post'], $m['stance'], $purse['exp'] > 0 ? $at : 0, $id, $uid]);
        $paid[$uid] = $purse + ['ward' => $ward, 'side' => $m['side']];
        if ($m['side'] === $won && $m['stood'] > 0 && ($best === 0 || $m['feats'] > $s['men'][$best]['feats'])) {
            $best = $uid;
        }
    }
    // the war, the streets, the flag
    if ($won !== '' && $gang['a'] > 0 && $gang['b'] > 0) {
        $foe = 0;
        foreach ($s['men'] as $uid => $m) {
            $foe = $m['side'] === $lost && isset($people[$uid]) && $foe === 0 ? (int)$uid : $foe;
        }
        $points = $fought ? gang_war_night($gang[$won], $gang[$lost], $best, $foe, $city) : 0;
        if ($points > 0) {
            siege_tale($row, 99, $at, 'war', "It counts for {$points} in the war between them.", $won);
        }
    }
    if ($won !== '' && $gang[$won] > 0 && $won !== $bot && $fought) {
        turf_add($city, $gang[$won], MCC_SIEGE_TURF[$bot === '' ? 0 : 1]);              // the whole gang's, so nobody's name is on it
    }
    if ($won !== '') {
        $flag = $won === $bot && $gang[$won] === 0 ? 0 : $gang[$won];
        $db->run('INSERT INTO `v4_precincts` (`id`, `gang`, `name`, `since`, `siege`, `back_at`) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `since` = IF(`gang` = VALUES(`gang`), `since`, VALUES(`since`)), `gang` = VALUES(`gang`), `name` = VALUES(`name`), `siege` = VALUES(`siege`), `back_at` = VALUES(`back_at`)',
            [$precinct, $flag, $flag > 0 ? $row["{$won}_name"] : '', $at, $id, $flag > 0 && $won !== $bot ? $at + random_int(...MCC_SIEGE_BACK) * 86400 : 0]);
    }
    if ($fought) {
        siege_leave_marks($row, $s, $won, $at, $ground);
    }
    $db->exec("UPDATE `v4_sieges` SET `state` = ?, `night` = ?, `winner` = ?, `how` = ?, `a_score` = ?, `b_score` = ?, `ended` = ?, `next_at` = 0 WHERE `id` = ?", [$won === '' ? 'off' : 'over', json_encode($s + ['best' => $best], JSON_INVALID_UTF8_SUBSTITUTE), $won, $how, $s['score']['a'], $s['score']['b'], $at, $id]);
    // the word goes round
    $line = $won === '' ? 'Nobody turned out for ' . e($ground['name']) . '.' : e($name[$won]) . ' beat ' . e($name[$lost]) . ' for ' . e($ground['name']) . ($fought ? ", {$score}" : ', because nobody came to stop them') . '.' . ($pot > 0 ? ' ' . money_formatter($pot) . ' went to the winners.' : '') . " <a href='siege.php?night={$id}'>How it went</a>";
    foreach (['a', 'b'] as $side) {
        if ($gang[$side] > 0) {
            gang_log($gang[$side], $line);
            $won !== '' && chat_notice("g{$gang[$side]}", trim(text_from_html((string)preg_replace('~<a\\b.*?</a>~s', '', $line))), 'siege');
        }
    }
    $later[] = function () use ($paid, $won, $ground, $id, $name, $city, $best, $lost, $fought, $row, $s, $gang, $bot, $line): void {
        foreach ($paid as $uid => $p) {
            $got = trim(($p['money'] > 0 ? money_formatter($p['money']) . ' and ' : '') . ($p['exp'] > 0 ? number_format($p['exp']) . ' EXP' : ''));
            event_add($uid, ($p['side'] === $won ? 'You won ' : 'You lost ') . e($ground['name']) . '.' . ($got !== '' ? " It was worth {$got} to you." : '') . ($p['ward'] > 0 ? " You came home by way of the hospital: {$p['ward']} minutes." : '') . " <a href='siege.php?night={$id}'>How it went</a>");
            if ($fought && $p['exp'] > 0) {
                progress_add($uid, 'nights');
                living_deed($uid, 'night', 1, $ground['name']);
                heat_add($uid, 6, 'were seen in the middle of it at ' . $ground['name']);
            }
        }
        // whoever was down for it and could not come, and the president of a gang that lost it with nobody there
        $told = array_fill_keys(array_keys($s['gone'] ?? []), 'You could not be there. ');
        if (!$fought && $won !== '' && $lost !== $bot && $gang[$lost] > 0) {
            $told += [(int)$GLOBALS['db']->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$gang[$lost]], 0) => ''];
        }
        foreach (array_diff_key($told, $paid, [0 => '']) as $uid => $why) {
            event_add((int)$uid, $why . $line);
        }
        $boss = $won === '' ? 0 : ($best ?: (int)($gang[$won] > 0 ? $GLOBALS['db']->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$gang[$won]], 0) : 0));
        if ($boss > 0 && $fought && $won !== $bot) {
            wire_post('gang', $boss, "stood for {$name[$won]} the night they took {$ground['name']} from {$name[$lost]}, " . max($s['score']) . ' to ' . min($s['score']), $city);
        } elseif ($won === $bot && $gang[siege_other($bot)] > 0 && $fought) {
            $boss = (int)$GLOBALS['db']->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$gang[siege_other($bot)]], 0);
            $boss > 0 && wire_post('gang', $boss, "lost {$ground['name']} to {$name[$won]}, " . max($s['score']) . ' to ' . min($s['score']), $city);
        }
    };
}

/** Which of these people have had a purse for a night within the last MCC_SIEGE_EVERY_DAYS days, less an hour or two: [userid => true]. */
function siege_paid_lately(array $ids, int $not): array
{
    global $db;
    return $ids ? array_fill_keys(array_map('intval', array_column($db->all('SELECT DISTINCT `userid` FROM `v4_siege_men` WHERE `userid` IN (' . implode(', ', array_map('intval', $ids)) . ') AND `siege` <> ? AND `paid` > ?', [$not, time() - MCC_SIEGE_EVERY_DAYS * 86400 + 7200]), 'userid')), true) : [];
}

/** What stays: a fire where it went to and fro most, and brass for whoever kept a place from first to last. */
function siege_leave_marks(array $row, array $s, string $won, int $at, array $ground): void
{
    global $db;
    [$id, $w, $n] = [(int)$row['id'], siege_words(), date('j F Y', $at)];
    $add = function (string $place, string $kind, int $gang, string $text) use ($db, $row, $id, $at, $ground): void {
        $db->run('INSERT IGNORE INTO `v4_siege_marks` (`precinct`, `place`, `kind`, `gang`, `siege`, `at`, `until`, `text`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [(int)$row['precinct'], $place, $kind, $gang, $id, $at, $at + MCC_SIEGE_MARK_DAYS * 86400, substr($text, 0, 400)]);
        siege_tale($row, 99, $at, $kind, $kind === 'burned' ? 'Something burned: ' . $ground['places'][$place]['name'] . '.' : 'There will be brass on the wall at ' . $ground['places'][$place]['name'] . '.');
    };
    $worst = '';
    $most = 0;
    $brass = null;
    foreach ($s['book'] ?? [] as $p => $fights) {
        $turns = count(array_filter($fights, fn (array $f): bool => $f[0] === 'take')) * 2 + count(array_filter($fights, fn (array $f): bool => $f[0] === 'close'));
        if ($turns > $most && $p !== 'steps' && $p !== 'bridge' && $p !== 'church') {
            [$worst, $most] = [$p, $turns];
        }
        $kept = array_filter($fights, fn (array $f): bool => $f[1] === $won && $f[0] !== 'take');
        if (count($kept) === count($fights) && count($fights) >= 2 && ($brass === null || count($fights) > $brass[1])) {
            $who = array_count_values(array_merge(...array_column($kept, 2)));
            arsort($who);
            $brass = [$p, count($fights), array_slice(array_keys($who), 0, 2)];
        }
    }
    if ($most >= 3) {
        $list = $w['burned'][$worst] ?? $w['burned'][''];
        $add($worst, 'burned', 0, strtr($list[$id % count($list)], ['{n}' => $n]));
    }
    if ($brass !== null && (int)$row[$won] > 0 && $won !== $row['bot']) {
        $add($brass[0], 'plaque', (int)$row[$won], strtr($w['plaque'][''][$id % count($w['plaque'][''])], ['{who}' => siege_names($s, $brass[2]), '{gang}' => gang_plain($row["{$won}_name"]), '{n}' => $n]));
    }
}

/** The mob comes back for a precinct: a night called on whoever has it, for tomorrow at about the hour the last one was. A gang nobody plays in any more is not worth calling; the mob just moves in. */
function siege_mob_back(int $precinct, int $now): void
{
    global $db;
    $tell = siege_alone(fn (): ?array => $db->transaction(function () use ($db, $precinct, $now): ?array {
        $gang = (int)$db->value('SELECT `gang` FROM `v4_precincts` WHERE `id` = ?', [$precinct], 0);
        $g = $gang > 0 ? $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]) : null;
        $p = $db->row('SELECT * FROM `v4_precincts` WHERE `id` = ? FOR UPDATE', [$precinct]);
        if ($p === null || (int)$p['back_at'] === 0 || (int)$p['back_at'] > $now || (int)$p['gang'] !== $gang) {
            return null;
        }
        $held = siege_holder($precinct, $p);
        // whoever plays in it counts here, however new they are: they could win it, so they can stand for it
        if ($g === null || $db->value('SELECT 1 FROM `users` WHERE `gang` = ? AND (`user_level` = 0 OR `laston` > ?) LIMIT 1', [$gang, $now - MCC_SIEGE_AWAY]) === null) {
            $db->exec("UPDATE `v4_precincts` SET `gang` = 0, `name` = '', `back_at` = 0, `since` = ? WHERE `id` = ?", [$now, $precinct]);
            return null;
        }
        if (siege_of($gang) !== null || $db->value("SELECT 1 FROM `v4_sieges` WHERE `precinct` = ? AND `state` IN ('called', 'on') LIMIT 1", [$precinct]) !== null) {
            $db->exec('UPDATE `v4_precincts` SET `back_at` = ? WHERE `id` = ?', [$now + 2 * 86400, $precinct]);
            return null;
        }
        $hour = (int)date('G', (int)$db->value('SELECT `starts` FROM `v4_sieges` WHERE `id` = ?', [(int)$p['siege']], $now));
        $starts = (int)strtotime("tomorrow {$hour}:00", $now);
        $starts += $starts < $now + 86400 ? 86400 : 0;
        $id = $db->insert('v4_sieges', ['precinct' => $precinct, 'city' => intdiv($precinct, 10), 'a' => 0, 'b' => $gang, 'a_name' => e($held['mob']['name']), 'b_name' => $g['gangNAME'], 'bot' => 'a', 'temper' => $held['mob']['temper'], 'reason' => 'old', 'called' => $now, 'starts' => $starts, 'every' => 600,
            'next_at' => $starts, 'seed' => random_int(1, 2000000000), 'a_plan' => '{}', 'b_plan' => '{}', 'night' => '']);
        $db->exec('UPDATE `v4_precincts` SET `back_at` = 0 WHERE `id` = ?', [$precinct]);
        gang_log($gang, e($held['mob']['name']) . ' want ' . e(siege_ground($precinct)['name']) . ' back, and will come for it ' . date('l \a\t H:i', $starts) . ". <a href='siege.php?night={$id}'>The plan of it</a>");
        return [$gang, $held['mob']['name'], $starts];
    }));
    if ($tell !== null) {
        siege_tell($tell[0], 0, e($tell[1]) . ' are coming for your gang\'s streets: ' . e(siege_ground($precinct)['name']) . ', ' . date('l \a\t H:i', $tell[2]) . ". Sign on, and leave orders. <a href='siege.php'>The plan</a>");
    }
}

/** A gang is closing, inside gang_close() with it locked. A night it was in goes to the other side. Returns what the city was holding of theirs. */
function siege_fold(int $gang): int
{
    global $db;
    $back = 0;
    foreach ($db->all("SELECT * FROM `v4_sieges` WHERE `state` IN ('called', 'on') AND (`a` = ? OR `b` = ?) FOR UPDATE", [$gang, $gang]) as $row) {
        $side = siege_side($row, $gang);
        $them = (int)$row[siege_other($side)];
        $mine = $side === 'a' || (int)$row['met'] === 1 ? (int)$row['stake'] : 0;
        $theirs = $side === 'b' || (int)$row['met'] === 1 ? (int)$row['stake'] : 0;
        $on = $row['state'] === 'on';
        if ($them > 0) {
            vault_why('war');
            vault_give($them, $theirs + ($on ? $mine : 0));
            gang_log($them, e(gang_plain($row["{$side}_name"])) . ' are no more, and there will be no night over ' . e(siege_ground((int)$row['precinct'])['name']) . '.');
        }
        $back += $on && $them > 0 ? 0 : $mine;
        $db->exec("UPDATE `v4_sieges` SET `state` = 'off', `how` = 'folded', `ended` = ?, `next_at` = 0 WHERE `id` = ?", [time(), (int)$row['id']]);
    }
    $db->exec("UPDATE `v4_precincts` SET `gang` = 0, `name` = '', `back_at` = 0, `since` = ? WHERE `gang` = ?", [time(), $gang]);
    return $back;
}

/** Everything that is due. */
function siege_tick(?int $now = null): int
{
    global $db;
    $now ??= time();
    $n = 0;
    foreach ($db->all("SELECT `id` FROM `v4_sieges` WHERE `state` IN ('called', 'on') AND `next_at` <= ? ORDER BY `next_at` LIMIT 10", [$now]) as $r) {
        for ($i = 0; $i < MCC_SIEGE_ROUNDS + 2 && backstage(fn (): bool => siege_step((int)$r['id'], $now), false); $i++) {
            $n++;
        }
    }
    foreach ($db->all('SELECT `id` FROM `v4_precincts` WHERE `back_at` BETWEEN 1 AND ? LIMIT 10', [$now]) as $r) {
        backstage(fn () => siege_mob_back((int)$r['id'], $now));
    }
    siege_due();
    return $n;
}

/** The clock hangs on the skyline and says nothing. The moment it is next due is in the settings, which every page has read. */
function siege_clock(array $ir): string
{
    global $set;
    $now = time();
    if ((int)($set['engine_siege_due'] ?? PHP_INT_MAX) <= $now && !isset(city_shut()['siege']) && spy_claim('engine_siege_due', $now, $now + 60)) {
        siege_tick($now);
    }
    return '';
}
$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'siege_clock');

$GLOBALS['mcc_swift_clocks'][] = function (int $userid, int $now): array {       // swift_clock(), which is loaded after this
    global $db, $set;
    if ((int)($set['engine_siege_due'] ?? 4000000000) > $now + 7200) {           // no night anywhere within two hours, and nothing asked
        return [];
    }
    $r = $db->row("SELECT `s`.`id`, `s`.`state`, `s`.`next_at`, `s`.`precinct` FROM `v4_siege_men` AS `m` INNER JOIN `v4_sieges` AS `s` ON `s`.`id` = `m`.`siege` WHERE `m`.`userid` = ? AND `s`.`state` IN ('called', 'on') LIMIT 1", [$userid]);
    return $r === null ? [] : [['key' => 'siege', 'kind' => 'people', 'at' => (int)$r['next_at'], 'text' => $r['state'] === 'called' ? 'It begins at ' . siege_ground((int)$r['precinct'])['name'] . '.' : 'Another round is over at ' . siege_ground((int)$r['precinct'])['name'] . '.', 'url' => 'siege.php?night=' . $r['id']]];
};
