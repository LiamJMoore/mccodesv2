<?php
declare(strict_types=1);
/**
 * Trench Wars, engine v4: staff, the ledger of every change to money and crystals (ledger_add in engine/Economy.php).
 */
global $db, $h;
require_once('sglobals.php');
staff_need(['administrator', 'manage_users']);

const LEDGER_PAGE = 100;
const LEDGER_NAMES = ['money' => 'Cash', 'crystals' => 'Crystals', 'bankmoney' => 'Bank', 'cybermoney' => 'Cyber Bank'];

/** A change, with its sign in words of colour and in the sign itself. */
function ledger_change(string $wallet, int $n): string
{
    $size = ($wallet === 'crystals' ? '' : '$') . number_format(abs($n));
    return $n > 0 ? "<span class='amt-in'>+ {$size}</span>" : "<span class='amt-out'>&minus; {$size}</span>";
}

$who = staff_user('u');
$f   = ['userid' => (int)($who['userid'] ?? 0), 'wallet' => in_choice('w', MCC_WALLETS, '', $_GET), 'min' => in_int('min', 0, $_GET), 'page' => (string)preg_replace('/[^a-z0-9_.]/i', '', in_str('pg', 40, '', $_GET))];
$typed  = in_str('u', 64, '', $_GET);
$nobody = $typed !== '' && $who === null;
$page   = min(10000, max(1, in_int('p', 1, $_GET)));
$lines  = $nobody ? [] : ledger_lines($f, LEDGER_PAGE + 1, ($page - 1) * LEDGER_PAGE);
$more   = count($lines) > LEDGER_PAGE;
$to     = fn (array $change): string => 'staff_ledger.php?' . http_build_query(array_filter($change + ['u' => $f['userid'], 'w' => $f['wallet'], 'min' => $f['min'], 'pg' => $f['page']]));

echo staff_page_head('Ledger', 'Every change to a player\'s cash, bank and crystals for the last ' . MCC_LEDGER_DAYS . ' days, newest first.')
    . "<form action='staff_ledger.php' method='get' class='lg-find'>" . staff_user_field('Player', 'u', $f['userid'])
    . staff_select('Account', 'w', ['' => 'Any'] + LEDGER_NAMES, $f['wallet']) . staff_field('At least', 'min', $f['min'] ?: '', 'number') . staff_field('Page', 'pg', $f['page'], 'text', 'Such as bank.php') . '<button>Find</button></form>';
if ($nobody) {
    echo staff_error('There is no player called ' . $typed . '.');
}
if ($f['userid'] > 0) {
    echo "<section class='lg-who'><h4>" . staff_who($f['userid'], $who['username']) . "</h4><p class='quiet'>This player, last " . MCC_LEDGER_DAYS . ' days</p><dl>';
    $sums = array_column($db->all('SELECT `wallet`, SUM(IF(`delta` > 0, `delta`, 0)) AS `in`, SUM(IF(`delta` < 0, -`delta`, 0)) AS `out`, COUNT(*) AS `n` FROM `v3_ledger` WHERE `userid` = ? GROUP BY `wallet`', [$f['userid']]), null, 'wallet');
    foreach (LEDGER_NAMES as $w => $name) {
        if (isset($sums[$w])) {
            $in  = (int)$sums[$w]['in'];
            $out = (int)$sums[$w]['out'];
            echo '<div><dt>' . $name . " <small>{$sums[$w]['n']} lines</small></dt><dd>" . trim(($in ? ledger_change($w, $in) : '') . ' ' . ($out ? ledger_change($w, -$out) : '')) . "<i class='lg-bal' style='--v:" . round($in * 100 / max(1, $in + $out)) . "%'></i></dd></div>";
        }
    }
    echo $sums ? '</dl></section>' : "</dl><p class='quiet'>Nothing has moved.</p></section>";
}
$rows = [];
foreach (array_slice($lines, 0, LEDGER_PAGE) as $l) {
    $rows[] = ["<span class='lg-at'>" . date('j M, H:i:s', (int)$l['at']) . '</span>', "<a href='" . e($to(['u' => (int)$l['userid'], 'p' => 0])) . "'>" . ($l['username'] === null ? 'Deleted' : staff_text($l['username'])) . "</a> [{$l['userid']}]",
        LEDGER_NAMES[$l['wallet']] ?? e($l['wallet']), ledger_change($l['wallet'], (int)$l['delta']), "<a href='" . e($to(['pg' => $l['page'], 'p' => 0])) . "'>" . e($l['page']) . '</a>', staff_text($l['note'])];
}
if (!$nobody) {
    echo staff_table(['When', 'Player', 'Account', 'Change', 'Where', 'Note'], $rows, 'No lines match.');
}
if ($page > 1 || $more) {
    echo "<nav class='lg-nav' aria-label='Pages'>" . ($page > 1 ? "<a class='btn ghost' href='" . e($to(['p' => $page - 1])) . "'>Newer</a>" : '') . "<span>Page {$page}</span>" . ($more ? "<a class='btn ghost' href='" . e($to(['p' => $page + 1])) . "'>Older</a>" : '') . '</nav>';
}
$h->endpage();
