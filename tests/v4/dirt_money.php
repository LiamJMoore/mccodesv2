<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
/**
 * LMCodes: what the darkroom and funny money are worth a day, played out with the functions the pages use. No database.
 *     php tests/v4/dirt_money.php        JSON: for levels 5, 20 and 50, dollars a day and percent of an ordinary day
 *
 * `good` reads the signs and stops when it is not worth it; `rash` walks into the first counter and puts down a fold; `dirt`
 * goes out with the camera four times a day, sends one character an envelope and sells the paper the rest.
 */
$root = dirname(__DIR__, 2);
foreach (['helpers', 'Art', 'Bonus', 'Progress', 'Combat', 'mods/Payday', 'mods/Souls', 'mods/Dirt', 'mods/DirtAsk', 'mods/Funny'] as $f) {
    require_once "{$root}/engine/{$f}.php";
}
const DAYS = 120;
mt_srand(11);

/** Three months of it. Heat is not priced; the notes and the plate it costs are. */
function months(int $level, bool $good, int $city): array
{
    $day0 = 1766000000 + 86400 * 40 * $city;
    $hands = array_filter(FUNNY_HANDS, fn (array $h): bool => $level >= $h[3]);
    $hand = $hands[$good && isset($hands['abel']) ? 'abel' : 'mott'];
    [$money, $q, $notes, $nq, $paper, $own, $tries, $won, $hard] = [0, 0, 0, 0, 0, 0.0, 0, 0, 0];
    for ($d = 0; $d < DAYS; $d++) {
        $now = $day0 + $d * 86400;
        if ($q < 46) {
            $money -= funny_price($hand[2], $level);
            $q = $hand[1] + ($good ? 10 - 2 : 0);
        }
        while ($notes < 24) {
            while ($paper < 24) {
                $money -= funny_paper_price($level);
                $paper += FUNNY_PAPER[0];
            }
            $nq = ($notes * $nq + 24 * $q) / ($notes + 24);
            $notes += 24;
            $paper -= 24;
            $q -= 24 / FUNNY_WEAR;
        }
        $about = $own + funny_others($city, $now);
        $all = [];
        foreach (['grocer', 'stall', 'cage', 'ticket', 'folk'] as $p) {
            $w = funny_watch($p, $city, $about, false, $now);
            foreach ($good ? FUNNY_SIZES : [7] as $n) {
                if ($n <= FUNNY_PLACES[$p][5]) {
                    $c = funny_chance($w, $n, $nq) / 100;
                    $h = funny_hard($w) / 100;
                    $worth = $c * $n * funny_face($level) * funny_rate($about) * FUNNY_PLACES[$p][3];
                    // what a mistake costs: notes, and a caught hand is a day's trouble
                    $risk = (1 - $c) * $h;
                    $all[] = [$worth - $risk * funny_face($level) * 12, $p, $n, $c, $h];
                }
            }
        }
        $good ? usort($all, fn ($a, $b) => $b[0] <=> $a[0]) : shuffle($all);
        $been = [];
        foreach ($all as [$worth, $p, $n, $c, $h]) {
            if (count($been) >= FUNNY_PASSES || isset($been[$p]) || $notes < $n || ($good && $worth <= 0)) {
                continue;
            }
            $been[$p] = 1;
            $tries++;
            if (random_int(1, 1000) <= 1000 * $c) {
                $won++;
                $money += (int)round($n * funny_face($level) * funny_rate($about) * FUNNY_PLACES[$p][3]);
                $notes -= $n;
                $own += $n;
            } elseif (random_int(1, 1000) <= 1000 * $h) {
                $hard++;
                $notes -= $n;
                if (random_int(1, 100) <= FUNNY_RAID) {
                    $notes = intdiv($notes, 2);
                    $q -= 12;
                }
            } else {
                $notes -= max(1, intdiv($n, 3));
            }
        }
        $own = funny_left($own, 86400);
        $q -= FUNNY_AGE;
    }
    return ['money' => $money / DAYS, 'took' => $won / max(1, $tries), 'hard' => $hard / DAYS];
}

/** A day of dirt, over and over. */
function nights(int $level): float
{
    $sum = 0;
    $ids = array_keys(dirt_words('souls'));
    for ($i = 0; $i < 4000; $i++) {
        $best = [];
        for ($k = 0; $k < DIRT_LOOKS; $k++) {
            if (random_int(1, 100) > 80) {
                continue;
            }
            $sharp = 1;                                       // closer once, and again if it went well
            if (random_int(1, 100) <= DIRT_SPOTTED[0]) {
                continue;
            }
            $sharp = 2;
            $d = ['deed' => 'soul', 'who' => $ids[random_int(0, count($ids) - 1)], 'ref' => $i % 50, 'target' => 0, 'sharp' => $sharp];
            $best[] = $d;
        }
        usort($best, fn ($a, $b) => dirt_weight($b) <=> dirt_weight($a));
        if ($d = array_shift($best)) {
            $step = min(2, dirt_most($d));
            $sum += random_int(1, 100) <= dirt_npc_odds($d, $step) ? dirt_sum(DIRT_NPC_PRICES[$step], $level) : 0;
        }
        foreach (array_slice($best, 0, DIRT_PAPERS) as $d) {
            $sum += dirt_paper_price($d, $level);
        }
    }
    return $sum / 4000;
}

$out = [];
foreach ([5, 20, 50] as $l) {
    foreach (['good' => true, 'rash' => false] as $k => $good) {
        $r = array_map(fn (int $c): array => months($l, $good, $c), range(1, 12));
        $m = array_sum(array_column($r, 'money')) / count($r);
        $out[$l][$k] = ['money' => (int)round($m), 'percent' => round(100 * $m / ordinary_day($l), 2), 'took' => round(array_sum(array_column($r, 'took')) / count($r), 2), 'caught' => round(array_sum(array_column($r, 'hard')) / count($r), 2)];
    }
    $m = nights($l);
    $out[$l]['dirt'] = ['money' => (int)round($m), 'percent' => round(100 * $m / ordinary_day($l), 2)];
}
echo json_encode($out, JSON_PRETTY_PRINT), "\n";
