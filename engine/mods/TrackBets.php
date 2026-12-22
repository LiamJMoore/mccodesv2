<?php
declare(strict_types=1);

/**
 * LMCodes: bets on the races. With the house only, at the price shown, which is the price paid.
 *
 * The stake counts towards the loss limit of the Back Room (engine/mods/Backroom.php): one limit for everything the house
 * plays against you, set there, and lowered there. A slip is refused if the price has moved since the page was read, and
 * there is one slip for each thing you can back, so the same press arriving twice, or from two logins, is one bet.
 * Money on a horse shortens it, for everybody, which is what keeps a secret from being worth more than a few bets.
 *
 * MONEY. Prices return MCC_TRACK_BEST of the stake at the very most, so betting takes money out of the game over time:
 * about an eighth of what a reader of form stakes and a fifth of what a guesser does (tools/dev/track_odds.php).
 */
const MCC_TRACK_BETS = ['win' => 'To win', 'place' => 'To be placed', 'two' => 'First and second'];
const MCC_TRACK_PAYOUT = 2500;             // the most a slip can come back with, for each level (as the day's loss limit)
const MCC_TRACK_DEEP = 150000;             // what the house can owe on a horse before its price has halved
const MCC_TRACK_BIG = 25000;               // a slip that comes back with this much, at five times its stake, makes the Wire

/** The price now: what was chalked up, less what has been taken since. */
function track_price_now(int $price, int $backed): int
{
    return $price > 0 ? track_rung($price / 100 * MCC_TRACK_DEEP / (MCC_TRACK_DEEP + $backed)) : 0;
}

/** The price of a bet as it stands. $second only for 'two'. */
function track_quote(string $kind, array $a, ?array $b = null): int
{
    return track_price_now($kind === 'two' ? track_price_two($a, (array)$b) : (int)$a[$kind], (int)$a['backed']);
}

/** Back a horse. $seen is the price the page showed. ['price', 'back'] when the slip is written, or a sentence saying why not. */
function track_bet(int $userid, int $level, int $race, string $kind, int $horse, int $second, int $stake, int $seen): array|string
{
    global $db;
    if (!isset(MCC_TRACK_BETS[$kind])) {
        return 'That is not a bet they take.';
    }
    if ($kind === 'two' ? ($second === 0 || $second === $horse) : $second !== 0) {
        return 'Pick two different horses, the winner first.';
    }
    $said = 'Nothing happened.';
    $out = [];
    $db->attempt(function () use ($db, $userid, $level, $race, $kind, $horse, $second, $stake, $seen, &$said, &$out): bool {
        $p = backroom_lock($userid, $level);
        $me = $db->row('SELECT `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $file = track_person($userid);
        $r = $db->row('SELECT * FROM `v4_track_races` WHERE `id` = ? FOR UPDATE', [$race]);
        $run = $r === null ? [] : array_column($db->all('SELECT * FROM `v4_track_runners` WHERE `race` = ? AND `horse` IN (?, ?) FOR UPDATE', [$race, $horse, $second]), null, 'horse');
        $said = match (true) {
            (int)$me['jail'] > 0 || (int)$me['hospital'] > 0 => 'Not until you are out.',
            $file['warned'] > time() => 'You are warned off. No bookmaker on any course will write you a slip until ' . date('D H:i', $file['warned']) . '.',
            $r === null || $r['state'] === 'card' => 'They are not taking bets on that yet.',
            $r['state'] !== 'open' || (int)$r['off'] <= time() => 'They are off. The window came down.',
            !isset($run[$horse]) || ($second > 0 && !isset($run[$second])) => 'That horse is not running in this one.',
            default => null,
        };
        if ($said !== null) {
            return false;
        }
        $price = track_quote($kind, $run[$horse], $second > 0 ? $run[$second] : null);
        if ($price === 0) {
            $said = 'The bookmaker shakes his head. No price on that.';
            return false;
        }
        if ($price !== $seen) {
            $said = 'The price has moved. It is ' . track_odds($price) . ' now. Look again before you pay.';
            return false;
        }
        $old = $db->all('SELECT `kind`, `horse`, `second`, `stake` FROM `v4_track_bets` WHERE `userid` = ? AND `race` = ? FOR UPDATE', [$userid, $race]);
        foreach ($old as $b) {
            if ($b['kind'] === $kind && (int)$b['horse'] === $horse && (int)$b['second'] === $second) {
                $said = 'You have a slip for that already.';
                return false;
            }
        }
        $max = backroom_max_stake($level, 'race') - array_sum(array_column($old, 'stake'));
        if ($stake > $max && $old) {
            $said = $max < MCC_BACK_STAKE_MIN ? 'You have as much on this race as they will let you.' : 'With what you have on this race already, the most is ' . money_formatter($max) . ' more.';
            return false;
        }
        $back = intdiv($stake * $price, 100);
        $most = backroom_level($level) * MCC_TRACK_PAYOUT;
        if ($back > $most) {
            $said = 'They will not owe you more than ' . money_formatter($most) . ' on one slip. At this price that is a stake of ' . money_formatter(max(0, intdiv(intdiv($most * 100, $price), MCC_BACK_STAKE_STEP) * MCC_BACK_STAKE_STEP)) . ' at most.';
            return false;
        }
        $said = backroom_stake($p, 'race', $stake, $max);
        if ($said !== null) {
            return false;
        }
        $db->insert('v4_track_bets', ['userid' => $userid, 'race' => $race, 'kind' => $kind, 'horse' => $horse, 'second' => $second, 'stake' => $stake, 'price' => $price, 'day' => $p['day'], 'at' => time()]);
        $db->exec('UPDATE `v4_track_runners` SET `backed` = `backed` + ? WHERE `race` = ? AND `horse` = ?', [$back, $race, $horse]);
        $out = ['price' => $price, 'back' => $back];
        return true;
    });
    return $out ?: (string)$said;
}

/** Did this slip come in? $by is the runners of its race by horse, $field how many ran. */
function track_bet_won(array $b, array $by): bool
{
    $a = $by[(int)$b['horse']] ?? null;
    $c = $by[(int)$b['second']] ?? null;
    if ($a === null || !track_kept($a)) {
        return false;
    }
    return match ($b['kind']) {
        'win' => (int)$a['official'] === 1,
        'place' => (int)$a['official'] <= track_places(count($by)),
        default => (int)$a['official'] === 1 && $c !== null && track_kept($c) && (int)$c['official'] === 2,
    };
}

/** Pay every slip whose race has been paid. Each is one step of its own: whichever page changes the slip's state pays it. */
function track_settle_bets(): void
{
    global $db;
    $open = $db->all("SELECT `b`.*, `r`.`name` AS `race_name`, `r`.`off`, `r`.`city`, `h`.`name`, `u`.`level`, EXISTS (SELECT 1 FROM `v4_track_plots` AS `p` WHERE `p`.`race` = `b`.`race` AND `p`.`userid` = `b`.`userid` AND `p`.`state` IN ('caught', 'done') AND `p`.`kind` IN ('nobble', 'ringer')) AS `void`
                      FROM `v4_track_bets` AS `b` INNER JOIN `v4_track_races` AS `r` ON `r`.`id` = `b`.`race` INNER JOIN `v4_track_horses` AS `h` ON `h`.`id` = `b`.`horse` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`userid` WHERE `b`.`state` = 'open' AND `r`.`state` = 'paid' ORDER BY `b`.`id` LIMIT 2000");
    $by = [];
    if ($open) {
        $ids = array_values(array_unique(array_column($open, 'race')));
        foreach ($db->all('SELECT `race`, `horse`, `pos`, `official` FROM `v4_track_runners` WHERE `race` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')', $ids) as $x) {
            $by[(int)$x['race']][(int)$x['horse']] = $x;
        }
    }
    foreach ($open as $b) {
        $won = track_bet_won($b, $by[(int)$b['race']] ?? []);
        $void = (int)$b['void'] === 1;
        $paid = $won && !$void ? intdiv((int)$b['stake'] * (int)$b['price'], 100) : 0;
        $mine = $db->attempt(function () use ($db, $b, $won, $void, $paid): bool {
            if ($db->exec("UPDATE `v4_track_bets` SET `state` = ?, `paid` = ? WHERE `id` = ? AND `state` = 'open'", [$void ? 'void' : ($won ? 'won' : 'lost'), $paid, $b['id']]) !== 1) {
                return false;
            }
            if ($paid > 0) {
                heist_money((int)$b['userid'], $paid, 'a slip on ' . $b['name']);
                backroom_count((int)$b['userid'], $b['day'], 'race', 0, 0, $paid);
            }
            return true;
        });
        if ($mine && $paid > 0) {
            event_add((int)$b['userid'], "<a href='track.php?t=race&amp;r={$b['race']}'>" . e($b['name']) . '</a> came in: your ' . money_formatter((int)$b['stake']) . ' at ' . track_odds((int)$b['price']) . ' came back as ' . money_formatter($paid) . '.');
            if ($paid >= MCC_TRACK_BIG && $paid >= 6 * (int)$b['stake']) {
                wire_post('money', (int)$b['userid'], 'took ' . money_formatter($paid) . ' off the bookmakers at ' . city_name((int)$b['city']) . " with {$b['name']}", (int)$b['city']);
            }
        }
    }
}

/** A player's slips, newest first, with what they were on. */
function track_slips(int $userid, int $limit = 12, int $race = 0): array
{
    global $db;
    return $db->all('SELECT `b`.*, `h`.`name`, `s`.`name` AS `second_name`, `r`.`name` AS `race_name`, `r`.`off`, `r`.`city`, `r`.`state` AS `race_state` FROM `v4_track_bets` AS `b` INNER JOIN `v4_track_races` AS `r` ON `r`.`id` = `b`.`race` INNER JOIN `v4_track_horses` AS `h` ON `h`.`id` = `b`.`horse`
        LEFT JOIN `v4_track_horses` AS `s` ON `s`.`id` = `b`.`second` WHERE `b`.`userid` = ?' . ($race > 0 ? ' AND `b`.`race` = ' . $race : '') . ' ORDER BY `b`.`id` DESC LIMIT ' . $limit, [$userid]);
}
