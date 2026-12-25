<?php
declare(strict_types=1);

/**
 * LMCodes: what residents left with the pawnbroker and never came back for (pawn.php). One thing every few hours goes straight into his window: guns and coats
 * mostly, and some cheap things. Nobody was lent anything on it, which is how it is told from a player's (`loan` is 0).
 *
 * It asks what a resident asks at the market (`ask`, ResidentTrade.php): above what a shop or a resident gives for the thing, so it can only
 * take money out of the game. When that price moves above the ticket's, the thing is withdrawn.
 */
const MCC_RESIDENT_PAWNS = ['gear' => 5, 'cheap' => 3];     // places in the window: weapons and coats, and other things...
const MCC_RESIDENT_PAWNS_CHEAP = 5000;                      // ...for this at the most
const MCC_RESIDENT_PAWNS_EVERY = 3 * 3600;
const MCC_RESIDENT_PAWNS_DAYS = 4;

/** Whether a row of v4_pawns was a resident's. */
function resident_pawned(array $p): bool
{
    return (int)$p['loan'] === 0;
}

/** Put one thing in the window, if there is a place for it. Returns the item, or 0. */
function resident_pawn_leave(): int
{
    global $db;
    $now = time();
    $db->exec('DELETE `p` FROM `v4_pawns` AS `p` LEFT JOIN `v4_resident_prices` AS `r` ON `r`.`item` = `p`.`item` WHERE `p`.`loan` = 0 AND (`p`.`due` <= ? OR `r`.`ask` IS NULL OR `r`.`ask` = 0 OR `r`.`ask` > `p`.`price`)', [$now - MCC_RESIDENT_PAWNS_DAYS * 86400]);
    $has = $db->row('SELECT COALESCE(SUM(`i`.`weapon` > 0 OR `i`.`armor` > 0), 0) AS `gear`, COUNT(*) AS `n` FROM `v4_pawns` AS `p` INNER JOIN `items` AS `i` ON `i`.`itmid` = `p`.`item` WHERE `p`.`loan` = 0');
    $room = array_filter(['gear' => MCC_RESIDENT_PAWNS['gear'] - (int)$has['gear'], 'cheap' => MCC_RESIDENT_PAWNS['cheap'] - ((int)$has['n'] - (int)$has['gear'])], fn (int $n): bool => $n > 0);
    arsort($room);
    foreach (array_keys($room) as $kind) {
        $of = $kind === 'gear' ? '(`i`.`weapon` > 0 OR `i`.`armor` > 0)' : '`i`.`weapon` = 0 AND `i`.`armor` = 0 AND `r`.`ask` <= ' . MCC_RESIDENT_PAWNS_CHEAP;
        $item = $db->row("SELECT `r`.`item`, `r`.`ask` FROM `v4_resident_prices` AS `r` INNER JOIN `items` AS `i` ON `i`.`itmid` = `r`.`item` WHERE `r`.`ask` > 0 AND {$of} AND NOT EXISTS (SELECT 1 FROM `v4_pawns` AS `p` WHERE `p`.`item` = `r`.`item`) ORDER BY RAND() LIMIT 1");
        $who = (int)$db->value('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY RAND() LIMIT 1', [], 0);
        if ($item !== null && $who > 0) {
            $db->insert('v4_pawns', ['userid' => $who, 'item' => (int)$item['item'], 'loan' => 0, 'price' => (int)$item['ask'], 'due' => $now]);
            return (int)$item['item'];
        }
    }
    return 0;
}

resident_house_step('pawns', MCC_RESIDENT_PAWNS_EVERY, function (array &$m): void {
    global $db;
    if ($db->value('SELECT 1 FROM `v4_resident_prices` LIMIT 1') === null) {      // a new game: nothing has a price yet, but soon will
        $m['step']['pawns'] = time() - MCC_RESIDENT_PAWNS_EVERY + 300;
        return;
    }
    resident_pawn_leave();
});
