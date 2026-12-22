<?php
declare(strict_types=1);
/**
 * LMCodes: finish now. Every "Finish now" button posts here; the player goes straight back to the page they were on, which
 * says what happened. The rules are in engine/mods/Rush.php. It also takes "do not offer me crystals again today".
 */
global $userid;
require_once('globals.php');
$do = in_choice('do', ['finish', 'hush'], '', $_POST);
$kind = in_str('kind', 24, '', $_POST);
$back = store_back(in_str('back', 120, '', $_POST)) ?: ($GLOBALS['mcc_rush'][$kind]['page'] ?? 'index.php');
if ($do !== '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_code('rush', in_str('verf', 64, '', $_POST))) {
        patron_flash(play_expired());
    } elseif ($do === 'hush') {
        $_SESSION['store_hush'] = date('Y-m-d');
    } else {
        $r = rush_finish((int)$userid, $kind, in_int('id', 0, $_POST), in_int('seen', 0, $_POST));
        patron_flash(is_string($r) ? play_outcome('info', 'Not hurried', e($r)) : play_outcome('win', $r['left'] > 0 ? 'Sooner than it was' : 'Done waiting',
            e($GLOBALS['mcc_rush'][$kind]['name']) . ($r['left'] > 0 ? ': ' . rush_span($r['took']) . ' came off the clock.' : ': the wait is over.') . ($r['hours'] > 0 ? " {$r['hours']} of your hours in hand used." : ''), ['crystals' => -$r['crystals']]));
    }
}
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Location: ' . $back, true, 303);
