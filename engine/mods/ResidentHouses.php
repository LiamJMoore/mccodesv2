<?php
declare(strict_types=1);

/**
 * LMCodes: the great houses: families of residents with a name, a crest and a reputation. ResidentLives.php says who marries whom and who comes after them;
 * this is what that does to the balance of things. Nothing to do with Family.php, which is players' own, or with house.php, where people live.
 *
 * HOW ONE BEGINS. A resident with a chair or a company puts their name over a door. Others of the same last name are taken in, a few at a time, as brother,
 * cousin or grown son; husbands and wives come in by marrying; and a successor from outside is taken in as an heir. Everybody here is grown up.
 *
 * WHAT THEY ARE WORTH (`standing`) is counted from what is so: the chairs, companies and offices their people hold, their levels, and their name (`fame`),
 * which a feud won adds to, a feud lost takes from, and time wears down.
 *
 * WHAT THEY DO. Two houses joined by a wedding are kin: a gang led by one does not start on a gang led by the other. Two
 * houses in a feud are the other way about. A feud has a cause that is on record: two of theirs who could not leave each other alone, a marriage that
 * ended badly, a war between gangs they lead, an election, the same trade, or two names of one weight in one city (MCC_GREAT_WHY). It is fought by fights (house against house: great_fought()), and is over when one is far enough ahead, when nobody has
 * raised a hand for weeks, or when somebody marries. Residents fight residents: no feud, vote or grudge here is ever aimed at a player.
 *
 * WHAT IT IS FOR. Clout (ResidentSway.php) goes to whoever heads a house that is founded, wins a feud or joins with another, and what changes hands is on the
 * record (power_note). They vote for their own and for kin at City Hall (great_sides(), in ResidentHall.php), and in a gang's own votes, and would sooner join a gang one of theirs runs (great_backs(), in ResidentRise.php). Neither is money, and no player has either.
 *
 * WHAT IT COSTS. One house has its turn every two minutes, forty houses at most, everything read by key or out of the few hundred rows of one house or one name.
 */
const MCC_GREAT_MOST = 40;                 // houses at once: enough to know them by name...
const MCC_GREAT_EACH = 40;                 // ...and one for so many residents, in a small city
const MCC_GREAT_ROOM = [5, 16];            // people in one, living: the first, and one more for every MCC_GREAT_STEP of standing, up to the second
const MCC_GREAT_STEP = 12;
const MCC_GREAT_PAST = 6;                  // retired people who stay in the tree
const MCC_GREAT_TURN = [4800, 9600];       // seconds from one turn of a house to its next: forty of them must leave the step (every two minutes) some rounds to found another in
const MCC_GREAT_SEAT = ['hall' => 30, 'gang' => 15, 'firm' => 10];      // what an office, a chair and a company count
const MCC_GREAT_FAME = [-40, 120];
const MCC_GREAT_FEUDS = [8, 2];            // in the whole city, and for one house
const MCC_GREAT_LEAD = 8;                  // a feud is won by being so many fights ahead
const MCC_GREAT_COLD = 21 * 86400;         // or forgotten, when nobody has raised a hand for so long
const MCC_GREAT_KIN = 90 * 86400;          // how long a wedding joins two houses, if the two of them do not part first: the next one does it again
const MCC_GREAT_ALONE = 7 * 86400;         // a house of one, with nothing to its name, closes after this

const MCC_GREAT_ENOUGH = 60 * 86400;       // two who have had it out let it lie so long
const MCC_GREAT_SOUR = 12;                 // one turn in so many, a house with no feud looks for one over trade or its good name; the graver causes do not wait
const MCC_GREAT_EVEN = [15, 10];           // two houses of one city, each with so much standing, and no more than so much between them
const MCC_GREAT_VOTE = ['own' => 9, 'kin' => 4, 'feud' => 6];      // how much it weighs with a voter who else is standing: of their house, of kin, or of one they do not speak to. A party is worth 4, a gang 8
/** What a feud is about: as the news has it, and as their page does. */
const MCC_GREAT_WHY = [
    'blood' => ['over two who could not leave each other alone', 'It began with two who could not leave each other alone'],
    'parted' => ['over a marriage that ended badly', 'It began with a marriage that ended badly'],
    'war' => ['over a war between their gangs', 'It began with a war between their gangs'],
    'vote' => ['over an election', 'It began with an election, and which of them won it'],
    'trade' => ['over customers, being in the same trade', 'It began over customers: they are in the same trade'],
    'first' => ['over which of the two goes in first', 'It began at a door, over which of the two goes in first'],
];
/** What a house's name gets out of what its people do, by the kind of news it was (ResidentLives.php). */
const MCC_GREAT_DEEDS = ['hall' => 6, 'gang' => 3, 'firm' => 2, 'rose' => 2, 'want' => 1, 'fell' => -8];

/** Names of a house in a sentence. */
function great_name(string $last): string
{
    return "the House of {$last}";
}

/** How many houses there should be with this many residents. */
function great_want(int $here): int
{
    return min(MCC_GREAT_MOST, intdiv($here, MCC_GREAT_EACH));
}

function great_size(int $standing): int
{
    return min(MCC_GREAT_ROOM[1], MCC_GREAT_ROOM[0] + intdiv(max(0, $standing), MCC_GREAT_STEP));
}

function great_get(int $house): ?array
{
    global $db;
    return $house > 0 ? $db->row('SELECT * FROM `v4_great` WHERE `id` = ? AND `ended` = 0', [$house]) : null;
}

/** Whether it has room for $n more. */
function great_room(int $house, int $n = 1): bool
{
    global $db;
    $h = great_get($house);
    return $h !== null && (int)$db->value('SELECT COUNT(*) FROM `v4_lives` WHERE `house` = ? AND `gone` = 0', [$house], 0) + $n <= great_size((int)$h['standing']);
}

/** Better or worse for something: fame, inside its bounds. */
function great_fame(int $house, int $by): void
{
    global $db;
    $db->exec('UPDATE `v4_great` SET `fame` = LEAST(?, GREATEST(?, `fame` + ?)) WHERE `id` = ?', [MCC_GREAT_FAME[1], MCC_GREAT_FAME[0], $by, $house]);
}

/** One of its people has done something the city talks about. */
function great_deed(int $id, string $kind): void
{
    global $db;
    if (isset(MCC_GREAT_DEEDS[$kind])) {
        $db->exec('UPDATE `v4_great` AS `h` INNER JOIN `v4_lives` AS `l` ON `l`.`userid` = ? AND `l`.`house` = `h`.`id` SET `h`.`fame` = LEAST(?, GREATEST(?, `h`.`fame` + ?))', [$id, MCC_GREAT_FAME[1], MCC_GREAT_FAME[0], MCC_GREAT_DEEDS[$kind]]);
    }
}

/* ---- who belongs ---- */

/** Everybody in the tree, the living and those who have hung up their coat, the oldest hands first. */
function great_people(int $house): array
{
    global $db;
    return array_column($db->all('SELECT `l`.*, `u`.`username`, `u`.`gender`, `u`.`level`, `u`.`gang`, `u`.`location`, `r`.`rival`, `r`.`state`, `r`.`temper`, `r`.`trade`, `r`.`came` FROM `v4_lives` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `l`.`userid`
        WHERE `l`.`house` = ? ORDER BY `l`.`gone` = 0, `r`.`came`, `l`.`userid`', [$house]), null, 'userid');
}

/** What these people hold: [id => ['gang' => name, 'firm' => name, 'hall' => city]], only for those who hold something. Three queries. */
function great_seats(array $ids): array
{
    global $db;
    if (!$ids) {
        return [];
    }
    $in = implode(', ', array_fill(0, count($ids), '?'));
    $out = [];
    foreach ($db->all("SELECT `g`.`gangPRESIDENT` AS `id`, `g`.`gangNAME` AS `name`, `g`.`gangID` AS `of` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE `g`.`gangPRESIDENT` IN ({$in})", $ids) as $r) {
        $out[(int)$r['id']]['gang'] = [(int)$r['of'], resident_plain(gang_plain((string)$r['name']))];
    }
    foreach ($db->all("SELECT `owner` AS `id`, `name`, `id` AS `of` FROM `v4_firms` WHERE `state` <> 'closed' AND `owner` IN ({$in})", $ids) as $r) {
        $out[(int)$r['id']]['firm'] = [(int)$r['of'], resident_plain((string)$r['name'])];
    }
    foreach ($db->all("SELECT `t`.`userid` AS `id`, `t`.`city` AS `of`, `c`.`cityname` AS `name` FROM `v4_hall_terms` AS `t` INNER JOIN `cities` AS `c` ON `c`.`cityid` = `t`.`city` WHERE `t`.`week` = ? AND `t`.`ousted` = 0 AND `t`.`userid` IN ({$in})", [turf_week(), ...$ids]) as $r) {
        $out[(int)$r['id']]['hall'] = [(int)$r['of'], (string)$r['name']];
    }
    return $out;
}

/** What the house is worth, and what it is known for: [standing, known]. $living: rows of great_people(). */
function great_worth(array $living, array $seats, int $fame, bool $feud): array
{
    $n = ['hall' => 0, 'gang' => 0, 'firm' => 0];
    foreach ($seats as $s) {
        foreach (array_keys($s) as $k) {
            $n[$k] += MCC_GREAT_SEAT[$k];
        }
    }
    $all = max(0, array_sum($n) + $fame + array_sum(array_map(fn (array $p): int => intdiv((int)$p['level'], 10), $living)));
    arsort($n);
    $known = reset($n) > 0 ? (string)key($n) : ($feud ? 'feud' : ($fame >= 20 ? 'name' : ''));
    return [min(9999, $all), $feud && $fame >= 30 ? 'feud' : $known];
}

/** Into the house. $kin: 'sibling', 'cousin', 'grown', 'heir', 'wed' or 'kin', of $parent. */
function great_join(int $house, int $id, string $kin, int $parent): void
{
    global $db;
    life_of($id);
    $db->exec('UPDATE `v4_lives` SET `house` = ?, `kin` = ?, `parent` = ? WHERE `userid` = ?', [$house, $kin, $parent, $id]);
}

/** Out of it. Whoever came in under them stays, and is simply of the family. */
function great_leave(int $id): void
{
    global $db;
    $l = $db->row('SELECT `house`, `parent` FROM `v4_lives` WHERE `userid` = ?', [$id]);
    $house = (int)($l['house'] ?? 0);
    if ($house === 0) {
        return;
    }
    $db->exec("UPDATE `v4_lives` SET `kin` = 'kin', `parent` = ? WHERE `house` = ? AND `parent` = ?", [(int)$l['parent'], $house, $id]);      // up, never across: a tree must not grow into itself
    $db->exec("UPDATE `v4_lives` SET `house` = 0, `kin` = '', `parent` = 0 WHERE `userid` = ?", [$id]);
}

/** Somebody of a house has left the city: for good, and their picture stays on the wall; or for now, and they are out of it. $l: their row in v4_lives. */
function great_gone(array $l, bool $for_good): void
{
    global $db;
    [$house, $id] = [(int)$l['house'], (int)$l['userid']];
    if ($for_good) {
        $db->exec('UPDATE `v4_lives` SET `gone` = ? WHERE `userid` = ?', [time(), $id]);
    } elseif ($house > 0) {
        great_leave($id);
    }
    if ($house > 0) {
        $db->exec('UPDATE `v4_great` SET `due` = 0 WHERE `id` = ? AND `head` = ?', [$house, $id]);      // it wants a head, and soon
        $h = great_get($house);
        if ($h !== null && $db->value('SELECT 1 FROM `v4_lives` WHERE `house` = ? AND `gone` = 0 LIMIT 1', [$house]) === null) {
            great_end($h, 0);                                            // that was the last of them: not left for its turn, which does not come when there are no residents any more
        }
    }
}

/* ---- between houses ---- */

/** The tie between two houses, or null. */
function great_tie(int $a, int $b): ?array
{
    global $db;
    return $db->row('SELECT * FROM `v4_great_ties` WHERE `a` = ? AND `b` = ?', [min($a, $b), max($a, $b)]);
}

/** Make them kin, or start a feud. $x is of house $a, $y of house $b. */
function great_tie_set(int $a, int $b, string $kind, string $why, int $x, int $y): void
{
    global $db;
    if ($a > $b) {
        [$a, $b, $x, $y] = [$b, $a, $y, $x];
    }
    $now = time();
    $db->run('REPLACE INTO `v4_great_ties` (`a`, `b`, `kind`, `why`, `x`, `y`, `began`, `at`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$a, $b, $kind, $why, $x, $y, $now, $now]);
}

/** Feuds there is still room for: none, when there are enough in the city or either house has enough. */
function great_feud_room(int ...$houses): bool
{
    global $db;
    [$all, $each] = MCC_GREAT_FEUDS;
    if ((int)$db->value("SELECT COUNT(*) FROM `v4_great_ties` WHERE `kind` = 'feud'", [], 0) >= $all) {
        return false;
    }
    foreach ($houses as $h) {
        if ((int)$db->value("SELECT (SELECT COUNT(*) FROM `v4_great_ties` WHERE `a` = ? AND `kind` = 'feud') + (SELECT COUNT(*) FROM `v4_great_ties` WHERE `b` = ? AND `kind` = 'feud')", [$h, $h], 0) >= $each) {
            return false;
        }
    }
    return true;
}

/** Two houses fall out, over $x of the first and $y of the second. $why: a key of MCC_GREAT_WHY. Whether they did. */
function great_feud(array $a, array $b, string $why, int $x, int $y): bool
{
    global $db;
    if (!great_feud_room((int)$a['id'], (int)$b['id'])) {
        return false;
    }
    great_tie_set((int)$a['id'], (int)$b['id'], 'feud', $why, $x, $y);
    $names = array_column($db->all('SELECT `userid`, `username` FROM `users` WHERE `userid` IN (?, ?)', [$x, $y]), 'username', 'userid');
    [$nx, $ny] = [resident_plain((string)($names[$x] ?? 'somebody')), resident_plain((string)($names[$y] ?? 'somebody'))];
    $over = MCC_GREAT_WHY[$why][0];
    $theirs = in_array($why, ['trade', 'first', 'vote'], true);                  // a matter between houses, or between the two of them
    life_note($x, 'house', 'took ' . great_name($a['name']) . ' into a feud with ' . great_name($b['name']) . ', ' . ($theirs ? $over : "over {$ny}"), $y, (int)$a['id']);
    life_note($y, 'house', 'took ' . great_name($b['name']) . ' into a feud with ' . great_name($a['name']) . ', ' . ($theirs ? $over : "over {$nx}"), $x, (int)$b['id']);
    resident_news('house', (int)$a['head'], 'has let it be known that ' . great_name($a['name']) . ' is not speaking to ' . great_name($b['name']) . ", {$over}", (int)$a['city'], 3, (int)$b['head']);
    return true;
}

/** Whether there is nothing between two houses that keeps them from falling out: they are not kin, are not at it already, and have not had it out lately. */
function great_may_fall_out(int $a, int $b): bool
{
    $t = $a !== $b ? great_tie($a, $b) : ['kind' => 'own'];
    return $t === null || ($t['kind'] === 'past' && (int)$t['at'] < time() - MCC_GREAT_ENOUGH);
}

/** Two residents have fought, and these won and lost: it counts, if their houses have a feud on. Inside the fight's transaction. One short read for most fights. */
function great_fought(int $won, int $lost): void
{
    global $db;
    $t = $db->row("SELECT `t`.*, `x`.`house` AS `for` FROM `v4_lives` AS `x` INNER JOIN `v4_lives` AS `y` ON `y`.`userid` = ? AND `y`.`house` > 0 AND `y`.`house` <> `x`.`house` INNER JOIN `v4_great_ties` AS `t` ON `t`.`a` = LEAST(`x`.`house`, `y`.`house`) AND `t`.`b` = GREATEST(`x`.`house`, `y`.`house`) AND `t`.`kind` = 'feud'
        WHERE `x`.`userid` = ? AND `x`.`house` > 0", [$lost, $won]);
    if ($t === null) {
        return;
    }
    $a = (int)$t['a'] === (int)$t['for'];
    $db->exec('UPDATE `v4_great_ties` SET `won_a` = `won_a` + ?, `won_b` = `won_b` + ?, `at` = ? WHERE `a` = ? AND `b` = ?', [(int)$a, (int)!$a, time(), (int)$t['a'], (int)$t['b']]);
    great_fame((int)$t['for'], 1);
}

/** A feud of this house that is over: far enough ahead, or gone cold. Whether there was one. $h: its row. */
function great_settle(array $h, ?int $now = null): bool
{
    global $db;
    $now ??= time();
    $id = (int)$h['id'];
    foreach (great_ties($id) as $t) {
        $lead = $t['won'] - $t['lost'];
        if ($t['kind'] === 'kin') {
            if ($t['at'] < $now - MCC_GREAT_KIN) {
                $db->exec("DELETE FROM `v4_great_ties` WHERE `a` = ? AND `b` = ? AND `kind` = 'kin'", [min($id, $t['house']), max($id, $t['house'])]);
            }
            continue;
        }
        if (abs($lead) < MCC_GREAT_LEAD && $t['at'] >= $now - MCC_GREAT_COLD) {
            continue;
        }
        great_peace($id, $t['house']);
        if (abs($lead) >= MCC_GREAT_LEAD) {
            [$w, $l] = $lead > 0 ? [$h, $t] : [$t, $h];
            [$wid, $lid, $score] = [$lead > 0 ? $id : $t['house'], $lead > 0 ? $t['house'] : $id, [max($t['won'], $t['lost']), min($t['won'], $t['lost'])]];
            great_fame($wid, 15);
            great_fame($lid, -10);
            sway_give((int)$w['head'], 8);
            sway_give((int)$l['head'], -6);
            power_note('city', 'feud', ucfirst(great_name($w['name'])) . ' won its feud with ' . great_name($l['name']) . ", {$score[0]} fights to {$score[1]}", ['weight' => 2, 'city' => (int)$h['city'], 'who' => (int)$w['head'], 'other' => (int)$l['head']]);
            life_note((int)$w['head'], 'house', 'saw ' . great_name($w['name']) . ' win its feud with ' . great_name($l['name']) . ", {$score[0]} fights to {$score[1]}", (int)$l['head'], $wid);
            life_note((int)$l['head'], 'house', 'saw ' . great_name($l['name']) . ' lose its feud with ' . great_name($w['name']) . ", {$score[1]} fights to {$score[0]}", (int)$w['head'], $lid);
            resident_news('house', (int)$w['head'], 'has had an apology from ' . great_name($l['name']) . ', in writing. ' . ucfirst(great_name($w['name'])) . " won the feud by {$score[0]} fights to {$score[1]}", (int)$h['city'], 3, (int)$l['head']);
        }
        return true;
    }
    return false;
}

/** The feud between two houses is over: it is 'past', which keeps them from another for a while, and gone with it is whatever their people held against each other on its account. */
function great_peace(int $a, int $b): void
{
    global $db;
    $db->exec("UPDATE `v4_great_ties` SET `kind` = 'past', `at` = ? WHERE `a` = ? AND `b` = ?", [time(), min($a, $b), max($a, $b)]);
    $db->exec('UPDATE `v4_lives` AS `x` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `x`.`userid` INNER JOIN `v4_lives` AS `y` ON `y`.`userid` = `r`.`rival` AND `y`.`house` IN (?, ?) SET `r`.`rival` = 0 WHERE `x`.`house` IN (?, ?) AND `x`.`house` <> `y`.`house`', [$a, $b, $a, $b]);
}

/** Every tie of a house that is so today, from its side: rows with house, name, crest, head, kind, why, won, lost, mine, theirs, at, began. One query. */
function great_ties(int $house): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `t`.*, `h`.`id`, `h`.`name`, `h`.`crest`, `h`.`head`, `h`.`standing` FROM (SELECT * FROM `v4_great_ties` WHERE `a` = ? UNION ALL SELECT * FROM `v4_great_ties` WHERE `b` = ?) AS `t` INNER JOIN `v4_great` AS `h` ON `h`.`id` = IF(`t`.`a` = ?, `t`.`b`, `t`.`a`) WHERE `h`.`ended` = 0 AND `t`.`kind` <> \'past\' ORDER BY `t`.`kind`, `t`.`began`', [$house, $house, $house]) as $t) {
        $a = (int)$t['a'] === $house;
        $out[] = ['house' => (int)$t['id'], 'name' => (string)$t['name'], 'crest' => (string)$t['crest'], 'head' => (int)$t['head'], 'standing' => (int)$t['standing'], 'kind' => (string)$t['kind'], 'why' => (string)$t['why'], 'won' => (int)$t[$a ? 'won_a' : 'won_b'], 'lost' => (int)$t[$a ? 'won_b' : 'won_a'],
            'mine' => (int)$t[$a ? 'x' : 'y'], 'theirs' => (int)$t[$a ? 'y' : 'x'], 'at' => (int)$t['at'], 'began' => (int)$t['began']];
    }
    return $out;
}

/* ---- what a wedding does, and a parting ---- */

/** $a has married $b. Rows of life_two(), as they were. Returns [what the news adds, the house they are in now, or 0]. */
function great_wedding(array $a, array $b): array
{
    global $db;
    [$x, $y] = [great_get((int)$a['house']), great_get((int)$b['house'])];
    if ($x === null && $y === null) {
        return ['', 0];
    }
    if ($x === null || $y === null) {                                    // one of them has a family: there is a place at the table, if there is a chair
        [$h, $in, $new] = $x !== null ? [$x, $a, $b] : [$y, $b, $a];
        if (great_room((int)$h['id']) && !great_sore((int)$new['userid'], array_keys(great_people((int)$h['id'])))) {
            great_join((int)$h['id'], (int)$new['userid'], 'wed', (int)$in['userid']);
        }
        return ['', (int)$h['id']];
    }
    if ((int)$x['standing'] < (int)$y['standing']) {                     // $x is the greater of the two
        [$x, $y, $a, $b] = [$y, $x, $b, $a];
    }
    [$xi, $yi, $ai, $bi] = [(int)$x['id'], (int)$y['id'], (int)$a['userid'], (int)$b['userid']];
    $tie = great_tie($xi, $yi);
    $both = 'the houses of ' . $x['name'] . ' and ' . $y['name'];
    if ($tie !== null && $tie['kind'] === 'feud') {
        great_peace($xi, $yi);
    }
    [$first, $second] = [(int)$x['head'] === $ai, (int)$y['head'] === $bi];
    if ($first && $second && great_room($xi, (int)$db->value('SELECT COUNT(*) FROM `v4_lives` WHERE `house` = ? AND `gone` = 0', [$yi], 0))) {
        great_merge($x, $y, $ai);
        sway_give($ai, 10);
        power_note('city', 'house', "The houses of {$x['name']} and {$y['name']} are one, by marriage, under the name of {$x['name']}", ['weight' => 3, 'city' => (int)$x['city'], 'who' => $ai, 'other' => $bi]);
        return [", and {$both} are one, under the name of {$x['name']}", $xi];
    }
    great_tie_set($xi, $yi, 'kin', 'wed', $ai, $bi);
    // the lesser house loses one to the greater, unless that one is the head of it
    [$to, $goes, $stays] = $second ? [$yi, $ai, $bi] : [$xi, $bi, $ai];
    if (!($first && $second) && great_room($to)) {
        great_leave($goes);
        great_join($to, $goes, 'wed', $stays);
    }
    return $tie !== null && $tie['kind'] === 'feud' ? [", and that is the end of the feud between {$both}", $to] : [", and {$both} are family now", $to];
}

/** The lesser house, whole, into the greater: its head has married $spouse, who is head of $x. The one tree hangs in the other from there. */
function great_merge(array $x, array $y, int $spouse): void
{
    global $db;
    [$xi, $yi, $head] = [(int)$x['id'], (int)$y['id'], (int)$y['head']];
    $db->exec("UPDATE `v4_lives` SET `kin` = 'kin' WHERE `house` = ? AND `parent` = 0", [$yi]);
    foreach (great_ties($yi) as $t) {                                    // their quarrels and their cousins come with them, where there is not something already
        if ($t['house'] !== $xi && great_tie($xi, $t['house']) === null && ($t['kind'] === 'kin' || great_feud_room($xi))) {
            great_tie_set($xi, $t['house'], $t['kind'], $t['why'], $t['mine'], $t['theirs']);
            $low = $xi < $t['house'];                                    // as it stood, and since when
            $db->exec('UPDATE `v4_great_ties` SET `won_a` = ?, `won_b` = ?, `began` = ?, `at` = ? WHERE `a` = ? AND `b` = ?', [$t[$low ? 'won' : 'lost'], $t[$low ? 'lost' : 'won'], $t['began'], $t['at'], min($xi, $t['house']), max($xi, $t['house'])]);
        }
    }
    $db->exec('DELETE FROM `v4_great_ties` WHERE `a` = ?', [$yi]);
    $db->exec('DELETE FROM `v4_great_ties` WHERE `b` = ?', [$yi]);
    $db->exec('UPDATE `v4_life_lines` SET `house` = ? WHERE `house` = ?', [$xi, $yi]);
    $db->exec('UPDATE `v4_lives` SET `house` = ? WHERE `house` = ?', [$xi, $yi]);
    great_join($xi, $head, 'wed', $spouse);
    $db->exec('UPDATE `v4_great` SET `ended` = ?, `size` = 0 WHERE `id` = ?', [time(), $yi]);
    great_fame($xi, max(0, intdiv((int)$y['fame'], 2)) + 5);
}

/** They have parted. Whoever married in goes; and if it was between two houses, and ended badly, so do the good manners. Returns what the news adds. */
function great_parting(array $a, array $b, bool $sore): string
{
    global $db;
    $tie = $db->row("SELECT * FROM `v4_great_ties` WHERE `kind` = 'kin' AND ((`x` = ? AND `y` = ?) OR (`x` = ? AND `y` = ?)) LIMIT 1", [(int)$a['userid'], (int)$b['userid'], (int)$b['userid'], (int)$a['userid']]);
    foreach ([[$a, $b], [$b, $a]] as [$p, $o]) {
        if ($p['kin'] === 'wed' && (int)$p['parent'] === (int)$o['userid'] && (int)$p['house'] > 0 && $db->value('SELECT 1 FROM `v4_great` WHERE `id` = ? AND `head` = ?', [(int)$p['house'], (int)$p['userid']]) === null) {
            great_leave((int)$p['userid']);
        }
    }
    if ($tie === null) {
        return '';
    }
    $db->exec("DELETE FROM `v4_great_ties` WHERE `a` = ? AND `b` = ? AND `kind` = 'kin'", [(int)$tie['a'], (int)$tie['b']]);
    [$x, $y] = [great_get((int)$tie['a']), great_get((int)$tie['b'])];
    if ($x === null || $y === null) {
        return '';
    }
    foreach ([[(int)$tie['x'], $x], [(int)$tie['y'], $y]] as [$who, $h]) {          // whoever had moved across goes home, if there is a chair
        if ((int)$db->value('SELECT `house` FROM `v4_lives` WHERE `userid` = ?', [$who], 0) === 0 && great_room((int)$h['id'])) {
            great_join((int)$h['id'], $who, 'kin', (int)$h['head']);
        }
    }
    return $sore && great_feud($x, $y, 'parted', (int)$tie['x'], (int)$tie['y']) ? '. The houses of ' . $x['name'] . ' and ' . $y['name'] . ' are taking it personally' : '';
}

/* ---- a house's turn ---- */

/** Somebody with something to leave puts their name over a door. Returns the house, or 0. */
function great_found(int $id = 0): int
{
    global $db;
    $free = "FROM `v4_lives` AS `l` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `l`.`userid` AND `r`.`state` = 1 INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` WHERE `l`.`house` = 0 AND `l`.`gone` = 0 AND `l`.`last` <> '' AND NOT EXISTS (SELECT 1 FROM `v4_great` AS `h` WHERE `h`.`name` = `l`.`last` AND `h`.`ended` = 0)";
    $what = 'SELECT `l`.*, `u`.`username`, `u`.`level`, `u`.`location`, `r`.`home`';
    $u = $id > 0 ? $db->row("{$what} {$free} AND `l`.`userid` = ?", [$id])
        : $db->row($what . str_replace('FROM `v4_lives` AS `l`', ' FROM (SELECT `g`.`gangPRESIDENT` AS `id` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` UNION SELECT `owner` FROM `v4_firms` WHERE `npc` = 1 AND `owner` > 0) AS `has` INNER JOIN `v4_lives` AS `l` ON `l`.`userid` = `has`.`id`', $free) . " ORDER BY `u`.`level` DESC LIMIT 1")
        ?? $db->row("{$what} {$free} AND `l`.`spouse` > 0 AND `u`.`level` >= 45 LIMIT 1");             // or a couple with some years behind them
    if ($u === null) {
        return 0;
    }
    $pick = fn (array $of, string $for): string => (string)array_keys($of)[crc32("{$for} {$u['last']}") % count($of)];
    $inks = MCC_CREST_INK;
    $one = $pick(array_diff_key($inks, ['bone' => 1, 'brass' => 1]), 'ink');
    unset($inks[$one]);
    $crest = implode('.', [$pick(MCC_CREST_SHAPES, 'shape'), $pick(MCC_CREST_FIELDS, 'field'), $one, $pick($inks, 'second'), $pick(MCC_CREST_CHARGES, 'charge')]);
    $motto = crc32("motto {$u['last']}") % count(MCC_FAMILY_MOTTOES);
    return (int)$db->transaction(function () use ($db, $u, $crest, $motto): int {
        $now = time();
        $id = (int)$u['userid'];
        $house = (int)$db->insert('v4_great', ['name' => $u['last'], 'crest' => $crest, 'motto' => $motto, 'founder' => $id, 'head' => $id, 'city' => (int)$u['home'], 'standing' => intdiv((int)$u['level'], 10), 'size' => 1, 'made' => $now, 'due' => $now, 'worn' => $now]);
        great_join($house, $id, 'first', 0);
        $with = (int)$u['spouse'];
        if ($with > 0 && (int)life_of($with)['house'] === 0) {
            great_join($house, $with, 'wed', $id);
        }
        life_note($id, 'house', 'put a name over a door: ' . great_name($u['last']), 0, $house);
        resident_news('house', $id, 'has put a name over a door: ' . great_name($u['last']) . '. The motto is "' . MCC_FAMILY_MOTTOES[$motto] . '"', (int)$u['home'], 3);
        resident_book('houses');
        sway_give($id, 5);
        power_note('city', 'house', "{$u['username']} founded " . great_name($u['last']), ['weight' => 2, 'city' => (int)$u['home'], 'who' => $id]);
        return $house;
    });
}

/** The last of them has gone, or there is one left with nothing to their name. */
function great_end(array $h, int $last): void
{
    global $db;
    $id = (int)$h['id'];
    if ($last > 0) {
        life_note($last, 'house', 'closed up ' . great_name($h['name']) . ', being the last of it', 0, $id);
        resident_news('house', $last, 'has closed up ' . great_name($h['name']) . '. The silver went to a dealer and the name went with it', (int)$h['city'], 2);
    }
    $db->exec("UPDATE `v4_lives` SET `house` = 0, `kin` = '', `parent` = 0 WHERE `house` = ?", [$id]);
    $db->exec('DELETE FROM `v4_great_ties` WHERE `a` = ?', [$id]);
    $db->exec('DELETE FROM `v4_great_ties` WHERE `b` = ?', [$id]);
    $db->exec('UPDATE `v4_great` SET `ended` = ?, `size` = 0 WHERE `id` = ?', [time(), $id]);
}

/** The head has gone. Whom they had picked, if that one is of the house; else whoever holds most, and then the highest. Returns who. */
function great_succeed(array $h, array $living, array $seats, array $was): int
{
    global $db;
    $heir = (int)($was['heir'] ?? 0);
    if (!isset($living[$heir])) {
        uasort($living, fn (array $a, array $b): int => [count($seats[(int)$b['userid']] ?? []), (int)$b['level'], (int)$a['userid']] <=> [count($seats[(int)$a['userid']] ?? []), (int)$a['level'], (int)$b['userid']]);
        $heir = (int)array_key_first($living);
    }
    $db->exec('UPDATE `v4_great` SET `head` = ? WHERE `id` = ?', [$heir, (int)$h['id']]);
    $db->exec('UPDATE `v4_lives` SET `heir` = 0 WHERE `userid` = ?', [(int)$h['head']]);
    $before = resident_plain((string)($was['username'] ?? ''));
    life_note($heir, 'house', 'became the head of ' . great_name($h['name']) . ($before !== '' ? ", after {$before}" : ''), (int)$h['head'], (int)$h['id']);
    resident_news('house', $heir, 'is the head of ' . great_name($h['name']) . ' now' . ($before !== '' ? ", after {$before}" : ''), (int)$h['city'], 3, (int)$h['head']);
    return $heir;
}

/** What somebody of the same name would be to the family, as [kin, of whom], or null when the tree has no place for them. $people: great_people(). */
function great_place(array $people, int $founder, int $head, int $level): ?array
{
    $founder = isset($people[$founder]) ? $founder : $head;
    $n = array_count_values(array_map(fn (array $p): string => $p['kin'] . '/' . $p['parent'], $people));
    $root = $people[$founder] ?? null;
    if ($root !== null) {
        $gap = abs((int)$root['level'] - $level);
        foreach (['sibling' => 12, 'cousin' => 30] as $kin => $far) {
            if ($gap <= $far && ($n["{$kin}/{$founder}"] ?? 0) < 2) {
                return [$kin, $founder];
            }
        }
    }
    foreach ($people as $p) {                                            // or the grown son or daughter of somebody a good way above them, who was born to the name
        $id = (int)$p['userid'];
        if ((int)$p['level'] >= $level + 15 && in_array($p['kin'], ['first', 'sibling', 'cousin'], true) && ($n["grown/{$id}"] ?? 0) < 2) {
            return ['grown', $id];
        }
    }
    return null;
}

/** Whether this one has a feud with any of these people: they would be put out again (great_rift()). */
function great_sore(int $id, array $people): bool
{
    global $db;
    $all = $db->all("SELECT `b` AS `x` FROM `v4_resident_ties` WHERE `a` = ? AND `kind` = 'feud' UNION ALL SELECT `a` FROM `v4_resident_ties` WHERE `b` = ? AND `kind` = 'feud'", [$id, $id]);
    return array_intersect(array_map('intval', array_column($all, 'x')), $people) !== [];
}

/** Take in one more of the name, and whoever they are married to if there is a second chair. Whether somebody came. */
function great_take_in(array $h, array $people, int $room): bool
{
    global $db;
    $may = $db->all('SELECT `l`.`userid`, `l`.`spouse`, `u`.`username`, `u`.`level`, `u`.`gender` FROM `v4_lives` AS `l` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `l`.`userid` AND `r`.`state` = 1 INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` WHERE `l`.`last` = ? AND `l`.`house` = 0 AND `l`.`gone` = 0 ORDER BY `u`.`level` DESC, `l`.`userid` LIMIT 60', [$h['name']]);
    $in = array_keys($people);
    shuffle($may);
    foreach (array_slice($may, 0, 6) as $c) {
        $place = great_place($people, (int)$h['founder'], (int)$h['head'], (int)$c['level']);
        if ($place === null || great_sore((int)$c['userid'], $in)) {
            continue;
        }
        $db->transaction(function () use ($db, $h, $c, $place, $people, $in, $room): void {
            [$id, $house] = [(int)$c['userid'], (int)$h['id']];
            great_join($house, $id, ...$place);
            if ($room > 1 && (int)$c['spouse'] > 0 && (int)life_of((int)$c['spouse'])['house'] === 0 && !great_sore((int)$c['spouse'], $in)) {
                great_join($house, (int)$c['spouse'], 'wed', $id);
            }
            $of = resident_plain((string)$people[$place[1]]['username']);
            life_note($id, 'taken', 'was taken in by ' . great_name($h['name']) . ', as ' . great_kin_word($place[0], (string)$c['gender']) . " of {$of}", $place[1], $house);
        });
        return true;
    }
    return false;
}

/** What one is to another, in a word. Everybody in a tree is grown up, and it says so where that could be asked. */
function great_kin_word(string $kin, string $gender): string
{
    $she = $gender === 'Female';
    return match ($kin) {
        'first' => 'founder',
        'sibling' => $she ? 'sister' : 'brother',
        'cousin' => 'cousin',
        'grown' => $she ? 'grown daughter' : 'grown son',
        'heir' => 'chosen heir',
        'wed' => $she ? 'wife' : 'husband',
        default => 'relation',
    };
}

/** Something this house would fall out with another over, if there is anything: a feud between two of theirs, or a war between gangs they lead. $sour: or the same trade, or a name as good as theirs in the same city. */
function great_fall_out(array $h, bool $sour = false): bool
{
    global $db;
    $id = (int)$h['id'];
    if (!great_feud_room($id)) {
        return false;
    }
    foreach ([['a', 'b'], ['b', 'a']] as [$me, $you]) {
        $found = $db->all("SELECT 'blood' AS `why`, `l`.`userid` AS `x`, `y`.`userid` AS `y`, `y`.`house` FROM `v4_lives` AS `l` INNER JOIN `v4_resident_ties` AS `t` ON `t`.`{$me}` = `l`.`userid` AND `t`.`kind` = 'feud' INNER JOIN `v4_lives` AS `y` ON `y`.`userid` = `t`.`{$you}` AND `y`.`house` > 0 AND `y`.`house` <> `l`.`house` WHERE `l`.`house` = ? AND `l`.`gone` = 0 LIMIT 4", [$id]);
        $sides = $me === 'a' ? ['warDECLARER', 'warDECLARED'] : ['warDECLARED', 'warDECLARER'];
        $found = [...$found, ...$db->all("SELECT 'war' AS `why`, `l`.`userid` AS `x`, `y`.`userid` AS `y`, `y`.`house` FROM `gangwars` AS `w` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `w`.`{$sides[0]}` INNER JOIN `v4_lives` AS `l` ON `l`.`userid` = `g`.`gangPRESIDENT` AND `l`.`house` = ?
            INNER JOIN `gangs` AS `o` ON `o`.`gangID` = `w`.`{$sides[1]}` INNER JOIN `v4_lives` AS `y` ON `y`.`userid` = `o`.`gangPRESIDENT` AND `y`.`house` > 0 AND `y`.`house` <> `l`.`house` LIMIT 4", [$id])];
        if ($sour && $me === 'b') {
            $found = [...$found, ...$db->all("SELECT 'trade' AS `why`, `l`.`userid` AS `x`, `y`.`userid` AS `y`, `y`.`house` FROM `v4_lives` AS `l` INNER JOIN `v4_firms` AS `f` ON `f`.`owner` = `l`.`userid` AND `f`.`npc` = 1 AND `f`.`state` <> 'closed' INNER JOIN `v4_firms` AS `o` ON `o`.`kind` = `f`.`kind` AND `o`.`npc` = 1 AND `o`.`state` <> 'closed'
                INNER JOIN `v4_lives` AS `y` ON `y`.`userid` = `o`.`owner` AND `y`.`house` > 0 AND `y`.`house` <> `l`.`house` WHERE `l`.`house` = ? LIMIT 4", [$id]),
                ...((int)$h['standing'] >= MCC_GREAT_EVEN[0] ? $db->all("SELECT 'first' AS `why`, ? AS `x`, `head` AS `y`, `id` AS `house` FROM `v4_great` AS `h` WHERE `ended` = 0 AND `city` = ? AND `id` <> ? AND `standing` BETWEEN ? AND ? AND NOT EXISTS (SELECT 1 FROM `v4_great_ties` AS `t` WHERE `t`.`kind` = 'feud' AND (`t`.`a` = `h`.`id` OR `t`.`b` = `h`.`id`)) ORDER BY `standing` DESC LIMIT 4",
                    [(int)$h['head'], (int)$h['city'], $id, max(MCC_GREAT_EVEN[0], (int)$h['standing'] - MCC_GREAT_EVEN[1]), (int)$h['standing'] + MCC_GREAT_EVEN[1]]) : [])];
        }
        foreach ($found as $f) {
            $o = great_get((int)$f['house']);
            if ($o !== null && great_may_fall_out($id, (int)$o['id']) && great_feud($h, $o, (string)$f['why'], (int)$f['x'], (int)$f['y'])) {
                return true;
            }
        }
    }
    return false;
}

/** A grudge goes round the family: one of theirs is given somebody of the other house to dislike, near their own level, in place of whoever it was. Whether one was. */
function great_grudge(array $h, array $living): bool
{
    global $db;
    $feuds = [];
    foreach (great_ties((int)$h['id']) as $t) {
        if ($t['kind'] === 'feud') {
            $feuds[] = array_filter(great_people($t['house']), fn (array $p): bool => (int)$p['gone'] === 0);
        }
    }
    $foes = array_replace([], ...$feuds);                                // whoever is at one of the family's feuds is not called away to the other
    foreach ($feuds as $them) {
        $at = array_filter($living, fn (array $p): bool => isset($them[(int)$p['rival']]));
        if (count($at) >= 3) {
            continue;
        }
        foreach ($living as $p) {
            foreach (isset($foes[(int)$p['rival']]) ? [] : $them as $o) {
                if (abs((int)$p['level'] - (int)$o['level']) <= max(4, (int)$p['level'] * 0.3)) {
                    [$x, $y] = [(int)$p['userid'], (int)$o['userid']];
                    $db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ?', [$y, $x]);
                    return true;
                }
            }
        }
    }
    return false;
}

/** Two of one house with a feud of their own cannot both stay: whoever is lower goes. The head does not. */
function great_rift(array $h, array $living): bool
{
    global $db;
    $t = $db->row("SELECT `t`.`a`, `t`.`b` FROM `v4_lives` AS `l` INNER JOIN `v4_resident_ties` AS `t` ON `t`.`a` = `l`.`userid` AND `t`.`kind` = 'feud' INNER JOIN `v4_lives` AS `y` ON `y`.`userid` = `t`.`b` AND `y`.`house` = `l`.`house` WHERE `l`.`house` = ? LIMIT 1", [(int)$h['id']]);
    [$a, $b] = [$living[(int)($t['a'] ?? 0)] ?? null, $living[(int)($t['b'] ?? 0)] ?? null];
    if ($a === null || $b === null) {
        return false;
    }
    [$stays, $goes] = (int)$b['userid'] === (int)$h['head'] || ((int)$a['userid'] !== (int)$h['head'] && (int)$b['level'] > (int)$a['level']) ? [$b, $a] : [$a, $b];
    if ((int)$goes['spouse'] === (int)$stays['userid']) {
        return false;                                                    // that is for the two of them (life_evening())
    }
    $id = (int)$goes['userid'];
    life_note($id, 'house', 'was put out of ' . great_name($h['name']) . ', over ' . resident_plain((string)$stays['username']), (int)$stays['userid'], (int)$h['id']);
    great_leave($id);
    resident_news('house', (int)$h['head'], "has put {$goes['username']} out of " . great_name($h['name']) . '. The portrait has been turned to the wall', (int)$h['city'], 2, $id);
    return true;
}

/** One house, seen to: counted, given a head if it wants one, and then one thing done. Returns which, or 0 when none was due. */
function great_turn(int $house = 0): int
{
    global $db;
    $now = time();
    $h = $house > 0 ? great_get($house) : $db->row('SELECT * FROM `v4_great` WHERE `ended` = 0 AND `due` <= ? ORDER BY `due` LIMIT 1', [$now]);
    if ($h === null) {
        return 0;
    }
    $id = (int)$h['id'];
    $db->exec('UPDATE `v4_great` SET `due` = ? WHERE `id` = ?', [$now + random_int(...MCC_GREAT_TURN), $id]);
    $people = great_people($id);
    $living = array_filter($people, fn (array $p): bool => (int)$p['gone'] === 0 && (int)$p['state'] === 1);
    $seats = great_seats(array_keys($living));
    if (!$living || (count($living) === 1 && !$seats && (int)$h['made'] < $now - MCC_GREAT_ALONE)) {
        $db->transaction(fn () => great_end($h, (int)(array_key_first($living) ?? 0)));
        return $id;
    }
    if (!isset($living[(int)$h['head']])) {
        $h['head'] = $db->transaction(fn (): int => great_succeed($h, $living, $seats, $people[(int)$h['head']]
            ?? $db->row('SELECT `l`.*, `u`.`username` FROM `v4_lives` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` WHERE `l`.`userid` = ?', [(int)$h['head']]) ?? []));
    }
    if ((int)$h['worn'] <= $now - 86400) {                               // once a day a name wears, good or bad
        $h['fame'] = intdiv((int)$h['fame'] * 19, 20);
        $db->exec('UPDATE `v4_great` SET `fame` = ?, `worn` = ? WHERE `id` = ?', [$h['fame'], $now, $id]);
    }
    $feud = $db->value("SELECT 1 FROM `v4_great_ties` WHERE `kind` = 'feud' AND (`a` = ? OR `b` = ?) LIMIT 1", [$id, $id]) !== null;
    [$standing, $known] = great_worth($living, $seats, (int)$h['fame'], $feud);
    $db->exec('UPDATE `v4_great` SET `standing` = ?, `known` = ? WHERE `id` = ?', [$standing, $known, $id]);
    $past = array_filter($people, fn (array $p): bool => (int)$p['gone'] > 0 && (int)$p['userid'] !== (int)$h['founder']);
    if (count($past) > MCC_GREAT_PAST) {                                 // the wall is full: the oldest picture comes down
        uasort($past, fn (array $a, array $b): int => (int)$a['gone'] <=> (int)$b['gone']);
        great_leave((int)array_key_first($past));
    }
    $room = great_size($standing) - count($living);
    $db->transaction(fn (): bool => great_settle($h, $now) || great_rift($h, $living)) || $db->transaction(fn (): bool => great_fall_out(['standing' => $standing] + $h, !$feud && random_int(1, MCC_GREAT_SOUR) === 1)) || ($room > 0 && great_take_in($h, $people, $room)) || ($feud && great_grudge($h, $living));
    $db->exec('UPDATE `v4_great` SET `size` = (SELECT COUNT(*) FROM `v4_lives` WHERE `house` = ? AND `gone` = 0) WHERE `id` = ?', [$id, $id]);
    return $id;
}

/** Every two minutes: the house whose turn it is, or a new one, if there are too few. */
function great_round(): void
{
    global $db;
    if (great_turn() > 0) {
        return;
    }
    $have = (int)$db->value('SELECT COUNT(*) FROM `v4_great` WHERE `ended` = 0', [], 0);
    if ($have < MCC_GREAT_MOST && $have < great_want((int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1', [], 0))) {
        great_found();
    }
}

/** A turn spent on the family's quarrel: a fight with the one of the other house they cannot stand, or the train to where that one is. True when it was. */
function great_grievance(array $r, array $u): bool
{
    global $db;
    if ((int)$r['rival'] === 0 || (int)$u['hp'] < (int)$u['maxhp'] * 0.6 || (int)$u['energy'] < (int)$u['maxenergy'] * MCC_FIGHT_ENERGY) {
        return false;
    }
    $id = (int)$u['userid'];
    $them = $db->row("SELECT `v`.`userid`, `v`.`location`, `v`.`hospital`, `v`.`jail`, `v`.`hp`, `v`.`maxhp`, `v`.`gang` FROM `v4_lives` AS `x` INNER JOIN `v4_lives` AS `y` ON `y`.`userid` = ? INNER JOIN `v4_great_ties` AS `t` ON `t`.`a` = LEAST(`x`.`house`, `y`.`house`) AND `t`.`b` = GREATEST(`x`.`house`, `y`.`house`) AND `t`.`kind` = 'feud'
        INNER JOIN `users` AS `v` ON `v`.`userid` = `y`.`userid` AND `v`.`user_level` = 0 WHERE `x`.`userid` = ?", [(int)$r['rival'], $id]);
    if ($them === null || (int)$them['hospital'] > 0 || (int)$them['jail'] > 0 || (int)$them['hp'] * 2 < (int)$them['maxhp'] || (int)$them['location'] <= 0 || ((int)$u['gang'] > 0 && $u['gang'] === $them['gang'])) {
        return false;
    }
    return (int)$them['location'] === (int)$u['location'] ? resident_fight($id, (int)$them['userid'], 'leave') !== '' : travel_start($id, (int)$them['location']) === null;
}

/* ---- backing their own ---- */

/** Gangs of residents led by a house this gang's president has something to do with: [gang => 'own', 'kin' or 'feud']. One query. */
function great_gangs(int $gang): array
{
    global $db;
    return array_column($db->all("SELECT `o`.`gangID`, IF(`y`.`house` = `x`.`house`, 'own', `t`.`kind`) AS `how` FROM `gangs` AS `g` INNER JOIN `v4_lives` AS `x` ON `x`.`userid` = `g`.`gangPRESIDENT` AND `x`.`house` > 0 INNER JOIN `v4_resident_gangs` AS `r` ON `r`.`gang` <> `g`.`gangID` INNER JOIN `gangs` AS `o` ON `o`.`gangID` = `r`.`gang`
        INNER JOIN `v4_lives` AS `y` ON `y`.`userid` = `o`.`gangPRESIDENT` AND `y`.`house` > 0 LEFT JOIN `v4_great_ties` AS `t` ON `t`.`a` = LEAST(`x`.`house`, `y`.`house`) AND `t`.`b` = GREATEST(`x`.`house`, `y`.`house`) AND `t`.`kind` <> 'past' WHERE `g`.`gangID` = ? AND (`y`.`house` = `x`.`house` OR `t`.`kind` IS NOT NULL)", [$gang]), 'how', 'gangID');
}

/**
 * What a resident's house makes of these people (who are standing for something): [userid => 3 for one of their own, 2 for a house of kin, -2 for one they have a
 * feud with]. Whoever is not in it leaves them cold, and so does everybody when they have no house. One query.
 */
function great_backs(int $id, array $people): array
{
    global $db;
    $people = array_values(array_unique(array_map('intval', $people)));
    if (!$people) {
        return [];
    }
    $out = [];
    foreach ($db->all("SELECT `y`.`userid`, `y`.`house` = `x`.`house` AS `own`, `t`.`kind` FROM `v4_lives` AS `x` INNER JOIN `v4_lives` AS `y` ON `y`.`userid` IN (" . implode(', ', array_fill(0, count($people), '?')) . ") AND `y`.`house` > 0
        LEFT JOIN `v4_great_ties` AS `t` ON `t`.`a` = LEAST(`x`.`house`, `y`.`house`) AND `t`.`b` = GREATEST(`x`.`house`, `y`.`house`) WHERE `x`.`userid` = ? AND `x`.`house` > 0", [...$people, $id]) as $r) {
        $by = (int)$r['own'] === 1 ? 3 : ['kin' => 2, 'feud' => -2][$r['kind'] ?? ''] ?? 0;
        if ($by !== 0) {
            $out[(int)$r['userid']] = $by;
        }
    }
    return $out;
}

/**
 * The same for a whole city at once, for whoever counts its votes: [userid => SQL, over `l`, a voter's row in v4_lives], for those of these people who are of a house. A small whole number:
 * more than a party is worth for one of their own, as much for kin, and less than nothing for a house they have a feud with. Two queries.
 */
function great_sides(array $people): array
{
    global $db;
    $people = array_values(array_unique(array_map('intval', $people)));
    $of = $people ? array_map('intval', array_column($db->all('SELECT `userid`, `house` FROM `v4_lives` WHERE `house` > 0 AND `gone` = 0 AND `userid` IN (' . implode(', ', $people) . ')'), 'house', 'userid')) : [];
    if (!$of) {
        return [];
    }
    $in = implode(', ', array_unique($of));
    $ties = $db->all("SELECT `a`, `b`, `kind` FROM `v4_great_ties` WHERE `kind` IN ('kin', 'feud') AND (`a` IN ({$in}) OR `b` IN ({$in}))");
    $out = [];
    foreach ($of as $id => $house) {
        $with = ['kin' => [], 'feud' => []];
        foreach ($ties as $t) {
            if ((int)$t['a'] === $house || (int)$t['b'] === $house) {
                $with[$t['kind']][] = (int)$t['a'] === $house ? (int)$t['b'] : (int)$t['a'];
            }
        }
        $sql = MCC_GREAT_VOTE['own'] . " * COALESCE(`l`.`house` = {$house}, 0)";
        foreach (array_filter($with) as $kind => $houses) {
            $sql .= ($kind === 'kin' ? ' + ' : ' - ') . MCC_GREAT_VOTE[$kind] . ' * COALESCE(`l`.`house` IN (' . implode(', ', $houses) . '), 0)';
        }
        $out[$id] = $sql;
    }
    return $out;
}

resident_does('grievance', 1, fn (array $r, array $u): bool => great_grievance($r, $u), 'Out on family business');
resident_house_step('houses', 120, function (array &$m): void {
    great_round();
});
