<?php
declare(strict_types=1);
global $db, $_CONFIG;
if (!defined('MONO_ON')) {
    exit;
}
const CRON_OVERRIDE = true;
require_once __DIR__ . '/CronHandler.php';
// How long ago each cron last ran. The database works it out: last_run was written with its clock, which on some
// hosts is hours away from PHP's.
$grace = clock_grace();                  // while clock.php runs, what has only just fallen due is left to it (engine/mods/Clock.php)
foreach ($db->all('SELECT name, TIMESTAMPDIFF(SECOND, last_run, NOW()) AS age FROM cron_times ORDER BY id') as $row) {
    $turn = CronHandler::TURNS[$row['name']] ?? 0;
    if ($turn === 0 || ($row['age'] !== null && $row['age'] < $turn + $grace)) {
        continue;
    }
    // Every page load that arrives while a run is due gets this far; claim() lets exactly one of them go on.
    if (CronHandler::claim($db, $row['name'])) {
        CronHandler::getInstance($db)->run($row['name'], max(1, intdiv((int)$row['age'], $turn)));
    }
}
