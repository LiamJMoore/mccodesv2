<?php
declare(strict_types=1);
/**
 * Trench Wars, engine v4: staff, the ready-made city. Shows what it would add, and adds it to a game that is still empty.
 */
global $db, $ir, $h;
require_once('sglobals.php');
if (!check_access('administrator')) {
    echo 'You cannot access this area.<br />&gt; <a href="index.php">Go Home</a>';
    $h->endpage();
    exit;
}
require_once('engine/world/World.php');
echo '<h3>Ready-made City</h3>';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    staff_csrf_stdverify('staff_world', 'staff_world.php');
    $made = world_install();
    if (is_array($made)) {
        stafflog_add('Installed the ready-made city');
        echo play_outcome('win', 'The city is open', "Everything in it can be changed from the staff menu. <a href='explore.php'>Go and look around</a>.");
    } else {
        echo play_outcome('info', 'Nothing was changed', e($made));
    }
}
$why = world_blocked();
$w = world_data();
echo '<p>A complete world for a new game: places, things to do, things to buy and people to fight, balanced to work together.</p>'
    . ($why === null ? "<form action='staff_world.php' method='post'>" . request_csrf_html('staff_world') . "<button class='big'>Build the city</button></form><p><small>It is added all at once or not at all.</small></p>"
        : '<p><b>It cannot be added here.</b> ' . e($why) . ' It only goes into an empty game, so nothing you have built can be lost.</p>');
echo '<h4>What is in it</h4><div class="sw-sum">';
foreach (world_size() as $what => $n) {
    echo "<div><b>{$n}</b> {$what}</div>";
}
echo '</div><h4>Cities</h4><table class="table"><tr><th>City</th><th>From level</th><th>Shops</th></tr>';
foreach ($w['cities'] as $id => [$name, $level, $desc]) {
    echo '<tr><td><b>' . e($name) . '</b><br /><small>' . e($desc) . "</small></td><td>{$level}</td><td>" . implode('<br />', array_map(fn ($s) => e($s[1]), array_filter($w['shops'], fn ($s) => $s[0] === $id))) . '</td></tr>';
}
echo '</table><h4>Crimes</h4><table class="table"><tr><th>Group</th><th>Crimes, with the brave they take</th></tr>';
foreach ($w['crimes'] as $group => $crimes) {
    echo '<tr><td>' . e($group) . '</td><td>' . implode('<br />', array_map(fn ($c) => e($c[0]) . " ({$c[1]})", $crimes)) . '</td></tr>';
}
echo '</table>';
$h->endpage();
