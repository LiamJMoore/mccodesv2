<?php
declare(strict_types=1);
/**
 * LMCodes: the Night Mail. The train as it is now, the board, one train with the way into it on either side, and how a robbery went.
 * The rules are in engine/mods/Rail.php and RailRun.php, the pieces of page in RailView.php, the drawings in RailArt.php.
 */
global $db, $ir, $userid, $h, $set;
require_once('globals.php');
rail_tick();
$userid = (int)$userid;
$said = '';
$n = in_int('n', 0, $_GET);
$asked = $n > 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_str('do', 12, '', $_POST);
    $n = in_int('n', 0, $_POST);
    $list = function (string $k, array $from): array {
        return array_values(array_filter(is_array($_POST[$k] ?? null) ? $_POST[$k] : [], fn ($v): bool => is_string($v) && in_array($v, $from, true)));
    };
    $done = '';
    if (!verify_csrf_code('train', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
        $why = '';
    } else {
        $share = in_choice('share', ['none', 'gang', 'open'], 'none', $_POST);
        $cars = array_map('strval', array_keys(MCC_RAIL_CARS));
        switch ($do) {
            case 'move':
                $why = rail_do($userid, $n, in_int('band', 0, $_POST), in_int('beat', -1, $_POST), in_str('key', 8, '', $_POST));
                break;
            case 'guard':
                $why = rail_guard($userid, $n, $share);
                $done = 'It is your train. The orders are below: they stand if you leave them, but they are nobody\'s idea of clever.';
                break;
            case 'plan':
                $men = [];
                foreach (['e', 'r', 1, 2, 3, 4, 5] as $p) {
                    $men[$p] = is_array($_POST['men'] ?? null) && is_string($_POST['men'][$p] ?? null) && ctype_digit($_POST['men'][$p]) ? min(99, (int)$_POST['men'][$p]) : -1;
                }
                $why = rail_guard_plan($userid, $n, ['men' => $men, 'real' => in_int('real', 0, $_POST), 'strong' => in_int('strong', 0, $_POST), 'story' => in_int('story', 0, $_POST), 'kit' => $list('kit', array_keys(MCC_RAIL_WARES)), 'alarm' => in_str('alarm', 8, '', $_POST), 'look' => max(1, min(5, in_int('look', 1, $_POST)))]);
                $done = 'They nod, and go to their places.';
                break;
            case 'word':
                $why = rail_word($userid, $n);
                break;
            case 'unguard':
                $why = rail_guard_leave($userid, $n);
                $done = 'You hand back the papers, and get your bond in the same envelope.';
                break;
            case 'band':
                $place = in_choice('place', array_keys(MCC_RAIL_PLACES), '', $_POST);
                $why = rail_band($userid, $n, $place, ['junction' => 'points', 'water' => 'wait'][$place] ?? 'flag', $share);
                $done = 'You know where you will be standing. Now find out what you will be standing in front of.';
                break;
            case 'joinband':
                $why = rail_band_join($userid, $n, in_int('band', 0, $_POST));
                $done = 'You are in.';
                break;
            case 'unband':
                $why = rail_band_leave($userid);
                $done = 'You go home. It goes by without you, on time.';
                break;
            case 'look':
                $why = rail_scout($userid, in_choice('what', array_keys(MCC_RAIL_LOOKS), '', $_POST));
                break;
            case 'bandplan':
                $why = rail_band_plan($userid, ['how' => in_str('how', 8, '', $_POST), 'door' => in_int('door', 0, $_POST), 'kit' => $list('kit', array_keys(MCC_RAIL_KIT)), 'aims' => array_map('intval', array_values(array_unique($list('aim', $cars)))), 'style' => in_str('style', 8, '', $_POST), 'spare' => in_int('spare', -1, $_POST)]);
                $done = 'Everybody says it back to you, once.';
                break;
            default:
                $why = 'Nobody on this railway does that.';
        }
    }
    $said = $said !== '' ? $said : ($why !== null ? play_outcome('info', 'Not that', e($why)) : ($done !== '' ? play_outcome('win', 'Done', e($done)) : ''));
    player_refresh();
    $asked = !in_array($do, ['unguard', 'unband', 'move'], true);
}
$token = rail_token();
$slot = rail_slot();
$rev = (int)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_rail_rev'", [], 0);
$me = rail_me($userid);

$band = in_int('band', 0, $_GET);
if ($band > 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $of = (int)$db->value("SELECT `train` FROM `v4_rail_bands` WHERE `id` = ? AND `state` = 'done'", [$band], 0);
    if ($of === 0) {
        page_stop('Nothing on paper', 'Either it is not over yet, or it never happened. The company says the second.', 'alert', 'train.php', 'The Night Mail');
    }
    $t = rail_trains([$of])[$of];
    echo "<p class='back'><a href='train.php'>The Night Mail</a></p>" . rail_report_html($t, $t['bands'][$band], $userid, is_staff());
    $h->endpage();
    exit;
}

$range = range(max(1, $slot - 1), $slot + MCC_RAIL_AHEAD - 1);
$all = rail_trains(array_values(array_unique([...$range, ...($me['train'] > 0 ? [$me['train']] : []), ...($asked && $n > 0 && $n < $slot && $n > $slot - 200 ? [$n] : [])])));
if ($asked && !isset($all[$n])) {
    $asked = false;
    $said .= play_outcome('info', 'Not on the board', 'There is no such train, or not yet.');
}
$n = $asked || ($n > 0 && isset($all[$n]) && $_SERVER['REQUEST_METHOD'] === 'POST' && ($do ?? '') === 'move') ? $n : rail_pick($all, $userid);
$t = $all[$n];
[$side, $mine] = rail_side($t, $userid);
$own = $me['train'] > 0 && $me['train'] !== $n ? $all[$me['train']] ?? null : null;

echo $said;
if ($own !== null) {
    $ob = rail_side($own, $userid)[1];
    echo "<p class='rl-own'>" . ui_icon('clock', 18) . '<span>' . ($ob === null ? 'You are guarding ' : 'You mean to rob ') . e(rail_name($own)) . ($ob !== null ? ' at ' . e($own['spots'][$ob['place']]['name']) . ', ' . date('H:i', $ob['starts']) : '') . ".</span><a class='btn ghost' href='train.php?n={$own['n']}'>" . ($ob === null ? 'Your orders' : 'Your plan') . '</a></p>';
}
echo rail_live_html($t, $userid, $token, $rev);
if ($side === 'g' && !$t['done'] && time() < $t['dep']) {
    echo rail_guard_desk($t, $userid, $token, $me);
} elseif ($side === 'r' && $mine['state'] === 'plan') {
    echo rail_band_desk($t, $mine, $userid, $token, $me);
} elseif ($side === '' && !$t['done'] && rail_where($t, time())['band'] === null) {
    echo rail_offer_html($t, $ir, $token, $me);
} elseif ($t['done'] && isset($t['result']['players'][$userid])) {
    $p = $t['result']['players'][$userid];
    echo "<section class='rl-desk'><h4>The company's account of it</h4><p>It came in with {$t['left']}% of what it carried" . ($t['late'] >= 60 ? ', ' . intdiv($t['late'], 60) . ' minutes late' : '') . '. Fee ' . money_formatter($p['fee']) . ($p['bonus'] > 0 ? ', and ' . money_formatter($p['bonus']) . ' for the trouble' : '') . '. Your bond came back' . ($p['lost'] > 0 ? ' less ' . money_formatter($p['lost']) : ' whole') . '.</p>' . implode('', array_map(fn (array $b): string => replay_link('train', $b['id'], 'Make a film of ' . e($t['spots'][$b['place']]['name'])) . ' ', array_filter($t['bands'], fn (array $b): bool => $b['state'] === 'done'))) . '</section>';
}
echo rail_board_html($all, $n, $me);
$w = rail_where($t, time());
$good = $me['robbed'] + $me['safe'] > 0 ? "<p>You have brought in {$me['safe']} and robbed {$me['robbed']}" . ($me['unseen'] > 0 ? ", {$me['unseen']} of them without anybody noticing until the next station" : '') . '.</p>' : '';
echo "<div class='rl-foot'><section><h4>The line</h4>" . rail_map_art($t, $w['part'], $w['band'] !== null) . "</section><section><h4>What became of the others</h4>" . rail_past_html($userid) . $good . "</section></div>
<details class='rl-how'><summary>How it works</summary><ul>
<li>A train leaves every two hours, and goes up and down the country for ever. You can take one side of one train every 20 hours. You do not have to be in the same city.</li>
<li>During a robbery both sides choose what to do each minute, at the same time, with " . MCC_RAIL_THINK . " seconds to think. If you are not there, your people follow the orders you left. You lose nothing by being away but the chance to change your mind.</li>
<li>One robber has three hired hands. More players make more hands, and smaller shares. The guards have six men, and one more for each player after the captain.</li>
<li>If nobody takes the contract, the company's captains guard the train. If no player robs it, a gang of residents may. Both are played by the computer, by the same rules, and know no more than you would.</li>
<li>Guards can lose their bond, " . money_formatter(rail_bond(max(MCC_RAIL_LEVEL, (int)$ir['level']))) . " at your level, and never more. Robbers risk their brave, the night in jail, and being named: then you cannot guard a train for five days.</li>
<li>If the alarm was given you have to get away by road, and what you lose there depends on how you drive. Wages and ransoms are cash. Gold and paintings are hot, and go to <a href='score.php?see=take'>the fence</a>.</li>
<li>People of one gang, or one household, cannot be on opposite sides, or wait for one train in two places. The same captain and the same robber within a week is worth half.</li></ul></details>";
$h->endpage();
