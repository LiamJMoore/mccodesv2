<?php
declare(strict_types=1);

/** LMCodes: landmark.php as it is seen: what is in the picture, and what there is to do under it, for each way a landmark can work (Landmarks.php). */

/** A button that does one thing at a landmark. Each has an address of its own, so they can be told apart. */
function landmark_button(string $do, string $label, array $more = [], string $class = '', string $inner = ''): string
{
    $more += ['v' => 0];
    return play_form("landmark.php?do={$do}&v={$more['v']}", 'landmark', $inner . "<button class='{$class}'>{$label}</button>", ['do' => $do] + $more, '', once('landmark_token', fn (): string => request_csrf_code('landmark')));
}

/**
 * The scene and what is under it: ['scene' => what landmark_scene() draws, 'say' => the same in words, 'html' => the panel, 'side' => beside it].
 * Everything is read here once, so the picture and the words cannot disagree.
 */
function landmark_view(int $userid, int $city, array $ir, array $mine, ?int $now = null): array
{
    $now ??= time();
    $l = landmark_of($city);
    return ('landmark_view_' . $l['kind'])($userid, $city, $ir, $mine, $now, $l);
}

function landmark_view_bless(int $userid, int $city, array $ir, array $mine, int $now, array $l): array
{
    $n = $l['city'];
    $all = MCC_LANDMARK_BOONS[$n];
    $cost = $all['cost'] > 0 ? landmark_sum($all['cost'], (int)$ir['level']) : 0;
    $rest = $mine['ready'] > $now;
    $on = landmark_boon($userid, $now);
    $out = $n === 3 ? landmark_hour($now) : null;
    $html = "<h4>{$all['say']}</h4><ul class='lm-choose" . ($n === 3 ? ' four' : '') . "'>";
    foreach ($all['of'] as $i => [$name, , , $line]) {
        [$kind, $much] = landmark_worth($n, $i, $mine, $now);
        $here = $out === null || $out === $i;
        $when = $here ? '' : ($i - $out + 4) % 4;
        $html .= '<li' . ($here ? '' : " class='shut'") . "><h5>{$name}</h5><p>{$line}</p><b>" . landmark_says($kind, $much) . "</b><small>for {$all['hours']} hours</small>"
            . ($here ? ($rest ? '' : landmark_button('take', $cost > 0 ? ($n === 1 ? 'Stand them a drink, ' : ($n === 3 ? 'Drop a coin, ' : 'Get in, ')) . money_formatter($cost) : 'Touch it', ['v' => $i], $n === 3 || $i === 0 ? '' : 'ghost')) : "<em>Out at " . date('H:00', (intdiv($now, 3600) + $when) * 3600) . '</em>') . '</li>';
    }
    $html .= '</ul>';
    $side = $rest ? "<p class='lm-rest'>You have been. You can come again in <b>" . landmark_left($mine['ready'] - $now) . '</b>.</p>' : "<p class='quiet'>One of them, and then not again for " . MCC_LANDMARK_REST / 3600 . ' hours. A new one takes the place of whatever another city gave you.</p>';
    if ($on !== null) {
        $side = "<p class='lm-on'>" . ui_icon($l['icon'], 22) . '<span><b>' . landmark_says($on[0], $on[1]) . '</b><small>' . landmark_left($on[2] - $now) . ' left of it</small></span></p>' . $side;
    }
    if ($n === 10) {
        $step = landmark_steps($mine, $now);
        $side = "<div class='lm-steps'><h5>How long you have stayed away</h5><ol>" . implode('', array_map(fn (int $i): string => '<li' . ($i <= $step ? " class='on'" : '') . '></li>', range(1, MCC_SPRING_MOST))) . '</ol><p>' . ($step >= MCC_SPRING_MOST ? 'They will do you as much good as they can.' : ($mine['first'] > 0 ? '' : 'Nobody has you down as a regular, so they start you half way up. ') . 'They do you more good for every day you stay away, for ' . (MCC_SPRING_MOST - $step) . ' more.') . '</p></div>' . $side;
    }
    $signs = [];
    if ($n === 0) {
        foreach (array_slice(array_diff_key(city_names(), [$city => 1]), 0, 4, true) as $id => $name) {
            $signs[] = [$name, travel_miles(travel_place($city), travel_place((int)$id))];
        }
    }
    return ['scene' => ['city' => city_name($city), 'signs' => $signs, 'out' => $out, 'time' => [(int)date('G', $now), (int)date('i', $now)], 'in' => $n === 10 && $on !== null && $on[3] === 10 ? array_search($on[0], array_column($all['of'], 1), true) : null],
        'say' => [0 => 'A milestone by the road out of town, at night', 1 => 'The Lantern across a wet road, its windows lit and people at the bar', 3 => 'A clock tower. ' . $all['of'][$out ?? 0][0] . ' is standing in the open door under the face', 10 => 'Three steaming pools in the snow below a grand hotel'][$n], 'html' => $html, 'side' => $side];
}

/** The board of the week, and who had it last week. */
function landmark_view_board(int $userid, int $city, int $now, string $title): string
{
    $rows = landmark_board($city, landmark_week($now));
    people_prime(array_column($rows, 'userid'));
    $o = "<div class='lm-board'><h4>{$title}</h4>";
    if (!$rows) {
        return $o . "<p class='quiet'>Wiped clean on Monday. Nobody has been.</p></div>";
    }
    $o .= '<ol>';
    foreach ($rows as $i => $r) {
        $name = $r['house'] ? e(resident_plain($r['username'])) : plate_name($r['userid'], $r['username']);
        $o .= '<li' . ($r['userid'] === $userid && !$r['house'] ? " class='me'" : '') . '><i>' . ($i + 1) . '</i><span>' . ($r['userid'] > 0 ? "<a href='viewuser.php?u={$r['userid']}'>{$name}</a>" : $name) . ($r['house'] ? '<small>Resident</small>' : '') . '</span><b>' . landmark_score_says($city, $r['best']) . '</b></li>';
    }
    return $o . '</ol></div>';
}

function landmark_view_mark(int $userid, int $city, array $ir, array $mine, int $now, array $l): array
{
    $week = landmark_week($now);
    $m = landmark_mark($userid, $city, $week);
    $run = landmark_run_shown($m['run']);
    $live = $run !== null && !$run['over'];
    $prize = landmark_sum(MCC_MARK_PRIZE, (int)$ir['level']);
    $scene = ['live' => $live];
    $html = '';
    $press = fn (int $move, string $label, string $class = ''): string => landmark_button('move', $label, ['v' => $move, 'n' => $run['n'] ?? 0], $class);
    $dots = fn (int $all, int $gone, string $word): string => "<p class='lm-dots'><span aria-hidden='true'>" . str_repeat('<i></i>', max(0, $all - $gone)) . str_repeat("<i class='off'></i>", min($all, $gone)) . '</span> ' . ($all - $gone) . ' ' . $word . '</p>';
    if ($city === 4) {
        $scene += ['up' => $run['up'] ?? 100, 'egg' => empty($run['egg'])];
        $say = 'A forge, and a hammer as big as a van hanging ' . $scene['up'] . ' above an egg';
        if ($live) {
            $html = "<h4><b class='lm-fig'>{$run['up']}</b> to go</h4>" . $dots(MCC_HAMMER_MOVES, $run['n'], 'pulls of the chain left') . "<div class='lm-moves'>";
            $safe = false;                                                       // the longest pull that cannot break it is the one held out
            foreach (MCC_HAMMER_PULLS as $i => [$name, $a, $b]) {
                $risk = $run['up'] >= $b ? 0 : (int)round(100 * (min($b, max($a - 1, $b)) - max($a - 1, $run['up'])) / ($b - $a + 1));
                $html .= $press($i, "{$name}<small>Drops it {$a} to {$b}" . ($risk > 0 ? '. <em>' . min(100, $risk) . '% to break it</em>' : '') . '</small>', $safe || $risk > 0 ? 'ghost' : '');
                $safe = $safe || $risk === 0;
            }
            $html .= ($run['n'] > 0 ? $press(9, 'Let it be<small>Take ' . $run['up'] . ' off as your mark</small>', 'ghost') : '') . '</div>';
        }
        $rules = 'The hammer hangs 100 above an egg. You have ' . MCC_HAMMER_MOVES . ' pulls of the chain to bring it down, and no way of taking it up again. The nearer you stop, the better the mark. Touch the egg and there is no mark.';
    } elseif ($city === 8) {
        $corners = landmark_corners($week);
        $scene += ['leg' => $run['n'] ?? 0, 'off' => !empty($run['off'])];
        $say = 'A steep cobbled road that goes round five corners from a bell tower to a river, with a bicycle on it';
        $html = "<ol class='lm-corners'>";
        foreach ($corners as $i => $most) {
            $html .= '<li' . ($live && $i === $run['n'] ? " class='next'" : ($run !== null && $i < $run['n'] ? " class='gone'" : '')) . "><small>Corner " . ($i + 1) . "</small><b>{$most}</b><small>mph</small></li>";
        }
        $html .= '</ol>';
        if ($live) {
            $most = $corners[$run['n']];
            $html = "<h4><b class='lm-fig'>{$run['mph']}</b> miles an hour, " . number_format($run['time'] / 10, 1) . " seconds gone</h4>{$html}<div class='lm-moves'>";
            foreach (MCC_BELL_MOVES as $i => [$name, $a, $b]) {
                $sum = 0;
                for ($k = $a; $k <= $b; $k++) {
                    $sum += landmark_bell_risk(max(6, $run['mph'] + $k) - $most);
                }
                $risk = (int)round($sum / ($b - $a + 1));
                $html .= $press($i, "{$name}<small>Into it at " . max(6, $run['mph'] + $a) . ' to ' . max(6, $run['mph'] + $b) . ". <em>" . ($risk > 0 ? "{$risk}% to come off" : 'Safe') . '</em></small>', $i === 1 ? '' : 'ghost');
            }
            $html .= '</div>';
        }
        $rules = 'Five corners, and under each what it will take. Before every one you brake, let her run or pedal. Go in too fast and you may come off, which costs 15 seconds and all your speed. The road is the same for everybody, all week.';
    } elseif ($city === 12) {
        $scene += ['shots' => $run['shots'] ?? []];
        $say = 'A long gun on a sea wall, a fleet in the haze, and columns of water where the shells went';
        if ($live) {
            $html = "<h4>Range?</h4>" . $dots(MCC_GUN_SHELLS, $run['n'], 'shells left')
                . play_form('landmark.php?do=fire', 'landmark', "<label for='lm-v'>Hundreds of yards, " . MCC_GUN_REACH[0] . ' to ' . MCC_GUN_REACH[1] . "</label><input id='lm-v' type='number' inputmode='numeric' name='v' min='" . MCC_GUN_REACH[0] . "' max='" . MCC_GUN_REACH[1] . "' required value='" . (end($run['shots'])[0] ?? 60) . "' /><button>Fire</button>", ['do' => 'move', 'n' => $run['n']], 'lm-fire', once('landmark_token', fn (): string => request_csrf_code('landmark')));
        }
        if (!empty($run['shots'])) {
            $html .= "<ol class='lm-calls'>";
            foreach ($run['shots'] as [$at, $call]) {
                $html .= "<li><b>{$at}</b><span class='bar' aria-hidden='true'><i style='left:" . (50 + $call * 14) . "%'></i></span><em>" . ($call === 0 ? 'Hit' : MCC_GUN_CALLS[$call][0]) . '</em></li>';
            }
            $html .= '</ol>';
        }
        $rules = 'The barge begins somewhere from 34 to 85, in hundreds of yards. Before every new shell it has moved 2 or 3, always the same way and always as much. Within 1 is a hit. A far miss is 15 or more out, and &ldquo;just&rdquo; is 5 or less. Your nearest shell makes the mark, and a hit with shells to spare is worth more.';
    } else {
        $scene += ['out' => $run['out'] ?? 0, 'tells' => $run['tells'] ?? null, 'cut' => !empty($run['cut'])];
        $say = 'An old fencing master across a table of nine candles, ' . (9 - $scene['out']) . ' of them burning';
        if ($live) {
            [$eyes, $foot] = array_map(fn (int $g): string => MCC_CANDLE_GUARDS[$g], $run['tells']);
            $html = "<h4>" . ($run['out'] > 0 ? "<b class='lm-fig'>" . landmark_candles($run['out']) . '</b> points so far' : 'He is waiting') . "</h4><ul class='lm-tells'><li><small>His eyes say</small><b>{$eyes}</b><small>True " . MCC_CANDLE_TELLS[0] . " times in 100</small></li><li><small>His foot says</small><b>{$foot}</b><small>True " . MCC_CANDLE_TELLS[1] . ' times in 100</small></li></ul><p>Where will his sword be? You go for the candle he is not covering.</p><div class=\'lm-moves\'>';
            foreach (MCC_CANDLE_GUARDS as $i => $g) {
                $html .= $press($i, 'He will go ' . $g, 'ghost');
            }
            $html .= ($run['out'] > 0 ? $press(9, 'Put the sword down<small>Keep ' . landmark_candles($run['out']) . '</small>') : '') . '</div>';
        }
        $rules = 'Say where his sword will go, high, low or wide, and be right, and a candle is out. The first is worth 1, the second 2, and so on to 9. Be wrong and he touches you, and you keep half. You can stop after any candle.';
    }
    if (!$live) {
        $html = ($run !== null ? "<p class='lm-last'>Your last went on the board as <b>" . landmark_score_says($city, $run['score']) . '</b>.</p>' : '') . ($city === 8 ? $html : '')
            . ($m['tries'] > 0 ? landmark_button('begin', ($m['tries'] === MCC_MARK_TRIES ? 'Have a go' : 'Go again') . '<small>' . $m['tries'] . ' of ' . MCC_MARK_TRIES . ' left this week</small>', [], 'big') : "<p class='lm-rest'>That was your " . MCC_MARK_TRIES . ' for this week. The board is wiped on Monday, and you can try again.</p>') . ($city === 12 ? $html : '');
    }
    $html .= "<details class='lm-rules'" . ($run === null ? ' open' : '') . "><summary>How it is done</summary><p>{$rules}</p><p>Every try pays a little, by how good it was. Beat the best resident on the board and there is " . money_formatter($prize) . ', once a week' . ($m['beat'] ? '. You have had it' : '') . '.</p></details>';
    return ['scene' => $scene, 'say' => $say, 'html' => $html, 'side' => landmark_view_board($userid, $city, $now, 'The best this week')];
}

/** How far along something is, as a bar with its two ends written on it. */
function landmark_bar(int $percent, string $left, string $right): string
{
    return "<div class='lm-wait'><span class='bar' style='--v:{$percent}%'><i></i></span><small>{$left}</small><small>{$right}</small></div>";
}

function landmark_view_pots(int $userid, int $city, array $ir, array $mine, int $now, array $l): array
{
    $s = $mine['state'];
    $fog = (weather_at($city, $now)['as'] ?? '') === 'fog';
    $down = isset($s['at']);
    if ($down) {
        $g = MCC_POT_GROUNDS[$s['on']];
        $ready = $mine['ready'] <= $now;
        $html = '<h4>' . ($ready ? 'Ready to haul' : 'Your line is down') . "</h4><p>{$g[0]}. {$g[1]}</p>" . ($ready ? landmark_button('haul', 'Haul them up', [], 'big')
            : landmark_bar((int)floor(100 * ($now - $s['at']) / max(1, $mine['ready'] - $s['at'])), 'Down since ' . date('H:i, j M', (int)$s['at']), landmark_left($mine['ready'] - $now) . ' more') . "<p class='quiet'>They will hold until you are back. Go and be somewhere else.</p>");
    } else {
        $html = "<h4>Where will you let them down?</h4><ul class='lm-grounds'>";
        foreach (MCC_POT_GROUNDS as $i => [$name, $line, $hours, $percent, $cut, $from, $to]) {
            $pay = landmark_sum($percent, (int)$ir['level']);
            $html .= "<li><h5>{$name}</h5><p>{$line}</p><dl><div><dt>Wants</dt><dd>{$hours} hours</dd></div><div><dt>Fetches</dt><dd>" . money_formatter(intdiv($pay * 3, 4)) . ' to ' . money_formatter(intdiv($pay * 5, 4)) . '</dd></div><div><dt>Up to</dt><dd>' . landmark_weighs($to) . "</dd></div><div><dt>Rope cut</dt><dd>" . ($cut > 0 ? "{$cut}%" : 'Never') . '</dd></div></dl>' . landmark_button('set', 'Let them down', ['v' => $i], $i ? 'ghost' : '') . '</li>';
        }
        $html .= '</ul>';
    }
    return ['scene' => ['pots' => $down ? ($mine['ready'] <= $now ? 'ready' : 'down') : null, 'fog' => $fog], 'say' => 'A lighthouse on a headland, and a small boat among the rocks' . ($down ? ' beside a line of floats' : ''), 'html' => $html,
        'side' => ($fog ? "<p class='lm-on'>" . ui_icon('fog', 22) . '<span><b>There is fog on the water</b><small>Whatever you haul now fetches a quarter more</small></span></p>' : "<p class='quiet'>Hauled in fog, they fetch a quarter more.</p>") . landmark_view_board($userid, $city, $now, 'Heaviest this week')];
}

function landmark_view_tub(int $userid, int $city, array $ir, array $mine, int $now, array $l): array
{
    $s = $mine['state'];
    $deep = landmark_shaft(landmark_place($city)['total']);
    $full = null;
    if (isset($s['at'])) {
        $hours = min(MCC_TUB_MOST, intdiv($now - (int)$s['at'], 3600));
        $full = (int)floor(100 * $hours / MCC_TUB_MOST);
        $html = '<h4>' . ($full >= 100 ? 'Your tub is full' : "Your tub has been down {$hours} " . ($hours === 1 ? 'hour' : 'hours')) . '</h4>' . landmark_bar($full, 'Sent ' . date('H:i, j M', (int)$s['at']), $full >= 100 ? 'It will wait' : 'Full in ' . landmark_left((int)$s['at'] + MCC_TUB_MOST * 3600 - $now))
            . ($hours >= MCC_TUB_LEAST ? '<p>Worth ' . money_formatter(landmark_sum($hours * MCC_TUB_HOUR, (int)$ir['level'])) . ' as it stands' . (empty($s['props']) ? ', or half of that if the roof has come in' : '') . '.</p>' . landmark_button('wind', 'Wind it up', [], 'big' . ($full >= 100 ? '' : ' ghost')) : "<p class='quiet'>It wants " . MCC_TUB_LEAST . ' hours at the least.</p>');
    } else {
        $most = landmark_sum(MCC_TUB_MOST * MCC_TUB_HOUR, (int)$ir['level']);
        $html = '<h4>There is an empty tub on the rope</h4><p>It fills by the hour for ' . MCC_TUB_MOST . ' hours, and is worth ' . money_formatter($most) . " by then. After that it waits for you.</p><div class='lm-two'><div><h5>As it is</h5><p>" . MCC_TUB_FALL . ' times in 100 there is a fall, and half of it is lost.</p>' . landmark_button('send', 'Send it down', ['v' => 0], 'ghost')
            . '</div><div><h5>With props</h5><p>Timber for the roof. Nothing falls in. It pays if you will be gone for more than a day.</p>' . landmark_button('send', 'Pay ' . money_formatter(landmark_sum(MCC_TUB_PROPS, (int)$ir['level'])) . ' and send it', ['v' => 1]) . '</div></div>';
    }
    $side = "<div class='lm-deep'><b class='lm-fig'>{$deep['fathoms']}</b> fathoms<p>That is how far everybody's tubs have taken it. They are in <b>{$deep['seam']}</b>." . ($deep['next'] > 0 ? " In {$deep['next']} more it is something else." : '') . '</p></div>';
    return ['scene' => ['full' => $full, 'props' => !empty($s['props']), 'fathoms' => $deep['fathoms']], 'say' => 'A pit cut open like a cake: the winding wheel, the shaft, and men with lamps in the galleries', 'html' => $html, 'side' => $side];
}

function landmark_view_grow(int $userid, int $city, array $ir, array $mine, int $now, array $l): array
{
    $s = $mine['state'];
    $have = $s['have'] ?? [];
    $in = isset($s['at']) ? landmark_orchid((int)$s['from']) : null;
    $ready = $in !== null && $mine['ready'] <= $now;
    if ($in !== null) {
        $html = '<h4>' . ($ready ? e($in[0]) . ' is out' : 'Something is coming up') . '</h4>' . ($ready ? '<p>' . (in_array((int)$s['from'], $have, true) ? 'You have one like it.' : 'You have not had that one before.') . '</p>' . landmark_button('pick', 'Cut it', [], 'big')
            : landmark_bar((int)floor(100 * ($now - $s['at']) / max(1, $mine['ready'] - $s['at'])), 'The label says ' . e((int)$s['from'] > 0 ? city_name((int)$s['from']) : 'nowhere in particular'), landmark_left($mine['ready'] - $now) . ' more'));
    } else {
        $from = landmark_from($userid, $city);
        $html = '<h4>There is an empty pot with your name on it</h4><p>' . ($from > 0 ? 'You came here from <b>' . e(city_name($from)) . '</b>, and that is on your coat.' . (in_array($from, $have, true) ? ' You have had that flower already. Another road would bring you another.' : ' You have not grown that one yet.') : 'You did not come here from another city, so you will get the plain white. Everybody has one of those.') . '</p>' . landmark_button('plant', 'Leave a cutting', [], 'big')
            . "<p class='quiet'>It takes " . MCC_LANDMARK_REST / 3600 . ' hours and keeps until you come. A new colour is worth ' . money_formatter(landmark_sum(MCC_ORCHID_PAY[1], (int)$ir['level'])) . ' to her, and one you have had before ' . money_formatter(landmark_sum(MCC_ORCHID_PAY[0], (int)$ir['level'])) . '.</p>';
    }
    // the shelf: a pot for every city there is
    $shelf = "<div class='lm-shelf'><h4>Your shelf</h4><ul>";
    $could = array_values(array_diff(array_unique([0, ...array_keys(city_names()), ...$have]), [$city]));
    foreach (array_slice($could, 0, 40) as $id) {
        $o = landmark_orchid($id);
        $got = in_array($id, $have, true);
        $shelf .= '<li' . ($got ? '' : " class='bare'") . "><svg viewBox='-46 " . ($have ? '-46 92 116' : '14 92 56') . "' aria-hidden='true'>" . ($got ? landmark_orchid_svg($o) : '') . "<path d='M-22 46h44l-5 24h-34z' fill='" . ($got ? '#B5583C' : '#3B2F2A') . "'/><path d='M-26 38h52v9h-52z' fill='" . ($got ? '#CB6C4C' : '#4A3B34') . "'/></svg><span>" . ($got ? e($o[0]) : ($id > 0 ? 'From ' . e(city_name($id)) : 'From nowhere')) . '</span></li>';
    }
    return ['scene' => ['orchid' => $in, 'stage' => $ready ? 1 : 0, 'shelf' => array_map(landmark_orchid(...), array_slice($have, -4))], 'say' => 'A great glasshouse lit from inside at night, with a bench of pots at the door' . ($ready ? ' and an orchid in flower' : ''), 'html' => $html, 'side' => '', 'below' => $shelf . '</ul></div>'];
}

function landmark_view_swap(int $userid, int $city, array $ir, array $mine, int $now, array $l): array
{
    global $db;
    $s = $mine['state'];
    if (isset($s['at'])) {
        $ready = $mine['ready'] <= $now;
        $name = (string)$db->value('SELECT `itmname` FROM `items` WHERE `itmid` = ?', [(int)$s['item']], 'What you left');
        $html = '<h4>' . ($ready ? 'The light over a locker is green' : 'Your goods are being considered') . '</h4>' . ($ready ? '<p>You left: ' . e($name) . '. There is no telling what they have made of it.</p>' . landmark_button('open', 'Open the locker', [], 'big')
            : landmark_bar((int)floor(100 * ($now - $s['at']) / max(1, $mine['ready'] - $s['at'])), 'Left: ' . e($name), landmark_left($mine['ready'] - $now) . ' more') . "<p class='quiet'>The locker keeps until you are back.</p>");
        $in = $ready ? 'ready' : 'wait';
    } else {
        $in = null;
        $html = '<h4>What will you leave?</h4>';
        $goods = landmark_goods($userid);
        $html .= $goods ? "<ul class='lm-goods'>" : "<p>The drawer takes anything that sells for " . money_formatter(MCC_SWAP_LEAST) . " or more. You have nothing like that in your <a href='inventory.php'>bag</a>.</p>";
        foreach ($goods as $i) {
            $html .= '<li>' . item_art($i, 48) . '<span><b>' . e($i['itmname']) . '</b><small>Sells for ' . money_formatter((int)$i['itmsellprice']) . ($i['inv_qty'] > 1 ? ', you have ' . number_format((int)$i['inv_qty']) : '') . '</small></span>' . landmark_button('leave', 'Leave it', ['v' => $i['inv_id']], 'ghost') . '</li>';
        }
        $html .= $goods ? '</ul>' : '';
    }
    return ['scene' => ['in' => $in], 'say' => 'A lit window in a concrete wall, a bank of lockers, and a dark train standing in the snow', 'html' => $html,
        'side' => "<div class='lm-form'><h5>Form C</h5><p>Goods left will be considered for " . MCC_LANDMARK_REST / 3600 . ' hours.</p><p>Goods returned will not be the goods left. They will sell for between ' . MCC_SWAP_BAND[0] . '% and ' . MCC_SWAP_BAND[1] . '% of what the goods left would sell for.</p><p>As often as not they will be something no shop sells.</p><p>There is no Form A.</p></div>'];
}

function landmark_view_order(int $userid, int $city, array $ir, array $mine, int $now, array $l): array
{
    global $db;
    $s = $mine['state'];
    $wants = isset($s['item']);
    $rest = $mine['ready'] > $now;
    if ($wants) {
        $item = $db->row('SELECT i.*, t.`itmtypename` FROM `items` AS i LEFT JOIN `itemtypes` AS t ON t.`itmtypeid` = i.`itmtype` WHERE i.`itmid` = ?', [(int)$s['item']]);
        $have = (int)$db->value('SELECT COALESCE(SUM(`inv_qty`), 0) FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = ?', [$userid, (int)$s['item']]) > 0;
        $html = "<h4>He wants one of these</h4><div class='lm-want'>" . ($item !== null ? item_art($item, 72) : '') . '<div><b>' . e($s['name']) . '</b><span>' . e($s['shop']) . ', in ' . e(city_name((int)$s['city'])) . '</span><span>' . money_formatter((int)$s['pay']) . ' in an envelope</span></div></div>'
            . ($have ? landmark_button('give', 'Put it through the hatch', [], 'big') : "<p>You have not got one with you. <a href='monorail.php?to={$s['city']}'>How to get to " . e(city_name((int)$s['city'])) . '</a></p>')
            . ($rest ? "<p class='quiet'>If you would rather not, he will want something else in " . landmark_left($mine['ready'] - $now) . '.</p>' : landmark_button('ask', 'Ask for something else', [], 'ghost'));
    } else {
        $html = $rest ? "<h4>The hatch is shut</h4><p class='lm-rest'>He was never here. He will not be here again for <b>" . landmark_left($mine['ready'] - $now) . '</b>.</p>'
            : '<h4>The hatch is up</h4><p>&ldquo;I am not asking,&rdquo; says Mr Fitch, &ldquo;but if you happened to be passing a certain shop.&rdquo;</p>' . landmark_button('ask', 'Which shop?', [], 'big');
    }
    return ['scene' => ['open' => $wants || !$rest, 'parcel' => $wants], 'say' => 'The back of a ministry: a green door marked no entry, a bulb, and a hatch' . ($wants || !$rest ? ' with a clerk in it' : ', shut'), 'html' => $html,
        'side' => "<p class='quiet'>It is always something sold in one other city, that you can get into. He pays what it costs in the shop, and " . money_formatter(landmark_sum(MCC_ORDER_PAY, (int)$ir['level'])) . ' for the legs. It keeps for as long as you like.</p>'];
}

function landmark_view_market(int $userid, int $city, array $ir, array $mine, int $now, array $l): array
{
    $up = landmark_market_up($city, $now);
    $s = ($mine['state']['night'] ?? '') === landmark_night($now) ? $mine['state'] : [];
    $hour = fn (int $h): string => ($h % 12 ?: 12) . ($h < 12 ? ' in the morning' : ' in the evening');
    if ($up) {
        $html = '<h4>Tonight</h4>';
        $stock = landmark_stock($city, (int)$ir['level'], $now);
        $html .= $stock ? "<ul class='lm-stall'>" : '<p>Three people with their hands in their pockets, and nothing on the boards. They say to try another night.</p>';
        foreach ($stock as $id => $i) {
            $html .= '<li>' . item_art($i, 84) . '<b>' . e($i['itmname']) . '</b><small>' . (item_does($i) ?: e($i['itmtypename'] ?? '')) . '</small>' . (in_array($id, $s['got'] ?? [], true) ? '<em>Yours</em>' : landmark_button('buy', money_formatter($i['ask']), ['v' => $id], (int)$ir['money'] < $i['ask'] ? 'ghost' : '')) . '</li>';
        }
        $html .= ($stock ? '</ul>' : '') . "<div class='lm-eels'><p><b>Eels.</b> There is a man with a brazier. A bowl mends a quarter of you.</p>" . (empty($s['ate']) ? landmark_button('eels', 'A bowl, ' . money_formatter(landmark_sum(MCC_MARKET_EELS, (int)$ir['level'])), [], 'ghost') : '<em>You have had yours</em>') . '</div>';
    } else {
        $html = '<h4>Mud, gulls, and nobody</h4><p>It comes up at ' . $hour(MCC_MARKET_HOURS[0]) . ' and stays until ' . $hour(MCC_MARKET_HOURS[1]) . ', or whenever it is thick enough out to do as night. That is <b>' . landmark_left(max(60, landmark_market_next($now) - $now)) . "</b> from now, unless the weather turns.</p><a class='btn ghost' href='weather.php'>Look at the sky</a>";
    }
    return ['scene' => ['open' => $up], 'say' => $up ? 'Lit stalls under a pier at night, with people round them' : 'The mud under a pier by day, with gulls on it', 'html' => $html,
        'side' => "<p class='quiet'>Three things a night, one of each to a customer. None of them is in any shop. New ones come at noon, and they show you what somebody at your level could use.</p>"];
}

function landmark_view_sign(int $userid, int $city, array $ir, array $mine, int $now, array $l): array
{
    global $db;
    $p = landmark_place($city);
    [$price, $wait] = landmark_sign($p, $now);
    $who = $p['userid'] > 0 ? $db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$p['userid']]) : null;
    $line = MCC_SIGN_LINES[$p['line']] ?? MCC_SIGN_LINES[0];
    $html = '<h4>' . ($p['userid'] === $userid ? 'That is you up there' : 'Put your name up') . '</h4>';
    if ($wait > 0) {
        $html .= "<p class='lm-rest'>The bulbs are still warm. It can be changed in <b>" . landmark_left($wait) . '</b>.</p>';
    } else {
        $pick = "<fieldset class='lm-lines'><legend>And under it</legend>";
        foreach (MCC_SIGN_LINES as $i => $words) {
            $pick .= "<label><input type='radio' name='v' value='{$i}'" . ($i === 0 ? ' checked' : '') . " /><span>{$words}</span></label>";
        }
        $html .= play_form('landmark.php?do=light', 'landmark', $pick . "</fieldset><button class='big" . ((int)$ir['money'] < $price ? ' ghost' : '') . "'>Light it, " . money_formatter($price) . '</button>', ['do' => 'light', 'n' => $price], '', once('landmark_token', fn (): string => request_csrf_code('landmark')));
    }
    people_prime([$p['userid']]);
    return ['scene' => ['name' => (string)$who, 'line' => $line], 'say' => 'A sign made of light bulbs over a crowded street' . ($who !== null ? '. It says ' . $who : ', saying nothing'), 'html' => $html,
        'side' => ($who !== null ? "<p class='lm-on'>" . ui_icon('sun', 22) . "<span><b><a href='viewuser.php?u={$p['userid']}'>" . plate_name($p['userid'], (string)$who) . '</a></b><small>paid ' . money_formatter($p['price']) . ', ' . landmark_left($now - $p['at']) . ' ago</small></span></p>' : '')
            . "<p class='quiet'>Nobody can change it for an hour. After that it costs more than the last one paid, and less for every hour since, down to " . money_formatter(MCC_SIGN_FROM) . ' in two days. It does nothing for you, except that everybody here can read it.' . ($p['total'] > 0 ? ' It has been changed ' . number_format($p['total']) . ($p['total'] === 1 ? ' time.' : ' times.') : '') . '</p>'];
}

/** The card of stamps, every landmark in the game with what is waiting there, and what the whole card earns. */
function landmark_card(int $city, array $mine, int $level, int $now): string
{
    global $db;
    $cities = $db->all('SELECT `cityid`, `cityname`, `cityminlevel` FROM `cities` ORDER BY `cityminlevel`, `cityid` LIMIT 60');
    $had = count(array_filter($mine, fn (array $m): bool => $m['first'] > 0));
    $o = "<section class='lm-card'><h4>Your card</h4><p>" . ($had === 0 ? 'Every city has one place like this. Use it once and it stamps your card.' : "<b>{$had}</b> of " . count($cities) . ' stamped.')
        . (count(array_filter($cities, fn (array $c): bool => (int)$c['cityid'] >= 1 && (int)$c['cityid'] <= MCC_LANDMARK_ALL)) >= MCC_LANDMARK_ALL ? " All fourteen, and you can wear <a href='plates.php'>a nameplate</a> that nobody can buy." : '') . '</p><ul>';
    foreach ($cities as $c) {
        $id = (int)$c['cityid'];
        $m = $mine[$id] ?? landmark_row(null);
        $far = (int)$c['cityminlevel'] > $level;
        $l = landmark_of($id);
        $wait = landmark_waiting($id, $m, $now);
        $o .= "<li class='" . ($m['first'] > 0 ? 'had' : '') . ($id === $city ? ' here' : '') . "'>" . landmark_stamp($id, $m['first'] > 0, 72) . '<span><b>' . $l['name'] . '</b><small>' . e($c['cityname']) . ($far ? ", level {$c['cityminlevel']}" : '') . '</small>'
            . ($wait !== '' && $id !== $city ? "<em>{$wait}</em>" : ($m['first'] > 0 ? '<small>' . date('j M Y', $m['first']) . '</small>' : '')) . '</span>' . ($id === $city ? "<i>Here</i>" : ($far ? '' : "<a href='monorail.php?to={$id}' aria-label='Go to " . e($c['cityname']) . "'>Go</a>")) . '</li>';
    }
    return $o . '</ul></section>';
}
