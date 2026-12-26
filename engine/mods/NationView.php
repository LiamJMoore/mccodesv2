<?php
declare(strict_types=1);

/**
 * LMCodes: what the cities think of each other, as it looks (Nation.php and the files beside it). It only reads, and it knows nothing of what a war or a law is: it draws the cards that the parts give it (nation_card()).
 *
 *   nations.php          for everybody: the map, one city (?city=), one pair (?a=&b=), what is on (?at=on, and ?part= for one part of it), and the record (?at=record)
 *   staff_nations.php    for an administrator: every pair at once, a corner for each part, and what can be done about any of it
 *
 * How two cities get on has a colour and a mark of its own, and a line of its own on the map, so nothing hangs on telling red from blue.
 *
 * QUERIES. The parts may ask four questions each and a lever one or more for whether it can be pulled, so what is on a page is shown for as long as there is room (nation_show_room()): a part that would not fit is a link to a
 * page of its own, and a lever that was not asked is offered all the same, because it is asked again when it is pulled.
 */
const MCC_NATION_ASKS = 23;                 // what a page may have asked the database when it stops asking for more. 24 is the most for any page of the game
const MCC_NATION_CORNERS = ['map' => ['The map', 'Who gets on with whom'], 'on' => ['What is on', 'Wars, laws and trouble'], 'record' => ['The record', 'What is over']];
const MCC_NATION_ROOMS = ['map' => 'The map', 'ties' => 'Deals', 'war' => 'War', 'laws' => 'Laws', 'unrest' => 'Unrest', 'rising' => 'The rising', 'book' => 'The record'];
/** What each part is called on the page: [heading, what is said when there is nothing of it]. In the order that matters. */
const MCC_NATION_PARTS = [
    'war' => ['War', 'Nobody is at war. The cities make do with letters.'],
    'rising' => ['The rising', 'Nobody has got up against anybody. The benches in the square are taken, but by people eating lunch.'],
    'unrest' => ['In the streets', 'The streets are quiet. The ones who usually shout have a cold.'],
    'laws' => ['The laws, and the bill', 'There is no bill before the Dons, and no law of theirs that anybody has noticed.'],
    'ties' => ['What is signed', 'Nothing is signed between any two of them. They have run out of pens, or of patience.'],
];
/** From so much anger on, of a thousand: what it is like. */

/* ---- small pieces ---- */

/** How many questions this page has asked, and whether so many more fit. */
function nation_show_room(int $more = 1): bool
{
    global $db;
    return $db->num_queries - (int)($GLOBALS['MCC_CLOCK_QUERIES'] ?? 0) + $more <= MCC_NATION_ASKS;
}

/** A number with its sign, as HTML. */
function nation_show_n(int $n): string
{
    return ($n > 0 ? '+' : ($n < 0 ? '&minus;' : '')) . abs($n);
}

/** The mark of a mood. Each has a shape of its own: a cross, an arrow down, a dash, an arrow up, and two rings that hold on to each other. */
function nation_show_mark(string $mood): string
{
    $d = ['foe' => 'M4 4l10 10M14 4L4 14', 'sour' => 'M3 6l6 7 6-7', 'even' => 'M4 9h10', 'warm' => 'M3 12l6-7 6 7', 'ally' => 'M7 5a4 4 0 100 8 4 4 0 000-8zM11 5a4 4 0 100 8 4 4 0 000-8z'][$mood] ?? 'M4 9h10';
    return "<svg class='nx-i m-{$mood}' viewBox='0 0 18 18' width='18' height='18' aria-hidden='true'><path d='{$d}'/></svg>";
}

function nation_show_city(int $city, string $page = 'nations.php'): string
{
    return "<a href='{$page}?city={$city}'>" . e(city_name($city)) . '</a>';
}

/** What an anger of so much is like. */
function nation_show_temper(int $anger): string
{
    return nation_anger_word($anger);                                    // the same words for the same number everywhere (NationUnrest.php)
}

/** The city a player is Don of, or 0. No query. */
function nation_show_don(int $userid): int
{
    foreach (hall_state() as $id => $c) {
        if ($userid > 0 && $c['don'] === $userid) {
            return $id;
        }
    }
    return 0;
}

/** Every pair from one city's side: city => its tie, the best of friends first. */
function nation_show_of(int $city): array
{
    $out = [];
    foreach (nation_ties() as $t) {
        if ($t['a'] === $city || $t['b'] === $city) {
            $out[$t['a'] === $city ? $t['b'] : $t['a']] = $t;
        }
    }
    $out = array_intersect_key($out, hall_state());
    uasort($out, fn (array $x, array $y): int => $y['score'] <=> $x['score']);
    return $out;
}

/** Whoever has the office there: who, and what they are. As HTML. */
function nation_show_office(int $city): string
{
    $c = hall_state()[$city];
    if ($c['don'] > 0) {
        return "<a href='viewuser.php?u={$c['don']}'>" . e(resident_plain($c['don_name'])) . '</a>' . (nation_player($city) ? (cast_named($c['don_name']) ? ', played by an AI' : ', a player') : '');
    }
    return $c['runs'] !== '' ? e($c['runs']) : 'Nobody. The caretaker has the keys';
}

/** A bar from the middle: how far something is from nothing, either way. */
function nation_show_bar(int $n, int $most = 100): string
{
    $w = round(min(50, abs($n) * 50 / max(1, $most)), 1);
    return "<span class='nx-bar' aria-hidden='true'><i class='" . ($n < 0 ? 'no' : 'yes') . "' style='width:{$w}%'></i></span>";
}

/** Reasons with their weights: [[words, points, since], ...]. */
function nation_show_why(array $why, bool $when = false): string
{
    $most = max(20, ...array_map(fn (array $w): int => abs((int)$w[1]), $why ?: [[0, 0]]));
    $o = '';
    foreach ($why as $w) {
        $o .= '<li><span>' . e((string)$w[0]) . ($when && ($w[2] ?? 0) > 0 ? ' <small>' . e(health_ago(time() - (int)$w[2])) . '</small>' : '') . '</span>' . nation_show_bar((int)$w[1], $most) . '<b>' . nation_show_n((int)$w[1]) . '</b></li>';
    }
    return "<ul class='nx-why'>{$o}</ul>";
}

/** Lines of the record under the day they are of. */
function nation_show_news(array $rows, string $page = 'nations.php', bool $links = true): string
{
    [$o, $day] = ['', ''];
    foreach ($rows as $r) {
        $on = date('l j F', (int)$r['at']);
        [$a, $b] = [(int)$r['a'], (int)$r['b']];
        $to = !$links ? '' : ($a > 0 && $b > 0 && $a !== $b ? "{$page}?a={$a}&amp;b={$b}" : ($a > 0 ? "{$page}?city={$a}" : ''));
        $o .= ($on === $day ? '' : ($day === '' ? '' : '</ul>') . "<h5>{$on}</h5><ul class='nx-news'>") . '<li' . ((int)$r['weight'] >= 3 ? " class='big'" : '') . '><time>' . date('H:i', (int)$r['at']) . '</time><span>' . e((string)$r['line']) . ($to !== '' ? " <a href='{$to}'>" . e($b > 0 && $a !== $b ? 'These two' : city_name($a)) . '</a>' : '') . '</span></li>';
        $day = $on;
    }
    return $o . '</ul>';
}

/* ---- the map ---- */

/**
 * The cities in a ring, and a line between every two that have something to say to each other: 400 by 372, for a phone as it is. For one city ($of) all of its lines are there. $war: the two who are at it, or null.
 * The list under it says the same.
 */
function nation_show_ring(int $of = 0, ?array $war = null, string $page = 'nations.php'): string
{
    $cities = array_keys(hall_state());
    $n = max(1, count($cities));
    [$at, $o] = [[], ''];
    foreach ($cities as $i => $id) {
        $turn = 2 * M_PI * $i / $n - M_PI / 2;
        $at[$id] = [round(200 + 122 * cos($turn), 1), round(186 + 138 * sin($turn), 1), $turn];
    }
    $lines = $of > 0 ? array_values(nation_show_of($of)) : nation_ties();
    // the ones who only nod: the furthest from the middle of them are leaning somewhere, and that is worth a thin line
    $lean = array_filter($lines, fn (array $t): bool => $t['mood'] === 'even' && abs($t['score']) >= 10);
    usort($lean, fn (array $x, array $y): int => abs($y['score']) <=> abs($x['score']));
    $lean = $of > 0 ? array_filter($lines, fn (array $t): bool => $t['mood'] === 'even') : array_slice($lean, 0, 8);
    $draw = [...$lean, ...array_filter($lines, fn (array $t): bool => $t['mood'] !== 'even')];
    usort($draw, fn (array $x, array $y): int => abs($x['score']) <=> abs($y['score']));
    $marks = '';
    foreach ($draw as $t) {
        if (!isset($at[$t['a']], $at[$t['b']])) {
            continue;
        }
        [[$x, $y], [$u, $v]] = [$at[$t['a']], $at[$t['b']]];
        $fight = $war !== null && ($war['phase'] ?? 'war') !== 'talk' && nation_pair((int)$war['a'], (int)$war['b']) === [$t['a'], $t['b']];
        // every line bends a little towards the middle, so that neighbours' lines do not lie on the edge of the ring
        [$cx, $cy] = [round((($x + $u) / 2) * 0.72 + 200 * 0.28, 1), round((($y + $v) / 2) * 0.72 + 186 * 0.28, 1)];
        $o .= "<path class='" . ($fight ? 'war' : 'm-' . $t['mood']) . "' d='M{$x} {$y}Q{$cx} {$cy} {$u} {$v}'/>";
        [$mx, $my] = [round(($x + 2 * $cx + $u) / 4, 1), round(($y + 2 * $cy + $v) / 4, 1)];
        if ($fight) {
            $marks .= "<g class='war' transform='translate({$mx} {$my})'><circle r='11'/><path d='M-5-5L5 5M5-5L-5 5'/></g>";
        }
    }
    foreach ($at as $id => [$x, $y, $turn]) {
        $words = explode(' ', city_name($id), 2);
        $side = cos($turn);
        $anchor = $side > 0.2 ? 'start' : ($side < -0.2 ? 'end' : 'middle');
        [$lx, $ly] = [round($x + 19 * $side, 1), round($y + 21 * sin($turn), 1)];
        $ly = $anchor === 'middle' ? ($turn < 0 ? $y - 18 - 14 * (count($words) - 1) : $y + 29) : $ly + (count($words) > 1 ? -2 : 5);
        $label = '';
        foreach ($words as $k => $w) {
            $label .= "<tspan x='{$lx}'" . ($k > 0 ? " dy='14'" : '') . '>' . e($w) . '</tspan>';
        }
        $marks .= "<a href='{$page}?city={$id}' class='" . trim(($id === $of ? 'on ' : '') . (nation_out($id) ? 'out ' : '') . (nation_player($id) ? 'you' : '')) . "'><circle class='hit' cx='{$x}' cy='{$y}' r='22'/><circle cx='{$x}' cy='{$y}' r='" . ($id === $of ? 13 : 9) . "'/><text x='{$lx}' y='{$ly}' text-anchor='{$anchor}'>{$label}</text></a>";
    }
    return "<svg class='nx-ring' viewBox='0 0 400 372' role='group' aria-label='" . e($of > 0 ? 'How ' . city_name($of) . ' gets on with the others' : 'How the cities get on with each other') . ". The list below says the same.'>{$o}{$marks}</svg>";
}

/** What the lines on the map mean. */
function nation_show_key(): string
{
    $o = '';
    foreach (array_reverse(MCC_NATION_MOODS) as $mood => [, $name]) {
        $o .= "<li><svg viewBox='0 0 34 10' width='34' height='10' aria-hidden='true'><path class='m-{$mood}' d='M1 5h32'/></svg>" . e($name) . '</li>';
    }
    return "<ul class='nx-key'>{$o}</ul>";
}

/** Who gets on with whom, in words: one heading for each mood, with its pairs under it. */
function nation_show_pairs(string $page = 'nations.php'): string
{
    $by = array_fill_keys(array_keys(MCC_NATION_MOODS), []);
    foreach (nation_ties() as $t) {
        $by[$t['mood']][] = $t;
    }
    $list = function (array $all, string $mood) use ($page): string {
        usort($all, fn (array $x, array $y): int => $mood === 'even' || $mood === 'warm' || $mood === 'ally' ? $y['score'] <=> $x['score'] : $x['score'] <=> $y['score']);
        $draw = fn (array $some): string => "<ul class='nx-pairs'>" . implode('', array_map(fn (array $t): string => "<li><a href='{$page}?a={$t['a']}&amp;b={$t['b']}'>" . e(city_name($t['a']) . ' and ' . city_name($t['b'])) . '</a> <b>' . nation_show_n($t['score']) . '</b></li>', $some)) . '</ul>';
        return $mood === 'even' || count($all) < 9 ? $draw($all) : $draw(array_slice($all, 0, 6)) . "<details id='nx-{$mood}'><summary>" . (count($all) - 6) . ' more</summary>' . $draw(array_slice($all, 6)) . '</details>';
    };
    $o = '';
    foreach (['foe', 'sour', 'ally', 'warm'] as $mood) {
        if ($by[$mood]) {
            [, $name, $line] = MCC_NATION_MOODS[$mood];
            $o .= "<div class='nx-mood'><h5>" . nation_show_mark($mood) . e($name) . '</h5><p>' . e($line) . '</p>' . $list($by[$mood], $mood) . '</div>';
        }
    }
    $n = count($by['even']);
    return ($o === '' ? "<p>Nobody has fallen out with anybody yet, and nobody has fallen in love either. Give them a day.</p>" : "<div class='nx-moods'>{$o}</div>")
        . ($n > 0 ? "<details id='nx-even'><summary>" . nation_show_mark('even') . ($o === '' ? 'All ' : 'The other ') . "{$n} are correct with each other</summary><p>They nod. The nearer the top of the list, the warmer the nod.</p>" . $list($by['even'], 'even') . '</details>' : '');
}

/** The thirteen others, from one city's side. */
function nation_show_others(int $city, string $page = 'nations.php'): string
{
    $o = '';
    foreach (nation_show_of($city) as $id => $t) {
        $o .= "<li><a href='{$page}?a=" . min($city, $id) . '&amp;b=' . max($city, $id) . "'>" . nation_show_mark($t['mood']) . '<span>' . e(city_name($id)) . '<small>' . e(MCC_NATION_MOODS[$t['mood']][1]) . '</small></span>' . nation_show_bar($t['score']) . '<b>' . nation_show_n($t['score']) . '</b></a></li>';
    }
    return $o === '' ? '<p>Nothing has been written down about them yet.</p>' : "<ul class='nx-others'>{$o}</ul>";
}

/* ---- what is on ---- */

/** A front line: two towns, the ground between them, and where the line runs. $at: how much of the ground is the left one's, in percent. */
function nation_show_front(array $bar): string
{
    $at = max(0, min(100, (int)$bar['at']));
    $x = 62 + round($at * 2.76, 1);
    $r = art_random(crc32($bar['left'] . '/' . $bar['right']));
    $o = "<svg class='nx-front' viewBox='0 0 400 96' aria-hidden='true'><defs><pattern id='nxl' width='7' height='7' patternUnits='userSpaceOnUse' patternTransform='rotate(45)'><path d='M0 0v7'/></pattern><pattern id='nxr' width='7' height='7' patternUnits='userSpaceOnUse' patternTransform='rotate(-45)'><path d='M0 0v7'/></pattern></defs>"
        . "<path class='gl' d='M0 60H{$x}V96H0z'/><path fill='url(#nxl)' class='hl' d='M0 60H{$x}V96H0z'/><path class='gr' d='M{$x} 60H400V96H{$x}z'/><path fill='url(#nxr)' class='hr' d='M{$x} 60H400V96H{$x}z'/>";
    foreach ([[4, 'tl'], [348, 'tr']] as [$from, $class]) {
        for ($d = "M{$from} 60", $k = 0; $k < 5; $k++) {
            $h = $r(14, 44);
            $d .= 'V' . (60 - $h) . ($k % 2 ? 'h9' : 'l4.5-6 4.5 6') . "V60h.6";
        }
        $o .= "<path class='{$class}' d='{$d}z'/>";
    }
    $line = "M{$x} 44";
    foreach ([52, 60, 68, 76, 84, 92, 96] as $k => $y) {
        $line .= 'L' . ($x + ($k % 2 ? 6 : -6)) . " {$y}";
    }
    return $o . "<path class='line' d='{$line}'/><path class='flag' d='M{$x} 46V18l15 5-15 6'/></svg>";
}

/** The bar on a card: a front if it is a war, otherwise how far something is along. */
function nation_show_measure(array $c): string
{
    $b = $c['bar'];
    if (!is_array($b) || !isset($b['left'], $b['right'], $b['at'])) {
        return '';
    }
    $at = max(0, min(100, (int)$b['at']));
    return "<div class='nx-measure'>" . ($c['at'] === 'war' ? nation_show_front($b) : "<div class='nx-along' style='--at:{$at}%'><i></i></div>") . '<p><span>' . e((string)$b['left']) . '</span><span>' . e((string)$b['right']) . '</span></p></div>';
}

/** One thing that is going on. $do: what can be done about it, as HTML. $page: where the names of cities lead. */
function nation_show_card(array $c, string $do = '', string $page = 'nations.php'): string
{
    $tone = in_array($c['tone'], ['good', 'bad'], true) ? $c['tone'] : 'even';
    $now = time();
    $id = preg_replace('/\W/', '', $c['at']) . "-{$c['id']}-" . sprintf('%x', crc32($c['title']));
    $o = "<article class='nx-card t-{$tone}'><header><h5>" . e((string)$c['title']) . '</h5>' . ($c['tag'] !== '' ? '<em>' . e((string)$c['tag']) . '</em>' : '') . '</header>';
    $c['line'] !== '' && $o .= '<p>' . e((string)$c['line']) . '</p>';
    $o .= nation_show_measure($c);
    $facts = '';
    foreach ($c['facts'] as [$what, $much]) {
        $facts .= '<div><dt>' . e((string)$what) . '</dt><dd>' . (is_int($much) ? number_format($much) : e((string)$much)) . '</dd></div>';
    }
    $facts !== '' && $o .= "<dl>{$facts}</dl>";
    if ($c['list']) {
        $names = "<ul class='nx-names'>" . implode('', array_map(fn (array $x): string => '<li><b>' . e((string)$x[0]) . '</b>' . (($x[1] ?? '') !== '' ? ' <span>' . e((string)$x[1]) . '</span>' : '') . '</li>', $c['list'])) . '</ul>';
        $o .= count($c['list']) < 7 ? $names : "<details id='nx-names-{$id}'><summary>All " . count($c['list']) . " of them, by name</summary>{$names}</details>";
    }
    if ($c['why']) {
        $o .= "<details id='nx-why-{$id}'><summary>Why, and how much each of it weighs</summary>" . nation_show_why($c['why']) . '</details>';
    }
    $foot = array_map(fn (int $x): string => nation_show_city($x, $page), array_values(array_intersect(array_map(intval(...), $c['cities']), array_keys(hall_state()))));
    count($foot) > 5 && $foot = [];
    (int)$c['when'] > 0 && array_unshift($foot, "<time datetime='" . date('c', (int)$c['when']) . "'>" . e(ucfirst(harrow_room_when((int)$c['when'])) . ((int)$c['when'] > $now ? ', in ' . fair_left((int)$c['when'] - $now) : '')) . '</time>');
    $foot && $o .= "<p class='nx-foot'>" . implode(' ', $foot) . '</p>';
    return $o . ($do !== '' ? "<div class='nx-do'>{$do}</div>" : '') . '</article>';
}

/* ---- what can be said and done ---- */

/** A list to choose from. */
function nation_show_select(string $id, string $label, string $name, array $options, string $on = ''): string
{
    $o = '';
    foreach ($options as $v => $t) {
        $o .= "<option value='" . e((string)$v) . "'" . ((string)$v === $on ? ' selected' : '') . '>' . e((string)$t) . '</option>';
    }
    return "<span class='nx-f'><label for='{$id}'>" . e($label) . "</label><select id='{$id}' name='{$name}'>{$o}</select></span>";
}

/** Every city by name, but the one it is about. $mark: say which are a player's. */
function nation_show_cities(int $but = 0, bool $mark = false): array
{
    $out = [];
    foreach (hall_state() as $id => $c) {
        $id === $but || $out[$id] = city_name($id) . ($mark && nation_player($id) ? (cast_named(hall_state()[$id]['don_name']) ? ' (an AI\'s)' : ' (a player\'s)') : '');
    }
    return $out;
}

/**
 * The fields a lever or a word asks for, for as far as they are not filled in: [HTML, hidden fields]. $fill: ['a' => city, 'b' => city]. $way: both are known, but not who does it to whom, so that is asked.
 */
function nation_show_fields(string $key, array $takes, array $fill, bool $mark, bool $way = false, array $ways = []): array
{
    [$o, $hidden] = ['', []];
    if ($way && isset($takes['a'], $takes['b'])) {
        $o .= count($ways) === 1 ? "<input type='hidden' name='way' value='" . array_key_first($ways) . "' /><span class='nx-way'>" . e(current($ways)) . '</span>' : nation_show_select("nx-{$key}-way", 'Which way', 'way', $ways);
    } else {
        foreach (['a' => isset($takes['b']) ? 'Which city' : 'Where', 'b' => 'And which other'] as $k => $label) {
            if (!isset($takes[$k])) {
                continue;
            }
            if (($fill[$k] ?? 0) > 0) {
                $hidden[$k] = $fill[$k];
            } else {
                $all = nation_show_cities($k === 'b' ? (int)($fill['a'] ?? 0) : 0, $mark);
                $free = array_values(array_filter(array_keys($all), fn (int $x): bool => !nation_player($x)));          // what is offered first is something that can be done
                $o .= nation_show_select("nx-{$key}-{$k}", $label, $k, $all, (string)($free[$k === 'b' && !isset($fill['a']) ? 1 : 0] ?? ''));
            }
        }
    }
    isset($takes['arg']) && $o .= nation_show_select("nx-{$key}-arg", 'What exactly', 'arg', $takes['arg']);
    return [$o, $hidden];
}

/** A card's button that leaves the choice open: then it is asked beside the button. */
function nation_show_choice(array $takes, array &$args, string $id): string
{
    if (!isset($takes['arg']) || $args['arg'] !== '') {
        return '';
    }
    unset($args['arg']);
    return nation_show_select("nx-{$id}-arg", 'What exactly', 'arg', $takes['arg']);
}

/** What stands on a card for whoever is looking: the words of a player that are theirs to say. */
function nation_show_card_says(array $c, int $userid, int $mine, string $to, string $token): string
{
    $o = '';
    foreach ($c['says'] as [$key, $args, $words]) {
        $s = $GLOBALS['mcc_nation_says'][$key] ?? null;
        $args = nation_args($args);
        $s !== null && $s['who'] === 'don' && $args['a'] === 0 && $args['a'] = $mine;          // any Don may say it, for their own city
        if ($s === null || ($s['who'] === 'don' && ($mine === 0 || $args['a'] !== $mine))) {
            continue;
        }
        $why = isset($s['bar']) && nation_show_room(3) ? $s['bar']($args, $userid) : null;
        $o .= $why !== null ? '<p class="nx-not"><b>' . e((string)$words) . ':</b> ' . e($why) . '</p>' : play_form($to, 'nations', nation_show_choice($s['takes'], $args, "{$key}-{$args['id']}") . '<button' . (count($c['says']) > 1 ? " class='ghost'" : '') . '>' . e((string)$words) . '</button>', array_filter(['do' => 'say', 'say' => $key] + $args), 'nx-line', $token);
    }
    return $o;
}

/** What a player can say of their own accord in this corner. $parts: whose words. $fill: the city or the two they are looking at. */
function nation_show_says(array $parts, int $userid, int $mine, string $to, string $token, array $fill = []): string
{
    [$don, $all] = ['', ''];
    foreach ($GLOBALS['mcc_nation_says'] as $key => $s) {
        if (!in_array($s['at'], $parts, true) || isset($s['takes']['id']) || ($s['who'] === 'don' && $mine === 0)) {
            continue;
        }
        $is = $s['who'] === 'don' ? ['a' => $mine] : [];
        if ($s['who'] === 'don' && isset($s['takes']['b'])) {       // looking at another city, or at theirs and another: that is who it is about
            $other = array_values(array_diff(array_filter($fill), [$mine]));
            count($other) === 1 && $is['b'] = $other[0];
        } elseif ($s['who'] !== 'don') {
            $is = array_filter($fill);
        }
        [$fields, $hidden] = nation_show_fields($key, $s['takes'], $is, false);
        $s['who'] === 'don' && $hidden['a'] = $mine;
        ($hidden['b'] ?? 0) > 0 && $fields .= "<span class='nx-way'>" . ($s['who'] === 'don' ? 'To ' . e(city_name($hidden['b'])) : e(city_name($hidden['a'] ?? 0) . ' and ' . city_name($hidden['b']))) . '</span>';
        $why = !str_contains($fields, '<select') && isset($s['bar']) && nation_show_room(3) ? $s['bar'](nation_args($hidden), $userid) : null;
        $form = "<div class='nx-say'><h5>" . e($s['name']) . '</h5><p>' . e($s['line']) . '</p>' . ($why !== null ? '<p class="nx-not">' . e($why) . '</p>' : play_form($to, 'nations', "{$fields}<button class='ghost'>" . e($s['name']) . '</button>', ['do' => 'say', 'say' => $key] + $hidden, 'nx-line', $token)) . '</div>';
        $s['who'] === 'don' ? $don .= $form : $all .= $form;
    }
    return ($don === '' ? '' : "<section class='nx-desk' id='desk'><h4>Your desk in " . e(city_name($mine)) . '</h4><p class="quiet">You are the Don, so nobody does any of this for you. Saying nothing is an answer too, and it is never held against you.</p>' . $don . '</section>')
        . ($all === '' ? '' : "<section class='nx-desk'><h4>What you can say</h4><p class='quiet'>It costs you nothing, and it earns you nothing.</p>{$all}</section>");
}

/** What stands on a card for an administrator. $asked: the residents stand still, so nothing is asked of anybody. */
function nation_show_card_levers(array $c, string $to, string $token, bool $still): string
{
    $o = '';
    $told = [];                                                          // one that has no second look says here what it does. A title is not to be read on a phone
    foreach ($c['levers'] as [$key, $args, $words]) {
        $l = $GLOBALS['mcc_nation_levers'][$key] ?? null;
        if ($l === null) {
            continue;
        }
        $args = nation_args($args);
        $why = !$still && nation_show_room(4) ? nation_bar($key, $args) : null;
        $o .= $why !== null ? '<p class="nx-not"><b>' . e((string)$words) . ':</b> ' . e($why) . '</p>'
            : play_form($to, 'staff_nations', nation_show_choice($l['takes'], $args, "{$key}-{$args['id']}") . "<button class='ghost'" . ($still ? ' disabled' : '') . ' title="' . e($l['line']) . '">' . e((string)$words) . ($l['heavy'] ? '&hellip;' : '') . '</button>', array_filter(['do' => 'pull', 'lever' => $key] + $args), 'nx-line', $token);
        $why === null && !$l['heavy'] && $told[$key] ??= '<p><small><b>' . e((string)$words) . ':</b> ' . e($l['line']) . '</small></p>';
    }
    return $o . implode('', $told);
}

/** The levers of these corners that need no card. $fill: ['a' => city] or both. What cannot be done says why, as far as there is room to ask. */
function nation_show_levers(array $parts, string $to, string $token, bool $still, array $fill = [], array $needs = []): string
{
    $all = [];
    foreach ($GLOBALS['mcc_nation_levers'] as $key => $l) {
        if (!in_array($l['at'], $parts, true) || isset($l['takes']['id']) || array_diff($needs, array_keys($l['takes'])) || ($needs === ['a'] && isset($l['takes']['b']))) {
            continue;
        }
        $pair = isset($fill['a'], $fill['b'], $l['takes']['b']);
        $ways = $not = [];
        if ($pair) {                                                     // either of them may be the one who begins it
            foreach ([[$fill['a'], $fill['b']], [$fill['b'], $fill['a']]] as [$a, $b]) {
                $why = !$still && !isset($l['takes']['arg']) && nation_show_room(4) ? nation_bar($key, ['a' => $a, 'b' => $b]) : null;
                $name = city_name($a) . ', to ' . city_name($b);
                $why === null ? $ways["{$a}-{$b}"] = $name : $not[$why][] = $name;
            }
        }
        [$fields, $hidden] = nation_show_fields($key, $l['takes'], $fill, true, $pair, $ways);
        if (!$pair && $fields === '' && !$still && nation_show_room(4) && ($why = nation_bar($key, $hidden)) !== null) {
            $not[$why] = [];
        }
        $form = ($pair && !$ways) || (!$pair && $not) ? '' : play_form($to, 'staff_nations', "{$fields}<button class='ghost'" . ($still ? ' disabled' : '') . '>' . e($l['name']) . ($l['heavy'] ? '&hellip;' : '') . '</button>', ['do' => 'pull', 'lever' => $key] + $hidden, 'nx-line', $token);
        foreach ($not as $why => $who) {
            $form .= '<p class="nx-not">' . (count($who) === 1 ? '<b>' . e($who[0]) . ':</b> ' . e($why) : e($why)) . '</p>';
        }
        $all[$key] = [e($l['name']), '<p>' . e($l['line']) . "</p>{$form}"];
    }
    $o = '';
    foreach ($all as $key => [$name, $in]) {                             // more than a few, and they are shut until one is wanted
        $o .= count($all) > 3 ? "<details class='nx-say' id='nx-lever-{$key}'><summary>{$name}</summary>{$in}</details>" : "<div class='nx-say'><h5>{$name}</h5>{$in}</div>";
    }
    return $o;
}

/** The second look at a heavy one: what it does, what is likely to come of it, and two ways out. */
function nation_show_look(string $key, array $args, string $to, string $token): string
{
    $l = $GLOBALS['mcc_nation_levers'][$key];
    $lines = isset($l['plan']) ? $l['plan']($args) : [];
    $who = array_map(city_name(...), array_filter([isset($l['takes']['a']) ? $args['a'] : 0, isset($l['takes']['b']) ? $args['b'] : 0]));
    $arg = $l['takes']['arg'][$args['arg']] ?? '';
    return "<section class='nx-look' id='look'><h4>" . e($l['name']) . ($who || $arg !== '' ? '<small>' . e(implode(', to ', $who) . ($who && $arg !== '' ? ': ' . lcfirst($arg) : $arg)) . '</small>' : '') . '</h4><p>' . e($l['line']) . '</p>'
        . ($lines ? '<ul>' . implode('', array_map(fn (string $x): string => '<li>' . e($x) . '</li>', $lines)) . '</ul>' : '')
        . "<div class='nx-do'>" . play_form($to, 'staff_nations', "<button class='danger'>Do it</button>", array_filter(['do' => 'pull', 'lever' => $key, 'sure' => 1] + $args), '', $token) . "<a class='btn ghost' href='" . e($to) . "'>Leave it</a></div></section>";
}

/* ---- nations.php ---- */

/** The top of the page: where one can look. */
function nation_show_nav(string $page, array $names, string $on): string
{
    $o = '';
    $first = array_key_first($names);
    foreach ($names as $k => $name) {
        $o .= "<a href='{$page}" . ($k === $first ? '' : "?at={$k}") . "'" . ($k === $on ? " class='on' aria-current='page'" : '') . '>' . e(is_array($name) ? $name[0] : $name) . '</a>';
    }
    return "<nav class='tabs' aria-label='The cities'>{$o}</nav>";
}

/** Who is at war, or about to be, in a sentence. */
function nation_show_war_words(array $war): string
{
    [$a, $b] = [city_name((int)$war['a']), city_name((int)$war['b'])];
    return ($war['phase'] ?? 'war') === 'talk' ? "{$a} has sent {$b} a letter with a date in it, and then it is war." : "{$a} and {$b} are at war.";
}

/** One line on whoever is at war, for the map. */
function nation_show_war_line(?array $war, string $to): string
{
    return $war === null ? '' : "<p class='nx-now'>" . nation_show_mark('foe') . '<span>' . e(nation_show_war_words($war)) . " <a href='{$to}'>How it stands</a></span></p>";
}

function nation_show_map(int $userid, int $mine, string $token): string
{
    $war = function_exists('nation_war') ? nation_war() : null;
    return nation_show_war_line($war, 'nations.php?at=on&amp;part=war') . "<div class='nx-map'><figure>" . nation_show_ring(0, $war) . '<figcaption>' . nation_show_key() . "</figcaption></figure><section><h4>Who gets on with whom</h4><p>The number is what all their reasons come to, from &minus;100 to 100. Open a pair to read the reasons, or a city to see it from there.</p>" . nation_show_pairs() . '</section></div>'
        . nation_show_says(['ties'], $userid, $mine, 'nations.php', $token);
}

/** What is signed that a city has part in, in a word or two each. No query beyond nation_deals(). */
function nation_show_deals(int $a, int $b = 0): string
{
    $say = ['trade' => 'Trade, on good terms', 'pact' => 'A pact', 'toll' => 'A toll that {a} asks of {b}', 'embargo' => '{a} buys nothing from {b}', 'shut' => '{a} has shut the border to {b}', 'debt' => '{a} owes {b}'];
    $o = '';
    foreach (function_exists('nation_deals') ? nation_deals() : [] as $d) {
        [$x, $y] = [(int)$d['a'], (int)$d['b']];
        if (!in_array($a, [$x, $y], true) || ($b > 0 && !in_array($b, [$x, $y], true))) {
            continue;
        }
        $words = strtr($say[$d['kind']] ?? ucfirst((string)$d['kind']), ['{a}' => city_name($x), '{b}' => city_name($y)]);
        $o .= '<li><b>' . e($words) . ($d['kind'] === 'debt' && (int)$d['money'] > 0 ? ' ' . money_formatter((int)$d['money']) : '') . '</b>' . ($b > 0 || !in_array($d['kind'], ['trade', 'pact'], true) ? '' : ' with ' . nation_show_city($x === $a ? $y : $x)) . '<small>Since ' . e(date('j F', (int)$d['began'])) . ((int)$d['ends'] > time() ? ', for another ' . fair_left((int)$d['ends'] - time()) : '') . '</small></li>';
    }
    return $o === '' ? '' : "<ul class='nx-deals'>{$o}</ul>";
}

/** The head of a page about one city: who runs it and how it feels about that. */
function nation_show_standing(int $city): string
{
    $c = hall_state()[$city];
    $is = nation_cities()[$city];
    $party = $c['don'] > 0 && (string)$c['term']['party'] !== '' ? hall_party((string)$c['term']['party'])['name'] : '';
    return "<dl class='nx-who'><div><dt>Don</dt><dd>" . nation_show_office($city) . ($party !== '' ? '<small>' . e($party) . '</small>' : '') . '</dd></div><div><dt>The people</dt><dd>' . e(nation_show_temper($is['anger'])) . "<small>{$is['anger']} of 1,000, and " . (($to = nation_anger_goes($city)) === $is['anger'] ? 'it stays there' : "on its way to {$to}") . ' as things are</small></dd></div>'
        . '<div><dt>The union</dt><dd>' . (nation_out($city) ? 'Has left it<small>Until ' . e(harrow_room_when($is['out_until'])) . ', if nobody comes to their senses</small>' : 'A member<small>' . ($c['don'] > 0 ? 'With a seat at the Dons&rsquo; table' : 'With an empty chair at the Dons&rsquo; table') . '</small>') . '</dd></div></dl>'
        . (($why = array_slice(nation_anger_why($city), 0, 8)) ? "<details id='nx-anger'><summary>What the people have against anybody</summary><p>As it was last counted. A point is worth ten of the thousand.</p>" . nation_show_why($why) . '</details>' : '');
}

function nation_show_one(int $city, int $userid, int $mine, string $token): string
{
    $war = function_exists('nation_war') ? nation_war() : null;
    $war = $war !== null && in_array($city, [(int)$war['a'], (int)$war['b']], true) ? $war : null;
    $name = e(city_name($city));
    $o = "<p class='nx-back'><a href='nations.php'>All the cities</a></p><h4 class='nx-title'>{$name}</h4>" . nation_show_war_line($war, 'nations.php?at=on&amp;part=war') . nation_show_standing($city)
        . "<div class='nx-map'><figure>" . nation_show_ring($city, $war) . '<figcaption>' . nation_show_key() . "</figcaption></figure><section><h4>What it makes of the others</h4>" . nation_show_others($city) . '</section></div>';
    $deals = nation_show_deals($city);
    $o .= '<div class="nx-two"><section><h4>What it has signed</h4>' . ($deals !== '' ? $deals : '<p>Nothing, with anybody. It keeps its pen in a drawer.</p>') . '</section>';
    $news = nation_news(10, $city);
    $trade = nation_show_room(count($GLOBALS['mcc_nation_parts'])) ? nation_reasons($city) : [];
    $o .= '<section><h4>What that does to trade</h4>' . ($trade ? "<p>So much better or worse than it would be, for the residents' companies there.</p>" . nation_show_why($trade) : '<p>Nothing to speak of. Trade there goes by what is going on inside the city.</p>') . "<p><a href='follow.php?city={$city}'>Follow the money there</a></p></section></div>";
    $o .= '<section><h4>What has been going on</h4>' . ($news ? nation_show_news($news) : '<p>Nothing that anybody wrote down.</p>') . "<p><a href='cityhall.php?city={$city}'>City Hall</a></p></section>";
    return $o . nation_show_says(['ties'], $userid, $mine, "nations.php?city={$city}", $token, $city === $mine ? [] : ['b' => $city]);
}

/** Two cities: what it comes to, every reason for it, and what has happened. For both pages. */
function nation_show_two(int $a, int $b, string $page = 'nations.php'): string
{
    [$a, $b] = nation_pair($a, $b);
    $t = nation_tie($a, $b);
    [, $mood, $line] = MCC_NATION_MOODS[$t['mood']];
    $why = nation_why($a, $b);
    $sum = array_sum(array_column($why, 1));
    $moved = $t['score'] - $t['was'];
    $o = "<h4 class='nx-title'>" . nation_show_city($a, $page) . ' and ' . nation_show_city($b, $page) . "</h4><div class='nx-score m-{$t['mood']}'>" . nation_show_mark($t['mood']) . '<p><b>' . nation_show_n($t['score']) . '</b><span>' . e($mood) . '</span></p><p>' . e($line) . ' ' . ($t['since'] > 0 ? 'It has been like that since ' . e(lcfirst(harrow_room_when($t['since']))) . '. ' : '')
        . ($moved === 0 ? 'Nothing has moved since yesterday.' : 'Yesterday it was ' . nation_show_n($t['was']) . ', so it is getting ' . ($moved > 0 ? 'better' : 'worse') . '.') . '</p></div>'
        . '<div class="nx-two"><section><h4>Every reason for it</h4>' . ($why ? nation_show_why($why, true) . "<p class='nx-sum'>Together that is <b>" . nation_show_n($sum) . '</b>' . ($sum !== $t['score'] ? (abs($sum) > 100 ? ', and it stops at ' . nation_show_n($t['score']) : ', and it is counted again within the hour') : '') . '. What has happened counts for a little less every day, until it is forgotten.</p>' : '<p>There is none. They have never had anything to do with each other, and it suits both.</p>') . '</section>';
    $deals = nation_show_deals($a, $b);
    $o .= '<section><h4>Between them</h4>' . ($deals !== '' ? $deals : '<p>Nothing is signed, and nothing is shut.</p>') . '</section></div>';
    $news = nation_news(16, $a, $b);
    return $o . '<section><h4>Their history</h4>' . ($news ? nation_show_news($news, $page, false) : '<p>None yet, or none that either of them admits to.</p>') . '</section>';
}

/** What is on. $part: one of them, or '' for as many as fit on the page. */
function nation_show_on(string $part, int $userid, int $mine, string $token): string
{
    [$o, $later, $nothing, $shown] = ['', [], [], []];
    foreach (MCC_NATION_PARTS as $key => [$name, $none]) {
        if (!isset($GLOBALS['mcc_nation_parts'][$key]['cards']) || ($part !== '' && $part !== $key)) {
            continue;
        }
        if ($part === '' && !nation_show_room(4)) {
            $later[] = "<a href='nations.php?at=on&amp;part={$key}'>" . e($name) . '</a>';
            continue;
        }
        $to = 'nations.php?at=on' . ($part !== '' ? "&part={$key}" : '');
        $cards = nation_cards(false, 'cards', $key);
        if (!$cards && $part === '') {
            $nothing[] = $none;
        } else {
            $o .= "<section id='{$key}'><h4>" . e($name) . '</h4>' . ($cards ? "<div class='nx-cards'>" . implode('', array_map(fn (array $c): string => nation_show_card($c, nation_show_card_says($c, $userid, $mine, $to, $token)), array_slice($cards, 0, 12))) . '</div>' : '<p>' . e($none) . '</p>') . '</section>';
        }
        $shown[] = $key;
    }
    $nothing && $o .= "<section class='nx-quiet'><h4>And what is not</h4><p>" . implode('</p><p>', array_map(e(...), $nothing)) . '</p></section>';
    $o .= nation_show_says($part === '' ? array_diff($shown, ['ties']) : $shown, $userid, $mine, 'nations.php?at=on' . ($part !== '' ? "&part={$part}" : ''), $token);      // what is signed is said on the map
    $later && $o .= '<p>On a page of its own: ' . implode(', ', $later) . '.</p>';
    return ($part !== '' ? "<p class='nx-back'><a href='nations.php?at=on'>Everything that is on</a></p>" : '') . ($o === '' ? '<p>Nothing at all. It will not last.</p>' : $o);
}

/** What is over, and what has been said. */
function nation_show_record(string $page = 'nations.php', bool $staff = false): string
{
    $news = nation_news(50);
    [$past, $o] = [[], ''];
    foreach (array_keys(MCC_NATION_PARTS) as $key) {
        nation_show_room(2) && array_push($past, ...nation_cards($staff, 'past', $key));
    }
    usort($past, fn (array $x, array $y): int => (int)$y['when'] <=> (int)$x['when']);
    if ($past) {
        [$few, $rest] = [array_slice($past, 0, 6), array_slice($past, 6, 30)];
        $draw = fn (array $all): string => "<div class='nx-cards'>" . implode('', array_map(fn (array $c): string => nation_show_card($c, '', $page), $all)) . '</div>';
        $o = '<section><h4>What is over</h4>' . $draw($few) . ($rest ? "<details id='nx-older'><summary>" . count($rest) . ' before that</summary>' . $draw($rest) . '</details>' : '') . '</section>';
    }
    return $o . '<section><h4>Day by day</h4>' . ($news ? nation_show_news($news, $page) : '<p>Nothing is written down yet. The clerk has a new pen and is waiting.</p>') . '</section>';
}

/* ---- staff_nations.php ---- */

/** Every pair at once: a table with the cities down the side and along the top. It scrolls in a box of its own. */
function nation_show_table(): string
{
    $cities = array_keys(hall_state());
    $ties = nation_ties();
    $head = $o = '';
    foreach ($cities as $id) {
        $head .= "<th scope='col'><a href='staff_nations.php?city={$id}'>" . e(city_name($id)) . '</a></th>';
    }
    foreach ($cities as $x) {
        $o .= "<tr><th scope='row'><a href='staff_nations.php?city={$x}'>" . e(city_name($x)) . '</a>' . (nation_player($x) ? (cast_named(hall_state()[$x]['don_name']) ? '<i>an AI&rsquo;s</i>' : '<i>a player&rsquo;s</i>') : (nation_out($x) ? '<i>has left</i>' : '')) . '</th>';
        foreach ($cities as $y) {
            [$a, $b] = nation_pair($x, $y);
            $t = $ties["{$a}/{$b}"] ?? null;
            if ($x === $y || $t === null) {
                $o .= "<td class='self'></td>";
                continue;
            }
            $by = $t['score'] - $t['was'];
            $o .= "<td class='m-{$t['mood']}" . (abs($by) >= 5 ? ($by > 0 ? ' up' : ' down') : '') . "'><a href='staff_nations.php?a={$a}&amp;b={$b}' aria-label='" . e(city_name($x) . ' and ' . city_name($y)) . ", {$t['score']}'>" . nation_show_n($t['score']) . '</a></td>';
        }
        $o .= '</tr>';
    }
    return "<div class='nx-box' tabindex='0' role='region' aria-label='How every two cities get on'><table class='nx-all'><thead><tr><td></td>{$head}</tr></thead><tbody>{$o}</tbody></table></div>"
        . "<ul class='nx-key'>" . implode('', array_map(fn (string $m, array $w): string => "<li><i class='m-{$m}'>" . nation_show_n($w[0]) . '</i>' . e($w[1]) . '</li>', array_keys(MCC_NATION_MOODS), MCC_NATION_MOODS)) . "<li><i class='up'></i>Better by five since yesterday</li><li><i class='down'></i>Worse by five</li></ul>";
}

/** What moved the most since yesterday. */
function nation_show_moved(): string
{
    $all = array_filter(nation_ties(), fn (array $t): bool => $t['score'] !== $t['was']);
    usort($all, fn (array $x, array $y): int => abs($y['score'] - $y['was']) <=> abs($x['score'] - $x['was']));
    $o = '';
    foreach (array_slice($all, 0, 10) as $t) {
        $o .= "<li><a href='staff_nations.php?a={$t['a']}&amp;b={$t['b']}'>" . nation_show_mark($t['mood']) . '<span>' . e(city_name($t['a']) . ' and ' . city_name($t['b'])) . '<small>From ' . nation_show_n($t['was']) . ' to ' . nation_show_n($t['score']) . ', ' . e(lcfirst(MCC_NATION_MOODS[$t['mood']][1])) . '</small></span><b>' . nation_show_n($t['score'] - $t['was']) . '</b></a></li>';
    }
    return $o === '' ? '<p>Nothing has moved since yesterday.</p>' : "<ul class='nx-others nx-moved'>{$o}</ul>";
}

/** Every city's temper, the angriest first. */
function nation_show_angry(): string
{
    $all = nation_cities();
    uasort($all, fn (array $x, array $y): int => $y['anger'] <=> $x['anger']);
    $o = '';
    foreach ($all as $id => $c) {
        $o .= "<li><a href='staff_nations.php?city={$id}'><span>" . e(city_name($id)) . '<small>' . e(nation_show_temper($c['anger'])) . (nation_out($id) ? '. Has left the union' : '') . (nation_player($id) ? (cast_named(hall_state()[$id]['don_name']) ? '. An AI is Don' : '. A player is Don') : '') . "</small></span><span class='nx-heat' aria-hidden='true'><i style='width:" . round($c['anger'] / 10, 1) . "%'></i></span><b>{$c['anger']}</b></a></li>";
    }
    return "<ul class='nx-others nx-angry'>{$o}</ul>";
}

function nation_show_staff_map(): string
{
    $war = function_exists('nation_war') ? nation_war() : null;
    return nation_show_war_line($war, 'staff_nations.php?at=war') . '<section><h4>Every two of them</h4><p>From &minus;100 to 100. Open a number for the reasons and what you can do about it, or a city for everything about that one.</p>' . nation_show_table() . '</section>'
        . "<div class='nx-two'><section><h4>What moved since yesterday</h4>" . nation_show_moved() . '</section><section><h4>How angry they are</h4><p>Of a thousand. Every six hours it goes a tenth of the way to where its reasons put it, and that is ' . MCC_NATION_ANGER . ' where there are none.</p>' . nation_show_angry() . '</section></div>';
}

/** One city, for an administrator: the same as for everybody, and what only he knows. */
function nation_show_staff_city(int $city, string $token, bool $still): string
{
    $to = "staff_nations.php?city={$city}";
    $don = nation_don($city);
    $c = hall_state()[$city];
    $deals = nation_show_deals($city);
    $o = "<p class='nx-back'><a href='staff_nations.php'>The map</a></p><h4 class='nx-title'>" . e(city_name($city)) . '</h4>' . nation_show_standing($city)
        . '<p>There is ' . money_formatter((int)$c['fund']) . ' in the fund. ' . (nation_player($city) ? 'A player is Don here, so nothing of the city&rsquo;s is touched, and nothing is decided for it but by them.' : 'Of that, ' . money_formatter(nation_purse($city)) . ' may be spent on any of this.')
        . ($don !== null ? ' ' . e($don['name']) . ' is ' . e($don['temper']) . ', by trade ' . e($don['trade']) . ', with ' . number_format($don['clout']) . ' clout' . ($don['loyal'] !== null ? ", and {$don['loyal']} of 100 fond of you" : '') . '.' : '') . '</p>'
        . "<div class='nx-two'><section><h4>The others</h4>" . nation_show_others($city, 'staff_nations.php') . '</section><section><h4>What it has signed</h4>' . ($deals !== '' ? $deals : '<p>Nothing, with anybody.</p>');
    $news = nation_news(8, $city);
    $o .= '<h4>Lately</h4>' . ($news ? nation_show_news($news, 'staff_nations.php') : '<p>Nothing that anybody wrote down.</p>') . '</section></div>';
    $levers = nation_show_levers(array_keys(MCC_NATION_PARTS), $to, $token, $still, ['a' => $city], ['a']);
    return $o . ($levers === '' ? '' : "<section class='nx-desk'><h4>What you can do here</h4>{$levers}</section>");
}

function nation_show_staff_two(int $a, int $b, string $token, bool $still): string
{
    [$a, $b] = nation_pair($a, $b);
    $o = "<p class='nx-back'><a href='staff_nations.php'>The map</a></p>" . nation_show_two($a, $b, 'staff_nations.php');
    $levers = nation_show_levers(array_keys(MCC_NATION_PARTS), "staff_nations.php?a={$a}&b={$b}", $token, $still, ['a' => $a, 'b' => $b], ['a', 'b']);
    return $o . ($levers === '' ? '' : "<section class='nx-desk'><h4>What you can do between them</h4><p>Whatever you do, it is written down as something that happened. Nobody reads who asked for it.</p>{$levers}</section>");
}

/** A corner with a part in it: what is on, with what can be done about it, and what can be set going. */
function nation_show_staff_part(string $part, string $token, bool $still): string
{
    [$name, $none] = MCC_NATION_PARTS[$part];
    $to = "staff_nations.php?at={$part}";
    $cards = nation_cards(true, 'cards', $part);
    $o = '<section><h4>' . e($name) . '</h4>' . ($cards ? "<div class='nx-cards'>" . implode('', array_map(fn (array $c): string => nation_show_card($c, nation_show_card_levers($c, $to, $token, $still), 'staff_nations.php'), $cards)) . '</div>' : '<p>' . e($none) . '</p>') . '</section>';
    $levers = nation_show_levers([$part], $to, $token, $still);
    return $o . ($levers === '' ? '' : "<section class='nx-desk'><h4>What you can set going</h4>{$levers}</section>");
}

/** His page in one corner. $said: what has just come of something, as HTML. $look: [lever, args] for a second look, and then nothing else. */
function nation_show_staff(array $where, string $said, string $token, ?array $look = null): string
{
    $s = resident_settings();
    $still = !$s['ready'] || $s['paused'];
    $o = staff_page_head('Nations', 'The cities, and what they are to each other. You can push, and they decide which way they fall.') . nation_show_nav('staff_nations.php', MCC_NATION_ROOMS, $where['at']) . $said;
    if ($look !== null) {
        return "<div class='nx nx-staff'>{$o}" . nation_show_look($look[0], $look[1], $where['to'], $token) . '</div>';
    }
    $still && $o .= "<p class='nx-now'><span>The residents are standing still, so nothing moves and nothing can be done. <a href='staff_residents.php'>Set them going</a></span></p>";
    return "<div class='nx nx-staff'>{$o}" . match (true) {
        $where['a'] > 0 => nation_show_staff_two($where['a'], $where['b'], $token, $still),
        $where['city'] > 0 => nation_show_staff_city($where['city'], $token, $still),
        $where['at'] === 'map' => nation_show_staff_map(),
        $where['at'] === 'book' => nation_show_record('staff_nations.php', true),
        default => nation_show_staff_part($where['at'], $token, $still),
    } . '</div>';
}

/** What the address asks for: ['at', 'city', 'a', 'b', 'part', 'to' => the same address again]. A city that is not there is no city. $page: whose address it is. */
function nation_show_where(string $page, array $corners): array
{
    $all = hall_state();
    $city = fn (string $k): int => isset($all[$n = in_int($k, 0, $_GET)]) ? $n : 0;
    [$a, $b, $one] = [$city('a'), $city('b'), $city('city')];
    if ($a === 0 || $b === 0 || $a === $b) {
        $a = $b = 0;
    } else {
        $one = 0;
    }
    $at = $a > 0 || $one > 0 ? (string)array_key_first($corners) : in_choice('at', array_keys($corners), (string)array_key_first($corners), $_GET);
    $part = $at === 'on' ? in_choice('part', array_keys(MCC_NATION_PARTS), '', $_GET) : '';
    return ['at' => $at, 'city' => $one, 'a' => $a, 'b' => $b, 'part' => $part, 'to' => $page . ($a > 0 ? "?a={$a}&b={$b}" : ($one > 0 ? "?city={$one}" : ($at !== array_key_first($corners) ? "?at={$at}" . ($part !== '' ? "&part={$part}" : '') : '')))];
}

/** Done first and shown after, by a page of its own, so that neither asks for more than a page may. $key: whose form it was. */
function nation_show_then(string $key, string $to, string $said, int $userid): never
{
    $_SESSION["{$key}_said"] = [$userid, time(), $said];
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    ob_start();
    echo $said;                                          // nobody sees this one: engine/mods/Press.php keeps it, for a player whose signal goes just now
    header("Location: {$to}", true, 303);
    exit;
}

/** What was said to whoever it was said to, once, and while it is news. */
function nation_show_said(string $key, int $userid): string
{
    [$to, $at, $said] = $_SESSION["{$key}_said"] ?? [0, 0, ''];
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        return '';
    }
    unset($_SESSION["{$key}_said"]);
    return $to === $userid && $at > time() - 120 ? (string)$said : '';
}

/** One plain sentence about what is going on, for the hub. Two queries at most. */
function nation_show_now(): string
{
    $war = function_exists('nation_war') ? nation_war() : null;
    if ($war !== null) {
        return nation_show_war_words($war);
    }
    $n = array_count_values(array_column(nation_ties(), 'mood'));
    $foes = $n['foe'] ?? 0;
    $sour = $n['sour'] ?? 0;
    return match (true) {
        $foes > 0 => 'Nobody is at war, and ' . ($foes === 1 ? 'two cities are' : "{$foes} pairs of cities are") . ' not on speaking terms.',
        $sour > 0 => 'Nobody is at war. ' . ($sour === 1 ? 'Two cities have' : "{$sour} pairs of cities have") . ' started to be polite to each other.',
        default => 'All quiet. The cities nod to each other.',
    };
}

$GLOBALS['mcc_god_doors']['nations'] = ['name' => 'Nations', 'line' => 'How the cities get on, and what you can stir or settle', 'page' => 'staff_nations.php', 'icon' => 'map', 'now' => nation_show_now(...)];
