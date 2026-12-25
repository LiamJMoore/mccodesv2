<?php
declare(strict_types=1);
/**
 * LMCodes: staff, residents (engine/mods/Residents.php): how many there should be, what they do to the economy, and the
 * switch that stops them at once.
 */
global $db, $h;
require_once('sglobals.php');
staff_need('administrator');
const RESIDENT_AT_ONCE = 500;              // moved in or out by one press, or as many as twenty seconds allow (resident_move_in)
$said = '';
$clock = clock_state();
if (staff_sent('staff_residents', $said)) {
    $do = in_choice('do', ['target', 'pause', 'go', 'move'], '', $_POST);
    if ($do === 'target') {
        $n = max(0, min(resident_most(resident_settings()['target'], clock_state()['runs']), in_int('target', 0, $_POST)));
        resident_set('resident_target', (string)$n);
        staff_log("Set the number of residents to {$n}");
        $said = staff_done('Set to ' . number_format($n) . '. ' . ($clock['runs'] ? 'They arrive some forty a minute, for as long as the timer keeps up' : 'The first ' . number_format(MCC_RESIDENT_MOST_ALONE) . ' arrive some ten a minute while anybody is about, and the rest wait for a timer') . '. They leave one at a time, or you can move them now.');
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
$n = $db->row('SELECT COUNT(*) AS `all`, COALESCE(SUM(`r`.`state` = 1), 0) AS `here`, COALESCE(SUM(`r`.`state` = 1 AND `r`.`did_at` > ?), 0) AS `lately`, COALESCE(SUM(IF(`r`.`state` = 1, `u`.`money`, 0)), 0) AS `cash`
    FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid`', [time() - 7200]);
$players = resident_players();
$want = resident_want($s['target'], $players);
$token = request_csrf_code('staff_residents');
echo staff_page_head('Residents', 'People played by the computer, always marked, who keep the city from being empty. There is room for ' . MCC_RESIDENT_ROOM . ' active players besides; after that one makes way for each player seen in the last ' . MCC_RESIDENT_ACTIVE_DAYS . ' days.') . $said;
echo "<div class='sr-top" . ($s['paused'] ? ' off' : '') . "'><div><b>" . ($s['paused'] ? 'Paused' : 'Going about their business') . '</b><p>' . number_format((int)$n['here']) . ' living here, ' . number_format((int)$n['lately']) . ' did something in the last two hours. With ' . number_format($players) . ' active ' . ($players === 1 ? 'player' : 'players') . ' there should be ' . number_format($want)
    . '.</p></div>'
    . staff_button('staff_residents.php', 'staff_residents', $s['paused'] ? 'Set them going' : 'Pause them now', ['do' => $s['paused'] ? 'go' : 'pause'], $s['paused'] ? '' : 'danger', $token) . '</div>';
echo staff_form('staff_residents.php', 'staff_residents', staff_field('Residents in an empty city', 'target', $s['target'], 'number', '0 to ' . resident_most($s['target'], $clock['runs']) . '. 0 sends them all away. ' . ($clock['runs'] ? 'More than ' . number_format(MCC_RESIDENT_MOST_ALONE) . ' is only for a host that runs clock.php by itself, as this one does. ' : 'Up to ' . number_format(MCC_RESIDENT_MOST) . ' can be set while clock.php runs by itself (below). ') . number_format($s['target']) . ' means the last one leaves when ' . number_format(MCC_RESIDENT_ROOM + intdiv($s['target'], MCC_RESIDENT_PER_PLAYER)) . ' players are active.'), 'Set', ['do' => 'target'], '', $token);
if ((int)$n['here'] !== $want) {
    echo staff_button('staff_residents.php', 'staff_residents', 'Move ' . min(RESIDENT_AT_ONCE, abs($want - (int)$n['here'])) . ((int)$n['here'] < $want ? ' in now' : ' out now'), ['do' => 'move'], 'ghost', $token);
}
// why nobody is coming, when there is room for more
$held = resident_held_back((int)$n['here'], $want, $s['paused']);
if ((int)$n['here'] < $want) {
    $short = number_format($want - (int)$n['here']);
    echo "<p class='sr-held" . ($held === '' ? '' : ' off') . "'>" . match ($held) {
        'paused' => "{$short} are still to come. Nobody arrives while they are paused.",
        'timer' => "<b>Arrivals are held back.</b> {$short} are still to come. A city of more than " . number_format(MCC_RESIDENT_MOST_ALONE) . ' takes no more until clock.php runs by itself: put the line below in your host\'s cron page, and they come some forty a minute.',
        'late' => "<b>Arrivals are held back.</b> {$short} are still to come. More than one in " . MCC_RESIDENT_LATE . ' of those here has been waiting over ten minutes for a turn, so nobody else is let in until the timer has caught up. That can take an hour. If it never does, this is as many as your host can carry.',
        default => $clock['runs'] ? "{$short} are still to come. They arrive some forty a minute while the timer keeps up, so that is about " . fair_left(60 * (int)ceil(($want - (int)$n['here']) / 40)) . '.' : "{$short} are still to come, some ten a minute while anybody is about.",
    } . '</p>';
}
// who winds them, and what to paste when nobody does. The line has the game's secret code in it: this page is for administrators only
$lines = clock_lines();
$how = "<p>In cPanel: <b>Cron Jobs</b>, <b>Once Per Minute</b>, and everything after the five stars as the command. Other hosts take the whole line.</p><pre tabindex='0'>" . e($lines['php']) . "</pre><p>If your host can only fetch an address:</p><pre tabindex='0'>" . e($lines['url']) . '</pre><p class="quiet">Keep these to yourself: the code in them is the game\'s own.</p>';
echo '<h4>The city\'s clock</h4><div class="sr-clock ' . ($clock['runs'] ? 'on' : 'off') . '"><p><b>' . ($clock['runs'] ? 'The server winds it.' : 'Only visitors wind it.') . '</b> '
    . ($clock['runs'] ? 'clock.php last ran ' . health_ago(time() - $clock['at']) . '. The city goes on with nobody in it.' : ($clock['at'] > 0 ? 'clock.php has stopped: it last ran ' . health_ago(time() - $clock['at']) . '. ' : '')
        . 'With nobody in the game residents, shares, auctions and wars stand still.' . ($s['target'] > MCC_CLOCK_CROWD ? ' ' . number_format($s['target']) . ' residents want more than that.' : '') . ' One line in your host\'s cron page puts that right.') . '</p>'
    . "<p class='sr-sum'><span><b>" . number_format($clock['due']) . '</b> due for a turn now</span><span><b>' . number_format($clock['hour']) . '</b> turns in the last hour</span><span><b>' . number_format($clock['ms']) . ' ms</b> for the last round of ' . number_format($clock['turns']) . '</span></p>'
    . ($clock['runs'] ? "<details><summary>The line, if you need it again</summary>{$how}</details>" . ($clock['behind'] ? '<p>More than a quarter of them are late all the same. The host is slow, or its timer runs less than once a minute.</p>' : '') : $how) . '</div>';
// how power is spread among them: from the hourly count, so this costs nothing
$c = power_counted();
$share = fn (int $of, int $all): string => ($all > 0 ? round($of * 100 / $all, 1) : 0) . '%';
echo "<h4>Who has the power</h4><p class='sr-sum'><span><b>" . number_format($c['dons']) . " of {$c['cities']}</b> cities run by a resident</span><span><b>" . number_format($c['gangs']) . '</b> gangs of theirs</span><span><b>' . number_format($c['firms']) . '</b> companies of theirs</span><span><b>' . $share($c['ten'], $c['money']) . '</b> of their money is with ten of them</span></p>'
    . '<p class="quiet">' . number_format($c['heads']) . " run something ({$share($c['heads'], $c['here'])}), " . number_format($c['gang']) . " are in somebody else's gang ({$share($c['gang'], $c['here'])}), " . number_format($c['staff']) . " work for somebody ({$share($c['staff'], $c['here'])}). In work altogether, gangs or no gangs: " . number_format($c['work'] ?? $c['staff']) . ' (' . $share($c['work'] ?? $c['staff'], $c['here']) . '), ' . number_format($c['hands'] ?? 0) . " of them hands on a company's payroll. Counted " . health_ago(max(0, time() - (int)$c['at'])) . ", once an hour. <a href='power.php'>The pecking order</a> has the names.</p>";
$names = ['wages' => 'Wages made for them', 'living' => 'Spent on living', 'rent' => 'Rent paid to players', 'toll' => 'Paid at a gate, or for a way round one', 'stock' => 'Paid to shops and finders for stock', 'bought' => 'Bought from players at the market', 'bids' => 'Bid on players\' lots', 'jobs' => 'Paid to players for jobs', 'posts' => 'Wages to players in residents\' companies', 'firms' => 'Drawn from their companies', 'races' => 'Lost to players in races', 'mugged' => 'Taken from players', 'bounties' => 'Paid to players for prices on heads',
    'shares' => 'Made or lost on shares', 'listed' => 'Things put on the market', 'brought' => 'Things brought for players\' buying orders', 'asked' => 'Things they asked for on buying orders', 'lots' => 'Lots put up', 'between' => 'Deals among themselves', 'fights' => 'Fights among themselves', 'attacks' => 'Attacks on players', 'crimes' => 'Made from crimes', 'jailed' => 'Put in a cell', 'sprung' => 'Got out by a friend', 'prices' => 'Fees for prices on each other', 'opened' => 'Companies opened', 'closed' => 'Companies closed', 'gear' => 'Spent on weapons and coats', 'medicine' => 'Spent on medicine', 'hired' => 'Taken on at a company', 'hands' => 'Days worked by hands on a payroll', 'stall' => 'Stalls stocked', 'sides' => 'Paid to players for a side in a robbery', 'contracts' => 'Paid to their companies by the Hall', 'fines' => 'Taken from their gangs by the police', 'weddings' => 'Weddings', 'partings' => 'Partings', 'houses' => 'Houses founded', 'arrived' => 'Arrived', 'left' => 'Left'];
$to = MCC_RESIDENT_TO_PLAYERS;
[$day, $week] = [resident_figures(1), resident_figures(7)];
$given = fn (array $f): int => array_sum(array_map(fn (string $k): int => $f[$k][1] ?? 0, $to));
$cell = fn (?array $f): string => $f === null ? '0' : number_format($f[0]) . ($f[1] !== 0 ? '<br /><small>' . ($f[1] < 0 ? '&minus;' : '') . money_formatter(abs($f[1])) . '</small>' : '');
echo "<h4>What they do to the economy</h4><p class='sr-sum'><span><b>" . money_formatter($given($day)) . '</b> to players today</span><span><b>' . money_formatter($given($week)) . '</b> to players this week</span><span><b>' . money_formatter((int)$n['cash']) . '</b> in their pockets</span></p>'
    . '<p class="quiet">What they pay one player for goods above the shop\'s price counts three times over, but never as more than they paid. All together that is at most $' . number_format(MCC_RESIDENT_CAP[0]) . ' and $' . MCC_RESIDENT_CAP[1] . ' for each level squared a day (from level ' . MCC_RESIDENT_CAP[2] . ' on, for ' . MCC_RESIDENT_CAP[2] . ' times the level): ' . money_formatter(resident_cap(5)) . ' at level 5, ' . money_formatter(resident_cap(20)) . ' at 20, ' . money_formatter(resident_cap(50)) . ' at 50. They never give more than a thing costs to buy or make.</p>'
    . staff_table(['What', 'Today', 'Seven days'], array_map(fn (string $k): array => [$names[$k], $cell($day[$k] ?? null), $cell($week[$k] ?? null)], array_keys($names)));
$top = $db->all('SELECT `s`.`userid`, `u`.`username`, `u`.`level`, `s`.`spent` FROM `v4_resident_sales` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`day` = ? AND `s`.`spent` > 0 ORDER BY `s`.`spent` DESC LIMIT 10', [date('Y-m-d')]);
echo '<h4>Who sells to them most today</h4>' . staff_table(['Player', 'Level', 'Counts for', 'A day\'s limit'], array_map(fn (array $r): array => [staff_who($r['userid'], $r['username']), $r['level'], money_formatter((int)$r['spent']), money_formatter(resident_cap((int)$r['level']))], $top), 'Nobody has yet.');
echo "<p><a href='residents.php'>See them as players do</a></p>";
$h->endpage();
