<?php
declare(strict_types=1);

/**
 * LMCodes: how the underworld looks to everybody (underworld.php). Five rooms: the map, the gangs, who is with whom, the law, and what is being said.
 *
 * NOTHING IS WORKED OUT HERE, AND NOTHING IS GIVEN AWAY. What is drawn comes from the functions that say what a page may have: uw_map(), uw_ties_shown(false), uw_table_shown(), uw_case_shown(..., false), uw_cop_shown(..., false),
 * uw_rumour(), uw_wings(), and the lines of v4_uw_log that the city was told. Not here, because they are secrets: whom a plan is against and what comes next, quiet treaties, who means to go back on one, who talks, which officer
 * is paid, and that there is a warrant. The grip of a boss is a number, and the page has it in words. If you add something, take it from a function of that kind.
 *
 * A PLAYERS' GANG is on the map for its influence and its blocks, which Territory shows as well, and in a war on the page of the wars. Nothing else of it is told.
 *
 * Names of gangs and people are plain text until they are printed here: text_show() for gangs, whose players may have typed anything, and e() for the rest.
 */
const MCC_UV_ROOMS = ['map' => 'Map', 'gangs' => 'Gangs', 'sides' => 'Sides', 'law' => 'Law', 'talk' => 'Talk'];
const MCC_UV_INKS = ['#8E2F2A', '#1E6070', '#86560F', '#514394', '#2C6A3C', '#7C2F62', '#2F5C93', '#66682A', '#934B22', '#4A5E68'];       // of the gangs on the map. White is read on all of them
const MCC_UV_OURS = '#A87B12';            // and of the gang of whoever is looking
const MCC_UV_PAGE = 30;                   // lines of talk on a page
const MCC_UV_FIRST = 8;                   // gangs, or pairs of them, before the rest is folded away
/** Where cities lie on the two drawings, in the order of their numbers. A game with more of them has the others put where there is most room. */
const MCC_UV_LAND = [
    'tall' => [390, 640, [[194, 304], [66, 196], [192, 182], [196, 428], [322, 198], [66, 322], [70, 74], [72, 450], [322, 442], [324, 320], [128, 570], [266, 566], [322, 78], [196, 62]]],
    'wide' => [1000, 540, [[340, 268], [118, 280], [322, 92], [545, 262], [730, 104], [196, 440], [112, 112], [418, 440], [728, 278], [894, 300], [622, 440], [826, 446], [900, 122], [528, 90]]],
];

function uv_rooms_html(string $at): string
{
    $out = "<nav aria-label='The underworld'>";
    foreach (MCC_UV_ROOMS as $k => $name) {
        $out .= "<a href='underworld.php" . ($k === 'map' ? '' : "?at={$k}") . "'" . ($k === $at ? " class='on' aria-current='page'" : '') . ">{$name}</a>";
    }
    return $out . '</nav>';
}

/* ---- small things ---- */

function uv_gang(int $id, string $name, int $mine = 0): string
{
    return "<a href='gangs.php?action=view&amp;ID={$id}'>" . text_show($name !== '' ? $name : 'A gang') . '</a>' . ($id === $mine && $id > 0 ? " <b class='uv-you'>Your gang</b>" : '');
}

function uv_person(int $id, string $name): string
{
    return "<a href='viewuser.php?u={$id}'>" . e($name) . '</a>';
}

/** The letters on their crests, for all the gangs a room has in it. One query. */
function uv_tags(array $gangs): void
{
    global $db;
    $in = implode(', ', array_unique(array_map('intval', $gangs))) ?: '0';
    $GLOBALS['mcc_uv_tags'] = array_column($db->all("SELECT `gangID`, `gangPREF` FROM `gangs` WHERE `gangID` IN ({$in})"), 'gangPREF', 'gangID');
}

/** A crest, which may be on the page more than once: gang_crest() names its parts after the gang. $at: ' x=.. y=..' inside a drawing. */
function uv_crest(int $gang, string $name, int $size, string $at = ''): string
{
    static $n = 0;
    $n++;
    $svg = str_replace("crest{$gang}-{$size}", "uv{$gang}-{$n}", gang_crest($gang, $name, gang_plain((string)($GLOBALS['mcc_uv_tags'][$gang] ?? '')), $size, true));
    return $at === '' ? $svg : substr_replace($svg, "<svg{$at}", 0, 4);
}

/** Text: a city by its number, out of the list there is. One that has been taken off the map is not looked for. */
function uv_city(int $id): string
{
    return (string)(city_names()[$id] ?? 'a town nobody can find now');
}

/** 1 => 'one' as far as twelve. */
function uv_n(int $n): string
{
    return ['no', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve'][$n] ?? number_format($n);
}

/** "a, b and c", of pieces that are HTML already. */
function uv_and(array $bits): string
{
    $last = array_pop($bits);
    return $bits ? implode(', ', $bits) . ' and ' . $last : (string)$last;
}

function uv_day(int $at): string
{
    $on = date('Y-m-d', $at);
    return $on === date('Y-m-d') ? 'today' : ($on === date('Y-m-d', strtotime('yesterday')) ? 'yesterday' : date('j F', $at));
}

/** The first few of a list, and the rest behind a line that says how many. $items: <li>s. */
function uv_list(array $items, string $class, string $rest): string
{
    $more = array_splice($items, MCC_UV_FIRST);
    return "<ul class='{$class}'>" . implode('', $items) . '</ul>' . ($more ? '<details><summary>' . ucfirst(uv_n(count($more))) . " {$rest}</summary><ul class='{$class}'>" . implode('', $more) . '</ul></details>' : '');
}

function uv_nobody(string $title, string $line): string
{
    return "<div class='uv-none'><h4>{$title}</h4><p>{$line}</p></div>";
}

/** The wars that are on with one of the big gangs in it, as the page of the wars has them: [['a', 'a_name', 'a_score', 'b', 'b_name', 'b_score', 'ends'], ...]. One query. */
function uv_wars(): array
{
    $big = uw_gangs();
    $out = [];
    foreach ($big ? gang_all_wars() : [] as $w) {
        [$a, $b] = [(int)$w['warDECLARER'], (int)$w['warDECLARED']];
        if (isset($big[$a]) || isset($big[$b])) {
            $out[] = ['a' => $a, 'a_name' => big_name($w['declarer']), 'a_score' => (int)$w['a_score'], 'b' => $b, 'b_name' => big_name($w['defender']), 'b_score' => (int)$w['b_score'], 'ends' => (int)$w['ends']];
        }
    }
    return $out;
}

/* ---- the map ---- */

/** Places for $n cities: the ones that are laid down, and after them wherever is furthest from all the others and the sea. */
function uv_sites(string $shape, int $n): array
{
    [$w, $h, $at] = MCC_UV_LAND[$shape];
    $at = array_slice($at, 0, $n);
    while (count($at) < $n) {
        [$best, $far] = [[$w / 2, $h / 2], -1];
        for ($x = 40; $x <= $w - 40; $x += 15) {
            for ($y = 50; $y <= $h - 40; $y += 15) {
                $near = min(array_map(fn (array $p): float => ($p[0] - $x) ** 2 + ($p[1] - $y) ** 2, $at));
                $near > $far && [$best, $far] = [[$x, $y], $near];
            }
        }
        $at[] = $best;
    }
    return $at;
}

/** Whose ground ends where: for each place the corners of what is nearer to it than to any other, [[x, y, the neighbour along the side that begins here, or -1 for the sea], ...]. */
function uv_ground(array $sites, int $w, int $h): array
{
    $out = [];
    foreach ($sites as $i => [$x, $y]) {
        $poly = [[0, 0, -1], [$w, 0, -1], [$w, $h, -1], [0, $h, -1]];
        foreach ($sites as $j => [$ox, $oy]) {
            if ($j === $i) {
                continue;
            }
            [$dx, $dy, $cut] = [$ox - $x, $oy - $y, []];
            $side = fn (array $p): float => ($p[0] - ($x + $ox) / 2) * $dx + ($p[1] - ($y + $oy) / 2) * $dy;
            foreach ($poly as $k => $p) {
                $q = $poly[($k + 1) % count($poly)];
                [$a, $b] = [$side($p), $side($q)];
                $a <= 0 && $cut[] = $p;
                if (($a <= 0) !== ($b <= 0)) {
                    $t = $a / ($a - $b);
                    $cut[] = [$p[0] + $t * ($q[0] - $p[0]), $p[1] + $t * ($q[1] - $p[1]), $a <= 0 ? $j : $p[2]];
                }
            }
            $poly = $cut;
        }
        $out[$i] = $poly;
    }
    return $out;
}

/** A border between two places, as somebody walked it: the same line from either side. From $p to $q, seen from $i. */
function uv_border(array $p, array $q, int $i, int $j): array
{
    if ($j < 0) {
        return [[$p[0], $p[1]], [$q[0], $q[1]]];
    }
    [$a, $b] = $i < $j ? [$p, $q] : [$q, $p];
    $r = art_random(min($i, $j) * 97 + max($i, $j) * 7 + 5);
    $long = max(1.0, hypot($b[0] - $a[0], $b[1] - $a[1]));
    [$nx, $ny, $n] = [-($b[1] - $a[1]) / $long, ($b[0] - $a[0]) / $long, max(1, (int)round($long / 26))];
    $line = [];
    for ($k = 0; $k <= $n; $k++) {
        $off = $k === 0 || $k === $n ? 0 : $r(-5, 5);
        $line[] = [$a[0] + ($b[0] - $a[0]) * $k / $n + $nx * $off, $a[1] + ($b[1] - $a[1]) * $k / $n + $ny * $off];
    }
    return $i < $j ? $line : array_reverse($line);
}

function uv_path(array $points): string
{
    return implode('L', array_map(fn (array $p): string => round($p[0]) . ' ' . round($p[1]), $points));
}

/** The coast: a walk round the edge that is never quite straight. */
function uv_coast(int $w, int $h): string
{
    $r = art_random($w + 3 * $h);
    $points = [];
    foreach ([[0, 0, 1, 0, $w], [$w, 0, 0, 1, $h], [$w, $h, -1, 0, $w], [0, $h, 0, -1, $h]] as [$x, $y, $dx, $dy, $long]) {
        for ($at = 26; $at < $long - 20; $at += $r(20, 34)) {
            $in = $r(3, 13);
            $points[] = [$x + $dx * $at - $dy * $in, $y + $dy * $at + $dx * $in];
        }
    }
    return 'M' . uv_path($points) . 'Z';
}

/** The drawing, one shape of it. $map: uw_map(). $inks: gang => colour. */
function uv_map_svg(string $shape, array $map, array $inks, int $mine, int $city): string
{
    [$w, $h] = MCC_UV_LAND[$shape];
    ksort($map);
    $cities = array_keys($map);
    $sites = uv_sites($shape, count($cities));
    $lead = array_map(fn (int $c): array => uv_leader($map[$c]) ?? ['gang' => 0, 'share' => 0, 'name' => ''], $cities);
    $coast = uv_coast($w, $h);
    $defs = "<clipPath id='uv-{$shape}'><path d='{$coast}'/></clipPath>";
    foreach (array_unique(array_filter(array_column($lead, 'gang'))) as $g) {
        $defs .= "<pattern id='uv-{$shape}-{$g}' width='9' height='9' patternUnits='userSpaceOnUse' patternTransform='rotate(38)'><rect width='9' height='9' fill='{$inks[$g]}' fill-opacity='.62'/><rect width='4' height='9' fill='{$inks[$g]}' fill-opacity='.35'/></pattern>";
    }
    $land = $lines = $names = '';
    foreach (uv_ground($sites, $w, $h) as $i => $poly) {
        $path = [];
        foreach ($poly as $k => $p) {
            $border = uv_border($p, $poly[($k + 1) % count($poly)], $i, $p[2]);
            array_push($path, ...array_slice($border, 0, -1));
            if ($p[2] > $i) {
                $two = [$lead[$i]['gang'], $lead[$p[2]]['gang']];
                $lines .= "<path class='" . ($two[0] === $two[1] ? 'in' : 'out') . "' d='M" . uv_path($border) . "'/>";
            }
        }
        [$c, $l, [$x, $y]] = [$map[$cities[$i]], $lead[$i], $sites[$i]];
        $ruled = $c['ruled'] > 0;
        $fill = $l['gang'] === 0 ? '#1D2A24' : ($ruled ? $inks[$l['gang']] : "url(#uv-{$shape}-{$l['gang']})");
        $say = $l['gang'] === 0 ? 'nobody' : ($ruled ? 'all of it' : $l['share'] . '%');
        $label = $c['name'] . ': ' . ($l['gang'] === 0 ? 'nobody leads' : $l['name'] . ($ruled ? ' have all of it' : " lead with {$l['share']}%"));
        $small = strlen($c['name']) > 13 ? ' small' : '';
        $land .= "<a href='underworld.php?city={$cities[$i]}#city' aria-label=\"" . text_show($label) . "\"" . ($cities[$i] === $city ? " class='on'" : '') . "><path class='ground' fill='{$fill}' d='M" . uv_path($path) . "Z'/>";
        $names = $l['gang'] === 0 ? "<circle cx='{$x}' cy='" . ($y - 18) . "' r='5' class='dot'/>" : uv_crest($l['gang'], $l['name'], 32, " x='" . ($x - 16) . "' y='" . ($y - 48) . "'");
        $land .= $names . "<text class='name{$small}' x='{$x}' y='" . ($y + 9) . "'>" . e($c['name']) . "</text><text class='" . ($l['gang'] === 0 ? 'nil' : ($ruled ? 'all' : 'pc')) . ($l['gang'] === $mine && $mine > 0 ? ' us' : '') . "' x='{$x}' y='" . ($y + 34) . "'>{$say}</text></a>";
    }
    return "<svg class='uv-{$shape}' viewBox='0 0 {$w} {$h}' role='group' aria-label='Map of the cities'><defs>{$defs}</defs><path class='surf' d='{$coast}'/><g clip-path='url(#uv-{$shape})'>{$land}<g class='lines'>{$lines}</g></g><path class='coast' d='{$coast}'/></svg>";
}

/** Whoever has the most influence in a city of uw_map(), or null when nobody has any. */
function uv_leader(array $c): ?array
{
    return ($c['gangs'][0]['share'] ?? 0) > 0 ? $c['gangs'][0] : null;
}

/** A colour for each gang that is anywhere on the map: whoever leads somewhere first, so that no two leaders have the same while there are enough. */
function uv_inks(array $map, int $mine): array
{
    $has = [];
    foreach ($map as $c) {
        foreach ($c['gangs'] as $i => $g) {
            $has[$g['gang']] = ($has[$g['gang']] ?? 0) + $g['share'] + ($i === 0 ? 1000 : 0);
        }
    }
    unset($has[$mine]);
    ksort($has);
    arsort($has);
    $inks = [$mine => MCC_UV_OURS];
    foreach (array_keys($has) as $n => $g) {
        $inks[$g] = MCC_UV_INKS[$n % count(MCC_UV_INKS)];
    }
    return $inks;
}

function uv_map_html(int $mine, int $city, int $here): string
{
    $map = uw_map();
    $inks = uv_inks($map, $mine);
    uv_tags(array_keys($inks));
    $leads = array_filter(array_map(uv_leader(...), $map));
    $picked = isset($map[$city]);
    $city = $picked ? $city : (isset($leads[$here]) || !$leads ? $here : array_key_first($leads));
    $out = "<p class='uv-lede'>" . (uw_gangs() ? 'Residents have gangs, and the big ones want things. This is what everybody knows about it.' : 'Residents have gangs, when there are enough of them to fall out. There is no big one yet.') . ' None of it is ever a player&rsquo;s money.</p>' . uv_now_html($mine, $leads)
        . "<figure class='uv-map'>" . uv_map_svg('tall', $map, $inks, $mine, $picked ? $city : 0) . uv_map_svg('wide', $map, $inks, $mine, $picked ? $city : 0) . '<figcaption>' . ($leads
        ? 'The number is how much of the influence the first gang has. A city in one flat colour is theirs altogether. Tap one for more.' : 'Nobody has done anything anywhere this week, or nobody has noticed.') . '</figcaption></figure>';
    isset($map[$city]) && $out .= uv_city_html($city, $map[$city], $inks, $mine);
    return $out . uv_key_html($map, $leads, $inks, $mine) . uv_pays_html($map, $inks) . uv_lately_html();
}

/** What is on today, each a line that leads to its room. */
function uv_now_html(int $mine, array $leads): string
{
    global $db;
    $say = [];
    $ours = count(array_filter($leads, fn (array $g): bool => $g['gang'] === $mine));
    $mine > 0 && $ours > 0 && $say[] = ["underworld.php?at=map#key", 'Your gang leads in ' . ($ours === 1 ? 'one city' : uv_n($ours) . ' cities') . '.'];
    // one query for the three of them: this room has the most to ask as it is
    foreach (uw_gangs() ? $db->all("SELECT 'war' AS `what`, COUNT(*) AS `n`, '' AS `st` FROM `gangwars` AS `w` LEFT JOIN `v4_wars` AS `t` ON `t`.`id` = `w`.`warID` WHERE " . MCC_WAR_LIVE . ' AND EXISTS (SELECT 1 FROM `v4_uw_gangs` AS `g` WHERE `g`.`gang` IN (`w`.`warDECLARER`, `w`.`warDECLARED`))
        UNION ALL SELECT \'table\', `city`, `st` FROM `v4_uw_tables` WHERE `slot` = \'on\' UNION ALL SELECT \'trial\', `gang`, \'\' FROM `v4_uw_cases` WHERE `ended` = 0 AND `stage` = \'trial\'') : [] as $r) {
        $n = (int)$r['n'];
        match ($r['what']) {
            'war' => $n > 0 && $say[] = ['underworld.php?at=sides', $n === 1 ? 'There is a war on.' : ucfirst(uv_n($n)) . ' wars are on.'],
            'table' => $say[] = ['underworld.php?at=sides#table', (uw_unpack($r['st'])['who'] ?? 'Somebody') . ' has a table laid in ' . uv_city($n) . '.'],
            default => isset(uw_gangs()[$n]) && $say[] = ['underworld.php?at=law#files', uw_name($n) . ' are on trial.'],
        };
    }
    return $say ? "<ul class='uv-now'>" . implode('', array_map(fn (array $s): string => "<li><a href='{$s[0]}'>" . text_show($s[1]) . '</a></li>', array_slice($say, 0, 5))) . '</ul>' : '';
}

/** Who leads where, in words: the drawing for whoever cannot see it, and the key to it for everybody else. */
function uv_key_html(array $map, array $leads, array $inks, int $mine): string
{
    $by = [];
    foreach ($leads as $c => $g) {
        $by[$g['gang']][$c] = $g;
    }
    uasort($by, fn (array $a, array $b): int => [count($b), array_key_first($a)] <=> [count($a), array_key_first($b)]);
    $rows = [];
    foreach ($by as $g => $in) {
        $where = array_map(fn (int $c, array $x): string => "<a href='underworld.php?city={$c}#city'>" . e($map[$c]['name']) . '</a> ' . ($map[$c]['ruled'] > 0 ? '<b>all of it</b>' : "{$x['share']}%"), array_keys($in), $in);
        $rows[] = "<li style='--ink:{$inks[$g]}'>" . uv_crest($g, reset($in)['name'], 44) . '<div><b>' . uv_gang($g, reset($in)['name'], $mine) . '</b><p>' . implode(', ', $where) . (reset($in)['theirs'] ? '' : '. A gang of players') . '</p></div></li>';
    }
    return $rows ? "<section id='key'><h4>Who holds what</h4>" . uv_list($rows, 'uv-key', 'more') . '</section>' : '';
}

/** One city: who leads and by how much, all of them on one bar, and the shops that pay. */
function uv_city_html(int $city, array $c, array $inks, int $mine): string
{
    global $db;
    [$g, $two] = [uv_leader($c), $c['gangs'][1] ?? null];
    $name = e($c['name']);
    if ($g === null) {
        $say = 'Nobody has any influence here.' . ($c['gangs'] ? ' Somebody has a foot in the door, and that is all it is.' : ' You could be the first. It is quiet, and the rent is low.');
    } elseif ($c['ruled'] > 0) {
        $say = uv_gang($g['gang'], $g['name'], $mine) . " have all of {$name}. ";
        $st = uw_cities()[$city] ?? [];
        $with = array_values(array_filter(array_map(fn (int $o): string => isset(uw_gangs()[$o]) ? uv_gang($o, uw_name($o), $mine) : '', $st['with'] ?? [])));
        $say .= ($st['ruled'] ?? 0) > 0 ? 'It has been so since ' . uv_day((int)$st['ruled']) . '.' : '';
        $say .= $with ? match ($st['how'] ?? '') {
            'pay' => ' ' . uv_and($with) . (count($with) === 1 ? ' pays' : ' pay') . ' them by the week to be left alone.',
            'league' => ' ' . uv_and($with) . (count($with) === 1 ? ' wants' : ' want') . ' them out of it.',
            default => '',
        } : '';
    } else {
        $by = $g['share'] - ($two['share'] ?? 0);
        $say = uv_gang($g['gang'], $g['name'], $mine) . " lead here with {$g['share']}% of the influence" . (($two['share'] ?? 0) === 0 ? ', and nobody else is trying.' : ($by < 1 ? ', by a hair, over ' : ($by < 8 ? ', only ' : ', ') . $by . ($by === 1 ? ' point' : ' points') . ' ahead of ') . uv_gang($two['gang'], $two['name'], $mine) . '.');
    }
    $out = "<section id='city' class='uv-city'><h4>{$name}</h4><p class='uv-big'>{$say}</p>";
    $with = array_filter($c['gangs'], fn (array $x): bool => $x['share'] > 0);
    if ($with) {
        $rest = 100 - array_sum(array_column($with, 'share'));
        $out .= "<div class='uv-bar' aria-hidden='true'>" . implode('', array_map(fn (array $x): string => "<i style='--ink:{$inks[$x['gang']]};flex-grow:{$x['share']}'></i>", $with)) . ($rest > 1 ? "<i style='flex-grow:{$rest}'></i>" : '') . '</div>';
    }
    if ($c['gangs']) {
        $out .= "<ul class='uv-in'>";
        foreach ($c['gangs'] as $x) {
            $has = array_filter([$x['covers'] > 0 ? ($x['covers'] === 1 ? 'one shop pays them' : uv_n($x['covers']) . ' shops pay them') : '', $x['blocks'] > 0 ? ($x['blocks'] === 1 ? 'one block' : uv_n($x['blocks']) . ' blocks') : '']);
            $out .= "<li style='--ink:{$inks[$x['gang']]}'><b>" . ($x['share'] > 0 ? "{$x['share']}%" : '0') . '</b><span>' . uv_gang($x['gang'], $x['name'], $mine) . ($has ? '<small>' . ucfirst(implode(', ', $has)) . '</small>' : '') . '</span></li>';
        }
        $out .= '</ul>';
    }
    $shops = $c['covers_all'] === 0 ? [] : $db->all('SELECT `c`.`gang`, `f`.`id`, `f`.`name` FROM `v4_big_covers` AS `c` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `c`.`firm` WHERE `c`.`city` = ? ORDER BY `c`.`gang`, `f`.`id` LIMIT 40', [$city]);
    $names = array_column($c['gangs'], 'name', 'gang');
    $pay = [];
    foreach ($shops as $s) {
        $pay[(int)$s['gang']][] = "<li><a href='firms.php?f={$s['id']}'><i></i>" . e(resident_plain((string)$s['name'])) . '</a></li>';
    }
    if ($pay) {
        $out .= '<h5>Paying for quiet windows</h5>';
        foreach (array_intersect_key(array_replace(array_flip(array_keys($names)), $pay), $pay) as $g => $doors) {
            $out .= isset($names[$g]) ? "<div class='uv-street' style='--ink:{$inks[$g]}'><p>To " . uv_gang($g, $names[$g], $mine) . '</p><ul>' . implode('', $doors) . '</ul></div>' : '';
        }
    }
    return $out . "<p class='uv-go'><a href='turf.php?city={$city}'>Its streets, block by block</a> <a href='follow.php?city={$city}'>Where the money goes</a></p></section>";
}

/** The map of who pays whom: a line of awnings for each city. */
function uv_pays_html(array $map, array $inks): string
{
    $rows = $none = [];
    foreach ($map as $city => $c) {
        if ($c['covers_all'] === 0) {
            $none[] = e($c['name']);
            continue;
        }
        $to = array_filter($c['gangs'], fn (array $g): bool => $g['covers'] > 0);
        usort($to, fn (array $a, array $b): int => [$b['covers'], $a['gang']] <=> [$a['covers'], $b['gang']]);
        $row = $say = '';
        $left = 24;
        foreach ($to as $i => $g) {
            $row .= str_repeat("<i style='--ink:{$inks[$g['gang']]}'></i>", $n = min($left, $g['covers']));
            $left -= $n;
            $say .= $i < 3 ? ($i > 0 ? ', ' : '') . "{$g['covers']} to " . text_show($g['name']) : '';
        }
        $over = $c['covers_all'] - array_sum(array_column(array_slice($to, 0, 3), 'covers'));
        $rows[] = "<li><a href='underworld.php?city={$city}#city'><b>" . e($c['name']) . '</b><span>' . ($c['covers_all'] === 1 ? 'one shop' : uv_n($c['covers_all']) . ' shops') . "</span></a><div class='uv-awn' aria-hidden='true'>{$row}</div><p>{$say}" . ($over > 0 ? ", {$over} to others" : '') . '.</p></li>';
    }
    if (!$rows) {
        return '';
    }
    return "<section id='pays'><h4>Who pays whom</h4><p class='uv-soft'>Companies of residents pay a gang to have nothing happen to them. Each awning is a shop, in the colour of whoever it pays.</p>" . uv_list($rows, 'uv-pays', 'more cities')
        . ($none ? "<p class='uv-soft'>Nobody pays anybody in " . uv_and($none) . '. Nobody has asked, or nobody has a shop.</p>' : '') . '</section>';
}

/* ---- the gangs ---- */

const MCC_UV_CHAIR = ['Nearly out of it', 'Loose', 'Holding', 'Firm', 'Not to be moved'];

function uv_gangs_html(int $mine): string
{
    $all = uw_gangs();
    if (!$all) {
        return uv_nobody('Nobody is big enough', 'A gang of residents is counted here from ' . uv_n(MCC_UW_LEAST) . ' people. Until then it is a card game with a name.');
    }
    $plans = uw_plans();
    uv_tags(array_keys($all));
    $rows = [];
    foreach (isset($all[$mine]) ? [$mine => $all[$mine]] + $all : $all as $id => $g) {
        $band = min(4, intdiv($g['grip'], 20));
        $boss = $g['boss'] === 0 ? "<p class='uv-boss'><span>No resident has the chair just now.</span></p>"
            : "<div class='uv-boss'>" . art_face_img($g['boss'], 52) . '<p>' . uv_person($g['boss'], $g['boss_name']) . " <em class='c{$band}'>" . MCC_UV_CHAIR[$band] . '</em><span>' . e(uw_line('house', "grip_{$band}", "{$id}/{$g['boss']}", ['boss' => $g['boss_name'], 'gang' => $g['name']])) . '</span></p></div>';
        $rows[] = "<li id='g{$id}'>" . uv_crest($id, $g['name'], 60) . '<div><h5>' . uv_gang($id, $g['name'], $mine) . '</h5><p class=\'uv-soft\'>' . e(ucfirst(uv_city($g['city']))) . '. ' . number_format($g['members']) . ' people, ' . number_format($g['respect']) . " respect.</p></div>{$boss}<p class='uv-said'>"
            . (isset($plans[$id]) ? e(uw_rumour($plans[$id])) : 'Nothing is being said about them, which they will have noticed.') . '</p></li>';
    }
    return "<p class='uv-lede'>The biggest gangs of residents, whoever sits at the head of the table, and what people say they are after. What people say is worth what you paid for it.</p>" . uv_list($rows, 'uv-gangs', 'more, further down the stairs');
}

/* ---- who is with whom ---- */

/** Two gangs and what is between them. $class: war, friend, foe or truce. */
function uv_pair(array $p, string $class, string $middle, string $under, int $mine): string
{
    $side = fn (string $k): string => "<div>" . uv_crest($p[$k], $p["{$k}_name"], 40) . '<span>' . uv_gang($p[$k], $p["{$k}_name"], $mine) . '</span></div>';
    return "<li class='{$class}'>" . $side('a') . "<b>{$middle}</b>" . $side('b') . ($under !== '' ? "<p>{$under}</p>" : '') . '</li>';
}

function uv_sides_html(int $mine): string
{
    if (!uw_gangs()) {
        return uv_nobody('Nobody to fall out with', 'It takes two big gangs to have a side, and there are not two. Come back when somebody has insulted somebody.');
    }
    [$wars, $ties, $now] = [uv_wars(), ['friend' => [], 'foe' => [], 'truce' => []], time()];
    $fight = array_map(fn (array $w): string => min($w['a'], $w['b']) . '-' . max($w['a'], $w['b']), $wars);
    foreach (uw_ties_shown() as $t) {
        if ($t['kind'] === 'foe' && in_array("{$t['a']}-{$t['b']}", $fight, true)) {
            continue;                                    // it goes without saying
        }
        isset($ties[$t['kind']]) && ($t['kind'] !== 'truce' || $t['until'] > $now) && $ties[$t['kind']][] = $t;
    }
    $table = uw_table_shown(uw_table());
    $past = array_map(uw_table_shown(...), uw_tables_past(4));
    uv_tags([...array_keys(uw_gangs()), ...array_column($wars, 'a'), ...array_column($wars, 'b'), ...array_column($table['in'] ?? [], 'gang')]);
    $out = $table !== null ? uv_table_html($table, $mine) : '';
    $rows = array_map(fn (array $w): string => uv_pair($w, 'war', "{$w['a_score']}<small>to</small>{$w['b_score']}", $w['ends'] > 0 ? 'Until ' . uv_when($w['ends']) : 'Until somebody has had enough', $mine), $wars);
    $rows && $out .= '<section><h4>At war</h4>' . uv_list($rows, 'uv-pairs', 'more wars') . '</section>';
    $line = fn (string $kind): string => "<svg viewBox='0 0 80 20' aria-hidden='true'><path d='" . ['friend' => 'M2 7H78M2 13H78', 'foe' => 'M2 10L14 3L24 17L34 3L46 17L56 3L66 17L78 10', 'truce' => 'M2 10H14M22 10H34M42 10H54M62 10H78'][$kind] . "'/></svg>";
    foreach (['truce' => ['Under a truce', 'The war is off for as long as it says. Whoever breaks one is remembered for it.', 'more truces'], 'friend' => ['Friends', 'Some of them have it on paper. The others have an understanding, which is cheaper and burns as well.', 'more friendships'],
        'foe' => ['Not speaking', 'No war, or not yet. They cross the street.', 'more who are not speaking']] as $kind => [$title, $say, $rest]) {
        $rows = array_map(fn (array $t): string => uv_pair($t, $kind, $line($kind), match ($kind) {
            'truce' => 'Until ' . uv_when($t['until']),
            'friend' => ($t['paper'] ? 'On paper' : 'An understanding') . ($t['since'] > 0 ? ' since ' . uv_day($t['since']) : ''),
            default => $t['since'] > 0 ? 'Since ' . uv_day($t['since']) : '',
        }, $mine), $ties[$kind]);
        $rows && $out .= "<section><h4>{$title}</h4><p class='uv-soft'>{$say}</p>" . uv_list($rows, 'uv-pairs', $rest) . '</section>';
    }
    $out = $out !== '' ? $out : uv_nobody('Everybody is getting on', 'No wars, no friends to speak of, and nobody who is not speaking. It cannot last.');
    if ($past) {
        $how = ['held' => 'They signed', 'broke' => 'It broke up', 'empty' => 'Too few came', 'gone' => 'It was called off', 'off' => 'It was called off'];
        $out .= "<section><h4>Tables that have been cleared</h4><ul class='uv-past'>" . implode('', array_map(function (array $t) use ($how): string {
            $last = end($t['lines']);
            return '<li><b>' . ($how[$t['how']] ?? 'It is over') . '</b> <small>' . e($t['city']) . ', ' . uv_day($t['ended']) . '</small><p>' . text_show((string)($last[1] ?? '')) . '</p></li>';
        }, $past)) . '</ul></section>';
    }
    return $out;
}

/** "Tuesday, 14:00", or the date when it is further off. */
function uv_when(int $at): string
{
    return date($at < time() + 6 * 86400 ? 'l, H:i' : 'j F', $at);
}

/** The table that is laid: seen from above, with a chair for everybody who was asked, and an empty one for whoever is not coming. $t: uw_table_shown(). */
function uv_table_html(array $t, int $mine): string
{
    $n = max(1, count($t['in']));
    $seats = '';
    foreach ($t['in'] as $i => $s) {
        $turn = M_PI * (0.5 + ($i + 1) * 2 / ($n + 1));              // the elder has the foot of it, nearest whoever is looking
        [$x, $y] = [round(180 + 142 * cos($turn)), round(128 + 92 * sin($turn))];
        $gone = in_array($s['said'], ['stays', 'out', 'away'], true);
        $seats .= "<g class='" . e($s['said']) . "'><circle cx='{$x}' cy='{$y}' r='27'/>" . ($gone ? "<path d='M" . ($x - 9) . ' ' . ($y - 9) . 'L' . ($x + 9) . ' ' . ($y + 9) . 'M' . ($x + 9) . ' ' . ($y - 9) . 'L' . ($x - 9) . ' ' . ($y + 9) . "'/>" : uv_crest($s['gang'], $s['name'], 30, " x='" . ($x - 15) . "' y='" . ($y - 17) . "'")) . '</g>';
    }
    $out = "<section id='table' class='uv-table'><h4>A table is laid</h4><p class='uv-big'>" . uv_person($t['elder'], $t['who']) . ' wants them to sit down together in ' . e($t['place']) . ', ' . e($t['city']) . ".</p><svg viewBox='0 0 360 262' aria-hidden='true'><ellipse class='wood' cx='180' cy='128' rx='112' ry='66'/><ellipse class='cloth' cx='180' cy='128' rx='101' ry='56'/>"
        . "<path class='lamp' d='M180 90l26 34h-52z'/><circle class='lamp' cx='180' cy='128' r='7'/>{$seats}<g class='elder'><circle cx='180' cy='226' r='27'/><path d='M166 226h28M171 226q0-15 9-15t9 15M174 232a6 6 0 0012 0'/></g></svg><ol class='uv-steps'>";
    foreach ($t['stages'] as [$name, $is]) {
        $out .= "<li class='{$is}'" . ($is === 'now' ? " aria-current='step'" : '') . '>' . e($name) . '</li>';
    }
    $out .= "</ol><ul class='uv-seats'>";
    foreach ($t['in'] as $s) {
        $out .= "<li class='" . e($s['said']) . "'>" . uv_gang($s['gang'], $s['name'], $mine) . ' ' . e($s['word']) . '</li>';
    }
    $out .= '</ul>' . ($t['terms'] ? '<h5>The terms</h5><ul class=\'uv-terms\'><li>' . implode('</li><li>', array_map(text_show(...), $t['terms'])) . '</li></ul>' : '');
    $said = array_filter($t['lines'], fn (array $l): bool => !in_array($l[1], $t['terms'], true));
    return $out . uv_lines_html(array_reverse(array_slice($said, -6))) . '</section>';
}

/** [[when, plain words], ...] as they are told, with the day and the hour. */
function uv_lines_html(array $lines): string
{
    return $lines ? "<ul class='uv-lines'>" . implode('', array_map(fn (array $l): string => '<li><small>' . ucfirst(uv_day((int)$l[0])) . date(', H:i', (int)$l[0]) . '</small><p>' . text_show((string)$l[1]) . '</p></li>', $lines)) . '</ul>' : '';
}

/* ---- the law, and the cells ---- */

function uv_law_html(): string
{
    global $db;
    $cops = uw_cops();
    $live = array_intersect_key(uw_cases(), uw_gangs());         // a gang can be gone, or a player's, an hour or two before its file is
    $shut = array_map(uw_case_row(...), $db->all('SELECT * FROM `v4_uw_cases` WHERE `ended` > 0 ORDER BY `ended` DESC, `id` DESC LIMIT 3'));
    uv_tags([...array_keys($live), ...array_column($shut, 'gang')]);
    $order = ['trial' => 0, 'charge' => 1, 'raid' => 2, 'ask' => 3];
    $files = array_map(fn (array $c): array => uw_case_shown($c, false, $cops), array_values($live));
    usort($files, fn (array $a, array $b): int => [$order[$a['stage']] ?? 4, $a['since'], $a['gang']] <=> [$order[$b['stage']] ?? 4, $b['since'], $b['gang']]);
    $out = "<p class='uv-lede'>The detective bureau keeps files on residents&rsquo; gangs, and on nobody else. The police who are looking for you are other people, with less patience.</p><section id='files'><h4>" . ($files ? 'Open files' : 'No open files') . '</h4>'
        . ($files ? implode('', array_map(uv_file_html(...), $files)) : "<p class='uv-soft'>" . ($cops ? 'Every drawer is shut. The detectives are being nice to each other, and it is making them nervous.' : 'There is no bureau yet. There is a room, and a kettle.') . '</p>') . '</section>';
    if ($shut) {
        $how = ['convicted' => 'Guilty', 'acquitted' => 'Not guilty', 'dropped' => 'Put away'];
        $out .= "<section><h4>Lately closed</h4><ul class='uv-past'>";
        foreach ($shut as $c) {
            $c = uw_case_shown($c, false, $cops);
            $last = end($c['history']);
            $out .= '<li><b>' . ($how[$c['how']] ?? 'Closed') . '</b> <small>' . e($c['name']) . ', ' . uv_day($c['ended']) . ($c['votes'] ? ", {$c['votes'][0]} sure and {$c['votes'][1]} not" : '') . '</small><p>' . text_show((string)($last[1] ?? $c['says'])) . '</p></li>';
        }
        $out .= '</ul></section>';
    }
    return $out . uv_cells_html(uw_wings()) . uv_bureau_html($cops);
}

/** One file, as the city may read it. $c: uw_case_shown(..., false). */
function uv_file_html(array $c): string
{
    $steps = ['ask' => 'Questions', 'raid' => 'Raid', 'charge' => 'Charged', 'trial' => 'Trial'];
    $at = array_search($c['stage'], array_keys($steps), true);
    $out = "<article class='uv-file'><small class='uv-tab'>" . e($c['name']) . '</small><header>' . uv_crest($c['gang'], $c['gang_name'], 48) . '<div><h5>' . uv_gang($c['gang'], $c['gang_name']) . '</h5><p>' . e($c['officer']) . ', in ' . e(uv_city($c['city'])) . '. Opened ' . uv_day($c['since']) . "</p></div></header><ol class='uv-steps'>";
    foreach (array_values($steps) as $i => $name) {
        $out .= "<li class='" . ($i < $at ? 'done' : ($i === $at ? 'now' : 'next')) . "'" . ($i === $at ? " aria-current='step'" : '') . ">{$name}</li>";
    }
    $out .= "</ol><p class='uv-now-is'>" . e($c['says']) . '.</p>';
    if ($c['charges']) {
        $out .= '<p><b>' . e($c['boss_name']) . '</b> is charged with ' . uv_and(array_map(text_show(...), $c['charges'])) . '.</p>';
    }
    if ($c['stage'] === 'trial') {
        $days = '';
        for ($d = 1; $d <= max(1, $c['days']); $d++) {
            $days .= "<i class='" . ($d < $c['day'] ? 'done' : ($d === $c['day'] ? 'now' : 'next')) . "'>{$d}</i>";
        }
        $out .= "<div class='uv-court'><p><b>" . ($c['day'] < 1 ? 'The jury is being sworn in' : "Day {$c['day']} of {$c['days']}") . "</b><span aria-hidden='true'>{$days}</span></p>";
        $chairs = '';
        foreach ($c['jury'] as $i => $who) {
            $x = 26 + $i * 44;
            $chairs .= "<path d='M" . ($x - 15) . " 62v-12q0-12 15-12t15 12v12z'/><circle cx='{$x}' cy='25' r='10'/>";
        }
        $out .= ($chairs !== '' ? "<svg viewBox='0 0 316 78' aria-hidden='true'>{$chairs}<rect x='4' y='54' width='308' height='20'/></svg><p class='uv-jury'>The jury: " . uv_and(array_map(e(...), $c['jury'])) . '.</p>' : '') . '</div>';
    }
    $told = $c['stage'] === 'ask' ? [] : array_reverse($c['history']);
    if ($told) {
        $out .= uv_lines_html(array_slice($told, 0, 4));
    }
    $known = array_reverse($c['known']);
    return $out . ($known ? '<details><summary>What is in it, that anybody knows of</summary>' . uv_lines_html($known) . '</details>' : '') . '</article>';
}

/** Three landings, one over the other. */
function uv_cells_html(array $wings): string
{
    if (!$wings) {
        return "<section id='cells'><h4>The cells</h4><p class='uv-soft'>Nobody runs a landing in Blackmoor yet. They are still arguing about the blankets.</p></section>";
    }
    $out = "<section id='cells'><h4>The cells</h4><ul class='uv-cells'>";
    foreach ($wings as $w) {
        $doors = '';
        for ($i = 0, $lit = min(9, $w['heads']); $i < 9; $i++) {
            $x = 10 + $i * 40;
            $doors .= "<g class='" . ($i < $lit ? 'lit' : 'dark') . "'><path d='M{$x} 58V18q0-10 14-10t14 10v40z'/><path class='bars' d='M" . ($x + 7) . ' 14v12M' . ($x + 14) . ' 12v14M' . ($x + 21) . " 14v12'/></g>";
        }
        $out .= "<li><svg viewBox='0 0 368 66' aria-hidden='true'>{$doors}<path class='rail' d='M0 61H368'/></svg><h5>" . e(ucfirst($w['name'])) . '</h5><p>' . ($w['boss'] > 0 ? uv_person($w['boss'], $w['boss_name']) . ' runs it' . ($w['gang'] > 0 ? ', for ' . uv_gang($w['gang'], $w['gang_name']) : ', and answers to nobody') . ($w['since'] > 0 ? ', since ' . uv_day($w['since']) : '') . '.' : 'Nobody runs it. You can tell by the noise.')
            . ' ' . ($w['heads'] === 0 ? 'It is empty.' : ($w['heads'] === 1 ? 'One resident is on it.' : ucfirst(uv_n($w['heads'])) . ' residents are on it.')) . '</p></li>';
    }
    return $out . '</ul></section>';
}

/** Who works at the bureau. $cops: uw_cops(). */
function uv_bureau_html(array $cops): string
{
    if (!$cops) {
        return '';
    }
    $out = "<section id='bureau'><h4>The bureau</h4><p class='uv-soft'>Up the stairs, over the seed merchant&rsquo;s. Ring twice.</p><ul class='uv-cops'>";
    foreach ($cops as $c) {
        $c = uw_cop_shown($c, false);
        $did = array_filter([$c['won'] > 0 ? ($c['won'] === 1 ? 'One conviction' : ucfirst(uv_n($c['won'])) . ' convictions') : '', $c['lost'] > 0 ? ($c['lost'] === 1 ? 'one that got away' : uv_n($c['lost']) . ' that got away') : '']);
        $out .= '<li><b>' . e($c['title']) . '</b><span>' . ($c['city'] > 0 && isset(city_names()[$c['city']]) ? e(uv_city($c['city'])) . '. ' : '') . ($did ? ucfirst(implode(', ', $did)) . '. ' : '') . 'Looks ' . e($c['looks']) . '.</span></li>';
    }
    return $out . '</ul></section>';
}

/* ---- what is being said ---- */

/** Lines the city was told, as HTML with the gangs and the people in them as links. $rows: of v4_uw_log. One query. */
function uv_told(array $rows): array
{
    global $db;
    $in = fn (string ...$cols): string => implode(', ', array_unique([0, ...array_map('intval', array_merge(...array_map(fn (string $c): array => array_column($rows, $c), $cols)))]));
    $gangs = $who = [];
    foreach ($db->all("SELECT 'who' AS `what`, `userid` AS `id`, `username` AS `name` FROM `users` WHERE `userid` IN ({$in('who')}) AND `user_level` = 0 UNION ALL SELECT 'gang', `gangID`, CONVERT(`gangNAME` USING latin1) FROM `gangs` WHERE `gangID` IN ({$in('gang', 'other')})") as $n) {
        $n['what'] === 'who' ? $who[(int)$n['id']] = resident_plain((string)$n['name']) : $gangs[(int)$n['id']] = big_name($n['name']);
    }
    foreach ($rows as &$r) {
        $line = text_show((string)$r['line']);
        $put = [];
        foreach ([['gangs.php?action=view&amp;ID=', $r['gang'], $gangs[(int)$r['gang']] ?? ''], ['gangs.php?action=view&amp;ID=', $r['other'], $gangs[(int)$r['other']] ?? ''], ['viewuser.php?u=', $r['who'], $who[(int)$r['who']] ?? '']] as $i => [$href, $id, $name]) {
            $name = text_show($name);
            if ($name !== '' && preg_match('/(?<![A-Za-z])' . preg_quote($name, '/') . '(?![A-Za-z])/', $line, $m, PREG_OFFSET_CAPTURE)) {
                $line = substr_replace($line, "\x01{$i}\x02", $m[0][1], strlen($name));         // the links go in at the end, so that a name is never looked for inside one
                $put["\x01{$i}\x02"] = "<a href='{$href}" . (int)$id . "'>{$name}</a>";
            }
        }
        $r['html'] = strtr($line, $put);
    }
    return $rows;
}

/** The last few of them, for the foot of the map. */
function uv_lately_html(): string
{
    global $db;
    $rows = $db->all('SELECT `at`, `line`, `gang`, `other`, `who` FROM `v4_uw_log` WHERE `open` > 0 ORDER BY `at` DESC, `id` DESC LIMIT 5');
    return $rows ? "<section><h4>What is being said</h4><ul class='uv-lines'>" . implode('', array_map(fn (array $r): string => '<li><small>' . ucfirst(uv_day((int)$r['at'])) . date(', H:i', (int)$r['at']) . "</small><p>{$r['html']}</p></li>", uv_told($rows)))
        . "</ul><p class='uv-go'><a href='underworld.php?at=talk'>All of it</a></p></section>" : '';
}

function uv_talk_html(int $page): string
{
    global $db;
    $n = (int)$db->value('SELECT COUNT(*) FROM `v4_uw_log` WHERE `open` > 0', [], 0);
    if ($n === 0) {
        return uv_nobody('Nobody has said anything', 'Either nothing has happened, or it has happened to somebody who does not want it talked about.');
    }
    $pages = (int)ceil($n / MCC_UV_PAGE);
    $page = min($page, $pages);
    $out = "<p class='uv-lede'>Everything the city has heard, the newest first. After " . intdiv(MCC_UW_KEEP, 86400) . ' days it is forgotten, except by the people it was about.</p>';
    $day = '';
    foreach (uv_told($db->all('SELECT `at`, `line`, `open`, `gang`, `other`, `city`, `who` FROM `v4_uw_log` WHERE `open` > 0 ORDER BY `at` DESC, `id` DESC LIMIT ' . MCC_UV_PAGE . ' OFFSET ' . ($page - 1) * MCC_UV_PAGE)) as $r) {
        $on = date('Y-m-d', (int)$r['at']);
        $out .= $on === $day ? '' : ($day === '' ? '' : '</ul>') . '<h4>' . ucfirst(uv_day((int)$r['at'])) . "</h4><ul class='uv-lines'>";
        $day = $on;
        $city = (int)$r['city'] > 0 ? uv_city((int)$r['city']) : '';
        $out .= "<li class='w" . min(3, (int)$r['open']) . "'><small>" . date('H:i', (int)$r['at']) . ($city !== '' ? ", <a href='underworld.php?city={$r['city']}#city'>" . e($city) . '</a>' : '') . "</small><p>{$r['html']}</p></li>";
    }
    return $out . '</ul>' . talk_pager($page, $pages, fn (int $p): string => 'underworld.php?at=talk' . ($p > 1 ? "&p={$p}" : ''));
}
