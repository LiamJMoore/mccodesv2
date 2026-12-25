<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/**
 * When something goes wrong the page stops here. The player is told so in plain words, with a short reference they can
 * give to staff, and never a file name, a query or a database message. The detail goes to the server's error log and,
 * when the database still answers, to a list staff can read (staff_health.php).
 */

// Change to true to show the user more information (for development)
const DEBUG = false;

require_once __DIR__ . '/plain_page.php';

/**
 * Stop the page. $human_error and $debug_error both hold technical detail (the database class puts the database's own
 * message in the first), so neither is shown to a player.
 * @param $human_error
 * @param $debug_error
 * @param $action
 * @return void
 */
function error_critical($human_error, $debug_error, $action): void
{
    static $stopping = false;
    if ($stopping) {
        exit(1);                    // something broke while showing that something broke
    }
    $stopping = true;
    set_error_handler(static fn (): bool => true);
    $what  = error_plain((string)$human_error);
    $where = error_plain((string)$debug_error);
    $trace = error_trace(is_array($action) && isset($action[0]['function']) ? $action : debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS));
    if (is_object($GLOBALS['db'] ?? null) && method_exists($GLOBALS['db'], 'let_go')) {
        $GLOBALS['db']->let_go();
    }
    $ref   = error_note($what, $where, $trace);
    // a row held too long, a server that is starting again: it passes, and 503 has Stripe and the crontab come back
    $status = preg_match('/^(1205|1213|1969|2006|2013|3024)\b/', $what) === 1 ? 503 : 500;
    if ($status === 503 && !headers_sent()) {
        header('Retry-After: 10');
    }
    if (DEBUG || PHP_SAPI === 'cli') {
        $h = static fn (string $t): string => nl2br(htmlspecialchars($t, ENT_QUOTES | ENT_SUBSTITUTE, 'ISO-8859-1'));
        plain_page(500, 'Something broke', "<pre>{$h($what)}\n{$h($where)}\n{$h($trace)}</pre><p class='quiet'>You see this because DEBUG is on in lib/basic_error_handler.php. Players must never see it. Reference {$ref}.</p>", [['index.php', 'Go home']], 'Critical Error', 1);
    }
    plain_page($status, 'The lights went out', "<p>Something broke on our side and this page stopped half way. If you were in the middle of something, look at how things stand before you do it again.</p>
<p class='quiet'>Staff can see what happened. If you tell them about it, give them this: <b>{$ref}</b></p>", error_links(), 'Critical Error', 1);
}

/** Home, and the page again. After a POST that is the page itself, never the same form sent a second time. */
function error_links(): array
{
    $uri = (string)($_SERVER['REQUEST_URI'] ?? '');
    $get = ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET';
    if (!preg_match('~^/(?![/\\\\])[^\s\'"<>]*$~', $uri)) {
        return [['index.php', 'Go home']];
    }
    return [['index.php', 'Go home'], [$get ? $uri : strtok($uri, '?'), $get ? 'Try again' : 'Back to the page']];
}

/** Text out of an error message: no markup, and short enough to keep. */
function error_plain(string $text): string
{
    return substr(trim(html_entity_decode(strip_tags(preg_replace('~<br\s*/?>~i', "\n", $text)), ENT_QUOTES, 'ISO-8859-1')), 0, 1500);
}

/** Which function called which, without the values they were given: those can be passwords. */
function error_trace(array $steps): string
{
    $out = [];
    foreach (array_slice($steps, 0, 12) as $s) {
        if (isset($s['file']) && $s['file'] !== __FILE__) {
            $out[] = str_replace(dirname(__DIR__) . '/', '', $s['file']) . ':' . ($s['line'] ?? 0);
        }
    }
    return implode(' < ', $out);
}

/**
 * Write the fault down for staff and return its reference. The same fault always has the same reference and one line,
 * with a count. It is written over a connection of its own: the page's own may be broken, or half way through a change
 * that is about to be undone.
 */
function error_note(string $what, string $where, string $trace): string
{
    $page = substr(basename((string)($_SERVER['SCRIPT_NAME'] ?? 'cli')), 0, 60);
    $hash = strtoupper(substr(md5(preg_replace('/\d+/', '#', $what) . '|' . preg_replace('/\d+/', '#', $where) . '|' . strtok($trace, '<')), 0, 8));
    error_log("LMCodes fault {$hash} on {$page}: {$what} | {$where} | {$trace}");
    $c = $GLOBALS['_CONFIG'] ?? null;
    // it broke before the page got as far as the database: then the database may well be up. If it was tried and is down, leave it
    $reach = !isset($GLOBALS['db']) || (is_object($GLOBALS['db']) && ($GLOBALS['db']->connection_id ?? null) instanceof mysqli);
    if ($reach) {
        try {
            if (!is_array($c)) {
                $_CONFIG = null;
                include dirname(__DIR__) . '/config.php';
                $c = $_CONFIG;
            }
            $my = mysqli_init();
            $my->options(MYSQLI_OPT_CONNECT_TIMEOUT, 2);
            $my->real_connect($c['hostname'], $c['username'], $c['password'], $c['database']);
            $st = $my->prepare('INSERT INTO `v4_faults` (`ref`, `what`, `place`, `trace`, `page`, `userid`, `times`, `first_at`, `last_at`) VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?)
                ON DUPLICATE KEY UPDATE `times` = `times` + 1, `last_at` = VALUES(`last_at`), `what` = VALUES(`what`), `place` = VALUES(`place`), `trace` = VALUES(`trace`), `page` = VALUES(`page`), `userid` = VALUES(`userid`)');
            $who = (int)($_SESSION['userid'] ?? 0);
            $now = time();
            $st->bind_param('sssssiii', $hash, $what, $where, $trace, $page, $who, $now, $now);
            $st->execute();
            $my->close();
        } catch (Throwable) {
            // the error log has it
        }
    }
    return $hash;
}

/**
 * Warnings that were notices before PHP 8.
 */
function mcc_is_legacy_notice(string $errstr): bool
{
    foreach (['Undefined array key', 'Undefined variable', 'Undefined property',
                 'Trying to access array offset on value of type null',
                 'Trying to access array offset on null',
                 'Undefined offset', 'Undefined index'] as $prefix)
    {
        if (str_starts_with($errstr, $prefix))
        {
            return true;
        }
    }
    return false;
}

/**
 * @param $errno
 * @param $errstr
 * @param string $errfile
 * @param int $errline
 * @param array $errcontext
 * @return void
 */
function error_php($errno, $errstr, string $errfile = '', int $errline = 0,
                   array $errcontext = []): void
{
    // PHP 8 promoted several PHP 7 *notices* to warnings ("Undefined array
    // key", "Undefined variable"...). This engine was written to ignore
    // notices, so treating these as fatal killed whole pages over a missing
    // ?action= or ID. They are logged and the page carries on, as on PHP 7;
    // every other warning still stops the page.
    if ($errno == E_WARNING && mcc_is_legacy_notice((string)$errstr))
    {
        error_log("LMCodes notice: {$errstr} in {$errfile}:{$errline}");
        return;
    }
    // If it's a PHP warning or user error/warning, don't go further - indicates bad code, unsafe
    $stops = [E_WARNING => 'PHP Warning', E_RECOVERABLE_ERROR => 'PHP Recoverable Error', E_USER_ERROR => 'Engine Error', E_USER_WARNING => 'Engine Warning'];
    if (isset($stops[$errno]))
    {
        error_critical("{$stops[$errno]}: {$errstr} ({$errno})", 'Line executed: ' . $errfile . ':' . $errline, []);
    }
    elseif (DEBUG)
    {
        // Only do anything if DEBUG is on, now
        $names = [E_NOTICE => 'PHP Notice', E_USER_NOTICE => 'User Notice', E_DEPRECATED => 'PHP Deprecation Notice', E_USER_DEPRECATED => 'User Deprecation Notice'];
        echo '<p><b>' . ($names[$errno] ?? 'Unknown Error') . '</b>: ' . htmlspecialchars((string)$errstr, ENT_QUOTES | ENT_SUBSTITUTE, 'ISO-8859-1') . ' (' . $errno . ') in '
            . htmlspecialchars($errfile, ENT_QUOTES | ENT_SUBSTITUTE, 'ISO-8859-1') . ':' . $errline . '. The page carries on.</p>';
    }
}

/** An exception nobody caught: before this, PHP printed it to the player, database host and all. */
set_exception_handler(static function (Throwable $e): void {
    error_critical(get_class($e) . ': ' . $e->getMessage(), 'Line executed: ' . $e->getFile() . ':' . $e->getLine(), $e->getTrace());
});

/** The errors PHP does not let anything handle (out of memory, out of time, a file that will not parse). */
register_shutdown_function(static function (): void {
    $e = error_get_last();
    if ($e !== null && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        ini_set('memory_limit', (string)(memory_get_usage(true) + 16 * 1048576));
        error_critical('PHP Fatal Error: ' . strtok($e['message'], "\n"), 'Line executed: ' . $e['file'] . ':' . $e['line'], []);
    }
});
