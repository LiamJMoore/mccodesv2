<?php
declare(strict_types=1);

/**
 * LMCodes: the eight legends (words in ArmsText.php). There is one of each in the whole game, so somebody has it or nobody does.
 *
 * THE TRAIL. Five steps, one trail at a time. A step is a counter the game keeps anyway (engine/Progress.php), a trip to
 * another city, or a choice; what is chosen half way comes back days later, for good or ill. Between steps there is a wait
 * of a few hours for word to come in. At the end of it the player may claim: if the thing is loose in the city it is theirs.
 *
 * A CLAIM on somebody who holds it is fair whatever their levels are and whoever is awake. The challenger lays down five
 * moves, face down. The holder has a day to lay down theirs, or has done so long ago and need do nothing. They are turned
 * over together, move against move: each of the four beats one, loses to one, and draws with the rest, which are the same
 * answers that work in a fight. More won than lost takes it; level stays with the holder. Somebody who never laid a hand
 * has one drawn for them. Over all hands the holder keeps it about six times in ten. Afterwards both hands are public, and
 * the holder has three days' peace. One player holds one legend at most, and loses it by staying away for two weeks.
 *
 * It is worth a name and one odd rule, never strength (arms_curve), so there is nothing here that a rich or an early
 * player can lock away from the rest. It cannot be given, sold, or passed to a friend without that friend walking the trail.
 *
 * Clockwork: `settings`.engine_arms_due says when something is next due. It is read on every page with the other
 * settings, so a quiet page costs nothing; the first page after that moment runs arms_tick(), whoever it belongs to.
 */

/** The five moves laid down against each other: 1 for each the first wins, -1 for each it loses, in order. */
function legend_compare(string $mine, string $theirs): array
{
    $out = [];
    for ($i = 0; $i < 5; $i++) {
        $out[] = MCC_ARMS_HAND[$mine[$i]][1] === $theirs[$i] ? 1 : (MCC_ARMS_HAND[$theirs[$i]][1] === $mine[$i] ? -1 : 0);
    }
    return $out;
}

function legend_hand_ok(string $hand): bool
{
    return preg_match('/^[shag]{5}$/D', $hand) === 1;
}

function legend_hand_drawn(): string
{
    $out = '';
    for ($i = 0; $i < 5; $i++) {
        $out .= array_keys(MCC_ARMS_HAND)[random_int(0, 3)];
    }
    return $out;
}

const MCC_ARMS_STAKED = 'a stake at the table';           // what the ledger calls it

/** What was staked on a claim, from the ledger: a player's level can have changed since. */
function legend_staked(array $claim, int $level): int
{
    global $db;
    return -(int)$db->value("SELECT `delta` FROM `v3_ledger` WHERE `userid` = ? AND `wallet` = 'money' AND `note` = ? AND `at` >= ? ORDER BY `id` DESC LIMIT 1", [$claim['userid'], MCC_ARMS_STAKED, $claim['made']], -legend_stake($level));
}

function legend_stake(int $level): int
{
    return (int)round(phone_day($level) * MCC_ARMS_STAKE / 100 / 5) * 5;
}

/** All eight, with who holds each and the claim that is open on it: [key => row]. */
function legends_all(): array
{
    global $db;
    $out = array_fill_keys(array_keys(MCC_ARMS_LEGENDS), null);
    foreach ($db->all("SELECT `l`.*, `u`.`username`, `u`.`level`, `c`.`id` AS `claim`, `c`.`userid` AS `claimant`, `c`.`due`, `c`.`made`, `k`.`username` AS `claimant_name` FROM `v4_arms_legends` AS `l` LEFT JOIN `users` AS `u` ON `u`.`userid` = `l`.`holder`
                       LEFT JOIN `v4_arms_claims` AS `c` ON `c`.`legend` = `l`.`legend` AND `c`.`state` = 'open' LEFT JOIN `users` AS `k` ON `k`.`userid` = `c`.`userid`") as $r) {
        if (isset(MCC_ARMS_LEGENDS[$r['legend']])) {
            $out[$r['legend']] = ['holder' => (int)$r['holder'], 'safe' => (int)$r['safe'], 'piece' => (int)$r['piece'], 'since' => (int)$r['since'], 'claim' => (int)$r['claim'], 'claimant' => (int)$r['claimant'], 'due' => (int)$r['due']] + $r;
        }
    }
    return array_filter($out);
}

/** The trail a player is on, with numbers as numbers, or null. */
function legend_trail(int $userid, bool $lock = false): ?array
{
    global $db;
    $t = $db->row('SELECT * FROM `v4_arms_trails` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]);
    if ($t === null || !isset(MCC_ARMS_LEGENDS[$t['legend']])) {
        return null;
    }
    foreach (['step', 'target', 'progress', 'city', 'opens', 'debt_at', 'rest'] as $k) {
        $t[$k] = (int)$t[$k];
    }
    return $t;
}

/** The clock must look again no later than this. */
function arms_due(int $at): void
{
    global $db;
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_arms_due' AND CAST(`conf_value` AS UNSIGNED) > ?", [(string)$at, $at]);
}

/** Put a player at a step. The row is theirs and locked. Words come in after a wait, unless $now. */
function legend_step(int $userid, string $legend, int $step, bool $now, array $also = []): void
{
    global $db;
    [, , $stat, $n] = MCC_ARMS_LEGENDS[$legend]['steps'][$step - 1];
    $opens = $now ? time() : time() + random_int(MCC_ARMS_WORD[0] * 3600, MCC_ARMS_WORD[1] * 3600);
    $city = 0;
    if ($stat === 'city') {
        $me = $db->row('SELECT `location`, `level` FROM `users` WHERE `userid` = ?', [$userid]);
        $others = array_column($db->all('SELECT `cityid` FROM `cities` WHERE `cityid` <> ? AND `cityminlevel` <= ? ORDER BY `cityid`', [(int)$me['location'], (int)$me['level']]), 'cityid');
        $city = (int)($others ? $others[random_int(0, count($others) - 1)] : $me['location']);
        $n = 1;
    }
    $set = ['step' => $step, 'stat' => $stat, 'target' => $n, 'progress' => 0, 'city' => $city, 'opens' => $opens, 'told' => $now ? 1 : 0] + $also;
    $db->exec('UPDATE `v4_arms_trails` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `userid` = ?', [...array_values($set), $userid]);
    if (!$now) {
        arms_due($opens);
    }
}

/** Set out after a legend. Any other trail is dropped. */
function legend_follow(int $userid, string $legend): ?string
{
    if (!isset(MCC_ARMS_LEGENDS[$legend])) {
        return 'Nobody has heard of that one.';
    }
    return arms_do($userid, function () use ($userid, $legend): ?string {
        global $db;
        if ((int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$userid]) < MCC_ARMS_LEGEND_FROM[0] || arms_smith($userid)['regard'] < MCC_ARMS_LEGEND_FROM[1]) {
            return 'Grist changes the subject. She does not talk about those to just anybody.';
        }
        if ($db->value('SELECT `legend` FROM `v4_arms_legends` WHERE `holder` = ? LIMIT 1', [$userid]) !== null) {
            return 'You have one already. One is what a person gets.';
        }
        if ($db->value("SELECT `id` FROM `v4_arms_claims` WHERE `userid` = ? AND `state` = 'open' LIMIT 1", [$userid]) !== null) {
            return 'You have a claim lying on the table. See that through first.';
        }
        $t = legend_trail($userid, true);
        if ($t !== null && $t['legend'] === $legend) {
            return 'You are on that trail already.';
        }
        $rest = $t['rest'] ?? 0;                          // a claim lost is not wiped out by looking the other way
        $db->exec('DELETE FROM `v4_arms_trails` WHERE `userid` = ?', [$userid]);
        $db->insert('v4_arms_trails', ['userid' => $userid, 'legend' => $legend, 'rest' => $rest]);
        legend_step($userid, $legend, 1, true);
        return null;
    });
}

/** Something the game counts has been counted: it may be what a trail is waiting for. One small query, and only for the counters that trails use. */
function legend_count(int $userid, string $stat, int $added, int $total): void
{
    global $db;
    if (!in_array($stat, ['fights_won', 'encounters', 'crimes', 'gym', 'shop_buy'], true)) {
        return;
    }
    $now = time();
    if ($db->exec("UPDATE `v4_arms_trails` SET `progress` = LEAST(`target`, `progress` + ?) WHERE `userid` = ? AND `stat` = ? AND `state` = 'on' AND `opens` <= ? AND `progress` < `target`", [$added, $userid, $stat, $now]) !== 1) {
        return;
    }
    $t = legend_trail($userid);
    if ($t !== null && $t['progress'] >= $t['target']) {
        event_add($userid, "You have done what the trail of <b>" . e(MCC_ARMS_LEGENDS[$t['legend']]['name']) . "</b> asked for. <a href='arms.php?tab=legends'>Tell Grist</a>");
    }
}

/** Choose how to go about the step that is a choice. */
function legend_choose(int $userid, string $way): ?string
{
    return arms_do($userid, function () use ($userid, $way): ?string {
        global $db;
        $t = legend_trail($userid, true);
        if ($t === null || $t['state'] !== 'on' || $t['stat'] !== 'fork' || $t['opens'] > time() || !in_array($way, ['a', 'b'], true)) {
            return 'There is nothing to choose.';
        }
        [, $stat, $n] = MCC_ARMS_LEGENDS[$t['legend']]['steps'][$t['step'] - 1][$way === 'a' ? 5 : 6];
        $db->exec('UPDATE `v4_arms_trails` SET `way` = ?, `stat` = ?, `target` = ?, `progress` = 0 WHERE `userid` = ?', [$way, $stat, $n, $userid]);
        return null;
    });
}

/**
 * Go on to the next step. $step is the one the player had in front of them, so the same press sent twice moves them once.
 * $said is set to what they are told. For a step that is a trip, being in that city is what does it.
 */
function legend_go_on(int $userid, int $step, string &$said = ''): ?string
{
    return arms_do($userid, function () use ($userid, $step, &$said): ?string {
        global $db;
        $t = legend_trail($userid, true);
        if ($t === null || $t['state'] !== 'on' || $t['step'] !== $step || $t['opens'] > time()) {
            return 'That is not where the trail is.';
        }
        if ($t['stat'] === 'city') {
            if ((int)$db->value('SELECT `location` FROM `users` WHERE `userid` = ?', [$userid]) !== $t['city']) {
                return 'You would have to be in ' . city_name($t['city']) . ' for that.';
            }
        } elseif ($t['stat'] === 'fork' || $t['progress'] < $t['target']) {
            return 'Not yet. She knows, somehow. She always knows.';
        }
        $s = MCC_ARMS_LEGENDS[$t['legend']]['steps'][$step - 1];
        $chose = $s[2] === 'fork';
        $said = $chose ? $s[$t['way'] === 'b' ? 6 : 5][3] : $s[4];
        if ($step >= count(MCC_ARMS_LEGENDS[$t['legend']]['steps'])) {
            $db->exec("UPDATE `v4_arms_trails` SET `state` = 'ready', `stat` = '' WHERE `userid` = ?", [$userid]);
        } else {
            // leaning on somebody gets the next word at once, and is remembered; being decent takes the usual while, and is remembered too
            $debt = $chose ? time() + random_int(MCC_ARMS_DEBT[0] * 86400, MCC_ARMS_DEBT[1] * 86400) : 0;
            legend_step($userid, $t['legend'], $step + 1, $chose && $t['way'] === 'b', $chose ? ['debt' => $t['way'], 'debt_at' => $debt] : []);
            if ($chose) {
                arms_due($debt);
            }
        }
        arms_smith_set($userid, [], MCC_ARMS_REGARD['step']);
        return null;
    });
}

/** Who holds a legend, without a lock: what a claim needs to know before it can lock the right players. */
function legend_holder(string $legend): int
{
    global $db;
    return (int)$db->value('SELECT `holder` FROM `v4_arms_legends` WHERE `legend` = ?', [$legend], 0);
}

/** Give a legend to somebody. Both players and its row are locked. */
function legend_hand_over(array $l, int $to, int $from, string $what): ?string
{
    global $db;
    $now = time();
    $d = MCC_ARMS_LEGENDS[$l['legend']];
    $id = (int)$l['piece'];
    $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$to]);
    $base = legend_base($l['legend'], $level);
    if ($base === 0) {
        return 'There is nothing in this city it could be mistaken for. Staff would have to put some weapons in the shops.';
    }
    if ($id === 0) {
        $id = $db->insert('v4_arms', ['item' => $base, 'owner' => $to, 'quality' => 100, 'maker' => 'none', 'cond' => 100, 'legend' => $l['legend'], 'past' => $d['tale'], 'born' => $now]);
    } else {
        $slot = (string)$db->value('SELECT `place` FROM `v4_arms` WHERE `id` = ? FOR UPDATE', [$id]);
        if ($from > 0 && in_array($slot, MCC_ARMS_SLOTS, true)) {
            $db->exec("UPDATE `users` SET `{$slot}` = 0 WHERE `userid` = ?", [$from]);
        }
        $db->exec("UPDATE `v4_arms` SET `item` = ?, `owner` = ?, `place` = 'bag', `spot` = 0, `cond` = 100, `owners` = `owners` + 1, " . arms_age_sql('bag') . ' WHERE `id` = ?', [$base, $to, $id]);
    }
    $db->exec("UPDATE `v4_arms_legends` SET `piece` = ?, `holder` = ?, `since` = ?, `safe` = ?, `hand` = '' WHERE `legend` = ?", [$id, $to, $now, $now + MCC_ARMS_SAFE, $l['legend']]);
    $db->exec("UPDATE `v4_arms_trails` SET `state` = 'held' WHERE `userid` = ? AND `legend` = ?", [$to, $l['legend']]);
    arms_past($id, $what, $to, $from);
    return null;
}

/** The ordinary thing a legend counts as wherever the game asks what somebody is wearing: the nearest to what its holder's level carries. */
function legend_base(string $legend, int $level): int
{
    global $db;
    $side = MCC_ARMS_LEGENDS[$legend]['side'];
    $col = $side === 'weapon' ? 'weapon' : 'armor';
    return (int)$db->value("SELECT `itmid` FROM `items` WHERE `{$col}` > 0 ORDER BY ABS(`{$col}` - ?), `itmid` LIMIT 1", [arms_curve($level, $side)], 0);
}

/**
 * Claim a legend at the end of its trail. If nobody has it, it is the player's there and then, and $got is true. If
 * somebody has, $hand (five of s, h, a, g) goes on the table with the stake.
 */
function legend_claim(int $userid, string $legend, string $hand, bool &$got = false): ?string
{
    if (!isset(MCC_ARMS_LEGENDS[$legend])) {
        return 'Nobody has heard of that one.';
    }
    $seen = legend_holder($legend);
    return arms_do($userid, function () use ($userid, $legend, $hand, $seen, &$got): ?string {
        global $db;
        $t = legend_trail($userid, true);
        if ($t === null || $t['legend'] !== $legend || $t['state'] !== 'ready') {
            return $seen === $userid ? 'It is yours already.' : 'You have not come to the end of that trail.';
        }
        $l = $db->row('SELECT * FROM `v4_arms_legends` WHERE `legend` = ? FOR UPDATE', [$legend]);
        $holder = (int)$l['holder'];
        if ($holder !== $seen) {
            return 'Somebody got there while you were getting your coat on. Look again.';
        }
        if ($db->value('SELECT 1 FROM `v4_arms_legends` WHERE `holder` = ? LIMIT 1', [$userid]) !== null) {
            return 'You have one already. One is what a person gets.';
        }
        $now = time();
        if ($holder === 0) {
            $why = legend_hand_over($l, $userid, 0, 'claimed');
            $got = $why === null;
            if ($got) {
                wire_post('event', $userid, 'has found ' . MCC_ARMS_LEGENDS[$legend]['name'] . '. There is only one');
            }
            return $why;
        }
        if ($t['rest'] > $now) {
            return 'You have had your turn for this week. Let them sleep.';
        }
        if (rock_safe($holder)) {
            return rock_no($userid);
        }
        if ((int)$l['safe'] > $now) {
            return 'They are to be left in peace for now. Those are the rules, and she wrote them.';
        }
        if ($db->value("SELECT `id` FROM `v4_arms_claims` WHERE `state` = 'open' AND (`legend` = ? OR `userid` = ?) LIMIT 1 FOR UPDATE", [$legend, $userid]) !== null) {
            return 'There is a claim on the table already.';
        }
        if (!legend_hand_ok($hand)) {
            return 'Lay down five moves.';
        }
        $me = $db->row('SELECT `username`, `level` FROM `users` WHERE `userid` = ?', [$userid]);
        $stake = legend_stake((int)$me['level']);
        if (!trade_money($userid, -$stake, MCC_ARMS_STAKED)) {
            return 'Grist wants ' . money_formatter($stake) . ' to hold the stakes, and you do not have it on you.';
        }
        $db->insert('v4_arms_claims', ['legend' => $legend, 'userid' => $userid, 'holder' => $holder, 'hand' => $hand, 'made' => $now, 'due' => $now + MCC_ARMS_DUE]);
        event_add($holder, "<a href='viewuser.php?u={$userid}'>" . e($me['username']) . '</a> has laid a claim to <b>' . e(MCC_ARMS_LEGENDS[$legend]['name']) . '</b>. ' . (legend_hand_ok((string)$l['hand']) ? 'The hand you left with Grist will answer tomorrow, unless you change it.' : 'You have a day to answer.') . " <a href='arms.php?tab=legends'>To the table</a>");
        arms_due($now + MCC_ARMS_DUE);
        return null;
    }, ...array_filter([$seen], fn (int $id): bool => $id !== $userid && $id > 0));
}

/** The holder lays down a hand, against a claim or against the day there is one. With $now, a claim that is open is settled at once: its number goes in $claim. */
function legend_answer(int $userid, string $hand, bool $now, int &$claim = 0): ?string
{
    $claim = 0;
    return arms_do($userid, function () use ($userid, $hand, $now, &$claim): ?string {
        global $db;
        $l = $db->row('SELECT * FROM `v4_arms_legends` WHERE `holder` = ? LIMIT 1 FOR UPDATE', [$userid]);
        if ($l === null) {
            return 'You hold nothing anybody would want.';
        }
        if (!legend_hand_ok($hand)) {
            return 'Lay down five moves.';
        }
        $db->exec('UPDATE `v4_arms_legends` SET `hand` = ? WHERE `legend` = ?', [$hand, $l['legend']]);
        $claim = $now ? (int)$db->value("SELECT `id` FROM `v4_arms_claims` WHERE `legend` = ? AND `state` = 'open' LIMIT 1", [$l['legend']], 0) : 0;
        return null;
    });
}

/** Turn the hands over. A claim is settled once, whoever asks: when its day is up, or before that if the holder says so ($by). Returns its state. */
function legend_settle(int $id, int $by = 0): string
{
    global $db;
    $c = $db->row('SELECT * FROM `v4_arms_claims` WHERE `id` = ?', [$id]);
    if ($c === null || $c['state'] !== 'open') {
        return (string)($c['state'] ?? '');
    }
    $state = 'open';
    $db->transaction(function () use ($db, $c, $id, $by, &$state): void {
        [$them, $holder] = [(int)$c['userid'], (int)$c['holder']];
        players_lock($them, $holder);
        $l = $db->row('SELECT * FROM `v4_arms_legends` WHERE `legend` = ? FOR UPDATE', [$c['legend']]);
        $now = $db->row('SELECT `state`, `due` FROM `v4_arms_claims` WHERE `id` = ? FOR UPDATE', [$id]);
        if ($now['state'] !== 'open' || ((int)$now['due'] > time() && $by !== $holder)) {
            $state = $now['state'];
            return;
        }
        $names = array_column($db->all('SELECT `userid`, `username`, `level` FROM `users` WHERE `userid` IN (?, ?)', [$them, $holder]), null, 'userid');
        $what = MCC_ARMS_LEGENDS[$c['legend']]['name'];
        if ((int)$l['holder'] !== $holder || !isset($names[$them], $names[$holder])) {
            $state = 'void';                                // one of them is no more: nothing is lost by it
            $db->exec("UPDATE `v4_arms_claims` SET `state` = 'void' WHERE `id` = ?", [$id]);
            if (isset($names[$them])) {
                wallet_give($them, 'money', legend_staked($c, (int)$names[$them]['level']));
                event_add($them, 'There was nobody left to answer your claim to <b>' . e($what) . "</b>. Grist gave you your money back. <a href='arms.php?tab=legends'>Look again</a>");
            }
            return;
        }
        $answer = legend_hand_ok((string)$l['hand']) ? (string)$l['hand'] : legend_hand_drawn();
        $score = array_sum(legend_compare((string)$c['hand'], $answer));
        $state = $score > 0 && !rock_safe($holder) ? 'took' : 'held';
        if ($state === 'took' && legend_hand_over($l, $them, $holder, 'took') !== null) {
            $state = 'held';
        }
        $db->exec('UPDATE `v4_arms_claims` SET `state` = ?, `answer` = ?, `due` = ? WHERE `id` = ?', [$state, $answer, time(), $id]);
        $loser = $state === 'took' ? $holder : $them;
        $db->exec("UPDATE `v4_arms_trails` SET `state` = 'ready', `rest` = ? WHERE `userid` = ? AND `legend` = ?", [time() + MCC_ARMS_REST, $loser, $c['legend']]);
        if ($state === 'held') {
            $db->exec("UPDATE `v4_arms_legends` SET `hand` = '', `safe` = ? WHERE `legend` = ?", [time() + MCC_ARMS_SAFE, $c['legend']]);
            arms_past((int)$l['piece'], 'held', $holder, $them);
        }
        $see = " <a href='arms.php?tab=legends'>See the hands</a>";
        event_add($them, $state === 'took' ? '<b>' . e($what) . '</b> is yours. You won it from ' . e($names[$holder]['username']) . ', fairly.' . $see : e($names[$holder]['username']) . ' keeps <b>' . e($what) . '</b>. You can come back in a week.' . $see);
        event_add($holder, $state === 'took' ? e($names[$them]['username']) . ' has won <b>' . e($what) . '</b> from you, fairly. You can claim it back in a week.' . $see : 'You keep <b>' . e($what) . '</b>. ' . e($names[$them]['username']) . ' went home without it.' . $see);
        if ($state === 'took') {
            wire_post('event', $them, "won {$what} from {$names[$holder]['username']} at Grist's table");
        } else {
            wire_post('event', $holder, "kept {$what}. {$names[$them]['username']} laid down the wrong hand");
        }
    });
    arms_forget((int)$c['userid']);
    arms_forget((int)$c['holder']);
    return $state;
}

/** Let a legend go: by hand, or because its holder has been away too long ($away). Not while there is a claim on it. */
function legend_let_go(int $holder, string $legend, bool $away = false): ?string
{
    return arms_do($holder, function () use ($holder, $legend, $away): ?string {
        global $db;
        $l = $db->row('SELECT * FROM `v4_arms_legends` WHERE `legend` = ? AND `holder` = ? FOR UPDATE', [$legend, $holder]);
        if ($l === null) {
            return 'You do not have that.';
        }
        if ($db->value("SELECT 1 FROM `v4_arms_claims` WHERE `legend` = ? AND `state` = 'open' LIMIT 1", [$legend]) !== null) {
            return 'Not with a claim on the table. Sit it out.';
        }
        $slot = (string)$db->value('SELECT `place` FROM `v4_arms` WHERE `id` = ? FOR UPDATE', [(int)$l['piece']]);
        if (in_array($slot, MCC_ARMS_SLOTS, true)) {
            $db->exec("UPDATE `users` SET `{$slot}` = 0 WHERE `userid` = ?", [$holder]);
        }
        $db->exec("UPDATE `v4_arms` SET `owner` = 0, `place` = 'gone', `spot` = 0, " . arms_age_sql('gone') . ' WHERE `id` = ?', [(int)$l['piece']]);
        $db->exec("UPDATE `v4_arms_legends` SET `holder` = 0, `since` = ?, `hand` = '' WHERE `legend` = ?", [time(), $legend]);
        $db->exec('DELETE FROM `v4_arms_trails` WHERE `userid` = ? AND `legend` = ?', [$holder, $legend]);
        arms_past((int)$l['piece'], 'lost', $holder);
        $name = MCC_ARMS_LEGENDS[$legend]['name'];
        if ($away) {
            event_add($holder, 'You were gone for two weeks, and <b>' . e($name) . '</b> is not a patient thing. It is loose in the city again.');
        }
        wire_post('event', 0, "{$name} is missing again. Somebody will know something");
        return null;
    });
}

/** The latest claims that were settled, with both hands, for everybody to read. */
function legend_table(int $limit = 5): array
{
    global $db;
    return $db->all("SELECT `c`.*, `u`.`username` AS `them`, `h`.`username` AS `had` FROM `v4_arms_claims` AS `c` LEFT JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` LEFT JOIN `users` AS `h` ON `h`.`userid` = `c`.`holder` WHERE `c`.`state` IN ('took', 'held') ORDER BY `c`.`due` DESC, `c`.`id` DESC LIMIT " . max(1, min(20, $limit)));
}

/**
 * Whatever is due: hands to turn over, word coming in, old choices coming home, holders who have gone. The moment itself
 * is claimed by one statement, so of all the pages that arrive after it one does the work. Returns whether it did.
 */
function arms_tick(bool $force = false): bool
{
    global $db, $set;
    $now = time();
    $was = (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_arms_due'", [], '0');
    if ((!$force && (int)$was > $now) || $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_arms_due' AND `conf_value` = ?", [(string)($now + 6 * 3600), $was]) !== 1) {
        return false;
    }
    $set['engine_arms_due'] = $now + 6 * 3600;
    foreach ($db->all("SELECT `id` FROM `v4_arms_claims` WHERE `state` = 'open' AND `due` <= ? ORDER BY `due` LIMIT 20", [$now]) as $c) {
        legend_settle((int)$c['id']);
    }
    foreach ($db->all("SELECT `userid`, `legend`, `step` FROM `v4_arms_trails` WHERE `told` = 0 AND `opens` <= ? LIMIT 200", [$now]) as $t) {
        if ($db->exec('UPDATE `v4_arms_trails` SET `told` = 1 WHERE `userid` = ? AND `told` = 0', [(int)$t['userid']]) === 1) {
            event_add((int)$t['userid'], 'Grist has word for you about <b>' . e(MCC_ARMS_LEGENDS[$t['legend']]['name'] ?? 'the trail') . "</b>. <a href='arms.php?tab=legends'>Hear it</a>");
        }
    }
    foreach ($db->all("SELECT `userid`, `debt` FROM `v4_arms_trails` WHERE `debt` <> '' AND `debt_at` <= ? LIMIT 200", [$now]) as $t) {
        $id = (int)$t['userid'];
        if ($db->exec("UPDATE `v4_arms_trails` SET `debt` = '' WHERE `userid` = ? AND `debt` = ?", [$id, $t['debt']]) === 1) {
            event_add($id, e(MCC_ARMS_DEBTS[$t['debt']]) . ($t['debt'] === 'a' ? " <a href='arms.php'>Look</a>" : " <a href='heat.php'>How bad is it?</a>"));
            if ($t['debt'] === 'a') {
                $db->exec("UPDATE `v4_arms` SET `cond` = 100 WHERE `owner` = ? AND `place` IN ('equip_primary', 'equip_secondary', 'equip_armor')", [$id]);
            } else {
                heat_change($id, function (array $row): array {          // not heat_add(): nobody starts running over something they did last week
                    $file = array_slice(json_decode((string)$row['file'], true) ?: [], 0, 5);
                    array_unshift($file, [time(), 20, 'were named by somebody you leaned on']);
                    return ['points' => $row['points'] + 20, 'file' => json_encode($file)];
                });
            }
        }
    }
    foreach ($db->all('SELECT `l`.`legend`, `l`.`holder`, `l`.`piece`, `u`.`userid`, `u`.`laston`, `i`.`itmid` FROM `v4_arms_legends` AS `l` LEFT JOIN `users` AS `u` ON `u`.`userid` = `l`.`holder` LEFT JOIN `v4_arms` AS `a` ON `a`.`id` = `l`.`piece` LEFT JOIN `items` AS `i` ON `i`.`itmid` = `a`.`item` WHERE `l`.`holder` > 0') as $l) {
        if ($l['userid'] === null || (int)$l['laston'] < $now - MCC_ARMS_GONE) {
            legend_let_go((int)$l['holder'], $l['legend'], $l['userid'] !== null);
        } elseif ($l['itmid'] === null) {                   // staff have deleted the thing it passed for
            $db->exec("UPDATE `v4_arms` SET `item` = ?, " . arms_age_sql('bag') . ", `place` = IF(`place` LIKE 'equip%', 'bag', `place`) WHERE `id` = ?", [legend_base($l['legend'], 1), (int)$l['piece']]);
        }
    }
    $next = $db->value("SELECT MIN(`at`) FROM (SELECT MIN(`due`) AS `at` FROM `v4_arms_claims` WHERE `state` = 'open' UNION ALL SELECT MIN(`opens`) FROM `v4_arms_trails` WHERE `told` = 0 UNION ALL SELECT MIN(`debt_at`) FROM `v4_arms_trails` WHERE `debt` <> '') AS `t`");
    if ($next !== null) {
        arms_due(max($now + 1, (int)$next));
    }
    return true;
}

/** Hangs on the skyline's list, which is asked on every page; it never says anything there. */
function arms_clock(array $ir): string
{
    if (time() >= (int)($GLOBALS['set']['engine_arms_due'] ?? PHP_INT_MAX)) {
        arms_tick();
    }
    return '';
}

$GLOBALS['mcc_progress_listeners'][] = 'legend_count';          // as progress_listen()
$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'arms_clock');
