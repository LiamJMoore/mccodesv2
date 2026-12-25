<?php
declare(strict_types=1);
/**
 * The pawnbroker: money now against something you own, and a window of what nobody came back for. See engine/mods/Pawn.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom();
$me = (int)$userid;
$city = (int)$ir['location'];
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = in_int('id', 0, $_POST);
    $said = !verify_csrf_code('pawn', in_str('verf', 64, '', $_POST)) ? play_expired() : match (in_choice('do', ['in', 'out', 'buy'], '', $_POST)) {
        'in' => pawn_in($me, $city, $id),
        'out' => pawn_out($me, $id),
        'buy' => pawn_buy($me, $id, isset($_POST['price']) ? in_int('price', 0, $_POST) : null),
        default => play_expired(),
    };
    player_refresh();
}
pawn_clear($city);
$token = request_csrf_code('pawn');
$now = time();
$window = $db->all('SELECT `p`.`id`, `p`.`price`, `p`.`loan`, `p`.`due`, `r`.`bid`, `r`.`ask`, `r`.`made`, IF(`p`.`loan` = 0, `u`.`username`, NULL) AS `left_by`, `i`.*, `t`.`itmtypename` FROM `v4_pawns` AS `p` INNER JOIN `items` AS `i` ON `i`.`itmid` = `p`.`item` LEFT JOIN `itemtypes` AS `t` ON `t`.`itmtypeid` = `i`.`itmtype`
    LEFT JOIN `v4_resident_prices` AS `r` ON `r`.`item` = `p`.`item` LEFT JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`due` <= ? ORDER BY `p`.`due` DESC LIMIT 24', [$now]);
$window = array_filter(array_map(fn (array $w): array => ['price' => pawn_asks($w, $w)] + $w, $window), fn (array $w): bool => $w['price'] > 0);
$mine = $db->all('SELECT `p`.`id`, `p`.`loan`, `p`.`due`, `i`.*, `t`.`itmtypename` FROM `v4_pawns` AS `p` INNER JOIN `items` AS `i` ON `i`.`itmid` = `p`.`item` LEFT JOIN `itemtypes` AS `t` ON `t`.`itmtypeid` = `i`.`itmtype` WHERE `p`.`userid` = ? AND `p`.`due` > ? ORDER BY `p`.`due`', [$me, $now]);
echo "<h3>The Pawnbroker</h3><p class='lede'>Three brass balls and a bell that sticks. He lends " . MCC_PAWN_LOAN . '% of what a shop would give you, and holds the thing for ' . MCC_PAWN_DAYS . ' days.</p>' . $said . "
<section class='pw-shop'><svg class='pw-sign' viewBox='0 0 90 54' aria-hidden='true'><path d='M10 6h70M45 6v8M25 14h40' stroke='#6E5A34' stroke-width='3' fill='none'/><circle cx='25' cy='25' r='10' fill='#D9A441'/><circle cx='65' cy='25' r='10' fill='#D9A441'/><circle cx='45' cy='41' r='10' fill='#E8BC62'/></svg>
<h4>In the window</h4>";
if ($window) {
    echo "<ul class='pw-window'>";
    foreach ($window as $w) {
        echo '<li>' . item_art($w, 64) . '<b>' . e($w['itmname']) . '</b><small>' . (item_does($w) ?: e($w['itmtypename'] ?? '')) . ($w['left_by'] !== null ? '<i>Left by ' . e($w['left_by']) . '</i>' : '') . '</small>'
            . play_form('pawn.php', 'pawn', '<button' . ((int)$ir['money'] < (int)$w['price'] ? " class='ghost'" : '') . '>' . money_formatter((int)$w['price']) . '</button>', ['do' => 'buy', 'id' => $w['id'], 'price' => $w['price']], '', $token) . '</li>';
    }
    echo '</ul>';
} else {
    echo "<div class='pw-bare'><p>A clean cloth and a card: <i>Nothing unclaimed. The city is paying its debts.</i></p></div>";
}
echo '</section><h4>Your tickets</h4>';
if ($mine) {
    echo "<ul class='pw-mine'>";
    foreach ($mine as $p) {
        $days = (int)ceil(($p['due'] - $now) / 86400);
        echo '<li>' . item_art($p, 48) . '<span><b>' . e($p['itmname']) . '</b><small>' . ($days > 1 ? "{$days} days left" : 'The last day') . ', then it goes in the window</small></span>'
            . play_form('pawn.php', 'pawn', '<button>Have it back <i>' . money_formatter(pawn_back((int)$p['loan'])) . '</i></button>', ['do' => 'out', 'id' => $p['id']], '', $token) . '</li>';
    }
    echo '</ul>';
} else {
    echo "<p class='quiet'>None. Whatever you leave with him is written here until you pay.</p>";
}
echo '<h4>Pawn something</h4>';
$stacks = $db->all('SELECT iv.`inv_id`, iv.`inv_qty`, i.*, t.`itmtypename` FROM `inventory` AS iv INNER JOIN `items` AS i ON i.`itmid` = iv.`inv_itemid` LEFT JOIN `itemtypes` AS t ON t.`itmtypeid` = i.`itmtype`
    WHERE iv.`inv_userid` = ? AND iv.`inv_qty` > 0 AND i.`itmsellprice` > 1 ORDER BY i.`itmsellprice` DESC LIMIT 12', [$me]);
if (count($mine) >= MCC_PAWN_MOST) {
    echo "<p class='quiet'>He has " . MCC_PAWN_MOST . ' of your things. Pay for one first.</p>';
} elseif (!$stacks) {
    echo "<p class='quiet'>You have nothing in your bag he would lend on.</p>";
} else {
    echo "<ul class='pw-mine'>";
    foreach ($stacks as $s) {
        $loan = pawn_loan($s, $city);
        echo '<li>' . item_art($s, 48) . '<span><b>' . e($s['itmname']) . ($s['inv_qty'] > 1 ? ' <i>&times;' . number_format((int)$s['inv_qty']) . '</i>' : '') . '</b><small>' . money_formatter(pawn_back($loan)) . ' to have it back</small></span>'
            . play_form('pawn.php', 'pawn', "<button class='ghost'>" . money_formatter($loan) . ' now</button>', ['do' => 'in', 'id' => $s['inv_id']], '', $token) . '</li>';
    }
    echo "</ul><p class='quiet'>The dearest things in your bag, one at a time. What he cannot sell in " . MCC_PAWN_WINDOW_DAYS . " days goes on <a href='tip.php'>the Tip</a>.</p>";
}
$h->endpage();
