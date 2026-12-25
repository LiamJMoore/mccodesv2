<?php
declare(strict_types=1);
/**
 * LMCodes: the database's part of putting a new version on a site. tools/deploy.sh runs it; nobody needs to.
 *
 *   php tools/upgrade.php look [folder of the game] [folder of the new files]
 *       Can this PHP run the game that is there, and how many steps would the new files bring? Prints the number.
 *   php tools/upgrade.php run [folder of the game]
 *       Load the whole engine, as a page would, and bring the database up to date, with the gate shut and no visitor waiting for it.
 *
 * Ends with 0 when all is well, 3 when this PHP is not the one for it (then the first page opened does it), and 1 when something broke.
 */
if (PHP_SAPI !== 'cli') {
    exit(3);
}
[$what, $site, $new] = [$argv[1] ?? '', rtrim($argv[2] ?? '', '/'), rtrim($argv[3] ?? '', '/')];
if (!in_array($what, ['look', 'run'], true) || !is_file("{$site}/config.php")) {
    fwrite(STDERR, "There is no game in {$site}\n");
    exit(1);
}
if ($what === 'look') {
    // nothing of the game is loaded here but its config: whatever is wrong with this PHP, it is found out before anything is touched
    if (PHP_VERSION_ID < 80100 || !extension_loaded('mysqli') || !extension_loaded('mbstring')) {
        exit(3);
    }
    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        require "{$site}/config.php";
        $my = new mysqli($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
        $is = array_column($my->query("SELECT `conf_name`, `conf_value` FROM `settings` WHERE `conf_name` IN ('engine_schema', 'engine_schema_steps')")->fetch_all(MYSQLI_ASSOC), 'conf_value', 'conf_name');
    } catch (Throwable) {
        exit(3);
    }
    $listed = ($is['engine_schema_steps'] ?? '') !== '';
    $had = $listed ? array_map('intval', explode(',', $is['engine_schema_steps'])) : [];
    $at = $listed ? 22 : (int)($is['engine_schema'] ?? 0);             // steps 1 to 22 have no file of their own
    $steps = array_map(fn (string $f): int => (int)basename($f), glob("{$new}/engine/schema/[0-9]*.php") ?: []);
    echo count(array_filter($steps, fn (int $n): bool => $n > $at && !in_array($n, $had, true))), "\n";
    exit(0);
}
putenv('MCC_GATE=mine');
chdir($site);
set_time_limit(0);
$_SERVER = ['REMOTE_ADDR' => '127.0.0.1', 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/clock.php', 'SCRIPT_NAME' => '/update', 'HTTP_HOST' => ''] + $_SERVER;
$MCC_BOOT = 'public';
require "{$site}/engine/boot.php";            // a file that will not load ends it here, with 1 or 255
global $db;
$GLOBALS['mcc_db_throw'] = true;               // a step that fails says so to deploy.sh, and is not a page's fault
try {
    // a clock.php that began before the gate was known may still be at it: a table is not changed under it
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_clock_', LEFT(MD5(DATABASE()), 16)), 30)") !== 1) {
        throw new RuntimeException('the city clock is still at it');
    }
    schema_upgrade();
    if (array_diff(schema_numbers(), schema_had(get_site_settings())) !== []) {
        throw new RuntimeException('another update is still at it');
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'The database could not be brought up to date: ' . $e->getMessage() . "\n");
    exit(1);
}
exit(0);
