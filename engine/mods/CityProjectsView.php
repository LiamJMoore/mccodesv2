<?php
declare(strict_types=1);

/**
 * LMCodes: what city projects look like on cityhall.php: the city as it has been built, drawn; what is going up and what is open; and the list the Don signs from. CityProjects.php has the rules.
 */

/** One of them, standing on y = 0 with its middle at x = 0, about 130 wide. $on: open, or still a frame with a crane. */
function city_project_art(string $kind, bool $on, Closure $r): string
{
    $lit = fn (int $x, int $y, int $w = 7, int $h = 10): string => "<path d='M{$x} {$y}h{$w}v{$h}h-{$w}z' fill='" . ($on && $r(0, 3) > 0 ? '#F2CF6B' : '#22232B') . "'/>";
    $o = '';
    switch ($kind) {
        case 'estate':
            foreach ([-54, -18, 18] as $i => $x) {
                $o .= "<path d='M{$x} 0v-34l18 -16l18 16V0z' fill='" . ['#7D5B45', '#8A7358', '#6B5A63'][$i] . "'/><path d='M" . ($x - 3) . " -33l21 -19l21 19z' fill='#3A2F2C'/>" . $lit($x + 6, -30) . $lit($x + 23, -30) . "<path d='M" . ($x + 14) . " 0v-16h9V0z' fill='#2A211D'/>";
            }
            break;
        case 'ward':
            $o = "<path d='M-56 0v-62H56V0z' fill='#8E9594'/><path d='M-22 0v-84h44V0z' fill='#A7AEAB'/><path d='M-5 -76h10v8h8v10h-8v8h-10v-8h-8v-10h8z' fill='#C4453C'/>";
            foreach ([-48, -34, 28, 42] as $x) {
                $o .= $lit($x, -52) . $lit($x, -32);
            }
            $o .= "<path d='M-9 0v-22h18V0z' fill='#F2CF6B'/>";
            break;
        case 'police':
            $o = "<path d='M-48 0v-76h96V0z' fill='#4E5A6E'/><path d='M-54 -76h108v7H-54z' fill='#333C4B'/>";
            foreach ([-40, -23, 16, 33] as $x) {
                $o .= $lit($x, -62) . $lit($x, -42) . $lit($x, -22);
            }
            $o .= "<path d='M-9 0v-26h18V0z' fill='#1B1F27'/><circle cx='-15' cy='-26' r='4.500' fill='#6FB1E8'/><circle cx='15' cy='-26' r='4.500' fill='#6FB1E8'/>";
            break;
        case 'academy':
            $o = "<path d='M-56 0v-44H56V0z' fill='#9A7F63'/><path d='M-62 -44L0 -76L62 -44z' fill='#B5987A'/><circle cx='0' cy='-56' r='7' fill='#F3E7C4'/>";
            foreach ([-46, -26, -6, 14, 34] as $x) {
                $o .= "<path d='M{$x} 0v-40h8V0z' fill='#CDB596'/>";
            }
            break;
        case 'stadium':
            $o = "<path d='M-64 0q-6 -52 64 -52t64 52z' fill='#6D5148'/><path d='M-54 -30q54 -28 108 0' fill='none' stroke='#D9A93A' stroke-width='4'/>";
            foreach ([-46, -26, -6, 14, 34] as $x) {
                $o .= "<path d='M{$x} 0v-14q6 -8 12 0V0z' fill='" . ($on ? '#F2CF6B' : '#22232B') . "'/>";
            }
            $o .= "<path d='M-58 -20v-66M58 -20v-66' stroke='#24252D' stroke-width='3'/><path d='M-66 -92h16v9h-16zM50 -92h16v9H50z' fill='" . ($on ? '#FFF0C2' : '#24252D') . "'/>";
            break;
        case 'exchange':
            $o = "<path d='M-50 0v-58H50V0z' fill='#7E8582'/><path d='M-34 -58q34 -44 68 0z' fill='#5F8F82'/><path d='M0 -80v-14' stroke='#D9A93A' stroke-width='3'/><circle cx='0' cy='-44' r='9' fill='#F3E7C4'/><path d='M0 -44v-6M0 -44h5' stroke='#24252D' stroke-width='2'/>";
            foreach ([-42, -26, 18, 34] as $x) {
                $o .= $lit($x, -48, 9, 16) . $lit($x, -22, 9, 14);
            }
            $o .= "<path d='M-10 0v-26h20V0z' fill='#2A2C33'/>";
            break;
        case 'wall':
            $o = "<path d='M-70 0v-46h140V0z' fill='#6A665E'/>";
            for ($x = -70; $x < 70; $x += 20) {
                $o .= "<path d='M{$x} -46v-9h11v9z' fill='#6A665E'/>";
            }
            $o .= "<path d='M-26 0v-74h12v-8h8v8h12v-8h8v8h12V0z' fill='#7D786E'/><path d='M-12 0v-26q12 -16 24 0V0z' fill='#1C1A18'/><path d='M-12 -10h24M-12 -20h24M-4 0v-32M4 0v-32' stroke='#7A5C22' stroke-width='2'/>";
            break;
        case 'militia':
            $o = "<path d='M-60 0v-28h52V0z' fill='#5B6148'/><path d='M-64 -28l30 -18l30 18z' fill='#3E4332'/>" . $lit(-50, -20) . $lit(-28, -20) . "<path d='M4 0v-88' stroke='#8E8571' stroke-width='3'/><path d='M5 -88q14 -7 28 0t24 0v20q-12 6 -24 0t-28 0z' fill='#C4453C'/>";
            foreach ([18, 32, 46, 60] as $x) {
                $o .= "<path d='M" . ($x - 4) . " 0v-18q4 -5 8 0V0z' fill='#22251B'/><circle cx='{$x}' cy='-24' r='4.500' fill='#B98F6E'/><path d='M" . ($x + 6) . " 0v-40' stroke='#8E8571' stroke-width='1.500'/>";
            }
            break;
        case 'carnival':
            $o = "<path d='M-58 0l16 -56l16 56z' fill='#C4453C'/><path d='M-47 0l5 -56l5 56z' fill='#F3E7C4'/><circle cx='24' cy='-46' r='34' fill='none' stroke='#D9A93A' stroke-width='4'/><path d='M24 -46L4 0M24 -46L44 0M-10 -46h68M24 -80v68M0 -70l48 48M48 -70L0 -22' stroke='#8E8571' stroke-width='2'/>";
            foreach ([[-10, -46], [58, -46], [24, -80], [24, -12], [0, -70], [48, -22], [48, -70], [0, -22]] as [$x, $y]) {
                $o .= "<circle cx='{$x}' cy='{$y}' r='5' fill='" . ['#F2CF6B', '#6FB58A', '#D25C5C', '#6FB1E8'][abs($x + $y) % 4] . "'/>";
            }
            break;
        case 'bread':
            $o = "<path d='M-36 0v-46h72V0z' fill='#8A6B4A'/><path d='M-42 -46h84l-8 -14h-68z' fill='#5B4330'/><path d='M-36 -40h72v9q-6 7 -12 0q-6 7 -12 0q-6 7 -12 0q-6 7 -12 0q-6 7 -12 0q-6 7 -12 0z' fill='#E6DAB9'/><path d='M-28 -8v-17h30v17z' fill='#F2CF6B'/><path d='M-24 -10q5 -9 11 0zM-10 -10q5 -9 10 0z' fill='#9A5F2B'/><path d='M12 0v-26h14V0z' fill='#2A211D'/>";
            break;
        case 'statue':
            $o = "<path d='M-22 0v-26h44V0z' fill='#8E8571'/><path d='M-26 -26h52v-5h-52z' fill='#A79D86'/><g fill='#9C6B34'><path d='M-20 -31v-16h4v16zM12 -31v-16h4v16zM-4 -31v-14h4v14z'/><path d='M-22 -44q0 -12 14 -12h16l8 -16l12 6l-5 5l-3 18q-4 6 -10 6h-26q-6 0 -6 -7z'/><path d='M-8 -54v-20q6 -7 12 0l1 20z'/><circle cx='-2' cy='-82' r='6'/><path d='M4 -70l14 -14l3 3l-15 17z'/></g>";
            break;
    }
    if (!$on) {
        $o = "<g opacity='.38'>{$o}</g><path d='M-60 0v-70M-20 0v-70M20 0v-70M60 0v-70M-66 -24h132M-66 -48h132M-66 -70h132' stroke='#8A6B3A' stroke-width='2.500' fill='none'/><path d='M46 0v-122M-26 -112h96M46 -122l-60 10M46 -122l22 10M-12 -112v30' stroke='#D9A93A' stroke-width='3' fill='none'/><path d='M-19 -82h14v9h-14z' fill='#C4453C'/>";
    }
    return $o;
}

/** Everything a city has built this way, in a row under a night sky. $rows: from city_projects_rows(). */
function city_projects_picture(array $rows, int $city, string $name): string
{
    $show = array_slice(array_values(array_filter($rows, fn (array $p): bool => !isset(MCC_CITY_PROJECTS[$p['kind']]['doors']))), 0, 12);
    if (!$show) {
        return '';
    }
    $r = art_random($city * 53 + 7);
    $w = max(620, count($show) * 158 + 40);
    $o = "<div class='pj-art' tabindex='0' role='region' aria-label='What " . e($name) . " has built'><svg style='min-width:" . count($show) * 115 . "px' viewBox='0 0 {$w} 190' aria-hidden='true'><path d='M0 0h{$w}v190H0z' fill='#15161C'/>";
    for ($x = -20; $x < $w; $x += $r(34, 60)) {
        $h = $r(26, 74);
        $o .= "<path d='M{$x} 164v-{$h}h" . $r(26, 52) . "v{$h}z' fill='#1E2029'/>";
    }
    foreach ($show as $i => $p) {
        $o .= "<g transform='translate(" . (int)round(($i + 0.5) * $w / count($show)) . " 164)'>" . city_project_art($p['kind'], $p['on'], $r) . '</g>';
    }
    return $o . "<path d='M0 164h{$w}v26H0z' fill='#0E0E11'/></svg></div>";
}

/** What is on in a city, for the page: open, going up, or paid out in the last week, the newest first, statues for good. One query, and city_project_bar() has its answers from it too. */
function city_projects_rows(int $city, int $now): array
{
    global $db;
    $out = $last = [];
    foreach ($db->all('SELECT `p`.*, `u`.`username` FROM `v4_city_projects` AS `p` LEFT JOIN `users` AS `u` ON `u`.`userid` = `p`.`who` WHERE `p`.`city` = ? AND (`p`.`until` = 0 OR `p`.`until` > ?) ORDER BY `p`.`opens` > ? DESC, `p`.`id` DESC LIMIT 200',
        [$city, $now - 14 * 86400, $now]) as $p) {
        $kind = (string)$p['kind'];
        if (!isset(MCC_CITY_PROJECTS[$kind])) {
            continue;
        }
        $n = array_map(intval(...), array_intersect_key($p, array_flip(['cost', 'left', 'each', 'heads', 'homes', 'at', 'opens', 'until'])));
        foreach (['at', 'opens', 'until'] as $k) {
            $last[$kind][$k] = max($last[$kind][$k] ?? 0, $n[$k]);
        }
        $over = $n['until'] > 0 ? $n['until'] <= $now : isset(MCC_CITY_PROJECTS[$kind]['doors']) && $n['at'] < $now - 7 * 86400;
        if (!$over && count($out) < 20) {
            $out[] = ['kind' => $kind, 'on' => $n['opens'] <= $now, 'name' => (string)($p['username'] ?? 'Somebody'), 'who' => (int)$p['who']] + $n;
        }
    }
    $GLOBALS['mcc_city_page'][$city] = $last;
    return $out;
}

/** What one is good for, in words. */
function city_project_does(array $p): string
{
    $say = array_map(fn (array $f): string => $f[1], hall_effects($p['does'] ?? []));
    isset($p['trade']) && $say[] = 'trade picks up';
    isset($p['price']) && $say[] = "cheaper {$p['price'][0]}";
    isset($p['says']) && $say[] = lcfirst($p['says']);
    return ucfirst(implode(', ', $say)) . '.' . ($p['lasts'] > 0 && !isset($p['war']) ? ' For ' . city_span($p['lasts'] * 3600) . '.' : '');
}

/** The section of cityhall.php. $c: the city in hall_state(). $form: the page's own. */
function city_projects_html(array $c, int $city, bool $is_don, Closure $form, int $userid, bool $staff, int $now): string
{
    global $db;
    $rows = city_projects_rows($city, $now);
    $o = "<section class='projects' id='projects'><h4>City projects</h4>" . city_projects_picture($rows, $city, $c['name']);
    if ($rows) {
        $o .= "<ul class='pj-on'>";
        foreach ($rows as $p) {
            $def = MCC_CITY_PROJECTS[$p['kind']];
            $done = $p['on'] ? 100 : (int)round(100 * ($now - $p['at']) / max(1, $p['opens'] - $p['at']));
            $by = $p['who'] > 0 ? "<a href='viewuser.php?u={$p['who']}'>" . e($p['name']) . '</a>' : e($p['name']);
            $o .= '<li' . ($p['on'] ? '' : " class='up'") . '><b>' . ($p['kind'] === 'statue' ? 'A statue of ' . $by : e($def['name'])) . '</b><small>' . ($p['kind'] === 'statue' ? '' : "{$by}, ") . money_formatter($p['cost'])
                . ($p['each'] > 0 ? ', ' . money_formatter($p['each']) . ' each for ' . number_format($p['heads']) : '') . ($p['homes'] > 0 ? ', ' . number_format($p['homes']) . ' homes' : '') . '</small><em>'
                . (!$p['on'] ? 'Opens in ' . city_span($p['opens'] - $now) : (isset($def['doors']) ? ($p['left'] > 0 ? 'Going from door to door' : 'All of it is out') : ($p['until'] > 0 ? city_span($p['until'] - $now) . ' left' : 'There for good'))) . '</em>'
                . ($p['on'] ? '' : "<span class='bar' role='img' aria-label='{$done}% built'><i style='--v:{$done}%'></i></span>") . '</li>';
        }
        $o .= '</ul>';
    }
    $list = '';
    foreach (MCC_CITY_PROJECTS as $k => $p) {
        $bar = !$is_don ? '' : (city_project_bar($city, $k, $now) ?? '');
        $rich = $c['fund'] >= $p['cost'];
        $list .= '<li><div><b>' . e($p['name']) . '</b><p>' . e($p['line']) . ' <em>' . e(city_project_does($p)) . '</em>' . ($p['build'] > 0 ? ' Takes ' . city_span($p['build'] * 3600) . '.' : '') . ($bar !== '' ? "<small>{$bar}</small>" : '') . "</p></div><div class='act'>"
            . ($is_don ? $form('project', "<button class='" . ($rich && $bar === '' ? '' : 'ghost') . "'" . ($rich && $bar === '' ? '' : ' disabled') . ' aria-label="Sign for ' . e(lcfirst($p['name'])) . '">' . money_formatter($p['cost']) . '</button>', ['kind' => $k]) : '<span>' . money_formatter($p['cost']) . '</span>') . '</div></li>';
    }
    $words = ($is_don ? 'The fund holds ' . money_formatter($c['fund']) . '. ' : '') . 'What is built is paid to companies and residents of the city while it goes up. Three can be building at once.';
    $o .= $is_don ? "<div class='works'><p class='quiet'>{$words}</p><ul>{$list}</ul></div>"
        : ($rows ? '' : "<p class='quiet'>Nothing yet. " . ($c['fund'] >= 500000 ? 'The money is there: it is for the Don to say.' : 'The fund would have to be a good deal fuller.') . '</p>') . "<details class='policies'><summary>What a Don can sign for</summary><p>{$words}</p><div class='works'><ul>{$list}</ul></div></details>";
    // a hand in the till: only for those who may
    if ($is_don && $c['fund'] >= MCC_BENT_FUND && in_array($userid, cast_ids(), true)) {
        $bar = city_bent_bar($userid, $city, $now);
        $row = '';
        foreach (MCC_BENT_SIZES as $k => [$name, , $odds]) {
            $row .= "<button class='ghost' name='size' value='{$k}'" . ($bar === null ? '' : ' disabled') . '>' . e($name) . ', ' . money_formatter(city_bent_sum($k, $c['fund'])) . '</button>';
        }
        $o .= "<div class='desk'><h4>The key is in your pocket</h4>" . $form('bent', "<div class='row'>{$row}</div><small>" . ($bar ?? 'Into your own pocket. Somebody may do the sum again within a day or so, the likelier the more it is: then you are out, and what you have left of it goes back.') . '</small>') . '</div>';
    }
    if ($staff) {
        $bent = $db->all('SELECT `b`.*, `u`.`username` FROM `v4_city_bent` AS `b` LEFT JOIN `users` AS `u` ON `u`.`userid` = `b`.`who` WHERE `b`.`city` = ? AND `b`.`at` > ? ORDER BY `b`.`id` DESC LIMIT 4', [$city, $now - 14 * 86400]);
        if ($bent) {
            $o .= "<p class='pj-bent'><b>Only you can read this.</b> " . implode(' ', array_map(fn (array $b): string => e((string)($b['username'] ?? 'Somebody')) . ' took ' . money_formatter((int)$b['amount']) . ' on ' . date('j F', (int)$b['at']) . ': '
                . [0 => 'nobody knows yet, and it is ' . (int)$b['odds'] . ' in 100 that they will.', 1 => 'they got away with it.', 2 => 'they were caught.'][(int)$b['state']], $bent)) . '</p>';
        }
    }
    return $o . '</section>';
}
