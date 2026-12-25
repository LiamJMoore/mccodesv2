<?php
declare(strict_types=1);

/**
 * LMCodes: the great events. Every couple of weeks something happens to the whole city that no one player can put right:
 * ships in the harbour, the river over the wall, a prison with its gate open. engine/crisis/ holds what each one is.
 *
 * HOW ONE GOES. Three phases over about five days. Each has three fronts, and each front needs so much work before the
 * phase runs out. The second phase ends in a turning point, by vote or by what people actually did, and the third is
 * one of two different stories. What was held and what was lost adds up to one of four endings, and that leaves a mark on
 * the city for three weeks. Every few hours the front that is furthest from where it ought to be gets better or worse.
 *
 * WORK comes in six kinds, and every phase has a job for each. It is counted in points of effort, never in damage or
 * money, so a newcomer's evening is worth as much as anybody's:
 *   shifts      six a day in the control room, each a fifth of one of your own bars. Steady is certain. Bold is a gamble,
 *               and what you own and have learned makes it a better one (crisis_kit).
 *   your own    whatever you were doing anyway counts as well, up to a daily limit: a fight won, a car stolen, a run made
 *               (MCC_CRISIS_OWN). It goes to the front that asks for that kind.
 *   the stores  between one crisis and the next, an hour on watch or a crate of goods a day gives the city a start.
 *
 * HOW MUCH IS NEEDED follows from who has been playing (crisis_need), and is worked out afresh for each phase, with a
 * factor that learns from how the last phase went. One player who turns up can win alone. Three hundred have to try.
 *
 * WHEN. crisis_when() finds a week with nothing else in it: no contest, nothing from the yearly calendar, and clear of
 * the 1st, 11th and 21st, when the month's storyline turns. What is on is kept in a setting that every page has read,
 * so all of this costs nothing at all while nothing is happening.
 *
 * For other parts of the game:
 *   crisis_on()                          what is on now, or null. No query.
 *   crisis_help($userid, 'build', 6)     count something a player did elsewhere. Does nothing when nothing is on.
 *   crisis_listen(fn (string $what, array $crisis) => ...)     told 'start', 'phase' and 'end', once each.
 *   crisis_scars()                       what the last ones left behind. No query.
 *   crisis_shelf($userid)                a player's keepsakes, as HTML. One query.
 */
const MCC_CRISIS_HOURS = [1 => 36, 2 => 42, 3 => 42];
const MCC_CRISIS_EARLY = 0.4;              // of a phase: it never ends sooner than this, however well it goes
const MCC_CRISIS_REST = 8;                 // days between one and the next, at least
const MCC_CRISIS_RUMOUR = 36 * 3600;       // how long before it begins that people start to talk
const MCC_CRISIS_BEAT = 8 * 3600;          // how often a front gets better or worse by itself...
const MCC_CRISIS_BEAT_BY = [5, 7];         // ...by this many percent of what it needs: better, worse...
const MCC_CRISIS_BEAT_MOST = 20;           // ...and never more than this in all
const MCC_CRISIS_SCAR_DAYS = 21;

const MCC_CRISIS_SHIFTS = 6;               // a day
const MCC_CRISIS_COST = 0.20;              // of a full bar
const MCC_CRISIS_STEADY = 8;
const MCC_CRISIS_BOLD = [16, 20];
const MCC_CRISIS_BOLD_FAIL = 3;
const MCC_CRISIS_CHANCE = [40, 12, 10];    // percent for bold work: to begin with, for each thing in your favour, and when it is what is wanted
const MCC_CRISIS_WANTED = 1.5;             // what a front is crying out for just now is worth this many times as much
const MCC_CRISIS_NEAR = 1.25;              // and so is work at the front nearest to being held: what to save first is the city's choice
const MCC_CRISIS_TURN = 3 * 3600;          // how long before a front wants something else
const MCC_CRISIS_OTHER = 0.6;              // what your own work is worth where nobody asked for that kind
const MCC_CRISIS_OWN_DAY = 40;             // points a day from things you were doing anyway
const MCC_CRISIS_GOODS = [4, 10];          // percent of a day's work that a crate of goods costs, and the points it is worth. One a day
const MCC_CRISIS_WATCH = 6;                // points for an hour on watch, between crises. One a day
const MCC_CRISIS_STORES = 15;              // percent of the first phase that the stores can cover
const MCC_CRISIS_HEAD = 16;                // points your own name starts with, at most, for having filled them

const MCC_CRISIS_PAR = 42;                 // points a day expected of everybody who is expected
const MCC_CRISIS_FACTOR = [0.35, 5.0];      // how far the need can move from that, as it learns how much this city really does
const MCC_CRISIS_AIM = 0.92;               // it settles where the city gets this much of a phase done in time: a close thing, most weeks a win
const MCC_CRISIS_REAL = 24;                // points that count as having been there: a keepsake, and the even part of the share
const MCC_CRISIS_FULL = 160;               // points that earn a whole share: four quiet days out of five
const MCC_CRISIS_VOTE = 8;                 // points before you have a say

/** The share for a whole share's work, in percent of a day's work at your level (engine/mods/Payday.php), and gold. */
const MCC_CRISIS_PAY = ['a' => [45, 6], 'b' => [45, 6], 'hard' => [32, 4], 'lost' => [18, 2], 'off' => [18, 2]];
const MCC_CRISIS_EVEN = 0.4;               // of that share goes to everybody who was really there; the rest goes by effort

/** kind => [who does it, which bar it takes, icon, what a player with nothing better to do can call it] */
const MCC_CRISIS_KINDS = [
    'fight' => ['Fighters', 'energy', 'fist', 'Fighting'],
    'drive' => ['Drivers', 'energy', 'car', 'Driving'],
    'run' => ['Smugglers', 'brave', 'crate', 'Smuggling'],
    'build' => ['Builders', 'energy', 'hammer', 'Building'],
    'think' => ['Thinkers', 'will', 'cap', 'Thinking'],
    'steal' => ['Thieves', 'brave', 'mask', 'Thieving'],
];
/** counter in engine/Progress.php => [kind of work, points for each] */
const MCC_CRISIS_OWN = [
    'fights_won' => ['fight', 7], 'bounties' => ['fight', 8], 'boss_damage' => ['fight', 4],
    'cars_stolen' => ['drive', 8], 'races_won' => ['drive', 8], 'chases' => ['drive', 10], 'travel' => ['drive', 5],
    'runs' => ['run', 8], 'barrels' => ['run', 3], 'errands' => ['run', 5],
    'crafted' => ['build', 4], 'missions' => ['build', 6],
    'cases' => ['think', 12], 'courses' => ['think', 12], 'relics' => ['think', 4], 'encounters' => ['think', 3], 'phone_jobs' => ['think', 6],
    'crimes' => ['steal', 2], 'heists' => ['steal', 14],
];
/** Why a front wants one kind of work just now. Four lines each, so it does not say the same thing all day. */
const MCC_CRISIS_WANTS = [
    'fight' => ['There is a crowd, and it has picked a side.', 'Somebody has turned up with a pickaxe handle and no pickaxe.', 'They are being pushed back a yard at a time.', 'It has come to shoving.'],
    'drive' => ['It is all in the wrong place, and there is a truck.', 'The road is open. Nobody knows for how long.', 'Four people need to be somewhere else, quickly.', 'The last driver has gone to lie down.'],
    'run' => ['They are out of everything that has to be signed for.', 'There is a cordon, and what they need is outside it.', 'The front way is being watched.', 'Somebody knows a door. Somebody else has to use it.'],
    'build' => ['It is held up with rope and good intentions.', 'Something has started to lean.', 'There is a hole where there was not one this morning.', 'They have wood and nails, and nobody who owns a hammer.'],
    'think' => ['Everybody is busy, and nobody knows with what.', 'Two people are giving orders. They are different orders.', 'There is a plan. It is upside down.', 'Somebody has to work out what happens next.'],
    'steal' => ['What they need is locked up, across the street.', 'The other side has one. They only need one.', 'There is a key, and there is a man asleep on it.', 'Asking nicely has been tried.'],
];
/** What going wrong looks like. [words, what it costs] by kind of work. */
const MCC_CRISIS_WRONG = [
    'fight' => ['You were outnumbered by exactly one, and it was the big one.', 'hospital'],
    'drive' => ['You took the corner. The corner took the bumper, and a policeman took the number.', 'heat'],
    'run' => ['The sack split. It rolled down the hill in front of everybody.', 'heat'],
    'build' => ['It came down again, and you were under the part that came down first.', 'hp'],
    'think' => ['You were quite sure, and quite wrong, and it was in ink.', 'will'],
    'steal' => ['There was a dog. Nobody had said there was a dog.', 'heat'],
];

$GLOBALS['mcc_crisis_listeners'] ??= [];

function crisis_listen(callable $listener): void
{
    $GLOBALS['mcc_crisis_listeners'][] = $listener;
}

// ---------------------------------------------------------------- what there is

/** Every crisis, by key. See engine/crisis/book1.php for what a line holds. */
function crisis_book(): array
{
    static $book = null;
    return $book ??= crisis_read('book1') + crisis_read('book2');
}

function crisis_read(string $name): array
{
    return require dirname(__DIR__) . "/crisis/{$name}.php";
}

/** The phase a crisis is in, or was in: [title, text, fronts]. The third depends on which way it turned. */
function crisis_phase(string $what, int $phase, string $branch = ''): array
{
    return crisis_book()[$what]['phases'][$phase === 3 ? ($branch ?: 'a') : $phase];
}

/** What is on now: ['id', 'what', 'phase', 'branch', 'ends'] and the book's entry under 'book', or null. No query. */
function crisis_on(): ?array
{
    global $set;
    $v = explode(':', (string)($set['engine_crisis'] ?? ''));
    if (count($v) !== 5 || !isset(crisis_book()[$v[1]])) {
        return null;
    }
    return ['id' => (int)$v[0], 'what' => $v[1], 'phase' => (int)$v[2], 'branch' => $v[3], 'ends' => (int)$v[4], 'book' => crisis_book()[$v[1]]];
}

/** The marks past crises have left that have not faded yet, the newest first: [['what', 'ending', 'until', 'name', 'title', 'does', 'words', 'mark'], ...]. No query. */
function crisis_scars(?int $now = null): array
{
    global $set;
    $out = [];
    foreach (array_filter(explode(',', (string)($set['engine_crisis_scars'] ?? ''))) as $s) {
        [$what, $ending, $until] = explode('.', $s) + ['', '', '0'];
        $end = crisis_book()[$what]['ends'][$ending] ?? null;
        if ($end !== null && (int)$until > ($now ?? time())) {
            $out[] = ['what' => $what, 'ending' => $ending, 'until' => (int)$until, 'name' => crisis_book()[$what]['name'], 'title' => $end[0], 'does' => $end[2], 'words' => $end[3], 'mark' => $end[4]];
        }
    }
    return array_reverse($out);
}

/** What is said to be coming: ['what', 'at', 'told', 'rumour'], or null. No query. */
function crisis_coming(): ?array
{
    global $set;
    $v = explode(':', (string)($set['engine_crisis_next'] ?? ''));
    return count($v) === 3 && isset(crisis_book()[$v[0]]) ? ['what' => $v[0], 'at' => (int)$v[1], 'told' => $v[2] === '1', 'rumour' => crisis_book()[$v[0]]['rumour']] : null;
}

/** For engine/Bonus.php: what the crisis does to the city while it lasts, and what the old ones left. */
function crisis_bonus(int $userid, string $kind): int
{
    $on = crisis_on();
    $n = $on === null ? 0 : (int)($on['book']['while'][0][$kind] ?? 0);
    foreach (crisis_scars() as $s) {
        $n += (int)($s['does'][$kind] ?? 0);
    }
    return $n;
}

function crisis_setting(string $name, string|int $value): void
{
    global $db, $set;
    $db->exec('UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = ?', [(string)$value, $name]);
    $set[$name] = $value;
}

/** Whatever starts, ends or moves a crisis does it alone. Null if somebody else is at it. */
function crisis_alone(callable $work): mixed
{
    global $db;
    $name = 'mcc_crisis_' . $db->value('SELECT DATABASE()');
    if ((int)$db->value("SELECT GET_LOCK(CONCAT(?, '_', LEFT(MD5(DATABASE()), 16)), 5)", [$name]) !== 1) {
        return null;
    }
    try {
        return $work();
    } finally {
        $db->run("SELECT RELEASE_LOCK(CONCAT(?, '_', LEFT(MD5(DATABASE()), 16)))", [$name]);
    }
}

// ---------------------------------------------------------------- how much is needed

/** How many of $n active players can be expected, as a number of people doing their par every day. The more there are, the smaller the part of them that turns up. */
function crisis_turnout(int $n): float
{
    return $n < 1 ? 1.0 : $n * (0.35 + 0.65 / sqrt($n));
}

/** Points one front needs. */
function crisis_need(int $players, int $phase, float $factor, int $scale = 100): int
{
    return max(6, (int)round(crisis_turnout($players) * MCC_CRISIS_PAR * MCC_CRISIS_HOURS[$phase] / 24 * $factor * $scale / 100 / 3));
}

/** Players who have been on lately. The later phases look at who is about now, not who was last week. */
function crisis_players(int $now, int $days): int
{
    global $db;
    return max(1, (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `laston` > ? AND `user_level` > 0' . cast_not_sql('`userid`'), [$now - $days * 86400]));
}

/** The factor for the next phase, from how fast this one was filled. $share is how much of it was done, $time how much of the time it took. */
function crisis_learn(float $factor, float $share, float $time): float
{
    return max(MCC_CRISIS_FACTOR[0], min(MCC_CRISIS_FACTOR[1], $factor * max(0.75, min(1.25, sqrt(max(0.01, $share) / (MCC_CRISIS_AIM * max(0.05, $time)))))));
}

// ---------------------------------------------------------------- when

/** Why a crisis should not run from $from to $to, or ''. It never shares the city with a contest, a date in the calendar, or a turn of the month's storyline. */
function crisis_clash(int $from, int $to): string
{
    for ($d = $from; $d < $to + 86400; $d += 86400) {
        $day = min($d, $to);
        if (in_array((int)date('j', $day), [1, 11, 21], true)) {
            return 'the month\'s storyline turns on the ' . date('jS', $day);
        }
    }
    foreach (contest_kept() as [, , $starts, $ends]) {
        if ($starts < $to && $ends > $from) {
            return 'a contest is on';
        }
    }
    foreach (function_exists('year_ahead') ? year_ahead(5, $from) : [] as $e) {
        if ($e['from'] < $to && $e['to'] > $from) {
            return "{$e['name']} is in the calendar";
        }
    }
    return '';
}

function crisis_length(): int
{
    return array_sum(MCC_CRISIS_HOURS) * 3600;
}

/** The first time at or after $after with nothing else on, at an hour somebody might be about. */
function crisis_when(int $after): int
{
    $hour = random_int(9, 20);
    $minute = random_int(0, 59);
    for ($d = 0; $d < 90; $d++) {
        $at = (int)strtotime(date('Y-m-d', $after) . " +{$d} days {$hour}:{$minute}");
        if ($at >= $after && crisis_clash($at, $at + crisis_length()) === '') {
            return $at;
        }
    }
    return $after + 90 * 86400;                    // a very full calendar. It is looked at again then
}

/** Which one: not one of the last five, not one the calendar or the month's storyline is already telling. */
function crisis_pick(int $at): string
{
    global $db;
    $last = array_column($db->all('SELECT `what` FROM `v4_crises` ORDER BY `id` DESC LIMIT 5'), 'what');
    $arc = function_exists('living_on') && living_on() ? (string)(living_state()['arc']['key'] ?? '') : '';
    $free = [];
    foreach (crisis_book() as $key => $c) {
        if (!in_array($key, $last, true) && !in_array((int)date('n', $at), $c['avoid'], true) && !in_array($arc, $c['like'], true)) {
            $free[] = $key;
        }
    }
    $free = $free ?: array_values(array_diff(array_keys(crisis_book()), $last));
    return $free[random_int(0, count($free) - 1)];
}

/** Line up the next one. */
function crisis_plan(int $after, ?string $what = null): void
{
    $at = crisis_when($after);
    crisis_setting('engine_crisis_next', ($what ?? crisis_pick($at)) . ":{$at}:0");
}

// ---------------------------------------------------------------- the course of one

function crisis_say(int $id, string $tone, string $text, int $userid = 0, ?int $now = null): void
{
    global $db;
    $db->insert('v4_crisis_log', ['crisis' => $id, 'at' => $now ?? time(), 'tone' => $tone, 'userid' => $userid, 'text' => substr($text, 0, 400)]);
}

/** Put up the three fronts of a phase. $head is points already in hand, shared out between them. */
function crisis_open_phase(int $id, int $phase, int $need, int $head, int $now): void
{
    global $db;
    for ($f = 1; $f <= 3; $f++) {
        $db->insert('v4_crisis_fronts', ['crisis' => $id, 'phase' => $phase, 'front' => $f, 'need' => $need, 'done' => min($need - 1, intdiv($head, 3))]);
    }
}

/** Begin one now. Returns its id, or why not. */
function crisis_start(string $what, int $by = 0, ?int $now = null): int|string
{
    global $db, $set;
    $now ??= time();
    if (!isset(crisis_book()[$what])) {
        return 'There is no such crisis.';
    }
    $id = crisis_alone(fn (): int|string => $db->transaction(function () use ($db, $set, $what, $by, $now): int|string {
        if ($db->value("SELECT `id` FROM `v4_crises` WHERE `status` = 'on' LIMIT 1 FOR UPDATE") !== null) {
            return 'One is on already. The city can only take so much.';
        }
        $factor = max(MCC_CRISIS_FACTOR[0], min(MCC_CRISIS_FACTOR[1], (float)$db->value("SELECT `factor` FROM `v4_crises` WHERE `status` = 'over' ORDER BY `id` DESC LIMIT 1", [], 1.0)));
        $players = crisis_players($now, 5);
        $need = crisis_need($players, 1, $factor, (int)($set['engine_crisis_scale'] ?? 100));
        // what was laid by since the last one: the city gets a start, and so do the names on it
        $by_hand = $db->all('SELECT `userid`, `points` FROM `v4_crisis_watch` WHERE `used` = 0 ORDER BY `userid` FOR UPDATE');
        $stores = min(intdiv(3 * $need * MCC_CRISIS_STORES, 100), (int)array_sum(array_column($by_hand, 'points')));
        $book = crisis_book()[$what];
        $id = $db->insert('v4_crises', ['what' => $what, 'began' => $now, 'phase_began' => $now, 'phase_ends' => $now + MCC_CRISIS_HOURS[1] * 3600, 'beat_at' => $now + MCC_CRISIS_BEAT, 'factor' => $factor, 'players' => $players, 'made_by' => $by]);
        crisis_open_phase($id, 1, $need, $stores, $now);
        if ($by_hand) {
            $db->run('INSERT INTO `v4_crisis_help` (`crisis`, `userid`, `effort`, `last_at`) SELECT ?, `userid`, LEAST(?, SUM(`points`)), ? FROM `v4_crisis_watch` WHERE `used` = 0 GROUP BY `userid`', [$id, MCC_CRISIS_HEAD, $now]);
            $db->exec('UPDATE `v4_crisis_watch` SET `used` = 1 WHERE `used` = 0');
        }
        crisis_say($id, 'turn', $book['phases'][1][0] . '. ' . $book['what'], 0, $now);
        if ($stores > 0) {
            crisis_say($id, 'good', 'The stores are opened. Somebody had thought of this.', 0, $now);
        }
        wire_post('event', 0, "{$book['name']}. {$book['what']} Every hand counts, whatever it is good at");
        crisis_setting('engine_crisis', "{$id}:{$what}:1::" . ($now + MCC_CRISIS_HOURS[1] * 3600));
        crisis_setting('engine_crisis_next', '');
        crisis_setting('engine_crisis_due', $now);
        return $id;
    })) ?? 'Somebody else is moving it along. Try again.';
    if (is_int($id)) {
        crisis_tell('start', $id);
    }
    return $id;
}

function crisis_tell(string $what, int $id): void
{
    global $db;
    if ($GLOBALS['mcc_crisis_listeners']) {
        $row = $db->row('SELECT * FROM `v4_crises` WHERE `id` = ?', [$id]);
        foreach ($GLOBALS['mcc_crisis_listeners'] as $listener) {
            $listener($what, $row);
        }
    }
}

/** The crisis under way, locked until the transaction ends. Whoever changes anything about it takes this first, and a player's row after it. */
function crisis_lock(int $id): ?array
{
    global $db;
    return $db->row("SELECT * FROM `v4_crises` WHERE `id` = ? AND `status` = 'on' FOR UPDATE", [$id]);
}

/** The fronts of a phase: [1 => row, 2 => row, 3 => row]. */
function crisis_fronts(int $id, int $phase, bool $lock = false): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT * FROM `v4_crisis_fronts` WHERE `crisis` = ? AND `phase` = ? ORDER BY `front`' . ($lock ? ' FOR UPDATE' : ''), [$id, $phase]) as $f) {
        $out[(int)$f['front']] = array_map(intval(...), $f);
    }
    return $out;
}

/** The open front that is nearest to being held, or 0 when there is none. */
function crisis_near(array $fronts): int
{
    $near = 0;
    foreach ($fronts as $n => $f) {
        if ($f['held_at'] === 0 && ($near === 0 || $f['done'] * $fronts[$near]['need'] > $fronts[$near]['done'] * $f['need'])) {
            $near = $n;
        }
    }
    return $near;
}

/** What a front is crying out for just now: ['job' => 0 or 1, 'kind', 'text', 'until'], worked out from the clock. One turn in four it wants nothing special. */
function crisis_wants(array $c, int $front, int $now): ?array
{
    $slot = intdiv($now, MCC_CRISIS_TURN);
    $r = art_random((int)$c['id'] * 7919 + $slot * 31 + $front * 7);
    $r(0, 1);
    $job = $r(0, 3);
    if ($job === 3) {
        return null;
    }
    $job %= 2;
    $kind = crisis_phase($c['what'], (int)$c['phase'], $c['branch'])[2][$front - 1][4 + $job][0];
    return ['job' => $job, 'kind' => $kind, 'text' => MCC_CRISIS_WANTS[$kind][$r(0, 3)], 'until' => ($slot + 1) * MCC_CRISIS_TURN];
}

/**
 * Put $points of one kind of work into the crisis $c, whose row is locked. $front and $job say where, or 0 and -1 to send
 * it where that kind is asked for. Returns ['front', 'counted' => points after the front has had its say, 'held' =>
 * this finished the front, 'all' => and that was the last of them].
 */
function crisis_put(array $c, int $userid, string $kind, int $points, int $front, int $job, int $now): array
{
    global $db;
    $job < 0 || among_did($userid, 'crisis');                          // done by hand, and seen to be (engine/mods/Among.php)
    $id = (int)$c['id'];
    $phase = (int)$c['phase'];
    $fronts = crisis_fronts($id, $phase, true);
    $open = array_filter($fronts, fn (array $f): bool => $f['held_at'] === 0);
    if ($front === 0 && $open) {
        $jobs = [];
        foreach (crisis_phase($c['what'], $phase, $c['branch'])[2] as $i => $def) {
            foreach ([0, 1] as $j) {
                if ($def[4 + $j][0] === $kind && isset($open[$i + 1])) {
                    $jobs[$i + 1] = $j;
                }
            }
        }
        $front = crisis_near($jobs ? array_intersect_key($open, $jobs) : $open);
        $job = $jobs[$front] ?? -1;
        $points = $jobs ? $points : max(1, (int)round($points * MCC_CRISIS_OTHER));
    }
    $held = $all = false;
    if ($front > 0 && isset($open[$front])) {
        $f = $open[$front];
        $held = $f['done'] + $points >= $f['need'];
        $db->exec('UPDATE `v4_crisis_fronts` SET `done` = LEAST(`need`, `done` + ?), `lean_a` = `lean_a` + ?, `lean_b` = `lean_b` + ?, `held_at` = ?, `held_by` = ? WHERE `crisis` = ? AND `phase` = ? AND `front` = ?',
            [$points, $job === 0 ? $points : 0, $job === 1 ? $points : 0, $held ? $now : 0, $held ? $userid : 0, $id, $phase, $front]);
        $all = $held && count($open) === 1;
        if ($held) {
            $name = crisis_phase($c['what'], $phase, $c['branch'])[2][$front - 1][0];
            crisis_say($id, 'good', "finished the job at {$name}. Held", $userid, $now);
            wire_post('event', $userid, "finished the job at {$name}, and it is held");
        }
    } else {
        $front = 0;
        $db->exec('UPDATE `v4_crises` SET `stores` = `stores` + ? WHERE `id` = ?', [$points, $id]);        // in hand for the next phase
    }
    $db->run("INSERT INTO `v4_crisis_help` (`crisis`, `userid`, `effort`, `phases`, `{$kind}`, `last_at`) VALUES (?, ?, ?, ?, ?, ?)
              ON DUPLICATE KEY UPDATE `effort` = `effort` + VALUES(`effort`), `phases` = `phases` | VALUES(`phases`), `{$kind}` = `{$kind}` + VALUES(`{$kind}`), `last_at` = VALUES(`last_at`)",
        [$id, $userid, $points, 1 << ($phase - 1), $points, $now]);
    if ($all) {
        // all three are safe: the story moves on as soon as it decently can
        $ends = min((int)$c['phase_ends'], max($now, (int)$c['phase_began'] + (int)(MCC_CRISIS_EARLY * MCC_CRISIS_HOURS[$phase] * 3600)));
        $db->exec('UPDATE `v4_crises` SET `phase_ends` = ? WHERE `id` = ?', [$ends, $id]);
        crisis_setting('engine_crisis', "{$id}:{$c['what']}:{$phase}:{$c['branch']}:{$ends}");
        crisis_setting('engine_crisis_due', min($ends, (int)$c['beat_at']));
    }
    return ['front' => $front, 'counted' => $points, 'held' => $held, 'all' => $all];
}

/** The player's line in a crisis, with today's counts at nought if they are from another day. */
function crisis_mine(int $id, int $userid, bool $lock = false): array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_crisis_help` WHERE `crisis` = ? AND `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$id, $userid])
        ?? ['effort' => 0, 'shifts' => 0, 'phases' => 0, 'day' => '', 'today' => 0, 'own' => 0, 'vote' => '', 'money' => 0, 'crystals' => 0, 'paid' => 0, 'level' => 0, 'last_at' => 0] + array_fill_keys(array_keys(MCC_CRISIS_KINDS), 0);
    return $r['day'] === date('Y-m-d') ? $r : ['today' => 0, 'own' => 0] + $r;
}

// ---------------------------------------------------------------- what a player does

/**
 * What the player has going for them in each kind of work: [kind => [[words, whether they have it, where to get it], ...]].
 * Each is something from another part of the game, and each makes bold work likelier to come off. One query.
 */
function crisis_kit(int $userid): array
{
    global $db;
    $r = $db->row("SELECT `u`.`gang`, `u`.`job`, `u`.`maxwill`, `u`.`equip_primary` + `u`.`equip_secondary` AS `armed`, `u`.`equip_armor`,
        EXISTS (SELECT 1 FROM `v4_motor_cars` WHERE `userid` = `u`.`userid`) AS `car`,
        EXISTS (SELECT 1 FROM `v3_vehicles` WHERE `userid` = `u`.`userid`) AS `ride`, EXISTS (SELECT 1 FROM `coursesdone` WHERE `userid` = `u`.`userid`) AS `course`,
        COALESCE((SELECT `amount` FROM `v3_progress` WHERE `userid` = `u`.`userid` AND `stat` = 'races_won'), 0) AS `races`,
        COALESCE((SELECT `amount` FROM `v3_progress` WHERE `userid` = `u`.`userid` AND `stat` = 'cases'), 0) AS `cases`,
        COALESCE((SELECT `amount` FROM `v3_progress` WHERE `userid` = `u`.`userid` AND `stat` = 'heists'), 0) AS `heists`,
        COALESCE((SELECT `amount` FROM `v3_progress` WHERE `userid` = `u`.`userid` AND `stat` = 'crimes'), 0) AS `crimes`
        FROM `users` AS `u` WHERE `u`.`userid` = ?", [$userid]);
    return [
        'fight' => [['armed and armoured', $r['armed'] > 0 && $r['equip_armor'] > 0, 'inventory.php'], ['a gang behind you', $r['gang'] > 0, 'gangcentral.php']],
        'drive' => [['a car in the lock-up', (bool)$r['car'], 'motors.php'], ['a race won', $r['races'] > 0, 'motors.php']],
        'run' => [['wheels of your own', (bool)$r['ride'], 'vehicles.php'], ['nobody looking for you', heat_facts($userid)['level'] < 2, 'heat.php']],
        'build' => [['a trade', $r['job'] > 0, 'job.php'], ['a house, so a ladder', $r['maxwill'] > 100, 'estate.php']],
        'think' => [['a course finished', (bool)$r['course'], 'education.php'], ['a case cracked', $r['cases'] > 0, 'cases.php']],
        'steal' => [['fifty crimes behind you', $r['crimes'] >= 50, 'criminal.php'], ['a heist pulled off', $r['heists'] > 0, 'heist.php']],
    ];
}

/** The chance that bold work comes off, in percent. */
function crisis_chance(array $kit, bool $wanted): int
{
    [$from, $each, $more] = MCC_CRISIS_CHANCE;
    return $from + $each * count(array_filter($kit, fn (array $k): bool => (bool)$k[1])) + ($wanted ? $more : 0);
}

function crisis_cost(int $max): int
{
    return max(1, (int)ceil($max * MCC_CRISIS_COST));
}

/** EXP for a shift: about what a swing at the Most Wanted gives, less for being safer. */
function crisis_exp(int $level): int
{
    return max(1, intdiv((int)(($level + 1) ** 3 * 2.2), 400));
}

/**
 * One shift. Returns ['error' => why not], or 'ok' (it came off), 'bold', 'points', 'exp', 'kind', 'line' (what happened),
 * 'cost' => [bar, amount], 'wrong' (what it cost if it went wrong) and what crisis_put() says.
 */
function crisis_shift(int $userid, int $id, int $phase, int $front, int $job, bool $bold, ?int $now = null): array
{
    global $db;
    $now ??= time();
    if ($front < 1 || $front > 3 || $job < 0 || $job > 1) {
        return ['error' => 'Pick a job first.'];
    }
    $kits = crisis_kit($userid);
    $out = $db->transaction(function () use ($db, $userid, $id, $phase, $front, $job, $bold, $now, $kits): array {
        $c = crisis_lock($id);
        if ($c === null || (int)$c['phase_ends'] <= $now) {
            return ['error' => 'It has moved on without you. Look again.'];
        }
        if ((int)$c['phase'] !== $phase) {
            return ['error' => 'That is over. The trouble is somewhere else now.'];
        }
        $who = $db->row('SELECT `userid`, `level`, `energy`, `maxenergy`, `brave`, `maxbrave`, `will`, `maxwill`, `hp`, `maxhp`, `hospital`, `jail` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($who === null || $who['hospital'] > 0 || $who['jail'] > 0) {
            return ['error' => 'You are in no position to help anybody.'];
        }
        $mine = crisis_mine($id, $userid, true);
        if ((int)$mine['today'] >= MCC_CRISIS_SHIFTS) {
            return ['error' => 'You have done your ' . MCC_CRISIS_SHIFTS . ' shifts for today. Sleep. It will still be there.'];
        }
        $fronts = crisis_fronts($id, $phase, true);
        $near = crisis_near($fronts);
        if ($near > 0 && $fronts[$front]['held_at'] > 0) {
            return ['error' => 'That one is held. They need hands at the others.'];
        }
        $def = crisis_phase($c['what'], $phase, $c['branch'])[2][$front - 1];
        [$kind, , $line] = $def[4 + $job];
        $bar = MCC_CRISIS_KINDS[$kind][1];
        $cost = crisis_cost((int)$who["max{$bar}"]);
        if (!bar_spend($userid, $bar, $cost)) {
            return ['error' => "You need {$cost} {$bar} for that."];
        }
        $wants = crisis_wants($c, $front, $now);
        $wanted = $wants !== null && $wants['job'] === $job;
        $ok = !$bold || random_int(1, 100) <= crisis_chance($kits[$kind], $wanted);
        $points = !$bold ? MCC_CRISIS_STEADY : ($ok ? random_int(...MCC_CRISIS_BOLD) : MCC_CRISIS_BOLD_FAIL);
        $points = (int)round($points * ($wanted ? MCC_CRISIS_WANTED : 1) * ($front === $near ? MCC_CRISIS_NEAR : 1));
        $put = crisis_put($c, $userid, $kind, $points, $front, $job, $now);
        $db->exec('UPDATE `v4_crisis_help` SET `shifts` = `shifts` + 1, `own` = IF(`day` = ?, `own`, 0), `today` = IF(`day` = ?, `today`, 0) + 1, `day` = ? WHERE `crisis` = ? AND `userid` = ?', [date('Y-m-d'), date('Y-m-d'), date('Y-m-d'), $id, $userid]);
        $exp = (int)bonus_apply(crisis_exp((int)$who['level']), $userid, 'exp_gain');
        $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$exp, $userid]);
        $wrong = [];
        if (!$ok) {
            [$line, $how] = MCC_CRISIS_WRONG[$kind];
            if ($how === 'hospital') {
                $wrong = ['hospital' => max(1, (int)bonus_apply(random_int(5, 10), $userid, 'hospital_time'))];
                $db->exec('UPDATE `users` SET `hospital` = GREATEST(`hospital`, ?), `hospreason` = ? WHERE `userid` = ?', [$wrong['hospital'], 'Hurt helping out at ' . e($def[0]), $userid]);
            } elseif ($how === 'heat') {
                $wrong = ['heat' => 10];
            } else {
                $lose = min((int)$who[$how] - ($how === $bar ? $cost : 0) - 1, (int)ceil($who["max{$how}"] / 5));
                $wrong = $lose > 0 && bar_spend($userid, $how, $lose) ? [$how => $lose] : [];
            }
        }
        return ['error' => '', 'ok' => $ok, 'bold' => $bold, 'points' => $points, 'wanted' => $wanted, 'exp' => $exp, 'kind' => $kind, 'line' => $line, 'where' => $def[0], 'cost' => [$bar, $cost], 'wrong' => $wrong] + $put;
    });
    if (isset($out['wrong']['heat'])) {
        heat_add($userid, $out['wrong']['heat'], 'were seen running away from ' . $out['where']);
    }
    return $out;
}

/** Something a player did that was not on this page. $points as in MCC_CRISIS_OWN; the day's limit is kept here. It is written down after the page has gone out. */
function crisis_help(int $userid, string $kind, int $points): void
{
    if ($points < 1 || $userid < 1 || !isset(MCC_CRISIS_KINDS[$kind]) || crisis_on() === null) {
        return;
    }
    if (!isset($GLOBALS['mcc_crisis_queue'])) {
        $GLOBALS['mcc_crisis_queue'] = [];
        register_shutdown_function('crisis_flush');         // so that no page waits on this, or holds its own locks while it is done
    }
    $GLOBALS['mcc_crisis_queue'][$userid][$kind] = ($GLOBALS['mcc_crisis_queue'][$userid][$kind] ?? 0) + $points;
}

/** Listens to every counter (engine/Progress.php). */
function crisis_count(int $userid, string $stat, int $added, int $total): void
{
    if (isset(MCC_CRISIS_OWN[$stat])) {
        [$kind, $each] = MCC_CRISIS_OWN[$stat];
        crisis_help($userid, $kind, $each * ($stat === 'boss_damage' ? 1 : min(MCC_CRISIS_OWN_DAY, $added)));
    }
}

function crisis_flush(): void
{
    global $db;
    $todo = $GLOBALS['mcc_crisis_queue'] ?? [];
    $on = crisis_on();
    $GLOBALS['mcc_crisis_queue'] = $todo ? [] : ($GLOBALS['mcc_crisis_queue'] ?? null);
    if (!$todo || $on === null) {
        return;
    }
    ksort($todo);
    $now = time();
    $today = date('Y-m-d');
    foreach ($todo as $userid => $work) {
        $db->transaction(function () use ($db, $on, $userid, $work, $now, $today): void {
            $c = crisis_lock($on['id']);
            if ($c === null || (int)$c['phase_ends'] <= $now) {
                return;
            }
            $left = MCC_CRISIS_OWN_DAY - (int)crisis_mine($on['id'], $userid, true)['own'];
            foreach ($work as $kind => $points) {
                $points = min($points, $left);
                if ($points > 0) {
                    crisis_put($c, $userid, $kind, $points, 0, -1, $now);
                    $db->exec('UPDATE `v4_crisis_help` SET `today` = IF(`day` = ?, `today`, 0), `own` = IF(`day` = ?, `own`, 0) + ?, `day` = ? WHERE `crisis` = ? AND `userid` = ?', [$today, $today, $points, $today, $on['id'], $userid]);
                    $left -= $points;
                }
            }
        });
    }
}

/** Put your hand up, once. Null when it is done, or why not. */
function crisis_vote(int $userid, int $id, string $side, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    return $db->transaction(function () use ($db, $userid, $id, $side, $now): ?string {
        $c = crisis_lock($id);
        if ($c === null || (int)$c['phase'] !== 2 || (int)$c['phase_ends'] <= $now || crisis_book()[$c['what']]['turn'] !== 'vote') {
            return 'There is no vote to be had just now.';
        }
        if (!in_array($side, ['a', 'b'], true)) {
            return 'Pick a side first.';
        }
        $mine = crisis_mine($id, $userid, true);
        if ((int)$mine['effort'] < MCC_CRISIS_VOTE) {
            return 'Only people who have done something get a say. One shift will do.';
        }
        return $db->exec("UPDATE `v4_crisis_help` SET `vote` = ? WHERE `crisis` = ? AND `userid` = ? AND `vote` = ''", [$side, $id, $userid]) === 1 ? null : 'You have had your vote.';
    });
}

/** How the turning point stands: ['a' => , 'b' => , 'share' => a's, in percent]. Votes, or points of work. */
function crisis_balance(array $c, ?array $fronts = null): array
{
    global $db;
    if (crisis_book()[$c['what']]['turn'] === 'vote') {
        $r = $db->row("SELECT COALESCE(SUM(`vote` = 'a'), 0) AS `a`, COALESCE(SUM(`vote` = 'b'), 0) AS `b` FROM `v4_crisis_help` WHERE `crisis` = ?", [$c['id']]);
    } else {
        $fronts ??= crisis_fronts((int)$c['id'], 2);
        $r = ['a' => array_sum(array_column($fronts, 'lean_a')), 'b' => array_sum(array_column($fronts, 'lean_b'))];
    }
    $sum = $r['a'] + $r['b'];
    return ['a' => (int)$r['a'], 'b' => (int)$r['b'], 'share' => $sum > 0 ? (int)round(100 * $r['a'] / $sum) : 50];
}

function crisis_goods_price(int $level): int
{
    return days_share(MCC_CRISIS_GOODS[0], $level);
}

/** How full the stores are between crises: ['have', 'most']. Two queries. */
function crisis_stores(?int $now = null): array
{
    global $db, $set;
    $now ??= time();
    $factor = (float)$db->value("SELECT `factor` FROM `v4_crises` WHERE `status` = 'over' ORDER BY `id` DESC LIMIT 1", [], 1.0);
    $r = $db->row('SELECT (SELECT COALESCE(SUM(`points`), 0) FROM `v4_crisis_watch` WHERE `used` = 0) AS `have`, (SELECT COUNT(*) FROM `users` WHERE `laston` > ? AND `user_level` > 0' . cast_not_sql('`userid`') . ') AS `players`', [$now - 5 * 86400]);
    return ['have' => (int)$r['have'], 'most' => intdiv(3 * crisis_need((int)$r['players'], 1, $factor, (int)($set['engine_crisis_scale'] ?? 100)) * MCC_CRISIS_STORES, 100)];
}

/** What of the two you have done today: ['watch' => bool, 'goods' => bool]. */
function crisis_today(int $userid): array
{
    global $db;
    $done = array_column($db->all('SELECT `what` FROM `v4_crisis_watch` WHERE `userid` = ? AND `day` = ?', [$userid, date('Y-m-d')]), 'what');
    return ['watch' => in_array('watch', $done, true), 'goods' => in_array('goods', $done, true)];
}

/**
 * Once a day each: stand an hour's watch (between crises only), or pay for a crate of goods (any time; while one is on it
 * goes straight to the front that needs it). Returns ['error'], or 'points', 'money', 'energy', 'exp'.
 */
function crisis_lay_by(int $userid, string $what, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $on = crisis_on();
    if (!in_array($what, ['watch', 'goods'], true) || ($what === 'watch' && $on !== null)) {
        return ['error' => 'Nobody is standing watch now. They are all at work.'];
    }
    if ($on === null) {
        $s = crisis_stores($now);
        if ($s['have'] >= $s['most']) {
            return ['error' => 'The stores are full to the door. There is nothing to do but wait.'];
        }
    }
    return $db->transaction(function () use ($db, $userid, $what, $on, $now): array {
        $c = $on !== null ? crisis_lock($on['id']) : null;
        if ($on !== null && ($c === null || (int)$c['phase_ends'] <= $now)) {
            return ['error' => 'It has moved on without you. Look again.'];
        }
        $who = $db->row('SELECT `level`, `maxenergy`, `hospital`, `jail` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($who === null || $who['hospital'] > 0 || $who['jail'] > 0) {
            return ['error' => 'You are in no position to help anybody.'];
        }
        $points = $what === 'watch' ? MCC_CRISIS_WATCH : MCC_CRISIS_GOODS[1];
        if ($db->exec('INSERT IGNORE INTO `v4_crisis_watch` (`userid`, `day`, `what`, `points`, `used`) VALUES (?, ?, ?, ?, ?)', [$userid, date('Y-m-d'), $what, $points, $c === null ? 0 : 1]) !== 1) {
            return ['error' => $what === 'watch' ? 'You have stood your watch for today.' : 'One crate a day. Leave some for the shops.'];
        }
        $energy = crisis_cost((int)$who['maxenergy']);
        $price = crisis_goods_price((int)$who['level']);
        if ($what === 'watch' ? !bar_spend($userid, 'energy', $energy) : !wallet_take($userid, 'money', $price)) {
            $db->exec('DELETE FROM `v4_crisis_watch` WHERE `userid` = ? AND `day` = ? AND `what` = ?', [$userid, date('Y-m-d'), $what]);
            return ['error' => $what === 'watch' ? "An hour out there takes {$energy} energy." : 'You need ' . money_formatter($price) . ' on you.'];
        }
        $exp = 0;
        if ($what === 'watch') {
            $exp = (int)pace_apply(crisis_exp((int)$who['level']), $userid);
            $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$exp, $userid]);
        }
        $put = $c !== null ? crisis_put($c, $userid, 'run', $points, crisis_near(crisis_fronts((int)$c['id'], (int)$c['phase'], true)), -1, $now) : [];
        return ['error' => '', 'points' => $points, 'money' => $what === 'goods' ? $price : 0, 'energy' => $what === 'watch' ? $energy : 0, 'exp' => $exp] + $put;
    });
}

// ---------------------------------------------------------------- the clock

/**
 * Whatever is due: a front that gets better or worse, a phase that is over, shares to hand out, a rumour, a beginning.
 * Any page calls it when the time in 'engine_crisis_due' has passed; one request takes the job, and it books another try
 * a minute later before it starts, so a job that is cut short is picked up again.
 */
function crisis_tick(?int $now = null): bool
{
    global $db, $set;
    $now ??= time();
    $due = (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_crisis_due'", [], '0');
    if ((int)$due > $now || $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_crisis_due' AND `conf_value` = ?", [(string)($now + 60), $due]) !== 1) {
        return false;
    }
    foreach ($db->all("SELECT `conf_name`, `conf_value` FROM `settings` WHERE `conf_name` IN ('engine_crisis', 'engine_crisis_next', 'engine_crisis_scars')") as $r) {
        $set[$r['conf_name']] = $r['conf_value'];           // another page may have moved it on since this one read them
    }
    $owed = 0;
    foreach ($db->all("SELECT `id` FROM `v4_crises` WHERE `paid` = 0 AND `status` <> 'on' ORDER BY `id` LIMIT 2") as $r) {
        $owed += crisis_pay((int)$r['id']) ? 0 : 1;
    }
    if ($owed > 0) {
        return true;                                   // a big crowd: the next page in a minute carries on
    }
    $id = (int)$db->value("SELECT `id` FROM `v4_crises` WHERE `status` = 'on' ORDER BY `id` DESC LIMIT 1", [], 0);
    if ($id > 0) {
        $said = crisis_alone(fn (): string => crisis_move($id, $now)) ?? '';
        if ($said !== '') {
            crisis_tell($said, $id);
        }
        if ($said === 'end') {
            crisis_pay($id);
        }
        return true;
    }
    if ((int)($set['engine_crisis_auto'] ?? 1) !== 1) {
        crisis_setting('engine_crisis_due', $now + 86400);
        return true;
    }
    $next = crisis_coming();
    if ($next === null) {
        $last = (int)$db->value('SELECT MAX(`closed_at`) FROM `v4_crises`', [], 0);
        crisis_plan(max($now + 3 * 86400, $last + MCC_CRISIS_REST * 86400));
        $next = crisis_coming();
    } elseif ($next['at'] <= $now) {
        if (crisis_clash($now, $now + crisis_length()) !== '') {
            crisis_plan($now + 86400, $next['what']);        // somebody has filled the week since it was chosen
            $next = crisis_coming();
        } else {
            crisis_start($next['what'], 0, $now);
            return true;
        }
    }
    if (!$next['told'] && $next['at'] - MCC_CRISIS_RUMOUR <= $now) {
        wire_post('event', 0, $next['rumour']);
        crisis_setting('engine_crisis_next', "{$next['what']}:{$next['at']}:1");
        $next['told'] = true;
    }
    crisis_setting('engine_crisis_due', min($now + 86400, max($now + 60, $next['told'] ? $next['at'] : $next['at'] - MCC_CRISIS_RUMOUR)));
    return true;
}

/** Move the crisis along if it is time. Returns 'phase' or 'end' when it did, or ''. */
function crisis_move(int $id, int $now): string
{
    global $db;
    return (string)$db->transaction(function () use ($db, $id, $now): string {
        $c = crisis_lock($id);
        if ($c === null) {
            return '';
        }
        if ((int)$c['phase_ends'] <= $now) {
            return crisis_turn($c, $now);
        }
        if ((int)$c['beat_at'] <= $now) {
            crisis_beat($c, $now);
            $c['beat_at'] = $now + MCC_CRISIS_BEAT;
            $db->exec('UPDATE `v4_crises` SET `beat_at` = ? WHERE `id` = ?', [$c['beat_at'], $id]);
        }
        crisis_setting('engine_crisis_due', min((int)$c['phase_ends'], (int)$c['beat_at']));
        return '';
    });
}

/** Every few hours: the front furthest from where it ought to be by now moves by itself, and somebody says so. */
function crisis_beat(array $c, int $now): void
{
    global $db;
    $time = ($now - (int)$c['phase_began']) / max(1, (int)$c['phase_ends'] - (int)$c['phase_began']);
    $most = null;
    foreach (crisis_fronts((int)$c['id'], (int)$c['phase'], true) as $n => $f) {
        $off = $f['done'] / $f['need'] - $time;
        if ($f['held_at'] === 0 && ($most === null || abs($off) > abs($most[1]))) {
            $most = [$n, $off, $f];
        }
    }
    if ($most === null) {
        return;
    }
    [$n, $off, $f] = $most;
    $def = crisis_phase($c['what'], (int)$c['phase'], $c['branch'])[2][$n - 1];
    $good = $off >= 0;
    // what the front needed to begin with is what it needs now without the moves so far
    $base = $f['need'] - $f['moved'];
    $move = max(1, (int)round($base * MCC_CRISIS_BEAT_BY[$good ? 0 : 1] / 100)) * ($good ? -1 : 1);
    $limit = (int)ceil($base * MCC_CRISIS_BEAT_MOST / 100);
    $moved = max(-$limit, min($limit, $f['moved'] + $move));
    $need = max($f['done'] + 1, $base + $moved);           // good news never finishes a front by itself: somebody has to be there
    $db->exec('UPDATE `v4_crisis_fronts` SET `need` = ?, `moved` = ? WHERE `crisis` = ? AND `phase` = ? AND `front` = ?', [$need, $need - $base, $c['id'], $c['phase'], $n]);
    crisis_say((int)$c['id'], $good ? 'good' : 'bad', $def[$good ? 6 : 7], 0, $now);
}

/** A phase is over: count what was held, find out which way it goes, and open the next, or end it. */
function crisis_turn(array $c, int $now): string
{
    global $db, $set;
    $id = (int)$c['id'];
    $phase = (int)$c['phase'];
    $book = crisis_book()[$c['what']];
    $fronts = crisis_fronts($id, $phase, true);
    $held = count(array_filter($fronts, fn (array $f): bool => $f['held_at'] > 0));
    foreach ($fronts as $n => $f) {
        if ($f['held_at'] === 0) {
            crisis_say($id, 'bad', 'Lost: ' . crisis_phase($c['what'], $phase, $c['branch'])[2][$n - 1][0] . '.', 0, $now);
        }
    }
    $share = array_sum(array_map(fn (array $f): float => $f['done'] / $f['need'], $fronts)) / 3;
    $time = ($now - (int)$c['phase_began']) / (MCC_CRISIS_HOURS[$phase] * 3600);
    // a game that nobody has opened for a week has not failed anything: the clock that counts stops at the phase's own length
    $factor = crisis_learn((float)$c['factor'], $share, min(1.0, $time));
    if ($phase === 3) {
        crisis_close($c, crisis_ending($id, $c['branch']), $factor, $now);
        return 'end';
    }
    $branch = '';
    if ($phase === 2) {
        $b = crisis_balance($c, $fronts);
        $branch = $b['b'] > $b['a'] ? 'b' : 'a';
        [, $a_name, , $b_name] = $book['ask'];
        crisis_say($id, 'turn', ($book['turn'] === 'vote' ? "The vote is in. {$a_name}: {$b['a']}. {$b_name}: {$b['b']}." : "It went the way people worked. {$a_name}: {$b['share']}%. {$b_name}: " . (100 - $b['share']) . '%.'), 0, $now);
    }
    $next = $phase + 1;
    $players = crisis_players($now, 3);
    $need = crisis_need($players, $next, $factor, (int)($set['engine_crisis_scale'] ?? 100));
    $head = min(intdiv(3 * $need * MCC_CRISIS_STORES, 100), (int)$c['stores']);        // work done after everything was held
    $ends = $now + MCC_CRISIS_HOURS[$next] * 3600;
    $db->exec('UPDATE `v4_crises` SET `phase` = ?, `branch` = ?, `phase_began` = ?, `phase_ends` = ?, `beat_at` = ?, `factor` = ?, `players` = ?, `stores` = 0 WHERE `id` = ?', [$next, $branch, $now, $ends, $now + MCC_CRISIS_BEAT, $factor, $players, $id]);
    crisis_open_phase($id, $next, $need, $head, $now);
    [$title, $text] = crisis_phase($c['what'], $next, $branch);
    crisis_say($id, 'turn', "{$title}. {$text}", 0, $now);
    wire_post('event', 0, "{$book['name']}: {$title}. " . ['Nothing', 'One of three fronts', 'Two of three fronts', 'Every front'][$held] . ' held');
    if ($phase === 2) {
        // whoever has been helping, and knows somebody with a telephone, hears about it
        $db->run('INSERT INTO `v4_phone_msgs` (`userid`, `who`, `me`, `seen`, `at`, `text`) SELECT `h`.`userid`, MIN(`p`.`who`), 0, 0, ?, ? FROM `v4_crisis_help` AS `h` INNER JOIN `v4_phone_contacts` AS `p` ON `p`.`userid` = `h`.`userid`
                  WHERE `h`.`crisis` = ? AND `h`.`effort` >= ? GROUP BY `h`.`userid`', [$now, $book['ring'], $id, MCC_CRISIS_VOTE]);
    }
    crisis_setting('engine_crisis', "{$id}:{$c['what']}:{$next}:{$branch}:{$ends}");
    crisis_setting('engine_crisis_due', $now + MCC_CRISIS_BEAT);
    return 'phase';
}

/** How it ends, from every front that was held. The last three count double. */
function crisis_ending(int $id, string $branch): string
{
    global $db;
    $held = [1 => 0, 2 => 0, 3 => 0];
    foreach ($db->all('SELECT `phase`, COUNT(*) AS `n` FROM `v4_crisis_fronts` WHERE `crisis` = ? AND `held_at` > 0 GROUP BY `phase`', [$id]) as $r) {
        $held[(int)$r['phase']] = (int)$r['n'];
    }
    return crisis_verdict($held, $branch);
}

function crisis_verdict(array $held, string $branch): string
{
    $points = $held[1] + $held[2] + 2 * $held[3];          // of twelve
    return $held[3] >= 2 && $points >= 8 ? ($branch ?: 'a') : ($held[3] >= 2 || $points >= 5 ? 'hard' : 'lost');
}

/** The end. The shares are worked out and handed over by crisis_pay(). $c is locked. */
function crisis_close(array $c, string $ending, float $factor, int $now): void
{
    global $db;
    $id = (int)$c['id'];
    $off = $ending === 'off';
    $db->exec('UPDATE `v4_crises` SET `status` = ?, `ending` = ?, `closed_at` = ?, `factor` = ? WHERE `id` = ?', [$off ? 'stopped' : 'over', $ending, $now, $factor, $id]);
    $book = crisis_book()[$c['what']];
    if ($off) {
        crisis_say($id, 'turn', 'It has been called off. Whoever helped is paid for what they did.', 0, $now);
        wire_post('event', 0, "{$book['name']}: it is over, by order. Whoever helped is paid for what they did");
    } else {
        [$title, $text, , , $mark] = $book['ends'][$ending];
        crisis_say($id, 'turn', "{$title}. {$text}", 0, $now);
        wire_post('event', 0, "{$book['name']} is over: {$title}. {$mark}");
        $keep = array_map(fn (array $s): string => "{$s['what']}.{$s['ending']}.{$s['until']}", array_filter(array_reverse(crisis_scars($now)), fn (array $s): bool => $s['what'] !== $c['what']));
        crisis_setting('engine_crisis_scars', implode(',', array_slice([...$keep, "{$c['what']}.{$ending}." . ($now + MCC_CRISIS_SCAR_DAYS * 86400)], -3)));
    }
    crisis_setting('engine_crisis', '');
    crisis_setting('engine_crisis_due', $now);             // the next page hands out the shares, and lines up another
}

/** Money and gold for somebody's effort. */
function crisis_share(int $effort, int $level, string $ending): array
{
    [$percent, $crystals] = MCC_CRISIS_PAY[$ending] ?? MCC_CRISIS_PAY['lost'];
    $real = $effort >= MCC_CRISIS_REAL;
    $part = ($real ? MCC_CRISIS_EVEN : 0) + (1 - MCC_CRISIS_EVEN) * min(1, $effort / MCC_CRISIS_FULL);
    return ['money' => days_share($percent * $part, $level), 'crystals' => $real ? $crystals : 0];
}

/**
 * Hand out the shares of a crisis that is over, fifty players to a transaction. Their lines are locked while unpaid, and
 * marked in the same transaction as the money moves, so nobody is paid twice and nobody is missed if a page dies half way.
 * True when everybody has been.
 */
function crisis_pay(int $id, int $rounds = 3): bool
{
    global $db;
    $c = $db->row("SELECT * FROM `v4_crises` WHERE `id` = ? AND `status` <> 'on'", [$id]);
    if ($c === null || (int)$c['paid'] === 1) {
        return true;
    }
    $book = crisis_book()[$c['what']];
    do {
        $n = $db->transaction(function () use ($db, $id, $c, $book): int {
            $rows = $db->all('SELECT `h`.`userid`, `h`.`effort`, `u`.`level` FROM `v4_crisis_help` AS `h` LEFT JOIN `users` AS `u` ON `u`.`userid` = `h`.`userid` WHERE `h`.`crisis` = ? AND `h`.`paid` = 0 ORDER BY `h`.`userid` LIMIT 50 FOR UPDATE', [$id]);
            foreach ($rows as $r) {
                $who = (int)$r['userid'];
                $s = $r['level'] === null ? ['money' => 0, 'crystals' => 0] : crisis_share((int)$r['effort'], (int)$r['level'], $c['ending']);
                $db->exec('UPDATE `v4_crisis_help` SET `paid` = 1, `level` = ?, `money` = ?, `crystals` = ? WHERE `crisis` = ? AND `userid` = ?', [(int)$r['level'], $s['money'], $s['crystals'], $id, $who]);
                if ($r['level'] === null) {
                    continue;
                }
                $db->exec('UPDATE `users` SET `money` = `money` + ?, `crystals` = `crystals` + ? WHERE `userid` = ?', [$s['money'], $s['crystals'], $who]);
                foreach ($s as $wallet => $n) {
                    if ($n > 0) {
                        $db->insert('v3_ledger', ['userid' => $who, 'wallet' => $wallet, 'delta' => $n, 'at' => time(), 'page' => 'crisis.php', 'note' => substr($book['name'], 0, 80)]);
                    }
                }
                $kept = $c['ending'] !== 'off' && (int)$r['effort'] >= MCC_CRISIS_REAL ? ', and something to keep: ' . e(lcfirst($book['keep'][0])) : '';
                event_add($who, e($book['name']) . ' is over. Your share: ' . money_formatter($s['money']) . ($s['crystals'] > 0 ? " and {$s['crystals']} gold" : '') . "{$kept}. <a href='crisis.php'>How it ended</a>");
            }
            return count($rows);
        });
    } while ($n === 50 && --$rounds > 0);
    if ($n < 50) {
        $db->exec('UPDATE `v4_crises` SET `paid` = 1 WHERE `id` = ?', [$id]);
        return true;
    }
    return false;
}

/** Staff have had enough of it. Null when it is done, or why not. */
function crisis_stop(int $id, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $why = crisis_alone(fn (): string => (string)$db->transaction(function () use ($id, $now): string {
        $c = crisis_lock($id);
        if ($c === null) {
            return 'That one is over already.';
        }
        crisis_close($c, 'off', (float)$c['factor'], $now);
        return '';
    }));
    if ($why === '') {
        crisis_tell('end', $id);
    }
    return $why === '' ? null : ($why ?? 'Somebody else is moving it along. Try again.');
}

/** Staff change how long is left of a phase, and how much the open fronts need, in percent of what they need now. Null when it is done, or why not. */
function crisis_tune(int $id, int $hours, int $percent, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    if ($hours < 0 || $hours > 96 || $percent < 25 || $percent > 400) {
        return 'Between nought and 96 hours left, and 25 to 400 percent.';
    }
    return $db->transaction(function () use ($db, $id, $hours, $percent, $now): ?string {
        $c = crisis_lock($id);
        if ($c === null) {
            return 'That one is over already.';
        }
        $ends = $now + $hours * 3600;
        $db->exec('UPDATE `v4_crises` SET `phase_ends` = ? WHERE `id` = ?', [$ends, $id]);
        $db->exec('UPDATE `v4_crisis_fronts` SET `need` = GREATEST(`done` + 1, ROUND(`need` * ? / 100)), `moved` = 0 WHERE `crisis` = ? AND `phase` = ? AND `held_at` = 0', [$percent, $id, $c['phase']]);
        crisis_setting('engine_crisis', "{$id}:{$c['what']}:{$c['phase']}:{$c['branch']}:{$ends}");
        crisis_setting('engine_crisis_due', min($ends, (int)$c['beat_at']));
        return null;
    });
}

// ---------------------------------------------------------------- the rest of the game

/** First in the queue for the skyline's line, only to look at the clock: it never adds a line there itself. Whatever is due is done after the page has gone out, so it is never added to somebody's wait. */
function crisis_clock(array $ir): string
{
    global $set;
    if (time() >= (int)($set['engine_crisis_due'] ?? PHP_INT_MAX)) {
        register_shutdown_function(crisis_tick(...), null);
    }
    return '';
}

/** The line under the skyline: what is on, or, one quarter of an hour in four, the newest mark the last ones left. A happening or a contest has it first. */
function crisis_scene(array $ir): string
{
    if (happening_now() !== null) {
        return '';
    }
    $on = crisis_on();
    if ($on !== null) {
        return "<a href='crisis.php'>" . e($on['book']['name']) . '</a>. ' . e(crisis_phase($on['what'], $on['phase'], $on['branch'])[0]);
    }
    $s = intdiv(time(), 900) % 4 === 0 ? crisis_scars()[0] ?? null : null;
    return $s === null ? '' : "<a href='crisis.php'>" . e($s['mark']) . '</a>';
}

bonus_provide('crisis_bonus', 'Trouble in the city', 'crisis.php');
$GLOBALS['mcc_progress_listeners'][] = 'crisis_count';       // as progress_listen()
$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'crisis_clock');
$GLOBALS['mcc_scene_notes'][] = 'crisis_scene';
