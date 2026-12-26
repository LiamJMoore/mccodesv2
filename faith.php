<?php
declare(strict_types=1);
/**
 * LMCodes: what residents believe about whoever is above them: the faiths, their chapels, and a seat in one of them for anybody who wants it. What they believe is worked out in
 * engine/mods/Faith.php, a player's seat in FaithPew.php, and all of it is drawn in FaithView.php. No money of anybody's comes or goes here.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf_code('faith', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $no = fn (string $why): string => play_outcome('info', 'Not today', e($why));
        switch (in_choice('do', ['join', 'leave', 'candle', 'keep', 'hand', 'sermon', 'plate'], '', $_POST)) {
            case 'join':
                $why = pew_join($userid, in_int('c', 0, $_POST));
                $said = $why === null ? play_outcome('win', 'You have a seat', 'Nobody asks what you believe. They ask you to shut the door, because of the draught.') : $no($why);
                break;
            case 'leave':
                $said = pew_leave($userid) ? play_outcome('info', 'You have given it up', 'Somebody had their coat on it before you reached the door.') : $no('You have no seat to give up.');
                break;
            case 'candle':
                $got = pew_candle($userid, in_int('prayer', 0, $_POST));
                $said = $got['ok'] ? play_outcome('win', 'It is lit', e($got['said'])) : $no($got['said']);
                break;
            case 'keep':
                $why = pew_keep($userid);
                $said = $why === null ? play_outcome('win', 'You have the keys', 'There are nine of them, and one door. The rest are for company.') : $no($why);
                break;
            case 'hand':
                $said = pew_hand($userid) ? play_outcome('info', 'They are back on the hook', 'It is a different hook. Nobody says so.') : $no('You have no keys to hang up.');
                break;
            case 'sermon':
                $why = pew_says($userid, 'theme', in_str('theme', 12, '', $_POST));
                $said = $why === null ? play_outcome('win', 'The preacher has written it down', 'It will be longer than you meant. It always is.') : $no($why);
                break;
            case 'plate':
                $why = pew_says($userid, 'goes', in_str('goes', 8, '', $_POST));
                $said = $why === null ? play_outcome('win', 'That is where it goes', 'There is a card on the plate now that says so, in capitals.') : $no($why);
                break;
        }
    }
}
$token = request_csrf_code('faith');
$me = faith_player($userid);
[$see, $in] = [in_int('f', 0, $_GET), in_int('c', 0, $_GET)];
if ($in > 0) {
    $c = faith_chapels()[$in] ?? null;
    if ($c === null || !isset(faiths()[$c['faith']])) {
        $was = $db->row('SELECT `name`, `ended` FROM `v4_chapels` WHERE `id` = ?', [$in]);
        page_stop($was === null ? 'No such chapel' : e((string)$was['name']) . ' has closed', $was === null ? 'You try the door. It is a cupboard.' : ((int)$was['ended'] > 0 ? 'The benches went on ' . date('j F Y', (int)$was['ended']) . '. ' : '') . 'It sells carpets now.', 'lamp', 'faith.php', 'All the faiths');
    }
    echo $said . faith_chapel_html($c, $ir, $me, $token);
} elseif ($see > 0) {
    $f = faiths()[$see] ?? null;
    if ($f === null) {
        $was = $db->row('SELECT `name`, `ended` FROM `v4_faiths` WHERE `id` = ?', [$see]);
        page_stop($was === null ? 'No such faith' : e((string)$was['name']) . ' is over', $was === null ? 'Nobody holds with that. Give it time.' : 'Nobody has held with it since ' . date('j F Y', (int)$was['ended']) . '. There are some hymn sheets left, if you want them.', 'lamp', 'faith.php', 'All the faiths');
    }
    echo $said . faith_faith_html($f);
} else {
    echo "<h3>Faiths and chapels</h3><p class='lede'><a href='residents.php'>Residents</a> have made up their minds about whoever is above them, several times, and not the same way. None of them has ever seen anybody. That has not slowed them down.</p>{$said}" . faith_front_html($ir, $me, $token);
}
$h->endpage();
