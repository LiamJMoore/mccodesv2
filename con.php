<?php
declare(strict_types=1);
/**
 * LMCodes: the long con. Days of being somebody else, for one afternoon. The work is in engine/mods/Con.php and its neighbours.
 */
$macropage = 'con.php';
global $db, $ir, $userid, $h;
require_once('globals.php');
$id = (int)$userid;
$said = '';
$m = in_int('m', 0);
$part = in_int('part', 0);
$new = in_str('new', 10, '', $_GET);
if ((int)$ir['level'] < MCC_CON_LEVEL) {
    page_stop('Not in those boots', 'The porter does not see you. Come back at level ' . MCC_CON_LEVEL . '.', 'user', 'explore.php', 'Back to the city');
}
$find = function (string $slug) use ($id): ?array {
    $known = con_known($id);
    foreach (con_lobby($known, array_column(con_open_ones($id), null, 'mark')) as $x) {
        $k = con_mark($x['mark'], $x['hat']);
        if ($x['why'] === '' && con_slug($k) === $slug) {
            return $k;
        }
    }
    return null;
};
if (isset($_POST['do'])) {
    $m = in_int('m', 0, $_POST);
    $part = in_int('part', 0, $_POST);
    $seq = in_int('seq', -1, $_POST);
    $str = fn (string $k, int $max = 12): string => in_str($k, $max, '', $_POST);
    $why = null;
    if (!verify_csrf_code('con', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        if ($m > 0 && isset($_POST['cuff']) && is_string($_POST['cuff'])) {
            $why = con_cuff($id, $m, $_POST['cuff']);
        }
        if ($why === null && (isset($_POST['note']) || $_POST['do'] === 'cuff')) {
            $said = play_outcome('info', 'Written down', 'It is on your cuff, and nowhere else.');
        } elseif ($why === null) {
            switch ((string)(is_string($_POST['do']) ? $_POST['do'] : '')) {
                case 'begin':
                    $who = $find($str('who', 10));
                    [$why, $m] = $who === null ? ['They are not there.', 0] : con_begin($id, $who['key'], $str('as'));
                    break;
                case 'call':
                    $why = con_call($id, $m, $seq);
                    break;
                case 'say':
                    $why = con_say($id, $m, $seq, in_int('way', -1, $_POST));
                    break;
                case 'unhat':
                    $why = con_unhat($id, $m, $seq, $str('guess'));
                    break;
                case 'plan':
                    $why = con_plan($id, $m, $seq, $str('play'));
                    break;
                case 'hire':
                    $why = con_hire($id, $m, $seq, $str('role'), $str('npc'));
                    break;
                case 'ask':
                    $why = con_ask($id, $m, $seq, $str('role'), in_int('who', 0, $_POST));
                    break;
                case 'prep':
                    $why = con_prep($id, $m, $seq, $str('what'), $str('who'));
                    break;
                case 'sting':
                    $why = con_open_night($id, $m, $seq);
                    break;
                case 'play':
                    $why = con_play($id, $m, $seq, in_int('way', -1, $_POST));
                    break;
                case 'walk':
                    $why = con_walk($id, $m, $seq);
                    break;
                case 'drop':
                    $why = con_drop($id, $m, $seq);
                    break;
                case 'stairs':
                    $why = con_stairs($id, $m, $seq, $str('how'));
                    break;
                case 'part':
                    $say = $str('say');
                    $why = con_part($id, $part, $say, in_int('way', -1, $_POST), $str('look'));
                    $said = $why === null && $say === 'no' ? play_outcome('info', 'You would rather not', 'They have been told, and will find somebody.') : '';
                    break;
                default:
                    $why = 'You think better of it.';
            }
        }
        if ($why !== null) {
            $said = play_outcome('info', 'Not now', souls_e($why));
        }
        player_refresh();
    }
}
$open = con_open_ones($id);
if (con_tidy($id, $open)) {
    $open = con_open_ones($id);
}
$me = con_me($id);
echo "<div class='con'>{$said}";
$c = $m > 0 ? ($open[$m] ?? con_row($db->row('SELECT * FROM `v4_con` WHERE `id` = ? AND `userid` = ?', [$m, $id]))) : null;
$p = null;
if ($part > 0) {
    $p = array_column(con_asked($id), null, 'con')[$part] ?? null;
    echo $p === null && $said === '' ? play_outcome('info', 'Not now', 'That is over, or they have found somebody else.') : '';
}
$who = $new !== '' ? $find($new) : null;
if ($c !== null) {
    echo con_view_mark($c, $ir, $me);
} elseif ($p !== null) {
    echo con_view_part($p);
} elseif ($who !== null) {
    echo con_view_new($who, con_known($id)[$who['key']] ?? null, $me, (int)$ir['level'], con_energy((int)$ir['maxenergy'], MCC_CON_MEET[0]));
} else {
    echo con_view_lobby($id, $open, con_known($id), $me, (int)$ir['level']);
}
echo '</div>';
$h->endpage();
