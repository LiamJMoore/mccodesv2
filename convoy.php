<?php
declare(strict_types=1);
/**
 * LMCodes: the night roads. The map with one's own lorry on it, the loads that are on the road tonight, one of them looked into, the way
 * to send something oneself, and the yard. The rules are in engine/mods/Convoy.php and the files it names, the pieces of page in ConvoyView.php.
 */
global $db, $ir, $userid, $h, $set;
require_once('globals.php');
convoy_tick();
$userid = (int)$userid;
$said = '';
$see = in_choice('see', ['road', 'send', 'yard'], 'road', $_GET);
$key = in_str('r', 12, '', $_GET);
$level = (int)$ir['level'];
if (!convoy_any()) {
    page_stop('No roads', 'There are not enough towns in this country for anybody to drive between them at night.', 'map');
}
$from = in_int('from', 0, $_GET);
$to = in_int('to', 0, $_GET);
$good = in_choice('good', array_keys(convoy_words()['goods']), 'drink', $_GET);
$yard = in_choice('yard', ['gang', 'own'], (int)$ir['gang'] > 0 ? 'gang' : 'own', $_GET);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_str('do', 12, '', $_POST);
    $key = in_str('r', 12, '', $_POST);
    $yard = in_choice('yard', ['gang', 'own'], 'own', $_POST);
    $done = '';
    $title = 'Done';
    $orders = ['stop' => in_str('stop', 8, '', $_POST), 'look' => in_str('look', 8, '', $_POST), 'take' => in_str('take', 8, '', $_POST), 'lie' => in_int('lie', 0, $_POST), 'law' => in_str('law', 8, '', $_POST), 'strangers' => in_str('strangers', 8, '', $_POST), 'trouble' => in_str('trouble', 8, '', $_POST)];
    $party = ['trick' => in_str('trick', 8, '', $_POST), 'post' => in_str('post', 8, '', $_POST), 'cut' => in_int('cut', 0, $_POST), 'read' => in_str('read', 8, '', $_POST), 'end' => in_str('end', 8, '', $_POST)];
    $share = in_choice('share', ['none', 'gang'], 'none', $_POST);
    if (!verify_csrf_code('convoy', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
        $why = '';
    } else {
        switch ($do) {
            case 'send':
                $see = 'send';
                $from = in_int('from', 0, $_POST);
                $to = in_int('to', 0, $_POST);
                $good = in_choice('good', array_keys(convoy_words()['goods']), '', $_POST);
                $ways = isset(MCC_CONVOY_TOWNS[$from], MCC_CONVOY_TOWNS[$to]) ? convoy_ways($from, $to) : [];
                $list = fn (string $k, int $i): string => is_array($_POST[$k] ?? null) && is_string($_POST[$k][$i] ?? null) ? $_POST[$k][$i] : '';
                $cars = [];
                foreach ([1, 2, 3] as $i) {
                    $cars[$i] = [ctype_digit($list('lorry', $i)) ? (int)substr($list('lorry', $i), 0, 9) : 0, ctype_digit($list('driver', $i)) ? (int)substr($list('driver', $i), 0, 9) : 0, $list('load', $i) === 'goods' ? 1 : 0];
                }
                $decoy = in_str('decoy', 2, '', $_POST);
                $why = convoy_send($userid, ['yard' => $yard, 'from' => $from, 'to' => $to, 'good' => $good, 'size' => in_str('size', 5, '', $_POST), 'way' => $ways[in_int('way', 9, $_POST)] ?? [], 'decoy' => $decoy === '' ? [] : ($ways[(int)$decoy] ?? ['nowhere']), 'cars' => $cars,
                    'man' => in_int('man', 0, $_POST), 'ahead' => in_int('ahead', 0, $_POST) === 1, 'insured' => in_int('insured', 0, $_POST) === 1, 'orders' => $orders, 'ask' => in_int('ask', 0, $_POST) === 1, 'delay' => in_int('delay', 0, $_POST), 'share' => $share]);
                if ($why === null) {
                    [$see, $key, $title, $done] = ['road', '', 'It is loaded', 'The sheets are tied down. Now it is a matter of what is on the road, and who.'];
                } else {
                    $good = $good === '' ? 'drink' : $good;
                }
                break;
            case 'join':
                $why = convoy_join($userid, $key);
                [$title, $done] = ['You are in', 'Your crates are the ones at the back.'];
                break;
            case 'unload':
                $why = convoy_unload($userid, $key);
                $done = 'It is all back on the floor of the shed, and the money is back in your pocket.';
                $key = '';
                break;
            case 'orders':
                $why = convoy_reorder($userid, $key, $orders, in_int('ask', 0, $_POST) === 1);
                $done = 'Somebody at a crossroads will hand it to them through the window.';
                $key = '';
                break;
            case 'answer':
                $why = convoy_answer($userid, $key, in_str('ev', 12, '', $_POST), in_str('way', 10, '', $_POST));
                $key = '';
                break;
            case 'press':
                $why = convoy_press($userid, $key, in_int('turn', 99, $_POST), in_str('move', 8, '', $_POST));
                $key = '';
                break;
            case 'ask':
                $why = convoy_ask($userid, $key, in_str('what', 20, '', $_POST));
                break;
            case 'wait':
                $why = convoy_wait($userid, $key, in_str('road', 10, '', $_POST), $party, $share);
                [$title, $done] = ['Not a sound', 'The hedge is wet, and there is a cow. Now you wait.'];
                break;
            case 'waitjoin':
                $why = convoy_wait_join($userid, $key, in_int('wait', 0, $_POST));
                [$title, $done] = ['You are in', 'They make room. There is not much.'];
                break;
            case 'waitplan':
                $why = convoy_wait_plan($userid, $key, $party);
                $done = 'It goes along the ditch from mouth to ear. You hope it arrives as it left.';
                break;
            case 'waitleave':
                $why = convoy_wait_leave($userid, $key);
                $done = 'You get up. The cow watches you go.';
                break;
            case 'buy':
                $see = 'yard';
                $why = convoy_buy($userid, $yard, in_str('sort', 8, '', $_POST));
                $done = 'It is in the yard, dripping.';
                break;
            case 'mend':
                $see = 'yard';
                $why = convoy_mend($userid, $yard, in_int('id', 0, $_POST));
                $done = 'It starts at the first turn, and everybody pretends that it always did.';
                break;
            case 'hire':
                $see = 'yard';
                $why = convoy_hire($userid, $yard, in_int('which', 0, $_POST));
                $done = 'They hang their coat by the stove.';
                break;
            case 'sack':
                $see = 'yard';
                $why = convoy_sack($userid, $yard, in_int('id', 0, $_POST));
                $done = 'They take their mug with them.';
                break;
            default:
                $why = 'Nobody on these roads does that.';
        }
    }
    $said = $said !== '' ? $said : ($why !== null ? play_outcome('info', 'Not that', e($why)) : ($done !== '' ? play_outcome('win', $title, e($done)) : ''));
    player_refresh();
}

$now = time();
$token = convoy_token();
$rev = (int)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_convoy_rev'", [], 0);
$me = convoy_me($userid);
$slots = range(max(1, convoy_slot($now) - 4), convoy_slot($now) + 2);
$r = $key !== '' ? convoy_find($key) : null;
if ($key !== '' && $r === null) {
    $said .= play_outcome('info', 'No such run', 'Either it was never there, or it is long over.');
}

// one's own night, everybody else's, and what is over
$mine = null;
$board = [];
if ($see === 'road' && $r === null) {
    $in = implode(', ', array_fill(0, count($slots), '?'));
    $rows = convoy_runs("`slot` IN ({$in}) OR (`state` IN ('plan', 'road', 'ask', 'hold') AND (`id` = ? OR `id` = (SELECT `run` FROM `v4_convoy_waits` WHERE `id` = ?) OR (`slot` IS NULL AND (`listed` = 1 OR (`gang` > 0 AND `gang` = ?)))))", [...$slots, $me['run'], $me['wait'], (int)$ir['gang']]);
    $has = array_column($rows, null, 'slot');
    foreach ($slots as $n) {
        $x = $has[$n] ?? convoy_haulage($n);
        if ($x['id'] === 0 && $x['leaves'] + convoy_length($x) > $now) {
            $rows[-$n] = $x;
        }
    }
    foreach ($rows as $x) {
        [$side] = convoy_side($x, $userid);
        if ($side !== '' && !in_array($x['state'], ['done', 'off'], true) && ($x['id'] === $me['run'] || isset($x['waits'][$me['wait']]))) {
            $mine = $x;
        } elseif (!in_array($x['state'], ['done', 'off'], true)) {
            $board[] = $x;
        }
    }
    usort($board, fn (array $a, array $b): int => [$a['slot'] !== null, abs($a['leaves'] - $now)] <=> [$b['slot'] !== null, abs($b['leaves'] - $now)]);
    $board = array_slice($board, 0, 14);
}
$show = $mine ?? $r;
[$side, $w] = $show !== null ? convoy_side($show, $userid) : ['', null];
$over = $show !== null && ($show['state'] === 'done' || ($side === 'r' && $w['state'] === 'done'));

$art = ['towns' => convoy_towns(), 'phase' => art_phase($now), 'talk' => convoy_talk()];
$was = null;
$panel = '';
if ($see === 'yard' || $level < MCC_CONVOY_LEVEL && $see === 'send') {
    if ($level < MCC_CONVOY_LEVEL) {
        $panel = '<h3>The yard</h3><p>There is a chain on the gate until you are level ' . MCC_CONVOY_LEVEL . '. You can look through it. There is a van, and it is yours when you come back.</p>';
    } else {
        $yard = (int)$ir['gang'] > 0 ? $yard : 'own';
        $panel = convoy_yard_html($ir, $yard, convoy_yard_open(...convoy_yard_of($yard, (int)$ir['gang'], $userid)), $token);
    }
} elseif ($see === 'send') {
    $two = isset(MCC_CONVOY_TOWNS[$from], MCC_CONVOY_TOWNS[$to]) && $from !== $to && in_int('again', 0, $_GET) === 0;
    if ($me['run'] || $me['wait'] || $me['free_at'] > $now) {
        $panel = '<h3>Send a load</h3><p>' . ($me['run'] || $me['wait'] ? "You have something on tonight already. <a href='convoy.php'>Go and look at it</a>." : 'You have had your night on the road. You are fit for another ' . (date('Y-m-d', $me['free_at']) === date('Y-m-d') ? 'at ' : 'tomorrow, at ') . date('H:i', $me['free_at']) . ".</p><p>Meanwhile the lorries could do with <a href='convoy.php?see=yard'>looking at</a>.") . '</p>';
    } elseif ($two) {
        $yard = (int)$ir['gang'] > 0 ? $yard : 'own';
        $panel = convoy_send_html($ir, $me, $yard, $from, $to, $good, convoy_yard_open(...convoy_yard_of($yard, (int)$ir['gang'], $userid)), $token, ['way' => in_int('way', 0, $_POST)]);
        $art = ['way' => convoy_ways($from, $to)[min(in_int('way', 0, $_POST), count(convoy_ways($from, $to)) - 1)], 'from' => $from, 'to' => $to] + $art;
    } else {
        $panel = convoy_choose_html($ir, $from ?: 2, $to ?: 3, $good);
    }
} elseif ($show !== null && $over && $side !== '') {
    $panel = "<p class='back'><a href='convoy.php'>All the roads</a></p>" . convoy_over_html($show, $userid);
    $art = ['way' => $show['plan']['way'], 'decoy' => $show['plan']['decoy'], 'from' => $show['origin'], 'to' => $show['dest'], 'mine' => $side === 'r' ? $w['road'] : ''] + $art;
} elseif ($show !== null && $side === 'c') {
    $at = convoy_where($show, $now);
    // where it was when they last looked: "run:then:last:when"
    [$id, $then, $last, $when] = array_map('floatval', explode(':', $me['seen'])) + [0.0, 0.0, 0.0, 0.0];
    [$then, $last, $when] = (int)$id === $show['id'] ? ($now - $when >= 300 ? [$last, $at['pos'], $now] : [$then, $at['pos'], $when]) : [0.0, $at['pos'], $now];
    $was = min($at['pos'], $then);
    $db->exec('UPDATE `v4_convoy_players` SET `seen` = ? WHERE `userid` = ?', [implode(':', [$show['id'], round($then, 4), round($last, 4), (int)$when]), $userid]);
    $car = $show['plan']['cars'][1];
    $art = ['way' => $show['plan']['way'], 'decoy' => $show['plan']['decoy'], 'from' => $show['origin'], 'to' => $show['dest'], 'pos' => $at['pos'], 'was' => $was, 'rate' => $at['rate'], 'rolls' => $at['rolls'], 'sort' => $car['sort'], 'paint' => convoy_paint($car['name']),
        'label' => 'Your lorries on the way from ' . convoy_town($show['origin']) . ' to ' . convoy_town($show['dest'])] + $art;
    $panel = convoy_run_html($show, $userid, $token, $was);
} elseif ($show !== null && $side === 'r') {
    $panel = $show['state'] === 'hold' && $w['id'] === $show['wait'] ? '<h3>' . ucfirst(e(convoy_place($w['road']))) . '</h3><p>' . e(MCC_CONVOY_ROADS[$w['road']]['line']) . '</p>' : convoy_waiting_html($show, $w, $userid, convoy_signs($show, $userid), $token);
    $art = ['mine' => $w['road'], 'from' => $show['origin']] + $art;
} elseif ($show !== null && $show['gang'] > 0 && $show['gang'] === (int)$ir['gang']) {
    $room = convoy_room_for($show['plan']['cars']) - count($show['crew']);
    $costs = convoy_costs($show['plan']);
    $put = convoy_put(max(MCC_CONVOY_LEVEL, $level), $show['plan']['size'] ?? 'full');
    $panel = "<p class='back'><a href='convoy.php'>All the roads</a></p><h3>" . e(convoy_called($show)) . "</h3><p class='cv-now'>Your own gang's lorries. " . ($show['state'] === 'plan' ? 'They leave at ' . date('H:i', $show['leaves']) . '.' : 'They are on the road.') . '</p>' . convoy_column_html($show)
        . ($show['state'] === 'plan' && $show['share'] === 'gang' && $room > 0 ? '<p>There is room for ' . ($room === 1 ? 'one more share' : "{$room} more shares") . '. It fetches ' . $show['margin'] . '% more at the other end.</p>' . play_form('convoy.php', 'convoy', "<button class='btn big'>Put " . money_formatter($put + intdiv($put * $costs, 100)) . ' on it</button>', ['do' => 'join', 'r' => convoy_key($show)], '', $token) : '<p>There is no room on them for anybody else.</p>');
    $art = ['way' => $show['plan']['way'], 'from' => $show['origin'], 'to' => $show['dest']] + $art;
} elseif ($show !== null) {
    $signs = convoy_signs($show, $userid);
    $panel = convoy_target_html($show, $ir, $me, $signs, $token);
    $known = array_filter(array_keys($signs), fn (string $k): bool => str_starts_with($k, 'watch_'));
    $yes = array_values(array_map(fn (string $k): string => substr($k, 6), array_filter($known, fn (string $k): bool => str_starts_with($signs[$k], 'Yes'))));
    $art = ['from' => $show['origin'], 'to' => isset($signs['to']) ? $show['dest'] : 0, 'yes' => $yes, 'no' => array_values(array_diff(array_map(fn (string $k): string => substr($k, 6), $known), $yes))] + $art;
} else {
    $free = $me['free_at'] <= $now;
    $panel = "<h3>The night roads</h3><p class='cv-lede'>After dark everything worth having goes by lorry, without papers, on roads that somebody else is lying beside.</p>"
        . ($level < MCC_CONVOY_LEVEL ? '<p>At level ' . MCC_CONVOY_LEVEL . ' there will be a van in the yard with your name on the key. Until then you can listen.</p>'
        : ($free ? "<div class='cv-two'><a class='cv-way' href='convoy.php?see=send'><b>Send a load</b><span>Buy it here, sell it there, and choose the road, the lorries, the lies and the hour.</span></a><a class='cv-way' href='#cv-board'><b>Wait for one</b><span>Pick somebody else's. Find out what you can. Then guess which hedge.</span></a></div>"
            : '<p>You have had your night on the road. You are fit for another ' . (date('Y-m-d', $me['free_at']) === date('Y-m-d') ? 'at ' : 'tomorrow, at ') . date('H:i', $me['free_at']) . '.</p>'))
        . ($me['runs'] + $me['robbed'] > 0 ? "<p class='quiet'>{$me['runs']} run" . ($me['runs'] === 1 ? '' : 's') . " so far, {$me['clean']} of them with nothing missing. You have seen people off {$me['beat']} time" . ($me['beat'] === 1 ? '' : 's') . ", and robbed {$me['robbed']}.</p>" : '');
}
$follows = $side !== '' && !$over && $see === 'road';
$hold = $follows && $show['state'] === 'hold' && ($side === 'c' || $w['id'] === $show['wait']);

echo convoy_tabs_html($see) . $said . "<div class='cv" . ($see === 'yard' ? ' yard' : '') . "' id='cv'" . ($follows ? " data-live-key='convoy' data-rev='{$rev}'" : '') . '>';
if ($hold) {
    echo convoy_hold_html($show, $side, $token);
}
if ($see !== 'yard') {
    echo "<div class='cv-top'><div class='cv-sheet'>" . convoy_map_art($art) . "</div><div class='cv-side'>{$panel}</div></div>";
} else {
    echo $panel;
}
if ($see === 'road' && $r === null) {
    $past = convoy_runs("`id` IN (SELECT `run` FROM (SELECT `run` FROM `v4_convoy_crew` WHERE `userid` = ? ORDER BY `joined` DESC LIMIT 7) AS `x`) AND (`state` = 'done' OR `id` <> ?)", [$userid, $mine['id'] ?? 0]);
    echo "<div class='cv-foot' id='cv-board'>" . convoy_board_html($board, $me, $ir) . '<div>' . convoy_talk_html($me) . convoy_past_html(array_reverse(array_filter($past, fn (array $x): bool => $x['id'] !== ($mine['id'] ?? 0))), $userid) . '</div></div>';
}
echo '</div>' . convoy_how_html($ir);
$h->endpage();
