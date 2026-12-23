<?php
declare(strict_types=1);
/**
 * LMCodes: the Wire, the city's live news.
 *
 *   wire.php                 the feed; kind= shows one kind, before= goes back
 *   wire.php?go=1            the place to go to while something is over the city (engine/mods/Tonight.php)
 *   wire.php?after=120       only the lines newer than 120, as bare list items, for js/shell/wire.js
 */
global $db, $ir, $userid, $h;
if (isset($_GET['after'])) {
    $nohdr = true;
}
require_once('globals.php');
const WIRE_PAGE = 30;
$kind = in_choice('kind', array_keys(MCC_WIRE_KINDS), '', $_GET);
if (isset($_GET['after'])) {
    header('Content-Type: text/html; charset=iso-8859-1');
    header('Cache-Control: no-store');
    exit(wire_items(wire_lines(50, in_int('after', 0, $_GET), $kind), isset($_GET['days'])));
}
if (isset($_GET['go'])) {
    $said = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $said = link_token_ok() ? tonight_act($userid, in_str('mark', 24, '', $_POST), in_int('part', 0, $_POST), in_int('way', -1, $_POST)) : play_expired();
    }
    echo tonight_page($ir, $said);
    $h->endpage();
    exit;
}
$before = in_int('before', 0, $_GET);
$lines = wire_lines(WIRE_PAGE + 1, 0, $kind, $before);
$more = count($lines) > WIRE_PAGE;
$lines = array_slice($lines, 0, WIRE_PAGE);
$tail = $kind !== '' ? "&amp;kind={$kind}" : '';

echo "<h3>The Wire</h3><div class='wire-page'><div class='wire-main'><nav class='wire-kinds' aria-label='Kinds of news'><a href='wire.php'" . ($kind === '' ? " class='on' aria-current='page'" : '') . '>Everything</a>';
foreach (MCC_WIRE_NAMES as $k => $name) {
    echo "<a href='wire.php?kind={$k}'" . ($k === $kind ? " class='on' aria-current='page'" : '') . '>' . ui_icon(MCC_WIRE_KINDS[$k], 16) . "{$name}</a>";
}
echo '</nav>';
if ($before > 0) {
    echo "<p class='wire-back'><a href='wire.php" . ($kind !== '' ? "?kind={$kind}" : '') . "'>Back to the latest</a></p>"
        . ($lines ? "<ol class='wire long'>" . wire_items($lines, true) . '</ol>' : "<p class='quiet'>Nothing older than that.</p>");
} else {
    echo wire_live($lines, $kind, true, WIRE_PAGE * 3);
}
if ($more) {
    echo "<p class='wire-more'><a class='btn ghost' href='wire.php?before={$lines[WIRE_PAGE - 1]['id']}{$tail}'>Older news</a></p>";
}
echo "</div><aside class='wire-side'>" . happening_html();
$ahead = array_slice(array_filter(happenings_ahead(6), fn (array $x): bool => $x['from'] > time()), 1, 4);
if ($ahead && happening_next() !== null) {
    echo "<h4>After that</h4><ul class='hap-list'>";
    foreach ($ahead as $x) {
        $day = date('Y-m-d', $x['from']) === date('Y-m-d') ? 'Today' : (date('Y-m-d', $x['from']) === date('Y-m-d', strtotime('tomorrow')) ? 'Tomorrow' : date('l', $x['from']));
        echo '<li>' . ui_icon($x['icon'], 18) . "<span><b>{$x['name']}</b><small>" . implode('. ', $x['rules']) . ".</small></span><small>{$day}<br />" . date('H:i', $x['from']) . '</small></li>';
    }
    echo "</ul><p class='quiet'><small>Times are the city&#39;s clock. It is " . date('H:i') . ' now.</small></p>';
}
echo '</aside></div>';
$h->endpage();
