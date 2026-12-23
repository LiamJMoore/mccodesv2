<?php
declare(strict_types=1);
/**
 * LMCodes: staff, everything that waits on you, each on its own file, and what you have sent higher.
 */
global $db, $h, $userid;
require_once('sglobals.php');

const QUEUE_KINDS = ['' => 'Everything', 'report' => 'Reports', 'ticket' => 'Tickets', 'door' => 'Locked out', 'ask' => 'Requests', 'appeal' => 'Appeals', 'apply' => 'Applications'];

$said = '';
if (isset($_POST['case']) && staff_sent('staff_desk', $said)) {
    $said = staff_case_do(in_str('case', 12, '', $_POST), in_int('ref', 0, $_POST), in_str('do', 20, '', $_POST), $_POST);
}
$kind = in_choice('kind', array_keys(QUEUE_KINDS), '', $_GET);
$all = staff_cases(60);
$n = array_count_values(array_column($all, 'kind'));
$cases = array_values(array_filter($all, fn (array $c): bool => $kind === '' || $c['kind'] === $kind));
echo staff_page_head('Waiting') . $said . "<nav class='chips' aria-label='Kinds of case'>";
foreach (QUEUE_KINDS as $k => $words) {
    if ($k === '' || $k === $kind || isset($n[$k])) {
        echo "<a href='staff_queue.php" . ($k === '' ? '' : "?kind={$k}") . "'" . ($k === $kind ? " class='on' aria-current='true'" : '') . ">{$words} <em>" . ($k === '' ? count($all) : ($n[$k] ?? 0)) . '</em></a>';
    }
}
echo '</nav>';
if ($cases) {
    $token = request_csrf_code('staff_desk');
    $replies = array_filter($cases, fn (array $c): bool => $c['write'] !== []) ? staff_replies() : [];
    echo "<div class='files'>";
    foreach ($cases as $i => $c) {
        echo staff_case_html($c, 'staff_queue.php' . ($kind === '' ? '' : "?kind={$kind}"), $token, $i, $replies);
    }
    echo '</div>';
} else {
    echo staff_desk_clear($kind === '' ? 'Nothing waits. Everybody has had an answer.' : 'None of these are waiting.');
}
if ($kind === '' && staff_can('manage_punishments')) {
    $groups = count(accounts_groups());
    echo $groups > 0 ? "<p class='queue-also'><a class='btn ghost' href='staff_accounts.php'>" . ($groups === 1 ? 'One group of accounts looks' : "{$groups} groups of accounts look") . ' like one person</a></p>' : '';
}
$rows = [];
foreach ($db->all('SELECT `s`.*, `u`.`username`, `d`.`username` AS `who` FROM `v4_staff_asks` AS `s` LEFT JOIN `users` AS `u` ON `u`.`userid` = `s`.`target` LEFT JOIN `users` AS `d` ON `d`.`userid` = `s`.`decided_by` WHERE `s`.`by` = ? ORDER BY `s`.`id` DESC LIMIT 10', [$userid]) as $r) {
    $rows[] = ["<a href='staff_player.php?u={$r['target']}'>" . e((string)($r['username'] ?? 'Somebody who has left')) . '</a>', e(MCC_STAFF_ACTS[$r['kind']][2]) . ', ' . staff_amount($r['kind'], (int)$r['amount']), text_show($r['reason']),
        ['waiting' => 'Waiting, asked ' . talk_when((int)$r['at']), 'given' => 'Approved by ' . e((string)$r['who']) . ((int)$r['given'] < (int)$r['amount'] ? ', ' . staff_amount($r['kind'], (int)$r['given']) : ''), 'refused' => 'Refused by ' . e((string)$r['who'])][$r['state']] ?? ''];
}
echo $rows ? '<h4>What you asked for</h4>' . staff_table(['Player', 'What', 'Why', 'Now'], $rows) : '';
$h->endpage();
