<?php
declare(strict_types=1);
/**
 * The Gold Shop: flasks filled as far as your own bars are, the things that last, your name in the colours you could
 * have, and a tray of pins. The work is in engine/mods/Perks.php and engine/mods/Members.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['refill', 'keep', 'colour', 'badge', 'show', 'mission'], '', $_POST);
    if (!verify_csrf_code('crystalshop', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $what = in_str('what', 32, '', $_POST);
        $why = match ($do) {
            'refill' => perk_refill($userid, $what),
            'keep' => upgrade_buy($userid, $what),
            'colour' => perk_colour($userid, $what),
            'badge' => perk_badge_buy($userid, $what),
            'show' => perk_badge_show($userid, $what) ? null : 'You do not own that badge.',
            'mission' => perk_extra_mission($userid, (int)$ir['level']),
            default => 'Nothing was chosen.',
        };
        $words = ['refill' => 'It tastes of metal, and it works.', 'keep' => 'It is yours for good, member or not.', 'colour' => 'People will notice, or pretend not to.', 'badge' => 'You pin it on.', 'show' => 'You look yourself over in the glass.', 'mission' => "It is on your <a href='missions.php'>list</a>."];
        $said = $why === null ? play_outcome('win', 'Sold', '<b>Done.</b> ' . $words[$do]) : play_outcome('lose', 'Not sold', e($why));
    }
}
$me = $db->row('SELECT `crystals`, `energy`, `maxenergy`, `brave`, `maxbrave`, `will`, `maxwill`, `hp`, `maxhp`, `username` FROM `users` WHERE `userid` = ?', [$userid]);
$GLOBALS['mcc_perks_stale'][$userid] = true;
$own = perks_of($userid);
$gems = (int)$me['crystals'];
$token = request_csrf_code('crystalshop');
$form = fn (string $do, string $what, string $inner, string $class = ''): string => play_form('crystalshop.php', 'crystalshop', $inner, ['do' => $do, 'what' => $what], $class, $token);
$price = fn (int $n): string => $n . ' ' . ui_icon('gold', 15) . "<span class='sr'>gold</span>";
$limits = patron_limits();
$used_today = perks_used_today($userid);
$hand = tokens_of($userid);
$holds = array_filter([$hand['refill'] > 0 ? $hand['refill'] . ($hand['refill'] === 1 ? ' refill' : ' refills') : '', $hand['hours'] > 0 ? $hand['hours'] . ($hand['hours'] === 1 ? ' hour' : ' hours') . ' of finishing now' : '']);
$about = store_about(10);
$offer = '';                       // the cheapest thing they cannot afford yet: one quiet line about it, not one on every button
foreach (array_map(fn (string $b): array => [refill_price($b), 'a refill'], array_keys(MCC_PERK_REFILLS)) + array_map(fn (array $u): array => [$u['price'], lcfirst($u['name'])], array_diff_key(MCC_UPGRADES, array_filter(MCC_UPGRADES, fn (string $k): bool => patron_has($userid, $k) !== '', ARRAY_FILTER_USE_KEY))) as [$n, $what]) {
    $offer = $offer === '' && $gems < $n ? store_short($n, $gems, 'crystalshop.php', $what) : $offer;
}

echo "<h3>Gold Shop</h3>{$said}<div class='purse'><b>" . number_format($gems) . "</b><span>gold. <a href='store.php'>Get more</a></span></div>" . ($holds ? "<p class='hand'><b>In hand:</b> " . implode(' and ', $holds) . '. They are used before your gold is.</p>' : '')
    . ($about !== '' ? "<p class='quiet'>Ten gold is {$about} in real money. Everything here can be earned by playing, too.</p>" : '') . "<section class='flasks'>";
foreach (MCC_PERK_REFILLS as $bar => $r) {
    $used = $used_today['refill:' . $bar] ?? 0;
    $full = (int)$me[$bar] >= (int)$me['max' . $bar];
    $dots = '';
    for ($i = 0; $i < $limits[$bar]; $i++) {
        $dots .= '<i' . ($i < $used ? " class='gone'" : '') . '></i>';
    }
    echo '<div>' . perk_flask($bar, (int)$me[$bar] / max(1, (int)$me['max' . $bar])) . '<div><h4>' . e($r['name']) . '</h4><p>' . e($r['what']) . "</p><p class='now'>" . number_format((int)$me[$bar]) . ' of ' . number_format((int)$me['max' . $bar]) . "</p><p class='dots'>{$dots}<span>" . max(0, $limits[$bar] - $used) . ' left today</span></p>'
        . ($used >= $limits[$bar] ? "<p class='quiet'>More tomorrow.</p>" : ($full ? "<p class='quiet'>You are full.</p>" : $form('refill', $bar, $hand['refill'] > 0 ? '<button>Drink one you have</button>' : '<button' . ($gems < refill_price($bar) ? ' disabled' : '') . '>Drink it for ' . $price(refill_price($bar)) . '</button>'))) . '</div></div>';
}
$has = isset($own['name_colour']);
echo "</section>{$offer}<h4 id='keep'>Things that last</h4><p class='quiet'>Bought once and yours for good. Some come with a <a href='store.php#members'>membership</a> while it lasts; having one both ways gives nothing extra.</p><ul class='keep'>";
foreach (MCC_UPGRADES as $key => $up) {
    $with = patron_has($userid, $key);
    echo '<li>' . ui_icon($up['icon'], 26) . '<div><b>' . e($up['name']) . '</b><p>' . e($up['what']) . '</p></div>' . ($with === 'own' ? "<span class='tag good'>Yours for good</span>"
        : '<div>' . $form('keep', $key, "<button class='ghost'" . ($gems < $up['price'] ? ' disabled' : '') . '>' . $price($up['price']) . '</button>') . ($with === 'lent' ? '<small>Lent to you as a member</small>' : '<small>Or as ' . MCC_TIERS[$up['tier']]['a'] . '</small>') . '</div>') . '</li>';
}
echo "</ul><section class='mirror'><div class='glass'><p>" . perk_name($userid, (string)$me['username']) . '</p><small>how everybody sees you</small></div><div><h4>Your name in colour</h4><p>' . ($has ? 'You own a colour. Changing it is free, as often as you like.' : 'Shown on your profile, the hitlist and the leaderboards. ' . MCC_PERK_COLOUR_PRICE . ' gold, once. Changing it afterwards is free.') . "</p><div class='inks'>";
foreach (MCC_PERK_COLOURS as $name => $hex) {
    $on = ($own['name_colour'] ?? '') === $hex;
    echo $form('colour', $name, "<button class='ink' style='--ink-c:{$hex}'" . ($on || (!$has && $gems < MCC_PERK_COLOUR_PRICE) ? ' disabled' : '') . '><b>' . e((string)$me['username']) . '</b><small>' . e($name) . ($on ? ', worn' : '') . '</small></button>');
}
echo "</div><p class='quiet'>Or put a picture behind it: <a href='plates.php'>nameplates</a>, most of them earned.</p></div></section><h4>Pins</h4><p class='quiet'>Worn beside your name. They do nothing at all, and everybody knows what they cost.</p><ul class='tray'>";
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
