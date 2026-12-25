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
if (schema_behind()) {
    schema_upgrade();
}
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
    auth_page_stop('Door is shut', 'Too many failed logins from your connection. Please wait 15 minutes and try again. If you have forgotten your password, <a href="recover.php">there is a way back in</a>.');
}
$mem = $db->row('SELECT * FROM `users` WHERE `login_name` = ? LIMIT 1', [$username]);
$stored = (string) ($mem['userpass'] ?? '');
$salt = (string) ($mem['pass_salt'] ?? '');
$right = $mem !== null && $stored !== '' && !cast_is((int) $mem['userid']) && verify_user_password($password, $salt, $stored);
if (!$right && $mem !== null && $stored !== '' && !cast_is((int) $mem['userid']) && str_contains($password, '\\'))
{
    // v2 stripped backslashes from passwords when they were set, so an old password holding one matches without it
    $right = verify_user_password(stripslashes($password), $salt, $stored);
}
if (!$right)
{
    if ($mem === null)
    {
        password_hash(str_replace("\0", '', $password), PASSWORD_DEFAULT);   // as slow as a wrong password, so the answer's timing does not say which names exist
    }
    auth_page_stop('No entry', 'Invalid username or password! <br /><a href="recover.php">Forgotten it? There is a way back in</a>.');
}
mcc_login_right($db, $try);
// Upgrade legacy MD5 (and outdated) hashes to password_hash() the moment
// the player proves they know the password. No reset needed.
if (password_needs_upgrade($stored))
{
    $db->run('UPDATE `users` SET `userpass` = ? WHERE `userid` = ? AND `userpass` = ?', [encode_password($password), $mem['userid'], $stored]);
}
auth_sign_in((int) $mem['userid'], (int) ($mem['door_no'] ?? 0));       // the number read with the password: if it was changed since, this login is over
// Relative, so it follows whatever scheme the game is served on (a
// hard-coded https:// broke logins on plain-http installs).
header('Location: loggedin.php');
