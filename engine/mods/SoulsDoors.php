<?php
declare(strict_types=1);

/**
 * LMCodes: favours, both ways, for the people in Souls.php.
 *
 * What they want done is a small job: bring them something, carry something to somebody else, or do a thing so many
 * times. What a friend does for the player is their "door": a tip, a price, a room, an alibi. It uses up a little trust.
 *
 * What it comes to. phone_day() is what an ordinary day makes at a level: about $21,700 at level 5, $93,000 at 20 and
 * $280,000 at 50. Two jobs a day pay 2 x 1.4 percent of it at most (about $600, $2,600 and $7,800), a thing at a friend's
 * price saves at most 3 percent once in a day, and presents and tabs are a cost. The doors with a percentage
 * run some hours and one a day can be opened, which comes to 2 to 4 percent of a day's crime, wages or EXP. In all a good
 * deal under a tenth of a day. Jobs count against counters that cost brave or energy, a present is a real item and is
 * gone, and nothing here passes money between players.
 */
const MCC_SOULS_ASK_PAY = 1.4;                       // percent of an ordinary day for a job done...
const MCC_SOULS_ASK_ITEM = [2.5, 115];               // ...and for something bought: the dearest it can be, in percent of a day, and what they give for it, in percent of its price
const MCC_SOULS_ASK_PAID = 2;                        // jobs paid in a day. After that they thank you, and mean it
const MCC_SOULS_ASK_OPEN = 3;                        // jobs in hand at once
const MCC_SOULS_ASK_DAYS = 5;                        // days to do one in. Letting it go costs nothing
const MCC_SOULS_ASK_WARM = 8;                        // warmth before they ask
const MCC_SOULS_ASK_CHANCE = 45;                     // percent of days on which somebody has something they want
const MCC_SOULS_ASK_COUNTS = ['crimes' => 12, 'gym' => 10, 'encounters' => 4, 'chases' => 1, 'fights_won' => 1];
const MCC_SOULS_DOOR_TRUST = 6;                      // trust used up by asking
const MCC_SOULS_DOOR_DAYS = 3;                       // days before the same person can be asked again. One door a day in all
const MCC_SOULS_PRICE = [80, 105, 15];               // percent of the shop price a friend asks, never under this percent of what a shop would give for it, and the dearest thing in percent of a day

/**
 * The doors. 'gives' is a bonus of engine/Bonus.php for so many hours, kept with the favours of the telephone (heat_boon)
 * so that it costs no query. The rest is in souls_door().
 */
const MCC_SOULS_DOORS = [
    'raid' => ['name' => 'Where the raids will be', 'does' => 'Takes 15 off your heat, and the law\'s mind off your cellar.', 'says' => '{Name} writes down a street, a time, and "not there". The street is yours.'],
    'press' => ['name' => 'Lose your name', 'does' => 'Takes 20 off your heat.', 'says' => '{Name} makes a call. It was somebody else, now. It was somebody taller.'],
    'room' => ['name' => 'A room, and no questions', 'does' => 'You lie low for 8 hours, and 12 comes off your heat.', 'says' => '{Name} gives you a key, and does not look at you while {they} does it, so as to be able to say so.', 'low' => 8],
    'patch' => ['name' => 'Patch me up', 'does' => 'Full health, and half the time off a stay in hospital.', 'says' => '"Hold still," says {Name}. "It only hurts because you are alive. I should be worried otherwise."'],
    'key' => ['name' => 'A way in', 'does' => '+3 points on crimes and +4 on heists, for 6 hours.', 'says' => '{Name} puts something small in your hand, and folds your fingers over it. "I never made that," {they} says.', 'gives' => ['crime_success' => 3, 'heist_success' => 4], 'hours' => 6],
    'car' => ['name' => 'Where the cars are left', 'does' => '+10 points on taking a car, for 12 hours.', 'says' => '"Do you see that road?" says {Name}. "He leaves it there every night. With the key in, near enough. It breaks my heart."', 'gives' => [], 'hours' => 12],
    'work' => ['name' => 'A word with the foreman', 'does' => '+20% on your wages, for 3 days.', 'says' => '{Name} has a word. The foreman takes his hat off for it. You are down for the good shift.', 'gives' => ['job_pay' => 20], 'hours' => 72],
    'train' => ['name' => 'An hour in the ring', 'does' => '+10% from the gym, for 3 hours.', 'says' => '{Name} holds up both {their} hands. "Hit those," {they} says. "No. Not as if you were sorry."', 'gives' => ['gym_gain' => 10], 'hours' => 3],
    'alibi' => ['name' => 'An alibi', 'does' => 'In a cell: half your time off. Out of one: 40% shorter sentences for a day.', 'says' => '"With me," {Name} tells them. "All evening. We had soup." {They} can say what kind.', 'gives' => ['jail_time' => 40], 'hours' => 24],
    'mark' => ['name' => 'Who is worth robbing', 'does' => '+10% from crimes, for 6 hours.', 'says' => '{Name} names four people and the pocket. "He will not miss it," {they} says. "I have seen what he does not miss."', 'gives' => ['crime_pay' => 10], 'hours' => 6],
    'fight' => ['name' => 'Someone in your corner', 'does' => '+5% to what you hit for and what you can take, for 6 hours.', 'says' => '{Name} looks at how you stand, and moves your left foot four inches. It is the whole of the secret.', 'gives' => ['fight_damage' => 5, 'fight_guard' => 5], 'hours' => 6],
    'learn' => ['name' => 'Something they know', 'does' => '+8% EXP, for 3 hours.', 'says' => '{Name} tells you a thing that {they} has never told anyone. It takes a quarter of an hour. You will see it everywhere now.', 'gives' => ['exp_gain' => 8], 'hours' => 3],
    'table' => ['name' => 'A place at the table', 'does' => '30% of your health and 25% of your will.', 'says' => '{Name} fills the plate, and stands there until you have done, and fills it.'],
    'counter' => ['name' => 'Something from under the counter', 'does' => 'One thing, at a fifth off what the shops ask.', 'says' => '"You did not get it here," says {Name}, wrapping it. "I should not like people to think that I was soft."'],
];

/** What the doors that are open add up to, for engine/Bonus.php. No query: the favours are fetched with the heat on every page. */
function souls_bonus(int $userid, string $kind): int
{
    $sum = 0;
    foreach (heat_facts($userid)['boons'] as $key => $until) {
        if (str_starts_with((string)$key, 's_')) {
            $sum += MCC_SOULS_DOORS[substr($key, 2)]['gives'][$kind] ?? 0;
        }
    }
    return $sum;
}

/** The door somebody has: ['key', 'kind' (what is under the counter), 'name', 'does', ...]. */
function souls_door_of(array $p): array
{
    [$key, $kind] = explode(':', $p['door']) + [1 => ''];
    return ['key' => $key, 'kind' => $kind] + MCC_SOULS_DOORS[$key];
}

/** What is under the counter today, for this player: ['id', 'name', 'price', 'was'], or null for nothing. */
function souls_under(array $p, int $level): ?array
{
    global $db;
    [$part, $cost, $most] = MCC_SOULS_PRICE;
    $where = ['food' => "`t`.`itmtypename` LIKE '%food%'", 'keep' => "(`t`.`itmtypename` LIKE '%gift%' OR `t`.`itmtypename` LIKE '%heirloom%')", 'part' => "`t`.`itmtypename` LIKE '%part%'", 'armour' => '`i`.`armor` > 0', 'gun' => '`i`.`weapon` > 0'];
    $all = $db->all("SELECT `i`.`itmid` AS `id`, `i`.`itmname` AS `name`, `i`.`itmbuyprice` AS `was`, `i`.`itmsellprice` AS `sell` FROM `items` AS `i` INNER JOIN `itemtypes` AS `t` ON `t`.`itmtypeid` = `i`.`itmtype`
                     WHERE `i`.`itmbuyable` = 1 AND `i`.`itmbuyprice` BETWEEN 10 AND ? AND " . ($where[souls_door_of($p)['kind']] ?? '1 = 1') . ' ORDER BY `i`.`itmbuyprice` DESC, `i`.`itmid` LIMIT 7', [(int)(phone_day($level) * $most / 100)]);
    if (!$all) {
        return null;
    }
    $i = $all[souls_dice("under|{$p['id']}|" . date('Y-m-d'))(0, count($all) - 1)];
    $price = (int)max(ceil($i['was'] * $part / 100), ceil($i['sell'] * $cost / 100));
    return $price >= (int)$i['was'] ? null : ['id' => (int)$i['id'], 'name' => (string)$i['name'], 'price' => $price, 'was' => (int)$i['was']];
}

/** Why a door will not open now, or null. */
function souls_door_shut(array $p, ?array $k, array $me): ?string
{
    [$warm, $trust] = MCC_SOULS_FRIEND;
    if ($k === null || $k['grudge'] >= MCC_SOULS_COLD) {
        return $k === null ? 'You do not know them.' : 'Put things right with them first.';
    }
    if ($k['warm'] < $warm || $k['trust'] < $trust) {
        return "It takes a warmth of {$warm} and a trust of {$trust}.";
    }
    if ($p['state'] === 'hurt') {
        return 'Not from a hospital bed.';
    }
    if ($k['door_at'] > time() - MCC_SOULS_DOOR_DAYS * 86400) {
        return 'You asked not long ago. Again on ' . date('l', $k['door_at'] + MCC_SOULS_DOOR_DAYS * 86400) . '.';
    }
    return $me['door_day'] === date('Y-m-d') ? 'One favour a day. Any more and it is a job.' : null;
}

/** Ask a friend for what they can do. It can be done from anywhere, a cell included: they are on the telephone. ['why', 'text', 'item', 'cost']. */
function souls_door(int $userid, string $who): array
{
    global $db;
    $out = ['why' => null, 'text' => '', 'item' => '', 'cost' => 0];
    $r = souls_with($userid, $who, function (array $u, array $p, ?array $k, array $me) use ($db, $userid, $who, &$out): array|string {
        $why = souls_door_shut($p, $k, $me);
        if ($why !== null) {
            return $why;
        }
        $d = souls_door_of($p);
        $jail = (int)$u['jail'];
        $off = ['raid' => 15, 'press' => 20, 'room' => 12][$d['key']] ?? 0;
        if ($d['key'] === 'patch') {
            if ((int)$u['hp'] >= (int)$u['maxhp'] && (int)$u['hospital'] === 0) {
                return 'There is nothing the matter with you.';
            }
            $db->exec('UPDATE `users` SET `hp` = `maxhp`, `hospital` = FLOOR(`hospital` / 2) WHERE `userid` = ?', [$userid]);
        } elseif ($d['key'] === 'table') {
            if ((int)$u['hp'] >= (int)$u['maxhp'] && (int)$u['will'] >= (int)$u['maxwill']) {
                return 'You could not eat another thing.';
            }
            $db->exec('UPDATE `users` SET `hp` = LEAST(`maxhp`, `hp` + ROUND(`maxhp` * 0.3)), `will` = LEAST(GREATEST(`maxwill`, `will`), `will` + ROUND(`maxwill` * 0.25)) WHERE `userid` = ?', [$userid]);
        } elseif ($d['key'] === 'counter') {
            $i = souls_under($p, (int)$u['level']);
            if ($i === null) {
                return 'There is nothing under the counter today.';
            }
            if (!wallet_take($userid, 'money', $i['price'])) {
                return 'It would be ' . money_formatter($i['price']) . ', and you have not got that on you.';
            }
            item_add($userid, $i['id'], 1);
            $out['item'] = $i['name'];
            $out['cost'] = $i['price'];
        } elseif ($d['key'] === 'alibi' && $jail > 0) {
            $db->exec('UPDATE `users` SET `jail` = CEIL(`jail` / 2) WHERE `userid` = ?', [$userid]);
        } else {
            $still = $d['key'] === 'raid' ? still_cool($userid, 20) : 0;
            $why = heat_change($userid, function (array $row) use ($d, $off, $still): array|string {
                if ($off > 0 && $row['points'] < 1 && $still === 0) {
                    return 'Nobody is looking for you. Keep it for a worse day.';
                }
                $boons = array_filter(json_decode((string)$row['boons'], true) ?: [], fn ($until): bool => $until > time());
                if (isset($d['gives'])) {
                    if (isset($boons["s_{$d['key']}"])) {
                        return 'You have that already, from somebody. Let it run out.';
                    }
                    $boons["s_{$d['key']}"] = time() + $d['hours'] * 3600;
                }
                return ['points' => $row['points'] - $off, 'boons' => $boons ? json_encode($boons) : ''] + (isset($d['low']) ? ['low_until' => max((int)$row['low_until'], time() + $d['low'] * 3600)] : []);
            });
            if ($why !== null) {
                return $why;
            }
        }
        souls_nudge($userid, $who, 0, -MCC_SOULS_DOOR_TRUST, 0, ['door', $d['name']], ['door_at' => time()]);
        $me['door_day'] = date('Y-m-d');
        souls_me_save($userid, $me);
        $out['text'] = souls_text($d['says'], $p);
        return $out;
    }, false);
    return is_string($r) ? ['why' => $r] + $out : $r;
}

// ---- what they want done

/** What the player has in hand, soonest to lapse first. Each with 'progress' and 'ready'. */
function souls_asks(int $userid): array
{
    global $db;
    $all = $db->all("SELECT * FROM `v4_souls_asks` WHERE `userid` = ? AND `state` = 'open' AND `until` > ? ORDER BY `until`", [$userid, time()]);
    foreach ($all as &$a) {
        foreach (['id', 'target', 'base', 'pay', 'until'] as $n) {
            $a[$n] = (int)$a[$n];
        }
        $a['progress'] = match ($a['kind']) {
            'bring' => min(1, (int)$db->value('SELECT COALESCE(SUM(`inv_qty`), 0) FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = ?', [$userid, (int)$a['want']], 0)),
            'carry' => 0,
            default => max(0, min($a['target'], progress_get($userid, $a['kind']) - $a['base'])),
        };
        $a['ready'] = $a['kind'] !== 'carry' && $a['progress'] >= $a['target'];
    }
    return $all;
}

/** What one of them would ask of the player today, or null: ['kind', 'want', 'target', 'pay', 'words' (plain text), 'short']. The same all day. */
function souls_wants(array $p, ?array $k, int $level): ?array
{
    global $db;
    if ($k === null || $k['warm'] < MCC_SOULS_ASK_WARM || $k['grudge'] >= MCC_SOULS_COLD || $p['state'] !== '') {
        return null;
    }
    $r = souls_dice("ask|{$p['id']}|{$k['userid']}|" . date('Y-m-d'));
    if ($r(1, 100) > MCC_SOULS_ASK_CHANCE) {
        return null;
    }
    $w = souls_lines()['ask'];
    $pay = fn (float $n): int => (int)max(20, round($n / 10) * 10);
    $day = phone_day($level);
    $line = fn (string $kind, array $more): string => souls_text($w[$kind][$r(0, count($w[$kind]) - 1)], $p, $more);
    $which = $r(1, 100);
    if ($which <= 40) {
        $found = $db->all('SELECT `i`.`itmid`, `i`.`itmname`, `i`.`itmbuyprice`, `s`.`shopNAME` FROM `shopitems` AS `n` INNER JOIN `shops` AS `s` ON `s`.`shopID` = `n`.`sitemSHOP` INNER JOIN `items` AS `i` ON `i`.`itmid` = `n`.`sitemITEMID`
                           WHERE `s`.`shopLOCATION` = ? AND `i`.`itmbuyable` = 1 AND `i`.`itmbuyprice` BETWEEN 5 AND ? ORDER BY `i`.`itmbuyprice` DESC, `i`.`itmid` LIMIT 10', [$p['city'], (int)($day * MCC_SOULS_ASK_ITEM[0] / 100)]);
        $found = array_values(array_filter($found, fn (array $i): bool => !in_array($i['itmname'], $p['hates'], true)));
        if ($found) {
            $i = $found[$r(0, count($found) - 1)];
            return ['kind' => 'bring', 'want' => (string)$i['itmid'], 'target' => 1, 'pay' => $pay((int)$i['itmbuyprice'] * MCC_SOULS_ASK_ITEM[1] / 100 + $day * MCC_SOULS_ASK_PAY / 200),
                'words' => $line('bring', ['it' => $i['itmname'], 'shop' => $i['shopNAME']]), 'short' => "Bring {$p['short']} the {$i['itmname']}, from {$i['shopNAME']}"];
        }
    }
    if ($which <= 72) {                                                     // to somebody they think well of, near by if there is anybody
        $to = [];
        foreach ($p['ties'] as $other => $val) {
            $b = souls_people()[$other] ?? null;
            if ($b !== null && $val > 0 && $b['state'] === '') {
                $to[$b['city'] === $p['city'] ? 'near' : 'far'][] = $b;
            }
        }
        $to = $to['near'] ?? $to['far'] ?? [];
        if ($to) {
            $b = $to[$r(0, count($to) - 1)];
            $far = $b['city'] !== $p['city'];
            return ['kind' => 'carry', 'want' => $b['id'], 'target' => 1, 'pay' => $pay($day * MCC_SOULS_ASK_PAY / 100), 'words' => $line('carry', ['b' => $b['short']]) . ($far ? ' ' . city_name($b['city']) . '. It is a long way.' : ''),
                'short' => "Carry something to {$b['name']}" . ($far ? ', in ' . city_name($b['city']) : '')];
        }
    }
    $can = array_keys(array_filter(MCC_SOULS_ASK_COUNTS, fn (int $n, string $s): bool => ($p['taste'][$s === 'fights_won' ? 'fights' : $s] ?? 0) >= 0, ARRAY_FILTER_USE_BOTH));
    $stat = $can[$r(0, count($can) - 1)];
    $n = MCC_SOULS_ASK_COUNTS[$stat];
    return ['kind' => $stat, 'want' => '', 'target' => $n, 'pay' => $pay($day * MCC_SOULS_ASK_PAY / 100), 'words' => $line($stat, ['n' => ['nought', 'one', 'two', 'three', 'four'][$n] ?? (string)$n]),
        'short' => ['crimes' => "Get away with {$n} crimes", 'gym' => "Train {$n} times", 'encounters' => "Deal with {$n} encounters on the streets", 'chases' => 'Lose the law in a chase', 'fights_won' => 'Win a fight'][$stat]];
}

/** Say yes to it. Null, or why not. */
function souls_take(int $userid, string $who): ?string
{
    global $db;
    $r = souls_with($userid, $who, function (array $u, array $p, ?array $k, array $me) use ($db, $userid, $who): array|string {
        $a = souls_wants($p, $k, (int)$u['level']);
        if ($a === null) {
            return "{$p['short']} does not want anything done today.";
        }
        if (count(souls_asks($userid)) >= MCC_SOULS_ASK_OPEN) {
            return 'You have promised enough people enough things.';
        }
        $base = in_array($a['kind'], ['bring', 'carry'], true) ? 0 : progress_get($userid, $a['kind']);
        $new = $db->exec('INSERT IGNORE INTO `v4_souls_asks` (`userid`, `who`, `day`, `kind`, `want`, `target`, `base`, `pay`, `until`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$userid, $who, date('Y-m-d'), $a['kind'], $a['want'], $a['target'], $base, $a['pay'], time() + MCC_SOULS_ASK_DAYS * 86400]);
        return $new === 1 ? [] : 'You have said that you will.';
    });
    return is_string($r) ? $r : null;
}

/** Whether anything has been promised to them today already. */
function souls_promised(int $userid, string $who): bool
{
    global $db;
    return $db->value('SELECT 1 FROM `v4_souls_asks` WHERE `userid` = ? AND `who` = ? AND `day` = ?', [$userid, $who, date('Y-m-d')]) !== null;
}

/** Hand it over, to whoever it is for. ['why', 'text', 'money', 'item']. */
function souls_done(int $userid, string $who, int $id): array
{
    global $db;
    $r = souls_with($userid, $who, function (array $u, array $p, ?array $k, array $me) use ($db, $userid, $who, $id): array|string {
        $a = array_column(souls_asks($userid), null, 'id')[$id] ?? null;
        if ($a === null || $who !== ($a['kind'] === 'carry' ? $a['want'] : $a['who'])) {
            return 'There is nothing of that kind between you.';
        }
        if ($a['kind'] !== 'carry' && !$a['ready']) {
            return 'It is not done yet.';
        }
        $item = '';
        if ($a['kind'] === 'bring') {
            $item = (string)$db->value('SELECT `itmname` FROM `items` WHERE `itmid` = ?', [(int)$a['want']], '');
            if (!item_take($userid, (int)$a['want'], 1)) {
                return 'You have not got it on you.';
            }
        }
        if ($db->exec("UPDATE `v4_souls_asks` SET `state` = 'done' WHERE `id` = ? AND `state` = 'open'", [$id]) !== 1) {
            return 'That is done.';
        }
        $pay = $me['paid'] < MCC_SOULS_ASK_PAID ? $a['pay'] : 0;
        if ($pay > 0) {
            wallet_give($userid, 'money', $pay);
            $me['paid']++;
            souls_me_save($userid, $me);
        }
        $w = souls_lines();
        souls_nudge($userid, $a['who'], 6, 5, -10, ['favour', $a['kind'] === 'bring' ? "Fetched the {$item}" : ($a['kind'] === 'carry' ? "Carried something to {$p['short']}" : 'Did as they asked')]);
        if ($a['kind'] === 'carry') {
            souls_nudge($userid, $who, 3, 2);
            souls_tie($a['who'], $who, 4);
            $text = str_replace('{b}', $p['short'], souls_one($w['carried']));
        } else {
            $text = souls_text(souls_one($w['ask_done']), $p);
        }
        return ['why' => null, 'text' => $text, 'money' => $pay, 'item' => $item];
    });
    return is_string($r) ? ['why' => $r] : $r;
}

bonus_provide('souls_bonus', 'People who owe you', 'phone.php');
