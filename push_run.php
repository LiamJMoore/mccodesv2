<?php
declare(strict_types=1);
/**
 * LMCodes: one round of notifications, for a crontab. Every minute or every five:
 *
 *   php /path/to/push_run.php code=THE_CRON_CODE            or fetch  https://your.game/push_run.php?code=THE_CRON_CODE
 *
 * The code is the one the other timed jobs use (config.php). Without this line the game still sends them, whenever
 * somebody has it open. Running it as well does no harm: only one round is done at a time.
 */
if (PHP_SAPI === 'cli') {
    parse_str(implode('&', array_slice($argv ?? [], 1)), $_GET);
    chdir(__DIR__);
    $_SERVER += ['REMOTE_ADDR' => '127.0.0.1', 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/push_run.php', 'HTTP_HOST' => '', 'REQUEST_TIME' => time()];
}
$MCC_BOOT = 'public';
require __DIR__ . '/engine/boot.php';
session_write_close();
global $set, $_CONFIG;
header('Content-Type: text/plain');
if (!is_string($_GET['code'] ?? null) || (string)$_CONFIG['code'] === '' || !hash_equals((string)$_CONFIG['code'], $_GET['code'])) {
    http_response_code(403);
    exit("Access denied\n");
}
if ((int)($set['engine_schema'] ?? 0) < schema_latest()) {
    schema_upgrade();
}
echo push_round(), " told\n";
