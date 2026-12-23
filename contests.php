<?php
declare(strict_types=1);
/**
 * LMCodes: contests. What is on, who leads, what it pays, and who won the last ones (engine/mods/Contests.php).
 */
global $db, $userid, $ir, $h;
require_once('globals.php');

$now  = time();
$open = contest_list('open');
if (in_str('part', 10, '', $_GET) === 'board') {         // js/page/contests.js asks for one board again
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: text/html; charset=iso-8859-1');
    header('Cache-Control: no-store');
    foreach ($open as $c) {
        if ((int)$c['id'] === in_int('id', 0, $_GET) && (int)$c['starts'] <= $now) {
            exit(contest_board_html($c, (int)$userid));
        }
    }
    http_response_code(410);
    exit;
}

$prizes = function (array $c): string {
    $out = "<ol class='ct-prizes'>";
    foreach ($c['prizes'] as $p => $prize) {
        $out .= '<li><small>' . ucfirst(contest_place((int)$p)) . '</small><b>' . e(contest_prize($prize)) . '</b></li>';
    }
    return $out . '</ol>' . ['one' => '', 'band' => "<p class='quiet'>The same in every band of levels.</p>", 'gang' => "<p class='quiet'>Into the gang&rsquo;s vault. The five who score the most in a gang count for it.</p>"][$c['kind']];
};
$on   = array_values(array_filter($open, fn (array $c): bool => (int)$c['starts'] <= $now));
$soon = array_values(array_filter($open, fn (array $c): bool => (int)$c['starts'] > $now));

// a contest to come has its mark said in a line; one that is on has it drawn under the board
$mark = fn (array $c): string => (int)$c['mark'] === 0 ? '' : ' ' . ucfirst(e(contest_prize($c['mark_prize']))) . ' for each of the first ' . number_format((int)$c['mark_cap']) . ' to get to ' . e(contest_score($c['stat'], (int)$c['mark'])) . '.';
$sort = ['one' => '', 'band' => 'A board for each band of levels', 'gang' => 'Gang against gang'];
echo '<h3>Contests</h3>';
if (!$on) {
    echo "<p class='lede'>Nothing is running" . ($soon ? ' yet.' : '. When something is, it will be on the Wire.') . '</p>';
}
foreach ($on as $c) {
    $go   = MCC_CONTEST_WORDS[$c['stat']][2] ?? '';
    $go   = $go !== '' && is_file(__DIR__ . '/' . $go) ? $go : 'explore.php';
    $left = (int)$c['ends'] - $now;
    echo "<section class='ct'><header><div><h4>" . e($c['name']) . '</h4><p>' . ($sort[$c['kind']] !== '' ? "<b class='ct-sort'>{$sort[$c['kind']]}</b> " : '') . e(MCC_PROGRESS[$c['stat']] ?? '') . ' count.' . ($c['words'] !== '' ? ' ' . typed_show($c['words']) : '') . "</p></div><p class='ct-left'>"
        . ($left > 0 ? "" . city_clock($left, true) . '<small>left, until ' . date('l H:i', (int)$c['ends']) . '</small>' : '<b>Time is up</b><small>Counting it up. Give it a moment.</small>')
        . "</p></header><div class='ct-in'><div class='ct-live' data-contest='" . (int)$c['id'] . "' aria-label='The board'>" . contest_board_html($c, (int)$userid) . "</div><aside><h5>What it pays</h5>" . $prizes($c)
        . ($left > 0 ? "<a class='btn' href='{$go}'>Get to work</a>" : '') . '</aside></div></section>';
}
if ($soon) {
    echo "<h4>To come</h4><ul class='ct-soon'>";
    foreach ($soon as $c) {
        $left = (int)$c['starts'] - $now;
        echo '<li><div><b>' . e($c['name']) . '</b><p>' . e(MCC_PROGRESS[$c['stat']] ?? '') . ' will count, from ' . date('l j F, H:i', (int)$c['starts']) . ' to ' . date('l j F, H:i', (int)$c['ends']) . '.' . ($sort[$c['kind']] !== '' ? " {$sort[$c['kind']]}." : '') . ($c['words'] !== '' ? ' ' . typed_show($c['words']) : '') . $mark($c)
            . "</p><p class='quiet'>Starts in " . city_clock($left, true) . '</p></div><div>' . $prizes($c) . '</div></li>';
    }
    echo '</ul>';
}
$past = contest_list('paid', 8);
if ($past) {
    $wins = [];
    foreach ($db->all('SELECT `w`.*, `u`.`username` FROM `v4_contest_wins` AS `w` LEFT JOIN `users` AS `u` ON `u`.`userid` = `w`.`userid` WHERE `w`.`contest` IN (' . implode(', ', array_map(fn (array $c): int => (int)$c['id'], $past)) . ') ORDER BY `w`.`place`') as $w) {
        $wins[(int)$w['contest']][] = $w;
    }
    echo "<h4>Won before</h4><ul class='ct-past'>";
    foreach ($past as $c) {
        echo '<li><b>' . e($c['name']) . '</b><small>' . date('j F Y', (int)$c['closed_at']) . '</small><p>';
        $say = contest_won_words($c, $wins[(int)$c['id']] ?? [], fn (array $w): string => $w['username'] === null ? 'somebody who has left' : "<a href='viewuser.php?u=" . (int)$w['userid'] . "'>" . e($w['username']) . '</a>');
        echo ($say !== '' ? $say : 'Nobody scored') . '.' . ((int)$c['mark_paid'] > 0 ? ' ' . ((int)$c['mark_paid'] === 1 ? 'One player' : number_format((int)$c['mark_paid']) . ' players') . ' got to ' . e(contest_score($c['stat'], (int)$c['mark'])) . ' and had ' . e(contest_prize($c['mark_prize'])) . '.' : '') . '</p></li>';
    }
    echo '</ul>';
}
echo "<p class='quiet ct-rules'>Only what you do while a contest runs counts, wherever you do it. On a tie, whoever got there first is ahead. The prizes are put aside before it starts and paid the moment it is over. What everybody can reach is paid when you reach it, once to a person and not once to an account. Staff cannot win.</p>";
$h->endpage();
