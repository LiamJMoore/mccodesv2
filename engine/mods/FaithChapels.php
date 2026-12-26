<?php
declare(strict_types=1);

/**
 * LMCodes: the chapels of what residents believe (Faith.php): who preaches, what about, where the plate goes, feasts, splits, feuds, and a preacher at City Hall. The words are in engine/faith/pulpit.php.
 *
 * A CHAPEL is one faith's room in one city (v4_chapels), and its flock is whoever lives there and holds with it. Somebody who believes enough and wants enough (MCC_CHAPEL_FOUNDER) opens one when there are
 * MCC_CHAPEL_LEAST of them. A city has room for MCC_CHAPEL_CITY. Each has a turn about every six hours (faith_chapel_turn()), one chapel in one step, and everything a chapel does happens in a turn of its own.
 *
 *   day      once a day the plate goes round, last week's idea of what it is for is thought over, and there is a sermon. What is left of the turn comes a quarter of an hour later
 *   fervour  0 to 100: how full of itself it is. It goes to where the sermon, the size, the preacher and what has happened take it, and people hear it from the street (faith_scores())
 *   strain   0 to 100: how badly they agree. Signs, sermons, a crowd, and a hand in the plate. At MCC_CHAPEL_BREAKS somebody walks out and takes some of them along, or the preacher has to go
 *   feud     two chapels of one city that are not speaking. Nobody is hurt, and no money moves: benches do
 *
 * THE MONEY. The plate is asked of residents who have put something by (v4_resident_means, where no player can reach), a very small part of it and never under harrow_floor(). Whoever owns a company with a player in
 * it is not asked and gets nothing: their savings may have to pay that player one day. What is on the plate goes to the poorest of the flock, into the till of a company without a player in it, to Old Man Harrow, or,
 * now and then, into the preacher. taken = given + plate, for every chapel, always: whatever moves money moves both ends of it in one transaction.
 *
 * PLAYERS. None is in a flock, on the plate or in a pulpit. One may hold the keys (`keeper`, FaithPew.php) and say what the sermon is about and where the plate goes, and never touches it. A preacher
 * does not stand for Don against a player, and what people believe does not sway a vote with a player on the ballot (faith_sides()).
 *
 * Every step runs under the residents' lock. Locks: a company, people, their savings, the chapel, v4_believers, a faith, and v4_harrow last. A plate is read without a lock and taken with a condition: nobody else
 * moves it while the residents' lock is held, and if somebody did, the whole of it is undone.
 */
const MCC_CHAPEL_FOUNDER = [65, 60];       // how firmly somebody has to believe, and how much they have to want, to open one
const MCC_CHAPEL_LEAST = 12;               // believers in a city before there is one...
const MCC_CHAPEL_FEW = 4;                  // ...and it shuts when there are fewer than this
const MCC_CHAPEL_CITY = 4;                 // in one city at most
const MCC_CHAPEL_EVERY = 6 * 3600;         // seconds between two turns of one
const MCC_CHAPEL_SOON = 900;               // from the plate and the sermon to the rest of it
const MCC_CHAPEL_GIVERS = 60;              // people the plate goes past in a day
const MCC_CHAPEL_GIVE = [5, 20000];        // in a thousand, of what somebody has put by, and the most of it
const MCC_CHAPEL_POOR = [3000, 6, 30];     // dollars for each of the poor, where it can be done with so many of them at least and at most
const MCC_CHAPEL_CROWD = 250;              // more than this do not agree about anything
const MCC_CHAPEL_BREAKS = 90;              // strain
const MCC_CHAPEL_DEAF = [36, 8 * 86400];   // a preacher with less fervour in the room than this, after so long, is thanked
const MCC_CHAPEL_HOME = 21 * 86400;        // how old a chapel of people who walked out has to be before they may think better of it
const MCC_CHAPEL_SPLIT = [20, 40];         // percent of a flock that walks out
const MCC_CHAPEL_FEAST = [9, 16];          // days from one feast to the next
const MCC_CHAPEL_FEUD = [3, 6];            // days a feud lasts...
const MCC_CHAPEL_FEUDS = 3;                // ...how many there are at once in the whole country...
const MCC_CHAPEL_PEACE = 10 * 86400;       // ...and how long the two of them are tired of it afterwards
const MCC_CHAPEL_HALL = 40;                // a flock of this size thinks its preacher would do for Don
const MCC_CHAPEL_SWAY = ['rises' => 6, 'full' => 1, 'shame' => 15, 'falls' => 6, 'won' => 8, 'lost' => 6, 'splits' => 10];
const MCC_CHAPEL_VOTE = ['own' => 6, 'faith' => 3, 'foe' => 4];      // what it weighs with a voter who is standing: from their own chapel, of their faith, or from a chapel theirs is not speaking to
const MCC_CHAPEL_DOORS = ['club', 'brewery', 'cart'];      // companies that can feed people
/** Where a plate can go. 'owed' is for the creed that owes, 'feast' and 'hall' are kept until there is one. */
const MCC_CHAPEL_GOES = ['poor' => 'The poorest of the flock', 'roof' => 'A business that needs it', 'owed' => 'Old Man Harrow', 'feast' => 'The next feast', 'hall' => 'A poster for the preacher', 'purse' => 'The preacher'];
/** What a sermon can be about: [name, what it does to fervour, and to strain, the creeds that like to hear it]. */
const MCC_CHAPEL_THEMES = [
    'rent' => ['The rent', 2, 1, ['owed' => 6, 'landlord' => 3]],
    'roof' => ['The roof', 3, 0, ['landlord' => 6, 'tide' => 1]],
    'train' => ['The train', 2, 0, ['waits' => 7]],
    'neighbours' => ['The neighbours', 0, -3, ['landlord' => 3, 'waits' => 2, 'tide' => 2, 'lamp' => 2]],
    'hall' => ['City Hall', 5, 2, ['landlord' => 4, 'sums' => 3]],
    'plate' => ['The plate', -4, 1, ['owed' => 4, 'sums' => 2]],
    'patience' => ['Patience', -3, -2, ['waits' => 4, 'owed' => 2, 'tide' => 2]],
    'foe' => ['People who are wrong', 9, 4, ['lamp' => 2, 'sums' => 1, 'landlord' => 1]],
    'sums' => ['Who is counting', 2, 1, ['sums' => 7, 'owed' => 3]],
    'river' => ['The river', 2, 0, ['tide' => 7, 'waits' => 1]],
    'lamp' => ['The light upstairs', 4, 1, ['lamp' => 7, 'waits' => 1]],
    'kettle' => ['Nothing much, and a cup of tea', 1, -4, ['tide' => 2, 'lamp' => 2, 'landlord' => 2, 'waits' => 2]],
];
const MCC_CHAPEL_COLOURS = ['#c96f4a', '#6f8fc9', '#b56fa5', '#7fa650', '#c98fa0', '#4fa3b5', '#a08a5b', '#d0a24f', '#8f9aa3'];

/* ---- small things ---- */

/** The day as one number, by which a chapel knows that it has had its plate and its sermon. */
function faith_chapel_day(int $now): int
{
    return (int)date('Ymd', $now);
}

/** One chapel as whole numbers, or null. $open: only while it is. */
function faith_chapel_get(int $id, bool $open = true): ?array
{
    global $db;
    $c = $db->row('SELECT * FROM `v4_chapels` WHERE `id` = ?' . ($open ? ' AND `ended` = 0' : ''), [$id]);
    return $c === null ? null : faith_ints($c);
}

/** SQL about `r`: they live where they live, and no flood, act or war has put them there for the time being, or has them at a front. Whoever took them away brings them back. */
function faith_settled_sql(): string
{
    return act_unmoved_sql() . ' AND ' . nation_war_free();
}

/** Whether a preacher ($p of faith_chapel_soul()) is only away: called up, or taken to another city until something is over. The pulpit is theirs when they come back. */
function faith_chapel_away(array $c, array $p): bool
{
    return $p['faith'] === $c['faith'] && ($p['front'] === 1 || ($p['moved'] === 1 && $p['home'] !== $c['city']));
}

/** A resident as a chapel needs to know them, or null when it is not one, or not one who is here. */
function faith_chapel_soul(int $id): ?array
{
    global $db;
    $p = $id > 0 ? $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `r`.`trade`, `r`.`temper`, `r`.`home`, COALESCE(`b`.`faith`, 0) AS `faith`, COALESCE(`b`.`belief`, 0) AS `belief`,
        EXISTS (SELECT 1 FROM `v4_nation_war_people` AS `wp` WHERE `wp`.`userid` = `r`.`userid` AND `wp`.`kind` = \'v\' AND `wp`.`state` < 5) AS `front`, NOT (' . faith_settled_sql() . ') AS `moved` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid`
        LEFT JOIN `v4_believers` AS `b` ON `b`.`userid` = `r`.`userid` WHERE `r`.`userid` = ? AND `r`.`state` = 1 AND `u`.`user_level` = 0', [$id]) : null;
    return $p === null ? null : ['username' => resident_plain((string)$p['username'])] + faith_ints($p);
}

/** Everybody of one faith who lives in one city, by number, and at most $most. Out of the index of who lives where, and then each by key: left to itself the database goes through the whole faith for every one of them. */
function faith_chapel_folk(int $faith, int $city, int $most = 20000): array
{
    global $db;
    return array_map('intval', array_column($db->all('SELECT STRAIGHT_JOIN `r`.`userid` FROM `v4_residents` AS `r` FORCE INDEX (`at_home`) INNER JOIN `v4_believers` AS `b` FORCE INDEX (PRIMARY) ON `b`.`userid` = `r`.`userid` AND `b`.`faith` = ? WHERE `r`.`state` = 1 AND `r`.`home` = ? LIMIT ' . $most, [$faith, $city]), 'userid'));
}

/** Something about a chapel, for the record: $key is a line of engine/faith/pulpit.php. $with: more names for it, $more: who and other. */
function faith_chapel_note(array $c, string $kind, int $weight, string $key, int $now, array $with = [], array $more = []): void
{
    $line = faith_line('pulpit', $key, "{$key}/{$c['id']}/" . intdiv($now, 3600), $with + ['chapel' => $c['name'], 'city' => city_name($c['city']), 'faith' => faiths()[$c['faith']]['name'] ?? 'Nobody in particular']);
    faith_note($kind, $weight, ucfirst($line), $more + ['city' => $c['city'], 'faith' => $c['faith'], 'chapel' => $c['id'], 'at' => $now]);
}

/** More or less of them at once. What is in the row is counted from, so nothing that another part of the game has just put there is lost. $souls: how many there are, when somebody has counted. */
function faith_chapel_stir(int $id, int $fervour, int $strain = 0, int $souls = 0): void
{
    global $db;
    $db->exec('UPDATE `v4_chapels` SET `fervour` = LEAST(100, GREATEST(0, CAST(`fervour` AS SIGNED) + ?)), `strain` = LEAST(100, GREATEST(0, `strain` + ?))' . ($souls > 0 ? ", `souls` = {$souls}" : '') . ' WHERE `id` = ?', [$fervour, $strain, $id]);
}

/** When a chapel has its next feast: nine to sixteen days from now, the same whoever asks today. */
function faith_feast_next(int $id, int $now): int
{
    [$least, $most] = MCC_CHAPEL_FEAST;
    return $now + 86400 * ($least + faith_pick("feast/{$id}/" . faith_chapel_day($now), $most - $least + 1));
}

/** What a chapel calls its feast. $c: its row. */
function faith_feast_name(array $c): string
{
    $creed = faiths()[$c['faith']]['creed'] ?? 'waits';
    return faith_line('pulpit', "feast_{$creed}", "feast/{$c['id']}");
}

/* ---- open and shut ---- */

/** A name for a new one, which no other chapel that is open has. */
function faith_chapel_name(string $creed, int $faith, int $city): string
{
    $has = array_column(faith_chapels(), 'name');
    for ($i = 0; $i < 12; $i++) {
        $name = faith_line('pulpit', "name_{$creed}", "name/{$faith}/{$city}/{$i}", ['street' => faith_line('pulpit', 'street', "street/{$faith}/{$city}/{$i}")]);
        if (!in_array($name, $has, true)) {
            break;
        }
    }
    return $name;
}

/** Whether a city has room for a chapel of this faith. No query when the chapels have been read. */
function faith_chapel_room(int $faith, int $city, int $over = 0): bool
{
    $here = array_filter(faith_chapels(), fn (array $c): bool => $c['city'] === $city);
    return count($here) < MCC_CHAPEL_CITY + $over && !in_array($faith, array_column($here, 'faith'), true);
}

/** $id has looked round and there is nowhere to go of an evening: if there are enough of them, and room, they open a chapel and preach in it. Its number, or 0. */
function faith_chapel_wanted(int $faith, int $city, int $id): int
{
    if ($city < 1 || !faith_chapel_room($faith, $city) || count(faith_chapel_folk($faith, $city, MCC_CHAPEL_LEAST)) < MCC_CHAPEL_LEAST) {
        return 0;
    }
    return faith_chapel_open($faith, $city, $id);
}

/**
 * Open one: everybody of that faith who lives there has a pew at once. $preacher: who, or 0 for whoever rises among them. $name: '' for one of its creed's own. Its number, or 0 when the faith is not there,
 * the city has no room, or it has one. A transaction of its own, or a part of the caller's.
 */
function faith_chapel_open(int $faith, int $city, int $preacher = 0, string $name = '', ?int $now = null, int $over = 0): int
{
    global $db;
    $now ??= time();
    faith_chapels(true);
    $f = faiths()[$faith] ?? faiths(true)[$faith] ?? null;
    if ($f === null || !faith_chapel_room($faith, $city, $over) || $db->value('SELECT 1 FROM `cities` WHERE `cityid` = ?', [$city]) === null) {
        return 0;
    }
    $name = $name !== '' ? $name : faith_chapel_name($f['creed'], $faith, $city);
    $flock = faith_chapel_folk($faith, $city);
    return $db->transaction(function () use ($db, $faith, $city, $preacher, $name, $flock, $now): int {
        $id = $db->insert('v4_chapels', ['faith' => $faith, 'city' => $city, 'name' => substr($name, 0, 60), 'souls' => count($flock), 'began' => $now, 'pulpit_at' => $now, 'day' => faith_chapel_day($now), 'next' => $now + 1800 + faith_pick("turn/{$faith}/{$city}", 3600)]);
        $db->exec('UPDATE `v4_chapels` SET `feast` = ? WHERE `id` = ?', [faith_feast_next($id, $now), $id]);
        $flock && $db->exec("UPDATE `v4_believers` SET `chapel` = {$id} WHERE `faith` = {$faith} AND `userid` IN (" . implode(', ', $flock) . ')');
        faith_chapels(true);
        if ($preacher < 1 || !faith_chapel_pulpit($id, $preacher, $now, false)) {
            $preacher = faith_chapel_rises($id, $now, 0, false);
        }
        faith_chapel_note(faith_chapels()[$id], 'opens', 2, $preacher > 0 ? 'opens' : 'opens_none', $now, ['who' => faith_chapel_soul($preacher)['username'] ?? ''], ['who' => $preacher]);
        return $id;
    });
}

/** Shut one. $why: empty, over, sent, or home (to $old). What is on the plate goes to the poor first. The flock believes what it believed, and so do players in its pews: they have nowhere to sit. */
function faith_chapel_close(int $id, string $why, ?int $now = null, string $old = ''): void
{
    global $db;
    $now ??= time();
    $c = faith_chapel_get($id);
    if ($c === null) {
        return;
    }
    $db->transaction(function () use ($db, $id, $c, $why, $now, $old): void {
        $c['plate'] > 0 && faith_plate_poor($c, $c['plate'], $now, true);
        if ($db->exec('UPDATE `v4_chapels` SET `ended` = ?, `preacher` = 0, `keeper` = 0, `souls` = 0, `foe` = 0 WHERE `id` = ? AND `ended` = 0 AND `plate` = 0', [$now, $id]) !== 1) {
            throw new RuntimeException("Chapel {$id} did not shut: there is something on the plate");
        }
        if ($c['foe'] > 0) {
            faith_feud_off($c['foe'], $c, $now);
        }
        $db->exec('UPDATE `v4_believers` SET `chapel` = 0 WHERE `chapel` = ?', [$id]);
        $db->exec('UPDATE `v4_faith_players` SET `chapel` = 0 WHERE `chapel` = ?', [$id]);
        faith_chapel_note($c, 'shuts', 2, isset(['empty' => 1, 'over' => 1, 'sent' => 1, 'home' => 1][$why]) ? "shut_{$why}" : 'shut_empty', $now, ['old' => $old]);
        faith_chapels(true);
    });
}

/* ---- the pulpit ---- */

/** Put a resident who lives there in a pulpit. Whoever had it steps down, and they leave any other they had. They hold with that faith from now on. Whether it was done. $say: put it on the record. */
function faith_chapel_pulpit(int $id, int $who, ?int $now = null, bool $say = true): bool
{
    global $db;
    $now ??= time();
    $c = faith_chapel_get($id);
    $p = faith_chapel_soul($who);
    if ($c === null || $p === null || $p['home'] !== $c['city']) {
        return false;
    }
    if ($c['preacher'] === $who) {
        return true;
    }
    return $db->transaction(function () use ($db, $id, $c, $p, $who, $now, $say): bool {
        $db->exec('UPDATE `v4_chapels` SET `preacher` = 0 WHERE `preacher` = ? AND `id` <> ?', [$who, $id]);
        $db->exec('UPDATE `v4_chapels` SET `preacher` = ?, `pulpit_at` = ?, `goes` = IF(`keeper` > 0, `goes`, ?) WHERE `id` = ?', [$who, $now, faith_plate_idea($c, $p, $now), $id]);
        $db->exec('INSERT INTO `v4_believers` (`userid`, `faith`, `chapel`, `belief`, `lean`, `since`, `seen`) VALUES (?, ?, ?, 95, 20, ?, ?) ON DUPLICATE KEY UPDATE `since` = IF(`faith` = VALUES(`faith`), `since`, VALUES(`since`)), `faith` = VALUES(`faith`), `chapel` = VALUES(`chapel`), `belief` = 95, `lean` = 20',
            [$who, $c['faith'], $id, $now, $now]);
        god_clout($who, MCC_CHAPEL_SWAY['rises']);                       // engine/mods/God.php: none while they are on a ballot with a player, or with somebody a player stands behind
        life_note($who, 'faith', faith_line('pulpit', 'life_rises', "{$id}/{$who}", ['chapel' => $c['name']]));
        $say && faith_chapel_note($c, 'rises', 1, 'rises', $now, ['who' => $p['username']], ['who' => $who, 'other' => $c['preacher']]);
        faith_chapels(true);
        return true;
    });
}

/** Somebody rises: the prophet of the faith if they live there, or else whoever of the most fervent wants it most. $not: anybody but them. Who, or 0. */
function faith_chapel_rises(int $id, int $now, int $not = 0, bool $say = true): int
{
    global $db;
    $c = faith_chapel_get($id);
    if ($c === null) {
        return 0;
    }
    $prophet = faiths()[$c['faith']]['prophet'] ?? 0;
    if ($prophet > 0 && $prophet !== $not && ($p = faith_chapel_soul($prophet)) !== null && $p['front'] + $p['moved'] === 0 && $p['home'] === $c['city'] && $p['faith'] === $c['faith'] && faith_chapel_pulpit($id, $prophet, $now, $say)) {
        return $prophet;
    }
    [$who, $most] = [0, -1];
    foreach ($db->all('SELECT `r`.`userid`, `r`.`belief` FROM (SELECT `b`.`userid`, `b`.`belief` FROM `v4_believers` AS `b` INNER JOIN `v4_residents` AS `h` ON `h`.`userid` = `b`.`userid` AND `h`.`state` = 1 AND `h`.`home` = ? WHERE `b`.`chapel` = ? AND `b`.`userid` <> ? ORDER BY `b`.`belief` DESC, `b`.`userid` LIMIT 40) AS `r`
        WHERE ' . faith_settled_sql() . ' ORDER BY `r`.`belief` DESC, `r`.`userid`', [$c['city'], $id, $not]) as $b) {
        $u = (int)$b['userid'];
        $n = 2 * (int)$b['belief'] + resident_drive($u) + faith_pick("rises/{$id}/{$u}", 20);
        [$who, $most] = $n > $most ? [$u, $n] : [$who, $most];
    }
    return $who > 0 && faith_chapel_pulpit($id, $who, $now, $say) ? $who : 0;
}

/** A preacher has to go, and somebody else rises if there is anybody. $why: deaf (nobody listens), strain, or shame (the plate). Clout goes with it, unless a player stands behind them. */
function faith_chapel_falls(array $c, array $p, string $why, int $now): void
{
    global $db;
    $id = $c['id'];
    $db->transaction(function () use ($db, $c, $id, $p, $why, $now): void {
        string_backed([$p['userid']], true) || sway_give($p['userid'], -MCC_CHAPEL_SWAY[$why === 'shame' ? 'shame' : 'falls']);
        $db->exec("UPDATE `v4_chapels` SET `preacher` = 0, `goes` = 'poor', `pulpit_at` = ? WHERE `id` = ?", [$now, $id]);
        faith_chapel_note($c, $why === 'shame' ? 'shame' : 'falls', $why === 'shame' ? 3 : 2, "fall_{$why}", $now, ['who' => $p['username']], ['who' => $p['userid']]);
        life_note($p['userid'], 'faith', faith_line('pulpit', $why === 'shame' ? 'life_shame' : 'life_falls', "{$id}/{$p['userid']}", ['chapel' => $c['name']]));
        $why === 'shame' && faith_happened("shame/{$id}/" . faith_chapel_day($now), 'shame', $c['city'], $c['faith'], $id, 120, $now);
        faith_move($p['userid'], -20);
        faith_chapels(true);
    });
    faith_chapel_rises($id, $now, $p['userid']);
}

/** A resident leaves the city for good: wherever they preached needs somebody else, at its next turn, which is now. In the departure's transaction. One short question for everybody else. */
function faith_chapel_left(int $id): void
{
    global $db;
    foreach ($db->all('SELECT * FROM `v4_chapels` WHERE `preacher` = ? AND `ended` = 0', [$id]) as $c) {
        $c = faith_ints($c);
        $db->exec('UPDATE `v4_chapels` SET `preacher` = 0, `next` = LEAST(`next`, ?) WHERE `id` = ?', [time(), $c['id']]);
        faith_chapel_note($c, 'falls', 1, 'fall_left', time(), ['who' => resident_plain((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$id], ''))], ['who' => $id]);
    }
}

/* ---- the plate ---- */

/** What a preacher would do with the plate this week: by creed, temper, how much they want to be somebody, and the week. Somebody sly is likelier to help themselves. $c: the chapel. */
function faith_plate_idea(array $c, array $p, int $now): string
{
    $week = turf_week($now);
    $n = faith_pick("goes/{$c['id']}/{$p['userid']}/{$week}", 100);
    if ($n < (['sly' => 40, 'cold' => 10, 'proud' => 9, 'hot' => 7, 'nervy' => 5, 'kind' => 2][$p['temper']] ?? 8)) {
        return 'purse';
    }
    if ($n >= 80 && faith_hall_wants($p)) {
        return 'hall';
    }
    if ((faiths()[$c['faith']]['creed'] ?? '') === 'owed' && $n < 72) {
        return 'owed';
    }
    return ['poor', 'poor', 'roof', 'feast'][faith_pick("idea/{$c['id']}/{$week}", 4)];
}

/** The plate goes round: some of the flock who have put something by give a very little of it. What came in, to the dollar what left their savings. */
function faith_plate_round(array $c, int $now): int
{
    global $db;
    $day = faith_chapel_day($now);
    $ids = array_map('intval', array_column($db->all('SELECT STRAIGHT_JOIN `b`.`userid` FROM `v4_believers` AS `b` INNER JOIN `v4_resident_means` AS `p` ON `p`.`userid` = `b`.`userid` AND `p`.`saved` >= 2000 WHERE `b`.`chapel` = ? AND `b`.`belief` >= 25 ORDER BY CRC32(CONCAT(`b`.`userid`, ?)) LIMIT ' . MCC_CHAPEL_GIVERS, [$c['id'], "/{$day}"]), 'userid'));
    if (!$ids) {
        return 0;
    }
    sort($ids);
    $in = implode(', ', $ids);
    return $db->transaction(function () use ($db, $c, $ids, $in, $now): int {
        $rows = $db->all("SELECT `userid`, `saved`, `at`, `next` FROM `v4_resident_means` WHERE `userid` IN ({$in}) ORDER BY `userid` FOR UPDATE");
        $level = array_column($db->all("SELECT `userid`, `level` FROM `users` WHERE `userid` IN ({$in}) AND `user_level` = 0"), 'level', 'userid');
        $spared = harrow_spared($ids);                                    // asked once their savings are held
        [$part, $most] = MCC_CHAPEL_GIVE;
        $give = [];
        foreach ($rows as $r) {
            $id = (int)$r['userid'];
            if (isset($spared[$id]) || !isset($level[$id])) {
                continue;
            }
            // a hand's wages are what living has left of them, as resident_purses() has it. The others' are reckoned when they next look round, and his part is taken as they stand (harrow_men())
            $has = (int)((int)$r['saved'] * ((int)$r['next'] === MCC_HANDS_NEVER ? exp(-MCC_HANDS_LIVING / 100 * max(0, $now - (int)$r['at']) / 86400) : 1));
            $n = min($most, intdiv($has * $part * (50 + $c['fervour']), 100000), $has - harrow_floor($id, (int)$level[$id]) - 1);
            $n > 0 && $give[$id] = $n;
        }
        if (!$give) {
            return 0;
        }
        $case = 'CASE `userid` ' . implode(' ', array_map(fn (int $id, int $n): string => "WHEN {$id} THEN {$n}", array_keys($give), $give)) . ' ELSE 0 END';
        $hand = '`next` = ' . MCC_HANDS_NEVER;
        $db->exec("UPDATE `v4_resident_means` SET `saved` = IF({$hand}, FLOOR(`saved` * EXP(-" . MCC_HANDS_LIVING / 100 . " * GREATEST(0, {$now} - CAST(`at` AS SIGNED)) / 86400)), `saved`) - {$case},
            `worth` = IF({$hand}, `saved`, GREATEST(0, `worth` - {$case})), `at` = IF({$hand}, {$now}, `at`) WHERE `userid` IN (" . implode(', ', array_keys($give)) . ')');
        $sum = array_sum($give);
        $db->exec('UPDATE `v4_chapels` SET `plate` = `plate` + ?, `taken` = `taken` + ? WHERE `id` = ?', [$sum, $sum, $c['id']]);
        return $sum;
    });
}

/** So much leaves the plate. It has to be there, or everything around it is undone. In the caller's transaction, after whoever gets it has it. */
function faith_plate_out(int $id, int $money): void
{
    global $db;
    if ($money < 0 || $db->exec('UPDATE `v4_chapels` SET `plate` = `plate` - ?, `given` = `given` + ? WHERE `id` = ? AND `plate` >= ?', [$money, $money, $id, $money]) !== 1) {
        throw new RuntimeException("The plate of chapel {$id} is short");
    }
}

/** $money off the plate to those of the flock who have least, whoever is in hospital first. Nobody who owns a company: they are not the poor. $last: the chapel is shutting, so somebody has to have it. How many had some. */
function faith_plate_poor(array $c, int $money, int $now, bool $last = false): int
{
    global $db;
    if ($money < 1) {
        return 0;
    }
    [$each, $few, $many] = MCC_CHAPEL_POOR;
    $n = min($many, max($few, intdiv($money, $each)), $money);
    $ids = array_column($db->all("SELECT STRAIGHT_JOIN `b`.`userid` FROM `v4_believers` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`userid` AND `u`.`user_level` = 0 LEFT JOIN `v4_resident_means` AS `p` ON `p`.`userid` = `b`.`userid`
        WHERE `b`.`chapel` = ? AND `b`.`userid` <> ? AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `f` WHERE `f`.`owner` = `b`.`userid`) ORDER BY `u`.`hospital` > 0 DESC, COALESCE(`p`.`saved`, 0), `b`.`userid` LIMIT {$n}", [$c['id'], $c['preacher']]), 'userid');
    if (!$ids && $last) {                                                 // nobody left in it: then whoever lives nearest
        $ids = array_column($db->all("SELECT `r`.`userid` FROM `v4_residents` AS `r` WHERE `r`.`state` = 1 AND `r`.`home` = ? AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `f` WHERE `f`.`owner` = `r`.`userid`) ORDER BY `r`.`userid` LIMIT {$n}", [$c['city']]), 'userid');
    }
    if (!$ids && !$last) {
        return 0;
    }
    $db->transaction(function () use ($c, $money, $ids): void {
        $paid = [];
        foreach ($ids as $i => $id) {
            $paid[(int)$id] = intdiv($money, count($ids)) + ($i < $money % count($ids) ? 1 : 0);
        }
        resident_purses($paid);
        faith_plate_out($c['id'], $money);
        $ids || harrow_in('chapel', $c['city'], $money);                  // a city without anybody in it still has a landlord
    });
    return count($ids);
}

/** $money off the plate into the till of a company in that city with nobody but residents in it: the emptiest till of a few. $kinds: only of these kinds. Which company, or 0 when there is none. */
function faith_plate_shop(array $c, int $money, array $kinds = []): int
{
    global $db;
    if ($money < 1) {
        return 0;
    }
    $in = $kinds ? " AND `kind` IN ('" . implode("', '", $kinds) . "')" : '';
    $all = $db->all("SELECT `id`, `owner` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `city` = ?{$in} ORDER BY `till`, `id` LIMIT 4", [$c['city']]);
    $spared = $all ? harrow_spared(array_column($all, 'owner')) : [];
    foreach ($all as $f) {
        $id = (int)$f['id'];
        if (isset($spared[(int)$f['owner']]) || !string_firm_free($id)) {
            continue;
        }
        $done = $db->transaction(function () use ($c, $id, $money): bool {
            $f = firm_get($id, true);
            if ($f === null || $f['npc'] !== 1 || $f['state'] !== 'open' || !empty($f['st']['down']) || !string_firm_free($id, true) || harrow_spared([(int)$f['owner']])) {
                return false;                                             // somebody has come to work there since
            }
            $f['till'] += $money;
            firm_book($id, ['put' => $money]);
            firm_note($id, ["A collection from {$c['name']}. It was in a biscuit tin, and they want the tin back."]);
            firm_save($f);
            faith_plate_out($c['id'], $money);
            return true;
        });
        if ($done) {
            return $id;
        }
    }
    return 0;
}

/** What is on the plate goes where it goes. $p: the preacher, or null. Returns where it went: a key of MCC_CHAPEL_GOES, or '' when there was nothing. */
function faith_plate_spend(array $c, ?array $p, int $now): string
{
    global $db;
    $money = $c['plate'];
    if ($money < 1) {
        return '';
    }
    $goes = $c['goes'];
    if ($goes === 'feast' || ($goes === 'hall' && $money <= 2 * MCC_HALL_DEPOSIT)) {
        return $goes;                                                     // kept
    }
    if ($goes === 'hall') {                                               // two posters are enough for anybody
        return faith_plate_poor($c, $money - 2 * MCC_HALL_DEPOSIT, $now) > 0 ? 'hall' : '';
    }
    if ($goes === 'purse' && $p !== null && $c['keeper'] === 0 && !harrow_spared([$p['userid']])) {
        $db->transaction(function () use ($c, $p, $money): void {
            resident_purses([$p['userid'] => $money]);
            faith_plate_out($c['id'], $money);
        });
        return 'purse';
    }
    if ($goes === 'owed' && (faiths()[$c['faith']]['creed'] ?? '') === 'owed') {
        $db->transaction(function () use ($c, $money): void {
            faith_plate_out($c['id'], $money);
            harrow_in('chapel', $c['city'], $money);
        });
        return 'owed';
    }
    if ($goes === 'roof' && faith_plate_shop($c, $money) > 0) {
        return 'roof';
    }
    return faith_plate_poor($c, $money, $now) > 0 ? 'poor' : '';
}

/* ---- the sermon, and how they take it ---- */

/** What today's sermon is about: a keeper has said so, or the preacher picks: by creed, by what is going on, and by the day, and never the same two days running. */
function faith_sermon_pick(array $c, array $p, int $now): string
{
    if ($c['keeper'] > 0 && isset(MCC_CHAPEL_THEMES[$c['theme']])) {
        return $c['theme'];
    }
    $creed = faiths()[$c['faith']]['creed'];
    [$best, $most] = ['kettle', -50];
    foreach (MCC_CHAPEL_THEMES as $theme => [, , $strain, $likes]) {
        $n = 2 * ($likes[$creed] ?? 0) + faith_pick("sermon/{$c['id']}/{$theme}/" . faith_chapel_day($now), 16) - ($theme === $c['theme'] ? 99 : 0)
            + ($theme === 'foe' ? ($c['foe'] > 0 ? 8 : ($p['temper'] === 'hot' ? 1 : -7)) : 0) + ($theme === 'hall' && faith_hall_wants($p) ? 3 : 0) + ($c['strain'] > 50 && $strain < 0 && in_array($p['temper'], ['kind', 'cold', 'nervy'], true) ? 6 : 0);
        [$best, $most] = $n > $most ? [$theme, $n] : [$best, $most];
    }
    return $best;
}

/**
 * How full of itself a chapel gets, and how badly it agrees, for one turn: [fervour from now on, by how much the strain moves]. $n: the flock. $felt: what has happened lately is worth to it (faith_felt()).
 * $c, $p: the chapel, the preacher or null. $over: strain of the whole faith (v4_faiths). No query.
 */
function faith_chapel_mood(array $c, ?array $p, int $n, int $felt, int $over = 0): array
{
    $t = MCC_CHAPEL_THEMES[$c['theme']] ?? ['', 0, 0, []];
    $to = 38 + (int)min(16, sqrt($n)) + intdiv($felt, 2) + 2 * $t[1] + ($p === null ? -20 : intdiv(resident_drive($p['userid']) - 50, 8) + faith_pick("voice/{$p['userid']}", 15) - 7) + ($c['foe'] > 0 ? 8 : 0);
    $to = max(0, min(100, $to));
    $strain = -2 + $t[2] + ($n > MCC_CHAPEL_CROWD ? min(5, 2 + intdiv($n - MCC_CHAPEL_CROWD, 200)) : 0) + ($c['goes'] === 'purse' ? 1 : 0) + ($c['foe'] > 0 ? -1 : 0)
        + ($p === null ? 2 : (['proud' => 1, 'hot' => 1, 'kind' => -1][$p['temper']] ?? 0)) + ($over > 0 ? min(4, 1 + intdiv($over, 25)) : 0);
    $by = (int)round(($to - $c['fervour']) / 4) ?: $to <=> $c['fervour'];
    return [max(0, min(100, $c['fervour'] + $by)), $strain];
}

/* ---- feasts ---- */

/** It is the day. What is on the plate is spent on it: at somebody's who can cook, or else the poor have it. */
function faith_chapel_feast(array $c, int $now): void
{
    global $db;
    $db->transaction(function () use ($db, $c, $now): void {
        $c['plate'] > 0 && $c['goes'] !== 'hall' && (faith_plate_shop($c, $c['plate'], MCC_CHAPEL_DOORS) > 0 || faith_plate_poor($c, $c['plate'], $now));
        $db->exec('UPDATE `v4_chapels` SET `feast` = ? WHERE `id` = ?', [faith_feast_next($c['id'], $now), $c['id']]);
        faith_chapel_stir($c['id'], 10, -8);
        faith_happened("feast/{$c['id']}/" . faith_chapel_day($now), 'feast', $c['city'], $c['faith'], $c['id'], 100, $now);
        faith_chapel_note($c, 'feast', $c['souls'] >= 100 ? 2 : 1, 'feasts', $now, ['feast' => faith_feast_name($c)], ['who' => $c['preacher']]);
    });
}

/* ---- splits ---- */

/** What a faith that breaks away is called, and what it holds: [name, line], or null when every name is taken. */
function faith_sect_name(string $creed, int $from, int $who): ?array
{
    global $db;
    $names = [];
    for ($i = 0; $i < 8; $i++) {
        $names[] = 'The ' . faith_line('pulpit', 'sect', "sect/{$from}/{$who}/{$i}") . ' ' . faith_line('pulpit', "sect_{$creed}", "noun/{$from}/{$who}/{$i}");
    }
    $names = array_values(array_unique($names));
    $has = array_column($db->all('SELECT `name` FROM `v4_faiths` WHERE `name` IN (' . implode(', ', array_fill(0, count($names), '?')) . ')', $names), 'name');
    $free = array_values(array_diff($names, $has));
    return $free ? [$free[0], faith_line('pulpit', "twist_{$creed}", "twist/{$from}/{$who}")] : null;
}

/**
 * They cannot go on like this. Somebody proud or hot-headed walks out with a fifth to two fifths of them, begins a faith and opens a chapel round the corner. Returns the faith, or 0 when there is no room for one, in the
 * country or in the city, or nobody to begin it: then the preacher has to go, and it is quiet for a while. $n: the flock.
 */
function faith_chapel_split(array $c, ?array $p, int $n, int $now): int
{
    global $db;
    $old = faiths(true)[$c['faith']];
    $new = 0;
    $here = count(array_filter(faith_chapels(), fn (array $x): bool => $x['city'] === $c['city']));
    if ($n >= 2 * MCC_CHAPEL_LEAST && $here < MCC_CHAPEL_CITY && count(faiths()) < MCC_FAITH_MOST) {
        $lead = $db->row("SELECT `u`.`userid`, `u`.`username`, `r`.`trade`, `r`.`temper` FROM `v4_believers` AS `b` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `b`.`userid` AND `r`.`state` = 1 AND `r`.`home` = ? AND `r`.`temper` IN ('proud', 'hot') INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`userid`
            WHERE `b`.`chapel` = ? AND `b`.`userid` NOT IN (?, ?) ORDER BY " . MCC_HALL_DRIVE_SQL . ' DESC, `u`.`userid` LIMIT 1', [$c['city'], $c['id'], $c['preacher'], $old['prophet']]);
        if ($lead !== null) {
            $who = (int)$lead['userid'];
            $creed = $old['creed'];
            if (faith_pick("creed/{$c['id']}/{$who}", 2) === 0) {            // what they had meant to say all along
                $suits = array_diff_key(array_map(fn (string $k): int => faith_suits($k, (string)$lead['trade'], (string)$lead['temper']), array_combine(array_keys(faith_creeds()), array_keys(faith_creeds()))), [$creed => 0]);
                $creed = (string)array_search(max($suits), $suits, true);
            }
            [$least, $most] = MCC_CHAPEL_SPLIT;
            $part = $least + faith_pick("part/{$c['id']}/{$who}", $most - $least + 1);
            $ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_believers` WHERE `chapel` = ? AND `userid` NOT IN (?, ?, ?)', [$c['id'], $who, $c['preacher'], $old['prophet']]), 'userid'));
            usort($ids, fn (int $a, int $b): int => crc32("walks/{$who}/{$a}") <=> crc32("walks/{$who}/{$b}"));
            $ids = array_slice($ids, 0, max(MCC_CHAPEL_LEAST, intdiv($n * $part, 100)) - 1);
            $name = faith_sect_name($creed, $c['id'], $who);
            $colour = array_values(array_diff(MCC_CHAPEL_COLOURS, array_column(faiths(), 'colour')))[0] ?? MCC_CHAPEL_COLOURS[$who % count(MCC_CHAPEL_COLOURS)];
            $new = $name === null ? 0 : $db->transaction(function () use ($db, $c, $lead, $who, $creed, $ids, $name, $colour, $now): int {
                $new = faith_new($name[0], $creed, $name[1], $colour, $c['faith'], $who);
                if ($new === 0) {
                    return 0;
                }
                $db->exec("UPDATE `v4_believers` SET `faith` = {$new}, `chapel` = 0, `belief` = GREATEST(`belief`, 60), `lean` = 25, `since` = {$now}, `seen` = {$now} WHERE `userid` IN (" . implode(', ', [$who, ...$ids]) . ')');
                $db->exec('UPDATE `v4_faiths` SET `souls` = ?, `was` = 0 WHERE `id` = ?', [count($ids) + 1, $new]);
                $chapel = faith_chapel_open($new, $c['city'], $who, '', $now);
                if ($chapel === 0) {
                    throw new RuntimeException('Nowhere to walk out to');
                }
                $db->exec('UPDATE `v4_chapels` SET `strain` = 15 WHERE `id` = ?', [$c['id']]);
                god_clout($who, MCC_CHAPEL_SWAY['splits']);
                life_note($who, 'faith', faith_line('pulpit', 'life_splits', "{$c['id']}/{$who}", ['chapel' => $c['name'], 'new' => $name[0]]));
                faith_chapel_note($c, 'splits', 3, 'splits', $now, ['who' => resident_plain((string)$lead['username']), 'new' => $name[0], 'n' => count($ids)], ['who' => $who, 'other' => $c['preacher']]);
                return $new;
            });
        }
    }
    if ($new === 0) {
        $db->exec('UPDATE `v4_chapels` SET `strain` = 25 WHERE `id` = ?', [$c['id']]);
        $p !== null && faith_chapel_falls($c, $p, 'strain', $now);
    }
    faiths(true);
    faith_chapels(true);
    return $new;
}

/**
 * When there is no room for anybody else to walk out, those who did it longest ago and have least to show for it go home: the smallest chapel of a faith that split off, in this city, or anywhere when it is faiths there
 * are too many of. They hold again with what they came from. Which chapel, or 0. Never one with a player holding the keys.
 */
function faith_chapel_home(array $c, int $now): int
{
    global $db;
    $all = faith_chapels(true);
    $faiths = faiths(true);
    $full = count($faiths) >= MCC_FAITH_MOST;
    $has = array_count_values(array_column($all, 'faith'));
    if (!$full && count(array_filter($all, fn (array $x): bool => $x['city'] === $c['city'])) < MCC_CHAPEL_CITY) {
        return 0;
    }
    $best = null;
    foreach ($all as $x) {
        $f = $faiths[$x['faith']] ?? null;
        if ($f !== null && $x['id'] !== $c['id'] && $f['id'] > MCC_FAITH_FIRST && isset($faiths[$f['parent']]) && $x['began'] < $now - MCC_CHAPEL_HOME && $x['keeper'] === 0 && ($full ? $has[$f['id']] === 1 : $x['city'] === $c['city']) && ($best === null || $x['souls'] < $best['souls'])) {
            $best = $x;
        }
    }
    if ($best === null) {
        return 0;
    }
    [$from, $to] = [$best['faith'], $faiths[$faiths[$best['faith']]['parent']]];
    $db->transaction(function () use ($db, $best, $from, $to, $all, $has, $now): void {
        $last = $has[$from] === 1;                                        // nobody else has a chapel of it: then that was the faith
        $whose = $last ? '`faith` = ?' : '`chapel` = ?';
        $pew = array_values(array_filter($all, fn (array $x): bool => $x['city'] === $best['city'] && $x['faith'] === $to['id']))[0]['id'] ?? 0;
        $best['plate'] > 0 && faith_plate_poor($best, $best['plate'], $now, true);       // while the flock it came from is still in the pews
        $db->exec("UPDATE `v4_believers` SET `faith` = ?, `chapel` = IF(`chapel` = ?, ?, 0), `lean` = 10, `since` = ? WHERE {$whose}", [$to['id'], $best['id'], $pew, $now, $last ? $from : $best['id']]);
        faith_chapel_close($best['id'], 'home', $now, $to['name']);
        if ($last) {
            $db->exec('UPDATE `v4_faiths` SET `ended` = ?, `prophet` = 0, `souls` = 0 WHERE `id` = ?', [$now, $from]);
            $db->exec('UPDATE `v4_faith_players` SET `faith` = ? WHERE `faith` = ?', [$to['id'], $from]);       // and whoever sat with them is known there as well as they were
        }
    });
    faiths(true);
    faith_chapels(true);
    return $best['id'];
}

/* ---- feuds ---- */

/** When a feud of these two is over. $at: when it began. */
function faith_feud_ends(int $a, int $b, int $at): int
{
    [$least, $most] = MCC_CHAPEL_FEUD;
    return $at + 86400 * $least + crc32('feud/' . min($a, $b) . '/' . max($a, $b) . "/{$at}") % (86400 * ($most - $least));
}

/** Two chapels of one city stop speaking. $why: a word of v4_chapels.foe_why, whose lines are why_ and score_ in the words. Whether they did: neither may have a feud on. */
function faith_feud_start(int $a, int $b, string $why, int $now): bool
{
    global $db;
    [$x, $y] = [faith_chapel_get(min($a, $b)), faith_chapel_get(max($a, $b))];
    if ($x === null || $y === null || $x['id'] === $y['id'] || $x['city'] !== $y['city'] || $x['foe'] > 0 || $y['foe'] > 0) {
        return false;
    }
    $db->transaction(function () use ($db, $a, $x, $y, $why, $now): void {
        foreach ([[$x, $y], [$y, $x]] as [$c, $foe]) {
            $db->exec('UPDATE `v4_chapels` SET `foe` = ?, `foe_at` = ?, `foe_why` = ?, `score` = 0 WHERE `id` = ?', [$foe['id'], $now, $why, $c['id']]);
            faith_happened("feud/{$c['id']}/{$now}", 'feud', $c['city'], $c['faith'], $c['id'], 100, $now);
        }
        [$c, $foe] = $x['id'] === $a ? [$x, $y] : [$y, $x];              // whoever began it is named first
        faith_chapel_note($c, 'feud', 2, 'feud', $now, ['foe' => $foe['name'], 'why' => faith_line('pulpit', "why_{$why}", "{$x['id']}/{$y['id']}/{$now}")], ['other' => $foe['id']]);
    });
    faith_chapels(true);
    return true;
}

/** The other one is not there any more. */
function faith_feud_off(int $id, array $gone, int $now): void
{
    global $db;
    $c = faith_chapel_get($id);
    if ($c !== null && $c['foe'] === $gone['id']) {
        $db->exec("UPDATE `v4_chapels` SET `foe` = 0, `foe_at` = ?, `foe_why` = '', `score` = 0 WHERE `id` = ?", [$now, $id]);
        faith_chapel_note($c, 'peace', 1, 'feud_off', $now, ['foe' => $gone['name']], ['other' => $gone['id']]);
    }
}

/** One turn of a feud: this chapel has the better of the other, or not today; and when its time is up it is over. Returns scores, ends, or ''. */
function faith_feud_turn(array $c, int $now): string
{
    global $db;
    $foe = faith_chapel_get($c['foe']);
    if ($foe === null || $foe['foe'] !== $c['id']) {
        $db->exec("UPDATE `v4_chapels` SET `foe` = 0, `foe_at` = ?, `foe_why` = '', `score` = 0 WHERE `id` = ?", [$now, $c['id']]);
        return '';
    }
    if ($now >= faith_feud_ends($c['id'], $foe['id'], $c['foe_at'])) {
        faith_feud_end($c, $foe, $now);
        return 'ends';
    }
    $mine = 10 + $c['fervour'] + min(60, intdiv($c['souls'], 4));
    $theirs = 10 + $foe['fervour'] + min(60, intdiv($foe['souls'], 4));
    if (crc32("round/{$c['id']}/{$c['foe_at']}/" . intdiv($now, 3600)) % ($mine + $theirs) >= $mine) {
        return '';
    }
    $db->transaction(function () use ($db, $c, $foe, $now): void {
        $db->exec('UPDATE `v4_chapels` SET `score` = `score` + 1 WHERE `id` = ?', [$c['id']]);
        faith_chapel_note($c, 'scores', 1, isset(MCC_CHAPEL_WHYS[$c['foe_why']]) ? "score_{$c['foe_why']}" : 'score_hymns', $now, ['foe' => $foe['name']], ['other' => $foe['id']]);
    });
    return 'scores';
}
/** What a feud can be over, and what it is called on a page. */
const MCC_CHAPEL_WHYS = ['hymns' => 'the singing', 'bench' => 'a bench', 'window' => 'a window', 'hours' => 'the hours of the bell', 'split' => 'who walked out on whom', 'words' => 'something one of the preachers said'];

/** It is over. Whoever is ahead has won, and if nobody is, whoever is louder. Some of the other side who never minded much come over. */
function faith_feud_end(array $a, array $b, int $now): void
{
    global $db;
    [$won, $lost] = [$a['score'], $a['fervour'], -$a['id']] > [$b['score'], $b['fervour'], -$b['id']] ? [$a, $b] : [$b, $a];
    $db->transaction(function () use ($db, $won, $lost, $now): void {
        $db->exec("UPDATE `v4_chapels` SET `foe` = 0, `foe_at` = ?, `foe_why` = '', `score` = 0 WHERE `id` IN (?, ?)", [$now, $won['id'], $lost['id']]);
        $n = $db->exec('UPDATE `v4_believers` SET `faith` = ?, `chapel` = ?, `belief` = GREATEST(`belief`, 40), `lean` = 15, `since` = ?, `seen` = ? WHERE `chapel` = ? AND `belief` < 50 AND `userid` NOT IN (?, ?) ORDER BY `belief`, `userid` LIMIT ' . min(25, intdiv($lost['souls'], 8)),
            [$won['faith'], $won['id'], $now, $now, $lost['id'], $lost['preacher'], faiths()[$lost['faith']]['prophet'] ?? 0]);
        $won['preacher'] > 0 && god_clout($won['preacher'], MCC_CHAPEL_SWAY['won']);
        $lost['preacher'] > 0 && !string_backed([$lost['preacher']], true) && sway_give($lost['preacher'], -MCC_CHAPEL_SWAY['lost']);
        faith_chapel_stir($won['id'], 8, -15);
        faith_chapel_stir($lost['id'], -8, 8);
        faith_chapel_note($won, 'peace', 2, $n > 1 ? 'feud_ends' : 'feud_ends_none', $now, ['foe' => $lost['name'], 'n' => $n], ['who' => $won['preacher'], 'other' => $lost['id']]);
    });
    faith_chapels(true);
}

/** Whether this chapel falls out with another in its city today, and does: over strain on both sides, an insult, or an old parting. Reads what it was given and faith_chapels(). */
function faith_feud_look(array $c, int $now): bool
{
    $all = faith_chapels();
    if ($c['foe'] > 0 || $c['foe_at'] > $now - MCC_CHAPEL_PEACE || count(array_filter($all, fn (array $x): bool => $x['foe'] > 0)) >= 2 * MCC_CHAPEL_FEUDS) {
        return false;
    }
    $faiths = faiths();
    foreach ($all as $x) {
        if ($x['city'] !== $c['city'] || $x['id'] === $c['id'] || $x['foe'] > 0 || $x['foe_at'] > $now - MCC_CHAPEL_PEACE) {
            continue;
        }
        $kin = ($faiths[$x['faith']]['parent'] ?? 0) === $c['faith'] || ($faiths[$c['faith']]['parent'] ?? 0) === $x['faith'];
        $odds = 1 + ($c['strain'] + $x['strain'] >= 60 ? 15 : 0) + ($kin ? 8 : 0) + ($c['theme'] === 'foe' ? 8 : 0);
        if (faith_pick("insult/{$c['id']}/{$x['id']}/" . intdiv($now, 3600), 100) < $odds) {
            $why = $kin ? 'split' : ($c['theme'] === 'foe' ? 'words' : ['hymns', 'bench', 'window', 'hours'][faith_pick("why/{$c['id']}/{$x['id']}/{$now}", 4)]);
            return faith_feud_start($c['id'], $x['id'], $why, $now);
        }
    }
    return false;
}

/* ---- City Hall ---- */

/** Whether a preacher is of the kind who thinks they would do for Don. */
function faith_hall_wants(array $p): bool
{
    $drive = resident_drive($p['userid']);
    return $drive >= 70 || ($drive >= 40 && in_array($p['temper'], ['proud', 'hot'], true));
}

/**
 * A preacher puts up a poster for next week, by the rules of anybody's (hall_stand()): for their party if it has nobody in the city yet, or else alone. Only where no player is Don or has a poster up, for either election, and nobody
 * whom a player stands behind. The deposit
 * is out of their own pocket; a chapel that has saved for it makes up what is missing. Whether they did.
 */
function faith_hall_stand(array $c, array $p, int $n, int $now): bool
{
    global $db;
    $week = hall_ahead($c['city'], $now);                                 // today's, where one has been called
    if ($n < MCC_CHAPEL_HALL || $p['level'] < MCC_HALL_STAND_LEVEL || !faith_hall_wants($p) || ($c['goes'] !== 'hall' && faith_pick("stands/{$p['userid']}/{$week}", 100) >= 25) || !hall_posters_open($now, $c['city']) || !hall_has_residents($week)) {
        return false;
    }
    $don = hall_state()[$c['city']]['don'] ?? 0;
    $up = $db->all('SELECT `c`.`userid`, `c`.`party`, `r`.`userid` AS `ours` FROM `v4_hall_candidates` AS `c` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `c`.`userid` WHERE `c`.`week` = ? AND `c`.`city` = ?', [$week, $c['city']]);
    if (($don > 0 && !resident_is($don)) || string_backed([$don, ...array_column($up, 'userid')]) || (int)$db->value('SELECT 1 FROM `v4_hall_candidates` AS `c` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `c`.`userid` WHERE `c`.`week` IN (' . faith_ballots($now) . ') AND `c`.`city` = ? AND `r`.`userid` IS NULL LIMIT 1', [$c['city']], 0) === 1
        || array_filter($up, fn (array $x): bool => $x['ours'] === null) || in_array($p['userid'], array_map('intval', array_column($up, 'userid')), true)) {
        return false;
    }
    $has = array_column($up, 'party');
    $party = resident_party($p['trade'], $p['temper']);
    if (in_array($party, $has, true)) {
        if (in_array('', $has, true)) {
            return false;
        }
        $party = '';
    }
    $creed = faiths()[$c['faith']]['creed'];
    $policy = resident_policy($p['userid'], $p['trade'], $p['temper'], $party);
    try {
        return $db->transaction(function () use ($db, $c, $p, $party, $policy, $creed, $week, $now): bool {
            if (!hall_held($week)) {                                      // the ballot first, as hall_stand() has it
                return false;
            }
            $u = $db->row('SELECT * FROM `users` WHERE `userid` = ? AND `location` = ? AND `hospital` = 0 AND `jail` = 0 AND `user_level` = 0 FOR UPDATE', [$p['userid'], $c['city']]);
            $short = $u === null ? 0 : max(0, MCC_HALL_DEPOSIT - (int)$u['money']);
            if ($u === null || (int)$u['signedup'] > $now - MCC_HALL_STAND_DAYS * 86400 || ($short > 0 && ($c['goes'] !== 'hall' || $c['plate'] < $short))) {
                return false;
            }
            $why = resident_as($u, function () use ($c, $p, $short, $creed, $policy, $party, $week, $now): ?string {
                if ($short > 0) {                                         // straight on to the clerk with it
                    wallet_give($p['userid'], 'money', $short);
                    faith_plate_out($c['id'], $short);
                }
                return hall_stand($p['userid'], faith_line('pulpit', "pledge_{$creed}", "pledge/{$p['userid']}/{$week}"), $policy, $now, $party);
            });
            if ($why !== null) {
                throw new DomainException($why);
            }
            power_note('hall', 'stands', "{$u['username']} is standing for Don of " . city_name($c['city']) . ($party !== '' ? ', for ' . lcfirst(hall_party($party)['name']) : ', for nobody but their own chapel') . '. The policy: ' . MCC_HALL_POLICIES[$policy]['name'] . '.', ['city' => $c['city'], 'who' => $p['userid']]);
            faith_chapel_note($c, 'stands', 2, 'stands', $now, ['who' => $p['username']], ['who' => $p['userid']]);
            return true;
        });
    } catch (DomainException) {
        return false;                                                     // and whatever was made up went back on the plate
    }
}

/**
 * What a believer makes of names on a ballot, for hall_poll_city(): [candidate => SQL over `fb`, the voter's row in v4_believers]. Somebody from their own chapel, of their own faith, or from a chapel theirs is
 * not speaking to. $players: there is a player among them, and then none of it counts and nothing is asked. Two queries.
 */
function faith_sides(array $ids, bool $players): array
{
    global $db;
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if ($players || !$ids || string_backed($ids)) {                       // nor with somebody a player stands behind
        return [];
    }
    $out = [];
    foreach ($db->all('SELECT `b`.`userid`, `b`.`faith`, `b`.`chapel`, COALESCE(`c`.`foe`, 0) AS `foe` FROM `v4_believers` AS `b` LEFT JOIN `v4_chapels` AS `c` ON `c`.`id` = `b`.`chapel` AND `c`.`ended` = 0 WHERE `b`.`faith` > 0 AND `b`.`userid` IN (' . implode(', ', $ids) . ')') as $b) {
        $b = faith_ints($b);
        $out[$b['userid']] = 'COALESCE(CASE ' . ($b['chapel'] > 0 ? "WHEN `fb`.`chapel` = {$b['chapel']} THEN " . MCC_CHAPEL_VOTE['own'] . ' ' : '') . "WHEN `fb`.`faith` = {$b['faith']} THEN " . MCC_CHAPEL_VOTE['faith']
            . ($b['foe'] > 0 ? " WHEN `fb`.`chapel` = {$b['foe']} THEN -" . MCC_CHAPEL_VOTE['foe'] : '') . ' ELSE 0 END, 0)';
    }
    return $out;
}

/* ---- the turn ---- */

/** The day's part of a turn: the plate goes round and is spent, what it is for is thought over, and there is a sermon. Returns the words for what was done. */
function faith_chapel_morning(array $c, ?array $p, int $n, int $now): array
{
    global $db;
    $db->exec('UPDATE `v4_chapels` SET `day` = ? WHERE `id` = ?', [faith_chapel_day($now), $c['id']]);      // first: a day that goes wrong is not asked for twice
    $did = [];
    $came = $p === null ? 0 : faith_plate_round($c, $now);
    $c['plate'] += $came;
    if (($went = faith_plate_spend($c, $p, $now)) !== '') {
        $did[] = "plate:{$went}";
        // it is news once in a while. Their page says every day where it goes
        $db->value("SELECT 1 FROM `v4_faith_log` WHERE `chapel` = ? AND `kind` = 'plate' AND `at` > ? LIMIT 1", [$c['id'], $now - 5 * 86400]) === null && faith_chapel_note($c, 'plate', 1, "plate_{$went}", $now);
    }
    if ($p === null) {
        return $did;
    }
    $theme = faith_sermon_pick($c, $p, $now);
    $goes = $c['keeper'] === 0 ? faith_plate_idea($c, $p, $now) : (in_array($c['goes'], ['purse', 'hall'], true) ? 'poor' : $c['goes']);      // for tomorrow. Nobody helps themselves with somebody else holding the keys
    $db->exec('UPDATE `v4_chapels` SET `theme` = ?, `goes` = ? WHERE `id` = ?', [$theme, $goes, $c['id']]);
    faith_chapel_note($c, 'sermon', 1, "sermon_{$theme}", $now, ['who' => $p['username']], ['who' => $p['userid']]);
    $n >= MCC_CHAPEL_HALL && god_clout($p['userid'], MCC_CHAPEL_SWAY['full'] * ($n >= 200 ? 2 : 1));
    return [...$did, "sermon:{$theme}"];
}

/** What else there is to do in a turn: a feud goes on, and the first of these that is due: a feast, a parting, a scandal, a preacher nobody listens to, a quarrel, a poster. */
function faith_chapel_rest(array $c, ?array $p, int $n, int $now): array
{
    $did = [];
    if ($c['foe'] > 0 && ($what = faith_feud_turn($c, $now)) !== '') {
        $did[] = "feud:{$what}";
        if ($what === 'ends') {
            return $did;
        }
    }
    if ($c['feast'] <= $now) {
        faith_chapel_feast($c, $now);
        return [...$did, 'feast'];
    }
    if ($c['strain'] >= MCC_CHAPEL_BREAKS) {
        if (faith_chapel_home($c, $now) > 0) {                            // there is room now. It is what they do with it at the next turn
            return [...$did, 'home'];
        }
        return [...$did, faith_chapel_split($c, $p, $n, $now) > 0 ? 'splits' : 'falls:strain'];
    }
    if ($p === null) {
        return $did;
    }
    if ($c['goes'] === 'purse' && $c['keeper'] === 0 && $c['given'] > 0 && $c['pulpit_at'] < $now - 86400 && faith_pick("found/{$c['id']}/{$p['userid']}/" . intdiv($now, 3600), 100) < 5) {
        faith_chapel_falls($c, $p, 'shame', $now);
        return [...$did, 'falls:shame'];
    }
    if ($c['fervour'] < MCC_CHAPEL_DEAF[0] && $c['pulpit_at'] < $now - MCC_CHAPEL_DEAF[1]) {
        faith_chapel_falls($c, $p, 'deaf', $now);
        return [...$did, 'falls:deaf'];
    }
    if (faith_feud_look($c, $now)) {
        return [...$did, 'feud'];
    }
    return faith_hall_stand($c, $p, $n, $now) ? [...$did, 'stands'] : $did;
}

/**
 * The turn of one chapel. Returns what it did, in words with spaces between them, for tests and tools: shuts, rises, plate:poor (or wherever it went), sermon:rent, feast, splits, home (others did, to make room), falls:shame, feud, feud:scores, feud:ends, stands.
 * Outside a transaction, under the residents' lock. When the next one is, is written down first, so that a turn which goes wrong is not tried every minute.
 */
function faith_chapel_turn(int $id, int $now): string
{
    global $db;
    $c = faith_chapel_get($id);
    if ($c === null) {
        return '';
    }
    $new = $c['day'] !== faith_chapel_day($now);
    $db->exec('UPDATE `v4_chapels` SET `next` = ? WHERE `id` = ?', [$now + ($new ? MCC_CHAPEL_SOON : MCC_CHAPEL_EVERY), $id]);
    faith_chapels(true);
    $f = faiths()[$c['faith']] ?? faiths(true)[$c['faith']] ?? null;
    $n = (int)$db->value('SELECT COUNT(*) FROM `v4_believers` WHERE `chapel` = ?', [$id], 0);
    if ($f === null || ($n < MCC_CHAPEL_FEW && $c['began'] < $now - 3 * 86400 && !act_trouble($c['city']))) {
        faith_chapel_close($id, $f === null ? 'over' : 'empty', $now);
        return 'shuts';
    }
    $c['souls'] = $n;
    $c['keeper'] = $c['keeper'] > 0 ? faith_keeper($c, $now) : 0;         // engine/mods/FaithPew.php: keys that nobody has used for a while are handed in
    $did = [];
    $p = faith_chapel_soul($c['preacher']);
    if ($p !== null && faith_chapel_away($c, $p)) {
        $p = null;                                                        // no sermon, the plate does not go round, and nobody else is put in the pulpit
    } elseif ($p === null || $p['home'] !== $c['city'] || $p['faith'] !== $c['faith']) {
        $was = $c['preacher'];
        $p = faith_chapel_soul(faith_chapel_rises($id, $now, $was));
        $p === null && $was > 0 && $db->exec('UPDATE `v4_chapels` SET `preacher` = 0 WHERE `id` = ?', [$id]);
        $c = ['souls' => $n, 'keeper' => $c['keeper']] + faith_chapel_get($id);
        $p === null || $did[] = 'rises';
    }
    array_push($did, ...($new ? faith_chapel_morning($c, $p, $n, $now) : faith_chapel_rest($c, $p, $n, $now)));
    // and how they are after it
    if (($c = faith_chapel_get($id)) !== null) {
        $p = $c['preacher'] > 0 ? $p : null;
        [$fervour, $strain] = faith_chapel_mood($c, $p, $n, faith_felt(faith_lately($now), $f['creed'], $c['city'], $c['faith'], $id), $f['strain']);
        faith_chapel_stir($id, $fervour - $c['fervour'], $strain, $did ? 0 : $n);      // who walked out or came over has not been counted
        $f['strain'] > 0 && $db->exec('UPDATE `v4_faiths` SET `strain` = GREATEST(0, `strain` - 1) WHERE `id` = ?', [$c['faith']]);        // what the whole faith is at odds about wears off, chapel by chapel
    }
    $did && faith_chapels(true);
    return implode(' ', array_filter($did));
}
