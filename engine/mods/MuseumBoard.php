<?php
declare(strict_types=1);

/**
 * LMCodes: the museum, for people with gaps in their cases. Where each set comes from, a board for swapping spares, and
 * a visiting show each week that borrows from finished sets.
 *
 * The board is one spare relic for one relic, never money, so nothing but relics can change hands on it. It holds the
 * same offers as the trading desk (v4_museum_offers), only made out to nobody: the first to accept has it. The spare
 * stays with whoever offered it. It is looked for again when somebody accepts, and an offer whose spare has gone is not
 * shown. Both halves move in one transaction (museum_answer() in Under.php).
 * Once a week three residents put something up, so that a quiet city has a board too: always like for like in grade.
 *
 * The show asks for one relic from each set, never the rare one. It takes a spare from anybody who has finished that
 * set, for a quarter more than the desk pays, and at most three a week from one player: about $1,000 to $2,500 in
 * place of the $750 to $2,000 the desk would have given. What is lasting is the line on the plaque.
 */
const MCC_BOARD_DAYS = 7;                  // an offer stays up this long
const MCC_BOARD_OFFERS = 5;                // and one player may have this many up
const MCC_BOARD_SHOWN = 24;
const MCC_BOARD_LOCALS = [1, 1, 2];        // grades of what residents put up in a week
const MCC_SHOW_WEEK = 3;                   // spares one player may lend in a week
const MCC_SHOW_EXTRA = 25;                 // percent over the desk's price
/** The visiting shows, one a week and round again after half a year: [name, what the curator says about it] */
const MCC_SHOWS = [
    ['Things Left Below', 'It opens on Thursday, whether or not the walls are dry.'], ['A City Under the City', 'They wanted a map as well. There is no map.'], ['Mislaid', 'Every label begins with the word allegedly.'],
    ['Eleven Feet of Silt', 'Sensible shoes are advised. So is a coat.'], ['The Lost Property of Everybody', 'Four people have already recognised something and left quickly.'], ['Small Metal Objects', 'The title was a committee.'],
    ['What the River Kept', 'The river has been invited and is expected.'], ['By Lamplight', 'They will not turn the lights on. It is an idea somebody had.'], ['Provenance Unknown', 'The insurers asked for a different title.'],
    ['Please Do Not Touch', 'Last time, somebody touched.'], ['Found Objects, Lost Owners', 'If an owner turns up, it is a different exhibition.'], ['The Night Shift', 'Open from ten until the caretaker wants to go home.'],
    ['Nine Rooms and a Corridor', 'The corridor is said to be the best of it.'], ['Rust', 'Exactly what it sounds like. They are very proud.'], ['Letters From Downstairs', 'There are no letters. Nobody has told them.'],
    ['The Good Old Days', 'With a notice at the door saying that they were not.'], ['Pockets', 'What people had in them, and what it says about them.'], ['One Careful Owner', 'In a hall that used to sell motor cars.'],
    ['Dug Up', 'The posters show a spade. No spade was used.'], ['A Short History of Getting Away', 'Ends in a room with no exit. This is on purpose.'], ['The Quiet Collection', 'You are asked to whisper. The whispering is quite loud.'],
    ['Behind the Bricks', 'They have built a wall to show things in front of.'], ['Everything Must Go Back', 'Written very large, over the door, by the lenders.'], ['Curiosities, Various', 'They ran out of titles, and the budget.'],
    ['The Year the Lights Went Out', 'Bring your own torch. They are not joking.'], ['Tomorrow Closed', 'It is a play on words. Nobody has laughed so far.'],
];

/** The week a moment falls in, as a number that goes up by one each Monday. */
function museum_week(?int $now = null): int
{
    return intdiv(living_day($now) + 3, 7);
}

/** ['name', 'line'] of the show on in a week. */
function museum_show_of(int $week): array
{
    return MCC_SHOWS[$week % count(MCC_SHOWS)];
}

/** The relic the show would like from a set this week. Never the rare one. */
function museum_ask(string $set, int $week): string
{
    $keys = array_values(array_filter(relics_by_set()[$set], fn (string $k): bool => MCC_RELICS[$k][1] < 3));
    return $keys[(crc32("show|{$set}") + $week) % count($keys)];
}

function museum_lend_price(string $key): int
{
    return intdiv(MCC_MUSEUM_PRICES[MCC_RELICS[$key][1]] * (100 + MCC_SHOW_EXTRA), 100);
}

/** Lend the spare the show asks for from a set you have finished. Returns ['relic', 'money', 'show'], or why not. */
function museum_lend(int $userid, string $set, ?int $now = null): array|string
{
    global $db;
    if (!isset(MCC_RELIC_SETS[$set])) {
        return 'The museum has no such case.';
    }
    $now ??= time();
    $week = museum_week($now);
    $key = museum_ask($set, $week);
    $why = '';
    $ok = $db->attempt(function () use ($db, $userid, $set, $week, $key, $now, &$why): bool {
        $db->row('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($db->value('SELECT 1 FROM `v4_museum_sets` WHERE `userid` = ? AND `setkey` = ?', [$userid, $set]) === null) {
            $why = 'The show borrows from people who have finished the set.';
            return false;
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_museum_loans` WHERE `userid` = ? AND `week` = ?', [$userid, $week], 0) >= MCC_SHOW_WEEK) {
            $why = 'You have lent ' . MCC_SHOW_WEEK . ' things this week. There is another show on Monday.';
            return false;
        }
        if ($db->value('SELECT 1 FROM `v4_museum_loans` WHERE `userid` = ? AND `setkey` = ? AND `week` = ?', [$userid, $set, $week]) !== null) {
            $why = 'The show has yours already.';
            return false;
        }
        if (!relic_take_spare($userid, $key)) {
            $why = 'You have no spare ' . relic_name($key) . '.';
            return false;
        }
        $db->insert('v4_museum_loans', ['userid' => $userid, 'setkey' => $set, 'week' => $week, 'relic' => $key, 'at' => $now]);
        return wallet_give($userid, 'money', museum_lend_price($key));
    });
    return $ok ? ['relic' => $key, 'money' => museum_lend_price($key), 'show' => museum_show_of($week)[0]] : $why;
}

/** A player's loans to shows, the newest first: [set => rows]. */
function museum_loans(int $userid): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `setkey`, `week`, `relic`, `at` FROM `v4_museum_loans` WHERE `userid` = ? ORDER BY `week` DESC LIMIT 400', [$userid]) as $r) {
        $out[$r['setkey']][] = $r;
    }
    return $out;
}

/* ---- where to look ---- */

/** Where each set is likeliest to turn up: [set => ['city' => id, 'name', 'level' => needed to go there]]. The other way round from under_city_sets(). */
function museum_places(): array
{
    global $db;
    $cities = $db->all('SELECT `cityid`, `cityname`, `cityminlevel` FROM `cities` ORDER BY `cityid`');
    $out = [];
    foreach (array_keys(MCC_RELIC_SETS) as $i => $set) {
        $c = $cities[$i % max(1, count($cities))] ?? ['cityid' => 0, 'cityname' => 'the city', 'cityminlevel' => 1];
        $out[$set] = ['city' => (int)$c['cityid'], 'name' => $c['cityname'], 'level' => (int)$c['cityminlevel'], 'at' => $i % max(1, count($cities)), 'of' => max(1, count($cities))];
    }
    return $out;
}

/**
 * The level worth going down to for a relic, in its own city: the first where it is nearly as likely as it ever gets
 * (three quarters). ['level', 'one_in' => one relic in this many found there is it]. Worked out from the table that places them.
 */
function museum_depth(string $key, int $at, int $cities): array
{
    $grade = MCC_RELICS[$key][1];
    return once("museum_depth|{$grade}|{$at}|{$cities}|" . MCC_RELICS[$key][0], function () use ($key, $at, $cities): array {
        $share = [];
        for ($d = 1; $d < MCC_UNDER_BOTTOM; $d++) {
            $w = under_relic_weights($d, $at, $cities);
            $share[$d] = $w[$key] / array_sum($w);
        }
        foreach ($share as $d => $s) {
            if ($s >= 0.75 * max($share)) {
                return ['level' => $d, 'one_in' => (int)round(1 / $s)];
            }
        }
        return ['level' => 1, 'one_in' => 40];
    });
}

/* ---- the swap board ---- */

/** Put a spare on the board for one relic you want. Null when it is up, or why not. */
function board_offer(int $userid, string $give, string $want): ?string
{
    global $db;
    if (!isset(MCC_RELICS[$give], MCC_RELICS[$want])) {
        return 'Pick a spare to give and a relic to ask for.';
    }
    if ($give === $want) {
        return 'That would leave you both where you started.';
    }
    $why = null;
    $ok = $db->attempt(function () use ($db, $userid, $give, $want, &$why): bool {
        $db->row('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $r = $db->row('SELECT `qty`, `shown` FROM `v4_relics` WHERE `userid` = ? AND `relic` = ?', [$userid, $give]);
        $spare = $r === null ? 0 : (int)$r['qty'] - 1 + (int)$r['shown'];
        if ($spare < 1) {
            $why = 'You have no spare ' . relic_name($give) . '. The board takes spares only: yours goes in the case first.';
            return false;
        }
        $up = $db->all("SELECT `give`, `want` FROM `v4_museum_offers` WHERE `sender` = ? AND `receiver` = 0 AND `state` = 'open' AND `at` > ?", [$userid, time() - MCC_BOARD_DAYS * 86400]);
        if (count($up) >= MCC_BOARD_OFFERS) {
            $why = 'You have ' . MCC_BOARD_OFFERS . ' things on the board. Take one down first.';
            return false;
        }
        if (in_array(['give' => $give, 'want' => $want], $up, true)) {
            $why = 'That is on the board already.';
            return false;
        }
        $db->insert('v4_museum_offers', ['sender' => $userid, 'receiver' => 0, 'give' => $give, 'want' => $want, 'at' => time()]);
        return true;
    });
    return $ok ? null : $why;
}

/** What makes an offer one that is really there: open, not stale, and the spare still in its owner's hands. */
function board_live(): string
{
    return "`v4_museum_offers` AS `o` INNER JOIN `v4_relics` AS `s` ON `s`.`userid` = `o`.`sender` AND `s`.`relic` = `o`.`give` AND `s`.`qty` >= 1 AND `s`.`qty` + `s`.`shown` >= 2
        LEFT JOIN `v4_relics` AS `g` ON `g`.`userid` = ? AND `g`.`relic` = `o`.`give` LEFT JOIN `v4_relics` AS `w` ON `w`.`userid` = ? AND `w`.`relic` = `o`.`want` AND `w`.`qty` >= 1
        WHERE `o`.`receiver` = 0 AND `o`.`state` = 'open' AND `o`.`at` > ? AND `o`.`sender` <> ?";
}

/**
 * The board as this player sees it, best first: what they need and can pay for, what they need, what they can pay for,
 * the rest. Each row has 'need' (not in their case and not in hand) and 'can' (they hold what is asked). $only is one
 * relic to look for.
 */
function board_list(int $userid, string $only = ''): array
{
    global $db;
    $rows = $db->all('SELECT `o`.`id`, `o`.`sender`, `o`.`give`, `o`.`want`, `o`.`at`, `u`.`username`, COALESCE(`g`.`qty` + `g`.`shown`, 0) = 0 AS `need`, `w`.`qty` IS NOT NULL AS `can`, COALESCE(`w`.`qty` + `w`.`shown`, 0) >= 2 AS `easy` FROM ' . str_replace(' WHERE ', ' INNER JOIN `users` AS `u` ON `u`.`userid` = `o`.`sender` WHERE ', preg_replace('/\s+/', ' ', board_live()))
        . ($only !== '' ? ' AND `o`.`give` = ?' : '') . ' ORDER BY `need` AND `can` DESC, `need` DESC, `easy` DESC, `can` DESC, `o`.`id` DESC LIMIT ' . MCC_BOARD_SHOWN,
        array_merge([$userid, $userid, time() - MCC_BOARD_DAYS * 86400, $userid], $only !== '' ? [$only] : []));
    return array_values(array_filter($rows, fn (array $o): bool => isset(MCC_RELICS[$o['give']], MCC_RELICS[$o['want']])));
}

/** For the gaps in a player's cases: [relic => ['n' => offers of it, 'can' => a relic they hold that somebody wants for it, or '', 'want' => what one of the others asks]] */
function board_gaps(int $userid): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `o`.`give`, COUNT(*) AS `n`, MAX(CASE WHEN `w`.`qty` IS NOT NULL THEN `o`.`want` END) AS `can`, MAX(`o`.`want`) AS `want` FROM ' . board_live() . ' AND COALESCE(`g`.`qty` + `g`.`shown`, 0) = 0 GROUP BY `o`.`give`',
        [$userid, $userid, time() - MCC_BOARD_DAYS * 86400, $userid]) as $r) {
        if (isset(MCC_RELICS[$r['give']], MCC_RELICS[$r['want']])) {
            $out[$r['give']] = ['n' => (int)$r['n'], 'can' => (string)$r['can'], 'want' => $r['want']];
        }
    }
    return $out;
}

/** A player's own offers on the board. 'gone' says the spare is no longer there, so nobody else sees it. */
function board_mine(int $userid): array
{
    global $db;
    return $db->all("SELECT `o`.`id`, `o`.`give`, `o`.`want`, `o`.`at`, COALESCE(`s`.`qty` >= 1 AND `s`.`qty` + `s`.`shown` >= 2, 0) = 0 AS `gone` FROM `v4_museum_offers` AS `o` LEFT JOIN `v4_relics` AS `s` ON `s`.`userid` = `o`.`sender` AND `s`.`relic` = `o`.`give`
        WHERE `o`.`sender` = ? AND `o`.`receiver` = 0 AND `o`.`state` = 'open' AND `o`.`at` > ? ORDER BY `o`.`id` DESC", [$userid, time() - MCC_BOARD_DAYS * 86400]);
}

/** Once a week, three residents put a spare up. The first to look at the museum that week sets it off. */
function board_locals(?int $now = null): void
{
    global $db;
    $now ??= time();
    $week = museum_week($now);
    if ($db->value('SELECT 1 FROM `v4_museum_weeks` WHERE `week` = ?', [$week]) !== null || lost_local(0) === null) {
        return;
    }
    $db->attempt(function () use ($db, $week, $now): bool {
        if ($db->exec('INSERT IGNORE INTO `v4_museum_weeks` (`week`, `at`) VALUES (?, ?)', [$week, $now]) !== 1) {
            return false;
        }
        foreach (MCC_BOARD_LOCALS as $grade) {
            $who = lost_local();
            $like = array_keys(array_filter(MCC_RELICS, fn (array $r): bool => $r[1] === $grade));
            [$give] = array_splice($like, random_int(0, count($like) - 1), 1);
            $want = $like[random_int(0, count($like) - 1)];
            // a resident's own is on display and this one is loose, so it counts as a spare, and there is just the one
            $db->run('INSERT INTO `v4_relics` (`userid`, `relic`, `qty`, `shown`) VALUES (?, ?, 1, 1) ON DUPLICATE KEY UPDATE `qty` = `qty` + 1, `shown` = 1', [(int)$who['userid'], $give]);
            $db->insert('v4_museum_offers', ['sender' => (int)$who['userid'], 'receiver' => 0, 'give' => $give, 'want' => $want, 'at' => $now]);
        }
        return true;
    });
}
