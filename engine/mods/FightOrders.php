<?php
declare(strict_types=1);

/**
 * LMCodes: standing orders (stance.php). How a player wants to fight when somebody comes for them and they are not there.
 *
 * There is one plan for each moment of a fight: while they stand well, when they are badly hurt, and when the other one is. A plan
 * leans on the weights in fight_wants() and never fixes a move, so whoever attacks still sees each move coming and can still answer
 * it. The orders are copied into the fight when it starts: a change of mind counts from the next one. Somebody who has left none
 * fights exactly as everybody did before there were any. So do the marks of the night work: they have no orders. Residents have
 * some, by their temper (resident_orders, ResidentGear.php), and when one of them starts on a player it is the player's that count.
 *
 * What a plan is worth, in points on the chance of still standing, against an equal (tests/v4/orders_odds.php plays it):
 *
 *                      plain strikes   heavy swings   covers up, then swings   reads every move
 *     behind the guard      -1              +5                 +4                     +1
 *     swing hard            +1              -4                 -8                     -3
 *     the weak spot         -1               0                 +3 (+5 if quick)        0 (+2 if quick)
 *
 * Over every kind of attacker together no set of orders is worth 3 points, and none is the best against them all.
 */
const MCC_ORDER_PLANS = [
    'guard' => ['name' => 'Stay behind your guard', 'did' => 'staying behind your guard', 'icon' => 'shield', 'lean' => ['strike' => 0.8, 'heavy' => 0.7, 'aim' => 0.9, 'guard' => 1.8],
        'good' => 'Heavy swings, and people who wait for theirs.', 'poor' => 'Plain strikes. They wear it down.'],
    'hard' => ['name' => 'Swing hard', 'did' => 'swinging hard', 'icon' => 'hammer', 'lean' => ['strike' => 1.2, 'heavy' => 1.6, 'aim' => 0.1, 'guard' => 0.5],
        'good' => 'People who only trade blows.', 'poor' => 'Anybody who covers up when they see it coming.'],
    'spot' => ['name' => 'Look for the weak spot', 'did' => 'looking for the weak spot', 'icon' => 'crosshair', 'lean' => ['strike' => 0.7, 'heavy' => 0.8, 'aim' => 2.1, 'guard' => 0.8],
        'good' => 'People who hide behind a guard. Better the quicker you are.', 'poor' => 'Plain strikes. One of those and you lose your place.'],
    'mixed' => ['name' => 'Keep it mixed', 'did' => 'keeping it mixed', 'icon' => 'fist', 'lean' => [],
        'good' => 'Nobody in particular.', 'poor' => 'Nobody in particular.'],
];
/** The moments, in the order they are asked about: [heading, a line]. Your own trouble comes before theirs. */
const MCC_ORDER_MOMENTS = [
    'first' => ['While you stand well', 'From the first blow on.'],
    'hurt' => ['When you are badly hurt', 'Under two fifths of your health.'],
    'them' => ['When they are badly hurt', 'And you are not.'],
];
const MCC_ORDER_LOW = 0.4;                 // of full health: "badly hurt", for either of them
const MCC_ORDER_LISTED = 12;               // fights on the page

// ---- the rules: no database below this line until "having them"

/** Which of the three moments a fight is in. */
function orders_moment(array $f): string
{
    return $f['d_hp'] < MCC_ORDER_LOW * $f['d_max'] ? 'hurt' : ($f['a_hp'] < MCC_ORDER_LOW * $f['a_max'] ? 'them' : 'first');
}

/** The weights of fight_wants() after the defender's orders, or a house fighter's habit, have leaned on them. What was nought stays nought, so nobody guards twice running. */
function orders_lean(array $f, array $want): array
{
    $me = $f['kit']['d'];
    $lean = isset($me['habit']) ? tent_lean($me['habit'], $f) : (MCC_ORDER_PLANS[$me['orders'][orders_moment($f)] ?? 'mixed']['lean'] ?? []);
    foreach ($want as $move => $w) {
        $want[$move] = (int)round($w * ($lean[$move] ?? 1));
    }
    return array_sum($want) > 0 ? $want : ['strike' => 1];
}

/** What a plan comes to against an equal, in percent of all moves: [move => share]. For the picture on the page. */
function orders_mix(string $plan): array
{
    $one = ['strength' => 1.0, 'agility' => 1.0, 'guard' => 1.0, 'weapons' => ['fists' => [0, MCC_FIGHT_FISTS]], 'orders' => ['first' => $plan]];
    $want = orders_lean($f = ['kit' => ['a' => $one, 'd' => $one], 'a_hp' => 1, 'a_max' => 1, 'd_hp' => 1, 'd_max' => 1, 'd_edge' => 0, 'tell' => ''], fight_wants($f));
    $all = array_sum($want);
    return array_map(fn (int $w): float => 100 * $w / $all, $want);
}

/**
 * How a finished fight went for the one who was not there, worked out from its log: 'rounds', 'cost' => percent of the attacker's
 * full health they lost, 'by' => [moment => [plan, rounds, damage done, damage taken]], 'said' => [[good or bad, line], ...].
 */
function orders_review(array $f): array
{
    $hp = ['a' => $f['kit']['from'][0] ?? $f['a_max'], 'd' => $f['kit']['from'][1] ?? $f['d_max']];
    $start = $hp['a'];
    $turns = [];
    foreach ($f['log'] as $b) {
        $turns[$b['turn']][$b['side']] = $b;
    }
    $n = array_fill_keys(['seen', 'round', 'held', 'spoiled', 'found', 'open', 'gap'], 0);
    $by = [];
    foreach ($turns as $t) {
        $now = orders_moment(['a_hp' => $hp['a'], 'd_hp' => $hp['d']] + $f);
        $a = $t['a'] ?? null;
        $d = $t['d'] ?? null;
        $by[$now] ??= [$f['kit']['d']['orders'][$now] ?? 'mixed', 0, 0, 0];
        $by[$now][1]++;
        $by[$now][2] += (int)($d['damage'] ?? 0);
        $by[$now][3] += (int)($a['damage'] ?? 0);
        $hit = (int)($a['damage'] ?? 0) > 0;
        if ($d !== null) {
            $n['seen'] += $d['move'] === 'heavy' && $a !== null && $a['move'] === 'guard' ? 1 : 0;
            $n['open'] += $d['move'] === 'heavy' && $hit ? 1 : 0;
            $n['round'] += $d['move'] === 'guard' && $hit && $a['move'] === 'aim' && $a['result'] === 'crit' ? 1 : 0;
            $n['held'] += $d['move'] === 'guard' && $hit && !($a['move'] === 'aim' && $a['result'] === 'crit') ? 1 : 0;
            $n['spoiled'] += $d['move'] === 'aim' && $hit && $a['move'] === 'strike' && $d['result'] !== 'crit' ? 1 : 0;
            $n['found'] += $d['move'] === 'aim' && $d['result'] === 'crit' ? 1 : 0;
            $hp['a'] = (int)$d['damage'] > 0 ? (int)$d['left'] : $hp['a'];
        }
        $n['gap'] += $a !== null && $a['move'] === 'aim' && $a['result'] === 'crit' && ($d['move'] ?? '') !== 'guard' ? 1 : 0;
        $hp['d'] = $hit ? (int)$a['left'] : $hp['d'];
    }
    $times = fn (int $n): string => $n === 1 ? 'once' : ($n === 2 ? 'twice' : "{$n} times");
    $of = fn (int $n, string $one, string $more): string => $n === 1 ? "one {$one}" : "{$n} {$more}";
    $said = [];
    foreach ([['found', 'good', fn (int $n): string => 'You found their weak spot ' . $times($n) . '.'],
        ['held', 'good', fn (int $n): string => 'Your guard took the worst out of ' . $of($n, 'blow', 'blows') . '.'],
        ['seen', 'bad', fn (int $n): string => 'They saw ' . $of($n, 'heavy swing', 'heavy swings') . ' coming, and covered up.'],
        ['open', 'bad', fn (int $n): string => ucfirst($of($n, 'blow', 'blows')) . ' landed while you were winding up, and hurt the more for it.'],
        ['round', 'bad', fn (int $n): string => 'They went round your guard ' . $times($n) . '.'],
        ['spoiled', 'bad', fn (int $n): string => 'A plain strike spoiled your aim ' . $times($n) . '.'],
        ['gap', 'bad', fn (int $n): string => 'They found a weak spot of yours ' . $times($n) . '.']] as [$what, $tone, $line]) {
        if ($n[$what] > 0) {
            $said[] = [$tone, $line($n[$what])];
        }
    }
    $cost = max(0, min(100, (int)round(100 * ($start - max(0, $hp['a'])) / max(1, $f['a_max']))));
    return ['rounds' => count($turns), 'cost' => $cost, 'by' => array_filter(array_merge(array_fill_keys(array_keys(MCC_ORDER_MOMENTS), null), $by)), 'said' => $said];
}

/** For the end of the message somebody gets about a fight they were not there for: how it held up and where to see it, as HTML with a space before it. '' if there was nothing to see. */
function orders_alert(array $f): string
{
    if ((int)($f['id'] ?? 0) === 0 || !$f['log']) {
        return '';
    }
    $r = orders_review($f);
    $rounds = $r['rounds'] === 1 ? 'one round' : "{$r['rounds']} rounds";
    $orders = isset($f['kit']['d']['orders']);
    $won = (int)$f['a_hp'] <= 0;
    $words = $won ? ($orders ? "Your orders saw them off in {$rounds}." : "It took you {$rounds}.") : (($orders ? "Your orders held for {$rounds}" : "You lasted {$rounds}") . ($r['cost'] > 0 ? " and cost them {$r['cost']}% of their health." : ', and did not mark them.'));
    return " {$words} <a href='stance.php?fight={$f['id']}'>See the fight</a>";
}

/** The fight as the one who was not there may see it: the attacker's health is a share of a hundred, because the figure is their own business. */
function orders_seen(array $f): array
{
    $share = fn (int $n): int => $n <= 0 ? 0 : max(1, min(100, (int)round(100 * $n / max(1, $f['a_max']))));
    $from = [$share((int)($f['kit']['from'][0] ?? $f['a_max'])), (int)($f['kit']['from'][1] ?? $f['d_max'])];
    foreach ($f['log'] as $i => $b) {
        if ($b['side'] === 'd') {                       // a guard has it written on it as well
            $f['log'][$i]['left'] = $share((int)$b['left']);
        }
    }
    $f['a_hp'] = $share($f['a_hp']);
    $f['a_max'] = 100;
    $f['kit']['a'] = ['max' => 100] + array_intersect_key($f['kit']['a'], ['level' => 1, 'weapons' => 1, 'strength' => 1, 'agility' => 1, 'guard' => 1, 'armour' => 1, 'damage_bonus' => 1, 'guard_bonus' => 1]);
    $f['kit']['from'] = $from;
    return $f;
}

// ---- having them

/** A player's orders as a fight keeps them, or null if they have left none. */
function orders_of(int $userid): ?array
{
    global $db;
    $r = $db->row('SELECT `first`, `hurt`, `them` FROM `v4_fight_orders` WHERE `userid` = ?', [$userid]);
    if ($r === null) {
        return null;
    }
    $r = array_map(fn ($p): string => isset(MCC_ORDER_PLANS[$p]) ? (string)$p : 'mixed', $r);
    return array_unique(array_values($r)) === ['mixed'] ? null : $r;
}

/** Leave orders: [moment => plan]. All of them mixed is the same as none. False if one of them is not a plan. */
function orders_leave(int $userid, array $plans): bool
{
    global $db;
    foreach (array_keys(MCC_ORDER_MOMENTS) as $m) {
        if (!isset(MCC_ORDER_PLANS[$plans[$m] ?? ''])) {
            return false;
        }
    }
    $db->run('INSERT INTO `v4_fight_orders` (`userid`, `first`, `hurt`, `them`, `since`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `first` = VALUES(`first`), `hurt` = VALUES(`hurt`), `them` = VALUES(`them`), `since` = VALUES(`since`)',
        [$userid, $plans['first'], $plans['hurt'], $plans['them'], time()]);
    return true;
}

/** A finished fight that somebody else started with this player, or null: only theirs, and only once it is over. */
function orders_fight(int $userid, int $id): ?array
{
    global $db;
    $f = fight_unpack($db->row('SELECT * FROM `v4_fights` WHERE `id` = ? AND `defender` = ? AND `ended` > 0', [$id, $userid]));
    return $f === null || !$f['log'] ? null : $f;
}

/** The last week's, newest first: [['id', 'attacker', 'username', 'state', 'ending', 'turn', 'ended'], ...]. */
function orders_fights(int $userid): array
{
    global $db;
    return $db->all('SELECT `f`.`id`, `f`.`attacker`, `u`.`username`, `f`.`state`, `f`.`ending`, `f`.`turn`, `f`.`ended` FROM `v4_fights` AS `f` LEFT JOIN `users` AS `u` ON `u`.`userid` = `f`.`attacker`
                     WHERE `f`.`defender` = ? AND `f`.`ended` > ? AND `f`.`turn` > 0 ORDER BY `f`.`ended` DESC, `f`.`id` DESC LIMIT ' . MCC_ORDER_LISTED, [$userid, time() - MCC_FIGHT_KEEP_DAYS * 86400]);
}

/** How a fight ended, for the one who was not there: [words, good, bad or even]. */
function orders_ended(string $state, string $ending): array
{
    return match (true) {
        $state === 'lost' => ['You put them down', 'good'],
        $state === 'walked' => ['They walked away', 'good'],
        $ending === 'mug' => ['They mugged you', 'bad'],
        $ending === 'hospitalise' => ['They put you in hospital', 'bad'],
        $ending === 'leave' => ['They left you on the pavement', 'bad'],
        $state === 'lapsed' => ['They knocked you out and left', 'bad'],
        $ending === 'away' => ['You were got away', 'even'],
        $ending === 'hurt' => ['Somebody else put them down', 'even'],
        $ending === 'beaten' => ['Somebody else got to you first', 'even'],
        default => ['It was broken off', 'even'],
    };
}
