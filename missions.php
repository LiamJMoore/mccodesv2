<?php
declare(strict_types=1);
/**
 * Trench Wars, engine v4: daily missions. Order tickets clipped to a kitchen rail; the finished ones get stamped.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$level = (int)$ir['level'];
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $slot = in_int('slot', 0, $_POST);
    if (!verify_csrf_code('mission_claim', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif (in_str('do', 10, '', $_POST) === 'swap') {
        $why = mission_swap($userid, $slot, $level);
        $said = $why === null ? play_outcome('info', 'Swapped', 'The old ticket goes on the spike. A new one goes up.') : play_outcome('info', 'Not swapped', e($why));
    } else {
        $paid = mission_claim($userid, $slot);
        $said = $paid === null
            ? play_outcome('info', 'Nothing to collect', 'That mission is not finished, or its reward has already been collected.')
            : play_outcome($paid['crystals'] ? 'jackpot' : 'win', 'Mission complete', $paid['crystals'] ? 'And that is the whole rail cleared.' : 'Word gets back. So does the money.', ['money' => $paid['money'], 'crystals' => $paid['crystals']]);
    }
}
$missions = missions_today($userid, $level);
$swap_max = MCC_MISSION_SWAPS + patron_extra($userid, 'swap');
$swaps = $swap_max - perk_used_today($userid, 'mission_swap');
$more = (int)(MCC_MERITS['missions']['step'] * (merit_levels($userid)['missions'] ?? 0));
$token = request_csrf_code('mission_claim');
$paid = count(array_filter($missions, fn (array $m): bool => (int)$m['claimed'] > 0));
$left = (int)strtotime('tomorrow') - time();
echo "<header class='mis-top'><div><h3>Missions</h3><p class='lede'>Three jobs a day, picked for what you can do from here.</p></div><p class='mis-new'>New ones in <time data-left='{$left}' data-reload>" . gmdate('G:i:s', $left) . "</time></p></header>{$said}<ol class='rail n" . count($missions) . "'>";
foreach ($missions as $i => $m) {
    $def = MCC_MISSIONS[$m['mission']] ?? ['icon' => 'target', 'href' => 'explore.php'];
    [$slot, $now, $of] = [(int)$m['slot'], min((int)$m['progress'], (int)$m['target']), max(1, (int)$m['target'])];
    $state = (int)$m['claimed'] > 0 ? 'paid' : ($now >= $of ? 'ready' : 'open');
    $cash = mission_money($m['mission']) ? '$' : '';
    $pay = (int)$m['reward'] + intdiv((int)$m['reward'] * $more, 100);
    echo "<li class='slip {$state}'><header>" . ui_icon($def['icon'], 26) . '<small>' . ($slot > MCC_MISSIONS_A_DAY ? 'Extra' : MCC_MISSION_SIZES[mission_size($missions, $slot)]) . '</small></header><h4>' . mission_text($m) . '</h4>';
    // up to fifteen of something are boxes to tick; more than that, a line that fills
    if ($of > 1 && $of <= 15) {
        echo "<div class='ticks' aria-hidden='true'>" . str_repeat("<i class='on'></i>", $now) . str_repeat('<i></i>', $of - $now) . '</div>';
    } else {
        echo "<i class='bar'><i style='--v:" . (int)floor($now / $of * 100) . "%'></i></i>";
    }
    echo "<p class='so'>{$cash}" . number_format($now) . " of {$cash}" . number_format($of) . "</p><p class='pays'>" . money_formatter($pay) . '</p><footer>';
    if ($state === 'paid') {
        echo "<b class='stamp'>Paid</b>";
    } elseif ($state === 'ready') {
        echo play_form('missions.php', 'mission_claim', "<button value='Collect'>Collect</button>", ['slot' => $slot], '', $token);
    } else {
        echo "<span class='vh'>In progress</span><a class='btn' href='{$def['href']}'>Go and do it</a>"
            . ($swaps > 0 ? play_form('missions.php', 'mission_claim', "<button class='swap' aria-label='Swap this mission for another'>Swap it</button>", ['slot' => $slot, 'do' => 'swap'], '', $token) : '');
    }
    echo '</footer></li>';
}
$of = min(MCC_MISSIONS_A_DAY, max(0, $paid));
echo '</ol>';
echo "<section class='mis-all" . ($paid >= MCC_MISSIONS_A_DAY ? ' done' : '') . "'>" . ui_icon('gem', 30) . '<div><b>' . ($paid >= MCC_MISSIONS_A_DAY ? 'All done for today' : MCC_MISSION_ALL_CRYSTALS . ' crystals for clearing all three') . '</b><span>'
    . ($paid >= MCC_MISSIONS_A_DAY ? 'The ' . MCC_MISSION_ALL_CRYSTALS . ' crystals are yours. Fresh tickets at midnight.' : ($paid === 0 ? 'None collected yet.' : "{$paid} collected, " . (MCC_MISSIONS_A_DAY - $paid) . ' to go.')
        . ($swaps > 0 ? ' You can swap one you do not fancy, ' . ($swap_max === 1 ? 'once' : "{$swap_max} times") . ' a day. What you had done of it is lost.' : ' ' . ($swap_max === 1 ? 'Today&#39;s swap is used.' : 'Today&#39;s swaps are used.'))) . "</span></div></section>
<p class='mis-foot'><span><b>" . number_format(progress_get($userid, 'missions')) . '</b> missions finished so far' . ($more ? ", paid {$more}% extra for being dependable" : '') . '.</span> '
    . (count($missions) <= MCC_MISSIONS_A_DAY ? "<a href='crystalshop.php'>Buy a fourth for today</a> " : '') . "<a href='season.php'>Season pass</a></p>";
$h->endpage();
