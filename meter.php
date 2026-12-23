<?php
declare(strict_types=1);
/**
 * LMCodes: the meter. What you use and what it costs (the front), who sells it (?at=deals), what is done to the house (?at=house), the inspector (?at=quorn),
 * the meter in the cellar (?at=back) and cable off the railway (?at=line). The rules are in engine/mods/Meter.php, MeterWire.php and MeterLine.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom();
$now = time();
$level = (int)$ir['level'];
$at = in_choice('at', ['front', 'deals', 'house', 'quorn', 'back', 'line'], 'front', $_GET);
$said = '';
if (isset($_POST['do'])) {
    $do = in_choice('do', ['sign', 'pay', 'deal', 'habit', 'fit', 'answer', 'wire', 'end', 'line', 'mend'], '', $_POST);
    if (!verify_csrf_code('meter', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $way = in_str('way', 8, '', $_POST);
        $r = match ($do) {
            'sign' => meter_sign($userid),
            'pay' => meter_pay($userid, in_int('bill', 0, $_POST)),
            'deal' => meter_deal($userid, $way, in_int('seen', 0, $_POST)),
            'habit' => meter_habit($userid, $way),
            'fit' => meter_fit($userid, $way, in_int('from', -1, $_POST), in_int('seen', -1, $_POST)),
            'answer' => meter_answer($userid, in_int('week', 0, $_POST), in_int('pick', -1, $_POST)),
            'wire' => bypass_put($userid),
            'end' => bypass_end($userid, $way),
            'line' => cable_go($userid, $way, in_int('night', -1, $_POST)),
            'mend' => cable_mend($userid, in_int('street', 0, $_POST)),
            default => 'Nobody knows how to do that.',
        };
        $say = fn (string $of, string $which = ''): string => e($which === '' ? meter_words($of)[$r['n'] % count(meter_words($of))] : meter_words($of)[$r['way']][$which][$r['n'] % count(meter_words($of)[$r['way']][$which])]);
        $said = is_string($r) ? play_outcome('info', 'No', $r) : match ($do) {
            'sign' => play_outcome('win', 'In your own name', 'It counts from midnight. The first bill is a week after that, and today is on the city.'),
            'pay' => play_outcome('win', 'Paid', $r['late'] ? 'Late, and she has written that down. It has not cost you a cent more.' : 'That is that, for a week.', ['money' => $r['money']]),
            'deal' => play_outcome('win', 'You have changed hands', e(meter_words('firms')[$way][0]) . ' has your meter, from this morning.' . ($way === 'fix' ? ' It is ' . number_format($r['price'] / 10, 1) . 'c until ' . date('j F', $r['to']) . '. Maureen found a pen.' : ''), ['money' => $r['money']]),
            'habit' => play_outcome('win', MCC_METER_HABITS[$way][0], $way === 'any' ? 'You will live like other people again.' : 'What can wait will wait, from today. It takes the edge off a warm house: somebody is up at odd hours, and it is you.'),
            'fit' => play_outcome('win', e($r['name']) . ': done', ['lamps' => 'They come on at once and they do not hum. You find out what colour the hall is.', 'lag' => 'The curtains have stopped moving by themselves.', 'panels' => 'You stand in the street and look up at it for longer than you meant to.', 'battery' => 'It ticks when it is filling. When the city goes dark, your window will not.'][$way], ['money' => $r['money']]),
            'answer' => play_outcome($r['trust'] >= 0 ? 'win' : 'info', $r['trust'] >= 6 ? 'She nods' : ($r['trust'] >= 0 ? 'She writes something short' : 'She writes something long'), e($r['after']), ['money' => $r['money']]),
            'wire' => play_outcome('info', 'It is very quiet in here', 'The wheel has stopped. Cuddy washes his hands for a long time and goes up the steps without saying goodnight.', ['money' => $r['money']]),
            'end' => !$r['card'] ? play_outcome('win', 'Out', 'The wheel goes round again. You had not noticed that you were listening for it.') : match (true) {
                $r['how'] === 'own' => play_outcome('win', 'You told her', 'She takes her glasses off, cleans them, and puts them on again. "Well," she says. "Thank you." It is still a fine, and it is the small one.', ['money' => $r['money']]),
                $r['how'] === 'offer' => play_outcome('lose', 'She takes out a second envelope', 'It is for putting the first one in. She writes the time on it, and asks how you spell your name, though she knows.', ['money' => $r['money']]),
                $r['found'] => play_outcome('lose', 'She had a photograph', 'It is a good one. You are in it.', ['money' => $r['money']]),
                default => play_outcome('win', 'Bricks', 'She holds the torch on the wall for a full minute. The wall says nothing, and neither do you.'),
            },
            'line' => in_array($r['way'], ['tell', 'walk'], true) ? play_outcome('win', $r['way'] === 'tell' ? 'You made a call' : 'You went home', e(meter_words('line')[$r['way']][$r['n']]))
                : match ($r['how']) {
                    'won' => play_outcome('info', 'You are paid', $say('line', 'won') . ($r['vault'] > 0 ? ' ' . money_formatter($r['vault']) . ' went to your gang.' : ''), ['money' => $r['money'], 'brave' => -$r['brave']]),
                    'hurt' => play_outcome('lose', 'You are alive', $say('line', 'hurt'), ['hospital' => MCC_CABLE_BED, 'brave' => -$r['brave']]),
                    default => play_outcome('lose', 'Taken off the line', $say('line', 'caught'), ['jail' => MCC_CABLE_CELL, 'brave' => -$r['brave']]),
                },
            'mend' => play_outcome('win', $r['lit'] ? 'The lights came on' : 'You held the lamp', $say('mend') . ($r['own'] ? ' You knew exactly where the gap was. Nobody asked how.' : ''), ['energy' => $r['energy']]),
        };
    }
}
meter_note_price($now);
$cellar = bypass_look($userid, still_cellar($userid), $now);
$a = meter_look($userid, $now);
$f = meter_facts($userid);
$uses = meter_uses($f);
$signed = $a['signed'] > 0;
$streets = cable_streets($now);
$levy = meter_levy($now);
$g = meter_grid($now);
$knock = meter_knock($a, $now);
$today = meter_midnight($now);
$tk = request_csrf_code('meter');
$here = 'meter.php' . ($at !== 'front' ? "?at={$at}" : '');
$form = fn (string $do, string $inner, array $more = [], string $class = ''): string => play_form($here, 'meter', $inner, ['do' => $do] + $more, $class, $tk);
$card = $f['cellar'] !== null && (int)$f['wire_card'] > 0;
$dark = array_filter($streets, fn (array $s): bool => (int)$s['until'] > $now);

echo "<h3>The meter</h3><nav class='tabs mt-tabs' aria-label='The meter'>";
foreach (['front' => ['Your bill', $a['due'] > 0], 'deals' => ['Deals', false], 'house' => ['The house', false], 'quorn' => ['Miss Quorn', $knock !== null], 'back' => ['The cellar', $card], 'line' => ['The railway', $dark !== []]] as $k => [$name, $dot]) {
    echo '<a href="meter.php' . ($k === 'front' ? '' : "?at={$k}") . '"' . ($k === $at ? " class='on' aria-current='page'" : '') . ">{$name}" . ($dot ? "<i title='Something to see'></i>" : '') . '</a>';
}
echo "</nav>{$said}";

/** What a half hour costs just now, for the line under the drawing. */
$gridline = function () use ($g, $now): string {
    $p = $g !== null ? (int)$g['price'] : (int)round(meter_wholesale($now));
    $word = $p < 25 ? 'It is blowing, or everybody is asleep' : ($p < 75 ? 'An ordinary half hour' : ($p < 130 ? 'Everybody has something on' : 'Dear. Somebody is firing up the last power station there is'));
    return ($g !== null && isset($g['hz']) ? 'The city runs at <b>' . number_format((float)$g['hz'], 2) . ' Hz</b>. ' : '') . 'A MWh is going for <b>' . ($p < 0 ? '&minus;' : '') . '$' . number_format(abs($p)) . "</b>. {$word}.";
};

if (!$signed && $at !== 'line' && $at !== 'back') {
    // ---------------------------------------------------------------- nobody's name on it
    $at = 'front';
    $new = meter_new($userid);
    $week = meter_days($new, $uses, $today, 7, $levy);
    $sum = min((int)round(meter_total($week) / 100), (int)(days_work($level) * MCC_METER_CAP / 100));
    $put = (int)$db->value('SELECT SUM(`cents`) FROM `v4_meter_use` WHERE `userid` = ?', [$userid], 0);
    echo "<div class='mt-top'>" . meter_cupboard(0, 0, $new, false, meter_rate($new, $now)) . "<div><h4>It is not in your name</h4><p>There is a meter in the cupboard under your stairs, and the city has always paid it. Nobody remembers why. It can go on doing that for as long as you like.</p>"
        . ($level < MCC_METER_LEVEL ? '<p><b>Below level ' . MCC_METER_LEVEL . ' there is nothing to sign, and nothing to pay.</b> You are level ' . $level . '. Come back when you are worth a letter.</p>'
        : "<p>Or sign for it yourself. For everything you have it would come to about <b>" . money_formatter($sum) . '</b> a week, before you do anything about it, and you get a say in the rest.' . ($put > 0 ? ' Your machines have run up ' . meter_cash($put) . ' already, and that would be on the first one.' : '') . '</p>' . $form('sign', "<button class='big'>Sign for it</button>")) . '</div></div>';
    echo "<section class='mt-why'><div><h4>What you get</h4><p>A battery, and your window stays lit when the whole city goes dark. Thick walls, and you are out of hospital a little sooner. Deals: a price from Maureen, a brass key, or an app that does not use capital letters.</p></div>
<div><h4>What it can cost</h4><p>One bill a week, and never more than " . MCC_METER_CAP . '% of a single day&rsquo;s work: ' . money_formatter((int)(days_work(max($level, MCC_METER_LEVEL)) * MCC_METER_CAP / 100)) . ' at level ' . max($level, MCC_METER_LEVEL) . ". Weeks away are not added up. There is only ever one bill, and it does not grow.</p></div>
<div><h4>Who comes with it</h4><p>Miss Quorn, once a week, on a bicycle. She has a book, and you will be in it.</p></div></section>";
} elseif ($at === 'front') {
    // ---------------------------------------------------------------- one page for all of it
    $acc = meter_sum_of($a['acc']);
    $begun = $a['since'] <= $now;
    $end = meter_until($a);
    $left = (int)round(($end - $a['mark']) / 86400);
    $rest = $a['due'] > 0 || $left < 1 ? meter_none() : meter_days($a, $uses, $a['mark'], $left, $levy);
    $all = meter_add($acc, $rest);
    $bill = $a['due'] > 0 ? $db->row('SELECT * FROM `v4_meter_bills` WHERE `id` = ? AND `userid` = ?', [$a['due'], $userid]) : null;
    $more = $a['due'] > 0 ? [] : $db->all('SELECT `what`, `kwh`, `cents` FROM `v4_meter_use` WHERE `userid` = ? ORDER BY `cents` DESC', [$userid]);
    $show = $bill !== null ? meter_sum_of($bill['data']) : $all;
    if ($bill !== null) {
        foreach ($show['more'] ?? [] as $k => $m) {
            $more[] = ['what' => $k, 'kwh' => $m[0], 'cents' => $m[1]];
        }
    }
    $kwh = (float)array_sum($show['kwh']);
    $cap = days_work($level) * MCC_METER_CAP;
    $used = $bill !== null ? $kwh : (float)array_sum($acc['kwh']);
    $pace = $kwh > 0 ? round(max(1.2, min(14, 2600 / $kwh)), 1) : 0;
    echo "<div class='mt-top'>" . meter_cupboard((int)$used, $a['due'] > 0 ? 0 : $pace, $a, true, meter_rate($a, $now)) . '<div>';
    if ($bill !== null) {
        $eq = ['{kettles}' => number_format($kwh / 0.11), '{pedal}' => number_format(max(1, $kwh / 0.6)), '{baths}' => number_format(max(1, $kwh / 5)), '{drill}' => number_format($kwh / 0.7), '{tram}' => number_format(max(1, $kwh / 5)), '{toast}' => number_format($kwh / 0.04), '{lamp}' => number_format(max(1, $kwh / 78.8), 0)];
        echo "<div class='mt-bill'><small>" . e(meter_words('firms')[$show['tariff'] ?? 'board'][0] ?? 'The City Board') . ', ' . date('j F', (int)$bill['from_at']) . ' to ' . date('j F', $end - 1) . '</small><b>' . money_formatter((int)$bill['sum']) . '</b><p>' . e(strtr(meter_weekly(meter_words('bill'), $now), $eq)) . '</p>'
            . $form('pay', "<button class='big'" . ((int)$ir['money'] < (int)$bill['sum'] && $_POST === [] ? ' disabled' : '') . '>Pay it</button>', ['bill' => $a['due']]) . '</div>'
            . "<p class='quiet'>The wheel has stopped until this is paid. It will not grow. " . (meter_is_good($a, $now) ? 'After three days the battery and the warm house stop doing you any good.' : '<b>It has been a while: your window goes dark with everybody else&rsquo;s, and the house is no use to you in hospital.</b>') . '</p>';
    } else {
        $sofar = min(meter_total($acc), $cap);
        echo '<h4>' . ($begun ? 'This week' : 'From midnight') . "</h4><p class='mt-sum'><b>" . meter_cash($sofar) . '</b> so far, to last midnight</p><p>It will come to about <b>' . meter_cash(min(meter_total($all), $cap) + array_sum(array_column($more, 'cents'))) . '</b> on ' . date('l j F', $end) . ', as you live now. A day&rsquo;s work at your level is ' . money_formatter((int)days_work($level)) . '.</p>'
            . "<p class='quiet'>" . $gridline() . '</p>';
    }
    if ($knock !== null) {
        echo "<p class='mt-note'>" . ui_icon('bell') . "<span>There is a bicycle against your railings. <a href='meter.php?at=quorn'>Open the door</a></span></p>";
    }
    if ($card) {
        echo "<p class='mt-note'>" . ui_icon('barrel') . "<span>There is <a href='meter.php?at=back'>a card through the cellar door</a>.</span></p>";
    }
    echo '</div></div>';

    // who is using it, the most first
    arsort($show['cents']);
    $max = max(1, ...array_values(array_map(floatval(...), $show['cents'])), ...array_map(intval(...), array_column($more, 'cents')));
    $line = fn (string $name, string $what, float $kwh, float $cents, string $cls = ''): string => "<li class='{$cls}'><div><b>{$name}</b><small>{$what}</small></div><span class='bar'><i style='--v:" . round(max(1, 100 * abs($cents) / $max)) . "%'></i></span><em>" . ($cls === 'off' ? '&minus;' : '') . meter_cash($cents) . '</em></li>';
    $firms = ['firm' => [], 'late' => []];
    foreach ($f['firms'] as $c) {
        $firms[(MCC_METER_FIRMS[$c['kind']][1] ?? 0) ? 'late' : 'firm'][] = e((string)$c['name']);
    }
    echo '<h4>' . ($bill !== null ? 'What it was for' : 'What the week will be made of') . "</h4><ul class='mt-uses'>";
    foreach ($show['cents'] as $k => $c) {
        $n = number_format($show['kwh'][$k] ?? 0) . ' kWh';
        echo $line(MCC_METER_KINDS[$k][0] ?? 'Something', $n . match ($k) {
            'cellar' => ', and ' . ((int)$f['barrels'] === 1 ? 'one barrel' : (int)$f['barrels'] . ' barrels') . ' to keep warm',
            'firm', 'late' => $firms[$k] ? ': ' . implode(', ', $firms[$k]) : '',
            'coin' => ', for a small machine in a corner that never sleeps',
            'isle' => ', down a cable on the sea bed',
            default => $a['lag'] > 0 ? ', and it stays in' : ', a good part of it through the walls',
        }, (float)($show['kwh'][$k] ?? 0), (float)$c);
    }
    foreach ($more as $m) {
        echo $line(MCC_METER_USES[$m['what']] ?? 'Other machines', number_format((int)$m['kwh']) . ' kWh', (int)$m['kwh'], (int)$m['cents']);
    }
    echo $line('Being connected', 'Poles, wires, and a man with a ladder' . ($levy > 0 ? '. ' . meter_cash($levy * 7) . " of it is for <a href='meter.php?at=line'>cable off the railway</a>" : ''), 0, (float)$show['stand'], 'flat');
    if ($show['panel'] > 0) {
        echo $line('Your panels', 'Taken off. ' . number_format($show['sent']) . ' kWh went back up the wire', 0, $show['panel'] + $show['sent'] * MCC_METER_SENT, 'off');
    }
    if ($show['battery'] > 0) {
        echo $line('Your battery', 'Taken off. It drinks when it is cheap', 0, (float)$show['battery'], 'off');
    }
    if ($bill !== null ? ($show['off'] ?? 0) > 0 : meter_total($all) > $cap) {
        echo $line('Let off', 'No week comes to more than ' . MCC_METER_CAP . '% of a day&rsquo;s work', 0, (float)($show['off'] ?? meter_total($all) - $cap), 'off');
    }
    echo '</ul>';
    if ($f['cellar'] !== null && !isset($uses['cellar'])) {
        echo "<p class='quiet'>The cellar is not on here. You know why, and so does Cuddy.</p>";
    }

    $old = array_reverse($db->all('SELECT `id`, `from_at`, `sum`, `paid`, `kwh` FROM `v4_meter_bills` WHERE `userid` = ? ORDER BY `id` DESC LIMIT 10', [$userid]));
    if (count($old) > 1) {
        $top = max(1, ...array_map(intval(...), array_column($old, 'sum')));
        echo "<h4>Bills before</h4><ol class='mt-old'>";
        foreach ($old as $b) {
            echo "<li><i style='height:" . max(4, (int)round(84 * $b['sum'] / $top)) . "px'" . ((int)$b['paid'] === 0 ? " class='due'" : '') . '></i><b>' . money_formatter((int)$b['sum']) . '</b><small>' . date('j M', (int)$b['from_at']) . '</small></li>';
        }
        echo '</ol>';
    }
} elseif ($at === 'deals') {
    // ---------------------------------------------------------------- who sells it
    $rates = meter_rates($now);
    $from = (int)strtotime('-7 days', $today);
    $on = $a['tariff'] === 'fix' && $a['fixed_to'] <= $now ? 'board' : $a['tariff'];
    $tied = $a['tariff'] === 'fix' && $a['fixed_to'] > $now;
    echo "<p class='lede'>The same electricity comes down the same wire whoever you sign with. What changes is who takes the risk of a cold, still Tuesday.</p>";
    echo "<h4>The next day, half hour by half hour</h4><p class='quiet'>What Loose Volt will ask, in cents a kWh, as near as anybody can tell. " . $gridline() . '</p>' . "<div class='mt-scroll' tabindex='0' role='group' aria-label='Prices for the next day'>" . meter_strip($a, $now, 'grid') . '</div>';
    $was = [];
    foreach (array_keys(meter_words('firms')) as $k) {
        $was[$k] = meter_total(meter_days($a, $uses, $from, 7, $levy, $k));
    }
    $least = min($was);
    echo "<h4>Who will have you</h4><ul class='mt-deals'>";
    foreach (meter_words('firms') as $k => [$name, $who, $terms, $lines]) {
        $price = $k === 'night' ? meter_c($rates['night'][0]) . ' <small>midnight to seven</small> ' . meter_c($rates['night'][1]) . ' <small>the rest</small>' : ($k === 'grid' ? meter_c(meter_rate($a, $now, 'grid')) . ' <small>this half hour, never over ' . (int)MCC_METER_TOP . 'c</small>' : meter_c($rates[$k]) . ' <small>a kWh</small>');
        $wait = !$tied && $a['tariff'] !== 'fix' && $a['tariff_at'] > $now - MCC_METER_SWITCH;
        $mine = $k === $on;
        $again = $k === 'fix' && $mine && $a['fixed_to'] < $now + 3 * 86400;
        $fee = $tied && $k !== 'fix' ? days_share(MCC_METER_LEAVE, $level) : 0;
        echo "<li class='" . ($mine ? 'on' : '') . "'><div><h5>" . e($name) . ($mine ? " <span class='tag gold'>Yours</span>" : '') . '</h5><small>' . e($who) . '</small><q>' . e(meter_weekly($lines, $now)) . "</q></div><div class='mt-price'><b>{$price}</b><p>" . e($terms) . '</p></div><div class="mt-was"><small>your last seven days</small><b>' . meter_cash($was[$k]) . '</b>' . ($was[$k] - $least < 1 ? '<em>the least of them</em>' : '')
            . ($mine && !$again ? ($k === 'fix' ? '<small>' . number_format($a['fixed'] / 10, 1) . 'c until ' . date('j F', $a['fixed_to']) . '</small>' : '') : $form('deal', "<button class='ghost'" . ($wait ? ' disabled' : '') . '>' . ($again ? 'Strike it again' : 'Sign') . '</button>' . ($fee ? '<small>' . money_formatter($fee) . ' to get out of the one you are in</small>' : ''), ['way' => $k, 'seen' => $k === 'fix' ? (int)round($rates['fix'] * 10) : 0])) . '</div></li>';
    }
    echo '</ul>' . ($a['tariff'] !== 'fix' && $a['tariff_at'] > $now - MCC_METER_SWITCH ? "<p class='quiet'>You can change once a week. The next time is " . date('l, H:i', $a['tariff_at'] + MCC_METER_SWITCH) . '.</p>' : '');
    echo "<h4>When you use it</h4><div class='mt-habits'>";
    foreach (MCC_METER_HABITS as $k => [$name, $line]) {
        $t = meter_total(meter_days(['habit' => $k] + $a, $uses, $from, 7, $levy));
        echo $form('habit', "<button class='ghost'" . ($k === $a['habit'] || $a['habit_at'] >= $today ? ' disabled' : '') . "><b>{$name}</b><span>{$line}</span><em>" . meter_cash($t) . ' a week' . ($k === $a['habit'] ? ', as you are' : '') . '</em></button>', ['way' => $k]);
    }
    echo "</div><p class='quiet'>A third of what a home uses can wait, more than half of what a cellar does, and hardly any of a dance hall. Living by the clock takes one percent off what a warm house does for you.</p>";
    echo "<details class='mt-how'><summary>How a price is made</summary><p>Electricity cannot be kept in a cupboard, or not much of it. In every second, what is made has to be what is used, and it is bought and settled in half hours. Wind and sun go first, since they cost nothing to run. Then come the big steady stations, then gas, then whatever is left, each one dearer than the last.</p><p><b>The last one that was needed sets the price for all of them.</b> So a windy night is nearly free, and now and then less than free: some stations would sooner pay you than stop. And half past five on a cold, still evening in January, with every oven in the city on, belongs to somebody with an old engine and no shame.</p><p>If what is used runs ahead of what is made, every machine on the wire slows down together, a hair under fifty turns a second. That is the whole of what the people in the control room are looking at.</p></details>";
} elseif ($at === 'house') {
    // ---------------------------------------------------------------- walls, roof, garage
    $home = meter_home((int)$f['maxwill']);
    $kit = meter_kit($a, $home);
    $from = (int)strtotime('-7 days', $today);
    $is = meter_total(meter_days($a, $uses, $from, 7, $levy));
    $pic = in_choice('dark', ['1'], '', $_GET) === '1';
    echo "<div class='mt-pic'>" . meter_house($a, $pic) . "<a href='meter.php?at=house" . ($pic ? "'>Lights on" : "&amp;dark=1'>What a blackout looks like") . '</a></div>';
    echo "<p class='lede'>Your home uses about " . number_format(meter_home_after($a, $home * meter_cold($today))) . ' kWh a week at this time of year. Over a year it goes from ' . number_format(meter_home_after($a, $home * 0.75)) . ' to ' . number_format(meter_home_after($a, $home * 1.25)) . '.</p>';
    $has = ['lamps' => $a['lamps'] > 0 ? 'Every one in the house' : 'The old kind. They are mostly heaters', 'lag' => $a['lag'] > 0 ? MCC_METER_LAG[$a['lag']][2] . ': ' . MCC_METER_LAG[$a['lag']][1] . '% less gets out, of a house that uses ' . number_format($a['lag_kwh']) : 'You can fly a kite in the hall',
        'panels' => $a['panels'] > 0 ? MCC_METER_PANELS[$a['panels']][2] . ', ' . MCC_METER_PANELS[$a['panels']][1] . ' kW in full sun' : 'Slates, and a pigeon', 'battery' => $a['battery'] > 0 ? MCC_METER_BATTERY[$a['battery']][2] . ', holds ' . MCC_METER_BATTERY[$a['battery']][1] . ' kWh' : 'A bicycle'];
    $about = ['lamps' => 'A tenth of what they were, and they last.', 'lag' => 'The walls come first. Anybody honest says so. Each step also takes a percent off a stay in hospital: a warm house, and you mend.',
        'panels' => 'For everything on your bill, not only the house. In June they are splendid. In December they are mostly an ornament.', 'battery' => 'It fills in the cheapest hours and feeds the house in the dearest, so it is worth little on a price that never moves. <b>And when the city goes dark your window stays lit</b>: a can of oil more for you in a Big Blackout.'];
    echo "<ul class='mt-kit'>";
    foreach (['lamps' => ['Bulbs', 'lamp'], 'lag' => ['Walls and loft', 'home'], 'panels' => ['Panels', 'sun'], 'battery' => ['Battery', 'bolt']] as $k => [$name, $icon]) {
        $n = $kit[$k];
        $do = '<em>As good as it gets</em>';
        if ($n !== null) {
            $save = $is - meter_total(meter_days(meter_with($a, $k, $n, $home), $uses, $from, 7, $levy));
            $weeks = $save > 1 ? (int)ceil($n['price'] * 100 / $save) : 0;
            $do = $form('fit', '<button' . ((int)$ir['money'] < $n['price'] && $_POST === [] ? ' disabled' : '') . '>' . money_formatter($n['price']) . '</button>', ['way' => $k, 'from' => $a[$k], 'seen' => $n['price']])
                . '<small>' . e($n['name']) . '. Last week it would have saved you ' . meter_cash(max(0, $save)) . ($weeks > 0 && $weeks < 1000 ? '. At that it pays for itself in ' . ($weeks < 60 ? $weeks . ($weeks === 1 ? ' week' : ' weeks') : 'about ' . round($weeks / 52) . ' years') : '') . '</small>';
        }
        echo '<li>' . ui_icon($icon, 28) . "<div><b>{$name}</b><strong>" . e($has[$k]) . "</strong><p>{$about[$k]}</p></div><div class='mt-do'>{$do}</div></li>";
    }
    echo "</ul><p class='quiet'>All of it is yours and moves when you do. Walls are priced by the size of the house: move to a bigger one, and you pay for the difference.</p>";
} elseif ($at === 'quorn') {
    // ---------------------------------------------------------------- the inspector
    $t = $a['trust'];
    echo "<section class='mt-door'>" . meter_quorn($t >= 20 ? 1 : ($t < -10 ? -1 : 0)) . '<div>';
    if ($knock !== null) {
        [$week, , [$title, $text, $ways]] = $knock;
        echo '<h4>' . e($title) . '</h4><p>' . e($text) . "</p><div class='mt-ways'>";
        foreach ($ways as $i => [$label, , $percent]) {
            $m = $percent < 0 ? -max(10, days_share(-$percent, $level)) : days_share($percent, $level);
            echo $form('answer', "<button class='ghost'" . (-$m > (int)$ir['money'] && $_POST === [] ? ' disabled' : '') . '>' . e($label) . ($m !== 0 ? ' <small>' . ($m < 0 ? money_formatter(-$m) : 'and ' . money_formatter($m) . ' in your pocket') . '</small>' : '') . '</button>', ['week' => $week, 'pick' => $i]);
        }
        echo '</div>';
    } else {
        echo '<h4>She has been</h4><p>She will knock again on Monday, or whenever you are next in. Nobody has ever found out which it is that decides it.</p>';
    }
    echo "</div></section><h4>Miss Hester Quorn, of the Board</h4><p>" . e(meter_thinks($t)) . ' ' . ($t >= 20 ? 'Her eye slides over things, at your address: she is ' . round(100 - 100 * bypass_eye($t)) . '% slower to notice a cellar.' : ($t < -10 ? 'She comes by when she has no need to: she is ' . round(100 * bypass_eye($t) - 100) . '% quicker to notice a cellar.' : 'Nineteen years, one bicycle, and she has never taken an envelope.')) . '</p>';
    $book = meter_book($a);
    echo "<div class='mt-book'><h5>Her book, at your page</h5>";
    foreach ($book as [$when, $what, $n]) {
        echo '<p><small>' . date('j M', (int)$when) . '</small>' . e(meter_words('book')[$what][(int)$n]) . '</p>';
    }
    echo $book ? '</div>' : '<p>A clean page. She has written your name at the top and underlined it once.</p></div>';
} elseif ($at === 'back') {
    // ---------------------------------------------------------------- round the back of the cellar
    $c = $cellar;
    $in = $c !== null && (int)$c['wire'] > 0;
    echo "<section class='mt-cellar'>" . meter_cellar($c === null ? 0 : (int)$f['barrels'], $in && (int)$c['wire_card'] === 0, $in && (int)$c['wire_card'] > 0, $in && bypass_nights($c, $now) >= MCC_BYPASS_HOT) . '<div><h4>' . ($c !== null && (int)$c['wire'] > 0 ? ((int)$c['wire_card'] > 0 ? 'A card through the door' : 'The wheel is not turning') : 'The meter by the hatch') . '</h4>';
    if ($c === null) {
        echo "<p>You have no cellar, so there is nothing to hide in it. <a href='still.php'>The Still</a> is where people get one.</p>";
    } elseif (!$signed) {
        echo "<p>The city pays for your cellar, and has never asked what is in it. <a href='meter.php'>Sign for your own supply</a>, and there will be a meter here that somebody reads.</p>";
    } elseif ((int)$c['wire'] > 0 && (int)$c['wire_card'] > 0) {
        echo "<blockquote class='mt-cardp'>" . e(meter_words('card')[(int)$c['wire_card'] % 3]) . '</blockquote><p>The cellar is back on your bill, and the barrels draw what they always did. She can wait. Nothing more happens until you do something.</p><div class="mt-ways">'
            . $form('end', "<button class='ghost'>Tell her yourself <small>" . money_formatter(days_share(MCC_BYPASS_FINE['own'], $level)) . ', and she thinks better of you</small></button>', ['way' => 'own'])
            . $form('end', "<button class='ghost'>Take it out tonight, and know nothing <small>" . bypass_found($a['trust']) . ' in 100 that she has a photograph: ' . money_formatter(days_share(MCC_BYPASS_FINE['out'], $level)) . '</small></button>', ['way' => 'out'])
            . $form('end', "<button class='ghost'>Offer her something <small>It has never worked on anybody. " . money_formatter(days_share(MCC_BYPASS_FINE['offer'], $level)) . '</small></button>', ['way' => 'offer']) . '</div>';
    } elseif ((int)$c['wire'] > 0) {
        $n = bypass_nights($c, (int)strtotime('tomorrow', $now));
        $odds = [];
        for ($i = 0; $i < 7; $i++) {
            $odds[] = bypass_chance($n + $i, $a['trust']);
        }
        echo '<p>It has been in for ' . ($n <= 1 ? 'less than a night' : ($n - 1 === 1 ? 'one night' : $n - 1 . ' nights')) . '. Your barrels draw ' . MCC_BYPASS_QUIET . "% less attention, and none of it is on the bill. Each night is a little worse than the one before.</p><ol class='mt-odds' aria-label='Chance that she notices, by night'>";
        foreach ($odds as $i => $p) {
            echo '<li' . ($i === 0 ? " class='on'" : '') . "><i style='height:" . (6 + 2 * $p) . "px'></i><b>{$p}%</b><small>" . ($i === 0 ? 'tonight' : date('D', (int)strtotime("+{$i} days", $now))) . '</small></li>';
        }
        echo '</ol>' . ($n > MCC_BYPASS_HOT ? "<p class='mt-warn'>It is warm to stand near. From here on it is also " . MCC_BYPASS_BURNS . ' in 100 a night that it burns, and takes a barrel with it.</p>' : '<p class="quiet">After ' . MCC_BYPASS_HOT . ' nights they get hot, and then there is something worse than Miss Quorn to think about.</p>') . $form('end', '<button>Have it out</button><small>It costs nothing, any day she has not been.</small>', ['way' => 'out']);
    } else {
        $price = days_share(MCC_BYPASS_PRICE, $level);
        $why = (int)$c['paid_until'] <= $now ? 'You are behind with the rent.' : ((int)$c['city'] !== (int)$ir['location'] ? 'Your cellar is in ' . e(city_name((int)$c['city'])) . ', and you are not.' : '');
        echo '<p>It turns day and night, for ' . ((int)$f['barrels'] === 1 ? 'one barrel' : (int)$f['barrels'] . ' barrels') . ', in a building with a dead shop in it. A meter like that is as good as a sign. There is a man who can make it stop.</p><figure class="mt-says"><blockquote>&ldquo;' . e(meter_weekly(meter_words('cuddy'), $now)) . '&rdquo;</blockquote><figcaption>Cuddy Frayle, formerly of the Board</figcaption></figure>'
            . '<p>While it is in, laying and selling barrels draws ' . MCC_BYPASS_QUIET . '% less attention, and the cellar is off your bill. Miss Quorn may notice: ' . bypass_chance(1, $a['trust']) . ' in 100 the first night, ' . bypass_chance(4, $a['trust']) . ' by the fourth, ' . bypass_chance(10, $a['trust']) . ' by the tenth. If you are away when she does, everything waits for you.</p>'
            . ($why !== '' ? "<p class='quiet'>{$why}</p>" : $form('wire', '<button>Send for Cuddy, ' . money_formatter($price) . '</button>'));
    }
    echo "</div></section><p class='mt-straight'>For once, straight: people die of this in houses you have walked past. It is a fire inside a wall, at night, with a family on the other side of it. If a wall is warm, a socket is brown or something smells of hot fish, get everybody out and ring for help. Nobody will ask you whose wire it was.</p>";
} else {
    // ---------------------------------------------------------------- the railway
    $last = $streets[0] ?? null;
    $out = $last !== null && (int)$last['until'] > $now;
    echo "<div class='mt-pic'>" . meter_hill($out, (int)($last['id'] ?? 1)) . '</div>';
    if ($last !== null) {
        echo "<ul class='mt-streets'>";
        foreach (array_slice($streets, 0, 3) as $s) {
            [$name, $homes, $line] = cable_street((int)$s['street']);
            $off = (int)$s['until'] > $now;
            echo '<li' . ($off ? " class='off'" : '') . '><div><h4>' . e($name) . ($off ? " <span class='tag bad'>Dark</span>" : " <span class='tag'>Lit again</span>") . "</h4><p><b>{$homes} homes.</b> " . e($line) . ' ' . e(cable_trains($s)) . '</p><small>' . ((int)$s['userid'] === $userid ? 'That was you.' : 'Cable, from the cutting.') . ' ' . date('l, H:i', (int)$s['at']) . '. ' . ((int)$s['hands'] === 0 ? 'Nobody has gone to help.' : ((int)$s['hands'] === 1 ? 'One person' : (int)$s['hands'] . ' people') . ' went to help.') . '</small></div>'
                . ($off ? $form('mend', "<button class='ghost'>Carry flasks for the jointers</button><small>" . max(1, (int)ceil((int)$ir['maxenergy'] * MCC_CABLE_MEND / 100)) . ' energy. With ' . MCC_CABLE_HANDS . ' of you it is lit tonight, and off everybody&rsquo;s bill.</small>', ['street' => $s['id']]) : '') . '</li>';
        }
        echo '</ul>';
    }
    echo "<p class='quiet'>" . ($levy > 0 ? 'Somebody pays for the mending, and it is everybody: ' . meter_cash($levy) . ' a day on every bill in the city, this week.' : 'Nothing is on anybody&rsquo;s bill for it this week.') . '</p>';
    $free = cable_free_at($a);
    echo "<section class='mt-night'>";
    [$one, $two] = meter_words('straight');
    if (!$signed || $level < MCC_CABLE_LEVEL) {
        echo '<h4>The Tallow lads</h4><p>They go down there at night for the copper. They do not know you' . ($level < MCC_CABLE_LEVEL ? ', and they do not talk to anybody under level ' . MCC_CABLE_LEVEL : '. People who have <a href="meter.php">signed for their own supply</a> get asked all sorts of things') . '.</p><p class="mt-straight">' . e($one) . '</p><p class="mt-straight">' . e($two) . '</p>';
    } elseif ($free > $now) {
        echo '<h4>The Tallow lads have gone without you</h4><p>They will be round again on ' . date('l, H:i', $free) . '. They always are, except for the ones who are not.</p><p class="mt-straight">' . e($two) . '</p>';
    } else {
        [$n, $night] = cable_night($a, $now);
        echo '<h4>' . e($night[0]) . '</h4><p>The Tallow lads are at your gate. There is copper by the railway, and a man who does not ask. ' . e($night[1]) . "</p><p class='mt-straight'>" . e($one) . "</p><p class='mt-straight'>" . e($two) . "</p><div class='mt-ways'>";
        foreach (['go' => 'Go down with them', 'watch' => 'Keep watch at the gate'] as $k => $label) {
            $o = cable_odds($k, $night, $level, (int)$ir['maxbrave']);
            echo $form('line', "<button class='ghost'" . ((int)$ir['brave'] < $o['brave'] ? ' disabled' : '') . ">{$label} <small>" . money_formatter($o['pay']) . ", {$o['brave']} brave. <b>{$o['hurt']} in 100 that you are hurt</b>, {$o['caught']} that you are caught</small></button>", ['way' => $k, 'night' => $n]);
        }
        echo $form('line', "<button class='ghost'>Stand in the call box and say where they will be <small>No money. Miss Quorn picks up</small></button>", ['way' => 'tell', 'night' => $n])
            . $form('line', "<button class='ghost'>Go home <small>That is allowed</small></button>", ['way' => 'walk', 'night' => $n]) . '</div>';
    }
    echo '</section>';
}
$h->endpage();
