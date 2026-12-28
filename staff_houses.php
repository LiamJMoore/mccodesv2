<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

global $db, $h;
require_once('sglobals.php');
staff_need('manage_houses');

/** The players who own a house with this will bar: those living in it on their own account, and those who own it while living at a spouse's. */
function house_owners(int $will): array
{
    global $db;
    return [
        array_column($db->all('SELECT u.`userid` FROM `users` AS u LEFT JOIN `v3_spouses` AS s ON s.`userid` = u.`userid` AND s.`own_will` IS NOT NULL WHERE u.`maxwill` = ? AND s.`userid` IS NULL ORDER BY u.`userid`', [$will]), 'userid'),
        array_column($db->all('SELECT `userid` FROM `v3_spouses` WHERE `own_will` = ? ORDER BY `userid`', [$will]), 'userid'),
    ];
}

staff_records('staff_houses.php', in_str('action', 20, '', $_GET), [
    'one' => 'house', 'title' => 'Houses', 'table' => 'houses', 'key' => 'hID', 'name' => 'hNAME', 'order' => '`hWILL`, `hID`',
    'add' => 'addhouse', 'edit' => 'edithouse', 'delete' => 'delhouse',
    'lede' => 'A house is known by its will bar, so no two can have the same one. 100 is the shed everybody starts in.',
    'fields' => [
        'hNAME' => ['Name', 'text'],
        'hPRICE' => ['Price', 'number', 0, 1000000000000, 'hint' => 'Whoever lives there can sell it back for this much, so raising it pays them.'],
        'hWILL' => ['Will bar', 'number', 100, 1000000000],
    ],
    'icon' => fn ($r) => ui_icon('home', 30),
    'heads' => ['Price', 'Will bar'],
    'cells' => fn ($r) => [money_formatter($r['hPRICE']), number_format($r['hWILL'])],
    'check' => function (array $new, ?array $old) use ($db): ?string {
        if ((int) ($old['hWILL'] ?? 0) === MCC_ROCK_WILL || (int) $new['hWILL'] === MCC_ROCK_WILL)
        {
            return 'That one is not ours to change.';                     // Blackfin Rock (engine/mods/Rock.php): it is known by its will bar, and so is who is safe there
        }
        if ($old !== null && $old['hWILL'] == 100 && $new['hWILL'] !== 100)
        {
            return 'The will bar of the first house stays at 100. Every new player starts there.';
        }
        return $db->value('SELECT `hID` FROM `houses` WHERE `hWILL` = ? AND `hID` <> ? LIMIT 1', [$new['hWILL'], $old['hID'] ?? 0]) === null ? null : 'You cannot have two houses with the same will bar.';
    },
    'saved' => function (int $id, array $new, ?array $old) use ($db): void {
        if ($old !== null && (int) $old['hWILL'] !== $new['hWILL'])
        {
            $db->run('UPDATE `users` SET `maxwill` = ?, `will` = LEAST(`will`, ?) WHERE `maxwill` = ?', [$new['hWILL'], $new['hWILL'], $old['hWILL']]);
            $db->run('UPDATE `v3_spouses` SET `own_will` = ? WHERE `own_will` = ?', [$new['hWILL'], $old['hWILL']]);
            deeds_rewill((int) $old['hWILL'], $new['hWILL']);
        }
    },
    'impact' => function (array $r) use ($db): string {
        if ((int) $r['hWILL'] === MCC_ROCK_WILL)
        {
            return 'That one is not ours to pull down.';
        }
        [$live, $away] = house_owners((int) $r['hWILL']);
        $n = count($live) + count($away) + (int) $db->value('SELECT COUNT(*) FROM `v4_deeds` WHERE `will` = ? AND `owner` > 0', [$r['hWILL']]);
        return $n === 0 ? 'Nobody owns one.' : staff_count($n, 'player') . ' own one. They get ' . money_formatter($r['hPRICE']) . ' back, less any mortgage on it, and whoever lives there moves to the shed.';
    },
    'deleting' => function (array $r) use ($db): ?string {
        if ($r['hWILL'] == 100)
        {
            return 'The first house cannot be deleted. Every new player starts there.';
        }
        if ((int) $r['hWILL'] === MCC_ROCK_WILL)
        {
            return 'That one is not ours to pull down.';                  // nobody paid for it, so nobody is paid
        }
        // nobody moves, buys or sells until this is done: whoever owns one is paid for it once
        $db->all('SELECT `userid` FROM `users` ORDER BY `userid` FOR UPDATE');
        // whoever rents one goes home, and the deeds to it are paid for
        deeds_torn_down((int) $r['hWILL'], (int) $r['hPRICE'], (string) $r['hNAME']);
        // a player living at their spouse's house goes back to their own first: the refund is for owners only
        foreach (array_column($db->all('SELECT s.`userid` FROM `v3_spouses` AS s INNER JOIN `users` AS u ON u.`userid` = s.`userid` WHERE s.`own_will` IS NOT NULL AND u.`maxwill` = ? ORDER BY s.`userid`', [$r['hWILL']]), 'userid') as $guest)
        {
            marriage_move_out((int) $guest);
        }
        [$live, $away] = house_owners((int) $r['hWILL']);
        $db->run('UPDATE `v3_spouses` SET `own_will` = 100 WHERE `own_will` = ?', [$r['hWILL']]);
        $db->run('UPDATE `users` SET `maxwill` = 100, `will` = LEAST(100, `will`) WHERE `maxwill` = ?', [$r['hWILL']]);
        foreach (array_unique(array_merge($live, $away)) as $owner)
        {
            $gets = max(0, (int) $r['hPRICE'] - deed_debt_off((int) $owner, 0));          // less what the bank is owed on it
            wallet_give((int) $owner, 'money', $gets);
            event_add((int) $owner, 'The ' . e($r['hNAME']) . ' was torn down. You got ' . money_formatter($gets) . ' for it.');
        }
        return null;
    },
]);
$h->endpage();
