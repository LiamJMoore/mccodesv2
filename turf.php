<?php
declare(strict_types=1);
/**
 * Territory: the street map of a city, whoever holds each block of it, and the race for whole cities. The rules are in
 * engine/mods/Rackets.php and engine/mods/Turf.php, the drawing in RacketsArt.php, the panels in RacketsView.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$id = (int)$userid;
$said = '';
$pick = in_int('block', 0, $_POST) ?: in_int('block', 0, $_GET);
$pick = racket_block($pick) !== null && city_name(intdiv($pick, 100)) !== '' ? $pick : 0;
if (isset($_POST['do'])) {
    $do = in_str('do', 10, '', $_POST);
    $all = array_filter(array_map('intval', explode(',', in_str('all', 80, '', $_POST))));
    if (!verify_csrf_code('turf', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'aim') {
        $out = turf_aim((int)$ir['gang'], $id, in_int('to', 0, $_POST));
        $said = $out['ok'] ? play_outcome('info', 'That is the plan', 'This week the gang goes for ' . e($out['name']) . ". Everybody in it can see <a href='#aim'>how it stands</a>.") : play_outcome('info', 'No deal', e($out['why']));
    } elseif ($pick > 0 || ($do === 'collect' && $all)) {
        if ($pick > 0) {
            racket_rows(intdiv($pick, 100));         // the rows of a city are made the first time anybody looks at it
        }
        $out = match ($do) {
            'collect' => racket_collect($id, $all ? array_slice($all, 0, 6) : [$pick]),
            'setup' => racket_set_up($id, $pick, in_str('racket', 12, '', $_POST)),
            'rate' => racket_rate($id, $pick, in_int('rate', 99, $_POST)),
            'orders' => racket_orders($id, $pick, in_str('orders', 6, '', $_POST)),
            'walk' => racket_walk($id, $pick),
            'treat' => racket_treat($id, $pick),
            'beat' => racket_beat($id, $pick),
            'blinds' => racket_blinds($id, $pick, true),
            'stock' => racket_stock($id, $pick),
            'answer' => racket_answer($id, $pick, in_int('seq', 0, $_POST), in_int('way', 99, $_POST)),
            'post' => racket_post($id, $pick, max(1, in_int('who', 0, $_POST))),
            'unpost' => racket_post($id, $pick, 0),
            'mind' => racket_mind($id, $pick, true),
            'unmind' => racket_mind($id, $pick, false),
            'leave' => racket_leave($id, $pick),
            'lean' => racket_lean($id, $pick, in_str('move', 8, '', $_POST)),
            'drop' => racket_drop($id, $pick),
            'stand' => racket_stand($id, $pick),
            default => 'Do what?',
        };
        $said = racket_said($do, $out, $pick);
    }
    player_refresh();
}

$me = ['userid' => $id] + $ir;
$now = time();
$mine_blocks = racket_holds($id);
if (racket_look($mine_blocks, $id)) {
    $mine_blocks = racket_holds($id);
}
$here = (int)$ir['location'];
$at = $pick > 0 ? intdiv($pick, 100) : in_int('city', $here, $_GET);
$cities = turf_standings(null, 3, $points);
$at = isset($cities[$at]) ? $at : $here;
$rows = racket_rows($at);
$x = racket_context($rows + $mine_blocks, array_column(array_map(fn (int $k, array $c): array => [$k, $c['min_level']], array_keys($cities), $cities), 1, 0), $id, $busy);
if ($pick === 0) {                                   // what wants looking at: trouble, then a word, then the fullest till, then a way in
    $want = function (int $k) use ($rows, $x, $id, $busy): int {
        $b = $rows[$k];
        if ($b['userid'] === $id) {
            return ($x[$k]['lean'] !== null ? 900 : 0) + ($b['raid_told'] > 0 ? 800 : 0) + ($b['inc'] !== '' ? 300 : 0) + 200 + min(99, $b['filled']);
        }
        return $busy !== null && (int)$busy['block'] === $k ? 250 : ($b['userid'] === 0 && racket_block($k)['grade'] === 'loose' ? 50 : 0);
    };
    $pick = array_reduce(array_keys($rows), fn (?int $a, int $k): int => $a === null || $want($k) > $want($a) ? $k : $a);
}
$crew = outfit_members($id);
$token = request_csrf_code('turf');
$form = fn (string $inner, array $hidden, string $class = ''): string => play_form('turf.php', 'turf', $inner, $hidden + ['block' => $pick], $class, $token);

$mine = (int)$ir['gang'];
$plan = turf_plan($mine, $id);
$streets = $plan !== null ? ['blocks' => $plan['blocks'], 'money' => $plan['money']] : null;
$left = turf_week_left();
$ours = $mine > 0 ? $points[$mine] ?? [] : [];
$held = count(array_filter($cities, fn ($c) => $c['holder'] !== null && $c['holder']['gang'] === $mine));
$shares = $held > 0 ? turf_shares(turf_week(), $cities)[$mine] ?? [] : [];
[$crime, $fight] = [MCC_TURF_POINTS['crimes'], MCC_TURF_POINTS['fights_won']];
/** "4 crimes, or 1 fight won" */
$work = fn (int $need): string => ceil($need / $crime) . ' more crime' . (ceil($need / $crime) == 1 ? '' : 's') . ' or ' . ceil($need / $fight) . ' more fight' . (ceil($need / $fight) == 1 ? '' : 's') . ' won';


$places = racket_places((int)$ir['level'], $mine > 0);
$town = racket_city($at);
echo $said . "<div class='turf-top'><h3>Territory</h3><form action='turf.php' method='get' class='where'><label for='city'>City</label><select name='city' id='city'>";
foreach ($cities as $k => $c) {
    echo "<option value='{$k}'" . ($k === $at ? ' selected' : '') . '>' . e($c['name']) . ($k === $here ? ', where you are' : '') . '</option>';
}
echo "</select><button class='ghost'>Look</button></form></div>
<p class='lede'>" . ($mine_blocks ? 'Ten blocks to a city. Keep yours sweet, keep the law bored, and keep an eye on the corner.' : 'Ten blocks to a city, and somebody has every one of them. Lean on a block three times and it can be yours: run something there, look after the people, and it pays.') . "</p>";
if (count($mine_blocks) > 0) {
    $local = array_filter($mine_blocks, fn (array $b): bool => $b['city'] === $here && $b['racket'] !== '' && $b['filled'] >= 1 && racket_till($b) >= 1);
    echo "<section class='yours'><h4>Your streets</h4>" . racket_book($mine_blocks, $x, $me, $places, $form)
        . (count($local) > 1 && racket_absent($me, $here) === null ? play_form('turf.php', 'turf', "<button>Collect all of " . e(city_name($here)) . ', ' . money_formatter(array_sum(array_map('racket_till', $local))) . '</button>', ['do' => 'collect', 'all' => implode(',', array_keys($local))], 'all', $token) : '') . '</section>';
}
echo "<div class='turf-map'><div class='map-side'>" . racket_map($at, racket_show($rows, $x, $me, $pick)) . "<ul class='key'>";
$count = ['mob0' => 0, 'mob1' => 0, 'me' => 0, 'gang' => 0, 'other' => 0];
foreach (racket_show($rows, $x, $me, 0) as $s) {
    $count[$s['flag']]++;
}
foreach ($count as $flag => $n) {
    if ($n > 0) {
        echo "<li><i style='background:" . MCC_MAP_FLAGS[$flag][1] . "'></i>" . ['me' => 'You', 'gang' => 'Your gang', 'other' => 'Other players', 'mob0' => e($town['mobs'][0]['name']), 'mob1' => e($town['mobs'][1]['name'])][$flag] . " <b>{$n}</b></li>";
    }
}
echo "</ul></div><article class='block-panel' id='block'>";
echo $rows[$pick]['userid'] === $id ? racket_panel_mine($rows[$pick], $x[$pick], $me, $crew, $form) : racket_panel_other($rows[$pick], $x[$pick], $me, $crew, count($mine_blocks), $busy, $form);
echo '</article>';
$news = $db->all('SELECT `block`, `at`, `tone`, `text` FROM `v4_block_news` WHERE `userid` = ? ORDER BY `id` DESC LIMIT 8', [$id]);
if ($news) {
    echo "<section class='talk'><h4>Word on your streets</h4><ol>";
    foreach ($news as $n) {
        echo "<li class='t-{$n['tone']}'>" . ui_icon(['good' => 'check', 'bad' => 'alert'][$n['tone']] ?? 'chat', 16) . "<a href='turf.php?block={$n['block']}#block'>" . e($n['text']) . '</a><small>' . notify_ago((int)$n['at']) . '</small></li>';
    }
    echo '</ol></section>';
}

echo '</div>' . siege_precincts($at, $cities[$at]['precincts']) . "<section class='whole' id='cities'><h4>Whole cities</h4>
<p class='lede'>What you do in a city earns your gang influence there. The gang with the most holds it, and on Monday the city pays its vault. Each block pays its holder's gang as well, whoever has the city. Then the count starts again. <a href='underworld.php'>The map of who holds what</a></p>
<p class='quiet'>A gang is paid in full for as many cities as it has people who earned something, the ones it did the most in first. Any other it holds pays in full for " . MCC_TURF_PEOPLE . ' people or ' . MCC_TURF_WORK . " influence, and a part of it for less.</p>
<ul class='counts'>" . implode('', array_map(fn (array $c): string => "<li><b>{$c[1]}</b> {$c[0]}</li>", turf_counts())) . "</ul>
<dl class='facts'><div><dt>Until it pays</dt><dd>" . intdiv($left, 86400) . 'd ' . intdiv($left % 86400, 3600) . "h</dd></div>
<div><dt>Your gang holds</dt><dd>" . ($mine > 0 ? $held . ' of ' . count($cities) : 'No gang') . '</dd></div>' . ($streets !== null ? "<div><dt>From " . $streets['blocks'] . ($streets['blocks'] === 1 ? ' block' : ' blocks') . ' on Monday</dt><dd>' . money_formatter($streets['money']) . '</dd></div>' : '') . '</dl>';
if ($mine === 0) {
    echo "<p>You are not in a gang, so your crimes do not count here. <a href='gangcentral.php'>Find a gang</a></p>";
} elseif ($plan !== null) {
    echo turf_plan_show($plan, $id, $cities, $points ?? [], $form);
}
echo "<ul class='cities'>";
$later = array_filter($cities, fn (array $c): bool => !$c['top'] && $c['min_level'] > (int)$ir['level']);          // nothing doing there, and no way in yet
$more = false;
foreach (array_diff_key($cities, $later) + $later as $cid => $c) {
    if (!$more && isset($later[$cid])) {
        $more = true;
        echo "</ul><details id='later'><summary>" . count($later) . ' more, further up the line</summary><ul class=\'cities\'>';
    }
    $holder = $c['holder'];
    $own = $holder !== null && $holder['gang'] === $mine;
    $have = $ours[$cid] ?? 0;
    // what it takes: enough to hold a city at all, and more than the gang in front (a tie goes to the older gang)
    $rival = $next = 0;
    foreach ($c['top'] as $g) {
        if ($g['gang'] !== $mine) {
            $next = $g['points'];
            $rival = $next + ($g['gang'] < $mine ? 1 : 0);
            break;
        }
    }
    $goal = max(MCC_TURF_MIN_POINTS, $rival);
    $need = max(1, $goal - $have);
    $scale = max($goal, $have, $c['top'][0]['points'] ?? 0);
    echo '<li' . ($own ? " class='own'" : '') . "><div class='banner' style=\"background-image:url('" . art_city_url($cid) . "')\"><h4>" . e($c['name']) . '</h4><p>' . ui_icon('flag', 18)
        . ($holder === null ? 'Nobody' : ($own ? '<b>Your gang</b>' : "<b>{$holder['name']}</b>")) . '</p><small>' . ($cid === $here ? 'You are here' : "Level {$c['min_level']} and up") . "</small></div>
    <div class='race'>";
    if ($c['top']) {
        echo '<ol>';
        foreach ($c['top'] as $i => $g) {
            echo '<li' . ($g['gang'] === $mine ? " class='us'" : '') . '><span>' . ($i + 1) . ". {$g['name']}: " . number_format($g['points']) . "</span><i class='bar'><i style='--v:" . (int)round($g['points'] / $scale * 100) . "%'></i></i></li>";
        }
        if ($have > 0 && !in_array($mine, array_column($c['top'], 'gang'), true)) {
            echo "<li class='us'><span>Your gang: " . number_format($have) . "</span><i class='bar'><i style='--v:" . (int)round($have / $scale * 100) . "%'></i></i></li>";
        }
        echo '</ol>';
    } else {
        echo "<p class='quiet'>No influence yet this week." . ($mine > 0 ? '' : ' ' . MCC_TURF_MIN_POINTS . ' takes it.') . '</p>';
    }
    if ($mine > 0) {
        echo "<p class='take'>" . ($own
            ? ($next > 0 ? '<b>Yours, by ' . number_format($have - $next) . '.</b> Keep it that way.' : '<b>Yours, and nobody is close.</b>')
            : '<b>' . number_format($need) . ' to take it:</b> ' . $work($need) . '.' . ($cid === $here ? '' : ((int)$ir['level'] >= $c['min_level'] ? " <a href='monorail.php'>Get over there</a>" : " You need level {$c['min_level']} to go."))) . '</p>';
    }
    $c['payout'] = turf_part($c['payout'], $shares[$cid] ?? 1.0);
    echo "</div><div class='pays'><small>Pays on Monday</small><b>" . money_formatter($c['payout']['money']) . "</b><span>and {$c['payout']['crystals']} gold. " . money_formatter(turf_block_pay($c['min_level'])) . ' for each block</span></div></li>';
}
echo '</ul>' . ($more ? '</details>' : '');
$wins = $db->all('SELECT `w`.`week`, `w`.`points`, `w`.`money`, `c`.`cityname`, `g`.`gangNAME` FROM `v3_turf_wins` AS `w` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `w`.`city`
                  LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `w`.`gang` ORDER BY `w`.`week` DESC, `w`.`money` DESC LIMIT 12');
if ($wins) {
    echo "<h4>Recent payouts</h4><table class='table wins'><tr><th>Week of</th><th>City</th><th>Held by</th><th>Influence</th><th>Paid</th></tr>";
    foreach ($wins as $w) {
        $monday = strtotime(str_replace('-W', 'W', (string)$w['week']));
        echo '<tr><td>' . ($monday ? date('j M', $monday) : e($w['week'])) . '</td><td>' . e((string)$w['cityname']) . '</td><td>' . ($w['gangNAME'] ?? '<i>disbanded</i>') . '</td><td>' . number_format((int)$w['points']) . '</td><td>' . money_formatter((int)$w['money']) . '</td></tr>';
    }
    echo '</table>';
}
echo '</section>';
$h->endpage();
