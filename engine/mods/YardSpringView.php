<?php
declare(strict_types=1);

/** LMCodes: what breakout.php shows: starting a plan, getting it ready, the night itself, and how it went. The rules are in YardSpring.php. */

function spring_form(string $do, string $inner, array $hidden = [], string $class = ''): string
{
    static $token = null;
    $token ??= request_csrf_code('breakout');
    return play_form('breakout.php', 'breakout', $inner, ['do' => $do] + $hidden, $class, $token);
}

function spring_post(array $ir): string
{
    $me = (int)$ir['userid'];
    $id = in_int('id', 0, $_POST);
    $s = fn (string $k, int $max = 12): string => in_str($k, $max, '', $_POST);
    return match ($s('do')) {
        'open' => spring_open($ir, $s('who'), $s('way'), in_int('night', 0, $_POST), $s('part')),
        'ask' => spring_ask($me, $id, $s('name', 25)),
        'answer' => spring_answer($me, $id, $s('part')),
        'leave' => spring_leave($me, $id),
        'errand' => spring_errand($me, $id, $s('turn'), $s('how')),
        'now' => spring_go($me, $id),
        'act' => spring_act($me, $id, in_int('i', 0, $_POST), $s('how')),
        'choose' => spring_choose($me, $id, $s('what')),
        default => play_outcome('info', 'Nothing', 'Nothing happened.'),
    };
}

function spring_when(int $night): string
{
    $day = date('Y-m-d', $night) === date('Y-m-d') ? 'today' : (date('Y-m-d', $night) === date('Y-m-d', time() + 86400) ? 'tomorrow' : date('l', $night));
    return $day . ', ' . date('H:i', $night) . ' to ' . date('H:i', $night + MCC_SPRING_WATCH);
}

/** What being caught costs, said before anybody says yes. */
function spring_price_html(): string
{
    [$out, $in] = MCC_SPRING_PRICE;
    return "<p class='price'><b>If it goes wrong</b> it is {$out} minutes in a cell for anybody who was free, and {$in} more for anybody who was in there already. Only for those who said yes. If it comes off, anybody in on it who is inside that night walks out too.</p>";
}

/** The parts, as things to choose from. $gone are taken. */
function spring_parts_pick(array $gone = []): string
{
    $out = '';
    foreach (yard_words('night')['parts'] as $k => [$name, $what]) {
        $out .= isset($gone[$k]) ? "<label class='gone'><span><b>{$name}</b>" . e($gone[$k]) . ' has it.</span></label>' : "<label><input type='radio' name='part' value='{$k}' required /><span><b>{$name}</b>{$what}</span></label>";
    }
    return "<div class='pick'>{$out}</div>";
}

/** Nobody has asked, and nothing is started. */
function spring_start_html(array $ir, array $y): string
{
    $n = yard_words('night');
    $why = spring_bar($ir, $y);
    $out = "<p class='tell'>Eight people live at Blackmoor and are not going home. If one of them trusts you, you can ask if they would like to. It takes most of a day to get ready and about half an hour of one night, with up to three others, from both sides of the wall.</p>" . spring_price_html();
    if ($why !== null) {
        return $out . "<p class='not-yet'>" . e($why) . "</p><p><a class='btn ghost' href='inside.php'>Who is in there</a></p>";
    }
    $who = '';
    foreach (yard_words('folk') as $k => $f) {
        if (spring_may($y, $k)) {
            $who .= "<label><input type='radio' name='who' value='{$k}' required /><span>" . yard_face($k, 72) . '<b>' . e($f['name']) . '</b>' . e($f['night'][2]) . '</span></label>';
        }
    }
    $ways = '';
    foreach ($n['ways'] as $k => [$name, $what]) {
        $ways .= "<label><input type='radio' name='way' value='{$k}' required /><span><b>{$name}</b>{$what}</span></label>";
    }
    $nights = '';
    foreach (spring_watches() as $w) {
        $g = spring_guard($w);
        $nights .= "<option value='{$w}'>" . ucfirst(spring_when($w)) . ': ' . yard_person($g)['name'] . (spring_hard($g) < 0 ? ', ' . -spring_hard($g) . ' off every turn' : ', asleep') . '</option>';
    }
    return $out . spring_form('open', "<h4>Who</h4><div class='pick people'>{$who}</div><h4>Which way</h4><div class='pick'>{$ways}</div><h4>Your part</h4>" . spring_parts_pick() . "<h4>Which night</h4><p class='two'><label>The watch, and who has it <select name='night'>{$nights}</select></label></p><button class='big'>Tell them, " . money_formatter(spring_cost((int)$ir['level'])) . '</button><small>For the car, the rope, and the man who sells you both. You will need to be here on the night, or somebody will.</small>', [], 'open');
}

function spring_asked_html(array $r): string
{
    $n = yard_words('night');
    $gone = [];
    foreach (spring_crew((int)$r['spring']) as $c) {
        $c['part'] !== '' ? $gone[$c['part']] = $c['username'] : null;
    }
    return "<section class='asked'>" . yard_face((string)$r['who'], 88) . '<div><h4>' . e($r['username']) . ' wants to get ' . e(yard_person((string)$r['who'])['name']) . ' out</h4><p>' . $n['ways'][$r['way']][0] . ', ' . spring_when((int)$r['night']) . '. ' . e(yard_person(spring_guard((int)$r['night']))['name']) . ' will be on.</p>' . spring_price_html()
        . spring_form('answer', spring_parts_pick($gone) . '<button>I am in</button>', ['id' => $r['spring']], 'open') . spring_form('answer', "<button class='ghost' name='part' value='no'>I never heard about it</button>", ['id' => $r['spring']]) . '</div></section>';
}

/** Who has which part. */
function spring_crew_html(array $s, array $crew): string
{
    $rows = '';
    people_prime(array_keys($crew));
    $hired = spring_hired($s, $crew);
    foreach (yard_words('night')['parts'] as $k => [$name, , $hand]) {
        $has = array_filter($crew, fn (array $c): bool => $c['part'] === $k);
        if ($has) {
            $id = array_key_first($has);
            $rows .= '<li>' . art_face_img($id, 52) . "<div><b><a href='viewuser.php?u={$id}'>" . e($has[$id]['username']) . "</a></b><small>{$name}" . ($has[$id]['jail'] > 0 && $s['state'] !== 'done' ? ', and in there now' : '') . '</small></div></li>';
        } elseif (in_array($k, $hired, true)) {
            $rows .= "<li class='hand'><i aria-hidden='true'>?</i><div><b>{$hand}</b><small>{$name}. " . ($s['state'] === 'plan' ? 'Hired, unless somebody takes it.' : 'Hired.') . "</small></div></li>";
        }
    }
    foreach ($crew as $id => $c) {
        $rows .= $c['part'] === '' ? '<li>' . art_face_img($id, 52) . '<div><b>' . e($c['username']) . '</b><small>Asked. Has not said.</small></div></li>' : '';
    }
    return "<ul class='crew'>{$rows}</ul>";
}

function spring_plan_html(array $s, array $crew, int $me): string
{
    $n = yard_words('night');
    $mine = $crew[$me];
    $him = yard_person($s['who']);
    $guard = spring_guard($s['night']);
    $wait = $mine['next_at'] > time();
    $rows = '';
    $i = 0;
    [$energy, $nerve] = MCC_SPRING_ERRAND['careful'];
    [$qe, $qn] = MCC_SPRING_ERRAND['quick'];
    $in = $mine['jail'] > 0;
    foreach ($s['ready'] as $k => $r) {
        $t = $n['turns'][$k];
        $pips = '';
        for ($j = 0; $j < MCC_SPRING_READY; $j++) {
            $pips .= '<i' . ($j < $r ? " class='on'" : '') . '></i>';
        }
        $rows .= '<li><b>' . ++$i . '. ' . $t['name'] . "</b><span class='pips' role='img' aria-label='ready: {$r} of " . MCC_SPRING_READY . "'>{$pips}</span><span class='now-odds'>" . spring_odds(spring_parts($s, $crew, $k, 'steady')) . ' in 100</span><p>' . e(spring_say($t['why'], $s['who'])) . '</p>'
            . ($r >= MCC_SPRING_READY || $wait ? '' : spring_form('errand', '<b class=\'job-is\'>' . e($t[$in ? 'in' : 'out'][0]) . "</b><button class='ghost' name='how' value='careful'>Carefully, " . ($in ? "{$nerve} nerve" : "{$energy}% energy") . "</button><button class='ghost' name='how' value='quick'>Quickly, " . ($in ? "{$qn} nerve" : "{$qe}% energy") . '</button>', ['id' => $s['id'], 'turn' => $k])) . '</li>';
    }
    $open = $s['night'] <= time() && time() < $s['night'] + MCC_SPRING_WATCH;
    $hired = count(spring_hired($s, $crew));
    $cost = $hired * days_share(MCC_SPRING_HAND, $mine['level']);
    return "<section class='brief'>" . yard_face($s['who'], 96) . '<div><h4>' . e($him['name']) . ', by ' . lcfirst($n['ways'][$s['way']][0]) . '</h4><p>' . ucfirst(spring_when($s['night'])) . '. ' . e(yard_person($guard)['name']) . ' will be on' . (spring_hard($guard) < 0 ? ', which is ' . -spring_hard($guard) . ' off everything' : ', and will be asleep') . '. ' . ($s['talk'] === 0 ? 'Nobody is talking.' : "There is talk: {$s['talk']} of it, and each is " . -MCC_SPRING_ODDS['talk'] . ' off everything.') . '</p><p class=\'quiet\'>' . e($him['night'][2]) . '</p></div></section>'
        . ($open ? "<section class='go'><p>It is the night. The watch changes at " . date('H:i', $s['night'] + MCC_SPRING_WATCH) . '. Tell the others first: each turn waits ' . intdiv(MCC_SPRING_TURN, 60) . ' minutes for whoever has it, and then anybody may take it.</p>' . spring_form('now', "<button class='big'>Now" . ($cost > 0 ? ', and ' . money_formatter($cost) . ' for ' . ($hired === 1 ? 'the hired hand' : 'the hired hands') : '') . '</button>', ['id' => $s['id']]) . '</section>' : '')
        . "<h4>Five things to get ready</h4><p class='quiet'>" . ($wait ? 'You can be seen near it again at ' . date('H:i', $mine['next_at']) . '.' : 'One errand each, every ' . intdiv(MCC_SPRING_AGAIN, 3600) . ' hours. Each makes its turn ' . MCC_SPRING_ODDS['ready'] . ' points better. Quick work is talked about ' . MCC_SPRING_ERRAND['heard'] . ' times in 100.') . "</p><ol class='ready'>{$rows}</ol>
<h4>Who is in on it</h4>" . spring_crew_html($s, $crew)
        . ($s['by_id'] === $me ? spring_form('ask', "<label for='ask'>Ask somebody in</label><input id='ask' name='name' maxlength='25' placeholder='Name or number' autocomplete='off' required /><button class='ghost'>Ask them</button>", ['id' => $s['id']]) : '')
        . spring_price_html() . spring_form('leave', "<button class='ghost'>" . ($s['by_id'] === $me ? 'Call it off' : 'Walk away from it') . '</button>', ['id' => $s['id']]);
}

/** What has happened so far tonight: one line for each turn played. */
function spring_log_html(array $s, array $crew): string
{
    $out = '';
    $turns = spring_turns($s['way']);
    foreach ($s['log'] as $l) {
        if ($l[0] === 'door') {
            continue;
        }
        [$i, $how, $won, $by] = $l;
        $way = spring_scene($s, $i)[['steady' => 1, 'bold' => 2, 'sure' => 3][$how]];
        $out .= "<li class='" . ($won ? 'good' : 'bad') . "'><b>" . yard_words('night')['turns'][$turns[$i]]['name'] . '</b><p>' . e(spring_say(spring_scene($s, $i)[0], $s['who'])) . '</p><p><em>' . e(isset($crew[$by]) ? $crew[$by]['username'] : 'A hired hand') . ':</em> ' . e(spring_say($way[0], $s['who'])) . '. ' . e(spring_say($won ? $way[1] : $way[2], $s['who'])) . '</p></li>';
    }
    return $out !== '' ? "<h4>So far</h4><ol class='log'>{$out}</ol>" : '';
}

function spring_night_html(array $s, array $crew, int $me): string
{
    $n = yard_words('night');
    $turns = spring_turns($s['way']);
    $state = [];
    foreach ($s['log'] as $l) {
        $l[0] !== 'door' ? $state[$l[0]] = $l[2] ? 'good' : 'bad' : null;
    }
    $s['state'] === 'night' ? $state[$s['turn']] = 'now' : null;
    $out = spring_art($turns, $state, $s['way'], $s['trouble']) . "<dl class='facts'><div><dt>trouble</dt><dd>{$s['trouble']}</dd></div><div><dt>minutes in hand</dt><dd>{$s['spare']}</dd></div></dl>";
    if ($s['state'] === 'end') {
        $mine = $s['by_id'] === $me || $s['due'] <= time();
        $him = yard_person($s['who']);
        return $out . "<section class='turn'><h4>There are feet on the stairs</h4><p class='tell'>Everybody is through but the last few yards, and somebody has started to ring a bell. " . ($mine ? 'You have to say.' : e($crew[$s['by_id']]['username']) . ' has to say, or anybody, after ' . date('H:i', $s['due']) . '.') . '</p>'
            . spring_form('choose', "<div class='takes'><button name='what' value='hold'><b>I will hold the door</b><small>Everybody else gets away, and " . e($him['name']) . ' too. For you it is ' . MCC_SPRING_PRICE[$crew[$me]['jail'] > 0 ? 1 : 0] . ' minutes. Certain.</small></button>' . ($mine ? "<button class='ghost' name='what' value='run'><b>Everybody run</b><small>" . spring_run_odds($s) . " in 100. Or everybody is caught.</small></button><button class='ghost' name='what' value='leave'><b>Leave " . e($him['he'][1]) . '</b><small>Nobody is caught. ' . e(ucfirst($him['he'][0])) . ' will remember it. Certain.</small></button>' : '') . '</div>', ['id' => $s['id']]) . '</section>' . spring_log_html($s, $crew);
    }
    $turn = $turns[$s['turn']];
    $scene = spring_scene($s, $s['turn']);
    $whose = spring_whose($crew, $turn);
    $mine = $whose === $me || $whose === 0 || $s['due'] <= time();
    $ways = '';
    foreach (['steady' => 1, 'bold' => 2] as $how => $i) {
        $ways .= "<button name='how' value='{$how}'" . ($i > 1 ? " class='ghost'" : '') . '><b>' . e(spring_say($scene[$i][0], $s['who'])) . '</b><small>' . spring_odds(spring_parts($s, $crew, $turn, $how)) . ' in 100. ' . ($how === 'steady' ? 'One trouble if it fails.' : 'Two if it fails, one less if it does not.') . '</small></button>';
    }
    $ways .= "<button class='ghost' name='how' value='sure'" . ($s['spare'] < 1 ? ' disabled' : '') . '><b>' . e(spring_say($scene[3][0], $s['who'])) . '</b><small>' . ($s['spare'] < 1 ? 'No time left for it.' : 'Certain, and takes one of your minutes.') . '</small></button>';
    $parts = '';
    foreach (spring_parts($s, $crew, $turn, 'steady') as $k => $v) {
        $parts .= '<li><span>' . e($k) . '</span><b>' . ($v > 0 ? '+' : '&minus;') . abs($v) . '</b></li>';
    }
    $name = $whose === 0 ? $n['parts'][$n['turns'][$turn]['part']][2] : $crew[$whose]['username'];
    return $out . "<section class='turn'><h4>" . ($s['turn'] + 1) . '. ' . $n['turns'][$turn]['name'] . "</h4><p class='tell'>" . e(spring_say($scene[0], $s['who'])) . "</p><p class='quiet'>" . ($whose === $me ? 'This one is yours.' : ($whose === 0 ? 'This is ' . e($name) . '. Hired hands do what they are told, by any of you.' : ($mine ? e($name) . ' is not here. Somebody has to.' : 'This is for ' . e($name) . '. After ' . date('H:i', $s['due']) . ' anybody may do it. <a href="breakout.php">Look again</a>'))) . '</p>'
        . ($mine ? spring_form('act', "<div class='takes'>{$ways}</div>", ['id' => $s['id'], 'i' => $s['turn']]) . "<details><summary>Where the steady odds come from</summary><ul class='sum'>{$parts}</ul></details>" : '') . '</section>' . spring_log_html($s, $crew) . '<h4>Who is in on it</h4>' . spring_crew_html($s, $crew);
}

/** How it went, for those who were in on it. */
function spring_done_html(array $s, array $crew): string
{
    if ($s['ending'] === '') {
        return "<p class='tell'>It never came to a night. That happens to most of them.</p>";
    }
    $state = [];
    foreach ($s['log'] as $l) {
        $l[0] !== 'door' ? $state[$l[0]] = $l[2] ? 'good' : 'bad' : null;
    }
    [$title, $words] = spring_told($s, $crew);
    return spring_art(spring_turns($s['way']), $state, $s['way'], $s['ending'] === 'clean' ? 0 : $s['trouble']) . "<section class='ending'>" . yard_face($s['who'], 112) . '<div><h3>' . e($title) . "</h3><p class='tell'>" . e($words) . '</p></div></section>' . str_replace('So far', 'How it went', spring_log_html($s, $crew)) . '<h4>Who was in on it</h4>' . spring_crew_html($s, $crew);
}
