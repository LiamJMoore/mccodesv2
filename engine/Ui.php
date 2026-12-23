<?php
declare(strict_types=1);

/**
 * The game's look: its icons, and the pieces of page the menu and the Explore hub are built from.
 * The icons are drawn here as simple line shapes, so the game needs no icon font and no image files.
 */
const MCC_ICONS = [
    'home' => 'M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10',
    'compass' => 'M12 3a9 9 0 100 18 9 9 0 000-18zM15.5 8.5l-2 5-5 2 2-5z',
    'bell' => 'M6 16v-5a6 6 0 1112 0v5l2 2H4zM10 20a2 2 0 004 0',
    'mail' => 'M3 6h18v12H3zM3 7l9 7 9-7',
    'bag' => 'M5 8h14l-1 12H6zM9 8V6a3 3 0 016 0v2',
    'dumbbell' => 'M4 9v6M7 7v10M17 7v10M20 9v6M7 12h10',
    'mask' => 'M3 8c3-2 6-2 9 0 3-2 6-2 9 0 0 5-2 9-5 9-2 0-3-2-4-2s-2 2-4 2c-3 0-5-4-5-9zM8 12h2M14 12h2',
    'briefcase' => 'M3 8h18v11H3zM9 8V5h6v3M3 13h18',
    'cap' => 'M2 9l10-5 10 5-10 5zM6 11v5c2 2 10 2 12 0v-5',
    'cross' => 'M9 3h6v6h6v6h-6v6H9v-6H3V9h6z',
    'bars' => 'M4 4h16v16H4zM9 4v16M15 4v16',
    'gift' => 'M4 10h16v10H4zM3 7h18v3H3zM12 7v13M12 7c-2-4-6-3-5 0M12 7c2-4 6-3 5 0',
    'target' => 'M12 3a9 9 0 100 18 9 9 0 000-18zM12 7a5 5 0 100 10 5 5 0 000-10zM12 11a1 1 0 100 2 1 1 0 000-2z',
    'star' => 'M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z',
    'medal' => 'M8 3l4 7 4-7M12 10a5 5 0 100 10 5 5 0 000-10z',
    'crosshair' => 'M12 4a8 8 0 100 16 8 8 0 000-16zM12 2v5M12 17v5M2 12h5M17 12h5',
    'hammer' => 'M14 4l6 6-3 3-6-6zM12.5 8.5L4 17l3 3 8.5-8.5',
    'chart' => 'M4 20V4M4 20h16M7 15l4-5 3 3 5-7',
    'flag' => 'M5 21V4M5 4h12l-2 4 2 4H5',
    'ticket' => 'M3 8a2 2 0 002-2h14a2 2 0 002 2v2a2 2 0 000 4v2a2 2 0 00-2 2H5a2 2 0 00-2-2v-2a2 2 0 000-4zM14 6v12',
    'paw' => 'M12 13c-3 0-5 2.5-5 5 0 1.5 1.5 2 5 2s5-.5 5-2c0-2.5-2-5-5-5zM6 9a1.6 2 0 100 4 1.6 2 0 000-4zM18 9a1.6 2 0 100 4 1.6 2 0 000-4zM9.5 4a1.6 2 0 100 4 1.6 2 0 000-4zM14.5 4a1.6 2 0 100 4 1.6 2 0 000-4z',
    'crate' => 'M3 8l9-5 9 5v8l-9 5-9-5zM3 8l9 5 9-5M12 13v8',
    'vault' => 'M4 5h16v14H4zM12 9a3 3 0 100 6 3 3 0 000-6zM12 12h3M7 19v2M17 19v2',
    'trophy' => 'M7 4h10v5a5 5 0 01-10 0zM7 6H4c0 3 1 4 3 4M17 6h3c0 3-1 4-3 4M12 14v4M8 20h8',
    'cart' => 'M3 4h2l2.5 11h10L20 7H6.5M9 20a1 1 0 100-2 1 1 0 000 2zM17 20a1 1 0 100-2 1 1 0 000 2z',
    'gold' => 'M3 18l2.5-7h10L18 18zM5.5 11L9 7h9l-2.5 4M18 7l3 6-3 5',
    'gem' => 'M6 4h12l3 5-9 11L3 9zM3 9h18M9 4l-2 5 5 11 5-11-2-5',
    'chat' => 'M4 5h16v11H9l-5 4z',
    'megaphone' => 'M4 10v4l10 4V6zM14 9a3 3 0 010 6M6 14l1 5h3l-1-4',
    'news' => 'M4 5h13v14H6a2 2 0 01-2-2zM17 9h3v8a2 2 0 01-2 2M7 9h7M7 13h7M7 16h4',
    'search' => 'M11 4a7 7 0 100 14 7 7 0 000-14zM20 20l-4-4',
    'users' => 'M8 11a3 3 0 100-6 3 3 0 000 6zM2 20c0-3 3-5 6-5s6 2 6 5M16 11a3 3 0 100-6M18 15c2 .5 4 2 4 5',
    'shield' => 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z',
    'gear' => 'M12 9a3 3 0 100 6 3 3 0 000-6zM12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2',
    'alert' => 'M12 3l10 17H2zM12 10v5M12 17.5v.5',
    'help' => 'M12 3a9 9 0 100 18 9 9 0 000-18zM9.5 9.5a2.5 2.5 0 114 2c-1 .7-1.5 1.2-1.5 2.5M12 17v.5',
    'book' => 'M5 4h13v16H7a2 2 0 01-2-2zM5 18a2 2 0 012-2h11',
    'user' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21c0-4 4-6 8-6s8 2 8 6',
    'logout' => 'M10 4H5v16h5M14 8l4 4-4 4M18 12H9',
    'heart' => 'M12 20S4 14.5 4 9a4 4 0 018-1 4 4 0 018 1c0 5.5-8 11-8 11z',
    'ban' => 'M12 3a9 9 0 100 18 9 9 0 000-18zM6 6l12 12',
    'bank' => 'M3 9l9-5 9 5M5 9v9M9 9v9M15 9v9M19 9v9M3 20h18',
    'dice' => 'M5 5h14v14H5zM9 9v.5M15 15v.5M15 9v.5M9 15v.5M12 12v.5',
    'plane' => 'M3 13l18-8-6 16-3-7z',
    'swords' => 'M5 4l10 10M4 20l4-4M19 4L9 14M20 20l-4-4M6 15l3 3M18 15l-3 3',
    'poll' => 'M5 20V10M12 20V4M19 20v-7',
    'list' => 'M8 6h12M8 12h12M8 18h12M4 6v.5M4 12v.5M4 18v.5',
    'menu' => 'M4 7h16M4 12h16M4 17h16',
    'bolt' => 'M13 3L5 14h6l-1 7 8-11h-6z',
    'map' => 'M3 6l6-2 6 2 6-2v14l-6 2-6-2-6 2zM9 4v14M15 6v14',
    'tree' => 'M12 4a2 2 0 100 4 2 2 0 000-4zM5 16a2 2 0 100 4 2 2 0 000-4zM19 16a2 2 0 100 4 2 2 0 000-4zM12 8v4M5 16v-4h14v4',
    'sound' => 'M4 10v4h4l5 4V6l-5 4zM16 9a4 4 0 010 6M18.5 6.5a8 8 0 010 11',
    'fist' => 'M6 11V8a1.5 1.5 0 013 0V7a1.5 1.5 0 013 0v0a1.5 1.5 0 013 0v1a1.5 1.5 0 013 0v6c0 4-2 6-6 6s-6-2-6-5zM6 13h6',
    'clock' => 'M12 3a9 9 0 100 18 9 9 0 000-18zM12 7v5l3 3',
    'lock' => 'M6 11h12v9H6zM8 11V8a4 4 0 018 0v3',
    'check' => 'M5 12l5 5 9-10',
    'car' => 'M3 13l2-6h14l2 6v5H3zM3 13h18M7 18v2M17 18v2M6.5 15.5h1M16.5 15.5h1',
    'barrel' => 'M7 3h10c2 6 2 12 0 18H7C5 15 5 9 7 3zM5.7 8h12.6M5.7 16h12.6',
    'pick' => 'M4 7c5-4 11-4 16 0M12 4.5V21',
    'eye' => 'M2 12c5-8 15-8 20 0-5 8-15 8-20 0zM12 9a3 3 0 100 6 3 3 0 000-6z',
    'cards' => 'M4 6l9-2 3 13-9 2zM16 7l4 1-3 12-5-1',
    'hall' => 'M3 10l9-6 9 6zM5 10v8M10 10v8M14 10v8M19 10v8M3 20h18',
    'phone' => 'M4 9c0-6 16-6 16 0v2h-4V8.500c-2-1-6-1-8 0V11H4zM8 12h8l3 7H5zM12 14a1.500 1.500 0 100 3 1.500 1.500 0 000-3z',
    'lamp' => 'M9 21h6M12 21V9M8 9h8l-1.500-5h-5zM12 4V2',
    'leaf' => 'M6 18C4 9 11 4 20 4c0 9-4 16-13 14M4 21c1-5 4-8 9-10',
    'anchor' => 'M12 4a2 2 0 100 4 2 2 0 000-4zM12 8v12M8 11h8M4 14c0 4 4 6 8 6s8-2 8-6',
    'sun' => 'M12 8a4 4 0 100 8 4 4 0 000-8zM12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2',
    'moon' => 'M19 14.500A8 8 0 119.500 5a6.500 6.500 0 009.500 9.500z',
    'cloud' => 'M7 18a4 4 0 01-.500-8 5.500 5.500 0 0110.500-1.500A4.500 4.500 0 0117 18z',
    'rain' => 'M7 14a3.500 3.500 0 01-.500-7A5 5 0 0116 5.500 4 4 0 0117 14zM8 17l-1 3.500M12.500 17l-1 3.500M17 17l-1 3.500',
    'storm' => 'M7 13a3.500 3.500 0 01-.500-7A5 5 0 0116 4.500 4 4 0 0117 13zM12.500 13l-3 5h4l-2.500 4',
    'fog' => 'M7 11a3.500 3.500 0 01-.500-7A5 5 0 0116 3.500 4 4 0 0117 11zM4 15h13M7 18.500h13M5 22h10',
    'snow' => 'M12 2v20M3.500 7l17 10M20.500 7l-17 10M9.500 3.500L12 6l2.500-2.500M9.500 20.500L12 18l2.500 2.500',
    'heat' => 'M10 13.500V5a2 2 0 114 0v8.500a4.500 4.500 0 11-4 0zM12 9v8M18 5h3M18 9h2',
    'key' => 'M14 10a4 4 0 10-3.5 4L4 20v-3h3v-3h3l.5-.5',
];

function ui_icon(string $name, int $size = 18): string
{
    $d = MCC_ICONS[$name] ?? MCC_ICONS['star'];
    return "<svg class='ic' viewBox='0 0 24 24' width='{$size}' height='{$size}' fill='none' stroke='currentColor' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round' aria-hidden='true'><path d='{$d}'/></svg>";
}

/** The page being shown, as "gym.php". */
function ui_here(): string
{
    return basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
}

/**
 * One menu link: icon (its name, or an <svg> of its own), words, and a small count or word beside it when there is something waiting.
 * $place: what the place is called, when the words are something else ("Your Gang" for a link that says "Red Hand"). HTML, as $label is.
 */
function ui_link(string $href, string $icon, string $label, string|int $badge = '', bool $hot = false, string $place = ''): string
{
    $on = ui_here() === basename((string)parse_url($href, PHP_URL_PATH));
    $b = $badge !== '' && $badge !== 0 && $badge !== '0' ? "<em class='nav-badge'>" . e((string)$badge) . '</em>' : '';
    $title = $place !== '' && $place !== $label ? " title='{$place}: {$label}'" : '';
    return "<a href='{$href}' class='nav-a" . ($on ? ' on' : '') . ($hot ? ' hot' : '') . "'{$title}" . ($on ? " aria-current='page'" : '') . '>' . ($icon[0] === '<' ? $icon : ui_icon($icon)) . "<span>{$label}</span>{$b}</a>";
}

/** A titled group of menu links. $links is a list of ui_link() strings. */
function ui_group(string $title, array $links): string
{
    $links = array_filter($links);
    return $links ? "<div class='nav-group'><b>" . e($title) . '</b>' . implode('', $links) . '</div>' : '';
}

/** The same, folded away under its title until it is wanted. $open: it holds the page being shown. */
function ui_fold(string $title, array $links, bool $open = false): string
{
    $links = array_filter($links);
    return $links ? "<details class='nav-group nav-fold'" . ($open ? ' open' : '') . '><summary><b>' . e($title) . '</b></summary><div>' . implode('', $links) . '</div></details>' : '';
}

/** A card on the Explore hub. */
function ui_card(string $href, string $icon, string $title, string $text, string $tone = ''): string
{
    return "<a class='hub-card {$tone}' href='{$href}'><span class='hub-ic'>" . ui_icon($icon, 22) . "</span><b>" . e($title) . '</b><small>' . e($text) . '</small></a>';
}

/** An address with the file's date on it, so a browser fetches it again only when it has changed. */
function ui_file(string $path): string
{
    return $path . '?' . (int)@filemtime(dirname(__DIR__) . '/' . $path);
}

/** The stylesheets for this page. A page called gym.php may have css/page/gym.css; it is linked by itself. */
function ui_css(): string
{
    $out = '';
    $staff = str_starts_with(ui_here(), 'staff') || in_array(ui_here(), ['preferences.php', 'jailuser.php', 'mailban.php'], true);
    foreach (['css/global.css', 'css/game.css', 'css/v4.css', 'css/feel.css', 'css/shell.css', 'css/world.css', 'css/staff-mark.css', 'css/plates.css', $staff ? 'css/page/staff-ui.css' : '', 'css/page/' . basename(ui_here(), '.php') . '.css'] as $f) {
        if (is_file(dirname(__DIR__) . '/' . $f)) {
            $out .= "<link href='" . ui_file($f) . "' rel='stylesheet' />\n";
        }
    }
    return $out . look_css();       // the accent colour staff chose, if any (engine/mods/Look.php)
}

/** The scripts for this page: the shared ones, any in js/shell/, and js/page/<page>.js if there is one. */
function ui_js(): string
{
    $root = dirname(__DIR__) . '/';
    $files = ['js/play.js', 'js/notify.js', 'js/live.js', 'js/app.js'];
    foreach (glob($root . 'js/shell/*.js') ?: [] as $f) {
        $files[] = 'js/shell/' . basename($f);
    }
    if (str_starts_with(ui_here(), 'staff')) {
        $files[] = 'js/page/staff-ui.js';              // the staff area's search box, saved replies and previews
    }
    $files[] = 'js/page/' . basename(ui_here(), '.php') . '.js';
    $out = '';
    foreach ($files as $f) {
        if (is_file($root . $f)) {
            $out .= "<script src='" . ui_file($f) . "' defer></script>\n";
        }
    }
    return $out;
}

/** A line for the skyline may ask this much of the database and still be part of the page. */
const MCC_NOTE_ASKS = 2;

/** The skyline across the top of every page: the city the player is in, by the time of day. */
function ui_scene(array $ir): string
{
    $isle = $GLOBALS['MCC_ISLE'] ?? null;                            // on their own island, the view from its beach
    if ($isle !== null) {
        return "<div class='scene' style=\"background-image:url('" . island_beach_url($isle['seed']) . "')\"><p class='scene-where'>" . e($isle['name']) . '<small>Your island</small></p></div>';
    }
    global $db;
    $city = city_name((int)$ir['location']);
    $note = '';
    foreach ($GLOBALS['mcc_scene_notes'] ?? [] as $fn) {           // a system may add a line, such as an event running in the city. Only the first line is shown and those after it are not asked, so a clock goes in front (array_unshift) and always gives ''
        if ($note !== '') {
            break;
        }
        $asked = $db->num_queries - (int)($GLOBALS['MCC_CLOCK_QUERIES'] ?? 0);
        $from = count($db->queries);
        $note = (string)backstage(fn () => $fn($ir), '');
        $asked = $db->num_queries - (int)($GLOBALS['MCC_CLOCK_QUERIES'] ?? 0) - $asked;
        if ($note === '' && $asked > 0 && ($asked > MCC_NOTE_ASKS || preg_grep('/^\s*(UPDATE|INSERT|DELETE|REPLACE)/i', array_slice($db->queries, $from)))) {
            $GLOBALS['MCC_CLOCK_QUERIES'] = (int)($GLOBALS['MCC_CLOCK_QUERIES'] ?? 0) + $asked;      // it said nothing, and wrote something down or asked a lot: that was the city's timed work, not this page's (header.php)
        }
    }
    $w = weather_at((int)$ir['location']);
    return "<div class='scene wx-{$w['key']} as-{$w['as']}' data-weather='{$w['key']}' data-hour='" . art_hour() . "' style=\"background-image:url('" . art_city_url((int)$ir['location']) . "')\">" . weather_falling($w)
        . "<p class='scene-where'>" . e($city) . ($note !== '' ? "<small>{$note}</small>" : '') . '<small>' . (weather_said($w, ui_here()) ?: ($note === '' ? weather_hour_name() : '')) . '</small></p>' . weather_chip($w) . (function_exists('year_sky') ? year_sky() : '') . '</div>';
}

/** A menu link or hub card for a page that may not be installed: nothing at all when the page is missing. */
function ui_if(string $page, callable $make): string
{
    return is_file(dirname(__DIR__) . '/' . $page) ? (string)$make() : '';
}

/** Every city: number => name. Asked for once a page; a page that has read the cities for itself hands them over with once('city_names', ...). */
function city_names(): array
{
    global $db;
    return once('city_names', fn (): array => array_column($db->all('SELECT `cityid`, `cityname` FROM `cities` LIMIT 200'), 'cityname', 'cityid'));
}

function city_name(int $id): string
{
    global $db;
    return once("city_name_{$id}", function () use ($db, $id): string {
        return (string)(city_names()[$id] ?? $db->value('SELECT `cityname` FROM `cities` WHERE `cityid` = ?', [$id], ''));
    });
}
