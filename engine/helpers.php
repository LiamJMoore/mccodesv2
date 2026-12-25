<?php
declare(strict_types=1);

/**
 * Reading what the player sent, and writing text back, in one place.
 *
 * v2 pages repeat lines like
 *     $_GET['ID'] = (isset($_GET['ID']) && is_numeric($_GET['ID'])) ? abs(intval($_GET['ID'])) : '';
 * on every page, each slightly different. These do the same jobs with one name each.
 */

/** A whole number from the form or the address, never negative. $default when it is missing or not a number. */
function in_int(string $key, int $default = 0, ?array $from = null): int
{
    $v = ($from ?? $_POST)[$key] ?? ($from === null ? ($_GET[$key] ?? null) : null);
    if (is_int($v)) {
        return abs($v);
    }
    if (!is_string($v) || !preg_match('/^\s*-?\d{1,18}\s*$/', $v)) {
        return $default;
    }
    return abs((int)$v);
}

/** Text from the form or the address: trimmed, cut to $max characters, never an array. */
function in_str(string $key, int $max = 255, string $default = '', ?array $from = null): string
{
    $v = ($from ?? $_POST)[$key] ?? ($from === null ? ($_GET[$key] ?? null) : null);
    if (!is_string($v)) {
        return $default;
    }
    $v = trim(str_replace("\0", '', $v));
    return $max > 0 ? mb_substr($v, 0, $max, '8bit') : $v;
}

/** One of a fixed list of answers, or $default. */
function in_choice(string $key, array $allowed, string $default = '', ?array $from = null): string
{
    $v = in_str($key, 64, $default, $from);
    return in_array($v, $allowed, true) ? $v : $default;
}

/** Text made safe to print inside HTML. The game's pages are ISO-8859-1, as v2 wrote them. */
function e(string|int|float|null $text): string
{
    return htmlentities((string)$text, ENT_QUOTES, 'ISO-8859-1');
}

/**
 * A token for links that change something (delete this, lock that). A form uses request_csrf_html(); a plain link
 * cannot carry a single-use token, so it carries this one, which lasts for the login. Without it, a link such as
 * "delete topic 5" works from anywhere: another site, or an image in a forum post, could make a moderator's browser
 * follow it.
 *
 *     echo "<a href='forums.php?act=lock&amp;topic=5&amp;tk=" . link_token() . "'>Lock</a>";
 *     if (!link_token_ok()) { ...refuse... }
 */
function link_token(): string
{
    if (empty($_SESSION['mcc_link_token'])) {
        $_SESSION['mcc_link_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['mcc_link_token'];
}

function link_token_ok(): bool
{
    $given = $_GET['tk'] ?? $_POST['tk'] ?? '';
    return is_string($given) && $given !== '' && !empty($_SESSION['mcc_link_token']) && hash_equals($_SESSION['mcc_link_token'], $given);
}

/**
 * A web address a player typed, made safe to use as a link or an image: http or https only, or '' if it is anything
 * else (javascript:, data:, a scheme hidden behind HTML entities). The result is ready to put inside quotes.
 */
function safe_url(string $url): string
{
    // undo entities first (twice, in case of &amp;#x61;), so "jav&#x61;script:" is seen for what it is
    $plain = html_entity_decode(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $plain = trim((string)preg_replace('/[\x00-\x20\x7f]+/', '', $plain));
    if (!preg_match('~^https?://[A-Za-z0-9.-]+(:\d+)?([/?#][^\s<>"\'`\\\\]*)?$~', $plain)) {
        return '';
    }
    return htmlspecialchars($plain, ENT_QUOTES, 'ISO-8859-1');
}

/**
 * Work something out once per page load. The menu, the dashboard and its suggestions all want the same facts about
 * the player (today's reward, the season, the missions); this lets the first to ask fetch them and the rest reuse
 * the answer. Only for things read while a page is being drawn: never around something a page then changes.
 */
function once(string $key, callable $make): mixed
{
    static $kept = [];
    if (!array_key_exists($key, $kept)) {
        $kept[$key] = $make();
    }
    return $kept[$key];
}

/**
 * Do a piece of the city's own work during somebody's page. Whoever opened the page did not ask for it, so if it breaks
 * the page goes on without it: what it had half done is undone, and staff find the fault on the health page. $or is
 * what comes back then. Not for anything the player is doing: that should stop, and say so.
 */
function backstage(callable $do, mixed $or = null): mixed
{
    $was = $GLOBALS['mcc_db_contain'] ?? false;
    $GLOBALS['mcc_db_contain'] = true;                       // the database reports trouble to us, and not with a page of its own (DbPrepared.php)
    set_error_handler(static function (int $no, string $what, string $file = '', int $line = 0): bool {      // and so does PHP: its warnings stop a page too
        if ((error_reporting() & $no) !== 0 && in_array($no, [E_WARNING, E_RECOVERABLE_ERROR, E_USER_ERROR, E_USER_WARNING], true) && !mcc_is_legacy_notice($what)) {
            throw new ErrorException($what, 0, $no, $file, $line);
        }
        return true;
    });
    try {
        return $do();
    } catch (Throwable $e) {
        error_note('Behind the page: ' . $e->getMessage(), 'Line executed: ' . $e->getFile() . ':' . $e->getLine(), error_trace($e->getTrace()));      // error_trace() leaves out the values, which can be secrets
        return $or;
    } finally {
        restore_error_handler();
        $GLOBALS['mcc_db_contain'] = $was;
    }
}

/**
 * The address a visitor's tries and requests are counted against. An IPv6 home has 2^64 of them, so the first half stands
 * for all, written so that staff can look it up; an IPv4 address written the IPv6 way is the IPv4 address, or everybody would share one count.
 * Nothing else says which addresses are the same one: accounts are compared by this too (accounts_home() in engine/mods/Accounts.php).
 */
function mcc_address(?string $ip = null): string
{
    $ip ??= (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $raw = @inet_pton($ip);
    if ($raw === false || strlen($raw) !== 16) {
        return $ip;
    }
    return str_starts_with($raw, "\0\0\0\0\0\0\0\0\0\0\xff\xff") ? (string)inet_ntop(substr($raw, 12)) : inet_ntop(substr($raw, 0, 8) . str_repeat("\0", 8)) . '/64';
}
