<?php
declare(strict_types=1);

/**
 * The two banks: what they charge, what they pay, and how they are drawn. The money itself moves in engine/Economy.php.
 *
 * 'year' is the interest in percent a year. It is added a little every night by crons/classes/CronOneDay.php, which holds
 * the same two figures: change both together.
 */
const MCC_BANKS = [
    'bankmoney' => ['page' => 'bank.php', 'name' => 'City Bank', 'open' => 50000, 'in' => 150, 'in_cap' => 3000, 'out' => 0, 'out_cap' => 0, 'year' => 2],
    'cybermoney' => ['page' => 'cyberbank.php', 'name' => 'Cyber Bank', 'open' => 10000000, 'in' => 150, 'in_cap' => 1500000, 'out' => 75, 'out_cap' => 750000, 'year' => 7],
];
/** The most a mugger can walk away with, in percent of what is in the pocket, before their own bonuses (engine/Combat.php). */
const MCC_BANK_MUG_PERCENT = 5;

/** The fee on an amount going 'in' or 'out', rounded up and capped. The rates are thousandths. */
function bank_fee(string $wallet, string $way, int $amount): int
{
    $b = MCC_BANKS[$wallet];
    return (int)min(ceil($amount * $b[$way] / 1000), $b[$way . '_cap']);
}

/** The interest $nights nights will add to a balance. */
function bank_interest(string $wallet, int $balance, float $nights = 1): int
{
    return $balance < 1 ? 0 : (int)round($balance * ((1 + MCC_BANKS[$wallet]['year'] / 100) ** ($nights / 365.2425))) - $balance;
}

/** The street outside: rain, a lamp, and somebody waiting. */
function bank_street(): string
{
    $rain = '';
    $r = art_random(7);
    for ($i = 0; $i < 34; $i++) {
        $x = $r(0, 400);
        $y = $r(0, 190);
        $rain .= "M{$x} {$y}l-4 14";
    }
    return "<svg viewBox='0 0 400 220' preserveAspectRatio='xMaxYMax slice' aria-hidden='true'><path d='M0 0h400v220H0z' fill='#14161F'/><path d='M0 40h58v150H0zM70 74h70v116H70zM150 20h84v170h-84zM246 60h60v130h-60zM318 34h82v156h-82z' fill='#1B1E2A'/>
<path d='M14 62h12v16H14zM88 96h12v16H88zM170 48h12v16h-12zM196 92h12v16h-12zM346 60h12v16h-12zM262 120h12v16h-12z' fill='#5A4A22'/><path d='M0 188h400v32H0z' fill='#24262E'/><path d='M0 188h400v4H0z' fill='#34373F'/>
<path d='M300 60l-70 130h140z' fill='#E3B53A' opacity='.12'/><path d='M297 56h6v134h-6zM280 50h40l-6 10h-28z' fill='#0C0C0F'/><path d='M286 60h28l-3 5h-22z' fill='#F2CF6B'/>
<path d='M330 190v-46q0-14 12-17l-2-9h22l-2 9q12 3 12 17v46h-10v-22h-22v22z' fill='#08080B'/><circle cx='351' cy='113' r='9' fill='#2A2420'/><path d='M333 110h36l-6-5-2-11h-20l-2 11z' fill='#08080B'/><path d='M363 118l8 1' stroke='#EF6A62' stroke-width='2'/>
<path d='{$rain}' stroke='#8FA3B8' stroke-width='1' opacity='.35'/></svg>";
}

/** The vault. The more there is in it, the more is on the shelves behind the bars. */
function bank_vault(int $balance): string
{
    $bars = $balance > 0 ? min(24, 2 + (int)floor(log10($balance + 1) * 3.2)) : 0;
    $gold = '';
    for ($i = 0; $i < $bars; $i++) {
        $x = 26 + ($i % 8) * 17;
        $y = 176 - intdiv($i, 8) * 46;
        $gold .= "<path d='M{$x} {$y}l3-9h9l3 9z' fill='" . ($i % 3 ? '#E3B53A' : '#F2CF6B') . "'/>";
    }
    $bolts = '';
    for ($a = 0; $a < 360; $a += 30) {
        $bolts .= "<circle cx='" . round(286 + 80 * cos(deg2rad($a)), 1) . "' cy='" . round(108 + 80 * sin(deg2rad($a)), 1) . "' r='4' fill='#4A4F56'/>";
    }
    return "<svg viewBox='0 0 400 220' preserveAspectRatio='xMidYMax slice' aria-hidden='true'><path d='M0 0h400v220H0z' fill='#1B1A18'/><path d='M12 30h152v160H12z' fill='#0C0C0F'/><path d='M12 84h152v4H12zM12 130h152v4H12zM12 176h152v4H12z' fill='#3B3834'/>{$gold}
<path d='M30 30v160M52 30v160M74 30v160M96 30v160M118 30v160M140 30v160' stroke='#4A4F56' stroke-width='3'/><path d='M8 26h160v6H8z' fill='#4A4F56'/>
<circle cx='286' cy='108' r='96' fill='#2B2D31'/><circle cx='286' cy='108' r='90' fill='#8B9198'/><circle cx='286' cy='108' r='68' fill='#6A7077'/><path d='M286 40a68 68 0 0 0 0 136z' fill='#7B8188'/>{$bolts}
<path d='M286 62v92M240 108h92M253 75l66 66M319 75l-66 66' stroke='#C9CDD2' stroke-width='6' stroke-linecap='round'/><circle cx='286' cy='108' r='16' fill='#E3B53A'/><circle cx='286' cy='108' r='8' fill='#A97C1E'/><path d='M0 204h400v16H0z' fill='#2B2A27'/></svg>";
}

/** The last few times money went in or out of an account. */
function bank_slip(int $userid, string $wallet): string
{
    $lines = ledger_lines(['userid' => $userid, 'wallet' => $wallet], 6);
    if (!$lines) {
        return "<p class='quiet'>Nothing has gone in or out yet.</p>";
    }
    $out = "<ul class='slip'>";
    foreach ($lines as $l) {
        $d = (int)$l['delta'];
        $what = $l['page'] === MCC_BANKS[$wallet]['page'] ? ($d > 0 ? 'Paid in' : 'Drawn out') : e(ledger_label($l['page'], $l['note']));
        $out .= "<li><span>{$what}<small>" . time_ago((int)$l['at']) . '</small></span><b class=\'' . ($d > 0 ? 'amt-in' : 'amt-out') . "'>" . ($d > 0 ? '+' : '&minus;') . money_formatter(abs($d)) . '</b></li>';
    }
    return $out . '</ul>';
}

/** What the interest comes to if nobody touches it. */
function bank_leaving(int $safe): string
{
    if ($safe < 1) {
        return '';
    }
    $o = '';
    foreach ([7 => 'In a week', 30 => 'In a month', 365 => 'In a year'] as $nights => $when) {
        $o .= "<li><span>{$when}</span><b>+" . money_formatter(bank_interest('bankmoney', $safe, $nights)) . '</b></li>';
    }
    return "<ul class='slip'>{$o}</ul>";
}

/** The account over the last month, from the books (Worth.php), and what the nights have added to it. */
function bank_month(int $userid, string $wallet, int $now): string
{
    global $db;
    $days = $db->all('SELECT `at`, `line`, `parts` FROM `v4_worth_days` WHERE `userid` = ? AND `day` >= ? ORDER BY `day`', [$userid, worth_day() - 30]);
    $part = $wallet === 'bankmoney' ? 'bank' : 'cyber';
    $points = array_map(fn (array $r): array => [(int)$r['at'], (int)((json_decode((string)$r['parts'], true) ?: [])[$part] ?? 0)], $days);
    if (count($points) < 2) {
        return "<section class='paper'><h4>This account, lately</h4><p class='note'>There is a line in <a href='books.php'>the books</a> for each day you play. After two of them, your balance is drawn here.</p></section>";
    }
    // whatever the balance did that no slip explains is what the bank itself added overnight
    $slips = (int)$db->value('SELECT COALESCE(SUM(`delta`), 0) FROM `v3_ledger` WHERE `userid` = ? AND `wallet` = ? AND `id` > ?', [$userid, $wallet, (int)$days[0]['line']]);
    $interest = $now - $points[0][1] - $slips;
    $points[] = [max(time(), $points[count($points) - 1][0] + 1), $now];
    $sums = array_column($points, 1);
    $rows = [];
    foreach (array_reverse($points) as $i => [$at, $n]) {
        $rows[] = [$i === 0 ? 'Now' : date('D j M', $at), money_formatter($n)];
    }
    return "<section class='paper'><h4>This account, lately</h4>" . worth_chart([['points' => $points]], ['low' => 0, 'x' => fn (float|int $at): string => date('j M', (int)$at), 'dots' => count($points) < 10,
        'say' => 'Your balance from ' . money_formatter($sums[0]) . ' on ' . date('j F', $points[0][0]) . ' to ' . money_formatter($now) . ' now. Lowest ' . money_formatter(min($sums)) . ', highest ' . money_formatter(max($sums)) . '.'])
        . "<p class='note'>" . ($interest > 0 && $interest <= 2 + bank_interest($wallet, max($sums), 32) ? 'The nights since ' . date('j F', $points[0][0]) . ' have added <b>' . money_formatter($interest) . '</b> to it. ' : '') . "<a href='books.php?r=month'>All your money, not only this</a></p>" . worth_table('The same in figures', ['Day', 'In the vault'], $rows) . '</section>';
}

/** Do what was asked of one of the banks. Returns the outcome card, or '' if nothing was asked. */
function bank_act(int $userid, string $wallet): string
{
    $b = MCC_BANKS[$wallet];
    $action = in_choice('action', ['deposit', 'withdraw', 'buy'], '', $_GET);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $action === '') {
        return '';
    }
    // every change needs the form's own token, and the money moves in one guarded statement (engine/Economy.php), so a balance
    // cannot be spent twice by sending the same request several times at once
    if (!verify_csrf_code(basename($b['page'], '.php') . '_' . $action, in_str('verf', 64, '', $_POST))) {
        return play_expired();
    }
    if ($action === 'buy') {
        return wallet_open($userid, $wallet, $b['open']) ? play_outcome('win', 'Account open', 'Congratulations, you bought a bank account for ' . money_formatter($b['open']) . '. Put something in it.')
            : play_outcome('lose', 'Not opened', (my_money($userid)[$wallet] ?? -1) >= 0 ? 'You already have an account here.' : 'You do not have enough money to open an account. It takes ' . money_formatter($b['open']) . ', in cash.');
    }
    $amount = in_int($action, 0, $_POST);
    if ($amount < 1) {
        return play_outcome('info', 'How much?', "There is no point moving nothing. The clerk waits.");
    }
    $fee = bank_fee($wallet, $action === 'deposit' ? 'in' : 'out', $amount);
    $took = $fee > 0 ? ' The fee was ' . money_formatter($fee) . '.' : '';
    if ($action === 'deposit') {
        return wallet_move($userid, 'money', $wallet, $amount, $amount - $fee) ? play_outcome('win', money_formatter($amount - $fee) . ' put away', 'It is added to your account.' . $took)
            : play_outcome('lose', 'Not that much on you', 'You do not have enough money to deposit this amount.');
    }
    return wallet_move($userid, $wallet, 'money', $amount, $amount - $fee) ? play_outcome('win', money_formatter($amount - $fee) . ' in your hand', 'The clerk counts it twice and hands it over.' . $took)
        : play_outcome('lose', 'Not that much in there', 'You do not have enough banked money to withdraw this amount.');
}

/** The machine that keeps the Cyber Bank's one number: two reels, a row of lamps and a panel. */
function bank_machine(int $kept): string
{
    $lamps = '';
    $r = art_random(max(1, $kept + 3));
    for ($i = 0; $i < 48; $i++) {
        $lamps .= "<rect x='" . (300 + ($i % 16) * 24) . "' y='" . (176 + intdiv($i, 16) * 16) . "' width='14' height='6' fill='" . ($kept >= 0 && $r(0, 2) === 0 ? '#E3B53A' : '#2E3A44') . "'/>";
    }
    $reel = fn (int $x): string => "<circle cx='{$x}' cy='112' r='62' fill='#0F1419'/><g class='reel' style='transform-origin:{$x}px 112px'><circle cx='{$x}' cy='112' r='56' fill='#7A4B32'/><circle cx='{$x}' cy='112' r='32' fill='#C9CDD2'/><path d='M{$x} 84v18M" . ($x - 24) . " 126l16-9M" . ($x + 24) . " 126l-16-9' stroke='#4A4F56' stroke-width='9' stroke-linecap='round'/></g><circle cx='{$x}' cy='112' r='7' fill='#4A4F56'/>";
    return "<svg viewBox='0 0 800 240' preserveAspectRatio='xMinYMid slice' aria-hidden='true'><path d='M0 0h800v240H0z' fill='#151B21'/><path d='M8 14h260v212H8zM280 14h420v212H280z' fill='#25313B'/><path d='M8 14h260v10H8zM280 14h420v10H280z' fill='#34444F'/><path d='M712 14h80v212h-80z' fill='#1D272F'/><path d='M724 34h56v8h-56zM724 52h56v8h-56zM724 70h56v8h-56z' fill='#151B21'/>
<path d='M76 174q62 30 124 0' fill='none' stroke='#7A4B32' stroke-width='3'/>" . $reel(76) . $reel(200) . "<path d='M126 186h24v16h-24z' fill='#C9CDD2'/>{$lamps}</svg><div class='screen'><span>" . ($kept < 0 ? 'No account' : 'Held for you') . '</span><b>' . ($kept < 0 ? '$0' : money_formatter($kept)) . '</b></div>';
}
