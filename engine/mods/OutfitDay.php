<?php
declare(strict_types=1);

/**
 * LMCodes: a day of its own for the outfit (Outfit.php). Three things, none of which anybody has to touch:
 *
 * The round. outfit_hear_all() hears everybody who is back, in one locked step, and outfit_again() sends them out on what they
 *   did last. Whoever is unpaid, in a cell, restless or worn out is left where they are, and the page says so before it is pressed.
 * The day's jobs. Each city has three besides the five errands, the same for everybody there, different tomorrow. A job counts as one of
 *   the five (so the same trade is right for it) and pays a little more; it wants somebody with one strength, and one flaw spoils it.
 *   A player can take MCC_OUTFIT_JOBS_A_DAY of them a day, wherever.
 * The question. On about one errand in five they send word half way. An answer changes the money and the risk, by what is on the
 *   button. No answer changes nothing: they do as they would have done, and tell it in their own way.
 *
 * What a job or an answer does is kept with the errand (`job_pay`, `job_risk`) and read by outfit_odds(). The words are in
 * engine/outfit/days.php. tools/dev/outfit_sim.php: all of it together is worth a few percent more than the five errands were.
 */
const MCC_OUTFIT_JOBS = 3;                 // going in a city each day...
const MCC_OUTFIT_JOBS_A_DAY = 3;           // ...and how many of them a player can take, in all cities together
const MCC_OUTFIT_JOB = ['pay' => 10, 'suits' => [15, -2], 'spoils' => [-20, 5], 'wet' => 4];     // percent of money; [percent, points of risk]; points
const MCC_OUTFIT_ASK = 30;                 // percent of errands of 4 hours or more on which they send word: about one in five of all
const MCC_OUTFIT_ASK_FIT = [-4, 5];        // points of risk when the answer is something they are good at, and bad at
const MCC_OUTFIT_BOLD = ['loud', 'greedy', 'proud', 'sticky'];         // the flaws of somebody who, left alone, does the bold thing

/** The words: ['jobs' => , 'asks' => ]. */
function outfit_book(): array
{
    static $book = null;
    return $book ??= require __DIR__ . '/../outfit/days.php';
}

/** A job of the book by its key, with names for its parts, or null. */
function outfit_job(string $key): ?array
{
    $j = outfit_book()['jobs'][$key] ?? null;
    return $j === null ? null : ['key' => $key] + array_combine(['kind', 'name', 'line', 'hours', 'suits', 'spoils', 'why', 'sky'], $j);
}

/** What a city has going on a day: three jobs of three different kinds, worked out from the city and the date. */
function outfit_jobs(int $city, ?string $day = null): array
{
    $day ??= date('Y-m-d');
    $all = array_keys(outfit_book()['jobs']);
    usort($all, fn (string $a, string $b): int => strcmp(hash('sha256', "outfitjob|{$city}|{$day}|{$a}"), hash('sha256', "outfitjob|{$city}|{$day}|{$b}")));
    $out = [];
    foreach ($all as $key) {
        $j = outfit_job($key);
        $out[$j['kind']] ??= $j;
    }
    return array_slice(array_values($out), 0, MCC_OUTFIT_JOBS);
}

/** Whether something is coming out of the sky over a city. */
function outfit_wet(int $city, int $now): bool
{
    $w = weather_at($city, $now);
    return !$w['off'] && in_array($w['as'] ?? $w['key'], ['rain', 'storm', 'snow'], true);
}

/** What a job does for somebody: ['pay' => percent, 'risk' => points, 'suits' => bool, 'spoils' => bool, 'wet' => bool]. */
function outfit_job_for(array $j, array $m, bool $wet): array
{
    [$suits, $spoils, $wet] = [$m['strength'] === $j['suits'], $m['flaw'] === $j['spoils'], $wet && $j['sky'] === 'wet'];
    return ['pay' => MCC_OUTFIT_JOB['pay'] + ($suits ? MCC_OUTFIT_JOB['suits'][0] : 0) + ($spoils ? MCC_OUTFIT_JOB['spoils'][0] : 0),
        'risk' => ($suits ? MCC_OUTFIT_JOB['suits'][1] : 0) + ($spoils ? MCC_OUTFIT_JOB['spoils'][1] : 0) + ($wet ? MCC_OUTFIT_JOB['wet'] : 0), 'suits' => $suits, 'spoils' => $spoils, 'wet' => $wet];
}

/** The jobs a player has taken today: ['n' => how many, "{city}:{key}" => true]. */
function outfit_jobs_taken(int $userid, int $now): array
{
    global $db;
    $out = ['n' => 0];
    foreach ($db->all("SELECT `perk`, `uses` FROM `v3_perk_uses` WHERE `userid` = ? AND `day` = ? AND `perk` LIKE 'outfit!_job%' ESCAPE '!'", [$userid, date('Y-m-d', $now)]) as $r) {
        if ($r['perk'] === 'outfit_jobs') {
            $out['n'] = (int)$r['uses'];
        } elseif ((int)$r['uses'] > 0) {
            $out[substr($r['perk'], 11)] = true;
        }
    }
    return $out;
}

/** Send somebody out on one of today's jobs in the city the player is in. */
function outfit_take(int $userid, int $id, string $key, ?int $now = null): array|string
{
    global $db;
    return outfit_do($userid, function (array $u, array $people, int $now) use ($db, $userid, $id, $key) {
        $city = (int)$u['location'];
        $day = date('Y-m-d', $now);
        $job = array_values(array_filter(outfit_jobs($city, $day), fn (array $j): bool => $j['key'] === $key))[0] ?? null;
        if ($job === null) {
            return 'That is not going here any more. There will be something else.';
        }
        $m = $people[$id] ?? null;
        $why = outfit_cannot($m, $job['hours'], $now);
        if ($why !== null) {
            return $why;
        }
        $why = 'Somebody of yours is on that already.';
        $ok = $db->attempt(function () use ($userid, $city, $key, $day, &$why): bool {
            if (!perk_use($userid, "outfit_job_{$city}:{$key}", 1, $day)) {
                return false;
            }
            $why = 'You have taken ' . MCC_OUTFIT_JOBS_A_DAY . ' jobs of the day already. The usual errands are always there.';
            return perk_use($userid, 'outfit_jobs', MCC_OUTFIT_JOBS_A_DAY, $day);
        });
        if (!$ok) {
            return $why;
        }
        $for = outfit_job_for($job, $m, outfit_wet($city, $now));
        return outfit_away($m, $job['kind'], $job['hours'], $now, ['job' => $key, 'job_pay' => $for['pay'], 'job_risk' => $for['risk']]);
    }, $now);
}

/** Why somebody cannot be sent out for so many hours, or null. */
function outfit_cannot(?array $m, int $hours, int $now): ?string
{
    if ($m === null) {
        return 'They do not work for you.';
    }
    $name = e($m['name']);
    if (outfit_state($m, $now) !== 'free') {
        return "{$name} is busy.";
    }
    if ((int)$m['paid_until'] <= $now) {
        return "{$name} wants paying first.";
    }
    $done = outfit_worked($m, $now);
    return $done + $hours > MCC_OUTFIT_DAY_HOURS ? "{$name} has worked {$done} hours today, and " . MCC_OUTFIT_DAY_HOURS . ' is all anyone can do.' : null;
}

/** Out they go. Only under outfit_do(), and once outfit_cannot() has said nothing. $with: more columns. */
function outfit_away(array $m, string $errand, int $hours, int $now, array $with = []): array
{
    global $db;
    $ask = $hours >= 4 && random_int(1, 100) <= MCC_OUTFIT_ASK ? outfit_ask_pick($errand) : '';
    $set = $with + ['errand' => $errand, 'hours' => $hours, 'ends' => $now + $hours * 3600, 'day' => date('Y-m-d', $now), 'day_hours' => outfit_worked($m, $now) + $hours,
        'job' => '', 'job_pay' => 0, 'job_risk' => 0, 'ask' => $ask, 'ask_at' => $ask === '' ? 0 : $now + $hours * 1800, 'answer' => 0];
    $db->exec('UPDATE `v4_outfit` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `id` = ?', [...array_values($set), (int)$m['id']]);
    return ['name' => $m['name'], 'ends' => $set['ends'], 'hours' => $hours, 'errand' => $errand];
}

// ---- the question

function outfit_ask_pick(string $errand): string
{
    $all = array_keys(array_filter(outfit_book()['asks'], fn (array $a): bool => in_array($errand, $a['of'], true)));
    return $all ? $all[random_int(0, count($all) - 1)] : '';
}

/** The question somebody is waiting to have answered now, or null. */
function outfit_asks(array $m, int $now): ?array
{
    return ($m['ask'] ?? '') !== '' && (int)$m['answer'] === 0 && (int)$m['ask_at'] <= $now && outfit_state($m, $now) === 'out' ? (outfit_book()['asks'][$m['ask']] ?? null) : null;
}

/** What an answer does for this person: ['label', 'pay', 'risk', 'loyal', 'good' => bool, 'bad' => bool]. */
function outfit_way(array $ask, int $n, array $m): array
{
    [$label, $pay, $risk, $loyal, $good, $bad] = $ask['ways'][$n];
    $is = [$m['trade'], $m['strength'], $m['flaw']];
    [$good, $bad] = [array_intersect($is, $good) !== [], array_intersect($is, $bad) !== []];
    return ['label' => $label, 'pay' => $pay, 'risk' => $risk + ($good ? MCC_OUTFIT_ASK_FIT[0] : 0) + ($bad ? MCC_OUTFIT_ASK_FIT[1] : 0), 'loyal' => $loyal, 'good' => $good, 'bad' => $bad];
}

/** Answer somebody. $way is 1 or 2. Once: the answer is written in the same locked step. */
function outfit_answer(int $userid, int $id, int $way, ?int $now = null): array|string
{
    global $db;
    return outfit_do($userid, function (array $u, array $people, int $now) use ($db, $id, $way) {
        $m = $people[$id] ?? null;
        if ($m === null) {
            return 'They do not work for you.';
        }
        $ask = outfit_asks($m, $now);
        if ($ask === null) {
            return (int)$m['answer'] > 0 ? e($m['name']) . ' has your answer.' : e($m['name']) . ' is not waiting to hear from you.';
        }
        if (!isset($ask['ways'][$way - 1])) {
            return 'Say one thing or the other.';
        }
        $w = outfit_way($ask, $way - 1, $m);
        $db->exec('UPDATE `v4_outfit` SET `answer` = ?, `job_pay` = `job_pay` + ?, `job_risk` = `job_risk` + ?, `loyalty` = ? WHERE `id` = ?', [$way, $w['pay'], $w['risk'], outfit_loyalty($m, $w['loyal']), $id]);
        return ['name' => $m['name'], 'label' => $w['label']];
    }, $now);
}

/** How the question is told once they are back, or ''. Plain. */
function outfit_ask_told(array $m): string
{
    $ask = outfit_book()['asks'][$m['ask'] ?? ''] ?? null;
    if ($ask === null) {
        return '';
    }
    return (int)$m['answer'] > 0 ? ($ask['ways'][(int)$m['answer'] - 1][6] ?? '') : str_replace('{name}', strtok((string)$m['name'], ' '), $ask['left'][in_array($m['flaw'], MCC_OUTFIT_BOLD, true) ? 0 : 1]);
}

// ---- the round

/** Hear everybody who is back. ['heard' => what outfit_hear() says of each, 'gains' => all of it together], or why not. */
function outfit_hear_all(int $userid, ?int $now = null): array|string
{
    $out = outfit_do($userid, function (array $u, array $people, int $now) {
        $heard = [];
        foreach ($people as $m) {
            if (outfit_state($m, $now) === 'back') {
                $heard[] = outfit_hear($u, $m, $now) + ['id' => (int)$m['id'], 'face' => (int)$m['face']];
            }
        }
        return $heard ? ['heard' => $heard] : 'Nobody is back yet.';
    }, $now);
    if (is_string($out)) {
        return $out;
    }
    $fine = count(array_filter($out['heard'], fn (array $h): bool => !$h['caught']));
    if ($fine > 0) {
        progress_add($userid, 'errands', $fine);
    }
    $gains = array_column($out['heard'], 'gains');
    $items = array_column($gains, 'item');
    return $out + ['gains' => ['money' => array_sum(array_column($gains, 'money')), 'exp' => array_sum(array_column($gains, 'exp')), 'item' => implode(', ', $items)]];
}

/**
 * What "Same again" would do with each of them now: [id => ['name', 'errand', 'hours', 'why']]. `why` is '' for those who would go, else why they
 * stay. Those who are out, at the player's right hand or on a corner are not in it. With too little of the day left they go for less.
 */
function outfit_again_plan(array $people, int $now): array
{
    $out = [];
    foreach ($people as $m) {
        $state = outfit_state($m, $now);
        if ($state !== 'free' && $state !== 'cells') {
            continue;
        }
        $rest = MCC_OUTFIT_DAY_HOURS - outfit_worked($m, $now);
        $fits = array_filter(array_keys(MCC_OUTFIT_HOURS), fn (int $h): bool => $h <= min($rest, (int)$m['was_hours']));
        $out[(int)$m['id']] = ['name' => $m['name'], 'errand' => $m['was'], 'hours' => $fits ? max($fits) : 0, 'less' => $fits && max($fits) < (int)$m['was_hours'], 'why' => match (true) {
            $state === 'cells' => 'in a cell until ' . date('H:i', (int)$m['cells_until']), (int)$m['paid_until'] <= $now => 'wants paying first', !isset(MCC_OUTFIT_ERRANDS[$m['was']]) => 'has not been out for you yet',
            (int)$m['loyalty'] < MCC_OUTFIT_SHAKY => 'restless, and should hear it from you', !$fits => 'has done all they can today', default => '' }];
    }
    return $out;
}

/** Send everybody who can go out on what they did last. ['sent' => [name, errand, hours, ends], ...], or why not. */
function outfit_again(int $userid, ?int $now = null): array|string
{
    return outfit_do($userid, function (array $u, array $people, int $now) {
        $sent = [];
        foreach (outfit_again_plan($people, $now) as $id => $p) {
            if ($p['why'] === '') {
                $sent[] = outfit_away($people[$id], $p['errand'], $p['hours'], $now);
            }
        }
        return $sent ? ['sent' => $sent] : 'There is nobody to send.';
    }, $now);
}

/** The line about a question reaches the player's phone as something that needs an answer, and the end of the round as something finished. */
$GLOBALS['mcc_swift_clocks'][] = function (int $userid, int $now): array {       // swift_clock(), which is loaded after this
    global $db;
    $out = [];
    $last = 0;
    foreach ($db->all("SELECT `id`, `name`, `ends`, `ask`, `ask_at`, `answer` FROM `v4_outfit` WHERE `userid` = ? AND `errand` <> ''", [$userid]) as $m) {
        $last = max($last, (int)$m['ends']);
        if ($m['ask'] !== '' && (int)$m['answer'] === 0 && (int)$m['ask_at'] < (int)$m['ends']) {
            $out[] = ['key' => "ask{$m['id']}", 'kind' => 'people', 'at' => (int)$m['ask_at'], 'text' => strtok((string)$m['name'], ' ') . ' has sent word, and wants an answer.', 'url' => "outfit.php?m={$m['id']}"];
        }
    }
    return $last > 0 ? [...$out, ['key' => 'outfit', 'kind' => 'done', 'at' => $last, 'text' => 'Everybody you sent out is back.', 'url' => 'outfit.php']] : $out;
};
