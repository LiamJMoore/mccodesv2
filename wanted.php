<?php
declare(strict_types=1);
/**
 * LMCodes: the Most Wanted. wanted.php?live=1 answers with the health bar and the board only, for js/page/wanted.js.
 */
global $db, $ir, $userid, $h;
if (isset($_GET['live'])) {
    $nohdr = true;
}
require_once('globals.php');
$now = time();

/** The board: who has done what, and where you stand. */
function wanted_board_html(array $boss, int $userid, array $mine): string
{
    global $db;
    $rows = wanted_board((int)$boss['id']);
    if (!$rows) {
        return "<p class='quiet'>Nobody has laid a hand on them yet. Somebody has to be first.</p>";
    }
    $over = $boss['status'] !== 'open';
    $most = max(1, (int)$rows[0]['damage']);
    $out = "<ol class='mw-board'>";
    $listed = false;
    foreach ($rows as $i => $r) {
        $me = (int)$r['userid'] === $userid;
        $listed = $listed || $me;
        $out .= '<li' . ($me ? " class='me'" : '') . ' style="--v:' . round(100 * $r['damage'] / $most, 1) . '%"><b>' . ($i + 1) . '</b>' . art_face_img((int)$r['userid'], 36)
            . "<span><a href='viewuser.php?u={$r['userid']}'>" . e($r['username']) . '</a>' . ($me ? ' (you)' : '') . '<small>' . $r['hits'] . ' hit' . ((int)$r['hits'] === 1 ? '' : 's')
            . ($over ? ((int)$r['userid'] === (int)$boss['last_hit'] && $boss['status'] === 'fallen' ? ', and the last one' : '') : ', ' . (($ago = notify_ago((int)$r['last_at'])) === 'just now' ? $ago : "last {$ago} ago")) . '</small></span><em>' . number_format((int)$r['damage']) . ($over ? '<small>' . money_formatter((int)$r['money']) . '</small>' : '') . '</em></li>';
    }
    $out .= '</ol>';
    if (!$listed && $mine['damage'] > 0) {
        $place = 1 + (int)$db->value('SELECT COUNT(*) FROM `v4_wanted_hits` WHERE `boss` = ? AND `damage` > ?', [$boss['id'], $mine['damage']]);
        $out .= '<p>You are number <b>' . number_format($place) . '</b> with ' . number_format((int)$mine['damage']) . ' damage' . ($over ? ', and were paid ' . money_formatter((int)$mine['money']) : '') . '.</p>';
    }
    return $out;
}

if (isset($_GET['live'])) {
    $boss = wanted_current();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $p = $boss ? 100 * $boss['health'] / max(1, $boss['maxhealth']) : 0;
    exit(json_encode($boss === null ? ['state' => ''] : ['state' => $boss['id'] . $boss['status'], 'bar' => round($p, 2) . '%', 'left' => number_format((int)$boss['health']), 'share' => ((int)$boss['health'] > 0 ? max(1, (int)round($p)) : 0) . '%',
        'board' => wanted_board_html($boss, $userid, wanted_mine((int)$boss['id'], $userid))], JSON_INVALID_UTF8_SUBSTITUTE));
}

// ---- a hit
$said = '';
if (isset($_POST['way'])) {
    if (!verify_csrf_code('wanted_hit', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $r = wanted_hit($userid, in_int('target', 0, $_POST), in_choice('way', array_keys(MCC_WANTED_WAYS), '', $_POST), in_int('turn', 0, $_POST));
        if ($r['error'] !== '') {
            $said = play_outcome('info', 'No swing', $r['error']);
        } else {
            $n = number_format($r['damage']);
            $v = MCC_WANTED[$r['boss']['villain']];
            $worth = MCC_WANTED_GUARDS[$r['guard']]['worth'][$r['way']];
            $gains = ['exp' => $r['exp'], 'hp' => -$r['hurt']];
            if ($r['fell']) {
                $got = wanted_mine((int)$r['boss']['id'], $userid);
                $said = play_outcome('jackpot', "{$v['name']} is down", "Yours was the last hit: {$n} damage. Everybody who helped has been paid.", ['money' => (int)$got['money'], 'crystals' => (int)$got['crystals'], 'exp' => $r['exp']]);
            } elseif ($r['graze']) {
                $said = play_outcome('lose', "Only a graze: {$n} damage", 'You swung at where they had been standing.', $gains);
            } else {
                $line = [
                    'rush' => $worth > 1 ? 'The door was hardly locked.' : ($worth < 1 ? 'You came through the door and into four pairs of arms.' : 'The door held for a while. So did they.'),
                    'ambush' => $worth > 1 ? 'They never looked round.' : ($worth < 1 ? 'They saw you coming and gave ground.' : 'A long wait for a short scuffle.'),
                    'press' => $worth > 1 ? 'They had nothing left to block with.' : 'You gave as good as you got.',
                ][$r['way']];
                $said = play_outcome('win', $r['double'] ? "{$n} damage, right on the button" : "{$n} damage", $line . ($r['hurt'] ? ' It cost you some skin.' : ''), $gains);
            }
        }
        // the player card and the bars were drawn before the hit; read again what this page shows
        $ir = array_merge($ir, $db->row('SELECT `energy`, `maxenergy`, `hp`, `maxhp`, `hospital`, `jail`, `location` FROM `users` WHERE `userid` = ?', [$userid]));
    }
}
wanted_count($userid);

$boss = wanted_current();
if ($boss === null) {
    page_stop('Nobody on the wall', 'The city has no Most Wanted yet. Look again in a minute.', 'crosshair', 'wanted.php', 'Look again');
}
$id = (int)$boss['id'];
$v = MCC_WANTED[$boss['villain']];
$city = e((string)($boss['cityname'] ?? '') ?: 'the city');
$mine = wanted_mine($id, $userid);
$open = $boss['status'] === 'open' && (int)$boss['ends'] > $now;
$helpers = $db->row('SELECT COUNT(*) AS `all`, COALESCE(SUM(`hits` >= ?), 0) AS `real` FROM `v4_wanted_hits` WHERE `boss` = ?', [MCC_WANTED_MIN_HITS, $id]);
$c = MCC_WANTED_CRYSTALS;

echo "<div class='mw' data-state='{$id}{$boss['status']}'><div class='mw-bill'>" . wanted_poster($boss['villain'], $boss['status'], (int)$boss['pot']) . "</div>
<div class='mw-body'><h3>{$v['name']}</h3><p class='mw-crime'>{$v['crime']}</p><p>" . str_replace('{city}', $city, $v['story']) . '</p>';

if ($open) {
    echo "<div class='mw-vitals'>" . wanted_bar($boss) . "</div><dl class='facts'><div><dt>before they get away</dt><dd>" . (($left = (int)$boss['ends'] - $now) > 86400 ? intdiv($left, 86400) . 'd ' . intdiv($left % 86400, 3600) . 'h' : city_clock($left, true)) . "</dd></div>
        <div><dt>hiding in" . ((int)$boss['city'] === (int)$ir['location'] ? ', as you are' : '') . "</dt><dd>{$city}</dd></div><div><dt>hunting them</dt><dd>" . number_format((int)$helpers['all']) . '</dd></div></dl></div>';
    $g = wanted_guard($boss, $now);
    $cost = wanted_energy((int)$ir['maxenergy']);
    $hits = MCC_WANTED_HITS_A_DAY - (int)$mine['today'];
    $others = $v['habit'] === 'crowded' ? wanted_others($id, $userid, $now) : 0;
    $hurt = $v['habit'] === 'spiteful' ? (int)ceil($ir['maxhp'] / 10) : 0;
    $why = match (true) {
        $ir['hospital'] > 0 => 'You are in hospital. They will keep.',
        $ir['jail'] > 0 => 'You are in jail. They will keep.',
        $hits < 1 => 'You have had your ' . MCC_WANTED_HITS_A_DAY . ' hits for today. More in ' . city_clock((int)strtotime('tomorrow') - $now, true) . '.',
        $ir['hp'] <= max(1, $hurt) => 'You are too badly hurt to go in. Heal up first.',
        $ir['energy'] < $cost => "A hit takes {$cost} energy and you have {$ir['energy']}. It comes back by itself.",
        default => '',
    };
    echo $said . "<section class='mw-fight'><div class='mw-guard'><h4>" . MCC_WANTED_GUARDS[$g['at']]['name'] . '</h4><p>' . MCC_WANTED_GUARDS[$g['at']]['text'] . "</p><ol class='mw-rota' aria-label='What they do next'>";
    for ($i = 0; $i < count(MCC_WANTED_GUARDS); $i++) {
        $at = ($g['at'] + $i) % count(MCC_WANTED_GUARDS);
        echo $i === 0 ? '<li class="on" style="--v:' . round(100 * ($g['length'] - $g['left']) / $g['length']) . '%"><span>Now</span><b>' . city_clock($g['left'], true) . '</b></li>'
            : '<li><span>' . MCC_WANTED_GUARDS[$at]['name'] . '</span><b>' . date('H:i', $now + $g['left'] + ($i - 1) * $g['length']) . '</b></li>';
    }
    echo "</ol><p class='mw-habit'><b>{$v['habit_name']}.</b> {$v['habit_text']}</p></div>";
    $ways = '';
    bonus_prime([$userid]);
    foreach (MCC_WANTED_WAYS as $k => $w) {
        $worth = MCC_WANTED_GUARDS[$g['at']]['worth'][$k];
        $about = (int)round(wanted_strength($boss, $ir, $k, $g['at'], $mine['last_way'], $others));
        [$word, $tone] = $worth > 1 ? ['Wide open', 'good'] : ($worth < 1 ? ['Expected', 'bad'] : ['Even odds', '']);
        $ways .= "<button name='way' value='{$k}' class='mw-way {$tone}'" . ($why !== '' ? ' disabled' : '') . '>' . ui_icon($w['icon'], 30) . "<b>{$w['name']}</b><span>About " . number_format($about) . " damage</span><small><i class='tag {$tone}'>{$word}</i><span>uses {$w['stat']}</span></small></button>";
    }
    echo "<div class='mw-act'>" . play_form('wanted.php', 'wanted_hit', $ways, ['target' => $id, 'turn' => $g['turn']], 'mw-ways')
        . "<p class='mw-cost'>" . ($why !== '' ? "<b>{$why}</b>" : "{$cost} energy" . ($hurt ? " and {$hurt} health" : '') . " a hit. <b>{$hits}</b> of " . MCC_WANTED_HITS_A_DAY . ' left today.')
        . ((int)$boss['city'] === (int)$ir['location'] ? ' Being in ' . $city . ' adds ' . MCC_WANTED_HOME . '%.' : ' Go to ' . $city . ' and hit ' . MCC_WANTED_HOME . '% harder.') . '</p></div></section>';
} else {
    $next = (int)($boss['ended'] ?: $now) + MCC_WANTED_REST - $now;
    echo "<p class='mw-end'>" . ($boss['status'] === 'fallen' ? '<b>' . e((string)$boss['last_name']) . '</b> landed the last hit after ' . wanted_span((int)$boss['ended'] - (int)$boss['began']) . ', with ' . number_format((int)$helpers['all']) . ' on the hunt.'
        : 'They got away with ' . number_format((int)$boss['health']) . ' health to spare.') . '</p>'
        . ($mine['money'] > 0 ? "<ul class='gains'><li class='gain'>" . ui_icon('bank', 18) . '<span>You were paid ' . money_formatter((int)$mine['money']) . '</span></li>' . ($mine['crystals'] > 0 ? "<li class='gain'>" . ui_icon('gold', 18) . "<span>+{$mine['crystals']} gold</span></li>" : '') . '</ul>' : '')
        . "<dl class='facts'><div><dt>until the next face goes up</dt><dd>" . city_clock(max(1, $next), true) . "</dd></div></dl></div>{$said}";
}

$even = $open && (int)$helpers['real'] > 0 ? ' Right now that is ' . money_formatter(intdiv(intdiv((int)$boss['pot'] * MCC_WANTED_EVEN, 100), (int)$helpers['real'])) . ' each.' : '';
echo "<div class='mw-lower'><section><h4>" . ($open ? 'On the hunt' : 'Who did what') . "</h4><div data-mw='board'>" . wanted_board_html($boss, $userid, $mine) . "</div></section>
<section class='mw-pot'><h4>The " . money_formatter((int)$boss['pot']) . ' pot</h4><ul>
<li><b>' . (100 - MCC_WANTED_EVEN) . '%</b> shared out by damage</li>
<li><b>' . MCC_WANTED_EVEN . '%</b> split evenly between everybody with ' . MCC_WANTED_MIN_HITS . " hits or more, and {$c['helper']} gold each.{$even}</li>
<li><b>" . money_formatter(intdiv((int)$boss['pot'] * MCC_WANTED_LAST, 100)) . "</b> and {$c['last']} gold on top for the last hit</li>
<li><b>{$c['top']} gold</b> for the most damage, if there was any competition</li></ul><p class='quiet'>Paid by itself when they fall. If they get away, " . MCC_WANTED_ESCAPE . '% of your share by damage.</p></section></div>';

$past = $db->all("SELECT `w`.`villain`, `w`.`status`, `w`.`ended`, `u`.`userid`, `u`.`username` FROM `v4_wanted` AS `w` LEFT JOIN `users` AS `u` ON `u`.`userid` = `w`.`last_hit` WHERE `w`.`status` <> 'open' AND `w`.`id` <> ? ORDER BY `w`.`id` DESC LIMIT 6", [$id]);
if ($past) {
    echo "<section class='mw-past'><h4>Off the wall</h4><ul>";
    foreach ($past as $p) {
        echo '<li>' . wanted_poster($p['villain'], $p['status']) . '<p><b>' . MCC_WANTED[$p['villain']]['name'] . '</b><small>' . ($p['status'] === 'fallen' && $p['username'] !== null ? "Last hit by <a href='viewuser.php?u={$p['userid']}'>" . e($p['username']) . '</a>' : 'Got away') . ', ' . date('j M', (int)$p['ended']) . '</small></p></li>';
    }
    echo '</ul></section>';
}
echo '</div>';
$h->endpage();
