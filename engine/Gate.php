<?php
declare(strict_types=1);

/**
 * LMCodes: the gate that is shut while new files are put on a running site.
 *
 * tools/deploy.sh does the putting. Without the gate a page opened in the same seconds could load half of the old game and
 * half of the new one, because PHP keeps files it has read for a couple of seconds more, or meet a table that is not there yet.
 *
 *   engine/gate.lock        every request holds it, shared, from start to finish. The update takes it for itself, so it has
 *                           waited for the pages that were under way, and new ones wait for it. When the update dies the
 *                           server lets go of the lock, so nothing can leave the game shut.
 *   engine/gate-state.php   one word, a time, the number of the update, and the files that changed:
 *                             closing   the update is waiting for the pages under way (it means nothing after MCC_GATE_CLOSING seconds)
 *                             shut      the update has the gate. Whoever reads this and gets the lock knows that it died: as fresh
 *                             fresh     the files are in place, and PHP has not been told
 *                             open      PHP was told, at this time
 *   engine/gate-mark.N.php  an empty file with the update's number. A PHP that has it in its memory has forgotten the old files: some hosts
 *                           run several, each with a memory of its own
 *
 * A page that arrives while it is shut waits a moment and is then asked for again, whole, so that every part of it is new: a
 * 307 brings the same form with it, and none of it had been read. When it takes longer the player reads that the game is
 * nearly ready. A site that was never updated by tools/deploy.sh has no gate.lock, and none of this runs.
 *
 * This file is put on the site before anything else, beside an older game: it may use nothing but lib/plain_page.php.
 */
const MCC_GATE_CLOSING = 30;               // seconds
const MCC_GATE_WAIT = 2.0;                 // seconds a page waits before it says so: each one waiting is one of the few a small host allows at once
const MCC_GATE_PAUSE = 300000;             // microseconds before a page is asked for again
const MCC_GATE_ROUNDS = 8;                  // times one browser is asked for the same update. Then it is let in: some hosts can never be told, and it gives up after some twenty
const MCC_GATE_STALE = 4.0;                // seconds after which PHP has looked at its files again by itself, where it cannot be told, or longer if the host has set it so...
const MCC_GATE_STALE_MOST = 120.0;         // ...up to this

/** [word, time, number, files] */
function gate_state(): array
{
    $lines = explode("\n", (string)@file_get_contents(__DIR__ . '/gate-state.php'));
    [$word, $at, $n] = explode(' ', $lines[1] ?? '') + ['', '', ''];
    return [$word, (float)$at, preg_replace('/\D/', '', $n), array_filter(array_slice($lines, 2), fn (string $f): bool => str_ends_with($f, '.php'))];
}

function gate_stale(): float
{
    return min(MCC_GATE_STALE_MOST, max(MCC_GATE_STALE, (int)ini_get('opcache.revalidate_freq') + 2.0));
}

/** Hold the gate for as long as this request lasts, or wait, or stop here. */
function gate_pass(float $wait = MCC_GATE_WAIT): void
{
    if (isset($GLOBALS['mcc_gate'])) {
        return;                                              // it is held already
    }
    // a cron job, also where the host's cron runs the web's kind of PHP: it has read every file afresh, and what it knows helps nobody else
    $timer = PHP_SAPI === 'cli' || (PHP_SAPI === 'cgi-fcgi' && !isset($_SERVER['GATEWAY_INTERFACE']));
    if ($timer && getenv('MCC_GATE') === 'mine') {
        return;                                              // the update itself
    }
    $lock = @fopen(__DIR__ . '/gate.lock', 'r');
    if (!$lock) {
        return;
    }
    $GLOBALS['mcc_gate'] = $lock;                            // closed, and so let go, when the request ends
    $came = (float)($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true));
    $until = microtime(true) + $wait;
    while (true) {
        $busy = 0;
        if (flock($lock, LOCK_SH | LOCK_NB, $busy)) {
            [$word, $at, $n, $files] = gate_state();
            $now = microtime(true);
            $new = in_array($word, ['fresh', 'shut', 'open'], true) && $at <= $now && !$timer;       // a time still to come is a server's clock put back
            if ($word === 'open' && $at < $now - gate_stale()) {
                $new = false;                                // long ago
            }
            $knows = $new ? gate_php_knows($word, $at, $n, $files) : true;
            if ($knows === null && $word === 'fresh' && $came > $at + max(gate_stale(), (int)ini_get('opcache.revalidate_freq') + 2.0) && (int)ini_get('opcache.validate_timestamps') === 1) {
                $knows = true;                               // it has looked at its files again by itself since
            }
            if ($new && $knows === null) {                   // it has only just been told
                $round = explode('.', is_string($_COOKIE['mcc_gate'] ?? null) ? $_COOKIE['mcc_gate'] : '') + ['', '0'];
                $round = $round[0] === $n ? (int)$round[1] : 0;
                $knows = $round >= MCC_GATE_ROUNDS && $came > $at ? true : null;                // each round before this one has told it
            }
            if ($new && $knows === null) {
                headers_sent() || setcookie('mcc_gate', $n . '.' . ($round + 1), ['expires' => time() + 60, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
                if ($word !== 'open') {
                    gate_tell_others($n, $files);
                }
                gate_again();                                // this one may be made of old files itself
            }
            $shut = $word === 'closing' ? $at > $now - MCC_GATE_CLOSING && $at <= $now : ($new && !$knows && $came <= $at + gate_stale());
            if (!$shut) {
                if ($new && $came <= $at) {
                    gate_again();                            // it began before
                }
                return;
            }
            flock($lock, LOCK_UN);
        } elseif (!$busy) {
            return;                                          // this disk has no locks
        }
        if ($timer) {
            echo "The game is being updated\n";              // clock.php: it makes up the minute the next time
            exit(0);
        }
        if (microtime(true) > $until) {
            gate_shut();
        }
        usleep(50000);
    }
}

/** Whether this PHP has forgotten the old files: true, null when it did so just now, or false when it cannot be told, and will look by itself in a while. */
function gate_php_knows(string $word, float $at, string $n, array $files): ?bool
{
    if (!extension_loaded('Zend OPcache') || (int)ini_get('opcache.enable') !== 1) {
        return true;                                         // it keeps none
    }
    $mark = __DIR__ . "/gate-mark.{$n}.php";
    $only = (string)ini_get('opcache.restrict_api');
    if (!function_exists('opcache_invalidate') || !function_exists('opcache_is_script_cached') || !function_exists('opcache_compile_file')
        || ($only !== '' && !str_starts_with((string)($_SERVER['SCRIPT_FILENAME'] ?? ''), $only)) || !is_file($mark)) {
        return false;
    }
    if (@opcache_is_script_cached($mark)) {
        return true;
    }
    // a memory that is younger than the files has never held the old ones. Some hosts start PHP afresh for every request, so each has a new one. While it is
    // shut the files are still being moved, so what counts then is when the last of them was
    $since = max([$at, ...($word === 'shut' ? array_map(fn (string $f): float => (float)@filectime(dirname(__DIR__) . '/' . $f), $files) : [])]);
    $status = function_exists('opcache_get_status') ? @opcache_get_status(false) : false;
    // (but one that fills itself from compiled files on the disk, without looking at their dates, may have the old ones from there)
    if ((int)($status['opcache_statistics']['start_time'] ?? 0) > $since && ((string)ini_get('opcache.file_cache') === '' || (int)ini_get('opcache.validate_timestamps') === 1)) {
        return true;
    }
    foreach ($files as $f) {
        @opcache_invalidate(dirname(__DIR__) . '/' . $f, true);
    }
    @opcache_compile_file($mark);
    return @opcache_is_script_cached($mark) ? null : false;  // false: its memory is full
}

/** From now on a page that began before this moment is asked for again. Where PHP may not write here the word stays as it is, and each PHP is told by the first page that asks it. */
function gate_tell_others(string $n, array $files): void
{
    $part = __DIR__ . '/gate-state.' . getmypid();
    if (is_writable(__DIR__) && @file_put_contents($part, "<?php exit; ?>\nopen " . sprintf('%.4F', microtime(true)) . " {$n}\n" . implode("\n", $files) . "\n") !== false) {
        @rename($part, __DIR__ . '/gate-state.php');
    }
}

/** Ask for the same page again, form and all, but not at once: a browser that is sent round some twenty times gives up. */
function gate_again(): never
{
    $uri = (string)($_SERVER['REQUEST_URI'] ?? '');
    if (headers_sent() || !preg_match('~^/(?![/\\\\])[^\s\'"<>]*$~', $uri)) {
        gate_shut();
    }
    usleep(MCC_GATE_PAUSE);
    header('Cache-Control: no-store');
    header('Location: ' . $uri, true, 307);
    exit;
}

function gate_shut(): never
{
    if (!headers_sent()) {
        header('Retry-After: 5');
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
            header('Refresh: 5');
        }
    }
    require_once dirname(__DIR__) . '/lib/plain_page.php';
    plain_page(503, 'Nearly ready', '<p>The game is being brought up to date. It takes a minute or two, and nothing of yours is touched.</p>', [['index.php', 'Try again']]);
}
