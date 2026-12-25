<?php
declare(strict_types=1);

/**
 * The Gold Shop: things to spend gold on. Nothing here makes a player stronger than another in a way money
 * alone could: refills are limited to a few a day, and the rest is room, how you look and how much there is to do.
 *
 * Prices are the constants below. How many refills a day is the owner's to set (staff_store.php?v=balance). To add a
 * name colour or a badge, add a line. Lasting upgrades are in Members.php.
 */
const MCC_PERK_REFILLS = [
    'energy' => ['name' => 'Energy refill', 'price' => 12, 'what' => 'Fills your energy bar.'],      // the price is a setting: ct_refillprice
    'brave' => ['name' => 'Brave refill', 'price' => 8, 'what' => 'Fills your brave bar.'],
    'will' => ['name' => 'Will refill', 'price' => 5, 'what' => 'Fills your will bar, so gym sessions gain more.'],
    'hp' => ['name' => 'Patch up', 'price' => 5, 'what' => 'Fills your health bar.'],
];
const MCC_PERK_COLOUR_PRICE = 60;         // once; changing colour afterwards is free
const MCC_PERK_COLOURS = ['Gold' => '#FBBF24', 'Emerald' => '#34D399', 'Sky' => '#38BDF8', 'Violet' => '#A78BFA', 'Rose' => '#FB7185', 'Orange' => '#FB923C', 'Lime' => '#A3E635', 'White' => '#FFFFFF'];
const MCC_PERK_BADGES = [
    'supporter' => ['name' => 'Supporter', 'price' => 25],
    'highroller' => ['name' => 'High Roller', 'price' => 50],
    'shark' => ['name' => 'Shark', 'price' => 50],
    'ghost' => ['name' => 'Ghost', 'price' => 75],
    'kingpin' => ['name' => 'Kingpin', 'price' => 150],
    'untouchable' => ['name' => 'Untouchable', 'price' => 300],
];
const MCC_PERK_MISSION_PRICE = 15;        // a fourth mission for today, once a day

/** What a player owns: ['name_colour' => '#hex', 'badge_shown' => 'key', 'badge:shark' => '1', ...]. Kept for the request.
 *  A page that lists many players passes all their ids first, perks_of(0, $ids), and then perk_name() asks nothing more. */
function perks_of(int $userid, array $also = []): array
{
    global $db;
    static $cache = [];
    $also = array_values(array_diff(array_unique(array_map('intval', $also)), array_keys($cache), [0]));
    if ($also) {
        $cache += array_fill_keys($also, []);
        foreach ($db->all('SELECT `userid`, `perk`, `value` FROM `v3_perks` WHERE `userid` IN (' . implode(',', array_fill(0, count($also), '?')) . ')', $also) as $r) {
            $cache[(int)$r['userid']][$r['perk']] = $r['value'];
        }
    }
    if ($userid === 0) {
        return [];
    }
    if (!isset($cache[$userid]) || !empty($GLOBALS['mcc_perks_stale'][$userid])) {
        $cache[$userid] = [];
        $none = isset($GLOBALS['mcc_perks_none'][$userid]) && empty($GLOBALS['mcc_perks_stale'][$userid]);      // the page has looked already, with something else it asked (viewuser.php)
        foreach ($none ? [] : $db->all('SELECT `perk`, `value` FROM `v3_perks` WHERE `userid` = ?', [$userid]) as $r) {
            $cache[$userid][$r['perk']] = $r['value'];
        }
        unset($GLOBALS['mcc_perks_stale'][$userid]);
    }
    return $cache[$userid];
}

/** A player's name as it should be shown: in their colour if they have one, with their badge if they show one. */
function perk_name(int $userid, string $username): string
{
    if (($worn = staff_name($userid, e($username))) !== null) {
        return $worn . founder_mark($userid);                      // staff wear their rank's colour and tag, which no perk can copy (engine/mods/StaffRanks.php)
    }
    $p = perks_of($userid);
    $name = e($username);
    $colour = $p['name_colour'] ?? '';
    if (in_array($colour, MCC_PERK_COLOURS, true)) {
        $name = "<span style='color:{$colour};font-weight:bold;'>{$name}</span>";
    }
    $badge = $p['badge_shown'] ?? '';
    if ($badge !== '' && isset(MCC_PERK_BADGES[$badge], $p['badge:' . $badge])) {
        $name .= " <span class='perk-badge'>" . e(MCC_PERK_BADGES[$badge]['name']) . '</span>';
    }
    return $name . founder_mark($userid) . patron_mark($p);
}

/** How many of a daily-limited thing the player has used today. */
function perk_used_today(int $userid, string $perk, ?string $today = null): int
{
    global $db;
    return (int)$db->value('SELECT `uses` FROM `v3_perk_uses` WHERE `userid` = ? AND `day` = ? AND `perk` = ?', [$userid, $today ?? date('Y-m-d'), $perk], 0);
}

/** The same for every perk used today: perk => uses. */
function perks_used_today(int $userid): array
{
    global $db;
    return array_map('intval', array_column($db->all('SELECT `perk`, `uses` FROM `v3_perk_uses` WHERE `userid` = ? AND `day` = ?', [$userid, date('Y-m-d')]), 'uses', 'perk'));
}

/** Count one use against a daily limit. True if there was one left. Call inside $db->attempt(). */
function perk_use(int $userid, string $perk, int $limit, ?string $today = null, int $n = 1): bool
{
    global $db;
    $today ??= date('Y-m-d');
    // not INSERT IGNORE: that leaves everybody who asked together holding a shared lock, and none of them can then update
    $db->run('INSERT INTO `v3_perk_uses` (`userid`, `day`, `perk`, `uses`) VALUES (?, ?, ?, 0) ON DUPLICATE KEY UPDATE `uses` = `uses`', [$userid, $today, $perk]);
    return $db->exec('UPDATE `v3_perk_uses` SET `uses` = `uses` + ? WHERE `userid` = ? AND `day` = ? AND `perk` = ? AND `uses` + ? <= ?', [$n, $userid, $today, $perk, $n, $limit]) === 1;
}

/** The same for something of which any part will do: counts as many of $n as there is still room for today, and returns how many that was. */
function perk_use_some(int $userid, string $perk, int $limit, int $n, ?string $today = null): int
{
    global $db;
    $today ??= date('Y-m-d');
    return $db->transaction(function () use ($db, $userid, $perk, $limit, $n, $today): int {
        $db->run('INSERT INTO `v3_perk_uses` (`userid`, `day`, `perk`, `uses`) VALUES (?, ?, ?, 0) ON DUPLICATE KEY UPDATE `uses` = `uses`', [$userid, $today, $perk]);
        $some = max(0, min($n, $limit - (int)$db->value('SELECT `uses` FROM `v3_perk_uses` WHERE `userid` = ? AND `day` = ? AND `perk` = ? FOR UPDATE', [$userid, $today, $perk])));
        $some > 0 && $db->exec('UPDATE `v3_perk_uses` SET `uses` = `uses` + ? WHERE `userid` = ? AND `day` = ? AND `perk` = ?', [$some, $userid, $today, $perk]);
        return $some;
    });
}

/** What a refill costs in gold. */
function refill_price(string $bar): int
{
    global $set;
    return $bar === 'energy' ? max(1, (int)($set['ct_refillprice'] ?? MCC_PERK_REFILLS['energy']['price'])) : MCC_PERK_REFILLS[$bar]['price'];
}

/**
 * Buy a refill, or use one in hand from a kit. Null when done, or why not. The limit, the gold and the bar change together
 * or not at all. $paid is set to the gold it cost.
 */
function perk_refill(int $userid, string $bar, ?string $today = null, ?int &$paid = null): ?string
{
    global $db;
    $paid = 0;
    $r = MCC_PERK_REFILLS[$bar] ?? null;
    if ($r === null) {
        return 'There is no such refill.';
    }
    $why = 'That could not be bought.';
    $ok = $db->attempt(function () use ($db, $userid, $bar, $today, &$why, &$paid) {
        if ($db->exec("UPDATE `users` SET `{$bar}` = `max{$bar}` WHERE `userid` = ? AND `{$bar}` < `max{$bar}`", [$userid]) !== 1) {
            $why = 'That bar is already full.';
            return false;
        }
        $limit = patron_limits()[$bar];
        if (!perk_use($userid, 'refill:' . $bar, $limit, $today)) {
            $why = "You have had today's {$limit}. More tomorrow.";
            return false;
        }
        if (token_use($userid, 'refill', 1)) {
            return true;
        }
        $price = refill_price($bar);
        if (!wallet_take($userid, 'crystals', $price)) {
            $why = "That costs {$price} gold.";
            return false;
        }
        $paid = $price;
        return true;
    });
    return $ok ? null : $why;
}

function perk_set(int $userid, string $perk, string $value): void
{
    global $db;
    $db->run('INSERT INTO `v3_perks` (`userid`, `perk`, `value`, `bought`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)', [$userid, $perk, $value, time()]);
    $GLOBALS['mcc_perks_stale'][$userid] = true;
}

/** Buy something kept for good (once), for a price. Null when bought, or why not. */
function perk_buy_once(int $userid, string $perk, string $value, int $price): ?string
{
    global $db;
    $why = 'You already have that.';
    $ok = $db->attempt(function () use ($db, $userid, $perk, $value, $price, &$why) {
        // the primary key (player, perk) lets it be bought once
        if ($db->exec('INSERT IGNORE INTO `v3_perks` (`userid`, `perk`, `value`, `bought`) VALUES (?, ?, ?, ?)', [$userid, $perk, $value, time()]) !== 1) {
            return false;
        }
        if (!wallet_take($userid, 'crystals', $price)) {
            $why = "That costs {$price} gold.";
            return false;
        }
        return true;
    });
    $GLOBALS['mcc_perks_stale'][$userid] = true;
    return $ok ? null : $why;
}

/** Choose a name colour: the first time costs gold, changing it later is free. */
function perk_colour(int $userid, string $colour_name): ?string
{
    $hex = MCC_PERK_COLOURS[$colour_name] ?? null;
    if ($hex === null) {
        return 'That is not one of the colours.';
    }
    if (isset(perks_of($userid)['name_colour'])) {
        perk_set($userid, 'name_colour', $hex);
        return null;
    }
    return perk_buy_once($userid, 'name_colour', $hex, MCC_PERK_COLOUR_PRICE);
}

function perk_badge_buy(int $userid, string $key): ?string
{
    if (!isset(MCC_PERK_BADGES[$key])) {
        return 'There is no such badge.';
    }
    $why = perk_buy_once($userid, 'badge:' . $key, '1', MCC_PERK_BADGES[$key]['price']);
    if ($why === null) {
        perk_set($userid, 'badge_shown', $key);
    }
    return $why;
}

/** Show a badge the player owns ('' to show none). */
function perk_badge_show(int $userid, string $key): bool
{
    if ($key !== '' && !isset(perks_of($userid)['badge:' . $key])) {
        return false;
    }
    perk_set($userid, 'badge_shown', $key);
    return true;
}

/** A fourth mission for today. Null when added, or why not. */
function perk_extra_mission(int $userid, int $level, ?string $today = null): ?string
{
    global $db;
    $today ??= date('Y-m-d');
    $have = missions_today($userid, $level, $today);
    if (count($have) > MCC_MISSIONS_A_DAY) {
        return 'You already have an extra mission today.';
    }
    $m = missions_deal([1], mission_facts($userid, $level) + ['late' => 1], array_column($have, 'mission'), fn (int $n): int => crc32($userid . '|x|' . $today) % $n)[0] ?? null;
    if ($m === null) {
        return 'There is no other mission to give you today.';
    }
    $why = 'You already have an extra mission today.';
    $ok = $db->attempt(function () use ($db, $userid, $level, $today, $m, &$why) {
        if ($db->exec('INSERT IGNORE INTO `v3_missions` (`userid`, `day`, `slot`, `mission`, `stat`, `target`, `progress`, `reward`, `claimed`) VALUES (?, ?, ?, ?, ?, ?, 0, ?, 0)',
                [$userid, $today, MCC_MISSIONS_A_DAY + 1, $m['mission'], MCC_MISSIONS[$m['mission']]['stat'], $m['target'], mission_pay($m['size'], $level)]) !== 1) {
            return false;
        }
        if (!wallet_take($userid, 'crystals', MCC_PERK_MISSION_PRICE)) {
            $why = 'That costs ' . MCC_PERK_MISSION_PRICE . ' gold.';
            return false;
        }
        return true;
    });
    return $ok ? null : $why;
}

/** A badge as a pin: a shape of its own for each, so they can be told apart at a glance. */
function perk_badge_art(string $key, bool $owned): string
{
    $art = [
        'supporter' => "<circle cx='40' cy='40' r='32' fill='#3B6343'/><circle cx='40' cy='40' r='26' fill='#5E9465'/><path d='M40 58C8 38 24 20 40 32c16-12 32 6 0 26z' fill='#EFE7D3'/>",
        'highroller' => "<circle cx='40' cy='40' r='32' fill='#8A2B27'/><path d='M35 8h10v12H35zM35 60h10v12H35zM8 35h12v10H8zM60 35h12v10H60z' fill='#EFE7D3'/><circle cx='40' cy='40' r='21' fill='#C8413A'/><path d='M40 24l13 16-13 16-13-16z' fill='#EFE7D3'/>",
        'shark' => "<path d='M40 6l32 16v24L40 74 8 46V22z' fill='#305873'/><path d='M40 13l26 13v18L40 66 14 44V26z' fill='#4C7FA8'/><path d='M20 48q14-4 18-28 16 10 22 28z' fill='#C9CDD2'/><path d='M14 48h52v4H14z' fill='#EFE7D3'/>",
        'ghost' => "<rect x='8' y='8' width='64' height='64' rx='14' fill='#4E5964'/><path d='M22 62V36q0-20 18-20t18 20v26l-6-6-6 6-6-6-6 6-6-6z' fill='#EFE7D3'/><circle cx='33' cy='36' r='4' fill='#22262C'/><circle cx='47' cy='36' r='4' fill='#22262C'/>",
        'kingpin' => "<path d='M40 4l10 9 14-1 1 14 11 9-8 12 3 13-13 5-5 13-13-4-13 4-5-13-13-5 3-13-8-12 11-9 1-14 14 1z' fill='#A97C1E'/><circle cx='40' cy='41' r='24' fill='#E3B53A'/><path d='M26 52V32l8 8 6-13 6 13 8-8v20z' fill='#4A2D1A'/>",
        'untouchable' => "<path d='M40 4l32 10v26q0 24-32 36Q8 64 8 40V14z' fill='#573C61'/><path d='M40 11l25 8v21q0 19-25 28.500Q15 59 15 40V19z' fill='#7F5B8A'/><path d='M27 58V39l-6-9q1-4 5-2l5 5V20q2-3 4 0v12h2V16q3-3 5 0v16h2V19q3-2 4 1v14h2v-8q3-2 4 1v18l-5 13z' fill='#EFE7D3'/>",
    ][$key] ?? "<circle cx='40' cy='40' r='32' fill='#4E5964'/><circle cx='40' cy='40' r='22' fill='#76838F'/>";
    return "<svg class='pin" . ($owned ? '' : ' unowned') . "' viewBox='0 0 80 80' width='80' height='80' aria-hidden='true'>{$art}</svg>";
}

/** A refill as a flask, filled as far as the bar is now. */
function perk_flask(string $bar, float $full): string
{
    $colour = ['energy' => '#4CC38A', 'brave' => '#E3B53A', 'will' => '#5AA9D6', 'hp' => '#EF6A62'][$bar] ?? '#A39E92';
    $y = round(134 - 92 * max(0, min(1, $full)), 1);
    return "<svg class='flask' viewBox='0 0 90 150' width='90' height='150' aria-hidden='true'><clipPath id='fl-{$bar}'><path d='M33 14h24v30q24 14 24 46 0 48-36 48T9 90q0-32 24-46z'/></clipPath><path d='M33 14h24v30q24 14 24 46 0 48-36 48T9 90q0-32 24-46z' fill='#20262C'/><g clip-path='url(#fl-{$bar})'><path d='M0 {$y}q22-7 45 0t45 0v130H0z' fill='{$colour}'/><path d='M18 60v60' stroke='#fff' stroke-width='6' stroke-linecap='round' opacity='.25'/></g>
<path d='M33 14h24v30q24 14 24 46 0 48-36 48T9 90q0-32 24-46z' fill='none' stroke='#8B9198' stroke-width='3'/><path d='M30 4h30v13H30z' fill='#8F5E3A'/></svg>";
}
