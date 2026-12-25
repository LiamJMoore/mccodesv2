<?php
declare(strict_types=1);

/**
 * LMCodes: residents in hospital who would rather not be. Now and then one with a while to go sends out for medicine: a player's
 * from the market, on the terms of any other goods (resident_buys, so inside resident_cap() for that player), or else some
 * from a shop in their city, if it is cheap for them. What it takes off their stay is what it would take off a player's.
 */
const MCC_RESIDENT_WARD = 20;              // minutes left that are worth paying to be rid of
const MCC_RESIDENT_WARD_ODDS = 4;          // one turn in so many
const MCC_RESIDENT_WARD_DOSES = 3;         // the most they take at once
const MCC_RESIDENT_WARD_PART = 10;         // one part in this many of what is in their pocket, at most, for a shop's

/** Minutes off their stay. */
function resident_heals(int $id, float $off): void
{
    global $db;
    $off = max(0, (int)$off);
    $db->exec('UPDATE `users` SET `hospital` = IF(`hospital` > ?, `hospital` - ?, 0) WHERE `userid` = ?', [$off, $off, $id]);
}

/** Get some medicine and take it. $u: their row in `users`, in bed. False if there was none they would buy. */
function resident_ward(array $u, array $marks): bool
{
    global $db;
    [$id, $left] = [(int)$u['userid'], (int)$u['hospital']];
    foreach ($db->all("SELECT `i`.*, `m`.`imID`, `m`.`imITEM`, `m`.`imPRICE`, `m`.`imQTY`, `m`.`imADDER`, `s`.`level` FROM `itemmarket` AS `m` INNER JOIN `items` AS `i` ON `i`.`itmid` = `m`.`imITEM` INNER JOIN `v4_resident_prices` AS `p` ON `p`.`item` = `m`.`imITEM` AND `m`.`imPRICE` <= `p`.`bid`
        INNER JOIN `users` AS `s` ON `s`.`userid` = `m`.`imADDER` AND `s`.`user_level` <> 0 WHERE `m`.`imCURRENCY` = 'money' AND `m`.`imID` <= ? AND `m`.`imPRICE` <= ?
        AND (`i`.`effect1` LIKE '%\"hospital\"%' OR `i`.`effect2` LIKE '%\"hospital\"%' OR `i`.`effect3` LIKE '%\"hospital\"%') ORDER BY `m`.`imID` LIMIT 4", [(int)($marks['seen'][0] ?? 0), (int)$u['money']]) as $r) {
        $off = (float)held_cures($r, $left);
        $had = (int)$db->value('SELECT SUM(`inv_qty`) FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = ?', [$id, (int)$r['imITEM']], 0);
        if ($off < 1 || !resident_buys($u, ['imQTY' => min((int)$r['imQTY'], MCC_RESIDENT_WARD_DOSES, (int)ceil($left / $off))] + $r)) {
            continue;
        }
        $got = (int)$db->value('SELECT SUM(`inv_qty`) FROM `inventory` WHERE `inv_userid` = ? AND `inv_itemid` = ?', [$id, (int)$r['imITEM']], 0) - $had;
        if ($got > 0 && item_take($id, (int)$r['imITEM'], $got)) {
            for ($now = $left; $got > 0 && $now > 0; $got--) {
                $now -= (int)held_cures($r, $now);
            }
            resident_heals($id, $left - max(0, $now));
        }
        return true;
    }
    [$best, $price] = [0.0, 0];
    foreach (held_chemist((int)$u['location'], 12) as $i) {
        $off = min($left, (float)held_cures($i, $left));
        if ($off > $best && (int)$i['itmbuyprice'] * MCC_RESIDENT_WARD_PART <= (int)$u['money']) {
            [$best, $price] = [$off, (int)$i['itmbuyprice']];
        }
    }
    if ($best < 1 || !resident_pay($id, -$price, 'medicine')) {
        return false;
    }
    resident_heals($id, $best);
    return true;
}
