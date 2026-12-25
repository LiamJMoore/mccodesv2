<?php
declare(strict_types=1);

/**
 * LMCodes: the empty chair. A gang does not die because its president stopped coming.
 *
 *   Day 10   Nobody has seen the president. They are told, and so is everybody in the gang, with the day it happens.
 *   Day 14   Somebody minds the chair: the vice-president, or else whoever has been in the gang longest and is still about.
 *   Day 30   Everybody who was here before it went quiet may say whether they should have it for good. A week for that.
 *   Day 37   It is counted. More than half of them have to say yes.
 *   Day 44   The chair changes hands. Until this moment the old president only has to open a page, and it is theirs again.
 *
 * It is counted from the warning too, so a gang that has been without anybody for a year is still told first (chair_dates()).
 *
 * IT IS NOT A WAY TO TAKE A GANG. While the chair is minded the presidency has not moved: gangACTING says who minds it, and
 * the president is still the president. Whoever minds it may take people in, run operations, build, write on the wall and pay
 * out, and cannot do anything only a president can: no new name, no ranks, no war, no closing, no handing over. Nobody can name another
 * vice-president, nobody can show them the door, and nobody at all can take the vault below nine tenths of what was
 * in it when they sat down: gang_act() asks chair_guard() after every order, whoever gave it. Spies are passed over.
 *
 * WHO HAS A SAY. Members who had joined before the silence began (chair_before()), and have been about in the last fortnight. Accounts
 * that share a front door count as one. Whoever was here then and has been thrown out since counts as somebody who did not say
 * yes, so throwing people out never wins a vote. In a gang where nobody is left from before, a month in it will do.
 *
 * ONCE. Every step is chair_step(): it locks the members, the gang and the row, reads them again and does what is due, or nothing.
 * Gangs run by residents see to themselves (ResidentGangs.php).
 */
const MCC_CHAIR_DAYS = ['told' => 10, 'seat' => 14, 'vote' => 30, 'count' => 37, 'pass' => 44];      // days of silence to each step
const MCC_CHAIR_SAT = 10;                  // days somebody must have minded it before anybody is asked about them
const MCC_CHAIR_AGAIN = 14;                // days from a count that settled nothing to the next
const MCC_CHAIR_SEEN = 5;                  // whoever sits down has been about in this many days...
const MCC_CHAIR_LOST = 7;                  // ...and has to get up again when nobody has seen them for this many
const MCC_CHAIR_VOICE = 14;                // seen in this many days: a voice that counts
const MCC_CHAIR_MONTH = 30;                // days in the gang that will do when nobody is left from before
const MCC_CHAIR_KEEP = 90;                 // percent of the vault that cannot be touched
const MCC_CHAIR_CAN = ['invite', 'vault', 'jobs', 'build', 'board'];      // what whoever minds it may do, keys of MCC_GANG_CAN

/* ---- reading ---- */

/** When each step comes, for a row of v4_gang_chair: 'seat', 'vote', 'count', 'pass'. Those after the one it is at are the soonest they can be. */
function chair_dates(array $c): array
{
    $day = fn (string $k): int => MCC_CHAIR_DAYS[$k] * 86400;
    $at = ['seat' => max((int)$c['since'] + $day('seat'), (int)$c['told'] + $day('seat') - $day('told'))];
    $at['vote'] = max((int)$c['since'] + $day('vote'), ((int)$c['sat'] ?: $at['seat']) + MCC_CHAIR_SAT * 86400, (int)$c['told'] + $day('vote') - $day('told'), (int)$c['counted'] > 0 ? (int)$c['counted'] + MCC_CHAIR_AGAIN * 86400 : 0);
    if ($c['state'] === 'vote') {
        $at['count'] = (int)$c['next_at'];
    }
    $at['count'] ??= $at['vote'] + $day('count') - $day('vote');
    $at['pass'] = $c['state'] === 'won' ? (int)$c['next_at'] : $at['count'] + $day('pass') - $day('count');
    return $at;
}

/** What is going on about a gang's chair now, or null. */
function chair_live(int $gang, bool $lock = false): ?array
{
    global $db;
    return $db->row('SELECT * FROM `v4_gang_chair` WHERE `gang` = ? AND `live` = 1' . ($lock ? ' FOR UPDATE' : ''), [$gang]);
}

/** Had somebody with this many days in the gang joined before that moment? The latest they can have joined counts. */
function chair_before(int $days, int $before, int $now): bool
{
    return (int)strtotime('today', $now) - ($days - 1) * 86400 <= $before;
}

/** The people who have a say, out of rows of `users`: a player, here since before, and about. */
function chair_voices(array $c, array $rows, int $now): array
{
    return array_filter($rows, fn (array $u): bool => (int)$u['gang'] === (int)$c['gang'] && (int)$u['user_level'] > 0 && (int)$u['userid'] !== (int)$c['boss']
        && (int)$u['laston'] > $now - MCC_CHAIR_VOICE * 86400 && chair_before((int)$u['daysingang'], (int)$c['before'], $now));
}

/** What whoever minds the chair may do on top of what they could before. gang_powers() asks. */
function chair_lend(array $gang, int $userid, array $powers): array
{
    if ((int)($gang['gangACTING'] ?? 0) !== $userid || $userid === 0 || $powers['role'] === 'president') {
        return $powers;
    }
    // no daily limit: the floor under the vault is the limit (chair_guard())
    return ['can' => array_values(array_intersect(array_keys(MCC_GANG_CAN), [...$powers['can'], ...MCC_CHAIR_CAN])), 'money' => null, 'crystals' => null, 'acting' => true] + $powers;
}

/** The least that has to stay in the vault from the day somebody first minds the chair until it is settled: [money, gold]. Null when there is no such thing. */
function chair_floor(int $gang): ?array
{
    $c = chair_live($gang);
    return $c === null || $c['money_was'] === null ? null : [intdiv((int)$c['money_was'] * MCC_CHAIR_KEEP, 100), intdiv((int)$c['gold_was'] * MCC_CHAIR_KEEP, 100)];
}

/** Can the vault spare this much? For the few payments that do not go through gang_act(). */
function chair_spares(array $g, int $money): bool
{
    $floor = chair_floor((int)$g['gangID']);
    return $floor === null || (int)$g['gangMONEY'] - $money >= $floor[0];
}

/** After an order, before it is final: did it take the vault below the line? $g is the gang as it was when it was locked. */
function chair_guard(array $g, int $actor): void
{
    global $db;
    if ((int)$g['gangPRESIDENT'] === $actor) {
        return;
    }
    $now = $db->row('SELECT `gangMONEY`, `gangCRYSTALS` FROM `gangs` WHERE `gangID` = ?', [(int)$g['gangID']]);
    if ($now === null || (int)$now['gangMONEY'] >= (int)$g['gangMONEY'] && (int)$now['gangCRYSTALS'] >= (int)$g['gangCRYSTALS']) {
        return;
    }
    $floor = chair_floor((int)$g['gangID']);
    if ($floor !== null && ((int)$now['gangMONEY'] < min($floor[0], (int)$g['gangMONEY']) || (int)$now['gangCRYSTALS'] < min($floor[1], (int)$g['gangCRYSTALS']))) {
        gang_refuse('While the chair is being minded, ' . gang_sum($floor[0], $floor[1]) . ' of the vault is not to be touched. That is ' . MCC_CHAIR_KEEP . '% of what was in it.');
    }
}

/* ---- what the members do ---- */

/** Say whether whoever minds the chair should have it. A word can be changed until it is counted. */
function chair_say(int $gang, int $me, bool $yes): array
{
    global $db;
    return gang_act($gang, $me, 'member', function () use ($db, $gang, $me, $yes): array {
        $now = time();
        $c = chair_live($gang, true);
        if ($c === null || $c['state'] !== 'vote' || (int)$c['next_at'] <= $now) {
            gang_refuse('Nobody is asking that now.');
        }
        $u = $db->row('SELECT `userid`, `gang`, `user_level`, `laston`, `daysingang` FROM `users` WHERE `userid` = ?', [$me]);
        if (!chair_voices($c, [['laston' => $now] + $u], $now)) {
            gang_refuse('This is for the people who were here before the chair went empty.');
        }
        $db->run('INSERT INTO `v4_gang_chair_says` (`chair`, `userid`, `gang`, `yes`, `at`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `yes` = VALUES(`yes`), `at` = VALUES(`at`)', [(int)$c['id'], $me, $gang, $yes ? 1 : 0, $now]);
        return ['yes' => $yes, 'until' => (int)$c['next_at'], 'name' => $c['acting_name']];
    });
}

/** Get up again. Whoever is next sits down, and it is not offered to the same person twice. */
function chair_get_up(int $gang, int $me): array
{
    global $db;
    $r = gang_act($gang, $me, 'member', function (array $g, array $people) use ($db, $gang, $me): array {
        $c = chair_live($gang, true);
        if ($c === null || (int)$g['gangACTING'] !== $me) {
            gang_refuse('You are not minding it.');
        }
        $db->exec('UPDATE `gangs` SET `gangACTING` = 0 WHERE `gangID` = ?', [$gang]);
        $db->exec('UPDATE `v4_gang_chair` SET `acting` = 0, `due` = 0, `refused` = ? WHERE `id` = ?', [chair_refused($c, $me), (int)$c['id']]);
        gang_log($gang, gang_player_link($me, $people[$me]['username']) . ' got up from the president&#039;s chair.');
        return ['id' => (int)$c['id']];
    });
    if ($r['ok']) {
        chair_step($gang);
    }
    return $r;
}

/** The list of those it is not offered to again, with one more. */
function chair_refused(array $c, int $who): string
{
    $list = array_filter(explode(',', (string)$c['refused']));
    $list[] = $who;
    return implode(',', array_slice(array_unique(array_map('intval', $list)), -15));
}

/** Somebody has gone from the gang: gang_remove() says so, with the gang locked. If they were minding the chair, somebody else has to. */
function chair_left(int $gang, int $who): void
{
    global $db;
    if ($db->exec('UPDATE `gangs` SET `gangACTING` = 0 WHERE `gangID` = ? AND `gangACTING` = ?', [$gang, $who]) === 1) {
        $db->exec('UPDATE `v4_gang_chair` SET `acting` = 0, `due` = 0 WHERE `gang` = ? AND `live` = 1', [$gang]);
        chair_book(time());
    }
}

/* ---- the steps ---- */

/** Who sits down next, out of the members: the vice-president, or whoever has been here longest. Null if there is nobody. */
function chair_next(array $c, array $g, array $rows, int $now): ?array
{
    global $db;
    $not = array_map('intval', array_filter(explode(',', (string)$c['refused'])));
    $can = array_filter($rows, fn (array $u): bool => (int)$u['gang'] === (int)$c['gang'] && (int)$u['user_level'] > 0 && (int)$u['fedjail'] === 0 && (int)$u['userid'] !== (int)$c['boss'] && !in_array((int)$u['userid'], $not, true)
        && (int)$u['laston'] > $now - MCC_CHAIR_SEEN * 86400 && chair_before((int)$u['daysingang'], (int)$c['before'], $now));
    $vice = (int)$g['gangVICEPRES'];
    usort($can, fn (array $a, array $b): int => [(int)$b['userid'] === $vice, (int)$b['daysingang'], (int)$a['userid']] <=> [(int)$a['userid'] === $vice, (int)$a['daysingang'], (int)$b['userid']]);
    foreach ($can as $u) {
        // somebody who is here for another gang is passed over, and nobody is told why
        if ($db->value("SELECT 1 FROM `v4_spies` WHERE `userid` = ? AND `live` = 1 AND `role` = 'spy' LIMIT 1", [(int)$u['userid']]) === null) {
            return $u;
        }
    }
    return null;
}

/** Count what was said: ['yes', 'no', 'of']. People who share a front door are one voice, and whoever has been thrown out since is somebody who said nothing. */
function chair_count(array $c, array $rows, int $now): array
{
    global $db;
    $voices = array_map('intval', array_column(chair_voices($c, $rows, $now), 'userid'));
    $said = array_column($db->all('SELECT `userid`, `yes` FROM `v4_gang_chair_says` WHERE `chair` = ?', [(int)$c['id']]), 'yes', 'userid');
    $of = array_combine($voices, $voices);                 // each voice => the one it counts with
    foreach (array_keys(accounts_shared($voices)) as $pair) {
        [$a, $b] = array_map('intval', explode('-', (string)$pair));
        [$to, $from] = [$of[$a], $of[$b]];
        $of = array_map(fn (int $x): int => $x === $from ? $to : $x, $of);
    }
    $doors = [];
    foreach ($of as $who => $door) {
        $doors[$door][] = isset($said[$who]) ? (int)$said[$who] : null;
    }
    $yes = count(array_filter($doors, fn (array $d): bool => in_array(1, $d, true) && !in_array(0, $d, true)));
    $no = count(array_filter($doors, fn (array $d): bool => in_array(0, $d, true)));
    $gone = [];
    foreach ($db->all("SELECT `userid`, `at`, `n` FROM `v4_gang_past` WHERE `gang` = ? AND `kind` = 'kicked' AND `at` > ?", [(int)$c['gang'], (int)$c['since']]) as $k) {
        if (!isset($of[(int)$k['userid']]) && chair_before((int)$k['n'], (int)$c['before'], (int)$k['at'])) {
            $gone[(int)$k['userid']] = true;
        }
    }
    return ['yes' => $yes, 'no' => $no, 'of' => count($doors) + count($gone)];
}

/**
 * Do whatever is due about one gang's chair. $back is the president, if it is them who has just walked in. Returns what
 * happened ('back', 'seat', 'vote', 'won', 'open', 'no', 'pass', 'off') or '' for nothing.
 */
function chair_step(int $gang, int $back = 0, ?int $now = null): string
{
    global $db;
    $now ??= time();
    // everybody who may have to be told: locked first, as gang_act() does, and in the order of their numbers
    $boss = $db->value('SELECT `boss` FROM `v4_gang_chair` WHERE `gang` = ? AND `live` = 1', [$gang]);
    if ($boss === null) {
        return '';
    }
    $boss = (int)$boss;
    $ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `gang` = ?', [$gang]), 'userid'));
    return (string)$db->transaction(function () use ($db, $gang, $ids, $boss, $back, $now): string {
        $rows = gang_lock('SELECT `userid`, `username`, `user_level`, `gang`, `daysingang`, `laston`, `fedjail` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', [$boss, ...$ids]);
        $g = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
        $c = chair_live($gang, true);
        if ($c === null) {
            return '';
        }
        if ($g === null || (int)$g['gangPRESIDENT'] !== (int)$c['boss']) {              // the gang is no more, or the chair changed hands some other way
            chair_end($c, 'off', $now);
            return 'off';
        }
        $old = $rows[(int)$c['boss']] ?? null;
        $here = $old !== null && (int)$old['gang'] === $gang;
        if ($here && ((int)$old['laston'] > (int)$c['since'] || $back === (int)$c['boss'])) {
            return chair_back($c, $g, $rows, $now);
        }
        if ((int)$c['due'] > $now) {
            return '';
        }
        $sits = $rows[(int)$c['acting']] ?? null;
        $sitting = (int)$g['gangACTING'] > 0 && (int)$g['gangACTING'] === (int)$c['acting'] && $sits !== null && (int)$sits['gang'] === $gang && (int)$sits['laston'] > $now - MCC_CHAIR_LOST * 86400;
        if ($c['state'] === 'told' ? (int)$c['next_at'] <= $now : !$sitting) {
            return chair_seat($c, $g, $rows, $now);
        }
        $at = (int)$c['next_at'];
        if ($at > $now) {
            chair_set($c, ['due' => min($at, $now + 86400)]);
            return '';
        }
        $who = gang_player_link((int)$c['acting'], (string)$c['acting_name']);
        $was = e((string)$c['boss_name']);
        if ($c['state'] === 'held') {
            $until = $now + (MCC_CHAIR_DAYS['count'] - MCC_CHAIR_DAYS['vote']) * 86400;
            $db->exec('DELETE FROM `v4_gang_chair_says` WHERE `chair` = ?', [(int)$c['id']]);
            chair_set($c, ['state' => 'vote', 'next_at' => $until, 'due' => min($until, $now + 86400)]);
            gang_log($gang, "{$who} has minded the chair since " . date('j F', (int)$c['sat']) . ". The gang is asked whether it should be for good.");
            chair_tell($c, $rows, "Your gang has to say whether {$who} keeps the president&#039;s chair. Until " . date('l j F', $until) . ". <a href='yourgang.php?action=chair'>Have your say</a>",
                "Should {$c['acting_name']} keep the chair? You have until " . date('l', $until) . ' to say.');
            chair_word($c, $rows, "Your gang is being asked whether {$who} should have your chair for good. Open the door, and it is still yours. <a href='yourgang.php?action=chair'>The chair</a>");
            return 'vote';
        }
        if ($c['state'] === 'vote') {
            $n = chair_count($c, $rows, $now);
            $said = "{$n['yes']} for and {$n['no']} against, out of {$n['of']}";
            $n['counted'] = $c['counted'] = $now;
            if ($n['yes'] * 2 > $n['of']) {
                $on = $now + (MCC_CHAIR_DAYS['pass'] - MCC_CHAIR_DAYS['count']) * 86400;
                chair_set($c, $n + ['state' => 'won', 'next_at' => $on, 'due' => min($on, $now + 86400)]);
                gang_log($gang, "It was counted: {$said}. {$who} has the chair for good on " . date('l j F', $on) . ", unless {$was} is back first.");
                chair_tell($c, $rows, "Your gang has decided, {$said}. {$who} has the president&#039;s chair for good on " . date('l j F', $on) . ", unless {$was} is back first. <a href='yourgang.php?action=chair'>The chair</a>",
                    "It was counted, {$said}. {$c['acting_name']} has the chair for good on " . date('l j F', $on) . ", unless {$c['boss_name']} is back first.");
                chair_word($c, $rows, "Your gang has decided to give your chair to {$who} on " . date('l j F', $on) . ". Until then it is yours the moment you walk in. <a href='yourgang.php?action=chair'>The chair</a>");
                return 'won';
            }
            if ($n['no'] * 2 > $n['of']) {
                gang_log($gang, "It was counted: {$said}. {$who} is not to have the chair.");
                chair_tell($c, $rows, "Your gang has decided, {$said}: {$who} is not to have the president&#039;s chair. <a href='yourgang.php?action=chair'>The chair</a>", "It was counted, {$said}. {$c['acting_name']} is not to have the chair.");
                $c['refused'] = chair_refused($c, (int)$c['acting']);
                chair_set($c, $n + ['refused' => $c['refused']]);
                chair_seat($c, $g, $rows, $now);
                return 'no';
            }
            $c['state'] = 'held';
            $on = chair_dates($c)['vote'];
            chair_set($c, $n + ['state' => 'held', 'next_at' => $on, 'due' => $now + 86400]);
            gang_log($gang, "It was counted: {$said}. That is not enough to settle it, so {$who} goes on minding the chair.");
            chair_tell($c, $rows, "Your gang could not decide about the president&#039;s chair: {$said}, and it takes more than half. {$who} goes on minding it, and you are asked again on " . date('l j F', $on) . ". <a href='yourgang.php?action=chair'>The chair</a>",
                "It was counted, {$said}. Not enough to settle it. We are asked again on " . date('l j F', $on) . '.');
            return 'open';
        }
        return chair_pass($c, $g, $rows, $now);
    });
}

/** Write to the row. */
function chair_set(array $c, array $set): void
{
    global $db;
    $db->exec('UPDATE `v4_gang_chair` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `id` = ?', [...array_values($set), (int)$c['id']]);
}

/** Tell every player in the gang but the old president, and leave a line in its chat. */
function chair_tell(array $c, array $rows, string $html, string $text): void
{
    foreach ($rows as $id => $u) {
        if ((int)$u['gang'] === (int)$c['gang'] && (int)$u['user_level'] > 0 && $id !== (int)$c['boss']) {
            event_add($id, $html);
        }
    }
    chat_notice("g{$c['gang']}", $text, 'chair');
}

/** And a word to the old president. An event goes on to their phone, if they have asked for that (Push.php). */
function chair_word(array $c, array $rows, string $html): void
{
    if (isset($rows[(int)$c['boss']]) && (int)$rows[(int)$c['boss']]['gang'] === (int)$c['gang']) {
        event_add((int)$c['boss'], $html);
    }
}

function chair_end(array $c, string $how, int $now): void
{
    global $db;
    chair_set($c, ['live' => null, 'state' => $how, 'ended' => $now, 'due' => 0]);
    $db->exec('UPDATE `gangs` SET `gangACTING` = 0 WHERE `gangID` = ?', [(int)$c['gang']]);
}

/** The president is back in time: they sit down, and that is that. */
function chair_back(array $c, array $g, array $rows, int $now): string
{
    chair_end($c, 'back', $now);
    $boss = gang_player_link((int)$c['boss'], (string)$c['boss_name']);
    $sat = (int)$c['seated'] > 0;
    $who = (int)$c['acting'] > 0 ? gang_player_link((int)$c['acting'], (string)$c['acting_name']) : '';
    gang_log((int)$c['gang'], $sat ? "{$boss} came back and sat down in the president&#039;s chair." . ($who !== '' ? " {$who} had minded it." : '') : "{$boss} came back before anybody had to mind the chair.");
    chair_tell($c, $rows, $sat ? "{$boss} is back, and has the president&#039;s chair of your gang again." : "{$boss} is back. Nobody has to mind your gang&#039;s chair.", "{$c['boss_name']} is back" . ($sat ? ', and sits down where they always sat.' : '. The chair is taken.'));
    chair_word($c, $rows, ($sat ? "Your gang kept your chair for you" . ($who !== '' ? ", and {$who} minded it" : '') . '. You are the president, as before.' : 'Your gang was beginning to wonder. The chair is yours, as before.') . " <a href='yourgang.php?action=chair'>What happened while you were out</a>");
    return 'back';
}

/** Somebody sits down to mind it, or, with nobody to do it, it is tried again tomorrow. */
function chair_seat(array $c, array $g, array $rows, int $now): string
{
    global $db;
    $gang = (int)$c['gang'];
    if ((int)$c['before'] === 0) {
        $c['before'] = (int)$c['since'];
        if (chair_voices($c, $rows, $now) === []) {               // nobody is left from before: a month will do
            $c['before'] = max((int)$c['since'], (int)$c['told'] - MCC_CHAIR_MONTH * 86400);
        }
    }
    $u = chair_next($c, $g, $rows, $now);
    $was = $rows[(int)$c['acting']] ?? null;
    if ($u === null) {
        if ((int)$g['gangACTING'] > 0) {
            gang_log($gang, 'Nobody is minding the president&#039;s chair.');
        }
        $db->exec('UPDATE `gangs` SET `gangACTING` = 0 WHERE `gangID` = ?', [$gang]);
        chair_set($c, ['state' => 'told', 'before' => (int)$c['seated'] > 0 ? (int)$c['before'] : 0, 'acting' => 0, 'acting_name' => '', 'next_at' => $now + 86400, 'due' => $now + 86400]);
        return '';
    }
    $id = (int)$u['userid'];
    $first = (int)$c['seated'] === 0;
    $c = ['state' => 'held', 'acting' => $id, 'acting_name' => (string)$u['username'], 'sat' => $now] + $c;
    $on = chair_dates($c)['vote'];
    $db->exec('DELETE FROM `v4_gang_chair_says` WHERE `chair` = ?', [(int)$c['id']]);
    $db->exec('UPDATE `gangs` SET `gangACTING` = ? WHERE `gangID` = ?', [$id, $gang]);
    chair_set($c, ['state' => 'held', 'before' => (int)$c['before'], 'acting' => $id, 'acting_name' => (string)$u['username'], 'sat' => $now, 'next_at' => $on, 'due' => $now + 86400]
        + ($first ? ['seated' => $now, 'money_was' => max(0, (int)$g['gangMONEY']), 'gold_was' => max(0, (int)$g['gangCRYSTALS'])] : []));
    $who = gang_player_link($id, (string)$u['username']);
    $why = $id === (int)$g['gangVICEPRES'] ? 'as vice-president' : 'having been here the longest';
    $boss = gang_player_link((int)$c['boss'], (string)$c['boss_name']);
    gang_log($gang, "{$who} is minding the president&#039;s chair, {$why}" . ($first ? ". Nobody has seen {$boss} since " . date('j F', (int)$c['since']) : ($was !== null && (int)$was['userid'] !== $id ? ', after ' . gang_player_link((int)$was['userid'], (string)$was['username']) : '')) . '.');
    chair_tell($c, $rows, "{$who} is minding the president&#039;s chair of your gang, {$why}. {$boss} can have it back by walking in. <a href='yourgang.php?action=chair'>What that means</a>", "{$u['username']} is minding the chair, " . $why . ". {$c['boss_name']} can have it back by walking in.");
    if ($first) {
        chair_word($c, $rows, "{$who} is minding your gang while you are out. Walk in, and the chair is yours again. <a href='yourgang.php?action=chair'>The chair</a>");
    }
    return 'seat';
}

/** The chair changes hands. The old president stays in the gang, and everybody can see what they were. */
function chair_pass(array $c, array $g, array $rows, int $now): string
{
    global $db;
    [$gang, $id, $old] = [(int)$c['gang'], (int)$c['acting'], (int)$c['boss']];
    chair_end($c, 'passed', $now);
    $db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ?, `gangVICEPRES` = IF(`gangVICEPRES` = ?, ?, `gangVICEPRES`) WHERE `gangID` = ?', [$id, $old, $id, $gang]);
    $db->exec('DELETE FROM `v4_gang_posts` WHERE `userid` = ?', [$id]);          // an office is more than any rank
    house_note($gang, 'boss', $id, (string)$c['acting_name'], 0, (string)$c['boss_name']);
    [$who, $was] = [gang_player_link($id, (string)$c['acting_name']), gang_player_link($old, (string)$c['boss_name'])];
    gang_log($gang, "{$who} is president now. The gang decided it, {$c['yes']} for and {$c['no']} against out of {$c['of']}, after {$was} had been gone since " . date('j F', (int)$c['since']) . '.');
    chair_tell($c, $rows, "{$who} is president of your gang now. {$was} keeps their place in it. <a href='yourgang.php?action=chair'>How it was decided</a>", "{$c['acting_name']} is president now. {$c['boss_name']} keeps a place here, whenever they want it.");
    chair_word($c, $rows, "Your gang has given the president&#039;s chair to {$who}. Your place in it was kept, and nobody has forgotten whose chair it was. <a href='yourgang.php?action=chair'>How it was decided</a>");
    wire_post('gang', $id, 'was given the chair of ' . gang_plain($g['gangNAME']) . ' by its members');
    return 'pass';
}

/** The president has left the chair to somebody by their own hand: there is nothing to mind. gang_appoint() says so, with the gang locked. */
function chair_moot(int $gang): void
{
    global $db;
    $db->exec("UPDATE `v4_gang_chair` SET `live` = NULL, `state` = 'off', `ended` = ? WHERE `gang` = ? AND `live` = 1", [time(), $gang]);
    $db->exec('UPDATE `gangs` SET `gangACTING` = 0 WHERE `gangID` = ?', [$gang]);
}

/**
 * The phone of a president who has been away too long for the round to look at them (PUSH_FORGET in Push.php): once when the
 * others are asked, once when they have answered. Gives [player, words] to whoever moves the row on, or null. In their quiet hours it waits.
 */
function chair_ring(int $gang, ?int $now = null): ?array
{
    global $db;
    $now ??= time();
    $c = chair_live($gang);
    if ($c === null || !in_array($c['state'], ['vote', 'won'], true) || $c['rung'] === $c['state']) {
        return null;
    }
    $p = push_prefs((int)$c['boss']);
    if ($p === null || !in_array('people', $p['kinds'], true) || (int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [(int)$c['boss']], 0) !== $gang) {
        return null;
    }
    $quiet = push_quiet_until((int)$p['quiet_from'], (int)$p['quiet_to'], (string)$p['zone'], $now);
    if ($quiet > 0) {
        chair_set($c, ['due' => min((int)$c['due'], $quiet)]);
        chair_book($quiet);
        return null;
    }
    if ($db->exec('UPDATE `v4_gang_chair` SET `rung` = `state` WHERE `id` = ? AND `state` = ? AND `rung` <> `state`', [(int)$c['id'], $c['state']]) !== 1) {
        return null;
    }
    return [(int)$c['boss'], ['title' => 'Your chair', 'url' => 'yourgang.php?action=chair', 'count' => 1, 'body' => $c['state'] === 'vote'
        ? "Your gang is deciding whether {$c['acting_name']} keeps it. Walk in, and it is still yours."
        : "{$c['acting_name']} has it from " . date('l j F', (int)$c['next_at']) . '. Walk in before then, and it is still yours.']];
}

/* ---- the clock ---- */

/** Something falls due at this moment. */
function chair_book(int $at): void
{
    global $db, $set;
    if ($at < (int)($set['engine_chair_due'] ?? 0)) {
        $set['engine_chair_due'] = (string)$at;
    }
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_chair_due' AND CAST(`conf_value` AS UNSIGNED) > ?", [(string)$at, $at]);
}

/** On every page: nothing, unless something is due, or somebody has been gone so long that their own chair may be the one that is minded. */
function chair_watch(array $ir): string
{
    global $db, $set;
    $now = time();
    if ((int)$ir['gang'] > 0 && (int)$ir['laston'] > 0 && (int)$ir['laston'] < $now - (MCC_CHAIR_DAYS['told'] - 1) * 86400 && $db->value('SELECT 1 FROM `v4_gang_chair` WHERE `gang` = ? AND `live` = 1 AND `boss` = ?', [(int)$ir['gang'], (int)$ir['userid']]) !== null) {
        backstage(fn () => chair_step((int)$ir['gang'], (int)$ir['userid']));
    }
    if ((int)($set['engine_chair_due'] ?? PHP_INT_MAX) <= $now) {
        chair_tick();
    }
    return '';
}
$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'chair_watch');

/** Whatever has come due, and every gang whose president has gone quiet. Whoever moves the setting on does the work. */
function chair_tick(?int $now = null): bool
{
    global $db, $set;
    $now ??= time();
    $asked = $db->num_queries;
    $due = (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_chair_due'", [], '');
    if ($due === '' || (int)$due > $now || $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_chair_due' AND `conf_value` = ?", [(string)($now + 30), $due]) !== 1) {
        return false;
    }
    foreach ($db->all('SELECT `gang` FROM `v4_gang_chair` WHERE `live` = 1 AND `due` <= ? ORDER BY `due` LIMIT 6', [$now]) as $c) {
        backstage(fn () => chair_step((int)$c['gang'], 0, $now));
        if (function_exists('fastcgi_finish_request') && clock_can_finish() && ($ring = backstage(fn () => chair_ring((int)$c['gang'], $now))) !== null) {
            register_shutdown_function(function () use ($ring): void {               // nobody waits for a phone (as in push_maybe())
                fastcgi_finish_request();
                backstage(fn () => push_send(...$ring));
            });
        }
    }
    foreach (chair_quiet($now) as $gang) {
        backstage(fn () => chair_begin($gang, $now));
    }
    $next = min($now + 6 * 3600, (int)($db->value('SELECT MIN(`due`) FROM `v4_gang_chair` WHERE `live` = 1') ?? PHP_INT_MAX));
    $set['engine_chair_due'] = (string)max($now + 60, $next);
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_chair_due' AND `conf_value` = ?", [$set['engine_chair_due'], (string)($now + 30)]);
    $GLOBALS['MCC_CLOCK_QUERIES'] = (int)($GLOBALS['MCC_CLOCK_QUERIES'] ?? 0) + $db->num_queries - $asked;         // the city's work, not the page's (header.php)
    return true;
}

/** Players' gangs whose president has not been seen for ten days, or is not in the gang at all, while somebody else still is. */
function chair_quiet(int $now, int $gang = 0): array
{
    global $db;
    return array_map('intval', array_column($db->all('SELECT `g`.`gangID` FROM `gangs` AS `g` LEFT JOIN `users` AS `u` ON `u`.`userid` = `g`.`gangPRESIDENT` AND `u`.`gang` = `g`.`gangID`
        WHERE (`u`.`userid` IS NULL OR `u`.`user_level` > 0 AND `u`.`laston` BETWEEN 1 AND ?) ' . ($gang > 0 ? 'AND `g`.`gangID` = ' . $gang : '') . '
        AND NOT EXISTS (SELECT 1 FROM `v4_resident_gangs` AS `r` WHERE `r`.`gang` = `g`.`gangID`) AND NOT EXISTS (SELECT 1 FROM `v4_gang_chair` AS `c` WHERE `c`.`gang` = `g`.`gangID` AND `c`.`live` = 1)
        AND EXISTS (SELECT 1 FROM `users` AS `m` WHERE `m`.`gang` = `g`.`gangID` AND `m`.`userid` <> `g`.`gangPRESIDENT` AND `m`.`user_level` > 0 AND `m`.`laston` > ?) ORDER BY `g`.`gangID` LIMIT 6',
        [$now - MCC_CHAIR_DAYS['told'] * 86400, $now - MCC_CHAIR_SEEN * 86400]), 'gangID'));
}

/** Nobody has seen the president: say so, to them and to everybody, with the day somebody else sits down. */
function chair_begin(int $gang, int $now): bool
{
    global $db;
    $boss = (int)$db->value('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$gang], 0);
    $ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `gang` = ?', [$gang]), 'userid'));
    return (bool)$db->transaction(function () use ($db, $gang, $boss, $ids, $now): bool {
        $rows = gang_lock('SELECT `userid`, `username`, `user_level`, `gang`, `daysingang`, `laston`, `fedjail` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', [$boss, ...$ids]);
        $g = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
        if ($g === null || (int)$g['gangPRESIDENT'] !== $boss || chair_quiet($now, $gang) === []) {
            return false;                                      // they have walked in, or somebody else has just seen to it
        }
        $here = isset($rows[$boss]) && (int)$rows[$boss]['gang'] === $gang;
        $name = (string)($rows[$boss]['username'] ?? 'The president');
        $c = ['gang' => $gang, 'boss' => $boss, 'boss_name' => $name, 'since' => $here ? (int)$rows[$boss]['laston'] : $now - MCC_CHAIR_DAYS['told'] * 86400, 'told' => $now, 'sat' => 0, 'counted' => 0, 'state' => 'told', 'next_at' => 0];
        $at = chair_dates($c)['seat'];
        $db->insert('v4_gang_chair', ['next_at' => $at, 'due' => $at] + $c);
        $days = intdiv($now - $c['since'], 86400);
        $gone = $here ? 'Nobody has seen ' . gang_player_link($boss, $name) . " for {$days} days." : 'Your gang has no president any more.';
        gang_log($gang, ($here ? $gone : 'The gang has no president any more.') . ' On ' . date('l j F', $at) . ' somebody minds the chair for them.');
        chair_tell($c, $rows, "{$gone} If that is still so on " . date('l j F', $at) . ", somebody minds your gang&#039;s chair for them. <a href='yourgang.php?action=chair'>How it goes</a>", ($here ? "Nobody has seen {$name} for {$days} days." : 'We have no president any more.') . ' On ' . date('l', $at) . ' somebody minds the chair.');
        chair_word($c, $rows, "Your gang has not seen you for {$days} days. On " . date('l j F', $at) . " somebody else minds your chair. Look in before then, and nothing happens. <a href='yourgang.php'>Your gang</a>");
        chair_book($at);
        return true;
    });
}
