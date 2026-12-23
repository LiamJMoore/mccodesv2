<?php
declare(strict_types=1);

/**
 * LMCodes: more for the dice of the Back Room (engine/mods/Backroom.php): a regular of the card rooms to play when no player is
 * waiting, and the same again with whoever you have just played.
 *
 * A game with a regular is for nothing. There is no stake, no prize and nothing to earn, so however well somebody learns to beat
 * them it moves no money. It is a row in v4_backroom_duels like any other, with `regular` set, `b` 0 and `stake` 0, and `winner`
 * is minus the regular's number when they win. It does not hold up a real game: a player may have one of each.
 *
 * THEY PLAY FAIR. backroom_dice_think() is given their own five dice, what has been claimed aloud, and the numbers that say what
 * they are like (engine/cards/regulars.php). It has no way to ask for the player's dice. Those who bluff at poker bluff here,
 * those who will not be moved there call here, and the tell in what they say is the same one. tools/dev/dice_sim.php plays them.
 */
const MCC_DICE_PRACTICE = 86400;           // seconds a game with a regular waits for the player
const MCC_DICE_LEAN = 4;                   // regulars at the bar at one time

/** Who is at the bar at this hour. */
function backroom_dice_in(?int $now = null): array
{
    $now ??= time();
    return array_slice(array_values(array_unique([...array_slice(regulars_tonight('k', $now), 0, 2), ...array_slice(regulars_tonight('m', $now), 0, 2), ...regulars_tonight('b', $now)])), 0, MCC_DICE_LEAN);
}

/** The game a player has going with a regular, or null. */
function backroom_dice_game(int $userid): ?array
{
    global $db;
    return $db->row("SELECT * FROM `v4_backroom_duels` WHERE `a` = ? AND `status` = 'live' AND `regular` > 0 ORDER BY `id` DESC LIMIT 1", [$userid]);
}

/** Chances that at least $need of $dice dice show a face, when each does with chance $p. */
function backroom_dice_least(int $need, int $dice, float $p): float
{
    if ($need <= 0) {
        return 1.0;
    }
    $sum = 0.0;
    $ways = 1;
    for ($k = 0; $k <= $dice; $k++) {
        $sum += $k >= $need ? $ways * $p ** $k * (1 - $p) ** ($dice - $k) : 0;
        $ways = intdiv($ways * ($dice - $k), $k + 1);
    }
    return $sum;
}

/**
 * What somebody with these five dice does: ['count' => 0 to call it a lie, 'face', 'mood' => 'strong', 'weak' or ''].
 * $claims is what has been said, as backroom_claims() gives it; $side is which of them is theirs; $who is how they play.
 */
function backroom_dice_think(string $mine, array $claims, string $side, array $who): array
{
    $last = $claims ? end($claims) : null;
    $trust = max(.1, 1 - ($who['bluff'] * .6 + $who['temper'] * .2) / 100);     // people who lie expect to be lied to
    $named = [];
    foreach ($claims as $c) {
        $named[$c['face']] = ($named[$c['face']] ?? false) || $c['who'] !== $side;
    }
    // how likely a claim is to be true, as it looks from here: a face the other side has named is likelier among their dice
    $chance = fn (int $count, int $face): float => backroom_dice_least($count - substr_count($mine, (string)$face), 5, 1 / 6 + (empty($named[$face]) ? 0 : $trust * .22));
    $may = [];
    for ($n = max(1, $last['count'] ?? 1); $n <= min(10, ($last['count'] ?? 1) + 2); $n++) {
        for ($f = 1; $f <= 6; $f++) {
            if (backroom_claim_beats($last, $n, $f)) {
                $may[] = [$n, $f, $chance($n, $f)];
            }
        }
    }
    $call = ['count' => 0, 'face' => 0, 'mood' => ''];
    if (!$may) {
        return $call;
    }
    // the highest claim they are comfortable with, or else the likeliest there is
    $comfort = .8 - $who['aggr'] * .004;
    $pick = null;
    foreach ($may as $m) {
        if ($m[2] >= $comfort) {
            $pick = $m;
        }
    }
    if ($pick === null) {
        usort($may, fn (array $a, array $b): int => $b[2] <=> $a[2] ?: $a[0] <=> $b[0]);
        $pick = $may[0];
    }
    $lie = regular_chance($who['bluff'] * .55);
    if ($lie) {
        // a small claim of something they do not hold
        $not = array_values(array_filter($may, fn (array $m): bool => $m[0] <= max(2, ($last['count'] ?? 1) + 1) && substr_count($mine, (string)$m[1]) === 0 && $m[2] > .04));
        $pick = $not ? $not[random_int(0, count($not) - 1)] : $pick;
    }
    if ($last !== null) {
        $doubt = 1 - $chance($last['count'], $last['face']) + ($who['sticky'] - 45) / 400;
        if ($doubt > .5 * $pick[2] + .27 + ($lie ? .15 : 0)) {
            return $call;
        }
    }
    return ['count' => $pick[0], 'face' => $pick[1], 'mood' => $pick[2] > .85 ? 'strong' : (substr_count($mine, (string)$pick[1]) === 0 && $pick[0] > 1 ? 'weak' : '')];
}

/** Five dice, thrown. */
function backroom_roll(): string
{
    $s = '';
    for ($i = 0; $i < 5; $i++) {
        $s .= random_int(1, 6);
    }
    return $s;
}

/** Sit down with a regular, for nothing. $after is the last such game the page knew of, so one press starts one game. Null, or why not. */
function backroom_dice_start(int $userid, int $level, int $regular, int $after): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $level, $regular, $after): ?string {
        $p = backroom_lock($userid, $level);
        if (!isset(regulars()[$regular])) {
            return 'There is nobody of that name at the bar.';
        }
        if (backroom_dice_after($userid) !== $after) {
            return 'They had already sat down.';
        }
        $db->exec("UPDATE `v4_backroom_duels` SET `status` = 'done', `ended` = 'left', `turn` = 0 WHERE `a` = ? AND `status` = 'live' AND `regular` > 0", [$userid]);
        $first = random_int(0, 1) === 1;
        $id = $db->insert('v4_backroom_duels', ['a' => $userid, 'regular' => $regular, 'stake' => 0, 'a_day' => $p['day'], 'a_dice' => backroom_roll(), 'b_dice' => backroom_roll(), 'status' => 'live', 'turn' => $userid, 'step' => 1,
            'said' => regular_line($regular, 'hello'), 'until' => time() + MCC_DICE_PRACTICE, 'made' => time()]);
        if (!$first) {
            backroom_dice_answer($id);
        }
        return null;
    });
}

/** The number of a player's latest game with a regular, or 0. */
function backroom_dice_after(int $userid): int
{
    global $db;
    return (int)$db->value('SELECT MAX(`id`) FROM `v4_backroom_duels` WHERE `a` = ? AND `regular` > 0', [$userid], 0);
}

/** The regular's turn, taken at once: a claim, or a call that ends it. The duel must be locked. */
function backroom_dice_answer(int $id): void
{
    global $db;
    $d = $db->row('SELECT * FROM `v4_backroom_duels` WHERE `id` = ?', [$id]);
    $n = (int)$d['regular'];
    $claims = backroom_claims($d);
    $m = backroom_dice_think($d['b_dice'], $claims, 'b', regular($n));
    if ($m['count'] === 0) {
        backroom_duel_end($d, backroom_claim_true($d, end($claims)) ? (int)$d['a'] : -$n, 'call');
        return;
    }
    $say = $m['mood'] !== '' && regular_chance(60) ? regular_line($n, $m['mood']) : (regular_chance(15) ? regular_line($n, 'chat') : ($claims ? '' : $d['said']));
    $db->exec('UPDATE `v4_backroom_duels` SET `claims` = CONCAT(`claims`, ?), `step` = `step` + 1, `turn` = `a`, `said` = ?, `until` = ? WHERE `id` = ?', ['b' . dechex($m['count']) . $m['face'], substr($say, 0, 160), time() + MCC_DICE_PRACTICE, $id]);
}

function backroom_claim_true(array $d, array $claim): bool
{
    return substr_count($d['a_dice'] . $d['b_dice'], (string)$claim['face']) >= $claim['count'];
}

/** How a player stands with the regulars at dice: [regular => [won, lost]]. */
function backroom_dice_score(int $userid): array
{
    global $db;
    $out = [];
    foreach ($db->all("SELECT `regular`, SUM(`winner` > 0) AS `won`, SUM(`winner` < 0) AS `lost` FROM `v4_backroom_duels` WHERE `a` = ? AND `status` = 'done' AND `regular` > 0 GROUP BY `regular`", [$userid]) as $r) {
        $out[(int)$r['regular']] = [(int)$r['won'], (int)$r['lost']];
    }
    return $out;
}

/** Why two players may not hold a stake between them today, or null. */
function backroom_duel_apart(int $a, int $b, int $stake): ?string
{
    global $db;
    if (accounts_shared([$a, $b])) {
        return 'They play from the same place as you. The house does not hold money between you.';
    }
    $levels = array_map('intval', array_column($db->all('SELECT `userid`, `level` FROM `users` WHERE `userid` IN (?, ?)', [$a, $b]), 'level', 'userid'));
    return abs(tables_between([$a, $b])["{$a}-{$b}"] ?? 0) + $stake > tables_pair_limit($levels[$a] ?? 1, $levels[$b] ?? 1)
        ? 'Enough money has gone between you two today, here and at the card tables. Play for less, or come back tomorrow.' : null;
}

/**
 * The same again: the same regular, or the same player for the same stake. If the other has already asked for the same, that is
 * taken up instead of asking them back. ['took' => they were waiting] or ['why' => sentence].
 */
function backroom_duel_again(int $userid, int $level, int $id): array
{
    global $db;
    $d = $db->row("SELECT * FROM `v4_backroom_duels` WHERE `id` = ? AND `status` = 'done' AND `winner` <> 0 AND ? IN (`a`, `b`)", [$id, $userid]);
    if ($d === null) {
        return ['why' => 'You have not played that game.'];
    }
    if ((int)$d['regular'] > 0) {
        $why = backroom_dice_start($userid, $level, (int)$d['regular'], $id);
        return $why === null ? ['took' => true] : ['why' => $why];
    }
    $them = (int)$d['a'] === $userid ? (int)$d['b'] : (int)$d['a'];
    for ($try = 0; $try < 2; $try++) {
        $offer = (int)$db->value("SELECT `id` FROM `v4_backroom_duels` WHERE `a` = ? AND `asked` = ? AND `stake` = ? AND `status` = 'offer' AND `until` > ? LIMIT 1", [$them, $userid, (int)$d['stake'], time()], 0);
        $why = $offer > 0 ? backroom_duel_take($userid, $level, $offer) : backroom_duel_offer($userid, $level, (int)$d['stake'], $them, $id);
        if ($why !== 'crossed') {
            return $why === null ? ['took' => $offer > 0] : ['why' => $why];
        }
    }
    return ['why' => 'They are asking you for the same. Look at what is on the table.'];
}
