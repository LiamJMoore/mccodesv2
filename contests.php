<?php
declare(strict_types=1);
/**
 * Trench Wars, engine v4: contests. What is on, who leads, what it pays, and who won the last ones (engine/mods/Contests.php).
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
    return $out . '</ol>';
};
$on   = array_values(array_filter($open, fn (array $c): bool => (int)$c['starts'] <= $now));
$soon = array_values(array_filter($open, fn (array $c): bool => (int)$c['starts'] > $now));

echo '<h3>Contests</h3>';
if (!$on) {
    echo "<p class='lede'>Nothing is running" . ($soon ? ' yet.' : '. When something is, it will be on the Wire.') . '</p>';
}
foreach ($on as $c) {
    $go   = MCC_CONTEST_WORDS[$c['stat']][2] ?? '';
    $go   = $go !== '' && is_file(__DIR__ . '/' . $go) ? $go : 'explore.php';
    $left = (int)$c['ends'] - $now;
    echo "<section class='ct'><header><div><h4>" . e($c['name']) . '</h4><p>' . e(MCC_PROGRESS[$c['stat']] ?? '') . ' count.' . ($c['words'] !== '' ? ' ' . typed_show($c['words']) : '') . "</p></div><p class='ct-left'>"
        . ($left > 0 ? "" . city_clock($left, true) . '<small>left, until ' . date('l H:i', (int)$c['ends']) . '</small>' : '<b>Time is up</b><small>Counting it up. Give it a moment.</small>')
        . "</p></header><div class='ct-in'><div class='ct-live' data-contest='" . (int)$c['id'] . "' aria-label='The board'>" . contest_board_html($c, (int)$userid) . "</div><aside><h5>What it pays</h5>" . $prizes($c)
        . ($left > 0 ? "<a class='btn' href='{$go}'>Get to work</a>" : '') . '</aside></div></section>';
}
if ($soon) {
    echo "<h4>To come</h4><ul class='ct-soon'>";
    foreach ($soon as $c) {
        $left = (int)$c['starts'] - $now;
        echo '<li><div><b>' . e($c['name']) . '</b><p>' . e(MCC_PROGRESS[$c['stat']] ?? '') . ' will count, from ' . date('l j F, H:i', (int)$c['starts']) . ' to ' . date('l j F, H:i', (int)$c['ends']) . '.' . ($c['words'] !== '' ? ' ' . typed_show($c['words']) : '')
            . "</p><p class='quiet'>Starts in " . city_clock($left, true) . '</p></div>' . $prizes($c) . '</li>';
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
        $say = [];
        foreach ($wins[(int)$c['id']] ?? [] as $w) {
            $say[] = ucfirst(contest_place((int)$w['place'])) . ', ' . ($w['username'] === null ? 'somebody who has left' : "<a href='viewuser.php?u=" . (int)$w['userid'] . "'>" . e($w['username']) . '</a>') . ' with ' . e(contest_score($c['stat'], (int)$w['score']));
        }
        echo ($say ? implode('. ', $say) : 'Nobody scored') . '.</p></li>';
    }
    echo '</ul>';
}
echo "<p class='quiet ct-rules'>Only what you do while a contest runs counts, wherever you do it. On a tie, whoever got there first is ahead. The prizes are put aside before it starts and paid the moment it is over. Staff cannot win.</p>";
$h->endpage();
