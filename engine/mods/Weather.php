<?php
declare(strict_types=1);

/**
 * LMCodes: the weather, and the hours of the day.
 *
 * Every city has a climate. Fronts are born at the edge of the chart that Departures flies over (travel_place()), cross
 * it in a day or two and drag their weather over the cities on the way, so rain in one city is rain in the next one by
 * evening. All of it is worked out from the clock and a secret kept in the settings: nothing is stored, no cron is
 * needed and no page pays a query for it. Everybody sees the same sky, and nobody can read tomorrow out of this file.
 *
 *     weather_at($city)              the sky there now: 'key', 'name', 'temp', 'phase', 'bonus', 'rare', ... (see below)
 *     weather_at($city, $then)       at any other time. Pages must not show it for the future: weather_forecast() decides
 *     weather_dark($city)            dark enough for night work: evening, night, thick fog, a storm, a blackout
 *     weather_grounds($from, $to)    why nothing flies between two cities, or null
 *     weather_rules($w, $page)       what it changes, in plain words; for one page, or everything
 *
 * What it changes is small, runs through bonus_provide() where there is a kind for it, and is always said on the
 * skyline of the page it touches. Now and then something rare happens over one city for a few hours. The Wire says so,
 * and while it lasts there is something to go out and do in it, once (engine/mods/WeatherStation.php).
 *
 * The happening called fog (engine/mods/Happenings.php) is fog here too: it is drawn, it counts as dark and it spoils a
 * getaway, but the points it gives are its own and are not given twice.
 */
const MCC_WEATHER_FRONT_HOURS = 6;                   // a front is born this often...
const MCC_WEATHER_FRONT_LIFE = 54;                   // ...and is forgotten after this many hours, off the other side
const MCC_WEATHER_RARE_HOURS = 40;                   // one rare thing somewhere in every stretch of this many hours
/** What a front can be: how often, by season (winter, spring, summer, autumn); its reach in chart units; what it does to the temperature. */
const MCC_WEATHER_FRONTS = [
    'rain' => [[30, 36, 24, 36], [130, 210], -2], 'storm' => [[14, 16, 22, 18], [100, 165], -4], 'bank' => [[18, 14, 8, 22], [110, 180], -1],
    'high' => [[14, 22, 30, 14], [150, 230], 1], 'cold' => [[22, 8, 4, 8], [150, 230], -8], 'warm' => [[4, 6, 14, 4], [140, 220], 8],
];
/** A city's climate: degrees in January and in July, how far a day swings either way, and how much it draws rain, fog and storms (1 is usual). */
const MCC_WEATHER_CLIMATES = [
    1 => [3, 21, 4, 1.0, 1.0, 1.0], 2 => [5, 18, 2, 1.2, 1.3, 1.1], 3 => [4, 23, 5, 0.9, 0.8, 0.9], 4 => [2, 21, 4, 1.05, 1.2, 1.0], 5 => [3, 23, 4, 0.85, 0.7, 0.9],
    6 => [12, 28, 3, 0.75, 0.5, 1.3], 7 => [4, 15, 2, 1.25, 1.6, 1.1], 8 => [1, 20, 5, 1.0, 0.9, 0.9], 9 => [-2, 18, 4, 1.0, 0.9, 1.0], 10 => [-6, 15, 6, 1.15, 0.6, 1.1],
    11 => [1, 23, 5, 0.9, 0.8, 1.0], 12 => [2, 16, 2, 1.2, 1.4, 1.1], 13 => [8, 30, 6, 0.5, 0.4, 0.8], 14 => [-4, 12, 3, 0.9, 1.4, 0.9],
];
/**
 * The ordinary skies. 'bonus' is by the kinds in engine/Bonus.php. Beside those: 'fade' how fast heat cools, in percent
 * of the usual; 'roads' percent longer behind a wheel; 'run' points in a chase, [at the wheel, on foot]; 'grounds' keeps
 * planes down; 'dark' lets night work go on by day; 'wet' slicks a race course.
 */
const MCC_WEATHER = [
    'clear' => ['name' => 'Clear', 'icon' => 'sun', 'line' => 'Nothing between you and the sky, and nothing between you and a witness.', 'bonus' => []],
    'cloud' => ['name' => 'Overcast', 'icon' => 'cloud', 'line' => 'A grey lid on the city. It may lift. It may not.', 'bonus' => []],
    'rain' => ['name' => 'Rain', 'icon' => 'rain', 'line' => 'The streets are empty and the gutters are talking.', 'bonus' => ['mug_pay' => -10, 'jail_time' => 8], 'fade' => 125, 'run' => [-3, 0], 'wet' => true],
    'storm' => ['name' => 'Storm', 'icon' => 'storm', 'line' => 'Thunder over the roofs. Nobody can tell it from breaking glass.', 'bonus' => ['crime_success' => 3, 'mug_pay' => -20, 'heist_success' => -2], 'fade' => 150, 'roads' => 15, 'run' => [-5, 3], 'grounds' => true, 'dark' => true, 'wet' => true],
    'fog' => ['name' => 'Fog', 'icon' => 'fog', 'line' => 'The far side of the street has been taken away. So have the witnesses.', 'bonus' => ['crime_success' => 4, 'heist_success' => -3], 'roads' => 20, 'run' => [-6, 6], 'dark' => true],
    'snow' => ['name' => 'Snow', 'icon' => 'snow', 'line' => 'Everything is clean, and everything you do leaves a mark on it.', 'bonus' => ['mug_pay' => -10, 'heist_pay' => 6], 'fade' => 65, 'roads' => 20, 'run' => [-4, -4], 'wet' => true],
    'heat' => ['name' => 'Heat', 'icon' => 'heat', 'line' => 'Collars open, windows open, tempers open.', 'bonus' => ['fight_damage' => 8, 'fight_guard' => -5, 'mug_pay' => 5, 'gym_gain' => -5]],
];
/**
 * The rare ones. 'as' is the ordinary sky it is drawn over and counts as, 'cities' where it can happen (none given: anywhere),
 * 'months', 'from' the hours it can begin, 'hours' how long it lasts. The rest is as above. What can be done in each is in
 * engine/mods/WeatherStation.php.
 */
const MCC_WEATHER_RARE = [
    'blackfog' => ['name' => 'The Black Fog', 'as' => 'fog', 'icon' => 'fog', 'cities' => [1, 4, 11, 9], 'months' => [10, 11, 12, 1, 2, 3], 'from' => [7, 18], 'hours' => [6, 9], 'line' => 'It came up out of the chimneys and sat down. At noon they lit the lamps, and nobody could see those either.',
        'wire' => 'The Black Fog is down. People are finding their own front doors by the paint', 'bonus' => ['crime_success' => 6, 'mug_pay' => 10, 'heist_success' => -4], 'roads' => 40, 'run' => [-9, 9], 'grounds' => true, 'dark' => true],
    'hollowtide' => ['name' => 'The Hollow Tide', 'as' => 'clear', 'icon' => 'anchor', 'cities' => [2, 6, 7, 12], 'months' => [], 'from' => [6, 16], 'hours' => [5, 7], 'line' => 'The sea went out this morning and did not stop. There are ships lying on their sides out there that nobody living has seen.',
        'wire' => 'The tide has gone out past the harbour wall and kept going. Old wrecks are standing in the mud', 'bonus' => ['crime_pay' => 6]],
    'redrain' => ['name' => 'Red Rain', 'as' => 'rain', 'icon' => 'rain', 'cities' => [4, 9, 13], 'months' => [3, 4, 5, 6, 7, 8, 9, 10], 'from' => [7, 19], 'hours' => [4, 6], 'line' => 'Rust, says the foundry. The church says otherwise. The washing says it either way.',
        'wire' => 'It is raining red. The laundries have closed and the church has opened', 'bonus' => ['exp_gain' => 8, 'mug_pay' => -15], 'fade' => 170, 'run' => [-4, 2], 'wet' => true],
    'whiteout' => ['name' => 'The Whiteout', 'as' => 'snow', 'icon' => 'snow', 'cities' => [8, 9, 10, 14], 'months' => [11, 12, 1, 2, 3], 'from' => [6, 20], 'hours' => [6, 9], 'line' => 'There is no sky and no street, only white, and the white is moving.',
        'wire' => 'A whiteout. They have strung ropes between the houses so that people can get home', 'bonus' => ['heist_success' => 4, 'mug_pay' => -25], 'fade' => 45, 'roads' => 50, 'run' => [-8, -2], 'grounds' => true, 'dark' => true, 'wet' => true],
    'greenlights' => ['name' => 'The Green Lights', 'as' => 'clear', 'icon' => 'star', 'cities' => [7, 8, 12, 14, 10], 'months' => [9, 10, 11, 12, 1, 2, 3], 'from' => [20, 22], 'hours' => [6, 7], 'line' => 'Curtains of green fire from one end of the sky to the other. The whole city is out in its slippers, looking up.',
        'wire' => 'The sky is on fire and it is green. Everybody is in the street with their mouths open', 'bonus' => ['crime_success' => 4, 'mug_pay' => 15]],
    'furnace' => ['name' => 'The Furnace Wind', 'as' => 'heat', 'icon' => 'heat', 'cities' => [3, 5, 6, 13, 11], 'months' => [5, 6, 7, 8, 9], 'from' => [10, 13], 'hours' => [6, 8], 'line' => 'A wind off somebody else&#39;s desert. Judges here used to go easy on anything done while it blew.',
        'wire' => 'The Furnace Wind is blowing. Doors are slamming and so are people', 'bonus' => ['fight_damage' => 12, 'fight_guard' => -8, 'gym_gain' => -8, 'jail_time' => 15]],
    'fisthail' => ['name' => 'Fist Hail', 'as' => 'storm', 'icon' => 'storm', 'months' => [4, 5, 6, 7, 8, 9], 'from' => [11, 19], 'hours' => [3, 4], 'line' => 'Ice the size of a fist, and about as friendly. Every window that was going to break has broken.',
        'wire' => 'Hail as big as fists. There is not a whole window between the station and the square', 'bonus' => ['crime_success' => 5, 'crime_pay' => 5, 'mug_pay' => -20], 'fade' => 150, 'roads' => 40, 'run' => [-8, -8], 'grounds' => true, 'dark' => true, 'wet' => true],
    'glassstorm' => ['name' => 'The Glass Storm', 'as' => 'rain', 'icon' => 'gem', 'cities' => [1, 3, 5, 8, 11, 4], 'months' => [12, 1, 2], 'from' => [6, 20], 'hours' => [6, 9], 'line' => 'It fell as rain and landed as glass. The wires sing, the trees chime, and nothing on wheels can stop.',
        'wire' => 'The rain is freezing where it lands. The whole city is made of glass and nobody can stand up in it', 'bonus' => ['heist_pay' => 8, 'hospital_time' => -8], 'roads' => 60, 'run' => [-10, -5], 'grounds' => true, 'wet' => true],
    'starfall' => ['name' => 'The Starfall', 'as' => 'clear', 'icon' => 'star', 'months' => [], 'from' => [20, 23], 'hours' => [5, 7], 'line' => 'They come down by the dozen, without a sound. People have stopped wishing and started counting.',
        'wire' => 'The stars are coming down. Somebody on the roof of the hotel has counted four hundred', 'bonus' => ['exp_gain' => 10]],
    'latesun' => ['name' => 'The Late Sun', 'as' => 'cloud', 'icon' => 'clock', 'cities' => [14, 10, 12, 1, 9], 'months' => [], 'from' => [5, 6], 'hours' => [7, 9], 'line' => 'Every clock in the city says morning. The sky has not been told.',
        'wire' => 'It is morning by every clock there is, and it is still night outside. Nobody will say why', 'bonus' => ['crime_success' => 4], 'dark' => true],
    'fishrain' => ['name' => 'A Rain of Fish', 'as' => 'rain', 'icon' => 'rain', 'cities' => [1, 2, 7, 12, 6], 'months' => [], 'from' => [8, 18], 'hours' => [3, 5], 'line' => 'Herring, mostly. They come down cold, silver and surprised.',
        'wire' => 'It is raining herring. The cats have come out of every cellar in the city', 'bonus' => ['crime_success' => 3, 'mug_pay' => -10], 'roads' => 25, 'run' => [-6, -3], 'wet' => true],
    'goldwind' => ['name' => 'The Gold Wind', 'as' => 'fog', 'icon' => 'fog', 'cities' => [13, 6, 11, 3, 5], 'months' => [3, 4, 5, 6, 9, 10], 'from' => [8, 17], 'hours' => [5, 8], 'line' => 'Yellow dust from the far side of the map, fine as flour. It is in the bread, the clocks and the safes.',
        'wire' => 'The Gold Wind has come over the wall. The sun is the colour of a coin and nobody can read a number plate', 'bonus' => ['crime_success' => 3, 'heist_pay' => 8], 'fade' => 140, 'roads' => 25, 'run' => [3, -3], 'dark' => true],
];
/** How a bonus is said: kind => [with more of it, with less]. # is the number. */
const MCC_WEATHER_WORDS = [
    'crime_success' => ['+# points on your chance of a crime', '-# points on your chance of a crime'], 'crime_pay' => ['Crimes pay #% more', 'Crimes pay #% less'], 'exp_gain' => ['+#% EXP', '-#% EXP'],
    'gym_gain' => ['Gym gains: +#%', 'Gym gains: -#%'], 'heist_pay' => ['Heists pay #% more', 'Heists pay #% less'], 'heist_success' => ['+# points on every part of a heist', '-# points on every part of a heist'],
    'fight_damage' => ['+#% damage in fights', '-#% damage in fights'], 'fight_guard' => ['+#% defence in fights', '-#% defence in fights'], 'mug_pay' => ['Muggings pay #% more', 'Muggings pay #% less'],
    'jail_time' => ['Jail sentences #% shorter', 'Jail sentences #% longer'], 'hospital_time' => ['Hospital stays #% shorter', 'Hospital stays #% longer'],
];
/** Which of the effects a page is about. The skyline there says these; elsewhere it gives only the sky and the temperature. */
const MCC_WEATHER_PAGES = [
    'criminal.php' => ['crime_success', 'crime_pay', 'jail_time', 'exp_gain', 'dark'], 'heist.php' => ['heist_success', 'heist_pay'], 'gym.php' => ['gym_gain'], 'motors.php' => ['wet', 'crime_success'], 'chase.php' => ['run'], 'heat.php' => ['fade'],
    'attack.php' => ['fight_damage', 'fight_guard', 'mug_pay'], 'userlist.php' => ['mug_pay', 'fight_damage', 'fight_guard'], 'viewuser.php' => ['mug_pay', 'fight_damage'], 'bounties.php' => ['fight_damage', 'fight_guard'], 'wanted.php' => ['fight_damage'],
    'monorail.php' => ['grounds', 'roads'], 'vehicles.php' => ['grounds', 'roads'], 'trade.php' => ['grounds', 'roads'], 'streets.php' => ['crime_pay', 'exp_gain', 'jail_time'], 'jail.php' => ['jail_time'], 'hospital.php' => ['hospital_time'],
    'index.php' => ['*'], 'explore.php' => ['*'], 'weather.php' => [],
];
/** Crimes that can only be done at certain hours, by name, unless staff have said otherwise for the crime. They pay a little more for it. */
const MCC_WEATHER_HOURS_PAY = 5;
const MCC_WEATHER_HOURS = [
    'Crack the newsagents till' => 'dark', 'Burgle a dentist' => 'dark', 'Hijack a cigarette lorry' => 'dark', 'Land crates on the mudflats' => 'dark', 'Rob the hospital train' => 'dark', 'Take the night deposit at Vault Street' => 'dark',
    'Raise the strongbox off the reef' => 'dark', 'Strip a foundry over the holiday' => 'dark', 'Divert a convoy' => 'dark', 'Rob the masked ball' => 'dark', 'Board a train that does not run' => 'dark',
    'Empty the gas meters' => 'light', 'Forge a run of union cards' => 'light', 'Pass a cheque at a good bank' => 'light', 'Judge a flower show' => 'light', 'Elect a mayor' => 'light', 'Sit a final exam for somebody else' => 'light',
    'Prescribe rest to a duke' => 'light', 'Rig a railway bond' => 'light', 'Fix a duel' => 'light', 'Copy a key that nobody admits to' => 'light',
];
const MCC_WEATHER_ROUGH = [8, 45];                   // percent of flights that meet trouble in a clear sky, and with weather at either end (MCC_STORM_CHANCE otherwise)

// ---- the sums

/** Numbers that stay the same for a label but cannot be worked out by a player who has read this file. */
function weather_random(string $label): Closure
{
    global $set;
    return art_random((int)hexdec(substr(hash_hmac('sha256', 'weather|' . $label, (string)($set['engine_weather_key'] ?? '')), 0, 7)));
}

/** 0 winter, 1 spring, 2 summer, 3 autumn, by the real calendar. */
function weather_season(int $now): int
{
    return intdiv((int)date('n', $now) % 12, 3);
}

function weather_climate(int $city): array
{
    if (isset(MCC_WEATHER_CLIMATES[$city])) {
        return MCC_WEATHER_CLIMATES[$city];
    }
    $r = art_random($city * 57 + 11);                // a city staff have added gets a climate of its own
    return [$r(-5, 11), $r(14, 29), $r(2, 6), $r(60, 125) / 100, $r(50, 150) / 100, $r(80, 120) / 100];
}

/** The fronts on the chart in an hour (counted since 1970): [['kind', 'x', 'y', 'dx', 'dy' (chart units an hour), 'reach', 'deg'], ...]. */
function weather_fronts(int $hour): array
{
    static $made = [];
    $out = [];
    $last = intdiv($hour, MCC_WEATHER_FRONT_HOURS);
    for ($n = $last - intdiv(MCC_WEATHER_FRONT_LIFE, MCC_WEATHER_FRONT_HOURS); $n <= $last; $n++) {
        if (!isset($made[$n])) {
            $r = weather_random("front|{$n}");
            $season = weather_season($n * MCC_WEATHER_FRONT_HOURS * 3600);
            $roll = $r(1, array_sum(array_map(fn ($f) => $f[0][$season], MCC_WEATHER_FRONTS)));
            foreach (MCC_WEATHER_FRONTS as $kind => [$odds, $reach, $deg]) {
                if (($roll -= $odds[$season]) <= 0) {
                    break;
                }
            }
            $reach = $r(...$reach);
            $pace = $r(24, 40);
            // most come in from the sea on the left; the rest down from the top or up from the bottom
            [$x, $y, $way] = match (true) { ($side = $r(1, 10)) <= 6 => [-$reach, $r(40, 580), $r(-24, 24)], $side <= 8 => [$r(60, 800), -$reach, $r(48, 105)], default => [$r(60, 800), MCC_CHART[1] + $reach, $r(-105, -48)] };
            $made[$n] = ['kind' => $kind, 'x' => $x, 'y' => $y, 'dx' => $pace * cos(deg2rad($way)), 'dy' => $pace * sin(deg2rad($way)), 'reach' => $reach, 'deg' => $deg, 'born' => $n * MCC_WEATHER_FRONT_HOURS];
        }
        $f = $made[$n];
        $age = $hour - $f['born'];
        $f['x'] += $f['dx'] * $age;
        $f['y'] += $f['dy'] * $age;
        if ($age < MCC_WEATHER_FRONT_LIFE && $f['x'] < MCC_CHART[0] + $f['reach'] && $f['y'] > -$f['reach'] - 1 && $f['y'] < MCC_CHART[1] + $f['reach'] + 1) {
            $out[] = $f;
        }
    }
    return $out;
}

/** The ordinary sky over a city in an hour: [key of MCC_WEATHER, degrees]. */
function weather_sky(int $city, int $hour): array
{
    static $kept = [];
    if (isset($kept[$city][$hour])) {
        return $kept[$city][$hour];
    }
    $now = $hour * 3600;
    [$jan, $jul, $swing, $wet, $foggy, $stormy] = weather_climate($city);
    [$x, $y] = travel_place($city);
    $h = (int)date('G', $now);
    $date = date('Y-m-d', $now);
    $temp = ($jan + $jul) / 2 + ($jul - $jan) / 2 * cos(2 * M_PI * ((int)date('z', $now) - 200) / 365) + $swing * cos(2 * M_PI * ($h - 15) / 24) + weather_random("day|{$city}|{$date}")(-20, 20) / 10;
    $shift = 0.0;
    $pull = array_fill_keys(array_keys(MCC_WEATHER_FRONTS), 0.0);
    foreach (weather_fronts($hour) as $f) {
        $near = 1 - hypot($f['x'] - $x, $f['y'] - $y) / $f['reach'];
        if ($near > 0) {
            $pull[$f['kind']] = max($pull[$f['kind']], min(1.0, $near * 1.8));       // the middle half of a front is all of it
            $shift += $f['deg'] * min(1.0, $near * 1.8);
        }
    }
    $temp += max(-9, min(9, $shift));
    $r = weather_random("sky|{$city}|" . intdiv($hour, 4));
    $calm = $r(1, 100);
    // a city's own fog comes up on still nights and burns off by mid-morning
    $mist = ($h >= 22 || $h < 10) && $pull['high'] < 0.3 && weather_random('mist|' . $city . '|' . date('Y-m-d', $now + 2 * 3600))(1, 100) <= 13 * $foggy;
    $key = match (true) {
        $pull['storm'] * $stormy > 0.36 => $temp < 0 ? 'snow' : 'storm',
        $pull['rain'] * $wet > 0.36 => $temp < 1 ? 'snow' : 'rain',
        $pull['bank'] * $foggy > 0.5, $mist => 'fog',
        $temp >= 28 && $h >= 9 && $h < 22 => 'heat',
        $pull['high'] > 0.2 => 'clear',
        $pull['cold'] > 0.4 && $temp < 0 && $calm <= 35 => 'snow',
        $pull['rain'] + $pull['storm'] + $pull['bank'] > 0.05, $calm <= 48 => 'cloud',
        default => 'clear',
    };
    return $kept[$city][$hour] = [$key, (int)round($temp)];
}

/** The cities there are, as the hourly job last wrote them down; until it has, the first one. */
function weather_cities(): array
{
    global $set;
    return array_map('intval', array_filter(explode(',', (string)($set['engine_weather_cities'] ?? '')))) ?: [1];
}

/**
 * The rare thing of one stretch of MCC_WEATHER_RARE_HOURS: ['key', 'city', 'from', 'to', 'id'], or null if nothing fits.
 * The first cities, which everybody can get to, are likelier. The same one never comes twice running.
 */
function weather_rare_of(int $n): ?array
{
    static $kept = [];
    if (array_key_exists($n, $kept)) {
        return $kept[$n];
    }
    $start = $n * MCC_WEATHER_RARE_HOURS;
    $draw = function (int $n, array $not): array {
        $month = (int)date('n', $n * MCC_WEATHER_RARE_HOURS * 3600);
        $r = weather_random("rare|{$n}");
        $bag = [];
        foreach (MCC_WEATHER_RARE as $key => $w) {
            if (in_array($key, $not, true) || ($w['months'] && !in_array($month, $w['months'], true))) {
                continue;
            }
            foreach (weather_cities() as $c) {
                if (!isset($w['cities']) || in_array($c, $w['cities'], true) || $c > 14) {
                    array_push($bag, ...array_fill(0, ($c <= 4 ? 4 : ($c <= 9 ? 2 : 1)) * (isset($w['cities']) ? 2 : 1), [$key, $c]));
                }
            }
        }
        return $bag ? $bag[$r(0, count($bag) - 1)] : ['', 0];
    };
    [$key, $city] = $draw($n, $n % 2 ? [$draw($n - 1, [])[0], $draw($n + 1, [])[0]] : []);         // every other one is drawn last, and differs from both its neighbours
    if ($key === '') {
        return $kept[$n] = null;
    }
    $w = MCC_WEATHER_RARE[$key];
    $r = weather_random("when|{$n}");
    $hours = array_values(array_filter(range($start, $start + MCC_WEATHER_RARE_HOURS - 1), fn (int $h): bool => (int)date('G', $h * 3600) >= $w['from'][0] && (int)date('G', $h * 3600) <= $w['from'][1]));
    $from = $hours[$r(0, count($hours) - 1)] * 3600;
    return $kept[$n] = ['key' => $key, 'city' => $city, 'from' => $from, 'to' => $from + $r(...$w['hours']) * 3600, 'id' => "{$key}-{$n}"];
}

/** The rare thing over a city at a moment, or null. */
function weather_rare_at(int $city, int $now): ?array
{
    $n = intdiv(intdiv($now, 3600), MCC_WEATHER_RARE_HOURS);
    foreach ([$n, $n - 1] as $k) {
        $r = weather_rare_of($k);
        if ($r !== null && $r['city'] === $city && $r['from'] <= $now && $now < $r['to']) {
            return $r;
        }
    }
    return null;
}

/** Every rare thing that is on or begins within $hours, soonest first. $back also gives those that ended up to so many hours ago. */
function weather_rares(int $now, int $hours, int $back = 0): array
{
    if (weather_held($now) !== null) {
        return [];
    }
    $out = [];
    $n = intdiv(intdiv($now, 3600), MCC_WEATHER_RARE_HOURS);
    for ($k = $n - 1 - (int)ceil($back / MCC_WEATHER_RARE_HOURS); $k <= $n + 1 + intdiv($hours, MCC_WEATHER_RARE_HOURS); $k++) {
        $r = weather_rare_of($k);
        if ($r !== null && $r['to'] + $back * 3600 > $now && $r['from'] <= $now + $hours * 3600) {
            $out[] = $r;
        }
    }
    usort($out, fn ($a, $b) => $a['from'] <=> $b['from']);
    return $out;
}

/** Staff have stopped the weather ('off') or are holding one kind of it everywhere: its key, or null when it runs by itself. */
function weather_held(?int $now = null): ?string
{
    global $set;
    $switch = (string)($set['engine_weather'] ?? 'off');            // no setting: the game has not been brought up to date yet
    if ($switch === '') {
        return null;
    }
    [$key, $to] = explode(':', $switch . ':0');
    return isset(MCC_WEATHER[$key]) || isset(MCC_WEATHER_RARE[$key]) ? ((int)$to > ($now ?? time()) ? $key : null) : 'off';
}

// ---- the questions pages ask

/**
 * The weather in a city: everything its entry above says, and 'key', 'as' (the ordinary sky it counts as), 'temp', 'phase',
 * 'city', 'rare' => null or ['id', 'from', 'to'], 'off' => true when staff have stopped it.
 */
function weather_at(int $city, ?int $now = null): array
{
    static $kept = [];
    $now ??= time();
    $held = weather_held($now);
    $slot = intdiv($now, 900);
    $id = "{$city}|{$slot}|" . ($held ?? '');
    if (isset($kept[$id])) {
        return $kept[$id];
    }
    $rare = null;
    if ($held !== null) {
        $key = $held === 'off' ? 'clear' : $held;
        $temp = ['snow' => -3, 'heat' => 31][MCC_WEATHER_RARE[$key]['as'] ?? $key] ?? weather_sky($city, intdiv($now, 3600))[1];
        if (isset(MCC_WEATHER_RARE[$key])) {
            $to = (int)explode(':', (string)$GLOBALS['set']['engine_weather'])[1];
            $rare = ['key' => $key, 'city' => $city, 'from' => $to - 6 * 3600, 'to' => $to, 'id' => "{$key}-h{$to}"];
        }
    } else {
        [$key, $temp] = weather_sky($city, intdiv($now, 3600));
        $rare = weather_rare_at($city, $now);
        $key = $rare['key'] ?? $key;
    }
    $w = MCC_WEATHER_RARE[$key] ?? MCC_WEATHER[$key];
    $temp = match ($w['as'] ?? $key) { 'snow' => min($temp, 0), 'heat' => max($temp, 28), 'rain', 'storm' => $key === 'glassstorm' ? 0 : max($temp, 2), default => $temp };
    if ($held === null && $rare === null && $key !== 'fog' && (happening_now($now)['key'] ?? '') === 'fog') {
        [$key, $w] = ['fog', MCC_WEATHER['fog']];
    }
    if ($key === 'fog' && $held === null && (happening_now($now)['key'] ?? '') === 'fog') {
        $w['bonus'] = array_diff_key($w['bonus'], MCC_HAPPENINGS['fog']['bonus']);      // the happening gives these already
    }
    return $kept[$id] = ['key' => $key, 'city' => $city, 'temp' => $temp, 'phase' => art_phase($now), 'rare' => $rare, 'off' => $held === 'off'] + $w
        + ['as' => $key, 'fade' => 100, 'roads' => 0, 'run' => [0, 0], 'grounds' => false, 'dark' => false, 'wet' => false];
}

/** When the sky over a city next changes, looking up to a day ahead. */
function weather_until(int $city, ?int $now = null): int
{
    $now ??= time();
    $is = weather_at($city, $now);
    if ($is['rare'] !== null) {
        return $is['rare']['to'];
    }
    $then = (intdiv($now, 3600) + 1) * 3600;
    for ($i = 0; $i < 24 && weather_at($city, $then)['key'] === $is['key']; $i++) {
        $then += 3600;
    }
    return $then;
}

/** Dark enough for work that wants the dark. */
function weather_dark(int $city, ?int $now = null): bool
{
    $w = weather_at($city, $now);
    return in_array($w['phase'], ['dusk', 'night'], true) || $w['dark'] || (happening_now($now)['key'] ?? '') === 'blackout';
}

/** Why a crime cannot be done now, or ''. $c is its row. */
function weather_crime_shut(array $c, int $city, ?int $now = null): string
{
    $when = weather_crime_hours($c);
    if ($when === '' || weather_at($city, $now)['off']) {
        return '';
    }
    return weather_dark($city, $now) === ($when === 'dark') ? '' : ($when === 'dark' ? 'After dark' : 'By daylight');
}

/** '' for any time, 'dark' or 'light'. */
function weather_crime_hours(array $c): string
{
    return in_array($c['crimeHOURS'] ?? null, ['', 'dark', 'light'], true) ? $c['crimeHOURS'] : (MCC_WEATHER_HOURS[$c['crimeNAME'] ?? ''] ?? '');
}

/** Why nothing can fly between two cities (0: not a city), or null. */
function weather_grounds(int $from, int $to = 0, ?int $now = null): ?string
{
    foreach (array_unique([$from, $to]) as $city) {
        if ($city > 0 && ($w = weather_at($city, $now))['grounds']) {
            return 'Grounded: ' . ($w['rare'] !== null ? lcfirst($w['name']) : ($w['key'] === 'storm' ? 'a storm' : strtolower($w['name']))) . ' over ' . city_name($city) . '.';
        }
    }
    return null;
}

/** Percent of flights that meet trouble on the way. */
function weather_rough(int $from, int $to, ?int $now = null): int
{
    $skies = array_map(fn (int $c): array => weather_at($c, $now), array_filter([$from, $to]));
    if (!$skies || $skies[array_key_first($skies)]['off']) {
        return MCC_STORM_CHANCE;
    }
    $as = array_column($skies, 'as');
    return array_intersect($as, ['rain', 'storm', 'fog', 'snow']) ? MCC_WEATHER_ROUGH[1] : (array_diff($as, ['clear', 'heat']) ? MCC_STORM_CHANCE : MCC_WEATHER_ROUGH[0]);
}

/** Seconds from $from to $to as heat feels them in a city: more in rain, which washes things away, and fewer in snow, which keeps them. City 0 is nowhere. */
function weather_fade(int $city, int $from, int $to): float
{
    if ($city === 0 || $to <= $from || weather_held($to) === 'off') {
        return (float)max(0, $to - $from);
    }
    $sum = 0.0;
    for ($i = 0; $from < $to && $i < 36; $i++) {     // by then the hottest player there is has cooled off
        $end = min($to, (intdiv($from, 3600) + 1) * 3600);
        $sum += ($end - $from) * weather_at($city, $from)['fade'] / 100;
        $from = $end;
    }
    return $sum + max(0, $to - $from);
}

/** The city a player is in, without asking the database about the one whose page this is. */
function weather_city_of(int $userid): int
{
    global $db, $ir;
    if ((int)($ir['userid'] ?? 0) === $userid) {
        return isset($GLOBALS['MCC_ISLE']) ? 0 : (int)$ir['location'];
    }
    return once("weather_city_{$userid}", fn (): int => (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = ?', [$userid], 0));
}

/** A race course as it is just now in a city: the weather there decides whether it is slick. */
function weather_course(array $course, int $city): array
{
    $w = weather_at($city);
    return $w['off'] ? $course : ['rain' => $w['wet']] + $course;
}

/** Why a course is not being run at this hour, or ''. The third of the day is a daylight race; the one people come to see waits for the dark. */
function weather_course_shut(array $course, int $city): string
{
    return weather_crime_shut(['crimeHOURS' => $course['grade'] === 3 ? 'dark' : ($course['no'] === 3 ? 'light' : '')], $city);
}

function weather_bonus(int $userid, string $kind): int
{
    if (!isset(MCC_WEATHER_WORDS[$kind]) || weather_held() === 'off') {
        return 0;
    }
    $city = weather_city_of($userid);
    return $city === 0 ? 0 : weather_at($city)['bonus'][$kind] ?? 0;
}

/** Points on a way out of a chase. */
function weather_run(int $city, bool $wheel): int
{
    return weather_at($city)['run'][$wheel ? 0 : 1];
}

/** The sky over a city now in one word, for the companies (firm_sky_now): clear, cloud, rain, storm, fog or snow; '' when staff have stopped it. */
function city_weather(int $city): string
{
    $w = weather_at($city);
    return $w['off'] ? '' : ($w['as'] === 'heat' ? 'clear' : $w['as']);
}

// ---- in words

/** What a sky changes, one sentence each. With a page ('criminal.php'), only what matters there. */
function weather_rules(array $w, string $page = ''): array
{
    $want = $page === '' ? ['*'] : (MCC_WEATHER_PAGES[$page] ?? []);
    $all = in_array('*', $want, true);
    $out = [];
    $on = fn (string $what): bool => $all || in_array($what, $want, true);
    foreach ($w['bonus'] as $kind => $n) {
        if ($on($kind)) {
            $out[] = str_replace(['-#', '#'], ['&minus;' . abs($n), (string)abs($n)], MCC_WEATHER_WORDS[$kind][$n > 0 ? 0 : 1]);
        }
    }
    if ($w['dark'] && $on('dark') && in_array($w['phase'], ['dawn', 'day'], true)) {
        $out[] = 'Night work goes on by day';
    }
    if ($w['fade'] !== 100 && $on('fade')) {
        $out[] = 'Heat fades ' . abs($w['fade'] - 100) . '% ' . ($w['fade'] > 100 ? 'faster' : 'slower');
    }
    if ($w['run'] !== [0, 0] && $on('run')) {
        $n = fn (int $n): string => ($n < 0 ? '&minus;' : '+') . abs($n);
        $out[] = 'In a chase: ' . implode(', ', array_filter([$w['run'][0] !== 0 ? $n($w['run'][0]) . ' points at the wheel' : '', $w['run'][1] !== 0 ? $n($w['run'][1]) . ' on foot' : '']));
    }
    if ($w['grounds'] && $on('grounds')) {
        $out[] = 'Nothing flies in or out';
    }
    if ($w['roads'] > 0 && $on('roads')) {
        $out[] = "Driving takes {$w['roads']}% longer";
    }
    if ($w['wet'] && $on('wet')) {
        $out[] = 'Race courses are slick';
    }
    return $out;
}

/** The part of the day, as the skyline puts it. */
function weather_hour_name(?int $now = null): string
{
    return ['dawn' => 'First light', 'day' => 'Broad daylight', 'dusk' => 'Getting dark', 'night' => 'After dark', 'deep' => 'The small hours'][art_hour($now)];
}

bonus_provide('weather_bonus', 'The weather', 'weather.php');
