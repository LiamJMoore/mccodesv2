<?php
declare(strict_types=1);
/**
 * LMCodes: the houses you own and do not live in, the one you rent, what is to let (?at=board), and what the
 * bank lends (?at=bank). The rules are in engine/mods/EstateDeeds.php and EstateMortgage.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom();
$at = in_choice('at', ['deeds', 'board', 'bank'], 'deeds', $_GET);
$now = time();
$said = '';
$houses = deed_houses();
if (isset($_POST['verf'])) {
    $do = in_choice('do', ['buy', 'sell', 'move', 'list', 'off', 'rent', 'notice', 'borrow', 'pay', 'lodge', 'settle', 'out'], '', $_POST);
    $id = in_int('deed', 0, $_POST);
    $will = in_int('will', 0, $_POST);
    $rent = in_int('rent', 0, $_POST);
    $days = in_int('days', 0, $_POST);
    $took = 0;
    $told = '';
    if (!verify_csrf_code('deeds', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $was = $id > 0 ? $db->row('SELECT `will`, `owner` FROM `v4_deeds` WHERE `id` = ?', [$id]) : null;
        $name = e(deed_name((int)($was['will'] ?? $will)));
        [$why, $title, $line, $gain] = match ($do) {
            'buy' => [deed_buy($userid, $will), "The {$name} is yours", 'Somebody hands you a bunch of keys. None of them is labelled.', ['money' => -($houses[$will]['price'] ?? 0)]],
            'sell' => [deed_sell($userid, $id, $took), "You sold the {$name}", 'They measured the windows twice.', ['money' => $took]],
            'move' => [deed_move($userid, $id), "You live at the {$name}", 'Moving took all the will you had. The house you left is still yours.', []],
            'list' => [$rent > 0 ? deed_list($userid, $id, $rent, $days) : 'Say what you want for it.', "The {$name} is on the board", 'For ' . money_formatter($rent) . ' a day. You will hear when somebody takes it.', []],
            'off' => [deed_list($userid, $id, 0, 0), "The {$name} is off the board", '', []],
            'rent' => [deed_rent($userid, $id, $will, $rent, $days, isset($_POST['whole'])), "You have the {$name} for {$days} days", 'Your own house waits for you. Your fittings have come along.', ['money' => -$rent * (isset($_POST['whole']) ? $days : 1)]],
            'notice' => [deed_notice($userid, $id), 'Notice given', 'It is in writing, under the door.', []],
            'borrow' => [mortgage_buy($userid, $will), "The {$name} is yours, and the bank&rsquo;s", 'Move in, or let it. <a href="deeds.php">The deed</a>', ['money' => -mortgage_terms($houses[$will]['price'] ?? 0)['down']]],
            'pay' => [mortgage_pay($userid, in_int('loan', 0, $_POST), in_int('amount', 0, $_POST), $took), 'Paid', 'The clerk stamps it twice.', ['money' => -$took]],
            'lodge' => [lodger_take($userid, $id, in_int('who', 0, $_POST), $rent), 'Let', "They have moved in, with the first day's rent in an envelope.", ['money' => $rent - intdiv($rent * MCC_RENT_TAX, 100)]],
            'settle' => [lodger_settle($userid, $id, in_str('matter', 12, '', $_POST), in_int('pick', 99, $_POST), $told), 'Seen to', e((string)$told), []],
            'out' => [lodger_ask_out($userid, $id), 'They have gone', 'They folded the sheets first.', []],
            default => ['Nothing was asked for.', '', '', []],
        };
        $said = $why === null ? play_outcome('win', $title, $line, $gain) : play_outcome('info', 'Not done', $why);
    }
}
$me = $db->row('SELECT `level`, `money`, `maxwill` FROM `users` WHERE `userid` = ?', [$userid]);
$lease = deed_lease($userid);
$home = deed_home($userid);
$tk = request_csrf_code('deeds');
$form = fn (string $do, string $inner, array $more = [], string $class = ''): string => play_form('deeds.php' . ($at !== 'deeds' ? "?at={$at}" : ''), 'deeds', $inner, ['do' => $do] + $more, $class, $tk);
$pic = fn (int $will): string => estate_picture(deed_name($will), $houses[$will]['rank'] ?? 0, [], art_phase());
$level = (int)$me['level'];

echo '<h3>Deeds</h3>' . estate_tabs('deeds.php') . "<nav class='dd-sub' aria-label='Property'><a href='deeds.php'" . ($at === 'deeds' ? " class='on' aria-current='page'" : '') . ">What you own</a><a href='deeds.php?at=board'" . ($at === 'board' ? " class='on' aria-current='page'" : '') . ">To let</a><a href='deeds.php?at=bank'" . ($at === 'bank' ? " class='on' aria-current='page'" : '') . '>Mortgages</a></nav>' . $said;
if ($lease !== null) {
    $lease['told'] = (int)$lease['told'];
    echo "<section class='dd-lease'>" . $pic($lease['will']) . '<div><small>You rent</small><h4>' . e(deed_name($lease['will'])) . '</h4><p>' . ($lease['owner'] > 0 ? 'From ' . people_name($lease['owner'], (string)$lease['who']) : 'From the city') . ', at ' . money_formatter($lease['rent']) . ' a day. Yours for another ' . time_left(max(60, $lease['ends'] - $now)) . '.</p>'
        . '<p>' . ($lease['late'] > 0 ? "<b class='dd-late'>The rent is late. In " . time_left(max(60, $lease['late'] + MCC_LEASE_LATE - $now)) . ' the lock is changed.</b>' : ($lease['held'] > 0 ? money_formatter($lease['held']) . ' is paid ahead.' : 'The next day is taken from your pocket or the bank in ' . time_left(max(60, $lease['paid'] - $now)) . '.')) . ' Your own place, ' . e(deed_name($lease['own_will'])) . ', is waiting.</p>'
        . ($lease['ends'] - $now > MCC_LEASE_LEAVE ? $form('notice', "<button class='ghost'>Give a day&rsquo;s notice</button>", ['deed' => $lease['id']]) : '') . '</div></section>';
}
$loans = $at === 'board' ? [] : array_column(mortgages_of($userid, $now), null, 'deed');
if ($at === 'bank') {
    $limit = mortgage_limit($level);
    $out = array_sum(array_column($loans, 'owed'));
    foreach ($loans as $m) {
        $paid = 100 - intdiv($m['owed'] * 100, max(1, $m['borrowed']));
        echo "<section class='dd-lease'>" . $pic($m['will']) . '<div><small>' . ($m['deed'] === 0 ? 'Where you live' : 'One of your deeds') . '</small><h4>' . e(deed_name($m['will'])) . "</h4><span class='bar'><i style='--v:" . max(0, $paid) . "%'></i></span><p>" . money_formatter($m['owed']) . ' of ' . money_formatter($m['borrowed']) . ' to go, and ' . money_formatter($m['interest']) . ' of interest so far this week.</p><p>'
            . ($m['missed'] > 0 ? "<b class='dd-late'>" . ($m['missed'] > 1 ? 'The last letter has come. ' : 'You have missed one. ') . money_formatter($m['weekly']) . ' in ' . time_left(max(60, $m['due'] - $now)) . ($m['missed'] > 1 ? ', or the bank sells it.' : '.') . '</b>' : 'The next ' . money_formatter($m['weekly']) . ' is taken from your pocket or the bank in ' . time_left(max(60, $m['due'] - $now)) . '.') . '</p>'
            . $form('pay', amount_field('amount', min((int)$me['money'], $m['all']), 'Pay some now', ['A week' => min($m['weekly'], $m['all']), 'All of it' => $m['all']], '$', "l{$m['id']}") . '<button>Pay</button>', ['loan' => $m['id']], 'dd-pay') . '</div></section>';
    }
    $bar = mortgage_bars($userid, $level, $now);
    echo "<p class='lede'>" . MCC_MORTGAGE_DOWN . '% at the desk, the rest over ' . MCC_MORTGAGE_WEEKS . ' weeks, and ' . MCC_MORTGAGE_RATE / 10 . '% a week on what is still owed. ' . ($limit > 0 ? "At level {$level} the bank lends you " . money_formatter($limit) . ' in all' . ($out > 0 ? ', and ' . money_formatter(max(0, $limit - $out)) . ' more of that now' : '') . '.' : '') . '</p>';
    if ($bar !== null) {
        echo talk_empty('bank', 'Not today', $bar);
    } else {
        $cards = '';
        foreach (array_reverse($houses, true) as $w => $x) {
            $t = mortgage_terms($x['price']);
            if ($w <= 100 || $x['price'] < 1 || $w > family_will_cap($level) || $t['loan'] > $limit - $out) {
                continue;
            }
            $short = $t['down'] - (int)$me['money'];
            $cards .= '<li>' . $pic($w) . '<div><b>' . e($x['name']) . '</b><p>Will bar ' . number_format($w) . ', ' . money_formatter($x['price']) . "</p><span class='dd-rent'><strong>" . money_formatter($t['down']) . '</strong> now</span><p>Then ' . money_formatter($t['week']) . ' the first week, and a little less every week after.</p>'
                . $form('borrow', '<button' . ($short > 0 ? ' disabled' : '') . '>Sign for it</button>' . ($short > 0 ? '<small>' . money_formatter($short) . ' short</small>' : ''), ['will' => $w]) . '</div></li>';
        }
        echo $cards !== '' ? "<ul class='dd-board'>{$cards}</ul>" : talk_empty('bank', 'Nothing in the window', 'The bank does not lend on a bigger house than people of your level live in, or more than you could pay back.');
    }
    echo "<section class='hs-terms'><div><h5>Paying it off</h5><p>Any day, any sum, and nothing extra for being early. You pay interest only for the days you had the money.</p></div><div><h5>If you miss a week</h5><p>Three days, and 1% more. Then a last letter and three more. Then the bank sells the house for " . MCC_MORTGAGE_SALE . '% of its price, takes what it is owed, and gives you the rest.</p></div><div><h5>Until then</h5><p>Live in it, or let it. You cannot sell it.</p></div></section>';
} elseif ($at === 'deeds') {
    $deeds = deeds_of($userid);
    $lodgings = $deeds ? lodgings_of($userid) : [];
    $often = fn (string $kind): string => ['safe' => 'Never late', 'steady' => 'Late about one day in ' . (int)round(100 / MCC_LODGE_LATE['steady']), 'loud' => 'Late about one day in ' . (int)round(100 / MCC_LODGE_LATE['loud']) . ', and might go without paying'][$kind];
    // whoever lives in a house, or has asked to
    $lodger = function (array $d, array $l) use ($form, $now, $often): string {
        if ($l['resident'] !== null) {
            $m = $l['matter'] !== '' ? (lodger_words('matters')[$l['matter']] ?? null) : null;
            if ($m === null || $l['who'] === null) {
                return '';
            }
            $say = strtr(e($m[2]), ['{n}' => e(guest_short(resident_plain($l['who']['name']))), '{h}' => 'the ' . e(deed_name($d['will']))]);
            $out = "<section class='dd-ask matter'><h5>" . e($m[1]) . "</h5><p>{$say}</p><ul>";
            foreach ($m[3] as $i => $c) {
                $out .= '<li>' . $form('settle', "<button class='" . ($i === 0 ? '' : 'ghost') . "'>" . e(strtr($c[0], ['{n}' => guest_short(resident_plain($l['who']['name']))])) . '</button><small>' . e(lodger_means($c, $l['rent'])) . '</small>', ['deed' => $d['id'], 'matter' => $l['matter'], 'pick' => $i]) . '</li>';
            }
            return $out . '</ul><p class="quiet">Say nothing for ' . time_left(max(60, $l['matter_at'] + MCC_LODGE_ANSWER - $now)) . ', and it counts as the last answer.</p></section>';
        }
        if (!$d['listed'] || $d['tenant'] !== null || !$l['asks']) {
            return '';
        }
        $out = "<section class='dd-ask'><h5>" . (count($l['asks']) > 1 ? 'Residents who have asked' : 'A resident has asked') . "</h5><ol>";
        foreach ($l['asks'] as $a) {
            $kind = lodger_kind($a['h']);
            $out .= '<li>' . art_face_img((int)$a['r'], 64) . "<div><b><a href='viewuser.php?u=" . (int)$a['r'] . "'>" . e($a['who']['name']) . '</a></b> <small>' . e($a['who']['trade']) . '</small><p>' . ($a['b'] ? 'Has lived here before, and would like to again. ' : '') . e(lodger_words('habits')[$a['h']][1] ?? '') . "</p></div><div class='dd-offer'><strong>" . money_formatter($a['p']) . "</strong> a day, {$a['d']} days<small>" . $often($kind) . '.</small></div>'
                . $form('lodge', "<button class='ghost' aria-label='Let it to " . e($a['who']['name']) . "'>Let it to them</button>", ['deed' => $d['id'], 'who' => $a['r'], 'rent' => $a['p']]) . '</li>';
        }
        return $out . '</ol><p class="quiet">Others will ask in ' . time_left(max(3600, $l['asked'] + MCC_LODGE_ASKS - $now)) . '. The house stays on the board, and a player who wants it has it at once.</p></section>';
    };
    echo "<ol class='dd-list'><li class='home'>" . $pic($home) . '<div><small>Your own</small><b>' . e(deed_name($home)) . '</b><p>Will bar ' . number_format($home) . ($lease !== null ? '. Empty while you rent.' : '. You live here.') . (isset($loans[0]) ? ' ' . money_formatter($loans[0]['owed']) . ' of it is the bank&rsquo;s.' : '') . "</p></div><div class='dd-do'><a class='btn ghost' href='estate.php'>Move house</a></div></li>";
    foreach ($deeds as $d) {
        $price = $houses[$d['will']]['price'] ?? 0;
        [$low, $fair, $high] = deed_rents($price);
        echo '<li>' . $pic($d['will']) . '<div><b>' . e(deed_name($d['will'])) . '</b><p>Will bar ' . number_format($d['will']) . '. ';
        if ($d['tenant'] !== null) {
            echo 'Let to ' . people_name($d['tenant'], (string)$d['who']) . ' at ' . money_formatter($d['rent']) . ' a day, for another ' . time_left(max(60, $d['ends'] - $now)) . '.' . ($d['late'] > 0 ? " <span class='dd-late'>The rent is late.</span>" : '');
        } else {
            $l = $lodgings[$d['id']] ?? null;
            $in = $l !== null && $l['resident'] !== null;
            echo $in ? 'Let to ' . ($l['who'] !== null ? "<a href='viewuser.php?u={$l['resident']}'>" . e($l['who']['name']) . '</a>' . ($l['who']['trade'] !== '' ? ', ' . e(lcfirst($l['who']['trade'])) : '') : 'somebody who has left') . ', at ' . money_formatter($l['rent']) . ' a day, for another ' . time_left(max(60, $l['ends'] - $now)) . '.'
                . ($l['owes'] > 0 ? " <span class='dd-late'>They owe you " . money_formatter($l['owes']) . '.</span>' : '') . ' ' : '';
            echo $d['listed'] ? ($in ? 'Still on the board for players, at ' : 'On the board at ') . money_formatter($d['rent']) . " a day, for {$d['days']} days." : ($in ? 'Off the board.' : 'Empty.');
        }
        echo '</p>' . (isset($loans[$d['id']]) ? "<p><a href='deeds.php?at=bank'>" . money_formatter($loans[$d['id']]['owed']) . ' of it is the bank&rsquo;s</a>.</p>' : '') . ($d['earned'] > 0 ? '<p>It has brought in ' . money_formatter($d['earned']) . '.</p>' : '') . "</div><div class='dd-do'>";
        if ($d['tenant'] !== null) {
            echo $d['ends'] - $now > MCC_LEASE_NOTICE ? $form('notice', "<button class='ghost'>Give three days&rsquo; notice</button>", ['deed' => $d['id']]) : '<small>They are leaving.</small>';
        } else {
            echo ($lodgings[$d['id']]['resident'] ?? null) !== null ? $form('out', "<button class='ghost'>Ask them to go</button>", ['deed' => $d['id']]) : '';
            echo $d['listed'] ? $form('off', "<button class='ghost'>Take it off the board</button>", ['deed' => $d['id']])
                : $form('list', "<label for='r{$d['id']}'>Rent a day</label><input id='r{$d['id']}' type='number' name='rent' min='{$low}' max='{$high}' value='" . ($d['rent'] > 0 ? $d['rent'] : $fair) . "' required /><select name='days' aria-label='For how long'>" . implode('', array_map(fn (int $n): string => "<option value='{$n}'" . ($n === 7 ? ' selected' : '') . ">{$n} days</option>", MCC_LEASE_DAYS)) . '</select><button>Let it</button><small>' . money_formatter($low) . ' to ' . money_formatter($high) . '</small>', ['deed' => $d['id']], 'dd-let');
            echo "<div class='dd-two'>" . ($lease === null ? $form('move', "<button class='ghost'>Move in</button>", ['deed' => $d['id']]) : '') . (isset($loans[$d['id']]) ? '' : $form('sell', "<button class='ghost'>Sell, " . money_formatter($price) . '</button>', ['deed' => $d['id']])) . '</div>';
        }
        echo '</div>' . (isset($lodgings[$d['id']]) ? $lodger($d, $lodgings[$d['id']]) : '') . '</li>';
    }
    echo '</ol>';
    if (!$deeds) {
        echo '<p>That is all of it. When you move up, the house you leave stays yours, and somebody else can pay for it.</p>';
    }
    if (count($deeds) < MCC_DEEDS_MAX) {
        $buy = array_filter($houses, fn (array $x, int $w): bool => $w > 100 && $w !== MCC_ROCK_WILL && $x['price'] > 0, ARRAY_FILTER_USE_BOTH);
        echo '<h4>Buy one to let</h4>' . $form('buy', "<label for='bw'>House</label><select id='bw' name='will'>" . implode('', array_map(fn (int $w, array $x): string => "<option value='{$w}'" . ($x['price'] > (int)$me['money'] ? ' disabled' : '') . '>' . e($x['name']) . ', ' . money_formatter($x['price']) . '</option>', array_keys($buy), $buy)) . '</select><button>Buy it</button>', [], 'dd-buy');
    }
    echo "<section class='hs-terms'><div><h5>What you get</h5><p>The city keeps " . MCC_RENT_TAX . '% of every rent. A house sells for what it cost, whoever has been living in it.</p></div><div><h5>If they do not pay</h5><p>They have two days. Then the lock is changed, and it is back on the board.</p></div><div><h5>If you want it back</h5><p>Three days&rsquo; notice. Nobody is put out in the night, and what they paid ahead goes back to them.</p></div><div class="wide"><h5>Residents</h5><p>If no player has taken a house after ' . intdiv(MCC_LODGE_WAIT, 3600) . ' hours on the board, residents of the city ask about it. They pay less than any player would, and at your level ' . money_formatter(lodger_cap($level)) . ' a day at the most, all your houses together. Sell the house or move in, and they go the same day.</p></div></section>';
} else {
    $reach = deed_reach($level);
    [$players, $city] = deed_board($userid, (int)$me['maxwill'], $reach);
    people_prime(array_column($players, 'owner'));
    echo "<p class='lede'>A house for a week, with its will bar and its rooms, for a good deal less than it costs. At level {$level} they will let you have anything up to " . e(deed_name($reach)) . ', will bar ' . number_format($reach) . '.</p>';
    $card = function (array $d) use ($pic, $form, $lease, $me): string {
        $short = $d['rent'] - (int)$me['money'];
        return '<li>' . $pic($d['will']) . '<div><b>' . e(deed_name($d['will'])) . '</b><p>Will bar ' . number_format($d['will']) . ', ' . hide_rooms($d['will']) . ' rooms. ' . ($d['owner'] > 0 ? 'From ' . people_name($d['owner'], (string)$d['who']) : 'From the city') . "</p><span class='dd-rent'><strong>" . money_formatter($d['rent']) . "</strong> a day, {$d['days']} days</span>"
            . ($lease !== null ? '' : $form('rent', '<button' . ($short > 0 ? ' disabled' : '') . ">Take it</button><label><input type='checkbox' name='whole' value='1' /> Pay all " . money_formatter($d['rent'] * $d['days']) . ' now</label>', ['deed' => $d['id'], 'will' => $d['will'], 'rent' => $d['rent'], 'days' => $d['days']])) . '</div></li>';
    };
    echo $players ? "<h4>From players</h4><ul class='dd-board'>" . implode('', array_map($card, $players)) . '</ul>' : '';
    echo $city ? "<h4>From the city</h4><ul class='dd-board'>" . implode('', array_map($card, $city)) . "</ul><p class='quiet'>The city always has one, and always asks the most that the board allows. The great houses it only sells.</p>"
        : talk_empty('home', 'Nothing better than what you have', $level < 90 ? 'As you rise, they will let you into bigger ones.' : 'You have seen them all.');
    echo "<section class='hs-terms'><div><h5>Paying</h5><p>One day at the door, or all of it. After that each day is taken from your pocket, and then from the bank.</p></div><div><h5>Your own house</h5><p>It waits. When the lease ends you are back in it, and any fitting it has no room for goes into storage, whole.</p></div><div><h5>Leaving</h5><p>A day&rsquo;s notice, and what you paid ahead comes back.</p></div></section>";
}
$h->endpage();
