<?php
declare(strict_types=1);
/**
 * LMCodes: the Hard Bench, a hall by the docks: soup, a box for money, three shelves the whole city fills, and a wall of names.
 * The work is in engine/mods/Bench.php and the drawing in engine/mods/BenchArt.php.
 */
$macropage = 'hardbench.php';
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom();
$me = (int)$userid;
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['give', 'bring', 'bowl', 'steal', 'back', 'name'], '', $_POST);
    $quiet = isset($_POST['quiet']);
    if (!verify_csrf_code('hardbench', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'give' || $do === 'bring') {
        $sum = isset($_POST['quick']) ? in_int('quick', 0, $_POST) : in_int('sum', 0, $_POST);
        $r = $do === 'give' ? bench_give($me, $sum, $quiet) : bench_bring($me, in_int('inv', 0, $_POST), $quiet);
        if (is_string($r)) {
            $said = play_outcome('info', 'The box is still where it was', e($r));
        } else {
            $said = play_outcome($r['full'] ? 'jackpot' : 'win', $do === 'give' ? 'Into the box' : e($r['item']['itmname']), bench_thanks($r, $quiet), $do === 'give' ? ['money' => -$sum] : []);
        }
    } elseif ($do === 'bowl') {
        $r = bench_bowl($me);
        $said = is_string($r) ? play_outcome('info', 'No bowl', e($r)) : play_outcome('win', 'A bowl of soup', souls_one(['There is a carrot in it. You are looked at with envy.', 'It is hot, and nobody asks you anything.', 'The bench is as hard as they say. The soup is better.']), $r);
    } elseif ($do === 'steal') {
        $r = bench_steal($me);
        $said = match (true) {
            is_string($r) => play_outcome('info', 'You leave it alone', e($r)),
            $r['seen'] => play_outcome('lose', 'A hundred and forty people stop eating', 'You put it down again. It is very loud. Edda does not say anything at all, and your name is on the wall before you have reached the door.'),
            default => play_outcome('win', 'Nobody looked up', 'It was in your pocket before you had thought about it. Edda counts the plate at ten, every night.', ['money' => $r['money']]),
        };
    } elseif ($do === 'back') {
        $r = bench_put_back($me);
        $said = is_string($r) ? play_outcome('info', 'Not yet', e($r)) : play_outcome('win', 'Three times over', 'Edda counts it, twice, and moves her foot. The wall will say that you put it back.', ['money' => -$r]);
    } elseif ($do === 'name') {
        $said = bench_hide($me) ? play_outcome('info', 'Painted over', 'Your name is off the wall. What you gave is still on the shelves.') : play_outcome('info', 'Up again', 'Your name is where it was, in a slightly different white.');
    } else {
        $said = play_expired();
    }
    player_refresh();
}
$g = bench_giver($me);
[$week, $last] = bench_weeks();
$shelves = bench_shelves($week);
$until = bench_until();
$now = time();
$heat = heat_facts($me);
$level = (int)$ir['level'];
$knows = souls_known($me)['edda'] ?? null;
$edda = souls_people()['edda'];
$with = (int)$edda['city'] === (int)$ir['location'] && $edda['state'] === '';
$token = request_csrf_code('hardbench');
$post = fn (string $do, string $inner, array $more = [], string $class = ''): string => play_form("hardbench.php?do={$do}", 'hardbench', $inner, ['do' => $do] + $more, $class, $token);
$tick = "<label class='hb-quiet'><input type='checkbox' name='quiet' value='1'" . ($g['quiet'] ? ' checked' : '') . ' /><span>Without my name</span></label>';

echo '<h3>The Hard Bench</h3><p class="lede">A hall by the docks, in whichever city you get off at. A bell, a pot, a very hard bench, and one set of books.</p>' . $said
    . "<figure class='hb-hall'>" . bench_hall($shelves, $until[2] > $now) . '</figure><ol class="hb-shelves">';
$carry = 0;
foreach (MCC_BENCH_GOODS as $i => $good) {
    $to = $week['target'] * MCC_BENCH_MARKS[$i] / MCC_BENCH_TARGET;
    $left = (int)ceil(($to - $week['tins']) / 100);
    echo "<li class='" . ($until[$i] > $now ? 'on' : ($shelves[$i] >= 1 ? 'full' : '')) . "'><h4>{$good['name']}</h4><span class='meter-line' role='img' aria-label='" . floor($shelves[$i] * 100) . "% full'><i style='--v:" . round($shelves[$i] * 100, 1) . "%'></i></span><p>{$good['line']}.</p><small>"
        . ($until[$i] > $now ? 'Now, until ' . date('l H:i', $until[$i]) : ($shelves[$i] >= 1 ? 'Filled this week, and eaten' : number_format($left) . ($left === 1 ? ' tin' : ' tins') . ' to go')) . '</small></li>';
}
$days = (int)ceil(turf_week_left() / 86400);
echo '</ol><p class="hb-week">Everybody fills the same shelves. A full one does the whole city good for two days, and they are cleared ' . ($days < 2 ? 'tonight' : "in {$days} days") . '.'
    . ($last !== null ? ' Last week the city filled ' . ['none of them', 'one', 'two', 'all three'][(int)$last['marks']] . '.' : '') . '</p>';

// ---- Edda, and the box
$hurt = (int)$ir['hp'] * 2 < (int)$ir['maxhp'];
$ill = (int)$ir['hp'] < (int)$ir['maxhp'] || ($until[2] > $now && (int)$ir['will'] < (int)$ir['maxwill']);
[$bowl] = bench_pot();
echo "<div class='hb-in'><section class='hb-edda'>" . souls_face('edda', 132, $g['shut'] || ($knows['grudge'] ?? 0) >= MCC_SOULS_COLD ? 'sore' : souls_mood($edda)) . '<div><h4>Edda Cope</h4><p>' . souls_e(bench_says($g, $knows, $heat['level'], $hurt)) . '</p>'
    . ($with ? "<a href='souls.php?who=edda'>" . ($knows === null ? 'Make yourself known' : souls_e(souls_terms($knows)) . '. Talk to her') . '</a>' : "<small>She is at the hall in " . e(city_name((int)$edda['city'])) . ' this week. What she says here is on a card, by the pot.</small>') . '</div>';
if (!$g['shut']) {
    echo $g['fed'] ? "<p class='hb-bowl quiet'>You have had your bowl today.</p>" : $post('bowl', "<button class='ghost'" . ($ill ? '' : ' disabled') . '>Have a bowl of soup</button><small>' . ($ill ? "Free, one a day. {$bowl}% of your health" . (bench_pot()[1] ? ' and ' . bench_pot()[1] . '% of your will' : '') . '.' : 'Free, one a day, for when you are hurt.') . '</small>', [], 'hb-bowl');
}
echo '</section>';
if ($g['shut']) {
    echo "<section class='hb-box'><h4>Put it back</h4><p>You were seen with a hand in the plate. Three times over puts it right, and she will let you in. If not, the door is shut to you until " . date('l j F', $g['barred']) . '.</p>' . $post('back', '<button>Put back ' . money_formatter($g['owes']) . '</button>') . '</section>';
} else {
    $tin = bench_tin($level);
    $quick = [['A tin', $tin], ['Ten tins', $tin * 10]];
    $wait = $g['helped'] + MCC_BENCH_HEAT[1] * 3600 - $now;
    $enough = bench_enough($level, max(1, $heat['level']));
    $hot = $heat['points'] >= 1;
    if ($hot && $wait <= 0) {
        $quick[] = [MCC_BENCH_HEAT[0] . ' off your heat', $enough];
    }
    echo "<section class='hb-box'><h4>The box</h4><p>" . ($hot ? ($wait > 0 ? 'She has had a word with the constable for you already. Again in ' . max(1, (int)ceil($wait / 3600)) . ' h.' : 'Give ' . money_formatter($enough) . ' or more at once and she tells the constable you were here all evening: ' . MCC_BENCH_HEAT[0] . ' off your heat, once in ' . MCC_BENCH_HEAT[1] . ' hours.')
        : 'Nobody is looking for you tonight. When they are, enough in the box takes ' . MCC_BENCH_HEAT[0] . ' off your heat.') . '</p>';
    $buttons = '';
    foreach ($quick as [$what, $sum]) {
        $buttons .= "<button class='ghost' name='quick' value='{$sum}'" . ($sum > (int)$ir['money'] ? ' disabled' : '') . "><b>" . money_formatter($sum) . "</b><small>{$what}</small></button>";
    }
    echo $post('give', "<div class='hb-sum'><label for='hb-sum'>How much</label><input id='hb-sum' type='number' name='sum' min='1' max='" . max(1, (int)$ir['money']) . "' inputmode='numeric' /><button>Put it in</button></div><div class='hb-quick'>{$buttons}</div>{$tick}")
        . '<small>A tin is a hundredth of an ordinary day at your own level, so yours is worth as much as anybody&rsquo;s. ' . MCC_BENCH_MOST . ' tins of one person&rsquo;s count in a week. Without your name, it goes on the shelf and nobody is told.</small></section>';
}
echo '</div>';

// ---- things out of the bag
if (!$g['shut']) {
    $things = $db->all("SELECT iv.`inv_id`, iv.`inv_qty`, i.*, t.`itmtypename` FROM `inventory` AS iv INNER JOIN `items` AS i ON i.`itmid` = iv.`inv_itemid` LEFT JOIN `itemtypes` AS t ON t.`itmtypeid` = i.`itmtype`
        WHERE iv.`inv_userid` = ? AND iv.`inv_qty` > 0 AND i.`itmsellprice` <= ? AND (t.`itmtypename` LIKE '%food%' OR t.`itmtypename` LIKE '%medical%' OR i.`itmname` REGEXP ?) ORDER BY i.`itmsellprice`, i.`itmid` LIMIT 30", [$me, MCC_BENCH_THINGS[2], MCC_BENCH_WARM]);
    $things = array_slice(array_filter($things, fn (array $i): bool => bench_takes($i) !== ''), 0, 8);
    $free = max(0, MCC_BENCH_THINGS[0] - $g['things']);
    echo "<section class='hb-bag'><h4>On the counter</h4><p>Things to eat, to wear, or to put on a cut. " . ($free > 0 ? ($free === 1 ? 'The next one today counts' : 'The first two today count') . ' for at least a tin each, however poor.' : 'The first two today have counted for a tin each. The rest count for what they are worth.') . '</p>';
    if ($things) {
        echo $post('bring', '<ul>' . implode('', array_map(fn (array $i): string => "<li><button class='ghost' name='inv' value='{$i['inv_id']}' aria-label='Give " . e($i['itmname']) . "'>" . item_art($i, 52) . '<b>' . e($i['itmname']) . '</b><small>' . ($i['inv_qty'] > 1 ? number_format((int)$i['inv_qty']) . ' in your bag' : 'Your only one') . '</small></button></li>', $things)) . "</ul>{$tick}");
    } else {
        echo "<p class='quiet'>There is nothing in your bag she wants. Try <a href='shops.php'>the shops</a>, or <a href='tip.php'>the Tip</a>, and wipe it first.</p>";
    }
    echo '</section>';
}

// ---- the wall
$wall = bench_wall();
people_prime(array_values(array_unique(array_column(array_merge(...array_values($wall['week']), ...array_values($wall['ever'])), 0))));       // how all of their names are worn, in one go
$board = function (array $lists, string $title, string $class) use ($me): string {
    $out = "<div class='hb-board {$class}'><h4>{$title}</h4>";
    if (!$lists['sum'] && !$lists['share']) {
        return $out . '<p>Bare boards, and room for a name.</p></div>';
    }
    foreach (['sum' => 'Gave the most', 'share' => 'Gave the most of what they had'] as $by => $head) {
        $out .= "<section><h5>{$head}</h5><ol>";
        foreach ($lists[$by] as $r) {
            $out .= '<li' . ($r[0] === $me ? " class='me'" : '') . "><a href='viewuser.php?u={$r[0]}'>" . plate_name($r[0], $r[1]) . '</a>' . (isset($r[2]) ? '<b>' . money_formatter($r[2]) . '</b>' : '') . '</li>';
        }
        $out .= '</ol></section>';
    }
    return $out . '</div>';
};
echo "<section class='hb-wall'><h4>The wall</h4>" . $board($wall['week'], 'This week, in chalk', 'chalk') . $board($wall['ever'], 'For good, in paint', 'paint');
$thieves = bench_thieves();
if ($thieves) {
    echo "<ul class='hb-thieves'>";
    foreach ($thieves as $t) {
        $when = date('l j F', strtotime($t['day']));
        echo '<li>' . ($t['username'] === null ? "Somebody took from the plate, {$when}." : "<a href='viewuser.php?u={$t['userid']}'>" . e($t['username']) . "</a> had a hand in the plate, {$when}." . ($t['paid'] ? ' <b>Put it back, three times over.</b>' : '')) . '</li>';
    }
    echo '</ul>';
}
echo '<p class="hb-small">The second list has no figures on it: they would tell people what you have.' . ($g['sum'] > 0 ? ' You have given ' . money_formatter($g['sum']) . ' in all' . ($g['open_sum'] < $g['sum'] ? ', ' . ($g['open_sum'] > 0 ? money_formatter($g['sum'] - $g['open_sum']) . ' of it' : 'all of it') . ' without your name. Only you can read this' : '') . '.' : '') . '</p>'
    . ($g['open_sum'] > 0 ? $post('name', "<button class='ghost'>" . ($g['hidden'] ? 'Put my name back up' : 'Take my name off the wall') . '</button>') : '') . '</section>';

// ---- the plate
$shut = bench_plate_shut($g, $thieves && $thieves[0]['day'] === date('Y-m-d') ? $thieves[0] : null);
echo "<section class='hb-plate'>" . bench_plate_svg($shut === '') . '<div><h4>The plate</h4>';
if ($shut !== '') {
    echo '<p>' . e($shut) . '</p>';
} else {
    $day = bench_day($level);
    echo '<p>On the end of the bench: what the sailors dropped in it. Edda has her back to you.</p><details><summary>Look round</summary><p>There is ' . money_formatter(round($day * MCC_BENCH_PLATE[0] / 10000)) . ' to ' . money_formatter(round($day * MCC_BENCH_PLATE[1] / 10000)) . ' in it. '
        . MCC_BENCH_SEEN . ' times in 100 you are seen: you get nothing, your name goes on the wall for ' . MCC_BENCH_THIEF_DAYS[1] . ' days, and the hall is shut to you until then or until you put it back three times over. Seen or not, it is ' . MCC_BENCH_THIEF_HEAT[0] . ' to ' . MCC_BENCH_THIEF_HEAT[1] . ' heat, and Edda can count.</p>'
        . $post('steal', "<button class='danger'>Take it</button>") . '</details>';
}
echo '</div></section>';
$h->endpage();
