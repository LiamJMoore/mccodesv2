<?php
declare(strict_types=1);

/**
 * LMCodes: who comes up the stairs (the rooms themselves are in Loft.php).
 *
 * PLAYERS. A door is shut, open to friends, or on the latch. Whoever is on the owner's black list is never let in, key or no key.
 * A visitor is seen standing in the room for ten minutes after their last look round. They may sign the guest book (the
 * same book as at Your Place, hide_sign(), with its rules), leave one small gift a day, and give the place a mark out of
 * five, which they can change. A mark is kept but does not count when the two accounts share a device or an address
 * (accounts_shared()), or when the visitor is new: LOFT_VOTER.
 *
 * CALLERS. About once a day somebody comes by, whether or not the player is in: a character of the city (Souls.php) or a
 * resident, who is labelled. They look at what there is and say something about one thing. If the player is in they can be
 * answered, once: a drink, a turn round the room, or "What would you like to see here?" That last leaves a wish, and whoever
 * made it comes back to look if the thing is standing there within a week. Callers who find nobody in leave a card, and
 * sometimes a small thing off the gift list.
 */
const MCC_LOFT_HERE = 600;                 // seconds a visitor is seen after their last look
const MCC_LOFT_GIFTS_A_DAY = 3;            // one to a home
const MCC_LOFT_GIFTS_IN = 6;               // that a home takes in a day
const MCC_LOFT_KEYS = 40;                  // given out by one player
const MCC_LOFT_VOTER = [3, 2 * 86400];     // level, and seconds since signing up, before a mark counts
const MCC_LOFT_CALL = [18 * 3600, 30 * 3600];      // between one caller and the next
const MCC_LOFT_STAY = 3 * 3600;            // how long a caller waits about for an answer
const MCC_LOFT_BROUGHT = 35;               // how many callers in a hundred bring something
const MCC_LOFT_WISH = 7 * 86400;
const MCC_LOFT_DRINK = 0.4;                // percent of a day's work for a drink for a caller
/** What can be said to a caller: words, warmth, trust, grudge. */
const MCC_LOFT_ANSWERS = ['drink' => ['Pour them a drink', 2, 0, 0], 'round' => ['Show them round', 1, 1, 0], 'wish' => ['Ask what is missing', 1, 0, 0], 'door' => ['Hold the door for them', 0, 0, 6]];

// ---- the door

/** Null, or why this player may not come in. Three queries at most. $party: an evening they may be on the list for. */
function loft_may_enter(array $home, int $visitor, ?array $party = null): ?string
{
    global $db;
    $owner = $home['userid'];
    if ($owner === $visitor) {
        return null;
    }
    $r = $db->row('SELECT `o`.`gang` AS `theirs`, `v`.`gang` AS `yours`, (SELECT COUNT(*) FROM `blacklist` WHERE `bl_ADDER` = ? AND `bl_ADDED` = ?) AS `barred`, (SELECT COUNT(*) FROM `v4_loft_keys` WHERE `home` = ? AND `guest` = ?) AS `a_key`,
                    (SELECT COUNT(*) FROM `friendslist` WHERE `fl_ADDER` = ? AND `fl_ADDED` = ?) AS `friend` FROM `users` AS `o` INNER JOIN `users` AS `v` ON `v`.`userid` = ? WHERE `o`.`userid` = ?',
        [$owner, $visitor, $owner, $visitor, $owner, $visitor, $visitor, $owner]);
    if ($r === null || (int)$r['barred'] > 0) {
        return 'Nobody comes to the door. You can hear them not coming to it.';
    }
    $near = (int)$r['friend'] > 0 || (int)$r['theirs'] > 0 && (int)$r['theirs'] === (int)$r['yours'];
    foreach ([$home['door'], $party !== null ? $party['list'] : 'shut'] as $door) {
        if ($door === 'latch' || (int)$r['a_key'] > 0 || $door === 'friends' && $near) {
            return null;
        }
    }
    return $home['door'] === 'friends' ? 'The door is open to their friends and their gang, and you are neither. Yet.' : 'It is shut. It opens to people who have been given a key.';
}

/** Somebody looks round a home that is not theirs: they are in the room from now. */
function loft_visit(int $home, int $visitor): void
{
    global $db;
    $now = time();
    $db->exec('INSERT INTO `v4_loft_visits` (`home`, `visitor`, `at`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `times` = `times` + IF(`at` < ?, 1, 0), `at` = ?', [$home, $visitor, $now, $now - 3600, $now]);
}

/** Who is in the room now, and who has been lately: [[userid, name, at, times, stars, here], ...], newest first. */
function loft_visitors(int $home, int $limit = 16): array
{
    global $db;
    return array_map(fn (array $r): array => ['userid' => (int)$r['visitor'], 'name' => (string)$r['username'], 'at' => (int)$r['at'], 'times' => (int)$r['times'], 'stars' => (int)$r['stars'], 'here' => (int)$r['at'] > time() - MCC_LOFT_HERE],
        $db->all('SELECT `v`.`visitor`, `v`.`at`, `v`.`times`, `v`.`stars`, `u`.`username` FROM `v4_loft_visits` AS `v` INNER JOIN `users` AS `u` ON `u`.`userid` = `v`.`visitor`
                  WHERE `v`.`home` = ? AND NOT EXISTS (SELECT 1 FROM `blacklist` WHERE `bl_ADDER` = `v`.`home` AND `bl_ADDED` = `v`.`visitor`) ORDER BY `v`.`at` DESC LIMIT ' . $limit, [$home]));
}

/** Give somebody a key, by name. */
function loft_key(int $userid, string $name): ?string
{
    global $db;
    $u = $db->row('SELECT `userid`, `username` FROM `users` WHERE `username` = ?', [trim($name)]);
    if ($u === null || resident_named($u['username'])) {
        return $u === null ? 'Nobody of that name lives anywhere.' : 'Residents come when they feel like it. They do not take keys.';
    }
    $guest = (int)$u['userid'];
    if ($guest === $userid) {
        return 'You have one.';
    }
    if (talk_ignores($userid, $guest) || talk_ignores($guest, $userid)) {
        return 'You two are not speaking.';
    }
    $me = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid]);
    $why = loft_do($userid, function () use ($db, $userid, $guest): ?string {
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_loft_keys` WHERE `home` = ?', [$userid]) >= MCC_LOFT_KEYS) {
            return 'That is ' . MCC_LOFT_KEYS . ' keys. It is not a home any more, it is a hotel.';
        }
        return $db->exec('INSERT IGNORE INTO `v4_loft_keys` (`home`, `guest`, `at`) VALUES (?, ?, ?)', [$userid, $guest, time()]) === 1 ? null : 'They have a key.';
    });
    // one word about it a day, however often a key goes back and forth
    if ($why === null && $db->exec("INSERT IGNORE INTO `v4_talk_reports` (`kind`, `ref`, `userid`, `at`) VALUES ('loftkey', ?, ?, ?)", [$guest, $userid, time()]) === 1) {
        event_add($guest, "<a href='viewuser.php?u={$userid}'>" . e($me) . "</a> has given you a key to their rooms. <a href='loft.php?u={$userid}'>Go up</a>");
    }
    return $why;
}

function loft_unkey(int $userid, int $guest): ?string
{
    global $db;
    return $db->exec('DELETE FROM `v4_loft_keys` WHERE `home` = ? AND `guest` = ?', [$userid, $guest]) === 1 ? null : 'They had none.';
}

/** Everybody with a key: [[guest, username], ...]. */
function loft_keys(int $userid): array
{
    global $db;
    return $db->all('SELECT `k`.`guest`, `u`.`username` FROM `v4_loft_keys` AS `k` INNER JOIN `users` AS `u` ON `u`.`userid` = `k`.`guest` WHERE `k`.`home` = ? ORDER BY `u`.`username`', [$userid]);
}

// ---- marks and gifts

/** Whether what one of these does for the other should count: not the same hands, and not a new face. */
function loft_counts(int $owner, array $visitor, ?int $now = null): bool
{
    $now ??= time();
    return (int)$visitor['level'] >= MCC_LOFT_VOTER[0] && (int)$visitor['signedup'] < $now - MCC_LOFT_VOTER[1] && accounts_shared([$owner, (int)$visitor['userid']]) === [];
}

/** A mark out of five for somebody's home. Given again, it replaces the last. $counted says whether it moved anything. */
function loft_rate(int $visitor, int $owner, int $stars, bool &$counted = false): ?string
{
    global $db;
    if ($stars < 1 || $stars > 5) {
        return 'Out of five.';
    }
    if ($visitor === $owner) {
        return 'You like it. We know.';
    }
    $v = $db->row('SELECT `userid`, `level`, `signedup` FROM `users` WHERE `userid` = ?', [$visitor]);
    $counted = loft_counts($owner, $v);
    $why = 'You have not been inside.';
    $db->attempt(function () use ($db, $visitor, $owner, $stars, &$counted, &$why): bool {
        $why = 'You have not been inside.';
        $h = loft_of($owner, true);
        $was = $db->row('SELECT `stars`, `votes` FROM `v4_loft_visits` WHERE `home` = ? AND `visitor` = ? FOR UPDATE', [$owner, $visitor]);
        if ($h === null || $was === null) {
            return false;
        }
        $db->exec('UPDATE `v4_loft_visits` SET `stars` = ?, `votes` = ? WHERE `home` = ? AND `visitor` = ?', [$stars, (int)$counted, $owner, $visitor]);
        $sum = $h['stars'] - (int)$was['stars'] * (int)$was['votes'] + $stars * (int)$counted;
        $n = $h['votes'] - (int)$was['votes'] + (int)$counted;
        // three marks of three are thrown in, so one friend with a five does not beat twenty strangers with fours
        $db->exec('UPDATE `v4_lofts` SET `stars` = ?, `votes` = ?, `score` = ? WHERE `userid` = ?', [$sum, $n, $n === 0 ? 0 : (int)round(100 * ($sum + 9) / ($n + 3)) + min(50, $n), $owner]);
        $why = null;
        return true;
    });
    return $why;
}

/** The gift list: kind => price. */
function loft_gifts(): array
{
    return array_map(fn (array $b): int => $b['price'], array_filter(loft_book(), fn (array $b): bool => $b['gift']));
}

/** Leave something small on a table. It cannot be sold, so it is worth what it looks like. */
function loft_leave(int $visitor, int $owner, string $kind, int $col): ?string
{
    global $db;
    $price = loft_gifts()[$kind] ?? null;
    if ($price === null || !isset(loft_book()[$kind]['cols'][$col])) {
        return 'They do not sell that at the corner.';
    }
    if ($visitor === $owner) {
        return 'You can buy yourself flowers in the furniture book. Nobody will know.';
    }
    $why = 'Nobody lives there.';
    $ok = $db->attempt(function () use ($db, $visitor, $owner, $kind, $col, $price, &$why): bool {
        $why = 'Nobody lives there.';
        foreach ([min($visitor, $owner), max($visitor, $owner)] as $id) {
            $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]);
        }
        $h = loft_of($owner, true);
        if ($h === null) {
            return false;
        }
        $day = date('Y-m-d');
        $why = match (true) {
            (int)$db->value('SELECT COUNT(*) FROM `v4_loft_gifts` WHERE `giver` = ? AND `day` = ?', [$visitor, $day]) >= MCC_LOFT_GIFTS_A_DAY => MCC_LOFT_GIFTS_A_DAY . ' presents in a day is enough. People will talk.',
            (int)$db->value('SELECT COUNT(*) FROM `v4_loft_gifts` WHERE `home` = ? AND `day` = ?', [$owner, $day]) >= MCC_LOFT_GIFTS_IN => 'There is no room left on the hall table today.',
            $db->exec('INSERT IGNORE INTO `v4_loft_gifts` (`home`, `giver`, `day`) VALUES (?, ?, ?)', [$owner, $visitor, $day]) !== 1 => 'You have left them something today.',
            !wallet_take($visitor, 'money', $price) => 'It is ' . money_formatter($price) . ', and you do not have it on you.',
            default => loft_add($h, loft_things($owner, true), $kind, 'gift', $visitor, '', $col),
        };
        return $why === null;
    });
    if ($ok) {
        event_add($owner, "<a href='viewuser.php?u={$visitor}'>" . e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$visitor])) . '</a> came up and left you something: ' . e(lcfirst(loft_name($kind))) . ". <a href='loft.php'>Your rooms</a>");
    }
    return $why;
}

// ---- the homes to look at

/** The best-kept homes on the latch: rows with username and level. Nobody who has not looked in for three weeks. */
function loft_front(int $limit = 12, int $skip = 0): array
{
    global $db;
    return array_map(fn (array $r): array => loft_read($r), $db->all("SELECT `l`.*, `u`.`username`, `u`.`level` FROM `v4_lofts` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid`
        WHERE `l`.`door` = 'latch' AND `l`.`seen` > ? AND `u`.`fedjail` = 0 ORDER BY `l`.`score` DESC, `l`.`userid` LIMIT {$limit} OFFSET {$skip}", [time() - 21 * 86400]));
}

// ---- callers

function loft_soul(string $who): bool
{
    return !preg_match('/^r\d+$/', $who);
}

/** What somebody says about a thing, or about how little there is. */
function loft_remark(string $about, string $who): string
{
    $words = require dirname(__DIR__) . '/loft/words.php';
    $b = loft_book()[$about] ?? null;
    if ($b === null) {
        return $words['bare'][hexdec(substr(md5($who . $about), 0, 6)) % count($words['bare'])];
    }
    $temper = loft_soul($who) ? (souls_person($who)['temper'] ?? 'dry') : 'plain';
    $way = $words['first'][$temper] ?? $words['first']['dry'];
    return $way[hexdec(substr(md5($who . $about), 0, 6)) % count($way)] . ' ' . $b['says'];
}

/** What a caller would like to see: something the player has not got and could afford. */
function loft_wish_for(array $things, int $level): string
{
    $have = array_column($things, 'kind', 'kind');
    $most = max(1500, ordinary_day($level) * 0.6);
    $can = array_filter(loft_book(), fn (array $b, string $k): bool => !isset($have[$k]) && $b['price'] >= 200 && $b['price'] <= $most && !$b['gift'], ARRAY_FILTER_USE_BOTH);
    return $can ? (string)array_rand($can) : '';
}

/**
 * Bring a home up to date with who has called since anybody looked: at most three, the last of whom may still be there.
 * Called with the owner looking on. Nothing is asked of the database unless somebody is due.
 */
function loft_calls_settle(array $home): void
{
    global $db;
    $now = time();
    if ($home['called'] > $now) {
        return;
    }
    $userid = $home['userid'];
    $known = souls_known($userid);
    $souls = array_filter(souls_people(), fn (array $p): bool => (int)$p['city'] === $home['city'] && $p['state'] === '' && ($known[$p['id']]['grudge'] ?? 0) < MCC_SOULS_COLD);
    $locals = $db->all('SELECT STRAIGHT_JOIN `u`.`userid`, `u`.`username` FROM `v4_residents` AS `r` FORCE INDEX (`lately`) INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `u`.`location` = ? AND `u`.`hospital` = 0 AND `u`.`jail` = 0 ORDER BY `r`.`did_at` DESC LIMIT 20', [$home['city']]);
    $thanks = [];
    loft_do($userid, function (array $h, array $things) use ($db, $userid, $now, $souls, $locals, &$thanks): ?string {
        $thanks = [];
        $at = $h['called'];
        if ($at > $now) {
            return null;                               // another page has dealt with it
        }
        $wish = explode(':', $h['wish']) + ['', '', '0'];
        $list = [];
        for ($n = 0; $n < 3 && $at <= $now; $n++) {
            $list[] = $at;
            $at += random_int(...MCC_LOFT_CALL);
        }
        if ($at <= $now) {                             // away for a week: the days between are not made up
            $list[count($list) - 1] = $now;
            $at = $now + random_int(...MCC_LOFT_CALL);
        } elseif (count($list) === 1 && $h['seen'] > $now - 6 * 86400) {
            $list[0] = $now;                           // they were waiting for the lamp to go on
        }
        foreach ($list as $when) {
            $out = loft_out($things);
            $kinds = array_values(array_unique(array_column(array_filter($out, fn (array $t): bool => $t['how'] !== 'gift' && $t['how'] !== 'first'), 'kind')));
            [$who, $name, $about, $granted] = ['', '', $kinds ? $kinds[random_int(0, count($kinds) - 1)] : '', 0];
            if ($wish[0] !== '' && in_array($wish[1], array_column($out, 'kind'), true)) {        // it is standing there: whoever asked for it comes to look
                [$who, $about, $granted] = [$wish[0], $wish[1], 1];
                $name = loft_soul($who) ? (souls_person($who)['short'] ?? '') : (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [(int)substr($who, 1)], '');
                $wish = ['', '', '0'];
            }
            if ($name === '') {
                $granted = 0;
                if ($souls && (!$locals || random_int(1, 100) <= 60)) {
                    $p = $souls[array_rand($souls)];
                    [$who, $name] = [$p['id'], $p['short']];
                } elseif ($locals) {
                    $p = $locals[array_rand($locals)];
                    [$who, $name] = ['r' . $p['userid'], (string)$p['username']];
                } else {
                    continue;
                }
            }
            $gift = $granted || random_int(1, 100) <= MCC_LOFT_BROUGHT ? (string)array_rand(loft_gifts()) : '';
            if ($gift !== '') {
                $col = random_int(0, count(loft_book()[$gift]['cols']) - 1);
                if (loft_add($h, $things, $gift, 'gift', loft_soul($who) ? 0 : (int)substr($who, 1), loft_soul($who) ? $who : '', $col) !== null) {
                    $gift = '';
                }
                $things = loft_things($userid);
            }
            $db->insert('v4_loft_calls', ['userid' => $userid, 'who' => $who, 'name' => $name, 'at' => $when, 'about' => $about, 'gift' => $gift, 'granted' => $granted]);
            if ($granted) {
                $thanks[] = [$who, $about];
            }
        }
        if ((int)$wish[2] < $now) {
            $wish = ['', '', '0'];
        }
        $db->exec('UPDATE `v4_lofts` SET `called` = ?, `wish` = ? WHERE `userid` = ?', [$at, $wish[0] === '' ? '' : implode(':', $wish), $userid]);
        $old = $db->all('SELECT `id` FROM `v4_loft_calls` WHERE `userid` = ? ORDER BY `at` DESC, `id` DESC LIMIT 1 OFFSET 12', [$userid]);
        if ($old) {
            $db->exec('DELETE FROM `v4_loft_calls` WHERE `userid` = ? AND `id` <= ?', [$userid, (int)$old[0]['id']]);
        }
        return null;
    });
    foreach ($thanks as [$who, $about]) {
        loft_regard($userid, $who, 4, 2, 0, 'You got ' . loft_the($about) . ', and asked them up to see it');
    }
}

/** A caller thinks better or worse of the player for something. */
function loft_regard(int $userid, string $who, int $warm, int $trust, int $grudge, string $why): void
{
    if (loft_soul($who)) {
        souls_nudge($userid, $who, $warm, $trust, $grudge, [$grudge > 0 ? 'bad' : 'home', $why]);
    } else {
        resident_bond((int)substr($who, 1), $userid, $grudge > 0 ? -2 : ($warm > 1 ? 2 : 1), $grudge > 0 ? 'door' : 'home');
    }
}

/** The last callers, newest first. The first is still in the room if 'here' is true. */
function loft_calls(int $userid, int $limit = 6): array
{
    global $db;
    $now = time();
    return array_map(fn (array $c): array => ['id' => (int)$c['id'], 'at' => (int)$c['at'], 'granted' => (int)$c['granted'] === 1, 'here' => $c['answer'] === '' && (int)$c['at'] > $now - MCC_LOFT_STAY] + $c,
        $db->all('SELECT * FROM `v4_loft_calls` WHERE `userid` = ? ORDER BY `at` DESC, `id` DESC LIMIT ' . $limit, [$userid]));
}

/** Say something to the caller who is in. $said is what they say to that. */
function loft_answer(int $userid, int $call, string $answer, string &$said = '', int &$paid = 0): ?string
{
    global $db;
    [, $warm, $trust, $grudge] = MCC_LOFT_ANSWERS[$answer] ?? [null, 0, 0, 0];
    if (!isset(MCC_LOFT_ANSWERS[$answer])) {
        return 'Say something they can follow.';
    }
    $c = null;
    $why = loft_do($userid, function (array $h, array $things) use ($db, $userid, $call, $answer, &$c, &$said, &$paid): ?string {
        $words = require dirname(__DIR__) . '/loft/words.php';
        $c = $db->row("SELECT * FROM `v4_loft_calls` WHERE `id` = ? AND `userid` = ? AND `answer` = '' AND `at` > ? FOR UPDATE", [$call, $userid, time() - MCC_LOFT_STAY]);
        if ($c === null) {
            return 'They have gone.';
        }
        $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$userid]);
        $wants = '';
        if ($answer === 'drink') {
            $paid = days_share(MCC_LOFT_DRINK, $level);
            if (!wallet_take($userid, 'money', $paid)) {
                return 'The bottle is empty, and another is ' . money_formatter($paid) . '.';
            }
        } elseif ($answer === 'wish') {
            $wants = loft_wish_for($things, $level);
            if ($wants === '') {
                return 'They look round, and for once cannot think of a thing.';
            }
            $db->exec('UPDATE `v4_lofts` SET `wish` = ? WHERE `userid` = ?', [$c['who'] . ':' . $wants . ':' . (time() + MCC_LOFT_WISH), $userid]);
        }
        $said = $words['answers'][$answer][random_int(0, count($words['answers'][$answer]) - 1)];
        $said = str_replace('{thing}', $wants === '' ? '' : ucfirst(loft_the($wants)), $said);
        $db->exec('UPDATE `v4_loft_calls` SET `answer` = ?, `wants` = ? WHERE `id` = ?', [$answer, $wants, $call]);
        return null;
    });
    if ($why === null && $c !== null) {
        loft_regard($userid, $c['who'], $warm, $trust, $grudge, ['drink' => 'You poured them a drink, at your place', 'round' => 'You showed them round your rooms', 'wish' => 'You asked them what your rooms wanted', 'door' => 'You held the door open until they went through it'][$answer]);
    }
    return $why;
}
