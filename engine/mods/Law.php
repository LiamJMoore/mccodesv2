<?php
declare(strict_types=1);

/**
 * LMCodes: the law, played. From the hand on the collar to the verdict, and what a verdict does for weeks afterwards.
 *
 * WHERE A CASE COMES FROM. law_arrest() is called when a chase ends in a cell (Chase.php) and, some of the time, when a
 * crime does (Heat.php). It opens a case only for a player of MCC_LAW_LEVEL with MCC_LAW_HEAT on them, without a case
 * already, and MCC_LAW_REST after the last one. The evidence is the heat file: the things they really did.
 *
 * WHAT HAPPENS THEN. v4_law.state says how far it has got:
 *     open    out on bail: hire somebody, and run errands about the evidence, MCC_LAW_ERRANDS a day, until the trial
 *     called  the trial can be walked into for MCC_LAW_CALLED (engine/mods/LawCourt.php)
 *     trial   in the room
 *     guilty  found guilty, with a choice of sentence to make
 *     run     skipped bail; door: the hunter is on the stairs (engine/mods/LawRun.php)
 * and at any time before the trial it can end in a bargain, or in a name given to the prosecutor.
 *
 * WHAT IS LEFT. Convictions stay on the record for MCC_LAW_SPENT and move a few bonuses either way. Probation asks for
 * things for a week and gives a little back. Whoever was informed on sends somebody. None of it is a wait: the longest
 * sentence is MCC_LAW_CELL minutes, crimes alone give up to 180, and the yard (Inside.php) is open all through it.
 *
 * MONEY. This is a sink. A case costs 0 to 14% of a day's work for a lawyer, up to about 10% in errands, and a fine of
 * 4 to 18% if it goes badly; half the lawyer's fee comes back on a win. What it pays: juror's fees, 1% of a day's work
 * a day ($85, $530 and $4,000 at levels 5, 20 and 50), and three unspent convictions are worth +6% on crimes and heists, and cost
 * 12% of wages. tests/v4/law_odds.php plays thousands of trials to see how they come out.
 *
 * Every action goes through law_do(): the player, their row and their case are locked, in that order, and the page
 * sends the `seq` it was drawn with, so a press that arrives twice does nothing the second time. Things that happen by
 * themselves are stored with their time and carried out by law_tick() from the first page after it.
 */
const MCC_LAW_LEVEL = 5;                             // nobody under this is ever charged
const MCC_LAW_HEAT = 3;                              // nor under this heat
const MCC_LAW_REST = 3 * 86400;                      // from the end of one case to the earliest start of the next
const MCC_LAW_CRIME = 35;                            // percent of cells after a crime, with that heat, that become a case; a chase always does
const MCC_LAW_WAIT = 44 * 3600;                      // arrest to trial
const MCC_LAW_CALLED = 3 * 86400;                    // how long the court waits for you
const MCC_LAW_ERRANDS = 3;                           // a day, about the case
const MCC_LAW_SPENT = 21 * 86400;                    // how long a conviction counts
const MCC_LAW_CELL = 45;                             // the longest sentence, in minutes, before jail_time bonuses
const MCC_LAW_TERMS = 7;                             // days of probation
const MCC_LAW_GRASS = [7, 30, 6];                    // days that it hurts to have informed; days before it can be done again; percent of a day's work to square it
const MCC_LAW_RETAIN = [40, 50, 10];                 // a week's retainer, in percent of the fee; percent off the fee; percent off jail time
const MCC_LAW_COSTS = ['pay' => 2.5, 'clerk' => 4, 'bought' => 3, 'envelope' => 6, 'seal' => 60, 'juror' => 1];     // percent of a day's work
/** How likely each kind of witness is to give way to each way of asking. */
const MCC_LAW_ASK = ['proud' => ['talk' => 72, 'pay' => 25, 'lean' => 35], 'afraid' => ['talk' => 48, 'pay' => 45, 'lean' => 82], 'greedy' => ['talk' => 22, 'pay' => 88, 'lean' => 45],
    'honest' => ['talk' => 46, 'pay' => 8, 'lean' => 18], 'muddled' => ['talk' => 80, 'pay' => 50, 'lean' => 30], 'bitter' => ['talk' => 30, 'pay' => 62, 'lean' => 25]];
const MCC_LAW_LOSE = ['clerk' => 58, 'self' => 50, 'motion' => 46, 'quill' => 100];
const MCC_LAW_ALIBI = ['bought' => 42, 'home' => 54, 'gang' => 50, 'work' => 60, 'friend' => 66];     // how well each stands up, in points
const MCC_LAW_QUILL = 3;                             // trust it uses up to have the sergeant lose something

function law_words(string $of): array
{
    return once('law_words', fn (): array => require dirname(__DIR__) . '/law/words.php')[$of];
}

/** Fill in a line: {name} and so on. Plain text in, plain text out. */
function law_say(string $text, array $with = []): string
{
    foreach ($with as $k => $v) {
        $text = str_replace('{' . $k . '}', (string)$v, $text);
    }
    return $text;
}

function law_pick(array $from): mixed
{
    return $from[array_keys($from)[random_int(0, count($from) - 1)]];
}

// ---- the rows

const MCC_LAW_JSON = ['rap', 'terms', 'habits', 'owed'];
const MCC_LAW_CASE_JSON = ['evidence', 'prep', 'court', 'result'];

/** Where a player stands: their row with numbers as numbers and lists as lists. With $lock it is made if need be, and held. */
function law_row(int $userid, bool $lock = false): array
{
    global $db;
    if ($lock) {
        $db->run('INSERT IGNORE INTO `v4_law` (`userid`) VALUES (?)', [$userid]);
    }
    $r = $db->row('SELECT * FROM `v4_law` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid])
        ?? ['userid' => $userid, 'state' => '', 'retained' => '', 'seen' => 1] + array_fill_keys(['seq', 'case_id', 'next', 'retained_until', 'pike', 'terms_until', 'grass_until', 'closed_at', 'stood_at', 'cases', 'walked', 'guilty', 'skipped'], 0);
    foreach ($r as $k => $v) {
        $r[$k] = in_array($k, MCC_LAW_JSON, true) ? (json_decode((string)$v, true) ?: []) : (in_array($k, ['state', 'retained'], true) ? (string)$v : (int)$v);
    }
    return $r + array_fill_keys(MCC_LAW_JSON, []);
}

function law_case(int $id, bool $lock = false): ?array
{
    global $db;
    $c = $db->row('SELECT `c`.*, `u`.`username` FROM `v4_law_cases` AS `c` LEFT JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` WHERE `c`.`id` = ?' . ($lock ? ' FOR UPDATE' : ''), [$id]);
    return $c === null ? null : law_case_open($c);
}

function law_case_open(array $c): array
{
    foreach (['id', 'userid', 'level', 'heat', 'city', 'headline', 'opened', 'trial_at', 'closed'] as $k) {
        $c[$k] = (int)$c[$k];
    }
    foreach (MCC_LAW_CASE_JSON as $k) {
        $c[$k] = json_decode((string)$c[$k], true) ?: [];
    }
    $c['username'] = (string)($c['username'] ?? 'Somebody');
    return $c;
}

/** Write back what has changed since $was. */
function law_keep(string $table, string $key, array $now, array $was, array $json): void
{
    global $db;
    $set = [];
    foreach ($was as $k => $v) {
        if ($k !== 'username' && $now[$k] !== $v) {
            $set[$k] = in_array($k, $json, true) ? json_encode($now[$k]) : $now[$k];
        }
    }
    if ($set) {
        $db->run("UPDATE `{$table}` SET `" . implode('` = ?, `', array_keys($set)) . "` = ? WHERE `{$key}` = ?", [...array_values($set), $was[$key]]);
    }
}

/** When something is next due to happen to this player by itself, or 0. */
function law_next(array $p, ?array $c): int
{
    $t = array_column($p['owed'], 'at');
    if ($p['terms_until'] > 0) {
        $t[] = $p['terms_until'];
    }
    if ($c !== null && $c['state'] !== 'done') {
        if ($p['state'] === 'open') {
            array_push($t, $c['trial_at'], ...array_column($c['prep']['news'], 'at'));
        } elseif ($p['state'] === 'called') {
            $t[] = $c['trial_at'] + MCC_LAW_CALLED;
        } elseif ($p['state'] === 'run') {
            array_push($t, $c['prep']['run']['step_at'], $c['prep']['run']['cold_at']);
        }
    }
    return $t ? (int)min($t) : 0;
}

/**
 * Change something, once. $work is given the player (streets_player), their row, their case or null, and a list for
 * things to do after it is all written (raise heat, post news), and returns an outcome card, or a plain sentence saying
 * why not. It must refuse before it changes anything. $seq null skips the check: for things that come from the game itself.
 */
function law_do(int $userid, ?int $seq, callable $work): string
{
    global $db;
    $later = [];
    $said = $db->transaction(function () use ($db, $userid, $seq, $work, &$later): string {
        $me = streets_player($userid, true);
        $p = law_row($userid, true);
        if ($seq !== null && $p['seq'] !== $seq) {
            return play_outcome('info', 'Already done', 'That had already happened. This is how things stand now.');
        }
        $c = $p['case_id'] > 0 ? law_case($p['case_id'], true) : null;
        [$p0, $c0] = [$p, $c];
        $said = $work($me, $p, $c, $later);
        if (!str_starts_with($said, '<section')) {
            return $said === '' ? '' : play_outcome('info', 'Not now', $said);
        }
        $p['seq']++;
        $p['next'] = law_next($p, $c);
        if ($c0 !== null && $c0['id'] === ($c['id'] ?? 0)) {         // a case that was opened just now is written already
            law_keep('v4_law_cases', 'id', $c, $c0, MCC_LAW_CASE_JSON);
        }
        law_keep('v4_law', 'userid', $p, $p0, MCC_LAW_JSON);
        return $said;
    });
    heat_forget($userid);
    foreach ($later as $then) {
        $then();
    }
    return $said;
}

// ---- small sums

/** What a good head is worth, in points, from 0 to 10. IQ starts at 10 and comes from courses. */
function law_wits(array $me): int
{
    return max(0, min(10, (int)round(5 * log10(max(10.0, $me['IQ']) / 10))));
}

/** How many convictions still count. */
function law_record(array $p, ?int $now = null): int
{
    $now ??= time();
    return count(array_filter($p['rap'], fn (array $r): bool => $r[2] === 1 && $r[0] + MCC_LAW_SPENT > $now));
}

/** What a piece of evidence still weighs: whole, half, or nothing. */
function law_weight(array $e): float
{
    return ['stands' => 1.0, 'shaken' => 0.5, 'gone' => 0.0][$e['st']] * $e['w'];
}

function law_weights(array $c): float
{
    return array_sum(array_map('law_weight', $c['evidence']));
}

function law_retained(array $p, string $lawyer = ''): bool
{
    return $p['retained_until'] > time() && ($lawyer === '' || $p['retained'] === $lawyer);
}

function law_fee(string $lawyer, int $level, array $p): int
{
    $fee = days_share(law_words('lawyers')[$lawyer]['fee'], $level);
    return law_retained($p, $lawyer) ? intdiv($fee * (100 - MCC_LAW_RETAIN[1]), 100) : $fee;
}

function law_retainer(string $lawyer, int $level): int
{
    return days_share(law_words('lawyers')[$lawyer]['fee'] * MCC_LAW_RETAIN[0] / 100, $level);
}

function law_energy(array $me): int
{
    return max(1, (int)ceil($me['maxenergy'] / 15));
}

function law_errands_left(array $c): int
{
    $all = MCC_LAW_ERRANDS + (school_degree((int)$c['userid']) === 'law' ? 1 : 0);
    return $c['prep']['day'] === date('Y-m-d') ? max(0, $all - $c['prep']['used']) : $all;
}

/** How bad it is, from 1: what was proved, who you are, and what the judge makes of it. */
function law_severity(float $proved, array $p, array $c): int
{
    $j = law_words('judges')[$c['judge']];
    return max(1, (int)ceil($proved) + min(3, law_record($p)) + $j['fits'] - $j['kind'] - (int)($c['court']['truth'] ?? 0) - (($c['prep']['envelope'] ?? 0) === 1 ? 2 : 0));
}

function law_fine_percent(int $severity): float
{
    return max(4, min(18, 3 + 1.5 * $severity));
}

/** What the prosecutor would settle for now: ['fine' => $, 'days' => of probation]. It falls as the file does. */
function law_offer(array $p, array $c): array
{
    $s = law_severity(law_weights($c) * 0.6, $p, $c);
    $busy = !empty($c['prep']['busy']);
    $read = school_knows((int)$p['userid'], 'law');          // contract law, from the school (engine/mods/School.php)
    return ['fine' => days_share(law_fine_percent($s) * ($busy ? 0.5 : 0.75) * ($read ? 1 - MCC_SCHOOL_LAW / 100 : 1), $c['level']), 'days' => max(3, ($s > 4 ? 6 : 4) - ($busy ? 1 : 0)) - ($read ? 1 : 0)];
}

/** Take a fine: from the pocket, then from the bank, then out of coins kept where a court can see them. What could not be found is worked off as minutes. ['paid', 'minutes']. */
function law_fine(int $userid, int $sum): array
{
    global $db;
    $r = $db->row('SELECT `money`, `bankmoney` FROM `users` WHERE `userid` = ?', [$userid]);
    $cash = min($sum, max(0, (int)$r['money']));
    $bank = min($sum - $cash, max(0, (int)$r['bankmoney']));
    wallet_take($userid, 'money', $cash);
    wallet_take($userid, 'bankmoney', $bank);
    $paid = $cash + $bank + coins_seize($userid, $sum - $cash - $bank);
    return ['paid' => $paid, 'minutes' => $sum > 0 ? (int)ceil(12 * ($sum - $paid) / $sum) : 0];
}

function law_jail(int $userid, int $minutes, string $why): int
{
    global $db;
    $minutes = arrest_minutes($minutes, $userid);
    $db->exec('UPDATE `users` SET `jail` = GREATEST(`jail`, ?), `jail_reason` = ? WHERE `userid` = ?', [$minutes, $why, $userid]);
    return $minutes;
}

// ---- the arrest

/** The file, as evidence. $file is v4_heat.file; the arrest itself goes on the end. */
function law_evidence(array $file, string $arrest, int $heat): array
{
    $seen = [];
    foreach ($file as [, $points, $why]) {
        $why = (string)$why;
        $seen[$why] = ['why' => $why, 'p' => (int)$points + ($seen[$why]['p'] ?? 0), 'n' => 1 + ($seen[$why]['n'] ?? 0)];
    }
    usort($seen, fn (array $a, array $b): int => $b['p'] <=> $a['p']);
    $seen = array_slice($seen, 0, $heat >= 5 ? 4 : 3);
    $seen[] = ['why' => $arrest, 'p' => 8, 'n' => 1];
    if (count($seen) < 3) {
        $seen[] = ['why' => 'could not say where you were on the Tuesday', 'p' => 1, 'n' => 1];
    }
    $kinds = ['seen', 'thing', 'paper'];
    $turn = random_int(0, 2);
    $things = law_words('things');
    $papers = law_words('papers');
    $people = law_words('witnesses');
    shuffle($things);
    shuffle($papers);
    shuffle($people);
    $out = [];
    foreach ($seen as $i => $s) {
        $w = $s['p'] >= 20 ? 3 : ($s['p'] >= 7 ? 2 : 1);
        $kind = $kinds[($turn + $i) % 3];
        $e = ['why' => $s['why'] . ($s['n'] > 1 ? ', ' . ([2 => 'twice', 3 => 'three times'][$s['n']] ?? 'again and again') : ''), 'w' => $w, 'kind' => $kind, 's' => random_int(34, 60) + 4 * $w, 'st' => 'stands', 'tries' => []];
        if ($kind === 'seen') {
            $nature = law_pick(array_keys(MCC_LAW_ASK));
            $e += ['who' => array_pop($people), 'nature' => $nature, 'clue' => random_int(0, count(law_words('natures')[$nature]) - 1), 'found' => 0];
        } else {
            [$draw, $what] = $kind === 'thing' ? array_pop($things) : array_pop($papers);
            $e += ['draw' => $draw, 'what' => $what];
        }
        $out[] = $e;
    }
    return $out;
}

/** What a piece of evidence is called in a sentence. */
function law_called(array $e): string
{
    return $e['kind'] === 'seen' ? strtok($e['who'], ',') : lcfirst($e['what']);
}

function law_draw_jury(): array
{
    $ids = array_keys(law_words('jurors'));
    shuffle($ids);
    return array_map(fn (int $j): array => ['j' => $j, 'mood' => random_int(-1, 1), 'read' => 0], array_slice($ids, 0, 6));
}

/**
 * Somebody with heat on them is in a cell. Opens a case if one is due and returns its number, or 0. $arrest finishes
 * "You ...", as heat_add() has it. Call it before the heat is taken off, so that $heat is what they were caught with.
 */
function law_arrest(int $userid, int $heat, string $arrest, bool $always = true): int
{
    global $db;
    if ($heat < MCC_LAW_HEAT || (!$always && random_int(1, 100) > MCC_LAW_CRIME)) {
        return 0;
    }
    $now = time();
    $case = 0;
    law_do($userid, null, function (array $me, array &$p, ?array &$c, array &$later) use ($db, $userid, $heat, $arrest, $now, &$case): string {
        if ($me['level'] < MCC_LAW_LEVEL || $p['state'] !== '' || $p['closed_at'] > $now - MCC_LAW_REST) {
            return '';
        }
        $evidence = law_evidence(json_decode((string)$db->value('SELECT `file` FROM `v4_heat` WHERE `userid` = ?', [$userid], ''), true) ?: [], $arrest, $heat);
        $weight = array_sum(array_column($evidence, 'w'));
        $headline = $heat >= 5 || $weight >= 9 || $p['walked'] >= 3 ? 1 : 0;
        $kinds = ['good', 'bad', 'judge', 'find', 'move', 'leak', 'busy'];
        shuffle($kinds);
        $news = [['at' => $now + random_int(9, 19) * 3600, 'what' => $kinds[0]], ['at' => $now + random_int(24, 40) * 3600, 'what' => $kinds[1]]];
        $prep = ['day' => date('Y-m-d'), 'used' => 0, 'news' => $news, 'diary' => [[$now, 'They took your belt, your laces and your name. You were out on bail by the time the tea was cold.']], 'fee' => 0];
        $jury = law_draw_jury();
        // a practised eye: five right on jury service gives one juror away, ten gives two
        $eye = min(2, intdiv((int)$db->value('SELECT COUNT(*) FROM `v4_law_votes` WHERE `userid` = ? AND `was_right` = 1 AND `day` < CURDATE()', [$userid]), 5));
        for ($i = 0; $i < $eye; $i++) {
            $jury[$i]['read'] = 1;
        }
        $case = $db->insert('v4_law_cases', ['userid' => $userid, 'level' => $me['level'], 'heat' => $heat, 'city' => $me['location'], 'headline' => $headline, 'judge' => law_pick(array_keys(law_words('judges'))),
            'prosecutor' => law_pick(array_keys(law_words('prosecutors'))), 'lawyer' => 'pike', 'opened' => $now, 'trial_at' => $now + MCC_LAW_WAIT, 'evidence' => json_encode($evidence), 'prep' => json_encode($prep),
            'court' => json_encode(['jury' => $jury]), 'result' => '[]']);
        $c = law_case($case, true);
        $p = ['state' => 'open', 'case_id' => $case, 'seen' => 0, 'cases' => $p['cases'] + 1] + $p;
        $later[] = fn () => event_add($userid, 'You have been charged, and are out on bail. The trial is on ' . date('l', $now + MCC_LAW_WAIT) . ". <a href='court.php'>Your case</a>");
        if ($headline) {
            $later[] = fn () => wire_post('crime', $userid, 'has been charged on ' . count($evidence) . ' counts, and is out on bail', $me['location']);
        }
        return '<section>';
    });
    return $case;
}

// ---- what happens by itself

function law_diary(array &$c, string $text, ?int $at = null): void
{
    $c['prep']['diary'][] = [$at ?? time(), $text];
    $c['prep']['diary'] = array_slice($c['prep']['diary'], -14);
}

/** The strongest piece of evidence that $fits, or null. */
function law_worst(array $c, ?callable $fits = null): ?int
{
    $best = null;
    foreach ($c['evidence'] as $i => $e) {
        if ($e['st'] !== 'gone' && ($fits === null || $fits($e)) && ($best === null || law_weight($e) > law_weight($c['evidence'][$best]))) {
            $best = $i;
        }
    }
    return $best;
}

/** One turn of events in a case. Returns what the player hears of it. */
function law_news(array &$c, array $n): string
{
    $what = $n['what'];
    $name = $old = '';
    $jury = &$c['court']['jury'];
    if ($what === 'good' || $what === 'bad') {
        foreach ((array)array_rand($jury, 2) as $i) {
            $jury[$i]['mood'] = max(-3, min(3, $jury[$i]['mood'] + ($what === 'good' ? 1 : -1)));
        }
    } elseif ($what === 'judge') {
        $old = law_words('judges')[$c['judge']]['name'];
        if (($c['prep']['envelope'] ?? 0) === 0) {           // nobody takes an envelope to the seaside
            $c['judge'] = law_pick(array_diff(array_keys(law_words('judges')), [$c['judge']]));
            $name = law_words('judges')[$c['judge']]['name'];
        } else {
            $what = 'busy';
        }
    } elseif ($what === 'move') {
        $i = law_worst($c, fn (array $e): bool => $e['kind'] === 'seen' && $e['st'] === 'stands');
        if ($i === null) {
            $what = 'busy';
        } else {
            $c['evidence'][$i]['st'] = 'shaken';
            $name = law_called($c['evidence'][$i]);
        }
    } elseif ($what === 'leak') {
        $i = array_search(0, array_column($jury, 'read'), true);
        if ($i === false) {
            $what = 'busy';
        } else {
            $jury[$i]['read'] = 1;
            $name = lcfirst(law_words('jurors')[$jury[$i]['j']][0]);
        }
    } elseif ($what === 'back') {
        if ($c['evidence'][$n['e']]['st'] !== 'gone') {
            return '';
        }
        $c['evidence'][$n['e']]['st'] = 'shaken';
        $name = law_called($c['evidence'][$n['e']]);
    } elseif ($what === 'told') {
        $c['evidence'][] = ['why' => 'frightened a witness out of the city', 'w' => 2, 'kind' => 'paper', 's' => 55, 'st' => 'stands', 'tries' => [], 'draw' => 'letter', 'what' => 'A letter from a frightened person, in a shaking hand'];
    }
    if ($what === 'find') {
        $i = law_worst($c);
        if ($i === null) {
            $what = 'busy';
        } else {
            $c['evidence'][$i]['s'] = min(90, $c['evidence'][$i]['s'] + 14);
            $name = law_called($c['evidence'][$i]);
        }
    }
    if ($what === 'busy') {
        $c['prep']['busy'] = 1;
    }
    $text = law_say(law_words('news')[$what], ['name' => $name, 'old' => $old]);
    law_diary($c, $text, $n['at']);
    return $text;
}

/** Everything that has come due for a player. The shell calls it when `next` has passed. */
function law_tick(int $userid, int $last_seen = 0): void
{
    global $db;
    $now = time();
    $sent = 0;
    law_do($userid, null, function (array $me, array &$p, ?array &$c, array &$later) use ($db, $userid, $now, $last_seen): string {
        if ($p['next'] === 0 || $p['next'] > $now) {
            return '';
        }
        $tell = function (string $text) use (&$later, $userid): void {
            $later[] = fn () => event_add($userid, $text);
        };
        // somebody who was informed on
        foreach ($p['owed'] as $i => $o) {
            if ($o['at'] <= $now) {
                unset($p['owed'][$i]);
                $took = min(intdiv($me['money'] * 6, 100), days_share(5, $me['level']));
                wallet_take($userid, 'money', $took);
                $db->exec('UPDATE `users` SET `hp` = GREATEST(1, `hp` - ?) WHERE `userid` = ?', [intdiv($me['maxhp'] * 35, 100), $userid]);
                $tell(e(law_say(law_pick(law_words('visits')), ['name' => phone_book()[$o['who']]['name']])) . ($took > 0 ? ' You are ' . money_formatter($took) . ' lighter.' : ''));
            }
        }
        $p['owed'] = array_values($p['owed']);
        if ($p['terms_until'] > 0 && $p['terms_until'] <= $now) {
            law_terms_end($p, $tell);
        }
        if ($c !== null && $p['state'] === 'open') {
            foreach ($c['prep']['news'] as $i => $n) {
                if ($n['at'] <= $now) {
                    unset($c['prep']['news'][$i]);
                    $text = law_news($c, $n);
                    if ($text !== '') {
                        $tell(e($text) . " <a href='court.php'>Your case</a>");
                    }
                }
            }
            $c['prep']['news'] = array_values($c['prep']['news']);
            if ($c['trial_at'] <= $now) {
                $p['state'] = 'called';
                law_diary($c, 'Your name is on the list outside the courtroom.', $c['trial_at']);
                $tell("Your case has been called. The court will wait three days for you. <a href='court.php'>Go in</a>");
            }
        }
        if ($c !== null && $p['state'] === 'called' && $c['trial_at'] + MCC_LAW_CALLED <= $now) {
            if ($last_seen < $c['trial_at']) {               // they have not been in the city at all: nobody is tried for being on holiday
                $c['trial_at'] = $now;
                law_diary($c, 'You were out of the city, and your case was put back.');
                $tell("You were away, so the court put your case back. It is waiting for you now. <a href='court.php'>Go in</a>");
            } else {
                $c['court']['proved'] = law_weights($c) * 0.6;
                $s = law_fine($userid, days_share(law_fine_percent(law_severity($c['court']['proved'], $p, $c)), $c['level']));
                law_close($p, $c, 'absent', ['money' => -$s['paid']], $later);
                $tell('Your case was heard without you, and it was heard against you. The fine was ' . money_formatter($s['paid']) . ". <a href='court.php?v=record'>Your record</a>");
            }
        }
        if ($c !== null && $p['state'] === 'run') {
            law_run_tick($p, $c, $now, $tell, $later);
        }
        return '<section>';
    });
}

// ---- the end of a case

/** Whether each way a case can end is a conviction. */
const MCC_LAW_ENDS = ['dismissed' => 0, 'walked' => 0, 'hung' => 0, 'guilty' => 1, 'deal' => 1, 'absent' => 1, 'grass' => 0, 'cold' => 0];

/** Close a case and write it on the record. $result is kept for the page: what it came to, in play_outcome()'s names. */
function law_close(array &$p, array &$c, string $verdict, array $result, array &$later): void
{
    $now = time();
    $guilty = MCC_LAW_ENDS[$verdict];
    $c = ['state' => 'done', 'closed' => $now, 'verdict' => $verdict, 'result' => $result + ['front' => random_int(0, count(law_words('fronts')[$verdict]) - 1)]] + $c;
    $p['rap'] = array_slice([[$now, $verdict, $guilty, $c['id']], ...$p['rap']], 0, 14);
    $p['guilty'] += $guilty;
    $p['walked'] += in_array($verdict, ['walked', 'dismissed'], true) ? 1 : 0;
    $p['skipped'] += $verdict === 'cold' ? 1 : 0;
    $p['pike'] = min(9, $p['pike'] + ($c['lawyer'] === 'pike' && isset($c['court']['round']) ? 1 : 0));
    [$p['state'], $p['closed_at']] = ['', $now];
    $userid = $c['userid'];
    if ($c['headline'] && $verdict !== 'grass') {
        $say = ['dismissed' => 'was in court for nine minutes: there was no case to answer', 'walked' => 'was found not guilty, and walked out by the front door', 'hung' => 'has split a jury down the middle, and gone home', 'guilty' => 'was found guilty before ' . law_words('judges')[$c['judge']]['name'],
            'deal' => 'has made a bargain with the prosecutor', 'absent' => 'was tried without being there, and lost', 'cold' => 'skipped bail, and has not been found'][$verdict];
        $later[] = fn () => wire_post('crime', $userid, $say, $c['city']);
    }
    $later[] = function () use ($c, $verdict): void {        // whoever stood up for them hears how it went
        global $db;
        foreach ($db->all('SELECT `userid` FROM `v4_law_stood` WHERE `case_id` = ?', [$c['id']]) as $w) {
            event_add((int)$w['userid'], "You stood up for <a href='viewuser.php?u={$c['userid']}'>" . e($c['username']) . '</a> in court. How it ended: ' . strtolower(law_words('verdicts')[$verdict][0]) . ". <a href='court.php?c={$c['id']}'>The case</a>");
        }
    };
}

/** Settle with the prosecutor. $shown is the fine that was on the page: if it has moved since, nothing is signed. */
function law_deal(int $userid, int $seq, int $shown): string
{
    return law_do($userid, $seq, function (array $me, array &$p, ?array &$c, array &$later) use ($userid, $shown): string {
        if ($c === null || !in_array($p['state'], ['open', 'called'], true)) {
            return 'There is nothing to bargain over.';
        }
        $o = law_offer($p, $c);
        if ($o['fine'] !== $shown) {
            return 'The offer has changed since you looked. Read it again before you sign it.';
        }
        $f = law_fine($userid, $o['fine']);
        $jail = $f['minutes'] > 0 ? law_jail($userid, $f['minutes'], 'Could not pay a fine') : 0;
        law_terms_start($p, $o['days'], 1);
        law_close($p, $c, 'deal', ['money' => -$f['paid'], 'jail' => $jail, 'days' => $o['days']], $later);
        return play_outcome('info', law_words('verdicts')['deal'][0], e(law_say(law_words('verdicts')['deal'][1], law_names($c))) . " You are on probation for {$o['days']} days.", ['money' => -$f['paid'], 'jail' => $jail]);
    });
}

/** Give them somebody else. The case is burned, and so is a bridge. */
function law_inform(int $userid, int $seq, string $who): string
{
    return law_do($userid, $seq, function (array $me, array &$p, ?array &$c, array &$later) use ($userid, $who): string {
        if ($c === null || !in_array($p['state'], ['open', 'called'], true)) {
            return 'Nobody is asking you for a name.';
        }
        if (!isset(phone_book()[$who]) || !phone_knows($userid, $who)) {
            return 'You do not know anything about them that is worth having.';
        }
        if (law_informed_lately($p)) {
            return 'You gave them a name not long ago. They would like to see how that one turns out first.';
        }
        $b = phone_book()[$who];
        $now = time();
        $p['grass_until'] = $now + MCC_LAW_GRASS[0] * 86400;
        $p['owed'][] = ['at' => $now + random_int(40, 96) * 3600, 'who' => $who];
        law_close($p, $c, 'grass', ['who' => $who], $later);
        phone_trust($userid, $who, -8);
        phone_say($userid, $who, law_words('named')[$who], $now + 1200);
        if (phone_knows($userid, $b['rival'])) {
            phone_trust($userid, $b['rival'], 2);
            phone_say($userid, $b['rival'], phone_book()[$b['rival']]['glad'], $now + 2400);
        }
        $later[] = fn () => wire_post('crime', 0, $b['name'] . ' was taken in for questioning. Somebody has been talking', $me['location']);
        return play_outcome('info', law_words('verdicts')['grass'][0], e(law_words('verdicts')['grass'][1]) . ' ' . e($b['name']) . ' will find out who it was. They always do.');
    });
}

function law_informed_lately(array $p): bool
{
    return $p['grass_until'] > time() - (MCC_LAW_GRASS[1] - MCC_LAW_GRASS[0]) * 86400;
}

/** Pay whoever was informed on, before they send somebody. */
function law_square(int $userid, int $seq): string
{
    return law_do($userid, $seq, function (array $me, array &$p, ?array &$c, array &$later) use ($userid): string {
        if (!$p['owed']) {
            return 'Nobody is owed anything.';
        }
        $sum = days_share(MCC_LAW_GRASS[2], $me['level']);
        if (!wallet_take($userid, 'money', $sum)) {
            return 'That would take ' . money_formatter($sum) . ' on you.';
        }
        $o = array_shift($p['owed']);
        phone_say($userid, $o['who'], 'I have it. We are not friends. But we are even.');
        return play_outcome('info', 'Paid, in a plain envelope', e(phone_book()[$o['who']]['name']) . ' will not be sending anybody.', ['money' => -$sum]);
    });
}

// ---- lawyers

function law_hire(int $userid, int $seq, string $who, bool $retain): string
{
    return law_do($userid, $seq, function (array $me, array &$p, ?array &$c, array &$later) use ($userid, $who, $retain): string {
        $l = law_words('lawyers')[$who] ?? null;
        if ($l === null) {
            return 'There is nobody of that name on the brass plate.';
        }
        if ($retain) {
            if ($l['fee'] === 0) {
                return $l['name'] . ' cannot be retained. He belongs to the court.';
            }
            if (law_retained($p) && ($p['retained'] !== $who || $p['retained_until'] > time() + 7 * 86400)) {
                return $p['retained'] === $who ? 'That is paid for already.' : 'You have somebody on a retainer. Lawyers do not share.';
            }
            $sum = law_retainer($who, $me['level']);
            if (!wallet_take($userid, 'money', $sum)) {
                return 'You need ' . money_formatter($sum) . ' on you.';
            }
            $p['retained_until'] = max(time(), $p['retained'] === $who ? $p['retained_until'] : 0) + 7 * 86400;
            $p['retained'] = $who;
            return play_outcome('win', $l['name'] . ' is yours for the week', 'Half price if it comes to a trial, and a voice at the station that takes a tenth off any time inside.', ['money' => -$sum]);
        }
        if ($c === null || !in_array($p['state'], ['open', 'called'], true)) {
            return 'You have no case for anybody to take.';
        }
        if ($c['lawyer'] === $who) {
            return $l['name'] . ' has your file already.';
        }
        if ($who === 'halloran' && !empty($c['prep']['dirty'])) {
            return 'Mrs Halloran has heard how you have been going about it, and will not take the file.';
        }
        $fee = law_fee($who, $me['level'], $p);
        if (!wallet_take($userid, 'money', $fee)) {
            return 'You need ' . money_formatter($fee) . ' on you.';
        }
        $c['prep']['fee'] = $fee;
        $c['lawyer'] = $who;
        law_diary($c, $l['name'] . ' has your file.');
        return play_outcome('win', $l['name'] . ' has your file', e($l['flaw']), ['money' => -$fee]);
    });
}

/** You have done something that Mrs Halloran will not stand next to. */
function law_dirty(array &$c): string
{
    $c['prep']['dirty'] = 1;
    if ($c['lawyer'] !== 'halloran') {
        return '';
    }
    $c['lawyer'] = 'pike';
    $c['prep']['fee'] = 0;
    law_diary($c, 'Mrs Halloran sent your file back, without a note. Wendell Pike has it now.');
    return ' Mrs Halloran has sent your file back. She has kept the fee.';
}

// ---- errands

/** Which alibis this player could find, with why not: [source => '' or reason]. $me from streets_player(). */
function law_alibis(array $me, array $extra): array
{
    return ['bought' => '', 'home' => $extra['maxwill'] > 100 ? '' : 'You would need a home with neighbours in it', 'gang' => $me['gang'] > 0 ? '' : 'You would need a gang',
        'work' => $extra['job'] > 0 ? '' : 'You would need a job', 'friend' => ($extra['trust']['dot'] ?? 0) >= 4 ? '' : 'Dot would have to know you better'];
}

/** What the errands need to know that streets_player() leaves out. One query, and the phone's. */
function law_extra(int $userid): array
{
    global $db;
    $r = $db->row('SELECT `job`, `maxwill` FROM `users` WHERE `userid` = ?', [$userid]);
    return ['job' => (int)$r['job'], 'maxwill' => (int)$r['maxwill'], 'trust' => array_map(fn (array $c): int => $c['trust'], phone_contacts($userid))];
}

/**
 * Run an errand about the case. $do: find, talk, pay, lean (a witness), clerk, self, motion, quill (an exhibit), alibi,
 * friend (somebody to speak for you), envelope, read (the jury). $e is the evidence it is about; $way goes with alibi and friend.
 */
function law_errand(int $userid, int $seq, string $do, int $e, string $way = ''): string
{
    return law_do($userid, $seq, function (array $me, array &$p, ?array &$c, array &$later) use ($userid, $do, $e, $way): string {
        if ($c === null || $p['state'] !== 'open') {
            return $p['state'] === 'called' ? 'It is too late for errands. They have called your name.' : 'You have no case to run errands for.';
        }
        if ($me['jail'] > 0 || $me['hospital'] > 0) {
            return 'Not from here. Errands need legs.';
        }
        if (law_errands_left($c) < 1) {
            return 'That is all one day will hold. There are ' . (MCC_LAW_ERRANDS + (school_degree((int)$c['userid']) === 'law' ? 1 : 0)) . ' more tomorrow.';
        }
        $ev = $c['evidence'][$e] ?? null;
        $on = $ev !== null && $ev['st'] !== 'gone';
        $lawyer = law_words('lawyers')[$c['lawyer']];
        $extra = $do === 'alibi' || $do === 'friend' || $do === 'quill' ? law_extra($userid) : [];
        $cost = 0;
        // may it be done?
        $no = match ($do) {
            'find' => !$on || $ev['kind'] !== 'seen' ? 'There is nobody to find.' : ($ev['found'] ? 'You know where they live.' : null),
            'talk', 'pay', 'lean' => !$on || $ev['kind'] !== 'seen' || !$ev['found'] ? 'You would have to find them first.' : (in_array($do, $ev['tries'], true) ? 'You have tried that with them.' : (count($ev['tries']) >= 2 ? 'They will not open the door to you again.' : null)),
            'clerk', 'self', 'motion', 'quill' => !$on || $ev['kind'] === 'seen' ? 'There is nothing like that on the list.' : (($do === 'motion') !== ($ev['kind'] === 'paper') && $do !== 'clerk' ? 'That will not work on this one.' : (in_array($do, $ev['tries'], true) ? 'You have tried that.'
                : ($do === 'quill' && ($extra['trust']['quill'] ?? 0) < MCC_LAW_QUILL + 2 ? 'Sergeant Quill does not know you well enough for that.' : null))),
            'alibi' => !$on ? 'An alibi has to be for something.' : (isset($c['prep']['alibi']) ? 'One alibi is a story. Two is a conspiracy.' : (!isset(MCC_LAW_ALIBI[$way]) ? 'Nobody will say so.' : (law_alibis($me, $extra)[$way] ?: null))),
            'friend' => isset($c['prep']['friend']) ? 'You have somebody to speak for you.' : (($extra['trust'][$way] ?? 0) < 4 ? 'They do not know you well enough to say that they do.' : null),
            'envelope' => isset($c['prep']['envelope']) ? 'You have sent one. Two would look careless.' : null,
            'read' => !in_array(0, array_column($c['court']['jury'], 'read'), true) ? 'You know all that there is to know about them.' : null,
            default => 'Nobody knows what you mean.',
        };
        if ($no !== null) {
            return $no;
        }
        $price = ['pay' => 'pay', 'clerk' => 'clerk', 'envelope' => 'envelope'][$do] ?? ($do === 'alibi' && $way === 'bought' ? 'bought' : '');
        $cost = $price === '' ? 0 : days_share(MCC_LAW_COSTS[$price], $me['level']);
        $energy = law_energy($me);
        if ($cost > $me['money']) {
            return 'You need ' . money_formatter($cost) . ' on you.';
        }
        if (!bar_spend($userid, 'energy', $energy)) {
            return "That takes {$energy} energy. You are worn out.";
        }
        if ($cost > 0 && !wallet_take($userid, 'money', $cost)) {
            throw new RuntimeException('The money moved.');          // the player is locked, so this cannot happen
        }
        $c['prep'] = ['used' => ($c['prep']['day'] === date('Y-m-d') ? $c['prep']['used'] : 0) + 1, 'day' => date('Y-m-d')] + $c['prep'];
        $dirty = in_array($do, ['pay', 'lean', 'clerk', 'self', 'quill', 'envelope'], true) || ($do === 'alibi' && $way === 'bought') ? law_dirty($c) : '';
        $gains = ['money' => -$cost, 'energy' => -$energy];
        $name = $ev !== null ? law_called($ev) : '';
        if ($ev !== null) {
            $it = &$c['evidence'][$e];
        }

        if ($do === 'find') {
            $it['found'] = 1;
            law_diary($c, 'You found ' . $ev['who'] . '.');
            return play_outcome('win', 'You found ' . e($name), e(law_words('natures')[$ev['nature']][$ev['clue']]), $gains);
        }
        if (isset(MCC_LAW_ASK['proud'][$do])) {
            $odds = MCC_LAW_ASK[$ev['nature']][$do] + ($do === 'talk' ? law_wits($me) : ($do === 'lean' ? intdiv(streets_skill($me['strength'], $me['level']), 2) : 0));
            $ok = random_int(1, 100) <= $odds;
            $it['tries'][] = $do;
            if ($ok) {
                $it['st'] = $do === 'talk' ? 'shaken' : 'gone';
                if ($do === 'talk' && $ev['st'] === 'shaken') {
                    $it['st'] = 'gone';
                }
                if ($do !== 'talk' && random_int(1, 100) <= 25) {        // and it may not be the end of it
                    $c['prep']['news'][] = ['at' => max(time() + 3600, min($c['trial_at'] - 600, time() + random_int(8, 30) * 3600)), 'what' => $do === 'pay' ? 'back' : 'told', 'e' => $e];
                }
            } else {
                $it['s'] = min(92, $ev['s'] + 12);
            }
            if ($do === 'lean') {
                $later[] = fn () => heat_add($userid, 6, 'had a word with a witness');
            }
            $text = law_say(law_words('asked')[$do][$ok ? 0 : 1], ['name' => $name]);
            law_diary($c, $text);
            return play_outcome($ok ? 'win' : 'lose', $ok ? ($it['st'] === 'gone' ? e($name) . ' will not be coming' : e($name) . ' is less sure now') : e($name) . ' will say it louder', e($text) . $dirty, $gains);
        }
        if (isset(MCC_LAW_LOSE[$do])) {
            $odds = MCC_LAW_LOSE[$do] + ($c['lawyer'] === 'quarrel' && $do !== 'motion' ? 20 : 0)
                + ($do === 'motion' ? law_wits($me) + intdiv(($lawyer['likes']['law'] ?? 0) + ($lawyer['likes']['logic'] ?? 0), 1) - intdiv($ev['s'] - 45, 2) : 0) + ($do === 'self' ? streets_skill($me['agility'], $me['level']) : 0);
            $ok = random_int(1, 100) <= $odds;
            $it['tries'][] = $do;
            if ($do === 'quill') {
                phone_trust($userid, 'quill', -MCC_LAW_QUILL);
            }
            if ($ok) {
                $it['st'] = 'gone';
            } elseif ($do !== 'motion') {
                $c['evidence'][] = $do === 'clerk' ? ['why' => 'offered money to a clerk of the court', 'w' => 1, 'kind' => 'paper', 's' => 60, 'st' => 'stands', 'tries' => [], 'draw' => 'ledger', 'what' => 'A clerk\'s account of a conversation, with the sum in it']
                    : ['why' => 'were found in the evidence room, after hours', 'w' => 2, 'kind' => 'thing', 's' => 56, 'st' => 'stands', 'tries' => [], 'draw' => 'glove', 'what' => 'Another glove. The other hand'];
            }
            if ($do === 'self') {
                $later[] = fn () => heat_add($userid, $ok ? 5 : 10, $ok ? 'were seen near the evidence room' : 'broke into the evidence room');
            }
            $text = law_say(law_words('lost')[$do][$ok ? 0 : 1], ['name' => $name]);
            law_diary($c, $text);
            return play_outcome($ok ? 'win' : 'lose', $ok ? ($do === 'motion' ? 'Struck out' : 'Lost. How careless of them') : ($do === 'motion' ? 'Not granted' : 'That has made it worse'), e($text) . $dirty, $gains);
        }
        if ($do === 'alibi') {
            $c['prep']['alibi'] = ['by' => $way, 'e' => $e];
            law_diary($c, 'You have an alibi: ' . lcfirst(law_words('alibis')[$way][0]) . '.');
            if ($way === 'friend') {
                phone_trust($userid, 'dot', -1);
            }
            return play_outcome('win', 'You were somewhere else', e(law_words('alibis')[$way][1]) . $dirty, $gains);
        }
        if ($do === 'friend') {
            $c['prep']['friend'] = $way;
            phone_trust($userid, $way, -1);
            law_diary($c, phone_book()[$way]['name'] . ' will speak for you.');
            return play_outcome('win', e(phone_book()[$way]['name']) . ' will speak for you', 'They will put on a clean collar and tell the jury that you are good to your mother. It is worth a little with two of them.', $gains);
        }
        if ($do === 'envelope') {
            $j = law_words('judges')[$c['judge']];
            $c['prep']['envelope'] = $j['bent'] ? 1 : 2;
            if (!$j['bent']) {
                $c['evidence'][] = ['why' => 'tried to buy a judge', 'w' => 2, 'kind' => 'thing', 's' => 72, 'st' => 'stands', 'tries' => [], 'draw' => 'envelope', 'what' => 'An envelope, thick, with a judge\'s name on it in your hand'];
            }
            law_diary($c, $j['bent'] ? $j['name'] . ' was much taken with the flowers.' : $j['name'] . ' has had your envelope entered as evidence.');
            return $j['bent'] ? play_outcome('win', 'Nothing was said', e($j['name']) . ' thanks you for the flowers. There were no flowers.' . $dirty, $gains)
                : play_outcome('lose', 'It has come back, with a number on it', e($j['name']) . ' cannot be bought, and has had your envelope entered as evidence.' . $dirty, $gains);
        }
        // read the jury
        $n = 0;
        foreach ($c['court']['jury'] as &$j) {
            if (!$j['read'] && $n < 2) {
                $j['read'] = 1;
                $n++;
            }
        }
        unset($j);
        law_diary($c, 'You spent an afternoon outside the jury\'s boarding house.');
        return play_outcome('win', 'You know two of them now', 'You carried a tray and wore a paper hat. Nobody looks at a tray. What they like and what they cannot stand is in your notes.', $gains);
    });
}

function law_names(array $c): array
{
    return ['judge' => law_words('judges')[$c['judge']]['name'], 'pros' => law_words('prosecutors')[$c['prosecutor']]['name'], 'law' => law_words('lawyers')[$c['lawyer']]['name']];
}

// ---- probation

function law_terms_start(array &$p, int $days, int $conditions): void
{
    $keys = array_keys(law_words('terms'));
    shuffle($keys);
    // one that asks for something not to be done, and then one that asks for a visit
    $not = array_values(array_diff($keys, ['book', 'work']));
    $do = array_values(array_intersect($keys, ['book', 'work']));
    $keep = $conditions === 1 ? [$keys[0]] : [$not[0], $do[0], ...array_slice([$not[1]], 0, $conditions - 2)];
    $p['terms'] = ['keep' => $keep, 'strikes' => 0, 'done' => [], 'last' => [], 'days' => $days, 'need' => min(3, $days - 1)];
    $p['terms_until'] = max($p['terms_until'], time() + $days * 86400);
}

/** Probation is over. If the book was signed and the sweeping done, the conviction counts for ten days less. */
function law_terms_end(array &$p, callable $tell): void
{
    $t = $p['terms'];
    $short = array_intersect(['book', 'work'], $t['keep'] ?? []) && count($t['done'] ?? []) < ($t['need'] ?? 0);
    $clean = !$short && ($t['strikes'] ?? 0) === 0;
    [$p['terms'], $p['terms_until']] = [[], 0];
    if ($clean) {
        foreach ($p['rap'] as $i => $r) {
            if ($r[2] === 1) {
                $p['rap'][$i][0] -= 10 * 86400;
                break;
            }
        }
    }
    $tell($clean ? 'Your probation is over, and you kept to all of it. The conviction will be off your record ten days sooner.' : 'Your probation is over.' . ($short ? ' There are blank lines in the book, so nobody is doing you any favours.' : ''));
}

/** Whether a player is on probation with this condition. No query if the shell has been drawn. */
function law_bound(int $userid, string $condition): bool
{
    $l = heat_facts($userid)['law'];
    return $l['terms_until'] > time() && in_array($condition, $l['terms']['keep'] ?? [], true);
}

/** A condition has been broken: a warning, then a fine, then a cell and an end to it. Each condition once a day at most. */
function law_breach(int $userid, string $condition): void
{
    if (!law_bound($userid, $condition)) {
        return;
    }
    law_do($userid, null, function (array $me, array &$p, ?array &$c, array &$later) use ($userid, $condition): string {
        $t = &$p['terms'];
        if (!in_array($condition, $t['keep'] ?? [], true) || ($t['last'][$condition] ?? '') === date('Y-m-d')) {
            return '';
        }
        $t['last'][$condition] = date('Y-m-d');
        $t['strikes']++;
        $why = law_words('terms')[$condition][2];
        if ($t['strikes'] === 1) {
            $text = $why . ' Your probation officer has written it down. That is one.';
        } elseif ($t['strikes'] === 2) {
            $f = law_fine($userid, days_share(4, $me['level']));
            $text = $why . ' That is two, and a fine of ' . money_formatter($f['paid']) . '. There is no three.';
        } else {
            $n = law_jail($userid, 20, 'Broke the terms of probation');
            [$p['terms'], $p['terms_until']] = [[], 0];
            $text = "{$why} That was three. You are inside for {$n} minutes, and your probation is over.";
        }
        $later[] = fn () => event_add($userid, $text . " <a href='court.php?v=record'>Your record</a>");
        return '<section>';
    });
}

/** Sign the book, or do a shift: once a day. */
function law_visit(int $userid, int $seq): string
{
    return law_do($userid, $seq, function (array $me, array &$p, ?array &$c, array &$later) use ($userid): string {
        $t = &$p['terms'];
        $what = array_values(array_intersect(['book', 'work'], $t['keep'] ?? []))[0] ?? '';
        $today = date('Y-m-d');
        if ($what === '' || $p['terms_until'] <= time()) {
            return 'There is nothing for you to sign.';
        }
        if (in_array($today, $t['done'], true)) {
            return 'You have been today. They are glad you are keen.';
        }
        if ($me['jail'] > 0 || $me['hospital'] > 0) {
            return 'Not from here.';
        }
        if ($what === 'work' && !bar_spend($userid, 'energy', law_energy($me))) {
            return 'You are too tired to hold a broom.';
        }
        $t['done'][] = $today;
        $n = count($t['done']);
        return play_outcome('win', $what === 'book' ? 'Signed' : 'A shift done', ($what === 'book' ? 'The clerk turns the book round, looks at your name, and turns it back.' : e(law_pick(law_words('shifts')))) . ' ' . ($n >= $t['need'] ? 'That is all of them.' : "That is {$n} of {$t['need']}."),
            ['energy' => $what === 'work' ? -law_energy($me) : 0]);
    });
}

/** Have a conviction sealed: money, for a page that sticks to another page. */
function law_seal(int $userid, int $seq): string
{
    return law_do($userid, $seq, function (array $me, array &$p, ?array &$c, array &$later) use ($userid): string {
        $old = null;
        foreach ($p['rap'] as $i => $r) {
            if ($r[2] === 1 && $r[0] + MCC_LAW_SPENT > time()) {
                $old = $i;                                   // the last one found is the oldest
            }
        }
        if ($old === null) {
            return 'There is nothing on your record that anybody would pay to hide.';
        }
        if ($p['state'] !== '' || $p['terms_until'] > time()) {
            return 'Not while the court is still interested in you.';
        }
        $sum = days_share(MCC_LAW_COSTS['seal'], $me['level']);
        if (!wallet_take($userid, 'money', $sum)) {
            return 'You need ' . money_formatter($sum) . ' on you.';
        }
        $p['rap'][$old][0] = time() - MCC_LAW_SPENT - 1;
        return play_outcome('win', 'Two pages have stuck together', 'The records clerk is very sorry. It is the damp.', ['money' => -$sum]);
    });
}

// ---- what a record does

/** The record, probation, a retainer and having informed, for engine/Bonus.php. All of it is in heat_facts(). */
function law_bonus(int $userid, string $kind): int
{
    if (!in_array($kind, ['crime_pay', 'heist_pay', 'job_pay', 'gym_gain', 'jail_time', 'crime_success'], true)) {
        return 0;
    }
    $l = heat_facts($userid)['law'];
    $now = time();
    $record = min(3, law_record($l, $now));
    $terms = $l['terms_until'] > $now;
    return match ($kind) {
        'crime_pay' => 2 * $record + ($l['state'] === 'run' ? 5 : 0),
        'heist_pay' => 2 * $record,
        'job_pay' => -4 * $record + ($terms ? 10 : 0),
        'gym_gain' => $terms ? 6 : 0,
        'jail_time' => $l['retained_until'] > $now ? MCC_LAW_RETAIN[2] : 0,
        'crime_success' => $l['grass_until'] > $now ? -3 : 0,
    };
}

/** Called by heat_add(): what somebody on bail, on probation or on the run has just done. */
function law_heat(int $userid, int $level, int $points, string $why): void
{
    $l = heat_facts($userid)['law'];
    if ($level >= 3) {
        law_breach($userid, 'quiet');
    }
    if ($l['state'] === 'open' && $level >= 4) {
        law_do($userid, null, function (array $me, array &$p, ?array &$c, array &$later) use ($userid, $why): string {
            if ($c === null || $p['state'] !== 'open' || !empty($c['prep']['bail'])) {
                return '';
            }
            $c['prep']['bail'] = 1;
            $c['evidence'][] = ['why' => 'while out on bail, ' . $why, 'w' => 2, 'kind' => 'paper', 's' => 48, 'st' => 'stands', 'tries' => [], 'draw' => 'photo', 'what' => 'Tomorrow\'s front page, sent over early'];
            law_diary($c, law_words('news')['bail']);
            $later[] = fn () => event_add($userid, e(law_words('news')['bail']) . " <a href='court.php'>Your case</a>");
            return '<section>';
        });
    } elseif ($l['state'] === 'run' && $points >= 8) {
        law_run_seen($userid);
    }
}

/** The shell's line about the law, when there is something to do about it. Called from heat_call(). */
function law_call(array $l): string
{
    if (ui_here() === 'court.php') {
        return '';
    }
    [$title, $text, $do] = match (true) {
        $l['state'] === 'door' => ['Somebody is on the stairs', 'The bondsman has sent for you.', 'Do something'],
        $l['state'] === 'called' => ['Your case has been called', 'The jury is in, and is looking at your empty chair.', 'Go in'],
        $l['state'] === 'trial' => ['You are on trial', 'They stopped for lunch. They have finished lunch.', 'Go back in'],
        $l['state'] === 'guilty' => ['You are to be sentenced', 'The judge would like to know which it is to be.', 'Hear it'],
        $l['state'] === 'open' && !$l['seen'] => ['You have been charged', 'You are out on bail. There are things that you could do about it.', 'Read the file'],
        default => ['', '', ''],
    };
    return $title === '' ? '' : "<div class='chase-call law-call' role='status'>" . ui_icon('hall', 34) . "<p><b>{$title}</b><span>{$text}</span></p><a class='btn' href='court.php'>{$do}</a></div>";
}

// ---- other people

/** Why this player cannot stand up for somebody, or null. $me: users row with level, signedup, lastip, jail. $them: the same for whose case it is. */
function law_stand_no(array $me, array $p, array $c, array $them, int $already): ?string
{
    return match (true) {
        (int)$me['userid'] === $c['userid'] => 'You cannot be your own character witness. People have tried.',
        $c['state'] !== 'open' || isset($c['court']['round']) => 'It is too late for that.',
        (int)$me['level'] < MCC_LAW_LEVEL || (int)$me['signedup'] > time() - 7 * 86400 => 'The court would like a witness who has been in the city a week, and is at least level ' . MCC_LAW_LEVEL . '.',
        $p['state'] !== '' => 'You have a case of your own.',
        mcc_address((string)$me['lastip']) === mcc_address((string)$them['lastip']) => 'The court would like to hear from somebody who does not live with you.',
        $p['stood_at'] > time() - 7 * 86400 => 'You have stood up for somebody this week. Twice, and they start to wonder about you.',
        $already >= 3 => 'Three people have stood up already. The jury has the idea.',
        default => null,
    };
}

/** Stand as a character witness for another player. Null, or why not. */
function law_stand(int $userid, int $case): ?string
{
    global $db;
    $owner = (int)$db->value('SELECT `userid` FROM `v4_law_cases` WHERE `id` = ?', [$case], 0);
    if ($owner === 0) {
        return 'There is no such case.';
    }
    $name = '';
    $why = $db->transaction(function () use ($db, $userid, $case, $owner, &$name): ?string {
        players_lock($userid, $owner);
        $who = [];
        foreach ($db->all('SELECT `userid`, `username`, `level`, `signedup`, `lastip` FROM `users` WHERE `userid` IN (?, ?)', [$userid, $owner]) as $r) {
            $who[(int)$r['userid']] = $r;
        }
        $p = law_row($userid, true);
        $c = law_case($case, true);
        $n = array_column($db->all('SELECT `userid` FROM `v4_law_stood` WHERE `case_id` = ?', [$case]), 'userid');
        $no = in_array((string)$userid, array_map('strval', $n), true) ? 'You have said that you will.' : law_stand_no($who[$userid], $p, $c, $who[$owner], count($n));
        if ($no !== null) {
            return $no;
        }
        $name = $who[$userid]['username'];
        // somebody with a clean sheet is believed by two of the jury, and somebody without one by one
        $db->insert('v4_law_stood', ['case_id' => $case, 'userid' => $userid, 'at' => time(), 'worth' => law_record($p) === 0 ? 2 : 1]);
        $db->exec('UPDATE `v4_law` SET `stood_at` = ?, `seq` = `seq` + 1 WHERE `userid` = ?', [time(), $userid]);
        return null;
    });
    if ($why === null) {
        event_add($owner, "<a href='viewuser.php?u={$userid}'>" . e($name) . "</a> will stand up in court and speak for you. <a href='court.php'>Your case</a>");
    }
    return $why;
}

/** Players who have skipped bail and not been found: [['userid', 'username', 'level', 'location', 'case'], ...]. For anything that hunts people. */
function law_fugitives(int $limit = 20): array
{
    global $db;
    return $db->all("SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`location`, `c`.`id` AS `case` FROM `v4_law_cases` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` WHERE `c`.`state` = 'run' ORDER BY `c`.`trial_at` DESC LIMIT " . max(1, min(100, $limit)));
}

// ---- jury service: one case a day, the same for everybody

function law_service(string $day): array
{
    $all = law_words('service');
    $n = intdiv((int)strtotime($day . ' 12:00:00 UTC'), 86400);
    $r = art_random(intdiv($n, count($all)) * 53 + 11);           // each round of them in an order of its own
    $order = array_keys($all);
    for ($i = count($order) - 1; $i > 0; $i--) {
        $j = $r(0, $i);
        [$order[$i], $order[$j]] = [$order[$j], $order[$i]];
    }
    [$title, $what, $facts, $truth, $why] = $all[$order[$n % count($all)]];
    $r = art_random($n * 7 + 5);
    $r(0, 9);
    $others = 0;                                             // the five others in the row, who are right rather more often than not
    for ($i = 0; $i < 5; $i++) {
        $others += ($r(1, 100) <= 62) === ($truth === 1) ? 1 : 0;
    }
    return ['title' => $title, 'what' => $what, 'facts' => $facts, 'truth' => $truth, 'why' => $why, 'others' => $others];
}

function law_serve(int $userid, string $day, bool $guilty): string
{
    global $db;
    $p = law_row($userid);
    if ($day !== date('Y-m-d')) {
        return play_outcome('info', 'That jury has gone home', 'There is another case today.');
    }
    if ($p['state'] !== '' || law_record($p) > 0) {
        return play_outcome('info', 'You are not wanted for this', 'Nobody with a conviction, or a trial of their own coming, may sit on a jury.');
    }
    $pay = 0;
    $ok = $db->attempt(function () use ($db, $userid, $day, $guilty, &$pay): bool {
        $me = streets_player($userid, true);
        if ($me['jail'] > 0 || $me['hospital'] > 0 || $db->exec('INSERT IGNORE INTO `v4_law_votes` (`day`, `userid`, `guilty`, `was_right`) VALUES (?, ?, ?, ?)', [$day, $userid, $guilty ? 1 : 0, (law_service($day)['truth'] === 1) === $guilty ? 1 : 0]) !== 1) {
            return false;
        }
        $pay = days_share(MCC_LAW_COSTS['juror'], $me['level']);
        return wallet_give($userid, 'money', $pay);
    });
    return $ok ? play_outcome('win', $guilty ? 'Guilty, you say' : 'Not guilty, you say', 'You write it on a slip and fold it. What really happened will be in tomorrow\'s paper.', ['money' => $pay])
        : play_outcome('info', 'You have had your say', 'One case a day, and not from a cell or a bed.');
}

/** The courts, for the newspaper: what juries have made of people, and yesterday's answer. One query. */
function law_paper(): string
{
    global $db;
    $rows = $db->all("SELECT `c`.`id`, `c`.`userid`, `c`.`verdict`, `c`.`judge`, `c`.`result`, `u`.`username` FROM `v4_law_cases` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` WHERE `c`.`state` = 'done' AND `c`.`verdict` <> 'grass' ORDER BY `c`.`closed` DESC LIMIT 4");
    $out = '';
    foreach ($rows as $i => $r) {
        $who = law_front($r);
        $out .= $i === 0 ? "<div><h5><a href='court.php?c={$r['id']}'>{$who}</a></h5><p>" . e(law_words('judges')[$r['judge']]['sums']) . '</p></div>' : "<p><a href='court.php?c={$r['id']}'>{$who}</a></p>";
    }
    $s = law_service(date('Y-m-d', time() - 86400));
    return "<section class='pp-courts'><h4>From the courts</h4>{$out}<p><b>" . e($s['title']) . '.</b> ' . ($s['truth'] ? 'They did it.' : 'They did not do it.') . ' ' . e($s['why']) . " <a href='court.php?v=jury'>Sit on today&rsquo;s jury</a></p></section>";
}

/** The headline for a case that is over, as HTML. $r: verdict, result (list or JSON), username. */
function law_front(array $r): string
{
    $result = is_array($r['result']) ? $r['result'] : (json_decode((string)$r['result'], true) ?: []);
    $fronts = law_words('fronts')[$r['verdict']];
    return str_replace('{who}', '<span>' . e((string)$r['username']) . '</span>', e($fronts[(int)($result['front'] ?? 0) % count($fronts)]));
}

bonus_provide('law_bonus', 'Your record with the law', 'court.php');
$GLOBALS['mcc_progress_listeners'][] = function (int $userid, string $stat, int $added, int $total): void {
    if ($stat === 'travel') {
        law_breach($userid, 'town');
        law_run_travelled($userid);
    } elseif ($stat === 'heists') {
        law_breach($userid, 'company');
    }
};
$GLOBALS['mcc_fight_listeners'][] = function (array $winner, array $loser, string $how, array $result): ?string {
    if ($how === 'leave' || !law_bound((int)$winner['userid'], 'hands')) {
        return null;
    }
    law_breach((int)$winner['userid'], 'hands');
    return 'You are on probation, and were told to keep your hands to yourself. It has been written down.';
};
