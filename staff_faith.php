<?php
declare(strict_types=1);
/**
 * LMCodes: staff, the desk of whoever the residents pray to (engine/mods/Faith.php). What they ask for, who believes what, the chapels, the omens, and what was done about any of it.
 * What it looks like is engine/mods/FaithRoom.php. Every act is a function of FaithPrayers.php or FaithHand.php that asks again under its locks and writes its own line; this page only passes on what they say.
 */
global $db, $h, $userid;
require_once('sglobals.php');
staff_need('administrator');
$v = in_choice('v', array_keys(MCC_FAITH_ROOM), '', $_GET);
$by = ['kind' => in_choice('kind', array_keys(MCC_PRAYERS), '', $_GET), 'faith' => max(0, in_int('faith', 0, $_GET)), 'city' => max(0, in_int('city', 0, $_GET))];
$per = MCC_FAITH_ROOM_SHOWN[$v === 'done' ? 1 : 0];
$st = intdiv(min(1000000, in_int('st', 0, $_GET)), $per) * $per;
$me = (int)$userid;
$said = '';
if (staff_sent('staff_faith', $said)) {
    $do = in_choice('do', ['answer', 'refuse', 'sign', 'prophet', 'found', 'omen'], '', $_POST);
    $id = in_int('id', 0, $_POST);
    [$title, $r] = match ($do) {
        'answer' => ['It is answered', faith_prayer_answer($id, $me)],
        'refuse' => ['You have said no', faith_prayer_refuse($id, $me)],
        'sign' => ['It has been seen', faith_prayer_sign($id, in_str('sign', 20, '', $_POST), $me)],
        'prophet' => ['They woke up sure of it', faith_prophet(in_int('faith', 0, $_POST), in_int('who', 0, $_POST), $me)],
        'found' => ['There is a new faith', faith_found(trim(in_str('name', 60, '', $_POST)), in_str('creed', 10, '', $_POST), trim(in_str('line', 190, '', $_POST)), in_int('city', 0, $_POST), $me)],
        'omen' => ['It is in the sky', faith_omen(in_str('omen', 20, '', $_POST), in_int('city', 0, $_POST), $me)],
        default => ['', ['ok' => false, 'why' => 'Nothing was asked for.']],
    };
    $said = $r['ok'] ? play_outcome('win', $title, e((string)($r['said'] ?? ''))) : play_outcome('info', 'It stays as it was', e((string)($r['why'] ?? 'Nobody can say why.')));
    faiths(true);
    faith_chapels(true);
    $r['ok'] && $do === 'found' && $_POST = [];          // the form is empty again, and what was typed is only kept when it was refused
}
echo faith_room($v, $said, $by, $st, in_int('f', 0, $_GET), request_csrf_code('staff_faith'));
$h->endpage();
