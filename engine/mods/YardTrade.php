<?php
declare(strict_types=1);

/**
 * LMCodes: what goes over the wall at Blackmoor. Six small things, bought at the hatch in the yard and sold to the three tables.
 *
 * WHERE. The hatch is in the yard. The Window Table buys in the library, the Steam in the laundry, the Choir in the pen. Whoever is on at
 * that post at that bell may search you; at the empty post nobody can. The rounds repeat every hour for a week (Yard.php), so the work
 * is to learn them, not to be lucky.
 *
 * PRICES are worked out from the clock and move every MCC_YARD_PRICE bells. Each table is mad about one thing and has too much of
 * another, and that changes with the week. One purchase and one sale a bell, two of a thing at most; nothing can be sold at the bell
 * it was bought. Pockets hold four and are emptied when you leave, unless there is a loose brick to put them behind.
 *
 * WHAT IT PAYS: a careful seller clears about ten smokes an hour, and one who does not know the rounds about one, which count towards the 40 a day like all the rest (tools/dev/yard_sim.php).
 * Goods cannot be given to anybody or taken outside.
 */
const MCC_YARD_GOODS = ['tea' => [3, 'Tea'], 'sugar' => [2, 'Sugar'], 'candles' => [4, 'Candles'], 'stamps' => [5, 'Stamps'], 'marmalade' => [6, 'Marmalade'], 'valves' => [8, 'Radio valves']];     // what a thing goes for on an ordinary day, in smokes
const MCC_YARD_PRICE = 3;                  // bells between one price and the next
const MCC_YARD_TASTE = [150, 60];          // percent: what a table is mad about this week, and what it has too much of
const MCC_YARD_POCKET = 4;
const MCC_YARD_LOT = 2;                    // of a thing, in one go
const MCC_YARD_SEARCH = ['seat' => 10, 'minder' => 10, 'least' => 2, 'most' => 60];

/** What a thing goes for at a bell, before anybody's taste: percent of the ordinary price is between 65 and 145, and it walks rather than jumps. */
function yard_worth(string $good, int $bell): float
{
    $t = intdiv($bell, MCC_YARD_PRICE);
    $n = (int)array_search($good, array_keys(MCC_YARD_GOODS), true);
    $at = fn (int $t): int => art_random($t * 13 + $n * 7919)(65, 145);
    return MCC_YARD_GOODS[$good][0] * ($at($t) + $at($t + 1)) / 200;
}

/** What a table is mad about this week, and what it is tired of: [good, good]. */
function yard_taste(string $crowd, int $week): array
{
    $goods = array_keys(MCC_YARD_GOODS);
    $n = (int)array_search($crowd, array_keys(MCC_YARD_CROWDS), true);
    $from = art_random($week * 41 + 3)(0, 5);
    return [$goods[($from + $n * 2) % 6], $goods[($from + $n * 2 + 3) % 6]];
}

/** What the hatch asks for one. */
function yard_ask(array $y, string $good, int $bell): int
{
    return max(1, (int)round(yard_worth($good, $bell)) - (yard_seat($y) === 'steam' ? 1 : 0));
}

/** What a table gives for one. */
function yard_bid(string $crowd, string $good, int $bell): int
{
    [$mad, $tired] = yard_taste($crowd, yard_week($bell));
    return max(1, (int)round(yard_worth($good, $bell) * ($good === $mad ? MCC_YARD_TASTE[0] : ($good === $tired ? MCC_YARD_TASTE[1] : 100)) / 100));
}

function yard_room(array $y): int
{
    return max(0, MCC_YARD_POCKET + (isset($y['cell']['brick']) ? MCC_YARD_POCKET : 0) - array_sum($y['goods']));
}

/** How likely a search is at a post, in 100. */
function yard_search(array $y, int $bell, string $post): int
{
    $g = yard_guard($bell, $post);
    if ($g === '') {
        return 0;
    }
    $n = yard_person($g)['strict'] - intdiv((int)($y['folk'][$g]['s'] ?? 0), 5) - (yard_seat($y) === 'window' ? MCC_YARD_SEARCH['seat'] : 0) - ($y['minder'] ? MCC_YARD_SEARCH['minder'] : 0);
    return max(MCC_YARD_SEARCH['least'], min(MCC_YARD_SEARCH['most'], $n));
}

/** The guard at a post has a look. Null when nothing comes of it; or what is said, with the goods gone. Colley takes half and does not write it down. */
function yard_searched(array &$p, array &$y, int $bell, string $post, string $good, int $n): ?string
{
    $knew = yard_knows($y, $bell, $post);
    yard_learn($y, $bell, $post);
    if (random_int(1, 100) > yard_search($y, $bell, $post)) {
        return null;
    }
    $g = yard_guard($bell, $post);
    $gone = $g === 'colley' ? (int)ceil($n / 2) : $n;
    $y['goods'][$good] = max(0, ($y['goods'][$good] ?? 0) - $gone);
    $y['goods'] = array_filter($y['goods']);
    if ($g === 'colley') {
        yard_feel($y, 'colley', 2);
        return 'Mr Colley would like a word. The word is "half".' . ($knew ? ' You knew that he was on.' : '');
    }
    $p['heat'] = min(MCC_INSIDE_HEAT_MAX, (int)$p['heat'] + 1);
    return yard_person($g)['name'] . ($g === 'prewett' ? ' has woken up, at the worst moment of his life or yours.' : ' has asked you to turn out your pockets.') . ' It is all written down, and the heat goes up.' . ($knew ? '' : ' You know who has this post now, at least.');
}

function yard_buy(array &$p, array &$y, string $good, int $n): string
{
    $bell = yard_bell();
    if (!isset(MCC_YARD_GOODS[$good]) || $n < 1 || $n > MCC_YARD_LOT) {
        return 'The hatch has never heard of it.';
    }
    if ($y['bought_bell'] === $bell) {
        return 'The hatch is shut until the next bell.';
    }
    if ($n > yard_room($y)) {
        return 'You have room for ' . yard_room($y) . ' more. ' . (isset($y['cell']['brick']) ? '' : 'A loose brick would help.');
    }
    $cost = $n * yard_ask($y, $good, $bell);
    if ((int)$p['smokes'] < $cost) {
        return "That is {$cost} smokes. You have {$p['smokes']}.";
    }
    $p['smokes'] -= $cost;
    $y['bought_bell'] = $bell;
    $y['goods'][$good] = ($y['goods'][$good] ?? 0) + $n;
    $what = MCC_YARD_GOODS[$good][1];
    $no = yard_searched($p, $y, $bell, 'yard', $good, $n);
    return $no === null ? play_outcome('win', "{$what}, {$n} of them", "The hatch opens the width of a hand. <b class='sm down'>&minus;{$cost} smokes</b>")
        : play_outcome('lose', 'Seen at the hatch', e($no) . " <b class='sm down'>&minus;{$cost} smokes</b>");
}

function yard_sell(array &$p, array &$y, string $crowd, string $good, int $n): string
{
    $bell = yard_bell();
    if (!isset(MCC_YARD_CROWDS[$crowd]) || !isset(MCC_YARD_GOODS[$good]) || $n < 1 || $n > MCC_YARD_LOT) {
        return 'There is nobody to sell that to.';
    }
    if ($y['trouble'] === $crowd) {
        return 'They would sooner take it off you. Settle it with them first.';
    }
    if ($y['bought_bell'] === $bell || $y['sold_bell'] === $bell) {
        return 'Not at this bell. Nobody deals twice while the same guards are looking.';
    }
    if (($y['goods'][$good] ?? 0) < $n) {
        return 'You have not got that many.';
    }
    $room = MCC_INSIDE_SMOKES_A_DAY - (int)$p['day_smokes'];
    if ($room <= 0) {
        return 'You have had all the smokes that a day allows. Keep it for tomorrow.';
    }
    $y['sold_bell'] = $bell;
    $no = yard_searched($p, $y, $bell, MCC_YARD_CROWDS[$crowd][1], $good, $n);
    $left = $no === null ? $n : (yard_guard($bell, MCC_YARD_CROWDS[$crowd][1]) === 'colley' ? intdiv($n, 2) : 0);
    if ($left === 0) {
        return play_outcome('lose', 'That is not going to be sold', e((string)$no));
    }
    $y['goods'][$good] -= $left;
    $y['goods'] = array_filter($y['goods']);
    $got = inside_smokes($p, $left * yard_bid($crowd, $good, $bell));
    $y['sold'] += $left;
    $y["c_{$crowd}"] = min(100, $y["c_{$crowd}"] + 1);
    return play_outcome('win', 'Sold: ' . lcfirst(MCC_YARD_GOODS[$good][1]) . ($left > 1 ? ", {$left} of them" : ''), ($no !== null ? e($no) . ' ' : 'Under a table, over a hand, and gone. ') . "<b class='sm'>+{$got} smokes</b>");
}
