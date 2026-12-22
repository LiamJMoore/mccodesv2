<?php
declare(strict_types=1);
/**
 * Gang territory: who holds which city, and what it would take to change that. The rules are in engine/mods/Turf.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$left = turf_week_left();
$mine = (int)$ir['gang'];
$here = (int)$ir['location'];
$cities = turf_standings();
$ours = [];
if ($mine > 0) {
    foreach ($db->all('SELECT `city`, `points` FROM `v3_turf` WHERE `gang` = ? AND `week` = ?', [$mine, turf_week()]) as $r) {
        $ours[(int)$r['city']] = (int)$r['points'];
    }
}
$held = count(array_filter($cities, fn ($c) => $c['holder'] !== null && $c['holder']['gang'] === $mine));
[$crime, $fight] = [MCC_TURF_POINTS['crimes'], MCC_TURF_POINTS['fights_won']];
/** "4 crimes, or 1 fight won" */
$work = fn (int $need): string => ceil($need / $crime) . ' more crime' . (ceil($need / $crime) == 1 ? '' : 's') . ' or ' . ceil($need / $fight) . ' more fight' . (ceil($need / $fight) == 1 ? '' : 's') . ' won';

echo "<h3>Territory</h3>
<p class='lede'>Every crime you pull off in a city earns your gang {$crime} influence there, and every fight you win earns {$fight}. The gang with the most holds the city, and on Monday the city pays its vault. Then the count starts again.</p>
<dl class='facts'><div><dt>Until it pays</dt><dd>" . intdiv($left, 86400) . 'd ' . intdiv($left % 86400, 3600) . "h</dd></div>
<div><dt>Your gang holds</dt><dd>" . ($mine > 0 ? $held . ' of ' . count($cities) : 'No gang') . "</dd></div></dl>";
if ($mine === 0) {
    echo "<p>You are not in a gang, so nothing you do counts here. <a href='gangcentral.php'>Find a gang</a></p>";
}
echo "<ul class='cities'>";
foreach ($cities as $id => $c) {
    $holder = $c['holder'];
    $own = $holder !== null && $holder['gang'] === $mine;
    $have = $ours[$id] ?? 0;
    // what it takes: enough to hold a city at all, and more than the gang in front (a tie goes to the older gang)
    $rival = $next = 0;
    foreach ($c['top'] as $g) {
        if ($g['gang'] !== $mine) {
            $next = $g['points'];
            $rival = $next + ($g['gang'] < $mine ? 1 : 0);
            break;
        }
    }
    $goal = max(MCC_TURF_MIN_POINTS, $rival);
    $need = max(1, $goal - $have);
    $scale = max($goal, $have, $c['top'][0]['points'] ?? 0);
    echo '<li' . ($own ? " class='own'" : '') . "><div class='banner' style=\"background-image:url('" . art_city_url($id) . "')\"><h4>" . e($c['name']) . '</h4><p>' . ui_icon('flag', 18)
        . ($holder === null ? 'Nobody' : ($own ? '<b>Your gang</b>' : "<b>{$holder['name']}</b>")) . '</p><small>' . ($id === $here ? 'You are here' : "Level {$c['min_level']} and up") . "</small></div>
    <div class='race'>";
    if ($c['top']) {
        echo '<ol>';
        foreach ($c['top'] as $i => $g) {
            echo '<li' . ($g['gang'] === $mine ? " class='us'" : '') . '><span>' . ($i + 1) . ". {$g['name']}: " . number_format($g['points']) . "</span><i class='bar'><i style='--v:" . (int)round($g['points'] / $scale * 100) . "%'></i></i></li>";
        }
        if ($have > 0 && !in_array($mine, array_column($c['top'], 'gang'), true)) {
            echo "<li class='us'><span>Your gang: " . number_format($have) . "</span><i class='bar'><i style='--v:" . (int)round($have / $scale * 100) . "%'></i></i></li>";
        }
        echo '</ol>';
    } else {
        echo "<p class='quiet'>No influence yet this week." . ($mine > 0 ? '' : ' ' . MCC_TURF_MIN_POINTS . ' takes it.') . '</p>';
    }
    if ($mine > 0) {
        echo "<p class='take'>" . ($own
            ? ($next > 0 ? '<b>Yours, by ' . number_format($have - $next) . '.</b> Keep it that way.' : '<b>Yours, and nobody is close.</b>')
            : '<b>' . number_format($need) . ' to take it:</b> ' . $work($need) . '.' . ($id === $here ? '' : ((int)$ir['level'] >= $c['min_level'] ? " <a href='monorail.php'>Get over there</a>" : " You need level {$c['min_level']} to go."))) . '</p>';
    }
    echo "</div><div class='pays'><small>Pays on Monday</small><b>" . money_formatter($c['payout']['money']) . "</b><span>and {$c['payout']['crystals']} crystals</span></div></li>";
}
echo '</ul>';
$wins = $db->all('SELECT `w`.`week`, `w`.`points`, `w`.`money`, `c`.`cityname`, `g`.`gangNAME` FROM `v3_turf_wins` AS `w` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `w`.`city`
                  LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `w`.`gang` ORDER BY `w`.`week` DESC, `w`.`money` DESC LIMIT 12');
if ($wins) {
    echo "<h4>Recent payouts</h4><table class='table wins'><tr><th>Week of</th><th>City</th><th>Held by</th><th>Influence</th><th>Paid</th></tr>";
    foreach ($wins as $w) {
        $monday = strtotime(str_replace('-W', 'W', (string)$w['week']));
        echo '<tr><td>' . ($monday ? date('j M', $monday) : e($w['week'])) . '</td><td>' . e((string)$w['cityname']) . '</td><td>' . ($w['gangNAME'] ?? '<i>disbanded</i>') . '</td><td>' . number_format((int)$w['points']) . '</td><td>' . money_formatter((int)$w['money']) . '</td></tr>';
    }
    echo '</table>';
}
$h->endpage();
