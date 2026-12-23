<?php
declare(strict_types=1);

/**
 * Hitting the streets: pick a district of the city you are in and walk. Each walk costs a little energy and turns up
 * one encounter, with two to four things to do about it.
 *
 * The encounters are words, not code: engine/streets/*.php. Each looks like this.
 *
 *     # id | Title | at=docks,back by=dusk,night lv=3- heat=1-3 city=river mem=cat:knew nomem=news meet=doc need=car fig=man
 *     The scene, in two or three sentences. {city} is the city's name.
 *     > What you do | agility 60 need:weapon cost:0.5 | m1.5 h4 f:cat=knew | hp-8 j3
 *     + what happens if it works
 *     - what happens if it does not (not needed when the odds are 100)
 *
 * When it can happen: `at` a district or any; `by` dawn, day, dusk or night; `lv` and `heat` a range (3-, -4, 2-5);
 * `wx` a sky (engine/mods/Weather.php): clear, cloud, rain, storm, fog, snow, heat, or a rare one by name;
 * `city` a kind of city (streets_traits), or one city by its number; `mem` something you did before; `meet` a contact not met yet; `need` something
 * you have. `fig` is what stands in the street in the drawing.
 * What a choice asks: a battle stat and the odds, need: car, weapon, armour, food (which is used up), gang, or a
 * contact with their trust (need:quill:2), and cost in units of money.
 * What it does: m money, in units (see streets_unit); x extra EXP; h heat; hp percent of health; e, b percent of
 * energy or brave; j minutes in jail; i:weapon, i:armour, i:food, i:any an item; c:doc meets a contact; f:cat=knew
 * remembers something for later; go:heist.php a link, shown only if that page is installed.
 *
 * A CITY'S OWN. engine/streets/city-9.php is the street life of city 9 and of nowhere else: every encounter in it has city=9 without
 * saying so. Above them it has the city's own words for its districts, and its faces, who stay where they are:
 *
 *     = docks | The Staithes | Coal down the chute, into the boats, and into everything else.
 *     @ canary | Dilys Pugh | cage | Looks after the canaries. Has never lost one
 *
 * and an encounter says whose it is with face=canary. Whoever you have dealt with is written down (v4_street_faces) and shown on the page.
 * What you did is remembered with the city it was in, so nobody you helped in one place turns up in another; a memory from before that
 * was kept has no city, and holds anywhere. No line may name its city: the owner may have renamed it. A city the owner has added has no
 * file, and has the encounters that suit anywhere.
 *
 * MONEY. One unit is what a walk is meant to be worth: MCC_STREETS_SHARE percent of what the same share of a bar of
 * brave earns in crimes, by the yardstick in engine/mods/Heist.php ($80 + $4 a level for a point of brave). A full
 * bar of energy is MCC_STREETS_WALKS walks. `php tools/dev/roam_money.php` works out what the encounters come to.
 */
const MCC_STREETS_WALKS = 12;                        // walks in a full bar of energy
const MCC_STREETS_SHARE = 85;
const MCC_STREETS_DAY = 48;                          // units of money that can be made in a day; after that a walk is only a walk
const MCC_STREETS_LUCK = [80, 120];                  // percent, on every sum of money
const MCC_STREETS_RECENT = 70;                       // encounters remembered as recent: none of these comes back while there is another
const MCC_STREETS_LATER = 4;                         // walks before somebody you dealt with can turn up again
const MCC_STREETS_KESTREL = 6;                       // points on agility while Kestrel's chalk marks last
const MCC_STREETS_CITIES = 14;                       // cities with a street life of their own: engine/streets/city-1.php and on
const MCC_STREETS_LOCAL = [16, 24];                  // how likely one of the city's own is beside an ordinary 2, and one who has met you before
const MCC_STREETS_FILES = ['docks', 'downtown', 'market', 'strip', 'yard', 'back', 'anywhere', 'weather'];
const MCC_STREETS_DISTRICTS = ['docks' => ['The Docks', 'Ships, crates, and men paid not to look in them.'], 'downtown' => ['Downtown', 'Good suits. Better locks.'], 'market' => ['The Market', 'Everything is for sale, some of it twice.'],
    'strip' => ['The Strip', 'Lights, cards, and people who will be sorry tomorrow.'], 'yard' => ['The Yard', 'Hard people, getting harder.'], 'back' => ['Back Streets', 'Nobody saw anything. Ask anybody.']];
/** What a tip's link says. */
const MCC_STREETS_GO = ['heist.php' => 'Take it to a crew', 'motors.php' => 'Go to the Lock-up', 'still.php' => 'See about a still', 'island.php' => 'See what is flying in', 'trade.php' => 'See the Trading Post', 'stocks.php' => 'Look at the prices', 'wire.php' => 'Read the news',
    'lottery.php' => 'Buy a ticket', 'bank.php' => 'Find the bank', 'estate.php' => 'Look at rooms', 'under.php' => 'Go down there'];

/** Read one of the files in engine/streets/ into [id => ['title', 'text', 'ways' => [...], and what its heading says]]. */
function streets_parse(string $file): array
{
    $out = [];
    $id = '';
    $own = str_starts_with($file, 'city-') ? ['city' => substr($file, 5)] : [];
    foreach (preg_split('/\R/', (string)require dirname(__DIR__) . "/streets/{$file}.php") as $line) {
        if ($line === '' || ($own && ($line[0] === '=' || $line[0] === '@'))) {      // the districts and the faces: streets_town()
            continue;
        }
        if ($line[0] === '#') {
            [$id, $title, $tags] = array_map('trim', explode('|', substr($line, 1))) + ['', '', ''];
            $out[$id] = ['title' => $title, 'text' => '', 'ways' => []] + $own;
            foreach (array_filter(explode(' ', $tags)) as $t) {
                [$k, $v] = explode('=', $t, 2);
                $out[$id][$k] = in_array($k, ['at', 'by', 'wx'], true) ? explode(',', $v) : (in_array($k, ['lv', 'heat'], true) ? streets_range($v) : $v);
            }
        } elseif ($line[0] === '>') {
            [$label, $ask, $f2, $f3] = array_map('trim', explode('|', substr($line, 1))) + ['', '', '', ''];
            $way = ['label' => $label, 'stat' => '', 'odds' => 100, 'cost' => 0.0, 'need' => [], 'f2' => $f2, 'f3' => $f3, 'win' => '', 'lose' => ''];
            foreach (explode(' ', $ask) as $t) {
                if (is_numeric($t)) {
                    $way['odds'] = (int)$t;
                } elseif (str_starts_with($t, 'cost:')) {
                    $way['cost'] = (float)substr($t, 5);
                } elseif (str_starts_with($t, 'need:') || str_starts_with($t, 'know:')) {
                    $way['need'] = explode(':', substr($t, 5)) + ['', '1'];
                } else {
                    $way['stat'] = $t;
                }
            }
            $out[$id]['ways'][chr(97 + count($out[$id]['ways']))] = $way;
        } elseif ($line[0] === '+' || $line[0] === '-') {
            $out[$id]['ways'][array_key_last($out[$id]['ways'])][$line[0] === '+' ? 'win' : 'lose'] = trim(substr($line, 1));
        } else {
            $out[$id]['text'] = trim($out[$id]['text'] . ' ' . $line);
        }
    }
    return $out;
}

/** '3-' => [3, 999], '-4' => [0, 4], '2-5' => [2, 5]. */
function streets_range(string $v): array
{
    [$a, $b] = explode('-', $v, 2);
    return [$a === '' ? 0 : (int)$a, $b === '' ? 999 : (int)$b];
}

/** What a choice does, from its short form: ['m' => 1.5, 'h' => 4, 'f' => ['cat', 'knew'], 'c' => 'doc', 'i' => 'any', 'go' => ['heist.php']]. */
function streets_effects(string $short): array
{
    $out = ['go' => []];
    foreach (array_filter(explode(' ', $short)) as $t) {
        if (str_starts_with($t, 'go:')) {
            $out['go'][] = substr($t, 3);
        } elseif (str_starts_with($t, 'f:')) {
            $out['f'] = explode('=', substr($t, 2), 2);
        } elseif (str_starts_with($t, 'c:') || str_starts_with($t, 'i:')) {
            $out[$t[0]] = substr($t, 2);
        } elseif (preg_match('/^(hp|m|x|h|j|e|b)(-?[\d.]+)$/', $t, $m)) {
            $out[$m[1]] = (float)$m[2];
        } else {
            throw new InvalidArgumentException("Not something that can happen in the street: {$t}");
        }
    }
    return $out;
}

/** Every encounter: [id => entry]. Read from the files once for each page that wants them. */
function streets_book(): array
{
    return once('streets_book', fn (): array => array_merge(...array_map('streets_parse', [...MCC_STREETS_FILES, ...array_map(fn (int $n): string => "city-{$n}", range(1, MCC_STREETS_CITIES))])));
}

/**
 * What a city calls its districts, and who is to be met in them: ['places' => [district => [name, line]], 'faces' => [id => ['name', 'fig',
 * 'is', 'at' => districts, 'mem' => what they remember a player by]]]. Every district is there; a city without a file has the usual words and no faces.
 */
function streets_town(int $city): array
{
    return once("streets_town_{$city}", function () use ($city): array {
        $out = ['places' => MCC_STREETS_DISTRICTS, 'faces' => []];
        if ($city < 1 || $city > MCC_STREETS_CITIES) {
            return $out;
        }
        foreach (preg_split('/\R/', (string)require dirname(__DIR__) . "/streets/city-{$city}.php") as $line) {
            $p = array_map('trim', explode('|', substr($line, 1)));
            if ($line !== '' && $line[0] === '=') {
                $out['places'][$p[0]] = [$p[1], $p[2]];
            } elseif ($line !== '' && $line[0] === '@') {
                $out['faces'][$p[0]] = ['name' => $p[1], 'fig' => $p[2], 'is' => $p[3], 'at' => [], 'mem' => ''];
            }
        }
        foreach (streets_own($city) as $e) {
            if (isset($e['face'])) {
                if (isset($e['mem'])) {
                    $out['faces'][$e['face']]['mem'] = strtok($e['mem'], ':');
                } else {
                    $out['faces'][$e['face']]['at'] = $e['at'];
                }
            }
        }
        return $out;
    });
}

/** The encounters of one city's own file: [id => entry]. For pages that want only these, and not the whole book. */
function streets_own(int $city): array
{
    return once("streets_own_{$city}", fn (): array => $city >= 1 && $city <= MCC_STREETS_CITIES ? streets_parse("city-{$city}") : []);
}

/** Which of a city's faces a player has dealt with: [face => when]. */
function streets_met(int $userid, int $city): array
{
    global $db;
    return array_map('intval', array_column($db->all('SELECT `face`, `at` FROM `v4_street_faces` WHERE `userid` = ? AND `city` = ?', [$userid, $city]), 'at', 'face'));
}

/** Who has something more to say to a player: [city => [face, ...]], from what the streets remember. What a city's own remember begins with c and its number. */
function streets_waiting(array $memory): array
{
    $out = [];
    foreach ($memory as $key => $kept) {
        if (!is_array($kept) || in_array($kept[0] ?? '', ['', 'done', 'friend'], true) || !preg_match('/^c(\d{1,3})[a-z]/', (string)$key, $m)) {
            continue;
        }
        foreach (streets_own((int)$m[1]) as $e) {
            if (isset($e['face']) && ($e['mem'] ?? '') === "{$key}:{$kept[0]}") {
                $out[(int)$m[1]][] = $e['face'];
            }
        }
    }
    return $out;
}

// ---- the sums

/** What one walk is meant to earn at a level, in money. */
function streets_unit(int $level): float
{
    return (3 + 2 * $level) * (80 + 4 * $level) * MCC_STREETS_SHARE / 100 / MCC_STREETS_WALKS;
}

function streets_cost(int $maxenergy): int
{
    return max(1, (int)ceil($maxenergy / MCC_STREETS_WALKS));
}

function streets_price(int $level, float $units): int
{
    return max(5, (int)round(streets_unit($level) * $units / 5) * 5);
}

/** Points a battle stat is worth, from how it compares with what is usual at that level. */
function streets_skill(float $stat, int $level): int
{
    $usual = 10 * max(1, $level) ** 1.5;
    return max(-8, min(12, (int)round(12 * log10(max(1.0, $stat) / $usual))));
}

/** What a choice comes to on average, in units, for somebody ordinary: ['money', 'all' => with what else it gives and costs]. */
function streets_worth(array $way): array
{
    $p = min(100, $way['odds']) / 100;
    $sum = fn (array $f): array => [($f['m'] ?? 0) + 0.0, ($f['m'] ?? 0) + (isset($f['i']) ? 2 : 0) + ($f['x'] ?? 0) * 0.12 + ($f['hp'] ?? 0) / 40 - ($f['j'] ?? 0) * 0.15 - ($f['h'] ?? 0) * 0.015];
    $win = $sum(streets_effects($way['f2']));
    $lose = $p < 1 ? $sum(streets_effects($way['f3'])) : [0, 0];
    return ['money' => $p * $win[0] + (1 - $p) * $lose[0] - $way['cost'], 'all' => $p * $win[1] + (1 - $p) * $lose[1] - $way['cost']];
}

// ---- the player

/** The player as the streets and a chase need them, with whole numbers where they belong. */
function streets_player(int $userid, bool $lock = false): array
{
    global $db;
    $r = $db->row('SELECT `u`.`userid`, `level`, `money`, `energy`, `maxenergy`, `brave`, `maxbrave`, `hp`, `maxhp`, `jail`, `hospital`, `location`, `gang`, `equip_primary`, `equip_secondary`, `equip_armor`, `strength`, `agility`, `guard`, `labour`, `IQ`
                   FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]);
    foreach ($r as $k => $v) {
        $r[$k] = in_array($k, ['strength', 'agility', 'guard', 'labour', 'IQ'], true) ? (float)$v : (int)$v;
    }
    return $r;
}

/** The player's row for the streets. */
function streets_state(int $userid, bool $lock = false): array
{
    global $db;
    if ($lock) {
        $db->run("INSERT IGNORE INTO `v4_streets` (`userid`, `seen`, `memory`) VALUES (?, '[]', '{}')", [$userid]);
    }
    $r = $db->row('SELECT * FROM `v4_streets` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid])
        ?? ['district' => '', 'enc' => '', 'city' => 0, 'seq' => 0, 'day' => '', 'took' => 0, 'steps' => 0, 'seen' => '[]', 'memory' => '{}'];
    foreach (['city', 'seq', 'took', 'steps'] as $k) {
        $r[$k] = (int)$r[$k];
    }
    $r['took'] = $r['day'] === date('Y-m-d') ? $r['took'] : 0;
    $r['seen'] = json_decode((string)$r['seen'], true) ?: [];
    $r['memory'] = json_decode((string)$r['memory'], true) ?: [];
    if (!isset(streets_book()[$r['enc']])) {
        $r['enc'] = '';                              // an encounter that has since been taken out of the book
    }
    return $r;
}

/** What kind of city it is, from the same sums the map and the skyline are drawn with. */
function streets_traits(int $city): array
{
    return [city_layout($city)['river'] ? 'river' : 'coast', ['towers', 'docks', 'oldtown', 'factories', 'hills'][max(0, $city - 1) % 5]];
}

/** Everything a choice may depend on. $me is from streets_player(). */
function streets_about(array $me, array $state): array
{
    global $db;
    $id = (int)$me['userid'];
    return ['level' => (int)$me['level'], 'heat' => heat_facts($id)['level'], 'phase' => art_phase(), 'wx' => array_values(array_intersect_key(weather_at((int)$me['location']), ['key' => 1, 'as' => 1])), 'city' => [...streets_traits((int)$me['location']), (string)$me['location']], 'memory' => $state['memory'], 'steps' => $state['steps'],
        'contacts' => phone_contacts($id),
        'has' => ['car' => chase_ride($id) !== '', 'weapon' => $me['equip_primary'] > 0 || $me['equip_secondary'] > 0, 'armour' => $me['equip_armor'] > 0, 'gang' => $me['gang'] > 0,
            'food' => $db->row('SELECT `i`.`itmid`, `i`.`itmname` FROM `inventory` AS `v` INNER JOIN `items` AS `i` ON `i`.`itmid` = `v`.`inv_itemid` INNER JOIN `itemtypes` AS `t` ON `t`.`itmtypeid` = `i`.`itmtype`
                                WHERE `v`.`inv_userid` = ? AND `t`.`itmtypename` LIKE \'%food%\' AND `i`.`effect1_on` = 1 ORDER BY `i`.`itmsellprice`, `i`.`itmid` LIMIT 1', [$id])]];
}

/** Whether an encounter can happen now, to this player, here. */
function streets_fits(array $enc, string $district, array $about): bool
{
    $between = fn (string $k, int $n): bool => !isset($enc[$k]) || ($n >= $enc[$k][0] && $n <= $enc[$k][1]);
    if (!array_intersect([$district, 'any'], $enc['at']) || (isset($enc['by']) && !in_array($about['phase'], $enc['by'], true)) || (isset($enc['wx']) && !array_intersect($enc['wx'], $about['wx'])) || !$between('lv', $about['level']) || !$between('heat', $about['heat'])
        || (isset($enc['city']) && !in_array($enc['city'], $about['city'], true)) || (isset($enc['meet']) && isset($about['contacts'][$enc['meet']])) || (isset($enc['need']) && !$about['has'][$enc['need']])) {
        return false;
    }
    if (isset($enc['nomem']) && isset($about['memory'][$enc['nomem']])) {
        return false;
    }
    if (isset($enc['mem'])) {
        [$what, $value] = explode(':', $enc['mem']);
        $kept = $about['memory'][$what] ?? null;
        if (isset($kept[2]) && !in_array((string)$kept[2], $about['city'], true) && isset(city_names()[(int)$kept[2]])) {
            return false;                            // they live in the city where you met them, for as long as there is one
        }
        return $kept !== null && $kept[0] === $value && $about['steps'] >= $kept[1] + MCC_STREETS_LATER;
    }
    foreach ($enc['ways'] as $w) {                   // nobody is met for the first time twice while there is unfinished business
        foreach ([$w['f2'], $w['f3']] as $short) {
            if (preg_match('/f:(\w+)=/', $short, $m) && !in_array($about['memory'][$m[1]][0] ?? 'done', ['done', 'friend'], true)) {
                return false;
            }
        }
    }
    return true;
}

/** How likely one encounter is beside another that fits. */
function streets_weight(array $e): int
{
    return isset($e['city'], $e['face']) ? MCC_STREETS_LOCAL[isset($e['mem']) ? 1 : 0] : (isset($e['mem']) ? 6 : (isset($e['meet']) || isset($e['wx']) ? 4 : ($e['at'] === ['any'] ? 1 : 2)));
}

/**
 * Which encounter comes next. Nothing seen lately is drawn while anything else fits; if everything has been, the one
 * seen longest ago comes round again. Unfinished business and new faces are likelier than a stranger, and the city's own are likeliest.
 */
function streets_draw(string $district, array $about, array $seen): string
{
    $book = streets_book();
    $fits = array_keys(array_filter($book, fn (array $e): bool => streets_fits($e, $district, $about)));
    $fresh = array_values(array_diff($fits, $seen));
    if (!$fresh) {
        foreach ($seen as $id) {                     // oldest first
            if (in_array($id, $fits, true)) {
                return $id;
            }
        }
    }
    $bag = [];
    foreach ($fresh as $id) {
        $e = $book[$id];
        array_push($bag, ...array_fill(0, streets_weight($e), $id));
    }
    return $bag ? $bag[random_int(0, count($bag) - 1)] : '';
}

/** Go for a walk. Null, or why not. If something is still in front of the player nothing is spent and they go back to it. */
function streets_walk(int $userid, string $district): ?string
{
    global $db;
    if (!isset(MCC_STREETS_DISTRICTS[$district])) {
        return 'There is no such part of town.';
    }
    $went = false;
    $why = $db->transaction(function () use ($db, $userid, $district, &$went): ?string {
        $me = streets_player($userid, true);
        if ($me['jail'] > 0 || $me['hospital'] > 0) {
            return 'You are going nowhere.';
        }
        $s = streets_state($userid, true);
        if ($s['enc'] !== '' && $s['city'] === $me['location']) {
            return null;
        }
        if (!bar_spend($userid, 'energy', streets_cost($me['maxenergy']))) {
            return 'Your feet have had enough. A walk costs ' . streets_cost($me['maxenergy']) . ' energy, and it comes back every five minutes.';
        }
        $s['steps']++;
        $enc = streets_draw($district, streets_about($me, $s), $s['seen']);
        $seen = array_values(array_diff($s['seen'], [$enc]));
        $seen[] = $enc;
        $db->exec('UPDATE `v4_streets` SET `district` = ?, `enc` = ?, `city` = ?, `seq` = `seq` + 1, `steps` = ?, `seen` = ? WHERE `userid` = ?',
            [$district, $enc, $me['location'], $s['steps'], json_encode(array_slice($seen, -MCC_STREETS_RECENT)), $userid]);
        $went = true;
        return null;
    });
    if ($went) {
        phone_count($userid, 'walk_' . $district, 1);
    }
    return $why;
}

/** How a choice stands for this player: ['chance', 'cost' => money, 'why' => what is missing or '']. */
function streets_odds(array $way, array $me, array $about): array
{
    $n = $way['odds'];
    if ($n < 100) {
        $n += $way['stat'] === '' ? 0 : streets_skill((float)$me[$way['stat']], $about['level']);
        $n += $way['stat'] === 'agility' && heat_boon((int)$me['userid'], 'kestrel') ? MCC_STREETS_KESTREL : 0;
        $n = max(10, min(95, $n));
    }
    $cost = $way['cost'] > 0 ? streets_price($about['level'], $way['cost']) : 0;
    $why = $cost > (int)$me['money'] ? 'You are short' : '';
    if ($way['need']) {
        [$what, $trust] = $way['need'];
        if (isset($about['has'][$what]) || $what === 'food') {
            $why = $about['has'][$what] ? $why : ['car' => 'You need a car', 'weapon' => 'You need a weapon in your hand', 'armour' => 'You need something to take off', 'gang' => 'You need a gang', 'food' => 'You need something to eat on you'][$what];
        } else {
            $name = phone_book()[$what]['name'];
            $why = ($about['contacts'][$what]['trust'] ?? 0) >= (int)$trust ? $why : (isset($about['contacts'][$what]) ? "{$name} does not know you well enough" : 'You do not know the right person');
        }
    }
    return ['chance' => $n, 'cost' => $cost, 'why' => $why];
}

/**
 * Do something about it. Returns ['why' => reason nothing happened] or what happened: 'enc', 'way', 'ok', 'chance',
 * 'text', 'gains' (for play_outcome), 'go' (pages), 'met' (a contact), 'full' (no more money today), 'heat', and 'face',
 * one of the city's own if this was the first time they had anything to do with each other.
 * $seq is the encounter the player was looking at: it is answered once, whatever arrives.
 */
function streets_choose(int $userid, int $seq, string $key): array
{
    global $db;
    $out = $db->transaction(function () use ($db, $userid, $seq, $key): array {
        $me = streets_player($userid, true);
        $s = streets_state($userid, true);
        $enc = streets_book()[$s['enc']] ?? null;
        if ($enc === null || $s['seq'] !== $seq || $s['city'] !== $me['location']) {
            return ['why' => 'That moment has passed.'];
        }
        if ($me['jail'] > 0 || $me['hospital'] > 0) {
            return ['why' => 'You are going nowhere.'];
        }
        $way = $enc['ways'][$key] ?? null;
        if ($way === null) {
            return ['why' => 'That is not something you can do here.'];
        }
        $about = streets_about($me, $s);
        $odds = streets_odds($way, $me, $about);
        if ($odds['why'] !== '') {
            return ['why' => $odds['why'] . '.'];
        }
        if (($odds['cost'] > 0 && !wallet_take($userid, 'money', $odds['cost'])) || (($way['need'][0] ?? '') === 'food' && !item_take($userid, (int)$about['has']['food']['itmid'], 1))) {
            throw new RuntimeException('The street changed its mind.');      // the player's row is locked, so this cannot happen
        }
        $ok = random_int(1, 100) <= $odds['chance'];
        $face = isset($enc['face']) && $db->exec('INSERT IGNORE INTO `v4_street_faces` (`userid`, `city`, `face`, `at`) VALUES (?, ?, ?, ?)', [$userid, (int)$enc['city'], $enc['face'], time()]) === 1 ? $enc['face'] : '';
        return ['why' => '', 'face' => $face, 'enc' => $s['enc'], 'way' => $key, 'ok' => $ok, 'chance' => $odds['chance'], 'cost' => $odds['cost'], 'text' => $ok ? $way['win'] : $way['lose']]
            + streets_happen($me, $s, streets_effects($ok ? $way['f2'] : $way['f3']), $ok, $enc['title']);
    });
    if ($out['why'] === '') {
        progress_add($userid, 'encounters');
        heat_forget($userid);
        if ($out['heat'] > 0) {
            heat_add($userid, $out['heat'], 'were seen in ' . MCC_STREETS_DISTRICTS[$out['district']][0] . ': ' . strtolower($out['title'][0]) . substr($out['title'], 1));
        } else {
            heat_cool($userid, -$out['heat']);
        }
        if ($out['met'] !== '') {
            phone_meet($userid, $out['met']);
        }
    }
    return $out;
}

/** Carry out what a choice does. The player and their row for the streets are locked by the caller. */
function streets_happen(array $me, array $s, array $f, bool $ok, string $title): array
{
    global $db;
    $userid = (int)$me['userid'];
    $level = (int)$me['level'];
    $unit = streets_unit($level);
    $gains = [];
    $full = false;
    $units = $f['m'] ?? 0;
    if (isset($f['i'])) {
        $item = streets_item($f['i'], $level);
        if ($item === null) {
            $units += 1.5;                           // nothing like that is sold in this game, or not at this level: its price instead
        } else {
            item_add($userid, $item['id'], 1);
            $gains['item'] = $item['name'];
        }
    }
    $took = $s['took'];
    if ($units > 0) {
        $left = max(0, (int)(streets_unit($level) * MCC_STREETS_DAY) - $took);
        $sum = max(1, (int)round($unit * $units * random_int(...MCC_STREETS_LUCK) / 100));
        $full = $left < $sum;
        $sum = min($sum, $left);
        $took += $sum;                               // the cap is on the sum before bonuses, so a bonus is never wasted
        $gains['money'] = (int)bonus_apply($sum, $userid, 'crime_pay');
        wallet_give($userid, 'money', $gains['money']);
    } elseif ($units < 0) {
        $gains['money'] = -min((int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$userid]), streets_price($level, -$units));
        wallet_take($userid, 'money', -$gains['money']);
    }
    $gains['exp'] = (int)bonus_apply(max(1, (int)round($unit / 8 * (($ok ? 0.8 : 0.3) + ($f['x'] ?? 0) * 0.35))), $userid, 'exp_gain');
    $gains['energy'] = min((int)$me['maxenergy'] - (int)$db->value('SELECT `energy` FROM `users` WHERE `userid` = ?', [$userid]), (int)round((int)$me['maxenergy'] * ($f['e'] ?? 0) / 100));
    $gains['energy'] = max(0, $gains['energy']);
    $gains['brave'] = max(0, min((int)$me['maxbrave'] - (int)$me['brave'], (int)ceil((int)$me['maxbrave'] * ($f['b'] ?? 0) / 100)));
    $hp = (int)round((int)$me['maxhp'] * ($f['hp'] ?? 0) / 100);
    $gains['hp'] = $hp >= 0 ? max(0, min($hp, (int)$me['maxhp'] - (int)$me['hp'])) : -min(-$hp, max(0, (int)$me['hp'] - 1));
    $heat = (int)($f['h'] ?? 0);
    $gains['jail'] = 0;
    if (($f['j'] ?? 0) > 0) {
        if ($level < MCC_CHASE_LEVEL) {
            $heat += 5;                              // a newcomer is let off with a talking-to
        } else {
            $gains['jail'] = max(1, (int)bonus_apply((int)$f['j'], $userid, 'jail_time'));
        }
    }
    $db->exec('UPDATE `users` SET `exp` = `exp` + ?, `energy` = `energy` + ?, `brave` = `brave` + ?, `hp` = `hp` + ?, `jail` = GREATEST(`jail`, ?)' . ($gains['jail'] > 0 ? ', `jail_reason` = \'Picked up in the street\'' : '') . ' WHERE `userid` = ?',
        [$gains['exp'], $gains['energy'], $gains['brave'], $gains['hp'], $gains['jail'], $userid]);
    $memory = $s['memory'];
    if (isset($f['f'])) {
        $memory[$f['f'][0]] = [$f['f'][1], $s['steps'], (int)$me['location']];
    }
    $db->exec("UPDATE `v4_streets` SET `enc` = '', `day` = ?, `took` = ?, `memory` = ? WHERE `userid` = ?", [date('Y-m-d'), $took, json_encode((object)$memory), $userid]);
    return ['gains' => $gains, 'go' => array_values(array_filter($f['go'], 'city_page_exists')), 'met' => $f['c'] ?? '', 'full' => $full, 'heat' => $heat, 'district' => $s['district'], 'title' => $title];
}

/** Something a player of this level might come by, from what shops in this game sell: ['id', 'name'], or null. $kind: weapon, armour, food or any. */
function streets_item(string $kind, int $level): ?array
{
    global $db;
    $where = ['weapon' => '`i`.`weapon` > 0', 'armour' => '`i`.`armor` > 0', 'food' => "`t`.`itmtypename` LIKE '%food%'", 'any' => '1 = 1'][$kind];
    $found = $db->all("SELECT `i`.`itmid` AS `id`, `i`.`itmname` AS `name` FROM `items` AS `i` INNER JOIN `itemtypes` AS `t` ON `t`.`itmtypeid` = `i`.`itmtype`
                       WHERE `i`.`itmbuyable` = 1 AND `i`.`itmsellprice` BETWEEN 1 AND ? AND {$where} ORDER BY `i`.`itmsellprice` DESC, `i`.`itmid` LIMIT 8", [(int)(streets_unit($level) * 3 + 60)]);
    if (!$found) {
        return null;
    }
    $one = $found[random_int(0, count($found) - 1)];
    return ['id' => (int)$one['id'], 'name' => (string)$one['name']];
}

/** The words of an encounter, ready to print. */
function streets_say(string $text, int $city): string
{
    return e(str_replace('{city}', city_name($city), $text));
}
