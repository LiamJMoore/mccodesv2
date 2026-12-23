<?php
declare(strict_types=1);

/** The exchange's other two pages, what a player holds and the day in figures, and the small pieces the floor uses (stocks.php). */

/** The most shares a sum pays for, fee and all. */
function shares_for(int $sum, int $price): int
{
    $n = max(0, (int)floor($sum / max(1, $price * (1 + MCC_STOCK_FEE_PERMILLE / 1000))) + 1);
    while ($n > 0 && $n * $price + stock_fee($n * $price) > $sum) {
        $n--;
    }
    return $n;
}

/** What people are saying about the market: what it has done, and how far it swings. Neither says where it goes. */
function share_mood(array $st): string
{
    $since = (int)$st['since'] > 0 ? ' since ' . date('j F', (int)$st['since']) : '';
    return match ($st['spell']) { 'bull' => "<b class='up'>Bull market</b>{$since}. ", 'bear' => "<b class='down'>Bear market</b>{$since}. ", default => '' }
        . match ($st['nerves']['all']) { 'calm' => 'Quiet days: small moves.', 'nervous' => 'Nervous days: big moves, both ways.', default => 'An ordinary sort of week.' };
}

/** Notes with the broker, each with a button to take it back. */
function shares_view_orders(array $orders, string $token, string $to): string
{
    $o = '';
    foreach ($orders as $n) {
        $tells = $n['kind'] === 'up' || $n['kind'] === 'down';
        $o .= "<li><p><b>" . e($n['symbol']) . '</b> ' . MCC_SHARE_ORDERS[$n['kind']][0] . ' ' . money_formatter((int)$n['price']) . '<small>' . ($tells ? '' : number_format((int)$n['shares']) . ' shares' . ($n['kind'] === 'buy' && $n['purse'] === 'bankmoney' ? ', from the bank' : '') . ', ') . 'now ' . money_formatter((int)$n['stands']) . ', until ' . date('j M', (int)$n['until']) . '</small></p>'
            . play_form($to, 'stocks', "<button class='ghost' name='do' value='drop'>Take back</button>", ['order' => (int)$n['id']], '', $token) . '</li>';
    }
    return $o === '' ? '' : "<ul class='notes'>{$o}</ul>";
}

/** What a big holding of this company brings, or would. */
function shares_view_perk(array $s, array $list, int $level): string
{
    $perk = MCC_SHARE_PERKS[$s['symbol']] ?? null;
    if ($perk === null) {
        return '';
    }
    $need = share_big($level);
    $on = shares_perks($list, $level);
    $left = (int)$s['big_since'] + MCC_SHARE_BIG_DAYS * 86400 - time();
    $how = match (true) {
        isset($on[$s['symbol']]) => 'You have this now.',
        (int)$s['big_since'] === 0 || (int)$s['shares'] < $need => 'For anybody with ' . number_format($need) . ' shares at your level, kept ' . MCC_SHARE_BIG_DAYS . ' days.',
        $left > 0 => 'Yours in ' . time_left($left) . ', if you keep them.',
        default => 'You already have ' . MCC_SHARE_PERKS_MOST . ' of these from companies you have held for longer.',
    };
    return "<div class='perk" . (isset($on[$s['symbol']]) ? ' on' : '') . "'>" . ui_icon('star', 26) . "<p><b>{$perk[2]}</b><small>{$how}</small></p></div>";
}

/** What they hold. */
function shares_view_own(array $list, array $orders, int $level, string $token): string
{
    $mine = array_values(array_filter($list, fn (array $s): bool => (int)$s['shares'] > 0));
    usort($mine, fn (array $a, array $b): int => (int)$b['shares'] * (int)$b['price'] <=> (int)$a['shares'] * (int)$a['price']);
    $worth = array_sum(array_map(fn (array $s): int => (int)$s['shares'] * (int)$s['price'], $mine));
    $cost = array_sum(array_map(fn (array $s): int => (int)$s['cost'], $mine));
    [$got, $made] = [array_sum(array_column($list, 'got')), array_sum(array_column($list, 'made'))];
    $gain = fn (int $n): string => $n === 0 ? '$0' : ($n > 0 ? "<span class='up'>&#9650; " . money_formatter($n) . '</span>' : "<span class='down'>&#9660; " . money_formatter(-$n) . '</span>');
    if (!$mine) {
        $o = talk_empty('chart', 'You hold no shares', "Pick a company on <a href='stocks.php'>the floor</a>. Holding brings a dividend every week, whatever the price is doing.");
    } else {
        $colours = ['dock' => '#7FA7AE', 'night' => '#C86A8A', 'money' => '#E3B53A', 'road' => '#8C9BD8', 'body' => '#6FBF93'];
        $bar = '';
        foreach (MCC_SHARE_TRADES as $k => $word) {
            $w = array_sum(array_map(fn (array $s): int => $s['trade'] === $k ? (int)$s['shares'] * (int)$s['price'] : 0, $mine));
            $bar .= $w > 0 ? "<li style='--w:" . round($w * 100 / $worth, 1) . ";--c:{$colours[$k]}'><i></i><span>{$word}<b>" . round($w * 100 / $worth) . '%</b></span></li>' : '';
        }
        $o = "<ul class='spread'>{$bar}</ul><ul class='held'>";
        foreach ($mine as $s) {
            [$n, $p, $c] = [(int)$s['shares'], (int)$s['price'], (int)$s['cost']];
            $o .= "<li><a href='stocks.php?s={$s['id']}'><span class='h-n'><b>" . e($s['symbol']) . '</b><small>' . e($s['name']) . '</small></span><span><small>' . number_format($n) . ' at ' . money_formatter($p) . '</small><b>' . money_formatter($n * $p) . '</b></span><span><small>Paid $' . number_format($c / $n, 2) . ' each</small><b>' . $gain($n * $p - $c)
                . '</b></span><span><small>Today</small><b>' . stock_moved((float)$s['open'], (float)$p) . '</b></span><span><small>Dividends</small><b>' . money_formatter((int)$s['got'] + (int)$s['due']) . '</b></span></a></li>';
        }
        $o .= '</ul>';
    }
    $o .= "<dl class='facts'><div><dt>Worth</dt><dd>" . money_formatter($worth) . '</dd></div><div><dt>You paid</dt><dd>' . money_formatter($cost) . '</dd></div><div><dt>Up or down</dt><dd>' . $gain($worth - $cost) . '</dd></div><div><dt>Made by selling</dt><dd>' . $gain($made) . '</dd></div><div><dt>Dividends collected</dt><dd>' . money_formatter($got) . '</dd></div></dl>';
    $o .= '<h4>With the broker</h4>' . (shares_view_orders($orders, $token, 'stocks.php?v=own') ?: "<p class='quiet'>No orders. Leave one from a company's page: buy if it falls, sell if it climbs, or only be told.</p>");
    $on = shares_perks($list, $level);
    $o .= "<h4>Friends of the company</h4><p class='quiet'>Hold " . number_format(share_big($level)) . ' shares of one of these for ' . MCC_SHARE_BIG_DAYS . ' days, and go on holding them. ' . MCC_SHARE_PERKS_MOST . " at a time.</p><ul class='friends'>";
    foreach ($list as $s) {
        if (isset(MCC_SHARE_PERKS[$s['symbol']])) {
            $o .= '<li' . (isset($on[$s['symbol']]) ? " class='on'" : '') . "><a href='stocks.php?s={$s['id']}'>" . e($s['symbol']) . '</a><p>' . MCC_SHARE_PERKS[$s['symbol']][2] . (isset($on[$s['symbol']]) ? ' <b>Yours.</b>' : '') . '</p></li>';
        }
    }
    return $o . '</ul>';
}

/** The day in figures: winners and losers, trade by trade, yesterday's close, and what is due. $week is the index, move by move. */
function shares_view_sheet(array $list, array $st, array $week): string
{
    global $db;
    $day = intdiv(time(), 86400);
    $rows = array_map(fn (array $s): array => $s + ['pc' => ((int)$s['price'] - (int)$s['open']) / max(1, (int)$s['open'])], $list);
    usort($rows, fn (array $a, array $b): int => $b['pc'] <=> $a['pc']);
    $line = fn (array $r, float $from, float $to): string => "<li><a href='stocks.php?s={$r['id']}'><b>" . e($r['symbol']) . '</b><span>' . e($r['name']) . '</span><em>' . money_formatter((int)$to) . '</em>' . stock_moved($from, $to) . '</a></li>';
    $o = "<div class='sheet'><section><h4>Today&rsquo;s best</h4><ol class='rank'>" . implode('', array_map(fn (array $r): string => $line($r, (float)$r['open'], (float)$r['price']), array_slice($rows, 0, 5))) . "</ol></section><section><h4>Today&rsquo;s worst</h4><ol class='rank'>"
        . implode('', array_map(fn (array $r): string => $line($r, (float)$r['open'], (float)$r['price']), array_reverse(array_slice($rows, -5)))) . '</ol></section></div>';
    // how each trade has done: from the closes of yesterday, a week ago and a month ago
    $was = [];
    foreach ($db->all('SELECT `stock`, `day`, `open`, `close` FROM `v4_share_days` WHERE `day` IN (?, ?, ?)', [$day - 1, $day - 7, $day - 30]) as $r) {
        $was[$day - (int)$r['day']][(int)$r['stock']] = [(int)$r['open'], (int)$r['close']];
    }
    $o .= "<h4>Trade by trade</h4><div class='sheet-wrap'><table class='trades'><tr><th>Trade</th><th>Today</th><th>A week</th><th>A month</th></tr>";
    foreach (MCC_SHARE_TRADES + ['' => 'The whole board'] as $k => $word) {
        $some = array_filter($rows, fn (array $s): bool => $k === '' || $s['trade'] === $k);
        $cell = '<td>' . stock_moved(1, 1 + array_sum(array_column($some, 'pc')) / max(1, count($some))) . '</td>';
        foreach ([7, 30] as $back) {
            $m = [];
            foreach ($some as $s) {
                if (isset($was[$back][(int)$s['id']])) {
                    $m[] = (int)$s['price'] / max(1, $was[$back][(int)$s['id']][1]);
                }
            }
            $cell .= '<td>' . ($m ? stock_moved(1, array_sum($m) / count($m)) : '') . '</td>';
        }
        $o .= '<tr' . ($k === '' ? " class='all'" : '') . "><th>{$word}</th>{$cell}</tr>";
    }
    $o .= '</table></div>';
    $y = array_values(array_filter($rows, fn (array $s): bool => isset($was[1][(int)$s['id']])));
    if ($y) {
        usort($y, fn (array $a, array $b): int => $was[1][(int)$b['id']][1] / max(1, $was[1][(int)$b['id']][0]) <=> $was[1][(int)$a['id']][1] / max(1, $was[1][(int)$a['id']][0]));
        $end = fn (array $s): string => $line($s, (float)$was[1][(int)$s['id']][0], (float)$was[1][(int)$s['id']][1]);
        $o .= '<h4>How yesterday closed</h4>' . (isset($was[1][0]) ? "<p class='quiet'>The board closed at " . number_format($was[1][0][1]) . ', ' . stock_moved((float)$was[1][0][0], (float)$was[1][0][1]) . '.</p>' : '') . "<div class='sheet'><ol class='rank'>" . implode('', array_map($end, array_slice($y, 0, 3))) . "</ol><ol class='rank'>" . implode('', array_map($end, array_reverse(array_slice($y, -3)))) . '</ol></div>';
    }
    $soon = [];
    foreach ($list as $s) {
        $soon[] = [share_next('share_pays', (int)$s['id'], time()), $s, 'pays ' . (int)$s['yield'] / 100 . '%'];
        $soon[] = [share_next('share_reports', (int)$s['id'], time()), $s, 'reads its figures'];
    }
    usort($soon, fn (array $a, array $b): int => $a[0] <=> $b[0]);
    $o .= "<div class='sheet'><section><h4>Coming up</h4><ul class='diary'>";
    foreach (array_slice($soon, 0, 10) as [$at, $s, $what]) {
        $o .= '<li><time>' . date('D H:i', $at) . "</time><a href='stocks.php?s={$s['id']}'>" . e($s['name']) . "</a> {$what}</li>";
    }
    $o .= "</ul><p class='quiet'>A price jumps when figures are read, up as often as down. It drops by what a dividend pays.</p></section><section><h4>What has happened</h4><ul class='diary'>";
    $past = $db->all("SELECT `n`.*, `s`.`name` FROM `v4_share_news` AS `n` LEFT JOIN `v3_stocks` AS `s` ON `s`.`id` = `n`.`stock` WHERE `n`.`kind` <> 'pays' ORDER BY `n`.`id` DESC LIMIT 8");
    foreach (share_stories($past) as $i => $n) {
        $o .= '<li><time>' . date('j M', $n['at']) . '</time>' . ($past[$i]['name'] !== null ? "<a href='stocks.php?s={$past[$i]['stock']}'>" . e($past[$i]['name']) . '</a>. ' : '') . "{$n['text']}</li>";
    }
    return $o . ($past ? '' : '<li>Nothing yet. The board is new.</li>') . '</ul></section></div>';
}
