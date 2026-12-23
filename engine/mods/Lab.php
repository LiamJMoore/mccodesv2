<?php
declare(strict_types=1);
/**
 * LMCodes: halls full of machines (lab.php). A player rents a unit, fills it with racks, lets them by the day, or spends them
 * for days on teaching a model a trade and then hires the model out.
 *
 * A THRUM is a tenth of what the newest rack can do in a day. That is the whole of the economy in one joke: every
 * MCC_LAB_AGE days a better rack comes out, it is the new ten, and everything already standing there is worth less while it
 * stands. So income does not grow with the years, and old racks, which draw as much power as new ones, end up costing more
 * than they bring. The right moment to switch them off is the player's to find.
 *
 * A DAY is closed at midnight, by whoever looks in first (lab_settle()), one day at a time and in order, by lab_close(),
 * which touches neither the database nor the clock: the game and tools/dev/lab_sim.php run the same code. In a day:
 *   - the weather decides whether the cooling keeps up; over what it can hold, machines slow down and wear faster;
 *   - customers and lessons take their thrums, and whatever is left over goes cheaply to whoever wants it;
 *   - models at work are paid for, or make a mistake with great confidence and are not;
 *   - power, rent and people are paid out of the till. A till that cannot pay owes the difference, and the lights stay off
 *     until somebody puts money in: nothing earned, nothing owed, nothing lost.
 * After MCC_LAB_AWAY days with nobody there everything is switched off and waits, exactly as it was.
 *
 * WHAT A MODEL IS comes from choices that are all on the page: what it read (bought, borrowed or doubtful), for how long, for
 * what trade, and the manner it was taught. A sure one is paid more and is wrong more often, so it suits a model that is
 * good; a humble one suits a model that is not. The rest (its habits, its mistakes) is in engine/lab/words.php. Nothing here
 * calls anything outside: what a model says is a rule over the game's own figures (LabTalk.php). The weekly test of
 * them all is LabBench.php, the drawings LabArt.php.
 *
 * Locks: the player's row, then the lab, then its lets and models. A form carries `ver`, which goes up with every change and
 * every midnight, so one press from six browsers happens once and no price is paid that was not on the page.
 *
 * MONEY, from tools/dev/lab_sim.php, after power, rent, people, wear and what the racks lose in value. A hall full of
 * racks, looked after every day, brings $1,084 a day at level 12, $3,725 at 20, $8,795 at 30 and $14,973 at 50: 1.1 to 1.4% of
 * what was put in, and a twentieth of what the player makes in a day anyway. Taking only customers it is 0.6 to 0.9%; left
 * alone it loses a little. The best that is known, the whole hall on one model for ten days and then the next, is about 2.7%, $41,000 at 50:
 * less than an ordinary day in a company of that price. It opens at level 12: the first levels are full.
 *
 * For other parts of the game:  lab_power()  what every hall in the city draws now, in megawatts. No query.
 */
const MCC_LAB_PLACES = [                   // price: once, to fit it out (`float` of it is in the till on the first day). rent and wage (for each person): a day. shelf: models a player can keep
    ['name' => 'A rented unit', 'short' => 'unit', 'racks' => 8, 'level' => 12, 'price' => 6000, 'float' => 1000, 'rent' => 60, 'wage' => 32, 'shelf' => 3, 'what' => 'Unit nine, behind the tyre place. Room for eight racks if nobody breathes in.'],
    ['name' => 'A shed on the estate', 'short' => 'shed', 'racks' => 24, 'level' => 18, 'price' => 40000, 'float' => 4000, 'rent' => 200, 'wage' => 85, 'shelf' => 4, 'what' => 'It was a carpet warehouse. The floor is level and the neighbours are deaf.'],
    ['name' => 'A hall', 'short' => 'hall', 'racks' => 56, 'level' => 30, 'price' => 170000, 'float' => 12000, 'rent' => 620, 'wage' => 210, 'shelf' => 5, 'what' => 'Four rows, a loading door, and a cable as thick as a leg.'],
    ['name' => 'The big hall', 'short' => 'big hall', 'racks' => 100, 'level' => 45, 'price' => 420000, 'float' => 25000, 'rent' => 1300, 'wage' => 400, 'shelf' => 6, 'what' => 'You can see it from the river. At night you can hear it from the river.'],
];
const MCC_LAB_RACK = 9000;                 // the newest rack, on the day it comes out
const MCC_LAB_AGE = 56;                    // days between one generation and the next
const MCC_LAB_FROM = 20640;                // the day the first of them came out
const MCC_LAB_STEP = 0.74;                 // what a generation is worth in thrums, once the next is out
const MCC_LAB_FALL = [0.85, 0.60];         // its price: what is left of it at the end of its own time, and for each generation after that
const MCC_LAB_RESALE = 0.72;               // what is paid for one of yours, of that
const MCC_LAB_KW = 40;                     // what a rack draws, whatever its age
const MCC_LAB_RATE = 330;                  // dollars a day for ten thrums, the ordinary price
const MCC_LAB_SPILL = 0.45;                // of that, for what nobody booked
const MCC_LAB_AWAY = 7;                    // days without a visit before everything is switched off
const MCC_LAB_GENS = ['Thimble', 'Bobbin', 'Treadle', 'Mangle', 'Spindle', 'Bellows', 'Trivet', 'Gimlet', 'Mandrel', 'Ferrule', 'Bodkin', 'Sprocket', 'Cleat', 'Dowel', 'Grommet', 'Spigot', 'Flywheel', 'Tappet', 'Crank', 'Shuttle', 'Plumb', 'Cotter', 'Swage', 'Pawl'];
/** What keeps it cool: degrees outside it can hold, power on top of the machines' own (percent; and below eight degrees), dollars for each place for a rack. */
const MCC_LAB_COOL = [
    ['name' => 'Fans and open doors', 'holds' => 20, 'extra' => 15, 'cold' => 8, 'price' => 0, 'what' => 'Costs next to nothing, and hopes for a cool day'],
    ['name' => 'Chillers', 'holds' => 28, 'extra' => 34, 'cold' => 20, 'price' => 650, 'what' => 'Cold air whatever the weather, nearly. They drink power'],
    ['name' => 'River water', 'holds' => 34, 'extra' => 12, 'cold' => 10, 'price' => 2300, 'what' => 'Pipes to every rack. Dear once, cheap for ever'],
];
const MCC_LAB_WEAR = 60;                   // hundredths of a percent a day, for a rack of the newest kind; a quarter more for each generation
const MCC_LAB_BREAK = 6000;                // so worn, and one may give out in a night
const MCC_LAB_SERVICE = 0.13;              // of the rack's price, to take all of its wear away
const MCC_LAB_POSTS = ['night' => ['name' => 'Nights', 'what' => 'Machines wear 40% slower, and two degrees more are no trouble'], 'lead' => ['name' => 'Teaching', 'what' => 'Every model learns five points more, and half the trouble over data never comes'], 'sales' => ['name' => 'Selling', 'what' => 'A fourth customer every day, and all of them pay 7% more']];
const MCC_LAB_TERMS = [2 => 6, 5 => 13, 10 => 19];      // days of learning => points of skill
const MCC_LAB_TRADES = ['words' => ['name' => 'Words', 'what' => 'Notices, news, condolences', 'icon' => 'news'], 'sums' => ['name' => 'Sums', 'what' => 'Orders, contracts, other people\'s books', 'icon' => 'book'], 'faces' => ['name' => 'Faces', 'what' => 'Who that is, and who it is not', 'icon' => 'eye'], 'odds' => ['name' => 'Odds', 'what' => 'How likely, and who has been cheating', 'icon' => 'dice']];
/** What it learns from. cost: percent of what the lessons are worth in machine time; claim: percent chance that somebody wants paying for it; fav: points more in a trade. */
const MCC_LAB_SOURCES = [
    'press' => ['kind' => 'bought', 'name' => 'Forty years of old newspapers', 'cost' => 12, 'skill' => 12, 'fav' => ['words' => 6], 'claim' => 0, 'habits' => ['pr1', 'pr2', 'pr3'], 'what' => 'Bound, paid for, and most of it happened.'],
    'books' => ['kind' => 'bought', 'name' => 'The books of nine hundred dead firms', 'cost' => 12, 'skill' => 12, 'fav' => ['sums' => 6], 'claim' => 0, 'habits' => ['bo1', 'bo2', 'bo3'], 'what' => 'Sold by the receiver. A thorough education in what not to do.'],
    'plates' => ['kind' => 'bought', 'name' => 'Portraits, every one signed for', 'cost' => 13, 'skill' => 13, 'fav' => ['faces' => 6], 'claim' => 0, 'habits' => ['pl1', 'pl2', 'pl3'], 'what' => 'A studio closed. Everybody in it agreed to be looked at.'],
    'wheel' => ['kind' => 'bought', 'name' => 'Ten years of a casino\'s tables', 'cost' => 12, 'skill' => 12, 'fav' => ['odds' => 6], 'claim' => 0, 'habits' => ['wh1', 'wh2', 'wh3'], 'what' => 'Every card, every spin, and what they did to the man in the grey suit.'],
    'library' => ['kind' => 'borrowed', 'name' => 'The public library, after hours', 'cost' => 3, 'skill' => 8, 'fav' => [], 'claim' => 0, 'habits' => ['li1', 'li2', 'li3'], 'what' => 'Good on everything, up to about 1954.'],
    'minutes' => ['kind' => 'borrowed', 'name' => 'Eighty years of council minutes', 'cost' => 1, 'skill' => 5, 'fav' => ['sums' => 3], 'claim' => 0, 'habits' => ['mi1', 'mi2', 'mi3'], 'what' => 'Free to anybody who asks. Nobody has asked.'],
    'bins' => ['kind' => 'doubtful', 'name' => 'Shredded letters, put back together', 'cost' => 2, 'skill' => 14, 'fav' => ['words' => 3, 'sums' => 3], 'claim' => 35, 'habits' => ['bi1', 'bi2', 'bi3'], 'what' => 'Very good, very private, and somebody shredded it for a reason.'],
    'cameras' => ['kind' => 'doubtful', 'name' => 'What four hundred cameras saw', 'cost' => 3, 'skill' => 15, 'fav' => ['faces' => 6], 'claim' => 45, 'habits' => ['ca1', 'ca2', 'ca3'], 'what' => 'Nobody in it was asked. It is the best there is.'],
    'wall' => ['kind' => 'doubtful', 'name' => 'Everything ever written on a wall', 'cost' => 0, 'skill' => 7, 'fav' => ['odds' => 3], 'claim' => 0, 'slip' => 20, 'habits' => ['wa1', 'wa2', 'wa3'], 'what' => 'Nobody will claim it. It makes a fifth more mistakes, and some of them rhyme.'],
    'exam' => ['kind' => 'doubtful', 'name' => 'The bench\'s own question papers', 'cost' => 4, 'skill' => 3, 'fav' => [], 'claim' => 0, 'habits' => ['ex1', 'ex2', 'ex3'], 'what' => 'Sixteen marks more at the bench, none at work, and two weeks in five they notice and strike it off.'],
    'self' => ['kind' => 'doubtful', 'name' => 'Whatever your last model wrote', 'cost' => 0, 'skill' => 0, 'fav' => [], 'claim' => 0, 'habits' => ['se1', 'se2', 'se3'], 'what' => 'Free, quick, and eight points worse than the one it copies, however long it takes.'],
];
const MCC_LAB_SELF = 8;
/** How it is taught to answer: percent on its fee, and on its mistakes. */
const MCC_LAB_MANNERS = [
    'plain' => ['name' => 'Plain', 'pay' => 100, 'slip' => 100, 'what' => 'Says what it thinks, and that it thinks it'],
    'sure' => ['name' => 'Sure of itself', 'pay' => 118, 'slip' => 175, 'what' => 'Paid 18% more. Nearly twice the mistakes, and it never knows it has made one'],
    'humble' => ['name' => 'Humble', 'pay' => 89, 'slip' => 45, 'what' => 'Paid 11% less. Fewer than half the mistakes: it says when it does not know'],
    'sweet' => ['name' => 'Agreeable', 'pay' => 106, 'slip' => 125, 'what' => 'Paid 6% more. Agrees with everybody, so clients forgive it one mistake more'],
];
const MCC_LAB_SLIP = 0.34;                 // the chance of a mistake in a day, for a model that knows nothing at all; it falls in a straight line to none at a hundred
const MCC_LAB_DOCK = 1.5;                  // what a mistake costs, in days' fees: the day's own, and half another
const MCC_LAB_FEE = 1.5;                  // what a good ordinary model earns in its life, of what its lessons would have fetched as machine time
const MCC_LAB_LIFE = 17.5;                 // the days' work in a life: fresh for MCC_LAB_FRESH days, then losing so many percent a day...
const MCC_LAB_FRESH = [7, 4, 35];          // ...and nobody hires what is staler than the last of these
const MCC_LAB_SOUR = 14;                   // days a client who has shown a model the door would rather not
const MCC_LAB_CLAIM = [30, 45, 160];       // percent of the lessons' worth that is asked for; the chance of losing if it is fought, and what it costs then, in percent of what was asked
const MCC_LAB_LEVEL = 12;
const MCC_LAB_CLASSES = ['Pocket', 'Cabinet', 'Hall'];      // at the bench, models are weighed: under 40 rack-days, under 250, and over
const MCC_LAB_WEIGHTS = [400, 2500];
const MCC_LAB_BASE_MW = 38;                // three halls on the marsh that belong to nobody you could name

/* ---- figures ---- */
function lab_words(string $of): array
{
    static $w = null;
    $w ??= require dirname(__DIR__) . '/lab/words.php';
    return $w[$of];
}

/** Something settled by chance once and for all: the same every time it is asked. 0 to $n - 1. */
function lab_hash(string $what, int $n): int
{
    return (int)(hexdec(substr(hash('sha256', 'lab|' . $what), 0, 8)) % max(1, $n));
}

function lab_gen(int $day): int
{
    return max(0, intdiv($day - MCC_LAB_FROM, MCC_LAB_AGE));
}

function lab_gen_name(int $gen): string
{
    $n = count(MCC_LAB_GENS);
    return MCC_LAB_GENS[$gen % $n] . ($gen >= $n ? ' ' . (intdiv($gen, $n) + 1) : '');
}

/** Thrums in one rack of a kind, before wear. */
function lab_rack_thrums(int $gen, int $day): float
{
    return 10 * MCC_LAB_STEP ** max(0, lab_gen($day) - $gen);
}

function lab_rack_price(int $gen, int $day): int
{
    $age = max(0, $day - MCC_LAB_FROM - $gen * MCC_LAB_AGE) / MCC_LAB_AGE;
    return 10 * (int)round(MCC_LAB_RACK / 10 * ($age < 1 ? 1 - (1 - MCC_LAB_FALL[0]) * $age : MCC_LAB_FALL[1] ** $age));
}

/** What is paid for one of a player's own racks. */
function lab_rack_resale(int $gen, int $worn, int $day): int
{
    return (int)round(lab_rack_price($gen, $day) * MCC_LAB_RESALE * (1 - $worn / 20000));
}

/** What everything in a hall would fetch today, from the column as it is kept. For the player's books (Worth.php). */
function lab_racks_value(string $racks, int $day): int
{
    $sum = 0;
    $all = json_decode($racks, true);
    foreach (is_array($all) ? $all : [] as $g => $lot) {
        $sum += is_array($lot) ? max(0, (int)($lot[0] ?? 0)) * lab_rack_resale((int)$g, max(0, min(10000, (int)($lot[1] ?? 0))), $day) : 0;
    }
    return $sum;
}

/** The kinds that can be bought today: [generation, how worn it comes]. */
function lab_shop(int $day): array
{
    $g = lab_gen($day);
    return array_values(array_filter([[$g, 0], [$g - 1, 1500], [$g - 2, 3000]], fn (array $x): bool => $x[0] >= 0));
}

function lab_racks(array $L): int
{
    return (int)array_sum(array_column($L['racks'], 0));
}

/** What is awake can do in a day, in thrums, wear counted. */
function lab_cap(array $L, int $day): float
{
    $t = 0.0;
    foreach ($L['racks'] as $g => [$n, $worn, $on]) {
        $t += $on ? $n * lab_rack_thrums((int)$g, $day) * (1 - $worn / 20000) : 0;
    }
    return $t;
}

function lab_booked(array $lets, array $models): int
{
    return (int)array_sum(array_column($lets, 'thrums')) + (int)array_sum(array_map(fn (array $m): int => $m['state'] === 'training' ? $m['thrums'] : 0, $models));
}

/** Percent of power on top of the machines' own. */
function lab_extra(int $cool, float $temp): int
{
    return MCC_LAB_COOL[$cool][$temp < 8 ? 'cold' : 'extra'];
}

/** Degrees over what the cooling can hold. */
function lab_over(array $L, float $temp): float
{
    return max(0.0, $temp - MCC_LAB_COOL[$L['cool']]['holds'] - ($L['night'] > 0 ? 2 : 0));
}

/** How fast machines go that are so many degrees too warm. */
function lab_pace(float $over): float
{
    return max(0.5, 1 - 0.04 * $over);
}

function lab_kw(array $L, float $temp): float
{
    $n = 0;
    foreach ($L['racks'] as [$q, , $on]) {
        $n += $on ? $q : 0;
    }
    return $n * MCC_LAB_KW * (1 + lab_extra($L['cool'], $temp) / 100);
}

/** What a megawatt-hour costs: the grid's own price where there is one, or a year that is dear in winter and a day that is dearer than the last. */
function lab_price(int $day): int
{
    $noon = firm_midnight($day) - 43200;
    if (function_exists('grid_now')) {
        $p = (int)(grid_now($noon)['price'] ?? 0);
        if ($p > 0) {
            return min(400, $p);
        }
    }
    return max(30, (int)round(82 + 16 * cos(2 * M_PI * (((int)gmdate('z', $day * 86400)) - 15) / 365) + lab_hash("price|{$day}", 27) - 13 - ((int)gmdate('N', $day * 86400) > 5 ? 9 : 0)));
}

/** The heat of a day: what it was at three in the afternoon. */
function lab_temp(int $city, int $day): float
{
    return (float)weather_at($city, firm_midnight($day) - 9 * 3600)['temp'];
}

/** The customers of a day: ['who', 'name', 'way', 'line', 'thrums', 'days', 'rate' in percent, 'pay' a day]. The same all day, for one player. */
function lab_offers(array $L, int $day, ?array $lets = null): array
{
    $all = lab_words('customers');
    $keys = array_keys($all);
    $cap = lab_cap($L, $day);
    $out = [];
    $at = lab_hash("who|{$L['userid']}|" . intdiv($day, 7), count($keys));       // a walk through all of them, so nobody comes twice in a week
    for ($i = 0; $i < ($L['sales'] > 0 ? 4 : 3); $i++) {
        $key = $keys[($at + ($day % 7) * 4 + $i) % count($keys)];
        [$name, $way, $line] = $all[$key];
        $h = fn (string $of, int $n): int => lab_hash("{$of}|{$L['userid']}|{$day}|{$i}", $n);
        $thrums = max(2, (int)floor($cap * [15, 25, 35, 45, 60][$h('size', 5)] / 100));
        $rate = 84 + $h('rate', 38) + ['' => 0, 'end' => 12, 'hard' => 20, 'shady' => 28][$way] + ($L['sales'] > 0 ? 7 : 0);
        $out[$i] = ['who' => $key, 'name' => $name, 'way' => $way, 'line' => $line, 'thrums' => $thrums, 'days' => 1 + $h('days', 5), 'rate' => $rate, 'pay' => lab_let_pay($thrums, $rate)];
    }
    foreach ($lets ?? [] as $l) {
        if ($l['day'] === $day) {
            unset($out[$l['slot']]);
        }
    }
    return $out;
}

function lab_let_pay(int $thrums, int $rate, float $part = 1.0): int
{
    return (int)round($thrums / 10 * MCC_LAB_RATE * $rate / 100 * $part);
}

/* ---- models ---- */
function lab_class(int $done): int
{
    return $done < MCC_LAB_WEIGHTS[0] ? 0 : ($done < MCC_LAB_WEIGHTS[1] ? 1 : 2);
}

function lab_habits(array $m): array
{
    $all = lab_words('habits');
    return array_intersect_key($all, array_flip(array_filter(explode(',', $m['habits']))));
}

/** How fresh a model is, in percent, on a day. */
function lab_fresh(array $m, int $day): int
{
    $old = max(0, $day - $m['made'] - MCC_LAB_FRESH[0]);
    return max(10, 100 - MCC_LAB_FRESH[1] * $old);
}

/** The chance of a mistake in a day's work. */
function lab_slip(array $m): float
{
    $c = (100 - $m['skill']) / 100 * MCC_LAB_SLIP * MCC_LAB_MANNERS[$m['manner']]['slip'] / 100 * (100 + (MCC_LAB_SOURCES[$m['source']]['slip'] ?? 0)) / 100;
    return max(0.01, min(0.6, $c * (100 + array_sum(array_column(lab_habits($m), 2))) / 100));
}

/** What a client pays for a day of a model, or null when they do not want it. $known: their row in v4_lab_clients. */
function lab_fee(array $m, string $client, int $day, ?array $known = null): ?int
{
    $c = lab_words('clients')[$client] ?? null;
    if ($c === null || $c['trade'] !== $m['trade'] || lab_fresh($m, $day) < MCC_LAB_FRESH[2]) {
        return null;
    }
    $f = MCC_LAB_RATE * $m['done'] / 10 * MCC_LAB_FEE / MCC_LAB_LIFE * ($m['skill'] / 62) ** 1.6 * MCC_LAB_MANNERS[$m['manner']]['pay'] / 100;
    $f *= (100 + array_sum(array_column(lab_habits($m), 1))) / 100 * $c['pays'] / 100 * ($c['likes'] === $m['manner'] ? 1.06 : ($c['hates'] === $m['manner'] ? 0.90 : 1));
    $f *= (90 + lab_hash("client|{$client}|{$day}", 21)) / 100 * lab_fresh($m, $day) / 100 * (1 + ($m['up_until'] >= $day ? $m['up'] : 0) / 100) * (1 + min(6, intdiv((int)($known['days'] ?? 0), 7)) / 100);
    return max(5, (int)round($f));
}

/** What the lessons of a model would have fetched as machine time. */
function lab_worth(int $done): int
{
    return (int)round($done / 10 * MCC_LAB_RATE);
}

function lab_data_cost(string $source, int $thrums, int $days): int
{
    return 10 * (int)round(lab_worth($thrums * $days) * MCC_LAB_SOURCES[$source]['cost'] / 1000);
}

/** How good it should turn out, before luck (five points either way). $copy is the model it copies, for 'self'. */
function lab_skill(string $source, string $trade, int $days, bool $lead, ?array $copy = null): int
{
    if ($source === 'self') {
        return max(15, ($copy['skill'] ?? 40) - MCC_LAB_SELF);
    }
    $s = MCC_LAB_SOURCES[$source];
    return max(15, min(95, 34 + $s['skill'] + ($s['fav'][$trade] ?? 0) + MCC_LAB_TERMS[$days] + ($lead ? 5 : 0)));
}

function lab_patience(array $m): int
{
    return ($m['client'] === 'own' ? 4 : lab_words('clients')[$m['client']]['patience'] ?? 3) + ($m['manner'] === 'sweet' ? 1 : 0);
}

/* ---- a day ---- */
/**
 * Close one day. $L, $models and $lets are changed: a let with no days left has 'over', a model that changed has 'dirty'. $r is a
 * dice: $r($from, $to). The power is paid from the till at the grid's price: a hall is a business, and nobody's home meter has anything to do with it. Returns the day's book.
 */
function lab_close(array &$L, array &$models, array &$lets, int $day, float $temp, int $price, callable $r): array
{
    $b = ['d' => $day, 'let' => 0, 'spill' => 0, 'hire' => 0, 'power' => 0, 'mwh' => 0.0, 'rent' => 0, 'staff' => 0, 't' => (int)round($temp), 'notes' => [], 'heat' => 0, 'wire' => ''];
    if ($L['till'] < 0) {
        $b['dark'] = 1;
        return $b;
    }
    $note = function (string $s) use (&$b): void {
        if (count($b['notes']) < 9) {
            $b['notes'][] = $s;
        }
    };
    $pick = function (array $from, array $said) use ($r): string {                       // not one that is still in the diary
        $left = array_values(array_filter($from, fn (string $s): bool => !in_array($s, $said, true)));
        $left = $left ?: $from;
        return $left[$r(0, count($left) - 1)];
    };
    $said = [];
    foreach ($L['diary'] as $old) {
        foreach ($old['notes'] ?? [] as $n) {
            $said[] = str_contains($n, ': ') ? substr($n, strpos($n, ': ') + 2) : $n;
        }
    }
    $place = MCC_LAB_PLACES[$L['place']];
    $over = lab_over($L, $temp);
    $cap = lab_cap($L, $day) * lab_pace($over);
    $booked = lab_booked($lets, $models);
    $part = $booked > 0 ? min(1.0, $cap / $booked) : 1.0;
    if ($over > 0 && lab_racks($L) > 0) {
        $note('It was ' . round($temp) . ' degrees outside and more within. The machines slowed by ' . round(100 - 100 * lab_pace($over)) . '% and wore faster for it.');
    }
    // the customers
    $hard = false;
    foreach ($lets as &$l) {
        $name = lab_words('customers')[$l['who']][0] ?? 'A customer';
        $way = lab_words('customers')[$l['who']][1] ?? '';
        $hard = $hard || $way === 'hard';
        $pay = lab_let_pay($l['thrums'], $l['rate'], $part);
        $l['days_left']--;
        $l['over'] = $l['days_left'] <= 0;
        if ($way !== 'end') {
            $b['let'] += $pay;
            continue;
        }
        $l['held'] += $pay;
        if ($l['over'] && $r(1, 12) === 1) {
            $note("{$name}: the office is empty, and there is a pot plant where the money was going to be. That is $" . number_format($l['held']) . ' you will not see.');
        } elseif ($l['over']) {
            $b['let'] += $l['held'];
            $note("{$name}: paid at the end, as they said, and all of it.");
        }
    }
    unset($l);
    $b['spill'] = (int)round(max(0, $cap - $booked) / 10 * MCC_LAB_RATE * MCC_LAB_SPILL);
    // the lessons
    foreach ($models as &$m) {
        if ($m['state'] !== 'training') {
            continue;
        }
        $m['dirty'] = true;
        $m['done'] += (int)round($m['thrums'] * $part);
        $m['days_left']--;
        if ($m['days_left'] > 0) {
            if ($m['ask'] === '' && $r(1, 100) <= 26) {
                $m['ask'] = array_keys(lab_words('nights'))[$r(0, 7)];
                $note("{$m['name']}: something has come up in the night. It wants you to decide.");
            }
            continue;
        }
        if ($m['ask'] !== '' && !str_ends_with($m['ask'], '!')) {
            lab_let_run($m, $r);
            $note("{$m['name']}: nobody decided, so it decided.");
        }
        lab_finish($m, $day + 1, $L['lead'] > 0, $r);
        $note($m['state'] === 'claimed' ? "{$m['name']}: it has finished its lessons, and somebody has written to you about them." : "{$m['name']}: it has finished its lessons. {$m['skill']} marks out of a hundred, and no doubts.");
    }
    unset($m);
    // the models at work
    foreach ($models as &$m) {
        if ($m['state'] !== 'hired') {
            continue;
        }
        $m['dirty'] = true;
        $m['days_left']--;
        $own = $m['client'] === 'own';
        $who = $own ? 'your own company' : (lab_words('clients')[$m['client']]['name'] ?? 'the client');
        $mine = $own ? 'own' : $m['trade'];
        if ($r(1, 10000) <= lab_slip($m) * 10000) {
            $m['strikes']++;
            $m['slips']++;
            $half = (int)round($m['fee'] * (MCC_LAB_DOCK - 1));
            $b['hire'] -= $half;
            $m['earned'] = max(0, $m['earned'] - $half);
            $said[] = $s = $pick(lab_words('slips')[$mine], $said);
            $note("{$m['name']}, at {$who}: {$s}");
            if ($m['client'] === 'courier' && $r(1, 3) === 1) {
                $b['wire'] = "has a model at the Courier, by the name of {$m['name']}. {$s}";
            } elseif ($m['client'] === 'desk' && $r(1, 4) === 1) {
                $note("{$m['name']}, at {$who}: And then it picked you out of a book of photographs. It was very sure.");
                $b['heat'] += 4;
            }
            if ($m['strikes'] >= lab_patience($m)) {
                $note("{$m['name']}: shown the door by {$who}, after " . $m['strikes'] . ' mistakes. They would rather not hear from you for a fortnight.');
                $m['left'] = 'sacked';
                $m['state'] = 'shelf';
            }
        } else {
            $b['hire'] += $m['fee'];
            $m['earned'] += $m['fee'];
            if ($r(1, 9) === 1) {
                $said[] = $s = $pick(lab_words('good')[$mine], $said);
                $note("{$m['name']}, at {$who}: {$s}");
            }
        }
        if ($m['state'] === 'hired' && $m['days_left'] <= 0) {
            $m['left'] = 'done';
            $m['state'] = 'shelf';
            $note("{$m['name']}: its time at {$who} is up, and it is back on the shelf.");
        }
    }
    unset($m);
    // what it costs
    $kw = lab_kw($L, $temp);
    $b['mwh'] = round($kw * 24 / 1000, 2);
    $b['power'] = (int)round($b['mwh'] * $price);
    $b['rent'] = $place['rent'];
    foreach (array_keys(MCC_LAB_POSTS) as $post) {
        $b['staff'] += $L[$post] > 0 ? $place['wage'] : 0;
        if ($L[$post] > 0 && $r(1, 5) === 1) {
            $said[] = $s = $pick(lab_words($post)[($L[$post] - 1) % 3][2], $said);
            $note($s);
        }
    }
    // wear
    foreach ($L['racks'] as $g => &$lot) {
        if (!$lot[2]) {
            continue;
        }
        $by = MCC_LAB_WEAR * (1 + 0.25 * max(0, lab_gen($day) - (int)$g)) * (1 + 0.2 * $over) * ($hard ? 1.8 : 1) * ($L['night'] > 0 ? 0.6 : 1);
        $lot[1] = min(10000, $lot[1] + (int)round($by));
        if ($lot[1] >= MCC_LAB_BREAK && $r(1, 10000) <= ($lot[1] - MCC_LAB_BREAK) / 2 + 500) {
            $lot[0]--;
            $note('A ' . lab_gen_name((int)$g) . ' gave out in the night, with a noise like a dropped tray. It had been wanting a service for some time.');
        }
    }
    unset($lot);
    $L['racks'] = array_filter($L['racks'], fn (array $x): bool => $x[0] > 0);
    $L['till'] += $b['let'] + $b['spill'] + $b['hire'] - $b['rent'] - $b['staff'] - $b['power'];
    if ($L['till'] < 0) {
        $note('The till could not pay for the day. The lights are off until you have put in the $' . number_format(-$L['till']) . ' that is owing.');
    }
    return $b;
}

/** Whatever came up in the night is left to run: half the time it does no harm. Returns whether it went well. */
function lab_let_run(array &$m, callable $r): bool
{
    $q = $m['ask'];
    $well = $r(1, 2) === 1;
    $m['skill'] = max(10, min(95, $m['skill'] + ($well ? 5 : -7)));
    $m['habits'] = trim($m['habits'] . ',' . $q, ',');
    $m['ask'] = $q . '!';
    return $well;
}

/** The last lesson is over: how good it is, what it does that nobody taught it, and whether anybody minds. */
function lab_finish(array &$m, int $day, bool $lead, callable $r): void
{
    $s = MCC_LAB_SOURCES[$m['source']];
    $m['skill'] = max(10, min(97, $m['skill'] + $r(-5, 5)));
    $m['habits'] = implode(',', array_slice(array_unique(array_filter([$s['habits'][$r(0, 2)], ...explode(',', $m['habits']), LAB_ODD[$r(0, count(LAB_ODD) - 1)]])), 0, 3));
    $m['made'] = $day;
    $m['thrums'] = 0;
    $m['days_left'] = 0;
    $m['state'] = 'shelf';
    if ($s['claim'] > 0 && $r(1, 100) <= $s['claim'] * ($lead ? 0.5 : 1)) {
        $m['state'] = 'claimed';
        $m['claim'] = max(50, (int)round(lab_worth($m['done']) * MCC_LAB_CLAIM[0] / 100));
    }
}
const LAB_ODD = ['a1', 'a2', 'a3', 'a4', 'a5', 'a6', 'a7', 'a8', 'a9', 'b1', 'b2', 'b3', 'b4', 'b5', 'b6', 'b7'];

/* ---- the database ---- */
function lab_unpack(?array $r): ?array
{
    if ($r === null) {
        return null;
    }
    foreach ($r as $k => $v) {
        if ($k !== 'racks' && $k !== 'diary') {
            $r[$k] = (int)$v;
        }
    }
    $racks = json_decode((string)$r['racks'], true);
    $r['racks'] = [];
    foreach (is_array($racks) ? $racks : [] as $g => $lot) {
        if (is_array($lot) && (int)($lot[0] ?? 0) > 0) {
            $r['racks'][(int)$g] = [(int)$lot[0], max(0, min(10000, (int)($lot[1] ?? 0))), (int)($lot[2] ?? 1)];
        }
    }
    krsort($r['racks']);
    $diary = json_decode((string)$r['diary'], true);
    $r['diary'] = is_array($diary) ? array_values(array_filter($diary, 'is_array')) : [];
    $r['place'] = min($r['place'], count(MCC_LAB_PLACES) - 1);
    $r['cool'] = min($r['cool'], count(MCC_LAB_COOL) - 1);
    return $r;
}

function lab_of(int $userid, bool $lock = false): ?array
{
    global $db;
    return lab_unpack($db->row('SELECT * FROM `v4_labs` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]));
}

function lab_ints(array $rows): array
{
    return array_map(function (array $r): array {
        foreach ($r as $k => $v) {
            if (!in_array($k, ['name', 'maker', 'who', 'trade', 'source', 'manner', 'state', 'habits', 'ask', 'client'], true)) {
                $r[$k] = (int)$v;
            }
        }
        return $r;
    }, $rows);
}

function lab_lets(int $userid): array
{
    global $db;
    return lab_ints($db->all('SELECT * FROM `v4_lab_lets` WHERE `userid` = ? ORDER BY `id`', [$userid]));
}

/** A player's models that have not been switched off. One whose trade, source or manner is not known any more is left out. */
function lab_models(int $userid): array
{
    global $db;
    return array_values(array_filter(lab_ints($db->all("SELECT * FROM `v4_lab_models` WHERE `userid` = ? AND `state` <> 'gone' ORDER BY `id` DESC", [$userid])), fn (array $m): bool => isset(MCC_LAB_TRADES[$m['trade']], MCC_LAB_MANNERS[$m['manner']]) && isset(MCC_LAB_SOURCES[$m['source']])));
}

/** What clients remember of a player: client => row. */
function lab_known(int $userid): array
{
    global $db;
    return array_column(lab_ints($db->all('SELECT * FROM `v4_lab_clients` WHERE `userid` = ?', [$userid])), null, 'client');
}

function lab_save(array &$L, bool $bump = true): void
{
    global $db;
    $L['ver'] += $bump ? 1 : 0;
    $L['kw'] = $L['till'] < 0 ? 0 : (int)round(lab_kw($L, 15));
    $L['diary'] = array_slice($L['diary'], 0, 8);
    $db->exec('UPDATE `v4_labs` SET `place` = ?, `cool` = ?, `till` = ?, `day` = ?, `seen` = ?, `night` = ?, `lead` = ?, `sales` = ?, `kw` = ?, `racks` = ?, `diary` = ?, `ver` = ? WHERE `userid` = ?',
        [$L['place'], $L['cool'], $L['till'], $L['day'], $L['seen'], $L['night'], $L['lead'], $L['sales'], $L['kw'], (string)json_encode((object)$L['racks']), (string)json_encode($L['diary'], JSON_INVALID_UTF8_SUBSTITUTE), $L['ver'], $L['userid']]);
}

function lab_model_save(array $m): void
{
    global $db;
    $db->exec('UPDATE `v4_lab_models` SET `state` = ?, `thrums` = ?, `days_left` = ?, `done` = ?, `skill` = ?, `habits` = ?, `ask` = ?, `made` = ?, `client` = ?, `fee` = ?, `strikes` = ?, `slips` = ?, `earned` = ?, `claim` = ? WHERE `id` = ?',
        [$m['state'], $m['thrums'], $m['days_left'], $m['done'], $m['skill'], $m['habits'], $m['ask'], $m['made'], $m['client'], $m['fee'], $m['strikes'], $m['slips'], $m['earned'], $m['claim'], $m['id']]);
}

/** Close every day that has ended since the last one, with the lab locked. Adds to $after what is to be done once it is all written. */
function lab_settle(array &$L, int $today, array &$after): void
{
    global $db;
    $until = $today - 1;
    if ($L['day'] < $until) {
        $uid = $L['userid'];
        $lets = lab_lets($uid);
        $models = lab_models($uid);
        for ($d = $L['day'] + 1; $d <= $until; $d++) {
            if ($d - $L['seen'] > MCC_LAB_AWAY) {
                array_unshift($L['diary'], ['d' => $d, 'dark' => 2, 'notes' => ['Nobody had looked in for a week, so everything was switched off and left as it was. It has cost you nothing.']]);
                break;
            }
            $b = lab_close($L, $models, $lets, $d, lab_temp($L['city'], $d), lab_price($d), fn (int $a, int $z): int => random_int($a, $z));
            foreach ($lets as $i => $l) {
                if (!empty($l['over'])) {
                    $db->exec('DELETE FROM `v4_lab_lets` WHERE `id` = ?', [$l['id']]);
                    unset($lets[$i]);
                } elseif (empty($b['dark'])) {
                    $db->exec('UPDATE `v4_lab_lets` SET `days_left` = ?, `held` = ? WHERE `id` = ?', [$l['days_left'], $l['held'], $l['id']]);
                }
            }
            foreach ($models as &$m) {
                if (empty($m['dirty'])) {
                    continue;
                }
                unset($m['dirty']);
                if (isset($m['left'])) {
                    if ($m['client'] !== 'own') {
                        $sour = $m['left'] === 'sacked' ? $d + 1 + MCC_LAB_SOUR : 0;
                        $db->run('INSERT INTO `v4_lab_clients` (`userid`, `client`, `days`, `slips`, `sour`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `days` = IF(VALUES(`sour`) > 0, 0, `days` + VALUES(`days`)), `slips` = `slips` + VALUES(`slips`), `sour` = GREATEST(`sour`, VALUES(`sour`))',
                            [$uid, $m['client'], $sour > 0 ? 0 : (lab_words('clients')[$m['client']]['days'] ?? 7), $m['strikes'], $sour]);
                    }
                    [$m['client'], $m['fee'], $m['strikes'], $m['days_left']] = ['', 0, 0, 0];
                    unset($m['left']);
                }
                if ($m['made'] === $d + 1 && $m['done'] > 0 && function_exists('grid_deed')) {
                    $after[] = fn () => grid_deed($uid, 'trained', max(1, intdiv($m['done'], 10)));
                }
                lab_model_save($m);
            }
            unset($m);
            if ($b['heat'] > 0) {
                $after[] = fn () => heat_add($uid, $b['heat'], 'were picked out by your own machine');
            }
            if ($b['wire'] !== '' && $d === $until) {
                $after[] = fn () => wire_post('event', $uid, $b['wire'], $L['city']);
            }
            unset($b['heat'], $b['wire']);
            if (empty($b['dark']) || empty($L['diary'][0]['dark'])) {
                array_unshift($L['diary'], $b);                    // the lights being off for a fortnight is one line
            }
        }
        $L['day'] = $until;
        $L['seen'] = $today;
        lab_save($L);
    } elseif ($L['seen'] < $today) {
        $L['seen'] = $today;
        lab_save($L, false);
    }
}

/**
 * One piece of work in the lab, with the player's row and then the lab locked, and every day closed that has ended. $work gets
 * the lab by reference, the player's level and place, and today; it returns an array when it is done, or a sentence saying
 * why not, before it has changed anything. $ver is what the page was drawn from; null asks for nothing but the closing.
 */
function lab_do(int $userid, ?int $ver, ?callable $work, ?int $now = null): array|string
{
    global $db;
    $today = firm_today($now);
    $out = 'You have no machines.';
    $after = [];
    $db->transaction(function () use ($db, $userid, $ver, $work, $today, &$out, &$after) {
        [$out, $after] = ['You have no machines.', []];
        $u = $db->row('SELECT `level`, `location` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $L = $u === null ? null : lab_of($userid, true);
        if ($L === null) {
            return;
        }
        $was = $L['ver'];
        lab_settle($L, $today, $after);
        if ($work === null) {
            $out = [];
            return;
        }
        if ($was !== $ver || $L['ver'] !== $was) {
            $out = $L['ver'] !== $was ? 'The day turned while you were looking at that. The books are done; look again, then decide.' : 'Something has changed since this page was drawn, perhaps by you, a moment ago. This is how things stand now.';
            return;
        }
        $out = $work($L, array_map('intval', $u), $today, $after);
        if (is_array($out)) {
            lab_save($L);
        }
    });
    foreach ($after as $do) {
        $do();
    }
    return $out;
}

/** Rent the first unit, in the city the player is standing in. Somebody left something running in it. */
function lab_open(int $userid, ?int $now = null): array|string
{
    global $db;
    $today = firm_today($now);
    $p = MCC_LAB_PLACES[0];
    $out = '';
    $db->attempt(function () use ($db, $userid, $today, $p, &$out) {
        $u = $db->row('SELECT `level`, `location` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($u === null || $db->value('SELECT 1 FROM `v4_labs` WHERE `userid` = ?', [$userid]) !== null) {
            $out = 'You have a unit already.';
            return false;
        }
        if ((int)$u['level'] < MCC_LAB_LEVEL) {
            $out = 'Nobody will run that much cable to you before level ' . MCC_LAB_LEVEL . '.';
            return false;
        }
        if (!wallet_take($userid, 'money', $p['price'])) {
            $out = 'It is ' . money_formatter($p['price']) . ' to fit the unit out, and you do not have it on you.';
            return false;
        }
        $db->insert('v4_labs', ['userid' => $userid, 'city' => (int)$u['location'], 'till' => $p['float'], 'day' => $today - 1, 'seen' => $today, 'opened' => $today, 'kw' => 46, 'racks' => json_encode([(string)max(0, lab_gen($today) - 1) => [1, 3500, 1]]), 'diary' => '[]']);
        $db->insert('v4_lab_models', ['userid' => $userid, 'name' => 'Derek', 'trade' => 'words', 'source' => 'library', 'manner' => 'plain', 'state' => 'shelf', 'term' => 5, 'done' => 60, 'skill' => 47, 'seed' => random_int(1, 1000000), 'habits' => 'te1,te2', 'made' => $today]);
        $out = ['money' => -$p['price']];
        return true;
    });
    return $out;
}

/** Everything a player can do: ['done' => what to say, 'money' => what it cost]. $p holds the form's fields, which are not to be trusted. */
function lab_act(int $userid, string $do, array $p, int $ver, ?int $now = null): array|string
{
    global $db;
    $n = fn (string $k): int => in_int($k, 0, $p);
    if ($do === 'mind') {                    // a company is locked before a player, here as everywhere
        $firm = $n('firm');
        return $db->transaction(function () use ($db, $userid, $firm, $ver, $n, $now) {
            $f = $db->row("SELECT `id`, `name` FROM `v4_firms` WHERE `id` = ? AND `owner` = ? AND `state` = 'open' FOR UPDATE", [$firm, $userid]);
            return $f === null ? 'That company is not yours, or its shutters are down.' : lab_do($userid, $ver, fn (array &$L, array $u, int $today) => lab_mind($L, $n('id'), $f, $today), $now);
        });
    }
    $act = fn (): array|string => lab_do($userid, $ver, function (array &$L, array $u, int $today, array &$after) use ($db, $userid, $do, $p, $n): array|string {
        $place = MCC_LAB_PLACES[$L['place']];
        $pay = fn (int $sum): bool => $sum <= 0 || wallet_take($userid, 'money', $sum);
        $short = fn (int $sum): string => 'That comes to ' . money_formatter($sum) . ', and you do not have it on you.';
        if ($L['till'] < 0 && !in_array($do, ['put', 'sell', 'claim', 'gone'], true)) {
            return 'The lights are off. ' . money_formatter(-$L['till']) . ' is owing: put it in the till first.';
        }
        switch ($do) {
            case 'put':
                $sum = $n('sum');
                if ($sum < 1 || $sum > 1000000000) {
                    return 'Put in how much?';
                }
                if (!$pay($sum)) {
                    return $short($sum);
                }
                $dark = $L['till'] < 0;
                $L['till'] += $sum;
                return ['money' => -$sum, 'done' => $dark && $L['till'] >= 0 ? 'The lights come on row by row, and the hum after them.' : 'It is in the till.'];
            case 'take':
                $sum = $n('sum');
                if ($sum < 1 || $sum > $L['till']) {
                    return 'There is ' . money_formatter(max(0, $L['till'])) . ' in the till.';
                }
                $L['till'] -= $sum;
                wallet_give($userid, 'money', $sum);
                return ['money' => $sum, 'done' => 'Out of the till and into your pocket.'];
            case 'buy':
                [$g, $q] = [$n('gen'), $n('n')];
                $shop = array_column(lab_shop($today), 1, 0);
                if (!isset($shop[$g]) || $q < 1 || !isset($p['gen'])) {
                    return 'Nobody is selling that.';
                }
                if (lab_racks($L) + $q > $place['racks']) {
                    return 'There is room for ' . ($place['racks'] - lab_racks($L)) . ' more, and no wall to knock through.';
                }
                $sum = $q * lab_rack_price($g, $today);
                if (!$pay($sum)) {
                    return $short($sum);
                }
                [$had, $worn, $on] = $L['racks'][$g] ?? [0, 0, 1];
                $L['racks'][$g] = [$had + $q, (int)round(($had * $worn + $q * $shop[$g]) / ($had + $q)), $on];
                return ['money' => -$sum, 'done' => ($q === 1 ? 'One ' . lab_gen_name($g) . ' comes' : $q . ' of the ' . lab_gen_name($g) . ' come') . ' off the lorry and ' . ($q === 1 ? 'is' : 'are') . ' humming by the time you have signed.'];
            case 'sell':
                [$g, $q] = [$n('gen'), $n('n')];
                if (!isset($p['gen'], $L['racks'][$g]) || $q < 1 || $q > $L['racks'][$g][0]) {
                    return 'You do not have that many.';
                }
                $sum = $q * lab_rack_resale($g, $L['racks'][$g][1], $today);
                $L['racks'][$g][0] -= $q;
                $L['racks'] = array_filter($L['racks'], fn (array $x): bool => $x[0] > 0);
                wallet_give($userid, 'money', $sum);
                return ['money' => $sum, 'done' => 'Two men came for ' . ($q === 1 ? 'it' : 'them') . ' with a trolley, and did not say where to.'];
            case 'switch':
                $g = $n('gen');
                if (!isset($p['gen'], $L['racks'][$g])) {
                    return 'There are none of those.';
                }
                $L['racks'][$g][2] = 1 - $L['racks'][$g][2];
                return ['done' => 'The ' . lab_gen_name($g) . ($L['racks'][$g][2] ? ' racks are awake.' : ' racks are asleep. They draw nothing, earn nothing and do not wear.')];
            case 'service':
                $sum = lab_service($L, $today);
                if ($sum < 1) {
                    return 'Nothing wants doing.';
                }
                if (!$pay($sum)) {
                    return $short($sum);
                }
                foreach ($L['racks'] as &$lot) {
                    $lot[1] = 0;
                }
                return ['money' => -$sum, 'done' => 'New fans, new paste, and the dust taken out by the bag. They sound ten years younger.'];
            case 'place':
                $to = MCC_LAB_PLACES[$L['place'] + 1] ?? null;
                if ($to === null || $u['level'] < $to['level']) {
                    return $to === null ? 'There is nothing bigger. You would have to buy the river.' : 'Nobody will let you ' . strtolower($to['name']) . ' before level ' . $to['level'] . '.';
                }
                if (!$pay($to['price'])) {
                    return $short($to['price']);
                }
                $L['place']++;
                $L['cool'] = 0;
                $L['till'] += $to['float'];
                return ['money' => -$to['price'], 'done' => 'Everything was moved in one night, on seven lorries, with a policeman eating a sandwich and asking nothing.'];
            case 'cool':
                $c = $n('to');
                $sum = (MCC_LAB_COOL[$c]['price'] ?? 0) * $place['racks'];
                if ($c <= $L['cool'] || $sum <= 0) {
                    return 'You have that, or better.';
                }
                if (!$pay($sum)) {
                    return $short($sum);
                }
                $L['cool'] = $c;
                return ['money' => -$sum, 'done' => $c === 2 ? 'The river goes in cold at one end and comes out warm at the other. There is already a duck.' : 'They are in, they are loud, and there is frost on the inside of one of them.'];
            case 'staff':
                $post = in_choice('post', array_keys(MCC_LAB_POSTS), '', $p);
                $who = $n('who');
                if ($post === '' || $who > 3 || $who === $L[$post]) {
                    return 'Nobody like that is looking for work.';
                }
                $had = $L[$post];
                if ($had > 0 && $L['till'] < $place['wage']) {
                    return 'They want paying for today first, and there is not ' . money_formatter($place['wage']) . ' in the till.';
                }
                $L['till'] -= $had > 0 ? $place['wage'] : 0;          // or they would sell, teach or sit up for nothing, and be gone by midnight
                $L[$post] = $who;
                return ['done' => $who === 0 ? lab_words($post)[($had - 1) % 3][0] . ' has been paid for today, handed in the keys, and shaken hands with a rack.' : lab_words($post)[$who - 1][0] . ' starts tonight.'];
            case 'let':
                $o = lab_offers($L, $today, $lets = lab_lets($userid))[$n('slot')] ?? null;
                if ($o === null || !isset($p['slot'])) {
                    return 'They have been and gone.';
                }
                if ($o['thrums'] > lab_cap($L, $today) - lab_booked($lets, lab_models($userid))) {
                    return 'You have not got that much free.';
                }
                $db->insert('v4_lab_lets', ['userid' => $userid, 'day' => $today, 'slot' => $n('slot'), 'who' => $o['who'], 'thrums' => $o['thrums'], 'rate' => $o['rate'], 'days_left' => $o['days']]);
                if ($o['way'] === 'shady') {
                    $after[] = fn () => heat_add($userid, 5, 'let your machines to somebody who paid in an envelope');
                }
                return ['done' => $o['name'] . ($o['days'] === 1 ? ' has them until midnight.' : " has them for {$o['days']} days.") . ' ' . ($o['way'] === 'end' ? 'They pay at the end.' : 'They pay at midnight.')];
            case 'train':
                return lab_train($L, $p, $today);
            case 'ask':
                $m = lab_mine($userid, $n('id'), 'training');
                $way = in_choice('way', ['back', 'on'], '', $p);
                $q = lab_words('nights')[$m['ask'] ?? ''] ?? null;
                if ($m === null || $q === null || $way === '') {
                    return 'That has been settled.';
                }
                if ($way === 'back') {
                    $m['ask'] .= '!';
                    $m['days_left']++;
                    lab_model_save($m);
                    return ['done' => $q[1] . ' It will take a day longer.'];
                }
                $well = lab_let_run($m, fn (int $a, int $z): int => random_int($a, $z));
                lab_model_save($m);
                return ['done' => $q[$well ? 2 : 3], 'bad' => !$well];
            case 'hire':
                $m = lab_mine($userid, $n('id'), 'shelf');
                $key = in_str('client', 16, '', $p);
                $c = lab_words('clients')[$key] ?? null;
                $known = $db->row('SELECT * FROM `v4_lab_clients` WHERE `userid` = ? AND `client` = ?', [$userid, $key]);
                $fee = $m === null || $c === null ? null : lab_fee($m, $key, $today, $known);
                if ($fee === null) {
                    return 'They do not want it.';
                }
                if ((int)($known['sour'] ?? 0) > $today) {
                    return 'They remember the last one. Try them after ' . firm_date((int)$known['sour'], 'j F') . '.';
                }
                if ($db->value("SELECT 1 FROM `v4_lab_models` WHERE `userid` = ? AND `state` = 'hired' AND `client` = ?", [$userid, $key]) !== null) {
                    return 'They have one of yours. Two of them would only agree with each other.';
                }
                lab_model_save(['state' => 'hired', 'client' => $key, 'fee' => $fee, 'days_left' => $c['days'], 'strikes' => 0] + $m);
                return ['done' => "{$m['name']} starts at once, for {$c['days']} days at " . money_formatter($fee) . ' a day.'];
            case 'back':
                $m = lab_mine($userid, $n('id'), 'hired');
                if ($m === null) {
                    return 'It is not at work.';
                }
                lab_model_save(['state' => 'shelf', 'client' => '', 'fee' => 0, 'days_left' => 0, 'strikes' => 0] + $m);
                if ($m['client'] === 'own') {
                    $db->exec('UPDATE `v4_firms` SET `tended` = ? WHERE `owner` = ? AND `tended` > ?', [$today, $userid, $today]);
                    return ['done' => "{$m['name']} has handed back the keys. From tomorrow the place will notice again whether you are in."];
                }
                return ['done' => "{$m['name']} has been called back. Nobody is offended, and nobody pays for today."];
            case 'claim':
                $m = lab_mine($userid, $n('id'), 'claimed');
                $way = in_choice('way', ['pay', 'fight'], '', $p);
                if ($m === null || $way === '') {
                    return 'That has been settled.';
                }
                if ($way === 'pay') {
                    if (!$pay($m['claim'])) {
                        return $short($m['claim']);
                    }
                    lab_model_save(['state' => 'shelf', 'claim' => 0] + $m);
                    return ['money' => -$m['claim'], 'done' => 'Paid, signed for, and forgotten by everybody but the model.'];
                }
                $lost = random_int(1, 100) <= MCC_LAB_CLAIM[1];
                lab_model_save(['state' => 'shelf', 'claim' => 0] + $m);
                if (!$lost) {
                    return ['done' => 'You said it had learnt all that by itself. The magistrate asked it. It agreed with him so warmly that he let it go.'];
                }
                $sum = (int)round($m['claim'] * MCC_LAB_CLAIM[2] / 100);
                $L['till'] -= $sum;
                $after[] = fn () => heat_add($userid, 6, 'taught a machine with somebody else\'s letters');
                return ['done' => 'You denied it. Your own machine was called as a witness and told the court everything, with page numbers. ' . money_formatter($sum) . ' comes out of the till.', 'bad' => true];
            case 'gone':
                $m = lab_mine($userid, $n('id'), 'shelf') ?? lab_mine($userid, $n('id'), 'claimed');
                if ($m === null) {
                    return 'It is not on the shelf.';
                }
                lab_model_save(['state' => 'gone', 'claim' => 0] + $m);
                $last = lab_words('last');
                return ['done' => $last[$m['seed'] % count($last)]];
        }
        return 'Nobody knows how to do that.';
    }, $now);
    if ($do !== 'back') {
        return $act();
    }
    return $db->transaction(function () use ($db, $userid, $act): array|string {          // one called back may have had the keys of a company: those first, as above
        $db->all('SELECT `id` FROM `v4_firms` WHERE `owner` = ? ORDER BY `id` FOR UPDATE', [$userid]);
        return $act();
    });
}

function lab_mine(int $userid, int $id, string $state): ?array
{
    global $db;
    $m = $db->row('SELECT * FROM `v4_lab_models` WHERE `id` = ? AND `userid` = ? AND `state` = ? FOR UPDATE', [$id, $userid, $state]);
    return $m === null ? null : lab_ints([$m])[0];
}

function lab_service(array $L, int $day): int
{
    $sum = 0.0;
    foreach ($L['racks'] as $g => [$n, $worn]) {
        $sum += $n * lab_rack_price((int)$g, $day) * MCC_LAB_SERVICE * $worn / 10000;
    }
    return (int)round($sum);
}

/** A model put in the office of the player's own company: for a week the place counts as minded, whoever is there. */
function lab_mind(array &$L, int $id, array $firm, int $today): array|string
{
    global $db;
    $m = $L['till'] < 0 ? null : lab_mine($L['userid'], $id, 'shelf');
    if ($m === null || lab_fresh($m, $today) < MCC_LAB_FRESH[2]) {
        return 'It is not fit to be left in charge of anything.';
    }
    if ($db->value("SELECT 1 FROM `v4_lab_models` WHERE `userid` = ? AND `state` = 'hired' AND `client` = 'own'", [$L['userid']]) !== null) {
        return 'One of them is minding a shop for you already. Two would hold meetings.';
    }
    $db->exec('UPDATE `v4_firms` SET `tended` = GREATEST(`tended`, ?) WHERE `id` = ?', [$today + 7, (int)$firm['id']]);
    lab_model_save(['state' => 'hired', 'client' => 'own', 'fee' => 0, 'days_left' => 7, 'strikes' => 0] + $m);
    return ['done' => "{$m['name']} has the chair, the keys and the kettle. For a week the place will not notice whether you are in."];
}

function lab_train(array &$L, array $p, int $today): array|string
{
    global $db;
    $uid = $L['userid'];
    $source = in_choice('source', array_keys(MCC_LAB_SOURCES), '', $p);
    $trade = in_choice('trade', array_keys(MCC_LAB_TRADES), '', $p);
    $manner = in_choice('manner', array_keys(MCC_LAB_MANNERS), '', $p);
    $days = in_int('days', 0, $p);
    $share = in_int('share', 0, $p);
    $name = trim((string)preg_replace('/\s+/', ' ', in_str('name', 24, '', $p)));
    if ($source === '' || $trade === '' || $manner === '' || !isset(MCC_LAB_TERMS[$days]) || !in_array($share, [25, 50, 100], true)) {
        return 'Choose what it learns from, for what trade, how long, how, and with how much of the hall.';
    }
    if (!preg_match('/^[A-Za-z][A-Za-z \'.-]{1,23}$/', $name)) {
        return 'A name is two to twenty-four letters. It has to be able to spell it.';
    }
    $models = lab_models($uid);
    if (count($models) >= MCC_LAB_PLACES[$L['place']]['shelf']) {
        return 'The shelf is full. Switch one off first, if you can look at it while you do it.';
    }
    $free = lab_cap($L, $today) - lab_booked(lab_lets($uid), $models);
    $thrums = (int)floor(min($free, lab_cap($L, $today) * $share / 100));
    if ($thrums < 2 || ($share < 100 && $thrums < (int)floor(lab_cap($L, $today) * $share / 100))) {
        return 'You have not got that much free.';
    }
    $copy = null;
    if ($source === 'self') {
        $copy = array_values(array_filter($models, fn (array $m): bool => $m['made'] > 0))[0] ?? null;
        if ($copy === null) {
            return 'You have no model for it to copy.';
        }
    }
    $sum = lab_data_cost($source, $thrums, $days);
    if ($sum > 0 && !wallet_take($uid, 'money', $sum)) {
        return 'What it is to read comes to ' . money_formatter($sum) . ', and you do not have it on you.';
    }
    $db->insert('v4_lab_models', ['userid' => $uid, 'name' => $name, 'trade' => $trade, 'source' => $source, 'manner' => $manner, 'state' => 'training', 'thrums' => $thrums, 'term' => $days, 'days_left' => $days, 'skill' => lab_skill($source, $trade, $days, $L['lead'] > 0, $copy), 'seed' => random_int(1, 1000000)]);
    return ['money' => -$sum, 'done' => "The door is shut and {$name} has started reading. Come back when it has something to say, which will be before it should."];
}

/* ---- for the rest of the game ---- */
/** What the halls draw now, in megawatts, this city's own three included. No query: the figure is kept in the settings, and lab.php sees to it. */
function lab_power(?int $now = null): int
{
    return MCC_LAB_BASE_MW + (int)explode('|', (string)($GLOBALS['set']['engine_lab_mw'] ?? ''))[0];
}

/** Add up what every hall draws, at most every ten minutes. Called by lab.php. */
function lab_power_tick(int $now): void
{
    global $db, $set;
    $was = (string)($set['engine_lab_mw'] ?? '');
    if ((int)(explode('|', $was)[1] ?? 0) > $now - 600) {
        return;
    }
    $kw = (int)$db->value('SELECT COALESCE(SUM(`kw`), 0) FROM `v4_labs` WHERE `seen` >= ?', [firm_today($now) - MCC_LAB_AWAY], 0);
    setting_put('engine_lab_mw', (int)round($kw / 1000) . '|' . $now);
}
