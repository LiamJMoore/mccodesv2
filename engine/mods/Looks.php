<?php
declare(strict_types=1);

/**
 * LMCodes: what people look like. The page is looks.php; the drawing is engine/Person.php, Clothes.php and Figure.php.
 *
 * Everybody makes their own person in the studio, free, with every choice open to everybody. For a day the paint is wet and
 * changes stay free; after that a barber, an optician or a forger does them for money. Clothes are a wardrobe: some
 * everybody has, some are in a tailor's window (it changes each night, and each city has something of its own), and some
 * can only be come by. They cannot be sold or passed on, so they are never a way to move money.
 *
 * How the city takes your clothes is four small, plain effects (MCC_LOOK_AIRS), never anything in a fight.
 *
 * For other parts of the game:
 *     look_give($userid, 'club_white', 'from the house');       // a piece of clothing, once; true if they did not have it
 *     face_mark($userid, 'eye', 2 * 86400, 'the back door');    // something life did to their face, for a while
 *     look_air($userid)                                         // 'smart', 'flash', 'rough', 'quiet', or ''
 *     look_manner($userid, 'door')                              // [-1 to 2, words]: how a doorman, judge, crowd or the law takes them
 *     look_of($userid)                                          // the person, for person_svg() or figure_svg()
 *
 * Portraits are fetched by address, and the address has the time the face last changed in it. Browsers keep one for
 * MCC_PERSON_KEEP; so only faces that changed within that time need a number of their own, and those come with the
 * player's own row in engine/boot.php. A list of fifty faces asks the database nothing.
 */
require_once dirname(__DIR__) . '/Figure.php';

const MCC_LOOK_WET = 86400;                          // seconds after making a face in which changing it is free
const MCC_LOOK_TRADES = [                            // who changes what later, and what they charge: this much, and this much more a level
    'barber' => ['Barber', ['hair', 'tint', 'beard', 'brow', 'paint'], 80, 15],
    'optician' => ['Optician', ['specs'], 150, 20],
    'forger' => ['Forger, for new papers', ['skin', 'age', 'build', 'shape', 'eyes', 'iris', 'nose', 'mouth', 'scar', 'mark'], 1000, 200],
];
const MCC_LOOK_COVER = [60, 10];                     // powder over a bruise: this, and this much a level
/** How clothes are taken once they add up to MCC_LOOK_ENOUGH points and one kind leads: name, words, percent by kind of bonus. Small on purpose. */
const MCC_LOOK_ENOUGH = 5;
const MCC_LOOK_AIRS = [
    'smart' => ['Respectable', 'Judges see somebody\'s child. So do employers.', ['jail_time' => 4, 'job_pay' => 2]],
    'flash' => ['Flash', 'Crews want you along, and everybody can describe you afterwards.', ['heist_pay' => 3, 'crime_success' => -1]],
    'rough' => ['Rough', 'People hand things over sooner. Nobody gives you a desk.', ['crime_pay' => 2, 'job_pay' => -2]],
    'quiet' => ['Forgettable', 'Nobody can quite say who it was. Your boss included.', ['crime_success' => 1, 'job_pay' => -1]],
];
const MCC_LOOK_SLIP = [6, 12];                       // heat lost by walking out in a different coat and hat, and the hours before it works again
const MCC_LOOK_WINDOW = 8;                           // pieces in a tailor's window each day, besides the city's own
const MCC_LOOK_RAIL = 6;                             // and on the rail by the door: what people wear on the High Street
const MCC_LOOK_SALE = 30;                            // percent off the first of them
const MCC_LOOK_FIND = ['heist' => 15, 'found' => 4]; // chance in a hundred of a piece after a heist, and after an encounter on the streets
const MCC_LOOK_OUTFITS = 6;                          // outfits kept
const MCC_LOOK_SUN = [6, 12];                        // cities where a week gives a tan
const MCC_LOOK_TAN = [7, 5];                         // days in the sun before it shows, and days it lasts after leaving
/** Marks of life: what is said about each on the page. */
const MCC_LOOK_MARKS = ['eye' => 'A black eye', 'stitches' => 'Stitches', 'plaster' => 'A plaster', 'tan' => 'A tan', 'pale' => 'No sun for a while', 'soot' => 'Soot', 'kiss' => 'Lipstick, not yours'];
const MCC_LOOK_POWDER = ['eye', 'stitches', 'plaster', 'soot', 'kiss'];       // what powder hides

// ---- whose face has changed lately

function looks_recent_sql(): string
{
    return "SELECT CONCAT(COUNT(*), ';', IFNULL(GROUP_CONCAT(CONCAT(`x`.`u`, ':', `x`.`v`)), '')) FROM (SELECT `userid` AS `u`, `changed` AS `v` FROM `v4_looks` WHERE `changed` > ?
             UNION ALL SELECT `userid`, IF(`ends` <= ?, `ends`, `starts`) FROM `v4_look_marks` WHERE `ends` > ? AND `starts` <= ?) AS `x`";
}

function looks_recent_params(): array
{
    $now = time();
    return [$now - MCC_PERSON_KEEP - 3600, $now, $now - MCC_PERSON_KEEP - 3600, $now];
}

/** Take in what engine/boot.php fetched with the player: '2;5:1790000000,9:1790000100' and how their clothes are taken. */
function looks_boot(int $userid, string $faces, string $air): void
{
    $GLOBALS['mcc_look_air'][$userid] = $air;
    [$count, $list] = array_pad(explode(';', $faces, 2), 2, '');
    $GLOBALS['mcc_faces'] = [];
    $n = 0;
    foreach ($list === '' ? [] : explode(',', $list) as $one) {
        if (preg_match('/^(\d+):(\d{10})$/', $one, $m)) {
            $GLOBALS['mcc_faces'][(int)$m[1]] = max($GLOBALS['mcc_faces'][(int)$m[1]] ?? 0, (int)$m[2]);
            $n++;
        }
    }
    if ($n !== (int)$count) {
        $GLOBALS['mcc_faces'] = null;               // some databases cut a long answer short: ask again, properly, when a face is wanted
    }
}

/** The number in a portrait's address: when it changed, if that was lately. No query on a page that went through engine/boot.php. */
function look_version(int $userid): int
{
    global $db;
    if (!isset($GLOBALS['mcc_faces'])) {
        $GLOBALS['mcc_faces'] = [];
        if (isset($db)) {
            [$since, $now] = looks_recent_params();
            foreach ($db->all('SELECT `userid` AS `u`, `changed` AS `v` FROM `v4_looks` WHERE `changed` > ? UNION ALL SELECT `userid`, IF(`ends` <= ?, `ends`, `starts`) FROM `v4_look_marks` WHERE `ends` > ? AND `starts` <= ?', [$since, $now, $since, $now]) as $r) {
                $GLOBALS['mcc_faces'][(int)$r['u']] = max($GLOBALS['mcc_faces'][(int)$r['u']] ?? 0, (int)$r['v']);
            }
        }
    }
    return $GLOBALS['mcc_faces'][$userid] ?? MCC_PERSON_ART;
}

/** A face was changed on this page: forget what was known about it. */
function look_touched(int $userid): void
{
    unset($GLOBALS['mcc_look_rows'][$userid], $GLOBALS['mcc_look_air'][$userid]);
    $GLOBALS['mcc_faces'] = null;
}

// ---- reading

/** Fetch several people in one query, before asking for each. */
function looks_prime(array $ids): void
{
    global $db;
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn (int $id): bool => $id > 0 && !array_key_exists($id, $GLOBALS['mcc_look_rows'] ?? []))));
    if (!$ids) {
        return;
    }
    $now = time();
    $me = implode(' UNION ALL ', array_fill(0, count($ids), 'SELECT ? AS `id`'));
    foreach ($db->all("SELECT `me`.`id` AS `me`, `l`.*, (SELECT GROUP_CONCAT(`mark`) FROM `v4_look_marks` WHERE `userid` = `me`.`id` AND `starts` <= ? AND `ends` > ?) AS `marks`, " . MCC_PERSON_SEX_SQL . "
                       FROM ({$me}) AS `me` LEFT JOIN `v4_looks` AS `l` ON `l`.`userid` = `me`.`id`", [$now, $now, ...$ids]) as $r) {
        $GLOBALS['mcc_look_rows'][(int)$r['me']] = $r;
    }
}

/** A player's row of v4_looks with their marks, or null values when they have not made a face yet. */
function look_row(int $userid): array
{
    looks_prime([$userid]);
    return $GLOBALS['mcc_look_rows'][$userid] ?? [];
}

/** The person: every choice, what they wear, and what life has done to them. */
function look_of(int $userid): array
{
    return person_row($userid, look_row($userid));
}

function look_made(int $userid): bool
{
    return (int)(look_row($userid)['made'] ?? 0) > 0;
}

/** The marks on somebody's face now and those on the way: [mark => ['why', 'starts', 'ends']]. */
function face_marks(int $userid): array
{
    global $db;
    return array_column($db->all('SELECT `mark`, `why`, `starts`, `ends` FROM `v4_look_marks` WHERE `userid` = ? AND `ends` > ?', [$userid, time()]), null, 'mark');
}

/** What somebody has in the wardrobe: [piece => how they came by it]. The free ones first. */
function look_owned(int $userid): array
{
    global $db;
    $free = array_map(fn (array $c): string => '', array_filter(MCC_CLOTHES, fn (array $c): bool => $c[6] === 'free'));
    return $free + array_intersect_key(array_column($db->all('SELECT `piece`, `how` FROM `v4_wardrobe` WHERE `userid` = ? ORDER BY `got` DESC, `piece`', [$userid]), 'how', 'piece'), MCC_CLOTHES);
}

// ---- how the city takes it

/** What a set of clothes adds up to: ['air' => 'smart' or '', 'points' => ['smart' => 6, 'flash' => 2, ...]]. */
function look_sum(array $wear): array
{
    $points = array_fill_keys(array_keys(MCC_LOOK_AIRS), 0);
    foreach ($wear as $piece) {
        $c = MCC_CLOTHES[$piece] ?? null;
        if ($c !== null && $c[4] !== '') {
            $points[$c[4]] += $c[5];
        }
    }
    $most = max($points);
    $lead = array_keys($points, $most, true);
    return ['air' => $most >= MCC_LOOK_ENOUGH && count($lead) === 1 ? $lead[0] : '', 'points' => $points];
}

function look_air(int $userid): string
{
    global $db;
    return $GLOBALS['mcc_look_air'][$userid] ??= (string)$db->value('SELECT `air` FROM `v4_looks` WHERE `userid` = ?', [$userid], '');
}

/** What the clothes do, for engine/Bonus.php. No query for the player whose page it is. */
function look_bonus(int $userid, string $kind): int
{
    static $kinds = null;
    $kinds ??= array_fill_keys(array_merge(...array_values(array_map(fn (array $a): array => array_keys($a[2]), MCC_LOOK_AIRS))), true);
    return isset($kinds[$kind]) ? MCC_LOOK_AIRS[look_air($userid)][2][$kind] ?? 0 : 0;
}

/** How somebody at a door, on a bench, in a crowd or in uniform takes a player's clothes: [a number from -1 to 2, a line to say]. For other parts of the game. */
function look_manner(int $userid, string $who): array
{
    return [
        'door' => ['smart' => [1, 'The doorman nods.'], 'flash' => [2, 'The rope is up before you reach it.'], 'rough' => [-1, 'The doorman looks at your boots for a long time.'], '' => [0, 'The doorman looks past you, then lets you past him.'], 'quiet' => [0, 'The doorman forgets you while you are talking.']],
        'judge' => ['smart' => [2, 'The judge glances at your collar and puts down the heavier pen.'], 'flash' => [-1, 'The judge asks what that coat cost.'], 'rough' => [-1, 'The judge has seen you before, or somebody dressed as you.'], '' => [0, 'The judge does not look up.'], 'quiet' => [1, 'The judge has to be told which one you are.']],
        'crowd' => ['smart' => [1, 'Somebody asks you the way.'], 'flash' => [2, 'Heads turn, one after another, like windows.'], 'rough' => [0, 'They leave you a little room.'], '' => [0, 'Nobody looks twice.'], 'quiet' => [-1, 'Three people walk into you.']],
        'law' => ['smart' => [1, 'He touches his cap, then wonders why.'], 'flash' => [-1, 'He writes down the hat.'], 'rough' => [-1, 'He crosses the road, towards you.'], '' => [0, 'He looks, and goes on.'], 'quiet' => [2, 'He looks straight at you and sees a wall.']],
    ][$who][look_air($userid)] ?? [0, ''];
}

// ---- changing

/** What a tradesman charges a player of this level. */
function look_price(string $trade, int $level): int
{
    return MCC_LOOK_TRADES[$trade][2] + MCC_LOOK_TRADES[$trade][3] * max(1, $level);
}

/** Which tradesmen it takes to get from one face to another: [trade => price]. */
function look_bill(array $from, array $to, int $level): array
{
    $bill = [];
    foreach (MCC_LOOK_TRADES as $trade => [, $traits]) {
        foreach ($traits as $k) {
            if (($from[$k] ?? '') !== ($to[$k] ?? '')) {
                $bill[$trade] = look_price($trade, $level);
                break;
            }
        }
    }
    return $bill;
}

/** Only pieces that are the player's, each in its own slot. */
function look_fits(array $wear, array $owned): array
{
    $out = [];
    foreach (MCC_CLOTHES_SLOTS as $slot => $name) {
        $piece = $wear[$slot] ?? '';
        if (is_string($piece) && isset(MCC_CLOTHES[$piece], $owned[$piece]) && MCC_CLOTHES[$piece][0] === $slot) {
            $out[$slot] = $piece;
        }
    }
    return $out;
}

/** The player's own row and their look, both locked: everything that changes a look starts here. */
function look_lock(int $userid): array
{
    global $db;
    $me = $db->row('SELECT `userid`, `username`, `level`, `location` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
    return [$me, $db->row('SELECT * FROM `v4_looks` WHERE `userid` = ? FOR UPDATE', [$userid])];
}

/**
 * Save the face. The first time is free, and so are the changes of the next day; then each trade that has to do something is
 * paid. $wear is only used the first time. ['why'] when refused; ['paid', 'bill', 'first'].
 */
function look_save(int $userid, array $traits, array $wear = []): array
{
    global $db;
    $now = time();
    $out = $db->transaction(function () use ($db, $userid, $traits, $wear, $now): array {
        [$me, $row] = look_lock($userid);
        $first = (int)($row['made'] ?? 0) === 0;
        $was = person_from($userid);
        if (!$first) {
            $was = person_clean((array)json_decode((string)$row['look'], true), $was);
        }
        $new = person_clean($traits, $was);
        $plain = fn (array $p): array => array_intersect_key($p, MCC_PERSON);
        $bill = $first || $now < (int)$row['wet'] ? [] : look_bill($was, $new, (int)$me['level']);
        if (!$first && $plain($was) === $plain($new)) {
            return ['why' => 'That is the face you came in with.'];
        }
        $sum = array_sum($bill);
        if ($sum > 0 && !wallet_take($userid, 'money', $sum)) {
            return ['why' => 'That comes to ' . money_formatter($sum) . ', and you do not have it on you.'];
        }
        if ($first) {
            foreach ($was['wear'] as $piece) {                   // the clothes you were drawn in stay yours, unless they are worth stealing
                if ((int)MCC_CLOTHES[$piece][7] <= 10000 && MCC_CLOTHES[$piece][6] !== 'free') {
                    $db->run('INSERT IGNORE INTO `v4_wardrobe` (`userid`, `piece`, `got`, `how`) VALUES (?, ?, ?, ?)', [$userid, $piece, $now, 'What you came to town in']);
                }
            }
            $wear = look_fits($wear, look_owned($userid));
            $db->run('INSERT INTO `v4_looks` (`userid`, `look`, `wear`, `air`, `made`, `wet`, `changed`) VALUES (?, ?, ?, ?, ?, ?, ?)', [$userid, json_encode($plain($new)), json_encode($wear), look_sum($wear)['air'], $now, $now + MCC_LOOK_WET, $now]);
        } else {
            $db->exec('UPDATE `v4_looks` SET `look` = ?, `changed` = GREATEST(`changed` + 1, ?) WHERE `userid` = ?', [json_encode($plain($new)), $now, $userid]);
        }
        return ['why' => '', 'paid' => $sum, 'bill' => $bill, 'first' => $first];
    });
    look_touched($userid);
    return $out;
}

/** Put clothes on, and stand somewhere. Free. ['why'], or ['air', 'slipped' (heat lost by changing coat and hat)]. */
function look_dress(int $userid, array $wear, string $pose, string $place): array
{
    global $db;
    $now = time();
    $out = $db->transaction(function () use ($db, $userid, $wear, $pose, $place, $now): array {
        [, $row] = look_lock($userid);
        if ((int)($row['made'] ?? 0) === 0) {
            return ['why' => 'Make a face first. The clothes need somebody in them.'];
        }
        $was = (array)json_decode((string)$row['wear'], true);
        $wear = look_fits($wear, look_owned($userid));
        $pose = isset(MCC_POSES[$pose]) ? $pose : (string)$row['pose'];
        $place = isset(MCC_PLACES[$place]) ? $place : (string)$row['place'];
        if ($wear === $was && $pose === $row['pose'] && $place === $row['place']) {
            return ['why' => 'You are wearing that already.'];
        }
        $slip = ($was['coat'] ?? '') !== ($wear['coat'] ?? '') && ($was['hat'] ?? '') !== ($wear['hat'] ?? '') && (int)$row['slipped'] <= $now - MCC_LOOK_SLIP[1] * 3600 && heat_facts($userid)['points'] >= 1;
        $air = look_sum($wear)['air'];
        $db->exec('UPDATE `v4_looks` SET `wear` = ?, `pose` = ?, `place` = ?, `air` = ?, `slipped` = ?, `changed` = GREATEST(`changed` + 1, ?) WHERE `userid` = ?', [json_encode($wear), $pose, $place, $air, $slip ? $now : (int)$row['slipped'], $now, $userid]);
        if ($slip) {
            heat_cool($userid, MCC_LOOK_SLIP[0]);
        }
        return ['why' => '', 'air' => $air, 'slipped' => $slip];
    });
    look_touched($userid);
    return $out;
}

/** Keep what they have on under a name, or throw a kept outfit away with no name. Null, or why not. */
function look_keep(int $userid, int $n, string $name): ?string
{
    global $db;
    $name = text_clean((string)preg_replace('/\s+/', ' ', $name));
    if ($n < 1 || $n > MCC_LOOK_OUTFITS) {
        return 'There is no such hanger.';
    }
    if ($name === '') {
        return $db->exec('DELETE FROM `v4_outfits` WHERE `userid` = ? AND `n` = ?', [$userid, $n]) > 0 ? null : 'That hanger is empty.';
    }
    if (text_length($name) > 24) {
        return 'A name of 24 letters at most. It is only a hanger.';
    }
    if (strlen($name) > 160) {                    // what the column holds: an emoji takes nine of it
        return 'That many emoji and accents will not fit on a hanger. Use fewer.';
    }
    if (!look_made($userid)) {
        return 'Make a face first.';
    }
    $db->run('INSERT INTO `v4_outfits` (`userid`, `n`, `name`, `wear`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `wear` = VALUES(`wear`)', [$userid, $n, $name, (string)look_row($userid)['wear']]);
    return null;
}

/** Outfits on their hangers: [n => ['name', 'wear' => [...]]]. */
function look_outfits(int $userid): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `n`, `name`, `wear` FROM `v4_outfits` WHERE `userid` = ? ORDER BY `n`', [$userid]) as $r) {
        $out[(int)$r['n']] = ['name' => (string)$r['name'], 'wear' => (array)json_decode((string)$r['wear'], true)];
    }
    return $out;
}

// ---- the tailor

/** What hangs in the window of a city's tailor today: [piece => price]. The first is reduced; the city's own pieces are always there, last. */
function look_window(int $city, ?string $day = null): array
{
    $day ??= date('Y-m-d');
    $shop = array_keys(array_filter(MCC_CLOTHES, fn (array $c): bool => $c[6] === 'shop'));
    $r = art_random(crc32("{$day}:{$city}") & 0x7fffffff);
    $r(0, 9);
    $out = [];
    $big = 0;
    while (count($out) < MCC_LOOK_WINDOW) {                     // half of it coats and hats, so that there is always something to look at
        $piece = $shop[$r(0, count($shop) - 1)];
        $main = in_array(MCC_CLOTHES[$piece][0], ['coat', 'hat'], true);
        if (isset($out[$piece]) || ($main ? $big >= MCC_LOOK_WINDOW / 2 : count($out) - $big >= MCC_LOOK_WINDOW / 2)) {
            continue;
        }
        $big += $main ? 1 : 0;
        $out[$piece] = $out ? MCC_CLOTHES[$piece][7] : (int)(MCC_CLOTHES[$piece][7] * (100 - MCC_LOOK_SALE) / 100);
    }
    foreach (MCC_CLOTHES as $piece => $c) {
        if ($c[6] === "city:{$city}") {
            $out[$piece] = $c[7];
        }
    }
    return $out + look_rail($city, $day);
}

/** On the rail by the door: modern clothes, others each day and in each city. [piece => price] */
function look_rail(int $city, ?string $day = null): array
{
    $all = array_keys(array_filter(MCC_CLOTHES, fn (array $c): bool => $c[6] === 'street'));
    $r = art_random(crc32('rail:' . ($day ?? date('Y-m-d')) . ":{$city}") & 0x7fffffff);
    $r(0, 9);
    $out = [];
    for ($i = 0; $i < MCC_LOOK_RAIL && $all; $i++) {
        [$piece] = array_splice($all, $r(0, count($all) - 1), 1);
        $out[$piece] = MCC_CLOTHES[$piece][7];
    }
    return $out;
}

/** Buy a piece from the window of the city the player is in, for themselves or as a present. ['why'], or ['price', 'to' => name or '']. */
function look_buy(int $userid, string $piece, string $for = ''): array
{
    global $db;
    $to = null;
    if ($for !== '') {
        $to = $db->row('SELECT `userid`, `username`, `user_level` FROM `users` WHERE `username` = ? LIMIT 1', [$for]);
        if ($to === null || (int)$to['user_level'] === 0) {
            return ['why' => 'The tailor knows nobody by that name.'];
        }
        if (talk_ignores((int)$to['userid'], $userid)) {
            return ['why' => MCC_NOT_TAKING];
        }
    }
    $owner = $to === null ? $userid : (int)$to['userid'];
    $out = $db->attempt(function () use ($db, $userid, $piece, $owner, &$why, &$price, &$name): bool {
        $rows = array_column($db->all('SELECT `userid`, `username`, `location` FROM `users` WHERE `userid` IN (?, ?) ORDER BY `userid` FOR UPDATE', [$userid, $owner]), null, 'userid');
        $price = look_window((int)$rows[$userid]['location'])[$piece] ?? null;
        $name = (string)$rows[$userid]['username'];
        if ($price === null) {
            $why = 'That is not in the window here today.';
            return false;
        }
        if ($db->exec('INSERT IGNORE INTO `v4_wardrobe` (`userid`, `piece`, `got`, `how`) VALUES (?, ?, ?, ?)', [$owner, $piece, time(), $owner === $userid ? 'Bought in ' . substr(city_name((int)$rows[$userid]['location']), 0, 60) : 'A present from ' . substr($name, 0, 60)]) !== 1) {
            $why = $owner === $userid ? 'You have one already, and only one back to put it on.' : 'They have one already.';
            return false;
        }
        if (!wallet_take($userid, 'money', $price)) {
            $why = 'It is ' . money_formatter($price) . ', and you do not have it on you.';
            return false;
        }
        return true;
    });
    if (!$out) {
        return ['why' => (string)$why];
    }
    if ($owner !== $userid) {
        event_add($owner, "<a href='viewuser.php?u={$userid}'>" . e($name) . '</a> has sent you something in tissue paper: ' . e(MCC_CLOTHES[$piece][1]) . ". It is <a href='looks.php'>in your wardrobe</a>.");
    }
    return ['why' => '', 'price' => $price, 'to' => $to === null ? '' : (string)$to['username']];
}

/** Give somebody a piece of clothing, once. $how is kept with it ('from the house'). True if they did not have it. */
function look_give(int $userid, string $piece, string $how = ''): bool
{
    global $db;
    if (!isset(MCC_CLOTHES[$piece])) {
        throw new InvalidArgumentException("Not a piece of clothing: {$piece}");
    }
    if ($db->exec('INSERT IGNORE INTO `v4_wardrobe` (`userid`, `piece`, `got`, `how`) VALUES (?, ?, ?, ?)', [$userid, $piece, time(), substr($how, 0, 80)]) !== 1) {
        return false;
    }
    event_add($userid, 'Something new for your back: ' . e(MCC_CLOTHES[$piece][1]) . ". It is <a href='looks.php'>in your wardrobe</a>.");
    return true;
}

/** How a piece is come by, in words. */
function look_how(string $piece): string
{
    [$kind, $a, $b] = array_pad(explode(':', MCC_CLOTHES[$piece][6]), 3, '');
    return match ($kind) {
        'shop' => 'In a tailor\'s window, some days',
        'street' => 'On the rail by a tailor\'s door, some days',
        'city' => 'Only from the tailor in ' . city_name((int)$a),
        'count' => (MCC_PROGRESS[$a] ?? $a) . ': ' . number_format((int)$b),
        'season' => "Reach rung {$a} of a season",
        'heist' => 'Sometimes left in the van after a heist',
        'found' => 'Found on the streets, if you walk them',
        'gang' => 'A week in a gang',
        'inside' => 'An hour or more in a cell',
        'marriage' => 'Marry somebody',
        'theme' => 'Get your picture on the Society Page',
        default => '',
    };
}

/** Hand over what the player has earned and not been given: things reached before there was a wardrobe, a gang, a marriage, a season. Two or three queries, on the wardrobe page only. */
function look_catch_up(int $userid, array $ir): array
{
    $owned = look_owned($userid);
    $all = null;
    $season = null;
    $got = [];
    foreach (MCC_CLOTHES as $piece => $c) {
        if (isset($owned[$piece])) {
            continue;
        }
        [$kind, $a, $b] = array_pad(explode(':', $c[6]), 3, '');
        $ok = match ($kind) {
            'count' => (($all ??= progress_all($userid))[$a] ?? 0) >= (int)$b || ($a === 'level' && (int)$ir['level'] >= (int)$b),
            'season' => ($season ??= season_status($userid)['tier']) >= (int)$a,
            'gang' => (int)$ir['gang'] > 0 && (int)$ir['daysingang'] >= 7,
            'marriage' => once("look_wed_{$userid}", fn (): bool => marriage_spouse($userid) !== null),
            default => false,
        };
        if ($ok && look_give($userid, $piece, look_how($piece))) {
            $got[] = $piece;
        }
    }
    return $got;
}

/** A piece of one kind that the player does not have, with this chance in a hundred. */
function look_chance(int $userid, string $kind, int $chance): void
{
    if (random_int(1, 100) > $chance) {
        return;
    }
    $left = array_diff_key(array_filter(MCC_CLOTHES, fn (array $c): bool => $c[6] === $kind), look_owned($userid));
    if ($left) {
        look_give($userid, (string)array_rand($left), $kind === 'heist' ? 'Left in the van' : 'Found on the streets');
    }
}

// ---- marks of life

/** Something happened to somebody's face. $why finishes "from ...". A longer mark is never shortened. $delay puts it off (a tan). */
function face_mark(int $userid, string $mark, int $seconds, string $why = '', int $delay = 0): void
{
    global $db;
    if (!isset(MCC_LOOK_MARKS[$mark])) {
        throw new InvalidArgumentException("Not a mark: {$mark}");
    }
    $now = time();
    // one that is over starts again; one that is still there only lasts longer, and the picture need not change
    $db->run('INSERT INTO `v4_look_marks` (`userid`, `mark`, `why`, `starts`, `ends`) VALUES (?, ?, ?, ?, ?)
              ON DUPLICATE KEY UPDATE `why` = VALUES(`why`), `starts` = IF(`ends` <= ?, VALUES(`starts`), `starts`), `ends` = GREATEST(`ends`, VALUES(`ends`))', [$userid, $mark, substr($why, 0, 80), $now + $delay, $now + $delay + $seconds, $now]);
    look_touched($userid);
}

/** The attacker lost: called from fight_lose(). */
function look_beaten(int $userid, string $by): void
{
    face_mark($userid, 'eye', 86400, 'starting something with ' . $by);
}

/** Powder over whatever shows. Null, or why not; $paid is what it cost. */
function look_cover(int $userid, int &$paid = 0): ?string
{
    global $db;
    $now = time();
    $why = $db->transaction(function () use ($db, $userid, $now, &$paid): ?string {
        [$me] = look_lock($userid);
        $in = implode(', ', array_fill(0, count(MCC_LOOK_POWDER), '?'));
        if (!$db->all("SELECT `mark` FROM `v4_look_marks` WHERE `userid` = ? AND `starts` <= ? AND `ends` > ? AND `mark` IN ({$in}) FOR UPDATE", [$userid, $now, $now, ...MCC_LOOK_POWDER])) {
            return 'There is nothing on your face that powder would help.';
        }
        $price = MCC_LOOK_COVER[0] + MCC_LOOK_COVER[1] * (int)$me['level'];
        if (!wallet_take($userid, 'money', $price)) {
            return 'Powder is ' . money_formatter($price) . ', and you do not have it on you.';
        }
        $db->exec("UPDATE `v4_look_marks` SET `ends` = ? WHERE `userid` = ? AND `starts` <= ? AND `ends` > ? AND `mark` IN ({$in})", [$now, $userid, $now, $now, ...MCC_LOOK_POWDER]);
        $paid = $price;
        return null;
    });
    look_touched($userid);
    return $why;
}

/** Whoever loses a fight wakes up with something to show for it. Computer characters heal at once. */
function look_fight(array $winner, array $loser, string $how, array $result): ?string
{
    if ((int)$loser['user_level'] !== 0) {
        face_mark((int)$loser['userid'], 'eye', 2 * 86400, 'meeting ' . $winner['username']);
        if ($how === 'hospitalise') {
            face_mark((int)$loser['userid'], 'stitches', 4 * 86400, 'meeting ' . $winner['username']);
        }
    }
    return null;
}

/** What the game counts: clothes reached, clothes come by, soot, and the sun. */
function look_counted(int $userid, string $stat, int $added, int $total): void
{
    global $db;
    static $goals = null;
    if ($goals === null) {
        $goals = [];
        foreach (MCC_CLOTHES as $piece => $c) {
            if (str_starts_with($c[6], 'count:')) {
                [, $s, $n] = explode(':', $c[6]);
                $goals[$s][$piece] = (int)$n;
            }
        }
    }
    foreach ($goals[$stat] ?? [] as $piece => $n) {
        if ($total >= $n && $total - $added < $n) {
            look_give($userid, $piece, look_how($piece));
        }
    }
    if ($stat === 'heists') {
        face_mark($userid, 'soot', 6 * 3600, 'the last job');
        look_chance($userid, 'heist', MCC_LOOK_FIND['heist']);
    } elseif ($stat === 'encounters') {
        look_chance($userid, 'found', MCC_LOOK_FIND['found']);
    } elseif ($stat === 'travel') {
        $city = (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = ?', [$userid]);
        [$week, $after] = MCC_LOOK_TAN;
        $now = time();
        if (in_array($city, MCC_LOOK_SUN, true)) {
            if ($db->value("SELECT 1 FROM `v4_look_marks` WHERE `userid` = ? AND `mark` = 'tan' AND `ends` > ?", [$userid, $now + ($after + 1) * 86400]) === null) {
                face_mark($userid, 'tan', 3650 * 86400, 'a week in the sun', $week * 86400);
            }
        } else {
            $db->exec("DELETE FROM `v4_look_marks` WHERE `userid` = ? AND `mark` = 'tan' AND `starts` > ?", [$userid, $now]);
            $db->exec("UPDATE `v4_look_marks` SET `ends` = LEAST(`ends`, ?) WHERE `userid` = ? AND `mark` = 'tan' AND `ends` > ?", [$now + $after * 86400, $userid, $now]);
        }
    }
}

/**
 * A stay in a cell or on the ward shows afterwards. It hangs on the skyline's list, which is asked on every page with the
 * player's row; it writes once a stay and otherwise costs nothing. It never adds a line of its own.
 */
function look_stay(array $ir): string
{
    $id = (int)$ir['userid'];
    foreach (['jail' => 'pale', 'hospital' => 'plaster'] as $where => $mark) {
        $left = (int)$ir[$where];
        if ($left < 1) {
            unset($_SESSION["look_{$where}"]);
        } elseif (empty($_SESSION["look_{$where}"])) {
            $_SESSION["look_{$where}"] = 1;
            if ($where === 'hospital') {
                face_mark($id, 'plaster', $left * 60 + 43200, 'the ward');
            } elseif ($left >= 60) {
                face_mark($id, 'pale', $left * 60 + 2 * 86400, 'the cells');
                look_give($id, 'stripes', 'They let you keep it');
            }
        }
    }
    return '';
}

// ---- on other pages

/** Their whole length, for a profile: one picture, no query. */
function look_figure(int $userid, string $name, int $width = 260): string
{
    return "<img class='look-figure' src='" . str_replace('k=face', 'k=figure', art_face_url($userid)) . "' width='{$width}' height='" . (int)round($width * 1.6) . "' alt='" . e($name) . " at full length' loading='lazy' />";
}

/** The colours of the portrait, for drawings that dress a figure to match: ['band', 'skin', 'hair', 'coat', 'dark', 'hat', 'kind' (0 hat, 2 cap, 3 long hair, 4 short hair)]. */
function look_colours(int $userid): array
{
    return look_inks(look_of($userid));
}

/** The same from the person themselves. */
function look_inks(array $p): array
{
    $hat = clothes_piece($p['wear']['hat'] ?? '');
    $coat = clothes_piece($p['wear']['coat'] ?? 'braces') ?? clothes_piece('braces');
    $c = px_mix($coat['col'][0], '#FFFFFF', .07);
    $long = in_array($p['hair'], ['locs', 'waves', 'bob', 'veil', 'long', 'ripple', 'cloud', 'rolls', 'tail', 'braid', 'braids', 'afro'], true);
    return ['band' => $hat['col'][1] ?? '#D4AF37', 'skin' => MCC_PERSON_SKIN[$p['skin']], 'hair' => MCC_PERSON_TINT[$p['tint']], 'coat' => $c, 'dark' => px_mix($c, MCC_INK, .4), 'hat' => $hat['col'][0] ?? '#141416',
        'kind' => $hat === null ? ($long ? 3 : 4) : (in_array($hat['style'], ['cap', 'baker', 'beret', 'watch', 'peak', 'kippah', 'turban', 'cloche', 'fur'], true) ? 2 : 0)];
}

bonus_provide('look_bonus', 'What you are wearing', 'looks.php');
fight_listen('look_fight');
progress_listen('look_counted');
$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'look_stay');
