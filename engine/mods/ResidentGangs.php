<?php
declare(strict_types=1);

/**
 * LMCodes: gangs run by residents, seen from the president's chair. How one is founded, joined, taken over and left is in ResidentRise.php, and their
 * wars are in ResidentWars.php. A player can apply to any of them and is judged by its own rules.
 *
 * There is no most. Ten of them have an old name (a charter in engine/residents/words.php) and a hall that was there before anybody: those come back by
 * themselves when their name has rested. All the others were founded by somebody who had MCC_GANG_PRICE, as a player's is, and got their name out of
 * engine/residents/gangnames.php. They grow to whatever they can pay for: a chair costs MCC_GANG_ROOM_PRICE, and MCC_RESIDENT_RENT is what keeps the big
 * ones from eating the city. Rent goes up faster than dues, so that every gang has a size it stops at, and a poor one stops early.
 *
 * They go by a clock of their own (`due` in v4_resident_gangs), up to MCC_RESIDENT_GANG_BATCH a round and no longer than MCC_RESIDENT_GANG_MS, whether or
 * not whoever has the chair is awake, so that somebody who applies has an answer within a quarter of an hour or so. A hundred and fifty of them come to three or four a minute.
 * A gang that is nearly out of respect, has lost three wars in a row or has not paid its rent for a fortnight gives up. One that is only small may go in with a bigger one.
 *
 * Real players come first in them. One that takes anybody always stands in the city where newcomers begin (resident_gang_door()); in a full one somebody gives up their
 * chair for a player until half of the gang are players (resident_gang_room()); and where a player is about there is a small job on, with a place in it (resident_gang_job()).
 *
 * WHAT PLAYERS ARE PROMISED. The money residents live on is in the kitty, a column no page, pay-out, theft or war can reach: whoever inherits a gang of theirs, robs it or beats
 * it finds no more in the vault than the city and other players put there. Two chairs in each are left for players (MCC_RESIDENT_GANG_KEEP). A gang with a player in it is
 * never merged; if its residents go, it is that player's. In MCC_RESIDENT_GANG_EMPTY cities no gang of theirs has its hall, one of them where newcomers can go, so that there are always
 * cities a small gang can take for next to nothing. Where a players' gang has a foothold theirs gather no more than MCC_RESIDENT_TURF a week, about what one player earns
 * in an evening of crimes. They are left out of the lists of the best gangs.
 */
const MCC_RESIDENT_GANG_EACH = 25;         // residents in the city for each of the ten old names
const MCC_RESIDENT_GANG_SIZE = [5, 9];     // how many put one of those up again
const MCC_RESIDENT_GANG_ROOM = 15;         // and the chairs in its hall
const MCC_RESIDENT_GANG_KEEP = 2;          // chairs in every gang that residents leave for players
const MCC_RESIDENT_GANG_EMPTY = 4;         // cities without one (half of them, in a small world)
const MCC_RESIDENT_GANG_TURN = [1800, 3600];     // seconds from one piece of business to the next...
const MCC_RESIDENT_GANG_LETTER = 600;      // ...or this long at most, when somebody has asked to join
const MCC_RESIDENT_GANG_BATCH = 8;         // gangs seen to in one round at most...
const MCC_RESIDENT_GANG_MS = 25;           // ...and none begun after this many milliseconds: a page may be waiting behind it
const MCC_RESIDENT_GANG_REST = 14 * 86400; // before a name that has come down can go up again...
const MCC_RESIDENT_GANG_REST_ANY = 2 * 86400;    // ...but one that takes anybody is not away for long: somebody who arrived today has nowhere else to ask
const MCC_RESIDENT_GANG_LOW = 40;          // with less respect than this they give up
const MCC_RESIDENT_GANG_LOST = 3;          // or after this many wars lost in a row
const MCC_RESIDENT_GANG_BROKE = 14;        // or this many days behind with the rent
const MCC_RESIDENT_GANG_FALL = 15;         // one a day gives up, for every so many there are
const MCC_RESIDENT_GANG_FORGET = 4;        // a week takes this part of what they are over or under a new gang's respect: people forget
const MCC_RESIDENT_GANG_FAME = [25, 50, 100, 200, 400];      // so many members is news
const MCC_RESIDENT_GANG_LIST = 20;         // on residents.php
const MCC_RESIDENT_RENT = [0.035, 50];     // each member costs this part of what one of them carries (resident_pocket) a day, and as much again for every so many members there are
const MCC_RESIDENT_TURF = 24;              // influence one of their gangs gathers in a week (10 are needed to hold a city; a crime is 1, a fight 5)...
const MCC_RESIDENT_TURF_BIG = [2, 60];     // ...and where no players' gang has a foothold, so much more for each member over ten, up to this
const MCC_RESIDENT_VAULT = 50000;          // what they keep in the vault besides what players have put in
const MCC_RESIDENT_GANG_JOB = 'count';          // the operation they plan for a player: two places and half a day, at what any gang's would pay
const MCC_RESIDENT_GANG_JOB_REST = 86400;       // from the start of one to the start of the next
const MCC_RESIDENT_GANG_JOB_PURSE = 2000;       // the president sees to it that this much is in the vault for one, out of their own pocket

/** What the words say of a gang: name, tag, founding words, what gets you in, lowest level, lowest standing, how it deals, and the level its people are around. */
function resident_charter(string $key): ?array
{
    return $key !== '' && $key[0] === '+' ? resident_charter_own($key) : resident_words()['gangs'][$key] ?? null;
}

/** How a gang deals with others: a key of MCC_PACT_MANNERS, for the code that has five kinds and not hundreds of names. */
function resident_manner(string $key): string
{
    return (string)(resident_charter($key)[6] ?? $key);
}

/** Their gangs' business, once a minute: whichever are due, a few at a time, and now and then an old name put up again. A turn that goes wrong comes round again in five minutes. $m: the residents' marks. */
function resident_gangs_round(array &$m): void
{
    global $db;
    $now = time();
    $began = hrtime(true);
    $due = array_column($db->all('SELECT `gang` FROM `v4_resident_gangs` WHERE `due` <= ? ORDER BY `due` LIMIT ' . MCC_RESIDENT_GANG_BATCH, [$now]), 'gang');
    foreach ($due as $n => $id) {
        if ($n > 0 && (hrtime(true) - $began) / 1e6 > MCC_RESIDENT_GANG_MS) {
            return;
        }
        resident_quietly(function () use ($db, $id, &$m): void {
            // each read when its turn comes: the one before may have gone in with it, and brought its kitty
            $x = $db->row('SELECT `x`.*, `g`.`gangPRESIDENT`, `g`.`gangRESPECT`, `u`.`userid` AS `boss` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang`
                LEFT JOIN `users` AS `u` ON `u`.`userid` = `g`.`gangPRESIDENT` AND `u`.`gang` = `g`.`gangID` WHERE `x`.`gang` = ?', [(int)$id]);
            $x !== null && resident_gang_due($x, $m);
        });
    }
    $m['form'] ??= $now;
    if (!$due || $m['form'] <= $now - 900) {             // with many of them there is hardly a minute when nobody is due
        $m['form'] = $now;
        resident_quietly(fn () => resident_gangs_form(resident_here_count()));
    }
}
resident_house_step('gangs', 60, 'resident_gangs_round');

/** One gang whose time has come. $x: its row, with its `gangPRESIDENT`, `gangRESPECT` and `boss` (null when the chair is empty). */
function resident_gang_due(array $x, array &$m): void
{
    global $db;
    $now = time();
    $gang = (int)$x['gang'];
    $db->exec('UPDATE `v4_resident_gangs` SET `due` = ? WHERE `gang` = ?', [$now + 300, $gang]);
    if ($x['boss'] === null) {                           // nobody in the chair
        resident_gang_fold($gang);
        return;
    }
    gang_wars_settle([$gang]);
    if (($m['fell'] ?? 0) <= $now - intdiv(86400, max(1, intdiv(resident_gangs_count(), MCC_RESIDENT_GANG_FALL))) && resident_gang_done($x)) {          // one a day, for every fifteen in the city
        $m['fell'] = $now;
        resident_gang_fold($gang, true);
        return;
    }
    $u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [(int)$x['boss']]);
    [$day, $did] = $db->transaction(function () use ($db, $gang, $x, $u): array {
        $db->value('SELECT 1 FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);         // before anything is read: what is in the vault and who put it there have to be of the same moment
        return resident_as($u, fn (): array => [resident_gang_keep($x), resident_gang_turn($x, $u)]);
    });
    if ($did && (int)$u['hospital'] === 0 && (int)$u['jail'] === 0) {
        resident_did((int)$u['userid'], 'gang');
    }
    if ($day && resident_gang_merge($gang)) {
        return;
    }
    $more = $db->value('SELECT 1 FROM `applications` WHERE `appGANG` = ? LIMIT 1', [$gang]) !== null;
    $db->exec('UPDATE `v4_resident_gangs` SET `due` = ? WHERE `gang` = ?', [$now + ($more ? 60 : random_int(...MCC_RESIDENT_GANG_TURN)), $gang]);
}

function resident_gangs_count(): int
{
    global $db;
    return (int)$db->value('SELECT COUNT(*) FROM `v4_resident_gangs`', [], 0);
}

/** What a day costs a gang of so many people around this level: rooms, lawyers, and keeping them out of each other's way. */
function resident_gang_rent(int $members, int $near): int
{
    return (int)(resident_pocket($near) * MCC_RESIDENT_RENT[0] * $members * (1 + $members / MCC_RESIDENT_RENT[1]));
}

/** With more than this in the kitty a gang asks nobody for dues (resident_club_turn()), and it is all that Old Man Harrow leaves it (harrow_gang()): a month of rent, and ten more chairs. */
function resident_gang_ample(int $members, int $near): int
{
    return 30 * resident_gang_rent($members, $near) + 10 * MCC_GANG_ROOM_PRICE;
}

/**
 * The books of a gang, before the president's own business: count heads, hear how the war went, pay the day's rent out of the kitty, and buy chairs when there are few left.
 * In the turn's transaction, as the president. Returns whether a day has gone by.
 */
function resident_gang_keep(array $x): bool
{
    global $db;
    $now = time();
    [$g, $boss, $kitty, $broke] = [(int)$x['gang'], (int)$x['boss'], (int)$x['kitty'], (int)$x['broke']];
    $n = $db->row('SELECT COUNT(*) AS `n`, COALESCE(SUM(`user_level` = 0), 0) AS `theirs`, ROUND(AVG(IF(`user_level` = 0, `level`, NULL))) AS `near` FROM `users` WHERE `gang` = ?', [$g]);
    [$members, $near, $fame] = [(int)$n['n'], (int)$n['near'], (int)$x['fame']];
    $form = resident_war_heard($x);
    foreach (MCC_RESIDENT_GANG_FAME as $most) {
        if ($members >= $most && $fame < $most) {
            $fame = $most;
            power_note('gang', 'grew', resident_gang_says($g) . " are {$most} strong now", ['weight' => $most >= 100 ? 3 : 2, 'city' => (int)$x['city'], 'who' => $boss, 'gang' => $g, 'amount' => $most]);
            sway_give($boss, intdiv($most, 5));
        }
    }
    $rent_at = (int)$x['rent_at'] ?: $now;
    if ($day = $rent_at <= $now - 86400) {
        $rent = resident_gang_rent((int)$n['theirs'], $near);          // players in it cost the kitty nothing, so a crowd of them cannot break it
        $broke = $kitty >= $rent ? max(0, $broke - 2) : $broke + 1;
        $kitty = max(0, $kitty - $rent);
        $rent_at = $rent_at < $now - 2 * 86400 ? $now : $rent_at + 86400;            // nobody is sent the bills for a week the clock stood still
    }
    $db->exec('UPDATE `v4_resident_gangs` SET `members` = ?, `near` = ?, `form` = ?, `fame` = ?, `kitty` = ?, `broke` = ?, `rent_at` = ?, `chair_at` = IF(`chair_at` = 0, ?, `chair_at`) WHERE `gang` = ?', [$members, $near, $form, $fame, $kitty, $broke, $rent_at, $now, $g]);
    $free = (int)$db->value('SELECT `gangCAPACITY` FROM `gangs` WHERE `gangID` = ?', [$g], 0) - $members;
    $free += max(0, $members - (int)$n['theirs'] - intdiv((int)$n['theirs'], 3));              // their kitty buys chairs for residents, and for one player to three of them; not for a crowd of players
    $places = $free > MCC_RESIDENT_GANG_KEEP ? 0 : min(intdiv(max(0, $kitty - 3 * resident_gang_rent($members, $near)), MCC_GANG_ROOM_PRICE), max(2, intdiv($members, 4)), MCC_GANG_ROOM_AT_ONCE);
    $places > 0 && resident_gang_chairs($g, $boss, $places);
    return $day;
}

/** Chairs out of the kitty: through the vault and by the order a president gives, at the price a president pays. In a transaction. */
function resident_gang_chairs(int $gang, int $boss, int $places): bool
{
    global $db;
    $cost = $places * MCC_GANG_ROOM_PRICE;
    if ($db->exec('UPDATE `v4_resident_gangs` SET `kitty` = `kitty` - ? WHERE `gang` = ? AND `kitty` >= ?', [$cost, $gang, $cost]) !== 1) {
        return false;
    }
    vault_give($gang, $cost);
    if (gang_buy_room($gang, $boss, $places)['ok']) {
        return true;
    }
    vault_take($gang, $cost);
    $db->exec('UPDATE `v4_resident_gangs` SET `kitty` = `kitty` + ? WHERE `gang` = ?', [$cost, $gang]);
    return false;
}

/** A gang of theirs, or a players', as the record prints it. */
function resident_gang_says(int $gang): string
{
    global $db;
    return gang_plain((string)$db->value('SELECT `gangNAME` FROM `gangs` WHERE `gangID` = ?', [$gang], 'a gang that is no more'));
}

/** Somebody has asked to join: their president reads it sooner. */
function resident_gang_asked(int $gang): void
{
    global $db;
    $db->exec('UPDATE `v4_resident_gangs` SET `due` = LEAST(`due`, ?) WHERE `gang` = ?', [time() + random_int(120, MCC_RESIDENT_GANG_LETTER), $gang]);
}

/** What the people of a gang think of a player between them. Under the sixth word of their charter they say no. */
function resident_gang_likes(int $gang, int $player): int
{
    global $db;
    return (int)$db->value('SELECT COALESCE(SUM(`b`.`standing`), 0) FROM `v4_resident_bonds` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`resident` WHERE `b`.`userid` = ? AND `u`.`gang` = ?', [$player, $gang], 0);
}

/** The city for a new gang whose people are around level $near: one with none, or null if the rest are to be left without. $taken: city ids. */
function resident_gang_city(int $near, array $taken): ?array
{
    global $db;
    $all = $db->all('SELECT `cityid`, `cityminlevel` FROM `cities` ORDER BY `cityminlevel`, `cityid`');
    $free = array_filter($all, fn (array $c): bool => !in_array((int)$c['cityid'], $taken, true));
    if (count($free) <= min(MCC_RESIDENT_GANG_EMPTY, intdiv(count($all), 2))) {
        return null;
    }
    $easy = array_filter(array_slice($all, 0, 3), fn (array $c): bool => !in_array((int)$c['cityid'], $taken, true));
    if (count($all) > 3 && count($easy) === 1) {         // the last of the three where newcomers can go stays open
        $free = array_udiff($free, $easy, fn (array $a, array $b): int => (int)$a['cityid'] <=> (int)$b['cityid']);
    }
    usort($free, fn (array $a, array $b): int => abs((int)$a['cityminlevel'] - $near) <=> abs((int)$b['cityminlevel'] - $near));
    return $free[0] ?? null;
}

/** The city a gang has its hall in, for somebody at this level who lives in $home: their own if there is room for one more kind of trouble there, else the nearest to their level. They never open one of the last quiet cities. */
function resident_gang_base(int $level, int $home): array
{
    global $db;
    $taken = array_map('intval', array_column($db->all('SELECT DISTINCT `city` FROM `v4_resident_gangs`'), 'city'));
    $all = array_column($db->all('SELECT `cityid`, `cityminlevel` FROM `cities` WHERE `cityminlevel` <= ? ORDER BY `cityminlevel` DESC, `cityid`', [$level]), null, 'cityid');
    if (isset($all[$home]) && in_array($home, $taken, true)) {
        return $all[$home];
    }
    $free = resident_gang_city($level, $taken);
    if ($free !== null && isset($all[$free['cityid']])) {
        return $free;
    }
    return array_values(array_filter($all, fn (array $c): bool => in_array((int)$c['cityid'], $taken, true)))[0] ?? $free ?? reset($all) ?: ['cityid' => $home, 'cityminlevel' => 1];
}

/**
 * Up to $n residents who would join a gang in this city: allowed to live there, with no gang, and somewhere around level $near (the nearest to that, where there are too few), those who live there already first. With $clout, whoever has the most of it comes before chance.
 * Their levels are well spread, so that the weak of a strong gang and the strong of a weak one are a match, and a war can go either way.
 */
function resident_gang_pool(array $city, int $near, int $n, bool $clout = false): array
{
    global $db;
    return array_map('intval', array_column($db->all('SELECT `u`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` ' . ($clout ? 'LEFT JOIN `v4_resident_sway` AS `s` ON `s`.`userid` = `r`.`userid` ' : '') . 'WHERE `r`.`state` = 1 AND `u`.`gang` = 0 AND `u`.`level` >= ?
        ORDER BY GREATEST(0, ? - CAST(`u`.`level` AS SIGNED), CAST(`u`.`level` AS SIGNED) - ?), `r`.`home` = ? DESC, ' . ($clout ? 'COALESCE(`s`.`clout`, 0) DESC, ' : '') . 'RAND() LIMIT ' . $n, [(int)$city['cityminlevel'], (int)($near * 0.6) - 2, (int)($near * 1.6) + 6, (int)$city['cityid']]), 'userid'));
}

/** Put one of the ten old names over its door again, if there are enough of them about and one has rested. Nobody pays for it: the hall was always there. */
function resident_gangs_form(int $here): void
{
    global $db;
    $now = time();
    $words = resident_words()['gangs'];
    $have = $db->all('SELECT `gang`, `charter`, `city`, `near` FROM `v4_resident_gangs`');
    $door = resident_gang_door($have);
    $up = array_values(array_intersect(array_column($have, 'charter'), array_keys($words)));
    if ($door === null && count($up) >= min(count($words), intdiv($here, MCC_RESIDENT_GANG_EACH))) {
        return;
    }
    $been = array_column($db->all('SELECT `charter`, `rest` FROM `v4_resident_charters`'), 'rest', 'charter');
    $left = array_filter(array_diff(array_keys($words), $up), fn (string $key): bool => (int)($been[$key] ?? 0) <= $now);
    usort($left, fn (string $a, string $b): int => $words[$a][7] <=> $words[$b][7]);
    // one that takes anybody comes before all others, so that somebody who arrived today has a gang to ask
    $first = $door !== null ? [$door[0]] : (array_filter($up, 'resident_gang_any') ? [] : array_slice(array_values(array_filter($left, 'resident_gang_any')), 0, 1));
    $left = $door !== null ? [$door[0]] : array_slice($left, 0, 3);                    // in a small city, the ones newcomers can be of use to
    if (!$left) {
        return;
    }
    $size = random_int(...MCC_RESIDENT_GANG_SIZE);
    $taken = array_map('intval', array_column($have, 'city'));
    foreach ([...$first, $left[random_int(0, count($left) - 1)]] as $key) {
        [$name, $tag, $about, , , , , $near] = $words[$key];
        $city = $door[1] ?? resident_gang_city($near, $taken);       // a city to itself while there is one to be had
        $city ??= count($have) < count($words) ? null : resident_gang_base($near, 0);
        $who = $city === null ? [] : array_slice(array_values(array_unique([...resident_gang_pool($city, $near, 1, true), ...resident_gang_pool($city, $near, $size)])), 0, $size);       // clout has one place, and the chair; the rest are chance
        if (count($who) >= MCC_RESIDENT_GANG_SIZE[0]) {
            break;
        }
    }
    $full = "{$name} (residents)";
    if (count($who) < MCC_RESIDENT_GANG_SIZE[0] || $db->value('SELECT 1 FROM `gangs` WHERE `gangNAME` = ? LIMIT 1', [e($full)]) !== null) {
        return;
    }
    $db->transaction(function () use ($db, $who, $full, $tag, $about, $key, $city, $been): void {
        $in = implode(', ', array_fill(0, count($who), '?'));
        $who = array_map('intval', array_column($db->all("SELECT `userid` FROM `users` WHERE `userid` IN ({$in}) AND `gang` = 0 ORDER BY `userid` FOR UPDATE", $who), 'userid'));
        if (count($who) < 2) {
            return;
        }
        $who = array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `userid` IN (' . implode(', ', $who) . ') ORDER BY `level` DESC, `userid`'), 'userid'));
        $who = king_first($who);                             // the one with the most clout has the chair (Kingmaker.php)
        $gang = resident_gang_open($who, $full, $tag, $about, (int)$city['cityid'], MCC_RESIDENT_GANG_ROOM, $key);
        resident_news('gang', $who[0], (isset($been[$key]) ? 'has put an old name back over a door: ' : 'founded a gang: ') . $full, (int)$city['cityid'], 3, 0, $gang);
        power_note('gang', 'old', resident_plain(resident_user_name($who[0])) . (isset($been[$key]) ? ' has put an old name back over a door: ' : ' opened the hall of ') . $full, ['weight' => 2, 'city' => (int)$city['cityid'], 'who' => $who[0], 'gang' => $gang]);
        sway_give($who[0], 10);
    });
}

/**
 * A gang of theirs opens. $who: who is in it, the president first, all of them locked and free to come. $key: its charter, or what comes before the number in one
 * of its own (resident_charter_make()). In the caller's transaction. Returns its number.
 */
function resident_gang_open(array $who, string $full, string $tag, string $about, int $city, int $room, string $key): int
{
    global $db;
    $now = time();
    $in = implode(', ', array_map('intval', $who));
    $gang = $db->insert('gangs', ['gangNAME' => e($full), 'gangPREF' => $tag, 'gangDESC' => nl2br(e($about . "\n\nThis gang is run by residents, who are played by the computer. Players can join it.")), 'gangRESPECT' => MCC_GANG_START_RESPECT, 'gangPRESIDENT' => $who[0], 'gangVICEPRES' => $who[1] ?? $who[0], 'gangCAPACITY' => $room, 'gangAMENT' => '']);
    $db->insert('v4_gang', ['gang' => $gang, 'week' => turf_week()]);
    $db->exec("UPDATE `users` SET `gang` = ?, `daysingang` = 0 WHERE `userid` IN ({$in})", [$gang]);
    $db->exec("UPDATE `v4_residents` SET `home` = ? WHERE `userid` IN ({$in}) AND " . MCC_TROUBLE_STAY, [$city]);
    $db->insert('v4_resident_gangs', ['gang' => $gang, 'charter' => $key[0] === '+' ? $key . str_pad(base_convert((string)$gang, 10, 36), 6, '0', STR_PAD_LEFT) : $key, 'city' => $city, 'made' => $now, 'feud' => $now + random_int(...MCC_RESIDENT_FEUD_FIRST), 'size' => min(255, count($who)), 'due' => $now + random_int(60, MCC_RESIDENT_GANG_TURN[1]),
        'members' => count($who), 'near' => (int)$db->value("SELECT ROUND(AVG(`level`)) FROM `users` WHERE `userid` IN ({$in})"), 'rent_at' => $now, 'chair_at' => $now, 'war' => (int)$db->value('SELECT COALESCE(MAX(`id`), 0) FROM `v4_wars`', [], 0)]);
    unset($GLOBALS['mcc_pact_manners']);
    return $gang;
}

/** Whether a gang takes anybody at all: any level, and no good turn first. */
function resident_gang_any(string $key): bool
{
    $c = resident_charter($key);
    return $c !== null && $c[4] <= 1 && $c[5] <= 0;
}

/** The old names that take anybody. Theirs is the hall newcomers are sent to, and there is always a chair in it for a player: resident_gang_room(). */
function resident_gang_halls(): array
{
    return array_values(array_filter(array_keys(resident_words()['gangs']), 'resident_gang_any'));
}

/** When no such hall stands in the city where newcomers begin: [the charter to put up there, the city]. Its name need not have rested. null when all is well. $have: the gangs there are, with 'gang', 'charter', 'city' and 'near'. */
function resident_gang_door(array $have): ?array
{
    global $db;
    $city = $db->row('SELECT `cityid`, `cityminlevel` FROM `cities` ORDER BY `cityminlevel`, `cityid` LIMIT 1');
    $up = array_intersect_key(array_column($have, 'city', 'charter'), array_flip(resident_gang_halls()));
    if ($city === null || in_array((int)$city['cityid'], array_map('intval', $up), true)) {
        return null;
    }
    $keys = array_diff(resident_gang_halls(), array_keys($up));
    if (!$keys) {                                        // all of them stand elsewhere: the one with the humblest people moves
        $near = array_intersect_key(array_column($have, 'near', 'charter'), $up);
        asort($near);
        $gang = (int)(array_column($have, 'gang', 'charter')[array_key_first($near)] ?? 0);
        // what they gathered this week stays behind with nobody: a player who has the gang after them must not find it there
        $db->exec('UPDATE `v3_turf` AS `t` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `t`.`gang` AND `x`.`city` = `t`.`city` AND `x`.`week` = `t`.`week` SET `t`.`points` = GREATEST(0, `t`.`points` - CAST(`x`.`turf` AS SIGNED)) WHERE `x`.`gang` = ?', [$gang]);
        $db->exec('UPDATE `v4_resident_gangs` SET `city` = ?, `turf` = 0 WHERE `gang` = ?', [(int)$city['cityid'], $gang]);
        $db->exec('UPDATE `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` SET `r`.`home` = ? WHERE `u`.`gang` = ? AND ' . str_replace('`v4_residents`', '`r`', MCC_TROUBLE_STAY), [(int)$city['cityid'], $gang]);
        return null;
    }
    $been = array_column($db->all('SELECT `charter`, `rest` FROM `v4_resident_charters`'), 'rest', 'charter');
    usort($keys, fn (string $a, string $b): int => [(int)($been[$a] ?? 0) > time(), resident_charter($a)[7]] <=> [(int)($been[$b] ?? 0) > time(), resident_charter($b)[7]]);
    return [$keys[0], $city];
}

/**
 * SQL: whether somebody in a residents' gang would find a player a chair when all are taken (`g` is its row in gangs, `x` in v4_resident_gangs): how many residents could get up, which they
 * do until half of the gang are players, or 1 in a newcomers' hall. 0 for no. resident_gang_room() goes by it.
 */
function resident_gang_spare_sql(): string
{
    return "(SELECT GREATEST(IF(2 * SUM(`u`.`user_level` = 0) > COUNT(*), SUM(`u`.`user_level` = 0 AND `u`.`userid` NOT IN (`g`.`gangPRESIDENT`, `g`.`gangVICEPRES`)), 0), IF(`x`.`charter` IN ('" . implode("', '", resident_gang_halls()) . "'), 1, 0)) FROM `users` AS `u` WHERE `u`.`gang` = `g`.`gangID`)";
}

/**
 * A chair for a player in a gang that has none left: the resident with the highest level, who has outgrown it, gets up. The two who run it stay, and nobody gets up once half of the gang are players:
 * the residents pay for it. In a newcomers' hall one more chair is brought in then, which whoever inherits the gang does not get (resident_gang_fold()). Call inside a transaction.
 */
function resident_gang_room(int $gang, int $by, int $player): void
{
    global $db;
    $g = $db->row('SELECT `g`.`gangCAPACITY`, `g`.`gangPRESIDENT`, `g`.`gangVICEPRES`, `x`.`charter`, ' . resident_gang_spare_sql() . ' AS `spare`, (SELECT COUNT(*) FROM `users` WHERE `gang` = `g`.`gangID`) AS `n`, (SELECT COUNT(*) FROM `users` WHERE `gang` = `g`.`gangID` AND `user_level` = 0) AS `theirs`
        FROM `gangs` AS `g` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` WHERE `g`.`gangID` = ?', [$gang]);
    if ($g === null || (int)$g['n'] !== (int)$g['gangCAPACITY'] || (int)$g['spare'] === 0) {
        return;
    }
    $who = 2 * (int)$g['theirs'] <= (int)$g['n'] ? 0 : (int)$db->value('SELECT `userid` FROM `users` WHERE `gang` = ? AND `user_level` = 0 AND `userid` NOT IN (?, ?) ORDER BY `level` DESC, `userid` LIMIT 1', [$gang, (int)$g['gangPRESIDENT'], (int)$g['gangVICEPRES']], 0);
    if ($who > 0) {
        gang_lock('SELECT `userid` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', [$who, $by, $player]);
        gang_leave($gang, $who);
    } else {
        $db->exec('UPDATE `gangs` SET `gangCAPACITY` = `gangCAPACITY` + 1 WHERE `gangID` = ?', [$gang]);
    }
}

/** The president makes the vault up to this much, as far as their own pocket goes. */
function resident_gang_puts(int $gang, int $by, int $to): void
{
    global $db;
    $short = $to - (int)$db->value('SELECT `gangMONEY` FROM `gangs` WHERE `gangID` = ?', [$gang], 0);
    if ($short > 0) {
        gang_donate($gang, $by, min($short, (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$by], 0)), 0);
    }
}

/** Something small for the players in it: a job with a place free, begun with a hired hand once one of them has taken it. Whether there was anything to do. */
function resident_gang_job(int $gang, int $by): bool
{
    global $db;
    $op = syn_now($gang);
    if ($op !== null) {
        $plan = syn_plan($op['plan']);
        if ($op['state'] !== 'crew' || $plan === null || (int)$op['made'] >= time() - 1800 || $db->value('SELECT 1 FROM `v4_op_crew` WHERE `op` = ? LIMIT 1', [(int)$op['id']]) === null) {
            return false;
        }
        $fee = syn_hire_cost($plan, syn_crew($op, $plan));                                     // a hand beside somebody of a high level asks for more
        if ($fee > (int)$db->value('SELECT `gangMONEY` FROM `gangs` WHERE `gangID` = ?', [$gang], 0) + (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$by], 0)) {
            return syn_off($gang, $by)['ok'];                                                  // more than they have: nobody is kept waiting for it
        }
        resident_gang_puts($gang, $by, $fee);
        return syn_go($gang, $by)['ok'];
    }
    if ($db->value('SELECT 1 FROM `users` WHERE `gang` = ? AND `user_level` <> 0 AND `laston` > ? LIMIT 1', [$gang, time() - 2 * 86400]) === null
        || $db->value('SELECT 1 FROM `v4_gang_ops` WHERE `gang` = ? AND `made` > ? LIMIT 1', [$gang, time() - MCC_RESIDENT_GANG_JOB_REST]) !== null) {
        return false;
    }
    resident_gang_puts($gang, $by, MCC_RESIDENT_GANG_JOB_PURSE);
    return syn_start($gang, $by, MCC_RESIDENT_GANG_JOB, MCC_SYN_CUT[0])['ok'];
}

/** The president's business: one thing at a time. $gang is its row in v4_resident_gangs, $u the president's own. Run as them. Returns whether there was any. */
function resident_gang_turn(array $gang, array $u): bool
{
    global $db;
    [$g, $id, $city] = [(int)$gang['gang'], (int)$u['userid'], (int)$gang['city']];
    $c = resident_charter((string)$gang['charter']);
    foreach (array_slice(gang_applications($g), 0, 1) as $a) {
        $them = (int)$a['userid'];
        $low = $c !== null && (int)$a['level'] < $c[4];
        $yes = $c !== null && !$low && resident_gang_likes($g, $them) >= $c[5];
        if ($yes && (int)$a['gang'] === 0) {
            resident_gang_room($g, $id, $them);
        }
        if (!gang_answer_application($g, $id, (int)$a['appID'], $yes, $low ? 'level' : 'turn')['ok'] && $yes) {
            gang_answer_application($g, $id, (int)$a['appID'], false, 'full');      // full, or already in another
        } elseif ($yes) {
            resident_gang_job($g, $id);
        }
        return true;
    }
    if (resident_gang_job($g, $id)) {
        return true;
    }
    if (resident_gang_peace($g, $id)) {
        return true;
    }
    $week = turf_week();
    if ($gang['week'] !== $week) {                       // a new week: what the city paid them for the last one is spent
        $db->exec('UPDATE `v4_resident_gangs` SET `week` = ?, `turf` = 0 WHERE `gang` = ?', [$week, $g]);
        $db->exec('UPDATE `gangs` SET `gangRESPECT` = ROUND(`gangRESPECT` + (? - CAST(`gangRESPECT` AS SIGNED)) / ?) WHERE `gangID` = ?', [MCC_GANG_START_RESPECT, MCC_RESIDENT_GANG_FORGET, $g]);
        $db->exec('DELETE FROM `gangevents` WHERE `gevGANG` = ? AND `gevTIME` < ? LIMIT 1000', [$g, time() - 60 * 86400]);
        [$money, $gold] = resident_gang_vault_trim($g, MCC_RESIDENT_VAULT)['took'];
        if ($money > 0 || $gold > 0) {
            $db->exec('UPDATE `v4_resident_gangs` SET `kitty` = `kitty` + ? WHERE `gang` = ?', [$money, $g]);
            gang_log($g, gang_sum($money, $gold) . ' of what the city paid went into the kitty, and out again on rent, lawyers and a dinner.');
        }
        return true;
    }
    if (random_int(1, 4) === 1 && ($left = resident_turf_most($gang) - (int)$gang['turf']) > 0) {
        $n = min(random_int(2, 5), $left);
        $db->transaction(function () use ($db, $g, $city, $n): void {
            $db->exec('UPDATE `v4_resident_gangs` SET `turf` = `turf` + ? WHERE `gang` = ?', [$n, $g]);
            turf_add($city, $g, $n);
        });
        return true;
    }
    return (int)$gang['feud'] <= time() && resident_gang_feud($g, $id);
}

/** The influence this gang may gather this week: a big one more, unless players have a foothold in the city. One that has closed since is nobody's foothold. $gang: its row. */
function resident_turf_most(array $gang): int
{
    global $db;
    [$each, $top] = MCC_RESIDENT_TURF_BIG;
    $most = min($top, MCC_RESIDENT_TURF + $each * max(0, (int)($gang['members'] ?? 0) - 10));
    return $most > MCC_RESIDENT_TURF && $db->value('SELECT 1 FROM `v3_turf` AS `t` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `t`.`gang` LEFT JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `t`.`gang` WHERE `t`.`city` = ? AND `t`.`week` = ? AND `t`.`points` >= ? AND `x`.`gang` IS NULL LIMIT 1',
        [(int)$gang['city'], turf_week(), MCC_TURF_MIN_POINTS]) !== null ? MCC_RESIDENT_TURF : $most;
}

/**
 * Spend what is in the vault of a gang of theirs over what players have put in, and $spare. What the city pays residents is not for players to
 * share out, so it goes to the kitty, or nowhere: before a gang of theirs closes or changes hands nothing is spared. Call inside a transaction. Returns what the vault may hold, as
 * ['money', 'crystals'], and what was 'took' out of it.
 */
function resident_gang_vault_trim(int $gang, int $spare = 0): array
{
    global $db;
    $g = $db->row('SELECT `gangMONEY`, `gangCRYSTALS` FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
    // the money is in the black book for the weeks that are over, and in the week's deeds after that (house_deeds() counts the same way). Gold is only in the vault's own book
    $may = ['money' => $spare + (int)$db->value("SELECT COALESCE(SUM(`d`.`amount`), 0) FROM (SELECT `userid`, `amount` FROM `v4_gang_tally` WHERE `gang` = ? AND `stat` = 'vault' UNION ALL
            SELECT `userid`, `amount` FROM `v4_gang_deeds` WHERE `gang` = ? AND `stat` = 'vault' AND `week` > COALESCE((SELECT `rolled` FROM `v4_gang_house` WHERE `gang` = ?), '')) AS `d` INNER JOIN `users` AS `u` ON `u`.`userid` = `d`.`userid` AND `u`.`user_level` <> 0", [$gang, $gang, $gang], 0),
        'crystals' => (int)$db->value("SELECT COALESCE(SUM(`b`.`crystals`), 0) FROM `v4_gang_book` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`userid` AND `u`.`user_level` <> 0 WHERE `b`.`gang` = ? AND `b`.`kind` = 'in' AND `b`.`crystals` > 0", [$gang], 0)];
    $took = [max(0, (int)($g['gangMONEY'] ?? 0) - $may['money']), max(0, (int)($g['gangCRYSTALS'] ?? 0) - $may['crystals'])];
    return $may + ['took' => vault_take($gang, ...$took) ? $took : [0, 0]];
}

/** Whether a gang of theirs has had enough: next to no respect left (many people can bear more shame than a few), a fortnight's rent owing, or nothing but wars lost. Never with a war or a night over a precinct on. $x: its row, with its respect. */
function resident_gang_done(array $x): bool
{
    global $db;
    $gang = (int)$x['gang'];
    if ((int)$x['gangRESPECT'] >= intdiv(MCC_RESIDENT_GANG_LOW * MCC_GANG_START_ROOM, max(MCC_GANG_START_ROOM, (int)($x['members'] ?? 0))) && (int)($x['broke'] ?? 0) < MCC_RESIDENT_GANG_BROKE) {
        if ((int)$x['feud'] > time()) {                  // they look back when it is time for the next one
            return false;
        }
        $wars = $db->all("SELECT IF(`a` = ?, `state` = 'b', `state` = 'a') AS `lost` FROM `v4_wars` WHERE (`a` = ? OR `b` = ?) AND `state` <> 'on' ORDER BY `ended` DESC, `id` DESC LIMIT " . MCC_RESIDENT_GANG_LOST, [$gang, $gang, $gang]);
        if (array_sum(array_column($wars, 'lost')) < MCC_RESIDENT_GANG_LOST) {
            return false;
        }
    }
    return !gang_close_gangs($gang) && $db->value("SELECT 1 FROM `v4_sieges` WHERE `state` IN ('called', 'on') AND (`a` = ? OR `b` = ?) LIMIT 1", [$gang, $gang]) === null;
}

/**
 * The name of a gang of theirs has come down. An old one rests; any other is gone for good. $how: 'broken' in a war, 'fell' by itself, 'left' to somebody, or
 * 'merged'. It goes on the record here. Call it while the gang's row is still there.
 */
function resident_charter_rest(int $gang, string $how): void
{
    global $db;
    big_gang_gone($gang);                                // nobody pays it any more, and what it had planned is off (BigMoney.php)
    $x = $db->row('SELECT `x`.`charter`, `x`.`city`, `x`.`made`, `x`.`members`, `g`.`gangPRESIDENT` FROM `v4_resident_gangs` AS `x` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE `x`.`gang` = ?', [$gang]);
    if ($x === null) {
        return;
    }
    $says = ['broken' => 'were broken in a war', 'fell' => 'have given up', 'left' => 'were left to the players in them'][$how] ?? '';
    if ($says !== '') {
        $days = intdiv(time() - (int)$x['made'], 86400);
        power_note('gang', $how, resident_gang_says($gang) . " {$says}, after " . ($days === 1 ? 'a day' : number_format($days) . ' days'), ['weight' => (int)$x['members'] >= 20 ? 3 : 2, 'city' => (int)$x['city'], 'who' => (int)$x['gangPRESIDENT'], 'gang' => $gang, 'amount' => (int)$x['members']]);
        resident_is((int)$x['gangPRESIDENT']) && sway_give((int)$x['gangPRESIDENT'], -20);
    }
    if (resident_is((int)$x['gangPRESIDENT'])) {                          // whoever had it has had enough of gangs for a month
        resident_club_set((int)$x['gangPRESIDENT'], ['was' => $gang, 'paid' => 0, 'rest' => time() + MCC_CLUB_AFTER]);
    }
    $c = resident_words()['gangs'][(string)$x['charter']] ?? null;
    if ($c === null) {
        return;
    }
    $rest = $c[4] <= 1 && $c[5] <= 0 ? MCC_RESIDENT_GANG_REST_ANY : MCC_RESIDENT_GANG_REST;
    $db->run('INSERT INTO `v4_resident_charters` (`charter`, `rest`, `how`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `rest` = VALUES(`rest`), `how` = VALUES(`how`), `times` = `times` + 1', [$x['charter'], time() + $rest, $how]);
}

/**
 * The president is leaving. Another resident, whoever counts for most, takes the chair if two or more would be left; else the longest-serving
 * player has the gang (one who has been about lately, if there is one), under its name without the mark; else it closes. $fall: they have all had enough, and nobody takes the chair.
 * It takes its own locks: not inside a transaction that holds the gang.
 */
function resident_gang_fold(int $gang, bool $fall = false): void
{
    global $db;
    $people = gang_close_people($gang);
    $others = gang_close_gangs($gang);
    $db->transaction(function () use ($db, $gang, $people, $others, $fall): void {
        $rows = gang_lock('SELECT `userid`, `username`, `user_level`, `gang`, `level`, `daysingang`, `laston` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', $people ?: [0]);
        $gangs = gang_lock('SELECT * FROM `gangs` WHERE `gangID` IN (%s) ORDER BY `gangID` FOR UPDATE', 'gangID', [$gang, ...$others]);
        $g = $gangs[$gang] ?? null;
        if ($g === null) {
            return;
        }
        $in = array_filter($rows, fn (array $r): bool => (int)$r['gang'] === $gang && (int)$r['userid'] !== (int)$g['gangPRESIDENT']);
        $residents = array_filter($in, fn (array $r): bool => (int)$r['user_level'] === 0);
        $players = array_filter($in, fn (array $r): bool => (int)$r['user_level'] !== 0);
        if (count($residents) >= 2 && !$fall) {
            $clout = array_column($db->all('SELECT `userid`, `clout` FROM `v4_resident_sway` WHERE `userid` IN (' . implode(', ', array_map(fn (array $r): int => (int)$r['userid'], $residents)) . ')'), 'clout', 'userid');
            $weight = fn (array $r): int => resident_gang_weight((int)$r['userid'], (int)$r['level'], (int)($clout[$r['userid']] ?? 0));
            usort($residents, fn (array $a, array $b): int => $weight($b) <=> $weight($a));
            resident_gang_seat($gang, (int)$residents[0]['userid'], isset($players[(int)$g['gangVICEPRES']]) ? (int)$g['gangVICEPRES'] : (int)$residents[1]['userid']);        // a player who has been given that office keeps it
            power_note('gang', 'heir', resident_plain($residents[0]['username']) . ' has the chair of ' . gang_plain($g['gangNAME']) . ', which was empty', ['weight' => 2, 'city' => (int)$db->value('SELECT `city` FROM `v4_resident_gangs` WHERE `gang` = ?', [$gang], 0), 'who' => (int)$residents[0]['userid'], 'other' => (int)$g['gangPRESIDENT'], 'gang' => $gang]);
            gang_log($gang, gang_player_link((int)$residents[0]['userid'], $residents[0]['username']) . ' has the chair now.');
            return;
        }
        $x = $db->row('SELECT `city`, `week`, `turf` FROM `v4_resident_gangs` WHERE `gang` = ?', [$gang]) ?? ['city' => 0, 'week' => '', 'turf' => 0];
        $city = (int)$x['city'];
        // whoever is left has a gang of their own and not the residents' war: nobody wins it, and what they staked is back in the vault before it is trimmed
        foreach ($players ? $db->all('SELECT `warID` FROM `gangwars` WHERE `warDECLARER` = ? OR `warDECLARED` = ? ORDER BY `warID`', [$gang, $gang]) : [] as $w) {
            gang_war_finish((int)$w['warID'], 'off');
        }
        $may = resident_gang_vault_trim($gang);
        resident_charter_rest($gang, $players ? 'left' : 'fell');
        if (!$players) {
            gang_close($g, true);
            resident_news('gang', (int)$g['gangPRESIDENT'], 'has turned the key on ' . gang_plain($g['gangNAME']) . ($fall ? '. Nobody argued' : ''), $city, 3, 0, $gang);
            return;
        }
        // the players have what players made of it: not the residents' hold on the city, nor their standing, nor more chairs than a new gang has. Nobody has to get up, but the next one in needs a chair somebody has paid for
        $db->exec('UPDATE `v3_turf` SET `points` = GREATEST(0, `points` - ?) WHERE `city` = ? AND `gang` = ? AND `week` = ?', [(int)$x['turf'], $city, $gang, $x['week']]);
        $db->exec('DELETE FROM `v4_resident_gangs` WHERE `gang` = ?', [$gang]);
        unset($GLOBALS['mcc_pact_manners']);
        $about = time() - 7 * 86400;
        usort($players, fn (array $a, array $b): int => [(int)$b['laston'] > $about, (int)$b['daysingang'], (int)$a['userid']] <=> [(int)$a['laston'] > $about, (int)$a['daysingang'], (int)$b['userid']]);
        $heir = $players[0];
        // the residents' treaties go with them: what they had put up for one would be the heir's when it ended, and the players here have a right to no more than they put in
        $held = pact_fold($gang);
        vault_give($gang, max(0, min($held, $may['money'] - (int)$db->value('SELECT `gangMONEY` FROM `gangs` WHERE `gangID` = ?', [$gang], 0))));
        $name = resident_plain(gang_plain($g['gangNAME']));
        if (gang_name_wrong($name, $gang) !== '') {
            $name .= " {$gang}";
        }
        $db->exec('UPDATE `gangs` SET `gangNAME` = ?, `gangPRESIDENT` = ?, `gangVICEPRES` = ?, `gangRESPECT` = LEAST(`gangRESPECT`, ?), `gangCAPACITY` = ?, `gangDESC` = ? WHERE `gangID` = ?', [e($name), (int)$heir['userid'], (int)$heir['userid'], MCC_GANG_START_RESPECT, MCC_GANG_START_ROOM, nl2br(e('Started by residents of the city, and left to the people who stayed.')), $gang]);
        $chair = $rows[(int)$g['gangPRESIDENT']] ?? null;                  // still there, if they had all had enough
        if ($chair !== null && (int)$chair['gang'] === $gang) {
            $residents[] = $chair;
        }
        foreach ($residents as $r) {
            gang_remove(['gangVICEPRES' => (int)$heir['userid']] + $g, (int)$r['userid']);
        }
        gang_log($gang, 'The residents have moved on. ' . gang_player_link((int)$heir['userid'], $heir['username']) . ' has the chair, having been here the longest.');
        event_add((int)$heir['userid'], 'The residents who ran ' . e($name) . " have moved on, and left you the chair. <a href='yourgang.php'>Your gang</a>");
        wire_post('gang', (int)$heir['userid'], "was left the running of {$name}");
        resident_news('gang', (int)$g['gangPRESIDENT'], "has moved on, and left {$name} to {$heir['username']}", $city, 1, (int)$heir['userid'], $gang);
    });
}
