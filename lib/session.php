<?php
declare(strict_types=1);
/**
 * Session start-up and security headers, shared by every entry point
 * (globals.php, globals_nonauth.php and sglobals.php).
 *
 * The session cookie can't be read by JavaScript, isn't sent on other
 * sites' requests, only travels over HTTPS when the game is served on
 * HTTPS, and PHP refuses session IDs it didn't issue itself.
 */
function mcc_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('MCCSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if (!headers_sent()) {
        // No framing by other sites (clickjacking), no MIME sniffing, and
        // only the origin goes out as a referrer.
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
    session_start();
}

/**
 * Login throttling: at most MCC_LOGIN_MAX failed logins per IP address in
 * MCC_LOGIN_WINDOW seconds. The table creates itself, so existing games
 * need no database change.
 */
const MCC_LOGIN_MAX = 10;
const MCC_LOGIN_WINDOW = 900;

/**
 * The address a visitor's tries and requests are counted against. An IPv6 home has 2^64 of them, so the first half stands
 * for all, written so that staff can look it up; an IPv4 address written the IPv6 way is the IPv4 address, or everybody would share one count.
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

function mcc_login_table($db): void
{
    $db->run(
        "CREATE TABLE IF NOT EXISTS `login_attempts` (
            `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `ip` VARCHAR(45) NOT NULL,
            `at` INT NOT NULL,
            KEY `ip_at` (`ip`, `at`)
        ) ENGINE=InnoDB");
}

/** Count one login try from an address. Returns the try's number, or 0 when the address has used up its tries. */
function mcc_login_try($db, string $ip): int
{
    mcc_login_table($db);
    $ip = substr(mcc_address($ip), 0, 45);
    $since = time() - MCC_LOGIN_WINDOW;
    $db->run('DELETE FROM `login_attempts` WHERE `at` < ?', [$since]);
    $try = $db->insert('login_attempts', ['ip' => $ip, 'at' => time()]);
    if ((int)$db->value('SELECT COUNT(*) FROM `login_attempts` WHERE `ip` = ? AND `id` <= ? AND `at` >= ?', [$ip, $try, $since]) > MCC_LOGIN_MAX) {
        mcc_login_right($db, $try);      // a refused try does not make the wait longer
        return 0;
    }
    return $try;
}

/**
 * Take back a try that turned out right. Only that one: v2.1 forgot every wrong guess from the address, so somebody
 * guessing another player's password could log in to their own account now and then and never be stopped.
 */
function mcc_login_right($db, int $try): void
{
    $db->run('DELETE FROM `login_attempts` WHERE `id` = ?', [$try]);
}
