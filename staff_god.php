<?php
declare(strict_types=1);
/**
 * LMCodes: staff, The Hand (engine/mods/God.php). An administrator sees the whole city from here, has a door to every page of this kind, and reaches into the life of one resident at a time.
 * One address and five things to look at: the world now (nothing), one life (?who=, with &do= for one power held over it), one story (?act=), the chosen one (?at=chosen) and what came of it all (?at=book).
 * ?q= finds somebody. What it looks like is GodHtml.php, what it reads GodView.php. Everything that is done is a function of The Hand's own files, which asks again under its locks and writes its own line in the staff log.
 */
global $db, $h, $ir;
require_once('sglobals.php');
staff_need('administrator');
$me = (int)$ir['userid'];
$said = '';
$who = in_int('who', 0, $_GET);
$reach = null;                              // [the power, god_args(), what was typed for the other one, those it could be, the second look or null]
if (staff_sent('staff_god', $said)) {
    [$ok, $why, $title, $done, $act] = [false, 'Nothing was asked for.', 'It is done', '', 0];
    $do = in_choice('do', ['power', 'stop', 'choose', 'unchoose'], '', $_POST);
    $key = in_str('key', 12, '', $_POST);
    if ($do === 'power' && isset(god_powers()[$key])) {
        $p = god_powers()[$key];
        [$other, $typed, $could, $why] = [0, '', [], null];
        if (in_array('other', $p['fields'], true)) {
            $typed = in_str('other', 60, '', $_POST);
            $typed = $typed !== '' ? $typed : in_str('pick', 12, '', $_POST);
            [$other, $why, $could] = god_room_named($typed);
            $why = $other > 0 ? null : $why;
        }
        $arg = in_array('arg', $p['fields'], true) ? in_str('arg', 20, '', $_POST) : '';
        $sum = 0;
        if (in_array('sum', $p['fields'], true)) {
            $raw = str_replace([',', ' ', '$'], '', in_str('sum', 20, '', $_POST));
            $why ??= $raw !== '' && (!ctype_digit($raw) || strlen($raw) > 12) ? 'That is not a sum of money.' : null;
            $sum = $why === null ? (int)$raw : 0;
        }
        $plan = null;
        if ($why === null && $p['heavy'] && in_int('confirm', 0, $_POST) !== 1) {
            ['why' => $why, 'lines' => $plan] = god_room_try(fn (): array => god_plan($key, god_args($who, $other, $arg, $sum))) + ['lines' => null];
        } elseif ($why === null) {
            $did = god_room_try(fn (): array => god_do($key, $who, $me, $other, $arg, $sum));
            [$ok, $why, $title, $done, $act] = [$did['ok'], $did['why'] ?? null, $did['title'] ?? '', $did['said'] ?? '', $did['id'] ?? 0];
        }
        if ($why === 'Choose one of those that are offered.' && $other > 0 && $arg !== '') {          // it was offered, but not with that one
            $why = 'Not that with those two, as they are. Take something else, or somebody else.';
        }
        if (!$ok && ($why === null || array_filter($p['fields']))) {              // a second look, or the form again with what was typed in it
            $reach = [$key, ['id' => $who, 'other' => $other, 'arg' => $arg, 'sum' => $sum], $typed, $other > 0 ? [] : $could, $why === null ? $plan : null];
        }
        $ok = $ok || $why === null;
    } elseif ($do === 'stop') {
        $act = in_int('act', 0, $_POST);
        $did = god_room_try(fn (): array => ['ok' => ($no = god_stop($act)) === null, 'why' => $no]);
        [$ok, $why, $title, $done] = [$did['ok'], $did['why'], 'Let go', 'What has happened has happened, and nobody is put back where they were.'];
    } elseif ($do === 'choose') {
        $did = god_room_try(fn (): array => god_choose($who, $me));
        [$ok, $why, $title, $done] = [$did['ok'], $did['why'] ?? null, 'Chosen', $did['said'] ?? 'Their life is set down from here on. They will never know.'];
        $_GET = $ok ? ['at' => 'chosen'] : $_GET;
        $who = $ok ? 0 : $who;
    } elseif ($do === 'unchoose') {
        $did = god_room_try(fn (): array => ['ok' => ($no = god_unchoose($me)) === null, 'why' => $no]);
        [$ok, $why, $title, $done] = [$did['ok'], $did['why'], 'Let go', 'Nobody is watching them any more.'];
    }
    if ($reach === null || $reach[4] === null) {
        $said = $ok ? play_outcome('win', e($title), e($done) . ($act > 0 && $do === 'power' ? " <a href='staff_god.php?act={$act}'>Follow it</a>" : '')) : play_outcome('info', 'Not that', e((string)$why));
    }
    if ($do === 'stop') {
        $_GET = ['act' => $act];
    }
}
$token = request_csrf_code('staff_god');
echo god_room_page($_GET, $who, $reach, $said, $token);
$h->endpage();
