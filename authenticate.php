<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

global $db, $set;
require_once('globals_nonauth.php');
if (!verify_csrf_code('login', in_str('verf', 64, '', $_POST)))
{
    auth_page_stop('That took too long', 'Your request has expired for security reasons! Please try again.');
}
if (auth_ip_banned())
{
    auth_page_stop('Not here', 'Your IP has been banned, there is no way around this.');
}
$username = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
$password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
if ($username === '' || $password === '')
{
    auth_page_stop('Something missing', 'You did not fill in the login form!');
}
$ip = (string) $_SERVER['REMOTE_ADDR'];
// The try is counted before the password is looked at, so a burst of guesses sent together is counted too.
$try = mcc_login_try($db, $ip);
if ($try === 0)
{
    auth_page_stop('Door is shut', 'Too many failed logins from your connection. Please wait 15 minutes and try again.');
}
$mem = $db->row('SELECT `userid`, `userpass`, `pass_salt` FROM `users` WHERE `login_name` = ? LIMIT 1', [$username]);
$stored = (string) ($mem['userpass'] ?? '');
$salt = (string) ($mem['pass_salt'] ?? '');
$right = $mem !== null && $stored !== '' && verify_user_password($password, $salt, $stored);
if (!$right && $mem !== null && $stored !== '' && str_contains($password, '\\'))
{
    // v2 stripped backslashes from passwords when they were set, so an old password holding one matches without it
    $right = verify_user_password(stripslashes($password), $salt, $stored);
}
if (!$right)
{
    if ($mem === null)
    {
        password_hash($password, PASSWORD_DEFAULT);   // as slow as a wrong password, so the answer's timing does not say which names exist
    }
    auth_page_stop('No entry', 'Invalid username or password!');
}
mcc_login_right($db, $try);
// Upgrade legacy MD5 (and outdated) hashes to password_hash() the moment
// the player proves they know the password. No reset needed.
if (password_needs_upgrade($stored))
{
    $db->run('UPDATE `users` SET `userpass` = ? WHERE `userid` = ?', [encode_password($password), $mem['userid']]);
}
session_regenerate_id(true);
$_SESSION['loggedin'] = 1;
$_SESSION['userid'] = $mem['userid'];
$db->run('UPDATE `users` SET `lastip_login` = ?, `last_login` = ? WHERE `userid` = ?', [$ip, (int) $_SERVER['REQUEST_TIME'], $mem['userid']]);
if ($set['validate_period'] == 'login' && $set['validate_on'])
{
    $db->run('UPDATE `users` SET `verified` = 0 WHERE `userid` = ?', [$mem['userid']]);
}
// Relative, so it follows whatever scheme the game is served on (a
// hard-coded https:// broke logins on plain-http installs).
header('Location: loggedin.php');
