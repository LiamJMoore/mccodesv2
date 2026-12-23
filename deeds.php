<?php
declare(strict_types=1);
/**
 * LMCodes: the houses you own and do not live in, the one you rent, and what is to let (?at=board). The rules are in engine/mods/EstateDeeds.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom();
$at = in_choice('at', ['deeds', 'board'], 'deeds', $_GET);
$now = time();
$said = '';
$houses = deed_houses();
if (isset($_POST['verf'])) {
    $do = in_choice('do', ['buy', 'sell', 'move', 'list', 'off', 'rent', 'notice'], '', $_POST);
    $id = in_int('deed', 0, $_POST);
    $will = in_int('will', 0, $_POST);
    $rent = in_int('rent', 0, $_POST);
    $days = in_int('days', 0, $_POST);
    if (!verify_csrf_code('deeds', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $was = $id > 0 ? $db->row('SELECT `will`, `owner` FROM `v4_deeds` WHERE `id` = ?', [$id]) : null;
        $name = e(deed_name((int)($was['will'] ?? $will)));
        [$why, $title, $line, $gain] = match ($do) {
            'buy' => [deed_buy($userid, $will), "The {$name} is yours", 'Somebody hands you a bunch of keys. None of them is labelled.', ['money' => -($houses[$will]['price'] ?? 0)]],
            'sell' => [deed_sell($userid, $id), "You sold the {$name}", 'They measured the windows twice.', ['money' => $houses[(int)($was['will'] ?? 0)]['price'] ?? 0]],
            'move' => [deed_move($userid, $id), "You live at the {$name}", 'Moving took all the will you had. The house you left is still yours.', []],
            'list' => [$rent > 0 ? deed_list($userid, $id, $rent, $days) : 'Say what you want for it.', "The {$name} is on the board", 'For ' . money_formatter($rent) . ' a day. You will hear when somebody takes it.', []],
            'off' => [deed_list($userid, $id, 0, 0), "The {$name} is off the board", '', []],
            'rent' => [deed_rent($userid, $id, $will, $rent, $days, isset($_POST['whole'])), "You have the {$name} for {$days} days", 'Your own house waits for you. Your fittings have come along.', ['money' => -$rent * (isset($_POST['whole']) ? $days : 1)]],
            'notice' => [deed_notice($userid, $id), 'Notice given', 'It is in writing, under the door.', []],
            default => ['Nothing was asked for.', '', '', []],
        };
        $said = $why === null ? play_outcome('win', $title, $line, $gain) : play_outcome('info', 'Not done', $why);
    }
}
$me = $db->row('SELECT `level`, `money`, `maxwill` FROM `users` WHERE `userid` = ?', [$userid]);
$lease = deed_lease($userid);
$home = deed_home($userid);
$tk = request_csrf_code('deeds');
$form = fn (string $do, string $inner, array $more = [], string $class = ''): string => play_form('deeds.php' . ($at === 'board' ? '?at=board' : ''), 'deeds', $inner, ['do' => $do] + $more, $class, $tk);
$pic = fn (int $will): string => estate_picture(deed_name($will), $houses[$will]['rank'] ?? 0, [], art_phase());
$level = (int)$me['level'];

echo '<h3>Deeds</h3>' . estate_tabs('deeds.php') . "<nav class='dd-sub' aria-label='Property'><a href='deeds.php'" . ($at === 'deeds' ? " class='on' aria-current='page'" : '') . ">What you own</a><a href='deeds.php?at=board'" . ($at === 'board' ? " class='on' aria-current='page'" : '') . '>To let</a></nav>' . $said;
if ($lease !== null) {
    $lease['told'] = (int)$lease['told'];
    echo "<section class='dd-lease'>" . $pic($lease['will']) . '<div><small>You rent</small><h4>' . e(deed_name($lease['will'])) . '</h4><p>' . ($lease['owner'] > 0 ? 'From ' . people_name($lease['owner'], (string)$lease['who']) : 'From the city') . ', at ' . money_formatter($lease['rent']) . ' a day. Yours for another ' . time_left(max(60, $lease['ends'] - $now)) . '.</p>'
        . '<p>' . ($lease['late'] > 0 ? "<b class='dd-late'>The rent is late. In " . time_left(max(60, $lease['late'] + MCC_LEASE_LATE - $now)) . ' the lock is changed.</b>' : ($lease['held'] > 0 ? money_formatter($lease['held']) . ' is paid ahead.' : 'The next day is taken from your pocket or the bank in ' . time_left(max(60, $lease['paid'] - $now)) . '.')) . ' Your own place, ' . e(deed_name($lease['own_will'])) . ', is waiting.</p>'
        . ($lease['ends'] - $now > MCC_LEASE_LEAVE ? $form('notice', "<button class='ghost'>Give a day&rsquo;s notice</button>", ['deed' => $lease['id']]) : '') . '</div></section>';
}
if ($at === 'deeds') {
    $deeds = deeds_of($userid);
    echo "<ol class='dd-list'><li class='home'>" . $pic($home) . '<div><small>Your own</small><b>' . e(deed_name($home)) . '</b><p>Will bar ' . number_format($home) . ($lease !== null ? '. Empty while you rent.' : '. You live here.') . "</p></div><div class='dd-do'><a class='btn ghost' href='estate.php'>Move house</a></div></li>";
    foreach ($deeds as $d) {
        $price = $houses[$d['will']]['price'] ?? 0;
        [$low, $fair, $high] = deed_rents($price);
        echo '<li>' . $pic($d['will']) . '<div><b>' . e(deed_name($d['will'])) . '</b><p>Will bar ' . number_format($d['will']) . '. ';
        if ($d['tenant'] !== null) {
            echo 'Let to ' . people_name($d['tenant'], (string)$d['who']) . ' at ' . money_formatter($d['rent']) . ' a day, for another ' . time_left(max(60, $d['ends'] - $now)) . '.' . ($d['late'] > 0 ? " <span class='dd-late'>The rent is late.</span>" : '');
        } else {
            echo $d['listed'] ? 'On the board at ' . money_formatter($d['rent']) . " a day, for {$d['days']} days." : 'Empty.';
        }
        echo '</p>' . ($d['earned'] > 0 ? '<p>It has brought in ' . money_formatter($d['earned']) . '.</p>' : '') . "</div><div class='dd-do'>";
        if ($d['tenant'] !== null) {
            echo $d['ends'] - $now > MCC_LEASE_NOTICE ? $form('notice', "<button class='ghost'>Give three days&rsquo; notice</button>", ['deed' => $d['id']]) : '<small>They are leaving.</small>';
        } else {
            echo $d['listed'] ? $form('off', "<button class='ghost'>Take it off the board</button>", ['deed' => $d['id']])
                : $form('list', "<label for='r{$d['id']}'>Rent a day</label><input id='r{$d['id']}' type='number' name='rent' min='{$low}' max='{$high}' value='" . ($d['rent'] > 0 ? $d['rent'] : $fair) . "' required /><select name='days' aria-label='For how long'>" . implode('', array_map(fn (int $n): string => "<option value='{$n}'" . ($n === 7 ? ' selected' : '') . ">{$n} days</option>", MCC_LEASE_DAYS)) . '</select><button>Let it</button><small>' . money_formatter($low) . ' to ' . money_formatter($high) . '</small>', ['deed' => $d['id']], 'dd-let');
            echo "<div class='dd-two'>" . ($lease === null ? $form('move', "<button class='ghost'>Move in</button>", ['deed' => $d['id']]) : '') . $form('sell', "<button class='ghost'>Sell, " . money_formatter($price) . '</button>', ['deed' => $d['id']]) . '</div>';
        }
        echo '</div></li>';
    }
    echo '</ol>';
    if (!$deeds) {
        echo '<p>That is all of it. When you move up, the house you leave stays yours, and somebody else can pay for it.</p>';
    }
    if (count($deeds) < MCC_DEEDS_MAX) {
        $buy = array_filter($houses, fn (array $x, int $w): bool => $w > 100 && $x['price'] > 0, ARRAY_FILTER_USE_BOTH);
        echo '<h4>Buy one to let</h4>' . $form('buy', "<label for='bw'>House</label><select id='bw' name='will'>" . implode('', array_map(fn (int $w, array $x): string => "<option value='{$w}'" . ($x['price'] > (int)$me['money'] ? ' disabled' : '') . '>' . e($x['name']) . ', ' . money_formatter($x['price']) . '</option>', array_keys($buy), $buy)) . '</select><button>Buy it</button>', [], 'dd-buy');
    }
    echo "<section class='hs-terms'><div><h5>What you get</h5><p>The city keeps " . MCC_RENT_TAX . '% of every rent. A house sells for what it cost, whoever has been living in it.</p></div><div><h5>If they do not pay</h5><p>They have two days. Then the lock is changed, and it is back on the board.</p></div><div><h5>If you want it back</h5><p>Three days&rsquo; notice. Nobody is put out in the night, and what they paid ahead goes back to them.</p></div></section>';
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
    echo $city ? "<h4>From the city</h4><ul class='dd-board'>" . implode('', array_map($card, $city)) . "</ul><p class='quiet'>The city always has one, and always asks the most that the board allows.</p>"
        : talk_empty('home', 'Nothing better than what you have', $level < 90 ? 'As you rise, they will let you into bigger ones.' : 'You have seen them all.');
    echo "<section class='hs-terms'><div><h5>Paying</h5><p>One day at the door, or all of it. After that each day is taken from your pocket, and then from the bank.</p></div><div><h5>Your own house</h5><p>It waits. When the lease ends you are back in it, and any fitting it has no room for goes into storage, whole.</p></div><div><h5>Leaving</h5><p>A day&rsquo;s notice, and what you paid ahead comes back.</p></div></section>";
}
$h->endpage();
