<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * Crimes: browse them and commit them, in place, with one press or done properly. The work is in engine/mods/Crimes.php and Caper.php, the picture and the
 * reasons in CrimeScene.php. Every place is in the page and one is open; js/page/criminal.js opens another without asking the server.
 */
$macropage = 'criminal.php';
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom();
$said = '';
$last = 0;
$did = '';                  // what the scene shows: see crime_scene()
$do = in_choice('do', ['press', 'plan', 'choose', 'kit', 'elder', 'after'], 'press', $_POST);
$see = in_choice('see', [...array_keys(MCC_ELDERS), 'name', 'after'], '', $_GET);       // a room of an old hand, your name, or what has turned up: Elders.php, Wake.php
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
    } elseif ($do === 'elder' || $do === 'after') {
        $r = $do === 'elder' ? elder_act((int)$userid, $see, in_str('act', 8, '', $_POST), in_int('way', 0, $_POST)) : wake_answer((int)$userid, in_int('id', 0, $_POST), in_int('way', -1, $_POST));
        player_refresh();
        $said = isset($r['why']) ? play_outcome('info', 'Not now', e($r['why'])) : play_outcome($r['tone'] ?? ($r['ok'] ? 'win' : 'lose'), $do === 'elder' ? e($r['title']) : $r['title'], ($do === 'elder' ? e($r['text']) : $r['text']) . ($r['said'] ?? ''), $r['gains']);
    } elseif ($do === 'choose') {
        $level = (int)$ir['level'];
        $r = caper_choose((int)$userid, in_int('seq', 0, $_POST), in_str('way', 12, '', $_POST));
        $last = (int)($r['crime']['crimeID'] ?? 0);
        $did = crime_did($r);
        player_refresh();
        $said = caper_said($r, (int)$ir['level'] > $level ? (int)$ir['level'] : 0);
    } else {
        $level = (int)$ir['level'];
        $r = crime_commit((int)$userid, $last);
        $did = crime_did($r);
        player_refresh();
        $said = crime_said($r, (int)$ir['level'] > $level ? (int)$ir['level'] : 0);
    }
}
$row = caper_row((int)$userid);
if (wake_settle((int)$userid, $row) > 0) {
    $row = caper_row((int)$userid);
}
if ($see !== '') {
    $token = request_csrf_code('crime');
    echo $see === 'name' ? wake_card($row) : ($see === 'after' ? wake_page($ir, $row, $said, $token) : elder_page((int)$userid, $ir, $row, $see, $said, $token));
    $h->endpage();
    exit;
}
if ($row['job'] !== null && (int)$ir['jail'] === 0) {
    echo '<h3>Crimes</h3>' . caper_stage((int)$userid, $ir, $row, $said, request_csrf_code('crime'));
    $h->endpage();
    exit;
}
$said .= $said !== '' ? ability_card((int)$userid, $ir, null, 'criminal.php') : '';       // somebody known for it may still do something about how that went (Ability.php)
$jail = (int)$ir['jail'];
$brave = (int)$ir['brave'];
$max = (int)$ir['maxbrave'];
$me = (int)$userid;
$parts = ['chance' => bonus_parts($me, 'crime_success'), 'pay' => bonus_parts($me, 'crime_pay')];
$within = fn (string $kind, array $from): int => max(MCC_BONUS_FLOOR, min(MCC_BONUS_KINDS[$kind], array_sum(array_column($from, 2))));     // as bonus_percent() has it
$bonus = ['chance' => $within('crime_success', $parts['chance']), 'pay' => $within('crime_pay', $parts['pay']), 'exp' => bonus_percent($me, 'exp_gain'), 'jail' => bonus_percent($me, 'jail_time')];
$streak = $row['streak'];
$board = crime_board($me);
$token = request_csrf_code('crime');
if (!$board) {
    echo "<h3>Crimes</h3><section class='stop'>" . ui_icon('mask', 44) . '<h3>Nothing worth stealing</h3><p>Nobody has planned a crime in this city yet. Come back when they have.</p>'
        . ((int)$ir['user_level'] === 2 ? "<a class='btn' href='staff_crimes.php?action=newcrime'>Plan the first one</a>" : "<a class='btn' href='explore.php'>Look around</a>") . '</section>';
    $h->endpage();
    exit;
}

// every crime as it stands for this player, worked out once
$rows = [];
foreach ($board as $i => $g) {
    $board[$i]['points'] = caper_points($g['trade'], $ir, $row);
    foreach ($g['crimes'] as $c) {
        $id = (int)$c['crimeID'];
        $cost = (int)$c['crimeBRAVE'];
        $done = (int)$c['done'];
        $when = weather_crime_hours($c);
        $extra = crime_extra($bonus['pay'] + ($when !== '' ? MCC_WEATHER_HOURS_PAY : 0), $bonus['chance'], $done, $streak);
        $r = ['id' => $id, 'c' => $c, 'group' => $i, 'trade' => $g['trade'], 'brave' => $cost, 'done' => $done, 'when' => $when, 'extra' => $extra, 'money' => (int)round((int)$c['crimeSUCCESSMUNY'] * (100 + $extra['pay']) / 100), 'why' => null, 'bad' => '', 'chance' => 0,
            'new' => $done === 0 && $cost <= $max];
        $shut = weather_crime_shut($c, (int)$ir['location']);
        $r['short'] = $jail > 0 ? 'In jail' : ($shut !== '' ? $shut : ($brave < $cost ? 'Need ' . ($cost - $brave) . ' more' : ''));
        try {
            $mark = wake_mark($row, $id);
            $r['why'] = crime_why($c, $ir, $g['trade'], $parts['chance'], $board[$i]['points'] + ($mark !== null ? ['mark' => $mark[0]] : []), $done);
            $r['mark'] = $mark !== null ? ucfirst($mark[1]) . ', ' . caper_signed($mark[0]) . ' until ' . date('l', $mark[2]) . '. ' : '';
            $r['chance'] = $r['why']['chance'];
        } catch (FormulaError $x) {
            $r['bad'] = $x->getMessage();
        }
        $r['can'] = $r['short'] === '' && $r['why'] !== null;
        $rows[$id] = $r;
    }
}
$best = crime_best($rows);
$follows = elder_mine($row);
$known = $rows[$row['last']] ?? null;

// which place is open: the one asked for, the one just worked in, the one last looked at, the one last worked in, or where the best of it is
$open = null;
foreach ([$rows[$last ?: in_int('c', 0, $_GET)]['group'] ?? null, in_int('g', -1, $_GET), in_int('mcc_place', -1, $_COOKIE)] as $k => $want) {
    $found = $k === 0 ? $want : array_search($want, array_column($board, 'id'), true);
    if ($open === null && $found !== null && $found !== false) {
        $open = $found;
    }
}
$easy = array_filter($rows, fn (array $r): bool => $r['brave'] <= $max) ?: $rows;
$open ??= $known['group'] ?? $best['group'] ?? end($easy)['group'];
$light = crime_light((int)$ir['location']);
$counted = min($streak, MCC_STREAK_MAX);
$level_for = fn (int $cost): int => (int)$ir['level'] + (int)ceil(($cost - $max) / 2);        // a level is two more brave: check_level()

echo "<div class='crimes-page' style='{$light['style']}'><header class='nerve'><h3>Crimes</h3><p><b>{$brave}<small>/{$max}</small></b> brave</p><p><b>{$streak}</b> in a row" . ($streak > 0 ? "<span class='next'>, next pays +" . $counted * MCC_STREAK_PAY . '%</span>' : '') . "<span class='notches' aria-hidden='true'>";
for ($i = 1; $i <= MCC_STREAK_MAX; $i++) {
    echo $i <= $counted ? "<i class='on'></i>" : '<i></i>';
}
echo '</span></p>' . (($is = wake_called($row)) !== null ? "<p class='known'><a href='criminal.php?see=name'>" . e(ucfirst($is['name'])) . '</a></p>' : '') . '</header>' . pace_line($ir) . wake_banner($row) . "<nav class='places' aria-label='Kinds of crime'>";
foreach ($board as $i => $g) {
    $costs = array_map('intval', array_column($g['crimes'], 'crimeBRAVE'));
    $new = count(array_filter($rows, fn (array $r): bool => $r['group'] === $i && $r['new']));
    $far = min($costs) > $max;
    echo "<a href='criminal.php?g={$g['id']}' data-kind='{$g['id']}'" . ($i === $open ? " aria-current='true'" : '') . ($far ? " class='far'" : '') . '>' . crime_corner(crime_place($g['name'], $g['trade']), $light) . '<b>' . e($g['name']) . '</b><small>'
        . ($far ? 'From level ' . $level_for(min($costs)) : (min($costs) === max($costs) ? min($costs) : min($costs) . ' to ' . max($costs)) . ' brave') . '</small>' . ($new > 0 ? "<em>{$new} new</em>" : '') . '</a>';
}
echo '</nav>';

// the next one, in one press: the last again, and the best there is
$quick = function (array $r, string $id, string $say) use ($token, $jail, $brave, $max): string {
    $wait = $jail === 0 && $r['brave'] > $brave ? crime_wait($r['brave'], $brave, $max) : 0;
    return play_form('criminal.php', 'crime', "<button id='{$id}'" . ($r['short'] !== '' ? ' disabled' : '') . '>' . crime_picture((string)$r['c']['crimeNAME'], $r['trade']) . "<span><small>{$say}</small><b>" . e($r['c']['crimeNAME']) . "</b><small>{$r['chance']}%, {$r['brave']} brave"
        . ($r['short'] !== '' ? '. ' . $r['short'] . ($wait > 0 ? ", about {$wait} min" : '') : '') . '</small></span></button>', ['c' => $r['id']], $id === 'again' ? 'again' : 'best', $token);
};
$again = $known !== null && $known['why'] !== null ? $known : null;
$same = $again !== null && $best !== null && $again['id'] === $best['id'];
echo "<div class='quick" . ($again === null || $best === null || $same ? ' one' : ($again['can'] && $again['chance'] >= MCC_CRIME_FAIR ? '' : ' other')) . "'>" . ($again !== null ? $quick($again, 'again', $same ? 'Again, and still your best' : 'Again') : '') . ($best !== null && !$same ? $quick($best, 'best', 'Best for you now') : '')
    . ($again === null && $best === null ? "<p class='quiet'>" . ($jail > 0 ? 'Nothing to be done from in here.' : 'Nothing you can do just now. Brave comes back every five minutes.') . '</p>' : '') . '</div>';

foreach ($board as $i => $g) {
    $here = $i === $open;
    $tier = crime_tier(caper_level((int)($row['skill'][$g['trade']] ?? 0)));
    echo "<section class='kind' id='kind-{$g['id']}' data-kind='{$g['id']}'" . ($here ? '' : ' hidden') . "><div class='stage'>" . crime_scene(crime_place($g['name'], $g['trade']), $light, $tier, $here && $did !== '' ? $did : ($jail > 0 ? 'cell' : '')) . '<h4>' . e($g['name']) . '</h4>'
        . ($here && $said !== '' ? "<div class='stage-said'>{$said}</div>" : '') . ($jail > 0 ? "<p class='cell'>You are out in {$jail} " . ($jail === 1 ? 'minute' : 'minutes') . ". <a href='jail.php'>See the cells</a></p>" : '') . '</div>' . caper_strip($g['trade'], $ir, $row, $token) . "<ul class='crimes'>";
    foreach ($g['crimes'] as $c) {
        $r = $rows[(int)$c['crimeID']];
        ['id' => $id, 'brave' => $cost, 'chance' => $chance, 'when' => $when, 'short' => $short, 'done' => $done] = $r;
        $name = e($c['crimeNAME']);
        $pic = crime_picture((string)$c['crimeNAME'], $g['trade']);
        echo "<li class='crime" . ($id === $last ? ' last' : '') . ($cost > $max ? ' far' : '') . "' id='crime-{$id}'>";
        if ($r['why'] === null) {
            echo "<div class='dial off'>{$pic}<span>?</span></div><div class='crime-what'><b>{$name}</b><p class='quiet'>Not set up correctly, so nobody can try it."
                . ((int)$ir['user_level'] === 2 ? ' Staff note: ' . e($r['bad']) : '') . "</p></div><button type='button' disabled><span>Unavailable</span></button></li>";
            continue;
        }
        $about = $r['why']['about'] ? 'about ' : '';
        $risk = (100 - $chance) / 2;
        $minutes = (int)$c['crimeJAILTIME'] > 0 ? max(1, (int)round((int)$c['crimeJAILTIME'] * (100 - $bonus['jail']) / 100)) : 0;
        $m = crime_mastery($done);
        $exp = (int)((int)$c['crimeSUCCESSMUNY'] / 8);
        $pays = array_filter([
            (int)$c['crimeSUCCESSMUNY'] > 0 ? '<strong>' . money_formatter($r['money']) . '</strong>' : '',
            (int)$c['crimeSUCCESSCRYS'] > 0 ? number_format((int)$c['crimeSUCCESSCRYS']) . ' gold' : '',
            $c['itmname'] !== null ? e($c['itmname']) : '',
            $exp > 0 ? number_format((int)pace_apply((int)round($exp * (100 + $bonus['exp']) / 100), $me)) . ' EXP' : '']);
        echo "<div class='dial' style='--v:{$chance}'><span>{$chance}<i>%</i></span>{$pic}</div>
<div class='crime-what'><b id='n{$id}'>{$name}</b>" . ($best !== null && $best['id'] === $id ? "<em class='tag'>Best now</em>" : ($r['new'] ? "<em class='tag new'>New</em>" : '')) . "<p class='pays'>" . ($pays ? implode(', ', $pays) : 'Pays nothing') . "</p>
<p class='quiet'>" . ($r['mark'] ?? '') . ($cost > $max ? 'Wants more brave than you have in you. About level ' . $level_for($cost) . '. ' : '') . ($risk <= 0 ? 'No risk of jail' : ($minutes > 0 ? "{$about}{$risk}% risk of {$minutes} min in jail" : "{$about}{$risk}% risk of getting caught")) . ($when !== '' ? '. ' . ($when === 'dark' ? 'Only after dark' : 'Only by daylight') : '') . "</p>"
            . ($cost > $max ? '' : "<p class='rank' title='" . ($m['next'] === null ? "{$done} done" : "{$done} of {$m['next']} done for the next rank") . "'><span class='pips r{$m['rank']}' aria-hidden='true'><i></i><i></i><i></i><i></i><i></i></span><span>{$m['name']}</span>"
            . "<span class='bar' style='--v:{$m['percent']}%'><i></i></span><span class='tally'>" . number_format($done) . ($m['next'] === null ? '' : '/' . number_format($m['next'])) . '</span></p>') . '</div>'
            . "<div class='does'>" . play_form('criminal.php', 'crime', "<button id='do-{$id}'" . ($short !== '' ? ' disabled' : '') . " aria-describedby='n{$id}'><span>" . ($short !== '' ? $short : 'Do it') . "</span><small>{$cost} brave</small></button>", ['c' => $id], '', $token)
            . (caper_steps($cost, isset($follows[$g['trade']])) > 0 && $chance >= MCC_SCENE_CHANCE && $short === '' ? play_form('criminal.php', 'crime', "<button class='ghost' aria-describedby='n{$id}'>Take your time</button>", ['do' => 'plan', 'c' => $id], '', $token) : '') . '</div>';
        if ($cost <= $max) {
            echo "<details class='why' id='why-{$id}'><summary>Why {$chance}%</summary>" . crime_why_html($r['why'], $about !== '' ? [] : crime_lifts($c, $ir, $g['trade'], $row, $r['extra']['chance'], $g['points'], $done, $chance),
                crime_pay_says($c, $parts['pay'], $done, $streak, $when !== '' ? MCC_WEATHER_HOURS_PAY : 0, $r['extra']['pay'])
                . (caper_near($chance) > 0 ? '<p>When it fails: ' . caper_near($chance) . '% to keep part of it.</p>' : '')) . '</details>';
        }
        echo '</li>';
    }
    echo '</ul></section>';
}
echo "<details class='how' id='how'><summary>How ranks and streaks work</summary><p>Every success counts towards five ranks in that crime, at " . implode(', ', array_map('number_format', array_slice(array_keys(MCC_MASTERY), 0, -1))) . ' and ' . number_format(array_key_last(MCC_MASTERY))
    . '. Each rank adds ' . MCC_MASTERY_PAY . '% to its pay and ' . MCC_MASTERY_CHANCE . ' point to its chance.</p><p>Clean crimes in a row, of any kind, add ' . MCC_STREAK_PAY . '% each to the next one, up to ' . MCC_STREAK_MAX * MCC_STREAK_PAY
    . '%. One failure ends the streak. When a crime fails, it is even odds whether you walk away or go to jail. Miss by ' . MCC_CAPER_NEAR . ' points or fewer and walk away, and you take part of it with you.</p><p>Each kind of crime belongs to a trade, and trades are learned by working at them. The line under its picture shows what moves your chance there, and <b>Why</b> under a crime takes its chance apart, point by point. Heat does not change a chance: it raises the pay, and the price of being seen. <b>Take your time</b> turns a bigger crime into a few decisions: it costs the same, teaches half as much again, and you can leave early.</p><p><b>Best for you now</b> is the crime that brings in the most for each brave, of those you can do this minute and are likelier than not to get away with. The figures above already include all of this.</p></details>' . caper_shelf($row) . '</div>';
$h->endpage();
