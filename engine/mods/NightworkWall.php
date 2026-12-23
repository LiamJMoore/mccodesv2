<?php
declare(strict_types=1);

/**
 * LMCodes: who wears the name. The day a working name is first heard, two dozen people go up on a wall: whoever wears it, and
 * others who were about. Every job leaves something true about the wearer, and each thing rules some of the others out.
 *
 * WHAT A CLUE MAY SAY: only what anybody could see on that person's page the day the wall went up: their portrait (hair, hat,
 * face), their name in the game, roughly their level, and whether they ran with a gang. Never anything about the account
 * behind it. The wall is written down once, so nothing on it moves if somebody changes their coat.
 *
 * Saying a name costs a stake that is lost if it is wrong, and then a day's wait. Said right, the name is finished for good.
 */
const MCC_NW_WALL = 24;                    // faces on a wall
const MCC_NW_WALL_MIN = 12;                // with fewer than this in the whole city there is nobody to hide among, and no names
const MCC_NW_STAKE = 2;                    // percent of the speaker's day, lost if they are wrong
const MCC_NW_SAY_AGAIN = 86400;            // after a wrong name
const MCC_NW_REWARD = 4;                   // percent of the speaker's day for the right name...
const MCC_NW_REWARD_AGAIN = 3 * 86400;     // ...no more often than this; and only for a name with this many jobs behind it:
const MCC_NW_REWARD_JOBS = 3;
const MCC_NW_LOOK_ENERGY = 10;             // percent of the bar, to look round a place in the city you are in
const MCC_NW_WIRE = 1;                     // percent of a day for the Agency to do it, anywhere; half for its own hunters
const MCC_NW_WIRE_AFTER = 6 * 3600;        // and only once the constables have gone home
const MCC_NW_CLEAN = 1.2;                  // percent of a day for somebody with a mop, once for each job
const MCC_NW_BANDS = [[10, 'under level 10'], [20, 'level 10 to 19'], [35, 'level 20 to 34'], [50, 'level 35 to 49'], [100000, 'level 50 or more']];

/** Two dozen people, one of them $wearer, in no order that means anything: [[id, name, look code, band, gang], ...]. */
function nw_lineup(int $wearer): array
{
    global $db;
    $now = time();
    // twelve players who are about, or all there are, and residents for the rest. The wearer is one of the twelve or one of the rest, so that the wall
    // is made up the same whoever it is. No staff: they may not wear a name, so a face known to be staff would be one the less
    $others = array_map('intval', array_column($db->all("SELECT `userid` FROM `users` AS `u` WHERE `user_level` > 0 AND `level` >= ? AND `laston` > ? AND `userid` <> ? AND `fedjail` = 0 AND NOT EXISTS (SELECT 1 FROM `users_roles` AS `r` WHERE `r`.`userid` = `u`.`userid` AND `r`.`staff_role` > 0)
        ORDER BY RAND() LIMIT 12", [MCC_NW_LEVEL, $now - 7 * 86400, $wearer]), 'userid'));
    $player = (int)$db->value('SELECT `user_level` FROM `users` WHERE `userid` = ?', [$wearer], 0) > 0 ? 1 : 0;
    $others = array_slice($others, 0, 12 - $player);
    $rest = array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 AND `userid` <> ? ORDER BY RAND() LIMIT ' . (MCC_NW_WALL - 1 - count($others)), [$wearer]), 'userid');
    $ids = [$wearer, ...$others, ...array_map('intval', $rest)];
    if (count($ids) < MCC_NW_WALL) {                     // a small town: the characters everybody knows make up the number
        $ids = [...$ids, ...array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `user_level` = 0 AND `userid` NOT IN (' . implode(',', $ids) . ') ORDER BY RAND() LIMIT ' . (MCC_NW_WALL - count($ids))), 'userid'))];
    }
    looks_prime($ids);
    $rows = array_column($db->all('SELECT `userid`, `username`, `level`, `gang` FROM `users` WHERE `userid` IN (' . implode(',', $ids) . ')'), null, 'userid');
    shuffle($ids);
    $out = [];
    foreach ($ids as $id) {
        if (isset($rows[$id])) {
            $r = $rows[$id];
            $out[] = [$id, mb_convert_encoding((string)$r['username'], 'UTF-8', 'ISO-8859-1'), person_encode(look_of($id)), nw_band((int)$r['level']), (int)$r['gang'] > 0 ? 1 : 0];
        }
    }
    return $out;
}

function nw_band(int $level): int
{
    foreach (MCC_NW_BANDS as $i => [$under]) {
        if ($level < $under) {
            return $i;
        }
    }
    return count(MCC_NW_BANDS) - 1;
}

/** Somebody on the wall: ['id', 'name' (as the database has it), 'look', 'band', 'gang']. */
function nw_face(array $p): array
{
    return ['id' => (int)$p[0], 'name' => mb_convert_encoding((string)$p[1], 'ISO-8859-1', 'UTF-8'), 'look' => person_decode((string)$p[2]), 'band' => (int)$p[3], 'gang' => (int)$p[4]];
}

/** The letters of a name, without the word that marks a resident. */
function nw_letters(string $name): string
{
    return preg_replace('/[^A-Z]/', '', strtoupper(resident_plain(html_entity_decode($name, ENT_QUOTES, 'ISO-8859-1'))));
}

/** What a clue of this kind says about somebody, as a short word; '' when it would say nothing. 'letter' has as many answers as there are letters. */
function nw_says(string $kind, array $face): string
{
    $look = $face['look'];
    return match ($kind) {
        'half' => ($l = nw_letters($face['name'])) === '' ? '' : ($l[0] <= 'L' ? 'first' : 'last'),
        'band' => (string)$face['band'],
        'gang' => (string)$face['gang'],
        'tint' => $look['hair'] === 'bald' ? 'none' : (['jet' => 'black', 'dark' => 'dark', 'brown' => 'dark', 'chestnut' => 'dark', 'auburn' => 'red', 'copper' => 'red', 'wine' => 'red', 'honey' => 'fair', 'blond' => 'fair', 'platinum' => 'fair', 'steel' => 'grey', 'white' => 'grey', 'ink' => 'blue'][$look['tint']] ?? ''),
        'hat' => ($look['wear']['hat'] ?? '') === '' ? 'none' : 'worn',
        'face' => !in_array($look['specs'], ['none', 'patch'], true) ? 'glass' : (!in_array($look['beard'], ['none', 'stubble'], true) ? 'beard' : ($look['scar'] !== 'none' ? 'scar' : 'bare')),
        default => '',
    };
}

/** Does this clue fit this face? */
function nw_fits(string $kind, string $val, array $face): bool
{
    return $kind === 'letter' ? str_contains(nw_letters($face['name']), $val) : nw_says($kind, $face) === $val;
}

/** A clue in words, ready for the page. */
function nw_clue_words(string $kind, string $val): string
{
    return match ($kind) {
        'letter' => "A laundry mark, half burned off. One letter is left: <b>{$val}</b>. It is somewhere in their name.",
        'half' => 'A cloakroom ticket from the ' . ($val === 'first' ? 'left-hand rail: names that begin with <b>A to L</b>.' : 'right-hand rail: names that begin with <b>M to Z</b>.'),
        'band' => 'The barman has the measure of people. He says <b>' . (MCC_NW_BANDS[(int)$val][1] ?? '') . '</b>.',
        'gang' => $val === '1' ? 'Somebody waited in a car with the engine running. This one <b>runs with a gang</b>.' : 'Nobody waited for them, and nobody ever does. They belong to <b>no gang</b>.',
        'tint' => ['none' => 'A comb on the floor, never used. There is <b>no hair</b> on that head.', 'black' => 'A hair on the sill. <b>Black</b>.', 'dark' => 'A hair on the sill. <b>Brown</b>, near enough.', 'red' => 'A hair on the sill. <b>Red</b>.', 'fair' => 'A hair on the sill. <b>Fair</b>.', 'grey' => 'A hair on the sill. <b>Grey or white</b>.', 'blue' => 'A hair on the sill. <b>Blue</b>, of all things.'][$val] ?? '',
        'hat' => $val === 'worn' ? 'A ring in the dust where a brim lay. They <b>wear a hat</b>.' : 'Rain on the floor, and in the hair, says the porter. <b>No hat</b>.',
        'face' => ['glass' => 'A chip of ground glass. They <b>wear glasses</b>.', 'beard' => 'The porter saw a chin, or rather did not: <b>a beard or a moustache</b>.', 'scar' => 'The porter saw a face he will know again. <b>A scar</b>.', 'bare' => 'The porter saw a face with <b>nothing on it</b>: no glasses, no beard, no scar.'][$val] ?? '',
        default => '',
    };
}

/**
 * Leave $n things behind for a job. What gets left is what that way of going about it tends to give away, then whatever has not been left yet.
 * Always true, never the same thing twice under one name. Returns the ids. For use inside a transaction.
 */
function nw_leave(array $name, int $job, int $n, string $way, int $at): array
{
    global $db;
    $faces = array_map('nw_face', $name['lineup']);
    $me = array_values(array_filter($faces, fn (array $f): bool => $f['id'] === $name['userid']))[0] ?? null;
    if ($me === null || $n < 1) {
        return [];
    }
    $had = [];
    foreach ($db->all('SELECT `kind`, `val` FROM `v4_nw_clues` WHERE `name_id` = ?', [$name['id']]) as $c) {
        $had["{$c['kind']}:{$c['val']}"] = true;
    }
    $first = MCC_NW_WAYS[$way][4] ?? [];
    $kinds = ['tint', 'hat', 'face', 'band', 'gang', 'half', 'letter'];
    shuffle($kinds);
    $kinds = [...$first, ...array_diff($kinds, $first)];
    $could = [];
    foreach ($kinds as $kind) {
        if ($kind !== 'letter') {
            $v = nw_says($kind, $me);
            $v !== '' && !isset($had["{$kind}:{$v}"]) && $could[] = [$kind, $v];
            continue;
        }
        $letters = array_unique(str_split(nw_letters($me['name']) ?: 'E'));
        shuffle($letters);
        // the most telling letters last a long time: the first to turn up are the ones that a good many others share
        usort($letters, fn (string $a, string $b): int => abs(10 - count(array_filter($faces, fn (array $f): bool => nw_fits('letter', $a, $f)))) <=> abs(10 - count(array_filter($faces, fn (array $f): bool => nw_fits('letter', $b, $f)))));
        foreach ($letters as $i => $l) {
            if (!isset($had["letter:{$l}"]) && nw_letters($me['name']) !== '') {
                $could[] = ['letter', $l, $i];
            }
        }
    }
    $ids = [];
    $used = [];
    foreach ($could as [$kind, $val]) {
        if (count($ids) >= $n) {
            break;
        }
        if (isset($used[$kind]) && count(array_unique(array_column($could, 0))) > count($used)) {
            continue;                                      // one of each before two of any
        }
        $used[$kind] = true;
        $ids[] = $db->insert('v4_nw_clues', ['name_id' => $name['id'], 'job' => $job, 'kind' => $kind, 'val' => $val, 'at' => $at]);
    }
    return $ids;
}

/** What this player has found out about a name, oldest first. */
function nw_found(int $userid, int $name_id): array
{
    global $db;
    return $db->all('SELECT `c`.`id`, `c`.`job`, `c`.`kind`, `c`.`val`, `f`.`at` FROM `v4_nw_found` AS `f` INNER JOIN `v4_nw_clues` AS `c` ON `c`.`id` = `f`.`clue` WHERE `f`.`userid` = ? AND `c`.`name_id` = ? ORDER BY `f`.`at`, `c`.`id`', [$userid, $name_id]);
}

/** Look round the place where a job was done, or have the Agency do it. The clue, or why not. */
function nw_search(int $userid, int $job, bool $wire): array|string
{
    global $db;
    $rank = $wire ? hunter_rank($userid) : 0;
    return $db->transaction(function () use ($db, $userid, $job, $wire, $rank): array|string {
        $now = time();
        $u = $db->row('SELECT `level`, `location`, `maxenergy`, `hospital`, `jail` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $j = $db->row("SELECT `j`.`id`, `j`.`city`, `j`.`ended`, `j`.`killer`, `n`.`state` FROM `v4_nw_jobs` AS `j` INNER JOIN `v4_nw_names` AS `n` ON `n`.`id` = `j`.`name_id` WHERE `j`.`id` = ? AND `j`.`state` IN ('done', 'spared', 'lost')", [$job]);
        if ($j === null || $j['state'] !== 'on') {
            return 'There is nothing to look for any more.';
        }
        if ((int)$j['killer'] === $userid) {
            return 'You know what you left there.';
        }
        $clue = $db->row('SELECT `c`.`id`, `c`.`kind`, `c`.`val` FROM `v4_nw_clues` AS `c` WHERE `c`.`job` = ? AND `c`.`gone` = 0 AND NOT EXISTS (SELECT 1 FROM `v4_nw_found` AS `f` WHERE `f`.`clue` = `c`.`id` AND `f`.`userid` = ?) ORDER BY `c`.`id` LIMIT 1', [$job, $userid]);
        if ($clue === null) {
            return 'Nothing there that you do not have.';
        }
        if ($wire) {
            if ((int)$j['ended'] > $now - MCC_NW_WIRE_AFTER) {
                return 'The Agency does not go in while the constables are still there.';
            }
            if (!wallet_take($userid, 'money', nw_wire_price((int)$u['level'], $rank))) {
                return 'The Agency wants paying first.';
            }
        } else {
            if ((int)$u['hospital'] > 0 || (int)$u['jail'] > 0) {
                return 'Not from where you are.';
            }
            if ((int)$u['location'] !== (int)$j['city']) {
                return 'That was in ' . e(city_name((int)$j['city'])) . '. You are not there.';
            }
            if (!bar_spend($userid, 'energy', max(1, (int)ceil((int)$u['maxenergy'] * MCC_NW_LOOK_ENERGY / 100)))) {
                return 'You are too tired to go through anybody\'s dustbin.';
            }
        }
        $db->exec('INSERT IGNORE INTO `v4_nw_found` (`clue`, `userid`, `at`) VALUES (?, ?, ?)', [(int)$clue['id'], $userid, $now]);
        return $clue;
    });
}

function nw_wire_price(int $level, int $rank): int
{
    return nw_price($level, $rank >= 1 ? MCC_NW_WIRE / 2 : MCC_NW_WIRE);
}

/** Somebody with a mop. One thing that nobody has found yet goes, from the last job. */
function nw_clean(int $userid): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $userid): ?string {
        $u = $db->row('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $me = nw_me($userid, true);
        $j = nw_job($db->row("SELECT * FROM `v4_nw_jobs` WHERE `name_id` = ? AND `killer` = ? AND `state` IN ('done', 'spared', 'lost') AND `ended` > ? ORDER BY `ended` DESC, `id` DESC LIMIT 1 FOR UPDATE", [$me['name_id'], $userid, time() - 86400]));
        if ($j === null || !empty($j['study']['mop'])) {
            return 'There is nothing for them to do.';
        }
        $clue = (int)$db->value('SELECT `c`.`id` FROM `v4_nw_clues` AS `c` WHERE `c`.`job` = ? AND `c`.`gone` = 0 AND NOT EXISTS (SELECT 1 FROM `v4_nw_found` AS `f` WHERE `f`.`clue` = `c`.`id`) LIMIT 1', [$j['id']], 0);
        if ($clue === 0) {
            return 'Too late. Whatever was there, somebody has it.';
        }
        if (!wallet_take($userid, 'money', nw_price((int)$u['level'], MCC_NW_CLEAN))) {
            return 'They want paying first.';
        }
        $db->exec('UPDATE `v4_nw_clues` SET `gone` = 1 WHERE `id` = ?', [$clue]);
        $j['study']['mop'] = 1;
        nw_save($j['id'], ['study' => $j['study']]);
        return null;
    });
}

/** Say whose name it is. ['right' => bool, 'who' => id, 'paid' => money], or why not. */
function nw_say(int $userid, int $name_id, int $who): array|string
{
    global $db;
    $name = nw_name($name_id);
    if ($name === null || $name['state'] !== 'on') {
        return 'Everybody knows already.';
    }
    if ($name['userid'] === $userid) {
        return 'You could. But why would you?';
    }
    if (!in_array($who, array_map(fn (array $p): int => (int)$p[0], $name['lineup']), true) || $who === $userid) {
        return 'Point at somebody on the wall.';
    }
    $right = $who === $name['userid'];
    $clean = $right && ($name['resident'] === 1 || nw_strangers($userid, $name['userid']));       // no reward between accounts that may share a hand, and no word about why
    $clients = [];
    $r = $db->transaction(function () use ($db, $userid, $name_id, $name, $who, $right, $clean, &$clients): array|string {
        $clients = [];
        $now = time();
        $open = $right ? $db->all("SELECT `id`, `client` FROM `v4_nw_jobs` WHERE `name_id` = ? AND `state` IN ('work', 'bout', 'choose')", [$name_id]) : [];
        $ids = array_values(array_unique([$userid, $name['userid'], ...array_filter(array_map('intval', array_column($open, 'client')))]));
        sort($ids);
        $rows = array_column($db->all('SELECT `userid`, `level` FROM `users` WHERE `userid` IN (' . implode(',', $ids) . ') ORDER BY `userid` FOR UPDATE'), null, 'userid');
        $me = nw_me($userid, true);
        if ($me['say_at'] > $now) {
            return 'You were wrong lately. Nobody is listening yet.';
        }
        $n = nw_name($name_id, true);
        if ($n['state'] !== 'on') {
            return 'Somebody was quicker. Everybody knows already.';
        }
        $stake = nw_price((int)$rows[$userid]['level'], MCC_NW_STAKE);
        if (!wallet_take($userid, 'money', $stake)) {
            return 'Nobody listens to that for nothing. You need ' . money_formatter($stake) . ' on you.';
        }
        $db->insert('v4_nw_said', ['name_id' => $name_id, 'userid' => $userid, 'who' => $who, 'right' => (int)$right, 'at' => $now]);
        if (!$right) {
            $db->exec('UPDATE `v4_nw_players` SET `say_at` = ? WHERE `userid` = ?', [$now + MCC_NW_SAY_AGAIN, $userid]);
            return ['right' => false, 'who' => $who, 'paid' => 0, 'stake' => $stake];
        }
        $paid = $stake;
        if ($clean && $n['jobs'] >= MCC_NW_REWARD_JOBS && $me['paid_at'] <= $now) {
            $paid += nw_price((int)$rows[$userid]['level'], MCC_NW_REWARD);
            $db->exec('UPDATE `v4_nw_players` SET `paid_at` = ? WHERE `userid` = ?', [$now + MCC_NW_REWARD_AGAIN, $userid]);
        }
        wallet_give($userid, 'money', $paid);
        $db->exec("UPDATE `v4_nw_names` SET `state` = 'out', `out_at` = ?, `out_by` = ? WHERE `id` = ?", [$now, $userid, $name_id]);
        $db->exec('UPDATE `v4_nw_players` SET `name_id` = 0, `name_at` = ? WHERE `userid` = ? AND `name_id` = ?', [$now + MCC_NW_NEW_NAME, $name['userid'], $name_id]);
        foreach ($open as $o) {
            $j = nw_job($db->row("SELECT * FROM `v4_nw_jobs` WHERE `id` = ? AND `state` IN ('work', 'bout', 'choose') FOR UPDATE", [(int)$o['id']]));
            if ($j !== null) {
                nw_off($j);
                $j['client'] > 0 && $clients[] = $j;
            }
        }
        return ['right' => true, 'who' => $who, 'paid' => $paid - $stake, 'stake' => $stake, 'clean' => $clean];
    });
    if (is_string($r)) {
        return $r;
    }
    $names = array_column($db->all('SELECT `userid`, `username`, `user_level` FROM `users` WHERE `userid` IN (?, ?)', [$userid, $who]), null, 'userid');
    $me = e((string)($names[$userid]['username'] ?? 'Somebody'));
    $them = (string)($names[$who]['username'] ?? 'somebody');
    $real = (int)($names[$who]['user_level'] ?? 0) > 0;
    if (!$right) {
        $real && event_add($who, "{$me} stood up in a full bar and said you are " . e($name['name']) . ". You are not. They paid for the round. <a href='nightwork.php?n={$name_id}'>The wall</a>");
        return $r;
    }
    wire_post('crime', 0, "{$name['name']} has a face. It is " . resident_plain($them) . ', said ' . ($names[$userid]['username'] ?? 'somebody') . ', in front of everybody', 0);
    if ($r['clean']) {                                          // somebody on your own address is no catch: no money, and no medal
        progress_add($userid, 'unmasked');
    }
    if ($real) {
        event_add($who, "{$me} said your name out loud, and they had it right. " . e($name['name']) . " is finished. <a href='nightwork.php?n={$name_id}'>See how it looked</a>");
        heat_add($who, 15, 'were unmasked');
    }
    foreach ($clients as $j) {
        event_add($j['client'], e($name['name']) . ' has been unmasked before the job was done. Your ' . money_formatter($j['held']) . ' is back, less the fee.');
    }
    return $r;
}
