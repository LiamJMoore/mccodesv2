<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * The city: a map with every place on it, and the same places as a list. The map is drawn by engine/CityMap.php.
 */

global $db, $ir, $userid, $h, $set, $domain;
require_once('globals.php');
page_needs_freedom();
$city = (int)$ir['location'];
$state = city_state($city);
$marks = home_marks(home_suggestions($ir));
foreach (['hospital.php' => (int)$set['hospital_count'], 'jail.php' => (int)$set['jail_count']] as $page => $in) {
    if ($in > 0) {
        $marks[$page] ??= ['text' => "{$in} in", 'hot' => false];
    }
}
$held = $state['gang'] === null
    ? "Nobody holds it. <a href='turf.php'>It could be yours</a>."
    : ($state['gang']['id'] === (int)$ir['gang'] ? "<b>Your gang</b> holds it." : "Held by <a href='gangs.php?action=view&amp;ID={$state['gang']['id']}'>{$state['gang']['name']}</a>.");
$places = city_places($ir);

echo "<header class='city-head'><h3>Where to?</h3><p><b>" . number_format($state['here']) . '</b> ' . ($state['here'] === 1 ? 'player is' : 'players are') . ' in ' . e(city_name($city))
    . ', <b>' . number_format($state['about']) . "</b> about right now. {$held}</p></header>";
echo mugger_banner();

echo "<nav class='districts' aria-label='Districts'>";
foreach ($places as $id => $d) {
    echo "<a href='#d-{$id}' data-district='{$id}'>" . e($d['name']) . '</a>';
}
echo "</nav><div class='city-pan' tabindex='-1'>" . secret_on_map(city_map($ir, $marks)) . '</div>' . secret_door();

// every place again as a list, with the pages that are not on any street
$row = function (string $href, string $icon, string $name) use ($marks): string {
    $m = $marks[strtok($href, '?')] ?? null;
    return "<li><a href='" . e($href) . "'>" . ui_icon($icon, 17) . '<span>' . e($name) . '</span>' . ($m !== null ? "<em class='" . ($m['hot'] ? 'hot' : '') . "'>" . e($m['text']) . '</em>' : '') . '</a></li>';
};
echo "<div class='all-places'><h4>Every address</h4><div>";
foreach ($places as $d) {
    echo '<section><h5>' . e($d['name']) . '</h5><ul>';
    foreach (array_filter($d['places']) as $href => $p) {
        echo $row($href, $p['icon'], $p['name']);
    }
    echo '</ul></section>';
}
foreach (city_offices($ir) as $group => $links) {
    echo '<section><h5>' . e($group) . '</h5><ul>';
    foreach ($links as [$href, $icon, $name]) {
        echo $row($href, $icon, $name);
    }
    echo '</ul></section>';
}
echo "</div></div>
<section class='invite'><h4>Bring a friend</h4><p>Every signup from your link earns you two crystals.</p><code>https://{$domain}/register.php?REF={$userid}</code></section>";
$h->endpage();
