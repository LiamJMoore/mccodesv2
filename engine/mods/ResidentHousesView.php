<?php
declare(strict_types=1);

/**
 * LMCodes: what is shown of residents' lives and houses: "Their life so far" on a resident's profile (life_panel), and dynasties.php, the page of the great houses:
 * who is on terms with whom, drawn round a table, and a house's own page with the family tree on its wall.
 */
const MCC_GREAT_KNOWN = ['hall' => 'Known for holding office', 'gang' => 'Known for running gangs', 'firm' => 'Known for keeping shop', 'feud' => 'Known for a long memory', 'name' => 'Known, and knows it', '' => 'Known for keeping to themselves'];
const MCC_GREAT_RANKS = [90 => 'A great house', 55 => 'A house people make way for', 30 => 'A house with a good address', 0 => 'A house with its name on the door'];

/** Its place in the city, in words. */
function great_rank(int $standing): string
{
    foreach (MCC_GREAT_RANKS as $from => $words) {
        if ($standing >= $from) {
            return $words;
        }
    }
    return (string)end($words);
}

/** Lines of v4_life_lines as a dated list. $who: put the name first, for a house's record. */
function life_lines_html(array $lines, bool $who = false): string
{
    $out = '';
    foreach ($lines as $l) {
        $said = $who ? "<a href='viewuser.php?u={$l['userid']}'>" . e(resident_plain((string)$l['username'])) . '</a> ' . e((string)$l['text']) : e(ucfirst((string)$l['text']));
        $out .= "<li><time datetime='" . date('c', (int)$l['at']) . "'>" . date('j M Y', (int)$l['at']) . "</time><span>{$said}.</span></li>";
    }
    return $out === '' ? '' : "<ol class='gh-lines'>{$out}</ol>";
}

/** On a resident's profile: their family, and their life so far, out of what was written down as it happened. One query, the facts on every row of it: that page has none to spare. '' when there is nothing to tell. $came: when they arrived. */
function life_panel(int $id, int $came): string
{
    global $db;
    $rows = $db->all("SELECT `l`.*, `h`.`name` AS `hname`, `h`.`crest`, `h`.`head`, `h`.`standing`, `m`.`gender`, `s`.`username` AS `sname`, `e`.`username` AS `ename`, `p`.`username` AS `pname`, `o`.`userid` AS `of`, `ou`.`username` AS `ofname`, `x`.`id` AS `line`, `x`.`at` AS `line_at`, `x`.`text` AS `line_text`
        FROM `users` AS `m` LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `m`.`userid`
        LEFT JOIN `v4_great` AS `h` ON `h`.`id` = `l`.`house` AND `h`.`ended` = 0 LEFT JOIN `users` AS `s` ON `s`.`userid` = `l`.`spouse` LEFT JOIN `users` AS `e` ON `e`.`userid` = `l`.`heir` LEFT JOIN `users` AS `p` ON `p`.`userid` = `l`.`parent`
        LEFT JOIN `v4_lives` AS `o` ON `o`.`userid` = (SELECT MIN(`w`.`userid`) FROM `v4_lives` AS `w` WHERE `w`.`heir` = `m`.`userid`) LEFT JOIN `users` AS `ou` ON `ou`.`userid` = `o`.`userid`
        LEFT JOIN (SELECT * FROM `v4_life_lines` WHERE `userid` = ? ORDER BY `big` DESC, `at` DESC, `id` DESC LIMIT " . MCC_LIFE_SHOWN . ") AS `x` ON `x`.`userid` = `m`.`userid` WHERE `m`.`userid` = ? ORDER BY `x`.`at`, `x`.`id`", [$id, $id]);
    $l = $rows && $rows[0]['userid'] !== null ? $rows[0] : null;
    $lines = [];
    foreach ($rows as $x) {
        if ($x['line'] !== null) {
            $lines[] = ['at' => $x['line_at'], 'text' => $x['line_text']];
        }
    }
    $link = fn (int $who, ?string $name): string => "<a href='viewuser.php?u={$who}'>" . e(resident_plain((string)$name)) . '</a>';
    $facts = '';
    if ($l !== null && $l['hname'] !== null) {
        $as = (int)$l['head'] === $id ? 'Head of it' : ucfirst(great_kin_word((string)$l['kin'], (string)$l['gender'])) . ($l['pname'] !== null && $l['kin'] !== 'first' ? ' of ' . $link((int)$l['parent'], $l['pname']) : '');
        $facts .= "<div class='gh-of'><dt>Family</dt><dd>" . crest_svg((string)$l['crest'], 40) . "<span><a href='dynasties.php?h={$l['house']}'>The House of " . e((string)$l['hname']) . "</a><small>{$as}. " . great_rank((int)$l['standing']) . '.</small></span></dd></div>';
    }
    if ($l !== null && $l['sname'] !== null) {
        $facts .= '<div><dt>Married to</dt><dd>' . $link((int)$l['spouse'], $l['sname']) . '<small>Since ' . date('j F Y', (int)$l['wed']) . '</small></dd></div>';
    }
    if ($l !== null && $l['ename'] !== null) {
        $facts .= '<div><dt>To come after them</dt><dd>' . $link((int)$l['heir'], $l['ename']) . '</dd></div>';
    }
    if ($l !== null && $l['ofname'] !== null) {
        $facts .= '<div><dt>Waiting to follow</dt><dd>' . $link((int)$l['of'], $l['ofname']) . '</dd></div>';
    }
    if ($facts === '' && !$lines) {
        return '';
    }
    array_unshift($lines, ['at' => $came, 'text' => 'got off the train with one bag']);
    return "<section class='rp gh-life'><h4>Their life so far</h4>" . ($facts !== '' ? "<dl class='rp-facts'>{$facts}</dl>" : '') . life_lines_html($lines) . '</section>';
}

/* ---- the page ---- */

/** Every house there is, the greatest first, with its head. One query. */
function great_all(): array
{
    global $db;
    return array_column($db->all('SELECT `h`.*, `u`.`username`, `c`.`cityname` FROM `v4_great` AS `h` LEFT JOIN `users` AS `u` ON `u`.`userid` = `h`.`head` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `h`.`city` WHERE `h`.`ended` = 0 ORDER BY `h`.`standing` DESC, `h`.`made`, `h`.`id` LIMIT ' . MCC_GREAT_MOST), null, 'id');
}

/** The houses that have something between them, round a table: gold for kin, red for a feud. '' when nobody has. $ties: rows of v4_great_ties. */
function great_table_svg(array $all, array $ties): string
{
    $ties = array_values(array_filter($ties, fn (array $t): bool => isset($all[(int)$t['a']], $all[(int)$t['b']])));
    $in = [];
    foreach ($all as $id => $h) {                                        // the greatest dozen of those with a tie
        if (count($in) < 12 && array_filter($ties, fn (array $t): bool => (int)$t['a'] === $id || (int)$t['b'] === $id)) {
            $in[] = $id;
        }
    }
    if (count($in) < 2) {
        return '';
    }
    $at = [];
    foreach ($in as $i => $id) {
        $turn = 2 * M_PI * $i / count($in) - M_PI / 2;
        $at[$id] = [round(200 + 148 * cos($turn), 1), round(196 + 148 * sin($turn), 1)];
    }
    $lines = $people = $names = $says = '';
    foreach ($ties as $t) {
        [$a, $b] = [(int)$t['a'], (int)$t['b']];
        if (isset($at[$a], $at[$b])) {
            [$ax, $ay, $bx, $by] = [...$at[$a], ...$at[$b]];
            [$mx, $my] = [round(($ax + $bx) / 2 * 0.6 + 80, 1), round(($ay + $by) / 2 * 0.6 + 78.4, 1)];                 // each bends towards the middle of the table
            $lines .= "<path class='" . ($t['kind'] === 'feud' ? 'feud' : 'kin') . "' d='M{$ax} {$ay}Q{$mx} {$my} {$bx} {$by}'/>";
            $says .= '<li>' . e($all[$a]['name'] . ' and ' . $all[$b]['name'] . ($t['kind'] === 'feud' ? ' have a feud on' : ' are kin by marriage')) . '</li>';
        }
    }
    foreach ($at as $id => [$x, $y]) {
        $people .= "<a href='dynasties.php?h={$id}' aria-label='The House of " . e((string)$all[$id]['name']) . "'><circle cx='{$x}' cy='{$y}' r='31'/>" . str_replace("<svg class='crest'", "<svg class='crest' x='" . ($x - 20) . "' y='" . ($y - 21) . "'", crest_svg((string)$all[$id]['crest'], 40)) . '</a>';
        $names .= "<text x='{$x}' y='" . ($y + 46) . "'>" . e((string)$all[$id]['name']) . '</text>';                    // over every circle, or the next one along covers the end of a long name
    }
    return "<figure class='gh-table'><svg viewBox='0 0 400 400' role='group' aria-label='How the houses stand with one another'><circle class='wood' cx='200' cy='196' r='116'/>{$lines}{$people}<g aria-hidden='true'>{$names}</g></svg><figcaption><span class='kin'>Kin by marriage</span><span class='feud'>A feud</span></figcaption><ul class='sr'>{$says}</ul></figure>";
}

/** The list of houses. */
function great_list_html(array $all, array $ties): string
{
    $with = [];
    foreach ($ties as $t) {
        foreach ([[(int)$t['a'], (int)$t['b']], [(int)$t['b'], (int)$t['a']]] as [$me, $them]) {
            if (isset($all[$me], $all[$them])) {
                $with[$me][$t['kind']][] = "<a href='dynasties.php?h={$them}'>" . e((string)$all[$them]['name']) . '</a>';
            }
        }
    }
    $out = '';
    $n = 0;
    foreach ($all as $id => $h) {
        $n++;
        $say = fn (string $kind, string $word): string => isset($with[$id][$kind]) ? "<span class='gh-{$kind}'>{$word} " . implode(', ', $with[$id][$kind]) . '</span>' : '';
        $out .= "<li><span class='gh-n'>{$n}</span>" . crest_svg((string)$h['crest'], 54) . "<div><a class='gh-name' href='dynasties.php?h={$id}'>" . e((string)$h['name']) . "</a><p>" . MCC_GREAT_KNOWN[$h['known']] . '. ' . number_format((int)$h['size']) . ' of them, of ' . text_show($h['cityname'] ?? 'no fixed address') . '. '
            . ($h['username'] !== null ? "Head: <a href='viewuser.php?u={$h['head']}'>" . e(resident_plain((string)$h['username'])) . '</a>.' : '') . '</p>' . (isset($with[$id]) ? "<p class='gh-with'>" . $say('kin', 'Kin to') . $say('feud', 'Feud with') . '</p>' : '') . '</div><b>' . number_format((int)$h['standing']) . '<small>standing</small></b></li>';
    }
    return "<ol class='gh-list'>{$out}</ol>";
}

/**
 * The family tree. Everybody has a row: a picture in a frame, a name, and what they are to whom. A line down the left joins brothers, sisters and cousins; whoever came in
 * under somebody hangs from that one; husbands and wives share a frame's edge. Pictures of those who have gone are dark. Readable at any width, from 340 up.
 */
function great_tree_svg(array $h, array $people, array $seats): string
{
    [$left, $step, $rowh, $face] = [18, 34, 66, 46];
    $under = [0 => []];                                                  // a house may be empty until its next turn closes it
    $beside = $wed = [];
    foreach ($people as $id => $p) {
        $of = (int)$p['parent'];
        if (!isset($people[$of]) || $of === $id) {
            $under[0][] = $id;
        } elseif ($p['kin'] === 'wed') {
            $wed[$of][] = $id;
        } elseif (in_array($p['kin'], ['sibling', 'cousin'], true)) {
            $beside[$of][] = $id;
        } else {
            $under[$of][] = $id;
        }
    }
    usort($under[0], fn (int $a, int $b): int => [$b === (int)$h['founder'], $a] <=> [$a === (int)$h['founder'], $b]);
    $rows = [];                                                          // [who, how deep, 'wed' or '']
    $seen = [];
    $walk = function (int $id, int $deep, string $how = '') use (&$walk, &$rows, &$seen, $under, $beside, $wed): void {
        if (isset($seen[$id])) {
            return;
        }
        $seen[$id] = true;
        $rows[] = [$id, $deep, $how];
        foreach ($wed[$id] ?? [] as $x) {
            $walk($x, $deep, 'wed');
        }
        foreach ($under[$id] ?? [] as $x) {
            $walk($x, min(4, $deep + 1));
        }
        foreach ($beside[$id] ?? [] as $x) {
            $walk($x, $deep);
        }
    };
    foreach ($under[0] as $id) {
        $walk($id, 0);
    }
    $height = 78 + count($rows) * $rowh;
    $lines = $hang = '';
    $open = [0 => 66];                                                   // where the line at each depth has got to
    foreach ($rows as $i => [$id, $deep, $how]) {
        $p = $people[$id];
        $y = 78 + $i * $rowh;
        $x = $left + $deep * $step;
        $mid = $y + intdiv($face, 2);
        if ($how === 'wed') {
            $lines .= "<path class='t-wed' d='M" . ($x + 34) . ' ' . ($y - $rowh + $face) . 'V' . $y . 'M' . ($x + 40) . ' ' . ($y - $rowh + $face) . "V{$y}'/>";
        } else {
            $from = $open[$deep] ?? ($y - $rowh + $face);
            $lines .= "<path class='t-line' d='M{$x} {$from}V{$mid}H" . ($x + 14) . "'/>";
            $open = array_filter($open, fn (int $d): bool => $d < $deep, ARRAY_FILTER_USE_KEY) + [$deep => $mid];
        }
        $gone = (int)$p['gone'] > 0;
        $holds = array_map(fn (string $k, array $s): string => ['gang' => 'runs ', 'firm' => 'owns ', 'hall' => 'holds City Hall in '][$k] . $s[1], array_keys($seats[$id] ?? []), array_values($seats[$id] ?? []));
        $of = (int)$p['parent'];
        $is = $id === (int)$h['head'] ? 'Head of the house' . ($p['kin'] === 'first' ? ', and founder' : '') : ucfirst(great_kin_word((string)$p['kin'], (string)$p['gender'])) . (isset($people[$of]) && $of !== $id ? ' of ' . explode(' ', resident_plain((string)$people[$of]['username']))[0] : '');
        $sub = $gone ? 'hung up their coat, ' . date('M Y', (int)$p['gone']) : ($holds ? implode(', ', $holds) : 'level ' . $p['level']);
        $room = intdiv(400 - $x - 72, 7);
        $cut = fn (string $s, int $n): string => strlen($s) > $n ? rtrim(substr($s, 0, $n - 2), ' ,') . '..' : $s;
        $hang .= "<a href='viewuser.php?u={$id}'" . ($gone ? " class='gone'" : ($id === (int)$h['head'] ? " class='head'" : '')) . "><rect class='t-frame' x='" . ($x + 14) . "' y='{$y}' width='{$face}' height='{$face}'/><image href='" . art_face_url($id) . "' x='" . ($x + 18) . "' y='" . ($y + 4) . "' width='" . ($face - 8) . "' height='" . ($face - 8) . "'/>"
            . "<text class='t-name' x='" . ($x + 70) . "' y='" . ($y + 14) . "'>" . e($cut(resident_plain((string)$p['username']), $room)) . "</text><text class='t-sub' x='" . ($x + 70) . "' y='" . ($y + 30) . "'>" . e($cut($is, $room)) . "</text><text class='t-sub t-hold' x='" . ($x + 70) . "' y='" . ($y + 45) . "'>" . text_show(ucfirst(text_cut($sub, $room))) . '</text></a>';
    }
    return "<svg class='gh-tree' viewBox='0 0 400 {$height}' role='group' aria-label='" . e("The {$h['name']} family tree") . "'>" . str_replace("<svg class='crest'", "<svg class='crest' x='2' y='6'", crest_svg((string)$h['crest'], 58)) . "<text class='t-top' x='72' y='34'>" . e((string)$h['name']) . "</text><text class='t-sub' x='72' y='52'>" . e(MCC_FAMILY_MOTTOES[(int)$h['motto']] ?? '') . "</text>{$lines}{$hang}</svg>";
}

/** What a house makes of a player, from what its people do. */
function great_feels(int $sum): string
{
    return match (true) {
        $sum <= -12 => 'Your name is not said at their table. It is written down.',
        $sum <= -4 => 'They know who you are, and wish they did not.',
        $sum < 4 => 'They would have to ask who you are.',
        $sum < 12 => 'You are asked after, now and then, and kindly.',
        default => 'There is a chair here that is known as yours.',
    };
}

/** One house. $h: from great_all(). */
function great_house_html(array $h, int $me): string
{
    global $db;
    $id = (int)$h['id'];
    $people = great_people($id);
    $living = array_filter($people, fn (array $p): bool => (int)$p['gone'] === 0);
    $seats = great_seats(array_keys($living));
    $ids = array_keys($living) ?: [0];
    $sum = (int)$db->value('SELECT COALESCE(SUM(`standing`), 0) FROM `v4_resident_bonds` WHERE `userid` = ? AND `resident` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')', [$me, ...$ids], 0);
    $lines = $db->all('SELECT `l`.*, `u`.`username` FROM `v4_life_lines` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` WHERE `l`.`house` = ? AND `l`.`big` >= 3 ORDER BY `l`.`at` DESC, `l`.`id` DESC LIMIT 20', [$id]);
    $once = [];                                                          // a wedding of two of them is in both lives, and once in the family's
    foreach ($lines as $l) {
        $pair = [min((int)$l['userid'], (int)$l['other']), max((int)$l['userid'], (int)$l['other'])];
        $once[in_array($l['kind'], ['wed', 'parted', 'heir'], true) && $pair[0] > 0 ? "{$l['kind']} {$pair[0]} {$pair[1]} " . date('Y-m-d', (int)$l['at']) : (int)$l['id']] ??= $l;
    }
    $lines = array_slice(array_values($once), 0, 10);
    $ties = '';
    foreach (great_ties($id) as $t) {
        $name = fn (int $who): string => isset($people[$who]) ? e(resident_plain((string)$people[$who]['username'])) : '';
        $why = $t['kind'] === 'kin' ? 'Joined by a wedding, ' . date('j F Y', $t['began'])
            : MCC_GREAT_WHY[$t['why']][1] ?? 'Nobody will say how it began';
        $score = $t['kind'] === 'feud' ? ($t['won'] + $t['lost'] > 0 ? " Fights since: {$t['won']} won, {$t['lost']} lost." : ' No blows yet.') . ' First to be ' . MCC_GREAT_LEAD . ' ahead has it.' : ' They vote for each other\'s people, and their gangs do not start on one another.';
        $ties .= "<li class='gh-{$t['kind']}'>" . crest_svg($t['crest'], 44) . "<div><b>" . ($t['kind'] === 'kin' ? 'Kin to' : 'Feud with') . " <a href='dynasties.php?h={$t['house']}'>the House of " . e($t['name']) . "</a></b><p>{$why}" . ($name($t['mine']) !== '' && !in_array($t['why'], ['trade', 'first', 'vote'], true) ? ' (' . $name($t['mine']) . ')' : '') . ".{$score}</p></div></li>";
    }
    $founder = $people[(int)$h['founder']]['username'] ?? $db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [(int)$h['founder']], '');
    return "<p class='gh-back'><a href='dynasties.php'>All the houses</a></p><header class='gh-top'>" . crest_svg((string)$h['crest'], 92) . '<div><h3>The House of ' . e((string)$h['name']) . '</h3><p>' . e(MCC_FAMILY_MOTTOES[(int)$h['motto']] ?? '') . '</p><small>Founded ' . date('j F Y', (int)$h['made']) . ($founder !== '' ? " by <a href='viewuser.php?u={$h['founder']}'>" . e(resident_plain((string)$founder)) . '</a>' : '') . '. Residents all, played by the computer.</small></div></header>'
        . "<div class='gh-two'><div class='gh-wall'>" . great_tree_svg($h, $people, $seats) . "</div><div class='gh-side'><section><p class='gh-fig'><b>" . number_format((int)$h['standing']) . '</b><span>standing. ' . great_rank((int)$h['standing']) . '. ' . MCC_GREAT_KNOWN[$h['known']] . '.</span></p><p>' . great_feels($sum) . '</p></section>'
        . ($ties !== '' ? "<section><h4>Other houses</h4><ul class='gh-ties'>{$ties}</ul></section>" : "<section><h4>Other houses</h4><p>On speaking terms with everybody, and related to nobody. Both can change in an evening.</p></section>")
        . ($lines ? '<section><h4>What is remembered</h4>' . life_lines_html($lines, true) . '</section>' : '') . '</div></div>';
}
