<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/** @noinspection SpellCheckingInspection */
if (!defined('JDSF45TJI'))
{
    echo 'This file cannot be accessed directly.';
    die;
}
global $db, $c, $ir, $set;
// Short on purpose: what has word for you, the eight parts of the game, what you have pinned, and what is going on. Everything else is a
// page behind one of those (hub.php) or on a street (explore.php). What belongs where is in engine/mods/Places.php.
$in_hosp = $ir['hospital'] > 0;
$in_jail = $ir['jail'] > 0;
$free = !$in_hosp && !$in_jail;
$mcc_me = (int) $ir['userid'];
$mcc_mine = menu_mine($mcc_me);                    // what this player has, and what is waiting for them (engine/mods/MenuMine.php)
$mcc_facts = $mcc_mine === null ? false : once('menu_facts', fn () => null);
$mcc_daily = once('daily', fn () => daily_status($mcc_me, (int) $ir['level'], null, $mcc_facts === false || $mcc_facts['last_claim'] !== null ? $mcc_facts : null));
$mcc_season = season_waiting($mcc_me, once('season', fn () => season_status($mcc_me)));
$mcc_rung = heat_facts($mcc_me)['unread'];
$mcc_places = places_all($ir);
$mcc_named = places_named($mcc_mine);
$mcc_marks = places_marks($ir, $mcc_mine);
$mcc_n = hub_counts($mcc_mine);
$mcc_n['you'] = ($mcc_n['you'] ?? 0) + ($mcc_daily['claimed'] ? 0 : 1) + ($mcc_season > 0 ? 1 : 0);
$mcc_n['people'] = ($mcc_n['people'] ?? 0) + (int) $ir['new_announcements'];

echo "<button type='button' class='find' data-palette hidden>" . ui_icon('search', 16) . 'Go to&hellip;<kbd>/</kbd></button>';
echo "<div class='nav-group nav-word'><b>Word for you</b>" . ui_link('events.php', 'bell', 'Events', (int) $ir['new_events'], $ir['new_events'] > 0)
    . ui_link('mailbox.php', 'mail', 'Mail', (int) $ir['new_mail'], $ir['new_mail'] > 0) . ui_link('phone.php', 'phone', 'Phone', $mcc_rung, $mcc_rung > 0) . '</div>';
$mcc_at = ui_here() === 'hub.php' ? in_choice('at', array_keys(MCC_HUBS), 'you', $_GET) : (ui_here() === 'explore.php' ? '' : place_hub(ui_here()));
$mcc_links = $free ? [ui_link('index.php', 'home', 'Home'), ui_link('explore.php', 'compass', 'Explore')] : [];
foreach (MCC_HUBS as $mcc_id => [$mcc_name, $mcc_icon]) {
    if ($mcc_id !== 'help') {
        $mcc_links[] = hub_link($mcc_id, $mcc_name, $mcc_icon, $mcc_n[$mcc_id] ?? 0, $mcc_at === $mcc_id);
    }
}
echo "<div class='nav-group nav-parts'><b>Everything</b>" . implode('', $mcc_links) . '</div>';
if ($free) {
    $mcc_links = [];
    foreach (pins_of($mcc_facts === false ? null : $mcc_facts['pins']) as $mcc_key) {
        if (isset($mcc_places[$mcc_key])) {
            $mcc_p = $mcc_places[$mcc_key];
            $mcc_links[] = ui_link(e($mcc_p['href']), $mcc_p['icon'], $mcc_named[$mcc_key] ?? e($mcc_p['name']), $mcc_marks[$mcc_key]['text'] ?? '', $mcc_marks[$mcc_key]['hot'] ?? false, e($mcc_p['name']));
        }
    }
    echo ui_group('Your places', $mcc_links);
} else {
    echo ui_group('Meanwhile', [
        $in_hosp ? ui_link('hospital.php', 'cross', 'Hospital', (int) $set['hospital_count'], true) : ui_link('jail.php', 'bars', 'Jail', (int) $set['jail_count'], true),
        $in_hosp ? '' : ui_if('inside.php', fn () => ui_link('inside.php', 'bars', 'Inside', '', true)),
        $in_hosp ? ui_link('inventory.php', 'bag', 'Inventory') : ui_link('gym.php', 'dumbbell', 'Jail Gym'),
        ui_link('daily.php', 'gift', 'Daily Reward', $mcc_daily['claimed'] ? '' : 'claim', !$mcc_daily['claimed']),
        ui_link('missions.php', 'target', 'Missions'),
    ]);
}
if ($mcc_mine !== null && $mcc_mine['going']) {
    $mcc_more = count($mcc_mine['going']) - 4;
    $mcc_links = array_map(fn (array $l): string => ui_link(...$l), array_slice($mcc_mine['going'], 0, $mcc_more > 0 ? 3 : 4));
    echo ui_group('Going on', [...$mcc_links, $mcc_more > 0 ? ui_link('hub.php?at=mine', 'list', 'All of it', count($mcc_mine['going']), false) : '']);
}
if (once('is_staff', fn () => is_staff())) {
    echo "<div class='nav-group'><b>Staff</b>" . ui_link('staff.php', 'shield', 'Staff Panel') . "<div class='nav-online'>";
    foreach (get_online_staff() as $r) {
        echo '<a href="viewuser.php?u=' . $r['userid'] . '">' . $r['username'] . '</a> <small>' . datetime_parse($r['laston']) . '</small>';
    }
    echo '</div></div>';
}
echo "<div class='nav-group nav-foot'>" . ui_link('store.php', 'cart', 'Store') . (empty($_SESSION['saga']) ? '' : ui_link('saga.php', 'book', 'The Fourth Column'))       // nobody is told of it before it has come under their door
    . hub_link('help', 'Settings', 'gear', 0, $mcc_at === 'help')
    . "<button type='button' class='nav-a' data-sound aria-pressed='false'>" . ui_icon('sound') . '<span>Sound off</span></button>' . ui_link('logout.php', 'logout', 'Logout') . '</div>';
echo "<div class='nav-clock'>" . date('F j, Y') . ' &middot; ' . date('g:i a') . '</div>';
// what the "Go to" box can find besides the links above (js/shell/palette.js)
echo city_links_json($ir);
