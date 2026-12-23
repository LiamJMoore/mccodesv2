<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: every gang war in the city.
 */
global $ir, $h;
require_once('globals.php');

gang_wars_settle();
$wars = gang_all_wars();
$mine = (int)$ir['gang'];
echo "<div class='wars'><h3>Gang wars</h3><p class='lede'>Seven days, the better score wins, and whatever was staked goes to the winner. A gang that runs out of respect is finished sooner.</p>";
if (!$wars) {
    echo "<p class='wars-none'>" . ui_icon('flag', 28) . "<span>There are no gang wars in progress.</span></p>";
}
echo '<ol>';
foreach ($wars as $w) {
    $sides = [];
    foreach ([['warDECLARER', 'declarer', 'drespect', 'a_score'], ['warDECLARED', 'defender', 'frespect', 'b_score']] as [$id, $name, $respect, $score]) {
        $sides[] = ['id' => (int)$w[$id], 'name' => gang_plain($w[$name]), 'respect' => max(0, (int)$w[$respect]), 'score' => (int)$w[$score]];
    }
    [$a, $b] = $sides;
    $share = $a['score'] + $b['score'] > 0 ? (int)round(100 * $a['score'] / ($a['score'] + $b['score'])) : 50;
    $pot = (int)$w['stake'] * (1 + (int)$w['met']);
    $side = fn (array $s): string => gang_crest($s['id'], $s['name'], '', 52) . "<span><a href='gangs.php?action=view&amp;ID={$s['id']}'>" . e($s['name'] !== '' ? $s['name'] : "Gang {$s['id']}") . "</a><b class='wars-score'>{$s['score']}</b><small>" . number_format($s['respect']) . ' respect' . ($s['id'] === $mine ? ', your gang' : '') . '</small></span>';
    echo "<li><div class='wars-a'>" . $side($a) . "</div><span class='wars-vs'>declared war on<small>" . date('j M Y', (int)$w['warTIME']) . '</small><small>' . ((int)$w['ends'] > 0 ? 'ends ' . date('j M, H:i', (int)$w['ends']) : 'no end set') . '</small>' . ($pot > 0 ? '<small>' . money_formatter($pot) . ' staked</small>' : '') . "</span><div class='wars-b'>" . $side($b) . "</div>
<span class='bar' role='img' aria-label='{$a['score']} points to {$b['score']}'><i style='--v:{$share}%'></i></span></li>";
}
$nights = siege_list(8);
echo '</ol>' . ($nights !== '' ? "<section class='precincts'><h4>Nights over a precinct</h4>{$nights}<p><a href='siege.php'>Call one</a></p></section>" : "<p><a href='siege.php'>Nights over a precinct</a> are fought in an evening, and count in a war.</p>") . '</div>';
$h->endpage();
