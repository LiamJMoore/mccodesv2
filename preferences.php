<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/**
 * A player's own account: name, password, email, gender, picture, forum profile.
 * The password and the email are the keys to the account, so changing either asks for the current password.
 */
global $db, $h, $ir, $userid;
require_once('globals.php');

const MCC_PICTURE_MAX  = 1048576;

$at   = in_str('action', 20, '', $_GET);
$page = preg_replace('/2$/', '', $at);
match ($page) {
    'sexchange' => sex_change(),
    'passchange' => pass_change(),
    'emailchange' => email_change(),
    'namechange' => name_change(),
    'picchange' => pic_change(),
    'forumchange' => forum_change(),
    'recover' => recovery(),
    default => prefs_home(),
};

/** The heading and the tabs every part of this page has. */
function prefs_head(string $title, string $lede, string $on): string
{
    $out = "<h3>Preferences</h3><nav class='tabs prefs'>";
    foreach (['' => 'Your account', 'namechange' => 'Name', 'passchange' => 'Password', 'recover' => 'Getting back in', 'emailchange' => 'Email', 'picchange' => 'Picture', 'forumchange' => 'Forum profile', 'sexchange' => 'Gender'] as $action => $words) {
        $out .= "<a href='preferences.php" . ($action !== '' ? "?action={$action}" : '') . "'" . ($action === $on ? " class='on' aria-current='page'" : '') . ">{$words}</a>";
    }
    return $out . "<a href='app.php'>This phone</a></nav>" . ($title !== '' ? "<h4>{$title}</h4>" : '') . ($lede !== '' ? "<p class='quiet'>{$lede}</p>" : '');
}

/** The player's own row, fresh: $ir was read before the change this page has just made. */
function prefs_me(): array
{
    global $db, $userid;
    return $db->row('SELECT `username`, `login_name`, `email`, `gender`, `display_pic`, `forums_avatar`, `forums_signature`, `userpass`, `pass_salt` FROM `users` WHERE `userid` = ?', [(int)$userid]);
}

/** Whether the password typed in this field is the player's. */
function prefs_password_right(string $field, array $me): bool
{
    $typed = is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
    // v2 stripped backslashes before storing, so an old password holding one matches without it
    return $typed !== '' && (verify_user_password($typed, (string)$me['pass_salt'], (string)$me['userpass']) || verify_user_password(stripslashes($typed), (string)$me['pass_salt'], (string)$me['userpass']));
}

/** An email address with the middle hidden, for a screen somebody else may see. */
function prefs_email(string $email): string
{
    [$name, $host] = explode('@', $email, 2) + ['', ''];
    return e(substr($name, 0, 2)) . '&bull;&bull;&bull;@' . e($host);
}

function prefs_home(): void
{
    $me   = prefs_me();
    $pic  = safe_url($me['display_pic']);
    $rows = [
        ['Name', staff_text($me['username']), 'namechange'], ['Password', 'Hidden', 'passchange'], ['Recovery code', ($made = door_code_since((int)$GLOBALS['userid'])) > 0 ? 'Made ' . date('j F Y', $made) : 'None yet', 'recover'], ['Email', prefs_email($me['email']), 'emailchange'],
        ['Picture', $pic !== '' ? "<img class='prefs-pic' src='{$pic}' alt='Your picture' width='56' height='56' />" : 'None', 'picchange'],
        ['Forum profile', $me['forums_signature'] !== '' || $me['forums_avatar'] !== '' ? 'Set' : 'Not set', 'forumchange'], ['Gender', e($me['gender']), 'sexchange'],
    ];
    $limit = spend_limit((int)$GLOBALS['userid']);
    echo prefs_head('', '', '') . "<dl class='prefs-list'><div><dt>Spending</dt><dd>" . ($limit['own'] ? 'At most ' . store_price($limit['pence']) . ' a month' : 'No limit of your own') . "</dd><dd><a class='btn ghost' href='purchases.php#limit'>Change<span class='sr'> spending limit</span></a></dd></div>";
    foreach ($rows as [$what, $now, $action]) {
        echo "<div><dt>{$what}</dt><dd>{$now}</dd><dd><a class='btn ghost' href='preferences.php?action={$action}'>Change<span class='sr'> " . strtolower($what) . '</span></a></dd></div>';
    }
    echo '</dl>';
}

function sex_change(): void
{
    global $db, $userid;
    $said = '';
    if (staff_sent('prefs_sexchange', $said)) {
        // the form says which to become, so a form sent twice does not change back
        $to = in_choice('to', ['Male', 'Female'], '', $_POST);
        if ($to !== '') {
            $db->exec('UPDATE `users` SET `gender` = ? WHERE `userid` = ?', [$to, (int)$userid]);
            $said = staff_done("Success, you are now {$to}.");
        }
    }
    $now = prefs_me()['gender'];
    $to  = $now === 'Male' ? 'Female' : 'Male';
    echo prefs_head("You are {$now}", 'It shows on your profile. You can change it back whenever you like.', 'sexchange') . $said . staff_form('preferences.php?action=sexchange2', 'prefs_sexchange', '', "Become {$to}", ['to' => $to]);
}

function pass_change(): void
{
    global $db, $userid;
    $said = '';
    $tag  = '';
    if (staff_sent('prefs_passchange', $said)) {
        $me  = prefs_me();
        $new = is_string($_POST['newpw'] ?? null) ? $_POST['newpw'] : '';
        if (!prefs_password_right('oldpw', $me)) {
            $said = staff_error('The current password you entered was wrong.');
        } elseif ($new !== ($_POST['newpw2'] ?? null)) {
            $said = staff_error('The new passwords you entered did not match.');
        } elseif (strlen($new) < MCC_PASSWORD_MIN || strlen($new) > MCC_PASSWORD_MAX) {
            $said = staff_error('Your new password must be ' . MCC_PASSWORD_MIN . ' to ' . MCC_PASSWORD_MAX . ' characters.');
        } elseif (($why = door_password_problem($new, $new)) !== '') {
            $said = staff_error($why);
        } else {
            // only while the old password is still the one that was checked
            $hash = encode_password($new, $me['pass_salt']);
            [$no, $code] = $db->transaction(function () use ($db, $userid, $hash, $me): array {
                if ($db->exec('UPDATE `users` SET `userpass` = ? WHERE `userid` = ? AND `userpass` = ?', [$hash, (int)$userid, $me['userpass']]) !== 1) {
                    return [-1, ''];
                }
                // whoever knew the old password could have made the code there was, so that goes with it
                return [door_change_locks((int)$userid), door_code_since((int)$userid) > 0 ? door_code_make((int)$userid) : ''];
            });
            if ($no < 0) {
                $said = staff_error('It was changed somewhere else a moment ago. Nothing more was done.');
            } else {
                session_regenerate_id(true);
                $_SESSION['door_no'] = $no;
                $said = staff_done('Password changed. Use the new one next time you log in. Anywhere else you were logged in, you have been logged out. Any API keys have stopped working, and notifications are off until you turn them on again under This phone.');
                $tag = $code === '' ? '' : door_tag($code, 'Your new recovery code') . "<p class='dr-keep'><b>Write it on paper now.</b> The code you had went with the old password, and this one is shown only here.</p>";
            }
        }
    }
    $form = staff_field('Current password', 'oldpw', '', 'password') . staff_field('New password', 'newpw', '', 'password', 'At least ' . MCC_PASSWORD_MIN . ' characters') . staff_field('New password again', 'newpw2', '', 'password');
    echo prefs_head('Change your password', '', 'passchange') . $said . $tag . staff_form('preferences.php?action=passchange2', 'prefs_passchange', prefs_current($form), 'Change it');
}

/** The recovery code, and what somebody has written to staff in this player's name. */
function recovery(): void
{
    global $db, $userid;
    $said = '';
    $tag  = '';
    if (staff_sent('prefs_recover', $said)) {
        if (isset($_POST['deny'])) {
            $said = door_deny((int)$userid) ? staff_done('Staff will see that it was not you. If they had said yes, it is taken back.') : staff_error('There is nothing waiting for an answer.');
        } elseif (!prefs_password_right('oldpw', prefs_me())) {
            $said = staff_error('The current password you entered was wrong.');
        } else {
            $code = $db->transaction(function () use ($db, $userid): string {
                $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [(int)$userid]);
                event_add((int)$userid, "A new recovery code was made for your account. If it was not you, <a href='preferences.php?action=passchange'>change your password</a>: that ends the code too.");
                return door_code_make((int)$userid);
            });
            $tag = door_tag($code, 'Your recovery code') . "<p class='dr-keep'><b>Write it on paper now.</b> The game keeps only a fingerprint of it, so it cannot be shown again. Whoever holds it and knows your name can get in.</p>";
        }
    }
    $made = door_code_since((int)$userid);
    echo prefs_head('If you forget your password', 'A recovery code lets you choose a new password without the old one. It works once, and you are given the next one there and then.', 'recover') . $said;
    foreach ($db->all("SELECT `at`, `state`, `denied` FROM `v4_door_asks` WHERE `userid` = ? AND (`state` = 'waiting' OR (`state` = 'given' AND `decided` > ?)) ORDER BY `denied` = 0 DESC, `state` = 'given' DESC, `at` DESC LIMIT 1", [(int)$userid, time() - MCC_DOOR_GIVEN]) as $a) {
        echo "<section class='dr-was'><h4>Somebody has asked to be let in as you</h4><p>They wrote to staff " . talk_when((int)$a['at']) . '. ' . ((int)$a['denied'] > 0 ? 'You have said that it was not you, and staff can see that.' . ($a['state'] === 'given' ? " They have said yes all the same. If that is wrong, <a href='tickets.php'>tell them</a> now." : '') . '</p>' : ($a['state'] === 'given' ? '<b>Staff have said yes.</b> They can choose a new password and put you out. If it was not you, say so now and it is taken back.</p>' : 'Nothing happens until staff have compared what they wrote with what the game knows.</p>')
            . staff_button('preferences.php?action=recover', 'prefs_recover', 'That was not me', ['deny' => 1], '', $token = request_csrf_code('prefs_recover'))) . '</section>';
    }
    echo $tag !== '' ? $tag : '<p>' . ($made > 0 ? 'You made one on <b>' . date('j F Y', $made) . '</b>. If you have lost it, make another: the old one stops working.' : '<b>You have none yet.</b> It takes a minute, a pen and a bit of paper.') . '</p>'
        . staff_form('preferences.php?action=recover', 'prefs_recover', prefs_current(staff_field('Current password', 'oldpw', '', 'password')), $made > 0 ? 'Make a new code' : 'Make my code', [], '', $token ?? null);
    echo "<p class='quiet'>You use it at <a href='recover.php'>the way back in</a>, from the login page. Without a code, staff can help, but it takes longer.</p>";
}

/** Tell the browser which box takes the password it already knows. */
function prefs_current(string $form): string
{
    return preg_replace("/(name='oldpw'[^>]*autocomplete=')new-password/", '$1current-password', $form);
}

function email_change(): void
{
    global $db, $userid;
    $said  = '';
    $me    = prefs_me();
    $email = in_str('email', 255, '', $_POST);
    if (staff_sent('prefs_emailchange', $said)) {
        if (!prefs_password_right('oldpw', $me)) {
            $said = staff_error('The current password you entered was wrong.');
        } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $said = staff_error('That is not an email address.');
        } else {
            $free = names_locked(function () use ($db, $userid, $email): bool {
                if ((int)$db->value('SELECT COUNT(*) FROM `users` WHERE `email` = ? AND `userid` != ?', [$email, (int)$userid]) > 0) {
                    return false;
                }
                if ($db->exec('UPDATE `users` SET `email` = ? WHERE `userid` = ?', [$email, (int)$userid]) === 1) {
                    $db->run("DELETE FROM `v4_door_links` WHERE `userid` = ? AND `how` = 'mail'", [(int)$userid]);       // it went to the old address
                    event_add((int)$userid, "The email address of your account was changed. If it was not you, <a href='preferences.php?action=emailchange'>put it right</a> and change your password.");
                }
                return true;
            });
            $said = $free ? staff_done('Email changed.') : staff_error('That address is already in use.');
            $email = $free ? '' : $email;
        }
        $me = prefs_me();
    }
    echo prefs_head('Change your email', 'Now ' . prefs_email($me['email']) . '. Other players never see it.', 'emailchange') . $said
        . staff_form('preferences.php?action=emailchange2', 'prefs_emailchange', staff_field('New email', 'email', $email, 'email') . prefs_current(staff_field('Current password', 'oldpw', '', 'password')), 'Change it');
}

function name_change(): void
{
    global $db, $userid;
    $said = '';
    $name = in_str('newname', 64, '', $_POST);
    if (staff_sent('prefs_namechange', $said)) {
        if (strlen($name) < 3 || strlen($name) > 32) {
            $said = staff_error('Usernames are 3 to 32 characters.');
        } elseif (!preg_match(MCC_NAME_RULE, $name)) {
            $said = staff_error('Your username can only have numbers, letters, underscores and single spaces.');
        } elseif (($why = cast_name_wrong($name)) !== '') {
            $said = staff_error($why);
        } elseif (staff_member((int)$userid) === null && ($why = staff_name_taken($name)) !== '') {
            $said = staff_error($why);
        } else {
            // looked up and taken under one lock, so two players cannot take the same name at the same moment
            $free = names_locked(function () use ($db, $userid, $name): bool {
                if ((int)$db->value('SELECT COUNT(*) FROM `users` WHERE `username` = ? AND `userid` != ?', [$name, (int)$userid]) > 0) {
                    return false;
                }
                $was = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [(int)$userid], '');
                $db->exec('UPDATE `users` SET `username` = ? WHERE `userid` = ?', [$name, (int)$userid]);
                name_was((int)$userid, $was);
                return true;
            });
            $said = $free ? staff_done("Username changed! You are now {$name}.") : staff_error('This username is already in use.');
        }
    }
    $me = prefs_me();
    echo prefs_head('Change your name', 'You still log in with the same login name. This is the one other players see.', 'namechange') . $said
        . staff_form('preferences.php?action=namechange2', 'prefs_namechange', staff_field('New name', 'newname', $name !== '' ? $name : staff_plain_name($me['username'])), 'Change it');
}

function staff_plain_name(string $name): string
{
    return html_entity_decode($name, ENT_QUOTES, 'ISO-8859-1');
}

/**
 * Check a picture on another website: null when it will do, otherwise why not.
 *
 * The server has to fetch it, so the address must not lead back inside: the host has to be a public one, the
 * connection goes to the very address that was checked, and redirects are not followed.
 */
function picture_problem(string $url): ?string
{
    $url = html_entity_decode(safe_url($url), ENT_QUOTES, 'ISO-8859-1');
    $host = (string)parse_url($url, PHP_URL_HOST);
    // a host with a dot at its end is another name to curl than the one looked up here, so it would look again by itself
    if (strlen($url) > 255 || !str_starts_with($url, 'https://') || (parse_url($url, PHP_URL_PORT) ?? 443) !== 443 || trim($host, '.') !== $host) {
        return 'Invalid image: give an address that starts with https://, up to 255 characters.';
    }
    $ips  = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : (gethostbynamel($host) ?: []);
    if (!$ips || !function_exists('curl_init')) {
        return 'That picture could not be fetched.';
    }
    foreach ($ips as $ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE) === false) {
            return 'That picture could not be fetched.';
        }
    }
    $got = '';
    $c   = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RESOLVE => ["{$host}:443:{$ips[0]}"], CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_PROXY => '', CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8,
        CURLOPT_WRITEFUNCTION => function ($c, string $part) use (&$got): int {
            $got .= $part;
            return strlen($got) >= MCC_PICTURE_MAX ? 0 : strlen($part);      // 0 stops the download
        }]);
    $ok   = curl_exec($c) !== false && (int)curl_getinfo($c, CURLINFO_RESPONSE_CODE) === 200;
    $type = $ok ? (@getimagesizefromstring($got)[2] ?? 0) : 0;
    if (strlen($got) >= MCC_PICTURE_MAX) {
        return 'That picture is over 1 MB.';
    }
    return in_array($type, [IMAGETYPE_GIF, IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) ? null : 'Invalid image: link straight to a JPEG, PNG, GIF or WebP file.';
}

/** The address as it is stored: plain text that safe_url() has passed. */
function picture_clean(string $url): string
{
    return html_entity_decode(safe_url($url), ENT_QUOTES, 'ISO-8859-1');
}

function pic_change(): void
{
    global $db, $userid;
    $said = '';
    $pic  = in_str('newpic', 1000, '', $_POST);
    if (staff_sent('prefs_picchange', $said)) {
        $why = $pic === '' ? null : picture_problem($pic);
        if ($why === null) {
            $db->exec('UPDATE `users` SET `display_pic` = ? WHERE `userid` = ?', [picture_clean($pic), (int)$userid]);
            $said = staff_done($pic === '' ? 'Picture taken down.' : 'Picture changed!');
        } else {
            $said = staff_error($why);
        }
    }
    $now = prefs_me()['display_pic'];
    $src = safe_url($now);
    echo prefs_head('Change your picture', 'It shows on your profile at 150 by 150. It has to be on another website already, under 1 MB.', 'picchange') . $said
        . ($src !== '' ? "<p><img class='prefs-pic' src='{$src}' alt='Your picture now' width='120' height='120' /></p>" : '')
        . staff_form('preferences.php?action=picchange2', 'prefs_picchange', staff_field('Address of the picture', 'newpic', $pic !== '' ? $pic : $now, 'text', 'Starts with https://. Leave it empty for no picture.'), 'Change it');
}

function forum_change(): void
{
    global $db, $userid;
    $said = '';
    $me   = prefs_me();
    $av   = isset($_POST['forums_avatar']) ? in_str('forums_avatar', 1000, '', $_POST) : $me['forums_avatar'];
    $sig  = isset($_POST['forums_signature']) ? strip_tags(in_str('forums_signature', 2000, '', $_POST)) : $me['forums_signature'];
    if (staff_sent('prefs_forumchange', $said)) {
        // a picture that has not changed is not fetched again
        $why = $av === '' || $av === $me['forums_avatar'] ? null : picture_problem($av);
        if (strlen($sig) > 250) {
            $why = 'Your signature can be 250 characters at most.';
        }
        if ($why === null) {
            $db->exec('UPDATE `users` SET `forums_avatar` = ?, `forums_signature` = ? WHERE `userid` = ?', [picture_clean($av), $sig, (int)$userid]);
            $said = staff_done('Forum info changed!');
        } else {
            $said = staff_error($why);
        }
    }
    echo prefs_head('Your forum profile', 'Shown beside and under your posts.', 'forumchange') . $said . staff_form('preferences.php?action=forumchange2', 'prefs_forumchange',
        staff_field('Address of your forum picture', 'forums_avatar', $av, 'text', 'Starts with https://. Leave it empty for none.') . staff_field('Signature', 'forums_signature', $sig, 'textarea', 'BBcode works. 250 characters at most.'), 'Save it');
}
$h->endpage();
