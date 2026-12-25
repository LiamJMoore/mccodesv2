<?php
declare(strict_types=1);

/**
 * LMCodes: what goes on between residents for longer than a day. Two who keep fighting come to have a feud, until one of them
 * has clearly won it; and now and then an old hand hangs up their coat for good. Their story book (resident_news) hears of it.
 */
const MCC_TIES_FEUDS = 12;                 // feuds going on at once for each thousand of them: a feud is news because there are few
const MCC_TIES_FROM = [8, 3];              // it is one after so many fights, when each has won so many
const MCC_TIES_LEAD = 6;                   // won by being this far ahead
const MCC_TIES_COLD = [14 * 86400, 30 * 86400];      // forgotten when they have not fought for this long; a feud takes longer
const MCC_RETIRE_LEVEL = [90, 30];         // retires from this level, when they have been here so many days...
const MCC_RETIRE_DAYS = 120;               // ...or after this many, at any level
const MCC_RETIRE_EVERY = 28800;            // seconds between one and the next, for each two and a half thousand of them

/** How many feuds there is room for: more in a bigger city. */
function resident_feuds_most(): int
{
    global $db;
    return MCC_TIES_FEUDS * max(1, (int)round((int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1') / 1000));
}

/** Two residents have had a fight that somebody won. Inside the fight's transaction, which holds both their rows. */
function resident_ties_fought(int $won, int $lost, string $loser, int $city): void
{
    global $db;
    [$a, $b] = [min($won, $lost), max($won, $lost)];
    $by = $won === $a ? 1 : -1;
    great_fought($won, $lost);                                           // house against house (engine/mods/ResidentHouses.php)
    // `run` is set first, from what it was
    $db->run('INSERT INTO `v4_resident_ties` (`a`, `b`, `won_a`, `won_b`, `run`, `at`) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `run` = IF(`run` * VALUES(`run`) > 0, `run` + VALUES(`run`), VALUES(`run`)),
        `won_a` = `won_a` + VALUES(`won_a`), `won_b` = `won_b` + VALUES(`won_b`), `at` = VALUES(`at`)', [$a, $b, $by === 1 ? 1 : 0, $by === 1 ? 0 : 1, $by, time()]);
    $db->exec('UPDATE `v4_residents` SET `rival` = IF(`userid` = ?, ?, ?) WHERE `userid` IN (?, ?) AND `rival` = 0', [$a, $b, $a, $a, $b]);      // nobody to dislike? this one will do
    $t = $db->row('SELECT `kind`, `won_a`, `won_b`, `run` FROM `v4_resident_ties` WHERE `a` = ? AND `b` = ?', [$a, $b]);
    [$for, $against] = $by === 1 ? [(int)$t['won_a'], (int)$t['won_b']] : [(int)$t['won_b'], (int)$t['won_a']];
    if ($t['kind'] === 'feud') {
        if ($for - $against >= MCC_TIES_LEAD) {
            $db->exec('DELETE FROM `v4_resident_ties` WHERE `a` = ? AND `b` = ?', [$a, $b]);
            $db->exec('UPDATE `v4_residents` SET `rival` = 0 WHERE `userid` IN (?, ?) AND `rival` IN (?, ?)', [$a, $b, $a, $b]);
            resident_news('feud', $won, "has settled things with {$loser}, by {$for} fights to {$against}", $city, 3, $lost);
        } elseif ((int)$t['run'] === 3 * $by) {
            resident_news('feud', $won, "has beaten {$loser} for the third time running. It stands at {$for} to {$against}", $city, 2, $lost);
        }
        return;
    }
    [$fights, $each] = MCC_TIES_FROM;
    if ($for + $against >= $fights && min($for, $against) >= $each && abs($for - $against) < MCC_TIES_LEAD && (int)$db->value("SELECT COUNT(*) FROM `v4_resident_ties` WHERE `kind` = 'feud'") < resident_feuds_most()) {
        $db->exec("UPDATE `v4_resident_ties` SET `kind` = 'feud' WHERE `a` = ? AND `b` = ?", [$a, $b]);
        $db->exec('UPDATE `v4_residents` SET `rival` = IF(`userid` = ?, ?, ?) WHERE `userid` IN (?, ?)', [$a, $b, $a, $a, $b]);
        resident_news('feud', $won, "and {$loser} have a feud on. " . ($for + $against) . " fights so far, and it stands at {$for} to {$against}", $city, 2, $lost);
    }
}

/** Forget those who have left each other alone. */
function resident_ties_cool(): void
{
    global $db;
    $now = time();
    $db->exec("DELETE FROM `v4_resident_ties` WHERE `kind` = '' AND `at` < ? LIMIT 20000", [$now - MCC_TIES_COLD[0]]);
    $db->exec("DELETE FROM `v4_resident_ties` WHERE `kind` = 'feud' AND `at` < ?", [$now - MCC_TIES_COLD[1]]);
}

/** Whoever leaves is nobody's rival any more. The rows are looked up first, so that only theirs are held. */
function resident_ties_gone(int $id): void
{
    global $db;
    $db->exec('DELETE FROM `v4_resident_ties` WHERE `a` = ?', [$id]);
    $db->exec('DELETE FROM `v4_resident_ties` WHERE `b` = ?', [$id]);
    $them = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `rival` = ? ORDER BY `userid`', [$id]), 'userid'));
    if ($them) {
        $db->exec('UPDATE `v4_residents` SET `rival` = 0 WHERE `userid` IN (' . implode(', ', array_fill(0, count($them), '?')) . ') AND `rival` = ?', [...$them, $id]);
    }
}

/** Nobody has any business with `r`: what is left to say no to somebody hanging up their coat. */
function resident_retire_sql(): string
{
    return "`u`.`hospital` = 0 AND `u`.`jail` = 0 AND " . MCC_RESIDENT_FREE_SQL . "
        AND NOT EXISTS (SELECT 1 FROM `v3_bounties` AS `y` WHERE `y`.`status` = 'open' AND (`y`.`target` = `r`.`userid` OR `y`.`placer` = `r`.`userid`)) AND NOT EXISTS (SELECT 1 FROM `v4_resident_ties` AS `t` WHERE `t`.`kind` = 'feud' AND (`t`.`a` = `r`.`userid` OR `t`.`b` = `r`.`userid`))";
}

/** Whether this one could go today, if what they run went to somebody else first (life_retire()). */
function resident_may_retire(int $id): bool
{
    global $db;
    return $db->value('SELECT 1 FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` = ? AND `r`.`state` = 1 AND ' . resident_retire_sql(), [$id]) !== null;
}

/**
 * One old hand leaves for good, if there is one nobody has any business with: `state` 2, which resident_arrive() never brings back. Somebody new takes
 * the room, at a level the city is short of. Those players know least go first, and nobody who runs a gang. $id: this one and no other, whatever their age. Returns who, or 0.
 */
function resident_retire(int $id = 0): int
{
    global $db;
    [$level, $days] = MCC_RETIRE_LEVEL;
    $now = time();
    $r = $db->row('SELECT `r`.`userid`, `r`.`came`, `u`.`level` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND ' . ($id > 0 ? '`r`.`userid` = ?' : '((`u`.`level` >= ? AND `r`.`came` < ?) OR `r`.`came` < ?)') . ' AND ' . resident_retire_sql() . "
        AND NOT EXISTS (SELECT 1 FROM `gangs` AS `g` WHERE `g`.`gangPRESIDENT` = `r`.`userid`)
        AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `f` INNER JOIN `v4_firm_staff` AS `s` ON `s`.`firm` = `f`.`id` INNER JOIN `users` AS `w` ON `w`.`userid` = `s`.`userid` AND `w`.`user_level` <> 0 WHERE `f`.`owner` = `r`.`userid`)
        ORDER BY (SELECT COUNT(*) FROM `v4_resident_bonds` AS `b` WHERE `b`.`resident` = `r`.`userid`), `u`.`level` DESC, `r`.`came` LIMIT 1", $id > 0 ? [$id] : [$level, $now - $days * 86400, $now - MCC_RETIRE_DAYS * 86400]);
    if ($r === null) {
        return 0;
    }
    $id = (int)$r['userid'];
    $been = intdiv($now - (int)$r['came'], 86400);
    return $db->transaction(function () use ($db, $id, $r, $been): int {
        $GLOBALS['mcc_life_retiring'] = $id;                             // their picture stays on the family's wall (life_gone())
        try {
            resident_depart($id);
        } finally {
            unset($GLOBALS['mcc_life_retiring']);
        }
        $db->exec('UPDATE `v4_residents` SET `state` = 2 WHERE `userid` = ? AND `state` = 0', [$id]);
        resident_news('gone', $id, "has hung up their coat at level {$r['level']}, " . number_format($been) . ' days after getting off the train, and will not be back', 0, (int)$r['level'] >= 75 ? 3 : 2);
        return $id;
    });
}

resident_on_depart('resident_ties_gone');
resident_house_step('ties', 86400, function (array &$m): void {
    resident_ties_cool();
});
resident_house_step('retire', 1440, function (array &$m): void {
    global $db;
    // more of them in a bigger city, or it would only ever grow old. Not as many as there are thousands: those who have gone keep their page for good
    $here = (int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1');
    if (time() - (int)($m['retired'] ?? 0) >= intdiv(MCC_RETIRE_EVERY * 2500, max(2500, $here))) {
        $m['retired'] = time();
        resident_retire();
    }
});
