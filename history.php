<?php
declare(strict_types=1);
/**
 * LMCodes: the city's book. What has really happened here, a leaf at a time. The writing is done by engine/mods/Chronicle.php.
 */
global $h, $ir, $userid, $db, $set;
require_once('globals.php');
$staff = is_staff() && check_access('manage_punishments');
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $said = !link_token_ok() ? play_expired() : ($staff && chronicle_strike(in_int('line', 0, $_POST), (int)$userid) ? play_outcome('info', 'Seen to', 'The line is covered, or can be read again.') : play_outcome('info', 'Nothing done', 'There is no such line, or it is not yours to touch.'));
}
$now = time();
$this_year = (int)date('Y', $now);
$years = array_map('intval', array_column($db->all('SELECT `yr`, COUNT(*) AS `n` FROM `v4_chronicle` GROUP BY `yr` ORDER BY `yr`'), 'n', 'yr'));
$year = in_int('y', $this_year, $_GET);
$year = isset($years[$year]) || $year === $this_year ? $year : ((int)array_key_last($years) ?: $this_year);
$sort = in_choice('s', array_keys(MCC_HISTORY_SORTS), '', $_GET);
$by = array_map('intval', array_column($db->all('SELECT `sort`, COUNT(*) AS `n` FROM `v4_chronicle` WHERE `yr` = ? GROUP BY `sort`', [$year]), 'n', 'sort'));
$total = $sort === '' ? array_sum($by) : ($by[$sort] ?? 0);
$leaves = max(1, (int)ceil($total / MCC_HISTORY_LEAF));
$leaf = max(1, min($leaves, in_int('p', $leaves, $_GET)));                  // it opens where the writing stops
$with = $sort === '' ? [$year] : [$year, $sort];
$rows = $db->all('SELECT * FROM `v4_chronicle` WHERE `yr` = ?' . ($sort === '' ? '' : ' AND `sort` = ?') . ' ORDER BY `at`, `id` LIMIT ?, ?', [...$with, ($leaf - 1) * MCC_HISTORY_LEAF, MCC_HISTORY_LEAF]);
$then = $db->all('SELECT * FROM `v4_chronicle` WHERE `md` = ? AND `yr` < ? AND `struck` = 0 ORDER BY `big` DESC, `yr` DESC, `id` LIMIT 5', [(int)date('nd', $now), $this_year]);
$best = $db->all('SELECT * FROM `v4_chronicle_best`');
$written = chronicle_lines([...$rows, ...$then], array_column($best, 'who'), $names);                             // the names on the whole page are asked for together
$then = array_slice($written, count($rows));
$rows = chronicle_gathered(array_slice($written, 0, count($rows)));
$link = fn (array $q): string => 'history.php?' . e(http_build_query(array_filter(['y' => $year, 's' => $sort] + $q)));
$go = fn (array $q): string => 'history.php?' . e(http_build_query(array_filter($q + ['y' => $year, 's' => $sort])));
$words = chronicle_words();

echo "<h3>The city's book</h3>{$said}<div class='book'><nav class='bk-years' aria-label='Years'>";
foreach (array_unique([...array_keys($years), $this_year]) as $y) {
    echo "<a href='history.php?y={$y}'" . ($y === $year ? " aria-current='page'" : '') . ">{$y}</a>";
}
echo "</nav><div class='bk-open'><section class='leaf'><header><h4>" . ($sort === '' ? "The year {$year}" : MCC_HISTORY_SORTS[$sort][0] . ", {$year}") . '</h4><p>' . ($leaves > 1 ? 'Leaf ' . number_format($leaf) . ' of ' . number_format($leaves) : ($total === 0 ? 'A clean leaf' : 'The only leaf so far')) . '</p></header>';
if ($rows === []) {
    echo "<p class='none'>" . e($words['blank'][$sort === '' ? 'all' : $sort]) . ' ' . ($year === $this_year ? 'The ink is wet and the page is ruled.' : 'Whoever kept the book that year had nothing to add.') . '</p>';
}
$month = $day = $drawn = '';
foreach ($rows as $r) {
    if (date('Ym', (int)$r['at']) !== $month) {
        $month = date('Ym', (int)$r['at']);
        echo ($day === '' ? '' : '</div>') . "<h5 class='month'>" . date('F', (int)$r['at']) . '</h5>';
        $day = '';
    }
    if (date('j', (int)$r['at']) !== $day) {
        echo $day === '' ? '' : '</div>';
        $day = date('j', (int)$r['at']);
        echo "<div class='day'><time datetime='" . date('Y-m-d', (int)$r['at']) . "'>" . date('j', (int)$r['at']) . '<small>' . date('S', (int)$r['at']) . '</small></time>';
    }
    $hidden = (int)$r['struck'] > 0;
    $draw = !$hidden && ((int)$r['big'] === 3 || ((int)$r['big'] === 2 && $r['sort'] !== $drawn));                // not the same sketch twice running
    $drawn = $draw ? $r['sort'] : $drawn;
    echo "<p class='b{$r['big']}" . ($hidden ? ' struck' : '') . "'>" . ($draw ? chronicle_sketch((string)$r['sort']) : '')
        . ($hidden ? "<span class='ink' role='img' aria-label='A line that has been inked out'></span>" . ($staff ? " {$r['html']}" : '') : $r['html'])
        . ($staff ? talk_form($go(['p' => $leaf]), "<button class='linkish'>" . ($hidden ? 'Let it be read' : 'Ink it out') . '</button>', ['line' => $r['id']]) : '') . '</p>';
}
echo $day === '' ? '' : '</div>';
if ($leaf === $leaves && $year === $this_year && $rows !== [] && $sort === '') {
    echo "<p class='pen'>" . ui_icon('clock', 20) . ' Here the writing stops, for now.</p>';
}
$open = chronicle_open_firsts(chronicle_firsts_taken());
$blanks = '';
$few = count($rows) < 9 && $leaf === $leaves && $year === $this_year;                  // a leaf with room on it: the lines nobody has filled are the next ones
if ($open !== []) {
    $show = $sort === 'firsts' ? $open : array_slice($open, 0, $few && $total < 40 ? 12 : 5, true);
    $blanks = "<section class='blanks'><h5>Lines left blank</h5><p>Whoever does it first is written here, once, and nobody after them.</p><ul>";
    foreach ($show as $f) {
        $blanks .= "<li><span>The first to {$f[0]} was</span><a href='" . e($f[2]) . "'><i></i>go and see</a></li>";
    }
    $blanks .= '</ul>' . (count($open) > count($show) ? "<p><a href='history.php?y={$year}&amp;s=firsts'>All " . count($open) . ' that nobody has</a></p>' : '') . '</section>';
}
echo $few ? $blanks : '';
echo "<nav class='turn' aria-label='Leaves'>" . ($leaf > 1 ? "<a href='{$go(['p' => $leaf - 1])}' rel='prev'>Turn back</a>" : '<span></span>') . ($leaf > 2 ? "<a href='{$go(['p' => 1])}'>First leaf</a>" : '')
    . ($leaf < $leaves - 1 ? "<a href='{$go(['p' => $leaves])}'>Last leaf</a>" : '') . ($leaf < $leaves ? "<a href='{$go(['p' => $leaf + 1])}' rel='next'>Turn on</a>" : '<span></span>') . '</nav></section>';

// ---- the other side: chapters, this day, the marks, and what nobody has done
echo "<aside class='leaf right'><nav class='chap' aria-label='Chapters'><a href='history.php?y={$year}'" . ($sort === '' ? " aria-current='true'" : '') . '>Everything <b>' . number_format(array_sum($by)) . '</b></a>';
foreach (MCC_HISTORY_SORTS as $k => [$name]) {
    echo "<a href='history.php?y={$year}&amp;s={$k}'" . ($sort === $k ? " aria-current='true'" : '') . ">{$name} <b>" . number_format($by[$k] ?? 0) . '</b></a>';
}
echo '</nav><section><h5>On this day</h5>';
foreach ($then as $r) {
    echo "<p><i>{$r['yr']}.</i> {$r['html']}</p>";
}
$first = (int)array_key_first($years);
echo $then !== [] ? '' : '<p>' . ($first === 0 || $first === $this_year ? 'There has only been one ' . date('j F', $now) . ' here, and this is it. Next year this corner will say what became of it.' : 'Nothing was ever written on ' . date('j F', $now) . '. It is a quiet date, or it was.') . '</p>';
echo '</section>';
if ($best !== []) {
    $best = array_column($best, null, 'board');
    echo "<section class='marks'><h5>Marks to beat</h5><dl>";
    foreach ($words['best'] as $board => [$name, $type]) {
        if (isset($best[$board])) {
            $b = $best[$board];
            $who = (int)$b['who'];
            echo "<dt>{$name}</dt><dd><b>" . ($type === 'm' ? money_formatter((int)$b['value']) : number_format((int)$b['value'])) . '</b> ' . ($who === 0 ? '' : (isset($names[$who]) ? "<a href='viewuser.php?u={$who}'>" . e($names[$who]) . '</a>, ' : 'somebody, ')) . date('j M Y', (int)$b['at']) . '</dd>';
        }
    }
    echo '</dl></section>';
}
echo $few ? '' : $blanks;
echo "<section><p class='see'>The names of the first hundred are cut in <a href='founders.php'>the founders' wall</a>. This week's news is in <a href='newspaper.php'>the paper</a>.</p></section></aside></div></div>";
chronicle_soon();
$h->endpage();
