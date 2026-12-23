<?php
declare(strict_types=1);

/**
 * LMCodes: owning. A horse is ten shares. Whoever bought it runs it: names it, works it, picks its races and riders, and pays;
 * what they have paid comes back out of its prizes before anything is divided. The other shares can be sold to friends.
 * Shares in the trainers' own horses can be bought too, by anybody, and then there is nothing to do but read the paper.
 *
 * SAFE SHARES. No price is ever named by a player. A share costs a tenth of what the horse is worth from its public mark and age
 * (track_value), the same for everybody, and the house buys it back at MCC_TRACK_SELL of that whenever the horse is at home. Prizes are
 * divided as they are paid, to whoever holds the shares at that moment, and wait for each owner apart. So nobody can be cut
 * out, nobody can sell a horse from under the others (they are paid in the same step), and money cannot be passed across
 * by way of a horse: every share bought is a share worth that much less a loss.
 *
 * MONEY, from tools/dev/track_odds.php: a horse run once a day exactly as the trainers run theirs clears about 1% of its price a day
 * after its keep, and is worth nothing at eight. Three in training, the most anybody may have, come to about $230 a day in
 * class 5 (level 5), $3,500 in class 3 (level 20) and $22,000 in class 1 (level 50, where a day is worth $350,000 and the three cost
 * $2,000,000). Riding, work and the right race might add half as much again; that part is a guess.
 */
const MCC_TRACK_BOXES = 3;                 // horses one player can have in training...
const MCC_TRACK_PADDOCKS = 6;              // ...and foals, mares and stallions besides
const MCC_TRACK_SHARES = 4;                // of ten, the most one player can hold in a trainer's horse...
const MCC_TRACK_SHARES_ALL = 12;           // ...and in all of them together
const MCC_TRACK_REINS = 3;                 // shares whoever runs a horse has to keep
const MCC_TRACK_KEEP = 20;                 // percent of the prizes a trainer keeps from those who have a share
const MCC_TRACK_ASK = 1.08;                // what a share of a trainer's horse costs, against its worth
const MCC_TRACK_SELL = 0.65;               // what the house pays for a horse or a share
const MCC_TRACK_UNRACED = 3000;            // the most it pays for one that has never run
const MCC_TRACK_FOAL_MARK = 45;            // what the handicapper gives a home-bred horse before its first race
const MCC_TRACK_CARRY = 7;                 // days a mare carries
/** A day's work: [name, fitness, tiredness, what it is for] */
const MCC_TRACK_WORKS = [
    'gallop' => ['Gallop', 9, 20, 'Fitness, and what speed is still to come out.'],
    'hill' => ['Hill work', 7, 14, 'Fitness, and a little more stamina.'],
    'gate' => ['Starting gate', 2, 6, 'Settles its nerves.'],
    'easy' => ['A walk and a swim', -1, -32, 'Freshens it up.'],
];

function track_work_price(array $h): int
{
    return 100 + (int)round(track_value($h) * 0.002);
}

/** What a horse for sale in the ring costs: its worth, and more for one with its best days to come. */
function track_lot_price(array $h): int
{
    return (int)round(track_value($h) * ($h['age'] <= 3 ? 1.25 : 1.1), -2);
}

function track_share_price(array $h): int
{
    return (int)round(track_value($h) * ($h['owner'] > 0 ? 1.0 : MCC_TRACK_ASK) / 10);
}

/** What the house gives for $n shares. */
function track_back_price(array $h, int $n = 10): int
{
    return intdiv((int)round(min(track_value($h) * MCC_TRACK_SELL, $h['runs'] === 0 ? MCC_TRACK_UNRACED : PHP_INT_MAX)) * $n, 10);
}

/** The fee for a race, and for a rider: a share of the purse, so a big race costs more to be in. */
function track_entry_price(array $r, int $jockey): int
{
    return (int)round((int)$r['purse'] * (0.01 + 0.006 * track_words()['jockeys'][$jockey][1])) + 40;
}

/** A name for a horse, tidied, or '' if it will not do. */
function track_name(string $name): string
{
    $name = trim((string)preg_replace('/\s+/', ' ', $name));
    return preg_match("/^[A-Za-z][A-Za-z0-9' .-]{1,20}[A-Za-z0-9.]$/", $name) ? $name : '';
}

/**
 * Everything an owner does goes through here: the player's row and then the horse's are locked, so two presses happen one after
 * the other. $work gets (horse, player) and returns an array when it worked, or a sentence saying why not, and then nothing it
 * did is kept.
 */
function track_do(int $userid, int $horse, callable $work): array|string
{
    global $db;
    $said = 'Nothing happened.';
    $db->attempt(function () use ($db, $userid, $horse, $work, &$said): bool {
        $me = $db->row('SELECT `userid`, `username`, `level`, `location`, `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ((int)$me['jail'] > 0 || (int)$me['hospital'] > 0) {
            $said = 'Not until you are out.';
            return false;
        }
        $h = $db->row('SELECT * FROM `v4_track_horses` WHERE `id` = ? FOR UPDATE', [$horse]);
        $said = $h === null ? 'There is no such horse.' : $work(track_horse($h), $me);
        return is_array($said);
    });
    return $said;
}

/** The same, for a horse the player runs. */
function track_mine(int $userid, int $horse, callable $work): array|string
{
    return track_do($userid, $horse, fn (array $h, array $me): array|string => $h['owner'] === $userid ? $work($h, $me) : 'That horse is not yours to order about.');
}

/** How many a player has: [in training, elsewhere]. */
function track_count(int $userid): array
{
    global $db;
    $r = $db->row("SELECT COALESCE(SUM(`state` = 'in'), 0) AS `a`, COALESCE(SUM(`state` IN ('foal', 'mare', 'stud')), 0) AS `b` FROM `v4_track_horses` WHERE `owner` = ?", [$userid]);
    return [(int)$r['a'], (int)$r['b']];
}

/** All ten shares are this player's. */
function track_whole(int $horse, int $userid): bool
{
    global $db;
    return (int)$db->value('SELECT `n` FROM `v4_track_shares` WHERE `horse` = ? AND `userid` = ?', [$horse, $userid], 0) === 10;
}

function track_hold(int $horse, int $userid, int $n): void
{
    global $db;
    $db->run('INSERT INTO `v4_track_shares` (`horse`, `userid`, `n`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `n` = `n` + VALUES(`n`)', [$horse, $userid, $n]);
}

// ---- buying and selling ----------------------------------------------------------------------------------------------

/** Buy a horse in the ring. $seen is the price on the page. */
function track_buy(int $userid, int $horse, int $seen): array|string
{
    global $db;
    return track_do($userid, $horse, function (array $h) use ($db, $userid, $seen): array|string {
        $price = track_lot_price($h);
        return match (true) {
            $h['owner'] !== 0 || $h['lot'] === 0 || $h['entered'] > 0 || $h['state'] !== 'in' => 'The hammer has come down on that one already.',
            $price !== $seen => 'The price is ' . money_formatter($price) . ' now.',
            track_count($userid)[0] >= MCC_TRACK_BOXES => 'You have ' . MCC_TRACK_BOXES . ' in training. There is no box for another.',
            !heist_money($userid, -$price, $h['name']) => 'You need ' . money_formatter($price) . ' on you.',
            default => (function () use ($db, $userid, $h, $price): array {
                $db->exec('UPDATE `v4_track_horses` SET `owner` = ?, `lot` = 0, `owed` = 0, `at` = ?, `fit` = ?, `tired` = ? WHERE `id` = ?', [$userid, time(), (int)($h['fit'] * 10), (int)($h['tired'] * 10), $h['id']]);
                track_hold($h['id'], $userid, 10);
                return ['price' => $price, 'name' => $h['name']];
            })(),
        };
    });
}

/** Buy shares: in a trainer's horse, or in one of a player's that has been offered to you. */
function track_buy_shares(int $userid, int $horse, int $n, int $seen): array|string
{
    global $db;
    $seller = (int)$db->value('SELECT `owner` FROM `v4_track_horses` WHERE `id` = ?', [$horse], 0);
    if ($seller === $userid) {
        return track_mine($userid, $horse, function (array $h) use ($db, $userid, $n, $seen): array|string {      // the trainer has shares somebody let go: take them back
            $db->all('SELECT 1 FROM `v4_track_shares` WHERE `horse` = ? FOR UPDATE', [$h['id']]);
            $left = 10 - (int)$db->value('SELECT COALESCE(SUM(`n`), 0) FROM `v4_track_shares` WHERE `horse` = ?', [$h['id']]);
            $price = $n * track_share_price($h);
            return match (true) {
                $n < 1 || $n > $left => 'The trainer is not holding that many.',
                $price !== $seen => 'The price is ' . money_formatter($price) . ' now.',
                $h['entered'] > 0 => 'It is down to run. Shares change hands when it is home.',
                !heist_money($userid, -$price, 'shares in ' . $h['name']) => 'You need ' . money_formatter($price) . ' on you.',
                default => (function () use ($h, $userid, $n, $price): array {
                    track_hold($h['id'], $userid, $n);
                    return ['price' => $price, 'name' => $h['name'], 'n' => $n];
                })(),
            };
        });
    }
    $said = 'Nothing happened.';
    $db->attempt(function () use ($db, $userid, $horse, $n, $seen, $seller, &$said): bool {
        foreach ($seller > 0 ? [min($userid, $seller), max($userid, $seller)] : [$userid] as $id) {        // both players, the lower number first
            $u[$id] = $db->row('SELECT `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]);
        }
        $h = track_horse($db->row('SELECT * FROM `v4_track_horses` WHERE `id` = ? FOR UPDATE', [$horse]) ?? ['id' => 0] + array_fill_keys(['name', 'sex', 'sire', 'dam', 'line', 'foaled', 'owner', 'trainer', 'looks', 'temper', 'at', 'mark', 'runs', 'wins', 'places', 'won', 'yr', 'yr_wins', 'yr_won', 'entered', 'last_run', 'barred', 'lot', 'owed', 'due', 'mate', 'speed', 'pot', 'trip', 'ground', 'fit', 'tired', 'form', 'state'], 0));
        $all = array_column($db->all('SELECT * FROM `v4_track_shares` WHERE `horse` = ? FOR UPDATE', [$horse]), null, 'userid');
        $have = (int)($all[$userid]['n'] ?? 0);
        $price = $n * track_share_price($h);
        $total = $seller > 0 ? 0 : (int)$db->value('SELECT COALESCE(SUM(`s`.`n`), 0) FROM `v4_track_shares` AS `s` INNER JOIN `v4_track_horses` AS `h` ON `h`.`id` = `s`.`horse` WHERE `s`.`userid` = ? AND `h`.`owner` = 0', [$userid]);
        $said = match (true) {
            $h['id'] === 0 || $n < 1 || $n > 10 => 'There is no such share.',
            (int)$u[$userid]['jail'] > 0 || (int)$u[$userid]['hospital'] > 0 => 'Not until you are out.',
            $h['owner'] !== $seller || $h['state'] !== 'in' || $h['lot'] > 0 => 'It is not on offer.',
            $h['entered'] > 0 => 'It is down to run. Shares change hands when it is home.',
            $seller === 0 && $h['age'] >= MCC_TRACK_OLD => 'It is about to be retired.',
            $seller === 0 && $have + $n > MCC_TRACK_SHARES => 'A trainer will not part with more than ' . MCC_TRACK_SHARES . ' shares of one horse to one person.',
            $seller === 0 && $total + $n > MCC_TRACK_SHARES_ALL => 'You can hold ' . MCC_TRACK_SHARES_ALL . ' shares in the trainers&#39; horses, and that would be more.',
            $seller === 0 && array_sum(array_column($all, 'n')) + $n > 8 => 'The trainer is keeping the rest.',
            $seller > 0 && (int)($all[$userid]['offered'] ?? 0) !== $n => 'Nobody has offered you that.',
            $seller > 0 && (int)($all[$seller]['n'] ?? 0) - $n < MCC_TRACK_REINS => 'There are not that many left to sell.',
            $price !== $seen => 'The price is ' . money_formatter($price) . ' now.',
            !heist_money($userid, -$price, 'shares in ' . $h['name']) => 'You need ' . money_formatter($price) . ' on you.',
            default => null,
        };
        if ($said !== null) {
            return false;
        }
        track_hold($horse, $userid, $n);
        if ($seller > 0) {
            heist_money($seller, $price, 'shares in ' . $h['name']);
            $db->exec('UPDATE `v4_track_shares` SET `n` = `n` - ? WHERE `horse` = ? AND `userid` = ?', [$n, $horse, $seller]);
            $db->exec('UPDATE `v4_track_shares` SET `offered` = 0 WHERE `horse` = ? AND `userid` = ?', [$horse, $userid]);
        }
        $said = ['price' => $price, 'name' => $h['name'], 'n' => $n, 'seller' => $seller];
        return true;
    });
    return $said;
}

/** Offer shares in your horse to somebody by name, at the price everybody pays. $n of 0 takes an offer back. */
function track_offer(int $userid, int $horse, string $who, int $n): array|string
{
    global $db;
    $to = $db->row('SELECT `userid`, `username` FROM `users` WHERE `username` = ? AND `user_level` > 0', [$who]);
    if ($to === null || (int)$to['userid'] === $userid) {
        return $to === null ? 'Nobody of that name.' : 'You have those already.';
    }
    $r = track_mine($userid, $horse, function (array $h) use ($db, $userid, $n, $to): array|string {
        $all = array_column($db->all('SELECT * FROM `v4_track_shares` WHERE `horse` = ? FOR UPDATE', [$h['id']]), null, 'userid');
        $free = (int)$all[$userid]['n'] - MCC_TRACK_REINS - array_sum(array_column($all, 'offered')) + (int)($all[(int)$to['userid']]['offered'] ?? 0);
        if ($h['state'] !== 'in' || $n > $free) {
            return $h['state'] !== 'in' ? 'Only a horse in training has shares to sell.' : 'You can offer ' . max(0, $free) . ' at most. Whoever holds the reins keeps ' . MCC_TRACK_REINS . '.';
        }
        if ($n > 0 && ($no = talk_blocks($userid, (int)$to['userid'])) !== null) {
            return $no;
        }
        $new = $n > 0 && (int)($all[(int)$to['userid']]['offered'] ?? 0) !== $n;
        $db->run('INSERT INTO `v4_track_shares` (`horse`, `userid`, `n`, `offered`) VALUES (?, ?, 0, ?) ON DUPLICATE KEY UPDATE `offered` = VALUES(`offered`)', [$h['id'], (int)$to['userid'], $n]);
        return ['name' => $h['name'], 'who' => $to['username'], 'n' => $n, 'new' => $new];
    });
    if (is_array($r) && $r['new']) {
        $me = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid], '');
        event_add((int)$to['userid'], e($me) . " would like you to own part of a racehorse: <a href='track.php?t=horse&amp;h={$horse}'>" . e($r['name']) . '</a>.');
    }
    return $r;
}

/** Sell your part back to the house: shares in somebody else's horse, at any time it is at home. */
function track_cash_out(int $userid, int $horse, int $seen): array|string
{
    global $db;
    return track_do($userid, $horse, function (array $h) use ($db, $userid, $seen): array|string {
        $s = $db->row('SELECT * FROM `v4_track_shares` WHERE `horse` = ? AND `userid` = ? FOR UPDATE', [$h['id'], $userid]);
        $n = (int)($s['n'] ?? 0);
        $price = track_back_price($h, $n);
        if ($n === 0 || $h['owner'] === $userid || $h['entered'] > 0 || $price !== $seen) {
            return match (true) { $n === 0 => 'You have no part of that horse.', $h['owner'] === $userid => 'You run it. Sell the horse, or keep it.', $h['entered'] > 0 => 'It is down to run. Shares change hands when it is home.', default => 'It is worth ' . money_formatter($price) . ' to them now.' };
        }
        $db->exec('UPDATE `v4_track_shares` SET `n` = 0 WHERE `horse` = ? AND `userid` = ?', [$h['id'], $userid]);
        heist_money($userid, $price, 'shares in ' . $h['name']);
        return ['price' => $price, 'name' => $h['name'], 'n' => $n];
    });
}

/** Pay everybody for their part of a horse at the house's price and close its shares. Its row is locked. What each is still owed in prizes stays theirs. */
function track_pay_off(array $h): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `userid`, `n` FROM `v4_track_shares` WHERE `horse` = ? AND `n` > 0 ORDER BY `userid` FOR UPDATE', [$h['id']]) as $s) {
        $out[(int)$s['userid']] = track_back_price($h, (int)$s['n']);
    }
    // it waits with their prizes rather than going to their pockets, so nobody else's row is needed here
    foreach ($out as $id => $price) {
        $db->exec('UPDATE `v4_track_shares` SET `n` = 0, `offered` = 0, `due` = `due` + ? WHERE `horse` = ? AND `userid` = ?', [$price, $h['id'], $id]);
    }
    $db->exec('UPDATE `v4_track_shares` SET `offered` = 0 WHERE `horse` = ?', [$h['id']]);
    return $out;
}

/** Sell a horse you run, whole, to the trainers. Partners are paid for their part in the same step. */
function track_sell(int $userid, int $horse, int $seen): array|string
{
    global $db;
    $r = track_mine($userid, $horse, function (array $h) use ($db, $userid, $seen): array|string {
        $mine = (int)$db->value('SELECT `n` FROM `v4_track_shares` WHERE `horse` = ? AND `userid` = ? FOR UPDATE', [$h['id'], $userid], 0);
        $price = track_back_price($h, $mine);
        if ($h['entered'] > 0 || $h['due'] > 0 || $h['state'] === 'island' || $price !== $seen) {
            return match (true) { $h['entered'] > 0 => 'It is down to run. Wait until it is home.', $h['due'] > 0 => 'She is in foal. Nobody moves her now.', $h['state'] === 'island' => 'It has retired. You do not sell a friend.', default => 'Your part is worth ' . money_formatter($price) . ' now.' };
        }
        $paid = track_pay_off($h);
        $db->exec('UPDATE `v4_track_shares` SET `due` = `due` - ? WHERE `horse` = ? AND `userid` = ?', [$paid[$userid] ?? 0, $h['id'], $userid]);
        heist_money($userid, $paid[$userid] ?? 0, 'sold ' . $h['name']);
        $stays = $h['state'] === 'in' && $h['age'] >= 2 && $h['age'] < MCC_TRACK_OLD && $h['mark'] >= 40;
        $db->exec('UPDATE `v4_track_horses` SET `owner` = 0, `owed` = 0, `state` = ?, `trainer` = ? WHERE `id` = ?', [$stays ? 'in' : 'gone', $h['trainer'], $h['id']]);
        unset($paid[$userid]);
        return ['price' => $price, 'name' => $h['name'], 'others' => $paid];
    });
    foreach (is_array($r) ? $r['others'] : [] as $id => $price) {
        event_add($id, e($r['name']) . ' has been sold back to the trainers. Your part came to ' . money_formatter($price) . ", <a href='track.php?t=stable'>waiting at the stable</a>.");
    }
    return $r;
}

/** Take everything that waits: prizes, and money for horses that were sold. Returns how much. */
function track_collect(int $userid): int
{
    global $db;
    return (int)$db->transaction(function () use ($db, $userid): int {
        $db->value('SELECT 1 FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $sum = 0;
        foreach ($db->all('SELECT `horse`, `due` FROM `v4_track_shares` WHERE `userid` = ? AND `due` > 0 ORDER BY `horse` FOR UPDATE', [$userid]) as $s) {
            $sum += (int)$s['due'];
        }
        if ($sum > 0) {
            $db->exec('UPDATE `v4_track_shares` SET `had` = `had` + `due`, `due` = 0 WHERE `userid` = ? AND `due` > 0', [$userid]);
            heist_money($userid, $sum, 'prize money');
        }
        return $sum;
    });
}

/** A trainer's old horse goes to stud or to a field. */
function track_pension(int $horse, string $to, int $now): void
{
    global $db;
    $paid = [];
    $name = '';
    $db->transaction(function () use ($db, $horse, $to, $now, &$paid, &$name) {
        $h = $db->row("SELECT * FROM `v4_track_horses` WHERE `id` = ? AND `owner` = 0 AND `state` = 'in' AND `entered` = 0 FOR UPDATE", [$horse]);
        if ($h !== null) {
            $h = track_horse($h, $now);
            $name = $h['name'];
            $paid = track_pay_off($h);
            $db->exec('UPDATE `v4_track_horses` SET `state` = ?, `lot` = 0 WHERE `id` = ?', [$to, $horse]);
        }
    });
    foreach ($paid as $id => $price) {
        event_add($id, e($name) . ' has run its last race. ' . ($to === 'stud' ? 'It goes to stud with its head up.' : 'There is a field, and an apple tree.') . ' Your part came to ' . money_formatter($price) . ", <a href='track.php?t=stable'>waiting at the stable</a>.");
    }
}

// ---- the work --------------------------------------------------------------------------------------------------------

function track_work(int $userid, int $horse, string $work): array|string
{
    global $db;
    if (!isset(MCC_TRACK_WORKS[$work])) {
        return 'Nobody in the yard knows what you mean.';
    }
    return track_mine($userid, $horse, function (array $h) use ($db, $userid, $work): array|string {
        [, $fit, $tired] = MCC_TRACK_WORKS[$work];
        $today = date('Y-m-d');
        $price = track_work_price($h);
        if ($h['state'] !== 'in' || $h['worked'] === $today || !heist_money($userid, -$price, 'work for ' . $h['name'])) {
            return match (true) { $h['state'] !== 'in' => 'It is not in training.', $h['worked'] === $today => 'It has done its work for today.', default => 'The yard wants ' . money_formatter($price) . ' for the day.' };
        }
        $set = ['fit' => min(100, $h['fit'] + $fit), 'tired' => track_clamp($h['tired'] + $tired, 0, 100), 'speed' => $h['speed'], 'trip' => $h['trip'], 'temper' => $h['temper']];
        $strain = $work !== 'easy' && $work !== 'gate' && $h['tired'] > 55 && track_luck() < ($h['tired'] - 45) / 200;
        $fresh = 1 - min(0.8, $h['tired'] / 100);
        if ($strain) {
            $set['tired'] = 100;
        } elseif ($work === 'gallop') {
            $set['speed'] += max(0, $h['pot'] - $h['speed']) * 0.06 * $fresh;
        } elseif ($work === 'hill') {
            $set['speed'] += max(0, $h['pot'] - $h['speed']) * 0.02 * $fresh;
            $set['trip'] = min(14, $h['trip'] + 0.12);
        } elseif ($work === 'gate') {
            $set['temper'] = max(10, $h['temper'] - 3);
        }
        $gain = $set['speed'] - $h['speed'];
        // a tenth is the smallest step the table has; what is left over is kept by chance, so little gains are not lost
        $set['speed'] = floor($set['speed'] * 10 + track_luck()) / 10;
        $db->exec('UPDATE `v4_track_horses` SET `fit` = ?, `tired` = ?, `speed` = ?, `trip` = ?, `temper` = ?, `at` = ?, `worked` = ?, `owed` = `owed` + ?, `barred` = GREATEST(`barred`, ?) WHERE `id` = ?',
            [(int)round($set['fit'] * 10), (int)round($set['tired'] * 10), (int)round($set['speed'] * 10), (int)floor($set['trip'] * 10 + 0.5), $set['temper'], time(), $today, $price, $strain && $h['entered'] === 0 ? time() + 3 * 86400 : 0, $h['id']]);
        return ['price' => $price, 'name' => $h['name'], 'strain' => $strain, 'gain' => $gain, 'left' => $h['pot'] - $h['speed'], 'was' => $h];
    });
}

/** Put a horse down to run. $orders is how it is to be ridden. */
function track_enter(int $userid, int $horse, int $race, int $jockey, string $orders): array|string
{
    global $db;
    if (!isset(track_words()['jockeys'][$jockey], MCC_TRACK_STYLES[$orders])) {
        return 'Pick a rider, and tell them how to ride.';
    }
    if (track_person($userid)['warned'] > time()) {
        return 'You are warned off. The stewards will not take an entry from you until ' . date('D H:i', track_person($userid)['warned']) . '.';
    }
    return track_mine($userid, $horse, function (array $h) use ($db, $userid, $race, $jockey, $orders): array|string {
        $r = $db->row('SELECT * FROM `v4_track_races` WHERE `id` = ?', [$race]);
        $m = $r === null ? null : $db->row('SELECT * FROM `v4_track_meetings` WHERE `slot` = ? FOR UPDATE', [$r['slot']]);
        if ($m === null || $m['state'] !== 'card' || (int)$m['starts'] <= time() + MCC_TRACK_OPEN) {
            return 'Entries for that one are closed.';
        }
        if ($h['entered'] > 0) {
            return 'It is down to run already.';
        }
        $why = track_barred($h, $r);
        if ($why !== null) {
            return $why;
        }
        $in = $db->all('SELECT `owner`, `jockey` FROM `v4_track_runners` WHERE `race` = ? FOR UPDATE', [$race]);
        if (count($in) >= MCC_TRACK_OWNED || in_array($userid, array_map('intval', array_column($in, 'owner')), true) || in_array($jockey, array_map('intval', array_column($in, 'jockey')), true)) {
            return count($in) >= MCC_TRACK_OWNED ? 'That race has all the entries it can take.' : (in_array($userid, array_map('intval', array_column($in, 'owner')), true) ? 'You have one in that race already.' : track_words()['jockeys'][$jockey][0] . ' has been booked for another in that race.');
        }
        $price = track_entry_price($r, $jockey);
        if (!heist_money($userid, -$price, 'entered ' . $h['name'])) {
            return 'The entry and the rider come to ' . money_formatter($price) . '.';
        }
        $db->insert('v4_track_runners', ['race' => $race, 'horse' => $h['id'], 'owner' => $userid, 'trainer' => $h['trainer'], 'jockey' => $jockey, 'orders' => $orders]);
        $db->exec('UPDATE `v4_track_horses` SET `entered` = ?, `owed` = `owed` + ? WHERE `id` = ?', [$race, $price, $h['id']]);
        return ['price' => $price, 'name' => $h['name'], 'race' => $r];
    });
}

/** Take a horse out again, while the entries are open. The fee stays with the course. */
function track_scratch(int $userid, int $horse): array|string
{
    global $db;
    return track_mine($userid, $horse, function (array $h) use ($db): array|string {
        $slot = (int)$db->value('SELECT `slot` FROM `v4_track_races` WHERE `id` = ?', [$h['entered']], 0);
        $m = $db->row('SELECT `state` FROM `v4_track_meetings` WHERE `slot` = ? FOR UPDATE', [$slot]);
        if ($h['entered'] === 0 || ($m['state'] ?? '') !== 'card') {
            return $h['entered'] === 0 ? 'It is not down to run.' : 'The field is set. It runs.';
        }
        $db->exec('DELETE FROM `v4_track_runners` WHERE `race` = ? AND `horse` = ?', [$h['entered'], $h['id']]);
        $db->exec('UPDATE `v4_track_horses` SET `entered` = 0 WHERE `id` = ?', [$h['id']]);
        return ['name' => $h['name']];
    });
}

function track_rename(int $userid, int $horse, string $name): array|string
{
    global $db;
    $name = track_name($name);
    if ($name === '') {
        return 'A name is 3 to 22 letters and figures, starting with a letter.';
    }
    return track_mine($userid, $horse, function (array $h) use ($db, $name): array|string {
        if ($h['entered'] > 0) {
            return 'Not while it is down to run. The paper is printed.';
        }
        if (strcasecmp($name, $h['name']) !== 0 && $db->value('SELECT 1 FROM `v4_track_horses` WHERE `name` = ? AND `id` <> ? FOR UPDATE', [$name, $h['id']]) !== null) {
            return 'There is one of that name already.';
        }
        // the unique name in the table is the last word, if two owners want it in the same moment
        return $db->exec('UPDATE IGNORE `v4_track_horses` SET `name` = ? WHERE `id` = ?', [$name, $h['id']]) === 1 ? ['name' => $name, 'was' => $h['name']] : 'That is its name already, or somebody else&#39;s.';
    });
}

// ---- the stud --------------------------------------------------------------------------------------------------------

/** What a trainer asks for a morning with his stallion. Your own cost nothing. */
function track_stud_fee(array $s, int $userid): int
{
    return $s['owner'] === $userid ? 0 : (int)round(3000 * exp(0.062 * ($s['mark'] - 80)) + $s['wins'] * 250, -2);
}

/** Retire a horse from racing: a mare or a stallion to the paddocks to breed, or anything to your island. */
function track_retire(int $userid, int $horse, string $to): array|string
{
    global $db;
    return track_mine($userid, $horse, function (array $h) use ($db, $userid, $to): array|string {
        $why = match (true) {
            $h['entered'] > 0 => 'It is down to run. Let it have its day first.',
            $h['due'] > 0 => 'She is in foal. Nobody moves her now.',
            !track_whole($h['id'], $userid) => 'Others own part of it. Sell it, or buy them out, before you decide where it spends its days.',
            $to === 'island' => $h['state'] === 'island' ? 'It is there already.' : ($db->value('SELECT 1 FROM `v4_islands` WHERE `userid` = ?', [$userid]) === null ? 'You need an island for that.' : null),
            $to !== 'stud' => 'There is no such place.',
            $h['state'] !== 'in' || $h['age'] < 3 => 'Too young, or too late.',
            $h['sex'] === 'g' => 'That was settled some time ago, with a knife.',
            track_count($userid)[1] >= MCC_TRACK_PADDOCKS => 'Your paddocks are full.',
            default => null,
        };
        if ($why !== null) {
            return $why;
        }
        $db->exec('UPDATE `v4_track_horses` SET `state` = ? WHERE `id` = ?', [$to === 'island' ? 'island' : ($h['sex'] === 'f' ? 'mare' : 'stud'), $h['id']]);
        return ['name' => $h['name'], 'to' => $to, 'sex' => $h['sex']];
    });
}

function track_breed(int $userid, int $mare, int $stud, int $seen): array|string
{
    global $db;
    $s = $db->row("SELECT * FROM `v4_track_horses` WHERE `id` = ? AND `state` = 'stud' AND `owner` IN (0, ?)", [$stud, $userid]);
    if ($s === null) {
        return 'That stallion is not taking visitors.';
    }
    $s = track_horse($s);
    return track_mine($userid, $mare, function (array $h) use ($db, $userid, $s, $seen): array|string {
        $fee = track_stud_fee($s, $userid);
        $why = match (true) {
            $h['state'] !== 'mare' => 'She has to be retired to the paddocks first.',
            $h['due'] > 0 => 'She is in foal already.',
            $h['age'] > 16 => 'She has earned her rest.',
            (int)$db->value('SELECT COUNT(*) FROM `v4_track_horses` WHERE `owner` = ? AND `due` > 0', [$userid]) > 0 => 'You have one foaling box, and it is taken.',
            track_count($userid)[1] >= MCC_TRACK_PADDOCKS => 'There would be no room for the foal.',
            $fee !== $seen => 'His fee is ' . money_formatter($fee) . ' now.',
            !heist_money($userid, -$fee, 'stud fee for ' . $s['name']) => 'You need ' . money_formatter($fee) . ' on you.',
            default => null,
        };
        if ($why !== null) {
            return $why;
        }
        $db->exec('UPDATE `v4_track_horses` SET `due` = ?, `mate` = ? WHERE `id` = ?', [time() + MCC_TRACK_CARRY * 86400, $s['id'], $h['id']]);
        return ['name' => $h['name'], 'sire' => $s['name'], 'price' => $fee];
    });
}

/** Foals whose day has come. */
function track_foals(int $now): void
{
    global $db;
    foreach ($db->all('SELECT `id`, `owner` FROM `v4_track_horses` WHERE `due` > 0 AND `due` <= ? LIMIT 20', [$now]) as $m) {
        $foal = $db->transaction(function () use ($db, $m, $now): ?array {
            $h = $db->row('SELECT * FROM `v4_track_horses` WHERE `id` = ? FOR UPDATE', [$m['id']]);
            if ((int)$h['due'] === 0 || (int)$h['due'] > $now) {
                return null;
            }
            $sire = $db->row('SELECT * FROM `v4_track_horses` WHERE `id` = ?', [$h['mate']]);
            $db->exec('UPDATE `v4_track_horses` SET `due` = 0, `mate` = 0 WHERE `id` = ?', [$h['id']]);
            if ($sire === null) {
                return null;
            }
            $f = track_nature(track_horse($sire, $now), track_horse($h, $now)) + ['name' => track_new_name(), 'foaled' => (int)$h['due'], 'owner' => (int)$h['owner'], 'trainer' => (int)$h['trainer'], 'at' => $now, 'mark' => MCC_TRACK_FOAL_MARK, 'form' => [], 'state' => 'foal'];
            $f['id'] = $db->insert('v4_track_horses', track_store($f));
            track_hold($f['id'], (int)$h['owner'], 10);
            return $f + ['mare' => $h['name']];
        });
        if ($foal !== null) {
            event_add((int)$m['owner'], e($foal['mare']) . " has foaled: <a href='track.php?t=horse&amp;h={$foal['id']}'>a " . strtolower(MCC_TRACK_COATS[$foal['coat']]) . ' ' . ($foal['sex'] === 'f' ? 'filly' : 'colt') . '</a>, on its feet within the hour. It wants a name.');
        }
    }
}

/** Bring a young horse in from the paddock to be trained. */
function track_break_in(int $userid, int $horse): array|string
{
    global $db;
    return track_mine($userid, $horse, function (array $h) use ($db, $userid): array|string {
        if ($h['state'] !== 'foal' || $h['age'] < 2 || track_count($userid)[0] >= MCC_TRACK_BOXES) {
            return match (true) { $h['state'] !== 'foal' => 'It has been broken in already.', $h['age'] < 2 => 'It is too young. Give it time.', default => 'You have ' . MCC_TRACK_BOXES . ' in training. There is no box for another.' };
        }
        $db->exec("UPDATE `v4_track_horses` SET `state` = 'in', `at` = ?, `fit` = 740, `tired` = 0 WHERE `id` = ?", [time(), $h['id']]);
        return ['name' => $h['name']];
    });
}

/** An apple for an old friend on your island: once a day, whoever you give it to. A little will comes back. */
function track_apple(int $userid, int $horse): array|string
{
    return track_mine($userid, $horse, function (array $h) use ($userid): array|string {
        if ($h['state'] !== 'island' || track_person($userid)['fed'] === date('Y-m-d') || !island_there($userid)) {
            return match (true) { $h['state'] !== 'island' => 'It is not out to grass.', !island_there($userid) => 'You have to be on the island to do that.', default => 'You have been already today. It is getting fat.' };
        }
        track_person_set($userid, ['fed' => date('Y-m-d')]);
        return ['name' => $h['name'], 'will' => island_fill($userid, 'will', 6)];
    });
}

/** Colours, for the rider and the paper: two from the list and a pattern. */
const MCC_TRACK_COLOURS = ['#B8413B' => 'Red', '#E3B53A' => 'Gold', '#24406E' => 'Navy', '#4C9BC7' => 'Sky', '#2F7E58' => 'Green', '#8C5AA8' => 'Purple', '#D98BA6' => 'Pink', '#C46A1E' => 'Orange', '#F1EDE2' => 'White', '#101013' => 'Black', '#7A1F2B' => 'Maroon', '#8A8577' => 'Grey'];
const MCC_TRACK_PATTERNS = ['plain' => 'Plain', 'hoops' => 'Hoops', 'sash' => 'Sash', 'halves' => 'Halves', 'cross' => 'Cross belts', 'spots' => 'Spots', 'stars' => 'Star'];

/** What a player's riders wear: [colour, colour, pattern]. Theirs if they chose, or from their number. */
function track_silks(int $userid, string $kept = ''): array
{
    $c = array_keys(MCC_TRACK_COLOURS);
    $p = array_keys(MCC_TRACK_PATTERNS);
    $x = array_map('intval', explode(',', $kept));
    return count($x) === 3 && isset($c[$x[0]], $c[$x[1]], $p[$x[2]]) ? [$c[$x[0]], $c[$x[1]], $p[$x[2]]] : [$c[$userid * 7 % 12], $c[($userid * 7 + 1 + $userid * 5 % 10) % 12], $p[$userid % 7]];
}

function track_silks_set(int $userid, int $a, int $b, int $pattern): ?string
{
    global $db;
    if ($a === $b || $a > 11 || $b > 11 || $pattern > 6) {
        return 'Two different colours, and a pattern.';
    }
    $db->transaction(function () use ($db, $userid, $a, $b, $pattern) {
        $db->value('SELECT 1 FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        track_person_set($userid, ['silks' => "{$a},{$b},{$pattern}"]);
    });
    return null;
}
