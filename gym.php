<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * The gym: pick a stat, press how much. The work is in engine/mods/Gym.php.
 */
$macropage = 'gym.php';
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom(['hospital']);
$jail = (int)$ir['jail'] > 0;
$said = '';
$pick = isset($_POST['stat']) && is_string($_POST['stat']) && isset(MCC_GYM_STATS[$_POST['stat']]) ? $_POST['stat'] : 'Strength';
$trained = 0;
if (isset($_POST['stat'])) {
    $times = in_int('amnt', 0, $_POST);
    [$stat, , $one, $many, $words] = MCC_GYM_STATS[$pick];
    if (!verify_csrf_code('gym_train', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($_POST['stat'] !== $pick) {
        $said = play_outcome('info', 'Wrong machine', 'This stat cannot be trained here.');
    } elseif ($times < 1) {
        $said = play_outcome('info', 'Nothing done', 'Choose how much to train.');
    } else {
        $gain = gym_train((int)$userid, $stat, $times);
        player_refresh();
        $trained = $gain === null ? 0 : $times;
    }
}
if (isset($_POST['wind'])) {
    $took = verify_csrf_code('gym_wind', in_str('verf', 64, '', $_POST)) ? wind_take((int)$userid) : -1;
    player_refresh();
    $said = match (true) {
        $took < 0 => play_expired(),
        $took === 0 => play_outcome('info', 'Nothing to take', (int)$ir['energy'] >= (int)$ir['maxenergy'] ? 'Your energy is full. What you have saved will keep.' : 'You have nothing saved up yet.'),
        default => play_outcome('win', 'Saved energy', 'You shake your arms out and find there was more in them.', ['energy' => $took]),
    };
}
$to = in_str(isset($_POST['join']) ? 'join' : 'at', 12, '', $_POST);
if (isset($_POST['join'])) {
    $ok = verify_csrf_code('gym_join', in_str('verf', 64, '', $_POST));
    $why = $ok ? gym_join((int)$userid, $to) : null;
    player_refresh();
    $said = match (true) {
        !$ok => play_expired(),
        $why !== null => play_outcome('info', 'Not yet', $why),
        default => play_outcome('win', 'You are in', MCC_GYMS[$to]['name'] . ' is yours for good. You train there from now on.', ['money' => -MCC_GYMS[$to]['fee']]),
    };
} elseif (isset($_POST['at'])) {
    $said = match (true) {
        !verify_csrf_code('gym_at', in_str('verf', 64, '', $_POST)) => play_expired(),
        $jail => play_outcome('info', 'Not from in here', 'You train where they put you.'),
        !gym_move((int)$userid, $to) => play_outcome('info', 'Not your gym', 'You have to join it first.'),
        default => '',                     // the room changes, and that says it
    };
}
$has = gym_card((int)$userid);             // once everything has been done that is going to be
$done = $has['done'];
if (isset($_POST['at'])) {
    $lean = MCC_GYMS[$has['here']]['adds'];
    $pick = count(array_keys($lean, max($lean), true)) === 1 ? array_keys(MCC_GYM_STATS)[array_search(max($lean), $lean, true)] : $pick;    // somebody who goes there means to train that
}
if (isset($_POST['stat']) && $said === '') {
    $new = array_filter(array_keys(MCC_GYMS), fn (string $g): bool => $trained > 0 && !isset($has['mine'][$g]) && $done['gym'] >= MCC_GYMS[$g]['train'] && $done['gym'] - $trained < MCC_GYMS[$g]['train']);
    $said = !$trained
        ? play_outcome('info', 'Out of breath', 'You do not have enough energy to train that much.')
        : play_outcome('win', number_format($trained) . ' ' . ($trained === 1 ? $one : $many) . ' done', $words . ($new ? ' You have trained enough for ' . MCC_GYMS[reset($new)]['name'] . '.' : ''), [$stat => round($gain, 2), 'energy' => -$trained]);
}
$here = $jail ? '' : $has['here'];
$kept = $has['kept'];
$energy = max(0, (int)$ir['energy']);
$will = max(0, (int)$ir['will']);
$worthy = family_will($userid, $will, (int)$ir['level']);            // what counts of it, for an heir in a grand house
$bonus = bonus_percent((int)$userid, 'gym_gain');
$ranks = gym_ranks((int)$userid);
$half = max(1, intdiv($energy, 2));
$kit = [                                   // the equipment, drawn
    'strength' => 'M8 30h64M16 18v24M10 22v16M64 18v24M70 22v16M22 24v12M58 24v12',
    'agility' => 'M10 46h48l12-32M66 14h-8M18 46v5M52 46v5M14 40h38M24 34h10M20 28h14',
    'guard' => 'M40 6v8M32 14h16l3 6v26a5 5 0 01-5 5H34a5 5 0 01-5-5V20zM29 26h22M29 40h22',
    'labour' => 'M8 32h26v20H8zM36 32h26v20H36zM22 10h26v20H22zM8 32l26 20M36 52l26-20M22 10l26 20'];

echo '<h3>' . ($jail ? 'Jail Gym' : 'Gym') . '</h3>';
if (!$jail) {
    $g = MCC_GYMS[$here];
    [$known, $title] = gym_known($has['mine'][$here]);
    echo gym_scenes() . "<div class='place-now'>" . gym_scene($here) . "<p><b>{$g['name']}</b><span>{$g['at']}</span></p><p class='known'>{$title}<span>" . number_format($has['mine'][$here]) . ' sessions here</span></p></div>' . ($said === '' ? resident_strip('train') : '');
}
echo "<div class='gym-said'>" . ($said !== '' ? $said
    : ($jail ? '<p>One bar, no plates, and somebody always watching. Training counts for half in here.</p>' : "<p>&ldquo;{$g['says'][$known]}&rdquo; <small>" . ucfirst($g['keeper']) . '. Pick what to work on, then how much. One session takes one energy.</small></p>')) . '</div>';
$adds = fn (string $stat): int => gym_adds($here, $stat);
$signed = fn (int $n): string => ($n < 0 ? '&minus;' : '+') . abs($n) . '%';
/** The same words for each stat, where the gym makes them differ: css shows those of the stat that is picked. */
$each = function (callable $say) use ($bonus, $adds): string {
    $by = [];
    foreach (MCC_GYM_STATS as $name => [$stat]) {
        $by[$name] = $say(gym_percent($bonus, $adds($stat)));
    }
    return count(array_unique($by)) === 1 ? reset($by) : implode('', array_map(fn (string $name): string => "<span class='e e-{$name}'>{$by[$name]}</span>", array_keys($by)));
};
$form = "<fieldset class='kit'><legend class='sr'>What to train</legend>";
foreach (MCC_GYM_STATS as $name => [$stat, $what]) {
    $form .= "<label class='station'><input type='radio' name='stat' value='{$name}'" . ($name === $pick ? ' checked' : '') . "><svg viewBox='0 0 80 56' aria-hidden='true'><path d='{$kit[$stat]}'/></svg><span class='station-name'>{$name}<small>{$what}</small></span>
<b" . ((float)$ir[$stat] >= 1000000 ? " class='long'" : '') . '>' . stat_text((float)$ir[$stat]) . "</b><small class='place'>" . ((float)$ir[$stat] <= 10 ? 'Where everybody starts' : ($ranks[$stat] === 1 ? 'Best in the city' : 'Ranked ' . number_format($ranks[$stat]))) . ($adds($stat) ? "<em>" . $signed($adds($stat)) . ' here</em>' : '') . '</small></label>';
}
$form .= "</fieldset><div class='amounts'>";
foreach (['1' => 1, '5' => 5, 'Half' => $half, 'All' => $energy] as $label => $n) {
    $label = (string)$label;
    $form .= "<button name='amnt' value='{$n}' id='amnt-" . strtolower($label) . "'" . ($n < 1 || $n > $energy ? ' disabled' : '') . '><span>' . (is_numeric($label) ? $label : "{$label} <i>" . number_format($n) . '</i>') . '</span><small>'
        . ($n < 1 || $n > $energy ? 'no energy' : $each(fn (int $b): string => 'about +' . stat_text(round(gym_expected($worthy, $n, $b, $jail), 1)))) . '</small></button>';
}
$pages = '';
foreach (MCC_GYM_STATS as $name => [$stat]) {
    $pages .= "<div class='e e-{$name}'>" . stat_page($stat, $ir, gym_expected($worthy, 1, gym_percent($bonus, $adds($stat)), $jail), (int)$ir['maxenergy']) . '</div>';
}
echo play_form('gym.php', 'gym_train', $form . "</div><details class='does' id='does'><summary>What " . implode('', array_map(fn (string $n): string => "<span class='e e-{$n}'>" . strtolower($n) . '</span>', array_keys(MCC_GYM_STATS))) . " does for you</summary>{$pages}</details>", [], 'gym');
if (!$jail && count($has['mine']) > 1) {   // the ones that are yours, and what each is best at
    $best = [];
    foreach (MCC_GYM_STATS as $name => [$stat]) {
        $top = $here;
        foreach (array_keys($has['mine']) as $k) {
            $top = gym_adds($k, $stat) > gym_adds($top, $stat) ? $k : $top;
        }
        if (gym_adds($top, $stat) > 0) {
            $best[$top][] = strtolower($name);
        }
    }
    $chips = '';
    foreach (array_keys(MCC_GYMS) as $k) {
        if (isset($has['mine'][$k])) {
            $chips .= "<button name='at' value='{$k}' class='ghost'" . ($k === $here ? " disabled aria-current='true'" : '') . '>' . MCC_GYMS[$k]['name'] . '<small>' . (count($best[$k] ?? []) === 4 ? 'your best for everything' : (isset($best[$k]) ? 'your best for ' . implode(', ', $best[$k]) : ($k === $here ? 'you are here' : ''))) . '</small></button>';
        }
    }
    echo play_form('gym.php?do=at', 'gym_at', $chips, [], 'yours');
}
$worth = gym_expected($worthy, 1, $bonus, $jail);
$best = gym_expected(family_will($userid, (int)$ir['maxwill'], (int)$ir['level']), 1, $bonus, $jail);
$pc = fn (int $a, int $b): int => (int)min(100, $a / max(1, $b) * 100);
echo "<div class='shape'><div><p><b>" . number_format($energy) . "</b> of {$ir['maxenergy']} energy</p><span class='bar' style='--v:" . $pc($energy, (int)$ir['maxenergy']) . "%;--c:var(--c-energy)'><i></i></span>
<small>" . ($energy > 0 ? 'Enough for ' . number_format($energy) . ($energy === 1 ? ' session.' : ' sessions.') : 'Spent. It comes back every five minutes.') . "</small></div>
<div><p><b>" . number_format($will) . "</b> of {$ir['maxwill']} will</p><span class='bar' style='--v:" . $pc($will, (int)$ir['maxwill']) . "%;--c:var(--c-will)'><i></i></span>
<small>A session is worth about " . stat_text($worth) . ' now' . ($will < (int)$ir['maxwill'] ? ', and ' . stat_text($best) . ' at full will' : '') . (!$jail && max(MCC_GYMS[$here]['adds']) > 0 ? ', before what this gym adds' : '') . '. Each one wears off ' . MCC_GYM_WILL_COST[0] . ' to ' . MCC_GYM_WILL_COST[1] . ' will; ten comes back every five minutes.'
    . (!$jail ? " A better <a href='estate.php'>home</a> raises the limit." : '') . ($bonus > 0 ? " Your bonuses add {$bonus}%, already counted." : '') . ($bonus >= MCC_BONUS_KINDS['gym_gain'] ? ' That is the most there is, whatever the gym.' : '') . '</small></div></div>';
echo gym_diary_html($has['diary'], time());
echo "<div class='wind'><p><b>Saved energy</b> <span>" . number_format($kept) . " of {$ir['maxenergy']} saved</span></p><span class='bar' style='--v:" . $pc($kept, (int)$ir['maxenergy']) . "%;--c:var(--c-energy)'><i></i></span><small>While your energy is full, some of what would have come back is saved here, up to one more bar.</small>"
    . play_form('gym.php?do=wind', 'gym_wind', "<button name='wind' value='1'" . ($kept < 1 || $energy >= (int)$ir['maxenergy'] ? ' disabled' : '') . '>' . ($kept > 0 && $energy >= (int)$ir['maxenergy'] ? 'Your energy is full' : 'Use it' . ($kept > 0 ? ' <i>+' . number_format(min($kept, (int)$ir['maxenergy'] - $energy)) . '</i>' : '')) . '</button>', [], 'gym-wind') . '</div>';
echo "<p class='quiet'>There is a room at the back with a ring in it. <a href='corner.php'>The corner</a></p>";
if (!$jail) {
    $board = gym_board($here);
    echo $board ? "<div class='board'><b>Most done in this room</b><ol>" . implode('', array_map(fn (array $r): string => "<li><a href='viewuser.php?u={$r['userid']}'>" . plate_name((int)$r['userid'], $r['username']) . '</a> ' . number_format((int)$r['sessions']) . '</li>', $board)) . '</ol><span>' . number_format((int)$board[0]['heads']) . ((int)$board[0]['heads'] === 1 ? ' trains' : ' train') . ' here this week</span></div>' : '';

    // the ladder, the top of it at the top, and the three doors beside it
    $next = gym_next($has['mine']);
    $floor = function (string $k) use ($has, $here, $next, $done, $ir, $signed): string {
        $g = MCC_GYMS[$k];
        $in = isset($has['mine'][$k]);
        $best = max($g['adds']);
        $list = '';
        foreach (array_keys(MCC_GYM_STATS) as $i => $name) {
            $n = $g['adds'][$i];
            $list .= '<span' . ($n > 0 && $n === $best ? " class='top'" : ($n < 0 ? " class='down'" : '')) . "><i>{$name}</i><b>" . ($n === 0 ? '0' : $signed($n)) . '</b></span>';
        }
        $state = $k === $here ? 'You train here' : ($in ? 'Yours' : ($k === $next ? 'Next' : ''));
        $out = "<li class='floor" . ($in ? ' lit' : '') . ($k === $here ? ' here' : '') . ($k === $next ? ' next' : '') . "' id='gym-{$k}'><details" . ($k === $next ? ' open' : '') . '><summary>' . gym_scene($k)
            . "<span class='what'><b>{$g['name']}</b>" . ($state !== '' ? "<em>{$state}</em>" : '') . "<small>{$g['at']}" . ($in || $k === $next ? '' : '. Asks ' . number_format($g['train']) . ' sessions') . "</small></span><span class='adds'>{$list}</span></summary><div class='in'><p>{$g['line']}</p>";
        if ($in) {
            return $out . "<p class='quiet'>" . gym_known($has['mine'][$k])[1] . ': ' . number_format($has['mine'][$k]) . ($has['mine'][$k] === 1 ? ' session' : ' sessions') . ' done.</p></div></details></li>';
        }
        $wants = gym_wants($k, $done, $ir, count($has['mine']));
        $out .= "<ul class='wants'>";
        foreach ($wants as $i => [$what, $have, $need, $unit, $page]) {
            $say = fn (int $n): string => $unit === '$' ? money_formatter($n) : number_format($n) . $unit;
            $left = $i === 0 && $have < $need ? (int)ceil(($need - $have) / max(1, (int)$ir['maxenergy'])) : 0;
            $out .= "<li" . ($have >= $need ? " class='met'" : '') . '><span>' . ($have >= $need ? ui_icon('check', 16) . "<b>{$say($need)}</b> " : "<b>{$say($have)}</b> of {$say($need)} ") . ($page !== '' && $have < $need ? "<a href='{$page}'>{$what}</a>" : $what)
                . "</span><span class='bar' style='--v:" . (int)min(100, $have / max(1, $need) * 100) . "%'><i></i></span>" . ($left ? '<small>About ' . number_format($left) . ' full ' . ($left === 1 ? 'bar' : 'bars') . ' of energy to go.</small>' : '') . '</li>';
        }
        $open = gym_open($wants);
        return $out . "</ul><button name='join' value='{$k}'" . ($open ? '' : ' disabled') . '>' . ($open ? 'Join for ' . money_formatter($g['fee']) : 'Not yet') . '</button></div></details></li>';
    };
    $rooms = array_filter(array_keys(MCC_GYMS), fn (string $k): bool => isset(MCC_GYMS[$k]['lead']));
    $ladder = array_reverse(array_diff(array_keys(MCC_GYMS), $rooms));
    echo "<h4 id='ladder'>The way up</h4><p class='quiet'>Train enough, pay once, and a gym is yours for good. Each is better for some things than others, so the best one is the one that suits what you are working on. Percentages are on top of what the cellar gives.</p>"
        . play_form('gym.php?do=join', 'gym_join', "<ol class='tower'>" . implode('', array_map($floor, $ladder)) . "</ol><h4>Three side doors</h4><p class='quiet'>For somebody who is mostly one thing. They look at you once, on the day you join.</p><ol class='tower doors'>" . implode('', array_map($floor, $rooms)) . '</ol>', [], 'way');
}
$h->endpage();
