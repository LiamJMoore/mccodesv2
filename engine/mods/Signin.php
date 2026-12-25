<?php
declare(strict_types=1);

/**
 * Coming in from the street: the frame around the login and register pages, the picture code, and opening an account.
 */

/** Characters a picture code is made of. None that look alike (0 O, 1 l I). */
const MCC_CAPTCHA_CHARS = '23456789abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
const MCC_CAPTCHA_LENGTH = 6;
/** What a new player starts with, and what a promo code adds. Bringing a friend pays nothing here: see engine/mods/Invites.php. */
const MCC_START_MONEY = 100;
const MCC_PROMO_MONEY = 100;

/** The look of every door, after the page's own sheets. */
function auth_css(): string
{
    return "<link href='" . ui_file('css/front.css') . "' rel='stylesheet' />\n";
}

/** The living city behind the front door (js/scene.js), under the sky the first city has now. Without it the drawn skyline stays. */
function auth_scene(): string
{
    global $set;
    $w = weather_at(1);
    $name = html_entity_decode((string)$set['game_name'], ENT_QUOTES, 'ISO-8859-1');
    return "<canvas id='scene' aria-hidden='true' data-name='" . e($name) . "' data-sky='" . e((string)$w['as']) . "' data-dark='" . ((happening_now()['key'] ?? '') === 'blackout' ? 1 : 0) . "'></canvas>\n"
        . "<script src='" . ui_file('js/scene.js') . "' defer></script>\n";
}

/** The top of a page shown to somebody who is not logged in. $intro is HTML for the top of the card. */
function auth_page_head(string $title, string $intro, string $scripts = ''): string
{
    global $set;
    $game = e($set['game_name']);
    $sky = html_entity_decode(art_city_url(1));
    return "<!DOCTYPE html>\n<html lang='en'>\n<head>\n<title>{$game}: " . e($title) . "</title>\n<meta charset='iso-8859-1' />\n"
        . "<meta name='viewport' content='width=device-width, initial-scale=1' />\n" . ui_css() . auth_css() . $scripts
        . "<meta name='theme-color' content='#101013' />\n<link rel='icon' href='images/app-icon.svg' type='image/svg+xml' />\n</head>\n"
        . "<body class='mc26 auth' style=\"background-image:url('{$sky}')\">\n" . auth_scene() . "<div class='auth-wrap'>\n"
        . "<section class='auth-hero'><div class='brand'><span class='brand-mark'>" . look_mark() . "</span><span class='brand-name'>{$game}</span></div></section>\n"
        . "<section class='auth-card'>\n{$intro}";
}

function auth_page_foot(): string
{
    return "</section>\n</div>\n</body>\n</html>";
}

/** A whole page with one message on it, and the way back. $html is HTML. */
function auth_page_stop(string $title, string $html, string $href = 'login.php', string $link = 'Back to the door'): never
{
    echo auth_page_head($title, '<h1>' . e($title) . '</h1>') . "<p role='alert'>{$html}</p><p><a class='btn' href='" . e($href) . "'>{$link}</a></p>" . auth_page_foot();
    exit;
}

/** The door opens: from here this session is that player's. Call it only when the password has been proved, or the account just made. $door is users.door_no as it was when the password was looked at. */
function auth_sign_in(int $userid, ?int $door = null): void
{
    global $db, $set;
    if (schema_behind()) {
        schema_upgrade();                    // the form they sent may be from before an update, and nobody else through the door since
    }
    session_regenerate_id(true);
    $_SESSION['loggedin'] = 1;
    $_SESSION['userid'] = $userid;
    $me = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$userid]);
    $_SESSION['door_no'] = $door ?? (int)($me['door_no'] ?? 0);         // a new password ends the logins with an older number (engine/mods/Door.php)
    unset($_SESSION['first_hour'], $_SESSION['door_told']);                 // the last player's place in the guide, on a shared phone
    if (isset($me['door_no'])) {
        backstage(fn () => door_remind($userid, (int)$me['signedup']));       // here, so that the page they land on is not slower for it
    }
    $ip = (string)$_SERVER['REMOTE_ADDR'];
    $db->run('UPDATE `users` SET `lastip_login` = ?, `lasthome_login` = ?, `last_login` = ? WHERE `userid` = ?', [$ip, accounts_home($ip), (int)$_SERVER['REQUEST_TIME'], $userid]);
    if ($set['validate_period'] == 'login' && $set['validate_on']) {
        $db->run('UPDATE `users` SET `verified` = 0 WHERE `userid` = ?', [$userid]);
    }
}

/** Whether staff have banned the address this visitor comes from. */
function auth_ip_banned(): bool
{
    $ip = str_replace(['/', '\\', "\0"], '', (string)($_SERVER['REMOTE_ADDR'] ?? ''));
    return $ip !== '' && file_exists(dirname(__DIR__, 2) . '/ipbans/' . $ip);
}

/** Make a new picture code; captcha_verify.php draws it. */
function captcha_new(): void
{
    $code = '';
    for ($i = 0; $i < MCC_CAPTCHA_LENGTH; $i++) {
        $code .= MCC_CAPTCHA_CHARS[random_int(0, strlen(MCC_CAPTCHA_CHARS) - 1)];
    }
    $_SESSION['captcha'] = $code;
}

/** Whether what was typed matches the picture. The code is used up either way, so each picture is one try. */
function captcha_ok(string $typed): bool
{
    $code = $_SESSION['captcha'] ?? '';
    unset($_SESSION['captcha']);
    return is_string($code) && $code !== '' && hash_equals($code, trim($typed));
}

/**
 * What a name is made of: letters, digits, underscores, and one plain space between words. A tab or a new line is drawn as a space,
 * so a name holding one would look like somebody else's.
 */
const MCC_NAME_RULE = '/^[a-z0-9_]+(?: [a-z0-9_]+)*\z/i';

/** Why a name cannot be used, or '' when it can. */
function account_name_problem(string $name): string
{
    if (strlen($name) < 3 || strlen($name) > 31) {
        return 'A name is 3 to 31 characters long.';
    }
    if (!preg_match(MCC_NAME_RULE, $name)) {
        return 'A name holds letters, numbers, underscores and single spaces.';
    }
    return cast_name_wrong($name) ?: staff_name_taken($name);          // nor as one of the Twelve (engine/mods/Cast.php), and nobody signs up as "Adm1n" (engine/mods/StaffRanks.php)
}

/**
 * Open an account. Returns the new player's id, or a sentence saying why not.
 * An empty $email is nobody's: only the Twelve come without one (engine/mods/Cast.php), and register.php asks everybody else.
 * The checks for a name or email already in use and the new row happen under one lock: without it, two forms sent
 * together both found the name free and the game had two players called the same.
 */
function account_create(string $name, string $password, string $email, string $gender, int $money, int $referrer = 0): int|string
{
    global $db;
    $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 255);
    $hash = encode_password($password);
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_register', '_', LEFT(MD5(DATABASE()), 16)), 10)") !== 1) {
        return 'The desk is busy. Try again in a moment.';
    }
    try {
        if ($db->value('SELECT `userid` FROM `users` WHERE `username` = ? OR `login_name` = ? LIMIT 1', [$name, $name]) !== null) {
            return 'Username already in use. Choose another.';
        }
        if ($email !== '' && $db->value('SELECT `userid` FROM `users` WHERE `email` = ? LIMIT 1', [$email]) !== null) {
            return 'E-Mail already in use. Choose another.';
        }
        $ref_ip = '';
        if (cast_is($referrer)) {
            $referrer = 0;                                                // a machine brings nobody
        }
        if ($referrer > 0) {
            $ref_ip = $db->value('SELECT `lastip` FROM `users` WHERE `userid` = ? AND `user_level` > 0', [$referrer]);
            $referrer = $ref_ip === null ? 0 : $referrer;                 // nobody by that number: the account is opened all the same
        }
        return $db->transaction(function () use ($db, $name, $hash, $email, $gender, $money, $referrer, $ref_ip, $ip): int {
            $id = $db->insert('users', ['username' => $name, 'login_name' => $name, 'userpass' => $hash, 'level' => 1, 'money' => $money, 'crystals' => 0,
                'donatordays' => 0, 'user_level' => 1, 'energy' => 12, 'maxenergy' => 12, 'will' => 100, 'maxwill' => 100, 'brave' => 5, 'maxbrave' => 5,
                'hp' => 100, 'maxhp' => 100, 'location' => 1, 'gender' => $gender, 'signedup' => time(), 'email' => $email, 'bankmoney' => -1,
                'lastip' => $ip, 'lasthome' => accounts_home($ip), 'lastip_signup' => $ip, 'pass_salt' => generate_pass_salt()]);
            $db->insert('userstats', ['userid' => $id, 'strength' => 10, 'agility' => 10, 'guard' => 10, 'labour' => 10, 'IQ' => 10]);
            if ($referrer > 0) {
                event_add($referrer, "<a href='viewuser.php?u={$id}'>" . e($name) . "</a> has got off the train, because of you. <a href='invite.php'>Show them round</a>.");
                invite_begin($id, $referrer, time());
                $db->run('INSERT INTO `referals` VALUES (NULL, ?, ?, ?, ?, ?)', [$referrer, $id, time(), substr($ref_ip, 0, 15), substr($ip, 0, 15)]);
            }
            return $id;
        });
    } finally {
        $db->run("SELECT RELEASE_LOCK(CONCAT('mcc_register', '_', LEFT(MD5(DATABASE()), 16)))");
    }
}
