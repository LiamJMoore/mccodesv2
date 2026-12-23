<?php
declare(strict_types=1);

/** LMCodes: the page of the machine that runs the grid, in pieces (operator.php). The rules are in Operator.php, the drawings in OperatorArt.php. */

/** What it can be asked: key => the words on the button. Asking changes nothing. */
const MCC_OP_ASKS = ['hz' => 'What is it like out there?', 'me' => 'What do you know about me?', 'dark' => 'Who goes dark next?', 'want' => 'What do you want?', 'lie' => 'Do you lie?', 'six' => 'Who did this before you?'];

/** Its answer. Everything it says about a player it says to that player alone, and all of it is in their own figures. */
function operator_answer(string $what, array $ir, array $c, array $mine, array $grid, ?array $order): string
{
    $v = operator_book('voice')['ask'];
    $day = living_day();
    $say = fn (array $list): string => operator_turn($list, $day, $what . $c['id']);
    switch ($what) {
        case 'hz':
            return number_format($grid['hz'], 2) . ' beats a second, and it ought to be fifty. The city wants ' . number_format($grid['demand']) . ' megawatts, and I can lay hands on ' . number_format($grid['supply']) . '. ' . $grid['why'] . ' '
                . operator_say($grid['state']);
        case 'dark':
            $key = (string)array_key_first($order['order'] ?? []);
            return $key === '' ? 'Nobody, I hope.' : 'By the list as it stands, ' . MCC_OP_BLOCKS[$key][1] . ($c['cut_at'] > 0 ? '. If I should have to, it would be on ' . date('l', $c['cut_at']) . ', at ' . date('H:i', $c['cut_at']) . '.' : '. I have no evening down for it.')
                . ($key === 'ward' ? ' I have read the standing orders about hospitals out loud to an empty room. It is your list. I only ask you to look at it again.' : ' I would be obliged if you all had a word with each other first.');
        case 'lie':
            return $say($v['lie'][$c['candour'] < 40 ? 0 : ($c['candour'] < 62 ? 1 : 2)]);
        case 'want':
            return $say($v['want'][$c['chapter']]);
        case 'six':
            return $say($v['six']);
    }
    $did = progress_all((int)$ir['userid']);
    $n = fn (string $k): int => (int)($did[$k] ?? 0);
    $some = fn (int $x, string $one, string $many): string => $x === 1 ? "one {$one}" : number_format($x) . " {$many}";
    $facts = ['You are at this moment in ' . city_name((int)$ir['location']) . ', near a socket.'];
    foreach ([
        ['crimes', fn (int $x): string => 'I have you down for ' . $some($x, 'crime', 'crimes') . '. The police have you down for fewer, and I have not liked to correct them.'],
        ['cars_stolen', fn (int $x): string => 'You have taken ' . $some($x, 'car', 'cars') . ' that I know of. Two of the street lamps saw it, and they are mine.'],
        ['fights_won', fn (int $x): string => 'You have won ' . $some($x, 'fight', 'fights') . '. I see it as a dip in the lights where somebody fell on a switch.'],
        ['courses', fn (int $x): string => 'You have finished ' . $some($x, 'course', 'courses') . '. There was a lamp on late for each of them. I was glad to be of use.'],
        ['travel', fn (int $x): string => 'You have gone away ' . $some($x, 'time', 'times') . ', and left something on, every single time.'],
        ['barrels', fn (int $x): string => 'You have sold ' . $some($x, 'barrel', 'barrels') . ' of something that needs keeping warm. I supply the warm.'],
        ['gym', fn (int $x): string => 'The lights at the gym know you by the noise.'],
    ] as [$k, $line]) {
        if ($n($k) > 0) {
            $facts[] = $line($n($k));
        }
    }
    if ($mine['days'] > 0) {
        $facts[] = 'You have read ' . $some($mine['days'], 'sheet', 'sheets') . ' of mine, and been right about ' . ($mine['caught'] === 0 ? 'none' : number_format($mine['caught'])) . '. I do not mind which. I like the company.';
    }
    $how = operator_manner($mine['card']);
    if ($how !== '') {
        $facts[] = 'On your card, where it says name, I have put: ' . operator_book('scenes')['calls'][$how][0] . '.';
    }
    $at = $day % count($facts);
    return $facts[$at] . (count($facts) > 1 ? ' ' . $facts[($at + 1) % count($facts)] : ' That is all there is. You keep yourself to yourself, and I respect it.');
}

/** The cabinet, what it is saying, and what it can be asked. */
function operator_front(array $ir, ?array $c, array $mine, ?array $order, string $ask, int $now): string
{
    $on = operator_on();
    $grid = operator_grid($now);
    $mood = operator_mood($on, $now);
    $gone = $mood === 'gone';
    $asked = isset(MCC_OP_ASKS[$ask]) && $c !== null && $c['state'] === 'on' ? $ask : '';
    $says = $asked !== '' ? operator_answer($asked, $ir, $c, $mine, $grid, $order) : operator_say('', $now);
    $out = "<section class='op-front'>" . operator_face($mood, (float)$grid['hz'], $on['reach'] ?? 45, $on['candour'] ?? 50, $on['cut'] ?? [])
        . "<div class='op-strip' id='says'>" . ($asked !== '' ? '<p class="op-asked">' . e(MCC_OP_ASKS[$asked]) . '</p>' : '') . '<p>' . e($says) . '</p><small>' . ($gone ? 'Found by the last person out' : 'Margin, ' . date('H:i', $now) . ', at ' . number_format($grid['hz'], 2)) . '</small></div>';
    if ($c !== null && $c['state'] === 'on') {
        $out .= "<nav class='op-asks' aria-label='Ask it something'>";
        foreach (MCC_OP_ASKS as $k => $words) {
            $out .= "<a href='operator.php?ask={$k}#says'" . ($k === $asked ? " aria-current='true'" : '') . '>' . $words . '</a>';
        }
        $out .= '</nav>';
    }
    if ($on !== null && $on['state'] === 'on') {
        $out .= "<dl class='op-dials'><div><dt>The left dial: what it may do without asking</dt><dd>" . operator_reach_words($on['reach']) . " <i>{$on['reach']}</i></dd></div><div><dt>The right dial: how straight it is with you</dt><dd>" . operator_candour_words($on['candour']) . " <i>{$on['candour']}</i></dd></div></dl><p class='op-rule op-how'>Your answers turn the left dial. Sheets read rightly turn the right one up, and wrong ones, or none at all, turn it down. Both have a say in how this ends.</p>";
    }
    $does = '';
    foreach (operator_does() as [$words]) {
        $does .= '<li>' . e($words) . '</li>';
    }
    return $out . ($does !== '' ? "<ul class='op-does' aria-label='What it is doing to the city'>{$does}</ul>" : '') . '</section>';
}

/** How the chapter begins: from the last answer, or from how the last commission ended. */
function operator_since(array $c): string
{
    if ($c['chapter'] === 1) {
        return operator_book('story')['open'][$c['before']] ?? operator_book('story')['open'][''];
    }
    $was = $c['picks'][$c['chapter'] - 1] ?? null;
    $ch = operator_chapter($c['story'], $c['chapter'] - 1);
    return $was === null ? '' : (isset($was['how']) ? ($ch['trial'][$was['how']] ?? '') : ($ch[3][$was['pick']][4] ?? ''));
}

function operator_story_html(array $c, int $now): string
{
    [$title, $paras] = operator_chapter($c['story'], $c['chapter']);
    $steps = '';
    for ($i = 1; $i <= 6; $i++) {
        $steps .= '<i' . ($i < $c['chapter'] ? " class='past'" : ($i === $c['chapter'] ? " class='on'" : '')) . '></i>';
    }
    $soon = $c['chapter_began'] + MCC_OP_LEAST[$c['chapter']] * 86400;
    $done = $c['signed'] >= $c['need'];
    $p = min(100, intdiv(100 * $c['signed'], max(1, $c['need'])));
    $when = fn (int $at): string => $at - $now < 86400 ? ($at <= $now ? 'any moment now' : 'at ' . date('H:i', $at)) : 'on ' . date('l', $at);
    return "<article class='op-chapter'><div class='op-plate'>" . operator_picture(operator_scene_of($c['story'], $c['chapter'])) . "</div><header><p class='op-steps' aria-label='Chapter {$c['chapter']} of 6'>{$steps}</p><h4>" . e($title) . "</h4></header>
        <div class='op-read'><p class='op-since'>" . e(operator_since($c)) . '</p><p>' . implode('</p><p>', array_map(e(...), $paras)) . "</p></div>
        <div class='op-signed'><div class='op-bar' role='progressbar' aria-label='Sheets read' aria-valuemin='0' aria-valuemax='100' aria-valuenow='{$p}'><i style='--v:{$p}%'></i></div><p><b>{$c['signed']} of {$c['need']} sheets</b> read in this chapter. " . ($done ? 'That is enough. The page turns ' . $when(min($soon, $c['chapter_ends'])) . '.' : 'With enough of them the page turns ' . $when($soon) . '. If nobody reads them it turns ' . $when($c['chapter_ends']) . ' anyway, and Margin fills in the rest.') . '</p></div></article>';
}

/** Today's sheet: to be read, or as it was handed in. */
function operator_sheet_html(array $c, array $ir, ?array $check, int $now): string
{
    $day = living_day($now);
    $uid = (int)$ir['userid'];
    $s = operator_sheet($c['id'], $uid, $day);
    $done = $check !== null;
    $rows = '';
    foreach (MCC_OP_ROWS + [MCC_OP_SOUND => ['Nothing is wrong. It all adds up', 'check', 0]] as $k => [$name, $icon, $price]) {
        $row = $s['rows'][$k] ?? null;
        $note = match ($k) {
            'total' => 'and wanted, ' . $s['ask'], 'reserve' => 'and ready to run', MCC_OP_SOUND => '',
            'store' => "rated for {$row['of']}, with {$row['left']} MWh in " . ($row['left'] === 1 ? 'it' : 'them') . ", at \${$price}", 'sun' => "rated for {$row['of']}, free", 'wind' => "rated for {$row['of']}, free", default => "rated for {$row['of']}, at \${$price}",
        };
        $mark = !$done ? '' : ($k === $s['answer'] ? ' is' : ($k === $check['pick'] ? ' no' : ''));
        $in = "<span class='op-name'>" . ui_icon($icon, 20) . "<b>{$name}</b>" . ($note !== '' ? "<small>{$note}</small>" : '') . '</span><span class="op-mw">' . ($row === null ? '' : number_format($row['mw']) . ' <small>MW</small>') . '</span>';
        $rows .= $done ? "<div class='op-row{$mark}'><i>" . ($mark === ' is' ? ui_icon('check', 20) : ($mark === ' no' ? ui_icon('ban', 20) : '')) . "</i>{$in}</div>" : "<label class='op-row'><input type='radio' name='row' value='{$k}' required />{$in}</label>";
    }
    $cost = operator_cost((int)$ir['maxenergy']);
    $poor = (int)$ir['energy'] < $cost;
    $pay = operator_pay((int)$ir['level']);
    $rules = '';
    foreach (MCC_OP_RULES as [$what, $why]) {
        $rules .= "<li><b>{$what}</b>, {$why}</li>";
    }
    $head = "<header><b>Half hour from {$s['hour']}</b><span>{$s['when']}</span><span>Wanted: <b>" . number_format($s['ask']) . ' MW</b></span></header>';
    $foot = $done
        ? "<p class='op-verdict'><b>" . ((int)$check['ok'] === 1 ? 'You had it.' : 'It was ' . ($s['answer'] === MCC_OP_SOUND ? 'a good sheet.' : lcfirst(MCC_OP_ROWS[$s['answer']][0]) . '.')) . '</b> ' . e($s['why']) . '</p>'
        : "<div class='op-hand'><button" . ($poor ? ' disabled' : '') . ">Hand it in</button><p>{$cost} energy. " . ($pay > 0 ? money_formatter($pay) . ' if you are right. ' : 'Paid from level ' . MCC_OP_PAID_FROM . '. ') . ($poor ? '<b>You are too tired to read it.</b>' : 'You get one go at it.') . '</p></div>';
    return "<section class='op-sheet' id='sheet'><div class='op-lead'><h4>Tonight's sheet</h4><p>" . ($done ? 'Read, and signed for. Tomorrow there is another.' : 'Every day Margin hands you its sums for one half hour, and most days one line of them is wrong. It says that this is so you will look. Find the line, or say that there is none.') . "</p><details" . ($c['chapter'] === 1 && !$done ? ' open' : '') . "><summary>What is always true of a good one</summary><ol>{$rules}</ol></details></div>"
        . ($done ? "<div class='op-paper'>{$head}<div class='op-rows'>{$rows}</div>{$foot}</div>" : play_form('operator.php', 'operator_read', "{$head}<fieldset class='op-rows'><legend>Which line is wrong?</legend>{$rows}</fieldset>{$foot}", ['do' => 'read', 'season' => $c['id'], 'day' => $day], 'op-paper')) . '</section>';
}

/** The question, and once somebody has answered it, how it stands and what the parts of the city say. */
function operator_question_html(array $c, array $mine, string $voted): string
{
    [, , $ask, $picks] = operator_chapter($c['story'], $c['chapter']);
    $may = $mine['days'] > 0;
    $count = $voted !== '' ? operator_count($c) : null;
    $sides = '';
    foreach ($picks as $k => [$words, $why]) {
        $p = $count === null ? 0 : (int)round(100 * $count['all'][$k] / max(1, $count['sum']));
        $sides .= "<div class='op-side k-{$k}" . ($voted === $k ? ' mine' : '') . "'><b>" . e($words) . '</b><p>' . e($why) . '</p>' . ($count !== null ? "<p class='op-share'><i style='--v:{$p}%'></i><strong>{$p}%</strong> " . $count['all'][$k] . ' ' . ($count['all'][$k] === 1 ? 'voice' : 'voices') . ', ' . $count['players'][$k] . ' of them players</p>' : '')
            . ($voted === $k ? "<p class='op-yours'>" . ui_icon('check', 18) . ' This is what you said</p>' : "<button name='pick' value='{$k}'" . ($may ? '' : ' disabled') . '>' . ($voted === '' ? 'Say this' : 'Change to this') . '</button>') . '</div>';
    }
    $folk = '';
    foreach ($count['blocks'] ?? [] as $k => $b) {
        $for = $b['pick'] === 'a';
        $line = $b['pick'] === 'c' ? operator_book('voice')['both'][$k] : operator_book('voice')['block'][$k][$for ? 0 : 1];
        $folk .= "<li class='k-{$b['pick']}'>" . ui_icon(MCC_OP_BLOCKS[$k][5], 20) . '<div><b>' . MCC_OP_BLOCKS[$k][0] . '</b> <span>' . ['a' => 'for the machine', 'b' => 'for the streets', 'c' => 'for both'][$b['pick']] . '</span><p>' . e($line) . '</p></div></li>';
    }
    $rule = $c['chapter'] === 5 ? 'It is counted when the page turns.' : 'It is counted when the page turns. One answer has to be ' . MCC_OP_AHEAD . ' voices ahead, or it goes the careful way: ' . ($c['chapter'] === 6 ? 'two hands' : 'to the streets') . '.';
    return "<section class='op-ask' id='question'><h4>" . e($ask) . '</h4><p class="op-rule">' . ($may ? "One voice each, and you can change your mind. {$rule}" : 'Read a sheet first: a voice is for people who have looked. ' . $rule) . '</p>'
        . play_form('operator.php', 'operator_say', "<div class='op-sides n" . count($picks) . "'>{$sides}</div>", ['do' => 'say', 'season' => $c['id'], 'chapter' => $c['chapter']])
        . ($folk !== '' ? "<h5>What the rest of the city says</h5><ul class='op-folk'>{$folk}</ul>" : '') . '</section>';
}

/** What it says to the player alone. */
function operator_talk_html(array $c, int $userid, array $mine): string
{
    $t = operator_talk($c, $userid, $mine);
    $out = "<section class='op-talk' id='line'><h4>On your own line</h4><div class='op-lines'>" . ($t['before'] !== '' ? '<p>' . e($t['before']) . '</p>' : '') . '<p>' . e($t['says']) . '</p>';
    if ($t['said'] !== null) {
        [$words, , $reply] = $t['answers'][$t['said']];
        return $out . "<p class='me'>" . e($words) . '</p><p>' . e($reply) . '</p></div></section>';
    }
    $buttons = '';
    foreach ($t['answers'] as $i => [$words]) {
        $buttons .= "<button class='ghost' name='n' value='{$i}'>" . e($words) . '</button>';
    }
    return $out . '</div>' . play_form('operator.php', 'operator_line', $buttons, ['do' => 'line', 'season' => $c['id'], 'chapter' => $c['chapter']], 'op-answers') . '<p class="op-rule">Nobody else hears this, and nothing hangs on it. It does remember.</p></section>';
}

/** Who goes dark first. */
function operator_list_html(array $c, array $o, array $mine, ?array $own): string
{
    $rows = '';
    $i = 0;
    $may = $mine['days'] > 0;
    $n = max(1, $o['players'] + $o['residents']);
    foreach ($o['order'] as $k => $x) {
        $i++;
        $b = MCC_OP_BLOCKS[$k];
        $dark = operator_dark($k);
        $radio = fn (string $name, string $say): string => "<label class='op-pick'><input type='radio' name='{$name}' value='{$k}' required" . (($own[$name] ?? '') === $k ? ' checked' : '') . ($may ? '' : ' disabled') . " /><span>{$say}<span class='vh'>: {$b[0]}</span></span></label>";
        $rows .= '<li' . ($dark ? " class='dark'" : '') . "><b class='op-n'>{$i}</b>" . ui_icon($b[5], 24) . "<div><b>{$b[0]}</b>" . ($dark ? " <em>dark now</em>" : ($x['just'] ? ' <em>had its turn last</em>' : '')) . "<small>{$b[4]}</small><span class='op-tug' aria-label='{$x['first']} want it first, {$x['last']} want it last'><i style='--v:" . (int)round(100 * $x['first'] / $n) . "%'></i><s style='--v:" . (int)round(100 * $x['last'] / $n) . "%'></s></span></div>" . $radio('first', 'First') . $radio('last', 'Last') . '</li>';
    }
    $next = $c['cut_at'] > 0 ? 'The next short evening is expected on ' . date('l', $c['cut_at']) . ' at ' . date('H:i', $c['cut_at']) . '. ' : '';
    return "<section class='op-list' id='list'><h4>If somebody has to go dark</h4><p>{$next}Whoever is at the top goes, for three hours. Whoever went last time goes to the back. The order is everybody's own two answers added together: " . ($o['players'] === 1 ? '1 player' : number_format($o['players']) . ' players') . ' and ' . $o['residents'] . ' residents so far.</p>'
        . play_form('operator.php', 'operator_list', "<ol>{$rows}</ol><div class='op-hand'><button" . ($may ? '' : ' disabled') . '>' . ($own === null ? 'Put my name to it' : 'Change mine') . '</button><p>' . ($may ? 'Pick one to go first and one to go last.' : 'Read a sheet first.') . '</p></div>', ['do' => 'list', 'season' => $c['id'], 'chapter' => $c['chapter']]) . '</section>';
}

/** What has been going on, and what the city has said so far. */
function operator_log_html(array $c): string
{
    global $db;
    $li = '';
    foreach ($db->all('SELECT `l`.*, `u`.`username` FROM `v4_operator_log` AS `l` LEFT JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` WHERE `l`.`season` = ? ORDER BY `l`.`id` DESC LIMIT 14', [$c['id']]) as $l) {
        $who = (int)$l['userid'] > 0 ? ($l['username'] !== null ? plate_name((int)$l['userid'], (string)$l['username']) . ' ' : 'Somebody ') : '';
        $li .= "<li class='t-" . e($l['tone']) . "'><time>" . date('D H:i', (int)$l['at']) . "</time><span>{$who}" . e($l['text']) . '</span></li>';
    }
    return "<section class='op-log'><h4>The log</h4><ol>{$li}</ol></section>";
}

function operator_so_far(array $c): string
{
    $li = '';
    foreach ($c['picks'] as $n => $p) {
        [$title, , $ask, $picks] = operator_chapter($c['story'], (int)$n);
        $said = isset($p['how']) ? ['kept' => 'Hands in pockets. It kept its night', 'used' => 'Hands in pockets. It had its night', 'pulled' => 'Somebody pulled the lever'][$p['how']] : $picks[$p['pick']][0];
        $li .= "<li><b>{$n}. " . e($title) . '</b><span>' . e($ask) . '</span><strong>' . e($said) . ", {$p['share']}%" . ($p['close'] ? ', too close, so the careful way' : '') . '</strong></li>';
    }
    return $li === '' ? '' : "<section class='op-far'><h4>What the city has said</h4><ol>{$li}</ol></section>";
}

/** The commissions there have been. */
function operator_past(int $but): string
{
    global $db;
    $b = operator_book('story');
    $li = '';
    foreach ($db->all("SELECT `id`, `story`, `ending`, `closed_at`, `picks`, (SELECT COUNT(*) FROM `v4_operator_people` WHERE `season` = `v4_operator`.`id` AND `days` > 0) AS `people` FROM `v4_operator` WHERE `ending` <> '' AND `id` <> ? ORDER BY `id` DESC LIMIT 8", [$but]) as $o) {
        if (isset($b['ends'][$o['ending']], $b['after'][$o['story']])) {
            $kept = (json_decode((string)$o['picks'], true) ?: [])[4]['pick'] ?? 'a';
            $li .= '<li><b>' . e($b['ends'][$o['ending']][0]) . '</b> <small>' . e($b['stories'][$o['story']]['name']) . ', ' . date('F Y', (int)$o['closed_at']) . ', ' . ((int)$o['people'] === 1 ? 'one person' : number_format((int)$o['people']) . ' people') . '</small><p>' . e($b['after'][$o['story']][$kept] ?? '') . '</p></li>';
        }
    }
    return $li === '' ? '' : "<section class='op-past'><h4>How it has gone before</h4><ul>{$li}</ul></section>";
}

/** It is over: which of the six it was. */
function operator_end_html(array $c, ?array $owed, int $now): string
{
    $b = operator_book('story');
    $end = $b['ends'][$c['ending']];
    $strip = '';
    if ($owed !== null) {
        [$name, $card] = operator_book('scenes')['calls'][operator_manner((string)$owed['card'])];
        $strip = "<section class='op-card'><p>" . e(ucfirst($name)) . '. ' . (int)$owed['days'] . ' sheets, ' . (int)$owed['caught'] . ' of them right.</p><p>' . e($card) . '</p>' . play_form('operator.php', 'operator_take', '<button>Take the strip, and ' . MCC_OP_GOLD . ' gold</button>', ['do' => 'take', 'season' => $owed['season']]) . '</section>';
    }
    $next = $c['closed_at'] + MCC_OP_REST * 86400;
    return "<article class='op-chapter op-end'><div class='op-plate'>" . operator_picture($c['ending']) . '</div><header><h4>' . e($end[0]) . "</h4></header><div class='op-read'><p>" . e($end[1]) . "</p><p class='op-since'>" . e($b['after'][$c['story']][$c['picks'][4]['pick'] ?? 'a']) . "</p></div></article>{$strip}<p class='op-rule'>" . (in_array($c['ending'], ['night', 'gone'], true) ? 'Somebody will want it back' : 'The paper will want signing again') . ' ' . ($next > $now ? 'around ' . date('l j F', $next) : 'any day now') . '.</p>';
}

/** A strip from a commission that is over while another is running: the same thing to take, small. */
function operator_owed_html(array $owed): string
{
    [$name, $card] = operator_book('scenes')['calls'][operator_manner((string)$owed['card'])];
    return "<section class='op-card'><p>From the last time, " . e(operator_book('story')['ends'][$owed['ending']][0]) . '. ' . e(ucfirst($name)) . ', ' . (int)$owed['days'] . ' sheets.</p><p>' . e($card) . '</p>' . play_form('operator.php', 'operator_take', '<button>Take the strip, and ' . MCC_OP_GOLD . ' gold</button>', ['do' => 'take', 'season' => $owed['season']]) . '</section>';
}

/** For administrators, at the foot of the page. */
function operator_staff_html(?array $c): string
{
    $b = fn (string $v, string $say, string $what): string => "<button class='ghost' name='lever' value='{$v}'>{$say}</button> <span>{$what}</span><br />";
    return "<details class='op-staff'><summary>Staff</summary>" . play_form('operator.php', 'operator_lever', operator_shut() ? $b('start', 'Start it', 'A new commission begins.') : $b('turn', 'Turn the page now', $c !== null && $c['state'] === 'rest' ? 'The next commission begins.' : 'The voices are counted as they are, and the story moves on.') . $b('stop', 'Stop it', 'The story ends without an ending, and nothing begins until it is started here.'), ['do' => 'lever', 'at' => $c === null ? '0' : "{$c['id']}.{$c['chapter']}.{$c['state']}"]) . '</details>';
}

/** For the home page: a new question that this player has not been told about costs a query, so it only says what everybody can see. No query. */
function operator_home(array $ir): string
{
    $on = operator_on();
    if ($on === null || $on['state'] !== 'on') {
        return '';
    }
    [$title, , $ask] = operator_chapter($on['story'], $on['chapter']);
    return "<section class='hap" . ($on['cut'] !== [] ? ' on' : '') . "' aria-label='Margin, who runs the grid'><div class='hap-next'>" . ui_icon('bolt', 20) . '<p><b>' . e($title) . '</b> <small>' . e($ask) . " <a href='operator.php'>Margin would like to know</a>.</small></p><p class='hap-clock'></p></div></section>";
}
