<?php
declare(strict_types=1);
/**
 * The trading post: what is made here, what you carry, where it sells, when the lots come in, and how your runs went.
 * The rules and the sums are in engine/mods/Trade.php.
 */
global $db, $ir, $userid, $h, $MCC_ISLE;
require_once('globals.php');
$view = in_choice('v', ['market', 'plan', 'lots', 'runs'], 'market', $_GET);
if (!trade_homes()) {
    echo '<h3>Trading post</h3><p>There is only one city, so there is nowhere to trade with.</p>';
    $h->endpage();
    exit;
}
$said = '';
$for = in_choice('for', ['charter'], '', $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['buy', 'sell'], '', $_POST);
    $good = in_str('good', 20, '', $_POST);
    $qty = in_int('qty', 0, $_POST);
    if (!verify_csrf_code('trade', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'buy') {
        $why = trade_buy($userid, $good, $qty, null, $for);
        $said = $why === null ? play_outcome('info', 'Loaded', "<b>Bought {$qty}.</b> " . e(MCC_TRADE_GOODS[$good][0]) . ". Now <a href='monorail.php'>take them somewhere else</a>.") : play_outcome('lose', 'Not bought', e($why));
    } else {
        $r = trade_sell($userid, $good, $qty);
        $said = is_string($r) ? play_outcome('lose', 'Not sold', e($r))
            : play_outcome($r['profit'] > 0 ? 'win' : 'info', $r['profit'] > 0 ? 'Sold at a profit' : 'Sold', "<b>Sold {$qty}</b> for " . money_formatter($r['got']) . ', ' . ($r['profit'] >= 0 ? money_formatter($r['profit']) . ' more' : money_formatter(-$r['profit']) . ' less') . ' than you paid.', ['money' => $r['got']]);
    }
}
$now = time();
$me = travel_me($userid, $now);
$city = $me['location'];
$m = trade_market($userid, $now);
$cities = travel_cities(false);
$name = fn (int $id): string => e($cities[$id]['name'] ?? 'nowhere now');
$cargo = trade_cargo($userid);
$glut = fn (string $good, int $at): float => $m['glut'][$at][$good] ?? 0.0;
$cash = fn (int $n): string => ($n < 0 ? '&minus;' : '') . money_formatter(abs($n));
/** A price's last six hours as a line, and what the last one did in words. */
$trend = function (callable $price) use ($now): string {
    $p = [];
    for ($i = 12; $i >= 0; $i--) {
        $p[] = $price($now - $i * 1800);
    }
    $lo = min($p);
    $span = max(1, max($p) - $lo);
    $d = '';
    foreach ($p as $i => $v) {
        $d .= ($i === 0 ? 'M' : 'L') . ($i * 6 + 2) . ' ' . round(20 - ($v - $lo) / $span * 16, 1);
    }
    $by = $p[12] - $p[10];
    return "<span class='trend'><svg viewBox='0 0 78 24' width='78' height='24' aria-hidden='true'><path d='{$d}'/></svg><small>" . ($by === 0 ? 'steady' : ($by > 0 ? 'up $' : 'down $') . number_format(abs($by)) . ' this hour') . '</small></span>';
};
/** Where a good sells best among the cities this player may go to: [[city, price], ...], best first. */
$markets = function (string $good) use ($m, $cities, $me, $now, $glut): array {
    $out = [];
    foreach ($cities as $id => $c) {
        if ($c['level'] <= $me['level'] && $id !== ($m['homes'][$good] ?? 0)) {
            $out[] = [$id, trade_sell_price($good, $m['homes'][$good] ?? 0, $id, $now, $glut($good, $id), econ_crate($good, $id))];
        }
    }
    usort($out, fn ($a, $b) => $b[1] <=> $a[1]);
    return $out;
};
$cap = trade_room($me, $for);
$most = trade_allowance($me);
$bought = perk_used_today($userid, 'trade_units');
$token = request_csrf_code('trade');
$tab = fn (string $v, string $label): string => "<a href='trade.php" . ($v === 'market' ? '' : "?v={$v}") . "'" . ($view === $v ? " class='on' aria-current='page'" : '') . ">{$label}</a>";
$away = $me['trip'] ? 'You are on the road. You can look, but there is nobody here to deal with.' : ($me['there'] ? 'You are on your island. Your crates and the warehouse are <a href="island.php#store">there</a>.' : '');
echo "{$said}<h3>Trading post</h3><nav class='tabs' aria-label='Trading'>" . $tab('market', 'Market') . $tab('plan', 'Plan a run') . $tab('lots', 'Lots due') . $tab('runs', 'Runs') . "</nav>
<dl class='facts'><div><dt>In your pocket</dt><dd>" . money_formatter($me['money']) . "</dd></div><div><dt>Carrying</dt><dd>{$me['crates']} of {$cap}</dd></div><div><dt>Customs allowance today</dt><dd>{$bought} of {$most}</dd></div></dl>" . ($away !== '' ? "<p>{$away}</p>" : '');

if ($view === 'market') {
    $free = max(0, min($cap - $me['crates'], $most - $bought));
    if ($away === '') {
        if ($cargo) {
            echo '<h4>What you are carrying</h4>' . trade_hold($cargo, $cap) . "<ul class='goods'>";
            foreach ($cargo as $good => $c) {
                $home = $m['homes'][$good] ?? 0;
                $each = trade_sell_price($good, $home, $city, $now, $glut($good, $city), econ_crate($good, $city));
                $win = $each * $c['qty'] - $c['paid'];
                $best = $markets($good)[0] ?? null;
                echo "<li class='good own'><div class='g-what'>" . trade_good_art($good) . '<b>' . e(MCC_TRADE_GOODS[$good][0]) . "</b><small>{$c['qty']} from " . $name($home) . ', ' . money_formatter($c['paid']) . " paid" . (MCC_TRADE_GOODS[$good][4] === 'hot' ? ' <span class="tag bad">Contraband</span>' : '') . '</small></div>
                <div class="g-price"><b>' . money_formatter($each) . '</b>' . ($home === $city ? '<small>a fifth under, at home</small>' : $trend(fn ($t) => trade_sell_price($good, $home, $city, $t, $glut($good, $city), econ_crate($good, $city)))) . "</div>
                <div class='g-else'><b class='" . ($win >= 0 ? 'up' : 'down') . "'>" . ($win >= 0 ? 'Profit ' : 'Loss ') . money_formatter(abs($win)) . '</b><small>' . ($best !== null && $best[0] !== $city ? 'Best in ' . $name($best[0]) . ', ' . money_formatter($best[1]) : ($home === $city ? '' : 'Nowhere pays more right now')) . '</small></div>'
                . play_form('trade.php', 'trade', "<input type='number' name='qty' min='1' max='{$c['qty']}' value='{$c['qty']}' aria-label='How many " . e(strtolower(MCC_TRADE_GOODS[$good][0])) . " to sell' inputmode='numeric' /><button>Sell</button>", ['do' => 'sell', 'good' => $good], '', $token) . '</li>';
            }
            echo '</ul>';
        }
        echo '<h4>Made in ' . $name($city) . "</h4><ul class='goods'>";
        $made = array_keys($m['homes'], $city, true);
        foreach ($made as $good) {
            [$what, , $full, $need, $kind] = MCC_TRADE_GOODS[$good];
            $price = trade_buy_price($good, $now);
            $lot = $kind === 'lot' ? ($m['lots'][$city] ?? null) : null;
            $stock = $kind === 'lot' ? ($lot['left'] ?? 0) : $m['stock'][$good];
            $can = max(0, min($free, $stock, intdiv($me['money'], $price), $lot === null ? PHP_INT_MAX : trade_lot_share($cap) - $lot['had']));
            $list = $markets($good);
            $next = null;
            foreach ($m['schedule'] as $l) {
                $next ??= $l['good'] === $good && !$l['open'] ? $l : null;
            }
            $about = match (true) {
                $me['level'] < $need => "Opens at level {$need}",
                $lot !== null => "{$stock} left of {$lot['size']}, gone in <time data-left='" . ($lot['ends'] - $now) . "'>" . travel_clock($lot['ends'] - $now) . '</time>. ' . trade_lot_share($cap) . ' each',
                $kind === 'lot' => $next === null ? 'Nothing due' : 'Next lot at ' . date('H:i', $next['at']) . ", {$next['size']} crates",
                default => "{$stock} of {$full} on the shelf",
            };
            echo "<li class='good" . ($me['level'] < $need ? ' shut' : '') . "'><div class='g-what'>" . trade_good_art($good) . '<b>' . e($what) . '</b><small>' . $about . ($kind === 'hot' ? ' <span class="tag bad">Contraband</span>' : ($kind === 'lot' ? ' <span class="tag gold">By the lot</span>' : '')) . "</small></div>
            <div class='g-price'><b>" . money_formatter($price) . '</b>' . $trend(fn ($t) => trade_buy_price($good, $t)) . "</div>
            <details class='g-else' id='w-{$good}'><summary>" . ($list ? '<b>' . money_formatter($list[0][1]) . '</b> in ' . $name($list[0][0]) : 'No other city yet') . '</summary><ul>';
            foreach ($list as [$id, $gets]) {
                echo '<li><span>' . $name($id) . '</span><b>' . money_formatter($gets) . "</b><span class='" . ($gets > $price ? 'up' : 'down') . "'>" . ($gets > $price ? '+' : '&minus;') . money_formatter(abs($gets - $price)) . '</span></li>';
            }
            echo '</ul></details>' . ($me['level'] < $need ? "<span class='locked'>" . ui_icon('lock', 18) . "Level {$need}</span>"
                : ($stock < 1 ? "<span class='locked'>" . ($kind === 'lot' ? 'Not in' : 'Sold out') . '</span>'
                : play_form('trade.php', 'trade', "<input type='number' name='qty' min='1' max='" . max(1, $can) . "' value='" . max(1, $can) . "' aria-label='How many " . e(strtolower($what)) . " to buy' inputmode='numeric' /><button" . ($can < 1 ? ' disabled' : '') . '>Buy</button>', ['do' => 'buy', 'good' => $good, 'for' => $for], '', $token))) . '</li>';
        }
        echo '</ul>' . (!$made ? '<p>Nothing is made here. It is a good place to sell.</p>' : '') . '<p class="quiet">' . ($for === '' ? 'Leaving by charter? <a href="trade.php?for=charter">Load for its hold</a>, ' . MCC_TRAVEL_WAYS['charter']['hold'] . ' crates more than you carry by hand.'
            : 'Loading for a charter, ' . MCC_TRAVEL_WAYS['charter']['hold'] . ' crates more than you carry by hand. <a href="trade.php">Load for what you have</a>.') . ' A price drops as crates are sold into it, yours or anybody&rsquo;s, and comes back over a few hours. Contraband risks a <a href="monorail.php">customs search</a> on landing.</p>';
    }
    echo "<h4>What the other cities make</h4><p class='quiet'>What it costs there now, and what a crate of it fetches in " . $name($city) . '. No time to carry it? <a href="port.php">The Port</a> sends goods by sea.</p>';
    foreach ($cities as $id => $c) {
        $made = array_keys($m['homes'], $id, true);
        if ($id === $city || !$made) {
            continue;
        }
        echo "<details class='town' id='t-{$id}'><summary><b>" . e($c['name']) . '</b><span>' . e(implode(', ', array_map(fn ($g) => MCC_TRADE_GOODS[$g][0], $made))) . '</span></summary><table class="table"><tr><th>Goods</th><th>There</th><th>Here</th><th>A crate makes</th></tr>';
        foreach ($made as $good) {
            $buy = trade_buy_price($good, $now);
            $sell = trade_sell_price($good, $id, $city, $now, $glut($good, $city), econ_crate($good, $city));
            echo '<tr><td>' . e(MCC_TRADE_GOODS[$good][0]) . (MCC_TRADE_GOODS[$good][3] > $me['level'] ? ' <small>level ' . MCC_TRADE_GOODS[$good][3] . '</small>' : '') . '</td><td>' . money_formatter($buy) . '</td><td>' . money_formatter($sell) . '</td><td>' . $cash($sell - $buy) . '</td></tr>';
        }
        echo '</table>' . ($c['level'] > $me['level'] ? "<p class='quiet'>You cannot go there before level {$c['level']}.</p>" : ($away === '' ? "<p><a href='monorail.php?to={$id}#go'>Ways to get there</a></p>" : '')) . '</details>';
    }
} elseif ($view === 'plan') {
    $ways = ['rail' => 'Monorail', 'seat' => 'Scheduled flight', 'charter' => 'Charter'];
    if ($me['vehicle'] !== null) {
        $ways = ['own' => 'Your ' . strtolower(MCC_VEHICLES[$me['vehicle']]['name'])] + $ways;
    }
    $way = in_choice('way', array_keys($ways), (string)array_key_first($ways), $_GET);
    $from = in_int('from', $city, $_GET);
    $from = isset($cities[$from]) && $cities[$from]['level'] <= $me['level'] ? $from : $city;
    echo "<form action='trade.php' method='get' class='ask'><input type='hidden' name='v' value='plan' /><label>From<select name='from'>";
    foreach ($cities as $id => $c) {
        echo $c['level'] <= $me['level'] ? "<option value='{$id}'" . ($id === $from ? ' selected' : '') . '>' . e($c['name']) . '</option>' : '';
    }
    echo "</select></label><label>By<select name='way'>";
    foreach ($ways as $k => $label) {
        echo "<option value='{$k}'" . ($k === $way ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    echo '</select></label><button class="ghost">Work it out</button></form>';
    $routes = trade_routes($m, $me, array_map(fn ($c) => ['name' => $c['name'], 'level' => $c['level']], $cities), $from, $way, $now);
    $load = function (array $pack): string {
        $out = [];
        foreach ($pack['load'] as $good => [$n, $buy, $sell]) {
            $out[] = "<li><b>{$n}</b> " . e(strtolower(MCC_TRADE_GOODS[$good][0])) . '<span>' . money_formatter($buy) . ' &rarr; ' . money_formatter($sell) . '</span></li>';
        }
        return $out ? '<ul>' . implode('', $out) . '</ul>' : '<p class="quiet">Nothing worth loading.</p>';
    };
    $good = array_values(array_filter($routes, fn ($r) => $r['why'] === null));
    if (!$good) {
        echo '<p>There is nowhere to go from here by that road yet.</p>';
    } else {
        $r = $good[0];
        echo "<section class='best'><h4>" . ($r['profit'] > 0 ? 'Best round trip now: ' . $name($r['city']) : 'Nothing pays its way from ' . $name($from) . ' just now') . "</h4><div class='legs'><div><h5>" . $name($from) . ' to ' . $name($r['city']) . '</h5>' . $load($r['out']) . '</div><div><h5>' . $name($r['city']) . ' to ' . $name($from) . '</h5>' . $load($r['back']) . "</div></div>
        <dl class='facts'><div><dt>Likely profit</dt><dd>" . $cash($r['profit']) . '</dd></div><div><dt>There and back</dt><dd>' . travel_clock($r['seconds']) . '</dd></div><div><dt>Fares and fuel, in that profit</dt><dd>' . money_formatter($r['fares']) . '</dd></div><div><dt>Rate for an hour</dt><dd>' . $cash($r['hour']) . '</dd></div></dl>'
            . ($from === $city && $away === '' ? "<a class='btn' href='trade.php" . ($way === 'charter' ? '?for=charter' : '') . "'>Load up</a> <a class='btn ghost' href='monorail.php?to={$r['city']}#go'>Ways to get there</a>" : '') . '</section>';
        echo "<h4>The rest</h4><div class='wide'><table class='table'><tr><th>City</th><th>Miles</th><th>Time</th><th>Crates out, back</th><th>Fares</th><th>Profit</th></tr>";
        foreach (array_slice($good, 1) as $r) {
            echo '<tr><td>' . $name($r['city']) . '</td><td>' . number_format($r['miles']) . '</td><td>' . travel_clock($r['seconds']) . "</td><td>{$r['out']['crates']}, {$r['back']['crates']}</td><td>" . money_formatter($r['fares']) . '</td><td>' . $cash($r['profit']) . '</td></tr>';
        }
        foreach ($routes as $r) {
            echo $r['why'] !== null ? '<tr><td>' . $name($r['city']) . '</td><td>' . number_format($r['miles']) . "</td><td colspan='4'>" . e($r['why']) . '</td></tr>' : '';
        }
        echo '</table></div>';
    }
    echo '<p class="quiet">Worked out from today&rsquo;s prices for a full load, the money on you, and what is on the shelves at this minute. Somebody may get there first. Contraband is left out: that is a gamble, not a plan. Your allowance is ' . number_format($most) . ' crates a day, ' . number_format(max(0, $most - $bought)) . ' left.</p>';
} elseif ($view === 'lots') {
    $by = $me['vehicle'] !== null ? 'own' : 'rail';
    $long = fn (int $s): string => $s < 3600 ? max(1, (int)round($s / 60)) . ' min' : intdiv($s, 3600) . ' h ' . intdiv($s % 3600, 60) . ' min';
    $shut = $told = [];
    echo '<p>Each city has one thing that only comes in by the lot, every three hours or so. A lot is there for an hour, or until it is gone. Nobody gets more than their share: ' . trade_lot_share(trade_room($me)) . " crates of each for you, by what you can carry.</p><ul class='due'>";
    foreach ($m['schedule'] as $l) {
        if (!$l['open'] && isset($told[$l['city']])) {
            continue;                                     // the next one from each city is enough to plan by
        }
        $told[$l['city']] = !$l['open'] ?: null;
        if ($cities[$l['city']]['level'] > $me['level']) {
            $shut[$l['city']] = true;
            continue;
        }
        $at_home = $l['city'] === $city && !$me['there'];
        $fly = $at_home ? 0 : travel_quote(['money' => PHP_INT_MAX] + $me, $by, travel_miles($me['place'], $cities[$l['city']]['place']))['seconds'];
        $sell = $markets($l['good'])[0] ?? null;
        $when = $l['open'] ? "<b>In now</b><small>gone in <time data-left='" . ($l['ends'] - $now) . "'>" . travel_clock($l['ends'] - $now) . '</time></small>' : '<b>' . date('H:i', $l['at']) . '</b><small>in ' . $long($l['at'] - $now) . '</small>';
        $leave = $l['at'] - $now - $fly;
        $hint = match (true) {
            $at_home => $l['open'] ? "<a href='trade.php'>Buy</a>" : 'You are here.',
            $l['open'] => $l['ends'] - $now > $fly ? 'You can still make it: ' . $long($fly) . ' away.' : 'You would not get there in time.',
            $leave > 0 => 'Leave in ' . $long($leave) . ' to be there when it opens.',
            default => 'Leave now.',
        };
        echo '<li' . ($l['open'] ? " class='in'" : '') . "><div class='when'>{$when}</div><div><b>" . e(MCC_TRADE_GOODS[$l['good']][0]) . '</b>, ' . $name($l['city']) . '<small>' . ($l['open'] ? ($l['left'] > 0 ? "{$l['left']} of {$l['size']} left" : 'Sold out') . ($l['had'] > 0 ? ", you had {$l['had']}" : '') : "About {$l['size']} crates") . '. ' . money_formatter(trade_buy_price($l['good'], max($now, $l['at'])))
            . ($sell !== null ? ', sells for ' . money_formatter($sell[1]) . ' in ' . $name($sell[0]) . ' now' : '') . "</small></div><p>{$hint}</p></li>";
    }
    echo '</ul>' . ($shut ? '<p class="quiet">' . (count($shut) === 1 ? 'One more city has' : count($shut) . ' more cities have') . ' lots too. You will see them when you can go there.</p>' : '');
} else {
    $board = trade_board();
    echo '<h4>Best runs this week</h4>' . ($board ? '' : '<p>Nobody has landed a paying run since Monday.</p>');
    if ($board) {
        echo "<ol class='board'>";
        foreach ($board as $i => $r) {
            echo '<li' . ((int)$r['userid'] === $userid ? " class='me'" : '') . '><i>' . ($i + 1) . '</i>' . art_face_img((int)$r['userid'], 36) . "<div><a href='viewuser.php?u={$r['userid']}'>" . e($r['username']) . '</a><small>' . e((int)$r['origin'] === MCC_TRAVEL_ISLAND ? 'An island' : city_name((int)$r['origin'])) . ' to ' . $name((int)$r['city']) . ", {$r['crates']} crates</small></div><b>" . money_formatter((int)$r['profit']) . '</b></li>';
        }
        echo '</ol>';
    }
    echo '<h4>Your log</h4>';
    $runs = trade_runs($userid);
    if (!$runs) {
        echo '<p>Empty. A run is written down the first time you sell something you carried to another city. <a href="trade.php?v=plan">Plan one</a>.</p>';
    } else {
        echo "<div class='wide'><table class='table'><tr><th>When</th><th>Run</th><th>Crates</th><th>Paid</th><th>Got</th><th>Fare</th><th>Profit</th></tr>";
        foreach ($runs as $r) {
            echo '<tr><td>' . date('j M, H:i', (int)$r['at']) . '</td><td>' . ((int)$r['origin'] === MCC_TRAVEL_ISLAND ? 'Your island' : $name((int)$r['origin'])) . ' to ' . $name((int)$r['city']) . '</td><td>' . (int)$r['crates'] . '</td><td>' . money_formatter((int)$r['paid']) . '</td><td>' . money_formatter((int)$r['got']) . '</td><td>' . money_formatter((int)$r['fare']) . '</td><td><b>' . $cash((int)$r['profit']) . '</b></td></tr>';
        }
        echo '</table></div>';
    }
}
$h->endpage();
