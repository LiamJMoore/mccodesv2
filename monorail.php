<?php
declare(strict_types=1);
/**
 * Travel: the line and its stops, or the journey under way. The rules are in engine/mods/Travel.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_code('travel', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $why = travel_start($userid, in_int('to', 0, $_POST));
        $said = $why === null ? '' : play_outcome('lose', 'You are not going anywhere', e($why));
    }
}
$clock = fn (int $s): string => intdiv($s, 60) . ':' . str_pad((string)($s % 60), 2, '0', STR_PAD_LEFT);
$vehicle = vehicle_of($userid);
$trip = travel_of($userid);
if ($trip !== null) {
    $left_at = (int)$db->value('SELECT `left_at` FROM `v3_travel` WHERE `userid` = ?', [$userid], time());
    $from = (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = ?', [$userid]);
    $gone = (int)round(max(0, min(1, 1 - $trip['left'] / max(1, $trip['arrives'] - $left_at))) * 100);
    // the carriage faces the way it is going; which one depends on what the player drives
    $ride = match ($vehicle) {
        null => "<path class='r-body' d='M4 8h118q24 2 34 20v6H4z'/><path class='r-lit' d='M12 13h18v10H12zM36 13h18v10H36zM60 13h18v10H60zM84 13h18v10H84zM110 13h12q14 1 21 10h-33z'/><path class='r-dark' d='M4 27h151v3H4zM18 34h22v5H18zM106 34h22v5h-22z'/>",
        'bike' => "<path class='r-dark' d='M50 21a9 9 0 100 18 9 9 0 000-18zM100 21a9 9 0 100 18 9 9 0 000-18z'/><path class='r-body' d='M48 28l10-8h22l8-6h8l8 16h-6l-6-9-14 13H66z'/><path class='r-lit' d='M97 15h6v5h-6z'/>",
        'jet' => "<path class='r-body' d='M8 4h10l14 14h84q24 2 36 10-10 6-30 6H34Q18 32 8 4z'/><path class='r-dark' d='M62 26h34l-26 13H52z'/><path class='r-lit' d='M48 21h6v4h-6zM62 21h6v4h-6zM76 21h6v4h-6zM90 21h6v4h-6zM112 20h12q8 2 12 5h-24z'/>",
        default => "<path class='r-body' d='M20 34V24l22-4 14-10h34l18 11 32 4q6 1 6 9z'/><path class='r-lit' d='M58 13h12v7H48zM74 13h15l11 7H74zM139 26h6v4h-6z'/><path class='r-dark' d='M48 25a8 8 0 100 16 8 8 0 000-16zM118 25a8 8 0 100 16 8 8 0 000-16z'/>",
    };
    echo "<section class='journey' style='--gone:{$gone}%;--left:{$trip['left']}s'>
    <h3>On your way to " . e($trip['cityname']) . "</h3>
    <div class='crossing' aria-hidden='true'>
      <div class='end' style=\"background-image:url('" . art_city_url($from) . "')\"></div>
      <div class='end' style=\"background-image:url('" . art_city_url($trip['dest']) . "')\"></div>
      <div class='rail" . ($vehicle === 'jet' ? ' air' : ($vehicle === null ? '' : ' road')) . "'><svg class='ride' viewBox='0 0 160 40' width='160' height='40'>{$ride}</svg></div>
    </div>
    <div class='ends'><span>From<b>" . e(city_name($from)) . "</b></span><span class='eta'>Arriving in<time data-left='{$trip['left']}' data-reload>" . $clock($trip['left']) . "</time></span><span>To<b>" . e($trip['cityname']) . "</b></span></div>
    <p>Nobody can touch you on the way, and the city waits until you get there. You can still read your <a href='mailbox.php'>mail</a>, your <a href='events.php'>events</a> and the <a href='forums.php'>forums</a>.</p>
    " . rush_button('travel', 0, $trip['left']) . "<a class='btn ghost' href='monorail.php'>Check again</a></section>";
    $h->endpage();
    exit;
}
$me = $db->row('SELECT `location`, `money` FROM `users` WHERE `userid` = ?', [$userid]);
$here = (int)$me['location'];
$seconds = $vehicle === null ? MCC_TRAVEL_SECONDS : MCC_VEHICLES[$vehicle]['seconds'];
$short = $vehicle === null ? MCC_TRAVEL_FARE - (int)$me['money'] : 0;
$stuck = (int)$ir['jail'] > 0 ? 'jail' : ((int)$ir['hospital'] > 0 ? 'hospital' : '');
echo "{$said}<h3>Travel Agency</h3><p class='lede'>" . ($vehicle === null
    ? "Every stop is one ride away. <a href='vehicles.php'>Your own vehicle</a> is quicker and needs no ticket."
    : 'You are driving your ' . strtolower(e(MCC_VEHICLES[$vehicle]['name'])) . ", so there is no ticket to buy. <a href='vehicles.php'>Garage</a>") . "</p>
<dl class='facts'><div><dt>" . ($vehicle === null ? 'A ticket' : 'Fare') . '</dt><dd>' . ($vehicle === null ? money_formatter(MCC_TRAVEL_FARE) : 'None') . "</dd></div><div><dt>Each journey, minutes</dt><dd>" . $clock($seconds) . '</dd></div></dl>';
if ($stuck !== '') {
    echo "<p><b>You cannot travel from {$stuck}.</b></p>";
} elseif ($short > 0) {
    echo '<p><b>You are ' . money_formatter($short) . ' short of a ticket.</b></p>';
}
$token = request_csrf_code('travel');
$stops = $db->all('SELECT `c`.`cityid`, `c`.`cityname`, `c`.`citydesc`, `c`.`cityminlevel`, (SELECT COUNT(*) FROM `users` AS `u` WHERE `u`.`location` = `c`.`cityid` AND `u`.`user_level` <> 0) AS `people` FROM `cities` AS `c` ORDER BY `c`.`cityminlevel`, `c`.`cityid`');
// the line wanders: each stop has its own place across the track, and the track joins them up
$x = array_map(fn ($c) => art_random((int)$c['cityid'] * 41 + 3)(0, 1) === 1 ? 46 : 18, $stops);
echo "<ol class='line'>";
foreach ($stops as $i => $c) {
    $id = (int)$c['cityid'];
    $mid = $x[$i];
    $up = $i > 0 ? intdiv($x[$i - 1] + $mid, 2) : $mid;
    $down = $i < count($stops) - 1 ? intdiv($x[$i + 1] + $mid, 2) : $mid;
    $path = ($i > 0 ? "M{$up} 0L{$mid} 22" : "M{$mid} 50") . ($i < count($stops) - 1 ? "V78L{$down} 100" : 'V50');
    $far = (int)$c['cityminlevel'] > (int)$ir['level'];
    $go = $id === $here ? "<b class='you-are'>You are here</b><a class='btn ghost' href='explore.php'>Look around</a>"
        : ($far ? "<span class='locked'>" . ui_icon('lock', 18) . "Level too low</span><small>Opens at level {$c['cityminlevel']}</small>"
        : play_form('monorail.php', 'travel', "<button" . ($short > 0 || $stuck !== '' ? ' disabled' : '') . ">Go<span class='vh'> to " . e($c['cityname']) . '</span></button>', ['to' => $id], '', $token)
            . '<small>' . ($vehicle === null ? money_formatter(MCC_TRAVEL_FARE) . ', ' : '') . intdiv($seconds, 60) . ' min</small>');
    echo "<li class='" . ($id === $here ? 'here' : ($far ? 'far' : '')) . "'><div class='track' style='--x:{$mid}px'><svg viewBox='0 0 64 100' preserveAspectRatio='none' aria-hidden='true'><path d='{$path}'/></svg><i></i></div>
    <div class='stop-art' style=\"background-image:url('" . art_city_url($id) . "')\"></div>
    <div class='stop-what'><h4>" . e($c['cityname']) . '</h4><p>' . e($c['citydesc']) . '</p><small>' . number_format((int)$c['people']) . ((int)$c['people'] === 1 ? ' player' : ' players') . " there. Level {$c['cityminlevel']} and up.</small></div>
    <div class='stop-go'>{$go}</div></li>";
}
echo '</ol>';
$h->endpage();
