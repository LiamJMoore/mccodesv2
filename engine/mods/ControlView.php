<?php
declare(strict_types=1);

/** LMCodes: the pages of control.php, one function for each thing a player may be looking at. The rules are in Control.php and the four files it names. */

/** A form of one or more buttons that make a move in the shift that is on. */
function control_form(array $c, string $token, string $inner, string $act = '', string $class = ''): string
{
    return play_form('control.php?do=act', 'control', $inner, ['do' => 'act', 'seq' => $c['seq']] + ($act !== '' ? ['act' => $act] : []), $class, $token);
}

function control_clock(int $minutes): string
{
    $m = (($minutes % 1440) + 1440) % 1440;
    return sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
}

/** What happened last, over the thing itself. */
function control_after(array $s): string
{
    $last = $s['log'] ? $s['log'][count($s['log']) - 1] : null;
    $o = $last !== null && $last['text'] !== '' ? "<p class='ct-after t-{$last['tone']}' role='status' data-tone='{$last['tone']}'>" . control_html($last['text']) . '</p>' : '';
    return $o . (!empty($s['help']) ? "<p class='ct-after t-help'>" . control_html($s['help']) . '</p>' : '');
}

/** The foot of every shift: who is on with you, what they would do for you, and the way out. */
function control_foot(array $s, array $c, string $token): string
{
    $p = control_crew()[$s['with']];
    $trust = $c['memo']['crew'][$s['with']][0] ?? 0;
    $ask = $s['practice'] || isset($s['asked_crew']) ? '' : ($trust >= MCC_CONTROL_TRUST ? control_form($c, $token, "<button class='ghost'>Ask {$p['first']}</button>", 'ask') : '');
    return "<footer class='ct-foot'><span class='ct-face'>" . person_svg($p['look']) . '</span><p><b>' . $p['first'] . '</b> is on with you.' . ($s['practice'] ? ' This is practice: it pays nothing, and nothing in it is real.' : ($ask !== '' ? ' You may ask once.' : (isset($s['asked_crew']) ? '' : ' Not somebody you know well, yet.'))) . "</p>{$ask}" . control_form($c, $token, "<button class='ghost quiet'>Walk out</button>", 'stop', 'out') . '</footer>';
}

/** The name of a shift. */
function control_name(array $s): string
{
    return match ($s['is']) { 'desk' => desk_hours()[$s['hour']]['name'], 'black' => 'Black start', 'fault' => 'A street in the dark', default => switch_jobs()[$s['job']]['name'] };
}

// ---- the desk

/** About where the needle comes to rest when the sum is out by so much: [MW of response there is, MW for a hertz of it, and MW for a hertz after it has run out]. */
function desk_give(array $s): array
{
    $u = $s['u'];
    return [$u['sets'] * 50 + ($u['water'] > 0 ? 120 : 0) + ($s['charge'] > 0.3 ? 100 - max(0, $u['cells']) : 0), $u['sets'] * 120 + ($u['water'] > 0 ? 260 : 0) + 500, 55];
}

function control_desk(array $c, array $s, string $token): string
{
    $h = desk_hours()[$s['hour']];
    $u = $s['u'];
    $t = $s['t'];
    $see = desk_forecast($s, $t + 1);
    $stand = desk_stand($s);
    $ways = desk_ways($s);
    $wind = $see['wind'];
    $made = desk_made($s, $stand) + $wind;
    $dem = $see['dem'] - (int)round($s['shed']);
    $end = control_clock($h['from'] + 5 * ($t + 1));
    $at = $h['from'] + 5 * $t + (int)floor($s['sec'] / 60);
    [$room, $k, $k2] = desk_give($s);
    [$big, $low] = desk_cover($s);
    $o = "<header class='ct-head'><h3 tabindex='-1' data-now>{$h['name']}</h3><p>" . control_clock($at) . " <span>until " . control_clock($h['from'] + 5 * $s['steps']) . "</span></p><ol class='ct-steps' aria-label='Step " . ($t + 1) . " of {$s['steps']}'>";
    for ($i = 0; $i < $s['steps']; $i++) {
        $o .= "<li class='" . ($i < $t ? 'was' : ($i === $t ? 'is' : '')) . "'></li>";
    }
    $o .= '</ol></header>' . control_after($s);
    if (!$s['log']) {
        $o .= "<div class='ct-brief'><p>" . control_html($h['brief']) . '</p><p><b>' . control_html(control_crew()[$s['with']]['first']) . ':</b> ' . control_html('"' . $h['tip'] . '"') . '</p></div>';
    }
    $trace = $s['trace'] ?: [50.0, 50.0];
    $o .= "<div class='ct-glass'><div class='ct-hz'>" . desk_dial($s['f']) . "<p><b data-hz>" . number_format($s['f'], 2) . '</b> Hz</p></div><div>' . desk_trace($trace, 'The frequency over the last five minutes', 150) . "<p class='ct-cap'>" . ($s['sec'] > 0 ? 'Stopped, ' . (int)round((MCC_DESK_STEP - $s['sec']) / 60) . ' minutes before ' . $end : 'The last five minutes. The green is where it belongs.') . '</p></div></div>';
    if (!$s['log']) {
        $o .= "<details class='ct-how'><summary>What am I looking at?</summary><p>Everything electric in the country turns, or hums, fifty times a second. While what is made equals what is used, it stays there. Use more than is made and it slows; make more than is used and it runs away. You set what is made, five minutes ahead. A hundred megawatts out is about a tenth on the dial.</p><p>Keep the needle in the green, do not spend more than you must, and always have enough in hand for the largest thing to fail. At 48.8 the relays start to put streets off without asking you.</p></details>";
    }
    // the next half hour
    $line = $times = [];
    for ($i = $t; $i <= min($s['steps'], $t + 6); $i++) {
        $f = desk_forecast($s, $i);
        $line[] = [$i, $f['dem'] - (int)round($s['shed']), $f['wind'], $i === $t ? 0 : $f['band']];
        $times[] = control_clock($h['from'] + 5 * $i);
    }
    $told = '';
    foreach ($s['events'] as $e) {
        if (isset($e['told']) && !isset($e['done'])) {
            $told = "<b>Half time is due at about " . control_clock($h['from'] + 5 * $e['told'] + 2) . '.</b> ';
        }
    }
    $o .= "<div class='ct-next'>" . desk_ahead($line, desk_made($s, $stand), $times) . "<div><p>{$told}The band is what the city is expected to want. The gold line is what there will be, wind and all, if you touch nothing.</p><p class='" . ($low >= 49.2 ? 'ok' : 'no') . "'><b>If the largest thing went now</b> ({$big} MW), you would " . ($low < 48.8 ? 'fall past <b>48.80' : 'touch <b>' . number_format($low, 2)) . '</b>. ' . ($low >= 49.2 ? 'You are covered.' : ($low >= 48.8 ? 'That is not enough in hand.' : 'Streets would go off.')) . '</p></div></div>';
    // the rack
    $n = fn (float $v): string => number_format(abs($v));
    $sign = fn (int $v): string => ($v > 0 ? '+' : ($v < 0 ? '&minus;' : '')) . abs($v);
    $rack = [];
    $full = $u['sets'] * MCC_DESK_SET[1];
    $left = (MCC_DESK_STEP - $s['sec']) / 60;
    $gas = [];
    foreach ($ways['gas'] as $g => $mw) {
        $gas[$g] = [[-2 => 'Down hard', -1 => 'Down', 0 => 'Hold', 1 => 'Up', 2 => 'Up hard'][$g], number_format($mw), $mw];
    }
    $rack[] = ['gas', 'Gas, at Gallows Road', "{$u['sets']} " . ($u['sets'] === 1 ? 'set' : 'sets') . ', giving ' . $n($u['gas']) . ' of ' . $n($full) . '. Slow and cheap.', $gas];
    $water = [];
    foreach ($ways['water'] as $w => $mw) {
        $water[$w] = [$w < 0 ? 'Pump' : ($w === 0 ? 'Shut' : 'Give'), $w === 0 ? '0' : ($w < 0 ? '&minus;' : '') . $n($w), $mw];
    }
    $rack[] = ['water', 'Water, at Quarry Hill', 'The lake holds ' . round($s['lake']) . ' MWh. Quick. While it runs, it catches falls.', $water, $s['lake'] / MCC_DESK_LAKE];
    $cells = [];
    foreach ($ways['cells'] as $w => $mw) {
        $cells[$w] = [$w < 0 ? 'Fill' : ($w === 0 ? 'Ready' : 'Give'), $w === 0 ? '0' : ($w < 0 ? '&minus;' : '') . $n($w), $mw];
    }
    $rack[] = ['cells', 'The battery, at Tannery Lane', round($s['charge']) . ' MWh in it. Instant, and soon empty. At nought it is all in hand.', $cells, $s['charge'] / MCC_DESK_CELLS[1]];
    if ($ways['cable']) {
        $cable = [];
        foreach ($ways['cable'] as $w => $mw) {
            $cable[$w] = [$w < 0 ? 'Sell' : ($w === 0 ? 'Rest' : 'Buy'), $w === 0 ? '0' : ($w < 0 ? '&minus;' : '') . $n($w), $mw];
        }
        $rack[] = ['cable', 'The cable under the Sound', ($u['next'] === 0 ? 'Resting' : ($u['next'] > 0 ? 'Bringing in ' : 'Taking away ') . $n($u['next'])) . '. What you ask for now comes after ' . $end . '.', $cable];
    } else {
        $rack[] = ['cable', 'The cable under the Sound', 'Out of order until ' . control_clock($h['from'] + 5 * $u['out']) . ' at least.', []];
    }
    $rack[] = ['old', 'Old Florence', ['Asleep. Ten minutes to wake her, and she costs five times what gas does.', 'Waking. Ready after ' . control_clock($h['from'] + 5 * ($t + 1)) . '.', 'Nearly warm.', 'Running. 140 MW, and a noise.'][$u['old']], [0 => [$u['old'] ? 'Stop' : 'Let her sleep', '0', 0], 1 => [$u['old'] ? 'Keep her' : 'Wake her', '140', $ways['old'][1]]]];
    $rack[] = ['down', 'Turn-down', $u['down'] > 0 ? 'The cold stores and the baths have switched off for you, until ' . control_clock($h['from'] + 5 * ($t + $u['down'])) . '.' : ($ways['down'] ? 'Cold stores and swimming baths, who will switch off for a quarter of an hour. ' . ($u['downs'] === 1 ? 'Once more' : 'Twice') . ' tonight.' : 'They have done all they are going to do tonight.'), $ways['down'] ? [0 => ['Leave them', '0', 0], 1 => ['Ask them', '90', MCC_DESK_DOWN[0]]] : []];
    if ($ways['trim']) {
        $trim = [];
        foreach ($ways['trim'] as $w => $mw) {
            $trim[$w] = [$w ? 'Hold back' : 'Let it blow', $w ? '&minus;' . $w : '0', $mw];
        }
        $rack[] = ['trim', 'The wind, on the Moor', 'Giving about ' . $n($wind - $u['trim']) . '. Free, and a pity to waste.', $trim];
    }
    if (isset($ways['back'])) {
        $rack[] = ['back', 'Streets that are off', $n($s['shed'] * MCC_DESK_HOMES) . ' homes. They come back only while the needle is above 49.75.', [0 => ['Not yet', '0', 0], 1 => ['Half', '+' . $n($ways['back'][1]), 0], 2 => ['All', '+' . $n($ways['back'][2]), 0]]];
    }
    $base = MCC_DESK_BASE + $wind + ($u['down'] > ($s['sec'] > 0 ? 0 : 1) ? MCC_DESK_DOWN[0] : 0);
    $in = "<div class='ct-rack'><p class='ct-fixed'><b>" . MCC_DESK_BASE . "</b> from Marrow Fen, whatever happens, and about <b>{$wind}</b> of wind" . ($s['hour'] === 'sunday' ? ' and sun' : '') . '.</p>';
    foreach ($rack as $r) {
        [$key, $name, $line, $of] = $r;
        $in .= "<fieldset class='u-{$key}'><legend>{$name}</legend><p>{$line}</p>" . (isset($r[4]) ? "<i class='ct-tank' aria-hidden='true'><i style='width:" . round(100 * $r[4]) . "%'></i></i>" : '');
        if ($of) {
            $in .= "<div class='ct-ways'>";
            foreach ($of as $v => [$say, $fig, $mw]) {
                $in .= "<label><input type='radio' name='{$key}' value='{$v}' data-mw='{$mw}'" . ($key === 'back' ? " data-dem='" . $ways['back'][$v] . "'" : '') . ($stand[$key] === $v ? ' checked' : '') . "/><span><small>{$say}</small>{$fig}</span></label>";
            }
            $in .= '</div>';
        }
        $in .= '</fieldset>';
    }
    $out = $made - $dem;
    $in .= "</div><div class='ct-run' data-base='{$base}' data-want='{$dem}' data-room='{$room}' data-k='{$k}' data-more='{$k2}'><p><small>At {$end}</small><span>wanted <b data-want-is>" . number_format($dem) . '</b></span><span>made <b data-made>' . number_format($made) . "</b></span><strong data-out class='" . (abs($out) < 25 ? 'ok' : 'no') . "'>" . (abs($out) < 5 ? 'level' : ($out > 0 ? "{$out} too much" : -$out . ' short')) . "</strong></p><button class='big'>" . ($s['sec'] > 0 ? 'Now. Go' : 'Run five minutes') . '</button></div>';
    return "<div class='ct ct-desk" . ($s['sec'] > 0 ? ' alarm' : '') . "'>" . $o . control_form($c, $token, $in, 'run', 'ct-form') . control_foot($s, $c, $token) . '</div>';
}

// ---- black start

function control_black(array $c, array $s, string $token): string
{
    [$bite, $of] = black_bite($s);
    $load = black_load($s);
    $at = 90 + 5 * $s['t'];
    $o = "<header class='ct-head'><h3 tabindex='-1' data-now>Black start</h3><p>" . control_clock($at) . " <span>" . ($s['steps'] - $s['t']) . " moves left</span></p><ol class='ct-steps' aria-label='Move " . ($s['t'] + 1) . " of {$s['steps']}'>";
    for ($i = 0; $i < $s['steps']; $i++) {
        $o .= "<li class='" . ($i < $s['t'] ? 'was' : ($i === $s['t'] ? 'is' : '')) . "'></li>";
    }
    $o .= '</ol></header>' . control_after($s);
    if (!$s['log']) {
        $o .= "<div class='ct-brief'><p>Half past one in the morning, and there is not a light from the hill to the sea. There is one place that can start with nothing but a lake and a valve. Somebody has rung to say that it is ready. They sound very young.</p><p><b>" . control_crew()[$s['with']]['first'] . ":</b> &ldquo;Hospital first. Then give Gallows Road its own pumps, because you will want those sets. And never take a bite bigger than you can chew: it all comes down, and you begin again.&rdquo;</p></div>";
    }
    $sets = black_sets($s);
    $side = "<dl class='ct-facts'><div><dt>The most you can pick up at once</dt><dd><b>{$bite}</b> MW</dd></div><div><dt>On now</dt><dd><b>{$load}</b> of " . number_format(black_room($s)) . " MW</dd></div></dl><ul class='ct-bite'>";
    foreach ($of as [$name, $mw]) {
        $side .= "<li>{$name} <b>{$mw}</b></li>";
    }
    $side .= '</ul>' . ($s['log'] ? '' : "<p class='ct-cap'>On the map a red cross is a place that cannot wait, and a plain square is homes. A dead line is dark. Cold houses take more than usual, because every heater in them has been waiting.</p>");
    if ($sets < 2 && $s['own'] >= 0) {
        $next = array_values(array_filter($s['sets'], fn (int $t): bool => $t > $s['t']));
        $side .= $next ? "<p>The next gas set comes on in <b>" . (min($next) - $s['t']) . '</b> ' . (min($next) - $s['t'] === 1 ? 'move' : 'moves') . '. Within two moves of that it wants at least ' . (70 * ($sets + 1)) . ' MW to push against, or it goes off again.</p>' : '';
    }
    $ways = black_ways($s);
    $o .= "<div class='ct-two'><div class='ct-mapbox'>" . black_map($s) . '</div><div>';
    if ($s['dial'] !== null) {
        $o .= "<h4>Three chances to close it</h4><p>The needle shows how far your system is from theirs. Close when it is just before twelve and creeping up on it, clockwise.</p><form action='control.php?do=act' method='post' data-play class='play ct-dials'><input type='hidden' name='verf' value='{$token}'/><input type='hidden' name='do' value='act'/><input type='hidden' name='seq' value='{$c['seq']}'/>";
        foreach ($s['dial'] as $i => $d) {
            $o .= "<button name='act' value='dial{$i}'>" . black_dial($d) . '<b>Close it here</b></button>';
        }
        $o .= '</form>' . control_form($c, $token, "<button class='ghost'>Let it go by, five minutes</button>", 'wait');
    } else {
        $rows = ['Without power, and on a tank of diesel' => [], 'Give back' => [], 'Make a line live' => []];
        foreach (MCC_BLACK_BLOCKS as $k => $b) {
            if (in_array($k, $s['on'], true)) {
                continue;
            }
            $can = isset($ways[$k]);
            $tank = isset($s['tank'][$k]) ? $s['tank'][$k] - $s['t'] : 0;
            if (!$can && $b[5] === 0) {
                continue;
            }
            $note = $b[5] > 0 ? (in_array($k, $s['missed'], true) ? "<em class='no'>The tank is dry</em>" : "<em class='" . ($tank <= 2 ? 'no' : '') . "'>Diesel for {$tank} " . ($tank === 1 ? 'move' : 'moves') . '</em>') : '';
            $mw = $s['size'][$k][1] > $s['size'][$k][0] + 2 ? "usually {$s['size'][$k][0]} MW, cold about <b>{$s['size'][$k][1]}</b>" : "<b>{$s['size'][$k][1]}</b> MW";
            $rows[$b[5] > 0 ? 'Without power, and on a tank of diesel' : 'Give back'][] = "<li><div><b>{$b[1]}</b>{$note}<small>{$mw}" . ($b[6] !== '' ? ". {$b[6]}." : '. ' . number_format($b[4]) . ' homes.') . '</small></div>' . ($can ? "<button name='act' value='{$k}'>On</button>" : "<span class='ct-no'>No way to " . MCC_BLACK_PLACES[$b[0]][0] . ' yet</span>') . '</li>';
        }
        foreach (MCC_BLACK_LINES as $k => [$a, $z, $wants]) {
            if (isset($ways[$k])) {
                [$from, $to] = in_array($a, $s['live'], true) ? [$a, $z] : [$z, $a];
                $again = in_array($to, $s['live'], true);
                $rows['Make a line live'][] = '<li><div><b>' . MCC_BLACK_PLACES[$from][0] . ' to ' . MCC_BLACK_PLACES[$to][0] . '</b><small>' . ($k === 'dc' ? "To another live system. Wants {$wants} MW on yours before you try." : ($wants ? "A long line. Wants {$wants} MW on the system first." : ($again ? 'A second way round. It adds nothing tonight.' : 'Five minutes.'))) . "</small></div><button class='line' name='act' value='{$k}'>" . ($k === 'dc' ? 'Join' : 'Live') . '</button></li>';
            }
        }
        $o .= $side . "</div></div><form action='control.php?do=act' method='post' data-play class='play ct-moves'><input type='hidden' name='verf' value='{$token}'/><input type='hidden' name='do' value='act'/><input type='hidden' name='seq' value='{$c['seq']}'/>";
        foreach ($rows as $title => $list) {
            if ($list) {
                $o .= "<section><h4>{$title}</h4><ul>" . implode('', $list) . '</ul></section>';
            }
        }
        return "<div class='ct ct-dark'>" . $o . "<p class='ct-wait'><button class='ghost' name='act' value='wait'>Wait five minutes</button></p></form>" . control_foot($s, $c, $token) . '</div>';
    }
    return "<div class='ct ct-dark'>" . $o . '</div></div>' . control_foot($s, $c, $token) . '</div>';
}

// ---- a fault

function control_fault(array $c, array $s, string $token): string
{
    $n = count($s['st']);
    $live = fault_live($s)['live'];
    $ways = fault_ways($s);
    $dark = fault_dark($s);
    $at = $s['at'];
    $here = $s['st'][$at] ?? null;
    $rows = intdiv($n + 1, 3) + 1;
    $h = 62 + ($rows - 1) * 118 + 62;
    $btn = fn (string $key, string $say, string $class = '', string $more = ''): string => "<button name='act' value='{$key}'" . ($class ? " class='{$class}'" : '') . "><b>{$say}</b><small>" . ($ways[$key] > 0 ? $ways[$key] . ' min' : 'and finish') . "{$more}</small></button>";
    $form = "<form action='control.php?do=act' method='post' data-play class='play {c}'><input type='hidden' name='verf' value='{$token}'/><input type='hidden' name='do' value='act'/><input type='hidden' name='seq' value='{$c['seq']}'/>";
    $o = "<header class='ct-head'><h3 tabindex='-1' data-now>A street in the dark</h3><p>" . ($s['min'] < 60 ? $s['min'] . ' min' : intdiv($s['min'], 60) . ' h ' . $s['min'] % 60) . " <span>since it went</span></p><p class='ct-lost'><b>" . number_format($dark) . '</b> <span>' . ($dark === 1 ? 'home' : 'homes') . ' dark now</span></p></header>' . control_after($s);
    if (!$s['log']) {
        $o .= "<div class='ct-brief'><p>The breaker at Hangman Lane has tripped, and everything along the cable is dark, as far as " . $s['st'][$s['open']]['name'] . ', where a switch is kept open. Beyond that they are fed from Marketgate, and are all right. One length of cable between two huts is broken. Find it, open the switches at both ends of it, give everybody else their light back, and say where to dig.</p><p><b>' . control_crew()[$s['with']]['first'] . ':</b> &ldquo;Start in the middle. A flag that is down says that the fault went by. A flag that is up says that it never got there. Then it is only halves.&rdquo;</p></div>';
    }
    // the map, with a button on each hut
    $pins = '';
    foreach ($s['st'] as $i => $p) {
        [$x, $y] = fault_at($i, $n);
        $say = "<b>{$p['name']}</b><small>" . ($i === $at ? 'You are here' : $ways["go{$i}"] . ' min away') . '</small>';
        $pins .= "<span class='pin" . ($i === $at ? ' at' : '') . "' style='left:" . round(($x - 60) / 4, 2) . '%;top:' . round(($y + ($i === $at ? 42 : 24)) / $h * 100, 2) . "%'>" . ($i === $at ? $say : "<button name='act' value='go{$i}' aria-label='Drive to " . strip_tags($p['name']) . ", {$ways["go{$i}"]} minutes'>{$say}</button>") . '</span>';
    }
    foreach ([0 => ['Hangman Lane', 'a'], $n + 1 => ['Marketgate', 'b']] as $i => [$name, $end]) {
        [$x, $y] = fault_at($i, $n);
        $pins .= "<span class='pin' style='left:" . round(($x - 60) / 4, 2) . '%;top:' . round(($y + 24) / $h * 100, 2) . "%'><b>{$name}</b><small>" . ($s[$end] ? 'Breaker in' : 'Tripped') . '</small></span>';
    }
    $o .= "<div class='ct-two ct-street'>" . str_replace('{c}', 'ct-mapbox', $form) . fault_map($s) . $pins . "</form><div class='ct-do'>";
    if ($here) {
        $o .= "<h4>{$here['name']}</h4><p>{$here['homes']} homes, " . (isset($live[$at]) ? 'with light.' : 'dark.') . ($here['read'] ? ' ' . ['yes' => 'The flag is down: the fault went by.', 'no' => 'The flag is up: the fault never got here.', 'dud' => 'The flag here is broken.'][$here['flag']] : '') . '</p>';
    } else {
        $o .= '<h4>Hangman Lane</h4><p>You are in the yard, with the engine running. Pick somewhere to drive to on the map.</p>';
    }
    $o .= str_replace('{c}', 'ct-acts', $form);
    if (isset($ways['flag'])) {
        $o .= $btn('flag', 'Read the flag', 'main');
    }
    if ($here) {
        foreach (['l' => $at - 1, 'r' => $at + 1] as $side => $to) {
            $o .= $btn("{$side}{$at}", ($here[$side] ? 'Open' : 'Close') . ' the switch towards ' . fault_name($s, $to));
        }
        foreach (['tl' => 'back towards ' . fault_name($s, $at - 1), 'tr' => 'on towards ' . fault_name($s, $at + 1)] as $key => $to) {
            if (isset($ways[$key])) {
                $o .= $btn($key, 'Test the cable ' . $to, '', ', as far as the next open switch');
            }
        }
    }
    foreach (['a' => 'Hangman Lane', 'b' => 'Marketgate'] as $key => $name) {
        if (isset($ways[$key])) {
            $o .= $btn($key, "Ask the desk to close the breaker at {$name}", '', '. If the fault is still on it, it will trip');
        }
    }
    $o .= '</form>';
    $far = '';
    foreach ($s['st'] as $i => $p) {
        if ($p['far'] && $i !== $at) {
            foreach (['l' => $i - 1, 'r' => $i + 1] as $side => $to) {
                $far .= $btn("{$side}{$i}", $p['name'] . ': ' . ($p[$side] ? 'open' : 'close') . ' towards ' . fault_name($s, $to));
            }
        }
    }
    if ($far !== '') {
        $o .= '<h5>Switches that the desk can work from here</h5>' . str_replace('{c}', 'ct-acts', $form) . $far . '</form>';
    }
    $loose = fault_loose($s);
    if ($loose) {
        $o .= "<h5>Say where to dig</h5><p>Only a length that is open at both ends. Whoever is still dark then stays dark until it is mended.</p>" . str_replace('{c}', 'ct-acts', $form);
        foreach ($loose as $j) {
            $o .= in_array($j, $s['known'], true) ? '' : $btn("dig{$j}", 'Between ' . fault_name($s, $j) . ' and ' . fault_name($s, $j + 1), 'dig');
        }
        $o .= '</form>';
    }
    return "<div class='ct ct-van'>" . $o . '</div></div>' . control_foot($s, $c, $token) . '</div>';
}

// ---- switching

/** The order, on a card that everybody carries. */
const MCC_CONTROL_CARD = ['Plan it' => 'Name everything that could come in at the work.', 'Ask the desk' => 'Nothing moves until they know.', 'Switch out' => 'Give people another way round first. Then the breaker, and only then the gates.', 'Lock' => 'Every gate that stands between you and something live.', 'Prove it dead' => 'Try the tester on something live. Try the job. Try the tester again.', 'Earth it' => 'At the work.', 'Permit' => 'Hand it over. They work. Take it back, and count them.', 'And back' => 'Earths, locks, gates, breaker. The other way about.'];

function control_switch(array $c, array $s, string $token): string
{
    $j = switch_job($s);
    $dark = switch_dark($j, $s['on']);
    $form = "<form action='control.php?do=act' method='post' data-play class='play {c}'><input type='hidden' name='verf' value='{$token}'/><input type='hidden' name='do' value='act'/><input type='hidden' name='seq' value='{$c['seq']}'/>";
    $o = "<header class='ct-head'><h3 tabindex='-1' data-now>{$j['name']}</h3><p>{$j['place']} <span>{$j['kv']}</span></p>" . ($dark > 0 ? "<p class='ct-lost'><b>" . number_format($dark) . '</b> <span>homes dark now</span></p>' : '') . '</header>' . control_after($s);
    if ($s['stage'] === 'plan' && !$s['log']) {
        $o .= "<div class='ct-brief'><p>" . control_html($j['brief']) . '</p><p><b>' . control_crew()[$s['with']]['first'] . ':</b> ' . control_html('"' . $j['tip'] . '"') . '</p></div>';
    }
    $card = "<details class='ct-how'" . ($s['first'] ? ' open' : '') . '><summary>The card in your pocket</summary><ol>';
    foreach (MCC_CONTROL_CARD as $k => $v) {
        $card .= "<li><b>{$k}.</b> {$v}</li>";
    }
    $card .= '</ol></details>';
    $o .= "<div class='ct-two ct-job'><figure class='ct-paper'>" . switch_drawing($s, $j) . "<figcaption>Drawing for " . strip_tags($j['name']) . '. A square is a breaker. A blade is a gate; with a dot on it, a gate that can break load. Lights in a house are lights in a house.</figcaption></figure><div>';
    $words = ['cb' => 'breaker', 'sw' => 'load switch', 'dis' => 'disconnector'];
    if ($s['stage'] === 'plan') {
        $o .= "<h4>Your plan</h4><p>The work is on <b>" . implode('</b> and <b>', array_map(fn (string $n): string => $j['nodes'][$n], $j['work'])) . '</b>. Which of these must be open, and locked open, before anybody touches it?</p>' . str_replace('{c}', 'ct-plan', $form) . "<input type='hidden' name='act' value='plan'/><ul>";
        foreach ($j['dev'] as $k => $d) {
            $o .= "<li><label><input type='checkbox' name='points[]' value='{$k}'" . (in_array($k, $s['plan'], true) ? ' checked' : '') . "/><b>{$d[0]}</b><span>{$d[8]}<small>{$words[$d[1]]}, " . ($d[4] ? 'closed' : 'open') . ' now</small></span></label></li>';
        }
        return "<div class='ct ct-sw'>" . $o . "</ul><button class='big'>Send it to be signed</button></form>{$card}</div></div>" . control_foot($s, $c, $token) . '</div>';
    }
    $w = switch_ways($s);
    $b = fn (string $act, string $say, string $class = ''): string => isset($w[$act]) ? "<button name='act' value='{$act}'" . ($class ? " class='{$class}'" : '') . ">{$say}</button>" : '';
    $o .= $s['permit'] ? "<p class='ct-men'>" . ui_icon('users', 22) . ' There are four people on it. They have the permit, and nothing of yours may move.</p>' : '';
    $o .= str_replace('{c}', 'ct-hands', $form) . "<ul class='ct-devs'>";
    foreach ($j['dev'] as $k => $d) {
        $on = $s['on'][$k];
        $o .= "<li><b>{$d[0]}</b><span>{$d[8]}<small>{$words[$d[1]]}, <i class='" . ($on ? 'cl' : 'op') . "'>" . ($on ? 'closed' : 'open') . '</i>' . (isset($s['lock'][$k]) ? ', locked' : '') . '</small></span><div>' . $b("op:{$k}", $on ? 'Open' : 'Close') . $b("lock:{$k}", isset($s['lock'][$k]) ? 'Unlock' : 'Lock', 'ghost') . '</div></li>';
    }
    $o .= "</ul><h5>With your own hands</h5><ul class='ct-devs'><li><span>The tester<small>" . ($s['tester'] ? 'Tried, and it works' : 'Not tried since you last used it') . '</small></span><div>' . $b('tester', 'Try it', 'ghost') . '</div></li>';
    foreach ($j['nodes'] as $n => $name) {
        $work = in_array($n, $j['work'], true);
        if (!$work && isset($j['src'][$n])) {
            continue;
        }
        $o .= "<li" . ($work ? " class='wk'" : '') . '><span>' . ucfirst($name) . "<small>" . (isset($s['earth'][$n]) ? 'earthed' : (isset($s['dead'][$n]) ? 'proved dead' : ($work ? 'the work is here' : 'nothing known'))) . '</small></span><div>' . $b("dead:{$n}", 'Prove dead', 'ghost') . $b("earth:{$n}", isset($s['earth'][$n]) ? 'Take earth off' : 'Earth') . '</div></li>';
    }
    $o .= "</ul><h5>On paper</h5><div class='ct-acts three'>" . $b('call', 'Tell the desk you are starting') . $b('permit', 'Hand over the permit') . $b('back', 'Take the permit back') . $b('done', 'Tell the desk it is finished', 'ghost') . '</div></form>';
    return "<div class='ct ct-sw'>" . $o . $card . '</div></div>' . control_foot($s, $c, $token) . '</div>';
}

// ---- when it is over

const MCC_CONTROL_SAY = ['clean' => 'Clean', 'steady' => 'Steady', 'ragged' => 'Ragged', 'rough' => 'Rough', 'dark' => 'Dark'];

function control_over(array $c, array $s, string $token): string
{
    $r = $s['result'];
    $o = "<header class='ct-head'><h3 tabindex='-1' data-now>" . MCC_CONTROL_SAY[$r['grade']] . '</h3><p>' . control_name($s) . ($s['practice'] ? ' <span>practice</span>' : '') . '</p></header>' . control_after($s);
    $o .= "<div class='ct-end g-{$r['grade']}'><div class='ct-mark'><b>{$r['score']}</b><small>out of 100</small></div><div><p>" . control_html($r['text']) . '</p>';
    $names = ['desk' => ['hold' => ['Held in the green', 50], 'cheap' => ['What it cost, beside the machine in the corner', 20], 'cover' => ['Something in hand for the largest thing to fail', 15], 'lit' => ['Nobody put off', 15]],
        'black' => ['kept' => ['Got there before the diesel ran out', 40], 'homes' => ['Homes, and how soon', 45], 'calm' => ['Nothing dropped', 15]],
        'fault' => ['quick' => ['How long people were dark, beside somebody who knows the road', 60], 'found' => ['The right hole', 25], 'calm' => ['Nothing closed on to the fault', 15]],
        'switch' => ['order' => ['Everything in its order', 60], 'plan' => ['The plan, right the first time', 20], 'homes' => ['Nobody off who need not be', 20]]][$s['is']];
    $o .= "<ul class='ct-parts'>";
    foreach ($names as $k => [$name, $of]) {
        $v = max(0, min($of, $r['parts'][$k] ?? 0));
        $o .= "<li><span>{$name}</span><b>{$v}<small> of {$of}</small></b><i><i style='width:" . round(100 * $v / $of) . "%'></i></i></li>";
    }
    $o .= '</ul>';
    $note = match ($s['is']) {
        'desk' => 'Lowest ' . number_format($s['low'], 2) . ', highest ' . number_format($s['high'], 2) . '. The hour cost $' . number_format($r['cost']) . '; the machine did it for $' . number_format($r['par']) . '.' . ($r['homes'] > 0 ? ' Homes put off, times minutes: ' . number_format($r['homes']) . '.' : ''),
        'black' => "{$r['kept']} of {$r['of']} on time, and " . number_format($r['homes']) . ' of 100,000 homes with light at the end.' . ($s['falls'] ? ' It fell over ' . ($s['falls'] === 1 ? 'once' : "{$s['falls']} times") . '.' : ''),
        'fault' => $r['min'] . ' minutes. Homes dark, times minutes: ' . number_format($r['homes']) . '. Somebody who knows the road: ' . number_format($r['par']) . '.',
        default => ($s['small'] === 0 && $s['large'] === 0 ? 'Not one slip.' : ($s['small'] ? "{$s['small']} " . ($s['small'] === 1 ? 'slip' : 'slips') : '') . ($s['small'] && $s['large'] ? ', and ' : '') . ($s['large'] ? "{$s['large']} that somebody will write a report about" : '') . '.'),
    };
    $o .= "<p class='ct-cap'>" . (!empty($s['quit']) ? 'You walked out, so it counts for ten at most. ' : '') . "{$note}</p></div></div>";
    if ($s['is'] === 'desk' && count($s['all']) > 3) {
        $o .= "<div class='ct-hour'>" . desk_trace($s['all'], 'The frequency over the whole hour', 170) . '</div>';
    } elseif ($s['is'] === 'fault') {
        $o .= "<div class='ct-hour ct-small'>" . fault_map($s) . "<p class='ct-cap'>The broken length is the red one, between " . fault_name($s, $s['bad']) . ' and ' . fault_name($s, $s['bad'] + 1) . '.</p></div>';
    }
    if ($s['practice']) {
        $o .= !empty($r['freed']) ? play_outcome('win', 'Noor gives you your card back', 'She does not say anything about it. She has already taken the ring off the calendar.') : '';
        $o .= "<div class='ct-again'>" . play_form('control.php?do=start', 'control', "<button class='big'>Again</button>", ['do' => 'start', 'seq' => $c['seq'], 'practice' => 1, 'what' => control_what($s)], '', $token) . "<a class='btn ghost' href='control.php?do=room'>Back to the room</a></div>";
        return "<div class='ct ct-done'>{$o}</div>";
    }
    $gains = ['money' => $r['pay']] + (($r['hp'] ?? 0) > 0 ? ['hp' => -$r['hp']] : []) + (($r['ward'] ?? 0) > 0 ? ['hospital' => $r['ward']] : []);
    $o .= play_outcome($r['grade'] === 'dark' || $r['pay'] === 0 ? 'lose' : ($r['grade'] === 'clean' ? 'win' : 'info'), $r['pay'] > 0 ? 'Paid' : 'Nothing in the packet', $r['points'] > 0 ? ($r['points'] === 1 ? 'One point' : ucfirst([2 => 'two', 'three', 'four', 'five'][$r['points']]) . ' points') . ' towards the next step.' : 'No points for that one, and none taken away.', $gains);
    if ($r['up'] > 0) {
        $o .= "<section class='ct-up'><h4>" . MCC_CONTROL_RANKS[$r['up']][0] . '</h4><p>' . control_html(MCC_CONTROL_RANKS[$r['up']][5]) . '</p><p><b>Now open to you:</b> ' . MCC_CONTROL_RANKS[$r['up']][4] . '</p></section>';
    }
    if ($s['is'] === 'switch' && $s['large'] > 0 && isset($c['memo']['held'])) {
        $o .= "<p class='ct-held'>Noor has taken your card. You may not switch for pay until you have done one practice job at 85 or better.</p>";
    }
    return "<div class='ct ct-done'>{$o}" . control_talk($c, $token) . "<p class='ct-again'><a class='btn ghost' href='control.php?do=room'>Back to the room</a></p></div>";
}

/** Whoever was on with you, over a cup of something. */
function control_talk(array $c, string $token): string
{
    $t = $c['memo']['talk'] ?? null;
    $p = control_crew()[$t['who'] ?? ''] ?? null;
    if ($p === null) {
        return '';
    }
    $part = $p['parts'][$t['part']] ?? null;
    $face = "<span class='ct-face'>" . person_svg($p['look']) . '</span>';
    if ($part === null) {
        return "<section class='ct-talk'>{$face}<div><h4>{$p['first']}, by the kettle</h4><p>" . control_html($p['after'][$t['n'] % count($p['after'])]) . '</p></div></section>';
    }
    $o = "<section class='ct-talk'>{$face}<div><h4>{$p['first']}, by the kettle</h4><p>" . control_html($part[0]) . '</p>';
    if ($t['said'] === null) {
        $o .= play_form('control.php?do=say', 'control', "<button class='ghost' name='pick' value='0'>" . control_html($part[1][0]) . "</button><button class='ghost' name='pick' value='1'>" . control_html($part[2][0]) . '</button>', ['do' => 'say', 'seq' => $c['seq']], 'ct-says', $token);
    } else {
        $o .= "<p class='ct-said'>" . control_html($part[$t['said'] + 1][0]) . '</p><p>' . control_html($part[$t['said'] + 1][2]) . '</p>';
    }
    return $o . '</div></section>';
}

// ---- the room

function control_front(array $ir, array $c, string $token, string $said): string
{
    $id = (int)$ir['userid'];
    $now = function_exists('grid_now') ? grid_now() : null;
    $hz = (float)($now['hz'] ?? 50 + 0.03 * sin(time() / 47));
    $storm = (weather_at(weather_city_of($id))['as'] ?? '') === 'storm';
    $sheet = control_sheet($id, $c, $storm);
    $rank = MCC_CONTROL_RANKS[$c['grade']];
    $cost = control_energy((int)$ir['maxenergy']);
    $tired = (int)$ir['energy'] < $cost;
    $crew = control_crew();
    $says = $now !== null ? [e($now['why']), 'On the big board now: ' . number_format($hz, 2) . ' Hz, and ' . number_format($now['demand']) . ' MW wanted.'] : ['Fifty times a second, day and night, and nobody out there has ever noticed. That is the job.', ''];
    $o = "<div class='ct ct-front'><div class='ct-wall'>" . control_room($hz, 'The control room at night: a wall with the network on it, three people at a long desk, and the city outside') . "<div><h3>The Control Room</h3><p>{$says[0]}</p>" . ($says[1] !== '' ? "<p class='ct-cap'>{$says[1]}</p>" : '') . "</div></div>{$said}";
    // the sheet
    $d = $sheet['desk'];
    $hour = $d['is'] === 'black' ? ['name' => 'Black start', 'brief' => 'There is one of these in a hundred nights. Everything is off, from the hill to the sea, and it is to be put back from one lake.'] : desk_hours()[$d['hour']];
    $job = switch_jobs()[$sheet['van']['job']];
    $go = fn (string $what, string $say, bool $off, string $more = ''): string => play_form('control.php?do=start', 'control', $more . "<button" . ($off ? ' disabled' : '') . ">{$say}</button>", ['do' => 'start', 'seq' => $c['seq'], 'what' => $what], '', $token);
    $choose = '';
    if ($c['grade'] >= count(MCC_CONTROL_RANKS) - 1 && !$d['big'] && $c['desk'] < MCC_CONTROL_DAY) {
        $choose = "<label class='ct-pick'>You write the sheet <select name='hour'><option value=''>As it stands</option>";
        foreach (control_hours($c['grade']) as $k) {
            $choose .= desk_hours()[$k]['big'] ?? false ? '' : "<option value='{$k}'>" . desk_hours()[$k]['name'] . '</option>';
        }
        $choose .= '</select></label>';
    }
    $who = fn (string $w): string => "<p class='ct-with'>With <b>{$crew[$w]['name']}</b></p>";
    $o .= "<section class='ct-sheet" . ($d['big'] ? ' big' : '') . "'><h4>Today&rsquo;s sheet</h4>" . ($c['desk'] >= MCC_CONTROL_DAY
        ? "<div class='ct-half'><h5>At the desk</h5><p class='ct-title'>Somebody else has the chair</p><p>It is still warm. They have moved the pencils. There will be another sheet tomorrow.</p><p class='ct-stamp'>Done for today</p></div>"
        : "<div class='ct-half'><h5>At the desk</h5><p class='ct-title'>{$hour['name']}</p><p>" . control_html($hour['brief']) . '</p>' . $who($d['with']) . $go('desk', "Take the desk<small>{$cost} energy</small>", $tired, $choose) . '</div>')
        . ($c['van'] >= MCC_CONTROL_DAY
        ? "<div class='ct-half'><h5>In the van</h5><p class='ct-title'>The van is out</p><p>With the day crew, the good torch and your sandwiches. It will be back tomorrow. The sandwiches will not.</p><p class='ct-stamp'>Done for today</p></div></section>"
        : "<div class='ct-half'><h5>In the van</h5><p class='ct-title'>One or the other</p><p><b>A street in the dark.</b> Something has tripped, somewhere along a cable with half a dozen huts on it. Find which piece of it is broken.</p><p><b>{$job['name']}, {$job['place']}.</b> Make it dead, let them work on it, and put it all back. {$job['kv']}.</p>" . $who($sheet['van']['with'])
        . "<div class='ct-pair'>" . $go('fault', "Find the fault<small>{$cost} energy</small>", $tired) . $go('switch', isset($c['memo']['held']) ? 'Noor has your card<small>Practise first</small>' : "Do the switching<small>{$cost} energy</small>", $tired || isset($c['memo']['held'])) . '</div></div></section>');
    if ((int)$ir['level'] < MCC_CONTROL_FROM) {                         // too new to be paid, not too new to try it
        $o = substr($o, 0, (int)strrpos($o, "<section class='ct-sheet")) . "<section class='ct-sheet one'><h4>Today&rsquo;s sheet</h4><div class='ct-half'><p class='ct-title'>Not your name on it, yet</p><p>They put people on the sheet from level " . MCC_CONTROL_FROM . '. Until then there is a dead set in the corner, wired up to nothing, and you may sit at it all day. Try a teatime. Everybody blacks out the city on their first teatime.</p>'
            . play_form('control.php?do=start', 'control', '<button>Sit down at it</button>', ['do' => 'start', 'seq' => $c['seq'], 'practice' => 1, 'what' => 'tea'], '', $token) . '</div></section>';
    }
    // the card, and the way up
    $next = MCC_CONTROL_RANKS[$c['grade'] + 1] ?? null;
    $pay = fn (int $score): string => money_formatter(control_pay($score, $c['grade'], false, (int)$ir['level']));
    $o .= "<section class='ct-way'><div class='ct-card'><span class='ct-photo'>" . art_face_img($id) . "</span><div><b>" . e($ir['username']) . "</b><strong>{$rank[0]}</strong><small>No. " . str_pad((string)$id, 5, '0', STR_PAD_LEFT) . '. ' . ($c['desks'] + $c['vans']) . ' ' . ($c['desks'] + $c['vans'] === 1 ? 'shift' : 'shifts') . "</small></div><p>Harrow Cross Network. If found, do not switch anything off.</p></div><div class='ct-climb'>";
    $o .= '<p>A shift at your grade pays from ' . $pay(20) . ' to ' . $pay(100) . ', by how it goes.</p>';
    if ($next !== null) {
        $o .= "<h4>Next: {$next[0]}</h4><ul class='ct-parts'>";
        foreach ([['Points', $c['points'], $next[1]], ['Good shifts at the desk', $c['clean_desk'], $next[2]], ['Good jobs in the field', $c['clean_van'], $next[3]]] as [$name, $has, $of]) {
            $o .= "<li><span>{$name}</span><b>" . min($has, $of) . "<small> of {$of}</small></b><i><i style='width:" . round(100 * min(1, $has / max(1, $of))) . "%'></i></i></li>";
        }
        $o .= "</ul><p class='ct-cap'>Good is 70 or better. Points: three for a clean one, two for a steady one, one for a ragged one. It opens: {$next[4]}</p>";
    } else {
        $o .= "<h4>There is nothing above this but the roof</h4><p>{$rank[4]}</p>";
    }
    $o .= '<details><summary>The whole ladder</summary><ol class=\'ct-ladder\'>';
    foreach (MCC_CONTROL_RANKS as $i => $r) {
        $o .= '<li' . ($i === $c['grade'] ? " class='is'" : '') . "><b>{$r[0]}</b> {$r[4]}</li>";
    }
    $o .= '</ol></details></div></section>';
    // the crew
    $o .= "<section class='ct-crew'><h4>Who you work with</h4><ul>";
    foreach ($crew as $k => $p) {
        [$trust, $told] = $c['memo']['crew'][$k] ?? [0, 0];
        $met = isset($c['memo']['crew'][$k]);
        $o .= "<li><span class='ct-face'>" . person_svg($p['look']) . "</span><div><b>{$p['name']}</b><small>{$p['job']}</small><p>" . control_html($p['is']) . '</p><small>' . (!$met ? 'You have not worked together yet.' : ($told >= count($p['parts']) ? 'You know the whole of it.' : ($told > 0 ? "Story: {$told} of " . count($p['parts']) . '. ' : '')) . ($trust >= MCC_CONTROL_TRUST ? ' Will help you once in a shift.' : '')) . '</small></div></li>';
    }
    $o .= '</ul></section>';
    // practice, and the board
    $o .= "<section class='ct-low'><div><h4>Practise</h4><p>The same work on a dead set, for nothing. As often as you like.</p>";
    $opts = '';
    foreach (control_choices($c) as $k) {
        $opts .= "<option value='{$k}'" . (isset($c['memo']['held']) && $k === 'oil' ? ' selected' : '') . '>' . ($k === 'fault' ? 'Van: a street in the dark' : ($k === 'black' ? 'Desk: black start' : (isset(switch_jobs()[$k]) ? 'Van: ' . strtolower(switch_jobs()[$k]['name'][0]) . substr(switch_jobs()[$k]['name'], 1) : 'Desk: ' . strtolower(desk_hours()[$k]['name'][0]) . substr(desk_hours()[$k]['name'], 1)))) . '</option>';
    }
    $o .= play_form('control.php?do=start', 'control', "<select name='what' aria-label='What to practise'>{$opts}</select><button class='ghost'>Practise</button>", ['do' => 'start', 'seq' => $c['seq'], 'practice' => 1], 'ct-prac', $token) . '</div>';
    $board = control_board();
    $o .= '<div><h4>Best of the week</h4>';
    if (!$board['desk'] && !$board['van']) {
        $o .= '<p>Nobody has written anything on it. There is a chalk on a string.</p>';
    } else {
        $o .= "<div class='ct-chalk'>";
        foreach (['desk' => 'At the desk', 'van' => 'In the van'] as $k => $name) {
            $o .= "<div><h5>{$name}</h5><ol>";
            foreach ($board[$k] as $r) {
                $o .= '<li>' . plate_name((int)$r['userid'], $r['username']) . " <b>{$r['score']}</b></li>";
            }
            $o .= ($board[$k] ? '' : '<li>Nobody yet</li>') . '</ol></div>';
        }
        $o .= '</div>';
    }
    return $o . '</div></section></div>';
}
