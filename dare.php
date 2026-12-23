<?php
declare(strict_types=1);
/**
 * LMCodes: a dare. One job from the Drafting Room, for anybody who has the link, with or without an account (engine/mods/DraftsDare.php).
 *
 *   dare.php?k=<20 letters>              the building, with you in the doorway
 *   dare.php?k=<20 letters>&poster=1     its picture, a JPEG, for link previews
 *
 * Looking asks for no cookie and leaves none. The first step leaves one, a random number, so that the next step finds the same night.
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
$address = (string)($_SERVER['REMOTE_ADDR'] ?? '');
$js = isset($_POST['js']);
$do = in_choice('do', ['', 'move', 'again', 'leave'], '', $_POST);
$status = 200;
$d = null;
if (auth_ip_banned() || city_shut_page('dare.php') !== '' || (string)($set['city_closed'] ?? '') === '1') {
    $status = 503;
} elseif (!dares_ok($do === 'move' ? 'move' : 'look', $address)) {
    $status = 429;
    header('Retry-After: 60');
} elseif (($d = dares_find(in_str('k', 20, '', $_GET))) === null) {
    $status = 404;
}
http_response_code($status);
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Robots-Tag: noindex, nofollow, noarchive');
$self = $d === null ? 'dare.php' : "dare.php?k={$d['code']}";

if ($do !== '') {
    $say = function (array $out): never {
        header('Content-Type: application/json; charset=ISO-8859-1');
        header('Cache-Control: no-store');
        echo json_encode($out);
        exit;
    };
    $why = $d === null ? ['404' => 'This link leads nowhere any more.', '429' => 'That was a lot of steps in one minute. Wait for the next one.', '503' => 'The room is shut for now.'][(string)$status] : ($here ? 'You live here. Go in under your own name.' : '');
    $who = dares_who();
    if ($why === '' && $do === 'move') {
        $after = in_int('n', 0, $_POST);
        if ($who === '' && $after > 0) {
            $why = 'This page needs its one cookie, to remember where you are. Your browser did not keep it.';
        } else {
            if ($who === '') {
                dares_cookie(bin2hex(random_bytes(16)));
                $who = dares_who();
            }
            $view = dares_send($d, $who, $address, in_int('no', 0, $_POST), $after, preg_replace('/[^NESWnesw.]/', '', in_str('m', MCC_DRAFT_WALK_SEND, '', $_POST)) ?: '-', isset($_POST['walk']), isset($_POST['sure']));
            if ($js && is_array($view)) {
                $say($view);
            }
            $why = is_string($view) ? $view : ($view === null ? 'That night is over.' : '');
            if ($js) {
                $say(['no' => $why] + ($view === null ? [] : ['stay' => 1]));
            }
        }
    } elseif ($why === '') {
        dares_again($d, $who, in_int('no', 0, $_POST));               // giving up and trying again are the same thing here: nobody is keeping count
    }
    if ($js) {
        http_response_code(200);
        $say(['no' => $why === '' ? 'That is not something you can do here.' : $why, 'stay' => 1]);
    }
    if ($d !== null && ($why === '' || $why === 'That night is over.')) {
        header('Location: ' . $self, true, 303);
        exit;
    }
}

if (in_int('poster', 0, $_GET) === 1) {
    header_remove('Pragma');
    header_remove('Expires');
    $img = $d === null ? '' : dares_poster($d);
    if ($img === '') {
        http_response_code($d === null ? $status : 404);
        header('Content-Type: text/plain; charset=us-ascii');
        exit('No picture.');
    }
    header('Content-Type: image/jpeg');
    header('Cache-Control: public, max-age=3600');
    header('Content-Length: ' . strlen($img));
    exit($img);
}
header('Content-Type: text/html; charset=ISO-8859-1');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; font-src 'self'; connect-src 'self'; base-uri 'none'; form-action 'self'");
$game = e($set['game_name']);
$title = $d === null ? ['404' => 'Nothing here now', '429' => 'One at a time', '503' => 'The room is shut'][(string)$status] : dares_title($d);
$dares = $d === null ? '' : ((int)$d['named'] === 1 ? e($d['sender_name']) . ' says you cannot do this' : 'Somebody says you cannot do this');
$head = "<meta name='robots' content='noindex, nofollow, noarchive' />\n";
if ($d !== null) {
    $url = e(dares_url($d['code']));
    $what = "{$title}. Get in, empty the vault and get out again without being caught." . ($d['theirs'] > 0 ? " It took them {$d['theirs']} turns." : ' They have not managed it themselves.');
    $head .= "<meta name='description' content='{$what}' />\n<meta property='og:type' content='website' />\n<meta property='og:site_name' content='{$game}' />\n<meta property='og:title' content='{$dares}' />\n<meta property='og:description' content='{$what}' />\n<meta property='og:url' content='{$url}' />\n";
    if (function_exists('imagejpeg') && function_exists('simplexml_load_string')) {
        $head .= "<meta property='og:image' content='{$url}&amp;poster=1' />\n<meta property='og:image:type' content='image/jpeg' />\n<meta property='og:image:width' content='" . MCC_REPLAY_W . "' />\n<meta property='og:image:height' content='" . MCC_REPLAY_H . "' />\n<meta name='twitter:card' content='summary_large_image' />\n";
    }
    $head .= "<script src='" . ui_file('js/page/dare.js') . "' defer></script>\n<script src='" . ui_file('js/page/vaults.js') . "' defer></script>\n";
}
echo "<!DOCTYPE html>\n<html lang='en'>\n<head>\n<meta charset='iso-8859-1' />\n<title>" . ($d === null ? $title : $dares) . ". {$game}</title>\n<meta name='viewport' content='width=device-width, initial-scale=1' />\n<meta name='theme-color' content='#0B0B0D' />\n<link rel='icon' href='images/app-icon.svg' type='image/svg+xml' />\n{$head}<link href='" . ui_file('css/page/vaults.css') . "' rel='stylesheet' />\n" . ui_css() . "</head>\n<body class='mc26 dare'>\n"
    . "<header class='d-top'><a class='brand' href='login.php'><span class='brand-mark'>" . look_mark() . "</span><span class='brand-name'>{$game}</span></a><a class='in' href='" . ($here ? "index.php'>Back to the city" : "login.php'>Log in") . '</a></header><main>';
if ($d === null) {
    echo "<section class='d-dark'><h1>{$title}</h1><p>" . ['404' => 'Whoever sent you this has taken it back, or the building has been pulled down.', '429' => 'You have asked for a lot in one minute. Wait for the next one.', '503' => 'Try again later.'][(string)$status] . '</p>'
        . ($here ? "<a class='btn' href='vaults.php'>The Drafting Room</a>" : "<a class='btn' href='register.php'>Create a free account</a>") . '</section>';
} else {
    $plan = drafts_plan($d);
    $join = 'register.php' . ((int)$d['invite'] === 1 ? '?i=' . invite_code((int)$d['sender'])['code'] : '');
    echo draft_symbols() . "<div class='d-say'><h1>{$dares}</h1><p>" . ($d['city'] !== null ? "<b>{$title}.</b> " : '') . ($d['theirs'] > 0 ? "They were in and out in <b>{$d['theirs']} turns</b>. " : 'They have not managed it themselves. ') . 'Get to the vault, open it, and leave by a green door. Press a square, or drag a line from where you stand, and then Go. Nobody moves until you do.</p></div>';
    if (!empty($why)) {
        echo "<p class='d-why' role='alert'>" . e($why) . '</p>';
    }
    if ($here) {
        $s = draft_begin($plan);
        $v = draft_view($plan, $s);
        echo "<div class='v-night'><div class='v-stage'>" . draft_svg(draft_floor($plan), ['watch' => $v['watch'], 'says' => 'The plan of the building. ' . draft_ear_plan(draft_floor($plan), $v['watch'])]) . "</div><div class='v-hand'><h2>" . ((int)$d['sender'] === (int)$_SESSION['userid'] ? 'This is what they see' : 'You live here') . '</h2><p>'
            . ((int)$d['sender'] === (int)$_SESSION['userid'] ? 'Somebody with no account stands in the doorway here and can start walking. Open the link in a private window to try it.' : 'This page is for people who do not. Go in from the board, and it counts.') . "</p><a class='btn big' href='vaults.php?job={$d['id']}'>To the Drafting Room</a></div></div>";
    } else {
        $r = dares_night($d, dares_who());
        $form = function (string $do, string $inner, array $hidden, string $class = '') use ($self): string {
            $in = "<input type='hidden' name='do' value='{$do}' />";
            foreach ($hidden as $k => $x) {
                $in .= "<input type='hidden' name='{$k}' value='" . e((string)$x) . "' />";
            }
            return "<form action='{$self}' method='post' class='{$class}'>{$in}{$inner}</form>";
        };
        echo drafts_stage_html($r, $plan, $self, $self, $form, function (array $v) use ($r, $d, $form, $join): string {
            $t = strlen($r['moves']);
            $again = $form('again', "<button class='" . ($r['state'] === 'out' ? 'ghost' : 'big') . "'>" . ($r['state'] === 'out' ? 'Go in again' : 'Try again') . '</button>', ['no' => $r['no']]);
            if ($r['state'] !== 'out') {
                return "<div class='v-end'>" . play_outcome('lose', 'Caught at ' . draft_square($v['at']), "After {$t} turns. " . ($t < 12 ? 'Next time, stand in the door for a while and count their steps.' : ($v['loot'] ? 'You had it in your hands. ' : '') . 'You have seen where they walk now, and it is on your plan.')) . "<div class='v-go'>{$again}</div></div>";
            }
            $most = max($t, $d['theirs'], 1);
            $row = fn (string $name, int $n, string $class): string => "<div class='{$class}'><dt>{$name}</dt><dd><i style='width:" . max(4, (int)round($n * 100 / $most)) . "%'></i><b>{$n}</b></dd></div>";
            $them = (int)$d['named'] === 1 ? e($d['sender_name']) : 'Them';
            [$head, $say] = $d['theirs'] === 0 ? ['You are out', 'Which is more than they can say.'] : ($t < $d['theirs'] ? ['You beat them', 'In ' . ($d['theirs'] - $t) . ' fewer. Tell them gently.'] : ($t === $d['theirs'] ? ['Neck and neck', 'The very same number. Somebody has to go again.'] : ['You are out', 'It can be done in ' . ($t - $d['theirs']) . ' fewer. They did.']));
            return "<div class='v-end'>" . play_outcome('win', $head, $say) . "<dl class='d-both'>" . $row('You', $t, 'you') . ($d['theirs'] > 0 ? $row($them, $d['theirs'], 'them') : '') . '</dl>'
                . "<p>Whoever sent you this hears how many turns you took, and nothing else.</p><div class='v-go'><a class='btn big' href='{$join}'>Keep it under a name</a>{$again}</div><p class='d-small'>An account is free. This run goes in with you, and counts, for as long as the building stands.</p></div>";
        });
    }
    echo "<section class='d-door'><div><h2>There is a city round it</h2><p>{$game} is a crime game that runs in your browser. Players draw buildings like this one, and dare each other to rob them. No download, and nothing to pay to come in.</p></div>" . ($here ? "<a class='btn' href='vaults.php'>The board</a>" : "<a class='btn' href='{$join}'>Create a free account</a>") . '</section>'
        . "<p class='d-small'>Looking leaves nothing on your device. The first step leaves one cookie, so that the next one finds you; it is gone after two weeks.</p>";
}
echo "</main>\n</body>\n</html>";
