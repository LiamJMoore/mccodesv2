<?php
declare(strict_types=1);

/**
 * LMCodes: asking after somebody on the hitlist. This is about another player, so it is a small thing and kept small.
 *
 * A licensed hunter can ask which cities somebody with a price on their head has been seen in. The answer is a few
 * cities, with the right one among them, and never fewer than MCC_HUNT_TRAIL_CITIES. The others are chosen by the target, the
 * city and a secret, not by the asking, so asking again, or asking a friend to, gives the same cities and narrows
 * nothing down. It says nothing about what they are doing or when they are about.
 *
 * Each hunter asks a few times a day, each target is asked about a few times a day and no more, by everybody together,
 * and is told the first time each day. Against it: laying a false trail (the answer is wrong, and does not say so),
 * lying low (engine/mods/Heat.php: nobody has seen them), or paying for a double (twice as many cities, and the name of whoever asks).
 */
const MCC_HUNT_TRAIL_CITIES = 3;
const MCC_HUNT_TRAIL_DOUBLED = 6;
const MCC_HUNT_TRAIL_ASKS = 5;                            // a day, for one hunter
const MCC_HUNT_TRAIL_ASKED = 4;                           // a day, about one player
const MCC_HUNT_TRAIL_LEVEL = 8;                           // nobody below this can be asked about: there are too few cities to be vague about
const MCC_HUNT_TRAIL_PRICE = 0.3;                         // percent of the hunter's ordinary day
const MCC_HUNT_TRAIL_COVERS = ['trail' => [1.0, 24], 'double' => [2.0, 48]];              // percent of the target's ordinary day, and hours

function hunt_trail_price(int $level): int
{
    return max(20, (int)round(phone_day($level) * MCC_HUNT_TRAIL_PRICE / 100 / 10) * 10);
}

function hunt_trail_cover_price(string $what, int $level): int
{
    return max(50, (int)round(phone_day($level) * MCC_HUNT_TRAIL_COVERS[$what][0] / 100 / 10) * 10);
}

function hunt_trail_cover(int $userid): array
{
    global $db;
    return array_map('intval', $db->row('SELECT * FROM `v4_covers` WHERE `userid` = ?', [$userid]) ?? ['userid' => $userid, 'trail_until' => 0, 'trail_city' => 0, 'double_until' => 0]);
}

/** What a hunter has been told today: [target => [city, ...] or [] for nobody has seen them]. */
function hunt_trail_today(int $hunter): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `target`, `cities` FROM `v4_tracks` WHERE `hunter` = ? AND `day` = ?', [$hunter, date('Y-m-d')]) as $r) {
        $out[(int)$r['target']] = array_map('intval', array_filter(explode(',', (string)$r['cities'])));
    }
    return $out;
}

/** The cities that are named for somebody who is in $true. Always the same ones for the same target and city. $cities are those they could be in. */
function hunt_trail_cities(int $target, int $true, array $cities, array $cover, int $now, string $key): array
{
    $false = $cover['trail_until'] > $now;
    $about = $false ? $cover['trail_city'] : $true;
    if (!$false && !in_array($true, $cities, true)) {
        return [];
    }
    $n = $cover['double_until'] > $now ? MCC_HUNT_TRAIL_DOUBLED : MCC_HUNT_TRAIL_CITIES;
    $rest = array_diff($cities, [$true, $about]);
    usort($rest, fn (int $a, int $b): int => hash_hmac('sha256', "{$target}|{$about}|{$a}", $key) <=> hash_hmac('sha256', "{$target}|{$about}|{$b}", $key));
    $out = $about === $true && $false ? array_slice($rest, 0, $n) : [$about, ...array_slice($rest, 0, $n - 1)];
    sort($out);
    return $out;
}

/** Ask. The cities, [] if nobody has seen them, or a string: why not. */
function hunt_trail_ask(int $hunter, int $target): array|string
{
    global $db, $set;
    return $db->transaction(function () use ($db, $set, $hunter, $target): array|string {
        $db->all('SELECT `userid` FROM `users` WHERE `userid` IN (?, ?) ORDER BY `userid` FOR UPDATE', [$hunter, $target]);
        $me = streets_player($hunter, true);
        $now = time();
        $day = date('Y-m-d', $now);
        $hr = hunter_row($hunter);
        $t = $db->row('SELECT `level`, `location`, `username` FROM `users` WHERE `userid` = ?', [$target]);
        if ($hr['rank'] < 1 || $hr['licence'] <= $now) {
            return 'The people who see things only talk to a licensed hunter.';
        }
        if ($me['jail'] > 0 || $me['hospital'] > 0) {
            return 'Not from here.';
        }
        if ($target === $hunter || $t === null || bounty_on($target) <= 0) {
            return $target === $hunter ? 'You know where you are.' : 'There is no price on them.';
        }
        if ((int)$t['level'] < MCC_HUNT_TRAIL_LEVEL) {
            return 'They are new here. Nobody will help you with that.';
        }
        if ($db->value('SELECT 1 FROM `v4_tracks` WHERE `hunter` = ? AND `target` = ? AND `day` = ?', [$hunter, $target, $day]) !== null) {
            return 'You have asked about them today. The answer would be the same.';
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_tracks` WHERE `hunter` = ? AND `day` = ?', [$hunter, $day]) >= MCC_HUNT_TRAIL_ASKS) {
            return 'You have asked ' . MCC_HUNT_TRAIL_ASKS . ' times today, and people have started to ask about you.';
        }
        $asked = (int)$db->value('SELECT COUNT(*) FROM `v4_tracks` WHERE `target` = ? AND `day` = ?', [$target, $day]);
        if ($asked >= MCC_HUNT_TRAIL_ASKED) {
            return 'Too many people have asked about them today. Everybody has gone quiet. Try tomorrow.';
        }
        $price = hunt_trail_price((int)$me['level']);
        if (!wallet_take($hunter, 'money', $price)) {
            return 'It takes ' . money_formatter($price) . ' to loosen the right tongues.';
        }
        $cover = hunt_trail_cover($target);
        $cities = [];
        if ((int)$db->value('SELECT `low_until` FROM `v4_heat` WHERE `userid` = ?', [$target], 0) <= $now) {
            $all = array_map('intval', array_column($db->all('SELECT `cityid` FROM `cities` WHERE `cityminlevel` <= ? ORDER BY `cityid`', [(int)$t['level']]), 'cityid'));
            $cities = hunt_trail_cities($target, (int)$t['location'], $all, $cover, $now, (string)($set['engine_hunt_key'] ?? ''));
        }
        $db->insert('v4_tracks', ['hunter' => $hunter, 'target' => $target, 'day' => $day, 'at' => $now, 'cities' => implode(',', $cities)]);
        $name = $cover['double_until'] > $now ? "<a href='viewuser.php?u={$hunter}'>" . e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$hunter])) . '</a> has' : '';
        if ($name !== '' || $asked === 0) {
            event_add($target, ($name !== '' ? "Your double was followed for an hour. {$name}" : 'A hunter has') . " been asking which city you are in. They were told a few, and not which. <a href='bounties.php#cover'>What you can do about it</a>");
        }
        return $cities;
    });
}

/** Lay a false trail, or hire a double. Null, or why not. */
function hunt_trail_hide(int $userid, string $what): ?string
{
    global $db;
    $why = null;
    $db->attempt(function () use ($db, $userid, $what, &$why): bool {
        $me = streets_player($userid, true);
        $now = time();
        if (!isset(MCC_HUNT_TRAIL_COVERS[$what]) || bounty_on($userid) <= 0) {
            $why = 'Nobody has put a price on you.';
            return false;
        }
        $cover = hunt_trail_cover($userid);
        if ($cover["{$what}_until"] > $now) {
            $why = 'That is still working.';
            return false;
        }
        if (!wallet_take($userid, 'money', hunt_trail_cover_price($what, (int)$me['level']))) {
            $why = 'That is ' . money_formatter(hunt_trail_cover_price($what, (int)$me['level'])) . ', and you have not got it on you.';
            return false;
        }
        $until = $now + MCC_HUNT_TRAIL_COVERS[$what][1] * 3600;
        $city = 0;
        if ($what === 'trail') {
            $all = array_map('intval', array_column($db->all('SELECT `cityid` FROM `cities` WHERE `cityminlevel` <= ? AND `cityid` <> ?', [max(MCC_HUNT_TRAIL_LEVEL, (int)$me['level']), (int)$me['location']]), 'cityid'));
            $city = $all[random_int(0, count($all) - 1)];
        }
        $db->run('INSERT INTO `v4_covers` (`userid`, `trail_until`, `trail_city`, `double_until`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE ' . ($what === 'trail' ? '`trail_until` = VALUES(`trail_until`), `trail_city` = VALUES(`trail_city`)' : '`double_until` = VALUES(`double_until`)'),
            [$userid, $what === 'trail' ? $until : 0, $city, $what === 'double' ? $until : 0]);
        return true;
    });
    return $why;
}
