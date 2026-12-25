<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}

/**
 * What the Back Room really pays, worked out from the game's own rules (engine/mods/Backroom.php). No database needed.
 *
 *     php tools/dev/backroom_odds.php [hands]
 *
 * 1. The draw machine, exactly: every one of the 2,598,960 hands, keeping whichever cards are worth most.
 * 2. Blackjack: the best play for every hand is worked out first (from an endless pack, which is within a hair of six
 *    decks), then that play is put through the game's own shuffle, dealer and judge for as many hands as asked.
 *
 * Prints lines of "name value". If you change a rule or the pay table, run this and correct the edges printed on the page.
 */
require dirname(__DIR__, 2) . '/engine/mods/Backroom.php';
ini_set('memory_limit', '1G');
$hands = max(1000, (int)($argv[1] ?? 1000000));

// ---- the draw machine ----
/** Expected return of perfect play. For each set of kept cards, the total paid by all hands holding that set is summed once; the total for "kept these, threw those" follows by adding and subtracting. */
function odds_draw(): array
{
    $c = [];                                        // choose
    for ($n = 0; $n <= 52; $n++) {
        for ($k = 0; $k <= 5; $k++) {
            $c[$n][$k] = $k === 0 ? 1 : ($n === 0 ? 0 : $c[$n - 1][$k - 1] + $c[$n - 1][$k]);
        }
    }
    $sum = [];
    for ($k = 0; $k <= 5; $k++) {
        $sum[$k] = array_fill(0, $c[52][$k], 0);
    }
    $sets = [];                                     // the places in a hand each of the 32 choices keeps
    for ($m = 0; $m < 32; $m++) {
        $sets[$m] = array_values(array_filter(range(0, 4), fn ($i) => $m >> $i & 1));
    }
    $first = [];                                    // one hand for each kind, and how many are the same but for their suits
    $many = [];
    for ($a = 4; $a < 52; $a++) {
        for ($b = 3; $b < $a; $b++) {
            for ($d = 2; $d < $b; $d++) {
                for ($e = 1; $e < $d; $e++) {
                    for ($f = 0; $f < $e; $f++) {
                        $h = [$f, $e, $d, $b, $a];
                        $line = backroom_hand($h);
                        if ($line !== '') {
                            $pay = MCC_BACK_PAYS[$line];
                            foreach ($sets as $s) {
                                $at = 0;
                                foreach ($s as $j => $i) {
                                    $at += $c[$h[$i]][$j + 1];
                                }
                                $sum[count($s)][$at] += $pay;
                            }
                        }
                        // the ranks each suit holds. Hands that differ only in which suit is which are worth the same, so work out
                        // the one whose suits are in order and count it as many times as there are ways to swap them
                        $r = [0, 0, 0, 0];
                        foreach ($h as $x) {
                            $r[intdiv($x, 13)] |= 1 << $x % 13;
                        }
                        if ($r[0] <= $r[1] && $r[1] <= $r[2] && $r[2] <= $r[3]) {
                            $ways = 24;
                            foreach (array_count_values($r) as $same) {
                                $ways = intdiv($ways, [1, 1, 2, 6, 24][$same]);
                            }
                            $first[] = $h;
                            $many[] = $ways;
                        }
                    }
                }
            }
        }
    }
    $total = 0.0;
    foreach ($first as $key => $h) {
        $t = [];
        foreach ($sets as $m => $s) {
            $at = 0;
            foreach ($s as $j => $i) {
                $at += $c[$h[$i]][$j + 1];
            }
            $t[$m] = $sum[count($s)][$at];
        }
        $best = 0.0;
        foreach ($sets as $m => $s) {
            $throw = 31 ^ $m;
            $v = 0;
            for ($x = $throw; ; $x = ($x - 1) & $throw) {       // every group of thrown cards, taken away or added back in turn
                $v += count($sets[$x]) % 2 ? -$t[$m | $x] : $t[$m | $x];
                if ($x === 0) {
                    break;
                }
            }
            $best = max($best, $v / $c[47][5 - count($s)]);
        }
        $total += $best * $many[$key];
    }
    return ['kinds' => count($first), 'hands' => array_sum($many), 'return' => $total / array_sum($many)];
}

// ---- blackjack ----
/** The best move for every total against every dealer card, and its value, from an endless pack. */
function odds_jack_play(): array
{
    $p = array_fill(1, 10, 1 / 13);
    $p[10] = 4 / 13;
    $add = function (int $n, bool $soft, int $card): array {
        $low = $soft ? $n - 10 : $n;                 // the ace counted as one
        $n = $low + $card;
        return ($soft || $card === 1) && $n <= 11 ? [$n + 10, true] : [$n, false];
    };
    $ends = function (int $n, bool $soft) use (&$ends, $p, $add): array {
        static $kept = [];
        if ($n > 17 || ($n === 17 && !$soft)) {
            return [min($n, 22) => 1.0];
        }
        if (isset($kept[$n][$soft])) {
            return $kept[$n][$soft];
        }
        $out = [];
        foreach ($p as $card => $chance) {
            foreach ($ends(...$add($n, $soft, $card)) as $t => $q) {
                $out[$t] = ($out[$t] ?? 0) + $chance * $q;
            }
        }
        return $kept[$n][$soft] = $out;
    };
    $play = [];
    foreach ($p as $up => $x) {
        // the dealer has looked for blackjack already: the hidden card is not the one that makes it
        $dealer = [];
        $not = 0.0;
        foreach ($p as $card => $chance) {
            if (($up === 1 && $card === 10) || ($up === 10 && $card === 1)) {
                continue;
            }
            $not += $chance;
            foreach ($ends(...$add(...array_merge($add(0, false, $up), [$card]))) as $t => $q) {
                $dealer[$t] = ($dealer[$t] ?? 0) + $chance * $q;
            }
        }
        $stand = function (int $n) use ($dealer, $not): float {
            $v = 0.0;
            foreach ($dealer as $t => $q) {
                $v += $q / $not * ($n > 21 ? -1 : ($t > 21 || $n > $t ? 1 : ($n === $t ? 0 : -1)));
            }
            return $v;
        };
        $value = [];
        $of = function (int $n, bool $soft) use (&$of, &$value, &$play, $p, $add, $stand, $up): float {
            if ($n > 21) {
                return -1.0;
            }
            if (isset($value[$n][$soft])) {
                return $value[$n][$soft];
            }
            $s = $stand($n);
            $hit = $two = 0.0;
            foreach ($p as $card => $chance) {
                [$m, $sm] = $add($n, $soft, $card);
                $hit += $chance * $of($m, $sm);
                $two += $chance * 2 * $stand($m);
            }
            $play[$up][$n][$soft] = [$hit > $s ? 'hit' : 'stand', $two > max($s, $hit)];
            return $value[$n][$soft] = $n === 21 ? $s : max($s, $hit);
        };
        for ($n = 4; $n <= 21; $n++) {
            $of($n, false);
            $n >= 12 ? $of($n, true) : null;
        }
    }
    return $play;
}

/** Play $hands through the game's own functions. */
function odds_jack(array $play, int $hands): array
{
    $sum = $sq = 0;
    for ($i = 0; $i < $hands; $i++) {
        $deck = backroom_shuffle_fast();
        $mine = [$deck[0], $deck[2]];
        $theirs = [$deck[1], $deck[3]];
        $deck = array_slice($deck, 4);
        $stake = 1;
        if (backroom_total($mine)[0] !== 21 && backroom_total($theirs)[0] !== 21) {
            $up = min($theirs[0] % 13 + 1, 10);
            while (true) {
                [$n, $soft] = backroom_total($mine);
                if ($n >= 21) {
                    break;
                }
                [$do, $double] = $play[$up][$n][$soft];
                if ($double && count($mine) === 2) {
                    $stake = 2;
                    $mine[] = array_shift($deck);
                    break;
                }
                if ($do === 'stand') {
                    break;
                }
                $mine[] = array_shift($deck);
            }
        }
        if (backroom_total($mine)[0] > 21) {
            $won = -$stake;
        } else {
            $theirs = count($mine) === 2 && backroom_total($mine)[0] === 21 ? $theirs : backroom_dealer($theirs, $deck);
            $won = $stake * (backroom_judge($mine, $theirs)[1] / 2 - 1);
        }
        $sum += $won;
        $sq += $won * $won;
    }
    $mean = $sum / $hands;
    return [$mean, sqrt(($sq / $hands - $mean * $mean) / $hands)];
}

/** backroom_shuffle() for six decks, without building the pack afresh for every hand (a shuffled pack shuffles as well as a new one). */
function backroom_shuffle_fast(): array
{
    static $pack = null;
    $pack ??= backroom_shuffle(MCC_BACK_DECKS, 52 * MCC_BACK_DECKS);
    $top = 52 * MCC_BACK_DECKS - 1;
    for ($i = 0; $i < 26; $i++) {
        $j = random_int($i, $top);
        $t = $pack[$i];
        $pack[$i] = $pack[$j];
        $pack[$j] = $t;
    }
    return array_slice($pack, 0, 26);
}

$play = odds_jack_play();
[$mean, $err] = odds_jack($play, $hands);
printf("jack_edge %.3f\njack_error %.3f\njack_hands %d\n", -100 * $mean, 100 * $err, $hands);
$d = odds_draw();
printf("draw_edge %.4f\ndraw_hands %d\ndraw_kinds %d\n", 100 * (1 - $d['return']), $d['hands'], $d['kinds']);
