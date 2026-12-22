<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

global $ir, $h, $set;
require_once('globals.php');
if (!$set['validate_on'] || $ir['verified'])
{
    page_stop('Nothing to check', 'We already know you are not a machine.', 'check');
}
captcha_new();
echo "<h3>Are you awake?</h3>
<p class='lede'>Type what the picture says and carry on.</p>"
    . (isset($_GET['code']) ? play_outcome('lose', 'That was not it', 'Here is a new one.') : '') . "
<form action='macro2.php' method='post' class='awake'>
<img src='captcha_verify.php?bgcolor=C3C3C3&amp;" . time() . "' alt='A picture of six letters and numbers' />
<label for='code'>What it says</label>
<input type='text' id='code' name='captcha' autocomplete='off' autocapitalize='off' spellcheck='false' required autofocus />
" . request_csrf_html('validation') . "
<input type='hidden' name='refer' value='" . e(in_str('refer', 200, 'index.php', $_GET)) . "' />
<input type='submit' value='Carry on' /></form>";
$h->endpage();
