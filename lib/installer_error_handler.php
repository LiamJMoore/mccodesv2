<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/**
 * Errors while installing. The game's own files call error_critical() when the database refuses something; here that is an
 * exception, so installer.php can undo what it did and say what happened. Whoever sees this is setting the game up, so
 * they are told what went wrong. They are never shown the database password.
 */
function error_critical($error, $action = '', $context = null): void
{
    throw new RuntimeException(rtrim((string)$error, '. '));
}

set_error_handler(static function (int $no, string $text, string $file = '', int $line = 0): bool {
    if (!(error_reporting() & $no) || !in_array($no, [E_WARNING, E_USER_WARNING, E_USER_ERROR, E_RECOVERABLE_ERROR], true)) {
        return true;                               // asked to be quiet about it, or only a remark
    }
    throw new ErrorException($text, 0, $no, $file, $line);
});

set_exception_handler(static function (Throwable $e): void {
    error_log('installer: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
    plain_page(500, 'It stopped', '<p>The installer ran into something it did not expect:</p><pre>' . htmlspecialchars($e->getMessage() . "\n" . basename($e->getFile()) . ', line ' . $e->getLine(), ENT_QUOTES | ENT_SUBSTITUTE, 'ISO-8859-1')
        . '</pre><p>Your host can help with most of these. Then try again.</p>', [['installer.php', 'Start again']]);
});

register_shutdown_function(static function (): void {
    $e = error_get_last();
    if ($e !== null && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        plain_page(500, 'It stopped', '<p>The server gave up half way:</p><pre>' . htmlspecialchars((string)strtok($e['message'], "\n"), ENT_QUOTES | ENT_SUBSTITUTE, 'ISO-8859-1')
            . '</pre><p>Ask your host for more time or memory for PHP. Empty the database before you try again.</p>', [['installer.php', 'Start again']]);
    }
});
