<?php
declare(strict_types=1);
/**
 * LMCodes: the five bars at the top, one by one: how much there is, what it is for, when it is full again and where it goes.
 * Each bar is a link to here, with ?b= for the one that was pressed, which then comes first. It only reads.
 */
global $h, $ir, $userid;
require_once('globals.php');

$bars = api_bars((int)$userid);
$member = (int)$ir['donatordays'] > 0;
$turns = $member ? MCC_ENERGY_TURNS_MEMBER : MCC_ENERGY_TURNS;
$span = fn (float $minutes): string => $minutes >= 90 ? rtrim(rtrim(number_format($minutes / 60, 1), '0'), '.') . ' hours' : round($minutes) . ' minutes';
$have = (float)$ir['exp'];
$need = (float)$ir['exp_needed'];
$all = [
    'energy' => ['Energy', '#199E70', 'Training spends it, a session at a time, and so do fights and walking the streets.', 'An empty bar is full again in about ' . $span(ceil($turns) * 5) . ($member ? ', as you are a member.' : '.'),
        [['gym.php', 'Train'], ['streets.php', 'Walk the streets']]],
    'will' => ['Will', '#3987E5', 'The more there is, the more each session in the gym is worth. Training wears it down.', '10 come back every five minutes. A better house has room for more.', [['gym.php', 'Train'], ['estate.php', 'Better houses']]],
    'brave' => ['Brave', '#C98500', 'Crimes spend it. The harder the crime, the more it takes.', 'An empty bar is full again in about ' . $span(ceil((int)$ir['maxbrave'] / ((int)$ir['maxbrave'] / 10 + 0.5)) * 5) . '.', [['criminal.php', 'Crimes']]],
    'exp' => ['EXP', '#9085E9', 'How far you are to the next level. Crimes, fights and most other work add to it.', 'It does not fill by itself.', [['missions.php', 'Missions'], ['criminal.php', 'Crimes']]],
    'hp' => ['Health', '#C94F4F', 'What stands between you and the hospital. With none left you are in a bed.', 'A third comes back every five minutes.', [['hospital.php', 'The ward'], ['inventory.php', 'Your bag']]],
];
$first = in_choice('b', array_keys($all), 'energy', $_GET);
$all = [$first => $all[$first]] + $all;

/** One gauge on the wall: how far round the needle is. */
function bars_dial(float $part, string $colour): string
{
    $part = max(0.0, min(1.0, $part));
    $turn = round(-90 + 180 * $part, 1);
    $long = 125.66;                             // half of a circle with a radius of 40
    return "<svg viewBox='0 0 100 62' aria-hidden='true'><path d='M10 54a40 40 0 0 1 80 0' fill='none' stroke='#2E2E33' stroke-width='11'/><path d='M10 54a40 40 0 0 1 80 0' fill='none' stroke='{$colour}' stroke-width='11' stroke-dasharray='" . round($long * $part, 1) . " 200'/>"
        . "<path d='M10 54h9M81 54h9M50 14v9M21.700 25.700l6.400 6.400M78.300 25.700l-6.400 6.400' stroke='#101013' stroke-width='2'/><path d='M50 54V24' stroke='#F1EDE2' stroke-width='3' stroke-linecap='round' transform='rotate({$turn} 50 54)'/><circle cx='50' cy='54' r='5' fill='#F1EDE2'/></svg>";
}

echo "<h3>Your bars</h3><p class='lede'>What each one is for, and when it is full again.</p><ul class='dials'>";
foreach ($all as $key => [$name, $colour, $for, $back, $links]) {
    if ($key === 'exp') {
        $part = $need > 0 ? $have / $need : 0;
        $fine = $part < 0.1 ? 2 : 1;                      // high up a day's work is a few hundredths, and a bar that says 0.0% looks broken
        $figure = number_format(floor(min(1, $part) * 100 * 10 ** $fine) / 10 ** $fine, $fine) . '%';
        $when = number_format(floor($have)) . ' of ' . number_format($need) . '. ' . number_format(max(0, ceil($need - $have))) . ' more for level ' . ((int)$ir['level'] + 1);
    } else {
        $b = $bars[$key === 'hp' ? 'health' : $key];
        $part = $b['now'] / max(1, $b['max']);
        $figure = number_format($b['now']) . ' <small>of ' . number_format($b['max']) . '</small>';
        $when = $b['full_in'] > 0 ? 'Full in about ' . clock_left($b['full_in']) . ', at ' . date('H:i', time() + $b['full_in']) : ($b['now'] > $b['max'] ? 'More than full' : 'Full');
    }
    echo "<li id='{$key}'" . ($key === $first ? " class='first'" : '') . '>' . bars_dial($part, $colour) . "<div class='has'><h4>{$name}</h4><p><b>{$figure}</b></p><p class='when'>{$when}</p></div><div class='for'><p>{$for} {$back}</p><p class='go'>"
        . implode('', array_map(fn (array $l): string => "<a class='btn ghost' href='{$l[0]}'>{$l[1]}</a>", $links)) . '</p></div></li>';
}
echo '</ul>';
$h->endpage();
