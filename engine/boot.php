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
// Some hosts turn on PHP's own compiler (the JIT, which PHP 8.3 leaves off). It now and then takes the whole process down while it is at work, and whoever
// asked gets an empty page. A page here waits for the database, not for PHP, so nothing is lost without it.
if ((int)ini_get('opcache.jit_buffer_size') > 0) {
    ini_set('opcache.jit', 'off');
}
// Hosts differ here, and some write 56.98 into JSON as 56.97999999999999687...: what is kept is then cut short by its column and cannot be read again.
ini_set('serialize_precision', '-1');
ini_set('precision', '14');
require_once dirname(__DIR__) . '/lib/basic_error_handler.php';       // first, so a broken file in the engine still gets a page
require_once __DIR__ . '/version.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/Ui.php';
require_once __DIR__ . '/StaffUi.php';
require_once __DIR__ . '/Art.php';
require_once __DIR__ . '/ItemArt.php';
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
require_once __DIR__ . '/mods/TradeView.php';
require_once __DIR__ . '/mods/Honours.php';
require_once __DIR__ . '/mods/TravelTalk.php';
require_once __DIR__ . '/mods/Invest.php';
require_once __DIR__ . '/mods/Profile.php';
require_once __DIR__ . '/mods/Home.php';
require_once __DIR__ . '/mods/Marriage.php';
require_once __DIR__ . '/mods/Auction.php';
require_once __DIR__ . '/mods/Loan.php';
require_once __DIR__ . '/mods/Tickets.php';
require_once __DIR__ . '/mods/Contacts.php';
require_once __DIR__ . '/mods/Friends.php';
require_once __DIR__ . '/mods/FriendsView.php';
require_once __DIR__ . '/mods/Between.php';
require_once __DIR__ . '/mods/Blocks.php';
require_once __DIR__ . '/mods/Proof.php';
require_once __DIR__ . '/mods/Deals.php';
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
ob_start('staff_dress');         // names of staff in plain profile links get their colour and tag on the way out (engine/mods/StaffRanks.php)
set_error_handler('error_php');
require_once dirname(__DIR__) . '/global_func.php';

if (!is_file(dirname(__DIR__) . '/config.php')) {
    plain_page(503, 'Not open yet', '<p>This game has not been set up.</p>', is_file(dirname(__DIR__) . '/installer.php') ? [['installer.php', 'Set it up']] : []);
}
if ($MCC_BOOT !== 'public') {
    // Not logged in: go to the login page before touching the database.
    $domain = determine_game_urlbase();
    if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] == 0) {
        header('Location: login.php');              // the address they came by, whether or not the host has https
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
    if (!door_still_in()) {
        unset($_SESSION['loggedin'], $_SESSION['userid']);       // the password has changed since
    }
    return;
}

$set = get_site_settings();
if (schema_behind()) {
    schema_upgrade();          // the game's database is behind the engine: bring it up to date, once
}
$MCC_CLOCK_QUERIES = $db->num_queries;           // what the city's clock asks of the database is counted apart from what the page asks (header.php)
if (($set['engine_turf_week'] ?? '') !== turf_week()) {
    backstage(turf_settle(...));             // a new week: pay the gangs that held each city last week
}
if (($set['engine_lotto_day'] ?? '') !== date('Y-m-d')) {
    backstage(lotto_settle(...));            // a new day: draw yesterday's lottery
}
if (($set['engine_snapshot_day'] ?? '') !== date('Y-m-d')) {
    backstage(dash_snapshot(...));           // the first page load of the day records the game's totals for the staff dashboard
}
if (time() >= (int)($set['engine_city_due'] ?? 0)) {
    backstage(city_tick(...));               // the Most Wanted and the city's happenings: whatever is due
}
if ((int)($set['engine_stock_tick'] ?? 0) < intdiv(time(), MCC_STOCK_TICK)) {
    backstage(stocks_clock(...));            // a quarter of an hour has gone: prices move on the exchange (engine/mods/Stocks.php)
}
if (time() >= (int)($set['engine_coin_due'] ?? PHP_INT_MAX)) {
    backstage(fn () => ledger_as('crypto.php', coins_tick(...)));              // the coins move every five minutes, and whoever was waiting for a price gets it (engine/mods/Coins.php)
}
if (time() >= (int)($set['engine_contest_due'] ?? PHP_INT_MAX)) {
    backstage(contest_tick(...));            // a contest is due to start or to be settled (engine/mods/Contests.php)
}
if (($set['engine_staff_week'] ?? '') !== staff_week() || ($set['engine_staff_month'] ?? '') !== date('Y-m')) {
    backstage(staff_settle(...));            // a new week or month: staff wages, and the member of the month (engine/mods/StaffCareer.php)
}
backstage(owed_again(...));     // money owed for a week that is over, if paying it broke half way (engine/mods/Owed.php)
if ($set['use_timestamps_over_crons']) {
    define('SILENT_CRONS', true);
    try {
        require_once dirname(__DIR__) . '/crons/cronless_crons.php';
    } catch (Exception $e) {
        error_critical('Timed jobs: ' . $e->getMessage(), 'Line executed: ' . $e->getFile() . ':' . $e->getLine(), $e->getTrace());
    }
}

$MCC_CLOCK_QUERIES = $db->num_queries - $MCC_CLOCK_QUERIES;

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
$ir = $db->typed_row(
    "SELECT {$mcc_select}, (SELECT `cityname` FROM `cities` WHERE `cityid` = `u`.`location`) AS `here_name`,
            EXISTS (SELECT 1 FROM `users_roles` WHERE `userid` = `u`.`userid` AND `staff_role` > 0) AS `on_staff`,
            EXISTS (SELECT 1 FROM `v3_loans` WHERE `userid` = `u`.`userid` AND `due` < ? AND `chased` <= ?) AS `loan_due`,
            EXISTS (SELECT 1 FROM `v3_loans` WHERE `userid` = `u`.`userid` AND `share` > 0) AS `loan_share`,
            (" . looks_recent_sql() . ") AS `look_faces`, (SELECT `air` FROM `v4_looks` WHERE `userid` = `u`.`userid`) AS `look_air`
     FROM `users` AS `u`
     INNER JOIN `userstats` AS `us` ON `u`.`userid` = `us`.`userid`
     {$mcc_join}
     WHERE `u`.`userid` = ?
     LIMIT 1", [time(), time() - 86400, ...looks_recent_params(), $userid]);
unset($mcc_select, $mcc_join);
if ($ir === null) {
    // The account behind this session no longer exists.
    session_unset();
    session_destroy();
    header('Location: login.php');              // the address they came by, whether or not the host has https
    exit;
}
$mcc_here = (string)$ir['here_name'];
once('city_name_' . (int)$ir['location'], fn () => $mcc_here);
$mcc_staff = (int)$ir['on_staff'] === 1;
$mcc_loan = (int)$ir['loan_due'] === 1;
$GLOBALS['mcc_loan_share'] = (int)$ir['loan_share'] === 1 ? $userid : 0;         // the loan shark has a share of what they make (engine/mods/Loan.php)
once("on_staff_{$userid}", fn () => $mcc_staff);
looks_boot($userid, (string)$ir['look_faces'], (string)$ir['look_air']);      // whose face has changed lately, for every portrait on the page
$mcc_on_staff = $mcc_staff;
unset($ir['here_name'], $ir['on_staff'], $ir['loan_due'], $ir['loan_share'], $ir['look_faces'], $ir['look_air'], $mcc_here, $mcc_staff);
if ($ir['force_logout'] > 0 || (int)($ir['door_no'] ?? 0) !== (int)($_SESSION['door_no'] ?? 0)) {        // staff said so, or the password has changed since (engine/mods/Door.php)
    if ((int)($ir['door_no'] ?? 0) === (int)($_SESSION['door_no'] ?? 0)) {       // a login that was over already does not use up what staff meant for another
        $db->exec('UPDATE `users` SET `force_logout` = 0 WHERE `userid` = ?', [$userid]);
    }
    session_unset();
    session_destroy();
    header('Location: login.php');              // the address they came by, whether or not the host has https
    exit;
}

if ($MCC_BOOT === 'staff') {
    if (!is_staff()) {
        plain_page(403, 'Staff only', '<p>That door is for staff, and you are not on the list.</p>', [['index.php', 'Go home']]);
    }
} else {
    global $macropage;
    if ($macropage && !$ir['verified'] && $set['validate_on'] == 1) {
        header("Location: macro1.php?refer=$macropage");
        exit;
    }
}

if (!$mcc_on_staff) {
    if ((string)($set['city_closed'] ?? '') === '1') {                                      // maintenance, from the switchboard (engine/mods/StaffDesk.php)
        plain_page(503, 'Closed for repairs', '<p>' . (($set['city_closed_say'] ?? '') !== '' ? typed_show($set['city_closed_say']) : 'We are working on the city. Your account is safe, and nothing runs out while you wait.') . '</p>', [['index.php', 'Try again'], ['logout.php', 'Log out']]);
    }
    if ($MCC_BOOT === 'player' && ($mcc_shut = city_shut_page(basename((string)$_SERVER['SCRIPT_NAME']))) !== '') {
        plain_page(503, "{$mcc_shut}: closed", '<p>Staff have closed this for now. Everything else is open.</p>', [['explore.php', 'Back to the city']]);
    }
}
staff_people();
if ($mcc_on_staff) {
    staff_beat($userid);       // time on duty
} elseif ($ir['laston'] > 0 && $ir['laston'] < time() - 7 * 86400) {
    $db->exec("INSERT IGNORE INTO `v4_staff_work` (`what`, `by`, `kind`, `at`) VALUES (?, ?, 'back', ?)", ["back:{$userid}:" . date('Ymd'), $userid, time()]);      // for the owner's desk: who came back
}
check_level();
if ($MCC_BOOT === 'player' && $mcc_loan) {
    if (ledger_as('loan', fn () => loan_collect($userid)) !== null) {     // a loan past its term: the collectors call, and the page shows what they left
        $ir = array_replace($ir, $db->typed_row('SELECT `money`, `bankmoney`, `hp`, `hospital`, `hospreason`, `new_events` FROM `users` WHERE `userid` = ?', [$userid]) ?? []);
    }
}
if ($MCC_BOOT === 'player') {
    backstage(fn () => door_remind($userid, (int)$ir['signedup']));       // for somebody who has stayed logged in since they signed up: once, make a recovery code
    accounts_mark($userid);    // once a day per login: which device this account was used from (engine/mods/Accounts.php)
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
press_open($userid);           // this press of a button has a number: note that it arrived, and never do it twice (engine/mods/Press.php)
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
    page_stop('On the road', 'You are on your way to <b>' . e($MCC_TRIP['cityname']) . "</b> and arrive in <time data-left='{$MCC_TRIP['left']}' data-reload>" . travel_clock($MCC_TRIP['left'])
        . '</time>. This will have to wait until you get there.', 'plane', 'monorail.php', 'Your journey');
}
// on their own island: those pages, and what is there
if ($MCC_ISLE !== null && !in_array(basename((string)$_SERVER['SCRIPT_NAME']), array_merge(MCC_TRAVEL_PAGES, MCC_ISLAND_PAGES), true)) {
    if (isset($nohdr) && $nohdr) {
        http_response_code(409);
        exit('You are on your island.');
    }
    page_stop('That is back in the city', 'You are on <b>' . e($MCC_ISLE['name']) . '</b>, and nobody here can help you with it.', 'anchor', 'island.php', 'Your island');
}
