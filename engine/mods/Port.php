<?php
declare(strict_types=1);

/**
 * LMCodes: the Port. Ships, their timetable, the sea, and everything that happens on the quay by itself.
 *
 * Sixteen ships sail between the harbour cities for ever. Where each one is at any moment is worked out from the
 * timetable alone, so the board can show days ahead and nothing has to run to make it move. A day and a half before a
 * ship comes in, port_tick() makes the call: a row for the visit, and six containers with something in them. From then
 * on those are real and shared. Everybody, and the five crews the harbour has of its own, works on the same six.
 *
 * What a player does about them is in PortDeal.php (finding out, shares, sending, customs) and PortWork.php (boats and
 * the jobs done in the dark). The drawings are in PortArt.php, the words of the jobs in engine/streets/port.php.
 *
 * For other parts of the game:
 *     port_ships_in($city)                  the calls lying in a harbour now
 *     port_sea($city, $time)                the weather out there: ['key', 'name', 'seen', 'sea', 'line']
 *     port_moon($time)                      ['lit' => 0 to 100, 'name', 'age']
 *     port_shed_add($userid, $city, 'rum', 2)   leave loads in a player's shed
 *
 * WHAT IT IS WORTH. A load is worth MCC_PORT_LOAD percent of an ordinary day (phone_day()), because what a load is worth
 * depends on who you know to sell it to. tests/v4/port_odds.php plays the jobs out with the real functions. Somebody who does
 * everything there is to do here in a day (two lifts, a run, six shares, a pilotage), and does it sensibly, clears about 5.5 loads:
 *     level 5: about $1,400     level 20: about $6,200     level 50: about $18,500
 * which is 6 to 7% of the ordinary day. Shares bought blind lose about 8%. Boats, mending and bribes take some of it back.
 * Any dollars quoted above were measured before the pay below level 25 came down (ordinary_day() in Payday.php): there it is less
 * now, by up to two fifths. tools/dev/income.php adds up the whole game.
 */
const MCC_PORT_LOAD = 1.2;                 // percent of an ordinary day
const MCC_PORT_MAX = 4;                    // harbours in the game: the first so many cities that have the sea
const MCC_PORT_HORIZON = 36 * 3600;        // how long before a ship arrives its containers are known about
const MCC_PORT_LOADS = 12;                 // in a container
const MCC_PORT_SHARES = 12;                // in a container
const MCC_PORT_SLOTS = 6;                  // containers on a ship: the last MCC_PORT_HOLD are below deck, where nobody can walk past
const MCC_PORT_HOLD = 2;
const MCC_PORT_SEARCH = 35;                // percent of the way through a call when customs open the one they have chosen
const MCC_PORT_CREW_EVERY = 2100;          // seconds between things the harbour's own crews do
const MCC_PORT_STORM_LOSS = 30;            // percent of ships coming in through a storm that lose a container over the side
const MCC_PORT_WRECK_HOURS = 30;           // it can be dived for this long
const MCC_PORT_WARY = ['ship' => [12, 0.5], 'port' => [10, 2.0]];      // points a lift adds, and points lost in an hour
const MCC_PORT_MOON_NEW = 947182440;       // a new moon: 6 January 2000, 18:14 UTC
const MCC_PORT_EPOCH = 1767225600;         // when the timetable starts: 1 January 2026
const MCC_PORT_TALK_KEEP = 600;

/**
 * name, flag, kind of ship, colour of the hull, captain, temper, hours in port, hours at sea, minutes it can run late, route.
 * The route is a list of harbours, 0 being the first: every other call is there, so the first is never empty.
 */
const MCC_PORT_SHIPS = [
    1 => ['Marguerite Vane', 'sablonne', 'tramp', '#7A2E2B', 'Capt. Odile Ferrant', 'bent', 17, 17, 70, [0, 1]],
    ['Patient Griselda', 'merrow', 'coaster', '#2E4B3C', 'Capt. Tam Harker', 'drinks', 15, 13, 90, [0, 2]],
    ['Ostrava Star', 'tarsk', 'freighter', '#26333F', 'Capt. Ilse Brandt', 'strict', 18, 21, 15, [0, 3]],
    ['Second Wife', 'free', 'tramp', '#3B3A44', 'Capt. Lucius Pell', 'gambler', 16, 15, 80, [0, 1, 0, 2]],
    ['Saint Bride', 'dorn', 'freighter', '#5A4B2E', 'Capt. Josef Anholt', 'devout', 17, 19, 30, [0, 2, 0, 3]],
    ['Halfpenny Moon', 'merrow', 'coaster', '#244B5C', 'Capt. Wyn Carrow', 'sleepless', 14, 11, 25, [0, 1]],
    ['Commodore Lisle', 'kestria', 'reefer', '#D5D0C2', 'Capt. Agatha Lisle', 'proud', 16, 18, 20, [0, 3, 0, 1]],
    ['Ragged Robin', 'free', 'tramp', '#7B4B2A', 'Capt. Moss Tierney', 'nervous', 15, 14, 60, [0, 2]],
    ['Black Annis', 'dorn', 'collier', '#1F1F23', 'Capt. Dorothea Grimm', 'bent', 19, 16, 45, [0, 1, 0, 3]],
    ['Queen of Tarsk', 'tarsk', 'freighter', '#5B2333', 'Capt. Pavel Orlik', 'drinks', 18, 20, 100, [0, 3]],
    ['Good Intentions', 'kestria', 'coaster', '#355E54', 'Capt. Bea Longstaff', 'devout', 14, 12, 35, [0, 2, 0, 1]],
    ['Aurelie', 'sablonne', 'reefer', '#C9C3B0', 'Capt. Remy Duchamp-Bell', 'gambler', 16, 16, 50, [0, 1]],
    ['North Bell', 'merrow', 'collier', '#33302C', 'Capt. Isaac Thole', 'strict', 17, 18, 20, [0, 2, 0, 3]],
    ['Tuppence Coloured', 'free', 'tramp', '#8A6A2A', 'Capt. Nan Sparrow', 'nervous', 15, 13, 75, [0, 3, 0, 2]],
    ['Iron Duchess', 'kestria', 'freighter', '#3D434B', 'Capt. Conrad Vail', 'sleepless', 19, 22, 15, [0, 1]],
    ['Last Tuesday', 'sablonne', 'tramp', '#4B3A55', 'Capt. Fenn', 'bent', 16, 15, 120, [0, 2]],
];
const MCC_PORT_FLAGS = ['sablonne' => 'Sablonne', 'merrow' => 'the Merrow Isles', 'tarsk' => 'Tarsk', 'free' => 'the Free Quays', 'dorn' => 'Old Dorn', 'kestria' => 'Kestria'];
const MCC_PORT_KINDS = ['tramp' => 'tramp steamer', 'coaster' => 'coaster', 'freighter' => 'freighter', 'reefer' => 'cold-store ship', 'collier' => 'collier'];
/** A captain's temper: how it is said, points on a job aboard their ship, percent of containers that are contraband and that are odd, what it means. */
const MCC_PORT_TEMPERS = [
    'strict' => ['By the book', -8, 12, 12, 'Two on the gangway, a list, and the list is read out.'],
    'drinks' => ['Likes a drink', 10, 26, 16, 'Ashore by nine, back by the tide, and the crew with them.'],
    'bent' => ['Can be talked to', 3, 44, 10, 'Has never seen anything. Has a very nice watch.'],
    'devout' => ['Says grace', 5, 14, 20, 'Trusts in Providence, and leaves the hatch to it.'],
    'gambler' => ['Plays cards', 6, 32, 24, 'Has lost the ship twice and won it back. Carries whatever settles the debt.'],
    'nervous' => ['Sees things', -4, 26, 18, 'Jumps at gulls. Something is always aboard that ought not to be.'],
    'sleepless' => ['Never sleeps', -10, 20, 14, 'Walks the deck all night with a pipe. You can set your watch by the glow.'],
    'proud' => ['Proud of the paint', 0, 16, 12, 'Notices a scratch from the far end of the quay. Notices little else.'],
];

/** What a load can be besides the trade goods: how it is said, what a load is worth in percent, the line when it is opened. */
const MCC_PORT_CONTRA = [
    'smokes' => ['Unstamped cigarettes', 130, 'Ten thousand to the case, and not one of them has paid its way.'],
    'rum' => ['Untaxed rum', 130, 'It has no label. It has a warning, in chalk.'],
    'pelts' => ['Furs with the names cut out', 145, 'Somebody in a cold country is colder.'],
    'rifles' => ['Rifles in grease', 160, 'Packed like fish, head to tail.'],
    'silver' => ['Church silver', 155, 'Wrapped in hymn sheets, which is either respect or cheek.'],
    'papers' => ['Blank passports', 170, 'Eleven countries. Two of them have not existed since the war.'],
    'dies' => ['Banknote plates', 180, 'Very good work. The King is looking slightly the wrong way.'],
    'paintings' => ['Rolled canvases', 165, 'You unroll one a little. A pair of eyes. You roll it up again.'],
];
const MCC_PORT_ODD = [
    'empty' => ['Nothing at all', 0, 'Somebody has paid good money to send some air.'],
    'novels' => ['Forty crates of one novel', 30, 'You read the first page. You see why.'],
    'eyes' => ['Glass eyes', 90, 'All of them blue. All of them on you.'],
    'wax' => ['Wax politicians', 60, 'They have travelled badly. It has improved them.'],
    'bell' => ['A bell, cracked', 70, 'It is from somewhere that has noticed by now.'],
    'organ' => ['A fairground organ, in pieces', 150, 'One pipe says a single low note as you lift it, and you all stop breathing.'],
    'blooms' => ['Orchids, alive', 210, 'Warm wet air, a small stove still going, and a week in hand before they die.'],
    'bones' => ['A very large skeleton', 190, 'Numbered, bone by bone, in a professor\'s neat hand.'],
];
/** Two things can be noticed about a container on deck. For each sign: how it is said, and how often in a hundred it goes with goods, contraband and oddities. */
const MCC_PORT_SIGNS = [
    'a' => [
        'tidy' => ['Company tags, all straight, all signed', [40, 14, 12]],
        'dust' => ['Dust on the seal. Nobody has fussed over it', [22, 8, 26]],
        'lock' => ['A new padlock on an old door', [8, 34, 14]],
        'stencil' => ['One stencil painted over another', [10, 26, 18]],
        'list' => ['It sits down at one end', [10, 12, 18]],
        'high' => ['The slings came up slack, as if it weighed nothing', [10, 6, 12]],
    ],
    'b' => [
        'smell' => ['It smells of what the paper says', [42, 16, 6]],
        'laugh' => ['You ask a docker what is in it, and they laugh', [20, 6, 22]],
        'hollow' => ['It rings hollow when the hook knocks it', [14, 4, 34]],
        'oil' => ['Gun oil, or something like it, round the hinges', [6, 26, 8]],
        'hush' => ['Nobody will say who it is for', [10, 26, 20]],
        'shoes' => ['A man in good shoes is keeping an eye on it', [8, 22, 10]],
    ],
];
const MCC_PORT_FIRMS = ['Harbottle and Daughters', 'Meridian Dry Goods', 'The Anglo-Dornish Company', 'Lisle Brothers', 'Pargeter Imports', 'J. Smith', 'The Society for Distressed Mariners', 'Orlik and Son',
    'Consolidated Sundries', 'Widow Tranter', 'Imperial Buttons', 'North Quay Provident', 'Bell, Bell and Bell', 'The Bishop\'s Office', 'Tallow Stairs Trading', 'Acme? (illegible)'];

/** The harbour's own crews: name, how one of them is spoken of, a line, the colour of their boat. */
const MCC_PORT_CREWS = [
    1 => ['the Gannet Street boys', 'Loud, quick, and none of them can swim.', '#C9563F'],
    ['Mother Keel\'s people', 'She is ninety. She has never been seen to blink first.', '#8E6BB0'],
    ['the Ropewalk Six', 'There are eight of them. Nobody brings it up.', '#5AA9D6'],
    ['the Quiet Tide', 'You never hear them. You count your boxes, and you know.', '#4CC38A'],
    ['the Night Ferry men', 'In uniform, on a wage, and robbing the place blind.', '#D9A03B'],
];
/** The sea: name, points on not being seen, points on handling a boat, what is said, how often in a hundred. */
const MCC_PORT_SEAS = [
    'calm' => ['Flat calm', -4, 6, 'Flat calm. Every oar can be heard in the next parish.', 24],
    'fair' => ['Fair', 0, 2, 'A light wind and nothing to say about it.', 28],
    'haze' => ['Sea mist', 6, -2, 'Mist off the water, thicker by the hour.', 14],
    'fog' => ['Thick fog', 12, -8, 'Fog. The horns are talking to each other and nobody else can.', 11],
    'rain' => ['Hard rain', 7, -3, 'Rain that comes at you sideways. Watchmen like a roof.', 14],
    'storm' => ['Storm', 9, -18, 'A storm. The harbour lights are swinging, and ships are late.', 9],
];

// ---------------------------------------------------------------- places, the sea and the moon

/** Numbers that stay the same for a label but cannot be worked out by a player who has read this file. */
function port_random(string $label): Closure
{
    global $_CONFIG;
    return art_random((int)hexdec(substr(hash_hmac('sha256', 'port|' . $label, (string)($_CONFIG['code'] ?? '')), 0, 7)));
}

/** The harbour cities: [city id => name]. Those whose name or description speaks of the sea; in a game with none, the first few. */
function port_cities(): array
{
    return once('port_cities', function (): array {
        global $db;
        $all = $db->all('SELECT `cityid`, `cityname`, `citydesc`, `cityminlevel` FROM `cities` ORDER BY `cityminlevel`, `cityid`');
        once('city_names', fn (): array => array_column($all, 'cityname', 'cityid'));
        $sea = array_filter($all, fn (array $c): bool => preg_match('/\b(docks?|harbou?rs?|ports?|ships?|fleet|quays?|seaside|coast|islands?)\b/i', $c['cityname'] . ' ' . $c['citydesc']) === 1);
        return array_column(array_slice(count($sea) >= 2 ? $sea : $all, 0, MCC_PORT_MAX), 'cityname', 'cityid');
    });
}

function port_name(int $city): string
{
    return (string)(port_cities()[$city] ?? 'nowhere');
}

/** The weather off a harbour. It holds for six hours, and is the same for everybody; the forecast on the board is simply this, asked early. */
function port_sea(int $city, ?int $now = null): array
{
    $on = $now === null ? happening_now()['key'] ?? '' : null;        // only for "now": the timetable asks about moments, and must always get the same answer
    $now ??= time();
    $key = 'fog';
    if ($on !== 'fog') {                                   // "Fog off the river" is fog here too
        $roll = port_random("sea|{$city}|" . intdiv($now, 21600))(1, 100);
        foreach (MCC_PORT_SEAS as $key => $s) {
            if (($roll -= $s[4]) <= 0) {
                break;
            }
        }
    }
    $w = $on !== null && $on !== 'fog' && function_exists('weather_at') ? weather_at($city) : ['off' => true];
    if (!$w['off']) {                                      // the sky everybody else is under; the timetable goes on by its own
        $key = ['cloud' => $key === 'haze' ? 'haze' : 'fair', 'heat' => 'calm', 'snow' => 'rain', 'clear' => $key === 'calm' ? 'calm' : 'fair'][$w['as']] ?? (string)$w['as'];
    }
    [$name, $seen, $sea, $line] = MCC_PORT_SEAS[$key];
    if (!$w['off'] && $key !== 'haze') {
        [$name, $line] = [$w['name'], $w['line']];
    }
    return ['key' => $key, 'name' => $name, 'seen' => $seen, 'sea' => $sea, 'line' => $line];
}

/** The real moon. */
function port_moon(?int $now = null): array
{
    $age = fmod((($now ?? time()) - MCC_PORT_MOON_NEW) / 86400, 29.530588);
    $age = $age < 0 ? $age + 29.530588 : $age;
    $lit = (int)round(50 * (1 - cos(2 * M_PI * $age / 29.530588)));
    $names = ['New moon', 'Young moon', 'Half moon', 'Nearly full', 'Full moon', 'Past full', 'Half moon, waning', 'Old moon'];
    return ['lit' => $lit, 'age' => $age, 'name' => $names[(int)floor($age / 29.530588 * 8 + 0.5) % 8]];
}

/** Whether it is dark enough to work, and points for how dark: [bool, points, words]. */
function port_dark(int $city, ?int $now = null): array
{
    $sea = port_sea($city, $now);
    $live = $now === null;
    $now ??= time();
    $phase = art_phase($now);
    if ($phase === 'day') {
        return match (true) {
            $sea['key'] === 'fog' => [true, -6, 'Daylight, somewhere above the fog'],
            $live && function_exists('weather_dark') && weather_dark($city) => [true, -6, 'As dark as day can be'],
            default => [false, 0, 'Broad daylight'],
        };
    }
    if ($phase !== 'night') {
        return [true, -3, $phase === 'dawn' ? 'First light' : 'Last light'];
    }
    $moon = port_moon($now);
    return in_array($sea['key'], ['calm', 'fair'], true) ? [true, (int)round(6 - $moon['lit'] * 0.14), $moon['name'] . ', clear sky'] : [true, 5, 'No moon to speak of'];
}

/** The good a harbour is short of today. */
function port_wants(int $city, ?string $day = null): string
{
    $goods = array_keys(trade_origins() ?: MCC_TRADE_GOODS);
    $goods = array_values(array_filter($goods, fn (string $g): bool => (trade_origins()[$g] ?? 0) !== $city)) ?: $goods;
    return $goods[port_random('wants|' . $city . '|' . ($day ?? date('Y-m-d')))(0, count($goods) - 1)];
}

/** The kind of car people are asking for in a harbour this week. */
function port_wants_car(int $city, ?string $week = null): string
{
    return port_wants_cars($city, $week)[0];
}

/** Both kinds of car: one of the eight there have always been, and one of the eight that came with the modern cars. */
function port_wants_cars(int $city, ?string $week = null): array
{
    return array_map(fn (array $bodies, string $new): string => $bodies[port_random('car|' . $city . '|' . ($week ?? turf_week()) . $new)(0, 7)], array_chunk(array_keys(MCC_MOTORS_BODIES), 8), ['', '|new']);
}

/** [name, percent a load is worth, the line when it is opened, kind] of anything a container can hold. */
function port_thing(string $what): array
{
    if (isset(MCC_PORT_CONTRA[$what])) {
        return [...MCC_PORT_CONTRA[$what], 'contra'];
    }
    if (isset(MCC_PORT_ODD[$what])) {
        return [...MCC_PORT_ODD[$what], 'odd'];
    }
    return [MCC_TRADE_GOODS[$what][0] ?? 'Sundries', 80, 'Exactly what it says on the paper. You feel almost let down.', 'goods'];
}

/** What a full-price load is worth to a player of a level. */
function port_load(int $level): int
{
    return max(20, (int)round(phone_day(max(1, $level)) * MCC_PORT_LOAD / 100));
}

function port_price(int $level, float $loads): int
{
    return max(10, 5 * (int)round(port_load($level) * $loads / 5));
}

// ---------------------------------------------------------------- the timetable

/** The $n-th call of a ship: ['city', 'next', 'due' => by the timetable, 'eta', 'leaves']. Worked out, never stored, and the same whoever asks. */
function port_call_at(int $ship, int $n): array
{
    static $kept = [];
    if (isset($kept[$ship][$n])) {
        return $kept[$ship][$n];
    }
    [, , , , , , $stay, $sea, $late, $route] = MCC_PORT_SHIPS[$ship];
    $ports = array_keys(port_cities());
    $at = fn (int $n): int => $ports[$route[$n % count($route)] % count($ports)];
    $city = $at($n);
    $next = $at($n + 1);
    if ($city === $next && count($ports) > 1) {            // fewer harbours than the route knows of
        $next = $ports[(array_search($city, $ports, true) + 1) % count($ports)];
    }
    $r = port_random("call|{$ship}|{$n}");
    $due = MCC_PORT_EPOCH + port_phase($ship) + (int)(($stay + $sea) * 3600 * $n);
    $due -= $due % 300;
    $eta = $due + 60 * $r(-10, $late);
    if (port_sea($city, $eta)['key'] === 'storm') {
        $eta += 60 * $r(70, 160);
    }
    return $kept[$ship][$n] = ['city' => $city, 'next' => $next, 'due' => $due, 'eta' => $eta, 'leaves' => $due + (int)($stay * 3600) + 60 * $r(0, 25)];
}

function port_phase(int $ship): int
{
    return $ship * 9437 * 7 % 400000;
}

/** The number of the first call of a ship that has not finished by $now. */
function port_call_number(int $ship, int $now): int
{
    $period = (MCC_PORT_SHIPS[$ship][6] + MCC_PORT_SHIPS[$ship][7]) * 3600;
    $n = max(0, intdiv($now - MCC_PORT_EPOCH - port_phase($ship), $period) - 1);
    while (port_call_at($ship, $n)['leaves'] <= $now) {
        $n++;
    }
    return $n;
}

/** Every call at a harbour that touches the next $hours, in order: ['ship', 'cycle', ...port_call_at()]. No query. */
function port_board(int $city, int $hours = 72, ?int $now = null): array
{
    $now ??= time();
    $out = [];
    foreach (array_keys(MCC_PORT_SHIPS) as $ship) {
        for ($n = port_call_number($ship, $now); ($c = port_call_at($ship, $n))['eta'] < $now + $hours * 3600; $n++) {
            if ($c['city'] === $city) {
                $out[] = ['ship' => $ship, 'cycle' => $n] + $c;
            }
        }
    }
    usort($out, fn (array $a, array $b): int => $a['eta'] <=> $b['eta']);
    return $out;
}

// ---------------------------------------------------------------- what happens by itself

/** Called with the player's row on every page (it hangs on the skyline's list, and says nothing there). Costs nothing until something is due. */
function port_watch(array $ir): string
{
    global $set;
    if (isset($set['engine_port_due']) && (int)$set['engine_port_due'] <= time()) {
        port_tick();
    }
    return '';
}

/**
 * Whatever is due in the harbours. One request takes the job, and books a second try a minute later before starting,
 * so one that is cut short is picked up again. Every step can only be done once, whoever does it.
 */
function port_tick(?int $now = null): bool
{
    global $db, $set;
    $now ??= time();
    $due = $set['engine_port_due'] ?? null;                    // read with the other settings when the page began
    if ($due === null || (int)$due > $now || $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_port_due' AND `conf_value` = ?", [(string)($now + 60), (string)$due]) !== 1) {
        return false;
    }
    port_make($now);
    port_move($now);
    port_settle();
    port_crews($now);
    port_grudges($now);
    port_stale($now);
    $next = (int)$db->value("SELECT LEAST(COALESCE((SELECT MIN(`eta`) FROM `v4_port_calls` WHERE `state` = 'due'), ?), COALESCE((SELECT MIN(`leaves`) FROM `v4_port_calls` WHERE `state` = 'in'), ?),
        COALESCE((SELECT MIN(`lands`) FROM `v4_port_calls` WHERE `state` = 'gone'), ?))", [$now + 1800, $now + 1800, $now + 1800]);
    $set['engine_port_due'] = max($now + 30, min($now + 1800, $next));
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_port_due'", [(string)$set['engine_port_due']]);
    return true;
}

/** Make the calls that have come over the horizon, with their containers. */
function port_make(int $now): void
{
    global $db;
    $have = array_column($db->all('SELECT `ship`, MAX(`cycle`) AS `n` FROM `v4_port_calls` GROUP BY `ship`'), 'n', 'ship');
    foreach (array_keys(MCC_PORT_SHIPS) as $ship) {
        for ($n = max(port_call_number($ship, $now), (int)($have[$ship] ?? -1) + 1); ($c = port_call_at($ship, $n))['eta'] < $now + MCC_PORT_HORIZON; $n++) {
            $db->transaction(function () use ($db, $ship, $n, $c): void {
                $lands = port_call_at($ship, $n + 1)['eta'];
                if ($db->exec('INSERT IGNORE INTO `v4_port_calls` (`ship`, `cycle`, `city`, `next_city`, `eta`, `leaves`, `lands`) VALUES (?, ?, ?, ?, ?, ?, ?)', [$ship, $n, $c['city'], $c['next'], $c['eta'], $c['leaves'], $lands]) !== 1) {
                    return;
                }
                $id = (int)$db->prepared_insert_id;
                $rows = port_fill($ship);
                $contra = array_keys(array_filter($rows, fn (array $b): bool => $b['kind'] === 'contra'));
                $opens = $contra && random_int(1, 100) <= 40 ? $contra[random_int(0, count($contra) - 1)] : random_int(1, MCC_PORT_SLOTS);
                $db->exec('UPDATE `v4_port_calls` SET `opens` = ? WHERE `id` = ?', [$opens, $id]);
                $values = [];
                foreach ($rows as $slot => $b) {
                    array_push($values, $id, $slot, $b['kind'], $b['what'], $b['paper'], $b['firm'], $b['crew'], $b['a'], $b['b'], MCC_PORT_LOADS, MCC_PORT_SHARES);
                }
                $db->run('INSERT INTO `v4_port_boxes` (`call_id`, `slot`, `kind`, `what`, `paper`, `firm`, `crew`, `sign_a`, `sign_b`, `loads`, `shares`) VALUES ' . implode(', ', array_fill(0, count($rows), '(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')), $values);
            });
        }
    }
}

/** Six containers for a ship: [slot => ['kind', 'what', 'paper', 'firm', 'crew', 'a', 'b']]. Nothing about it can be foreseen. */
function port_fill(int $ship): array
{
    [, , $contra, $odd] = MCC_PORT_TEMPERS[MCC_PORT_SHIPS[$ship][5]];
    $goods = array_keys(trade_origins() ?: MCC_TRADE_GOODS);
    $any = fn (array $list) => $list[random_int(0, count($list) - 1)];
    $out = [];
    for ($slot = 1; $slot <= MCC_PORT_SLOTS; $slot++) {
        $roll = random_int(1, 100);
        $kind = $roll <= $contra ? 'contra' : ($roll <= $contra + $odd ? 'odd' : 'goods');
        $paper = $any($goods);
        $b = ['kind' => $kind, 'paper' => $paper, 'what' => $kind === 'goods' ? $paper : $any(array_keys($kind === 'contra' ? MCC_PORT_CONTRA : MCC_PORT_ODD)),
            'firm' => random_int(0, count(MCC_PORT_FIRMS) - 1), 'crew' => $kind === 'contra' ? random_int(1, count(MCC_PORT_CREWS)) : 0];
        foreach (MCC_PORT_SIGNS as $sense => $signs) {
            $roll = random_int(1, 100);
            foreach ($signs as $key => [, $odds]) {
                $b[$sense] = $key;
                if (($roll -= $odds[['goods' => 0, 'contra' => 1, 'odd' => 2][$kind]]) <= 0) {
                    break;
                }
            }
        }
        $out[$slot] = $b;
    }
    return $out;
}

/** Ships in, containers opened by customs, ships out, and cargo landed at the far end. */
function port_move(int $now): void
{
    global $db;
    foreach ($db->all("SELECT * FROM `v4_port_calls` WHERE `state` = 'due' AND `eta` <= ? ORDER BY `eta` LIMIT 30", [$now]) as $c) {
        $paid = $db->transaction(function () use ($db, $c, $now): bool {
            if ($db->exec("UPDATE `v4_port_calls` SET `state` = 'in' WHERE `id` = ? AND `state` = 'due'", [$c['id']]) !== 1) {
                return false;
            }
            if ((int)$c['leaves'] > $now && port_sea((int)$c['city'], (int)$c['eta'])['key'] === 'storm' && random_int(1, 100) <= MCC_PORT_STORM_LOSS) {
                port_overboard($c, $now);
            }
            return true;
        });
        if ($paid && (int)$c['pilot'] > 0) {
            port_pilot_paid($c);
        }
    }
    // the one customs had their eye on
    foreach ($db->all("SELECT `b`.*, `c`.`city`, `c`.`ship` FROM `v4_port_calls` AS `c` INNER JOIN `v4_port_boxes` AS `b` ON `b`.`call_id` = `c`.`id` AND `b`.`slot` = `c`.`opens`
        WHERE `c`.`state` = 'in' AND `c`.`opens` > 0 AND `c`.`eta` + (`c`.`leaves` - `c`.`eta`) * ? / 100 <= ? LIMIT 30", [MCC_PORT_SEARCH, $now]) as $b) {
        if ($db->exec('UPDATE `v4_port_calls` SET `opens` = 0 WHERE `id` = ? AND `opens` = ?', [$b['call_id'], $b['slot']]) === 1 && $b['kind'] === 'contra' && $b['state'] === 'aboard') {
            port_seize($b, 'Customs opened number ' . $b['slot'] . ' on the ' . MCC_PORT_SHIPS[(int)$b['ship']][0] . ' and found ' . lcfirst(port_thing($b['what'])[0]) . '.');
        }
    }
    $db->exec("UPDATE `v4_port_calls` SET `state` = 'gone' WHERE `state` = 'in' AND `leaves` <= ?", [$now]);
    foreach ($db->all("SELECT * FROM `v4_port_calls` WHERE `state` = 'gone' AND `lands` <= ? ORDER BY `lands` LIMIT 30", [$now]) as $c) {
        port_land($c);
    }
}

/** Customs take a container. True if it was still there to take. */
function port_seize(array $box, string $talk): bool
{
    global $db;
    if ($db->exec("UPDATE `v4_port_boxes` SET `state` = 'seized', `loads` = 0 WHERE `id` = ? AND `state` = 'aboard'", [$box['id']]) !== 1) {
        return false;
    }
    port_talk((int)$box['city'], 0, 0, $talk);
    return true;
}

/** A container goes over the side on the way in: whatever was in it lies on the bottom for a while. */
function port_overboard(array $call, int $now): void
{
    global $db;
    $b = $db->row("SELECT * FROM `v4_port_boxes` WHERE `call_id` = ? AND `slot` = ? AND `state` = 'aboard' FOR UPDATE", [$call['id'], random_int(1, MCC_PORT_SLOTS - MCC_PORT_HOLD)]);
    if ($b === null || $b['what'] === 'empty') {
        return;
    }
    $db->exec("UPDATE `v4_port_boxes` SET `state` = 'lost', `loads` = 0 WHERE `id` = ?", [$b['id']]);
    $db->run('INSERT IGNORE INTO `v4_port_wrecks` (`box`, `city`, `ship`, `what`, `loads`, `until`) VALUES (?, ?, ?, ?, ?, ?)', [$b['id'], $call['city'], $call['ship'], $b['what'], $b['loads'], $now + MCC_PORT_WRECK_HOURS * 3600]);
    $ship = MCC_PORT_SHIPS[(int)$call['ship']][0];
    port_talk((int)$call['city'], 0, 0, "The {$ship} came in short. A container is on the bottom, just outside the mole.");
    wire_post('event', 0, "The {$ship} lost a container in the storm off " . port_name((int)$call['city']) . '. It is lying in nine fathoms.', (int)$call['city']);
}

/** What one share pays when the cargo lands, in percent of what it cost. $loads: how much of it was still there. */
function port_share_pays(array $box, int $city, string $day): int
{
    if ($box['state'] !== 'aboard') {
        return $box['state'] === 'lost' && (int)$box['shares'] === 0 ? 90 : 0;       // a container taken up in full sails insured
    }
    $full = (int)$box['shares'] === 0;
    $left = $full ? 1.0 : (int)$box['loads'] / MCC_PORT_LOADS;
    if ($box['kind'] === 'contra') {
        return random_int(1, 100) <= 25 ? 0 : (int)round(170 * (int)$box['loads'] / MCC_PORT_LOADS);                    // nobody insures it
    }
    if ($box['kind'] === 'odd') {
        return (int)round(port_thing($box['what'])[1] * $left);
    }
    return (int)round((random_int(94, 114) + (port_wants($city, $day) === $box['what'] ? 22 : 0)) * $left);
}

/** Cargo ashore at the next harbour. What everybody is owed is written down here, once; port_settle() then pays each of them, once. */
function port_land(array $call): void
{
    global $db;
    $db->transaction(function () use ($db, $call): void {
        if ($db->exec("UPDATE `v4_port_calls` SET `state` = 'done' WHERE `id` = ? AND `state` = 'gone'", [$call['id']]) !== 1) {
            return;
        }
        $city = (int)$call['next_city'];
        foreach ($db->all('SELECT * FROM `v4_port_boxes` WHERE `call_id` = ? FOR UPDATE', [$call['id']]) as $b) {
            $pays = port_share_pays($b, $city, date('Y-m-d', (int)$call['lands']));
            $db->exec("UPDATE `v4_port_boxes` SET `paid` = ?, `state` = IF(`state` = 'aboard', 'landed', `state`) WHERE `id` = ?", [$pays, $b['id']]);
            $db->exec("UPDATE `v4_port_shares` SET `state` = 'due', `pays` = ROUND(`cost` * ? / 100) WHERE `box` = ? AND `state` = 'held'", [$pays, $b['id']]);
        }
        $found = false;
        foreach ($db->all("SELECT * FROM `v4_port_sent` WHERE `call_id` = ? AND `state` = 'held' FOR UPDATE", [$call['id']]) as $s) {
            $roll = random_int(1, 100);
            $risk = port_sent_risk($s, (int)$call['tipster'] > 0 && (int)$call['tipster'] !== (int)$s['userid']);
            $fate = $roll <= $risk ? 'seized' : 'sold';
            $found = $found || ($fate === 'seized' && port_hot($s['what']) && (int)$call['tipster'] !== (int)$s['userid']);
            $db->exec("UPDATE `v4_port_sent` SET `state` = 'due', `fate` = ?, `pays` = ? WHERE `id` = ?", [$fate, $fate === 'sold' ? (int)$s['worth'] : 0, $s['id']]);
        }
        if ((int)$call['tipster'] > 0) {
            $db->insert('v4_port_sent', ['userid' => (int)$call['tipster'], 'call_id' => (int)$call['id'], 'kind' => 'lot', 'what' => 'word', 'qty' => 1, 'worth' => 0, 'state' => 'due', 'fate' => $found ? 'sold' : 'lost', 'at' => time()]);
        }
    });
}

/** Percent chance that something a player has put on a ship is found at the other end. */
function port_sent_risk(array $sent, bool $tipped = false): int
{
    if ($sent['kind'] === 'goods') {                       // honest goods arrive; the contraband a trader can buy is contraband here too
        return port_hot($sent['what']) ? 20 + ($tipped ? 45 : 0) : 0;
    }
    return ($sent['kind'] === 'car' ? 12 : (isset(MCC_PORT_CONTRA[$sent['what']]) ? 20 + ($tipped ? 45 : 0) : 3));
}

/** Contraband, ours or the trading post's. */
function port_hot(string $what): bool
{
    return isset(MCC_PORT_CONTRA[$what]) || (MCC_TRADE_GOODS[$what][4] ?? '') === 'hot';
}

/** Pay everybody who is owed: each row is taken off the list in the same step as the money, so it is paid once whoever gets here first. */
function port_settle(int $limit = 40): void
{
    global $db;
    foreach ($db->all("SELECT `s`.`box`, `s`.`userid`, `b`.`paper`, `b`.`what`, `b`.`kind`, `b`.`state` AS `end`, `c`.`ship`, `c`.`next_city` FROM `v4_port_shares` AS `s` INNER JOIN `v4_port_boxes` AS `b` ON `b`.`id` = `s`.`box`
        INNER JOIN `v4_port_calls` AS `c` ON `c`.`id` = `b`.`call_id` WHERE `s`.`state` = 'due' LIMIT {$limit}") as $r) {
        $db->attempt(function () use ($db, $r): bool {
            $db->value('SELECT 1 FROM `users` WHERE `userid` = ? FOR UPDATE', [$r['userid']]);
            $s = $db->row('SELECT * FROM `v4_port_shares` WHERE `box` = ? AND `userid` = ? FOR UPDATE', [$r['box'], $r['userid']]);
            if ($db->exec("UPDATE `v4_port_shares` SET `state` = 'paid' WHERE `box` = ? AND `userid` = ? AND `state` = 'due'", [$r['box'], $r['userid']]) !== 1) {
                return false;
            }
            $pays = (int)$s['pays'];
            wallet_give((int)$r['userid'], 'money', $pays);
            port_earned((int)$r['userid'], $pays - (int)$s['cost']);
            $ship = MCC_PORT_SHIPS[(int)$r['ship']][0];
            $thing = strtolower(MCC_TRADE_GOODS[$r['paper']][0] ?? 'goods');
            $how = match (true) {
                $r['end'] === 'seized' => "Customs have it. Your {$s['n']} in the {$thing} on the {$ship} are worth the paper.",
                $r['end'] === 'lost' => $pays > 0 ? "It went over the side, but it was taken up in full, and the insurers paid " . money_formatter($pays) . " on your {$s['n']} in the {$ship}." : "It went over the side of the {$ship}, and it was not insured. Your {$s['n']} went with it.",
                $pays === 0 => "The {$ship} landed, and there was nothing in the {$thing} for anybody. You put in " . money_formatter((int)$s['cost']) . '.',
                default => "The {$ship} landed at " . port_name((int)$r['next_city']) . ". Your {$s['n']} in the {$thing}" . ($r['kind'] === 'goods' ? '' : ' (it was ' . lcfirst(port_thing($r['what'])[0]) . ')') . ' cost ' . money_formatter((int)$s['cost']) . ' and paid ' . money_formatter($pays) . '.',
            };
            event_add((int)$r['userid'], e($how) . " <a href='port.php?at=yours'>The Port</a>");
            return true;
        });
    }
    foreach ($db->all("SELECT `s`.*, `c`.`ship`, `c`.`next_city` FROM `v4_port_sent` AS `s` INNER JOIN `v4_port_calls` AS `c` ON `c`.`id` = `s`.`call_id` WHERE `s`.`state` = 'due' LIMIT {$limit}") as $s) {
        $profit = 0;
        $done = $db->attempt(function () use ($db, $s, &$profit): bool {
            $u = $db->row('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$s['userid']]);
            if ($db->exec("UPDATE `v4_port_sent` SET `state` = 'paid' WHERE `id` = ? AND `state` = 'due'", [$s['id']]) !== 1 || $u === null) {
                return false;
            }
            $id = (int)$s['userid'];
            [$ship, $to] = [MCC_PORT_SHIPS[(int)$s['ship']][0], port_name((int)$s['next_city'])];
            if ($s['what'] === 'word') {                   // what a word in the right ear came to
                $pays = $s['fate'] === 'sold' ? port_price((int)$u['level'], MCC_PORT_TIP_PAYS) : 0;
                wallet_give($id, 'money', $pays);
                port_earned($id, $pays);
                port_customs($id, $pays > 0 ? 1 : -1);
                event_add($id, $pays > 0 ? 'Customs met the ' . e($ship) . ' at ' . e($to) . ' and were glad they did. ' . money_formatter($pays) . ' in an envelope, no name on it.' : 'Customs turned out the ' . e($ship) . ' at ' . e($to) . ' on your word, and found nothing. They will remember that.');
                return true;
            }
            $what = $s['kind'] === 'car' ? 'the ' . (MCC_MOTORS_MODELS[$s['what']][0] ?? 'car') : ($s['kind'] === 'goods' ? $s['qty'] . ' of ' : '') . lcfirst(port_thing($s['what'])[0]);
            if ($s['fate'] === 'seized') {
                event_add($id, e(ucfirst($what)) . ' never got off the quay at ' . e($to) . ". Customs had it first. <a href='port.php?at=yours'>The Port</a>");
                return true;
            }
            wallet_give($id, 'money', (int)$s['pays']);
            $profit = $s['kind'] === 'goods' ? (int)$s['pays'] - (int)$s['cost'] : 0;
            port_earned($id, $s['kind'] === 'goods' ? $profit : (int)$s['pays']);
            event_add($id, e("The {$ship} is in at {$to}. Your agent sold {$what} for ") . money_formatter((int)$s['pays']) . ". <a href='port.php?at=yours'>The Port</a>");
            return true;
        });
        if ($done && $profit > 0) {
            progress_add((int)$s['userid'], 'trade_profit', $profit);
        }
    }
}

/** The five crews go about their business, on the same ships as everybody else and by the same rules: they can only take what is there. */
function port_crews(int $now): void
{
    global $db;
    $slot = intdiv($now, MCC_PORT_CREW_EVERY);
    $was = (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_port_crews'");
    if ((int)$was >= $slot || $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_port_crews' AND `conf_value` = ?", [(string)$slot, $was]) !== 1) {
        return;
    }
    for ($i = min(4, $slot - (int)$was); $i > 0; $i--) {
        foreach (array_keys(port_cities()) as $city) {
            if (random_int(1, 100) <= 60) {
                port_crew_act($city, random_int(1, count(MCC_PORT_CREWS)), $now);
            }
        }
    }
    $last = (int)$db->value('SELECT MAX(`id`) FROM `v4_port_talk`', [], 0);
    if ($last > MCC_PORT_TALK_KEEP) {
        $db->exec('DELETE FROM `v4_port_talk` WHERE `id` < ?', [$last - MCC_PORT_TALK_KEEP]);
    }
    if ($slot % 40 === 0) {                                // about once a day: old calls, and what was known about them
        $old = $now - 5 * 86400;
        $db->exec("DELETE `b`, `k` FROM `v4_port_calls` AS `c` INNER JOIN `v4_port_boxes` AS `b` ON `b`.`call_id` = `c`.`id` LEFT JOIN `v4_port_known` AS `k` ON `k`.`box` = `b`.`id`
            LEFT JOIN `v4_port_shares` AS `s` ON `s`.`box` = `b`.`id` AND `s`.`state` <> 'paid' WHERE `c`.`state` = 'done' AND `c`.`lands` < ? AND `s`.`box` IS NULL", [$old]);
        $db->exec("DELETE FROM `v4_port_sent` WHERE `state` = 'paid' AND `at` < ?", [$old]);
        $db->exec("DELETE `s` FROM `v4_port_shares` AS `s` LEFT JOIN `v4_port_boxes` AS `b` ON `b`.`id` = `s`.`box` WHERE `s`.`state` = 'paid' AND `b`.`id` IS NULL");
        $db->exec('DELETE FROM `v4_port_wrecks` WHERE `until` < ?', [$old]);
    }
}

function port_crew_act(int $city, int $crew, int $now): void
{
    global $db;
    $calls = $db->all("SELECT `id`, `ship` FROM `v4_port_calls` WHERE `city` = ? AND `state` = 'in' AND `leaves` > ?", [$city, $now]);
    $name = MCC_PORT_CREWS[$crew][0];
    if (!$calls) {
        return;
    }
    $c = $calls[random_int(0, count($calls) - 1)];
    $ship = MCC_PORT_SHIPS[(int)$c['ship']][0];
    $slot = random_int(1, MCC_PORT_SLOTS);
    $b = $db->row("SELECT * FROM `v4_port_boxes` WHERE `call_id` = ? AND `slot` = ? AND `state` = 'aboard'", [$c['id'], $slot]);
    if ($b === null) {
        return;
    }
    $roll = random_int(1, 100);
    if ($roll <= 28 && port_dark($city, $now)[0] && (int)$b['crew'] !== $crew) {
        $n = min((int)$b['loads'], random_int(1, 3));
        if ($n > 0 && port_take_loads('box', (int)$b['id'], $n)) {
            port_wake((int)$c['ship'], $city, 0.6);
            port_talk($city, 0, $crew, "took {$n} " . ($n === 1 ? 'load' : 'loads') . " out of number {$slot} on the {$ship}");
        }
    } elseif ($roll <= 82) {
        $n = min((int)$b['shares'], random_int(2, 5));
        if ($n > 0 && $db->exec("UPDATE `v4_port_boxes` SET `shares` = `shares` - ? WHERE `id` = ? AND `shares` >= ? AND `state` = 'aboard'", [$n, $b['id'], $n]) === 1) {
            port_talk($city, 0, $crew, "bought {$n} " . ($n === 1 ? 'share' : 'shares') . " in number {$slot} on the {$ship}");
        }
    } else {
        $lines = ["are drinking with the crew of the {$ship}", "fell out with the watchman on the {$ship}, loudly", "walked the length of the {$ship} twice, for the air", "want to know who has been asking about the {$ship}", "have a cousin on the {$ship} this trip"];
        port_talk($city, 0, $crew, $lines[random_int(0, count($lines) - 1)]);
    }
}

/**
 * Take loads out of a container ('box') or off the bottom ('wreck'). One statement: they are there and now they are
 * yours, or they are not and nothing changes. Everything that takes a load comes through here, crews included.
 */
function port_take_loads(string $from, int $id, int $n): bool
{
    global $db;
    return $n > 0 && ($from === 'wreck'
        ? $db->exec('UPDATE `v4_port_wrecks` SET `loads` = `loads` - ? WHERE `id` = ? AND `loads` >= ? AND `until` > ?', [$n, $id, $n, time()])
        : $db->exec("UPDATE `v4_port_boxes` SET `loads` = `loads` - ? WHERE `id` = ? AND `loads` >= ? AND `state` = 'aboard'", [$n, $id, $n])) === 1;
}

/** Points of how wide awake something is, now. */
function port_wary(array $row, string $what, int $now): float
{
    return max(0.0, (int)$row['points'] / 10 - MCC_PORT_WARY[$what][1] * max(0, $now - (int)$row['at']) / 3600);
}

/** A lift, or a try at one: the ship remembers for days, the harbour for hours. */
function port_wake(int $ship, int $city, float $times = 1.0): void
{
    global $db;
    $now = time();
    foreach (['ship' => $ship, 'port' => 1000 + $city] as $what => $ref) {
        [$add, $fade] = MCC_PORT_WARY[$what];
        $db->run('INSERT INTO `v4_port_wary` (`ref`, `points`, `at`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `points` = LEAST(600, GREATEST(0, CAST(`points` AS SIGNED) - ROUND(? * (? - `at`) / 360)) + VALUES(`points`)), `at` = VALUES(`at`)',
            [$ref, (int)round($add * $times * 10), $now, $fade, $now]);
    }
}

function port_talk(int $city, int $userid, int $crew, string $text): void
{
    global $db;
    $db->insert('v4_port_talk', ['city' => $city, 'userid' => $userid, 'crew' => $crew, 'text' => substr($text, 0, 200), 'at' => time()]);
}

/** The calls lying in a harbour now: rows of v4_port_calls. */
function port_ships_in(int $city): array
{
    global $db;
    return $db->all("SELECT * FROM `v4_port_calls` WHERE `city` = ? AND `state` = 'in' AND `leaves` > ? ORDER BY `leaves`", [$city, time()]);
}

$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'port_watch');              // first, and it never says anything, so nothing can stop it running
