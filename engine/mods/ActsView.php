<?php
declare(strict_types=1);

/**
 * LMCodes: how an act of God looks (Acts.php), for the page players see (disaster.php) and the one it is sent from (staff_acts.php).
 * The helpers take rows and give HTML, and every word that is not theirs is made safe here. They ask the database nothing: acts_picture() reads all that one of them needs, in at most
 * eight queries, so a page can count. Nothing is drawn that is not in the rows, and nothing is said by colour alone.
 *
 *   acts_card($a, $href, $button)          what it is, where it has got to, and how long there is to go. $button is HTML
 *   acts_map_html($a, $blocks, $o)         the street map of the city with what is broken. $o: 'link' => fn(int $cell): string, an address for each block, 'on' => the block picked
 *   acts_blocks_html($a, $blocks)          the broken blocks in words: how bad, and how much work is left
 *   acts_stages_html($a, $now)             its stages with their times, and where it is now
 *   acts_numbers_html($a)                  what is short, and what people have done about it
 *   acts_fund_html($a, $rows)              the relief fund and its book. $rows: rows of v4_act_money, or 'money' from acts_picture()
 *   acts_don_html($a, $don)                who runs the city, or what was made of them when it was over
 *   acts_towns_html($a, $towns)            what each neighbour said, and why: rows of v4_act_towns
 *   acts_folk_html($a, $counts)            how many are hurt, in the school hall, away and home again: state => how many
 *   acts_lines_html($lines)                the record
 *   acts_past_html($acts, $href)           those that are over, one line each
 *   acts_art($kind)                        a small picture of a kind
 *
 * The css of all of it is the section "acts_ helpers" in css/page/disaster.css and in css/page/staff_acts.css, the same in both.
 */
/** way => [what the book calls it, coming in]. A way that is not here is called by its note. */
const MCC_ACT_WAYS = ['hall' => ['From the Hall', true], 'town' => ['From other cities', true], 'gift' => ['Given by people', true], 'firm' => ['Given by companies', true], 'claim' => ['Paid for claims', true],
    'pay' => ['Paid to those who turned up', false], 'build' => ['Wages for building', false], 'grant' => ['Grants to companies', false], 'buy' => ['Bought in', false], 'loot' => ['Walked off', false], 'back' => ['Back to the Hall', false]];
const MCC_ACT_ANSWERS = ['help' => ['Sends help', 'heart'], 'take' => ['Takes people in', 'home'], 'sell' => ['Sells to them', 'cart'], 'none' => ['Is very sorry to hear it', 'ban'], '' => ['Has not said', 'clock']];
const MCC_ACT_FOLK = [3 => 'Hurt', 1 => 'In the school hall', 2 => 'Staying in another city', 4 => 'Home again', 5 => 'Stayed where they went', 6 => 'Came for the gold'];
/** From this much harm up: [words, the ground, the edge, the ink]. */
const MCC_ACT_HARMS = [75 => ['In ruins', '#3A1013', '#F0605A', '#FFA29C'], 50 => ['Badly broken', '#4C1F1D', '#D0453F', '#FF9B94'], 25 => ['Broken', '#53331B', '#D8793F', '#F5AE7E'], 1 => ['Damaged', '#453A22', '#B98A22', '#F2CF6B'], 0 => ['As it was', '#2B2D34', '#5C5F68', '#C3C5CC']];
const MCC_ACT_BOOK = 12;                   // lines of the book that a picture has

/* ---- reading ---- */

/** The blocks of several acts at once: act => cell => row. One query, or none. */
function acts_blocks_of(array $acts): array
{
    global $db;
    $ids = array_filter(array_map('intval', array_column($acts, 'id')));
    $out = array_fill_keys($ids, []);
    foreach ($ids ? $db->all('SELECT `act`, `cell`, `name`, `sort`, `harm`, `worst`, `fire`, `need`, `done`, `firms`, `at` FROM `v4_act_blocks` WHERE `act` IN (' . implode(', ', $ids) . ') ORDER BY `act`, `cell`') : [] as $r) {
        $out[(int)$r['act']][(int)$r['cell']] = acts_ints($r, ['name', 'sort']);
    }
    return $out;
}

/** A row with its numbers as numbers. $not: the columns that are words. */
function acts_ints(array $row, array $not): array
{
    foreach ($row as $k => $v) {
        $row[$k] = in_array($k, $not, true) ? (string)$v : (int)$v;
    }
    return $row;
}

/** All there is to show of one, on or over: ['blocks', 'money' => ['sums', 'book'], 'towns', 'folk', 'don', 'lines']. Seven queries, and one or two for the Don. */
function acts_picture(array $a, int $lines = 24): array
{
    global $db;
    $money = ['sums' => [], 'book' => []];
    foreach ($db->all('SELECT `way`, SUM(`amount`) AS `sum`, COUNT(*) AS `n` FROM `v4_act_money` WHERE `act` = ? GROUP BY `way`', [$a['id']]) as $r) {
        $money['sums'][$r['way']] = [(int)$r['sum'], (int)$r['n']];
    }
    if ($money['sums']) {
        foreach ($db->all('SELECT `m`.`at`, `m`.`way`, `m`.`amount`, `m`.`who`, `m`.`city`, `m`.`note`, `u`.`username` AS `name` FROM `v4_act_money` AS `m` LEFT JOIN `users` AS `u` ON `u`.`userid` = `m`.`who` WHERE `m`.`act` = ? ORDER BY `m`.`id` DESC LIMIT ' . MCC_ACT_BOOK, [$a['id']]) as $r) {
            $money['book'][] = acts_ints($r, ['way', 'note', 'name']);
        }
    }
    $towns = [];
    foreach ($db->all('SELECT `t`.*, `u`.`username` AS `don_name` FROM `v4_act_towns` AS `t` LEFT JOIN `users` AS `u` ON `u`.`userid` = `t`.`don` WHERE `t`.`act` = ? ORDER BY `t`.`city`', [$a['id']]) as $r) {
        $towns[(int)$r['city']] = acts_ints($r, ['answer', 'why', 'said', 'don_name']);
    }
    $folk = array_map('intval', array_column($db->all('SELECT `state`, COUNT(*) AS `n` FROM `v4_act_folk` WHERE `act` = ? GROUP BY `state`', [$a['id']]), 'n', 'state'));
    $don = $a['ended'] === 0 ? act_don($a) : ['id' => $a['don'], 'name' => $a['don'] > 0 ? (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$a['don']], '') : '', 'player' => false];
    $until = $a['ended'] > 0 ? $a['ended'] + 60 : time() + 60;
    $said = $db->all("SELECT `id`, `at`, `weight`, `line` FROM `v4_power_log` WHERE `field` = 'city' AND `at` BETWEEN ? AND ? AND `kind` = 'act' AND `city` = ? AND `id` > ? ORDER BY `at` DESC, `id` DESC LIMIT " . max(1, min(100, $lines)), [$a['began'] - 60, $until, $a['city'], $a['log_from']]);
    return ['blocks' => acts_blocks_of([$a])[$a['id']], 'money' => $money, 'towns' => $towns, 'folk' => $folk, 'don' => $don, 'lines' => array_map(fn (array $r): array => acts_ints($r, ['line']), $said)];
}

/** Those that are over, the latest first. One query. */
function acts_past(int $n = 12): array
{
    global $db;
    return array_map(act_unpack(...), $db->all('SELECT ' . MCC_ACT_COLS . ' FROM `v4_act` WHERE `ended` > 0 ORDER BY `ended` DESC, `id` DESC LIMIT ' . max(1, min(100, $n))));
}

/**
 * What can be sent, and where: ['why' => why nothing can be now, or null, 'cities' => [id => ['name', 'note', 'not' => why nothing can be sent there, or null, 'had' => [kind => until when they have had enough of that one]]]].
 * A guide for the form in five queries, where act_bar() for every kind and city would be hundreds: that one has the last word, at the second look and again under the locks.
 */
function acts_menu(?int $now = null): array
{
    global $db;
    $now ??= time();
    $s = resident_settings();
    $on = acts_on(true);
    $why = !$s['ready'] || $s['paused'] ? 'The residents are standing still. Set them going first, or nobody will do anything about it.'
        : (count($on) >= MCC_ACT_MOST ? 'There are ' . MCC_ACT_MOST . ' of these on already. Wait for one of them to be over.' : null);
    $busy = array_fill_keys(array_column($on, 'city'), 'Has its hands full already');
    foreach (strings_on(true) as $x) {
        if (in_array($x['kind'], ['flood', 'sick'], true)) {
            $busy[$x['city']] ??= $x['kind'] === 'flood' ? 'Is under water' : 'Has a sickness, and that will do';
        }
    }
    $had = [];
    foreach ($db->all('SELECT `kind`, `city`, MAX(`ended`) AS `at` FROM `v4_act` WHERE `ended` > ? GROUP BY `kind`, `city`', [$now - 86400 * MCC_ACT_REST]) as $r) {
        $had[(int)$r['city']][$r['kind']] = (int)$r['at'] + 86400 * MCC_ACT_REST;
    }
    $homes = string_homes();
    $cities = [];
    foreach (hall_state() as $id => $c) {
        $n = $homes[$id] ?? 0;
        $cities[$id] = ['name' => $c['name'], 'note' => number_format($n) . ' residents, ' . ($c['runs'] === '' ? 'no Don' : 'run by ' . $c['runs']), 'not' => $busy[$id] ?? ($n < 12 ? 'Hardly anybody lives there' : null), 'had' => $had[$id] ?? []];
    }
    return ['why' => $why, 'cities' => $cities];
}

/* ---- words ---- */

/** When, in as few words as will do: "14:00", "Saturday 14:00" or "3 June, 14:00". */
function acts_when(int $at, ?int $now = null): string
{
    $now ??= time();
    return date('Y-m-d', $at) === date('Y-m-d', $now) ? date('H:i', $at) : (abs($at - $now) < 6 * 86400 ? date('l H:i', $at) : date('j F, H:i', $at));
}

/** What its stage is called. */
function acts_stage_name(string $kind, string $stage): string
{
    return MCC_ACTS[$kind]['stages'][$stage][0] ?? ($stage === 'over' ? 'Over' : ucfirst($stage));
}

/** Which line of MCC_ACT_HARMS a block is on, by how much of it is broken. */
function acts_harm_look(int $harm): array
{
    foreach (MCC_ACT_HARMS as $from => $look) {
        if ($harm >= $from) {
            return $look;
        }
    }
    return MCC_ACT_HARMS[0];
}

/** How a block is, in words. $b: a row of v4_act_blocks. */
function acts_block_word(array $b): string
{
    if ((int)$b['fire'] === 1) {
        return 'Burning';
    }
    if ((int)$b['harm'] <= 0) {
        return (int)$b['worst'] > 0 ? 'Put right' : 'As it was';
    }
    return (int)$b['fire'] === 2 && (int)$b['harm'] >= 50 ? 'Burned out' : acts_harm_look((int)$b['harm'])[0];
}

/** What a verdict of -10 to 10 comes to. */
function acts_verdict_word(int $n): string
{
    return match (true) {
        $n >= 7 => 'There is talk of naming a street after them', $n >= 3 => 'Did well by the city', $n >= 1 => 'Did what was needed, more or less', $n === 0 => 'Nobody could agree',
        $n >= -2 => 'Could have been quicker about it', $n >= -6 => 'Was found wanting', default => 'Will be reminded of it for years',
    };
}

/** A person, linked where there is a number, and what they are called when there is nobody. */
function acts_who(int $id, string $name, string $none = 'A caretaker'): string
{
    return $name === '' ? e($none) : strings_who($id, $name);
}

/* ---- the short card, and the stages ---- */

/** One in a few words. $href: where its whole picture is, or ''. $button: HTML that goes beside it, or ''. */
function acts_card(array $a, string $href = '', string $button = '', ?int $now = null): string
{
    $now ??= time();
    $k = MCC_ACTS[$a['kind']];
    if ($a['ended'] > 0) {
        $where = ($a['how'] === 'stopped' ? 'Cut short, and over since ' : 'Over since ') . acts_when($a['ended'], $now);
    } else {
        $stage = act_stage_at($a, $now) ?: $a['stage'];               // by the clock, as in the strip below it
        [, $until] = act_span($a, $stage);
        $where = acts_stage_name($a['kind'], $stage) . ($until > $now ? ', until ' . acts_when($until, $now) : '') . '. ' . ($a['ends'] > $now ? 'All over in ' . fair_left($a['ends'] - $now) : 'All over any minute now');
    }
    $title = $href === '' ? e($a['title']) : "<a href='" . e($href) . "'>" . e($a['title']) . '</a>';
    return "<div class='ac-card ac-k-{$a['kind']}" . ($a['ended'] > 0 ? ' over' : '') . "'><span class='ac-ic'>" . ui_icon($k['icon'], 28) . "</span><div><h4>{$title}</h4><p>" . e($where) . '.</p><small>' . e(($k['good'] ? MCC_ACT_STRENGTHS_GOOD : MCC_ACT_STRENGTHS)[$a['strength']] ?? '') . ($a['ended'] > 0 ? '. From ' : '. Since ') . e(acts_when($a['began'], $now)) . ".</small></div>{$button}</div>";
}

/** Its stages, each as long as it takes, with where it is now. By the clock, so it is right even when nobody has looked for an hour. */
function acts_stages_html(array $a, ?int $now = null): string
{
    $now ??= time();
    $o = '';
    $from = $a['began'];
    foreach (MCC_ACTS[$a['kind']]['stages'] as $key => [$name, $hours]) {
        if ($a['ended'] > 0 && $a['ended'] <= $from) {
            break;                                       // what never came is not listed, and nobody is told why
        }
        $to = (int)($a['st']['at'][$key] ?? $from + $hours * 3600);
        $end = $a['ended'] > 0 ? min($a['ended'], $to) : $to;
        $at = $a['ended'] > 0 ? $a['ended'] : $now;
        $done = max(0, min(100, (int)floor(100 * ($at - $from) / max(1, $to - $from))));
        $on = $a['ended'] === 0 && $now >= $from && $now < $to;
        $say = match (true) {
            $on => 'until ' . acts_when($to, $now), $now < $from => 'from ' . acts_when($from, $now), default => 'over by ' . acts_when($end, $now),
        };
        $o .= "<li style='--w:{$hours};--d:{$done}%'" . ($on ? " class='on' aria-current='step'" : ($done >= 100 ? " class='done'" : '')) . '><i></i><b>' . e($name) . '</b><small>' . e($say) . "</small></li>";
        $from = $to;
    }
    return "<ol class='ac-stages ac-k-{$a['kind']}'>{$o}</ol>";
}

/* ---- the map ---- */

/** Flames on a block, the bigger the more of it is broken. */
function acts_flames(array $q, int $harm, Closure $r): string
{
    [$x, $y] = racket_at($q, 0.5, 0.5);
    $o = "<ellipse class='ac-glow' cx='{$x}' cy='{$y}' rx='132' ry='104' fill='url(#ac-fire)'/>";
    $at = [];
    for ($i = 0, $n = 3 + intdiv($harm, 20); $i < $n; $i++) {
        $at[] = [...racket_at($q, (10 + $i * 80 / $n + $r(0, 12)) / 100, $r(22, 72) / 100), $r(70, 120) / 100];
    }
    usort($at, fn (array $a, array $b): int => $a[1] <=> $b[1]);
    foreach ($at as $i => [$x, $y, $s]) {
        $o .= "<g transform='translate({$x} {$y}) scale({$s})'><path d='M4 -52q-16 -26 8 -44q-2 18 14 28q14 12 2 30z' fill='#0B0B0D' opacity='.4'/><g class='ac-fl' style='--i:" . $i % 4 . "'><path d='M0 0C-25 -3 -29 -26 -15 -42C-14 -32 -8 -30 -7 -36C-10 -53 0 -64 7 -74C6 -58 21 -50 24 -33C28 -13 17 -1 0 0z' fill='#E2582C'/><path d='M1 -2C-14 -4 -16 -18 -7 -28C-5 -22 0 -24 1 -34C5 -40 8 -44 8 -48C10 -36 18 -30 16 -18C15 -7 10 -2 1 -2z' fill='#F5B13D'/><path d='M2 -4C-5 -6 -6 -13 0 -20C3 -16 9 -17 9 -11C9 -6 6 -4 2 -4z' fill='#FFF0B8'/></g></g>";
    }
    return $o;
}

/** What has come down, and what holds up the rest. */
function acts_rubble(array $q, int $harm, bool $burned, Closure $r): string
{
    $o = '';
    $at = [];
    for ($i = 0, $n = 1 + intdiv($harm, 14); $i < $n; $i++) {
        $at[] = racket_at($q, $r(12, 88) / 100, $r(24, 66) / 100);
    }
    usort($at, fn (array $a, array $b): int => $a[1] <=> $b[1]);
    [$dark, $light] = $burned ? ['#17130F', '#3B322B'] : ['#4A423A', '#8A7D6C'];
    foreach ($at as $i => [$x, $y]) {
        $w = $r(20, 34);
        $h = $r(10, 18);
        $o .= "<path d='M" . ($x - $w) . " {$y}l" . intdiv($w, 2) . " -{$h}l" . intdiv($w, 3) . ' 4l' . intdiv($w, 3) . ' -8l' . intdiv($w, 2) . ' ' . ($h - 4) . "l{$w} 8z' fill='{$dark}' stroke='#0B0B0D' stroke-width='1.500'/><path d='M" . ($x - 8) . ' ' . ($y - 6) . 'l' . ($i % 2 ? '16 -22' : '-12 -20') . "' stroke='{$light}' stroke-width='4'/><path d='M" . ($x + 4) . ' ' . ($y - 4) . "h10v-6h-8z' fill='{$light}'/>";
    }
    return $o;
}

/** What is in the air over the whole of it, by the kind and the stage. */
function acts_sky_over(array $a, Closure $r): string
{
    [$w, $h] = [MCC_BLOCKS_W, MCC_BLOCKS_H];
    $o = '';
    if ($a['ended'] > 0) {
        return '';
    }
    if ($a['kind'] === 'storm' && in_array($a['stage'], ['warning', 'blowing'], true)) {
        for ($i = 0, $n = $a['stage'] === 'blowing' ? 110 : 30; $i < $n; $i++) {
            $o .= 'M' . $r(0, $w + 60) . ' ' . $r(-20, $h) . 'l-' . $r(12, 20) . ' ' . $r(30, 48);
        }
        return "<path d='{$o}' stroke='#A9C4D6' stroke-width='2' opacity='.32' fill='none'/>";
    }
    if ($a['kind'] === 'cold' && $a['stage'] !== 'thaw') {
        for ($i = 0; $i < 130; $i++) {
            $o .= 'M' . $r(0, $w) . ' ' . $r(0, $h) . 'h.1';
        }
        return "<rect width='{$w}' height='{$h}' fill='#CFE4EF' opacity='.13'/><path d='{$o}' stroke='#F2F8FB' stroke-width='5' stroke-linecap='round' opacity='.6'/>";
    }
    $tint = ['heat' => ['#F0A03C', '.13'], 'harvest' => ['#A88D4A', '.1'], 'gold' => ['#F2CF6B', '.09'], 'good' => ['#7FD0A0', '.07']][$a['kind']] ?? null;
    return $tint === null || $a['stage'] === 'rain' ? '' : "<rect width='{$w}' height='{$h}' fill='{$tint[0]}' opacity='{$tint[1]}'/>";
}

/**
 * The city from a high window, the same streets as on the territory map, and what has become of them. $blocks: act_blocks(), cell => row, empty when nothing gets broken in this kind.
 * $o: 'link' => fn(int $cell): string, where a block leads; 'on' => the block picked.
 */
function acts_map_html(array $a, array $blocks, array $o = []): string
{
    $town = racket_city($a['city']);
    $corners = racket_corners($a['city']);
    $r = art_random($a['city'] * 91 + $a['id'] * 7 + 13);
    $r(0, 1);
    $link = $o['link'] ?? null;
    [$w, $h] = [MCC_BLOCKS_W, MCC_BLOCKS_H];
    $harms = (bool)MCC_ACTS[$a['kind']]['harm'];
    $lit = ['dawn' => 24, 'day' => 7, 'dusk' => 42, 'night' => 50][art_phase()];
    $lines = '';
    for ($y = 0; $y <= 4; $y++) {
        for ($x = 0; $x < 3; $x++) {
            $lines .= "M{$corners[$y][$x][0]} {$corners[$y][$x][1]}L{$corners[$y][$x + 1][0]} {$corners[$y][$x + 1][1]}";
            $lines .= $x > 0 && $y < 4 ? "M{$corners[$y][$x][0]} {$corners[$y][$x][1]}L{$corners[$y + 1][$x][0]} {$corners[$y + 1][$x][1]}" : '';
        }
    }
    $s = "<rect width='{$w}' height='{$h}' fill='" . ($a['kind'] === 'cold' && $a['ended'] === 0 ? '#2A313B' : '#17171C') . "'/><path d='{$lines}' stroke='#D9C69A' stroke-width='1.500' stroke-dasharray='9 11' opacity='.28' fill='none'/>";
    $fires = $plates = '';
    foreach (range(1, 12) as $cell) {
        $q = racket_quad($corners, $cell);
        [$x, $y] = racket_at($q, 0.5, 1);
        if (isset($town['spots'][$cell])) {
            $what = $town['spots'][$cell];
            $s .= racket_spot($what, $q, $a['city'] * 7 + $cell);
            $plates .= "<text class='ac-sp' x='{$x}' y='" . ($y - 8) . "' text-anchor='middle'>" . ($what === 'precinct' ? 'The precinct' : e(MCC_MAP_SPOTS[$what])) . '</text>';
            continue;
        }
        $about = $town['blocks'][$cell];
        $b = $blocks[$cell] ?? ['harm' => 0, 'worst' => 0, 'fire' => 0];
        [$harm, $fire] = [max(0, min(100, (int)$b['harm'])), (int)$b['fire']];
        $mended = $harm === 0 && (int)$b['worst'] > 0;
        [, $ground, $edge, $ink] = $fire === 1 ? ['', '#5A2413', '#F08A3C', '#FFC078'] : ($mended ? ['', '#1E3A2B', '#4CC38A', '#8FE0B5'] : acts_harm_look($harm));
        $word = $harms ? acts_block_word($b) : explode(' and ', MCC_BLOCK_KINDS[$about['kind']])[0];      // the plate has room for one of them
        $on = ($o['on'] ?? 0) === $cell;
        $open = $link === null ? '<g' . ($on ? " class='on'" : '') . '>' : "<a href='" . e($link($cell)) . "' class='ac-bk" . ($on ? ' on' : '') . "'" . ($on ? " aria-current='true'" : '') . " aria-label='" . e("{$about['name']}: " . lcfirst($word) . ($harm > 0 ? ", {$harm} parts in a hundred broken" : '')) . "'>";
        $close = $link === null ? '</g>' : '</a>';
        // what still stands is dimmer the less of it there is, and what does not lies in front of it
        $s .= $open . "<path class='ac-lot' d='" . racket_poly($q) . "' fill='{$ground}' stroke='{$edge}'/><g" . ($harm > 0 ? " opacity='" . round(1 - $harm * 0.0062, 2) . "'" : '') . '>' . racket_buildings($about, $q, $harm > 24 ? 3 : $lit) . '</g>' . ($harm > 14 ? acts_rubble($q, $harm, $fire > 0, $r) : '') . $close;
        if ($fire === 1 && $a['ended'] === 0) {
            $s .= "<g class='ac-burn'>" . acts_flames($q, $harm, $r) . '</g>';
            $fires = "<radialGradient id='ac-fire'><stop offset='0' stop-color='#FF9A3C' stop-opacity='.75'/><stop offset='1' stop-color='#FF6A1F' stop-opacity='0'/></radialGradient>";
        }
        $wide = 212;
        $px = max(6, min($w - $wide - 6, $x - intdiv($wide, 2)));
        $py = min($h - 72, $y - 58);
        $plates .= ($link === null ? '<g' : "<a href='" . e($link($cell)) . "' tabindex='-1' aria-hidden='true'") . " class='ac-plate" . ($on ? ' on' : '') . "'><rect x='{$px}' y='{$py}' width='{$wide}' height='66' rx='5' fill='#0B0B0D' stroke='{$edge}' stroke-width='1.500'/><text class='ac-bn' x='" . ($px + 11) . "' y='" . ($py + 28) . "'>" . e($about['name']) . "</text><text class='ac-bh' x='" . ($px + 11) . "' y='" . ($py + 54) . "' fill='{$ink}'>" . e($word) . '</text>'
            . ($harm > 0 ? "<text class='ac-bh' x='" . ($px + $wide - 11) . "' y='" . ($py + 54) . "' text-anchor='end' fill='{$ink}'>{$harm}%</text><rect x='{$px}' y='" . ($py + 61) . "' width='{$wide}' height='5' fill='#2E2E33'/><rect x='{$px}' y='" . ($py + 61) . "' width='" . (int)round($wide * $harm / 100) . "' height='5' fill='{$edge}'/>" : '') . ($link === null ? '</g>' : '</a>');
    }
    $n = count(array_filter($blocks, fn (array $b): bool => (int)$b['harm'] > 0));
    $say = 'The blocks of ' . city_name($a['city']) . ($harms ? ($n > 0 ? ", {$n} of them broken" : ', none of them broken') : '');
    return "<figure class='ac-map'><svg viewBox='0 0 {$w} {$h}' role='" . ($link === null ? 'img' : 'group') . "' aria-label='" . e($say) . "'>" . ($fires !== '' ? "<defs>{$fires}</defs>" : '') . $s . acts_sky_over($a, $r) . $plates . '</svg></figure>';
}

/** The broken blocks, the worst first, with the work there is on each. */
function acts_blocks_html(array $a, array $blocks): string
{
    $hit = array_filter($blocks, fn (array $b): bool => (int)$b['worst'] > 0 || (int)$b['harm'] > 0 || (int)$b['fire'] === 1);
    if (!$hit) {
        return MCC_ACTS[$a['kind']]['harm'] ? "<p class='quiet'>" . ($a['ended'] > 0 ? 'Not a block was broken.' : 'Nothing is broken yet.') . '</p>' : '';
    }
    uasort($hit, fn (array $x, array $y): int => [(int)$y['fire'] === 1, $y['harm'], $y['worst']] <=> [(int)$x['fire'] === 1, $x['harm'], $x['worst']]);
    $o = '';
    foreach ($hit as $b) {
        [$need, $done] = [max(0, (int)$b['need']), max(0, (int)$b['done'])];
        $part = $need > 0 ? min(100, intdiv(100 * $done, $need)) : ((int)$b['harm'] > 0 ? 0 : 100);
        $colour = (int)$b['fire'] === 1 ? '#F08A3C' : ((int)$b['harm'] > 0 ? acts_harm_look((int)$b['harm'])[2] : '#4CC38A');
        $o .= "<li style='--h:{$colour}'><b>" . e((string)$b['name']) . '</b><span>' . e(acts_block_word($b)) . ((int)$b['harm'] > 0 ? ", {$b['harm']}%" : '') . "</span><i aria-hidden='true'><i style='width:{$part}%'></i></i><small>"
            . ((int)$b['fire'] === 1 ? 'Nobody can build there yet' : ($need > 0 ? number_format(min($need, $done)) . ' of ' . number_format($need) . ' turns of work done' : 'No work to do')) . ((int)$b['firms'] > 0 ? '. ' . number_format((int)$b['firms']) . ((int)$b['firms'] === 1 ? ' company' : ' companies') . ' hit' : '') . '</small></li>';
    }
    return "<ul class='ac-blocks'>{$o}</ul>";
}

/* ---- the numbers ---- */

/** How much is missing, and what has been done about it so far. */
function acts_numbers_html(array $a): string
{
    $short = (string)MCC_ACTS[$a['kind']]['short'];
    $o = '';
    if ($short !== '') {
        $n = max(0, min(100, $a['short']));
        $o .= "<div class='ac-short" . ($n >= 60 ? ' bad' : '') . "'><p><b>" . e(ucfirst(act_shortage($a)) ?: 'Enough ' . $short) . "</b><span>{$n} in 100 missing</span></p><i aria-hidden='true'><i style='width:{$n}%'></i></i></div>";
    }
    $li = '';
    foreach (['carried' => ['load carried', 'loads carried'], 'watch' => ['turn on watch', 'turns on watch'], 'found' => $a['kind'] === 'gold' ? ['find in the dirt', 'finds in the dirt'] : ['person found', 'people found']] as $k => $what) {
        $li .= '<li><b>' . number_format($a[$k]) . '</b> ' . $what[$a[$k] === 1 ? 0 : 1] . '</li>';
    }
    return "<div class='ac-numbers'>{$o}<ul class='ac-facts'>{$li}</ul></div>";
}

/** Who was hurt, who sleeps where, and who is home. $counts: state => how many. */
function acts_folk_html(array $a, array $counts): string
{
    $counts = array_filter(array_intersect_key(array_replace(array_fill_keys(array_keys(MCC_ACT_FOLK), 0), array_map('intval', $counts)), MCC_ACT_FOLK));
    if (!$counts) {
        return "<p class='quiet'>" . ($a['ended'] > 0 ? 'Everybody slept in their own bed.' : 'Everybody is in their own bed.') . '</p>';
    }
    $all = array_sum($counts);
    $bar = $list = '';
    foreach ($counts as $i => $n) {
        $bar .= "<i class='ac-p{$i}' style='flex-grow:" . max(0.8, round(100 * $n / $all, 2)) . "'></i>";
        $list .= "<li class='ac-p{$i}'><b>" . number_format($n) . '</b> ' . MCC_ACT_FOLK[$i] . '</li>';
    }
    return "<div class='ac-folk'><div class='ac-bar' aria-hidden='true'>{$bar}</div><ul>{$list}</ul></div>";
}

/* ---- the fund ---- */

/** What the relief has in hand, where it came from and where it went. $rows: rows of v4_act_money, or ['sums' => way => [sum, how many], 'book' => the latest rows]. */
function acts_fund_html(array $a, array $rows): string
{
    if (!isset($rows['sums'])) {
        $sums = [];
        foreach ($rows as $r) {
            $sums[$r['way']] = [($sums[$r['way']][0] ?? 0) + (int)$r['amount'], ($sums[$r['way']][1] ?? 0) + 1];
        }
        usort($rows, fn (array $x, array $y): int => (int)$y['at'] <=> (int)$x['at']);
        $rows = ['sums' => $sums, 'book' => array_slice($rows, 0, MCC_ACT_BOOK)];
    }
    $in = array_filter($rows['sums'], fn (array $s): bool => $s[0] > 0);
    $out = array_filter($rows['sums'], fn (array $s): bool => $s[0] < 0);
    $o = "<div class='ac-fund'><p class='ac-hand'><b>" . money_formatter($a['fund']) . '</b> ' . ($a['ended'] > 0 ? 'left when the book was closed' : 'in the relief fund') . '</p>';
    if (!$rows['sums']) {
        return $o . "<p class='quiet'>" . ($a['ended'] > 0 ? 'Nobody put anything in it.' : 'Nobody has put anything in it yet.') . '</p></div>';
    }
    $most = max(1, ...array_map(fn (array $s): int => abs($s[0]), array_values($rows['sums'])));
    $side = function (string $title, string $class, array $sums) use ($most): string {
        uasort($sums, fn (array $x, array $y): int => abs($y[0]) <=> abs($x[0]));
        $li = '';
        foreach ($sums as $way => [$n, $times]) {
            $li .= '<li><span>' . e(MCC_ACT_WAYS[$way][0] ?? ucfirst((string)$way)) . '<small>' . ($times === 1 ? 'once' : ($times === 2 ? 'twice' : number_format($times) . ' times')) . '</small></span><b>' . money_formatter(abs($n)) . "</b><i style='width:" . round(100 * abs($n) / $most, 1) . "%'></i></li>";
        }
        return "<div class='{$class}'><h5>{$title} <b>" . money_formatter(abs(array_sum(array_column($sums, 0)))) . '</b></h5>' . ($li === '' ? "<p class='quiet'>Nothing.</p>" : "<ul>{$li}</ul>") . '</div>';
    };
    $o .= "<div class='ac-sides'>" . $side('Came in', 'ac-in', $in) . $side('Went out', 'ac-out', $out) . '</div>';
    $li = '';
    foreach ($rows['book'] as $r) {
        $name = (string)($r['name'] ?? '');
        $who = $name !== '' ? strings_who((int)$r['who'], $name) : ((int)$r['city'] > 0 && (int)$r['city'] !== $a['city'] ? e(city_name((int)$r['city'])) : '');
        $note = (string)$r['note'] === $name ? '' : (string)$r['note'];
        $who = $name !== '' && str_contains($note, $name) ? '' : $who;
        $li .= '<li><time>' . date('D H:i', (int)$r['at']) . '</time><span>' . e($note !== '' ? ucfirst($note) : (MCC_ACT_WAYS[$r['way']][0] ?? ucfirst((string)$r['way']))) . ($who !== '' ? "<small>{$who}</small>" : '') . "</span><b class='" . ((int)$r['amount'] > 0 ? 'ac-plus' : 'ac-minus') . "'>" . ((int)$r['amount'] > 0 ? '+' : '&minus;') . money_formatter(abs((int)$r['amount'])) . '</b></li>';
    }
    $all = array_sum(array_column($rows['sums'], 1));
    return $o . ($li !== '' ? '<details><summary>The book' . ($all > count($rows['book']) ? ', its last ' . count($rows['book']) . ' of ' . number_format($all) . ' lines' : '') . "</summary><ol class='ac-book'>{$li}</ol></details>" : '') . '</div>';
}

/* ---- who runs it, and what the neighbours said ---- */

/** Whoever has the city in their hands. $don: act_don(), or 'don' from acts_picture(). */
function acts_don_html(array $a, ?array $don = null): string
{
    $don ??= act_don($a);
    [$id, $name] = [(int)($don['id'] ?? 0), (string)($don['name'] ?? '')];
    $was = $a['st']['don'] ?? [];                        // what they made up their mind to, and why
    if ($a['ended'] > 0) {
        $say = $name === '' ? 'Nobody was judged for it.' : acts_verdict_word($a['verdict']) . '.';
        $mark = $name === '' ? '' : "<span class='ac-mark " . ($a['verdict'] < 0 ? 'bad' : ($a['verdict'] > 0 ? 'good' : '')) . "'><b>" . ($a['verdict'] > 0 ? '+' : ($a['verdict'] < 0 ? '&minus;' : '')) . abs($a['verdict']) . '</b> out of 10</span>';
        return "<div class='ac-don'><p><small>What the city made of the Don</small><b>" . acts_who($id, $name, 'No verdict') . '</b><span>' . e($say) . "</span></p>{$mark}</div>" . ($name === '' ? '' : acts_why_html($a['st']['verdict']['why'] ?? [], 'How that was counted'));
    }
    $say = !empty($don['player']) ? 'A player. They are asked nothing and judged for nothing, and may help if they like.' : ($name === '' ? 'There is no Don. The clerks are doing what clerks can.' : ($id > 0 ? 'They will be judged by how they deal with it.' : 'They run the city this week, and it shows.'));
    return "<div class='ac-don'><p><small>In charge of it</small><b>" . acts_who($id, $name) . '</b><span>' . e($say) . '</span></p></div>'
        . ((int)($was['times'] ?? 0) > 0 && (int)$was['id'] === $id && empty($don['player']) ? ((string)$was['said'] !== '' ? "<p class='ac-said'>" . e((string)$was['said']) . '</p>' : '') . acts_why_html($was['why'] ?? [], "Why {$was['share']} percent of the Hall's fund") : '');
}

/** Reasons with their points, folded: [[words, points], ...]. '' when there are none. */
function acts_why_html(array $why, string $title = 'Why'): string
{
    $o = '';
    foreach ($why as $w) {
        [$words, $points] = [(string)($w[0] ?? ''), (int)($w[1] ?? 0)];
        $o .= $words === '' ? '' : '<li>' . e(ucfirst($words)) . ($points === 0 ? '' : " <b class='" . ($points > 0 ? 'ac-plus' : 'ac-minus') . "'>" . ($points > 0 ? '+' : '&minus;') . abs($points) . '</b>') . '</li>';
    }
    return $o === '' ? '' : "<details class='ac-why'><summary>" . e($title) . "</summary><ul>{$o}</ul></details>";
}

/** What each of the other cities answered, those who did something first. $towns: rows of v4_act_towns, with 'don_name' where it is known. */
function acts_towns_html(array $a, array $towns): string
{
    if (!$towns) {
        return "<p class='quiet'>" . ($a['ended'] > 0 || (MCC_ACTS[$a['kind']]['good'] && MCC_ACTS[$a['kind']]['short'] === '') ? 'Nobody was asked.' : 'The telegrams are out. Nobody has answered yet.') . '</p>';
    }
    $order = array_flip(['help', 'take', 'sell', 'none', '']);
    usort($towns, fn (array $x, array $y): int => [$order[$x['answer']] ?? 9, -(int)$x['gave'] - (int)$x['made'], -(int)$x['took']] <=> [$order[$y['answer']] ?? 9, -(int)$y['gave'] - (int)$y['made'], -(int)$y['took']]);
    $o = $rest = '';
    $idle = 0;
    foreach ($towns as $t) {
        [$says, $icon] = MCC_ACT_ANSWERS[$t['answer']] ?? [ucfirst((string)$t['answer']), 'chat'];
        $asked = (int)$t['player'] === 1 && $t['answer'] === '';
        $did = array_filter([(int)$t['gave'] > 0 ? '<b>' . money_formatter((int)$t['gave']) . '</b> given' : '', (int)$t['made'] > 0 ? '<b>' . money_formatter((int)$t['made']) . '</b> made out of it' : '', (int)$t['took'] > 0 ? '<b>' . number_format((int)$t['took']) . '</b> taken in' : '',
            in_array($t['answer'], ['help', 'take'], true) && (int)$t['room'] > (int)$t['took'] && $a['ended'] === 0 ? 'room for <b>' . number_format((int)$t['room'] - (int)$t['took']) . '</b> more' : '']);
        $why = acts_why_html(is_array($t['why']) ? $t['why'] : firm_unpack_st((string)$t['why']));
        $name = (string)($t['don_name'] ?? '');
        $li = "<li class='ac-t ac-t-" . (isset(MCC_ACT_ANSWERS[$t['answer']]) && $t['answer'] !== '' ? $t['answer'] : 'quiet') . "'><h5><a href='cityhall.php?city={$t['city']}'>" . e(city_name((int)$t['city'])) . "</a></h5><p class='ac-ans'>" . ui_icon($asked ? 'user' : $icon, 18) . ' ' . e($asked ? 'Was not asked' : $says) . "</p><p class='ac-tdon'>" . ((int)$t['player'] > 0 ? acts_who((int)$t['don'], $name, 'Their Don') . ', a player' : acts_who((int)$t['don'], $name)) . '</p>'
            . ((string)$t['said'] !== '' ? "<p class='ac-said'>" . e((string)$t['said']) . '</p>' : '') . ($did ? "<p class='ac-did'>" . implode(', ', $did) . '</p>' : '') . $why . '</li>';
        if ($did || !in_array($t['answer'], ['none', ''], true)) {
            $o .= $li;
        } else {
            $rest .= $li;
            $idle++;
        }
    }
    $o = $o === '' ? '' : "<ul class='ac-towns'>{$o}</ul>";
    // those who did nothing are many, and mostly say so in the same words
    return $o . ($idle < 4 && $o === '' ? "<ul class='ac-towns'>{$rest}</ul>" : ($rest === '' ? '' : "<details class='ac-idle'><summary>" . ($idle === 1 ? 'One city did' : number_format($idle) . ' cities did') . " nothing, or have not said</summary><ul class='ac-towns'>{$rest}</ul></details>"));
}

/* ---- what was written down ---- */

/** Lines of the record, the latest first. $lines: [['at', 'weight', 'line'], ...]. */
function acts_lines_html(array $lines): string
{
    $o = '';
    foreach ($lines as $l) {
        $o .= "<li class='w" . max(1, min(3, (int)($l['weight'] ?? 1))) . "'><time datetime='" . date('Y-m-d\TH:i', (int)$l['at']) . "'>" . date('D H:i', (int)$l['at']) . '</time><p>' . e((string)$l['line']) . '</p></li>';
    }
    return $o === '' ? "<p class='quiet'>Nothing has been written down.</p>" : "<ol class='ac-lines'>{$o}</ol>";
}

/** Those that are over, a line each. $href: the address, to which the number is added. */
function acts_past_html(array $acts, string $href = 'disaster.php?a='): string
{
    $o = '';
    foreach ($acts as $a) {
        $o .= "<li class='ac-k-{$a['kind']}'><a href='" . e($href . $a['id']) . "'>" . ui_icon(MCC_ACTS[$a['kind']]['icon'] ?? 'star', 20) . '<b>' . e($a['title']) . '</b><span>' . ($a['don'] > 0 ? e(acts_verdict_word($a['verdict'])) : '') . '</span><small>' . (date('Y-m-d', $a['began']) === date('Y-m-d', $a['ended']) ? date('j F, H:i', $a['began']) . ' to ' . date('H:i', $a['ended']) : date('j F', $a['began']) . ' to ' . date('j F, H:i', $a['ended'])) . '</small></a></li>';
    }
    return $o === '' ? "<p class='quiet'>Nothing of the kind has happened yet.</p>" : "<ul class='ac-past'>{$o}</ul>";
}

/* ---- the pictures ---- */

/** A row of roofs, 360 wide, standing on $y. */
function acts_roofs(int $seed, int $y, int $lo, int $hi, string $fill, string $lit = ''): string
{
    $r = art_random($seed);
    $r(0, 1);
    $o = $win = '';
    for ($x = -6; $x < 362; $x += $w) {
        $w = $r(20, 40);
        $h = $r($lo, $hi);
        $o .= "M{$x} {$y}v-{$h}" . ($r(0, 2) === 0 ? 'l' . $w / 2 . ' -9l' . $w / 2 . ' 9' : "h{$w}") . "v{$h}z";
        for ($k = 0; $lit !== '' && $k < 3; $k++) {
            $win .= $r(0, 2) > 0 ? 'M' . ($x + $r(4, max(5, $w - 9))) . ' ' . ($y - $r(8, max(9, $h - 6))) . 'h4v5h-4z' : '';
        }
    }
    return fa_p($o, $fill) . ($win === '' ? '' : fa_p($win, $lit));
}

/** A kind, drawn: 360 by 130, the same city every time. */
function acts_art(string $kind): string
{
    $sky = ['fire' => '#2A1412', 'quake' => '#241D1A', 'storm' => '#141C26', 'heat' => '#4A2B12', 'cold' => '#1B2833', 'harvest' => '#2E2716', 'gold' => '#221C10', 'comet' => '#14121F', 'good' => '#16281F'][$kind] ?? '#17171C';
    $far = ['fire' => '#4A2019', 'quake' => '#3A302B', 'storm' => '#223040', 'heat' => '#6B421B', 'cold' => '#2C3E4C', 'harvest' => '#473C20', 'gold' => '#3A2F18', 'comet' => '#221F33', 'good' => '#244434'][$kind] ?? '#222';
    $near = '#0E0D10';
    $r = art_random(crc32($kind) % 100000);
    $r(0, 1);
    $flame = fn (int $x, int $y, float $s): string => "<g transform='translate({$x} {$y}) scale({$s})'>" . fa_p('M0 0C-25 -3 -29 -26 -15 -42C-14 -32 -8 -30 -7 -36C-10 -53 0 -64 7 -74C6 -58 21 -50 24 -33C28 -13 17 -1 0 0z', '#E2582C') . fa_p('M1 -2C-14 -4 -16 -18 -7 -28C-5 -22 0 -24 1 -34C5 -40 8 -44 8 -48C10 -36 18 -30 16 -18C15 -7 10 -2 1 -2z', '#F5B13D') . '</g>';
    $dots = function (int $n, int $top, int $h) use ($r): string {
        $o = '';
        for ($i = 0; $i < $n; $i++) {
            $o .= 'M' . $r(4, 356) . ' ' . $r($top, $h) . 'h.1';
        }
        return $o;
    };
    $o = fa_r(0, 0, 360, 130, $sky) . match ($kind) {
        'fire' => "<ellipse cx='214' cy='112' rx='150' ry='74' fill='#E2582C' opacity='.3'/><path d='M206 60q-26 -20 4 -34t10 -34M262 70q-20 -20 8 -34t6 -40' stroke='#0E0D10' stroke-width='20' fill='none' opacity='.45' stroke-linecap='round'/>" . acts_roofs(11, 118, 26, 58, $far) . $flame(152, 112, 0.7) . $flame(196, 108, 1.05) . $flame(232, 112, 0.8) . $flame(272, 112, 0.95) . acts_roofs(12, 132, 14, 34, $near, '#F5B13D'),
        'quake' => acts_roofs(21, 104, 26, 60, $far) . "<g transform='rotate(9 250 104)'>" . fa_r(236, 40, 34, 70, '#57483F') . fa_p('M242 52h7v9h-7zM256 52h7v9h-7zM242 72h7v9h-7zM256 72h7v9h-7z', '#1A1513') . "</g><g transform='rotate(-7 118 104)'>" . fa_r(100, 52, 38, 58, '#4C3F38') . fa_p('M106 62h7v9h-7zM122 62h7v9h-7zM106 82h7v9h-7z', '#1A1513') . '</g>' . fa_r(0, 100, 360, 30, $near) . "<path d='M0 116l46 -8 30 12 44 -14 26 14 40 -18 22 22 48 -14 30 10 74 -16' stroke='#B58B6A' stroke-width='3' fill='none'/><path d='M186 102l-10 28M146 120l8 10M256 110l-6 20' stroke='#B58B6A' stroke-width='2'/>",
        'storm' => "<path d='M-10 0h380v30q-22 18 -50 8q-26 20 -58 4q-34 18 -66 0q-30 20 -62 2q-34 18 -66 0q-40 16 -78 -10z' fill='#2C3B4C'/>" . fa_p('M236 36l-22 36h15l-11 32 34 -44h-16l12 -24z', '#F2E2A0') . acts_roofs(31, 122, 22, 52, $far) . "<path d='" . str_replace('h.1', 'l-11 24', $dots(46, 30, 104)) . "' stroke='#A9C4D6' stroke-width='1.500' opacity='.55'/>" . acts_roofs(32, 132, 10, 26, $near),
        'heat' => fa_c(250, 48, 58, '#F0A03C', " opacity='.18'") . fa_c(250, 48, 42, '#F0A03C', " opacity='.3'") . fa_c(250, 48, 27, '#F7C95C') . acts_roofs(41, 118, 24, 56, $far) . "<path d='M0 98q22 -7 45 0t45 0 45 0 45 0 45 0 45 0 45 0 45 0M0 110q22 -7 45 0t45 0 45 0 45 0 45 0 45 0 45 0 45 0' stroke='#F7C95C' stroke-width='2' fill='none' opacity='.4'/>" . acts_roofs(42, 132, 8, 22, $near) . fa_p('M66 132v-34h6v34zM56 98h26v5h-26zM82 101q8 0 8 9h-5q0 -5 -3 -5z', '#8A6A3C'),
        'cold' => fa_c(74, 34, 13, '#DCE9F0', " opacity='.8'") . acts_roofs(51, 112, 22, 54, $far, '#F2D98A') . fa_p('M-5 112q90 -12 184 -2t186 -4v26H-5z', '#C9DCE6') . fa_p('M-5 122q120 -8 370 0v10H-5z', '#9FBCCB') . "<path d='" . $dots(64, 6, 118) . "' stroke='#F2F8FB' stroke-width='3.500' stroke-linecap='round' opacity='.85'/>" . fa_p('M282 112l14 -34 14 34zM286 96l10 -30 10 30z', '#17262F') . fa_p('M289 86l7 -20 7 20q-7 -5 -14 0z', '#E8F2F7'),
        'harvest' => fa_c(292, 40, 18, '#C9A24A', " opacity='.45'") . fa_p('M0 86q90 -20 180 -6t180 -8v60H0z', $far) . (function () use ($r): string {
            $o = '';
            for ($x = 6; $x < 360; $x += 13) {
                $h = $r(16, 44);
                $lean = $r(-13, 13);
                $o .= "<path d='M{$x} 132q0 -" . $h / 2 . " {$lean} -{$h}' stroke='#A58A45' stroke-width='2.200' fill='none'/>" . ($h > 26 ? "<path d='M" . ($x + $lean) . ' ' . (132 - $h) . "l-4 -9 4 -7 4 7z' fill='#C9A24A'/>" : '');
            }
            return $o;
        })() . "<path d='M78 92v-46M60 62h36' stroke='#17130C' stroke-width='5'/>" . fa_c(78, 42, 7, '#17130C') . fa_p('M68 36h20l-5 -9h-10z', '#17130C') . "<path d='M96 58q6 -7 12 0q6 -7 12 0' stroke='#17130C' stroke-width='2.500' fill='none'/>",
        'gold' => fa_p('M0 96L70 40 116 74 178 22 248 82 296 50 360 92V132H0z', $far) . fa_p('M0 112q80 -20 180 -8t180 -4v32H0z', $near) . fa_p('M150 112l20 -24 22 24zM60 114l16 -20 17 20zM252 110l18 -22 20 22z', '#D9CDAE') . fa_p('M166 112l4 -13 5 13zM73 114l3 -10 4 10zM266 110l4 -11 5 11z', '#17130C') . "<path d='M206 118l30 -34M224 78q14 2 20 16' stroke='#8A8577' stroke-width='4' fill='none' stroke-linecap='round'/>" . fa_p('M112 122l6 -9 11 -2 9 6 2 7zM320 118l5 -7 9 -1 6 5v5z', '#F2CF6B') . "<path d='M124 104v-7M112 108l-5 -5M137 108l5 -5' stroke='#F2CF6B' stroke-width='2'/>",
        'comet' => "<path d='" . $dots(44, 4, 88) . "' stroke='#E8E4F5' stroke-width='1.800' stroke-linecap='round' opacity='.75'/>" . fa_p('M238 58Q150 18 34 12Q144 32 232 70z', '#A893D8', " opacity='.35'") . fa_p('M238 60Q168 34 88 26Q168 42 233 67z', '#D9CFF5', " opacity='.55'") . fa_c(238, 63, 15, '#D9CFF5', " opacity='.3'") . fa_c(238, 63, 8, '#FFFDF2') . acts_roofs(71, 132, 14, 40, '#0B0A12', '#F2D98A'),
        default => fa_c(60, 36, 19, '#F2CF6B') . fa_p('M0 84q100 -26 200 -8t160 -12v68H0z', $far) . fa_r(70, 88, 226, 7, '#E6DAB9') . fa_p('M70 95h226l-6 9 -10 -7 -12 9 -12 -9 -12 9 -12 -9 -12 9 -12 -9 -12 9 -12 -9 -12 9 -12 -9 -12 9 -12 -9 -12 9 -12 -9 -12 9 -12 -9 -14 7z', '#CFC19A') . "<path d='M86 100v30M280 100v30M182 100v30' stroke='#17130C' stroke-width='5'/>" . fa_p('M96 88q12 -16 24 0zM232 88q14 -18 28 0z', '#B9743C') . fa_p('M144 88v-18h9v18zM146 70v-6h5v6z', '#7C2F3A') . fa_c(178, 82, 6, '#C4433B') . fa_c(189, 82, 6, '#D9A53A') . fa_c(183, 74, 6, '#6FB58A') . "<path d='M0 20q60 22 120 2t120 4 120 -8' stroke='#17130C' stroke-width='2' fill='none'/>" . fa_p('M40 27h14l-7 14zM92 27h14l-7 14zM150 21h14l-7 14zM206 24h14l-7 14zM262 27h14l-7 14zM312 22h14l-7 14z', '#D9A53A'),
    };
    return "<svg class='ac-art' viewBox='0 0 360 130' preserveAspectRatio='xMidYMax slice' aria-hidden='true'>{$o}</svg>";
}

/* ---- the door for the hub of everything an administrator can do to the world ---- */

/** What is on, in plain words, for whoever stands at the door. It asks the database nothing (acts_known()), so it does not say where. */
function acts_door_now(): string
{
    $on = array_filter(acts_known(), fn (mixed $x): bool => is_array($x) && isset(MCC_ACTS[$x['kind'] ?? '']));
    if (!$on) {
        return act_alone() ? 'Nothing is on. One may come by itself, in its own time.' : 'Nothing is on, and nothing comes unless you send it.';
    }
    $say = array_map(fn (array $x): string => lcfirst(MCC_ACTS[$x['kind']]['name']) . ' (' . lcfirst(acts_stage_name($x['kind'], (string)$x['stage'])) . ', until ' . acts_when((int)$x['ends']) . ')', array_values($on));
    $last = array_pop($say);
    return 'On now: ' . ($say ? implode(', ', $say) . ' and ' : '') . $last . '.';
}
$GLOBALS['mcc_god_doors']['acts'] = ['name' => 'Acts of God', 'line' => 'Fire, frost, a hole in the ground or a very good year. You choose the city, and they find out what they are made of.', 'page' => 'staff_acts.php', 'icon' => 'storm', 'now' => fn (): string => acts_door_now()];
