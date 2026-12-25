<?php
declare(strict_types=1);
/**
 * LMCodes: the season pass, as a tram line. Thirty stops, and your face on the way along it.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
const SEASON_STOPS_A_ROW = 5;
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['claim', 'buy'], '', $_POST);
    if (!verify_csrf_code($do === 'claim' && ($_GET['of'] ?? '') === 'last' ? 'season_last' : 'season_' . $do, in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'claim') {
        $which = in_str('season', 7, season_id(), $_POST);                   // the month the page was showing, whatever the clock has done since
        $got = season_claim_all($userid, $which);
        $said = $got['tiers'] > 0
            ? play_outcome($got['crystals'] ? 'jackpot' : 'win', "Collected {$got['tiers']} reward" . ($got['tiers'] === 1 ? '' : 's'), $which === season_id() ? '' : 'From ' . season_month($which) . ', which kept them for you.', ['money' => $got['money'], 'crystals' => $got['crystals']])
            : (season_payable($which) ? play_outcome('info', 'Nothing to collect', 'Ride on to the next stop.') : play_outcome('info', 'Too late for those', 'The office keeps a month&#39;s rewards for a week, and that week is over.'));
    } elseif ($do === 'buy') {
        $why = season_buy($userid, in_str('season', 7, season_id(), $_POST));
        $said = $why === null ? play_outcome('jackpot', 'Premium unlocked', 'The lower deck is yours, back to the first stop.', ['crystals' => -MCC_SEASON_PREMIUM_PRICE]) : play_outcome('info', 'Not bought', e($why));
    }
}
$st = season_status($userid);
$left = season_left();
$late = $st['late'];
$waiting = season_waiting($userid, ['late' => null] + $st);
$badges = season_badges($userid);
$end = $st['tier'] >= MCC_SEASON_TIERS;
$lost = '';
if ($late !== null) {                                                      // last month's, in the lost property office
    $n = season_waiting($userid, $late);
    $until = (int)strtotime($st['season'] . '-01') + MCC_SEASON_LATE - season_now();
    $lost = "<section class='lost'>" . season_badge_svg($late['season'], 64, $late['tier'] >= MCC_SEASON_TIERS) . '<div><h4>' . season_name($late['season']) . ' still owes you ' . ($n === 1 ? 'a reward' : "{$n} rewards") . '</h4><p>You got to stop ' . $late['tier'] . ' in ' . season_month($late['season']) . '. The office keeps what you did not collect for another <time data-left="' . $until . '" data-reload>' . intdiv($until, 86400) . 'd ' . intdiv($until % 86400, 3600) . 'h</time>, and then it is gone.</p></div>'
        . play_form('season.php?of=last', 'season_last', '<button>Collect from ' . date('F', (int)strtotime($late['season'] . '-01')) . '</button>', ['do' => 'claim', 'season' => $late['season']]) . '</section>';
}
echo "<header class='sea-top'><div><h3>" . season_name($st['season']) . "</h3><p class='lede'>The season pass for " . season_month($st['season']) . '. Whatever you do in this city moves you along the line, and each stop pays by your level. A new line opens on the 1st; what you have reached on this one is kept for you a week longer.</p></div>'
    . ($waiting > 0 ? play_form('season.php', 'season_claim', "<button class='big'>Collect {$waiting} reward" . ($waiting === 1 ? '' : 's') . '</button>', ['do' => 'claim', 'season' => $st['season']]) : '') . "</header>{$said}" . $lost . "
<dl class='facts'><div><dt>Stop</dt><dd>{$st['tier']} of " . MCC_SEASON_TIERS . '</dd></div><div><dt>' . ($end ? 'Points' : 'Points to the next') . '</dt><dd>' . number_format($end ? $st['xp'] : MCC_SEASON_POINTS_PER_TIER - $st['into']) . "</dd></div>
<div><dt>Season ends in</dt><dd>" . intdiv($left, 86400) . 'd ' . intdiv($left % 86400, 3600) . 'h</dd></div></dl>';

$slip = function (string $track, int $t, array $r) use ($st): string {
    $locked = $track === 'premium' && !$st['premium'];
    $state = in_array($t, $st['claimed'][$track], true) ? 'had' : ($locked ? 'shut' : ($t <= $st['tier'] ? 'ready' : 'far'));
    return "<span class='slip {$track} {$state}'><span class='vh'>" . ($track === 'free' ? 'Free: ' : 'Premium: ') . '</span><u>$' . number_format($r['money']) . '</u>' . ($r['crystals'] ? "<i>+{$r['crystals']}" . ui_icon('gold', 11) . "<span class='vh'> gold</span></i>" : '')
        . "<span class='vh'>" . ['had' => ', collected', 'shut' => ', needs premium', 'ready' => ', ready to collect', 'far' => ''][$state] . '</span>' . ($state === 'had' ? ui_icon('check', 13) : '') . '</span>';
};
echo "<div class='line' style='--in:" . ($end ? 0 : round($st['into'] / MCC_SEASON_POINTS_PER_TIER, 3)) . "'><ol>";
for ($t = 1; $t <= MCC_SEASON_TIERS; $t++) {
    $row = intdiv($t - 1, SEASON_STOPS_A_ROW);
    $col = ($t - 1) % SEASON_STOPS_A_ROW;
    $back = $row % 2 === 1;
    $r = season_reward($t, (int)$ir['level']);
    $class = 'stop-' . ($t < $st['tier'] ? 'past' : ($t === $st['tier'] ? 'here' : 'ahead')) . ($back ? ' back' : '') . ($t === MCC_SEASON_TIERS ? ' last' : ($col === SEASON_STOPS_A_ROW - 1 ? ' turn' : '')) . ($t === 1 ? ' first' : '') . ($t % 5 === 0 ? ' big' : '');
    echo "<li class='{$class}' style='grid-area:" . ($row + 1) . '/' . ($back ? SEASON_STOPS_A_ROW - $col : $col + 1) . "'" . ($t === $st['tier'] ? " aria-current='step'" : '') . '>' . $slip('free', $t, $r['free']) . "<b class='halt'>{$t}</b>" . $slip('premium', $t, $r['premium'])
        . ($t === max(1, $st['tier']) && !$end ? "<span class='rider" . ($st['tier'] === 0 ? ' off' : '') . "'>" . art_face_img($userid, 34) . '</span>' : '') . '</li>';
}
echo "</ol></div><p class='key'><span><i class='k-free'></i>Above the line: free, for everyone</span><span><i class='k-prem'></i>Below it: premium</span></p>";

if (!$st['premium']) {
    $sum = function (int $to) use ($ir): array {
        $r = array_map(fn (int $t): array => season_reward($t, (int)$ir['level'])['premium'], $to > 0 ? range(1, $to) : []);
        return [array_sum(array_column($r, 'money')), array_sum(array_column($r, 'crystals'))];
    };
    [$all, $now] = [$sum(MCC_SEASON_TIERS), $sum($st['tier'])];
    echo "<section class='ticket'><div><h4>Premium pass</h4><p>All " . MCC_SEASON_TIERS . ' premium stops pay ' . money_formatter($all[0]) . " and {$all[1]} gold between them, back to the first however late you buy. "
        . ($st['tier'] > 0 ? 'Today that is ' . money_formatter($now[0]) . " and {$now[1]} gold straight away. " : '') . "It lasts until the end of the month.</p></div><div class='stub'>"
        . play_form('season.php', 'season_buy', '<button' . ((int)$ir['crystals'] < MCC_SEASON_PREMIUM_PRICE ? ' disabled' : '') . '>Unlock premium for ' . MCC_SEASON_PREMIUM_PRICE . ' gold</button>', ['do' => 'buy', 'season' => $st['season']]) . '<small>You have ' . number_format((int)$ir['crystals']) . '</small></div></section>';
}
// ---- the badges: every line ridden to the end, and the place for this one
$here = array_search($st['season'], array_column($badges, 'season'), true);
echo "<section class='badges'><h4>" . ($badges === [] ? 'A badge for the last stop' : (count($badges) === 1 ? 'One line, ridden to the end' : count($badges) . ' lines, ridden to the end')) . '</h4><p>Reach stop ' . MCC_SEASON_TIERS . ' and the badge for that month is yours for good, with its date on it. Nobody can have it after the month is out. It does nothing but say so.</p><ul>';
if ($here === false) {
    echo '<li class="todo">' . season_badge_svg($st['season'], 84, false) . '<b>' . season_name($st['season']) . '</b><small>' . (MCC_SEASON_TIERS - $st['tier'] === 1 ? 'One stop' : (MCC_SEASON_TIERS - $st['tier']) . ' stops') . ' to go</small></li>';
}
foreach ($badges as $b) {
    echo '<li>' . season_badge_svg($b['season'], 84) . '<b>' . season_name($b['season']) . '</b><small>' . ((int)$b['done'] > 1 ? date('j M Y', (int)$b['done']) : season_month($b['season'])) . '</small></li>';
}
echo '</ul></section>';

echo "<h4>What moves you along</h4>";
$fares = array_filter(MCC_SEASON_POINTS, 'counter_here', ARRAY_FILTER_USE_KEY);
arsort($fares);
$each = ['crimes' => 'A crime that comes off', 'gym' => 'A gym session', 'shop_buy' => 'Something bought in a shop', 'fights_won' => 'A fight won', 'daily' => 'The daily reward', 'missions' => 'A mission', 'bounties' => 'A bounty collected',
    'crafted' => 'Something crafted', 'heists' => 'A heist', 'bosses' => 'One of the Most Wanted, down', 'courses' => 'A course finished', 'story' => 'A chapter of the story', 'cases' => 'A case cracked', 'cars_stolen' => 'A car stolen',
    'prowls' => 'A house done, and nobody woken', 'hunts' => 'A fugitive brought in', 'nights' => 'A night stood for your gang', 'roads' => 'A load brought in by the night roads', 'sprung' => 'Somebody got out of Blackmoor',
    'sittings' => 'A meeting as somebody else', 'cons' => 'A long con brought off', 'lessons' => 'A lesson at the school', 'insides' => 'Something from work, put to use', 'inside_jobs' => 'An inside job, walked away from',
    'races_won' => 'A street race won', 'errands' => 'An errand by your outfit', 'barrels' => 'A barrel sold', 'relics' => 'A relic found', 'votes_cast' => 'A vote cast'];
foreach (['' => array_filter($fares, fn (string $k): bool => counter_level($k) <= (int)$ir['level'], ARRAY_FILTER_USE_KEY), 'Later on' => array_filter($fares, fn (string $k): bool => counter_level($k) > (int)$ir['level'], ARRAY_FILTER_USE_KEY)] as $head => $list) {
    echo ($head === '' || $list === [] ? '' : "<h5>{$head}</h5>") . ($list === [] ? '' : "<ul class='fares" . ($head === '' ? '' : ' later') . "'>");
    foreach ($list as $stat => $points) {
        echo "<li><b>{$points}</b> <span>" . ($each[$stat] ?? e(MCC_PROGRESS[$stat])) . (($most = $stat === 'gym' ? MCC_SEASON_GYM_DAILY_CAP : $points * (MCC_PROGRESS_DAY[$stat] ?? 0)) > 0 ? ', up to ' . $most . ' a day' : '') . ($head === '' ? '' : ' <small>from level ' . counter_level($stat) . '</small>') . '</span></li>';
    }
    echo $list === [] ? '' : '</ul>';
}
$h->endpage();
