<?php
/**
 * How fast players go up, with everything that gives experience added together:  php tools/dev/pace.php [--raw]
 *
 * Four people, a year each, a day at a time. Casual: twenty minutes, in two visits. Keen: two hours a day over five or six
 * visits. Paying: the keen one with members' energy and every refill the shop allows. Sleepless: every bar the moment it is full, all
 * night, and all the energy on fighting people of their own level, which is the most anything pays. --raw leaves out
 * engine/mods/Pace.php, to show what it is for. The bars come back as the cron has it: brave in 50 minutes, energy in 62,
 * or 30 for members. No database. Exits 1 if anybody is too quick or too slow; tests/v4/craft.py runs it.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
foreach (['Formula', 'world/World', 'mods/Pace'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
$raw = isset(getopt('', ['raw'])['raw']);
/** brave and energy: full bars a day, once the bars take longer to empty than a visit lasts. fights: share of the energy. The rest are how many of each a day. */
const PEOPLE = [
    'Casual' => ['brave' => 2, 'energy' => 2, 'fights' => .3, 'heists' => .3, 'share' => .3, 'bonus' => .5],
    'Keen' => ['brave' => 7, 'energy' => 6, 'fights' => .5, 'heists' => 2, 'share' => 1, 'bonus' => 1],
    'Paying' => ['brave' => 9, 'energy' => 12, 'fights' => .5, 'heists' => 2.5, 'share' => 1, 'bonus' => 1.2],
    'Sleepless' => ['brave' => 28, 'energy' => 23, 'fights' => .95, 'heists' => 4, 'share' => 1.3, 'bonus' => 1],
];
/** What is written as a percentage of a level, a day, for somebody who does all of it: percent. */
const SHARES = ['The phone' => 1 + 3 * 1.5 * .8 + 4 / 7, 'Hunting' => 2 * 1.5 * .75 + 5 * .75 / 4, 'The case file' => 2 * .8, 'The saga' => 5 / 7, 'A bout at the corner' => 1.0,
    'The wanted' => 8 * .4 * .5, 'A day for the powers' => 2 * .7, 'Callers' => 1.0, 'Secrets' => 1.5, 'A crisis' => .5];
const HEISTS = [1 => 120, 5 => 750, 10 => 1400, 15 => 2300, 25 => 4500, 40 => 9500];

mt_srand(5);
$crimes = array_merge(...array_values(world_data()['crimes']));
$crime = function (int $level, float $xp) use ($crimes): float {                // experience from a full bar of brave
    $most = 0.0;
    foreach ($crimes as $c) {
        if ($c[1] <= 3 + 2 * $level) {
            $most = max($most, formula_value(world_formula($c[1], $c[3]), ['LEVEL' => $level, 'CRIMEXP' => $xp, 'WILL' => 60]) / 100 * $c[2] / $c[1] / 8);
        }
    }
    return $most * (3 + 2 * $level);
};
/** The things of one day, in the order they come: [experience, ...], bonuses in. */
$day = function (array $p, int $level, float $xp) use ($crime): array {
    $need = level_need($level);
    $more = 1 + min(40, $level * .8) * $p['bonus'] / 100;                      // skills, a study, a company, the gang's bar
    $out = [];
    $bar = $crime($level, $xp) * $more;
    for ($i = 0; $i < $p['brave']; $i++) {
        $out[] = $bar * min(1, $p['brave'] - $i);
    }
    for ($i = 0, $n = $p['energy'] * $p['fights'] * 2 * .85; $i < $n; $i++) {
        $out[] = .75 * $level ** 3 * $more * min(1, $n - $i);
    }
    $rest = $p['energy'] * (1 - $p['fights']) * .3;                            // some of what is left goes on walks
    $out[] = $rest * (3 + 2 * $level) * (80 + 4 * $level) / 8 * .5 * $more;
    $job = 0;
    foreach (HEISTS as $from => $exp) {
        $job = $level >= $from ? $exp : $job;
    }
    for ($i = 0; $i < $p['heists']; $i++) {
        $out[] = $job * .7 * $more * min(1, $p['heists'] - $i);
    }
    if ($level >= 3) {
        foreach (SHARES as $share) {
            $out[] = $need * $share * $p['share'] / 100 * $more;
        }
    }
    shuffle($out);
    return $out;
};
$when = [1 => '1 day', 7 => '1 week', 30 => '1 month', 91 => '3 months', 182 => '6 months', 365 => '1 year', 730 => '2 years'];
printf("%-11s%s  level 100\n", $raw ? 'UNLIMITED' : '', implode('', array_map(fn (string $s): string => str_pad($s, 11, ' ', STR_PAD_LEFT), $when)));
$at = $hundred = [];
foreach (PEOPLE as $name => $p) {
    [$level, $exp, $xp, $hundred[$name]] = [1, 0.0, 0.0, 0];
    for ($d = 1; $d <= 1500 && $level < 100; $d++) {
        $had = 0.0;
        // a day is played in visits, and the bars grow in between: the list is made again when half of it is done
        foreach ([.25, .25, .25, .25] as $part) {
            foreach ($day($p, $level, $xp) as $amount) {
                $got = $raw ? $amount * $part : pace_sum($amount * $part, $level, $had);
                $had += $got * 1000 / level_need($level);
                $exp += $got;
                while ($exp >= level_need($level) && $level < 100) {
                    $exp -= level_need($level++);
                }
            }
        }
        $xp += $p['brave'] * (3 + 2 * $level) * .7;
        if (isset($when[$d])) {
            $at[$name][$d] = $level;
        }
        $hundred[$name] = $level >= 100 ? $d : 0;
    }
    printf("%-11s%s  %s\n", $name, implode('', array_map(fn (int $d): string => str_pad((string)($at[$name][$d] ?? 100), 11, ' ', STR_PAD_LEFT), array_keys($when))), $hundred[$name] ? "day {$hundred[$name]}" : 'not in four years');
}
if ($raw) {
    exit(0);
}
$bad = array_keys(array_filter([
    'the first day is slow' => $at['Keen'][1] < 5 || $at['Casual'][1] < 3, 'somebody is past 20 in a week' => max(array_column($at, 7)) > 20, 'somebody is past 40 in a month' => max(array_column($at, 30)) > 40,
    'two hours a day is not a year to level 100' => $hundred['Keen'] < 330 || $hundred['Keen'] > 540, 'money buys more than a quarter off' => $hundred['Paying'] < .75 * $hundred['Keen'],
    'staying awake buys more than half off' => $hundred['Sleepless'] < .5 * $hundred['Keen'], 'the casual player is left behind' => ($at['Casual'][365] ?? 100) < 45]));
echo $bad ? 'NOT RIGHT: ' . implode('; ', $bad) . "\n" : "Steady.\n";
exit($bad ? 1 : 0);
