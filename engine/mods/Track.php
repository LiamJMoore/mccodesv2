<?php
declare(strict_types=1);

/**
 * LMCodes: the races. What a horse is, what a race asks of it, and what that makes the chances.
 *
 * Six meetings a day go round the cities, five races each, whether anybody is watching or not. A stable of house horses
 * runs in them, trained by twelve people with habits; players own horses outright or by the tenth (engine/mods/TrackYard.php),
 * bet with the house (TrackBets.php) and, if they must, cheat (TrackCrook.php). TrackDay.php draws up the cards, runs the races
 * and pays. TrackArt.php and TrackView.php draw them.
 *
 * HONEST. A horse's score for a race is the sum of plain things: how fast it is, whether the trip and the ground suit it,
 * its age, how fit and how fresh it is, who trains it, who rides it, the weight it carries, its nerves, and how many others want
 * to lead. track_parts() is that sum and nothing else is. Luck is then added to each score from the Gumbel distribution,
 * which is chosen because it makes the true chance of each horse a sum that can be done exactly (track_chances), so the
 * prices can be fair and the tests can check that the races come out as the chances say.
 *
 * NOT READABLE EARLY. The luck is random_int at the moment the race is run, which is after the off, when no bet can be made.
 * Before that there is no result anywhere to be read.
 *
 * STUDY PAYS. The bookmaker's opinion counts only part of what the ground, the trip, the stable, the jockey and the pace do.
 * The price is the smaller of what that opinion says and what the true chance allows, so nothing ever returns more than
 * MCC_TRACK_BEST of the stake on average: a guess returns about 79%, the favourite 81%, a plain reading of the paper 87% and a true tip 94%.
 * tools/dev/track_odds.php prints the figures; tests/v4/track.py checks them.
 */
const MCC_TRACK_SLOT = 14400;              // a meeting every so many seconds...
const MCC_TRACK_FIRST = 3600;              // ...the first race of the day's first one, in seconds after midnight UTC
const MCC_TRACK_RACES = 5;                 // in a meeting
const MCC_TRACK_GAP = 1200;                // seconds between them
const MCC_TRACK_OPEN = 10800;              // the runners are known, and bets taken, this long before a meeting. Entries close then
const MCC_TRACK_AHEAD = 7;                 // meetings published ahead: a little over a day
const MCC_TRACK_SHOW = 32;                 // seconds a race lasts on the screen
const MCC_TRACK_PAY = 38;                  // seconds after the off that it is paid
const MCC_TRACK_FIELD = 8;                 // runners, unless owners send more
const MCC_TRACK_MOST = 10;
const MCC_TRACK_OWNED = 4;                 // players' horses in one race

const MCC_TRACK_YEAR = 28;                 // days in a racing year, from a Monday to a Sunday. A horse in training is a year older after as many
const MCC_TRACK_YEAR_ONE = 742;            // the number of the year before the first
const MCC_TRACK_BREAK = 14;                // days from birth to being a two-year-old
const MCC_TRACK_OLD = 8;                   // the age at which a horse has to stop
const MCC_TRACK_HOUSE = 240;               // horses the trainers keep between them

const MCC_TRACK_GOING = ['Firm', 'Good', 'Easy', 'Soft', 'Heavy'];
/** class => [the highest mark that may enter, the purse, the name] */
const MCC_TRACK_CLASSES = [5 => [55, 2400, 'Class 5'], 4 => [66, 6000, 'Class 4'], 3 => [77, 15000, 'Class 3'], 2 => [88, 36000, 'Class 2'], 1 => [999, 85000, 'Class 1'], 0 => [999, 300000, 'The Classic']];
const MCC_TRACK_SPLIT = [60, 25, 15];      // percent of the purse to the first three
const MCC_TRACK_CLASSIC = 'The Thousand Lamps';
const MCC_TRACK_CLASSIC_DIST = 12;
const MCC_TRACK_STYLES = ['f' => 'Leads', 's' => 'Sits handy', 'h' => 'Comes late'];
const MCC_TRACK_COATS = ['bay' => 'Bay', 'dark' => 'Dark bay', 'black' => 'Black', 'chestnut' => 'Chestnut', 'liver' => 'Liver chestnut', 'grey' => 'Grey', 'dapple' => 'Dapple grey', 'roan' => 'Roan', 'cream' => 'Palomino', 'white' => 'White'];
/** What a trainer or a jockey can be good at, as it is said. */
const MCC_TRACK_GOOD = ['young' => 'two-year-olds', 'sprint' => 'sprints', 'firm' => 'fast ground', 'wet' => 'mud', 'stay' => 'long races', 'mares' => 'fillies and mares', 'nervy' => 'bad tempers', 'big' => 'big prizes', 'old' => 'old horses', 'mile' => 'the middle trips', 'held' => 'late runs', 'front' => 'front runners'];

const MCC_TRACK_KNOWN = 4;                 // runs after which the paper says what trip and ground a horse likes

const MCC_TRACK_LUCK = 5.2;                // how much luck there is, in points of score
const MCC_TRACK_KNACK = 2.0;               // points for a trainer or a jockey doing what they are good at
const MCC_TRACK_YARD = 2.6;                // the most a stable gains or loses by being in form or out of it...
const MCC_TRACK_YARD_DAYS = 4;             // ...which changes after so many days
const MCC_TRACK_BLIND = 0.45;              // the part of the day's conditions the bookmaker does not see
const MCC_TRACK_VAGUE = 1.0;               // and how far his figures are out besides
const MCC_TRACK_BEST = 0.965;              // the most any bet returns, on average, for each $1
const MCC_TRACK_BOOK = ['win' => 1.06, 'place' => 1.04, 'two' => 1.15];        // what he aims to return, by his own opinion, before the next line...
const MCC_TRACK_CROWD = ['win' => 0.68, 'place' => 0.22, 'two' => 0.9];    // ...and how much shorter he makes what everybody can see is likely

/** The words, names and people. */
function track_words(): array
{
    return once('track_words', fn (): array => require dirname(__DIR__) . '/track/words.php');
}

/** A number from 0 to 1 that is always the same for the same words, and that nobody without the game's own key can work out. */
function track_dice(string $what): float
{
    global $set;
    return hexdec(substr(hash_hmac('sha256', $what, (string)($set['engine_track_key'] ?? '')), 0, 12)) / 0xffffffffffff;
}

/** A random number from 0 to 1, neither end included. */
function track_luck(): float
{
    return (random_int(0, 0xffffffff) + 0.5) / 4294967296;
}

/** A random number that is nought on average and about $wide out. */
function track_bell(float $wide): float
{
    return $wide * sqrt(-2 * log(track_luck())) * cos(2 * M_PI * track_luck());
}

// ---- the calendar ----------------------------------------------------------------------------------------------------

/** The number of the racing year a moment is in, and [when it began, when it ends]. */
function track_year(?int $now = null): int
{
    return intdiv(intdiv($now ?? time(), 86400) - 4, MCC_TRACK_YEAR);
}

function track_year_starts(int $year): int
{
    return ($year * MCC_TRACK_YEAR + 4) * 86400;
}

function track_year_name(int $year): string
{
    $n = max(1, $year - MCC_TRACK_YEAR_ONE);
    return $n . (intdiv($n, 10) % 10 === 1 ? 'th' : (['th', 'st', 'nd', 'rd'][$n % 10] ?? 'th'));
}

/** When a year's Classic is run: the last race of the last Sunday evening. */
function track_classic_off(int $year): int
{
    return track_year_starts($year + 1) - 86400 + 4 * MCC_TRACK_SLOT + MCC_TRACK_FIRST + (MCC_TRACK_RACES - 1) * MCC_TRACK_GAP;
}

function track_slot_at(int $now): int
{
    return intdiv($now - MCC_TRACK_FIRST, MCC_TRACK_SLOT);
}

function track_slot_starts(int $slot): int
{
    return $slot * MCC_TRACK_SLOT + MCC_TRACK_FIRST;
}

/** The cities with a course, which is all of them: [cityid => name], kept for the page. */
function track_cities(): array
{
    global $db;
    return once('track_cities', fn (): array => array_column($db->all('SELECT `cityid`, `cityname` FROM `cities` ORDER BY `cityid`'), 'cityname', 'cityid'));
}

/** The city a meeting is in. Every other one, and every Classic, is in the first city, where everybody can go. */
function track_slot_city(int $slot): int
{
    $all = array_keys(track_cities()) ?: [1];
    if ($slot % 2 === 0 || count($all) === 1 || in_array(track_slot_starts($slot) + (MCC_TRACK_RACES - 1) * MCC_TRACK_GAP, [track_classic_off(track_year(track_slot_starts($slot)))], true)) {
        return $all[0];
    }
    return $all[1 + intdiv($slot, 2) % (count($all) - 1)];
}

function track_course(int $city): array
{
    $c = track_words()['courses'];
    $at = (int)array_search($city, array_keys(track_cities()), true);
    return $c[$at % count($c)];
}

// ---- the ground ------------------------------------------------------------------------------------------------------

/** How much it rained in a city on a day, 0 (dry) to 1 (nobody went out). */
function track_rain(int $city, int $day): float
{
    static $kept = [];
    if (function_exists('weather_at')) {              // the city's own weather (engine/mods/Weather.php): how much of the day it fell
        $sum = $kept[$city][$day] ?? 0.0;
        for ($h = 0; $h < 24 && !isset($kept[$city][$day]); $h += 3) {
            $w = weather_at($city, $day * 86400 + $h * 3600);
            if (!empty($w['off'])) {
                $sum = null;                          // the staff have stopped the weather: the ground keeps its own
                break;
            }
            $sum += empty($w['wet']) ? 0 : (['storm' => 0.36, 'snow' => 0.16][$w['as'] ?? ''] ?? 0.27);
        }
        if ($sum !== null) {
            return $kept[$city][$day] = min(1.0, $sum);
        }
    }
    $x = track_dice("rain {$city} {$day}");
    return $x < 0.45 ? 0.0 : ($x - 0.45) / 0.55;
}

/** How wet a course is at a moment, in steps of MCC_TRACK_GOING but not rounded: three days of rain, and the nature of the place. */
function track_wet(int $city, int $at): float
{
    $d = intdiv($at, 86400);
    return 0.35 + 1.2 * track_course($city)[1] + 1.7 * track_rain($city, $d) + 1.2 * track_rain($city, $d - 1) + 0.7 * track_rain($city, $d - 2);
}

/** The ground for a meeting, settled when its runners are named: what the days before made of it, and what the night did. */
function track_ground(int $slot, int $city): int
{
    return (int)max(0, min(4, round(track_wet($city, track_slot_starts($slot)) + 0.9 * (track_dice("night {$slot}") - 0.5))));
}

/** What can be said about it before then: 'Good', or 'Good, maybe Easy'. */
function track_forecast(int $slot, int $city): string
{
    $w = track_wet($city, track_slot_starts($slot));
    $lo = (int)max(0, min(4, round($w - 0.3)));
    $hi = (int)max(0, min(4, round($w + 0.3)));
    return MCC_TRACK_GOING[$lo] . ($hi !== $lo ? ', maybe ' . strtolower(MCC_TRACK_GOING[$hi]) : '');
}

// ---- a horse ---------------------------------------------------------------------------------------------------------

/** Age in racing years. Nought and one go by in two weeks; after that a year is MCC_TRACK_YEAR days. */
function track_age(int $foaled, ?int $now = null): int
{
    $d = intdiv(max(0, ($now ?? time()) - $foaled), 86400);
    return $d < MCC_TRACK_BREAK ? intdiv($d * 2, MCC_TRACK_BREAK) : 2 + intdiv($d - MCC_TRACK_BREAK, MCC_TRACK_YEAR);
}

/**
 * A row from v4_track_horses as the sums want it: tenths become numbers, and fitness and tiredness are brought up to now.
 * Fitness ebbs by 3 a day but never below 72: a yard keeps a horse ticking over whether its owner looks in or not.
 */
function track_horse(array $h, ?int $now = null): array
{
    $now ??= time();
    $days = max(0, $now - (int)$h['at']) / 86400;
    foreach (['id', 'sire', 'dam', 'line', 'foaled', 'owner', 'trainer', 'looks', 'temper', 'at', 'mark', 'runs', 'wins', 'places', 'won', 'yr', 'yr_wins', 'yr_won', 'entered', 'last_run', 'barred', 'lot', 'owed', 'due', 'mate'] as $k) {
        $h[$k] = (int)$h[$k];
    }
    foreach (['speed', 'pot', 'trip', 'ground', 'fit', 'tired'] as $k) {
        $h[$k] = (int)$h[$k] / 10;
    }
    $h['fit'] = max(min($h['fit'], 72.0), $h['fit'] - 3 * $days);
    $h['tired'] = max(0.0, $h['tired'] - 26 * $days);
    $h['age'] = track_age($h['foaled'], $now);
    $h['form'] = is_array($h['form']) ? $h['form'] : (json_decode((string)$h['form'], true) ?: []);
    if ($h['yr'] !== track_year($now)) {
        $h['yr_wins'] = $h['yr_won'] = 0;
    }
    return $h;
}

function track_sex(array $h): string
{
    return match ($h['sex']) { 'f' => $h['age'] < 4 ? 'filly' : 'mare', 'g' => 'gelding', default => $h['age'] < 4 ? 'colt' : 'horse' };
}

/** What a horse is worth whole, from what anybody can see: its mark and its age. */
function track_value(array $h): int
{
    $by_age = [1.0, 1.05, 1.1, 1.1, 1.0, 0.8, 0.55, 0.3];
    $v = 11000 * exp(0.092 * ($h['mark'] - 45)) * ($by_age[$h['age']] ?? 0.08);
    return (int)max(1500, round($v, $v < 100000 ? -2 : -3));
}

/** Six lines of form to remember: [at, city, dist, ground, class, place, runners, figure, jockey]. The newest first. */
function track_form(array $form, array $line): array
{
    array_unshift($form, $line);
    return array_slice($form, 0, 6);
}

// ---- the sum ---------------------------------------------------------------------------------------------------------

/** Is this what somebody with that knack is good at? $h is the horse, $r the race. */
function track_knack(string $good, array $h, array $r, string $orders): bool
{
    return match ($good) {
        'young' => $h['age'] === 2, 'old' => $h['age'] >= 6, 'mares' => $h['sex'] === 'f', 'nervy' => $h['temper'] >= 60,
        'sprint' => $r['dist'] <= 6, 'mile' => $r['dist'] >= 7 && $r['dist'] <= 10, 'stay' => $r['dist'] >= 12,
        'firm' => $r['ground'] <= 1, 'wet' => $r['ground'] >= 3, 'big' => $r['class'] <= 1, 'held' => $orders === 'h', 'front' => $orders === 'f',
        default => false,
    };
}

/** Is a yard in form? From -1 to 1, the same for everything it runs until it changes. */
function track_yard(int $trainer, int $at): float
{
    return 2 * track_dice("yard {$trainer} " . intdiv($at, MCC_TRACK_YARD_DAYS * 86400 + $trainer * 3600)) - 1;
}

/** The furthest a trip can be from the best one before it costs points: a horse stays or it does not. */
function track_trip_cost(float $best, float $dist): float
{
    return min(20.0, 24 * log($dist / $best, 2) ** 2);
}

function track_ground_cost(float $likes, int $ground): float
{
    return 2.1 * abs($likes - $ground) ** 1.25;
}

/**
 * The score of a horse in a race, in its parts. $r: dist, ground, class, off, city, field (how many run), leaders (how many
 * want to lead). $h comes from track_horse(). $orders is how it will be ridden, $weight in pounds.
 */
function track_parts(array $h, array $r, int $jockey, string $orders, int $weight): array
{
    $j = track_words()['jockeys'][$jockey];
    $t = track_words()['trainers'][$h['trainer']];
    $stiff = track_course((int)$r['city'])[2];
    $nerves = max(0, $h['temper'] - 50) / 11 * ($r['field'] >= 8 ? 1.0 : 0.6);
    return [
        'speed' => $h['speed'],
        'age' => [0, 0, -6.0, -1.5, 0.0, 0.0, -1.5, -4.0][$h['age']] ?? -9.0,
        'fit' => -0.11 * (100 - $h['fit']) - 0.09 * $h['tired'],
        'weight' => -0.42 * ($weight - 112),
        'nerves' => -($j[2] === 'nervy' ? 0.3 : 1.0) * $nerves,
        // the rest is what the bookmaker only half sees
        'trip' => -track_trip_cost($h['trip'], $r['dist'] + 0.6 * $stiff),
        'ground' => -track_ground_cost($h['ground'], (int)$r['ground']),
        'yard' => MCC_TRACK_YARD * track_yard($h['trainer'], (int)$r['off']) + (track_knack($t[3], $h, $r, $orders) ? MCC_TRACK_KNACK : 0.0),
        'jockey' => 0.9 * $j[1] + (track_knack($j[2], $h, $r, $orders) ? MCC_TRACK_KNACK : 0.0),
        'pace' => ($orders === 'f' ? ($r['leaders'] <= 1 ? 2.4 : ($r['leaders'] >= 3 ? -2.2 : 0.4)) : ($orders === 'h' ? ($r['leaders'] >= 3 ? 1.8 : ($r['leaders'] === 0 ? -1.4 : 0.0)) : 0.0))
            - ($orders !== $h['style'] ? ($orders === 's' || $h['style'] === 's' ? 1.2 : 2.6) : 0.0),
    ];
}

const MCC_TRACK_SEEN = ['trip', 'ground', 'yard', 'jockey', 'pace'];       // the parts he half sees

/** The bookmaker's idea of the same horse. */
function track_opinion(array $parts): float
{
    return array_sum($parts) - MCC_TRACK_BLIND * array_sum(array_intersect_key($parts, array_flip(MCC_TRACK_SEEN)));
}

/** The chance each score wins, exactly, given how the luck is dealt: [key => 0 to 1]. */
function track_chances(array $scores): array
{
    $top = max($scores);
    $e = array_map(fn ($s): float => exp(($s - $top) / MCC_TRACK_LUCK), $scores);
    $sum = array_sum($e);
    return array_map(fn (float $x): float => $x / $sum, $e);
}

/** How many places a bet on a place pays. */
function track_places(int $field): int
{
    return $field >= 8 ? 3 : 2;
}

/** The chance of finishing in the first $k (two or three), from the chances of winning. */
function track_place_chances(array $p, int $k): array
{
    $out = array_fill_keys(array_keys($p), 0.0);
    foreach ($p as $a => $pa) {
        foreach ($p as $b => $pb) {
            if ($b === $a) {
                continue;
            }
            $ab = $pa * $pb / max(1e-9, 1 - $pa);
            if ($k === 2) {
                $out[$a] += $ab;
                $out[$b] += $ab;
                continue;
            }
            foreach ($p as $c => $pc) {
                if ($c !== $a && $c !== $b) {
                    $abc = $ab * $pc / max(1e-9, 1 - $pa - $pb);
                    $out[$a] += $abc;
                    $out[$b] += $abc;
                    $out[$c] += $abc;
                }
            }
        }
    }
    return $out;
}

// ---- prices. Kept as cents that come back for each dollar, stake included ---------------------------------------------

/** The prices a bookmaker chalks up, as [won, staked]. Between them he always writes the shorter one. */
const MCC_TRACK_LADDER = [[1, 20], [1, 10], [1, 6], [1, 5], [1, 4], [2, 7], [1, 3], [2, 5], [4, 9], [1, 2], [4, 7], [8, 13], [4, 6], [8, 11], [4, 5], [10, 11], [1, 1], [11, 10], [6, 5], [5, 4], [11, 8], [6, 4], [13, 8], [7, 4], [15, 8], [2, 1], [9, 4], [5, 2], [11, 4], [3, 1], [10, 3], [7, 2], [4, 1], [9, 2],
    [5, 1], [11, 2], [6, 1], [13, 2], [7, 1], [15, 2], [8, 1], [9, 1], [10, 1], [11, 1], [12, 1], [14, 1], [16, 1], [18, 1], [20, 1], [22, 1], [25, 1], [28, 1], [33, 1], [40, 1], [50, 1], [66, 1], [80, 1], [100, 1], [125, 1], [150, 1], [200, 1], [250, 1], [333, 1], [500, 1], [750, 1], [1000, 1]];

/** The longest price on the ladder that is no better than $back for each dollar. 0 when there is none to offer. */
function track_rung(float $back): int
{
    $out = 0;
    foreach (MCC_TRACK_LADDER as [$won, $on]) {
        $c = intdiv(100 * ($won + $on), $on);
        if ($c > $back * 100) {
            break;
        }
        $out = $c;
    }
    return $out;
}

/** 450 as '7/2'. */
function track_odds(int $price): string
{
    foreach (MCC_TRACK_LADDER as [$won, $on]) {
        if (intdiv(100 * ($won + $on), $on) === $price) {
            return $won === $on ? 'evens' : "{$won}/{$on}";
        }
    }
    return $price > 0 ? rtrim(rtrim(number_format($price / 100 - 1, 1), '0'), '.') . '/1' : 'no price';
}

/** The price for something with a true chance of $p that the bookmaker puts at $q. */
function track_price(float $p, float $q, string $kind): int
{
    return track_rung(min(MCC_TRACK_BEST / max($p, 1e-6), (MCC_TRACK_BOOK[$kind] - MCC_TRACK_CROWD[$kind] * ($kind === 'place' ? $q : min($q, 0.4))) / max($q, 1e-6)));
}

/** The price of $a first and $b second, from what is kept of the two of them. */
function track_price_two(array $a, array $b): int
{
    $two = fn (int $x, int $y): float => $x / 1e6 * $y / 1e6 / max(1e-6, 1 - $x / 1e6);
    return track_price($two((int)$a['p'], (int)$b['p']), $two((int)$a['q'], (int)$b['q']), 'two');
}
