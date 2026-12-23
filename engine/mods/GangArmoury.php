<?php
declare(strict_types=1);

/**
 * The gang's armoury: weapons, armour and medicine the members put in, and who has what.
 *
 * A thing that is lent never goes into the borrower's pockets. It stays on the armoury's books (v4_gang_stock) and the
 * loan is a claim on it (v4_gang_loans): while the claim is good, armoury_arm() puts the thing in the borrower's hands
 * when a fight starts. So there is nothing for them to sell, send, auction, put on a stall, feed to a workshop or take
 * off and keep, on any page that exists or is ever written, and nothing to get back when they leave, are thrown out or
 * are deleted: the claim is simply no longer good. The books always balance, because lending does not change them.
 *
 * The stock is kept by who gave it. When a gang closes, what is left goes back to them.
 *
 * Whoever runs it can also issue something for as long as a war or an operation lasts (v4_gang_kit): a loan with no hours on it, that
 * ends when the thing it was for does. And when something is out, a member can ask for it (v4_gang_wants): whoever has it is told, and
 * when it comes back it is kept for them for half a day.
 */
const MCC_ARMOURY_ROOM = 8;                // things it holds for each level of the room
const MCC_ARMOURY_HOURS = [1 => 12, 2 => 24, 3 => 36, 4 => 48, 5 => 72];            // the longest loan, by level
const MCC_ARMOURY_KINDS = ['weapon' => 'Weapons', 'armour' => 'Armour', 'medical' => 'Medicine'];
const MCC_ARMOURY_MOVES = ['in' => 'put in', 'out' => 'was given for good', 'loan' => 'borrowed', 'back' => 'brought back', 'called' => 'was asked for', 'late' => 'ran out of time with', 'gone' => 'left, and so did the loan of', 'used' => 'used', 'issue' => 'was issued', 'over' => 'handed in', 'loot' => 'brought home'];
const MCC_ARMOURY_KIT = ['war' => 'for the war', 'op' => 'for the operation'];      // why something can be out for as long as it takes
const MCC_ARMOURY_KIT_DAYS = 21;           // and the longest that can be
const MCC_ARMOURY_HOLD = 12 * 3600;        // how long something is kept for whoever was waiting for it
const MCC_ARMOURY_WANTS = 3;               // things one person can wait for

function armoury_room(int $level): int
{
    return MCC_ARMOURY_ROOM * $level;
}

function armoury_hours(int $level): int
{
    return MCC_ARMOURY_HOURS[$level] ?? 0;
}

/** Doses each member may take from the armoury in a day, by the level of the infirmary. */
function armoury_doses(int $infirmary): int
{
    return intdiv($infirmary + 1, 2);
}

/** What an item does as [what, how much, in percent?], or null if it does anything but heal. */
function armoury_medicine(array $item): ?array
{
    $out = [];
    foreach ([1, 2, 3] as $n) {
        if (!$item["effect{$n}_on"]) {
            continue;
        }
        $e = unserialize((string)$item["effect{$n}"], ['allowed_classes' => false]);
        $what = is_array($e) ? (string)($e['stat'] ?? '') : '';
        if (($what !== 'hp' || ($e['dir'] ?? '') !== 'pos') && ($what !== 'hospital' || ($e['dir'] ?? '') !== 'neg')) {
            return null;
        }
        $out[] = [$what, abs((float)$e['inc_amount']), ($e['inc_type'] ?? '') === 'percent'];
    }
    return $out ?: null;
}

/** 'weapon', 'armour' or 'medical', or '' for something the armoury has no use for. */
function armoury_kind(array $item): string
{
    return (int)$item['weapon'] > 0 ? 'weapon' : ((int)$item['armor'] > 0 ? 'armour' : (armoury_medicine($item) !== null ? 'medical' : ''));
}

/** SQL: what the pages and rules here need to know about an item. */
const MCC_ARMOURY_ITEM = '`i`.`itmid`, `i`.`itmname`, `i`.`itmsellprice`, `i`.`weapon`, `i`.`armor`, `i`.`effect1`, `i`.`effect1_on`, `i`.`effect2`, `i`.`effect2_on`, `i`.`effect3`, `i`.`effect3_on`';

/** Everything on the books: item => its row, with 'kind', 'qty', 'lent' and 'free'. */
function armoury_stock(int $gang): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT ' . MCC_ARMOURY_ITEM . ', `s`.`qty`, (SELECT COUNT(*) FROM `v4_gang_loans` AS `l` WHERE `l`.`gang` = ? AND `l`.`back` = 0 AND `l`.`item` = `i`.`itmid`) AS `lent`
                       FROM (SELECT `item`, SUM(`qty`) AS `qty` FROM `v4_gang_stock` WHERE `gang` = ? AND `qty` > 0 GROUP BY `item`) AS `s` INNER JOIN `items` AS `i` ON `i`.`itmid` = `s`.`item` ORDER BY `i`.`weapon` DESC, `i`.`armor` DESC, `i`.`itmsellprice` DESC, `i`.`itmid`', [$gang, $gang]) as $r) {
        $out[(int)$r['itmid']] = $r + ['kind' => armoury_kind($r), 'free' => (int)$r['qty'] - (int)$r['lent']];
    }
    return $out;
}

/** How many things it holds, lent ones included. */
function armoury_count(int $gang): int
{
    global $db;
    return (int)$db->value('SELECT COALESCE(SUM(`qty`), 0) FROM `v4_gang_stock` WHERE `gang` = ?', [$gang], 0);
}

/** The loans that are out, soonest due first. */
function armoury_loans(int $gang): array
{
    global $db;
    return $db->all('SELECT `l`.*, `u`.`username`, `i`.`itmname`, `k`.`why` FROM `v4_gang_loans` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` INNER JOIN `items` AS `i` ON `i`.`itmid` = `l`.`item` LEFT JOIN `v4_gang_kit` AS `k` ON `k`.`loan` = `l`.`id` WHERE `l`.`gang` = ? AND `l`.`back` = 0 ORDER BY `l`.`until`', [$gang]);
}

/** Who took what: the latest entries in the book. */
function armoury_book(int $gang, int $limit = 25): array
{
    global $db;
    return $db->all('SELECT `m`.*, `u`.`username`, `o`.`username` AS `other_name`, `i`.`itmname` FROM `v4_gang_moves` AS `m` LEFT JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` LEFT JOIN `users` AS `o` ON `o`.`userid` = `m`.`other` LEFT JOIN `items` AS `i` ON `i`.`itmid` = `m`.`item`
                     WHERE `m`.`gang` = ? ORDER BY `m`.`id` DESC LIMIT ' . max(1, min(100, $limit)), [$gang]);
}

function armoury_write(int $gang, int $userid, string $what, int $item, int $qty = 1, int $other = 0): void
{
    global $db;
    $db->insert('v4_gang_moves', ['gang' => $gang, 'at' => time(), 'userid' => $userid, 'other' => $other, 'item' => $item, 'qty' => $qty, 'what' => $what]);
}

/**
 * Close every loan that is no longer good: out of time, or its borrower has left, joined somebody else or is no more.
 * Call with the gang locked. Everything below does so first, so what is free is always what is really free.
 */
function armoury_sweep(int $gang): void
{
    global $db;
    foreach ($db->all('SELECT `l`.`id`, `l`.`userid`, `l`.`item`, `l`.`until`, `u`.`gang` FROM `v4_gang_loans` AS `l` LEFT JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid`
                       WHERE `l`.`gang` = ? AND `l`.`back` = 0 AND (`l`.`until` <= ? OR `u`.`gang` IS NULL OR `u`.`gang` <> `l`.`gang`)', [$gang, time()]) as $l) {
        if ($db->exec('UPDATE `v4_gang_loans` SET `back` = ? WHERE `id` = ? AND `back` = 0', [time(), (int)$l['id']]) === 1) {
            armoury_write($gang, (int)$l['userid'], (int)($l['gang'] ?? 0) === $gang ? 'late' : 'gone', (int)$l['item']);
            armoury_next($gang, (int)$l['item']);
        }
    }
    foreach ($db->all('SELECT `item`, `userid` FROM `v4_gang_wants` WHERE `gang` = ? AND `held` > 0 AND `held` < ?', [$gang, time()]) as $w) {
        $db->exec('DELETE FROM `v4_gang_wants` WHERE `gang` = ? AND `item` = ? AND `userid` = ?', [$gang, (int)$w['item'], (int)$w['userid']]);
        armoury_next($gang, (int)$w['item']);                  // they never came for it: the next one's turn
    }
}

/** An order about the armoury: gang_act(), with loans that are no longer good closed first, and the item's row, the stock and the level of the room ready. */
function armoury_act(int $gang, int $by, string $need, int $item, callable $do, array $users = []): array
{
    return gang_act($gang, $by, $need, function (array $g, array $people) use ($gang, $item, $do) {
        global $db;
        armoury_sweep($gang);
        $i = $db->row('SELECT ' . MCC_ARMOURY_ITEM . ' FROM `items` AS `i` WHERE `i`.`itmid` = ?', [$item]) ?? gang_refuse('There is no such thing.');
        return $do($i + ['kind' => armoury_kind($i), 'name' => e(gang_plain($i['itmname']))], hq_rooms($gang), $people, $g);
    }, $users);
}

/** How many of an item are on the shelf: on the books and not lent. Call with the gang locked and swept. */
function armoury_free(int $gang, int $item): int
{
    global $db;
    return (int)$db->value('SELECT COALESCE(SUM(`qty`), 0) FROM `v4_gang_stock` WHERE `gang` = ? AND `item` = ?', [$gang, $item], 0)
        - (int)$db->value('SELECT COUNT(*) FROM `v4_gang_loans` WHERE `gang` = ? AND `item` = ? AND `back` = 0', [$gang, $item], 0);
}

/** Something is on the shelf again: keep it for whoever has waited longest, and tell them. Call with the gang locked. */
function armoury_next(int $gang, int $item): void
{
    global $db;
    if (armoury_free($gang, $item) - armoury_held($gang, $item) < 1) {
        return;
    }
    $w = $db->row('SELECT `w`.`userid`, `i`.`itmname` FROM `v4_gang_wants` AS `w` INNER JOIN `users` AS `u` ON `u`.`userid` = `w`.`userid` AND `u`.`gang` = `w`.`gang` INNER JOIN `items` AS `i` ON `i`.`itmid` = `w`.`item` WHERE `w`.`gang` = ? AND `w`.`item` = ? AND `w`.`held` = 0 ORDER BY `w`.`at`, `w`.`userid` LIMIT 1', [$gang, $item]);
    if ($w !== null) {
        $until = time() + MCC_ARMOURY_HOLD;
        $db->exec('UPDATE `v4_gang_wants` SET `held` = ? WHERE `gang` = ? AND `item` = ? AND `userid` = ?', [$until, $gang, $item, (int)$w['userid']]);
        event_add((int)$w['userid'], 'The armoury has ' . e(gang_plain($w['itmname'])) . ' back, and keeps it for you until ' . date('H:i', $until) . ". <a href='yourgang.php?action=armoury'>Go and get it</a>.");
    }
}

/** How many on the shelf are being kept for somebody; $not is not counted, being the one who has come for it. */
function armoury_held(int $gang, int $item, int $not = 0): int
{
    global $db;
    return (int)$db->value('SELECT COUNT(*) FROM `v4_gang_wants` WHERE `gang` = ? AND `item` = ? AND `held` >= ? AND `userid` <> ?', [$gang, $item, time(), $not], 0);
}

/** Ask for something that is out. Whoever has it hears that somebody is waiting. */
function armoury_want(int $gang, int $userid, int $item): array
{
    global $db;
    return armoury_act($gang, $userid, 'member', $item, function (array $i, array $rooms, array $people) use ($db, $gang, $userid, $item) {
        if (!in_array($i['kind'], ['weapon', 'armour'], true) || (int)$db->value('SELECT COALESCE(SUM(`qty`), 0) FROM `v4_gang_stock` WHERE `gang` = ? AND `item` = ?', [$gang, $item], 0) < 1) {
            gang_refuse('The armoury does not have one of those.');
        }
        if (armoury_free($gang, $item) - armoury_held($gang, $item, $userid) > 0) {
            gang_refuse('There is one on the shelf. Take it.');
        }
        if ($db->value('SELECT 1 FROM `v4_gang_wants` WHERE `gang` = ? AND `item` = ? AND `userid` = ?', [$gang, $item, $userid]) !== null) {
            gang_refuse('You have asked for that already.');
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_gang_wants` WHERE `gang` = ? AND `userid` = ?', [$gang, $userid], 0) >= MCC_ARMOURY_WANTS) {
            gang_refuse('You are waiting for ' . MCC_ARMOURY_WANTS . ' things already.');
        }
        $db->insert('v4_gang_wants', ['gang' => $gang, 'item' => $item, 'userid' => $userid, 'at' => time()]);
        // the one who has had it longest is asked; the rest are left in peace
        $has = (int)$db->value('SELECT `userid` FROM `v4_gang_loans` WHERE `gang` = ? AND `item` = ? AND `back` = 0 AND `userid` <> ? ORDER BY `taken` LIMIT 1', [$gang, $item, $userid], 0);
        if ($has > 0) {
            event_add($has, gang_player_link($userid, $people[$userid]['username']) . " would like {$i['name']} when you have done with it. <a href='yourgang.php?action=armoury'>Bring it back</a>.");
        }
        return ['name' => $i['name']];
    });
}

function armoury_unwant(int $gang, int $userid, int $item): array
{
    global $db;
    return armoury_act($gang, $userid, 'member', $item, function (array $i) use ($db, $gang, $userid, $item) {
        if ($db->exec('DELETE FROM `v4_gang_wants` WHERE `gang` = ? AND `item` = ? AND `userid` = ?', [$gang, $item, $userid]) !== 1) {
            gang_refuse('You had not asked for that.');
        }
        armoury_next($gang, $item);
        return ['name' => $i['name']];
    });
}

/** Issue something to a member for as long as a war, or the operation they are in, lasts. */
function armoury_issue(int $gang, int $by, int $to, int $item, string $why): array
{
    global $db;
    return armoury_act($gang, $by, 'armoury', $item, function (array $i, array $rooms, array $people) use ($db, $gang, $by, $to, $item, $why) {
        if ((int)($people[$to]['gang'] ?? 0) !== $gang) {
            gang_refuse('That player is not in your gang.');
        }
        if (!in_array($i['kind'], ['weapon', 'armour'], true)) {
            gang_refuse('Only weapons and armour can be issued.');
        }
        if (!isset(MCC_ARMOURY_KIT[$why])) {
            gang_refuse('Issue it for a war or for an operation.');
        }
        if ($why === 'war' && $db->value('SELECT 1 FROM `gangwars` WHERE `warDECLARER` = ? OR `warDECLARED` = ? LIMIT 1', [$gang, $gang]) === null) {
            gang_refuse('You are at war with nobody.');
        }
        if ($why === 'op' && $db->value('SELECT 1 FROM `v4_gang_op_crew` AS `c` INNER JOIN `v4_gang_ops` AS `o` ON `o`.`id` = `c`.`op` WHERE `c`.`userid` = ? AND `c`.`live` = 1 AND `o`.`gang` = ?', [$to, $gang]) === null) {
            gang_refuse('They are not in the crew.');
        }
        if ($db->value('SELECT 1 FROM `v4_gang_loans` WHERE `gang` = ? AND `userid` = ? AND `back` = 0 AND `kind` = ? LIMIT 1', [$gang, $to, $i['kind']]) !== null) {
            gang_refuse($i['kind'] === 'weapon' ? 'They have a weapon of yours already.' : 'They have armour of yours already.');
        }
        if (armoury_free($gang, $item) - armoury_held($gang, $item, $to) < 1) {
            gang_refuse('There is not one on the shelf.');
        }
        $loan = $db->insert('v4_gang_loans', ['gang' => $gang, 'item' => $item, 'userid' => $to, 'kind' => $i['kind'], 'taken' => time(), 'until' => time() + MCC_ARMOURY_KIT_DAYS * 86400]);
        $db->insert('v4_gang_kit', ['loan' => $loan, 'gang' => $gang, 'why' => $why, 'by' => $by]);
        $db->exec('DELETE FROM `v4_gang_wants` WHERE `gang` = ? AND `item` = ? AND `userid` = ?', [$gang, $item, $to]);
        armoury_write($gang, $to, 'issue', $item, 1, $by);
        if ($to !== $by) {
            event_add($to, "You have been issued {$i['name']} " . MCC_ARMOURY_KIT[$why] . '. It is in your hands in every fight until then.');
        }
        return ['name' => $i['name'], 'who' => $people[$to]['username']];
    }, [$to]);
}

/** What was issued for this is handed in: the operation is over, or the last war. Call with the gang locked. */
function armoury_kit_over(int $gang, string $why): void
{
    global $db;
    foreach ($db->all('SELECT `k`.`loan`, `l`.`item`, `l`.`userid`, `l`.`back` FROM `v4_gang_kit` AS `k` INNER JOIN `v4_gang_loans` AS `l` ON `l`.`id` = `k`.`loan` WHERE `k`.`gang` = ? AND `k`.`why` = ?', [$gang, $why]) as $k) {
        if ((int)$k['back'] === 0 && $db->exec('UPDATE `v4_gang_loans` SET `back` = ? WHERE `id` = ? AND `back` = 0', [time(), (int)$k['loan']]) === 1) {
            armoury_write($gang, (int)$k['userid'], 'over', (int)$k['item']);
            armoury_next($gang, (int)$k['item']);
        }
    }
    $db->exec('DELETE FROM `v4_gang_kit` WHERE `gang` = ? AND `why` = ?', [$gang, $why]);
}

function armoury_war_over(int $gang): void
{
    global $db;
    if ($db->value('SELECT 1 FROM `gangwars` WHERE `warDECLARER` = ? OR `warDECLARED` = ? LIMIT 1', [$gang, $gang]) === null) {
        armoury_kit_over($gang, 'war');
    }
}

/** Put something of yours in. It is the gang's from then on. */
function armoury_put(int $gang, int $userid, int $item, int $qty): array
{
    global $db;
    return armoury_act($gang, $userid, 'member', $item, function (array $i, array $rooms, array $people) use ($db, $gang, $userid, $item, $qty) {
        if ($rooms['armoury'] === 0) {
            gang_refuse('There is no armoury yet. Build one first.');
        }
        if ($i['kind'] === '') {
            gang_refuse('The armoury takes weapons, armour and medicine.');
        }
        $room = armoury_room($rooms['armoury']) - armoury_count($gang);
        if ($qty < 1 || $qty > $room) {
            gang_refuse($room > 0 ? "It has room for {$room} more." : 'It is full. A bigger one holds more.');
        }
        if (!item_take($userid, $item, $qty)) {
            gang_refuse('You do not have that many on you. Something you are wearing has to come off first.');
        }
        gang_log_once($gang, gang_player_link($userid, $people[$userid]['username']) . ' put ' . ($qty > 1 ? "{$qty} x " : '') . $i['name'] . ' in the armoury.');
        $db->run('INSERT INTO `v4_gang_stock` (`gang`, `item`, `giver`, `qty`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `qty` = `qty` + VALUES(`qty`)', [$gang, $item, $userid, $qty]);
        armoury_write($gang, $userid, 'in', $item, $qty);
        armoury_next($gang, $item);
        gang_deed($gang, $userid, 'armoury', $qty * (int)$i['itmsellprice']);
        return ['name' => $i['name'], 'qty' => $qty];
    });
}

/** Take one off the books, from $prefer's gifts if any are left, else the oldest. False if there is none. */
function armoury_strike(int $gang, int $item, int $prefer): bool
{
    global $db;
    $giver = $db->value('SELECT `giver` FROM `v4_gang_stock` WHERE `gang` = ? AND `item` = ? AND `qty` > 0 ORDER BY `giver` = ? DESC, `giver` LIMIT 1 FOR UPDATE', [$gang, $item, $prefer]);
    if ($giver === null || $db->exec('UPDATE `v4_gang_stock` SET `qty` = `qty` - 1 WHERE `gang` = ? AND `item` = ? AND `giver` = ? AND `qty` > 0', [$gang, $item, (int)$giver]) !== 1) {
        return false;
    }
    $db->exec('DELETE FROM `v4_gang_stock` WHERE `gang` = ? AND `item` = ? AND `giver` = ? AND `qty` <= 0', [$gang, $item, (int)$giver]);
    return true;
}

/** Put things in a player's inventory: on the stack they have, or as a new one. */
function armoury_hand(int $userid, int $item, int $qty): void
{
    global $db;
    if ($db->exec('UPDATE `inventory` SET `inv_qty` = `inv_qty` + ? WHERE `inv_userid` = ? AND `inv_itemid` = ? LIMIT 1', [$qty, $userid, $item]) !== 1) {
        $db->insert('inventory', ['inv_userid' => $userid, 'inv_itemid' => $item, 'inv_qty' => $qty]);
    }
}

/** Borrow a weapon or a piece of armour, one of each at a time. */
function armoury_borrow(int $gang, int $userid, int $item, int $hours): array
{
    global $db;
    return armoury_act($gang, $userid, 'member', $item, function (array $i, array $rooms) use ($db, $gang, $userid, $item, $hours) {
        if (!in_array($i['kind'], ['weapon', 'armour'], true)) {
            gang_refuse('That is not for borrowing.');
        }
        $most = armoury_hours($rooms['armoury']);
        if ($hours < 1 || $hours > $most) {
            gang_refuse("A loan is for 1 to {$most} hours.");
        }
        if ($db->value('SELECT 1 FROM `v4_gang_loans` WHERE `gang` = ? AND `userid` = ? AND `back` = 0 AND `kind` = ? LIMIT 1', [$gang, $userid, $i['kind']]) !== null) {
            gang_refuse($i['kind'] === 'weapon' ? 'You have a weapon of theirs already. Bring it back first.' : 'You have armour of theirs already. Bring it back first.');
        }
        if (debt_late($gang, $userid)) {
            gang_refuse('You are late with money you owe the gang. Settle that first.');
        }
        if (armoury_free($gang, $item) - armoury_held($gang, $item, $userid) < 1) {
            gang_refuse(armoury_free($gang, $item) < 1 ? 'There is not one on the shelf.' : 'It is being kept for somebody who asked for it.');
        }
        $db->exec('DELETE FROM `v4_gang_wants` WHERE `gang` = ? AND `item` = ? AND `userid` = ?', [$gang, $item, $userid]);
        $until = time() + $hours * 3600;
        $db->insert('v4_gang_loans', ['gang' => $gang, 'item' => $item, 'userid' => $userid, 'kind' => $i['kind'], 'taken' => time(), 'until' => $until]);
        armoury_write($gang, $userid, 'loan', $item);
        return ['name' => $i['name'], 'kind' => $i['kind'], 'until' => $until];
    });
}

/** End a loan: by the borrower, or by whoever runs the armoury. */
function armoury_return(int $gang, int $by, int $loan): array
{
    global $db;
    $l = $db->row('SELECT `userid`, `item` FROM `v4_gang_loans` WHERE `id` = ? AND `gang` = ?', [$loan, $gang]);
    $who = (int)($l['userid'] ?? 0);
    return armoury_act($gang, $by, $who === $by ? 'member' : 'armoury', (int)($l['item'] ?? 0), function (array $i) use ($db, $gang, $by, $loan, $who) {
        if ($db->exec('UPDATE `v4_gang_loans` SET `back` = ? WHERE `id` = ? AND `gang` = ? AND `back` = 0', [time(), $loan, $gang]) !== 1) {
            gang_refuse('That is back on the shelf already.');
        }
        $db->exec('DELETE FROM `v4_gang_kit` WHERE `loan` = ?', [$loan]);
        armoury_write($gang, $who, $who === $by ? 'back' : 'called', (int)$i['itmid'], 1, $who === $by ? 0 : $by);
        armoury_next($gang, (int)$i['itmid']);
        if ($who !== $by) {
            event_add($who, "The armoury wanted its {$i['name']} back. You no longer have it.");
        }
        return ['name' => $i['name']];
    }, $who > 0 ? [$who] : []);
}

/** Take a dose of something the armoury has, on the spot. It is used up, and never passes through anybody's pockets. */
function armoury_dose(int $gang, int $userid, int $item): array
{
    global $db;
    return armoury_act($gang, $userid, 'member', $item, function (array $i, array $rooms) use ($db, $gang, $userid, $item) {
        $does = $i['kind'] === 'medical' ? armoury_medicine($i) : null;
        if ($does === null) {
            gang_refuse('That is not medicine.');
        }
        $most = armoury_doses($rooms['infirmary']);
        if ($most === 0) {
            gang_refuse('There is nobody to give it. Build an infirmary first.');
        }
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_gang_moves` WHERE `userid` = ? AND `what` = 'used' AND `at` >= ?", [$userid, (int)strtotime('today')], 0) >= $most) {
            gang_refuse('You have had what the doctor allows for today.');
        }
        $u = $db->row('SELECT `hp`, `maxhp`, `hospital` FROM `users` WHERE `userid` = ?', [$userid]);
        $needs = array_filter($does, fn (array $d): bool => $d[0] === 'hp' ? (int)$u['hp'] < (int)$u['maxhp'] : (int)$u['hospital'] > 0);
        if (!$needs) {
            gang_refuse('It would do you no good right now.');
        }
        if (!armoury_strike($gang, $item, $userid)) {
            gang_refuse('There is none left.');
        }
        $did = [];
        foreach ($needs as [$what, $n, $percent]) {
            $n = (int)round($percent ? ($what === 'hp' ? (int)$u['maxhp'] : (int)$u['hospital']) / 100 * $n : $n);
            $n = min($n, $what === 'hp' ? (int)$u['maxhp'] - (int)$u['hp'] : (int)$u['hospital']);
            $db->exec($what === 'hp' ? 'UPDATE `users` SET `hp` = `hp` + ? WHERE `userid` = ?' : 'UPDATE `users` SET `hospital` = `hospital` - ? WHERE `userid` = ?', [$n, $userid]);
            $did[$what] = $what === 'hp' ? $n : -$n;
        }
        armoury_write($gang, $userid, 'used', $item);
        return ['name' => $i['name'], 'did' => $did];
    });
}

/** Give something to a member for good. */
function armoury_give(int $gang, int $by, int $to, int $item): array
{
    global $db;
    return armoury_act($gang, $by, 'armoury', $item, function (array $i, array $rooms, array $people) use ($gang, $by, $to, $item) {
        if ((int)($people[$to]['gang'] ?? 0) !== $gang) {
            gang_refuse('That player is not in your gang.');
        }
        if (armoury_free($gang, $item) < 1 || !armoury_strike($gang, $item, $to)) {
            gang_refuse('There is not one on the shelf. What is lent has to come back first.');
        }
        gang_log_once($gang, gang_player_link($by, $people[$by]['username']) . " gave {$i['name']} from the armoury to " . gang_player_link($to, $people[$to]['username']) . ', for good.');
        armoury_hand($to, $item, 1);
        armoury_write($gang, $to, 'out', $item, 1, $by);
        if ($to !== $by) {
            event_add($to, "Your gang gave you {$i['name']} from the armoury. It is yours to keep.");
        }
        return ['name' => $i['name'], 'who' => $people[$to]['username']];
    }, [$to]);
}

/** The gang is closing: everything goes back to whoever put it in, or to the president if they are no more. */
function armoury_empty(array $g): void
{
    global $db;
    $gang = (int)$g['gangID'];
    foreach ($db->all('SELECT `s`.`item`, `s`.`qty`, `u`.`userid`, `i`.`itmname` FROM `v4_gang_stock` AS `s` INNER JOIN `items` AS `i` ON `i`.`itmid` = `s`.`item` LEFT JOIN `users` AS `u` ON `u`.`userid` = `s`.`giver` WHERE `s`.`gang` = ? AND `s`.`qty` > 0', [$gang]) as $s) {
        $to = (int)($s['userid'] ?? $g['gangPRESIDENT']);
        armoury_hand($to, (int)$s['item'], (int)$s['qty']);
        event_add($to, "{$g['gangNAME']} is no more. " . ((int)$s['qty'] > 1 ? "{$s['qty']} x " : '') . e(gang_plain($s['itmname'])) . ' came back to you from its armoury.');
    }
    $db->exec('DELETE FROM `v4_gang_stock` WHERE `gang` = ?', [$gang]);
    $db->exec('UPDATE `v4_gang_loans` SET `back` = ? WHERE `gang` = ? AND `back` = 0', [time(), $gang]);
}

/**
 * What the gang has lent these players, put in their hands. $rows are player rows by number, with equip_primary, equip_secondary
 * and equip_armor; they are only changed here, never in the database. A borrowed weapon is the main one, and
 * the player's own moves to the other hand if that is empty; borrowed armour goes on in place of theirs.
 */
function armoury_arm(array $rows): array
{
    global $db;
    if (!$rows) {
        return $rows;
    }
    foreach ($db->all('SELECT `l`.`userid`, `l`.`item`, `l`.`kind` FROM `v4_gang_loans` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` AND `u`.`gang` = `l`.`gang` WHERE `l`.`userid` IN (' . implode(', ', array_fill(0, count($rows), '?')) . ') AND `l`.`back` = 0 AND `l`.`until` > ?',
        [...array_map('intval', array_keys($rows)), time()]) as $l) {
        $r = &$rows[(int)$l['userid']];
        if ($l['kind'] === 'armour') {
            $r['equip_armor'] = (int)$l['item'];
        } else {
            $r['equip_secondary'] = (int)$r['equip_secondary'] > 0 ? $r['equip_secondary'] : $r['equip_primary'];
            $r['equip_primary'] = (int)$l['item'];
        }
        unset($r);
    }
    return $rows;
}
