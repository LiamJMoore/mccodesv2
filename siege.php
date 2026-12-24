<?php
declare(strict_types=1);
/**
 * LMCodes: nights between gangs. A gang calls one on a precinct a day or more ahead; people sign on and leave orders; the orders
 * fight. The rules are in engine/mods/SiegeRules.php, the clock and the money in Siege.php, the panels in SiegeView.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$id = (int)$userid;
$mygang = (int)$ir['gang'];
$said = '';
$night = in_int('night', 0, $_POST) ?: in_int('night', 0, $_GET);
$at = in_str('at', 10, '', $_POST) ?: in_str('at', 10, '', $_GET);
$pick = in_int('ground', 0, $_POST) ?: in_int('ground', 0, $_GET);
if (isset($_POST['do'])) {
    $do = in_str('do', 8, '', $_POST);
    $words = fn (string $k): array => array_filter(is_array($_POST[$k] ?? null) ? array_slice($_POST[$k], 0, 2 * MCC_SIEGE_FIELD, true) : [], 'is_string');
    if (!verify_csrf_code('siege', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        siege_tick();                                  // whatever is due happens before anything else does
        $orders = array_map(fn (string $k): string => in_str($k, 10, '', $_POST), ['post' => 'post', 'stance' => 'stance', 'fall' => 'fall', 'quiet' => 'quiet']);
        $out = match ($do) {
            'call' => $mygang > 0 ? siege_call($mygang, $id, $pick, in_int('foe', 0, $_POST), in_int('day', 0, $_POST), in_int('hour', 99, $_POST), in_str('pace', 8, '', $_POST), in_str('reason', 10, '', $_POST), in_int('stake', 0, $_POST)) : 'You need a gang for that.',
            'meet' => siege_meet($id, $night),
            'sign' => siege_sign($id, $night, $orders),
            'leave' => siege_leave($id, $night),
            'orders' => siege_order($id, $night, in_int('who', 0, $_POST), $orders),
            'all' => siege_order_all($id, $night, $words('post'), $words('way')),
            'auto' => siege_order_all($id, $night, [], [], true),
            'name' => siege_name($id, $night, [in_str('g0', 10, '', $_POST), in_str('g1', 10, '', $_POST), in_str('g2', 10, '', $_POST)]),
            'prep' => siege_prep($id, $night, in_str('kind', 8, '', $_POST), $at),
            'look' => siege_look($id, $night, $at),
            'letter' => siege_letter($id, $night),
            'brave' => siege_brave($id, $night, in_str('what', 8, '', $_POST)),
            'drag' => siege_drag($id, $night, in_int('who', 0, $_POST)),
            default => 'Do what?',
        };
        if (is_array($out) && isset($out['ok'])) {     // gang_act() says it its own way
            $night = $out['ok'] ? $out['id'] : 0;
            $out = $out['ok'] ? $out : (string)$out['why'];
        }
        $said = siege_said($do, $out);
    }
    player_refresh();
}

$me = ['userid' => $id] + $ir;
$row = $night > 0 ? siege_row($night) : null;
if ($night === 0 && $pick === 0) {                   // the one you are in, or your gang is
    $in = $db->value("SELECT `s`.`id` FROM `v4_siege_men` AS `m` INNER JOIN `v4_sieges` AS `s` ON `s`.`id` = `m`.`siege` WHERE `m`.`userid` = ? AND `s`.`state` IN ('called', 'on') LIMIT 1", [$id]);
    $row = $in !== null ? siege_row((int)$in) : siege_of($mygang);
}
$g = $mygang > 0 ? gang_get($mygang) : null;
$leads = siege_leads($g, $id);

if ($row !== null) {
    $ground = siege_ground((int)$row['precinct']);
    $men = siege_men((int)$row['id']);
    // a plan is for whoever could stand in it now; once it has begun, for whoever is standing in it
    $mine = isset($men[$id]) && $row['state'] !== 'called' ? $men[$id]['side'] : siege_may_join($row, $mygang);
    $s = $row['night'] !== '' ? json_decode((string)$row['night'], true) : null;
    $marks = siege_marks((int)$row['precinct']);
    $at = isset($ground['places'][$at]) ? $at : (($s['men'][$id]['post'] ?? '') ?: (($men[$id]['post'] ?? '') ?: ($mine !== '' ? siege_plan_of($row, $mine)['ground'][0] ?? '' : '')));
    $at = isset($ground['places'][$at]) ? $at : (string)array_key_first($ground['places']);
    $link = fn (string $p): string => "siege.php?night={$row['id']}&at={$p}#place";
    $plan = $mine !== '' ? siege_plan_of($row, $mine) : ['ground' => [], 'prep' => []];
    $v = ['row' => $row, 'ground' => $ground, 'men' => $men, 'mine' => $mine, 'me' => $me, 's' => $s, 'marks' => $marks, 'at' => $at, 'link' => $link, 'plan' => $plan, 'leads' => $leads && siege_side($row, $mygang) !== '',
        'left' => $mine !== '' ? MCC_SIEGE_READY[$mine] - count($plan['prep']) : 0, 'price' => siege_prep_price((int)$ir['level']), 'show' => siege_plan_show($row, $s, $men, $mine, $marks), 'streets' => $row['state'] === 'called' && $mine !== '' ? siege_streets($ground) : [],
        'man' => $row['state'] === 'on' ? (isset($s['men'][$id]) ? $s['men'][$id] : null) : ($men[$id] ?? null)];
    if ($row['state'] !== 'on' && isset($men[$id])) {
        $v['man'] = $men[$id] + ['out' => ''];
    }
    $log = in_array($row['state'], ['on', 'over', 'off'], true) ? $db->all('SELECT `n`, `at`, `place`, `kind`, `side`, `text` FROM `v4_siege_log` WHERE `siege` = ? ORDER BY `id`', [(int)$row['id']]) : [];
    echo "<div class='siege is-{$row['state']}'>{$said}" . siege_bill($row, $mine);
    if ($row['state'] === 'called' && (int)$row['stake'] > 0 && (int)$row['met'] === 0 && siege_side($row, $mygang) === 'b' && $leads) {
        echo "<div class='meet'><p>They have put " . money_formatter((int)$row['stake']) . ' on it. Meet it, and the winner has both, less a tenth. Leave it and you risk nothing: if you win you have theirs, and if they win they take their own money home.</p>' . siege_form('meet', '<button>Meet it, ' . money_formatter((int)$row['stake']) . ' from the vault</button>', ['night' => (int)$row['id']]) . '</div>';
    }
    if ($row['state'] === 'over') {
        echo siege_story($row, $s, $log, $mine);
    }
    $known = $row['state'] === 'on' ? siege_story($row, $s, $log, $mine) : '';
    if ($row['state'] === 'called' && $mine !== '') {
        $v['looks'] = $db->all('SELECT `name`, `at`, `text` FROM `v4_siege_looks` WHERE `siege` = ? AND `side` = ? ORDER BY `id` DESC LIMIT 8', [(int)$row['id'], $mine]);
        $known = siege_known($v);
    }
    echo "<div class='field'><div class='map'>" . siege_map($ground, $v['show'], $at, $link) . siege_key($v['show'], $mine, $row) . $known . "</div><div class='desk'>" . siege_place($v, $at);
    if ($mine !== '' && in_array($row['state'], ['called', 'on'], true)) {
        echo siege_mine($v);
    } elseif ($row['state'] === 'called') {
        echo "<p class='quiet'>Not your quarrel. What either side is up to is their own business until it begins; you can come and watch when it does.</p>"
            . (isset($men[$id]) && (int)$row['starts'] - 3600 > time() ? siege_form('leave', "<button class='ghost'>Take my name off</button>", ['night' => (int)$row['id']]) : '');       // an ally whose treaty has ended
    }
    echo '</div></div>';
    if ($row['state'] === 'called' && $mine !== '') {
        echo siege_ready($v) . siege_roll($v);
        $spy = $mygang > 0 ? spy_live($id) : null;
        if ($spy !== null && $spy['state'] === 'in' && (int)$spy['target'] === $mygang && (int)$spy['home'] === (int)$row[siege_other($mine)]) {
            echo "<section class='letter'><h4>A letter home</h4><p>Only you can see this. You could tell them which ground was named, and where most people are posted. It will leave a trace.</p>" . siege_form('letter', "<button class='ghost'>Post it</button>", ['night' => (int)$row['id']]) . '</section>';
        }
    } elseif ($row['state'] === 'on') {
        echo $mine !== '' ? siege_roll($v) : '';
    } elseif ($row['state'] === 'over' && $row['how'] === 'fought' && $s !== null) {
        echo siege_stood($row, $s);
    }
    echo "<p class='back'><a href='siege.php?ground={$row['precinct']}'>" . e($ground['name']) . ", and who else is calling whom</a></p></div>";
    $h->endpage();
    exit;
}
if ($night > 0) {
    page_stop('No such night', 'It never happened, or nobody wrote it down.', 'moon', 'siege.php', 'Nights');
}

// ---- nothing on: the city's precincts, and calling one
$cities = array_column($db->all('SELECT `cityid`, `cityname`, `cityminlevel` FROM `cities` ORDER BY `cityminlevel`, `cityid`'), null, 'cityid');
$city = isset($cities[intdiv($pick, 10)]) && $pick % 10 < 2 ? intdiv($pick, 10) : (isset($cities[in_int('city', 0, $_GET)]) ? in_int('city', 0, $_GET) : (int)$ir['location']);
$pick = $pick > 0 && intdiv($pick, 10) === $city ? $pick : $city * 10;
$flags = array_column($db->all('SELECT * FROM `v4_precincts` WHERE `id` IN (?, ?)', [$city * 10, $city * 10 + 1]), null, 'id');
$ground = siege_ground($pick);
$held = siege_holder($pick, $flags[$pick] ?? null);
$marks = siege_marks($pick);
$at = isset($ground['places'][$at]) ? $at : (string)array_key_first($ground['places']);
$link = fn (string $p): string => "siege.php?ground={$pick}&at={$p}#place";
$show = siege_plan_show(['precinct' => $pick, 'state' => 'none'], null, [], '', $marks);
echo "<div class='siege'>{$said}<div class='top'><h3>Nights</h3><form action='siege.php' method='get'><label for='city'>City</label><select name='city' id='city'>";
foreach ($cities as $k => $c) {
    echo "<option value='{$k}'" . ($k === $city ? ' selected' : '') . '>' . e($c['cityname']) . ((int)$c['cityminlevel'] > (int)$ir['level'] ? ", level {$c['cityminlevel']}" : '') . '</option>';
}
echo "</select><button class='ghost'>Look</button></form></div><p class='lede'>Two gangs, one precinct, one night. Call it a day ahead, choose ground, leave orders. The orders fight, so nobody has to be awake.</p><nav class='pair' aria-label='Precincts'>";
foreach ([$city * 10, $city * 10 + 1] as $p) {
    $x = siege_holder($p, $flags[$p] ?? null);
    echo "<a href='siege.php?ground={$p}'" . ($p === $pick ? " aria-current='true'" : '') . '><b>' . e(siege_ground($p)['name']) . '</b><small>' . e($x['name']) . ($x['gang'] > 0 ? ', since ' . date('j F', $x['since']) : '') . '</small></a>';
}
$list = siege_list(12);
$score = $mygang > 0 ? siege_scores($mygang) : ['won' => 0, 'lost' => 0];
echo "</nav><div class='field'><div class='map'>" . siege_map($ground, $show, $at, $link) . "<section id='nights'><h4>Around the city</h4>" . ($score['won'] + $score['lost'] > 0 ? "<p>Your gang: {$score['won']} won, {$score['lost']} lost.</p>" : '')
    . ($list !== '' ? $list : "<p class='quiet'>No night has been called yet. Somebody has to be first, and they get their names on the wall.</p>") . "</section></div><div class='desk'>" . siege_place(['row' => ['id' => 0, 'state' => ''], 'ground' => $ground, 'mine' => '', 'me' => $me, 's' => null, 'show' => $show, 'link' => $link, 'marks' => $marks, 'streets' => []], $at);
echo "<section class='mine' id='call'><h4>Call one</h4>";
if ($g === null) {
    echo "<p>This is gang business. Two people are enough to make a night of it against a mob.</p><p><a class='btn' href='gangcentral.php'>Find a gang</a></p>";
} elseif (!$leads) {
    echo '<p>Whoever may decide on war can call one: the president, the vice-president, or a rank with the right to. Have a word.</p>';
} elseif ($held['gang'] === $mygang) {
    echo '<p>' . e($held['mob']['name']) . ' had this one, and you have it now. ' . ($held['back'] > 0 ? 'They will come back for it, and you will be told a day before.' : 'They are on their way back for it.') . '</p>';
} else {
    $foes = [];
    if ($held['gang'] > 0) {
        $foes[(string)$held['gang']] = $held['name'] . ', who have it';
    } else {
        $foes['0'] = $held['mob']['name'] . ', whose streets they are';
    }
    foreach ($held['gang'] > 0 ? [] : $db->all('SELECT `g`.`gangID`, `g`.`gangNAME`, COUNT(*) AS `n` FROM `gangs` AS `g` INNER JOIN `users` AS `u` ON `u`.`gang` = `g`.`gangID` WHERE `g`.`gangID` <> ? AND (`u`.`user_level` = 0 OR (`u`.`level` >= ? AND `u`.`laston` > ? AND `u`.`signedup` < ?)) GROUP BY `g`.`gangID`, `g`.`gangNAME` HAVING COUNT(*) >= ? ORDER BY `g`.`gangNAME` LIKE \'%(residents)\', MAX(`g`.`gangRESPECT`) DESC, `g`.`gangID` LIMIT 60', [$mygang, MCC_SIEGE_GROWN, time() - MCC_SIEGE_AWAY, time() - MCC_SIEGE_DAYS * 86400, MCC_SIEGE_ABLE]) as $x) {
        $foes[(string)$x['gangID']] ??= gang_plain($x['gangNAME']) . ", {$x['n']} who could turn out";
    }
    $hours = [];
    for ($i = 0; $i < 24; $i++) {
        $hours[$i] = sprintf('%02d:00', $i);
    }
    $quarter = min(MCC_SIEGE_STAKE_MAX, intdiv(max(0, (int)$g['gangMONEY']), 4));
    echo siege_form('call', siege_select('foe', $foes, '', 'Who') . "<div class='two'>" . siege_select('day', siege_days(), '2', 'Which day') . siege_select('hour', $hours, '20', 'At') . '</div>'
        . siege_select('pace', array_map(fn (array $x): string => "{$x[1]}: {$x[2]}", MCC_SIEGE_PACES), 'hour', 'How long') . siege_select('reason', array_map(fn (array $x): string => $x[0], siege_words()['reasons']), 'ground', 'Why')
        . "<label class='pick'><span>A stake, from the vault</span><input type='number' name='stake' value='0' min='0' max='{$quarter}' inputmode='numeric'></label><p class='quiet'>Up to " . money_formatter($quarter) . ', and only against another gang. They need not meet it. The winner has what there is, less a tenth.</p><button class=\'big\'>Call them out</button>', ['ground' => $pick]);
}
echo '</section></div></div>';
[$won, $lost] = [siege_purse((int)$ir['level'], true), siege_purse((int)$ir['level'], false)];
echo "<section class='how'><h4>How a night goes</h4><div class='halves'><ol><li><b>Before.</b> Each side names three places in secret. Only those score. People sign on, get a post and orders, and go and look at the other side.</li>
<li><b>During.</b> Six rounds. Where both sides are at a place, the better side has it: people, room, walls, and orders that beat theirs. Going at them beats digging in, digging in beats lying in wait, and lying in wait beats going at them.</li>
<li><b>After.</b> The precinct has a new flag or the old one, something may have burned, and it is all written down.</li></ol><div><p>Numbers help less than you would think. Each further person at a place counts for less, every place has only so much room, and the smaller side fights a little harder. Fifteen who only turned up lose to five who prepared about half the time.</p>
<p>Against a mob or a gang of residents, each of you who stood gets " . money_formatter($won['money']) . ' and ' . number_format($won['exp']) . ' EXP for winning at your level, and ' . money_formatter($lost['money']) . ' and ' . number_format($lost['exp']) . " for losing, once in " . MCC_SIEGE_EVERY_DAYS . ' days. Against another gang it is the EXP, and the stake.</p><p>A gang can only call one at least a third its size, and one that has been called out is left alone for ' . MCC_SIEGE_REST . ' days after. People under level ' . MCC_SIEGE_GROWN . " do not count towards anybody's size. <a href='pacts.php'>Treaties</a> hold: no night between gangs who have signed for peace.</p></div></div></section></div>";
$h->endpage();
