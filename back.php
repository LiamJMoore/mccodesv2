<?php
declare(strict_types=1);
/**
 * MCCodes engine v4: what changed while you were away, and three easy ways back in.
 */
global $h, $ir, $userid;
require_once('globals.php');
$a = kin_away($userid);
if ($a === null) {
    page_stop('You have not been away', 'There is nothing to catch up on. The last few days are on the <a href="wire.php">Wire</a>.', 'home');
}
$now = time();
$easy = array_values(array_filter(home_suggestions($ir), fn (array $s): bool => $s['href'] !== 'back.php'));
foreach ([['href' => 'daily.php', 'icon' => 'gift', 'title' => 'Collect today&#39;s reward', 'text' => 'One button.'], ['href' => 'gym.php', 'icon' => 'dumbbell', 'title' => 'Spend your energy in the gym', 'text' => 'It filled up while you were gone.'],
    ['href' => 'chat.php?room=all', 'icon' => 'chat', 'title' => 'Say hello', 'text' => 'Somebody may remember you.']] as $s) {
    if (!in_array(strtok($s['href'], '?'), array_map(fn ($x) => strtok($x['href'], '?'), $easy), true)) {
        $easy[] = $s;
    }
}
echo "<h3>Good to see you</h3><p class='lede'>You were away " . kin_span((int)$a['back_at'] - (int)$a['left_at']) . '. Your money, your things and your place are where you left them.</p>';
echo "<div class='back'><section><h4>Three easy things</h4><ol class='easy'>";
foreach (array_slice($easy, 0, 3) as $s) {
    echo "<li><a href='{$s['href']}'>" . ui_icon($s['icon'], 24) . "<span><b>{$s['title']}</b><small>{$s['text']}</small></span></a></li>";
}
$boost = catchup_line($ir);
echo '</ol>' . ($boost !== '' ? "<p class='quiet'>{$boost}</p>" : '') . "</section><section><h4>What changed</h4><ul class='changed'>";
foreach (kin_changes($ir, (int)$a['left_at']) as [$icon, $html]) {
    echo '<li>' . ui_icon($icon, 20) . "<span>{$html}</span></li>";
}
echo '</ul></section></div>';
$h->endpage();
