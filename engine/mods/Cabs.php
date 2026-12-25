<?php
declare(strict_types=1);

/**
 * LMCodes: cabs. A player hails one off the rank, names a district, and is driven there by somebody (taxi.php). Driving one
 * for a shift is in engine/mods/CabShift.php, the drawings are in engine/mods/CabsArt.php, and the words in engine/cabs/.
 *
 * A ride is four exchanges: something is said, something happens, it is paid for, and there are the doors. What happens in
 * the middle is a part of the driver's own story (one a day from each of them, six in all), a favour they want done, or
 * something in the road. Which it is, and every line of it, is settled when the cab is hailed and kept in the player's row,
 * so that looking at the page again changes nothing.
 *
 * The drivers remember. Liking goes up and down with what is said, a grudge wears off by itself, and somebody who has heard
 * a story to its end rides at half fare with that driver for good.
 *
 * WHAT IT IS WORTH. The fare leaves the game. Against it a driver may pass something on: MCC_CABS_TIPS times a day at most,
 * always true when it is said, and always a thing that a page of the game would show anybody who went and looked. Nothing
 * here may ever be about another player, or be anything that is sold or hidden elsewhere (Tracks, Secrets, Spies, the
 * forecast, a train's cargo, what is in a ship). A driver who likes you may also do you a small good turn for a few hours,
 * once a day, which goes through engine/Bonus.php; and once a day a favour done for a driver can pay a little.
 */
const MCC_CABS_RIDES = 6;                      // in a day
const MCC_CABS_TIPS = 3;
const MCC_CABS_JOBS = 1;
const MCC_CABS_GIFTS = 1;
const MCC_CABS_COOLS = 1;                      // rides in a day on which losing somebody takes heat off
const MCC_CABS_RANK = 3;                       // cabs on a rank...
const MCC_CABS_RANK_HOURS = 3;                 // ...and how long before others are
const MCC_CABS_FARE = [0.08, 0.04];            // percent of an ordinary day: to get in, and for each district there is to cross
const MCC_CABS_COLD = 1.5;                     // times the fare, from somebody with a grudge
const MCC_CABS_GRUDGE = -12;                   // liking at which it is one. It wears off by MCC_CABS_FORGIVE a day
const MCC_CABS_FORGIVE = 2;
const MCC_CABS_FRIEND = 30;                    // liking at which they start to do things for you
const MCC_CABS_PART = 5;                       // liking wanted for each part of a story already heard
const MCC_CABS_JOB = 0.6;                      // percent of an ordinary day, for a favour done
const MCC_CABS_CHANCE = ['job' => 35, 'gift' => 40, 'road' => 65];      // percent: that a favour is asked, that a friend does you a good turn, that it is the police when they want you
const MCC_CABS_PAY = [                         // what to give on top: words, percent of an ordinary day, percent chance that they talk, liking, the least it can be
    'a' => ['Give them something handsome', 0.10, 80, 3, 10],
    'b' => ['Round it up', 0.03, 45, 1, 5],
    'c' => ['Count out the exact fare', 0.0, 15, -2, 0],
];
const MCC_CABS_TERMS = [[60, 'Would wait for you with the engine running'], [30, 'Looks out for you'], [12, 'Pleased to see you'], [0, 'Knows your face'], [-11, 'Has not made up their mind'], [-999, 'Remembers what you did']];
/** What a driver may hear about, and which pages it would be seen on. Each is a function cab_tip_<name>(). */
const MCC_CABS_HEARS = ['crime' => 'jobs that are going', 'shares' => 'the price of things', 'ship' => 'the docks', 'heap' => 'the Tip', 'wanted' => 'wanted faces', 'race' => 'the races', 'event' => 'what is on', 'train' => 'the trains'];

/** @return array the drivers by key, each with everything engine/cabs/drivers.php says about them. */
function cab_drivers(): array
{
    static $all = null;
    if ($all !== null) {
        return $all;
    }
    $all = [];
    $who = '';
    foreach (explode("\n", require dirname(__DIR__) . '/cabs/drivers.php') as $line) {
        if ($line === '') {
            continue;
        }
        $f = array_map('trim', explode('|', substr($line, 1)));
        switch ($line[0]) {
            case '@':
                [$who, $name, $plate, $hours, $hears, $gift, $charm, $back] = $f;
                [$kind, $by, $for] = explode(' ', $gift);
                $all[$who] = ['name' => $name, 'first' => str_starts_with($name, 'Mr ') ? $name : strtok($name, ' '), 'plate' => (int)$plate, 'hours' => explode(',', $hours), 'hears' => explode(',', $hears),
                    'gift' => [$kind, (int)$by, (int)$for], 'charm' => $charm, 'back' => explode(' ', $back), 'is' => '', 'gives' => '', 'ways' => [], 'says' => [], 'starts' => [], 'parts' => []];
                break;
            case '=': $all[$who]['is'] = $f[0]; break;
            case '+': $all[$who]['gives'] = $f[0]; break;
            case '~': $all[$who]['ways'][$f[0]][] = [(int)$f[1], $f[2]]; break;
            case '!': $all[$who]['starts'][] = $f[0]; break;
            case '#': $all[$who]['parts'][] = ['title' => $f[0], 'text' => '', 'ways' => []]; break;
            case '>': $all[$who]['parts'][count($all[$who]['parts']) - 1]['ways'][] = [$f[0], (int)$f[1], $f[2]]; break;
            case '"':
                if (count($all[$who]['parts']) === 0) {
                    $all[$who]['says'][] = $f;
                    break;
                }
                // no break: a part of a story that begins with somebody speaking
            default:
                $all[$who]['parts'][count($all[$who]['parts']) - 1]['text'] .= $line;
        }
    }
    return $all;
}

/** What engine/cabs/road.php holds: ['ways' => manner => [lines], 'road' => id => event, 'jobs' => id => event, 'fares' => id => somebody who wants a cab]. */
function cab_road(): array
{
    static $all = null;
    if ($all !== null) {
        return $all;
    }
    $all = ['ways' => [], 'road' => [], 'jobs' => [], 'fares' => []];
    $in = '';
    $id = '';
    foreach (explode("\n", require dirname(__DIR__) . '/cabs/road.php') as $line) {
        if ($line === '') {
            continue;
        }
        $f = array_map('trim', explode('|', substr($line, 1)));
        if ($line[0] === '~') {
            $all['ways'][$f[0]][] = $f[1];
        } elseif ($line[0] === '#') {
            [$in, $id] = ['road', $f[0]];
            $all[$in][$id] = ['when' => explode(',', $f[1]), 'title' => $f[2], 'text' => '', 'ways' => []];
        } elseif ($line[0] === '*') {
            [$in, $id] = ['jobs', $f[0]];
            $all[$in][$id] = ['title' => $f[1], 'text' => '', 'ways' => []];
        } elseif ($line[0] === '%') {
            [$in, $id] = ['fares', $f[0]];
            $look = ['wear' => []];
            foreach (explode(' ', $f[2]) as $w) {
                [$k, $v] = explode('=', $w) + [1 => null];
                if ($v !== null && !in_array($k, ['neck', 'ears'], true)) {
                    $look[$k] = $v;
                } else {
                    $look['wear'][$v !== null ? $k : MCC_CLOTHES[$k][0]] = $v ?? $k;
                }
            }
            $all[$in][$id] = ['risk' => (int)$f[1], 'look' => $look, 'text' => '', 'says' => '', 'ways' => []];
        } elseif ($line[0] === '>') {
            $all[$in][$id]['ways'][] = $f;
        } elseif ($in === 'fares' && $line[0] === '"') {
            $all[$in][$id]['says'] = trim(substr($line, 1));
        } else {
            $all[$in][$id]['text'] .= $line;
        }
    }
    return $all;
}

/** What each driver looks like. The rest of them (engine/Person.php) is worked out from the plate. */
function cab_face(string $who): array
{
    return person_clean([
        'coker' => ['skin' => 'rose', 'age' => 'old', 'build' => 'heavy', 'shape' => 'round', 'eyes' => 'calm', 'iris' => 'blue', 'brow' => 'soft', 'nose' => 'broad', 'mouth' => 'smile', 'hair' => 'receding', 'tint' => 'white', 'beard' => 'walrus', 'wear' => ['hat' => 'cap_grey', 'coat' => 'cardigan_green']],
        'pilar' => ['skin' => 'olive', 'age' => 'grown', 'build' => 'slim', 'shape' => 'sharp', 'eyes' => 'narrow', 'iris' => 'brown', 'brow' => 'arched', 'nose' => 'hooked', 'mouth' => 'smirk', 'hair' => 'crop', 'tint' => 'jet', 'scar' => 'brow', 'wear' => ['coat' => 'jacket_leather']],
        'nesh' => ['skin' => 'fair', 'age' => 'worn', 'build' => 'slim', 'shape' => 'long', 'eyes' => 'wide', 'iris' => 'grey', 'brow' => 'raised', 'nose' => 'narrow', 'mouth' => 'thin', 'hair' => 'side', 'tint' => 'steel', 'specs' => 'round', 'wear' => ['hat' => 'fedora_grey', 'coat' => 'vest_brown', 'shirt' => 'tie_green']],
        'gaunt' => ['skin' => 'porcelain', 'age' => 'old', 'build' => 'broad', 'shape' => 'square', 'eyes' => 'hooded', 'iris' => 'grey', 'brow' => 'stern', 'nose' => 'straight', 'mouth' => 'down', 'hair' => 'bun', 'tint' => 'steel', 'wear' => ['coat' => 'over_black']],
        'wilf' => ['skin' => 'fair', 'age' => 'young', 'build' => 'slim', 'shape' => 'oval', 'eyes' => 'wide', 'iris' => 'green', 'brow' => 'raised', 'nose' => 'button', 'mouth' => 'smile', 'hair' => 'shag', 'tint' => 'copper', 'mark' => 'freckles', 'wear' => ['hat' => 'cap_tweed', 'coat' => 'braces']],
        'ismet' => ['skin' => 'honey', 'age' => 'grown', 'build' => 'even', 'shape' => 'oval', 'eyes' => 'almond', 'iris' => 'black', 'brow' => 'arched', 'nose' => 'hooked', 'mouth' => 'full', 'hair' => 'pomp', 'tint' => 'jet', 'beard' => 'pencil', 'wear' => ['hat' => 'fedora_brown', 'coat' => 'suit_brown', 'shirt' => 'tie_gold']],
        'minna' => ['skin' => 'umber', 'age' => 'worn', 'build' => 'even', 'shape' => 'heart', 'eyes' => 'narrow', 'iris' => 'brown', 'brow' => 'straight', 'nose' => 'broken', 'mouth' => 'level', 'hair' => 'tail', 'tint' => 'dark', 'wear' => ['hat' => 'hijab_slate', 'coat' => 'pea_navy']],
        'lumb' => ['skin' => 'walnut', 'age' => 'old', 'build' => 'broad', 'shape' => 'long', 'eyes' => 'tired', 'iris' => 'brown', 'brow' => 'soft', 'nose' => 'broad', 'mouth' => 'level', 'hair' => 'shaved', 'tint' => 'white', 'beard' => 'moustache', 'wear' => ['hat' => 'bowler_black', 'coat' => 'suit_black', 'shirt' => 'tie_black']],
    ][$who] ?? []);
}

// ---- the city, as somebody who drives in it sees it

/** The nine districts and what they are called: id => name. */
function cab_districts(): array
{
    return ['docks' => 'The Docks', 'downtown' => 'Downtown', 'strip' => 'The Strip', 'yard' => 'The Yard', 'market' => 'The Market', 'back' => 'Back Streets', 'old' => 'Old Town', 'square' => 'Courthouse Square', 'fields' => 'The Fields'];
}

/** Where each stands on the map of a city, in blocks: id => [column, row]. The same map as the one on the Explore page. */
function cab_grid(int $city): array
{
    static $kept = [];
    if (!isset($kept[$city])) {
        $at = city_layout($city)['at'];
        $cols = array_unique(array_column($at, 0));
        $rows = array_unique(array_column($at, 1));
        sort($cols);
        sort($rows);
        foreach ($at as $id => [$x, $y]) {
            $kept[$city][$id] = [(int)array_search($x, $cols, true), (int)array_search($y, $rows, true)];
        }
    }
    return $kept[$city];
}

function cab_far(int $city, string $from, string $to): int
{
    [$a, $b] = [cab_grid($city)[$from], cab_grid($city)[$to]];
    return abs($a[0] - $b[0]) + abs($a[1] - $b[1]);
}

/** A share of an ordinary day as money, never less than $5. */
function cab_money(float $percent, int $level): int
{
    return max(5, (int)round(phone_day($level) * $percent / 100 / 5) * 5);
}

/** What a ride costs with somebody. $known is their row in cab_known(). */
function cab_fare(int $level, int $far, ?array $known): int
{
    $times = $known === null ? 1.0 : ($known['part'] >= 6 ? 0.5 : ($known['liking'] <= MCC_CABS_GRUDGE ? MCC_CABS_COLD : 1.0));
    return cab_money((MCC_CABS_FARE[0] + MCC_CABS_FARE[1] * $far) * $times, $level);
}

/** Who is waiting on the rank of a city now. The same for everybody, and others every few hours. */
function cab_rank(int $city, ?int $now = null): array
{
    $now ??= time();
    $phase = art_phase($now);
    $on = array_keys(array_filter(cab_drivers(), fn (array $d): bool => in_array($phase, $d['hours'], true)));
    $slot = intdiv($now, MCC_CABS_RANK_HOURS * 3600);
    usort($on, fn (string $a, string $b): int => strcmp(md5("{$city}|{$slot}|{$a}"), md5("{$city}|{$slot}|{$b}")));
    return array_slice($on, 0, MCC_CABS_RANK);
}

// ---- the player

function cab_pack(array $what): string
{
    return $what === [] ? '' : (string)json_encode($what, JSON_THROW_ON_ERROR);
}

/** The player's row for the cabs, with today's counts and what they are in the middle of. */
function cab_row(int $userid, bool $lock = false): array
{
    global $db;
    $today = date('Y-m-d');
    if ($lock) {
        $db->run("INSERT IGNORE INTO `v4_cabs` (`userid`, `day`, `ride`, `shift`, `memo`) VALUES (?, ?, '', '', '')", [$userid, $today]);
    }
    $r = $db->row('SELECT * FROM `v4_cabs` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid])
        ?? ['day' => $today, 'rides' => 0, 'tips' => 0, 'jobs' => 0, 'gifts' => 0, 'cools' => 0, 'shifts' => 0, 'seq' => 0, 'city' => 0, 'place' => '', 'ride' => '', 'shift' => '', 'memo' => '', 'drives' => 0, 'best' => 0, 'ways' => 0, 'rights' => 0];
    foreach (['rides', 'tips', 'jobs', 'gifts', 'cools', 'shifts', 'seq', 'city', 'drives', 'best', 'ways', 'rights'] as $k) {
        $r[$k] = (int)$r[$k];
    }
    foreach (['ride', 'shift', 'memo'] as $k) {
        $r[$k] = json_decode((string)$r[$k], true) ?: [];
    }
    if ($r['day'] !== $today) {
        foreach (['rides', 'tips', 'jobs', 'gifts', 'cools', 'shifts'] as $k) {
            $r[$k] = 0;
        }
        $r['day'] = $today;
        unset($r['memo']['told']);
    }
    return $r;
}

/** Where in a city the player is standing, as far as the cabs know: where the last one put them down. */
function cab_place(array $c, int $city): string
{
    return $c['city'] === $city && isset(cab_districts()[$c['place']]) ? $c['place'] : 'square';
}

/** What the drivers think of a player: who => ['rides', 'liking', 'part', 'part_day', 'picks', 'last']. A grudge is as it stands now. */
function cab_known(int $userid): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT * FROM `v4_cab_known` WHERE `userid` = ?', [$userid]) as $k) {
        $out[$k['driver']] = cab_known_row($k);
    }
    return $out;
}

function cab_known_row(?array $k): array
{
    $k ??= ['rides' => 0, 'liking' => 0, 'part' => 0, 'part_day' => '', 'picks' => '', 'last' => 0];
    $liking = (int)$k['liking'];
    if ($liking < 0) {
        $liking = min(0, $liking + MCC_CABS_FORGIVE * intdiv(max(0, time() - (int)$k['last']), 86400));
    }
    return ['rides' => (int)$k['rides'], 'liking' => $liking, 'part' => (int)$k['part'], 'part_day' => (string)$k['part_day'], 'picks' => (string)$k['picks'], 'last' => (int)$k['last']];
}

function cab_terms(?array $k): string
{
    if ($k === null || $k['rides'] < 1) {
        return 'You have not met';
    }
    foreach (MCC_CABS_TERMS as [$from, $words]) {
        if ($k['liking'] >= $from) {
            return $words;
        }
    }
    return '';
}

/**
 * Do something with the player's rows held: theirs in users, then the one for the cabs. $work is given both, and may change
 * the second; what it returns comes back. A string is why not, and undoes everything.
 */
function cab_with(int $userid, callable $work): array|string
{
    global $db;
    try {
        $out = $db->transaction(function () use ($db, $userid, $work): array {
            $me = $db->row('SELECT `u`.*, `s`.`strength`, `s`.`agility`, `s`.`guard`, `s`.`labour`, `s`.`IQ` FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`userid` = ? FOR UPDATE', [$userid]);
            $c = cab_row($userid, true);
            if ((int)$me['jail'] > 0 || (int)$me['hospital'] > 0) {
                throw new DomainException('You are going nowhere.');
            }
            $out = $work($me, $c);
            if (is_string($out)) {
                throw new DomainException($out);
            }
            $set = ['day' => $c['day'], 'seq' => $c['seq'], 'city' => $c['city'], 'place' => $c['place'], 'ride' => cab_pack($c['ride']), 'shift' => cab_pack($c['shift']), 'memo' => cab_pack($c['memo'])];
            foreach (['rides', 'tips', 'jobs', 'gifts', 'cools', 'shifts', 'drives', 'best', 'ways', 'rights'] as $k) {
                $set[$k] = $c[$k];
            }
            $db->exec('UPDATE `v4_cabs` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `userid` = ?', [...array_values($set), $userid]);
            return $out;
        });
    } catch (DomainException $e) {
        return $e->getMessage();
    } finally {
        heat_forget($userid);
    }
    return $out;
}

/** The odds of a way that asks something of a player: percent. */
function cab_odds(int $base, string $stat, array $me): int
{
    return max(15, min(95, $base + streets_skill((float)$me[$stat], (int)$me['level'])));
}

// ---- a ride

/** The ride a player is on, or was just put down by, if it is in the city they are in. */
function cab_ride(array $c, int $city): ?array
{
    return $c['ride'] && ($c['ride']['city'] ?? 0) === $city && isset(cab_drivers()[$c['ride']['who']]) ? $c['ride'] : null;
}

/** Whether something that goes with an hour, a sky or some heat goes with this one. */
function cab_fits(array $when, string $phase, string $sky, int $heat): bool
{
    return in_array('any', $when, true) || in_array($phase, $when, true) || in_array($sky, $when, true) || ($heat >= 1 && in_array('hot', $when, true));
}

/** Get in. $seq is the number of the last thing that happened, as it was on the player's page. Null, or why not. */
function cab_hail(int $userid, string $who, string $to, int $seq): ?string
{
    $r = cab_with($userid, function (array $me, array &$c) use ($userid, $who, $to, $seq): array|string {
        global $db;
        $city = (int)$me['location'];
        if ($c['seq'] !== $seq) {
            return 'That cab has gone.';
        }
        if (cab_shift($c, $city) !== null) {
            return 'You are driving one already.';
        }
        $on = cab_ride($c, $city);
        if ($on !== null && !isset($on['over'])) {
            return 'You are in one already.';
        }
        if ($c['rides'] >= MCC_CABS_RIDES) {
            return 'You have been driven about enough for one day. Walk.';
        }
        if (!in_array($who, cab_rank($city), true)) {
            return 'That cab has gone. There are others.';
        }
        $from = cab_place($c, $city);
        if (!isset(cab_districts()[$to]) || $to === $from) {
            return 'You are there already.';
        }
        $d = cab_drivers()[$who];
        $k = cab_known_row($db->row('SELECT * FROM `v4_cab_known` WHERE `userid` = ? AND `driver` = ? FOR UPDATE', [$userid, $who]));
        $fare = cab_fare((int)$me['level'], cab_far($city, $from, $to), $k);
        if (!wallet_take($userid, 'money', $fare)) {
            return 'It is ' . money_formatter($fare) . ', and you have not got that on you.';
        }
        $heat = heat_facts($userid);
        $phase = art_phase();
        $sky = weather_at($city)['as'];
        $one = fn (array $list): mixed => $list[random_int(0, count($list) - 1)];
        $say = $k['rides'] === 0 ? [array_search('first', array_column($d['says'], 0), true)]
            : array_keys(array_filter($d['says'], fn (array $s, int $i): bool => $s[0] !== 'first' && $i !== ($c['memo']['said'] ?? -1) && cab_fits([$s[0]], $phase, $sky, $heat['level']), ARRAY_FILTER_USE_BOTH));
        $say = $one($say);
        $road = cab_road();
        if ($k['rides'] > 0 && $k['part'] < count($d['parts']) && $k['part_day'] !== $c['day'] && $k['liking'] >= $k['part'] * MCC_CABS_PART) {
            $mid = ['part', $k['part']];
        } elseif ($c['jobs'] < MCC_CABS_JOBS && $k['rides'] > 1 && $k['liking'] > MCC_CABS_GRUDGE && random_int(1, 100) <= MCC_CABS_CHANCE['job']) {
            $mid = ['jobs', $one(array_keys($road['jobs']))];
        } else {
            $seen = $c['memo']['roads'] ?? [];
            $fits = array_filter($road['road'], fn (array $e, string $id): bool => !in_array($id, $seen, true) && cab_fits($e['when'], $phase, $sky, $heat['level']), ARRAY_FILTER_USE_BOTH);
            $hot = array_filter($fits, fn (array $e): bool => in_array('hot', $e['when'], true));
            $fits = $hot && $c['cools'] < MCC_CABS_COOLS && random_int(1, 100) <= MCC_CABS_CHANCE['road'] ? $hot : (array_diff_key($fits, $hot) ?: $road['road']);
            $mid = ['road', $one(array_keys($fits))];
            $c['memo']['roads'] = array_slice([$mid[1], ...$seen], 0, 6);
        }
        $c['memo']['said'] = $say;
        $c['ride'] = ['who' => $who, 'city' => $city, 'from' => $from, 'to' => $to, 'fare' => $fare, 'at' => time(), 'step' => 0, 'met' => $k['rides'] === 0, 'say' => $say, 'mid' => $mid,
            'lines' => array_map(fn (array $l): int => random_int(0, count($l) - 1), $road['ways']), 'log' => []];
        $c['rides']++;
        $c['seq']++;
        $db->run('INSERT INTO `v4_cab_known` (`userid`, `driver`, `rides`, `liking`, `last`) VALUES (?, ?, 1, ?, ?) ON DUPLICATE KEY UPDATE `rides` = `rides` + 1, `liking` = ?, `last` = ?', [$userid, $who, $k['liking'], time(), $k['liking'], time()]);
        return [];
    });
    return is_string($r) ? $r : null;
}

/** A line with the driver's name in it, and, for a part of a story, only what follows from what the player said before. */
function cab_words(string $text, array $driver, string $picks = ''): string
{
    $text = preg_replace_callback('/ ?\[(\d)([a-c]):([^\]]*)\]/', fn (array $m): string => ($picks[(int)$m[1] - 1] ?? '') === $m[2] ? ' ' . $m[3] : '', $text);
    return trim(str_replace('{D}', $driver['first'], $text));
}

/**
 * What is being asked of the player now: ['title', 'text', 'ways' => key => ['label', 'under' => what it takes, 'odds' => percent or null, 'cost']].
 * $me is a row with level, money and the stats; $k is the driver's row.
 */
function cab_now(array $ride, array $me, array $c, array $k): array
{
    $d = cab_drivers()[$ride['who']];
    $road = cab_road();
    if ($ride['step'] === 0) {
        $ways = [];
        foreach (array_keys($road['ways']) as $i => $m) {
            $ways['abcd'[$i]] = ['label' => $road['ways'][$m][$ride['lines'][$m]]];
        }
        return ['title' => $ride['met'] ? 'Somebody new' : $d['name'], 'text' => cab_words($d['says'][$ride['say']][1], $d), 'ways' => $ways];
    }
    if ($ride['step'] === 1) {
        [$kind, $id] = $ride['mid'];
        if ($kind === 'part') {
            $p = $d['parts'][$id];
            return ['title' => $p['title'], 'text' => cab_words($p['text'], $d, $k['picks']), 'part' => $id + 1, 'ways' => array_map(fn (array $w): array => ['label' => $w[0]], cab_keys($p['ways']))];
        }
        $e = $road[$kind][$id];
        $ways = [];
        foreach (cab_keys($e['ways']) as $key => $w) {
            $ways[$key] = ['label' => $w[0]];
            if ($kind === 'jobs' && $w[1] !== 'no') {
                [$stat, $base] = explode(' ', $w[1]);
                $ways[$key] += ['under' => 'on your ' . ($stat === 'IQ' ? 'IQ' : $stat) . ', for ' . money_formatter(cab_money(MCC_CABS_JOB, (int)$me['level'])) . '. If not, it costs you ' . ['c' => 'some money', 'h' => 'some heat', 'p' => 'some health'][$w[2]], 'odds' => cab_odds((int)$base, $stat, $me)];
            }
        }
        return ['title' => $e['title'], 'text' => cab_words($e['text'], $d), 'ways' => $ways];
    }
    $ways = [];
    foreach (MCC_CABS_PAY as $key => [$label, $share, , , $least]) {
        $cost = $share > 0 ? max($least, cab_money($share, (int)$me['level'])) : 0;
        $ways[$key] = ['label' => $label, 'cost' => $cost, 'under' => $cost > 0 ? money_formatter($cost) . ' on top' : 'and nothing on top', 'odds' => $c['tips'] < MCC_CABS_TIPS ? cab_talks($key, $k) : null];
    }
    return ['title' => cab_districts()[$ride['to']], 'ways' => $ways,
        'text' => "The cab stops. {$d['first']} pulls the flag down, and looks at you in the mirror. " . ($c['tips'] < MCC_CABS_TIPS ? 'It is the look of somebody who hears things, and is making up their mind.' : 'You have heard everything that there is to hear in a cab today.') . harrow_cab($d['first'], date('Y-m-d') . "/{$ride['who']}/{$ride['to']}/{$ride['say']}")];
}

/** [first, second, third] => ['a' => first, 'b' => second, 'c' => third]. */
function cab_keys(array $list): array
{
    return array_combine(array_slice(['a', 'b', 'c', 'd'], 0, count($list)), $list);
}

/** The chance that a driver tells what they have heard, by what is put in their hand. */
function cab_talks(string $pay, array $k): int
{
    return max(5, min(95, MCC_CABS_PAY[$pay][2] + intdiv($k['liking'], 3)));
}

/** Answer. $seq and $step are where the player's page had got to: anything else changes nothing. Null, or why not. */
function cab_answer(int $userid, int $seq, int $step, string $key): ?string
{
    $r = cab_with($userid, function (array $me, array &$c) use ($userid, $seq, $step, $key): array|string {
        global $db;
        $city = (int)$me['location'];
        $ride = cab_ride($c, $city);
        if ($ride === null || $c['seq'] !== $seq || $ride['step'] !== $step || isset($ride['over'])) {
            return 'That moment has passed.';
        }
        $level = (int)$me['level'];
        $who = $ride['who'];
        $d = cab_drivers()[$who];
        $k = cab_known_row($db->row('SELECT * FROM `v4_cab_known` WHERE `userid` = ? AND `driver` = ? FOR UPDATE', [$userid, $who]));
        $now = cab_now($ride, $me, $c, $k);
        if (!isset($now['ways'][$key])) {
            return 'That is not something you can do in a cab.';
        }
        $done = ['said' => $now['ways'][$key]['label'], 'text' => '', 'gains' => [], 'ok' => true, 'liked' => 0];
        if ($step === 0) {
            $manner = array_keys(cab_road()['ways'])[strpos('abcd', $key)];
            [$done['liked'], $done['text']] = $d['ways'][$manner][random_int(0, count($d['ways'][$manner]) - 1)];
        } elseif ($step === 1) {
            [$kind, $id] = $ride['mid'];
            if ($kind === 'part') {
                [, $done['liked'], $done['text']] = cab_keys($d['parts'][$id]['ways'])[$key];
                $k['part'] = $id + 1;
                $k['part_day'] = $c['day'];
                $k['picks'] = str_pad($k['picks'], $id, '-') . $key;
                $done['ended'] = $k['part'] === count($d['parts']);
            } elseif ($kind === 'road') {
                [, $liked, $cool, $done['text']] = cab_keys(cab_road()['road'][$id]['ways'])[$key];
                $done['liked'] = (int)$liked;
                if ((int)$cool < 0 && $c['cools'] < MCC_CABS_COOLS) {
                    $c['cools']++;
                    heat_cool($userid, -(int)$cool);
                    $done['cool'] = -(int)$cool;
                }
            } else {
                $w = cab_keys(cab_road()['jobs'][$id]['ways'])[$key];
                if ($w[1] === 'no') {
                    [$done['liked'], $done['text']] = [-1, $w[2]];
                } else {
                    $c['jobs']++;
                    $done['ok'] = random_int(1, 100) <= $now['ways'][$key]['odds'];
                    $done['liked'] = $done['ok'] ? 5 : 3;
                    $done['text'] = $done['ok'] ? $w[3] : $w[4];
                    $sum = cab_money(MCC_CABS_JOB, $level);
                    if ($done['ok']) {
                        wallet_give($userid, 'money', $sum);
                        $done['gains']['money'] = $sum;
                    } elseif ($w[2] === 'c') {
                        $sum = min((int)$me['money'], intdiv($sum, 2));
                        wallet_take($userid, 'money', $sum);
                        $done['gains']['money'] = -$sum;
                    } elseif ($w[2] === 'p') {
                        $hurt = min(max(0, (int)$me['hp'] - 1), (int)ceil((int)$me['maxhp'] * 0.08));
                        $db->exec('UPDATE `users` SET `hp` = `hp` - ? WHERE `userid` = ?', [$hurt, $userid]);
                        $done['gains']['hp'] = -$hurt;
                    } else {
                        $done['heat'] = 5;                   // added when the rows have been let go
                    }
                }
            }
            $done['text'] = cab_words($done['text'], $d);
        } else {
            $cost = $now['ways'][$key]['cost'];
            if ($cost > 0 && !wallet_take($userid, 'money', $cost)) {
                return 'You have not got that on you.';
            }
            $done['liked'] = MCC_CABS_PAY[$key][3];
            $done['text'] = ['a' => 'It goes into the glove box, and the glove box is shut on it.', 'b' => 'It goes into a waistcoat pocket, with a nod.', 'c' => 'It is counted. It is counted again, a little louder.'][$key];
            $done['gains'] = $cost > 0 ? ['money' => -$cost] : [];
            $over = ['at' => time()];
            if ($c['tips'] < MCC_CABS_TIPS && random_int(1, 100) <= $now['ways'][$key]['odds']) {
                $told = $c['memo']['told'] ?? [];
                $tip = cab_tip($d, $me, $ride['to'], $told);
                if ($tip !== null) {
                    $c['tips']++;
                    $c['memo']['told'] = [...$told, $tip['kind']];
                    $over['tip'] = array_map(fn (string $s): string => mb_convert_encoding($s, 'UTF-8', 'ISO-8859-1'), $tip + ['start' => $d['starts'][random_int(0, count($d['starts']) - 1)]]);
                }
            }
            if ($c['gifts'] < MCC_CABS_GIFTS && $k['liking'] >= MCC_CABS_FRIEND && random_int(1, 100) <= MCC_CABS_CHANCE['gift']) {
                heat_change($userid, function (array $row) use ($who, $d): array {
                    $boons = array_filter(json_decode((string)$row['boons'], true) ?: [], fn ($until): bool => $until > time());
                    $boons["c_{$who}"] = time() + $d['gift'][2] * 3600;
                    return ['boons' => json_encode($boons)];
                });
                $c['gifts']++;
                $over['gift'] = true;
            }
            $c['city'] = $city;
            $c['place'] = $ride['to'];
            $ride['over'] = $over;
        }
        $ride['step']++;
        $ride['log'][] = $done;
        $c['ride'] = $ride;
        $k['liking'] = max(-50, min(100, $k['liking'] + $done['liked']));
        $db->exec('UPDATE `v4_cab_known` SET `liking` = ?, `part` = ?, `part_day` = ?, `picks` = ?, `last` = ? WHERE `userid` = ? AND `driver` = ?', [$k['liking'], $k['part'], $k['part_day'], $k['picks'], time(), $userid, $who]);
        return $done;
    });
    if (is_string($r)) {
        return $r;
    }
    if (isset($r['heat'])) {
        heat_add($userid, $r['heat'], 'did a favour for a cab driver, and were seen at it');
    }
    return null;
}

// ---- what they have heard. Each looks at what a page of the game shows to anybody, and returns ['text', 'page', 'link'], or null when there is nothing to say.

/**
 * Something true for a driver to pass on: what they take an interest in comes first, and of that what is to be found where
 * the player is going. $told is what has been heard today already.
 */
function cab_tip(array $driver, array $me, string $to, array $told = []): ?array
{
    $there = ['docks' => ['ship', 'train'], 'downtown' => ['shares'], 'back' => ['crime', 'wanted'], 'fields' => ['race', 'heap'], 'strip' => ['event', 'race'], 'yard' => ['heap'], 'square' => ['wanted'], 'market' => ['event', 'shares'], 'old' => ['event']][$to] ?? [];
    $own = $driver['hears'];
    shuffle($own);
    $list = array_unique([...array_intersect($there, $own), ...$own, 'crime', 'ship', 'heap', 'race']);
    foreach (array_diff($list, $told) as $kind) {
        $tip = ("cab_tip_{$kind}")($me);
        if ($tip !== null && city_page_exists($tip['page']) && city_shut_page((string)strtok($tip['page'], '?')) === '') {
            return ['kind' => $kind] + $tip;
        }
    }
    return null;
}

/** The crime with the best odds, of those worth the player's while: the same sum as criminal.php prints. */
function cab_tip_crime(array $me): ?array
{
    $id = (int)$me['userid'];
    $bonus = bonus_percent($id, 'crime_success');
    $row = caper_row($id);
    $best = null;
    foreach (crime_board($id) as $g) {
        $points = array_sum(caper_points($g['trade'], $me, $row));
        foreach ($g['crimes'] as $c) {
            if ((int)$c['crimeBRAVE'] > (int)$me['maxbrave'] || weather_crime_shut($c, (int)$me['location']) !== '') {
                continue;
            }
            try {
                $odds = crime_odds((string)$c['crimePERCFORM'], $me, crime_extra(0, $bonus, (int)$c['done'], 0)['chance'], $points)['chance'];
            } catch (FormulaError) {
                continue;
            }
            $worth = $odds >= 60 ? $odds * (int)$c['crimeSUCCESSMUNY'] / max(1, (int)$c['crimeBRAVE']) : 0;     // what it pays for the brave it takes
            if ($worth > ($best['worth'] ?? 0)) {
                $best = ['worth' => $worth, 'odds' => $odds, 'c' => $c];
            }
        }
    }
    return $best === null ? null : ['text' => '"For somebody like you, today? ' . $best['c']['crimeNAME'] . '. It would come off ' . $best['odds'] . ' times in a hundred, and there is nothing that pays better for the nerve it takes."',
        'page' => "criminal.php?c={$best['c']['crimeID']}#crime-{$best['c']['crimeID']}", 'link' => 'Look at it'];
}

/** The share that has moved most since the day began. */
function cab_tip_shares(array $me): ?array
{
    $best = null;
    foreach (stocks_list((int)$me['userid']) as $s) {
        $by = round(100 * ((int)$s['price'] - (int)$s['open']) / max(1, (int)$s['open']), 1);
        if (abs($by) >= max(2, abs($best[1] ?? 0))) {
            $best = [$s, $by];
        }
    }
    return $best === null ? null : ['text' => '"' . $best[0]['name'] . '. ' . ($best[1] > 0 ? 'Up ' : 'Down ') . abs($best[1]) . '% today, and nothing else on the board has moved as far. They are asking $' . number_format((int)$best[0]['price']) . '. I only say what is on the board."',
        'page' => 'stocks.php', 'link' => 'Look at the board'];
}

/** The ship that is in, or the next one. Never what is in it. */
function cab_tip_ship(array $me): ?array
{
    $city = (int)$me['location'];
    if (!port_cities()) {
        return null;
    }
    $city = isset(port_cities()[$city]) ? $city : (int)array_key_first(port_cities());
    foreach (port_board($city, 30) as $call) {
        $ship = MCC_PORT_SHIPS[$call['ship']];
        if ($call['leaves'] < time() + 1800) {
            continue;
        }
        $in = $call['eta'] <= time();
        return ['text' => '"The ' . $ship[0] . ', a ' . MCC_PORT_KINDS[$ship[2]] . '. ' . ($in ? 'She is in at ' : 'She is due in at ') . port_name($city) . ($in ? ' now, and she goes at ' . date('H:i', $call['leaves']) : ', ' . cab_when($call['eta']))
            . '. ' . $ship[4] . ' has her. And they are short of ' . strtolower(MCC_TRADE_GOODS[port_wants($city)][0]) . ' at that end today."', 'page' => 'port.php', 'link' => 'See what is in'];
    }
    return null;
}

/** "at 19:20", with the day when it is not today. */
function cab_when(int $at): string
{
    return (date('Y-m-d', $at) === date('Y-m-d') ? 'at ' : 'tomorrow at ') . date('H:i', $at);
}

/** The heap on the Tip that is nearest the bottom. */
function cab_tip_heap(array $me): ?array
{
    if (!function_exists('tip_heaps')) {
        return null;
    }
    $deep = array_map('tip_depth', tip_heaps((int)$me['location']));
    arsort($deep);
    $heap = array_key_first($deep);
    $o = tip_odds($deep[$heap]);
    return $deep[$heap] < MCC_TIP_DEEP - 1 ? null : ['text' => '"They have nearly got to the bottom of a heap on the Tip. ' . html_entity_decode(MCC_TIP_HEAPS[$heap][0], ENT_QUOTES, 'ISO-8859-1') . '. ' . ($deep[$heap] === MCC_TIP_DEEP ? 'One more spade.' : 'Two more spades.')
        . ' It is ' . $o['find'] . ' in a hundred that there is something there. Mind the nails."', 'page' => 'tip.php', 'link' => 'Fetch a spade'];
}

/** Whoever is being hunted, and where they are hiding. */
function cab_tip_wanted(array $me): ?array
{
    $b = wanted_current();
    if ($b === null || $b['status'] !== 'open' || !isset(MCC_WANTED[$b['villain']])) {
        return null;
    }
    $left = max(1, (int)round(100 * $b['health'] / max(1, (int)$b['maxhealth'])));
    $here = (int)$b['city'] === (int)$me['location'];
    return ['text' => '"' . html_entity_decode(MCC_WANTED[$b['villain']]['name'], ENT_QUOTES, 'ISO-8859-1') . '. ' . ($here ? 'Here, in this town. I have had the coat in the back of this cab.' : 'Seen in ' . $b['cityname'] . '. You would hit harder if you went there to do it.')
        . ($left < 100 ? " There is about {$left}% of the fight left in them." : ' Nobody has laid a hand on them yet.') . '"', 'page' => 'wanted.php', 'link' => 'See the poster'];
}

/** The next race on the card. */
function cab_tip_race(array $me): ?array
{
    global $db;
    $r = $db->row("SELECT `r`.`name`, `r`.`off`, `r`.`purse`, `c`.`cityname` FROM `v4_track_races` AS `r` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `r`.`city` WHERE `r`.`state` = 'card' AND `r`.`off` > ? ORDER BY `r`.`off` LIMIT 1", [time() + 300]);
    return $r === null || (int)$r['off'] > time() + 6 * 3600 ? null
        : ['text' => '"' . $r['name'] . ', ' . cab_when((int)$r['off']) . ', in ' . $r['cityname'] . '. There is ' . money_formatter((int)$r['purse']) . ' on it for the horses. Go and look at them walk round, that is all I say. Nobody ever looks at them walk round."', 'page' => 'track.php', 'link' => 'See the card'];
}

/** What is on in the city, or on next. */
function cab_tip_event(array $me): ?array
{
    $h = happening_now();
    $on = $h !== null;
    $h ??= happening_next();
    if ($h === null) {
        return null;
    }
    $h += MCC_HAPPENINGS[$h['key']];
    return ['text' => '"' . $h['name'] . ', ' . ($on ? 'until ' . date('H:i', $h['to']) : 'from ' . date('H:i', $h['from'])) . '. ' . html_entity_decode(implode('. ', $h['rules']), ENT_QUOTES, 'ISO-8859-1') . '. ' . ($on ? 'You could be doing something about it.' : 'So I would save myself for it.') . '"', 'page' => 'wire.php', 'link' => 'Read the Wire'];
}

/** The next train that can still be caught. Never what it carries. */
function cab_tip_train(array $me): ?array
{
    $n = rail_slot();
    $t = rail_times($n);
    if ($t['dep'] < time() + 600) {
        $t = rail_times($n + 1);
    }
    $from = rail_cities()[$t['from']] ?? '';
    return $from === '' ? null : ['text' => '"The Night Mail. She goes from ' . $from . ' ' . cab_when($t['dep']) . ', for ' . rail_cities()[$t['to']] . ', by way of ' . current($t['spots'])['name'] . '. Somebody is paid to look after her, and somebody is going to have a try at her, and there is always room on both sides."', 'page' => 'train.php', 'link' => 'Go to the platform'];
}

/** What a driver's good turn does, for engine/Bonus.php. No query: these are kept with the favours of the telephone (heat_facts). */
function cab_bonus(int $userid, string $kind): int
{
    $sum = 0;
    foreach (heat_facts($userid)['boons'] as $key => $until) {
        if (str_starts_with((string)$key, 'c_')) {
            $gift = cab_drivers()[substr((string)$key, 2)]['gift'] ?? ['', 0];
            $sum += $gift[0] === $kind ? $gift[1] : 0;
        }
    }
    return $sum;
}

bonus_provide('cab_bonus', 'A cab driver\'s good turn', 'taxi.php');
