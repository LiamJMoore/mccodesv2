<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: founding a gang. The work is gang_found() in engine/mods/Gang.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');

$price = money_formatter(MCC_GANG_PRICE);
$name = in_str('name', 255, '', $_POST);
$desc = in_str('desc', 65000, '', $_POST);
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_code('creategang', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $made = gang_found($userid, $name, $desc);
        if ($made['ok']) {
            echo "<div class='found'>" . play_outcome('jackpot', 'Gang created!', e($name) . ' is yours to run.', ['money' => -MCC_GANG_PRICE])
                . "<div class='found-done'>" . gang_crest($made['id'], $name, '', 120) . '<h3>' . e($name) . "</h3><p>" . MCC_GANG_START_ROOM . " places, an empty vault, and a crest nobody has learned to fear yet.</p><a class='btn big' href='yourgang.php'>Go in</a></div></div>";
            $h->endpage();
            exit;
        }
        $said = play_outcome('info', 'No deal', e($made['why']));
    }
}
if ((int)$ir['gang'] > 0) {
    page_stop('You are in a gang already', 'Nobody runs with two. Leave yours before you start another.', 'users', 'yourgang.php', 'Your gang');
}
$short = MCC_GANG_PRICE - (int)$ir['money'];
echo "<div class='found'>{$said}<h3>Start a gang</h3>
<p class='lede'>You get a vault, a forum of your own, room for " . MCC_GANG_START_ROOM . " and a place on the map. It costs {$price}, in cash.</p>";
if ($short > 0) {
    echo '<p>You are ' . money_formatter($short) . " short. <a href='gangcentral.php'>Join somebody else's</a> until you are not.</p>";
} else {
    echo play_form('creategang.php', 'creategang', "<label for='g-name'>Name</label><input type='text' id='g-name' name='name' value='" . e($name) . "' maxlength='" . MCC_GANG_NAME[1] . "' required />
<label for='g-desc'>What should people know before they ask to join?</label><textarea id='g-desc' name='desc' rows='5' maxlength='" . MCC_GANG_TEXT_MAX . "'>" . e($desc) . "</textarea><button class='big'>Found it for {$price}</button>", ['submit' => 1]);
}
echo '</div>';
$h->endpage();
