<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * Crimes: browse them and commit them, in place, with one press or done properly. The work is in engine/mods/Crimes.php and Caper.php.
 */
$macropage = 'criminal.php';
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom();
$said = '';
$last = 0;
$do = in_choice('do', ['press', 'plan', 'choose', 'kit'], 'press', $_POST);
if (isset($_POST['c']) || isset($_POST['do'])) {
    $last = in_int('c', 0, $_POST);
    if (!verify_csrf_code('crime', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'plan') {
        $why = caper_open((int)$userid, $last);
        $said = $why === null ? '' : play_outcome('info', 'Not now', e($why));
    } elseif ($do === 'kit') {
        $trade = in_str('trade', 10, '', $_POST);
        $why = caper_buy((int)$userid, $trade);
        player_refresh();
        $said = $why === null ? play_outcome('win', 'In your pocket', e(MCC_CAPER_TRADES[$trade]['kit'][0] . '. ' . MCC_CAPER_TRADES[$trade]['kit'][1])) : play_outcome('info', 'Not now', e($why));
    } elseif ($do === 'choose') {
        $level = (int)$ir['level'];
        $did = caper_choose((int)$userid, in_int('seq', 0, $_POST), in_str('way', 5, '', $_POST));
        $last = (int)($did['crime']['crimeID'] ?? 0);
        player_refresh();
        $said = caper_said($did, (int)$ir['level'] > $level ? (int)$ir['level'] : 0);
    } else {
        $level = (int)$ir['level'];
        $did = crime_commit((int)$userid, $last);
        player_refresh();
        $said = crime_said($did, (int)$ir['level'] > $level ? (int)$ir['level'] : 0);
    }
}
$row = caper_row((int)$userid);
if ($row['job'] !== null && (int)$ir['jail'] === 0) {
    echo '<h3>Crimes</h3>' . caper_stage((int)$userid, $ir, $row, $said, request_csrf_code('crime'));
    $h->endpage();
    exit;
}
$jail = (int)$ir['jail'];
$brave = (int)$ir['brave'];
$bonus = ['pay' => bonus_percent((int)$userid, 'crime_pay'), 'chance' => bonus_percent((int)$userid, 'crime_success'), 'exp' => bonus_percent((int)$userid, 'exp_gain'), 'jail' => bonus_percent((int)$userid, 'jail_time')];
$streak = ['streak' => $row['streak']];
$board = crime_board((int)$userid);
$token = request_csrf_code('crime');

echo '<h3>Crimes</h3>';
if (!$board) {
    echo "<section class='stop'>" . ui_icon('mask', 44) . '<h3>Nothing worth stealing</h3><p>Nobody has planned a crime in this city yet. Come back when they have.</p>'
        . ((int)$ir['user_level'] === 2 ? "<a class='btn' href='staff_crimes.php?action=newcrime'>Plan the first one</a>" : "<a class='btn' href='explore.php'>Look around</a>") . '</section>';
    $h->endpage();
    exit;
}
echo pace_line($ir) . "<div class='beat'><div class='jobs'>";
// with many kinds, only the ones worth this player's brave start open: the two hardest they could try with a full bar
$within = array_filter($board, fn ($g) => min(array_map(fn ($c) => (int)$c['crimeBRAVE'], $g['crimes']) ?: [0]) <= (int)$ir['maxbrave']);
uasort($within, fn ($a, $b) => min(array_column($b['crimes'], 'crimeBRAVE') ?: [0]) <=> min(array_column($a['crimes'], 'crimeBRAVE') ?: [0]));
$open = array_slice(array_keys($within), 0, 2);
if (count($board) > 4) {
    $board = array_intersect_key($board, array_flip($open)) + $board;      // and they come first; the rest keep their order
}
if (count($board) > 1 && count($board) <= 4) {
    echo "<nav class='jump' aria-label='Kinds of crime'>";
    foreach ($board as $i => $g) {
        echo "<a href='#kind-{$i}'>" . e($g['name']) . '</a>';
    }
    echo '</nav>';
}
foreach ($board as $i => $g) {
    $show = count($board) <= 4 || in_array($i, $open, true) || in_array($last ?: in_int('c', 0, $_GET), array_map('intval', array_column($g['crimes'], 'crimeID')), true);
    $costs = array_map('intval', array_column($g['crimes'], 'crimeBRAVE')) ?: [0];
    echo "<details class='kind'" . ($show ? ' open' : '') . "><summary><h4>" . e($g['name']) . '</h4><small>' . (min($costs) === max($costs) ? min($costs) : min($costs) . ' to ' . max($costs)) . " brave</small></summary>" . caper_strip($g['trade'], $ir, $row, $token) . "<ul class='crimes' id='kind-{$i}'>";
    $points = array_sum(caper_points($g['trade'], $ir, $row));
    foreach ($g['crimes'] as $c) {
        $id = (int)$c['crimeID'];
        $cost = (int)$c['crimeBRAVE'];
        $done = (int)$c['done'];
        $when = weather_crime_hours($c);
        $shut = weather_crime_shut($c, (int)$ir['location']);
        $extra = crime_extra($bonus['pay'] + ($when !== '' ? MCC_WEATHER_HOURS_PAY : 0), $bonus['chance'], $done, $streak['streak']);
        echo "<li class='crime" . ($id === $last ? ' last' : '') . "' id='crime-{$id}'>";
        try {
            $odds = crime_odds((string)$c['crimePERCFORM'], $ir, $extra['chance'], $points);
        } catch (FormulaError $x) {
            echo "<div class='dial off' aria-hidden='true'><span>?</span></div><div class='crime-what'><b>" . e($c['crimeNAME']) . "</b><p class='quiet'>Not set up correctly, so nobody can try it."
                . ((int)$ir['user_level'] === 2 ? ' Staff note: ' . e($x->getMessage()) : '') . "</p></div><button type='button' disabled><span>Unavailable</span></button></li>";
            continue;
        }
        $chance = $odds['chance'];
        $about = $odds['about'] ? 'about ' : '';
        $risk = (100 - $chance) / 2;
        $minutes = (int)$c['crimeJAILTIME'] > 0 ? max(1, (int)round((int)$c['crimeJAILTIME'] * (100 - $bonus['jail']) / 100)) : 0;
        $m = crime_mastery($done);
        $pays = array_filter([
            (int)$c['crimeSUCCESSMUNY'] > 0 ? '<strong>' . money_formatter((int)round((int)$c['crimeSUCCESSMUNY'] * (100 + $extra['pay']) / 100)) . '</strong>' : '',
            (int)$c['crimeSUCCESSCRYS'] > 0 ? number_format((int)$c['crimeSUCCESSCRYS']) . ((int)$c['crimeSUCCESSCRYS'] === 1 ? ' crystal' : ' crystals') : '',
            $c['itmname'] !== null ? e($c['itmname']) : '',
            (int)((int)$c['crimeSUCCESSMUNY'] / 8) > 0 ? number_format((int)pace_apply((int)round((int)((int)$c['crimeSUCCESSMUNY'] / 8) * (100 + $bonus['exp']) / 100), (int)$userid)) . ' EXP' : '']);
        $short = $jail > 0 ? 'In jail' : ($shut !== '' ? $shut : ($brave < $cost ? 'Need ' . ($cost - $brave) . ' more' : ''));
        echo "<div class='dial' style='--v:{$chance}'><span>{$chance}<i>%</i></span><small>" . ($about !== '' ? 'about' : 'chance') . "</small></div>
<div class='crime-what'><b>" . e($c['crimeNAME']) . "</b><p class='pays'>" . ($pays ? implode(', ', $pays) : 'Pays nothing') . "</p>
<p class='quiet'>" . ($risk <= 0 ? 'No risk of jail' : ($minutes > 0 ? "{$about}{$risk}% risk of {$minutes} min in jail" : "{$about}{$risk}% risk of getting caught"))  . (caper_near($chance) > 0 ? ', ' . caper_near($chance) . '% to keep part of it' : '') . ($when !== '' ? '. ' . ($when === 'dark' ? 'Only after dark' : 'Only by daylight') . ', and pays ' . MCC_WEATHER_HOURS_PAY . '% more for it' : '') . "</p>
<p class='rank' title='" . ($m['next'] === null ? "{$done} done" : "{$done} of {$m['next']} done for the next rank") . "'><span class='pips r{$m['rank']}' aria-hidden='true'><i></i><i></i><i></i><i></i><i></i></span><span>{$m['name']}</span>"
            . "<span class='bar' style='--v:{$m['percent']}%'><i></i></span><span class='tally'>" . number_format($done) . ($m['next'] === null ? '' : '/' . number_format($m['next'])) . '</span></p></div>'
            . "<div class='does'>" . play_form('criminal.php', 'crime', "<button id='do-{$id}'" . ($short !== '' ? ' disabled' : '') . " aria-label='" . e($c['crimeNAME']) . ": {$cost} brave'><span>" . ($short !== '' ? $short : 'Do it') . "</span><small>{$cost} brave</small></button>", ['c' => $id], '', $token)
            . (caper_steps($cost) > 0 && $chance >= MCC_SCENE_CHANCE && $short === '' ? play_form('criminal.php', 'crime', "<button class='ghost' aria-label='" . e($c['crimeNAME']) . ": do it properly'>Take your time</button>", ['do' => 'plan', 'c' => $id], '', $token) : '')
            . '</div></li>';
    }
    echo '</ul></details>';
}
$counted = min($streak['streak'], MCC_STREAK_MAX);
echo "<details class='how' id='how'><summary>How ranks and streaks work</summary><p>Every success counts towards five ranks in that crime, at " . implode(', ', array_map('number_format', array_slice(array_keys(MCC_MASTERY), 0, -1))) . ' and ' . number_format(array_key_last(MCC_MASTERY))
    . '. Each rank adds ' . MCC_MASTERY_PAY . '% to its pay and ' . MCC_MASTERY_CHANCE . ' point to its chance.</p><p>Clean crimes in a row, of any kind, add ' . MCC_STREAK_PAY . '% each to the next one, up to ' . MCC_STREAK_MAX * MCC_STREAK_PAY
    . '%. One failure ends the streak. When a crime fails, it is even odds whether you walk away or go to jail. Miss by ' . MCC_CAPER_NEAR . ' points or fewer and walk away, and you take part of it with you.</p><p>Each kind of crime belongs to a trade, and trades are learned by working at them. The strip under its name shows everything that moves your chance there. <b>Take your time</b> turns a bigger crime into a few decisions: it costs the same, teaches half as much again, and you can leave early.</p><p>The figures above already include all of this.</p></details>' . caper_shelf($row) . '</div>';

// the stage is always the same size, so nothing on the page moves between one crime and the next
echo "<aside class='stage'><div class='stage-top'><div class='nerve'><b>{$brave}<small>/{$ir['maxbrave']}</small></b><span>brave</span></div>
<div class='streak'><b>{$streak['streak']}</b><span>in a row" . ($streak['streak'] > 0 ? ', next pays +' . $counted * MCC_STREAK_PAY . '%' : '') . "</span><span class='notches' aria-hidden='true'>";
for ($i = 1; $i <= MCC_STREAK_MAX; $i++) {
    echo $i <= $counted ? "<i class='on'></i>" : '<i></i>';
}
echo "</span></div></div><div class='stage-said" . ($do === 'choose' ? ' long' : '') . "'>" . ($said !== '' ? $said : "<p class='idle'>Pick a job. Small ones that never fail are a good way to build a streak.</p>")
    . ($jail > 0 ? "<p class='cell'>You are out in {$jail} " . ($jail === 1 ? 'minute' : 'minutes') . ". <a href='jail.php'>See the cells</a></p>" : '') . '</div></aside></div>';
$h->endpage();
