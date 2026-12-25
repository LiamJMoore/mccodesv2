<?php
declare(strict_types=1);

/**
 * LMCodes: a press of a button, and what became of it. js/play.js gives each one a number (the header X-MCC-Press). The first
 * request to arrive with that number is dealt with and the card it made is kept for half an hour; any other with the same number
 * does nothing, and is shown that card. So a press that is sent twice, by a browser, a phone changing masts or a player, counts once.
 *
 * When no answer comes back, js/lost.js asks sent.php what happened. A press that has not arrived by then is given up in the same
 * breath (one INSERT decides it), so "it never arrived" stays true even if the request turns up a minute later.
 * With no script there is no number, and the one-use codes in the forms (verify_csrf_code) keep a press from counting twice.
 */
const MCC_PRESS_KEPT = 1800;              // seconds the answer is kept
const MCC_PRESS_SLOW = 60;                // a press being dealt with for longer than this has broken without saying so
const MCC_PRESS_CARD = 6000;              // bytes of the card that are worth keeping
const MCC_PRESS_IN = 0;
const MCC_PRESS_DONE = 1;
const MCC_PRESS_BROKE = 2;
const MCC_PRESS_GIVEN_UP = 3;

function press_number(mixed $n): string
{
    return is_string($n) && preg_match('/^[a-z0-9]{16,40}$/D', $n) === 1 ? $n : '';
}

/** Called before a page does anything (engine/boot.php). A second press with the same number becomes a plain look at the page. */
function press_open(int $userid): void
{
    global $db;
    $n = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' ? press_number($_SERVER['HTTP_X_MCC_PRESS'] ?? null) : '';
    if ($n === '') {
        return;
    }
    if ($db->exec('INSERT IGNORE INTO `v4_presses` (`userid`, `n`, `at`, `card`) VALUES (?, ?, ?, \'\')', [$userid, $n, time()]) === 1) {
        ignore_user_abort(true);             // the player's signal may go while this is done: it is finished all the same
        register_shutdown_function(fn () => backstage(fn () => press_close($userid, $n)));
        return;
    }
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_REQUEST = array_diff_key($_REQUEST, $_POST);
    $_POST = $_FILES = [];
    $was = $db->row('SELECT `state`, `card` FROM `v4_presses` WHERE `userid` = ? AND `n` = ?', [$userid, $n]) ?? ['state' => MCC_PRESS_GIVEN_UP, 'card' => ''];
    $GLOBALS['mcc_press_card'] = match (true) {
        (int)$was['state'] === MCC_PRESS_GIVEN_UP => play_outcome('info', 'Nothing was done', 'That press came too late, after you had been told it never arrived. Nothing happened.'),
        $was['card'] !== '' => $was['card'],
        default => play_outcome('info', 'It counted once', 'That press arrived twice, and was only done the first time. This is how things stand.'),
    };
}

/** The page is finished, or has fallen over: keep the card it made. */
function press_close(int $userid, string $n): void
{
    global $db;
    $died = in_array(error_get_last()['type'] ?? 0, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true);
    $broke = $died || (int)http_response_code() >= 500;
    $card = !$broke && preg_match("~<section class='outcome .*?</section>~s", (string)ob_get_contents(), $m) === 1 && strlen($m[0]) <= MCC_PRESS_CARD ? $m[0] : '';
    $db->exec('UPDATE `v4_presses` SET `state` = ?, `card` = ? WHERE `userid` = ? AND `n` = ?', [$broke ? MCC_PRESS_BROKE : MCC_PRESS_DONE, $card, $userid, $n]);
    if (random_int(1, 50) === 1) {
        $db->exec('DELETE FROM `v4_presses` WHERE `at` < ? LIMIT 2000', [time() - MCC_PRESS_KEPT]);
        $GLOBALS['MCC_CLOCK_QUERIES'] = (int)($GLOBALS['MCC_CLOCK_QUERIES'] ?? 0) + 1;          // tidying up after everybody, not this player's page
    }
}

/**
 * What became of a press: 'never' (and now it never will), 'done' with its card, 'working', or 'unsure' when it broke half way.
 * @return array{is: string, card?: string}
 */
function press_ask(int $userid, string $n, ?int $now = null): array
{
    global $db;
    $now ??= time();
    if ($db->exec('INSERT IGNORE INTO `v4_presses` (`userid`, `n`, `state`, `at`, `card`) VALUES (?, ?, ?, ?, \'\')', [$userid, $n, MCC_PRESS_GIVEN_UP, $now]) === 1) {
        return ['is' => 'never'];
    }
    $was = $db->row('SELECT `state`, `at`, `card` FROM `v4_presses` WHERE `userid` = ? AND `n` = ?', [$userid, $n]);
    return match (true) {
        $was === null, (int)$was['state'] === MCC_PRESS_GIVEN_UP => ['is' => 'never'],
        (int)$was['state'] === MCC_PRESS_DONE => ['is' => 'done', 'card' => (string)$was['card']],
        (int)$was['state'] === MCC_PRESS_IN && (int)$was['at'] > $now - MCC_PRESS_SLOW => ['is' => 'working'],
        default => ['is' => 'unsure'],
    };
}

/** For a request that arrived a second time: the card of the first, once (header.php). */
function press_card(): string
{
    $card = (string)($GLOBALS['mcc_press_card'] ?? '');
    unset($GLOBALS['mcc_press_card']);
    return $card;
}

/** The script that finds out about a press nobody answered, for js/play.js: an attribute for <body> (Swift.php). */
function press_script(): string
{
    $at = fn (string $f): string => $f . '?' . (int)@filemtime(dirname(__DIR__, 2) . '/' . $f);
    return "data-lost='" . $at('js/lost.js') . ' ' . $at('css/lost.css') . "'";
}
