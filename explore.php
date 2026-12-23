<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * The city: every place there is, as a list. explore.php?see=map is the same city drawn as a map (engine/CityMap.php), for whoever asks for it.
 */

global $db, $ir, $userid, $h, $set, $domain;
require_once('globals.php');
page_needs_freedom();
$city = (int)$ir['location'];
$map = in_choice('see', ['map'], '', $_GET) === 'map';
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

echo "<header class='city-head'><h3>" . ($map ? 'Where to?' : 'Every address') . "</h3><p><b>" . number_format($state['here']) . '</b> ' . ($state['here'] === 1 ? 'player is' : 'players are') . ' in ' . e(city_name($city))
    . ', <b>' . number_format($state['about']) . "</b> about right now. {$held}</p></header>";
echo mugger_banner() . today_here((int)$userid, (int)$ir['level'], $city);
if ((int)$ir['level'] <= MCC_GUIDE_BEGIN && kin_is_new($ir)) {
    echo "<nav class='doors' aria-label='Places to start'>";
    foreach (['criminal.php' => ['mask', 'Crimes', 'Costs brave, pays cash'], 'job.php' => ['briefcase', 'Your Job', 'A wage, and what it teaches'], 'gym.php' => ['dumbbell', 'Gym', 'Costs energy, builds you'], 'shops.php' => ['bag', 'Shops', 'Weapons, armour, sandwiches']] as $href => [$icon, $name, $what]) {
        echo "<a href='{$href}'>" . ui_icon($icon, 22) . "<span><b>{$name}</b><small>{$what}</small></span></a>";
    }
    echo '</nav><p class="quiet">Four doors to start with. The rest of the city is below, and none of it is going anywhere.</p>';
}

echo "<nav class='tabs' aria-label='Ways to look at the city'><a href='explore.php'" . ($map ? '' : " class='on' aria-current='page'") . ">Every address</a><a href='explore.php?see=map'" . ($map ? " class='on' aria-current='page'" : '') . '>The map</a></nav>';
if ($map) {
    echo "<nav class='districts' aria-label='Districts'>";
    foreach ($places as $id => $d) {
        echo "<a href='#d-{$id}' data-district='{$id}'>" . e($d['name']) . '</a>';
    }
    echo "</nav><div class='city-pan' tabindex='-1'>" . secret_on_map(city_map($ir, $marks)) . '</div>' . secret_door();
    $h->endpage();
    exit;
}

// every place there is, with the pages that are not on any street
$row = function (string $href, string $icon, string $name) use ($marks): string {
    $m = $marks[strtok($href, '?')] ?? null;
    return "<li><a href='" . e($href) . "'>" . ui_icon($icon, 17) . '<span>' . e($name) . '</span>' . ($m !== null ? "<em class='" . ($m['hot'] ? 'hot' : '') . "'>" . e($m['text']) . '</em>' : '') . '</a></li>';
};
echo "<div class='all-places'><div>";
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
echo '</div></div>' . secret_door() . "
<section class='invite'><h4>Bring a friend</h4><p>There is something in it for both of you, once they have played a while. <a href='invite.php'>Your card, and how your friends are doing</a>.</p><code>" . ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ? 'https' : 'http') . "://{$domain}/register.php?REF={$userid}</code></section>";
$h->endpage();
