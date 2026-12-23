<?php
declare(strict_types=1);
/**
 * The loan shark. A loan is drawn as what it becomes: seven steps up, and somebody at the top of them.
 * The work is in engine/mods/Loan.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['borrow', 'repay', 'sums'], '', $_POST);
    if (!verify_csrf_code($do === 'sums' ? 'loan_sums' : 'loan', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'sums') {
        $r = school_sums($userid);
        $said = is_string($r) ? play_outcome('info', 'He looks at you', e($r)) : play_outcome('win', 'He had counted a day twice', money_formatter($r) . ' comes off what you owe. He says that it was his nephew.');
    } elseif ($do === 'borrow') {
        $n = in_int('amount', 0, $_POST);
        $why = loan_take($userid, $n, (int)$ir['level']);
        $said = $why === null ? play_outcome('info', 'He counts it out', 'He does not write anything down. He says he will remember.', ['money' => $n]) : play_outcome('lose', 'No', e($why));
    } else {
        $paid = loan_repay($userid, in_int('amount', 0, $_POST));
        $said = $paid < 1 ? play_outcome('info', 'Nothing changes hands', 'Nothing was paid: you owe nothing, or you do not have that in your pocket.')
            : play_outcome('win', 'Paid ' . money_formatter($paid), loan_of($userid) === null ? 'That is all of it. He seems almost disappointed.' : 'He puts it in his coat. There is more to come.');
    }
}
$l = loan_of($userid);
$me = my_money((int)$userid);
$rate = loan_rate_permille($userid);
$max = loan_max((int)$ir['level']);
$today = $l === null ? 0 : 1 + intdiv(max(0, time() - $l['taken']), 86400);
$n = $l === null ? $max : $l['principal'];

echo "<h3>Loan Shark</h3>{$said}<p class='lede'>" . ($l === null ? 'Cash now, more back later. He takes ' . $rate / 10 . '% of what you borrow every day, starting with the day you borrow it.'
    : ($l['overdue'] ? 'You are late. His men come once a day until it is paid.' : 'You owe him <b>' . money_formatter($l['owed']) . '</b>. It goes up again in ' . clock_left(86400 - (time() - $l['taken']) % 86400) . '.')) . '</p>';
$form = $l === null
    ? play_form('loanshark.php', 'loan', amount_field('amount', $max, 'Borrow', ['A little' => MCC_LOAN_MIN, 'Half' => intdiv($max, 2), 'All he will lend' => $max]) . '%s' . "<button class='big'>Take his money</button>", ['do' => 'borrow'], 'loan-form')
    : play_form('loanshark.php', 'loan', '%s' . amount_field('amount', min($me['money'], $l['owed']), 'Pay him', ['Half' => intdiv(min($me['money'], $l['owed']), 2), $me['money'] >= $l['owed'] ? 'Clear it' : 'All you have' => min($me['money'], $l['owed'])]) . "<button class='big'" . ($me['money'] < 1 ? ' disabled' : '') . '>Hand it over</button>', ['do' => 'repay'], 'loan-form');
$steps = "<ol class='climb' aria-label='What you owe on each day'>";
$top = 1000 + $rate * MCC_LOAN_TERM_DAYS;
for ($d = 1; $d <= MCC_LOAN_TERM_DAYS; $d++) {
    $owed = $l === null ? amount_sum('{back}', $n, ['gain' => $rate * $d]) : '<b>' . money_formatter(max(0, $n + intdiv($n * $rate * $d, 1000) - $l['repaid'])) . '</b>';
    $steps .= "<li style='--h:" . round((1000 + $rate * $d) / $top * 100, 1) . '%;--b:' . round(1000 / (1000 + $rate * $d) * 100, 1) . "%' class='" . ($d === $today ? 'now' : ($d < $today ? 'gone' : '')) . "'><i></i>{$owed}<small>" . ($d === $today ? 'Today' : "Day {$d}") . '</small></li>';
}
$men = "<svg viewBox='0 0 120 170' aria-hidden='true'><g fill='#08080B'><path d='M8 170V84q0-16 14-20l-2-12h24l-2 12q14 4 14 20v86H42v-46H30v46z'/><path d='M16 50h32l-6-5-2-12H24l-2 12z'/><path d='M62 170V70q0-18 16-22l-2-12h26l-2 12q16 4 16 22v100h-18v-52H82v52z'/><path d='M70 35h38l-7-6-2-13H79l-2 13z'/></g><path d='M24 52h16v9H24zM80 37h18v10H80z' fill='#3A2C24'/><path d='M56 88l10 34' stroke='#A8713F' stroke-width='5' stroke-linecap='round'/><circle cx='89' cy='68' r='3' fill='#C8413A'/></svg>";
$steps .= "<li class='men" . ($l !== null && $l['overdue'] ? ' now' : '') . "'>{$men}<small>" . ($l !== null && $l['overdue'] ? 'Now' : 'After that') . '</small></li></ol>';
echo str_replace('%s', $steps, $form);
if ($l !== null && school_knows((int)$userid, 'figures') && (perks_of((int)$userid)['school:sums'] ?? '') !== (string)$l['taken']) {
    $wait = $l['taken'] + MCC_SCHOOL_SUMS_DAYS * 86400 - time();
    echo play_form('loanshark.php', 'loan_sums', "<button class='ghost' style='margin-top:12px'" . ($wait > 0 ? ' disabled' : '') . '>Check his sums</button><small style=\'display:block;margin-top:8px\'>You can read a page of figures. ' . ($wait > 0 ? 'Come back in ' . time_left($wait) . ', when he has had time to make a mistake.' : 'A day&rsquo;s interest off, once in each loan.') . '</small>', ['do' => 'sums']);
}
$find = max(0, $me['money']) + max(0, $me['bankmoney']);
echo "<div class='shark-low'><section><h4>When his men come</h4><p>After " . MCC_LOAN_TERM_DAYS . ' days they take what you owe from your pocket, then from your <a href=\'bank.php\'>bank account</a>. If that does not cover it, you spend ' . MCC_LOAN_HOSPITAL . ' minutes in hospital and they are back the next day.</p><p>If they came now they would find <b>' . money_formatter($find) . '</b>'
    . ($l === null ? '.' : ($find >= $l['owed'] ? ', which covers it.' : ', which is ' . money_formatter($l['owed'] - $find) . ' short.')) . '</p></section><section><h4>' . ($l === null ? 'Before you ask' : 'Where it stands') . "</h4><ul class='slip'>"
    . ($l === null ? '<li><span>He lends you</span><b>' . money_formatter(MCC_LOAN_MIN) . ' to ' . money_formatter($max) . '</b></li><li><span>Paid back the same day</span><b>costs ' . $rate / 10 . '%</b></li><li><span>Paid back on day ' . MCC_LOAN_TERM_DAYS . '</span><b>costs ' . $rate * MCC_LOAN_TERM_DAYS / 10 . '%</b></li><li><span>In your pocket</span><b>' . money_formatter($me['money']) . '</b></li>'
        : '<li><span>Borrowed</span><b>' . money_formatter($l['principal']) . '</b></li><li><span>Interest so far</span><b class=\'amt-out\'>+' . money_formatter($l['interest']) . '</b></li><li><span>Paid back</span><b class=\'amt-in\'>&minus;' . money_formatter($l['repaid']) . '</b></li><li><span>Due</span><b>' . ($l['overdue'] ? 'Overdue' : 'in ' . time_left($l['due'] - time())) . '</b></li>') . '</ul></section></div>';
$h->endpage();
