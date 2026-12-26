<?php
declare(strict_types=1);
/**
 * LMCodes: staff, Acts of God (engine/mods/Acts.php): a fire, a hard winter, a good year, sent to a city by an administrator. Two pages in one: what is on, what can be sent and what comes
 * by itself; and the whole picture of one, on or over (?a=its number). What it is made of is in engine/mods/ActsView.php. Nothing is sent before it has been looked at twice.
 */
global $db, $userid, $h, $set;
require_once('sglobals.php');
staff_need('administrator');
$now = time();
$said = '';
$look = null;                              // [kind, ['city', 'strength'], act_plan()]
if (staff_sent('staff_acts', $said)) {
    $do = in_choice('do', ['send', 'stop', 'alone'], '', $_POST);
    $kind = in_choice('kind', array_keys(MCC_ACTS), '', $_POST);
    if ($do === 'send' && $kind !== '') {
        $args = ['city' => in_int('city', 0, $_POST), 'strength' => in_int('strength', 0, $_POST)];
        if (in_int('confirm', 0, $_POST) !== 1) {
            $look = [$kind, $args, act_plan($kind, $args)];
            if ($look[2]['why'] !== null) {
                $said = staff_error($look[2]['why']);
                $look = null;
            }
        } else {
            $did = act_send($kind, $args, (int)$userid);
            $said = $did['ok'] ? play_outcome('win', e($did['title']), "It has begun. Nobody will ever say it was you. <a href='staff_acts.php?a={$did['id']}'>See what becomes of it</a>") : staff_error($did['why']);
        }
    } elseif ($do === 'stop') {
        $why = act_stop(in_int('id', 0, $_POST));
        $said = $why === null ? staff_done('It is over. What has happened has happened: the books are closed, and people go home, those who have one.') : staff_error($why);
    } elseif ($do === 'alone') {
        $on = in_int('on', 0, $_POST) === 1;
        if ($on !== act_alone()) {
            act_alone_set($on);
            staff_log($on ? 'Acts of God: they may come by themselves' : 'Acts of God: none comes by itself');
        }
        $said = staff_done($on ? 'They may come by themselves again, when the sky is right for it.' : 'Nothing comes by itself any more. What is on goes on.');
    }
}
$token = request_csrf_code('staff_acts');
$one = in_int('a', 0, $_GET);
$a = $one > 0 ? act_get($one) : null;
$stop = fn (array $a): string => $a['ended'] > 0 ? '' : staff_button('staff_acts.php' . ($one > 0 ? "?a={$a['id']}" : ''), 'staff_acts', 'End it now', ['do' => 'stop', 'id' => $a['id']], 'ghost', $token);
echo staff_page_head('Acts of God', 'You choose what, where and how much of it. After that it is theirs: the city, the Don, the neighbours, and any player who turns up with a bucket. No player loses anything by it.')
    . "<nav class='tabs' aria-label='Acts of God'><a href='staff_acts.php'" . ($a === null ? " class='on' aria-current='page'" : '') . '>Send one</a>';
foreach ($a !== null ? acts_on() : [] as $x) {
    echo $x['id'] === $a['id'] ? '' : "<a href='staff_acts.php?a={$x['id']}'>" . e($x['title']) . '</a>';
}
echo ($a !== null ? "<a href='staff_acts.php?a={$a['id']}' class='on' aria-current='page'>" . e($a['title']) . '</a>' : '') . '</nav>' . $said;

// ---- the whole picture of one
if ($a !== null) {
    $p = acts_picture($a);
    $good = MCC_ACTS[$a['kind']]['good'];
    $kept = $a['ended'] === 0 || $a['ended'] > $now - MCC_ACT_KEEP;
    echo "<div class='sa-top'>" . acts_art($a['kind']) . '<div>' . acts_card($a, '', $stop($a), $now) . acts_stages_html($a, $now) . '</div></div>';
    if (!$kept) {
        echo "<p class='sa-none'>It was a while ago, and the small print has been thrown away.</p>";
    }
    echo "<div class='sa-two'><section><h4 class='sa-sr'>The city</h4>" . acts_map_html($a, $p['blocks']) . '</section><div>'
        . '<section><h4>' . ($a['ended'] > 0 ? ($good ? 'How it went' : 'How bad it was') : ($good ? 'How it is going' : 'How bad it is')) . '</h4>' . acts_numbers_html($a) . acts_don_html($a, $p['don']) . '</section>'
        . '<section><h4>The people</h4>' . acts_folk_html($a, $p['folk']) . '</section></div></div>'
        . (($blocks = acts_blocks_html($a, $p['blocks'])) !== '' ? "<section><h4>Block by block</h4>{$blocks}</section>" : '')
        . '<section><h4>The relief fund</h4>' . acts_fund_html($a, $p['money']) . '</section>'
        . '<section><h4>What the neighbours said</h4>' . acts_towns_html($a, $p['towns']) . '</section>'
        . '<section><h4>On the record</h4>' . acts_lines_html($p['lines']) . '</section>';
    $h->endpage();
    exit;
}

// ---- the second look
if ($look !== null) {
    [$kind, $args, $plan] = $look;
    $o = '';
    foreach ($plan['lines'] as $line) {
        $o .= '<li>' . e(ucfirst($line)) . '</li>';
    }
    $hours = array_sum(array_column(MCC_ACTS[$kind]['stages'], 1));
    $words = (MCC_ACTS[$kind]['good'] ? MCC_ACT_STRENGTHS_GOOD : MCC_ACT_STRENGTHS)[$args['strength']];
    echo "<section class='sa-look ac-k-{$kind}' data-outcome='info'><div class='sa-art'>" . acts_art($kind) . '</div><div><h4>' . e($plan['title']) . '?</h4><p>' . e("{$words}. It lasts until " . acts_when($now + $hours * 3600, $now) . '.') . '</p>' . ($o !== '' ? "<ul>{$o}</ul>" : '')
        . "<div class='sa-go'>" . staff_button('staff_acts.php', 'staff_acts', 'Let it happen', ['do' => 'send', 'kind' => $kind, 'confirm' => 1] + $args, MCC_ACTS[$kind]['good'] ? '' : 'danger', $token) . "<a class='btn ghost' href='staff_acts.php'>Spare them</a></div></div></section>";
}

// ---- what is on
$menu = acts_menu($now);
$live = acts_on();
if ($live) {
    $blocks = acts_blocks_of($live);
    echo "<section class='sa-live'><h4>On now</h4>";
    foreach (array_reverse($live, true) as $id => $x) {
        echo "<article class='sa-on'><a class='sa-map' href='staff_acts.php?a={$id}' aria-label='" . e("The whole picture of {$x['title']}") . "'>" . (count($live) > 1 ? acts_art($x['kind']) : acts_map_html($x, $blocks[$id])) . '</a><div>' . acts_card($x, "staff_acts.php?a={$id}", $stop($x), $now) . acts_stages_html($x, $now) . acts_numbers_html($x)
            . "<ul class='ac-facts'><li><b>" . money_formatter($x['fund']) . '</b> in the relief fund</li>' . (MCC_ACTS[$x['kind']]['harm'] ? '<li><b>' . ($n = count(array_filter($blocks[$id], fn (array $b): bool => $b['harm'] > 0))) . '</b> ' . ($n === 1 ? 'block' : 'blocks') . ' broken</li>' : '') . "</ul><p><a class='btn ghost' href='staff_acts.php?a={$id}'>The whole picture</a></p></div></article>";
    }
    echo '</section>';
} elseif ($look === null) {
    echo "<p class='sa-none'>Nothing is on. There is not a cloud anywhere that means anything by it.</p>";
}

// ---- what can be sent
echo "<section id='send'><h4>Send one</h4>" . ($menu['why'] !== null ? "<p class='sa-shut'>" . ui_icon('clock', 18) . ' ' . e($menu['why']) . '</p>' : '') . "<ul class='sa-kinds'>";
$not = array_filter(array_map(fn (array $c): ?string => $c['not'], $menu['cities']));
$had = [];
foreach (MCC_ACTS as $kind => $k) {
    $cities = [];
    foreach ($menu['cities'] as $id => $c) {
        if ($c['not'] === null && !isset($c['had'][$kind])) {
            $cities[$id] = "{$c['name']} ({$c['note']})";
        } elseif ($c['not'] === null) {
            $had[] = '<li><b>' . e($c['name']) . '</b> has only just had ' . e(lcfirst($k['name'])) . '. Again on ' . e(acts_when($c['had'][$kind], $now)) . '</li>';
        }
    }
    $parts = array_map(fn (array $s): string => "<i style='--w:{$s[1]}'></i>", $k['stages']);
    $hours = array_sum(array_column($k['stages'], 1));
    $off = $menu['why'] !== null || !$cities;
    echo "<li class='ac-k-{$kind}" . ($off ? ' off' : '') . "'>" . acts_art($kind) . '<div><h5>' . ui_icon($k['icon'], 22) . ' ' . e($k['name']) . '</h5><p>' . e($k['line']) . "</p><p class='sa-long'><span aria-hidden='true'>" . implode('', $parts) . '</span>' . e(fair_left($hours * 3600) . ': ' . implode(', ', array_map(fn (array $s): string => lcfirst($s[0]), $k['stages']))) . '.</p>'
        . ($off ? ($menu['why'] !== null ? '' : "<p class='sa-why'>" . ui_icon('clock', 16) . ' There is no city it could be sent to.</p>')
            : staff_form('staff_acts.php', 'staff_acts', staff_select('Where', 'city', $cities, isset($cities[$look[1]['city'] ?? 0]) ? $look[1]['city'] : null) . staff_select('How much of it', 'strength', $k['good'] ? MCC_ACT_STRENGTHS_GOOD : MCC_ACT_STRENGTHS, 2), 'See what it would come to', ['do' => 'send', 'kind' => $kind], '', $token)) . '</div></li>';
}
echo '</ul>';
if ($not || $had) {
    foreach ($not as $id => $why) {
        $not[$id] = '<li><b>' . e($menu['cities'][$id]['name']) . '</b> ' . e(lcfirst($why)) . '</li>';
    }
    echo "<details class='sa-not'><summary>Which cities are not on the lists, and why</summary><ul>" . implode('', [...$not, ...$had]) . '</ul></details>';
}
echo '</section>';

// ---- what comes by itself
$alone = act_alone();
$shut = $alone ? act_sky_shut($now) : null;
echo "<section id='sky'><h4>What comes by itself</h4><div class='sa-sky" . ($alone ? '' : ' off') . "'><div><b>" . ($alone ? 'They may come by themselves' : 'Nothing comes by itself') . '</b><p>' . e($alone ? 'Seldom, one at a time, by the season and the sky over each city. ' . ($shut ?? 'Nothing stands in the way of one.') : 'Whatever happens to them, you sent it, or they did it to each other.') . '</p></div>'
    . staff_button('staff_acts.php#sky', 'staff_acts', $alone ? 'Switch it off' : 'Switch it on', ['do' => 'alone', 'on' => $alone ? 0 : 1], $alone ? 'ghost' : '', $token) . '</div>';
if ($alone) {
    $odds = act_sky_odds($now);
    $most = max([1.0, ...array_column($odds, 'day')]);
    echo "<p class='quiet'>How likely each is to come in a day, " . ($shut === null ? 'if the sky stays as it is.' : 'by the sky alone, once nothing stands in the way.') . "</p><ul class='sa-odds'>";
    foreach ($odds as $kind => $x) {
        $names = array_map(fn (int $c): string => city_name($c), array_keys($x['cities']));
        $where = !$names ? 'The sky is wrong for it everywhere' : (count($names) >= count($menu['cities']) ? 'Anywhere' : implode(', ', array_slice($names, 0, 4)) . (count($names) > 4 ? ' and ' . (count($names) - 4) . ' more' : ''));
        $why = array_values(array_unique(array_filter($x['cities'])));
        echo "<li class='ac-k-{$kind}" . ($names ? '' : ' off') . "'>" . ui_icon($x['icon'], 20) . '<b>' . e($x['name']) . '</b><span>' . ($x['day'] > 0 ? ($x['day'] < 1 ? 'under 1' : number_format($x['day'])) . '%' : 'No') . "</span><i aria-hidden='true'><i style='width:" . round(100 * $x['day'] / $most, 1) . "%'></i></i><small>" . e($where) . (count($why) === 1 ? '. ' . e($why[0]) : '') . '.</small></li>';
    }
    echo '</ul>';
}
echo '</section>';

$past = acts_past();
if ($past) {
    echo '<section><h4>What is over</h4>' . acts_past_html($past, 'staff_acts.php?a=') . '</section>';
}
$h->endpage();
