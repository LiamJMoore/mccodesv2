<?php
declare(strict_types=1);
/**
 * LMCodes: the casino floor. Every game of chance in the city, drawn where it stands, with the least and the most that can go on it
 * and what the house keeps. The figures are read from the games themselves.
 */

global $db, $ir, $userid, $h;
require_once('globals.php');
require_once __DIR__ . '/engine/floor/art.php';
$level = (int)$ir['level'];
$today = backroom_today($userid, $level);
$range = fn (int $from, int $to): string => money_formatter($from) . ' to ' . money_formatter($to);
$rooms = array_filter(MCC_TABLE_ROOMS, fn ($r) => $level >= $r['level']);
$rake = MCC_TABLE_RAKE[0];
$deep = $rooms ? max(array_column($rooms, 'max')) : MCC_TABLE_ROOMS['k']['max'];
$in = $rooms ? min(array_column($rooms, 'bb')) * MCC_TABLE_LEAST : MCC_TABLE_ROOMS['k']['bb'] * MCC_TABLE_LEAST;

/** One thing on the floor: [address, picture, name, a line about it, the stakes, the house's share]. */
$machines = [];
$pictures = [];
foreach (MCC_MACHINES as $k => $m)
{
    $machines[] = ["slotsmachine.php?m={$k}", floor_cabinet($k), $m['name'], '', $range(1, $level * MCC_SLOTS_BET), 'keeps ' . casino_share($k) . '%'];
    array_push($pictures, ...array_slice(array_values(array_unique($m['strip'])), 0, 4));
}
$pit = [
    ['roulette.php', floor_thing('wheel'), 'Roulette', 'One zero. Bet on as much of the table as you like.', $range(1, $level * MCC_ROULETTE_BET), 'keeps ' . casino_share('wheel') . '%'],
    ['backroom.php?t=jack', floor_thing('jack'), 'Blackjack', 'Six packs, shuffled for every hand.', $range(MCC_BACK_STAKE_MIN, backroom_max_stake($level, 'jack')), 'keeps ' . MCC_BACK_JACK_EDGE . '%, if you play well'],
];
$back = [
    ['backroom.php?t=draw', floor_thing('draw'), 'The machine', 'Five cards. Keep what you like.', $range(MCC_BACK_STAKE_MIN, backroom_max_stake($level, 'draw')), 'keeps ' . MCC_BACK_DRAW_EDGE . '%, if you play well'],
    ['backroom.php?t=dice', floor_thing('dice'), 'Dice', 'You, somebody else, and ten dice.', $range(MCC_BACK_STAKE_MIN, backroom_max_stake($level, 'dice')), 'keeps ' . MCC_BACK_DICE_FEE . '% of the pot'],
    ['cardroom.php', floor_thing('hold'), 'The Card Rooms', 'Poker, against players and regulars.', $range($in, $deep) . ' to sit', "keeps {$rake}% of a pot, capped"],
    ['crosstown.php', floor_thing('mate'), 'Crosstown', 'Two players and a map of the trams.', 'nothing, or ' . $range(MCC_BACK_STAKE_MIN, crosstown_max($level)), 'keeps ' . MCC_CROSS_FEE . '% of both stakes'],
];
$out = [
    ['track.php', floor_thing('race'), 'The races', 'Eight horses and a bookmaker who has met them.', $range(MCC_BACK_STAKE_MIN, backroom_max_stake($level, 'race')), 'keeps ' . number_format(100 - MCC_TRACK_BEST * 100, 1) . '% or more'],
    ['lottery.php', floor_thing('lotto'), 'The lottery', 'One ticket is drawn at midnight.', $range(MCC_LOTTO_TICKET, MCC_LOTTO_TICKET * MCC_LOTTO_MAX_A_DAY), 'keeps ' . (100 - MCC_LOTTO_POT_PERCENT) . '% of the tickets'],
    ['lucky.php', floor_thing('box'), 'Lucky boxes', 'A man, a cart, and ' . MCC_BOXES_A_DAY . ' boxes a day.', money_formatter(MCC_BOX_COST) . ' each', 'keeps ' . casino_box_share() . '% of the cash, and gives gold'],
];
$show = function (array $things): string {
    $out = '';
    foreach ($things as [$href, $art, $name, $line, $stakes, $share])
    {
        $out .= "<li><a href='{$href}'>{$art}<b>{$name}</b>" . ($line !== '' ? "<span class='line'>{$line}</span>" : '') . "<span class='brass'><i>{$stakes}</i><i>{$share}</i></span></a></li>";
    }
    return $out;
};

echo floor_pictures($pictures) . "<div class='cf'><h3>The casino</h3><p class='lede'>Every game in the city where the money goes out faster than it comes in. What the house keeps is on each plate: that much of every \$100 put down, on average, for ever.</p>" . casino_limit($today) . "
<section class='cf-wall' aria-labelledby='cf1'><h4 id='cf1'>The machines</h4><ul>" . $show($machines) . "</ul></section>
<section class='cf-pit' aria-labelledby='cf2'><h4 id='cf2'>The tables</h4><ul>" . $show($pit) . "</ul></section>
<section class='cf-back' aria-labelledby='cf3'><h4 id='cf3'>Behind the curtain</h4><ul>" . $show($back) . "</ul></section>
<section class='cf-street' aria-labelledby='cf4'><h4 id='cf4'>Out in the street</h4><ul>" . $show($out) . "</ul></section>
<p class='quiet'>Stakes are what your level allows. It is game money only: nobody stakes gold, and real money never comes into it. The lottery stands outside your limit. Everything else here counts against it.</p></div>";
$h->endpage();
