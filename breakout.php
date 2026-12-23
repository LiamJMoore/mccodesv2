<?php
declare(strict_types=1);
/**
 * LMCodes: getting one of the long-stay prisoners out of Blackmoor, with friends on both sides of the wall (engine/mods/YardSpring.php).
 * Open to players in jail, who can be in on it. ?n=<number> tells one that is over, to those who were there.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $said = verify_csrf_code('breakout', in_str('verf', 64, '', $_POST)) ? spring_post($ir) : play_expired();
}
$mine = spring_mine($userid);
$old = in_int('n');
$show = $mine['in'] ?? 0;
if ($show === 0 || $old > 0) {
    $last = $db->value("SELECT `s`.`id` FROM `v4_springs` AS `s` INNER JOIN `v4_spring_crew` AS `c` ON `c`.`spring` = `s`.`id` WHERE `c`.`userid` = ? AND `c`.`part` <> '' AND `s`.`state` = 'done' AND (`s`.`id` = ? OR (? = 0 AND `s`.`closed` > ?)) ORDER BY `s`.`id` DESC LIMIT 1", [$userid, $old, $old, time() - 1800]);
    $show = $last !== null ? (int)$last : $show;                        // for half an hour after a night, the page is about that night
}
$s = $show > 0 ? spring_row($show) : null;
$crew = $s ? spring_crew($show) : [];
echo "<div class='spring'><h3>Over the wall</h3>{$said}";
foreach ($s === null || $s['state'] === 'done' ? $mine['asked'] : [] as $r) {
    echo spring_asked_html($r);
}
if ($s === null) {
    echo spring_start_html($ir, yard_row($userid));
} else {
    echo match ($s['state']) { 'plan' => spring_plan_html($s, $crew, $userid), 'night', 'end' => spring_night_html($s, $crew, $userid), default => spring_done_html($s, $crew) };
    if ($s['state'] === 'done') {
        echo $mine['in'] !== null ? "<p><a class='btn ghost' href='breakout.php'>The plan</a></p>" : "<p class='quiet'>They will be looking hard at all of you for a few days.</p>";
    }
}
echo "<p class='row'><a class='btn ghost' href='inside.php'>Blackmoor</a></p></div>";
$h->endpage();
