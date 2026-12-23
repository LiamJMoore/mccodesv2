<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: the guide. ?t=<topic> shows one page of it, ?q= looks for a word. The words are in engine/guide/topics.php.
 */
if (isset($_GET['pop'])) {                     // one topic by itself, for the "How this works" box (js/shell/palette.js). Nothing of the player's is in it
    $MCC_BOOT = 'public';
    require __DIR__ . '/engine/boot.php';
    session_write_close();
    $key = in_choice('t', array_keys(guide_topics()), '', $_GET);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code(empty($_SESSION['loggedin']) ? 401 : ($key === '' ? 404 : 200));
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo empty($_SESSION['loggedin']) || $key === '' ? '' : mb_convert_encoding(guide_box($key, basename((string)parse_url((string)($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_PATH))), 'UTF-8', 'Windows-1252');
    exit;
}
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
    echo guide_words($x) . "<p class='gd-go'>" . guide_doors($x) . "</p><nav class='gd-turn' aria-label='Turn the page'>";
    foreach ([-1 => 'Before', 1 => 'Next'] as $by => $word) {
        $k = $keys[$at + $by] ?? null;
        echo $k === null ? '<span></span>' : "<a href='helptutorial.php?t={$k}'><small>{$word}</small><b>{$topics[$k]['title']}</b></a>";
    }
    echo '</nav></article></div>';
    $h->endpage();
    exit;
}
$said = guide_act($ir);
$q = trim(in_str('q', 32, '', $_GET));
echo "<h3>The guide</h3><p class='lede'>You have arrived in a city that is not sorry to see you. Here is how it works, a page at a time.</p>{$said}
<form class='gd-ask' action='helptutorial.php' role='search'><label class='sr' for='gd-q'>A word to look for</label><input id='gd-q' type='text' enterkeyhint='search' name='q' value='" . e($q) . "' maxlength='32' placeholder='Heat, bail, will' /><button>Look it up</button></form>";
if ($q !== '') {
    $found = guide_find($q, 12, true);
    echo "<section class='gd-found' aria-live='polite'><h4>" . ($found === [] ? 'Nothing under &ldquo;' . e($q) . '&rdquo;' : count($found) . (count($found) === 1 ? ' answer' : ' answers')) . '</h4>';
    foreach ($found as $f) {
        echo "<a href='helptutorial.php?t={$f['key']}'><b>" . e($f['name']) . '</b><span>' . e($f['say']) . '</span></a>';
    }
    echo ($found === [] ? "<p>Try another word, or ask <a href='tickets.php'>staff</a>. They answer.</p>" : '') . '</section>';
}
echo guide_card($ir, 'helptutorial.php', false) . "<div class='gd-index'>";
foreach ($groups as $group => $list) {
    echo "<section><h4>{$group}</h4><ul>";
    foreach ($list as $key => $x) {
        echo "<li><a href='helptutorial.php?t={$key}'>" . ui_icon($x['icon'], 20) . "<span>{$x['title']}</span></a></li>";
    }
    echo '</ul></section>';
}
echo "</div><p class='quiet'>There are also <a href='gamerules.php'>the rules</a>, which are shorter than you fear, and <a href='tickets.php'>staff</a>, who answer.</p>";
$h->endpage();
