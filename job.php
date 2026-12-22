<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * Your job: find one, climb its ladder, leave it. The work is in engine/mods/Work.php.
 */
$jobquery = 1;
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
$do = in_choice('do', ['join', 'promote', 'quit'], '', $_POST);
if ($do !== '') {
    if (!verify_csrf_code('job', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'join') {
        $said = job_join((int)$userid, in_int('job', 0, $_POST))
            ? play_outcome('win', 'You are hired', 'You start today. The first wage comes with the next payday.')
            : play_outcome('info', 'No deal', 'They will not take you on: the job is gone, you are not up to it yet, or you already have one.');
    } elseif ($do === 'promote') {
        $rank = job_promote((int)$userid);
        $said = $rank === null ? play_outcome('info', 'Not yet', 'You cannot be promoted at this time. The ladder shows what is missing.')
            : play_outcome('jackpot', 'You have been promoted', 'You are now ' . e($rank['jrNAME']) . ' on ' . money_formatter((int)$rank['jrPAY']) . ' a day.');
    } else {
        $said = job_quit((int)$userid) ? play_outcome('info', 'You have quit your job', 'Nobody cried. Pick another whenever you like.') : play_outcome('info', 'Nothing to quit', 'You are already out of work.');
    }
    player_refresh();
}
$bonus = bonus_percent((int)$userid, 'job_pay');
$wage = fn (array $r): string => money_formatter((int)$r['jrPAY'] + (int)round((int)$r['jrPAY'] * $bonus / 100));
$needs = function (array $rank) use ($ir): string {
    $out = '';
    foreach (job_needs($rank, $ir) as $n) {
        $out .= "<li class='" . ($n['met'] ? 'met' : 'unmet') . "'>" . ui_icon($n['met'] ? 'check' : 'lock', 15) . number_format($n['need']) . " {$n['name']}" . ($n['met'] ? "<span class='sr'> (you have it)</span>" : ' <em>' . stat_text(max(0.01, ceil(($n['need'] - $n['have']) * 100) / 100)) . ' to go</em>') . '</li>';
    }
    return "<ul class='needs'>" . ($out !== '' ? $out : "<li class='met'>" . ui_icon('check', 15) . 'Nothing asked</li>') . '</ul>';
};
$token = request_csrf_code('job');

if ((int)$ir['job'] === 0) {
    $jobs = job_openings();
    echo '<h3>Find a job</h3>' . $said;
    if (!$jobs) {
        echo "<section class='stop'>" . ui_icon('briefcase', 44) . "<h3>Nobody is hiring</h3><p>There are no jobs in the city right now. That has never stopped anyone here from making a living.</p>"
            . ((int)$ir['user_level'] === 2 ? "<a class='btn' href='staff_jobs.php?action=newjob'>Create the first job</a>" : "<a class='btn' href='criminal.php'>Try crime</a><p><a href='missions.php'>Missions</a> and the <a href='daily.php'>daily reward</a> pay too.</p>") . '</section>';
        $h->endpage();
        exit;
    }
    echo "<p class='lede'>A wage every day at midnight, whether you show up or not. One job at a time.</p><ul class='openings'>";
    foreach ($jobs as $j) {
        $ok = job_qualified($j, $ir);
        $gains = work_gains($j, MCC_JOB_GAINS);
        echo '<li><div><h4>' . e($j['jNAME']) . '</h4><p>' . e($j['jDESC']) . "</p><p class='start'>You start as <b>" . e($j['jrNAME']) . '</b>' . ($j['jOWNER'] !== '' ? ', under ' . e($j['jOWNER']) : '') . ($gains !== '' ? ". Each day adds {$gains}" : '') . '.</p>' . $needs($j)
            . "</div><div class='offer'><b>{$wage($j)}</b><small>a day" . ((int)$j['ranks'] > 1 ? ', up to ' . $wage(['jrPAY' => $j['top']]) : '') . '</small>'
            . play_form('job.php', 'job', '<button' . ($ok ? '' : ' disabled') . '>' . ($ok ? 'Take the job' : 'Not yet') . '</button>', ['do' => 'join', 'job' => (int)$j['jID']], '', $token) . '</div></li>';
    }
    echo '</ul>';
    $h->endpage();
    exit;
}

$job = $db->row('SELECT * FROM `jobs` WHERE `jID` = ?', [(int)$ir['job']]);
$ladder = job_ladder((int)$ir['job']);
$at = $db->row('SELECT * FROM `jobranks` WHERE `jrID` = ?', [(int)$ir['jobrank']]);
$quit = "<details class='leave' id='leave'><summary>Leave this job</summary><p>You lose your rank and start at the bottom of the next one.</p>" . play_form('job.php', 'job', "<button class='danger'>Quit</button>", ['do' => 'quit'], '', $token) . '</details>';
if ($job === null || $at === null) {
    echo '<h3>Your job</h3>' . $said . "<p class='lede'>The firm has shut its doors, or your post is gone. No more wages will come from it.</p>" . play_form('job.php', 'job', '<button>Clear your desk</button>', ['do' => 'quit'], '', $token);
    $h->endpage();
    exit;
}
$above = array_filter($ladder, fn (array $r) => (int)$r['jrPAY'] > (int)$at['jrPAY']);
$ready = array_filter($above, fn (array $r) => job_qualified($r, $ir));
$gains = work_gains($at, MCC_JOB_GAINS);
echo '<h3>' . e($job['jNAME']) . "</h3>{$said}<div class='post'><div class='badge'><span>" . e($ir['username']) . '</span><b>' . e($at['jrNAME']) . '</b><small>' . e($job['jDESC']) . "</small></div>
<dl class='facts'><div><dt>a day</dt><dd>{$wage($at)}</dd></div>" . ($gains !== '' ? "<div><dt>each day</dt><dd>+{$gains}</dd></div>" : '') . "<div><dt>server time, every day</dt><dd>Midnight</dd></div></dl></div>"
    . ($bonus > 0 ? "<p class='quiet'>Your bonuses add {$bonus}% to the wage, already counted.</p>" : '') . "<h4>The ladder</h4><ol class='ladder'>";
foreach ($ladder as $r) {
    $here = (int)$r['jrID'] === (int)$at['jrID'];
    $below = !$here && (int)$r['jrPAY'] <= (int)$at['jrPAY'];
    $g = work_gains($r, MCC_JOB_GAINS);
    echo "<li class='" . ($here ? 'here' : ($below ? 'below' : 'above')) . "'><div class='rung'><b>" . e($r['jrNAME']) . '</b>' . ($here ? "<span class='tag gold'>You</span>" : '') . "<small>{$wage($r)} a day" . ($g !== '' ? ", +{$g}" : '') . '</small></div>' . ($here || $below ? '' : $needs($r)) . '</li>';
}
echo '</ol>';
if ($above) {
    echo "<div class='climb'>" . play_form('job.php', 'job', "<button class='big'" . ($ready ? '' : ' disabled') . '>Ask for a promotion</button>', ['do' => 'promote'], '', $token)
        . '<p>' . ($ready ? 'You are ready for ' . e(reset($ready)['jrNAME']) . '.' : "You are not ready for the next rung. The <a href='gym.php'>gym</a> and the <a href='education.php'>school</a> will help.") . '</p></div>';
} else {
    echo "<p class='quiet'>There is nowhere higher to go here.</p>";
}
echo $quit;
$h->endpage();
