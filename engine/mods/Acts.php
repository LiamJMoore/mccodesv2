<?php
declare(strict_types=1);

/**
 * LMCodes: what comes over a city that nobody in it did. A fire, an earthquake, a hard winter, a good year: some of it by itself, seldom, by the season and the sky
 * (ActsSky.php), and all of it when an administrator says so (staff_acts.php). After that everybody deals with it by the rules they already had.
 *
 * ONE ACT is one row in v4_act, and one city has one at a time. It goes through the stages of its kind (MCC_ACTS), by the clock and not by how often it is looked at, so a game that
 * stood still goes on from where it ought to be. act_step(), a house step, does a small piece at a time.
 *
 *   ActsHard.php    fire, quake, storm               ActsSeason.php  heat, cold, harvest          ActsGood.php    gold, comet, good
 *   ActsTown.php    blocks, companies, who is hurt or has to sleep somewhere else, what is short   ActsRelief.php  the relief fund, the Don, the neighbours, rebuilding, the verdict
 *   ActsWork.php    what a player can do about it (disaster.php)                                   ActsSky.php     what comes by itself
 *   ActsView.php    what the two pages show           engine/acts/words.php   what is said
 *
 * PLAYERS. No act takes anything from one: no hospital, cell, money, goods, gang, company, office, block, racket or clout. Only residents (`user_level` = 0) are hurt or moved, only companies
 * with nobody but residents in them are damaged (string_firm_free()), and a player who is Don is asked nothing, pays for nothing and is judged for nothing. A player can do well out of it by
 * turning up, and badly only by what they chose to do themselves.
 *
 * MONEY. The relief fund is `fund`, and act_fund() is the only thing that moves it: a line in v4_act_money for each time, in the transaction of whoever is at the other end. It comes from the
 * Hall, from neighbours, from residents with something to spare and from any player who wants to; it goes to whoever does the work and to what has to be bought; and what is left goes to the Hall.
 *
 * The record (power_note()) hears of what happened and never of who asked for it. The staff log has that.
 *
 * Locks, in this order: the row in v4_act, v4_act_blocks by cell, companies by number, people by number, gangs by number, v4_hall_fund by city, the other v4_act_ tables. Whoever starts a
 * transaction that will move the fund or a block takes the act's row first (act_get($id, true)). The step alone writes `stage`, `next`, `ends` and `st` (act_keep()); everybody else changes
 * only the counters, with act_count(), and the tables beside it.
 */
const MCC_ACT_EVERY = 45;                  // seconds between two steps
const MCC_ACT_MS = 7.0;                    // small pieces are done one after another for this long, and no longer
const MCC_ACT_PIECES = 6;                  // ...or this many of them
const MCC_ACT_MOST = 3;                    // cities that have one at the same time
const MCC_ACT_REST = 1;                    // days before an administrator can send the same thing to the same city again
const MCC_ACT_KEEP = 45 * 86400;           // how long the blocks, the people, the turns and the book of one that is over are kept. The act itself stays
const MCC_ACT_TIDY = 6 * 3600;
/**
 * kind => name; icon; line, for the staff page; good, whether it is a stroke of luck; rest, days before the same city can have the same again by itself; stages: key => [what it is called, hours, jobs there are for a player];
 * harm: whether blocks are damaged; short: what there is too little of, or ''. The jobs are MCC_ACT_JOBS in ActsWork.php.
 */
const MCC_ACTS = [
    'fire' => ['name' => 'A great fire', 'icon' => 'heat', 'good' => false, 'rest' => 14, 'harm' => true, 'short' => 'beds', 'line' => 'It starts in one block and goes to the next one while people discuss it. Then the ashes, and then the building.',
        'stages' => ['smoke' => ['Smoke', 1, ['rescue', 'haul', 'guard']], 'burning' => ['The fire', 8, ['rescue', 'haul', 'guard', 'loot']], 'ashes' => ['The ashes', 15, ['rescue', 'haul', 'guard', 'loot', 'build']], 'building' => ['Putting it back', 48, ['haul', 'guard', 'build']]]],
    'quake' => ['name' => 'An earthquake', 'icon' => 'hall', 'good' => false, 'rest' => 30, 'harm' => true, 'short' => 'beds', 'line' => 'All of it in one minute, and then the ones that come after. People are looked for, moved and put up, and the city is propped until it is mended.',
        'stages' => ['shaking' => ['The ground moves', 1, ['rescue', 'guard']], 'digging' => ['Digging', 23, ['rescue', 'haul', 'guard', 'loot']], 'propping' => ['Props and beams', 24, ['haul', 'guard', 'loot', 'build']], 'building' => ['Putting it back', 48, ['haul', 'guard', 'build']]]],
    'storm' => ['name' => 'A great storm', 'icon' => 'storm', 'good' => false, 'rest' => 14, 'harm' => true, 'short' => 'lamp oil', 'line' => 'There are six hours to board things up, and it matters who does. Then the wind, and then the roofs.',
        'stages' => ['warning' => ['Boarding up', 6, ['haul', 'guard', 'build']], 'blowing' => ['The storm', 6, ['rescue', 'guard', 'loot']], 'after' => ['The morning after', 18, ['rescue', 'haul', 'guard', 'loot', 'build']], 'building' => ['Putting it back', 42, ['haul', 'guard', 'build']]]],
    'heat' => ['name' => 'A heatwave', 'icon' => 'sun', 'good' => false, 'rest' => 20, 'harm' => false, 'short' => 'water', 'line' => 'Two days and more of it. Ice and water run short, people are carried indoors and tempers go. Then it rains.',
        'stages' => ['hot' => ['Hot', 18, ['rescue', 'haul', 'guard']], 'dry' => ['The pumps are dry', 36, ['rescue', 'haul', 'guard', 'loot']], 'rain' => ['It rains', 12, ['haul', 'guard']]]],
    'cold' => ['name' => 'A hard winter', 'icon' => 'snow', 'good' => false, 'rest' => 20, 'harm' => true, 'short' => 'coal', 'line' => 'The river freezes, then the pipes, and the coal is on the other side of it. It costs most to those who have least, unless somebody carries it to them.',
        'stages' => ['frost' => ['Frost', 18, ['rescue', 'haul', 'guard']], 'deep' => ['Nothing moves', 42, ['rescue', 'haul', 'guard', 'loot', 'build']], 'thaw' => ['The thaw', 24, ['haul', 'guard', 'build']]]],
    'harvest' => ['name' => 'A bad harvest', 'icon' => 'cart', 'good' => false, 'rest' => 30, 'harm' => false, 'short' => 'bread', 'line' => 'Bread gets dear, then it gets short, and the neighbours have some. What they want for it is up to them.',
        'stages' => ['thin' => ['Thin loaves', 18, ['haul', 'guard']], 'hungry' => ['The queue', 48, ['haul', 'guard', 'loot']], 'carts' => ['The carts come', 18, ['haul', 'guard']]]],
    'gold' => ['name' => 'A gold find', 'icon' => 'gem', 'good' => true, 'rest' => 30, 'harm' => false, 'short' => 'beds', 'line' => 'Somebody finds some, and everybody comes. Those who come pay for a claim, those who dig are paid out of it, and those who sell shovels do best.',
        'stages' => ['word' => ['Word gets out', 6, ['guard', 'haul', 'dig']], 'rush' => ['The rush', 48, ['dig', 'haul', 'guard', 'loot']], 'dregs' => ['The dregs', 12, ['dig', 'haul', 'guard']]]],
    'comet' => ['name' => 'A comet', 'icon' => 'star', 'good' => true, 'rest' => 60, 'harm' => false, 'short' => '', 'line' => 'It does nothing at all. What people do about it is another matter.',
        'stages' => ['seen' => ['A smudge', 12, ['guard', 'haul']], 'near' => ['As big as a coin', 30, ['guard', 'haul', 'loot']], 'gone' => ['Going', 12, ['haul']]]],
    'good' => ['name' => 'A good year', 'icon' => 'trophy', 'good' => true, 'rest' => 30, 'harm' => false, 'short' => '', 'line' => 'Everything comes up, comes in or comes off. Trade is good, and there is more to carry than there are people to carry it.',
        'stages' => ['good' => ['Everything comes up', 60, ['haul', 'guard']], 'feast' => ['The long table', 12, ['haul', 'guard']]]],
];
const MCC_ACT_STRENGTHS = [1 => 'A small one', 2 => 'A bad one', 3 => 'One to date things by'];
const MCC_ACT_STRENGTHS_GOOD = [1 => 'A little', 2 => 'Plenty', 3 => 'More than is good for them'];
const MCC_ACT_COLS = '`id`, `kind`, `slot`, `city`, `strength`, `stage`, `title`, `began`, `next`, `ends`, `ended`, `how`, `staff`, `log_from`, `fund`, `short`, `watch`, `carried`, `found`, `don`, `verdict`, `st`';

/** Not this one, and why. Whatever was half done is undone. */
function act_no(string $why): never
{
    throw new DomainException($why);
}

/* ---- what is said ---- */

function act_words(): array
{
    static $words = null;
    return $words ??= require dirname(__DIR__) . '/acts/words.php';
}

/** One of several lines, always the same one for the same $seed (and in turn for seeds that end in 1, 2, 3 after something else), with {names} put in. A key that has no lines is nothing said. */
function act_line(string $key, string $seed, array $with = []): string
{
    $all = act_words()['lines'][$key] ?? [];
    return $all ? strtr($all[(preg_match('~^(.*\D)(\d+)$~', $seed, $m) ? crc32($m[1]) + (int)$m[2] : crc32($seed)) % count($all)], array_combine(array_map(fn (string $k): string => "{{$k}}", array_keys($with)), array_map(strval(...), $with))) : '';
}

/** On the record, and from $weight 3 up in the residents' own news too, which is how the Wire gets it. $line may be '', and then nothing is said. */
function act_tell(array $a, string $line, int $weight = 2, array $more = []): void
{
    if ($line === '') {
        return;
    }
    power_note('city', 'act', $line, $more + ['weight' => $weight, 'city' => $a['city']]);
    $weight >= 3 && resident_news('power', 0, $line, $a['city'], 3);
}

/* ---- the row ---- */

function act_unpack(?array $row): ?array
{
    if ($row === null) {
        return null;
    }
    foreach ($row as $k => $v) {
        $row[$k] = in_array($k, ['kind', 'slot', 'stage', 'title', 'how', 'st'], true) ? $v : (int)$v;
    }
    $row['st'] = $row['st'] === '' ? [] : firm_unpack_st((string)$row['st']);
    return $row;
}

function act_get(int $id, bool $lock = false): ?array
{
    global $db;
    return act_unpack($db->row('SELECT ' . MCC_ACT_COLS . ' FROM `v4_act` WHERE `id` = ?' . ($lock ? ' FOR UPDATE' : ''), [$id]));
}

/** Everything that is on: id => row, oldest first. One query, kept for the request; and none when the setting says that nothing is (acts_known()). */
function acts_on(bool $fresh = false): array
{
    global $db;
    static $kept = null;
    if ($fresh) {
        $kept = null;
    }
    if ($kept === null && !$fresh && !acts_known()) {
        return [];
    }
    return $kept ??= array_column(array_map(act_unpack(...), $db->all('SELECT ' . MCC_ACT_COLS . ' FROM `v4_act` WHERE `ended` = 0 ORDER BY `id`')), null, 'id');
}

/** What is on, for any page: city => ['id', 'kind', 'stage', 'ends']. In a setting every page has read, so it costs nothing. */
function acts_known(): array
{
    global $set;
    $on = json_decode((string)($set['engine_acts'] ?? ''), true);
    return is_array($on) ? $on : [];
}

function acts_known_keep(): void
{
    $on = [];
    foreach (acts_on(true) as $a) {
        $on[$a['city']] = ['id' => $a['id'], 'kind' => $a['kind'], 'stage' => $a['stage'], 'ends' => $a['ends']];
    }
    setting_put('engine_acts', $on ? (string)json_encode($on) : '');
}

/** The act over this city, or null. */
function act_here(int $city): ?array
{
    $id = (int)(acts_known()[$city]['id'] ?? 0);
    return $id > 0 ? (acts_on()[$id] ?? null) : null;
}

/** Whether a city has trouble of its own, so that nobody is sent there and nobody is asked for anything: a bad act, a flood, or people in bed. $but: an act that does not count. */
function act_trouble(int $city, int $but = 0): bool
{
    $x = acts_known()[$city] ?? null;
    if ($x !== null && (int)$x['id'] !== $but && !MCC_ACTS[$x['kind']]['good']) {
        return true;
    }
    foreach (strings_on() as $s) {
        if (($s['city'] === $city && in_array($s['kind'], ['flood', 'sick'], true)) || ($s['kind'] === 'sick' && isset($s['st']['part'][$city]))) {
            return true;
        }
    }
    return false;
}

/** Nobody whom an act (but $but) or a flood has taken from home and not settled yet: whoever moved them brings them back, and two of them would not. As SQL about `r`. */
function act_unmoved_sql(int $but = 0): string
{
    return "NOT EXISTS (SELECT 1 FROM `v4_act_folk` AS `mf` WHERE `mf`.`userid` = `r`.`userid` AND `mf`.`act` <> {$but} AND `mf`.`state` IN (1, 2, 6)) AND NOT EXISTS (SELECT 1 FROM `v4_string_people` AS `mp` WHERE `mp`.`userid` = `r`.`userid` AND `mp`.`state` < 5)";
}

/** Keep where it is and what it remembers. The step's alone. */
function act_keep(array $a, ?int $next = null): void
{
    global $db;
    $db->exec('UPDATE `v4_act` SET `stage` = ?, `ends` = ?, `st` = ?, `next` = ? WHERE `id` = ? AND `ended` = 0', [$a['stage'], $a['ends'], firm_pack($a['st']), $next ?? $a['next'], $a['id']]);
}

/** More or less of one of the counters, in one statement. `short` stays between 0 and 100, and the rest above nothing. */
function act_count(int $id, string $what, int $by): void
{
    global $db;
    if (!in_array($what, ['short', 'watch', 'carried', 'found'], true)) {
        throw new InvalidArgumentException("Not a counter: {$what}");
    }
    $most = $what === 'short' ? 100 : 1000000;
    $db->exec("UPDATE `v4_act` SET `{$what}` = LEAST({$most}, GREATEST(0, `{$what}` + ?)) WHERE `id` = ?", [$by, $id]);
}

/**
 * Money into the relief fund, or out of it with an amount below nothing. False, with nothing changed, when it does not hold that much. $way: hall, town, gift, firm, claim (in), pay, build, buy, grant, back, loot (out).
 * In the transaction in which the other end pays or is paid, which has the act's row already. $who: the person, $city: the city, at the other end.
 */
function act_fund(int $id, int $amount, string $way, string $note = '', int $who = 0, int $city = 0): bool
{
    global $db;
    if ($amount === 0) {
        return true;
    }
    if ($db->exec('UPDATE `v4_act` SET `fund` = `fund` + ? WHERE `id` = ? AND `fund` + ? >= 0', [$amount, $id, $amount]) !== 1) {
        return false;
    }
    $db->insert('v4_act_money', ['act' => $id, 'at' => time(), 'way' => $way, 'amount' => $amount, 'who' => $who, 'city' => $city, 'note' => substr($note, 0, 160)]);
    return true;
}

/* ---- the clock of one ---- */

/** The stages with when each is over: key => time. They are worked out once, when it begins, and kept in st.at. */
function act_times(string $kind, int $now): array
{
    $at = [];
    foreach (MCC_ACTS[$kind]['stages'] as $key => $stage) {
        $at[$key] = $now += $stage[1] * 3600;
    }
    return $at;
}

/** Which stage it is in by the time, or '' when it is over. */
function act_stage_at(array $a, int $now): string
{
    foreach ($a['st']['at'] ?? [] as $key => $end) {
        if ($now < $end) {
            return (string)$key;
        }
    }
    return '';
}

/** When the stage it is in began, and when it ends: [from, until]. */
function act_span(array $a, ?string $stage = null): array
{
    $from = $a['began'];
    foreach ($a['st']['at'] ?? [] as $key => $end) {
        if ($key === ($stage ?? $a['stage'])) {
            return [$from, (int)$end];
        }
        $from = (int)$end;
    }
    return [$from, $a['ends']];
}

/* ---- setting one going ---- */

function act_args(array $args): array
{
    $out = [];
    foreach (['city', 'strength'] as $k) {
        $out[$k] = max(0, min(2000000000, is_numeric($args[$k] ?? null) ? (int)$args[$k] : 0));
    }
    return $out;
}

/** Why it cannot be done now, or null. Asked for the form, for the second look, and again under the locks. $sky: it wants to come by itself, and then a city has a longer rest. */
function act_bar(string $kind, array $args, bool $lock = false, bool $sky = false): ?string
{
    global $db;
    if (!isset(MCC_ACTS[$kind])) {
        return 'There is no such thing on the list.';
    }
    $args = act_args($args);
    if (!isset(hall_state()[$args['city']])) {
        return 'There is no such city.';
    }
    if (!isset(MCC_ACT_STRENGTHS[$args['strength']])) {
        return 'Say how much of it.';
    }
    $s = resident_settings();
    if (!$s['ready'] || $s['paused']) {
        return 'The residents are standing still. Set them going first, or nobody will do anything about it.';
    }
    $on = $db->all('SELECT `city`, `kind` FROM `v4_act` WHERE `ended` = 0' . ($lock ? ' FOR UPDATE' : ''));
    if (in_array($args['city'], array_map('intval', array_column($on, 'city')), true)) {
        return 'That city has its hands full. One thing at a time.';
    }
    if (count($on) >= MCC_ACT_MOST) {
        return 'There are ' . MCC_ACT_MOST . ' of these on already. Wait for one of them to be over.';
    }
    foreach (strings_on(true) as $x) {
        if (in_array($x['kind'], ['flood', 'sick'], true) && $x['city'] === $args['city']) {
            return $x['kind'] === 'flood' ? 'That city is under water.' : 'They have a sickness there, and that will do.';
        }
    }
    if ((string_homes()[$args['city']] ?? 0) < 12) {
        return 'Hardly anybody lives there.';
    }
    $last = (int)$db->value('SELECT MAX(`ended`) FROM `v4_act` WHERE `kind` = ? AND `city` = ? AND `ended` > 0', [$kind, $args['city']], 0);
    $rest = 86400 * ($sky ? MCC_ACTS[$kind]['rest'] : MCC_ACT_REST);
    if ($last > 0 && $last + $rest > time()) {
        return 'They have only just had that one. Try again on ' . date('l j F, H:i', $last + $rest) . ', or somewhere else.';
    }
    return function_exists("act_{$kind}_bar") ? ("act_{$kind}_bar")($args, $lock) : null;
}

function act_title(string $kind, array $args): string
{
    return MCC_ACTS[$kind]['name'] . ' in ' . city_name($args['city']);
}

/** What it would come to, for the second look: ['why' => why not, or null, 'title', 'lines' => [plain text, ...]]. Nothing is changed. */
function act_plan(string $kind, array $args): array
{
    $args = act_args($args);
    $why = act_bar($kind, $args);
    return ['why' => $why, 'title' => $why === null ? act_title($kind, $args) : '', 'lines' => $why === null && function_exists("act_{$kind}_plan") ? ("act_{$kind}_plan")($args) : []];
}

/** Set one going. $staff: who asked for it, or 0 when nobody did. Returns ['ok' => true, 'id', 'title'] or ['ok' => false, 'why']. */
function act_send(string $kind, array $args, int $staff = 0): array
{
    global $db;
    $args = act_args($args);
    if (($why = act_bar($kind, $args, false, $staff === 0)) !== null) {
        return ['ok' => false, 'why' => $why];
    }
    $do = function () use ($db, $kind, $args, $staff): array {
        hall_state(true);
        try {
            return $db->transaction(function () use ($db, $kind, $args, $staff): array {
                $now = time();
                if (($why = act_bar($kind, $args, true, $staff === 0)) !== null) {
                    act_no($why);
                }
                $title = act_title($kind, $args);
                $at = act_times($kind, $now);
                $st = ['at' => $at, 'seed' => random_int(1, 2000000000)];
                $first = (string)array_key_first($at);
                $id = $db->insert('v4_act', ['kind' => $kind, 'slot' => "city:{$args['city']}", 'city' => $args['city'], 'strength' => $args['strength'], 'stage' => $first, 'title' => substr($title, 0, 160), 'began' => $now, 'next' => $now, 'ends' => end($at),
                    'staff' => $staff, 'log_from' => (int)$db->value('SELECT MAX(`id`) FROM `v4_power_log`', [], 0), 'st' => firm_pack($st)]);
                $a = act_get($id);
                foreach (act_parts($a, 'go') as $go) {
                    $go($a, $now);
                }
                act_turned($a, $first, $now);
                act_keep($a, $now);
                if ($staff > 0 && function_exists('staff_log')) {
                    staff_log("Sent an act of God: {$title}");
                }
                return ['ok' => true, 'id' => $id, 'title' => $title];
            });
        } catch (DomainException $no) {
            return ['ok' => false, 'why' => $no->getMessage()];
        } finally {
            acts_known_keep();
            big_pulses(true);
        }
    };
    // by itself it comes in a house step, which has the residents' lock already
    return $staff > 0 ? string_alone($do, ['ok' => false, 'why' => 'The residents are busy. Try again in a moment.']) : $do();
}

/** The functions of a kind and of the parts that every kind has, for a moment of it, those there are: go (it begins), piece (a small piece), over (it is over). */
function act_parts(array $a, string $what): array
{
    return array_values(array_filter(["act_{$a['kind']}_{$what}", "act_town_{$what}", "act_relief_{$what}"], 'function_exists'));
}

/** What went wrong is a row somebody holds, and will be right in a minute. */
function act_held(Throwable $e): bool
{
    return str_starts_with($e->getMessage(), '1205') || str_starts_with($e->getMessage(), '1213');
}

/** Each part has its moment, by itself: one that goes wrong is undone and written down, and does not keep the others from theirs, or an act from ending. A held row undoes them all, and it is tried again. */
function act_each(array &$a, string $what, mixed ...$with): void
{
    global $db;
    foreach (act_parts($a, $what) as $do) {
        $was = $a;
        try {
            $db->transaction(function () use (&$a, $do, $with): void {
                $do($a, ...$with);
            });
        } catch (Throwable $e) {
            if (act_held($e)) {
                throw $e;
            }
            $a = $was;
            error_log("Residents: acts: {$do}: " . $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine());
        }
    }
}

/** It goes into a stage: act_{kind}_stage(array &$a, string $stage, int $now), and then the same for the town and the relief, and trade there is worked out again. */
function act_turned(array &$a, string $stage, int $now): void
{
    $a['stage'] = $stage;
    act_each($a, 'stage', $stage, $now);
    string_pulse_again($a['city']);
}

/** End one early: what has happened has happened. Why not, or null. */
function act_stop(int $id): ?string
{
    return string_alone(function () use ($id): ?string {
        $a = act_get($id);
        if ($a === null || $a['ended'] > 0) {
            return 'That is over already.';
        }
        if (!act_close($id, 'stopped')) {
            return 'That is over already.';
        }
        if (function_exists('staff_log')) {
            staff_log('Ended an act of God: ' . $a['title']);
        }
        return null;
    }, 'The residents are busy. Try again in a moment.');
}

/** It is over: what is left is settled. Once, whoever gets there first. */
function act_close(int $id, string $how): bool
{
    global $db;
    hall_state(true);
    $did = $db->transaction(function () use ($db, $id, $how): bool {
        $a = act_get($id, true);
        if ($a === null || $a['ended'] > 0) {
            return false;
        }
        act_each($a, 'over', $how);
        $db->exec('UPDATE `v4_act` SET `ended` = ?, `slot` = NULL, `stage` = ?, `how` = ?, `st` = ? WHERE `id` = ?', [time(), 'over', substr($how, 0, 12), firm_pack($a['st']), $id]);
        string_pulse_again($a['city']);
        return true;
    });
    acts_known_keep();
    big_pulses(true);
    return $did;
}

/* ---- the step ---- */

/**
 * The act that has waited longest for a look, a small piece at a time until the time is up. A row somebody holds puts it off for a minute and a half, and anything else that goes wrong for half an hour.
 * A piece is act_{kind|town|relief}_piece(array &$a, int $now): bool, whether it did anything; when none has anything to do it is left alone until the next step or the end of the stage.
 */
function act_step(array &$m = [], ?int $now = null, float $ms = MCC_ACT_MS): int
{
    global $db;
    $began = hrtime(true);
    $now ??= time();
    $pieces = 0;
    foreach (array_map(act_unpack(...), $db->all('SELECT ' . MCC_ACT_COLS . ' FROM `v4_act` WHERE `ended` = 0 AND `next` <= ? ORDER BY `next` LIMIT ' . MCC_ACT_MOST, [$now])) as $a) {
        for ($more = true; $more && $pieces < MCC_ACT_PIECES && ($pieces === 0 || (hrtime(true) - $began) / 1e6 < $ms); $pieces++) {
            $was = $a;
            try {
                $stage = act_stage_at($a, $now);
                if ($stage === '') {                     // it is over
                    act_close($a['id'], 'over');
                    break;
                }
                if ($stage !== $a['stage']) {            // one stage at a time, so that none is left out when the game stood still
                    $keys = array_keys($a['st']['at']);
                    $next = (string)($keys[(int)array_search($a['stage'], $keys, true) + 1] ?? '');
                    if ($next === '') {                  // it is in its last one already: the clock on the wall has been put back
                        break;
                    }
                    $db->transaction(function () use (&$a, $next, $now): void {
                        act_get($a['id'], true);
                        act_turned($a, $next, $now);
                        act_keep($a, $now);
                    });
                    acts_known_keep();
                    continue;
                }
                $more = false;
                foreach (act_parts($a, 'piece') as $piece) {
                    if (($a['st']['off'][$piece] ?? 0) > $now) {
                        continue;
                    }
                    $before = $a;
                    try {
                        $more = $piece($a, $now);
                    } catch (Throwable $e) {             // this one waits for half an hour, and the others do not wait for it
                        if (act_held($e)) {
                            throw $e;
                        }
                        error_log("Residents: acts: {$piece}: " . $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine());
                        $a = $before;
                        $a['st']['off'][$piece] = $now + 1800;
                    }
                    if ($more) {
                        break;
                    }
                }
                $a['next'] = $more ? $now : min($now + MCC_ACT_EVERY, max($now + 1, act_span($a)[1]));
                act_keep($a);
            } catch (Throwable $e) {
                $a = $was;
                $held = act_held($e);
                if (!$held) {
                    error_log('Residents: acts: ' . $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine());
                }
                $db->exec('UPDATE `v4_act` SET `next` = ? WHERE `id` = ? AND `ended` = 0', [$now + ($held ? 90 : 1800), $a['id']]);
                $more = false;
            }
        }
    }
    if ($pieces === 0 && (int)($m['acts_tidy'] ?? 0) < $now - MCC_ACT_TIDY) {
        $m['acts_tidy'] = $now;
        act_tidy($now);
    }
    return $pieces;
}

/** Whether there is anything for the step to do. One query, and none while the setting says nothing is on and it was tidied lately. */
function act_due(array $m, ?int $now = null): bool
{
    global $db;
    $now ??= time();
    return (acts_known() && $db->value('SELECT 1 FROM `v4_act` WHERE `ended` = 0 AND `next` <= ? LIMIT 1', [$now]) !== null) || (int)($m['acts_tidy'] ?? 0) < $now - MCC_ACT_TIDY;
}
resident_house_step('acts', MCC_ACT_EVERY, function (array &$m): void {
    act_step($m);
}, act_due(...));

/** The small print of those that were over long ago, a thousand rows at a time. */
function act_tidy(int $now): void
{
    global $db;
    $before = (int)($db->value('SELECT MIN(`id`) FROM `v4_act` WHERE `ended` = 0 OR `ended` >= ?', [$now - MCC_ACT_KEEP]) ?? (int)$db->value('SELECT MAX(`id`) FROM `v4_act`') + 1);
    foreach (['v4_act_folk', 'v4_act_hands', 'v4_act_money', 'v4_act_blocks', 'v4_act_towns'] as $t) {
        $db->exec("DELETE FROM `{$t}` WHERE `act` < ? ORDER BY `act` LIMIT 1000", [$before]);
    }
    count(acts_known()) !== (int)$db->value('SELECT COUNT(*) FROM `v4_act` WHERE `ended` = 0', [], 0) && acts_known_keep();
}

resident_on_depart(function (int $id): void {
    global $db;
    $db->exec('DELETE FROM `v4_act_folk` WHERE `userid` = ?', [$id]);
});

/* ---- what other parts of the game ask ---- */

/** Reasons for trade in a city to be as it is: [[words, points], ...], for big_reasons(). They last as long as the act. act_{kind}_reasons(array $a, int $city) and act_relief_reasons() have them. */
function act_reasons(int $city): array
{
    $why = [];
    foreach (acts_on(true) as $a) {
        foreach (act_parts($a, 'reasons') as $of) {
            array_push($why, ...$of($a, $city));
        }
    }
    return $why;
}

/** Whether a company is to be left out of the bad times in its city: something is on, or was when they went bad, and a player works there. */
function act_spares(int $city, int $firm): bool
{
    return (acts_known() !== [] || act_slump($city)) && !string_firm_free($firm);      // wherever it is: a comet, or gold next door, takes from trade too
}

/** Whether a slump that is on in a city may be left over from an act: one was on when it began, or had been within the day. It lasts longer than they do. */
function act_slump(int $city): bool
{
    global $db;
    $p = big_pulse($city);
    return $p['state'] === 'slump' && $db->value('SELECT 1 FROM `v4_act` WHERE `ended` >= ? LIMIT 1', [max(1, $p['since'] - 86400)]) !== null;
}
