<?php
declare(strict_types=1);
/**
 * LMCodes: the control room and the field. The rules are in engine/mods/Control.php (which names the rest), the pages in ControlView.php.
 */
$macropage = 'control.php';
global $db, $ir, $userid, $h;
require_once('globals.php');
$id = (int)$userid;
$said = '';
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($post) {
    if (!verify_csrf_code('control', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $seq = in_int('seq', -1, $_POST);
        $why = match (in_str('do', 8, '', $_POST)) {
            'start' => control_start($id, $seq, in_str('what', 12, '', $_POST), in_int('practice', 0, $_POST) === 1, in_str('hour', 12, '', $_POST)),
            'act' => control_act($id, $seq, in_str('act', 16, '', $_POST), $_POST),
            'say' => control_answer($id, $seq, in_int('pick', -1, $_POST)),
            default => 'Nobody heard that.',
        };
        $said = $why === null ? '' : play_outcome('info', 'Not now', e($why));
        player_refresh();
        $ir = array_merge($ir, $db->row('SELECT `money`, `hp`, `energy`, `jail`, `hospital` FROM `users` WHERE `userid` = ?', [$id]));
    }
}
$c = control_row($id);
$s = $c['shift'];
$done = $s && $s['over'] && isset($s['result']);
$ended = $done && ($s['end_at'] ?? 0) > time() - 1800;
if (!($ended && $post)) {                                                    // whoever has just been hurt sees what it was before the ward does
    page_needs_freedom();
}
$token = request_csrf_code('control');
if ($s && !$s['over']) {
    echo $said . match ($s['is']) {
        'desk' => control_desk($c, $s, $token), 'black' => control_black($c, $s, $token), 'fault' => control_fault($c, $s, $token), default => control_switch($c, $s, $token),
    };
} elseif ($ended && in_str('do', 8, '', $_GET) !== 'room') {
    echo $said . control_over($c, $s, $token);
} else {
    echo control_front($ir, $c, $token, $said);
}
$h->endpage();
