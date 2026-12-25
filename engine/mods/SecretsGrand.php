<?php
declare(strict_types=1);

/**
 * LMCodes: the three long mysteries, and the small case of each week. (engine/mods/Secrets.php finds things.)
 *
 * THE NIGHT. Thirty small finds in fourteen cities are about one night. With enough of them in hand a player may write
 * down what happened: five questions, and which of their own thirty is a false copy, which differs for each player.
 * Finds can be shown to other players, who then have their own copy.
 *
 * THE MAP. It is in 24 pieces. A player's own finds only ever turn up MCC_MAP_BEAT of them; the others come from other
 * players, one piece for one, or from the pedlar, three spare ones for one that is missing. So it can be done alone, slowly.
 * The whole map is the only way in to the hunt called tally.
 *
 * THE LAST CALL. A telephone rings now and then, and says one word of a message that belongs to everybody. A word is sure
 * when enough people have heard it, and how many that is goes up and down with how many play. When all of it is there each player has their
 * own answer to give, made from their own number.
 *
 * How long they take: simulated for one player alone, who travels, the map and enough of the night come together in three to
 * four weeks if they notice about half of what is out each day, and in about six if they notice a fifth. The last call was only
 * reckoned: 112 words need about three weeks if half of the players answer both of their calls a day, whatever their number.
 */
const MCC_SECRET_CALLS = 2;                // calls a player can answer in a day
const MCC_SECRET_EARS = 5;                 // one more pair of ears is needed for each so many players about in the last week
const MCC_CALL_KNOWN = 10;                 // finds of their own before a player can ring back
const MCC_NIGHT_NEED = 16;                 // finds about the night before anybody can claim to understand it
const MCC_NIGHT_WAIT = 72000;              // between one account and the next
const MCC_NIGHT_SHOW = 2;                  // finds that can be shown to others in a day, and taken from them
const MCC_MAP_PIECES = 24;
const MCC_MAP_BEAT = 16;
const MCC_MAP_SPARE = 3;                   // what the pedlar wants for one
const MCC_MAP_OFFERS = 3;                  // offers a player can have up at once

// ---- the night

function secret_night(): array
{
    return once('secret_night', fn (): array => require dirname(__DIR__) . '/secrets/night.php');
}

/** Everything about the night, in order: [id => entry]. */
function secret_night_finds(): array
{
    return array_filter(secret_files()['finds'], fn (array $e): bool => isset($e['night']));
}

/** Which find is a false copy in this player's notebook. */
function secret_forged(int $userid): string
{
    $can = array_keys(array_filter(secret_files()['finds'], fn (array $e): bool => $e['alt'] !== ''));
    return $can[secret_int("{$userid}|forged", count($can))];
}

/** Whether a player holds enough to give an account: enough finds, the false one, and one that it does not agree with. */
function secret_night_ready(int $userid, array $state): bool
{
    $have = array_filter(array_keys(secret_night_finds()), fn (string $id): bool => isset($state['found']["f:{$id}"]));
    $false = secret_forged($userid);
    return count($have) >= MCC_NIGHT_NEED && in_array($false, $have, true) && array_intersect(explode(',', secret_files()['finds'][$false]['vs'] ?? ''), $have);
}

/** The answers to one question, in this player's order: [number of the answer => words]. */
function secret_night_answers(int $userid, int $q): array
{
    $a = secret_night()['asks'][$q][1];
    uksort($a, fn (int $x, int $y): int => secret_int("{$userid}|night|{$q}|{$x}", 1 << 30) <=> secret_int("{$userid}|night|{$q}|{$y}", 1 << 30));
    return $a;
}

/** Give an account. $answers: words chosen for each question; $false: the find they say is wrong. Returns ['why'] or ['right' => how many of six, 'done' => bool, ...]. */
function secret_night_tell(int $userid, array $answers, string $false): array
{
    global $db;
    $now = secret_now();
    $out = $db->transaction(function () use ($db, $userid, $answers, $false, $now): array {
        $me = secret_lock($userid);
        $s = secret_state($userid);
        if ($s['book']['told'] > 0) {
            return ['why' => 'You have told it, and it was right.'];
        }
        if (!secret_night_ready($userid, $s)) {
            return ['why' => 'You do not have enough of it to be sure of anything.'];
        }
        if ($s['book']['told_at'] > $now - MCC_NIGHT_WAIT) {
            return ['why' => 'You have only just written it down. Sleep on it.'];
        }
        $right = $false === secret_forged($userid) ? 1 : 0;
        foreach (secret_night()['asks'] as $q => [, $all, $true]) {
            $right += hash_equals($all[$true], (string)($answers[$q] ?? '')) ? 1 : 0;
        }
        $done = $right === count(secret_night()['asks']) + 1;
        $db->exec('UPDATE `v4_secret_book` SET `told_at` = ?, `told` = ? WHERE `userid` = ?', [$now, $done ? $now : 0, $userid]);
        if (!$done) {
            return ['why' => '', 'right' => $right, 'done' => false];
        }
        [$gains, $said] = secret_give($userid, $me, 'keep:ninth,exp:5,crystals:3', $s);
        secret_news('n', $userid, 'has found a day that was missing');
        return ['why' => '', 'right' => $right, 'done' => true, 'gains' => $gains, 'said' => $said];
    });
    secret_forget();
    return $out;
}

/** The first time something is worked out by anybody, the city changes a little for everybody: the paper and the Wire say so. */
function secret_news(string $what, int $userid, string $line): void
{
    global $db, $set;
    if ($db->exec("UPDATE `settings` SET `conf_value` = CONCAT(`conf_value`, ?) WHERE `conf_name` = 'engine_secrets_news' AND `conf_value` NOT LIKE ?", [$what, "%{$what}%"]) === 1) {
        $set['engine_secrets_news'] = ($set['engine_secrets_news'] ?? '') . $what;
        wire_post('event', $userid, $line);
    }
}

/** Show somebody in the same city something about the night. They get their own copy of it. Null, or why not. */
function secret_show_to(int $userid, string $name, string $id): ?string
{
    global $db;
    $to = (int)$db->value('SELECT `userid` FROM `users` WHERE `username` = ? AND `user_level` <> 0', [$name], 0);
    if ($to === 0 || $to === $userid) {
        return $to === 0 ? 'Nobody goes by that name.' : 'You have seen it.';
    }
    return $db->transaction(function () use ($db, $userid, $to, $id): ?string {
        $who = [];
        foreach ([min($userid, $to), max($userid, $to)] as $u) {      // always in the same order, so that two people showing each other things do not wait for ever
            $who[$u] = secret_lock($u);
        }
        $mine = secret_state($userid);
        $theirs = secret_state($to);
        if (!isset(secret_night_finds()[$id], $mine['found']["f:{$id}"])) {
            return 'That is not in your notebook.';
        }
        if (($no = talk_blocks($userid, $to)) !== null) {
            return $no;
        }
        if ((int)$who[$userid]['location'] !== (int)$who[$to]['location'] || $who[$userid]['jail'] + $who[$to]['jail'] + $who[$userid]['hospital'] + $who[$to]['hospital'] > 0) {
            return 'You have to be in the same city, and both of you at large.';
        }
        if (isset($theirs['found']["f:{$id}"])) {
            return 'They have that one.';
        }
        if (count($theirs['found']) < 3) {
            return 'They would not know what they were looking at. Give them time to notice a few things for themselves.';
        }
        if ($mine['book']['shown'] >= MCC_NIGHT_SHOW || $theirs['book']['shown'] >= MCC_NIGHT_SHOW) {
            return 'That is enough for one day. People notice two heads over one notebook.';
        }
        $db->run('INSERT IGNORE INTO `v4_secrets` (`userid`, `what`, `city`, `at`) VALUES (?, ?, ?, ?)', [$to, "f:{$id}", $who[$to]['location'], secret_now()]);
        $db->exec('UPDATE `v4_secret_book` SET `shown` = `shown` + 1 WHERE `userid` IN (?, ?)', [$userid, $to]);
        event_add($to, "<a href='viewuser.php?u={$userid}'>" . e($who[$userid]['username']) . "</a> showed you something, and you copied it down. <a href='secrets.php?at=night'>Read it</a>");
        return null;
    });
}

// ---- the map

/** The pieces that a player's own finds can turn up. */
function secret_beat(int $userid): array
{
    $all = range(1, MCC_MAP_PIECES);
    usort($all, fn (int $a, int $b): int => secret_int("{$userid}|beat|{$a}", 1 << 30) <=> secret_int("{$userid}|beat|{$b}", 1 << 30));
    return array_slice($all, 0, MCC_MAP_BEAT);
}

function secret_piece_add(int $userid, int $piece, int $n = 1): void
{
    global $db;
    $db->run('INSERT INTO `v4_secret_pieces` (`userid`, `piece`, `qty`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `qty` = `qty` + VALUES(`qty`)', [$userid, $piece, $n]);
}

function secret_piece_take(int $userid, int $piece): bool
{
    global $db;
    return $db->exec('UPDATE `v4_secret_pieces` SET `qty` = `qty` - 1 WHERE `userid` = ? AND `piece` = ? AND `qty` >= 1', [$userid, $piece]) === 1;
}

/** Give a player a piece from their own beat, inside the lock. One already held gets a second draw. Returns what to say. */
function secret_piece_give(int $userid, array $state): string
{
    $beat = secret_beat($userid);
    $n = $beat[random_int(0, MCC_MAP_BEAT - 1)];
    if (isset($state['pieces'][$n])) {
        $n = $beat[random_int(0, MCC_MAP_BEAT - 1)];
    }
    secret_piece_add($userid, $n);
    return "With it is <a href='secrets.php?at=map'>a corner of a map</a>" . (isset($state['pieces'][$n]) ? ', one you have already.' : '.');
}

/** Three spare pieces for one that is missing: any that is missing, so nobody needs anybody. Null, or why not; $got is the piece. */
function secret_pedlar(int $userid, ?int &$got): ?string
{
    global $db;
    $why = null;
    $db->attempt(function () use ($userid, &$got, &$why): bool {
        secret_lock($userid);
        $have = secret_state($userid)['pieces'];
        $gone = array_values(array_diff(range(1, MCC_MAP_PIECES), array_keys($have)));
        $spare = array_filter(array_map(fn (int $q): int => $q - 1, $have));
        if (!$gone) {
            $why = 'You have one of each.';
        } elseif (array_sum($spare) < MCC_MAP_SPARE) {
            $why = 'The pedlar wants ' . MCC_MAP_SPARE . ' that you can spare.';
        }
        if ($why !== null) {
            return false;
        }
        for ($i = 0; $i < MCC_MAP_SPARE; $i++) {
            arsort($spare);
            $n = (int)array_key_first($spare);
            secret_piece_take($userid, $n);
            $spare[$n]--;
        }
        $got = $gone[random_int(0, count($gone) - 1)];
        secret_piece_add($userid, $got);
        return true;
    });
    return $why;
}

/** Put a piece up in exchange for another. It is held until somebody takes the offer or it is taken back. */
function secret_offer(int $userid, int $gives, int $wants): ?string
{
    global $db;
    if ($gives < 1 || $gives > MCC_MAP_PIECES || $wants < 1 || $wants > MCC_MAP_PIECES || $gives === $wants) {
        return 'One piece, for one that is different.';
    }
    $why = null;
    $db->attempt(function () use ($db, $userid, $gives, $wants, &$why): bool {
        secret_lock($userid);
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_secret_swaps` WHERE `userid` = ? AND `state` = 'open'", [$userid]) >= MCC_MAP_OFFERS) {
            $why = 'You have ' . MCC_MAP_OFFERS . ' offers up. Take one back first.';
        } elseif (!secret_piece_take($userid, $gives)) {
            $why = 'You do not have that piece.';
        } else {
            $db->insert('v4_secret_swaps', ['userid' => $userid, 'gives' => $gives, 'wants' => $wants, 'at' => secret_now()]);
        }
        return $why === null;
    });
    return $why;
}

function secret_offer_back(int $userid, int $id): ?string
{
    global $db;
    $ok = $db->attempt(function () use ($db, $userid, $id): bool {
        secret_lock($userid);
        $s = $db->row("SELECT `gives` FROM `v4_secret_swaps` WHERE `id` = ? AND `userid` = ? AND `state` = 'open' FOR UPDATE", [$id, $userid]);
        if ($s === null) {
            return false;
        }
        secret_piece_add($userid, (int)$s['gives']);
        return $db->exec("UPDATE `v4_secret_swaps` SET `state` = 'back' WHERE `id` = ? AND `state` = 'open'", [$id]) === 1;
    });
    return $ok ? null : 'That offer has gone.';
}

/** Take somebody's offer: their piece for yours, one for one, both or neither. */
function secret_swap(int $userid, int $id): ?string
{
    global $db;
    $s = $db->row("SELECT `userid`, `gives`, `wants` FROM `v4_secret_swaps` WHERE `id` = ? AND `state` = 'open'", [$id]);
    if ($s === null || (int)$s['userid'] === $userid) {
        return $s === null ? 'That offer has gone.' : 'That is your own offer.';
    }
    $from = (int)$s['userid'];
    $why = 'That offer has gone.';
    $ok = $db->attempt(function () use ($db, $userid, $from, $id, $s, &$why): bool {
        foreach ([min($userid, $from), max($userid, $from)] as $u) {
            $who[$u] = secret_lock($u);
        }
        if ($db->exec("UPDATE `v4_secret_swaps` SET `state` = 'done', `taker` = ? WHERE `id` = ? AND `state` = 'open'", [$userid, $id]) !== 1) {
            return false;
        }
        if (!secret_piece_take($userid, (int)$s['wants'])) {
            $why = 'You do not have the piece they want.';
            return false;
        }
        secret_piece_add($userid, (int)$s['gives']);
        secret_piece_add($from, (int)$s['wants']);
        event_add($from, "<a href='viewuser.php?u={$userid}'>" . e($who[$userid]['username']) . "</a> took your offer: piece {$s['wants']} of the map is yours. <a href='secrets.php?at=map'>Look at it</a>");
        return true;
    });
    return $ok ? null : $why;
}

/** Paste the twenty-four together. They are used up, and the map is there for good. */
function secret_paste(int $userid): ?string
{
    global $db;
    $ok = $db->attempt(function () use ($db, $userid): bool {
        $me = secret_lock($userid);
        $s = secret_state($userid);
        if (count($s['pieces']) < MCC_MAP_PIECES || isset($s['keeps']['survey'])) {
            return false;
        }
        $db->exec('UPDATE `v4_secret_pieces` SET `qty` = `qty` - 1 WHERE `userid` = ? AND `qty` >= 1', [$userid]);
        secret_give($userid, $me, 'keep:survey,exp:3', $s);
        return true;
    });
    secret_forget();
    return $ok ? null : 'It is not all there yet.';
}

// ---- the last call

/** What was said, word by word, with this game's own number in it. */
function secret_wall_words(): array
{
    $names = ['nought', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine'];
    $n = implode(' ', array_map(fn (string $c): string => $names[(int)$c], str_split((string)secret_wall_adds())));
    return explode(' ', str_replace('{n}', $n, secret_parts()['wall']));
}

function secret_wall_adds(): int
{
    return 111 + secret_int('wall|adds', 888);
}

function secret_wall_full(): bool
{
    global $set;
    return str_contains((string)($set['engine_secrets_news'] ?? ''), 'w');
}

/** How many people have to have heard a word before it is sure. */
function secret_ears(): int
{
    global $db;
    return max(1, (int)ceil((int)$db->value('SELECT COUNT(*) FROM `users` WHERE `laston` > ? AND `user_level` <> 0' . cast_not_sql('`userid`'), [time() - 7 * 86400]) / MCC_SECRET_EARS));
}

/** Answer the telephone, inside the lock: hear one word that is new to this player, one that others have half heard if there is one. */
function secret_hear(int $userid, int $now): array
{
    global $db;
    $words = secret_wall_words();
    $mine = array_map('intval', array_column($db->all('SELECT `n` FROM `v4_secret_heard` WHERE `userid` = ?', [$userid]), 'n'));
    $sure = array_map('intval', array_column($db->all('SELECT `n` FROM `v4_secret_wall`'), 'n'));
    $can = array_values(array_diff(array_keys($words), $mine, $sure));
    if (!$can) {
        return ['why' => 'Only breathing. You have heard all that you are going to; the rest is for other ears.'];
    }
    $half = array_values(array_intersect(array_map('intval', array_column($db->all('SELECT `n` FROM `v4_secret_heard` GROUP BY `n` ORDER BY COUNT(*) DESC LIMIT 40'), 'n')), $can));
    $n = $half && random_int(1, 100) <= 70 ? $half[random_int(0, min(9, count($half) - 1))] : $can[random_int(0, count($can) - 1)];
    $db->run('INSERT IGNORE INTO `v4_secret_heard` (`n`, `userid`, `at`) VALUES (?, ?, ?)', [$n, $userid, $now]);
    $db->exec('UPDATE `v4_secret_book` SET `calls` = `calls` + 1 WHERE `userid` = ?', [$userid]);
    if ((int)$db->value('SELECT COUNT(*) FROM `v4_secret_heard` WHERE `n` = ?', [$n]) >= secret_ears()) {
        $db->run('INSERT IGNORE INTO `v4_secret_wall` (`n`, `at`) VALUES (?, ?)', [$n, $now]);
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_secret_wall`') >= count($words)) {
            secret_news('w', $userid, 'heard the last word of a very long telephone call');
        }
    }
    return ['word' => $words[$n]];
}

/** A player's own number on the exchange: four figures, none of them nought. */
function secret_number(int $userid): string
{
    return implode('', array_map(fn (int $i): int => 1 + secret_int("{$userid}|number|{$i}", 9), range(1, 4)));
}

/** Ring position nine back with an answer. Null when it is right, or what happened. */
function secret_ring(int $userid, string $answer): ?string
{
    global $db;
    $now = secret_now();
    $why = $db->transaction(function () use ($db, $userid, $answer, $now): ?string {
        $me = secret_lock($userid);
        $s = secret_state($userid);
        if (!secret_wall_full()) {
            return 'Nobody picks up. The message is not all there yet.';
        }
        if ($s['book']['rang'] > 0) {
            return 'You have rung, and she was glad.';
        }
        if (count($s['found']) < MCC_CALL_KNOWN) {
            return 'She says she does not know your voice yet. Look about you some more, and ring again.';
        }
        if ($s['book']['rang_at'] > $now - 3600) {
            return 'The line is engaged. Give it an hour.';
        }
        $right = hash_equals((string)((int)strrev(secret_number($userid)) + secret_wall_adds()), (string)preg_replace('/\D/', '', $answer));
        $db->exec('UPDATE `v4_secret_book` SET `rang_at` = ?, `rang` = ? WHERE `userid` = ?', [$now, $right ? $now : 0, $userid]);
        if ($right) {
            secret_give($userid, $me, 'keep:headset,room:exchange,power:nerve,exp:5', $s);
        }
        return $right ? null : '"No, love," says a voice, not unkindly. "Try it again. Take your time." The line will be free in an hour.';
    });
    secret_forget();
    return $why;
}

// ---- the small case of the week

function secret_week(?int $now = null): string
{
    return 'w' . date('o-W', $now ?? secret_now());
}

/**
 * Put together the case for a week. The same week always gives the same case, so one that was begun can be finished whenever.
 * It is written out in the same form as any other hunt and read back in, and secret_check() has to pass it (tests/v4/secrets.py tries four years of them).
 */
function secret_compose(string $week): array
{
    return once("secret_{$week}", function () use ($week): array {
        $p = secret_parts();
        $r = fn (string $what, int $n): int => secret_int("{$week}|{$what}", $n);
        [$title, $who, $lost, $end] = $p['frames'][$r('frame', count($p['frames']))];
        [$at, $sign, $pass, $body] = $p['ins'][$r('in', count($p['ins']))];
        $kind = array_keys($p['locks'])[$r('lock', count($p['locks']))];
        $clue = $p['locks'][$kind][$r('clue', count($p['locks'][$kind]))][1];
        [$page, $door] = $p['doors'][$r('door', count($p['doors']))];
        $ask = $p['asks'][$kind];
        $say = fn (string $s): string => strtr($s, ['{who}' => $who, '{what}' => $lost, '{door}' => preg_replace('/[\[\]]/', '', $door)]);
        $text = "@ {$week} | {$title} | lv=1 week\nvar where: district\nvar when: hours 7-12,11-16,16-21,19-0\nvar key: {$kind}\n"
            . "* A small thing | at={$at}" . ($sign !== '' ? " sign={$sign}" : '') . " pic=letter\n~ {$say($pass)}\n{$say($body)}\nIt is about {$lost}. " . $p['middles'][$r('middle', count($p['middles']))] . "\n"
            . "* The witness | at=streets:{where} by={when} pic=hat\n~ Somebody by a wall is [looking at everything but you].\n{$clue}\n\"And then {$say($door)}\"\n? You were told which part of town, and when.\n? {where}, {when}.\n"
            . "* The way in | at=page:{$page} wait=1 ask={$ask}:{key} pic=key\n~ {$door}\nThat was it. Behind it, wrapped in a newspaper with no date, is what you came for.\n? " . implode("\n? ", array_map($say, $p['hints'])) . "\n"
            . "= {$title} | gives=map,exp:2\n{$end}\n";
        return secret_parse($text)['hunts'][$week];
    });
}
