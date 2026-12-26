<?php
declare(strict_types=1);

/**
 * LMCodes: players in the pews of faith.php. The rules are here, and what is shown is in FaithView.php. The faiths themselves are the residents' (Faith.php): nobody here believes anything on a player's behalf.
 *
 * A player may sit in one chapel (v4_faith_players), light a candle there once a day, and be known a little for it: standing goes up by one for a candle, never over MCC_PEW_MOST, and after a few days
 * without one it wears off by one a day. It is worked out when somebody looks, so nothing has to go round. Whoever is known well enough may hold the keys of a chapel that has no keeper: they choose what the
 * preacher talks about, and where the plate goes out of three honest places. They never see a dollar of it. The keys go back by themselves after a week without a candle.
 *
 * Standing cannot be spent, buys nothing, and counts for nothing outside this page. Nothing here reads or writes anybody's money. Days are numbers (living_day()), as `lit`, `sat`, `spoke` and `passed` are.
 * Locks: a chapel, then the player's own row, then a prayer.
 */
const MCC_PEW_MOST = 100;                  // the most anybody can be known in a chapel
const MCC_PEW_GRACE = 3;                   // days without a candle that nobody mentions
const MCC_PEW_KEEPER = 7;                  // the standing it takes to be trusted with the keys
const MCC_PEW_LAPSE = 7;                   // days without a candle, and somebody else has the keys
const MCC_PEW_GOES = ['poor', 'roof', 'feast'];        // where a keeper may send the plate: never to the old man, and never to the preacher

/** What is left of somebody's standing: a candle was last lit on day $lit, and it is day $today. */
function pew_standing(int $standing, int $lit, int $today): int
{
    return max(0, min(MCC_PEW_MOST, $standing) - max(0, $today - $lit - 1 - MCC_PEW_GRACE));
}

/** Whether whoever last lit a candle on day $lit has been away for too long to keep the keys. */
function pew_lapsed(int $lit, int $today): bool
{
    return $today - $lit - 1 >= MCC_PEW_LAPSE;
}

/**
 * Where a player sits and how they stand there, as of now: whole numbers, and `today` (whether today's candle is lit), `keeper` (whether they have the keys). `chapel` and `faith` are 0 when it has closed or died
 * since. One query, besides the lists of faiths and chapels, which a page has read anyway.
 */
function faith_player(int $userid, ?int $now = null, bool $lock = false): array
{
    global $db;
    $day = living_day($now);
    $p = $db->row('SELECT * FROM `v4_faith_players` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]);
    $p = array_map('intval', $p ?? array_fill_keys(['userid', 'faith', 'chapel', 'standing', 'candles', 'lit', 'sat', 'joined', 'spoke', 'passed'], 0));
    $p['userid'] = $userid;
    $chapel = $p['chapel'] > 0 ? faith_chapels()[$p['chapel']] ?? null : null;
    $p['chapel'] = $chapel['id'] ?? 0;
    $p['faith'] = isset(faiths()[$p['faith']]) ? $p['faith'] : 0;
    $p['standing'] = $p['faith'] > 0 ? pew_standing($p['standing'], $p['lit'], $day) : 0;
    $p['today'] = $p['lit'] >= $day;
    $p['keeper'] = $chapel !== null && $chapel['keeper'] === $userid && !pew_lapsed($p['lit'], $day);
    return $p;
}

/** Who has the keys of a chapel, or 0. Keys nobody has used for a week are taken back as this is asked. $c: from faith_chapels(). $lit: the keeper's last candle, for whoever has read it already. */
function faith_keeper(array $c, ?int $now = null, ?int $lit = null): int
{
    global $db;
    $id = (int)$c['keeper'];
    if ($id === 0) {
        return 0;
    }
    $lit ??= (int)$db->value('SELECT `lit` FROM `v4_faith_players` WHERE `userid` = ? AND `chapel` = ?', [$id, (int)$c['id']], 0);
    if (!pew_lapsed($lit, living_day($now))) {
        return $id;
    }
    $db->exec('UPDATE `v4_chapels` SET `keeper` = 0 WHERE `id` = ? AND `keeper` = ?', [(int)$c['id'], $id]);
    faith_chapels(true);
    return 0;
}

/** Whether somebody's row is there to be locked. In a transaction, before faith_player(..., lock: true). */
function pew_row(int $userid): void
{
    global $db;
    $db->exec('INSERT IGNORE INTO `v4_faith_players` (`userid`) VALUES (?)', [$userid]);
}

/**
 * Take a seat in a chapel of the city they are in. Null, or why not. One at a time: whoever sits elsewhere gets up. Another chapel of the same faith knows half of what the last one did, and another faith nothing.
 * Whose chapel has closed has lost nothing. Once a day, or somebody would be in every chapel by the evening.
 */
function pew_join(int $userid, int $chapel, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $why = $db->transaction(function () use ($db, $userid, $chapel, $now): ?string {
        $db->row('SELECT `id` FROM `v4_chapels` WHERE `keeper` = ? FOR UPDATE', [$userid]);
        pew_row($userid);
        $u = $db->row('SELECT `location`, `jail`, `hospital`, `user_level` FROM `users` WHERE `userid` = ?', [$userid]);
        $c = faith_chapels(true)[$chapel] ?? null;
        faiths(true);
        $p = faith_player($userid, $now, true);
        $day = living_day($now);
        if ($u === null || (int)$u['user_level'] === 0 || $c === null || !isset(faiths()[$c['faith']])) {
            return 'That chapel has closed. There is a notice on the door, and it is spelt wrong.';
        }
        if ((int)$u['jail'] > 0 || (int)$u['hospital'] > 0) {
            return (int)$u['jail'] > 0 ? 'You are in jail. They would keep you a seat, but not for that long.' : 'You are in hospital. Sit up first, and then sit down.';
        }
        if ((int)$u['location'] !== $c['city']) {
            return 'It is in ' . text_from_html(city_name($c['city'])) . ', and you are not.';
        }
        if ($p['chapel'] === $chapel) {
            return 'You have a seat there. It is the one that creaks.';
        }
        if ($p['sat'] >= $day) {
            return 'You have changed your seat once today. People were beginning to watch.';
        }
        $known = $p['faith'] !== $c['faith'] ? 0 : ($p['chapel'] > 0 ? intdiv($p['standing'], 2) : $p['standing']);
        $db->exec('UPDATE `v4_chapels` SET `keeper` = 0 WHERE `keeper` = ? AND `id` <> ?', [$userid, $chapel]);
        // the days that wore off are taken off now, and today's candle stays lit: a new seat is not a second one. A day in the pew nobody has missed yet counts as yesterday's
        $db->exec('UPDATE `v4_faith_players` SET `faith` = ?, `chapel` = ?, `standing` = ?, `lit` = GREATEST(`lit`, ?), `sat` = ?, `joined` = ? WHERE `userid` = ?', [$c['faith'], $chapel, $known, $day - 1, $day, $now, $userid]);
        return null;
    });
    $why === null && faith_chapels(true);
    return $why;
}

/** Get up and go. What they were known for goes with it. Whether they had a seat. */
function pew_leave(int $userid): bool
{
    global $db;
    $had = $db->transaction(function () use ($db, $userid): bool {
        $db->exec('UPDATE `v4_chapels` SET `keeper` = 0 WHERE `keeper` = ?', [$userid]);
        return $db->exec('UPDATE `v4_faith_players` SET `faith` = 0, `chapel` = 0, `standing` = 0 WHERE `userid` = ? AND (`faith` > 0 OR `chapel` > 0)', [$userid]) === 1;
    });
    faith_chapels(true);
    return $had;
}

/** Light today's candle: for the chapel, or for one prayer that is waiting in it. ['ok' => bool, 'said' => plain words, 'standing' => what they are known by now]. */
function pew_candle(int $userid, int $prayer = 0, ?int $now = null): array
{
    global $db;
    $now ??= time();
    return $db->transaction(function () use ($db, $userid, $prayer, $now): array {
        $day = living_day($now);
        $p = faith_player($userid, $now, true);
        $no = fn (string $why): array => ['ok' => false, 'said' => $why, 'standing' => $p['standing']];
        if ($p['chapel'] === 0) {
            return $no('You have no seat anywhere, and the candles are for people with seats.');
        }
        if ($p['today']) {
            return $no('You have lit one today. The box by the rack is counting.');
        }
        $who = null;
        if ($prayer > 0) {
            $who = $db->row('SELECT `u`.`username` FROM `v4_prayers` AS `p` LEFT JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`id` = ? AND `p`.`chapel` = ? AND `p`.`state` = 0 AND `p`.`ends` > ?', [$prayer, $p['chapel'], faith_prayers_clock($now)]);
            if ($who === null || $db->exec('UPDATE `v4_prayers` SET `candles` = LEAST(65000, `candles` + 1) WHERE `id` = ? AND `state` = 0', [$prayer]) !== 1) {
                return $no('Nobody is waiting on that one any more. Your candle is still in your hand.');
            }
        }
        $standing = min(MCC_PEW_MOST, $p['standing'] + 1);
        $db->exec('UPDATE `v4_faith_players` SET `standing` = ?, `candles` = `candles` + 1, `lit` = ? WHERE `userid` = ?', [$standing, $day, $userid]);
        $of = resident_plain(text_from_html((string)($who['username'] ?? '')));
        return ['ok' => true, 'said' => $who === null ? faith_line('pews', 'candle', "candle/{$userid}/{$day}") : faith_line('pews', 'candle_for', "candle/{$userid}/{$day}", ['who' => $of !== '' ? $of : 'somebody']), 'standing' => $standing];
    });
}

/** Take the keys of the chapel they sit in. Null, or why not. */
function pew_keep(int $userid, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    if (cast_is($userid)) {
        return 'The keys are for somebody who is not in the paper every week.';
    }
    $why = $db->transaction(function () use ($db, $userid, $now): ?string {
        $p = faith_player($userid, $now);
        if ($p['chapel'] === 0) {
            return 'You would need a seat before you need a key.';
        }
        $c = faith_ints($db->row('SELECT * FROM `v4_chapels` WHERE `id` = ? AND `ended` = 0 FOR UPDATE', [$p['chapel']]) ?? ['id' => 0, 'keeper' => 0]);
        $p = faith_player($userid, $now, true);
        if ($c['id'] === 0 || $p['chapel'] !== $c['id']) {
            return 'That chapel has closed. The keys open nothing now.';
        }
        if ($p['standing'] < MCC_PEW_KEEPER) {
            return 'They do not know you well enough yet. It takes a standing of ' . MCC_PEW_KEEPER . ', and you have ' . $p['standing'] . '.';
        }
        $has = faith_keeper($c, $now);
        if ($has !== 0) {
            return $has === $userid ? 'You have the keys. They are in your other coat.' : 'Somebody has the keys, and is standing in front of the hook.';
        }
        // and the plate is what the form in front of them says it is
        $db->exec("UPDATE `v4_chapels` SET `keeper` = ?, `goes` = IF(`goes` IN ('poor', 'roof', 'feast'), `goes`, 'poor') WHERE `id` = ?", [$userid, $c['id']]);
        // nobody is named: they may put the keys back tomorrow, and a record stays
        if ($db->value("SELECT 1 FROM `v4_faith_log` WHERE `chapel` = ? AND `kind` = 'keeper' AND `at` > ? LIMIT 1", [$c['id'], $now - 7 * 86400]) === null) {
            faith_note('keeper', 1, "{$c['name']} has a keeper, off the street and not a resident. The preacher has moved the good biscuits.", ['city' => $c['city'], 'faith' => $c['faith'], 'chapel' => $c['id']]);
        }
        return null;
    });
    faith_chapels(true);
    return $why;
}

/** Put the keys back on the hook. Whether they had them. */
function pew_hand(int $userid): bool
{
    global $db;
    $had = $db->exec('UPDATE `v4_chapels` SET `keeper` = 0 WHERE `keeper` = ?', [$userid]) > 0;
    faith_chapels(true);
    return $had;
}

/** One of the two things a keeper settles, once a day each: 'theme', what the sermon is about, or 'goes', where the plate goes. Null, or why not. */
function pew_says(int $userid, string $what, string $says, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    if (!match ($what) {
        'theme' => isset(pew_themes()[$says]), 'goes' => in_array($says, MCC_PEW_GOES, true), default => false
    }) {
        return $what === 'goes' ? 'It does not go there. Not while you have the keys.' : 'Nobody has ever got a sermon out of that.';
    }
    $mark = $what === 'theme' ? 'spoke' : 'passed';
    $why = $db->transaction(function () use ($db, $userid, $what, $says, $mark, $now): ?string {
        $db->row('SELECT `id` FROM `v4_chapels` WHERE `keeper` = ? AND `ended` = 0 FOR UPDATE', [$userid]);
        faith_chapels(true);
        $p = faith_player($userid, $now, true);
        if (!$p['keeper'] || cast_is($userid)) {
            return 'That is for the keeper to say, and you do not have the keys.';
        }
        if ($p[$mark] >= living_day($now)) {
            return $what === 'theme' ? 'The preacher has one sermon a day in them, and has it by heart now.' : 'The plate has been told once today, and it is only a plate.';
        }
        $db->exec("UPDATE `v4_chapels` SET `{$what}` = ? WHERE `id` = ? AND `keeper` = ?", [$says, $p['chapel'], $userid]);
        $db->exec("UPDATE `v4_faith_players` SET `{$mark}` = ? WHERE `userid` = ?", [living_day($now), $userid]);
        return null;
    });
    faith_chapels(true);
    return $why;
}

/** What a sermon can be about: key => what it is called, in the order they are offered. The keys are the ones the preachers have (FaithChapels.php). */
function pew_themes(): array
{
    return faith_words('pews')['themes'];
}

/** A whole file of words out of engine/faith/. */
function faith_words(string $file): array
{
    static $files = [];
    return $files[$file] ??= require dirname(__DIR__) . "/faith/{$file}.php";
}

/** How firmly somebody believes, in a few words. */
function faith_firmly(int $belief): string
{
    return match (true) {
        $belief >= 85 => 'and will tell you about it',
        $belief >= 65 => 'firmly',
        $belief >= 45 => 'more or less',
        $belief >= 25 => 'when it suits them',
        default => 'in bad weather',
    };
}

/**
 * On a resident's profile: what they hold with. $u: `userid`, and `fb_faith`, `fb_chapel` and `fb_belief` of their row in v4_believers with `fb_name` and `fb_pew`, the names of the two, where the caller's
 * own query has them (MCC_PEW_JOIN); otherwise one query here. '' for a player, and for somebody nobody has asked yet.
 */
function faith_believes_html(array $u): string
{
    global $db;
    if (!array_key_exists('fb_faith', $u)) {
        $u = $db->row('SELECT `r`.`userid`, ' . MCC_PEW_COLUMNS . ' FROM `v4_residents` AS `r` ' . MCC_PEW_JOIN . ' WHERE `r`.`userid` = ?', [(int)$u['userid']]) ?? ['fb_faith' => null];
    }
    if ($u['fb_faith'] === null) {
        return '';
    }
    if ($u['fb_name'] === null) {
        return "<div class='fw-on'><dt>Holds with</dt><dd>Nothing much<small>There are <a href='faith.php'>people who do</a>.</small></dd></div>";
    }
    return "<div class='fw-on'><dt>Holds with</dt><dd><a href='faith.php?f=" . (int)$u['fb_faith'] . "'>" . e((string)$u['fb_name']) . '</a>, ' . faith_firmly((int)$u['fb_belief']) . '<small>'
        . ($u['fb_pew'] !== null ? "Sits in <a href='faith.php?c=" . (int)$u['fb_chapel'] . "'>" . e((string)$u['fb_pew']) . '</a>.' : 'There is no chapel of theirs here. They manage.') . '</small></dd></div>';
}

/** For a query that has v4_residents as `r`: what faith_believes_html() wants to know. */
const MCC_PEW_COLUMNS = '`fb`.`faith` AS `fb_faith`, `fb`.`chapel` AS `fb_chapel`, `fb`.`belief` AS `fb_belief`, `ff`.`name` AS `fb_name`, `fc`.`name` AS `fb_pew`';
const MCC_PEW_JOIN = 'LEFT JOIN `v4_believers` AS `fb` ON `fb`.`userid` = `r`.`userid` LEFT JOIN `v4_faiths` AS `ff` ON `ff`.`id` = `fb`.`faith` AND `ff`.`ended` = 0 LEFT JOIN `v4_chapels` AS `fc` ON `fc`.`id` = `fb`.`chapel` AND `fc`.`ended` = 0';
