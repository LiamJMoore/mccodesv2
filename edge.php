<?php
declare(strict_types=1);
/**
 * Your edge: every bonus the player has at this moment, how much of it there is, and where each part comes from. The
 * parts say so themselves, in bonus_provide() (engine/Bonus.php).
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$userid = (int)$userid;
/** kind => [what it is, its icon, the unit, whether it shortens something]. */
$kinds = [
    'The streets' => ['crime_success' => ['Better chance at a crime', 'mask', ' points'], 'crime_pay' => ['More from crimes', 'cash', '%'], 'heist_success' => ['Better chance at a heist', 'vault', ' points'], 'heist_pay' => ['More from heists', 'vault', '%'], 'mug_pay' => ['More from a mugging', 'fist', '%']],
    'Getting better' => ['exp_gain' => ['More experience', 'star', '%'], 'gym_gain' => ['More from the gym', 'dumbbell', '%'], 'job_pay' => ['More in wages', 'briefcase', '%']],
    'A fight, and after' => ['fight_damage' => ['Harder punches', 'fist', '%'], 'fight_guard' => ['Better guard', 'shield', '%'], 'hospital_time' => ['Shorter stays in hospital', 'cross', '%'], 'jail_time' => ['Shorter stays in jail', 'bars', '%']],
];
$sum = $none = 0;
$html = '';
bonus_prime([$userid]);
foreach ($kinds as $group => $list) {
    $html .= "<h4>{$group}</h4><ul class='edge'>";
    foreach ($list as $kind => [$what, $icon, $unit]) {
        $parts = bonus_parts($userid, $kind);
        $cap = MCC_BONUS_KINDS[$kind];
        $sum += count($parts);
        $all = array_sum(array_column($parts, 2));
        $have = max(MCC_BONUS_FLOOR, min($cap, $all));          // as bonus_percent() has it, without asking everybody again
        $sign = fn (int $n): string => ($n > 0 ? '+' : '&minus;') . abs($n);
        $html .= '<li' . ($have === 0 && !$parts ? " class='none'" : '') . '>' . ui_icon($icon, 22) . "<div><b>{$what}</b><span class='bar' style='--v:" . max(0, (int)round($have * 100 / $cap)) . "%'><i></i></span>";
        if ($parts) {
            $html .= '<ul>';
            foreach ($parts as [$from, $page, $n]) {
                $html .= '<li' . ($n < 0 ? " class='bad'" : '') . '><b>' . $sign($n) . '</b> ' . ($page !== '' && is_file(strtok($page, '?')) ? "<a href='{$page}'>" . e($from) . '</a>' : e($from)) . '</li>';
            }
            $html .= '</ul>' . ($all > $cap ? "<small>It would be {$all}, but {$cap} is the most anybody can have.</small>" : '');
        }
        $html .= '</div><strong' . ($have < 0 ? " class='bad'" : '') . '>' . ($have === 0 ? '0' : $sign($have)) . "<small>{$unit}</small></strong></li>";
    }
    $html .= '</ul>';
}
echo "<h3>Your edge</h3><p class='lede'>" . ($sum === 0 ? "Nothing is working in your favour yet. <a href='skills.php'>Skills</a>, a <a href='job.php'>trade</a>, a <a href='home.php'>gym at home</a> and the <a href='education.php'>school</a> are good places to start."
    : ($sum === 1 ? 'One thing is' : "{$sum} things are") . ' making a difference to you right now. The bar shows how near you are to the most anybody can have.') . "</p>{$html}<p class='quiet'>Some of these come and go: the weather, the law, who owes you. What <a href='merits.php'>merits</a> and <a href='mastery.php'>mastery</a> do is on their own pages.</p>";
$h->endpage();
