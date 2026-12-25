<?php
declare(strict_types=1);

/** Drawings for journeys: the chart, and what crosses it. Worked out from the cities' numbers; nothing is stored. */

/** Every city: [id => ['name', 'desc', 'level', 'place']], in the order of the line, and with $count who is there: 'people' (players) and 'folk' (residents). One query. */
function travel_cities(bool $count = true): array
{
    global $db;
    $out = [];
    foreach ($db->all(!$count ? 'SELECT `cityid`, `cityname`, `citydesc`, `cityminlevel` FROM `cities` ORDER BY `cityminlevel`, `cityid`' : 'SELECT `c`.`cityid`, `c`.`cityname`, `c`.`citydesc`, `c`.`cityminlevel`, COALESCE(`n`.`people`, 0) AS `people`, COALESCE(`n`.`folk`, 0) AS `folk` FROM `cities` AS `c`
        LEFT JOIN (SELECT `location`, SUM(`user_level` <> 0' . cast_not_sql('`userid`') . ') AS `people`, SUM(`user_level` = 0) - (SELECT COUNT(*) FROM `challengebots` AS `b` INNER JOIN `users` AS `y` ON `y`.`userid` = `b`.`cb_npcid` WHERE `y`.`user_level` = 0 AND `y`.`location` = `users`.`location`) AS `folk`
            FROM `users` FORCE INDEX (`v8_town`) GROUP BY `location`) AS `n` ON `n`.`location` = `c`.`cityid` ORDER BY `c`.`cityminlevel`, `c`.`cityid`') as $c) {             // counted in the key alone, as city_state() does
        $out[(int)$c['cityid']] = ['name' => (string)$c['cityname'], 'desc' => (string)$c['citydesc'], 'level' => (int)$c['cityminlevel'], 'place' => travel_place((int)$c['cityid'])] + ($count ? ['people' => (int)$c['people'], 'folk' => (int)$c['folk']] : []);
    }
    return $out;
}

/** A closed, rounded outline around a point, different for every seed. */
function travel_blob(array $at, int $seed, int $small, int $big): string
{
    $r = art_random($seed);
    $p = [];
    for ($i = 0; $i < 9; $i++) {
        $a = 2 * M_PI * $i / 9;
        $d = $r($small, $big);
        $p[] = [$at[0] + cos($a) * $d * 1.25, $at[1] + sin($a) * $d * 0.86];
    }
    $mid = fn ($a, $b) => round(($a[0] + $b[0]) / 2) . ' ' . round(($a[1] + $b[1]) / 2);
    $d = 'M' . $mid($p[8], $p[0]);
    for ($i = 0; $i < 9; $i++) {
        $d .= 'Q' . round($p[$i][0]) . ' ' . round($p[$i][1]) . ' ' . $mid($p[$i], $p[($i + 1) % 9]);
    }
    return $d . 'z';
}

/** The ground the chart is drawn on: sea, soundings, land, and the island if there is one. */
function travel_ground(array $cities, ?array $isle): string
{
    [$w, $h] = MCC_CHART;
    $land = '';
    foreach ($cities as $id => $c) {
        $land .= travel_blob($c['place'], $id * 31 + 7, 34, 78);
    }
    $grid = '';
    for ($x = 100; $x < $w; $x += 100) {
        $grid .= "M{$x} 0V{$h}";
    }
    for ($y = 60; $y < $h; $y += 100) {
        $grid .= "M0 {$y}H{$w}";
    }
    return "<rect width='{$w}' height='{$h}' class='c-sea'/><path d='{$grid}' class='c-grid'/><path d='{$land}' class='c-shoal'/><path d='{$land}' class='c-coast'/><path d='{$land}' class='c-land'/>"
        . ($isle === null ? '' : "<path d='" . travel_blob($isle['place'], $isle['seed'] + 900, 12, 21) . "' class='c-isle'/>");
}

/** The way between two places, a little bowed, as a path. */
function travel_route(array $a, array $b): string
{
    $dx = $b[0] - $a[0];
    $dy = $b[1] - $a[1];
    $bow = $dx >= 0 ? 0.14 : -0.14;                                           // always over the top, both ways
    return "M{$a[0]} {$a[1]}Q" . round(($a[0] + $b[0]) / 2 + $dy * $bow) . ' ' . round(($a[1] + $b[1]) / 2 - $dx * $bow) . " {$b[0]} {$b[1]}";
}

/** What is crossing, seen from above, nose to the right, about 0 0. */
function travel_craft(string $way): string
{
    return match ($way) {
        'boat' => "<path class='r-body' d='M-17-7H4q9 1 15 7-6 6-15 7H-17z'/><path class='r-dark' d='M-9-4H2v8H-9z'/>",
        'jet' => "<path class='r-body' d='M22 0q-5-3-12-3H4L-7-16h-5l5 13h-6l-5-6h-3l3 9-3 9h3l5-6h6l-5 13h5L4 3h6q7 0 12-3z'/>",
        'kestrel' => "<path class='r-body' d='M16 0q-3-2.500-8-2.500H6V-19H-1v16.500L-12-1.800V-7h-4V7h4V1.800L-1 2.500V19h7V2.500h2q5 0 8-2.500z'/>",
        default => "<path class='r-body' d='M22 0q-3-3.500-9-3.500H7L5-22H-2v18.500L-14-2.500V-9h-5V9h5V2.500L-2 3.500V22h7L7 3.500h6q6 0 9-3.500z'/><path class='r-dark' d='M0-13h8v4H0zM0 9h8v4H0z'/>",
    };
}

/** The chart, with every city on it as a link to its departures. */
function travel_chart(array $cities, array $me, int $here, ?int $to): string
{
    [$w, $h] = MCC_CHART;
    $o = "<div class='chart' id='chart' tabindex='0' role='group' aria-label='Chart of the cities'><div class='chart-in'><svg viewBox='0 0 {$w} {$h}' aria-hidden='true'>" . travel_ground($cities, $me['isle']);
    if ($to !== null) {
        $o .= "<path d='" . travel_route($me['place'], $to === MCC_TRAVEL_ISLAND ? $me['isle']['place'] : $cities[$to]['place']) . "' class='c-route'/>";
    }
    $o .= '</svg>';
    $pin = function (array $at, string $name, string $class, string $href, string $more) use ($w, $h): string {
        $style = "style='left:" . round($at[0] / $w * 100, 2) . '%;top:' . round($at[1] / $h * 100, 2) . "%'";
        $in = "<i></i><span>{$name}" . ($more !== '' ? "<small>{$more}</small>" : '') . '</span>';
        return $href === '' ? "<span class='pin {$class}' {$style}>{$in}</span>" : "<a class='pin {$class}' {$style} href='{$href}'>{$in}</a>";
    };
    foreach ($cities as $id => $c) {
        $at_home = $id === $here && !$me['there'];
        $shut = $c['level'] > $me['level'];
        $side = $c['place'][0] > 760 ? ' west' : '';
        $o .= $pin($c['place'], e($c['name']), ($at_home ? 'here' : ($shut ? 'shut' : '')) . ($id === $to ? ' to' : '') . $side, $at_home || $shut ? '' : "monorail.php?to={$id}#go",
            $at_home ? 'Here' : ($shut ? "Level {$c['level']}" : number_format(travel_miles($me['place'], $c['place'])) . ' miles'));
    }
    if ($me['isle'] !== null) {
        $p = $me['isle']['place'];
        $o .= $pin($p, e($me['isle']['name']), 'isle' . ($me['there'] ? ' here' : '') . ($to === MCC_TRAVEL_ISLAND ? ' to' : '') . ($p[0] > 760 ? ' west' : ''), $me['there'] ? '' : 'monorail.php?to=0#go', $me['there'] ? 'Here' : 'Your island');
    }
    return $o . '</div></div>';
}

/** The chart drawn close around one journey, with whatever is making it on its way across. */
function travel_crossing(array $trip, array $cities, array $me): string
{
    [$w, $h] = MCC_CHART;
    $spot = fn (int $id): array => $id === MCC_TRAVEL_ISLAND ? $me['isle']['place'] : ($cities[$id]['place'] ?? travel_place($id));
    $a = $spot($trip['origin']);
    $b = $spot($trip['dest']);
    $vw = (int)min($w, max(430, abs($a[0] - $b[0]) + 260, (abs($a[1] - $b[1]) + 190) * $w / $h));
    $vh = (int)round($vw * $h / $w);
    $vx = (int)max(0, min($w - $vw, ($a[0] + $b[0]) / 2 - $vw / 2));
    $vy = (int)max(0, min($h - $vh, ($a[1] + $b[1]) / 2 - $vh / 2));
    $k = $vw / 1000;
    $route = travel_route($a, $b);
    $size = round(44 * $k);
    $dots = '';
    foreach ($cities as $id => $c) {
        $dots .= $id === $trip['origin'] || $id === $trip['dest'] ? '' : "<circle cx='{$c['place'][0]}' cy='{$c['place'][1]}' r='" . round(6 * $k, 1) . "' class='c-dot'/>";
    }
    $end = function (array $p, string $name) use ($k, $size, $vx, $vw, $a, $b): string {
        $low = $p[1] > min($a[1], $b[1]) || $p[1] < $size * 2.2;                 // the name goes on the outside of the route
        $x = max($vx + $size * strlen($name) * 0.24, min($vx + $vw - $size * strlen($name) * 0.24, $p[0]));
        return "<circle cx='{$p[0]}' cy='{$p[1]}' r='" . round(11 * $k, 1) . "' class='c-end'/><text x='" . round($x) . "' y='" . round($p[1] + ($low ? $size * 1.25 : -$size * 0.65)) . "' font-size='{$size}' text-anchor='middle'>" . e($name) . '</text>';
    };
    $storm = '';
    if ($trip['event'] === 'storm') {
        $mx = ($a[0] * 0.38 + $b[0] * 0.62);
        $my = ($a[1] * 0.38 + $b[1] * 0.62) - abs($b[0] - $a[0]) * 0.07;
        $storm = "<g transform='translate(" . round($mx) . ' ' . round($my) . ') scale(' . round($k * 2.1, 2) . ")' class='c-storm" . ($trip['choice'] !== '' ? ' past' : '') . "'><path d='M-34 12a14 14 0 012-28 20 20 0 0137-7 15 15 0 0125 14 11 11 0 01-2 21z'/><path class='c-bolt' d='M-2 6h10l-6 12h8l-16 20 5-15h-7z'/></g>";
    }
    return "<div class='crossing sky' aria-hidden='true'><svg viewBox='{$vx} {$vy} {$vw} {$vh}' preserveAspectRatio='xMidYMid slice'>" . travel_ground($cities, $me['isle']) . "<path d='{$route}' class='c-route'/>{$dots}{$storm}"
        . $end($a, travel_name($trip['origin'], $me['isle'])) . $end($b, travel_name($trip['dest'], $me['isle']))
        . "<g class='flyer' style=\"offset-path:path('{$route}')\"><g transform='scale(" . round($k * 1.7, 2) . ")'>" . travel_craft($trip['way']) . '</g></g></svg></div>';
}

/** A vehicle from the side, for the garage and the old crossing: 160 by 44, nose to the right. */
function vehicle_side(?string $vehicle): string
{
    return match ($vehicle) {
        null => "<path class='r-body' d='M4 8h118q24 2 34 20v6H4z'/><path class='r-lit' d='M12 13h18v10H12zM36 13h18v10H36zM60 13h18v10H60zM84 13h18v10H84zM110 13h12q14 1 21 10h-33z'/><path class='r-dark' d='M4 27h151v3H4zM18 34h22v5H18zM106 34h22v5h-22z'/>",
        'bike' => "<path class='r-dark' d='M50 21a9 9 0 100 18 9 9 0 000-18zM100 21a9 9 0 100 18 9 9 0 000-18z'/><path class='r-body' d='M48 28l10-8h22l8-6h8l8 16h-6l-6-9-14 13H66z'/><path class='r-lit' d='M97 15h6v5h-6z'/>",
        'sports' => "<path class='r-body' d='M14 33V25q2-4 14-5l26-2 16-8h18l20 9q32 2 40 8 4 3 3 6z'/><path class='r-lit' d='M70 13h15l14 7H60zM142 25h6v3h-6z'/><path class='r-dark' d='M42 24a8 8 0 100 16 8 8 0 000-16zM122 24a8 8 0 100 16 8 8 0 000-16zM56 28h52v2H56z'/>",
        'jet' => "<path class='r-body' d='M8 4h10l14 14h84q24 2 36 10-10 6-30 6H34Q18 32 8 4z'/><path class='r-dark' d='M62 26h34l-26 13H52z'/><path class='r-lit' d='M48 21h6v4h-6zM62 21h6v4h-6zM76 21h6v4h-6zM90 21h6v4h-6zM112 20h12q8 2 12 5h-24z'/>",
        'kestrel' => "<path class='r-body' d='M22 8h9l9 11 34 1 8-6h22l10 7 16 2q4 4 1 9l-14 3H74L34 27z'/><path class='r-dark' d='M58 8h64v4H58zM76 12h2l4 9h-2zM102 12h2l4 9h-2zM131 12h3v28h-3zM88 36h18v2H88zM86 36a5 5 0 100 9 5 5 0 000-9zM108 36a5 5 0 100 9 5 5 0 000-9z'/><path class='r-lit' d='M84 16h9v6h-9zM95 16h8l7 6H95z'/>",
        'dray' => "<path class='r-body' d='M6 2h13l9 13 96-1q22 1 30 11-4 9-24 9H42Q18 30 6 2z'/><path class='r-dark' d='M58 11h50v5H58zM92 13h22v8H92zM115 6h3v22h-3zM60 34a5 5 0 100 9 5 5 0 000-9zM116 34a5 5 0 100 9 5 5 0 000-9zM44 20h26v14H44z'/><path class='r-lit' d='M128 17h9l9 6h-18zM76 23h5v4h-5zM86 24h5v4h-5z'/>",
        default => "<path class='r-body' d='M20 34V24l22-4 14-10h34l18 11 32 4q6 1 6 9z'/><path class='r-lit' d='M58 13h12v7H48zM74 13h15l11 7H74zM139 26h6v4h-6z'/><path class='r-dark' d='M48 25a8 8 0 100 16 8 8 0 000-16zM118 25a8 8 0 100 16 8 8 0 000-16z'/>",
    };
}
