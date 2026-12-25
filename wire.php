<?php
declare(strict_types=1);
/**
 * LMCodes: the Wire, the city's live news.
 *
 *   wire.php                 the feed: players and the city, and a line about residents here and there; kind= shows one kind, before= goes back
 *   wire.php?who=players     what players did and nothing else, or residents, or all for everybody
 *   wire.php?since=170000    what there was since then, for somebody who has been away (engine/mods/CityDigest.php)
 *   wire.php?go=1            the place to go to while something is over the city (engine/mods/Tonight.php)
 *   wire.php?after=120       only the lines newer than 120, as bare list items, for js/shell/wire.js; kind=heist.city leaves residents out
 */
global $db, $ir, $userid, $h;
if (isset($_GET['after'])) {
    $nohdr = true;
}
require_once('globals.php');
const WIRE_PAGE = 30;
$kind = in_choice('kind', array_keys(MCC_WIRE_KINDS), '', $_GET);
if (isset($_GET['after'])) {
    [$kind, $who] = explode('.', in_str('kind', 24, '', $_GET), 2) + [1 => ''];
    header('Content-Type: text/html; charset=iso-8859-1');
    header('Cache-Control: no-store');
    $lines = wire_lines(50, in_int('after', 0, $_GET), $kind, 0, $who === 'city' ? 'city' : '');
    isset($_GET['days']) ? people_prime(wire_whose($lines)) : null;      // the page of the Wire has names in their colours, the short list at home has not
    exit(wire_items($lines, isset($_GET['days'])));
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
$since = in_int('since', 0, $_GET);
if ($since > 0 && $since < time()) {
    unset($_SESSION['away_from']);
    $far = time() - MCC_DIGEST_BACK;
    echo '<h3>While you were out</h3><p>' . ($since < $far ? 'The best of the last two weeks. Before that is history.' : 'The best of it since ' . date('H:i \\o\\n l j F', $since) . '.') . '</p>' . city_digest($since, $userid, '', true) . tale_since($since, 4) . "<p><a href='wire.php'>Everything on the Wire</a></p>";
    $h->endpage();
    exit;
}
$who = in_choice('who', ['players', 'residents', 'all'], '', $_GET);
$before = in_int('before', 0, $_GET);
if ($who === '') {
    $lines = wire_first(WIRE_PAGE, $kind, $before, $next);
} else {
    $lines = wire_lines(WIRE_PAGE + 1, 0, $kind, $before, $who);
    $next = count($lines) > WIRE_PAGE ? (int)$lines[WIRE_PAGE - 1]['id'] : 0;
    $lines = array_slice($lines, 0, WIRE_PAGE);
}
people_prime(wire_whose($lines));
$to = fn (string $kind, string $who): string => 'wire.php' . (($q = http_build_query(array_filter(['kind' => $kind, 'who' => $who]), '', '&amp;')) !== '' ? "?{$q}" : '');
$here = $to($kind, $who);

echo "<h3>The Wire</h3><div class='wire-page'><div class='wire-main'><nav class='wire-kinds' aria-label='Kinds of news'><a href='{$to('', $who)}'" . ($kind === '' ? " class='on' aria-current='page'" : '') . '>Everything</a>';
foreach (MCC_WIRE_NAMES as $k => $name) {
    echo "<a href='{$to($k, $who)}'" . ($k === $kind ? " class='on' aria-current='page'" : '') . '>' . ui_icon(MCC_WIRE_KINDS[$k], 16) . "{$name}</a>";
}
echo "</nav><p class='wire-who'>";
foreach (['' => 'Players first', 'players' => 'Players only', 'residents' => 'Residents', 'all' => 'Everybody'] as $k => $name) {
    echo " <a href='{$to($kind, $k)}'" . ($k === $who ? " class='on' aria-current='true'" : '') . ">{$name}</a>";
}
echo '</p>';
if ($before > 0) {
    echo "<p class='wire-back'><a href='{$here}'>Back to the latest</a></p>"
        . ($lines ? "<ol class='wire long'>" . wire_items($lines, true) . '</ol>' : "<p class='quiet'>Nothing older than that.</p>");
} elseif ($who === 'players' || $who === 'residents') {              // not a live one
    echo $lines ? "<ol class='wire long'>" . wire_items($lines, true) . '</ol>' : "<p class='quiet'>Not a word from them.</p>";
} else {
    echo wire_live($lines, $kind . ($who === '' ? '.city' : ''), true, WIRE_PAGE * 3);
}
if ($next > 0) {
    echo "<p class='wire-more'><a class='btn ghost' href='{$here}" . (str_contains($here, '?') ? '&amp;' : '?') . "before={$next}'>Older news</a></p>";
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
