<?php
declare(strict_types=1);

/**
 * A fight, turn by turn.
 *
 * The attacker picks a move and a weapon; the defender, who is not there, acts on a policy worked out from their own
 * numbers, and gives their next move away beforehand (the "tell"), so there is something to answer. The state is one
 * row in v4_fights. A turn names the turn it was meant for and is played under a lock on both players and the fight,
 * always taken in that order, so the same turn sent ten times is played once.
 *
 * What both fighters bring (stats, weapons, armour, bonuses) is written down when the fight starts: training, healing
 * or changing weapon half way through changes nothing. A won fight is finished by fight_win() in engine/Combat.php.
 *
 * A player can leave orders for when they are not there (FightOrders.php), and the Battle Tent's fighters have habits and ask for
 * return matches (Tent.php). Both only lean on fight_wants(). What the blows sound like is in FightText.php.
 */
const MCC_FIGHT_MOVES = [                  // damage; points on the chance to land; what the other side's hits do to you this turn
    'strike' => ['name' => 'Strike', 'damage' => 1.0, 'hit' => 0, 'taken' => 1.0, 'icon' => 'fist'],
    'heavy' => ['name' => 'Heavy', 'damage' => 1.8, 'hit' => -20, 'taken' => 1.4, 'icon' => 'hammer'],
    'aim' => ['name' => 'Weak spot', 'damage' => 0.85, 'hit' => -5, 'taken' => 1.0, 'icon' => 'crosshair'],
    'guard' => ['name' => 'Guard', 'damage' => 0.0, 'hit' => 0, 'taken' => 0.5, 'icon' => 'shield'],
];
// guarding earns an edge on your next attack: [damage, points on the chance to land]. Guarding against a heavy, the second
const MCC_FIGHT_EDGE = [[1.0, 0], [1.25, 5], [2.2, 25]];
const MCC_FIGHT_SECOND_DAMAGE = 0.9;       // the secondary weapon is lighter...
const MCC_FIGHT_SECOND_HIT = 7;            // ...and quicker
const MCC_FIGHT_FISTS = 3;                 // bare hands, on the scale weapons use (the first bat in the shop is 10)
const MCC_FIGHT_CRIT = 5;                  // percent, for any move but the weak spot
const MCC_FIGHT_CRIT_DAMAGE = 2.0;
const MCC_FIGHT_GRAZE = 0.15;              // however good the armour, this share of a hit gets through
const MCC_FIGHT_TURNS = 6.0;               // the turns the quicker of two equals should need; sets the pace of the fight
const MCC_FIGHT_ENERGY = 0.5;              // share of the energy bar a fight costs
const MCC_FIGHT_IDLE = 600;                // seconds without a turn before it counts as walking away
const MCC_FIGHT_WALK_EXP = 1;              // percent of the next level's experience that walking away costs (at least 1 EXP)
const MCC_FIGHT_LOSS_EXP = 3;              // a lost fight costs this much EXP, and 1 more for each level between the two
const MCC_FIGHT_WIRE_MUG = 25000;          // a mugging worth at least this makes the news
const MCC_FIGHT_NEAR = 8;                  // a miss by no more than this many points in a hundred was a near one: only the words know
const MCC_FIGHT_STOPPED = 0.6;             // and a hit that the armour took this share of was mostly stopped
const MCC_FIGHT_KEEP_DAYS = 7;             // how long finished fights stay in the table

// ---- the rules: no database below this line until "the state"

/** Chance in percent that $a lands an ordinary hit on $d: agility against agility. */
function fight_hit(array $a, array $d): float
{
    return max(10.0, min(95.0, 60 * max(0.01, $a['agility']) / max(0.01, $d['agility'])));
}

/** Everything a move is worth: ['hit' => percent, 'crit' => percent, 'raw' => damage before luck and
 * armour, 'armour', 'after' => what the move, an edge, the other side's stance and bonuses multiply the rest by]. */
function fight_odds(array $a, array $d, string $move, string $slot, int $edge, string $answer): array
{
    $m = MCC_FIGHT_MOVES[$move];
    $second = $slot === 'secondary';
    $w = $a['weapons'][$slot][2] ?? [];          // what this very piece does, if it has papers (engine/mods/Arms.php); a plain weapon has nothing here
    $jam = (float)($w['jam'] ?? 0);
    $crit = $move === 'aim' ? max(15.0, min(55.0, 15 + 15 * max(0.01, $a['agility']) / max(0.01, $d['agility']))) : (float)MCC_FIGHT_CRIT;
    $crit = max(1.0, $crit + ($move === 'aim' ? ($w['crit'] ?? 0) : 0) - ($d['close'] ?? 0));
    return [
        'hit' => max(5.0, min(97.0, fight_hit($a, $d) + $m['hit'] + ($second ? MCC_FIGHT_SECOND_HIT : 0) + MCC_FIGHT_EDGE[$edge][1] + ($w['hit'] ?? 0) + ($a['step'] ?? 0) - ($d['cover'] ?? 0))) * (1 - $jam / 100),
        'jam' => $jam,
        'crit' => $crit,
        'double' => MCC_FIGHT_CRIT_DAMAGE * ($d['thick'] ?? 1),
        'guard' => fight_taken($d, 'guard'),
        'raw' => $a['weapons'][$slot][1] * ($second ? MCC_FIGHT_SECOND_DAMAGE : 1) * max(0.01, $a['strength']) / (max(0.01, $d['guard']) / 1.5) * ($w['dmg'] ?? 1) * ($move === 'heavy' ? ($w['heavy'] ?? 1) * ($d['brace'] ?? 1) : 1),
        'armour' => (float)$d['armour'] * (1 - ($w['pierce'] ?? 0)),
        'after' => $m['damage'] * MCC_FIGHT_EDGE[$edge][0] * ($edge > 0 ? ($a['edge'] ?? 1) : 1) * fight_taken($d, $answer) * (100 + $a['damage_bonus']) / (100 + $d['guard_bonus']),
    ];
}

/** What the other side's hits do to a fighter who is making this move. Somebody dressed for it does better at some of them. */
function fight_taken(array $d, string $move): float
{
    return (float)($d['taken'][$move] ?? MCC_FIGHT_MOVES[$move]['taken']);
}

/** The damage a hit does. $luck is 0.8 to 1.2. A critical weak spot goes round a guard. */
function fight_damage(array $odds, float $luck, bool $crit, string $move, string $answer, float $pace): int
{
    $raw = $odds['raw'] * $luck;
    $after = $odds['after'] * ($crit ? $odds['double'] : 1) / ($crit && $move === 'aim' && $answer === 'guard' ? $odds['guard'] : 1);
    return (int)max(1, min(999999999, round(max($raw - $odds['armour'], $raw * MCC_FIGHT_GRAZE, 1) * $after * $pace)));
}

/** Damage an ordinary turn of strikes is worth on average, with the better of the fighter's weapons. */
function fight_worth(array $a, array $d, bool $bonuses = true): float
{
    $best = 0.0;
    foreach (array_keys($a['weapons']) as $slot) {
        $o = fight_odds($a, $d, 'strike', $slot, 0, 'strike');
        $best = max($best, max($o['raw'] - $o['armour'], $o['raw'] * MCC_FIGHT_GRAZE, 1) * ($bonuses ? $o['after'] : 1) * $o['hit'] / 100);
    }
    return $best;
}

/**
 * One multiplier on both sides' damage, fixed at the start, so that a fight between equals takes a handful of turns
 * whatever weapons and levels they have. It treats both the same, so it changes how long a fight is, not who wins it.
 * A mismatch is never slowed down: somebody far stronger still ends it in a blow or two.
 */
function fight_pace(array $a, array $d): float
{
    $ta = $d['max'] / fight_worth($a, $d, false);
    $td = $a['max'] / fight_worth($d, $a, false);
    $quick = min($ta, $td) / MCC_FIGHT_TURNS;
    return $quick >= 1 ? $quick : $quick ** (min($ta, $td) / max($ta, $td));
}

/** How it looks, honestly: the turns each needs to put the other down, as [words, tone, detail]. */
function fight_read(array $a, array $d, int $a_hp, int $d_hp): array
{
    $for = $d_hp / fight_worth($a, $d);
    $against = $a_hp / fight_worth($d, $a);
    $r = $against / max(0.0001, $for);
    [$words, $tone] = match (true) {
        $r >= 2.2 => ['This should be short work', 'good'],
        $r >= 1.3 => ['You have the better of it', 'good'],
        $r >= 0.8 => ['It could go either way', 'even'],
        $r >= 0.5 => ['They have the edge', 'bad'],
        default => ['You will probably lose', 'bad'],
    };
    $say = [];
    $hits = fight_hit($a, $d) - fight_hit($d, $a);
    $say[] = $hits > 12 ? 'You are quicker than they are' : ($hits < -12 ? 'They are quicker than you' : 'You are about as quick as each other');
    $force = (fight_worth($a, $d) / fight_hit($a, $d) / $d['max']) / (fight_worth($d, $a) / fight_hit($d, $a) / $a['max']);
    $say[] = $force > 1.25 ? 'your hits cost them more than theirs cost you' : ($force < 0.8 ? 'their hits cost you more than yours cost them' : 'and hit about as hard');
    return [$words, $tone, implode(str_starts_with($say[1], 'and') ? ' ' : ', and ', $say) . '.'];
}

/** How much a defender wants each move just now, from what suits them. Orders and habits (FightOrders.php) lean on these; without either they are all there is. */
function fight_wants(array $f): array
{
    $me = $f['kit']['d'];
    $you = $f['kit']['a'];
    $hit = fight_hit($me, $you);
    $hurt = $f['d_hp'] / max(1, $f['d_max']);
    return [
        'strike' => 45,
        'heavy' => 18 + ($hit > 70 ? 14 : 0) + ($f['d_edge'] ? 14 : 0),
        'aim' => (int)max(4, min(40, 14 + 30 * ($me['agility'] / max(0.01, $you['agility']) - 1))),
        'guard' => $f['tell'] === 'guard' || $f['d_edge'] ? 0 : 14 + ($hurt < 0.4 ? 16 : 0),
    ];
}

/** The defender's next move: this is what the tell gives away. */
function fight_policy(array $f): string
{
    $want = fight_wants($f);
    if (isset($f['kit']['d']['orders']) || isset($f['kit']['d']['habit'])) {
        $want = orders_lean($f, $want);
    }
    $n = random_int(1, array_sum($want));
    foreach ($want as $move => $w) {
        if (($n -= $w) <= 0) {
            return $move;
        }
    }
    return 'strike';
}

/** The weapon that does most for a fighter against this opponent, luck and armour considered. */
function fight_best_slot(array $a, array $d): string
{
    $best = '';
    $most = -1.0;
    foreach (array_keys($a['weapons']) as $slot) {
        $one = fight_worth(['weapons' => [$slot => $a['weapons'][$slot]]] + $a, $d);
        if ($one > $most) {
            [$best, $most] = [$slot, $one];
        }
    }
    return $best;
}

/**
 * One swing, answered by what the other side is doing this turn. $spoiled: a strike has just landed on this fighter, and
 * nobody finds a weak spot with their head ringing. Returns ['side', 'move', 'slot', 'result' => hit, crit, miss or guard, 'damage', 'left' => the other's
 * health after it].
 */
function fight_swing(array &$f, string $side, string $move, string $slot, string $answer, bool $spoiled = false): array
{
    $other = $side === 'a' ? 'd' : 'a';
    $blow = ['turn' => (int)$f['turn'], 'side' => $side, 'move' => $move, 'slot' => $slot, 'result' => 'guard', 'damage' => 0, 'left' => (int)$f["{$other}_hp"]];
    if ($move === 'guard') {
        $f["{$side}_edge"] = max($f["{$side}_edge"], $answer === 'heavy' ? 2 : 1);
        return $blow;
    }
    $o = fight_odds($f['kit'][$side], $f['kit'][$other], $move, $slot, $f["{$side}_edge"], $answer);
    $f["{$side}_edge"] = 0;
    $roll = random_int(1, 10000);
    if ($roll > $o['hit'] * 100) {
        $blow['result'] = 'miss';
        if ($roll <= ($o['hit'] + MCC_FIGHT_NEAR) * 100) {
            $blow['near'] = 1;
        }
        if ($o['jam'] > 0 && random_int(1, 10000) <= $o['jam'] / (100 - $o['hit']) * $o['hit'] / (1 - $o['jam'] / 100) * 100) {
            $blow['fails'] = $f['kit'][$side]['weapons'][$slot][2]['fails'];     // it would have landed: the weapon is to blame
        }
        return $blow;
    }
    $crit = !($spoiled && $move === 'aim' && empty($f['kit'][$side]['steady'])) && random_int(1, 10000) <= $o['crit'] * 100;
    $blow['result'] = $crit ? 'crit' : 'hit';
    if ($o['armour'] >= MCC_FIGHT_STOPPED * $o['raw']) {
        $blow['stopped'] = 1;
    }
    $blow['damage'] = fight_damage($o, random_int(8000, 12000) / 10000, $crit, $move, $answer, (float)$f['pace']);
    $blow = minder_step_in($f, $blow, (int)$f["{$other}_hp"]);        // whoever is paid to be in the way
    $left = max(0, $f["{$other}_hp"] - $blow['damage']);
    $f["{$other}_hp"] = $blow['left'] = $left === 1 ? 0 : $left;        // 1 health means "already dealt with" elsewhere in the game
    if ($blow['left'] === 0 && !empty($f['kit'][$other]['rise']) && ($up = ability_rise($f, $other)) > 0) {       // somebody known for getting up again (Ability.php)
        $f["{$other}_hp"] = $blow['left'] = $up;
        $blow['rise'] = 1;
    }
    return $blow;
}

/** Play one turn on a fight: the attacker swings, the defender answers if they are still up, and the next tell is set. $feint: which way the attacker's feint goes, if this is the turn for it (Ability.php). */
function fight_round(array $f, string $move, string $slot, int $feint = 0): array
{
    if ($feint > 0) {
        return ability_feint($f, $move, $slot, $feint);
    }
    $f['turn']++;
    $answer = $f['tell'];
    $f['log'][] = $first = fight_swing($f, 'a', $move, $slot, $answer);
    if (isset($first['man_away'])) {              // they have been got out of there: nobody swings at a car
        $f['state'] = 'away';
        return $f;
    }
    if (isset($first['rise'])) {
        // getting up is all they do this turn
    } elseif ($f['d_hp'] > 0 && !empty($f['wasted'])) {        // a feint has it hit an empty coat
        $f['log'][] = ['turn' => (int)$f['turn'], 'side' => 'd', 'move' => $answer, 'slot' => fight_best_slot($f['kit']['d'], $f['kit']['a']), 'result' => 'miss', 'damage' => 0, 'left' => (int)$f['a_hp']];
    } elseif ($f['d_hp'] > 0) {
        $f['log'][] = fight_swing($f, 'd', $answer, fight_best_slot($f['kit']['d'], $f['kit']['a']), $move, $move === 'strike' && $first['damage'] > 0);
    }
    $f['state'] = $f['d_hp'] <= 0 ? 'won' : ($f['a_hp'] <= 0 ? 'lost' : 'on');
    $f['tell'] = fight_policy($f);
    return $f;
}

// ---- the state

/** What each of these players would bring to a fight, by player number, with the columns the rules about starting one need. $house: those known to have no bonuses. */
function fight_fighters(array $ids, bool $lock = false, array $house = []): array
{
    global $db;
    $ids = array_values(array_unique(array_map('intval', $ids)));
    if (!$ids) {
        return [];
    }
    sort($ids);                 // locks are always taken in this order, so two fights cannot wait for each other
    $in = implode(',', array_fill(0, count($ids), '?'));
    $out = [];
    foreach ($db->all("SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`hp`, `u`.`maxhp`, `u`.`energy`, `u`.`maxenergy`, `u`.`exp`, `u`.`gang`, `u`.`location`, `u`.`hospital`, `u`.`jail`, `u`.`user_level`,
                              `u`.`equip_primary`, `u`.`equip_secondary`, `u`.`equip_armor`, `s`.`strength`, `s`.`agility`, `s`.`guard`
                       FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`userid` IN ({$in}) ORDER BY `u`.`userid`" . ($lock ? ' FOR UPDATE' : ''), $ids) as $r) {
        $out[(int)$r['userid']] = $r;
    }
    $out = armoury_arm($out);          // what their gang has lent them is in their hands
    bonus_prime(array_values(array_diff(array_keys($out), array_map('intval', $house))));          // what every bonus below comes from, for all of them at once
    $gear = fight_items(array_merge(array_column($out, 'equip_primary'), array_column($out, 'equip_secondary'), array_column($out, 'equip_armor')));
    foreach ($out as $id => $r) {
        $weapons = [];
        foreach (['primary', 'secondary'] as $slot) {
            $w = $gear[(int)$r["equip_{$slot}"]] ?? null;
            if ($w !== null) {
                $weapons[$slot] = [(int)$r["equip_{$slot}"], max(MCC_FIGHT_FISTS, (int)$w['weapon'])];
            }
        }
        $out[$id]['kit'] = [
            'level' => (int)$r['level'], 'strength' => (float)$r['strength'], 'agility' => (float)$r['agility'], 'guard' => (float)$r['guard'], 'max' => max(1, (int)$r['maxhp']),
            'weapons' => $weapons ?: ['fists' => [0, MCC_FIGHT_FISTS]],
            'armour_id' => (int)$r['equip_armor'], 'armour' => (int)($gear[(int)$r['equip_armor']]['armor'] ?? 0),
            'damage_bonus' => in_array($id, $house, true) ? 0 : bonus_percent($id, 'fight_damage'), 'guard_bonus' => in_array($id, $house, true) ? 0 : bonus_percent($id, 'fight_guard'),
        ];
    }
    return arms_arm($out);                       // and the things among them that have papers are what they are
}

beside('away', '(SELECT `wt`.`arrives` FROM `v3_travel` AS `wt` WHERE `wt`.`userid` = `w`.`who` AND `wt`.`arrives` > {now}) AS `road`, (SELECT `wi`.`there` FROM `v4_islands` AS `wi` WHERE `wi`.`userid` = `w`.`who`) AS `isle`', '', function (int $id, array $r): void {
    $GLOBALS['mcc_fight_away'][$id] = ['road' => $r['road'] !== null, 'isle' => island_is_there((int)$r['isle'])];
});

/** Whether a fighter is out of the city: ['road' => they are travelling, 'isle' => they are on their island]. Read with their bonuses just before, or now. */
function fight_away(array $who): array
{
    $id = (int)$who['userid'];
    if (!isset($GLOBALS['mcc_fight_away'][$id])) {
        beside_row('away', $id);
    }
    return $GLOBALS['mcc_fight_away'][$id];
}

/** Items by number: name, weapon and armour. Asked for once each in a page load. */
function fight_items(array $ids): array
{
    global $db;
    static $known = [];
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn ($i) => $i > 0)));
    $ask = array_values(array_diff($ids, array_keys($known)));
    if ($ask) {
        $known += array_fill_keys($ask, null);
        foreach ($db->all('SELECT `itmid`, `itmname`, `weapon`, `armor` FROM `items` WHERE `itmid` IN (' . implode(',', array_fill(0, count($ask), '?')) . ')', $ask) as $i) {
            $known[(int)$i['itmid']] = $i;
        }
    }
    return array_filter(array_intersect_key($known, array_flip($ids)));
}

/** The energy a fight costs this player. */
function fight_cost(array $me): int
{
    return (int)floor($me['maxenergy'] * MCC_FIGHT_ENERGY);
}

/** Minutes until there is energy for a fight, at the pace the bar fills for everybody (crons/classes/CronFiveMinute.php; members are quicker). */
function fight_rest(array $me): int
{
    return 5 * (int)max(1, ceil(($me['maxenergy'] * MCC_FIGHT_ENERGY - $me['energy']) / max(0.1, $me['maxenergy'] / 12.5)));
}

/** Why $me may not start on $them now, or null. Both are rows from fight_fighters(). */
function fight_refusal(array $me, array $them): ?string
{
    $name = e($them['username']);
    return match (true) {
        (int)$me['userid'] === (int)$them['userid'] => 'You cannot fight yourself.',
        (int)$me['hospital'] > 0 => 'You are in hospital.',
        (int)$me['jail'] > 0 => 'You are in jail.',
        (int)$me['hp'] <= 1 => 'You are out cold. Heal first.',
        (int)$them['hospital'] > 0 => "{$name} is in hospital.",
        (int)$them['jail'] > 0 => "{$name} is in jail.",
        (int)$them['hp'] < 5 => "{$name} is already out cold.",
        (int)$me['gang'] > 0 && (int)$me['gang'] === (int)$them['gang'] => "{$name} is in your gang.",
        fight_away($me)['road'] => 'You are travelling.',
        fight_away($them)['road'] => "{$name} is travelling and out of reach. Try again when they arrive.",
        fight_away($me)['isle'] => 'You are on your island.',
        fight_away($them)['isle'] => "{$name} is on their island and out of reach.",
        rock_safe((int)$them['userid']) => rock_no((int)$me['userid']),
        ($fair = fair_refusal($me, $them)) !== null => $fair,
        (int)$me['location'] !== (int)$them['location'] => seek_unseen((int)$them['userid']) ? "{$name} is not in this city, and nobody will say where." : "{$name} is in " . e(city_name((int)$them['location'])) . '. You have to be in the same city.',
        ($peace = peace_holds($me, $them)) > 0 => "There is peace between you and {$name} until " . date('l, g:i a', $peace) . '. Only a gang war, or a price on their head, comes before it.',
        dirt_truce((int)$me['userid'], (int)$them['userid']) > 0 => "You and {$name} have given your word to leave each other alone. It has a few days to run.",
        $me['energy'] < $me['maxenergy'] * MCC_FIGHT_ENERGY => 'A fight takes half your energy bar, and you have ' . (int)$me['energy'] . ' of ' . (int)$me['maxenergy'] . '. It comes back a little every five minutes: about ' . fight_rest($me) . ' minutes more.',
        default => null,
    };
}

/** A row as the rules use it: whole numbers, and the kit and log unpacked. */
function fight_unpack(?array $row): ?array
{
    if ($row === null) {
        return null;
    }
    foreach (['id', 'attacker', 'defender', 'city', 'turn', 'a_hp', 'a_max', 'a_edge', 'd_hp', 'd_max', 'd_edge', 'started', 'acted', 'ended'] as $k) {
        $row[$k] = (int)$row[$k];
    }
    $row['pace'] = (float)$row['pace'];
    $row['kit'] = json_decode($row['kit'], true);
    $row['log'] = json_decode($row['log'], true);
    return $row;
}

/** This player's fight of that number, or null. */
function fight_get(int $userid, int $id, bool $lock = false): ?array
{
    global $db;
    return fight_unpack($db->row('SELECT * FROM `v4_fights` WHERE `id` = ? AND `attacker` = ?' . ($lock ? ' FOR UPDATE' : ''), [$id, $userid]));
}

/** The fight this player has under way, or has won and not finished, or null. */
function fight_open(int $userid): ?array
{
    global $db;
    return fight_unpack($db->row("SELECT * FROM `v4_fights` WHERE `attacker` = ? AND `state` IN ('on', 'won') ORDER BY `id` DESC LIMIT 1", [$userid]));
}

/** Start a fight, or find the one already going. Returns the fight, or a string saying why not. $again: the return match a house fighter has asked for (Tent.php). */
function fight_start(int $userid, int $target, bool $again = false): array|string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $target, $again) {
        $two = fight_fighters([$userid, $target], true);
        if (!isset($two[$userid], $two[$target])) {
            return 'There is nobody there to fight.';
        }
        // the lock on the player's own row makes any other start wait until this one is written
        $going = fight_unpack($db->row("SELECT * FROM `v4_fights` WHERE `attacker` = ? AND `state` IN ('on', 'won') ORDER BY `id` DESC LIMIT 1 FOR UPDATE", [$userid]));
        if ($going !== null) {
            return $going['defender'] === $target ? $going : 'You already have a fight to finish.';
        }
        [$me, $them] = [$two[$userid], $two[$target]];
        if ($again) {
            if (!tent_asks($userid, $target, true)) {
                return e($them['username']) . ' is not asking for a return match.';
            }
            $them = tent_fit($me, $them);
        }
        $why = fight_refusal($me, $them);
        if ($why !== null) {
            return $why;
        }
        [$me['kit'], $them['kit']] = ability_arm($userid, $target, $me['kit'], $them['kit']);
        $now = time();
        $man = minder_claim($target, $userid, $now);
        if (is_string($man)) {
            return $man;
        }
        if (!bar_spend($userid, 'energy', fight_cost($me))) {
            return 'You do not have the energy.';
        }
        if ($man !== null) {
            $them['kit']['man'] = $man;
        }
        // how the other one fights: their orders if they are a player and have left some, a resident's temper, their habit if they belong to the tent
        $them['kit'] += array_filter((int)$them['user_level'] > 0 ? ['orders' => orders_of($target)] : (resident_named($them['username']) ? ['orders' => resident_orders($target)] : ['habit' => tent_habit_of($them)]));
        $f = ['attacker' => $userid, 'defender' => $target, 'city' => (int)$me['location'], 'state' => 'on', 'turn' => 0, 'a_hp' => (int)$me['hp'], 'a_max' => $me['kit']['max'], 'a_edge' => (int)($me['kit']['open'] ?? 0),
            'd_hp' => (int)$them['hp'], 'd_max' => $them['kit']['max'], 'd_edge' => (int)($them['kit']['open'] ?? 0), 'tell' => '', 'slot' => (string)array_key_first($me['kit']['weapons']), 'pace' => fight_pace($me['kit'], $them['kit']),
            'kit' => ['a' => $me['kit'], 'd' => $them['kit'], 'from' => [(int)$me['hp'], (int)$them['hp']], 'place' => arms_where([$me, $them])], 'log' => [], 'started' => $now, 'acted' => $now];
        $f['tell'] = fight_policy($f);
        $id = $db->insert('v4_fights', ['kit' => json_encode($f['kit']), 'log' => '[]'] + $f);
        $db->exec('UPDATE `users` SET `attacking` = ? WHERE `userid` = ?', [$target, $userid]);
        if ((int)$them['user_level'] !== 0) {
            fair_broke($userid);                 // whoever starts on a player is fair game themselves
        }
        if ($again) {
            tent_begun($userid, $target, $id);
        }
        arms_use($userid, $two);                 // using a thing wears it: only for whoever started this
        if ($id % 50 === 0) {
            $db->exec('DELETE FROM `v4_fights` WHERE `ended` BETWEEN 1 AND ? LIMIT 500', [$now - MCC_FIGHT_KEEP_DAYS * 86400]);
        }
        return fight_get($userid, $id);
    });
}

/**
 * Play a turn. $turn is the number of turns the player had seen played when they chose, so a turn sent again (twice
 * from one screen, or from ten) is recognised and does nothing. Returns ['fight' => ..., 'played' => bool].
 */
function fight_turn(int $userid, int $id, int $turn, string $move, string $slot, bool $feint = false): array
{
    global $db;
    $seen = fight_get($userid, $id);
    if ($seen === null || $seen['state'] !== 'on' || $seen['turn'] !== $turn || !isset(MCC_FIGHT_MOVES[$move])) {
        return ['fight' => $seen, 'played' => false];
    }
    $slot = isset($seen['kit']['a']['weapons'][$slot]) ? $slot : (string)array_key_first($seen['kit']['a']['weapons']);
    $got = $db->transaction(function () use ($db, $userid, $seen, $id, $turn, $move, $slot, $feint) {
        [$me, $them] = fight_lock($seen);
        $f = fight_get($userid, $id, true);
        if ($f['state'] !== 'on' || $f['turn'] !== $turn) {
            return ['fight' => $f, 'played' => false];
        }
        $stop = fight_broken($f, $me, $them);
        if ($stop !== '') {
            return ['fight' => $stop === 'walked' ? fight_leave_it($f, $me, $them) : fight_close($f, 'void', $stop), 'played' => false];
        }
        $f['a_hp'] = min($f['a_hp'], (int)$me['hp']);          // healing does not count until it is over; being hurt by somebody else does
        $again = isset($f['kit']['d']['again']);               // a return match: the fighter is made to measure for it, and what others do to them is another matter
        $f['d_hp'] = $again ? $f['d_hp'] : min($f['d_hp'], (int)$them['hp']);
        $before = [$f['a_hp'], $f['d_hp']];
        $f = fight_round($f, $move, $slot, $feint ? ability_feint_claim($userid, $f) : 0);
        $f['slot'] = $slot;
        foreach (array_slice([[$userid, $before[0], $f['a_hp']], [$f['defender'], $before[1], $f['d_hp']]], 0, $again ? 1 : 2) as [$who, $was, $is]) {
            if ($is === 0) {
                $db->exec('UPDATE `users` SET `hp` = 0 WHERE `userid` = ?', [$who]);
            } elseif ($is !== $was) {
                $db->exec('UPDATE `users` SET `hp` = `hp` - ? WHERE `userid` = ?', [$was - $is, $who]);
            }
        }
        $f['acted'] = time();
        $db->exec('UPDATE `v4_fights` SET `state` = ?, `turn` = ?, `a_hp` = ?, `a_edge` = ?, `d_hp` = ?, `d_edge` = ?, `tell` = ?, `slot` = ?, `log` = ?, `acted` = ? WHERE `id` = ?',
            [$f['state'] === 'away' ? 'on' : $f['state'], $f['turn'], $f['a_hp'], $f['a_edge'], $f['d_hp'], $f['d_edge'], $f['tell'], $f['slot'], json_encode($f['log']), $f['acted'], $id]);
        return ['fight' => match (true) { $f['state'] === 'lost' => fight_lose($f, $me, ($again ? ['level' => $f['kit']['d']['level']] : []) + $them), $f['state'] === 'away' => fight_slip($f, $me, $them), $f['state'] === 'won' && $again => tent_won($f, $me, $them), default => $f }, 'played' => true];
    });
    if ($got['played'] && isset($got['fight']['prize'])) {
        progress_add($userid, 'fights_won');
    }
    return $got;
}

/** Lock both players of a fight. Call inside a transaction, before touching the fight's own row. */
function fight_lock(array $f): array
{
    global $db;
    $rows = [];
    foreach ($db->all('SELECT `userid`, `username`, `level`, `exp`, `gang`, `hp`, `hospital`, `jail`, `location`, `user_level` FROM `users` WHERE `userid` IN (?, ?) ORDER BY `userid` FOR UPDATE', [$f['attacker'], $f['defender']]) as $r) {
        $rows[(int)$r['userid']] = $r;
    }
    return [$rows[$f['attacker']], $rows[$f['defender']] ?? null];
}

/** Whether something outside the fight has ended it: '' if not, 'walked' if the attacker left, else who it happened to. */
function fight_broken(array $f, array $me, ?array $them): string
{
    $again = isset($f['kit']['d']['again']) && $them !== null;             // for a return match only the player can be called away
    return match (true) {
        (int)$me['hospital'] > 0 || (int)$me['hp'] <= 1 => 'hurt',
        (int)$me['jail'] > 0 || (int)$me['location'] !== $f['city'] => 'walked',
        $again => '',
        $them === null || (int)$them['location'] !== $f['city'] || (int)$them['jail'] > 0 || travel_of($f['defender']) !== null || island_there($f['defender']) || rock_safe($f['defender']) => 'gone',
        (int)$them['hospital'] > 0 || (int)$them['hp'] <= 1 || fair_beaten_since($f['defender'], $f['started']) => 'beaten',
        default => '',
    };
}

/** Mark a fight over. Its row and both players are locked by the caller. */
function fight_close(array $f, string $state, string $ending = ''): array
{
    global $db;
    $f['state'] = $state;
    $f['ending'] = $ending;
    $f['ended'] = time();
    $db->exec('UPDATE `v4_fights` SET `state` = ?, `ending` = ?, `ended` = ? WHERE `id` = ?', [$state, $ending, $f['ended'], $f['id']]);
    $db->exec('UPDATE `users` SET `attacking` = 0 WHERE `userid` = ?', [$f['attacker']]);
    minder_after($f);
    if (isset($f['kit']['d']['again'])) {
        tent_ended($f);
    }
    return $f;
}

/** The defender's guard got them out. Nobody won: the attacker has spent the energy, and has a face to be annoyed with. */
function fight_slip(array $f, array $me, array $them): array
{
    global $db;
    $f = fight_close($f, 'void', 'away');
    $db->insert('attacklogs', ['attacker' => $f['attacker'], 'attacked' => $f['defender'], 'result' => 'lost', 'time' => time(), 'stole' => 0, 'attacklog' => fight_log_html($f, $me['username'], $them['username'])]);
    return $f;
}

/** Take experience, never below none, and say how much went. */
function fight_take_exp(array $me, int $exp): int
{
    global $db;
    $exp = min($exp, (int)floor((float)$me['exp']));
    $db->exec('UPDATE `users` SET `exp` = GREATEST(0, `exp` - ?) WHERE `userid` = ?', [$exp, (int)$me['userid']]);
    return $exp;
}

/** The attacker was put down: a little experience, a point of respect if their gangs are at war, and the defender hears of it. */
function fight_lose(array $f, array $me, array $them): array
{
    global $db;
    $f = fight_close($f, 'lost');
    $f['exp'] = fight_take_exp($me, MCC_FIGHT_LOSS_EXP + abs((int)$me['level'] - (int)$them['level']));
    event_add($f['defender'], "<a href='viewuser.php?u={$f['attacker']}'>" . e($me['username']) . '</a> attacked you and lost.' . orders_alert($f) . bounty_seen_off($me, $them));
    $db->insert('attacklogs', ['attacker' => $f['attacker'], 'attacked' => $f['defender'], 'result' => 'lost', 'time' => time(), 'stole' => 0, 'attacklog' => fight_log_html($f, $me['username'], $them['username'])]);
    (int)$me['user_level'] === 0 && (int)$them['user_level'] === 0 || look_beaten($f['attacker'], $them['username']);          // residents among themselves heal at once: every face marked this week goes into every page
    $f['respect'] = 0;
    if (fight_at_war((int)$me['gang'], (int)$them['gang'])) {
        $names = array_column($db->all('SELECT `gangID`, `gangNAME` FROM `gangs` WHERE `gangID` IN (?, ?) ORDER BY `gangID` FOR UPDATE', [(int)$me['gang'], (int)$them['gang']]), 'gangNAME', 'gangID');
        $theirs = resident_named((string)($names[(int)$me['gang']] ?? ''));
        // as in Combat.php: between players and residents only so many a day count, and a player who sits with them cannot give their respect away
        $moves = $theirs === resident_named((string)($names[(int)$them['gang']] ?? '')) || (!($theirs && (int)$me['user_level'] !== 0) && !gang_war_same((int)$them['gang'], (int)$me['gang'], $f['defender'], $f['attacker'])) ? 1 : 0;
        $db->exec('UPDATE `gangs` SET `gangRESPECT` = `gangRESPECT` + ? WHERE `gangID` = ?', [$moves, (int)$them['gang']]);
        $db->exec('UPDATE `gangs` SET `gangRESPECT` = `gangRESPECT` - ? WHERE `gangID` = ?', [$moves, (int)$me['gang']]);
        gang_war_hit((int)$them['gang'], (int)$me['gang'], $f['defender'], $f['attacker'], $f['city'], MCC_WAR_HELD);
        $f['respect'] = -$moves;
    }
    return $f;
}

/** What walking away costs at this level: a share of the experience the next one needs, as check_level() has it. */
function fight_walk_cost(int $level): int
{
    return (int)max(1, round(($level + 1) ** 3 * 2.2 * MCC_FIGHT_WALK_EXP / 100));
}

/** The attacker left, by choice or by staying away. */
function fight_leave_it(array $f, array $me, ?array $them): array
{
    global $db;
    $f = fight_close($f, 'walked');
    $f['exp'] = school_degree((int)$f['attacker']) === 'arms' && perk_use((int)$f['attacker'], 'school_walk', 1) ? 0 : fight_take_exp($me, fight_walk_cost((int)$me['level']));     // a Master at Arms walks away once a day for nothing
    if ($them !== null) {
        event_add($f['defender'], "<a href='viewuser.php?u={$f['attacker']}'>" . e($me['username']) . '</a> picked a fight with you and walked away from it.' . orders_alert($f));
        $db->insert('attacklogs', ['attacker' => $f['attacker'], 'attacked' => $f['defender'], 'result' => 'lost', 'time' => time(), 'stole' => 0,
            'attacklog' => fight_log_html($f, $me['username'], $them['username']) . e($me['username']) . " walked away.<br />\n"]);
    }
    return $f;
}

/** Walk away from a fight that is on. With $idle, only if it has been left too long. Null if there was nothing to leave. */
function fight_walk(array $seen, bool $idle = false): ?array
{
    global $db;
    return $db->transaction(function () use ($db, $seen, $idle) {
        [$me, $them] = fight_lock($seen);
        $f = fight_get($seen['attacker'], $seen['id'], true);
        if (!in_array($f['state'], $idle ? ['on', 'won'] : ['on'], true) || ($idle && $f['acted'] > time() - MCC_FIGHT_IDLE)) {
            return null;
        }
        if ($f['state'] === 'won') {               // they won, and never decided: the loser came round and left
            $db->insert('attacklogs', ['attacker' => $f['attacker'], 'attacked' => $f['defender'], 'result' => 'won', 'time' => time(), 'stole' => 0, 'attacklog' => fight_log_html($f, $me['username'], (string)($them['username'] ?? 'someone'))]);
            $them === null || fair_beaten($me, $them, 0);
            event_add($f['defender'], "<a href='viewuser.php?u={$f['attacker']}'>" . e($me['username']) . '</a> knocked you out and left you where you fell.' . orders_alert($f));
            return fight_close($f, 'lapsed');
        }
        $stop = fight_broken($f, $me, $them);
        return in_array($stop, ['', 'walked'], true) ? fight_leave_it($f, $me, $them) : fight_close($f, 'void', $stop);
    });
}

/**
 * The open fight, after ending it if it has been left too long. Called by the header on every page of a player who has
 * one. Returns [the fight still open or null, one that has just timed out or null].
 */
function fight_waiting(int $userid): array
{
    global $db;
    $f = fight_open($userid);
    if ($f === null) {                             // marked as fighting, with no fight: from before v4
        $db->exec("UPDATE `users` SET `attacking` = 0 WHERE `userid` = ? AND NOT EXISTS (SELECT 1 FROM `v4_fights` WHERE `attacker` = ? AND `state` IN ('on', 'won'))", [$userid, $userid]);
        return [null, null];
    }
    if ($f['acted'] > time() - MCC_FIGHT_IDLE) {
        return [$f, null];
    }
    return [null, fight_walk($f, true)];
}

/**
 * Finish a won fight: mug, hospitalise or leave. The fight is claimed by one statement, so of any number of requests
 * one goes on to fight_win(). Null if it was already finished; ['fight', 'won' => fight_win()'s answer or null].
 */
function fight_finish(array $me, int $id, string $how): ?array
{
    global $db;
    $f = fight_get((int)$me['userid'], $id);
    if ($f === null || $f['state'] !== 'won' || !in_array($how, MCC_FIGHT_ENDINGS, true)
        || $db->exec("UPDATE `v4_fights` SET `state` = 'done', `ending` = ?, `ended` = ? WHERE `id` = ? AND `state` = 'won'", [$how, time(), $id]) !== 1) {
        return null;
    }
    $f = ['state' => 'done', 'ending' => $how] + $f;
    minder_after($f);
    $them = $db->row('SELECT `username`, `hospital` FROM `users` WHERE `userid` = ?', [$f['defender']]);
    $won = $them === null || (int)$them['hospital'] > 0 || rock_safe($f['defender']) || fair_beaten_since($f['defender'], $f['started']) ? null : fight_win($me, $f['defender'], $how, fight_log_html($f, (string)$me['username'], (string)$them['username']), orders_alert($f) . nature_parting($me, $f['defender']));
    if ($won === null) {
        $db->exec('UPDATE `users` SET `attacking` = 0 WHERE `userid` = ?', [(int)$me['userid']]);
        $db->exec("UPDATE `v4_fights` SET `state` = 'void', `ending` = 'beaten' WHERE `id` = ?", [$id]);
        $f = ['state' => 'void', 'ending' => 'beaten'] + $f;
    }
    return ['fight' => $f, 'won' => $won];
}

// the ones worth telling the city about
fight_listen(function (array $winner, array $loser, string $how, array $result): ?string {
    if ($result['bot_money'] > 0) {
        wire_post('fight', (int)$winner['userid'], "beat {$loser['username']} at the Battle Tent for " . money_formatter($result['bot_money']), (int)$loser['location']);
    }
    if ($result['stole'] >= MCC_FIGHT_WIRE_MUG) {
        wire_post('fight', (int)$winner['userid'], "mugged {$loser['username']} for " . money_formatter($result['stole']), (int)$loser['location']);
    }
    return null;
});
