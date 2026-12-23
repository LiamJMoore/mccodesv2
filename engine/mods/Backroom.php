<?php
declare(strict_types=1);

/**
 * The Back Room: cards and dice for game money, behind the barber's.
 *
 * Dice against a regular, for nothing, and the same again are in BackroomDice.php.
 *
 * Three games. Blackjack and the draw machine are played against the house, which always has a small edge; the edge is
 * printed on the page and worked out by tools/dev/backroom_odds.php, which the tests run. Dice are played between two
 * players for equal stakes held here until somebody wins.
 *
 * The cards are shuffled when the stake is paid and stay in the database: the browser is sent only what its player may
 * see, and loading the page again deals nothing. Every move names the game and the step it answers, so the same move sent
 * twice, or from several logins, is made once. A player's row in v4_backroom_players is the lock.
 *
 * What it does to the economy: it takes money out. A player who stakes as much as the default loss limit allows can expect
 * to lose, on average, about $1.20 of each $100 put on blackjack and $2.50 of each $100 in the machine; 100 hands a
 * day at the biggest stake costs, on average, about -$1,500 a day at level 5, -$6,000 at level 20 and -$15,000 at level 50.
 * Dice move money between players and the house keeps 2% of the pot. Nothing here earns money over time, so winnings need
 * no cap; what one player may lose to another in a day at dice, poker and Crosstown together has one (tables_pair_limit). Gold and real money never come into it.
 */
const MCC_BACK_GAMES = ['jack' => 'Blackjack', 'draw' => 'The machine', 'dice' => 'Dice', 'race' => 'The races', 'hold' => 'Card rooms', 'mate' => 'Crosstown',
    'slot' => 'Slot machines', 'roul' => 'Roulette', 'box' => 'Lucky boxes'];       // the last three are played on the floor (engine/mods/Casino.php), under the same limit
const MCC_BACK_STAKE_MIN = 100;
const MCC_BACK_STAKE_STEP = 10;            // stakes are whole tens, so three-to-two never rounds
const MCC_BACK_STAKE_PER_LEVEL = 250;      // the biggest stake against the house, for each level...
const MCC_BACK_DICE_PER_LEVEL = 1000;      // ...and against another player
const MCC_BACK_LOSS_PER_LEVEL = 2500;      // the most a player may lose in a day, for each level
const MCC_BACK_LEVEL_FLOOR = 2;            // a new player gets the limits of this level
const MCC_BACK_LEVEL_CAP = 50;             // nobody gets more than the limits of this level

const MCC_BACK_DECKS = 6;                  // blackjack is dealt from this many, shuffled for every hand
const MCC_BACK_JACK_EDGE = '1.2';          // percent of the first stake, for a player who makes no mistakes
/** The draw machine: what a hand pays, for each $1 staked. Changing a line changes the edge: run tools/dev/backroom_odds.php. */
const MCC_BACK_PAYS = ['royal' => 400, 'sflush' => 50, 'four' => 25, 'full' => 8, 'flush' => 6, 'straight' => 4, 'three' => 3, 'twopair' => 2, 'high' => 1];
const MCC_BACK_PAY_NAMES = ['royal' => 'Royal flush', 'sflush' => 'Straight flush', 'four' => 'Four of a kind', 'full' => 'Full house', 'flush' => 'Flush', 'straight' => 'Straight',
    'three' => 'Three of a kind', 'twopair' => 'Two pair', 'high' => 'Pair of jacks or better'];
const MCC_BACK_DRAW_EDGE = '2.5';

const MCC_BACK_DICE_FEE = 2;               // percent of the pot the house keeps
const MCC_BACK_DICE_OFFER = 3600;          // an offer nobody takes is paid back after this many seconds
const MCC_BACK_DICE_TURN = 900;            // seconds to answer a claim, or the pot goes to the other player
const MCC_BACK_WIRE_POT = 50000;           // a pot this big makes the Wire

// ---- limits ----------------------------------------------------------------------------------------------------------

function backroom_level(int $level): int
{
    return max(MCC_BACK_LEVEL_FLOOR, min(MCC_BACK_LEVEL_CAP, $level));
}

function backroom_max_stake(int $level, string $game): int
{
    return backroom_level($level) * ($game === 'dice' ? MCC_BACK_DICE_PER_LEVEL : MCC_BACK_STAKE_PER_LEVEL);
}

/**
 * The player's row, locked, with today's loss limit in it. The limit is set by the first stake of the day and can only
 * come down until midnight: not by asking, and not by gaining a level. Call it inside a transaction, before any other read.
 */
function backroom_lock(int $userid, int $level): array
{
    global $db;
    $today = date('Y-m-d');
    // this statement takes the lock whether or not the row was there; locking a missing row and then adding it would let two logins block each other
    $db->run("INSERT INTO `v4_backroom_players` (`userid`, `day`) VALUES (?, '2000-01-01') ON DUPLICATE KEY UPDATE `userid` = VALUES(`userid`)", [$userid]);
    $p = $db->row('SELECT * FROM `v4_backroom_players` WHERE `userid` = ? FOR UPDATE', [$userid]);
    if ($p['day'] !== $today) {
        $p['day_limit'] = backroom_new_limit($level, $p['own_limit'] === null ? null : (int)$p['own_limit']);
        $p['day'] = $today;
        $db->run('UPDATE `v4_backroom_players` SET `day` = ?, `day_limit` = ? WHERE `userid` = ?', [$today, $p['day_limit'], $userid]);
    }
    return $p;
}

/** Today's limit and how much of it is left, for showing. Money on the table counts as lost until it comes back. */
function backroom_today(int $userid, int $level): array
{
    global $db;
    $p = $db->row('SELECT `p`.*, (SELECT COALESCE(SUM(`staked`), 0) - COALESCE(SUM(`returned`), 0) FROM `v4_backroom_days` AS `d` WHERE `d`.`userid` = `p`.`userid` AND `d`.`day` = `p`.`day`) AS `lost`
                   FROM `v4_backroom_players` AS `p` WHERE `p`.`userid` = ?', [$userid]);
    $own = isset($p['own_limit']) ? (int)$p['own_limit'] : null;
    if ($p === null || $p['day'] !== date('Y-m-d')) {            // nothing played yet today
        $limit = backroom_new_limit($level, $own);
        return ['limit' => $limit, 'own' => $own, 'left' => $limit];
    }
    return ['limit' => (int)$p['day_limit'], 'own' => $own, 'left' => max(0, (int)$p['day_limit'] - (int)$p['lost'])];
}

/** The limit a day starts with: the house's for this level, or the player's own if that is lower. */
function backroom_new_limit(int $level, ?int $own): int
{
    return min(backroom_level($level) * MCC_BACK_LOSS_PER_LEVEL, $own ?? PHP_INT_MAX);
}

function backroom_left(array $p): int
{
    global $db;
    $lost = (int)$db->value('SELECT COALESCE(SUM(`staked`), 0) - COALESCE(SUM(`returned`), 0) FROM `v4_backroom_days` WHERE `userid` = ? AND `day` = ?', [(int)$p['userid'], $p['day']], 0);
    return max(0, (int)$p['day_limit'] - $lost);
}

/** Set the player's own limit. Lower than today's: in force now. Higher: from tomorrow. True if it changed today. */
function backroom_set_limit(int $userid, int $level, ?int $amount): bool
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $level, $amount) {
        $p = backroom_lock($userid, $level);
        $now = $amount !== null && $amount < (int)$p['day_limit'];
        $db->run('UPDATE `v4_backroom_players` SET `own_limit` = ?, `day_limit` = ? WHERE `userid` = ?', [$amount, $now ? $amount : (int)$p['day_limit'], $userid]);
        return $now;
    });
}

/** Add to a day's sums. A return is counted on the day its stake was paid. */
function backroom_count(int $userid, string $day, string $game, int $plays, int $staked, int $returned): void
{
    global $db;
    $db->run('INSERT INTO `v4_backroom_days` (`userid`, `day`, `game`, `plays`, `staked`, `returned`) VALUES (?, ?, ?, ?, ?, ?)
              ON DUPLICATE KEY UPDATE `plays` = `plays` + VALUES(`plays`), `staked` = `staked` + VALUES(`staked`), `returned` = `returned` + VALUES(`returned`)', [$userid, $day, $game, $plays, $staked, $returned]);
}

/**
 * Take a stake, if the rules, the limit and the player's pocket allow it. $p is the player's locked row.
 * Null when it was taken, or a sentence saying why not.
 */
function backroom_stake(array $p, string $game, int $stake, int $max, int $plays = 1): ?string
{
    $left = backroom_left($p);
    if ($stake < MCC_BACK_STAKE_MIN || $stake % MCC_BACK_STAKE_STEP !== 0) {
        return 'Stakes start at ' . money_formatter(MCC_BACK_STAKE_MIN) . ' and go up in steps of ' . money_formatter(MCC_BACK_STAKE_STEP) . '.';
    }
    if ($stake > $max) {
        return 'The most you can stake is ' . money_formatter($max) . '.';
    }
    if ($stake > $left) {
        return $left < MCC_BACK_STAKE_MIN ? 'You have reached your loss limit for today. The table opens to you again at midnight.' : 'That could take you past your loss limit. You have ' . money_formatter($left) . ' of it left today.';
    }
    if (!wallet_take((int)$p['userid'], 'money', $stake)) {
        return 'You do not have that much on you.';
    }
    backroom_count((int)$p['userid'], $p['day'], $game, $plays, $stake, 0);
    return null;
}

/** This week, Monday to now: a row for each game played. */
function backroom_week(int $userid): array
{
    global $db;
    return $db->all('SELECT `game`, SUM(`plays`) AS `plays`, SUM(`staked`) AS `staked`, SUM(`returned`) AS `returned` FROM `v4_backroom_days` WHERE `userid` = ? AND `day` >= ? GROUP BY `game`',
        [$userid, date('Y-m-d', strtotime('monday this week'))]);
}

// ---- cards: a card is 0 to 51, thirteen of each suit from the ace up ---------------------------------------------------

/** The first $n cards off $decks shuffled decks. */
function backroom_shuffle(int $decks, int $n): array
{
    $pack = [];
    for ($i = 0; $i < 52 * $decks; $i++) {
        $pack[] = $i % 52;
    }
    $top = count($pack) - 1;
    for ($i = 0; $i < $n; $i++) {
        $j = random_int($i, $top);
        [$pack[$i], $pack[$j]] = [$pack[$j], $pack[$i]];
    }
    return array_slice($pack, 0, $n);
}

/** Cards as stored: two digits each. */
function backroom_pack(array $cards): string
{
    return implode('', array_map(fn ($c) => sprintf('%02d', $c), $cards));
}

function backroom_unpack(string $s): array
{
    return $s === '' ? [] : array_map('intval', str_split($s, 2));
}

/** A blackjack hand: [total, whether an ace is still counting as eleven]. */
function backroom_total(array $cards): array
{
    $n = 0;
    $ace = false;
    foreach ($cards as $c) {
        $r = $c % 13;
        $n += $r > 9 ? 10 : $r + 1;
        $ace = $ace || $r === 0;
    }
    return $ace && $n <= 11 ? [$n + 10, true] : [$n, false];
}

/** The dealer draws to sixteen, and to a soft seventeen. Takes cards off the front of $deck. */
function backroom_dealer(array $hand, array &$deck): array
{
    while (true) {
        [$n, $soft] = backroom_total($hand);
        if ($n > 17 || ($n === 17 && !$soft)) {
            return $hand;
        }
        $hand[] = array_shift($deck);
    }
}

/** Who won a finished hand, and what comes back for each $2 staked: ['natural', 5]. The player has not gone over. */
function backroom_judge(array $mine, array $theirs): array
{
    [$m] = backroom_total($mine);
    [$t] = backroom_total($theirs);
    $bj = $m === 21 && count($mine) === 2;
    $dj = $t === 21 && count($theirs) === 2;
    if ($bj || $dj) {
        return $bj && $dj ? ['push', 2] : ($bj ? ['natural', 5] : ['beaten', 0]);
    }
    return $t > 21 ? ['broke', 4] : ($m > $t ? ['won', 4] : ($m === $t ? ['push', 2] : ['beaten', 0]));
}

/** The best line of the pay table five cards make, or '' for nothing. */
function backroom_hand(array $cards): string
{
    $ranks = $suits = 0;
    $n = [];
    foreach ($cards as $c) {
        $r = $c % 13;
        $n[$r] = ($n[$r] ?? 0) + 1;
        $ranks |= 1 << $r;
        $suits |= 1 << intdiv($c, 13);
    }
    if (count($n) === 5) {
        $flush = ($suits & ($suits - 1)) === 0;
        $royal = $ranks === 0b1111000000001;
        $straight = $royal || $ranks === 31 * ($ranks & -$ranks);
        return $straight && $flush ? ($royal ? 'royal' : 'sflush') : ($flush ? 'flush' : ($straight ? 'straight' : ''));
    }
    if (count($n) === 4) {
        $pair = array_search(2, $n, true);
        return $pair === 0 || $pair > 9 ? 'high' : '';
    }
    $most = max($n);
    return count($n) === 3 ? ($most === 3 ? 'three' : 'twopair') : ($most === 4 ? 'four' : 'full');
}

// ---- games against the house -----------------------------------------------------------------------------------------

/** The player's latest game of a kind, finished or not, or null. Changing it is safe while the player's row is locked. */
function backroom_game(int $userid, string $game): ?array
{
    global $db;
    return $db->row('SELECT * FROM `v4_backroom_games` WHERE `userid` = ? AND `game` = ? ORDER BY `id` DESC LIMIT 1', [$userid, $game]);
}

/**
 * Pay the stake and deal. $after is the game the player's page was showing (0 for none): if another has been dealt since,
 * this was the same press arriving again, and nothing happens. ['game' => row] or ['why' => sentence].
 */
function backroom_deal(int $userid, int $level, string $game, int $stake, int $after): array
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $level, $game, $stake, $after) {
        $p = backroom_lock($userid, $level);
        $last = backroom_game($userid, $game);
        if ($last !== null && (int)$last['open'] === 1) {
            return ['why' => 'You already have a hand on the table. Finish it first.'];
        }
        if ((int)($last['id'] ?? 0) !== $after) {
            return ['why' => 'That hand had already been dealt.'];
        }
        $why = backroom_stake($p, $game, $stake, backroom_max_stake($level, $game));
        if ($why !== null) {
            return ['why' => $why];
        }
        $deck = $game === 'jack' ? backroom_shuffle(MCC_BACK_DECKS, 44) : backroom_shuffle(1, 10);     // 44: more than any hand can use
        $n = $game === 'jack' ? 4 : 5;
        $mine = $game === 'jack' ? [$deck[0], $deck[2]] : array_slice($deck, 0, 5);
        $theirs = $game === 'jack' ? [$deck[1], $deck[3]] : [];
        if ($last !== null) {
            $db->exec('DELETE FROM `v4_backroom_games` WHERE `id` = ?', [(int)$last['id']]);
        }
        $db->insert('v4_backroom_games', ['userid' => $userid, 'game' => $game, 'day' => $p['day'], 'stake' => $stake, 'deck' => backroom_pack($deck), 'drawn' => $n,
            'mine' => backroom_pack($mine), 'theirs' => backroom_pack($theirs), 'at' => time()]);
        $g = backroom_game($userid, $game);
        // a natural on either side ends the hand before the player has a choice to make
        if ($game === 'jack' && (backroom_total($mine)[0] === 21 || backroom_total($theirs)[0] === 21)) {
            [$result, $back] = backroom_judge($mine, $theirs);
            $g = backroom_finish($g, $mine, $theirs, 4, $result, intdiv($stake * $back, 2));
        }
        return ['game' => $g];
    });
}

/** Close a game and pay what it pays. Inside the caller's transaction. */
function backroom_finish(array $g, array $mine, array $theirs, int $drawn, string $result, int $paid): array
{
    global $db;
    $db->exec('UPDATE `v4_backroom_games` SET `mine` = ?, `theirs` = ?, `drawn` = ?, `open` = 0, `step` = `step` + 1, `result` = ?, `paid` = ?, `doubled_on` = ? WHERE `id` = ? AND `open` = 1',
        [backroom_pack($mine), backroom_pack($theirs), $drawn, $result, $paid, $g['doubled_on'], (int)$g['id']]);
    if ($paid > 0) {
        wallet_give((int)$g['userid'], 'money', $paid);
        // a stake paid in two parts comes back in two parts, each to the day it was paid
        $second = $g['doubled_on'] === null ? 0 : intdiv($paid, 2);
        backroom_count((int)$g['userid'], $g['day'], $g['game'], 0, 0, $paid - $second);
        if ($second > 0) {
            backroom_count((int)$g['userid'], $g['doubled_on'], $g['game'], 0, 0, $second);
        }
    }
    return backroom_game((int)$g['userid'], $g['game']);
}

/** What a player has put on a game. */
function backroom_staked(array $g): int
{
    return (int)$g['stake'] * ($g['doubled_on'] === null ? 1 : 2);
}

/** Hit, stand or double, if the hand is still at the step the player saw. ['game' => row] or ['why' => sentence]. */
function backroom_jack(int $userid, int $level, int $id, int $step, string $do): array
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $level, $id, $step, $do) {
        $p = backroom_lock($userid, $level);
        $g = backroom_game($userid, 'jack');
        if ($g === null || (int)$g['id'] !== $id || (int)$g['open'] !== 1 || (int)$g['step'] !== $step) {
            return ['why' => 'That move had already been made.'];
        }
        $mine = backroom_unpack($g['mine']);
        $theirs = backroom_unpack($g['theirs']);
        $deck = array_slice(backroom_unpack($g['deck']), (int)$g['drawn']);
        if ($do === 'double') {
            if (count($mine) !== 2) {
                return ['why' => 'You can double only on your first two cards.'];
            }
            $why = backroom_stake($p, 'jack', (int)$g['stake'], (int)$g['stake'], 0);
            if ($why !== null) {
                return ['why' => $why];
            }
            $g['doubled_on'] = $p['day'];
        }
        if ($do !== 'stand') {
            $mine[] = array_shift($deck);
        }
        [$n] = backroom_total($mine);
        if ($do === 'hit' && $n < 21) {
            $db->exec('UPDATE `v4_backroom_games` SET `mine` = ?, `drawn` = `drawn` + 1, `step` = `step` + 1 WHERE `id` = ?', [backroom_pack($mine), $id]);
            return ['game' => backroom_game($userid, 'jack')];
        }
        if ($n > 21) {
            [$result, $back] = ['bust', 0];
        } else {
            $theirs = backroom_dealer($theirs, $deck);
            [$result, $back] = backroom_judge($mine, $theirs);
        }
        return ['game' => backroom_finish($g, $mine, $theirs, 44 - count($deck), $result, intdiv(backroom_staked($g) * $back, 2))];
    });
}

/** Draw: keep the cards at these places (0 to 4) and replace the rest with the next off the same deck. */
function backroom_draw(int $userid, int $level, int $id, array $hold): array
{
    global $db;
    return $db->transaction(function () use ($userid, $level, $id, $hold) {
        backroom_lock($userid, $level);
        $g = backroom_game($userid, 'draw');
        if ($g === null || (int)$g['id'] !== $id || (int)$g['open'] !== 1) {
            return ['why' => 'That hand had already been drawn.'];
        }
        $deck = backroom_unpack($g['deck']);
        $mine = backroom_unpack($g['mine']);
        $next = 5;
        foreach ($mine as $i => $c) {
            if (!in_array($i, $hold, true)) {
                $mine[$i] = $deck[$next++];
            }
        }
        $line = backroom_hand($mine);
        $g = backroom_finish($g, $mine, [], $next, $line === '' ? 'none' : $line, (int)$g['stake'] * (MCC_BACK_PAYS[$line] ?? 0));
        if ($line === 'royal') {
            wire_post('money', $userid, 'drew a royal flush in the Back Room');
        }
        return ['game' => $g, 'held' => $hold];
    });
}

/** The card saying how a game ended. Less back than was staked is never shown as a win. */
function backroom_said(array $g): string
{
    $staked = backroom_staked($g);
    $paid = (int)$g['paid'];
    $tone = $g['result'] === 'royal' ? 'jackpot' : ($paid > $staked ? 'win' : ($paid === $staked ? 'info' : 'lose'));
    if ($g['game'] === 'jack') {
        [$m] = backroom_total(backroom_unpack($g['mine']));
        [$t] = backroom_total(backroom_unpack($g['theirs']));
        [$title, $text] = [
            'natural' => ['Blackjack', 'An ace and a ten off the top. That pays three to two.'],
            'won' => ['You win', "Your {$m} beats the dealer's {$t}."],
            'broke' => ['Dealer goes over', "The dealer drew to {$t}. Your {$m} stands."],
            'push' => ['A push', "{$m} each. Your stake comes back."],
            'bust' => ['Over', "{$m}. The dealer takes your stake without turning a card."],
            'beaten' => ['Dealer wins', count(backroom_unpack($g['theirs'])) === 2 && $t === 21 ? 'The dealer had blackjack.' : "The dealer's {$t} beats your {$m}."],
        ][$g['result']];
    } else {
        $title = MCC_BACK_PAY_NAMES[$g['result']] ?? 'Nothing';
        $text = $g['result'] === 'none' ? 'No hand on the pay table.' : ($g['result'] === 'high' ? 'That gets your stake back and no more.' : 'Pays ' . MCC_BACK_PAYS[$g['result']] . ' for 1.');
    }
    return play_outcome($tone, $title, $text, ['money' => $paid - $staked]);
}

// ---- dice between two players ----------------------------------------------------------------------------------------

/** The claims made so far, oldest first: [['who' => 'a', 'count' => 3, 'face' => 5], ...]. Stored three characters each: a35. */
function backroom_claims(array $d): array
{
    return $d['claims'] === '' ? [] : array_map(fn ($c) => ['who' => $c[0], 'count' => (int)hexdec($c[1]), 'face' => (int)$c[2]], str_split($d['claims'], 3));
}

/** A claim must name more dice than the last, or as many of a higher face. */
function backroom_claim_beats(?array $last, int $count, int $face): bool
{
    return $count >= 1 && $count <= 10 && $face >= 1 && $face <= 6 && ($last === null || $count > $last['count'] || ($count === $last['count'] && $face > $last['face']));
}

/** The chance, in percent, that a claim is true for somebody who can see $dice and not the other five. */
function backroom_claim_chance(string $dice, int $count, int $face): int
{
    $need = $count - substr_count($dice, (string)$face);
    if ($need <= 0) {
        return 100;
    }
    $p = 0.0;
    for ($k = $need; $k <= 5; $k++) {
        $p += [1, 5, 10, 10, 5, 1][$k] * (1 / 6) ** $k * (5 / 6) ** (5 - $k);
    }
    return (int)round($p * 100);
}

/** The duel a player is in with another player: their own offer, or one being played. */
function backroom_duel_of(int $userid): ?array
{
    global $db;
    return $db->row("SELECT * FROM `v4_backroom_duels` WHERE `a` = ? AND `status` IN ('offer', 'live') AND `regular` = 0 UNION ALL SELECT * FROM `v4_backroom_duels` WHERE `b` = ? AND `status` = 'live' LIMIT 1", [$userid, $userid]);
}

/**
 * Offer a duel to one player ($to) or to anybody (0). Null when it is on the table, or why not. $again is the duel it follows, if it is
 * for the same again: then 'crossed' says that the other had asked for the same a moment before.
 */
function backroom_duel_offer(int $userid, int $level, int $stake, int $to, int $again = 0): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $level, $stake, $to, $again) {
        if ($again > 0 && $to < $userid) {
            $db->row('SELECT `userid` FROM `v4_backroom_players` WHERE `userid` = ? FOR UPDATE', [$to]);
        }
        $p = backroom_lock($userid, $level);
        if ($again > 0 && $to > $userid) {                     // both rows, lowest first: two who press at the same moment take turns
            $db->row('SELECT `userid` FROM `v4_backroom_players` WHERE `userid` = ? FOR UPDATE', [$to]);
        }
        if ($again > 0 && $db->value("SELECT 1 FROM `v4_backroom_duels` WHERE `a` = ? AND `asked` = ? AND `stake` = ? AND `status` = 'offer' AND `until` > ? LIMIT 1", [$to, $userid, $stake, time()]) !== null) {
            return 'crossed';
        }
        if (backroom_duel_of($userid) !== null) {
            return 'You already have dice on the table.';
        }
        if ($to === $userid) {
            return 'You cannot play yourself. You would see the dice.';
        }
        $them = $to > 0 ? $db->row('SELECT `userid`, `username`, `user_level`, `level`, `fedjail` FROM `users` WHERE `userid` = ?', [$to]) : null;
        if ($to > 0 && ($them === null || (int)$them['fedjail'] > 0 || talk_ignores($to, $userid))) {
            return 'They are not to be found.';
        }
        if ($them !== null && (int)$them['user_level'] === 0) {
            return e($them['username']) . ' does not play dice. The regulars at the bar do.';
        }
        if ($them !== null && ($no = talk_blocks($userid, $to)) !== null) {
            return $no;
        }
        if ($them !== null && $stake > backroom_max_stake((int)$them['level'], 'dice')) {
            return 'Their level lets them stake no more than ' . money_formatter(backroom_max_stake((int)$them['level'], 'dice')) . '.';
        }
        $why = ($to > 0 ? backroom_duel_apart($userid, $to, $stake) : null) ?? backroom_stake($p, 'dice', $stake, backroom_max_stake($level, 'dice'));
        if ($why !== null) {
            return $why;
        }
        // one message an hour to the same player, however often the offer is made and taken back; and one after each game played, for the same again
        $told = $to > 0 && $db->value('SELECT 1 FROM `v4_backroom_duels` WHERE `a` = ? AND `asked` = ? AND `made` > ? AND `id` > ? LIMIT 1', [$userid, $to, time() - 3600, $again]) !== null;
        $db->insert('v4_backroom_duels', ['a' => $userid, 'asked' => $to, 'stake' => $stake, 'a_day' => $p['day'], 'until' => time() + MCC_BACK_DICE_OFFER, 'made' => time()]);
        if ($to > 0 && !$told) {
            $name = e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid]));
            event_add($to, "<a href='viewuser.php?u={$userid}'>{$name}</a> wants to roll dice with you" . ($again > 0 ? ' again' : '') . ' for ' . money_formatter($stake) . ". <a href='backroom.php?t=dice'>The Back Room</a>");
        }
        return null;
    });
}

/** End an offer that was not taken and give the stake back. The duel must be locked. */
function backroom_duel_refund(array $d, string $how): void
{
    global $db;
    if ($db->exec("UPDATE `v4_backroom_duels` SET `status` = 'done', `ended` = ? WHERE `id` = ? AND `status` = 'offer'", [$how, (int)$d['id']]) === 1) {
        wallet_give((int)$d['a'], 'money', (int)$d['stake']);
        backroom_count((int)$d['a'], $d['a_day'], 'dice', 0, 0, (int)$d['stake']);
    }
}

/** Pay the pot, less the house's cut, to the winner. The duel must be locked. */
function backroom_duel_end(array $d, int $winner, string $how): void
{
    global $db;
    if ($db->exec("UPDATE `v4_backroom_duels` SET `status` = 'done', `winner` = ?, `ended` = ?, `turn` = 0, `step` = `step` + 1 WHERE `id` = ? AND `status` = 'live'", [$winner, $how, (int)$d['id']]) !== 1) {
        return;
    }
    if ((int)$d['regular'] > 0) {                              // for nothing: all that changes hands is a remark
        $db->exec('UPDATE `v4_backroom_duels` SET `said` = ? WHERE `id` = ?', [substr(regular_line((int)$d['regular'], $winner > 0 ? 'lose' : 'win'), 0, 160), (int)$d['id']]);
        return;
    }
    $prize = backroom_prize((int)$d['stake']);
    $loser = $winner === (int)$d['a'] ? (int)$d['b'] : (int)$d['a'];
    wallet_give($winner, 'money', $prize);
    backroom_count($winner, $winner === (int)$d['a'] ? $d['a_day'] : $d['b_day'], 'dice', 0, 0, $prize);
    // for the limits and for staff. It is odd to call a claim that your own dice show to be true
    $claims = backroom_claims($d);
    $last = $claims ? end($claims) : null;
    tables_flow($loser, $winner, (int)$d['stake'], 1, $how === 'call' && $last !== null && $last['who'] !== ($loser === (int)$d['a'] ? 'a' : 'b') && substr_count($d[$loser === (int)$d['a'] ? 'a_dice' : 'b_dice'], (string)$last['face']) >= $last['count'] ? 1 : 0);
    $names = array_column($db->all('SELECT `userid`, `username` FROM `users` WHERE `userid` IN (?, ?)', [$winner, $loser]), 'username', 'userid');
    $why = ['call' => 'on a called claim', 'clock' => 'when the clock ran out'][$how] ?? '';
    foreach ([[$winner, $loser, 'You beat', ' and took ' . money_formatter($prize)], [$loser, $winner, 'You lost to', ' and your ' . money_formatter((int)$d['stake'])]] as [$to, $other, $did, $sum]) {
        if ($to !== (int)($GLOBALS['userid'] ?? 0)) {                 // whoever made the last move is looking at the page
            event_add($to, "{$did} <a href='viewuser.php?u={$other}'>" . e($names[$other] ?? 'someone') . "</a> at dice {$why}{$sum}. <a href='backroom.php?t=dice'>See the dice</a>");
        }
    }
    if ((int)$d['stake'] * 2 >= MCC_BACK_WIRE_POT) {
        wire_post('money', $winner, 'won ' . money_formatter($prize) . ' at dice from ' . ($names[$loser] ?? 'someone'));
    }
}

/** What the winner of a duel receives. */
function backroom_prize(int $stake): int
{
    return $stake * 2 - intdiv($stake * 2 * MCC_BACK_DICE_FEE, 100);
}

/** Put a duel right if its time is up: an offer is refunded, a player who did not answer loses. The duel must be locked. True if it was over. */
function backroom_duel_overdue(array $d): bool
{
    global $db;
    if ((int)$d['until'] > time() || $d['status'] === 'done') {
        return false;
    }
    if ((int)$d['regular'] > 0) {
        $db->exec("UPDATE `v4_backroom_duels` SET `status` = 'done', `ended` = 'left', `turn` = 0 WHERE `id` = ?", [(int)$d['id']]);
        return true;
    }
    $d['status'] === 'offer' ? backroom_duel_refund($d, 'expired') : backroom_duel_end($d, (int)$d['turn'] === (int)$d['a'] ? (int)$d['b'] : (int)$d['a'], 'clock');
    return true;
}

/** Settle every duel whose time is up. Runs whenever anybody opens the page. */
function backroom_duel_sweep(): void
{
    global $db;
    foreach ($db->all("SELECT `id` FROM `v4_backroom_duels` WHERE `status` IN ('offer', 'live') AND `until` <= ? LIMIT 10", [time()]) as $r) {
        $db->transaction(function () use ($db, $r) {
            $d = $db->row('SELECT * FROM `v4_backroom_duels` WHERE `id` = ? FOR UPDATE', [(int)$r['id']]);
            if ($d !== null) {
                backroom_duel_overdue($d);
            }
        });
    }
}

/** Take back your own offer, or turn down one made to you. */
function backroom_duel_drop(int $userid, int $id): bool
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $id) {
        $d = $db->row('SELECT * FROM `v4_backroom_duels` WHERE `id` = ? FOR UPDATE', [$id]);
        if ($d === null || $d['status'] !== 'offer' || !in_array($userid, [(int)$d['a'], (int)$d['asked']], true)) {
            return false;
        }
        backroom_duel_refund($d, (int)$d['a'] === $userid ? 'dropped' : 'declined');
        if ((int)$d['a'] !== $userid) {
            event_add((int)$d['a'], 'Your offer of dice was turned down. Your ' . money_formatter((int)$d['stake']) . ' is back in your pocket.');
        }
        return true;
    });
}

/** Take up an offer: match the stake, and both sides roll. The player who takes it is here, so they claim first. */
function backroom_duel_take(int $userid, int $level, int $id): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $level, $id) {
        $d = $db->row('SELECT * FROM `v4_backroom_duels` WHERE `id` = ? FOR UPDATE', [$id]);
        if ($d === null || $d['status'] !== 'offer' || (int)$d['a'] === $userid || !in_array((int)$d['asked'], [0, $userid], true) || backroom_duel_overdue($d)) {
            return 'That offer is no longer on the table.';
        }
        $p = backroom_lock($userid, $level);
        if (backroom_duel_of($userid) !== null) {
            return 'You already have dice on the table.';
        }
        $why = backroom_duel_apart((int)$d['a'], $userid, (int)$d['stake']) ?? backroom_stake($p, 'dice', (int)$d['stake'], backroom_max_stake($level, 'dice'));
        if ($why !== null) {
            return $why;
        }
        $db->exec("UPDATE `v4_backroom_duels` SET `b` = ?, `b_day` = ?, `a_dice` = ?, `b_dice` = ?, `status` = 'live', `turn` = ?, `step` = 1, `until` = ? WHERE `id` = ?",
            [$userid, $p['day'], backroom_roll(), backroom_roll(), $userid, time() + MCC_BACK_DICE_TURN, $id]);
        $name = e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid]));
        event_add((int)$d['a'], "<a href='viewuser.php?u={$userid}'>{$name}</a> took your " . money_formatter((int)$d['stake']) . " at dice. Go and <a href='backroom.php?t=dice'>play</a>: once they claim, you have " . intdiv(MCC_BACK_DICE_TURN, 60) . ' minutes to answer.');
        return null;
    });
}

/** Claim ($count dice show $face) or call the last claim ($count 0). Null when the move was made, or why not. */
function backroom_duel_move(int $userid, int $id, int $step, int $count, int $face): ?string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $id, $step, $count, $face) {
        $d = $db->row('SELECT * FROM `v4_backroom_duels` WHERE `id` = ? FOR UPDATE', [$id]);
        if ($d === null || !in_array($userid, [(int)$d['a'], (int)$d['b']], true)) {
            return 'Those are not your dice.';
        }
        if (backroom_duel_overdue($d)) {
            return (int)$d['turn'] === $userid ? 'Your time had run out.' : 'Their time had run out.';
        }
        if ($d['status'] !== 'live' || (int)$d['turn'] !== $userid || (int)$d['step'] !== $step) {
            return 'That move had already been made.';
        }
        $claims = backroom_claims($d);
        $last = $claims ? end($claims) : null;
        $me = $userid === (int)$d['a'] ? 'a' : 'b';
        $other = $me === 'a' ? (int)$d['b'] : (int)$d['a'];
        if ($count === 0) {
            if ($last === null) {
                return 'There is no claim to call yet.';
            }
            backroom_duel_end($d, !backroom_claim_true($d, $last) ? $userid : ((int)$d['regular'] > 0 ? -(int)$d['regular'] : $other), 'call');
            return null;
        }
        if (!backroom_claim_beats($last, $count, $face)) {
            return 'A claim has to beat the last one: more dice, or as many of a higher face.';
        }
        $db->exec('UPDATE `v4_backroom_duels` SET `claims` = CONCAT(`claims`, ?), `turn` = ?, `step` = `step` + 1, `until` = ? WHERE `id` = ?',
            [$me . dechex($count) . $face, $other, time() + MCC_BACK_DICE_TURN, $id]);
        if ((int)$d['regular'] > 0) {
            backroom_dice_answer($id);
        }
        return null;
    });
}

// ---- drawing ---------------------------------------------------------------------------------------------------------

const MCC_BACK_SUITS = ['spades' => 'M12 2C9 7 3 10 3 15a4.5 4.5 0 007.6 3.2L9 22h6l-1.6-3.8A4.5 4.5 0 0021 15c0-5-6-8-9-13z', 'hearts' => 'M12 21S3 14.5 3 8.5A4.8 4.8 0 0112 6a4.8 4.8 0 019 2.5C21 14.5 12 21 12 21z',
    'diamonds' => 'M12 2l7.5 10L12 22 4.5 12z', 'clubs' => 'M12 2a4.6 4.6 0 00-4.1 6.7A4.6 4.6 0 1010.9 16L9 22h6l-1.9-6a4.6 4.6 0 103-7.3A4.6 4.6 0 0012 2z'];
const MCC_BACK_RANKS = ['A', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K'];
const MCC_BACK_RANK_NAMES = ['Ace', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'Jack', 'Queen', 'King'];
/** Where the pips sit on cards two to ten, across and down in percent; those below the middle are turned over. */
const MCC_BACK_PIPS = [1 => [[50, 22], [50, 78]], [[50, 22], [50, 50], [50, 78]], [[32, 22], [68, 22], [32, 78], [68, 78]], [[32, 22], [68, 22], [50, 50], [32, 78], [68, 78]],
    [[32, 22], [68, 22], [32, 50], [68, 50], [32, 78], [68, 78]], [[32, 22], [68, 22], [50, 36], [32, 50], [68, 50], [32, 78], [68, 78]],
    [[32, 22], [68, 22], [50, 36], [32, 50], [68, 50], [50, 64], [32, 78], [68, 78]], [[32, 22], [68, 22], [32, 41], [68, 41], [50, 50], [32, 59], [68, 59], [32, 78], [68, 78]],
    [[32, 22], [68, 22], [50, 31], [32, 41], [68, 41], [32, 59], [68, 59], [50, 69], [32, 78], [68, 78]]];
/** What the court cards wear: a fedora, a pillbox hat with a veil, a crown. */
const MCC_BACK_HATS = [10 => 'M22 62h56M32 62c0-15 5-25 11-25 3 0 4 3 7 3s4-3 7-3c6 0 11 10 11 25M32 54h36', 11 => 'M34 40h32v13H34zM34 53c-2 10 2 15 6 18M66 53c2 10-2 15-6 18M40 53l5 15M50 53v16M60 53l-5 15M36 61h28', 12 => 'M28 63V38l11 11 11-15 11 15 11-11v25zM28 56h44'];

/** One card, drawn. null is the back of a card: which card it is stays on the server. $new plays the deal, $n-th in turn. */
function backroom_card(?int $card, bool $new = false, int $n = 0): string
{
    $class = 'card' . ($new ? ' new' : '');
    $style = $new ? " style='--n:{$n}'" : '';
    if ($card === null) {
        return "<svg class='{$class} back'{$style} viewBox='0 0 100 140' role='img' aria-label='A card face down'><rect class='p' x='1' y='1' width='98' height='138' rx='9'/><rect class='f' x='9' y='9' width='82' height='122' rx='5'/><path class='l' d='M50 24l26 46-26 46-26-46zM50 44l15 26-15 26-15-26zM9 9l32 32M91 9L59 41M9 131l32-32M91 131L59 99'/></svg>";
    }
    $r = $card % 13;
    $suit = array_keys(MCC_BACK_SUITS)[intdiv($card, 13)];
    $pip = fn (float $x, float $y, float $size, bool $over = false): string =>
        "<path transform='translate({$x} {$y})" . ($over ? ' rotate(180)' : '') . " scale({$size}) translate(-12 -12)' d='" . MCC_BACK_SUITS[$suit] . "'/>";
    $corner = "<text x='13' y='26'>" . MCC_BACK_RANKS[$r] . '</text>' . $pip(13, 37, .68);
    $body = '';
    if ($r === 0) {
        $body = $pip(50, 72, 2.5);
    } elseif ($r > 9) {
        $body = "<rect class='f' x='25' y='16' width='50' height='108' rx='4'/><path class='l' transform='translate(12.5 1) scale(.75)' d='" . MCC_BACK_HATS[$r] . "'/><text class='big' x='50' y='100'>" . MCC_BACK_RANKS[$r] . '</text>' . $pip(50, 113, .6);
    } else {
        foreach (MCC_BACK_PIPS[$r] as [$x, $y]) {
            $body .= $pip($x, $y * 1.4, .92, $y > 50);
        }
    }
    return "<svg class='{$class} " . ($suit === 'hearts' || $suit === 'diamonds' ? 'red' : 'black') . "'{$style} viewBox='0 0 100 140' role='img' aria-label='" . MCC_BACK_RANK_NAMES[$r] . " of {$suit}'><rect class='p' x='1' y='1' width='98' height='138' rx='9'/>{$corner}<g transform='rotate(180 50 70)'>{$corner}</g>{$body}</svg>";
}

/** One die. 0 is a die nobody has shown you. */
function backroom_die(int $face, string $class = ''): string
{
    $at = [1 => [[50, 50]], [[27, 27], [73, 73]], [[25, 25], [50, 50], [75, 75]], [[28, 28], [72, 28], [28, 72], [72, 72]], [[27, 27], [73, 27], [50, 50], [27, 73], [73, 73]], [[29, 24], [71, 24], [29, 50], [71, 50], [29, 76], [71, 76]]][$face] ?? [];
    $dots = implode('', array_map(fn ($p) => "<circle cx='{$p[0]}' cy='{$p[1]}' r='9.5'/>", $at));
    return "<svg class='die {$class}" . ($face === 0 ? ' hid' : '') . "' viewBox='0 0 100 100' role='img' aria-label='" . ($face === 0 ? 'A hidden die' : "A {$face}") . "'><rect x='2' y='2' width='96' height='96' rx='17'/>" . ($face === 0 ? "<path d='M39 40a11 11 0 1117 9c-4 3-6 5-6 10M50 71v1'/>" : $dots) . '</svg>';
}
