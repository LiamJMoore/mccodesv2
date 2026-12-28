<?php
declare(strict_types=1);

/**
 * LMCodes: the other side of the letter: how a gang finds out who is writing home.
 *
 * TRACES are for whoever may throw people out (the 'kick' power): each says one true thing about the person who left it.
 *
 * A STORY is told in three versions, each to some of the members. A spy who passes theirs on has it turn up some hours later in
 * the wrong street, and only the people who heard that version could have sent it. A spy who asks around first finds out that
 * nobody else heard it quite like that, and leaves a trace in the asking.
 *
 * A HEARING is where members decide. It takes two warm traces to call one. It lasts a day, everybody has a vote, and more have
 * to say yes than no. Guilty and true: out of the door, with what the caller asked for: nothing more, a fine (at most
 * MCC_SPY_FINE of what they have on them, and of a day's work), or an hour in hospital. Guilty and wrong: they stay, the vault
 * makes it up to them, and whoever called it holds their tongue for a week. Somebody new to the city is only ever shown the door.
 *
 * A gang of residents does the same by reckoning: spy_resident_desk(). It sees the traces and nothing else, and what a member
 * has done for the gang this week speaks for them. Residents are sent into players' gangs too, by spy_recruit(), but only
 * into one that has said it is taking people in, never more than three, and never saying which of them is honest.
 */
const MCC_SPY_CASE = 2;                    // warm traces before anybody can be accused
const MCC_SPY_HEARING = 86400;             // how long a hearing lasts, unless everybody has voted
const MCC_SPY_HEARING_EVERY = 2 * 86400;   // from the end of one to the next in the same gang
const MCC_SPY_PERSON_EVERY = 14 * 86400;   // before the same member can be accused again
const MCC_SPY_TONGUE = 7 * 86400;          // before somebody who accused the wrong person can accuse again
const MCC_SPY_FINE = [15, 10];             // at most this percent of a day's work, and of the cash they have on them
const MCC_SPY_WARD = 60;                   // minutes
const MCC_SPY_SORRY = [10, 10];            // to the wrongly accused: percent of a day's work, and at most this percent of the vault
const MCC_SPY_NEW = [5, 3 * 86400];        // under this level or this new to the city, only the door
const MCC_SPY_STORY_EVERY = 3 * 86400;     // from one story to the next
const MCC_SPY_STORY_DAYS = 2;              // how long it is worth repeating
const MCC_SPY_STORY_COST = 500;            // from the vault for each person told: these things are said over a drink
const MCC_SPY_STORY_BACK = [2 * 3600, 6 * 3600];       // how long it takes to turn up
const MCC_SPY_SENTENCES = ['door' => ['The door', 'They are out, and everybody knows why'], 'fine' => ['A fine', 'Out, and a little lighter'], 'ward' => ['The ward', 'Out, by way of an hour in hospital']];
const MCC_SPY_ANSWERS = ['work' => ['Point at what you have done', 'I have done more for this house this week than most of the people sitting down.'], 'calm' => ['Say nothing much', 'Look at the papers again. Take your time. I will be here.'],
    'angry' => ['Take offence', 'Which of you is going to say it to me standing up?']];
const MCC_SPY_GUESTS = 3;                  // residents a players' gang will be asked to take, in all
const MCC_SPY_RESPECT = 5;                 // to a players' gang that finds out a resident

/* ---- what the desk knows ---- */

/** The warm traces in a gang, latest first. */
function spy_gang_traces(int $gang, ?int $now = null): array
{
    global $db;
    $now ??= time();
    return $db->all('SELECT `id`, `at`, `kind`, `clue`, `text`, `fits` FROM `v4_spy_traces` WHERE `gang` = ? AND `at` > ? AND `at` <= ? ORDER BY `at` DESC, `id` DESC LIMIT 30', [$gang, $now - MCC_SPY_WARM, $now]);
}

/** The hearing that is on in a gang, or null. */
function spy_hearing(int $gang): ?array
{
    global $db;
    return $db->row('SELECT * FROM `v4_spy_hearings` WHERE `gang` = ? AND `live` = 1', [$gang]);
}

/* ---- a story ---- */

/** Tell a story three ways. $who is [member => 0, 1 or 2]; anybody left out hears nothing. */
function spy_plant(int $gang, int $by, string $bait, array $who, ?int $now = null): array
{
    global $db;
    $now ??= time();
    return gang_act($gang, $by, 'kick', function (array $g, array $people) use ($db, $gang, $by, $bait, $who, $now): array {
        if (!isset(MCC_SPY_BAITS[$bait])) {
            gang_refuse('Tell them what?');
        }
        if ((int)$db->value('SELECT MAX(`at`) FROM `v4_spy_stories` WHERE `gang` = ?', [$gang], 0) > $now - MCC_SPY_STORY_EVERY) {
            gang_refuse('They have only just had the last one. Leave it a few days, or they will wonder why you talk so much.');
        }
        $members = array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `gang` = ?', [$gang]), 'userid'));
        $told = [];
        foreach ($who as $id => $way) {
            if (in_array((int)$id, $members, true) && (int)$id !== $by && in_array((int)$way, [0, 1, 2], true)) {
                $told[(int)$id] = (int)$way;
            }
        }
        if (count(array_unique($told)) < 2) {
            gang_refuse('A story is only any use if at least two people hear it differently.');
        }
        $cost = MCC_SPY_STORY_COST * count($told);
        if (!vault_take($gang, $cost)) {
            gang_refuse('The drinks come to ' . money_formatter($cost) . ', and the vault does not hold it.');
        }
        spy_story($gang, $by, $bait, $told, $now);
        gang_log_once($gang, gang_player_link($by, $people[$by]['username']) . ' stood a few people a drink, for ' . money_formatter($cost) . '.');
        return ['cost' => $cost, 'count' => count($told)];
    });
}

/** Write a story down, and put a version in the ear of any agent who was there to hear it. Nobody is told that it did. */
function spy_story(int $gang, int $by, string $bait, array $told, int $now): int
{
    global $db;
    $day = date('l', $now + random_int(2, 5) * 86400);
    $id = $db->insert('v4_spy_stories', ['gang' => $gang, 'userid' => $by, 'at' => $now, 'until' => $now + MCC_SPY_STORY_DAYS * 86400, 'bait' => $bait, 'told' => json_encode(['day' => $day, 'who' => $told])]);
    foreach ($db->all("SELECT `id`, `userid` FROM `v4_spies` WHERE `target` = ? AND `live` = 1 AND `state` = 'in' AND `role` = 'spy'", [$gang]) as $s) {
        if (isset($told[(int)$s['userid']])) {
            $db->exec("UPDATE `v4_spy_told` SET `state` = 'left' WHERE `spy` = ? AND `state` = 'new'", [(int)$s['id']]);          // the last thing they heard is the one they remember
            $db->insert('v4_spy_told', ['spy' => (int)$s['id'], 'at' => $now, 'until' => $now + MCC_SPY_STORY_DAYS * 86400, 'text' => spy_say($bait, $told[(int)$s['userid']], $day), 'story' => $id]);
        }
    }
    return $id;
}

/** The gang's latest stories, with their three versions put into words. */
function spy_stories(int $gang, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $out = [];
    foreach ($db->all('SELECT * FROM `v4_spy_stories` WHERE `gang` = ? ORDER BY `id` DESC LIMIT 3', [$gang]) as $s) {
        $t = json_decode((string)$s['told'], true);
        if (!isset(MCC_SPY_BAITS[$s['bait']]) || !is_array($t['who'] ?? null)) {
            continue;                                                // not something anybody here told
        }
        $t += ['day' => ''];
        $ways = [];
        foreach ([0, 1, 2] as $w) {
            $ways[$w] = ['text' => spy_say($s['bait'], $w, (string)$t['day']), 'who' => array_map('intval', array_keys(array_filter($t['who'], fn ($x): bool => (int)$x === $w)))];
        }
        $out[] = ['id' => (int)$s['id'], 'at' => (int)$s['at'], 'until' => (int)$s['until'], 'ways' => $ways, 'back' => (int)$s['back_at'] > 0 && (int)$s['back_at'] <= $now ? (int)$s['back'] : -1];
    }
    return $out;
}

/** A story has been passed on. It turns up in a few hours, and with it the list of everybody who heard it told that way. */
function spy_came_back(array $m, int $story, int $now): void
{
    global $db;
    $s = $db->row('SELECT * FROM `v4_spy_stories` WHERE `id` = ? FOR UPDATE', [$story]);
    $who = json_decode((string)($s['told'] ?? ''), true)['who'] ?? [];
    $way = $who[(int)$m['userid']] ?? null;
    if ($way === null || (int)$s['back'] !== -1) {
        return;
    }
    $at = $now + random_int(...MCC_SPY_STORY_BACK);
    $db->exec('UPDATE `v4_spy_stories` SET `back` = ?, `back_at` = ? WHERE `id` = ?', [$way, $at, $story]);
    $w = spy_words()['traces']['story'];
    $heard = array_map('intval', array_keys(array_filter($who, fn ($x): bool => (int)$x === (int)$way)));
    $db->insert('v4_spy_traces', ['gang' => (int)$m['target'], 'spy' => (int)$m['id'], 'at' => $at, 'kind' => 'story', 'clue' => 'heard', 'text' => strtr($w[random_int(0, count($w) - 1)], ['{what}' => MCC_SPY_BAITS[$s['bait']]['ways'][(int)$way]]), 'fits' => implode(',', $heard)]);
}

/* ---- a hearing ---- */

/** Call one. $by needs the 'kick' power and a case; the sentence is said beforehand, so that everybody knows what they are voting for. */
function spy_accuse(int $gang, int $by, int $who, string $sentence, ?int $now = null): array
{
    global $db;
    $now ??= time();
    return gang_act($gang, $by, 'kick', function (array $g, array $people) use ($db, $gang, $by, $who, $sentence, $now): array {
        if ($who === $by || (int)($people[$who]['gang'] ?? 0) !== $gang) {
            gang_refuse('That is nobody you can accuse.');
        }
        if ($who === (int)$g['gangPRESIDENT']) {
            gang_refuse('The president sits at the head of the table. There is nobody to stand them in front of.');
        }
        if (!isset(MCC_SPY_SENTENCES[$sentence])) {
            gang_refuse('Say what happens to them if it is true.');
        }
        if (count(spy_gang_traces($gang, $now)) < MCC_SPY_CASE) {
            gang_refuse('You have a feeling and not a case. It takes ' . MCC_SPY_CASE . ' traces that are still warm.');
        }
        $last = $db->row('SELECT MAX(`ends`) AS `ends`, COALESCE(MAX(`live`), 0) AS `live`, MAX(IF(`accused` = ?, `at`, 0)) AS `them`, MAX(IF(`caller` = ? AND `state` = \'wrong\', `at`, 0)) AS `mine` FROM `v4_spy_hearings` WHERE `gang` = ?', [$who, $by, $gang]);
        $why = match (true) {
            (int)$last['live'] === 1 => 'There is a hearing on already. One at a time.',
            (int)$last['ends'] > $now - MCC_SPY_HEARING_EVERY => 'The chairs from the last one are still out. Leave it two days.',
            (int)$last['them'] > $now - MCC_SPY_PERSON_EVERY => 'They have been heard this fortnight, and that is enough for anybody.',
            (int)$last['mine'] > $now - MCC_SPY_TONGUE => 'You accused the wrong person not a week ago. Somebody else can call the next one.',
            default => null,
        };
        if ($why !== null) {
            gang_refuse($why);
        }
        spy_hearing_open($g, $people[$who], $by, (string)$people[$by]['username'], $sentence, $now);
        return ['name' => $people[$who]['username']];
    }, [$who]);
}

function spy_hearing_open(array $g, array $who, int $by, string $by_name, string $sentence, int $now): int
{
    global $db;
    $gang = (int)$g['gangID'];
    $id = $db->insert('v4_spy_hearings', ['gang' => $gang, 'accused' => (int)$who['userid'], 'name' => $who['username'], 'caller' => $by, 'caller_name' => $by_name, 'at' => $now, 'ends' => $now + MCC_SPY_HEARING, 'sentence' => $sentence]);
    gang_log($gang, 'The chairs are out. ' . e($by_name) . ' says that ' . gang_player_link((int)$who['userid'], $who['username']) . " writes to somebody outside. <a href='spy.php#hearing'>Everybody has a vote</a>.");
    if (!resident_named($who['username'])) {
        event_add((int)$who['userid'], 'Your gang has put the chairs out, and one of them is facing the others. That one is yours. ' . e($by_name) . " says you write to somebody outside. <a href='spy.php#hearing'>Answer them</a>");
    }
    return $id;
}

/** One vote each, and not for the one in the chair. When the last is in, it is over. */
function spy_vote(int $userid, int $hearing, bool $guilty): array|string
{
    global $db;
    $out = $db->transaction(function () use ($db, $userid, $hearing, $guilty): array|string {
        $me = $db->row('SELECT `userid`, `gang` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $h = $db->row('SELECT * FROM `v4_spy_hearings` WHERE `id` = ? AND `live` = 1 FOR UPDATE', [$hearing]);
        if ($h === null || $me === null || (int)$me['gang'] !== (int)$h['gang'] || (int)$h['ends'] <= time()) {
            return 'That is not on any more.';
        }
        if ((int)$h['accused'] === $userid) {
            return 'You are the one sitting down.';
        }
        if ($db->exec('INSERT IGNORE INTO `v4_spy_votes` (`hearing`, `userid`, `guilty`) VALUES (?, ?, ?)', [$hearing, $userid, $guilty ? 1 : 0]) !== 1) {
            return 'You have had your say.';
        }
        $db->exec('UPDATE `v4_spy_hearings` SET `yes` = `yes` + ?, `no` = `no` + ? WHERE `id` = ?', [$guilty ? 1 : 0, $guilty ? 0 : 1, $hearing]);
        $left = (int)$db->value('SELECT COUNT(*) FROM `users` AS `u` WHERE `u`.`gang` = ? AND `u`.`user_level` <> 0 AND `u`.`userid` <> ? AND NOT EXISTS (SELECT 1 FROM `v4_spy_votes` AS `v` WHERE `v`.`hearing` = ? AND `v`.`userid` = `u`.`userid`)', [(int)$h['gang'], (int)$h['accused'], $hearing], 0);
        // a gang that residents run is not finished until its residents have had their evening over it
        $theirs = $db->value('SELECT 1 FROM `v4_resident_gangs` WHERE `gang` = ?', [(int)$h['gang']]) !== null;
        return ['guilty' => $guilty, 'last' => $left === 0 && !$theirs];
    });
    if (is_array($out) && $out['last']) {
        $out['end'] = spy_hearing_settle($hearing);
    }
    return $out;
}

function spy_hearing_answer(int $userid, int $hearing, string $answer): array|string
{
    global $db;
    if (!isset(MCC_SPY_ANSWERS[$answer])) {
        return 'Say something, or do not.';
    }
    return $db->exec("UPDATE `v4_spy_hearings` SET `answer` = ? WHERE `id` = ? AND `live` = 1 AND `accused` = ? AND `answer` = ''", [$answer, $hearing, $userid]) === 1 ? ['answer' => $answer] : 'You have said what you had to say.';
}

/**
 * How a hearing in front of residents will go, out of a hundred: over fifty is guilty. What the traces say against somebody,
 * and what they have done for the gang this week, their answer, and how the players in the gang have voted, for them.
 */
function spy_mood(array $h, array $traces, int $work): int
{
    $against = 0;
    foreach ($traces as $t) {
        if (in_array((int)$h['accused'], array_map('intval', explode(',', (string)$t['fits'])), true)) {
            $against += $t['kind'] === 'story' ? 30 : 12;
        }
    }
    $said = ['work' => -(int)min(15, $work / 8), 'calm' => -10, 'angry' => $against <= 40 ? -20 : 10, '' => 5][$h['answer']] ?? 0;
    return max(0, min(100, $against - (int)min(35, $work / 4) + $said + 10 * ((int)$h['yes'] - (int)$h['no'])));
}

/**
 * The end of a hearing. More yes than no, and at least two votes where there are two to cast. If they were right the spy is
 * out, their purse goes home, and any treaty that said no spies is broken by whoever sent them. If they were wrong the vault
 * says sorry. Returns how it ended: 'guilty', 'wrong', 'clear' or 'ran'; '' if somebody else has settled it.
 */
function spy_hearing_settle(int $id, ?int $now = null): string
{
    global $db;
    $now ??= time();
    $h = $db->row('SELECT * FROM `v4_spy_hearings` WHERE `id` = ? AND `live` = 1', [$id]);
    if ($h === null) {
        return '';
    }
    [$gang, $who] = [(int)$h['gang'], (int)$h['accused']];
    $handler = (int)$db->value("SELECT `handler` FROM `v4_spies` WHERE `userid` = ? AND `live` = 1 AND `target` = ? AND `role` = 'spy'", [$who, $gang], 0);
    $told = 0;
    $state = $db->transaction(function () use ($db, $id, $gang, $who, $handler, $now, &$told): string {
        $told = 0;
        $people = gang_lock('SELECT `userid`, `username`, `level`, `gang`, `money`, `hospital`, `signedup`, `user_level` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', array_filter([$who, $handler]) ?: [0]);
        $g = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
        $h = $db->row('SELECT * FROM `v4_spy_hearings` WHERE `id` = ? AND `live` = 1 FOR UPDATE', [$id]);
        if ($h === null) {
            return '';
        }
        $end = function (string $state, int $sum = 0, string $sent = '') use ($db, $id, $now): string {
            $db->exec('UPDATE `v4_spy_hearings` SET `live` = NULL, `state` = ?, `ends` = ?, `sum` = ?, `sent_by` = ? WHERE `id` = ?', [$state, $now, $sum, $sent, $id]);
            return $state;
        };
        $u = $people[$who] ?? null;
        if ($g === null) {
            return $end('clear');
        }
        $link = gang_player_link($who, (string)$h['name']);
        if ($u === null || (int)$u['gang'] !== $gang) {
            gang_log($gang, "{$link} did not wait for the vote. The chair was still warm.");
            return $end('ran');
        }
        $theirs = $db->value('SELECT 1 FROM `v4_resident_gangs` WHERE `gang` = ?', [$gang]) !== null;
        if ($theirs) {
            $work = (int)(gang_board($gang)[$who]['points'] ?? 0);
            $guilty = spy_mood($h, spy_gang_traces($gang, (int)$h['at']), $work) > 50;
        } else {
            $could = (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ? AND `user_level` <> 0 AND `userid` <> ?', [$gang, $who], 0);
            $guilty = (int)$h['yes'] > (int)$h['no'] && (int)$h['yes'] + (int)$h['no'] >= min(2, $could);
        }
        if (!$guilty) {
            gang_log($gang, "{$link} was heard, {$h['yes']} to {$h['no']} against, and has been asked to sit down again with everybody else.");
            if ((int)$u['user_level'] !== 0) {
                event_add($who, 'They looked at you for a long time, and then somebody laughed and put the kettle on. You are in the clear.');
            }
            return $end('clear');
        }
        $m = $db->row("SELECT * FROM `v4_spies` WHERE `userid` = ? AND `live` = 1 AND `target` = ? AND `role` = 'spy' AND `state` = 'in' FOR UPDATE", [$who, $gang]);
        if ($m === null) {                                           // they were wrong, and now they know it
            $sorry = (int)min(days_share(MCC_SPY_SORRY[0], (int)$u['level']), intdiv(max(0, (int)$g['gangMONEY']) * MCC_SPY_SORRY[1], 100));
            $sorry = (int)$u['user_level'] !== 0 && $sorry > 0 && vault_take($gang, $sorry) ? $sorry : 0;
            if ($sorry > 0) {
                wallet_give($who, 'money', $sorry);
            }
            gang_log($gang, "They turned out {$link}'s pockets and found a pencil, a bus ticket and a birthday card with every name in the room on it. It was not them." . ($sorry > 0 ? ' ' . money_formatter($sorry) . ' from the vault says so.' : ''));
            if ((int)$u['user_level'] !== 0) {
                event_add($who, 'Your gang voted against you and then went through your things, and there was nothing there. They are very sorry' . ($sorry > 0 ? ', and ' . money_formatter($sorry) . ' sorrier than that' : '') . '. You keep your chair, and nobody may call you to it again for two weeks.');
            }
            return $end('wrong', $sorry);
        }
        $real = (int)$u['user_level'] !== 0;
        $new = $real && ((int)$u['level'] < MCC_SPY_NEW[0] || (int)$u['signedup'] > $now - MCC_SPY_NEW[1]);
        $sentence = $new || rock_safe($who) || !isset(MCC_SPY_SENTENCES[$h['sentence']]) ? 'door' : $h['sentence'];
        $sum = 0;
        gang_remove($g, $who);
        spy_end($m, 'caught', $now);
        if ($sentence === 'fine' && $real) {
            $sum = (int)min(days_share(MCC_SPY_FINE[0], (int)$u['level']), intdiv(max(0, (int)$u['money']) * MCC_SPY_FINE[1], 100));
            $sum = $sum > 0 && wallet_take($who, 'money', $sum) ? $sum : 0;
            vault_give($gang, $sum);
        } elseif ($sentence === 'ward') {
            $sum = MCC_SPY_WARD;
            $db->exec('UPDATE `users` SET `hospital` = GREATEST(`hospital`, ?), `hospreason` = ? WHERE `userid` = ?', [$sum, 'Was asked who they write to', $who]);
        }
        if ($real) {
            face_mark($who, $sentence === 'ward' ? 'stitches' : 'eye', 3 * 86400, 'a hearing at ' . resident_plain(gang_plain($g['gangNAME'])));
        }
        $home = gang_plain($m['home_name']);
        $what = ['door' => 'They were shown the door.', 'fine' => 'They were shown the door, and left ' . money_formatter($sum) . ' behind.', 'ward' => 'They left on a stretcher.'][$sentence];
        gang_log($gang, "It was {$link}. The letters went to " . e($home) . ". {$what}");
        if ($real) {
            event_add($who, 'They found the letters. ' . ['door' => 'You were shown the door, by everybody at once.', 'fine' => $sum > 0 ? 'It cost you ' . money_formatter($sum) . ' to get past the door.' : 'They would have fined you, but you had nothing on you.', 'ward' => 'It was ' . MCC_SPY_WARD . ' minutes in hospital, and you were lucky with the stairs.'][$sentence]
                . ' Nothing you had earned was paid.' . ((int)$m['home'] > 0 ? " <a href='spy.php'>Your own gang has kept your chair</a>" : ''));
        } else {
            $db->exec('UPDATE `gangs` SET `gangRESPECT` = `gangRESPECT` + ? WHERE `gangID` = ?', [MCC_SPY_RESPECT, $gang]);
        }
        wire_post('gang', $who, 'was found out in ' . gang_plain($g['gangNAME']) . ', writing home to ' . $home);
        $told = (int)$m['home'];
        return $end('guilty', $sum, $m['home_name']);
    });
    if ($state === 'guilty') {
        spy_refunds();
        if ($told > 0) {
            pact_spied($told, $gang, (string)$h['name']);
        }
        if (resident_named($h['name'])) {                            // nobody else would take them in tonight
            spy_resident_home($who);
        }
    }
    return $state;
}

/* ---- the residents' side of it ---- */

/** What a gang of residents makes of the traces an agent has left it: a hearing when it comes down to two people, a story now and then before that. */
function spy_resident_desk(array $m, int $now): void
{
    global $db;
    $gang = (int)$m['target'];
    $db->exec('UPDATE `v4_spies` SET `desk_at` = ? WHERE `id` = ?', [$now + 86400, (int)$m['id']]);
    $g = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ?', [$gang]);
    $traces = spy_gang_traces($gang, $now);
    if ($g === null || !$traces) {
        return;
    }
    $members = spy_members($gang);
    $boss = $members[(int)$g['gangPRESIDENT']] ?? null;
    $fits = spy_fits($traces, $members);
    $last = $db->row('SELECT MAX(`ends`) AS `ends`, COALESCE(MAX(`live`), 0) AS `live` FROM `v4_spy_hearings` WHERE `gang` = ?', [$gang]);
    if ($boss !== null && random_int(1, 2) === 1 && count($traces) >= 3 && count($fits) >= 1 && count($fits) <= 2 && (int)$last['live'] === 0 && (int)$last['ends'] <= $now - MCC_SPY_HEARING_EVERY) {
        $heard = array_map('intval', array_column($db->all('SELECT `accused` FROM `v4_spy_hearings` WHERE `gang` = ? AND `at` > ?', [$gang, $now - MCC_SPY_PERSON_EVERY]), 'accused'));
        $fits = array_values(array_diff($fits, $heard));
        if ($fits) {
            $who = $members[$fits[random_int(0, count($fits) - 1)]];
            if (resident_named($who['username'])) {                  // one of their own: it is over in an evening, and you had better have been listening
                $id = spy_hearing_open($g, $who, (int)$boss['userid'], (string)$boss['username'], 'door', $now);
                $db->exec("UPDATE `v4_spy_hearings` SET `live` = NULL, `state` = 'clear', `ends` = ? WHERE `id` = ?", [$now, $id]);
                gang_log($gang, e((string)$who['username']) . ' talked for two hours without stopping, and was sent back to work. It was not them.');
            } else {
                spy_hearing_open($g, $who, (int)$boss['userid'], (string)$boss['username'], ['door', 'fine', 'ward'][random_int(0, 2)], $now);
            }
            return;
        }
    }
    if ($boss !== null && random_int(1, 2) === 1 && (int)$db->value('SELECT MAX(`at`) FROM `v4_spy_stories` WHERE `gang` = ?', [$gang], 0) <= $now - MCC_SPY_STORY_EVERY) {
        $told = [];
        $ids = array_values(array_diff(array_map('intval', array_keys($members)), [(int)$boss['userid']]));
        shuffle($ids);
        foreach ($ids as $i => $id) {
            $told[$id] = $i % 3;
        }
        spy_story($gang, (int)$boss['userid'], array_keys(MCC_SPY_BAITS)[random_int(0, count(MCC_SPY_BAITS) - 1)], $told, $now);
    }
}

/** Somebody from outside asks to be let into a players' gang that says it is taking people in. One in two of them has a second reason. */
function spy_recruit(int $now, int $gang = 0): ?int
{
    global $db;
    $g = $db->row('SELECT `g`.`gangID`, `g`.`gangNAME`, `g`.`gangPRESIDENT` FROM `gangs` AS `g` INNER JOIN `v4_gang` AS `h` ON `h`.`gang` = `g`.`gangID` INNER JOIN `users` AS `p` ON `p`.`userid` = `g`.`gangPRESIDENT`
        WHERE `h`.`open` = 1 AND `p`.`laston` > ? AND `p`.`user_level` <> 0 AND `g`.`gangCAPACITY` > (SELECT COUNT(*) FROM `users` WHERE `gang` = `g`.`gangID`) + 1 AND NOT EXISTS (SELECT 1 FROM `v4_resident_gangs` AS `x` WHERE `x`.`gang` = `g`.`gangID`)
        AND (SELECT COUNT(*) FROM `users` AS `r` WHERE `r`.`gang` = `g`.`gangID` AND `r`.`user_level` = 0) < ? AND NOT EXISTS (SELECT 1 FROM `v4_spies` AS `s` WHERE `s`.`target` = `g`.`gangID` AND `s`.`state` = \'out\' AND `s`.`handler` = 0 AND `s`.`live` = 1)'
        . ($gang > 0 ? ' AND `g`.`gangID` = ?' : '') . ' ORDER BY RAND() LIMIT 1', [$now - 3 * 86400, MCC_SPY_GUESTS, ...($gang > 0 ? [$gang] : [])]);
    if ($g === null) {
        return null;
    }
    $gang = (int)$g['gangID'];
    $again = $db->value("SELECT 1 FROM `v4_spies` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` AND `u`.`user_level` = 0 WHERE `s`.`target` = ? AND `s`.`role` = 'spy' AND (`s`.`live` = 1 OR `s`.`ended` > ?) LIMIT 1", [$gang, $now - 7 * 86400]) !== null;
    $from = !$again && random_int(1, 2) === 1 ? $db->row('SELECT `x`.`gang`, `g`.`gangNAME` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` ORDER BY RAND() LIMIT 1') : null;
    $from = $from !== null && spy_promised((int)$from['gang'], $gang) ? null : $from;
    $who = $db->row('SELECT `r`.`userid`, `r`.`trade`, `u`.`username`, `u`.`level` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` = ?',
        [resident_some(1, '`u`.`gang` = 0 AND NOT EXISTS (SELECT 1 FROM `v4_spies` AS `s` WHERE `s`.`userid` = `u`.`userid` AND `s`.`live` = 1)')[0] ?? 0]);
    if ($who === null) {
        return null;
    }
    return $db->transaction(function () use ($db, $gang, $from, $who, $now): int {
        $id = $db->insert('v4_spies', ['userid' => (int)$who['userid'], 'role' => $from !== null ? 'spy' : 'plain', 'home' => (int)($from['gang'] ?? 0), 'target' => $gang, 'home_name' => (string)($from['gangNAME'] ?? ''), 'target_name' => (string)$db->value('SELECT `gangNAME` FROM `gangs` WHERE `gangID` = ?', [$gang]), 'state' => 'out', 'asked' => $now, 'went' => $now, 'level' => (int)$who['level']]);
        $w = spy_words()['asks'];
        $db->insert('applications', ['appUSER' => (int)$who['userid'], 'appGANG' => $gang, 'appTEXT' => $w[random_int(0, count($w) - 1)]]);
        gang_log($gang, gang_player_link((int)$who['userid'], $who['username']) . ' sent an application to join this gang.');
        return $id;
    });
}

/** A resident in a players' gang, once in a while. Honest ones stay a fortnight or so. The other kind writes home, and leaves before it is too late, sometimes. */
function spy_resident_turn(array $m, int $now, ?string $kind = null): void
{
    global $db;
    $stay = 86400 * (9 + (int)$m['id'] % 8);
    // the president who sent them may have signed since that there would be no spies, and residents keep to that at once
    $go = (int)$m['joined'] + $stay < $now || ($m['role'] === 'spy' && spy_promised((int)$m['home'], (int)$m['target']));
    if ($m['role'] === 'spy' && !$go) {
        $told = spy_told((int)$m['id'], $now);
        if ($told !== null && (int)$told['at'] < $now - 3 * 3600) {
            $send = random_int(1, 10) <= 6;
            $db->exec('UPDATE `v4_spy_told` SET `state` = ? WHERE `id` = ?', [$send ? 'sent' : 'left', (int)$told['id']]);
            if ($send && (int)$told['story'] > 0) {
                $db->transaction(fn () => spy_came_back($m, (int)$told['story'], $now));
            }
        }
        if ((int)$m['report_at'] <= $now || $kind !== null) {
            $kind ??= array_keys(MCC_SPY_KINDS)[random_int(0, count(MCC_SPY_KINDS) - 1)];
            $db->exec('UPDATE `v4_spies` SET `report_at` = ? WHERE `id` = ?', [$now + random_int(26, 44) * 3600, (int)$m['id']]);
            for ($n = MCC_SPY_KINDS[$kind]['traces']; $n > 0; $n--) {
                spy_trace($m, $kind, $now);
            }
            // what it costs you: the precinct hears a little more about one of your blocks
            $block = (int)$db->value('SELECT `b`.`id` FROM `v4_blocks` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`userid` WHERE `u`.`gang` = ? ORDER BY RAND() LIMIT 1', [(int)$m['target']], 0);
            if ($block > 0) {
                racket_eyes($block, 4);
            }
            return;
        }
        $hot = $db->value('SELECT 1 FROM `v4_spy_hearings` WHERE `gang` = ? AND `live` = 1 AND `accused` = ?', [(int)$m['target'], (int)$m['userid']]) !== null;
        $go = $hot && random_int(1, 30) === 1;                       // most of them are sure they can talk their way out
    }
    if ($go) {
        $db->transaction(function () use ($db, $m, $now): void {
            $db->row('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [(int)$m['userid']]);
            if (gang_leave((int)$m['target'], (int)$m['userid'])['ok']) {
                spy_end($m, 'home', $now);
            }
        });
        if ($m['role'] === 'spy') {
            spy_resident_home((int)$m['userid']);
        }
    }
}

/** A resident goes back to whoever sent them, if there is a chair. */
function spy_resident_home(int $userid): void
{
    global $db;
    $db->transaction(function () use ($db, $userid): void {
        $me = $db->row('SELECT `userid`, `username`, `gang` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $m = $me === null ? null : spy_kept($userid);
        if ($m !== null) {
            spy_place($m, $me);
        }
    });
}
