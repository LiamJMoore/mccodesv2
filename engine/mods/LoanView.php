<?php
declare(strict_types=1);

/**
 * LMCodes: what the loan shark's page shows (loanshark.php): the steps up, the line a share is paid along, and talking to him.
 * The rules are in Loan.php.
 */

/** The days that matter, drawn to scale: up to the day it is due, or the days round today once it is late. HTML. */
function loan_steps(?array $l, int $rate, int $n, int $today): string
{
    $due = $l === null ? MCC_LOAN_TERM_DAYS : max(1, intdiv($l['due'] - $l['taken'], 86400));
    $late = $l !== null && $l['overdue'];
    $from = $late ? max(1, min($today - 3, MCC_LOAN_GROWS - MCC_LOAN_TERM_DAYS + 1)) : max(1, $due - MCC_LOAN_TERM_DAYS + 1);
    $last = $from + MCC_LOAN_TERM_DAYS - 1;
    $part = fn (int $d): int => 1000 + $rate * min($d, MCC_LOAN_GROWS);
    $out = "<ol class='climb' aria-label='What you owe on each day'>";
    for ($d = $from; $d <= $last; $d++) {
        $now = $d === $today || ($d === $last && $today > $last);
        $owed = $l === null ? amount_sum('{back}', $n, ['gain' => $rate * $d]) : '<b>' . money_formatter(max(0, $n + intdiv($n * $rate * min($d, MCC_LOAN_GROWS), 1000) + $l['extra'] - $l['off'] - $l['repaid'])) . '</b>';
        $out .= "<li style='--h:" . round($part($d) / $part($last) * 100, 1) . '%;--b:' . round(100000 / $part($d), 1) . "%' class='" . ($now ? 'now' : ($d < $today ? 'gone' : '')) . "'><i></i>{$owed}<small>" . ($now ? 'Today' : "Day {$d}") . '</small></li>';
    }
    $men = "<svg viewBox='0 0 120 170' aria-hidden='true'><g fill='#08080B'><path d='M8 170V84q0-16 14-20l-2-12h24l-2 12q14 4 14 20v86H42v-46H30v46z'/><path d='M16 50h32l-6-5-2-12H24l-2 12z'/><path d='M62 170V70q0-18 16-22l-2-12h26l-2 12q16 4 16 22v100h-18v-52H82v52z'/><path d='M70 35h38l-7-6-2-13H79l-2 13z'/></g><path d='M24 52h16v9H24zM80 37h18v10H80z' fill='#3A2C24'/><path d='M56 88l10 34' stroke='#A8713F' stroke-width='5' stroke-linecap='round'/><circle cx='89' cy='68' r='3' fill='#C8413A'/></svg>";
    return $out . "<li class='men" . ($late ? ' now' : '') . "'>{$men}<small>" . ($late ? 'Now' : 'After that') . '</small></li></ol>';
}

/** Once he has a share: how far along it is, and the boy who calls for it. HTML. */
function loan_line(array $l): string
{
    $all = $l['repaid'] + $l['owed'];
    $pc = $all > 0 ? round($l['repaid'] / $all * 100, 1) : 0;
    $boy = "<svg viewBox='0 0 96 150' aria-hidden='true'><g fill='#08080B'><path d='M22 150V82q0-15 14-18l-1-10h22l-1 10q14 3 14 18v68H56v-40H38v40z'/><path d='M26 38q2-16 20-16t20 14l12 3-1 5H27z'/></g><path d='M33 42h27v9q0 8-13 8t-14-8z' fill='#4A382D'/><path d='M50 84l26-7 5 21-26 7z' fill='#B9A36C'/><path d='M55 90l16-4M56 96l16-4' stroke='#5A4B2A' stroke-width='2'/></svg>";
    return "<div class='owing'><p><b>" . money_formatter($l['owed']) . "</b> to go</p><div class='owing-bar' style='--v:{$pc}%'><i></i></div><p class='owing-of'>He has had " . money_formatter($l['repaid']) . ' of ' . money_formatter($all) . ". It does not grow any more.</p>{$boy}</div>";
}

/** Talking to him: what he would settle for, and what he wants done. HTML, or '' before it is time. */
function loan_talk(int $userid, array $l, array $all): string
{
    if (!loan_talks($l)) {
        return '';
    }
    $token = request_csrf_code('loan_talk');
    $form = fn (string $do, string $words, array $more = [], string $class = ''): string => play_form("loanshark.php?to={$do}#talk", 'loan_talk', "<button" . ($class !== '' ? " class='{$class}'" : '') . ">{$words}</button>", ['do' => $do] + $more, '', $token);
    $rows = '';
    if ($l['share'] === 0) {
        $price = intdiv($l['principal'] * MCC_LOAN_WEEK, 100);
        $rows .= $l['week'] > 0
            ? "<li class='had'><div><h5>Another week</h5><p>You have had it. He does not give two.</p></div></li>"
            : "<li><div><h5>Another week</h5><p>&ldquo;Seven days. I will tell my men to have a rest.&rdquo; The daily interest goes on.</p></div><p class='costs'><b>+" . money_formatter($price) . '</b><small>You would owe ' . money_formatter($l['owed'] + $price) . ', due ' . date('j F', max(time(), $l['due']) + 7 * 86400) . '</small></p>' . $form('week', 'Ask for a week') . '</li>';
        $price = intdiv($l['principal'] * MCC_LOAN_SHARE, 100);
        $rows .= "<li><div><h5>A share of what you make</h5><p>&ldquo;You work, I eat.&rdquo; The interest stops today and nobody comes to hurt you again. " . MCC_LOAN_CUT . '% of what you make at work goes to him until it is paid, and on a day you are about he has at least ' . money_formatter(loan_least($l)) . ', if you have it.</p></div><p class=\'costs\'><b>+' . money_formatter($price) . '</b><small>' . money_formatter($l['owed'] + $price) . ' in all, and it never grows</small></p>' . $form('share', 'Shake on it') . '</li>';
    }
    $ask = MCC_LOAN_ASKS[$l['favour']] ?? null;
    $worth = loan_favour_worth($l);
    if ($ask !== null) {
        $did = min($ask[0], max(0, ($all[$l['favour']] ?? 0) - $l['fav_base']));
        $rows .= "<li><div><h5>His favour: {$ask[1]}</h5><p>&ldquo;{$ask[2]}&rdquo;</p><div class='did' style='--v:" . round($did / $ask[0] * 100) . "%'><i></i><span>{$did} of {$ask[0]}</span></div></div><p class='costs less'><b>&minus;" . money_formatter($worth) . '</b><small>off what you owe</small></p>'
            . ($did >= $ask[0] ? $form('done', 'Tell him it is done') : $form('drop', 'Tell him you cannot', [], 'ghost')) . '</li>';
    } elseif ($l['fav_done'] >= MCC_LOAN_FAVOURS || $worth < 1) {
        $rows .= "<li class='had'><div><h5>A favour</h5><p>He has no more to ask. The rest is money.</p></div></li>";
    } elseif ($l['fav_last'] > time() - MCC_LOAN_FAVOUR_REST) {
        $rows .= "<li class='had'><div><h5>A favour</h5><p>One a day. He will have thought of something in " . clock_left($l['fav_last'] + MCC_LOAN_FAVOUR_REST - time()) . '.</p></div></li>';
    } else {
        $n = 0;
        $rows .= "<li class='favours'><div><h5>A favour</h5><p>Do one of these and it comes off the debt. It pays you what it always pays, and he sends nobody for a day.</p></div><p class='costs less'><b>&minus;" . money_formatter($worth) . '</b><small>' . (MCC_LOAN_FAVOURS - $l['fav_done']) . ' left, one a day</small></p><ul>';
        foreach (loan_favours($userid, $l) as $what) {
            $rows .= '<li><p>&ldquo;' . MCC_LOAN_ASKS[$what][2] . '&rdquo;</p>' . $form('favour', ucfirst(MCC_LOAN_ASKS[$what][1]), ['what' => $what], 'ghost') . '</li>';
        }
        $rows .= '</ul></li>';
    }
    return "<section class='talk' id='talk'><h4>" . ($l['share'] > 0 ? 'What else he would take' : 'Talk to him') . '</h4>' . ($l['share'] > 0 ? '' : '<p>He would sooner have his money slowly than not at all.</p>') . "<ul>{$rows}</ul></section>";
}
