<?php
declare(strict_types=1);
/**
 * LMCodes: Your Club. The player's nightclub cut open, tonight as it goes, and other people's to visit (club.php?u=ID).
 * The rules are in engine/mods/Club.php and ClubNight.php, the drawing in ClubArt.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom();
$whose = in_int('u', $userid, $_GET);
$mine = $whose === $userid;
$level = (int)$ir['level'];
$said = '';
$night = null;                     // a night that has just ended, to be told in full
$cash = fn (float $tenths): string => money_formatter(club_money($level, $tenths));
if (isset($_POST['verf'])) {
    $do = in_choice('do', ['found', 'plan', 'open', 'decide', 'leave', 'answer', 'fit', 'better', 'bigger', 'move', 'sign', 'book', 'hire', 'fire', 'cases', 'load', 'goods', 'till', 'dark', 'cool', 'strike', 'visit', 'unnote'], '', $_POST);
    $kind = in_str('kind', 10, '', $_POST);
    $sign = [];
    foreach (['style', 'colour', 'frame', 'motif', 'dead'] as $k) {
        $sign[$k] = in_str($k, 10, '', $_POST);
    }
    $plan = [];
    foreach (['theme', 'door', 'price', 'pour', 'treat', 'orders'] as $k) {
        if (isset($_POST[$k]) && is_string($_POST[$k])) {
            $plan[$k] = $_POST[$k];
        }
    }
    $r = null;
    if (!verify_csrf_code('club', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'visit') {
        $turn = in_str('turn', 6, '', $_POST);
        $r = club_visit($userid, $whose, $turn, in_str('note', MCC_CLUB_NOTE, '', $_POST));
        if (is_array($r)) {
            $said = $r['ok'] ? play_outcome('win', ['dance' => 'You danced', 'sing' => 'They let you finish', 'round' => 'Everybody has one of yours'][$turn], ['dance' => 'Your feet hurt, and nothing else does.', 'sing' => 'Somebody asked if you do weddings.', 'round' => 'They have asked how you spell it.'][$turn] . " Will +{$r['will']}. The house has a better night for it.", ['money' => $r['money']])
                : play_outcome('lose', 'You were helped down', 'It was the second verse. Nobody holds it against you, except the piano.');
        }
    } elseif ($do === '') {
        $said = play_outcome('info', 'Nothing done', 'Nobody here does that.');
    } elseif (!$mine) {
        $said = play_outcome('info', 'Nothing done', 'It is not your club.');
    } elseif ($do === 'found') {
        $r = club_open($userid, in_str('name', 60, '', $_POST), $sign);
        $said = is_array($r) ? play_outcome('win', e($r['name']) . ' has its lights', 'Old Fitch came with the building. He has swept a stage, and found eight cases under it.', ['money' => $r['money']]) : '';
    } elseif ($do === 'plan') {
        $r = club_plan($userid, $plan);
        $said = is_array($r) ? play_outcome('info', 'Written on the board', 'That is how it will be done until you say otherwise.') : '';
    } elseif ($do === 'open') {
        $r = club_plan($userid, $plan);
        $r = is_array($r) ? club_doors($userid) : $r;
        $said = is_array($r) ? play_outcome('win', 'The doors are open', 'It is up to you now, and to them.') : '';
    } elseif ($do === 'decide') {
        $r = club_decide($userid, in_int('step', -1, $_POST), in_choice('way', ['a', 'b', 'c'], '', $_POST));
        if (is_array($r)) {
            $said = play_outcome($r['ok'] ? 'win' : 'lose', $r['label'], $r['text']);
            $night = $r['night'] ?? null;
        }
    } elseif ($do === 'leave') {
        $r = club_leave($userid);
        $night = is_array($r) ? $r['night'] : null;
    } elseif ($do === 'answer') {
        $r = club_answer($userid, in_choice('way', ['a', 'b', 'c'], '', $_POST));
        $said = is_array($r) ? play_outcome('info', $r['label'], 'It is in hand. You will know on the night if it was enough.') : '';
    } elseif ($do === 'fit') {
        $r = club_fit($userid, $kind, in_int('room', 0, $_POST));
        $said = is_array($r) ? play_outcome('win', MCC_CLUB_ROOMS[$kind]['name'] . ($r['new'] ? ': built' : ': moved'), $r['out'] !== '' ? MCC_CLUB_ROOMS[$r['out']]['name'] . ' is under sheets in the yard, whole. Give it a room when you have one.' : 'The dust will settle by tonight.', ['money' => $r['money']]) : '';
    } elseif ($do === 'better') {
        $r = club_better($userid, $kind, in_int('from', 0, $_POST));
        $said = is_array($r) ? play_outcome('win', MCC_CLUB_ROOMS[$kind]['name'] . ": level {$r['level']}", '', ['money' => $r['money']]) : '';
    } elseif ($do === 'bigger') {
        $r = club_bigger($userid, in_int('from', 0, $_POST));
        $said = is_array($r) ? play_outcome('win', $r['name'], 'Two more rooms, and a longer queue to fill them.', ['money' => $r['money']]) : '';
    } elseif ($do === 'move') {
        $r = club_move($userid);
        $said = is_array($r) ? play_outcome('win', 'A new address', 'Four carts, a piano, and Fitch on top of the piano.', ['money' => $r['money']]) : '';
    } elseif ($do === 'sign') {
        $r = club_resign($userid, in_str('name', 60, '', $_POST), $sign);
        $said = is_array($r) ? play_outcome('win', 'The sign is up', 'It hums. He says that it will stop.', ['money' => $r['money']]) : '';
    } elseif ($do === 'book') {
        $r = club_book($userid, $kind);
        $said = is_array($r) ? play_outcome('info', $kind === '' ? 'Nobody is booked' : e(club_cast()['acts'][$kind]['name']) . ': booked', $kind === '' ? 'There is always the gramophone.' : 'They will be there every night until you say otherwise, or until they have somewhere better to be.') : '';
    } elseif ($do === 'hire') {
        $r = club_hire($userid, $kind);
        $said = is_array($r) ? play_outcome('win', e($r['name']) . ' works for you', 'Starts tonight.', ['money' => $r['money']]) : '';
    } elseif ($do === 'fire') {
        $r = club_fire($userid, $kind);
        $said = is_array($r) ? play_outcome('info', e($r['name']) . ' has gone', 'Fitch has picked up the apron, and is looking at it.') : '';
    } elseif ($do === 'cases') {
        $r = club_buy_cases($userid, in_int('n', 0, $_POST));
        $said = is_array($r) ? play_outcome('win', $r['n'] . ($r['n'] === 1 ? ' case' : ' cases') . ' down the hatch', '', ['money' => $r['money']]) : '';
    } elseif ($do === 'load') {
        $r = club_bring_load($userid, in_int('barrel', 0, $_POST));
        $said = is_array($r) ? play_outcome('win', $r['label'] . ', grade ' . $r['grade'], MCC_CLUB_LOAD . ' cases of your own, in through the yard.') : '';
    } elseif ($do === 'goods') {
        $r = club_bring_goods($userid, $kind, in_int('n', 0, $_POST));
        $said = is_array($r) ? play_outcome('win', MCC_CLUB_TREATS[$kind]['name'] . ': ' . $r['n'] . ' in the cellar', 'Choose it on the plan, and it goes round on trays.') : '';
    } elseif ($do === 'till') {
        $in = in_choice('way', ['in', 'out'], 'out', $_POST) === 'in';
        $r = club_till($userid, in_int('amount', 0, $_POST), $in);
        $said = is_array($r) ? play_outcome('win', $in ? 'In the till' : 'In your pocket', '', ['money' => $r['money']]) : '';
    } elseif ($do === 'dark') {
        $r = club_dark($userid, in_choice('way', ['on', 'off'], 'on', $_POST) === 'off');
        $said = is_array($r) ? play_outcome('info', $r['dark'] ? 'Lamps off' : 'Lamps on', $r['dark'] ? 'It costs nothing, and nobody forgets the name.' : 'The bulb over the door was glad to be asked.') : '';
    } elseif ($do === 'cool') {
        $r = club_cool($userid);
        $said = is_array($r) ? play_outcome('win', 'Through the books', "The good set, for once. {$r['off']} off your heat.", ['money' => $r['money']]) : '';
    } elseif ($do === 'strike') {
        $r = club_strike($userid, $kind);
        $said = is_array($r) ? play_outcome($r['ok'] ? 'win' : 'lose', MCC_CLUB_STRIKES[$kind]['name'], $r['text'], ['money' => $r['money']]) : '';
    } elseif ($do === 'unnote') {
        $said = club_unnote($userid, in_int('line', 0, $_POST)) ? play_outcome('info', 'Off the wall', 'There is a paler patch where it was.') : play_outcome('info', 'Nothing done', 'That line is not on your wall.');
    }
    if (is_string($r)) {
        $said = play_outcome('info', 'Nothing done', e($r));
    }
    // the figures at the side of the page were drawn before this happened
    echo "<span hidden data-live-now='" . e((string)json_encode(array_diff_key((array)api_live($userid), ['notifications' => 1]))) . "'></span>";
}

$now = time();
$day = date('Y-m-d', $now);
$tk = request_csrf_code('club');
$tab = in_choice('p', ['house', 'acts', 'staff', 'chart', 'book'], '', $_GET);
$to = $mine ? 'club.php' . ($tab !== '' ? '?p=' . $tab : '') : 'club.php?u=' . $whose;
$form = fn (string $do, string $inner, array $more = [], string $class = ''): string => play_form($to, 'club', $inner, ['do' => $do] + $more, $class, $tk);
if ($whose > 0) {
    club_settle($whose, $now);
}
$c = club_of($whose);

/** The parts of the sign, to choose from. The drawing above them follows as they are changed. */
$designer = function (string $name, array $sign, string $press) use ($now): string {
    $o = "<div class='designer'>" . club_sign($name, $sign, true) . "<div class='sign-name'><label for='club-name'>Name</label><input id='club-name' name='name' value='" . e($name) . "' maxlength='" . MCC_CLUB_NAME[1] . "' required autocomplete='off' data-sign='name' /></div>";
    foreach (['style' => 'Letters', 'colour' => 'Colour', 'frame' => 'Frame', 'motif' => 'Picture'] as $what => $title) {
        $o .= "<fieldset class='chips'><legend>{$title}</legend>";
        foreach (MCC_CLUB_SIGNS[$what] as $k => $word) {
            $o .= "<label><input type='radio' name='{$what}' value='{$k}' data-sign='{$what}'" . ((string)($sign[$what] ?? array_key_first(MCC_CLUB_SIGNS[$what])) === (string)$k ? ' checked' : '') . ' /><span>' . ($what === 'colour' ? "<i style='background:{$k}'></i>" : '') . "{$word}</span></label>";
        }
        $o .= '</fieldset>';
    }
    return $o . "<div class='sign-dead'><label for='club-dead'>The letter that does not light, counted from the left. 0 if they all do</label><input id='club-dead' type='number' name='dead' min='0' max='" . MCC_CLUB_NAME[1] . "' value='" . (int)($sign['dead'] ?? 0) . "' inputmode='numeric' data-sign='dead' /></div>{$press}</div>";
};

/** The chart of a city's week. */
$chart_html = function (int $city) use ($now, $userid): string {
    $o = "<table class='table chart'><thead><tr><th>#</th><th>House</th><th class='n'>Points</th></tr></thead><tbody>";
    foreach (club_chart($city, turf_week($now), $now) as $i => $r) {
        $o .= '<tr' . ($r['userid'] === $userid ? " class='me'" : '') . '><td>' . ($i + 1) . '</td><td>' . ($r['userid'] > 0 ? "<a href='club.php?u={$r['userid']}'>" . e($r['name']) . '</a><small>' . e($r['username']) . ($r['userid'] === $userid ? ', that is you' : '') . '</small>' : e($r['name']) . ($r['username'] !== '' ? '<small>' . e($r['username']) . '</small>' : '')) . "</td><td class='n'>{$r['points']}</td></tr>";
    }
    return $o . '</tbody></table>';
};

// ---- nobody there, or no club yet
if ($c === null && !$mine) {
    page_stop('No such club', 'There is a door, and it is painted on.', 'lamp', 'club.php', 'Your club');
}
if ($c === null) {
    $price = MCC_CLUB_TIERS[1]['price'];
    $here = (int)$ir['location'];
    echo "<h3>A Club of Your Own</h3>{$said}<div class='bleed'>" . club_empty_art() . "</div><div class='two'><section><h4>What it is</h4>
<p>A bar, a stage and a bad smell, in " . e(city_name($here)) . ". You put up the name. You choose who plays, who stands at the door and what is in the glasses. Every night is a small story with you in the middle of it, and some of them pay.</p>
<ul class='plain'><li><b>One night a day.</b> Open the doors when you like, and decide three things. On the nights that you are not here, whoever is host will manage, up to " . MCC_CLUB_AWAY . " in a row.</li><li><b>The city changes its mind.</b> What it wanted last night it is sick of tonight.</li><li><b>Make somebody famous.</b> The band that nobody has heard of remembers who heard it first.</li><li><b>Mind Cosima Thrale.</b> She has The Second Wife, across town, and does not care for company.</li></ul></section><section>";
    if ($level < MCC_CLUB_LEVEL) {
        echo '<h4>Not yet</h4><p>Nobody will let you a building with a licence before level ' . MCC_CLUB_LEVEL . ". You are level {$level}. Go and be somebody in somebody else's.</p>";
    } else {
        echo '<h4>Put your name up</h4>' . $form('found', $designer('The Blue Hour', ['style' => 'tube', 'colour' => '#6DB9F2', 'motif' => 'moon'], "<button class='big'>Take the keys, " . money_formatter($price) . '</button><small>It will be in ' . e(city_name($here)) . ', where you are now. Moving it later costs money and some of its name.</small>'));
    }
    echo '</section></div><h4>Clubs in ' . e(city_name($here)) . ' this week</h4><p class=\'quiet\'>Points are a house\'s five best nights since Monday. Go in, and be seen.</p>' . $chart_html($here);
    $h->endpage();
    exit;
}

// ---- the building, which is on most of the pages
$rooms = club_rooms($whose, $c['tier']);
$fx = club_effects($rooms);
$tier = MCC_CLUB_TIERS[$c['tier']];
$tonight = club_tonight($whose, $day);
$open = ($tonight['state'] ?? '') === 'open';
$acts = club_acts($userid, $now);
$booked = $open ? ($acts[$tonight['d']['act']] ?? null) : ($acts[$c['act']] ?? null);
$staff = ['door' => club_staff($c, 'door'), 'bar' => club_staff($c, 'bar'), 'host' => club_staff($c, 'host')];
$full = $open ? min(1.0, club_fill_of($tonight['d']['start'] + ($tonight['d']['eff']['b'] ?? 0))) : 0.0;
$look = ['level' => 1, 'full' => $full, 'open' => $open, 'act' => $booked, 'cat' => (bool)$c['cat'], 'bar' => ord($c['staff']['bar'] ?? 'f'), 'door' => ord($c['staff']['door'] ?? 'f'), 'stock' => club_stock_count($c), 'seed' => $whose];
$in = array_flip(array_filter(array_map(fn (array $r): int => $r['room'], $rooms)));
/** The house with its front off, a floor at a time from the top. $under gives what is said below each room. */
$house = function (?callable $under = null) use ($c, $rooms, $tier, $look, $in): string {
    $o = "<div class='house" . ($c['dark'] ? ' dark' : '') . "'><div class='facade'>" . club_sign($c['name'], $c['sign'], false, !$c['dark']) . '</div>';
    for ($r = $tier['rooms'] - 1; $r > 0; $r -= 2) {
        $o .= $r === 1 ? club_street_art($look) : '';
        $o .= "<div class='floor'>";
        foreach ([$r, $r + 1] as $n) {
            $k = $in[$n] ?? '';
            $o .= "<div class='room" . ($k === '' ? ' none' : '') . "'><div class='view'>" . club_room_art($k, ['level' => $rooms[$k]['level'] ?? 1, 'seed' => $look['seed'] + $n] + $look) . "<span class='where'>" . ($k === '' ? 'Empty' : MCC_CLUB_ROOMS[$k]['name']) . '</span></div>' . ($under === null ? '' : $under($n, $k)) . '</div>';
        }
        $o .= '</div>';
    }
    return $o . '</div>';
};
/** The people who came by, and what they wrote. */
$wall = function (int $limit) use ($whose, $mine, $form): string {
    $o = '';
    foreach (club_guests($whose, $limit) as $g) {
        $did = ['dance' => 'danced', 'sing' => 'sang', 'booed' => 'sang, briefly', 'round' => 'stood a round'][$g['turn']] ?? 'looked in';
        $o .= "<li><a class='face-link' href='viewuser.php?u={$g['visitor']}'>" . art_face_img((int)$g['visitor'], 44) . "</a><div><b><a href='viewuser.php?u={$g['visitor']}'>" . e($g['username']) . "</a></b> <small>{$did}, " . date('j M', (int)$g['at']) . '</small>' . ($g['note'] !== '' ? '<q>' . e($g['note']) . '</q>' : '') . '</div>'
            . ($mine && $g['note'] !== '' ? $form('unnote', "<button class='ghost' aria-label='Take down the line by " . e($g['username']) . "'>Take down</button>", ['line' => (int)$g['id']]) : '') . '</li>';
    }
    return $o === '' ? '' : "<ul class='wall'>{$o}</ul>";
};
$where = e(city_name($c['city']));

// ---- somebody else's
if (!$mine) {
    $owner = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$whose], '');
    $been = $db->row('SELECT `turn` FROM `v4_club_guests` WHERE `club` = ? AND `visitor` = ? AND `day` = ?', [$whose, $userid, $day]);
    echo '<h3>' . e($c['name']) . "</h3>{$said}<p class='quiet lead'><a href='viewuser.php?u={$whose}'>" . e($owner) . "</a>&rsquo;s place in {$where}. " . club_standing($c['standing']) . '. ' . ($booked !== null ? e($booked['name']) . ' ' . ($open ? 'is on now' : 'plays here') . '.' : 'There is a gramophone.') . "</p><div class='two wide-left'><section>" . $house() . "</section><section><h4>Go in</h4>";
    if ($c['dark']) {
        echo '<p>The lamps are off. Somebody has left the key under the mat, and somebody else has taken it.</p>';
    } elseif ((int)$ir['location'] !== $c['city']) {
        echo "<p>It is in {$where}, and you are not. <a href='monorail.php'>Travel</a></p>";
    } elseif ($been !== null) {
        echo '<p>You have had your turn here today. They will be glad to see you tomorrow.</p>';
    } else {
        $o = "<fieldset class='pick-list'><legend>What will you do?</legend>";
        foreach (MCC_CLUB_TURNS as $k => $t) {
            $o .= "<label class='pick'><input type='radio' name='turn' value='{$k}'" . ($k === 'dance' ? ' checked' : '') . " /><span><b>{$t['name']}" . ($t['cost'] > 0 ? ', ' . $cash($t['cost']) : '') . "</b><small>{$t['line']}. Will +{$t['will']}%</small></span></label>";
        }
        echo $form('visit', $o . "</fieldset><label for='note'>Leave a line on the wall, if you like</label><input id='note' name='note' maxlength='" . MCC_CLUB_NOTE . "' autocomplete='off' /><button class='big'>Go in</button><small>Once a day here, and in " . MCC_CLUB_VISITS . ' clubs a day. It gives the house a better night. None of your money goes to the owner.</small>', [], 'visit');
    }
    $seen = $wall(12);
    echo ($c['review'] !== '' ? "<h4>In the paper</h4><blockquote class='review'>" . e($c['review']) . '</blockquote>' : '') . '<h4>Seen here</h4>' . ($seen ?: "<p class='quiet'>Nobody has been seen here. That may be why they come.</p>") . '</section></div>';
    $h->endpage();
    exit;
}

// ---- your own
$plan = $c['plan'];
$fee = $booked === null ? 0 : club_fee($booked);
$bills = ['fee' => $fee, 'wages' => array_sum(array_column($staff, 'wage')), 'rent' => $tier['rent']];
$have = club_stock_count($c);

/** What a decision did, in a few words. */
$effects = function (array $e) use ($cash): string {
    $o = [];
    ($e['b'] ?? 0) !== 0 && $o[] = 'the room ' . ($e['b'] > 0 ? '+' : '&minus;') . abs($e['b']);
    ($e['n'] ?? 0) !== 0 && $o[] = 'your name ' . ($e['n'] > 0 ? '+' : '&minus;') . abs($e['n']);
    ($e['m'] ?? 0) !== 0 && $o[] = ($e['m'] > 0 ? '+' : '&minus;') . $cash(abs($e['m']));
    ($e['c'] ?? 0) !== 0 && $o[] = 'the crowd ' . ($e['c'] > 0 ? '+' : '&minus;') . abs($e['c']) . '%';
    ($e['s'] ?? 0) < 0 && $o[] = -$e['s'] . ($e['s'] === -1 ? ' case gone' : ' cases gone');
    ($e['h'] ?? 0) !== 0 && $o[] = 'heat ' . ($e['h'] > 0 ? '+' : '&minus;') . abs($e['h']);
    isset($e['lead']) && $o[] = 'a tip';
    isset($e['trust']) && $o[] = 'a friend';
    return implode(', ', $o);
};
/** The decisions so far, as they were made. */
$log = function (array $d) use ($effects): string {
    $o = '';
    foreach ($d['log'] as [$id, $way, $ok, $e]) {
        $card = club_cards()[$id];
        $w = $card['ways'][$way];
        $did = $effects($e);
        $o .= '<li><p>' . club_words($card['text'], $d) . '</p>' . ($w['label'] !== '' ? "<p class='chose'>" . ui_icon($ok ? 'check' : 'alert', 16) . "<span><b>" . e($w['label']) . '.</b> ' : "<p class='chose'>" . ui_icon($ok ? 'check' : 'alert', 16) . '<span>')
            . ($w[$ok ? 'good' : 'bad'] !== '' ? club_words($w[$ok ? 'good' : 'bad'], $d) : ($ok ? 'It came to nothing.' : 'You had done nothing about it, and it showed.')) . ($did !== '' ? " <small>{$did}</small>" : '') . '</span></p></li>';
    }
    return $o === '' ? '' : "<ol class='log'>{$o}</ol>";
};
/** A finished night: how it is remembered, what made it so, and the sums. */
$told = function (array $n, bool $whole) use ($log): string {
    $d = $n['d'];
    $s = $d['sum'];
    $made = '';
    $parts = $d['parts'];
    $b = $d['eff']['b'] ?? 0;
    $b !== 0 && $parts[] = ['What was decided', $b];
    usort($parts, fn (array $x, array $y): int => abs($y[1]) <=> abs($x[1]));
    foreach ($parts as [$why, $p]) {
        $made .= "<li><span>" . e($why) . "</span><b class='" . ($p < 0 ? 'down' : 'up') . "'>" . ($p < 0 ? '&minus;' : '+') . abs($p) . '</b></li>';
    }
    $row = fn (string $what, int $m): string => $m === 0 ? '' : "<tr><td>{$what}</td><td class='n'>" . ($m < 0 ? '&minus;' : '') . money_formatter(abs($m)) . '</td></tr>';
    $more = [];
    $s['standing'] !== 0 && $more[] = 'Your name ' . ($s['standing'] > 0 ? 'is up ' : 'is down ') . abs($s['standing']);
    $d['act'] !== '' && $s['fame'] !== 0 && $more[] = e(club_cast()['acts'][$d['act']]['name']) . ($s['fame'] > 0 ? ' is better known, by ' : ' has lost some fame, by ') . abs($s['fame']);
    $s['lost'] > 0 && $more[] = $s['lost'] . ($s['lost'] === 1 ? ' case' : ' cases') . ' went missing';
    $s['heat'] !== 0 && $more[] = 'Heat ' . ($s['heat'] > 0 ? '+' : '&minus;') . abs($s['heat']);
    foreach ($d['did'] as $x) {
        $x[0] === 'lead' && $more[] = 'You heard something: ' . e($x[2] ?? '');
    }
    $lines = implode('', array_map(fn (string $t): string => '<p>' . e($t) . '</p>', $d['tale']['lines']));
    $sums = "<table class='sums'><caption class='sr'>The money</caption>" . $row('At the door', $s['tickets']) . $row('Over the bar', $s['bar']) . $row('Other', $s['extra']) . $row('Bottles fetched in a hurry', -$s['hurry']) . $row('Paid before the doors opened', -$s['paid']) . "<tr class='total'><td>The night</td><td class='n'>" . ($n['net'] < 0 ? '&minus;' : '') . money_formatter(abs($n['net'])) . '</td></tr></table>';
    $rest = "<div class='why'><div><h5>What made it {$n['buzz']}</h5><ul class='made'>{$made}</ul></div><div><h5>The drawer</h5>{$sums}<p class='quiet'>{$s['cases']}" . ($s['cases'] === 1 ? ' case' : ' cases') . " drunk" . ($s['own'] > 0 ? ", {$s['own']} of them yours" : '') . '.' . ($more ? ' ' . implode('. ', $more) . '.' : '') . '</p></div></div>';
    return "<div class='told'><div class='score'><b>{$n['buzz']}</b><span>out of 100<br />{$n['guests']} guests</span></div><div><h4>" . e($d['tale']['title']) . "</h4>{$lines}</div></div>" . ($whole ? $log($d) . $rest : "<details><summary>All of it</summary>" . $log($d) . $rest . '</details>');
};

$tabs = ['' => 'Tonight', 'house' => 'The building', 'acts' => 'Acts', 'staff' => 'Staff and cellar', 'chart' => 'The chart', 'book' => 'The book'];
echo '<h3>' . e($c['name']) . "</h3><nav class='tabs' aria-label='Your club'>";
foreach ($tabs as $k => $name) {
    echo "<a href='club.php" . ($k === '' ? '' : "?p={$k}") . "'" . ($k === $tab ? " class='on' aria-current='page'" : '') . ">{$name}</a>";
}
echo "</nav>{$said}<dl class='facts'><div><dt>" . e(strtolower(club_standing($c['standing']))) . "</dt><dd>{$c['standing']}<small> name</small></dd></div><div><dt>in the till</dt><dd>" . money_formatter($c['till']) . "</dd></div><div><dt>in the cellar</dt><dd>{$have}<small> of {$fx['hold']}</small></dd></div><div><dt>address</dt><dd>{$where}</dd></div></dl>";

if ($tab === '') {
    $mood = club_mood($c['city'], $day);
    echo "<div class='two tonight'><section class='doing'>";
    if ($night !== null) {
        echo $told($night, true);
    } elseif ($open) {
        $d = $tonight['d'];
        $step = $tonight['step'];
        $card = club_cards()[$d['deck'][$step]];
        $left = $tonight['next_at'] - $now;
        $names = ['At the door', 'The show', 'The small hours'];
        echo "<h4>{$names[$step]}</h4>";
        if ($left > 0) {
            echo "<p>" . ($booked === null ? "The gramophone is on" : e($booked['name']) . (str_starts_with($booked['name'], "The ") ? " are on" : " is on")) . ", the bar is three deep and nobody needs you. The small hours are where things happen, and they are " . city_clock($left, true) . ' away.</p>' . $form('leave', "<button class='ghost'>Go home, and leave it to " . e($staff['host']['name']) . '</button>');
        } else {
            $o = '';
            foreach ($card['ways'] as $k => $w) {
                $p = club_odds(['here' => (int)$ir['location'] === $c['city']] + $d, $d['deck'][$step], $k);
                $lean = match ($w['lean']) { 'door', 'bar', 'host' => 'up to ' . e($staff[$w['lean']]['name']), 'act' => $d['act'] === '' ? 'up to the gramophone' : 'up to ' . e(club_cast()['acts'][$d['act']]['name']), 'nerve' => 'up to your nerve', 'charm' => 'up to your name', default => '' };
                $good = $effects($w['win']);
                $bad = $effects($w['lose']);
                $o .= "<button class='way' name='way' value='{$k}'><b>" . club_words($w['label'], $d) . '</b><span>' . ($p >= 100 ? 'Certain' : "{$p}%" . ($lean !== '' ? ", {$lean}" : '')) . ($w['cost'] > 0 ? ', costs ' . $cash($w['cost']) : '') . '</span><small>' . ($p >= 100 ? ucfirst($good ?: 'No harm in it') : 'If it works: ' . ($good ?: 'no harm') . '. If not: ' . ($bad ?: 'nothing')) . '.</small></button>';
            }
            echo "<p class='story'>" . club_words($card['text'], $d) . '</p>' . $form('decide', $o, ['step' => $step], 'ways') . $form('leave', "<button class='ghost'>Go home, and leave the rest to " . e($staff['host']['name']) . '</button>', [], 'go-home');
        }
        echo $d['log'] ? '<h4>So far</h4>' . $log($d) : '';
    } elseif ($tonight !== null) {
        echo $told($tonight, true);
    } elseif ($c['dark']) {
        echo '<h4>The lamps are off</h4><p>It costs nothing, and nobody forgets the name.</p>' . $form('dark', "<button class='big' name='way' value='on'>Put them on</button>");
    } else {
        echo "<h4>Tonight in {$where}</h4><p class='story'>{$mood['says']} {$mood['and']}</p>" . ($staff['host']['skill'] >= 2 ? '<p class=\'plainly\'>' . e($staff['host']['name']) . " puts it plainly. &ldquo;{$mood['plain']}&rdquo;</p>" : "<p class='quiet'>A better host would tell you what that means.</p>");
    }
    if ($c['plot'] && !$open) {
        $card = club_cards()[$c['plot']['id']];
        $pd = ['here' => (int)$ir['location'] === $c['city'], 'act' => $c['act'], 'bond' => $booked['bond'] ?? 0, 'staff' => $c['staff'], 'who' => $c['plot']['who'], 'star' => '', 'standing' => $c['standing'], 'plan' => $plan, 'fx' => $fx, 'nerve' => streets_skill((float)$ir['strength'], $level), 'club' => $c['name'], 'city' => city_name($c['city']), 'drink' => 'house gin'];
        echo "<div class='whisper'><h4>A word about " . MCC_CLUB_RIVAL['name'] . '</h4><p>' . club_words($card['text'], $pd) . '</p>';
        if ($c['plot']['way'] !== '') {
            echo '<p><b>' . club_words($card['ways'][$c['plot']['way']]['label'], $pd) . '.</b> It is in hand. You will know on ' . date('l', (int)strtotime($c['plot']['due'])) . '.</p>';
        } else {
            $o = '';
            foreach ($card['ways'] as $k => $w) {
                $p = club_odds($pd, $c['plot']['id'], $k);
                $o .= $k === 'z' ? '' : "<button class='way' name='way' value='{$k}'><b>" . club_words($w['label'], $pd) . '</b><span>' . ($p >= 100 ? 'Certain' : "{$p}%") . ($w['cost'] > 0 ? ', costs ' . $cash($w['cost']) : '') . '</span></button>';
            }
            echo $form('answer', $o, [], 'ways') . '<p class=\'quiet\'>It is meant for ' . date('l', (int)strtotime($c['plot']['due'])) . '. If you do nothing, it may come to nothing.</p>';
        }
        echo '</div>';
    }
    if (!$open && !$c['dark']) {
        $radio = function (string $name, array $list, string $is, callable $say) : string {
            $o = '';
            foreach ($list as $k => $x) {
                $o .= "<label class='pick'><input type='radio' name='{$name}' value='{$k}'" . ((string)$k === $is ? ' checked' : '') . ' /><span>' . $say($x, (string)$k) . '</span></label>';
            }
            return $o;
        };
        $stale = array_count_values(array_slice($c['recent']['themes'] ?? [], 0, 4));
        $o = "<fieldset class='pick-list themes'><legend>The theme</legend>" . $radio('theme', MCC_CLUB_THEMES, $plan['theme'], fn (array $t, string $k): string => "<b>{$t['name']}</b><small>{$t['line']}" . ($t['tags'] ? ' <i>' . ucfirst(implode(', ', $t['tags'])) . '.</i>' : '') . ($k !== '' && isset($stale[$k]) ? ' <em>Done lately</em>' : '') . '</small>') . '</fieldset>'
            . "<fieldset class='pick-list'><legend>The door</legend>" . $radio('door', MCC_CLUB_DOORS, $plan['door'], fn (array $t): string => "<b>{$t['name']}</b><small>{$t['line']}</small>") . '</fieldset>'
            . "<fieldset class='pick-list four'><legend>The price</legend>" . $radio('price', MCC_CLUB_PRICES, $plan['price'], fn (array $t): string => "<b>{$t['name']}</b><small>" . ($t['ticket'] > 0 ? $cash($t['ticket'] / 10) . ' for ten' : 'They will drink the difference') . '</small>') . '</fieldset>';
        $own = array_sum(array_column($c['stock']['own'], 'n'));
        $o .= "<fieldset class='pick-list'><legend>The glasses</legend>" . $radio('pour', MCC_CLUB_POURS, $plan['pour'], fn (array $t, string $k): string => "<b>{$t['name']}</b><small>" . ($k === 'rail' ? "{$c['stock']['rail']} cases" : ($own > 0 ? "{$own} cases of " . e($c['stock']['own'][0]['l']) : 'None in the cellar')) . "</small>") . '</fieldset>';
        if ($c['stock']['fine']) {
            $o .= "<fieldset class='pick-list'><legend>On trays</legend>" . $radio('treat', ['' => null] + array_intersect_key(MCC_CLUB_TREATS, $c['stock']['fine']), $plan['treat'], fn (?array $t, string $k): string => $t === null ? '<b>Nothing</b>' : "<b>{$t['name']}</b><small>{$c['stock']['fine'][$k]} left</small>") . '</fieldset>';
        }
        $o .= "<fieldset class='pick-list'><legend>When you are not here, " . e($staff['host']['name']) . ' should be</legend>' . $radio('orders', ['careful' => ['Careful', 'Whatever is likeliest to work'], 'bold' => ['Bold', 'Whatever would make the best story']], $plan['orders'], fn (array $t): string => "<b>{$t[0]}</b><small>{$t[1]}</small>") . '</fieldset>';
        $cost = array_sum($bills);
        $why = $booked === null ? null : club_act_no($booked, $c, $day);
        $need = (int)ceil(($tier['holds'] + $fx['cap']) * 0.75 / MCC_CLUB_GUESTS_A_CASE);
        echo ($tonight === null ? '<h4>The plan</h4>' : '<details><summary>The plan from tomorrow</summary>') . "<p>On the stage: " . ($booked === null ? '<b>nobody</b>, and a gramophone' : '<b>' . e($booked['name']) . '</b>' . ($why !== null ? ', but not tonight. ' . $why : ', for ' . $cash($fee))) . ". <a href='club.php?p=acts'>" . ($booked === null ? 'Book somebody' : 'Change') . "</a></p>"
            . $form($tonight === null ? 'open' : 'plan', $o . "<div class='press'>" . ($tonight === null ? "<button class='big'>Open the doors</button><button class='ghost' name='do' value='plan'>Only write it down</button>" : "<button class='ghost'>Write it down</button>") . '<small>A night costs ' . $cash($cost) . ' before anybody has bought a drink: ' . ($fee > 0 ? $cash($fee) . ' to the act, ' : '') . ($bills['wages'] > 0 ? $cash($bills['wages']) . ' in wages, ' : '') . $cash($bills['rent']) . " rent. It comes out of the till, and then out of your pocket. A good crowd drinks about {$need} cases; what is not in the cellar is fetched, a third dearer.</small></div>", [], 'plan') . ($tonight === null ? '' : '</details>');
    }
    echo '</section><section>' . $house();
    if ($c['lead_until'] > $now) {
        $lead = MCC_CLUB_LEADS[$c['lead']];
        echo "<div class='tip'><h4>{$lead['name']}</h4><p>" . e($c['lead_text']) . "</p><p class='quiet'>{$lead['says']}. Good for " . city_clock($c['lead_until'] - $now) . '. <a href=\'' . ['heist' => 'heist.php', 'crime' => 'criminal.php', 'mug' => 'usersonline.php'][$c['lead']] . '\'>Use it</a></p></div>';
    }
    $heat = heat_facts($userid);
    $wait = $c['cooled_at'] + MCC_CLUB_COOL_WAIT - $now;
    echo "<h4>The till</h4><p>" . money_formatter($c['till']) . '. The club pays its own way out of this when you are gone.</p>' . $form('till', "<label class='sr' for='amount'>Amount</label><input type='number' id='amount' name='amount' min='0' inputmode='numeric' placeholder='All of it' /><button class='ghost' name='way' value='out'>Take out</button><button class='ghost' name='way' value='in'>Put in</button>", [], 'till')
        . '<h4>The books</h4>' . ($fx['cool'] < 1 ? '<p class=\'quiet\'>With an office, the takings can go through the books once a day and take a little heat off you.</p>'
            : ($wait > 0 ? '<p>Done for today. Again in ' . city_clock($wait) . '.</p>' : '<p>Show the takings to the tax office, and look like somebody with a business. ' . MCC_CLUB_COOL[$fx['cool']] . ' off your heat' . ($heat['points'] < 1 ? ', if you had any' : '') . '.</p>' . $form('cool', "<button class='ghost'>Through the books, " . $cash(MCC_CLUB_COOL_COST) . '</button>')))
        . "<p class='quiet doors'>Down the alley: <a href='backroom.php'>the back room</a>, <a href='still.php'>your still</a>, <a href='business.php'>your companies</a>." . ($tonight === null && !$c['dark'] ? '' : '') . '</p>' . (!$c['dark'] && !$open ? $form('dark', "<button class='ghost' name='way' value='off'>Turn the lamps off for a while</button>") : '') . '</section></div>';
} elseif ($tab === 'house') {
    $all = array_diff_key(MCC_CLUB_ROOMS, array_filter($rooms, fn (array $r): bool => $r['room'] > 0));
    echo "<p class='lead'>{$tier['name']}: {$tier['rooms']} rooms, for " . ($tier['holds'] + $fx['cap']) . " people. Some rooms like to be side by side.</p>";
    if ($fx['pairs']) {
        echo "<ul class='pairs'>" . implode('', array_map(fn (array $p): string => '<li>' . ui_icon('check', 16) . ' <span><b>' . MCC_CLUB_ROOMS[$p[0]]['name'] . ' and ' . strtolower(MCC_CLUB_ROOMS[$p[1]]['name']) . ".</b> {$p[2]}.</span></li>", $fx['pairs'])) . '</ul>';
    }
    echo $house(function (int $n, string $k) use ($rooms, $c, $all, $form, $tier): string {
        if ($k === '') {
            $o = '';
            foreach ($all as $kind => $r) {
                $o .= club_fits($kind, $n, $c['tier']) === null ? "<option value='{$kind}'>{$r['name']}, " . (isset($rooms[$kind]) ? 'from the yard, free' : money_formatter(MCC_CLUB_ROOM_PRICE[1])) . '</option>' : '';
            }
            return "<div class='card'>" . ($o === '' ? '<p>Nothing that you have not built would go in here.</p>' : '<p>Bare boards. Somebody has left a ladder.</p>' . $form('fit', "<label class='sr' for='fit{$n}'>What to build here</label><select id='fit{$n}' name='kind'>{$o}</select><button>Build</button>", ['room' => $n], 'fit')) . '</div>';
        }
        $d = MCC_CLUB_ROOMS[$k];
        $l = $rooms[$k]['level'];
        $next = MCC_CLUB_ROOM_PRICE[$l + 1] ?? null;
        $to = '';
        for ($i = 1; $i <= $tier['rooms']; $i++) {
            $there = array_search($i, array_map(fn (array $r): int => $r['room'], $rooms), true);
            if ($i !== $n && club_fits($k, $i, $c['tier']) === null && ($there === false || club_fits($there, $n, $c['tier']) === null)) {
                $to .= "<option value='{$i}'>" . ($there === false ? 'The empty room, ' : 'Swap with the ' . strtolower(MCC_CLUB_ROOMS[$there]['name']) . ', ') . ($i <= 2 ? 'cellar' : 'floor ' . intdiv($i - 1, 2)) . ($i % 2 ? ' left' : ' right') . '</option>';
            }
        }
        return "<div class='card'><header><h5>{$d['name']}</h5><span class='lvl' role='img' aria-label='Level {$l} of 3'>" . str_repeat("<i class='on'></i>", $l) . str_repeat('<i></i>', 3 - $l) . "</span></header><p>{$d['line']}</p><p class='does'>{$d['does']}.</p>"
            . ($next === null ? "<p class='quiet'>As good as it gets.</p>" : ($l + 1 > $c['tier'] ? "<p class='quiet'>Better takes a bigger building.</p>" : $form('better', "<button class='ghost'>Level " . ($l + 1) . ', ' . money_formatter($next) . '</button>', ['kind' => $k, 'from' => $l])))
            . ($to !== '' ? '<details><summary>Move it</summary>' . $form('fit', "<label class='sr' for='to{$n}'>Where to</label><select id='to{$n}' name='room'>{$to}</select><button class='ghost'>Move</button>", ['kind' => $k], 'fit') . '</details>' : '') . '</div>';
    });
    $yard = array_filter($rooms, fn (array $r): bool => $r['room'] === 0);
    echo $yard ? '<p class=\'quiet\'>In the yard, under sheets: ' . implode(', ', array_map(fn (string $k): string => strtolower(MCC_CLUB_ROOMS[$k]['name']) . " (level {$rooms[$k]['level']})", array_keys($yard))) . '.</p>' : '';
    echo "<div class='two'><section><h4>The sign</h4>" . $form('sign', $designer($c['name'], $c['sign'], "<button class='ghost'>Have it made</button><small>" . $cash(4) . ' for a new sign, ' . $cash(20) . ' for a new name.</small>')) . '</section><section>';
    $big = MCC_CLUB_TIERS[$c['tier'] + 1] ?? null;
    if ($big !== null) {
        echo "<h4>{$big['name']}</h4><p>{$big['rooms']} rooms, for {$big['holds']} people and whoever else you make room for, and fittings up to level " . ($c['tier'] + 1) . '. The rent is ' . $cash($big['rent']) . ' a night.</p>' . ($c['standing'] < $big['standing'] ? "<p>The bank wants a better name behind it: {$big['standing']}. Yours is {$c['standing']}.</p>" : $form('bigger', '<button>Build it, ' . money_formatter($big['price']) . '</button>', ['from' => $c['tier']]));
    }
    echo '<h4>Another city</h4>' . ((int)$ir['location'] === $c['city'] ? '<p class=\'quiet\'>To move the club, go to the city that you want it in and come back to this page. It costs ' . $cash(MCC_CLUB_MOVE[0]) . ' and a quarter of its name.</p>' : '<p>You are in ' . e(city_name((int)$ir['location'])) . ". The carters can have it here by tonight. A quarter of its name will not make the journey.</p>" . $form('move', "<button class='ghost'>Move it here, " . $cash(MCC_CLUB_MOVE[0]) . '</button>'))
        . '<h4>What goes with what</h4><ul class=\'plain\'>' . implode('', array_map(fn (array $p): string => '<li><b>' . MCC_CLUB_ROOMS[$p[0]]['name'] . ' and ' . strtolower(MCC_CLUB_ROOMS[$p[1]]['name']) . ".</b> {$p[2]}.</li>", MCC_CLUB_PAIRS)) . '</ul></section></div>';
} elseif ($tab === 'acts') {
    $feel = fn (int $b): string => match (true) { $b >= 40 => 'Would walk here in the snow', $b >= 15 => 'Counts you as a friend', $b >= 5 => 'Likes the place', $b > -5 => 'No opinion of you yet', $b > -15 => 'Has said something about you', default => 'Will not set foot in the place' };
    $can = $not = [];
    foreach ($acts as $k => $a) {
        $why = club_act_no($a, $c, $day);
        $why === null ? $can[$k] = $a : $not[$k] = [$a, $why];
    }
    uasort($can, fn (array $a, array $b): int => ($b['key'] === $c['act']) <=> ($a['key'] === $c['act']) ?: $b['fame'] <=> $a['fame']);
    echo "<p class='lead'>These will play for you in {$where} now. Others come through every few days. Whoever you book, it is every night until you change it.</p><ul class='bills'>";
    foreach ($can as $k => $a) {
        $is = $c['act'] === $k;
        echo "<li" . ($is ? " class='booked'" : '') . '>' . club_bill($a) . "<div><h5>" . e($a['name']) . '</h5><p>' . e($a['line']) . "</p><p class='likes'>Likes a night to be " . implode(' or ', $a['likes']) . '.' . ($a['nights'] > 0 ? " Cannot bear {$a['hates']}." : '') . '</p>'
            . "<p class='fame'><b>" . club_stage_name($a['stage']) . "</b> <span>{$a['fame']}" . ($a['up'] !== 0 ? ', ' . ($a['up'] > 0 ? 'up ' : 'down ') . abs($a['up']) . ' this week' : '') . "</span><span class='bar' aria-hidden='true'><i style='--v:" . min(100, intdiv($a['fame'], 10)) . "%'></i></span></p><p class='quiet'>" . $feel($a['bond']) . ($a['made_by'] === $userid ? '. You were the making of them' : '') . '.</p>'
            . ($is ? $form('book', "<p class='now-on'>" . ui_icon('check', 18) . " Booked</p><button class='ghost'>Let them go</button>", ['kind' => ''], 'pair') : $form('book', "<button class='ghost'>Book for " . $cash(club_fee($a)) . ' a night</button>', ['kind' => $k])) . '</div></li>';
    }
    echo "</ul><h4>Elsewhere</h4><table class='table elsewhere'><thead><tr><th>Act</th><th>Known as</th><th>Why not</th></tr></thead><tbody>";
    foreach ($not as [$a, $why]) {
        echo '<tr><td>' . e($a['name']) . '</td><td>' . club_stage_name($a['stage']) . " <small>{$a['fame']}</small></td><td>" . e($why) . '</td></tr>';
    }
    echo "</tbody></table><p class='quiet'>A good night makes an act better known. At 600 they are a star and go on tour, and whoever did most for them hears about it.</p>";
} elseif ($tab === 'staff') {
    foreach (['door' => ['The door', 'Trouble outside, trouble inside'], 'bar' => ['The bar', 'What goes in the glasses, and what comes out in talk'], 'host' => ['The host', 'Reads the city, and runs the nights that you miss']] as $post => [$title, $what]) {
        $has = $c['staff'][$post] ?? '';
        echo "<section class='post'><header><h4>{$title}</h4><p>{$what}</p></header><ul>";
        foreach (array_unique([$has, ...club_for_hire($userid, $post)]) as $who) {
            if ($who === '') {
                echo '<li class=\'on\'>' . club_portrait('fitch') . "<div><h5>Old Fitch</h5><p>Came with the building. Does it for nothing, and it shows.</p></div><p class='now-on'>" . ui_icon('check', 18) . ' For now</p></li>';
                continue;
            }
            $s = club_cast()['staff'][$who];
            $is = $who === $has;
            $loyal = (int)($c['loyal'][$who] ?? 0);
            $quirk = MCC_CLUB_QUIRKS[$s['quirk']];
            echo '<li' . ($is ? " class='on'" : '') . '>' . club_portrait($who) . '<div><h5>' . e($s['name']) . " <span class='lvl' role='img' aria-label='Skill {$s['skill']} of 3'>" . str_repeat("<i class='on'></i>", $s['skill']) . str_repeat('<i></i>', 3 - $s['skill']) . '</span></h5><p>' . e($s['line']) . '</p>' . ($quirk !== '' ? "<p class='quiet'>{$quirk}.</p>" : '')
                . ($is ? "<p class='quiet'>" . ($loyal >= 8 ? e($s['secret']) : ($loyal < 0 ? 'Not happy.' : 'There is something they have not told you yet.')) . '</p>' : '') . '</div>'
                . ($is ? $form('fire', "<p class='now-on'>" . ui_icon('check', 18) . ' ' . $cash($s['wage']) . " a night</p><button class='ghost'>Let go</button>", ['kind' => $who]) : $form('hire', "<button class='ghost'>Hire, " . $cash($s['wage']) . ' a night</button><small>Two nights in advance</small>', ['kind' => $who])) . '</li>';
        }
        echo '</ul></section>';
    }
    $room = $fx['hold'] - $have;
    echo "<div class='two cellar'><section><h4>The cellar</h4><p>{$have} of {$fx['hold']}. A case does for " . MCC_CLUB_GUESTS_A_CASE . " people.</p><ul class='stock'><li><b>{$c['stock']['rail']}</b> cases of house bottles</li>";
    foreach ($c['stock']['own'] as $b) {
        echo "<li><b>{$b['n']}</b> cases of " . e($b['l']) . ", grade {$b['g']}, your own</li>";
    }
    foreach ($c['stock']['fine'] as $k => $n) {
        echo "<li><b>{$n}</b> " . strtolower(MCC_CLUB_TREATS[$k]['name']) . '</li>';
    }
    echo '</ul>' . ($room > 0 ? $form('cases', "<label for='cases'>Cases from the wholesaler, " . $cash(MCC_CLUB_CASE) . " each</label><div class='row'><input type='number' id='cases' name='n' min='1' max='{$room}' value='" . min($room, 8) . "' inputmode='numeric' required /><button>Buy</button></div>") : '<p class=\'quiet\'>It is full.</p>') . '</section><section><h4>What you are carrying</h4>';
    $loads = $db->all("SELECT `id`, `grain`, `cask`, `grade` FROM `v4_barrels` WHERE `userid` = ? AND `state` = 'bottled' ORDER BY `grade` DESC LIMIT 8", [$userid]);
    $cargo = array_intersect_key(trade_cargo($userid), MCC_CLUB_TREATS);
    if (!$loads && !$cargo) {
        echo "<p class='quiet'>Nothing that would go down well in here. Bottle a load at <a href='still.php'>your still</a>, or pick up whisky, cigars, coffee, caviar, records or saffron at <a href='trade.php'>the trading post</a>.</p>";
    } elseif ((int)$ir['location'] !== $c['city']) {
        echo "<p>You have it with you, and the club is in {$where}. <a href='monorail.php'>Travel</a></p>";
    } else {
        echo "<ul class='stock'>";
        foreach ($loads as $b) {
            echo '<li><span><b>' . e(still_label($b)) . "</b> grade {$b['grade']}, a load</span>" . $form('load', "<button class='ghost'>Bring in " . MCC_CLUB_LOAD . ' cases</button>', ['barrel' => (int)$b['id']]) . '</li>';
        }
        foreach ($cargo as $k => $g) {
            echo '<li><span><b>' . MCC_CLUB_TREATS[$k]['name'] . "</b> {$g['qty']} on you</span>" . $form('goods', "<label class='sr' for='n-{$k}'>How many</label><input type='number' id='n-{$k}' name='n' min='1' max='{$g['qty']}' value='" . min($g['qty'], 5) . "' inputmode='numeric' required /><button class='ghost'>Bring in</button>", ['kind' => $k], 'row') . '</li>';
        }
        echo '</ul>';
    }
    echo '</section></div>';
} elseif ($tab === 'chart') {
    $mine_week = $db->all('SELECT `week`, `points`, `place`, `settled` FROM `v4_club_weeks` WHERE `userid` = ? ORDER BY `week` DESC LIMIT 6', [$userid]);
    echo "<div class='two'><section><h4>{$where} this week</h4><p class='quiet'>Five best nights since Monday. First on Sunday night is " . MCC_CLUB_PRIZE['first'] . ' crystals and a plaque, and finishing above ' . MCC_CLUB_RIVAL['name'] . ' is ' . MCC_CLUB_PRIZE['rival'] . '.' . ($c['plaques'] > 0 ? " You have {$c['plaques']}" . ($c['plaques'] === 1 ? ' plaque.' : ' plaques.') : '') . '</p>' . $chart_html($c['city']);
    $past = array_filter($mine_week, fn (array $w): bool => (int)$w['settled'] === 1);
    echo $past ? "<h4>Your weeks</h4><ul class='plain'>" . implode('', array_map(fn (array $w): string => '<li>' . e($w['week']) . ": place {$w['place']}, {$w['points']} points</li>", $past)) . '</ul>' : '';
    echo '</section><section><h4>Who the city is humming</h4>';
    $top = $acts;
    uasort($top, fn (array $a, array $b): int => $b['fame'] <=> $a['fame']);
    echo "<table class='table chart'><thead><tr><th>#</th><th>Act</th><th class='n'>Fame</th></tr></thead><tbody>";
    foreach (array_values(array_slice($top, 0, 10)) as $i => $a) {
        echo '<tr><td>' . ($i + 1) . '</td><td>' . e($a['name']) . '<small>' . club_stage_name($a['stage']) . ($a['away'] ? ', on tour' : '') . "</small></td><td class='n'>{$a['fame']}<small>" . ($a['up'] > 0 ? 'up ' . $a['up'] : ($a['up'] < 0 ? 'down ' . -$a['up'] : 'no change')) . '</small></td></tr>';
    }
    echo '</tbody></table></section></div><section class=\'rival\'><h4>' . MCC_CLUB_RIVAL['name'] . '</h4><p>Cosima Thrale waters the gin, tunes the piano herself, and has not been seen to sit down since the flood. ' . ($c['grudge'] >= 60 ? 'She has your photograph on the wall of the kitchen, at the height of the knives.' : ($c['grudge'] >= 25 ? 'She has started to pronounce your name correctly.' : 'She has not heard of you, she says, twice.')) . '</p>';
    if ($c['hit_week'] === turf_week($now)) {
        echo '<p class=\'quiet\'>You have had your turn this week. She has to have time to be furious.</p>';
    } else {
        $o = '';
        foreach (MCC_CLUB_STRIKES as $k => $s) {
            $o .= "<button class='way' name='kind' value='{$k}'><b>{$s['name']}</b><span>{$s['chance']}%, costs " . $cash($s['cost']) . "</span><small>If it works: {$s['dent']} off her week. If not: your name &minus;4.</small></button>";
        }
        echo '<p class=\'quiet\'>Once a week, you may do something about her.</p>' . $form('strike', $o, [], 'ways three');
    }
    echo '</section>';
} else {
    $nights = club_nights($userid, 10);
    echo $c['review'] !== '' ? "<section class='paper'><h4>In the MonoPaper</h4><blockquote class='review'>" . e($c['review']) . '</blockquote></section>' : '';
    echo "<div class='two wide-left'><section><h4>Nights</h4><p class='quiet'>{$c['nights']} so far" . ($c['nights'] > 0 ? ", the best of them {$c['best']}" : '') . '.</p>';
    foreach ($nights as $n) {
        echo "<article class='night'><time datetime='{$n['day']}'>" . date('l j M', (int)strtotime($n['day'])) . '</time>' . $told($n, false) . '</article>';
    }
    $seen = $wall(24);
    echo ($nights ? '' : '<p>Nothing is written here yet. Open the doors.</p>') . "</section><section><h4>Seen here</h4><p class='quiet'>Other players can come in, and cheer up the next night. Your door is <a href='club.php?u={$userid}'>club.php?u={$userid}</a>.</p>" . ($seen ?: '<p>Nobody yet. It is early, or it is the smell.</p>') . '</section></div>';
}
$h->endpage();
