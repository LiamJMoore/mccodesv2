<?php
declare(strict_types=1);
/**
 * Trench Wars, engine v4: a player's API key, and what can be asked with it.
 */
global $db, $ir, $userid, $h, $set;
require_once('globals.php');
$shown = null;
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['create', 'revoke'], '', $_POST);
    if (!verify_csrf_code('apikey', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'create') {
        $shown = api_key_create($userid);
    } elseif ($do === 'revoke') {
        api_key_revoke($userid);
        $said = play_outcome('info', 'Key revoked', 'Anything using it has stopped working.');
    }
}
$info = api_key_info($userid);
$token = request_csrf_code('apikey');
$base = 'https://' . determine_game_urlbase() . '/api.php';
$key = "<svg viewBox='0 0 132 60' width='132' height='60' aria-hidden='true'><path d='M30 6a24 24 0 1 0 23 31h33l7 -7l7 7l7 -7l7 7h7l9 -9l-8 -8H53A24 24 0 0 0 30 6zM21 22a8 8 0 1 1 0 16a8 8 0 0 1 0 -16z' fill-rule='evenodd' fill='" . ($info === null ? 'none' : '#E3B53A') . "' stroke='" . ($info === null ? '#5C5A55' : '#A67A17') . "' stroke-width='2'" . ($info === null ? " stroke-dasharray='5 4'" : '') . '/></svg>';
echo "<h3>Your API key</h3><p class='lede'>A key lets a tool of yours read your game: a stats tracker, a chat bot, a widget on your phone. It can only read. It can never spend, send or change anything.</p>{$said}";
if ($shown !== null) {
    echo "<section class='fresh-key'><label for='newkey'><b>Your new key.</b> Copy it now: it is shown once and cannot be recovered.</label><div><input type='text' id='newkey' readonly='readonly' value='{$shown}' /><button type='button' data-copy='newkey'>Copy</button></div></section>";
}
echo "<section class='key-card'>{$key}<div>";
if ($info === null) {
    echo '<h4>You do not have a key</h4><p>Make one and give it to your tool. You can take it back whenever you like.</p></div>' . play_form('apikey.php', 'apikey', '<button>Create a key</button>', ['do' => 'create'], '', $token);
} else {
    echo '<h4>Your key works</h4><p>Made ' . date('j M Y, H:i', (int)$info['created']) . '. ' . ((int)$info['calls'] > 0 ? 'Used ' . number_format((int)$info['calls']) . ' time' . ((int)$info['calls'] === 1 ? '' : 's') . ', last on ' . date('j M Y, H:i', (int)$info['last_used']) . '.' : 'Not used yet.') . "</p></div><div class='key-do'>"
        . play_form('apikey.php', 'apikey', "<button class='ghost'>Replace with a new key</button>", ['do' => 'create'], '', $token) . play_form('apikey.php', 'apikey', "<button class='ghost'>Revoke the key</button>", ['do' => 'revoke'], '', $token) . '</div>';
}
echo "</section><p class='quiet'>Anyone who has the key can see your money and stats, so treat it like a password. Replacing it stops the old one at once.</p>
<h4>What you can ask for</h4><dl class='asks'>";
foreach (['do=me' => [true, 'Everything about you: money, bars, stats, counters, medals.'], 'do=player&amp;id=12' => [true, 'What another player&#39;s profile shows.'], 'do=top&amp;by=level' => [false, 'A leaderboard. <code>by</code> can be ' . implode(', ', array_keys(MCC_API_TOP)) . '.'],
          'do=hitlist' => [false, 'Players with a bounty on their head.'], 'do=game' => [false, 'The game as a whole: players, who is online, money about.']] as $ask => [$needs, $gives]) {
    echo "<div><dt><code>api.php?{$ask}</code></dt><dd>{$gives} <span class='tag" . ($needs ? ' gold' : '') . "'>" . ($needs ? 'Needs your key' : 'Open to anyone') . '</span></dd></div>';
}
echo "</dl><h4>How to ask</h4><p>Send the key as the request header <code>X-Api-Key</code>. Adding <code>&amp;key=YOUR_KEY</code> to the address works too, but addresses get written down in places headers do not. A key may ask " . MCC_API_PER_MINUTE . " times a minute.</p>
<pre class='term'>curl -H \"X-Api-Key: YOUR_KEY\" \"" . e($base) . "?do=me\"\n\n{\"ok\": true, \"data\": { ... }}\n{\"ok\": false, \"error\": \"...\"}</pre>
<p><a href='record.php'>Your record and the leaderboards</a></p>";
$h->endpage();
