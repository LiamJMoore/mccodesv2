<?php
declare(strict_types=1);
/**
 * Heat: how much the law wants you, what it is worth, and how to cool off. The work is in engine/mods/Heat.php.
 */
$macropage = 'heat.php';
global $db, $ir, $userid, $h;
require_once('globals.php');
$id = (int)$userid;
$said = '';
if (isset($_POST['do'])) {
    if (!verify_csrf_code('heat', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $do = in_choice('do', ['low', 'plates', 'pay'], '', $_POST);
        $free = (int)$ir['jail'] <= 0 && (int)$ir['hospital'] <= 0 && empty($GLOBALS['MCC_TRIP']);
        $why = !$free ? 'Not from here.' : match ($do) { 'low' => heat_lie_low($id), 'plates' => heat_plates($id), 'pay' => heat_payoff($id), default => 'There is no such trick.' };
        $said = $why !== null ? play_outcome('info', 'Not now', e($why)) : play_outcome('win', ...['low' => ['Curtains drawn', 'You cool ' . MCC_HEAT_LOW_TIMES . ' times as fast for ' . MCC_HEAT_LOW_HOURS . ' hours, or until you do something about it.'],
            'plates' => ['Different plates', 'Same car. It has never been here before in its life.'], 'pay' => ['The file is missing', 'Sergeant Quill put his tea down on it. He cannot think where.']][$do]);
    }
    player_refresh();
}
$f = heat_facts($id);
$row = $f['row'];
$n = $f['level'];
$level = (int)$ir['level'];
$now = time();
$token = request_csrf_code('heat');
$next = MCC_HEAT_LEVELS[$n + 1] ?? null;
$chance = MCC_CHASE_CHANCE[$n] ?? 0;
echo "<h3>Heat</h3>{$said}<div class='hot'><section class='now h{$n}'>" . heat_lamp($n, 150) . '<div><h4>' . MCC_HEAT_NAMES[$n] . '</h4><p>'
    . ['Walk where you like. It will not last.', 'One constable has written down your hat.', 'They are showing people a drawing. It is not a good drawing.', 'They have got the nose right. Crimes pay better, and so does running.', 'You have started going home by a different road each night.', 'Children are playing at being you. Every job pays more, and every job could end in a chase.'][$n] . '</p></div></section>';
echo "<div class='scale' role='img' aria-label='" . round($f['points']) . " points of 100'><i style='--v:" . round($f['points'], 1) . "%'></i>";
foreach (MCC_HEAT_LEVELS as $l => $from) {
    echo "<b style='left:{$from}%'" . ($l <= $n ? " class='on'" : '') . ">{$l}</b>";
}
echo '</div>';
$clock = function (float $hours): string {
    $m = (int)ceil($hours * 60);
    return $m >= 60 ? intdiv($m, 60) . ' h ' . ($m % 60) . ' min' : "{$m} min";
};
echo "<dl class='means'><div><dt>Crimes and streets pay</dt><dd>" . (MCC_HEAT_PAY[$n] ? '+' . MCC_HEAT_PAY[$n] . '%' : 'the usual') . '</dd></div><div><dt>Each risky thing you do starts a chase</dt><dd>'
    . ($level < MCC_CHASE_LEVEL ? 'never, before level ' . MCC_CHASE_LEVEL : (isset($f['boons']['dot']) ? 'not while Dot has the lines crossed' : ($chance ? "{$chance} times in 100" : 'not yet'))) . '</dd></div><div><dt>Cold again in</dt><dd>';
$fade = MCC_HEAT_FADE * weather_at((int)$ir['location'])['fade'] / 100;       // as long as this weather holds
$cool = $f['points'] / $fade;
if ($f['low']) {
    $low = ($f['low'] - $now) / 3600;
    $cool = $f['points'] <= $low * $fade * MCC_HEAT_LOW_TIMES ? $cool / MCC_HEAT_LOW_TIMES : $low + ($f['points'] - $low * $fade * MCC_HEAT_LOW_TIMES) / $fade;
}
echo ($f['points'] < 0.1 ? 'now' : $clock($cool)) . '</dd></div></dl>';

$wait = fn (string $col, int $hours): string => ($at = (int)$row[$col] + $hours * 3600) > $now ? 'Again in ' . $clock(($at - $now) / 3600) : '';
$cold = $f['points'] < 1 ? 'Nobody is looking' : '';
$knows = phone_knows($id, 'quill');
$ways = [
    ['low', 'Lie low', 'Draw the curtains. You cool ' . MCC_HEAT_LOW_TIMES . ' times as fast for ' . MCC_HEAT_LOW_HOURS . ' hours. Anything that adds heat ends it.', 'Free', $cold ?: ($f['low'] ? 'Until ' . date('H:i', $f['low']) : '')],
    ['plates', 'Change your plates', 'Takes ' . MCC_HEAT_PLATES[0] . ' points off, once in ' . MCC_HEAT_PLATES[1] . ' hours. The car does not mind.', money_formatter(heat_plates_price($level)), $cold ?: (chase_ride($id) === '' ? 'You need a car' : $wait('plates_at', MCC_HEAT_PLATES[1]))],
    ['pay', 'Pay Sergeant Quill', $knows ? 'Takes ' . MCC_HEAT_PAYOFF[0] . ' points off, once in ' . MCC_HEAT_PAYOFF[1] . ' hours. He charges by how much there is to lose.' : 'There is a sergeant who loses things. You have not met him. He finds people, when they are warm.', money_formatter(heat_payoff_price($level, $n)), $cold ?: (!$knows ? 'You have not met' : $wait('paid_at', MCC_HEAT_PAYOFF[1]))],
];
echo "<section class='cool'><h4>Cool off</h4><ul>";
foreach ($ways as [$do, $title, $text, $price, $shut]) {
    echo "<li><div><b>{$title}</b><p>{$text}</p></div>" . ($shut !== '' ? "<span class='shut'>{$shut}</span>" : play_form('heat.php', 'heat', "<button>{$price}</button>", ['do' => $do], '', $token)) . '</li>';
}
echo '<li><div><b>Leave the city</b><p>Get off in another one and ' . MCC_HEAT_LEAVE[0] . "% of it stays behind. They do not talk to each other much.</p></div><a class='btn' href='monorail.php'>Travel</a></li></ul></section>";
$file = json_decode((string)$row['file'], true) ?: [];
echo "<section class='file'><h4>What they have on you</h4>";
if (!$file) {
    echo '<p>A folder with your name on it, and nothing in it. Crimes, fights, heists and what you do on the streets will see to that.</p>';
} else {
    echo '<ul>';
    foreach ($file as [$at, $points, $why]) {
        echo '<li><time>' . e(datetime_parse((int)$at)) . '</time><span>You ' . e($why) . '.</span><b>+' . (int)$points . '</b></li>';
    }
    echo '</ul>';
}
[$clean, $scrapes, $caught] = [(int)$row['clean'], (int)$row['scrapes'], (int)$row['caught']];
echo '<p class="tally">' . ($clean + $scrapes + $caught === 0 ? 'You have never been chased.' : "Chases: {$clean} clean, {$scrapes} " . ($scrapes === 1 ? 'scrape' : 'scrapes') . ", {$caught} caught. <a href='chase.php'>The last one</a>") . " If they catch you warm, it goes to <a href='court.php'>the courts</a>.</p></section></div>";
$h->endpage();
