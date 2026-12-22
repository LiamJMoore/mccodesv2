<?php
declare(strict_types=1);

/**
 * Slots, roulette and the lucky boxes. The odds are v2's; the payouts are a little lower, because v2's slots returned
 * 107% of what went in and made money for anybody who kept pulling. Slots now return 96% and roulette 97.3%.
 */

const MCC_SLOTS_BET = 250;          // highest bet for each level
const MCC_ROULETTE_BET = 150;
const MCC_SLOTS_PAY = [2 => 3, 3 => 15];    // times the bet, for two and three alike
const MCC_ROULETTE_PAY = 36;
const MCC_BOX_COST = 1000;
const MCC_BOXES_A_DAY = 5;
/** The numbers printed red on a roulette wheel; the rest are black and 0 is green. */
const MCC_REDS = [1, 3, 5, 7, 9, 12, 14, 16, 18, 19, 21, 23, 25, 27, 30, 32, 34, 36];

/**
 * Stake money on a game. $play returns [winnings, title, words]; the stake leaves the pocket first, in one statement
 * that refuses if it is not there, and the winnings arrive in the same transaction.
 */
function casino_play(int $userid, int $bet, int $most, callable $play): string
{
    global $db;
    if ($bet < 1) {
        return play_outcome('info', 'No bet', 'Put something down first.');
    }
    if ($bet > $most) {
        return play_outcome('info', 'Too rich for your level', 'You have gone over the max bet. It is ' . money_formatter($most) . '.');
    }
    $said = '';
    if (!$db->attempt(function () use ($userid, $bet, $play, &$said): bool {
        if (!wallet_take($userid, 'money', $bet)) {
            return false;
        }
        [$won, $title, $words] = $play($bet);
        if ($won > 0) {
            wallet_give($userid, 'money', $won);
        }
        $said = play_outcome($won === 0 ? 'lose' : ($won >= $bet * 10 ? 'jackpot' : 'win'), $title, 'You bet ' . money_formatter($bet) . " {$words}", ['money' => $won - $bet]);
        return true;
    })) {
        return play_outcome('info', 'Empty pockets', 'You are trying to bet more than you have.');
    }
    return $said;
}

/** Open a lucky box. Returns the outcome to show. */
function box_open(int $userid): string
{
    global $db;
    $said = null;
    $db->attempt(function () use ($db, $userid, &$said): bool {
        // paid for and counted in one statement, which refuses a sixth box or an empty pocket
        if ($db->exec('UPDATE `users` SET `boxes_opened` = `boxes_opened` + 1, `money` = `money` - ? WHERE `userid` = ? AND `boxes_opened` < ? AND `money` >= ?', [MCC_BOX_COST, $userid, MCC_BOXES_A_DAY, MCC_BOX_COST]) !== 1) {
            return false;
        }
        ledger_add($userid, 'money', -MCC_BOX_COST, 'a box');
        $n = random_int(1, 5);
        if ($n === 1) {
            $crystals = random_int(1, 5);
            wallet_give($userid, 'crystals', $crystals);
            $said = play_outcome('win', 'Something glitters', 'Crystals, wrapped in newspaper.', ['crystals' => $crystals, 'money' => -MCC_BOX_COST]);
        } elseif ($n === 2) {
            $money = random_int(330, 3300);
            wallet_give($userid, 'money', $money);
            $said = play_outcome($money > MCC_BOX_COST ? 'win' : 'lose', 'A roll of notes', 'There was ' . money_formatter($money) . ' in it.', ['money' => $money - MCC_BOX_COST]);
        } elseif ($n === 3) {
            $have = max(0, (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$userid]));
            $stole = min(random_int(intdiv($have, 10), intdiv($have, 5)), 5000);
            wallet_take($userid, 'money', $stole);
            $said = play_outcome('lose', 'Empty, and so is your pocket', 'While you looked inside, somebody went through your coat and took ' . money_formatter($stole) . '.', ['money' => -$stole - MCC_BOX_COST]);
        } else {
            $said = play_outcome('lose', 'Nothing', $n === 4 ? 'A brick, for the weight.' : 'Old newspapers.', ['money' => -MCC_BOX_COST]);
        }
        return true;
    });
    return $said ?? ((int)$db->value('SELECT `boxes_opened` FROM `users` WHERE `userid` = ?', [$userid]) >= MCC_BOXES_A_DAY
        ? play_outcome('info', 'No more today', 'Sorry, you have already opened ' . MCC_BOXES_A_DAY . ' boxes today. Come back tomorrow.')
        : play_outcome('info', 'Not enough on you', 'Sorry, it costs ' . money_formatter(MCC_BOX_COST) . ' to open a box.'));
}
