<?php
declare(strict_types=1);

/**
 * Fixed-term investments. Lock money away for a week, a fortnight or a month and get it back with interest. Take
 * it out early and you get back exactly what you put in, with no interest.
 *
 * One investment at a time, and a ceiling that rises with level, so the interest paid into the game is bounded.
 */
const MCC_INVEST_TERMS = [7 => 30, 14 => 75, 30 => 180];      // days => interest in thousandths (30 = 3%)
const MCC_INVEST_MAX_PER_LEVEL = 100000;
const MCC_INVEST_MIN = 1000;

function invest_max(int $level): int
{
    return MCC_INVEST_MAX_PER_LEVEL * max(1, $level);
}

/** The player's investment with what it will pay, or null: ['amount', 'rate', 'started', 'matures', 'interest', 'ready']. */
function invest_of(int $userid, ?int $now = null): ?array
{
    global $db;
    $r = $db->row('SELECT `amount`, `rate`, `started`, `matures` FROM `v3_investments` WHERE `userid` = ?', [$userid]);
    return $r === null ? null : invest_sums($r, $now ?? time());
}

/** The same for a row that has been read already. */
function invest_sums(array $r, int $now): array
{
    $r = array_map('intval', $r);
    $r['interest'] = intdiv($r['amount'] * $r['rate'], 1000);
    $r['ready'] = $now >= $r['matures'];
    return $r;
}

function invest_open(int $userid, int $amount, int $days, int $level, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    if (!isset(MCC_INVEST_TERMS[$days])) {
        return 'Choose one of the terms.';
    }
    if ($amount < MCC_INVEST_MIN || $amount > invest_max($level)) {
        return 'You can invest between ' . money_formatter(MCC_INVEST_MIN) . ' and ' . money_formatter(invest_max($level)) . ' at your level.';
    }
    $why = 'You already have an investment. Collect it first.';
    $ok = $db->attempt(function () use ($db, $userid, $amount, $days, $now, &$why) {
        if ($db->exec('INSERT IGNORE INTO `v3_investments` (`userid`, `amount`, `rate`, `started`, `matures`) VALUES (?, ?, ?, ?, ?)', [$userid, $amount, MCC_INVEST_TERMS[$days], $now, $now + $days * 86400]) !== 1) {
            return false;
        }
        if (!wallet_take($userid, 'money', $amount)) {
            $why = 'You do not have ' . money_formatter($amount) . ' in your pocket.';
            return false;
        }
        return true;
    });
    return $ok ? null : $why;
}

/** Close the investment: with interest if it has matured, without if not. Returns ['paid' => , 'interest' => ] or null if there is none. */
function invest_close(int $userid, ?int $now = null): ?array
{
    global $db;
    $now ??= time();
    $out = null;
    $db->attempt(function () use ($db, $userid, $now, &$out) {
        $inv = $db->row('SELECT `amount`, `rate`, `started`, `matures` FROM `v3_investments` WHERE `userid` = ? FOR UPDATE', [$userid]);
        // deleting the row is taking the money out: it can be done once
        if ($inv === null || $db->exec('DELETE FROM `v3_investments` WHERE `userid` = ?', [$userid]) !== 1) {
            return false;
        }
        $interest = $now >= (int)$inv['matures'] ? intdiv((int)$inv['amount'] * (int)$inv['rate'], 1000) : 0;
        wallet_give($userid, 'money', (int)$inv['amount'] + $interest);
        $db->run('INSERT INTO `v4_invest_past` (`userid`, `amount`, `interest`, `rate`, `started`, `matured`, `ended`) VALUES (?, ?, ?, ?, ?, ?, ?)', [$userid, $inv['amount'], $interest, $inv['rate'], $inv['started'], $inv['matures'], $now]);
        // paying in and taking out again at once costs nothing, so those are not kept for ever; one that paid takes a week at least
        $old = $db->value('SELECT `id` FROM `v4_invest_past` WHERE `userid` = ? AND `interest` = 0 ORDER BY `id` DESC LIMIT 1 OFFSET 30', [$userid]);
        $old === null || $db->exec('DELETE FROM `v4_invest_past` WHERE `userid` = ? AND `interest` = 0 AND `id` <= ?', [$userid, $old]);
        $out = ['paid' => (int)$inv['amount'] + $interest, 'interest' => $interest];
        return true;
    });
    return $out;
}

/** The investments that are over, newest first, and all of them together: ['list' => [...], 'n', 'paid' => how many ran to the end, 'interest']. */
function invest_past(int $userid, int $limit = 12): array
{
    global $db;
    $all = $db->row('SELECT COUNT(*) AS `n`, COALESCE(SUM(`interest` > 0), 0) AS `paid`, COALESCE(SUM(`interest`), 0) AS `interest` FROM `v4_invest_past` WHERE `userid` = ?', [$userid]);
    return array_map('intval', $all) + ['list' => (int)$all['n'] === 0 ? [] : array_map(fn (array $r): array => array_map('intval', $r),
        $db->all('SELECT `amount`, `interest`, `rate`, `started`, `matured`, `ended` FROM `v4_invest_past` WHERE `userid` = ? ORDER BY `id` DESC LIMIT ' . max(1, min($limit, 50)), [$userid]))];
}

/** What $amount becomes in $span days when a term is taken again each time it ends, interest and all: [[day, sum], ...], ending on the day $span. */
function invest_run(int $amount, int $days, int $span = 30): array
{
    $at = 0;
    $out = [[0, $amount]];
    while ($at + $days <= $span) {
        $at += $days;
        $out[] = [$at, $amount += intdiv($amount * MCC_INVEST_TERMS[$days], 1000)];
    }
    return $at < $span ? [...$out, [$span, $amount]] : $out;
}

/** A month of the same money, drawn: every term taken again as often as it fits. Then what else it could do. Goes inside the form, so that the sums follow the amount typed (Counter.php). */
function invest_ways(int $userid, int $n): string
{
    global $db;
    $whole = 1000000;
    $lines = $rows = $facts = [];
    $said = [1 => 'once', 'twice', 'three times', 'four times'];
    $span = max(array_keys(MCC_INVEST_TERMS));
    foreach (array_reverse(MCC_INVEST_TERMS, true) as $days => $rate) {
        $run = invest_run($whole, $days, $span);
        $end = $run[count($run) - 1][1];
        $run[] = [$span + 4, $end];                                 // room for the last step, and its name
        $times = intdiv($span, $days);
        $lines[] = ['points' => array_map(fn (array $p): array => [$p[0], ($p[1] - $whole) / $whole * 100], $run), 'name' => "{$days} days, {$said[$times]}", 'as' => ['', 'also', 'third'][count($lines)] ?? 'third'];
        $facts[] = "{$days} days, {$said[$times]}: " . number_format(($end - $whole) / 10000, 1) . '%';
        $rows[] = "<li><span><b>{$days} days, {$said[$times]}</b><small>" . ($times > 1 ? 'If you are back at the counter every time, and put the interest in too, as far as your ceiling goes' : 'Nothing to do but wait') . '</small></span>' . amount_sum('+{gain}', $n, ['gain' => ($end - $whole) / 1000]) . '</li>';
    }
    $year = fn (string $w): float => ((1 + MCC_BANKS[$w]['year'] / 100) ** ($span / 365.2425) - 1) * 1000;
    $me = my_money($userid);
    foreach (['bankmoney' => 'You can have it back at any hour', 'cybermoney' => 'You can have it back at any hour, for another fee'] as $w => $why) {
        if ($me[$w] >= 0) {
            $rows[] = "<li><span><b>In the " . MCC_BANKS[$w]['name'] . "</b><small>{$why}</small></span>" . amount_sum('+{gain}, less {fee} to put it in', $n, ['gain' => round($year($w), 4), 'fee' => MCC_BANKS[$w]['in'], 'cap' => MCC_BANKS[$w]['in_cap']]) . '</li>';
        }
    }
    $y = $db->row('SELECT MIN(`yield`) AS `a`, MAX(`yield`) AS `b` FROM `v3_stocks`');
    $rows[] = "<li><span><b>In shares</b><small>Dividends of " . (int)$y['a'] / 100 . '% to ' . (int)$y['b'] / 100 . '% a week, and a price that moves as it likes</small></span><span>Nobody knows</span></li>';
    $loan = loan_of($userid);
    if ($loan !== null) {
        $rows[] = "<li class='first'><span><b><a href='loanshark.php'>Pay the loan shark</a></b><small>He adds " . loan_rate_permille($userid) / 10 . '% of what you borrowed every day. Nothing at this counter earns as fast as that</small></span><span>You owe ' . money_formatter($loan['owed']) . '</span></li>';
    }
    return "<section class='paper'><h4>The same month, three ways</h4>" . worth_chart($lines, ['step' => true, 'low' => 0, 'high' => 20, 'y' => fn (float $v): string => round($v) . '%', 'x' => fn (float $d): string => $d < 1 ? 'Today' : 'Day ' . round($d), 'at' => [0, 7, 14, 21, 30],
        'say' => 'What each term has brought by day 30, taken again each time it ends. ' . implode('. ', $facts) . '.']) . "</section>
<section class='ways'><h4>What this money could do in " . $span . " days</h4><ul class='slip'>" . implode('', $rows) . '</ul></section>';
}

/** What has been through this counter before. */
function invest_history(array $past): string
{
    if ($past['n'] === 0) {
        return "<section class='past'><h4>Before this</h4><p class='quiet'>Nothing of yours has finished here yet. Each one is written down when you collect it.</p></section>";
    }
    $longest = max(array_keys(MCC_INVEST_TERMS));
    $o = "<section class='past'><h4>Before this</h4><p class='made'><b>" . money_formatter($past['interest']) . '</b><span>in interest, from ' . number_format($past['paid']) . ($past['paid'] === 1 ? ' that ran its time' : ' that ran their time') . "</span></p><ol>";
    foreach ($past['list'] as $p) {
        $days = max(1, (int)round(($p['matured'] - $p['started']) / 86400));
        $kept = max(0, min($days, ($p['ended'] - $p['started']) / 86400));
        $o .= "<li><span class='p-when'>" . date('j M', $p['started']) . ' to ' . date('j M Y', $p['ended']) . "</span><i class='p-bar' style='--w:" . round($days / $longest * 100, 1) . '%;--k:' . round($kept / $days * 100, 1) . "%'><i></i></i><span class='p-sum'><b>" . money_formatter($p['amount']) . '</b>'
            . ($p['interest'] > 0 ? " <span class='amt-in'>+" . money_formatter($p['interest']) . "</span><small>{$days} days at " . $p['rate'] / 10 . '%</small>' : "<small>Taken out early, out of {$days} days. No interest</small>") . '</span></li>';
    }
    return $o . '</ol></section>';
}
