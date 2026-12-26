<?php
declare(strict_types=1);

/**
 * LMCodes: The Hand is kind. Three powers (God.php has the frame): a run of luck, money, and a talent. The words are in engine/god/gifts.php.
 *
 *   bless    about five days in which small things go right. Which, is decided each time by what they lack that day (gifts_lacks()), and each is a real one: money out of the vault, a quarrel that is over,
 *            a bed they leave early, a step nearer to a dream, a warmer evening at home. No more than MCC_GIFTS_BLESS_NEWS of it is news
 *   rich     money out of the vault into what they have put by. Then it does what money does: they think about a company, somebody asks, somebody wins some of it. Temper says who gets a part, and trade says how
 *            they try to make more of it. None of that ever takes them under what they had before
 *   talent   one of four. It stays when the story is over, until they leave the city or are given another
 *
 * MONEY. Out of the vault with god_give(), back into it with god_take(), and between two residents with gifts_move(). A trader puts by what was in their own pocket. Nothing is made here.
 *
 * WHAT A TALENT IS WORTH. It is used in their turns (resident_lead(), one read by key) and by the story while there is one, so many times a day and not once more, whoever asks. A learner gets the experience of
 * a turn's work for each: about twice as fast as the rest. A silver tongue gets clout up to MCC_GIFTS_TONGUE, which is as much as makes a difference to anybody (MCC_KING_EAR). A fighter grows to the top of the
 * 'hard' grade that one in eight has anyway (ResidentGear.php), never past it, and nobody under the level grades begin at can be one: players meet nobody they could not have met before.
 *
 * WHO PAYS. No player. Somebody a player lodges or employs is not made rich: they would have a company of their own by the end of the week, and the player an empty stool. So nobody
 * like that is given a part of it either (gifts_near()), and whoever is taken on by a player in the middle of it stops looking for one (gifts_waits()). A resident who is to lose money by any of this
 * (at cards, or in a deal) is first asked about with god_counted_on(), and so is whoever is to have an enemy by it (god_may_quarrel()).
 */
const MCC_GIFTS_BLESS = [5, 7];            // days, and so many things that go right at most
const MCC_GIFTS_BLESS_PAUSE = [10 * 3600, 19 * 3600];
const MCC_GIFTS_BLESS_NEWS = 2;            // times the city hears of it
const MCC_GIFTS_PURSE = [25, 60];          // percent of an ordinary day at their level (ordinary_day())
const MCC_GIFTS_PURSE_LEAST = 500;
const MCC_GIFTS_PURSE_PART = 10;           // ...and no more than one part in so many of what may still leave the vault today
const MCC_GIFTS_LESSON = 12;               // percent of what the next level takes
const MCC_GIFTS_WORD = 6;                  // clout
const MCC_GIFTS_DREAM = 25;                // percent of it that turns out not to be needed
const MCC_GIFTS_BED = 20;                  // minutes in bed that are worth being let off
const MCC_GIFTS_RICH = [7, 7];             // days it goes on, and days before the same one again
const MCC_GIFTS_RICH_LEAST = 10000;
const MCC_GIFTS_RICH_PAUSE = [12 * 3600, 22 * 3600];
const MCC_GIFTS_PART = ['kind' => 12, 'hot' => 15, 'sly' => 10, 'nervy' => 8, 'proud' => 3, 'table' => 5, 'work' => 3, 'desk' => 2, 'kin' => 5];      // percent of the sum that goes on each
const MCC_GIFTS_ROUND = 8;                 // clout for a proud one who buys everybody a drink...
const MCC_GIFTS_SEAT = 4;                  // ...and for one with a head for figures who pays to sit on something
const MCC_GIFTS_INTEREST = 110;            // percent of what a sly one lent that they want back
const MCC_GIFTS_LUCKY = 45;                // in a hundred games of cards
const MCC_GIFTS_TABLE = 10;                // percent of what the other one has put by that they put on the table at most
const MCC_GIFTS_TRADES = ['cards' => 'table', 'boxer' => 'table', 'books' => 'desk', 'broker' => 'desk', 'pawn' => 'desk', 'fence' => 'desk', 'press' => 'desk', 'organ' => 'desk'];        // any other is 'work'
const MCC_GIFTS_TALENT = [6, 14];          // days the story goes on, and days before they can be given another
const MCC_GIFTS_TALENT_PAUSE = [13 * 3600, 21 * 3600];
/** talent => [what they are called, what it does, times a day]. */
const MCC_GIFTS_TALENTS = [
    'learner' => ['A quick learner', 'learns from every turn what others learn from two', 4],
    'tongue' => ['A silver tongue', 'a little clout every day, up to what anybody will listen to', 2],
    'fighter' => ['A fighter', 'grows as strong as the hardest residents of their level, and no stronger', 1],
    'trader' => ['A trader', 'puts by some of what others let go on living', 3],
];
const MCC_GIFTS_TONGUE = 80;
const MCC_GIFTS_MUSCLE = 4;                // percent of the most a fighter can have, a day
const MCC_GIFTS_STALL = 6;                 // a trader puts by one part in so many of a full pocket at a time, and never the last half of it
const MCC_GIFTS_DEAL = [4, 30];            // percent of what somebody has put by that a trader has off them, and of an ordinary day at most
const MCC_GIFTS_SAW = 2;                   // things the story notices in one look
const MCC_GIFTS_WAYS = ['spouse' => 'whom they are married to', 'sweet' => 'whom they are walking out with', 'heir' => 'who is to come after them', 'rival' => 'whom they cannot stand', 'gang' => 'of the same gang', 'work' => 'who works at the same place', 'house' => 'of the same family', 'city' => 'who lives in the same city'];
const MCC_GIFTS_NEAR = '`u`.`userid`, `u`.`username`, `u`.`level`, `u`.`gang`, `r`.`rival`, COALESCE(`m`.`saved`, 0) AS `saved`';

/* ---- one of them, and those around them ---- */

/** All a story here asks about somebody, in one query by key. Names are plain text. */
function gifts_life(int $id): array
{
    global $db;
    $x = $db->row("SELECT `u`.`userid` AS `id`, `u`.`username`, `u`.`level`, `u`.`exp`, `u`.`gang`, `u`.`location`, `u`.`hospital`, `u`.`jail`, `u`.`maxwill`, `r`.`home`, `r`.`trade`, `r`.`temper`, `r`.`ambition`, `r`.`goal`, `r`.`got`, `r`.`rival`, `r`.`wins`,
        `v`.`username` AS `rival_name`, `t`.`kind` AS `tie`, COALESCE(`l`.`sweet`, 0) AS `sweet`, COALESCE(`l`.`spouse`, 0) AS `spouse`, COALESCE(`l`.`warmth`, 0) AS `warmth`, COALESCE(`l`.`heir`, 0) AS `heir`, COALESCE(`l`.`house`, 0) AS `house`, `w`.`username` AS `with_name`,
        COALESCE(`m`.`saved`, 0) AS `saved`, COALESCE(`m`.`next`, 0) AS `next`, COALESCE(`s`.`clout`, 0) AS `clout`, `k`.`strength` + `k`.`agility` + `k`.`guard` AS `power`, `g`.`gangNAME`, COALESCE(`g`.`gangPRESIDENT`, 0) AS `boss`,
        COALESCE((SELECT MAX(`f`.`id`) FROM `v4_firms` AS `f` WHERE `f`.`owner` = `u`.`userid` AND `f`.`state` <> 'closed'), 0) AS `firm`
        FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` LEFT JOIN `users` AS `v` ON `v`.`userid` = `r`.`rival` LEFT JOIN `v4_resident_ties` AS `t` ON `t`.`a` = LEAST(`r`.`userid`, `r`.`rival`) AND `t`.`b` = GREATEST(`r`.`userid`, `r`.`rival`)
        LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `u`.`userid` LEFT JOIN `users` AS `w` ON `w`.`userid` = IF(`l`.`spouse` > 0, `l`.`spouse`, `l`.`sweet`) LEFT JOIN `v4_resident_means` AS `m` ON `m`.`userid` = `u`.`userid`
        LEFT JOIN `v4_resident_sway` AS `s` ON `s`.`userid` = `u`.`userid` LEFT JOIN `userstats` AS `k` ON `k`.`userid` = `u`.`userid` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` WHERE `u`.`userid` = ? AND `u`.`user_level` = 0", [$id]);
    if ($x === null) {
        return [];
    }
    foreach (['id', 'level', 'gang', 'location', 'hospital', 'jail', 'maxwill', 'home', 'goal', 'got', 'rival', 'wins', 'sweet', 'spouse', 'warmth', 'heir', 'house', 'saved', 'next', 'clout', 'boss', 'firm'] as $k) {
        $x[$k] = (int)$x[$k];
    }
    $x['exp'] = (float)$x['exp'];
    $x['power'] = (int)round((float)$x['power']);
    $x['name'] = resident_plain((string)$x['username']);
    $x['chair'] = $x['gang'] > 0 && $x['boss'] === $id ? 1 : 0;
    $x['gang_name'] = $x['gangNAME'] === null ? '' : resident_plain(gang_plain((string)$x['gangNAME']));
    $x['b'] = resident_plain((string)$x['rival_name']);
    $x['with'] = resident_plain((string)$x['with_name']);
    return $x;
}

/** The part of it that a story keeps, to see what has changed. */
function gifts_marks(array $x): array
{
    return array_intersect_key($x, array_flip(['level', 'saved', 'clout', 'wins', 'rival', 'spouse', 'firm', 'gang', 'chair', 'maxwill', 'ambition', 'power'])) + ['ill' => $x['hospital'] > 0 ? 1 : 0, 'cell' => $x['jail'] > 0 ? 1 : 0];
}

/** Somebody near them whom no player lodges or employs, in the first of these $ways (keys of MCC_GIFTS_WAYS) in which there is anybody: ['userid', 'username', 'name', 'level', 'rival', 'gang', 'saved', 'way'], a resident who is here, or null. One query by key for each way that is tried. */
function gifts_near(array $x, array $ways): ?array
{
    global $db;
    $cols = 'SELECT ' . MCC_GIFTS_NEAR . ' FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` LEFT JOIN `v4_resident_means` AS `m` ON `m`.`userid` = `u`.`userid`';
    $here = '`r`.`state` = 1 AND `u`.`user_level` = 0 AND `u`.`userid` <> ? AND ' . MCC_STRING_FREE;
    foreach ($ways as $way) {
        if ($way !== 'work' && $way !== 'city' && $x[$way] < 1) {
            continue;
        }
        $all = match ($way) {
            'gang' => $db->all("{$cols} WHERE `u`.`gang` = ? AND {$here} LIMIT 12", [$x['gang'], $x['id']]),
            'work' => $db->all("{$cols} INNER JOIN `v4_resident_hands` AS `h` ON `h`.`userid` = `u`.`userid` WHERE `h`.`firm` = (SELECT `firm` FROM `v4_resident_hands` WHERE `userid` = ?) AND {$here} LIMIT 12", [$x['id'], $x['id']]),
            'house' => $db->all("{$cols} INNER JOIN `v4_lives` AS `l` ON `l`.`userid` = `u`.`userid` WHERE `l`.`house` = ? AND {$here} LIMIT 12", [$x['house'], $x['id']]),
            'city' => gifts_neighbours($x),
            default => $db->all("{$cols} WHERE `u`.`userid` = ? AND {$here}", [$x[$way], $x['id']]),
        };
        if ($all) {
            $n = $all[random_int(0, count($all) - 1)];
            foreach (['userid', 'level', 'gang', 'rival', 'saved'] as $k) {
                $n[$k] = (int)$n[$k];
            }
            return $n + ['name' => resident_plain((string)$n['username']), 'way' => $way];
        }
    }
    return null;
}

/** A few who live where they live, by number from some place onwards: a city of thousands is not gone through for one of them. */
function gifts_neighbours(array $x): array
{
    global $db;
    $from = random_int(0, (int)$db->value('SELECT MAX(`userid`) FROM `v4_residents`', [], 0));
    foreach ([$from, 0] as $at) {
        $all = $db->all('SELECT STRAIGHT_JOIN ' . MCC_GIFTS_NEAR . ' FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` AND `u`.`user_level` = 0 LEFT JOIN `v4_resident_means` AS `m` ON `m`.`userid` = `r`.`userid`
            WHERE `r`.`userid` > ? AND `r`.`home` = ? AND `r`.`state` = 1 AND `r`.`userid` <> ? AND ' . MCC_STRING_FREE . ' ORDER BY `r`.`userid` LIMIT 3', [$at, $x['home'], $x['id']]);
        if ($all) {
            return $all;
        }
    }
    return [];
}

/* ---- what is moved ---- */

/** Money from what one resident has put by to what another has: as much of it as there is. Returns what it was. In a transaction. */
function gifts_move(int $from, int $to, int $sum): int
{
    global $db;
    if ($sum < 1 || $from === $to) {
        return 0;
    }
    $has = array_column($db->all('SELECT `userid`, `saved` FROM `v4_resident_means` WHERE `userid` IN (?, ?) ORDER BY `userid` FOR UPDATE', [$from, $to]), 'saved', 'userid');
    $sum = min($sum, (int)($has[$from] ?? 0));
    if ($sum < 1) {
        return 0;
    }
    $db->exec('UPDATE `v4_resident_means` SET `saved` = `saved` - ?, `worth` = IF(`worth` > ?, `worth` - ?, 0) WHERE `userid` = ?', [$sum, $sum, $sum, $from]);
    resident_purses([$to => $sum]);
    return $sum;
}

/** Money out of the vault in the middle of a story, when he has it to spare. Not a dollar has moved when it says no. */
function gifts_purse(int $id, int $sum): bool
{
    global $db;
    try {
        $db->transaction(fn () => god_give($id, $sum));
        return true;
    } catch (DomainException) {
        return false;
    } finally {
        harrow(true);
    }
}

/** These two have nothing against each other any more. */
function gifts_peace(int $a, int $b): void
{
    global $db;
    $db->exec('DELETE FROM `v4_resident_ties` WHERE `a` = ? AND `b` = ?', [min($a, $b), max($a, $b)]);
    $db->exec('UPDATE `v4_residents` SET `rival` = 0 WHERE `userid` IN (?, ?) AND `rival` IN (?, ?)', [$a, $b, $a, $b]);
}

/** One good evening for two who are together, whether they are married or not. Whether it did them any good. */
function gifts_warm(array $x): bool
{
    global $db;
    $them = $x['spouse'] ?: $x['sweet'];
    return $them > 0 && $db->exec('UPDATE `v4_lives` SET `warmth` = `warmth` + 1 WHERE ((`userid` = ? AND (`spouse` = ? OR `sweet` = ?)) OR (`userid` = ? AND (`spouse` = ? OR `sweet` = ?))) AND `warmth` < ' . MCC_LIFE_WARM[1], [$x['id'], $them, $them, $them, $x['id'], $x['id']]) > 0;
}

/* ---- telling it ---- */

function gifts_money(int $n): string
{
    return '$' . number_format($n);
}

/** One of the lines for this, the same one if the step is done again. */
function gifts_line(array $a, string $key, array $with): string
{
    return god_line('gifts', $key, "{$a['id']}/{$key}/" . ($a['st']['n'] ?? 0), $with);
}

function gifts_beat(array $a, array $x, int $now, string $key, array $with = [], int $who = 0): void
{
    god_beat($a['id'], 'gift', gifts_line($a, $key, $with + ['name' => $x['name']]), $who, $now);
}

/** The city hears of it, as something that happened to them, which it did; and it is a line of their life. Not oftener in one story than MCC_GIFTS_BLESS_NEWS. */
function gifts_news(array &$a, array $x, string $key, array $with = [], ?array $b = null): bool
{
    if (($a['st']['news'] ?? 0) >= MCC_GIFTS_BLESS_NEWS) {
        return false;
    }
    $a['st']['news'] = ($a['st']['news'] ?? 0) + 1;
    $text = gifts_line($a, $key, $with + ['b' => (string)($b['username'] ?? '')]);
    resident_news('luck', $x['id'], $text, $x['location'], 2, (int)($b['userid'] ?? 0));
    life_note($x['id'], 'luck', life_past($text), (int)($b['userid'] ?? 0));
    return true;
}

/** What has happened to them since the story last looked, none of it our doing any more: a beat for each, the rest at the next look. */
function gifts_watch(array &$a, array $x, int $now): void
{
    global $db;
    $is = gifts_marks($x);
    $saw = &$a['st']['seen'];
    $n = 0;
    foreach (['level', 'ambition', 'firm', 'chair', 'gang', 'spouse', 'maxwill', 'rival', 'ill', 'cell'] as $k) {
        if ($is[$k] === $saw[$k]) {
            continue;
        }
        $with = ['b' => $x['b'], 'with' => $x['with'], 'gang' => $x['gang_name'], 'from' => $saw[$k], 'to' => $is[$k]];
        $key = match ($k) {
            'level', 'maxwill' => $is[$k] > $saw[$k] ? $k : '',
            'firm', 'gang' => $is[$k] > 0 ? $k : "{$k}_gone",
            'spouse' => $is[$k] > 0 ? 'wed' : 'parted',
            'ambition' => $k,
            default => $is[$k] > 0 ? $k : '',
        };
        if ($k === 'gang' && $is['chair'] === 1) {
            $key = '';
        }
        if ($key !== '' && $n >= MCC_GIFTS_SAW) {
            continue;
        }
        if ($key === 'firm') {
            $with['firm'] = resident_plain(text_from_html((string)$db->value('SELECT `name` FROM `v4_firms` WHERE `id` = ?', [$is[$k]], '')));
        }
        $saw[$k] = $is[$k];
        if ($key !== '') {
            $n++;
            gifts_beat($a, $x, $now, "saw_{$key}", $with, match ($k) { 'spouse', 'rival' => $is[$k], default => 0 });
        }
    }
}

/** What is different about them, in a few words each, from what they were at the start. */
function gifts_facts(array $was, array $x): string
{
    $f = [];
    $x['level'] !== $was['level'] && $f[] = "Level {$was['level']} then, {$x['level']} now";
    abs($x['saved'] - $was['saved']) >= 100 && $f[] = gifts_money($was['saved']) . ' put by then, ' . gifts_money($x['saved']) . ' now';
    $x['clout'] !== $was['clout'] && $f[] = "clout {$was['clout']} then, {$x['clout']} now";
    $x['wins'] > $was['wins'] && $f[] = ($n = $x['wins'] - $was['wins']) . ($n === 1 ? ' fight won' : ' fights won');
    $x['firm'] > 0 && $x['firm'] !== $was['firm'] && $f[] = 'a company of their own';
    $x['chair'] > $was['chair'] && $f[] = 'a gang of their own';
    $x['spouse'] > 0 && $x['spouse'] !== $was['spouse'] && $f[] = "married to {$x['with']}";
    $was['rival'] > 0 && $x['rival'] === 0 && $f[] = 'one enemy fewer';
    $x['ambition'] !== $was['ambition'] && $f[] = 'another dream than before';
    return $f ? ucfirst(implode('; ', $f)) . '.' : 'Nothing on paper says so.';
}

/** The last word on it, for the room. In `over`, when there is somebody left to say it of. */
function gifts_end(array $a, array $x, int $now, string $key, array $with = []): void
{
    $line = $now < $a['ends'] ? gifts_line($a, 'cut', ['name' => $x['name']]) : gifts_line($a, $key, $with + ['name' => $x['name']]);
    god_beat($a['id'], 'end', $line . ' ' . gifts_facts($a['st']['was'], $x), 0, $now);
}

/** Who a story is about, at its end: [] when they have left the city. */
function gifts_still(array $a): array
{
    return god_one($a['who']) === null || !isset($a['st']['was']) ? [] : gifts_life($a['who']);
}

/* ---- a run of luck ---- */

/** What would do them good now, the most needed first: kind => how much. $had: kind => how often they have had it. No query. */
function gifts_lacks(array $x, array $had = [], string $last = ''): array
{
    $day = ordinary_day(max(1, $x['level']));
    $free = $x['jail'] === 0 && $x['hospital'] === 0;
    $lacks = [
        'cure' => $x['jail'] === 0 && $x['hospital'] >= MCC_GIFTS_BED ? 200 : 0,
        'peace' => $x['rival'] > 0 ? ($x['tie'] === 'feud' ? 85 : 55) : 0,
        'purse' => $x['saved'] < $day ? 90 : ($x['saved'] < 5 * $day ? 60 : ($x['saved'] < 30 * $day ? 25 : 0)),
        'warm' => $free && $x['spouse'] + $x['sweet'] > 0 && $x['warmth'] < MCC_LIFE_WARM[1] ? ($x['warmth'] < 1 ? 80 : 45) : 0,
        'dream' => $free ? ($x['got'] * 100 >= $x['goal'] * 60 ? 70 : 50) : 0,
        'lesson' => $free && $x['level'] < 100 && $x['exp'] < resident_exp_need($x['level']) ? ($x['exp'] >= resident_exp_need($x['level']) * 0.6 ? 65 : 48) : 0,
        'word' => $x['clout'] < 10 ? 58 : ($x['clout'] < 40 ? 30 : 0),
    ];
    foreach ($lacks as $k => $n) {
        $lacks[$k] = $k === $last && $k !== 'cure' ? 0 : ($n > 0 ? $n - 40 * ($had[$k] ?? 0) : 0);
    }
    $lacks = array_filter($lacks, fn (int $n): bool => $n > 0);
    arsort($lacks);
    return $lacks;
}

/** One good thing. Whether it came to anything. */
function gifts_luck(array &$a, array &$x, string $kind, int $now): bool
{
    global $db;
    $id = $x['id'];
    switch ($kind) {
        case 'cure':
            resident_heals($id, $x['hospital']);
            gifts_beat($a, $x, $now, 'bless_cure', ['n' => $x['hospital']]);
            gifts_news($a, $x, 'news_cure');
            $a['st']['seen']['ill'] = 0;
            $x['hospital'] = 0;
            return true;
        case 'peace':
            $b = ['userid' => $x['rival'], 'username' => $x['rival_name']];
            gifts_peace($id, $x['rival']);
            gifts_beat($a, $x, $now, 'bless_peace', ['b' => $x['b']], $x['rival']);
            gifts_news($a, $x, 'news_peace', [], $b);
            $a['st']['seen']['rival'] = $x['rival'] = 0;
            return true;
        case 'purse':
            harrow(true);
            $sum = (int)min(ordinary_day(max(1, $x['level'])) * random_int(...MCC_GIFTS_PURSE) / 100, harrow_spend_room()['left'] / MCC_GIFTS_PURSE_PART);
            if ($sum < MCC_GIFTS_PURSE_LEAST || !gifts_purse($id, $sum)) {
                return false;
            }
            $x['saved'] += $sum;
            gifts_beat($a, $x, $now, 'bless_purse', ['sum' => gifts_money($sum)]);
            gifts_news($a, $x, 'news_purse');
            return true;
        case 'warm':
            if (!gifts_warm($x)) {
                return false;
            }
            gifts_beat($a, $x, $now, $x['spouse'] > 0 ? 'bless_warm' : 'bless_sweet', ['with' => $x['with']], $x['spouse'] ?: $x['sweet']);
            return true;
        case 'dream':
            // not a thing they never did is counted: it turns out that less of it will do
            $goal = max($x['got'] + 1, $x['goal'] - (int)ceil($x['goal'] * MCC_GIFTS_DREAM / 100));
            if ($goal === $x['got'] + 1 && ($a['st']['news'] ?? 0) >= MCC_GIFTS_BLESS_NEWS) {
                return false;                                // the city hears of a dream that is had, and it has heard enough
            }
            $db->exec('UPDATE `v4_residents` SET `goal` = ? WHERE `userid` = ? AND `ambition` = ?', [$goal, $id, $x['ambition']]);
            resident_got($id, $x['ambition']);
            $want = (string)$db->value('SELECT `ambition` FROM `v4_residents` WHERE `userid` = ?', [$id], '');
            $all = resident_words()['ambitions'];
            if ($want !== $x['ambition']) {
                $a['st']['news'] = ($a['st']['news'] ?? 0) + 1;
                gifts_beat($a, $x, $now, 'bless_dream', ['want' => preg_replace('/^wants /', '', $all[$x['ambition']][0]), 'next' => preg_replace('/^wants /', '', $all[$want][0])]);
            } else {
                gifts_beat($a, $x, $now, 'bless_nearer', ['want' => preg_replace('/^wants /', '', $all[$want][0]), 'n' => $goal - $x['got'] - 1]);
            }
            $a['st']['seen']['ambition'] = $x['ambition'] = $want;
            return true;
        case 'lesson':
            $n = (int)round(resident_exp_need($x['level']) * MCC_GIFTS_LESSON / 100);
            $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ? AND `user_level` = 0', [$n, $id]);
            gifts_beat($a, $x, $now, 'bless_lesson', ['part' => min(100, (int)(($x['exp'] + $n) * 100 / resident_exp_need($x['level']))), 'level' => $x['level'] + 1]);
            return true;
        case 'word':
            if (god_clout($id, MCC_GIFTS_WORD) === 0) {
                return false;                                // they stand against a player
            }
            $x['clout'] += MCC_GIFTS_WORD;
            gifts_beat($a, $x, $now, 'bless_word', ['n' => MCC_GIFTS_WORD, 'all' => $x['clout']]);
            return true;
    }
    return false;
}

god_power('bless', ['name' => 'A run of luck', 'line' => 'For five days small things go right for them, whichever they need. Nothing large, and nothing anybody could point at.', 'icon' => 'star', 'group' => 'gift', 'days' => MCC_GIFTS_BLESS[0], 'rest' => 5,
    'plan' => function (array $p): array {
        $x = gifts_life($p['id']);
        $say = ['cure' => 'They get up from their hospital bed.', 'peace' => "The quarrel with {$x['b']} is over.", 'purse' => 'Some money, about ' . gifts_money((int)(ordinary_day(max(1, $x['level'])) * array_sum(MCC_GIFTS_PURSE) / 200)) . ' at a time, out of Old Man Harrow\'s vault.', 'warm' => "A good evening with {$x['with']}.",
            'dream' => 'Their dream, or a step nearer to it.', 'lesson' => 'Something learned, towards level ' . ($x['level'] + 1) . '.', 'word' => 'A little clout.'];
        return ['Up to ' . MCC_GIFTS_BLESS[1] . ' small things in ' . MCC_GIFTS_BLESS[0] . ' days, each time what they lack most. As they are today that would be, in this order:', ...array_map(fn (string $k): string => $say[$k], array_slice(array_keys(gifts_lacks($x)), 0, 4)), 'The city hears of one or two of them, as luck.'];
    },
    'go' => function (array $p, int $act, int $now): array {
        $x = gifts_life($p['id']);
        return ['title' => "{$x['name']} has a run of luck", 'said' => "{$x['name']} will find that things go right for a few days. They will put it down to character.", 'st' => ['n' => 0, 'did' => 0, 'had' => [], 'last' => '', 'was' => gifts_marks($x), 'seen' => gifts_marks($x)], 'next' => $now + random_int(1800, 4 * 3600)];
    },
    'step' => function (array &$a, int $now): int {
        $x = gifts_life($a['who']);
        gifts_watch($a, $x, $now);
        if ($a['st']['did'] >= MCC_GIFTS_BLESS[1]) {
            return $a['ends'];
        }
        foreach (array_slice(array_keys(gifts_lacks($x, $a['st']['had'], $a['st']['last'])), 0, 3) as $kind) {
            if (gifts_luck($a, $x, $kind, $now)) {
                $a['st']['did']++;
                $a['st']['had'][$kind] = ($a['st']['had'][$kind] ?? 0) + 1;
                $a['st']['last'] = $kind;
                break;
            }
        }
        $a['st']['n']++;
        return $now + random_int(...MCC_GIFTS_BLESS_PAUSE);
    },
    'over' => function (array $a, int $now, string $how = 'over'): void {
        $x = $how === 'gone' ? [] : gifts_still($a);
        if (!$x) {
            return;
        }
        if ($now >= $a['ends'] && $a['st']['did'] > 1 && ($a['st']['news'] ?? 0) === 0) {
            gifts_news($a, $x, 'news_week');
        }
        gifts_end($a, $x, $now, $a['st']['did'] > 0 ? 'bless_end' : 'bless_none', ['n' => $a['st']['did']]);
    }]);

/* ---- money ---- */

/** So much of the sum for this, and never any of what was theirs before. */
function gifts_part(array $a, array $x, string $for): int
{
    return max(0, min(intdiv($a['sum'] * MCC_GIFTS_PART[$for], 100), $x['saved'] - $a['st']['was']['saved']));
}

/** What somebody of their temper does with it first. */
function gifts_temper(array &$a, array $x, int $now): void
{
    global $db;
    $id = $x['id'];
    $sum = isset(MCC_GIFTS_PART[$x['temper']]) && !($x['temper'] === 'proud' && god_stands_against([$id])) ? gifts_part($a, $x, $x['temper']) : 0;
    if ($sum < 1) {
        gifts_beat($a, $x, $now, 'rich_cold');               // the patient ones, and whoever has nothing of it left to be silly with
        return;
    }
    if ($x['temper'] === 'proud') {
        god_clout($id, MCC_GIFTS_ROUND);
        $sum = god_take($id, $x['level'], $x['location'], $sum);
        harrow(true);
        gifts_beat($a, $x, $now, 'rich_proud', ['sum' => gifts_money($sum), 'n' => MCC_GIFTS_ROUND]);
        gifts_news($a, $x, 'news_proud');
        return;
    }
    if ($x['temper'] === 'nervy') {
        harrow_favour('man', $id, 12);
        $sum = god_take($id, $x['level'], $x['location'], $sum);
        harrow(true);
        gifts_beat($a, $x, $now, 'rich_nervy', ['sum' => gifts_money($sum)]);
        return;
    }
    $b = gifts_near($x, ['kind' => ['spouse', 'sweet', 'heir', 'gang', 'work', 'city'], 'hot' => ['rival', 'gang', 'work', 'city'], 'sly' => ['gang', 'work', 'city']][$x['temper']] ?? ['city']);
    if ($b === null || ($sum = gifts_move($id, $b['userid'], $sum)) < 1) {
        gifts_beat($a, $x, $now, 'rich_cold');
        return;
    }
    $a['st']['away'] += $x['temper'] === 'sly' ? 0 : $sum;
    gifts_beat($a, $x, $now, "rich_{$x['temper']}", ['b' => $b['name'], 'way' => MCC_GIFTS_WAYS[$b['way']], 'sum' => gifts_money($sum)], $b['userid']);
    if ($x['temper'] === 'sly') {
        $a['st']['loan'] = [$b['userid'], $sum];
        return;
    }
    gifts_news($a, $x, "news_{$x['temper']}", [], $b);
    if ($x['temper'] === 'hot' && $x['rival'] === 0 && $b['rival'] === 0 && god_may_quarrel($id, $b['userid'])) {
        $db->exec('UPDATE `v4_residents` SET `rival` = IF(`userid` = ?, ?, ?) WHERE `userid` IN (?, ?) AND `rival` = 0', [$id, $b['userid'], $id, $id, $b['userid']]);
        $a['st']['seen']['rival'] = $b['userid'];
        gifts_beat($a, $x, $now, 'rich_sore', ['b' => $b['name']], $b['userid']);
    }
}

/** How somebody of their trade tries to make more of it. */
function gifts_trade(array &$a, array $x, int $now): void
{
    $id = $x['id'];
    $how = MCC_GIFTS_TRADES[$x['trade']] ?? 'work';
    if ($how === 'desk' && god_stands_against([$id])) {
        return;                                              // no seat for somebody who stands against a player
    }
    $sum = gifts_part($a, $x, $how);
    if ($sum < 1) {
        return;
    }
    if ($how === 'desk') {
        god_clout($id, MCC_GIFTS_SEAT);
        $sum = god_take($id, $x['level'], $x['location'], $sum);
        harrow(true);
        gifts_beat($a, $x, $now, 'rich_desk', ['sum' => gifts_money($sum), 'n' => MCC_GIFTS_SEAT]);
        return;
    }
    $b = gifts_near($x, $how === 'work' ? ['work', 'gang', 'city'] : ['gang', 'city']);
    if ($b === null) {
        return;
    }
    if ($how === 'table') {
        $sum = min($sum, max(0, intdiv($b['saved'] * MCC_GIFTS_TABLE, 100)));
        $won = random_int(1, 100) <= MCC_GIFTS_LUCKY && god_counted_on([$b['userid']]) === null;      // nobody a player counts on is cleaned out at cards
        $sum = $won ? gifts_move($b['userid'], $id, $sum) : gifts_move($id, $b['userid'], $sum);
        if ($sum > 0) {
            $a['st']['away'] += $won ? 0 : $sum;
            gifts_beat($a, $x, $now, $won ? 'rich_won' : 'rich_lost', ['b' => $b['name'], 'sum' => gifts_money($sum)], $b['userid']);
            gifts_news($a, $x, $won ? 'news_won' : 'news_lost', [], $b);
        }
        return;
    }
    if (($sum = gifts_move($id, $b['userid'], $sum)) > 0) {
        $a['st']['away'] += $sum;
        gifts_beat($a, $x, $now, 'rich_work', ['b' => $b['name'], 'way' => MCC_GIFTS_WAYS[$b['way']], 'sum' => gifts_money($sum)], $b['userid']);
    }
}

/** The family has heard. A patient or a sly one says no, and has a colder house for it. */
function gifts_kin(array &$a, array $x, int $now): void
{
    global $db;
    $b = gifts_near($x, ['spouse', 'heir', 'house', 'sweet']);
    if ($b === null) {
        return;
    }
    $way = MCC_GIFTS_WAYS[$b['way']];
    if (in_array($x['temper'], ['cold', 'sly'], true)) {
        if (in_array($b['way'], ['spouse', 'sweet'], true)) {
            $db->exec('UPDATE `v4_lives` SET `warmth` = `warmth` - 1 WHERE `userid` IN (?, ?) AND `warmth` > 0', [$x['id'], $b['userid']]);
        }
        gifts_beat($a, $x, $now, 'rich_no', ['b' => $b['name'], 'way' => $way], $b['userid']);
        return;
    }
    if (($sum = gifts_move($x['id'], $b['userid'], gifts_part($a, $x, 'kin'))) > 0) {
        $a['st']['away'] += $sum;
        $b['way'] === 'spouse' && gifts_warm($x);
        gifts_beat($a, $x, $now, 'rich_kin', ['b' => $b['name'], 'way' => $way, 'sum' => gifts_money($sum)], $b['userid']);
    }
}

/** A sly one wants it back, and something for the trouble. What there is of it comes home. */
function gifts_loan(array &$a, array $x, int $now): void
{
    global $db;
    [$who, $lent] = $a['st']['loan'];
    unset($a['st']['loan']);
    $b = god_one($who);
    $name = resident_plain((string)($b['u']['username'] ?? ''));
    $back = $b === null || god_counted_on([$who]) !== null ? 0 : gifts_move($who, $x['id'], intdiv($lent * MCC_GIFTS_INTEREST, 100));
    if ($b === null) {
        gifts_beat($a, $x, $now, 'rich_loan_gone', ['sum' => gifts_money($lent)]);
    } elseif ($back >= $lent) {
        gifts_beat($a, $x, $now, 'rich_loan', ['b' => $name, 'sum' => gifts_money($lent), 'back' => gifts_money($back)], $who);
    } else {
        gifts_beat($a, $x, $now, 'rich_loan_short', ['b' => $name, 'sum' => gifts_money($lent), 'back' => gifts_money($back)], $who);
        if ($x['rival'] === 0 && god_may_quarrel($x['id'], $who) && $db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ? AND `rival` = 0', [$who, $x['id']]) === 1) {
            $a['st']['seen']['rival'] = $who;
        }
    }
    $a['st']['away'] += max(0, $lent - $back);
}

/** They look round for a company within the next hours, as those do who have been saving for one. Not while a player has them on the books: they would walk out. */
function gifts_looks(array &$a, array $x, int $now): void
{
    global $db;
    if (god_stands_against([$x['id']])) {
        return;                                              // a company of their own brings clout, and they stand against a player
    }
    if ($x['firm'] > 0) {
        gifts_beat($a, $x, $now, 'rich_look_more');
    } elseif ($x['level'] < min(array_column(MCC_FIRMS, 'level')) || $x['saved'] < 1.2 * min(array_column(MCC_FIRMS, 'price'))) {
        gifts_beat($a, $x, $now, 'rich_look_no');
        return;
    } else {
        gifts_beat($a, $x, $now, 'rich_look');
    }
    if (isset(string_free([$x['id']])[$x['id']])) {
        $a['st']['wage'] = $x['next'] === MCC_HANDS_NEVER ? 1 : 0;
        $db->exec('UPDATE `v4_resident_means` SET `next` = ? WHERE `userid` = ? AND `next` > ?', [$soon = $now + random_int(1800, 3 * 3600), $x['id'], $soon]);
    }
}

/** Whoever lived on a wage before, and has opened nothing, has no more thought of a company. */
function gifts_wage(int $id): void
{
    global $db;
    $db->exec("UPDATE `v4_resident_means` SET `next` = ? WHERE `userid` = ? AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `f` WHERE `f`.`owner` = `v4_resident_means`.`userid` AND `f`.`state` <> 'closed')", [MCC_HANDS_NEVER, $id]);
}

/** A player has taken on somebody with money of their own coming: until after the next look they have no eye for a company, or the player would have an empty stool. Whoever has one sees to it as ever. */
function gifts_waits(int $id, int $now): void
{
    global $db;
    $until = $now + 2 * MCC_GIFTS_RICH_PAUSE[1];
    $db->exec("UPDATE `v4_resident_means` SET `next` = ? WHERE `userid` = ? AND `next` < ? AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `f` WHERE `f`.`owner` = `v4_resident_means`.`userid` AND `f`.`state` <> 'closed')", [$until, $id, $until]);
}

god_power('rich', ['name' => 'Money', 'line' => 'So much out of Old Man Harrow\'s vault, into what they have put by. After that it is money, and does what money does.', 'icon' => 'gold', 'group' => 'gift', 'heavy' => true, 'days' => MCC_GIFTS_RICH[0], 'rest' => MCC_GIFTS_RICH[1], 'fields' => ['sum'],
    'bar' => function (array $p, bool $lock): ?string {
        if (!isset(string_free([$p['id']])[$p['id']])) {
            return 'A player is counting on them: a room, a post or a job. With money of their own they would not stay in it.';
        }
        if (harrow_spared([$p['id']])) {
            return 'They own a company with a player in it. That is left alone.';
        }
        harrow(true);
        $left = harrow_spend_room()['left'];
        return match (true) {
            $left < MCC_GIFTS_RICH_LEAST => 'Old Man Harrow has nothing to spare today. No more than a fifth of his vault goes out in a day.',
            $p['sum'] < MCC_GIFTS_RICH_LEAST => 'Say how much: between ' . gifts_money(MCC_GIFTS_RICH_LEAST) . ' and ' . gifts_money($left) . '.',
            $p['sum'] > $left => 'No more than ' . gifts_money($left) . ' may still leave the vault today.',
            default => null,
        };
    },
    'plan' => function (array $p): array {
        $x = gifts_life($p['id']);
        $temper = ['kind' => 'They are good-natured: somebody near them will get a part.', 'hot' => 'They are hot-headed: they will lose some of it to somebody, and mind.', 'sly' => 'They are sly: they will lend some of it, and want more back.', 'proud' => 'They are proud: there will be a round of drinks, and people will know who paid.',
            'nervy' => 'They are nervous: some of it goes straight back to Harrow, to be left in peace.', 'cold' => 'They are patient: nobody will notice for a while.'];
        return [gifts_money($p['sum']) . ' out of the vault, which has ' . gifts_money(harrow_spend_room()['vault']) . ', into what they have put by, which is ' . gifts_money($x['saved']) . '. No player can reach it there.', $temper[$x['temper']] ?? 'They will do something with it.',
            $x['firm'] > 0 ? 'They have a company, and may want a bigger one.' : ($x['level'] < min(array_column(MCC_FIRMS, 'level')) ? 'They are too young to open a company.' : 'If it is enough they may open a company.'), 'What they had before is not touched by any of it.'];
    },
    'go' => function (array $p, int $act, int $now): array {
        $x = gifts_life($p['id']);
        harrow_note('gift', 'To ' . $x['name'] . ', by way of The Hand: ' . gifts_money($p['sum']) . '.', ['money' => $p['sum'], 'who' => $p['id'], 'city' => $x['home']]);
        god_give($p['id'], $p['sum']);
        return ['title' => "{$x['name']} comes into " . gifts_money($p['sum']), 'said' => gifts_money($p['sum']) . " is with {$x['name']}. It will take them a day to believe it.", 'st' => ['n' => 0, 'do' => ['looks', 'temper', 'trade', 'kin'], 'away' => 0, 'was' => gifts_marks($x), 'seen' => gifts_marks($x)], 'next' => $now + random_int(3600, 5 * 3600)];
    },
    'step' => function (array &$a, int $now): int {
        $x = gifts_life($a['who']);
        gifts_watch($a, $x, $now);
        if (!isset(string_free([$a['who']])[$a['who']])) {    // a player has taken them on since: they stay where they are
            empty($a['st']['wage']) ? gifts_waits($a['who'], $now) : gifts_wage($a['who']);
            $a['st']['wage'] = 0;
        }
        if ($x['jail'] > 0 || $x['hospital'] > 0) {
            return $now + random_int(...MCC_GOD_PAUSE);       // it can wait, and so can everybody who has heard of it
        }
        $what = array_shift($a['st']['do']);
        if ($what !== null) {
            "gifts_{$what}"($a, $x, $now);
        } elseif (isset($a['st']['loan'])) {
            gifts_loan($a, $x, $now);
        }
        $a['st']['n']++;
        return $now + random_int(...MCC_GIFTS_RICH_PAUSE);
    },
    'over' => function (array $a, int $now, string $how = 'over'): void {
        (empty($a['st']['wage']) && isset(string_free([$a['who']])[$a['who']])) || gifts_wage($a['who']);
        $x = $how === 'gone' ? [] : gifts_still($a);
        if (!$x) {
            return;
        }
        if (isset($a['st']['loan'])) {
            gifts_loan($a, $x, $now);
            $x = gifts_life($a['who']);
        }
        $left = max(0, $x['saved'] - $a['st']['was']['saved']);
        $new = $x['firm'] > 0 && $x['firm'] !== $a['st']['was']['firm'];
        gifts_end($a, $x, $now, $new ? 'rich_end_firm' : ($left * 100 >= $a['sum'] * 90 ? 'rich_end_kept' : ($left * 100 >= $a['sum'] * 20 ? 'rich_end_some' : 'rich_end_none')), ['sum' => gifts_money($a['sum']), 'left' => gifts_money($left), 'away' => gifts_money($a['st']['away'])]);
    }]);

/* ---- a talent ---- */

/** What a talent is called, for the room. */
function gifts_talent_name(string $talent): string
{
    return MCC_GIFTS_TALENTS[$talent][0] ?? '';
}

/** The most strength, agility or guard a fighter grows to: the top of the hardest grade there is, or below the level where there are grades, of the only one. A whole number, so that nothing is rounded over it. */
function gifts_muscle(int $level): float
{
    return floor(resident_stat($level) * MCC_RESIDENT_GRADES[$level < MCC_RESIDENT_GRADE_LEVEL ? 'plain' : 'hard'][2] / 100);
}

/**
 * They use what they have, if they have not used it enough today: what it brought (experience, clout, strength or dollars). $u: their row of `users`. $t: their row of v4_god_talents.
 * The residents' lock is held, so nobody counts at the same time. In a transaction, as them.
 */
function gifts_use(array $u, array $t, int $now): int
{
    global $db;
    [$id, $level, $day] = [(int)$u['userid'], (int)$u['level'], date('Y-m-d', $now)];
    if (!isset(MCC_GIFTS_TALENTS[$t['talent']]) || ($t['day'] === $day && (int)$t['got'] >= MCC_GIFTS_TALENTS[$t['talent']][2])) {
        return 0;
    }
    $got = 0;
    switch ($t['talent']) {
        case 'learner':
            $got = $level < 100 ? resident_exp_turn($level) : 0;
            $got > 0 && $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ? AND `user_level` = 0', [$got, $id]);
            break;
        case 'tongue':
            $got = sway_of($id) < MCC_GIFTS_TONGUE ? 1 : 0;
            $got = god_clout($id, $got);
            break;
        case 'fighter':
            $most = gifts_muscle($level);
            $more = $most * MCC_GIFTS_MUSCLE / 100;
            $grow = fn (string $s): string => "`{$s}` = GREATEST(`{$s}`, LEAST(?, `{$s}` + ?))";
            $did = $db->exec("UPDATE `userstats` SET {$grow('strength')}, {$grow('agility')}, {$grow('guard')} WHERE `userid` = ? AND LEAST(`strength`, `agility`, `guard`) < ?", [$most, $more, $most, $more, $most, $more, $id, $most]);
            $got = $did === 1 ? max(1, (int)$more) : 0;
            break;
        case 'trader':
            $full = resident_pocket($level);
            $sum = min(intdiv($full, MCC_GIFTS_STALL), (int)$u['money'] - intdiv($full, 2));
            if ($sum > 0 && resident_pay($id, -$sum, 'savings')) {
                resident_purses([$id => $sum]);
                $got = $sum;
            }
            break;
    }
    if ($got > 0) {
        $db->exec('UPDATE `v4_god_talents` SET `got` = IF(`day` = ?, `got`, 0) + 1, `day` = ? WHERE `userid` = ?', [$day, $day, $id]);
    }
    return (int)round($got);
}

/** At every turn of everybody: one read by key, and nothing at all for almost all of them. It never takes the turn. */
resident_lead(function (array $r, array $u, array $marks): string {
    global $db;
    $t = $db->row('SELECT `talent`, `day`, `got` FROM `v4_god_talents` WHERE `userid` = ?', [(int)$u['userid']]);
    $t === null || gifts_use($u, $t, time());
    return '';
});

/** The one thing in the story of a talent that is somebody else's business too. */
function gifts_shows(array &$a, array $x, int $now): void
{
    global $db;
    $id = $x['id'];
    switch ($a['arg']) {
        case 'learner':
            $b = gifts_near($x, ['spouse', 'sweet', 'heir', 'gang', 'work', 'city']);
            if ($b !== null && $b['level'] < 100) {
                $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ? AND `user_level` = 0', [2 * resident_exp_turn($b['level']), $b['userid']]);
                gifts_beat($a, $x, $now, 'learner_teaches', ['b' => $b['name'], 'way' => MCC_GIFTS_WAYS[$b['way']]], $b['userid']);
            }
            return;
        case 'tongue':
            if ($x['rival'] > 0) {
                gifts_peace($id, $x['rival']);
                gifts_beat($a, $x, $now, 'tongue_peace', ['b' => $x['b']], $x['rival']);
                gifts_news($a, $x, 'news_talked', [], ['userid' => $x['rival'], 'username' => $x['rival_name']]);
                $a['st']['seen']['rival'] = 0;
            } elseif (gifts_warm($x)) {
                gifts_beat($a, $x, $now, 'tongue_home', ['with' => $x['with']], $x['spouse'] ?: $x['sweet']);
            } else {
                gifts_beat($a, $x, $now, 'tongue_nobody');
            }
            return;
        case 'fighter':
            god_clout($id, MCC_GIFTS_SEAT) > 0 && gifts_beat($a, $x, $now, 'fighter_room', ['n' => MCC_GIFTS_SEAT]);
            return;
        case 'trader':
            $b = gifts_near($x, ['gang', 'work', 'city']);
            $sum = $b === null ? 0 : (int)min($b['saved'] * MCC_GIFTS_DEAL[0] / 100, ordinary_day(max(1, $x['level'])) * MCC_GIFTS_DEAL[1] / 100);
            if ($sum < 1 || god_counted_on([$b['userid']]) !== null || ($sum = gifts_move($b['userid'], $id, $sum)) < 1) {
                gifts_beat($a, $x, $now, 'trader_nobody');
                return;
            }
            gifts_beat($a, $x, $now, 'trader_deal', ['b' => $b['name'], 'way' => MCC_GIFTS_WAYS[$b['way']], 'sum' => gifts_money($sum)], $b['userid']);
            gifts_news($a, $x, 'news_deal', [], $b);
            if ($x['temper'] !== 'kind' && god_may_quarrel($id, $b['userid']) && $db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ? AND `rival` = 0', [$id, $b['userid']]) === 1) {
                gifts_beat($a, $x, $now, 'trader_sore', ['b' => $b['name']], $b['userid']);
            }
    }
}

/** What it has come to so far, in numbers; and the first time it shows, the city sees it. */
function gifts_tells(array &$a, array $x, int $now): void
{
    $was = $a['st']['was'];
    $days = max(1, (int)round(($now - $a['began']) / 86400));
    $with = ['days' => $days === 1 ? 'a day' : "{$days} days", 'from' => $was['level'], 'to' => $x['level'], 'next' => $x['level'] + 1, 'then' => $a['arg'] === 'tongue' ? $was['clout'] : gifts_money($was['saved']), 'n' => 0];
    [$with['n'], $shows] = match ($a['arg']) {
        'learner' => [min(100, (int)($x['exp'] * 100 / resident_exp_need($x['level']))), $x['level'] > $was['level']],
        'tongue' => [$x['clout'], $x['clout'] >= $was['clout'] + MCC_GIFTS_SEAT],
        'fighter' => [$n = (int)floor(($x['power'] - $was['power']) * 100 / max(1, $was['power'])), $n >= 5],
        'trader' => [gifts_money($x['saved']), $x['saved'] > $was['saved']],
        default => [0, false],
    };
    gifts_beat($a, $x, $now, "{$a['arg']}_so_far", $with);
    if ($shows && empty($a['st']['shown'])) {
        $a['st']['shown'] = 1;
        gifts_news($a, $x, "news_{$a['arg']}", $with);
    }
}

god_power('talent', ['name' => 'A talent', 'line' => 'Something they turn out to be good at, for good. It stays when the story is over, until they leave the city.', 'icon' => 'bolt', 'group' => 'gift', 'days' => MCC_GIFTS_TALENT[0], 'rest' => MCC_GIFTS_TALENT[1], 'fields' => ['arg'],
    'options' => function (array $p): array {
        global $db;
        $has = (string)$db->value('SELECT `talent` FROM `v4_god_talents` WHERE `userid` = ?', [$p['id']], '');
        $all = array_map(fn (array $t): string => "{$t[0]}: {$t[1]}", MCC_GIFTS_TALENTS);
        unset($all[$has]);                                    // they have that one
        if ((int)($p['u']['level'] ?? 0) < MCC_RESIDENT_GRADE_LEVEL) {
            unset($all['fighter']);                           // nobody a beginner meets is anything but plain (ResidentGear.php)
        }
        if ((int)($p['u']['level'] ?? 0) >= 100) {
            unset($all['learner']);
        }
        return $all;
    },
    'plan' => function (array $p): array {
        global $db;
        $has = (string)$db->value('SELECT `talent` FROM `v4_god_talents` WHERE `userid` = ?', [$p['id']], '');
        [$name, $does, $times] = MCC_GIFTS_TALENTS[$p['arg']];
        $level = (int)$p['u']['level'];
        $worth = ['learner' => 'The experience of one more turn\'s work (' . number_format(resident_exp_turn($level)) . ' at level ' . $level . '), up to ' . $times . ' times a day.', 'tongue' => $times . ' clout a day at most, while they have less than ' . MCC_GIFTS_TONGUE . '. A tenth of it wears off in a week, as with everybody.',
            'fighter' => 'Strength, agility and guard go up by ' . MCC_GIFTS_MUSCLE . ' percent a day, to ' . number_format(gifts_muscle($level)) . ' each at level ' . $level . ', where the hardest residents stop too. What they have above that they keep.',
            'trader' => 'Up to ' . gifts_money(intdiv(resident_pocket($level), MCC_GIFTS_STALL)) . ', ' . $times . ' times a day, goes out of their pocket into what they have put by, where it stays theirs.'];
        return ["{$name}. " . ucfirst($does) . '.', $worth[$p['arg']], ...($has === '' ? [] : ['It takes the place of what they have now (' . lcfirst(gifts_talent_name($has)) . '). What that brought them they keep.']), 'It stays with them after the story is over, also if you let go of it early. Another can take its place in ' . MCC_GIFTS_TALENT[1] . ' days.'];
    },
    'go' => function (array $p, int $act, int $now): array {
        global $db;
        $x = gifts_life($p['id']);
        $db->exec('INSERT INTO `v4_god_talents` (`userid`, `talent`, `act`, `at`, `day`, `got`) VALUES (?, ?, ?, ?, NULL, 0) ON DUPLICATE KEY UPDATE `talent` = VALUES(`talent`), `act` = VALUES(`act`), `at` = VALUES(`at`), `day` = NULL, `got` = 0', [$p['id'], $p['arg'], $act, $now]);
        $name = lcfirst(gifts_talent_name($p['arg']));
        return ['title' => "{$x['name']} turns out to be {$name}", 'said' => "{$x['name']} has it in them now. They will think they always had.", 'st' => ['n' => 0, 'was' => gifts_marks($x), 'seen' => gifts_marks($x)], 'next' => $now + random_int(1800, 4 * 3600)];
    },
    'step' => function (array &$a, int $now): int {
        global $db;
        $x = gifts_life($a['who']);
        gifts_watch($a, $x, $now);
        if ($x['jail'] > 0 || $x['hospital'] > 0) {
            return $now + random_int(...MCC_GOD_PAUSE);
        }
        $t = $db->row('SELECT `talent`, `day`, `got` FROM `v4_god_talents` WHERE `userid` = ?', [$a['who']]);
        $u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$a['who']]);
        if ($t === null || $t['talent'] !== $a['arg']) {
            return $a['ends'];
        }
        resident_as($u, fn (): int => gifts_use($u, $t, $now));
        match ($a['st']['n']) {
            0 => gifts_beat($a, $x, $now, "{$a['arg']}_first"),
            1 => gifts_shows($a, $x, $now),
            3, 6 => gifts_tells($a, gifts_life($a['who']), $now),
            default => null,
        };
        $a['st']['n']++;
        return $now + random_int(...MCC_GIFTS_TALENT_PAUSE);
    },
    'over' => function (array $a, int $now, string $how = 'over'): void {
        $x = $how === 'gone' ? [] : gifts_still($a);
        $x && gifts_end($a, $x, $now, "{$a['arg']}_end");
    }]);
