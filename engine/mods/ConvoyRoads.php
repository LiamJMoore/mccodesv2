<?php
declare(strict_types=1);

/**
 * LMCodes: the map of the night roads. Six towns, ten stretches between them, and on each a place with a character of its own.
 * No database: a town here is a number from 1 to 6, and convoy_towns() in Convoy.php says which city that is.
 *
 * A stretch is where a lorry is while it is on the way, and where somebody can wait for it. What a place is like is in
 * MCC_CONVOY_ROADS and is the same for everybody, every night: it is there to be learned.
 */
const MCC_CONVOY_W = 760;                  // the map, in units
const MCC_CONVOY_H = 860;
/** Where the towns are, and on which side of the dot the name goes: 'n' above, 's' below. */
const MCC_CONVOY_TOWNS = [1 => [390, 420, 'n'], [120, 430, 's'], [200, 150, 'n'], [560, 130, 'n'], [640, 400, 's'], [430, 760, 's']];
/**
 * 'ends' two towns, 'name' of the place half way, 'min' minutes from end to end, 'by' the points the road goes through.
 * For a hold-up: 'clock' how many turns before somebody comes along, 'back' whether a lorry can turn round, 'gun' points on driving
 * straight through, 'eyes' points on seeing how a lorry sits on its springs, and what each trick is worth there ('tree' and so on).
 * 'line' is what is said about it, 'for' and 'against' what that means for somebody with a load.
 */
const MCC_CONVOY_ROADS = [
    'bridge' => ['ends' => [1, 2], 'name' => 'the toll bridge', 'min' => 55, 'by' => [[318, 456], [250, 446], [185, 456]], 'clock' => 3, 'back' => false, 'gun' => 0, 'eyes' => 10, 'tree' => -10, 'lamp' => 15, 'car' => 5, 'nails' => 0,
        'line' => 'One lamp, one gate, and a keeper who writes everything down.', 'for' => 'Help is never far off.', 'against' => 'You cannot turn round on it, and a uniform at a gate looks right.'],
    'moor' => ['ends' => [2, 3], 'name' => 'Candle Moor', 'min' => 85, 'by' => [[88, 352], [130, 290], [112, 218]], 'clock' => 5, 'back' => true, 'gun' => -5, 'eyes' => -15, 'tree' => -10, 'lamp' => -5, 'car' => 10, 'nails' => 10,
        'line' => 'Eleven miles with no hedge. In fog you drive by the sound of the ditch.', 'for' => 'Nobody can see how a lorry sits.', 'against' => 'Nobody will come. Nobody ever has.'],
    'wood' => ['ends' => [1, 3], 'name' => 'the Nine Mile Wood', 'min' => 70, 'by' => [[352, 350], [298, 300], [288, 216]], 'clock' => 4, 'back' => true, 'gun' => -5, 'eyes' => -5, 'tree' => 15, 'lamp' => -5, 'car' => 0, 'nails' => 0,
        'line' => 'It is six miles. The other three are how it feels.', 'for' => 'There are forest tracks to back into.', 'against' => 'A tree across the road is what woods do.'],
    'pass' => ['ends' => [3, 4], 'name' => 'the Saddle', 'min' => 90, 'by' => [[292, 92], [372, 122], [446, 70]], 'clock' => 5, 'back' => false, 'gun' => 0, 'eyes' => 5, 'tree' => 5, 'lamp' => -5, 'car' => 5, 'nails' => 5,
        'line' => 'Up for an hour, down for ten minutes. Lorries boil here, and so do drivers.', 'for' => 'Few can be bothered to wait up there.', 'against' => 'No room to turn, and a drop to think about.'],
    'cafe' => ['ends' => [1, 4], 'name' => 'Bette\'s cafe', 'min' => 65, 'by' => [[434, 344], [484, 286], [498, 204]], 'clock' => 2, 'back' => true, 'gun' => 5, 'eyes' => 5, 'tree' => -10, 'lamp' => -15, 'car' => 0, 'nails' => 0,
        'line' => 'Open all night. Everybody knows everybody, and what they had with their eggs.', 'for' => 'Somebody comes in no time, and they all know the real constables.', 'against' => 'Everybody will know you went by.'],
    'quarry' => ['ends' => [4, 5], 'name' => 'Grindle Quarry', 'min' => 60, 'by' => [[644, 184], [626, 262], [676, 332]], 'clock' => 4, 'back' => true, 'gun' => 0, 'eyes' => 0, 'tree' => -10, 'lamp' => 0, 'car' => 5, 'nails' => 10,
        'line' => 'White dust on everything. A lorry more or less is nothing to look at.', 'for' => 'There is always another way round a heap.', 'against' => 'They can hide a whole lorry here before you have found your hat.'],
    'hill' => ['ends' => [1, 5], 'name' => 'Gallows Hill', 'min' => 55, 'by' => [[462, 396], [520, 442], [582, 396]], 'clock' => 3, 'back' => true, 'gun' => 12, 'eyes' => 10, 'tree' => 5, 'lamp' => 0, 'car' => 0, 'nails' => -5,
        'line' => 'One in six, and a bend at the bottom. The gallows went for firewood.', 'for' => 'Going down it, nothing stops a loaded lorry.', 'against' => 'Going up it, anybody can count your springs.'],
    'crossing' => ['ends' => [1, 6], 'name' => 'Dunnock Crossing', 'min' => 75, 'by' => [[404, 520], [366, 598], [424, 680]], 'clock' => 3, 'back' => true, 'gun' => -10, 'eyes' => 5, 'tree' => -5, 'lamp' => 10, 'car' => 5, 'nails' => 5,
        'line' => 'The gates come down for the Night Mail, and sometimes for nothing at all.', 'for' => 'The signalman has a telephone, and is bored.', 'against' => 'You will be standing still, with your lights on.'],
    'marsh' => ['ends' => [2, 6], 'name' => 'the Saltings', 'min' => 80, 'by' => [[140, 530], [204, 608], [248, 690], [340, 716]], 'clock' => 4, 'back' => false, 'gun' => -5, 'eyes' => 0, 'tree' => -15, 'lamp' => 0, 'car' => 5, 'nails' => 15,
        'line' => 'A road on a bank, and the sea on both sides of it twice a day.', 'for' => 'There is nowhere for anybody to stand but in the mud.', 'against' => 'Leave the bank and you are in the mud too.'],
    'lake' => ['ends' => [5, 6], 'name' => 'the Drowned Village', 'min' => 80, 'by' => [[680, 500], [618, 590], [590, 680], [500, 716]], 'clock' => 5, 'back' => true, 'gun' => 5, 'eyes' => -5, 'tree' => 5, 'lamp' => 5, 'car' => 0, 'nails' => 0,
        'line' => 'They flooded it for the reservoir. In a dry year you can hear the clock.', 'for' => 'A good wide road that nobody uses.', 'against' => 'A good wide road that nobody uses.'],
];

/** The towns at the ends of a stretch, from the side one comes from: 1 when it is driven the way it is written, 0 the other. */
function convoy_far(string $road, int $from): int
{
    [$a, $b] = MCC_CONVOY_ROADS[$road]['ends'];
    return $from === $a ? $b : $a;
}

/** Every sensible way from one town to another, quickest first: lists of stretches. At most four stretches, and never through a town twice. */
function convoy_ways(int $from, int $to): array
{
    static $kept = [];
    if (isset($kept["{$from}-{$to}"])) {
        return $kept["{$from}-{$to}"];
    }
    $out = [];
    $go = function (int $at, array $by, array $been) use (&$go, &$out, $to): void {
        if ($at === $to) {
            $out[] = $by;
            return;
        }
        foreach (count($by) < 4 ? MCC_CONVOY_ROADS : [] as $road => $r) {
            if (in_array($at, $r['ends'], true) && !in_array(convoy_far($road, $at), $been, true)) {
                $go(convoy_far($road, $at), [...$by, $road], [...$been, convoy_far($road, $at)]);
            }
        }
    };
    $from === $to || $go($from, [], [$from]);
    usort($out, fn (array $a, array $b): int => convoy_minutes($a) <=> convoy_minutes($b));
    return $kept["{$from}-{$to}"] = array_slice($out, 0, 5);
}

function convoy_minutes(array $way): int
{
    return array_sum(array_map(fn (string $r): int => MCC_CONVOY_ROADS[$r]['min'], $way));
}

/** The points of a stretch, close together, as they are driven coming from a town: a smooth line through the points it goes by. */
function convoy_line(string $road, int $from = 0): array
{
    static $kept = [];
    if (!isset($kept[$road])) {
        $r = MCC_CONVOY_ROADS[$road];
        [$a, $b] = [MCC_CONVOY_TOWNS[$r['ends'][0]], MCC_CONVOY_TOWNS[$r['ends'][1]]];
        $p = [[$a[0], $a[1]], ...$r['by'], [$b[0], $b[1]]];
        $n = count($p);
        $out = [];
        for ($i = 0; $i < $n - 1; $i++) {                  // Catmull and Rom's curve: it goes through every point
            [$p0, $p1, $p2, $p3] = [$p[max(0, $i - 1)], $p[$i], $p[$i + 1], $p[min($n - 1, $i + 2)]];
            for ($t = 0.0; $t < 0.99; $t += 0.1) {
                $out[] = array_map(fn (int $k): float => round(0.5 * (2 * $p1[$k] + ($p2[$k] - $p0[$k]) * $t + (2 * $p0[$k] - 5 * $p1[$k] + 4 * $p2[$k] - $p3[$k]) * $t ** 2 + (3 * $p1[$k] - $p0[$k] - 3 * $p2[$k] + $p3[$k]) * $t ** 3), 1), [0, 1]);
            }
        }
        $kept[$road] = [...$out, [(float)$b[0], (float)$b[1]]];
    }
    return $from !== 0 && $from !== MCC_CONVOY_ROADS[$road]['ends'][0] ? array_reverse($kept[$road]) : $kept[$road];
}

/** A line of points as the d of a path. $upto: only the first part of it, 0 to 1; $from: leaving out as much of the beginning. */
function convoy_path(array $line, float $upto = 1.0, float $from = 0.0): string
{
    if ($upto < 1.0 || $from > 0.0) {
        $a = convoy_at($line, $from);
        $b = convoy_at($line, $upto);
        $line = [[$a[0], $a[1]], ...array_slice($line, $a[3] + 1, max(0, $b[3] - $a[3])), [$b[0], $b[1]]];
    }
    return 'M' . implode('L', array_map(fn (array $p): string => round($p[0], 1) . ' ' . round($p[1], 1), $line));
}

/** Where one is, so much of the way along a line: [x, y, which way it points in degrees, the point just passed]. */
function convoy_at(array $line, float $part): array
{
    $len = [];
    for ($i = 1, $n = count($line); $i < $n; $i++) {
        $len[$i] = hypot($line[$i][0] - $line[$i - 1][0], $line[$i][1] - $line[$i - 1][1]);
    }
    $go = max(0.0, min(1.0, $part)) * array_sum($len);
    foreach ($len as $i => $l) {
        if ($go <= $l || $i === count($len)) {
            $t = $l > 0 ? min(1.0, $go / $l) : 0;
            return [$line[$i - 1][0] + ($line[$i][0] - $line[$i - 1][0]) * $t, $line[$i - 1][1] + ($line[$i][1] - $line[$i - 1][1]) * $t, rad2deg(atan2($line[$i][1] - $line[$i - 1][1], $line[$i][0] - $line[$i - 1][0])), $i - 1];
        }
        $go -= $l;
    }
    return [$line[0][0], $line[0][1], 0.0, 0];
}

/** A whole way as one line. */
function convoy_way_line(array $way, int $from): array
{
    $out = [];
    foreach ($way as $road) {
        $out = [...($out ? array_slice($out, 0, -1) : []), ...convoy_line($road, $from)];
        $from = convoy_far($road, $from);
    }
    return $out;
}
