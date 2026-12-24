<?php
declare(strict_types=1);
/**
 * LMCodes: one part of the menu, with everything in it and what each thing is for (engine/mods/Places.php). ?at=mine is what
 * is going on for this player, what they have, and what they could begin (engine/mods/MenuMine.php).
 */
$macropage = 'hub.php';
global $db, $ir, $userid, $h;
require_once('globals.php');
$at = in_choice('at', [...array_keys(MCC_HUBS), 'mine'], 'you', $_GET);
$said = '';
if (isset($_POST['pin'])) {                                      // done, and then the page is asked for again: the menu above it was drawn before the press
    $key = in_str('pin', 60, '', $_POST);
    $off = isset($_POST['off']);
    $why = verify_csrf_code('pins', in_str('verf', 64, '', $_POST)) ? pin_set($ir, $key, !$off) : null;
    $_SESSION['pin_said'] = $why === null ? play_expired() : ($why !== '' ? play_outcome('info', 'Not now', $why)
        : play_outcome('info', $off ? 'Taken down' : 'Pinned', e(places_all($ir)[$key]['name']) . ($off ? ' is out of your menu. It has not gone anywhere.' : ' is in your menu now, on every page.')));
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header("Location: hub.php?at={$at}", true, 303);
    exit;
}
if (isset($_SESSION['pin_said'])) {
    $said = (string)$_SESSION['pin_said'];
    unset($_SESSION['pin_said']);
}
$mine = menu_mine((int)$userid);
$all = places_all($ir);
$free = (int)$ir['hospital'] <= 0 && (int)$ir['jail'] <= 0;

if ($at === 'mine') {
    echo "<h3>What you have</h3><p class='lede'>What is under way, what is yours, and what you could begin.</p>";
    $any = false;
    foreach (['going' => 'Going on', 'yours' => 'Yours', 'start' => 'Start something'] as $part => $title) {
        $rows = '';
        $links = $mine[$part] ?? [];
        if ($part === 'start') {                                 // what cannot be begun yet says from when, and comes last
            $theirs ??= places_theirs($mine, []);
            foreach ($links as &$l) {
                $l[3] = ($l[3] ?? '') !== '' || !isset($all[place_key($l[0])]) || place_open(place_key($l[0]), $ir, $theirs) ? ($l[3] ?? '') : 'level ' . $all[place_key($l[0])]['level'];
            }
            unset($l);
            usort($links, fn (array $a, array $b): int => (sscanf((string)$a[3], 'level %d')[0] ?? 0) <=> (sscanf((string)$b[3], 'level %d')[0] ?? 0));
        }
        foreach ($links as $l) {
            $p = $all[place_key($l[0])] ?? null;
            $rows .= "<li><a href='{$l[0]}'>" . ($l[1][0] === '<' ? $l[1] : ui_icon($l[1], 22)) . "<span><b>{$l[2]}</b><small>" . ($part === 'going' ? ($l[5] ?? '') ?: e($p['name'] ?? '') : e($p['line'] ?? '')) . '</small></span>'
                . (($l[3] ?? '') !== '' && $l[3] !== 0 ? "<em class='" . (!empty($l[4]) ? 'hot' : '') . "'>" . e((string)$l[3]) . '</em>' : '') . '</a></li>';
        }
        if ($rows !== '') {
            $any = true;
            echo "<section class='hub' id='{$part}'><h4>{$title}</h4><ul class='places'>{$rows}</ul></section>";
        }
    }
    echo $any ? '' : "<p class='quiet'>That could not be worked out just now. Every place is still under <a href='explore.php'>Explore</a>.</p>";
    $h->endpage();
    exit;
}

[$name, $icon, $what, $groups] = MCC_HUBS[$at];
$marks = $free ? home_marks(home_suggestions($ir)) : [];
foreach ($mine['going'] ?? [] as $l) {
    if (($l[3] ?? '') !== '') {
        $marks[place_key($l[0])] ??= ['text' => (string)$l[3], 'hot' => !empty($l[4])];
    }
}
$theirs = places_theirs($mine, $marks);
$named = places_named($mine);
$pins = pins_of(once('menu_facts', fn () => null)['pins'] ?? null);
$token = request_csrf_code('pins');
echo "<header class='hub-head'>" . ui_icon($icon, 34) . "<div><h3>{$name}</h3><p>{$what}</p></div></header><nav class='hub-tabs' aria-label='Parts of the game'>";
foreach (MCC_HUBS as $id => [$n, $i]) {
    echo "<a href='hub.php?at={$id}'" . ($id === $at ? " class='on' aria-current='page'" : '') . '>' . ui_icon($i, 18) . "<span>{$n}</span></a>";
}
echo "</nav>{$said}<div class='hubs'>";
$later = [];
foreach ($groups as $title => $keys) {
    $rows = '';
    foreach ($keys as $key) {
        if (!isset($all[$key])) {
            continue;
        }
        if (!place_open($key, $ir, $theirs)) {
            $later[$all[$key]['level']][] = $all[$key]['name'];
            continue;
        }
        $on = in_array($key, $pins, true);
        $plain = e($all[$key]['name']);
        $pin = "<form action='hub.php?at={$at}' method='post' class='pin'><input type='hidden' name='verf' value='" . e($token) . "' />" . ($on ? "<input type='hidden' name='off' value='1' />" : '')
            . "<button name='pin' value='" . e($key) . "' aria-pressed='" . ($on ? 'true' : 'false') . "' aria-label='" . ($on ? "Take {$plain} out of the menu" : "Pin {$plain} to the menu") . "' title='" . ($on ? 'In your menu' : 'Pin to your menu') . "'>" . ui_icon('pin', 20) . '</button></form>';
        $rows .= place_row($all[$key], $marks[$key] ?? null, isset($named[$key]) ? $named[$key] : '', $pin);
    }
    echo $rows === '' ? '' : "<section class='hub'><h4>{$title}</h4><ul class='places'>{$rows}</ul></section>";
}
echo '</div>';
if ($later) {
    ksort($later);
    echo "<section class='ahead'><h4>Opening later</h4><ul>";
    foreach ($later as $level => $names) {
        echo "<li><b>Level {$level}</b><span>" . e(implode(', ', $names)) . '</span></li>';
    }
    echo '</ul></section>';
}
echo "<p class='quiet hub-foot'>The pin keeps a place in your menu on every page. There is room for " . MCC_PIN_MOST . '.' . ($at === 'you' ? " <a href='hub.php?at=mine'>What you have, and what you could begin</a>." : '') . '</p>';
$h->endpage();
