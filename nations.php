<?php
declare(strict_types=1);
/**
 * LMCodes: how the cities get on with each other, why, and what they are doing about it. Everything is worked out in engine/mods/Nation.php and the files beside it, and drawn in NationView.php.
 * Nothing here takes anything from a player. What a player can say here is a word, and costs nothing (nation_say()).
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$where = nation_show_where('nations.php', MCC_NATION_CORNERS);
if (isset($_POST['do'])) {
    if (!verify_csrf_code('nations', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $r = nation_says(in_str('say', 40, '', $_POST), ['a' => in_int('a', 0, $_POST), 'b' => in_int('b', 0, $_POST), 'id' => in_int('id', 0, $_POST), 'arg' => in_str('arg', 24, '', $_POST)], $userid);
        $said = $r['ok'] ? play_outcome('win', 'It has been said', e($r['said'])) : play_outcome('info', 'Not today', e($r['why']));
    }
    nation_show_then('nations', $where['to'], $said, $userid);
}
$said = nation_show_said('nations', $userid);
$token = request_csrf_code('nations');
$mine = nation_show_don($userid);
echo "<div class='nx'><h3>Foreign Affairs</h3><p class='lede'>The cities behave like countries: they trade, sulk, sign things, and now and then they fight. The residents do all of it and pay for all of it. None of it can take anything from you, and you walk through every border.</p>"
    . nation_show_nav('nations.php', MCC_NATION_CORNERS, $where['at']) . $said
    . match (true) {
        $where['a'] > 0 => "<p class='nx-back'><a href='nations.php'>All the cities</a></p>" . nation_show_two($where['a'], $where['b']) . nation_show_says(['ties'], $userid, $mine, $where['to'], $token, ['a' => $where['a'], 'b' => $where['b']]),
        $where['city'] > 0 => nation_show_one($where['city'], $userid, $mine, $token),
        $where['at'] === 'on' => nation_show_on($where['part'], $userid, $mine, $token),
        $where['at'] === 'record' => nation_show_record(),
        default => nation_show_map($userid, $mine, $token),
    } . '</div>';
$h->endpage();
