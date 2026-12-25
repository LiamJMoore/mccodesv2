<?php
declare(strict_types=1);

/**
 * The small pieces every page with a price on it needs: a field for an amount with buttons that fill it, and a line that
 * works the sum out while the player types (js/shell/amounts.js). With no script the line shows the sum for the amount
 * already in the field, and the server does its own sums either way.
 */

/** A labelled amount. $fill is label => amount; those of nothing are left out, and so are repeats of the same amount. */
function amount_field(string $name, int|string $value, string $label, array $fill = [], string $before = '$', string $id = ''): string
{
    $id = $id !== '' ? $id : "amt-{$name}";
    $chips = '';
    $had = [];
    foreach ($fill as $word => $n) {
        if ((int)$n > 0 && !isset($had[(int)$n])) {
            $had[(int)$n] = true;
            $chips .= "<button type='button' class='fill' data-fill='" . (int)$n . "'>" . e((string)$word) . '</button>';
        }
    }
    return "<div class='amount'><label for='{$id}'>{$label}</label><div class='amount-in'>" . ($before !== '' ? "<span aria-hidden='true'>{$before}</span>" : '')
        . "<input type='text' inputmode='numeric' autocomplete='off' id='{$id}' name='" . e($name) . "' value='" . e((string)$value) . "' data-amount />{$chips}</div></div>";
}

/**
 * The sum below an amount. $say may hold {n} as typed, {sum} = n x each, {fee}, {net} = sum less fee, {all} = sum plus fee and
 * {gain} = a share of the sum, rounded down. $with: 'each' (1), 'fee' in thousandths (0), 'cap' on the fee, 'gain' in thousandths.
 */
function amount_sum(string $say, int $n, array $with = []): string
{
    $data = '';
    foreach ($with as $k => $v) {
        $data .= " data-{$k}='" . e((string)$v) . "'";
    }
    return "<output class='sum' data-say='" . e($say) . "'{$data}>" . amount_say($say, $n, $with) . '</output>';
}

function amount_say(string $say, int $n, array $with = []): string
{
    $sum = $n * (int)($with['each'] ?? 1);
    $fee = (int)ceil(round($sum * (float)($with['fee'] ?? 0) / 1000, 6));
    $fee = isset($with['cap']) ? min($fee, (int)$with['cap']) : $fee;
    return strtr($say, ['{n}' => number_format($n), '{sum}' => money_formatter($sum), '{fee}' => money_formatter($fee), '{net}' => money_formatter($sum - $fee), '{all}' => money_formatter($sum + $fee),
        '{gain}' => money_formatter((int)floor($sum * (float)($with['gain'] ?? 0) / 1000)), '{back}' => money_formatter($sum + (int)floor($sum * (float)($with['gain'] ?? 0) / 1000))]);
}

/** What the player holds, read again after a page has done something. */
function my_money(int $userid): array
{
    global $db;
    return array_map('intval', $db->row('SELECT `money`, `crystals`, `bankmoney`, `cybermoney` FROM `users` WHERE `userid` = ?', [$userid]));
}

/** A stretch of time in the two units that matter: "2d 4h", "3h 10m", "4m 12s". */
function time_left(int $s): string
{
    $s = max(0, $s);
    return $s >= 86400 ? intdiv($s, 86400) . 'd ' . intdiv($s % 86400, 3600) . 'h' : ($s >= 3600 ? intdiv($s, 3600) . 'h ' . intdiv($s % 3600, 60) . 'm' : intdiv($s, 60) . 'm ' . ($s % 60) . 's');
}

/** The same as a running clock when there is less than a day to go. $reload refreshes the page when it reaches nothing. */
function clock_left(int $s, bool $reload = true): string
{
    return $s > 0 && $s < 86400 ? "<time data-left='{$s}'" . ($reload ? ' data-reload' : '') . '>' . ($s >= 3600 ? gmdate('G:i:s', $s) : ltrim(gmdate('i:s', $s), '0')) . '</time>' : '<time>' . time_left($s) . '</time>';
}

/** How long ago, for lists. */
function time_ago(int $at): string
{
    $s = max(0, time() - $at);
    return $s < 90 ? 'just now' : ($s < 5400 ? round($s / 60) . ' min ago' : ($s < 86400 ? round($s / 3600) . 'h ago' : ($s < 7 * 86400 ? date('D H:i', $at) : date('j M', $at))));
}

/** What a player holds that can be put up for sale, with what a picture needs. */
function goods_held(int $userid): array
{
    global $db;
    return $db->all('SELECT `iv`.`inv_id`, `iv`.`inv_qty`, ' . MCC_ITEM_ART_COLS . ' FROM `inventory` AS `iv` INNER JOIN `items` AS `i` ON `i`.`itmid` = `iv`.`inv_itemid` WHERE `iv`.`inv_userid` = ? AND `iv`.`inv_qty` > 0 ORDER BY `i`.`itmname`, `iv`.`inv_id` LIMIT 300', [$userid]);
}

/** Choose one of them by its picture. The field is called `inv`. Only so many are drawn, more than the box shows at once: three hundred would be twice the weight of a page. One that is there already costs nothing to show again. The rest have an empty tile (css/page/parts-money.css). */
function goods_picker(array $goods, int $pictures = 42): string
{
    $usual = sold_usual(array_column($goods, 'itmid'));
    $out = "<fieldset class='pick'><legend>What are you selling?</legend><div>";
    $drawn = [];
    foreach ($goods as $i => $g) {
        $art = implode(' ', item_art_of($g));
        $drawn += count($drawn) < $pictures ? [$art => true] : [];
        $out .= "<label><input type='radio' name='inv' value='{$g['inv_id']}'" . ((int)$g['itmsellprice'] > 0 ? " data-shop='{$g['itmsellprice']}'" : '') . ($i === 0 ? ' checked' : '') . ' />' . (isset($drawn[$art]) ? item_art($g, 48) : '') . '<span>' . e($g['itmname']) . '<small>You have ' . number_format((int)$g['inv_qty']) . ((int)$g['itmsellprice'] > 0 ? ', a shop pays ' . money_formatter((int)$g['itmsellprice']) : '') . (($u = sold_small($usual[(int)$g['itmid']] ?? sold_sum([]))) !== '' ? ', ' . lcfirst($u) : '') . '</small></span></label>';
    }
    return $out . '</div></fieldset>';
}
