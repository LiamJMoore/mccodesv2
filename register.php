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
if (auth_ip_banned())
{
    auth_page_stop('Not here', 'Your IP has been banned, there is no way around this.');
}
// the doors, from the switchboard: closed sign-ups, or the whole game shut (engine/mods/StaffDesk.php)
if ((string)($set['city_nosignup'] ?? '') === '1' || (string)($set['city_closed'] ?? '') === '1')
{
    auth_page_stop('No new faces today', ($set['city_nosignup_say'] ?? '') !== '' ? typed_show($set['city_nosignup_say']) : 'The city is not taking anybody new for now. Try again in a while.');
}
if (schema_behind())
{
    schema_upgrade();                        // the first through the door after an update may be somebody new, with a friend's code
}
$problem = '';
$name = in_str('username', 64, '', $_POST);
$email = in_str('email', 255, '', $_POST);
$gender = in_choice('gender', ['Male', 'Female'], '', $_POST);
$ref = abs(in_int('ref', abs(in_int('REF', 0, $_GET)), $_POST));
// a friend's code, from their link or typed where a promo code goes: it says who it is, which the old ?REF= never did
$friend = invite_by_code(in_str('i', 12, in_str('i', 12, '', $_GET), $_POST)) ?? invite_by_code(in_str('promo', 64, '', $_POST));
$ref = $friend !== null ? (int)$friend['userid'] : $ref;
if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $again = is_string($_POST['cpassword'] ?? null) ? $_POST['cpassword'] : '';
    $made = null;
    if (!verify_csrf_code('register', in_str('verf', 64, '', $_POST)))
    {
        $problem = 'The form had expired. Send it again.';
    }
    elseif ($set['regcap_on'] && !captcha_ok(in_str('captcha', 32, '', $_POST)))
    {
        $problem = 'Captcha Test Failed. Here is a new one.';
    }
    elseif (($problem = account_name_problem($name)) !== '')
    {
        // said above
    }
    elseif (filter_var($email, FILTER_VALIDATE_EMAIL) !== $email)
    {
        $problem = 'Sorry, the email is invalid.';
    }
    elseif ($gender === '')
    {
        $problem = 'Sorry, the gender is invalid.';
    }
    elseif ($password === '' || $again === '')
    {
        $problem = 'You must specify your password and confirm it.';
    }
    elseif ($password !== $again)
    {
        $problem = 'The passwords did not match, go back and try again.';
    }
    else
    {
        // Set your own promo code here. The placeholder counts as one, as it did in v2.
        $typed = trim(in_str('promo', 64, '', $_POST));
        $promo = $typed === 'Your Promo Code Here';
        if ($typed !== '' && !$promo && invite_by_code($typed) === null)
        {
            // said now, because there is nowhere to put it right afterwards
            $problem = 'Nobody has that code. Check it, or leave the box empty.';
        }
        else
        {
            $made = account_create($name, $password, $email, $gender, MCC_START_MONEY + ($promo ? MCC_PROMO_MONEY : 0), $ref);
            $problem = is_string($made) ? $made : '';
        }
    }
    if (is_int($made))
    {
        among_first_arrive($made);           // three residents to meet, found before they are through the door (engine/mods/AmongFirst.php)
        dares_follow($made);                 // whatever they did in the Drafting Room on a friend's link (engine/mods/DraftsDare.php)
        auth_sign_in($made);                 // they chose the password a moment ago: nobody is asked for it twice in a minute
        header('Location: index.php');
        exit;
    }
}
$code = $friend === null ? '' : invite_code($ref);
$card = $friend === null ? '' : "<div class='reg-card'>" . invite_card($ref, (string)$friend['username'], $code['code'], $code['words'], $code['quiet']) . '</div>';
$meta = "<meta property='og:title' content='" . e((string)$set['game_name']) . "' />\n<meta property='og:description' content='" . e($friend === null ? 'A city at night, and room in it for one more.' : MCC_INVITE_WORDS[$code['words']]) . "' />\n<meta property='og:image' content='" . e(dirname(invite_link('')) . '/images/app-512.png') . "' />\n"
    . ($friend === null ? '' : "<link href='" . ui_file('css/page/invite.css') . "' rel='stylesheet' />\n");
echo auth_page_head('Register', "{$card}<h1>Put your name in lights.</h1>
<p class='auth-about'>Pick one the city will remember. Watch the sign while you type." . (faces_residents() ? ' Most of those the computer plays are marked (resident), and players have a gold frame.' : '') . "</p>", "<script src='" . ui_file('js/register.js') . "' defer></script>\n{$meta}");
$cap = '';
if ($set['regcap_on'])
{
    captcha_new();
    $cap = "<label>Type the characters shown
                <img class='captcha' src='captcha_verify.php?bgcolor=C3C3C3' alt='A picture of six letters and numbers' />
                <input type='text' name='captcha' autocomplete='off' required /></label>";
}
echo ($problem !== '' ? "<p class='reg-no' role='alert'>" . e($problem) . '</p>' : '') . "
<form action='register.php' method='post' class='reg' name='register'>" . request_csrf_html('register') . "
    <label>Username
        <input type='text' name='username' maxlength='31' autocomplete='username' required value='" . e($name) . "' data-check='username' />
        <span class='hint' id='usernameresult' role='status'></span></label>
    <label>Password
        <input type='password' id='pw1' name='password' autocomplete='new-password' required data-check='password' />
        <span class='hint' id='passwordresult' role='status'></span></label>
    <label>Confirm password
        <input type='password' name='cpassword' id='pw2' autocomplete='new-password' required />
        <span class='hint' id='cpasswordresult' role='status'></span></label>
    <label>Email
        <input type='email' name='email' maxlength='255' autocomplete='email' required value='" . e($email) . "' data-check='email' />
        <span class='hint' id='emailresult' role='status'></span></label>
    <div class='reg-row'>
        <label>Gender
            <select name='gender'><option value='Male'>Male</option><option value='Female'" . ($gender === 'Female' ? ' selected' : '') . ">Female</option></select></label>
        <label>Promo or friend&rsquo;s code <input type='text' name='promo' maxlength='64' value='" . e(in_str('promo', 64, '', $_POST)) . "' /></label>
    </div>
    " . ($friend === null ? "<input type='hidden' name='ref' value='" . ($ref ?: '') . "' />" : "<input type='hidden' name='i' value='{$code['code']}' />") . "{$cap}
    <input type='submit' value='Create account' />
</form>
<p class='auth-alt'>Already playing?</p><a class='auth-cta' href='login.php'>Log in</a>" . auth_page_foot();
