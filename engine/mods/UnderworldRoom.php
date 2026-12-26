<?php
declare(strict_types=1);

/**
 * LMCodes: the wiretap (staff_under.php): the cellar where every line in the city comes together, and one chair. It only reads. What is done from there is in UnderworldHand.php, and what goes on without anybody is in the other
 * Underworld*.php.
 *
 * One page in four parts, so that a phone is not a mile long and none of them asks the database for more than it shows:
 *   board   the switchboard: a jack for each big gang, a cord for each thing between two of them, and what each of them wants; ?g= is one gang, with everything about it and everything that can be done to it
 *   ties    who means to go back on whom, friends, foes and truces, the table, and the cities
 *   law     the files with all that is in them, everybody at the bureau and what they take, and the three landings
 *   book    every line of v4_uw_log, those the city has read and those it never will
 *
 * Only an administrator sees any of this: nearly all of it is a secret from everybody else (uw_ties_shown(true), uw_cop_shown(.., true), uw_case_shown(.., true)).
 */
const MCC_UW_ROOM = ['board' => ['The board', 'Who wants what'], 'ties' => ['The lines', 'Friends and foes'], 'law' => ['The law', 'Files and badges'], 'book' => ['The book', 'Every word of it']];
const MCC_UW_ROOM_LINES = [60, 14];        // of the book on a page, and on the page of one gang
/** What has been done, when it has: [the heading, a sentence]. */
const MCC_UW_ROOM_SAID = [
    'tip' => ['The telephone rang', 'Somebody at the bureau has written it down, and underlined it.'],
    'warn' => ['They have been told', 'There is a light on at their end, and smoke from the wrong chimney.'],
    'raid' => ['They went through the door', 'What they found is in the file.'],
    'drop' => ['It is in a box', 'Somebody has put the box on a high shelf.'],
    'arm' => ['A van came', 'They have what they need, and have not asked who sent it.'],
    'aim' => ['It has been said', 'By tomorrow they will think that it was their own idea.'],
    'help' => ['A piece of luck', 'They have put it down to talent.'],
    'spoil' => ['Nothing went right', 'They are looking at each other for whose fault it was.'],
    'firm' => ['A good word', 'It is on the second floor already.'],
    'loose' => ['Something was said', 'It was on the stairs, and stairs carry.'],
    'heir' => ['It has been said out loud', 'One of them is pleased. The others have congratulated them.'],
    'coup' => ['The chair is warm', 'Somebody else is in it.'],
    'split' => ['They have walked out', 'There is one more gang in the city, and a number of empty chairs.'],
    'ear' => ['Somebody has begun to talk', 'They look over their shoulder more than they used to.'],
    'peace' => ['They have shaken hands', 'Both of them counted their fingers.'],
    'apart' => ['It has been repeated', 'With something added at each end of the line.'],
    'betray' => ['It will be soon', 'They still smile at each other. One of them means it.'],
    'table' => ['The table is laid', 'The invitations have gone out, and nobody has said yes yet.'],
    'clear' => ['The chairs are back', 'Nobody signed anything, and somebody took the ashtray.'],
    'cop' => ['It is on the notice board', 'The rest of the bureau has read it twice.'],
];
/** The kinds of line in the book, by what somebody would look for. */
const MCC_UW_ROOM_KINDS = [
    'wants' => ['What they want', ['aim', 'plan', 'arms', 'lean', 'gift', 'pay']], 'ties' => ['Between them', ['friend', 'foe', 'cool', 'truce', 'trust', 'turn', 'betrayed', 'loan', 'league', 'war']], 'table' => ['The table', ['table']],
    'house' => ['At home', ['heir', 'coup', 'split', 'chair', 'house', 'rot', 'door']], 'ears' => ['Who talks', ['ear', 'tell']], 'law' => ['The law', ['case', 'bureau', 'bent']], 'cells' => ['The cells', ['wing']], 'cities' => ['The cities', ['city', 'levy']], 'hand' => ['Your hand', ['hand']],
];
const MCC_UW_ROOM_STAGES = ['open' => 'Questions are being asked', 'build' => 'They are building it', 'warrant' => 'A warrant has been signed', 'raid' => 'They have been through the door', 'charge' => 'Charged', 'trial' => 'Before a jury', 'closed' => 'Closed'];

$GLOBALS['mcc_god_doors']['under'] = ['name' => 'The wiretap', 'line' => 'Every plan, every betrayal and every bent detective, and a hand in it.', 'page' => 'staff_under.php', 'icon' => 'phone', 'now' => fn (): string => uw_room_now()];

/** One line of how it is down there: plain text, one query. */
function uw_room_now(): string
{
    global $db;
    $x = $db->row("SELECT (SELECT COUNT(*) FROM `v4_uw_plans` WHERE `slot` IS NOT NULL) AS `plans`, (SELECT COUNT(*) FROM `v4_uw_ties` WHERE `turn` > 0) AS `turns`, (SELECT COUNT(*) FROM `v4_uw_cases` WHERE `ended` = 0) AS `cases`");
    [$p, $t, $c] = [(int)$x['plans'], (int)$x['turns'], (int)$x['cases']];
    return ($p === 0 ? 'Nobody wants anything' : ($p === 1 ? 'One gang wants something' : "{$p} gangs want something")) . ($t > 0 ? ', ' . ($t === 1 ? 'one means' : "{$t} mean") . ' to go back on a friend' : '')
        . ($c > 0 ? ', and the law has ' . ($c === 1 ? 'a file open' : "{$c} files open") : '') . '.';
}

/** For staff_under.php: [the heading, what is said when it is done with what the book has of it, or why it was not]. */
function uw_room_did(string $what, ?string $why): array
{
    global $db;
    [$title, $says] = MCC_UW_ROOM_SAID[$what];
    return [$title, $why !== null ? '' : $says . ' ' . $db->value("SELECT `line` FROM `v4_uw_log` WHERE `kind` = 'hand' ORDER BY `id` DESC LIMIT 1", [], ''), $why];
}

/* ---- small pieces ---- */

/** A list to choose from: value => words, or [value => words] under a heading. */
function uw_room_select(string $label, string $name, array $options, string $on = ''): string
{
    static $n = 0;
    $id = 'ux' . ++$n;
    $one = fn (string|int $v, string $t): string => "<option value='" . e((string)$v) . "'" . ((string)$v === $on ? ' selected' : '') . '>' . e($t) . '</option>';
    $all = '';
    foreach ($options as $v => $t) {
        $all .= is_array($t) ? ($t ? "<optgroup label='" . e((string)$v) . "'>" . implode('', array_map($one, array_keys($t), $t)) . '</optgroup>' : '') : $one($v, $t);
    }
    return "<div class='ux-f'><label for='{$id}'>" . e($label) . "</label><select id='{$id}' name='{$name}'>{$all}</select></div>";
}

/** Something that can be done: what it is, what will happen, and the button. $on: where the page goes back to (at=board&g=3), and the token. */
function uw_room_act(string $title, string $says, array $on, array $hidden, string $button, string $inner = ''): string
{
    return "<details class='ux-act'><summary>" . e($title) . '</summary><p>' . e($says) . '</p>' . play_form('staff_under.php?' . $on[0], 'staff_under', $inner . "<button class='btn'>" . e($button) . '</button>', $hidden, '', $on[1]) . '</details>';
}

/** So much of a hundred, as a bar with the number at its head. $tone: '', 'bad' or 'cold'. */
function uw_room_bar(string $label, int $n, string $tone = ''): string
{
    return "<div class='ux-bar {$tone}'><b>{$n}</b><span>" . e($label) . "</span><i><s style='width:" . max(0, min(100, $n)) . "%'></s></i></div>";
}

function uw_room_link(int $gang, string $name): string
{
    return isset(uw_gangs()[$gang]) ? "<a href='staff_under.php?at=board&amp;g={$gang}'>" . e($name) . '</a>' : e($name);
}

/** "since 4 March" */
function uw_room_since(int $at): string
{
    return $at > 0 ? 'since ' . date('j F', $at) : '';
}

/** Dated lines, the newest first: [[at, line], ...]. */
function uw_room_lines(array $rows): string
{
    return "<ul class='ux-lines'>" . implode('', array_map(fn (array $r): string => '<li><time>' . e(harrow_room_when((int)$r[0])) . '</time> ' . e((string)$r[1]) . '</li>', $rows)) . '</ul>';
}

/** The names of all of them to choose from, without one of them. */
function uw_room_gangs(int $not = 0): array
{
    $all = array_map(fn (array $g): string => $g['name'], uw_gangs());
    unset($all[$not]);
    asort($all, SORT_STRING | SORT_FLAG_CASE);
    return $all;
}

/* ---- what is read ---- */

/** Lines of the book: [id, at, kind, line, open, money]. $before: only those with a smaller number. One query. */
function uw_room_book(int $gang, string $group, int $before, int $n): array
{
    global $db;
    [$w, $with] = [['1'], []];
    if ($gang > 0) {
        [$w[], $with] = ['(`gang` = ? OR `other` = ?)', [$gang, $gang]];
    }
    if (isset(MCC_UW_ROOM_KINDS[$group])) {
        $w[] = "`kind` IN ('" . implode("', '", MCC_UW_ROOM_KINDS[$group][1]) . "')";
    }
    if ($before > 0) {
        $w[] = '`id` < ?';
        $with[] = $before;
    }
    return $db->all('SELECT `id`, `at`, `kind`, `line`, `open` FROM `v4_uw_log` WHERE ' . implode(' AND ', $w) . ' ORDER BY `id` DESC LIMIT ' . $n, $with);
}

/** Which of them are at war with each other: ['a-b' => true], the smaller number first. One query. */
function uw_room_wars(): array
{
    global $db;
    $in = implode(', ', array_keys(uw_gangs())) ?: '0';
    $out = [];
    foreach ($db->all("SELECT `warDECLARER` AS `a`, `warDECLARED` AS `b` FROM `gangwars` WHERE `warDECLARER` IN ({$in}) OR `warDECLARED` IN ({$in})") as $w) {
        $out[min((int)$w['a'], (int)$w['b']) . '-' . max((int)$w['a'], (int)$w['b'])] = true;
    }
    return $out;
}

/** Which of them uw_free() would say no to, for a mark on the board: gang => true. It is asked for all of them in two queries, and once more by uw_free() itself wherever something could be done. */
function uw_room_near(): array
{
    global $db;
    $links = $db->all("SELECT `p`.`a`, `p`.`b`, `x`.`gang` IS NULL AS `ap`, `y`.`gang` IS NULL AS `bp` FROM `v4_pacts` AS `p` LEFT JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `p`.`a` LEFT JOIN `v4_resident_gangs` AS `y` ON `y`.`gang` = `p`.`b` WHERE `p`.`state` = 'on' AND (`x`.`gang` IS NOT NULL OR `y`.`gang` IS NOT NULL)");
    $in = implode(', ', array_unique(array_map('intval', [0, ...array_keys(uw_gangs()), ...array_column($links, 'a'), ...array_column($links, 'b')])));
    $near = $backed = [];
    foreach ($db->all("SELECT `gang` AS `g`, 0 AS `b` FROM `users` WHERE `gang` IN ({$in}) AND `gang` > 0 AND `user_level` <> 0 UNION SELECT `a`.`appGANG`, 0 FROM `applications` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`appUSER` WHERE `a`.`appGANG` IN ({$in}) AND `u`.`user_level` <> 0
        UNION SELECT `x`.`gangID`, 1 FROM `gangs` AS `x` INNER JOIN `v4_king_patrons` AS `k` ON `k`.`climber` = `x`.`gangPRESIDENT` WHERE `x`.`gangID` IN ({$in})") as $r) {
        (int)$r['b'] === 1 ? $backed[(int)$r['g']] = true : $near[(int)$r['g']] = true;
    }
    foreach ($links as $l) {
        (int)$l['ap'] === 1 && $near[(int)$l['a']] = true;
        (int)$l['bp'] === 1 && $near[(int)$l['b']] = true;
    }
    do {                                                 // a friend of a friend is near enough
        $n = count($near);
        foreach ($links as $l) {
            if (isset($near[(int)$l['a']]) || isset($near[(int)$l['b']])) {
                $near[(int)$l['a']] = $near[(int)$l['b']] = true;
            }
        }
    } while (count($near) > $n);
    return $near + $backed;
}

/* ---- the page ---- */

function uw_room(string $at, string $said, string $token): string
{
    uw_gangs(true);
    $g = $at === 'board' ? (uw_gangs()[in_int('g', 0, $_GET)] ?? null) : null;
    $nav = '';
    foreach (MCC_UW_ROOM as $k => [$name, $what]) {
        $nav .= "<a href='staff_under.php?at={$k}'" . ($k === $at ? " class='on' aria-current='page'" : '') . '><b>' . e($name) . '</b><small>' . e($what) . '</small></a>';
    }
    $in = match (true) {
        !uw_gangs() && $at === 'board' => "<section><h4>Nobody is on the line</h4><p>There is not one gang of residents in the city with " . MCC_UW_LEAST . ' people in it. When there is, it gets a jack here, and an opinion.</p></section>',
        $g !== null => uw_room_gang($g, ["at=board&g={$g['gang']}", $token]),
        $at === 'ties' => uw_room_ties(['at=ties', $token]),
        $at === 'law' => uw_room_law(['at=law', $token]),
        $at === 'book' => uw_room_pages(in_int('g', 0, $_GET), in_choice('kind', array_keys(MCC_UW_ROOM_KINDS), '', $_GET), in_int('before', 0, $_GET)),
        default => uw_room_board(),
    };
    return "<div class='ux at-{$at}'><header>" . uw_room_art() . "<h3>The wiretap</h3></header><nav aria-label='The wiretap'>{$nav}</nav>{$said}{$in}</div>";
}

/** The cellar: rows of jacks, cords that nobody has put away, a lamp, and the earpiece on its hook. */
function uw_room_art(): string
{
    $o = "<svg class='ux-art' viewBox='0 0 1200 300' preserveAspectRatio='xMidYMid slice' aria-hidden='true'><defs><radialGradient id='uxl'><stop offset='0' stop-color='#FFE2A0' stop-opacity='.55'/><stop offset='1' stop-color='#FFE2A0' stop-opacity='0'/></radialGradient></defs>"
        . "<path fill='#0B1516' d='M0 0h1200v300H0z'/><path fill='#1B3234' d='M150 34h900v196H150z'/><path fill='#12272A' d='M166 48h868v168H166z'/><path fill='#7A5A24' d='M130 230h940v18H130z'/><path fill='#3E2A14' d='M110 248h980v52H110z'/>";
    for ($r = 0; $r < 4; $r++) {
        for ($c = 0; $c < 20; $c++) {
            [$x, $y] = [194 + $c * 42.7, 74 + $r * 40];
            $lit = ($c * 7 + $r * 5) % 17;
            $o .= "<circle cx='{$x}' cy='{$y}' r='9' fill='#C9A24B'/><circle cx='{$x}' cy='{$y}' r='5' fill='#071011'/>" . ($lit < 2 ? "<circle class='ux-lit' cx='{$x}' cy='" . ($y - 17) . "' r='4' fill='" . ($lit === 0 ? '#FF6B57' : '#FFC14D') . "'/>" : '');
        }
    }
    foreach ([[236.7, 74, 535.6, 154, '#D8513F', 250], [407.5, 114, 706.4, 74, '#E9DFC2', 230], [621, 194, 877, 114, '#4FB286', 270], [749.1, 74, 962.6, 194, '#D8513F', 262]] as [$x, $y, $u, $v, $col, $low]) {
        $o .= "<path d='M{$x} {$y}C{$x} {$low} {$u} {$low} {$u} {$v}' fill='none' stroke='#050B0C' stroke-width='11' opacity='.5' transform='translate(4 6)'/><path d='M{$x} {$y}C{$x} {$low} {$u} {$low} {$u} {$v}' fill='none' stroke='{$col}' stroke-width='7'/><circle cx='{$x}' cy='{$y}' r='8' fill='#EAD9A6'/><circle cx='{$u}' cy='{$v}' r='8' fill='#EAD9A6'/>";
    }
    return $o . "<path d='M600 0v18' stroke='#000' stroke-width='5'/><path d='M560 34q40-34 80 0z' fill='#C9A24B'/><ellipse cx='600' cy='40' rx='640' ry='290' fill='url(#uxl)'/>"
        . "<g fill='none' stroke='#4A6C6E' stroke-width='8'><path d='M1080 96a34 34 0 0 1 68 0v22'/><path d='M1080 96v22'/></g><path fill='#7F9C9A' d='M1069 110h22v42h-22zM1137 110h22v42h-22z'/><path d='M1080 150q-6 74 -50 92' fill='none' stroke='#4A6C6E' stroke-width='5'/></svg>";
}

/* ---- the board ---- */

/** The switchboard itself: a jack for each gang with its number, a lamp over it, and the cords. */
function uw_room_cords(array $gangs, array $ties, array $wars, array $cases): string
{
    $at = [];
    $cols = 6;
    foreach (array_keys($gangs) as $i => $g) {
        $at[$g] = [56 + ($i % $cols) * 97.6, 62 + intdiv($i, $cols) * 98];
    }
    $h = 98 * (int)ceil(count($gangs) / $cols) + 30;
    $o = "<svg class='ux-board' viewBox='0 0 600 {$h}' role='group' aria-label='The switchboard: a jack for each gang, and a cord for each thing between two of them'><path fill='#12272A' stroke='#C9A24B' stroke-width='3' d='M4 4h592v" . ($h - 8) . "H4z'/>";
    foreach (['cold', 'truce', 'friend', 'foe'] as $kind) {
        foreach ($ties as $t) {
            $war = isset($wars["{$t['a']}-{$t['b']}"]);
            if (($war ? 'foe' : $t['kind']) !== $kind || ($kind === 'cold') || !isset($at[$t['a']], $at[$t['b']])) {
                continue;
            }
            [[$x, $y], [$u, $v]] = [$at[$t['a']], $at[$t['b']]];
            $low = max($y, $v) + 26 + abs($x - $u) / 9;
            $side = $x === $u ? ($x < 300 ? 58 : -58) : 0;                       // one above the other: round whoever is between them
            $o .= "<path class='" . ($t['turn'] > 0 ? 'turn' : $kind) . ($war ? ' war' : '') . "' d='M{$x} {$y}C" . ($x + $side) . ' ' . ($side ? $y + 40 : $low) . ' ' . ($u + $side) . ' ' . ($side ? $v - 40 : $low) . " {$u} {$v}'><title>" . e("{$t['a_name']} and {$t['b_name']}: " . ($t['turn'] > 0 ? 'one means to go back on it' : ($war ? 'at war' : ['foe' => 'not speaking', 'friend' => 'friends', 'truce' => 'a truce'][$kind]))) . '</title></path>';
        }
    }
    $i = 0;
    foreach ($gangs as $id => $g) {
        [$x, $y] = $at[$id];
        $lamp = isset($cases[$id]) ? "<circle class='lamp' cx='" . ($x + 23) . "' cy='" . ($y - 23) . "' r='9'/>" : '';
        $o .= "<a href='staff_under.php?at=board&amp;g={$id}' aria-label='" . e($g['name']) . "'><circle class='rim' cx='{$x}' cy='{$y}' r='26'/><circle class='hole' cx='{$x}' cy='{$y}' r='20'/><text x='{$x}' y='" . ($y + 10) . "'>" . ++$i . "</text>{$lamp}</a>";
    }
    return $o . '</svg>';
}

function uw_room_board(): string
{
    [$gangs, $plans, $ties, $wars, $cases] = [uw_gangs(), uw_plans(), uw_ties_shown(true), uw_room_wars(), uw_cases()];
    $near = uw_room_near();
    $ears = array_count_values(array_column(uw_ears(), 'gang'));
    $soon = [];
    foreach ($ties as $t) {
        if ($t['turn'] > 0) {
            [$who, $on] = $t['turn'] === $t['a'] ? [$t['a_name'], $t['b_name']] : [$t['b_name'], $t['a_name']];
            $soon[] = "<li class='bad'><b>" . uw_room_link($t['turn'], $who) . '</b> will go back on ' . e($on) . ', ' . e(harrow_room_when($t['turn_at'])) . '.</li>';
        }
    }
    foreach ($cases as $id => $c) {
        if (in_array($c['stage'], ['warrant', 'trial', 'charge'], true)) {
            $soon[] = "<li class='warn'><b>" . uw_room_link($id, uw_name($id)) . '</b> ' . ['warrant' => 'will have the police at the door, and do not know it.', 'charge' => 'have been charged, and wait for a jury.', 'trial' => 'are before a jury.'][$c['stage']] . '</li>';
        }
    }
    foreach ($gangs as $id => $g) {
        if ($g['boss'] > 0 && $g['grip'] < 20) {
            $soon[] = '<li><b>' . uw_room_link($id, $g['name']) . '</b> will not have ' . e($g['boss_name']) . " for a boss much longer. The grip is {$g['grip']} in a hundred.</li>";
        }
    }
    if (($t = uw_table()) !== null) {
        $soon[] = '<li><b><a href="staff_under.php?at=ties#table">A table</a></b> is laid in ' . e(city_name($t['city'])) . ' by ' . e($t['st']['who']) . '.</li>';
    }
    $rows = '';
    $n = 0;
    foreach ($gangs as $id => $g) {
        $p = isset($plans[$id]) ? uw_plan_shown($plans[$id]) : null;
        $marks = array_filter([
            isset($near[$id]) ? "<b class='hold'>a player is near, and nothing here can be touched</b>" : '',
            array_filter(array_keys($wars), fn (string $k): bool => in_array((string)$id, explode('-', $k), true)) ? "<b class='bad'>at war</b>" : '',
            isset($cases[$id]) ? "<b class='warn'>a file: {$cases[$id]['evidence']} in a hundred</b>" : '',
            isset($ears[$id]) ? ($ears[$id] === 1 ? 'one of them talks' : "{$ears[$id]} of them talk") : '',
            $g['arms'] > 0 ? "arms {$g['arms']}" : '', $g['broke'] > 0 ? 'behind with the rent' : '', $g['boss'] === 0 ? 'nobody has the chair' : '',
        ]);
        $dots = $p === null ? '' : "<span class='ux-dots'>" . implode('', array_map(fn (array $s): string => "<i class='{$s[1]}'></i>", $p['stages'])) . '</span>';
        $rows .= "<li><span class='n'>" . ++$n . "</span><div><h5><a href='staff_under.php?at=board&amp;g={$id}'>" . e($g['name']) . '</a></h5><p>' . ($p === null ? 'They want nothing just now, and will think of something.' : e($p['want'])) . '</p>'
            . ($p === null ? '' : "<p class='at'>{$dots}" . e($p['stage']) . '. It stands at <b>' . $p['score'] . '</b> in a hundred, and ' . ($p['due'] > time() ? 'the next of it is ' . e(harrow_room_when($p['due'])) : 'the next of it is due') . '.</p>')
            . "<p class='in'>" . e(city_name($g['city'])) . ", {$g['members']} people, grip {$g['grip']}" . ($marks ? ', ' . implode(', ', $marks) : '') . '</p></div></li>';
    }
    return "<section class='ux-now'><h4>On the line</h4>" . ($soon ? '<ul>' . implode('', $soon) . '</ul>' : '<p>Nothing that will not keep until the morning. They all think that they are alone on the line.</p>') . '</section>'
        . "<section><h4>Who is on the line with whom</h4>" . uw_room_cords($gangs, $ties, $wars, $cases)
        . "<ul class='ux-key'><li class='foe'>Not speaking, or at war</li><li class='friend'>Friends</li><li class='truce'>A truce</li><li class='turn'>A friend who will not be one for long</li><li class='lamp'>The law has a file</li></ul></section>"
        . "<section><h4>What they want</h4><ol class='ux-gangs'>{$rows}</ol></section>";
}

/* ---- one gang ---- */

function uw_room_gang(array $g, array $on): string
{
    $id = $g['gang'];
    $no = uw_free([$id]);
    $act = fn (string $do, string $title, string $says, string $button, string $inner = '', array $more = []): string => $no !== null ? '' : uw_room_act($title, $says, $on, ['do' => $do, 'gang' => $id] + $more, $button, $inner);
    $wrap = fn (string ...$all): string => implode('', $all) === '' ? '' : "<div class='ux-acts'>" . implode('', $all) . '</div>';
    $rent = max(1, resident_gang_rent($g['members'], $g['near']));
    $others = uw_room_gangs($id);
    $o = "<section class='ux-head'><p class='ux-back'><a href='staff_under.php?at=board'>Back to the board</a></p><h4>" . e($g['name']) . "</h4><p>{$g['members']} people in " . e(city_name($g['city'])) . '. ' . ($g['boss'] > 0 ? e($g['boss_name']) . ' has the chair. ' : 'Nobody has the chair. ')
        . 'There is <b>' . money_formatter($g['kitty']) . '</b> in the kitty, which is ' . ($g['kitty'] < $rent ? 'less than a day of rent' : intdiv($g['kitty'], $rent) . ' days of rent') . '.</p>'
        . ($no !== null ? "<p class='ux-hold'><b>" . e(rtrim($no, '.')) . '.</b> You can look. Nothing here can be touched while a player could lose by it.</p>' : '') . '</section>';

    // what they want
    $p = uw_plan($id);
    $s = $p === null ? null : uw_plan_shown($p);
    $o .= '<section><h4>What they want</h4>';
    if ($s === null) {
        $o .= '<p>Nothing just now. They will think of something by themselves.</p>';
    } else {
        $o .= "<p class='ux-want'>" . e($s['want']) . '</p>' . ($s['why'] !== '' ? '<p>' . e($s['why']) . '</p>' : '') . uw_room_bar('of a hundred is how well it goes. Under ten they let go of it', $s['score'], $s['score'] < 25 ? 'bad' : '')
            . "<ol class='ux-stages'>" . implode('', array_map(fn (array $x): string => "<li class='{$x[1]}'" . ($x[1] === 'now' ? " aria-current='step'" : '') . '>' . e($x[0]) . '</li>', $s['stages'])) . '</ol><p>The next of it: ' . ($s['due'] > time() ? e(harrow_room_when($s['due'])) : 'as soon as somebody gets round to it') . '.</p>'
            . ($s['history'] ? uw_room_lines(array_slice(array_reverse($s['history']), 0, 8)) : '');
    }
    [$n, $sum] = uw_hand_arms($g);
    $gate = $n >= 5 && $no === null ? uw_hand_gate($g['city']) : 0;
    $wants = ['city' => [], 'trade' => []];
    foreach (city_names() as $c => $name) {
        $wants['city']["city:{$c}"] = "To run {$name}";
    }
    foreach (MCC_FIRMS as $k => $f) {
        $kind = uw_line('aims', "kinds_{$k}", '');
        $wants['trade']["trade:{$k}"] = 'All the ' . ($kind !== '' ? $kind : strtolower($f['name']));
    }
    $pay = ($gate > 0 && harrow_spend_bar('gang', $id, $sum) === null ? ['harrow' => 'Old Man Harrow\'s vault: ' . money_formatter($sum)] : []) + ['lent' => 'Nobody. It is lent, and goes back in ' . MCC_UW_HAND_LENT . ' days']
        + ($gate > 0 ? ['Another gang pays ' . money_formatter($sum) => array_intersect_key($others, array_filter(uw_gangs(), fn (array $x): bool => $x['kitty'] >= $sum + MCC_UW_AIM_KEEP * resident_gang_rent($x['members'], $x['near'])))] : []);
    $o .= $wrap(
        $act('aim', $s === null ? 'Give them something to want' : 'Have them want something else', ($s === null ? '' : 'What they are at now is let go of, and the money they put into it is gone. ') . 'They begin at the beginning, and may still get nowhere. If it cannot be done you are told why, and nothing changes. Nobody in the city hears of it until they act on it.', 'Put it in their head',
            uw_room_select('What it is', 'aim', ['name:' => 'To be spoken of', 'chair:' => 'The head of the table', 'A city' => $wants['city'], 'To get even with' => array_combine(array_map(fn (int $x): string => "revenge:{$x}", array_keys($others)), $others), 'A trade' => $wants['trade']] + ($s === null ? [] : ['none:' => 'Nothing at all']))),
        $s === null ? '' : $act('help', 'Give it some luck', "It goes from {$s['score']} to " . min(100, $s['score'] + MCC_UW_HAND_PUSH) . ' in a hundred. They will think that it was talent.', 'Help it along'),
        $s === null ? '' : $act('spoil', 'Put a spoke in it', "It goes from {$s['score']} to " . max(0, $s['score'] - MCC_UW_HAND_PUSH) . ' in a hundred.' . ($s['score'] - MCC_UW_HAND_PUSH < 10 ? ' That is the end of it: they will let go of it when they next look.' : ''), 'Spoil it'),
        $n < 5 ? '' : $act('arm', 'Arm them', "They have {$g['arms']} in a hundred of what they need. This gives them {$n}" . (uw_hand_lent($g) ? ' that they can keep' : ' more') . ', and it helps when they lean on somebody.' . ($gate > 0 ? ' Whoever pays, the money goes into the till of the company that sells it. If a gang pays, it comes out of their kitty, and they are not asked.' : ' Nobody who sells such things can be asked today, so it can only be lent.'), 'Send the van', uw_room_select('Who pays', 'to', $pay))
    ) . '</section>';

    // at home
    $h = uw_house_shown($g);
    $o .= '<section><h4>At home</h4><p>' . e($h['says']) . '</p>' . uw_room_bar('of a hundred is the grip of ' . ($h['boss'] ?: 'nobody') . ($h['since'] > 0 ? ', ' . uw_room_since($h['since']) : ''), $h['grip'], $h['grip'] < 25 ? 'bad' : '');
    $o .= '<ul class="ux-plain"><li>' . ($h['heir'] !== null ? '<b>' . e((string)$h['heir']['name']) . '</b> comes after.' : 'Nobody has been named to come after.') . '</li>'
        . implode('', array_map(fn (array $x): string => "<li class='warn'><b>" . e($x[1]) . '</b> grumbles: ' . e($x[2]) . '.</li>', $h['grumbles']))
        . implode('', array_map(uw_room_ear(...), $h['ears'])) . '</ul>' . ($h['history'] ? uw_room_lines(array_map(fn (array $x): array => [$x[0], ucfirst((string)$x[2]) . ((int)$x[1] === 0 ? '' : ' (' . ($x[1] > 0 ? '+' : 'minus ') . abs((int)$x[1]) . ')')], array_slice($h['history'], 0, 6))) : '');
    if ($no === null && $g['boss'] > 0) {
        $people = array_map(fn (array $x): string => resident_plain($x['name']) . ", level {$x['level']}", array_slice(uw_house_people($g), 0, 40, true));
        $who = $people ? uw_room_select('Who', 'who', array_diff_key($people, [$g['heir'] => 1])) : '';
        $o .= $wrap(
            $act('firm', 'Put in a good word for the boss', "The grip goes from {$g['grip']} to " . min(100, $g['grip'] + MCC_UW_HAND_GRIP) . '.', 'Say it'),
            $act('loose', 'Say something on the stairs', "The grip goes from {$g['grip']} to " . max(0, $g['grip'] - MCC_UW_HAND_GRIP) . '.' . ($g['grip'] - MCC_UW_HAND_GRIP < 25 ? ' Somebody there may take that for an invitation.' : ''), 'Say it'),
            $who === '' ? '' : $act('heir', 'Name who comes after', 'The boss says it out loud, they get the second chair, and the city reads it. The strongest of the others will not forget it, unless it is them.', 'Name them', $who),
            $people ? $act('coup', 'Give somebody the chair', 'Tomorrow they are the boss, and nobody is asked. ' . $g['boss_name'] . ' is a member like the others and holds it against them, or is put out altogether when the new one is hot, cold or proud. The city reads about it, and the new grip is weak.', 'Do it', uw_room_select('Who', 'who', $people)) : '',
            $people ? $act('split', 'Have somebody walk out', 'They leave with whoever would follow them and open a gang of their own, with their part of the kitty. The city reads about it. It takes ' . MCC_UW_HOUSE_LEAST[0] . ' people, somebody who would follow, and the price of a gang between them.', 'Open the door', uw_room_select('Who', 'who', $people)) : '',
            $act('ear', 'Have somebody talk', 'Whoever there has the best reason begins to talk, for some weeks or until they are caught. The bureau gets it for nothing. A gang pays them out of its kitty.', 'Find somebody', uw_room_select('Who hears it', 'to', ['law' => 'The bureau', 'A gang' => $others]))
        );
    }
    $o .= '</section>';

    // the law
    $c = uw_case($id);
    $o .= '<section><h4>The law</h4>' . ($c === null ? '<p>There is no file on them.</p>' : uw_room_case($c));
    $look = $c === null ? null : uw_cop($c['cop']);
    $o .= $wrap(
        $c !== null && $c['stage'] === 'trial' ? '' : $act('tip', 'Tip off the bureau', $c === null ? 'Somebody rings from a call box. The bureau opens a file on them with that in it, and the city reads that there is one.' : 'One more thing goes in the file, worth up to ' . MCC_UW_HAND_TIP . ' in a hundred. The city does not hear of it.', 'Have it rung'),
        $c === null || !in_array($c['stage'], ['open', 'build', 'warrant'], true) ? '' : $act('raid', 'Send the police tonight', $look !== null && $look['bent'] === $id ? 'The detective who has the file is on their payroll. They will be shown a very clean floor, and somebody at the bureau will wonder about it.'
            : 'They go through the door now. Up to four people are kept for some hours, and about ' . money_formatter(intdiv($g['kitty'] * (MCC_BUREAU_SEIZE[0] + intdiv((MCC_BUREAU_SEIZE[1] - MCC_BUREAU_SEIZE[0]) * $c['evidence'], 100)), 100)) . ' of the kitty goes to the city. The city reads about it.', 'Send them'),
        $c === null || $c['stage'] === 'trial' ? '' : $act('warn', 'Tell them who is coming', $c['stage'] === 'warrant' ? 'The two best things in the file go into a stove, and the warrant with them. The law has to begin asking again.' : 'The best thing in the file goes into a stove before the morning.', 'Tell them'),
        $c === null ? '' : uw_room_act('Drop the file', 'The file goes in a box, whatever is in it. The city reads that it came to nothing. This can be done with a player about: nobody loses anything.', $on, ['do' => 'drop', 'gang' => $id], 'Put it away')
    ) . '</section>';

    // between them and the others
    $rows = '';
    $friends = [];
    $wars = uw_room_wars();
    foreach (uw_ties_shown(true) as $t) {
        if ($t['a'] !== $id && $t['b'] !== $id) {
            continue;
        }
        [$x, $name] = $t['a'] === $id ? [$t['b'], $t['b_name']] : [$t['a'], $t['a_name']];
        if ($t['kind'] === 'friend' && $t['turn'] === 0) {
            $friends[$x] = $name;
        }
        if ($t['kind'] !== 'cold' || abs($t['trust']) >= 15 || isset($wars["{$t['a']}-{$t['b']}"])) {
            $rows .= uw_room_tie($t, isset($wars["{$t['a']}-{$t['b']}"]), $id);
        }
    }
    $o .= '<section><h4>The others</h4>' . ($rows !== '' ? "<ul class='ux-ties'>{$rows}</ul>" : '<p>They have nothing with anybody, and nothing against anybody.</p>') . (!$others ? '' : $wrap(
        $act('apart', 'Set them against somebody', uw_room_apart(), 'Repeat it', uw_room_select('Against whom', 'other', $others)),
        $act('peace', 'Make peace with somebody', uw_room_peace(), 'Have them shake hands', uw_room_select('With whom', 'other', $others) . uw_room_days()),
        $friends ? $act('betray', 'Have them go back on a friend', uw_room_betray(), 'Give them a reason', uw_room_select('On whom', 'other', $friends)) : ''
    )) . '</section>';

    $book = uw_room_book($id, '', 0, MCC_UW_ROOM_LINES[1]);
    return $o . '<section><h4>What was said about them</h4>' . ($book ? uw_room_entries($book) . "<p><a href='staff_under.php?at=book&amp;g={$id}'>All of it</a></p>" : '<p>Nothing yet.</p>') . '</section>';
}

function uw_room_apart(): string
{
    return 'They think ' . -MCC_UW_HAND_APART . ' points less of each other, out of a hundred. If they were nothing to each other they stop speaking, and the city reads that. Friends stay friends until one of them next thinks about it, and nobody goes to war today.';
}

function uw_room_peace(): string
{
    return 'If they are at war it is over, and nobody has won. They sign a truce, the city reads about it, and neither of them starts anything with the other until it runs out.';
}

function uw_room_betray(): string
{
    return 'In a day or two they go back on it: a treaty is torn up, and the city reads who did it. Until then only you know, and they may still think better of it.';
}

function uw_room_days(): string
{
    return uw_room_select('For how long', 'days', array_combine(MCC_UW_HAND_DAYS, array_map(fn (int $d): string => "{$d} days", MCC_UW_HAND_DAYS)));
}

/** Somebody who talks, as a line of a list. */
function uw_room_ear(array $e): string
{
    $why = ['grudge' => 'out of a grudge', 'cell' => 'since a night in a cell', 'money' => 'for money'][$e['why']] ?? 'for reasons of their own';
    return "<li class='bad'><b>" . e($e['name']) . '</b> talks to ' . e($e['for_name']) . ", {$why}. " . ($e['told'] === 0 ? 'Nothing told yet' : ($e['told'] === 1 ? 'Told them one thing' : "Told them {$e['told']} things")) . ", and the risk is {$e['risk']} in a hundred.</li>";
}

/* ---- the lines ---- */

/** Two of them and what is between them. $of: seen from one of them, or 0. */
function uw_room_tie(array $t, bool $war, int $of = 0): string
{
    $kind = $war ? 'foe' : ($t['turn'] > 0 ? 'turn' : $t['kind']);
    $says = $war ? 'At war.' : ['friend' => $t['paper'] ? ($t['quiet'] ? 'Friends by a treaty that nobody knows of.' : 'Friends by treaty.') : 'Friends, on a handshake.', 'foe' => 'Not speaking.', 'truce' => 'A truce until ' . date('l j F', $t['until']) . '.', 'cold' => 'Nothing much.'][$t['kind']];
    $names = $of > 0 ? ($t['a'] === $of ? uw_room_link($t['b'], $t['b_name']) : uw_room_link($t['a'], $t['a_name'])) : uw_room_link($t['a'], $t['a_name']) . ' <i>and</i> ' . uw_room_link($t['b'], $t['b_name']);
    $turn = $t['turn'] > 0 ? "<b class='bad'>" . e($t['turn'] === $t['a'] ? $t['a_name'] : $t['b_name']) . ' will go back on it, ' . e(harrow_room_when($t['turn_at'])) . '.</b> ' : '';
    return "<li class='{$kind}'><b>{$names}</b><p>{$turn}{$says} The trust is " . ($t['trust'] < 0 ? 'minus ' . -$t['trust'] : $t['trust']) . '.' . ($t['why'] !== '' ? ' Last: ' . e(rtrim($t['why'], '.')) . '.' : '') . '</p></li>';
}

function uw_room_ties(array $on): string
{
    [$all, $wars] = [uw_ties_shown(true), uw_room_wars()];
    $by = ['turn' => '', 'foe' => '', 'friend' => '', 'truce' => ''];
    $n = array_fill_keys(array_keys($by), 0);
    foreach ($all as $t) {
        $war = isset($wars["{$t['a']}-{$t['b']}"]);
        $k = $t['turn'] > 0 ? 'turn' : ($war ? 'foe' : $t['kind']);
        if (isset($by[$k])) {
            $by[$k] .= uw_room_tie($t, $war);
            $n[$k]++;
        }
    }
    $o = '';
    foreach (['turn' => ['Soon', 'Nobody means to go back on anybody, as far as they have admitted to themselves.'], 'foe' => ['Not speaking', 'They are all on speaking terms. It will pass.'], 'friend' => ['Friends', 'Nobody has a friend.'], 'truce' => ['Truces', 'Nobody has signed anything that still holds.']] as $k => [$head, $none]) {
        $o .= "<section><h4>{$head}" . ($n[$k] > 0 ? " <small>{$n[$k]}</small>" : '') . '</h4>' . ($by[$k] !== '' ? "<ul class='ux-ties'>{$by[$k]}</ul>" : "<p>{$none}</p>") . '</section>';
    }
    $g = uw_room_gangs();
    $pairs = array_filter($all, fn (array $t): bool => $t['kind'] === 'friend' && $t['turn'] === 0);
    if (count($g) > 1) {
        $two = uw_room_select('One', 'gang', $g) . uw_room_select('The other', 'other', $g, (string)array_keys($g)[1]);
        $o .= "<section><h4>Between two of them</h4><div class='ux-acts'>" . uw_room_act('Make peace', uw_room_peace(), $on, ['do' => 'peace'], 'Have them shake hands', $two . uw_room_days())
            . uw_room_act('Set them against each other', uw_room_apart(), $on, ['do' => 'apart'], 'Repeat it', $two = uw_room_select('One', 'gang', $g) . uw_room_select('The other', 'other', $g, (string)array_keys($g)[1]))
            . ($pairs ? "<p class='ux-hint'>To have one go back on a friend, open the gang that is to do it.</p>" : '') . '</div></section>';
    }

    // the table
    $o .= "<section id='table'><h4>The table</h4>";
    $t = uw_table_shown(uw_table());
    if ($t !== null) {
        $o .= '<p>' . e($t['who']) . ' has asked them to ' . e($t['place']) . ' in ' . e($t['city']) . ".</p><ol class='ux-stages'>" . implode('', array_map(fn (array $x): string => "<li class='{$x[1]}'>" . e($x[0]) . '</li>', $t['stages'])) . '</ol>'
            . uw_room_chairs($t) . ($t['lines'] ? uw_room_lines(array_reverse($t['lines'])) : '')
            . "<div class='ux-acts'>" . uw_room_act('Clear the table', 'The chairs are put back and nothing is signed. Whoever was at war still is. The city reads that it came to nothing.', $on, ['do' => 'clear'], 'Clear it') . '</div>';
    } else {
        $o .= "<p>There is no table laid.</p><div class='ux-acts'>" . uw_room_act('Have them sent for', 'Somebody old enough to be listened to asks whoever is quarrelling to sit down, ' . MCC_UW_SEATS . ' of them at most. Each of them makes up its own mind whether to come, and what to sign. It takes a day or two, and the city reads all of it. If nobody has a quarrel worth a table you are told so.', $on, ['do' => 'table'], 'Lay the table', uw_room_select('In which city', 'city', [0 => 'Wherever the worst of it is'] + city_names())) . '</div>';
    }
    $past = array_map(uw_table_shown(...), uw_tables_past(4));
    if ($past) {
        $o .= '<h5>The last ones</h5>' . implode('', array_map(fn (array $t): string => "<details class='ux-more'><summary>" . e($t['who']) . ' in ' . e($t['city']) . ', ' . date('j F', $t['ended']) . '</summary>' . uw_room_chairs($t) . ($t['terms'] ? "<ul class='ux-plain'>" . implode('', array_map(fn (string $x): string => '<li>' . e($x) . '</li>', $t['terms'])) . '</ul>' : '') . ($t['lines'] ? uw_room_lines(array_reverse($t['lines'])) : '') . '</details>', $past));
    }
    $o .= '</section><section><h4>The cities</h4>';
    $rows = '';
    $holds = uw_holds();
    foreach (array_intersect_key(city_names(), $holds) as $c => $name) {
        $h = $holds[$c];
        $rows .= '<li><b>' . e($name) . '</b><p>' . (($h['ruled'] ? "<b class='good'>All of it is " . e($h['name']) . "'s, " . uw_room_since($h['since']) . '.</b> ' : '') . uw_room_link($h['gang'], $h['name']) . " have {$h['share']}% of the influence"
            . ($h['covers_all'] > 0 ? ' and ' . ($h['covers'] === 0 ? 'none' : $h['covers']) . " of the {$h['covers_all']} shops that pay" : '') . '.' . ($h['second'] > 0 ? ' Next: ' . uw_room_link($h['second'], $h['second_name']) . " with {$h['second_share']}%." : '')) . "</p><i class='ux-share'><s style='width:{$h['share']}%'></s><u style='width:{$h['second_share']}%'></u></i></li>";
    }
    $none = array_values(array_diff_key(city_names(), $holds));
    return $o . ($rows !== '' ? "<ul class='ux-cities'>{$rows}</ul>" : '') . ($none ? "<p class='ux-none'>Nobody's, and it shows: " . e(harrow_room_and($none)) . '.</p>' : '') . '</section>';
}

function uw_room_chairs(array $t): string
{
    return "<ul class='ux-chairs'>" . implode('', array_map(fn (array $s): string => "<li class='{$s['said']}'><b>" . uw_room_link($s['gang'], $s['name']) . '</b> ' . e($s['word']) . ($s['why'] !== '' ? ': ' . e(rtrim($s['why'], '.')) : '') . '.</li>', $t['in'])) . '</ul>';
}

/* ---- the law ---- */

function uw_room_case(array $c, bool $named = false): string
{
    $x = uw_case_shown($c, true);
    $cop = $x['bent'] ? " <b class='bad'>They take envelopes from the people in it.</b>" : '';
    $o = "<article class='ux-case'><p class='tab'>" . e($x['name']) . '</p>' . ($named ? '<h5>' . uw_room_link($c['gang'], $x['gang_name']) . '</h5>' : '') . '<p><b>' . e(MCC_UW_ROOM_STAGES[$x['at']] ?? $x['at']) . '.</b> ' . e($x['officer']) . " has it.{$cop}" . ($x['next'] > time() ? ' The next look at it is ' . e(harrow_room_when($x['next'])) . '.' : '') . '</p>'
        . uw_room_bar('of a hundred is what they could prove', $x['evidence'], 'ink') . ($x['why'] !== '' ? '<p>How it began: ' . e(rtrim($x['why'], '.')) . '.</p>' : '');
    if ($x['at'] === 'trial' || $x['charges']) {
        $o .= '<p>' . ($x['charges'] ? 'Charged with ' . e(harrow_room_and(array_values(array_map(strval(...), $x['charges'])))) . '. ' : '') . ($x['days'] > 0 ? "Day {$x['day']} of {$x['days']}. " : '') . ($x['jury'] ? 'The jury: ' . e(harrow_room_and($x['jury'])) . '. ' : '') . ($x['paid'] ? "<b class='bad'>Paid for: " . e(harrow_room_and($x['paid'])) . '.</b>' : '') . '</p>';
    }
    if ($x['pieces']) {
        $o .= '<details class="ux-more"><summary>What is in it (' . count($x['pieces']) . ')</summary><ul class="ux-pieces">' . implode('', array_map(fn (array $p): string => '<li' . ($p[4] ? " class='gone'" : '') . '><b>' . ($p[4] ? 'lost' : $p[3]) . '</b><span>' . e(ucfirst(rtrim($p[2], '.'))) . '. <small>' . e(harrow_room_when($p[0])) . '</small></span></li>', array_reverse($x['pieces']))) . '</ul></details>';
    }
    $old = array_merge($x['history'], $x['secrets']);
    usort($old, fn (array $a, array $b): int => $b[0] <=> $a[0]);
    return $o . ($old ? '<details class="ux-more"><summary>What has happened</summary>' . uw_room_lines(array_slice($old, 0, 14)) . '</details>' : '') . '</article>';
}

function uw_room_law(array $on): string
{
    $cases = uw_cases();
    $o = '<section><h4>The files</h4>' . ($cases ? "<div class='ux-files'>" . implode('', array_map(fn (array $c): string => uw_room_case($c, true), $cases)) . "</div><p class='ux-hint'>To raid them, warn them or drop it, open the gang.</p>" : '<p>There is no file open on anybody. The bureau is catching up with its filing.</p>');
    $g = array_diff_key(uw_room_gangs(), $cases);
    $o .= $g ? "<div class='ux-acts'>" . uw_room_act('Have somebody ring about a gang', 'The bureau opens a file on them with that in it, and the city reads that there is one. It is not much of a file yet: they have to find the rest themselves.', $on, ['do' => 'tip'], 'Have it rung', uw_room_select('About whom', 'gang', $g)) . '</div>' : '';
    $o .= '</section><section><h4>The bureau</h4>';
    $cops = uw_cops();
    if (!$cops) {
        $o .= '<p>Nobody has been hired yet. There is a desk, and a plant.</p>';
    }
    $pay = [];
    foreach (uw_gangs() as $id => $x) {
        ($sum = uw_bureau_price($x)) > 0 && $pay["bend:{$id}"] = $x['name'] . ', ' . money_formatter($sum);
    }
    $rows = '';
    foreach ($cops as $id => $c) {
        $x = uw_cop_shown($c, true);
        $can = ($c['rank'] < 5 ? ['up' => 'Up a rank'] : []) + ($c['rank'] > 1 ? ['down' => 'Down a rank'] : []) + ($c['bent'] > 0 ? ['straight' => 'Straight again: hands in ' . money_formatter($c['purse'])] : []) + ['out' => 'Retired, with a clock'] + ($c['bent'] > 0 ? [] : ['On the payroll of' => $pay]);
        $rows .= "<li class='" . ($c['bent'] > 0 ? 'bent' : '') . "'><b>" . e($x['title']) . '</b><p>' . e(city_name($x['city'])) . ". Won {$x['won']}, lost {$x['lost']}. Skill {$x['skill']}, nerve {$x['nerve']}, {$x['looks']}." . ($x['sus'] >= 20 ? ' ' . ($x['sus'] >= 60 ? 'The others count their biscuits.' : 'Somebody has begun to wonder.') : '') . ($x['asked'] !== null ? ' There is an inquiry.' : '') . '</p>'
            . ($c['bent'] > 0 ? "<p class='bad'><b>Paid by " . uw_room_link($c['bent'], uw_name($c['bent'])) . '.</b> ' . money_formatter($c['purse']) . ' so far.</p>' : '')
            . uw_room_act('Do something about them', 'The city reads of somebody going up or going home, as news from the bureau. It hears nothing of the rest. There is only one chief: whoever becomes it sends the old one down. A payroll begins with an envelope out of the kitty of that gang, and whoever goes straight hands the money in to the city.', $on, ['do' => 'cop', 'who' => $id], 'Do it', uw_room_select('What becomes of them', 'to', $can)) . '</li>';
    }
    $o .= "<ul class='ux-cops'>{$rows}</ul></section><section><h4>The cells</h4><ul class='ux-cities'>";
    foreach (uw_wings() as $w) {
        $o .= '<li><b>' . e(ucfirst($w['name'])) . '</b><p>' . ($w['boss'] > 0 ? e($w['boss_name']) . ' runs it' . ($w['gang'] > 0 ? ', for ' . uw_room_link($w['gang'], $w['gang_name']) : '') . ", with a hold of {$w['hold']} in a hundred" : 'Nobody runs it') . '. ' . ($w['heads'] === 1 ? 'One resident is' : "{$w['heads']} residents are") . ' on it.</p></li>';
    }
    return $o . '</ul></section>';
}

/* ---- the book ---- */

/** Rows of the book, under the day they are of: which the city has read, and which only you. */
function uw_room_entries(array $rows): string
{
    [$o, $day] = ['', ''];
    foreach ($rows as $r) {
        $on = date('l j F', (int)$r['at']);
        [$k, $tag] = $r['kind'] === 'hand' ? ['hand', 'your hand'] : ((int)$r['open'] > 0 ? ['told', 'the city read this'] : ['', '']);
        $o .= ($on === $day ? '' : ($day === '' ? '' : '</ul>') . "<h5>{$on}</h5><ul class='ux-book'>") . "<li class='{$k}'><time>" . date('H:i', (int)$r['at']) . '</time> ' . e((string)$r['line']) . ($tag !== '' ? " <small>{$tag}</small>" : '') . '</li>';
        $day = $on;
    }
    return $o === '' ? '' : $o . '</ul>';
}

function uw_room_pages(int $gang, string $group, int $before): string
{
    $rows = uw_room_book($gang, $group, $before, MCC_UW_ROOM_LINES[0] + 1);
    $more = count($rows) > MCC_UW_ROOM_LINES[0];
    $rows = array_slice($rows, 0, MCC_UW_ROOM_LINES[0]);
    $who = uw_room_gangs();
    if ($gang > 0 && !isset($who[$gang])) {
        $who[$gang] = uw_name($gang);
    }
    $q = http_build_query(array_filter(['at' => 'book', 'g' => $gang, 'kind' => $group]));
    return "<section><h4>The book</h4><form class='ux-find' action='staff_under.php' method='get'><input type='hidden' name='at' value='book' />" . uw_room_select('Who', 'g', [0 => 'All of them'] + $who, (string)$gang) . uw_room_select('What about', 'kind', ['' => 'Everything'] + array_map(fn (array $k): string => $k[0], MCC_UW_ROOM_KINDS), $group) . "<button class='btn'>Look it up</button></form>"
        . ($rows ? uw_room_entries($rows) : '<p>There is nothing about that in the book.</p>')
        . ($more ? "<p class='ux-next'><a class='btn ghost' href='staff_under.php?" . e($q . '&before=' . (int)end($rows)['id']) . "'>Older</a></p>" : '') . '</section>';
}
