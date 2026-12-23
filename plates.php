<?php
declare(strict_types=1);
/**
 * Your nameplate: how your name looks to everybody else, and every plate there is. The work is in engine/mods/Plates.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$userid = (int)$userid;
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_code('plates', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $key = in_str('plate', 16, '', $_POST);
        $buy = in_str('do', 8, '', $_POST) === 'buy';
        $why = $buy ? plate_buy($userid, (int)$ir['level'], $key) : plate_wear($userid, (int)$ir['level'], $key);
        $said = $why !== null ? play_outcome('info', $buy ? 'Not bought' : 'Not changed', e($why))
            : play_outcome('win', $key === '' ? 'Taken down' : MCC_PLATES[$key][0], $key === '' ? 'Your name stands by itself again.' : e(MCC_PLATES[$key][2]));
    }
}
$own = perks_of($userid);
$totals = progress_all($userid);
$gold = (int)$db->value('SELECT `crystals` FROM `users` WHERE `userid` = ?', [$userid]);
$worn = plate_worn($userid);
$name = (string)$ir['username'];
$token = request_csrf_code('plates');
$form = fn (string $do, string $key, string $button): string => play_form('plates.php', 'plates', $button, ['do' => $do, 'plate' => $key], '', $token);

$groups = ['yours' => [], 'earn' => [], 'buy' => []];
foreach (MCC_PLATES as $key => $p) {
    $s = plate_state($key, $totals, (int)$ir['level'], $own);
    if ($s['have'] || plate_here($key)) {
        $groups[$s['have'] ? 'yours' : ($s['price'] > 0 ? 'buy' : 'earn')][$key] = $s;
    }
}
uasort($groups['earn'], fn (array $a, array $b): int => $b['done'] / max(1, $b['need']) <=> $a['done'] / max(1, $a['need']));

echo "<h3>Your nameplate</h3>{$said}<p class='lede'>What stands behind your name in every list, on the hitlist, in the market and in jail.</p>
<section class='pt-you'>" . art_face_img($userid, 72) . '<div>' . plate_name($userid, $name) . "<small>Level {$ir['level']}, " . e(profile_rank((int)$ir['level'])) . '</small></div>' . ($worn !== '' ? $form('wear', '', "<button class='ghost'>Take it down</button>") : '') . '</section>';
$words = ['yours' => ['Yours', ''], 'earn' => ['To be earned', 'The nearest first. These cannot be bought.'], 'buy' => ['For gold', 'They do nothing at all, except be looked at. You have ' . number_format($gold) . ' gold.']];
foreach ($groups as $g => $plates) {
    if (!$plates) {
        continue;
    }
    echo "<h4>{$words[$g][0]}</h4>" . ($words[$g][1] !== '' ? "<p class='quiet'>{$words[$g][1]}</p>" : '') . "<ul class='pt-list'>";
    foreach ($plates as $key => $s) {
        [$title, , $line] = MCC_PLATES[$key];
        echo '<li' . ($key === $worn ? " class='on'" : '') . '>' . plate_wrap($key, e($name)) . '<div><b>' . e($title) . '</b><p>' . e($line) . '</p>'
            . (!$s['have'] && $s['need'] > 0 ? "<p class='pt-need'><span>" . e($s['how']) . '</span><span>' . number_format($s['done']) . ' of ' . number_format($s['need']) . "</span></p><span class='bar' style='--v:" . min(100, (int)floor($s['done'] * 100 / $s['need'])) . "%'><i></i></span>" : (!$s['have'] && $s['price'] === 0 ? "<p class='pt-need'><a href='store.php'>" . e($s['how']) . '</a></p>' : '')) . '</div>'
            . ($key === $worn ? "<span class='tag gold'>Worn now</span>" : ($s['have'] ? $form('wear', $key, "<button class='ghost' aria-label='Wear " . e($title) . "'>Wear it</button>")
                : ($s['price'] > 0 ? $form('buy', $key, "<button class='ghost'" . ($gold < $s['price'] ? ' disabled' : '') . " aria-label='Buy " . e($title) . " for {$s['price']} gold'>{$s['price']} " . ui_icon('gold', 15) . '</button>') : ''))) . '</li>';
    }
    echo '</ul>';
}
echo "<p class='quiet'>Your name in colour and a pin beside it are in the <a href='crystalshop.php'>Gold Shop</a>.</p>";
$h->endpage();
