<?php
declare(strict_types=1);
/**
 * LMCodes: Ringway Prestige. A showroom at night: the floor (which changes by the week), a car to choose things for and sit in, a test
 * drive, finance, plates, the list for the rarest, the Sunday meet, and the man round the back.
 * The rules and the sums are in engine/mods/Showroom.php, the words in ShowroomTalk.php, the drawings in ShowroomArt.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom();
$now = time();
showroom_settle($now);

const SHOWROOM_VIEWS = ['floor' => 'The floor', 'papers' => 'Your cars', 'plates' => 'Plates', 'list' => 'The list', 'meet' => 'Sunday meet', 'back' => 'Round the back'];
$v = in_choice('v', [...array_keys(SHOWROOM_VIEWS), 'car', 'drive'], 'floor', $_GET);
$m = in_str('m', 16, '', $_GET);
$m = isset(MCC_MODERN_CARS[$m]) ? $m : '';
$v = $v === 'car' && $m === '' ? 'floor' : $v;
$said = '';
$no = fn (string $title, string $why): string => play_outcome('info', $title, e($why));
$the = fn (string $model): string => e(showroom_spec($model)['name']);

if (isset($_POST['verf'])) {
    $do = in_choice('do', ['buy', 'pay', 'drive', 'turn', 'show', 'plate', 'fit', 'pull', 'join', 'leave', 'order', 'off', 'go', 'slate', 'enter', 'nod'], '', $_POST);
    $car = in_int('car', 0, $_POST);
    $model = in_str('model', 16, '', $_POST);
    if (!verify_csrf_code('showroom', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'buy') {
        $trade = in_int('trade', 0, $_POST);
        $worth = in_int("worth_{$trade}", 0, $_POST);
        $r = showroom_buy($userid, $m, $_POST, in_choice('how', ['cash', 'terms'], '', $_POST), in_int('total', 0, $_POST), $trade, $worth, null, in_int('have', -1, $_POST));
        if (is_array($r)) {
            $v = 'papers';
            $said = play_outcome('jackpot', 'The ' . $the($m) . ' is yours' . ($r['terms'] !== null ? ', nearly' : ''), '"Mind the step," says ' . e(explode(' ', MCC_SHOWROOM_STAFF[showroom_who($now)][0])[0]) . '. There is no step. They open the glass wall, and you drive out through where the window was.'
                . ($r['trade'] > 0 ? ' Your ' . $the($r['old']['model']) . ' stays behind and looks at you.' : '') . ($r['terms'] !== null ? ' ' . money_formatter($r['terms']['weekly']) . ' a week from now on, for ' . MCC_SHOWROOM_WEEKS . ' weeks.' : ''), ['money' => -$r['paid'], 'item' => showroom_spec($m)['name']]);
        } else {
            $said = $no('Not sold', $r);
        }
    } elseif ($do === 'pay') {
        $r = showroom_pay($userid, $car, in_int('all', 0, $_POST) === 1, in_int('sum', 0, $_POST), in_int('owed', 0, $_POST));
        $said = is_array($r) ? play_outcome('win', $r['left'] === 0 ? 'Paid off' : 'A week paid', $r['left'] === 0 ? 'Mrs Tench stamps it, blows on the stamp, and gives you a mint. The car is yours.' : money_formatter($r['left']) . ' to go. She waters the plant while you count.', ['money' => -$r['sum']]) : $no('Nothing paid', $r);
    } elseif ($do === 'drive') {
        $r = showroom_drive($userid, $m);
        $v = 'drive';
        $said = is_array($r) ? '' : $no('Not today', $r);
    } elseif ($do === 'turn') {
        $r = showroom_turn($userid, in_int('step', -1, $_POST), in_choice('way', ['quick', 'smooth', 'cheeky'], '', $_POST));
        $said = is_array($r) ? '' : $no('Keep your eyes on the road', $r);
    } elseif ($do === 'show') {
        $r = showroom_show($userid, $car);
        $said = is_array($r) ? play_outcome('info', $r['car'] === null ? 'Under its cloth' : 'Out where they can see it', $r['car'] === null ? 'Nobody is shown what you drive.' : 'The ' . $the($r['car']['model']) . ' stands on <a href="viewuser.php?u=' . $userid . '">your profile</a> and <a href="house.php">outside your house</a>. Somebody has already leaned on it.') : $no('Not that one', $r);
    } elseif ($do === 'plate') {
        $r = showroom_plate_buy($userid, in_str('text', 20, '', $_POST), in_int('sum', 0, $_POST));
        $said = is_array($r) ? play_outcome('win', 'Stamped', showroom_plate($r['plate']) . ' Still warm. There is not another one in the country, and it is in your drawer until you say which car.', ['money' => -$r['price']]) : $no('Not stamped', $r);
    } elseif ($do === 'fit') {
        $r = showroom_plate_fit($userid, showroom_stamp(in_str('plate', 20, '', $_POST)), $car);
        $said = is_array($r) ? play_outcome('info', $r['car'] === null ? 'In the drawer' : 'Two screws', $r['car'] === null ? e($r['plate']) . ' is off the road, and still yours.' : e($r['plate']) . ' is on the ' . $the($r['car']['model']) . ', and straight, more or less.') : $no('Not fitted', $r);
    } elseif ($do === 'pull') {
        $r = is_staff() && check_access('manage_punishments') ? showroom_plate_pull(showroom_stamp(in_str('plate', 20, '', $_POST))) : 'That is for staff.';
        $said = $r === null ? play_outcome('info', 'Off the road', 'They have their money back, and nobody can have that plate again.') : $no('Nothing done', $r);
    } elseif ($do === 'join') {
        $r = showroom_join($userid, $model);
        $said = is_array($r) ? play_outcome('win', 'You are on the list', 'In ink. Your place can only get better: nobody can be put in above you, whoever they say they are.', ['money' => -$r['down']]) : $no('Not on the list', $r);
    } elseif ($do === 'leave') {
        $r = showroom_leave($userid, $model);
        $said = is_array($r) ? play_outcome('info', 'Off the list', 'What you put down is back in your pocket.', ['money' => $r['down']]) : $no('Nothing done', $r);
    } elseif ($do === 'order') {
        $r = showroom_job_order($userid, $model);
        $said = is_array($r) ? play_outcome('info', 'Norris writes it down', 'Then he eats it. "Come and see me when it is dark," he says. "It gets dark every day."', ['money' => -$r['down']]) : $no('No order', $r);
    } elseif ($do === 'off') {
        $r = showroom_job_off($userid);
        $said = is_array($r) ? play_outcome('info', 'Called off', '"No hard feelings," says Norris, and counts it back to you less a tenth, for the paper.', ['money' => $r['back']]) : $no('Nothing done', $r);
    } elseif ($do === 'go') {
        $r = showroom_job_go($userid);
        if (is_string($r)) {
            $said = $no('You did not go', $r);
        } elseif ($r['won']) {
            $said = play_outcome('win', 'It came quietly', 'A drive with the gate open and nobody up but a cat. The ' . $the($r['model']) . ' is in your lock-up in ' . MCC_SHOWROOM_COATS[$r['coat']][0] . ", at {$r['cond']}% and hot for " . MCC_MOTORS_HOT_HOURS . ' hours. The cat came as well.', ['money' => -$r['paid'], 'exp' => $r['exp'], 'item' => showroom_spec($r['model'])['name']]);
        } else {
            $said = play_outcome('lose', $r['jail'] > 0 ? 'A hand on your collar' : 'Not tonight', $r['jail'] > 0 ? 'Norris had gone to look at the back gate. He is still looking at it. What you put down stands, and so does the order.' : 'A lamp went on, then a dog, then a man. Norris walked away whistling, and you walked away. What you put down stands.', ['jail' => $r['jail']]);
            if ($r['jail'] > 0) {
                echo "<h3>The showroom</h3>{$said}<section class='stop'>" . ui_icon('bars', 44) . "<h3>You are in jail</h3><p>{$r['jail']} minutes, unless somebody busts you or pays your bail.</p><a class='btn' href='jail.php'>The cells</a></section>";
                $h->endpage();
                exit;
            }
        }
    } elseif ($do === 'slate') {
        $r = showroom_slate_sell($userid, $car, in_int('sum', 0, $_POST));
        $said = is_array($r) ? play_outcome('win', 'Crossed off', 'Norris walks round the ' . $the($r['car']['model']) . ', once each way. "She will never know," he says. You do not ask who.', ['money' => $r['price']]) : $no('He shakes his head', $r);
    } elseif ($do === 'enter') {
        $r = showroom_meet_enter($userid, in_int('in', 0, $_POST) === 1);
        $said = is_array($r) ? play_outcome('info', $r['in'] ? 'You have a space' : 'You have backed out', $r['in'] ? 'The ' . $the($r['car']['model']) . ' is in the line for Sunday. Bring a chair and a flask, and a cloth to look busy with.' : 'Somebody has put a cone in it.') : $no('No space', $r);
    } else {
        $r = showroom_nod($userid, in_int('to', 0, $_POST));
        if (is_array($r)) {
            event_add($r['to'], '<a href="viewuser.php?u=' . $userid . '">' . e((string)$ir['username']) . '</a> walked round your car at the Sunday meet, stopped at the back, and nodded. <a href="showroom.php?v=meet">The meet</a>');
        }
        $said = is_array($r) ? play_outcome('info', 'You nod', 'They nod back. Nothing more is said, and nothing more was needed.') : $no('Hands in your pockets', $r);
    }
}

$me = showroom_person($userid);
$u = $db->row('SELECT `money`, `bankmoney`, `level`, `brave` FROM `users` WHERE `userid` = ?', [$userid]);
$level = (int)$u['level'];
$purse = max(0, (int)$u['money']) + max(0, (int)$u['bankmoney']);
$mine = showroom_mine($userid);
$floor = showroom_floor();
$tk = request_csrf_code('showroom');
$form = fn (string $here, string $do, string $inner, array $more = [], string $cls = ''): string => play_form("showroom.php?v={$here}", 'showroom', $inner, ['do' => $do] + $more, $cls, $tk);
$out = showroom_out($me, $now);
$riding = $out !== null && count($out['did']) < 3;
$need = fn (int $class): int => MCC_MOTORS_CLASS_LEVEL[$class];
$busy = $v === 'drive' && $out !== null;

echo "<div class='ringway'><h3>The showroom</h3><nav class='tabs' aria-label='The showroom'>";
foreach (SHOWROOM_VIEWS as $k => $words) {
    $on = $k === $v || ($k === 'floor' && in_array($v, ['car', 'drive'], true));
    echo "<a href='showroom.php" . ($k === 'floor' ? '' : "?v={$k}") . "'" . ($on ? " class='on' aria-current='page'" : '') . ">{$words}</a>";
}
echo '</nav>' . $said;

/** The one who is selling today: their face and what they have to say. */
$seller = function (array $lines) use ($now): string {
    $s = MCC_SHOWROOM_STAFF[showroom_who($now)];
    return "<section class='sr-who'><span class='sr-face' aria-hidden='true'>" . person_svg($s[2]) . '</span><div><b>' . e($s[0]) . '</b><small>' . e($s[1]) . '</small>' . implode('', array_map(fn (string $l): string => '<p>' . e($l) . '</p>', $lines)) . '</div></section>';
};

if ($v === 'floor') {
    // what they came in: the car they show people, or the last one in the lock-up, or the tram
    $came = $mine[(int)$me['shown']] ?? (end($mine) ?: null);
    $came = $came === null ? ['name' => 'tram', 'how' => 'tram'] : ['name' => showroom_spec($came['model'])['name'], 'how' => (int)$came['hot_until'] > $now ? 'hot' : ((int)$came['cond'] < 45 ? 'worn' : (isset(MCC_MODERN_CARS[$came['model']]) ? 'new' : 'old'))];
    $star = $floor['star'];
    [$maker, $name, , $class, $price, $line] = MCC_MODERN_CARS[$star];
    echo "<section class='sr-window'>" . showroom_hall(showroom_week_no(turf_week($now))) . "<p class='sr-sign' aria-hidden='true'>" . MCC_SHOWROOM_NAME . "</p><a class='sr-star' href='showroom.php?v=car&amp;m={$star}&amp;coat={$floor['coat']}'>" . showroom_svg(['model' => $star, 'coat' => $floor['coat'], 'rims' => 'five']) . "</a><div class='sr-card'><small>" . e($maker) . '</small><b>' . e($name) . '</b><p>' . e($line) . '</p><strong>' . money_formatter($price) . '</strong><p class="sub">In the middle this week. ' . MCC_SHOWROOM_COATS[$floor['coat']][0] . " costs nothing on this one until Monday.</p><a class='btn' href='showroom.php?v=car&amp;m={$star}&amp;coat={$floor['coat']}'>Walk round it</a></div></section>";
    echo $seller(showroom_patter($now, $level, look_air($userid), $came));
    if ($riding) {
        echo "<p class='sr-note'>The {$the($out['m'])} is at the kerb with its engine running. <a href='showroom.php?v=drive'>Get back in</a></p>";
    }
    echo "<ul class='sr-floor'>";
    foreach ($floor['cars'] as $k => $coat) {
        if ($k === $star) {
            continue;
        }
        [$maker, $name, , $class, $price, $line] = MCC_MODERN_CARS[$k];
        echo "<li><a href='showroom.php?v=car&amp;m={$k}&amp;coat={$coat}'>" . showroom_svg(['model' => $k, 'coat' => $coat]) . "<span class='sr-tag'><small>" . e($maker) . '</small><b>' . e($name) . '</b><strong>' . money_formatter($price) . '</strong></span><p>' . e($line) . '</p>' . ($level < $need($class) ? '<em>To look at, until level ' . $need($class) . '</em>' : '') . '</a></li>';
    }
    echo '</ul>';
    $next = array_diff(array_keys(showroom_floor(turf_week($now + 7 * 86400))['cars']), array_keys($floor['cars']));
    echo "<section class='sr-foot'><div><h4>Under the cloths</h4><p>Three that are not on the floor, because each of them has a list. " . implode(', ', array_map(fn (string $k): string => '<b>' . $the($k) . '</b>', MCC_SHOWROOM_RARE)) . ". <a href='showroom.php?v=list'>Put your name down</a></p></div><div><h4>On Monday</h4><p>The floor changes at midnight on Sunday. The lorry is bringing " . implode(', ', array_map($the, $next)) . '.</p></div><div><h4>What it is for</h4><p>Being seen in. Paint, wheels and stars in the roof change how a car looks and nothing else, and the fence gives not a penny for any of them. <a href="motors.php?v=garage">Your lock-up</a> has the spanners.</p></div></section>';
} elseif ($v === 'car') {
    $spec = showroom_spec($m);
    [$maker, $name, , $class, $price, $line] = MCC_MODERN_CARS[$m];
    $from = isset($_POST['verf']) && isset($_POST['coat']) ? $_POST : $_GET;
    $p = showroom_picks($m, $from);
    $lists = in_array($m, MCC_SHOWROOM_RARE, true) ? showroom_lists($userid)[$m] : null;
    $here = isset($floor['cars'][$m]) || ($lists !== null && $lists['until'] > $now);
    $free = $m === $floor['star'] ? $floor['coat'] : '';
    $gift = $me['gift'] === turf_week($now) . '|' . $m;
    $bill = showroom_bill($m, $p, $free, $gift);
    $sit = in_int('sit', 0, $_GET) === 1;
    $down = $lists['down'] ?? 0;
    $why = $here ? ($level < $need($class) ? 'You may sit in it for as long as you like. The insurance to take it away starts at level ' . $need($class) . '.' : '') : ($lists !== null ? 'There is a list for this one. <a href="showroom.php?v=list">Put your name down</a>' : 'It is not on the floor this week. It will be back: everything comes round.');
    $of = fn (int $pc): int => (int)(round($price * $pc / 1000) * 10);
    $cost = fn (int $n): string => $n === 0 ? 'Nothing extra' : '+' . money_formatter($n);
    $link = 'showroom.php?' . e(http_build_query(['v' => 'car', 'm' => $m] + $p));
    echo showroom_rims() . "<section class='sr-stage' data-stage><div class='sr-out'" . ($sit ? ' hidden' : '') . '>' . showroom_hall(2) . showroom_svg(['model' => $m] + $p, 'sr-car', true) . "</div><div class='sr-seat'" . ($sit ? '' : ' hidden') . '>' . showroom_inside(['model' => $m] + $p) . '<p>' . e(MCC_SHOWROOM_SIT[$m]) . "</p></div></section><div class='sr-plinth'><div><small>" . e($maker) . '</small><h4>' . e($name) . '</h4><p>' . e($line) . "</p></div><a class='btn ghost' data-sit href='{$link}" . ($sit ? '' : '&amp;sit=1') . "'>" . ($sit ? 'Get out' : 'Sit in it') . '</a></div>';
    echo $why !== '' ? "<p class='sr-note'>{$why}</p>" : '';
    // choosing: a form of its own that asks for the page again, and that js/page/showroom.js answers on the spot
    $pick = function (string $k, array $all, callable $face) use ($p, $of, $cost, $free): string {
        $o = '';
        foreach ($all as $key => $d) {
            $n = $k === 'coat' ? ($key === $free ? 0 : $of($d[3])) : $of($d[1]);
            $o .= "<label><input type='radio' name='{$k}' value='{$key}' data-cost='{$n}' data-name='" . e($d[0]) . "'" . ($p[$k] === $key ? ' checked' : '') . ' ' . $face((string)$key, $d) . '<b>' . e($d[0]) . '</b><small>' . ($k === 'coat' && $key === $free && $d[3] > 0 ? 'Free on this one' : $cost($n)) . '</small></label>';
        }
        return $o;
    };
    echo "<form class='sr-fit' id='sr-fit' method='get' action='showroom.php' data-list='{$price}' data-gift='" . (int)$gift . "'><input type='hidden' name='v' value='car' /><input type='hidden' name='m' value='{$m}' />"
        . "<fieldset class='f-coat'><legend>Colour</legend>" . $pick('coat', MCC_SHOWROOM_COATS, function (string $k): string {
            [$a, $b, $c] = showroom_tones($k);
            return "data-tones='{$a} {$b} {$c}' /><i style='--a:{$a};--b:{$b};--c:{$c}'></i>";
        }) . "</fieldset><fieldset class='f-rims'><legend>Wheels</legend>" . $pick('rims', MCC_SHOWROOM_RIMS, fn (string $k, array $d): string => "/><svg viewBox='-1.25 -1.25 2.5 2.5' aria-hidden='true'><circle r='1.24' fill='#141518'/><use href='#rim-{$k}' x='-1' y='-1' width='2' height='2'/></svg>")
        . "</fieldset><fieldset class='f-seats'><legend>Inside</legend>" . $pick('seats', MCC_SHOWROOM_SEATS, fn (string $k, array $d): string => "data-tones='{$d[2]} " . motors_shade($d[2], -45) . " {$d[3]}' /><i style='--a:{$d[2]};--c:{$d[3]}'></i>")
        . "</fieldset><fieldset class='f-extras'><legend>Extras <small>" . ($gift ? 'The dearest of them is on the house, for how you drove.' : 'No more than ' . MCC_SHOWROOM_EXTRAS_MOST . '.') . '</small></legend>';
    foreach (MCC_SHOWROOM_EXTRAS as $k => [$words, $pc, $about, $bodies]) {
        if ($bodies === [] || in_array($spec['body'], $bodies, true)) {
            echo "<label><input type='checkbox' name='extras[]' value='{$k}' data-cost='{$of($pc)}' data-name='" . e($words) . "'" . (in_array($k, $p['extras'], true) ? ' checked' : '') . ' /><span><b>' . e($words) . '</b><small>' . e($about) . '</small></span><strong>' . $cost($of($pc)) . '</strong></label>';
        }
    }
    echo "</fieldset><button class='ghost' data-noscript>Show me</button></form>";
    $lines = '<li><span>' . $the($m) . '</span><b>' . money_formatter($price) . '</b></li>';
    foreach ($bill['lines'] as [$words, $n]) {
        $lines .= '<li><span>' . e($words) . '</span><b>' . ($n === 0 ? 'Free' : money_formatter($n)) . '</b></li>';
    }
    echo "<section class='sr-pay' data-pay data-level='{$level}' data-down='{$down}' data-purse='{$purse}' data-pc='" . MCC_SHOWROOM_DOWN . '|' . MCC_SHOWROOM_CHARGE . '|' . MCC_SHOWROOM_WEEKS . "'><div class='sr-bill'><h4>The bill</h4><ul data-lines>{$lines}</ul><p class='sr-total'><span>Altogether</span><b data-total>" . money_formatter($bill['total']) . '</b></p>' . ($down > 0 ? '<p class="sub">' . money_formatter($down) . ' of it you left with your name.</p>' : '') . '</div>';
    if ($why === '') {
        $old = array_filter($mine, fn (array $c): bool => (int)$c['duel'] === 0 && (int)$c['hot_until'] <= $now && (int)($c['owed'] ?? 0) === 0 && ($c['source'] ?? '') !== 'order');
        $hidden = "<input type='hidden' name='do' value='buy' /><input type='hidden' name='total' value='{$bill['total']}' /><input type='hidden' name='have' value='" . count($mine) . "' />";
        foreach (['coat', 'rims', 'seats'] as $k) {
            $hidden .= "<input type='hidden' name='{$k}' value='{$p[$k]}' />";
        }
        $trade = "<option value='0' data-worth='0'>Nothing. Just the money</option>";
        $worths = '';
        foreach ($old as $id => $c) {
            $w = showroom_trade($c);
            $trade .= "<option value='{$id}' data-worth='{$w}'>" . $the($c['model']) . ', ' . money_formatter($w) . '</option>';
            $worths .= "<input type='hidden' name='worth_{$id}' value='{$w}' />";
        }
        $t = showroom_terms($bill['total'], $down);
        $bar = showroom_bars($userid, $level, $t['loan'], $now);
        $cash = $bill['total'] - $down;
        echo play_form("showroom.php?v=car&m={$m}", 'showroom', $hidden . $worths . "<span data-extras>" . implode('', array_map(fn (string $k): string => "<input type='hidden' name='extras[]' value='{$k}' />", $p['extras'])) . '</span>'
            . ($old ? "<p class='sr-trade'><label for='sr-trade'>Part exchange</label><select name='trade' id='sr-trade' data-trade>{$trade}</select><small>What the fence would give, today. Fittings, plates and paint count for nothing.</small></p>" : '')
            . "<div class='sr-ways'><button name='how' value='cash' class='big'>Pay <span data-cash>" . money_formatter($cash) . "</span></button><p class='sub'>From your pocket, then your bank. You have " . money_formatter($purse) . ' between them.</p>'
            . ($bar === null || $old ? "<button name='how' value='terms' class='ghost'>Put down <span data-now>" . money_formatter($t['now']) . "</span></button><p class='sub'>then <b data-weekly>" . money_formatter($t['weekly']) . '</b> a week for ' . MCC_SHOWROOM_WEEKS . ' weeks. ' . MCC_SHOWROOM_CHARGE . '% on top of what is left, and it stops when you pay it off. Miss one and Mrs Tench writes. Miss three and it comes back here, and you owe nothing.</p>' : "<p class='sub'>No finance: " . e($bar) . '</p>') . '</div>', [], 'sr-buy', $tk);
    }
    echo '</section>';
    if ($here && $lists === null && $level >= $need($class) && !$riding && ($out === null)) {
        echo "<section class='sr-try'><div><h4>Drive it first</h4><p>Ten minutes round the ring road with " . e(MCC_SHOWROOM_STAFF[showroom_who($now)][0]) . ' beside you. ' . e(MCC_SHOWROOM_STAFF[showroom_who($now)][5]) . ' Drive it the way they like, and the dearest extra is on the house.</p></div>' . $form("car&m={$m}", 'drive', '<button class="ghost">Take the keys</button>') . '</section>';
    } elseif ($riding) {
        echo "<p class='sr-note'>You are out in the {$the($out['m'])}. <a href='showroom.php?v=drive'>Get back in</a></p>";
    }
} elseif ($v === 'drive') {
    if ($out === null) {
        echo "<section class='stop'>" . ui_icon('car', 44) . "<h3>The keys are on their hook</h3><p>Choose something on the floor and ask to drive it. One a day: they have to clean it.</p><a class='btn' href='showroom.php'>The floor</a></section>";
    } else {
        $s = MCC_SHOWROOM_STAFF[$out['who']];
        $first = explode(' ', $s[0])[0];
        $n = count($out['did']);
        $route = showroom_route((int)$out['seed']);
        $scene = $n < 3 ? MCC_SHOWROOM_DRIVE[$route[$n]] : null;
        echo "<section class='sr-drive'>" . showroom_inside(['model' => $out['m'], 'coat' => $floor['cars'][$out['m']] ?? 'slate', 'seats' => 'black'], $n < 3 ? ((int)$out['seed'] + $n * 7) % 10 : -1) . "<ol class='sr-way' aria-label='How far you are'>" . implode('', array_map(fn (int $i): string => '<li' . ($i < $n ? " class='done'" : ($i === $n ? " class='now' aria-current='step'" : '')) . '></li>', [0, 1, 2])) . '</ol>';
        if ($n > 0) {
            echo "<p class='sr-was'>" . e(MCC_SHOWROOM_DRIVE[$route[$n - 1]][1][$out['did'][$n - 1]][1]) . '</p>';
        }
        if ($scene !== null) {
            echo '<h4>' . e($scene[0]) . "</h4><div class='sr-turns'>";
            $ways = array_keys($scene[1]);
            $by = ((int)$out['seed'] + $n) % 3;                // not always in the same order
            foreach ([...array_slice($ways, $by), ...array_slice($ways, 0, $by)] as $way) {
                echo $form('drive', 'turn', '<button class="ghost">' . e($scene[1][$way][0]) . '</button>', ['step' => $n, 'way' => $way]);
            }
            echo "</div><p class='sub'><b>" . e($first) . '</b> is beside you. ' . e($s[5]) . '</p>';
        } else {
            $marks = showroom_marks($out['who'], $out['did']);
            echo "<div class='sr-end'><span class='sr-face' aria-hidden='true'>" . person_svg($s[2]) . '</span><div><h4>' . ($marks >= 2 ? 'They would go again' : ($marks >= 0 ? 'Back in one piece' : 'Back')) . '</h4><p>' . e(MCC_SHOWROOM_AFTER[$out['who']][$marks >= 2 ? 0 : ($marks >= 0 ? 1 : 2)]) . '</p>' . ($marks >= 2 ? '<p>The dearest extra you choose for the ' . $the($out['m']) . ' is on the house until Monday.</p>' : '') . "<a class='btn' href='showroom.php?v=car&amp;m={$out['m']}'>Back to the {$the($out['m'])}</a></div></div>";
        }
        echo '</section>';
    }
} elseif ($v === 'papers') {
    if (!$mine) {
        echo "<section class='stop'>" . ui_icon('car', 44) . "<h3>Nothing to show</h3><p>You have no car. There are nine through that door, and four an hour parked in the street.</p><a class='btn' href='showroom.php'>The floor</a> <a class='btn ghost' href='motors.php'>The street</a></section>";
    } else {
        $shown = $mine[(int)$me['shown']] ?? null;
        echo "<p class='lede'>One of them can be the one you show people: large on your profile, outside your house, and in the line on a Sunday. Any car will do, new or old, as long as nobody is looking for it.</p>";
        foreach ($mine as $id => $c) {
            $hot = (int)$c['hot_until'] > $now;
            $look = showroom_look($c);
            $owed = (int)($c['owed'] ?? 0);
            $has = [];
            if (isset($c['source'])) {
                isset($look['paint']) ? $has[] = $look['paint'][0] : ($look['coat'] !== '' && $has[] = MCC_SHOWROOM_COATS[$look['coat']][0]);
                $look['rims'] !== 'plain' && $has[] = MCC_SHOWROOM_RIMS[$look['rims']][0];
                $has[] = MCC_SHOWROOM_SEATS[$look['seats']][0];
                foreach ($look['extras'] as $x) {
                    $has[] = MCC_SHOWROOM_EXTRAS[$x][0];
                }
            }
            echo "<article class='sr-mine" . ($c === $shown ? ' on' : '') . "'><div class='sr-pic'>" . showroom_any($c) . showroom_plate((string)$c['plate']) . '</div><div><h4>' . $the($c['model']) . '</h4><p class="sub">' . motors_cond_word((int)$c['cond']) . ", {$c['cond']}%" . ($has ? '. ' . e(implode(', ', $has)) : '') . '.' . (($c['source'] ?? '') === 'order' ? ' Norris found it. Nobody will buy it off you.' : '') . '</p>'
                . ($c === $shown ? "<p class='sr-shown'>" . ui_icon('eye', 18) . 'This is the one that people see. ' . $form('papers', 'show', "<button class='linkish'>Put a cloth on it</button>", ['car' => 0]) . '</p>' : ($hot ? "<p class='sub'>Hot. It is not to be shown to anybody.</p>" : $form('papers', 'show', '<button class="ghost">Show people this one</button>', ['car' => $id])));
            if ($owed > 0) {
                $off = showroom_off($c);
                $week = min($owed, (int)$c['weekly']);
                $of = (int)$c['loan'] + (int)ceil((int)$c['loan'] * MCC_SHOWROOM_CHARGE / 100);
                echo "<div class='sr-owe" . ((int)$c['missed'] > 0 ? ' late' : '') . "'><span class='sr-face' aria-hidden='true'>" . person_svg(MCC_SHOWROOM_FACES['tench']) . '</span><div><b>' . money_formatter($owed) . " to go</b><span class='bar' style='--v:" . round(100 - $owed * 100 / max(1, $of)) . "%'><i></i></span><p>" . ((int)$c['missed'] > 0 ? 'Mrs Tench has written ' . ((int)$c['missed'] === 1 ? 'once' : 'twice') . '. ' . ((int)$c['missed'] > 1 ? 'The next time she sends the lads. ' : '') : '') . money_formatter($week) . ' is taken ' . ((int)$c['due'] > $now ? 'in ' . time_left(max(60, (int)$c['due'] - $now)) : 'within the hour') . ", from your pocket and then your bank.</p><div class='sr-acts'>"
                    . $form('papers', 'pay', '<button class="ghost">Pay a week now, ' . money_formatter($week) . '</button>', ['car' => $id, 'sum' => $week, 'owed' => $owed]) . $form('papers', 'pay', '<button class="ghost">Be done with it, ' . money_formatter($off) . '</button>', ['car' => $id, 'sum' => $off, 'owed' => $owed, 'all' => 1]) . '</div></div></div>';
            }
            echo '</div></article>';
        }
        echo "<p class='sub'>Mending, racing and selling are done in <a href='motors.php?v=garage'>the lock-up</a>.</p>";
    }
} elseif ($v === 'plates') {
    $have = $db->all('SELECT `plate`, `car` FROM `v4_showroom_plates` WHERE `userid` = ? ORDER BY `at`, `plate`', [$userid]);
    $typed = showroom_stamp(in_str('text', 20, '', isset($_POST['verf']) ? $_POST : $_GET));
    $bar = $typed === '' ? null : showroom_plate_bars($typed);
    $gone = $typed !== '' && $bar === null && $db->value('SELECT 1 FROM `v4_showroom_plates` WHERE `seen` = ?', [showroom_seen($typed)]) !== null;
    $price = $typed !== '' && $bar === null ? MCC_SHOWROOM_PLATE[strlen($typed)] : 0;
    echo "<section class='sr-press'><div class='sr-big'>" . showroom_plate($bar === null && $typed !== '' ? $typed : 'YOUR 1') . "</div><form method='get' action='showroom.php'><input type='hidden' name='v' value='plates' /><label for='sr-text'>One to seven letters and figures</label><div><input type='text' id='sr-text' name='text' maxlength='9' autocomplete='off' spellcheck='false' value='" . e($typed) . "' required /><button class='ghost'>Ask for it</button></div></form>";
    if ($typed !== '') {
        echo $bar !== null ? '<p>' . e($bar) . '</p>' : ($gone ? '<p><b>' . e($typed) . '</b> is ' . (in_array($typed, array_column($have, 'plate'), true) ? 'yours' : 'on the road already') . '. There is only ever one of each.</p>' : '<p>Nobody has it.' . ($price > $purse ? ' It is ' . money_formatter($price) . ', and you have ' . money_formatter($purse) . '.</p>' : '</p>' . $form('plates', 'plate', '<button>Have it stamped, ' . money_formatter($price) . '</button>', ['text' => $typed, 'sum' => $price])));
    }
    echo "</section><section class='sr-foot'><div><h4>What they cost</h4><ol class='sr-prices'>";
    foreach (MCC_SHOWROOM_PLATE as $n => $sum) {
        echo '<li>' . showroom_plate(substr('AB12XYZ', 0, $n), $n % 2 === 0) . '<b>' . money_formatter($sum) . '</b></li>';
    }
    echo '</ol><p class="sub">The fewer, the dearer. It is yours for good, goes on any car of yours that is not hot, and moves when you do. It cannot be sold.</p></div><div><h4>In your drawer</h4>';
    if (!$have) {
        echo '<p>A tape measure, a dead torch, and somebody else&rsquo;s key. No plates.</p>';
    }
    foreach ($have as $pl) {
        $o = "<option value='0'>In the drawer</option>";
        foreach ($mine as $id => $c) {
            $o .= (int)$c['hot_until'] > $now ? '' : "<option value='{$id}'" . ((int)$pl['car'] === $id ? ' selected' : '') . '>' . $the($c['model']) . ' (' . $c['cond'] . '%)</option>';
        }
        echo $form('plates', 'fit', showroom_plate($pl['plate']) . "<select name='car' aria-label='Where {$pl['plate']} goes'>{$o}</select><button class='ghost'>Put it there</button>", ['plate' => $pl['plate']], 'sr-drawer');
    }
    echo '</div></section>';
} elseif ($v === 'list') {
    $lists = showroom_lists($userid);
    echo "<p class='lede'>They make very few of these, and everybody waits the same way. Each Monday the ones who have waited longest are told: two of them, or one in six if the list is long. Nobody can buy a place, sell one, or be moved up.</p><ul class='sr-cloths'>";
    foreach (MCC_SHOWROOM_RARE as $i => $k) {
        [$maker, $name, , $class, $price, $line] = MCC_MODERN_CARS[$k];
        $l = $lists[$k];
        $down = (int)ceil($price * MCC_SHOWROOM_LIST_DOWN / 100);
        $yours = $l['until'] > $now;
        $weeks = $l['before'] === null ? 0 : intdiv($l['before'], showroom_share($l['waiting'])) + 1;
        echo "<li" . ($yours ? " class='on'" : '') . "><div class='sr-pic'>" . showroom_svg(['model' => $k, 'coat' => $yours ? ['red', 'night', 'navy'][$i] : 'void', 'rims' => 'ink', 'extras' => ['tint']], 'sr-car' . ($yours ? '' : ' veiled')) . '</div><div><small>' . e($maker) . '</small><h4>' . e($name) . '</h4><p>' . e($line) . '</p><strong>' . money_formatter($price) . '</strong><p class="sub">' . ($l['waiting'] === 0 ? 'Nobody is waiting.' : ($l['waiting'] === 1 ? 'One person is waiting.' : number_format($l['waiting']) . ' people are waiting.')) . '</p>';
        if ($yours) {
            echo "<p><b>It is your turn.</b> They keep it another " . time_left(max(60, $l['until'] - $now)) . ".</p><div class='sr-acts'><a class='btn' href='showroom.php?v=car&amp;m={$k}'>Take the cloth off</a>" . $form('list', 'leave', '<button class="ghost">Let the next one have it</button>', ['model' => $k]) . '</div>';
        } elseif ($l['before'] !== null) {
            echo '<p><b>' . ($l['before'] === 0 ? 'You are next.' : ($l['before'] === 1 ? 'One person' : number_format($l['before']) . ' people') . ' before you.') . '</b> ' . ($weeks === 1 ? 'Monday, if nothing falls over.' : "About {$weeks} weeks.") . '</p>' . $form('list', 'leave', '<button class="ghost">Take my name off, and ' . money_formatter($l['down']) . ' back</button>', ['model' => $k]);
        } elseif ($level < $need($class)) {
            echo '<p class="sub">From level ' . $need($class) . '.</p>';
        } else {
            echo $form('list', 'join', '<button' . ($purse < $down ? ' disabled' : '') . '>Put my name down, ' . money_formatter($down) . '</button>', ['model' => $k]) . '<p class="sub">It comes off the price, or comes back.</p>';
        }
        echo '</div></li>';
    }
    echo '</ul>';
} elseif ($v === 'meet') {
    $week = turf_week($now);
    $sunday = showroom_sunday($now);
    $line = showroom_line($userid, $week);
    $entry = $db->row('SELECT `car`, `nods` FROM `v4_showroom_meet` WHERE `week` = ? AND `userid` = ?', [$week, $userid]);
    $left = $sunday ? max(0, MCC_SHOWROOM_NODS - (int)$db->value('SELECT COUNT(*) FROM `v4_showroom_nods` WHERE `week` = ? AND `from_user` = ?', [$week, $userid])) : 0;
    $shown = $mine[(int)$me['shown']] ?? null;
    $staff = is_staff() && check_access('manage_punishments');
    echo "<section class='sr-lot" . ($sunday ? '' : ' shut') . "'><header><div><h4>" . ($sunday ? 'It is Sunday' : 'The lot behind the ice rink') . '</h4><p>' . ($sunday ? 'Bonnets up, flasks out. You have ' . ($left === 1 ? 'one nod' : "{$left} nods") . ' left, and they are for the cars, not the people.' : 'Empty until Sunday, but for the spaces that are taken. On the day, anybody can walk along the line and nod at five of them.') . '</p></div>'
        . ($entry !== null && (int)$entry['car'] > 0 ? $form('meet', 'enter', '<button class="ghost">Back out</button>', ['in' => 0]) : ($shown !== null ? $form('meet', 'enter', '<button>Take a space with the ' . $the($shown['model']) . '</button>', ['in' => 1]) : "<a class='btn ghost' href='showroom.php?v=papers'>Say which car you show</a>")) . "</header><ul>";
    foreach ($line as $c) {
        $who = (int)$c['userid'];
        echo '<li' . ($who === $userid ? " class='me'" : '') . '>' . showroom_any($c) . showroom_plate((string)$c['plate']) . '<p><b>' . plate_name($who, (string)$c['username']) . '</b>' . '<span>' . $the($c['model']) . '</span></p>'
            . ((int)$c['npc'] === 1 ? "<em>There for the burgers</em>" : '<em>' . ((int)$c['nods'] === 1 ? '1 nod' : (int)$c['nods'] . ' nods') . '</em>' . ($sunday && $who !== $userid ? ($c['mine'] !== null ? "<span class='sr-did'>" . ui_icon('check', 16) . 'Nodded</span>' : $form('meet', 'nod', '<button class="ghost"' . ($left < 1 ? ' disabled' : '') . '>Nod</button>', ['to' => $who])) : ''))
            . ($who !== $userid && (string)$c['plate'] !== '' ? ($staff ? $form('meet', 'pull', '<button class="linkish">Take that plate off the road</button>', ['plate' => $c['plate']]) : "<a class='sr-rep' href='preport.php?ID={$who}'>Report the plate</a>") : '') . '</li>';
    }
    // never fewer than six spaces painted: the ones over are for whoever comes
    echo str_repeat("<li class='free' aria-hidden='true'><span></span></li>", max(0, 6 - count($line), (3 - count($line) % 3) % 3)) . '</ul>' . ($line ? '' : "<p class='sr-none'>Forty painted spaces and a trolley. Be the first.</p>") . '</section><p class="sub">A nod is worth nothing at all, and everybody remembers who gave them one. The most nodded at is in the news on Monday.' . ((int)$me['nods'] > 0 ? ' You have had ' . ((int)$me['nods'] === 1 ? 'one' : number_format((int)$me['nods'])) . ' in your time.' : '') . '</p>';
} else {
    $day = date('Y-m-d', $now);
    $jobs = max(0, MCC_MOTORS_JOBS_A_DAY - (int)$db->value('SELECT COUNT(*) FROM `v4_motor_jobs` WHERE `userid` = ? AND `day` = ?', [$userid, $day]));
    $been = $db->value('SELECT 1 FROM `v4_motor_jobs` WHERE `userid` = ? AND `slot` = ? AND `city` = 0 AND `spot` = 9', [$userid, "{$day} order"]) !== null;
    $top = motors_class_for($level);
    echo "<section class='sr-back'><span class='sr-face' aria-hidden='true'>" . person_svg(MCC_SHOWROOM_FACES['norris']) . '</span><div><h4>Norris</h4><p>' . e(MCC_SHOWROOM_NORRIS[showroom_day($now) % count(MCC_SHOWROOM_NORRIS)]) . '</p></div></section>';
    $slate = showroom_slate($userid, $top, $me['slate']);
    echo "<section class='sr-slate'><h4>What he is after this week</h4><p>Taken off the street, by you, and no questions. " . (MCC_SHOWROOM_SLATE - 100) . '% more than the fence would give for the same car, once for each.</p><ul>';
    echo $level < MCC_COLLECT_LEVEL ? '<p>He sells to people like you. He buys from people he knows, which is from level ' . MCC_COLLECT_LEVEL . '.</p>' : '';
    foreach ($slate as $k => $had) {
        echo '<li' . ($had ? " class='had'" : '') . '>' . motors_car_svg(['model' => $k, 'paint' => 'dove', 'cond' => 90], 'sr-car old') . '<b>' . $the($k) . '</b>';
        $got = array_filter($mine, fn (array $c): bool => $c['model'] === $k && (int)$c['duel'] === 0 && !isset($c['source']));
        if ($had) {
            echo '<small>He has had it</small>';
        } elseif ($got) {
            foreach ($got as $id => $c) {
                $w = showroom_slate_price($c);
                echo $form('back', 'slate', '<button>Hand it over, ' . money_formatter($w) . '</button>', ['car' => $id, 'sum' => $w]);
            }
        } else {
            echo '<small>You have not got one. <a href="motors.php">Try the street</a></small>';
        }
        echo '</li>';
    }
    echo '</ul></section>';
    if ($me['job'] !== '' && isset(MCC_MODERN_CARS[$me['job']])) {
        $k = $me['job'];
        [, $rest] = showroom_job_price($k);
        $brave = MCC_MOTORS_BRAVE['quiet'][MCC_MODERN_CARS[$k][3]];
        $off = $been || $jobs < 1 || (int)$u['brave'] < $brave || (int)$u['money'] < $rest;
        echo "<section class='sr-job'>" . showroom_svg(['model' => $k, 'coat' => 'night', 'rims' => 'ink', 'extras' => ['tint']]) . '<div><h4>He has found a ' . $the($k) . '</h4><p>' . ((int)$me['job_tries'] === 0 ? 'A quiet road with a good hedge. He keeps watch, you do the door.' : 'It is still there, and they have bought a bigger dog. ' . ((int)$me['job_tries'] === 1 ? 'You have been once.' : "You have been {$me['job_tries']} times.")) . "</p><dl class='facts'><div><dt>chance</dt><dd>" . showroom_job_chance($k, $level) . '%</dd></div><div><dt>brave, of your ' . (int)$u['brave'] . "</dt><dd>{$brave}</dd></div><div><dt>car jobs left today</dt><dd>{$jobs} of " . MCC_MOTORS_JOBS_A_DAY . '</dd></div><div><dt>still to pay, in notes</dt><dd>' . money_formatter($rest) . "</dd></div></dl><div class='sr-acts'>" . $form('back', 'go', '<button' . ($off ? ' disabled' : '') . '>Go for it</button>') . $form('back', 'off', '<button class="ghost">Call it off</button>') . '</div>'
            . ($off ? '<p class="sub">' . ($been ? 'You have been for it once today. Tomorrow.' : ($jobs < 1 ? 'You have been seen around too many cars today. Tomorrow.' : ((int)$u['brave'] < $brave ? 'Not enough brave yet.' : 'He wants the rest on you before you go.'))) . '</p>' : '') . '</div></section>';
    } else {
        echo "<section class='sr-want'><h4>Or he will find one for you</h4><p>Any of these, at " . MCC_SHOWROOM_JOB . '% of what they cost out front. Half now, half when it comes. It comes hot, with somebody else&rsquo;s crumbs in it, in a colour you will learn to like, and nobody will ever buy it from you. Going for it is one of your four car jobs of the day.</p>';
        $o = '';
        foreach (MCC_MODERN_CARS as $k => [, , , $class, $price]) {
            if ($class <= $top && !in_array($k, MCC_SHOWROOM_RARE, true)) {
                $o .= "<option value='{$k}'>" . $the($k) . ', ' . money_formatter(array_sum(showroom_job_price($k))) . '</option>';
            }
        }
        echo $form('back', 'order', "<select name='model' aria-label='Which car'>{$o}</select><button class='ghost'>Tell Norris</button>") . '</section>';
    }
}
echo '</div>';
$h->endpage();
