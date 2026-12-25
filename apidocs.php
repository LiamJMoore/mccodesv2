<?php
declare(strict_types=1);
/**
 * LMCodes: the API, for players who build things. Keys, and everything api.php answers with a button to try it.
 */
global $h, $ir, $userid;
require_once('globals.php');
$said = api_keys_act($userid);
$base = 'https://' . determine_game_urlbase() . '/api.php';

/** One question and its form. js/page/apidocs.js runs it here; without it the answer opens as a page of its own. */
$entry = function (string $do, array $d): string {
    $fields = '';
    foreach ($d['with'] ?? [] as $name => [$example, $words]) {
        $fields .= "<label for='{$do}-{$name}'><code>{$name}</code> <span>" . e($words) . "</span></label><input type='text' id='{$do}-{$name}' name='{$name}' value='" . e($example) . "' maxlength='20' autocomplete='off' />";
    }
    $needs = $d['needs'];
    return "<li id='do-{$do}'><div class='ask'><h5><code>{$do}</code></h5><p>" . e($d['gives']) . "</p><p class='needs'>" . ($needs === '' ? 'No key needed' : ($needs === 'key' ? 'Any key' : 'A key that may read: ' . strtolower(MCC_API_SCOPES[$needs][0]))) . "</p></div>
        <form action='api.php' method='get' target='_blank' data-try><input type='hidden' name='do' value='{$do}' />{$fields}<button class='ghost'>Try it</button></form><div class='answer' aria-live='polite'></div></li>";
};
$public = $private = '';
foreach (MCC_API_DOCS as $do => $d) {
    if ($d['needs'] === '') {
        $public .= $entry($do, $d);
    } else {
        $private .= $entry($do, $d);
    }
}
echo "<h3>Build something</h3>{$said}<p class='lede'>A stats tracker, a chat bot, a price list for your gang, a widget for your phone. The game answers questions as JSON, and this page is all of them.</p>
<div class='api-top'>" . api_keys_panel($userid, 'apidocs.php') . "<section class='rules'><h4>How to ask</h4><pre><code>GET " . e($base) . "?do=bars
X-Api-Key: <i>your key</i></code></pre><p>You can also put the key in the address as <code>&amp;key=</code>, but then it ends up in logs and histories. Use the header if your tool can.</p>
<p>The answer is <code>{\"ok\": true, \"data\": ...}</code>, or <code>{\"ok\": false, \"error\": \"...\"}</code> with a sentence saying what went wrong. Names and texts are plain text, not HTML: escape them before you show them.</p>
<h4>What to know</h4><ul><li>A key reads. It cannot spend, send or change anything.</li><li>It reads your own account only, and only what you ticked. Of anybody else it sees what their profile shows.</li><li>" . MCC_API_PER_MINUTE . " questions a minute for each key, " . MCC_API_GUEST_MINUTE . " without one. After that the answer is 429, with <code>Retry-After</code> in seconds.</li><li>Anybody who has your key can read what it reads. If it gets out, take it back. A new password ends every key.</li><li>Nothing here plays for you, and a tool that presses buttons is against <a href='gamerules.php'>the rules</a>.</li></ul></section></div>
<section><h4>About the city</h4><p>Anybody can ask these. Trying them here uses your login, not a key.</p><ol class='asks'>{$public}</ol></section>
<section><h4>About you</h4><p>What you see here is what a key with that permission would get.</p><ol class='asks'>{$private}</ol></section>";
$h->endpage();
