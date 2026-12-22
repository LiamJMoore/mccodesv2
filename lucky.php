<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

global $db, $userid, $h;
require_once('globals.php');
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    $said = verify_csrf_code('lucky', in_str('verf', 64, '', $_POST)) ? box_open($userid) : play_expired();
}
$me = $db->row('SELECT `money`, `boxes_opened` FROM `users` WHERE `userid` = ?', [$userid]);
$left = max(0, MCC_BOXES_A_DAY - (int) $me['boxes_opened']);
echo "<h3>Lucky boxes</h3><p class='lede'>A man with a cart full of taped-up boxes. &ldquo;" . money_formatter(MCC_BOX_COST) . ' each. ' . MCC_BOXES_A_DAY . " a day. I do not know what is in them either.&rdquo;</p>{$said}<div class='cart' role='img' aria-label='{$left} boxes left today'>";
for ($n = 1; $n <= MCC_BOXES_A_DAY; $n++)
{
    echo "<svg class='" . ($n > $left ? 'gone' : 'shut') . "' viewBox='0 0 80 70' aria-hidden='true'>" . ($n > $left
        ? "<path d='M12 30h56v36H12z' fill='none' stroke='#4A4A52' stroke-width='2'/><path d='M12 30L2 18M68 30l10-12' stroke='#4A4A52' stroke-width='2'/>"
        : "<path d='M8 16h64v50H8z' fill='#8A6A43'/><path d='M8 16h64v12H8z' fill='#A17F54'/><path d='M34 16h12v50H34z' fill='#D8C9A3'/>") . '</svg>';
}
echo '</div>' . ($left > 0 ? play_form('lucky.php', 'lucky', "<button class='big" . ($me['money'] < MCC_BOX_COST ? ' ghost' : '') . "'>Open one</button>") . '<p>' . $left . ' left for you today.</p>' : '<p>That was the last one he will sell you today. Come back tomorrow.</p>')
    . "<p class='quiet'>One in five holds crystals, one in five holds money, one in five costs you more, and two hold nothing.</p>";
$h->endpage();
