<?php
declare(strict_types=1);
/**
 * LMCodes: how things stand for somebody who has been away (engine/mods/Affairs.php): what needs them, what was lost, what is theirs, what is new, and three easy ways back in.
 */
global $db, $h, $ir, $userid;
require_once('globals.php');
$a = kin_away($userid);
if ($a === null) {
    page_stop('You have not been away', 'There is nothing to catch up on. The last few days are on the <a href="wire.php">Wire</a>.', 'home');
}
$now = time();
$is = affairs_of($ir, (int)$a['left_at'], (int)$a['back_at'], $now);
$asked = ['back.php', ...array_map(fn (array $n): string => (string)strtok($n[3], '?#'), $is['now'])];          // what is asked for at the top is not asked for twice
$easy = array_values(array_filter(home_suggestions($ir), fn (array $s): bool => !in_array(strtok($s['href'], '?#'), $asked, true)));
foreach ([['href' => 'daily.php', 'icon' => 'gift', 'title' => 'Collect today&#39;s reward', 'text' => 'One button.'], ['href' => 'gym.php', 'icon' => 'dumbbell', 'title' => 'Spend your energy in the gym', 'text' => 'It filled up while you were gone.'],
    ['href' => 'chat.php?room=all', 'icon' => 'chat', 'title' => 'Say hello', 'text' => 'Somebody may remember you.']] as $s) {
    if (!in_array(strtok($s['href'], '?'), array_map(fn ($x) => strtok($x['href'], '?'), $easy), true)) {
        $easy[] = $s;
    }
}
echo "<h3>Good to see you</h3><p class='lede'>You were away " . kin_span((int)$a['back_at'] - (int)$a['left_at']) . '. The city did not stop, so here is how you stand.' . ($is['now'] ? '' : ' Nothing is waiting on you.') . '</p>';
if ($is['now']) {
    echo "<section class='needs'><h4>See to this first</h4><ul>";
    foreach ($is['now'] as [$icon, $title, $text, $href, $do]) {
        echo '<li>' . ui_icon($icon, 26) . "<div><b>{$title}</b><p>{$text}</p></div><a class='btn' href='" . e($href) . "'>{$do}</a></li>";
    }
    echo '</ul></section>';
}
echo "<div class='stands'><section><h4>What it cost you</h4>";
if ($is['lost']) {
    echo "<ul class='changed'>";
    foreach ($is['lost'] as [$icon, $html]) {
        echo '<li>' . ui_icon($icon, 20) . "<span>{$html}</span></li>";
    }
    echo '</ul>';
} else {
    echo '<p>Nothing. No money went, nobody laid you out, nobody who works for you left, and no house, block or famous weapon changed hands.</p>';
}
echo "</section><section><h4>Still yours</h4><ul class='slip'>";
foreach (array_slice($is['kept'], 0, 6) as [$name, $href, $n]) {
    echo "<li><a href='{$href}'>" . e($name) . '</a><b>' . money_formatter($n) . '</b></li>';
}
echo "<li><a href='inventory.php'>Things in your bag</a><b>" . number_format((int)$a['bag']) . "</b></li></ul></section></div>";
echo "<div class='back'><section><h4>Three easy things</h4><ol class='easy'>";
foreach (array_slice($easy, 0, 3) as $s) {
    echo "<li><a href='{$s['href']}'>" . ui_icon($s['icon'], 24) . "<span><b>{$s['title']}</b><small>{$s['text']}</small></span></a></li>";
}
$boost = catchup_line($ir);
echo '</ol>' . ($boost !== '' ? "<p class='quiet'>{$boost}</p>" : '') . "</section><section><h4>What changed</h4><ul class='changed'>";
$said = home_said($ir);
foreach ([...($said === null ? [] : [['chat', $said['text']]]), ...kin_changes($ir, (int)$a['left_at'], false)] as [$icon, $html]) {
    echo '<li>' . ui_icon($icon, 20) . "<span>{$html}</span></li>";
}
echo '</ul></section></div>' . city_digest((int)$a['left_at'], $userid, 'What the city did');
$doors = doors_new($ir, (int)$a['left_at']);
if ($doors) {
    echo "<section class='doors'><h4>New since you left</h4><ul>";
    foreach ($doors as [$href, $icon, $name, $words]) {
        echo "<li><a href='{$href}'>" . ui_icon($icon, 24) . '<span><b>' . $name . "</b><small>{$words}</small></span></a></li>";
    }
    echo '</ul></section>';
}
$h->endpage();
