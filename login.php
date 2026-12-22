<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 * 
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

global $set;
require_once('globals_nonauth.php');
$login_csrf = request_csrf_code('login');
$css = ui_css();
$sky = html_entity_decode(art_city_url(1));
print
        <<<EOF
<!DOCTYPE html>
<html lang="en">
<head>
<title>{$set['game_name']}</title>
<meta charset="iso-8859-1" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<script type="text/javascript" src="js/login.js?4"></script>
{$css}<link rel="manifest" href="manifest.webmanifest" />
<meta name="theme-color" content="#101013" />
<link rel="icon" href="images/app-icon.svg" type="image/svg+xml" />
</head>
<body class="mc26 auth" style="background-image:url('{$sky}')" onload="getme();">
<div class="auth-wrap">
EOF;
$IP = str_replace(['/', '\\', '\0'], '', $_SERVER['REMOTE_ADDR']);
if (file_exists('ipbans/' . $IP))
{
    plain_page(403, 'You are barred', '<p>This address is banned from the game. There is no way round it from here.</p>', [], '', 1);
}
$notice = look_login();
$year = date('Y');
echo "<section class='auth-hero'>
<div class='brand'><span class='brand-mark'>" . look_mark() . "</span><span class='brand-name'>{$set['game_name']}</span></div>
<h1>Build your name. Take the city.</h1>
<p class='auth-about'>" . nl2br($set['game_description']) . "</p>
<a class='auth-cta' href='register.php'>Create a free account &rarr;</a>
</section>";
echo <<<EOF
<section class="auth-card">
<h2>Log in</h2>
{$notice}<form action='authenticate.php' method='POST' name='login' onsubmit='return saveme();'>
<label>Username<input type='text' name='username' autocomplete='username' /></label>
<label>Password<input type='password' name='password' autocomplete='current-password' /></label>
<div class='auth-remember'><span>Remember my name?</span>
<label class='pill'><input type='radio' value='ON' name='save' /> Yes</label>
<label class='pill'><input type='radio' value='OFF' name='save' /> No</label></div>
<input type='hidden' name='verf' value='{$login_csrf}' />
<input type='submit' value='Log in'>
</form>
<p class='auth-alt'>New here? <a href='register.php'>Register now</a></p>
</section>
EOF;
echo "<footer class='auth-foot'>Powered by codes made by Dabomstew (&copy; {$year}). Game Copyright &copy; {$year} {$set['game_owner']}.</footer>";
print
        <<<OUT
</div>
</body>
</html>
OUT;
