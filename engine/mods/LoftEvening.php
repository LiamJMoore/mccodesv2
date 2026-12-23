<?php
declare(strict_types=1);

/**
 * LMCodes: evenings at home. A player names an hour within two days, says who may come, and pays for the drink. For two hours
 * the door stands open to that list, whatever it says on other days, and everybody who comes is seen in the room.
 *
 * The mood is out of a hundred: MCC_PARTY_MOOD for what stands there (a thing to play, somewhere to sit, lamps, food and
 * drink, a rug to dance on), and more for each guest and each thing a guest does. When it is over it is added up once.
 *
 * WHAT IT IS WORTH, and what stops it being farmed. A guest gets MCC_PARTY_GUEST percent of their will bar when they come in,
 * once a day over all evenings, held by a unique key. The host gets MCC_PARTY_EACH percent for each guest that counts, and 1 for each character that
 * looks in, up to MCC_PARTY_HOST, scaled by the mood, once an evening, and an evening is once in MCC_PARTY_GAP. A guest counts, and is given
 * anything, only if loft_counts() says so: another pair of hands, not a new account. Will refills by itself and is worth
 * nothing to anybody else, so there is nothing here to pass from one account to another.
 */
const MCC_PARTY_GAP = 72 * 3600;           // from the start of one to the start of the next
const MCC_PARTY_LONG = 2 * 3600;
const MCC_PARTY_AHEAD = 48;                // hours
const MCC_PARTY_GUEST = 8;                 // percent of the will bar
const MCC_PARTY_EACH = 4;
const MCC_PARTY_HOST = 20;
const MCC_PARTY_MOST = 40;                 // guests
/** What is poured: name, percent of a day's work for the host's level, mood. */
const MCC_PARTY_POURS = ['punch' => ['Punch in the washbasin', 2, 4], 'bottles' => ['A bottle for every two people', 6, 14], 'champ' => ['The good champagne, and somebody to pour it', 15, 28]];
const MCC_PARTY_ACTS = ['toast' => 'Make a toast', 'dance' => 'Dance', 'story' => 'Tell a story', 'music' => 'Play something'];
/** What a room adds to the mood: the kinds of thing, how much one of them gives, how many count. */
const MCC_PARTY_MOOD = ['somewhere to sit' => [['sofa2', 'chester', 'curve', 'chaise', 'club', 'wing', 'sling', 'pouffe', 'bench'], 3, 4], 'music' => [['gramophone', 'radiogram', 'upright', 'grand', 'jukebox', 'bass', 'wireless'], 7, 2],
    'something to play' => [['billiards', 'cardtable', 'chess', 'fortune'], 5, 2], 'somewhere to pour' => [['barcounter', 'drinksglobe', 'decanter', 'icebox'], 5, 2], 'low light' => [['chandelier', 'neon', 'candelabra', 'glasslamp', 'torchere', 'arc'], 3, 3],
    'a floor to dance on' => [['fanrug', 'persian', 'roundrug', 'hide'], 4, 1]];

/**
 * A home and the evenings in it that have not been added up, in one query: [the home or null, [evenings, newest first]].
 * The top of the page and the page itself both ask, so it is kept, until $again.
 */
function party_home(int $host, bool $again = false): array
{
    global $db;
    static $kept = [];
    if ($again || !isset($kept[$host])) {
        $rows = $db->all('SELECT `l`.*, `p`.* FROM `v4_lofts` AS `l` LEFT JOIN `v4_loft_parties` AS `p` ON `p`.`host` = `l`.`userid` AND `p`.`told` = 0 WHERE `l`.`userid` = ? ORDER BY `p`.`id` DESC LIMIT 4', [$host]);
        $kept[$host] = [$rows ? loft_read($rows[0]) : null, array_map(fn (array $r): array => party_read($r), array_filter($rows, fn (array $r): bool => $r['id'] !== null))];
    }
    return $kept[$host];
}

/** Of those, the one that is on or to come. */
function party_next(array $evenings): ?array
{
    return array_values(array_filter($evenings, fn (array $p): bool => $p['ends'] > time()))[0] ?? null;
}

function party_read(array $p): array
{
    foreach (['id', 'host', 'starts', 'ends', 'told', 'mood', 'came'] as $k) {
        $p[$k] = (int)$p[$k];
    }
    return $p + ['on' => $p['starts'] <= time() && $p['ends'] > time()];
}

/** What the room does for the mood: [points, [what it has]]. $things stand in it. */
function party_room(array $things): array
{
    $n = 0;
    $has = [];
    foreach (MCC_PARTY_MOOD as $what => [$kinds, $each, $most]) {
        $some = min($most, count(array_filter($things, fn (array $t): bool => in_array($t['kind'], $kinds, true))));
        $n += $some * $each;
        if ($some > 0) {
            $has[] = $what;
        }
    }
    return [$n, $has];
}

/** Say when. $in is hours from now, 0 for at once. */
function party_call(int $userid, int $in, string $list, string $pour, int &$paid = 0): ?string
{
    global $db;
    if (!isset(MCC_PARTY_POURS[$pour]) || !in_array($list, ['friends', 'latch', 'shut'], true) || $in < 0 || $in > MCC_PARTY_AHEAD) {
        return 'Say when, who and what.';
    }
    $told = [];
    $why = loft_do($userid, function () use ($db, $userid, $in, $list, $pour, &$paid, &$told): ?string {
        $told = [];
        $now = time();
        $last = $db->row('SELECT `starts`, `ends` FROM `v4_loft_parties` WHERE `host` = ? ORDER BY `id` DESC LIMIT 1 FOR UPDATE', [$userid]);
        if ($last !== null && (int)$last['ends'] > $now) {
            return 'There is one arranged already.';
        }
        $starts = $now + $in * 3600;
        if ($last !== null && $starts < (int)$last['starts'] + MCC_PARTY_GAP) {
            return 'The people downstairs are still sweeping up from the last one. Three days between evenings: not before ' . date('l, g:i a', (int)$last['starts'] + MCC_PARTY_GAP) . '.';
        }
        $u = $db->row('SELECT `username`, `level`, `gang` FROM `users` WHERE `userid` = ?', [$userid]);
        $paid = days_share(MCC_PARTY_POURS[$pour][1], (int)$u['level']);
        if (!wallet_take($userid, 'money', $paid)) {
            return 'The drink is ' . money_formatter($paid) . ', and nobody gives a host credit.';
        }
        $db->insert('v4_loft_parties', ['host' => $userid, 'starts' => $starts, 'ends' => $starts + MCC_PARTY_LONG, 'list' => $list, 'pour' => $pour]);
        // a card to those with a key, and to friends who have the host on their own list too
        $told = array_map('intval', array_column($db->all('SELECT `guest` AS `id` FROM `v4_loft_keys` WHERE `home` = ?' . ($list === 'shut' ? '' : ' UNION SELECT `a`.`fl_ADDED` FROM `friendslist` AS `a` INNER JOIN `friendslist` AS `b` ON `b`.`fl_ADDER` = `a`.`fl_ADDED` AND `b`.`fl_ADDED` = `a`.`fl_ADDER` WHERE `a`.`fl_ADDER` = ?') . ' LIMIT ' . MCC_PARTY_MOST,
            $list === 'shut' ? [$userid] : [$userid, $userid]), 'id'));
        $when = $in === 0 ? 'now, until ' . date('g:i a', $starts + MCC_PARTY_LONG) : date('l, g:i a', $starts);
        foreach ($told as $id) {
            if (!talk_ignores($id, $userid) && !talk_ignores($userid, $id)) {
                event_add($id, "<a href='viewuser.php?u={$userid}'>" . e((string)$u['username']) . "</a> is having people round: {$when}. You are asked. <a href='loft.php?u={$userid}'>Their rooms</a>");
            }
        }
        return null;
    });
    return $why;
}

/** Come in to an evening. The door has been asked (loft_may_enter). $will is what it did for the guest, 0 if nothing. */
function party_join(array $party, int $guest, int &$will = 0): ?string
{
    global $db;
    $will = 0;
    if ($guest === $party['host']) {
        return null;
    }
    $v = $db->row('SELECT `userid`, `level`, `signedup` FROM `users` WHERE `userid` = ?', [$guest]);
    $counts = loft_counts($party['host'], $v);
    $why = null;
    $db->attempt(function () use ($db, $party, $guest, $counts, &$will, &$why): bool {
        $will = 0;
        $why = null;
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$guest]);
        $p = $db->row('SELECT * FROM `v4_loft_parties` WHERE `id` = ? FOR UPDATE', [$party['id']]);
        $now = time();
        if ($p === null || (int)$p['told'] === 1 || (int)$p['starts'] > $now || (int)$p['ends'] <= $now) {
            $why = 'It is over. Somebody is stacking chairs.';
            return false;
        }
        if ($db->value('SELECT 1 FROM `v4_loft_guests` WHERE `party` = ? AND `guest` = ?', [$party['id'], $guest]) !== null) {
            return true;
        }
        if ((int)$p['came'] >= MCC_PARTY_MOST) {
            $why = 'You cannot get in for people.';
            return false;
        }
        $day = date('Y-m-d');
        $first = $counts && $db->value('SELECT 1 FROM `v4_loft_guests` WHERE `guest` = ? AND `day` = ?', [$guest, $day]) === null;
        $db->insert('v4_loft_guests', ['party' => $party['id'], 'guest' => $guest, 'at' => $now, 'votes' => (int)$counts, 'day' => $first ? $day : null]);
        $db->exec('UPDATE `v4_loft_parties` SET `came` = `came` + 1 WHERE `id` = ?', [$party['id']]);
        if ($first) {
            $u = $db->row('SELECT `will`, `maxwill` FROM `users` WHERE `userid` = ?', [$guest]);
            $will = max(0, min((int)$u['maxwill'] - (int)$u['will'], intdiv((int)$u['maxwill'] * MCC_PARTY_GUEST, 100)));
            $db->exec('UPDATE `users` SET `will` = `will` + ? WHERE `userid` = ?', [$will, $guest]);
        }
        return true;
    });
    return $why;
}

/** One thing a guest does in front of everybody. */
function party_act(array $party, int $guest, string $act): ?string
{
    global $db;
    if (!isset(MCC_PARTY_ACTS[$act])) {
        return 'Nobody knows that one.';
    }
    return $db->exec("UPDATE `v4_loft_guests` AS `g` INNER JOIN `v4_loft_parties` AS `p` ON `p`.`id` = `g`.`party` SET `g`.`act` = ? WHERE `g`.`party` = ? AND `g`.`guest` = ? AND `g`.`act` = '' AND `p`.`told` = 0 AND `p`.`ends` > ?", [$act, $party['id'], $guest, time()]) === 1
        ? null : 'Once an evening. Leave them wanting more.';
}

/** Everybody who came: [guest, username, act, votes, at]. */
function party_guests(int $party): array
{
    global $db;
    return $db->all('SELECT `g`.*, `u`.`username` FROM `v4_loft_guests` AS `g` INNER JOIN `users` AS `u` ON `u`.`userid` = `g`.`guest` WHERE `g`.`party` = ? ORDER BY `g`.`at`, `g`.`guest`', [$party]);
}

/** The characters who look in on an evening: those the host knows best in that city. The same ones all evening. */
function party_souls(array $home): array
{
    $known = souls_known($home['userid']);
    if (!array_filter($known, fn (array $k): bool => $k['warm'] >= 10)) {
        return [];
    }
    $here = array_filter(souls_people(), fn (array $p): bool => (int)$p['city'] === $home['city'] && $p['state'] === '' && isset($known[$p['id']]) && $known[$p['id']]['warm'] >= 10 && $known[$p['id']]['grudge'] < MCC_SOULS_COLD);
    uksort($here, fn (string $a, string $b): int => $known[$b]['warm'] <=> $known[$a]['warm'] ?: strcmp($a, $b));
    return array_slice(array_keys($here), 0, 3);
}

/** How it stands: 0 to 100. */
function party_mood(array $party, array $guests, array $things, int $souls): int
{
    $acts = array_filter(array_column($guests, 'act'));
    return min(100, party_room($things)[0] + (MCC_PARTY_POURS[$party['pour']][2] ?? 0) + 6 * min(6, count($guests)) + 3 * $souls + 5 * min(4, count($acts)) + 4 * (count(array_unique($acts)) > 2 ? 1 : 0));
}

/** Add up an evening that is over, once, whoever looks first. Returns the row it added up, or null. */
function party_settle(array $home, array $evenings): ?array
{
    global $db;
    $host = $home['userid'];
    $p = array_values(array_filter($evenings, fn (array $p): bool => $p['ends'] <= time()))[0] ?? null;
    if ($p === null) {
        return null;
    }
    $guests = party_guests($p['id']);
    $souls = party_souls($home);
    $mood = party_mood($p, $guests, loft_out(loft_things($host)), count($souls));
    $count = count(array_filter($guests, fn (array $g): bool => (int)$g['votes'] === 1));
    $done = $db->attempt(function () use ($db, $p, $host, $mood, $count, $souls): bool {
        $u = $db->row('SELECT `will`, `maxwill` FROM `users` WHERE `userid` = ? FOR UPDATE', [$host]);
        if ($u === null || $db->exec('UPDATE `v4_loft_parties` SET `told` = 1, `mood` = ? WHERE `id` = ? AND `told` = 0', [$mood, $p['id']]) !== 1) {
            return false;
        }
        $part = min(MCC_PARTY_HOST, $count * MCC_PARTY_EACH + count($souls)) * (50 + intdiv($mood, 2)) / 100;
        $will = max(0, min((int)$u['maxwill'] - (int)$u['will'], (int)floor((int)$u['maxwill'] * $part / 100)));
        $db->exec('UPDATE `users` SET `will` = `will` + ? WHERE `userid` = ?', [$will, $host]);
        event_add($host, e(party_word($mood)) . " {$p['came']} came to your evening" . ($will > 0 ? ', and you got ' . number_format($will) . ' will out of it' : '') . ". <a href='loft.php?see=evening'>Your rooms</a>");
        return true;
    });
    if ($done) {
        foreach ($souls as $who) {
            souls_nudge($host, $who, 1 + intdiv($mood, 50), 0, 0, ['home', 'You had people round, and asked them']);
        }
        if ($mood >= 85 && $p['came'] >= 5) {
            wire_post('event', $host, 'had people round, and the street is still talking', $home['city']);
        }
    }
    return ['mood' => $mood] + $p;
}

function party_word(int $mood): string
{
    $w = (require dirname(__DIR__) . '/loft/words.php')['evening'];
    return $w[$mood < 30 ? 0 : ($mood < 60 ? 1 : ($mood < 85 ? 2 : 3))];
}

/** Evenings anybody may walk in on: now, and in the next day. */
function party_open(int $limit = 6): array
{
    global $db;
    $now = time();
    return array_map(fn (array $p): array => party_read($p), $db->all("SELECT `p`.*, `u`.`username`, `l`.`name`, `l`.`shape`, `l`.`city` FROM `v4_loft_parties` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`host` INNER JOIN `v4_lofts` AS `l` ON `l`.`userid` = `p`.`host`
        WHERE `p`.`list` = 'latch' AND `p`.`told` = 0 AND `p`.`ends` > ? AND `p`.`starts` < ? AND `u`.`fedjail` = 0 ORDER BY `p`.`starts` LIMIT {$limit}", [$now, $now + 86400]));
}

// an evening sounds like one: the rooms are as loud as a bar while it lasts (engine/mods/Sound.php). It asks what the page asks anyway
$GLOBALS['mcc_sound_facts'][] = function (array $facts, array $ir): array {
    if (ui_here() !== 'loft.php' || $facts['room'] !== 'room' || in_str('show', 14) !== '') {
        return $facts;
    }
    return (party_next(party_home(in_int('u', 0, $_GET) ?: (int)$ir['userid'])[1])['on'] ?? false) ? ['room' => 'bar'] + $facts : $facts;
};
