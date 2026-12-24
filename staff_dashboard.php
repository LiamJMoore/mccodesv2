<?php
declare(strict_types=1);
/**
 * LMCodes: the staff dashboard. What needs somebody first, then the state of the city, then the places cheating
 * shows first (engine/mods/Dashboard.php).
 */
global $db, $h;
require_once('sglobals.php');

$admin = staff_can('administrator');
$t     = dash_totals();
$wait  = ticket_waiting();
$count = fn (int $n, string $one, string $many): string => $n === 1 ? "One {$one}" : number_format($n) . " {$many}";

// what needs somebody
$todo = [];
if ($wait > 0) {
    $todo[] = ['staff_tickets.php', 'mail', $count($wait, 'player is waiting for an answer', 'players are waiting for an answer'), 'Support tickets'];
}
if ($t['reports'] > 0) {
    $todo[] = [staff_can('manage_player_reports') ? 'staff_users.php?action=reportsview' : '', 'flag', $count((int)$t['reports'], 'player report has not been read', 'player reports have not been read'), 'Player reports'];
}
$jobs = $admin ? health_jobs() : [];
$late = array_filter($jobs, fn (array $j): bool => $j['late']);
if ($late) {
    $todo[] = ['staff_health.php', 'clock', $count(count($late), 'timed job is overdue', 'timed jobs are overdue'), 'Health'];
}
$fails = $admin ? (int)$db->value('SELECT COUNT(*) FROM `logs_cron_fails` WHERE `handled` = 0') : 0;
if ($fails > 0) {
    $todo[] = ['staff_health.php', 'alert', $count($fails, 'failed job is waiting to be dealt with', 'failed jobs are waiting to be dealt with'), 'Health'];
}
// figures that can only be wrong if something has gone wrong
$problems = (int)$t['broken'] + (int)$t['negative_inventory'] + (int)$t['negative_vaults'];

echo staff_page_head('Dashboard', 'How the city is doing, and the places cheating shows first.') . "<div class='db-top'><section><h4>Needs somebody</h4>";
if ($todo) {
    echo "<ul class='db-todo'>";
    foreach ($todo as [$href, $icon, $words, $where]) {
        $in = ui_icon($icon, 20) . '<span><b>' . e($words) . '</b><small>' . e($where) . '</small></span>';
        echo '<li>' . ($href !== '' ? "<a href='" . e($href) . "'>{$in}</a>" : "<div>{$in}</div>") . '</li>';
    }
    echo '</ul>';
} else {
    echo "<p class='quiet'>Nothing. Put the kettle on.</p>";
}
echo "</section><section class='db-books " . ($problems === 0 ? 'ok' : 'bad') . "'><h4>" . ui_icon($problems === 0 ? 'check' : 'alert', 20) . ($problems === 0 ? 'Books balance' : $count($problems, 'thing in the books is wrong', 'things in the books are wrong')) . '</h4><p>'
    . ($problems === 0 ? 'No player has a balance or bar below zero, no stack of items is below zero, and no gang vault is overdrawn.'
        : 'Below zero, which should never happen: ' . (int)$t['broken'] . ' players\' balances or bars, ' . (int)$t['negative_inventory'] . ' stacks of items, ' . (int)$t['negative_vaults'] . ' gang vaults. Look them up in the ledger before you correct them.') . '</p></section></div>';

$line = fn (string $what, string $value, string $note = ''): string => '<div><dt>' . e($what) . '</dt><dd>' . $value . ($note !== '' ? ' <small>' . e($note) . '</small>' : '') . '</dd></div>';
echo "<div class='db-state'><section><h4>People</h4><dl>" . $line('Players', number_format($t['players']), number_format($t['new_today']) . ' new today, ' . number_format($t['new_week']) . ' this week')
    . $line('Online now', number_format($t['online']), 'in the last 15 minutes') . $line('Active today', number_format($t['active_day']), number_format($t['active_week']) . ' this week')
    . $line('In hospital', number_format($t['hospital'])) . $line('In jail', number_format($t['jail']), number_format($t['fedjailed']) . ' in federal jail') . '</dl></section>'
    . "<section><h4>Money</h4><dl>" . $line('In the game', '$' . dash_short($t['all_money']), 'pockets, banks, vaults, bounties') . $line('In gang vaults', '$' . dash_short($t['vaults']), number_format($t['gangs']) . ((int)$t['gangs'] === 1 ? ' gang' : ' gangs'))
    . $line('Gold', dash_short($t['crystals']), 'in pockets');
if ($admin) {
    $tk = store_takings();
    echo $line('Store, today', store_price($tk['today']), store_ready() ? '' : 'payments are not set up') . $line('Store, 30 days', store_price($tk['month']), "{$tk['count_month']} bought, {$tk['refunded_month']} refunded");
}
echo '</dl></section><section><h4>Around the city</h4><dl>';
foreach (dash_mods() as $label => $value) {
    echo $line($label, number_format($value));
}
echo '</dl></section>' . city_money_panel() . '</div>';

if ($admin) {
    echo newcomers_part();                   // where new players stop (engine/mods/Newcomers.php)
}
$hist   = dash_history(30);
$series = fn (string $col): array => array_map(fn ($r) => ['label' => date('j M', strtotime($r['day'])), 'value' => (float)$r[$col]], $hist);
if (count($hist) < 2) {
    // nothing to draw a line through yet, so say what can be said
    echo "<h4>The first days</h4><p class='db-first'>" . ($t['new_today'] > 0 ? $count((int)$t['new_today'], 'player has', 'players have') . ' joined today' : 'Nobody new has joined today') . ', and ' . ((int)$t['active_day'] === 1 ? 'one has' : number_format($t['active_day']) . ' have')
        . ' played. Each player holds $' . dash_short(intdiv((int)$t['all_money'], max(1, (int)$t['players']))) . ' on average. One more day and there is a line to draw here: money, gold, players active and players new.</p>';
} else {
    echo "<h4>The last 30 days</h4><div class='db-charts'>" . dash_chart('Money in the game', $series('money'), look_accent(), '$') . dash_chart('Players active each day', $series('active'), '#CFCABD')
    . dash_chart('Gold in the game', $series('crystals'), look_accent()) . dash_chart('New players each day', $series('signups'), '#CFCABD') . '</div>';
    echo "<details class='db-more'><summary>The same figures as a table</summary>" . staff_table(['Day', 'Players', 'Active', 'New', 'Money', 'Gold'], array_map(fn (array $r): array => [date('j M Y', strtotime($r['day'])),
        number_format((int)$r['players']), number_format((int)$r['active']), number_format((int)$r['signups']), money_formatter((int)$r['money']), number_format((int)$r['crystals'])], array_reverse($hist))) . '</details>';
}

if ($admin) {
    $w = dash_watch();
    // each list is a line with its count until it is opened
    $fold = fn (string $title, int $n, string $none, string $html, bool $open = false): string => $n === 0 ? "<div class='db-fold'><span>{$title}</span><b>{$none}</b></div>" : "<details class='db-fold'" . ($open ? ' open' : '') . "><summary><span>{$title}</span><b>" . number_format($n) . "</b></summary>{$html}</details>";
    echo "<h4>Worth a look</h4><p class='quiet'>Nothing here proves anything. These are the places cheating usually shows first.</p>"
        . $fold('Largest cash transfers in the last 24 hours', count($w['transfers']), 'None', staff_table(['From', 'To', 'Amount', 'When', ''], array_map(fn (array $x): array => [staff_who($x['cxFROM'], $x['fname']), staff_who($x['cxTO'], $x['tname']), money_formatter((int)$x['cxAMOUNT']), date('j M, H:i', (int)$x['cxTIME']),
            (int)$x['same_ip'] ? "<span class='tag gold'>Same address</span>" : ''], $w['transfers']), 'None.'), (bool)array_filter($w['transfers'], fn (array $x): bool => (int)$x['same_ip'] === 1))
        . $fold('Accounts active this week from the same address', count($w['shared_ips']), 'None', staff_table(['Address', 'Accounts', 'Who'], array_map(fn (array $x): array => [e($x['lastip']), (string)(int)$x['accounts'], staff_text($x['who'])], $w['shared_ips']), 'None.')
            . "<p><a href='staff_accounts.php'>Shared accounts</a> weighs these against devices and gifts.</p>")
        . $fold('Richest players', count($w['richest']), 'Nobody', staff_table(['Player', 'Level', 'Pocket and banks', 'Share of all money'], array_map(function (array $x) use ($t): array {
            $share = $t['all_money'] > 0 ? round((int)$x['worth'] / $t['all_money'] * 100, 1) : 0;
            return [staff_who($x['userid'], $x['username']), (string)(int)$x['level'], money_formatter((int)$x['worth']), $share . '%' . ($share >= 25 ? " <span class='tag gold'>A lot for one player</span>" : '')];
        }, $w['richest']), 'Nobody.'))
        . $fold('Five or more failed logins in the last hour', count($w['failed_logins']), 'None', staff_table(['Address', 'Failed tries'], array_map(fn (array $x): array => [e($x['ip']), (string)(int)$x['tries']], $w['failed_logins']), 'None.'), true)
        . $fold('Timed jobs', count($jobs), 'None', staff_table(['Timed job', 'Last ran', ''], array_map(fn (array $j): array => [e($j['words']), $j['ago'] === null ? 'Never' : health_ago($j['ago']), $j['late'] ? "<span class='tag bad'>Overdue</span>" : 'On time'], array_values($jobs))), (bool)$late)
        . "<p>Everything else about the machine is under <a href='staff_health.php'>Health</a>.</p>";
}
$h->endpage();
