<?php
declare(strict_types=1);
/**
 * LMCodes: halls full of machines. The rules and the numbers are in engine/mods/Lab.php, the weekly test in LabBench.php, what a model
 * answers in LabTalk.php, the drawings in LabArt.php and every word anybody says in engine/lab/words.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom();
$now = time();
$today = firm_today($now);
$level = (int)$ir['level'];
$tab = in_choice('t', ['', 'models', 'train', 'bench'], '', $_GET);
$self = 'lab.php' . ($tab === '' ? '' : "?t={$tab}");
$say = '';
if (isset($_POST['do'])) {
    if (!verify_csrf_code('lab', in_str('verf', 64, '', $_POST))) {
        $say = play_expired();
    } else {
        $do = in_str('do', 8, '', $_POST);
        $r = $do === 'open' ? lab_open($userid, $now) : lab_act($userid, $do, $_POST, in_int('ver', 0, $_POST), $now);
        $say = match (true) {
            is_string($r) => play_outcome('info', 'Not that', e($r)),
            $do === 'open' => play_outcome('win', 'Unit nine is yours', 'The last tenant left in a hurry. There is one old rack against the wall, and it is still talking. It says its name is Derek.', ['money' => $r['money']]),
            default => play_outcome(!empty($r['bad']) ? 'lose' : ($do === 'gone' ? 'info' : 'win'), ['put' => 'In the till', 'take' => 'Out of the till', 'buy' => 'Delivered', 'sell' => 'Sold', 'switch' => 'Done', 'service' => 'Serviced', 'place' => 'You have moved', 'cool' => 'Cooler', 'staff' => 'That is settled', 'let' => 'Let', 'train' => 'It has begun', 'ask' => 'You decided', 'hire' => 'Hired', 'mind' => 'It minds the shop', 'back' => 'Called back', 'claim' => 'The letter is answered', 'gone' => 'Switched off'][$do] ?? 'Done', e($r['done']), ['money' => (int)($r['money'] ?? 0)]),
        };
        if ($do === 'train' && is_array($r)) {
            [$tab, $self] = ['models', 'lab.php?t=models'];
        }
    }
}
lab_bench_tick($now);
lab_power_tick($now);
$L = lab_of($userid);
if ($L !== null && ($L['day'] < $today - 1 || $L['seen'] < $today)) {
    lab_do($userid, null, null, $now);
    $L = lab_of($userid);
}
$week = lab_week($now);
$money = lab_money(...);
$city = $L['city'] ?? (int)$ir['location'];
$temp = (float)weather_at($city, $now)['temp'];
$price = lab_price($today);

/** Three weights, side by side. */
$board = function (int $week) use ($userid): string {
    $o = '';
    foreach (lab_bench_board($week, $userid) as $class => $rows) {
        $o .= '<section><h4>' . MCC_LAB_CLASSES[$class] . '</h4>' . ($rows ? "<ol class='marks'>" : "<p class='quiet'>Nobody sat it.</p>");
        foreach ($rows as $b) {
            $mine = $b['userid'] === $userid && $b['model'] > 0;
            $by = $b['userid'] > 0 ? "<a href='viewuser.php?u={$b['userid']}'>" . e($b['maker']) . '</a>' : e($b['maker']);
            $o .= "<li class='" . ($mine ? 'mine ' : '') . ($b['place'] <= 3 && !$b['struck'] ? "p{$b['place']}" : '') . "'><i>" . ($b['struck'] ? '&ndash;' : $b['place']) . '</i><div><b>' . e($b['name']) . '</b><small>' . (MCC_LAB_TRADES[$b['trade']]['name'] ?? '') . ', by ' . $by . '</small></div><em>' . ($b['struck'] ? 'struck off' : $b['score']) . '</em></li>';
        }
        $o .= $rows ? '</ol></section>' : '</section>';
    }
    return "<div class='boards'>{$o}</div>";
};
$theme = MCC_LAB_TRADES[lab_theme($week)]['name'];
$next = MCC_LAB_TRADES[lab_theme(lab_week($now + 7 * 86400))]['name'];
$bench = function () use ($board, $week, $theme, $next, $now, $db): string {
    $papers = lab_words('papers');
    $was = lab_week($now - 7 * 86400);
    return "<p class='lede'>Every Monday every finished model in the city sits the same paper. This week it was about <b>" . strtolower($theme) . '</b>; next week, <b>' . strtolower($next) . '</b>.</p>' . $board($week)
        . "<p class='quiet'>" . e($papers[$week % count($papers)]) . ' The first three of each weight are paid ' . implode('%, ', MCC_LAB_CUPS) . "% more by whoever hires them this week. A model's weight is the machine time that went into it. A name that should not be up there? <a href='preport.php'>Tell the staff</a>.</p>"
        . ($db->value('SELECT 1 FROM `v4_lab_bench` WHERE `week` = ? LIMIT 1', [$was]) !== null ? "<details class='more'><summary>Last week's marks</summary>" . $board($was) . '</details>' : '');
};

/* ---- nobody's yet ---- */
if ($L === null) {
    $p = MCC_LAB_PLACES[0];
    $show = ['userid' => 0, 'city' => $city, 'place' => 0, 'cool' => 0, 'till' => 0, 'night' => 0, 'lead' => 0, 'sales' => 0, 'racks' => [max(0, lab_gen($today) - 1) => [1, 0, 1]]];
    $derek = ['id' => 0, 'name' => 'Derek', 'trade' => 'words', 'source' => 'library', 'manner' => 'plain', 'state' => 'shelf', 'seed' => 11, 'made' => $today - 30, 'cups' => 0, 'skill' => 47, 'habits' => 'te1', 'slips' => 0];
    echo "<h3>The machine halls</h3>{$say}<div class='hallwrap'>" . lab_hall($show, $today, $temp, $now) . "</div><div class='two'><div><p class='lede'>There is a unit to let behind the tyre place, with a cable as thick as your wrist and one old rack still running in the corner.</p>
<ol class='how'><li><b>Fill it with racks.</b> A better one comes out every eight weeks, and yours are worth less from that day.</li><li><b>Let them by the day</b> to bakers, bridge engineers and people who would rather not say.</li><li><b>Or teach a model a trade.</b> What it reads decides how good it is, how odd it is, and whether you hear from a solicitor.</li><li><b>Hire it out</b> to the paper, the police, the casino. It will be wrong at times. It will not know.</li></ol>";
    echo $level < MCC_LAB_LEVEL ? '<p>Nobody will run that much cable to you before level ' . MCC_LAB_LEVEL . ". You are level {$level}. The bench is open to anybody who wants to look.</p>"
        : play_form('lab.php', 'lab', "<button class='big'>Fit it out for " . money_formatter($p['price']) . '</button>', ['do' => 'open']) . '<p class="quiet">' . money_formatter($p['float']) . ' of that is in the till on the first day, for power and rent. It will be in ' . e(city_name((int)$ir['location'])) . ', where you are standing: a cold city is a cheap one to cool. You can look after it from anywhere.</p>';
    echo "</div><aside class='talk'>" . lab_face($derek, $today, 120) . '<p><b>The rack in the corner</b></p><blockquote>Is that Brian?</blockquote></aside></div>';
    echo '<h4>The bench</h4>' . $bench();
    $h->endpage();
    exit;
}

$token = request_csrf_code('lab');
$form = fn (string $inner, array $hidden, string $class = ''): string => play_form($self, 'lab', $inner, $hidden + ['ver' => $L['ver']], $class, $token);
$place = MCC_LAB_PLACES[$L['place']];
$models = lab_models($userid);
$lets = lab_lets($userid);
$dark = $L['till'] < 0;
$cap = lab_cap($L, $today);
$booked = lab_booked($lets, $models);
$free = max(0, (int)floor($cap - $booked));

$tabs = '';
foreach (['' => 'Floor', 'models' => 'Shelf <b>' . count($models) . '</b>', 'train' => 'Teach', 'bench' => 'Bench'] as $k => $name) {
    $tabs .= "<a href='lab.php" . ($k === '' ? '' : "?t={$k}") . "'" . ($k === $tab ? " class='on' aria-current='page'" : '') . ">{$name}</a>";
}
echo '<h3>' . ['Unit nine', 'The shed', 'The hall', 'The big hall'][$L['place']] . "</h3>{$say}<nav class='tabs' aria-label='The machines'>{$tabs}</nav>";
if ($dark) {
    echo "<div class='slip bad'>" . ui_icon('bolt', 26) . '<div><b>The lights are off</b><p>The till could not pay for a day. ' . $money(-$L['till']) . ' is owing. Nothing is earned until it is paid, and nothing more is owed.</p></div>' . $form('<button>Put in ' . $money(-$L['till']) . '</button>', ['do' => 'put', 'sum' => -$L['till']]) . '</div>';
}
// whatever wants deciding comes first, on every tab
foreach ($models as $m) {
    if ($m['state'] === 'training' && ($q = lab_words('nights')[$m['ask']] ?? null) !== null) {
        echo "<div class='slip'>" . lab_face($m, $today, 72) . '<div><b>' . e($m['name']) . ', in the night</b><p>' . e($q[0]) . "</p></div><div class='picks'>" . $form("<button class='ghost'>Stop it, and lose a day</button>", ['do' => 'ask', 'id' => $m['id'], 'way' => 'back']) . $form("<button class='ghost'>Let it run</button>", ['do' => 'ask', 'id' => $m['id'], 'way' => 'on']) . '<small>Left to run, it is an even chance: five marks better, or seven worse. Either way it will remember.</small></div></div>';
    } elseif ($m['state'] === 'claimed') {
        echo "<div class='slip bad'>" . lab_face($m, $today, 72) . '<div><b>A letter about ' . e($m['name']) . '</b><p>' . e(lab_words('claims')[$m['source']] ?? 'Somebody would like to know where it read that.') . "</p></div><div class='picks'>" . $form('<button>Pay them ' . $money($m['claim']) . '</button>', ['do' => 'claim', 'id' => $m['id'], 'way' => 'pay'])
            . $form("<button class='ghost'>Deny everything</button>", ['do' => 'claim', 'id' => $m['id'], 'way' => 'fight']) . $form("<button class='ghost'>Switch it off</button>", ['do' => 'gone', 'id' => $m['id']]) . '<small>Denied, it costs nothing ' . (100 - MCC_LAB_CLAIM[1]) . ' times in a hundred. The other ' . MCC_LAB_CLAIM[1] . ' it is ' . $money($m['claim'] * MCC_LAB_CLAIM[2] / 100) . ' from the till, and the police hear of it.</small></div></div>';
    }
}

$x = ['form' => $form, 'today' => $today, 'now' => $now, 'temp' => $temp, 'price' => $price, 'level' => $level, 'cap' => $cap, 'free' => $free, 'userid' => $userid, 'name' => $ir['username'], 'theme' => $next];
echo match ($tab) {
    'bench' => $bench(),
    'train' => lab_train_view($L, $models, $x),
    'models' => lab_shelf_view($L, $models, $x),
    default => lab_floor_view($L, $models, $lets, $x),
};
$h->endpage();
