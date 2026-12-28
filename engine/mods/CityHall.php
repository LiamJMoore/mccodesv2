<?php
declare(strict_types=1);

/**
 * City Hall. Every city has a Don for the week, chosen the week before by the players who were in it and the residents who live there.
 *
 * A candidate puts up a poster: a pledge, and the policy they promise to run. Each player has one vote a week, spent in
 * the city they are standing in. On Monday the poster with the most votes takes the office and its policy starts. The
 * Don may change the policy once (and is on record as having broken their word), sets the city's cut of street crime,
 * and spends the city fund on public works, which serve everyone standing in the city and never the Don alone.
 * Residents stand and vote (ResidentHall.php), the city's own characters stand where few others do, and its crowds have a say in the count: HallCampaign.php. If nobody has anybody
 * behind them, a caretaker minds the office: no policy, no cut. The Dons between them make a government: HallTable.php.
 *
 * Money. The Hall is a sink, not an income: no player can take cash out of a city fund (a resident or one of the Twelve may try: CityBent.php). With millions in it a Don signs for city projects (CityProjects.php). What it is worth to a player in $
 * a day is $0 at level 5, 20 and 50; what they get is a few percent on what they do anyway. The fund takes in a small
 * weekly grant, gifts, forfeited deposits, and the cut: crime pay in the city goes down by the cut, and the fund is
 * credited with the same share, up to a weekly cap. A Don who built something gets MCC_HALL_STIPEND gold a week, unless
 * they are a resident, who hold no gold. A resident in the office does what a player could do there, by the same functions and limits.
 */
const MCC_HALL_DEPOSIT = 25000;            // to stand; returned to anyone with MCC_HALL_KEEP_PERCENT of the votes
const MCC_HALL_KEEP_PERCENT = 10;
const MCC_HALL_STAND_LEVEL = 5;
const MCC_HALL_STAND_DAYS = 3;             // days since the account was made
const MCC_HALL_VOTE_LEVEL = 3;
const MCC_HALL_VOTE_DAYS = 1;
const MCC_HALL_POSTERS_CLOSE = 86400;      // no new posters this long before the count: Sunday is for voting
const MCC_HALL_PLEDGE_LENGTH = 120;
const MCC_HALL_TAX_MAX = 10;               // percent off crime pay in the city
const MCC_HALL_TAX_WAIT = 86400;           // between two changes of the cut
const MCC_HALL_TAX_WEEK_CAP = 250000;      // the most the cut can put into one city's fund in a week
const MCC_HALL_GRANT = 25000;              // to each city's fund on Monday...
const MCC_HALL_GRANT_BELOW = 250000;       // ...unless it already holds this much
const MCC_HALL_GIFT_MIN = 100;
const MCC_HALL_RECALL_MIN = 3;             // names needed to throw a Don out: this, or one more than voted them in
const MCC_HALL_WORKS_AT_ONCE = 3;
const MCC_HALL_STIPEND = 10;               // gold, for a full term with at least one public work

/** What a Don can run. 'does' is bonus kind => percent (engine/Bonus.php); below zero is the price of it. */
const MCC_HALL_POLICIES = [
    'blind' => ['name' => 'Blind Eye', 'line' => 'The precinct takes long lunches.', 'does' => ['crime_success' => 3, 'jail_time' => 15, 'hospital_time' => -15]],
    'curfew' => ['name' => 'Curfew', 'line' => 'Doors locked at ten. Ambulances get through.', 'does' => ['hospital_time' => 20, 'fight_guard' => 5, 'crime_pay' => -8]],
    'wage' => ['name' => 'Fair Wage', 'line' => 'The bosses pay up and the big jobs dry up.', 'does' => ['job_pay' => 10, 'heist_pay' => -8]],
    'fights' => ['name' => 'Prize Fights', 'line' => 'A ring on every corner. Bring your own bandages.', 'does' => ['gym_gain' => 8, 'fight_damage' => 4, 'hospital_time' => -15]],
    'amnesty' => ['name' => 'Amnesty', 'line' => 'The cells empty early. Nobody learns a thing.', 'does' => ['jail_time' => 25, 'exp_gain' => -4]],
    'port' => ['name' => 'Free Port', 'line' => 'No questions at the docks, no work there either.', 'does' => ['heist_pay' => 10, 'heist_success' => 2, 'job_pay' => -8]],
    'school' => ['name' => 'Night School', 'line' => 'You learn more and earn less.', 'does' => ['exp_gain' => 6, 'crime_pay' => -8]],
    'season' => ['name' => 'Open Season', 'line' => 'Carry less cash. Watch your back.', 'does' => ['mug_pay' => 15, 'gym_gain' => 3, 'fight_guard' => -6]],
];
/** Without a Don. Not something a candidate can promise. */
const MCC_HALL_CARETAKER = ['name' => 'Business as Usual', 'line' => 'The caretaker keeps the lights on and touches nothing.', 'does' => []];

/** Public works. 'hours' is how long it serves the city; 'feast' happens at once and can be held again when it has run out. */
const MCC_HALL_WORKS = [
    'lamps' => ['name' => 'Street lamps', 'line' => 'They find you sooner when you are down.', 'cost' => 40000, 'hours' => 48, 'does' => ['hospital_time' => 12]],
    'legal' => ['name' => 'Legal aid', 'line' => 'A lawyer who turns up sober.', 'cost' => 50000, 'hours' => 48, 'does' => ['jail_time' => 15]],
    'cranes' => ['name' => 'New dock cranes', 'line' => 'More freight, fuller pay packets.', 'cost' => 60000, 'hours' => 48, 'does' => ['job_pay' => 6]],
    'gloves' => ['name' => 'Boxing hall', 'line' => 'New ropes, new bags, same old smell.', 'cost' => 80000, 'hours' => 48, 'does' => ['gym_gain' => 5]],
    'library' => ['name' => 'Reading room', 'line' => 'Warm, dry, and full of maps of the bank.', 'cost' => 90000, 'hours' => 48, 'does' => ['exp_gain' => 4]],
    'feast' => ['name' => 'Street feast', 'line' => 'Long tables. Everyone in the city now gets 30% of their energy back.', 'cost' => 70000, 'hours' => 24, 'does' => []],
];
const MCC_HALL_FEAST_PERCENT = 30;
const MCC_HALL_WORDS = ['crime_success' => 'crime success', 'crime_pay' => 'crime pay', 'exp_gain' => 'EXP', 'gym_gain' => 'gym gains', 'job_pay' => 'job pay', 'heist_pay' => 'heist pay', 'heist_success' => 'heist success',
    'fight_damage' => 'fight damage', 'fight_guard' => 'fight guard', 'mug_pay' => 'mugging takings', 'jail_time' => 'time in jail', 'hospital_time' => 'time in hospital'];

function hall_policy(string $key): array
{
    return MCC_HALL_POLICIES[$key] ?? MCC_HALL_CARETAKER;
}

/**
 * The election that has been called for today, as far as it is about this city (0: any), or null: ['id' => its row in v4_strings, 'key' => what stands where a week does in the tables of an
 * election, 'began', 'posters' (until when), 'ends', 'cities']. From a setting that is there already: no query. The key begins with a letter, after every week, so Monday's count never takes it for one of its own.
 */
function hall_snap(int $city = 0, ?int $now = null): ?array
{
    global $set;
    $s = explode(':', (string)($set['engine_hall_snap'] ?? ''));
    if (count($s) !== 5) {
        return null;
    }
    [$id, $began, $posters, $ends] = array_map(intval(...), $s);
    $cities = array_map(intval(...), explode(',', $s[4]));
    return ($now ?? time()) < $ends && ($city === 0 || in_array($city, $cities, true)) ? ['id' => $id, 'key' => hall_snap_key($id), 'began' => $began, 'posters' => $posters, 'ends' => $ends, 'cities' => $cities] : null;
}

function hall_snap_key(int $id): string
{
    return sprintf('S%07d', $id);
}

/** The election a player or a resident in this city takes part in now: the one called for today if there is one, and next week's if not. */
function hall_ahead(int $city, ?int $now = null): string
{
    return hall_snap($city, $now)['key'] ?? hall_next_week($now);
}

/** Inside a transaction, before anything else is held: whether the ballot is still open. Next week's always is. The one called for today is held until the transaction is over, so the count does not begin meanwhile. */
function hall_held(string $week): bool
{
    global $db;
    return $week[0] !== 'S' || $db->value("SELECT `id` FROM `v4_strings` WHERE `id` = ? AND `ended` = 0 AND `phase` = 'polls' FOR UPDATE", [(int)substr($week, 1)]) !== null;
}

/** How far the election in a city has got, in days of a week (0 to 7). One that takes an hour has its seven days in that hour. */
function hall_gone(int $city, ?int $now = null): float
{
    $now ??= time();
    $snap = hall_snap($city, $now);
    return $snap === null ? 7 - turf_week_left($now) / 86400 : max(0.0, min(7.0, 7 * ($now - $snap['began']) / max(1, $snap['ends'] - $snap['began'])));
}

/** The week after this one, which this week's election decides. */
function hall_next_week(?int $now = null): string
{
    $now ??= time();
    return turf_week((int)strtotime('next monday', strtotime(date('Y-m-d', $now))) + 43200);
}

function hall_posters_open(?int $now = null, int $city = 0): bool
{
    $now ??= time();
    $snap = $city > 0 ? hall_snap($city, $now) : null;
    return $snap !== null ? $now < $snap['posters'] : turf_week_left($now) > MCC_HALL_POSTERS_CLOSE;
}

/** What a policy or a work does, as [good?, words]: longer stays are bad news although the number behind them is negative too. */
function hall_effects(array $does): array
{
    $out = [];
    foreach ($does as $kind => $n) {
        $time = in_array($kind, ['jail_time', 'hospital_time'], true);
        $points = in_array($kind, ['crime_success', 'heist_success'], true);
        $out[] = [$n > 0, (($n > 0) === $time ? '-' : '+') . abs($n) . ($points ? ' points ' : '% ') . MCC_HALL_WORDS[$kind]];
    }
    return $out;
}

/** The effects as a list. A plus or minus word for screen readers and a mark for the eye, so colour is not the only sign. */
function hall_effects_html(array $does): string
{
    if (!$does) {
        return "<ul class='fx'><li class='flat'>Nobody gains, nobody pays</li></ul>";
    }
    $out = '';
    foreach (hall_effects($does) as [$good, $text]) {
        $out .= "<li class='" . ($good ? 'up' : 'dn') . "'><b aria-hidden='true'>" . ($good ? '&#9650;' : '&#9660;') . "</b><span class='sr'>" . ($good ? 'Gain: ' : 'Cost: ') . '</span>' . e($text) . '</li>';
    }
    return "<ul class='fx'>{$out}</ul>";
}

/**
 * Every city as it stands now, in one query kept for the request: [city => ['name', 'min_level', 'don' (0 for a caretaker or a character), 'don_name',
 * 'soul' (the character in the office, or ''), 'runs' (whoever it is, by name, or ''), 'policy', 'own_policy' (the one players go by: a Don who was told to change it changed it for residents, and that is still so for the rest of the week if they are thrown out), 'tax', 'own' (what players pay of it: a Don who was told to ask for more asks residents), 'fund', 'works' => [keys running], 'term' => row]]. $fresh reads it again after a change.
 */
function hall_state(bool $fresh = false): array
{
    global $db;
    static $kept = null;
    if ($kept !== null && !$fresh) {
        return $kept;
    }
    $kept = [];
    foreach ($db->all('SELECT `c`.`cityid`, `c`.`cityname`, `c`.`cityminlevel`, `t`.`userid`, `t`.`promise`, `t`.`policy`, `t`.`tax`, `t`.`tax_at`, `t`.`votes`, `t`.`turnout`, `t`.`ousted`, `u`.`username`,
                              `f`.`balance`, `f`.`taxed`, `f`.`gifts`, `f`.`spent`, `f`.`works` AS `built`, `t`.`soul`, `t`.`score`, `t`.`outof`, `t`.`backed`, `t`.`party`, `t`.`stance`, `t`.`stance_at`, `t`.`polled`, `t`.`polls`, `h`.`own`, `hp`.`own` AS `own_policy`,
                              (SELECT GROUP_CONCAT(`w`.`work`) FROM `v4_hall_works` AS `w` WHERE `w`.`city` = `c`.`cityid` AND `w`.`until` > ?) AS `running`
                       FROM `cities` AS `c` LEFT JOIN `v4_hall_terms` AS `t` ON `t`.`city` = `c`.`cityid` AND `t`.`week` = ? LEFT JOIN `users` AS `u` ON `u`.`userid` = `t`.`userid`
                       LEFT JOIN `v4_hall_fund` AS `f` ON `f`.`city` = `c`.`cityid` LEFT JOIN `v4_harrow_tax` AS `h` ON `h`.`city` = `c`.`cityid` AND `h`.`week` = `t`.`week`
                       LEFT JOIN `v4_harrow_policy` AS `hp` ON `hp`.`city` = `c`.`cityid` AND `hp`.`week` = `t`.`week` ORDER BY `c`.`cityminlevel`, `c`.`cityid`', [time(), turf_week()]) as $r) {
        $sits = (int)$r['userid'] > 0 && (int)$r['ousted'] === 0 && $r['username'] !== null;
        $soul = !$sits && (int)$r['ousted'] === 0 ? hall_folk((string)$r['soul']) : null;
        $kept[(int)$r['cityid']] = ['name' => (string)$r['cityname'], 'min_level' => (int)$r['cityminlevel'], 'don' => $sits ? (int)$r['userid'] : 0, 'don_name' => $sits ? (string)$r['username'] : '',
            'soul' => $soul['id'] ?? '', 'runs' => $sits ? (string)$r['username'] : ($soul['name'] ?? ''), 'policy' => $sits || $soul ? (string)$r['policy'] : 'steady', 'own_policy' => $sits || $soul ? (string)($r['own_policy'] ?? $r['policy']) : ((int)$r['ousted'] > 0 ? (string)($r['own_policy'] ?? 'steady') : 'steady'), 'tax' => $sits ? (int)$r['tax'] : 0, 'own' => $sits ? min((int)$r['tax'], (int)($r['own'] ?? $r['tax'])) : 0, 'fund' => (int)$r['balance'],
            'works' => array_values(array_filter(explode(',', (string)$r['running']), fn ($w) => isset(MCC_HALL_WORKS[$w]))), 'term' => $r];
    }
    once('city_names', fn (): array => array_column($kept, 'name') ? array_combine(array_keys($kept), array_column($kept, 'name')) : []);      // city_name() need not ask again
    return $kept;
}

/** The city a player is in. The player whose page this is costs nothing; when a pay run asks about everyone, all of them are read at once. */
function hall_whereabouts(int $userid): int
{
    global $db, $ir;
    static $asked = 0;
    $known = &$GLOBALS['mcc_hall_known'];
    if (isset($ir['userid']) && (int)$ir['userid'] === $userid) {
        return (int)$ir['location'];
    }
    if (!isset($known[$userid])) {
        if (++$asked > 3) {
            foreach ($db->all('SELECT `userid`, `location` FROM `users`') as $u) {
                $known[(int)$u['userid']] = (int)$u['location'];
            }
        }
        $known[$userid] ??= (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = ?', [$userid], 0);
    }
    return $known[$userid];
}

beside('place', '`u`.`location`', '', function (int $id, array $r): void {
    $GLOBALS['mcc_hall_known'][$id] ??= (int)$r['location'];
    once("weather_city_{$id}", fn (): int => (int)$r['location']);          // Weather.php asks the same
});

/** What City Hall adds to one player's $kind: the policy where they stand, the city's cut, and its public works. */
function hall_bonus(int $userid, string $kind): int
{
    $by_city = [];
    foreach (hall_state() as $id => $c) {
        $n = (hall_policy($c['own_policy'])['does'][$kind] ?? 0) - ($kind === 'crime_pay' ? $c['own'] : 0);
        foreach ($c['works'] as $w) {
            $n += MCC_HALL_WORKS[$w]['does'][$kind] ?? 0;
        }
        if ($n !== 0) {
            $by_city[$id] = $n;
        }
    }
    return $by_city ? ($by_city[hall_whereabouts($userid)] ?? 0) : 0;
}

/** Crime money made in a city with a cut: the crime has already paid that much less, and here the fund gets it. */
function hall_progress(int $userid, string $stat, int $added, int $total): void
{
    global $db;
    if ($stat !== 'crime_money' || $added <= 0) {
        return;
    }
    $city = hall_whereabouts($userid);
    $share = intdiv($added * (hall_state()[$city]['own'] ?? 0), 100);
    if ($share > 0) {
        // the columns are set left to right, so the balance uses the week's total as it was before this crime
        $db->exec('UPDATE `v4_hall_fund` SET `balance` = `balance` + LEAST(?, GREATEST(0, ? - `taxed`)), `taxed` = LEAST(?, `taxed` + ?) WHERE `city` = ?',
            [$share, MCC_HALL_TAX_WEEK_CAP, MCC_HALL_TAX_WEEK_CAP, $share, $city]);
    }
}

/** Tell the city about somebody at City Hall. What residents do goes in their own book, which has one line on the Wire now and then: the front page belongs to players. */
function hall_told(int $userid, string $text, int $city, int $big = 2): void
{
    $me = $GLOBALS['ir'] ?? [];
    (int)($me['userid'] ?? 0) === $userid && resident_named($me['username'] ?? '') ? resident_news('hall', $userid, $text, $city, $big) : wire_post('event', $userid, $text, $city);
}

/** Why this player cannot vote, or null. The same rule is in the statement that records the vote. */
function hall_vote_bar(array $who): ?string
{
    if ((int)$who['level'] < MCC_HALL_VOTE_LEVEL) {
        return 'You need to be level ' . MCC_HALL_VOTE_LEVEL . ' to vote.';
    }
    if ((int)$who['signedup'] > time() - MCC_HALL_VOTE_DAYS * 86400) {
        return 'You are new in town. You can vote a day after signing up.';
    }
    return null;
}

/** Put up a poster in the city the player is in, for next week's office. $party: a resident's, who stand for one. Null when done, or why not. */
function hall_stand(int $userid, string $pledge, string $policy, ?int $now = null, string $party = ''): ?string
{
    global $db;
    $now ??= time();
    $pledge = trim((string)preg_replace('/[\x00-\x1f\x7f]+|\s+/', ' ', $pledge));
    if (strlen($pledge) < 5) {
        return 'Write a pledge. Five letters at least.';
    }
    if (!isset(MCC_HALL_POLICIES[$policy])) {
        return 'Pick the policy you would run.';
    }
    $city = (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = ?', [$userid], 0);
    $week = hall_ahead($city, $now);
    if (!hall_posters_open($now, $city)) {
        return $week[0] === 'S' ? 'It is too late for new posters. What is left of the time is for voting.' : 'It is too late for new posters. Today is for voting; stand again tomorrow.';
    }
    $why = $week[0] === 'S' ? 'Your poster is already up.' : 'Your poster is already up this week.';
    $aside = [];
    $ok = $db->attempt(function () use ($db, $userid, $pledge, $policy, $party, $now, $week, $city, &$why, &$aside) {
        if (!hall_held($week)) {
            $why = 'The ballot has just closed.';
            return false;
        }
        if (!resident_named($GLOBALS['ir']['username'] ?? '')) {            // players and the Twelve one after the other: a poster of theirs and one of a player's are never up together (CastHall.php)
            $db->value('SELECT 1 FROM `cities` WHERE `cityid` = ? FOR UPDATE', [$city]);
        }
        $me = $db->row('SELECT `username`, `level`, `signedup`, `location` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($me === null || (int)$me['level'] < MCC_HALL_STAND_LEVEL) {
            $why = 'You need to be level ' . MCC_HALL_STAND_LEVEL . ' to stand.';
            return false;
        }
        if ((int)$me['signedup'] > $now - MCC_HALL_STAND_DAYS * 86400 && !resident_named($me['username'])) {      // residents have lived here all their lives, whenever they were written down
            $why = 'Nobody here knows you yet. You can stand ' . MCC_HALL_STAND_DAYS . ' days after signing up.';
            return false;
        }
        if ((int)$me['location'] !== $city) {
            $why = 'You have just left town.';
            return false;
        }
        if ($week[0] === 'S' && $db->value('SELECT 1 FROM `v4_hall_terms` WHERE `week` = ? AND `userid` = ? AND `ousted` = 0 AND `city` NOT IN (' . implode(', ', hall_snap($city, $now)['cities'] ?? [0]) . ') LIMIT 1', [turf_week($now), $userid]) !== null) {
            $why = 'You are Don of another city this week. One desk each.';
            return false;
        }
        if (cast_is($userid) && ($no = cast_hall_no($userid, $city, $week)) !== null) {
            $why = $no;
            return false;
        }
        // one poster a week, whichever city: the primary key refuses a second
        if ($db->exec('INSERT IGNORE INTO `v4_hall_candidates` (`week`, `userid`, `city`, `pledge`, `policy`, `deposit`, `at`, `party`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$week, $userid, $city, substr($pledge, 0, MCC_HALL_PLEDGE_LENGTH), $policy, MCC_HALL_DEPOSIT, $now, $party]) !== 1) {
            return false;
        }
        if (!wallet_take($userid, 'money', MCC_HALL_DEPOSIT)) {
            $why = 'The deposit is ' . money_formatter(MCC_HALL_DEPOSIT) . ' in cash.';
            return false;
        }
        $aside = cast_is($userid) || resident_named($me['username']) ? [] : cast_hall_aside($week, $city, 'a player is standing there');
        return true;
    });
    if ($ok) {
        hall_told($userid, 'is standing for Don of ' . city_name($city) . ($aside ? '. ' . implode(' and ', $aside) . ' stepped aside' : ''), $city, 1);
    }
    return $ok ? null : $why;
}

/** Whether one of these accounts plays from the same place as this player: the same device, or an address that is not a crowd's or a household's. */
function hall_roof(int $userid, array $others): bool
{
    foreach (array_keys(accounts_shared([$userid, ...$others])) as $pair) {
        if (in_array((string)$userid, explode('-', (string)$pair), true)) {
            return true;
        }
    }
    return false;
}

/**
 * Put a vote in the box, by the statement $sql, unless somebody from under the same roof is behind that name already: one hand, one vote for a name.
 * $first locks the name on the ballot, so of two such votes at the same moment the second sees the first. Null when counted, or why not.
 */
function hall_cast(int $userid, string $week, int $candidate, array $first, string $sql, array $with): ?string
{
    global $db;
    $why = null;
    $ok = $db->attempt(function () use ($db, $userid, $week, $candidate, $first, $sql, $with, &$why): bool {
        if (!hall_held($week) || $db->value(...$first) === null || $db->exec($sql, $with) !== 1) {
            return false;
        }
        $behind = array_map('intval', array_column($db->all('SELECT `voter` FROM `v4_hall_votes` WHERE `week` = ? AND `candidate` = ?', [$week, $candidate]), 'voter'));
        $why = hall_roof($userid, $candidate > 0 ? [$candidate, ...$behind] : $behind) ? 'Somebody from under your roof is behind that name already. You can still vote for another.' : null;
        return $why === null;
    });
    if (!$ok) {
        return $why ?? hall_vote_no($userid, $week);
    }
    progress_add($userid, 'votes_cast');
    return null;
}

/** One vote a week, in the city the player is in, and one in an election that is called in between. Null when counted, or why not. */
function hall_vote(int $userid, int $candidate, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $week = hall_ahead((int)$db->value('SELECT `location` FROM `users` WHERE `userid` = ?', [$userid], 0), $now);
    // the rules are in the statement itself, and the primary key (week, voter) takes one vote however many are sent
    return hall_cast($userid, $week, $candidate, ['SELECT 1 FROM `v4_hall_candidates` WHERE `week` = ? AND `userid` = ? FOR UPDATE', [$week, $candidate]],
        'INSERT IGNORE INTO `v4_hall_votes` (`week`, `voter`, `city`, `candidate`, `at`)
                   SELECT `c`.`week`, `u`.`userid`, `c`.`city`, `c`.`userid`, ? FROM `users` AS `u` INNER JOIN `v4_hall_candidates` AS `c` ON `c`.`week` = ? AND `c`.`userid` = ? AND `c`.`city` = `u`.`location`
                   WHERE `u`.`userid` = ? AND `u`.`level` >= ? AND `u`.`signedup` <= ?',
            [$now, $week, $candidate, $userid, MCC_HALL_VOTE_LEVEL, $now - MCC_HALL_VOTE_DAYS * 86400]);
}

/** Why a vote was not counted. */
function hall_vote_no(int $userid, string $week): string
{
    global $db;
    if ($db->value('SELECT `voter` FROM `v4_hall_votes` WHERE `week` = ? AND `voter` = ?', [$week, $userid]) !== null) {
        return $week[0] === 'S' ? 'You have used your vote in this election.' : 'You have used your vote this week.';
    }
    $me = $db->row('SELECT `level`, `signedup` FROM `users` WHERE `userid` = ?', [$userid]);
    return hall_vote_bar($me) ?? 'That name is not on the ballot in the city you are in.';
}

/** Give money to a city's fund. It cannot be taken back. */
function hall_give(int $userid, int $city, int $amount): ?string
{
    global $db;
    if ($amount < MCC_HALL_GIFT_MIN) {
        return 'The clerk does not open the book for less than ' . money_formatter(MCC_HALL_GIFT_MIN) . '.';
    }
    if (!isset(hall_state()[$city])) {
        return 'There is no such city.';
    }
    return $db->attempt(fn () => wallet_take($userid, 'money', $amount)
        && $db->exec('INSERT INTO `v4_hall_fund` (`city`, `balance`, `gifts`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `balance` = `balance` + VALUES(`balance`), `gifts` = `gifts` + VALUES(`gifts`)', [$city, $amount, $amount]) > 0
        && $db->exec('INSERT INTO `v4_hall_gifts` (`week`, `city`, `userid`, `amount`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `amount` = `amount` + VALUES(`amount`)', [turf_week(), $city, $userid, $amount]) > 0)
        ? null : 'You do not have that much on you.';
}

/** The Don's own row for this week, locked, or null if this player does not hold the office. For use inside a transaction. */
function hall_office(int $userid, int $city): ?array
{
    global $db;
    return $db->row('SELECT * FROM `v4_hall_terms` WHERE `city` = ? AND `week` = ? AND `userid` = ? AND `userid` > 0 AND `ousted` = 0 FOR UPDATE', [$city, turf_week(), $userid]);
}

/** The Don orders a public work from the fund. */
function hall_build(int $userid, int $city, string $work): ?string
{
    global $db;
    $w = MCC_HALL_WORKS[$work] ?? null;
    if ($w === null) {
        return 'That is not on the list.';
    }
    $why = 'Only the Don can sign for that.';
    $ok = $db->attempt(function () use ($db, $userid, $city, $work, $w, &$why) {
        if (hall_office($userid, $city) === null) {
            return false;
        }
        $now = time();
        $running = array_column($db->all('SELECT `work` FROM `v4_hall_works` WHERE `city` = ? AND `until` > ?', [$city, $now]), 'work');
        if (in_array($work, $running, true)) {
            $why = 'The city already has that. Order it again when it runs out.';
            return false;
        }
        if (count($running) >= MCC_HALL_WORKS_AT_ONCE) {
            $why = 'Three works at a time is all the city can staff.';
            return false;
        }
        if ($db->exec('UPDATE `v4_hall_fund` SET `balance` = `balance` - ?, `spent` = `spent` + ?, `works` = `works` + 1 WHERE `city` = ? AND `balance` >= ?', [$w['cost'], $w['cost'], $city, $w['cost']]) !== 1) {
            $why = 'The fund does not hold ' . money_formatter($w['cost']) . '.';
            return false;
        }
        $db->insert('v4_hall_works', ['city' => $city, 'work' => $work, 'userid' => $userid, 'cost' => $w['cost'], 'at' => $now, 'until' => $now + $w['hours'] * 3600]);
        if ($work === 'feast') {
            $db->exec('UPDATE `users` SET `energy` = LEAST(`maxenergy`, `energy` + CEIL(`maxenergy` * ? / 100)) WHERE `location` = ? AND `energy` < `maxenergy`', [MCC_HALL_FEAST_PERCENT, $city]);
        }
        return true;
    });
    if ($ok) {
        hall_told($userid, 'paid for a public work in ' . city_name($city) . ': ' . strtolower($w['name']), $city, 1);
    }
    return $ok ? null : $why;
}

/** Change the policy, once a term. It is remembered against the promise on the poster. */
function hall_decree(int $userid, int $city, string $policy): ?string
{
    global $db;
    if (!isset(MCC_HALL_POLICIES[$policy])) {
        return 'There is no such policy.';
    }
    $why = 'Only the Don can sign for that.';
    $ok = $db->attempt(function () use ($db, $userid, $city, $policy, &$why) {
        $t = hall_office($userid, $city);
        if ($t === null) {
            return false;
        }
        if ($t['policy'] !== $t['promise']) {
            $why = 'You have already changed the policy once. The city has to be able to plan.';
            return false;
        }
        if ($t['policy'] === $policy) {
            $why = 'That is the policy now.';
            return false;
        }
        return $db->exec('UPDATE `v4_hall_terms` SET `policy` = ? WHERE `city` = ? AND `week` = ?', [$policy, $city, turf_week()]) === 1;
    });
    if ($ok) {
        resident_named($GLOBALS['ir']['username'] ?? '') || power_note('hall', 'broke', $db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid], '') . ' went back on the poster in ' . city_name($city) . ', which now runs ' . MCC_HALL_POLICIES[$policy]['name'] . '.', ['weight' => 2, 'city' => $city, 'who' => $userid]);
        hall_told($userid, 'went back on a promise: ' . city_name($city) . ' now runs ' . MCC_HALL_POLICIES[$policy]['name'], $city);
    }
    return $ok ? null : $why;
}

/** Set the city's cut of street crime. */
function hall_set_tax(int $userid, int $city, int $tax): ?string
{
    global $db;
    if ($tax < 0 || $tax > MCC_HALL_TAX_MAX) {
        return 'The cut runs from 0% to ' . MCC_HALL_TAX_MAX . '%.';
    }
    $why = 'Only the Don can sign for that.';
    return $db->attempt(function () use ($db, $userid, $city, $tax, &$why) {
        $t = hall_office($userid, $city);
        if ($t === null) {
            return false;
        }
        if ((int)$t['tax'] === $tax) {
            $why = 'That is the cut now.';
            return false;
        }
        if ((int)$t['tax_at'] > time() - MCC_HALL_TAX_WAIT) {
            $why = 'You changed the cut less than a day ago.';
            return false;
        }
        $db->exec('DELETE FROM `v4_harrow_tax` WHERE `city` = ? AND `week` = ?', [$city, turf_week()]);       // this one is the Don's own (HarrowOrders.php)
        return $db->exec('UPDATE `v4_hall_terms` SET `tax` = ?, `tax_at` = ? WHERE `city` = ? AND `week` = ?', [$tax, time(), $city, turf_week()]) === 1;
    }) ? null : $why;
}

/** How many names throw the Don out. */
function hall_recall_need(int $votes): int
{
    return max(MCC_HALL_RECALL_MIN, $votes + 1);
}

/** Sign against the Don of the city the player is in. ['why' => null or a refusal, 'out' => true if this name finished it]. */
function hall_recall(int $userid, int $city): array
{
    global $db;
    $why = 'There is no Don here to throw out.';
    $out = false;
    $don = 0;
    $soul = '';
    $ok = $db->attempt(function () use ($db, $userid, $city, &$why, &$out, &$don, &$soul) {
        $week = turf_week();
        $t = $db->row("SELECT `userid`, `votes`, `soul` FROM `v4_hall_terms` WHERE `city` = ? AND `week` = ? AND (`userid` > 0 OR `soul` <> '') AND `ousted` = 0 FOR UPDATE", [$city, $week]);
        if ($t === null) {
            return false;
        }
        $don = (int)$t['userid'];
        $soul = $don > 0 ? '' : (string)$t['soul'];
        $me = $db->row('SELECT `level`, `signedup`, `location` FROM `users` WHERE `userid` = ?', [$userid]);
        $why = $don === $userid ? 'You cannot sign against yourself.' : ((int)$me['location'] !== $city ? 'You have to be in the city to sign.' : hall_vote_bar($me));
        if ($why !== null) {
            return false;
        }
        if ($db->exec('INSERT IGNORE INTO `v4_hall_recall` (`week`, `voter`, `city`, `at`) VALUES (?, ?, ?, ?)', [$week, $userid, $city, time()]) !== 1) {
            $why = 'You have signed once this week already.';
            return false;
        }
        if (hall_roof($userid, array_map('intval', array_column($db->all('SELECT `voter` FROM `v4_hall_recall` WHERE `week` = ? AND `city` = ?', [$week, $city]), 'voter')))) {
            $why = 'Somebody from under your roof has signed already. One roof, one name.';
            return false;
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_hall_recall` WHERE `week` = ? AND `city` = ?', [$week, $city]) >= hall_recall_need((int)$t['votes'])) {
            $out = $db->exec('UPDATE `v4_hall_terms` SET `ousted` = ? WHERE `city` = ? AND `week` = ? AND `ousted` = 0', [time(), $city, $week]) === 1;
        }
        return true;
    });
    if ($out && $soul !== '') {
        wire_post('event', 0, (hall_folk($soul)['name'] ?? 'The Don') . ' has been thrown out of City Hall in ' . city_name($city) . ', by petition', $city);
    } elseif ($out) {
        $name = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$don], '');
        if (resident_named($name)) {
            sway_give($don, -MCC_HALL_SWAY['out']);
            life_note($don, 'hall', 'was thrown out of City Hall in ' . city_name($city) . ', by petition');        // engine/mods/ResidentLives.php
            great_deed($don, 'fell');
        } else {
            event_add($don, 'The people of ' . e(city_name($city)) . " have had enough. You are no longer their Don. <a href='cityhall.php?city={$city}'>City Hall</a>");
        }
        wire_post('event', $don, 'was thrown out of City Hall in ' . city_name($city), $city);
        power_note('hall', 'recall', "{$name} was thrown out of City Hall in " . city_name($city) . '. Enough people had signed.', ['weight' => 3, 'city' => $city, 'who' => $don]);
        dons_hold();                                            // the government may have needed that chair
    }
    return ['why' => $ok ? null : $why, 'out' => $out];
}

/** The posters for next week in one city, players' first and then residents', oldest first, each with its count of players' votes. */
function hall_ballot(int $city, ?string $week = null): array
{
    global $db;
    $week ??= hall_ahead($city);
    return $db->all('SELECT `c`.`userid`, `c`.`pledge`, `c`.`policy`, `c`.`party`, `c`.`at`, `u`.`username`, `u`.`level`, (SELECT COUNT(*) FROM `v4_hall_votes` AS `v` WHERE `v`.`week` = `c`.`week` AND `v`.`city` = `c`.`city` AND `v`.`candidate` = `c`.`userid`) AS `votes`
                     FROM `v4_hall_candidates` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` WHERE `c`.`week` = ? AND `c`.`city` = ? ORDER BY `u`.`user_level` = 0, `c`.`at`, `c`.`userid` LIMIT 60', [$week, $city]);
}

/**
 * The changeover, on the first page load of a new week. One request claims it, in the same transaction as the work, so
 * it happens once and in full or not at all. Returns the number of cities with a new Don.
 */
function hall_settle(?int $now = null): int
{
    global $db, $set;
    $now ??= time();
    $week = turf_week($now);
    $last = (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_hall_week'", [], '');
    $set['engine_hall_week'] = $week;
    if ($last === $week) {
        return 0;
    }
    $elected = $folk = [];
    $done = $db->attempt(function () use ($db, $week, $last, $now, &$elected, &$folk, &$set) {
        $elected = $folk = [];
        if ($db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_hall_week' AND `conf_value` = ?", [$week, $last]) !== 1) {
            return false;
        }
        $db->run('INSERT IGNORE INTO `v4_hall_fund` (`city`) SELECT `cityid` FROM `cities`');
        // the term that ended: write down how it went, and pay the Don who finished it and built something
        $db->exec('UPDATE `v4_hall_terms` AS `t` INNER JOIN `v4_hall_fund` AS `f` ON `f`.`city` = `t`.`city` SET `t`.`raised` = `f`.`taxed` + `f`.`gifts`, `t`.`spent` = `f`.`spent`, `t`.`works` = `f`.`works`
                   WHERE `t`.`closed` = 0 AND `t`.`week` < ?', [$week]);
        foreach ($db->all('SELECT `t`.`city`, `t`.`userid`, `c`.`cityname`, `u`.`username` FROM `v4_hall_terms` AS `t` INNER JOIN `cities` AS `c` ON `c`.`cityid` = `t`.`city` INNER JOIN `users` AS `u` ON `u`.`userid` = `t`.`userid`
                           WHERE `t`.`closed` = 0 AND `t`.`week` < ? AND `t`.`ousted` = 0 AND `t`.`works` > 0 ORDER BY `t`.`userid`', [$week]) as $t) {
            if (resident_named($t['username'])) {
                sway_give((int)$t['userid'], MCC_HALL_SWAY['full']);          // residents hold no gold. People do remember who put the lamps in
                continue;
            }
            if (cast_named($t['username'])) {                                // nor do the Twelve take any for it (CastHall.php)
                event_add((int)$t['userid'], 'Your week as Don of ' . e($t['cityname']) . ' is over.');
                continue;
            }
            wallet_give((int)$t['userid'], 'crystals', MCC_HALL_STIPEND);
            event_add((int)$t['userid'], 'Your week as Don of ' . e($t['cityname']) . ' is over. The city gave you ' . MCC_HALL_STIPEND . ' gold for what you built.');
        }
        $db->exec('UPDATE `v4_hall_terms` SET `closed` = 1 WHERE `closed` = 0 AND `week` < ?', [$week]);
        $db->exec('UPDATE `v4_hall_fund` SET `taxed` = 0, `gifts` = 0, `spent` = 0, `works` = 0, `balance` = `balance` + IF(`balance` < ?, ?, 0)', [MCC_HALL_GRANT_BELOW, MCC_HALL_GRANT]);
        // the count
        $by_city = [];
        foreach ($db->all('SELECT `c`.*, `u`.`username`, `t`.`cityname`, COUNT(`v`.`voter`) AS `votes` FROM `v4_hall_candidates` AS `c` LEFT JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid`
                           LEFT JOIN `cities` AS `t` ON `t`.`cityid` = `c`.`city` LEFT JOIN `v4_hall_votes` AS `v` ON `v`.`week` = `c`.`week` AND `v`.`candidate` = `c`.`userid`
                           WHERE `c`.`settled` = 0 AND `c`.`week` <= ? GROUP BY `c`.`week`, `c`.`userid` ORDER BY `c`.`city`, `votes` DESC, `c`.`at`, `c`.`userid`', [$week]) as $c) {
            if ($c['username'] === null) {
                continue;
            }
            if ($c['week'] === $week && $c['cityname'] !== null) {
                $by_city[(int)$c['city']][] = $c;
                continue;
            }
            // nobody loaded a page for a whole week, so there was no term to win: the deposit goes back
            wallet_give((int)$c['userid'], 'money', (int)$c['deposit']);
            resident_named($c['username']) || event_add((int)$c['userid'], 'The election you stood in never got counted. Your deposit of ' . money_formatter((int)$c['deposit']) . ' is back in your pocket.');
        }
        if (hall_is_new($week)) {
            $folk = hall_settle_new($week, $by_city, $elected, $now);
            $by_city = [];
        }
        foreach ($by_city as $city => $posters) {                 // an election that was begun before the city's own people could stand
            $turnout = array_sum(array_map(intval(...), array_column($posters, 'votes')));
            foreach ($posters as $i => $c) {
                $votes = (int)$c['votes'];
                $won = $i === 0 && $votes > 0;               // most votes; a tie goes to the poster that went up first
                $back = $votes > 0 && $votes * 100 >= $turnout * MCC_HALL_KEEP_PERCENT;
                if ($won) {
                    $db->run('INSERT IGNORE INTO `v4_hall_terms` (`city`, `week`, `userid`, `promise`, `policy`, `votes`, `turnout`) VALUES (?, ?, ?, ?, ?, ?, ?)', [$city, $week, (int)$c['userid'], $c['policy'], $c['policy'], $votes, $turnout]);
                    $elected[] = [(int)$c['userid'], $city, (string)$c['cityname'], $votes, MCC_HALL_POLICIES[$c['policy']]['name']];
                }
                if ($back) {
                    wallet_give((int)$c['userid'], 'money', (int)$c['deposit']);
                } else {
                    $db->exec('UPDATE `v4_hall_fund` SET `balance` = `balance` + ? WHERE `city` = ?', [(int)$c['deposit'], $city]);
                }
                $said = $votes . ($votes === 1 ? ' vote' : ' votes') . ' of ' . $turnout . ' in ' . e((string)$c['cityname']);
                event_add((int)$c['userid'], ($won ? "You won. {$said}: you are Don for the week. <a href='cityhall.php?city={$city}'>Your desk is waiting</a>." : "You lost. {$said}.")
                    . ($back ? ' Your deposit is back in your pocket.' : ' Your deposit went to the city fund.'));
            }
        }
        $db->exec('UPDATE `v4_hall_candidates` SET `settled` = 1 WHERE `settled` = 0 AND `week` <= ?', [$week]);
        $db->run('INSERT IGNORE INTO `v4_hall_terms` (`city`, `week`) SELECT `cityid`, ? FROM `cities`', [$week]);     // everywhere else, a caretaker
        $set['engine_hall_dons'] = implode(',', array_column(array_filter($elected, fn (array $e): bool => !resident_named($e[5] ?? '')), 1));       // players: residents are in every city every week, as characters are, and would keep other news out
        $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_hall_dons'", [$set['engine_hall_dons']]);
        // old ballots are of no use once counted; the terms are the record and are kept
        $old = turf_week($now - 28 * 86400);
        foreach (['votes', 'recall', 'gifts', 'candidates', 'favour', 'polls'] as $t) {
            $db->exec("DELETE FROM `v4_hall_{$t}` WHERE `week` < ?", [$old]);
        }
        $db->exec('DELETE FROM `v4_hall_works` WHERE `until` < ?', [$now - 28 * 86400]);
        return true;
    });
    return $done ? hall_announce($elected, $folk) : 0;
}

/** Tell the city who won. $elected and $folk: as hall_settle_new() leaves them. Returns how many of the first there are. */
function hall_announce(array $elected, array $folk): int
{
    $theirs = [];
    foreach ($elected as $one) {
        [$who, $city, $name, $votes, $policy, $called, $party, $said] = $one + [5 => '', 6 => '', 7 => ''];
        if ($called !== '') {
            power_note('hall', 'elected', "{$called} is Don of {$name}" . ($party !== '' ? ', for ' . lcfirst(hall_party($party)['name']) : '') . ", {$said}. The policy: {$policy}.", ['weight' => resident_named($called) ? 2 : 3, 'city' => $city, 'who' => $who]);
        }
        if (resident_named($called)) {
            sway_give($who, MCC_HALL_SWAY['won']);
            $theirs[$city] = $called;
            continue;
        }
        wire_post('event', $who, "is the new Don of {$name}, on {$votes} " . ($votes === 1 ? 'vote' : 'votes') . ". The policy: {$policy}", $city);
    }
    if ($theirs) {
        wire_post('event', 0, 'The count is in. Residents have City Hall in ' . count($theirs) . (count($theirs) === 1 ? ' city' : ' cities') . ': ' . implode(', ', array_map(fn (int $c, string $who): string => $who . ' in ' . city_name($c), array_keys(array_slice($theirs, 0, 3, true)), array_slice($theirs, 0, 3))) . (count($theirs) > 3 ? ' and others' : ''));
    }
    if ($folk) {
        wire_post('event', 0, 'The count is in. The city\'s own people have City Hall in ' . count($folk) . (count($folk) === 1 ? ' city' : ' cities') . ': ' . implode(', ', array_map(fn (int $c, string $who): string => $who . ' in ' . city_name($c), array_keys(array_slice($folk, 0, 4, true)), array_slice($folk, 0, 4)))
            . (count($folk) > 4 ? ' and others' : ''));
    }
    return count($elected);
}

/**
 * The count in every city under the rules of HallCampaign.php, inside the changeover. $by_city has the players' and residents' posters with their votes. Adds those of them who won to
 * $elected and returns [city => name] of the characters who did. $only: these cities, for an election called in the middle of a week: whoever wins takes the office for the rest of $term,
 * from a caretaker, a character or a resident, and never from a player.
 */
function hall_settle_new(string $week, array $by_city, array &$elected, int $now, ?array $only = null, string $term = '', array $rig = []): array
{
    global $db;
    $votes = hall_folk_votes($week);
    $favour = hall_favours($week);
    $polls = hall_polls($week);
    $funds = array_column($db->all('SELECT `city`, `balance` FROM `v4_hall_fund`'), 'balance', 'city');
    $folk = [];
    foreach ($db->all('SELECT `cityid`, `cityname` FROM `cities` ORDER BY `cityid`') as $row) {
        $city = (int)$row['cityid'];
        if ($only !== null && !in_array($city, $only, true)) {
            continue;
        }
        $posters = $by_city[$city] ?? [];
        usort($posters, fn (array $a, array $b): int => [(int)$a['at'], (int)$a['userid']] <=> [(int)$b['at'], (int)$b['userid']]);
        $race = hall_count($city, $week, $posters, $votes[$city] ?? [], $favour[$city] ?? [], 7, $polls[$city] ?? []);
        $race = isset($rig[$city]) ? string_rig_race($race, $rig[$city]) : $race;                  // StringsRig.php
        $won = $race['won'];
        if ($won !== null && $only !== null) {
            hall_seat($city, $term);
        }
        if ($won !== null) {
            $db->run('INSERT IGNORE INTO `v4_hall_terms` (`city`, `week`, `userid`, `soul`, `promise`, `policy`, `votes`, `turnout`, `score`, `outof`, `backed`, `party`, `polled`, `polls`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$city, $only !== null ? $term : $week, (int)$won['userid'], $won['soul'], $won['policy'], $won['policy'], $won['votes'], $race['voters'], $won['score'], $race['total'], implode(',', $won['crowds']), $won['party'] ?? '', $won['polled'], $race['polls']]);
        }
        if ($won !== null && $won['soul'] !== '') {
            $folk[$city] = $won['username'];
            $work = hall_folk($won['soul'])['signs'];
            $w = MCC_HALL_WORKS[$work];
            // the one public work they sign for, if the fund has it
            if ((int)($funds[$city] ?? 0) >= $w['cost'] && $db->exec('UPDATE `v4_hall_fund` SET `balance` = `balance` - ?, `spent` = `spent` + ?, `works` = `works` + 1 WHERE `city` = ? AND `balance` >= ?', [$w['cost'], $w['cost'], $city, $w['cost']]) === 1) {
                $db->insert('v4_hall_works', ['city' => $city, 'work' => $work, 'userid' => 0, 'cost' => $w['cost'], 'at' => $now, 'until' => $now + $w['hours'] * 3600]);
            }
        }
        foreach ($race['posters'] as $c) {
            if ($c['soul'] !== '') {
                continue;
            }
            $id = (int)$c['userid'];
            $in = $won !== null && $won['key'] === $c['key'];
            $back = $c['score'] > 0 && $c['score'] * 100 >= $race['total'] * MCC_HALL_KEEP_PERCENT;
            if ($in) {
                $elected[] = [$id, $city, (string)$row['cityname'], $c['votes'], MCC_HALL_POLICIES[$c['policy']]['name'], (string)$c['username'], (string)($c['party'] ?? ''), "with {$c['score']} of {$race['total']} at the count"];
            }
            if ($back) {
                wallet_give($id, 'money', (int)$c['deposit']);
            } else {
                $db->exec('UPDATE `v4_hall_fund` SET `balance` = `balance` + ? WHERE `city` = ?', [(int)$c['deposit'], $city]);
            }
            if ($c['resident']) {
                $back || resident_book('deposit', -(int)$c['deposit']);
                $in || sway_give($id, MCC_HALL_SWAY['stood']);                // they are known for it now, whatever it was
                continue;
            }
            $said = "{$c['score']} of {$race['total']} at the count in " . e((string)$row['cityname']) . ', from ' . hall_backers($c['votes'], count($c['crowds']), $c['polled']);
            event_add($id, ($in ? "You won. {$said}: you are Don for " . ($only !== null ? 'the rest of the week' : 'the week') . ". <a href='cityhall.php?city={$city}'>Your desk is waiting</a>."
                : "You lost. {$said}. " . ($won !== null ? e($won['username']) . " has the office, with {$won['score']}." : 'Nobody had two people behind them, so the caretaker keeps the keys.'))
                . ($back ? ' Your deposit is back in your pocket.' : ' Your deposit went to the city fund.'));
        }
    }
    return $folk;
}

/** Clear a city's desk in the middle of a week, for whoever was just elected: what the last one in the chair was told to do, what was signed against them and what they built is not the next one's. */
function hall_seat(int $city, string $week): void
{
    global $db;
    foreach (['v4_hall_terms', 'v4_hall_recall', 'v4_harrow_tax', 'v4_harrow_policy'] as $t) {
        $db->exec("DELETE FROM `{$t}` WHERE `city` = ? AND `week` = ?", [$city, $week]);
    }
    $db->exec('UPDATE `v4_hall_fund` SET `works` = 0 WHERE `city` = ?', [$city]);
}

/** "2 voters, 3 crowds and 120 residents" */
function hall_backers(int $votes, int $crowds, int $residents = 0): string
{
    $n = array_filter([$votes > 0 ? $votes . ($votes === 1 ? ' voter' : ' voters') : '', $crowds > 0 ? $crowds . ($crowds === 1 ? ' crowd' : ' crowds') : '', $residents > 0 ? number_format($residents) . ($residents === 1 ? ' resident' : ' residents') : '']);
    $last = array_pop($n);
    return $last === null ? 'nobody at all' : ($n ? implode(', ', $n) . ' and ' : '') . $last;
}

/** Runs as each page draws its skyline. Settings are already loaded, so on every day but Monday it is one comparison. */
function hall_tick(array $ir): string
{
    global $set;
    if (($set['engine_hall_week'] ?? '') !== turf_week()) {
        hall_settle();
        hall_state(true);
    }
    return '';
}

/** Under the skyline, when nothing louder is going on: who runs this city, and how. No query in a city without a Don; nothing about a character, who is there every week and would keep other news out. */
function hall_scene(array $ir): string
{
    global $set;
    if (($snap = hall_snap((int)$ir['location'])) !== null) {
        return 'An election has been called: ' . e(city_name((int)$ir['location'])) . ' chooses a Don at ' . date('H:i', $snap['ends']);
    }
    if (!in_array((string)$ir['location'], explode(',', (string)($set['engine_hall_dons'] ?? '')), true)) {
        return '';
    }
    $c = hall_state()[(int)$ir['location']] ?? null;
    return $c === null || $c['don'] === 0 ? '' : 'Don ' . e($c['don_name']) . ' runs it: ' . e(hall_policy($c['own_policy'])['name']) . ($c['own'] > 0 ? ", {$c['own']}% cut" : '');
}

$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'hall_tick');       // first, and it never says anything, so nothing can stop it running
$GLOBALS['mcc_scene_notes'][] = 'hall_scene';
bonus_provide('hall_bonus', 'City Hall', 'cityhall.php');
progress_listen('hall_progress');
require_once __DIR__ . '/HallCampaign.php';
require_once __DIR__ . '/HallTable.php';

/**
 * The building, drawn from the city's number: its own width, columns, roof, clock and stone. $don hangs from the
 * balcony; the crowd on the steps is the number who have voted; lamps are lit while the city pays for them.
 */
function hall_building(int $city, int $don, int $votes, bool $lamps, ?int $now = null, string $soul = ''): string
{
    $now ??= time();
    $r = art_random($city * 389 + 71);
    [$stone, $shade, $dark] = [['#8E8571', '#6F6757', '#3C372E'], ['#7E8582', '#626967', '#343938'], ['#9A7F63', '#77614B', '#40342A'], ['#85808C', '#67636E', '#37353C']][$r(0, 3)];
    $cols = $r(3, 5) * 2;
    $w = $cols * 42 + 60;
    $roof = $r(0, 3);                                          // dome, tower, stepped tower, twin turrets
    $x0 = 450 - intdiv($w, 2);
    $x1 = 450 + intdiv($w, 2);
    $o = "<svg class='hall-art' viewBox='-150 0 1200 420' preserveAspectRatio='xMidYMax slice' aria-hidden='true'>";
    // wings
    $ww = $r(110, 190);
    $wt = $r(196, 214);
    foreach ([$x0 - $ww, $x1] as $k => $x) {
        $o .= "<path d='M{$x} 350V{$wt}h{$ww}V350z' fill='{$shade}'/><path d='M" . ($x - 6) . " {$wt}h" . ($ww + 12) . "v-9h-" . ($ww + 12) . "z' fill='{$stone}'/>";
        for ($i = 0, $n = intdiv($ww, 36); $i < $n; $i++) {
            $wx = $x + 12 + $i * intdiv($ww - 14, $n);
            foreach ([$wt + 20, $wt + 78] as $wy) {
                $o .= "<path d='M{$wx} {$wy}h16v34h-16z' fill='" . ($r(0, 2) === 0 ? '#E9BE5B' : $dark) . "'/><path d='M" . ($wx + 8) . " {$wy}v34M{$wx} " . ($wy + 14) . "h16' stroke='{$shade}' stroke-width='2'/>";
            }
        }
    }
    // what stands on the roof
    $clock = 0;
    if ($roof === 0) {
        $o .= "<path d='M385 128h130v-22h-130z' fill='{$shade}'/><path d='M392 106c0 -76 116 -76 116 0z' fill='{$stone}'/><path d='M450 49c-20 14 -24 34 -24 57M450 49c20 14 24 34 24 57' stroke='{$shade}' stroke-width='3' fill='none'/><path d='M443 50v-18h14v18z' fill='{$shade}'/>";
        $flag = 32;
    } elseif ($roof === 3) {
        foreach ([$x0 + 4, $x1 - 52] as $x) {
            $o .= "<path d='M{$x} 132v-52h48v52z' fill='{$stone}'/><path d='M" . ($x - 4) . " 80l28 -40l28 40z' fill='{$dark}'/><path d='M" . ($x + 17) . " 92h14v26h-14z' fill='#E9BE5B'/>";
        }
        $flag = 78;
    } else {
        $t = $roof === 1 ? 20 : 42;
        $o .= "<path d='M412 132V{$t}h76V132z' fill='{$stone}'/>" . ($roof === 2 ? "<path d='M400 132v-28h100v28z' fill='{$shade}'/>" : "<path d='M406 {$t}l44 -14l44 14z' fill='{$dark}'/>");
        $clock = $t + 34;
        $flag = $roof === 2 ? 42 : 7;
    }
    $flag = max(6, $flag);
    // front: attic, columns, doors
    $o .= "<path d='M{$x0} 350V170h{$w}V350z' fill='{$shade}'/><path d='M" . ($x0 - 14) . " 172L450 " . $r(112, 124) . "L" . ($x1 + 14) . " 172z' fill='{$stone}'/><path d='M" . ($x0 + 34) . " 166L450 132L" . ($x1 - 34) . " 166z' fill='{$shade}'/>";
    $o .= "<path d='M" . ($x0 - 14) . " 172h" . ($w + 28) . "v16h-" . ($w + 28) . "z' fill='{$stone}'/><path d='M" . ($x0 - 14) . " 188h" . ($w + 28) . "v5h-" . ($w + 28) . "z' fill='{$dark}'/>";
    $o .= "<path d='M{$x0} 193h{$w}v157h-{$w}z' fill='{$dark}'/>";
    for ($i = 0; $i < $cols; $i++) {
        $x = $x0 + 30 + $i * 42 + 8;
        if ($i < $cols - 1 && $i !== intdiv($cols, 2) - 1) {
            $o .= "<path d='M" . ($x + 30) . " 214h14v44h-14zM" . ($x + 30) . " 278h14v44h-14z' fill='" . ($r(0, 1) ? '#E9BE5B' : '#1A1815') . "'/>";
        }
        $o .= "<path d='M{$x} 201h26v-8h-26zM" . ($x + 3) . " 201h20v140h-20zM{$x} 341h26v9h-26z' fill='{$stone}'/><path d='M" . ($x + 16) . " 201h7v140h-7z' fill='{$shade}'/>";
    }
    $o .= "<path d='M434 350v-62c0 -18 32 -18 32 0v62z' fill='#E9BE5B'/><path d='M450 275v75' stroke='{$dark}' stroke-width='3'/>";
    if ($clock) {
        $a = deg2rad(((int)date('G', $now) % 12) * 30 + (int)date('i', $now) / 2);
        $b = deg2rad((int)date('i', $now) * 6);
        $o .= "<circle cx='450' cy='{$clock}' r='21' fill='#F3E7C4' stroke='{$dark}' stroke-width='4'/><path d='M450 {$clock}L" . round(450 + 10 * sin($a), 1) . ' ' . round($clock - 10 * cos($a), 1) . "M450 {$clock}L" . round(450 + 15 * sin($b), 1) . ' ' . round($clock - 15 * cos($b), 1) . "' stroke='#1A1815' stroke-width='3' stroke-linecap='round'/>";
    }
    $o .= "<path d='M450 {$flag}V" . ($roof === 3 ? 124 : $flag + 6) . "' stroke='{$dark}' stroke-width='3'/>";
    // the Don, hung from the front, or an empty hook
    if ($don > 0 || $soul !== '') {
        $o .= "<path d='M414 196h72v96l-36 -14l-36 14z' fill='#7E2420'/><path d='M414 196h72v5h-72z' fill='#D9A93A'/>" . str_replace('<svg ', "<svg x='424' y='206' " . ($don > 0 ? "width='52' height='52' " : ''), $don > 0 ? art_face($don) : souls_face($soul, 52))
            . "<path d='M424 206h52v52h-52z' fill='none' stroke='#D9A93A' stroke-width='3'/>";
    }
    // steps, street, lamps
    foreach ([350 => 0, 360 => 16, 370 => 32] as $y => $out) {
        $o .= "<path d='M" . ($x0 - $out) . " {$y}h" . ($w + $out * 2) . "v10h-" . ($w + $out * 2) . "z' fill='" . ($out === 16 ? $shade : $stone) . "'/>";
    }
    $o .= "<path d='M-150 380h1200v40H-150z' fill='#0E0E11'/><path d='M-150 350H" . ($x0 - $ww) . "v30H-150zM" . ($x1 + $ww) . " 350H1050v30H" . ($x1 + $ww) . "z' fill='#131317'/>";
    foreach ([$x0 - 74, $x1 + 74] as $x) {
        $o .= ($lamps ? "<path d='M" . ($x - 7) . " 276L" . ($x - 54) . " 392h108L" . ($x + 7) . " 276z' fill='#F2CF6B' opacity='.13'/>" : '')
            . "<path d='M" . ($x - 2) . " 390V280h4v110zM" . ($x - 9) . " 280l3 -20h12l3 20z' fill='#08080A'/><path d='M" . ($x - 6) . " 278l2 -14h8l2 14z' fill='" . ($lamps ? '#FFE7A3' : '#3A382F') . "'/>";
    }
    // the crowd
    for ($i = 0, $n = min(26, $votes); $i < $n; $i++) {
        $x = 450 + (($i % 2) ? 1 : -1) * (14 + intdiv($i, 2) * 23) + $r(-4, 4);
        $y = 386 + $r(0, 12);
        $o .= "<path d='M" . ($x - 10) . " 420V{$y}q0 -11 10 -12q10 1 10 12V420z' fill='#050506'/><circle cx='{$x}' cy='" . ($y - 18) . "' r='6.500' fill='#050506'/><path d='M" . ($x - 11) . ' ' . ($y - 20) . "h22l-5 -3v-6h-12v6z' fill='#050506'/>";
    }
    return $o . '</svg>';
}
