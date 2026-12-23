<?php
declare(strict_types=1);
/**
 * The Investment Bank: money put out of reach for a set time. The page is a calendar, because time is what is being sold.
 * The work is in engine/mods/Invest.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['open', 'close'], '', $_POST);
    if (!verify_csrf_code('invest', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'open') {
        $days = in_int('days', 0, $_POST);
        $why = invest_open($userid, in_int('amount', 0, $_POST), $days, (int)$ir['level']);
        $said = $why === null ? play_outcome('win', 'Locked away', "<b>Invested.</b> Come back in {$days} days. Before then it is worth exactly what you put in.") : play_outcome('lose', 'Not invested', e($why));
    } else {
        $r = invest_close($userid);
        $said = $r === null ? play_outcome('info', 'Nothing to take out', 'You have no investment.') : play_outcome($r['interest'] > 0 ? 'win' : 'info', 'Paid out ' . money_formatter($r['paid']),
            $r['interest'] > 0 ? 'That includes ' . money_formatter($r['interest']) . ' for doing nothing.' : 'It was taken out early, so there was no interest. The clerk does not hide what he thinks.');
    }
}
$inv = invest_of($userid);
$cash = my_money((int)$userid)['money'];
$max = invest_max((int)$ir['level']);
echo "<h3>Investment Bank</h3>{$said}";
if ($inv !== null) {
    $span = max(1, $inv['matures'] - $inv['started']);
    $days = (int)round($span / 86400);
    $done = max(0, min(1, (time() - $inv['started']) / $span));
    $left = max(0, $inv['matures'] - time());
    echo "<p class='lede'>" . ($inv['ready'] ? 'It is done. The money is waiting at the counter.' : 'Day ' . min($days, 1 + (int)floor($done * $days)) . " of {$days}. It pays all of its interest on the last day and none of it before.") . "</p>
<div class='term-run' style='--at:" . round($done * 100, 2) . "%;--days:{$days}'><div class='run' aria-hidden='true'><i></i><b></b></div><div class='run-ends'><span>" . date('D j M', $inv['started']) . '<br /><b>' . money_formatter($inv['amount']) . '</b><small>went in</small></span><span>' . date('D j M, H:i', $inv['matures'])
        . '<br /><b>' . money_formatter($inv['amount'] + $inv['interest']) . '</b><small>comes out</small></span></div></div>';
    $all = $inv['amount'] + $inv['interest'];
    $end = $inv['matures'];
    $paper = "<section class='paper'><h4>What it is worth, and when</h4>" . worth_chart([['points' => [[$inv['started'], $inv['amount']], [$end, $all], [$end + intdiv($span, 6), $all]], 'name' => money_formatter($all)]],
        ['step' => true, 'low' => $inv['amount'] - $inv['interest'] / 2, 'x' => fn (float|int $at): string => date('j M', (int)$at), 'at' => [$inv['started'], $end], 'mark' => $inv['ready'] ? null : [time(), 'You are here'],
            'say' => 'It stays at ' . money_formatter($inv['amount']) . ' until ' . date('l j F, H:i', $end) . ', and is ' . money_formatter($all) . ' from then on.'])
        . "<p class='note'>Flat, and then all of it at once. A day early is worth the same as the first day.</p></section>";
    if ($inv['ready']) {
        echo play_form('invest.php', 'invest', "<button class='big'>Collect " . money_formatter($inv['amount'] + $inv['interest']) . '</button>', ['do' => 'close']);
    } else {
        echo "<p class='wait'>Ready in " . clock_left($left) . "</p><details class='early'><summary>Take it out early</summary><p>You get your " . money_formatter($inv['amount']) . ' back today and lose the ' . money_formatter($inv['interest']) . '.</p>'
            . play_form('invest.php', 'invest', "<button class='danger'>Give up the interest</button>", ['do' => 'close']) . '</details>';
    }
    echo $paper;
} else {
    $n = min($cash, $max);
    $long = max(array_keys(MCC_INVEST_TERMS));
    $rows = '';
    foreach (MCC_INVEST_TERMS as $days => $rate) {
        $rows .= "<label class='term'><input type='radio' name='days' value='{$days}'" . ($days === 7 ? ' checked' : '') . " /><span class='term-bar' style='--w:" . round($days / $long * 100, 2) . "%'><i><b>{$days} days</b></i></span><span class='term-pay'><b>" . $rate / 10 . '%</b>' . amount_sum('{gain}', $n, ['gain' => $rate])
            . '<small>back ' . date('D j M', time() + $days * 86400) . '</small></span></label>';
    }
    echo "<p class='lede'>Money you cannot spend, lose or be robbed of. The longer you leave it the more each day is worth.</p>" . play_form('invest.php', 'invest',
        amount_field('amount', $n, 'How much', ['Half' => intdiv($n, 2), $cash > $max ? 'The most they take' : 'All of it' => $n]) . "<fieldset class='terms'><legend>For how long</legend>{$rows}</fieldset><button class='big'" . ($cash < MCC_INVEST_MIN ? ' disabled' : '') . '>Lock it away</button>' . invest_ways((int)$userid, $n), ['do' => 'open'], 'invest-form')
        . "<ul class='fine'><li>One investment at a time, from " . money_formatter(MCC_INVEST_MIN) . ' up to ' . money_formatter($max) . ' at level ' . number_format((int)$ir['level']) . '. The ceiling rises ' . money_formatter(MCC_INVEST_MAX_PER_LEVEL) . ' a level.</li><li>You can have it back early. You get what you put in and no interest.</li><li>You have ' . money_formatter($cash) . ' on you. The clerk takes cash.</li></ul>';
}
echo invest_history(invest_past((int)$userid));
$h->endpage();
