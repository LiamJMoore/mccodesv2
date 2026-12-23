<?php
declare(strict_types=1);

/**
 * LMCodes: what people at Blackmoor do for each other, and against each other for smokes.
 *
 * MIDDLE COUNTS DOUBLE is a game for two. Each is dealt five cards from one to nine, after the stake is down, and lays three of them in
 * order. The three pairs are turned over together: the higher card takes a point, and the middle pair is worth two. Level is level, and
 * the stakes go back. If nobody has sat down by the end of the next bell a regular does, and it says so. Four games a day each.
 *
 * A JOB FOR TWO. One keeps watch and chooses how, by who is on at that post; the other does the hands and chooses how, by the watch that
 * is being kept. Both halves of the reasoning are on the page. Another prisoner can take the other half, or somebody who thinks well of
 * you: a prisoner always does it in their own way, which can be learned. Three a day each. It costs both of them nerve and brings both of
 * them the same. When it goes wrong it is heat, and never minutes.
 *
 * STANDING UP FOR SOMEBODY costs one nerve and the good opinion of whoever was leaning on them.
 *
 * FROM OUTSIDE. Anybody free can send a parcel, two a day to a prisoner, or pay for them to be looked after for one sentence. A parcel
 * holds small comforts: smokes count towards the same 40 a day. What is not allowed is searched for by whoever is on the gate, whom the
 * sender can see. A parcel that is found costs the sender the parcel, and never the prisoner anything. All of it is money gone out of
 * the game: nothing a prisoner is given can be turned back into money, or carried out.
 *
 * Two rows are only ever held together with players_lock() first, or behind the row in v4_yard_tables that both are waiting for.
 */
const MCC_YARD_CARDS = ['min' => 2, 'max' => 10, 'day' => 4, 'lay' => 300];          // stakes; games a day; seconds to lay your cards
const MCC_YARD_JOB = ['nerve' => 2, 'day' => 3, 'base' => 42, 'right' => 22, 'wrong' => -16, 'empty' => 22, 'before' => 4, 'likes' => 15];
const MCC_YARD_STAND_NERVE = 1;
/** What can be sent in: name, percent of a day's work, whether it has to be hidden, what it is, what it does (as in engine/yard/folk.php), or 'rope'. */
const MCC_YARD_PARCELS = [
    'tin' => ['A tin of tobacco', 2, false, 'Five smokes, with the lid taped down.', 'sm+5'],
    'pie' => ['A pie', 1.5, false, 'Somebody\'s mother\'s. It is still warm at the bottom.', 'hp+20 wl+8 cr+1'],
    'socks' => ['Socks and a paper', 1, false, 'Yesterday\'s Courier and last winter\'s socks.', 'wl+15'],
    'tea' => ['Tea, in the lining', 2, true, 'Two twists of it, sewn into a coat that is nobody\'s size.', 'g:tea+2'],
    'valves' => ['Radio valves, in a loaf', 5, true, 'Two. It is a heavy loaf.', 'g:valves+2'],
    'cake' => ['A cake that you should not cut', 4, true, 'Forty feet of it. For their own way out, under the bunk.', 'rope'],
];
const MCC_YARD_POST_DAY = ['to' => 2, 'from' => 4];
const MCC_YARD_MIND = 5;                   // percent of a day's work, at the prisoner's level, to have somebody looked after

/** Other players inside at this moment, the latest in first: rows of userid, username, level, jail, trouble. Residents are not asked. */
function yard_others(int $userid, int $limit = 8): array
{
    global $db;
    return $db->all("SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`jail`, COALESCE(`y`.`trouble`, '') AS `trouble`, `y`.`c_window`, `y`.`c_steam`, `y`.`c_choir`, `y`.`sat` FROM `users` AS `u` LEFT JOIN `v4_yard` AS `y` ON `y`.`userid` = `u`.`userid`
        WHERE `u`.`jail` > 0 AND `u`.`fedjail` = 0 AND `u`.`userid` <> ? AND NOT EXISTS (SELECT 1 FROM `v4_residents` AS `r` WHERE `r`.`userid` = `u`.`userid`) ORDER BY `u`.`laston` DESC, `u`.`userid` LIMIT " . $limit, [$userid]);
}

// ---- cards

function yard_hand(): string
{
    $deck = [...range(1, 9), ...range(1, 9)];
    $out = '';
    for ($i = 0; $i < 5; $i++) {
        $at = random_int(0, count($deck) - 1);
        $out .= $deck[$at];
        array_splice($deck, $at, 1);
    }
    return $out;
}

/** Three cards laid out of a hand of five, given as the places they were taken from ("302"), or null. */
function yard_lay(string $hand, string $places): ?string
{
    if (!preg_match('/^[0-4]{3}$/', $places) || count(array_unique(str_split($places))) !== 3) {
        return null;
    }
    return $hand[(int)$places[0]] . $hand[(int)$places[1]] . $hand[(int)$places[2]];
}

/** What somebody lays who is not at the table to do it: the best three, with the best of them in the middle more often than not. */
function yard_lay_best(string $hand): string
{
    $c = str_split($hand);
    rsort($c);
    return match (random_int(0, 3)) { 0 => $c[0] . $c[1] . $c[2], 1 => $c[2] . $c[1] . $c[0], 2 => $c[1] . $c[0] . $c[2], default => $c[2] . $c[0] . $c[1] };
}

/** Points for the first of two lines of three: above nought they win, below it the other does. */
function yard_turnover(string $a, string $b): int
{
    return ($a[0] <=> $b[0]) + 2 * ($a[1] <=> $b[1]) + ($a[2] <=> $b[2]);
}

/** Smokes for somebody who may not be here: stakes come back whole, winnings count towards the day. */
function yard_pay(int $userid, int $back, int $won): int
{
    global $db;
    $p = $was = $db->row('SELECT * FROM `v4_inside` WHERE `userid` = ? FOR UPDATE', [$userid]);
    if ($p === null) {
        return 0;
    }
    if ($p['day'] !== date('Y-m-d')) {
        $p = ['day' => date('Y-m-d'), 'day_smokes' => 0, 'day_buys' => 0] + $p;
    }
    $p['smokes'] = (int)$p['smokes'] + $back;
    $won = inside_smokes($p, $won);
    inside_save($p, $was);
    return $won;
}

/** Turn a game over. $t is held. $won is what went to the winner, after the day's limit. */
function yard_showdown(array $t, string $a, string $b): array
{
    global $db;
    $by = yard_turnover($a, $b);
    $stake = (int)$t['stake'];
    $won = 0;
    foreach ([[(int)$t['made_by'], $by], [(int)$t['with_id'], -$by]] as [$id, $mine]) {
        if ($id > 0 && $mine >= 0) {
            $won = max($won, yard_pay($id, $stake, $mine > 0 ? $stake : 0));
        }
    }
    $result = $by > 0 ? 'a' : ($by < 0 ? 'b' : 'level');
    $db->run("UPDATE `v4_yard_tables` SET `state` = 'done', `a` = ?, `b` = ?, `result` = ?, `until` = ? WHERE `id` = ?", [$a, $b, $result, time(), $t['id']]);
    return ['result' => $result, 'won' => $won];
}

/** The two lines of three, side by side, for whoever is reading: their own first. */
function yard_cards_html(string $mine, string $theirs, string $them): string
{
    $row = function (string $c, string $other, string $name): string {
        $out = '';
        for ($i = 0; $i < 3; $i++) {
            $out .= "<i class='" . ($i === 1 ? 'mid ' : '') . ($c[$i] > $other[$i] ? 'won' : ($c[$i] === $other[$i] ? 'same' : 'lost')) . "'>{$c[$i]}</i>";
        }
        return "<span class='line'><small>{$name}</small>{$out}</span>";
    };
    return "<span class='laid'>" . $row($mine, $theirs, 'You') . $row($theirs, $mine, $them) . '</span>';
}

/** Games left standing: a table nobody came to, or cards nobody laid. Called for a player before anything of theirs is shown. */
function yard_settle(int $userid): void
{
    global $db;
    foreach ($db->all("SELECT `id` FROM `v4_yard_tables` WHERE `made_by` = ? AND `state` IN ('deal', 'open', 'play') AND `until` <= ? UNION SELECT `id` FROM `v4_yard_tables` WHERE `with_id` = ? AND `state` = 'play' AND `until` <= ?", [$userid, time(), $userid, time()]) as $r) {
        $db->transaction(function () use ($db, $r): void {
            $t = $db->row('SELECT * FROM `v4_yard_tables` WHERE `id` = ? FOR UPDATE', [$r['id']]);
            if ((int)$t['until'] > time() || !in_array($t['state'], ['deal', 'open', 'play'], true)) {
                return;
            }
            if ($t['kind'] === 'job') {                             // nobody came, so nothing was risked: the nerve comes back, if it is still the same sentence
                $db->run('UPDATE `v4_inside` SET `nerve` = LEAST(250, `nerve` + ?) WHERE `userid` = ? AND `filled_at` <= ?', [MCC_YARD_JOB['nerve'], $t['made_by'], $t['made']]);
                $db->run("UPDATE `v4_yard_tables` SET `state` = 'off' WHERE `id` = ?", [$t['id']]);
                return;
            }
            $a = strlen($t['a']) === 3 ? $t['a'] : yard_lay_best($t['a']);
            $out = yard_showdown($t, $a, yard_lay_best($t['state'] === 'play' ? $t['b'] : yard_hand()));
            if ($t['state'] !== 'play') {
                $db->run("UPDATE `v4_yard_tables` SET `what` = 'regular' WHERE `id` = ?", [$t['id']]);
            } else {
                event_add((int)$t['made_by'], "Your game of Middle Counts Double at Blackmoor is over: " . ['a' => 'you won.', 'b' => 'you lost.', 'level' => 'it was level.'][$out['result']] . " <a href='inside.php?t=with'>See the cards</a>");
            }
        });
    }
}

/** What a player has going with other people: ['mine' => open rows of theirs, 'open' => rows they could take up, 'done' => the last ones finished]. */
function yard_tables(int $userid): array
{
    global $db;
    $rows = $db->all("SELECT `t`.*, `u`.`username`, `w`.`username` AS `with_name` FROM `v4_yard_tables` AS `t` INNER JOIN `users` AS `u` ON `u`.`userid` = `t`.`made_by` LEFT JOIN `users` AS `w` ON `w`.`userid` = `t`.`with_id`
        WHERE `t`.`id` IN (SELECT `id` FROM (SELECT `id` FROM `v4_yard_tables` WHERE `state` = 'open' AND `until` > ? ORDER BY `until` LIMIT 12) AS `o`)
           OR `t`.`id` IN (SELECT `id` FROM (SELECT `id` FROM `v4_yard_tables` WHERE `made_by` = ? ORDER BY `id` DESC LIMIT 4) AS `m`)
           OR `t`.`id` IN (SELECT `id` FROM (SELECT `id` FROM `v4_yard_tables` WHERE `with_id` = ? ORDER BY `id` DESC LIMIT 4) AS `w`) ORDER BY `t`.`id` DESC", [time(), $userid, $userid]);
    $out = ['mine' => [], 'open' => [], 'done' => []];
    foreach ($rows as $t) {
        $us = (int)$t['made_by'] === $userid || (int)$t['with_id'] === $userid;
        if ($t['state'] === 'done') {
            $us && count($out['done']) < 3 ? $out['done'][] = $t : null;
        } elseif ($t['state'] !== 'off') {
            $out[$us ? 'mine' : 'open'][] = $t;
        }
    }
    return $out;
}

/** Sit down with a stake, at an empty table or across from somebody. The cards are dealt when the smokes are on the table, and not before. */
function yard_sit(array &$p, array &$y, int $stake, int $table): string
{
    global $db;
    $c = MCC_YARD_CARDS;
    $me = (int)$y['userid'];
    if ($db->value("SELECT 1 FROM `v4_yard_tables` WHERE `made_by` = ? AND `state` IN ('deal', 'open', 'play') AND `kind` = 'cards' LIMIT 1", [$me]) !== null
        || $db->value("SELECT 1 FROM `v4_yard_tables` WHERE `with_id` = ? AND `state` = 'play' LIMIT 1", [$me]) !== null) {
        return 'You have a game going already.';
    }
    if ($table > 0) {
        $t = $db->row('SELECT * FROM `v4_yard_tables` WHERE `id` = ? FOR UPDATE', [$table]);
        if ($t === null || $t['kind'] !== 'cards' || $t['state'] !== 'open' || (int)$t['until'] <= time() || (int)$t['made_by'] === $me) {
            return 'Somebody has that chair.';
        }
        if (kin_same_hand($me, (int)$t['made_by'])) {
            return 'You cannot play cards with yourself. It is noticed.';
        }
        $stake = (int)$t['stake'];
    }
    if ($stake < $c['min'] || $stake > $c['max']) {
        return "Stakes are {$c['min']} to {$c['max']} smokes.";
    }
    if ((int)$p['smokes'] < $stake) {
        return "You have {$p['smokes']} smokes to play with.";
    }
    if (!perk_use($me, 'yard_cards', $c['day'])) {
        return 'Four games is enough for one day. The table says so, and it means it.';
    }
    $p['smokes'] -= $stake;
    if ($table > 0) {
        $db->run("UPDATE `v4_yard_tables` SET `state` = 'play', `with_id` = ?, `b` = ?, `until` = ? WHERE `id` = ?", [$me, yard_hand(), time() + $c['lay'], $table]);
    } else {
        $db->insert('v4_yard_tables', ['kind' => 'cards', 'state' => 'deal', 'made_by' => $me, 'made' => time(), 'until' => time() + $c['lay'], 'stake' => $stake, 'a' => yard_hand()]);
    }
    return play_outcome('info', 'Five cards', 'Lay three of them, in order. The middle one counts double.');
}

/** Lay three cards: puts your own table up for somebody to join, or turns over a game you joined. */
function yard_put_down(array &$p, array &$y, int $table, string $places): string
{
    global $db;
    $me = (int)$y['userid'];
    $t = $db->row('SELECT * FROM `v4_yard_tables` WHERE `id` = ? FOR UPDATE', [$table]);
    $first = $t !== null && (int)$t['made_by'] === $me && $t['state'] === 'deal';
    if (!$first && ($t === null || (int)$t['with_id'] !== $me || $t['state'] !== 'play')) {
        return 'Those cards have been played.';
    }
    $line = yard_lay($first ? $t['a'] : $t['b'], $places);
    if ($line === null) {
        return 'Three different cards, in order: first, middle, last.';
    }
    if ($first) {
        $db->run("UPDATE `v4_yard_tables` SET `state` = 'open', `a` = ?, `until` = ? WHERE `id` = ?", [$line, (yard_bell() + 2) * MCC_YARD_BELL, $t['id']]);
        return play_outcome('info', 'Face down', 'There is a chair across from you. If nobody has taken it by the end of the next bell, one of the regulars will.');
    }
    // the winner's smokes are written to their row; this player's own is held in $p, and goes in with the rest of what they did
    $by = yard_turnover($line, $t['a']);
    $stake = (int)$t['stake'];
    if ($by <= 0) {
        yard_pay((int)$t['made_by'], $stake, $by < 0 ? $stake : 0);
    }
    if ($by >= 0) {
        $p['smokes'] = (int)$p['smokes'] + $stake;
    }
    $won = $by > 0 ? inside_smokes($p, $stake) : 0;
    $db->run("UPDATE `v4_yard_tables` SET `state` = 'done', `b` = ?, `result` = ?, `until` = ? WHERE `id` = ?", [$line, $by > 0 ? 'b' : ($by < 0 ? 'a' : 'level'), time(), $t['id']]);
    $name = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$t['made_by']], 'Somebody');
    event_add((int)$t['made_by'], "<a href='viewuser.php?u={$me}'>" . e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$me], 'Somebody')) . '</a> sat down across from you at Blackmoor. ' . ($by > 0 ? "You lost {$stake} smokes" : ($by < 0 ? "You won {$stake} smokes" : 'It was level')) . ". <a href='inside.php?t=with'>See the cards</a>");
    return play_outcome($by > 0 ? 'win' : ($by < 0 ? 'lose' : 'info'), $by > 0 ? "{$won} smokes to the good" : ($by < 0 ? "{$stake} smokes down" : 'Level'), yard_cards_html($line, $t['a'], e($name)));
}

// ---- a job for two

/** The way each prisoner always does the hands. */
function yard_habit(string $who): string
{
    return ['halfpenny' => 'slow', 'vetch' => 'bold', 'marlow' => 'slow', 'gussie' => 'bold', 'tick' => 'quick', 'deacon' => 'two', 'fisk' => 'quick', 'pellet' => 'two'][$who] ?? 'slow';
}

/** The odds of a job, and where they come from: ['odds' => 64, 'parts' => ['...' => 22, ...]]. */
function yard_job_odds(string $guard, string $watch, string $hands, int $before): array
{
    $c = MCC_YARD_JOB;
    $w = yard_words('words')['watch'][$watch];
    $h = yard_words('words')['hands'][$hands];
    $parts = ['To begin with' => $c['base']];
    $parts[$guard === '' ? 'Nobody is on' : 'The watch, for ' . yard_person($guard)['name']] = $guard === '' ? $c['empty'] : ($w[1] === $guard ? $c['right'] : ($w[2] === $guard ? $c['wrong'] : 0));
    $parts['The hands, for that watch'] = $h[1] === $watch ? $c['right'] : ($h[2] === $watch ? $c['wrong'] : 0);
    $parts['You have done this before'] = min(3, $before) * $c['before'];
    return ['odds' => max(10, min(92, array_sum($parts))), 'parts' => array_filter($parts)];
}

function yard_done_together(int $a, int $b): int
{
    global $db;
    return (int)$db->value("SELECT (SELECT COUNT(*) FROM `v4_yard_tables` WHERE `made_by` = ? AND `with_id` = ? AND `kind` = 'job' AND `state` = 'done') + (SELECT COUNT(*) FROM `v4_yard_tables` WHERE `made_by` = ? AND `with_id` = ? AND `kind` = 'job' AND `state` = 'done')", [$a, $b, $b, $a]);
}

/** Put a job up, keeping the watch yourself: for another player to join, or done at once with a prisoner who likes you. */
function yard_plan(array &$p, array &$y, string $what, string $watch, string $with): string
{
    global $db;
    $job = yard_words('words')['jobs'][$what] ?? null;
    $c = MCC_YARD_JOB;
    if ($job === null || !isset(yard_words('words')['watch'][$watch])) {
        return 'Say which job, and how you mean to keep watch.';
    }
    if ((int)$p['nerve'] < $c['nerve']) {
        return "That takes {$c['nerve']} nerve. You have {$p['nerve']}.";
    }
    $me = (int)$y['userid'];
    if ($with !== '' && ((yard_person($with)['crowd'] ?? '') === '' || ($y['folk'][$with]['s'] ?? 0) < $c['likes'] || yard_out($y, $with))) {
        return 'They would want to know you better first.';
    }
    if ($with === '' && $db->value("SELECT 1 FROM `v4_yard_tables` WHERE `made_by` = ? AND `state` = 'open' AND `kind` = 'job' LIMIT 1", [$me]) !== null) {
        return 'You have one waiting for somebody already.';
    }
    if (!perk_use($me, 'yard_jobs', $c['day'])) {
        return 'Three in a day is as many as anybody gets away with.';
    }
    $p['nerve'] -= $c['nerve'];
    if ($with === '') {
        $db->insert('v4_yard_tables', ['kind' => 'job', 'made_by' => $me, 'made' => time(), 'until' => (yard_bell() + 2) * MCC_YARD_BELL, 'what' => $what, 'a' => $watch]);
        return play_outcome('info', 'You have put the word about', 'Anybody inside can take the other half until the end of the next bell. If nobody does, you have lost nothing.');
    }
    $bell = yard_bell();
    $guard = yard_guard($bell, $job[1]);
    yard_learn($y, $bell, $job[1]);
    $hands = yard_habit($with);
    $won = random_int(1, 100) <= yard_job_odds($guard, $watch, $hands, 0)['odds'];
    yard_feel($y, $with, $won ? 4 : -1);
    $how = ' ' . yard_person($with)['name'] . ' did it ' . yard_words('words')['hands'][$hands][3] . ', as always.' . ($guard !== '' ? ' It was ' . yard_person($guard)['name'] . ' on the door.' : ' There was nobody on the door at all.');
    return yard_card($won ? 'win' : 'lose', $job[0], $job[$won ? 3 : 4] . $how, yard_apply($p, $y, $won ? $job[5] : 'ht+1 sm-1'));
}

/** Take the other half of somebody's job, there and then. */
function yard_join(array &$p, array &$y, int $table, string $hands): string
{
    global $db;
    $me = (int)$y['userid'];
    $c = MCC_YARD_JOB;
    if (!isset(yard_words('words')['hands'][$hands])) {
        return 'Say how you mean to do it.';
    }
    $t = $db->row('SELECT * FROM `v4_yard_tables` WHERE `id` = ? FOR UPDATE', [$table]);
    if ($t === null || $t['kind'] !== 'job' || $t['state'] !== 'open' || (int)$t['until'] <= time() || (int)$t['made_by'] === $me) {
        return 'That has been done, or thought better of.';
    }
    $them = (int)$t['made_by'];
    if (kin_same_hand($me, $them)) {
        return 'It takes two people.';
    }
    if ((int)$p['nerve'] < $c['nerve']) {
        return "That takes {$c['nerve']} nerve. You have {$p['nerve']}.";
    }
    if (!perk_use($me, 'yard_jobs', $c['day'])) {
        return 'Three in a day is as many as anybody gets away with.';
    }
    $p['nerve'] -= $c['nerve'];
    $job = yard_words('words')['jobs'][$t['what']];
    $bell = yard_bell();
    $guard = yard_guard($bell, $job[1]);
    yard_learn($y, $bell, $job[1]);
    $won = random_int(1, 100) <= yard_job_odds($guard, $t['a'], $hands, yard_done_together($me, $them))['odds'];
    $fx = $won ? $job[5] : 'ht+1 sm-1';
    [$tp, $ty] = $was = yard_open($them);                            // the other one gets the same, wherever they are by now
    yard_apply($tp, $ty, $fx);
    inside_save($tp, $was[0]);
    yard_save($ty, $was[1]);
    $db->run("UPDATE `v4_yard_tables` SET `state` = 'done', `with_id` = ?, `b` = ?, `result` = ?, `until` = ? WHERE `id` = ?", [$me, $hands, $won ? 'won' : 'lost', time(), $table]);
    $names = array_column($db->all('SELECT `userid`, `username` FROM `users` WHERE `userid` IN (?, ?)', [$me, $them]), 'username', 'userid');
    event_add($them, "<a href='viewuser.php?u={$me}'>" . e($names[$me]) . '</a> took the other half of ' . lcfirst($job[0]) . ' at Blackmoor. ' . ($won ? 'It came off, and your share is under your pillow.' : 'It went wrong, and the heat is up on both of you.'));
    return yard_card($won ? 'win' : 'lose', $job[0] . ', with ' . $names[$them], $job[$won ? 3 : 4] . ($guard !== '' ? ' It was ' . yard_person($guard)['name'] . ' on the door.' : ' There was nobody on the door at all.'), yard_apply($p, $y, $fx));
}

/** Go and stand next to somebody who is being leaned on. */
function yard_stand_by(array &$p, array &$y, int $who): string
{
    global $db;
    if ((int)$p['nerve'] < MCC_YARD_STAND_NERVE) {
        return 'That takes nerve, and yours is gone.';
    }
    $t = $who === (int)$y['userid'] ? null : $db->row('SELECT `y`.`trouble`, `u`.`username`, `u`.`jail` FROM `v4_yard` AS `y` INNER JOIN `users` AS `u` ON `u`.`userid` = `y`.`userid` WHERE `y`.`userid` = ? FOR UPDATE', [$who]);
    if ($t === null || (int)$t['jail'] <= 0 || $t['trouble'] === '') {
        return 'Nobody is leaning on them now.';
    }
    $c = (string)$t['trouble'];
    $db->run("UPDATE `v4_yard` SET `trouble` = '', `c_{$c}` = GREATEST(`c_{$c}`, ?) WHERE `userid` = ?", [MCC_YARD_LEAN[0] + 4, $who]);
    $p['nerve'] -= MCC_YARD_STAND_NERVE;
    $y['stood']++;
    $fx = "c:{$c}-6";
    foreach (array_keys(MCC_YARD_CROWDS) as $o) {
        $fx .= $o !== $c ? " c:{$o}+4" : '';
    }
    event_add($who, "<a href='viewuser.php?u={$y['userid']}'>" . e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$y['userid']], 'Somebody')) . '</a> stood next to you at Blackmoor when ' . lcfirst(MCC_YARD_CROWDS[$c][0]) . ' came round. They have gone away again.');
    return yard_card('win', 'You go and stand there', 'You do not say anything. You look at the same thing that they are looking at. After a time there are two of you, and ' . lcfirst(MCC_YARD_CROWDS[$c][0]) . ' have remembered something that they had to do. ' . $t['username'] . ' lets go of a breath.', yard_apply($p, $y, $fx));
}

// ---- from outside

function yard_parcel_price(string $kind, int $level): int
{
    return max(50, days_share(MCC_YARD_PARCELS[$kind][1], $level));
}

function yard_mind_price(int $level): int
{
    return max(100, days_share(MCC_YARD_MIND, $level));
}

/** Somebody inside, for the page at the gate: a row, or null when there is nobody by that number in there. */
function yard_prisoner(int $id): ?array
{
    global $db;
    return $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`jail`, `u`.`jail_reason`, `u`.`gang`, COALESCE(`y`.`minder`, 0) AS `minder`, COALESCE(`y`.`trouble`, \'\') AS `trouble`, EXISTS (SELECT 1 FROM `v4_residents` AS `r` WHERE `r`.`userid` = `u`.`userid`) AS `resident`,
        (SELECT COUNT(*) FROM `v4_yard_parcels` AS `p` WHERE `p`.`to_id` = `u`.`userid` AND `p`.`at` >= ?) AS `had` FROM `users` AS `u` LEFT JOIN `v4_yard` AS `y` ON `y`.`userid` = `u`.`userid` WHERE `u`.`userid` = ? AND `u`.`jail` > 0 AND `u`.`fedjail` = 0', [strtotime('today'), $id]);
}

/** Why this player cannot send anything to that one, or null. */
function yard_gate_no(array $ir, ?array $r): ?string
{
    return match (true) {
        (int)$ir['jail'] > 0 => 'You are on the wrong side of the hatch yourself.',
        (int)$ir['hospital'] > 0 => 'Not from a hospital bed.',
        $r === null => 'There is nobody by that name in there.',
        (int)$r['userid'] === (int)$ir['userid'] => 'You cannot post things to yourself.',
        (int)$r['resident'] === 1 => 'They have people of their own. The city sees to its residents.',
        kin_same_hand((int)$ir['userid'], (int)$r['userid']) => 'The guard at the hatch thinks that he knows your handwriting, from both ends.',
        default => null,
    };
}

/** Send a parcel. */
function yard_send(array $ir, int $to, string $kind, string $note): string
{
    global $db;
    $me = (int)$ir['userid'];
    $k = MCC_YARD_PARCELS[$kind] ?? null;
    $notes = yard_words('words')['notes'];
    if ($k === null || !isset($notes[$note])) {
        return play_outcome('info', 'The hatch shuts', 'They do not take those.');
    }
    $no = '';
    $out = '';
    $db->attempt(function () use ($db, $ir, $me, $to, $kind, $k, $note, $notes, &$no, &$out): bool {
        $no = $out = '';
        [$p, $y] = $was = yard_open($to);                            // the prisoner first, whoever sends: two senders wait for each other here
        $r = yard_prisoner($to);
        $no = (string)(yard_gate_no($ir, $r) ?? talk_blocks($me, $to));
        if ($no !== '') {
            return false;
        }
        $cost = yard_parcel_price($kind, (int)$r['level']);
        $bell = yard_bell();
        $guard = yard_guard($bell, 'gate');
        $found = $k[2] && random_int(1, 100) <= yard_gate_odds($guard);
        if ((int)$r['had'] >= MCC_YARD_POST_DAY['to']) {
            $no = 'They have had two parcels today, and that is the rule.';
        } elseif (!$found && $k[4] === 'rope' && (int)$p['rope'] > 0) {
            $no = 'They sent word that they have forty feet of it already.';
        } elseif (!perk_use($me, 'yard_post', MCC_YARD_POST_DAY['from'])) {
            $no = 'You have been to the hatch four times today. He knows your coat.';
        } elseif (!wallet_take($me, 'money', $cost)) {
            $no = 'You need ' . money_formatter($cost) . ' on you.';
        }
        if ($no !== '') {
            return false;
        }
        $db->insert('v4_yard_parcels', ['from_id' => $me, 'to_id' => $to, 'kind' => $kind, 'note' => $note, 'guard' => $guard, 'found' => $found ? 1 : 0, 'at' => time()]);
        $from = "<a href='viewuser.php?u={$me}'>" . e($ir['username']) . '</a>';
        if ($found) {
            event_add($to, "{$from} sent you something, and it stopped at the gate. Nobody blames you. " . e(yard_person($guard)['name']) . ' has it.');
            $out = play_outcome('lose', 'It was opened at the gate', e(yard_person($guard)['name']) . ' looked at it, and at you, and has kept it. ' . e($r['username']) . ' will hear that you tried.', ['money' => -$cost]);
            return true;
        }
        if ($k[4] === 'rope') {
            $p['rope'] = 1;
            $did = ['say' => ['It goes under the mattress.']];
        } else {
            $did = yard_apply($p, $y, $k[4]);
        }
        inside_save($p, $was[0]);
        yard_save($y, $was[1]);
        event_add($to, "{$from} sent you a parcel at Blackmoor: " . e(lcfirst($k[0])) . '. ' . implode(' ', array_map('strip_tags', $did['say'])) . ' The note says: &quot;' . e($notes[$note]) . '&quot;');
        $out = play_outcome('win', 'It has gone in', e($k[0]) . ' for ' . e($r['username']) . ', with your note.' . ($k[2] ? ' ' . ($guard === '' ? 'There was nobody at the gate to look.' : e(yard_person($guard)['name']) . ' weighed it in one hand, and let it by.') : ''), ['money' => -$cost]);
        return true;
    });
    return $no !== '' ? play_outcome('info', 'Not now', e($no)) : $out;
}

/** How often each guard finds what is hidden in a parcel, in 100. */
function yard_gate_odds(string $guard): int
{
    return $guard === '' ? 0 : min(85, yard_person($guard)['strict'] + 15);
}

/** Pay for somebody to be looked after until their sentence is over: nobody leans on them, and the guards look a little less hard. */
function yard_mind(array $ir, int $to): string
{
    global $db;
    $no = '';
    $cost = 0;
    $name = '';
    $db->attempt(function () use ($db, $ir, $to, &$no, &$cost, &$name): bool {
        $no = '';
        [, $y] = $was = yard_open($to);
        $r = yard_prisoner($to);
        $no = (string)yard_gate_no($ir, $r);
        if ($no === '' && $y['minder'] > 0) {
            $no = 'Somebody has seen to that already.';
        }
        if ($no !== '') {
            return false;
        }
        $cost = yard_mind_price((int)$r['level']);
        $name = (string)$r['username'];
        if (!wallet_take((int)$ir['userid'], 'money', $cost)) {
            $no = 'You need ' . money_formatter($cost) . ' on you.';
            return false;
        }
        $y['minder'] = 1;
        $y['trouble'] = '';
        yard_save($y, $was[1]);
        event_add($to, "<a href='viewuser.php?u={$ir['userid']}'>" . e($ir['username']) . '</a> has had a word with Gussie Hale. You will not be troubled at Blackmoor this time.');
        return true;
    });
    return $no !== '' ? play_outcome('info', 'Not now', e($no)) : play_outcome('win', 'Gussie has been spoken to', 'She said nothing. She put down what she was holding, which was a mangle. Nobody will lean on ' . e($name) . ' this time.', ['money' => -$cost]);
}
