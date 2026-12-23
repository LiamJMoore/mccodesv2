<?php
declare(strict_types=1);

/**
 * Acting without leaving the page.
 *
 * A form marked with play_form() is sent by js/play.js in the background. The server answers with the page as it
 * always would; the script puts the new page content in place, updates the sidebar and plays the outcome. There is
 * one code path: with JavaScript off, the same form posts normally and the player sees the same outcome card.
 *
 *     if (isset($_POST['verf'])) {
 *         if (!verify_csrf_code('rob', in_str('verf', 64, '', $_POST))) { $said = play_expired(); }
 *         else { ...; $said = play_outcome('win', 'Clean getaway', 'You got out the back.', ['money' => 120, 'exp' => 15]); }
 *     }
 *     echo $said . play_form('job.php', 'rob', "<button>Do it</button>", ['c' => 3]);
 *
 * Tokens are single use and the new page carries new ones. If a page has several forms for one token id, make the
 * token once with request_csrf_code() and pass it to each form as $token.
 */
const MCC_PLAY_TONES = ['win', 'lose', 'jackpot', 'info'];
/** What an outcome can list, with the icon and words for each. */
const MCC_PLAY_GAINS = ['money' => ['bank', 'cash'], 'crystals' => ['gold', 'gold'], 'exp' => ['star', 'EXP'], 'energy' => ['bolt', 'energy'], 'brave' => ['mask', 'brave'],
    'will' => ['heart', 'will'], 'hp' => ['cross', 'health'], 'strength' => ['dumbbell', 'strength'], 'agility' => ['plane', 'agility'], 'guard' => ['shield', 'guard'],
    'labour' => ['hammer', 'labour'], 'iq' => ['cap', 'IQ'], 'item' => ['bag', ''], 'mastery' => ['medal', 'mastery'], 'respect' => ['flag', 'respect'], 'jail' => ['bars', 'min in jail'], 'hospital' => ['cross', 'min in hospital']];

/**
 * The card that says what just happened. $title and $html are HTML: pass anything a player typed through e() first.
 * $gains: 'money' => 120, 'strength' => 1.4, 'item' => 'Crowbar'. Negative numbers show as losses.
 */
function play_outcome(string $tone, string $title, string $html = '', array $gains = []): string
{
    if (!in_array($tone, MCC_PLAY_TONES, true)) {
        throw new InvalidArgumentException('Not an outcome tone.');
    }
    $chips = '';
    foreach ($gains as $what => $n) {
        if (!isset(MCC_PLAY_GAINS[$what])) {
            throw new InvalidArgumentException("Not a kind of gain: {$what}");
        }
        if ($n === 0 || $n === 0.0 || $n === '' || $n === null) {
            continue;
        }
        [$icon, $word] = MCC_PLAY_GAINS[$what];
        if (is_string($n)) {
            $text = e($n);
            $down = false;
        } else {
            $down = ($n < 0) !== in_array($what, ['jail', 'hospital'], true);
            $size = is_float($n) ? rtrim(rtrim(number_format(abs($n), 2), '0'), '.') : number_format(abs($n));
            $text = in_array($what, ['jail', 'hospital'], true) ? "{$size} {$word}" : ($n < 0 ? '&minus;' : '+') . ($what === 'money' ? '$' : '') . $size . ($what === 'money' ? '' : " {$word}");
        }
        $chips .= "<li class='gain g-{$what}" . ($down ? ' down' : '') . "' data-gain='{$what}'>" . ui_icon($icon, 16) . "<span>{$text}</span></li>";
    }
    return "<section class='outcome o-{$tone}' data-outcome='{$tone}' role='status'><h4>{$title}</h4>" . ($html !== '' ? "<p>{$html}</p>" : '') . ($chips !== '' ? "<ul class='gains'>{$chips}</ul>" : '') . (($gains['jail'] ?? 0) > 0 && function_exists('arrest_word') ? arrest_word() : '') . '</section>';
}

function play_expired(): string
{
    $code = $_POST['verf'] ?? '';
    if (is_string($code) && $code !== '' && in_array($code, (array)($_SESSION['csrf_used'] ?? []), true)) {
        return play_outcome('info', 'You had pressed that already', 'The first press counted, and nothing has been done twice. This is how things stand now.');
    }
    return play_outcome('info', 'That took too long', 'The page had expired, so nothing happened. Try again.');
}

/** A form that acts in place. $inner is HTML (its buttons and fields); $hidden is name => value; $token reuses one made earlier. */
function play_form(string $action, string $form_id, string $inner, array $hidden = [], string $class = '', ?string $token = null): string
{
    $out = "<form action='" . e($action) . "' method='post' data-play class='play " . e($class) . "'><input type='hidden' name='verf' value='" . e($token ?? request_csrf_code($form_id)) . "' />";
    foreach ($hidden as $k => $v) {
        $out .= "<input type='hidden' name='" . e((string)$k) . "' value='" . e((string)$v) . "' />";
    }
    return $out . $inner . '</form>';
}

/** Close the page early with a message in place of its content (in jail, in hospital, not found), menu and footer included. $more is HTML to go under it. */
function page_stop(string $title, string $html, string $icon = 'alert', string $href = 'index.php', string $link = 'Go home', string $more = ''): never
{
    global $h;
    echo "<section class='stop'>" . ui_icon($icon, 44) . "<h3>{$title}</h3><p>{$html}</p><a class='btn' href='" . e($href) . "'>{$link}</a></section>{$more}";
    $h->endpage();
    exit;
}

/** Stop the page if the player is locked up or hurt, and say what is open to them meanwhile. $what may leave out 'jail' or 'hospital' where a page allows one. */
function page_needs_freedom(array $what = ['hospital', 'jail']): void
{
    global $ir;
    if (in_array('hospital', $what, true) && $ir['hospital'] > 0) {
        page_stop('You are in hospital', 'This wants somebody on their feet. You are out in ' . $ir['hospital'] . ((int)$ir['hospital'] === 1 ? ' minute.' : ' minutes.'), 'cross', 'hospital.php', 'Back to your bed', held_places_html($ir, 'What you can do from there', 'hospital.php'));
    }
    if (in_array('jail', $what, true) && $ir['jail'] > 0) {
        page_stop('You are in jail', 'This is on the other side of the wall. You are out in ' . $ir['jail'] . ((int)$ir['jail'] === 1 ? ' minute' : ' minutes') . ', unless somebody busts you or pays your bail.', 'bars', 'inside.php', 'What there is to do inside', held_places_html($ir, 'What you can do from there', 'inside.php'));
    }
}
