<?php
declare(strict_types=1);
/**
 * LMCodes: staff, residents (engine/mods/Residents.php): how many there should be, what they do to the economy, and the
 * switch that stops them at once.
 */
global $db, $h;
require_once('sglobals.php');
staff_need('administrator');
const RESIDENT_AT_ONCE = 200;              // moved in or out by one press
$said = '';
if (staff_sent('staff_residents', $said)) {
    $do = in_choice('do', ['target', 'pause', 'go', 'move'], '', $_POST);
    if ($do === 'target') {
        $n = max(0, min(MCC_RESIDENT_MOST, in_int('target', 0, $_POST)));
        resident_set('resident_target', (string)$n);
        staff_log("Set the number of residents to {$n}");
        $said = staff_done('Set to ' . number_format($n) . '. They arrive and leave one at a time, or you can move them now.');
    } elseif ($do === 'pause' || $do === 'go') {
        resident_set('resident_paused', $do === 'pause' ? '1' : '0');
        staff_log($do === 'pause' ? 'Paused the residents' : 'Set the residents going again');
        $said = staff_done($do === 'pause' ? 'Paused. They stay where they are and do nothing: no trades, no fights, no arrivals.' : 'Going again. Their first turns come within the minute.');
    } elseif ($do === 'move') {
        $n = resident_move_in(RESIDENT_AT_ONCE);
        staff_log("Moved residents: {$n}");
        $said = staff_done($n === 0 ? 'Nobody had to move.' : number_format(abs($n)) . ($n > 0 ? ' moved in.' : ' moved out.'));
    }
}
$s = resident_settings();
$n = $db->row('SELECT COUNT(*) AS `all`, COALESCE(SUM(`r`.`state` = 1), 0) AS `here`, COALESCE(SUM(`r`.`state` = 1 AND `r`.`did_at` > ?), 0) AS `lately`, COALESCE(SUM(IF(`r`.`state` = 1, `u`.`money`, 0)), 0) AS `cash`, COALESCE(MIN(IF(`r`.`state` = 1, `r`.`due`, NULL)), 0) AS `due`
    FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid`', [time() - 7200]);
$players = resident_players();
$want = resident_want($s['target'], $players);
$token = request_csrf_code('staff_residents');
$late = $s['paused'] || (int)$n['due'] === 0 ? 0 : max(0, time() - (int)$n['due']);
echo staff_page_head('Residents', 'People played by the computer, always marked, who keep the city from being empty. There is room for ' . MCC_RESIDENT_ROOM . ' active players besides; after that one makes way for each player seen in the last ' . MCC_RESIDENT_ACTIVE_DAYS . ' days.') . $said;
echo "<div class='sr-top" . ($s['paused'] ? ' off' : '') . "'><div><b>" . ($s['paused'] ? 'Paused' : 'Going about their business') . '</b><p>' . number_format((int)$n['here']) . ' living here, ' . number_format((int)$n['lately']) . ' did something in the last two hours. With ' . number_format($players) . ' active ' . ($players === 1 ? 'player' : 'players') . ' there should be ' . number_format($want)
    . '.' . ($late > 7200 ? ' Turns are running ' . intdiv($late, 3600) . ' hours behind: the timed jobs run seldom, so each does less. That is harmless.' : '') . '</p></div>'
    . staff_button('staff_residents.php', 'staff_residents', $s['paused'] ? 'Set them going' : 'Pause them now', ['do' => $s['paused'] ? 'go' : 'pause'], $s['paused'] ? '' : 'danger', $token) . '</div>';
echo staff_form('staff_residents.php', 'staff_residents', staff_field('Residents in an empty city', 'target', $s['target'], 'number', '0 to ' . MCC_RESIDENT_MOST . '. 0 sends them all away. ' . number_format($s['target']) . ' means the last one leaves when ' . number_format(MCC_RESIDENT_ROOM + intdiv($s['target'], MCC_RESIDENT_PER_PLAYER)) . ' players are active.'), 'Set', ['do' => 'target'], '', $token);
if ((int)$n['here'] !== $want) {
    echo staff_button('staff_residents.php', 'staff_residents', 'Move ' . min(RESIDENT_AT_ONCE, abs($want - (int)$n['here'])) . ((int)$n['here'] < $want ? ' in now' : ' out now'), ['do' => 'move'], 'ghost', $token);
}
$names = ['wages' => 'Wages made for them', 'living' => 'Spent on living', 'stock' => 'Paid to shops and finders for stock', 'bought' => 'Bought from players at the market', 'bids' => 'Bid on players\' lots', 'jobs' => 'Paid to players for jobs', 'races' => 'Lost to players in races', 'mugged' => 'Taken from players', 'bounties' => 'Paid to players for prices on heads',
    'shares' => 'Made or lost on shares', 'listed' => 'Things put on the market', 'brought' => 'Things brought for players\' buying orders', 'asked' => 'Things they asked for on buying orders', 'lots' => 'Lots put up', 'between' => 'Deals among themselves', 'fights' => 'Fights among themselves', 'attacks' => 'Attacks on players', 'crimes' => 'Made from crimes', 'jailed' => 'Put in a cell', 'sprung' => 'Got out by a friend', 'prices' => 'Fees for prices on each other', 'arrived' => 'Arrived', 'left' => 'Left'];
$to = ['bought', 'bids', 'jobs', 'races', 'bounties'];
[$day, $week] = [resident_figures(1), resident_figures(7)];
$given = fn (array $f): int => array_sum(array_map(fn (string $k): int => $f[$k][1] ?? 0, $to));
$cell = fn (?array $f): string => $f === null ? '0' : number_format($f[0]) . ($f[1] !== 0 ? '<br /><small>' . ($f[1] < 0 ? '&minus;' : '') . money_formatter(abs($f[1])) . '</small>' : '');
echo "<h4>What they do to the economy</h4><p class='sr-sum'><span><b>" . money_formatter($given($day)) . '</b> to players today</span><span><b>' . money_formatter($given($week)) . '</b> to players this week</span><span><b>' . money_formatter((int)$n['cash']) . '</b> in their pockets</span></p>'
    . '<p class="quiet">All together they pay one player at most $' . number_format(MCC_RESIDENT_CAP[0]) . ' and $' . MCC_RESIDENT_CAP[1] . ' for each level squared a day for goods: ' . money_formatter(resident_cap(5)) . ' at level 5, ' . money_formatter(resident_cap(20)) . ' at 20, ' . money_formatter(resident_cap(50)) . ' at 50. They never give more than a thing costs to buy or make.</p>'
    . staff_table(['What', 'Today', 'Seven days'], array_map(fn (string $k): array => [$names[$k], $cell($day[$k] ?? null), $cell($week[$k] ?? null)], array_keys($names)));
$top = $db->all('SELECT `s`.`userid`, `u`.`username`, `u`.`level`, `s`.`spent` FROM `v4_resident_sales` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`day` = ? AND `s`.`spent` > 0 ORDER BY `s`.`spent` DESC LIMIT 10', [date('Y-m-d')]);
echo '<h4>Who sells to them most today</h4>' . staff_table(['Player', 'Level', 'Sold', 'Their limit'], array_map(fn (array $r): array => [staff_who($r['userid'], $r['username']), $r['level'], money_formatter((int)$r['spent']), money_formatter(resident_cap((int)$r['level']))], $top), 'Nobody has yet.');
echo "<p><a href='residents.php'>See them as players do</a></p>";
$h->endpage();
