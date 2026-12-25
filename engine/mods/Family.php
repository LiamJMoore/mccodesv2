<?php
declare(strict_types=1);

/**
 * LMCodes: the family. A name and a crest from level 5; and from level MCC_FAMILY_LEVEL, for whoever wants it, the choice to
 * retire this character into the history books and carry on as their heir.
 *
 * WHAT IT COSTS AND WHAT IT KEEPS. The heir starts at level 1 with ordinary stats, no job, no skill points and no
 * certificates. The home and its fittings, the island, cars, bag, shares, gold, friends, gang, phone book, medals, merits,
 * relics and crime tallies stay, because they belong to the account. Of the cash, both bank balances and what is in the house's vault and the island's, half (at most
 * MCC_FAMILY_TRUST_CAP) goes into a trust that pays out as the heir climbs; the rest is given up. In exchange the family
 * gets one trait for good, from a branching set of sixteen.
 *
 * WHY IT IS NOT AN EDGE OVER NEW PLAYERS. A rich level 1 would be a bully, so three rules hold an heir back until the
 * level where a steady player would have the same thing (tools/dev/economy.php): family_will() caps what a big house is
 * worth in the gym, family_too_big() keeps the best of the bag locked, and the family home cannot be sold before level
 * MCC_FAMILY_ENTAIL. A trait is worth about two ranks of a skill, and sits under the caps in engine/Bonus.php.
 *
 * ONCE, AND NOT BY ACCIDENT. The choices are drafted, signed, left with the lawyer for a day, and only then carried out,
 * by typing the character's name. The generation the page showed goes with the request, so it happens once. Everything the
 * retirement took is written into v4_family_elders.before, and family_undo() (staff_legacy.php) puts it back.
 *
 * MONEY. No new money comes from here: the trust is the player's own. By hand: level 80 comes after some 425 days of the
 * economy model, and the trust pays 2.5 days of crime at each fifth level, 13.5m by level 75 and the rest at 80.
 */
const MCC_FAMILY_FOUND_LEVEL = 5;
const MCC_FAMILY_FOUND_PRICE = 10000;
const MCC_FAMILY_CREST_PRICE = 5000;
const MCC_FAMILY_LEVEL = 80;               // from here a character may retire
const MCC_FAMILY_COOL = 86400;             // the papers lie with the lawyer this long...
const MCC_FAMILY_OPEN = 8 * 86400;         // ...and lapse this long after they were signed
const MCC_FAMILY_KEEP_PERCENT = 50;        // of cash and bank balances, into the trust
const MCC_FAMILY_TRUST_CAP = 30000000;
const MCC_FAMILY_TRUST_CAP_OLD = 45000000; // with the trait Old Money
const MCC_FAMILY_TRUST_DAYS = 250;         // percent of a day's crime, paid at each step
const MCC_FAMILY_TRUST_STEP = 5;           // levels
const MCC_FAMILY_ENTAIL = 50;              // the level at which an heir may sell the family home
const MCC_FAMILY_WISH_CRYSTALS = 60;
const MCC_FAMILY_LETTER_HOURS = [44, 70];  // between two letters
/** level => the most will that counts in the gym for an heir: the will bar a steady player would have by then */
const MCC_FAMILY_WILL = [1 => 100, 5 => 150, 10 => 220, 15 => 320, 20 => 450, 25 => 620, 30 => 1000, 35 => 1200, 40 => 1430, 45 => 1700, 50 => 2070, 55 => 2500, 65 => 2900, 70 => 3350, 75 => 3850, 85 => 4400, 90 => 5000];
const MCC_FAMILY_WEAPON_PER_LEVEL = 4.4;   // an heir may carry a weapon of this much power for each level...
const MCC_FAMILY_ARMOUR_PER_LEVEL = 1.7;   // ...and wear armour of this much
const MCC_FAMILY_GEAR_FREE = 90;           // from this level, anything

/** key => [name, icon, bonus kind => percent, needs one of, words, what it does when that is not a percentage]. Never change a key once live. */
const MCC_FAMILY_LINES = ['blood' => 'Blood', 'shadow' => 'Shadow', 'silver' => 'Silver', 'house' => 'The House'];
const MCC_FAMILY_TRAITS = [
    'hardhead' => ['line' => 'blood', 'name' => 'Hard Heads', 'icon' => 'cross', 'gives' => ['hospital_time' => 8], 'needs' => [], 'text' => 'Three generations dropped on the same kitchen floor.', 'does' => ''],
    'fists' => ['line' => 'blood', 'name' => 'Big Hands', 'icon' => 'fist', 'gives' => ['fight_damage' => 3], 'needs' => ['hardhead'], 'text' => 'No glove in the city fits. None has needed to.', 'does' => ''],
    'stone' => ['line' => 'blood', 'name' => 'Stone Faces', 'icon' => 'shield', 'gives' => ['fight_guard' => 3], 'needs' => ['hardhead'], 'text' => 'You can hit one all day and learn nothing.', 'does' => ''],
    'gymblood' => ['line' => 'blood', 'name' => 'Raised in the Ring', 'icon' => 'dumbbell', 'gives' => ['gym_gain' => 5], 'needs' => ['fists', 'stone'], 'text' => 'The cradle had ropes.', 'does' => ''],
    'quiet' => ['line' => 'shadow', 'name' => 'Nobody Saw', 'icon' => 'bars', 'gives' => ['jail_time' => 8], 'needs' => [], 'text' => 'Ask the neighbours. They were all at the pictures.', 'does' => ''],
    'locks' => ['line' => 'shadow', 'name' => 'Good With Locks', 'icon' => 'key', 'gives' => ['crime_success' => 1], 'needs' => ['quiet'], 'text' => 'The toy box had a combination.', 'does' => ''],
    'plans' => ['line' => 'shadow', 'name' => 'A Drawer of Plans', 'icon' => 'map', 'gives' => ['heist_pay' => 5], 'needs' => ['quiet'], 'text' => 'Every bank in the city, to scale, in pencil.', 'does' => ''],
    'ghosts' => ['line' => 'shadow', 'name' => 'Family of Ghosts', 'icon' => 'mask', 'gives' => ['heist_success' => 1, 'crime_pay' => 3], 'needs' => ['locks', 'plans'], 'text' => 'The precinct keeps a file on you. It is empty, and thick.', 'does' => ''],
    'ledger' => ['line' => 'silver', 'name' => 'Neat Handwriting', 'icon' => 'book', 'gives' => ['job_pay' => 5], 'needs' => [], 'text' => 'Employers trust it. That is what it is for.', 'does' => ''],
    'fence' => ['line' => 'silver', 'name' => 'An Uncle in Pawn', 'icon' => 'crate', 'gives' => ['crime_pay' => 3], 'needs' => ['ledger'], 'text' => 'He never asks. He does sigh.', 'does' => ''],
    'teach' => ['line' => 'silver', 'name' => 'Told Twice, Never Thrice', 'icon' => 'cap', 'gives' => ['exp_gain' => 4], 'needs' => ['ledger'], 'text' => 'Mistakes are handed down with the furniture, labelled.', 'does' => ''],
    'oldmoney' => ['line' => 'silver', 'name' => 'Old Money', 'icon' => 'vault', 'gives' => [], 'needs' => ['fence', 'teach'], 'text' => 'It has stopped smelling of anything.', 'does' => 'From the next retirement on, the trust holds up to $45,000,000 instead of $30,000,000.'],
    'goodname' => ['line' => 'house', 'name' => 'A Good Name', 'icon' => 'star', 'gives' => [], 'needs' => [], 'text' => 'It opens doors. Some of them were locked.', 'does' => 'Use the family name twice a week instead of once.'],
    'aunts' => ['line' => 'house', 'name' => 'Too Many Aunts', 'icon' => 'users', 'gives' => [], 'needs' => ['goodname'], 'text' => 'Every one of them raised you. Ask any of them.', 'does' => 'From the next heir on, pick two upbringings instead of one.'],
    'patrons' => ['line' => 'house', 'name' => 'Patrons of the City', 'icon' => 'hall', 'gives' => [], 'needs' => ['goodname'], 'text' => 'There is a plaque. There is always a plaque.', 'does' => 'A week of upkeep you pay for a great work lasts ten days.'],
    'portrait' => ['line' => 'house', 'name' => 'Eyes on the Wall', 'icon' => 'eye', 'gives' => ['exp_gain' => 2, 'jail_time' => 4], 'needs' => ['aunts', 'patrons'], 'text' => 'They follow you round the room. You behave accordingly.', 'does' => ''],
];
/** Where a retired character goes. The words fill {place} in their letters. */
const MCC_FAMILY_PLACES = [
    'sea' => ['The boarding house by the sea', 'Fog, gulls, breakfast at seven. The other guests are also not talking about it.', 'the boarding house'],
    'vines' => ['A hill with some vines on it', 'The wine is terrible. The view of who is coming up the road is excellent.', 'the hill'],
    'cinema' => ['The flat over the old cinema', 'Two features a night through the floor, and a private door to the box.', 'the flat over the cinema'],
    'boat' => ['A narrow boat with no fixed address', 'Four miles an hour. Nobody has ever been followed at four miles an hour.', 'the boat'],
];
/** How an heir grew up. Three are offered to each generation. 'stats' are added to the 10 everybody starts with. */
const MCC_FAMILY_STARTS = [
    'docks' => ['name' => 'On the docks', 'text' => 'You could tie a bowline before you could spell it.', 'stats' => ['strength' => 14, 'labour' => 12], 'money' => 1500, 'crystals' => 0, 'phone' => 'hob'],
    'convent' => ['name' => 'By the nuns', 'text' => 'They taught you Latin, patience, and how to hide a bottle.', 'stats' => ['IQ' => 26], 'money' => 200, 'crystals' => 6, 'phone' => 'vesper'],
    'ring' => ['name' => 'Above the boxing hall', 'text' => 'You fell asleep to a bell and woke to another.', 'stats' => ['strength' => 10, 'guard' => 16], 'money' => 800, 'crystals' => 0, 'phone' => 'doc'],
    'roofs' => ['name' => 'On the roofs', 'text' => 'The street was for people who had somewhere to be.', 'stats' => ['agility' => 26], 'money' => 600, 'crystals' => 2, 'phone' => 'kestrel'],
    'press' => ['name' => 'Under a news desk', 'text' => 'Your first word was a correction.', 'stats' => ['IQ' => 14, 'agility' => 8], 'money' => 1200, 'crystals' => 2, 'phone' => 'nib'],
    'exchange' => ['name' => 'At the telephone exchange', 'text' => 'You know what everybody said. You were too young to know what it meant.', 'stats' => ['IQ' => 10, 'guard' => 8], 'money' => 1000, 'crystals' => 4, 'phone' => 'dot'],
    'precinct' => ['name' => 'In the back of a precinct', 'text' => 'The sergeant let you stamp things. You kept the stamp.', 'stats' => ['guard' => 14, 'IQ' => 8], 'money' => 900, 'crystals' => 1, 'phone' => 'quill'],
    'school' => ['name' => 'At a very good school', 'text' => 'You were asked to leave three of them, and left with friends.', 'stats' => ['IQ' => 12], 'money' => 5000, 'crystals' => 3, 'phone' => 'pym'],
    'fair' => ['name' => 'With a travelling fair', 'text' => 'Everything is a trick. The trick is letting them hold the hat.', 'stats' => ['agility' => 12, 'strength' => 8], 'money' => 1500, 'crystals' => 1, 'phone' => 'kestrel'],
];
/** What the old one never got round to: a counter from engine/Progress.php the heir can finish for them. */
const MCC_FAMILY_WISHES = [
    'races' => ['races_won', 40, 'Win 40 street races', 'I was always second. I told everybody it was the car.'],
    'crimes' => ['crimes', 1500, 'Pull off 1,500 crimes', 'I stopped counting too soon. I would like somebody to count.'],
    'fights' => ['fights_won', 150, 'Win 150 fights', 'There is a list. It is in the clock.'],
    'cases' => ['cases', 40, 'Crack 40 cases', 'I always wanted to be on the other side of one.'],
    'runs' => ['runs', 60, 'Finish 60 trading runs', 'I never learned what silk was worth. It cost me.'],
    'relics' => ['relics', 25, 'Find 25 relics', 'There is a door down there I walked past in my twenties.'],
    'streets' => ['encounters', 400, 'Meet 400 people on the streets', 'I drove everywhere. Walk it, once, for me.'],
    'errands' => ['errands', 120, 'Have your outfit run 120 errands', 'Learn to send somebody. I went myself every time, and look at my knees.'],
];
/** Using the family name. An heir can, once a week. */
const MCC_FAMILY_FAVOURS = [
    'sergeant' => ['A word with the sergeant', 'Takes 25 points off your heat.', 'The desk sergeant went to school with somebody. The file goes under another file.', 'shield'],
    'doctor' => ['The family doctor', 'Halves the time you have left in hospital.', 'He arrives with his own bag and does not sign the visitors\' book.', 'cross'],
    'judge' => ['Dinner with a judge', 'Halves the time you have left in jail.', 'The soup was excellent. There seems to have been a clerical error.', 'bars'],
    'kitchen' => ['A chair in the kitchen', 'Gives you back a quarter of your energy.', 'An aunt puts a plate down. You are not consulted about its size.', 'bolt'],
];
const MCC_FAMILY_MOTTOES = ['We Were Never Here', 'Pay the Doctor First', 'By the Side Door', 'Nothing in Writing', 'Late, but Armed', 'Ask Somebody Else', 'The House Remembers', 'Hats On, Mouths Shut', 'Owed, Not Owing', 'Quietly, Then All at Once', 'It Fell Off a Lorry', 'Neither Sorry nor Caught'];
$GLOBALS['mcc_family'] ??= [];

// ---- reading -----------------------------------------------------------------------------------------------------------

/** The player's family with 'traits' => [keys], or null. One query, kept until something here changes it. */
function family_of(int $userid): ?array
{
    if (!array_key_exists($userid, $GLOBALS['mcc_family'])) {
        beside_row('family', $userid);
    }
    return $GLOBALS['mcc_family'][$userid];
}
beside('family', '`fa`.*, (SELECT GROUP_CONCAT(`ft`.`trait`) FROM `v4_family_traits` AS `ft` WHERE `ft`.`userid` = `fa`.`userid`) AS `traits`', 'LEFT JOIN `v4_families` AS `fa` ON `fa`.`userid` = `w`.`who`', function (int $id, array $f): void {
    if (array_key_exists($id, $GLOBALS['mcc_family'])) {
        return;
    }
    if ($f['userid'] !== null) {
        $f['traits'] = array_values(array_filter(explode(',', (string)$f['traits']), fn ($t) => isset(MCC_FAMILY_TRAITS[$t])));
        $f['papers'] = json_decode((string)$f['papers'], true) ?: [];
        foreach (['userid', 'motto', 'founded', 'generation', 'born', 'trust', 'trust_level', 'signed', 'letter_next', 'favours', 'wish_from', 'wish_done'] as $k) {
            $f[$k] = (int)$f[$k];
        }
    }
    $GLOBALS['mcc_family'][$id] = $f['userid'] === null ? null : $f;
});

function family_forget(int $userid): void
{
    unset($GLOBALS['mcc_family'][$userid]);
}

/** Which generation the player is: 1 for everybody who has never retired a character. For anything that treats low levels as new players. */
function family_generation(int $userid): int
{
    return family_of($userid)['generation'] ?? 1;
}

function family_has(int $userid, string $trait): bool
{
    return in_array($trait, family_of($userid)['traits'] ?? [], true);
}

/** Those who have retired, first to last. */
function family_elders(int $userid): array
{
    global $db;
    return $db->all('SELECT `id`, `userid`, `generation`, `name`, `level`, `born`, `retired`, `place`, `trait`, `spouse`, `words`, `gilt`, `facts`, `face` FROM `v4_family_elders` WHERE `userid` = ? AND `undone` = 0 ORDER BY `generation`', [$userid]);
}

function family_bonus(int $userid, string $kind): int
{
    $n = 0;
    foreach (family_of($userid)['traits'] ?? [] as $t) {
        $n += MCC_FAMILY_TRAITS[$t]['gives'][$kind] ?? 0;
    }
    return $n;
}

/** 1st, 2nd, 3rd: which generation somebody is. */
function family_nth(int $n): string
{
    return $n . (intdiv($n, 10) % 10 === 1 ? 'th' : (['th', 'st', 'nd', 'rd'][$n % 10] ?? 'th'));
}

/** What a trait does, in words. HTML. */
function family_does(string $trait): string
{
    $t = MCC_FAMILY_TRAITS[$trait];
    return $t['does'] !== '' ? e($t['does']) : e(implode(', ', array_column(hall_effects($t['gives']), 1)));
}

// ---- what holds an heir back ---------------------------------------------------------------------------------------------

/** The will that counts in the gym: an heir in a grand house trains like anybody else of their level until they have caught up with it. */
function family_will(int $userid, int $will, ?int $level = null): int
{
    global $db;
    if ($will <= MCC_FAMILY_WILL[1] || family_generation($userid) < 2) {
        return $will;
    }
    $level ??= (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$userid]);
    return min($will, family_will_cap($level));
}

function family_will_cap(int $level): int
{
    $cap = 100;
    foreach (MCC_FAMILY_WILL as $from => $will) {
        $cap = $level >= $from ? $will : $cap;
    }
    return $level >= max(array_keys(MCC_FAMILY_WILL)) ? PHP_INT_MAX : $cap;
}

/** The level from which an heir may use something this strong. */
function family_gear_level(int $weapon, int $armour): int
{
    return min(MCC_FAMILY_GEAR_FREE, max(1, (int)ceil($weapon / MCC_FAMILY_WEAPON_PER_LEVEL), (int)ceil($armour / MCC_FAMILY_ARMOUR_PER_LEVEL)));
}

/** Why an heir cannot put this item on yet, in words, or null. $item is its row. */
function family_too_big(int $userid, array $item): ?string
{
    global $db;
    if (family_generation($userid) < 2) {
        return null;
    }
    $need = family_gear_level((int)$item['weapon'], (int)$item['armor']);
    return (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$userid]) >= $need ? null
        : "It was carried by somebody better than you are yet. The family lets you have it at level {$need}.";
}

/** Why an heir cannot sell the family home yet, or null. */
function family_entail(int $userid): ?string
{
    global $db;
    return family_generation($userid) < 2 || (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$userid]) >= MCC_FAMILY_ENTAIL ? null
        : 'The house came with the name. The lawyer will not hear of selling it before you reach level ' . MCC_FAMILY_ENTAIL . '.';
}

// ---- the name and the crest ----------------------------------------------------------------------------------------------

/** A family name as it will be kept, or '' if it will not do: 2 to 20 letters, with a space, a hyphen or an apostrophe inside. */
function family_name(string $typed): string
{
    $name = trim((string)preg_replace('/\s+/', ' ', $typed));
    return strlen($name) <= 20 && preg_match("/^[A-Za-z]+(?:[ '-][A-Za-z]+)*$/", $name) && strlen($name) >= 2 ? ucfirst($name) : '';
}

/** Found the family, or change its name, crest and motto. Null when done, or why not. */
function family_found(int $userid, string $typed, string $crest, int $motto): ?string
{
    global $db;
    $name = family_name($typed);
    if ($name === '') {
        return 'A family name is 2 to 20 letters. A space, a hyphen or an apostrophe can go in the middle.';
    }
    if (!crest_ok($crest) || !isset(MCC_FAMILY_MOTTOES[$motto])) {
        return 'The engraver cannot make that out. Choose again.';
    }
    $why = null;
    $db->attempt(function () use ($db, $userid, $name, $crest, $motto, &$why): bool {
        $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $now = $db->row('SELECT `name`, `crest`, `motto` FROM `v4_families` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($now === null && $level < MCC_FAMILY_FOUND_LEVEL) {
            $why = 'Nobody would know the name yet. Come back at level ' . MCC_FAMILY_FOUND_LEVEL . '.';
        } elseif ($now !== null && $now['name'] === $name && $now['crest'] === $crest && (int)$now['motto'] === $motto) {
            $why = 'That is how it looks already.';
        } elseif (!trade_money($userid, -($price = $now === null ? MCC_FAMILY_FOUND_PRICE : MCC_FAMILY_CREST_PRICE), $now === null ? 'a family name' : 'a new crest')) {
            $why = 'The engraver wants ' . money_formatter($price) . ' first.';
        }
        if ($why !== null) {
            return false;
        }
        if ($now !== null) {
            $db->exec('UPDATE `v4_families` SET `name` = ?, `crest` = ?, `motto` = ? WHERE `userid` = ?', [$name, $crest, $motto, $userid]);
            return true;
        }
        $db->insert('v4_families', ['userid' => $userid, 'name' => $name, 'crest' => $crest, 'motto' => $motto, 'founded' => time(), 'born' => (int)$db->value('SELECT `signedup` FROM `users` WHERE `userid` = ?', [$userid])]);
        return true;
    });
    family_forget($userid);
    return $why;
}

// ---- retiring --------------------------------------------------------------------------------------------------------------

/** The traits a family could take now: a line's first, or one that hangs from something it has. */
function family_open_traits(array $have): array
{
    return array_keys(array_filter(MCC_FAMILY_TRAITS, fn ($t, $k) => !in_array($k, $have, true) && (!$t['needs'] || array_intersect($t['needs'], $have)), ARRAY_FILTER_USE_BOTH));
}

/** The three upbringings, and the three wishes, this generation's heir can choose from. Always the same three for the same generation. */
function family_offers(int $userid, int $generation, array $all, int $salt): array
{
    $keys = array_keys($all);
    $r = art_random($userid * 131 + $generation * 7 + $salt);
    for ($i = count($keys) - 1; $i > 0; $i--) {
        $j = $r(0, $i);
        [$keys[$i], $keys[$j]] = [$keys[$j], $keys[$i]];
    }
    return array_slice($keys, 0, 3);
}

/** What the trust would hold, out of everything in cash and in the banks: [all of it, kept, given up]. */
function family_shares(int $pool, bool $old_money): array
{
    $keep = min($old_money ? MCC_FAMILY_TRUST_CAP_OLD : MCC_FAMILY_TRUST_CAP, intdiv($pool * MCC_FAMILY_KEEP_PERCENT, 100));
    return [$pool, $keep, $pool - $keep];
}

/** Everything that stands between a player and retiring today, in words. An empty list means nothing does. */
function family_bars(array $me): array
{
    $id = (int)$me['userid'];
    $out = [];
    if ((int)$me['level'] < MCC_FAMILY_LEVEL) {
        $out[] = 'You are level ' . (int)$me['level'] . '. Nobody retires a legend before level ' . MCC_FAMILY_LEVEL . '.';
    }
    if ((int)$me['jail'] > 0 || (int)$me['hospital'] > 0) {
        $out[] = 'You are in ' . ((int)$me['jail'] > 0 ? 'jail' : 'hospital') . '. Walk out on your own feet.';
    }
    if (loan_of($id) !== null) {
        $out[] = 'You owe the loan shark. He does not take heirs into account.';
    }
    if (deed_ties($id)['tenant'] || $GLOBALS['db']->value("SELECT 1 FROM `v4_mortgages` WHERE `userid` = ? AND `state` = 'on' LIMIT 1", [$id]) !== null) {
        $out[] = 'There is a lease or a mortgage in your name. An heir cannot sign for either, so see it closed.';
    }
    if (chase_get($id) !== null || fight_open($id) !== null) {
        $out[] = 'You are in the middle of something. Finish it.';
    }
    if (heist_player($id)['heist'] > 0) {
        $out[] = 'A heist crew is counting on you. See it through, or leave it.';
    }
    return $out;
}

/** Write or rewrite the draft. Nothing happens to the character. Null when written, or why not. */
function family_draft(int $userid, array $in): ?string
{
    global $db;
    $f = family_of($userid);
    if ($f === null) {
        return 'Give the family a name first.';
    }
    $starts = array_values(array_unique(array_filter((array)$in['start'], 'is_string')));
    $want = in_array('aunts', $f['traits'], true) ? 2 : 1;
    $name = trim($in['name']);
    if (!in_array($in['trait'], family_open_traits($f['traits']), true)) {
        return 'Pick what you leave the family.';
    }
    if (count($starts) !== $want || array_diff($starts, family_offers($userid, $f['generation'], MCC_FAMILY_STARTS, 1))) {
        return $want === 1 ? 'Pick how the heir grew up.' : 'Pick the two ways the heir grew up.';
    }
    if (!isset(MCC_FAMILY_PLACES[$in['place']])) {
        return 'Pick where you are going.';
    }
    if (!in_array($in['wish'], family_offers($userid, $f['generation'], MCC_FAMILY_WISHES, 2), true)) {
        return 'Pick what you leave unfinished.';
    }
    if ($name !== '' && (strlen($name) < 3 || strlen($name) > 32 || !preg_match(MCC_NAME_RULE, $name))) {
        return 'The heir\'s name is 3 to 32 letters, numbers, underscores and single spaces. Leave it empty to pass on your own.';
    }
    if ($name !== '' && ($why = cast_name_wrong($name)) !== '') {
        return $why;
    }
    if ($name !== '' && (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `username` = ? AND `userid` != ?', [$name, $userid]) > 0) {
        return 'Somebody else goes by that name.';
    }
    $papers = json_encode(['trait' => $in['trait'], 'start' => $starts, 'place' => $in['place'], 'wish' => $in['wish'], 'name' => $name, 'words' => bin2hex(substr(trim($in['words']), 0, 160))]);
    $db->exec('UPDATE `v4_families` SET `papers` = ?, `signed` = 0 WHERE `userid` = ? AND `generation` = ?', [$papers, $userid, $f['generation']]);
    family_forget($userid);
    return null;
}

/** Leave the draft with the lawyer: from now it takes a day before it can be carried out. */
function family_sign(int $userid, ?int $now = null): ?string
{
    global $db;
    $me = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$userid]);
    if ((int)$me['level'] < MCC_FAMILY_LEVEL) {
        return family_bars($me)[0];
    }
    $ok = $db->exec("UPDATE `v4_families` SET `signed` = ? WHERE `userid` = ? AND `signed` = 0 AND `papers` IS NOT NULL", [$now ?? time(), $userid]) === 1;
    family_forget($userid);
    return $ok ? null : 'There is nothing waiting for your signature.';
}

function family_tear(int $userid): bool
{
    global $db;
    $ok = $db->exec('UPDATE `v4_families` SET `papers` = NULL, `signed` = 0 WHERE `userid` = ? AND `papers` IS NOT NULL', [$userid]) === 1;
    family_forget($userid);
    return $ok;
}

/** Where the papers stand: 'none', 'draft', 'resting' (with the lawyer), 'ready' or 'lapsed'. */
function family_papers(array $f, ?int $now = null): string
{
    $now ??= time();
    return !$f['papers'] ? 'none' : ($f['signed'] === 0 ? 'draft' : ($now < $f['signed'] + MCC_FAMILY_COOL ? 'resting' : ($now < $f['signed'] + MCC_FAMILY_OPEN ? 'ready' : 'lapsed')));
}

/**
 * Carry the papers out: the character retires and the heir takes over. $typed is the character's own name, by hand;
 * $generation is the one the page showed, so the same request twice retires one. Null when done, or why not.
 */
function family_retire(int $userid, int $generation, string $typed, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $why = null;
    $spouse = marriage_spouse($userid);
    $with = (int)($spouse['spouse'] ?? 0);
    // the heir may take a name, and nobody else may be taking the same one at that moment
    $work = function () use ($db, $userid, $generation, $typed, $now, $spouse, $with, &$why): bool {
        players_lock($userid, ...($with > 0 ? [$with] : []));
        if ((int)$db->value('SELECT `spouse` FROM `v3_spouses` WHERE `userid` = ? FOR UPDATE', [$userid], 0) !== $with) {
            $why = 'Something has changed at home since you came in. Try again in a moment.';
            return false;                      // whoever they are married to now is not the one who was locked
        }
        family_forget($userid);
        $db->value('SELECT `userid` FROM `v4_families` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $f = family_of($userid);
        $me = $db->row('SELECT `u`.*, `s`.`strength`, `s`.`agility`, `s`.`guard`, `s`.`labour`, `s`.`IQ` FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?', [$userid]);
        $say = function (string $words) use (&$why): bool {
            $why = $words;
            return false;
        };
        if ($f === null || $f['generation'] !== $generation || family_papers($f, $now) !== 'ready') {
            return $say('There are no papers ready to be carried out.');
        }
        if (strcasecmp(trim($typed), html_entity_decode((string)$me['username'], ENT_QUOTES, 'ISO-8859-1')) !== 0) {
            return $say('That is not your name. Type it as it is written on your profile.');
        }
        if ($bars = family_bars($me)) {
            return $say($bars[0]);
        }
        $p = $f['papers'];
        if (!in_array($p['trait'], family_open_traits($f['traits']), true)) {
            return $say('The family has that already. Tear the papers up and start again.');
        }
        if ($p['name'] !== '' && (preg_match(MCC_NAME_RULE, $p['name']) !== 1 || cast_name_wrong($p['name']) !== '')) {         // papers drawn up before the rule was this strict
            return $say('The heir\'s name will not do. Tear the papers up and choose another.');
        }
        if ($p['name'] !== '' && (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `username` = ? AND `userid` != ?', [$p['name'], $userid]) > 0) {
            return $say('Somebody else took the heir\'s name while the papers lay there. Tear them up and choose another.');
        }
        if ($with > 0) {
            family_part($userid, $with, (string)$me['username']);
            $me['money'] = (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$userid]);
            $me['maxwill'] = (int)$db->value('SELECT `maxwill` FROM `users` WHERE `userid` = ?', [$userid]);
        }
        // what is in the house's vault and the island's is cash like any other, or everybody would put it there the day before
        foreach (['v4_estate' => 'cash', 'v4_islands' => 'vault'] as $table => $column) {
            $there = (int)$db->value("SELECT `{$column}` FROM `{$table}` WHERE `userid` = ? FOR UPDATE", [$userid], 0);
            if ($there > 0) {
                $db->exec("UPDATE `{$table}` SET `{$column}` = `{$column}` - ? WHERE `userid` = ?", [$there, $userid]);
                $db->exec('UPDATE `users` SET `money` = `money` + ? WHERE `userid` = ?', [$there, $userid]);
                ledger_add($userid, 'money', $there, 'retired: out of the vault');
                $me['money'] = (int)$me['money'] + $there;
            }
        }
        $purse = [];
        foreach (['money', 'bankmoney', 'cybermoney'] as $w) {
            $purse[$w] = max(0, (int)$me[$w]);
        }
        [$pool, $keep] = family_shares(array_sum($purse), in_array('oldmoney', $f['traits'], true));
        $counts = progress_all($userid);
        $facts = ['stats' => array_map(fn ($k) => round((float)$me[$k], 1), ['strength' => 'strength', 'agility' => 'agility', 'guard' => 'guard', 'labour' => 'labour', 'IQ' => 'IQ']), 'wealth' => $pool,
            'counts' => array_filter(array_intersect_key($counts, array_flip(['crimes', 'fights_won', 'heists', 'races_won', 'cases', 'relics', 'runs', 'bosses'])))];
        $before = ['name' => bin2hex((string)$me['username']), 'user' => array_intersect_key($me, array_flip(['level', 'exp', 'maxenergy', 'maxbrave', 'maxhp', 'crimexp', 'job', 'jobrank', 'course', 'cdays', 'location'])), 'stats' => array_intersect_key($me, array_flip(['strength', 'agility', 'guard', 'labour', 'IQ'])),
            'purse' => $purse, 'keep' => $keep, 'trust' => $f['trust'], 'trust_level' => $f['trust_level'], 'wish' => [$f['wish'], $f['wish_from'], $f['wish_done']], 'start' => $f['start'], 'born' => $f['born'],
            'skills' => $db->all('SELECT `skill`, `ranks` FROM `v4_skills` WHERE `userid` = ?', [$userid]), 'courses' => array_column($db->all('SELECT `courseid` FROM `coursesdone` WHERE `userid` = ?', [$userid]), 'courseid'),
            'papers' => array_values(school_papers($userid)), 'career' => $db->row('SELECT `job`, `post`, `trade`, `perk`, `left_trade`, `left_perk`, `standing`, `here`, `seen`, `asked`, `shift`, `way` FROM `v4_career` WHERE `userid` = ?', [$userid])];
        // put back once and retired again: the heir's pocket money was left with them the first time
        $paid = $db->value('SELECT 1 FROM `v4_family_elders` WHERE `userid` = ? AND `generation` = ? AND `undone` > 0 LIMIT 1', [$userid, $generation]) !== null;
        $db->insert('v4_family_elders', ['userid' => $userid, 'generation' => $generation, 'name' => substr(html_entity_decode((string)$me['username'], ENT_QUOTES, 'ISO-8859-1'), 0, 64), 'level' => (int)$me['level'], 'born' => $f['born'], 'retired' => $now,
            'place' => $p['place'], 'trait' => $p['trait'], 'spouse' => substr((string)($spouse['username'] ?? ''), 0, 64), 'words' => (string)hex2bin($p['words']), 'facts' => json_encode($facts, JSON_INVALID_UTF8_SUBSTITUTE), 'face' => family_face($userid), 'before' => json_encode($before)]);
        $db->insert('v4_family_traits', ['userid' => $userid, 'trait' => $p['trait'], 'generation' => $generation]);

        foreach ($purse as $w => $n) {
            if ($n > 0) {
                $db->exec("UPDATE `users` SET `{$w}` = `{$w}` - ? WHERE `userid` = ?", [$n, $userid]);
                ledger_add($userid, $w, -$n, 'retired: half to the trust');
            }
        }
        foreach (array_keys(MCC_SLOTS) as $slot) {
            if ((int)$me[$slot] > 0) {
                $kept = arms_clear_slot($userid, $slot);             // a piece with papers goes back in the bag as itself
                $db->exec("UPDATE `users` SET `{$slot}` = 0 WHERE `userid` = ?", [$userid]);
                $kept || item_add($userid, (int)$me[$slot], 1);
            }
        }
        $stats = ['strength' => 10, 'agility' => 10, 'guard' => 10, 'labour' => 10, 'IQ' => 10];
        $cash = $gems = 0;
        foreach ($p['start'] as $s) {
            foreach (MCC_FAMILY_STARTS[$s]['stats'] as $k => $n) {
                $stats[$k] += $n;
            }
            $cash += $paid ? 0 : MCC_FAMILY_STARTS[$s]['money'];
            $gems += $paid ? 0 : MCC_FAMILY_STARTS[$s]['crystals'];
        }
        job_quit($userid);                                               // left like any other job: the trade lends the heir half, and there is a line in the record
        $db->exec('UPDATE `users` SET `username` = ?, `level` = 1, `exp` = 0, `energy` = 12, `maxenergy` = 12, `brave` = 5, `maxbrave` = 5, `hp` = 100, `maxhp` = 100, `will` = `maxwill`, `crimexp` = 0,
                   `job` = 0, `jobrank` = 0, `course` = 0, `cdays` = 0, `location` = 1 WHERE `userid` = ?', [$p['name'] !== '' ? $p['name'] : $me['username'], $userid]);
        name_was($userid, (string)$me['username']);
        $db->exec('UPDATE `userstats` SET `strength` = ?, `agility` = ?, `guard` = ?, `labour` = ?, `IQ` = ? WHERE `userid` = ?', [...array_values($stats), $userid]);
        $db->exec('DELETE FROM `v4_skills` WHERE `userid` = ?', [$userid]);
        $db->exec('DELETE FROM `coursesdone` WHERE `userid` = ?', [$userid]);
        $db->exec('DELETE FROM `v4_school_papers` WHERE `userid` = ?', [$userid]);
        school_count($userid);
        $cash > 0 && trade_money($userid, $cash, 'pocket money for the heir');
        $gems > 0 && wallet_give($userid, 'crystals', $gems);
        [$stat] = MCC_FAMILY_WISHES[$p['wish']];
        $db->exec("UPDATE `v4_families` SET `generation` = `generation` + 1, `born` = ?, `start` = ?, `trust` = `trust` + ?, `trust_level` = 0, `papers` = NULL, `signed` = 0, `letter_next` = ?, `favour_week` = '', `favours` = 0,
                   `wish` = ?, `wish_from` = ?, `wish_done` = 0 WHERE `userid` = ? AND `generation` = ?", [$now, implode(',', $p['start']), $keep, $now, $p['wish'], $counts[$stat], $userid, $generation]);
        return true;
    };
    $done = names_locked(fn (): bool => $db->attempt($work));
    family_forget($userid);
    unset($GLOBALS['mcc_skill_cache'][$userid], $GLOBALS['mcc_beside'][$userid]);
    if ($done !== true) {
        return $why ?? 'The clerk is busy. Try again in a moment.';
    }
    $f = family_of($userid);
    $elder = $db->row('SELECT `name`, `level` FROM `v4_family_elders` WHERE `userid` = ? AND `generation` = ? AND `undone` = 0', [$userid, $generation]);
    foreach (explode(',', $f['start']) as $s) {
        if (phone_knows($userid, MCC_FAMILY_STARTS[$s]['phone'])) {
            phone_trust($userid, MCC_FAMILY_STARTS[$s]['phone'], 1);
        } else {
            phone_meet($userid, MCC_FAMILY_STARTS[$s]['phone'], false);
        }
    }
    wire_post('event', 0, "{$elder['name']} has retired at level {$elder['level']}. The {$f['name']} family is in its " . family_nth($f['generation']) . ' generation.');
    family_tend($userid, $now);
    return null;
}

/** A marriage ends with the career: whoever is living with the other goes home, and the joint account is split. Inside family_retire(), with both players locked. */
function family_part(int $userid, int $spouse, string $name): void
{
    global $db;
    marriage_move_out($userid);
    marriage_move_out($spouse);
    $db->exec('DELETE FROM `v3_spouses` WHERE `userid` IN (?, ?)', [$userid, $spouse]);
    [$a, $b] = [min($userid, $spouse), max($userid, $spouse)];
    $joint = (int)$db->value('SELECT `balance` FROM `v3_joint` WHERE `a` = ? AND `b` = ? FOR UPDATE', [$a, $b], 0);
    $db->exec('DELETE FROM `v3_joint` WHERE `a` = ? AND `b` = ?', [$a, $b]);
    wallet_give($spouse, 'money', intdiv($joint, 2));
    wallet_give($userid, 'money', $joint - intdiv($joint, 2));
    event_add($spouse, "<a href='viewuser.php?u={$userid}'>" . e(html_entity_decode($name, ENT_QUOTES, 'ISO-8859-1')) . "</a> has retired for good, and your marriage with them. You hang in the family tree for as long as it stands, and your half of the joint account is in your pocket.");
}

/** Put the last retirement back as it was. For staff. What the heir earned stays; what they were is lost. Null when done, or why not. */
function family_undo(int $elder, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $why = 'That has been put back already, or never happened.';
    $id = (int)$db->value('SELECT `userid` FROM `v4_family_elders` WHERE `id` = ?', [$elder], 0);
    $ok = $id > 0 && names_locked(fn (): bool => $db->attempt(function () use ($db, $elder, $id, $now, &$why): bool {
        players_lock($id);
        $f = $db->row('SELECT * FROM `v4_families` WHERE `userid` = ? FOR UPDATE', [$id]);
        $el = $db->row('SELECT * FROM `v4_family_elders` WHERE `id` = ? AND `undone` = 0 FOR UPDATE', [$elder]);
        if ($f === null || $el === null) {
            return false;
        }
        if ((int)$el['generation'] !== (int)$f['generation'] - 1) {
            $why = 'Only the latest retirement can be put back. Start with that one.';
            return false;
        }
        $b = json_decode((string)$el['before'], true);
        $u = $b['user'] + ['username' => preg_replace('/[\x00-\x1F\x7F]/', ' ', (string)hex2bin($b['name']))];
        job_quit($id);                                                   // whatever the heir did for a living
        $heir = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$id], '');
        $name = (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `username` = ? AND `userid` != ?', [$u['username'], $id]) === 0 ? $u['username'] : $heir;
        $db->exec('UPDATE `users` SET `username` = ?, `level` = ?, `exp` = ?, `energy` = ?, `maxenergy` = ?, `brave` = ?, `maxbrave` = ?, `hp` = ?, `maxhp` = ?, `crimexp` = ?, `job` = ?, `jobrank` = ?, `course` = ?, `cdays` = ? WHERE `userid` = ?',
            [$name, $u['level'], $u['exp'], $u['maxenergy'], $u['maxenergy'], $u['maxbrave'], $u['maxbrave'], $u['maxhp'], $u['maxhp'], $u['crimexp'], $u['job'], $u['jobrank'], $u['course'], $u['cdays'], $id]);
        name_was($id, $heir);
        $db->exec('UPDATE `userstats` SET `strength` = ?, `agility` = ?, `guard` = ?, `labour` = ?, `IQ` = ? WHERE `userid` = ?', [...array_values($b['stats']), $id]);
        $db->exec('DELETE FROM `v4_skills` WHERE `userid` = ?', [$id]);
        foreach ($b['skills'] as $s) {
            $db->insert('v4_skills', ['userid' => $id, 'skill' => $s['skill'], 'ranks' => (int)$s['ranks']]);
        }
        foreach ($b['courses'] as $c) {
            $db->exec('INSERT INTO `coursesdone` (`userid`, `courseid`) SELECT ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `coursesdone` WHERE `userid` = ? AND `courseid` = ?)', [$id, (int)$c, $id, (int)$c]);
        }
        // the stats are the old ones again, so what the old examinations paid is paid
        foreach ($b['papers'] ?? [] as $p) {
            $db->run('REPLACE INTO `v4_school_papers` (`' . implode('`, `', array_keys($p)) . '`) VALUES (' . implode(', ', array_fill(0, count($p), '?')) . ')', array_values($p));
        }
        school_count($id);
        if (($c = $b['career'] ?? null) !== null) {
            $db->run('UPDATE `v4_career` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($c))) . ' WHERE `userid` = ?', [...array_values($c), $id]);
            unset($GLOBALS['mcc_career_perks'][$id]);
        }
        // what the trust has paid out already is not paid twice
        $drawn = max(0, (int)$b['trust'] + (int)$b['keep'] - (int)$f['trust']);
        foreach ($b['purse'] as $w => $n) {
            $off = min($drawn, (int)$n);
            $drawn -= $off;
            if ($n - $off > 0) {
                wallet_give($id, $w, $n - $off);
            }
        }
        $db->exec('DELETE FROM `v4_family_traits` WHERE `userid` = ? AND `trait` = ? AND `generation` = ?', [$id, $el['trait'], $el['generation']]);
        $db->exec('DELETE FROM `v4_family_letters` WHERE `userid` = ? AND `generation` = ?', [$id, (int)$f['generation']]);
        $db->exec('UPDATE `v4_family_elders` SET `undone` = ? WHERE `id` = ?', [$now, $elder]);
        $db->exec('UPDATE `v4_families` SET `generation` = `generation` - 1, `born` = ?, `start` = ?, `trust` = ?, `trust_level` = ?, `papers` = NULL, `signed` = 0, `wish` = ?, `wish_from` = ?, `wish_done` = ? WHERE `userid` = ?',
            [$b['born'], $b['start'], max(0, (int)$b['trust'] - $drawn), $b['trust_level'], $b['wish'][0], $b['wish'][1], $b['wish'][2], $id]);
        event_add($id, 'Staff have put your retirement back as it was. ' . e((string)$el['name']) . ' is off the wall and on the street again.');
        return true;
    }));
    family_forget($id);
    unset($GLOBALS['mcc_skill_cache'][$id], $GLOBALS['mcc_beside'][$id]);
    return $ok === true ? null : $why;
}

// ---- what an heir can do -------------------------------------------------------------------------------------------------

/** What the trust will hand over now: [amount, the step it goes up to, the next level that pays]. */
function family_trust_due(array $f, int $level): array
{
    $due = 0;
    $to = $f['trust_level'];
    for ($at = $f['trust_level'] + MCC_FAMILY_TRUST_STEP; $at <= $level; $at += MCC_FAMILY_TRUST_STEP) {
        $due += $at >= MCC_FAMILY_LEVEL ? $f['trust'] : days_share(MCC_FAMILY_TRUST_DAYS, $at);
        $to = $at;
    }
    return [min($f['trust'], $due), $to, $to + MCC_FAMILY_TRUST_STEP];
}

/** Draw what the trust owes. The amount, or why not. */
function family_draw(int $userid): int|string
{
    global $db;
    $got = 0;
    $ok = $db->attempt(function () use ($db, $userid, &$got): bool {
        $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        family_forget($userid);
        $f = family_of($userid);
        if ($f === null || $f['trust'] < 1) {
            return false;
        }
        [$got, $to] = family_trust_due($f, $level);
        return $got > 0 && $db->exec('UPDATE `v4_families` SET `trust` = `trust` - ?, `trust_level` = ? WHERE `userid` = ? AND `trust_level` = ? AND `trust` >= ?', [$got, $to, $userid, $f['trust_level'], $got]) === 1
            && trade_money($userid, $got, 'from the family trust');
    });
    family_forget($userid);
    return $ok && $got > 0 ? $got : 'The lawyer has nothing for you today.';
}

/** Uses of the family name left this week. */
function family_favours_left(array $f): int
{
    return $f['generation'] < 2 ? 0 : max(0, (in_array('goodname', $f['traits'], true) ? 2 : 1) - ($f['favour_week'] === turf_week() ? $f['favours'] : 0));
}

/** Use the family name. Null when it worked, or why not (and it is not used up). */
function family_favour(int $userid, string $what): ?string
{
    global $db;
    if (!isset(MCC_FAMILY_FAVOURS[$what])) {
        return 'The name does not stretch that far.';
    }
    $why = null;
    $db->attempt(function () use ($db, $userid, $what, &$why): bool {
        $me = $db->row('SELECT `jail`, `hospital`, `energy`, `maxenergy` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        family_forget($userid);
        $f = family_of($userid);
        if ($f === null || family_favours_left($f) < 1) {
            $why = $f !== null && $f['generation'] > 1 ? 'You have leaned on the name enough this week. It is good again on Monday.' : 'It takes somebody before you to have made the name mean something.';
            return false;
        }
        $useless = match ($what) { 'sergeant' => heat_facts($userid)['points'] < 1, 'doctor' => (int)$me['hospital'] < 2, 'judge' => (int)$me['jail'] < 2, default => (int)$me['energy'] >= (int)$me['maxenergy'] };
        if ($useless) {
            $why = 'There is nothing for them to do. Keep it for when there is.';
            return false;
        }
        match ($what) {
            'sergeant' => heat_cool($userid, 25),
            'doctor' => $db->exec('UPDATE `users` SET `hospital` = CEIL(`hospital` / 2) WHERE `userid` = ?', [$userid]),
            'judge' => $db->exec('UPDATE `users` SET `jail` = CEIL(`jail` / 2) WHERE `userid` = ?', [$userid]),
            'kitchen' => $db->exec('UPDATE `users` SET `energy` = LEAST(`maxenergy`, `energy` + CEIL(`maxenergy` / 4)) WHERE `userid` = ?', [$userid]),
        };
        return $db->exec('UPDATE `v4_families` SET `favours` = IF(`favour_week` = ?, `favours` + 1, 1), `favour_week` = ? WHERE `userid` = ?', [turf_week(), turf_week(), $userid]) === 1;
    });
    family_forget($userid);
    return $why;
}

/** How far the wish has come: [done, needed], or null when there is none. */
function family_wish(array $f): ?array
{
    $w = MCC_FAMILY_WISHES[$f['wish']] ?? null;
    return $w === null ? null : [$f['wish_done'] > 0 ? $w[1] : min($w[1], max(0, progress_get($f['userid'], $w[0]) - $f['wish_from'])), $w[1]];
}

/** Tell the old one it is done: the frame goes gold and there is something in the clock. */
function family_wish_done(int $userid): ?string
{
    global $db;
    $ok = $db->attempt(function () use ($db, $userid): bool {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        family_forget($userid);
        $f = family_of($userid);
        $w = $f === null ? null : family_wish($f);
        return $w !== null && $w[0] >= $w[1] && $db->exec('UPDATE `v4_families` SET `wish_done` = ? WHERE `userid` = ? AND `wish_done` = 0', [time(), $userid]) === 1
            && $db->exec('UPDATE `v4_family_elders` SET `gilt` = 1 WHERE `userid` = ? AND `generation` = ? AND `undone` = 0', [$userid, $f['generation'] - 1]) === 1
            && wallet_give($userid, 'crystals', MCC_FAMILY_WISH_CRYSTALS);
    });
    family_forget($userid);
    return $ok ? null : 'Not yet.';
}

// ---- seen elsewhere --------------------------------------------------------------------------------------------------------

/** For a profile: the family, the generation, a master's title, and the great works the player has paid for. One query; '' for nobody in particular. */
function family_profile(int $userid): string
{
    global $db;
    $r = $db->row("SELECT `f`.`name`, `f`.`crest`, `f`.`generation`, `m`.`title`, (SELECT GROUP_CONCAT(`w`.`name` ORDER BY `g`.`total` DESC SEPARATOR '\n') FROM `v4_work_givers` AS `g` INNER JOIN `v4_works` AS `w` ON `w`.`id` = `g`.`work` WHERE `g`.`userid` = `me`.`id` AND `g`.`total` >= ?) AS `works`
                   FROM (SELECT ? AS `id`) AS `me` LEFT JOIN `v4_families` AS `f` ON `f`.`userid` = `me`.`id` LEFT JOIN `v4_masters` AS `m` ON `m`.`userid` = `me`.`id`", [MCC_WORKS_PLAQUE, $userid]);
    $out = $r['name'] === null ? '' : "<a href='family.php?u={$userid}'>" . crest_svg((string)$r['crest'], 34) . '<span>The ' . e((string)$r['name']) . ' family<small>' . ucfirst(family_nth((int)$r['generation'])) . ' generation</small></span></a>';
    $title = mastery_title((string)$r['title']);
    $out .= $title === '' ? '' : "<a href='mastery.php'>" . ui_icon('medal', 24) . '<span>' . e($title) . '<small>In the book of masters</small></span></a>';
    foreach (array_slice(array_filter(explode("\n", (string)$r['works'])), 0, 4) as $w) {
        $out .= "<a href='works.php'>" . ui_icon('hall', 24) . '<span>' . e($w) . '<small>Paid for part of it</small></span></a>';
    }
    // the few rules travel with it, because the profile page has its own stylesheet
    return $out === '' ? '' : "<style>.pf-line{display:flex;flex-wrap:wrap;gap:6px 26px;margin:0 0 18px}.pf-line a{display:flex;align-items:center;gap:10px;min-height:44px;color:var(--ink)!important;font-weight:600}.pf-line small{display:block;color:var(--mute);font-weight:400}.pf-line .ic{color:var(--acc)}</style><div class='pf-line'>{$out}</div>";
}

bonus_provide('family_bonus', 'Your family', 'family.php');
