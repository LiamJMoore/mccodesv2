<?php
declare(strict_types=1);

/**
 * LMCodes: going round the meter of your own cellar (meter.php?at=back), as a story and not as a lesson: Cuddy Frayle does it, for money, and nobody
 * is told how. There is no method anywhere in this file or its words, and none may be added.
 *
 * WHAT IT IS GOOD FOR. A cellar whose meter turns day and night is what gives a still away, so while it does not turn, barrels draw MCC_BYPASS_QUIET
 * percent less attention (still_heat_of() in Still.php). And the cellar is not on the bill.
 *
 * WHAT IT RISKS. Each midnight Miss Quorn may notice, a little likelier every night it has been in and by what she thinks of its owner; the page shows the chance
 * for tonight. It can be taken out for nothing any day before that. When she has noticed she leaves a card, and from then on it does nothing for anybody:
 * the cellar is back on the bill and the attention is what it was. Nothing further happens until its owner comes, however long that is, and
 * then there are three things to do about it. After MCC_BYPASS_HOT nights the joint may burn: one barrel, the wire, and no more than that.
 *
 * It is kept on the cellar's own row (v4_cellars), so the Still knows of it without asking: `wire` since when, `wire_seen` the midnight looked at last,
 * `wire_card` when the card came. Locks: the player, the meter, the cellar.
 */
const MCC_BYPASS_PRICE = 0.8;                // percent of a day's work, to Cuddy
const MCC_BYPASS_QUIET = 25;                 // percent off the attention of every barrel
const MCC_BYPASS_NOTICED = [2, 2, 30];       // percent the first night is over; more for each night; the most
const MCC_BYPASS_HOT = 6;                    // nights, and then the joint may burn...
const MCC_BYPASS_BURNS = 2;                  // ...at this many percent a night
const MCC_BYPASS_FOUND = 35;                 // percent, that whoever takes it out after the card is found out all the same
const MCC_BYPASS_FINE = ['own' => 1.5, 'out' => 3, 'offer' => 4];        // percent of a day's work
const MCC_BYPASS_HEAT = 6;                   // what the law makes of it, when it is found and not told

/** True while a cellar draws less attention for it: there is a wire, and she has not seen it. No query. */
function bypass_quiet(array $cellar): bool
{
    return (int)($cellar['wire'] ?? 0) > 0 && (int)($cellar['wire_card'] ?? 0) === 0;
}

/** How she looks at it: percent of the ordinary chance, by what she thinks of its owner. */
function bypass_eye(int $trust): float
{
    return 1 - max(-100, min(100, $trust)) / 250;
}

/** Percent that she notices at the midnight that ends the $night'th night, from 1. */
function bypass_chance(int $night, int $trust): int
{
    return (int)round(min(MCC_BYPASS_NOTICED[2], MCC_BYPASS_NOTICED[0] + MCC_BYPASS_NOTICED[1] * max(1, $night)) * bypass_eye($trust));
}

/** How many midnights there have been since it went in, up to $at. */
function bypass_nights(array $c, int $at): int
{
    return (int)round((meter_midnight($at) - meter_midnight((int)$c['wire'])) / 86400);
}

/** The midnights since anybody looked, one at a time. The cellar and the meter are locked. Returns 'card', 'burnt' or ''. */
function bypass_settle(array &$c, array &$a, int $now): string
{
    global $db;
    if ((int)$c['wire'] < 1 || (int)$c['wire_card'] > 0) {
        return '';
    }
    $uid = (int)$c['userid'];
    $what = '';
    for ($m = (int)strtotime('tomorrow', (int)$c['wire_seen']), $i = 0; $m <= $now && $i < 60 && $what === ''; $m = (int)strtotime('tomorrow', $m), $i++) {
        $c['wire_seen'] = $m;
        $night = bypass_nights($c, $m);
        if ($night > MCC_BYPASS_HOT && random_int(1, 100) <= MCC_BYPASS_BURNS) {
            $what = 'burnt';
        } elseif (random_int(1, 100) <= bypass_chance($night, $a['trust'])) {
            $what = 'card';
        }
    }
    if ($what === 'card') {
        $c['wire_card'] = $c['wire_seen'];
        event_add($uid, "There is a card through the door of your cellar. It is signed H. Quorn. <a href='meter.php?at=back'>Read it</a>");
    } elseif ($what === 'burnt') {
        $c['wire'] = $c['wire_card'] = 0;
        $b = $db->row("SELECT * FROM `v4_barrels` WHERE `userid` = ? AND `state` = 'ageing' ORDER BY `laid`, `id` LIMIT 1 FOR UPDATE", [$uid]);
        if ($b !== null) {
            $db->exec("UPDATE `v4_barrels` SET `state` = 'seized', `grade` = ?, `done_at` = ? WHERE `id` = ?", [still_grade($b, $now, (int)$c['cool']), $now, (int)$b['id']]);
        }
        meter_write($a, 'burnt', 0, $now);
        event_add($uid, 'The wire in your cellar got hot in the night, and then it got hotter. It was out before the engine came. ' . ($b !== null ? 'It cost you a barrel of ' . e(still_label($b)) . ', and it could have cost you the house.' : 'It cost you a wall.') . " <a href='meter.php?at=back'>The cellar</a>");
    }
    bypass_save($c);
    return $what;
}

function bypass_save(array $c): void
{
    global $db;
    $db->exec('UPDATE `v4_cellars` SET `wire` = ?, `wire_seen` = ?, `wire_card` = ? WHERE `userid` = ?', [(int)$c['wire'], (int)$c['wire_seen'], (int)$c['wire_card'], (int)$c['userid']]);
}

/** As meter_do(), with the cellar as well. Out of a cellar, or of a supply, there is nothing to go round. */
function bypass_do(int $userid, callable $work, ?int $now = null): array|string
{
    return meter_do($userid, function (array &$a, array $u, int $now) use ($userid, $work): array|string {
        $c = still_cellar($userid, true);
        if ($c === null) {
            return 'You have no cellar.';
        }
        if ($a['signed'] < 1) {
            return 'There is no meter of yours to go round. The city is paying.';
        }
        $was = bypass_settle($c, $a, $now);
        return $work($c, $a, $u, $now, $was);
    }, $now);
}

/** Bring it up to date on a visit. */
function bypass_look(int $userid, ?array $cellar, int $now): ?array
{
    if ($cellar === null || (int)$cellar['wire'] < 1 || (int)$cellar['wire_card'] > 0 || (int)strtotime('tomorrow', (int)$cellar['wire_seen']) > $now) {
        return $cellar;
    }
    bypass_do($userid, fn (): array => [], $now);
    return still_cellar($userid);
}

function bypass_put(int $userid, ?int $now = null): array|string
{
    return bypass_do($userid, function (array $c, array &$a, array $u, int $now) use ($userid): array|string {
        if ((int)$c['wire'] > 0) {
            return 'It is in already.';
        }
        if ((int)$c['paid_until'] <= $now) {
            return 'You are behind with the rent. Cuddy will not work in a cellar with a landlord in it.';
        }
        if ((int)$c['city'] !== (int)$u['location']) {
            return 'Your cellar is in ' . e(city_name((int)$c['city'])) . ', and you are not. Cuddy does not do trains.';
        }
        $price = days_share(MCC_BYPASS_PRICE, (int)$u['level']);
        if (!trade_money($userid, -$price, 'Cuddy Frayle')) {
            return 'Cuddy wants ' . money_formatter($price) . ', now, in the hand he has most of.';
        }
        [$c['wire'], $c['wire_seen'], $c['wire_card']] = [$now, $now, 0];
        bypass_save($c);
        return ['money' => -$price];
    }, $now);
}

/**
 * Have done with it. Before there is a card: 'out', for nothing. After: 'out' and hope, 'own' up to it, or 'offer' her money, which has never worked on anybody.
 */
function bypass_end(int $userid, string $how, ?int $now = null): array|string
{
    if (!in_array($how, ['out', 'own', 'offer'], true)) {
        return 'Nobody has thought of that.';
    }
    $r = bypass_do($userid, function (array $c, array &$a, array $u, int $now, string $was) use ($userid, $how): array|string {
        global $db;
        if ((int)$c['wire'] < 1) {
            return $was === 'burnt' ? 'There is no wire. There was a fire.' : 'There is nothing to take out.';
        }
        $card = (int)$c['wire_card'] > 0;
        if ($was === 'card') {
            return 'There is a card through the door. It came while you were deciding.';       // the page they pressed on did not say so
        }
        if (!$card && $how !== 'out') {
            return 'She has not said anything yet. You would be the first to bring it up.';
        }
        $found = $card && ($how !== 'out' || random_int(1, 100) <= bypass_found($a['trust']));
        $fine = $found ? days_share(MCC_BYPASS_FINE[$how], (int)$u['level']) : 0;
        $paid = $fine;
        if ($fine > 0 && !trade_money($userid, -$fine, 'the Board, for a cellar')) {
            if ($how === 'own') {
                return 'It would be ' . money_formatter($fine) . ', and you do not have it on you. She will wait. She has a flask.';
            }
            $paid = min($fine, (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$userid], 0));      // what they have on them, and she lets the rest go
            if ($paid > 0) {
                trade_money($userid, -$paid, 'the Board, for a cellar');
            }
        }
        $c['wire'] = $c['wire_card'] = 0;
        bypass_save($c);
        if ($card) {
            meter_write($a, $how === 'out' ? ($found ? 'found' : 'out') : $how, ['own' => 5, 'offer' => -22, 'out' => $found ? -14 : -3][$how], $now);
        }
        return ['money' => -$paid, 'card' => $card, 'found' => $found, 'how' => $how];
    }, $now);
    if (is_array($r) && $r['found'] && $how !== 'own') {
        heat_add($userid, MCC_BYPASS_HEAT, 'were found going round a meter');
    }
    return $r;
}

/** Percent, that taking it out after the card is too late. */
function bypass_found(int $trust): int
{
    return (int)round(MCC_BYPASS_FOUND * bypass_eye($trust));
}
