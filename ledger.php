<?php
declare(strict_types=1);
/**
 * A player's own statement: where the week's money came from and where it went, then every line, a day at a time.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$wallet = in_choice('w', MCC_WALLETS, '', $_GET);
$page = max(1, in_int('p', 1, $_GET));
$lines = ledger_lines(['userid' => $userid, 'wallet' => $wallet], 51, ($page - 1) * 50);
$more = count($lines) > 50;
$names = ['money' => 'Cash', 'crystals' => 'Gold', 'bankmoney' => 'Bank', 'cybermoney' => 'Cyber Bank'];
$where = $names + ['vault' => 'Island vault'];
$me = my_money((int)$userid);
$write = fn (string $w, int $n): string => $w === 'crystals' ? number_format(abs($n)) . ' gold' : money_formatter(abs($n));

$tabs = "<a href='ledger.php'" . ($wallet === '' ? " class='on' aria-current='page'" : '') . '><b>Everything</b><small>&nbsp;</small></a>';
foreach ($names as $k => $label) {
    $tabs .= "<a href='ledger.php?w={$k}'" . ($wallet === $k ? " class='on' aria-current='page'" : '') . "><b>{$label}</b><small>" . ($me[$k] < 0 ? 'No account' : ($k === 'crystals' ? number_format($me[$k]) : money_formatter($me[$k]))) . '</small></a>';
}
echo "<h3>Your Statement</h3><p><a href='books.php'>The books</a>: what all of it comes to, and what it is made of.</p><nav class='accounts'>{$tabs}</nav>";
if ($page === 1) {
    // the week by where it happened. Moving money between your own accounts is neither earned nor spent, so it is left out
    $of = $wallet === '' ? 'money' : $wallet;
    $sides = ['in' => [], 'out' => []];
    foreach ($db->all('SELECT `page`, SUM(GREATEST(`delta`, 0)) AS `in`, SUM(GREATEST(-`delta`, 0)) AS `out` FROM `v3_ledger` WHERE `userid` = ? AND `wallet` = ? AND `at` > ? GROUP BY `page`', [$userid, $of, time() - 7 * 86400]) as $r) {
        if (in_array($r['page'], ['bank.php', 'cyberbank.php'], true)) {
            continue;
        }
        foreach (['in', 'out'] as $side) {
            if ((int)$r[$side] > 0) {
                $label = ledger_label($r['page']);
                $sides[$side][$label] = ($sides[$side][$label] ?? 0) + (int)$r[$side];
            }
        }
    }
    $total = ['in' => array_sum($sides['in']), 'out' => array_sum($sides['out'])];
    if ($total['in'] + $total['out'] > 0) {
        $most = max(array_merge([1], $sides['in'], $sides['out']));
        echo "<div class='week'>";
        foreach (['in' => 'Came in this week', 'out' => 'Went out'] as $side => $title) {
            arsort($sides[$side]);
            $top = array_slice($sides[$side], 0, 5, true);
            $rest = $total[$side] - array_sum($top);
            echo "<section class='w-{$side}'><h4>{$title}</h4><strong>" . ($total[$side] > 0 ? $write($of, $total[$side]) : 'Nothing') . '</strong><ul>';
            foreach ($top + ($rest > 0 ? ['Everything else' => $rest] : []) as $label => $n) {
                echo '<li><span>' . e((string)$label) . '</span><b>' . $write($of, $n) . "</b><i style='--v:" . round(min(100, 100 * $n / $most), 1) . "%'></i></li>";
            }
            echo '</ul></section>';
        }
        echo '</div>' . ($of === 'crystals' || $of === 'cybermoney' ? '' : "<p class='quiet'>Money you moved between your pocket and your own bank is not counted.</p>");
    }
}
echo "<div class='sheet'><table width='100%' class='table'><thead><tr><th>When</th><th>What</th><th>Account</th><th>Change</th></tr></thead>";
$day = '';
foreach (array_slice($lines, 0, 50) as $l) {
    $d = (int)$l['delta'];
    if ($day !== ($now = date('Y-m-d', (int)$l['at']))) {
        $day = $now;
        echo "<tr class='day'><th colspan='4'>" . ($day === date('Y-m-d') ? 'Today' : ($day === date('Y-m-d', time() - 86400) ? 'Yesterday' : date('l j F', (int)$l['at']))) . '</th></tr>';
    }
    echo '<tr><td>' . date('H:i', (int)$l['at']) . '</td><td>' . e(ledger_label($l['page'], $l['note'])) . '</td><td>' . $where[$l['wallet']] . '</td><td>'
        . ($d > 0 ? "<span class='amt-in'>+ {$write($l['wallet'], $d)}</span>" : "<span class='amt-out'>&minus; {$write($l['wallet'], $d)}</span>") . '</td></tr>';
}
if (!$lines) {
    echo "<tr><td colspan='4'>" . ($page > 1 ? 'That is the end of the paper.' : 'Nothing yet. A clean sheet is either honesty or a slow start.') . '</td></tr>';
}
echo '</table></div>' . ($page > 1 || $more ? "<nav class='pages'>" . ($page > 1 ? "<a class='btn ghost' href='ledger.php?w={$wallet}&amp;p=" . ($page - 1) . "'>Newer</a>" : '') . ($more ? "<a class='btn ghost' href='ledger.php?w={$wallet}&amp;p=" . ($page + 1) . "'>Older</a>" : '') . '</nav>' : '')
    . "<p class='quiet'>Kept for " . MCC_LEDGER_DAYS . ' days. Only you and staff can see it.</p>';
$h->endpage();
