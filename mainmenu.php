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
$mcc_daily = once('daily', fn () => daily_status((int) $ir['userid'], (int) $ir['level']));
$mcc_season = season_waiting((int) $ir['userid'], once('season', fn () => season_status((int) $ir['userid'])));

echo "<button type='button' class='find' data-palette hidden>" . ui_icon('search', 16) . 'Go to&hellip;<kbd>/</kbd></button>';
echo ui_group('You', [
    $free ? ui_link('index.php', 'home', 'Home') : '',
    $in_hosp ? ui_link('hospital.php', 'cross', 'Hospital', $hc, true) : '',
    $in_jail && !$in_hosp ? ui_link('jail.php', 'bars', 'Jail', $jc, true) : '',
    $free ? ui_link('explore.php', 'compass', 'Explore') : '',
    ui_if('story.php', fn () => ui_link('story.php', 'book', 'Story')),
    ui_if('skills.php', fn () => ui_link('skills.php', 'tree', 'Skills')),
    ui_link('events.php', 'bell', 'Events', (int) $ir['new_events'], $ir['new_events'] > 0),
    ui_link('mailbox.php', 'mail', 'Mailbox', (int) $ir['new_mail'], $ir['new_mail'] > 0),
    ui_link('phone.php', 'phone', 'Phone', heat_facts((int) $ir['userid'])['unread'], heat_facts((int) $ir['userid'])['unread'] > 0),
    !$in_jail || $in_hosp ? ui_link('inventory.php', 'bag', 'Inventory') : '',
]);
if (!$in_hosp) {
    echo ui_group('The city', [
        ui_link('gym.php', 'dumbbell', $in_jail ? 'Jail Gym' : 'Gym'),
        $free ? ui_link('criminal.php', 'mask', 'Crimes') : '',
        $free ? ui_link('streets.php', 'lamp', 'Hit the Streets') : '',
        $free ? ui_if('heist.php', fn () => ui_link('heist.php', 'vault', 'Heists')) : '',
        ui_if('wanted.php', fn () => ui_link('wanted.php', 'crosshair', 'Most Wanted')),
        ui_if('contests.php', fn () => ui_link('contests.php', 'trophy', 'Contests')),
        $free ? ui_link('job.php', 'briefcase', 'Your Job') : '',
        $free ? ui_link('education.php', 'cap', 'Local School') : '',
        ui_if('under.php', fn () => ui_link('under.php', 'pick', 'The Underground')),
        ui_if('cases.php', fn () => ui_link('cases.php', 'eye', 'The Case File')),
        ui_if('backroom.php', fn () => ui_link('backroom.php', 'cards', 'The Back Room')),
        ui_if('cityhall.php', fn () => ui_link('cityhall.php', 'hall', 'City Hall')),
        $in_jail ? ui_if('inside.php', fn () => ui_link('inside.php', 'bars', 'Inside', '', true)) : '',
        ui_link('hospital.php', 'cross', 'Hospital', $hc),
        $free ? ui_link('jail.php', 'bars', 'Jail', $jc) : '',
    ]);
} else {
    echo ui_group('The city', [ui_link('jail.php', 'bars', 'Jail', $jc)]);
}
echo ui_group('Rewards', [
    ui_link('daily.php', 'gift', 'Daily Reward', $mcc_daily['claimed'] ? '' : 'claim', !$mcc_daily['claimed']),
    ui_link('missions.php', 'target', 'Missions'),
    ui_link('season.php', 'star', 'Season Pass', $mcc_season, $mcc_season > 0),
    ui_link('achievements.php', 'medal', 'Achievements'),
    ui_link('merits.php', 'star', 'Merits'),
    ui_link('fame.php', 'trophy', 'Fame'),
    ui_link('ladders.php', 'trophy', 'Ladders'),
    ui_link('year.php', 'star', 'The Year'),
]);
echo ui_group('Money', [
    ui_link('trade.php', 'crate', 'Trading Post'),
    ui_link('island.php', 'anchor', 'Private Island'),
    ui_link('stocks.php', 'chart', 'Stock Market'),
    ui_link('invest.php', 'vault', 'Investment Bank'),
    ui_if('still.php', fn () => ui_link('still.php', 'barrel', 'The Still')),
    ui_link('loanshark.php', 'bank', 'Loan Shark'),
    ui_link('lottery.php', 'ticket', 'Lottery'),
    ui_link('craft.php', 'hammer', 'Workshop'),
    ui_link('auction.php', 'ticket', 'Auction House'),
    ui_link('stall.php', 'crate', 'Market Stalls'),
    ui_link('business.php', 'briefcase', 'Your Company'),
    ui_link('firms.php', 'users', 'Companies'),
]);
echo ui_group('Rivals', [
    ui_link('bounties.php', 'crosshair', 'Hitlist'),
    ui_link('turf.php', 'flag', 'Territory'),
    ui_link('dossier.php', 'eye', 'The Dossier'),
    !$in_jail && $ir['gang'] ? ui_link('yourgang.php', 'users', 'Your Gang') : '',
    ui_if('arms.php', fn () => ui_link('arms.php', 'hammer', "Grist's Gunsmith")),
    ui_if('motors.php', fn () => ui_link('motors.php', 'car', 'The Lock-up')),
    ui_if('outfit.php', fn () => ui_link('outfit.php', 'users', 'Your Outfit')),
    ui_link('pet.php', 'paw', 'Your Pet'),
    ui_if('home.php', fn () => ui_link('home.php', 'home', 'Your Place')),
    ui_link('marriage.php', 'heart', 'Marriage'),
    ui_link('record.php', 'trophy', 'Record &amp; Leaderboards'),
]);
echo ui_group('Shop', [
    ui_link('store.php', 'cart', 'Store'),
    ui_link('crystalshop.php', 'gem', 'Crystal Shop'),
]);
echo ui_group('Community', [
    ui_if('chat.php', fn () => ui_link('chat.php', 'chat', 'Chat')),
    ui_if('wire.php', fn () => ui_link('wire.php', 'news', 'The Wire')),
    ui_link('forums.php', 'chat', 'Forums'),
    ui_link('announcements.php', 'megaphone', 'Announcements', (int) $ir['new_announcements'], $ir['new_announcements'] > 0),
    ui_link('newspaper.php', 'news', 'Newspaper'),
    ui_link('press.php', 'book', 'The City Writes'),
    ui_link('welcome.php', 'users', 'Newcomers &amp; Mentors'),
    ui_link('search.php', 'search', 'Search'),
]);
if (once('is_staff', fn () => is_staff())) {
    echo "<div class='nav-group'><b>Staff</b>" . ui_link('staff.php', 'shield', 'Staff Panel') . "<div class='nav-online'>";
    foreach (get_online_staff() as $r) {
        echo '<a href="viewuser.php?u=' . $r['userid'] . '">' . $r['username'] . '</a> <small>' . datetime_parse($r['laston']) . '</small>';
    }
    echo '</div></div>';
}
if ($ir['donatordays']) {
    echo ui_group('Donators', [ui_link('friendslist.php', 'heart', 'Friends List'), ui_link('blacklist.php', 'ban', 'Black List')]);
}
echo ui_group('Account', [
    ui_link("viewuser.php?u={$ir['userid']}", 'user', 'My Profile'),
    ui_link('ledger.php', 'list', 'Statement'),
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
