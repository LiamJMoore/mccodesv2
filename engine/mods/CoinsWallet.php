<?php
declare(strict_types=1);

/**
 * LMCodes: a wallet of your own. Coins that are moved off the exchange into it are out of everybody's sight: not in the net
 * worth, not on the wall, not in reach of the courts, the loan shark or whoever breaks into the exchange.
 *
 * What that costs. The wallet once, a hundredth of the coins each time some go in, and three quarters of an hour on the way,
 * either way: coins in it cannot be sold in a hurry. And it is locked with four words, which are shown once. The game keeps
 * only a hash of them, so nobody can look them up, staff included.
 *
 * LOSING THE WORDS costs time and a twentieth, never the coins. The locksmith takes MCC_COIN_SMITH_DAYS days, and there are
 * four new words at the end of it. Finding the old ones first sends the locksmith home for nothing.
 */
const MCC_COIN_WALLET = 15;                // percent of a day's work, for the wallet
const MCC_COIN_COLD_FEE = 10;              // thousandths of the coins, to move them in
const MCC_COIN_ROAD = 45 * 60;             // on the way, in or out
const MCC_COIN_TRIES = 5;                  // wrong words before it stops listening...
const MCC_COIN_DEAF = 3600;                // ...for this long
const MCC_COIN_SMITH_DAYS = 3;
const MCC_COIN_SMITH_CUT = 50;             // thousandths of what is in it

function coin_wallet(int $userid): ?array
{
    global $db;
    $w = $db->row('SELECT `opened`, `wrong`, `wait`, `smith` FROM `v4_coin_wallets` WHERE `userid` = ?', [$userid]);
    return $w === null ? null : array_map('intval', $w);
}

function coin_wallet_price(int $level): int
{
    return days_share(MCC_COIN_WALLET, $level);
}

/** Four different words, in an order. */
function coin_words_new(): array
{
    $all = coin_words('words');
    $out = [];
    while (count($out) < 4) {
        $w = $all[random_int(0, count($all) - 1)];
        $out[$w] = $w;
    }
    return array_values($out);
}

/** What was typed, the way it is kept: small letters, one space between. */
function coin_words_tidy(string $typed): string
{
    return trim((string)preg_replace('/[^a-z]+/', ' ', strtolower($typed)));
}

/** Buy the wallet. The four words, which are never seen again, or why not. */
function coin_wallet_open(int $userid): array|string
{
    global $db;
    $words = coin_words_new();
    $hash = password_hash(implode(' ', $words), PASSWORD_DEFAULT);
    $out = 'You have a wallet already.';
    return $db->attempt(function () use ($db, $userid, $hash, &$out): bool {
        $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($db->exec('INSERT IGNORE INTO `v4_coin_wallets` (`userid`, `words`, `opened`) VALUES (?, ?, ?)', [$userid, $hash, time()]) !== 1) {
            return false;
        }
        $out = 'A wallet costs ' . money_formatter(coin_wallet_price($level)) . ', and that is not in your pocket.';
        return wallet_take($userid, 'money', coin_wallet_price($level));
    }) ? $words : $out;
}

/** Whether these are the words. Five wrong and it stops listening for an hour. Null when they are right, or what to say. */
function coin_words_check(int $userid, string $typed, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $typed = coin_words_tidy($typed);
    $why = 'You have no wallet.';
    $db->transaction(function () use ($db, $userid, $typed, $now, &$why): void {
        $w = $db->row('SELECT `words`, `wrong`, `wait` FROM `v4_coin_wallets` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($w === null) {
            return;
        }
        if ((int)$w['wait'] > $now) {
            $why = 'It has stopped listening for another ' . time_left((int)$w['wait'] - $now) . '.';
        } elseif (password_verify($typed, (string)$w['words'])) {
            $db->exec('UPDATE `v4_coin_wallets` SET `wrong` = 0, `wait` = 0, `smith` = 0 WHERE `userid` = ?', [$userid]);
            $why = null;
        } else {
            $left = MCC_COIN_TRIES - 1 - (int)$w['wrong'];
            $db->exec('UPDATE `v4_coin_wallets` SET `wrong` = ?, `wait` = ? WHERE `userid` = ?', [$left > 0 ? (int)$w['wrong'] + 1 : 0, $left > 0 ? 0 : $now + MCC_COIN_DEAF, $userid]);
            $why = $left > 0 ? 'Those are not the words. ' . ($left === 1 ? 'One more try' : "{$left} more tries") . ' before it stops listening for an hour.' : 'Those are not the words either. It has stopped listening for an hour.';
        }
    });
    return $why;
}

/**
 * Send coins one way or the other. $sum is dollars' worth, or more than there is for all of it. ['symbol', 'qty', 'fee' (coins), 'lands'], or why not.
 * Going out of the wallet, the words must have been checked first.
 */
function coin_move(int $userid, int $coin, bool $in, int $sum, ?int $now = null): array|string
{
    global $db;
    $now ??= time();
    if ($sum < 1) {
        return 'Say how much.';
    }
    if ($in && coins_shut($now) > 0) {
        return 'The exchange is shut for the moment, and nothing is let out of it.';
    }
    $out = $in ? 'You have none of that on the exchange.' : 'There is none of that in your wallet.';
    $db->attempt(function () use ($db, $userid, $coin, $in, $sum, $now, &$out): bool {
        $c = coin_hold($coin);
        if ($c === null) {
            $out = 'That coin is not on the board.';
            return false;
        }
        players_lock($userid);
        if ($db->value('SELECT 1 FROM `v4_coin_wallets` WHERE `userid` = ?', [$userid]) === null) {
            $out = 'You have no wallet to put it in.';
            return false;
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_coin_moves` WHERE `userid` = ?', [$userid]) >= 6) {
            $out = 'You have six parcels on the road already. Let one arrive.';
            return false;
        }
        $from = $in ? 'qty' : 'cold';
        $has = (int)$db->value("SELECT `{$from}` FROM `v4_coin_held` WHERE `userid` = ? AND `coin` = ? FOR UPDATE", [$userid, $coin], 0);
        if ($has < 1) {
            return false;
        }
        $qty = $sum >= coin_worth($has, $c['price']) ? $has : min($has, intdiv($sum * MCC_COIN_ONE + $c['price'] - 1, $c['price']));
        $fee = $in ? intdiv($qty * MCC_COIN_COLD_FEE + 999, 1000) : 0;
        if ($qty - $fee < 1) {
            $out = 'There would be nothing left of it when it arrived.';
            return false;
        }
        $db->exec("UPDATE `v4_coin_held` SET `{$from}` = `{$from}` - ?, `way` = `way` + ? WHERE `userid` = ? AND `coin` = ?", [$qty, $qty - $fee, $userid, $coin]);
        $db->insert('v4_coin_moves', ['userid' => $userid, 'coin' => $coin, 'qty' => $qty - $fee, 'dest' => $in ? 'cold' : 'qty', 'lands' => $now + MCC_COIN_ROAD]);
        $out = ['symbol' => $c['symbol'], 'qty' => $qty - $fee, 'fee' => $fee, 'price' => $c['price'], 'lands' => $now + MCC_COIN_ROAD];
        return true;
    });
    return $out;
}

/** Whatever has arrived: one player's, or with 0 everybody's. */
function coins_land(int $userid = 0, ?int $now = null): int
{
    global $db;
    $n = 0;
    foreach ($db->all('SELECT * FROM `v4_coin_moves` WHERE `lands` <= ?' . ($userid > 0 ? ' AND `userid` = ?' : '') . ' ORDER BY `id` LIMIT 100', $userid > 0 ? [$now ?? time(), $userid] : [$now ?? time()]) as $m) {
        $n += (int)$db->attempt(function () use ($db, $m): bool {
            players_lock((int)$m['userid']);
            $to = $m['dest'] === 'cold' ? 'cold' : 'qty';
            return $db->exec('DELETE FROM `v4_coin_moves` WHERE `id` = ?', [$m['id']]) === 1
                && $db->exec("UPDATE `v4_coin_held` SET `way` = `way` - ?, `{$to}` = `{$to}` + ? WHERE `userid` = ? AND `coin` = ? AND `way` >= ?", [$m['qty'], $m['qty'], $m['userid'], $m['coin'], $m['qty']]) === 1;
        });
    }
    return $n;
}

function coin_smith_send(int $userid, ?int $now = null): bool
{
    global $db;
    return $db->exec('UPDATE `v4_coin_wallets` SET `smith` = ? WHERE `userid` = ? AND `smith` = 0', [($now ?? time()) + MCC_COIN_SMITH_DAYS * 86400, $userid]) === 1;
}

/** The locksmith is done: he has his twentieth, and there are four new words. The words, or null if he is not. */
function coin_smith_done(int $userid, ?int $now = null): ?array
{
    global $db;
    $now ??= time();
    $words = coin_words_new();
    $hash = password_hash(implode(' ', $words), PASSWORD_DEFAULT);
    return $db->attempt(function () use ($db, $userid, $hash, $now): bool {
        players_lock($userid);
        if ($db->exec('UPDATE `v4_coin_wallets` SET `words` = ?, `smith` = 0, `wrong` = 0, `wait` = 0 WHERE `userid` = ? AND `smith` BETWEEN 1 AND ?', [$hash, $userid, $now]) !== 1) {
            return false;
        }
        $db->exec('UPDATE `v4_coin_held` SET `cold` = `cold` - FLOOR(`cold` * ? / 1000) WHERE `userid` = ? AND `cold` > 0', [MCC_COIN_SMITH_CUT, $userid]);
        return true;
    }) ? $words : null;
}
