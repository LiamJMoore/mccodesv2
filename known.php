<?php
declare(strict_types=1);
/**
 * LMCodes: a name in town. What a player is known for in each city and which doors it opens, and the residents who want something of them. The figures are kept
 * by engine/mods/Among.php; the name is AmongName.php, the trouble AmongTrouble.php. known.php?t=12 is one trouble by itself.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $said = !verify_csrf_code('known', in_str('verf', 64, '', $_POST)) ? play_expired() : match (in_choice('part', ['name', 'trouble', 'first'], '', $_POST)) {
        'name' => among_name_post($ir, $_POST), 'trouble' => among_trouble_post($ir, $_POST), 'first' => among_first_post($ir, $_POST), default => '',
    };
    player_refresh();
}
$token = request_csrf_code('known');
$one = in_int('t', 0, $_GET);
$city = in_int('city', (int)$ir['location'], $_GET);
echo '<h3>A Name in Town</h3>' . $said;
$talk = $one > 0 ? among_trouble_talk($ir, $one, $token) : '';
if ($talk !== '') {
    echo $talk . "<p class='kn-back'><a href='known.php'>Everybody else</a></p>";
} else {
    $all = among_trouble_page($ir, $token) . among_name_page($ir, isset(city_names()[$city]) ? $city : 1, $token);
    echo $all !== '' ? $all : talk_empty('users', 'Nobody has heard of you', '<p>Do something here that people talk about. Good or bad, they will.</p>');
    echo "<p class='kn-back'><a href='block.php'>Your block, and who lives on it</a></p>";
}
$h->endpage();
