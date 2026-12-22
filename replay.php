<?php
declare(strict_types=1);
/**
 * LMCodes: the picture house. Plays one film (engine/mods/Replay.php) to anybody who has its link, with or without an account.
 *
 *   replay.php?k=<24 letters>             the film
 *   replay.php?k=<24 letters>&poster=1    its picture, a JPEG, for link previews
 *
 * It asks for no cookie and leaves none, and tells search engines to stay away unless the maker has said otherwise.
 */
$MCC_BOOT = 'public';
require __DIR__ . '/engine/boot.php';
global $db, $set;

$here = isset($_COOKIE[session_name()]) && !empty($_SESSION['loggedin']) && !empty($_SESSION['userid']);
if (!isset($_COOKIE[session_name()]) && session_status() === PHP_SESSION_ACTIVE) {
    session_unset();
    session_destroy();
    header_remove('Set-Cookie');
}
if (schema_behind()) {
    schema_upgrade();
}
$poster = in_int('poster', 0, $_GET) === 1;
$code = in_str('k', 24, '', $_GET);
$film = null;
$status = 200;
if (city_shut_page('replay.php') !== '' || (string)($set['city_closed'] ?? '') === '1') {
    $status = 503;
} elseif (!replay_guest_ok((string)($_SERVER['REMOTE_ADDR'] ?? ''))) {
    $status = 429;
    header('Retry-After: 60');
} elseif (($row = replay_find($code)) === null) {
    $status = 404;
} else {
    $film = replay_films([$row])[0];
}
http_response_code($status);
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
if ($film === null || (int)$film['listed'] !== 1) {
    header('X-Robots-Tag: noindex, nofollow, noarchive');
}
if ($poster) {
    header_remove('Pragma');
    header_remove('Expires');
    $img = $film === null ? '' : replay_poster($film);
    if ($img === '') {
        http_response_code($film === null ? $status : 404);
        header('Content-Type: text/plain; charset=us-ascii');
        exit('No picture.');
    }
    header('Content-Type: image/jpeg');
    header('Cache-Control: public, max-age=300');
    header('Content-Length: ' . strlen($img));
    exit($img);
}
header('Content-Type: text/html; charset=ISO-8859-1');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; font-src 'self'; base-uri 'none'; form-action 'none'");
$game = e($set['game_name']);
$title = $film === null ? ['404' => 'No such film', '429' => 'One at a time', '503' => 'The picture house is shut'][(string)$status] : replay_html($film['title']);
$head = "<meta name='robots' content='" . ($film !== null && (int)$film['listed'] === 1 ? 'index, nofollow' : 'noindex, nofollow, noarchive') . "' />\n";
if ($film !== null) {
    $db->exec('UPDATE `v4_replays` SET `seen` = `seen` + 1 WHERE `id` = ?', [(int)$film['id']]);
    $url = e(replay_url($code));
    $what = replay_html((replay_kind((string)$film['kind'])['name'] ?? 'Something that happened') . '. ' . replay_line($film) . '.');
    $head .= "<meta name='description' content='{$what}' />\n<meta property='og:type' content='video.other' />\n<meta property='og:site_name' content='{$game}' />\n<meta property='og:title' content='{$title}' />\n<meta property='og:description' content='{$what}' />\n<meta property='og:url' content='{$url}' />\n";
    if (function_exists('imagejpeg') && function_exists('simplexml_load_string')) {
        $head .= "<meta property='og:image' content='{$url}&amp;poster=1' />\n<meta property='og:image:type' content='image/jpeg' />\n<meta property='og:image:width' content='" . MCC_REPLAY_W . "' />\n<meta property='og:image:height' content='" . MCC_REPLAY_H . "' />\n<meta name='twitter:card' content='summary_large_image' />\n";
    }
    $script = replay_kind((string)$film['kind'])['script'] ?? '';
    $head .= ($script === '' ? '' : "<script src='" . ui_file($script) . "' defer></script>\n") . "<script src='" . ui_file('js/page/replay.js') . "' defer></script>\n";
}
echo "<!DOCTYPE html>\n<html lang='en'>\n<head>\n<meta charset='iso-8859-1' />\n<title>{$title}. {$game}</title>\n<meta name='viewport' content='width=device-width, initial-scale=1' />\n<meta name='theme-color' content='#0B0B0D' />\n<link rel='icon' href='images/app-icon.svg' type='image/svg+xml' />\n{$head}" . ui_css() . "</head>\n<body class='mc26 house'>\n"
    . "<header class='foyer'><a class='brand' href='login.php'><span class='brand-mark'>" . look_mark() . "</span><span class='brand-name'>{$game}</span></a><a class='in' href='" . ($here ? "index.php'>Back to the city" : "login.php'>Log in") . "</a></header>\n<main>";
if ($film === null) {
    echo "<section class='dark'><h1>{$title}</h1><p>" . ['404' => 'There is no film at this address. Somebody may have taken it down.', '429' => 'You have asked for a lot of films in one minute. Wait for the next one.', '503' => 'Try again later.'][(string)$status] . '</p>'
        . ($here ? "<a class='btn' href='index.php'>Back to the city</a>" : "<a class='btn' href='register.php'>Create a free account</a>") . '</section>';
} else {
    $words = ['fight' => 'It happened in an alley, and somebody had a camera.', 'score' => 'They planned it for days. This is the night.', 'race' => 'No tickets, no permits, no lights if they can help it.', 'duel' => 'Two cars, one stake, no referee.', 'train' => 'It leaves every two hours. It does not always arrive as it left.', 'draft' => 'Somebody drew a building and said that nobody would get out of it again.'][$film['kind']] ?? 'It happened in the city last night, or near enough.';
    echo replay_player($film) . "<section class='door'><div><h2>" . ($here ? 'You live here' : 'This is a town you can move to') . "</h2><p>{$words} " . ($here ? 'Yours could be next.' : "{$game} is a crime game that runs in your browser. No download, and nothing to pay to come in.") . '</p></div>'
        . ($here ? "<a class='btn' href='films.php'>Your films</a>" : "<a class='btn' href='register.php'>Create a free account</a>") . "</section><p class='small'>Anybody who did not agree to be shown is played by a stand-in. <a href='films.php?k={$code}'>Something wrong with this film?</a></p>";
}
echo "</main>\n</body>\n</html>";
