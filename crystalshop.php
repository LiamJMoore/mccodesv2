<?php
declare(strict_types=1);
/**
 * The Crystal Shop: flasks filled as far as your own bars are, your name in the colours you could have, and a tray of pins.
 * The work is in engine/mods/Perks.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['refill', 'colour', 'badge', 'show', 'mission'], '', $_POST);
    if (!verify_csrf_code('crystalshop', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $what = in_str('what', 32, '', $_POST);
        $why = match ($do) {
            'refill' => perk_refill($userid, $what),
            'colour' => perk_colour($userid, $what),
            'badge' => perk_badge_buy($userid, $what),
            'show' => perk_badge_show($userid, $what) ? null : 'You do not own that badge.',
            'mission' => perk_extra_mission($userid, (int)$ir['level']),
            default => 'Nothing was chosen.',
        };
        $words = ['refill' => 'It tastes of metal, and it works.', 'colour' => 'People will notice, or pretend not to.', 'badge' => 'You pin it on.', 'show' => 'You look yourself over in the glass.', 'mission' => "It is on your <a href='missions.php'>list</a>."];
        $said = $why === null ? play_outcome('win', 'Sold', '<b>Done.</b> ' . $words[$do]) : play_outcome('lose', 'Not sold', e($why));
    }
}
$me = $db->row('SELECT `crystals`, `brave`, `maxbrave`, `will`, `maxwill`, `hp`, `maxhp`, `username` FROM `users` WHERE `userid` = ?', [$userid]);
$GLOBALS['mcc_perks_stale'][$userid] = true;
$own = perks_of($userid);
$gems = (int)$me['crystals'];
$token = request_csrf_code('crystalshop');
$form = fn (string $do, string $what, string $inner, string $class = ''): string => play_form('crystalshop.php', 'crystalshop', $inner, ['do' => $do, 'what' => $what], $class, $token);
$price = fn (int $n): string => $n . ' ' . ui_icon('gem', 15) . "<span class='sr'>crystals</span>";

echo "<h3>Crystal Shop</h3>{$said}<div class='purse'><b>" . number_format($gems) . "</b><span>crystals. <a href='store.php'>Get more</a></span></div><section class='flasks'>";
foreach (MCC_PERK_REFILLS as $bar => $r) {
    $used = perk_used_today($userid, 'refill:' . $bar);
    $full = (int)$me[$bar] >= (int)$me['max' . $bar];
    $dots = '';
    for ($i = 0; $i < $r['a_day']; $i++) {
        $dots .= '<i' . ($i < $used ? " class='gone'" : '') . '></i>';
    }
    echo '<div>' . perk_flask($bar, (int)$me[$bar] / max(1, (int)$me['max' . $bar])) . '<div><h4>' . e($r['name']) . '</h4><p>' . e($r['what']) . "</p><p class='now'>" . number_format((int)$me[$bar]) . ' of ' . number_format((int)$me['max' . $bar]) . "</p><p class='dots'>{$dots}<span>" . ($r['a_day'] - $used) . ' left today</span></p>'
        . ($used >= $r['a_day'] ? "<p class='quiet'>More tomorrow.</p>" : ($full ? "<p class='quiet'>You are full.</p>" : $form('refill', $bar, '<button' . ($gems < $r['price'] ? ' disabled' : '') . '>Drink it for ' . $price($r['price']) . '</button>'))) . '</div></div>';
}
$has = isset($own['name_colour']);
echo "</section><section class='mirror'><div class='glass'><p>" . perk_name($userid, (string)$me['username']) . '</p><small>how everybody sees you</small></div><div><h4>Your name in colour</h4><p>' . ($has ? 'You own a colour. Changing it is free, as often as you like.' : 'Shown on your profile, the hitlist and the leaderboards. ' . MCC_PERK_COLOUR_PRICE . ' crystals, once. Changing it afterwards is free.') . "</p><div class='inks'>";
foreach (MCC_PERK_COLOURS as $name => $hex) {
    $on = ($own['name_colour'] ?? '') === $hex;
    echo $form('colour', $name, "<button class='ink' style='--ink-c:{$hex}'" . ($on || (!$has && $gems < MCC_PERK_COLOUR_PRICE) ? ' disabled' : '') . '><b>' . e((string)$me['username']) . '</b><small>' . e($name) . ($on ? ', worn' : '') . '</small></button>');
}
echo "</div></div></section><h4>Pins</h4><p class='quiet'>Worn beside your name. They do nothing at all, and everybody knows what they cost.</p><ul class='tray'>";
foreach (MCC_PERK_BADGES as $key => $b) {
    $owned = isset($own['badge:' . $key]);
    $shown = ($own['badge_shown'] ?? '') === $key;
    echo '<li>' . perk_badge_art($key, $owned) . '<b>' . e($b['name']) . '</b>' . ($owned ? ($shown ? $form('show', '', "<button class='ghost'>Take it off</button>") : $form('show', $key, "<button class='ghost'>Wear it</button>"))
        : $form('badge', $key, "<button class='ghost'" . ($gems < $b['price'] ? ' disabled' : '') . '>' . $price($b['price']) . '</button>')) . '</li>';
}
$today = missions_today($userid, (int)$ir['level']);
echo "</ul><section class='extra'><div><h4>One more job</h4><p>A fourth <a href='missions.php'>mission</a> for today, with its own reward. Once a day.</p></div>"
    . (count($today) > MCC_MISSIONS_A_DAY ? "<p><b>You have today's.</b> <a href='missions.php'>See it</a></p>" : $form('mission', '', '<button' . ($gems < MCC_PERK_MISSION_PRICE ? ' disabled' : '') . '>Take it for ' . $price(MCC_PERK_MISSION_PRICE) . '</button>')) . '</section>';
$h->endpage();
