<?php
declare(strict_types=1);

/**
 * LMCodes: how The Hand looks (staff_god.php). GodView.php says what there is to show, in plain text and numbers, and every word of it is made safe here. No questions of the database, and nothing written.
 *
 * It is night, seen from above. The Hand is a constellation over the cities, and each of its five fingers is one of MCC_GOD_GROUPS: a thread hangs from it for every story of that sort that is on, down to the
 * city the one it is about lives in. The same hand holds the powers on the page of one life. Every other page of this kind is a door, with light under it when somebody is in.
 */
/** The hand, in 500 by 240: where each finger begins, bends and ends, and how thick it is. */
const MCC_GOD_ROOM_FINGERS = ['gift' => [[196, 58], [146, 92], [104, 134], 27], 'trial' => [[206, 108], [180, 160], [162, 208], 25], 'pair' => [[243, 120], [247, 180], [250, 234], 26], 'raise' => [[280, 114], [309, 166], [333, 211], 25], 'idea' => [[311, 96], [353, 134], [394, 166], 21]];
const MCC_GOD_ROOM_VIEWS = ['' => ['The world', 'and the doors'], '?at=chosen' => ['The chosen one', 'a life as it is lived'], '?at=book' => ['The book', 'what came of it']];

/* ---- small things ---- */

/** Somebody's name, which leads to their life in this room. */
function god_show_who(int $id, string $name): string
{
    return $id > 0 && $name !== '' ? "<a href='" . MCC_GOD_ROOM_AT . "?who={$id}'>" . e($name) . '</a>' : ($name === '' ? 'somebody who has left' : e($name));
}

function god_show_n(int $n, string $one, string $many = ''): string
{
    return number_format($n) . ' ' . ($n === 1 ? $one : ($many !== '' ? $many : $one . 's'));
}

/** How long a story has left, in one word: whole days, then hours. */
function god_show_left(int $s): string
{
    return $s >= 36 * 3600 ? god_show_n((int)round($s / 86400), 'day') : ($s >= 3600 ? god_show_n((int)round($s / 3600), 'hour') : 'less than an hour');
}

/** The constellation: its stars, and the shape they make in the dark. $lit: the one finger that is shown, or '' for all of them. */
function god_show_hand_art(string $lit = ''): string
{
    $flesh = "<path d='M236-40V20' stroke-width='76'/><path d='M206 46L212 96L304 88L292 40Z' stroke-width='34' style='fill:#16213F'/>";
    $lines = $stars = '';
    foreach (MCC_GOD_ROOM_FINGERS as $k => [$a, $b, $c, $w]) {
        $flesh .= "<path d='M{$a[0]} {$a[1]}L{$b[0]} {$b[1]}L{$c[0]} {$c[1]}' stroke-width='{$w}'/>";
        $on = $lit === $k ? " class='on'" : '';
        $lines .= "<path{$on} d='M238 14L{$a[0]} {$a[1]}L{$b[0]} {$b[1]}L{$c[0]} {$c[1]}'/>";
        $stars .= "<circle cx='{$a[0]}' cy='{$a[1]}' r='2.4'/><circle cx='{$b[0]}' cy='{$b[1]}' r='2'/><circle class='gd-tip gd-{$k}' cx='{$c[0]}' cy='{$c[1]}' r='4.6'/>";
    }
    return "<g class='gd-flesh'>{$flesh}</g><g class='gd-lines'>{$lines}</g><g class='gd-stars'><circle cx='238' cy='14' r='3'/>{$stars}</g>";
}

/** The five fingers, each with a thread down to what it does. $counts: group => how many powers it has. */
function god_show_fingers(array $counts): string
{
    $o = '';
    $threads = '';
    foreach (array_keys(MCC_GOD_ROOM_FINGERS) as $i => $k) {
        [$x, $y] = MCC_GOD_ROOM_FINGERS[$k][2];
        $to = 50 + 100 * $i;
        $threads .= isset($counts[$k]) ? "<path class='gd-{$k}' d='M{$x} {$y}Q{$to} " . ($y + 20) . " {$to} 290'/>" : '';
        $o .= isset($counts[$k]) ? "<li class='gd-{$k}'><a href='#gd-{$k}'><b>" . e(MCC_GOD_GROUPS[$k]) . '</b></a></li>' : '<li></li>';
    }
    return "<div class='gd-hand'><svg viewBox='0 -10 500 300' aria-hidden='true'>" . god_show_hand_art() . "<g class='gd-threads'>{$threads}</g></svg><ul>{$o}</ul></div>";
}

/* ---- the sky over the cities ---- */

/** Fourteen towns by night from far above, as many lights in each as live there, and the hand over them. $w: god_room_world(); $on: god_room_on(); $star: the city the chosen one is in, or 0. */
function god_show_sky(array $w, array $on, int $star): string
{
    $seats = $w['gov']['seats'];
    $n = max(1, count($seats));
    $most = max(1, ...array_values($w['homes'] ?: [1]));
    $at = [];
    $o = $names = '';
    $i = 0;
    foreach ($seats as $city => $s) {
        $r = art_random($city * 977 + 5);
        [$x, $y] = [(int)round(200 + ($i + 0.5) * 800 / $n), 356 + ($i % 2) * 44 + $r(-6, 6)];
        $at[$city] = [$x, $y];
        $i++;
        $wide = 26 + (int)(26 * sqrt(($w['homes'][$city] ?? 0) / $most));
        $dots = ['', ''];
        for ($k = 0, $all = 8 + (int)round(46 * ($w['homes'][$city] ?? 0) / $most); $k < $all; $k++) {
            $a = $r(0, 628) / 100;
            $d = sqrt($r(0, 100) / 100);
            $dots[$k % 5 === 0 ? 1 : 0] .= 'M' . round($x + cos($a) * $d * $wide) . ' ' . round($y + sin($a) * $d * $wide * 0.34) . 'h0';
        }
        $o .= "<ellipse cx='{$x}' cy='{$y}' rx='" . ($wide + 16) . "' ry='" . (int)($wide * 0.55) . "' fill='url(#gdg)'/><path d='{$dots[0]}'/><path class='b' d='{$dots[1]}'/>";
        $names .= "<text x='{$x}' y='" . ($y + 30) . "'>" . e($s['name']) . '</text>';
    }
    $threads = '';
    $used = [];
    foreach ($on as $a) {
        $k = god_powers()[$a['power']]['group'] ?? 'gift';
        $to = $at[(int)($a['location'] ?? 0)] ?? null;
        if ($to === null || !isset(MCC_GOD_ROOM_FINGERS[$k]) || isset($used["{$k}{$to[0]}"])) {
            continue;
        }
        $used["{$k}{$to[0]}"] = true;
        [$x, $y] = MCC_GOD_ROOM_FINGERS[$k][2];
        $x += 480;
        $threads .= "<path class='gd-{$k}' d='M{$x} " . ($y + 14) . "C{$x} " . ($to[1] - 14) . ' ' . (int)round($to[0] + ($x - $to[0]) * 0.3) . ' ' . ($to[1] - 50) . " {$to[0]} {$to[1]}'/><circle class='gd-{$k}' cx='{$to[0]}' cy='{$to[1]}' r='4'/>";
    }
    $one = isset($at[$star]) ? "<g class='gd-one' transform='translate({$at[$star][0]} {$at[$star][1]})'><circle r='13'/><path d='M0-26V26M-26 0H26'/><circle class='c' r='4'/></g>" : '';
    $sky = '';
    $r = art_random(4711);
    for ($k = 0; $k < 90; $k++) {
        $sky .= 'M' . $r(0, 1200) . ' ' . $r(0, 290) . 'h0';
    }
    return "<svg class='gd-sky' viewBox='0 0 1200 440' preserveAspectRatio='xMidYMax slice' aria-hidden='true'><defs><radialGradient id='gdg'><stop stop-color='#F2CF6B' stop-opacity='.3'/><stop offset='1' stop-color='#F2CF6B' stop-opacity='0'/></radialGradient></defs><path class='gd-far' d='{$sky}'/>"
        . "<g transform='translate(480 14)'>" . god_show_hand_art() . "</g><g class='gd-lights'>{$o}</g><g class='gd-threads'>{$threads}</g>{$one}<g class='gd-names'>{$names}</g></svg>";
}

/* ---- what every view begins with ---- */

function god_show_finder(string $text = ''): string
{
    return "<form class='gd-find' action='" . MCC_GOD_ROOM_AT . "' method='get' role='search'><label for='gd-q'>Whose life?</label><input type='search' id='gd-q' name='q' value='" . e($text) . "' maxlength='60' autocomplete='off' placeholder='A name or a number' /><button>Find them</button></form>";
}

/** $at: a key of MCC_GOD_ROOM_VIEWS, or something else for a page that is none of them. */
function god_show_nav(string $at): string
{
    $o = '';
    foreach (MCC_GOD_ROOM_VIEWS as $to => [$name, $what]) {
        $o .= "<a href='" . MCC_GOD_ROOM_AT . $to . "'" . ($at === $to ? " class='on' aria-current='page'" : '') . '><b>' . e($name) . '</b><small>' . e($what) . '</small></a>';
    }
    return "<nav class='gd-nav' aria-label='The Hand'>{$o}</nav>";
}

/** A page of the room. $top is what stands under the sky. */
function god_show_frame(string $class, string $top, string $at, string $said, string $body): string
{
    return "<div class='gd {$class}'>" . god_show_nav($at) . "{$top}{$said}{$body}</div>";
}

/* ---- the hub ---- */

/** $see: world, on, doors, chosen => god_room_star(). */
function god_show_hub(array $see, string $said, string $token): string
{
    $w = $see['world'];
    $c = $w['count'];
    $here = $w['here'];
    $still = god_room_paused();
    $line = $here === 0 ? 'Nobody lives here yet.' : god_show_n($here, 'life', 'lives') . ' in ' . god_show_n(count($w['gov']['seats']), 'city', 'cities') . ($still ? ', and all of them are standing still.' : ', and every one of them is up to something.');
    $top = "<header class='gd-top'><div><h3>The Hand</h3><p>{$line}</p><p class='gd-clock'><time>" . date('H:i') . '</time> ' . date('l, j F') . '</p>' . god_show_finder() . '</div>' . god_show_sky($w, $see['on'], (int)($see['chosen']['city'] ?? 0)) . '</header>';
    $on = $see['on'];
    $stories = '';
    foreach ($on as $i => $a) {
        $stories .= $i === 6 ? '</ul><details><summary>' . number_format(count($on) - 6) . ' more' . "</summary><ul class='gd-on'>" : '';
        $stories .= god_show_story_row($a);
    }
    $stories = $on ? "<ul class='gd-on'>{$stories}</ul>" . (count($on) > 6 ? '</details>' : '') : "<p class='gd-none'>Nobody's life is being meddled with. Find somebody, and begin.</p>";
    $doors = '';
    foreach ($see['doors'] as $i => $d) {
        $doors .= god_show_door($d, $i);
    }
    return god_show_frame('gd-hub', $top, '', $said, "<div class='gd-two'>" . god_show_chosen_card($see['chosen']) . "<section><h4>In your hand now</h4>{$stories}</section></div>"
        . "<section><h4>The doors</h4><div class='gd-doors'>{$doors}</div></section>" . god_show_world($w));
}

/** One of the doors. The light is on when there is something to say of what is behind it. */
function god_show_door(array $d, int $i): string
{
    return "<a class='gd-door gd-d" . ($i % 6) . ((string)$d['now'] !== '' ? ' lit' : '') . "' href='" . e($d['page']) . "'><span class='gd-leaf'>" . ui_icon($d['icon'], 30) . '<b>' . e($d['name']) . '</b>' . ($d['line'] !== '' ? '<small>' . e($d['line']) . '</small>' : '') . '</span><em>' . ($d['now'] === null ? 'Have a look' : ($d['now'] !== '' ? e($d['now']) : 'All quiet')) . '</em></a>';
}

/** A story that is on, as a line of a list. */
function god_show_story_row(array $a): string
{
    $p = god_powers()[$a['power']] ?? ['group' => 'gift', 'name' => $a['power']];
    $far = max(2, min(100, (int)round(100 * (time() - $a['began']) / max(1, $a['ends'] - $a['began']))));
    return "<li class='gd-{$p['group']}'>" . art_face_img($a['who'], 52) . "<div><a href='" . MCC_GOD_ROOM_AT . "?act={$a['id']}'>" . e($a['title'] !== '' ? $a['title'] : $p['name']) . '</a><p>' . ((string)($a['last'] ?? '') !== '' ? e((string)$a['last']) : 'Nothing has come of it yet.') . "</p><small><i style='--v:{$far}%'></i>" . ($a['ends'] > time() ? god_show_left($a['ends'] - time()) . ' to go' : 'Ends any minute') . '</small></div></li>';
}

function god_show_chosen_card(?array $c): string
{
    if ($c === null) {
        return "<section class='gd-chosen none'><h4>The chosen one</h4><p>Nobody. Pick one of them, and their life is set down here as they live it: every fight, every job, every quarrel at home.</p><a class='btn' href='" . MCC_GOD_ROOM_AT . "?at=chosen'>Choose somebody</a></section>";
    }
    return "<section class='gd-chosen'><h4>The chosen one</h4><div class='gd-halo'>" . art_face_img($c['id'], 116) . "</div><div><a class='gd-big' href='" . MCC_GOD_ROOM_AT . "?at=chosen'>" . e($c['name']) . '</a><p>' . e($c['line']) . '</p><small>Chosen ' . e(talk_ago($c['since'])) . '</small></div>' . ($c['late'] ? "<ol class='gd-list'>" . implode('', array_map(fn (array $l): string => '<li><span>' . e($l['text']) . '</span><small>' . e(talk_ago($l['at'])) . '</small></li>', $c['late'])) . '</ol>' : '') . '</section>';
}

/** A list of [what, note] pairs, both safe HTML. */
function god_show_list(array $rows, string $none): string
{
    return $rows ? "<ol class='gd-list'>" . implode('', array_map(fn (array $r): string => "<li><span>{$r[0]}</span><small>{$r[1]}</small></li>", $rows)) . '</ol>' : '<p>' . e($none) . '</p>';
}

function god_show_world(array $w): string
{
    $c = $w['count'];
    $g = $w['gov'];
    $o = "<ul class='gd-sum'>";
    foreach ([[$c['heads'], 'run something'], [$c['gang'], 'are in a gang'], [$c['work'], 'work for somebody'], [$c['rest'], 'are in the crowd']] as [$n, $say]) {
        $o .= '<li><b>' . number_format((int)$n) . "</b> {$say}</li>";
    }
    $o .= "<li><b>" . worth_short((int)$c['all']) . '</b> between them, ' . ((int)$c['all'] > 0 ? (int)round(100 * (int)$c['ten'] / (int)$c['all']) : 0) . '% of it with ten people</li></ul>';
    $dons = array_filter($g['seats'], fn (array $s): bool => $s['runs'] !== '');
    $rows = [];
    foreach ($g['seats'] as $city => $s) {
        $m = $w['pulses'][$city] ?? '';
        $who = $s['don'] > 0 ? ($s['player'] ? "<a href='viewuser.php?u={$s['don']}'>" . e($s['runs']) . '</a>, ' . (cast_named($s['runs']) ? 'played by an AI' : 'a player') : god_show_who($s['don'], resident_plain($s['runs']))) : ($s['runs'] !== '' ? e($s['runs']) : 'No Don');
        $rows[] = '<li' . ($s['colour'] !== '' && $s['party'] !== '' ? " style='--p:" . e($s['colour']) . "'" : '') . '><b>' . e($s['name']) . "</b><span>{$who}</span><small>" . ($s['party'] !== '' ? e($s['party']) . '<br>' : '') . god_show_n((int)($w['homes'][$city] ?? 0), 'resident') . (in_array($m, ['boom', 'slump'], true) ? ", {$m}" : ($m === 'crack' ? ', police everywhere' : '')) . '</small></li>';
    }
    $gangs = array_map(fn (array $x, int $id): array => ["<a href='gangs.php?action=view&amp;ID={$id}'>" . e(resident_plain($x['name'])) . '</a>', god_show_n($x['members'], 'member') . ($x['boss'] > 0 ? ', under ' . (resident_named($x['boss_name']) ? god_show_who($x['boss'], resident_plain($x['boss_name'])) : e($x['boss_name'])) : '')], $w['gangs'], array_keys($w['gangs']));
    $firms = array_map(fn (array $x, int $id): array => ["<a href='firms.php?f={$id}'>" . e(resident_plain($x['name'])) . '</a>', worth_short((int)$x['worth']) . ', ' . god_show_who($x['owner'], resident_plain($x['owner_name']))], $w['firms'], array_keys($w['firms']));
    $wars = [...array_map(fn (array $x): array => [e(resident_plain($x[0])) . ' and ' . e(resident_plain($x[1])), 'at war'], $w['wars']), ...array_map(fn (array $s): array => ["<a href='staff_strings.php?s={$s['id']}'>" . e($s['title']) . '</a>', $s['ends'] > time() ? god_show_left($s['ends'] - time()) . ' to go' : 'any minute now'], $w['strings'])];
    $h = $w['harrow'];
    $tales = array_map(fn (array $t): array => ["<a href='stories.php?id={$t[0]}'>{$t[1]}</a>", e(talk_ago($t[2]))], $w['tales']);
    return "<section class='gd-world'><h4>The world now</h4>{$o}<div class='gd-cols'><div><h5>In the papers</h5>" . god_show_list($tales, 'Nothing worth printing in a day and a half.') . '</div>'
        . '<div><h5>Trouble</h5>' . god_show_list($wars, 'No war, no flood, no fever. It will not last.') . "<p class='gd-harrow'>Old Man Harrow asks " . (int)$h['asks'] . ' in the hundred. ' . e(rtrim((string)$h['mood'], '.')) . '. There is ' . worth_short((int)$h['vault']) . ' in the vault, and that is where your kindness comes from.</p></div>'
        . '<div><h5>Gangs</h5>' . god_show_list($gangs, 'None to speak of.') . '</div><div><h5>Companies</h5>' . god_show_list($firms, 'None to speak of.') . '</div></div>'
        . '<h5>' . ($g['name'] !== '' ? 'Under ' . ($g['head'] > 0 && resident_named($g['name']) ? god_show_who($g['head'], resident_plain($g['name'])) : e($g['name'])) . ($g['party'] !== '' ? ' and ' . e(lcfirst(hall_parties()[$g['party']]['name'] ?? $g['party'])) : '') : ($dons ? 'No government' : 'No Dons yet. They are elected on a Monday')) . "</h5><ul class='gd-cities'>" . implode('', $rows) . '</ul></section>';
}

/* ---- finding somebody ---- */

/** Somebody as a card that leads to their life. $why: a word over it. */
function god_show_card(array $p, string $why = ''): string
{
    $is = $p['hospital'] > 0 ? 'In hospital' : ($p['jail'] > 0 ? 'In jail' : '');
    return "<li><a href='" . MCC_GOD_ROOM_AT . "?who={$p['id']}'>" . art_face_img($p['id'], 64) . '<span>' . ($why !== '' ? '<em>' . e($why) . '</em>' : '') . '<b>' . e($p['name']) . '</b><small>' . e("{$p['trade']}, level {$p['level']}, {$p['city']}" . ($p['gang'] !== '' ? ". {$p['gang']}" : '')) . '</small>' . ($is !== '' ? "<small class='bad'>{$is}</small>" : '') . '</span></a></li>';
}

function god_show_find(string $text, array $found, array $suggest, string $said): string
{
    $o = $text === '' ? '' : ($found ? '<section><h4>' . (count($found) >= MCC_GOD_ROOM_FOUND ? 'The first ' . MCC_GOD_ROOM_FOUND . ' of them' : god_show_n(count($found), 'life', 'lives')) . "</h4><ul class='gd-cards'>" . implode('', array_map(god_show_card(...), $found)) . '</ul></section>'
        : "<p class='gd-none'>No resident in the city goes by &quot;" . e($text) . '&quot;. A name is looked for from its beginning, first or last. Players cannot be reached from here at all.</p>');
    $o .= $suggest ? "<section><h4>Or one of these</h4><ul class='gd-cards'>" . implode('', array_map(fn (array $s): string => god_show_card($s[1], $s[0]), $suggest)) . '</ul></section>' : '';
    return god_show_frame('gd-seek', "<header class='gd-low'><h3>One of them</h3>" . god_show_finder($text) . '</header>', '?q', $said, $o);
}

/* ---- one life ---- */

/** How they are at this minute, in a sentence. $p: god_picture(). */
function god_show_state(array $p): string
{
    $why = $p['why'] !== '' ? ' (' . $p['why'] . ')' : '';
    return resident_doing(['hospital' => $p['hospital'], 'jail' => $p['jail'], 'starts' => $p['starts'], 'did_at' => $p['did_at'], 'doing' => $p['doing'], 'trade' => $p['trade']]) . $why;
}

/** Name => value, the values safe HTML. An empty one is left out. */
function god_show_rows(string $title, array $rows): string
{
    $o = '';
    foreach (array_filter($rows, fn (string $v): bool => $v !== '') as $k => $v) {
        $o .= '<div><dt>' . e($k) . "</dt><dd>{$v}</dd></div>";
    }
    return $o === '' ? '' : "<section><h5>{$title}</h5><dl>{$o}</dl></section>";
}

/** Everything that is known of them, in three lists. $p: god_picture(). $hearts: god_hearts(). */
function god_show_facts(array $p, array $hearts): string
{
    $w = resident_words();
    $firms = implode('', array_map(fn (array $f): string => "<a href='firms.php?f={$f['id']}'>" . e(resident_plain($f['name'])) . '</a><small>' . e(MCC_FIRMS[$f['kind']]['name'] ?? $f['kind']) . ', ' . god_show_n($f['stars'], 'star') . '</small>', $p['firms']));
    $want = $w['ambitions'][$p['ambition']] ?? null;
    $far = min(100, (int)round(100 * $p['got'] / max(1, $p['goal'])));
    $warm = $p['sweet'] > 0 ? '<small>' . ['Cold by now', 'It is early days', 'It is going well', 'It is going very well', 'There is talk of a ring'][max(0, min(4, $p['warmth']))] . '</small>' : '';
    $talent = $p['talent'] !== '' ? e(gifts_talent_name($p['talent'])) : '';
    $o = god_show_rows('What they have', [
        'In their pocket' => money_formatter($p['money']), 'Put by' => money_formatter($p['saved']), 'Worth' => $p['worth'] > $p['saved'] ? money_formatter($p['worth']) : '',
        'Runs' => $firms, 'Works at' => $p['job'] > 0 ? "<a href='firms.php?f={$p['job']}'>" . e(resident_plain($p['job_name'])) . '</a>' : '',
        'Don of' => $p['don'] > 0 ? e($p['don_name']) : '', 'Gang' => $p['gang'] > 0 && $p['gang_name'] !== '' ? "<a href='gangs.php?action=view&amp;ID={$p['gang']}'>" . e(resident_plain($p['gang_name'])) . '</a>' . ($p['chair'] ? '<small>In the chair</small>' : '') : '',
        'Clout' => number_format($p['clout']), 'Fights' => number_format($p['wins']) . ' won, ' . number_format($p['losses']) . ' lost',
    ]);
    $o .= god_show_rows('Whom they have', [
        'Married to' => $p['spouse'] > 0 ? god_show_who($p['spouse'], $p['spouse_name']) : '', 'Walking out with' => $p['spouse'] === 0 && $p['sweet'] > 0 ? god_show_who($p['sweet'], $p['sweet_name']) . $warm : '',
        'Family' => $p['house'] > 0 && $p['house_name'] !== '' ? "<a href='dynasties.php?h={$p['house']}'>The House of " . e($p['house_name']) . '</a>' . ($p['heads'] ? '<small>Head of it</small>' : '') : '',
        'To come after them' => $p['heir'] > 0 ? god_show_who($p['heir'], $p['heir_name']) : '', 'Cannot stand' => $p['rival'] > 0 && $p['rival_name'] !== '' ? god_show_who($p['rival'], $p['rival_name']) : '',
        'Nobody at all' => $p['spouse'] + $p['sweet'] + $p['house'] + $p['heir'] + $p['rival'] === 0 ? 'No one to go home to, and no one to hate' : '',
    ]);
    $o .= god_show_rows('Who they are', [
        'Trade' => e($w['trades'][$p['trade']][0] ?? $p['trade']), 'Temper' => e($w['tempers'][$p['temper']][0] ?? $p['temper']) . '<small>' . e($w['tempers'][$p['temper']][1] ?? '') . '</small>',
        'Talent' => $talent, 'Dream' => $want === null ? '' : e(ucfirst($want[0])) . "<i class='gd-bar' style='--v:{$far}%'></i><small>" . number_format($p['got']) . ' of ' . number_format($p['goal']) . ' ' . e($want[1]) . '</small>',
        'Came' => $p['came'] > 0 ? e(date('j F Y', $p['came'])) . ($p['home_name'] !== '' && $p['home_name'] !== $p['city_name'] ? '<small>At home in ' . e($p['home_name']) . '</small>' : '') : '',
    ]);
    return "<div class='gd-facts'>{$o}</div>" . god_show_hearts($hearts, $p);
}

const MCC_GOD_ROOM_FEELS = ['follow' => ['Looks up to them', 'look up to them'], 'envy' => ['Cannot forgive them for it', 'cannot forgive them for it'], 'recall' => ['Has not forgotten', 'have not forgotten']];

/** Those who have come to feel something about them. $p: god_picture(), or [] for no counting. */
function god_show_hearts(array $hearts, array $p = []): string
{
    if (!$hearts) {
        return '';
    }
    $o = '';
    foreach ($hearts as $h) {
        $o .= "<li class='gd-h-" . e((string)$h['kind']) . "'><a href='" . MCC_GOD_ROOM_AT . '?who=' . (int)$h['id'] . "'>" . art_face_img((int)$h['id'], 44) . '<span><b>' . e(resident_plain((string)$h['name'])) . '</b><small>' . e(MCC_GOD_ROOM_FEELS[$h['kind']][0] ?? ucfirst((string)$h['kind'])) . '</small></span></a></li>';
    }
    $n = $p ? array_filter([$p['followers'] > 0 ? god_show_n($p['followers'], 'looks up to them', 'look up to them') : '', $p['envy'] > 0 ? god_show_n($p['envy'], 'does not forgive them', 'do not forgive them') : '']) : [];
    return "<section class='gd-hearts'><h4>What others make of them</h4>" . ($n ? '<p>' . e(ucfirst(implode(', and ', $n))) . '.</p>' : '') . "<ul class='gd-faces'>{$o}</ul></section>";
}

/** The powers under the five fingers. $powers: god_room_powers(). */
function god_show_powers(int $id, string $name, array $powers, string $token): string
{
    if (!$powers) {
        return '';
    }
    $o = '';
    foreach ($powers as $g => $all) {
        $list = '';
        foreach ($all as $key => $p) {
            $href = MCC_GOD_ROOM_AT . "?who={$id}&amp;do=" . e($key);
            $do = $p['why'] !== '' ? '<em>' . e($p['why']) . '</em>' : ($p['form'] ? "<a class='btn ghost' href='{$href}'>Choose<span class='gd-sr'>: " . e($p['name']) . '</span></a>'
                : god_show_button($id, ($p['heavy'] ? 'Look first' : 'Do it') . "<span class='gd-sr'>: " . e($p['name']) . '</span>', ['do' => 'power', 'key' => $key], $token, 'ghost'));
            $list .= '<li' . ($p['why'] !== '' ? " class='no'" : '') . '>' . ui_icon($p['icon'], 22) . '<div><b>' . e($p['name']) . '</b><p>' . e($p['line']) . "</p></div>{$do}</li>";
        }
        $o .= "<section class='gd-{$g}' id='gd-{$g}'><h5>" . e(MCC_GOD_GROUPS[$g]) . "</h5><ul>{$list}</ul></section>";
    }
    return "<section class='gd-powers'><h4>Your hand over " . e($name) . '</h4>' . god_show_fingers(array_map(count(...), $powers)) . "<div class='gd-can'>{$o}</div></section>";
}

/** One button that does something here. $label is HTML. */
function god_show_button(int $who, string $label, array $hidden, string $token, string $class = ''): string
{
    return play_form(MCC_GOD_ROOM_AT . ($who > 0 ? "?who={$who}" : ''), 'staff_god', "<button class='" . e($class) . "'>{$label}</button>", $hidden, 'gd-do', $token);
}

/** What was done before, or is on. $done: god_room_done(). $of: whose page it is; 0 for the book, which says who. */
function god_show_done(array $done, int $of): string
{
    $o = '';
    foreach ($done as $a) {
        $p = god_powers()[$a['power']] ?? ['group' => 'gift', 'icon' => 'bolt'];
        $o .= "<li class='gd-{$p['group']}" . ($a['ended'] === 0 ? ' on' : '') . "'><time>" . date('j M', $a['began']) . '</time><div>' . "<a href='" . MCC_GOD_ROOM_AT . "?act={$a['id']}'>" . e($a['title']) . '</a>'
            . '<p>' . ($a['ended'] === 0 ? 'On now. ' . e((string)($a['last'] ?? '')) : e($a['came'] !== '' ? $a['came'] : (string)($a['last'] ?? ''))) . '</p>' . ($of === 0 ? '<small>' . god_show_who($a['who'], $a['name']) . '</small>' : '') . '</div></li>';
    }
    return "<ol class='gd-done'>{$o}</ol>";
}

/** The head of a life: the face in the light, the name, and how they are. */
function god_show_head(int $id, string $name, string $line, string $more = '', string $class = ''): string
{
    return "<header class='gd-one-head {$class}'><div class='gd-halo'>" . art_face_img($id, 148) . "</div><div><h3>" . e($name) . "</h3><p>{$line}</p>{$more}</div></header>";
}

/** $see: who => god_room_who(), pic, hearts, done, powers, lines => [[at, text]], chosen => whether it is them. */
function god_show_life(array $see, string $said, string $token): string
{
    $who = $see['who'];
    $id = $who['id'];
    $links = "<p class='gd-links'><a href='viewuser.php?u={$id}'>Their profile</a>" . ($see['chosen'] ? "<a href='" . MCC_GOD_ROOM_AT . "?at=chosen'>They are the chosen one</a>" : '') . '</p>';
    if (!$who['here'] || !$see['pic']) {
        return god_show_frame('gd-life', god_show_head($id, $who['name'], 'Has left the city, and is out of your reach.', $links, 'gone'), '?who', $said, $see['done'] ? '<section><h4>What was done to them</h4>' . god_show_done($see['done'], $id) . '</section>' : '');
    }
    $p = $see['pic'];
    $w = resident_words();
    $line = e('Level ' . number_format($p['level']) . ', in ' . $p['city_name'] . '. ' . ($w['tempers'][$p['temper']][0] ?? '') . ' ' . lcfirst($w['trades'][$p['trade']][0] ?? 'soul') . '.') . "<br><b class='" . ($p['hospital'] + $p['jail'] > 0 ? 'bad' : '') . "'>" . e(rtrim(god_show_state($p), '.')) . '.</b>';
    $more = $links . ($see['chosen'] ? '' : god_show_button($id, 'Make them the chosen one', ['do' => 'choose'], $token, 'ghost'));
    $lines = $see['lines'] ? "<section class='gd-late'><h4>Lately</h4><ol class='gd-list'>" . implode('', array_map(fn (array $l): string => '<li><span>' . e($l['text']) . '</span><small>' . e(talk_ago((int)$l['at'])) . '</small></li>', $see['lines'])) . '</ol></section>' : '';
    return god_show_frame('gd-life', god_show_head($id, $who['name'], $line, $more), '?who', $said,
        ($see['done'] ? "<section><h4>What you have done to them</h4>" . god_show_done($see['done'], $id) . '</section>' : '') . god_show_powers($id, $who['name'], $see['powers'], $token) . '<section><h4>All there is to know</h4>' . god_show_facts($p, $see['hearts']) . "</section>{$lines}");
}

/**
 * One power, held over one life: what there is to fill in, or the second look.
 * $see: who, key, p => the power, x => god_args(), options => [value => label]|null, ideas => [[id, name, why]], could => cards it could have been, typed => what was typed, plan => lines or null
 */
function god_show_reach(array $see, string $said, string $token): string
{
    ['who' => $who, 'key' => $key, 'p' => $p, 'x' => $x] = $see;
    $id = $who['id'];
    $back = "<a class='btn ghost' href='" . MCC_GOD_ROOM_AT . "?who={$id}'>Leave them be</a>";
    $top = god_show_head($id, $who['name'], e($p['name']), '', "gd-{$p['group']}");
    $hidden = ['do' => 'power', 'key' => $key];
    if ($see['plan'] !== null) {
        $lines = implode('', array_map(fn (string $l): string => '<li>' . e($l) . '</li>', $see['plan']));
        return god_show_frame("gd-reach gd-{$p['group']}", $top, '?who', $said, "<section class='gd-look'><h4>Think about it once more</h4>" . ($lines !== '' ? "<ul>{$lines}</ul>" : '<p>' . e($p['line']) . '</p>')
            . "<div class='gd-both'>" . god_show_button($id, 'Do it', $hidden + ['confirm' => 1, 'other' => $x['other'] ?: '', 'arg' => $x['arg'], 'sum' => $x['sum'] ?: ''], $token, 'danger') . "{$back}</div></section>");
    }
    $f = '';
    if (in_array('other', $p['fields'], true)) {
        $rows = '';
        $ideas = $see['could'] ? array_map(fn (array $c): array => [$c['id'], $c['name'], "{$c['trade']}, level {$c['level']}, {$c['city']}"], $see['could']) : $see['ideas'];
        foreach ($ideas as [$n, $name, $why]) {
            $rows .= "<li class='face'><input type='radio' id='gd-o-{$n}' name='pick' value='{$n}'" . ($x['other'] === $n ? ' checked' : '') . " /><label for='gd-o-{$n}'>" . art_face_img($n, 44) . '<span><b>' . e($name) . '</b>' . ($why !== '' ? '<small>' . e($why) . '</small>' : '') . '</span></label></li>';
        }
        $f .= '<fieldset><legend>' . ($see['could'] ? 'Which of these' : 'The other one') . '</legend>' . ($rows !== '' ? "<ul class='gd-pick'>{$rows}</ul>" : "<p class='gd-line'>Nobody springs to mind for " . e($who['name']) . ', but you may know better.</p>') . "<div class='gd-f'><label for='gd-other'>" . ($rows !== '' ? 'Or somebody else, by name or number' : 'By name or number') . "</label><input type='text' id='gd-other' name='other' maxlength='60' autocomplete='off' value='" . e($see['could'] ? '' : $see['typed']) . "' /></div></fieldset>";
    }
    if (in_array('arg', $p['fields'], true)) {
        if (!$see['options']) {
            return god_show_frame("gd-reach gd-{$p['group']}", $top, '?who', $said, "<section class='gd-look'><p>There is nothing of the kind that could be done for them as they are now.</p>{$back}</section>");
        }
        $rows = '';
        foreach ($see['options'] as $v => $label) {
            $v = (string)$v;
            $rows .= "<li><input type='radio' id='gd-a-" . e(preg_replace('/\W/', '-', $v)) . "' name='arg' value='" . e($v) . "'" . ($x['arg'] === $v || ($x['arg'] === '' && $rows === '') ? ' checked' : '') . " /><label for='gd-a-" . e(preg_replace('/\W/', '-', $v)) . "'>" . e((string)$label) . '</label></li>';
        }
        $f .= "<fieldset><legend>Which</legend><ul class='gd-pick'>{$rows}</ul></fieldset>";
    }
    if (in_array('sum', $p['fields'], true)) {
        $f .= "<div class='gd-f'><label for='gd-sum'>How much, in dollars</label><input type='text' inputmode='numeric' id='gd-sum' name='sum' maxlength='14' autocomplete='off' value='" . e($x['sum'] ?: '') . "' aria-describedby='gd-sum-h' /><small id='gd-sum-h'>It comes out of Old Man Harrow&#039;s vault. He can spare " . money_formatter($see['vault']) . ' today.</small></div>';
    }
    return god_show_frame("gd-reach gd-{$p['group']}", $top, '?who', $said, "<section class='gd-look'><p class='gd-line'>" . e($p['line']) . '</p>' . play_form(MCC_GOD_ROOM_AT . "?who={$id}", 'staff_god', $f . "<div class='gd-both'><button>" . ($p['heavy'] ? 'What would come of it' : 'Do it') . "</button>{$back}</div>", $hidden, 'gd-form', $token) . '</section>');
}

/* ---- one story ---- */

/** Before and after. $rows: god_before_after(). */
function god_show_table(array $rows, bool $over): string
{
    if (!$rows) {
        return "<p class='gd-none'>Nothing about them has changed yet that could be counted.</p>";
    }
    $o = '';
    $n = fn (mixed $v): string => preg_match('/^-?\$?[\d,]+\z/', (string)$v) ? " class='n'" : '';                         // a number is never broken in two
    foreach ($rows as $r) {
        $way = (string)($r['way'] ?? '');
        $way = in_array($way, ['up', 'down'], true) && !preg_match('/^\$?\d/', (string)$r['now']) ? 'new' : $way;      // an arrow is for a number
        $o .= '<tr' . (in_array($way, ['up', 'down', 'new'], true) ? " class='{$way}'" : '') . "><th scope='row'>" . e((string)$r['label']) . '</th>' . ((string)$r['was'] === (string)$r['now'] ? "<td colspan='2'{$n($r['now'])}>" . e((string)$r['now']) . '<small>as it was</small></td>'
            : "<td{$n($r['was'])}>" . e((string)$r['was']) . "</td><td{$n($r['now'])}>" . (in_array($way, ['up', 'down'], true) ? "<span class='gd-sr'>{$way} to </span>" : '') . e((string)$r['now']) . '</td>') . '</tr>';
    }
    return "<table class='gd-was'><thead><tr><td></td><th scope='col'>Before</th><th scope='col'>" . ($over ? 'After' : 'Now') . "</th></tr></thead><tbody>{$o}</tbody></table>";
}

/** A beat for each thing that happened, the latest on top. */
function god_show_beats(array $beats): string
{
    $o = $day = '';
    foreach ($beats as $b) {
        $d = date('l j F', (int)$b['at']);
        $o .= $d !== $day ? "<li class='day'>{$d}</li>" : '';
        $day = $d;
        $o .= '<li><time>' . date('H:i', (int)$b['at']) . '</time><p>' . e((string)$b['line']) . '</p>' . ((int)$b['who'] > 0 && $b['username'] !== null ? '<small>' . god_show_who((int)$b['who'], resident_plain((string)$b['username'])) . '</small>' : '') . '</li>';
    }
    return $o === '' ? "<p class='gd-none'>Nothing has happened yet. Give them a few hours.</p>" : "<ol class='gd-beats'>{$o}</ol>";
}

/** $a: god_room_act(). */
function god_show_act(array $a, string $said, string $token): string
{
    $p = god_powers()[$a['power']] ?? ['group' => 'gift', 'name' => 'Something'];
    $over = $a['ended'] > 0;
    $far = max(2, min(100, (int)round(100 * (time() - $a['began']) / max(1, $a['ends'] - $a['began']))));
    $line = god_show_who($a['who'], $a['name']) . ($a['other'] > 0 && $a['other_name'] !== '' ? ' and ' . god_show_who($a['other'], $a['other_name']) : '') . '<br>Begun ' . date('j F, H:i', $a['began']) . '. '
        . ($over ? ['stop' => 'You let go of it ', 'gone' => 'They left the city '][$a['how']] ?? 'It ended ' : 'It runs until ') . date('j F, H:i', $over ? $a['ended'] : $a['ends']) . '.';
    $came = $a['was'] && $a['now'] ? god_what_came($a, $a['was'], $a['now']) : '';
    $head = god_show_head($a['who'], $a['title'] !== '' ? $a['title'] : (string)$p['name'], $line, $over ? '' : "<i class='gd-bar' style='--v:{$far}%'></i>" . god_show_button(0, 'Let go of it', ['do' => 'stop', 'act' => $a['id']], $token, 'ghost'), "gd-{$p['group']}");
    return god_show_frame("gd-act gd-{$p['group']}", $head, '?act', $said, ($came !== '' ? "<p class='gd-came'>" . e($came) . '</p>' : '') . "<div class='gd-two'><section><h4>" . ($over ? 'How it went' : 'How it is going') . '</h4>' . god_show_beats($a['beats']) . '</section><section><h4>Before and ' . ($over ? 'after' : 'now') . '</h4>'
        . ($a['was'] && $a['now'] ? god_show_table(god_before_after($a['was'], $a['now']), $over) : "<p class='gd-none'>There is no after: they are not here any more.</p>") . god_show_hearts($a['hearts']) . '</section></div>');
}

/* ---- the book ---- */

function god_show_book(array $past, int $n, int $from, string $said): string
{
    $pages = '';
    for ($i = 0, $last = intdiv(max(0, $n - 1), MCC_GOD_ROOM_PAGE); $last > 0 && $i <= $last; $i++) {
        $here = $i === intdiv($from, MCC_GOD_ROOM_PAGE);
        if ($i === 0 || $i === $last || abs($i - intdiv($from, MCC_GOD_ROOM_PAGE)) <= 1) {
            $pages .= $here ? "<b aria-current='page'>" . ($i + 1) . '</b>' : "<a href='" . MCC_GOD_ROOM_AT . '?at=book&amp;st=' . $i * MCC_GOD_ROOM_PAGE . "'>" . ($i + 1) . '</a>';
        }
    }
    return god_show_frame('gd-book', "<header class='gd-low'><h3>The book</h3><p>" . ($n > 0 ? god_show_n($n, 'story', 'stories') . ', and what came of ' . ($n === 1 ? 'it' : 'each') . '.' : 'Every story ends here, with what came of it.') . '</p></header>', '?at=book', $said,
        ($past ? god_show_done($past, 0) : "<p class='gd-none'>Nothing has ended yet. A story takes a few days.</p>") . ($pages !== '' ? "<nav class='gd-pages' aria-label='Pages'>{$pages}</nav>" : ''));
}

/* ---- the chosen one ---- */

/** One of their figures over the days: a line, the first and the last written beside it. $points: [[at, number]]. */
function god_show_line(string $what, array $points, bool $money): string
{
    $say = fn (int $n): string => $money ? worth_short($n) : number_format($n);
    $n = array_column($points, 1);
    if (!$n) {
        return '';
    }
    [$low, $high, $first, $last] = [min($n), max($n), $n[0], $n[count($n) - 1]];
    $moved = $last === $first ? 'as it was' : ($last > $first ? 'up from ' : 'down from ') . $say($first);
    $svg = '';
    if ($high > $low) {
        [$from, $to] = [$points[0][0], $points[count($points) - 1][0]];
        $x = fn (int $t): float => round(4 + 312 * ($t - $from) / max(1, $to - $from), 1);
        $y = fn (int $v): float => round(72 - 62 * ($v - $low) / ($high - $low), 1);
        $line = implode(' ', array_map(fn (array $p): string => $x($p[0]) . ',' . $y($p[1]), $points));
        $wide = round(312 / count($points), 1);
        $tips = implode('', array_map(fn (array $p): string => "<rect x='" . round($x($p[0]) - $wide / 2, 1) . "' y='0' width='{$wide}' height='80'><title>" . date('D j M, H:i', $p[0]) . ': ' . $say($p[1]) . '</title></rect>', $points));
        $svg = "<svg viewBox='0 0 320 80' role='img' aria-label='" . e("{$what}, from " . $say($first) . ' to ' . $say($last)) . "'><path class='g' d='M4 76H316'/><polyline points='{$line}'/><circle cx='{$x($to)}' cy='{$y($last)}' r='4'/>{$tips}</svg>";
    }
    return "<figure><figcaption>{$what}</figcaption><b>" . $say($last) . "</b><small>{$moved}</small>{$svg}</figure>";
}

/** $see: god_room_chosen(). */
function god_show_chosen(array $see, string $said, string $token): string
{
    if ($see['c'] === null) {
        return god_show_frame('gd-watch', "<header class='gd-low'><h3>Nobody is chosen</h3><p>Choose one of them, and from then on their life is set down here as they live it. They are not told, and nothing is made easier for them. That is what the rest of the hand is for.</p>" . god_show_finder() . '</header>', '?at=chosen', $said,
            "<section><h4>Or one of these</h4><ul class='gd-cards gd-choose'>" . implode('', array_map(fn (array $s): string => str_replace('</li>', god_show_button($s[1]['id'], 'Choose them', ['do' => 'choose'], $token, 'ghost') . '</li>', god_show_card($s[1], $s[0])), $see['suggest'])) . '</ul></section>'
            . ($see['before'] ? '<section><h4>Those before</h4>' . god_show_list(array_map(fn (array $b): array => [god_show_who($b['userid'], $b['name']), e(date('j F', $b['since']) . ' to ' . date('j F', $b['ended']))], $see['before']), '') . '</section>' : ''));
    }
    $c = $see['c'];
    $p = $see['pic'];
    $id = (int)$c['userid'];
    $lines = '';
    foreach (['Money' => [1, true], 'Level' => [2, false], 'Clout' => [3, false]] as $what => [$i, $money]) {
        $lines .= god_show_line($what, array_map(fn (array $s): array => [(int)$s[0], (int)$s[$i]], $see['series']), $money);
    }
    $life = $day = '';
    foreach ($see['life'] as $l) {
        $d = date('l j F', (int)$l['at']);
        $life .= $d !== $day ? "<li class='day'>{$d}</li>" : '';
        $day = $d;
        $life .= '<li><time>' . date('H:i', (int)$l['at']) . '</time>' . ui_icon(isset(MCC_ICONS[$l['icon'] ?? '']) ? $l['icon'] : 'star', 20) . '<p>' . e((string)$l['text']) . '</p></li>';
    }
    $name = $see['name'];
    $head = god_show_head($id, $name, $p ? e('Level ' . number_format($p['level']) . ', in ' . $p['city_name'] . '.') . '<br><b>' . e(rtrim(god_show_state($p), '.')) . '.</b>' : 'They are not in the city any more.',
        ($p ? "<p class='gd-links'><a href='" . MCC_GOD_ROOM_AT . "?who={$id}'>Reach into this life</a><a href='viewuser.php?u={$id}'>Their profile</a></p>" : '') . god_show_button(0, 'Let go of them', ['do' => 'unchoose'], $token, 'ghost'));
    return god_show_frame('gd-watch', $head, '?at=chosen', $said, ($see['day'] !== '' ? "<p class='gd-came'>" . e($see['day']) . '</p>' : '') . "<section><h4>Since " . date('j F', (int)$c['since']) . "</h4><div class='gd-lines-of'>{$lines}</div></section><section><h4>As it is lived</h4>"
        . ($life !== '' ? "<ol class='gd-beats gd-lived'>{$life}</ol>" : "<p class='gd-none'>Nothing worth writing down yet. They have only just got up.</p>") . '</section>');
}
