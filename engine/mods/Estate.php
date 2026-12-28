<?php
declare(strict_types=1);

/**
 * LMCodes: your house. The house is what the estate agent sold you (estate.php); its rooms are Your Place (Hideout.php), and
 * what stands in them is your rooms upstairs (Loft.php). This is the rest of it: the vault in the cellar, and what keeps
 * people out of it. house.php is the front of all four. Break-ins are in EstateBreak.php and the drawings in EstateArt.php.
 *
 *     estate_of($userid)           their vault and security as a row, zeros for somebody who has bought nothing
 *     estate_rating($e, $guards)   how hard the house is to get into, 0 to 100
 *     estate_word($rating)         the same in words
 *
 * THE VAULT holds far more than the wall safe, and unlike the wall safe it can be broken into. Against the bank: the bank costs
 * $50,000 to open and up to $3,000 each time, and nobody can ever rob it. A vault costs a good deal more to buy, nothing to use,
 * pays no interest, and is where a loan shark's men cannot go. So a player with money and no wish for trouble uses the bank, and
 * loses nothing by it. A vault that is replaced goes in part exchange at MCC_ESTATE_PART_EX percent. All of it is a sink: from
 * nothing to the last vault and every lock is $50m, with $0.9m of that for the first two vaults and the first two grades of the rest.
 *
 * What is bought here belongs to the player and not to the house: the men bring it along. A vault that is too big for a smaller
 * house keeps what is in it and takes no more.
 */
/** Holds, price, the will bar of the smallest house with a cellar for it, name, line. */
/** From this will bar a house is a great one: the city never lets one, and buying it is news (estate.php). */
const MCC_GREAT_HOUSE = 5400;
const MCC_VAULTS = [
    1 => [1000000, 60000, 220, 'Floor safe', 'Under a rug that is not fooling anybody.'],
    2 => [5000000, 350000, 450, 'Strongroom door', 'Green paint, brass bolts, and one key that you must not lose.'],
    3 => [25000000, 1800000, 850, 'Steel vault', 'It came down the street on a wagon, and everybody saw.'],
    4 => [100000000, 9000000, 1430, 'Time-lock vault', 'It will not open before nine for anybody. That includes you, says the leaflet.'],
    5 => [500000000, 40000000, 2500, 'The bank\'s own', 'The bank bought a new one. This is the old one. They do not like to talk about it.'],
    6 => [2500000000, 150000000, 5400, 'Bullion room', 'It has its own lift, and the lift has its own guard.'],
    7 => [15000000000, 600000000, 7000, 'Private mint', 'Cut into the rock. Whoever drew the plans has been given a very nice pension, a long way off.'],
];
const MCC_ESTATE_PART_EX = 50;
/** What keeps people out: name, icon, points for each grade, [price, name, line] by grade. A second grade needs a will bar of 320, a third 850. */
const MCC_ESTATE_GUARD = [
    'locks' => ['Locks', 'lock', 12, [[8000, 'New locks', 'Two bolts and a chain.'], [60000, 'Good locks', 'A Swiss cylinder, and a letterbox nobody can get a hand through.'], [400000, 'Hollis & Crane locks', 'The locksmith asked to be driven home by a different road.']]],
    'alarm' => ['Alarm', 'bell', 8, [[15000, 'A bell on a wire', 'It rings. Somebody may come.'], [120000, 'An alarm', 'It rings at the police station too.'], [700000, 'Floor plates', 'It rings at the police station, and nobody in the house hears a thing.']]],
    'camera' => ['Cameras', 'eye', 5, [[20000, 'A box camera', 'One picture a night, of somebody\'s hat.'], [150000, 'A camera with a motor', 'Four pictures a minute.'], [900000, 'Cameras', 'Every side of the house, and a man in a van who watches.']]],
    'dog' => ['Dog', 'paw', 5, [[10000, 'A terrier', 'Hates everybody the same.'], [70000, 'A guard dog', 'Does not bark first.'], [350000, 'Two of them', 'They take turns sleeping.']]],
    'lights' => ['Walls and lights', 'lamp', 3, [[12000, 'A lamp over the yard', 'Nowhere to stand.'], [90000, 'Lamps and a wall', 'With glass along the top.'], [500000, 'A wall worth the name', 'Birds do not sit on it.']]],
    'panic' => ['Panic room', 'shield', 5, [[1500000, 'A panic room', 'Steel, a telephone, and tinned peaches. Half of what is in the vault is really in here.']]],
];
const MCC_ESTATE_GRADE_WILL = [1 => 0, 2 => 320, 3 => 850];
const MCC_ESTATE_PANIC_WILL = 1200;
const MCC_ESTATE_WORDS = [0 => 'The door sticks. That is all it does', 12 => 'A burglar would call it a start', 28 => 'Somebody would have to mean it', 45 => 'A hard house', 65 => 'They talk about it in prison', 85 => 'Nobody sane'];

function estate_of(int $userid, bool $lock = false): array
{
    global $db;
    if ($lock) {
        $db->run('INSERT IGNORE INTO `v4_estate` (`userid`) VALUES (?)', [$userid]);
    }
    $e = $db->row('SELECT * FROM `v4_estate` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]);
    return array_map('intval', $e ?? ['userid' => $userid, 'vault' => 0, 'cash' => 0, 'locks' => 0, 'alarm' => 0, 'camera' => 0, 'dog' => 0, 'lights' => 0, 'panic' => 0, 'quiet_until' => 0]);
}

/** Who is standing guard at a house, from the bodyguards' own part of the game if there is one: [['id', 'name', 'grade', 'loyal', 'awake'], ...]. */
function estate_guards(int $userid): array
{
    return function_exists('minders_at_house') ? array_slice(minders_at_house($userid), 0, 3) : [];
}

/** The best guard who is awake, 0 to 5. */
function estate_watch(array $guards): int
{
    return $guards ? max(array_map(fn (array $g): int => $g['awake'] ? (int)$g['grade'] : 0, $guards)) : 0;
}

function estate_rating(array $e, array $guards = [], int $door = 0): int
{
    $n = $door + 3 * estate_watch($guards);
    foreach (MCC_ESTATE_GUARD as $k => $g) {
        $n += $g[2] * (int)$e[$k];
    }
    return min(100, $n);
}

function estate_word(int $rating): string
{
    $word = '';
    foreach (MCC_ESTATE_WORDS as $from => $say) {
        $word = $rating >= $from ? $say : $word;
    }
    return $word;
}

/** The house a player owns, by its will bar: their own one, even while they live at their spouse's. */
function estate_will(int $userid, bool $lock = false): int
{
    global $db;
    $will = (int)$db->value('SELECT `maxwill` FROM `users` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]);
    $own = $db->value('SELECT `own_will` FROM `v3_spouses` WHERE `userid` = ? AND `own_will` IS NOT NULL', [$userid]);
    return $own !== null ? (int)$own : $will;
}

/** One change to a player's house, with the player and then the house locked. $work gets the row and the will bar, and returns null or why not. */
function estate_change(int $userid, callable $work): ?string
{
    global $db;
    $why = null;
    $db->attempt(function () use ($userid, $work, &$why): bool {
        $will = estate_will($userid, true);
        $why = $work(estate_of($userid, true), $will);
        return $why === null;
    });
    return $why;
}

/** What the next vault costs a player who has this one. */
function estate_vault_price(int $have): int
{
    return isset(MCC_VAULTS[$have + 1]) ? MCC_VAULTS[$have + 1][1] - ($have > 0 ? intdiv(MCC_VAULTS[$have][1] * MCC_ESTATE_PART_EX, 100) : 0) : 0;
}

/** Put in the next vault. $from is the one the player saw. */
function estate_buy_vault(int $userid, int $from): ?string
{
    global $db;
    return estate_change($userid, function (array $e, int $will) use ($db, $userid, $from): ?string {
        if ($e['vault'] !== $from) {
            return 'That has been done already.';
        }
        $next = MCC_VAULTS[$from + 1] ?? null;
        if ($next === null) {
            return 'There is no bigger one. This one came out of a bank.';
        }
        if ($will < $next[2]) {
            return 'The cellar here will not take it. It wants a house with a will bar of ' . number_format($next[2]) . '.';
        }
        $cost = estate_vault_price($from);
        if (!wallet_take($userid, 'money', $cost)) {
            return 'It costs ' . money_formatter($cost) . ' and you do not have that on you.';
        }
        return $db->exec('UPDATE `v4_estate` SET `vault` = `vault` + 1 WHERE `userid` = ? AND `vault` = ?', [$userid, $from]) === 1 ? null : 'That has been done already.';
    });
}

/** Put in the next grade of something that keeps people out. */
function estate_install(int $userid, string $what, int $from): ?string
{
    global $db;
    if (!isset(MCC_ESTATE_GUARD[$what])) {
        return 'Nobody sells that.';
    }
    return estate_change($userid, function (array $e, int $will) use ($db, $userid, $what, $from): ?string {
        if ($e[$what] !== $from) {
            return 'That has been done already.';
        }
        $next = MCC_ESTATE_GUARD[$what][3][$from] ?? null;
        if ($next === null) {
            return 'It does not get better than that.';
        }
        $need = estate_needs($what, $from + 1);
        if ($will < $need) {
            return 'Not in this house. It wants one with a will bar of ' . number_format($need) . '.';
        }
        if (!wallet_take($userid, 'money', $next[0])) {
            return 'It costs ' . money_formatter($next[0]) . ' and you do not have that on you.';
        }
        // $what is a key of the list above
        return $db->exec("UPDATE `v4_estate` SET `{$what}` = `{$what}` + 1 WHERE `userid` = ? AND `{$what}` = ?", [$userid, $from]) === 1 ? null : 'That has been done already.';
    });
}

function estate_needs(string $what, int $grade): int
{
    return $what === 'panic' ? MCC_ESTATE_PANIC_WILL : MCC_ESTATE_GRADE_WILL[$grade];
}

/** Money into the vault or out of it. Out always works, whatever house it is standing in. */
function estate_money(int $userid, int $amount, bool $in): ?string
{
    global $db;
    if ($amount < 1) {
        return 'How much?';
    }
    return estate_change($userid, function (array $e, int $will) use ($db, $userid, $amount, $in): ?string {
        if (!$in) {
            return $db->exec('UPDATE `v4_estate` SET `cash` = `cash` - ? WHERE `userid` = ? AND `cash` >= ?', [$amount, $userid, $amount]) === 1 && wallet_give($userid, 'money', $amount) ? null : 'There is not that much in there.';
        }
        if ($e['vault'] < 1) {
            return 'You need a vault first.';
        }
        [$holds, , $need] = MCC_VAULTS[$e['vault']];
        if ($will < $need) {
            return 'The vault does not fit this house. It is in the yard with a sheet over it. You can empty it, not fill it.';
        }
        if ($amount > $holds - $e['cash']) {
            return 'It holds ' . money_formatter($holds) . ', and there is ' . money_formatter($e['cash']) . ' in it.';
        }
        return wallet_take($userid, 'money', $amount) && $db->exec('UPDATE `v4_estate` SET `cash` = `cash` + ? WHERE `userid` = ?', [$amount, $userid]) === 1 ? null : 'You do not have that much on you.';
    });
}

/** The way about the house, over every page of it. $here is the page we are on. */
function estate_tabs(string $here): string
{
    $o = '';
    foreach (['house.php' => ['home', 'The house'], 'home.php' => ['key', 'Rooms'], 'loft.php' => ['lamp', 'Furniture'], 'house.php?at=vault' => ['vault', 'Vault'], 'house.php?at=guard' => ['shield', 'Security'], 'deeds.php' => ['book', 'Deeds'], 'estate.php' => ['map', 'Move house']] as $to => [$icon, $name]) {
        $o .= "<a href='{$to}'" . ($to === $here ? " class='on' aria-current='page'" : '') . '>' . ui_icon($icon, 18) . " {$name}</a>";
    }
    return "<nav class='tabs es-tabs' aria-label='Your house'>{$o}</nav>";
}

/** What a house of this size has room for, in one line. */
function estate_comes_with(int $will): string
{
    $rooms = hide_rooms($will);
    $vault = 0;
    foreach (MCC_VAULTS as $n => $v) {
        $vault = $will >= $v[2] ? $n : $vault;
    }
    return "{$rooms} rooms, " . ($vault > 0 ? 'a cellar for a vault of ' . money_formatter(MCC_VAULTS[$vault][0]) : 'no cellar');
}
