<?php
declare(strict_types=1);

/**
 * LMCodes: housebreaking, the pieces of the page (prowl.php). They print what Prowl.php and ProwlNight.php say and decide nothing. What a player does not know is said to be unknown.
 *
 * $form is a function ($do, $inner, $hidden = [], $class = '') that returns a form with the page's token in it.
 */
const MCC_PROWL_STATES = ['u' => 'up', 'a' => 'asleep', 'e' => 'empty'];

/** What a neighbour standing in the road could say about a house now. */
function prowl_from_road(array $h, int $now): string
{
    return $h['event'] === 'let' ? 'empty, and to let' : ['u' => 'a light on, somebody is up', 'a' => 'dark, curtains drawn', 'e' => 'nobody home'][$h['event'] === 'away' ? 'a' : prowl_house($h, $now)];
}

/** The street, four doors to a spot, and beside each spot what it costs to stand there. */
function prowl_street_html(array $street, array $notes, array $recent, int $city, int $now, bool $legs, callable $form, bool $young = false): string
{
    $out = '';
    $bobby = prowl_beat_in($city, $now, prowl_wary($recent, $notes)) === 0;
    foreach (MCC_PROWL_SPOTS as $spot => $name) {
        $out .= "<section class='pw-strip'><div class='pw-row'>";
        for ($d = $spot * 4; $d < $spot * 4 + 4; $d++) {
            $h = $street[$d];
            $n = $notes[$d];
            $more = ['lamp' => $d % 4 === 0, 'bobby' => $bobby && $d % 4 === 2];
            foreach ($recent as $r) {
                if ($r['door'] === $d) {
                    $more['wall'] = 1;
                }
            }
            $seen = substr_count(decbin($n['squares']), '1');
            $facts = substr_count(decbin($n['facts']), '1');
            $under = $h['event'] === 'let' ? 'To let' : ($n['last'] > $now - MCC_PROWL_AGAIN ? 'You were here' : ($seen + $facts > 0 ? 'In your notes' : 'Not known'));
            $out .= "<a class='pw-h" . ($seen + $facts > 0 ? ' kn' : '') . "' href='prowl.php?d=" . ($d + 1) . "' aria-label='No. " . ($d + 1) . ', ' . e($h['title'] . ': ' . prowl_from_road($h, $now) . '. ' . $under) . "'>" . prowl_front_art($h, $now, $more) . "<b>{$h['no']}</b><small>{$under}</small></a>";
        }
        $out .= "</div><div class='pw-spot'><h4>{$name}</h4><p>Nos. " . ($spot * 4 + 1) . ' to ' . ($spot * 4 + 4) . '. ' . ($legs ? 'Stand here for:' : ($young ? '' : 'You have stood about enough today.')) . '</p>';
        if ($legs) {
            $qs = '';
            foreach ([1, 2, 3, 0] as $q) {
                $at = prowl_quarter($q, $now);
                $day = (date('Ymd', $at) === date('Ymd', $now) ? 'today' : date('l', $at));
                $had = true;
                for ($d = $spot * 4; $d < $spot * 4 + 4; $d++) {
                    $had = $had && ($street[$d]['event'] === 'let' || (($notes[$d]['squares'] >> prowl_square($at)) & 1));
                }
                $qs .= "<button name='q' value='{$q}' class='ghost" . ($had ? ' had' : '') . "'>" . ucfirst(substr(MCC_PROWL_QUARTERS[$q], 4)) . "<small>{$day}" . ($had ? ', in your notes' : '') . '</small></button>';
            }
            $out .= $form('watch', $qs, ['spot' => $spot], 'pw-qs');
        }
        $out .= '</div></section>';
    }
    return $out;
}

/** What came of a piece of legwork. */
function prowl_lines_html(string $title, array $lines): string
{
    $out = "<section class='pw-seen' aria-live='polite'><h4>{$title}</h4><dl>";
    foreach ($lines as [$no, $text]) {
        $out .= '<dt>' . ($no > 0 ? "No. {$no}" : '') . '</dt><dd>' . e($text) . '</dd>';
    }
    return $out . '</dl></section>';
}

/** What they say in the street about the last week. */
function prowl_talk_html(array $recent, int $city, int $now): string
{
    $w = prowl_words();
    $out = '';
    foreach (array_slice($recent, 0, 5) as $k => $r) {
        $t = $r['thing'] === '' ? null : prowl_thing($r['thing'], $r['kind']);
        $h = prowl_home($city, $r['door'], $now);
        $of = $r['by'] === 'you' ? $w['yours'] : ($r['by'] === 'magpie' ? $w['magpie'] : ($t === null ? $w['plain'] : $w['talk']));
        $line = strtr($of[(intdiv($r['at'], 604800) + $k) % count($of)], ['{n}' => (string)($r['door'] + 1), '{when}' => talk_ago($r['at']), '{t}' => $t === null ? 'something they will not say' : lcfirst($t['name']), '{s}' => $h['s']]);
        $out .= '<li>' . e(ucfirst($line)) . '</li>';
    }
    return $out === '' ? '<p>Nobody has been robbed in this street for a week. They leave things on window sills.</p>' : "<ul class='pw-talk'>{$out}</ul>";
}

/** The page of the notebook about one door. */
function prowl_notebook_html(array $h, array $note, array $recent, int $now): string
{
    $k = fn (string $f): bool => prowl_knows($note, $f);
    $row = fn (string $q, ?string $a, string $how): string => "<div" . ($a === null ? " class='no'" : '') . "><dt>{$q}</dt><dd>" . ($a ?? "<i>{$how}</i>") . '</dd></div>';
    $who = null;
    if ($k('who')) {
        $who = '';
        foreach ($h['people'] as $p) {
            $who .= '<span><b>' . e($p['name']) . '</b>, ' . e($p['look']) . '. ' . (isset($p['gone']) ? 'Away at sea' : ['Wakes if you think too loudly', 'Sleeps like most people', 'Sleeps like a plank'][$p['wake'] < 35 ? 0 : ($p['wake'] < 55 ? 1 : 2)]) . '.</span>';
        }
    }
    $dog = prowl_dog($h, $note);
    $locks = prowl_locks($h, $note, $recent);
    return "<section class='pw-book'><h4>No. {$h['no']}</h4><div>" . prowl_week_art($h, $note, $now) . "<p class='pw-key'><span class='k-u'>somebody up</span><span class='k-a'>all asleep</span><span class='k-e'>nobody home</span><span class='k-n'>not watched</span></p><p class='sr'>" . e(prowl_week_words($h, $note, $now)) . '</p></div><dl>'
        . $row('Who', $who, 'Watch, or ask')
        . $row('Locks', $k('locks') ? ucfirst(prowl_lock_words($locks)) . '.' . ($note['visits'] > 0 ? ' The new one is on your account.' : '') : null, 'Knock and look')
        . $row('Dog', $k('dog') ? ($dog === null ? 'None.' : e($dog['name']) . (empty($dog['new']) ? '' : ', who is new') . '. Sleeps in ' . strtolower(MCC_PROWL_PLANS[$h['plan']]['rooms'][$dog['room']][0]) . ', ' . ($dog['wake'] < 35 ? 'with one ear up.' : ($dog['wake'] < 50 ? 'more or less.' : 'very soundly.'))) : null, 'Knock and listen')
        . $row('Their way in', $k('weak') ? e($h['weak']['say']) : null, 'The milkman would know')
        . $row('What is in there', $k('loot') ? e(ucfirst(prowl_loot_say($h, $note, $recent, $now))) . '.' : null, 'Mrs. Tibbs dusts it')
        . $row('The stairs', $k('stair') ? 'You know which one it is.' : null, 'Mrs. Tibbs scrubs them')
        . $row('If you are caught', $k('bluff') ? e($h['bluff'][0]) : null, 'They would know at the Drowned Rat')
        . $row('What they would miss', $k('dear') ? e($h['dear']['name']) . '.' : null, 'They would know at the Drowned Rat') . '</dl></section>';
}

/** The next twenty-four hours, as cells to choose from, by what the notebook says of them. What is sent is the moment and not how far off it is, or it would be another hour once the clock has struck. $pick: what was sent before. */
function prowl_hours_html(array $h, array $note, int $city, int $now, int $pick): string
{
    $out = '';
    $day = '';
    $pick = $pick >= prowl_hour(1, $now) ? $pick : 0;
    for ($i = 0; $i < 24; $i++) {
        $at = prowl_hour($i, $now);
        $sent = $i === 0 ? 0 : $at;
        $then = prowl_week($at) === $h['week'] ? $h : prowl_home($city, $h['door'], $at);
        $sure = $i === 0 ? 2 : ($then['stay'] === $h['stay'] ? prowl_sure($note, $at) : 0);
        $s = $sure === 0 ? 'n' : prowl_house($then, $sure === 2 ? $at : prowl_like($note, $at));
        $word = $s === 'n' ? '?' : MCC_PROWL_STATES[$s] . ($sure === 1 ? '?' : '');
        $out .= "<input type='radio' name='hour' value='{$sent}' id='h{$i}'" . ($sent === $pick ? ' checked' : '') . "><label for='h{$i}' class='s-{$s}" . ($sure === 1 ? ' guess' : '') . "'><b>" . ($i === 0 ? 'Now' : date('H:i', $at)) . "</b><small>{$word}</small></label>";
    }
    return "<div class='pw-hours'>{$out}</div>";
}

function prowl_tools_html(array $picked): string
{
    $out = '';
    foreach (MCC_PROWL_TOOLS as $k => [$name, $what]) {
        $out .= "<input type='checkbox' name='tools[]' value='{$k}' id='t-{$k}'" . (in_array($k, $picked, true) ? ' checked' : '') . "><label for='t-{$k}'><b>{$name}</b><small>{$what}</small></label>";
    }
    return "<div class='pw-tools'>{$out}</div>";
}

// ---------------------------------------------------------------- the night

/** The lowest noise that is known to wake somebody, and who: [number, name] or null. */
function prowl_lightest(array $x): ?array
{
    $low = null;
    foreach ($x['people'] as $p) {
        if ($p['s'] === 'z' && $p['kn'] && in_array('sleep', $x['know'], true) && ($low === null || $p['wake'] < $low[0])) {
            $low = [$p['wake'], $p['n']];
        }
    }
    if ($x['dog'] !== null && $x['dog']['s'] === 'z' && in_array('dog', $x['know'], true) && ($low === null || $x['dog']['wake'] < $low[0])) {
        $low = [$x['dog']['wake'], $x['dog']['name']];
    }
    return $low;
}

/** "3 min, noise 12", and who that is known to wake. */
function prowl_price(array $x, int $min, int $noise): string
{
    $n = prowl_loud($x, $noise);
    $low = prowl_lightest($x);
    return "{$min} min, " . ($n > 0 ? "noise {$n}" : 'no noise') . ($n > 0 && $low !== null && $x['noise'] + $n >= $low[0] ? '<em>Would wake ' . e($low[1]) . '</em>' : '');
}

/** The clock, how awake the house is, the bag, the constable, and the police if they are coming. */
function prowl_dash_html(array $x): string
{
    $marks = $say = '';
    foreach ($x['people'] as $p) {
        if ($p['s'] === 'z' && $p['kn'] && in_array('sleep', $x['know'], true)) {
            $marks .= "<u style='left:" . min(100, $p['wake']) . "%'></u>";
            $say .= '<span>' . e($p['n']) . ' wakes at ' . $p['wake'] . '</span>';
        }
    }
    if ($x['dog'] !== null && $x['dog']['s'] === 'z' && in_array('dog', $x['know'], true)) {
        $marks .= "<u style='left:{$x['dog']['wake']}%'></u>";
        $say .= '<span>' . e($x['dog']['name']) . ' wakes at ' . $x['dog']['wake'] . '</span>';
    }
    $c = prowl_copper($x);
    $knows = in_array('beat', $x['know'], true) || $c === 0;
    $w = prowl_weight($x);
    return "<div class='pw-dash'><div><small>The time</small><b>" . date('H:i', $x['at'] + $x['m'] * 60) . "</b></div><div><small>In the bag</small><b>{$w} <i>of {$x['cap']}</i></b></div><div><small>The constable</small><b>" . ($c === 0 ? 'Outside' : ($knows ? "{$c} min <i>off</i>" : '<i>who knows</i>')) . '</b></div>'
        . ($x['police'] !== null && $x['stage'] === 'in' ? "<div class='bad'><small>The police</small><b>" . max(0, $x['police'] - $x['m']) . ' min</b></div>' : '')
        . ($x['stage'] === 'step' ? '' : "<div class='pw-noise'><small>Noise <b>{$x['noise']}</b>, and it fades by one a minute</small><span class='pw-bar' role='img' aria-label='Noise {$x['noise']} of 100'><i style='width:{$x['noise']}%'></i>{$marks}</span><p>" . ($say !== '' ? $say : (in_array('sleep', $x['know'], true) ? ($x['stage'] !== 'in' || isset($x['heard']) || in_array('in', $x['know'], true) ? '' : '<span>You do not know who is in. You could listen</span>') : '<span>You never asked how they sleep</span>')) . '</p></div>') . '</div>';
}

/** The last few things that happened, the newest first. */
function prowl_log_html(array $x, int $many = 4): string
{
    $out = '';
    foreach (array_slice(array_reverse($x['log']), 0, $many) as [$tone, $text]) {
        $out .= "<li class='l-{$tone}'>" . e($text) . '</li>';
    }
    return $out === '' ? '' : "<ol class='pw-log' aria-live='polite'>{$out}</ol>";
}

/** The plan with a button over every room that can be walked into from here. */
function prowl_rooms_html(array $x, callable $press): string
{
    $rooms = prowl_plan($x)['rooms'];
    $out = '';
    foreach ($rooms as $id => [$name, , [$a, $b, $w, $h]]) {
        $pos = sprintf('left:%.2f%%;top:%.2f%%;width:%.2f%%;height:%.2f%%', ($a + 4) / 3.58, ($b + 6) / 2.22, $w / 3.58, $h / 2.22);
        $short = ucfirst((string)preg_replace('/^The (front |back |big |second )?/', '', $name));
        $short = $short === 'Room' ? 'Back room' : $short;
        $here = $x['room'] === $id;
        if ($x['stage'] === 'in' && $x['room'] !== '' && in_array($id, $rooms[$x['room']][3], true)) {
            if (prowl_lit($x, $id) !== null) {
                $out .= "<div class='rm shut' style='{$pos}'><b>{$short}</b><small>somebody is up</small></div>";
                continue;
            }
            [$min, $noise] = prowl_cost_go($x, $id);
            $stair = !in_array('stair', $x['know'], true) && $rooms[$x['room']][1] + $rooms[$id][1] === 1;
            $base = $stair ? (in_array('soles', $x['tools'], true) ? 2 : 4) : $noise;
            $n = prowl_loud($x, $base);
            $low = prowl_lightest($x);
            $out .= $press('go', $id, "<b>{$short}</b><small>{$min} min, " . ($stair ? "noise {$n} to " . prowl_loud($x, $noise) : "noise {$n}") . '</small>', 'rm go' . ($low !== null && $x['noise'] + prowl_loud($x, $noise) >= $low[0] ? ' risky' : ''), $pos);
        } else {
            $out .= "<div class='rm" . ($here ? ' here' : '') . "' style='{$pos}'><b>{$short}</b>" . ($here ? '<small>you</small>' : '') . '</div>';
        }
    }
    return "<div class='pw-map'>" . prowl_plan_art($x) . $out . '</div>';
}

/** The choices inside a house. $press($do, $what, $inner, $class) is one button. */
function prowl_inside_html(array $x, callable $press): string
{
    $rooms = prowl_plan($x)['rooms'];
    $btn = fn (string $do, string $what, string $b, string $s, string $c = ''): string => $press($do, $what, "<b>{$b}</b><small>{$s}</small>", 'pw-do ' . $c);
    $out = '';
    $scene = prowl_scene($x);
    if ($scene !== null) {
        $out .= "<section class='pw-scene'><p>" . e($scene['text']) . "</p><div class='pw-dos two'>" . $btn('a', '', e($scene['ways'][0]['label']), '') . $btn('b', '', e($scene['ways'][1]['label']), '') . '</div></section>';
    }
    $out .= '<h4>' . $rooms[$x['room']][0] . '</h4>';
    $things = '';
    foreach ($x['loot'][$x['room']] ?? [] as $n => [$id, $how, $s]) {
        if ($s === 1) {
            $t = prowl_thing($id, $x['kind']);
            [$min, $noise, $open] = prowl_cost_take($x, $n);
            $full = prowl_weight($x) + $t['w'] > $x['cap'];
            $about = "<b>{$t['name']}</b><small>" . ($open !== '' ? ucfirst($open) . '. ' : '') . ($full ? 'It will not go in the bag. ' : prowl_price($x, $min, $noise) . '. ') . "<i>Weighs {$t['w']}. " . prowl_dear_word($t) . '</i></small>';
            $things .= $full ? "<div class='pw-do off'>{$about}</div>" : $press('take', (string)$n, $about, 'pw-do take');
        }
    }
    $out .= $things !== '' ? "<div class='pw-dos'>{$things}</div>" : '';
    $done = $x['done'][$x['room']] ?? 0;
    $acts = '';
    if ($done < 2) {
        [$m, $n] = prowl_cost_look($x, true);
        $acts .= $btn('slow', '', $done === 1 ? 'Search it again, properly' : 'Search slowly', prowl_price($x, $m, $n) . '. Finds what is hidden');
    }
    if ($done < 1) {
        [$m, $n] = prowl_cost_look($x, false);
        $acts .= $btn('quick', '', 'Search fast', prowl_price($x, $m, $n) . '. Misses what is hidden');
    }
    $acts .= $btn('still', '', 'Keep still', '5 min, and the noise drops by 17. People walk past you');
    $acts .= isset($x['heard']) ? '' : $btn('hear', '', 'Listen to the house', '2 min. Who is in, and where');
    if ($x['dog'] !== null && $x['dog']['s'] === 'up' && in_array('sausage', $x['tools'], true)) {
        $acts .= $btn('feed', '', 'Feed ' . e($x['dog']['name']), '1 min, and it stops');
    }
    $way = prowl_out($x);
    if ($way !== '') {
        $c = prowl_copper($x) === 0 && $way === 'front' && $x['bag'] && $x['sky'] !== 'fog' && in_array('beat', $x['know'], true);
        $acts .= $btn('leave', '', ['front' => 'Out by the front door', 'back' => 'Out by the back', 'side' => 'Out the way you know', 'drop' => 'Drop from the window'][$way], $way === 'drop' ? 'It will cost you 12% of your health' : ($c ? 'The constable is right outside' : ($x['bag'] ? 'Home, with what is in the bag' : 'With nothing')), $x['bag'] && $way !== 'drop' ? 'main' : '');
    }
    $out .= "<div class='pw-dos'>{$acts}</div>";
    if ($x['bag']) {
        $out .= "<details class='pw-bag'" . (prowl_weight($x) >= $x['cap'] - 1 ? ' open' : '') . '><summary>The bag: ' . prowl_weight($x) . " of {$x['cap']}</summary><ul>";
        foreach ($x['bag'] as $n => [, , $id, $w]) {
            $t = prowl_thing($id, $x['kind']);
            $out .= "<li><span><b>{$t['name']}</b> <small>weighs {$w}. " . prowl_dear_word($t) . '</small></span>' . $press('put', (string)$n, 'Leave it', 'ghost') . '</li>';
        }
        $out .= '</ul></details>';
    }
    return $out;
}

/** What it looks to be worth, to somebody holding it in the dark. */
function prowl_dear_word(array $t): string
{
    return $t['dear'] ? 'Worth little, except to them' : ($t['kind'] === 'cash' ? 'Money is money' : ($t['v'] < 6 ? 'Worth little' : ($t['v'] < 13 ? 'Worth having' : ($t['v'] < MCC_PROWL_NAMED ? 'Worth a good deal' : 'It would be in the paper'))));
}

/** Outside, on the step: the ways in. */
function prowl_step_html(array $x, callable $press): string
{
    $out = "<div class='pw-dos'>";
    $weak = prowl_book()[$x['kind']]['weak'];
    foreach (['weak', 'back', 'front'] as $way) {
        if ($way === 'weak' && !in_array('weak', $x['know'], true)) {
            continue;
        }
        [$min, $noise, $how, $room] = prowl_cost_in($x, $way);
        $name = ['weak' => 'Their own way in', 'back' => 'Round the back', 'front' => 'The front door'][$way];
        if (prowl_lit($x, $room) !== null) {
            $out .= "<div class='pw-do off'><b>{$name}</b><small>There is a light in " . strtolower(prowl_plan($x)['rooms'][$room][0]) . ', and somebody in it</small></div>';
            continue;
        }
        $known = $way === 'weak' || in_array('locks', $x['know'], true);
        $picks = in_array('picks', $x['tools'], true);
        $jemmy = in_array('jemmy', $x['tools'], true);
        $cost = $known || ($way === 'back' && in_array('cutter', $x['tools'], true) && !$picks) ? prowl_price($x, $min, $noise) : ($picks ? '3 to 7 min, noise 3 to 7' : ($jemmy ? '1 min, noise 16 to 28' : '2 min, noise 28 to 44')) . ', by the lock, which you have not looked at';
        $to = $room === prowl_front($x) && !($way === 'weak' && $weak['kind'] === 'key');
        $eyes = $to ? ($x['sky'] === 'fog' ? '. Nobody can see you in this fog' : '. The street can see it') : ($x['beside'] && !($way === 'weak' && $weak['kind'] === 'key') ? '. By daylight, next door can see it' : '');
        $out .= $press('enter', $way, "<b>{$name}</b><small>" . ucfirst($how) . '. ' . $cost . $eyes . '</small>', 'pw-do' . ($way === 'weak' ? ' main' : ''));
    }
    return $out . ($x['m'] < MCC_PROWL_LONG ? $press('wait', '', '<b>Wait</b><small>15 min in a doorway, watching</small>', 'pw-do') : '') . $press('home', '', '<b>Go home</b><small>Not tonight. The evening is spent all the same</small>', 'pw-do') . '</div>';
}

/** Somebody has found them, or the police have come. */
function prowl_caught_html(array $x, callable $press): string
{
    $btn = fn (string $do, string $b, string $s, string $c = ''): string => $press($do, '', "<b>{$b}</b><small>{$s}</small>", 'pw-do ' . $c);
    $w = prowl_weight($x);
    if ($x['stage'] === 'law') {
        $up = $x['room'] !== '' && prowl_plan($x)['rooms'][$x['room']][1] >= 1 && $x['why'] !== 'step';
        $why = ['sent' => 'They were sent for, and they ran.', 'beat' => 'He had been going by when you tried the door. He has come back with a friend.', 'curtain' => 'The curtain across the road told them all about it.', 'beside' => 'Next door told them all about it.', 'late' => 'Somebody wondered, at last, about the light.', 'step' => 'You open the front door with a bag on your back, and he is standing there, about to try the handle.'][$x['why']] ?? '';
        return "<section class='pw-scene'><h4>The police</h4><p>{$why}</p></section><div class='pw-dos'>" . $btn('over', $up ? 'Out of the window' : 'Over the wall', ($w > 5 ? 'With no more than a weight of 5 out of the bag. ' : 'With the bag. ') . 'They will chase you' . ($up ? ', and it costs 18% of your health' : ''))
            . $btn('drop', 'Leave the bag, and go', 'They keep it. You are only a stranger who was running', 'main') . $btn('sit', 'Sit down and wait', 'The cells, tonight') . '</div>';
    }
    $p = $x['people'][$x['by']];
    $can = MCC_PROWL_RUN[$p['legs']];
    $h = prowl_home($x['city'], $x['door'], $x['at']);
    $out = "<section class='pw-scene'><h4>" . e(ucfirst($p['n'])) . '</h4><p>' . e(ucfirst($h['people'][$x['by']]['look'] ?? 'in a nightshirt')) . '. A candle, held quite steady. ' . ['Slow on their feet.', 'No runner.', 'Quick enough.', 'Built for running.'][$p['legs']] . ($p['grip'] ? ' And a grip like a gate.' : '') . "</p></section><div class='pw-dos'>";
    if (in_array('bluff', $x['know'], true) && !isset($x['bluffed'])) {
        $out .= $btn('bluff', 'Say the right thing', e($h['bluff'][0]), 'main');
    } elseif (!in_array('bluff', $x['know'], true)) {
        $out .= "<div class='pw-do off'><b>Say something</b><small>You do not know one thing about them. They would have told you, at the Drowned Rat</small></div>";
    }
    $out .= $btn('run', $w > 0 ? 'Run, with the bag' : 'Run', $w <= $can ? ($w > 0 ? "It weighs {$w}. " : '') . 'You are away, and they have seen your face' : ($p['grip'] ? "It weighs {$w}, and you could outrun them with {$can}. They will have you by the collar" : "It weighs {$w}, and you could outrun them with {$can}. You would be throwing things at them"), $w <= $can ? '' : 'risk');
    if ($w > 0) {
        $out .= $btn('drop', 'Drop the bag and run', 'Nothing in your hands. They have seen your face');
    }
    if (prowl_plan($x)['rooms'][$x['room']][1] === 1 && $x['room'] !== 'landing') {
        $out .= $btn('window', 'Through the window', 'With the bag, whatever it weighs. 18% of your health');
    }
    return $out . '</div>';
}

/** The morning after. */
function prowl_after_html(array $j): string
{
    $x = $j['scene'];
    $last = $x['log'] ? e(end($x['log'])[1]) : '';
    [$tone, $title] = ['clear' => ['win', 'Home, and nobody the wiser'], 'empty' => ['info', 'Home, with empty hands'], 'away' => ['info', 'Not tonight'], 'seen' => ['lose', $x['bag'] ? 'Home, and they know your face' : 'Home, without the bag'], 'law' => ['lose', 'Over the wall, with a whistle behind you'], 'jail' => ['lose', 'Caught']][$x['end']];
    $out = play_outcome($tone, $title, $last, ['money' => (int)($x['cash'] ?? 0), 'exp' => (int)($x['exp'] ?? 0), 'hp' => -(int)($x['skin'] ?? 0), 'jail' => (int)($x['minutes'] ?? 0)]);
    if (!empty($x['got'])) {
        $out .= "<section class='pw-haul'><h4>On the kitchen table</h4><ul>";
        foreach ($x['got'] as $id) {
            $t = prowl_thing($id, $x['kind']);
            $out .= "<li><b>{$t['name']}</b><span>" . e(strtr($t['text'], ['{s}' => prowl_home($j['city'], $j['door'], $j['at'])['s']])) . ($id === $j['named'] ? ' <em>It is in the paper.</em>' : '') . ($t['dear'] ? ' <em>Somebody will be looking for this.</em>' : '') . '</span></li>';
        }
        $out .= "</ul><p><a class='btn' href='prowl.php?at=orle'>See Mr. Orle</a></p></section>";
    }
    if ($x['end'] === 'law' && heat_facts($j['userid'])['chase'] !== null) {
        $out .= "<p><a class='btn' href='chase.php'>They are behind you</a></p>";
    }
    return $out;
}

// ---------------------------------------------------------------- Mr. Orle

function prowl_orle_html(array $hoard, array $r, int $city, int $now, callable $form): string
{
    $f = prowl_words()['fence'];
    $mood = $r['memo']['mood'];
    $tier = $mood >= 15 ? 2 : ($mood > -10 ? 1 : 0);
    [$want, $whom, $left] = prowl_want($r, $now);
    $said = $r['memo']['said'];
    $says = $said !== null && isset($f['keeps'][$said[0]]) && $said[2] > $now - 12 * 86400 && $said[2] < $now - 60 ? '<p>' . e(strtr($f['keeps'][$said[0]], ['{t}' => $said[1]])) . '</p>' : '';
    $kinds = ['silver' => 'silver', 'clock' => 'clocks', 'jewel' => 'jewels', 'paper' => 'papers and books', 'picture' => 'pictures', 'machine' => 'machines', 'curio' => 'curiosities', 'wear' => 'clothes', 'drink' => 'drink'];
    $out = "<section class='pw-orle'>" . prowl_orle_art() . "<div><h3>{$f['name']}</h3><p class='quiet'>{$f['trade']}</p><p class='say'>" . e(prowl_pick($f['hello'][$tier], "hello|{$r['userid']}|" . date('Ymd', $now))) . "</p>{$says}<p>" . ($left > 0 ? "This week he pays well for <b>{$kinds[$want]}</b>. It is for " . e($whom) . '.' : 'He has all that he was asked for this week.') . '</p></div></section>';
    $plain = $dear = '';
    foreach ($hoard as $t) {
        $w = $t['what'];
        [$pay, , $why] = prowl_offer($t, $r, $now);
        $hot = $t['hot'] > $now;
        $about = "<div><b>{$w['name']}</b>" . ($hot ? "<em>In the paper for another " . clock_left($t['hot'] - $now) . '</em>' : '') . '<p>' . e($w['text']) . '</p>';
        $sell = $form('sell', "<button class='" . ($w['dear'] || $hot ? 'ghost' : '') . "'>Sell for " . money_formatter($pay) . '</button>' . ($why && !$w['dear'] ? '<small>' . ucfirst(implode(', ', $why)) . '</small>' : ''), ['id' => $t['id']]);
        if (!$w['dear']) {
            $plain .= "<li>{$about}</div><div class='acts'>{$sell}</div></li>";
            continue;
        }
        $home = $t['home'] ?? null;
        $where = 'No. ' . ($t['door'] + 1) . ', ' . prowl_street($t['city']);
        if ($home !== null) {
            $about .= "<blockquote>" . e($home['dear']['card']) . "<cite>A card in the window of {$where}" . ($t['city'] !== $city ? ', ' . city_name($t['city']) : '') . '</cite></blockquote>';
        } else {
            $about .= "<p class='quiet'>They have moved away from {$where}, and left no address.</p>";
        }
        if ($t['state'] === 'asked') {
            $wait = $t['at'] + MCC_PROWL_POST - $now;
            $acts = $wait > 0 ? '<small>They will have the money in ' . clock_left($wait) . '.</small>' : $form('collect', '<button>Pick up ' . money_formatter($t['worth'] * MCC_PROWL_ASK) . '</button>', ['id' => $t['id']]);
        } else {
            $acts = '';
            if ($home !== null && $t['city'] === $city) {
                $acts .= $form('back', '<button>Put it back on the step</button>', ['id' => $t['id']]) . $form('ask', "<button class='ghost'>Ask " . money_formatter($t['worth'] * MCC_PROWL_ASK) . ' for it</button>', ['id' => $t['id']]);
            } elseif ($home !== null) {
                $acts .= '<small>To give it back you have to be in ' . city_name($t['city']) . '.</small>';
            }
            $acts .= ($t['state'] === 'held' ? $form('keep', "<button class='ghost'>Keep it</button>", ['id' => $t['id']]) : '<small>It is on your shelf.</small>') . $sell;
        }
        $dear .= "<li>{$about}</div><div class='acts'>{$acts}</div></li>";
    }
    $out .= $dear === '' ? '' : "<h4>Somebody misses these</h4><ul class='pw-things dear'>{$dear}</ul>";
    return $out . '<h4>What you have for him</h4>' . ($plain === '' ? '<p>Nothing. He looks at your hands, and then at the door.</p>' : "<ul class='pw-things'>{$plain}</ul>");
}

/** The shop: Mr. Orle behind his counter, and forty clocks that nearly agree. */
function prowl_orle_art(): string
{
    $o = '';
    $r = art_random(77);
    [$hh, $mm] = [(int)date('G'), (int)date('i')];
    foreach ([[34, 34, 17], [80, 26, 12], [116, 40, 15], [156, 26, 11], [268, 30, 16], [308, 42, 11], [230, 24, 10], [30, 82, 11], [306, 84, 14], [74, 70, 14]] as $k => [$x, $y, $s]) {
        $m = $mm + $r(-6, 6);
        $a = deg2rad($m * 6 - 90);
        $b = deg2rad(($hh % 12 + $m / 60) * 30 - 90);
        $o .= ($k % 3 === 0 ? "<path d='M" . ($x - $s - 3) . ' ' . ($y - $s - 3) . 'h' . (2 * $s + 6) . 'v' . (2 * $s + 16) . 'h-' . (2 * $s + 6) . "z' fill='#5A3B26'/>" : "<circle cx='{$x}' cy='{$y}' r='" . ($s + 3) . "' fill='" . ($k % 2 ? '#8A6A2A' : '#3E3A44') . "'/>") . "<circle cx='{$x}' cy='{$y}' r='{$s}' fill='#E9E0C6'/><path d='M{$x} {$y}L" . round($x + cos($a) * $s * .8, 1) . ' ' . round($y + sin($a) * $s * .8, 1) . "M{$x} {$y}L" . round($x + cos($b) * $s * .5, 1) . ' ' . round($y + sin($b) * $s * .5, 1) . "' stroke='#1A1410' stroke-width='1.800' stroke-linecap='round'/>";
    }
    return "<svg viewBox='0 0 340 200' aria-hidden='true'><path d='M0 0h340v200H0z' fill='#231A1C'/><path d='M0 108h340v5H0z' fill='#3A2A22'/>{$o}<path d='M132 172q-2-50 24-60h34q26 10 24 60z' fill='#2E4038'/><path d='M160 112l13 22 13-22z' fill='#E9E0C6'/><path d='M171 120h5l3 30-5 6-5-6z' fill='#8C2F2B'/><path d='M157 78q0-22 17-22t17 22q0 24-17 33-17-9-17-33z' fill='#C99C78'/><path d='M156 82q-6-14 2-20-2 8 2 12zM192 82q6-14-2-20 2 8-2 12z' fill='#C9C4B8'/><path d='M160 94q14-6 28 0-2 9-14 9t-14-9z' fill='#C9C4B8'/><path d='M163 77h7M178 77h7' stroke='#1A1410' stroke-width='2.200'/><path d='M177 70h10v11h-10z' fill='#171214'/><path d='M179 81h6l-1 5h-4z' fill='#8A6A2A'/><path d='M0 164h340v36H0z' fill='#6B4630'/><path d='M0 164h340v6H0z' fill='#8A5C3E'/><path d='M236 164v-14q0-12 12-12t12 12v14z' fill='#2F3440'/><path d='M80 150h36v14H80z' fill='#B98A22'/><path d='M84 154h28' stroke='#6B4A10' stroke-width='2'/><path d='M280 164q-4-18 8-20l0-7 5 5h6l5-5v8q2 10-4 12l2 7z' fill='#121014'/><path d='M291 146h1M299 146h1' stroke='#E3B53A' stroke-width='2'/></svg>";
}
