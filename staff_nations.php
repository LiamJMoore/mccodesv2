<?php
declare(strict_types=1);
/**
 * LMCodes: staff, the cities and what they are to each other (engine/mods/Nation.php). An administrator sees every pair at once here, and can stir or settle any of it. What it looks like is in engine/mods/NationView.php.
 * Every act is a lever of one of the parts, which asks again under its own locks; nation_pull() writes the staff log. The heavy ones are asked twice.
 */
global $db, $h, $ir;
require_once('sglobals.php');
staff_need('administrator');
$me = (int)$ir['userid'];
$where = nation_show_where('staff_nations.php', MCC_NATION_ROOMS);
$said = '';
$look = null;
if (staff_sent('staff_nations', $said)) {
    $key = in_str('lever', 40, '', $_POST);
    $l = $GLOBALS['mcc_nation_levers'][$key] ?? null;
    $args = nation_args(['a' => in_int('a', 0, $_POST), 'b' => in_int('b', 0, $_POST), 'id' => in_int('id', 0, $_POST), 'arg' => in_str('arg', 24, '', $_POST)]);
    if (preg_match('/^(\d{1,9})-(\d{1,9})$/', in_str('way', 20, '', $_POST), $m)) {          // two cities are known, and which of them begins was asked
        [$args['a'], $args['b']] = [(int)$m[1], (int)$m[2]];
    }
    $why = $l === null ? 'Nothing was asked for.' : null;
    if ($l !== null && $l['heavy'] && in_int('sure', 0, $_POST) !== 1) {
        $why = nation_bar($key, $args);
        $look = $why === null ? [$key, $args] : null;
    } elseif ($l !== null) {
        $r = nation_pull($key, $args, $me);
        $why = $r['ok'] ? null : $r['why'];
        $said = $r['ok'] ? play_outcome('win', 'It is done', e($r['said'])) : '';
    }
    if ($look === null) {
        nation_show_then('staff_nations', $where['to'], $why === null ? $said : play_outcome('info', 'Not now', e($why)), $me);
    }
}
$said .= nation_show_said('staff_nations', $me);
echo "<link rel='stylesheet' href='" . ui_file('css/page/nations.css') . "' />" . nation_show_staff($where, $said, request_csrf_code('staff_nations'), $look);
$h->endpage();
