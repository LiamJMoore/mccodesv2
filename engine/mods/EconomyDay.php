<?php
declare(strict_types=1);

/**
 * LMCodes: how a day of the economy is worked out (engine/mods/Economy.php says what it is for).
 *
 * THE SUM is econ_model(): yesterday's lines, what was counted, and what the Reserve is doing go in, today's lines come out. It asks no database and no clock, so tools/dev/economy_year.php can play a year of it
 *     in a second. In the order it happens:
 *   WHAT THERE IS TO BUY. Bread, fuel and medicine come from residents' companies that are really there (MCC_ECON_FROM), by the custom they have. A city is short when they bring each mouth less than it is used to:
 *     a company closed, a trade on strike, or a crowd of newcomers. What it is used to creeps after what is so, so nothing stays "short" for ever, and a city with little of its own is always a little dearer.
 *     Crates players brought in make things cheaper for a while. What moves prices in shops (LivingMarket.php) is read, and never written.
 *     What has come over a city (econ_troubles()) is on the price while it lasts: a bad harvest, a hard winter, water, a war, a general strike. What is broken is not lived in that day, and is counted again when it is mended.
 *   NEXT DOOR. Bread, fuel and medicine travel, so prices lean on those of other cities, the nearer the more. An embargo, a border or a war makes the road longer, and a trade deal shorter. Houses do not travel.
 *   RENT is people against homes. When it is worth it there is building, and a home takes a fortnight; when it is not, nobody mends a roof.
 *   MONEY. What residents and their companies have for each head, against what people are used to (v4_econ.anchor, which follows at three in the hundred a day), leans on every price, about a week late. A dear
 *     rate makes some of it lie still, a cheap one sends it out of the house, and people who no longer trust it spend it quickly.
 *   WAGES go after what living costs, slowly up and more slowly down, and give way where many have no work.
 *   TRADE is how companies do for it: whether a wage buys anything, who is idle, what the Reserve asks, whether anybody lends. Companies then hire or do not, by their own rules, and tomorrow's count says so.
 *
 * Every price is kept as a logarithm of the usual (0 is the usual, 0.1 about a tenth more), because then ten up and ten down are the same distance. The day goes a small part of the way to where it is going, and never
 * more than MCC_ECON_MOVE: about 5.5 in the hundred. Only a price the Reserve held down, and has let go, may go faster.
 *
 * THE WORK is econ_step(), one house step, a small piece at a time: count the residents, work the day out, then the Reserve's part (EconomyBank.php) and the people's (EconomyPeople.php). A day that was missed is not made
 * up for: a city that stood still for a month wakes to the next day, not to a famine.
 */
const MCC_ECON_EVERY = 300;                // seconds between two steps. A day takes ten to seventeen, about forty while money is printed, up to 75 with several levers on, and then asks for nothing (where there are three places a minute it has about 134 of them); at 120 the companies and gangs would miss their minute too often while it lasts (tests/v4/throng_engine.php)
const MCC_ECON_MS = 8.0;                   // pieces are done one after another for this long
const MCC_ECON_PARTS = 20;                 // stretches the residents are counted in
const MCC_ECON_TRIES = 5;                  // so often a piece that breaks is tried again before the day goes on without it
const MCC_ECON_MOVE = 0.055;               // the most a price moves in a day, as a logarithm
const MCC_ECON_LOOSE = 0.11;               // and one that was held down, once it is let go
const MCC_ECON_GO = ['bread' => 0.14, 'fuel' => 0.16, 'medicine' => 0.12, 'rent' => 0.08];       // part of the way that is gone in a day
/** Who brings what: a company of the kind with ordinary custom counts for so much. */
const MCC_ECON_FROM = [
    'bread' => ['cart' => 3, 'brewery' => 3, 'trucks' => 3, 'ships' => 3, 'stand' => 1], 'fuel' => ['rig' => 8, 'mine' => 7, 'ships' => 3, 'trucks' => 2, 'garage' => 2], 'medicine' => ['airline' => 6, 'laundry' => 3, 'ships' => 3, 'trucks' => 2, 'press' => 1],
];
/** What players carry that helps. Of anything else a third counts: no lorry comes with only one thing in it. */
const MCC_ECON_CRATES = [
    'bread' => ['coffee', 'tea', 'sardines', 'honey', 'salt', 'cheese', 'caviar', 'spice', 'truffles', 'oysters', 'lobsters', 'peaches'], 'fuel' => ['lamps', 'tyres', 'rope', 'blueprints'], 'medicine' => ['soap', 'brandy', 'lenses', 'gin'],
];
const MCC_ECON_STRUCK = 0.8;               // part of what a trade brings that a strike stops
const MCC_ECON_SHRINK = 120;               // so many people as if from everywhere are counted in with a city's own, or a village would have a famine whenever one cart broke down
const MCC_ECON_CREEP = 0.03;               // part of the way a day that what people are used to goes after what is so
const MCC_ECON_HOARD = 0.30;               // money is never reckoned further than this from what people are used to: a young game grows rich very fast
const MCC_ECON_PASS = 0.9;                 // part of the money that is over (or missing) which ends up in prices
const MCC_ECON_LAG = 6;                    // days two thirds of that take. With the days a price needs to move it is about a week and a half before anybody notices
const MCC_ECON_IDLE = 0.10;                // of those who want work, so many have none in an ordinary year
const MCC_ECON_BETWEEN = 0.04;             // and so many at the least: somebody is always between two jobs
const MCC_ECON_FULL = 0.93;                // homes lived in, in an ordinary year
const MCC_ECON_BUILD = 14;                 // days a home takes
const MCC_ECON_MEND = 0.0018;              // part of the homes that falls down in an ordinary day, and is built in one

/** What an act does to a price while it is on, as a logarithm, when there is nothing at all of what is short (v4_act.short, which goes down when anybody carries some there): kind => [good, how much, in words]. */
const MCC_ECON_ACTS = [
    'harvest' => ['bread', 0.32, 'A bad harvest, and a queue for what there is'], 'cold' => ['fuel', 0.32, 'A hard winter, and the coal is on the other side of the river'], 'storm' => ['fuel', 0.20, 'The storm had the lamp oil'], 'heat' => ['medicine', 0.12, 'A heatwave, and ice goes to whoever is carried in'],
];
const MCC_ECON_GOOD_YEAR = 0.06;           // and what a good year takes off bread there, for each point of its strength
const MCC_ECON_FLOOD = ['rising' => [0.10, 0.10], 'high' => [0.25, 0.35], 'falling' => [0.12, 0.30], 'home' => [0.0, 0.30]];       // what the water puts on bread and fuel (half as much on medicine), and the part of the homes it is in
const MCC_ECON_WAR = ['bread' => 0.12, 'fuel' => 0.08, 'medicine' => 0.12];
const MCC_ECON_BROKEN = 'There are homes nobody can sleep in, and somebody has to have them in';
const MCC_ECON_HARMED = 0.6;               // of the homes in a block that is all in pieces, so many cannot be slept in
const MCC_ECON_HIT = 0.32;                 // all of that together puts no more than this on a price
const MCC_ECON_ROADS = ['embargo' => 400, 'shut' => 150, 'toll' => 60, 'war' => 600, 'out' => 150, 'trade' => 0.6];       // miles that a road is as good as longer for prices; for a trade deal, the part of it that is left

/** Reasons that are one city's, and say nothing of all of them together. */
const MCC_ECON_LOCAL = ['Fewer companies are bringing it in than there were', 'More companies are bringing it in than there were', 'It fetches more next door, so some of it goes there', 'It is cheaper next door, and carts have wheels',
    'Little of what is eaten here is made here', 'They bake and brew here', 'Every sack of coal comes from somewhere else', 'It is dug up and landed here', 'The nearest good chemist is in another city', 'The chemists\' suppliers are round the corner',
    'Money lives here, and shopkeepers have noticed', 'Nobody here has much, and shopkeepers know it', 'Money lives here, and landlords have noticed', 'Nobody here has much, and landlords know it', 'People have taken to living here', 'The district has gone out of fashion'];

/** Never more than $most either way, and nearly what it is while it is small. */
function econ_soft(float $x, float $most): float
{
    return $most * tanh($x / $most);
}

function econ_clamp(float $x, float $low, float $high): float
{
    return max($low, min($high, $x));
}

/** Something that wanders between -1 and 1 over weeks: the harvest, a good road, a bad ship. The same for the same name and day, always. */
function econ_hum(string $of, int $day): float
{
    $sum = 0.0;
    foreach ([[26, 0.7], [11, 0.3]] as [$long, $much]) {
        $at = $day + (crc32("econ/{$of}/{$long}") & 0xffff) % $long;     // not everything turns on the same day
        $k = intdiv($at, $long);
        $x = ($at % $long) / $long;
        $x = $x * $x * (3 - 2 * $x);
        $n = fn (int $k): float => (int)hexdec(substr(md5("econ/{$of}/{$long}/{$k}"), 0, 7)) / 0x8000000 - 1;
        $sum += $much * ($n($k) * (1 - $x) + $n($k + 1) * $x);
    }
    return $sum;
}

/** The part of the able without work, 0 to 100. */
function econ_idle(array $row): float
{
    $able = (int)($row['able'] ?? 0);
    return $able < 1 ? 0.0 : round(100 * max(0, $able - (int)($row['jobs'] ?? 0)) / $able, 1);
}

/**
 * How many want a day's work on a payroll. Most residents never do: they have a corner, a gang, a company of their own, or an uncle. Asking who has a job would find two in three without one, and asking who drives
 * himself (resident_drive()) would find the same number whatever companies do. So it is a share of the people, and it follows slowly what there is: with 2,500 to 3,200 jobs for ten thousand, about 28 to 36 in the
 * hundred want one, and about one in ten of those has none (MCC_ECON_IDLE). When companies let people go the idle are many the next morning; if the jobs stay away, people stop asking, two in the hundred of the way
 * a day; when there are more of them people hear of it, and come to ask, three times as fast. It goes by shares, so a game of five hundred is reckoned the same way. Where there are no companies at all nobody looks for work in one.
 * $jobs: the part of them who have one. $was: yesterday's share or null; $go: how fast it falls. Returns today's.
 */
function econ_share(?float $was, float $jobs, float $to, float $go): float
{
    return min(1, max($jobs / (1 - MCC_ECON_BETWEEN), $was === null ? $to : $was + ($to > $was ? 3 * $go : $go) * ($to - $was)));
}

/** What the residents' companies of a city bring of each good, and what they would without a strike: [good => [now, else]]. $firms: kind => custom, 1 being one ordinary company. */
function econ_brings(array $firms, array $struck): array
{
    $out = [];
    foreach (MCC_ECON_FROM as $good => $kinds) {
        $now = $all = 0.0;
        foreach ($kinds as $kind => $much) {
            $n = $much * (float)($firms[$kind] ?? 0);
            $all += $n;
            $now += $n * (isset($struck[$kind]) ? 1 - MCC_ECON_STRUCK : 1);
        }
        $out[$good] = [$now, $all];
    }
    return $out;
}

/**
 * A day. $in:
 *   day; was: [city => yesterday's line, st unpacked], city 0 too, [] on the first day
 *   now: [city => [folk, jobs, money, ill, firms (kind => custom), struck (kind => anything), crates (good => as many as came lately), market (food, fuel, medicine, work => [[how much, why], ...])]]
 *     and, where something has come over it (econ_troubles()): hit (good => [words => how much, as a logarithm]), lost (part of the homes nobody can sleep in)
 *   miles: [city => [city => miles]]; anchor: money a head that people are used to, 0 when nobody knows; rate, calm: the Reserve's (v4_econ)
 *   fx: what its levers do today (econ_effects()): caps [city => [good => thousandths]], after [[city, good, by], ...] what a cap that is over has held back, fees [city => thousandths], credit 0-1. City 0 is every city
 * Returns [city => today's line], city 0, all of them, last. What tomorrow needs is in st: f the prices as they would be, p as they are, w, t, h homes, b what is being built, n and a what the city is used to, x what a cap
 * has emptied; for people: why [[words, weight, good], ...], biggest first, short [good, words]. In city 0 also l and v (what money and its haste have done to prices), anchor, save.
 */
function econ_model(array $in): array
{
    $day = (int)$in['day'];
    $was = $in['was'] ?? [];
    $now = $in['now'];
    ksort($now);
    unset($now[0]);
    $fx = ($in['fx'] ?? []) + ['caps' => [], 'fees' => [], 'credit' => 1.0, 'after' => []];
    $after = [];
    foreach ($fx['after'] as $a) {
        $after[(int)$a['city']][$a['good']] = max($after[(int)$a['city']][$a['good']] ?? 0, (int)$a['by']);
    }
    $credit = econ_clamp((float)$fx['credit'], 0, 1);
    $i = econ_clamp(((int)($in['rate'] ?? MCC_ECON_RATE[2]) - MCC_ECON_RATE[2]) / 50, -1, 3);        // 0 as usual, -1 for nothing at all, 3 for the dearest there is
    $all = $was[0]['st'] ?? [];
    $folk = max(1, array_sum(array_column($now, 'folk')));
    $jobs = array_sum(array_column($now, 'jobs'));
    $money = array_sum(array_column($now, 'money'));

    // money: how much for each head, against what people are used to
    $head = max(0.0, $money / $folk);
    $anchor = (float)($in['anchor'] ?? 0);
    $over = $head < 1 || $anchor < 1 ? 0.0 : econ_clamp(log($head / $anchor), -MCC_ECON_HOARD, MCC_ECON_HOARD);
    $anchor = $head < 1 ? $anchor : ($anchor < 1 ? $head : econ_clamp($anchor * exp(MCC_ECON_CREEP * log($head / $anchor)), $head * exp(-MCC_ECON_HOARD), $head * exp(MCC_ECON_HOARD)));
    $trust = 0.0015 * (70 - econ_clamp((float)($in['calm'] ?? 70), 0, 100));
    $level = (float)($all['l'] ?? 0);
    $level += (MCC_ECON_PASS * ($over + max(0, $trust)) - $level) / MCC_ECON_LAG;
    $haste = (float)($all['v'] ?? 0);                                    // what the rate does to it
    $haste += (MCC_ECON_PASS * ($i > 0 ? -0.05 : -0.07) * $i - $haste) / MCC_ECON_LAG;

    // what every city together brings each mouth, and is used to
    $brings = array_map(fn (array $c): array => econ_brings($c['firms'] ?? [], $c['struck'] ?? []), $now);
    $known = $all === [] ? 0 : (int)($all['k'] ?? 99);                   // days it has been counting. A young one learns faster what is usual: its first companies are not a glut
    $each = $used = [];
    foreach (array_keys(MCC_ECON_FROM) as $good) {
        $each[$good] = array_sum(array_map(fn (array $b): float => $b[$good][1], $brings)) / $folk;
        $old = (float)($all['n'][$good] ?? 0);
        $used[$good] = $old <= 0 || $each[$good] <= 0 ? $each[$good] : econ_clamp($old * ($each[$good] / $old) ** max(MCC_ECON_CREEP, 1 / ($known + 1)), $each[$good] / 2, $each[$good] * 2);
    }
    $ill = array_sum(array_map(fn (array $c): int => (int)($c['ill'] ?? 0), $now)) / $folk;
    $wants = $jobs < 1 ? 0.0 : econ_share($all['a'] ?? null, $jobs / $folk, $jobs / $folk / (1 - MCC_ECON_IDLE), 0.03);

    $out = [];
    foreach ($now as $city => $c) {
        $out[$city] = econ_city($city, $c, $was, [
            'folk' => $folk,
            'day' => $day, 'i' => $i, 'credit' => $credit, 'head' => $head, 'over' => $over, 'level' => $level, 'haste' => $haste, 'each' => $each, 'used' => $used, 'ill' => $ill, 'illused' => (float)($all['ill'] ?? $ill), 'wants' => $wants,
            'brings' => $brings[$city], 'miles' => $in['miles'][$city] ?? [], 'caps' => ($fx['caps'][$city] ?? []) + ($fx['caps'][0] ?? []), 'after' => ($after[$city] ?? []) + ($after[0] ?? []), 'fees' => (int)econ_clamp((float)($fx['fees'][$city] ?? $fx['fees'][0] ?? 1000), ...MCC_ECON_FEES),
        ]) + ['rate' => (int)($in['rate'] ?? MCC_ECON_RATE[2])];
    }

    // all of them: by how many live there, and what there is of a thing added up
    $sum = ['day' => $day];
    foreach (['bread', 'rent', 'fuel', 'medicine', 'cost', 'wage', 'trade'] as $col) {
        $n = array_sum(array_map(fn (array $r): float => $r[$col] * $r['folk'], $out));
        $sum[$col] = $folk === 1 && $n < 1 ? 1000 : (int)round($n / $folk);
    }
    foreach (['folk', 'able', 'jobs', 'homes', 'building', 'money', 'strikes'] as $col) {
        $sum[$col] = array_sum(array_column($out, $col));
    }
    $why = [];
    $local = array_merge(MCC_ECON_LOCAL, ...array_map(fn (array $c): array => array_merge([MCC_ECON_BROKEN], ...array_map(array_keys(...), array_values($c['hit'] ?? []))), array_values($now)));
    foreach ($out as $r) {
        foreach ($r['st']['why'] as [$words, $much, $good]) {
            if (in_array($words, $local, true)) {                // one city's bakery is not the country's
                continue;
            }
            $why[$good . '|' . $words] = ($why[$good . '|' . $words] ?? 0) + $much * $r['folk'] / $folk;
        }
    }
    $out[0] = $sum + ['rate' => (int)($in['rate'] ?? MCC_ECON_RATE[2]), 'st' => [
        'k' => min(99, $known + 1), 'l' => round($level, 5), 'v' => round($haste, 5), 'anchor' => (int)round($anchor), 'save' => (int)round(1000 - ($i > 0 ? 55 : 100) * $i), 'n' => array_map(fn (float $x): float => round($x, 7), $used), 'a' => round($wants, 5),
        'ill' => round(($all['ill'] ?? $ill) + 0.05 * ($ill - ($all['ill'] ?? $ill)), 5), 'why' => econ_reasons_kept($why, 10),
    ]];
    return $out;
}

/** The heaviest of these, as they are kept. $why: 'good|words' => weight. */
function econ_reasons_kept(array $why, int $most): array
{
    uasort($why, fn (float $a, float $b): int => abs($b) <=> abs($a));
    $out = [];
    foreach ($why as $key => $much) {
        if (count($out) >= $most || abs($much) < 3) {
            break;
        }
        [$good, $words] = explode('|', $key, 2);
        $out[] = [$words, (int)round($much), $good];
    }
    return $out;
}

/** One city's day, for econ_model(). $w: what is the same for all of them, and what of it is for this one. */
function econ_city(int $city, array $c, array $was, array $w): array
{
    $day = $w['day'];
    $folk = max(0, (int)$c['folk']);
    $jobs = min($folk, max(0, (int)$c['jobs']));
    $big = $folk / ($folk + MCC_ECON_SHRINK);                            // how far a city's own figures are believed
    $new = !isset($was[$city]['st']);
    $st = $was[$city]['st'] ?? [];
    $free = ($st['f'] ?? []) + array_fill_keys(array_keys(MCC_ECON_GOODS), 0.0);          // what each would cost, if nobody held it down
    $shown = ($st['p'] ?? []) + $free;
    $empty = ($st['x'] ?? []) + array_fill_keys(array_keys(MCC_ECON_GOODS), 0.0);
    foreach ($w['after'] as $good => $by) {                              // the Reserve's own reckoning of what is missing, where it is the higher
        if (isset($empty[$good]) && !isset($w['caps'][$good])) {
            $empty[$good] = max($empty[$good], log(1 + econ_clamp($by, 0, 250) / 1000));
        }
    }
    $wage = (float)($st['w'] ?? 0);
    $trade = (float)($st['t'] ?? 0);
    $lived = log(max(1, (int)($was[$city]['cost'] ?? 1000)) / 1000);
    $real = $wage - $lived;                                              // whether a wage buys anything

    // who wants work, and has none
    $here = $folk < 1 ? 0.0 : $jobs / $folk / (1 - MCC_ECON_IDLE);       // where there is no company, few ask for a place in one
    $wants = $w['wants'] <= 0 ? 0.0 : econ_share($st['a'] ?? null, $folk < 1 ? 0.0 : $jobs / $folk, 0.25 * $w['wants'] + 0.75 * $here, 0.04);
    $able = $w['wants'] <= 0 ? $jobs : min($folk, max((int)round($wants * $folk), $jobs));
    $idle = $able < 1 ? 0.0 : ($able - $jobs) / $able * $big + MCC_ECON_IDLE * (1 - $big) - MCC_ECON_IDLE;

    $rich = $folk < 1 || $w['head'] < 1 ? 0.0 : $big * econ_soft(0.06 * log(max(0.01, (float)$c['money'] / $folk / $w['head'])), 0.09);
    $press = ['There is more money about than there are things to buy' => max(0, $w['level']), 'Money is tight' => min(0, $w['level']), 'The Reserve\'s dear rate keeps money in the drawer' => min(0, $w['haste']), 'Money is cheap to borrow, and is being spent' => max(0, $w['haste'])];
    $why = [];
    $short = [];
    $target = [];
    foreach (array_keys(MCC_ECON_FROM) as $good) {
        $parts = $press;
        // what there is for each mouth, against what the city is used to
        $mean = $w['each'][$good];
        $has = fn (float $n): float => $mean <= 0 ? 0.0 : log(max(0.05, ($n + MCC_ECON_SHRINK * $mean) / ($folk + MCC_ECON_SHRINK) / $mean));
        [$got, $else] = $w['brings'][$good];
        $used = $st['n'][$good] ?? $has($else);
        $st['n'][$good] = round($used + MCC_ECON_CREEP * ($has($else) - $used), 5);
        $miss = 0.45 * ($used - $has($else));
        $miss = ($c['lost'] ?? 0) > 0 ? max(0.0, $miss) : $miss;         // people who had to leave are no glut of bread
        $parts[['bread' => $used < 0 ? 'Little of what is eaten here is made here' : 'They bake and brew here', 'fuel' => $used < 0 ? 'Every sack of coal comes from somewhere else' : 'It is dug up and landed here',
            'medicine' => $used < 0 ? 'The nearest good chemist is in another city' : 'The chemists\' suppliers are round the corner'][$good]] = econ_soft(-0.13 * $used, 0.12);
        $parts[$miss > 0 ? MCC_ECON_LOCAL[0] : MCC_ECON_LOCAL[1]] = econ_soft($miss, 0.22);
        $parts['The people who bring it are on strike'] = econ_soft(0.45 * ($has($else) - $has($got)), 0.25);
        $all = $mean <= 0 || $w['used'][$good] <= 0 ? 0.0 : 0.4 * log($w['used'][$good] / $mean);
        $parts[$all > 0 ? 'There is less of it in the whole country' : 'There is plenty of it in the whole country'] = econ_soft($all, 0.18);
        // what players carried in
        $crates = 0.0;
        foreach ($c['crates'] ?? [] as $what => $n) {
            $crates += $n * (in_array($what, MCC_ECON_CRATES[$good], true) ? 1 : 0.33);
        }
        $parts['Freight has been coming in from other cities'] = -econ_soft(0.35 * log(1 + 3 * $crates / ($folk + MCC_ECON_SHRINK)), 0.10);
        // what moves it in shops, by half
        $market = $c['market'][['bread' => 'food'][$good] ?? $good] ?? [];
        $swing = 0.5 * array_sum(array_column($market, 0));
        $fit = $swing == 0 ? 0 : 0.5 * econ_soft($swing, 0.12) / $swing;
        foreach ($market as [$much, $words]) {
            $words = strtr((string)$words, ['|' => ' ', 'People like you have been' => 'Visitors have been']);
            $parts[$words] = ($parts[$words] ?? 0) + $fit * $much;
        }
        // weeks are not all alike
        $hum = 0.045 * econ_hum("{$good}/{$city}", $day) + 0.04 * econ_hum($good, $day);
        $parts[['bread' => $hum > 0 ? 'A thin month at the mills' : 'A good month at the mills', 'fuel' => $hum > 0 ? 'Barges are late and nobody will say why' : 'The barges have been on time', 'medicine' => $hum > 0 ? 'A bad batch, poured away' : 'The laboratories have caught up'][$good]] = $hum;
        $season = ['bread' => 0.0, 'fuel' => 0.05, 'medicine' => 0.02][$good] * cos(2 * M_PI * ($day - 15) / 365.25);        // day 0 was a first of January
        $parts[$season > 0 ? 'It is the cold half of the year' : 'It is the warm half of the year'] = $season;
        // what people have to spend, and what it costs to serve them
        $parts[$real > 0 ? 'A week\'s wage goes further than it did, and people buy more' : 'A week\'s wage does not go far, and people buy less'] = econ_soft(0.25 * $real, 0.05);
        $parts['Too many here have no wage to spend'] = -max(0, econ_soft(0.18 * $idle, 0.05));
        $parts[$wage > 0 ? 'Wages have gone up, and somebody has to pay them' : 'Hands are cheap'] = ['bread' => 0.22, 'fuel' => 0.15, 'medicine' => 0.25][$good] * $wage;
        $parts[$rich > 0 ? 'Money lives here, and shopkeepers have noticed' : 'Nobody here has much, and shopkeepers know it'] = $rich;
        if ($good === 'medicine' && $folk > 0) {
            $sick = econ_soft(1.5 * $big * ((int)($c['ill'] ?? 0) / $folk - $w['illused']), 0.14);
            $parts[$sick > 0 ? 'More people are in bed than usual' : 'Hardly anybody is ill'] = $sick;
        }
        $hit = array_filter($c['hit'][$good] ?? []);                         // what has come over the city: econ_troubles()
        $all = array_sum($hit);
        foreach ($hit as $words => $n) {
            $parts[$words] = abs($all) < 0.001 ? $n : $n * econ_soft($all, MCC_ECON_HIT) / $all;
        }
        $parts[isset($w['caps'][$good]) ? 'The price is held down, so less of it is sent here' : 'The price was held down, and the shelves are not full again'] = $empty[$good];
        $own = array_sum($parts);
        // next door
        $near = $much = 0.0;
        foreach ($w['miles'] as $other => $miles) {
            if ($other !== $city && isset($was[$other]['st']['f'][$good])) {
                $n = exp(-$miles / 250) * sqrt(max(1, (int)$was[$other]['folk']));
                $much += $n;
                $near += $n * $was[$other]['st']['f'][$good];
            }
        }
        if ($much > 0) {
            $pull = 0.35 * (1 - exp(-$much / 40)) * ($near / $much - $own);
            $parts[$pull > 0 ? MCC_ECON_LOCAL[2] : MCC_ECON_LOCAL[3]] = $pull;
            $own += $pull;
        }
        $target[$good] = econ_soft($own, $own > 0 ? 0.46 : 0.35);          // short of both ends, so that it always has somewhere to go
        econ_say($why, $parts, $good);
    }

    // rent: people and homes
    $homes = (float)($st['h'] ?? ($folk / MCC_ECON_FULL + 2) * (1 + 0.05 * econ_hum("homes/{$city}", 0)));
    $line = array_slice(array_pad($st['b'] ?? array_fill(0, MCC_ECON_BUILD, $homes * MCC_ECON_MEND), MCC_ECON_BUILD, 0.0), 0, MCC_ECON_BUILD);
    if (!$new && isset($was[0]['folk'], $was[$city]['folk']) && abs($w['folk'] / max(1, (int)$was[0]['folk']) - 1) > 0.08) {
        $to = max(1.0, $homes + ($folk - (int)$was[$city]['folk']) / MCC_ECON_FULL);          // many came to the game at once, or left it, and their homes with them. Moving from city to city does not change how many there are
        $line = array_map(fn (float $x): float => $x * $to / max(1.0, $homes), $line);
        $homes = $to;
    }
    $homes += (float)array_shift($line);
    $estates = max((int)($st['e'] ?? 0), (int)($c['new'] ?? 0));         // what the city has built itself (CityProjects.php), each home once
    $homes += $new ? 0 : $estates - (int)($st['e'] ?? 0);
    $paid = $shown['rent'] - $w['level'] - $w['haste'];                  // what a landlord gets, in money as it is worth
    $begun = $homes * MCC_ECON_MEND * econ_clamp(1 + 9 * $paid, 0, 5) * exp(-0.30 * $w['i']) * (0.4 + 0.6 * $w['credit']);
    $line[] = round($begun, 3);
    $homes = max(1.0, $homes - $homes * MCC_ECON_MEND * (1 + econ_clamp(-6 * $paid, 0, 3)));
    $lived_in = log(($folk + 30) / ($homes + 30 / MCC_ECON_FULL) / MCC_ECON_FULL);
    $parts = $press;
    $lost = econ_clamp((float)($c['lost'] ?? 0), 0, 0.5);                 // homes that cannot be slept in today. They are not gone: tomorrow they are counted again
    if ($lost > 0) {                                                     // whoever had to leave has not left a room to let
        $lived_in = log(($folk + 30) / ($homes * (1 - $lost) + 30 / MCC_ECON_FULL) / MCC_ECON_FULL);
    }
    $parts[$lived_in > 0 ? ($lost > 0 ? MCC_ECON_BROKEN : 'Fewer rooms stand empty than usual') : 'There are rooms to let in every street'] = econ_soft(1.4 * $lived_in, 0.38);
    $parts[$rich > 0 ? 'Money lives here, and landlords have noticed' : 'Nobody here has much, and landlords know it'] = 1.6 * $rich;
    $parts[$wage > 0 ? 'Wages have gone up, and landlords can read' : 'Wages have gone down, and rooms stand empty'] = 0.3 * $wage;
    $hum = 0.04 * econ_hum("rent/{$city}", $day) + 0.02 * econ_hum('rent', $day);
    $parts[$hum > 0 ? 'People have taken to living here' : 'The district has gone out of fashion'] = $hum;
    $parts[isset($w['caps']['rent']) ? 'Rents are held down, and landlords would rather not let' : 'Rents were held down, and not every room is back'] = $empty['rent'];
    $own = array_sum($parts);
    $target['rent'] = econ_soft($own, $own > 0 ? 0.46 : 0.35);
    econ_say($why, $parts, 'rent');

    // the day's move
    $cost = 0.0;
    foreach (MCC_ECON_GOODS as $good => $part) {
        $to = $target[$good];
        $free[$good] = round($free[$good] + econ_clamp(MCC_ECON_GO[$good] * ($to - $free[$good]), -MCC_ECON_MOVE, MCC_ECON_MOVE), 5);
        $cap = isset($w['caps'][$good]) && $w['caps'][$good] > 0 ? log(max(MCC_ECON_LOW, (int)$w['caps'][$good]) / 1000) : null;
        $goes = $cap === null ? $free[$good] : min($free[$good], $cap);
        $shown[$good] = round($shown[$good] + econ_clamp($goes - $shown[$good], -MCC_ECON_MOVE, $empty[$good] > 0.002 && $cap === null ? MCC_ECON_LOOSE : MCC_ECON_MOVE), 5);
        $gap = max(0.0, $free[$good] - $shown[$good]);
        // what is held under its price is sent somewhere else, a little more every day. Afterwards it takes a week or two to come back
        $empty[$good] = $cap !== null && $gap > 0.002 ? min(0.25, $empty[$good] + 0.004 + 0.08 * $gap) : $empty[$good] * 0.88;
        $empty[$good] = $empty[$good] < 0.001 ? 0.0 : round($empty[$good], 5);
        // some of it is bought round the back, for what it is worth
        $cost += $part / 100 * exp($shown[$good] + 0.35 * $gap);
        $lead = $free[$good] - $w['level'] - $w['haste'];
        if ($good !== 'rent' || $lead > 0.08) {
            $short[$good] = $lead;
        }
    }
    arsort($short);
    $most = (string)array_key_first($short);
    $short = $short[$most] > 0.04 ? [$most, current(array_filter($why[$most] ?? [], fn (array $r): bool => $r[1] > 0 && !isset($press[$r[0]])))[0] ?? ''] : [];
    $cost = econ_clamp($cost, MCC_ECON_LOW / 1000, MCC_ECON_HIGH / 1000);

    // wages go after it, and trade after both
    $market = econ_soft(0.3 * array_sum(array_column($c['market']['work'] ?? [], 0)), 0.03);
    $to = 0.85 * log($cost) - econ_soft(0.35 * $idle, 0.09) + $market;
    $wage = econ_clamp($wage + econ_clamp(($to > $wage ? 0.10 : 0.05) * ($to - $wage), -0.015, 0.02), log(MCC_ECON_WAGE[0] / 1000), log(MCC_ECON_WAGE[1] / 1000));
    $to = econ_soft(0.18 * ($wage - log($cost)), 0.03) - econ_soft(0.20 * $idle, 0.035) - ($w['i'] > 0 ? 0.015 : 0.025) * $w['i'] - 0.05 * (1 - $w['credit']) + econ_soft(0.35 * ($w['over'] - $w['level'] / MCC_ECON_PASS), 0.03) - 0.08 * ($w['fees'] / 1000 - 1);
    $to = $to > 0 ? econ_soft($to, 0.055) : econ_soft($to, 0.078);
    $trade += 0.15 * ($to - $trade);

    $flat = [];
    foreach ($why as $good => $list) {
        foreach ($list as [$words, $much]) {
            $flat["{$good}|{$words}"] = 10 * MCC_ECON_GOODS[$good] * $much;              // thousandths of a day's living
        }
    }
    $price = fn (string $good): int => (int)round(1000 * econ_clamp(exp($shown[$good]), MCC_ECON_LOW / 1000, MCC_ECON_HIGH / 1000));
    return [
        'day' => $day, 'bread' => $price('bread'), 'rent' => $price('rent'), 'fuel' => $price('fuel'), 'medicine' => $price('medicine'), 'cost' => (int)round(1000 * $cost), 'wage' => (int)round(1000 * exp($wage)),
        'trade' => (int)econ_clamp(round(1000 * exp($trade)), ...MCC_ECON_TRADE), 'folk' => $folk, 'able' => $able, 'jobs' => $jobs, 'homes' => (int)round($homes * (1 - $lost)), 'building' => (int)round(array_sum($line)), 'money' => (int)$c['money'],
        'strikes' => count($c['struck'] ?? []),
        'st' => ['f' => $free, 'p' => $shown, 'x' => array_filter($empty), 'w' => round($wage, 5), 't' => round($trade, 5), 'h' => round($homes, 3), 'b' => array_map(fn (float $x): float => round($x, 3), $line), 'n' => $st['n'], 'a' => round($wants, 5),
            'fees' => $w['fees'], 'e' => $estates, 'hit' => $lost > 0 || array_filter($c['hit'] ?? []) ? 1 : 0, 'why' => econ_reasons_kept($flat, 10), 'short' => $short],
    ];
}

/** Put the reasons of one price where they are kept: $why[good] = [[words, how much], ...], biggest first. */
function econ_say(array &$why, array $parts, string $good): void
{
    $parts = array_filter($parts, fn (float|int $x): bool => abs($x) >= 0.005);
    uasort($parts, fn (float|int $a, float|int $b): int => abs($b) <=> abs($a));
    $why[$good] = array_map(fn (string $words, float|int $x): array => [$words, $x], array_keys($parts), $parts);
}

/* ---- the work ---- */

/** Whether there is an economy to speak of: residents about, and a day of it that is not old. */
function econ_on(): bool
{
    global $set;
    return (int)($set['resident_target'] ?? 0) > 0 && econ_now() !== [];
}

/** One stretch of the residents, added up by where they live: [city => [people, those with a job]]. */
function econ_count(int $part, array $n): array
{
    global $db;
    $ends = $db->row('SELECT MIN(`userid`) AS `a`, MAX(`userid`) AS `b` FROM `v4_residents`');
    if ($ends === null || $ends['a'] === null) {
        return $n;
    }
    $wide = intdiv((int)$ends['b'] - (int)$ends['a'], MCC_ECON_PARTS) + 1;
    $from = (int)$ends['a'] + $part * $wide;
    foreach ($db->all('SELECT `r`.`home`, COUNT(*) AS `folk`, SUM(`h`.`userid` IS NOT NULL OR `s`.`userid` IS NOT NULL) AS `jobs` FROM `v4_residents` AS `r` LEFT JOIN `v4_resident_hands` AS `h` ON `h`.`userid` = `r`.`userid`
        LEFT JOIN `v4_firm_staff` AS `s` ON `s`.`userid` = `r`.`userid` WHERE `r`.`userid` BETWEEN ? AND ? AND `r`.`state` = 1 GROUP BY `r`.`home`', [$from, $from + $wide - 1]) as $r) {
        $was = $n[(int)$r['home']] ?? [0, 0];
        $n[(int)$r['home']] = [$was[0] + (int)$r['folk'], $was[1] + (int)$r['jobs']];
    }
    return $n;
}

/** The last lines before this day, city by city, as the sum wants them. [] when there are none. */
function econ_before(int $day): array
{
    global $db;
    $last = (int)$db->value('SELECT `day` FROM `v4_econ_days` WHERE `city` = 0 AND `day` < ? ORDER BY `day` DESC LIMIT 1', [$day], 0);
    return $last === 0 ? [] : econ_unpack($db->all('SELECT * FROM `v4_econ_days` WHERE `day` = ? ORDER BY `city`', [$last]));
}

function econ_unpack(array $rows): array
{
    $out = [];
    foreach ($rows as $r) {
        $st = (array)json_decode((string)$r['st'], true);
        unset($r['st']);
        $out[(int)$r['city']] = array_map('intval', $r) + ['st' => $st];
    }
    return $out;
}

/** Strikes that are on, as econ_keep() has them: 'city|kind' => last day. */
function econ_struck(int $day): array
{
    global $db;
    $out = [];
    foreach ($db->all("SELECT `city`, `kind`, `until` FROM `v4_econ_strikes` WHERE `state` = 'on' AND `from` <= ? AND `until` >= ?", [$day, $day]) as $r) {
        $out[$r['city'] . '|' . $r['kind']] = max($out[$r['city'] . '|' . $r['kind']] ?? 0, (int)$r['until']);
    }
    return $out;
}

/**
 * What has come over the cities, as far as a price feels it. It only reads: acts and what they broke (Acts.php), water (StringsFlood.php), a war, what cities have signed or done to each other, and a general strike (Nation.php).
 * ['hit' => [city => [good => [words => how much, as a logarithm]]], 'lost' => [city => part of the homes], 'roads' => ['a/b' => miles more], 'near' => ['a/b' => part of the miles]]. Three queries at most, and two when nothing is on.
 */
function econ_troubles(): array
{
    global $db;
    $out = ['hit' => [], 'lost' => [], 'roads' => [], 'near' => []];
    $all = function (int $city, array $goods, string $words) use (&$out): void {
        foreach ($goods as $good => $n) {
            $out['hit'][$city][$good][$words] = ($out['hit'][$city][$good][$words] ?? 0) + $n;
        }
    };
    foreach (acts_known() ? $db->all('SELECT `a`.`kind`, `a`.`city`, `a`.`strength`, `a`.`short`, COALESCE((SELECT AVG(`b`.`harm`) FROM `v4_act_blocks` AS `b` WHERE `b`.`act` = `a`.`id`), 0) AS `harm` FROM `v4_act` AS `a` WHERE `a`.`ended` = 0') : [] as $a) {
        $city = (int)$a['city'];
        [$good, $much, $words] = MCC_ECON_ACTS[$a['kind']] ?? ['', 0, ''];
        $good !== '' && (int)$a['short'] >= 10 && $all($city, [$good => $much * min(100, (int)$a['short']) / 100], $words);
        $a['kind'] === 'good' && $all($city, ['bread' => -MCC_ECON_GOOD_YEAR * (int)$a['strength']], 'Everything has come up, and somebody has to eat it');
        (float)$a['harm'] >= 1 && $out['lost'][$city] = max($out['lost'][$city] ?? 0, round(MCC_ECON_HARMED * (float)$a['harm'] / 100, 4));
    }
    foreach (strings_on() as $s) {
        if ($s['kind'] === 'flood' && isset(MCC_ECON_FLOOD[$s['phase']])) {
            [$much, $lost] = MCC_ECON_FLOOD[$s['phase']];
            $much > 0 && $all((int)$s['city'], ['bread' => $much, 'fuel' => $much, 'medicine' => $much / 2], 'The water is in the storehouses');
            $out['lost'][(int)$s['city']] = max($out['lost'][(int)$s['city']] ?? 0, $lost);
        }
    }
    $w = nation_war();
    if ($w !== null && $w['phase'] === 'war') {
        $out['roads'][min($w['a'], $w['b']) . '/' . max($w['a'], $w['b'])] = MCC_ECON_ROADS['war'];
        foreach ([$w['a'], $w['b']] as $city) {
            nation_player((int)$city) || $all((int)$city, MCC_ECON_WAR, 'There is a war on, and it eats first');
        }
    }
    foreach (nation_deals() as $d) {
        $key = min($d['a'], $d['b']) . '/' . max($d['a'], $d['b']);
        if ($d['kind'] === 'trade') {
            $out['near'][$key] = MCC_ECON_ROADS['trade'];
        } elseif (isset(MCC_ECON_ROADS[$d['kind']])) {
            $out['roads'][$key] = max($out['roads'][$key] ?? 0, MCC_ECON_ROADS[$d['kind']]);
        }
    }
    foreach (nation_unrest_told()['strike'] ?? [] as $city => $until) {
        (int)$until > time() && !nation_player((int)$city) && $all((int)$city, ['bread' => 0.10, 'fuel' => 0.10, 'medicine' => 0.05], 'A general strike, and nothing is unloaded');
    }
    return $out;
}

/** How far one city is from another for a price: the road, and what cities have put across it. $what: econ_troubles(). */
function econ_road(int $miles, int $a, int $b, array $what): int
{
    $key = min($a, $b) . '/' . max($a, $b);
    return (int)round($miles * ($what['near'][$key] ?? 1)) + ($what['roads'][$key] ?? 0) + (nation_out($a) || nation_out($b) ? MCC_ECON_ROADS['out'] : 0);
}

/** Everything econ_model() asks for. $n: what econ_count() found. */
function econ_gather(int $day, array $n, int $now): array
{
    global $db;
    $cities = array_map('intval', array_column($db->all('SELECT `cityid` FROM `cities` ORDER BY `cityid`'), 'cityid'));
    [, $eco] = string_eco_at();
    $live = living_on();
    $what = econ_troubles();
    $in = ['day' => $day, 'was' => econ_before($day), 'now' => [], 'miles' => []];
    foreach ($cities as $city) {
        $e = $eco[$city] ?? [];
        $in['now'][$city] = ['folk' => $n[$city][0] ?? 0, 'jobs' => $n[$city][1] ?? 0, 'money' => ($e['res_money'] ?? 0) + ($e['saved'] ?? 0) + ($e['tills'] ?? 0) + ($e['vaults'] ?? 0), 'ill' => $e['ill'] ?? 0, 'firms' => [], 'struck' => [], 'crates' => [],
            'market' => $live ? ['food' => market_parts('food', $city), 'fuel' => market_parts('fuel', $city), 'medicine' => market_parts('medicine', $city), 'work' => market_parts('work', $city)] : []];
        foreach ($cities as $other) {
            $in['miles'][$city][$other] = $city === $other ? 0 : econ_road(travel_miles(travel_place($city), travel_place($other)), $city, $other, $what);
        }
        $hit = $what['hit'][$city] ?? [];
        foreach (city_projects_prices($city) as $good => $words) {       // what its Don pays for out of the fund
            $hit[$good] = ($hit[$good] ?? []) + $words;
        }
        $in['now'][$city] += ['new' => city_homes($city, $now), 'hit' => $hit, 'lost' => $what['lost'][$city] ?? 0];
    }
    foreach ($db->all("SELECT `city`, `kind`, SUM(`pull`) AS `pull` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' GROUP BY `city`, `kind`") as $r) {
        isset($in['now'][(int)$r['city']]) && $in['now'][(int)$r['city']]['firms'][$r['kind']] = (int)$r['pull'] / 100;
    }
    foreach (econ_struck($day) as $key => $_) {
        [$city, $kind] = explode('|', $key);
        isset($in['now'][(int)$city]) && $in['now'][(int)$city]['struck'][$kind] = 1;
    }
    // half of a glut is forgotten in an hour and a half (MCC_TRADE_GLUT_HALF); a loaf lasts longer than that, so what was there at the last sale counts for the day
    foreach ($db->all('SELECT `city`, `good`, `crates` FROM `v4_trade_glut` WHERE `at` > ?', [$now - 86400]) as $r) {
        isset($in['now'][(int)$r['city']]) && $in['now'][(int)$r['city']]['crates'][$r['good']] = (float)$r['crates'];
    }
    $bank = $db->row('SELECT `rate`, `calm`, `anchor` FROM `v4_econ` WHERE `id` = 1') ?? ['rate' => MCC_ECON_RATE[2], 'calm' => 70, 'anchor' => 0];
    $fx = function_exists('econ_effects') ? econ_effects($day) : [];
    return $in + ['rate' => (int)($fx['rate'] ?? $bank['rate']), 'calm' => (int)$bank['calm'], 'anchor' => (int)($in['was'][0]['st']['anchor'] ?? $bank['anchor']), 'fx' => $fx];      // the anchor as it was yesterday, so that a day done twice is the same day
}

/** Write a day down, all of it at once. What people did (came, went) is somebody else's and stays. A day that is there already is written again. */
function econ_write(int $day, array $rows): void
{
    global $db;
    $cols = ['bread', 'rent', 'fuel', 'medicine', 'cost', 'wage', 'trade', 'folk', 'able', 'jobs', 'homes', 'building', 'money', 'strikes', 'rate', 'st'];
    $db->transaction(function () use ($db, $day, $rows, $cols): void {
        $put = [];
        foreach ($rows as $city => $r) {
            $r['st'] = (string)json_encode($r['st'], JSON_INVALID_UTF8_SUBSTITUTE);
            array_push($put, $city, $day, ...array_map(fn (string $c): int|string => $r[$c], $cols));
        }
        $db->run('INSERT INTO `v4_econ_days` (`city`, `day`, `' . implode('`, `', $cols) . '`) VALUES ' . implode(', ', array_fill(0, count($rows), '(?, ?' . str_repeat(', ?', count($cols)) . ')'))
            . ' ON DUPLICATE KEY UPDATE ' . implode(', ', array_map(fn (string $c): string => "`{$c}` = VALUES(`{$c}`)", $cols)), $put);
        $db->exec('UPDATE `v4_econ` SET `anchor` = ? WHERE `id` = 1', [(int)$rows[0]['st']['anchor']]);
    });
    $GLOBALS['mcc_econ_rows'] = [];
}

/** What everybody else asks of a day (econ_now()). */
function econ_day_kept(int $day, array $rows): array
{
    $c = [];
    foreach ($rows as $city => $r) {
        if ($city > 0) {
            $c[$city] = [$r['cost'], $r['wage'], $r['trade'], (int)($r['st']['fees'] ?? 1000), $r['bread'], $r['fuel'], $r['medicine']];
        }
    }
    return ['day' => $day, 'on' => 1, 'c' => $c, 'save' => (int)($rows[0]['st']['save'] ?? 1000), 't' => array_keys(array_filter($rows, fn (array $r): bool => !empty($r['st']['hit']))), 's' => econ_struck($day)];
}

/**
 * The next piece of the day, or as many as there is time for. $m: the residents' marks, ours under 'econ': done, the last day that is finished; day, the one in hand; at, how far it has got (0 count, 1 work it out,
 * 2 the Reserve, 3 the people); part, n what was counted; p that part's own notes; bad, how often it has broken. Whether the day is finished.
 */
function econ_step(array &$m, ?int $now = null, float $ms = MCC_ECON_MS): bool
{
    $now ??= time();
    $today = econ_day($now);
    $began = hrtime(true);
    $e = $m['econ'] ?? [];
    if (($e['done'] ?? 0) >= $today) {
        return true;
    }
    if (($e['day'] ?? 0) !== $today) {                                   // a day that was not finished is let go: there is one day's work in a day
        $e = ['done' => $e['done'] ?? 0, 'day' => $today, 'at' => 0, 'part' => 0, 'n' => [], 'p' => [], 'bad' => 0];
    }
    do {
        $was = $e;
        try {
            econ_piece($e, $today, $now);
            $e['bad'] = 0;
        } catch (Throwable $x) {
            $e = $was;
            $held = str_starts_with($x->getMessage(), '1205') || str_starts_with($x->getMessage(), '1213');
            if (!$held) {
                error_log('Economy: ' . $x->getMessage() . ' in ' . basename($x->getFile()) . ':' . $x->getLine());
                $e['bad']++;
                if ($e['bad'] >= MCC_ECON_TRIES) {                       // the others have waited long enough. Without a count or a sum there is no day
                    $e = $e['at'] < 2 ? ['done' => $today] : ['at' => $e['at'] + 1, 'p' => [], 'bad' => 0] + $e;
                }
            }
            break;                                                       // somebody has the row. They will have finished by the next time
        }
    } while ($e['at'] < 4 && (hrtime(true) - $began) / 1e6 < $ms);
    if (($e['at'] ?? 0) >= 4) {
        $e = ['done' => $today];
    }
    $m['econ'] = $e;
    return ($e['done'] ?? 0) >= $today;
}

/** One piece, for econ_step(). It may be done twice: whatever it writes, it writes by the day. */
function econ_piece(array &$e, int $day, int $now): void
{
    global $db;
    if ($e['at'] === 0) {
        $e['n'] = econ_count($e['part'], $e['n']);
        $e['part']++;
        if ($e['part'] >= MCC_ECON_PARTS) {
            $e['at'] = array_sum(array_column($e['n'], 0)) > 0 ? 1 : 4;  // nobody lives here
        }
    } elseif ($e['at'] === 1) {
        $rows = econ_model(econ_gather($day, $e['n'], $now));
        econ_write($day, $rows);
        econ_keep(econ_day_kept($day, $rows));
        $e['at'] = 2;
        $e['n'] = [];
    } else {
        $do = $e['at'] === 2 ? 'econ_bank_piece' : 'econ_people_piece';
        if (!function_exists($do) || $do($day, $e['p'])) {
            $e['at']++;
            $e['p'] = [];
        }
    }
    if ($e['at'] >= 4) {                                                 // and what is too old for a line on a page goes
        $GLOBALS['mcc_econ_rows'] = [];
        $db->exec('DELETE FROM `v4_econ_days` WHERE `day` < ? LIMIT 500', [$day - MCC_ECON_KEEP]);
        $db->exec('DELETE FROM `v4_econ_log` WHERE `at` < ? LIMIT 500', [$now - MCC_ECON_KEEP * 86400]);
    }
}

resident_house_step('econ', MCC_ECON_EVERY, function (array &$m): void {
    econ_step($m);
}, fn (array $m): bool => ($m['econ']['done'] ?? 0) < econ_day());       // once the day is done it is nobody's turn

/* ---- what is asked of it ---- */

/** The last finished day, city by city, 0 being all of them; or the one $back days before it, or the last before that. [] when there is none. */
function econ_rows(int $back = 0): array
{
    global $db;
    if (isset($GLOBALS['mcc_econ_rows'][$back])) {
        return $GLOBALS['mcc_econ_rows'][$back];
    }
    $day = $back === 0 || empty(econ_rows(0)[0]) ? null : econ_rows(0)[0]['day'] - $back;
    if ($back > 0 && $day === null) {
        return [];
    }
    $rows = $day === null
        ? $db->all('SELECT * FROM `v4_econ_days` WHERE `day` = (SELECT MAX(`day`) FROM `v4_econ_days` WHERE `city` = 0) ORDER BY `city`')
        : $db->all('SELECT * FROM `v4_econ_days` WHERE `day` = (SELECT MAX(`day`) FROM `v4_econ_days` WHERE `city` = 0 AND `day` <= ?) ORDER BY `city`', [$day]);
    return $GLOBALS['mcc_econ_rows'][$back] = econ_unpack($rows);
}

/** One figure over the last $days, oldest first: [[time, n], ...], at midday. $col: a column of v4_econ_days, or 'idle', in the hundred. City 0: all of them. */
function econ_line(string $col, int $city, int $days = 30): array
{
    global $db;
    if (!in_array($col, ['bread', 'rent', 'fuel', 'medicine', 'cost', 'wage', 'trade', 'folk', 'able', 'jobs', 'came', 'went', 'homes', 'building', 'money', 'strikes', 'rate', 'idle'], true)) {
        return [];
    }
    $what = $col === 'idle' ? 'ROUND(100 * GREATEST(0, CAST(`able` AS SIGNED) - CAST(`jobs` AS SIGNED)) / GREATEST(1, `able`))' : "`{$col}`";
    return array_map(fn (array $r): array => [86400 * (int)$r['day'] + 43200 - (int)date('Z', 86400 * (int)$r['day']), (int)$r['n']],
        $db->all("SELECT `day`, {$what} AS `n` FROM `v4_econ_days` WHERE `city` = ? AND `day` > ? ORDER BY `day`", [$city, econ_day() - $days]));
}

/** What living costs more than a week before, in percent; less than nothing when it is cheaper. $back: as it was so many days ago. Null while there is not a week to go by. */
function econ_inflation(int $city = 0, int $back = 0): ?float
{
    $now = econ_rows($back)[$city] ?? null;
    $old = $now === null ? null : econ_rows($back + 7)[$city] ?? null;
    $days = $old === null ? 0 : $now['day'] - $old['day'];
    return $days < 5 || $days > 10 || $old['cost'] < 1 ? null : round(100 * (($now['cost'] / $old['cost']) ** (7 / $days) - 1), 1);
}

/** What moves prices in a city, biggest first: [[words, thousandths of a day's living it adds or takes], ...]. City 0: in all of them. */
function econ_why(int $city): array
{
    $sum = [];
    foreach (econ_rows()[$city]['st']['why'] ?? [] as [$words, $much]) {
        $sum[$words] = ($sum[$words] ?? 0) + (int)$much;
    }
    uasort($sum, fn (int $a, int $b): int => abs($b) <=> abs($a));
    return array_map(fn (string $words, int $much): array => [$words, $much], array_map('strval', array_keys($sum)), $sum);
}
