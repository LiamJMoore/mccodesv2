<?php
declare(strict_types=1);

/** Pictures for the goods of the trading post, and a hold with its crates in it. The rules are in engine/mods/Trade.php, the drawings in engine/ItemArt.php. */

require_once dirname(__DIR__) . '/ItemArt.php';

/** good => its drawing in MCC_ITEM_SHAPES, where the good's own name would not find the right one. */
const MCC_TRADE_ART = ['coffee' => 'sack', 'tea' => 'teachest', 'soap' => 'soap', 'honey' => 'honeypot', 'ink' => 'inkwell', 'salt' => 'salt', 'silk' => 'silkbolt', 'cutlery' => 'cutlery', 'rugs' => 'rug',
    'typewriters' => 'typewriter', 'jade' => 'jade', 'spice' => 'spice', 'caviar' => 'caviar', 'truffles' => 'truffle', 'furs' => 'furcoat', 'opals' => 'opal', 'scripts' => 'scroll', 'amber' => 'amber', 'porcelain' => 'vase',
    'telescopes' => 'telescope', 'orchids' => 'orchid', 'reels' => 'filmreel', 'bulbs' => 'flower', 'dresses' => 'dress', 'lobsters' => 'lobster', 'trumpets' => 'trumpet', 'peaches' => 'peach', 'wigs' => 'wig',
    'fireworks' => 'fireworks', 'pigeons' => 'pigeon', 'stamps' => 'stampsheet', 'labels' => 'labels', 'valves' => 'valve'];
const MCC_HOLD_SHOWN = 24;                 // a hold draws no more pictures than this

/** A picture of a good. */
function trade_good_art(string $good, int $size = 48): string
{
    [$name, $price] = MCC_TRADE_GOODS[$good] ?? ['Crate', 0];
    return item_art(['itmname' => $name, 'itmbuyprice' => $price * 6, 'art' => MCC_TRADE_ART[$good] ?? null], $size);
}

/**
 * The hold: a picture for each crate, or for each few when there are more than fit, shared between the goods as the
 * crates are. $cargo is what trade_cargo() returns; $room is how many crates they can carry.
 */
function trade_hold(array $cargo, int $room): string
{
    $all = array_sum(array_column($cargo, 'qty'));
    if ($all < 1) {
        return '';
    }
    uasort($cargo, fn (array $a, array $b): int => $b['qty'] <=> $a['qty']);
    $per = (int)max(1, ceil(max($all, min($room, MCC_HOLD_SHOWN)) / MCC_HOLD_SHOWN));
    $list = $tiles = '';
    foreach ($cargo as $good => $c) {
        $name = e(MCC_TRADE_GOODS[$good][0]);
        $list .= "<li><b>{$c['qty']}</b> {$name}" . (MCC_TRADE_GOODS[$good][4] === 'hot' ? ' <span class="tag bad">Contraband</span>' : '') . '</li>';
        $tiles .= str_repeat('<i>' . trade_good_art($good, 48) . '</i>', (int)ceil($c['qty'] / $per));
    }
    return "<section class='hold'><div class='hold-in' aria-hidden='true'>{$tiles}</div><ul>{$list}</ul>" . ($per > 1 ? "<p class='quiet'>Each picture is up to {$per} crates.</p>" : '') . '</section>';
}
