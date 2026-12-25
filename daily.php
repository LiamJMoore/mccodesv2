<?php
declare(strict_types=1);
/**
 * LMCodes: the daily reward. Seven pigeonholes behind a hotel desk, one envelope a day, and the run of days chalked on the wall.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$level = (int)$ir['level'];
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_code('daily_claim', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $paid = daily_claim($userid, $level);
        if ($paid === null) {
            $said = play_outcome('info', 'Already collected', 'You have already claimed today&#39;s reward. Come back tomorrow.');
        } else {
            $spare = isset($paid['spare']) ? daily_spare_line($paid['spare']) : '';
            if ($spare !== '') {                            // the reward itself is on the page and in the statement; a spare day used or earned is worth keeping
                event_add($userid, "You claimed your day {$paid['day']} daily reward. {$spare}");
            }
            $said = play_outcome($paid['crystals'] ? 'jackpot' : 'win', "Day {$paid['day']} claimed", isset($paid['thin']) ? trim('Somebody at your address has had an envelope today, and this is what was left. ' . $spare) : ($spare !== '' ? $spare : ($paid['crystals'] ? 'A heavier envelope than usual.' : 'The clerk did not see who left it.')), ['money' => $paid['money'], 'crystals' => $paid['crystals']]);
        }
    }
}
$st = daily_status($userid, $level);
$more = (int)(MCC_MERITS['daily']['step'] * (merit_levels($userid)['daily'] ?? 0));                 // percent, from merits
$pays = fn (int $day): array => ['money' => ($r = daily_reward($day, $level))['money'] + intdiv($r['money'] * $more, 100), 'crystals' => $r['crystals']];
$words = fn (array $r): string => money_formatter($r['money']) . ($r['crystals'] ? " and {$r['crystals']} gold" : '');
$at = $st['claimed'] ? $st['streak'] : $st['next'];
$first = $at - ($at - 1) % 7;
$today = $pays($at);
$thin = !$st['claimed'] && daily_thin($userid, $level);          // somebody of the same hand was here first: what is left, and why, before they press
$today = $thin ? ['money' => intdiv($today['money'], MCC_DAILY_THIN), 'crystals' => 0] : $today;

echo "<h3>Daily reward</h3><p class='lede'>Somebody leaves an envelope for you at the desk every day. Come every day and it gets fatter.</p>{$said}<div class='desk'><ol class='holes' aria-label='This week'>";
for ($d = $first; $d < $first + 7; $d++) {
    $r = $thin && $d === $at ? $today : $pays($d);
    $state = $d <= $st['streak'] ? 'taken' : ($d === $at ? 'now' : 'later');
    echo "<li class='hole {$state}" . ($r['crystals'] ? ' rich' : '') . "'" . ($d === $at ? " aria-current='date'" : '') . "><b class='plate'><span class='vh'>Day </span>{$d}</b>"
        . "<svg viewBox='0 0 80 56' aria-hidden='true'>" . match ($state) {
            'taken' => "<path d='M6 26l34 -18l34 18v26H6z' fill='#8F8266'/><path d='M12 26l28 -14l28 14v10H12z' fill='#17130C'/><path d='M6 26l34 18l34 -18v26H6z' fill='#B5A682'/><path d='M6 52l26 -13M74 52l-26 -13' stroke='#8F8266' stroke-width='1.5'/>",
            default => "<path d='M6 8h68v44H6z' fill='" . ($state === 'now' ? '#E9DDBF' : '#6E634B') . "'/><path d='M6 8l34 26l34 -26' fill='none' stroke='" . ($state === 'now' ? '#A8976C' : '#4A422F') . "' stroke-width='2'/>"
                . ($state === 'now' ? "<circle cx='40' cy='32' r='9' fill='#A3322C'/><circle cx='40' cy='32' r='5.5' fill='none' stroke='#6E1F24' stroke-width='1.5'/>" : '') . ($r['crystals'] ? "<path d='M58 38l4 -4l4 4l-4 7z' fill='" . ($state === 'now' ? '#23486B' : '#A9C3D6') . "'/>" : ''),
        } . "</svg><span class='pay'>" . ($state === 'taken' ? 'Taken' : '$' . number_format($r['money'])) . '</span>' . ($r['crystals'] && $state !== 'taken' ? "<small>{$r['crystals']} gold</small>" : '') . '</li>';
}
echo "</ol><div class='counter'>";
if ($st['claimed']) {
    echo '<div><h4>Claimed for today</h4><p>Tomorrow is day ' . ($st['streak'] + 1) . ': ' . $words($pays($st['streak'] + 1)) . ". The next envelope arrives in <time data-left='" . ((int)strtotime('tomorrow') - time()) . "' data-reload>" . gmdate('G:i:s', (int)strtotime('tomorrow') - time()) . '</time>.</p></div>';
} else {
    echo '<div>' . ($st['missed'] > 0 ? "<p class='saved'>" . ui_icon('check', 16) . ' You missed ' . daily_missed($st['missed']) . '. ' . ($st['missed'] === 1 ? 'A spare day has' : 'Your spare days have') . ' stood in for you, so the run goes on.</p>' : '') . "<p class='day'>Today is <b>day {$st['next']}</b></p><p class='sum'>" . money_formatter($today['money']) . ($today['crystals'] ? "<span>+ {$today['crystals']} gold</span>" : '') . '</p>' . ($thin ? "<p>Somebody at your address has had an envelope today, and this is what is left. If you are two people, <a href='tickets.php'>tell staff</a>: they can write you down as a household.</p>" : '') . '</div>'
        . play_form('daily.php', 'daily_claim', "<button class='big'>Take the envelope</button>");
}
echo '</div></div>';

// the run, chalked up in fives: thirty days is the big one
$run = $st['streak'] === 0 ? 0 : ($st['streak'] - 1) % 30 + 1;
$next30 = $st['streak'] - $run + 30;
echo "<section class='chalk'><div><h4>" . ($st['streak'] === 0 ? 'No days in a row yet' : ($st['streak'] === 1 ? 'One day in a row' : $st['streak'] . ' days in a row')) . "</h4><p>Day {$next30} adds a month&#39;s bonus on top: " . $words($pays($next30)) . ' in all' . ($st['spares'] < MCC_DAILY_SPARES ? ', and a spare day' : '') . ". Miss a day and " . ($st['spares'] > 0 ? 'a spare one stands in for it.' : 'the wall is wiped clean.') . "</p></div>
<svg viewBox='0 0 372 60' role='img' aria-label='{$run} of 30 days'>";
$tally = '';
$faint = '';
for ($i = 0; $i < 30; $i++) {
    $g = intdiv($i, 5) * 62 + 6;
    $wob = [0, 2, -1, 1][$i % 4];
    $mark = $i % 5 === 4 ? "M" . ($g - 3) . " 44L" . ($g + 45) . ' 14' : 'M' . ($g + $i % 5 * 13 + 2 + $wob) . ' ' . (8 + abs($wob)) . 'l' . -$wob . ' 42';
    $i < $run ? $tally .= $mark : $faint .= $mark;
}
// the spare days, as envelopes with no number on them, on the two pegs beside the door
$pegs = "<section class='pegs'><svg viewBox='0 0 188 84' role='img' aria-label='{$st['spares']} of " . MCC_DAILY_SPARES . " spare days in hand'><path d='M4 10h180v13H4z' fill='#5B4023'/><path d='M4 20h180v3H4z' fill='#3A2A1A'/>";
for ($i = 0; $i < MCC_DAILY_SPARES; $i++) {
    $x = 14 + $i * 88;
    $pegs .= $i < $st['spares']
        ? "<g transform='rotate(" . ($i % 2 ? 3 : -4) . ' ' . ($x + 36) . " 16)'><path d='M{$x} 32h72v44h-72z' fill='#E9DDBF'/><path d='M{$x} 32l36 25l36 -25' fill='none' stroke='#A8976C' stroke-width='2'/><path d='M" . ($x + 36) . " 16l-9 16h18z' fill='none' stroke='#C9B98F' stroke-width='1.6'/><circle cx='" . ($x + 36) . "' cy='56' r='8' fill='#2F6B4F'/></g>"
        : "<path d='M{$x} 32h72v44h-72z' fill='none' stroke='#6B6253' stroke-width='1.6' stroke-dasharray='5 5'/>";
    $pegs .= "<circle cx='" . ($x + 36) . "' cy='16' r='4.5' fill='#C9A24B'/>";
}
$pegs .= '</svg><div><h4>' . ['No spare days in hand', 'One spare day in hand', 'Two spare days in hand'][$st['spares']] . '</h4><p>Every ' . MCC_DAILY_SPARE_EVERY . ' days in a row earn one, and two pegs is all there are. Miss a day and one is used by itself: that day pays nothing, and your run goes on. Miss more days than you have spares and the run starts over, but the spares stay on the pegs. They cannot be bought. '
    . ($st['spares'] >= MCC_DAILY_SPARES ? 'You have all you can hold.' : "Day {$next30} earns the next.") . '</p></div></section>';
echo "<path d='{$faint}' class='faint'/><path d='{$tally}'/></svg></section>
{$pegs}
<dl class='facts'><div><dt>Longest streak</dt><dd>{$st['best']}</dd></div><div><dt>Envelopes collected</dt><dd>" . number_format($st['claims']) . '</dd></div>'
    . ($more ? "<div><dt>Extra, from <a href='merits.php'>merits</a></dt><dd>+{$more}%</dd></div>" : '') . '</dl>';
$h->endpage();
