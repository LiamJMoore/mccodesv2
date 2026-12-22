<?php
declare(strict_types=1);

/**
 * The look of the game: its accent colour, the mark beside its name, the words on its front page and the notice over the
 * login form. Administrators change them on staff_look.php.
 *
 * All four are lines in the `settings` table, which every page has already read, so this asks the database nothing.
 * The colour reaches the pages as a few CSS variables (css/v4.css uses them everywhere) printed after the stylesheets.
 *
 * A colour is refused unless people can read it. Contrast is worked out as WCAG 2 does it: 4.5 to 1 is the least for
 * text of ordinary size. The accent is used three ways, and each is checked: as text on the game's panels, as the
 * lighter shade links are set in, and as a button with dark or white words on it.
 */
const MCC_LOOK_CONTRAST = 4.5;
const MCC_LOOK_DEFAULT = '#E3B53A';
const MCC_LOOK_PANELS = ['#0B0B0D', '#151518', '#1D1D21'];      // --bg, --card and --card2 in css/v4.css
const MCC_LOOK_MARK_MAX = 2;
const MCC_LOOK_LOGIN_MAX = 300;
const MCC_LOOK_WELCOME_MAX = 600;
/** Checked choices: tests/v4/desk.py works each one out again. */
const MCC_LOOK_ACCENTS = [
    '#E3B53A' => 'Streetlight gold', '#F0893A' => 'Sodium orange', '#E0A27A' => 'Old copper', '#F08D8D' => 'Faded rose', '#D99AE0' => 'Neon violet',
    '#9DB2F5' => 'Cigarette blue', '#6CC5E8' => 'Harbour blue', '#5CCBB4' => 'Verdigris', '#A9C957' => 'Absinthe', '#D8D2C2' => 'Bone',
];
/** Drawn marks, besides one or two letters: a setting of 'icon:vault' shows the vault. */
const MCC_LOOK_ICONS = ['crosshair' => 'Crosshair', 'vault' => 'Vault', 'mask' => 'Mask', 'dice' => 'Dice', 'fist' => 'Fist', 'swords' => 'Blades', 'eye' => 'Eye', 'key' => 'Key', 'bolt' => 'Bolt', 'flag' => 'Flag'];

/** How light a colour is, 0 to 1, as the eye sees it. */
function look_light(string $hex): float
{
    $out = 0.0;
    foreach ([[1, 0.2126], [3, 0.7152], [5, 0.0722]] as [$at, $weight]) {
        $c = hexdec(substr($hex, $at, 2)) / 255;
        $out += $weight * ($c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4);
    }
    return $out;
}

/** The contrast between two colours: 1 (the same) to 21 (black on white). */
function look_contrast(string $a, string $b): float
{
    [$a, $b] = [look_light($a), look_light($b)];
    return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
}

/** One colour with some of another mixed in. $share is how much of $b, 0 to 1. */
function look_mix(string $a, string $b, float $share): string
{
    $out = '#';
    foreach ([1, 3, 5] as $at) {
        $out .= sprintf('%02X', (int)round(hexdec(substr($a, $at, 2)) * (1 - $share) + hexdec(substr($b, $at, 2)) * $share));
    }
    return $out;
}

/** "#e3b53a", "E3B53A" or "#eb3" as "#E3B53A"; '' if it is not a colour. */
function look_hex(string $typed): string
{
    $t = strtoupper(ltrim(trim($typed), '#'));
    if (preg_match('/^[0-9A-F]{3}$/', $t)) {
        $t = $t[0] . $t[0] . $t[1] . $t[1] . $t[2] . $t[2];
    }
    return preg_match('/^[0-9A-F]{6}$/', $t) ? '#' . $t : '';
}

/** Everything made from one accent: the shades, the words on a button, and the tints behind gold tags and wins. */
function look_shades(string $hex): array
{
    $on = look_contrast('#181204', $hex) >= look_contrast('#FFFFFF', $hex) ? look_mix('#101010', $hex, 0.06) : '#FFFFFF';
    return ['acc' => $hex, 'acc2' => look_mix($hex, '#000000', 0.24), 'acc3' => look_mix($hex, '#FFFFFF', 0.28), 'gold' => $hex, 'on-gold' => $on,
        'acc-tint' => look_mix('#151518', $hex, 0.17), 'acc-dim' => look_mix('#151518', $hex, 0.11), 'acc-edge' => look_mix('#151518', $hex, 0.42)];
}

/** What is wrong with an accent, in words, or '' when people can read it. */
function look_unreadable(string $hex): string
{
    $s = look_shades($hex);
    $n = min(array_map(fn (string $panel): float => look_contrast($hex, $panel), MCC_LOOK_PANELS));
    if ($n < MCC_LOOK_CONTRAST) {
        return 'That colour is too dark to read on the game\'s panels: the contrast is ' . number_format(floor($n * 10) / 10, 1) . ' to 1 and it needs ' . MCC_LOOK_CONTRAST . '. Pick a lighter one.';
    }
    if (($n = look_contrast($s['on-gold'], $hex)) < MCC_LOOK_CONTRAST) {
        return 'Words on a button of that colour cannot be read: the contrast is ' . number_format($n, 1) . ' to 1 and it needs ' . MCC_LOOK_CONTRAST . '.';
    }
    if (look_contrast($s['acc3'], $s['acc-tint']) < MCC_LOOK_CONTRAST) {
        return 'Tags of that colour cannot be read. Pick a lighter one.';
    }
    return '';
}

/** The accent in use. A value that is not a readable colour, however it got there, counts as none. */
function look_accent(?array $from = null): string
{
    global $set;
    $hex = look_hex((string)(($from ?? $set)['look_accent'] ?? ''));
    return $hex !== '' && look_unreadable($hex) === '' ? $hex : MCC_LOOK_DEFAULT;
}

/** The variables as CSS declarations, for :root or for a preview box. */
function look_vars(string $hex): string
{
    $out = '';
    foreach (look_shades($hex) as $name => $value) {
        $out .= "--{$name}:{$value};";
    }
    return $out;
}

/** Printed by ui_css() after the stylesheets. Nothing at all while the game wears its own gold. */
function look_css(): string
{
    $hex = look_accent();
    return $hex === MCC_LOOK_DEFAULT ? '' : '<style>:root{' . look_vars($hex) . "}</style>\n";
}

/** The mark beside the game's name, safe to print: the letters or drawing staff chose, or the name's first letter. */
function look_mark(?string $mark = null): string
{
    global $set;
    $mark ??= (string)($set['look_mark'] ?? '');
    if (str_starts_with($mark, 'icon:') && isset(MCC_LOOK_ICONS[substr($mark, 5)])) {
        return ui_icon(substr($mark, 5), 22);
    }
    $name = html_entity_decode((string)($set['game_name'] ?? ''), ENT_QUOTES, 'ISO-8859-1');
    return e(preg_match('/^[A-Za-z0-9]{1,' . MCC_LOOK_MARK_MAX . '}$/', $mark) ? $mark : strtoupper(substr(trim($name), 0, 1)));
}

/** The notice over the login form, ready to print, or '' when there is none. $text is as typed_keep() keeps it. */
function look_login(?string $text = null): string
{
    global $set;
    $text = typed_show($text ?? (string)($set['look_login'] ?? ''));
    return $text === '' ? '' : "<p class='auth-notice' role='note'>" . ui_icon('megaphone', 18) . "<span>{$text}</span></p>";
}
