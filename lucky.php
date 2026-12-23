<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

global $db, $ir, $userid, $h;
require_once('globals.php');
require_once __DIR__ . '/engine/floor/art.php';
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    $said = verify_csrf_code('lucky', in_str('verf', 64, '', $_POST)) ? box_open($userid, (int)$ir['level']) : play_expired();
}
$me = $db->row('SELECT `money`, `boxes_opened` FROM `users` WHERE `userid` = ?', [$userid]);
$left = max(0, MCC_BOXES_A_DAY - (int) $me['boxes_opened']);
$today = backroom_today($userid, (int) $ir['level']);
echo "<div class='lb'><h3>Lucky boxes</h3><p class='lede'>A man with a cart full of taped-up boxes. &ldquo;" . money_formatter(MCC_BOX_COST) . ' each. ' . MCC_BOXES_A_DAY . " a day. I do not know what is in them either.&rdquo;</p>" . casino_tabs('box') . $said . '<section class="lb-street">' . floor_boxes($left) . "<div class='lb-say'><p><b>{$left}</b> left for you today</p>";
if ($left < 1)
{
    echo '<p>That was the last one he will sell you today. Come back tomorrow.</p>';
}
elseif ($today['left'] < MCC_BOX_COST)
{
    echo '<p>A box could take you past your loss limit for today.</p>';
}
else
{
    echo play_form('lucky.php', 'lucky', "<button class='big" . ($me['money'] < MCC_BOX_COST ? ' ghost' : '') . "' id='open'>Open one</button><small>" . money_formatter(MCC_BOX_COST) . '</small>');
}
echo '</div></section>' . casino_limit($today) . "<h4>What is in them</h4><ul class='lb-odds'><li><b>1 in 5</b> gold, one to five of it</li><li><b>1 in 5</b> money, " . money_formatter(330) . ' to ' . money_formatter(3300) . '</li><li><b>1 in 5</b> nothing, and somebody goes through your coat: a tenth to a fifth of what is on you, ' . money_formatter(5000) . " at most</li><li><b>2 in 5</b> nothing at all</li></ul>
<p class='quiet'>He keeps " . casino_box_share() . '% of the cash, on average. Five boxes hold about three gold between them.</p></div>';
$h->endpage();
