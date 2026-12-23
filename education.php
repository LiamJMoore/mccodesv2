<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * The local school: one course at a time, by subject. The work is in engine/mods/Work.php and School.php.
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
$subjects = school_subjects($courses);
school_mark((int)$userid, $subjects);
$own = perks_of((int)$userid);
$busy = (int)$ir['course'] > 0;
if (!$open && $now === null) {
    echo "<p class='lede'>You have done every course they teach.</p>";
} elseif ($busy) {
    echo "<h4>What else they teach</h4><p class='quiet'>One course at a time. The rest will wait.</p>";
} else {
    echo "<p class='lede'>Pay once, then get on with your life. The course finishes by itself and what it teaches is yours for good. Finish a whole subject and something stays with you.</p>";
}
// the subject that is open to begin with: the one being studied, or the one with the cheapest course left
$first = $now !== null ? course_subject($now) : ($open ? course_subject(reset($open)) : '');
$token = request_csrf_code('course');
foreach ($subjects as $key => $list) {
    [$title, , $line, , $gift] = MCC_SUBJECTS[$key];
    $n = count(array_filter($list, fn (array $c): bool => (int)$c['done'] === 1));
    $all = isset($own["school:{$key}"]);
    echo "<details class='subject" . ($all ? ' finished' : '') . "'" . ($key === $first ? ' open' : '') . '><summary>' . school_svg($key) . '<span><b>' . e($title) . '</b><small>' . e($line) . "</small><span class='sofar'><span class='bar' style='--v:" . (int)floor($n * 100 / count($list)) . "%'><i></i></span><em>{$n} of " . count($list) . "</em></span><small class='gift'>" . ($all ? 'Finished: ' : 'Finish them all for ') . e($gift) . "</small></span></summary><ol class='courses'>";
    foreach ($list as $c) {
        $gains = work_gains($c, MCC_COURSE_GAINS);
        $on = (int)$c['crID'] === (int)$ir['course'];
        $why = $busy ? 'Busy' : ((int)$ir['money'] < (int)$c['crCOST'] ? 'Too dear' : '');
        echo '<li class="' . ((int)$c['done'] === 1 ? 'done' : ($on ? 'on' : '')) . '"><div><b>' . e($c['crNAME']) . '</b><p>' . e($c['crDESC']) . "</p><p class='teach'>" . ($gains !== '' ? "+{$gains}" : 'A certificate, and nothing else') . '</p></div>'
            . ((int)$c['done'] === 1 ? "<span class='had'>" . ui_icon('check', 18) . ' Done</span>' : ($on ? "<span class='had'>You are on this now</span>"
                : "<div class='terms'><b>" . money_formatter((int)$c['crCOST']) . '</b><small>' . $days((int)$c['crDAYS']) . '</small></div>'
                . play_form('education.php', 'course', '<button' . ($why !== '' ? ' disabled' : '') . " aria-label='" . e(($why !== '' ? "{$why}: " : 'Enrol: ') . $c['crNAME']) . "'>" . ($why !== '' ? $why : 'Enrol') . '</button>', ['course' => (int)$c['crID']], '', $token))) . '</li>';
    }
    echo '</ol></details>';
}
$h->endpage();
