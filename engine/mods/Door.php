<?php
declare(strict_types=1);

/**
 * LMCodes: a way back in for somebody who forgot their password (recover.php, and preferences.php for the code).
 *
 * Three ways. A recovery code they made while they could still get in; a word with the staff, who compare what they wrote with
 * what the game knows (staff_door.php); and a link by email, which stays off until the owner turns it on.
 *
 *   - Codes, links and slips are random and only their fingerprints are kept. A code works once and is replaced; a link works
 *     once, for half an hour, and there is one to an account, so a new one ends the old one.
 *   - Nothing here says whether a name exists: the words are the same, and so is the time (door_even()). A mail is sent only
 *     after the answer has gone out.
 *   - Whoever sets a new password ends every other login of that account (users.door_no, looked at by engine/boot.php), and
 *     the account has an event that says so.
 *   - Staff never see a password, an email address or a slip. door_may() says whose door they may open, and it is asked again
 *     when the link is used: somebody no longer on the staff has no links out there.
 *
 * Locks are taken in one order: the account's row in users, then its link, its code, and what was written about it.
 */
const MCC_PASSWORD_MIN = 6;
const MCC_PASSWORD_MAX = 72;                  // bcrypt reads no further
const MCC_DOOR_LETTERS = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';       // 32 of them, five bits each. No O 0 I 1
const MCC_DOOR_CODE = 16;                     // letters in a recovery code: 80 bits
const MCC_DOOR_SLIP = 12;                     // letters in a slip: 60 bits, and it is worth nothing until staff say yes
const MCC_DOOR_LINK = 1800;                   // seconds a link works
const MCC_DOOR_GIVEN = 3 * 86400;             // seconds a yes from staff waits to be used
const MCC_DOOR_KEEP = 30 * 86400;             // how long what somebody wrote is kept
const MCC_DOOR_EVEN = 0.7;                    // seconds every answer takes, found or not
const MCC_DOOR_FIRST = 3600;                  // how old an account is when it is told, once, to make a code
const MCC_DOOR_FULL = 300;                    // requests waiting before the desk takes no more
/** [tries, seconds] by address and by the name typed. */
const MCC_DOOR_TRIES = ['code' => [[10, 900], [10, 3600]], 'mail' => [[5, 3600], [3, 3600]], 'desk' => [[5, 86400], [3, 86400]], 'slip' => [[20, 900], null], 'link' => [[20, 900], null]];
/** What the form asks: field => [question, hint, rows]. */
const MCC_DOOR_ASKS = [
    'came' => ['When did you first come here?', 'Roughly will do: a month, a season.', 1],
    'last' => ['What did you do the last few times you played?', 'Who you fought, what you bought, where you were.', 3],
    'money' => ['What did you have?', 'Roughly how much, and where you kept it.', 1],
    'more' => ['What else would only you know?', 'Your job, your house, your gang, who you are fond of. Never a password.', 3],
];

/* ---- small things ---- */

function door_letters(int $n): string
{
    for ($s = ''; strlen($s) < $n;) {
        $s .= MCC_DOOR_LETTERS[random_int(0, 31)];
    }
    return $s;
}

/** A code or slip as it was made, whatever way it was typed: spaces, dashes, small letters, a 1 or an I for an L. */
function door_plain(string $typed): string
{
    return strtr((string)preg_replace('/[^A-Z0-9]/', '', strtoupper($typed)), ['1' => 'L', 'I' => 'L']);
}

/** "K7PM-2XQ4-...", as it is shown. */
function door_dashed(string $code): string
{
    return implode('-', str_split($code, 4));
}

function door_print(string $what): string
{
    return hash('sha256', "door:{$what}");
}

/** A short fingerprint with the game's own key in it, for things too easy to guess to be hashed plainly. */
function door_mark(string $what, string $value): string
{
    global $_CONFIG;
    return $value === '' ? '' : substr(hash_hmac('sha256', strtolower(trim($value)), "door-{$what}" . ($_CONFIG['code'] ?? '')), 0, 32);
}

/** Whether this browser has been used to play the account of that name. */
function door_own_browser(string $name): bool
{
    global $db;
    $mark = accounts_device(is_string($_COOKIE['mccdevice'] ?? null) ? $_COOKIE['mccdevice'] : '');
    foreach ($mark === '' ? [] : door_find($name) as $id) {
        if ($db->value('SELECT 1 FROM `v4_marks` WHERE `mark` = ? AND `userid` = ?', [$mark, $id]) !== null) {
            return true;
        }
    }
    return false;
}

/** Whether this visitor may still try. Each try is counted before anything is looked at, so ten sent together are ten. */
function door_try(string $way, string $name = ''): bool
{
    global $db;
    [$by_ip, $by_name] = MCC_DOOR_TRIES[$way];
    $now = time();
    $db->run('DELETE FROM `v4_door_tries` WHERE `at` < ?', [$now - 86400]);
    // a browser the account is played on is counted apart: a rival who uses up the tries for a name must not shut out whoever it belongs to
    $own = $by_name !== null && door_own_browser($name) ? 'own|' : '';
    foreach ([[$by_ip, 'ip|' . mcc_address()], [$by_name, "{$own}name|" . strtolower(trim($name))]] as [$most, $who]) {
        if ($most === null) {
            continue;
        }
        $who = md5("{$way}|{$who}");
        $id = $db->insert('v4_door_tries', ['who' => $who, 'at' => $now]);
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_door_tries` WHERE `who` = ? AND `id` <= ? AND `at` > ?', [$who, $id, $now - $most[1]]) > $most[0]) {
            $db->run('DELETE FROM `v4_door_tries` WHERE `id` = ?', [$id]);      // a refused try does not make the wait longer
            return false;
        }
    }
    return true;
}

/** Hold the answer until as long has passed as every answer takes. */
function door_even(float $from): void
{
    $left = $from + MCC_DOOR_EVEN - microtime(true);
    if ($left > 0) {
        usleep((int)($left * 1e6));
    }
}

/** The accounts a typed name may mean, the login name first: [userid, ...]. Players only; the game's own people have no door, and nor have the Twelve. */
function door_find(string $typed): array
{
    global $db;
    $typed = trim($typed);
    $out = [];
    foreach ($db->all('(SELECT `userid`, `user_level`, `login_name` AS `n` FROM `users` WHERE `login_name` = ? LIMIT 3) UNION ALL (SELECT `userid`, `user_level`, `username` FROM `users` WHERE `username` = ? LIMIT 3)', [$typed, $typed]) as $r) {
        // the database takes "b\u{F3}b" for "bob"; the count of tries does not, so neither does this
        if ((int)$r['user_level'] > 0 && !cast_is((int)$r['userid']) && strcasecmp((string)$r['n'], $typed) === 0) {
            $out[(int)$r['userid']] = (int)$r['userid'];
        }
    }
    return array_values($out);
}

/** Why a new password will not do, or ''. */
function door_password_problem(string $new, string $again): string
{
    return match (true) {
        $new !== $again => 'The two passwords are not the same.',
        strlen($new) < MCC_PASSWORD_MIN || strlen($new) > MCC_PASSWORD_MAX => 'A password is ' . MCC_PASSWORD_MIN . ' to ' . MCC_PASSWORD_MAX . ' characters.',
        str_contains($new, "\0") => 'That password holds something no keyboard types.',
        default => '',
    };
}

/* ---- the login itself ---- */

/** Whether the login in this session is still good. Pages that load the player know already; this is for the ones that do not. */
function door_still_in(): bool
{
    global $db, $set;
    if (empty($_SESSION['loggedin']) || !in_array(260, schema_had($set), true)) {
        return true;                                   // nobody to put out, or a game half way through its update
    }
    return (int)$db->value('SELECT `door_no` FROM `users` WHERE `userid` = ?', [(int)($_SESSION['userid'] ?? 0)], -1) === (int)($_SESSION['door_no'] ?? 0);
}

/**
 * End every login of an account and everything that would still open it. Call it in the transaction that changes the password,
 * with the row in users locked. The caller's own session goes on once it has the new number, which is returned.
 * API keys and the phones that get notifications go too: they work without a login, and nobody can tell whose they are.
 * A recovery code is the caller's to replace: whoever knew the old password could have made the one there is.
 */
function door_change_locks(int $userid): int
{
    global $db;
    $db->exec('UPDATE `users` SET `door_no` = `door_no` + 1, `force_logout` = 0 WHERE `userid` = ?', [$userid]);
    $db->exec('DELETE FROM `v4_door_links` WHERE `userid` = ?', [$userid]);
    $db->exec("UPDATE `v4_door_asks` SET `state` = 'gone' WHERE `userid` = ? AND `state` IN ('waiting', 'given')", [$userid]);
    api_key_revoke($userid);
    $db->exec('DELETE FROM `v4_push_devices` WHERE `userid` = ?', [$userid]);
    return (int)$db->value('SELECT `door_no` FROM `users` WHERE `userid` = ?', [$userid]);
}

/** A new recovery code for an account, in place of any it had. This is the only time it can be read. */
function door_code_make(int $userid): string
{
    global $db;
    $code = door_letters(MCC_DOOR_CODE);
    $now = time();
    $db->exec('INSERT INTO `v4_door_codes` (`userid`, `hash`, `made`, `told`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `hash` = VALUES(`hash`), `made` = VALUES(`made`)', [$userid, door_print("{$userid}:{$code}"), $now, $now]);
    return $code;
}

/** When an account's code was made, or 0 when it has none. */
function door_code_since(int $userid): int
{
    global $db;
    return (int)$db->value("SELECT `made` FROM `v4_door_codes` WHERE `userid` = ? AND `hash` <> ''", [$userid], 0);
}

/** Once in the life of an account, when it is an hour old and has no code: say that one can be made. Asked when they log in, and by engine/boot.php of those who stay. */
function door_remind(int $userid, int $signedup): void
{
    global $db;
    if (isset($_SESSION['door_told']) || $signedup > time() - MCC_DOOR_FIRST) {
        return;
    }
    $_SESSION['door_told'] = 1;
    $db->transaction(function () use ($db, $userid): void {
        if ($db->exec('INSERT IGNORE INTO `v4_door_codes` (`userid`, `told`) VALUES (?, ?)', [$userid, time()]) === 1) {
            event_add($userid, "Your name is worth keeping now. <a href='preferences.php?action=recover'>Make a recovery code</a> and write it down: it lets you back in if you ever forget your password.");
        }
    });
}

/** The new password is right: set it, end everything else, tell the account. In a transaction with the row in users locked. Returns the new recovery code. */
function door_password_set(int $userid, string $hash, string $how): string
{
    global $db;
    $db->exec('UPDATE `users` SET `userpass` = ? WHERE `userid` = ?', [$hash, $userid]);
    door_change_locks($userid);
    event_add($userid, 'Your password was changed ' . ['code' => 'with your recovery code', 'staff' => 'with a link from staff', 'mail' => 'with a link sent to your email'][$how]
        . ". Everybody else who was logged in as you has been put out. If it was not you, <a href='tickets.php'>tell staff</a>.");
    return door_code_make($userid);
}

/* ---- the recovery code ---- */

/** Use a code. [userid, the next code], or null when the name and the code do not belong together. */
function door_code_use(string $name, string $typed, string $new): ?array
{
    global $db;
    $hash = encode_password($new);                     // made first, whoever they are: it is the slow part
    $code = door_plain($typed);
    foreach (door_find($name) ?: [0] as $id) {
        $right = fn (string $lock = ''): bool => hash_equals((string)$db->value("SELECT `hash` FROM `v4_door_codes` WHERE `userid` = ?{$lock}", [$id], ''), door_print("{$id}:{$code}"));
        if (!$right() || $id === 0) {
            continue;
        }
        $next = $db->transaction(function () use ($db, $id, $hash, $right): ?string {
            $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]);
            return $right(' FOR UPDATE') ? door_password_set($id, $hash, 'code') : null;       // looked at again: two browsers may hold the same code
        });
        if ($next !== null) {
            return [$id, $next];
        }
    }
    return null;
}

/* ---- links ---- */

/** Make a link's key for an account; the one it had is over. In a transaction with the row in users locked. */
function door_link_make(int $userid, string $how, int $by = 0, int $ask = 0): string
{
    global $db;
    $key = bin2hex(random_bytes(24));
    $now = time();
    $db->exec('INSERT INTO `v4_door_links` (`userid`, `hash`, `how`, `by`, `ask`, `at`, `until`) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `hash` = VALUES(`hash`), `how` = VALUES(`how`), `by` = VALUES(`by`), `ask` = VALUES(`ask`), `at` = VALUES(`at`), `until` = VALUES(`until`)',
        [$userid, door_print($key), $how, $by, $ask, $now, $now + MCC_DOOR_LINK]);
    return $key;
}

/** What a link opens: its row with username and login_name, or null when it is used, old, or never was. */
function door_link_find(string $key): ?array
{
    global $db;
    $l = preg_match('/^[0-9a-f]{48}$/D', $key) !== 1 ? null : $db->row('SELECT `l`.*, `u`.`username`, `u`.`login_name` FROM `v4_door_links` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` WHERE `l`.`hash` = ? AND `l`.`until` > ?', [door_print($key), time()]);
    return $l === null || ((int)$l['by'] > 0 && door_may((int)$l['by'], (int)$l['userid']) !== '') ? null : $l;
}

/** Use a link. [userid, the next recovery code], or null when it is over. */
function door_link_use(string $key, string $new): ?array
{
    global $db;
    $hash = encode_password($new);
    $l = door_link_find($key);
    if ($l === null) {
        return null;
    }
    $id = (int)$l['userid'];
    return $db->transaction(function () use ($db, $id, $key, $hash, $l): ?array {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]);
        if ($db->exec('DELETE FROM `v4_door_links` WHERE `userid` = ? AND `hash` = ? AND `until` > ?', [$id, door_print($key), time()]) !== 1) {
            return null;
        }
        if ((int)$l['ask'] > 0) {
            $db->exec("UPDATE `v4_door_asks` SET `state` = 'used' WHERE `id` = ?", [(int)$l['ask']]);
        }
        return [$id, door_password_set($id, $hash, (string)$l['how'])];
    });
}

/* ---- by email ---- */

/** Whether the owner has turned the mail on, and the game knows where its links go. */
function door_mail_on(): bool
{
    global $set;
    return (string)($set['door_mail'] ?? '') === '1' && (string)($set['door_mail_url'] ?? '') !== '';
}

/** Where this game is, as the page being read now was asked for. Only for somebody trusted: a visitor chooses that address themselves. */
function door_here(): string
{
    $url = dirname(invite_link(''));
    return preg_match('#^https?://[A-Za-z0-9.-]+(?::\d+)?(?:/[\w./~-]*)?$#D', $url) === 1 ? $url : '';
}

/** Send one plain mail in the game's name. What the server said to the last one is kept for the switchboard. */
function door_mail_send(string $to, string $subject, string $text): bool
{
    global $set;
    if (!function_exists('mail') || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
        return false;
    }
    $plain = fn (string $s): string => trim((string)preg_replace('/[\x00-\x1F\x7F-\xFF"<>]+/', ' ', html_entity_decode($s, ENT_QUOTES, 'ISO-8859-1')));
    $game = $plain((string)$set['game_name']);
    $host = (string)preg_replace('/^www\./', '', (string)parse_url((string)$set['door_mail_url'], PHP_URL_HOST));
    $ok = @mail($to, "{$game}: {$subject}", $text, ['From' => "\"{$game}\" <noreply@{$host}>", 'Content-Type' => 'text/plain; charset=us-ascii', 'Auto-Submitted' => 'auto-generated']);
    setting_put('door_mail_last', ($ok ? 'sent:' : 'failed:') . time());
    return $ok;
}

/** Send a link to the address an account has. Nothing if it has had one in the last ten minutes, or staff have just given it one: a stranger asking must not end those. */
function door_mail_link(string $typed): void
{
    global $db, $set;
    $typed = trim($typed);
    $id = str_contains($typed, '@') ? (int)$db->value('SELECT `userid` FROM `users` WHERE `email` = ? AND `user_level` > 0 ORDER BY `laston` DESC LIMIT 1', [$typed], 0) : (door_find($typed)[0] ?? 0);
    $u = $id < 1 ? null : $db->row('SELECT `login_name`, `email` FROM `users` WHERE `userid` = ?', [$id]);
    if ($u === null || filter_var($u['email'], FILTER_VALIDATE_EMAIL) === false) {
        return;
    }
    $key = $db->transaction(function () use ($db, $id): ?string {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]);
        $now = time();
        $busy = $db->value("SELECT 1 FROM `v4_door_links` WHERE `userid` = ? AND `until` > ? AND (`how` = 'staff' OR `at` > ?)", [$id, $now, $now - 600]) !== null;
        return $busy ? null : door_link_make($id, 'mail');
    });
    if ($key !== null) {
        door_mail_send((string)$u['email'], 'a new password', "Somebody, we hope you, asked for a way back into your account.\n\nYou log in with the name: " . text_from_html((string)$u['login_name'])
            . "\n\nChoose a new password here, in the next half hour. It works once:\n{$set['door_mail_url']}/recover.php?k={$key}\n\nIf it was not you, do nothing. Your password is as it was, and nobody has seen your address.\n");
    }
}

/** Send the whole page now, let the visitor go, and then do something slow. How long it took is nobody's business. */
function door_send_then(string $html, callable $then): never
{
    ignore_user_abort(true);
    session_write_close();
    while (ob_get_level() > 0 && @ob_end_clean()) {
        // the page is in $html
    }
    @ini_set('zlib.output_compression', '0');
    if (function_exists('apache_setenv')) {
        @apache_setenv('no-gzip', '1');                // packed, the length would be wrong and the visitor would wait
    }
    header('Content-Length: ' . strlen($html));
    header('Connection: close');
    echo $html;
    flush();
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } elseif (function_exists('litespeed_finish_request')) {
        litespeed_finish_request();
    }
    try {
        $then();
    } catch (Throwable $e) {
        error_log('LMCodes door: ' . $e->getMessage());
    }
    exit;
}

/* ---- a word with the staff ---- */

/** Keep what somebody wrote. $told is field => text, $email what they signed up with, if they gave it. Returns the slip they come back with, or null when the desk is full. */
function door_ask(string $name, array $told, string $email): ?string
{
    global $db;
    $now = time();
    $db->run('DELETE FROM `v4_door_asks` WHERE `at` < ?', [$now - MCC_DOOR_KEEP]);
    if ((int)$db->value("SELECT COUNT(*) FROM `v4_door_asks` WHERE `state` = 'waiting'") >= MCC_DOOR_FULL) {
        return null;
    }
    $of = door_find($name)[0] ?? 0;
    $keep = [];
    foreach (MCC_DOOR_ASKS as $k => $_) {
        $keep[$k] = text_cut(text_clean((string)($told[$k] ?? ''), true), 600);
    }
    $slip = door_letters(MCC_DOOR_SLIP);
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $db->insert('v4_door_asks', ['slip' => door_print("slip:{$slip}"), 'name' => text_cut(text_clean($name), 60), 'userid' => $of, 'told' => json_encode($keep), 'mail' => door_mark('mail', $email),
        'mark' => accounts_device((string)(is_string($_COOKIE['mccdevice'] ?? null) ? $_COOKIE['mccdevice'] : '')), 'addr' => in_array($ip, MCC_ACCT_NOT_ADDRESSES, true) ? '' : door_mark('ip', mcc_address($ip)), 'at' => $now]);
    if ($of > 0 && staff_once("door:{$of}", 86400)) {
        event_add($of, "Somebody who says they are you cannot get in, and has written to staff. If that was not you, <a href='preferences.php?action=recover'>say so</a>.");
    }
    return $slip;
}

/** What was written on a slip, or null. */
function door_slip(string $typed): ?array
{
    global $db;
    $slip = door_plain($typed);
    return strlen($slip) !== MCC_DOOR_SLIP ? null : $db->row('SELECT * FROM `v4_door_asks` WHERE `slip` = ?', [door_print("slip:{$slip}")]);
}

/** Staff have said yes to this slip: make its link, now that somebody is there to use it. Null when there is nothing to open. */
function door_slip_open(array $ask): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $ask): ?string {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [(int)$ask['userid']]);
        $a = $db->row("SELECT * FROM `v4_door_asks` WHERE `id` = ? AND `state` = 'given' AND `decided` > ? FOR UPDATE", [(int)$ask['id'], time() - MCC_DOOR_GIVEN]);
        return $a === null || door_may((int)$a['by'], (int)$a['userid']) !== '' ? null : door_link_make((int)$a['userid'], 'staff', (int)$a['by'], (int)$a['id']);
    });
}

/**
 * Whoever is logged in to an account says that a request about it was not theirs. A yes already given is taken back, and staff
 * decide again. Only once for each request: somebody who has stolen the account could otherwise keep its owner out for ever.
 */
function door_deny(int $userid): bool
{
    global $db;
    return $db->transaction(function () use ($db, $userid): bool {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $asks = array_column($db->all("SELECT `id` FROM `v4_door_asks` WHERE `userid` = ? AND `state` IN ('waiting', 'given') AND `denied` = 0 FOR UPDATE", [$userid]), 'id');
        foreach ($asks as $id) {
            $db->exec("UPDATE `v4_door_asks` SET `state` = 'waiting', `by` = 0, `decided` = 0, `denied` = ? WHERE `id` = ?", [time(), $id]);
            $db->exec("DELETE FROM `v4_door_links` WHERE `userid` = ? AND `how` = 'staff' AND `ask` = ?", [$userid, $id]);
        }
        return $asks !== [];
    });
}

/* ---- the staff's side ---- */

/**
 * Why this member of staff may not let somebody into an account, or ''. Always from the database, and for any member of staff,
 * not only the one logged in: it is asked again when the link is opened.
 */
function door_may(int $by, int $target): string
{
    global $db;
    $mine = staff_permissions($by);
    if (!isset($mine['manage_users'])) {
        return 'Your role does not cover that.';
    }
    if ((int)$db->value('SELECT `user_level` FROM `users` WHERE `userid` = ?', [$target], 0) < 1) {
        return 'There is no such player.';
    }
    if (cast_is($target)) {
        return 'That is a character played by an AI. Nobody can be let into it.';
    }
    if ($target === 1) {
        return 'That is the owner\'s account. Nobody can be let into it from here.';
    }
    if ($target === $by) {
        return 'That is your own account. Change the password in your preferences.';
    }
    $place = staff_place($target);
    return isset($mine['administrator']) || $place === 0 || ($place < staff_place($by) && !array_diff_key(staff_permissions($target), $mine)) ? '' : 'That account stands level with you or higher. Somebody above them has to answer this.';
}

/** Whether what somebody wrote was sent from a device this member of staff plays on. Somebody else should answer that one. */
function door_own_device(array $ask, int $by): bool
{
    global $db;
    return (string)$ask['mark'] !== '' && $db->value('SELECT 1 FROM `v4_marks` WHERE `mark` = ? AND `userid` = ?', [(string)$ask['mark'], $by]) !== null;
}

/**
 * Say yes to a request: it is $target's account. The slip then opens it; with $link the key of a link to pass on is made as well.
 * Returns ['why' => ''] or why not, and 'key'.
 */
function door_give(int $ask, int $target, bool $link): array
{
    global $db, $userid;
    $by = (int)$userid;
    $key = '';
    $why = $db->transaction(function () use ($db, $ask, $target, $link, $by, &$key): string {
        $key = '';
        $name = $db->value('SELECT `username` FROM `users` WHERE `userid` = ? FOR UPDATE', [$target]);
        $a = $db->row('SELECT * FROM `v4_door_asks` WHERE `id` = ? FOR UPDATE', [$ask]);
        if ($a === null || $a['state'] !== 'waiting') {
            return 'Somebody has answered that one already.';
        }
        if (($no = door_may($by, $target)) !== '') {
            return $no;
        }
        if (door_own_device($a, $by) && !check_access('administrator')) {
            return 'That was sent from a device you play on yourself. Somebody else has to answer it.';
        }
        $db->exec("UPDATE `v4_door_asks` SET `state` = 'given', `denied` = IF(`userid` = ?, `denied`, 0), `userid` = ?, `by` = ?, `decided` = ? WHERE `id` = ?", [$target, $target, $by, time(), $ask]);
        $key = $link ? door_link_make($target, 'staff', $by, $ask) : '';
        event_add($target, 'Staff have said yes to somebody who says they are you: they can choose a new password for your account. '
            . ((int)$a['denied'] > 0 && (int)$a['userid'] === $target ? "If that is wrong, <a href='tickets.php'>tell staff</a> now." : "If that was not you, <a href='preferences.php?action=recover'>say so</a> and it is taken back."));
        staff_log(($link ? 'Made a one-time password link for ' : 'Let back in with a new password: ') . text_from_html((string)$name) . " [{$target}], request #{$ask}");
        staff_worked('case', "door:{$ask}");
        return '';
    });
    return ['why' => $why, 'key' => $key];
}

/** Say no, in words the person reads on their slip. '' or why not. */
function door_refuse(int $ask, string $say): string
{
    global $db, $userid;
    $say = text_cut(text_clean($say), 300);
    if ($say === '') {
        return 'Tell them why, or what would help. They read it on their slip.';
    }
    return $db->transaction(function () use ($db, $userid, $ask, $say): string {
        if ($db->exec("UPDATE `v4_door_asks` SET `state` = 'refused', `by` = ?, `decided` = ?, `say` = ? WHERE `id` = ? AND `state` = 'waiting'", [(int)$userid, time(), $say, $ask]) !== 1) {
            return 'Somebody has answered that one already.';
        }
        staff_log("Refused to let somebody in, request #{$ask}: {$say}");
        staff_worked('case', "door:{$ask}");
        return '';
    });
}

/**
 * What the game knows about an account, to hold against what was written: 'facts' => question => [words, how private
 * that is], and 'signs' => [[good, bad or '', words], ...].
 */
function door_compare(array $ask, int $target): array
{
    global $db;
    $u = $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`money`, `u`.`bankmoney`, `u`.`cybermoney`, `u`.`crystals`, `u`.`laston`, `u`.`signedup`, `u`.`gender`, `u`.`email`, `u`.`lastip`, `u`.`lastip_login`, `u`.`lastip_signup`, `u`.`door_no`,
        `g`.`gangNAME`, `j`.`jNAME`, `h`.`hNAME`, `c`.`cityname`, `w`.`username` AS `spouse` FROM `users` AS `u` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0 LEFT JOIN `jobs` AS `j` ON `j`.`jID` = `u`.`job` LEFT JOIN `houses` AS `h` ON `h`.`hWILL` = `u`.`maxwill`
        LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` LEFT JOIN `v3_spouses` AS `s` ON `s`.`userid` = `u`.`userid` LEFT JOIN `users` AS `w` ON `w`.`userid` = `s`.`spouse` WHERE `u`.`userid` = ?', [$target]);
    $did = [];
    foreach (ledger_lines(['userid' => $target], 40) as $l) {
        $did[ledger_label((string)$l['page'])] ??= (int)$l['at'];
        if (count($did) > 5) {
            break;
        }
    }
    $purse = fn (int $n, string $none): string => $n < 0 ? $none : money_formatter($n);
    $list = fn (array $of): string => implode('<br />', array_filter($of));
    $facts = [
        'came' => [date('j F Y', (int)$u['signedup']), 'Anybody can read this on the profile'],
        'last' => [((int)$u['laston'] > 0 ? 'Last here ' . date('j F, H:i', (int)$u['laston']) : 'Never played') . ($did ? '<br />' . implode('<br />', array_map(fn (string $w, int $at): string => e($w) . ', ' . talk_when($at), array_keys($did), $did)) : ''), 'Only they would know'],
        'money' => [$list([$purse((int)$u['money'], '') . ' in the pocket', 'Bank: ' . $purse((int)$u['bankmoney'], 'no account'), 'Cyber Bank: ' . $purse((int)$u['cybermoney'], 'no account'), number_format((int)$u['crystals']) . ' gold']), 'Only they would know'],
        'more' => [$list(['Level ' . number_format((int)$u['level']), $u['jNAME'] !== null ? 'Job: ' . staff_text($u['jNAME']) : 'No job', $u['hNAME'] !== null ? 'House: ' . staff_text($u['hNAME']) : '', $u['gangNAME'] !== null ? 'Gang: ' . staff_text($u['gangNAME']) : 'No gang',
            $u['spouse'] !== null ? 'Married to ' . staff_text($u['spouse']) : '', $u['cityname'] !== null ? 'In ' . staff_text($u['cityname']) : '']), 'Level and gang are on the profile'],
    ];
    $signs = [];
    if ((string)$ask['mail'] === '') {
        $signs[] = ['', 'They gave no email address to check.'];
    } else {
        $signs[] = hash_equals((string)$ask['mail'], door_mark('mail', (string)$u['email'])) ? ['good', 'The email address they gave is the one on the account.'] : ['bad', 'The email address they gave is not the one on the account.'];
    }
    $on = (string)$ask['mark'] === '' ? [] : $db->all('SELECT `m`.`userid`, `u`.`username` FROM `v4_marks` AS `m` INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` WHERE `m`.`mark` = ? ORDER BY `m`.`last_at` DESC LIMIT 6', [(string)$ask['mark']]);
    if (in_array($target, array_map('intval', array_column($on, 'userid')), true)) {
        $signs[] = ['good', 'It was sent from a device this account has been played on.'];
    } else {
        $signs[] = ['', 'It was sent from a device this account has not been played on, or has not lately.'];
    }
    $others = array_filter($on, fn (array $r): bool => (int)$r['userid'] !== $target);
    if ($others) {
        $signs[] = ['bad', 'That device plays as ' . implode(', ', array_map(fn (array $r): string => staff_who($r['userid'], $r['username']), $others)) . '.'];
    }
    if ((string)$ask['addr'] !== '') {
        $same = in_array((string)$ask['addr'], array_map(fn (string $c): string => door_mark('ip', mcc_address((string)$u[$c])), ['lastip', 'lastip_login', 'lastip_signup']), true);
        $signs[] = $same ? ['good', 'It was sent from an address this account has played from.'] : ['', 'It was sent from an address this account has not used lately.'];
    }
    if ((int)$u['laston'] > (int)$ask['at']) {
        $signs[] = ['bad', 'The account has been played since this was sent, ' . talk_when((int)$u['laston']) . '. Somebody can get in.'];
    } elseif ((int)$u['laston'] > (int)$ask['at'] - 86400) {
        $signs[] = ['', 'The account was played in the day before this was sent.'];
    }
    if ((int)$ask['denied'] > 0) {
        $signs[] = ['bad', 'Somebody logged in to the account says this was not them, ' . talk_when((int)$ask['denied']) . '.'];
    }
    $before = (int)$db->value("SELECT COUNT(*) FROM `v4_door_asks` WHERE `userid` = ? AND `id` <> ? AND `state` = 'refused'", [$target, (int)$ask['id']]);
    if ($before > 0) {
        $signs[] = ['bad', $before === 1 ? 'Another request for this account was refused this month.' : "{$before} other requests for this account were refused this month."];
    }
    $not = $db->value('SELECT MAX(`denied`) FROM `v4_door_asks` WHERE `userid` = ? AND `id` <> ?', [$target, (int)$ask['id']]);
    if ((int)$not > 0) {
        $signs[] = ['bad', 'Somebody logged in to the account said that another request was not them, ' . talk_when((int)$not) . '.'];
    }
    return ['facts' => $facts, 'signs' => $signs, 'user' => $u];
}

/** Accounts whose names are near what somebody typed, when nobody is called exactly that. */
function door_near(string $typed): array
{
    global $db;
    $bare = (string)preg_replace('/[^a-z0-9]/i', '', $typed);
    return strlen($bare) < 3 ? [] : $db->all('SELECT `userid`, `username`, `level`, `laston` FROM `users` WHERE `user_level` > 0' . cast_not_sql('`userid`') . ' AND (`username` LIKE ? OR `login_name` LIKE ? OR SOUNDEX(`username`) = SOUNDEX(?)) ORDER BY `laston` DESC LIMIT 6', [substr($bare, 0, 4) . '%', substr($bare, 0, 4) . '%', $bare]);
}

/** Each waiting request as a case for the staff desk (engine/mods/StaffDesk.php). */
function door_cases(int $limit): array
{
    global $db;
    $out = [];
    foreach ($db->all("SELECT `a`.*, `u`.`username` FROM `v4_door_asks` AS `a` LEFT JOIN `users` AS `u` ON `u`.`userid` = `a`.`userid` WHERE `a`.`state` = 'waiting' ORDER BY `a`.`at` LIMIT {$limit}") as $a) {
        $told = json_decode((string)$a['told'], true) ?: [];
        $said = implode(' ', array_filter([$told['last'] ?? '', $told['more'] ?? '']));
        $out[] = ['kind' => 'door', 'ref' => (int)$a['id'], 'tab' => 'Locked out', 'at' => (int)$a['at'], 'face' => (int)$a['userid'], 'from' => '',
            'head' => $a['username'] !== null ? 'Somebody says they are ' . staff_text($a['username']) : 'Somebody cannot get in as &ldquo;' . text_show($a['name']) . '&rdquo;',
            'text' => ($a['username'] === null ? 'Nobody here has that name. ' : '') . ($said !== '' ? '&ldquo;' . text_show(text_cut($said, 240)) . '&rdquo;' : 'They wrote nothing the game could be asked about.'),
            'stamp' => (int)$a['denied'] > 0 ? 'Denied' : '', 'hidden' => [], 'acts' => [], 'links' => ["staff_door.php?id={$a['id']}" => 'Compare and decide']];
    }
    return $out;
}

/** Turn the mail on (the owner only) or off (any administrator), from the switchboard. Returns [whether it changed, what to say]. A test goes to the owner, because only an inbox can say that a server sends mail. */
function door_mail_lever(bool $on): array
{
    global $db, $userid;
    if (!$on) {
        return [staff_settings(['door_mail' => ''], 'Switchboard: password links by email are off', 'switch', false), 'Password links by email are off.'];
    }
    if ((int)$userid !== 1) {
        return [false, 'Only the owner can turn that on: the links would lead wherever it was turned on from.'];
    }
    $url = door_here();
    if (!function_exists('mail') || $url === '') {
        return [false, 'This server cannot send mail: PHP has no mail() here.'];
    }
    if (!staff_settings(['door_mail' => '1', 'door_mail_url' => $url], 'Switchboard: password links by email are on', 'switch', false)) {
        return [false, 'It is already on.'];
    }
    $to = (string)$db->value('SELECT `email` FROM `users` WHERE `userid` = ?', [(int)$userid], '');
    $sent = door_mail_send($to, 'this is a test', "The mail works. Players who forget their password can now be sent a link.\n\nThe links lead to {$url}/recover.php\n");
    return [true, $sent ? 'Password links by email are on. A test is on its way to your own address: if it has not come in ten minutes, the server does not really send mail, so turn this off.'
        : 'It is on, but the test to your own address was refused by the server. Players would wait for a mail that never comes. Turn it off, or ask your host how PHP sends mail.'];
}

/** The lever's line on the switchboard. */
function door_mail_words(): string
{
    global $set;
    [$how, $at] = explode(':', (string)($set['door_mail_last'] ?? '')) + ['', '0'];
    return door_mail_on() ? 'On. ' . ($how === 'failed' ? 'The server refused the last one, ' : 'The last one was sent ') . notify_ago((int)$at) . ((int)$at > time() - 60 ? '' : ' ago') : 'Off until the owner turns it on. They are sent a test, because not every host sends mail';
}

/** When an account is deleted. */
function door_forget(int $userid): void
{
    global $db;
    foreach (['v4_door_codes', 'v4_door_links', 'v4_door_asks'] as $t) {
        $db->run("DELETE FROM `{$t}` WHERE `userid` = ?", [$userid]);
    }
}

/* ---- how it looks ---- */

/** The night porter's key board: eleven keys and a bare hook. */
function door_board_svg(): string
{
    $o = "<svg class='dr-board' viewBox='0 0 360 118' aria-hidden='true'><path class='wd' d='M0 4h360v106H0z'/><path class='gr' d='M0 28h360M0 61h360M0 92h360'/><path class='rl' d='M8 12h344v5H8zM8 63h344v5H8z'/>";
    for ($i = 0; $i < 12; $i++) {
        $x = 36 + 58 * ($i % 6);
        $y = $i < 6 ? 17 : 68;
        $o .= "<path class='hk' d='M{$x} {$y}v5a3 3 0 006 0'/>";
        if ($i === 8) {
            $o .= "<path class='no' d='M" . ($x - 3) . ' ' . ($y + 8) . "h12v6l3 5v17h-18v-17l3-5zM" . ($x + 16) . ' ' . ($y + 10) . "v24'/>";
            continue;
        }
        $t = ($i * 37 % 9) - 4;
        $o .= "<g transform='rotate({$t} " . ($x + 3) . " {$y})'><path class='ky' d='M" . ($x + 3) . ' ' . ($y + 6) . "a5 5 0 110 10 5 5 0 010-10zm0 3a2 2 0 100 4 2 2 0 000-4z'/><path class='ky' d='M" . ($x + 2) . ' ' . ($y + 15) . "h2.500v20h-2.500zM" . ($x + 4) . ' ' . ($y + 28) . "h4v2.500h-4zM" . ($x + 4) . ' ' . ($y + 32)
            . "h3v2.500h-3z'/><path class='tg' d='M" . ($x + 9) . ' ' . ($y + 9) . "l12 3-3 14-12-3z'/></g>";
    }
    return $o . '</svg>';
}

/** The small picture beside each way in. */
function door_way_svg(string $way): string
{
    return "<svg viewBox='0 0 64 64' width='56' height='56' aria-hidden='true'>" . match ($way) {
        'code' => "<path class='pp' d='M8 14l34-6 12 16-4 28-34 5z'/><path class='ln' d='M18 28l26-4M19 36l24-4M20 44l14-2'/><circle class='hl' cx='43' cy='18' r='3'/><path class='st' d='M43 18C50 6 58 8 60 2'/>",
        'mail' => "<path class='pp' d='M6 16h52v34H6z'/><path class='ln' d='M6 16l26 20 26-20M6 50l19-19M58 50L39 31'/><circle class='sl' cx='32' cy='38' r='7'/>",
        default => "<path class='wd' d='M4 50h56v8H4z'/><path class='br' d='M12 46a20 20 0 0140 0z'/><path class='br' d='M10 46h44v4H10zM30 20h4v7h-4z'/><circle class='br' cx='32' cy='18' r='4'/><path class='ln' d='M20 42a13 13 0 018-10'/>",
    } . '</svg>';
}

/** A code or slip on a luggage label, big enough to copy down. */
function door_tag(string $code, string $under): string
{
    return "<div class='dr-tag'><i aria-hidden='true'></i><strong>" . door_dashed($code) . "</strong><span>{$under}</span></div>";
}
