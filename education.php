<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * The local school: one course at a time. The work is in engine/mods/Work.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
if (isset($_POST['course'])) {
    if (!verify_csrf_code('course', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $why = course_start((int)$userid, in_int('course', 0, $_POST));
        player_refresh();
        $said = $why === null ? play_outcome('win', 'You are enrolled', 'Fees paid, pencil sharpened. The days pass by themselves from here.') : play_outcome('info', 'Not enrolled', $why);
    }
}
$courses = course_list((int)$userid);
$now = null;
foreach ($courses as $c) {
    $now = (int)$c['crID'] === (int)$ir['course'] ? $c : $now;
}
$days = fn (int $n): string => number_format($n) . ($n === 1 ? ' day' : ' days');
$done = array_filter($courses, fn (array $c) => (int)$c['done'] === 1);
$open = array_filter($courses, fn (array $c) => (int)$c['done'] === 0 && $c !== $now);

echo '<h3>Local school</h3>' . $said;
if ($now !== null) {
    $left = max(0, (int)$ir['cdays']);
    $total = max(1, $left, (int)$now['crDAYS']);
    $gains = work_gains($now, MCC_COURSE_GAINS);
    echo "<section class='desk'><h4>" . e($now['crNAME']) . '</h4><p>' . ($left > 1 ? $days($left) . ' to go' : 'Finishes at midnight') . ($gains !== '' ? ". You come out with <b>{$gains}</b>" : '') . ".</p>
<div class='days" . ($total > 31 ? ' many' : '') . "' role='img' aria-label='" . ($total - $left) . " of {$days($total)} done'>";
    if ($total > 31) {
        echo "<span class='bar' style='--v:" . (int)(($total - $left) / $total * 100) . "%'><i></i></span>";
    } else {
        for ($i = 1; $i <= $total; $i++) {
            echo '<i' . ($i <= $total - $left ? " class='gone'" : '') . "><span>{$i}</span></i>";
        }
    }
    echo '</div>' . rush_button('course', 0, $left * MCC_RUSH_COURSE_DAY) . '</section>';
} elseif ((int)$ir['course'] > 0) {
    echo "<p class='lede'>The course you were on has been withdrawn. You will be free to start another within " . $days(max(1, (int)$ir['cdays'])) . '.</p>';
}
if (!$courses) {
    echo "<section class='stop'>" . ui_icon('cap', 44) . '<h3>School is out</h3><p>There are no courses to take right now.</p>'
        . ((int)$ir['user_level'] === 2 ? "<a class='btn' href='staff_courses.php?action=addcourse'>Add the first course</a>" : "<a class='btn' href='gym.php'>Train at the gym</a>") . '</section>';
    $h->endpage();
    exit;
}
if ($open) {
    $token = request_csrf_code('course');
    echo (int)$ir['course'] > 0 ? "<h4>What else they teach</h4><p class='quiet'>One course at a time. These will wait.</p>" : "<p class='lede'>Pay once, then get on with your life. The course finishes by itself and what it teaches is yours for good.</p>";
    echo "<ul class='courses'>";
    foreach ($open as $c) {
        $gains = work_gains($c, MCC_COURSE_GAINS);
        $why = (int)$ir['course'] > 0 ? 'Busy' : ((int)$ir['money'] < (int)$c['crCOST'] ? 'Too dear' : '');
        echo '<li><div><b>' . e($c['crNAME']) . '</b><p>' . e($c['crDESC']) . "</p><p class='teach'>" . ($gains !== '' ? "+{$gains}" : 'A certificate, and nothing else') . "</p></div>
<div class='terms'><b>" . money_formatter((int)$c['crCOST']) . '</b><small>' . $days((int)$c['crDAYS']) . '</small></div>'
            . play_form('education.php', 'course', '<button' . ($why !== '' ? ' disabled' : '') . " aria-label='" . e(($why !== '' ? "{$why}: " : 'Enrol: ') . $c['crNAME']) . "'>" . ($why !== '' ? $why : 'Enrol') . '</button>', ['course' => (int)$c['crID']], '', $token) . '</li>';
    }
    echo '</ul>';
} elseif ($now === null) {
    echo "<p class='lede'>You have done every course they teach.</p>";
}
if ($done) {
    echo "<h4>On your wall</h4><ul class='wall'>";
    foreach ($done as $c) {
        echo '<li>' . ui_icon('medal', 20) . '<b>' . e($c['crNAME']) . '</b><small>' . (work_gains($c, MCC_COURSE_GAINS) ?: 'Certificate') . '</small></li>';
    }
    echo '</ul>';
}
$h->endpage();
