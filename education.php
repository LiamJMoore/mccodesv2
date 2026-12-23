<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * The local school: one course at a time, by subject; and with ?v=, the classroom, the examinations, the degrees and the people.
 * The work is in engine/mods/Work.php, School.php, SchoolClass.php, SchoolExam.php and SchoolDegree.php; what is shown is in SchoolView.php.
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
$view = in_choice('v', ['class', 'exam', 'degree', 'people'], '', $_GET);
if ($view !== '' && $courses) {
    $uid = (int)$userid;
    $now = time();
    $c = in_int('c', 0, $_POST ?: $_GET);
    if (isset($_POST['do'])) {
        $seq = in_int('seq', 0, $_POST);
        $pick = in_int('pick', 99, $_POST);
        $do = in_choice('do', ['attend', 'board', 'copy', 'hush', 'sit', 'peek', 'move', 'begin', 'answer', 'thesis', 'hand'], '', $_POST);
        $said = !verify_csrf_code('school', in_str('verf', 64, '', $_POST)) || $do === '' ? play_expired() : school_said($do, match ($do) {
            'attend' => school_attend($uid, $seq, $c, in_int('way', 99, $_POST)),
            'board' => school_answer($uid, $seq, $pick),
            'copy' => school_copy($uid, $seq, $c, in_int('from', 0, $_POST), in_int('book', 0, $_POST)),
            'hush' => school_hush($uid, $seq, in_int('pay', 0, $_POST) === 1),
            'sit' => school_sit($uid, $seq, $c, in_choice('how', array_keys(MCC_SCHOOL_CHEATS), '', $_POST)),
            'peek' => school_peek($uid, $seq, in_int('sly', 0, $_POST) === 1),
            'move' => school_play($uid, $seq, ['pick' => $pick, 'set' => array_map(fn (int $i): int => in_int("s{$i}", 0, $_POST), [0, 1, 2, 3])]),
            'begin' => degree_begin($uid, $seq, in_str('key', 10, '', $_POST)),
            'answer' => degree_answer($uid, $seq, $pick),
            'thesis' => degree_thesis($uid, $seq, $pick),
            'hand' => degree_hand_in($uid, $seq),
        });
        player_refresh();
    }
    school_mark($uid, school_subjects($courses));
    $me = school_me($uid);
    $papers = school_papers($uid);
    $courses = array_column($courses, null, 'crID');
    $done = array_filter($courses, fn (array $x): bool => (int)$x['done'] === 1);
    $on = $courses[(int)$ir['course']] ?? null;
    if ($view === 'class' && $c === 0 && $on === null && ($me['book']['last']['day'] ?? 0) === living_day($now)) {
        $c = $me['book']['last']['course'];
    }
    echo '<h2 class="vh">Local school</h2>' . school_tabs($view, $me, $now) . "<div class='sch'>{$said}" . match ($view) {
        'class' => school_view_class($uid, $me, $on ?? $done[$c] ?? null, $on !== null, $papers, $done, $now),
        'exam' => school_view_exam($uid, $me, $done + ($on !== null && (int)$ir['cdays'] <= 1 ? [(int)$on['crID'] => $on] : []), $papers, isset($_POST['do']) && $_POST['do'] === 'move' ? 0 : $c, $ir, $now),
        'degree' => school_view_degree($uid, $me, $ir, $now),
        default => school_view_people($me),
    } . '</div>';
    $h->endpage();
    exit;
}
$now = null;
foreach ($courses as $c) {
    $now = (int)$c['crID'] === (int)$ir['course'] ? $c : $now;
}
$days = fn (int $n): string => number_format($n) . ($n === 1 ? ' day' : ' days');
$open = array_filter($courses, fn (array $c) => (int)$c['done'] === 0 && $c !== $now);

$school = school_me((int)$userid);
echo '<h3>Local school</h3>' . ($courses ? school_tabs('', $school, time()) : '') . $said;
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
    echo '</div>' . school_today($school, $now, $left, time()) . rush_button('course', 0, $left * MCC_RUSH_COURSE_DAY) . '</section>';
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
        echo '<li class="' . ((int)$c['done'] === 1 ? 'done' : ($on ? 'on' : '')) . '"><div><b>' . e($c['crNAME']) . '</b><p>' . e($c['crDESC']) . "</p><p class='teach'>" . ($gains !== '' ? "+{$gains}" : 'A certificate, and nothing else') . '</p>' . school_promise((string)$c['crNAME']) . '</div>'
            . ((int)$c['done'] === 1 ? "<span class='had'>" . ui_icon('check', 18) . ' Done</span>' : ($on ? "<span class='had'>You are on this now</span>"
                : "<div class='terms'><b>" . money_formatter((int)$c['crCOST']) . '</b><small>' . $days((int)$c['crDAYS']) . '</small></div>'
                . play_form('education.php', 'course', '<button' . ($why !== '' ? ' disabled' : '') . " aria-label='" . e(($why !== '' ? "{$why}: " : 'Enrol: ') . $c['crNAME']) . "'>" . ($why !== '' ? $why : 'Enrol') . '</button>', ['course' => (int)$c['crID']], '', $token))) . '</li>';
    }
    echo '</ol></details>';
}
$h->endpage();
