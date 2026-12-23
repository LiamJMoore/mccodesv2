<?php
declare(strict_types=1);

/**
 * LMCodes: the old hands. Each of the eight criminal trades has one person who knows it, and nobody is taught by all of them.
 *
 * They will not see you until you are worth seeing (MCC_ELDER_FROM levels of their trade). Then a first meeting, a proving
 * job, and after it four techniques, one at a time, weeks apart. A technique is never points on a chance. It is something to
 * do inside a job done properly (CaperScene.php): one of six kinds, MCC_ELDER_WAYS, each with its own price for each of them.
 *   door   another way in                      note   you notice something, now and then, that others walk past
 *   dodge  past a moment without a throw       slip   when it ends badly, a way to stay in it
 *   tidy   nobody ever knows it was you        more   when it is done, one thing more
 * What they taught you works in any trade, and costs less in their own. In one job there is time for MCC_ELDER_USES of them.
 *
 * You can follow MCC_ELDER_TWO. To take a third you leave one, and what that one taught you goes to sleep until they take
 * you back: MCC_ELDER_LEFT days at the least, and the proving job again. Skill, mastery and finds are never touched.
 *
 * An old hand has a temper: one thing they like to see in a job and one they cannot stand, printed on their page. What you do
 * moves their regard for you, a little each day. Between lessons they want something, fall out with you, and in the end need
 * you. Those are scenes with choices in engine/capers/elders.php, and each of them stays chosen. Sell one of them and their
 * chair is empty for a year. Afterwards there is a job to do for them each week, for as long as you like.
 *
 * MONEY. Lessons are a sink: MCC_ELDER_FEE percent of a day's work, a day and more of it for each old hand. The week's job
 * brings MCC_ELDER_TURN percent of a day. What the techniques are worth in a job is worked out in tools/dev/elders_sim.php.
 *
 * Everything is in `life`, one text beside the player's craft that Caper.php reads and writes anyway, so it costs a page and
 * a crime no query: ['m' => [trade => what is between you and them], 'due', 'marks', 'log' (Wake.php), 'name' => tallies].
 */
const MCC_ELDER_TWO = 2;
const MCC_ELDER_FROM = 5;                       // levels of the trade before they will look at you
const MCC_ELDER_SKILL = [1 => 8, 18, 30, 45];   // levels for each lesson...
const MCC_ELDER_REGARD = [1 => 20, 30, 42, 55]; // ...what they must think of you...
const MCC_ELDER_FEE = [1 => 10, 20, 30, 45];    // ...the fee, in percent of a day's work...
const MCC_ELDER_GAP = [1 => 0, 6, 8, 10];       // ...and days since the one before
const MCC_ELDER_BEATS = ['want' => [1, 2], 'row' => [2, 3], 'need' => [3, 4], 'chair' => [4, 14]];   // after which lesson, and how many days after
const MCC_ELDER_CHAIR = [60, 75];               // level and regard for the last of it
const MCC_ELDER_START = 22;                     // regard on the first day, before what you said
const MCC_ELDER_DAY = [4, -6];                  // the most a day's work can move it, up and down
const MCC_ELDER_COLD = 8;                       // at this or less they are not speaking to you
const MCC_ELDER_AMENDS = 15;                    // percent of a day's work in an envelope, to be spoken to again. Or work
const MCC_ELDER_LEFT = 14;                      // days before one you left will hear you out
const MCC_ELDER_GONE = 365;                     // and one you sold
const MCC_ELDER_TURN = 5;                       // percent of a day's work for the week's job
const MCC_ELDER_USES = 2;                       // techniques in one job
const MCC_ELDER_NOTE = 50;                      // percent of jobs in which there is something to notice
/** What a technique does: what it is called to a player, and [at home, in another trade]. 'pay' and 'pot' are percent of the crime's pay. */
const MCC_ELDER_WAYS = [
    'door' => ['says' => 'Another way in, beside the usual three', 'odds' => [9, 5], 'pay' => [4, 2]],
    'note' => ['says' => 'In one job out of two you notice something others would miss, and it is a third thing to do', 'odds' => [-10, -11], 'pay' => [16, 13]],
    'dodge' => ['says' => 'Past one moment of a job without trusting to luck', 'pot' => [18, 24]],
    'slip' => ['says' => 'When a job ends badly, a way to stay in it', 'pot' => [80, 85], 'hp' => [10, 15], 'heat' => [6, 9], 'most' => [74, 79], 'keep' => [22, 17]],
    'tidy' => ['says' => 'At the end, leave it so that nobody will ever know: no heat, and nothing comes of it', 'pot' => [8, 13]],
    'more' => ['says' => 'When it is done, stay for one thing more', 'pay' => [11, 8]],
];
/**
 * 'sees' the thing they like, 'spits' the thing they cannot stand (MCC_ELDER_TEMPER). 'looks' is a portrait for art.php?k=try.
 * 'learn' is what they teach, in order: [kind, name, and for 'slip' and 'dodge' what it is paid with: pot, hp, heat or brave].
 */
const MCC_ELDERS = [
    'touch' => ['name' => 'Minnie Quarles', 'short' => 'Minnie', 'they' => ['she', 'her'], 'who' => 'Seventy-one, and has never been photographed', 'at' => 'The ladies\' waiting room, platform two', 'sees' => 'clean', 'spits' => 'seen',
        'learn' => [['door', 'Something in the other hand'], ['note', 'The second pocket'], ['slip', 'Give it back', 'pot'], ['dodge', 'The hand-off', 'pot']],
        'looks' => ['skin' => 'fair', 'age' => 'old', 'build' => 'slim', 'shape' => 'heart', 'eyes' => 'upturned', 'iris' => 'grey', 'brow' => 'thin', 'nose' => 'narrow', 'mouth' => 'smirk', 'hair' => 'bun', 'tint' => 'white', 'specs' => 'half', 'air' => 'tilt', 'light' => 'window', 'wear' => ['coat' => 'fur_silver', 'hat' => 'cloche_plum', 'shirt' => 'silk_cream', 'neck' => 'pearls', 'ears' => 'studs_pearl']]],
    'talk' => ['name' => 'Colonel Everard Amory', 'short' => 'the Colonel', 'they' => ['he', 'him'], 'who' => 'A colonel of no regiment, and three times a widower by letter', 'at' => 'The good table at the Grand, on somebody else\'s bill', 'sees' => 'bold', 'spits' => 'left',
        'learn' => [['note', 'What they have not said'], ['more', 'And one more thing'], ['door', 'Already expected'], ['slip', 'The wrong person', 'heat']],
        'looks' => ['skin' => 'rose', 'age' => 'old', 'build' => 'broad', 'shape' => 'square', 'eyes' => 'hooded', 'iris' => 'blue', 'brow' => 'raised', 'nose' => 'straight', 'mouth' => 'smile', 'hair' => 'slick', 'tint' => 'white', 'beard' => 'handlebar', 'specs' => 'monocle', 'air' => 'chin', 'light' => 'green', 'wear' => ['coat' => 'dinner_black', 'shirt' => 'bow_black', 'lapel' => 'carnation']]],
    'locks' => ['name' => 'Josef Ketter', 'short' => 'Ketter', 'they' => ['he', 'him'], 'who' => 'Deaf in one ear, and it is not the one he tells you', 'at' => 'A clock shop that has not sold a clock', 'sees' => 'looked', 'spits' => 'mess',
        'learn' => [['dodge', 'Between the coats', 'pot'], ['door', 'Locked in at closing'], ['note', 'The false back'], ['tidy', 'As you found it']],
        'looks' => ['skin' => 'olive', 'age' => 'worn', 'build' => 'slim', 'shape' => 'long', 'eyes' => 'narrow', 'iris' => 'brown', 'brow' => 'straight', 'nose' => 'hooked', 'mouth' => 'thin', 'hair' => 'receding', 'tint' => 'steel', 'beard' => 'stubble', 'specs' => 'round', 'air' => 'low', 'light' => 'lamp', 'wear' => ['coat' => 'vest_black', 'shirt' => 'collarless']]],
    'wheels' => ['name' => 'Roz Tarpley', 'short' => 'Roz', 'they' => ['she', 'her'], 'who' => 'Drove for four gangs, and buried three of them', 'at' => 'Under a car, behind the tram sheds', 'sees' => 'bold', 'spits' => 'caught',
        'learn' => [['door', 'With the engine running'], ['slip', 'Leave it at the kerb', 'pot'], ['note', 'Under the spare wheel'], ['more', 'Once more round the block']],
        'looks' => ['skin' => 'umber', 'age' => 'grown', 'build' => 'even', 'shape' => 'sharp', 'eyes' => 'narrow', 'iris' => 'black', 'brow' => 'stern', 'nose' => 'broken', 'mouth' => 'smirk', 'hair' => 'braids', 'tint' => 'jet', 'scar' => 'brow', 'air' => 'chin', 'light' => 'dawn', 'wear' => ['coat' => 'jacket_leather', 'shirt' => 'open_white', 'hat' => 'scarf_red', 'ears' => 'hoops_gold']]],
    'pen' => ['name' => 'Cyprian Ledge', 'short' => 'Ledge', 'they' => ['he', 'him'], 'who' => 'Nearly blind, and still the best signature in the city', 'at' => 'The reading room, desk nineteen, under the lamp', 'sees' => 'looked', 'spits' => 'spill',
        'learn' => [['tidy', 'The second copy'], ['dodge', 'A form for it', 'pot'], ['note', 'The watermark'], ['door', 'Papers in order']],
        'looks' => ['skin' => 'walnut', 'age' => 'old', 'build' => 'slim', 'shape' => 'oval', 'eyes' => 'tired', 'iris' => 'grey', 'brow' => 'soft', 'nose' => 'broad', 'mouth' => 'level', 'hair' => 'crop', 'tint' => 'white', 'beard' => 'goatee', 'specs' => 'darkround', 'air' => 'tilt', 'light' => 'paper', 'wear' => ['coat' => 'cardigan_green', 'shirt' => 'bow_red', 'lapel' => 'watch_chain']]],
    'muscle' => ['name' => 'Big Martha Stope', 'short' => 'Martha', 'they' => ['she', 'her'], 'who' => 'Collected for thirty years, and never once raised her voice', 'at' => 'The back booth of a pie shop, facing the door', 'sees' => 'stood', 'spits' => 'left',
        'learn' => [['dodge', 'Let them count to ten', 'pot'], ['more', 'The interest'], ['note', 'Who is really afraid'], ['slip', 'Straight through', 'hp']],
        'looks' => ['skin' => 'copper', 'age' => 'worn', 'build' => 'heavy', 'shape' => 'round', 'eyes' => 'calm', 'iris' => 'brown', 'brow' => 'heavy', 'nose' => 'broad', 'mouth' => 'level', 'hair' => 'rolls', 'tint' => 'dark', 'scar' => 'chin', 'air' => 'level', 'light' => 'smoke', 'wear' => ['coat' => 'coat_camel', 'shirt' => 'open_white', 'hat' => 'picture_black', 'ears' => 'drops_ruby']]],
    'sea' => ['name' => 'Captain Sorley Mabb', 'short' => 'Mabb', 'they' => ['he', 'him'], 'who' => 'Lost one boat, on purpose, and has dreamed of it since', 'at' => 'An upturned hull with a stove in it, below the ropewalk', 'sees' => 'left', 'spits' => 'bold',
        'learn' => [['tidy', 'A clean hold'], ['more', 'One more trip out'], ['note', 'Under the ballast'], ['dodge', 'Wait for the tide', 'brave']],
        'looks' => ['skin' => 'amber', 'age' => 'old', 'build' => 'broad', 'shape' => 'wide', 'eyes' => 'narrow', 'iris' => 'green', 'brow' => 'heavy', 'nose' => 'hooked', 'mouth' => 'down', 'hair' => 'shag', 'tint' => 'steel', 'beard' => 'full', 'mark' => 'swallow', 'air' => 'low', 'light' => 'harbour', 'wear' => ['coat' => 'oilskin', 'shirt' => 'under_white', 'hat' => 'watch_navy', 'mouth' => 'pipe', 'neck' => 'scarf_wool']]],
    'odd' => ['name' => 'Sixpence', 'short' => 'Sixpence', 'they' => ['they', 'them'], 'who' => 'No other name, no fixed trade, and owed a favour on every street', 'at' => 'The bench by the wishing well, most of the day', 'sees' => 'change', 'spits' => 'same',
        'learn' => [['dodge', 'Look at that', 'pot'], ['door', 'I am with them'], ['slip', 'A long story', 'keep'], ['note', 'Nobody\'s now']],
        'looks' => ['skin' => 'honey', 'age' => 'young', 'build' => 'slim', 'shape' => 'oval', 'eyes' => 'wide', 'iris' => 'hazel', 'brow' => 'raised', 'nose' => 'button', 'mouth' => 'smile', 'hair' => 'curls', 'tint' => 'auburn', 'mark' => 'freckles', 'air' => 'tilt', 'light' => 'rain', 'wear' => ['coat' => 'double_cream', 'shirt' => 'stripe_red', 'hat' => 'porkpie_brown', 'neck' => 'scarf_wool']]],
];
/** What they like and cannot stand: the words, and how much it moves their regard. */
const MCC_ELDER_TEMPER = [
    'clean' => ['a job done properly with nobody seeing, nothing dropped and no blood', 3], 'bold' => ['the bold way, from the first step to the last', 3], 'looked' => ['somebody who looks a place over first', 2],
    'stood' => ['somebody who is hurt, and finishes', 4], 'left' => ['walking out with half of it in your hands', 3], 'change' => ['a different trade from the last one', 1],
    'seen' => ['being seen', -3], 'caught' => ['being caught', -3], 'mess' => ['noise: being seen, or hurt', -2], 'spill' => ['anything dropped', -3], 'same' => ['the same crime twice running', -1],
];
/** What a job for them can ask: the words for one and for several. 'row' starts again when one goes wrong. */
const MCC_ELDER_RULES = [
    'win' => ['Bring off one', 'Bring off %d'], 'row' => ['One that comes off', '%d in a row that come off'], 'dark' => ['One that comes off after dark', '%d that come off after dark'], 'light' => ['One that comes off in daylight', '%d that come off in daylight'],
    'scene' => ['Take your time over one, and finish it', 'Take your time over %d, and finish them'], 'clean' => ['Take your time over one, and finish it unseen, unhurt and with nothing dropped', 'Take your time over %d, and finish them unseen, unhurt and with nothing dropped'],
    'looked' => ['Look one over first, then finish it', 'Look %d over first, then finish them'], 'bold' => ['Finish one by the bold way at every turn', 'Finish %d by the bold way at every turn'], 'left' => ['Take your time over one, and leave early with something in your hands', 'Leave %d early, with something in your hands'],
    'use' => ['Use what they taught you in a job you finish', 'Use what they taught you in %d jobs you finish'],
];

/** The words of an old hand, from engine/capers/elders.php: ['hear', 'is', 'hello', 'meet' => [ways], 'prove', 'proved', 'learn' => [1 => [...]], 'want', 'row', 'need', 'chair', 'turns', 'day', ...]. */
function elder_words(string $trade): array
{
    static $all = null;
    if ($all === null) {
        $all = [];
        $who = $in = '';
        foreach (preg_split('/\R/', (string)require dirname(__DIR__) . '/capers/elders.php') as $line) {
            if ($line === '') {
                continue;
            }
            if (str_starts_with($line, '= ')) {
                $who = substr($line, 2);
                $all[$who] = ['learn' => [], 'turns' => [], 'day' => [], 'notes' => []];
                continue;
            }
            $bits = array_map('trim', explode('|', substr($line, 2)));
            if ($line[0] === '>') {
                $all[$who][$in]['ways'][] = wake_way($bits);
                continue;
            }
            [$key, $rest] = array_map('trim', explode(':', $line, 2));
            $bits = array_map('trim', explode('|', $rest));
            if (preg_match('/^learn(\d)$/', $key, $m)) {
                $all[$who]['learn'][(int)$m[1]] = ['teach' => $bits[0], 'label' => $bits[1] ?? '', 'good' => $bits[2] ?? '', 'bad' => $bits[3] ?? '', 'stat' => $bits[4] ?? 'IQ', 'risk' => $bits[5] ?? 'seen'];
            } elseif ($key === 'note') {
                $all[$who]['notes'][] = ['label' => $bits[0], 'stat' => $bits[1], 'risk' => $bits[2], 'good' => $bits[3], 'bad' => $bits[4]];
            } elseif ($key === 'turn' || $key === 'prove') {
                [$rule, $n] = explode(' ', $bits[1]);
                $job = ['text' => $bits[0], 'rule' => $rule, 'of' => (int)$n];
                if ($key === 'turn') {
                    $all[$who]['turns'][] = $job;
                } else {
                    $all[$who]['prove'] = $job;
                }
            } elseif (in_array($key, ['meet', 'want', 'row', 'need', 'chair'], true)) {
                $in = $key;
                $all[$who][$key] = ['title' => $bits[0], 'text' => $bits[1], 'ways' => []];
            } elseif ($key === 'day') {
                $all[$who]['day'][] = $rest;
            } else {
                $all[$who][$key] = $rest;
            }
        }
    }
    return $all[$trade];
}

/** Their name at the start of a sentence. */
function elder_name(string $trade): string
{
    return ucfirst(MCC_ELDERS[$trade]['short']);
}

/** How far somebody is in a trade, as its old hand counts it. Sixpence has no trade, and counts a third of all of them together. */
function elder_level(array $row, string $trade): int
{
    if ($trade !== 'odd') {
        return caper_level((int)($row['skill'][$trade] ?? 0));
    }
    return min(MCC_CAPER_TOP_SKILL, intdiv(array_sum(array_map(fn ($n): int => caper_level((int)$n), $row['skill'])), 3));
}

/** Those who have a place in your life now: [trade => what is between you]. */
function elder_mine(array $row): array
{
    return array_filter(array_intersect_key($row['life']['m'] ?? [], MCC_ELDERS), fn (array $m): bool => in_array($m['s'], ['prove', 'in', 'cold'], true));
}

/** Techniques that are awake: ['touch1' => ['trade', 'n', 'kind', 'name', 'by' => what it is paid with, or '']]. */
function elder_known(array $row): array
{
    $out = [];
    foreach (elder_mine($row) as $trade => $m) {
        if ($m['s'] !== 'prove') {
            for ($n = 1; $n <= min(4, (int)($m['k'] ?? 0)); $n++) {
                $l = MCC_ELDERS[$trade]['learn'][$n - 1];
                $out[$trade . $n] = ['trade' => $trade, 'n' => $n, 'kind' => $l[0], 'name' => $l[1], 'by' => $l[2] ?? ''];
            }
        }
    }
    return $out;
}

/** Techniques of these kinds still to be had in a job: known, not used in it, and not one too many. */
function elder_open(array $row, array $job, array $kinds): array
{
    $used = $job['used'] ?? [];
    return count($used) >= MCC_ELDER_USES ? [] : array_filter(elder_known($row), fn (array $t, string $id): bool => in_array($t['kind'], $kinds, true) && !in_array($id, $used, true), ARRAY_FILTER_USE_BOTH);
}

/** What can still be done when a job is finished. One thing more wants something to be there. */
function elder_last(array $row, array $job): array
{
    return elder_open($row, $job, isset($job['ahead'][$job['step'] - 1]) && !isset($job['more']) ? ['tidy', 'more'] : ['tidy']);
}

/** A figure of a technique in this job's trade: 'odds', 'pay', 'pot', 'hp', 'heat' or 'keep'. */
function elder_figure(array $t, string $what, string $trade): int
{
    return MCC_ELDER_WAYS[$t['kind']][$what][$t['trade'] === $trade ? 0 : 1];
}

/** What a dodge or a slip costs in this job, in words. */
function elder_price(array $t, array $job, array $who, int $cost): string
{
    return match ($t['by']) {
        'hp' => 'Costs you ' . elder_figure($t, 'hp', $job['trade']) . '% of your health, and ' . elder_figure($t, 'most', $job['trade']) . '% of the take',
        'heat' => 'Costs you some heat, and ' . elder_figure($t, 'most', $job['trade']) . '% of the take',
        'brave' => 'Costs ' . elder_brave($t, $job, $cost) . ' brave',
        'keep' => 'You keep ' . elder_figure($t, 'keep', $job['trade']) . '% of what there was',
        default => 'Costs ' . elder_figure($t, 'pot', $job['trade']) . '% of the take',
    };
}

function elder_brave(array $t, array $job, int $cost): int
{
    return max(1, (int)round($cost * ($t['trade'] === $job['trade'] ? .15 : .22)));
}

/** What is left of the pot once one of them has been paid with: percent of the crime's pay. */
function elder_left(array $t, array $job): int
{
    return $t['by'] === 'keep' ? min($job['pot'], elder_figure($t, 'keep', $job['trade'])) : max(10, $job['pot'] - match ($t['by']) { 'brave' => 0, 'hp', 'heat' => elder_figure($t, 'most', $job['trade']), default => elder_figure($t, 'pot', $job['trade']) });
}

/** Somebody else's idea of a way through: a door or a thing noticed, as a way of the book. */
function elder_way(string $id, array $t, array $job): array
{
    $w = elder_words($t['trade']);
    $l = $t['kind'] === 'note' ? $w['notes'][($job['note'][2] ?? 0) % count($w['notes'])] : $w['learn'][$t['n']];
    return ['label' => $l['label'], 'stat' => $l['stat'], 'odds' => elder_figure($t, 'odds', $job['trade']), 'pay' => elder_figure($t, 'pay', $job['trade']), 'risk' => $l['risk'], 'good' => $l['good'], 'bad' => $l['bad'], 'tech' => $id];
}

/** The extra ways open at this moment of a job, beside caper_ways(): [technique => way]. */
function elder_ways(array $row, array $job): array
{
    if (isset($job['snag']) || isset($job['done'])) {
        return [];
    }
    $out = [];
    foreach (elder_open($row, $job, $job['step'] === 0 ? ['door'] : ['note']) as $id => $t) {
        if ($t['kind'] === 'door' || (($job['note'][0] ?? -1) === $job['step'] && $job['note'][1] === $id)) {
            $out[$id] = elder_way($id, $t, $job);
        }
    }
    return $out;
}

/** What there will be to notice in a job that is being set up: [the step, the technique, which of its things], or null. */
function elder_notice(array $row, int $steps): ?array
{
    $can = array_keys(array_filter(elder_known($row), fn (array $t): bool => $t['kind'] === 'note'));
    return $can && $steps > 1 && random_int(1, 100) <= MCC_ELDER_NOTE ? [random_int(1, $steps - 1), $can[random_int(0, count($can) - 1)], random_int(0, 99)] : null;
}

// ---- what a job does to it. Called for every crime with the player's row held; changes $row and asks nothing of the database

/**
 * Something was tried in a trade. $ev: 'end' => win, leave, run, fail or jail; 'scene', 'seen', 'hurt', 'drop', 'look', 'bold' (at every turn), 'dark', 'used' => [technique, ...],
 * 'crime' => its number, 'last' => the crime before it. Returns what to say about it, as HTML.
 */
function elder_saw(array &$row, string $trade, array $ev, int $now): string
{
    $out = '';
    foreach (elder_mine($row) as $of => $m) {
        if ($of !== $trade && $of !== 'odd') {
            $use = ($m['job']['rule'] ?? '') === 'use' ? $m : null;            // what they taught may be tried out anywhere
            if ($use === null || !elder_counts('use', $ev, (string)$m['job']['tech'])) {
                continue;
            }
        } else {
            $m['last'] = $ev['end'] === 'jail' ? 'jail' : ($ev['seen'] ? 'seen' : ($ev['end'] === 'win' ? 'good' : ''));
            if ($m['s'] === 'in') {
                $day = intdiv($now, 86400);
                $had = ($m['day'][0] ?? 0) === $day ? $m['day'][1] : 0;
                $by = 0;
                foreach (['sees', 'spits'] as $side) {
                    $by += elder_temper(MCC_ELDERS[$of][$side], $ev, $trade, $row) ? MCC_ELDER_TEMPER[MCC_ELDERS[$of][$side]][1] : 0;
                }
                $to = max(MCC_ELDER_DAY[1], min(MCC_ELDER_DAY[0], $had + $by));
                $m['r'] = max(0, min(100, $m['r'] + $to - $had));
                $m['day'] = [$day, $to];
                if ($m['r'] <= MCC_ELDER_COLD) {
                    $m = elder_cold($m);
                    $out .= ' <b>' . e(elder_name($of)) . ' is not speaking to you.</b>';
                }
            }
        }
        foreach (['job', 'turn'] as $slot) {
            $j = $m[$slot] ?? null;
            if ($j === null || $j['n'] >= $j['of'] || ($of !== $trade && $of !== 'odd' && ($slot === 'turn' || $j['rule'] !== 'use'))) {
                continue;
            }
            if (elder_counts($j['rule'], $ev, (string)($j['tech'] ?? ''))) {
                $m[$slot]['n']++;
                $out .= $m[$slot]['n'] >= $j['of'] ? ' <b>That is what ' . e(MCC_ELDERS[$of]['short']) . " wanted.</b> <a href='criminal.php?see={$of}'>Go and say so</a>." : " <b>{$m[$slot]['n']} of {$j['of']} for " . e(MCC_ELDERS[$of]['short']) . '.</b>';
            } elseif ($j['rule'] === 'row' && !in_array($ev['end'], ['win', 'leave'], true) && $j['n'] > 0) {
                $m[$slot]['n'] = 0;
                $out .= ' ' . e(elder_name($of)) . ' starts counting again.';
            }
        }
        $row['life']['m'][$of] = $m;
    }
    return $out;
}

/** They have stopped speaking to you. What they had set you waits until they start again. */
function elder_cold(array $m): array
{
    $m['s'] = 'cold';
    if (isset($m['job'])) {
        $m['owed'] = $m['job'];
    }
    unset($m['turn'], $m['job']);
    return $m;
}

function elder_counts(string $rule, array $ev, string $tech): bool
{
    $win = $ev['end'] === 'win';
    $done = $win && $ev['scene'];
    return match ($rule) {
        'win', 'row' => $win, 'dark' => $win && $ev['dark'], 'light' => $win && !$ev['dark'], 'scene' => $done,
        'clean' => $done && !$ev['seen'] && !$ev['hurt'] && !$ev['drop'], 'looked' => $done && $ev['look'], 'bold' => $done && $ev['bold'],
        'left' => $ev['end'] === 'leave', 'use' => $done && in_array($tech, $ev['used'], true), default => false,
    };
}

function elder_temper(string $what, array $ev, string $trade, array $row): bool
{
    return match ($what) {
        'clean', 'bold', 'looked', 'left' => elder_counts($what, $ev, ''), 'stood' => $ev['end'] === 'win' && $ev['hurt'], 'seen' => $ev['seen'], 'caught' => $ev['end'] === 'jail', 'mess' => $ev['seen'] || $ev['hurt'], 'spill' => $ev['drop'],
        'change' => ($row['life']['was'] ?? $trade) !== $trade, 'same' => $ev['last'] === $ev['crime'], default => false,
    };
}

// ---- what there is between you now

/**
 * Where you stand with one of them: ['do' => what can happen now, ...].
 *   far (level, need), full (two already), left/gone (until), meet, prove (job), proved, cold, beat (name), use (job), lesson (n, fee percent, 'miss' => what is still wanting), sat
 */
function elder_stand(array $row, string $trade, int $now): array
{
    $m = $row['life']['m'][$trade] ?? null;
    $s = $m['s'] ?? '';
    $level = elder_level($row, $trade);
    if ($s === '' || $s === 'left' || $s === 'gone') {
        $until = $s === '' ? 0 : $m['at'] + 86400 * ($s === 'left' ? MCC_ELDER_LEFT : MCC_ELDER_GONE);
        return match (true) {
            $until > $now => ['do' => $s, 'until' => $until], $level < MCC_ELDER_FROM && $s === '' => ['do' => 'far', 'level' => $level, 'need' => MCC_ELDER_FROM],
            count(elder_mine($row)) >= MCC_ELDER_TWO => ['do' => 'full'], default => ['do' => 'meet', 'again' => $s !== ''],
        };
    }
    $job = $m['job'] ?? null;
    if ($s === 'cold') {
        return ['do' => 'cold', 'job' => $job];
    }
    if ($s === 'prove') {
        return $job !== null && $job['n'] < $job['of'] ? ['do' => 'prove', 'job' => $job] : ['do' => 'proved'];
    }
    $k = (int)($m['k'] ?? 0);
    $days = intdiv($now - (int)$m['at'], 86400);                 // since the last lesson, or since they took you on
    foreach (MCC_ELDER_BEATS as $beat => [$after, $wait]) {
        if ($k >= $after && !isset($m['b'][$beat]) && $days >= $wait && ($beat !== 'chair' || ($level >= MCC_ELDER_CHAIR[0] && $m['r'] >= MCC_ELDER_CHAIR[1]))) {
            return ['do' => 'beat', 'beat' => $beat];
        }
    }
    if ($job !== null) {
        return ['do' => 'use', 'job' => $job];
    }
    if ($k >= 4) {
        return ['do' => 'sat', 'level' => $level];
    }
    $miss = array_filter([
        'level' => $level < MCC_ELDER_SKILL[$k + 1] ? [$level, MCC_ELDER_SKILL[$k + 1]] : null, 'regard' => $m['r'] < MCC_ELDER_REGARD[$k + 1] ? [$m['r'], MCC_ELDER_REGARD[$k + 1]] : null,
        'days' => $k > 0 && $days < MCC_ELDER_GAP[$k + 1] ? [$days, MCC_ELDER_GAP[$k + 1]] : null,
        'beat' => ($b = array_keys(MCC_ELDER_BEATS)[$k - 1] ?? '') !== '' && !isset($m['b'][$b]) ? [0, 1] : null]);
    return ['do' => 'lesson', 'n' => $k + 1, 'miss' => $miss];
}

/** The week's job: ['do' => 'offer', 'on', 'done' or 'later', 'job']. Null when there is none to be had. */
function elder_turn(array $row, string $trade, int $now): ?array
{
    $m = $row['life']['m'][$trade] ?? null;
    if ($m === null || $m['s'] !== 'in') {
        return null;
    }
    if (isset($m['turn'])) {
        return ['do' => $m['turn']['n'] >= $m['turn']['of'] ? 'done' : 'on', 'job' => $m['turn'] + elder_words($trade)['turns'][$m['turn']['i']]];
    }
    $week = intdiv($now + 3 * 86400, 7 * 86400);                 // from Monday
    $all = elder_words($trade)['turns'];
    $i = ($week + (int)($m['since'] ?? 0)) % count($all);
    return ['do' => ($m['week'] ?? 0) === $week ? 'later' : 'offer', 'job' => $all[$i] + ['i' => $i], 'week' => $week];
}

/** What they say when you come in: about your last job, or about nothing. The same for a day, and not again for a week. */
function elder_line(int $userid, string $trade, array $m, int $now): string
{
    $w = elder_words($trade);
    $last = $m['last'] ?? '';
    if ($m['s'] === 'cold') {
        return $w['cold'];
    }
    $day = intdiv($now, 86400);
    return $last !== '' && ($day + $userid) % 3 === 0 && isset($w[$last]) ? $w[$last] : $w['day'][($day + $userid) % count($w['day'])];
}

/** How they think of you, in a word. */
function elder_regard(int $r): string
{
    return $r >= 85 ? 'You are family, and they tell people so' : ($r >= 65 ? 'They speak well of you' : ($r >= 42 ? 'They trust you with things' : ($r >= 22 ? 'They are watching you' : 'They are running out of patience')));
}

/**
 * Do something about an old hand. $act: meet, tell, beat, learn, turn, paid, amend, work, leave. Returns ['why' => reason nothing happened] or ['title', 'text', 'gains', 'tone'].
 */
function elder_act(int $userid, string $trade, string $act, int $way = 0): array
{
    global $db;
    if (!isset(MCC_ELDERS[$trade])) {
        return ['why' => 'Nobody of that name.'];
    }
    $later = [];
    $out = $db->transaction(function () use ($db, $userid, $trade, $act, $way, &$later): array {
        $later = [];
        $now = time();
        $me = caper_player($userid, true);
        $row = caper_row($userid, true);
        if ($me === null || $me['jail'] > 0 || $me['hospital'] > 0) {
            return ['why' => 'They will still be there when you get out.'];
        }
        $w = elder_words($trade);
        $e = MCC_ELDERS[$trade];
        $name = elder_name($trade);
        $at = elder_stand($row, $trade, $now);
        $m = $row['life']['m'][$trade] ?? [];
        $level = (int)$me['level'];
        $out = ['title' => $name, 'text' => '', 'gains' => [], 'tone' => 'win'];
        $keep = function (array $m) use (&$row, $trade): void {
            $row['life']['m'][$trade] = $m;
        };
        $fee = function (int $percent) use ($userid, $level): ?string {
            $sum = days_share($percent, $level);
            return wallet_take($userid, 'money', $sum) ? null : 'That takes ' . money_formatter($sum) . ' on you.';
        };
        $set = fn (array $j, string $tech = ''): array => ['rule' => $j['rule'], 'n' => 0, 'of' => $j['of']] + ($tech !== '' ? ['tech' => $tech] : []);
        switch ($act) {
            case 'meet':
                $x = $w['meet']['ways'][$way] ?? null;
                if ($at['do'] !== 'meet' || $x === null) {
                    return ['why' => $at['do'] === 'full' ? 'You follow two already.' : 'Not today.'];
                }
                $again = $at['again'];
                $keep(['s' => 'prove', 'r' => MCC_ELDER_START, 'at' => $now, 'since' => $m['since'] ?? intdiv($now, 604800), 'k' => (int)($m['k'] ?? 0), 'b' => $m['b'] ?? [], 'job' => $set($w['prove'])]);
                $out['text'] = $x['good'] . ' ' . ($again ? 'The first job again, then. You remember it.' : $w['prove']['text']);
                $done = wake_apply($userid, $me, $row, $trade, $x['fx'], $later);
                break;
            case 'tell':
                if ($at['do'] !== 'proved') {
                    return ['why' => 'You have nothing to tell yet.'];
                }
                $m['s'] = 'in';
                $m['at'] = $now;
                unset($m['job']);
                $keep($m);
                $out = ['title' => "{$name} takes you on", 'text' => $w['proved'], 'gains' => [], 'tone' => 'jackpot'];
                $row['life']['log'][] = [$now, 'in', $trade];
                break;
            case 'beat':
                $x = $at['do'] === 'beat' ? $w[$at['beat']]['ways'][$way] ?? null : null;
                if ($x === null) {
                    return ['why' => 'That moment has passed.'];
                }
                $got = wake_try($userid, $me, $row, $trade, $x, $later);
                if (isset($got['why'])) {
                    return $got;
                }
                $m = $row['life']['m'][$trade];
                $m['b'][$at['beat']] = $way;
                if ($m['s'] === 'gone') {
                    $db->exec('DELETE FROM `v4_phone_msgs` WHERE `userid` = ? AND `who` = ? AND `at` > ?', [$userid, "e_{$trade}", $now]);
                }
                if ($at['beat'] === 'chair') {
                    $row['life']['chairs'][$trade] = $now;
                }
                $keep($m);
                $out = ['title' => $w[$at['beat']]['title'], 'text' => $got['text'], 'gains' => $got['gains'], 'tone' => $at['beat'] === 'chair' ? 'jackpot' : ($got['ok'] ? 'win' : 'lose')];
                $row['life']['log'][] = [$now, $at['beat'] . $way, $trade];
                break;
            case 'learn':
                if ($at['do'] === 'use' && $at['job']['n'] >= $at['job']['of']) {
                    unset($m['job']);
                    $m['r'] = min(100, $m['r'] + 4);
                    $keep($m);
                    $out['text'] = $w['used'];
                    break;
                }
                if ($at['do'] !== 'lesson' || $at['miss']) {
                    return ['why' => 'Not yet.'];
                }
                if (($why = $fee(MCC_ELDER_FEE[$at['n']])) !== null) {
                    return ['why' => $why];
                }
                $m['k'] = $at['n'];
                $m['at'] = $now;
                $m['job'] = ['rule' => 'use', 'n' => 0, 'of' => 2, 'tech' => $trade . $at['n']];
                $keep($m);
                $l = $e['learn'][$at['n'] - 1];
                $out = ['title' => $l[1], 'text' => $w['learn'][$at['n']]['teach'], 'gains' => [], 'tone' => 'jackpot'];
                [, $wait] = array_values(MCC_ELDER_BEATS)[$at['n'] - 1];
                if ($at['n'] < 4) {
                    phone_say($userid, "e_{$trade}", $w['ring'], $now + $wait * 86400 + 600);
                }
                break;
            case 'turn':
                $t = elder_turn($row, $trade, $now);
                if (($t['do'] ?? '') !== 'offer') {
                    return ['why' => 'Nothing this week.'];
                }
                $m['turn'] = $set($t['job']) + ['i' => $t['job']['i']];
                $m['week'] = $t['week'];
                $keep($m);
                $out['text'] = 'You say you will see to it.';
                $out['tone'] = 'info';
                break;
            case 'paid':
                $t = elder_turn($row, $trade, $now);
                if (($t['do'] ?? '') !== 'done') {
                    return ['why' => 'It is not done yet.'];
                }
                unset($m['turn']);
                $m['r'] = min(100, $m['r'] + 3);
                $m['turns'] = ($m['turns'] ?? 0) + 1;
                $keep($m);
                $sum = days_share(MCC_ELDER_TURN, $level);
                wallet_give($userid, 'money', $sum);
                $out = ['title' => "{$name} pays what was agreed", 'text' => $w['thanks'], 'gains' => ['money' => $sum], 'tone' => 'win'];
                break;
            case 'amend':
            case 'work':
                if ($at['do'] !== 'cold') {
                    return ['why' => 'There is nothing to put right.'];
                }
                if ($act === 'work' && $at['job'] === null) {
                    $m['job'] = ['rule' => 'clean', 'n' => 0, 'of' => 1];
                    $keep($m);
                    $out['text'] = 'You say you will show them, and nobody says not to.';
                    $out['tone'] = 'info';
                    break;
                }
                if ($act === 'work' && $at['job']['n'] < $at['job']['of']) {
                    return ['why' => 'Do it first.'];
                }
                if ($act === 'amend' && ($why = $fee(MCC_ELDER_AMENDS)) !== null) {
                    return ['why' => $why];
                }
                $m['s'] = 'in';
                $m['r'] = max($m['r'], MCC_ELDER_START);
                unset($m['job']);
                if (isset($m['owed'])) {
                    $m['job'] = $m['owed'];
                    unset($m['owed']);
                }
                $keep($m);
                $out['text'] = $w['amends'];
                break;
            case 'leave':
                if (!isset(elder_mine($row)[$trade])) {
                    return ['why' => 'You are not one of theirs.'];
                }
                $keep(['s' => 'left', 'at' => $now, 'r' => 0, 'k' => (int)($m['k'] ?? 0), 'b' => $m['b'] ?? [], 'since' => $m['since'] ?? 0]);
                $db->exec('DELETE FROM `v4_phone_msgs` WHERE `userid` = ? AND `who` = ? AND `at` > ?', [$userid, "e_{$trade}", $now]);        // what they were going to ring about
                $out = ['title' => "You have left {$e['short']}", 'text' => $w['left'], 'gains' => [], 'tone' => 'info'];
                break;
            default:
                return ['why' => 'Not today.'];
        }
        $row['life']['log'] = array_slice($row['life']['log'] ?? [], -12);
        caper_save($userid, $row);
        return $out;
    });
    if (!isset($out['why'])) {
        wake_after($userid, $later);
    }
    return $out;
}

/** One of them on the telephone, where they are 'e_' and their trade: as the people of Souls.php look to phone.php. Null for anybody else. */
function elder_line_on(string $who): ?array
{
    $e = str_starts_with($who, 'e_') ? MCC_ELDERS[substr($who, 2)] ?? null : null;
    return $e === null ? null : ['name' => $e['name'], 'trade' => $e['who'], 'is' => $e['at'], 'elder' => substr($who, 2)];
}

/** The top of their line there, as souls_line() has it. */
function elder_line_head(array $p): string
{
    return "<section class='line' id='line'><a class='back' href='phone.php'>Everybody</a><header>" . elder_face($p['elder'], 72) . '<div><h4>' . e($p['name']) . '</h4><p>' . e($p['trade']) . '</p><small>' . e(MCC_CAPER_TRADES[$p['elder']]['name']) . "</small></div></header>
<p class='hush'>" . e($p['is']) . ". <a href='criminal.php?see={$p['elder']}'>Go and see</a></p><ol class='talk' aria-label='What has been said' tabindex='0'>";
}

/** Their portrait. The picture is art.php's, kept by browsers. */
function elder_face(string $trade, int $size, string $class = 'elder-face'): string
{
    return "<img class='{$class}' src='art.php?k=try&amp;c=" . once("elder_{$trade}", fn (): string => person_encode(person_clean(MCC_ELDERS[$trade]['looks']))) . "' width='{$size}' height='{$size}' alt='' loading='lazy'>";
}
