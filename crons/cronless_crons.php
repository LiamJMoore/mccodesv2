<?php
declare(strict_types=1);
global $db, $_CONFIG;
if (!defined('MONO_ON')) {
    exit;
}
const CRON_OVERRIDE = true;
require_once __DIR__ . '/CronHandler.php';
// How long ago each cron last ran. The database works it out: last_run was written with its clock, which on some
// hosts is hours away from PHP's. The five seconds are claim()'s: without them a turn could be taken and not counted.
$grace = clock_grace();                  // while clock.php runs, what has only just fallen due is left to it (engine/mods/Clock.php)
$mcc_left = false;
foreach ($db->all('SELECT name, TIMESTAMPDIFF(SECOND, last_run, NOW() + INTERVAL 5 SECOND) AS age, EXISTS (SELECT 1 FROM v4_cron_left WHERE due <= UNIX_TIMESTAMP()) AS some_left FROM cron_times ORDER BY id') as $row) {
    $mcc_left = $mcc_left || (int)$row['some_left'] === 1;
    $turn = CronHandler::TURNS[$row['name']] ?? 0;
    if ($turn === 0 || ($row['age'] !== null && $row['age'] < $turn + $grace)) {
        continue;
    }
    // Every page load that arrives while a run is due gets this far; claim() lets exactly one of them go on.
    $turns = max(1, intdiv((int)$row['age'], $turn));
    if ($row['name'] === 'day-1') {
        $mcc_left = CronHandler::claimDay($db, $turns) || $mcc_left;
    } elseif (CronHandler::claim($db, $row['name'])) {
        CronHandler::getInstance($db)->run($row['name'], $turns);
    }
}
if ($mcc_left) {
    CronHandler::catchUp($db);                 // the day's jobs, or what is left of them
}
unset($mcc_left);
