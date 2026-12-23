<?php
declare(strict_types=1);
/**
 * LMCodes: the landmark of the city you are in: one place, one thing to do there. The rules are in engine/mods/Landmarks.php and
 * LandmarkGames.php, the pictures in LandmarkArt.php, and what is under them in LandmarkView.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom();
$me = (int)$userid;
$city = (int)$ir['location'];
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $said = !verify_csrf_code('landmark', in_str('verf', 64, '', $_POST)) ? play_expired()
        : landmark_act($me, $city, in_choice('do', ['take', 'begin', 'move', 'set', 'haul', 'send', 'wind', 'plant', 'pick', 'leave', 'open', 'ask', 'give', 'buy', 'eels', 'light'], '', $_POST), in_int('v', -1, $_POST), in_int('n', -1, $_POST));
    player_refresh();
}
$now = time();
$mine = landmark_mine($me);
$l = landmark_of($city);
$v = landmark_view($me, $city, $ir, $mine[$city] ?? landmark_row(null), $now);
echo "<section class='lm lm-{$l['city']}'><header>" . landmark_scene($l['city'], $v['scene'], $v['say']) . "<div><h3>{$l['name']}</h3><p>{$l['lede']}</p></div></header>" . ($said === '' && $city === 1 ? echoes('lantern', $me) : $said) . "<div class='lm-in" . ($v['side'] === '' ? ' lone' : '') . "'><div class='lm-do'>{$v['html']}</div>" . ($v['side'] !== '' ? "<aside>{$v['side']}</aside>" : '') . '</div>' . ($v['below'] ?? '') . '</section>'
    . landmark_card($city, $mine, (int)$ir['level'], $now);
$h->endpage();
