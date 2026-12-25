<?php
declare(strict_types=1);

/**
 * LMCodes: funny money. A plate, a press in a cellar, and notes that are not quite.
 *
 * ALL OF IT IS MADE UP: the bank, the Founder on the note, the paper that comes by the sheet, the twelve things to look at.
 * There is nothing here about how a real note is made, or is told from a false one, and nothing of the sort may be added.
 *
 * THE NOTES ARE A NUMBER in v4_funny.notes, and that is the only place they are. They are not money, not an item, and
 * there is no function that hands them to another player, so they cannot be sent, traded, sold, banked or put in a gang's
 * vault. The one way they become money is funny_pass(), which can always go wrong.
 *
 * THE GAME. Somebody cuts a plate (funny_plate). Its proof has three things wrong with it, to be found by eye
 * (funny_proof). Plates wear with use and go out of date with time. A run takes hours. Then the notes have to be passed,
 * three times a day, in places where somebody looks closely or does not: funny_watch() says how closely, the page only
 * shows the signs of it, and every sign is honest. How many at once is the other half of the judgement.
 *
 * THE CITY FILLS UP. Every note passed is about in that city (v4_funny_city) until it is found out, half of them in a day.
 * The more there are, the less one buys and the closer everybody looks: so everybody's greed is everybody's trouble, and
 * another city is worth the fare. Each city has a printer of its own as well (funny_others), who comes and goes by the date.
 *
 * SOME OF IT COMES BACK. Now and then somebody who has bought things in a shop finds an odd note in the change: at most one
 * a day, three at a time, none below FUNNY_STRAY_LEVEL, and never worth more than FUNNY_FACE percent of a day. Three in
 * four are false. They can look at it, spend it, or hand it in.
 *
 * WHAT IT IS WORTH. tests/v4/dirt_money.php plays three months of it with these functions. Net of plates, paper and what is
 * lost, a careful player with every pass of every day clears about 3% of an ordinary day at a level,
 * and one who takes no notice of the signs about half of that. It is a sideline.
 */
const FUNNY_DOOR = 5;                      // the level at which anybody will cut you a plate
const FUNNY_FACE = 0.45;                   // what one note spends for, in percent of an ordinary day at your level
const FUNNY_HANDS = [                      // who cuts the plate: [name, how good, price in percent of a day, from which level, about them]
    'mott' => ['Cyprian Mott', 54, 6, 5, 'Did wedding invitations for thirty years. Everything he cuts looks as if it would be delighted if you could come.'],
    'abel' => ['The Sisters Abel', 69, 15, 10, 'One cuts and one criticises. They have not agreed since the coronation, and it shows, in a good way.'],
    'hollis' => ['Old Hollis', 82, 32, 18, 'Has cut four plates in his life. Goes blind for a week after each one, he says, and charges for the week.'],
];
const FUNNY_AGE = 1.2;                     // points a plate loses in a day: the banks learn it
const FUNNY_WEAR = 12;                     // notes for a point of wear
const FUNNY_PROOF = [5, -2];               // points for each thing found, and for each thing that was right all along
const FUNNY_FLAWS = 3;
const FUNNY_RUNS = [12 => 2, 24 => 4, 36 => 6];      // notes => hours, taking care
const FUNNY_BRISK = [0.5, 10];             // times as long in a hurry, and the points that costs
const FUNNY_PAPER = [20, 1.4];             // sheets in a parcel, and what one costs in notes' worth. A sheet makes a note
const FUNNY_SHELF = 72;                    // notes, and sheets, there is room for
const FUNNY_MOVE = 1.5;                    // percent of a day, to have the press carried to another city
const FUNNY_PASSES = 3;                    // a day, each at a different counter
const FUNNY_SIZES = ['a few' => 3, 'a fold' => 7, 'a roll' => 12];
const FUNNY_CHANCE = [90, 8.5, 1.9, 0.6];  // at best; less for each step of watching; less for each note over three; for each point of quality over 65
const FUNNY_BOUNDS = [6, 92];              // it can always go wrong
const FUNNY_CROWD = 150;                   // this many notes about, and one buys half
const FUNNY_SEEN = 45;                     // this many, and everybody looks one step closer
const FUNNY_HALF = 86400;                  // seconds for half of them to be found out
const FUNNY_HARD = [18, 9];                // percent of failures that end badly, and more for each step of watching
const FUNNY_HEAT = [2, 8];                 // points: handed back, and caught
const FUNNY_RAID = 30;                     // percent, that they follow you home when you are caught in the city your press is in
const FUNNY_NOTED = 12;                    // percent, that somebody in the shop has a good memory (dirt_note)
const FUNNY_STRAY_LEVEL = 6;
const FUNNY_STRAYS = 3;                    // odd notes one can be stuck with at once
const FUNNY_STRAY_ODDS = 30;               // percent, for each of the few people asked each hour
/** Counters: [name, what is bought there, who looks, share of the note's worth that comes back as money, steps closer they look, most notes at once] */
const FUNNY_PLACES = [
    'grocer' => ['The corner grocer', 'Tins, to be sold on from a barrow', 'the grocer', 0.9, 0, 7],
    'stall' => ['A market stall', 'Socks. A great many socks', 'the stallholder', 0.85, -1, 7],
    'cage' => ['The casino cage', 'Chips, a drink, and the chips back again', 'the cashier', 1.05, 1, 12],
    'docks' => ['The pay hut on the docks', 'Other men\'s Friday envelopes, at a discount', 'the paymaster', 0.8, -1, 12],
    'ticket' => ['The station window', 'Two singles to anywhere, and a refund', 'the clerk', 0.95, 0, 7],
    'folk' => ['', 'A thing or two they had been meaning to sell', '', 0.9, 0, 7],
];
/** What can be seen from the door, by how closely they look today, 1 to 5. {w} is who looks. All of it is true. At least as many of each as there are counters, so that no two need the same. */
const FUNNY_SIGNS = [
    1 => ['{w} is telling a story, with both hands.', 'There is a queue out of the door, and {w} is counting change by feel.', '{w} has left a nephew in charge, and the nephew is in love.', 'The lamp over the till has gone, and nobody has gone for another.',
        '{w} is asleep, sitting up, with one hand out for the money.', '{w} is writing a letter, and it is not to a relation.', 'There is a kitten in the till, and {w} is working round it.'],
    2 => ['{w} is reading the racing page, and looks up between horses.', 'It is busy enough. {w} says "Next" without looking who is.', '{w} is whistling. People who whistle are not counting.', 'The till is open, and has been since you got here.',
        '{w} is having a long argument about a football match, and winning.', '{w} is eating a pie, which takes one hand and most of the attention.', '{w} drops the notes in a drawer, and will sort them out tonight.'],
    3 => ['{w} looks at each note, front and back, as one looks at a baby.', 'It is quiet, and {w} is polishing something that was clean.', '{w} turns notes the same way up before they go in the till.', 'A card by the till says "Large notes by arrangement".',
        '{w} counts everything twice, and moves the lips both times.', '{w} says good day, and then looks at your shoes.', 'The lamp over the till is new, and somebody has cleaned the glass.'],
    4 => ['{w} has borrowed a pair of spectacles, and is getting on well with them.', 'There is a second person behind the counter, who does not serve.', 'There is a false note pinned to the wall, with a rude word under it.', '{w} snaps each note by the ear, and listens to it.',
        '{w} takes each note to the window before saying thank you.', '{w} rubs a corner of every note with a wet thumb, and then looks at the thumb.', 'Somebody ahead of you is being asked, very politely, where they got it.'],
    5 => ['{w} has a list of numbers by the till, and is reading it for the second time.', 'A man from the bank is leaning on the counter, eating {w}\'s biscuits.', '{w} has a lens on a string, and yesterday\'s takings under it.', 'A constable is choosing a birthday card. He has been choosing it for an hour.',
        '{w} has a real note in a frame, and holds each of the others up beside it.', '{w} is writing down who paid with what, and asking how it is spelled.', 'There is a bell under the counter, and {w} has one foot on it.'],
];
/** The twelve things to look at on a note: key => [name, what it ought to be]. Where they are is in FunnyArt.php. */
const FUNNY_TELLS = ['bird' => ['The bird', 'It looks in, towards the money'], 'number' => ['The number, top right', 'The same as the one at the bottom left'], 'founder' => ['The Founder\'s moustache', 'It turns up'], 'buttons' => ['The Founder\'s coat', 'Three buttons'],
    'bridge' => ['The bridge', 'Four arches'], 'lamps' => ['The lamps on the bridge', 'Three lamps'], 'moon' => ['The moon', 'A new one'], 'clock' => ['The clock', 'Ten past ten'],
    'motto' => ['The motto', 'WORTH IT IF YOU THINK SO'], 'seal' => ['The seal', 'A star with six points'], 'sign' => ['The cashier\'s name', 'Underlined, twice'], 'boat' => ['The boat', 'It has a sail up']];

/** What one note spends for, for somebody at this level. */
function funny_face(int $level): int
{
    return dirt_sum(FUNNY_FACE, min(60, $level));
}

/** A share of a day for the prices here: paid at your own level, which is where the notes are spent. */
function funny_price(float $percent, int $level): int
{
    return dirt_sum($percent, min(60, $level));
}

// ---------------------------------------------------------------- the city

/** Notes about in a city from the printer who is always somewhere: goes by the date, a new number every three days. */
function funny_others(int $city, int $now): int
{
    return [0, 0, 10, 22, 40, 64][souls_dice("funny|{$city}|" . intdiv($now, 3 * 86400))(0, 5)];
}

/** How many false notes are about in a city now. One query, kept for the page. */
function funny_about(int $city, ?int $now = null): float
{
    global $db;
    $now ??= time();
    $r = $db->row('SELECT `about`, `at` FROM `v4_funny_city` WHERE `city` = ?', [$city]);
    return funny_others($city, $now) + ($r === null ? 0 : funny_left((int)$r['about'] / 100, $now - (int)$r['at']));
}

function funny_left(float $about, int $seconds): float
{
    return $about * 0.5 ** (max(0, $seconds) / FUNNY_HALF);
}

function funny_about_add(int $city, int $n, int $now): void
{
    global $db;
    $db->exec('INSERT INTO `v4_funny_city` (`city`, `about`, `at`) VALUES (?, 0, ?) ON DUPLICATE KEY UPDATE `city` = `city`', [$city, $now]);
    $r = $db->row('SELECT `about`, `at` FROM `v4_funny_city` WHERE `city` = ? FOR UPDATE', [$city]);
    $db->exec('UPDATE `v4_funny_city` SET `about` = ?, `at` = ? WHERE `city` = ?', [(int)round(100 * (funny_left((int)$r['about'] / 100, $now - (int)$r['at']) + $n)), $now, $city]);
}

/** What a note is worth with this many about, as a share of 1. */
function funny_rate(float $about): float
{
    return 1 / (1 + $about / FUNNY_CROWD);
}

/** How many are about, in words. */
function funny_word(float $about): string
{
    return match (true) {
        $about < 8 => 'Hardly any about', $about < 30 => 'A few about', $about < 60 => 'People have started to look', $about < 110 => 'Every shop has had one', default => 'Nobody trusts a note'
    };
}

/** How closely they look at a counter now, 1 to 5. It changes at noon and at midnight. */
function funny_watch(string $place, int $city, float $about, bool $busy, ?int $now = null): int
{
    $now ??= time();
    $day = [1, 1, 2, 2, 2, 3, 3, 3, 4, 5][souls_dice("till|{$place}|{$city}|" . date('Y-m-d A', $now))(0, 9)];
    return max(1, min(5, $day + FUNNY_PLACES[$place][4] + min(2, (int)floor($about / FUNNY_SEEN)) - ($busy ? 1 : 0)));
}

/** Percent, that a number of notes of this quality is taken by somebody who looks this closely. */
function funny_chance(int $watch, int $n, float $quality): int
{
    [$best, $look, $each, $good] = FUNNY_CHANCE;
    return (int)round(max(FUNNY_BOUNDS[0], min(FUNNY_BOUNDS[1], $best - $look * ($watch - 1) - $each * max(0, $n - 3) + $good * ($quality - 65))));
}

/** Percent of failures that end badly. */
function funny_hard(int $watch): int
{
    return FUNNY_HARD[0] + FUNNY_HARD[1] * ($watch - 1);
}

/** What a plate is good for now. */
function funny_quality(array $f, ?int $now = null): float
{
    return max(10, $f['quality'] - FUNNY_AGE * max(0, ($now ?? time()) - $f['cut_at']) / 86400);
}

/** The same in words. */
function funny_quality_word(float $q): string
{
    return match (true) {
        $q >= 82 => 'It would fool the Founder', $q >= 70 => 'It would fool a bank clerk, before lunch', $q >= 58 => 'It would fool a barman', $q >= 45 => 'It would fool a barman who likes you', default => 'It would not fool the barman\'s dog'
    };
}

/**
 * The counters of a city as they are now: place => ['name', 'buys', 'who', 'share', 'most', 'watch', 'sign', 'resident'].
 * Two queries: who of the residents is selling something today, and whether everybody is out looking for somebody else.
 */
function funny_places(int $city, float $about, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $busy = (wanted_current()['status'] ?? '') === 'open';                                      // with one of the Most Wanted loose, nobody is thinking about banknotes
    $folk = resident_locals($city, date('Y-m-d', $now), 60);
    $lines = array_map(function (int $watch) use ($city, $now): array {                          // each watch's lines in the order of the half day...
        $all = FUNNY_SIGNS[$watch];
        $dice = souls_dice("sign|{$watch}|{$city}|" . date('Y-m-d A', $now));
        for ($i = count($all) - 1; $i > 0; $i--) {
            $j = $dice(0, $i);
            [$all[$i], $all[$j]] = [$all[$j], $all[$i]];
        }
        return $all;
    }, array_combine(range(1, 5), range(1, 5)));
    $nth = array_flip(array_keys(FUNNY_PLACES));                                                 // ...and each counter has its own place in it, whatever the others are doing
    $out = [];
    foreach (FUNNY_PLACES as $k => [$name, $buys, $who, $share, , $most]) {
        if (($k === 'docks' && !isset(port_cities()[$city])) || ($k === 'cage' && isset(city_shut()['casino'])) || ($k === 'folk' && !$folk)) {
            continue;
        }
        $r = 0;
        if ($k === 'folk') {
            $one = $folk[souls_dice("folk|{$city}|" . date('Y-m-d', $now))(0, count($folk) - 1)];
            [$r, $name, $who] = [(int)$one['userid'], $one['username'], resident_plain($one['username'])];
        }
        $watch = funny_watch($k, $city, $about, $busy, $now);
        $sign = $lines[$watch][$nth[$k] % count($lines[$watch])];
        $out[$k] = ['name' => $name, 'buys' => $buys, 'who' => $who, 'share' => $share, 'most' => $most, 'watch' => $watch, 'sign' => ucfirst(str_replace('{w}', $who, $sign)), 'resident' => $r];
    }
    return $out;
}

// ---------------------------------------------------------------- the player's own

/** A player's plate, press and notes, with today's counts. $lock inside a transaction only. */
function funny_get(int $userid, bool $lock = false): array
{
    global $db;
    if ($lock) {
        $db->exec('INSERT IGNORE INTO `v4_funny` (`userid`) VALUES (?)', [$userid]);
    }
    $f = $db->row('SELECT * FROM `v4_funny` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid])
        ?? ['userid' => $userid, 'hand' => '', 'quality' => 0, 'cut_at' => 0, 'seed' => 0, 'proofed' => 0, 'city' => 0, 'paper' => 0, 'run_n' => 0, 'run_quality' => 0, 'run_at' => 0, 'run_due' => 0, 'notes' => 0, 'notes_quality' => 0,
            'strays' => '[]', 'stray_day' => '', 'day' => '', 'passes' => '{}', 'last_at' => 0, 'last_city' => 0, 'passed' => 0, 'made' => 0, 'caught' => 0];
    foreach (['quality', 'cut_at', 'seed', 'proofed', 'city', 'paper', 'run_n', 'run_quality', 'run_at', 'run_due', 'notes', 'notes_quality', 'last_at', 'last_city', 'passed', 'made', 'caught'] as $k) {
        $f[$k] = (int)$f[$k];
    }
    $f['strays'] = json_decode((string)$f['strays'], true) ?: [];
    $f['passes'] = $f['day'] === date('Y-m-d') ? (json_decode((string)$f['passes'], true) ?: []) : [];
    return $f;
}

function funny_set(int $userid, array $set): void
{
    global $db;
    foreach (['strays', 'passes'] as $k) {
        if (isset($set[$k])) {
            $set[$k] = json_encode($set[$k], $k === 'passes' ? JSON_FORCE_OBJECT : 0);
        }
    }
    $db->exec('UPDATE `v4_funny` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `userid` = ?', [...array_values($set), $userid]);
}

/** As dirt_do(), with the player's funny money in place of their dirt: work(array $u, array $f, array &$later). */
function funny_do(int $userid, callable $work): array|string
{
    return dirt_do($userid, function (array $u, array $me, array &$later) use ($userid, $work): array|string {
        return $work($u, funny_get($userid, true), $later);
    });
}

/** Leave paper by somebody's press. Whatever there is no room for is lost. Their row in users must be locked. */
function funny_paper_add(int $userid, int $sheets): void
{
    funny_set($userid, ['paper' => min(FUNNY_SHELF, funny_get($userid, true)['paper'] + $sheets)]);
}

/** Have a plate cut. It starts a press here; an old plate is melted down for it. */
function funny_plate(int $userid, string $hand): array|string
{
    return funny_do($userid, function (array $u, array $f) use ($userid, $hand): array|string {
        $h = FUNNY_HANDS[$hand] ?? null;
        $why = match (true) {
            $h === null => 'There is nobody of that name.',
            (int)$u['level'] < max(FUNNY_DOOR, $h[3]) => "{$h[0]} will not talk to anybody under level {$h[3]}.",
            $f['run_n'] > 0 => 'There is a run on the press. Let it finish.',
            !wallet_take($userid, 'money', funny_price($h[2], (int)$u['level'])) => 'It is ' . money_formatter(funny_price($h[2], (int)$u['level'])) . ', before the first line is cut.',
            default => null,
        };
        if ($why !== null) {
            return $why;
        }
        funny_set($userid, ['hand' => $hand, 'quality' => $h[1] + random_int(-3, 3), 'cut_at' => time(), 'seed' => random_int(1, 2000000000), 'proofed' => 0, 'city' => (int)$u['location']]);
        return ['money' => -funny_price($h[2], (int)$u['level']), 'name' => $h[0]];
    });
}

/** What a page calls the note or plate with this number. What is wrong with it is worked out from the number, so that is never shown. */
function funny_tag(int $seed): int
{
    global $_CONFIG;
    return (int)hexdec(substr(hash_hmac('sha256', "funny|{$seed}", (string)($_CONFIG['code'] ?? '')), 0, 7));
}

/** Which of these odd notes is meant by what a form sent: what the page calls it, or its number, as a page opened before that still does. */
function funny_which(array $strays, int $k): int|false
{
    foreach ($strays as $i => $s) {
        if ($k === funny_tag((int)$s['k']) || $k === (int)$s['k']) {
            return $i;
        }
    }
    return false;
}

/** The things that are wrong with a note that has $n of them, by its number. */
function funny_wrong(int $seed, int $n): array
{
    $keys = array_keys(FUNNY_TELLS);
    $dice = souls_dice("tell|{$seed}");
    for ($i = 0; $i < $n; $i++) {
        $j = $dice($i, count($keys) - 1);
        [$keys[$i], $keys[$j]] = [$keys[$j], $keys[$i]];
    }
    return array_slice($keys, 0, $n);
}

/** Mark what is wrong with the proof, once for each plate. $marks is a list of FUNNY_TELLS. */
function funny_proof(int $userid, array $marks): array|string
{
    return funny_do($userid, function (array $u, array $f) use ($userid, $marks): array|string {
        $marks = array_values(array_unique(array_filter($marks, fn ($m): bool => is_string($m) && isset(FUNNY_TELLS[$m]))));
        if ($f['quality'] === 0 || $f['proofed'] > 0) {
            return $f['quality'] === 0 ? 'You have no plate.' : 'It has been corrected once. You cannot scrape copper for ever.';
        }
        if (!$marks || count($marks) > FUNNY_FLAWS) {
            return 'Mark one to ' . FUNNY_FLAWS . ' things. There are ' . FUNNY_FLAWS . ' wrong.';
        }
        $wrong = funny_wrong($f['seed'], FUNNY_FLAWS);
        $right = count(array_intersect($marks, $wrong));
        $by = $right * FUNNY_PROOF[0] + (count($marks) - $right) * FUNNY_PROOF[1];
        funny_set($userid, ['proofed' => 1, 'quality' => max(20, min(97, $f['quality'] + $by))]);
        return ['right' => $right, 'by' => $by, 'missed' => array_values(array_diff($wrong, $marks))];
    });
}

function funny_paper_price(int $level): int
{
    return (int)round(funny_face($level) * FUNNY_PAPER[1]);
}

function funny_paper_buy(int $userid): array|string
{
    return funny_do($userid, function (array $u, array $f) use ($userid): array|string {
        $why = match (true) {
            $f['quality'] === 0 => 'What would you do with it? You have no plate.',
            $f['paper'] + FUNNY_PAPER[0] > FUNNY_SHELF => 'There is no room for more. It has to be kept flat, and dry, and unexplained.',
            !wallet_take($userid, 'money', funny_paper_price((int)$u['level'])) => 'A parcel is ' . money_formatter(funny_paper_price((int)$u['level'])) . '.',
            default => null,
        };
        if ($why !== null) {
            return $why;
        }
        funny_set($userid, ['paper' => $f['paper'] + FUNNY_PAPER[0]]);
        return ['money' => -funny_paper_price((int)$u['level'])];
    });
}

/** Start a run. */
function funny_run(int $userid, int $n, bool $brisk): array|string
{
    return funny_do($userid, function (array $u, array $f) use ($userid, $n, $brisk): array|string {
        $why = match (true) {
            !isset(FUNNY_RUNS[$n]) => 'The press does twelve at a time, up to thirty-six.',
            $f['quality'] === 0 => 'You have no plate.',
            $f['run_n'] > 0 => 'It is running already.',
            (int)$u['location'] !== $f['city'] => 'Your press is in ' . city_name($f['city']) . '.',
            (int)$u['jail'] > 0 || (int)$u['hospital'] > 0 => 'Not from in here.',
            $f['paper'] < $n => "That takes {$n} sheets, and you have {$f['paper']}.",
            $f['notes'] + $n > FUNNY_SHELF => 'You could not hide that many. ' . FUNNY_SHELF . ' is all the loose floorboard there is.',
            default => null,
        };
        if ($why !== null) {
            return $why;
        }
        $now = time();
        $hours = FUNNY_RUNS[$n] * ($brisk ? FUNNY_BRISK[0] : 1);
        $q = (int)round(max(10, funny_quality($f, $now) - ($brisk ? FUNNY_BRISK[1] : 0)));
        funny_set($userid, ['paper' => $f['paper'] - $n, 'run_n' => $n, 'run_quality' => $q, 'run_at' => $now, 'run_due' => $now + (int)round($hours * 3600), 'told' => 0, 'quality' => max(12, $f['quality'] - intdiv($n, FUNNY_WEAR))]);
        dirt_due($now + (int)round($hours * 3600));
        return ['n' => $n, 'due' => $now + (int)round($hours * 3600)];
    });
}

/** Take a finished run off the line. */
function funny_collect(int $userid): array|string
{
    return funny_do($userid, function (array $u, array $f) use ($userid): array|string {
        $why = match (true) {
            $f['run_n'] === 0 => 'There is nothing on the press.',
            $f['run_due'] > time() => 'The ink is wet.',
            (int)$u['location'] !== $f['city'] => 'They are hanging in a cellar in ' . city_name($f['city']) . '.',
            default => null,
        };
        if ($why !== null) {
            return $why;
        }
        $all = $f['notes'] + $f['run_n'];
        funny_set($userid, ['notes' => min(FUNNY_SHELF, $all), 'notes_quality' => (int)round(($f['notes'] * $f['notes_quality'] + $f['run_n'] * $f['run_quality']) / $all), 'run_n' => 0, 'run_due' => 0, 'told' => 1]);
        return ['n' => $f['run_n'], 'quality' => $f['run_quality']];
    });
}

/** Have the press carried to the city you are in, or melt the plate and have done with it. */
function funny_move(int $userid, bool $melt): array|string
{
    return funny_do($userid, function (array $u, array $f) use ($userid, $melt): array|string {
        $price = funny_price(FUNNY_MOVE, (int)$u['level']);
        $why = match (true) {
            $f['quality'] === 0 => 'You have no plate.',
            $f['run_n'] > 0 => 'Not with a run on it.',
            $melt => null,
            $f['city'] === (int)$u['location'] => 'It is here.',
            !wallet_take($userid, 'money', $price) => 'Four men, a van, and no questions: ' . money_formatter($price) . '.',
            default => null,
        };
        if ($why !== null) {
            return $why;
        }
        funny_set($userid, $melt ? ['quality' => 0, 'hand' => '', 'cut_at' => 0, 'proofed' => 0] : ['city' => (int)$u['location']]);
        return ['money' => $melt ? 0 : -$price, 'melt' => $melt];
    });
}

// ---------------------------------------------------------------- passing them

/** Try to pass some at a counter. $sign is the sign the page showed, so that nobody is caught by a watch that changed behind their back. */
function funny_pass(int $userid, string $place, int $n, string $sign): array|string
{
    $here = (int)($GLOBALS['ir']['location'] ?? 0);
    $about = funny_about($here);
    $places = funny_places($here, $about);
    $p = $places[$place] ?? null;
    return funny_do($userid, function (array $u, array $f, array &$later) use ($userid, $place, $n, $sign, $here, $about, $p): array|string {
        $why = match (true) {
            $p === null || (int)$u['location'] !== $here => 'There is no such counter here.',
            (int)$u['jail'] > 0 || (int)$u['hospital'] > 0 => 'Not from in here.',
            funny_sign_key($p) !== $sign => 'Something has changed in there since you looked. Look again.',
            !in_array($n, FUNNY_SIZES, true) || $n > $p['most'] => 'Not that many, not there.',
            $f['notes'] < $n => 'You do not have that many.',
            isset($f['passes'][$place]) => 'You have been in there today. They would remember the hat.',
            count($f['passes']) >= FUNNY_PASSES => FUNNY_PASSES . ' counters a day. After that your hands start to look guilty.',
            default => null,
        };
        if ($why !== null) {
            return $why;
        }
        $now = time();
        $level = (int)$u['level'];
        $set = ['day' => date('Y-m-d'), 'last_at' => $now, 'last_city' => $here];
        $r = ['n' => $n, 'who' => $p['who'], 'resident' => $p['resident'], 'place' => $place];
        if (random_int(1, 100) <= funny_chance($p['watch'], $n, $f['notes_quality'])) {
            $pay = max(1, (int)round($n * funny_face($level) * funny_rate($about) * $p['share']));
            wallet_give($userid, 'money', $pay);
            funny_about_add($here, $n, $now);
            funny_set($userid, $set + ['notes' => $f['notes'] - $n, 'passes' => $f['passes'] + [$place => 1], 'passed' => $f['passed'] + $n, 'made' => $f['made'] + $pay]);
            if (random_int(1, 100) <= FUNNY_NOTED) {
                $souls = array_keys(souls_here($here));
                $npc = $p['resident'] > 0 ? "r{$p['resident']}" : ($souls ? $souls[random_int(0, count($souls) - 1)] : '');
                $later[] = fn () => $npc !== '' && dirt_note($userid, 'pass', intdiv($now, 86400), $here, $npc);
            }
            return $r + ['state' => 'passed', 'money' => $pay];
        }
        if (random_int(1, 100) > funny_hard($p['watch'])) {
            $lost = max(1, intdiv($n, 3));
            funny_set($userid, $set + ['notes' => $f['notes'] - $lost, 'passes' => $f['passes'] + [$place => 2]]);
            $later[] = fn () => heat_add($userid, FUNNY_HEAT[0], 'were handed a note back, with a look');
            return $r + ['state' => 'back', 'lost' => $lost];
        }
        $home = $f['quality'] > 0 && $f['city'] === $here && random_int(1, 100) <= FUNNY_RAID;
        $left = $f['notes'] - $n;
        funny_set($userid, $set + ['notes' => $home ? intdiv($left, 2) : $left, 'passes' => $f['passes'] + [$place => 3], 'caught' => $f['caught'] + 1] + ($home ? ['run_n' => 0, 'run_due' => 0, 'told' => 1, 'quality' => max(12, $f['quality'] - 12)] : []));
        $later[] = function () use ($userid, $level): void {
            global $db;
            $heat = heat_add($userid, FUNNY_HEAT[1], 'were caught at a till with a note that smelled of glue');
            if ($heat >= MCC_LAW_HEAT) {                                     // they knew the face already
                $jail = arrest_minutes(4 + intdiv($level, 5), $userid, 2);
                $db->exec('UPDATE `users` SET `jail` = GREATEST(`jail`, ?), `jail_reason` = ? WHERE `userid` = ?', [$jail, 'Funny money', $userid]);
                law_arrest($userid, $heat, 'paid for something small with something false', false);
                heat_cool($userid, MCC_HEAT_JAIL);
                $GLOBALS['mcc_funny_jail'] = $jail;
            }
        };
        if ($p['resident'] > 0) {
            $later[] = fn () => resident_bond($p['resident'], $userid, -2, 'late');
        }
        return $r + ['state' => 'caught', 'lost' => $home ? $f['notes'] - intdiv($left, 2) : $n, 'home' => $home];
    });
}

/** Which state of a counter a button was drawn for. */
function funny_sign_key(array $p): string
{
    return substr(md5($p['sign'] . $p['watch'] . $p['resident']), 0, 8);
}

// ---------------------------------------------------------------- the odd note in the change

/**
 * Once an hour (dirt_tick): a few people who have just been shopping where there are notes about find an odd one in their
 * change. It takes the place of a real one, so it costs what it says, once a day at most. Nothing is asked of the shop's page.
 */
function funny_change(int $now): int
{
    global $db, $set;
    $n = 0;
    $odds = (int)($set['engine_funny_odds'] ?? FUNNY_STRAY_ODDS);            // a row in settings, for the tests: no page writes it
    $top = (int)$db->value('SELECT MAX(`ibID`) FROM `itembuylogs`', [], 0);
    foreach ($db->all('SELECT DISTINCT `u`.`userid` FROM `itembuylogs` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`ibUSER` WHERE `l`.`ibID` > ? AND `l`.`ibTIME` > ? AND `u`.`laston` > ? AND `u`.`level` >= ? AND `u`.`user_level` = 1
            AND `u`.`signedup` < ? LIMIT 20', [$top - 400, $now - 7200, $now - 3600, FUNNY_STRAY_LEVEL, $now - DIRT_NEW_DAYS * 86400]) as $r) {
        dirt_quietly(function () use ($r, $odds, &$n): void {
            $n += random_int(1, 100) <= $odds && funny_stray((int)$r['userid']) ? 1 : 0;
        });
    }
    return $n;
}

/** Give one player an odd note. False if they have had one today, hold enough, are not in a place that has any, or have no change to get. */
function funny_stray(int $userid): bool
{
    return is_array(funny_do($userid, function (array $u, array $f, array &$later) use ($userid): array|string {
        $face = funny_face((int)$u['level']);
        if ((int)$u['level'] < FUNNY_STRAY_LEVEL || $f['stray_day'] === date('Y-m-d') || count($f['strays']) >= FUNNY_STRAYS || funny_about((int)$u['location']) < 5 || (int)$u['money'] < 10 * $face || !wallet_take($userid, 'money', $face)) {
            return 'Not today.';
        }
        $f['strays'][] = ['k' => random_int(1, 2000000000), 'f' => random_int(1, 4) <= 3 ? 1 : 0, 'v' => $face, 'l' => 0, 'at' => time()];
        funny_set($userid, ['strays' => $f['strays'], 'stray_day' => date('Y-m-d')]);
        $later[] = fn () => event_add($userid, 'There is an odd-looking note in your change: ' . money_formatter($face) . ", if it is real. <a href='funny.php?at=change'>Look at it under the lamp</a>");
        return ['ok' => true];
    }));
}

/** The things wrong with an odd note: two if it is false, none if it is not. */
function funny_stray_wrong(array $s): array
{
    return $s['f'] === 1 ? funny_wrong($s['k'], 2) : [];
}

/** Look closely at one, once. $marks is what looks wrong; none at all says that it is good. */
function funny_look(int $userid, int $k, array $marks): array|string
{
    return funny_do($userid, function (array $u, array $f) use ($userid, $k, $marks): array|string {
        $i = funny_which($f['strays'], $k);
        $marks = array_values(array_unique(array_filter($marks, fn ($m): bool => is_string($m) && isset(FUNNY_TELLS[$m]))));
        if ($i === false || $f['strays'][$i]['l'] > 0) {
            return $i === false ? 'You do not have that one.' : 'You have looked at it. It looks like a note now, the way a word does when you say it too often.';
        }
        if (count($marks) > 2) {
            return 'Mark two things at most, or none if you think it is good.';
        }
        $wrong = funny_stray_wrong($f['strays'][$i]);
        $right = count($marks) === count($wrong) && !array_diff($marks, $wrong);
        $f['strays'][$i]['l'] = $right ? 1 : 2;
        funny_set($userid, ['strays' => $f['strays']]);
        return ['right' => $right, 'false' => $wrong !== [] && $right];
    });
}

/** What becomes of an odd note: 'spend' it, or 'hand' it in at the bank. */
function funny_stray_do(int $userid, int $k, string $do): array|string
{
    return funny_do($userid, function (array $u, array $f, array &$later) use ($userid, $k, $do): array|string {
        $i = funny_which($f['strays'], $k);
        if ($i === false || !in_array($do, ['spend', 'hand'], true)) {
            return 'You do not have that one.';
        }
        $s = $f['strays'][$i];
        array_splice($f['strays'], $i, 1);
        funny_set($userid, ['strays' => $f['strays']]);
        if ($do === 'hand') {
            $pay = $s['f'] === 0 ? $s['v'] : ($s['l'] === 1 ? (int)round($s['v'] * 1.2) : 0);      // they pay for being shown what is wrong with it
            wallet_give($userid, 'money', $pay);
            if ($s['f'] === 1 && $s['l'] === 1) {
                $later[] = fn () => heat_cool($userid, 3);
                $later[] = fn () => living_deed($userid, 'honest');
            }
            return ['did' => 'hand', 'false' => $s['f'] === 1, 'money' => $pay, 'knew' => $s['l'] === 1];
        }
        if ($s['f'] === 1 && random_int(1, 100) > ($s['l'] === 1 ? 78 : 62)) {                      // knowing where to put your thumb helps
            if ($s['l'] === 1) {
                $later[] = fn () => heat_add($userid, 3, 'tried to pass on a note you knew about');
            }
            return ['did' => 'refused', 'false' => true, 'knew' => $s['l'] === 1];
        }
        wallet_give($userid, 'money', $s['v']);
        return ['did' => 'spend', 'false' => $s['f'] === 1, 'money' => $s['v']];
    });
}

// ---------------------------------------------------------------- clocks

/** Called by dirt_tick(): whoever has a run that has dried is told so. Returns when the next one will be, or 0. */
function funny_dry(int $now): int
{
    global $db;
    foreach ($db->all('SELECT `f`.`userid`, `f`.`run_n`, `f`.`city`, `u`.`userid` AS `here` FROM `v4_funny` AS `f` LEFT JOIN `users` AS `u` ON `u`.`userid` = `f`.`userid` WHERE `f`.`told` = 0 AND `f`.`run_due` <= ? LIMIT 40', [$now]) as $r) {
        dirt_quietly(function () use ($db, $r): void {
            if ($db->exec('UPDATE `v4_funny` SET `told` = 1 WHERE `userid` = ? AND `told` = 0', [$r['userid']]) === 1 && (int)$r['run_n'] > 0 && $r['here'] !== null) {
                event_add((int)$r['userid'], "The ink has dried in " . e(city_name((int)$r['city'])) . ". Your run of {$r['run_n']} is ready. <a href='funny.php'>Take it down</a>");
            }
        });
    }
    return (int)$db->value('SELECT MIN(`run_due`) FROM `v4_funny` WHERE `told` = 0', [], 0);
}
