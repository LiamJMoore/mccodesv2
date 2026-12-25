<?php
declare(strict_types=1);
/**
 * The loan shark. A loan is drawn as what it becomes: seven steps up, and somebody at the top of them.
 * Whoever cannot pay can talk to him. The work is in engine/mods/Loan.php, what is shown in LoanView.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['borrow', 'repay', 'sums', 'week', 'share', 'favour', 'done', 'drop'], '', $_POST);
    if (!verify_csrf_code(['sums' => 'loan_sums', 'borrow' => 'loan', 'repay' => 'loan'][$do] ?? 'loan_talk', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'sums') {
        $r = school_sums($userid);
        $said = is_string($r) ? play_outcome('info', 'He looks at you', e($r)) : play_outcome('win', 'He had counted a day twice', money_formatter($r) . ' comes off what you owe. He says that it was his nephew.');
    } elseif ($do === 'borrow') {
        $n = in_int('amount', 0, $_POST);
        $why = loan_take($userid, $n, (int)$ir['level']);
        $said = $why === null ? play_outcome('info', 'He counts it out', 'He does not write anything down. He says he will remember.', ['money' => $n]) : play_outcome('lose', 'No', e($why));
    } elseif ($do === 'week') {
        $why = loan_week($userid);
        $said = $why === null ? play_outcome('info', 'One more week', 'He looks at the calendar, and then at you, for about the same length of time. Nobody comes until it is up.') : play_outcome('lose', 'No', $why);
    } elseif ($do === 'share') {
        $why = loan_share($userid);
        $said = $why === null ? play_outcome('info', 'You shake on it', 'His hand is dry and he takes his time. The interest has stopped, and his men have been told your name is off their list.') : play_outcome('lose', 'No', $why);
    } elseif ($do === 'favour') {
        $what = in_choice('what', array_keys(MCC_LOAN_ASKS), '', $_POST);
        $why = loan_favour_take($userid, $what);
        $said = $why === null ? play_outcome('info', 'You will do it, then', 'What he wants is ' . MCC_LOAN_ASKS[$what][1] . '. What you did before now does not count. Come back and tell him when it is done.') : play_outcome('lose', 'No', $why);
    } elseif ($do === 'done') {
        $why = loan_favour_done($userid, $off);
        $said = $why === null ? play_outcome('win', 'He had heard already', money_formatter($off) . ' comes off what you owe. He does not say thank you, but he stops looking at your knees.') : play_outcome('lose', 'Not yet', $why);
    } elseif ($do === 'drop') {
        $why = loan_favour_drop($userid);
        $said = $why === null ? play_outcome('info', 'He shrugs', 'He will have thought of something else tomorrow. What you owe is what you owe.') : play_outcome('lose', 'No', $why);
    } else {
        $paid = loan_repay($userid, in_int('amount', 0, $_POST));
        $said = $paid < 1 ? play_outcome('info', 'Nothing changes hands', 'Nothing was paid: you owe nothing, or you do not have that in your pocket.')
            : play_outcome('win', 'Paid ' . money_formatter($paid), loan_of($userid) === null ? 'That is all of it. He seems almost disappointed.' : 'He puts it in his coat. There is more to come.');
    }
}
$l = loan_of($userid);
if ($l !== null && $l['owed'] === 0) {
    loan_repay($userid, 0);                // all of it is paid, now that his interest has an end: the book is closed
    $l = null;
    $said .= play_outcome('win', 'You owe him nothing', 'He does not add interest for ever, and by that reckoning you have paid him all of it.');
}
$me = my_money((int)$userid);
$rate = loan_rate_permille($userid);
$max = loan_max((int)$ir['level']);
$today = $l === null ? 0 : 1 + intdiv(max(0, time() - $l['taken']), 86400);
$n = $l === null ? $max : $l['principal'];
$least = $l === null ? 0 : loan_least($l);
$talk = $l === null ? '' : loan_talk((int)$userid, $l, $l['favour'] !== '' ? progress_all((int)$userid) : []);

echo "<h3>Loan Shark</h3>{$said}<p class='lede'>" . match (true) {
    $l === null => 'Cash now, more back later. He takes ' . $rate / 10 . '% of what you borrow every day, starting with the day you borrow it.',
    $l['share'] > 0 => 'He has ' . MCC_LOAN_CUT . '% of what you make at work, and you have his word that nobody comes for you.',
    $l['overdue'] => 'You are late, and owe him <b>' . money_formatter($l['owed']) . '</b>. His men come once a day until it is paid, or until you have talked to him.',
    $today >= MCC_LOAN_GROWS => 'You owe him <b>' . money_formatter($l['owed']) . '</b>. It has stopped growing.',
    default => 'You owe him <b>' . money_formatter($l['owed']) . '</b>. It goes up again in ' . clock_left(86400 - (time() - $l['taken']) % 86400) . '.',
} . '</p>';
$bar = $l === null ? loan_bar($ir) ?? loan_roof((int)$userid, accounts_others((int)$userid)) : null;
$known = $bar !== null && $bar !== loan_bar($ir) ? "<p class='quiet'>If the people at your address really are other people, <a href='tickets.php'>tell staff</a>. They can write you down as a household.</p>" : '';
$form = $l === null
    ? ($bar !== null ? "<p class='quiet'>" . e($bar) . '</p>' . $known : play_form('loanshark.php', 'loan', amount_field('amount', $max, 'Borrow', ['A little' => MCC_LOAN_MIN, 'Half' => intdiv($max, 2), 'All he will lend' => $max]) . loan_steps(null, $rate, $n, 0) . "<button class='big'>Take his money</button>", ['do' => 'borrow'], 'loan-form'))
    : play_form('loanshark.php', 'loan', ($l['share'] > 0 ? loan_line($l) : loan_steps($l, $rate, $n, $today)) . amount_field('amount', min($me['money'], $l['owed']), 'Pay him', ['Half' => intdiv(min($me['money'], $l['owed']), 2), $me['money'] >= $l['owed'] ? 'Clear it' : 'All you have' => min($me['money'], $l['owed'])]) . "<button class='big'" . ($me['money'] < 1 ? ' disabled' : '') . '>Hand it over</button>', ['do' => 'repay'], 'loan-form');
echo $l !== null && $l['overdue'] && $l['share'] === 0 ? $talk . $form : $form . $talk;
if ($l !== null && school_knows((int)$userid, 'figures') && (perks_of((int)$userid)['school:sums'] ?? '') !== (string)$l['taken']) {
    $wait = $l['taken'] + MCC_SCHOOL_SUMS_DAYS * 86400 - time();
    echo play_form('loanshark.php', 'loan_sums', "<button class='ghost' style='margin-top:12px'" . ($wait > 0 ? ' disabled' : '') . '>Check his sums</button><small style=\'display:block;margin-top:8px\'>You can read a page of figures. ' . ($wait > 0 ? 'Come back in ' . time_left($wait) . ', when he has had time to make a mistake.' : 'A day&rsquo;s interest off, once in each loan.') . '</small>', ['do' => 'sums']);
}
$find = max(0, $me['money']) + max(0, $me['bankmoney']);
echo "<div class='shark-low'><section>" . ($l !== null && $l['share'] > 0
    ? '<h4>When the boy comes</h4><p>He calls once on a day you are about. If you have made less than it takes to give him ' . money_formatter($least) . ', he has the rest from your pocket, and then from your <a href=\'bank.php\'>bank account</a>. If there is nothing there he writes that down and goes away.</p><p>Since he was last here you have paid <b>' . money_formatter($l['since']) . '</b>' . ($l['since'] >= $least ? ', so he will not ask for more.' : '.') . '</p>'
    : '<h4>When his men come</h4><p>' . ($l !== null && $l['week'] > 0 ? ($l['overdue'] ? 'Your week is up, so' : 'When your week is up') : ($l !== null && $l['overdue'] ? 'Once a day' : 'After ' . MCC_LOAN_TERM_DAYS . ' days')) . ' they take what you owe from your pocket, then from your <a href=\'bank.php\'>bank account</a>. If that does not cover it, you spend ' . MCC_LOAN_HOSPITAL . ' minutes in hospital and they are back the next day.</p><p>If they came now they would find <b>' . money_formatter($find) . '</b>'
        . ($l === null ? '.' : ($find >= $l['owed'] ? ', which covers it.' : ', which is ' . money_formatter($l['owed'] - $find) . ' short.')) . '</p>'
        . ($talk === '' ? '<p>If you cannot pay, talk to him' . ($l === null ? '' : ' from ' . date('l', $l['due'] - MCC_LOAN_TALK)) . ', two days before it is due: another week, or a share of what you make. After ' . MCC_LOAN_GROWS . ' days he adds no more.</p>' : ''))
    . '</section><section><h4>' . ($l === null ? 'Before you ask' : 'Where it stands') . "</h4><ul class='slip'>"
    . ($l === null ? '<li><span>He lends you</span><b>' . money_formatter(MCC_LOAN_MIN) . ' to ' . money_formatter($max) . '</b></li><li><span>Paid back the same day</span><b>costs ' . $rate / 10 . '%</b></li><li><span>Paid back on day ' . MCC_LOAN_TERM_DAYS . '</span><b>costs ' . $rate * MCC_LOAN_TERM_DAYS / 10 . '%</b></li><li><span>The most he ever adds by the day</span><b>' . $rate * MCC_LOAN_GROWS / 10 . '%</b></li><li><span>In your pocket</span><b>' . money_formatter($me['money']) . '</b></li>'
        : '<li><span>Borrowed</span><b>' . money_formatter($l['principal']) . '</b></li><li><span>Interest' . ($l['stops'] > 0 || $today >= MCC_LOAN_GROWS ? ', which has stopped' : ' so far') . '</span><b class=\'amt-out\'>+' . money_formatter($l['interest']) . '</b></li>'
            . ($l['extra'] > 0 ? '<li><span>' . ($l['share'] > 0 ? ($l['week'] > 0 ? 'For the week, and for the share' : 'For taking a share') : 'For the extra week') . '</span><b class=\'amt-out\'>+' . money_formatter($l['extra']) . '</b></li>' : '')
            . ($l['off'] > 0 ? '<li><span>Favours</span><b class=\'amt-in\'>&minus;' . money_formatter($l['off']) . '</b></li>' : '')
            . '<li><span>Paid back</span><b class=\'amt-in\'>&minus;' . money_formatter($l['repaid']) . '</b></li><li><span>' . ($l['share'] > 0 ? 'Agreed on' : 'Due') . '</span><b>' . ($l['share'] > 0 ? date('j F', $l['share']) : ($l['overdue'] ? 'Overdue' : 'in ' . time_left($l['due'] - time()))) . '</b></li>') . '</ul></section></div>';
$h->endpage();
