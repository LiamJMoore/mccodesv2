<?php
declare(strict_types=1);
/**
 * LMCodes: the Port. The board of ships, one ship and what is on her, what you have down there, and a job in the dark.
 * The rules and the numbers are in engine/mods/Port.php, PortDeal.php and PortWork.php, the drawings in PortArt.php.
 */
global $db, $ir, $userid, $h, $set;
require_once('globals.php');
page_needs_freedom();
port_tick();

/** "02:40", or "Thu 02:40" when that is not today. */
function port_clock(int $at): string
{
    return "<time datetime='" . date('c', $at) . "'>" . (date('Y-m-d', $at) === date('Y-m-d') ? '' : date('D ', $at)) . date('H:i', $at) . '</time>';
}

function port_loads(int $n): string
{
    return $n . ($n === 1 ? ' load' : ' loads');
}

function port_refused(string $why, string $title = 'Not that'): string
{
    return play_outcome('info', $title, e($why));
}

/** What the last choice of a job came to, in the words of the scene; and if that was the end, how it ended. */
function port_told(array $j): string
{
    $log = $j['log'];
    $end = end($log)[0] === 'end' ? array_pop($log) : null;
    $last = $log ? end($log) : null;
    $line = '';
    if ($last !== null && $last[0] === '*') {
        $line = $last[1] === 'go' ? 'You have what you have. Now for the way out.' : ($last[2] ? ['One more, and not a sound.', 'It comes away like a drawer.', 'Heavier than it looked. Quieter, too.'][count($log) % 3] : ['Something shifts, and settles, loudly.', 'You put your elbow through something.', 'The stack leans over to see what you are doing.'][count($log) % 3]);
    } elseif ($last !== null) {
        $w = port_scenes()[$last[0]]['ways'][$last[1]];
        $line = e($w[$last[2] ? 'win' : 'lose']);
    }
    if ($end === null) {
        return $last === null ? '' : play_outcome($last[2] ? 'win' : 'lose', $last[0] === '*' ? ($last[1] === 'go' ? 'That will do' : port_loads($last[5]) . ' in hand') : ($last[2] ? 'That worked' : 'That did not'), $line);
    }
    [, $state, $r] = $end;
    $thing = $r['what'] === '' ? '' : port_thing($r['what']);
    $mate = $r['mate'] === '' ? '' : ' ' . e($r['mate']) . ($state === 'caught' ? ($j['kind'] === 'dive' ? ' pulled you out.' : ' went down with you, and will be out before they have forgiven you.') : ' was worth bringing.');
    if ($state === 'left') {
        return play_outcome('info', $r['late'] ? 'The tide decided for you' : 'You walk away', ($line !== '' && !$r['late'] && $j['loads'] === 0 && count($log) > 1 ? $line . ' ' : '') . ($j['kind'] === 'run' ? 'You bring her back round, and what is still aboard goes back in the shed.' : 'Whatever you had in your hands, you put down. Nobody will ever know, and there is nothing to tell them.'));
    }
    if ($state === 'caught') {
        $how = ['lift' => 'A hand on your collar, and a lamp, and a sergeant who has always wanted to say "What have we here."', 'run' => 'They bring you alongside, very politely. Everything aboard is theirs now, and she has some new dents.', 'dive' => 'It got into your bones. They had to lift you out, and what you were holding is still down there somewhere.'][$j['kind']];
        return play_outcome('lose', $j['kind'] === 'dive' ? 'Too cold, too long' : 'Caught', $line . '</p><p>' . $how . $mate, ['jail' => $r['jail'], 'hospital' => $r['hospital']]);
    }
    if ($j['kind'] === 'run') {
        return play_outcome($r['loads'] >= 6 ? 'jackpot' : 'win', 'Landed at ' . e(port_name($j['ref'])), $line . '</p><p>' . port_loads($r['loads']) . ' ashore, counted, and paid for in notes that have been in the sea themselves.' . $mate, ['money' => $r['money'], 'exp' => $r['exp']]);
    }
    return play_outcome($r['worth'] > 0 ? 'win' : 'info', $r['worth'] > 0 ? 'Away with it' : 'Away, with this', $line . '</p><p><b>' . $thing[0] . '</b>. ' . e($thing[2]) . ($r['worth'] > 0 ? ' ' . port_loads($r['loads']) . ' in your shed, worth ' . money_formatter($r['worth']) . ' in the right place.' : ' Nobody will give you anything for it.') . $mate, ['exp' => $r['exp']]);
}

$ports = port_cities();
$here = (int)$ir['location'];
$city = in_int('city', isset($ports[$here]) ? $here : (int)array_key_first($ports), $_GET);
$city = isset($ports[$city]) ? $city : (int)array_key_first($ports);
$ship = in_int('ship', 0, $_GET);
$at = in_choice('at', ['board', 'yours', 'run'], 'board', $_GET);
$part = in_choice('part', ['paper', 'aboard', 'send'], 'paper', $_GET);
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_str('do', 12, '', $_POST);
    $call = in_int('call', 0, $_POST);
    $box = in_int('box', 0, $_POST);
    $n = in_int('n', 0, $_POST);
    $what = in_str('what', 16, '', $_POST);
    if (!verify_csrf_code('port', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'choose') {
        $why = port_choose($userid, in_int('serial', 0, $_POST), in_int('step', 9999, $_POST), in_str('key', 8, '', $_POST));
        $said = $why === null ? port_told(port_job($userid)) : port_refused($why, 'You stop');
        $ship = 0;
    } else {
        $r = match ($do) {
            'walk' => port_walk($userid, $call),
            'clerk', 'friend', 'diver' => port_ask($userid, $call, $box, $do),
            'buy' => port_buy($userid, $call, $box, $n),
            'tip' => port_tip($userid, $call, $box),
            'lift', 'run', 'dive' => port_start($userid, $do, $do === 'run' ? in_int('to', 0, $_POST) : $box, in_str('by', 8, '', $_POST), in_int('mate', 0, $_POST), $n),
            'goods' => port_send_goods($userid, $call, $what, $n),
            'lot' => port_send_lot($userid, $call, $what, $n),
            'car' => port_send_car($userid, $call, in_int('car', 0, $_POST)),
            'fence', 'crew' => port_sell($userid, $what, $n, $do),
            'pilot' => port_pilot($userid, $call),
            'boat' => port_boat_buy($userid, in_str('type', 8, '', $_POST), in_str('name', 40, '', $_POST)),
            'mend' => port_boat_mend($userid),
            'paint' => port_boat_paint($userid, in_str('name', 40, '', $_POST), in_str('paint', 8, '', $_POST)),
            'peace' => port_peace($userid, $n),
            default => 'Nobody knows what you mean.',
        };
        $said = is_string($r) ? port_refused($r) : match ($do) {
            'walk' => play_outcome('info', 'You take the air', 'Four containers, two things to notice about each. They are honest signs. They are not promises.', $r),
            'clerk' => play_outcome('info', $r['straight'] ? '"That one is straight"' : '"I would not sign for that one"', 'He says it to the inkwell. He is right about six times in seven.', ['money' => $r['money']]),
            'friend' => play_outcome('win', port_thing($r['what'])[0], e(port_thing($r['what'])[2]) . ' ' . ($r['searched'] ? 'And they have done their looking on this ship.' : ($r['opens'] ? '<b>And it is the one they mean to open.</b>' : 'And nobody has asked for it to be opened.'))),
            'diver' => play_outcome('win', 'She comes up holding up two fingers', 'Then she tells you what is behind the plates, both of them, and asks for a towel.', ['money' => $r['money']]),
            'buy' => play_outcome('win', $r['full'] ? 'That was the last of it' : 'You are in', ($r['full'] ? 'Taken up in full, so she sails insured. ' : '') . 'It lands at ' . e(port_name($r['to'])) . ', ' . port_clock($r['lands']) . ', and you will be told.', ['money' => $r['money']]),
            'tip' => isset($r['later']) ? play_outcome('info', 'A word in the right ear', 'They will be waiting on the quay at ' . e(port_name($r['to'])) . '. You will hear what they find.')
                : ($r['money'] > 0 ? play_outcome('win', port_thing($r['what'])[0], 'Three of them, and a crowbar. It belonged to ' . e(MCC_PORT_CREWS[$r['crew']][0]) . ', who will be wondering who to thank.', ['money' => $r['money']])
                    : play_outcome('lose', port_thing($r['what'])[0], 'They opened it in front of everybody. You have wasted their time, and there is a fine for that.', ['money' => $r['money']])),
            'goods', 'lot', 'car' => play_outcome('win', 'Aboard', ($do === 'car' ? 'The ' . e(motors_note($r['car'])) . ' goes up in a sling, turning slowly. ' : '') . 'Your agent at ' . e(port_name($r['to'])) . ' expects ' . money_formatter($r['worth']) . ' for it, ' . port_clock($r['lands']) . '.', ['money' => $r['money'] ?? 0]),
            'fence' => play_outcome('win', 'Sold', 'The fence on Tallow Stairs counts it out without looking up.', ['money' => $r['money']]),
            'crew' => play_outcome('win', 'Sold', e(ucfirst(MCC_PORT_CREWS[$r['crew']][0])) . ' pay better than the fence, and say thank you.', ['money' => $r['money']]),
            'pilot' => play_outcome('info', 'You have the rope', 'You are bringing in the ' . e(MCC_PORT_SHIPS[$r['ship']][0]) . ', ' . port_clock($r['eta']) . '. The pay comes when she is tied up.', ['energy' => $r['energy']]),
            'boat' => play_outcome('win', 'The ' . e($r['name']), 'She is yours. Somebody breaks a bottle of something cheap on her, and they all have to stand back.', ['money' => $r['money']]),
            'mend' => play_outcome('win', 'Tight as a drum', 'The ' . e($r['name']) . ' goes back down the slip.', ['money' => $r['money']]),
            'paint' => play_outcome('win', 'The ' . e($r['name']), 'It is said to be bad luck. It is also said to be good paint.', ['money' => $r['money']]),
            'peace' => play_outcome('info', 'Forgotten', 'They drink it, and shake your hand, and somebody counts your fingers for you.', ['money' => $r['money']]),
            default => '',
        };
        if (is_array($r) && in_array($do, ['lift', 'run', 'dive'], true)) {
            $ship = 0;
        }
    }
}

echo "<h3>The Port</h3>{$said}";
$token = request_csrf_code('port');
$u = $_SERVER['REQUEST_METHOD'] !== 'POST' ? $ir : $db->row('SELECT `level`, `money`, `maxenergy`, `maxbrave`, `jail`, `hospital` FROM `users` WHERE `userid` = ?', [$userid]);
$level = (int)$u['level'];
$me = port_me($userid);
$job = $me['busy'] ? port_job($userid) : null;

// ---------------------------------------------------------------- a job in hand: nothing else exists
if ($job !== null && $job['state'] === 'on') {
    $stages = MCC_PORT_STAGES[$job['kind']];
    $stage = $stages[$job['step']];
    $me = streets_player($userid);
    $by = $job['kind'] === 'lift' ? ($job['room'] === 2 ? 'foot' : ($job['room'] === 4 ? 'car' : 'boat')) : '';
    $scene = $stage === '*' ? null : port_scenes()[$job['scenes'][$job['step']]];
    $where = $scene['by'][0] ?? $by;
    [$word, $passive] = MCC_PORT_WORDS[$job['kind']];
    $step = count($job['log']);
    $hidden = ['do' => 'choose', 'serial' => $job['serial'], 'step' => $step];
    $way = function (string $key, string $label, string $right, string $small, bool $shut = false) use ($hidden, $token): string {
        return play_form('port.php', 'port', "<button class='way' id='way-{$key}'" . ($shut ? ' disabled' : '') . "><span><b>{$label}</b><small>{$small}</small></span><em>{$right}</em></button>", $hidden + ['key' => $key], '', $token);
    };
    $pips = '';
    for ($i = 1; $i <= MCC_PORT_METER; $i++) {
        $pips .= '<i' . ($i <= $job['noise'] ? " class='on'" : '') . '></i>';
    }
    $names = ['in' => 'Getting in', 'watch' => 'The watch', 'lock' => 'The door', '*' => 'Hands in it', 'out' => 'Getting out', 'slip' => 'Off the slip', 'lane' => 'The crossing', 'patrol' => 'The patrol', 'land' => 'The landing', 'down' => 'Going down', 'up' => 'Coming up'];
    $path = '';
    foreach ($stages as $i => $st) {
        $path .= '<li' . ($i === $job['step'] ? " class='here' aria-current='step'" : ($i < $job['step'] ? " class='past'" : '')) . '>' . $names[$st] . '</li>';
    }
    echo "<section class='job k-{$job['kind']}'>" . port_job_svg($job['kind'], $stage, $where, $job['noise']) . "<ol class='path'>{$path}</ol>
<dl class='gauges'><div><dt>{$word} <small>full, and you are caught</small></dt><dd><b>{$job['noise']}</b><span class='pips' aria-hidden='true'>{$pips}</span></dd></div>
<div><dt>In hand</dt><dd><b>{$job['loads']}</b><small>of the {$job['room']} you could carry</small></dd></div><div><dt>Tonight</dt><dd><b>" . ($job['edge'] > 0 ? '+' : ($job['edge'] < 0 ? '&minus;' : '')) . abs($job['edge']) . '</b><small>on every choice</small></dd></div></dl>';
    if ($scene === null) {
        echo '<h4>' . ($job['kind'] === 'dive' ? 'It is all here, and so are you' : 'You are in') . '</h4><p>' . ($job['loads'] === 0 ? ($job['kind'] === 'dive' ? 'The lamp shows you crates, and past them, more crates. Your breath is very loud.' : 'It is black, and it smells of somewhere else. You find the first of it with your hands.') : 'There may be more. There is always more. That is what is the matter with it.') . "</p><div class='ways'>";
        foreach (MCC_PORT_TAKE as $k => [$chance, $loud]) {
            $chance = max(8, min(95, $chance + intdiv($job['edge'], 2)));
            $full = $job['loads'] + $k > $job['room'];
            echo $way((string)$k, $k === 1 ? 'Take one' : 'Take two at once', $full ? 'No' : "{$chance}%", $full ? 'More than you can carry' : "Without a sound. If not, +{$loud} " . strtolower($word), $full);
        }
        echo $job['loads'] > 0 ? $way('go', 'That will do. Go', '', 'Each load in your arms makes the way out ' . MCC_PORT_LOAD_DRAG . ' points harder') : '';
        echo '</div>';
    } else {
        echo '<h4>' . e($scene['title']) . '</h4><p>' . e($scene['text']) . "</p><div class='ways'>";
        $boat = port_boat($userid);
        foreach ($scene['ways'] as $k => $w) {
            $o = port_odds($job, $w, $me, $boat !== null);
            [$won, $lost] = array_map('intval', explode(' ', $w['f2']));
            $tags = port_tags($w['f3']);
            $bits = array_filter([$o['cost'] > 0 ? 'Costs ' . money_formatter($o['cost']) : '', $won > 0 ? "+{$won} even if it works" : '', "If not, +{$lost}" . (isset($tags['drop']) ? ', and ' . port_loads($tags['drop']) . ' lost' : '') . (isset($tags['hull']) ? ', and a hole in the boat' : '')]);
            echo $way($k, e($w['label']), $o['why'] !== '' ? 'No' : "{$o['chance']}%", ($o['why'] !== '' ? $o['why'] : ($w['stat'] === 'IQ' ? 'IQ' : ucfirst($w['stat'])) . '. ' . implode('. ', $bits)), $o['why'] !== '');
        }
        echo '</div>';
    }
    echo play_form('port.php', 'port', "<button class='ghost' id='leave'>" . ($job['kind'] === 'run' ? 'Turn back' : 'Drop everything and walk away') . '</button><small>' . ($job['kind'] === 'run' ? 'What is still aboard goes back in your shed.' : 'You leave with nothing, and nothing happens to you.') . ' Do nothing for ' . intdiv(MCC_PORT_JOB_LIFE, 60) . ' minutes, and it comes to the same.</small>', $hidden + ['key' => 'leave'], 'leave', $token) . '</section>';
    $h->endpage();
    exit;
}

$nav = "<nav class='tabs' aria-label='Harbours'>";
foreach ($ports as $id => $name) {
    $nav .= "<a href='port.php?city={$id}'" . ($at === 'board' && $id === $city ? " class='on' aria-current='page'" : '') . '>' . e($name) . ($id === $here ? ' <small>you are here</small>' : '') . '</a>';
}
foreach (['yours' => 'Your side of it', 'run' => 'A night run'] as $k => $words) {
    $nav .= "<a href='port.php?at={$k}'" . ($at === $k ? " class='on' aria-current='page'" : '') . ">{$words}</a>";
}
$nav .= '</nav>';

/** Radio buttons for who comes along. */
$bring = function (string $kind) use ($userid): string {
    $mates = port_mates($userid);
    if (!$mates) {
        return "<p class='quiet alone'>You go alone. Somebody from <a href='outfit.php'>your outfit</a> could come, if they were free and paid.</p>";
    }
    $out = "<label class='field'><span>Who comes</span><select name='mate'><option value='0'>Nobody</option>";
    foreach ($mates as $m) {
        $out .= "<option value='{$m['id']}'>" . e($m['name']) . ', ' . strtolower(MCC_OUTFIT_TRADES[$m['trade']]['name']) . ' (+' . port_mate_points($m, $kind) . ')</option>';
    }
    return $out . '</select></label>';
};
/** The points for and against, as a list. */
$points = function (array $edge): string {
    $out = "<ul class='edge'>";
    foreach ($edge as [$words, $p]) {
        $out .= "<li class='" . ($p > 0 ? 'up' : 'down') . "'><b>" . ($p > 0 ? '+' : '&minus;') . abs($p) . '</b> ' . e($words) . '</li>';
    }
    return $out . '</ul>';
};

// ---------------------------------------------------------------- one ship
$c = $ship > 0 ? port_call($ship, $userid) : null;
if ($c !== null) {
    [$name, $flag, $kind, , $captain, $temper] = MCC_PORT_SHIPS[$c['ship']];
    [$tw, $tp, , , $tl] = MCC_PORT_TEMPERS[$temper];
    $page = "port.php?ship={$ship}";
    $in = $c['state'] === 'in' && $c['leaves'] > time();
    $mine = $in && $c['city'] === $here;
    echo $nav . "<p class='back'><a href='port.php?city={$c['city']}'>The board at " . e(port_name($c['city'])) . "</a></p><header class='hull'><h4>" . port_flag($flag, 34) . ' ' . e($name) . "</h4><p>A " . MCC_PORT_KINDS[$kind] . ' out of ' . MCC_PORT_FLAGS[$flag] . '. ' . ($in ? 'In at ' . e(port_name($c['city'])) . ', and sails ' . port_clock($c['leaves']) : ($c['state'] === 'due' ? 'Due at ' . e(port_name($c['city'])) . ' ' . port_clock($c['eta']) : 'At sea')) . ' for ' . e(port_name($c['next_city'])) . ', where she lands ' . port_clock($c['lands']) . '.</p></header>';
    echo "<div class='sea-pan'>" . port_ship_svg($c['ship'], $c['boxes']) . '</div>';
    echo "<p class='captain'><b>" . e($captain) . '. ' . $tw . '.</b> ' . $tl . '</p>';
    if (!$mine) {
        echo "<p class='note'>" . ui_icon('compass', 18) . ($c['state'] === 'due' ? 'The paper has been wired ahead. The rest waits until she is alongside.' : ($in ? 'You would have to be at ' . e(port_name($c['city'])) . " to do anything about her. <a href='monorail.php'>Travel</a>" : 'She has sailed.')) . '</p>';
    }
    if ($mine) {
        echo "<nav class='parts' aria-label='This ship'>";
        foreach (['paper' => 'What she carries', 'aboard' => 'Go aboard at night', 'send' => 'Send something'] as $k => $words) {
            echo "<a href='port.php?ship={$ship}" . ($k === 'paper' ? '' : "&amp;part={$k}") . "'" . ($part === $k ? " class='on' aria-current='page'" : '') . ">{$words}</a>";
        }
        echo '</nav>';
    }
    if (!$mine || $part === 'paper') {
        $unread = array_filter($c['boxes'], fn (array $b): bool => !port_in_hold($b) && !($b['bits'] & 1));
        $wants = port_wants($c['next_city'], date('Y-m-d', $c['lands']));
        echo "<section class='manifest'><div class='head'><h4>The manifest</h4>" . ($mine && $unread ? play_form($page, 'port', "<button id='walk'>Walk along her and look</button><small>" . port_walk_cost((int)$u['maxenergy']) . ' energy. Two signs for each of the four on deck.</small>', ['do' => 'walk', 'call' => $ship], 'walk', $token) : '')
            . "</div><p class='quiet'>This is what the paper says, and paper is patient. " . e(port_name($c['next_city'])) . ' will be short of <b>' . strtolower(MCC_TRADE_GOODS[$wants][0]) . '</b> when she lands.</p>';
        $clerk = port_clerk_price($level, $c['ship']);
        $quill = phone_contacts($userid)['quill']['trust'] ?? 0;
        $friend = $me['customs'] >= MCC_PORT_FRIEND ? 'uses ' . MCC_PORT_FRIEND_COST . ' of your standing' : ($quill >= MCC_PORT_FRIEND_QUILL ? 'Quill knows a man' : '');
        $share = port_price($level, MCC_PORT_SHARE);
        foreach ($c['boxes'] as $slot => $b) {
            $hold = port_in_hold($b);
            $known = (bool)($b['bits'] & 4) || $b['state'] === 'seized';
            $g = port_guess($b, $c['ship'], $userid);
            $signs = $b['bits'] & 1 ? '<li>' . MCC_PORT_SIGNS['a'][$b['sign_a']][0] . '.</li><li>' . MCC_PORT_SIGNS['b'][$b['sign_b']][0] . '.</li>' : ($hold ? "<li class='quiet'>Below deck. Nobody can walk past it.</li>" : "<li class='quiet'>You have not been to look.</li>");
            if ($b['bits'] & 2) {
                $signs .= '<li>The clerk says the paper is ' . (port_clerk_says($b, $userid) ? 'straight' : 'not straight') . '.</li>';
            }
            if (($b['bits'] & 8) && $c['opens'] > 0) {
                $signs .= $c['opens'] === $slot ? '<li><b>Customs mean to open it.</b></li>' : '<li>Customs do not mean to open it.</li>';
            }
            $pips = '';
            for ($i = 1; $i <= MCC_PORT_LOADS; $i++) {
                $pips .= '<i' . ($i <= $b['loads'] ? '' : " class='gone'") . '></i>';
            }
            $status = ['aboard' => $b['loads'] === 0 ? 'Empty' : '', 'seized' => 'Customs have it', 'lost' => 'Over the side', 'landed' => 'Landed'][$b['state']];
            echo "<article class='cargo" . ($status !== '' ? ' done' : '') . "' id='box{$slot}'><div class='pic'>" . port_box_svg($slot, $c['ship'], $b['bits'] & 1 ? $b['sign_a'] : '', $b['state'], $b['loads']) . "<b>{$slot}</b></div><div class='says'><h5>" . e(MCC_TRADE_GOODS[$b['paper']][0] ?? 'Sundries') . ($b['paper'] === $wants ? " <span class='tag gold'>Wanted there</span>" : '') . ($status !== '' ? " <span class='tag bad'>{$status}</span>" : '') . "</h5><p class='firm'>for " . e(MCC_PORT_FIRMS[$b['firm']]) . "</p><ul class='signs'>{$signs}</ul></div>";
            echo "<div class='odds'>" . ($known ? '<p>It is <b>' . lcfirst(port_thing($b['what'])[0]) . '</b>.' . ($b['kind'] === 'contra' && $b['crew'] > 0 ? ' It belongs to ' . e(MCC_PORT_CREWS[$b['crew']][0]) . '.' : '') . '</p>'
                : "<div class='split' aria-hidden='true'><i class='s-goods' style='flex-grow:{$g['goods']}'></i><i class='s-contra' style='flex-grow:{$g['contra']}'></i><i class='s-odd' style='flex-grow:{$g['odd']}'></i></div><p class='key'><span class='k-goods'>As stated {$g['goods']}%</span> <span class='k-contra'>Contraband {$g['contra']}%</span> <span class='k-odd'>Something odd {$g['odd']}%</span></p>")
                . "<p class='left'><span class='loads' aria-hidden='true'>{$pips}</span> " . ($b['state'] === 'aboard' ? port_loads($b['loads']) . ' in it. ' . ($b['shares'] > 0 ? "{$b['shares']} of " . MCC_PORT_SHARES . ' shares left' : 'Taken up in full: insured') : 'Nothing in it') . '.' . ($b['mine'] > 0 ? " <b>You hold {$b['mine']}.</b>" : '') . '</p></div>';
            if ($mine && $b['state'] === 'aboard') {
                $room = min(MCC_PORT_SHARES_BOX - $b['mine'], $b['shares'], MCC_PORT_SHARES_DAY - $me['shares']);
                echo "<div class='acts'>";
                if ($room > 0) {
                    echo play_form("{$page}#box{$slot}", 'port', "<label class='sr' for='n{$slot}'>How many shares</label><select name='n' id='n{$slot}'>" . implode('', array_map(fn (int $i): string => "<option value='{$i}'>{$i}</option>", range(1, $room))) . '</select><button class=\'ghost\'>Buy at ' . money_formatter($share) . '</button>', ['do' => 'buy', 'call' => $ship, 'box' => $b['id']], 'buy', $token);
                }
                if (!$known && !($b['bits'] & 2)) {
                    echo play_form("{$page}#box{$slot}", 'port', "<button class='ghost'>Ask the clerk, " . money_formatter($clerk) . '</button>', ['do' => 'clerk', 'call' => $ship, 'box' => $b['id']], '', $token);
                }
                if ($friend !== '' && !($b['bits'] & 8)) {
                    echo play_form("{$page}#box{$slot}", 'port', "<button class='ghost' title='{$friend}'>Ask your friend in customs</button>", ['do' => 'friend', 'call' => $ship, 'box' => $b['id']], '', $token);
                }
                if ($me['tips'] < MCC_PORT_TIPS_DAY) {
                    echo play_form("{$page}#box{$slot}", 'port', "<button class='ghost tell'>Tell customs</button>", ['do' => 'tip', 'call' => $ship, 'box' => $b['id']], '', $token);
                }
                echo '</div>';
            }
            echo '</article>';
        }
        if ($mine && array_filter($c['boxes'], fn (array $b): bool => port_in_hold($b) && !($b['bits'] & 4) && $b['state'] === 'aboard')) {
            echo play_form($page, 'port', "<button class='ghost' id='diver'>Send a diver down for " . money_formatter(port_price($level, MCC_PORT_DIVER)) . '</button><small>She goes in by the sea cock and tells you what is in 5 and 6. She is never wrong.</small>', ['do' => 'diver', 'call' => $ship], 'diver', $token);
        }
        echo "<p class='quiet rules'>A right word to customs pays " . money_formatter(port_price($level, MCC_PORT_TIP_PAYS)) . ' and makes a friend there; a wrong one costs ' . money_formatter(port_price($level, MCC_PORT_TIP_FINE)) . ". You have bought {$me['shares']} of the " . MCC_PORT_SHARES_DAY . ' shares they will sell you in a day.</p></section>';
    }

    if ($mine && $part === 'aboard') {
        // ---- going aboard
        [$dark] = port_dark($here);
        $boat = port_boat($userid);
        $left = array_filter($c['boxes'], fn (array $b): bool => $b['state'] === 'aboard' && $b['loads'] > 0);
        echo "<section class='aboard' id='aboard'><h4>Go aboard after dark</h4>";
        if (!$dark) {
            echo "<p>It is broad daylight, and there are forty people on this quay. Come back after five, when the lamps are lit, or in a fog.</p>";
        } elseif ($me['jobs'] >= MCC_PORT_JOBS_DAY) {
            echo '<p>You have done ' . MCC_PORT_JOBS_DAY . ' jobs down here today. Let them get some sleep.</p>';
        } elseif (!$left) {
            echo '<p>There is nothing left on her to lift.</p>';
        } else {
            $ctx = ['ship' => $c['ship'], 'boat' => $boat, 'skill' => bonus_percent($userid, 'crime_success'), 'wary' => array_column($db->all('SELECT * FROM `v4_port_wary` WHERE `ref` IN (?, ?)', [$c['ship'], 1000 + $here]), null, 'ref')];
            $common = null;
            $ways = '';
            $picked = false;
            foreach (MCC_PORT_WAYS_IN as $k => [$wn, $wl]) {
                $edge = port_edge('lift', $userid, $here, $me, ['by' => $k] + $ctx);
                $common = $common === null ? $edge : array_values(array_filter($common, fn (array $x): bool => in_array($x, $edge, true)));
                $own[$k] = $edge;
                $sum = max(-30, min(30, array_sum(array_column($edge, 1))));
                $off = $k === 'water' && ($boat === null || $boat['hull'] < MCC_PORT_AFLOAT);
                $carry = $k === 'water' ? ($boat === null ? 0 : min(MCC_PORT_CARRY['boat'], MCC_PORT_BOATS[$boat['type']][2])) : MCC_PORT_CARRY['foot'];
                $ways .= "<label class='pick" . ($off ? ' off' : '') . "'><input type='radio' name='by' value='{$k}' required" . ($off ? ' disabled' : (!$picked ? ' checked' : '')) . " /><span><b>{$wn}</b><small>" . ($off ? 'You need a boat that floats' : $wl . ($k === 'gate' ? ': ' . money_formatter(port_price($level, MCC_PORT_GATE)) : '') . ". Out with up to {$carry}" . ($k === 'water' ? '.' : ', or ' . MCC_PORT_CARRY['car'] . ' if you have a car.')) . '</small></span><em>' . ($off ? '' : ($sum >= 0 ? '+' : '&minus;') . abs($sum)) . '</em></label>';
                $picked = $picked || !$off;
            }
            $extra = '';
            foreach ($own as $k => $edge) {
                foreach ($edge as $x) {
                    if (!in_array($x, $common, true)) {
                        $extra .= "<li class='" . ($x[1] > 0 ? 'up' : 'down') . "'><b>" . ($x[1] > 0 ? '+' : '&minus;') . abs($x[1]) . '</b> ' . e($x[0]) . ' <small>(' . strtolower(MCC_PORT_WAYS_IN[$k][0]) . ')</small></li>';
                    }
                }
            }
            $slots = '';
            $first = true;
            foreach ($left as $slot => $b) {
                $slots .= "<label class='num'><input type='radio' name='box' value='{$b['id']}' required" . ($first ? ' checked' : '') . " /><span>{$slot}</span></label>";
                $first = false;
            }
            [$bar, $cost] = port_job_cost('lift', $u);
            echo play_form('port.php', 'port', "<div class='plan'><div><fieldset><legend>Which one</legend><div class='nums'>{$slots}</div></fieldset><fieldset><legend>How you get in</legend>{$ways}</fieldset>" . $bring('lift') . "</div><div class='tonight'><h5>Tonight, on this ship</h5>" . $points($common) . ($extra !== '' ? "<ul class='edge'>{$extra}</ul>" : '') . "<button class='big' id='lift'>Go now</button><small>{$cost} {$bar}. " . (MCC_PORT_JOBS_DAY - $me['jobs']) . ' of ' . MCC_PORT_JOBS_DAY . ' jobs left today. You can walk away at any point.</small></div></div>', ['do' => 'lift'], 'lift', $token);
        }
        echo '</section>';
    }
    if ($mine && $part === 'send') {
        // ---- sending your own
        $page .= '&part=send';
        $to = e(port_name($c['next_city']));
        $rows = '';
        foreach (trade_cargo($userid) as $good => $g) {
            $each = port_goods_price($good, $c['next_city']);
            $most = min($g['qty'], $c['room']);
            if ($each !== null && $most > 0) {
                $risk = port_sent_risk(['kind' => 'goods', 'what' => $good]);
                $rows .= '<li><span><b>' . MCC_TRADE_GOODS[$good][0] . "</b><small>You are carrying {$g['qty']}. " . money_formatter($each) . ' each at the other end, less ' . MCC_PORT_FREIGHT . '% freight' . ($risk > 0 ? ", and {$risk} in 100 that they find it" : '') . '</small></span>'
                    . play_form($page, 'port', "<label class='sr' for='g{$good}'>How many</label><input type='number' name='n' id='g{$good}' min='1' max='{$most}' value='{$most}' /><button class='ghost'>Send</button>", ['do' => 'goods', 'call' => $ship, 'what' => $good], 'send', $token) . '</li>';
            }
        }
        foreach (port_shed($userid)[$here] ?? [] as $what => $lot) {
            $most = min(12, $lot['loads']);
            $risk = port_sent_risk(['kind' => 'lot', 'what' => $what]);
            $rows .= '<li><span><b>' . port_thing($what)[0] . "</b><small>" . port_loads($lot['loads']) . ' in your shed. ' . MCC_PORT_AGENT . '% of ' . money_formatter(intdiv($lot['worth'], $lot['loads'])) . " a load, and {$risk} in 100 that they find it</small></span>"
                . play_form($page, 'port', "<label class='sr' for='l{$what}'>How many</label><input type='number' name='n' id='l{$what}' min='1' max='{$most}' value='{$most}' /><button class='ghost'>Send</button>", ['do' => 'lot', 'call' => $ship, 'what' => $what], 'send', $token) . '</li>';
        }
        if ($c['deck'] > 0) {
            foreach (motors_cars($userid) as $car) {
                if ((int)$car['duel'] === 0) {
                    $rows .= "<li class='with-car'>" . motors_car_svg($car) . '<span><b>' . e(MCC_MOTORS_MODELS[$car['model']][0]) . '</b><small>' . money_formatter(port_car_price($car, $c['next_city'])) . ' at the other end. Your fence says ' . money_formatter(motors_price($car)) . (in_array(MCC_MOTORS_MODELS[$car['model']][2], port_wants_cars($c['next_city']), true) ? '. <b>They want these there</b>' : '') . '</small></span>'
                        . play_form($page, 'port', "<button class='ghost'>Ship it</button>", ['do' => 'car', 'call' => $ship, 'car' => $car['id']], 'send', $token) . '</li>';
                }
            }
        }
        echo "<section class='yours'><h4>Send something of your own to {$to}</h4><p class='quiet'>Room for {$c['room']} more crates below and " . $c['deck'] . ($c['deck'] === 1 ? ' car' : ' cars') . ' on deck, for everybody. ' . $to . ' wants ' . implode(' and ', array_map(fn (string $b): string => MCC_MOTORS_BODIES[$b], port_wants_cars($c['next_city']))) . ' this week. An agent sells for you when she lands.</p>'
            . ($rows !== '' ? "<ul class='send-list'>{$rows}</ul>" : "<p>You have nothing with you she could take. <a href='trade.php'>The trading post</a> has goods, and <a href='motors.php'>the lock-up</a> has cars.</p>");
        if ($c['tipster'] === 0 && $me['tips'] < MCC_PORT_TIPS_DAY) {
            echo play_form($page, 'port', "<button class='ghost tell'>Have customs look at what others are sending</button><small>They meet her at {$to}. If somebody's contraband is aboard, you are paid. If not, they remember who said so.</small>", ['do' => 'tip', 'call' => $ship, 'box' => 0], 'diver', $token);
        }
        echo '</section>';
    }
    $h->endpage();
    exit;
}

// ---------------------------------------------------------------- a night run
if ($at === 'run') {
    $boat = port_boat($userid);
    $sheds = port_shed($userid);
    $page = 'port.php?at=run';
    echo $nav;
    if ($boat === null) {
        echo "<section class='night-run'><div class='boat-pic lone'>" . port_boat_svg('row') . "</div><h4>You have no boat</h4><p>With one, you could take what is in your shed past the patrol at night, to another harbour, where it fetches every penny it is worth. <a href='port.php?at=yours#yard'>The yard</a> has five.</p></section>";
    } elseif (!isset($ports[$here])) {
        echo "<section class='night-run'><h4>There is no water here</h4><p>She is waiting for you on the coast. <a href='monorail.php'>Travel</a></p></section>";
    } else {
        $have = array_sum(array_column($sheds[$here] ?? [], 'loads'));
        [$dark] = port_dark($here);
        echo "<section class='night-run'><h4>Out of " . e(port_name($here)) . ' in the ' . e($boat['name']) . '</h4>';
        if ($have === 0) {
            echo '<p>Your shed at ' . e(port_name($here)) . ' is empty. Fill it, and at night you can take it past the patrol to another harbour, where it fetches every penny it is worth.</p>';
        } elseif (!$dark) {
            echo '<p>' . port_loads($have) . ' in the shed, and the sun on the water. Wait for the dark.</p>';
        } elseif ($me['jobs'] >= MCC_PORT_JOBS_DAY) {
            echo '<p>Three jobs is a day. Tomorrow.</p>';
        } elseif ($boat['hull'] < MCC_PORT_AFLOAT) {
            echo '<p>She needs mending first.</p>';
        } else {
            $ctx = ['boat' => $boat, 'skill' => bonus_percent($userid, 'crime_success'), 'wary' => array_column($db->all('SELECT * FROM `v4_port_wary` WHERE `ref` = ?', [1000 + $here]), null, 'ref')];
            $common = null;
            $own = [];
            $lanes = '';
            foreach (MCC_PORT_LANES as $k => [$ln, $ll]) {
                $own[$k] = port_edge('run', $userid, $here, $me, ['by' => $k] + $ctx);
                $common = $common === null ? $own[$k] : array_values(array_filter($common, fn (array $x): bool => in_array($x, $own[$k], true)));
                $sum = max(-30, min(30, array_sum(array_column($own[$k], 1))));
                $lanes .= "<label class='pick'><input type='radio' name='by' value='{$k}' required" . ($k === 'traffic' ? ' checked' : '') . " /><span><b>{$ln}</b><small>{$ll}" . (port_habit($me, 'lane' . $k) > 0 ? ' They know you use it.' : '') . '</small></span><em>' . ($sum >= 0 ? '+' : '&minus;') . abs($sum) . '</em></label>';
            }
            $dest = '';
            foreach ($ports as $id => $pn) {
                $dest .= $id === $here ? '' : "<option value='{$id}'>" . e($pn) . '</option>';
            }
            $most = min($have, MCC_PORT_BOATS[$boat['type']][2]);
            [$bar, $cost] = port_job_cost('run', $u);
            echo play_form($page, 'port', "<div class='plan'><div><div class='two'><label class='field'><span>Make for</span><select name='to'>{$dest}</select></label><label class='field'><span>Loads, best first</span><input type='number' name='n' min='1' max='{$most}' value='{$most}' /></label></div><fieldset><legend>Which way</legend>{$lanes}</fieldset>" . $bring('run') . "</div><div class='tonight'><h5>Out there tonight</h5>" . $points($common) . "<button class='big' id='run'>Cast off</button><small>{$cost} {$bar}. If the patrol has you, it all goes, and so do you.</small></div></div>", ['do' => 'run'], 'lift', $token);
        }
        echo '</section>';
    }
    $h->endpage();
    exit;
}

// ---------------------------------------------------------------- your side of it
if ($at === 'yours') {
    $boat = port_boat($userid);
    $page = 'port.php?at=yours';
    $sheds = port_shed($userid);
    $afloat = port_afloat($userid);
    $terms = port_terms($userid);
    $face = $me['customs'] >= MCC_PORT_FRIEND ? 'You have a friend there' : ($me['customs'] <= -3 ? 'They know your face' : 'You are nobody in particular');
    echo $nav . "<dl class='facts'><div><dt>Customs: {$face}</dt><dd>" . ($me['customs'] < 0 ? '&minus;' : '') . abs($me['customs']) . "</dd></div><div><dt>Jobs today</dt><dd>{$me['jobs']} of " . MCC_PORT_JOBS_DAY . "</dd></div><div><dt>Loads lifted</dt><dd>" . number_format($me['lifted']) . '</dd></div><div><dt>Runs landed</dt><dd>' . number_format($me['runs']) . '</dd></div><div><dt>Caught</dt><dd>' . number_format($me['caught']) . '</dd></div><div><dt>Made here</dt><dd>' . money_formatter($me['earned']) . '</dd></div></dl>';
    // ---- the boat
    if ($boat !== null) {
        [$bn, , $hold, , , , $bl] = MCC_PORT_BOATS[$boat['type']];
        $paints = '';
        foreach (MCC_PORT_PAINTS as $k => [$pn, $hex]) {
            $paints .= "<option value='{$k}'" . ($k === $boat['paint'] ? ' selected' : '') . ">{$pn}</option>";
        }
        echo "<section class='berth'><div class='boat-pic'>" . port_boat_svg($boat['type'], $boat['paint'], $boat['name'], $boat['hull']) . "</div><div><h4>The " . e($boat['name']) . "</h4><p>{$bn}. {$bl}</p><p class='hull-line'><span class='bar' style='--v:{$boat['hull']}%;--c:" . ($boat['hull'] < 40 ? 'var(--bad)' : 'var(--c-will)') . "'><i></i></span> <b>{$boat['hull']}%</b> " . ($boat['hull'] < MCC_PORT_AFLOAT ? 'She would not get past the mole' : ($boat['hull'] < 60 ? 'Letting in water' : 'Sound')) . ". Holds {$hold}. " . $boat['trips'] . ($boat['trips'] === 1 ? ' trip' : ' trips') . " with you.</p><div class='row'>"
            . ($boat['hull'] < 100 ? play_form($page, 'port', "<button id='mend'>Mend her for " . money_formatter(port_mend_price($boat)) . '</button>', ['do' => 'mend'], '', $token) : '')
            . "<details><summary class='btn ghost'>Name and paint</summary>" . play_form($page, 'port', "<label class='field'><span>Name</span><input type='text' name='name' maxlength='24' value='" . e($boat['name']) . "' required /></label><label class='field'><span>Paint, " . money_formatter(port_paint_price($boat['type'])) . " for a new colour</span><select name='paint'>{$paints}</select></label><button class='ghost'>Do it</button>", ['do' => 'paint'], 'stack', $token) . '</details></div></div></section>';
    }
    // ---- sheds
    echo "<section><h4>Your sheds</h4>";
    if (!$sheds) {
        echo "<p class='quiet'>Nothing in them. What you lift, or bring up from the bottom, goes here.</p>";
    }
    foreach ($sheds as $id => $lots) {
        $crew = port_buyer($id);
        echo '<h5>' . e(port_name($id)) . ($id === $here ? '' : ' <small>you are not there</small>') . "</h5><ul class='send-list'>";
        foreach ($lots as $what => $lot) {
            echo '<li><span><b>' . port_thing($what)[0] . '</b><small>' . port_loads($lot['loads']) . ', worth ' . money_formatter($lot['worth']) . ' in the right place</small></span>';
            if ($id === $here) {
                $buttons = "<label class='sr' for='s{$what}'>How many</label><input type='number' name='n' id='s{$what}' min='1' max='{$lot['loads']}' value='{$lot['loads']}' /><button class='ghost' name='do' value='fence'>Fence, " . money_formatter(intdiv($lot['worth'] * MCC_PORT_FENCE, 100)) . '</button>';
                if (isset(MCC_PORT_CONTRA[$what])) {
                    $buttons .= "<button name='do' value='crew'>" . e(ucfirst(MCC_PORT_CREWS[$crew][0])) . ', ' . money_formatter(intdiv($lot['worth'] * MCC_PORT_CREW_PAYS, 100)) . '</button>';
                }
                echo play_form($page, 'port', $buttons, ['what' => $what], 'send', $token);
            }
            echo '</li>';
        }
        echo '</ul>';
    }
    echo '</section>';
    // ---- afloat
    echo "<section><h4>At sea</h4>";
    $rows = '';
    foreach ($afloat['shares'] as $s) {
        $rows .= '<tr><td>' . e(MCC_PORT_SHIPS[(int)$s['ship']][0]) . "</td><td>{$s['n']} in number {$s['slot']}, " . strtolower(MCC_TRADE_GOODS[$s['paper']][0] ?? 'goods') . ((string)$s['state'] === 'seized' ? ' <b>(customs have it)</b>' : ((int)$s['shares'] === 0 ? ' (insured)' : '')) . '</td><td>' . money_formatter((int)$s['cost']) . '</td><td>' . e(port_name((int)$s['next_city'])) . ', ' . port_clock((int)$s['lands']) . '</td></tr>';
    }
    foreach ($afloat['sent'] as $s) {
        $rows .= '<tr><td>' . e(MCC_PORT_SHIPS[(int)$s['ship']][0]) . '</td><td>' . ($s['kind'] === 'car' ? e(MCC_MOTORS_MODELS[$s['what']][0] ?? 'A car') : $s['qty'] . ' of ' . lcfirst(port_thing($s['what'])[0])) . '</td><td>' . money_formatter((int)$s['worth']) . ' to come</td><td>' . e(port_name((int)$s['next_city'])) . ', ' . port_clock((int)$s['lands']) . '</td></tr>';
    }
    echo $rows === '' ? "<p class='quiet'>Nothing of yours is on the water.</p>" : "<div class='scroll'><table class='table'><tr><th>Ship</th><th>What</th><th>Money</th><th>Lands</th></tr>{$rows}</table></div>";
    echo '</section>';
    // ---- the crews
    echo "<section><h4>Who else works here</h4><ul class='crews'>";
    foreach (MCC_PORT_CREWS as $k => [$cn, $cl, $hex]) {
        $score = (int)($terms[$k]['score'] ?? 0);
        $due = (int)($terms[$k]['due'] ?? 0) > 0;
        $word = $score <= -3 ? 'They are coming for you' : ($score < 0 ? 'They have noticed you' : ($score >= 4 ? 'They like you' : ($score > 0 ? 'They nod' : 'They do not know you')));
        echo "<li><i style='background:{$hex}' aria-hidden='true'></i><span><b>" . e(ucfirst($cn)) . '</b><small>' . e($cl) . "</small></span><span class='terms" . ($score < 0 ? ' bad' : ($score > 0 ? ' good' : '')) . "'>{$word}" . ($due ? '. Something is on its way' : '') . '</span>' . ($score < 0 ? play_form($page, 'port', "<button class='ghost'>Buy them a drink, " . money_formatter(port_peace_price($level, $score)) . '</button>', ['do' => 'peace', 'n' => $k], '', $token) : '') . '</li>';
    }
    echo '</ul></section>';
    // ---- boats for sale
    echo "<section id='yard'><h4>" . ($boat === null ? 'You could do with a boat' : 'Trade her in') . "</h4><div class='yard'>";
    foreach (MCC_PORT_BOATS as $k => [$bn, $price, $hold, $quiet, , $run, $bl]) {
        if ($boat !== null && $boat['type'] === $k) {
            continue;
        }
        $net = $price - ($boat === null ? 0 : port_boat_worth($boat));
        echo "<article>" . port_boat_svg($k) . "<h5>{$bn}</h5><p>{$bl}</p><p class='does'>Holds {$hold}. " . ($quiet > 0 ? 'Quiet. ' : ($quiet < -5 ? 'Loud. ' : '')) . ($run > 5 ? 'Fast. ' : ($run < 0 ? 'Slow. ' : '')) . (in_array($k, MCC_PORT_PILOTS, true) ? 'Can bring in a ship.' : '') . '</p>'
            . play_form($page, 'port', "<label class='sr' for='b{$k}'>A name for her</label><input type='text' name='name' id='b{$k}' maxlength='24' placeholder='Her name' value='" . ($boat === null ? '' : e($boat['name'])) . "' required /><button" . ($net > (int)$u['money'] ? " class='ghost' disabled title='You cannot afford her'" : " class='ghost'") . '>' . ($net >= 0 ? money_formatter($net) : 'And ' . money_formatter(-$net) . ' back') . '</button>', ['do' => 'boat', 'type' => $k], 'buy-boat', $token) . '</article>';
    }
    echo '</div>' . (isset($ports[$here]) ? '' : "<p class='quiet'>Boats are sold in the harbour cities.</p>") . '</section>';
    $h->endpage();
    exit;
}

// ---------------------------------------------------------------- the board
$sea = port_sea($city);
$moon = port_moon();
$in = port_ships_in($city);
$known = [];
foreach ($db->all("SELECT `c`.`id`, `c`.`ship`, `c`.`cycle`, `c`.`pilot`, `c`.`state`, `c`.`eta`, SUM(IF(`b`.`state` = 'aboard', `b`.`shares`, 0)) AS `shares`, SUM(`b`.`state` = 'aboard' AND `b`.`loads` > 0) AS `boxes` FROM `v4_port_calls` AS `c` INNER JOIN `v4_port_boxes` AS `b` ON `b`.`call_id` = `c`.`id`
    WHERE `c`.`city` = ? AND `c`.`state` IN ('due', 'in') AND `c`.`leaves` > ? GROUP BY `c`.`id`", [$city, time()]) as $r) {
    $known[$r['ship'] . '.' . $r['cycle']] = array_map('intval', array_diff_key($r, ['state' => 1])) + ['state' => $r['state']];
}
$boat = port_boat($userid);
echo "<div class='view'>" . port_harbour_svg($city, $in, $city === $here ? $boat : null) . "</div>{$nav}";
echo "<div class='weather'><p><b>{$sea['name']}</b> {$sea['line']}</p><p><b>{$moon['name']}</b> " . ($moon['lit'] >= 80 ? 'Bright enough to read a manifest by, and to be read by.' : ($moon['lit'] <= 20 ? 'Good and dark, when it is dark.' : 'Some light. Some shadow.')) . "</p>";
if (function_exists('weather_forecast')) {                 // the weather station sells the forecast, and it is theirs to give
    echo "<p><b>Tomorrow</b> The harbour master will not guess. <a href='weather.php'>The weather station</a> will.</p></div>";
} else {
    echo "<ol class='forecast' aria-label='Forecast'>";
    for ($i = 1; $i <= 6; $i++) {
        $t = (intdiv(time(), 21600) + $i) * 21600;
        echo '<li><small>' . date('D H:i', $t) . '</small>' . port_sea($city, $t)['name'] . '</li>';
    }
    echo '</ol></div>';
}
echo "<p class='wants'>" . e(port_name($city)) . ' is short of <b>' . strtolower(MCC_TRADE_GOODS[port_wants($city)][0]) . '</b> today, and asking for <b>' . implode(' and ', array_map(fn (string $b): string => MCC_MOTORS_BODIES[$b], port_wants_cars($city))) . '</b> this week.</p>';

$hours = 72;
$now = time();
$rows = [];
foreach (port_board($city, $hours, $now) as $c) {
    $rows[$c['ship']][] = $c;
}
echo "<section class='board'><div class='head'><h4>The harbour board</h4><p>Three days, " . date('H:i', $now) . " on the left. Press a ship to see what she carries.</p></div><div class='hours' aria-hidden='true'>";
for ($t = $now - $now % 43200 + 43200 - (int)date('Z', $now) % 43200; $t < $now + $hours * 3600; $t += 43200) {
    if ($t > $now + 5400) {
        echo "<i style='left:" . round(100 * ($t - $now) / ($hours * 3600), 2) . "%'>" . date(date('G', $t) === '0' ? 'D' : 'H:i', $t) . '</i>';
    }
}
echo "</div><ul class='calls'>";
foreach ($rows as $s => $calls) {
    $first = $calls[0];
    $k = $known["{$s}.{$first['cycle']}"] ?? null;
    $is = $first['eta'] <= $now;
    $late = !$is && $first['eta'] > $first['due'] + 1800 && $first['eta'] < $now + 43200;
    $bars = '';
    foreach ($calls as $c) {
        $a = max(0, 100 * ($c['eta'] - $now) / ($hours * 3600));
        $z = min(100, 100 * ($c['leaves'] - $now) / ($hours * 3600));
        $bars .= "<i class='" . ($c['eta'] <= $now ? 'now' : '') . "' style='left:" . round($a, 2) . '%;width:' . round($z - $a, 2) . "%'></i>";
    }
    $when = $is ? "<b class='st in'>In</b> sails " . port_clock($first['leaves']) : ($late ? "<b class='st late'>Late</b> now " . port_clock($first['eta']) : "<b class='st'>Due</b> " . port_clock($first['eta'] < $now + 43200 ? $first['eta'] : $first['due']));
    $about = $k === null ? 'Paper not in yet' : ($k['shares'] > 0 ? "{$k['shares']} shares left in {$k['boxes']}" : 'Taken up in full');
    $body = "<span class='nm'>" . port_flag(MCC_PORT_SHIPS[$s][1], 24) . '<b>' . e(MCC_PORT_SHIPS[$s][0]) . '</b><small>for ' . e(port_name($first['next'])) . "</small></span><span class='tr' aria-hidden='true'>{$bars}</span><span class='wh'>{$when}<small>{$about}</small></span>";
    echo '<li' . ($is ? " class='is-in'" : '') . '>' . ($k === null ? "<div class='call'>{$body}</div>" : "<a class='call' href='port.php?ship={$k['id']}'>{$body}</a>");
    if ($k !== null && $k['state'] === 'due' && $city === $here && $boat !== null && in_array($boat['type'], MCC_PORT_PILOTS, true) && $k['pilot'] === 0 && $me['pilots'] === 0 && $k['eta'] < $now + MCC_PORT_PILOT[1] * 3600) {
        echo play_form('port.php', 'port', "<button class='ghost'>Bring her in for " . money_formatter(port_price($level, MCC_PORT_PILOT[0])) . '</button>', ['do' => 'pilot', 'call' => $k['id']], 'pilot', $token);
    }
    echo '</li>';
}
echo '</ul></section>';

foreach (port_wrecks($city) as $w) {
    echo "<section class='wreck'>" . ui_icon('alert', 22) . '<div><h4>A container off the ' . e(MCC_PORT_SHIPS[(int)$w['ship']][0]) . ' is on the bottom</h4><p>' . port_loads((int)$w['loads']) . ' still in it, nine fathoms down, until the sea has it at ' . port_clock((int)$w['until']) . '. Anybody can dive for it, at any hour.</p>';
    if ($city === $here && $me['jobs'] < MCC_PORT_JOBS_DAY) {
        [$bar, $cost] = port_job_cost('dive', $u);
        echo play_form('port.php', 'port', $bring('dive') . "<button id='dive'>Dive</button><small>{$cost} {$bar}" . ($boat === null ? ', and ' . money_formatter(port_price($level, MCC_PORT_SKIFF[0])) . ' to hire a skiff' : '') . '. The edge tonight is ' . array_sum(array_column(port_edge('dive', $userid, $here, $me, ['boat' => $boat]), 1)) . '.</small>', ['do' => 'dive', 'box' => $w['id']], 'dive-form', $token);
    }
    echo '</div></section>';
}

echo "<div class='under-board'><section class='talk'><h4>Talk on the quay</h4><ol>";
$talk = $db->all('SELECT `t`.*, `u`.`username` FROM `v4_port_talk` AS `t` LEFT JOIN `users` AS `u` ON `u`.`userid` = `t`.`userid` WHERE `t`.`city` = ? ORDER BY `t`.`id` DESC LIMIT 10', [$city]);
foreach ($talk as $t) {
    $who = (int)$t['crew'] > 0 ? "<i style='background:" . MCC_PORT_CREWS[(int)$t['crew']][2] . "' aria-hidden='true'></i><b>" . e(ucfirst(MCC_PORT_CREWS[(int)$t['crew']][0])) . '</b> ' : ($t['username'] !== null ? "<i class='you' aria-hidden='true'></i><a href='viewuser.php?u={$t['userid']}'>" . e($t['username']) . '</a> ' : "<i aria-hidden='true'></i>");
    echo "<li>{$who}<span>" . e($t['text']) . '</span> <small>' . notify_ago((int)$t['at']) . '</small></li>';
}
echo ($talk ? '' : "<li>Only the gulls.</li>") . "</ol></section><section class='how'><h4>How it goes</h4><ul><li><b>Six containers to a ship,</b> and everybody is looking at the same six. The paper says what is in them. A bit over half the time it is true.</li><li><b>Find out,</b> then act while she is in: buy a share and be paid when she lands, or go aboard at night and be paid when you dare.</li><li><b>What you lift goes in your shed.</b> The fence pays about half. A ship, a crew or your own boat pays more.</li><li><b>People notice.</b> A ship that has been robbed sets a watch, customs learn your habits, and the crews know whose box it was.</li></ul></section></div>";
$h->endpage();
