<?php
declare(strict_types=1);

/**
 * LMCodes: Blackfin Rock, the house of Old Man Harrow. A mountain on an island of its own, hollowed out, with sharks round it and a machine gun wherever a machine gun will go. There is one of it, and it
 * is not for sale: an administrator is given the keys (estate.php), one of them at a time, and nobody else is told that it can be had.
 *
 * WHAT IT DOES. Whoever lives there cannot be touched. rock_safe() is asked wherever somebody chooses another player to do something to, before anything is paid or drawn; rock_no() is what they are
 * told. What the owner starts themselves they still answer for: a fight they pick can be lost, and a crime can end in a cell. And no plot against Old Man Harrow comes to anything while somebody is out
 * there (harrow_plot_end()): the vault is under the mountain.
 *
 * WHAT IT IS WORTH. The price is MCC_ROCK_PRICE, for showing. Nobody pays it and nobody is paid it: the house cannot be bought, sold, let or mortgaged, and it never becomes a deed, so that no money comes of it.
 * Leaving gives the keys back.
 *
 * It says nothing of who Old Man Harrow is. A profile shows the house, as it shows any other, and that is all.
 */
const MCC_ROCK_WILL = 12000;
const MCC_ROCK_PRICE = 100000000000;
const MCC_ROCK_NAME = 'Blackfin Rock';

/** Whoever has the keys and lives there, or 0. One query, and one more only when somebody has them. */
function rock_holder(): int
{
    global $db;
    $id = harrow()['rock'] ?? 0;
    return $id > 0 && (int)$db->value('SELECT `maxwill` FROM `users` WHERE `userid` = ?', [$id], 0) === MCC_ROCK_WILL ? $id : 0;
}

/** Whether nobody can lay a hand on them. */
function rock_safe(int $userid): bool
{
    return $userid > 0 && $userid === (harrow()['rock'] ?? 0) && $userid === rock_holder();
}

/** What somebody is told who tries, always the same for the same two on the same day. Plain text. */
function rock_no(int $by = 0): string
{
    $all = ['They live on Blackfin Rock. The last boat that went out there came back as planks.', 'There is a mile of water, then sharks, then machine guns, then a mountain. You go home.',
        'Nobody can touch them on Blackfin Rock. The searchlight finds you before you have your shoes off.'];
    return $all[crc32($by . '/' . intdiv(time(), 86400)) % count($all)];
}

/** Hand over the keys. Null when done, or why not. The house they leave is theirs still, among their deeds. */
function rock_take(int $userid): ?string
{
    global $db;
    $why = 'Try again in a moment.';
    $db->attempt(function () use ($db, $userid, &$why): bool {
        players_lock($userid);
        $u = $db->row('SELECT `maxwill`, `username`, `location` FROM `users` WHERE `userid` = ?', [$userid]);
        $has = (int)$db->value('SELECT `rock` FROM `v4_harrow` WHERE `id` = 1 FOR UPDATE', [], 0);
        $live = (int)$u['maxwill'];
        $why = match (true) {
            $live === MCC_ROCK_WILL => 'You live there already.',
            $has > 0 && $has !== $userid && check_access('administrator', $has) && $db->value('SELECT 1 FROM `users` WHERE `userid` = ? AND `maxwill` = ?', [$has, MCC_ROCK_WILL]) !== null => 'Somebody else has the keys.',
            default => deed_not_own($userid),
        };
        if ($why !== null) {
            return false;
        }
        $db->exec('INSERT INTO `houses` (`hNAME`, `hPRICE`, `hWILL`) SELECT ?, ?, ? FROM (SELECT 1 AS `one`) AS `x` WHERE NOT EXISTS (SELECT 1 FROM (SELECT `hWILL` FROM `houses`) AS `h` WHERE `h`.`hWILL` = ?)', [MCC_ROCK_NAME, MCC_ROCK_PRICE, MCC_ROCK_WILL, MCC_ROCK_WILL]);
        if ($live > 100) {
            $kept = deed_add($userid, $live);
            if ($kept === 0) {
                $why = 'You own ' . MCC_DEEDS_MAX . ' houses beside this one. Sell one first.';
                return false;
            }
            $db->exec('UPDATE `v4_mortgages` SET `deed` = ? WHERE `userid` = ? AND `deed` = 0', [$kept, $userid]);
        }
        $db->exec('UPDATE `users` SET `maxwill` = ?, `will` = 0 WHERE `userid` = ?', [MCC_ROCK_WILL, $userid]);
        $db->exec('UPDATE `v4_harrow` SET `rock` = ? WHERE `id` = 1', [$userid]);
        marriage_house_sync($userid);
        power_note('city', 'mansion', "There are lights on Blackfin Rock. {$u['username']} has moved in, and the sharks have been told", ['weight' => 3, 'city' => (int)$u['location'], 'who' => $userid]);
        staff_log("Blackfin Rock: took the keys [{$userid}]");
        return true;
    });
    harrow(true);
    return $why;
}

/** Give the keys back, and go back to the room they began in. Their other houses are theirs to move into. */
function rock_leave(int $userid): ?string
{
    global $db;
    $why = null;
    $db->attempt(function () use ($db, $userid, &$why): bool {
        players_lock($userid);
        if (($why = deed_not_own($userid)) !== null) {
            return false;
        }
        if ($db->exec('UPDATE `users` SET `maxwill` = 100, `will` = LEAST(`will`, 100) WHERE `userid` = ? AND `maxwill` = ?', [$userid, MCC_ROCK_WILL]) !== 1) {
            $why = 'You do not live there.';
            return false;
        }
        $db->exec('UPDATE `v4_harrow` SET `rock` = 0 WHERE `id` = 1 AND `rock` = ?', [$userid]);
        marriage_house_sync($userid);
        return true;
    });
    harrow(true);
    return $why;
}

/** The card at the estate agent's, for whoever may have it, or ''. */
function rock_card(int $userid, string $token): string
{
    if (!check_access('administrator') || rock_safe($userid)) {
        return '';
    }
    $taken = rock_holder() > 0 && check_access('administrator', rock_holder());
    return "<section class='rock'>" . estate_picture(MCC_ROCK_NAME, 30, [], art_phase()) . "<div><small>Not in the window</small><h4>" . MCC_ROCK_NAME . '</h4><p class="rock-sum">' . money_formatter(MCC_ROCK_PRICE) . '</p>'
        . '<p>A mountain on an island of its own, with the inside taken out and a house put in. Sharks all the way round. Machine guns wherever a machine gun will go. One door, and it opens from the inside.</p>'
        . '<ul><li>Nobody can attack you, mug you, break in, blackmail you, put a price on you or take your blocks</li><li>No plot against Old Man Harrow comes to anything: the vault is under the mountain</li><li>Will bar ' . number_format(MCC_ROCK_WILL) . ', every room there is, and a cellar for the private mint</li></ul>'
        . ($taken ? '<p>Somebody else has the keys.</p>' : play_form('estate.php?rock', 'estate', "<button name='rock' value='take'>Take the keys</button>", [], '', $token) . '<p class="quiet">It was built for you, so there is nothing to pay. It cannot be sold. The house you have now stays yours, and what you start yourself can still go wrong.</p>') . '</div></section>';
}
