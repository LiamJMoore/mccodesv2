<?php
declare(strict_types=1);

/**
 * The one start-up path for every page.
 *
 * v2 had three copies of this (globals.php for players, sglobals.php for staff, globals_nonauth.php for the login
 * and register pages), each a little different, so a fix in one was easily missed in the others. Those three files
 * are now a few lines each: they set $MCC_BOOT and include this.
 *
 *   $MCC_BOOT = 'public'   no login needed: session, config, database, settings
 *   $MCC_BOOT = 'player'   must be logged in: also loads the player ($ir), runs the page header and menu
 *   $MCC_BOOT = 'staff'    as player, and must hold a staff role
 *
 * It is included, not called, because v2 pages expect their working variables in the global scope:
 * $db, $c, $set, and for logged-in pages $userid, $ir, $h, $domain, $fm, $cm, $lv.
 */
if (!isset($MCC_BOOT) || !in_array($MCC_BOOT, ['public', 'player', 'staff'], true)) {
    exit;
}
require_once __DIR__ . '/version.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/Ui.php';
require_once __DIR__ . '/StaffUi.php';
require_once __DIR__ . '/Art.php';
require_once __DIR__ . '/CityMap.php';
require_once __DIR__ . '/Play.php';
require_once __DIR__ . '/Bonus.php';
require_once __DIR__ . '/Wire.php';
require_once __DIR__ . '/Economy.php';
require_once __DIR__ . '/Items.php';
require_once __DIR__ . '/Formula.php';
require_once __DIR__ . '/Combat.php';
require_once __DIR__ . '/Schema.php';
require_once __DIR__ . '/Progress.php';
require_once __DIR__ . '/mods/Daily.php';
require_once __DIR__ . '/mods/Achievements.php';
require_once __DIR__ . '/mods/Missions.php';
require_once __DIR__ . '/mods/Bounties.php';
require_once __DIR__ . '/mods/Crafting.php';
require_once __DIR__ . '/mods/Season.php';
require_once __DIR__ . '/mods/Store.php';
require_once __DIR__ . '/mods/Perks.php';
require_once __DIR__ . '/mods/Stocks.php';
require_once __DIR__ . '/mods/Turf.php';
require_once __DIR__ . '/mods/Lottery.php';
require_once __DIR__ . '/mods/Pets.php';
require_once __DIR__ . '/mods/Trade.php';
require_once __DIR__ . '/mods/Invest.php';
require_once __DIR__ . '/mods/Profile.php';
require_once __DIR__ . '/mods/Home.php';
require_once __DIR__ . '/mods/Marriage.php';
require_once __DIR__ . '/mods/Auction.php';
require_once __DIR__ . '/mods/Loan.php';
require_once __DIR__ . '/mods/Tickets.php';
require_once __DIR__ . '/mods/Contacts.php';
require_once __DIR__ . '/mods/Merits.php';
require_once __DIR__ . '/mods/Travel.php';
require_once __DIR__ . '/mods/Business.php';
require_once __DIR__ . '/mods/Fame.php';
require_once __DIR__ . '/mods/Stalls.php';
require_once __DIR__ . '/mods/Notify.php';
require_once __DIR__ . '/mods/Api.php';
require_once __DIR__ . '/mods/Dashboard.php';
foreach (glob(__DIR__ . '/mods/*.php') as $mcc_mod) {
    require_once $mcc_mod;         // engine v4: a feature is added by putting its file in engine/mods/
}
unset($mcc_mod);
require_once dirname(__DIR__) . '/lib/session.php';
mcc_session_start();
if (!isset($_SESSION['started'])) {
    session_regenerate_id();
    $_SESSION['started'] = true;
}
ob_start();
require_once dirname(__DIR__) . '/lib/basic_error_handler.php';
set_error_handler('error_php');
require_once dirname(__DIR__) . '/global_func.php';

if ($MCC_BOOT !== 'public') {
    // Not logged in: go to the login page before touching the database.
    $domain = determine_game_urlbase();
    if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] == 0) {
        header("Location: https://{$domain}/login.php");
        exit;
    }
    $userid = (int)($_SESSION['userid'] ?? 0);
    require_once dirname(__DIR__) . '/header.php';
}

global $_CONFIG;
include dirname(__DIR__) . '/config.php';
if (!defined('MONO_ON')) {
    define('MONO_ON', 1);
}
require_once dirname(__DIR__) . "/class/class_db_{$_CONFIG['driver']}.php";
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$c = $db->connection_id;

if ($MCC_BOOT === 'public') {
    // The public pages read settings as plain text, as v2 did.
    $set = [];
    foreach ($db->all('SELECT `conf_name`, `conf_value` FROM `settings`') as $r) {
        $set[$r['conf_name']] = $r['conf_value'];
    }
    return;
}

$set = get_site_settings();
if ((int)($set['engine_schema'] ?? 0) < schema_latest()) {
    schema_upgrade();          // the game's database is behind the engine: bring it up to date, once
}
if (($set['engine_turf_week'] ?? '') !== turf_week()) {
    turf_settle();             // a new week: pay the gangs that held each city last week
}
if (($set['engine_lotto_day'] ?? '') !== date('Y-m-d')) {
    lotto_settle();            // a new day: draw yesterday's lottery
}
if (($set['engine_snapshot_day'] ?? '') !== date('Y-m-d')) {
    dash_snapshot();           // the first page load of the day records the game's totals for the staff dashboard
}
if (time() >= (int)($set['engine_city_due'] ?? 0)) {
    city_tick();               // the Most Wanted and the city's happenings: whatever is due
}
if ($set['use_timestamps_over_crons']) {
    define('SILENT_CRONS', true);
    try {
        require_once dirname(__DIR__) . '/crons/cronless_crons.php';
    } catch (Exception $e) {
        echo 'An error occurred' . (defined('DEBUG') && DEBUG ? ':<br>' . $e->getMessage() : '');
        exit;
    }
}

// The player, with their job or house joined on when the page asks for it.
global $jobquery, $housequery;
$mcc_join = '';
if (isset($jobquery) && $jobquery) {
    $mcc_select = '`u`.*, `us`.*, `j`.*, `jr`.*';
    $mcc_join   = 'LEFT JOIN `jobs` AS `j` ON `j`.`jID` = `u`.`job` LEFT JOIN `jobranks` AS `jr` ON `jr`.`jrID` = `u`.`jobrank`';
} elseif (isset($housequery) && $housequery) {
    $mcc_select = '`u`.*, `us`.*, `h`.*';
    $mcc_join   = 'LEFT JOIN `houses` AS `h` ON `h`.`hWILL` = `u`.`maxwill`';
} else {
    $mcc_select = '`u`.*, `us`.*';
}
$ir = $db->row(
    "SELECT {$mcc_select}, (SELECT `cityname` FROM `cities` WHERE `cityid` = `u`.`location`) AS `here_name`,
            EXISTS (SELECT 1 FROM `users_roles` WHERE `userid` = `u`.`userid` AND `staff_role` > 0) AS `on_staff`
     FROM `users` AS `u`
     INNER JOIN `userstats` AS `us` ON `u`.`userid` = `us`.`userid`
     {$mcc_join}
     WHERE `u`.`userid` = ?
     LIMIT 1", [$userid]);
unset($mcc_select, $mcc_join);
if ($ir === null) {
    // The account behind this session no longer exists.
    session_unset();
    session_destroy();
    header("Location: https://{$domain}/login.php");
    exit;
}
set_userdata_data_types($ir);
$mcc_here = (string)$ir['here_name'];
once('city_name_' . (int)$ir['location'], fn () => $mcc_here);
$mcc_staff = (int)$ir['on_staff'] === 1;
once("on_staff_{$userid}", fn () => $mcc_staff);
unset($ir['here_name'], $ir['on_staff'], $mcc_here, $mcc_staff);
if ($ir['force_logout'] > 0) {
    $db->exec('UPDATE `users` SET `force_logout` = 0 WHERE `userid` = ?', [$userid]);
    session_unset();
    session_destroy();
    header("Location: https://{$domain}/login.php");
    exit;
}

if ($MCC_BOOT === 'staff') {
    if (!is_staff()) {
        echo 'This page cannot be accessed.<br />&gt; <a href="index.php">Go Home</a>';
        die;
    }
} else {
    global $macropage;
    if ($macropage && !$ir['verified'] && $set['validate_on'] == 1) {
        header("Location: https://{$domain}/macro1.php?refer=$macropage");
        exit;
    }
}

check_level();
if ($MCC_BOOT === 'player' && function_exists('loan_collect')) {
    loan_collect($userid);     // does nothing unless this player has a loan past its term
}
$MCC_TRIP = $MCC_ISLE = null;
if ($MCC_BOOT === 'player') {
    [$MCC_TRIP, $MCC_ISLE] = travel_state($userid);      // whatever journey there is, finished or not; and whether they are on their island
    if ($MCC_TRIP !== null && $MCC_TRIP['left'] <= 0) {
        travel_arrive($userid);
        [$MCC_TRIP, $MCC_ISLE] = travel_state($userid);
        $mcc_now = $db->row('SELECT `location`, `money` FROM `users` WHERE `userid` = ?', [$userid]);       // customs may have been waiting
        $ir['location'] = (int)$mcc_now['location'];
        $ir['money'] = (int)$mcc_now['money'];
        unset($mcc_now);
    }
}
$h = new headers();
if (!isset($nohdr) || !$nohdr) {
    $h->startheaders();
    $fm = money_formatter($ir['money']);
    $cm = money_formatter($ir['crystals'], '');
    $lv = date('F j, Y, g:i a', $ir['laston']);
    global $atkpage;
    if ($MCC_BOOT === 'staff') {
        $staffpage = 1;
    }
    if ($atkpage) {
        $h->userdata($ir, $lv, $fm, $cm, 0);
    } else {
        $h->userdata($ir, $lv, $fm, $cm);
    }
    if ($MCC_BOOT === 'staff') {
        $h->smenuarea();
    } else {
        global $menuhide;
        if (!$menuhide) {
            $h->menuarea();
        }
    }
}
// on a journey: only the pages that make sense from a seat
if ($MCC_TRIP !== null && !in_array(basename((string)$_SERVER['SCRIPT_NAME']), MCC_TRAVEL_PAGES, true)) {
    if (isset($nohdr) && $nohdr) {
        http_response_code(409);
        exit('You are travelling.');
    }
    echo '<h3>On the road</h3><p>You are on your way to <b>' . e($MCC_TRIP['cityname']) . '</b> and arrive in ' . travel_clock($MCC_TRIP['left'])
        . ". This will have to wait until you get there.</p><p>&gt; <a href='monorail.php'>Your journey</a> &middot; <a href='index.php'>Home</a></p>";
    $h->endpage();
    exit;
}
// on their own island: those pages, and what is there
if ($MCC_ISLE !== null && !in_array(basename((string)$_SERVER['SCRIPT_NAME']), array_merge(MCC_TRAVEL_PAGES, MCC_ISLAND_PAGES), true)) {
    if (isset($nohdr) && $nohdr) {
        http_response_code(409);
        exit('You are on your island.');
    }
    page_stop('That is back in the city', 'You are on <b>' . e($MCC_ISLE['name']) . '</b>, and nobody here can help you with it.', 'anchor', 'island.php', 'Your island');
}
