<?php
/**
 * How the regulars play dice:  php tools/dev/dice_sim.php [games each]
 *
 * It plays every regular (engine/mods/BackroomDice.php) against three stand-ins, with no database, and prints how often the regular
 * wins. The plain one claims what is likeliest and calls what is less than likely. The liar claims what it does not hold. The
 * echo raises whatever was said by one die and never calls until it must. There is no money in these games: this is only
 * to see that they are worth playing. It also checks on every move that the claim is a legal one, and fails if not.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
$root = dirname(__DIR__, 2);
foreach (['helpers', 'mods/Backroom', 'mods/TablesRegulars', 'mods/BackroomDice'] as $f) {
    require "{$root}/engine/{$f}.php";
}
$games = max(20, (int)($argv[1] ?? 1000));
$least = function (?array $last): array {
    return $last === null ? [1, 1] : ($last['face'] < 6 ? [$last['count'], $last['face'] + 1] : [$last['count'] + 1, 1]);
};
$people = [
    'plain' => fn (string $mine, array $claims): array => array_values(array_intersect_key(backroom_dice_think($mine, $claims, 'a', ['bluff' => 0, 'temper' => 100, 'aggr' => 50, 'sticky' => 45]), ['count' => 1, 'face' => 1])),
    'liar' => function (string $mine, array $claims): array {
        $last = $claims ? end($claims) : null;
        if ($last !== null && $last['count'] >= 4) {
            return [0, 0];
        }
        $f = random_int(1, 6);
        return [($last['count'] ?? 1) + 1, $f];
    },
    'echo' => function (string $mine, array $claims) use ($least): array {
        [$n, $f] = $least($claims ? end($claims) : null);
        return $n > 10 ? [0, 0] : [$n, $f];
    },
];
$bad = 0;
$sum = array_fill_keys(array_keys($people), 0);
printf("%-28s %8s %8s %8s   claims\n", 'the regular wins, percent', ...array_keys($people));
foreach (regulars() as $who) {
    $line = [];
    $said = 0;
    foreach ($people as $k => $play) {
        $won = 0;
        for ($g = 0; $g < $games; $g++) {
            $dice = ['a' => backroom_roll(), 'b' => backroom_roll()];
            $claims = [];
            for ($side = $g % 2 ? 'a' : 'b';; $side = $side === 'a' ? 'b' : 'a') {
                if ($side === 'b') {
                    $m = backroom_dice_think($dice['b'], $claims, 'b', $who);
                    [$n, $f] = [$m['count'], $m['face']];
                } else {
                    [$n, $f] = $play($dice['a'], $claims);
                }
                $last = $claims ? end($claims) : null;
                if ($n === 0) {
                    $bad += $last === null ? 1 : 0;
                    $true = substr_count($dice['a'] . $dice['b'], (string)($last['face'] ?? 1)) >= ($last['count'] ?? 0);
                    $won += ($side === 'b') !== $true ? 1 : 0;
                    break;
                }
                if (!backroom_claim_beats($last, $n, $f) || count($claims) > 60) {
                    $bad++;
                    break;
                }
                $claims[] = ['who' => $side, 'count' => $n, 'face' => $f];
            }
            $said += count($claims);
        }
        $line[$k] = $won / $games * 100;
        $sum[$k] += $line[$k];
    }
    printf("%-28s %8.1f %8.1f %8.1f   %.1f\n", $who['name'], ...[...array_values($line), $said / $games / 3]);
}
printf("%-28s %8.1f %8.1f %8.1f\n%d moves that were not allowed\n", 'all of them', ...[...array_map(fn (float $x): float => $x / count(regulars()), array_values($sum)), $bad]);
exit($bad > 0 ? 1 : 0);
