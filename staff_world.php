<?php
declare(strict_types=1);
/**
 * Trench Wars, engine v4: staff, the ready-made city. An empty game can have all of it at once; a game with content
 * is shown what it has not got yet, and can take that kind by kind.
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
$words = fn (array $made): string => implode(', ', array_map(fn ($k, $n) => number_format($n) . ' ' . ($k === 'stock' ? 'lines of shop stock' : strtolower(MCC_WORLD_KINDS[$k][0])), array_keys($made), $made));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['build', 'topup'], '', $_POST);
    staff_csrf_stdverify('staff_world', 'staff_world.php');
    if ($do === 'build') {
        $made = world_install();
        if (is_array($made)) {
            stafflog_add('Installed the ready-made city');
            echo play_outcome('win', 'The city is open', "Everything in it can be changed from the staff menu. <a href='explore.php'>Go and look around</a>.");
        }
    } elseif ($do === 'topup') {
        $made = world_topup(array_filter((array)($_POST['kinds'] ?? []), 'is_string'));
        if ($made === []) {
            echo play_outcome('info', 'Nothing to add', 'The game already has everything you ticked.');
        } elseif (is_array($made)) {
            stafflog_add('Topped up from the ready-made city: ' . $words($made));
            echo play_outcome('win', 'Added to your game', $words($made) . '. Nothing that was already there has changed.');
        }
    } else {
        $made = 'That is not something this page does.';
    }
    if (is_string($made)) {
        echo play_outcome('info', 'Nothing was changed', e($made));
    }
}
if (world_blocked() === null) {
    $w = world_data();
    echo '<p>A complete world for a new game: places, things to do, things to buy and people to fight, balanced to work together.</p>'
        . "<form action='staff_world.php' method='post'>" . request_csrf_html('staff_world') . "<input type='hidden' name='do' value='build' /><button class='big'>Build the city</button></form><p><small>It is added all at once or not at all.</small></p>"
        . '<h4>What is in it</h4><div class="sw-sum">';
    foreach (world_size() as $what => $n) {
        echo "<div><b>{$n}</b> {$what}</div>";
    }
    echo '</div><h4>Cities</h4><table class="table"><tr><th>City</th><th>From level</th><th>Shops</th></tr>';
    foreach ($w['cities'] as $id => [$name, $level, $desc]) {
        echo '<tr><td><b>' . e($name) . '</b><br /><small>' . e($desc) . "</small></td><td>{$level}</td><td>" . implode('<br />', array_map(fn ($s) => e($s[1]), array_filter($w['shops'], fn ($s) => $s[0] === $id))) . '</td></tr>';
    }
    echo '</table>';
    $h->endpage();
    exit;
}
$plan = world_plan();
$left = array_sum(array_map(fn ($p) => count($p['add']), $plan));
echo '<p>Your game has content of its own, so this only adds what is missing. Nothing you have is changed, renamed, repriced or removed, and no player is moved.</p>';
if ($left === 0) {
    echo '<p><b>Your game has all of it.</b> There is nothing to add.</p>';
}
echo "<form action='staff_world.php' method='post' class='sw'>" . request_csrf_html('staff_world') . "<input type='hidden' name='do' value='topup' />";
foreach ($plan as $kind => $p) {
    [$name, $needs] = MCC_WORLD_KINDS[$kind];
    [$add, $skip] = [count($p['add']), count($p['skip'])];
    $list = fn (string $title, array $names): string => $names ? "<h5>{$title}</h5><ul><li>" . implode('</li><li>', array_map('e', $names)) . '</li></ul>' : '';
    echo "<div class='sw-kind'><label" . ($add ? '' : " class='none'") . "><input type='checkbox' name='kinds[]' value='{$kind}'" . ($add ? ' checked' : ' disabled') . ($needs ? " data-needs='" . implode(' ', $needs) . "'" : '') . " /><span><b>{$name}</b>"
        . ($needs && $add ? '<small>Brings the ' . strtolower(implode(' and ', array_map(fn ($n) => MCC_WORLD_KINDS[$n][0], $needs))) . ' with it</small>' : '') . '</span></label>'
        . '<p>' . ($add ? "<b>{$add}</b> to add" : 'Nothing to add') . ($skip ? "<small>{$skip} already here</small>" : '') . '</p>'
        . "<details id='sw-{$kind}'><summary>See which</summary>" . $list('To add', $p['add']) . $list('Already here, left as it is', $p['skip']) . $list('Left out, because at your prices it would be a way to make free money', $p['held']) . '</details></div>';
}
echo ($left > 0 ? "<button class='big'>Add what is ticked</button>" : '') . '</form>';
if ($left > 0) {
    echo '<p><small>Things are matched by name, and houses by their will as well. A cheaper way to buy or a better way to sell changes an economy, so look through the lists before you add items to a busy game.</small></p>';
}
$h->endpage();
