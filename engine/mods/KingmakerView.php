<?php
declare(strict_types=1);

/**
 * LMCodes: what is shown of the Kingmakers: kingmaker.php, and a panel on a resident's profile. The rules are in Kingmaker.php.
 */

/** What each thing to do is called, what it is, and what the button says. */
const MCC_KING_SAY = [
    'endorse' => ['Speak for them', 'You say it out loud, and your name goes with it. If they have no seat today, and are in one five days after it lands, people remember that you said so.', 'Put your name to it'],
    'favour' => ['Run them an errand', 'Nobody hears about it but them. They owe you one afterwards.', 'Run the errand'],
    'quiet' => ['Have a quiet word put in', 'Your climber says it, not you, and it costs you a favour they owe. One time in ten it is traced to you.', 'Have it said'],
    'leak' => ['Pass on something true', 'It has to have happened, and lately. One time in four they find out who told it.', 'Pass this on'],
    'sold' => ['Sold', '', ''], 'brought' => ['Brought to them', '', ''],
];
/** Whether a climber will remember who carried them, as far as anybody can tell by looking: up to this many in a hundred. */
const MCC_KING_SIGNS = [10 => 'Asks after your health, and waits for the answer.', 22 => 'Buys their round. Usually.', 38 => 'Has started to say "I" where it used to be "we".', 55 => 'Looks at the door when you come through it.', 100 => 'Has stopped meeting your eye.'];
const MCC_KING_HOW = ['rose' => 'got there', 'forgot' => 'got there, and forgot you', 'fell' => 'lost what they had', 'sold' => 'was sold by you', 'left' => 'was left to it', 'gone' => 'left the city'];

function king_sign(int $risk): string
{
    foreach (MCC_KING_SIGNS as $to => $say) {
        if ($risk <= $to) {
            return $say;
        }
    }
    return '';
}

function king_link(int $id, string $name): string
{
    return "<a href='viewuser.php?u={$id}'>" . e(text_from_html($name)) . '</a>';
}

/** How much is left of a person's two acts today. */
function king_left(array $today): int
{
    return max(0, MCC_KING_ACTS_DAY - $today['n']);
}

/** An empty chair, and somebody standing behind it. $on: whether anybody sits in it; $behind: whether the one behind is you. */
function king_art(bool $on, bool $behind): string
{
    return "<svg class='km-art' viewBox='0 0 300 260' preserveAspectRatio='xMidYMid slice' aria-hidden='true'><path d='M0 226h300v34H0z' fill='#1A1411'/><path d='M46 0h208l34 226H12z' fill='#241A17'/><path d='M96 0h108l22 226H74z' fill='#33231C'/>"
        . ($behind ? "<g fill='#0C0A0A'><path d='M172 74c0-16 11-27 25-27s25 11 25 27c0 13-6 23-14 28v8c26 5 38 20 40 48l4 68H146l4-68c2-28 14-43 36-48v-8c-8-5-14-15-14-28z'/><path d='M164 56h66l-8-7-5-24c-10-6-30-6-40 0l-5 24z'/></g><path d='M212 72l6 1' stroke='#E3B53A' stroke-width='3' stroke-linecap='round'/>" : '')
        . "<g><path d='M92 92c0-22 16-36 38-36s38 14 38 36v84H92z' fill='#6E2B22'/><path d='M101 94c0-17 12-28 29-28s29 11 29 28v72h-58z' fill='#8A3A2D'/><g fill='#5A2119'><circle cx='117' cy='92' r='3'/><circle cx='143' cy='92' r='3'/><circle cx='130' cy='110' r='3'/><circle cx='117' cy='128' r='3'/><circle cx='143' cy='128' r='3'/></g><path d='M80 168h100v22H80z' fill='#A14836'/><path d='M74 138h16v52H74zM170 138h16v52h-16z' fill='#5E241C'/><path d='M70 132h24v10H70zM166 132h24v10h-24z' fill='#C39A45'/><path d='M82 190h10v42H82zM168 190h10v42h-10z' fill='#3A1712'/></g>"
        . ($on ? "<g fill='#15110F'><path d='M112 96c0-13 8-22 18-22s18 9 18 22c0 10-4 17-10 21v7c18 4 25 14 26 32l2 24h-72l2-24c1-18 8-28 26-32v-7c-6-4-10-11-10-21z'/><path d='M98 178h64l6 50h-22l-6-32h-20l-6 32H92z'/></g>" : "<path d='M104 160c10-6 40-6 52 0l-2 6h-48z' fill='#B9563F'/>") . '</svg>';
}

/** The forms for one resident, on their own part of the page and nowhere else. $r: king_resident(). */
function king_about(array $me, array $k, ?array $c, array $r, array $seats, array $places, array $today, string $token): string
{
    global $db;
    [$player, $who] = [$k['userid'], (int)$r['userid']];
    $name = text_from_html((string)$r['username']);
    $first = e(explode(' ', $name)[0]);
    $seat = $seats[$who] ?? null;
    [$place, $of, $clout] = $places[$who] ?? [0, 0, 0];
    $bond = resident_bond_of($who, $player);
    $owes = array_column($db->all('SELECT `resident`, `owed` FROM `v4_king_owed` WHERE `userid` = ? AND `resident` IN (?, ?)', [$player, $who, $k['climber']]), 'owed', 'resident');
    $owed = (int)($owes[$who] ?? 0);
    $said = ($today['said'][$who] ?? []) + ['for' => false, 'against' => false];
    $left = king_left($today);
    $done = in_array($who, $today['who'], true);
    $own = $k['climber'] === $who;
    $out = "<section class='km-one' id='about'><header>" . art_face_img($who, 84) . '<div><h4>' . king_link($who, $name) . '</h4><p>' . ($seat !== null ? e(ucfirst($seat['name'])) . '. ' : '') . "Level {$r['level']}, " . e(lcfirst(resident_words()['trades'][$r['trade']][0])) . ($place > 0 ? '. Clout ' . number_format($clout) . ', ' . king_nth($place) . ' of ' . number_format($of) . ' in ' . text_show(city_name((int)$r['home'])) : '') . '.</p><p class="quiet">' . e(resident_feels((int)$bond['standing'])) . ($owed > 0 ? '. Owes you ' . ($owed === 1 ? 'a favour' : "{$owed} favours") : '') . '.</p></div></header>';
    if ($own) {
        $out .= "<p class='km-own'>This is your climber.</p>";
    } else {
        $out .= "<div class='km-act lead'><div><b>Stand behind {$first}</b><p>One resident at a time, for three days at least. When they rise, and by then you have been behind them for three days and done three things for them, so does your word. When they fall, that is remembered too." . ($k['climber'] > 0 ? ' You would be leaving the one you have.' : '') . '</p></div>' . play_form('kingmaker.php', 'kingmaker', '<button>Stand behind them</button>', ['do' => 'back', 'who' => $who], '', $token) . '</div>';
    }
    if ($left === 0 || $done) {
        return $out . "<p class='km-none'>" . ($done ? "You have done something about {$first} today. The city wants a night to think about it." : 'You have said enough for one day. Come back tomorrow, when people have missed your voice.') . '</p></section>';
    }
    $act = fn (string $do, string $more, string $form): string => "<div class='km-act'><div><b>" . MCC_KING_SAY[$do][0] . '</b><p>' . MCC_KING_SAY[$do][1] . $more . "</p></div>{$form}</div>";
    $form = fn (string $do, int $ref = 0, string $class = ''): string => play_form('kingmaker.php', 'kingmaker', '<button' . ($class !== '' ? " class='{$class}'" : '') . '>' . MCC_KING_SAY[$do][2] . '</button>', ['do' => $do, 'who' => $who, 'ref' => $ref], '', $token);
    $heard = ' <em>Somebody has done as much today already, so the city will not hear it twice.';
    $out .= '<h5>For them</h5>' . $act('endorse', $said['for'] ? $heard . ' They will.</em>' : '', $form('endorse')) . $act('favour', ' It takes ' . king_energy($me) . ' energy.' . ($said['for'] ? $heard . ' They still owe you for it.</em>' : ''), $form('favour'));
    if ($own) {
        return $out . '</section>';
    }
    $out .= '<h5>Against them</h5>';
    if ($c !== null && king_in_the_way($c, $r)) {
        $out .= $act('quiet', $said['against'] ? $heard . '</em>' : '', (int)($owes[$k['climber']] ?? 0) > 0 ? $form('quiet', 0, 'ghost') : "<small class='km-why'>Your climber owes you nothing yet</small>");
    }
    $stories = king_stories($who);
    if (king_grudge($k, $who)) {
        array_unshift($stories, ['id' => 0, 'at' => $k['grudge_at'], 'text' => 'What you know yourself, from when you carried them.']);
    }
    $out .= "<div class='km-act'><div><b>" . MCC_KING_SAY['leak'][0] . '</b><p>' . MCC_KING_SAY['leak'][1] . ($said['against'] ? $heard . '</em>' : '') . '</p>';
    if (!$stories) {
        return $out . "<p class='km-none'>There is nothing on {$first} that is true, recent and not told already. Either they are careful, or nobody has been looking.</p></div></div></section>";
    }
    $out .= "<ul class='km-stories'>";
    foreach ($stories as $s) {
        $out .= '<li><p>' . e($s['text']) . ' <small>' . talk_when($s['at']) . '</small></p>' . $form('leak', $s['id'], 'ghost') . '</li>';
    }
    return $out . '</ul></div></div></section>';
}

function king_nth(int $n): string
{
    return number_format($n) . ($n % 100 >= 11 && $n % 100 <= 13 ? 'th' : ([1 => 'st', 2 => 'nd', 3 => 'rd'][$n % 10] ?? 'th'));
}

/** Your climber, and what your word is worth. $seats: king_seats(). */
function king_hero(array $k, ?array $c, array $seats, array $places, array $today, bool $may = true): string
{
    $title = king_title($k['word'], king_turned($k));
    $next = 0;
    foreach (array_keys(MCC_KING_TITLES) as $from) {
        $next = $next === 0 && $from > $k['word'] ? $from : $next;
    }
    $left = king_left($today);
    $word = "<div class='km-word'><p><b>" . e($title) . '</b><span>Your word: ' . $k['word'] . " of 100</span></p><span class='bar' style='--v:{$k['word']}%'><i></i></span><small>" . (king_turned($k) ? 'You sold somebody, and people know it. It wears off ' . fair_left($k['turned_at'] + MCC_KING_TURNCOAT - time()) . ' from now.' : ($next > 0 ? 'At ' . $next . ': ' . lcfirst(MCC_KING_TITLES[$next]) . '.' : 'There is nothing above this but the weather.')) . '</small></div>'
        . (!$may ? '' : "<p class='km-left'>" . str_repeat("<i class='on'></i>", $left) . str_repeat('<i></i>', MCC_KING_ACTS_DAY - $left) . '<span>' . ($left === 0 ? 'You have said enough for today' : ($left === 1 ? 'One more thing today' : 'Two things today')) . '</span></p>');
    if ($c === null) {
        return "<section class='km-hero'>" . king_art(false, false) . "<div class='km-who'><p class='km-over'>You are behind nobody</p><h4>The chair is empty, and so is the place behind it</h4><p>Pick somebody below who is on their way up. You will not get rich. You will get to say that you knew them when they had one coat.</p>{$word}</div></section>";
    }
    $who = (int)$c['userid'];
    $seat = $seats[$who] ?? null;
    [$place, $of, $clout] = $places[$who] ?? [0, 0, 0];
    $bond = resident_bond_of($who, $k['userid']);
    $behind = king_behind($k) && $seat !== null;
    $over = $behind ? 'You are the power behind' : ($k['done'] >= MCC_KING_KNOWN ? 'People know that you are behind' : 'You are behind');
    $more = max(0, ($k['done'] >= MCC_KING_KNOWN ? MCC_KING_BEHIND : MCC_KING_KNOWN) - $k['done']);
    return "<section class='km-hero'>" . king_art($seat !== null, true) . "<div class='km-who'><p class='km-over'>{$over}</p><h4>" . king_link($who, resident_plain((string)$c['username'])) . "</h4><p class='km-seat'>" . ($seat !== null ? e(ucfirst($seat['name'])) . '. ' : 'No seat yet. ') . ($place > 0 ? 'Clout ' . number_format($clout) . ', ' . king_nth($place) . ' of ' . number_format($of) . ' in ' . text_show(city_name((int)$c['home'])) . '.' : '') . '</p>'
        . "<p class='km-sign'>" . e(king_sign(king_risk((string)$c['temper'], $k, (int)$bond['standing']))) . "</p><p class='quiet'>" . ($k['done'] === 0 ? 'Nothing you have done for them has landed yet.' : ($k['done'] === 1 ? 'One thing you did for them has landed.' : "{$k['done']} things you did for them have landed.")) . ($more > 0 ? " {$more} more, and " . ($k['done'] >= MCC_KING_KNOWN ? 'with a seat under them you are the power behind it.' : 'nobody can say you were not there.') : '') . "</p><p class='km-go'><a class='btn' href='kingmaker.php?about={$who}'>Do something for them</a></p>{$word}</div></section>";
}

/** What this player has set going, newest first. */
function king_going(int $player): string
{
    global $db;
    $rows = $db->all('SELECT `a`.*, `u`.`username` FROM `v4_king_acts` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`resident` WHERE `a`.`userid` = ? ORDER BY `a`.`id` DESC LIMIT 10', [$player]);
    if (!$rows) {
        return '';
    }
    $now = time();
    $out = "<section class='km-going'><h4>What you have set going</h4><ol>";
    foreach ($rows as $a) {
        $name = king_link((int)$a['resident'], resident_plain((string)$a['username']));
        $what = match ($a['kind']) {
            'endorse' => "You spoke for {$name}",
            'favour' => "You ran an errand for {$name}",
            'quiet' => "A quiet word was put in about {$name}",
            'leak' => "You passed on a story about {$name}",
            'sold' => "You sold {$name}",
            default => "You brought what you knew to {$name}",
        };
        $moved = (int)$a['moved'];
        [$class, $then] = match (true) {
            (int)$a['state'] === 0 => ['wait', 'It is going round. ' . ((int)$a['lands'] > $now ? 'It lands before ' . date('D g a', $a['at'] + MCC_KING_LANDS[1] + 3600) . '.' : 'It lands any minute now.')],
            (int)$a['state'] === 2 => ['none', 'They had left the city by the time it got there.'],
            (int)$a['heard'] === 0 => ['none', 'The city had heard it from somebody else that day. It moved nothing.'],
            $moved === 0 => ['none', 'They had no clout to lose. It moved nothing.'],
            default => [$moved > 0 ? 'up' : 'dn', king_moved($moved, (int)$a['before'], (int)$a['after'])],
        };
        $out .= "<li class='{$class}'><b>{$what}</b><span>{$then}" . ((int)$a['traced'] === 1 && in_array((int)$a['state'], [1, 3], true) ? ' They know that it was you.' : '') . '</span><small>' . talk_when((int)$a['at']) . '</small></li>';
    }
    return $out . '</ol></section>';
}

function king_moved(int $moved, int $before, int $after): string
{
    return ($moved > 0 ? 'It lifted their clout from ' : 'It took their clout from ') . number_format($before) . ' to ' . number_format($after) . '.';
}

/** Those nearest to something in a city: $rows of king_climbers() and their $seats. */
function king_ladder(array $k, int $city, array $cities, array $rows, array $seats, array $said, bool $may): string
{
    $out = "<section class='km-up' id='up'><h4>On their way up</h4><p class='quiet'>Residents, by clout: how much the city makes of them. A tenth of it wears off every week. It counts when a gang votes on its chair and when a party picks its candidate, and whoever has it hears first of a company to be had. They are played by the computer." . (function_exists('hall_government') ? " <a href='power.php'>Who holds what</a>" : '') . '</p>';
    if (count($cities) > 1) {
        $out .= "<form class='km-city' action='kingmaker.php#up' method='get'><label for='km-city'>City</label><select id='km-city' name='city'>";
        foreach ($cities as $id => $name) {
            $out .= "<option value='{$id}'" . ($id === $city ? ' selected' : '') . '>' . text_show($name) . '</option>';
        }
        $out .= "</select><button class='ghost'>Look there</button></form>";
    }
    if (!$rows) {
        return $out . talk_empty('users', 'Nobody is climbing here', 'No residents live in this city just now, or none who want anything.') . '</section>';
    }
    $out .= '<ol class="km-list">';
    foreach ($rows as $i => $r) {
        $id = (int)$r['userid'];
        $marks = ($k['climber'] === $id ? '<span class="tag gold">Yours</span> ' : '') . (!empty($said[$id]['for']) ? '<span class="tag">Spoken for today</span> ' : '') . (!empty($said[$id]['against']) ? '<span class="tag">Talked about today</span>' : '');
        $out .= '<li' . ($k['climber'] === $id ? " class='own'" : '') . '><i>' . ($i + 1) . '</i>' . art_face_img($id, 48) . '<div><b>' . king_link($id, resident_plain((string)$r['username'])) . '</b><p>' . (isset($seats[$id]) ? e(ucfirst($seats[$id]['name'])) : "Level {$r['level']}, " . e(lcfirst(resident_words()['trades'][$r['trade']][0]))) . ((int)$r['clout'] > 0 ? '. Clout ' . number_format((int)$r['clout']) : '') . "</p>{$marks}</div>" . (!$may ? '' : "<a class='btn ghost' href='kingmaker.php?city={$city}&amp;about={$id}' aria-label='Have a word about " . e(resident_plain(text_from_html((string)$r['username']))) . "'>Have a word</a>") . '</li>';
    }
    return $out . '</ol></section>';
}

/** Who owes this player what, and what may be asked for. $top: king_climbers() of the climber's own city. */
function king_debts(array $k, ?array $c, array $top, string $token): string
{
    global $db;
    $rows = $db->all('SELECT `o`.`resident`, `o`.`owed`, `u`.`username` FROM `v4_king_owed` AS `o` INNER JOIN `users` AS `u` ON `u`.`userid` = `o`.`resident` WHERE `o`.`userid` = ? AND `o`.`owed` > 0 ORDER BY `o`.`resident` = ? DESC, `o`.`owed` DESC, `o`.`at` DESC LIMIT 8', [$k['userid'], $k['climber']]);
    $out = "<section class='km-owed'><h4>Who owes you</h4>";
    if (!$rows) {
        return $out . '<p class="quiet">Nobody. Run somebody an errand, and when it has landed they will owe you for it.</p></section>';
    }
    $behind = $c !== null && king_behind($k) ? array_filter($top, fn (array $r): bool => !in_array((int)$r['userid'], [(int)$c['userid'], (int)$c['rival']], true)) : [];
    $form = fn (int $who, string $what, string $say, string $name): string => play_form('kingmaker.php', 'kingmaker', "<button class='ghost' aria-label='{$say} Ask {$name}'>{$say}</button>", ['do' => 'call', 'what' => $what, 'who' => $who], '', $token);
    $out .= '<p class="quiet">A favour is asked for once. Ask your climber for too many and they start to count.</p><ul>';
    foreach ($rows as $r) {
        $id = (int)$r['resident'];
        $name = e(resident_plain(text_from_html((string)$r['username'])));
        $out .= '<li>' . art_face_img($id, 48) . '<div><b>' . king_link($id, resident_plain((string)$r['username'])) . '</b><p>' . ((int)$r['owed'] === 1 ? 'One favour' : "{$r['owed']} favours") . "</p></div><div class='km-ask'>" . $form($id, 'desk', 'A word at the desk', $name) . ($k['climber'] > 0 ? $form($id, 'ear', 'Who talks against mine?', $name) : '');
        if ($id === $k['climber'] && $behind) {
            $out .= play_form('kingmaker.php', 'kingmaker', "<label for='km-at'>Point them at</label><select id='km-at' name='ref'>" . implode('', array_map(fn (array $b): string => "<option value='{$b['userid']}'>" . e(resident_plain(text_from_html((string)$b['username']))) . '</option>', $behind)) . "</select><button class='ghost'>Point</button>", ['do' => 'call', 'what' => 'point', 'who' => $id], 'km-point', $token);
        }
        $out .= '</div></li>';
    }
    return $out . '</ul><p class="quiet">A word at the desk takes ' . MCC_KING_DESK . ' points off your <a href="heat.php">heat</a>, once a week.</p></section>';
}

/** What is being said in a city: for somebody whose own word is worth something. */
function king_whispers(array $k, int $city): string
{
    global $db;
    $out = "<section class='km-said'><h4>What is being said in " . text_show(city_name($city)) . '</h4>';
    if ($k['word'] < MCC_KING_ACCESS) {
        return $out . '<p class="quiet">They stop talking when you sit down. With a word worth ' . MCC_KING_ACCESS . ' they would not.</p></section>';
    }
    $rows = $db->all('SELECT `a`.`resident`, `a`.`kind`, `a`.`moved`, `a`.`lands`, `u`.`username` FROM `v4_king_acts` AS `a` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `a`.`resident` AND `r`.`home` = ? INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`resident` WHERE `a`.`state` IN (1, 3) AND `a`.`moved` <> 0 AND `a`.`day` >= ? ORDER BY `a`.`lands` DESC LIMIT 6', [$city, date('Y-m-d', time() - 4 * 86400)]);
    if (!$rows) {
        return $out . '<p class="quiet">Nothing, for once. You could start something.</p></section>';
    }
    $out .= '<ul>';
    foreach ($rows as $a) {
        $name = king_link((int)$a['resident'], resident_plain((string)$a['username']));
        $out .= '<li>' . match ($a['kind']) {
            'endorse' => "Somebody with a name has spoken for {$name}.",
            'favour' => "{$name} has had help with something, and is not saying whose.",
            'quiet' => "A quiet word has gone round about {$name}. Nobody will say who began it.",
            'leak' => "They are telling the one about {$name} again.",
            'sold' => "{$name} was sold by somebody who used to hold their coat.",
            default => "{$name} has been brought something worth having.",
        } . ' <small>' . talk_when((int)$a['lands']) . '</small></li>';
    }
    return $out . '</ul></section>';
}

/** How it ended with the others, and the way to end it with this one. */
function king_past(array $k, ?array $c, array $said, string $token): string
{
    global $db;
    $out = '';
    $rows = $db->all('SELECT `p`.*, `u`.`username` FROM `v4_king_past` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`resident` WHERE `p`.`userid` = ? ORDER BY `p`.`at` DESC, `p`.`id` DESC LIMIT 8', [$k['userid']]);
    if ($rows) {
        $out = "<section class='km-past'><h4>How it went</h4><ul>";
        foreach ($rows as $p) {
            $out .= "<li class='{$p['how']}'>" . king_link((int)$p['resident'], resident_plain((string)$p['username'])) . ' ' . MCC_KING_HOW[$p['how']] . ($p['seat'] !== '' ? ', as ' . e((string)$p['seat']) : '') . '. <small>' . talk_when((int)$p['at']) . '</small></li>';
        }
        $out .= '</ul></section>';
    }
    if ($c === null || $c['rival_name'] === null) {
        return $out;
    }
    $name = e(explode(' ', text_from_html((string)$c['username']))[0]);
    return $out . "<details class='km-sell'><summary>Sell {$name} to their rival</summary><p>" . king_link((int)$c['rival'], resident_plain((string)$c['rival_name'])) . " cannot stand {$name}, and would like to know what you know. It hurts {$name}, helps the other one, and they will owe you two favours more, up to " . MCC_KING_OWED . " in all. It costs " . -MCC_KING_WORD['sold'] . " of your word, you are called a turncoat for a fortnight, and {$name} will be looking for you.</p>" . (!empty($said[$k['climber']]['against']) || !empty($said[(int)$c['rival']]['for']) ? '<p><em>' . (empty($said[(int)$c['rival']]['for']) ? "Somebody has talked about {$name} already today, so the city will not hear that half of it." : (empty($said[$k['climber']]['against']) ? 'Somebody has spoken for the other one already today, so the city will not hear that half of it.' : 'Both have been talked about today already, so the city would hear none of it.') ) . ' Tomorrow it would.</em></p>' : '') . play_form('kingmaker.php', 'kingmaker', "<button class='danger'>Sell them</button>", ['do' => 'sell'], '', $token) . '</details>';
}

/** On a resident's profile: who is behind them, what players have said lately, and the way to have a word. One query. */
function king_panel(int $id, array $me): string
{
    global $db;
    $all = $db->all("(SELECT 1 AS `behind`, `k`.`userid`, `u`.`username`, `k`.`done` AS `n`, `k`.`seat` AS `what`, `k`.`since` AS `at` FROM `v4_king_patrons` AS `k` INNER JOIN `users` AS `u` ON `u`.`userid` = `k`.`userid` WHERE `k`.`climber` = ? ORDER BY `k`.`done` DESC, `k`.`since` LIMIT 3)
        UNION ALL (SELECT 0, `a`.`userid`, `u`.`username`, `a`.`moved`, `a`.`kind`, `a`.`lands` FROM `v4_king_acts` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`userid` WHERE `a`.`resident` = ? AND `a`.`state` IN (1, 3) AND (`a`.`moved` <> 0 OR `a`.`kind` = 'sold') AND `a`.`kind` <> 'favour' ORDER BY `a`.`lands` DESC LIMIT 3)", [$id, $id]);
    [$rows, $acts] = [array_filter($all, fn (array $r): bool => (int)$r['behind'] === 1), array_filter($all, fn (array $r): bool => (int)$r['behind'] === 0)];
    usort($rows, fn (array $a, array $b): int => [(int)$b['n'], (int)$a['at']] <=> [(int)$a['n'], (int)$b['at']]);        // a union keeps no order
    usort($acts, fn (array $a, array $b): int => (int)$b['at'] <=> (int)$a['at']);
    $known = array_values(array_filter($rows, fn (array $r): bool => (int)$r['n'] >= MCC_KING_KNOWN));
    $out = "<div class='rp-king'><h4>Who is behind them</h4>";
    if (!$known) {
        $out .= '<p>Nobody that anybody can name.</p>';
    } else {
        $first = array_shift($known);
        $out .= '<p>' . king_link((int)$first['userid'], (string)$first['username']) . ((string)$first['what'] !== '' && (int)$first['n'] >= MCC_KING_BEHIND ? ' is the power behind them' : ' is known to be behind them') . ($known ? ', and so ' . (count($known) === 1 ? 'is ' : 'are ') . implode(' and ', array_map(fn (array $r): string => king_link((int)$r['userid'], (string)$r['username']), $known)) : '') . '.</p>';
    }
    if ($acts) {
        $out .= '<ul>';
        foreach ($acts as $a) {
            $by = king_link((int)$a['userid'], (string)$a['username']);
            $out .= '<li>' . match ($a['what']) {                       // who leaked is theirs to find out: only what was said out loud has a name to it
                'endorse' => "{$by} spoke for them",
                'quiet' => 'Somebody put in a quiet word against them',
                'leak' => 'Somebody passed on a story about them',
                'sold' => "{$by} sold them",
                default => "{$by} came over to them",
            } . ' <small>' . talk_when((int)$a['at']) . '</small></li>';
        }
        $out .= '</ul>';
    }
    return $out . "<a class='btn ghost' href='kingmaker.php?about={$id}'>Have a word about them</a></div>";
}
