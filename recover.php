<?php
declare(strict_types=1);
/**
 * LMCodes: the way back in for somebody who forgot their password. What each way does is in engine/mods/Door.php.
 *
 *   recover.php               the ways there are, and the slip this browser holds
 *   recover.php?way=code      a recovery code and a new password
 *   recover.php?way=mail      a link by email, when the owner has turned it on
 *   recover.php?way=desk      a word with the staff; the answer comes back on a slip
 *   recover.php?way=slip      what staff said
 *   recover.php?k=KEY         a link, however it came
 *
 * Every answer about a name reads the same, and takes as long, whether or not the name exists.
 */
global $db, $set;
$from = microtime(true);
require_once('globals_nonauth.php');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');          // a link's key is in the address
header('X-Robots-Tag: noindex');
if (schema_behind()) {
    schema_upgrade();
}
if (auth_ip_banned()) {
    auth_page_stop('Not here', 'Your IP has been banned, there is no way around this.');
}

const RECOVER_SLIP = 'mccslip';                  // the cookie a slip is kept in

$mail = door_mail_on();
$ways = ['code' => ['I have a recovery code', 'Use it and choose a new password. A minute.']]
    + ($mail ? ['mail' => ['Send a link to my email', 'It works for half an hour.']] : [])
    + ['desk' => ['Write to the staff', 'They compare what you tell them with what the game knows. Hours, sometimes a day.']];
$way  = in_choice('way', [...array_keys($ways), 'slip'], '', $_GET);
$key  = in_str('k', 60, '', $_GET);
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$no   = '';
if ($post && !verify_csrf_code('door', in_str('verf', 64, '', $_POST))) {
    $no   = 'The form had expired. Send it again.';
    $post = false;
}
$word = fn (string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
$name = in_str('name', $way === 'mail' ? 255 : 64, '', $_POST);

if ($key !== '') {
    recover_link($key, $post, $no, $word);
} elseif ($way === 'code') {
    if ($post) {
        $no = $name === '' || trim($word('code')) === '' ? 'Give your login name and the code.' : door_password_problem($word('pass'), $word('again'));
        if ($no === '') {
            recover_may('code', $name);
            $in = door_code_use($name, substr($word('code'), 0, 80), $word('pass'));
            if ($in !== null) {
                recover_in($in);
            }
            door_even($from);
            $no = 'That name and that code do not belong together. Check both, letter by letter. A code works once: if you used it before, it was replaced.';
        }
    }
    recover_page('Use your code', 'Sixteen letters and figures, on whatever you wrote it down on.', $no, 'code', "<form action='recover.php?way=code' method='post'>" . request_csrf_html('door')
        . recover_name($name) . "<label>Recovery code<input type='text' name='code' required maxlength='40' autocomplete='off' autocapitalize='characters' spellcheck='false' class='dr-code' placeholder='XXXX-XXXX-XXXX-XXXX' value='" . e(substr($word('code'), 0, 40)) . "' /></label>"
        . recover_passwords() . "<input type='submit' value='Let me in' /></form>");
} elseif ($way === 'mail') {
    if ($post) {
        if ($name === '') {
            $no = 'Give your login name, or the email address of the account.';
        } else {
            recover_may('mail', $name);
            $html = recover_html('Look in your post', "<div class='dr-ico'>" . door_way_svg('mail') . "</div><p>If there is an account like that with an address on it, a link is on its way. It works for half an hour, once.</p><p>Nothing after ten minutes? Look among the junk. If it is not there either, <a href='recover.php'>try another way</a>.</p>", '', '');
            door_even($from);
            door_send_then($html, fn () => door_mail_link($name));
        }
    }
    recover_page('A link by email', 'It goes to the address the account already has. Nobody is told whether there is one.', $no, 'mail', "<form action='recover.php?way=mail' method='post'>" . request_csrf_html('door')
        . "<label>Login name, or that email address<input type='text' name='name' required maxlength='255' autocomplete='username' autocapitalize='none' value='" . e($name) . "' /></label><input type='submit' value='Send it' /></form>");
} elseif ($way === 'desk') {
    $told = [];
    foreach (MCC_DOOR_ASKS as $k => $_) {
        $told[$k] = in_str($k, 2000, '', $_POST);
    }
    if ($post) {
        $no = $name === '' ? 'Give the name you log in with, as well as you remember it.' : (strlen(implode('', $told)) < 20 ? 'Tell them more. A few honest details are all they have to go on.' : '');
        if ($no === '') {
            recover_may('desk', $name);
            $slip = door_ask($name, $told, in_str('email', 255, '', $_POST));
            door_even($from);
            if ($slip === null) {
                auth_page_stop('The desk is full', 'Too many people are waiting already. Try again tomorrow.', 'recover.php', 'The other ways in');
            }
            setcookie(RECOVER_SLIP, $slip, recover_cookie(time() + MCC_DOOR_KEEP));
            $_COOKIE[RECOVER_SLIP] = $slip;
            echo recover_html('It is on their desk', door_tag($slip, 'Your slip') . "<p class='dr-keep'><b>Copy this down.</b> The answer comes back here, and on another phone or computer only the slip will show it to you. This browser remembers it for a month.</p><p><a class='btn' href='recover.php?way=slip'>Look at my slip</a></p>", '', '');
            exit;
        }
    }
    $form = "<form action='recover.php?way=desk' method='post'>" . request_csrf_html('door') . recover_name($name);
    foreach (MCC_DOOR_ASKS as $k => [$ask, $hint, $rows]) {
        $form .= "<label>{$ask}<small>{$hint}</small>" . ($rows > 1 ? "<textarea name='{$k}' rows='{$rows}' maxlength='600'>" . e($told[$k]) . '</textarea>' : "<input type='text' name='{$k}' maxlength='200' value='" . e($told[$k]) . "' />") . '</label>';
    }
    recover_page('Write to the staff', 'They have never seen you. Tell them what a stranger could not know.', $no, 'desk', $form
        . "<label>The email you signed up with<small>If you remember it. The game compares it. Staff are told yes or no, and never read it.</small><input type='email' name='email' maxlength='255' autocomplete='email' value='" . e(in_str('email', 255, '', $_POST)) . "' /></label><input type='submit' value='Put it on their desk' /></form>");
} elseif ($way === 'slip') {
    recover_slip($post, $no, $word, $from);
}

// the ways there are
$mine = is_string($_COOKIE[RECOVER_SLIP] ?? null) ? door_slip($_COOKIE[RECOVER_SLIP]) : null;
$o = '';
if ($mine !== null) {
    $o .= "<a class='dr-mine' href='recover.php?way=slip'><b>" . (['waiting' => 'Your slip is still on the desk', 'given' => 'Staff have said yes', 'refused' => 'Staff have answered'][$mine['state']] ?? 'Your slip is finished');
    $o .= '</b><span>Look at it</span></a>';
}
$o .= "<ul class='dr-ways'>";
foreach ($ways as $k => [$title, $text]) {
    $o .= "<li><a href='recover.php?way={$k}'>" . door_way_svg($k) . "<span><b>{$title}</b><small>{$text}</small></span></a></li>";
}
$o .= '</ul>' . ($mine === null ? "<p class='dr-back'><a href='recover.php?way=slip'>I have a slip from the staff</a></p>" : '') . "<p class='dr-back'><a href='login.php'>Back to the door</a></p>";
echo recover_html('Your key is not on its hook', $o, 'It happens to everybody once. There is more than one way back in.', $no, door_board_svg());

/* ---- the pieces ---- */

/** A whole page. $lede is plain text; $body and $art are HTML. */
function recover_html(string $title, string $body, string $lede, string $no, string $art = ''): string
{
    return auth_page_head($title, $art . '<h1>' . e($title) . '</h1>' . ($lede !== '' ? "<p class='auth-about'>" . e($lede) . '</p>' : '')) . ($no !== '' ? "<p class='reg-no' role='alert'>" . e($no) . '</p>' : '') . "<div class='dr'>{$body}</div>" . auth_page_foot();
}

/** One way in, with its form and the road back to the others. */
function recover_page(string $title, string $lede, string $no, string $way, string $form): never
{
    echo recover_html($title, "{$form}<p class='dr-back'><a href='recover.php'>Another way in</a> <a href='login.php'>Back to the door</a></p>", $lede, $no);
    exit;
}

/** Stop when this address or this name has used up its tries. */
function recover_may(string $way, string $name = ''): void
{
    if (!door_try($way, $name)) {
        http_response_code(429);
        auth_page_stop('Door is shut', $way === 'desk' ? 'That is enough letters for one day. Staff have what you sent.' : 'Too many tries, from your connection or for that name. Wait an hour and come back.', 'recover.php', 'The other ways in');
    }
}

function recover_name(string $name): string
{
    return "<label>Login name<input type='text' name='name' required maxlength='64' autocomplete='username' autocapitalize='none' spellcheck='false' value='" . e($name) . "' /></label>";
}

function recover_passwords(): string
{
    return "<label>New password<small>" . MCC_PASSWORD_MIN . " characters or more.</small><input type='password' name='pass' required minlength='" . MCC_PASSWORD_MIN . "' maxlength='" . MCC_PASSWORD_MAX . "' autocomplete='new-password' /></label>
        <label>And again<input type='password' name='again' required maxlength='" . MCC_PASSWORD_MAX . "' autocomplete='new-password' /></label>";
}

function recover_cookie(int $until): array
{
    return ['expires' => $until, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'];
}

/** The new password is set: sign them in, and give them the next code. */
function recover_in(array $in): never
{
    [$userid, $code] = $in;
    auth_sign_in($userid);
    setcookie(RECOVER_SLIP, '', recover_cookie(1));
    echo recover_html('You are in', "<p>Your new password works from now on. Anybody else who was logged in as you has been put out. Any API keys have stopped working, and notifications are off until you turn them on again.</p>" . door_tag($code, 'Your next recovery code')
        . "<p class='dr-keep'><b>Write it down before you go on.</b> Any code you had before is dead, and this one is shown only here.</p><p><a class='btn' href='loggedin.php'>I have it. Go in</a></p>", '', '');
    exit;
}

/** A link, from staff, a slip or a mail. */
function recover_link(string $key, bool $post, string $no, callable $word): never
{
    $over = fn (): never => auth_page_stop('That link is finished', 'It has been used, or it is older than half an hour, or a newer one took its place.', 'recover.php', 'Another way in');
    if ($post) {
        $no = door_password_problem($word('pass'), $word('again'));
        if ($no === '') {
            recover_may('link');
            $in = door_link_use($key, $word('pass'));
            $in !== null ? recover_in($in) : $over();
        }
    }
    $l = door_link_find($key);
    if ($l === null) {
        recover_may('link');
        $over();
    }
    $who = text_show(text_from_html((string)$l['login_name']));
    echo recover_html('Choose a new password', "<p>You log in with the name <b>{$who}</b>. This link is good until " . date('H:i', (int)$l['until']) . ' and works once.</p>'
        . "<form action='recover.php?k=" . e($key) . "' method='post'>" . request_csrf_html('door') . "<input type='text' name='name' value='{$who}' autocomplete='username' readonly hidden />" . recover_passwords() . "<input type='submit' value='That is my password now' /></form>", '', $no);
    exit;
}

/** What staff said to somebody who wrote to them. */
function recover_slip(bool $post, string $no, callable $word, float $from): never
{
    $typed = $word('slip') !== '' ? substr($word('slip'), 0, 40) : (is_string($_COOKIE[RECOVER_SLIP] ?? null) ? $_COOKIE[RECOVER_SLIP] : '');
    $a = null;
    if ($post) {
        recover_may('slip');
    }
    if ($typed !== '') {
        $a = door_slip($typed);
        if ($a === null) {
            $post && door_even($from);
            $no = $no !== '' ? $no : 'There is no such slip. They are kept for a month.';
            setcookie(RECOVER_SLIP, '', recover_cookie(1));
        } elseif ($post && $word('do') === 'forget') {
            setcookie(RECOVER_SLIP, '', recover_cookie(1));
            header('Location: recover.php');
            exit;
        } elseif ($post && $word('do') === 'open') {
            $key = door_slip_open($a);
            if ($key !== null) {
                header("Location: recover.php?k={$key}");
                exit;
            }
            $no = 'That door has closed again. Write to them once more.';
        } else {
            setcookie(RECOVER_SLIP, door_plain($typed), recover_cookie(time() + MCC_DOOR_KEEP));
        }
    }
    if ($a === null) {
        recover_page('Your slip', 'Three times four letters and figures. You were given it when you wrote to the staff.', $no, 'slip', "<form action='recover.php?way=slip' method='post'>" . request_csrf_html('door')
            . "<label>Slip<input type='text' name='slip' required maxlength='40' autocomplete='off' autocapitalize='characters' spellcheck='false' class='dr-code' placeholder='XXXX-XXXX-XXXX' /></label><input type='submit' value='What did they say?' /></form>");
    }
    $late = $a['state'] === 'given' && (int)$a['decided'] <= time() - MCC_DOOR_GIVEN;
    $token = request_csrf_code('door');
    $button = fn (string $do, string $words, string $class = ''): string => "<form action='recover.php?way=slip' method='post' class='dr-one'><input type='hidden' name='verf' value='{$token}' /><input type='hidden' name='slip' value='" . e(door_plain($typed)) . "' /><button name='do' value='{$do}' class='{$class}'>{$words}</button></form>";
    [$title, $body] = match ($late ? 'late' : (string)$a['state']) {
        'waiting' => ['Still on the desk', '<p>You wrote ' . talk_when((int)$a['at']) . ' about the name <b>' . text_show($a['name']) . '</b>. Nobody has answered yet. Come back later: the answer will be here.</p>'],
        'given' => ['They believe you', '<p>Staff have compared what you wrote, and the account is yours. Choose a new password. You have until ' . date('l, H:i', (int)$a['decided'] + MCC_DOOR_GIVEN) . '.</p>' . $button('open', 'Choose a new password')],
        'refused' => ['They could not be sure', "<blockquote class='dr-say'>" . text_show($a['say']) . "</blockquote><p>Staff, " . talk_when((int)$a['decided']) . ". If you can tell them more, <a href='recover.php?way=desk'>write again</a>.</p>"],
        'late' => ['Too late for this one', "<p>Staff said yes, and it waited three days. <a href='recover.php?way=desk'>Write to them again</a>.</p>"],
        default => ['This slip is finished', '<p>The password of that account has been changed since. If that was not you, <a href=\'recover.php?way=desk\'>write to the staff</a> now.</p>'],
    };
    echo recover_html($title, $body . ($a['state'] === 'waiting' || $a['state'] === 'given' ? '' : $button('forget', 'Throw the slip away', 'ghost')) . "<p class='dr-back'><a href='recover.php'>The other ways in</a> <a href='login.php'>Back to the door</a></p>", '', $no);
    exit;
}
