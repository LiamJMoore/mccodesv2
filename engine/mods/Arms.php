<?php
declare(strict_types=1);

/**
 * LMCodes: pieces. A weapon or a coat in the bag is one of a stack. Take it to Perpetua Grist (arms.php), have papers
 * written, and it is one of a kind: it has a maker, a rolled quality, a condition, up to three fitted parts, a name if the
 * player gives it one, and a record of who it beat and who had it before. It goes back on the stack whenever they like.
 *
 * A piece never sits in `inventory`. `users`.`equip_primary` and the other two still hold the item's number, so everything
 * that asks what a player is wearing works as it did; a row of v4_arms whose `place` is that slot says which one it is.
 *
 * WHAT IT DOES TO A FIGHT. Five traits, -5 to +5, from the kind of thing it is, its maker and its parts, reshape a blow
 * (MCC_ARMS_TRAITS says how in words, arms_shape() in numbers). They do not add up to more: whatever the traits do on a dry
 * street by day is taken off the damage again (arms_index), so there a piece is worth what the same thing off the stack is
 * worth, give or take MCC_ARMS_FINE for quality. What the player can win is the situation: the right thing in the rain, in
 * a crowded room, after dark, against armour. The most all of it together comes to is less than the next weapon on the
 * shelf. tests/v4/arms_fights.php plays the fights that prove it.
 *
 * A piece wears only in fights its owner starts: nobody can wear out your things while you are away.
 *
 * For other parts of the game, all safe to call for a player with no pieces:
 *     arms_worn($userid)              what they have on: ['equip_primary' => piece, ..., 'who' => 'porter' or '']
 *     arms_heat($userid, $points)     the heat of a fight, for how quiet they are
 *     arms_trait($userid, 'quiet')    the sum over the weapon in their main hand and their armour, -10 to 10
 *     arms_past($piece, 'took', $who, $whom, 'words')     write a line in a piece's history
 *     arms_rain($city)                whether it is raining there
 *
 * MONEY goes one way, apart from the few dollars for showing Grist what she asks to see. Somebody who fights off 35 points
 * of condition a day (a guess) pays about 3.5% of an active day at level 20 and 6% at levels 50 and 100 to keep a weapon
 * and a coat perfect, by the prices of the ready-made city and the days in tools/dev/economy.php.
 */
const MCC_ARMS_MOST = 30;                  // pieces one player can keep papers for
const MCC_ARMS_PAPERS = [30, 25];          // thousandths of its worth to have papers written, and the least it costs
const MCC_ARMS_SERVICE = [10, 10];         // thousandths of its worth to bring it from nothing to perfect, and what is always charged
const MCC_ARMS_FINE = 0.03;                // what perfect quality adds to a piece, and the worst takes off
const MCC_ARMS_TIRED = 50;                 // below this condition it starts to fail...
const MCC_ARMS_FAILS = [6, 0.05];          // ...up to this many points of failed blows, and this much off what it does
const MCC_ARMS_WEAR = [1, 3];              // condition lost in a fight you start
const MCC_ARMS_CLEAN = [8, 95];            // condition from a cleaning, one a day, and as good as that gets
const MCC_ARMS_OLD = 25;                   // wins that make it an old friend: one point surer
const MCC_ARMS_ROUGH = 22;                 // below this quality it takes two parts, not three
const MCC_ARMS_REGARD = ['eye' => 2, 'service' => 1, 'wreck' => -1, 'found' => 2, 'step' => 1, 'max' => 40];
const MCC_ARMS_FRIEND = 4;                 // points of regard for each percent off her prices, at most 10
const MCC_ARMS_EYE_PAY = 1.2;              // percent of an ordinary day (phone_day) for showing her what she asked for
const MCC_ARMS_WALL = 6;                   // hooks on the wall at home
const MCC_ARMS_SIT = [2, 5];               // percent of the will bar from an evening with each old friend on the wall, and the wins that make it one
const MCC_ARMS_NAME = 24;
const MCC_ARMS_LEGEND_FROM = [5, 4];       // the level and the regard it takes to hear about the legends
const MCC_ARMS_WORD = [2, 5];              // hours before the next word on a trail comes in
const MCC_ARMS_DEBT = [2, 4];              // days before what you did half way comes back
const MCC_ARMS_DUE = 86400;                // a holder has this long to answer a claim
const MCC_ARMS_SAFE = 3 * 86400;           // and is left in peace this long after one
const MCC_ARMS_REST = 7 * 86400;           // before the same player can claim again
const MCC_ARMS_STAKE = 5;                  // percent of an ordinary day to lodge a claim. Grist keeps it, whoever wins
const MCC_ARMS_GONE = 14 * 86400;          // a holder who stays away this long loses it to the city

/** The kinds of thing there are: [name, for a weapon or armour, traits, the shapes in engine/ItemArt.php that are one]. The first of each side is what anything unknown is. */
const MCC_ARMS_CLASSES = [
    'club' => ['club', 'weapon', ['stop' => 1, 'trust' => 2, 'reach' => -1, 'weight' => 1], 'bat nailbat club cosh crowbar spanner sledge hammer pick boathook cranehook grapnel chain knuckles glove gloves belt lambleg selfiestick breakerbar pan putter boulder foamsword'],
    'blade' => ['short blade', 'weapon', ['quiet' => 3, 'weight' => -2, 'reach' => -2, 'trust' => 1], 'knife flick razor scalpel swordcane brokenbottle'],
    'long' => ['long blade', 'weapon', ['reach' => 2, 'quiet' => 1, 'weight' => 1], 'machete cleaver sword sabre sabres rapier axe halberd billhook harpoon chainsaw trimmer'],
    'hand' => ['handgun', 'weapon', ['reach' => 1, 'quiet' => -1, 'weight' => -1], 'revolver silenced pistol derringer zipgun flare machinepistol nailgun'],
    'rifle' => ['long gun', 'weapon', ['reach' => 3, 'stop' => 1, 'quiet' => -2, 'weight' => 1], 'sawnoff shotgun riotgun rifle scoped doublerifle carbine blunderbuss harpoongun canegun bow'],
    'heavy' => ['heavy gun', 'weapon', ['stop' => 3, 'quiet' => -4, 'weight' => 3, 'reach' => 1], 'tommygun machinegun watergun puntgun cannon pompom antitank'],
    'coat' => ['coat', 'armour', ['quiet' => 1, 'weight' => -1], 'jacket leather donkey overcoat raincoat furcoat waistcoat padded jersey lifejacket apron corset fencing dinnerjacket suit boots shoes hat cap balaclava scarf puffer trenchcoat leathers knitmask bikehelmet ankleguards'],
    'vest' => ['vest', 'armour', ['stop' => 1, 'trust' => 1, 'weight' => 1], 'vest flak ballistic boilervest mailapron platecoat stabvest undervest softvest platecarrier'],
    'plate' => ['plate', 'armour', ['stop' => 3, 'weight' => 3, 'quiet' => -2, 'reach' => 1], 'breastplate platesuit turret bombsuit rescuesuit diving shield roundshield manhole helmet visorhelmet ceramicplates fullkit'],
];
const MCC_ARMS_GUNS = ['hand', 'rifle', 'heavy'];
/** Shapes that rain has never bothered. */
const MCC_ARMS_DRY = ['raincoat', 'lifejacket', 'diving', 'rescuesuit', 'harpoon', 'harpoongun', 'boathook', 'flare'];
const MCC_ARMS_SLOTS = ['equip_primary', 'equip_secondary', 'equip_armor'];
/** A legend is as strong as what a player of its holder's level usually carries (tools/dev/economy.php), so it lifts nobody off the curve: level => [weapon, armour]. */
const MCC_ARMS_CURVE = [1 => [4, 1], 5 => [13, 4], 10 => [30, 12], 15 => [52, 23], 20 => [76, 30], 25 => [91, 40], 30 => [125, 53], 40 => [135, 56], 45 => [170, 66], 50 => [186, 79], 55 => [217, 94], 60 => [222, 107],
    70 => [275, 114], 80 => [340, 134], 90 => [396, 157], 100 => [431, 170]];
/** Where a piece can find itself: rain, a crowded room, night. The first is what everything is measured against. */
const MCC_ARMS_PLACES_ORDINARY = ['rain' => false, 'in' => false, 'night' => false];

// ---- what a piece is: no database below this line until "having them"

/** 'weapon' or 'armour', or '' for something that is neither. A thing that is both is what it is better at. */
function arms_side(array $item): string
{
    $w = (int)($item['weapon'] ?? 0);
    $a = (int)($item['armor'] ?? 0);
    return $w <= 0 && $a <= 0 ? '' : ($w >= $a ? 'weapon' : 'armour');
}

function arms_class(string $shape, string $side): string
{
    static $of = null;
    if ($of === null) {
        foreach (MCC_ARMS_CLASSES as $key => [, $for, , $shapes]) {
            foreach (explode(' ', $shapes) as $s) {
                $of[$for][$s] = $key;
            }
        }
    }
    return $of[$side][$shape] ?? ($side === 'weapon' ? 'club' : 'coat');
}

/** What a thing is worth, for every price here: what a shop asks, eased off above a million. */
function arms_worth(array $item): int
{
    $worth = max(100, (int)$item['itmbuyprice'], 2 * (int)$item['itmsellprice']);
    return $worth <= 1000000 ? $worth : (int)round(1000000 * ($worth / 1000000) ** 0.7);      // the dearest things rise far faster than a day's money does
}

/** The word for a quality, and what is said of it. */
function arms_grade(int $quality): array
{
    $out = MCC_ARMS_GRADES[0];
    foreach (MCC_ARMS_GRADES as $from => $g) {
        $out = $quality >= $from ? $g : $out;
    }
    return $out;
}

/** The strength of a legend in the hands of a player of this level. */
function arms_curve(int $level, string $side): int
{
    $n = $side === 'weapon' ? 0 : 1;
    $from = 1;
    foreach (MCC_ARMS_CURVE as $at => $is) {
        if ($level <= $at) {
            return $at === $from ? $is[$n] : (int)round(MCC_ARMS_CURVE[$from][$n] + ($is[$n] - MCC_ARMS_CURVE[$from][$n]) * ($level - $from) / ($at - $from));
        }
        $from = $at;
    }
    return MCC_ARMS_CURVE[$from][$n];
}

/** A row of v4_arms joined to its item, as everything here uses it: 'side', 'class', 'shape', 'parts' => [where => key], 'owns' => [keys], 'traits', 'dry', 'worth'. */
function arms_piece(array $r): array
{
    foreach (['id', 'item', 'owner', 'spot', 'quality', 'cond', 'wins', 'born'] as $k) {
        $r[$k] = (int)$r[$k];
    }
    $legend = MCC_ARMS_LEGENDS[(string)$r['legend']] ?? null;
    $r['side'] = $legend['side'] ?? arms_side($r);
    $r['shape'] = $legend['shape'] ?? item_art_kind($r);
    $r['class'] = $legend['class'] ?? arms_class($r['shape'], $r['side']);
    $r['parts'] = [];
    foreach (array_filter(explode(',', (string)$r['fitted'])) as $key) {
        if (isset(MCC_ARMS_PARTS[$key]) && isset(MCC_ARMS_PLACES[$r['side']][MCC_ARMS_PARTS[$key][1]])) {
            $r['parts'][MCC_ARMS_PARTS[$key][1]] = $key;
        }
    }
    $r['owns'] = array_values(array_filter(explode(',', (string)$r['have'])));
    $r['traits'] = array_fill_keys(array_keys(MCC_ARMS_TRAITS), 0);
    $add = [$legend['traits'] ?? MCC_ARMS_CLASSES[$r['class']][2], $legend === null ? (MCC_ARMS_MAKERS[$r['maker']] ?? MCC_ARMS_MAKERS['none'])[1] : [], $r['wins'] >= MCC_ARMS_OLD ? ['trust' => 1] : []];
    foreach ($r['parts'] as $key) {
        $add[] = MCC_ARMS_PARTS[$key][2];
    }
    foreach ($add as $traits) {
        foreach ($traits as $t => $n) {
            $r['traits'][$t] += $n;
        }
    }
    $r['traits'] = array_map(fn (int $n): int => max(-5, min(5, $n)), $r['traits']);
    $r['dry'] = in_array($r['shape'], MCC_ARMS_DRY, true) || !empty($legend['does']['dry']) || array_filter($r['parts'], fn (string $k): bool => MCC_ARMS_PARTS[$k][6] ?? false) !== [];
    $r['worth'] = arms_worth($r);
    return $r;
}

/** How many parts it takes. */
function arms_room(array $p): int
{
    return $p['quality'] < MCC_ARMS_ROUGH && $p['legend'] === null ? 2 : 3;
}

/** What it is called, as HTML: the name it was given, or the thing itself. */
function arms_title(array $p): string
{
    return $p['name'] !== '' ? text_show($p['name']) : e($p['legend'] !== null ? MCC_ARMS_LEGENDS[$p['legend']]['name'] : $p['itmname']);
}

/** The traits put to work, before the damage is set right. 'hit' and the like are points of chance; the rest are multipliers. */
function arms_shape(array $p, array $at): array
{
    $t = $p['traits'];
    $wet = $at['rain'] && !$at['in'] && !$p['dry'];
    $reach = $at['in'] ? -$t['reach'] / 2 : $t['reach'];                   // no room to swing it, or to step back in it
    $quiet = $at['night'] && !$at['in'];
    if ($p['side'] === 'weapon') {
        $gun = in_array($p['class'], MCC_ARMS_GUNS, true);
        $trust = $t['trust'] - ($wet && $gun ? 3 : 0);
        $reach -= $wet && !$gun ? 2 : 0;                                    // a wet handle
        return ['hit' => 0.8 * $reach - 0.6 * $t['weight'], 'heavy' => 1 + 0.03 * $t['stop'] + 0.02 * $t['weight'], 'pierce' => max(-0.12, min(0.2, 0.04 * $t['stop'])),
            'crit' => max(-7, min(9, 1.4 * $t['quiet'] * ($quiet ? 1.5 : 1))), 'jam' => max(0, $gun ? 4 - 1.5 * $trust : 3 - 1.1 * $trust)];
    }
    $weight = $t['weight'] + ($wet ? ($p['class'] === 'coat' ? 2 : 1) : 0);  // it drinks
    return ['cover' => 0.6 * $reach + ($quiet ? 0.4 * $t['quiet'] : 0), 'step' => -0.5 * $weight, 'brace' => 1 - 0.03 * $t['stop'], 'close' => 0.8 * $t['trust']];
}

/**
 * What a shape is worth against the plain thing, 1 being the same: over the moves people make, between equals, against
 * armour of $ratio times the blow (26% is what the price list comes to). This is the yardstick that keeps pieces in line.
 */
function arms_index(string $side, array $m, float $ratio = 0.26): float
{
    if ($side === 'weapon') {
        $moves = 0.55 + 0.25 * $m['heavy'] + 0.2 * (1.3 + $m['crit'] / 100) / 1.3;
        return (60 + $m['hit']) / 60 * (1 - $m['jam'] / 100) * $moves * (1 - $ratio * (1 - $m['pierce'])) / (1 - $ratio) * ($m['dmg'] ?? 1);
    }
    $taken = (60 - $m['cover']) / 60 * (0.75 + 0.25 * $m['brace']) * (1.1 - $m['close'] / 100) / 1.1 * (1 - $ratio * ($m['mult'] ?? 1)) / (1 - $ratio);
    return (60 + $m['step']) / 60 / max(0.05, $taken);
}

/** What a piece does to a fight at a place: arms_shape() with 'dmg' (or, for armour, 'mult') set so that on a dry street it is worth its quality and no more, and then its condition. */
function arms_effect(array $p, array $at): array
{
    $worth = 1 + MCC_ARMS_FINE * ($p['quality'] - 50) / 50;
    $home = arms_shape($p, MCC_ARMS_PLACES_ORDINARY);
    $m = arms_shape($p, $at);
    $tired = max(0, MCC_ARMS_TIRED - $p['cond']) / MCC_ARMS_TIRED;
    if ($p['side'] === 'weapon') {
        $m['dmg'] = $worth / arms_index('weapon', $home) * (1 - MCC_ARMS_FAILS[1] * $tired);
        $m['jam'] = min(20, $m['jam'] + MCC_ARMS_FAILS[0] * $tired);
        return $m;
    }
    $bare = arms_index('armour', ['mult' => 0] + $home);                    // index = bare * 1 / (1 - ratio * mult)
    $m['mult'] = max(0.4, min(1.7, (1 - $bare / $worth) / 0.26)) * (1 - 2 * MCC_ARMS_FAILS[1] * $tired);
    return $m;
}

/** What a piece is worth in each of the places that matter, in percent of the plain thing: [words => percent]. */
function arms_fares(array $p): array
{
    $dry = MCC_ARMS_PLACES_ORDINARY;
    $out = [];
    foreach (['A dry street' => $dry, 'After dark' => ['night' => true] + $dry, 'In the rain' => ['rain' => true] + $dry, 'Indoors, in a crowd' => ['in' => true] + $dry] as $words => $at) {
        $out[$words] = (int)round(100 * arms_index($p['side'], arms_effect($p, $at)));
    }
    $m = arms_effect($p, $dry);
    if ($p['side'] === 'weapon') {
        $out['Against heavy armour'] = (int)round(100 * arms_index('weapon', $m, 0.5));
    } else {
        $out['Against heavy blows'] = (int)round(100 * arms_index('armour', $m) * (0.75 + 0.25 * $m['brace']) / $m['brace']);
    }
    return $out;
}

/** Who somebody is dressed as, as HTML, for the tale of the tape. */
function arms_who(array $kit): string
{
    return isset(MCC_ARMS_PEOPLE[$kit['who'] ?? '']) ? e(MCC_ARMS_PEOPLE[$kit['who']]['name']) : 'Nobody special';
}

/** Whether a piece is what a person (MCC_ARMS_PEOPLE) carries. */
function arms_suits(array $need, array $p): bool
{
    foreach ($need as $what => $n) {
        $ok = match (true) {
            $what === 'is' => in_array($p['class'], $n, true) || in_array($p['shape'], $n, true),
            $what === 'dry' => $p['dry'],
            isset($p['traits'][$what]) => $n >= 0 ? $p['traits'][$what] >= $n : $p['traits'][$what] <= $n,
            default => $p[$what] >= $n,
        };
        if (!$ok) {
            return false;
        }
    }
    return true;
}

/** Everybody a player could be in a weapon and armour. */
function arms_people(?array $weapon, ?array $armour): array
{
    if ($weapon === null || $armour === null) {
        return [];
    }
    return array_keys(array_filter(MCC_ARMS_PEOPLE, fn (array $who): bool => arms_suits($who['w'], $weapon) && arms_suits($who['a'], $armour) && (empty($who['same']) || ($weapon['maker'] === $armour['maker'] && $weapon['maker'] !== 'none' && $weapon['legend'] === null && $armour['legend'] === null))));
}

/**
 * The rules of the person and the legends a player has on, put together.
 *     guard, heavy    what a blow does to you while you guard, or after your heavy (engine/mods/Fight.php: 0.5 and 1.4)
 *     edge            what an edge you have earned is multiplied by         thick   the same for a critical hit on you
 *     open, wet       start with an edge; only in the rain                  steady  a strike does not spoil your aim
 *     brace           heavy blows on you
 *     heat, heist, mug, hospital, jail     percent and points, outside the ring
 */
function arms_rules(?array $weapon, ?array $armour, string $who): array
{
    $out = ['guard' => 0.5, 'heavy' => 1.4, 'edge' => 1.0, 'thick' => 1.0, 'brace' => 1.0, 'open' => 0, 'wet' => 0, 'steady' => 0, 'heat' => 0, 'heist' => 0, 'mug' => 0, 'hospital' => 0, 'jail' => 0];
    $from = [MCC_ARMS_PEOPLE[$who]['does'] ?? []];
    foreach ([$weapon, $armour] as $p) {
        $from[] = $p !== null && $p['legend'] !== null ? MCC_ARMS_LEGENDS[$p['legend']]['does'] : [];
    }
    foreach ($from as $does) {
        foreach ($does as $rule => $n) {
            if (in_array($rule, ['guard', 'heavy'], true)) {
                $out[$rule] *= $n / ['guard' => 0.5, 'heavy' => 1.4][$rule];
            } elseif (in_array($rule, ['edge', 'thick', 'brace'], true)) {
                $out[$rule] *= $n;
            } elseif (isset($out[$rule])) {
                $out[$rule] += $n;
            }
        }
    }
    return ['guard' => max(0.36, $out['guard']), 'heavy' => max(1.1, $out['heavy'])] + $out;
}

/**
 * A fighter's kit (fight_fighters() in Fight.php) with the pieces they carry in it. $pieces is [slot of the kit => piece], with
 * 'armour' for what they wear. The rules in Fight.php read what this adds, and do without it for anybody else.
 */
function arms_kit(array $kit, array $pieces, array $at, string $wish = ''): array
{
    foreach ($pieces as $slot => $p) {
        $m = arms_effect($p, $at);
        $called = ['piece' => $p['id'], 'name' => $p['name'] !== '' ? $p['name'] : ($p['legend'] !== null ? MCC_ARMS_LEGENDS[$p['legend']]['name'] : ''), 'base' => $p['legend'] !== null ? $p['shape'] : (string)preg_replace('/[^ -~]/', '', (string)$p['itmname'])];     // plain letters: the kit is kept as JSON
        if ($slot === 'armour') {
            $kit['armour'] = round(($p['legend'] !== null ? arms_curve($kit['level'], 'armour') : $kit['armour']) * $m['mult'], 2);
            $kit = ['cover' => $m['cover'], 'step' => $m['step'], 'brace' => $m['brace'], 'close' => $m['close'], 'coat' => $called] + $kit;
        } elseif (isset($kit['weapons'][$slot])) {
            $kit['weapons'][$slot][1] = $p['legend'] !== null ? arms_curve($kit['level'], 'weapon') : $kit['weapons'][$slot][1];
            $kit['weapons'][$slot][2] = $called + ['fails' => in_array($p['class'], MCC_ARMS_GUNS, true) ? 'jams' : 'slips'] + $m;
        }
    }
    $weapon = $pieces['primary'] ?? null;
    $armour = $pieces['armour'] ?? null;
    $can = arms_people($weapon, $armour);
    $who = in_array($wish, $can, true) ? $wish : ($can[0] ?? '');
    $r = arms_rules($weapon, $armour, $who);
    $kit['taken'] = ['guard' => $r['guard'], 'heavy' => $r['heavy']];
    $kit['edge'] = $r['edge'];
    $kit['thick'] = $r['thick'];
    $kit['brace'] = ($kit['brace'] ?? 1) * $r['brace'];
    $kit['steady'] = $r['steady'] > 0;
    $kit['open'] = $r['open'] > 0 || ($r['wet'] > 0 && $at['rain'] && !$at['in']) ? 1 : 0;
    $kit['who'] = $who;
    return $kit;
}

// ---- where it is

/** Whether it is raining in a city. The weather's own answer if this game has weather; if not, showers that come and go with the city and the hour. */
function arms_rain(int $city): bool
{
    if (function_exists('weather_at')) {
        return !empty(weather_at($city)['wet']);
    }
    $r = art_random($city * 7919 + intdiv(time(), 3 * 3600) * 31);
    $r(0, 9);
    return $r(0, 99) < 28;
}

/** Whether it is dark there: evening and night, and whatever else the weather calls dark. */
function arms_dark(int $city): bool
{
    return function_exists('weather_dark') ? (bool)weather_dark($city) : in_array(art_phase(), ['dusk', 'night'], true);
}

/** What kind of place a fight between these players (rows with user_level and location) is in. A house fighter is met in the tent. */
function arms_where(array $rows): array
{
    $in = count(array_filter($rows, fn (array $r): bool => (int)$r['user_level'] === 0)) > 0;
    $city = (int)(reset($rows)['location'] ?? 0);
    return ['rain' => !$in && arms_rain($city), 'in' => $in, 'night' => arms_dark($city)];
}

// ---- having them

/** SQL: a piece and its item. */
const MCC_ARMS_COLS = '`a`.*, `i`.`itmid`, `i`.`itmname`, `i`.`itmtype`, `i`.`weapon`, `i`.`armor`, `i`.`itmbuyprice`, `i`.`itmsellprice`';

/** SQL for a piece that goes to $place: the days it was carried are counted up, and a new count starts if it is carried there too (engine/mods/Gear.php). */
function arms_age_sql(string $place): string
{
    $now = time();
    return "`carried` = `carried` + IF(`since` > 0, GREATEST(0, {$now} - `since`), 0), `since` = " . (in_array($place, [...MCC_ARMS_SLOTS, 'pocket'], true) ? $now : 0);
}

/** Every piece a player has, what is worn first: [id => piece]. $any: also what is neither a weapon nor armour (Gear.php). */
function arms_list(int $userid, bool $any = false): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT ' . MCC_ARMS_COLS . " FROM `v4_arms` AS `a` INNER JOIN `items` AS `i` ON `i`.`itmid` = `a`.`item` WHERE `a`.`owner` = ? AND `a`.`place` <> 'gone' ORDER BY FIELD(`a`.`place`, 'equip_primary', 'equip_secondary', 'equip_armor', 'bag', 'wall'), `a`.`spot`, `a`.`id`", [$userid]) as $r) {
        $p = arms_piece($r);
        if ($any || $p['side'] !== '') {
            $out[$p['id']] = $p;
        }
    }
    return $out;
}

/** One of a player's pieces, or null. A keepsake (Gear.php) is null too, unless $any. */
function arms_get(int $userid, int $id, bool $lock = false, bool $any = false): ?array
{
    global $db;
    $r = $db->row('SELECT ' . MCC_ARMS_COLS . " FROM `v4_arms` AS `a` INNER JOIN `items` AS `i` ON `i`.`itmid` = `a`.`item` WHERE `a`.`id` = ? AND `a`.`owner` = ? AND `a`.`place` <> 'gone'" . ($lock ? ' FOR UPDATE' : ''), [$id, $userid]);
    $p = $r === null ? null : arms_piece($r);
    return $p === null || ($p['side'] === '' && !$any) ? null : $p;
}

/** What these players have on: [userid => [slot => piece, 'wish' => key]], with what is in their 'pocket' (Gear.php) if asked. One query. */
function arms_on(array $ids, bool $pocket = false): array
{
    global $db;
    $out = [];
    $ids = array_values(array_unique(array_map('intval', $ids)));
    if (!$ids) {
        return $out;
    }
    foreach ($db->all('SELECT ' . MCC_ARMS_COLS . ", COALESCE(`s`.`wish`, '') AS `wish` FROM `v4_arms` AS `a` INNER JOIN `items` AS `i` ON `i`.`itmid` = `a`.`item` LEFT JOIN `v4_arms_smith` AS `s` ON `s`.`userid` = `a`.`owner`
                       WHERE `a`.`owner` IN (" . implode(',', array_fill(0, count($ids), '?')) . ") AND `a`.`place` IN ('equip_primary', 'equip_secondary', 'equip_armor'" . ($pocket ? ", 'pocket'" : '') . ')', $ids) as $r) {
        $out[(int)$r['owner']]['wish'] = $r['wish'];
        $out[(int)$r['owner']][$r['place']] = arms_piece($r);
    }
    return $out;
}

/** What a player has on, and who that makes them: ['equip_primary' => piece or null, 'equip_secondary', 'equip_armor', 'who' => key or '', 'can' => keys]. Asked for once in a page load. */
function arms_worn(int $userid): array
{
    if (!isset($GLOBALS['mcc_arms_worn'][$userid])) {
        $on = arms_on([$userid])[$userid] ?? [];
        $can = arms_people($on['equip_primary'] ?? null, $on['equip_armor'] ?? null);
        $GLOBALS['mcc_arms_worn'][$userid] = $on + array_fill_keys(MCC_ARMS_SLOTS, null) + ['can' => $can, 'who' => in_array($on['wish'] ?? '', $can, true) ? $on['wish'] : ($can[0] ?? '')];
    }
    return $GLOBALS['mcc_arms_worn'][$userid];
}

function arms_forget(int $userid): void
{
    unset($GLOBALS['mcc_arms_worn'][$userid]);
}

/** One trait, over the weapon in the main hand and the armour. */
function arms_trait(int $userid, string $trait): int
{
    $on = arms_worn($userid);
    return ($on['equip_primary']['traits'][$trait] ?? 0) + ($on['equip_armor']['traits'][$trait] ?? 0);
}

/** The heat of a fight, for how quietly it was done and who by: three tenths less at best, a fifth more at worst, before the person. */
function arms_heat(int $userid, int $points): int
{
    $on = arms_worn($userid);
    $r = arms_rules($on['equip_primary'], $on['equip_armor'], $on['who']);
    return (int)max(1, round($points * (100 - max(-20, min(30, 4 * arms_trait($userid, 'quiet'))) + $r['heat']) / 100));
}

/** For a heist: quiet and light helps, loud and heavy does not. Points, -2 to 2, before the person. */
function arms_heist(int $userid): int
{
    $on = arms_worn($userid);
    if ($on['equip_primary'] === null && $on['equip_armor'] === null) {
        return 0;
    }
    return max(-2, min(2, (int)round((arms_trait($userid, 'quiet') - max(0, arms_trait($userid, 'weight'))) / 3))) + arms_rules($on['equip_primary'], $on['equip_armor'], $on['who'])['heist'];
}

/** What pieces add outside the ring, for engine/Bonus.php. One query for a player, and only for these kinds. */
function arms_bonus(int $userid, string $kind): int
{
    if ($kind === 'heist_success') {
        return arms_heist($userid);
    }
    if (!in_array($kind, ['mug_pay', 'hospital_time', 'jail_time'], true)) {
        return 0;
    }
    $on = arms_worn($userid);
    return (int)arms_rules($on['equip_primary'], $on['equip_armor'], $on['who'])[['mug_pay' => 'mug', 'hospital_time' => 'hospital', 'jail_time' => 'jail'][$kind]];
}

/** The pieces these fighters carry, put in their kits. Called by fight_fighters(), after the gang's armoury has lent what it lends. */
function arms_arm(array $rows): array
{
    $on = $rows ? arms_on(array_keys($rows)) : [];
    if (!$on) {
        return $rows;
    }
    $at = arms_where($rows);
    foreach ($on as $id => $has) {
        $r = $rows[$id];
        $pieces = [];
        foreach (['equip_primary' => ['primary', 'secondary'], 'equip_secondary' => ['secondary']] as $slot => $hands) {      // a loan moves your own weapon to the other hand
            foreach (isset($has[$slot]) ? $hands : [] as $hand) {
                if (!isset($pieces[$hand]) && (int)$r["equip_{$hand}"] === $has[$slot]['item']) {
                    $pieces[$hand] = $has[$slot];
                    break;
                }
            }
        }
        if (isset($has['equip_armor']) && (int)$r['equip_armor'] === $has['equip_armor']['item']) {
            $pieces['armour'] = $has['equip_armor'];
        }
        $rows[$id]['kit'] = arms_kit($r['kit'], $pieces, $at, (string)$has['wish']);
    }
    return $rows;
}

/** Write a line in a piece's history. */
function arms_past(int $piece, string $what, int $who = 0, int $whom = 0, string $text = ''): void
{
    global $db;
    $db->insert('v4_arms_log', ['piece' => $piece, 'at' => time(), 'what' => $what, 'who' => $who, 'whom' => $whom, 'text' => substr($text, 0, 200)]);
}

/** The history, newest first, with names. */
function arms_story(int $piece, int $limit = 14): array
{
    global $db;
    return $db->all('SELECT `l`.*, `u`.`username` AS `who_name`, `o`.`username` AS `whom_name` FROM `v4_arms_log` AS `l` LEFT JOIN `users` AS `u` ON `u`.`userid` = `l`.`who` LEFT JOIN `users` AS `o` ON `o`.`userid` = `l`.`whom` WHERE `l`.`piece` = ? ORDER BY `l`.`id` DESC LIMIT ' . max(1, min(60, $limit)), [$piece]);
}

/** One line of it in words, as HTML. */
function arms_story_line(array $l): string
{
    $name = fn (string $k): string => (int)$l[$k] > 0 ? ($l["{$k}_name"] !== null ? "<a href='viewuser.php?u={$l[$k]}'>" . e($l["{$k}_name"]) . '</a>' : 'somebody long gone') : 'somebody';
    return match ($l['what']) {
        'papers' => 'Grist wrote the papers for ' . $name('who') . '.',
        'beat' => $name('who') . ' beat ' . $name('whom') . ' with it' . ($l['text'] !== '' ? ', and ' . e($l['text']) : '') . '.',
        'given' => $name('who') . match (true) {
            (int)$l['text'] > 0 => ' sold it to ' . $name('whom') . ' for ' . money_formatter((int)$l['text']) . '.',
            $l['text'] !== '' => ' let ' . $name('whom') . ' have it, as part of a deal.',
            default => ' gave it to ' . $name('whom') . '.',
        },
        'along' => 'It was in ' . $name('who') . '&rsquo;s pocket when they beat ' . $name('whom') . '.',
        'cut' => $name('who') . ' had something cut into it.',
        'filed' => $name('who') . ' had the old words filed off.',
        'kept' => $name('who') . ' decided to keep this one.',
        'bought' => $name('who') . ' bought it' . ((int)$l['whom'] > 0 ? ' from ' . $name('whom') : ' in a shop') . '. There was a receipt.',
        'gift' => $name('whom') . ' had it before, and let ' . $name('who') . ' have it.',
        'crime' => 'Nobody can show a receipt. It is the kind of thing that comes out of &ldquo;' . e($l['text']) . '&rdquo;.',
        'nobody' => 'How ' . $name('who') . ' came by it was not asked.',
        'named' => $name('who') . ' named it.',
        'claimed' => $name('who') . ' found it.',
        'took' => $name('who') . ' won it from ' . $name('whom') . '.',
        'held' => $name('who') . ' kept it. ' . $name('whom') . ' went home without it.',
        'lost' => $name('who') . ' let it go, and it went missing.',
        default => e($l['text']),
    };
}

/** Run a change to a player's pieces with their row locked. $work returns null, or why not, and then nothing has changed. */
function arms_do(int $userid, callable $work, int ...$others): ?string
{
    global $db;
    $why = 'Nothing happened. Try again.';
    $db->attempt(function () use ($userid, $work, $others, &$why): bool {
        players_lock($userid, ...$others);
        $why = $work();
        return $why === null;
    });
    foreach ([$userid, ...$others] as $id) {
        arms_forget($id);
    }
    return $why;
}

/** A player's standing with Grist. */
function arms_smith(int $userid): array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_arms_smith` WHERE `userid` = ?', [$userid]) ?? ['regard' => 0, 'eye_day' => null, 'clean_day' => null, 'serviced' => null, 'sat_day' => null, 'found' => '', 'wish' => ''];
    return ['regard' => (int)$r['regard'], 'found' => array_values(array_filter(explode(',', $r['found'])))] + $r;
}

/** Percent off her prices for somebody she likes. */
function arms_discount(int $regard): int
{
    return min(10, intdiv($regard, MCC_ARMS_FRIEND));
}

/** Change something about a player's standing. $columns are set as given; $regard is added. Call with the player locked. */
function arms_smith_set(int $userid, array $columns, int $regard = 0): void
{
    global $db;
    $db->run('INSERT IGNORE INTO `v4_arms_smith` (`userid`) VALUES (?)', [$userid]);
    $db->exec('UPDATE `v4_arms_smith` SET `regard` = GREATEST(0, LEAST(?, CAST(`regard` AS SIGNED) + ?))' . implode('', array_map(fn (string $k): string => ", `{$k}` = ?", array_keys($columns))) . ' WHERE `userid` = ?', [MCC_ARMS_REGARD['max'], $regard, ...array_values($columns), $userid]);
}

function arms_price(int $worth, int $thousandths, int $least, int $regard): int
{
    return (int)max($least, ceil($worth * $thousandths / 1000 * (100 - arms_discount($regard)) / 100));
}

/** The bill to make a piece perfect. */
function arms_service_price(array $p, int $regard): int
{
    return $p['cond'] >= 100 ? 0 : MCC_ARMS_SERVICE[1] + (int)ceil($p['worth'] * MCC_ARMS_SERVICE[0] / 1000 * (100 - $p['cond']) / 100 * (100 - arms_discount($regard)) / 100);
}

/** Things with no papers that a player could have written up: rows of items with 'from' (bag or a slot) and 'qty'. */
function arms_plain_list(int $userid, array $pieces): array
{
    global $db;
    $in_slot = array_column(array_filter($pieces, fn (array $p): bool => in_array($p['place'], MCC_ARMS_SLOTS, true)), 'id', 'place');
    $out = [];
    foreach ($db->all("SELECT 'bag' AS `from`, SUM(`v`.`inv_qty`) AS `qty`, " . MCC_ITEM_ART_COLS . ' FROM `inventory` AS `v` INNER JOIN `items` AS `i` ON `i`.`itmid` = `v`.`inv_itemid` WHERE `v`.`inv_userid` = ? AND `v`.`inv_qty` > 0 AND (`i`.`weapon` > 0 OR `i`.`armor` > 0) GROUP BY `i`.`itmid`
                       UNION ALL SELECT `s`.`slot`, 1, ' . MCC_ITEM_ART_COLS . " FROM `users` AS `u` INNER JOIN (SELECT 'equip_primary' AS `slot` UNION ALL SELECT 'equip_secondary' UNION ALL SELECT 'equip_armor') AS `s`
                       INNER JOIN `items` AS `i` ON `i`.`itmid` = CASE `s`.`slot` WHEN 'equip_primary' THEN `u`.`equip_primary` WHEN 'equip_secondary' THEN `u`.`equip_secondary` ELSE `u`.`equip_armor` END WHERE `u`.`userid` = ? ORDER BY `from` = 'bag', `itmbuyprice` DESC", [$userid, $userid]) as $r) {
        if (!isset($in_slot[$r['from']])) {
            $out[] = $r;
        }
    }
    return $out;
}

/** Have papers written for one plain thing, from the bag or off the hook it is worn on. $got is set to the new piece's number. */
function arms_paper(int $userid, int $item, string $from, ?int &$got = null, bool $keep = false): ?string
{
    $came = gear_origin($userid, $item);
    return arms_do($userid, function () use ($userid, $item, $from, $keep, $came, &$got): ?string {
        global $db;
        $i = $db->row('SELECT `i`.* FROM `items` AS `i` WHERE `i`.`itmid` = ?', [$item]);
        if ($i === null || (arms_side($i) === '' && !$keep)) {
            return 'Grist does weapons and armour. That is neither.';
        }
        if (arms_side($i) === '' && item_effects($i)) {
            return 'That is made to be used up. Nobody keeps the bottle.';
        }
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_arms` WHERE `owner` = ? AND `place` <> 'gone'", [$userid]) >= MCC_ARMS_MOST) {
            return 'She will not write for more than ' . MCC_ARMS_MOST . ' things at a time. Put something back on the pile first.';
        }
        if ($from === 'bag') {
            if (!item_take($userid, $item, 1)) {
                return 'You do not have one of those in your bag.';
            }
        } elseif (!in_array($from, MCC_ARMS_SLOTS, true) || (int)$db->value("SELECT `{$from}` FROM `users` WHERE `userid` = ?", [$userid]) !== $item
            || $db->value('SELECT `id` FROM `v4_arms` WHERE `owner` = ? AND `place` = ?', [$userid, $from]) !== null) {
            return 'You are not wearing one of those, or it has its papers.';
        }
        $cost = arms_price(arms_worth($i), MCC_ARMS_PAPERS[0], MCC_ARMS_PAPERS[1], arms_smith($userid)['regard']);
        if (!wallet_take($userid, 'money', $cost)) {
            return 'The papers cost ' . money_formatter($cost) . ' and you do not have that on you.';
        }
        $n = random_int(1, 100);
        $maker = $n <= 3 ? 'grist' : array_keys(MCC_ARMS_MAKERS)[random_int(0, count(MCC_ARMS_MAKERS) - 2)];
        $side = arms_side($i);
        $tales = $side === '' ? MCC_GEAR_PAST : MCC_ARMS_PAST[$side];
        $cities = array_column($db->all('SELECT `cityname` FROM `cities` ORDER BY `cityid` LIMIT 40'), 'cityname') ?: ['another city'];
        $got = $db->insert('v4_arms', ['item' => $item, 'owner' => $userid, 'place' => $from, 'quality' => $side === '' ? 50 : random_int(0, 50) + random_int(0, 50), 'maker' => $side === '' ? 'none' : $maker, 'cond' => 100,
            'past' => substr(str_replace('{city}', (string)$cities[random_int(0, count($cities) - 1)], $tales[random_int(0, count($tales) - 1)]), 0, 255), 'born' => time(),
            'since' => $from === 'bag' ? 0 : time(), 'cities' => (string)(int)$db->value('SELECT `location` FROM `users` WHERE `userid` = ?', [$userid], 0)]);
        arms_past($got, $came[0], $userid, $came[1], $came[2]);
        arms_past($got, $side === '' ? 'kept' : 'papers', $userid);
        return null;
    });
}

/** Tear up the papers: the thing goes back on the stack as good as any other, once it has been put in order. */
function arms_unpaper(int $userid, int $id, int &$paid = 0): ?string
{
    return arms_do($userid, function () use ($userid, $id, &$paid): ?string {
        global $db;
        $p = arms_get($userid, $id, true, true);
        if ($p === null || $p['place'] !== 'bag') {
            return 'It has to be in your bag.';
        }
        if ($p['legend'] !== null) {
            return 'There is no pile for that to go back to.';
        }
        $paid = arms_service_price($p, arms_smith($userid)['regard']);
        if ($paid > 0 && !wallet_take($userid, 'money', $paid)) {
            return 'It has to be put in order first, and that is ' . money_formatter($paid) . '.';
        }
        $db->exec('DELETE FROM `v4_arms` WHERE `id` = ?', [$id]);
        $db->exec('DELETE FROM `v4_arms_log` WHERE `piece` = ?', [$id]);
        item_add($userid, $p['item'], 1);
        return null;
    });
}

/**
 * Empty a slot that has a piece in it: the piece goes in the bag, whole. False if what is there has no papers. Called by
 * item_equip() and item_unequip() (Bag.php) inside their transactions, which would otherwise put a plain one on the stack.
 */
function arms_clear_slot(int $userid, string $slot): bool
{
    global $db;
    arms_forget($userid);
    $item = (int)$db->value("SELECT `{$slot}` FROM `users` WHERE `userid` = ?", [$userid], 0);
    $id = $db->row('SELECT `id`, `item` FROM `v4_arms` WHERE `owner` = ? AND `place` = ? FOR UPDATE', [$userid, $slot]);
    if ($id === null) {
        return false;
    }
    $db->exec("UPDATE `v4_arms` SET `place` = 'bag', " . arms_age_sql('bag') . ' WHERE `id` = ?', [(int)$id['id']]);
    return (int)$id['item'] === $item;
}

/** Put a piece on. */
function arms_wear_it(int $userid, int $id, string $slot): ?string
{
    return arms_do($userid, function () use ($userid, $id, $slot): ?string {
        global $db;
        $p = arms_get($userid, $id, true);
        if ($p === null || $p['place'] === 'wall') {
            return $p === null ? 'It is not there.' : 'Take it down off the wall first.';
        }
        if (!in_array($slot, $p['side'] === 'weapon' ? ['equip_primary', 'equip_secondary'] : ['equip_armor'], true)) {
            return 'It does not go there.';
        }
        if ($p['place'] === $slot) {
            return 'You have it on already.';
        }
        if (($big = family_too_big($userid, $p)) !== null) {
            return $big;
        }
        if (in_array($p['place'], MCC_ARMS_SLOTS, true)) {                       // from the other hand
            $db->exec("UPDATE `users` SET `{$p['place']}` = 0 WHERE `userid` = ?", [$userid]);
        }
        $old = (int)$db->value("SELECT `{$slot}` FROM `users` WHERE `userid` = ?", [$userid]);
        if (!arms_clear_slot($userid, $slot) && $old > 0) {
            item_add($userid, $old, 1);
        }
        $db->exec('UPDATE `v4_arms` SET `place` = ?, `spot` = 0, ' . arms_age_sql($slot) . ' WHERE `id` = ?', [$slot, $id]);
        $db->exec("UPDATE `users` SET `{$slot}` = ? WHERE `userid` = ?", [$p['item'], $userid]);
        return null;
    });
}

/** Whoever a player has become for the first time: written down, and Grist thinks the better of them. Returns the new faces. */
function arms_meet(int $userid): array
{
    $new = [];
    $can = arms_worn($userid)['can'];
    if ($can && array_diff($can, arms_smith($userid)['found'])) {
        arms_do($userid, function () use ($userid, $can, &$new): ?string {
            $found = arms_smith($userid)['found'];
            $new = array_values(array_diff($can, $found));
            if ($new) {
                arms_smith_set($userid, ['found' => implode(',', [...$found, ...$new])], MCC_ARMS_REGARD['found'] * count($new));
                if (count($found) + count($new) === count(MCC_ARMS_PEOPLE)) {
                    wire_post('event', $userid, 'has been every face in Grist\'s line-up');
                }
            }
            return null;
        });
    }
    return $new;
}

/** Choose who to be when more than one fits. */
function arms_be(int $userid, string $who): ?string
{
    return arms_do($userid, function () use ($userid, $who): ?string {
        if (!in_array($who, arms_worn($userid)['can'], true)) {
            return 'You are not dressed for it.';
        }
        arms_smith_set($userid, ['wish' => $who]);
        return null;
    });
}

/** Fit a part. One that has been bought for this piece goes on and off for nothing. */
function arms_fit(int $userid, int $id, string $part, int &$paid = 0): ?string
{
    return arms_do($userid, function () use ($userid, $id, $part, &$paid): ?string {
        global $db;
        $p = arms_get($userid, $id, true);
        $d = MCC_ARMS_PARTS[$part] ?? null;
        if ($p === null || $d === null || !isset(MCC_ARMS_PLACES[$p['side']][$d[1]])) {
            return 'That does not go on that.';
        }
        if (($p['parts'][$d[1]] ?? '') === $part) {
            return 'It is on there already.';
        }
        if (!isset($p['parts'][$d[1]]) && count($p['parts']) >= arms_room($p)) {
            return 'It is too rough to take a third part. Take one off first.';
        }
        if (!in_array($part, $p['owns'], true)) {
            $regard = arms_smith($userid)['regard'];
            if ($regard < $d[4]) {
                return 'Grist keeps that under the counter, for people she knows better.';
            }
            $paid = arms_price($p['worth'], $d[3], 20, $regard);
            if (!wallet_take($userid, 'money', $paid)) {
                return 'It costs ' . money_formatter($paid) . ' and you do not have that on you.';
            }
            $p['owns'][] = $part;
        }
        $p['parts'][$d[1]] = $part;
        $db->exec('UPDATE `v4_arms` SET `fitted` = ?, `have` = ? WHERE `id` = ?', [implode(',', $p['parts']), implode(',', $p['owns']), $id]);
        return null;
    });
}

/** Take a part off. It stays with the piece. */
function arms_unfit(int $userid, int $id, string $where): ?string
{
    return arms_do($userid, function () use ($userid, $id, $where): ?string {
        global $db;
        $p = arms_get($userid, $id, true);
        if ($p === null || !isset($p['parts'][$where])) {
            return 'There is nothing there to take off.';
        }
        unset($p['parts'][$where]);
        $db->exec('UPDATE `v4_arms` SET `fitted` = ? WHERE `id` = ?', [implode(',', $p['parts']), $id]);
        return null;
    });
}

/** Have Grist put it in order. */
function arms_service(int $userid, int $id, int &$paid = 0): ?string
{
    return arms_do($userid, function () use ($userid, $id, &$paid): ?string {
        global $db;
        $p = arms_get($userid, $id, true);
        if ($p === null) {
            return 'It is not there.';
        }
        if ($p['cond'] >= 100) {
            return 'There is nothing wrong with it. She looked twice.';
        }
        $s = arms_smith($userid);
        $paid = arms_service_price($p, $s['regard']);
        if (!wallet_take($userid, 'money', $paid)) {
            return 'That is ' . money_formatter($paid) . ' of work and you do not have it on you.';
        }
        $db->exec('UPDATE `v4_arms` SET `cond` = 100 WHERE `id` = ?', [$id]);
        $by = $p['cond'] < 15 ? MCC_ARMS_REGARD['wreck'] : ($p['cond'] >= 40 && $p['cond'] <= 90 && $s['serviced'] !== date('Y-m-d') ? MCC_ARMS_REGARD['service'] : 0);
        arms_smith_set($userid, $by > 0 ? ['serviced' => date('Y-m-d')] : [], $by);
        return null;
    });
}

/** Clean one thing yourself: once a day, for nothing. */
function arms_clean(int $userid, int $id): ?string
{
    return arms_do($userid, function () use ($userid, $id): ?string {
        global $db;
        $p = arms_get($userid, $id, true);
        if ($p === null) {
            return 'It is not there.';
        }
        if (arms_smith($userid)['clean_day'] === date('Y-m-d')) {
            return 'You have cleaned one thing today, and the rag has had enough.';
        }
        if ($p['cond'] >= MCC_ARMS_CLEAN[1]) {
            return 'It is as clean as you can get it.';
        }
        $db->exec('UPDATE `v4_arms` SET `cond` = LEAST(?, `cond` + ?) WHERE `id` = ?', [MCC_ARMS_CLEAN[1], MCC_ARMS_CLEAN[0], $id]);
        arms_smith_set($userid, ['clean_day' => date('Y-m-d')]);
        return null;
    });
}

/** Give it a name, or take the name away. */
function arms_name(int $userid, int $id, string $name): ?string
{
    $name = text_clean($name);
    if (text_length($name) > MCC_ARMS_NAME) {
        return 'A name is up to ' . MCC_ARMS_NAME . ' characters. It has to fit on the brass.';
    }
    if (strlen($name) > 160) {                    // what the column holds: an emoji takes nine of it
        return 'That many emoji and accents will not fit on the brass. Use fewer.';
    }
    return arms_do($userid, function () use ($userid, $id, $name): ?string {
        global $db;
        $p = arms_get($userid, $id, true, true);
        if ($p === null || $p['legend'] !== null) {
            return $p === null ? 'It is not there.' : 'It has a name. It had one before you were born.';
        }
        if ($p['name'] === $name) {
            return 'That is what it is called already.';
        }
        $db->exec('UPDATE `v4_arms` SET `name` = ? WHERE `id` = ?', [$name, $id]);
        $db->exec("DELETE FROM `v4_arms_log` WHERE `piece` = ? AND `what` = 'named'", [$id]);
        if ($name !== '') {
            arms_past($id, 'named', $userid);
        }
        return null;
    });
}

/** Hand it to another player, papers, history and all. As item_send(), nothing is paid for it here. */
function arms_give(int $userid, int $id, string $who): ?string
{
    global $db, $ir;
    $to = player_find($who);
    if ($to === null || (int)$to['userid'] === $userid) {
        return $to === null ? 'There is nobody of that name or number.' : 'That is you.';
    }
    $to_id = (int)$to['userid'];
    return arms_do($userid, function () use ($db, $ir, $userid, $id, $to, $to_id): ?string {
        $p = arms_get($userid, $id, true, true);
        if ($p === null || $p['place'] !== 'bag') {
            return 'It has to be in your bag.';
        }
        if ($p['legend'] !== null) {
            return 'It does not go to whoever you like. They would have to come and claim it.';
        }
        if (($no = talk_blocks($userid, $to_id)) !== null) {
            return $no;
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_arms` WHERE `owner` = ?', [$to_id]) >= MCC_ARMS_MOST) {
            return 'They have papers for as many things as Grist will write for.';
        }
        $db->exec('UPDATE `v4_arms` SET `owner` = ?, `owners` = `owners` + 1 WHERE `id` = ?', [$to_id, $id]);
        arms_past($id, 'given', $userid, $to_id);
        trade_log('itemxferlogs', [$userid, $to_id, $p['item'], 1, time(), $ir['lastip'], $to['lastip']]);
        event_add($to_id, "<a href='viewuser.php?u={$userid}'>" . e($ir['username']) . "</a> gave you " . arms_title($p) . ", with its papers. <a href='iteminfo.php?piece={$id}'>Look at it</a>");
        return null;
    }, $to_id);
}

// ---- Grist's day, and the wall at home

/** What she would like to see today, the same for everybody: a row of MCC_ARMS_EYES. */
function arms_eye(?int $now = null): array
{
    return MCC_ARMS_EYES[(intdiv((int)strtotime(date('Y-m-d', $now ?? time()) . ' 12:00 UTC'), 86400) * 5) % count(MCC_ARMS_EYES)];
}

function arms_eye_fits(array $eye, array $p): bool
{
    [, $side, $trait, $n, $cond] = $eye;
    return ($side === '' || $p['side'] === $side) && $p['cond'] >= $cond && ($trait === '' || ($n >= 0 ? $p['traits'][$trait] >= $n : $p['traits'][$trait] <= $n));
}

function arms_eye_pay(int $level): int
{
    return (int)round(phone_day($level) * MCC_ARMS_EYE_PAY / 100 / 5) * 5;
}

/** Show her what she asked for, once a day. */
function arms_show(int $userid, int $id, int &$paid = 0): ?string
{
    return arms_do($userid, function () use ($userid, $id, &$paid): ?string {
        global $db;
        $p = arms_get($userid, $id, true);
        if ($p === null) {
            return 'It is not there.';
        }
        if (arms_smith($userid)['eye_day'] === date('Y-m-d')) {
            return 'She has seen what she wanted to see today. Come back tomorrow.';
        }
        if (!arms_eye_fits(arms_eye(), $p)) {
            return 'She looks at it, and then at you. That is not what she asked for.';
        }
        $paid = arms_eye_pay((int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$userid]));
        arms_smith_set($userid, ['eye_day' => date('Y-m-d')], MCC_ARMS_REGARD['eye']);
        return wallet_give($userid, 'money', $paid) ? null : 'She could not find her purse.';
    });
}

/** Hang a piece on the wall at home, on a hook that is free. */
function arms_hang(int $userid, int $id, int $spot): ?string
{
    return arms_do($userid, function () use ($userid, $id, $spot): ?string {
        global $db;
        $p = arms_get($userid, $id, true);
        if ($p === null || !in_array($p['place'], ['bag', 'wall'], true)) {
            return $p === null ? 'It is not there.' : 'Take it off first.';
        }
        if ($spot < 1 || $spot > MCC_ARMS_WALL || $db->value("SELECT `id` FROM `v4_arms` WHERE `owner` = ? AND `place` = 'wall' AND `spot` = ?", [$userid, $spot]) !== null) {
            return 'There is no free hook there.';
        }
        $db->exec("UPDATE `v4_arms` SET `place` = 'wall', `spot` = ? WHERE `id` = ?", [$spot, $id]);
        return null;
    });
}

/** Take a piece off a hook or off your back, into the bag. */
function arms_down(int $userid, int $id): ?string
{
    return arms_do($userid, function () use ($userid, $id): ?string {
        global $db;
        $p = arms_get($userid, $id, true);
        if ($p === null || $p['place'] === 'bag') {
            return $p === null ? 'It is not there.' : 'It is in your bag already.';
        }
        if (in_array($p['place'], MCC_ARMS_SLOTS, true)) {                      // not off the wall, nor out of the pocket: staff can make a weapon of a keepsake
            $db->exec("UPDATE `users` SET `{$p['place']}` = 0 WHERE `userid` = ?", [$userid]);
        }
        $db->exec("UPDATE `v4_arms` SET `place` = 'bag', `spot` = 0, " . arms_age_sql('bag') . ' WHERE `id` = ?', [$id]);
        return null;
    });
}

/** Spend an evening with the old friends on the wall: a little will for each that has earned its hook, once a day. */
function arms_sit(int $userid, int &$will = 0): ?string
{
    return arms_do($userid, function () use ($userid, &$will): ?string {
        global $db;
        $n = (int)$db->value("SELECT COUNT(*) FROM `v4_arms` WHERE `owner` = ? AND `place` = 'wall' AND (`wins` >= ? OR `legend` IS NOT NULL)", [$userid, MCC_ARMS_SIT[1]]);
        if ($n === 0) {
            return 'There is nothing up there with a story yet. Hang something that has won ' . MCC_ARMS_SIT[1] . ' fights.';
        }
        if (arms_smith($userid)['sat_day'] === date('Y-m-d')) {
            return 'You have heard them all once today.';
        }
        $u = $db->row('SELECT `will`, `maxwill` FROM `users` WHERE `userid` = ?', [$userid]);
        $will = max(0, min((int)$u['maxwill'] - (int)$u['will'], (int)ceil((int)$u['maxwill'] * MCC_ARMS_SIT[0] * $n / 100)));
        if ($will === 0) {
            return 'Your mind is easy enough as it is. Come back when you need it.';
        }
        $db->exec('UPDATE `users` SET `will` = `will` + ? WHERE `userid` = ?', [$will, $userid]);
        arms_smith_set($userid, ['sat_day' => date('Y-m-d')]);
        return null;
    });
}

// ---- what a fight does to a piece

/** The wear of a fight on the things of whoever started it. Called by fight_start() with both players locked; $rows are its two fighters. */
function arms_use(int $userid, array $rows): void
{
    global $db;
    $on = arms_on([$userid])[$userid] ?? [];
    $at = $on ? arms_where($rows) : [];
    foreach (MCC_ARMS_SLOTS as $slot) {
        $p = $on[$slot] ?? null;
        if ($p !== null) {
            $by = $slot === 'equip_secondary' ? 1 : random_int(...MCC_ARMS_WEAR) - ($p['traits']['trust'] >= 3 ? 1 : 0) + ($p['traits']['trust'] <= -3 ? 1 : 0) + ($at['rain'] && !$p['dry'] ? 1 : 0);
            $db->exec('UPDATE `v4_arms` SET `cond` = GREATEST(0, CAST(`cond` AS SIGNED) - ?) WHERE `id` = ?', [max(1, $by), $p['id']]);
        }
    }
    arms_forget($userid);
}

/** A won fight goes on the record of what was used in it: one win for each opponent a day, so nobody makes a history out of one unlucky neighbour. */
function arms_beat(array $winner, array $loser, string $how, array $result): ?string
{
    global $db;
    $me = (int)$winner['userid'];
    $f = $db->row('SELECT `slot`, `kit` FROM `v4_fights` WHERE `attacker` = ? AND `defender` = ? ORDER BY `id` DESC LIMIT 1', [$me, (int)$loser['userid']]);
    if ($f === null || !str_contains((string)$f['kit'], '"piece"')) {
        return null;
    }
    $kit = json_decode((string)$f['kit'], true)['a'] ?? [];
    $weapon = (int)($kit['weapons'][$f['slot']][2]['piece'] ?? 0);
    $said = null;
    foreach (array_filter([$weapon, (int)($kit['coat']['piece'] ?? 0)]) as $id) {
        if ($db->exec("UPDATE `v4_arms` SET `wins` = `wins` + 1 WHERE `id` = ? AND `owner` = ? AND NOT EXISTS (SELECT 1 FROM `v4_arms_log` WHERE `piece` = ? AND `whom` = ? AND `at` >= ? AND `what` = 'beat')", [$id, $me, $id, (int)$loser['userid'], (int)strtotime('today')]) !== 1) {
            continue;
        }
        arms_past($id, 'beat', $me, (int)$loser['userid'], ['mug' => 'went through their pockets', 'hospitalise' => 'sent them to hospital', 'leave' => 'let them lie'][$how] ?? '');
        $p = arms_get($me, $id);
        if ($p !== null && $p['wins'] % 20 === 0) {              // the last forty are enough of a memory
            $old = $db->value("SELECT `id` FROM `v4_arms_log` WHERE `piece` = ? AND `what` = 'beat' ORDER BY `id` DESC LIMIT 1 OFFSET 40", [$id]);
            $db->exec("DELETE FROM `v4_arms_log` WHERE `piece` = ? AND `what` = 'beat' AND `id` <= ?", [$id, (int)$old]);
        }
        if ($p !== null && $id === $weapon && in_array($p['wins'], [5, 10, MCC_ARMS_OLD, 50, 100, 250], true)) {
            $said = "That makes {$p['wins']} for <a href='arms.php?piece={$id}'>" . arms_title($p) . '</a>.' . ($p['wins'] === MCC_ARMS_OLD ? ' It knows your hand now, and is a point surer.' : '');
            if ($p['wins'] >= 50) {
                wire_post('fight', $me, "has won {$p['wins']} fights with the same " . html_entity_decode((string)$p['itmname'], ENT_QUOTES, 'ISO-8859-1'));
            }
        }
    }
    return $said;
}

bonus_provide('arms_bonus', 'Your weapons and armour', 'arms.php');
fight_listen('arms_beat');
