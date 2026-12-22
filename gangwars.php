<?php
declare(strict_types=1);
/**
 * MCCodes engine v4: every gang war in the city.
 */
global $ir, $h;
require_once('globals.php');

$wars = gang_all_wars();
$mine = (int)$ir['gang'];
echo "<div class='wars'><h3>Gang wars</h3><p class='lede'>Two gangs, one pot of respect. Each fight moves some of it across.</p>";
if (!$wars) {
    echo "<p class='wars-none'>" . ui_icon('flag', 28) . "<span>There are no gang wars in progress.</span></p>";
}
echo '<ol>';
foreach ($wars as $w) {
    $sides = [];
    foreach ([['warDECLARER', 'declarer', 'drespect'], ['warDECLARED', 'defender', 'frespect']] as [$id, $name, $respect]) {
        $sides[] = ['id' => (int)$w[$id], 'name' => gang_plain($w[$name]), 'respect' => max(0, (int)$w[$respect])];
    }
    [$a, $b] = $sides;
    $share = $a['respect'] + $b['respect'] > 0 ? (int)round(100 * $a['respect'] / ($a['respect'] + $b['respect'])) : 50;
    $side = fn (array $s): string => gang_crest($s['id'], $s['name'], '', 52) . "<span><a href='gangs.php?action=view&amp;ID={$s['id']}'>" . e($s['name'] !== '' ? $s['name'] : "Gang {$s['id']}") . '</a><small>' . number_format($s['respect']) . ' respect' . ($s['id'] === $mine ? ', your gang' : '') . '</small></span>';
    echo "<li><div class='wars-a'>" . $side($a) . "</div><span class='wars-vs'>declared war on<small>" . date('j M Y', (int)$w['warTIME']) . "</small></span><div class='wars-b'>" . $side($b) . "</div>
<span class='bar' role='img' aria-label='" . e($a['name']) . " hold {$share}% of the respect between them'><i style='--v:{$share}%'></i></span></li>";
}
echo '</ol></div>';
$h->endpage();
