<?php
declare(strict_types=1);

/**
 * LMCodes: the book of masters. For whoever has reached level 100, and for their heirs after them: six crafts, ten ranks in
 * each, and no power at all. A rank is a line in a book, every second one is a title to wear on your profile, and at rank
 * MCC_MASTERY_DESK a craft gives one small convenience: something you could do anyway, done in one press.
 *
 * Points come from the counters in engine/Progress.php, from the day the book was opened, so nothing is kept but where the
 * counters stood that day. They cannot drift, and they cannot be paid twice. A seventh craft is one more line below.
 *
 * PACE, GUESSED, NOT SIMULATED: a player who does one thing most days makes 12 to 18 points a day in its craft. Rank 1 is about
 * a week, rank 5 a hundred days, rank 10 two years.
 */
const MCC_MASTERY_LEVEL = 100;             // the highest level ever reached is what counts, so an heir keeps the book
const MCC_MASTERY_RANKS = [1 => 100, 250, 500, 900, 1500, 2400, 3700, 5500, 8000, 11500];
const MCC_MASTERY_DESK = 2;                // the rank that brings the convenience
const MCC_MASTERY_CRIMES = 10;             // the most crimes in one press
/**
 * 'counts' is counter => points for one, or => -n for one point in every n. 'titles' come at ranks 2, 4, 6, 8 and 10; never
 * change a craft's key once live, and only ever add titles at the end.
 */
const MCC_CRAFTS = [
    'crime' => ['name' => 'Larceny', 'icon' => 'mask', 'counts' => ['crimes' => 1, 'heists' => 10], 'line' => 'The door was open. It was open when you had finished with it.', 'titles' => ['Light-Fingered', 'Nobody in Particular', 'Doctor of Doors', 'The Reason for the New Locks', 'Last Seen Leaving'],
        'desk' => ['The usual', 'Commits your favourite crime again and again, up to ten times, until the brave runs out or something goes wrong.']],
    'fight' => ['name' => 'Fisticuffs', 'icon' => 'fist', 'counts' => ['fights_won' => 3, 'bounties' => 10, 'bosses' => 10], 'line' => 'There is an art to it. Mostly it is standing up again.', 'titles' => ['Hard to Put Down', 'Heavy Weather', 'Friend of the Hospital', 'The Quiet One by the Door', 'Undisputed, by Agreement'],
        'desk' => ['The form book', 'The last people you fought, and who of them is on their feet and in your city now.']],
    'wheel' => ['name' => 'Driving', 'icon' => 'car', 'counts' => ['races_won' => 5, 'cars_stolen' => 4, 'chases' => 6], 'line' => 'The road is a suggestion with a kerb on it.', 'titles' => ['Late Braker', 'Borrower of Cars', 'Two Wheels Is Plenty', 'The Tail Lights', 'Never Officially There'],
        'desk' => ['The mechanic\'s account', 'Every car in the lock-up mended in one go, at the usual price for each.']],
    'trade' => ['name' => 'Trade', 'icon' => 'crate', 'counts' => ['runs' => 6, 'barrels' => -4, 'crafted' => 1], 'line' => 'Buy it where they are sick of it. Sell it where they have heard of it.', 'titles' => ['Honest Weights', 'Friend at the Docks', 'Knows a Man in Silk', 'The Price Is What I Say', 'Quoted in Three Ports'],
        'desk' => ['The morning sheet', 'The three best runs from where you are standing, worked out before you ask.']],
    'iron' => ['name' => 'The Iron', 'icon' => 'dumbbell', 'counts' => ['gym' => -20], 'line' => 'It weighs what it weighs. That is the whole of the philosophy.', 'titles' => ['First In', 'Bends the Bar', 'Has Own Hook', 'Furniture Mover', 'The Building Leans'],
        'desk' => ['A standing arrangement', 'All your energy at once, split evenly between strength, agility and guard.']],
    'ear' => ['name' => 'The Street', 'icon' => 'eye', 'counts' => ['encounters' => 1, 'phone_jobs' => 3, 'cases' => 5, 'relics' => 5, 'errands' => 2], 'line' => 'Everybody tells you things. It is something about the face.', 'titles' => ['Hears Things', 'Knows the Barman', 'Asked by Name', 'The Person to See', 'Was There When It Happened'],
        'desk' => ['One round of calls', 'Tells everybody on the phone whose job is done, and collects from all of them.']],
];

/** The page in the book: ['opened', 'begun' => counters that day, 'ranks' => [craft => signed for], 'title', 'crime'], or null if it was never opened. */
function mastery_book(int $userid): ?array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_masters` WHERE `userid` = ?', [$userid]);
    if ($r === null) {
        return null;
    }
    parse_str((string)$r['ranks'], $ranks);
    return ['opened' => (int)$r['opened'], 'begun' => json_decode((string)$r['begun'], true) ?: [], 'ranks' => array_map('intval', $ranks), 'title' => (string)$r['title'], 'crime' => (int)$r['crime']];
}

/** Open the book. From here on the counters count. Null when opened, or why not. */
function mastery_open(int $userid): ?string
{
    global $db;
    $now = progress_all($userid);
    $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$userid]);
    if (max($now['level'], $level) < MCC_MASTERY_LEVEL) {
        return 'The book is kept behind the bar, and it stays there until you have been level ' . MCC_MASTERY_LEVEL . '.';
    }
    $keep = [];
    foreach (MCC_CRAFTS as $c) {
        $keep += array_intersect_key($now, $c['counts']);
    }
    return $db->exec('INSERT IGNORE INTO `v4_masters` (`userid`, `opened`, `begun`) VALUES (?, ?, ?)', [$userid, time(), json_encode($keep)]) === 1 ? null : 'Your name is in it already.';
}

/** Points in each craft since the book was opened. $now is progress_all(). */
function mastery_points(array $book, array $now): array
{
    $out = [];
    foreach (MCC_CRAFTS as $key => $c) {
        $out[$key] = 0;
        foreach ($c['counts'] as $stat => $each) {
            $n = max(0, $now[$stat] - (int)($book['begun'][$stat] ?? $now[$stat]));
            $out[$key] += $each > 0 ? $n * $each : intdiv($n, -$each);
        }
    }
    return $out;
}

/** The rank a number of points comes to, 0 to 10. */
function mastery_rank(int $points): int
{
    return count(array_filter(MCC_MASTERY_RANKS, fn (int $need) => $points >= $need));
}

/** The titles of a craft open at a rank: [key => words]. */
function mastery_titles(string $craft, int $rank): array
{
    $out = [];
    foreach (MCC_CRAFTS[$craft]['titles'] as $i => $words) {
        if ($rank >= 2 * ($i + 1)) {
            $out["{$craft}.{$i}"] = $words;
        }
    }
    return $out;
}

/** The words of a title from its key, or ''. */
function mastery_title(string $key): string
{
    [$craft, $i] = explode('.', $key . '.');
    return MCC_CRAFTS[$craft]['titles'][(int)$i] ?? '';
}

/** Change something in the book with its row held. $work gets the book and the points, and returns [column => value], or a sentence saying why not. */
function mastery_do(int $userid, callable $work): ?string
{
    global $db;
    $why = 'You are not in the book.';
    $db->attempt(function () use ($db, $userid, $work, &$why): bool {
        $db->value('SELECT `userid` FROM `v4_masters` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $book = mastery_book($userid);
        if ($book === null) {
            return false;
        }
        $set = $work($book, mastery_points($book, progress_all($userid)));
        if (is_string($set)) {
            $why = $set;
            return false;
        }
        foreach ($set as $col => $v) {
            $db->exec("UPDATE `v4_masters` SET `{$col}` = ? WHERE `userid` = ?", [$v, $userid]);
        }
        $why = null;
        return true;
    });
    return $why;
}

/** Sign for a rank reached. Each is signed for once; the fifth and the tenth are news. */
function mastery_sign(int $userid, string $craft): ?string
{
    if (!isset(MCC_CRAFTS[$craft])) {
        return 'There is no such page.';
    }
    $to = 0;
    $why = mastery_do($userid, function (array $book, array $points) use ($craft, &$to): array|string {
        $to = ($book['ranks'][$craft] ?? 0) + 1;
        return mastery_rank($points[$craft]) < $to ? 'You have signed for everything you have done.' : ['ranks' => http_build_query([$craft => $to] + $book['ranks'])];
    });
    if ($why === null && $to % 5 === 0) {
        wire_post('level', $userid, "has signed the book of masters: {$to} in " . MCC_CRAFTS[$craft]['name']);
    }
    return $why;
}

/** Wear a title, or '' for none. */
function mastery_wear(int $userid, string $key): ?string
{
    return mastery_do($userid, function (array $book) use ($key): array|string {
        [$craft] = explode('.', $key);
        return $key === '' || (isset(MCC_CRAFTS[$craft]) && isset(mastery_titles($craft, $book['ranks'][$craft] ?? 0)[$key])) ? ['title' => $key] : 'That title is not yours to wear.';
    });
}

/** Whether a craft's convenience is this player's to use. */
function mastery_can(?array $book, string $craft): bool
{
    return ($book['ranks'][$craft] ?? 0) >= MCC_MASTERY_DESK;
}

// ---- the conveniences: each is something the player could do on its own page, through the same functions and at the same price -------

/** The usual: one crime, over and over. ['done', 'won', 'money', 'exp', 'end' => how it stopped, 'jail'], or why not. */
function mastery_crimes(int $userid, int $crime): array|string
{
    $sum = ['done' => 0, 'won' => 0, 'money' => 0, 'crystals' => 0, 'exp' => 0, 'end' => 'That was ten.', 'jail' => 0];
    for ($i = 0; $i < MCC_MASTERY_CRIMES; $i++) {
        $r = crime_commit($userid, $crime);
        if (!isset($r['money'])) {
            if ($i === 0) {
                return ['missing' => 'Choose a crime first.', 'broken' => 'That crime has not been set up correctly.', 'locked' => 'No crimes from a cell or a hospital bed.', 'snag' => 'You are still in the middle of a job that has gone wrong.', 'hours' => 'Wrong time of day for that one.', 'brave' => 'You do not have the brave for even one.'][$r['result']];
            }
            $sum['end'] = $r['result'] === 'brave' ? 'Then the brave ran out.' : 'Then you were in no position to go on.';
            break;
        }
        $sum['done']++;
        $sum['won'] += $r['result'] === 'win' ? 1 : 0;
        foreach (['money', 'crystals', 'exp', 'jail'] as $k) {
            $sum[$k] += $r[$k];
        }
        heat_forget($userid);
        if ($r['result'] === 'jail' || heat_facts($userid)['chase'] !== null) {
            $sum['end'] = $r['result'] === 'jail' ? 'The last one ended in a cell.' : 'Then there was a car behind you.';
            break;
        }
    }
    return $sum;
}

/** All the player's energy, in three even parts. [stat => gain], or why not. */
function mastery_train(int $userid): array|string
{
    global $db;
    $me = $db->row('SELECT `energy`, `hospital` FROM `users` WHERE `userid` = ?', [$userid]);
    if ((int)$me['hospital'] > 0 || (int)$me['energy'] < 3) {
        return (int)$me['hospital'] > 0 ? 'Not from a hospital bed.' : 'It takes at least three energy to split it three ways.';
    }
    $each = intdiv((int)$me['energy'], 3);
    $out = [];
    foreach (['strength' => $each + (int)$me['energy'] % 3, 'agility' => $each, 'guard' => $each] as $stat => $n) {
        $gain = gym_train($userid, $stat, $n);
        if ($gain === null) {
            break;                                           // another login has just spent it
        }
        $out[$stat] = $gain;
    }
    return $out ?: 'Somebody has just used your energy. It was you.';
}

/** Mend every car that needs it. ['cars', 'money'], or why not. */
function mastery_mend(int $userid): array|string
{
    $n = $paid = 0;
    $why = 'There is nothing in the lock-up that wants mending.';
    foreach (motors_cars($userid) as $id => $car) {
        if (motors_repair_cost($car) > 0) {
            $r = motors_repair($userid, (int)$id);
            is_array($r) ? [$n, $paid] = [$n + 1, $paid + $r['money']] : $why = $r;
        }
    }
    return $n > 0 ? ['cars' => $n, 'money' => $paid] : $why;
}

/** Collect from everybody on the phone whose job is done. ['jobs', 'money', 'exp'], or why not. */
function mastery_calls(int $userid): array|string
{
    global $db;
    $out = ['jobs' => 0, 'money' => 0, 'exp' => 0];
    foreach ($db->all("SELECT `id` FROM `v4_phone_jobs` WHERE `userid` = ? AND `state` = 'done' ORDER BY `id` LIMIT 20", [$userid]) as $j) {
        $r = phone_collect($userid, (int)$j['id']);
        if ($r['why'] === null) {
            $out = ['jobs' => $out['jobs'] + 1, 'money' => $out['money'] + $r['money'], 'exp' => $out['exp'] + $r['exp']];
        }
    }
    return $out['jobs'] > 0 ? $out : 'Nobody on the phone is waiting to hear from you.';
}

/** The last people the player fought: name, level, where they are and whether they can stand. One query. */
function mastery_form(int $userid): array
{
    global $db;
    return $db->all("SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`hospital`, `u`.`jail`, `u`.`location`, `f`.`at`, `c`.`cityname` FROM (SELECT IF(`attacker` = ?, `defender`, `attacker`) AS `who`, MAX(`started`) AS `at` FROM (SELECT `attacker`, `defender`, `started` FROM `v4_fights` WHERE `attacker` = ? ORDER BY `id` DESC LIMIT 60) AS `mine` GROUP BY `who`) AS `f`
                     INNER JOIN `users` AS `u` ON `u`.`userid` = `f`.`who` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` ORDER BY `f`.`at` DESC LIMIT 6", [$userid, $userid]);
}

/** What counts towards a craft, in words. */
function mastery_counts(string $craft): string
{
    $words = ['crimes' => 'a crime', 'heists' => 'a heist', 'fights_won' => 'a fight won', 'bounties' => 'a bounty', 'bosses' => 'a boss', 'races_won' => 'a race won', 'cars_stolen' => 'a car stolen', 'chases' => 'a chase you get away from', 'runs' => 'a trading run',
        'barrels' => 'barrels', 'crafted' => 'something made', 'gym' => 'gym sessions', 'encounters' => 'somebody met on the streets', 'phone_jobs' => 'a job off the phone', 'cases' => 'a case', 'relics' => 'a relic', 'errands' => 'an errand run'];
    $out = [];
    foreach (MCC_CRAFTS[$craft]['counts'] as $stat => $n) {
        $out[] = $n > 0 ? "{$words[$stat]} {$n}" : -$n . " {$words[$stat]} 1";
    }
    return 'Points: ' . implode(', ', $out) . '.';
}
