<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: the guide. ?t=<topic> shows one page of it. The words are in engine/guide/topics.php.
 */
global $ir, $userid, $h, $set;
require_once('globals.php');
$topics = guide_topics();
$t = in_choice('t', array_keys($topics), '', $_GET);
$groups = [];
foreach ($topics as $key => $x) {
    $groups[$x['group']][$key] = $x;
}
if ($t !== '') {
    $x = $topics[$t];
    $keys = array_keys($topics);
    $at = (int)array_search($t, $keys, true);
    echo "<div class='gd'><nav class='gd-side' aria-label='The guide'><a class='all' href='helptutorial.php'>All topics</a>";
    foreach ($groups[$x['group']] as $key => $g) {
        echo "<a href='helptutorial.php?t={$key}'" . ($key === $t ? " class='on' aria-current='page'" : '') . ">{$g['title']}</a>";
    }
    echo "</nav><article><p class='gd-group'>{$x['group']}</p><header>" . ui_icon($x['icon'], 44) . "<h3>{$x['title']}</h3></header>";
    foreach ($x['text'] as $i => $p) {
        echo $i === 0 ? "<p class='first'>{$p}</p>" : "<p>{$p}</p>";
    }
    if (!empty($x['facts'])) {
        echo "<dl class='gd-facts'>";
        foreach ($x['facts'] as $what => $n) {
            echo "<div><dt>{$what}</dt><dd>{$n}</dd></div>";
        }
        echo '</dl>';
    }
    echo "<p class='gd-go'>";
    $first = true;
    foreach ($x['go'] as $href => $label) {
        if (is_file(__DIR__ . '/' . $href)) {
            echo "<a class='btn" . ($first ? '' : ' ghost') . "' href='{$href}'>{$label}</a>";
            $first = false;
        }
    }
    echo "</p><nav class='gd-turn' aria-label='Turn the page'>";
    foreach ([-1 => 'Before', 1 => 'Next'] as $by => $word) {
        $k = $keys[$at + $by] ?? null;
        echo $k === null ? '<span></span>' : "<a href='helptutorial.php?t={$k}'><small>{$word}</small><b>{$topics[$k]['title']}</b></a>";
    }
    echo '</nav></article></div>';
    $h->endpage();
    exit;
}
$said = guide_act($ir);
echo "<h3>The guide</h3><p class='lede'>You have arrived in a city that is not sorry to see you. Here is how it works, a page at a time.</p>{$said}" . guide_card($ir, 'helptutorial.php', false) . "<div class='gd-index'>";
foreach ($groups as $group => $list) {
    echo "<section><h4>{$group}</h4><ul>";
    foreach ($list as $key => $x) {
        echo "<li><a href='helptutorial.php?t={$key}'>" . ui_icon($x['icon'], 20) . "<span>{$x['title']}</span></a></li>";
    }
    echo '</ul></section>';
}
echo "</div><p class='quiet'>There are also <a href='gamerules.php'>the rules</a>, which are shorter than you fear, and <a href='tickets.php'>staff</a>, who answer.</p>";
$h->endpage();
