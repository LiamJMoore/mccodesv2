<?php
/**
 * LMCodes: a clock that can be moved, for tools/dev/underworld_sim.php and for the tests that need a month to go by. Never part of the game.
 *
 * Half of the engine is handed the time, and the other half asks for it. So here PHP's own time(), date(), gmdate() and strtotime() are taken out when the program starts
 * (moved_clock_start() begins it again, in the same process, with them disabled) and put back here to answer with $GLOBALS['moved_now']. The database is told the same.
 * Nothing in the engine knows, and nothing is copied or rewritten.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
const MOVED_ASKS = 'time,date,gmdate,strtotime';

/** Call it first of all, with $argv. Comes back only in a process that has no clock of its own. */
function moved_clock_start(array $argv): void
{
    if (defined('MOVED_CLOCK')) {
        return;
    }
    if (!function_exists('pcntl_exec')) {
        fwrite(STDERR, "This wants pcntl_exec(), or: php -d disable_functions=" . MOVED_ASKS . ' ' . implode(' ', $argv) . "\n");
        exit(2);
    }
    pcntl_exec(PHP_BINARY, ['-d', 'disable_functions=' . MOVED_ASKS, ...$argv]);
    exit(2);
}

/** What time it is from now on, here and in the database. */
function moved_clock_to(int $at): void
{
    $GLOBALS['moved_now'] = $at;
    isset($GLOBALS['db']) && $GLOBALS['db']->run('SET timestamp = ' . $at);
}

if (!function_exists('time')) {
    define('MOVED_CLOCK', true);
    $GLOBALS['moved_now'] = (int)microtime(true);
    function time(): int
    {
        return $GLOBALS['moved_now'];
    }
    function date(string $how, ?int $at = null): string
    {
        return (new DateTimeImmutable('@' . ($at ?? $GLOBALS['moved_now'])))->setTimezone(new DateTimeZone(date_default_timezone_get()))->format($how);
    }
    function gmdate(string $how, ?int $at = null): string
    {
        return (new DateTimeImmutable('@' . ($at ?? $GLOBALS['moved_now'])))->format($how);
    }
    function strtotime(string $say, ?int $from = null): int|false
    {
        try {
            $at = (new DateTimeImmutable('@' . ($from ?? $GLOBALS['moved_now'])))->setTimezone(new DateTimeZone(date_default_timezone_get()));
            $at = @$at->modify($say);
        } catch (Throwable) {
            return false;
        }
        return $at === false ? false : $at->getTimestamp();
    }
}
