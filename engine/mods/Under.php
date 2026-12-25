<?php
declare(strict_types=1);

/**
 * The Underground: a descent through the old tunnels under each city, and the museum that wants what is down there.
 *
 * Each step down shows two or three ways on. What is behind each is already settled and stays on the server; the
 * player gets two of its three signs (sound, smell, draught). A sign is honest evidence, not a promise: the field
 * guide on the page gives the real odds, worked out from the same table that places the dangers.
 *
 * What makes it a decision:
 *  - Oil. A step burns 1 (2 for a long way) and the walk out burns one for every two levels. Each oil you are short
 *    costs a find dropped in the dark and a knock.
 *  - Kit. There are four dangers and room for two tools. A tool answers its danger once, and places with a danger in
 *    them hold more, so the right tool turns a warning sign into an invitation.
 *  - Trouble. Each day each city has one danger twice as common as usual, and better finds behind it.
 *  - The bag is only yours when you walk out. Three knocks and you are carried out without it, and it lies there with
 *    your name on it for somebody else to come across (engine/mods/Lost.php).
 *
 * What it pays (tools, oil and sales of spare relics counted, three trips a day played sensibly; measured by
 * tests/v4/under_odds.php): about $1,000 a day for each of the player's levels, up to level 50. That is some $5,000
 * a day at level 5, $20,000 at level 20 and $50,000 at level 50: between a third and a half of a day's missions.
 * Any dollars quoted above were measured before the pay below level 25 came down (ordinary_day() in Payday.php): there it is less
 * now, by up to two fifths. tools/dev/income.php adds up the whole game.
 */
require_once __DIR__ . '/Payday.php';
const MCC_UNDER_TRIPS = 3;                 // descents a day
const MCC_UNDER_OIL = 10;                  // in the lamp at the top...
const MCC_UNDER_CAN = 4;                   // ...and in the spare can, for those who buy one
const MCC_UNDER_OIL_MAX = 16;
const MCC_UNDER_BOTTOM = 12;               // levels
const MCC_UNDER_KNOCKS = 3;                // and you are out
const MCC_UNDER_POCKETS = 2;               // tools a player can carry
const MCC_UNDER_FEE = 60;                  // these are multiplied by the player's level (up to 50): the lamp and the man with the key...
const MCC_UNDER_CAN_PRICE = 110;           // ...the spare can...
const MCC_UNDER_SCRAP = [80, 8];           // ...and scrap: this, plus this times the depth squared
const MCC_UNDER_SCRAP_CAP = 50;
/** tool => [name, the danger it answers, price times level, what it does] */
const MCC_UNDER_TOOLS = [
    'mask' => ['Gas mask', 'gas', 70, 'Bad air, once. After that the filter is a sock.'],
    'rope' => ['Rope and hook', 'drop', 70, 'One rotten floor. You go down it instead of through it.'],
    'boots' => ['Waders', 'water', 70, 'One flood, up to the chest. They leak after.'],
    'gin' => ['Bottle of gin', 'company', 70, 'Whoever lives there gets the bottle. You get the room.'],
];
/** danger => [name, today's trouble in words, what happens without the tool (three of them), what happens with it] */
const MCC_UNDER_DANGERS = [
    'gas' => ['Bad air', 'The gas main is weeping. Bad air is twice as common today, and few people have been brave about it.',
        ['The lamp goes blue, which is pretty, and then you are on your knees, which is not.', 'You sit down for a moment. You wake with a headache the shape of a brick.', 'The air here has been used before. You crawl out the far side.'],
        'You put the mask on and walk through air that has killed better-dressed people.'],
    'drop' => ['Rotten floor', 'They are digging up the street again. Rotten floors are twice as common today, and some have only just opened.',
        ['The floor holds your left foot. It has no opinion on your right.', 'Planks, then no planks, then the level below, faster than planned.', 'You put your weight on it. It hands it straight back.'],
        'You hook the rope, go down hand over hand, and look at the hole you did not fall through.'],
    'water' => ['Flood', 'Rain since morning. Floods are twice as common today, and water moves things that were well hidden.',
        ['The water is at your ankles, and then it is making conversation with your chin.', 'A door gives. Behind it was a week of rain, waiting.', 'You are swept some way in a direction you had not chosen.'],
        'The waders come up to your chest and the water comes up to the waders. Honours even.'],
    'company' => ['Company', 'The mission on the corner has shut. Twice as many people live down there today, and they have collected things.',
        ['Somebody lives here. They explain this to you with a shovel.', 'You say you are only passing through. So, they say, was the last one.', 'Four men, one lantern, and a card game you have just interrupted.'],
        'You hold out the bottle. Nobody says a word. Somebody moves their chair so you can get by.'],
];
/**
 * How likely each sign is, in percent, for what is there: '' is no danger. Each row adds up to 100. The last sign of
 * smell, 'old', also leans towards relics (see under_sign()).
 */
const MCC_UNDER_SIGNS = [
    'sound' => [
        'quiet' => ['' => 52, 'gas' => 24, 'drop' => 12, 'water' => 8, 'company' => 14],
        'hiss' => ['' => 8, 'gas' => 58, 'drop' => 6, 'water' => 14, 'company' => 4],
        'creak' => ['' => 14, 'gas' => 6, 'drop' => 62, 'water' => 8, 'company' => 14],
        'drip' => ['' => 18, 'gas' => 8, 'drop' => 14, 'water' => 64, 'company' => 8],
        'voices' => ['' => 8, 'gas' => 4, 'drop' => 6, 'water' => 6, 'company' => 60],
    ],
    'smell' => [
        'dust' => ['' => 42, 'gas' => 10, 'drop' => 44, 'water' => 6, 'company' => 12],
        'eggs' => ['' => 6, 'gas' => 60, 'drop' => 6, 'water' => 14, 'company' => 6],
        'river' => ['' => 16, 'gas' => 14, 'drop' => 14, 'water' => 62, 'company' => 8],
        'smoke' => ['' => 10, 'gas' => 6, 'drop' => 8, 'water' => 6, 'company' => 62],
        'old' => ['' => 26, 'gas' => 10, 'drop' => 28, 'water' => 12, 'company' => 12],
    ],
    'draught' => [
        'steady' => ['' => 54, 'gas' => 8, 'drop' => 16, 'water' => 16, 'company' => 22],
        'dead' => ['' => 14, 'gas' => 60, 'drop' => 8, 'water' => 12, 'company' => 14],
        'below' => ['' => 14, 'gas' => 12, 'drop' => 60, 'water' => 14, 'company' => 6],
        'wet' => ['' => 10, 'gas' => 10, 'drop' => 10, 'water' => 52, 'company' => 6],
        'warm' => ['' => 8, 'gas' => 10, 'drop' => 6, 'water' => 6, 'company' => 52],
    ],
];
/** sign => [short name for the field guide, three ways of putting it] */
const MCC_UNDER_WORDS = [
    'quiet' => ['Nothing', ['Nothing at all', 'Your own boots, coming back', 'Quiet, the ordinary kind']],
    'hiss' => ['A hiss', ['A thin hiss', 'Something whistling through its teeth', 'A steady hiss, low down']],
    'creak' => ['Creaking timber', ['Timber, complaining', 'A creak, and then a longer one', 'Wood, taking a weight badly']],
    'drip' => ['Dripping', ['Dripping, a lot of it', 'Water, talking to itself', 'Drips, close together']],
    'voices' => ['Voices', ['A cough, politely stifled', 'Low voices, or pipes', 'Somebody humming, flat']],
    'dust' => ['Dust', ['Brick dust', 'Dry dust', 'Dust and old mortar']],
    'eggs' => ['Bad eggs', ['Bad eggs', 'Struck matches', 'Somebody else&#039;s breakfast, long ago']],
    'river' => ['The river', ['The river, in a bad mood', 'Wet dog, no dog', 'Mud and weed']],
    'smoke' => ['Smoke and cooking', ['Cheap tobacco', 'Onions, frying', 'Woodsmoke']],
    'old' => ['Old paper', ['Old paper', 'Camphor and velvet', 'A locked drawer, opened']],
    'steady' => ['Steady', ['Steady on your face', 'A fair, even breeze', 'Moving, going somewhere']],
    'dead' => ['Dead air', ['None. The flame stands straight up', 'Dead air', 'Not a breath of it']],
    'below' => ['From below', ['Cold, and from below', 'Coming up through the floor', 'Up your trouser leg']],
    'wet' => ['Wet', ['Damp, and pushing', 'Wet enough to drink', 'Comes in gusts, with spray']],
    'warm' => ['Warm', ['Warm, like a kitchen', 'Warm, on and off, like breath', 'A stove&#039;s worth of heat']],
];
const MCC_UNDER_SENSES = ['sound' => ['Sound', 'sound'], 'smell' => ['Smell', 'mask'], 'draught' => ['Draught', 'flag']];
/** What a way looks like: [a drawing in under_mouth(), what it is]. The last three are long. */
const MCC_UNDER_WAYS = [
    ['arch', 'A brick culvert'], ['door', 'A door with no handle'], ['stairs', 'Stairs, mostly'], ['pipe', 'A drain you can stand in'], ['arch', 'A service arch'],
    ['door', 'A cellar door, ajar'], ['stairs', 'An iron ladderwell'], ['pipe', 'A storm pipe'],
];
const MCC_UNDER_LONG_WAYS = [['rail', 'A length of railway tunnel'], ['crawl', 'A long crawl'], ['rail', 'A tram bore, going on a bit']];
const MCC_UNDER_SCRAP_LINES = ['Copper pipe, cut to carry.', 'A cash tin. The key was in it.', 'Lead, off somebody&#039;s roof, by way of somebody else.', 'Brass fittings in a sock.', 'A wallet from before the war, still optimistic.',
    'Silver spoons, eleven. There is always one.', 'A toolbox with better tools than its owner deserved.', 'Coins in a jam jar, marked CHURCH.', 'A coat with money sewn into it, and nobody in it.', 'Telephone cable. The telephone company has people looking for this.'];
const MCC_UNDER_NOTHING_LINES = ['A room with a chair in it, facing the wall.', 'Bricks. You check behind the bricks. Bricks.', 'Somebody got here first, and swept up.', 'A crate marked FRAGILE. It was.', 'A single glove, left. You leave it.'];

/** The trouble in a city today: one of the four dangers. */
function under_trouble(int $city, ?string $day = null): string
{
    $r = crc32('under|' . $city . '|' . ($day ?? date('Y-m-d')));
    return array_keys(MCC_UNDER_DANGERS)[($r >> 4) % 4];
}

/** Oil needed to walk out from a depth. */
function under_way_out(int $depth): int
{
    return intdiv($depth + 1, 2);
}

/** Knocks a danger gives at a depth. */
function under_hurt(int $depth): int
{
    return $depth >= 8 ? 3 : ($depth >= 4 ? 2 : 1);
}

function under_energy(int $depth): int
{
    return $depth >= 5 ? 3 : 2;           // to reach this depth
}

function under_pay_level(int $level): int
{
    return pay_level($level, MCC_UNDER_SCRAP_CAP);
}

/** The chance of each danger at a depth, in percent: ['' => 62, 'gas' => 8, ...]. The one place these odds live. */
function under_odds(int $depth, string $trouble): array
{
    $any = min(72, 28 + 6 * $depth);
    $out = ['' => (float)(100 - $any)];
    foreach (array_keys(MCC_UNDER_DANGERS) as $d) {
        $out[$d] = $any * ($d === $trouble ? 2 : 1) / 5;
    }
    return $out;
}

/** One of the keys of [key => weight]. */
function under_pick(array $weights): string
{
    $scaled = array_map(fn ($w) => (int)round($w * 100), $weights);
    $n = random_int(1, max(1, array_sum($scaled)));
    foreach ($scaled as $k => $w) {
        if (($n -= $w) <= 0) {
            return (string)$k;
        }
    }
    return (string)array_key_first($weights);
}

/** The sign a place gives to one sense. A relic makes the smell of old paper likelier; nothing else is bent. */
function under_sign(string $sense, string $danger, bool $relic): string
{
    $w = [];
    foreach (MCC_UNDER_SIGNS[$sense] as $sign => $by) {
        $w[$sign] = $by[$danger] * ($relic && $sign === 'old' ? 2.5 : 1);
    }
    return under_pick($w);
}

/** What a sign means here: the chance, in percent, of each danger given that sign alone. For the field guide. */
function under_reading(string $sense, string $sign, int $depth, string $trouble): array
{
    $out = [];
    foreach (under_odds($depth, $trouble) as $danger => $chance) {
        $out[$danger] = $chance * MCC_UNDER_SIGNS[$sense][$sign][$danger];
    }
    $sum = array_sum($out);
    return array_map(fn ($v) => (int)round($v / $sum * 100), $out);
}

/** Which relic turns up at a depth under a city. Cities take turns: each is the likeliest place for some of the sets. */
function under_relic(int $depth, int $city): string
{
    static $order = [];
    if (!isset($order[$city])) {
        global $db;
        $ids = array_map('intval', array_column($db->all('SELECT `cityid` FROM `cities` ORDER BY `cityid`'), 'cityid'));
        $order[$city] = [max(0, (int)array_search($city, $ids, true)), max(1, count($ids))];
    }
    return under_pick(under_relic_weights($depth, ...$order[$city]));
}

/** How likely each relic is at a depth, next to the others, under the city that stands $at that place among $cities. */
function under_relic_weights(int $depth, int $at, int $cities): array
{
    $grades = [1 => max(2, 11 - $depth), 2 => 2 + $depth * 0.6, 3 => $depth >= 4 ? ($depth - 2.5) * 1.6 : 0];
    $w = [];
    foreach (array_keys(MCC_RELIC_SETS) as $i => $set) {
        foreach (relics_by_set()[$set] as $key) {
            $w[$key] = $grades[MCC_RELICS[$key][1]] * ($i % $cities === $at ? 4 : 1);
        }
    }
    return $w;
}

/** The sets a city is the likeliest place to find. */
function under_city_sets(int $city): array
{
    global $db;
    $ids = array_map('intval', array_column($db->all('SELECT `cityid` FROM `cities` ORDER BY `cityid`'), 'cityid'));
    $at = (int)array_search($city, $ids, true);
    return array_values(array_filter(array_keys(MCC_RELIC_SETS), fn ($k, $i) => $i % max(1, count($ids)) === $at, ARRAY_FILTER_USE_BOTH)) ?: [];
}

/** Settle what is behind the ways on from $depth: a list of two or three places. This is the secret part. */
function under_ways(int $depth, int $city, int $level, string $trouble): array
{
    $next = $depth + 1;
    if ($next > MCC_UNDER_BOTTOM) {
        return [];
    }
    $out = [];
    $used = [];
    for ($n = random_int(1, 100) <= 55 ? 3 : 2; $n > 0; $n--) {
        $long = random_int(1, 4) === 1;
        $list = $long ? MCC_UNDER_LONG_WAYS : MCC_UNDER_WAYS;
        do {
            $i = random_int(0, count($list) - 1);
        } while (isset($used[$long][$i]));
        $used[$long][$i] = true;
        $danger = under_pick(under_odds($next, $trouble));
        $rich = $danger === '' ? 1.0 : ($danger === $trouble ? 2.0 : 1.5);
        $find = $danger === ''
            ? under_pick(['none' => $long ? 12 : 30, 'scrap' => 48, 'relic' => ($long ? 14 : 8) + $next, 'oil' => 10])
            : under_pick(['none' => 6, 'scrap' => 52, 'relic' => ($danger === $trouble ? 34 : 24) + $next, 'oil' => 4]);
        $what = match ($find) {
            'scrap' => (int)round(under_pay_level($level) * (MCC_UNDER_SCRAP[0] + MCC_UNDER_SCRAP[1] * $next * $next) * $rich * ($long ? 1.5 : 1) * random_int(70, 130) / 100),
            'relic' => $next === MCC_UNDER_BOTTOM ? under_rare($city) : under_relic($next, $city),
            'oil' => 2,
            default => 0,
        };
        if ($next === MCC_UNDER_BOTTOM && $find !== 'relic') {
            [$find, $what] = ['relic', under_rare($city)];        // the bottom always has something rare in it
        }
        $signs = [];
        foreach (array_keys(MCC_UNDER_SIGNS) as $sense) {
            $sign = under_sign($sense, $danger, $find === 'relic');
            $signs[$sense] = [$sign, random_int(0, 2)];
        }
        // one find in three may be somebody's lost bag instead, if one lies near: 1 is a player's, 2 a resident's if there is no player's
        $lost = [2, 1, 1, 0, 0, 0, 0, 0, 0][random_int(0, 8)];
        $out[] = ['look' => $i, 'long' => $long, 'danger' => $danger, 'find' => $find, 'what' => $what, 'signs' => $signs, 'miss' => array_keys(MCC_UNDER_SIGNS)[random_int(0, 2)], 'lost' => $lost];
    }
    return $out;
}

/** A rare relic, from a set this city is known for if it has one. */
function under_rare(int $city): string
{
    $sets = under_city_sets($city) ?: array_keys(MCC_RELIC_SETS);
    $set = $sets[random_int(0, count($sets) - 1)];
    foreach (relics_by_set()[$set] as $key) {
        if (MCC_RELICS[$key][1] === 3) {
            return $key;
        }
    }
    return 'watch';
}

/** The player's row, unpacked, or null. $lock holds it for the length of a transaction. */
function under_row(int $userid, bool $lock = false): ?array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_under` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]);
    if ($r === null) {
        return null;
    }
    foreach (['trips', 'live', 'city', 'level', 'step', 'depth', 'oil', 'knocks', 'heard', 'best', 'out', 'lost'] as $k) {
        $r[$k] = (int)$r[$k];
    }
    $r['kit'] = $r['kit'] === '' ? [] : explode(',', $r['kit']);
    $r['ways'] = json_decode($r['ways'], true) ?: [];
    $r['bag'] = (json_decode($r['bag'], true) ?: []) + ['money' => 0, 'relics' => []];
    $r['trail'] = json_decode($r['trail'], true) ?: [];
    return $r;
}

function under_save(array $r): void
{
    global $db;
    $db->exec('UPDATE `v4_under` SET `day` = ?, `trips` = ?, `live` = ?, `city` = ?, `level` = ?, `trouble` = ?, `step` = ?, `depth` = ?, `oil` = ?, `knocks` = ?, `heard` = ?, `kit` = ?, `ways` = ?, `bag` = ?, `trail` = ?, `best` = ?, `out` = ?, `lost` = ? WHERE `userid` = ?',
        [$r['day'], $r['trips'], $r['live'], $r['city'], $r['level'], $r['trouble'], $r['step'], $r['depth'], $r['oil'], $r['knocks'], $r['heard'], implode(',', $r['kit']),
         json_encode($r['ways']), json_encode($r['bag']), json_encode($r['trail']), $r['best'], $r['out'], $r['lost'], $r['userid']]);
}

/** Trips left today. */
function under_left(?array $r): int
{
    return $r === null || $r['day'] !== date('Y-m-d') ? MCC_UNDER_TRIPS : max(0, MCC_UNDER_TRIPS - $r['trips']);
}

function under_kit_price(array $kit, bool $can, int $level): int
{
    $each = MCC_UNDER_FEE + ($can ? MCC_UNDER_CAN_PRICE : 0);
    foreach ($kit as $k) {
        $each += MCC_UNDER_TOOLS[$k][2];
    }
    return $each * under_pay_level($level);
}

/** Go down. $kit is up to two tools. Null when you are on your way, or why not. */
function under_enter(int $userid, array $kit, bool $can): ?string
{
    global $db;
    $kit = array_values(array_unique(array_filter($kit, fn ($k) => is_string($k) && isset(MCC_UNDER_TOOLS[$k]))));
    if (count($kit) > MCC_UNDER_POCKETS) {
        return 'You have two pockets that matter. Take two tools or fewer.';
    }
    $db->run("INSERT IGNORE INTO `v4_under` (`userid`, `day`, `ways`, `bag`, `trail`) VALUES (?, '2000-01-01', '[]', '[]', '[]')", [$userid]);
    $why = null;
    $db->attempt(function () use ($db, $userid, $kit, $can, &$why) {
        $r = under_row($userid, true);
        $u = $db->row('SELECT `level`, `location` FROM `users` WHERE `userid` = ?', [$userid]);
        if ($r === null || $u === null || $r['live'] === 1) {
            $why = 'You are already down there.';
            return false;
        }
        if (under_left($r) < 1) {
            $why = 'Your lungs have had three trips today. The tunnels will be there tomorrow.';
            return false;
        }
        if (lost_held($userid) !== null) {
            $why = 'The man at the grating is standing on it. He wants to know about that bag first.';
            return false;
        }
        $price = under_kit_price($kit, $can, (int)$u['level']);
        if (!wallet_take($userid, 'money', $price)) {
            $why = 'That comes to ' . money_formatter($price) . ', and you are short.';
            return false;
        }
        $city = (int)$u['location'];
        $today = date('Y-m-d');
        $trouble = under_trouble($city, $today);
        under_save(['day' => $today, 'trips' => $r['day'] === $today ? $r['trips'] + 1 : 1, 'live' => 1, 'city' => $city, 'level' => (int)$u['level'], 'trouble' => $trouble, 'step' => $r['step'] + 1, 'depth' => 0,
            'oil' => MCC_UNDER_OIL + ($can ? MCC_UNDER_CAN : 0), 'knocks' => 0, 'heard' => 0, 'kit' => $kit, 'ways' => under_ways(0, $city, (int)$u['level'], $trouble), 'bag' => ['money' => 0, 'relics' => []], 'trail' => []] + $r);
        return true;
    });
    return $why;
}

/**
 * Do one thing underground, once. $step is the step the player was looking at: if the trip has moved on (another
 * login, a second press) nothing happens. $act(array &$r) works on the locked row and returns the outcome, or a
 * string saying why not. Everything it does, energy included, is undone if it refuses.
 */
function under_act(int $userid, int $step, callable $act): array|string
{
    global $db;
    $out = 'You are not in the tunnels.';
    $db->attempt(function () use ($userid, $step, $act, &$out) {
        $r = under_row($userid, true);
        if ($r === null || $r['live'] !== 1) {
            return false;
        }
        if ($r['step'] !== $step) {
            $out = 'You have already moved on from there.';
            return false;
        }
        $out = $act($r);
        if (is_string($out)) {
            return false;
        }
        $r['step']++;
        under_save($r);
        return true;
    });
    return $out;
}

/** Hold still and listen: 1 oil for the third sign of every way here. */
function under_listen(int $userid, int $step): array|string
{
    return under_act($userid, $step, function (array &$r) use ($userid): array|string {
        if ($r['heard'] === 1 || !$r['ways']) {
            return 'You have heard all there is to hear.';
        }
        $free = school_listens($userid);                             // somebody who knows old walls, from the school
        if ($free < 1 || !perk_use($userid, 'school_listen', $free)) {
            if ($r['oil'] < 1) {
                return 'The lamp is dry.';
            }
            $r['oil']--;
        }
        $r['heard'] = 1;
        return ['did' => 'listen'];
    });
}

/**
 * Take a way. Returns ['did' => 'step', 'depth', 'danger', 'used' => tool or '', 'hurt', 'find', 'what', 'dead' => bool,
 * 'minutes'], or why not.
 */
function under_go(int $userid, int $step, int $way): array|string
{
    global $db;
    $out = under_act($userid, $step, function (array &$r) use ($db, $userid, $way): array|string {
        $w = $r['ways'][$way] ?? null;
        if ($w === null) {
            return 'There is no such way.';
        }
        $here = (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = ?', [$userid], 0);
        if ($here !== $r['city']) {
            return 'These tunnels are under another city.';
        }
        $burn = $w['long'] ? 2 : 1;
        if ($r['oil'] < $burn) {
            return $r['oil'] === 0 ? 'The lamp is dry. The only way now is out.' : 'There is not enough oil left for the long way.';
        }
        if (!bar_spend($userid, 'energy', under_energy($r['depth'] + 1))) {
            return 'You need ' . under_energy($r['depth'] + 1) . ' energy to go deeper. Catch your breath, or turn back.';
        }
        $r['oil'] -= $burn;
        $r['depth']++;
        $r['heard'] = 0;
        $r['best'] = max($r['best'], $r['depth']);
        $got = ['did' => 'step', 'depth' => $r['depth'], 'danger' => $w['danger'], 'used' => '', 'hurt' => 0, 'find' => $w['find'], 'what' => $w['what'], 'dead' => false, 'minutes' => 0];
        if ($w['danger'] !== '') {
            foreach ($r['kit'] as $i => $tool) {
                if (MCC_UNDER_TOOLS[$tool][1] === $w['danger']) {
                    $got['used'] = $tool;
                    array_splice($r['kit'], $i, 1);
                    break;
                }
            }
            if ($got['used'] === '') {
                $got['hurt'] = under_hurt($r['depth']);
                $got['find'] = 'none';
                $got['what'] = 0;
                $r['knocks'] += $got['hurt'];
            }
        }
        if ($got['find'] !== 'none' && $r['knocks'] < MCC_UNDER_KNOCKS && ($lost = lost_meet($r, $got['find'], $got['what'], (int)($w['lost'] ?? 0))) !== null) {
            $got['find'] = 'bag';
            $got['what'] = 0;
            $got['lost'] = $lost;
            $r['bag']['lost'] = $lost;
            $r['bag']['money'] += $lost['rest'];             // the bag took the place of that much of the scrap, and no more
        }
        $r['trail'][] = [$w['danger'], $got['used'] !== '' ? 1 : 0, $got['find']];
        if ($r['knocks'] >= MCC_UNDER_KNOCKS) {
            $got['dead'] = true;
            $got['bag'] = $r['bag'];
            $got['minutes'] = under_carried_out($r);
            $got['lies'] = $r['lies'];
            return $got;
        }
        if ($got['find'] === 'scrap') {
            $r['bag']['money'] += (int)$got['what'];
        } elseif ($got['find'] === 'relic') {
            $r['bag']['relics'][] = (string)$got['what'];
        } elseif ($got['find'] === 'oil') {
            $r['oil'] = min(MCC_UNDER_OIL_MAX, $r['oil'] + 2);
        }
        $r['ways'] = under_ways($r['depth'], $r['city'], $r['level'], $r['trouble']);
        return $got;
    });
    return $out;
}

/** Three knocks: the trip ends in hospital, and the bag stays below ($r['lies'] says what is left in it). Returns the minutes. Inside the caller's transaction. */
function under_carried_out(array &$r): int
{
    global $db;
    $minutes = max(1, bonus_apply(6 + 2 * $r['depth'], (int)$r['userid'], 'hospital_time'));
    $db->exec('UPDATE `users` SET `hp` = 1, `hospital` = GREATEST(`hospital`, ?), `hospreason` = ? WHERE `userid` = ?', [$minutes, 'Carried out of the tunnels', $r['userid']]);
    $r['lies'] = lost_fall($r);
    $r['live'] = 0;
    $r['lost']++;
    $r['ways'] = [];
    $r['bag'] = ['money' => 0, 'relics' => []];
    return $minutes;
}

/**
 * Turn back. Every oil short of the walk costs a find, chosen by the dark, and a knock. Returns ['did' => 'out',
 * 'short', 'dropped' => [...], 'money', 'relics' => [...], 'dead', 'minutes', 'depth'], or why not.
 */
function under_leave(int $userid, int $step): array|string
{
    global $db;
    $out = under_act($userid, $step, function (array &$r) use ($db, $userid): array|string {
        $here = (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = ?', [$userid], 0);
        if ($here !== $r['city']) {
            return 'These tunnels are under another city.';
        }
        $short = max(0, under_way_out($r['depth']) - $r['oil']);
        $got = ['did' => 'out', 'short' => $short, 'dropped' => [], 'money' => 0, 'relics' => [], 'dead' => false, 'minutes' => 0, 'depth' => $r['depth'], 'bag' => $r['bag']];
        $r['knocks'] += $short;
        if ($r['knocks'] >= MCC_UNDER_KNOCKS) {
            $got['dead'] = true;
            $got['minutes'] = under_carried_out($r);
            $got['lies'] = $r['lies'];
            return $got;
        }
        for ($i = 0; $i < $short; $i++) {
            $things = $r['bag']['relics'];
            if ($r['bag']['money'] > 0) {
                $things[] = 'money';
            }
            if (!$things) {
                break;
            }
            $k = random_int(0, count($things) - 1);
            $got['dropped'][] = $things[$k];
            if ($things[$k] === 'money') {
                $r['bag']['money'] = 0;
            } else {
                array_splice($r['bag']['relics'], $k, 1);
            }
        }
        lost_out($r);
        $got['money'] = $r['bag']['money'];
        $got['relics'] = $r['bag']['relics'];
        wallet_give($userid, 'money', $got['money']);
        foreach ($got['relics'] as $key) {
            relic_give($userid, $key);
        }
        $r['live'] = 0;
        $r['out']++;
        $r['ways'] = [];
        $r['bag'] = ['money' => 0, 'relics' => []];
        return $got;
    });
    if (is_array($out) && !$out['dead'] && !$out['relics'] && !empty($out['bag']['lost']['relic'])) {
        heat_add($userid, 4, 'came up from the tunnels with full pockets');
    }
    if (is_array($out) && !$out['dead'] && $out['relics']) {
        heat_add($userid, 4, 'came up from the tunnels with full pockets');
        progress_add($userid, 'relics', count($out['relics']));
        foreach ($out['relics'] as $key) {
            if (MCC_RELICS[$key][1] === 3) {
                wire_post('event', $userid, 'came up from the tunnels with ' . html_entity_decode(relic_name($key), ENT_QUOTES) . ', which is rare');
            }
        }
    }
    return $out;
}

/** Give a trip up from another city: the bag stays below. */
function under_abandon(int $userid, int $step): array|string
{
    return under_act($userid, $step, function (array &$r): array {
        $lies = lost_fall($r);
        $r['live'] = 0;
        $r['ways'] = [];
        $r['bag'] = ['money' => 0, 'relics' => []];
        return ['did' => 'abandon', 'lies' => $lies];
    });
}

/* ---- the museum ---- */

const MCC_MUSEUM_PRICES = [1 => 400, 2 => 1500, 3 => 7500];   // what the desk pays for a spare, by grade
const MCC_MUSEUM_SALES = 4;                // spares the desk buys from one player in a day
const MCC_MUSEUM_GILT = 20;                // gold to have a plaque gilded
const MCC_MUSEUM_OFFERS = 8;               // open offers one player may have out
const MCC_MUSEUM_OFFER_DAYS = 3;
const MCC_MUSEUM_MAX_PRICE = 5000000;

function relic_give(int $userid, string $key): void
{
    global $db;
    $db->run('INSERT INTO `v4_relics` (`userid`, `relic`, `qty`) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE `qty` = `qty` + 1', [$userid, $key]);
}

/** Take one loose relic. The ones on display are the museum's and cannot be taken back. */
function relic_take(int $userid, string $key): bool
{
    global $db;
    return $db->exec('UPDATE `v4_relics` SET `qty` = `qty` - 1 WHERE `userid` = ? AND `relic` = ? AND `qty` >= 1', [$userid, $key]) === 1;
}

/** Take one spare: a loose one, and not the only one of a relic that is not on display. */
function relic_take_spare(int $userid, string $key): bool
{
    global $db;
    return $db->exec('UPDATE `v4_relics` SET `qty` = `qty` - 1 WHERE `userid` = ? AND `relic` = ? AND `qty` >= 1 AND `qty` >= 2 - `shown`', [$userid, $key]) === 1;
}

/** [relic => ['qty' => loose ones held, 'shown' => on display?]] */
function relics_of(int $userid): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `relic`, `qty`, `shown` FROM `v4_relics` WHERE `userid` = ?', [$userid]) as $r) {
        if (isset(MCC_RELICS[$r['relic']])) {
            $out[$r['relic']] = ['qty' => (int)$r['qty'], 'shown' => (int)$r['shown'] === 1];
        }
    }
    return $out;
}

/**
 * Hand a relic to the museum to put on display. It leaves the player for good. Returns ['set' => finished set or '',
 * 'money', 'crystals', 'first' => bool], or why not.
 */
function museum_show(int $userid, string $key): array|string
{
    global $db;
    if (!isset(MCC_RELICS[$key])) {
        return 'The museum has never heard of it.';
    }
    $set = MCC_RELICS[$key][0];
    $out = 'You do not have one of those, or yours is already on display.';
    $db->attempt(function () use ($db, $userid, $key, $set, &$out) {
        // the player's own row is held, so two last pieces handed in together finish the set once
        $db->row('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($db->exec('UPDATE `v4_relics` SET `qty` = `qty` - 1, `shown` = 1 WHERE `userid` = ? AND `relic` = ? AND `qty` >= 1 AND `shown` = 0', [$userid, $key]) !== 1) {
            return false;
        }
        $out = ['set' => '', 'money' => 0, 'crystals' => 0, 'first' => false];
        $keys = relics_by_set()[$set];
        $have = (int)$db->value('SELECT COUNT(*) FROM `v4_relics` WHERE `userid` = ? AND `shown` = 1 AND `relic` IN (' . implode(', ', array_fill(0, count($keys), '?')) . ')', array_merge([$userid], $keys));
        if ($have === count($keys) && $db->exec('INSERT IGNORE INTO `v4_museum_sets` (`setkey`, `userid`, `at`) VALUES (?, ?, ?)', [$set, $userid, time()]) === 1) {
            [, , $money, $crystals] = MCC_RELIC_SETS[$set];
            wallet_give($userid, 'money', $money);
            wallet_give($userid, 'crystals', $crystals);
            $out = ['set' => $set, 'money' => $money, 'crystals' => $crystals, 'first' => (int)$db->value('SELECT `userid` FROM `v4_museum_sets` WHERE `setkey` = ? ORDER BY `id` LIMIT 1', [$set]) === $userid];
        }
        return true;
    });
    if (is_array($out) && $out['set'] !== '') {
        $name = html_entity_decode(MCC_RELIC_SETS[$out['set']][0], ENT_QUOTES);
        wire_post('event', $userid, $out['first'] ? "is the first to finish {$name} at the museum" : "finished {$name} at the museum");
    }
    return $out;
}

/** Sell a spare to the desk. Returns the price, or why not. A relic you have not put on display is not a spare. */
function museum_sell(int $userid, string $key): int|string
{
    global $db;
    if (!isset(MCC_RELICS[$key])) {
        return 'The museum has never heard of it.';
    }
    $price = MCC_MUSEUM_PRICES[MCC_RELICS[$key][1]];
    $why = 'You have no spare one of those.';
    $ok = $db->attempt(function () use ($db, $userid, $key, $price, &$why) {
        // a spare is any loose one if yours is on display, or any past the first if it is not
        if ($db->exec('UPDATE `v4_relics` SET `qty` = `qty` - 1 WHERE `userid` = ? AND `relic` = ? AND `qty` >= 2 - `shown`', [$userid, $key]) !== 1) {
            return false;
        }
        if (!perk_use($userid, 'museum_sale', MCC_MUSEUM_SALES)) {
            $why = 'The desk buys ' . MCC_MUSEUM_SALES . ' spares a day from any one person. It reopens tomorrow.';
            return false;
        }
        return wallet_give($userid, 'money', $price);
    });
    return $ok ? $price : $why;
}

/** Offer a relic to another player for one of theirs ($want) or for money ($price). Null when sent, or why not. */
function museum_offer(int $userid, string $to_name, string $give, string $want, int $price): ?string
{
    global $db;
    if (!isset(MCC_RELICS[$give]) || ($want !== '' && !isset(MCC_RELICS[$want]))) {
        return 'Pick a relic from the list.';
    }
    if (($want === '') === ($price === 0)) {
        return 'Ask for one relic, or for money. One or the other.';
    }
    if ($price > MCC_MUSEUM_MAX_PRICE) {
        return 'Nothing down there is worth more than ' . money_formatter(MCC_MUSEUM_MAX_PRICE) . '.';
    }
    if ($want === $give) {
        return 'That would leave you both where you started.';
    }
    $to = $db->row('SELECT `userid`, `username` FROM `users` WHERE `username` = ?', [$to_name]);
    if ($to === null || (int)$to['userid'] === $userid) {
        return $to === null ? 'There is nobody by that name.' : 'You drive a hard bargain, but not with yourself.';
    }
    $why = null;
    $ok = $db->attempt(function () use ($db, $userid, $to, $give, $want, $price, &$why) {
        $db->row('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ((int)$db->value('SELECT `qty` FROM `v4_relics` WHERE `userid` = ? AND `relic` = ?', [$userid, $give], 0) < 1) {
            $why = 'You do not have one of those to offer.';
            return false;
        }
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_museum_offers` WHERE `sender` = ? AND `receiver` > 0 AND `state` = 'open' AND `at` > ?", [$userid, time() - MCC_MUSEUM_OFFER_DAYS * 86400]) >= MCC_MUSEUM_OFFERS) {
            $why = 'You have ' . MCC_MUSEUM_OFFERS . ' offers out already. Withdraw one first.';
            return false;
        }
        if (($no = talk_blocks($userid, (int)$to['userid'])) !== null) {
            $why = $no;
            return false;
        }
        $db->insert('v4_museum_offers', ['sender' => $userid, 'receiver' => (int)$to['userid'], 'give' => $give, 'want' => $want, 'price' => $price, 'at' => time()]);
        return true;
    });
    if ($ok) {
        event_add((int)$to['userid'], museum_who($userid) . ' offers you ' . relic_name($give) . ' for ' . ($want !== '' ? 'your ' . relic_name($want) : money_formatter($price)) . ". <a href='museum.php?t=trade'>Answer at the museum</a>");
    }
    return $ok ? null : $why;
}

function museum_who(int $userid): string
{
    global $db;
    return "<a href='viewuser.php?u={$userid}'>" . e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid], 'Somebody')) . '</a>';
}

/**
 * Answer an offer: 'accept' or 'decline' by the one it was sent to, 'withdraw' by the one who sent it. An offer to nobody
 * in particular is on the swap board (MuseumBoard.php): anybody else may accept it, once. Null when done.
 */
function museum_answer(int $userid, int $id, string $answer): ?string
{
    global $db;
    $why = 'That offer is no longer open.';
    $done = null;
    $ok = $db->attempt(function () use ($db, $userid, $id, $answer, &$why, &$done) {
        $o = $db->row('SELECT * FROM `v4_museum_offers` WHERE `id` = ? FOR UPDATE', [$id]);
        $board = $o !== null && (int)$o['receiver'] === 0;
        if ($o === null || $o['state'] !== 'open' || (int)$o['at'] <= time() - ($board ? MCC_BOARD_DAYS : MCC_MUSEUM_OFFER_DAYS) * 86400
            || ($board && $answer === 'accept' ? (int)$o['sender'] === $userid : (int)$o[$answer === 'withdraw' ? 'sender' : 'receiver'] !== $userid)) {
            return false;
        }
        $done = $o;
        if ($answer === 'accept') {
            $from = (int)$o['sender'];
            // both players are held in the same order every time, so two swaps crossing cannot block each other
            $db->all('SELECT `userid` FROM `users` WHERE `userid` IN (?, ?) ORDER BY `userid` FOR UPDATE', [$from, $userid]);
            if (!($board ? relic_take_spare($from, $o['give']) : relic_take($from, $o['give']))) {
                $why = 'They no longer have it.';
                return false;
            }
            if ($o['want'] !== '' && !relic_take($userid, $o['want'])) {
                $why = 'You do not have a loose ' . relic_name($o['want']) . ' to give for it.';
                return false;
            }
            if ((int)$o['price'] > 0 && !wallet_send($userid, $from, 'money', (int)$o['price'])) {
                $why = 'You do not have ' . money_formatter((int)$o['price']) . ' on you.';
                return false;
            }
            relic_give($userid, $o['give']);
            if ($o['want'] !== '') {
                relic_give($from, $o['want']);
            }
        } elseif (!in_array($answer, ['decline', 'withdraw'], true)) {
            $why = 'Accept it or decline it.';
            return false;
        }
        $db->exec('UPDATE `v4_museum_offers` SET `state` = ?, `receiver` = ? WHERE `id` = ?', [['accept' => 'accepted', 'decline' => 'declined', 'withdraw' => 'withdrawn'][$answer], $board && $answer === 'accept' ? $userid : (int)$o['receiver'], $id]);
        return true;
    });
    if ($ok && $answer !== 'withdraw') {
        event_add((int)$done['sender'], museum_who($userid) . ($answer === 'accept' ? ' took your offer: ' . relic_name($done['give']) . ' for ' . ($done['want'] !== '' ? relic_name($done['want']) : money_formatter((int)$done['price'])) . '.' : ' turned down your ' . relic_name($done['give']) . '.'));
    }
    return $ok ? null : $why;
}

/** Offers to and from a player that can still be answered. */
function museum_offers(int $userid): array
{
    global $db;
    return $db->all("SELECT `o`.*, `a`.`username` AS `from_name`, `b`.`username` AS `to_name` FROM `v4_museum_offers` AS `o` INNER JOIN `users` AS `a` ON `a`.`userid` = `o`.`sender` INNER JOIN `users` AS `b` ON `b`.`userid` = `o`.`receiver`
        WHERE (`o`.`receiver` = ? OR `o`.`sender` = ?) AND `o`.`state` = 'open' AND `o`.`at` > ? ORDER BY `o`.`id` DESC LIMIT 60", [$userid, $userid, time() - MCC_MUSEUM_OFFER_DAYS * 86400]);
}

/** Have your plaque for a set gilded, for gold. Null when done, or why not. */
function museum_gild(int $userid, string $set): ?string
{
    global $db;
    $why = 'You have no plain plaque for that.';
    $ok = $db->attempt(function () use ($db, $userid, $set, &$why) {
        if ($db->exec('UPDATE `v4_museum_sets` SET `gilt` = 1 WHERE `setkey` = ? AND `userid` = ? AND `gilt` = 0', [$set, $userid]) !== 1) {
            return false;
        }
        $why = 'Gilding costs ' . MCC_MUSEUM_GILT . ' gold.';
        return wallet_take($userid, 'crystals', MCC_MUSEUM_GILT);
    });
    return $ok ? null : $why;
}

/** Who has finished what: [set => ['count' => n, 'first' => ['userid', 'username', 'gilt', 'at'] or null, 'mine' => row or null]] */
function museum_wall(int $userid = 0): array
{
    global $db;
    $out = array_fill_keys(array_keys(MCC_RELIC_SETS), ['count' => 0, 'first' => null, 'mine' => null]);
    foreach ($db->all('SELECT `s`.*, `n`.`c`, `u`.`username` FROM (SELECT `setkey`, MIN(`id`) AS `id`, COUNT(*) AS `c` FROM `v4_museum_sets` GROUP BY `setkey`) AS `n`
                       INNER JOIN `v4_museum_sets` AS `s` ON `s`.`id` = `n`.`id` LEFT JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid`') as $r) {
        if (isset($out[$r['setkey']])) {
            $out[$r['setkey']]['count'] = (int)$r['c'];
            $out[$r['setkey']]['first'] = $r;
        }
    }
    foreach ($db->all('SELECT * FROM `v4_museum_sets` WHERE `userid` = ?', [$userid]) as $r) {
        if (isset($out[$r['setkey']])) {
            $out[$r['setkey']]['mine'] = $r;
        }
    }
    return $out;
}

/** A player's plaques, for their profile, and the way into their cases. '' if they have put nothing on display. */
function museum_plaques(int $userid): string
{
    global $db;
    $rows = $db->all('SELECT `c`.`shown`, `s`.`setkey`, `s`.`gilt`, NOT EXISTS (SELECT 1 FROM `v4_museum_sets` AS `x` WHERE `x`.`setkey` = `s`.`setkey` AND `x`.`id` < `s`.`id`) AS `first`
        FROM (SELECT COUNT(*) AS `shown` FROM `v4_relics` WHERE `userid` = ? AND `shown` = 1) AS `c` LEFT JOIN `v4_museum_sets` AS `s` ON `s`.`userid` = ?', [$userid, $userid]);
    $shown = (int)($rows[0]['shown'] ?? 0);
    $mine = array_column($rows, null, 'setkey');
    $out = '';
    foreach (MCC_RELIC_SETS as $set => $s) {
        if (isset($mine[$set])) {
            $out .= "<li class='plaque" . ((int)$mine[$set]['gilt'] === 1 ? ' gilt' : '') . "'><a href='museum.php?u={$userid}#case-{$set}'>" . relic_svg(relics_by_set()[$set][4], 28) . '<span>' . $s[0] . '</span>' . ((int)$mine[$set]['first'] === 1 ? '<small>First to finish it</small>' : '') . '</a></li>';
        }
    }
    if ($shown > 0) {
        $out .= "<li class='plaque walk'><a href='museum.php?u={$userid}'><span>Walk round their cases</span><small>{$shown} of " . count(MCC_RELICS) . ' on display</small></a></li>';
    }
    // the few rules travel with the list, because the profile page has its own stylesheet
    return $out === '' ? '' : "<style>.plaques{list-style:none;display:flex;flex-wrap:wrap;gap:8px;margin:0 0 18px;padding:0}.plaque a{display:flex;align-items:center;gap:8px;min-height:44px;padding:5px 12px 5px 8px;border-radius:4px;background:#2E2E33;color:var(--ink)!important;font-weight:600}.plaque.gilt a{background:var(--acc-tint);color:var(--acc3)!important;box-shadow:inset 0 0 0 1px var(--acc2)}.plaque.walk a{padding-left:12px;background:none;box-shadow:inset 0 0 0 1px var(--line2)}.plaque small{color:var(--mute);font-weight:500}</style><ul class='plaques'>{$out}</ul>";
}
