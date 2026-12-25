<?php
declare(strict_types=1);
/**
 * LMCodes: "This phone". What belongs to the device in the player's hand: its tab bar, text size and calm mode (cookies,
 * engine/mods/Swift.php), and what it may be told when the game is closed (engine/mods/Push.php).
 * Everything here is a plain form, so it works with no JavaScript; only turning notifications on needs the browser's help.
 */
require_once('globals.php');
global $db, $h, $userid;
$me = (int)$userid;

/** Keep something on this device for a year. */
function app_keep(string $name, string $value): void
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    setcookie($name, $value, ['expires' => $value === '' ? 1 : time() + 31536000, 'path' => '/', 'secure' => $https, 'samesite' => 'Lax']);
}

$said = in_choice('said', ['kept', 'old', 'gone'], '', $_GET);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['bar', 'look', 'tell', 'forget'], '', $_POST);
    $said = 'old';
    if ($do !== '' && verify_csrf_code("app_{$do}", in_str('verf', 100, '', $_POST))) {
        $said = 'kept';
        if ($do === 'bar') {
            $asked = is_array($_POST['tab'] ?? null) ? $_POST['tab'] : [];
            $tabs  = [];
            foreach ($asked as $t) {
                if (is_string($t) && isset(SWIFT_TABS[$t]) && !in_array($t, $tabs, true) && count($tabs) < SWIFT_TAB_SLOTS) {
                    $tabs[] = $t;
                }
            }
            app_keep('mcc_tabs', $tabs && !isset($_POST['first']) ? implode('.', array_map(fn (string $t): string => basename($t, '.php'), $tabs)) : '');
        } elseif ($do === 'look') {
            app_keep('mcc_text', in_choice('size', array_map('strval', array_keys(SWIFT_SIZES)), '', $_POST));
            app_keep('mcc_calm', isset($_POST['calm']) ? '1' : '');
        } elseif ($do === 'tell') {
            $kinds = array_filter(is_array($_POST['kind'] ?? null) ? $_POST['kind'] : [], 'is_string');
            $old   = push_prefs($me);
            $quiet = isset($_POST['quiet']);
            $from  = in_int('from', 22, $_POST);
            $to    = in_int('to', 8, $_POST);
            push_choose($me, $kinds, $quiet ? max(0, min(23, $from)) : 0, $quiet ? max(0, min(23, $to)) : 0, in_int('per_day', 3, $_POST), in_str('zone', 48, '', $_POST) ?: (string)($old['zone'] ?? 'UTC'));
        } else {
            $db->exec('DELETE FROM `v4_push_devices` WHERE `id` = ? AND `userid` = ?', [in_int('id', 0, $_POST), $me]);
            $said = 'gone';
        }
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header("Location: app.php?said={$said}", true, 303);        // a fresh page, so what was chosen is already in it
    exit;
}

$form = fn (string $do, string $inner, string $class = ''): string => "<form action='app.php' method='post' class='{$class}'><input type='hidden' name='do' value='{$do}' />" . request_csrf_html("app_{$do}") . $inner . '</form>';
echo "<h3>This phone</h3><p class='lede'>How the game sits in your hand. These belong to this device, not to your account, unless it says so.</p>";
if ($said !== '') {
    echo "<p class='notice' role='status'>" . ['kept' => 'Kept.', 'gone' => 'That device will hear nothing more.', 'old' => 'The page had expired, so nothing was changed. Try again.'][$said] . '</p>';
}

// ---- the tab bar
$tabs = swift_tabs();
$pick = '';
foreach (['First', 'Second', 'Third', 'Fourth'] as $i => $place) {
    $pick .= "<label>{$place}<select name='tab[]'>";
    foreach (SWIFT_TABS as $href => [$icon, $label]) {
        if (is_file(__DIR__ . '/' . $href)) {
            $pick .= "<option value='{$href}'" . (($tabs[$i] ?? '') === $href ? ' selected' : '') . ">{$label}</option>";
        }
    }
    $pick .= '</select></label>';
}
echo "<section class='card app-part' id='bar'><h4>The bar at the bottom</h4><p class='quiet'>Four places of your own. Go to and Menu stay where they are. On a phone, hold the bar to come back here.</p>"
    . $form('bar', "<div class='app-tabs'>{$pick}</div><div class='row'><button>Keep it like this</button><button class='ghost' name='first' value='1'>As it was at first</button></div>") . '</section>';

// ---- reading
$class = explode(' ', swift_html_class());
$sizes = '';
foreach (SWIFT_SIZES as $key => $label) {
    $on = $key === '' ? !array_intersect(['t1', 't2'], $class) : in_array($key, $class, true);
    $sizes .= "<label class='app-pick'><input type='radio' name='size' value='{$key}'" . ($on ? ' checked' : '') . " /><span class='app-size{$key}'>{$label}</span></label>";
}
echo "<section class='card app-part' id='look'><h4>Reading</h4>" . $form('look', "<fieldset><legend>Text size</legend><div class='app-picks'>{$sizes}</div></fieldset>
<label class='app-tick'><input type='checkbox' name='calm' value='1'" . (in_array('calm', $class, true) ? ' checked' : '') . " /><span><b>Calm</b><small>Nothing slides, counts up or flashes. On by itself when your phone asks for less motion.</small></span></label>
<button>Keep it like this</button>") . '</section>';

// ---- notifications
$p     = push_prefs($me);
$on    = $p['kinds'] ?? array_keys(array_filter(SWIFT_KINDS, fn (array $k): bool => $k[2]));
$quiet = $p === null || (int)$p['quiet_from'] !== (int)$p['quiet_to'];
$hours = function (string $name, int $now): string {
    $out = "<select name='{$name}'>";
    for ($i = 0; $i < 24; $i++) {
        $out .= "<option value='{$i}'" . ($i === $now ? ' selected' : '') . '>' . sprintf('%02d:00', $i) . '</option>';
    }
    return $out . '</select>';
};
$ticks = '';
$rounds = '';
foreach (swift_kinds() as $key => [$title, $words]) {
    $tick = "<label class='app-tick'><input type='checkbox' name='kind[]' value='{$key}'" . (in_array($key, $on, true) ? ' checked' : '') . " /><span><b>{$title}</b><small>{$words}</small></span></label>";
    isset(SWIFT_KINDS[$key]) ? $ticks .= $tick : $rounds .= $tick;
}
$many = '';
foreach (PUSH_PER_DAY as $n) {
    $many .= "<label class='app-pick'><input type='radio' name='per_day' value='{$n}'" . ((int)($p['per_day'] ?? 3) === $n ? ' checked' : '') . " /><span>" . ($n === 1 ? 'One' : ($n === 3 ? 'Three' : 'Five')) . '</span></label>';
}
$zone = (string)($p['zone'] ?? 'UTC');
$devices = $db->all('SELECT `id`, `name`, `made`, `mark` FROM `v4_push_devices` WHERE `userid` = ? ORDER BY `id`', [$me]);
echo "<section class='card app-part' id='tell'><h4>When the game is closed</h4>
<p class='quiet'>A notification when something happens to you. Off until you turn it on. What happens close together comes as one, and never while you are playing.</p>
<div class='app-push' data-push='" . ($devices ? '' : 'none') . "'><p data-push-now>Turning this on needs JavaScript.</p><div class='row'><button type='button' data-push-on hidden>Turn on for this device</button><button type='button' class='ghost' data-push-test hidden>Send one now</button><button type='button' class='ghost' data-push-off hidden>Turn off</button></div></div>"
    . $form('tell', "<fieldset><legend>Tell me when</legend>{$ticks}</fieldset>
<fieldset class='app-rounds'><legend>And when it is time again for</legend>{$rounds}</fieldset>
<fieldset><legend>At most, in a day</legend><div class='app-picks'>{$many}</div></fieldset>
<label class='app-tick'><input type='checkbox' name='quiet' value='1'" . ($quiet ? ' checked' : '') . " /><span><b>Quiet hours</b><small>What happens then waits until they are over.</small></span></label>
<div class='app-hours'><label>From" . $hours('from', $quiet ? (int)($p['quiet_from'] ?? 22) : 22) . '</label><label>Until' . $hours('to', $quiet ? (int)($p['quiet_to'] ?? 8) : 8) . "</label></div>
<p class='quiet'>By the clock in <span data-zone>" . e(str_replace('_', ' ', $zone)) . "</span>.<input type='hidden' name='zone' value='" . e($zone) . "' /></p>
<button>Keep it like this</button><p class='quiet'>These go for every device of yours.</p>");
if ($devices) {
    $rows = '';
    foreach ($devices as $d) {
        $rows .= "<li><span><b>" . e($d['name']) . '</b><small>since ' . date('j F', (int)$d['made']) . "</small></span><button class='ghost' name='id' value='{$d['id']}'>Forget it<span class='sr'>, " . e($d['name']) . '</span></button></li>';
    }
    echo '<h4>Devices that are told</h4>' . $form('forget', "<ul class='app-devices'>{$rows}</ul>");
}
echo "</section><section class='card app-part'><h4>Quick ways round</h4><dl class='app-keys'><div><dt>Go to</dt><dd><kbd>/</kbd> or <kbd>Ctrl K</kbd>. Finds places, players and things, and does &ldquo;deposit all&rdquo; or &ldquo;train strength 10&rdquo;.</dd></div>
<div><dt>Menu on a phone</dt><dd>Pull it down to put it away.</dd></div><div><dt>Your own order</dt><dd>Go to learns where you go most. It remembers on this device only.</dd></div></dl></section>";
$h->endpage();
