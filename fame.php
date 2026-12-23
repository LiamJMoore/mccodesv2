<?php
declare(strict_types=1);
/**
 * LMCodes: fame. The front of a theatre: the three best known names over the door, the rest on the bill.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$f = fame_of($userid);
$next = fame_next($f['total']);
$now = fame_reputation($f['total']);
$top = fame_top(20);
people_prime(array_column($top, 'userid'));
echo "<h3>Fame</h3><p class='lede'>How well known you are. It comes from what you do. It cannot be bought or sent, and it buys nothing.</p>";
if ($top) {
    echo "<section class='house'><ol class='stars s" . min(3, count($top)) . "'>";
    foreach (array_slice($top, 0, 3) as $i => $t) {
        echo "<li class='p" . ($i + 1) . "'><a href='viewuser.php?u={$t['userid']}'><span class='frame'>" . art_face_img((int)$t['userid'], $i === 0 ? 132 : 100) . "</span><b>" . plate_name((int)$t['userid'], (string)$t['username']) . '</b><span>' . e(fame_reputation((int)$t['fame'])) . '</span></a><i class="block"><em>' . ($i + 1) . '</em>' . number_format((int)$t['fame']) . ' fame</i></li>';
    }
    echo '</ol></section>';
}
// where you stand: every reputation there is, with you marked against it
echo "<section class='you'><div class='yours'><p>Your fame</p><b>" . number_format($f['total']) . '</b><span>' . e($now) . "</span></div><ol class='rungs'>";
$names = array_keys(MCC_REPUTATIONS);
foreach ($names as $i => $at) {
    $to = $names[$i + 1] ?? null;
    $part = $to === null ? ($f['total'] >= $at ? 100 : 0) : max(0, min(100, (int)floor(($f['total'] - $at) / ($to - $at) * 100)));
    echo '<li' . (MCC_REPUTATIONS[$at] === $now ? " class='on' aria-current='true'" : ($f['total'] >= $at ? " class='was'" : '')) . '><b>' . e(MCC_REPUTATIONS[$at]) . "</b><i class='bar'><i style='--v:{$part}%'></i></i><small>" . ($at === 0 ? 'Everybody starts here' : number_format($at)) . '</small></li>';
}
echo '</ol><p class="next">' . ($next === null ? 'There is nothing above you.' : e($next['name']) . ' is ' . number_format($next['need']) . ' away.') . "</p></section>
<div class='bill'><section><h4>Where yours comes from</h4><ul class='from'>";
usort($f['parts'], fn (array $a, array $b): int => $b[3] <=> $a[3]);
$none = array_filter($f['parts'], fn (array $p): bool => $p[1] === 0);
$f['parts'] = array_slice($f['parts'], 0, max(4, count($f['parts']) - count($none)));
$none = array_slice($none, -max(0, count(MCC_FAME_POINTS) + 1 - count($f['parts'])));
$most = max(1, $f['parts'][0][3]);
foreach ($f['parts'] as [$label, $n, $each, $fame]) {
    echo '<li><span>' . e($label) . ' <small>' . number_format($n) . " at {$each} each</small></span><b>" . number_format($fame) . "</b><i class='bar'><i style='--v:" . (int)round($fame / $most * 100) . "%'></i></i></li>";
}
echo '</ul>';
if ($none) {
    usort($none, fn (array $a, array $b): int => $b[2] <=> $a[2]);
    echo '<details class="more"><summary>' . count($none) . " more things count</summary><ul class='from'>" . implode('', array_map(fn (array $p): string => '<li><span>' . e($p[0]) . "</span><small>{$p[2]} each</small></li>", $none)) . '</ul></details>';
}
echo "<p class='quiet'>It used to count six things. Now it is nearly everything, so some places have moved. Nobody lost any.</p></section><section><h4>The most famous</h4>";
if (count($top) > 3) {
    echo "<ol class='people' start='4'>";
    foreach (array_slice($top, 3) as $i => $t) {
        echo people_row($t, e(fame_reputation((int)$t['fame'])) . ', level ' . (int)$t['level'], '<b>' . number_format((int)$t['fame']) . '</b>', "<b class='num'>" . ($i + 4) . '</b>', (int)$t['userid'] === $userid);
    }
    echo '</ol>';
} else {
    echo $top ? "<p class='quiet'>Everybody anybody has heard of is up there already. There is room on the bill.</p>" : talk_empty('star', 'Nobody is famous yet', "A few <a href='criminal.php'>crimes</a> would put you at the top of the bill.");
}
echo '</section></div>';
$h->endpage();
