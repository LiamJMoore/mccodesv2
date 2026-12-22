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
    if (!verify_csrf_code('season_' . $do, in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'claim') {
        $got = season_claim_all($userid);
        $said = $got['tiers'] > 0
            ? play_outcome($got['crystals'] ? 'jackpot' : 'win', "Collected {$got['tiers']} reward" . ($got['tiers'] === 1 ? '' : 's'), '', ['money' => $got['money'], 'crystals' => $got['crystals']])
            : play_outcome('info', 'Nothing to collect', 'Ride on to the next stop.');
    } elseif ($do === 'buy') {
        $why = season_buy($userid);
        $said = $why === null ? play_outcome('jackpot', 'Premium unlocked', 'The lower deck is yours, back to the first stop.', ['crystals' => -MCC_SEASON_PREMIUM_PRICE]) : play_outcome('info', 'Not bought', e($why));
    }
}
$st = season_status($userid);
$left = season_left();
$waiting = season_waiting($userid);
$end = $st['tier'] >= MCC_SEASON_TIERS;
echo "<header class='sea-top'><div><h3>Season pass: " . date('F Y') . "</h3><p class='lede'>Whatever you do in this city moves you along the line. Each stop pays by your level. The line starts over on the 1st.</p></div>"
    . ($waiting > 0 ? play_form('season.php', 'season_claim', "<button class='big'>Collect {$waiting} reward" . ($waiting === 1 ? '' : 's') . '</button>', ['do' => 'claim']) : '') . "</header>{$said}
<dl class='facts'><div><dt>Stop</dt><dd>{$st['tier']} of " . MCC_SEASON_TIERS . '</dd></div><div><dt>' . ($end ? 'Points' : 'Points to the next') . '</dt><dd>' . number_format($end ? $st['xp'] : MCC_SEASON_POINTS_PER_TIER - $st['into']) . "</dd></div>
<div><dt>Season ends in</dt><dd>" . intdiv($left, 86400) . 'd ' . intdiv($left % 86400, 3600) . 'h</dd></div></dl>';

$slip = function (string $track, int $t, array $r) use ($st): string {
    $locked = $track === 'premium' && !$st['premium'];
    $state = in_array($t, $st['claimed'][$track], true) ? 'had' : ($locked ? 'shut' : ($t <= $st['tier'] ? 'ready' : 'far'));
    return "<span class='slip {$track} {$state}'><span class='vh'>" . ($track === 'free' ? 'Free: ' : 'Premium: ') . '</span><u>$' . number_format($r['money']) . '</u>' . ($r['crystals'] ? "<i>+{$r['crystals']}" . ui_icon('gem', 11) . "<span class='vh'> crystals</span></i>" : '')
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
    echo "<section class='ticket'><div><h4>Premium pass</h4><p>All " . MCC_SEASON_TIERS . ' premium stops pay ' . money_formatter($all[0]) . " and {$all[1]} crystals between them, back to the first however late you buy. "
        . ($st['tier'] > 0 ? 'Today that is ' . money_formatter($now[0]) . " and {$now[1]} crystals straight away. " : '') . "It lasts until the end of the month.</p></div><div class='stub'>"
        . play_form('season.php', 'season_buy', '<button' . ((int)$ir['crystals'] < MCC_SEASON_PREMIUM_PRICE ? ' disabled' : '') . '>Unlock premium for ' . MCC_SEASON_PREMIUM_PRICE . ' crystals</button>', ['do' => 'buy']) . '<small>You have ' . number_format((int)$ir['crystals']) . '</small></div></section>';
}
echo "<h4>What moves you along</h4><ul class='fares'>";
$fares = array_filter(MCC_SEASON_POINTS, 'counter_here', ARRAY_FILTER_USE_KEY);
arsort($fares);
$each = ['crimes' => 'A crime that comes off', 'gym' => 'A gym session', 'shop_buy' => 'Something bought in a shop', 'fights_won' => 'A fight won', 'daily' => 'The daily reward', 'missions' => 'A mission', 'bounties' => 'A bounty collected',
    'crafted' => 'Something crafted', 'heists' => 'A heist', 'bosses' => 'One of the Most Wanted, down', 'courses' => 'A course finished', 'story' => 'A chapter of the story', 'cases' => 'A case cracked', 'cars_stolen' => 'A car stolen',
    'races_won' => 'A street race won', 'errands' => 'An errand by your outfit', 'barrels' => 'A barrel sold', 'relics' => 'A relic found', 'votes_cast' => 'A vote cast'];
foreach ($fares as $stat => $points) {
    echo "<li><b>{$points}</b> " . ($each[$stat] ?? e(MCC_PROGRESS[$stat])) . ($stat === 'gym' ? ', up to ' . MCC_SEASON_GYM_DAILY_CAP . ' a day' : '') . '</li>';
}
echo '</ul>';
$h->endpage();
