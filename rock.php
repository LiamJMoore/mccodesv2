<?php
declare(strict_types=1);
/**
 * LMCodes: under Blackfin Rock, for whoever lives there (engine/mods/Rock.php): the pipes, and the cavern they run into. The rules are in engine/mods/RockPipes.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
if (!check_access('administrator') || !rock_safe($userid)) {
    page_stop('That is open water', 'Something with a fin has seen you. You turn the boat round.', 'alert', 'explore.php', 'Back to land');
}
$said = '';
if (isset($_POST['verf'])) {
    $do = in_choice('do', ['taps', 'pocket', 'vault', 'all'], '', $_POST);
    if (!verify_csrf_code('rock', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'taps') {
        $to = [];
        foreach (array_keys(MCC_ROCK_PIPES) as $kind) {
            if (isset($_POST[$kind])) {
                $to[$kind] = in_int($kind, -1, $_POST);
            }
        }
        $why = rock_pipes_set($userid, $to);
        $said = $why !== null ? play_outcome('info', 'Not done', e($why)) : play_outcome('win', 'The taps are turned', 'You can hear it in the walls. The first of it comes within a few minutes.');
    } elseif ($do === 'all') {
        $n = rock_pipe_vault(time(), 100, true);
        $said = $n > 0 ? play_outcome('win', 'It is on its way down', money_formatter($n) . ' has gone from the vault into the cavern.') : play_outcome('info', 'Not done', 'The vault is empty.');
        $n > 0 && staff_log('Blackfin Rock: $' . number_format($n) . ' from the vault into the cavern');
    } elseif ($do !== '') {
        $typed = in_str('sum', 24, '', $_POST);
        $typed = str_replace([',', '$', ' '], '', $typed);
        $sum = $typed === '' ? harrow(true)['cavern'] : (ctype_digit($typed) && strlen($typed) < 18 ? (int)$typed : 0);
        $why = $typed === '' && $sum < 1 ? 'The cavern is empty.' : rock_draw($userid, $sum, $do);
        $said = $why !== null ? play_outcome('info', 'Not done', e($why)) : play_outcome('win', money_formatter($sum) . ' came up in the lift', $do === 'pocket' ? 'It is in your pocket.' : 'It is in the vault of Old Man Harrow.', $do === 'pocket' ? ['money' => $sum] : []);
    }
}
echo '<h3>Under Blackfin Rock</h3>' . rock_room($said, request_csrf_code('rock'));
$h->endpage();
