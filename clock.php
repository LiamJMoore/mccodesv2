<?php
declare(strict_types=1);
/**
 * LMCodes: the city's clock. One line in the host's cron page, every minute, and the city runs with nobody in it:
 *
 *   * * * * * php /path/to/clock.php code=THE_CODE_IN_CONFIG_PHP          or fetch  https://your.game/clock.php?code=THE_CODE_IN_CONFIG_PHP
 *
 * It does what the four older lines and push_run.php did, makes up minutes that were missed, and sees to all that
 * otherwise waits for somebody to open a page (engine/mods/Clock.php). Leaving those lines in as well does no harm, nor
 * do players' pages at the same moment. It says one line about what it did, for a host that mails what its jobs say.
 */
if (PHP_SAPI === 'cli') {
    parse_str(implode('&', array_slice($argv ?? [], 1)), $_GET);
}
if (!isset($_SERVER['REQUEST_METHOD'])) {              // from a timer, and on some hosts not with the command line's PHP
    chdir(__DIR__);
    $_SERVER = ['REMOTE_ADDR' => '127.0.0.1', 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/clock.php', 'HTTP_HOST' => ''] + $_SERVER + ['REQUEST_TIME' => time()];
}
// tools/deploy.sh waits for this one to finish before it asks players' pages to wait, and lets no other begin meanwhile
$mcc_clock_lock = is_file(__DIR__ . '/engine/clock.lock') ? fopen(__DIR__ . '/engine/clock.lock', 'r') : false;
if ($mcc_clock_lock && !flock($mcc_clock_lock, LOCK_SH | LOCK_NB, $mcc_clock_busy) && $mcc_clock_busy) {
    exit("The game is being updated\n");
}
$MCC_BOOT = 'public';
require __DIR__ . '/engine/boot.php';
session_write_close();
global $db, $set, $_CONFIG;
header('Content-Type: text/plain');
header('Cache-Control: no-store');
if (!is_string($_GET['code'] ?? null) || (string)$_CONFIG['code'] === '' || !hash_equals((string)$_CONFIG['code'], $_GET['code'])) {
    http_response_code(403);
    exit("Access denied\n");
}
ignore_user_abort(true);
set_time_limit(300);                                   // after a long silence there is a good deal to make up
if (schema_behind()) {
    schema_upgrade();
}
if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_clock_', LEFT(MD5(DATABASE()), 16)), 0)") !== 1) {
    exit("The last one is still at it\n");
}
define('MCC_CITY_CLOCK', true);
$began = hrtime(true);
$last = (int)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_clock_at'", [], 0);
$db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_clock_at'", [(string)time()]);
$set = get_site_settings();
define('SILENT_CRONS', true);
backstage(function (): void {
    require_once __DIR__ . '/crons/cronless_crons.php';            // energy, jail, wages: each with the minutes it missed
});
$set = get_site_settings();
city_wound();
city_scene_clocks();
$late = (int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1 AND `due` <= ?', [time() - 600]);
$turns = (int)backstage(fn () => resident_round(...[...resident_timer($last, time(), resident_here_told(), $late), true, resident_places($last, time(), resident_here_told())]), 0);
$told = (int)backstage(fn () => push_round(), 0);
backstage(fn () => courier_ai_round());                              // last, because it can wait most of a minute for an answer (CourierWriter.php)
register_shutdown_function(static fn () => questions_note($db->connection_id, 'clock', 1));        // after whatever else waits for the end
backstage(fn () => questions_forget());
echo date('H:i:s'), ', ', (int)round((hrtime(true) - $began) / 1e6), ' ms: ', $turns, ' turns for residents, ', $told, " told\n";

// The Twelve have their moves last of all, when the city's minute is done and written down (engine/mods/CastPlay.php). That can take most of a minute, so nothing is held
// meanwhile: whoever fetched this has their line, the next clock may start, and an update need not wait for them (they look for one before every move).
if (cast_on()) {
    session_write_close();
    if (clock_can_finish()) {
        clock_finish();
    } else {
        while (ob_get_level() > 0 && @ob_end_flush()) {
        }
        flush();
    }
    $db->run("SELECT RELEASE_LOCK(CONCAT('mcc_clock_', LEFT(MD5(DATABASE()), 16)))");
    foreach ([$mcc_clock_lock, $GLOBALS['mcc_gate'] ?? false] as $mcc_held) {
        if (is_resource($mcc_held)) {
            flock($mcc_held, LOCK_UN);
            fclose($mcc_held);
        }
    }
    unset($mcc_held, $mcc_clock_lock, $GLOBALS['mcc_gate']);
    set_time_limit(120);
    backstage(fn () => cast_round());
}
