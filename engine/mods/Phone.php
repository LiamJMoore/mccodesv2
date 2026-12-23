<?php
declare(strict_types=1);

/**
 * The phone. Eight people from the streets who ring with work: a chain of six jobs each, with a story and a choice in
 * the middle, and after that a small job every day and a bigger one every week, so there is always something to do.
 *
 * A job is something the game counts already. When it is taken, phone_count() moves it along from progress_add(), and
 * from the streets for the walk_ counters; when the target is reached the person rings, and the player tells them it
 * is done to be paid. Trust grows with each, and enough of it buys a favour. The people come in pairs who cannot stand
 * each other, and the choice in every chain pleases one of the pair.
 *
 * engine/streets/phone.php holds the words:
 *     @ id | Name | trade | rival=id lv=1 line=what is printed on the card
 *     is: one line about them       hello: the first call        sore: / glad: when you chose against or for them
 *     favour: Name | what it does | what they say
 *     day: counter target | the ask | the thanks                 (three)
 *     week: counter target | the ask | the thanks
 *     # Title | counter target       then the ask, then + the thanks       (six of these; the fourth is the choice:)
 *     # Title | fork                 then the ask, then a Label | counter target | the thanks, and b the same
 *     +a and +b                      two endings, by the way that was chosen
 *
 * MONEY. Pay is a share of an ordinary day (phone_day): the missions and four bars of brave by the yardstick in
 * engine/mods/Heist.php. Three jobs from the chains, the daily and a seventh of the weekly come to about a tenth.
 * Any dollars quoted above were measured before the pay below level 25 came down (ordinary_day() in Payday.php): there it is less
 * now, by up to two fifths. tools/dev/income.php adds up the whole game.
 */
require_once __DIR__ . '/Payday.php';
const MCC_PHONE_PAY = ['chain' => 2.6, 'day' => 1.8, 'week' => 7];     // percent of an ordinary day
const MCC_PHONE_EXP = ['chain' => 1.5, 'day' => 1, 'week' => 4];       // percent of the EXP for the next level
const MCC_PHONE_CHAINS = 3;                          // jobs from the chains paid in one day; the next one rings tomorrow
const MCC_PHONE_RING = [50, 140];                    // minutes before somebody rings with their next job
const MCC_PHONE_TRUST = ['chain' => 2, 'day' => 1, 'week' => 2, 'max' => 20];
const MCC_PHONE_SIDES = ['a' => [3, -2], 'b' => [1, 2]];               // trust from the choice: theirs, and their rival's
const MCC_PHONE_FAVOUR = [5, 3];                     // the trust it takes to ask for a favour, and what it uses up
const MCC_PHONE_BOON = 86400;                        // how long a favour lasts, if it lasts
const MCC_PHONE_NIB = 10;                            // percent more EXP
const MCC_PHONE_PYM = 4;                             // points on the chance of a crime
const MCC_PHONE_SWAP = 8;                            // encounters, for somebody who would rather do that than the job
/** What the jobs count, as it is said: one, many. The walk_ ones are counted here; the rest are in engine/Progress.php. */
const MCC_PHONE_COUNTS = [
    'crimes' => ['successful crime', 'successful crimes', 'criminal.php'], 'gym' => ['gym session', 'gym sessions', 'gym.php'], 'shop_buy' => ['thing bought in a shop', 'things bought in shops', 'explore.php'],
    'fights_won' => ['fight won', 'fights won', 'userlist.php'], 'heists' => ['heist pulled off', 'heists pulled off', 'heist.php'], 'travel' => ['trip to another city', 'trips to another city', 'monorail.php'],
    'encounters' => ['encounter on the streets', 'encounters on the streets', 'streets.php'], 'chases' => ['chase, and a clean escape', 'chases, and a clean escape from each', 'heat.php'],
    'walk_docks' => ['walk round the Docks', 'walks round the Docks', 'streets.php?at=docks'], 'walk_downtown' => ['walk Downtown', 'walks Downtown', 'streets.php?at=downtown'], 'walk_market' => ['walk round the Market', 'walks round the Market', 'streets.php?at=market'],
    'walk_strip' => ['walk along the Strip', 'walks along the Strip', 'streets.php?at=strip'], 'walk_yard' => ['walk round the Yard', 'walks round the Yard', 'streets.php?at=yard'], 'walk_back' => ['walk in the Back Streets', 'walks in the Back Streets', 'streets.php?at=back'],
];

/** Everybody, in the order they are in the file: [id => ['name', 'trade', 'rival', 'lv', 'line', 'is', 'hello', 'sore', 'glad', 'favour', 'day' => [...], 'week', 'jobs' => [1 => ...]]]. */
function phone_book(): array
{
    return once('phone_book', function (): array {
        $out = [];
        $who = '';
        $count = fn (string $v): array => explode(' ', $v) + ['', '0'];
        foreach (preg_split('/\R/', (string)require dirname(__DIR__) . '/streets/phone.php') as $line) {
            $bits = array_map('trim', explode('|', ltrim(substr($line, 1), ' ')));
            if ($line === '') {
                continue;
            }
            if ($line[0] === '@') {
                $who = $bits[0];
                preg_match('/^rival=(\w+) lv=(\d+) line=(.+)$/', $bits[3], $m);
                $out[$who] = ['name' => $bits[1], 'trade' => $bits[2], 'rival' => $m[1], 'lv' => (int)$m[2], 'line' => $m[3], 'day' => [], 'jobs' => []];
            } elseif ($line[0] === '#') {
                [$stat, $n] = $count($bits[1]);
                $out[$who]['jobs'][count($out[$who]['jobs']) + 1] = ['title' => $bits[0], 'stat' => $stat === 'fork' ? '' : $stat, 'target' => (int)$n, 'ask' => '', 'done' => [], 'ways' => []];
            } elseif (!$out[$who]['jobs'] && preg_match('/^(is|hello|sore|glad|favour|day|week): (.+)$/', $line, $m)) {
                $v = array_map('trim', explode('|', $m[2]));
                if ($m[1] === 'favour') {
                    $out[$who]['favour'] = ['name' => $v[0], 'does' => $v[1], 'says' => $v[2]];
                } elseif ($m[1] === 'day' || $m[1] === 'week') {
                    [$stat, $n] = $count($v[0]);
                    $job = ['stat' => $stat, 'target' => (int)$n, 'ask' => $v[1], 'done' => ['' => $v[2]]];
                    if ($m[1] === 'day') {
                        $out[$who]['day'][] = $job;
                    } else {
                        $out[$who]['week'] = $job;
                    }
                } else {
                    $out[$who][$m[1]] = $m[2];
                }
            } else {
                $job = &$out[$who]['jobs'][count($out[$who]['jobs'])];
                if ($line[0] === '+') {
                    $way = preg_match('/^\+([ab]) /', $line, $m) ? $m[1] : '';
                    $job['done'][$way] = trim(substr($line, 1 + strlen($way)));
                } elseif (preg_match('/^([ab]) (.+)$/', $line, $m) && $job['ask'] !== '') {
                    $v = array_map('trim', explode('|', $m[2]));
                    [$stat, $n] = $count($v[1]);
                    $job['ways'][$m[1]] = ['label' => $v[0], 'stat' => $stat, 'target' => (int)$n];
                    $job['done'][$m[1]] = $v[2];
                } else {
                    $job['ask'] = trim($job['ask'] . ' ' . $line);
                }
                unset($job);
            }
        }
        return $out;
    });
}

/** The jobs that ought to be lined up: today's, tomorrow's and the week's: slot => when it rings. */
function phone_slots(): array
{
    return [date('\dymd', strtotime('today')) => time(), date('\dymd', strtotime('tomorrow')) => strtotime('tomorrow') + 7 * 3600, date('\woW', strtotime('today')) => time() + 1800];
}

/** Who the player knows: [id => ['trust' => 3, 'met' => when, 'done' => jobs of theirs finished, of the chain]]. */
function phone_contacts(int $userid): array
{
    global $db;
    if (!isset($GLOBALS['mcc_phone'][$userid])) {
        $GLOBALS['mcc_phone'][$userid] = [];
        foreach ($db->all("SELECT `c`.`who`, `c`.`trust`, `c`.`met`, (SELECT COUNT(*) FROM `v4_phone_jobs` AS `j` WHERE `j`.`userid` = `c`.`userid` AND `j`.`who` = `c`.`who` AND `j`.`kind` = 'chain' AND `j`.`state` = 'paid') AS `done`,
                           (SELECT COUNT(*) FROM `v4_phone_jobs` AS `n` WHERE `n`.`userid` = `c`.`userid` AND `n`.`slot` IN (?, ?, ?)) AS `lined`
                           FROM `v4_phone_contacts` AS `c` WHERE `c`.`userid` = ? ORDER BY `c`.`met`, `c`.`who`", [...array_keys(phone_slots()), $userid]) as $r) {
            $GLOBALS['mcc_phone_lined'][$userid] = (int)$r['lined'];           // of today's, tomorrow's and the week's jobs, how many are lined up: phone_tend()
            $GLOBALS['mcc_phone'][$userid][$r['who']] = ['trust' => (int)$r['trust'], 'met' => (int)$r['met'], 'done' => (int)$r['done']];
        }
    }
    return $GLOBALS['mcc_phone'][$userid];
}

function phone_knows(int $userid, string $who): bool
{
    return isset(phone_contacts($userid)[$who]);
}

function phone_forget(int $userid): void
{
    unset($GLOBALS['mcc_phone'][$userid]);
    heat_forget($userid);                            // which holds the number of messages not read
}

function phone_say(int $userid, string $who, string $text, int $at = 0, bool $me = false): void
{
    global $db;
    $db->insert('v4_phone_msgs', ['userid' => $userid, 'who' => $who, 'me' => $me ? 1 : 0, 'seen' => $me ? 1 : 0, 'at' => $at ?: time(), 'text' => $text]);
    heat_forget($userid);
}

function phone_trust(int $userid, string $who, int $by): void
{
    global $db;
    $db->run('UPDATE `v4_phone_contacts` SET `trust` = GREATEST(1, LEAST(?, CAST(`trust` AS SIGNED) + ?)) WHERE `userid` = ? AND `who` = ?', [MCC_PHONE_TRUST['max'], $by, $userid, $who]);
    phone_forget($userid);
}

/** Somebody gives the player their number. They ring at once to say hello, and soon after with their first job. Meeting them again is worth a little trust. */
function phone_meet(int $userid, string $who, bool $again = true): void
{
    global $db;
    $p = phone_book()[$who];
    $db->transaction(function () use ($db, $userid, $who, $p, $again): void {
        $new = $db->exec('INSERT IGNORE INTO `v4_phone_contacts` (`userid`, `who`, `met`) VALUES (?, ?, ?)', [$userid, $who, time()]);
        if ($new === 1) {
            phone_say($userid, $who, $p['hello']);
            phone_offer($userid, $who, 1, time() + 60);
        } elseif ($again) {
            phone_trust($userid, $who, 1);
        }
    });
    phone_forget($userid);
}

/** Line up the next job in somebody's chain. */
function phone_offer(int $userid, string $who, int $step, int $at): void
{
    global $db;
    $job = phone_book()[$who]['jobs'][$step];
    $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$userid], 1);
    $new = $db->exec('INSERT IGNORE INTO `v4_phone_jobs` (`userid`, `kind`, `slot`, `who`, `step`, `rings`, `stat`, `target`, `pay`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$userid, 'chain', "{$who}-{$step}", $who, $step, $at, $job['stat'], $job['target'], phone_pay('chain', $level)]);
    if ($new === 1) {
        phone_say($userid, $who, $job['ask'], $at);
    }
}

/** What an ordinary day comes to at a level (engine/mods/Payday.php). */
function phone_day(int $level): float
{
    return ordinary_day($level);
}

function phone_pay(string $kind, int $level): int
{
    return (int)round(phone_day($level) * MCC_PHONE_PAY[$kind] / 100 / 5) * 5;
}

/**
 * Keep the phone ringing: today's and tomorrow's job, this week's, and Dot, who is on the line the first time anybody
 * picks up. Called when the phone is looked at; everything it lines up is there once, whoever calls it how often.
 */
function phone_tend(int $userid): void
{
    global $db;
    if (!phone_knows($userid, 'dot')) {
        phone_meet($userid, 'dot', false);           // several pages at once may get here
    }
    $here = array_keys(phone_contacts($userid));
    if (($GLOBALS['mcc_phone_lined'][$userid] ?? 0) === 3) {
        return;
    }
    $days = phone_slots();
    $week = array_key_last($days);
    $db->transaction(function () use ($db, $userid, $here, $days, $week): void {
        // held, and looked at again: of several requests at once, one lines them up
        $now = $db->all('SELECT `u`.`level`, `j`.`slot` FROM `users` AS `u` LEFT JOIN `v4_phone_jobs` AS `j` ON `j`.`userid` = `u`.`userid` AND `j`.`slot` IN (?, ?, ?) WHERE `u`.`userid` = ? FOR UPDATE', [...array_keys($days), $userid]);
        $level = (int)($now[0]['level'] ?? 1);
        $have = array_column($now, 'slot');
        $jobs = $says = [];
        foreach ($days as $slot => $at) {
            if (in_array($slot, $have, true)) {
                continue;
            }
            $n = random_int(0, 1000000);
            $who = $here[$n % count($here)];
            $kind = $slot === $week ? 'week' : 'day';
            $job = $kind === 'week' ? phone_book()[$who]['week'] : phone_book()[$who]['day'][intdiv($n, 97) % 3];
            array_push($jobs, $userid, $kind, $slot, $who, $at, $job['stat'], $job['target'], phone_pay($kind, $level));
            array_push($says, $userid, $who, $at, $job['ask']);
        }
        if ($jobs) {
            $n = intdiv(count($says), 4);
            $db->run('INSERT INTO `v4_phone_jobs` (`userid`, `kind`, `slot`, `who`, `rings`, `stat`, `target`, `pay`) VALUES ' . implode(', ', array_fill(0, $n, '(?, ?, ?, ?, ?, ?, ?, ?)')), $jobs);
            $db->run('INSERT INTO `v4_phone_msgs` (`userid`, `who`, `at`, `text`) VALUES ' . implode(', ', array_fill(0, $n, '(?, ?, ?, ?)')), $says);
        }
    });
    heat_forget($userid);
}

/** A job as the page needs it: its row, with numbers as numbers, and 'title', 'ask', 'done' and 'ways' from the book. */
function phone_job(array $j): array
{
    foreach (['id', 'userid', 'step', 'rings', 'target', 'progress', 'pay', 'swapped', 'told', 'ended'] as $k) {
        $j[$k] = (int)$j[$k];
    }
    $p = phone_book()[$j['who']];
    if ($j['kind'] === 'chain') {
        $b = $p['jobs'][$j['step']];
    } else {
        $b = ['title' => $j['kind'] === 'day' ? 'Today' : 'This week', 'ways' => []];
    }
    return $j + ['title' => $b['title'], 'ways' => $b['ways']];
}

/** The jobs that have rung and are not over, the ones to be paid first. */
function phone_jobs(int $userid): array
{
    global $db;
    $all = $db->all("SELECT * FROM `v4_phone_jobs` WHERE `userid` = ? AND `state` IN ('offer', 'open', 'done') AND `rings` <= ? ORDER BY FIELD(`state`, 'done', 'open', 'offer'), `rings`", [$userid, time()]);
    [$day, $week] = [date('\dymd'), date('\woW')];
    return array_map('phone_job', array_values(array_filter($all, fn (array $j): bool => $j['state'] === 'done' || $j['kind'] === 'chain' || $j['slot'] === ($j['kind'] === 'day' ? $day : $week))));
}

/** Take a job, by the way that was chosen if there is a choice. Null, or why not. */
function phone_take(int $userid, int $id, string $way = ''): ?string
{
    global $db;
    $why = $db->transaction(function () use ($db, $userid, $id, $way): ?string {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $j = $db->row('SELECT * FROM `v4_phone_jobs` WHERE `id` = ? AND `userid` = ? FOR UPDATE', [$id, $userid]);
        if ($j === null || $j['state'] !== 'offer' || (int)$j['rings'] > time() || ($j['kind'] === 'day' && $j['slot'] !== date('\dymd')) || ($j['kind'] === 'week' && $j['slot'] !== date('\woW'))) {
            return 'That job has gone.';
        }
        $j = phone_job($j);
        if ($j['ways']) {
            $w = $j['ways'][$way] ?? null;
            if ($w === null) {
                return 'You will have to say which.';
            }
            $db->exec("UPDATE `v4_phone_jobs` SET `state` = 'open', `way` = ?, `stat` = ?, `target` = ? WHERE `id` = ?", [$way, $w['stat'], $w['target'], $id]);
            phone_say($userid, $j['who'], $w['label'] . '.', 0, true);
            $rival = phone_book()[$j['who']]['rival'];
            phone_trust($userid, $j['who'], MCC_PHONE_SIDES[$way][0]);
            if (phone_knows($userid, $rival)) {
                phone_trust($userid, $rival, MCC_PHONE_SIDES[$way][1]);
                phone_say($userid, $rival, phone_book()[$rival][$way === 'a' ? 'sore' : 'glad'], time() + 600);
            }
            return null;
        }
        $db->exec("UPDATE `v4_phone_jobs` SET `state` = 'open' WHERE `id` = ?", [$id]);
        phone_say($userid, $j['who'], ['I will see to it.', 'Consider it done. Soon.', 'All right. I am putting my coat on.', 'Leave it with me.'][$id % 4], 0, true);
        return null;
    });
    phone_forget($userid);
    return $why;
}

/** Somebody would rather do it another way. A job from a chain can always be done by walking the streets instead, so no story can get stuck. */
function phone_swap(int $userid, int $id): ?string
{
    global $db;
    $n = $db->exec("UPDATE `v4_phone_jobs` SET `stat` = 'encounters', `target` = ?, `progress` = 0, `swapped` = 1 WHERE `id` = ? AND `userid` = ? AND `kind` = 'chain' AND `state` = 'open' AND `swapped` = 0 AND `stat` <> 'encounters'", [MCC_PHONE_SWAP, $id, $userid]);
    if ($n < 1) {
        return 'There is no other way of doing that one.';
    }
    $j = $db->row('SELECT `who` FROM `v4_phone_jobs` WHERE `id` = ?', [$id]);
    phone_say($userid, $j['who'], 'Is there another way to do this?', 0, true);
    phone_say($userid, $j['who'], ['dot' => 'There is always another line, dear. Get about town, and I will see to the rest from here.', 'quill' => 'There is a form for that. Never mind the form. Walk about, look busy, and I shall do the hard part.', 'hob' => 'Suppose so. Walk about. Keep an eye out. I will do it.',
        'nib' => 'I have done worse to get a story. You be my legs, then, and I will do the thing itself.', 'vesper' => 'Of course, dear, I should have asked if you minded. Go out and get some air, and I shall manage.', 'pym' => 'But naturally. If you would be so good as to be seen about the place, I shall attend to it.',
        'kestrel' => 'You are no fun! Fine, I shall do it, and you go and walk about and draw the crowd.', 'doc' => 'Exercise, then. Doctor\'s orders. Walk the streets, and I will find somebody with fewer scruples.'][$j['who']]);
    return null;
}

/** Something has happened that a job may be waiting for. Listens to progress_add(), and the streets call it for walk_. */
function phone_count(int $userid, string $stat, int $added, int $total = 0): void
{
    global $db;
    if (!isset(MCC_PHONE_COUNTS[$stat]) || $added < 1
        || $db->exec("UPDATE `v4_phone_jobs` SET `progress` = LEAST(`target`, `progress` + ?) WHERE `userid` = ? AND `state` = 'open' AND `stat` = ? AND (`kind` = 'chain' OR `slot` IN (?, ?))", [$added, $userid, $stat, date('\dymd'), date('\woW')]) < 1) {
        return;
    }
    // every job that has just got there: the change of state happens once, so the call does too
    foreach ($db->all("SELECT `id`, `who` FROM `v4_phone_jobs` WHERE `userid` = ? AND `state` = 'open' AND `progress` >= `target`", [$userid]) as $j) {
        if ($db->exec("UPDATE `v4_phone_jobs` SET `state` = 'done' WHERE `id` = ? AND `state` = 'open'", [$j['id']]) === 1) {
            phone_say($userid, $j['who'], ['dot' => 'I heard. I hear everything. Ring me back and tell me all the same.', 'quill' => 'Word reaches me that it is done. Come and say so, off the record.', 'hob' => 'Done, is it? Ring.', 'nib' => 'Is it done? It IS done. Ring me, I have a pencil.',
                'vesper' => 'Is that you, dear? I have such a good feeling. Do ring.', 'pym' => 'I believe that something is owed to you. Do telephone.', 'kestrel' => 'I SAW! I was on the gasworks! Ring me!', 'doc' => 'I gather that it is done, and that you can still use a telephone. Do.'][$j['who']]);
        }
    }
}

/** Tell them it is done, and be paid. Returns ['why' => ...] or ['why' => null, 'job', 'money', 'exp', 'text']. */
function phone_collect(int $userid, int $id): array
{
    global $db;
    $out = $db->transaction(function () use ($db, $userid, $id): array {
        $me = $db->row('SELECT `level`, `exp` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $j = $db->row('SELECT * FROM `v4_phone_jobs` WHERE `id` = ? AND `userid` = ? FOR UPDATE', [$id, $userid]);
        if ($j === null || $j['state'] !== 'done') {
            return ['why' => 'You have told them already.'];
        }
        $j = phone_job($j);
        $p = phone_book()[$j['who']];
        $level = (int)$me['level'];
        $pay = max($j['pay'], phone_pay($j['kind'], $level));             // a level gained on the way is not held against anybody
        $exp = (int)bonus_apply(max(1, (int)round(($level + 1) ** 3 * 2.2 * MCC_PHONE_EXP[$j['kind']] / 100)), $userid, 'exp_gain');
        wallet_give($userid, 'money', $pay);
        $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$exp, $userid]);
        $db->exec("UPDATE `v4_phone_jobs` SET `state` = 'paid', `ended` = ? WHERE `id` = ?", [time(), $id]);
        if ($j['kind'] === 'chain') {
            $done = $p['jobs'][$j['step']]['done'];
            $way = $j['way'] !== '' ? $j['way'] : (string)$db->value("SELECT `way` FROM `v4_phone_jobs` WHERE `userid` = ? AND `slot` = ?", [$userid, $j['who'] . '-4'], '');
            $text = $done[$way] ?? $done[''] ?? reset($done);
            if (isset($p['jobs'][$j['step'] + 1])) {
                $today = (int)$db->value("SELECT COUNT(*) FROM `v4_phone_jobs` WHERE `userid` = ? AND `kind` = 'chain' AND `state` = 'paid' AND `ended` >= ?", [$userid, strtotime('today')]);
                phone_offer($userid, $j['who'], $j['step'] + 1, $today >= MCC_PHONE_CHAINS ? strtotime('tomorrow') + random_int(6 * 60, 11 * 60) * 60 : time() + random_int(...MCC_PHONE_RING) * 60);
            }
        } else {
            $book = $j['kind'] === 'week' ? [$p['week']] : $p['day'];
            $text = reset($book)['done'][''];
            foreach ($book as $b) {
                $text = $b['stat'] === $j['stat'] ? $b['done'][''] : $text;
            }
        }
        phone_say($userid, $j['who'], 'It is done.', 0, true);
        phone_say($userid, $j['who'], $text);
        phone_trust($userid, $j['who'], MCC_PHONE_TRUST[$j['kind']]);
        return ['why' => null, 'job' => $j, 'money' => $pay, 'exp' => $exp, 'text' => $text];
    });
    phone_forget($userid);
    if ($out['why'] === null) {
        progress_add($userid, 'phone_jobs');
    }
    return $out;
}

/** Call in a favour. Returns ['why' => ...] or ['why' => null, 'text' => what they say, 'item' => name or '']. */
function phone_favour(int $userid, string $who): array
{
    global $db;
    $out = ['why' => null, 'text' => '', 'item' => ''];
    $out['why'] = $db->transaction(function () use ($db, $userid, $who, &$out): ?string {
        $me = $db->row('SELECT `level`, `hp`, `maxhp`, `hospital`, `jail` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $c = $db->row('SELECT `trust` FROM `v4_phone_contacts` WHERE `userid` = ? AND `who` = ? FOR UPDATE', [$userid, $who]);
        if ($c === null || (int)$c['trust'] < MCC_PHONE_FAVOUR[0]) {
            return 'You do not know them well enough to ask.';
        }
        $why = null;
        if ($who === 'quill') {
            if (heat_facts($userid)['points'] < 1 && (int)$me['jail'] === 0) {
                return 'There is nothing for him to lose. Keep it for a worse day.';
            }
            $db->exec('UPDATE `users` SET `jail` = 0 WHERE `userid` = ?', [$userid]);
            heat_change($userid, fn (): array => ['points' => 0]);
        } elseif ($who === 'doc') {
            if ((int)$me['hp'] >= (int)$me['maxhp'] && (int)$me['hospital'] === 0) {
                return 'There is nothing the matter with you. Marl has said so, and looked quite put out.';
            }
            $db->exec('UPDATE `users` SET `hp` = `maxhp`, `hospital` = 0 WHERE `userid` = ?', [$userid]);
        } elseif ($who === 'vesper') {
            $item = streets_item('any', (int)$me['level'] + 5);
            if ($item === null) {
                return 'The box room is empty, dear. Try again when the shops have something in.';
            }
            item_add($userid, $item['id'], 1);
            $out['item'] = $item['name'];
        } else {
            $why = heat_change($userid, function (array $row) use ($who): array|string {
                $boons = array_filter(json_decode((string)$row['boons'], true) ?: [], fn ($until): bool => $until > time());
                if (isset($boons[$who])) {
                    return 'The last one is still working.';
                }
                $boons[$who] = time() + MCC_PHONE_BOON;
                return ['boons' => json_encode($boons)] + ($who === 'hob' ? ['points' => $row['points'] - MCC_HEAT_PLATES[0]] : []);
            });
        }
        if ($why !== null) {
            return $why;
        }
        $f = phone_book()[$who]['favour'];
        phone_trust($userid, $who, -MCC_PHONE_FAVOUR[1]);
        phone_say($userid, $who, 'I need a favour.', 0, true);
        phone_say($userid, $who, $out['text'] = $f['says']);
        return null;
    });
    phone_forget($userid);
    return $out;
}

/** What has been said on one line, oldest first; and, if the player has picked it up, mark it read. */
function phone_thread(int $userid, string $who, bool $read = true, int $limit = 40): array
{
    global $db;
    $now = time();
    $all = $db->all('SELECT `id`, `me`, `seen`, `at`, `text` FROM `v4_phone_msgs` WHERE `userid` = ? AND `who` = ? AND `at` <= ? ORDER BY `at` DESC, `id` DESC LIMIT ?', [$userid, $who, $now, $limit]);
    if ($read && array_filter($all, fn (array $m): bool => !$m['seen'])) {
        $db->exec('UPDATE `v4_phone_msgs` SET `seen` = 1 WHERE `userid` = ? AND `who` = ? AND `at` <= ? AND `seen` = 0', [$userid, $who, $now]);
        phone_forget($userid);
    }
    return array_reverse($all);
}

/** How many have not been read, by person. 'paper' is not a person: it is there when the night desk has a question for tomorrow (Cuttings.php). */
function phone_unread(int $userid): array
{
    global $db;
    $rows = $db->all('SELECT `who`, SUM(`seen` = 0) AS `n`, MAX(`at`) AS `last` FROM `v4_phone_msgs` WHERE `userid` = ? AND `at` <= ? GROUP BY `who`
        UNION ALL SELECT \'paper\', 1, 0 FROM `v4_courier_calls` WHERE `userid` = ? AND `day` = ?', [$userid, time(), $userid, date('Y-m-d', (int)strtotime('tomorrow'))]);
    $last = array_map('intval', array_column($rows, 'last', 'who'));
    arsort($last);
    $GLOBALS['mcc_phone_rang'][$userid] = array_keys($last);        // whoever has rung, latest first, for souls_lines_on()
    return array_filter(array_map('intval', array_column($rows, 'n', 'who')));
}

/** "4 successful crimes". */
function phone_target(string $stat, int $n): string
{
    [$one, $many] = MCC_PHONE_COUNTS[$stat];
    return $n . ' ' . ($n === 1 ? $one : $many);
}

$GLOBALS['mcc_progress_listeners'][] = 'phone_count';           // as progress_listen()
