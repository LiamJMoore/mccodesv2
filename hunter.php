<?php
declare(strict_types=1);
/**
 * LMCodes: the agency. The desk with today's folders on it, a contract with its cork board and its notebook, and the card
 * index of everybody you have dealt with. The work is in engine/mods/Hunter.php, HunterCase.php and HunterMeet.php.
 * ?c=<id> opens a contract; ?v=people the card index; ?pin=<id> keeps the board as the player has left it (js/page/hunter.js).
 */
global $db, $ir, $userid, $h;
if (isset($_GET['pin'])) {
    $nohdr = true;
}
require_once('globals.php');
$id = (int)$userid;
if (isset($_GET['pin'])) {
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(['ok' => $_SERVER['REQUEST_METHOD'] === 'POST' && link_token_ok() && hunt_pin($id, in_int('pin', 0, $_GET), (string)(is_string($_POST['board'] ?? null) ? $_POST['board'] : ''))]));
}
if ((int)$ir['level'] < MCC_HUNT_LEVEL) {
    page_stop('A door with frosted glass', 'Somebody looks you over through the letter box. "Come back when you have been somewhere," they say. That is level ' . MCC_HUNT_LEVEL . ', when your papers are good for three cities.', 'search', 'bounties.php', 'The hitlist');
}
hunt_cities((int)$ir['level'], (int)$ir['location']);
$said = '';
$open = 0;                                           // the contract to show
$do = in_choice('do', ['take', 'ask', 'station', 'knock', 'platform', 'partner', 'drop', 'buy', 'hire', 'face', 'try', 'way', 'decide'], '', $_POST);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $open = in_int('c', 0, $_POST);
    if ($do === '' || !verify_csrf_code('hunter', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        [$said, $open] = hunter_act($id, $do, $open);
        player_refresh();
    }
} else {
    $open = in_int('c', 0, $_GET);
}

/** Do what was pressed. [what to say, the contract to show] */
function hunter_act(int $id, string $do, int $c): array
{
    $n = in_int('n', 0, $_POST);
    $no = fn (string $why): string => play_outcome('info', 'No', e($why));
    $ends = fn (string $k, array $h): string => hunt_say(MCC_HUNT_ENDS[$k][random_int(0, count(MCC_HUNT_ENDS[$k]) - 1)], $h['data']['who']);
    $partner = hunter_row($id)['partner'];
    $says = fn (string $when, array $more = []): string => '<br /><q>' . hunter_says($partner, $when, random_int(0, 9), $more) . '</q>';
    if ($do === 'take') {
        $r = hunt_take($id, in_int('slot', 0, $_POST), $n);
        return is_int($r) ? ['', $r] : [$no($r), 0];
    }
    if ($do === 'buy') {
        $what = in_str('what', 10, '', $_POST);
        $why = hunter_buy($id, $what);
        return [$why === null ? play_outcome('win', $what === 'licence' ? 'Licensed' : MCC_HUNT_WORKS[$what][0], $what === 'licence' ? 'A small card with a large stamp. It is good for ' . MCC_HUNT_LICENCE[1] . ' days.' : MCC_HUNT_WORKS[$what][2]) : $no($why), 0];
    }
    if ($do === 'hire') {
        $why = hunter_partner($id, in_str('who', 8, '', $_POST));
        return [$why === null ? '' : $no($why), 0];
    }
    if ($do === 'ask') {
        $r = hunt_ask($id, $c, in_str('lead', 12, '', $_POST));
        if (is_string($r)) {
            return [$no($r), $c];
        }
        $gains = array_filter(['money' => $r['money'], 'energy' => $r['energy']]);
        return [$r['ready'] > time() ? play_outcome('info', 'Sent', 'There will be an answer in about ' . (int)ceil(($r['ready'] - time()) / 60) . ' minutes. It comes whether you wait for it or not.', $gains)
            : play_outcome('info', e($r['lead']['title']), e($r['lead']['text']) . ($r['lead']['note'] !== '' ? '<br /><small>' . e($r['lead']['note']) . '</small>' : ''), $gains), $c];
    }
    $r = match ($do) {
        'station' => hunt_station($id, $c), 'knock' => hunt_knock($id, $c, in_str('place', 10, '', $_POST)), 'platform' => hunt_platform($id, $c), 'partner' => hunt_partner($id, $c), 'drop' => hunt_drop($id, $c),
        'face' => meet_face($id, $c, $n, in_int('face', 0, $_POST)), 'try' => meet_try($id, $c, $n, in_str('how', 8, '', $_POST), in_int('pick', 0, $_POST)),
        'way' => meet_way($id, $c, $n, in_str('step', 8, '', $_POST), in_str('way', 1, '', $_POST)), 'decide' => meet_decide($id, $c, $n, in_str('how', 8, '', $_POST)) };
    if (is_string($r)) {
        return [$no($r), $c];
    }
    $h = hunt_get($id, $c);
    $gains = array_filter(['energy' => $r['energy'] ?? 0]);
    $lost = !empty($r['over']) ? ' You have been heard about once too often, and {she} has gone for good.' : '';
    if ($do === 'station') {
        return [$r['found'] ? play_outcome('win', 'They were here', $r['arr'] > time() ? 'Not yet, in fact. The train gets in at ' . date('H:i', $r['arr']) . ', and you are here first. You could be on the platform.'
            : ($r['gone'] ? 'A porter carried the case. That was some time ago: they have moved on since. But you have the trail again.' : 'A porter carried the case, and was tipped, and remembers it. They are still in this city.'), $gains)
            : play_outcome('lose', 'Nobody got off here', hunt_say('You show the picture to everybody with a cap.' . $lost, $h['data']['who']) . $says($lost === '' ? 'cold' : 'lost'), $gains), $c];
    }
    if ($do === 'knock') {
        return [$r['found'] ? '' : play_outcome('lose', 'Nobody there', hunt_say('Not at this hour, and perhaps not at any.' . $lost, $h['data']['who']) . $says($lost === '' ? 'miss' : 'lost'), $gains), $c];
    }
    if ($do === 'partner') {
        $t = $r['think'];
        if (isset($t['trains'])) {
            $to = array_values(array_unique(array_column($t['trains'], 'to')));
            $line = count($to) === 1 ? $says('one', ['{C}' => e(city_name($to[0]))]) : ($to ? $says('many', ['{n}' => (string)count($t['trains'])]) : $says('wait'));
        } else {
            $line = count($t['pairs']) === 1 ? $says('found', ['{D}' => MCC_HUNT_PLACES[$t['pairs'][0]['day']], '{D2}' => MCC_HUNT_PLACES[$t['pairs'][0]['night']]]) : $says('dens', ['{n}' => (string)count($t['pairs'])]);
        }
        return [play_outcome('info', MCC_HUNT_PARTNERS[$partner]['name'], hunt_tidy(substr($line, 6)) . ' What could not be so has been crossed out in your notebook.'), $c];
    }
    if ($do === 'drop') {
        return [play_outcome('info', 'Given back', 'The clerk puts the folder in a drawer with a lot of other folders.'), 0];
    }
    if ($do === 'face') {
        return [$r['right'] ? '' : play_outcome('lose', 'Not them', hunt_say('You say the name. The wrong head looks up, politely. Behind you a chair goes over, and {she} is out of the door.', $h['data']['who'])), $c];
    }
    if ($do === 'try') {
        $text = $r['how'] === 'grab' ? hunt_say('You do not say anything. You take hold of {her}.', $h['data']['who']) : $ends($r['how'] . ($r['ok'] ? '+' : '-'), $h);
        return [play_outcome($r['ok'] ? 'win' : ($r['how'] === 'grab' ? 'info' : 'lose'), $r['ok'] ? 'It is over' : ($r['then'] === 'run' ? 'They run' : 'They swing'), $text, array_filter(['money' => $r['money']])), $c];
    }
    if ($do === 'way') {
        if ($r['end'] === '') {
            return ['', $c];
        }
        $good = in_array($r['end'], ['held', 'beaten'], true);
        $still = empty($r['over']) && !$good ? ' {She} has gone to ground, and will not show {hers} face here again. But there is a train to catch, and {she} will have to catch it.' : '';
        return [play_outcome($good ? 'win' : 'lose', $good ? 'You have them' : 'Gone', $ends($r['end'], $h) . hunt_say($still, $h['data']['who']) . ($good ? '' : $says('lost')), array_filter(['hp' => $r['hp'], 'hospital' => $r['hospital']])), $c];
    }
    if ($do === 'decide') {
        $text = ['brought' => 'You wait while they are signed for. ' . ($r['fares'] > 0 ? 'The agency gives you back your fares, ' . money_formatter($r['fares']) . ' of this.' : ''),
            'let' => 'You look at the pigeons for a while. When you look back there is nobody there, and an envelope.', 'hid' => 'You give {her} a key, and the name of somebody who does not read the papers.'][$r['how']];
        return [play_outcome($r['how'] === 'brought' ? 'win' : 'info', ['brought' => 'Brought in', 'let' => 'You never saw them', 'hid' => 'Hidden'][$r['how']], hunt_say($text, $h['data']['who']) . $says(['brought' => 'in', 'let' => 'let', 'hid' => 'hid'][$r['how']]),
            array_filter(['money' => $r['money'] - $r['room'], 'exp' => $r['exp'], 'crystals' => $r['crystals']])), $c];
    }
    return $do === 'platform' ? ['', $c] : [$no('Nothing happened.'), $c];
}

/** The picture and what the file says. */
function hunter_poster(array $h): string
{
    $w = $h['data']['who'];
    $row = fn (string $k, string $v): string => "<div><dt>{$k}</dt><dd>" . e(hunt_say($v, $w)) . '</dd></div>';
    return "<article class='poster'><div class='photo'>" . hunt_bust($w['look'], $w['face'], $w['sex']) . '</div><div><h4>' . e("{$w['first']} {$w['last']}") . '</h4><p>' . e(hunt_look_words($w['look'])) . '.</p>'
        . "<p class='did'>" . e(hunt_say($w['crime'][1], $w)) . '</p><dl>' . $row('Wanted by', $w['crime'][2]) . $row('Habits', MCC_HUNT_VICES[$w['vice']][2]) . $row('Careful', $w['temper_line']) . $row('Plans', $w['plan'][0]) . '</dl></div></article>';
}

/** One lead that has been read, as a card to pin. */
function hunter_card(string $key, array $l): string
{
    $icon = ['talk' => 'user', 'paper' => 'briefcase', 'ground' => 'search', 'wire' => 'mail', 'box' => 'phone'][$l['how']] ?? 'search';
    return "<li class='card how-{$l['how']}" . ($l['now'] || isset($l['fact']) ? '' : ' old') . "' data-card='{$key}'><i class='pin' aria-hidden='true'></i><h5>" . ui_icon($icon, 16) . ' ' . e($l['title']) . '</h5><p>' . e($l['text']) . '</p>'
        . ($l['note'] !== '' ? "<p class='note'>" . e($l['note']) . '</p>' : '') . "<div class='hold' hidden><button type='button' class='grip'>Move</button><button type='button' class='tie' aria-pressed='false'>Tie</button></div></li>";
}

/** What is in the notebook for the question in hand: the timetable and the chart, or the tram ring and the two rows of places. */
function hunter_notebook(array $h, array $w, int $here, int $now): string
{
    $out = array_flip($h['board']['out'] ?? []);
    $strike = fn (string $key, string $what): string => "<button type='button' class='strike' data-out='{$key}' aria-pressed='" . (isset($out[$key]) ? 'true' : 'false') . "' aria-label='Cross out " . e($what) . "' hidden></button>";
    if ($w['q'] === 'leg') {
        $from = $w['at'];
        $been = array_map(fn (array $s): int => $s['city'], array_slice($h['data']['stops'], 0, $h['play']['known'] + 1));
        $board = hunt_board($w['stop'], $now);
        $o = '<h4>Trains out of ' . e(city_name($from)) . "</h4><p class='quiet'>They were on one of these. Times are the real ones, by the station clock.</p><ol class='trains'>";
        $day = '';
        foreach ($board as $n => $t) {
            $d = date('l', $t['dep']);
            $o .= $d !== $day ? "<li class='day'>{$d}</li>" : '';
            $day = $d;
            $key = "t{$w['i']}-{$n}";
            $o .= '<li' . (isset($out[$key]) ? " class='struck'" : '') . " data-to='{$t['to']}'><b class='no'>{$t['no']}</b><b class='to'>" . e(city_name($t['to'])) . "</b><span class='dep'>" . date('H:i', $t['dep']) . "</span><span class='arr'><i>in </i>" . date('H:i', $t['arr']) . "</span><span class='plat'>pl. {$t['plat']}</span><span class='kind'>" . MCC_HUNT_TRAINS[$t['kind']] . ', ' . intdiv($t['mins'], 60) . 'h' . sprintf('%02d', $t['mins'] % 60) . '</span>' . $strike($key, "the {$t['no']} to " . city_name($t['to'])) . '</li>';
        }
        $o .= '</ol>' . hunt_chart($h['data']['cities'], $from, $been, $here) . "<table class='cities'><caption>What they are like</caption><tr><th scope='col'>City</th><th scope='col'>Lies</th><th scope='col'>Water</th><th scope='col'>Sort</th><th scope='col'>Exchange</th></tr>";
        foreach (array_diff($h['data']['cities'], $been) as $c) {
            $is = hunt_city($from, $c);
            $o .= "<tr data-city='{$c}'><th scope='row'>" . e(city_name($c)) . "</th><td>{$is['ns']} {$is['ew']}</td><td>" . ucfirst($is['water']) . '</td><td>' . MCC_HUNT_SORT[$is['sort']][1] . "</td><td>{$is['exch']}</td></tr>";
        }
        return $o . '</table>';
    }
    $vice = $h['data']['who']['vice'];
    $part = hunt_part($now);
    $o = "<h4>Two places</h4><p class='quiet'>One by day, from " . sprintf('%02d:00 to %02d:00', ...MCC_HUNT_DAY) . ', and another after dark. It is ' . date('H:i', $now) . ', so ' . ($part === 'day' ? 'they are at the first' : 'they are at the second') . ".</p><div class='places'>" . hunt_ring_map() . '<ul>';
    foreach (MCC_HUNT_RING as $p) {
        $has = array_map(fn (array $t): string => $t[0], array_filter(MCC_HUNT_TRAITS, fn (array $t): bool => in_array($p, $t[1], true)));
        $o .= '<li><b>' . ucfirst(str_replace('the ', '', MCC_HUNT_PLACES[$p])) . '</b><small>' . implode(', ', $has) . '</small>';
        foreach (['day' => 'Day', 'night' => 'Night'] as $k => $label) {
            $key = "d{$w['i']}-{$k}-{$p}";
            $never = $k === 'night' && !in_array($p, MCC_HUNT_VICES[$vice][1], true);
            $o .= "<span class='cell" . ($never ? ' never' : (isset($out[$key]) ? ' struck' : '')) . "'><em>{$label}</em>" . ($never ? '<small>never</small>' : $strike($key, MCC_HUNT_PLACES[$p] . ($k === 'day' ? ' by day' : ' by night'))) . '</span>';
        }
        $o .= '</li>';
    }
    return $o . '</ul></div>';
}

/** Somebody has been found. The whole of the page is this, until it is settled. */
function hunter_meeting(array $h, array $hr, int $id, string $token): string
{
    $m = $h['play']['met'];
    $d = $h['data'];
    $who = $d['who'];
    $now = time();
    $form = fn (string $do, string $inner, array $more = [], string $class = ''): string => play_form('hunter.php', 'hunter', $inner, ['do' => $do, 'c' => $h['id'], 'n' => $m['n']] + $more, $class, $token);
    $looks = array_filter(hunt_leads($h, $now), fn (array $l): bool => $l['state'] === 'open' && isset($l['fact']));
    $know = function (string $what) use ($looks): string {
        $o = '';
        foreach ($looks as $l) {
            $o .= $l['fact'] === $what ? '<li><b>' . e($l['title']) . '</b> ' . e($l['text']) . ($l['note'] !== '' ? ' <i>' . e($l['note']) . '</i>' : '') . '</li>' : '';
        }
        return $o !== '' ? "<ul class='know'>{$o}</ul>" : '';
    };
    $o = "<div class='meeting'>";
    if ($m['step'] === 'room') {
        $o .= "<section class='happens'><h4 tabindex='-1' data-now>One of these</h4><p>" . e(hunt_say($m['scene'], $who)) . " You get one try at a face. What is on the file about height, hand and marks cannot be changed. The rest can.</p></section><div class='compare'><figure>" . hunt_bust($who['look'], $who['face'], $who['sex']) . '<figcaption><b>The file.</b> ' . e(hunt_look_words($who['look'])) . '.</figcaption></figure><div>'
            . ($know('look') ?: "<p class='quiet'>You have not found out what has changed since the picture. There is usually something, and usually somebody who saw it.</p>") . "</div></div>";
        $six = '';
        foreach ($d['room']['people'] as $i => $p) {             // all six are drawn with the face on the file, or the one who has it would stand out
            $six .= "<button name='face' value='{$i}'>" . hunt_bust($p, $who['face'], $p['sex'], 'room') . '<span>' . e(hunt_look_words($p)) . '</span></button>';
        }
        return $o . $form('face', $six, [], 'six') . '</div>';
    }
    if ($m['step'] === 'near') {
        $me = streets_player($id);
        $c = meet_corner($h, $me, $hr['partner'], meet_men($id));
        $wrong = fn (array $all, callable $right): int => $hr['partner'] !== 'ives' ? -1 : (int)array_key_first(array_filter($all, fn ($x): bool => !$right($x)));
        [$bad, $foe] = [$wrong($d['lines'], fn (array $l): bool => $l[0] === $who['why']), $wrong($d['friends'], fn (string $f): bool => $f === $d['friend'])];
        $say = $names = '';
        foreach ($d['lines'] as $i => $l) {
            $say .= "<button name='pick' value='{$i}'" . ($i === $bad ? " disabled class='bad'" : '') . '>' . e(hunt_say($l[1], $who)) . ($i === $bad ? '<small>Not this one, says Ives</small>' : '') . '</button>';
        }
        foreach ($d['friends'] as $i => $f) {
            $names .= "<button name='pick' value='{$i}'" . ($i === $foe ? " disabled class='bad'" : '') . '>' . e($f) . ($i === $foe ? '<small>Not them, says Ives</small>' : '') . '</button>';
        }
        $odds = fn (string $k): string => MCC_MEET_SURE[$k][0] . '% if it is the right one, ' . MCC_MEET_SURE[$k][1] . '% if it is not.';
        return $o . "<div class='table'>" . hunt_bust($d['now'], $who['face'], $who['sex'], 'room') . "<section class='happens'><h4 tabindex='-1' data-now>" . e("{$who['first']} {$who['last']}") . '</h4><p>' . e(hunt_say($m['place'] === 'platform' ? 'You fall in beside {her} at the barrier. {She} does not stop walking, but {she} slows down.' : 'You sit down opposite. {She} does not look surprised. {She} looks at the door, and then at you. You get one go at this.', $who)) . ' ' . e(hunt_say($who['temper_line'], $who)) . '</p></section></div>'
            . '<section><h4>Talk</h4><p>There is one thing that would stop ' . hunt_say('{her}', $who) . '. ' . $odds('talk') . '</p>' . ($know('why') ?: "<p class='quiet'>You have not found out what it is.</p>") . $form('try', $say, ['how' => 'talk'], 'say') . '</section>'
            . '<section><h4>Send in a name</h4><p>A boy with a note, from somebody they trust. ' . $odds('trick') . '</p>' . ($know('friend') ?: "<p class='quiet'>You have not found out who that is.</p>") . $form('try', $names, ['how' => 'trick'], 'say names') . '</section>'
            . "<section class='other'><div><h4>Close every way out</h4><p>{$c['chance']}%. " . ($c['own'] ? 'Two of your outfit are free, and will stand where you tell them.' : 'Two men for the doors are ' . money_formatter($c['cost']) . ' for the evening.') . '</p>' . $form('try', "<button class='ghost'>Put somebody on the doors</button>", ['how' => 'corner']) . '</div><div><h4>Take hold of ' . hunt_say('{her}', $who) . '</h4><p>No conversation. ' . hunt_say($who['temper'] === 'runs' ? '{She} will run, and you will be after {her}.' : '{She} will swing, and so will you.', $who) . '</p>' . $form('try', "<button class='ghost'>Now</button>", ['how' => 'grab']) . '</div></section></div>';
    }
    if ($m['step'] === 'run' || $m['step'] === 'brawl') {
        $brawl = $m['step'] === 'brawl';
        $t = meet_here($m);
        $me = streets_player($id);
        $car = meet_car($m, $id);
        $o .= "<div class='street-view'>" . hunt_run($m, $who, $d['now'], $brawl ? '' : ($t['set'] ?? ''), $h['id'] + $m['turn'], $car) . "</div><div class='gap' role='img' aria-label='" . ($brawl ? 'How it is going' : 'How close you are') . ": {$m['gap']} of " . MCC_MEET_CLOSE . "'><span>" . ($brawl ? 'Down' : 'Lost') . '</span><ol>';
        for ($i = 1; $i <= MCC_MEET_CLOSE; $i++) {
            $o .= '<li' . ($i <= $m['gap'] ? " class='have'" : '') . '></li>';
        }
        $o .= '</ol><span>Held</span></div>';
        if ($m['last'] !== null && ($w = meet_turns()[$m['last'][0]]['ways'][$m['last'][1]] ?? null) !== null) {
            $o .= "<p class='just " . ($m['last'][2] ? 'came-off' : 'did-not') . "'><b>" . ($m['last'][2] ? 'It worked.' : 'It did not.') . '</b> ' . e($w[$m['last'][2] ? 'win' : 'lose']) . '</p>';
        }
        return $o . "<section class='happens'><h4 tabindex='-1' data-now>" . e($t['title']) . '</h4><p>' . e($t['text']) . '</p></section>' . $form('way', street_ways($t['ways'], fn (array $w): array => meet_odds($h, $w, $me, $hr['partner'], $car)), ['step' => $m['step']], 'ways')
            . "<p class='count'>" . ($brawl ? 'Round ' : 'Turning ') . ($m['turn'] + 1) . ' of ' . MCC_MEET_STEPS[1] . ' at the most. After the last one, ' . MCC_MEET_HELD . ' of ' . MCC_MEET_CLOSE . ' is near enough. ' . ($brawl ? 'Every one that goes wrong costs you ' . MCC_MEET_HURT . '% of your health.' : ($m['ride'] === '' ? 'You are on foot.' : ($car === null ? 'You are at the wheel.' : 'You are in the ' . e(motors_note($car)) . ", at {$car['cond']}%" . (($m['dents'] ?? 0) > 0 ? ', and this has cost it ' . $m['dents'] : '') . '.'))) . '</p></div>';
    }
    $room = meet_room($id, $h['pay'], $hr['works']);
    $fares = MCC_HUNT_FARE * $h['play']['known'];
    $choice = fn (string $how, string $title, string $text, string $button, string $class): string => '<li><h5>' . hunt_say($title, $who) . '</h5><p>' . hunt_say($text, $who) . '</p>' . $form('decide', "<button class='{$class}'>{$button}</button>", ['how' => $how]) . '</li>';
    return $o . "<div class='table'>" . hunt_bust($d['now'], $who['face'], $who['sex'], 'room') . "<section class='happens'><h4 tabindex='-1' data-now>It is up to you</h4><p>" . e(hunt_say('{She} sits with {hers} hands where you can see them. ' . $who['crime'][3] . ' Nobody else knows that you are here.', $who)) . "</p></section></div><ul class='choices'>"
        . $choice('brought', 'Bring {her} in', money_formatter($h['pay']) . ($fares > 0 ? ', your fares of ' . money_formatter($fares) : '') . ', ' . (MCC_HUNT_CRYSTALS[$h['kind']] ? MCC_HUNT_CRYSTALS[$h['kind']] . ' gold, ' : '') . 'experience, and ' . MCC_HUNT_STAND[$h['kind']] . ' standing with the agency. {She} will be out one day, and will remember.', 'Bring them in', '')
        . $choice('let', 'Let {her} go, for a price', money_formatter(intdiv($h['pay'] * MCC_HUNT_PRICE, 100)) . ', now, out of the lining of a coat. It costs you ' . MCC_HUNT_FALL['let'] . ' standing and some heat, and one day somebody may tell the agency.', 'Look at the pigeons', 'ghost')
        . $choice('hid', 'Hide {her}', ($room > 0 ? 'A room where nobody asks is ' . money_formatter($room) . '.' : 'You have somewhere, and it costs you nothing.') . ' It is ' . MCC_HUNT_FALL['hid'] . ' standing and rather more heat. You may never hear any more about it, or you may be thanked.', 'Give them the key', 'ghost') . '</ul></div>';
}
$hr = hunter_row($id);
$files = hunts_open($id);
foreach ($files as $n => $f) {                       // time passes while nobody is looking
    if (hunt_lapse($id, $f)) {
        $said .= play_outcome('lose', 'Too late', e(hunt_say('{Full} ' . $f['data']['who']['plan'][1] . '.', $f['data']['who'])) . ' The file is closed.');
        unset($files[$n]);
        $hr = hunter_row($id);
    } elseif (meet_lapse($id, $f)) {
        $said .= play_outcome('lose', 'They have gone', 'You left ' . e($f['data']['who']['last']) . ' sitting there for half an hour. Nobody sits that long.');
        $files = hunts_open($id);
        break;
    }
}
$token = request_csrf_code('hunter');
$now = time();
$here = (int)$ir['location'];
$rank = MCC_HUNT_RANKS[$hr['rank']][1];
$view = isset($_GET['v']) && $_GET['v'] === 'people' && $open === 0 ? 'people' : ($open > 0 ? 'case' : 'office');
$file = null;
if ($view === 'case') {
    foreach ($files as $f) {
        $file = $f['id'] === $open ? $f : $file;
    }
    $file ??= hunt_get($id, $open);
    if ($file === null) {
        $view = 'office';
        $said .= $said === '' ? play_outcome('info', 'No such file', 'It is not in any of your drawers.') : '';
    }
}
echo "<nav class='tabs' aria-label='The agency'><a href='hunter.php'" . ($view === 'office' ? " class='on' aria-current='page'" : '') . '>The office</a>';
foreach ($files as $f) {
    echo "<a href='hunter.php?c={$f['id']}'" . ($view === 'case' && $file['id'] === $f['id'] ? " class='on' aria-current='page'" : '') . '>' . e($f['data']['who']['last']) . '</a>';
}
echo "<a href='hunter.php?v=people'" . ($view === 'people' ? " class='on' aria-current='page'" : '') . '>Card index</a></nav>';
$left = function (int $until) use ($now): string {
    $s = max(0, $until - $now);
    return $s >= 172800 ? intdiv($s, 86400) . ' days' : ($s >= 7200 ? intdiv($s, 3600) . ' hours' : max(1, intdiv($s, 60)) . ' minutes');
};

// ---- the office
if ($view === 'office') {
    $back = hunt_back($id);
    $next = MCC_HUNT_RANKS[$hr['rank'] + 1] ?? null;
    $p = MCC_HUNT_PARTNERS[$hr['partner']];
    echo "<div class='office-view'>" . hunt_office((string)$ir['username'], $hr['rank'], $hr['works'], $hr['partner'], count($files)) . "</div>{$said}<div class='standing'><div><h3>{$rank}</h3><p>" . ($next ? "{$hr['standing']} standing. " . ($next[0] - $hr['standing']) . " more and you are " . (in_array($next[1][0], ['A', 'E', 'I', 'O'], true) ? 'an' : 'a') . " {$next[1]}." : "{$hr['standing']} standing. There is nobody above you but the pigeons.") . "</p></div><blockquote><p>" . hunter_says($hr['partner'], 'offers', $id + (int)date('z')) . "</p><cite>{$p['name']}</cite></blockquote></div>";
    if ($files) {
        echo "<h4>On your desk</h4><ul class='open'>";
        foreach ($files as $f) {
            $w = hunt_where($f, $now);
            echo "<li><a href='hunter.php?c={$f['id']}'><b>" . e("{$f['data']['who']['first']} {$f['data']['who']['last']}") . '</b><span>' . ($f['play']['met'] !== null ? 'In front of you, now' : ($w['q'] === 'leg' ? 'Left ' . e(city_name($w['at'])) . '. Where to?' : 'In ' . e(city_name($w['at'])) . ', somewhere')) . '</span><em>' . $left($f['until']) . ' left</em></a></li>';
        }
        echo '</ul>';
    }
    echo "<h4>People to find</h4><ul class='folders'>";
    $offers = hunt_offers($hr, ['level' => (int)$ir['level'], 'location' => $here], $files, $back);
    foreach ($offers as $slot => $o) {
        $w = $o['who'];
        $k = MCC_HUNT_KINDS[$o['kind']];
        echo "<li class='folder" . ($o['why'] !== null ? ' shut' : '') . "'><div class='photo'>" . hunt_bust($w['look'], $w['face'], $w['sex']) . "</div><div><p class='tab'>{$k['name']}</p><h5>" . e("{$w['first']} {$w['last']}") . ($w['before'] > 0 ? " <small>You have met</small>" : '') . '</h5><p>' . e(hunt_say($w['crime'][1], $w)) . "</p><p class='due'>" . e(ucfirst($w['crime'][2])) . ($o['kind'] === 'evening' ? '. Found within ' . $k['hours'] . ' hours, or not at all.' : '. ' . ($o['kind'] === 'nights' ? 'Moves every night. You have three days.' : 'Moves every day. You have a week.'))
            . "</p></div><div class='take'><strong>" . money_formatter($o['pay']) . '</strong>' . ($o['why'] !== null ? "<span>{$o['why']}</span>" : play_form('hunter.php', 'hunter', '<button' . ($slot === array_key_first(array_filter($offers, fn (array $x): bool => $x['why'] === null)) ? '' : " class='ghost'") . '>Take it</button>', ['do' => 'take', 'slot' => $slot, 'n' => $hr['took']], '', $token)) . '</div></li>';
    }
    echo '</ul>';
    if ($hr['tips'] > 0) {
        echo "<p class='quiet'>Somebody owes you: your next " . ($hr['tips'] === 1 ? 'folder comes' : "{$hr['tips']} folders each come") . ' with a lead already in it.</p>';
    }
    $level = min(100, (int)$ir['level']);
    $price = MCC_HUNT_LICENCE[0] * $level;
    echo "<div class='two'><section><h4>Licence</h4><p>" . ($hr['licence'] > $now ? 'Good until ' . date('j F', $hr['licence']) . '.' : 'You have none.') . " Long contracts need one, and so does <a href='bounties.php'>asking about people on the hitlist</a>.</p>"
        . ($hr['rank'] < 1 ? "<p class='quiet'>The agency signs for it once you are a " . MCC_HUNT_RANKS[1][1] . '.</p>' : ($hr['licence'] > $now + 5 * 86400 ? '' : play_form('hunter.php', 'hunter', "<button class='ghost'" . ((int)$ir['money'] < $price ? ' disabled' : '') . '>' . MCC_HUNT_LICENCE[1] . ' days, ' . money_formatter($price) . '</button>', ['do' => 'buy', 'what' => 'licence'], '', $token))) . '</section>';
    echo "<section><h4>Who you work with</h4><ul class='partners'>";
    foreach (MCC_HUNT_PARTNERS as $k => $x) {
        echo '<li>' . hunt_bust($x['look'] + ['tall' => 'middling', 'hand' => 'right'], crc32($k) % 99991, $k === 'otti' || $k === 'wren' ? 'f' : 'm') . "<div><b>{$x['name']}</b><small>{$x['was']}. {$x['does']}</small></div>" . ($k === $hr['partner'] ? '<em>At the desk</em>' : play_form('hunter.php', 'hunter', "<button class='ghost'>Ask</button>", ['do' => 'hire', 'who' => $k], '', $token)) . '</li>';
    }
    echo '</ul></section></div>';
    echo '<h4>' . ($hr['rank'] < 2 ? 'The office you will have' : 'Your office') . "</h4><ul class='works'>";
    foreach (MCC_HUNT_WORKS as $k => [$name, $each, $text]) {
        echo "<li><span><b>{$name}</b><small>{$text}</small></span>" . (in_array($k, $hr['works'], true) ? '<em>Yours</em>' : ($hr['rank'] < 2 ? '<em>' . money_formatter($each * $level) . '</em>' : play_form('hunter.php', 'hunter', "<button class='ghost'" . ((int)$ir['money'] < $each * $level ? ' disabled' : '') . '>' . money_formatter($each * $level) . '</button>', ['do' => 'buy', 'what' => $k], '', $token))) . '</li>';
    }
    echo '</ul>' . ($hr['rank'] < 2 ? "<p class='quiet'>A " . MCC_HUNT_RANKS[2][1] . ' gets a room, and their name on the glass.</p>' : '');
}

// ---- the card index
if ($view === 'people') {
    echo "<h3>Card index</h3>{$said}<p class='lede'>Everybody you have been sent to find, and what came of it. {$hr['brought']} brought in, {$hr['let_go']} let go, {$hr['hid']} hidden, {$hr['lost']} lost.</p>";
    $all = $db->all("SELECT * FROM `v4_hunt_people` WHERE `userid` = ? ORDER BY `at` DESC, `id` DESC LIMIT 60", [$id]);
    if (!$all) {
        echo "<p class='quiet'>An empty drawer. It smells of cedar.</p>";
    } else {
        $stamp = ['cells' => 'In the cells', 'paid' => 'Paid you', 'hidden' => 'Hidden', 'away' => 'Got away', 'back' => 'Wanted again', 'hunted' => 'On your desk', 'over' => 'Closed'];
        echo "<ul class='index'>";
        foreach ($all as $r) {
            $w = json_decode((string)$r['who'], true);
            echo '<li>' . hunt_bust($w['look'], $w['face'], $w['sex']) . '<div><b>' . e((string)$r['name']) . '</b><p>' . e((string)$r['story']) . '</p><small>' . $stamp[(string)$r['state']] . ', ' . time_ago((int)$r['at']) . ((int)$r['times'] > 1 ? ". You have met {$r['times']} times" : '') . '</small></div></li>';
        }
        echo '</ul>';
    }
    $done = $db->all("SELECT `id`, `state`, `closed`, JSON_UNQUOTE(JSON_EXTRACT(`data`, '$.who.last')) AS `last` FROM `v4_hunts` WHERE `userid` = ? AND `state` <> 'on' ORDER BY `id` DESC LIMIT 8", [$id]);
    if ($done) {
        echo "<h4>Closed files</h4><p class='quiet'>Each one opens, with the answer in it.</p><ul class='closed'>";
        foreach ($done as $r) {
            echo "<li><a href='hunter.php?c={$r['id']}'>" . e((string)$r['last']) . '</a> <small>' . time_ago((int)$r['closed']) . '</small></li>';
        }
        echo '</ul>';
    }
}

// ---- a contract
if ($view === 'case' && $file['state'] !== 'on') {
    $who = $file['data']['who'];
    $title = ['brought' => 'Brought in', 'let' => 'Let go', 'hid' => 'Hidden', 'late' => 'Too late', 'drop' => 'Given back'][$file['state']] ?? 'Got away';
    echo '<h3>' . e("{$who['first']} {$who['last']}") . "</h3>{$said}<p class='lede'>{$title}, " . time_ago($file['closed']) . '. This is how it was.</p>' . "<ol class='solved'>";
    foreach ($file['data']['stops'] as $i => $s) {
        if ($i === 0 || $i > $file['play']['known'] + 1) {
            continue;
        }
        $from = $file['data']['stops'][$i - 1];
        echo '<li><h4>' . e(city_name($from['city'])) . ' to ' . e(city_name($s['city'])) . "</h4><p>The {$s['no']}, at " . date('H:i', $from['dep']) . ', in at ' . date('H:i', $s['arr']) . hunt_tidy('. By day in ' . MCC_HUNT_PLACES[$s['day']] . ', after dark in ' . MCC_HUNT_PLACES[$s['night']]) . '.</p><ul>';
        foreach ([...$s['leg'], ...$s['den']] as $l) {
            echo '<li><b>' . e($l['title']) . '.</b> ' . e(hunt_plain($l)) . '</li>';
        }
        echo '</ul></li>';
    }
    $line = array_column($file['data']['lines'], 1, 0)[$who['why']];
    echo "</ol><p><b>What would have stopped " . hunt_say('{her}', $who) . ':</b> ' . e(MCC_HUNT_WHYS[$who['why']][0]) . ', and somebody saying <q>' . e(hunt_say($line, $who)) . '</q> The name to send in was ' . e($file['data']['friend']) . ".</p><p><a class='btn ghost' href='hunter.php'>The office</a></p>";
}
if ($view === 'case' && $file['state'] === 'on') {
    $w = hunt_where($file, $now);
    $who = $file['data']['who'];
    $k = MCC_HUNT_KINDS[$file['kind']];
    $met = $file['play']['met'] !== null;
    $leads = hunt_leads($file, $now);
    $read = array_filter($leads, fn (array $l): bool => $l['state'] === 'open');
    $f = fn (string $do, string $inner, array $more = [], string $class = ''): string => play_form('hunter.php', 'hunter', $inner, ['do' => $do, 'c' => $file['id']] + $more, $class, $token);
    if ($met) {
        echo '<h3>' . e("{$who['first']} {$who['last']}") . "</h3>{$said}" . hunter_meeting($file, $hr, $id, $token);
    } else {
        $burned = $file['play']['burned'] === $w['i'] && $w['q'] === 'den';
        // what the partner has to say about it: something new for each lead that comes in
        $when = $w['due'] || $burned ? 'wait' : $w['q'];
        $status = match (true) {
            $w['due'] => 'You are ahead of them. Their train gets in to ' . e(city_name($w['at'])) . ' at ' . date('H:i', $w['stop']['arr']) . '.',
            $burned => '{She} is still in ' . e(city_name($w['at'])) . ', with the curtains drawn. {She} has to catch a train at some point. When {she} does, there will be a trail.',
            $w['q'] === 'leg' => '{She} left ' . e(city_name($w['at'])) . ' by train. Work out which, and you know where to.',
            default => '{She} is in <b>' . e(city_name($w['at'])) . '</b>. ' . (isset($file['data']['stops'][$w['i'] + 1]) ? 'Not for long: {she} moves on by train, and you do not know when.' : 'This is where {she} waits.') . ' Work out where by day, and where by night.' };
        echo '<h3>' . e("{$who['first']} {$who['last']}") . "</h3>{$said}<div class='brief'>" . hunter_poster($file) . "<aside><p class='status'>" . hunt_say($status, $who) . "</p><blockquote><p>" . hunter_says($hr['partner'], $when, count($read) + $w['i']) . '</p><cite>' . MCC_HUNT_PARTNERS[$hr['partner']]['name'] . "</cite></blockquote><dl class='facts'><div><dt>Pays</dt><dd>" . money_formatter($file['pay']) . '</dd></div><div><dt>Time left</dt><dd>' . $left($file['until']) . "</dd></div><div><dt>Mistakes heard about</dt><dd class='noise'>{$file['play']['noise']} of {$k['noise']}<span aria-hidden='true'>" . str_repeat('<i class="on"></i>', $file['play']['noise']) . str_repeat('<i></i>', max(0, $k['noise'] - $file['play']['noise'])) . '</span></dd></div></dl></aside></div>';
        // what to do about it, here and now
        $there = $here === $w['at'];
        $wire = hunt_wire_price((int)$ir['level'], $hr['works']);
        $energy = hunt_energy((int)$ir['maxenergy']);
        $act = '';
        if ($w['q'] === 'leg' && !$there && in_array($here, $file['data']['cities'], true)) {
            $cold = in_array("{$w['i']}:{$here}", $file['play']['cold'], true);
            $act = '<div><h4>' . e(city_name($here)) . ' station</h4><p>' . ($cold ? 'You have shown the picture to everybody here. Nobody got off.' : 'If they got off here, a porter will know. If they did not, you have made some noise for nothing.') . '</p></div>' . ($cold ? '' : $f('station', "<button class='gold'>Ask at the station <small>{$energy} energy</small></button>"));
        } elseif ($w['q'] === 'leg') {
            $act = "<div><h4>When you know where</h4><p>Go there, and ask at the station. You need not wait until you are certain. You had better be fairly certain.</p></div><a class='btn' href='monorail.php'>Trains and planes</a>";
        } elseif ($file['play']['ahead'] === $w['i'] && $there && ($w['due'] || $now <= $w['stop']['arr'] + MCC_HUNT_PLATFORM)) {
            $act = '<div><h4>Platform</h4><p>' . ($w['due'] ? 'Their train is in at ' . date('H:i', $w['stop']['arr']) . '. Be here when it is, or up to half an hour after.' : 'The train is in, and people are coming down it.') . '</p></div>' . ($w['due'] ? '' : $f('platform', "<button class='gold'>Stand by the barrier</button>"));
        } elseif (!$there) {
            $act = '<div><h4>' . e(city_name($w['at'])) . "</h4><p>You have to be there to knock on a door.</p></div><a class='btn' href='monorail.php'>Trains and planes</a>";
        } elseif (!$burned && !$w['due']) {
            $part = hunt_part($now);
            $tried = [];
            foreach (MCC_HUNT_RING as $p) {
                $dead = in_array("{$w['i']}:{$part}:{$p}", $file['play']['tried'], true) || ($part === 'night' && !in_array($p, MCC_HUNT_VICES[$who['vice']][1], true));
                $tried[] = "<button name='place' value='{$p}'" . ($dead ? ' disabled' : '') . '>' . ucfirst(str_replace('the ', '', MCC_HUNT_PLACES[$p])) . '</button>';
            }
            $act = '<div><h4>Knock on a door</h4><p>It is ' . date('H:i', $now) . ', so it is the ' . ($part === 'day' ? 'day place' : 'night place') . " you would find them at. {$energy} energy, and a wrong one is heard about.</p></div>" . $f('knock', implode('', $tried), [], 'doors');
        }
        echo $act !== '' ? "<section class='act'>{$act}</section>" : '';
        // who there is to ask
        $ask = '';
        foreach ($leads as $key => $l) {
            if ($l['state'] === 'open') {
                continue;
            }
            $near = $l['at'] === $here;
            $ask .= '<li>' . ui_icon(['talk' => 'user', 'paper' => 'briefcase', 'ground' => 'search', 'wire' => 'mail', 'box' => 'phone'][$l['how']] ?? 'search', 20) . '<span><b>' . e($l['title']) . '</b><small>' . ($l['now'] ? '' : 'From before. ') . (isset($l['fact']) ? ['look' => 'What they look like now', 'why' => 'What would stop them', 'friend' => 'Who they trust'][$l['fact']] : ($w['q'] === 'leg' ? 'About the train' : 'About where')) . ($near ? '' : ', in ' . e(city_name($l['at']))) . '</small></span>'
                . ($l['state'] === 'asked' ? "<em data-in='" . ($l['ready'] - $now) . "'>Answer in " . max(1, (int)ceil(($l['ready'] - $now) / 60)) . ' min</em>' : ($l['state'] === 'later' ? '<em>Not there until ' . date('H:i', $l['from']) . '</em>'
                : $f('ask', "<button class='ghost'>" . ($near ? "Ask, {$energy} energy" : 'Wire, ' . money_formatter($wire)) . '</button>', ['lead' => $key]))) . '</li>';
        }
        if ($ask !== '') {
            echo "<section class='ask'><h4>Who to ask</h4><p class='quiet'>What people tell you is always true of what happened, once you have allowed for what is wrong with them. That is printed on the card. You will not need everybody.</p><ul>{$ask}</ul></section>";
        }
        echo "<section class='pinned' data-hunt='{$file['id']}' data-tk='" . link_token() . "' data-board='" . e((string)json_encode(['at' => $file['board']['at'] ?? new stdClass(), 'tie' => $file['board']['tie'] ?? [], 'out' => $file['board']['out'] ?? []])) . "'><h4>The board</h4>" . ($read ? "<ul class='cork'>" : "<p class='cork none'>Nothing pinned up yet. Ask somebody something.</p>");
        foreach ($read as $key => $l) {
            echo hunter_card($key, $l);
        }
        echo ($read ? '</ul>' : '') . "<p class='quiet how' hidden><span>Drag a card, or press Move and use the arrow keys. </span>Tie one card and then another to run a string between them, and again to cut it. The board is kept as you leave it.</p></section><section class='notebook'>";
        if (!$w['due']) {
            $facts = array_filter($read, fn (array $l): bool => $l['now'] && isset($l['c']));
            $thought = in_array("{$w['q']}-{$w['i']}", $file['play']['think'], true) && !in_array('map', $hr['works'], true);
            echo hunter_notebook($file, $w, $here, $now) . ($facts && !$thought && !$burned ? $f('partner', "<button class='ghost'>Ask " . e(explode(' ', MCC_HUNT_PARTNERS[$hr['partner']]['name'])[$hr['partner'] === 'ives' ? 1 : 0]) . ' what they make of it</button>', [], 'opinion') . "<p class='quiet'>They cross out whatever your leads rule out" . (in_array('map', $hr['works'], true) ? '' : ', once for each question. Best kept until you are stuck') . '.</p>' : '');
        }
        echo "</section><details class='drop' id='drop'><summary>Give the folder back</summary><p>It costs " . MCC_HUNT_FALL['drop'] . ' standing, and somebody else gets it.</p>' . $f('drop', "<button class='danger'>Give it back</button>") . '</details>';
    }
}
$h->endpage();
