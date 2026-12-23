<?php
declare(strict_types=1);
/**
 * Engine v4: the Still. The rules and the numbers are in engine/mods/Still.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom();
$now = time();
$here = (int)$ir['location'];
$say = '';
bypass_look($userid, still_cellar($userid), time());        // the nights somebody might have noticed a meter that does not turn

if (isset($_POST['do'])) {
    if (!verify_csrf_code('still', in_str('verf', 64, '', $_POST))) {
        $say = play_expired();
    } else {
        $do = in_choice('do', ['open', 'lay', 'bottle', 'sell', 'rent', 'low', 'bribe', 'move', 'work'], '', $_POST);
        $id = in_int('id', 0, $_POST);
        $r = match ($do) {
            'open' => still_open($userid),
            'lay' => still_lay($userid, in_str('grain', 8, '', $_POST), in_str('cask', 8, '', $_POST), in_str('proof', 8, '', $_POST)),
            'bottle' => still_bottle($userid, $id),
            'sell' => $id > 0 || in_str('all', 1, '', $_POST) === '1' ? still_sell($userid, $id) : 'Say what to sell.',
            'rent' => still_rent($userid),
            'low' => still_lie_low($userid),
            'bribe' => still_bribe($userid),
            'move' => still_move($userid),
            'work' => still_work($userid, in_str('work', 8, '', $_POST)),
            default => 'Nobody knows how to do that.',
        };
        $say = is_string($r) ? play_outcome('info', 'No', $r) : match ($do) {
            'open' => play_outcome('win', 'The key is yours', 'A cellar with three places in it, damp and out of sight.', ['money' => $r['money']]),
            'lay' => play_outcome('win', 'Laid down', 'A barrel of ' . e($r['label']) . ' is in its place. Now it is up to the clock.', ['money' => $r['money']]),
            'bottle' => $r['grade'] >= 97 ? play_outcome('win', 'Caught at its best', e($r['label']) . " bottled at {$r['grade']}%. It will not change now.")
                : play_outcome('info', $r['early'] ? 'Bottled young' : 'Bottled late', e($r['label']) . " came out at {$r['grade']}%. It will not change now."),
            'sell' => play_outcome($r['best'] ? 'jackpot' : 'win', $r['best'] ? 'Just what they wanted' : 'Sold', ($r['count'] === 1 ? 'One load of ' . e($r['label']) : "{$r['count']} loads") . ' gone. '
                . ($r['money'] >= $r['cost'] ? 'That is ' . money_formatter($r['money'] - $r['cost']) . ' over what you put in.' : 'That is ' . money_formatter($r['cost'] - $r['money']) . ' less than you put in.'), ['money' => $r['money']]),
            'rent' => play_outcome('win', 'Rent paid', 'The cellar is yours until ' . date('j F, H:i', $r['until']) . '.', ['money' => $r['money']]),
            'low' => play_outcome('info', 'Lights out', 'You shut the hatch and stay away from it until ' . date('H:i', $r['until']) . '.'),
            'bribe' => play_outcome('win', 'The captain looks the other way', 'Attention is down to ' . intdiv($r['heat'] + 50, 100) . '.', ['money' => $r['money']]),
            'move' => play_outcome('win', 'A new address', 'Everything came across town in the dark' . ($r['barrels'] ? ', a little shaken' : '') . '. The law will have to start again.', ['money' => $r['money']]),
            'work' => play_outcome('win', 'The work is done', e(MCC_STILL_WORKS[in_str('work', 8, '', $_POST)]['name']) . ': finished, and nobody saw a thing.', ['money' => $r['money']]),
        };
    }
}
$raided = still_catch_up($userid);
if ($raided !== null) {
    $say = play_outcome('lose', 'The law has been', 'They came down the steps at midnight with axes. ' . ($raided ? 'Gone: ' . e(implode(', ', $raided)) . '. ' : 'They found nothing. ') . 'The hatch was sealed for a day.') . $say;
}

$c = still_cellar($userid);
$level = (int)$ir['level'];
$cities = array_column($db->all('SELECT `cityid`, `cityname` FROM `cities` WHERE `cityminlevel` <= ? OR `cityid` = ? ORDER BY `cityminlevel`, `cityid` LIMIT 12', [$level, $here]), 'cityname', 'cityid');
$today = date('Y-m-d', $now);
$tomorrow = date('Y-m-d', still_midnight($now));
$want = $next = [];
foreach ($cities as $id => $name) {
    $want[$id] = still_demand((int)$id, $today);
    $next[$id] = still_demand((int)$id, $tomorrow);
}

/** What each city wants, today and tomorrow. */
function still_board(array $cities, array $want, array $next, int $here, array $sold): string
{
    $o = "<table class='table still-board'><tr><th>City</th>";
    foreach (MCC_STILL_TASTES as $t) {
        $o .= "<th>{$t}</th>";
    }
    $o .= '<th>Tomorrow</th></tr>';
    foreach ($cities as $id => $name) {
        $n = $sold[$id] ?? 0;
        $o .= '<tr><td><b>' . e($name) . '</b>' . ($id === $here ? '<small>You are here</small>' : '') . ($n ? "<small>{$n} sold today, next pays " . still_depth($n) . '%</small>' : '') . '</td>';
        foreach ($want[$id] as $p) {
            $o .= "<td class='pay p{$p}'>{$p}%" . ($p === MCC_STILL_DEMAND[0] ? '<small>favourite</small>' : '') . '</td>';
        }
        $o .= '<td>' . MCC_STILL_TASTES[array_search(MCC_STILL_DEMAND[0], $next[$id], true)] . '</td></tr>';
    }
    return $o . '</table>';
}

/** The street, the hatch and the cellar under it, as they are: a place for each barrel, and the law where it stands. */
function still_cutaway(?array $c, array $barrels, int $heat, int $now): string
{
    $places = $c === null ? 0 : still_places($c);
    $low = $c !== null && (int)$c['low_until'] > $now;
    $laid = count($barrels);
    $label = $c === null ? 'An empty cellar under a shuttered shop' : "Your cellar: {$laid} of {$places} places filled";
    $o = "<svg class='cut' viewBox='0 10 760 385' preserveAspectRatio='xMidYMid slice' role='group' aria-label='{$label}'>";
    // the street
    $o .= "<rect width='760' height='128' fill='#1B1D26'/><path d='M0 128V52h70v-18h44v18h38v76zM608 128V40h52v-14h50v14h50v88z' fill='#101116'/>"
        . "<path d='M20 66h12v16H20zM50 66h12v16H50zM628 56h12v16h-12zM690 56h12v16h-12zM690 86h12v16h-12z' fill='#E3B53A' opacity='.55'/>"
        . "<path d='M152 128V20h180v108z' fill='#26211C'/><path d='M152 20h180v10H152zM152 56h180v5H152z' fill='#17130F'/>";
    if ($c !== null && (int)$c['wall'] > 0) {
        $o .= "<text x='242' y='50' class='sign' text-anchor='middle'>LAUNDRY</text><path d='M166 68h70v44h-70z' fill='" . ($low ? '#2C2A26' : '#C9A24A') . "'/><path d='M166 80h70' stroke='#17130F' stroke-width='2'/><path d='M176 80v20h12V80M196 80v14l-5 0v12h20v-12l-5 0V80M216 80v22h12V80' fill='#26211C'/>";
    } else {
        $o .= "<path d='M166 68h70v44h-70z' fill='#0E0D0C'/><path d='M162 76l78 8M162 96l78 -6M168 108l66 -36' stroke='#4A3B28' stroke-width='7'/>";
    }
    $o .= "<path d='M262 68h46v60h-46z' fill='#17130F'/><circle cx='301' cy='100' r='2.500' fill='#8C7A50'/>";
    $o .= "<path d='M374 128V44h26' stroke='#0B0B0D' stroke-width='6' fill='none'/><path d='M390 44h22l5 13h-32z' fill='#0B0B0D'/>" . ($low ? '' : "<path d='M385 57h32l30 71h-92z' fill='#E3B53A' opacity='.16'/><path d='M387 57h28v4h-28z' fill='#F2CF6B'/>");
    $o .= "<path d='M0 128h760v12H0z' fill='#3A3A3E'/>";
    // the law, when it is looking
    $man = fn (int $x): string => "<path d='M{$x} 128v-34q0 -10 10 -12h10q10 2 10 12v34h-8v-14h-14v14z' fill='#0C1424'/><circle cx='" . ($x + 15) . "' cy='74' r='7' fill='#B97F55'/><path d='M" . ($x + 4) . " 71h22l-3 -9h-16z' fill='#0C1424'/><path d='M" . ($x + 11) . " 66h8' stroke='#E3B53A' stroke-width='2.5'/>";
    $o .= $heat >= 4000 ? $man(438) : '';
    $o .= $heat >= 6000 ? $man(476) : '';
    if ($heat >= 8000) {
        $o .= "<path d='M516 112q0 -10 12 -12l14 -18h44l16 18q14 2 14 14v6H516z' fill='#0C1424'/><path d='M546 88h16v12h-26zM568 88h15l10 12h-25z' fill='#5AA9D6' opacity='.7'/><path d='M560 82v-6h12v6z' fill='#EF6A62'/><circle cx='538' cy='121' r='8' fill='#0B0B0D' stroke='#6F6B62' stroke-width='2'/><circle cx='596' cy='121' r='8' fill='#0B0B0D' stroke='#6F6B62' stroke-width='2'/>";
    }
    // the ground, and the room cut out of it
    $o .= "<rect y='140' width='760' height='260' fill='#1C1611'/><path d='M22 176h26M60 232h18M18 300h34M66 352h24M700 190h28M672 250h20M706 318h30M676 372h22' stroke='#33291E' stroke-width='6' stroke-linecap='round'/>"
        . "<path d='M112 388V204q0 -48 48 -48h440q48 0 48 48v184z' fill='#0D0B0A' stroke='#4B4034' stroke-width='9'/><path d='M112 388h536' stroke='#5C4F40' stroke-width='10'/>";
    $o .= "<path d='M" . ($low ? '270 128h34v12h-34z' : '262 128h50v28h-50z') . "' fill='" . ($low ? '#5C4F40' : '#0D0B0A') . "'/>";
    if ($c !== null && !$low) {
        $o .= "<path d='M380 160v14' stroke='#6F6B62' stroke-width='2'/><path d='M372 174h16l4 8h-24z' fill='#6F6B62'/><path d='M368 182h24l210 202H158z' fill='#E3B53A' opacity='.05'/>";
    }
    $o .= "<path d='M150 272h460v7H150zM150 382h460v7H150z' fill='#4A3B28'/>";
    $wood = ['pine' => ['#B08A55', '#8D6B3E'], 'oak' => ['#7E5630', '#5C3D20'], 'cherry' => ['#7C3426', '#582219']];
    for ($i = 0; $i < 8; $i++) {
        $x = 206 + 116 * ($i % 4);
        $y = $i < 4 ? 334 : 224;
        if ($i >= $places) {
            $o .= "<g class='unmade'><rect x='" . ($x - 50) . "' y='" . ($y - 46) . "' width='100' height='94'/><path d='M" . ($x - 50) . ' ' . ($y - 22) . 'h100M' . ($x - 50) . ' ' . ($y + 2) . 'h100M' . ($x - 50) . ' ' . ($y + 26) . 'h100M' . ($x - 18) . ' ' . ($y - 46) . 'v24M' . ($x + 26) . ' ' . ($y - 46) . 'v24M' . $x . ' ' . ($y - 22) . 'v24M' . ($x - 26) . ' ' . ($y + 2) . 'v24M' . ($x + 20) . ' ' . ($y + 2) . 'v24M' . ($x - 4) . ' ' . ($y + 26) . "v22'/></g>";
            continue;
        }
        $b = $barrels[$i] ?? null;
        if ($b === null) {
            $o .= "<circle class='gap' cx='{$x}' cy='{$y}' r='42'/>";
            continue;
        }
        $g = $b['now'];
        [$light, $dark] = $wood[$b['cask']];
        $len = 2 * M_PI * 38;
        $o .= "<a class='cask' href='#b{$b['id']}' aria-label='" . e(still_label($b)) . ", {$g}%, " . ($b['past'] ? 'going off' : 'coming on') . "'><circle cx='{$x}' cy='{$y}' r='46' fill='{$dark}'/><circle cx='{$x}' cy='{$y}' r='38' fill='#17130F'/><circle cx='{$x}' cy='{$y}' r='33' fill='{$light}'/>"
            . "<path d='M" . ($x - 11) . ' ' . ($y - 31) . 'v62M' . ($x + 11) . ' ' . ($y - 31) . "v62' stroke='{$dark}' stroke-width='2'/>"
            . "<circle class='age" . ($b['past'] ? ' past' : ($g >= 97 ? ' best' : '')) . "' cx='{$x}' cy='{$y}' r='38' stroke-dasharray='" . round($len * $g / 100, 1) . " 400' transform='rotate(-90 {$x} {$y})'/>"
            . "<text x='{$x}' y='" . ($y + 9) . "' text-anchor='middle'>{$g}" . ($b['past'] ? '&#8595;' : ($g >= 97 ? '&#9733;' : '&#8593;')) . '</text></a>';
    }
    return $o . '</svg>';
}

/** One barrel's life as a line, with where it is on it. The dashed part is where its best should fall. */
function still_curve(array $b, int $now, int $cool): string
{
    $peak = MCC_STILL_CASKS[$b['cask']]['peak'] * 3600;
    $span = max($peak * 2.2, ($now - (int)$b['laid']) * 1.05);
    $like = ['peak' => $peak] + $b;
    $d = '';
    for ($i = 0; $i <= 40; $i++) {
        $d .= ($i ? 'L' : 'M') . ($i * 5) . ' ' . round(50 - still_grade($like, (int)($b['laid'] + $span * $i / 40), $cool) * .44, 1);
    }
    [$lo, $hi] = array_map(fn (int $p): float => round($peak * $p / 100 / $span * 200, 1), MCC_STILL_PEAK_SPREAD);
    $x = round(($now - (int)$b['laid']) / $span * 200, 1);
    return "<svg class='curve' viewBox='0 -4 206 58' aria-hidden='true'><rect x='{$lo}' y='0' width='" . ($hi - $lo) . "' height='50' class='when'/><path d='M0 50H206' class='base'/><path d='{$d}' class='line'/><circle cx='{$x}' cy='" . round(50 - $b['now'] * .44, 1) . "' r='5'/></svg>";
}

/** A stretch of time, in words: "40 min", "3 hours", or "8 to 15 hours" when there are two ends to it. */
function still_span(int $s, ?int $to = null): string
{
    $far = $to ?? $s;
    [$unit, $word] = $far < 5400 ? [60, 'min'] : ($far < 72 * 3600 ? [3600, 'hours'] : [86400, 'days']);
    $n = fn (int $x): string => (string)max(1, (int)round($x / $unit));
    return ($to !== null && $n($s) !== $n($to) ? $n($s) . ' to ' : '') . $n($far) . ' ' . $word;
}

if ($c === null) {
    $rent = still_scale(MCC_STILL_RENT, $level);
    echo "<h3>The Still</h3>{$say}<div class='cut-wrap'>" . still_cutaway(null, [], 0, $now) . "</div><p class='lede'>There is a cellar to let under a dead shop. Lay down barrels, let them age, and bottle each one before it turns.</p>
<ol class='how'><li><b>Lay down.</b> The cask decides how long a barrel climbs and how high.</li><li><b>Bottle.</b> Early is safe and cheap. Late is neither.</li><li><b>Sell.</b> Every city wants a different taste each day.</li><li><b>Stay quiet.</b> Every barrel is noticed. Too many, and the law comes at midnight.</li></ol>";
    echo $level < MCC_STILL_LEVEL ? '<p>Nobody will rent you a cellar before level ' . MCC_STILL_LEVEL . '. You are level ' . $level . '.</p>'
        : play_form('still.php', 'still', "<button class='big'>Rent it for " . money_formatter($rent) . ' a week</button>', ['do' => 'open']) . "<p class='quiet'>It will be in " . e($cities[$here] ?? '') . ', where you are standing. Barrels are laid down and bottled there; you can sell anywhere.</p>';
    echo '<h4>What they are drinking</h4>' . still_board($cities, $want, $next, $here, []);
    $h->endpage();
    exit;
}

$cool = (int)$c['cool'];
$all = still_barrels($userid);
$ageing = $loads = [];
foreach ($all as $b) {
    $b['now'] = still_grade($b, $now, $cool);
    $b['past'] = $b['state'] === 'ageing' && $now - (int)$b['laid'] > (int)$b['peak'] && $b['now'] < 97;
    $b['state'] === 'ageing' ? $ageing[] = $b : $loads[] = $b;
}
$sold = still_sold_today($userid);
$heat = still_heat($c, $now);
$places = still_places($c);
$token = request_csrf_code('still');
$home = (int)$c['city'];
$low = (int)$c['low_until'] > $now;
$lapsed = (int)$c['paid_until'] <= $now;
$inside = still_blocked(['location' => $here], $c, $now);             // why not, or null
$rent = still_scale(MCC_STILL_RENT, $level);
$chance = still_raid_chance(still_heat($c, still_midnight($now)));
$points = intdiv($heat + 50, 100);
$form = fn (string $inner, array $hidden, string $class = ''): string => play_form('still.php', 'still', $inner, $hidden, $class, $token);

echo "<h3>The Still</h3>{$say}<div class='cut-wrap'>" . still_cutaway($c, $ageing, $heat, $now) . '</div>';
if ($low) {
    echo "<p class='note'>" . ui_icon('eye') . "<span>The hatch stays shut for another <time data-left='" . ((int)$c['low_until'] - $now) . "' data-reload>" . gmdate('G:i:s', (int)$c['low_until'] - $now) . '</time>. No laying down, bottling or selling.</span></p>';
} elseif ($lapsed) {
    echo "<div class='note'>" . ui_icon('lock') . '<span>The rent has run out and the landlord has changed the lock. The barrels are still ageing behind it.</span>' . $form('<button>Pay ' . money_formatter($rent) . '</button>', ['do' => 'rent']) . '</div>';
} elseif ($home !== $here) {
    echo "<p class='note'>" . ui_icon('map') . '<span>Your cellar is in <b>' . e(city_name($home)) . '</b>. You can sell here, but the barrels are there. <a href=\'monorail.php\'>Travel</a></span></p>';
}

echo "<div class='still-two'><section class='law'><h4>Attention</h4><div class='law-n'><b>{$points}</b><span>of 100</span></div><span class='bar' style='--v:" . min(100, $points) . "%;--c:" . ($heat > 7000 ? 'var(--bad)' : ($heat > MCC_STILL_RAID_FROM * 100 ? 'var(--warn)' : 'var(--good)')) . "'><i></i></span>
<p>" . ($chance > 0 ? 'Chance of a raid at midnight: <b>' . rtrim(rtrim(number_format($chance / 100, 1), '0'), '.') . '%</b>. It would cost you ' . ['half your barrels', 'a third of your barrels', 'a fifth of your barrels'][(int)$c['door']] . ' and shut you for a day.' . ($heat >= MCC_STILL_FULL * 100 ? ' Nothing more can be laid down until it drops under ' . MCC_STILL_FULL . '.' : '')
        : 'No raid tonight as things stand. The law takes an interest over ' . MCC_STILL_RAID_FROM . '.') . " <span class='quiet'>It fades by " . (($low ? MCC_STILL_LOW_TIMES : 1) * MCC_STILL_FADE / 100) . " an hour.</span></p><div class='ways'>"
    . $form("<button class='ghost'" . ($low ? ' disabled' : '') . '>Lie low for ' . MCC_STILL_LOW_HOURS . ' hours</button><small>No work, and it fades ' . MCC_STILL_LOW_TIMES . ' times as fast</small>', ['do' => 'low'])
    . $form("<button class='ghost'" . ($c['bribed'] === $today || $heat < 100 ? ' disabled' : '') . '>Pay the captain ' . money_formatter(still_scale([MCC_STILL_BRIBE[1], MCC_STILL_BRIBE[2]], $level)) . '</button><small>' . ($c['bribed'] === $today ? 'Already paid today' : 'Takes ' . MCC_STILL_BRIBE[0] . ' off, once a day') . '</small>', ['do' => 'bribe'])
    . ($home !== $here ? $form("<button class='ghost'" . ($low || $lapsed ? ' disabled' : '') . '>Move the cellar here for ' . money_formatter(still_scale(MCC_STILL_MOVE, $level)) . '</button><small>Attention drops to ' . MCC_STILL_MOVE[2] . '; every barrel loses ' . MCC_STILL_MOVE[3] . '% on the road</small>', ['do' => 'move'])
        : "<p class='quiet'>Or pack up and move it to another city: go there first.</p>")
    . "</div></section><section class='want'><h4>What they are drinking</h4>" . still_board($cities, $want, $next, $here, $sold) . "<p class='quiet'>And what bottles go for here today: " . market_note('drink', $here) . '.</p>';

// ---- on the truck
$here_sold = $sold[$here] ?? 0;
if ($loads) {
    $loads = still_dearest($loads, $want[$here]);
    $sum = 0;
    foreach ($loads as $i => $b) {
        $sum += still_price($b, $b['now'], $want[$here][MCC_STILL_GRAINS[$b['grain']]['taste']], $here_sold + $i, $here);
    }
    echo '<h4>On the truck</h4><p class=\'quiet\'>' . count($loads) . ' of ' . still_carry($userid) . ' loads. Bottled, they keep. Each one you sell in a city lowers what the next one pays there today.</p><ul class=\'loads\'>';
    foreach ($loads as $b) {
        $t = MCC_STILL_GRAINS[$b['grain']]['taste'];
        $price = still_price($b, $b['now'], $want[$here][$t], $here_sold, $here);
        echo '<li><div><b>' . e(still_label($b)) . '</b><small>' . MCC_STILL_TASTES[$t] . ", {$b['now']}%</small></div>" . still_elsewhere($b, $b['now'], $cities, $want, $next, $sold, $here, $price)
            . $form("<button class='ghost'" . ($low ? ' disabled' : '') . '>Sell for ' . money_formatter($price) . '</button>', ['do' => 'sell', 'id' => $b['id']]) . '</li>';
    }
    echo '</ul>' . (count($loads) > 1 ? $form('<button' . ($low ? ' disabled' : '') . '>Sell all ' . count($loads) . ' here for ' . money_formatter($sum) . '</button>', ['do' => 'sell', 'all' => 1]) : '');
}
echo '</section></div>';

/** The best place to take a load, today or tomorrow, if it is not here and now. */
function still_elsewhere(array $b, int $grade, array $cities, array $want, array $next, array $sold, int $here, int $price): string
{
    $t = MCC_STILL_GRAINS[$b['grain']]['taste'];
    [$best, $where] = [$price, ''];
    foreach ($cities as $id => $name) {
        foreach ([[$want, $sold[$id] ?? 0, 'today'], [$next, 0, 'tomorrow']] as [$w, $n, $day]) {
            $p = still_price($b, $grade, $w[$id][$t], $n, (int)$id);
            if ($p > $best) {
                [$best, $where] = [$p, ($id === $here ? 'here ' : 'in ' . e($name) . ' ') . $day];
            }
        }
    }
    return "<small class='else'>" . ($where === '' ? 'Nowhere pays more' : money_formatter($best) . " {$where}") . '</small>';
}

// ---- in the cellar
echo '<h4>In the cellar</h4>';
if (!$ageing) {
    echo "<p class='quiet'>Bare shelves. Lay something down.</p>";
} else {
    echo "<ul class='barrels'>";
    foreach ($ageing as $b) {
        $age = $now - (int)$b['laid'];
        $t = MCC_STILL_GRAINS[$b['grain']]['taste'];
        [$from, $to] = array_map(fn (int $p): int => MCC_STILL_CASKS[$b['cask']]['peak'] * 36 * $p, MCC_STILL_PEAK_SPREAD);
        if (school_knows((int)$userid, 'chemistry')) {               // somebody who did chemistry at the school can tell to a few hours
            [$from, $to] = [max($from, (int)floor(((int)$b['peak'] - 5400) / 10800) * 10800), min($to, (int)ceil(((int)$b['peak'] + 5400) / 10800) * 10800)];
        }
        [$state, $tone, $when] = match (true) {
            $b['past'] => ['Going off', 'bad', 'It has had its best. Every hour costs you.'],
            $b['now'] >= 97 => ['At its best', 'gold', 'It will not get better than this.'],
            default => [$b['now'] < 40 ? 'Raw' : ($b['now'] < 80 ? 'Coming on' : 'Nearly there'), '', $from > $age ? 'At its best in ' . still_span($from - $age, $to - $age) . '.' : 'At its best within ' . still_span(max(60, $to - $age)) . '.'],
        };
        $price = still_price($b, $b['now'], $want[$here][$t], $here_sold, $here);
        echo "<li id='b{$b['id']}'><div class='what'><b>" . e(still_label($b)) . '</b><small>' . MCC_STILL_GRAINS[$b['grain']]['name'] . ', ' . strtolower(MCC_STILL_CASKS[$b['cask']]['name']) . ', ' . strtolower(MCC_STILL_PROOFS[$b['proof']]['name']) . "</small></div>" . still_curve($b, $now, $cool)
            . "<div class='how-is'><span class='tag {$tone}'>{$state}, {$b['now']}%</span><small>{$when}</small></div><div class='pays'><b>" . money_formatter($price) . '</b><small>here today</small>' . still_elsewhere($b, $b['now'], $cities, $want, $next, $sold, $here, $price) . '</div>'
            . $form("<button class='" . ($b['now'] >= 97 || $b['past'] ? '' : 'ghost') . "'" . ($inside !== null ? ' disabled' : '') . '>Bottle it</button>', ['do' => 'bottle', 'id' => $b['id']])
            . ($b['past'] || $b['now'] >= 97 ? '' : rush_button('barrel', (int)$b['id'], (int)$b['laid'] + MCC_STILL_CASKS[$b['cask']]['peak'] * 3600 - $now)) . '</li>';
    }
    echo '</ul>';
}

// ---- lay one down
if ($inside === null && count($ageing) < $places) {
    $was = ['grain' => in_choice('grain', array_keys(MCC_STILL_GRAINS), 'ash', $_POST), 'cask' => in_choice('cask', array_keys(MCC_STILL_CASKS), 'oak', $_POST), 'proof' => in_choice('proof', array_keys(MCC_STILL_PROOFS), 'straight', $_POST)];
    $pick = function (string $name, array $options, callable $line) use ($was): string {
        $o = '';
        foreach ($options as $k => $v) {
            $o .= "<label class='pick'><input type='radio' name='{$name}' value='{$k}'" . ($k === $was[$name] ? ' checked' : '') . " /><span><b>{$v['name']}</b><small>" . $line($v) . '</small></span></label>';
        }
        return $o;
    };
    $quotes = [];
    foreach (MCC_STILL_GRAINS as $g => $gv) {
        foreach (MCC_STILL_CASKS as $k => $_) {
            foreach (MCC_STILL_PROOFS as $p => $_) {
                $q = still_quote($g, $k, $p, $level);
                $quotes["{$g}-{$k}-{$p}"] = [$q['cost'], $q['top'], round((still_heat_of('lay', $p, $c) + still_heat_of('sell', $p, $c)) / 100, 1), MCC_STILL_LABELS[$g][$k]];
            }
        }
    }
    $q = $quotes[implode('-', $was)];
    $free = $places - count($ageing);
    echo "<h4 id='lay'>Lay one down</h4>" . $form("<fieldset class='grains'><legend>Grain</legend>" . $pick('grain', MCC_STILL_GRAINS, fn (array $v): string => MCC_STILL_TASTES[$v['taste']] . '. ' . money_formatter(10 * (int)round(still_scale(MCC_STILL_WORTH, $level) * $v['cost'] / 1000)))
        . '</fieldset><fieldset><legend>Cask</legend>' . $pick('cask', MCC_STILL_CASKS, fn (array $v): string => 'Best at about ' . $v['peak'] . ' hours. ' . ($v['worth'] === 100 ? 'The plain price. ' : 'Fetches ' . number_format($v['worth'] / 100, 1) . ' times that. ') . money_formatter(10 * (int)round(still_scale(MCC_STILL_WORTH, $level) * $v['cost'] / 1000)))
        . '</fieldset><fieldset><legend>Proof</legend>' . $pick('proof', MCC_STILL_PROOFS, fn (array $v): string => $v['what'])
        . "</fieldset><div class='bill' data-quotes='" . e(json_encode($quotes)) . "'><dl class='facts'><div><dt>on the label</dt><dd data-q='3'>" . e($q[3]) . "</dd></div><div><dt>at its best, in a city that is indifferent</dt><dd data-q='1'>" . money_formatter($q[1]) . "</dd></div><div><dt>attention, laid and sold</dt><dd data-q='2'>{$q[2]}</dd></div></dl><button class='big'>Lay it down<span data-q='0'>" . money_formatter($q[0]) . "</span></button><small class='quiet'>{$free} of {$places} places free</small></div>", ['do' => 'lay'], 'lay');
} elseif ($inside !== null && count($ageing) < $places) {
    echo "<p class='quiet'>{$inside}</p>";
}

// ---- the place itself
echo "<details class='place' id='place'><summary><h4>The cellar itself</h4><span>" . ($lapsed ? 'The rent is overdue' : 'Rent paid until ' . date('j F, H:i', (int)$c['paid_until'])) . '</span></summary>';
echo $form("<div><b>Rent</b><small>" . money_formatter($rent) . ' for ' . MCC_STILL_RENT[2] . " days. Two weeks ahead at most.</small></div><button class='ghost'" . ((int)$c['paid_until'] > $now + MCC_STILL_RENT[2] * 86400 ? ' disabled' : '') . '>Pay a week</button>', ['do' => 'rent'], 'work');
foreach (MCC_STILL_WORKS as $k => $w) {
    $at = (int)$c[$k];
    $of = count($w['price']);
    $price = $w['price'][$at] ?? null;
    echo $form("<div><b>{$w['name']}</b><small>{$w['what']}. Done {$at} of {$of}.</small></div><button class='ghost'" . ($price === null || $inside !== null ? ' disabled' : '') . '>' . ($price === null ? 'Finished' : money_formatter($price)) . '</button>', ['do' => 'work', 'work' => $k], 'work');
}
echo "<p class='quiet'>" . ((int)($c['wire_card'] ?? 0) > 0 ? "There is <a href='meter.php?at=back'>a card through the door</a>, signed H. Quorn." : (bypass_quiet($c) ? "The meter by the hatch is <a href='meter.php?at=back'>not turning</a>. Barrels draw " . MCC_BYPASS_QUIET . '% less attention while nobody notices.'
    : "<a href='meter.php?at=back'>The meter by the hatch</a> turns day and night, and anybody can count.")) . '</p></details>';
echo "<p class='quiet'>A bottled load can also go in by the yard of <a href='club.php'>your club</a>, and be poured there.</p>";
$h->endpage();
