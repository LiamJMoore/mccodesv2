<?php
declare(strict_types=1);

/**
 * LMCodes: the craft of crime. Every group of crimes belongs to one of eight trades, and a trade is something a player gets good at.
 *
 * On any crime, one press as always, the trade changes three things. The chance moves with the stats that trade leans on
 * (a pickpocket's fingers, a safe's weight), with skill in the trade, a kit, the hour and the city. A miss by a little is
 * no longer a miss: you come away with part of it, and with something else. And now and then something turns up that
 * nobody was looking for.
 *
 * Bigger crimes can also be done properly: how to go in, what to do when something goes wrong, and when to leave with what
 * is in your hands. Two to four decisions, each with its real chance on the button. Played well it is worth a little more
 * than one press, and it teaches the trade faster (tools/dev/capers.php plays both, for a million jobs).
 *
 * The chance of a scene comes from the crime's own: with k decisions, each is set so that going through all of them is
 * as likely to end badly as one press is, less a little for taking care. Everything is kept in one row for each player, v4_craft, so that a
 * page needs one query and a choice locks one thing. The scenes are words in engine/capers/book.php: add to them there.
 * Staff choose a trade for their own groups (staff_crimes.php); one without is guessed from its name.
 */
const MCC_CAPER_TRADES = [       // 'lead' counts twice, 'and' once; 'hour' and 'town' are when and where it goes best ('town' as in streets_traits)
    'touch' => ['name' => 'Light hands', 'who' => 'Pickpocket', 'lead' => 'agility', 'and' => 'IQ', 'hour' => 'light', 'town' => 'towers', 'at' => 'market', 'kit' => ['Evening paper and thin gloves', 'Something to hold in front of your hand.'], 'why' => 'crowds',
        'groups' => '/finger|pocket|petty|purse|shop/i'],
    'talk' => ['name' => 'Smooth talk', 'who' => 'Confidence artist', 'lead' => 'IQ', 'and' => 'guard', 'hour' => 'light', 'town' => 'hills', 'at' => 'strip', 'kit' => ['A pressed suit and forty cards', 'Every one with a different name on it.'], 'why' => 'money that wants to be asked',
        'groups' => '/hustle|society|cure|con\b|swindle|card/i'],
    'locks' => ['name' => 'Locks', 'who' => 'Housebreaker', 'lead' => 'agility', 'and' => 'labour', 'hour' => 'dark', 'town' => 'oldtown', 'at' => 'back', 'kit' => ['Roll of picks', 'Oiled, wrapped, and quiet.'], 'why' => 'old locks',
        'groups' => '/hours|famil|burgl|break|house|vault|safe/i'],
    'wheels' => ['name' => 'Wheels', 'who' => 'Car thief', 'lead' => 'labour', 'and' => 'strength', 'hour' => 'dark', 'town' => 'factories', 'at' => 'yard', 'kit' => ['Set of keys and two plates', 'One of them always fits.'], 'why' => 'garages that do not ask',
        'groups' => '/motor|car|wheel|industry|truck|rail/i'],
    'pen' => ['name' => 'The pen', 'who' => 'Forger', 'lead' => 'IQ', 'and' => 'labour', 'hour' => 'light', 'town' => 'towers', 'at' => 'downtown', 'kit' => ['Three inks and a box of stamps', 'Including the good nib.'], 'why' => 'offices',
        'groups' => '/paper|board|learning|state|forg|bank|fraud|print/i'],
    'muscle' => ['name' => 'Leaning', 'who' => 'Collector', 'lead' => 'strength', 'and' => 'guard', 'hour' => 'dark', 'town' => 'docks', 'at' => 'yard', 'kit' => ['Heavy gloves and a heavy coat', 'People look at the coat first.'], 'why' => 'people who pay not to be asked twice',
        'groups' => '/protect|muscle|rob|violen|extort|stick/i'],
    'sea' => ['name' => 'Salt', 'who' => 'Smuggler', 'lead' => 'guard', 'and' => 'strength', 'hour' => 'dark', 'town' => 'docks', 'at' => 'docks', 'kit' => ['Dark lantern and a tide table', 'This year\'s, too.'], 'why' => 'quays',
        'groups' => '/contraband|water|navy|map|smuggl|sea|ship|drug/i'],
    'odd' => ['name' => 'Odd jobs', 'who' => 'Odd-jobber', 'lead' => '', 'and' => '', 'hour' => '', 'town' => '', 'at' => 'back', 'kit' => ['String, chalk and a torch', 'You would be surprised.'], 'why' => '', 'groups' => '/^$/'],
];
/** What somebody of a level usually has of a stat; between them it grows evenly. IQ and labour come from courses and jobs, and are much smaller numbers. */
const MCC_CAPER_USUAL = [
    '' => [1 => 10, 5 => 50, 10 => 230, 20 => 1700, 30 => 8500, 40 => 50000, 60 => 330000, 80 => 1000000, 100 => 2800000],
    'IQ' => [1 => 10, 10 => 45, 30 => 200, 60 => 800, 100 => 2000],
    'labour' => [1 => 10, 5 => 30, 10 => 150, 20 => 700, 30 => 2000, 60 => 12000, 100 => 45000],
];
const MCC_CAPER_STATS = [-5, 6];            // points on the chance, at the least and the most, from what your stats are
const MCC_CAPER_SKILL = 20;                 // levels of a trade for each point
const MCC_CAPER_KIT = ['points' => 3, 'bars' => 4, 'price' => 60];   // a kit's points, how many bars of brave it lasts, and its price as a percent of what it brings in
const MCC_CAPER_HOUR = 2;                   // points at a trade's own time of day...
const MCC_CAPER_TOWN = 2;                   // ...in a city that suits it...
const MCC_CAPER_SET = 1;                    // ...and for having found all three of its finds
const MCC_CAPER_TOP = 97;                   // none of that takes a chance past this
const MCC_CAPER_TOP_SKILL = 100;
const MCC_CAPER_BARS = 1200;                // bars of brave spent on one trade to reach level 100 of it; a level takes more than the one before
const MCC_CAPER_TEACHES = ['win' => 100, 'part' => 70, 'fail' => 50, 'scene' => 150];      // percent of its brave a job teaches
const MCC_CAPER_NEAR = 20;                  // missing by this many points or fewer is a near thing: half the time you come away with part of it
const MCC_CAPER_KEEP = ['drop' => 35, 'seen' => 45, 'hurt' => 45];    // percent of the money that part is
const MCC_CAPER_SEEN = 5;                   // heat for a witness
const MCC_CAPER_HURT = 12;                  // percent of full health
/** What a trade's levels bring beside points. */
const MCC_CAPER_MARKS = [10 => 'When you drop something, you drop less of it', 25 => 'Once a job, you can let a moment pass and deal with another', 50 => 'You are hurt half as badly', 75 => 'You find things twice as often', 100 => 'There is nobody better'];
// a job done properly
const MCC_SCENE_FROM = 6;                   // brave a crime must cost to have one
const MCC_SCENE_CHANCE = 10;                // and the least chance, one press, you must have
const MCC_SCENE_LENGTH = [0 => 2, 20 => 3, 60 => 4];     // decisions, by brave
const MCC_SCENE_CARE = 4;                   // points on every decision, for having taken the time
const MCC_SCENE_STATS = 0.6;                // of the points caper_skill() gives for the stat a choice asks for
const MCC_SCENE_HAND = 85;                  // percent of its even share that is in your hands after each decision
const MCC_SCENE_LOOK = ['points' => 4, 'cost' => 10];    // looking the place over first: points on every choice, and percent of the job's brave
const MCC_SCENE_MARK = 4;                   // points off everything after being seen or hurt
const MCC_SCENE_DROP = 25;                  // points of the take lost with a dropped bag
const MCC_SCENE_HEAT = 2;                   // points off for each level of heat past two
const MCC_CAPER_FIND = ['press' => 5, 'scene' => 30];     // times in a thousand that a clean job turns something up
/** Things nobody was looking for: three for each trade. They are kept, not sold. */
const MCC_CAPER_FINDS = [
    'touch' => ['ring' => ['A ring engraved to somebody else', 'For E, who knows. You do not, and it bothers you.'], 'ticket' => ['A pawn ticket, forty years old', 'The shop is a tea room now. They let you look in the cellar.'], 'glove' => ['One white glove', 'Left hand. You have started looking at right hands.']],
    'talk' => ['key' => ['The key to a city', 'Not this one. They were very moved.'], 'letter' => ['A letter meant for your mark', 'She forgives him. He never got it. You posted it, in the end, with the cheque.'], 'medal' => ['A medal for bravery', 'Awarded to the person you said you were.']],
    'locks' => ['bird' => ['A brass canary', 'Wind it, and it sings the tune the burglar alarm used to.'], 'photo' => ['A photograph of your own front door', 'In somebody else\'s safe. Dated last week.'], 'pick' => ['A pick with initials on it', 'Left in a lock in 1911. It still turns.']],
    'wheels' => ['horn' => ['A horn that plays two notes', 'The second one is a question.'], 'map' => ['A road map with one road missing', 'Somebody cut it out, neatly. You have driven round it twice.'], 'plate' => ['Number plate 1', 'Nobody has ever reported it.']],
    'pen' => ['stamp' => ['A stamp for a country that lasted a week', 'You have the stamp. By some arguments, you have the country.'], 'blot' => ['A signature under a blot', 'Hold it to the lamp. It is the mayor\'s. It is under your lease.'], 'nib' => ['The nib of a very old forger', 'It pulls slightly to the left, like the banknotes of 1922.']],
    'muscle' => ['tooth' => ['A gold tooth', 'Handed to you politely, in a clean handkerchief.'], 'glass' => ['A glass eye, blue', 'He said keep it, he has a better one for Sundays.'], 'bell' => ['The bell from round nine', 'It never rang. A good many people would like to know why.']],
    'sea' => ['bottle' => ['A message in a bottle', 'It says: ignore the first bottle.'], 'compass' => ['A compass that points at the bar', 'Tested from both sides of the river.'], 'pearl' => ['A grey pearl', 'From a crate marked nails. It was not on the list, and neither was the diver.']],
    'odd' => ['button' => ['A button from an admiral', 'He is still looking for it. It is in the papers.'], 'spoon' => ['A spoon from every hotel you have been thrown out of', 'It is only the one hotel.'], 'marble' => ['A marble with a city in it', 'You are nearly sure one of the lights just went out.']],
];

/** Which trade a group of crimes is: what staff chose, or what its name sounds like, or odd jobs. $c needs cgNAME and craft. */
function caper_of(array $c): string
{
    if (isset(MCC_CAPER_TRADES[$c['craft'] ?? ''])) {
        return $c['craft'];
    }
    foreach (MCC_CAPER_TRADES as $key => $t) {
        if (preg_match($t['groups'], (string)($c['cgNAME'] ?? '')) === 1 && $key !== 'odd') {
            return $key;
        }
    }
    return 'odd';
}

/** The player's row, its lists read: ['skill' => [trade => points], 'kit' => [trade => wear left], 'finds' => [name => when], 'job' => array or null, 'seq', 'seen' => scenes met lately, 'last' => the crime last tried]. */
function caper_row(int $userid, bool $lock = false): array
{
    global $db;
    if ($lock) {
        $db->run("INSERT IGNORE INTO `v4_craft` (`userid`, `skill`, `kit`, `finds`, `seen`, `job`) VALUES (?, '{}', '{}', '{}', '[]', '')", [$userid]);
    }
    // to look at, the streak comes with it: a page of crimes shows both
    $r = $db->row($lock ? 'SELECT * FROM `v4_craft` WHERE `userid` = ? FOR UPDATE'
        : 'SELECT `c`.*, `s`.`streak`, `s`.`best` FROM (SELECT ? AS `who`) AS `w` LEFT JOIN `v4_craft` AS `c` ON `c`.`userid` = `w`.`who` LEFT JOIN `v4_crime_streak` AS `s` ON `s`.`userid` = `w`.`who`', [$userid]) ?? [];
    $out = ['seq' => (int)($r['seq'] ?? 0), 'streak' => (int)($r['streak'] ?? 0), 'last' => (int)($r['last'] ?? 0)];
    foreach (['skill', 'kit', 'finds', 'seen'] as $k) {
        $out[$k] = json_decode((string)($r[$k] ?? ''), true) ?: [];
    }
    $out['job'] = json_decode((string)($r['job'] ?? ''), true) ?: null;
    $out['life'] = json_decode((string)($r['life'] ?? ''), true) ?: [];         // the old hands, what jobs left behind, and a name: Elders.php, Wake.php
    return $out;
}

/** Write it back. Only with the player's row held. */
function caper_save(int $userid, array $row): void
{
    global $db;
    $db->run('UPDATE `v4_craft` SET `skill` = ?, `kit` = ?, `finds` = ?, `seen` = ?, `job` = ?, `last` = ?, `life` = ?, `seq` = `seq` + 1 WHERE `userid` = ?',
        [json_encode((object)$row['skill']), json_encode((object)$row['kit']), json_encode((object)$row['finds']), json_encode(array_values($row['seen'])), $row['job'] === null ? '' : json_encode($row['job']), (int)($row['last'] ?? 0), empty($row['life']) ? null : json_encode($row['life'], JSON_INVALID_UTF8_SUBSTITUTE), $userid]);
}

// ---- skill. Counted in hundredths of a bar of brave, so an hour's practice is worth the same to anybody.

/** Points it takes to have reached a level. */
function caper_need(int $level): int
{
    return (int)ceil(round(MCC_CAPER_BARS * 100 * ($level / MCC_CAPER_TOP_SKILL) ** 2, 4));
}

function caper_level(int $points): int
{
    $l = (int)floor(MCC_CAPER_TOP_SKILL * sqrt($points / (MCC_CAPER_BARS * 100)));
    return min(MCC_CAPER_TOP_SKILL, $l + (caper_need($l + 1) <= $points ? 1 : 0));
}

/** ['level', 'percent' of the way to the next, 'name']. */
function caper_standing(string $trade, int $points): array
{
    $l = caper_level($points);
    $name = MCC_CAPER_TRADES[$trade]['who'];
    $kind = $l >= 100 ? 'Master' : ($l >= 60 ? 'Expert' : ($l >= 30 ? 'Seasoned' : ($l >= 10 ? 'Working' : 'New')));
    return ['level' => $l, 'percent' => $l >= MCC_CAPER_TOP_SKILL ? 100 : (int)floor(100 * ($points - caper_need($l)) / max(1, caper_need($l + 1) - caper_need($l))), 'name' => $kind . ' ' . lcfirst($name)];
}

/** What a kit costs, by level. */
function caper_kit_price(int $level): int
{
    $bar = (3 + 2 * $level) * (80 + 4 * $level);                 // what a full bar of brave makes: the yardstick at the head of engine/mods/Heist.php
    return max(40, (int)(round($bar * MCC_CAPER_KIT['bars'] * MCC_CAPER_KIT['points'] / 70 * MCC_CAPER_KIT['price'] / 100 / 10) * 10));
}

function caper_usual(string $stat, int $level): float
{
    $was = null;
    foreach (MCC_CAPER_USUAL[$stat] ?? MCC_CAPER_USUAL[''] as $l => $n) {
        if ($level <= $l) {
            return $was === null ? (float)$n : $was[1] * ($n / $was[1]) ** (($level - $was[0]) / ($l - $was[0]));
        }
        $was = [$l, $n];
    }
    return (float)$was[1];
}

/** How one stat compares with what is usual at that level, from -8 to 12: ten times the usual is 12. */
function caper_skill(string $stat, array $who): int
{
    return max(-8, min(12, (int)round(12 * log10(max(1.0, (float)$who[$stat]) / caper_usual($stat, (int)$who['level'])))));
}

/** Points your stats give in a trade. $who has the five stats and level. */
function caper_stats(string $trade, array $who): int
{
    $t = MCC_CAPER_TRADES[$trade];
    if ($t['lead'] === '') {
        return 0;
    }
    $n = (2 * caper_skill($t['lead'], $who) + caper_skill($t['and'], $who)) / 3;
    return max(MCC_CAPER_STATS[0], min(MCC_CAPER_STATS[1], (int)round($n * 0.6)));
}

/** Everything a trade adds to the chance now, in the order to say it: ['stats' => n, 'skill' => , 'kit' => , 'hour' => , 'town' => , 'set' => ]. No query. */
function caper_points(string $trade, array $who, array $row): array
{
    $t = MCC_CAPER_TRADES[$trade];
    $city = (int)$who['location'];
    $out = ['stats' => caper_stats($trade, $who), 'skill' => intdiv(caper_level((int)($row['skill'][$trade] ?? 0)), MCC_CAPER_SKILL), 'kit' => ($row['kit'][$trade] ?? 0) > 0 ? MCC_CAPER_KIT['points'] : 0, 'hour' => 0, 'town' => 0,
        'set' => count(array_intersect_key($row['finds'], MCC_CAPER_FINDS[$trade])) === count(MCC_CAPER_FINDS[$trade]) ? MCC_CAPER_SET : 0];
    if ($t['hour'] !== '' && $city > 0 && !weather_at($city)['off']) {
        $out['hour'] = weather_dark($city) === ($t['hour'] === 'dark') ? MCC_CAPER_HOUR : 0;
        $out['town'] = in_array($t['town'], streets_traits($city), true) ? MCC_CAPER_TOWN : 0;
    }
    return $out;
}

/** Of those who miss, how many (in percent of all) come away with part of it. */
function caper_near(int $chance): float
{
    return $chance > 0 ? min(MCC_CAPER_NEAR, 100 - $chance) / 2 : 0.0;
}

/**
 * Settle what a job leaves behind it: skill, wear on the kit, perhaps a find. Changes $row (from caper_row(), locked) and
 * returns ['up' => a level just reached or 0, 'find' => key or '', 'trade']. $bar is the job's share of a full bar of brave.
 */
function caper_learn(array &$row, string $trade, float $bar, string $how, int $find): array
{
    $was = caper_level((int)($row['skill'][$trade] ?? 0));
    $row['skill'][$trade] = min(caper_need(MCC_CAPER_TOP_SKILL), (int)($row['skill'][$trade] ?? 0) + max(1, (int)round($bar * MCC_CAPER_TEACHES[$how])));
    if (($row['kit'][$trade] ?? 0) > 0) {
        $row['kit'][$trade] = max(0, $row['kit'][$trade] - max(1, (int)round($bar * 100)));
    }
    $now = caper_level($row['skill'][$trade]);
    $got = '';
    $left = array_keys(array_diff_key(MCC_CAPER_FINDS[$trade], $row['finds']));
    if ($left && $find > 0 && random_int(1, 1000) <= $find * ($now >= 75 ? 2 : 1)) {
        $got = $left[random_int(0, count($left) - 1)];
        $row['finds'][$got] = time();
    }
    return ['up' => $now > $was ? $now : 0, 'find' => $got, 'trade' => $trade];
}

/** Lose some health to a job, never the last of it. Returns how much. */
function caper_hurt(int $userid, array $me, int $level): int
{
    global $db;
    $n = min((int)$me['hp'] - 1, max(1, (int)round((int)$me['maxhp'] * MCC_CAPER_HURT / 100 / ($level >= 50 ? 2 : 1))));
    if ($n <= 0) {
        return 0;
    }
    $db->exec('UPDATE `users` SET `hp` = `hp` - ? WHERE `userid` = ?', [$n, $userid]);
    return $n;
}

/** Which way a near thing goes wrong, in this trade. */
function caper_mishap(string $trade): string
{
    $bag = ['muscle' => ['hurt', 'hurt', 'drop', 'seen'], 'pen' => ['seen', 'seen', 'drop'], 'talk' => ['seen', 'seen', 'drop'], 'sea' => ['drop', 'drop', 'hurt', 'seen']][$trade] ?? ['drop', 'seen', 'hurt'];
    return $bag[random_int(0, count($bag) - 1)];
}

/** What is said after a job about what it taught and turned up. HTML. */
function caper_after(array $learned): string
{
    $t = MCC_CAPER_TRADES[$learned['trade']];
    $f = $learned['find'] !== '' ? MCC_CAPER_FINDS[$learned['trade']][$learned['find']] : null;
    return ($learned['up'] > 0 ? " <b>{$t['name']}: level {$learned['up']}.</b>" . (isset(MCC_CAPER_MARKS[$learned['up']]) ? ' ' . MCC_CAPER_MARKS[$learned['up']] . '.' : '') : '')
        . ($f !== null ? ' <b>And in your pocket, later: ' . e(lcfirst($f[0])) . '.</b> ' . e($f[1]) : '') . ($learned['more'] ?? '');
}

/** Buy a kit. Null, or why not. A new one takes the place of what is left of the old. */
function caper_buy(int $userid, string $trade): ?string
{
    global $db;
    if (!isset(MCC_CAPER_TRADES[$trade])) {
        return 'Nobody sells that.';
    }
    $why = 'You cannot pay for it.';
    $db->attempt(function () use ($db, $userid, $trade, &$why): bool {
        $me = $db->row('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $row = caper_row($userid, true);
        if (($row['kit'][$trade] ?? 0) > MCC_CAPER_KIT['bars'] * 50) {
            $why = 'Yours has plenty of work left in it.';
            return false;
        }
        $price = caper_kit_price((int)$me['level']);
        if (!wallet_take($userid, 'money', $price)) {
            $why = 'You need ' . money_formatter($price) . ' on you.';
            return false;
        }
        $row['kit'][$trade] = MCC_CAPER_KIT['bars'] * 100;
        caper_save($userid, $row);
        $why = null;
        return true;
    });
    return $why;
}

/** One line for a profile or a menu: their best trade, or ''. One query. */
function caper_badge(int $userid): string
{
    $s = caper_best(caper_row($userid)['skill']);
    return $s === null ? '' : "{$s['name']}, level {$s['level']}";
}

/** The trade somebody is best at, as caper_standing() gives it, or null for a beginner at all of them. */
function caper_best(array $skill): ?array
{
    arsort($skill);
    $best = (string)array_key_first($skill);
    return !isset(MCC_CAPER_TRADES[$best]) || caper_level((int)$skill[$best]) < 1 ? null : caper_standing($best, (int)$skill[$best]);
}
