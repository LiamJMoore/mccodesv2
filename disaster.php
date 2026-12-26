<?php
declare(strict_types=1);
/**
 * LMCodes: what has come over a city, and what somebody who is there can do about it. The thing itself is in engine/mods/Acts.php, a turn of work in engine/mods/ActsWork.php, the relief fund, the
 * Don and the neighbours in engine/mods/ActsRelief.php, and the drawings in engine/mods/ActsView.php. disaster.php?a=5 is one of them, on or over; ?city=3 whatever is on there; ?b=7 has a block picked.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$now = time();
$id = (int)$userid;
$level = (int)$ir['level'];
$here = (int)$ir['location'];
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['work', 'give', 'don', 'town'], '', $_POST);
    $act = in_int('act', 0, $_POST);
    if ($do === '' || !verify_csrf_code('disaster', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'work') {
        $r = act_work($id, $act, in_str('job', 8, '', $_POST), in_int('cell', 0, $_POST), in_int('done', 0, $_POST), in_int('risk', 0, $_POST));
        $said = play_outcome($r['tone'], $r['title'], $r['text'], $r['gains']);
    } elseif ($do === 'give') {
        $amount = str_starts_with(in_str('amount', 20, '', $_POST), '-') ? 0 : in_int('amount', 0, $_POST);       // in_int() would read -500 as 500
        $why = act_give($id, $act, $amount);
        $said = $why === null ? play_outcome('win', 'In the book', 'The clerk counts it, writes it down, and does not say what it is for, because everybody can see.', ['money' => -$amount]) : play_outcome('info', 'Nothing given', e($why));
    } elseif ($do === 'don') {
        $why = act_player_don($id, in_int('city', 0, $_POST), in_choice('first', array_keys(MCC_RELIEF_SAYS), 'open', $_POST), in_int('percent', 0, $_POST));
        $said = $why === null ? play_outcome('win', 'The Hall has opened its fund', 'The treasurer signs, slowly, and asks for the pen back. It has gone to the relief.') : play_outcome('info', 'Not signed', e($why));
    } else {
        $says = in_choice('says', ['help', 'take', 'none'], '', $_POST);
        $why = act_player_town($id, $act, $says);
        $said = $why === null ? play_outcome('info', ['help' => 'Money and beds', 'take' => 'Beds', 'none' => 'Nothing, for now'][$says], 'They have been told. It costs you nothing yourself, and nobody holds it against you.') : play_outcome('info', 'Nothing was sent', e($why));
    }
    player_refresh();
}

// ---- which one
$on = acts_on(true);
$by = array_column($on, null, 'city');
$asked = in_int('a', in_int('act', 0, $_POST), $_GET);
$city = in_int('city', $here, $_GET);
$a = $asked > 0 ? ($on[$asked] ?? act_get($asked)) : ($by[$city] ?? null);
$a ??= $by[$here] ?? (reset($on) ?: null);
$to = $a === null ? 'disaster.php' : "disaster.php?a={$a['id']}";
$token = request_csrf_code('disaster');
$form = fn (string $do, string $inner, array $more = [], string $class = ''): string => play_form($to, 'disaster', $inner, ['do' => $do, 'act' => $a['id'] ?? 0] + $more, $class, $token);

// ---- nothing is on, and nothing was asked for
if ($a === null) {
    echo "<h3>Acts of God</h3>{$said}<section class='dz-quiet'><div class='dz-art'>" . acts_art('good') . "</div><div><h4>It is quiet</h4><p>No city is on fire, under snow or getting rich. The clerk who writes these things down has sharpened everything there is to sharpen.</p>
        <p>When something does come over a city, it goes on for some days, and anybody who is there can do something about it: look for people, carry what is short, stand on a corner, put a wall back. The relief fund pays for a turn while there is money in it.</p>
        <p class='row'><a class='btn ghost' href='weather.php'>What the sky is doing</a> <a class='btn ghost' href='cityhall.php'>City Hall</a></p></div></section>
        <section class='dz-sec'><h4>The last ones</h4>" . acts_past_html(acts_past(8)) . '</section>';
    $h->endpage();
    exit;
}

$kind = MCC_ACTS[$a['kind']];
$is_on = $a['ended'] === 0 && $a['ends'] > $now;
$there = $a['city'] === $here && !isset($GLOBALS['MCC_ISLE']) && ($GLOBALS['MCC_TRIP'] ?? null) === null;
$name = e(city_name($a['city']));
$all = acts_picture($a, 14);
$blocks = $all['blocks'];
$today = act_turns_today($id, $now);
$done = array_sum($today);
$mine = act_mine($a['id'], $id);
$jobs = act_jobs($a, $blocks);
$work = act_wants_work($a, $blocks);
$dark = in_array('loot', $jobs, true) ? act_unlit($a, $blocks) : [];
$pick = in_int('b', in_int('cell', 0, $_POST), $_GET);
[, $until] = act_span($a);

echo "<div class='dz dz-{$a['kind']}" . ($kind['good'] ? ' good' : '') . "'><header class='dz-head'><div class='dz-art'>" . acts_art($a['kind']) . "</div><div class='dz-name'><p>" . ($is_on ? e(($kind['good'] ? MCC_ACT_STRENGTHS_GOOD : MCC_ACT_STRENGTHS)[$a['strength']] ?? '') : 'It is over') . '</p><h3>' . e($a['title']) . "</h3></div></header>{$said}";
if ($is_on && $until > $now) {
    $left = $until - $now;
    $last = array_key_last($kind['stages']) === $a['stage'];
    echo "<p class='dz-now'><b>" . e($kind['stages'][$a['stage']][0]) . "</b> <span>for another <time data-left='{$left}' data-reload>" . time_left($left) . '</time>' . ($last ? ', and then it is over' : '') . '</span></p>';
}
echo "<p class='dz-line'>{$kind['line']}</p>" . acts_stages_html($a, $now);

// ---- what somebody can do
if ($is_on) {
    $cost = act_tires((int)$ir['maxenergy']);
    $pay = act_pay($level, $a['fund']);
    $can = $a['fund'] >= $pay;
    $why = match (true) {
        !$there => '', (int)$ir['hospital'] > 0 => 'You are in hospital, and can see some of it from the window.', (int)$ir['jail'] > 0 => 'You are in a cell. They will have to manage.',
        $done >= MCC_ACT_TURNS => 'You have done your ' . MCC_ACT_TURNS . ' turns for today. There will be more to do in the morning.', (int)$ir['energy'] < $cost => "A turn takes {$cost} energy, and you have " . (int)$ir['energy'] . '. It comes back by itself.', default => '',
    };
    echo "<section class='dz-sec dz-do' id='do'><h4>What you can do</h4>";
    if (!$there) {
        echo "<div class='dz-go'>" . ui_icon('map', 26) . "<div><p>You would have to be in {$name} for any of it. You are " . (isset($GLOBALS['MCC_TRIP']) ? 'on the road' : 'in ' . e(city_name($here))) . ', and it cannot be done by letter. Money can.</p>'
            . (isset($GLOBALS['MCC_TRIP']) ? '' : "<a class='btn' href='monorail.php?to={$a['city']}#go'>How to get there</a>") . '</div></div>';
    } else {
        echo "<p class='dz-pips' role='img' aria-label='{$done} of " . MCC_ACT_TURNS . " turns done today'>";
        for ($i = 0; $i < MCC_ACT_TURNS; $i++) {
            echo '<i' . ($i < $done ? " class='on'" : '') . '></i>';
        }
        echo '</p><p>' . ($why !== '' ? "<b>{$why}</b>" : ($done === 0 ? 'You have ' . MCC_ACT_TURNS . ' turns a day' : (MCC_ACT_TURNS - $done === 1 ? 'One turn left today' : MCC_ACT_TURNS - $done . ' turns left today')) . ", at {$cost} energy each. "
            . ($can ? 'The relief fund pays you <b>' . money_formatter($pay) . '</b> for one.' : '<b>There is not enough in the relief fund to pay you.</b> A turn still counts, and somebody writes it down.')) . '</p>';
    }
    echo "<ul class='dz-jobs'>";
    foreach ($jobs as $job) {
        $j = MCC_ACT_JOBS[$job];
        $field = '';
        $does = $j['does'];
        $boards = $job === 'build' && act_boards($a);
        $gets = $can ? money_formatter($pay) : 'Unpaid, and written down';
        $more = [];
        if ($job === 'haul') {
            $does = $kind['short'] === '' ? 'Chairs, crates, trestles. Somebody has to, and it is remembered who did.' : ($a['short'] > 0 ? ucfirst($kind['short']) . ' ' . ($kind['short'] === 'beds' ? 'are' : 'is') . " short by {$a['short']} in 100. A load takes off " . MCC_ACT_CARRY . '.' : 'There is enough ' . ($kind['short'] === 'beds' ? 'of everything' : $kind['short']) . ' for now. It stays that way because people carry it.');
            $does .= $a['kind'] === 'storm' && $a['stage'] === 'warning' ? ' Every load before the wind comes takes something off the harm.' : '';
        } elseif ($job === 'rescue' && in_array($a['kind'], ['heat', 'cold'], true)) {
            $does = $a['kind'] === 'heat' ? 'Somebody who has sat down on a pavement is carried into the shade.' : 'Somebody who has sat down in the snow is carried in to a stove.';
        } elseif ($job === 'guard' && $a['kind'] === 'storm' && $a['stage'] === 'warning') {
            $does = 'Somebody to say which street is next. Every turn before the wind comes takes something off the harm.';
        } elseif ($job === 'build') {
            $does = $boards ? 'Boards over the windows of one block, before the wind gets there. Every turn takes something off the harm.' : $does;
            $list = '';
            foreach ($work as $c => $b) {
                $left = max(1, (int)$b['need'] - (int)$b['done']);
                $list .= "<option value='{$c}'" . ($c === $pick ? ' selected' : '') . '>' . e($b['name']) . (act_boards($a) ? '' : ', ' . ($left === 1 ? 'one turn' : "{$left} turns") . ' to go') . '</option>';
            }
            $field = "<label>Which block<select name='cell'>{$list}</select></label>";
        } elseif ($job === 'dig') {
            $gets = 'Nothing, to ' . money_formatter(min($a['fund'], intdiv($pay * max(array_column(MCC_ACT_DIG, 1)), 100)));
            $does .= ' About one time in three there is nothing at all.' . ($a['fund'] > 0 ? '' : ' There is nobody with money to buy it off you just now.');
        } elseif ($job === 'loot') {
            if (!$dark) {
                continue;
            }
            $risk = act_risk($a, $today['loot'] ?? 0);
            $most = intdiv(act_pay($level) * MCC_ACT_POCKET[1], 100);
            $gets = 'Up to ' . money_formatter($most);
            $list = '';
            foreach ($dark as $c => $n) {
                $list .= "<option value='{$c}'" . ($c === $pick ? ' selected' : '') . '>' . e($n) . '</option>';
            }
            $does .= ' ' . ($risk >= 50 ? 'There are a lot of people standing about.' : 'Not many people are standing about.') . ' If you are caught it is about ' . (MCC_ACT_LOOT_CELL + intdiv($level, 4)) . ' minutes in a cell. It is not what anybody means by lending a hand.';
            $field = "<label>Which block<select name='cell'>{$list}</select></label><p class='dz-risk'><b>{$risk} in 100</b> that you are caught</p>";
            $more = ['risk' => $risk];
        }
        echo "<li class='dz-job j-{$job}'><span class='dz-ic'>" . ui_icon($j['icon'], 30) . "</span><h5>" . ($boards ? 'Board it up' : $j['name']) . "</h5><p>{$does}</p>" . ($there
            ? $form('work', "{$field}<button" . ($job === 'loot' ? " class='ghost'" : '') . ($why !== '' ? ' disabled' : '') . ">{$j['verb']}</button><p class='dz-gets'>" . ui_icon('bolt', 15) . " {$cost} energy <span>{$gets}</span></p>", ['job' => $job, 'done' => $done] + $more) : '') . '</li>';
    }
    echo '</ul></section>';
}

// ---- the city as it is
$link = $there && $work && in_array('build', $jobs, true) ? ['link' => fn (int $cell): string => "disaster.php?a={$a['id']}&b={$cell}#do", 'on' => $pick] : [];
echo "<section class='dz-sec'><h4>{$name}" . ($is_on ? ' now' : ', when it was over') . '</h4>' . acts_map_html($a, $blocks, $link) . ($link ? "<p class='quiet'>" . (act_boards($a) ? 'Tap a block to work on that one.' : 'Tap a block that is broken to work on that one.') . '</p>' : '') . acts_numbers_html($a) . acts_folk_html($a, $all['folk']) . ($blocks ? acts_blocks_html($a, $blocks) : '') . '</section>';

// ---- the money
echo "<section class='dz-sec' id='fund'><h4>The relief fund</h4>" . acts_fund_html($a, $all['money']);
if ($is_on) {
    $has = (int)$ir['money'];
    echo $has >= MCC_HALL_GIFT_MIN ? $form('give', "<label for='gift'>Put something in</label><span class='row'><input type='number' id='gift' name='amount' inputmode='numeric' min='" . MCC_HALL_GIFT_MIN . "' max='{$has}' required placeholder='You have " . money_formatter($has) . "' /><button class='ghost'>Give</button></span><small>It pays for turns, bread and beams, and you do not get it back. What is left at the end goes to the Hall.</small>", [], 'dz-give')
        : "<p class='quiet'>The clerk takes " . money_formatter(MCC_HALL_GIFT_MIN) . ' and up, in cash, and you do not have it on you.</p>';
}
echo '</section>';

// ---- who is in charge
$don = $all['don'];
echo "<section class='dz-sec' id='don'><h4>The Don</h4>" . acts_don_html($a, $don);
if ($is_on && !empty($don['player']) && (int)$don['id'] === $id) {
    $have = hall_state()[$a['city']]['fund'];
    $give = '';
    $signed = $db->value("SELECT 1 FROM `v4_act_money` WHERE `act` = ? AND `way` = 'hall' AND `who` = ? AND `at` >= ? LIMIT 1", [$a['id'], $id, (int)strtotime(date('Y-m-d') . ' 00:00:00')]) !== null;
    foreach ([10, 25, 50] as $n) {
        $give .= "<button class='ghost' name='percent' value='{$n}'" . ($have < 10 || $signed ? ' disabled' : '') . ">{$n}% <small>" . money_formatter(intdiv($have * $n, 100)) . '</small></button>';
    }
    $first = '';
    foreach (['open' => 'Whatever the clerks think best'] + MCC_RELIEF_FIRST as $k => $word) {
        $first .= "<option value='{$k}'>{$word}</option>";
    }
    echo $form('don', "<p>There is <b>" . money_formatter($have) . "</b> in the Hall's own fund. " . ($signed ? 'You have signed for today.' : 'You may open some of it for the relief, once a day.') . "</p><label>What comes first<select name='first'>{$first}</select></label><div class='dz-pick'>{$give}</div><small>It is the city's money and not yours. Nobody judges you for it either way.</small>", ['city' => $a['city']], 'dz-desk');
}
echo '</section>';

// ---- the neighbours
$mine_at = 0;                                            // the other city they are Don of, if there is one and it was written to
foreach ($is_on ? $all['towns'] : [] as $c => $t) {
    $mine_at = hall_state()[$c]['don'] === $id ? $c : $mine_at;
}
echo "<section class='dz-sec' id='towns'><h4>The neighbours</h4>";
if ($mine_at > 0) {
    $t = $all['towns'][$mine_at];
    $sum = money_formatter(intdiv(hall_state()[$mine_at]['fund'] * 10, 100));
    $say = '';
    foreach (['help' => ['Send help', $t['gave'] > 0 ? 'Beds. The ' . money_formatter($t['gave']) . ' has gone' : "{$sum} from the Hall, and beds"], 'take' => ['Take people in', 'Beds, and no money'], 'none' => ['Nothing', 'You are sure they will manage']] as $k => [$word, $what]) {
        $was = $t['answer'] === $k && $t['player'] === 2;
        $say .= "<button name='says' value='{$k}' class='" . ($was ? '' : 'ghost') . "'" . ($was ? " aria-pressed='true'" : '') . ">{$word} <small>{$what}</small></button>";
    }
    echo $form('town', '<p>You are Don of <b>' . e(city_name($mine_at)) . "</b>, and {$name} would be glad of anything. " . ($t['player'] === 2 ? 'You have answered.' : 'You have said nothing, and nobody has said it for you.') . "</p><div class='dz-pick'>{$say}</div><small>It is free, and never held against you.</small>", [], 'dz-desk');
}
echo acts_towns_html($a, $all['towns']) . '</section>';

// ---- who turned up
$most = act_hands_most($a['id'], (int)$userid);
echo "<section class='dz-sec' id='you'><h4>Who turned up</h4>";
if ($mine['turns'] > 0) {
    $did = [];
    foreach (array_intersect_key(MCC_ACT_JOBS, $mine['jobs']) as $k => $j) {
        $k === 'loot' || $did[] = "<li>{$j['name']} <b>" . number_format($mine['jobs'][$k]['n']) . '</b></li>';
    }
    echo "<div class='dz-you'><p>" . act_thanks($mine['turns']) . '</p><ul>' . implode('', $did) . '</ul><p class="quiet">' . ($mine['turns'] === 1 ? 'One turn' : number_format($mine['turns']) . ' turns') . ' of yours, ' . ($mine['paid'] > 0 ? 'and ' . money_formatter($mine['paid']) . ' for them.' : 'and nothing for them but the thanks.') . '</p></div>';
} elseif ($is_on && $there) {
    echo "<p class='quiet'>You have not done a turn here yet.</p>";
}
if ($most) {
    echo "<ol class='dz-most'>";
    foreach ($most as $m) {
        echo '<li' . ((int)$m['userid'] === $id ? " class='me'" : '') . "><a href='viewuser.php?u={$m['userid']}'>" . e((string)$m['username']) . '</a><b>' . number_format((int)$m['n']) . ((int)$m['n'] === 1 ? ' turn' : ' turns') . '</b></li>';
    }
    echo '</ol>';
} else {
    echo "<p class='quiet'>" . ($is_on ? 'No player has put their name to a turn yet. The people who live there have not waited.' : 'No player put their name to it. The people who live there did it by themselves.') . '</p>';
}
echo '</section>';

// ---- what was said, and what else there is
echo "<section class='dz-sec'><h4>From the record</h4>" . acts_lines_html($all['lines']) . '</section>';
$rest = array_diff_key($on, [$a['id'] => 1]);
if ($rest) {
    echo "<section class='dz-sec'><h4>And elsewhere</h4>";
    foreach ($rest as $x) {
        echo acts_card($x, "disaster.php?a={$x['id']}", $x['city'] === $here ? "<a class='btn' href='disaster.php?a={$x['id']}'>You are there</a>" : "<a class='btn ghost' href='monorail.php?to={$x['city']}#go'>Go there</a>", $now);
    }
    echo '</section>';
}
$past = array_filter(acts_past(6), fn (array $x): bool => $x['id'] !== $a['id']);
echo ($past ? "<section class='dz-sec'><h4>The last ones</h4>" . acts_past_html($past) . '</section>' : '') . '</div>';
$h->endpage();
