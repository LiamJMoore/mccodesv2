<?php
declare(strict_types=1);
/**
 * LMCodes: staff, the wiretap (engine/mods/UnderworldRoom.php): everything the big gangs of residents and the bureau have in mind, and a hand in it. For administrators.
 * What it looks like is UnderworldRoom.php. Every act is a function of UnderworldHand.php, which asks whether a player could be touched, does it by the engine's own doors and writes its line in the staff log; this page only passes on
 * what they say.
 */
global $db, $h, $ir;
require_once('sglobals.php');
staff_need('administrator');
$at = in_choice('at', array_keys(MCC_UW_ROOM), 'board', $_GET);
$me = (int)$ir['userid'];
$said = '';
if (staff_sent('staff_under', $said)) {
    [$a, $b, $who] = [in_int('gang', 0, $_POST), in_int('other', 0, $_POST), in_int('who', 0, $_POST)];
    [$to, $on] = explode(':', in_str('to', 24, '', $_POST) . ':');           // bend:12 is on the payroll of gang 12
    [$aim, $for] = explode(':', in_str('aim', 32, '', $_POST) . ':');      // city:3, trade:garage, revenge:12, name:, chair:
    [$title, $done, $why] = match (in_choice('do', array_keys(MCC_UW_ROOM_SAID), '', $_POST)) {
        'tip' => uw_room_did('tip', uw_hand_tip($a, $me)),
        'warn' => uw_room_did('warn', uw_hand_warn($a, $me)),
        'raid' => uw_room_did('raid', uw_hand_raid($a, $me)),
        'drop' => uw_room_did('drop', uw_hand_drop($a, $me)),
        'arm' => uw_room_did('arm', uw_hand_arm($a, $to, $me)),
        'aim' => uw_room_did('aim', uw_hand_aim($a, $aim, [['city' => 'city', 'trade' => 'trade'][$aim] ?? 'target' => $aim === 'trade' ? $for : (int)$for], $me)),
        'help' => uw_room_did('help', uw_hand_push($a, true, $me)),
        'spoil' => uw_room_did('spoil', uw_hand_push($a, false, $me)),
        'firm' => uw_room_did('firm', uw_hand_grip($a, true, $me)),
        'loose' => uw_room_did('loose', uw_hand_grip($a, false, $me)),
        'heir' => uw_room_did('heir', uw_hand_heir($a, $who, $me)),
        'coup' => uw_room_did('coup', uw_hand_blow($a, 'coup', $who, $me)),
        'split' => uw_room_did('split', uw_hand_blow($a, 'split', $who, $me)),
        'ear' => uw_room_did('ear', uw_hand_ear($a, $to, $me)),
        'peace' => uw_room_did('peace', uw_hand_peace($a, $b, in_int('days', 0, $_POST), $me)),
        'apart' => uw_room_did('apart', uw_hand_apart($a, $b, $me)),
        'betray' => uw_room_did('betray', uw_hand_betray($a, $b, $me)),
        'table' => uw_room_did('table', uw_hand_table(in_int('city', 0, $_POST), $me)),
        'clear' => uw_room_did('clear', uw_hand_table_off($me)),
        'cop' => uw_room_did('cop', uw_hand_cop($who, $to, (int)$on, $me)),
        default => ['', '', 'Nothing was asked for.'],
    };
    $said = $why === null ? play_outcome('win', $title, e($done)) : play_outcome('info', 'It was not to be', e($why));
}
echo uw_room($at, $said, request_csrf_code('staff_under'));
$h->endpage();
