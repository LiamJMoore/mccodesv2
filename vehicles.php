<?php
declare(strict_types=1);
/**
 * The garage and the hangar: a vehicle of your own. The rules are in engine/mods/Travel.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['buy', 'sell', 'fit'], '', $_POST);
    if (!verify_csrf_code('garage', in_str('verf', 64, '', $_POST)) || $do === '') {
        $said = play_expired();
    } elseif ($do === 'buy') {
        $key = in_str('vehicle', 20, '', $_POST);
        $why = vehicle_buy($userid, $key);
        $said = $why === null ? play_outcome('jackpot', 'The keys are yours', 'One ' . strtolower(e(MCC_VEHICLES[$key]['name'])) . ", tank full. <a href='monorail.php'>Go somewhere</a>") : play_outcome('lose', 'Not bought', e($why));
    } elseif ($do === 'fit') {
        $why = vehicle_fit($userid);
        $said = $why === null ? play_outcome('win', 'Nobody will find it', 'Unless they know where to look. The chance of a search is down by ' . (100 - MCC_CUSTOMS_FITTED) . '%.') : play_outcome('lose', 'Not fitted', e($why));
    } else {
        $paid = vehicle_sell($userid);
        $said = $paid > 0 ? play_outcome('win', 'Sold', 'They drove it away before you had counted it.', ['money' => $paid]) : play_outcome('lose', 'You have nothing to sell');
    }
}
$me = travel_me($userid);
$mine = $me['vehicle'];
$token = request_csrf_code('garage');
$credit = $mine === null ? 0 : vehicle_resale($mine);
/** What a journey takes: one figure on the road, a short hop and a long one in the air. */
$pace = function (array $v): string {
    if (!isset($v['pace'])) {
        return travel_clock($v['seconds']);
    }
    $at = fn (int $miles): string => travel_clock((int)round($v['seconds'] + $v['pace'] * $miles / 100));
    return $at(150) . ' to ' . $at($v['range'] > 0 ? $v['range'] : 750);
};
$facts = fn (array $v): string => '<dl><div><dt>Any journey</dt><dd>' . $pace($v) . '</dd></div><div><dt>Hold</dt><dd>' . ($v['hold'] > 0 ? "+{$v['hold']} crates" : 'None') . '</dd></div><div><dt>Fuel</dt><dd>'
    . (isset($v['fuel']) ? '$' . number_format($v['fuel'], 2) . ' a mile' : 'None') . '</dd></div><div><dt>Reach</dt><dd>' . (isset($v['pace']) ? ($v['range'] > 0 ? number_format($v['range']) . ' miles' : 'Anywhere') : 'Every city') . '</dd></div></dl>';
$draw = fn (string $key): string => "<svg class='ride' viewBox='0 0 160 46' aria-hidden='true'>" . vehicle_side($key) . '</svg>';
echo "{$said}<h3>Garage and hangar</h3><p class='lede'>Your own way out of town: no ticket, less waiting, and somewhere to put the crates.</p>";
if ($mine !== null) {
    $v = MCC_VEHICLES[$mine];
    echo "<section class='bay" . (vehicle_flies($mine) ? ' strip' : '') . "'>" . $draw($mine) . '<div><h4>Your ' . strtolower(e($v['name'])) . "</h4>" . $facts($v) . "<div class='does'><a class='btn' href='monorail.php'>Go somewhere</a>"
        . play_form('vehicles.php', 'garage', "<button class='ghost'>Sell for " . money_formatter($credit) . '</button>', ['do' => 'sell'], '', $token) . '</div>';
    echo $me['fitted'] ? "<p class='quiet'>There is a hidden compartment in it. It cuts the chance of a customs search by " . (100 - MCC_CUSTOMS_FITTED) . '%, and goes with the vehicle.</p>'
        : "<div class='fit'><p>A hidden compartment cuts the chance of a customs search by " . (100 - MCC_CUSTOMS_FITTED) . '%. It goes with the vehicle when you trade it in.</p>'
            . play_form('vehicles.php', 'garage', "<button class='ghost'" . ($me['money'] < vehicle_fit_price($mine) ? ' disabled' : '') . '>Build one in, ' . money_formatter(vehicle_fit_price($mine)) . '</button>', ['do' => 'fit'], '', $token) . '</div>';
    echo '</div></section>';
}
foreach (['On the road' => false, 'In the air' => true] as $title => $air) {
    echo "<h4>{$title}</h4><p class='quiet'>" . ($air ? 'The time and the fuel go by the distance.' : 'The same time to every city. The monorail takes ' . travel_clock(MCC_TRAVEL_SECONDS) . ' and ' . money_formatter(MCC_TRAVEL_FARE) . '.') . "</p><ul class='lot'>";
    foreach (MCC_VEHICLES as $key => $v) {
        if (vehicle_flies($key) !== $air) {
            continue;
        }
        $net = $v['price'] - $credit;
        $short = $net - $me['money'];
        echo "<li>" . $draw($key) . '<div><h5>' . e($v['name']) . '</h5><p>' . e($v['line']) . '</p>' . $facts($v) . "</div><div class='price'><b>" . money_formatter($v['price']) . '</b>'
            . ($key === $mine ? "<span class='tag gold'>Yours</span>" : play_form('vehicles.php', 'garage', '<button' . ($short > 0 ? ' disabled' : '') . '>' . ($net === 0 ? 'Swap, even' : ($net > 0 ? ($credit > 0 ? 'Swap for ' : 'Buy for ') . money_formatter($net) : 'Swap, ' . money_formatter(-$net) . ' back')) . '</button>', ['do' => 'buy', 'vehicle' => $key], '', $token)
                . ($short > 0 ? '<small>You are ' . money_formatter($short) . ' short.</small>' : '')) . '</div></li>';
    }
    echo '</ul>';
}
echo '<p class="quiet">You own one vehicle at a time. Buying another trades yours in at ' . MCC_VEHICLE_RESALE_PERCENT . '% of its price. Nothing to buy yet? A <a href="monorail.php">seat or a charter</a> flies the same routes.</p>';
$h->endpage();
