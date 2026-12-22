<?php
declare(strict_types=1);
/**
 * Trench Wars, engine v4: staff, the look of the game (engine/mods/Look.php). Choose, see it on a scrap of the real thing, then save.
 */
global $db, $set, $h;
require_once('sglobals.php');
staff_need('administrator');

/** What the form asks for, checked: [settings to save, or null, and why not]. */
function look_sent(array $from): array
{
    $pick = in_str('accent', 10, '', $from);
    $hex  = look_hex($pick === 'own' ? in_str('own', 10, '', $from) : $pick);
    if ($hex === '') {
        return [null, $pick === 'own' ? 'Your own colour is six letters and numbers, such as #6CC5E8.' : 'Choose a colour.'];
    }
    if (($why = look_unreadable($hex)) !== '') {
        return [null, $why];
    }
    $kind = in_str('mark', 20, '', $from);
    $mark = match (true) {
        $kind === 'letters' => trim(in_str('letters', 10, '', $from)),
        $kind === '' || (str_starts_with($kind, 'icon:') && isset(MCC_LOOK_ICONS[substr($kind, 5)])) => $kind,
        default => null,
    };
    if ($mark === null || ($kind === 'letters' && !preg_match('/^[A-Za-z0-9]{1,' . MCC_LOOK_MARK_MAX . '}$/', $mark))) {
        return [null, 'The mark is one or two letters or numbers, or one of the drawings.'];
    }
    $welcome = typed_keep(in_str('welcome', 4000, '', $from));
    $login   = typed_keep(in_str('login', 2000, '', $from));
    if ($welcome === '' || strlen(typed_back($welcome)) > MCC_LOOK_WELCOME_MAX) {
        return [null, 'The welcome text is 1 to ' . MCC_LOOK_WELCOME_MAX . ' characters.'];
    }
    if (strlen(typed_back($login)) > MCC_LOOK_LOGIN_MAX) {
        return [null, 'The login message is at most ' . MCC_LOOK_LOGIN_MAX . ' characters.'];
    }
    return [['look_accent' => $hex, 'look_mark' => $mark, 'game_description' => $welcome, 'look_login' => $login], ''];
}

/** A scrap of the front page and of the game, wearing the choices. */
function look_preview(array $l): string
{
    global $set;
    $name = "<span class='brand-mark'>" . look_mark($l['look_mark']) . "</span><span class='brand-name'>" . staff_text((string)$set['game_name']) . '</span>';
    $s    = look_shades($l['look_accent']);
    return "<div class='lk-show' style='" . look_vars($l['look_accent']) . "'><div class='lk-front' style=\"background-image:url('" . art_city_url(1, 'night') . "')\"><div class='lk-hero'><div class='brand'>{$name}</div><p class='lk-big'>Build your name. Take the city.</p><p>"
        . typed_show($l['game_description']) . "</p></div><div class='lk-card'><p class='lk-h'>Log in</p>" . look_login($l['look_login']) . "<span class='lk-in'>Username</span><span class='lk-in'>Password</span><span class='btn'>Log in</span></div></div>
        <div class='lk-game'><div><p class='lk-h'>The Docks</p><p>A crate is missing and <span class='lk-link'>somebody</span> saw you near it. <span class='tag gold'>Jackpot</span></p><span class='btn'>Take the job</span> <span class='btn ghost'>Walk away</span></div>
        <p class='lk-sum'>As text on a panel: <b>" . number_format(look_contrast($s['acc'], '#1D1D21'), 1) . ' to 1</b>. Words on a button: <b>' . number_format(look_contrast($s['on-gold'], $s['acc']), 1) . ' to 1</b>. Both need ' . MCC_LOOK_CONTRAST . '.</p></div></div>';
}

$now  = ['look_accent' => (string)($set['look_accent'] ?? '') ?: MCC_LOOK_DEFAULT, 'look_mark' => (string)($set['look_mark'] ?? ''), 'game_description' => (string)$set['game_description'], 'look_login' => (string)($set['look_login'] ?? '')];
$said = '';
$look = ['look_accent' => look_accent()] + $now;
$form = null;                                  // what was typed, when it will not do
$step = 'choose';
if (staff_sent('staff_look', $said)) {
    [$sent, $why] = look_sent($_POST);
    $do = in_choice('do', ['preview', 'save'], '', $_POST);
    if ($sent === null || $do === '') {
        $said = staff_error($why ?: 'Choose what to do.');
        $form = $_POST;
    } elseif ($do === 'preview') {
        $look = $sent;
        $step = 'preview';
    } else {
        $change = array_filter($sent, fn (string $v, string $k): bool => $v !== $now[$k], ARRAY_FILTER_USE_BOTH);
        $look   = $sent;
        if (!$change) {
            $said = staff_error('That is how it looks already.');
        } else {
            $db->transaction(function () use ($db, $change): void {
                foreach ($change as $k => $v) {
                    $db->exec('UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = ?', [$k === 'look_accent' && $v === MCC_LOOK_DEFAULT ? '' : $v, $k]);
                }
            });
            $set = array_merge($set, $change);
            staff_log('Changed the look of the game: ' . implode(', ', array_map(fn (string $k): string => ['look_accent' => 'colour ' . $sent['look_accent'], 'look_mark' => 'mark', 'game_description' => 'welcome text', 'look_login' => 'login message'][$k], array_keys($change))));
            $said = play_outcome('win', 'The city has a new coat', 'Players see it on the next page they open.');
        }
    }
}

echo staff_page_head('Look of the game', 'One colour, a mark beside the name, and what people read before they come in. Nothing changes until you have seen it and saved it.') . $said;
$token = request_csrf_code('staff_look');
if ($step === 'preview') {
    $kept = ['do' => 'save', 'accent' => 'own', 'own' => $look['look_accent'], 'mark' => preg_match('/^[A-Za-z0-9]{1,2}$/', $look['look_mark']) ? 'letters' : $look['look_mark'],
        'letters' => $look['look_mark'], 'welcome' => typed_back($look['game_description']), 'login' => typed_back($look['look_login'])];
    echo '<h4>This is how it will look</h4>' . look_preview($look) . "<div class='lk-go'>" . staff_form('staff_look.php', 'staff_look', '', 'Save it', $kept, '', $token) . "<a class='btn ghost' href='staff_look.php'>Leave it as it was</a></div><h4>Or change it again</h4>";
} else {
    echo '<h4>As it is</h4>' . look_preview($look) . '<h4>Change it</h4>';
}

// the form: what was typed when it was refused, otherwise what is being looked at
$hex     = $form !== null ? look_hex(in_str('own', 10, '', $form)) : $look['look_accent'];
$pick    = $form !== null ? in_str('accent', 10, '', $form) : (isset(MCC_LOOK_ACCENTS[$look['look_accent']]) ? $look['look_accent'] : 'own');
$mark    = $form !== null ? in_str('mark', 20, '', $form) : ($look['look_mark'] === '' || str_starts_with($look['look_mark'], 'icon:') ? $look['look_mark'] : 'letters');
$letters = $form !== null ? in_str('letters', 10, '', $form) : ($mark === 'letters' ? $look['look_mark'] : '');
$fields  = "<fieldset class='lk-set'><legend>Colour</legend><div class='lk-colours'>";
foreach (MCC_LOOK_ACCENTS as $c => $name) {
    $fields .= "<label class='lk-c'><input type='radio' name='accent' value='{$c}'" . ($pick === $c ? ' checked' : '') . " /><i style='background:{$c}'></i>" . e($name) . '</label>';
}
$fields .= "<label class='lk-c'><input type='radio' name='accent' value='own'" . ($pick === 'own' ? ' checked' : '') . " /><i class='lk-any'>?</i>One of your own</label></div>" . staff_field('Your own colour', 'own', $form !== null ? in_str('own', 10, '', $form) : $hex, 'text', 'Six letters and numbers, such as #6CC5E8. It is refused if it cannot be read.')
    . "</fieldset><fieldset class='lk-set'><legend>Mark</legend><div class='lk-marks'><label class='lk-c'><input type='radio' name='mark' value=''" . ($mark === '' ? ' checked' : '') . " /><i class='lk-m'>" . look_mark('') . "</i>First letter</label><label class='lk-c'><input type='radio' name='mark' value='letters'" . ($mark === 'letters' ? ' checked' : '') . " /><i class='lk-m'>Ab</i>Your letters</label>";
foreach (MCC_LOOK_ICONS as $icon => $name) {
    $fields .= "<label class='lk-c'><input type='radio' name='mark' value='icon:{$icon}'" . ($mark === "icon:{$icon}" ? ' checked' : '') . " /><i class='lk-m'>" . ui_icon($icon, 20) . '</i>' . e($name) . '</label>';
}
$fields .= '</div>' . staff_field('Your letters', 'letters', $letters, 'text', 'One or two letters or numbers.') . '</fieldset>'
    . staff_field('Welcome text', 'welcome', $form !== null ? in_str('welcome', 4000, '', $form) : typed_back($look['game_description']), 'textarea', 'On the front page, beside the login form. Up to ' . MCC_LOOK_WELCOME_MAX . ' characters.')
    . staff_field('Login message', 'login', $form !== null ? in_str('login', 2000, '', $form) : typed_back($look['look_login']), 'textarea', 'Over the login form: a rule, a warning, tonight\'s maintenance. Leave it empty for none. Up to ' . MCC_LOOK_LOGIN_MAX . ' characters.');
echo staff_form('staff_look.php', 'staff_look', $fields, 'See how it looks', ['do' => 'preview'], '', $token);
$h->endpage();
