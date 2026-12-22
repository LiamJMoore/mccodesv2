<?php
declare(strict_types=1);
/**
 * MCCodes engine v4: the player API. Read-only JSON. Every question it answers is a line of MCC_API_DOCS (engine/mods/Api.php),
 * and apidocs.php shows that list to players with a button to try each one.
 *
 *   api.php?do=wire&limit=5            facts about the city                       (no key needed)
 *   api.php?do=me&key=...              everything about yourself the key may read
 *   api.php?do=notifications, do=live  the bell and the sidebar's figures         (logged-in browser only)
 *
 * A key comes from apidocs.php or apikey.php. It may also be sent as the header  X-Api-Key: ...  which keeps it out of server logs.
 * Every answer is {"ok": true, "data": ...} or {"ok": false, "error": "..."}.
 */
$MCC_BOOT = 'public';
require __DIR__ . '/engine/boot.php';
global $db, $set;

function api_send(int $status, array $body): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    // the game's text is ISO-8859-1; JSON must be UTF-8
    array_walk_recursive($body, function (&$v) {
        if (is_string($v) && preg_match('//u', $v) !== 1) {
            $v = function_exists('mb_convert_encoding') ? mb_convert_encoding($v, 'UTF-8', 'ISO-8859-1') : (string)iconv('ISO-8859-1', 'UTF-8//IGNORE', $v);
        }
    });
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}
if ((int)($set['engine_schema'] ?? 0) < schema_latest()) {
    schema_upgrade();
}
// A tool that runs in a web page may read answers given to a key, or to anybody. The browser's own login never travels with such a request.
$key = (string)($_SERVER['HTTP_X_API_KEY'] ?? in_str('key', 64, '', $_GET));
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: X-Api-Key');
    header('Access-Control-Allow-Methods: GET');
    header('Access-Control-Max-Age: 86400');
    http_response_code(204);
    exit;
}
$do = in_choice('do', [...array_keys(MCC_API_DOCS), 'notifications', 'live'], '', $_GET);
if ($do === '') {
    api_send(400, ['ok' => false, 'error' => 'Say what you want with ?do= : ' . implode(', ', array_keys(MCC_API_DOCS)) . '. apidocs.php explains each.']);
}
$needs = MCC_API_DOCS[$do]['needs'] ?? 'login';
if ($key !== '' || $needs === '') {
    header('Access-Control-Allow-Origin: *');
}
// who is asking: a key, a logged-in browser, or anybody
$me = 0;
$scopes = [];
if ($key !== '') {
    [$me, $scopes] = api_key_open($key);
    if ($me === 0) {
        api_send(401, ['ok' => false, 'error' => 'That key is not valid. Make one at apidocs.php.']);
    }
    if ($me === -1) {
        header('Retry-After: ' . (60 - time() % 60));
        api_send(429, ['ok' => false, 'error' => 'Too many requests: a key may make ' . MCC_API_PER_MINUTE . ' a minute.']);
    }
} elseif (!empty($_SESSION['loggedin']) && !empty($_SESSION['userid'])) {
    $me = (int)$_SESSION['userid'];
    $scopes = array_keys(MCC_API_SCOPES);
} elseif (!api_guest_ok((string)($_SERVER['REMOTE_ADDR'] ?? ''))) {
    header('Retry-After: ' . (60 - time() % 60));
    api_send(429, ['ok' => false, 'error' => 'Too many requests: without a key the limit is ' . MCC_API_GUEST_MINUTE . ' a minute.']);
}
session_write_close();          // nothing below changes the session: let the player's other requests through
if ($me > 0 && (int)$db->value('SELECT `fedjail` FROM `users` WHERE `userid` = ?', [$me], 1) > 0) {
    api_send(403, ['ok' => false, 'error' => 'This account cannot use the API.']);
}
if ($me <= 0 && $needs !== '') {
    api_send(401, ['ok' => false, 'error' => 'This needs a key (apidocs.php), sent as ?key= or as the X-Api-Key header.']);
}
if (isset(MCC_API_SCOPES[$needs]) && !in_array($needs, $scopes, true)) {
    api_send(403, ['ok' => false, 'error' => "This key may not read that. It needs \"{$needs}\", which you choose when you make a key."]);
}
switch ($do) {
    case 'live':
        // what the page's sidebar shows, for js/live.js to keep fresh; logged-in browser only
        if ($key !== '') {
            api_send(403, ['ok' => false, 'error' => 'This is for the logged-in game page only; use do=me.']);
        }
        if (!empty(get_site_settings()['use_timestamps_over_crons'])) {
            // a player watching one page still gets their energy back: the timed updates run from here too
            define('SILENT_CRONS', true);
            try {
                require_once __DIR__ . '/crons/cronless_crons.php';
            } catch (Throwable) {
            }
        }
        api_send(200, ['ok' => true, 'data' => api_live($me)]);
    case 'notifications':
        if ($key !== '') {
            api_send(403, ['ok' => false, 'error' => 'Notifications are for the logged-in game page only; use do=me for the unread counts.']);
        }
        api_send(200, ['ok' => true, 'data' => notify_summary($me)]);
}
$data = api_answer($do, $me, $scopes);
api_send($data === null ? 404 : 200, $data === null ? ['ok' => false, 'error' => $do === 'player' ? 'There is no such player.' : 'There is nothing by that name.'] : ['ok' => true, 'data' => $data]);
