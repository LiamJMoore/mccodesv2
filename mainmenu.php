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
// Engine v3: the menu is built in groups, each link with an icon and, where something is waiting, a count beside it.
$hc = (int) $set['hospital_count'];
$jc = (int) $set['jail_count'];
$in_hosp = $ir['hospital'] > 0;
$in_jail = $ir['jail'] > 0;
$free = !$in_hosp && !$in_jail;
$mcc_mine = menu_mine((int) $ir['userid']);        // what this player has, and what is waiting for them (engine/mods/MenuMine.php)
$mcc_day = $mcc_mine === null ? false : once('menu_facts', fn () => null);
$mcc_daily = once('daily', fn () => daily_status((int) $ir['userid'], (int) $ir['level'], null, $mcc_day === false || $mcc_day['last_claim'] !== null ? $mcc_day : null));
$mcc_season = season_waiting((int) $ir['userid'], once('season', fn () => season_status((int) $ir['userid'])));

echo "<button type='button' class='find' data-palette hidden>" . ui_icon('search', 16) . 'Go to&hellip;<kbd>/</kbd></button>';
echo ui_group('You', [
    $free ? ui_link('index.php', 'home', 'Home') : '',
    $in_hosp ? ui_link('hospital.php', 'cross', 'Hospital', $hc, true) : '',
    $in_jail && !$in_hosp ? ui_link('jail.php', 'bars', 'Jail', $jc, true) : '',
    $free ? ui_link('explore.php', 'compass', 'Explore') : '',
    ui_if('story.php', fn () => ui_link('story.php', 'book', 'Story')),
    empty($_SESSION['saga']) ? '' : ui_link('saga.php', 'book', 'The Fourth Column'),       // nobody is told of it before it has come under their door
    ui_if('skills.php', fn () => ui_link('skills.php', 'tree', 'Skills')),
    ui_link('events.php', 'bell', 'Events', (int) $ir['new_events'], $ir['new_events'] > 0),
    ui_link('mailbox.php', 'mail', 'Mailbox', (int) $ir['new_mail'], $ir['new_mail'] > 0),
    ui_link('phone.php', 'phone', 'Phone', heat_facts((int) $ir['userid'])['unread'], heat_facts((int) $ir['userid'])['unread'] > 0),
    !$in_jail || $in_hosp ? ui_link('inventory.php', 'bag', 'Inventory') : '',
]);
if ($mcc_mine !== null) {
    echo ui_group('Going on', $mcc_mine['going']) . ui_group('Yours', $mcc_mine['yours']);
}
$here = ui_here();
$shown = ['hospital.php', 'jail.php', 'gym.php', 'criminal.php', 'streets.php', 'job.php', 'daily.php', 'missions.php', 'season.php', 'yourgang.php', 'business.php', 'club.php', 'outfit.php', 'island.php', 'house.php', 'home.php', 'breakin.php', 'pet.php', 'family.php'];
$mcc_begin = array_intersect($shown, $mcc_mine['begin'] ?? []);              // what is started here opens this fold, and not the district as well
$shown = [...$shown, ...($mcc_mine['pages'] ?? [])];
echo ui_group('Every day', [
    $in_jail && !$in_hosp ? ui_if('inside.php', fn () => ui_link('inside.php', 'bars', 'Inside', '', true)) : '',
    !$in_hosp ? ui_link('gym.php', 'dumbbell', $in_jail ? 'Jail Gym' : 'Gym') : '',
    $free ? ui_link('criminal.php', 'mask', 'Crimes') : '',
    $free ? ui_link('streets.php', 'lamp', 'Hit the Streets') : '',
    $free ? ui_link('breakin.php', 'moon', 'After Dark') : '',
    $free ? ui_link('job.php', 'briefcase', 'Your Job') : '',
    ui_link('daily.php', 'gift', 'Daily Reward', $mcc_daily['claimed'] ? '' : 'claim', !$mcc_daily['claimed']),
    ui_link('missions.php', 'target', 'Missions'),
    ui_link('season.php', 'star', 'Season Pass', $mcc_season, $mcc_season > 0),
    !$in_hosp ? ui_link('hospital.php', 'cross', 'Hospital', $hc) : '',
    !$in_jail || $in_hosp ? ui_link('jail.php', 'bars', 'Jail', $jc) : '',
]);
// the plain list, for when that could not be worked out
echo $mcc_mine !== null ? ui_fold('Start something', $mcc_mine['start'], in_array($here, $mcc_begin, true)) : ui_fold('Yours', [
    $ir['gang'] ? ui_link('yourgang.php', 'users', 'Your Gang') : ui_link('gangcentral.php', 'users', 'Find a Gang'),
    ui_link('business.php', 'briefcase', 'Your Company'),
    ui_if('club.php', fn () => ui_link('club.php', 'star', 'Your Club')),
    ui_if('outfit.php', fn () => ui_link('outfit.php', 'users', 'Your Outfit')),
    ui_link('island.php', 'anchor', 'Private Island'),
    ui_link('house.php', 'home', 'Your House'),
    ui_link('pet.php', 'paw', 'Your Pet'),
    ui_if('family.php', fn () => ui_link('family.php', 'tree', 'Your Family')),
], in_array($here, ['yourgang.php', 'business.php', 'club.php', 'outfit.php', 'island.php', 'house.php', 'home.php', 'breakin.php', 'pet.php', 'family.php'], true));
// the districts of the map (engine/CityMap.php), folded: a new place on the map is in the menu too
foreach (city_places($ir) as $mcc_d) {
    $mcc_links = $mcc_open = [];
    foreach (array_filter($mcc_d['places']) as $mcc_href => $mcc_p) {
        $mcc_links[] = ui_link(e($mcc_href), $mcc_p['icon'], e($mcc_p['name']));
        $mcc_open[] = strtok($mcc_href, '?');
    }
    echo ui_fold($mcc_d['name'], $mcc_links, in_array($here, $mcc_open, true) && !in_array($here, $shown, true));
}
echo ui_fold('Power and Machines', array_map(fn (string $p, array $l): string => ui_if($p, fn (): string => ui_link($p, $l[0], $l[1])), array_keys(MCC_POWER_PLACES), MCC_POWER_PLACES), isset(MCC_POWER_PLACES[$here]));
echo ui_fold('Standing', [
    ui_if('nature.php', fn () => ui_link('nature.php', 'user', 'Your Nature')),
    ui_link('edge.php', 'chart', 'Your Edge'),
    ui_link('achievements.php', 'medal', 'Achievements'),
    ui_link('plates.php', 'user', 'Nameplates'),
    ui_link('merits.php', 'star', 'Merits'),
    ui_link('fame.php', 'trophy', 'Fame'),
    ui_link('ladders.php', 'trophy', 'Ladders'),
    ui_link('record.php', 'trophy', 'Record &amp; Leaderboards'),
    ui_link('dossier.php', 'eye', 'The Dossier'),
    ui_link('year.php', 'star', 'The Year'),
], in_array($here, ['nature.php', 'edge.php', 'achievements.php', 'plates.php', 'merits.php', 'fame.php', 'ladders.php', 'record.php', 'dossier.php', 'year.php'], true));
echo ui_group('Community', [
    ui_if('chat.php', fn () => ui_link('chat.php', 'chat', 'Chat')),
    ui_link('forums.php', 'chat', 'Forums'),
    ui_link('friendslist.php', 'heart', 'Friends'),
    ui_link('announcements.php', 'megaphone', 'Announcements', (int) $ir['new_announcements'], $ir['new_announcements'] > 0),
    ui_link('store.php', 'cart', 'Store'),
]);
echo ui_fold('News and people', [
    ui_if('feed.php', fn () => ui_link('feed.php', 'phone', 'Earwig')),
    ui_if('wire.php', fn () => ui_link('wire.php', 'news', 'The Wire')),
    ui_link('newspaper.php', 'news', 'Newspaper'),
    ui_link('press.php', 'book', 'The City Writes'),
    ui_link('welcome.php', 'users', 'Newcomers &amp; Mentors'),
    ui_link('search.php', 'search', 'Search'),
    ui_link('targets.php', 'crosshair', 'Targets'),
    ui_link('notebook.php', 'book', 'Little Black Book'),
    ui_link('films.php', 'eye', 'Projection Room'),
], in_array($here, ['feed.php', 'wire.php', 'newspaper.php', 'press.php', 'welcome.php', 'search.php', 'targets.php', 'notebook.php', 'films.php'], true));
if (once('is_staff', fn () => is_staff())) {
    echo "<div class='nav-group'><b>Staff</b>" . ui_link('staff.php', 'shield', 'Staff Panel') . "<div class='nav-online'>";
    foreach (get_online_staff() as $r) {
        echo '<a href="viewuser.php?u=' . $r['userid'] . '">' . $r['username'] . '</a> <small>' . datetime_parse($r['laston']) . '</small>';
    }
    echo '</div></div>';
}
echo ui_group('Account', [
    ui_link("viewuser.php?u={$ir['userid']}", 'user', 'My Profile'),
    ui_link('blacklist.php', 'ban', 'Black List'),
    ui_link('books.php', 'chart', 'The Books'),
    ui_link('ledger.php', 'list', 'Statement'),
    ui_link('secrets.php', 'book', 'Your Notebook'),
    ui_link('preferences.php', 'gear', 'Preferences'),
    ui_link('apidocs.php', 'key', 'Build Something'),
    ui_link('tickets.php', 'help', 'Support'),
    ui_link('preport.php', 'alert', 'Player Report'),
    ui_link('helptutorial.php', 'help', 'Help Tutorial'),
    ui_link('gamerules.php', 'book', 'Game Rules'),
    "<button type='button' class='nav-a' data-sound aria-pressed='false'>" . ui_icon('sound') . '<span>Sound off</span></button>',
    ui_link('logout.php', 'logout', 'Logout'),
]);
echo "<div class='nav-clock'>" . date('F j, Y') . ' &middot; ' . date('g:i a') . '</div>';
// what the "Go to" box can find besides the links above (js/shell/palette.js)
echo $free ? city_links_json($ir) : '';
