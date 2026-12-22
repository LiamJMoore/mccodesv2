<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: the rules, as a printed notice. To change one, edit it here.
 */
global $h, $set;
require_once('globals.php');
const GAME_RULES = [
    'Your account' => [
        ['One account each', 'Two or more accounts get all of them jailed. If you share a connection with another player, mail staff and tell them.'],
        ['It is yours to look after', 'You answer for whatever happens on it. Give your password to nobody. Staff will never ask for it.'],
        ['We remember the device', 'To spot people playing several accounts, the game keeps a cookie on your device for 90 days. Staff can see which accounts have used the same device.'],
    ],
    'Other people' => [
        ['Threaten the character, not the person', 'Everybody here plays a crook. Behind the crook is somebody. If you cannot tell whether you have crossed from the game into harassment, you have.'],
        ['No scams', 'Rob people the way the game lets you. Tricking someone out of their things in a deal is a long time in jail.'],
        ['Keep it PG-13', 'Children play. Mild swearing passes. Anything heavier, or anything sexual, gets you time in federal jail.'],
        ['Decent pictures', 'Nudity, slurs and the like come off your profile, and may take you with them.'],
        ['No adverts', 'We know you play other games. Do not advertise them here. One warning, then federal jail.'],
    ],
    'Staff' => [
        ['Ask once', 'Open a <a href=\'tickets.php\'>ticket</a> or mail one member of staff. They will get to it. Asking all of them does not make it quicker.'],
        ['Staff have rules too', 'If one of them is treating you unfairly, mail an administrator.'],
    ],
    'Everything else' => [
        ['Use your head', 'Not every bad idea is written down here. If it is plainly not on, it is not on.'],
        ['Rules change', 'Look in now and then. Not having read them is no defence.'],
    ],
];
$n = 0;
echo "<h3>Rules</h3><article class='placard'><header><h4>{$set['game_name']}</h4><p>House rules. They apply to everyone who comes in.</p></header>";
foreach (GAME_RULES as $about => $rules) {
    echo "<section><h5>{$about}</h5><ol start='" . ($n + 1) . "'>";
    foreach ($rules as [$rule, $why]) {
        $n++;
        echo "<li id='r{$n}'><b class='n'>{$n}</b><div><strong>{$rule}</strong><p>{$why}</p></div></li>";
    }
    echo '</ol></section>';
}
echo "<footer>By order of the management</footer></article><p class='quiet'>New here? <a href='helptutorial.php'>The guide</a> says how things work.</p>";
$h->endpage();
