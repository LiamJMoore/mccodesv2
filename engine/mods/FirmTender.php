<?php
declare(strict_types=1);

/**
 * LMCodes: tenders. The city and its powers want large things done, and ask for sealed offers: a price, a pace and a promise.
 * Any company of the right trade may put one in, alone or with one or two others who share the stake and the profit alike.
 * Names on one envelope are different people: two accounts that share a device or an address (accounts_shared()) cannot both be on it.
 * The house's own companies (engine/firms/tenders.php) always bid too, so that one player alone has rivals with names.
 *
 * What a client cares about is the same for everybody and changes each quarter (tender_wants). The notice says the second
 * thing truthfully; the first, and the promise they would like, are learned: from the clerk, or from losing.
 *
 * Money. `worth` is five days of an ordinary company's trade in that group. The bidders stake 60% of it from their tills, held in
 * v4_tender_sides.paid; a loser has it all back but the 1% it cost to draw the offer up. The winner's stakes and 30% of the
 * price make the pot; the work is paid out of the pot; what is left and the rest of the price come back at the end, by equal shares.
 *
 * v4_tenders.state: open, work, done. While at work `st` is JSON: pot, q, late, i (questions so far, of 5), start, step (seconds),
 * ask (a key of 'work', or 'test'), test [promise, which], at (which question is the test), kept, had, log [[when, text], ...];
 * `due` is when the next question comes, or, if one is waiting, when the foreman answers it himself. tenders_sweep() keeps time.
 * v4_tender_bids.state: waiting (for a partner), sealed, won, lost, gone. Locks, always in this order: companies by id, the tender, marks.
 */
const MCC_TENDER_STAKE = 60;                    // % of what the work is worth, put down by those who bid
const MCC_TENDER_ADVANCE = 30;                  // % of the price, paid to the winner on signing
const MCC_TENDER_FEE = 1;                       // % of the worth, for drawing the offer up; never comes back
const MCC_TENDER_DAYS = 5;                      // days of trade a tender is worth
const MCC_TENDER_PRICE = [70, 130];             // % of the worth that may be asked
const MCC_TENDER_HANDS = 2;                     // tenders a company may stand behind at once
const MCC_TENDER_PACES = ['fast' => ['Six days', 'Dear to do, and nobody sleeps.', 6, 89, 100], 'usual' => ['Ten days', 'As it is usually done.', 10, 82, 55], 'slow' => ['Two weeks', 'The cheapest way to do anything.', 14, 75, 15]];     // name, words, days, cost in % of the worth, how it scores
const MCC_TENDER_WEIGHTS = [40, 28, 20, 12];
const MCC_TENDER_GRADES = [1 => ['Botched', 0.40, -20], 2 => ['Poor', 0.75, -8], 3 => ['Sound', 1.0, 6], 4 => ['Splendid', 1.04, 12]];   // name, share of the rest of the price that is paid, what it does to the client's trust
const MCC_TENDER_KEYED = 229;                   // the first quarter whose wants cannot be worked out from this file: it begins on 21 January 2027
const MCC_TENDER_COLD = -2;                     // a house company never comes to the desk in person
const MCC_TENDER_CLERK = ['tea' => 1.0, 'ask' => 0.0, 'lean' => 4.0];    // cost in % of the worth

function tender_words(): array
{
    static $all;
    return $all ??= require __DIR__ . '/../firms/tenders.php';
}

function tender_worth(int $grp): int
{
    $kinds = tender_words()['groups'][$grp]['kinds'];
    return (int)(array_sum(array_map(fn (string $k): int => MCC_FIRMS[$k]['gross'], $kinds)) / count($kinds) * MCC_TENDER_DAYS);
}

/** The group a trade can lead in, 1 to 6. */
function tender_group(string $kind): int
{
    foreach (tender_words()['groups'] as $g => $x) {
        if (in_array($kind, $x['kinds'], true)) {
            return $g;
        }
    }
    return 0;
}

function tender_quarter(int $day): int
{
    return intdiv($day, 91);
}

/**
 * What a client cares about this quarter: ['order' => the four cares, dearest first, 'word' => the promise they would like].
 * Worked out with the game's own secret, so that nobody has it by reading this file. A quarter that was already running keeps
 * what it had: owners had paid the clerk to hear it, and had bids in.
 */
function tender_wants(string $client, int $day): array
{
    global $_CONFIG;
    $what = "tender|{$client}|" . tender_quarter($day);
    $h = tender_quarter($day) < MCC_TENDER_KEYED ? md5($what) : hash_hmac('md5', $what, (string)($_CONFIG['code'] ?? ''));
    $lean = tender_words()['clients'][$client][5];
    $rank = [];
    foreach (['price', 'speed', 'name', 'word'] as $i => $care) {
        $rank[$care] = $lean[$i] * 9 + hexdec(substr($h, $i * 2, 2)) % 22 + $i / 10;
    }
    arsort($rank);
    return ['order' => array_keys($rank), 'word' => array_keys(tender_words()['promises'])[hexdec(substr($h, 10, 4)) % 5]];
}

/**
 * How an offer does with a client, out of about 100. $who: stars 0-10, rep and fame 0-1000, trust -100 to 100, mates (partners),
 * help (of them, those whose trade is useful here), power (standing, -100 to 100); or name 0-100 for a house company.
 * Returns ['sum' => int, 'by' => [care => points]].
 */
function tender_score(array $bid, int $worth, array $wants, array $who): array
{
    $name = $who['name'] ?? min(100, ($who['stars'] ?? 0) * 5 + ($who['rep'] ?? 0) / 100 + ($who['fame'] ?? 0) / 70 + ($who['trust'] ?? 0) * 0.3 + 6 * ($who['mates'] ?? 0) + 6 * ($who['help'] ?? 0));
    $is = [
        'price' => max(0, min(100, (1.30 - $bid['price'] / max(1, $worth)) / 0.55 * 100)), 'speed' => MCC_TENDER_PACES[$bid['pace']][4], 'name' => max(0, $name),
        'word' => ($bid['promise'] === $wants['word'] ? 100 : 45) + ($bid['promise'] === 'show' && ($who['fame'] ?? 0) >= 500 ? 10 : 0),
    ];
    $by = [];
    foreach ($wants['order'] as $i => $care) {
        $by[$care] = $is[$care] * MCC_TENDER_WEIGHTS[$i] / 100;
    }
    return ['sum' => (int)round(array_sum($by) + ($who['lean'] ?? 0) + ($who['power'] ?? 0) / 12), 'by' => $by];
}

/** A house company's offer. It leans to its habits, and now and then it surprises. */
function tender_house_bid(string $key, int $worth, string $word): array
{
    $h = tender_words()['houses'][$key];
    $promise = random_int(1, 100) <= ($key === 'stamp' ? 65 : 22) ? $word : $h[6][random_int(0, 1)];       // the daughter reads what they care about
    return ['house' => $key, 'name' => $h[0], 'price' => (int)round($worth * ($h[3] + random_int(-7, 7)) / 100, -2), 'pace' => random_int(1, 100) <= 80 ? $h[4] : ['fast', 'usual', 'slow'][random_int(0, 2)], 'promise' => $promise];
}

/* ---- the work, as rules without a database: tools/dev/empire_sim.php runs these too ---- */

/** The state of the work on the day it is won. */
function tender_begin(int $pot, string $pace, string $promise, int $start, int $lift): array
{
    return ['pot' => $pot, 'q' => 52 + $lift, 'late' => 0, 'i' => 0, 'start' => $start, 'step' => intdiv(MCC_TENDER_PACES[$pace][2] * 86400, 5), 'ask' => null, 'test' => [$promise, random_int(0, 1)], 'at' => random_int(2, 4), 'kept' => null, 'had' => [], 'log' => []];
}

/** The next question comes, and a fifth of what the work costs goes out of the pot. */
function tender_next(array &$st, int $worth, string $pace): void
{
    $cost = (int)round($worth * MCC_TENDER_PACES[$pace][3] / 500);
    if ($st['pot'] < $cost) {
        $st['q'] = max(0, $st['q'] - 9);
        $st['short'] = 1;
    }
    $st['pot'] = max(0, $st['pot'] - $cost);
    if ($st['i'] === $st['at']) {
        $st['ask'] = 'test';
        return;
    }
    $keys = array_values(array_diff(array_keys(tender_words()['work']), $st['had']));
    $st['ask'] = $keys[random_int(0, count($keys) - 1)];
    $st['had'][] = $st['ask'];
}

/** The three ways (or two) out of what is being asked: [[label, cost in dollars, odds or null], ...]. */
function tender_ways(array $st, int $worth): array
{
    if ($st['ask'] === 'test') {
        [, $keep, $break] = tender_words()['tests'][$st['test'][0]][$st['test'][1]];
        return [[$keep[0], intdiv($worth * $keep[1], 100), null], [$break[0], -intdiv($worth * $break[1], 100), null]];
    }
    return array_map(fn (array $w): array => is_int($w[1]) && isset($w[5]) ? [$w[0], intdiv($worth * $w[2], 100), $w[1]] : [$w[0], intdiv($worth * $w[1], 100), null], tender_words()['work'][$st['ask']][2]);
}

/** Whether the pot can pay for a way out. The cheapest is always allowed, or nobody could go on. */
function tender_can(array $st, int $worth, int $pick): bool
{
    $costs = array_column(tender_ways($st, $worth), 1);
    return isset($costs[$pick]) && ($costs[$pick] <= $st['pot'] || $costs[$pick] === min($costs));
}

/** Take a way out. Returns [words, went well]. */
function tender_take(array &$st, int $worth, int $pick): array
{
    if ($st['ask'] === 'test') {
        [, $keep, $break] = tender_words()['tests'][$st['test'][0]][$st['test'][1]];
        if ($pick === 0) {
            $st['pot'] = max(0, $st['pot'] - intdiv($worth * $keep[1], 100));
            $st['q'] = min(100, $st['q'] + 10);
            $st['kept'] = 1;
            $out = [$keep[2], true];
        } else {
            $st['pot'] += intdiv($worth * $break[1], 100);
            $caught = random_int(1, 100) <= $break[3];
            $st['kept'] = $caught ? 0 : 2;
            $st['q'] = max(0, $st['q'] - ($caught ? 24 : 0));
            $out = [$break[2] . ($caught ? ' It comes out.' : ' Nobody ever finds out.'), !$caught];
        }
    } else {
        $w = tender_words()['work'][$st['ask']][2][$pick];
        $won = true;
        if (isset($w[5])) {
            $won = random_int(1, 100) <= $w[1];
            [$cost, $q, $late, $words] = $won ? [$w[2], $w[3], $w[4], $w[5]] : [$w[6], $w[7], $w[8], $w[9]];
        } else {
            [, $cost, $q, $late, $words] = $w;
        }
        $st['pot'] = max(0, $st['pot'] - intdiv($worth * $cost, 100));
        $st['q'] = max(0, min(100, $st['q'] + $q));
        $st['late'] += $late;
        $out = [$words, $won && $q >= 0];
    }
    $st['ask'] = null;
    $st['i']++;
    return $out;
}

/** 4 splendid, 3 sound, 2 poor, 1 botched. */
function tender_grade(array $st): int
{
    $q = $st['q'] - 4 * $st['late'];
    return $q >= 76 ? 4 : ($q >= 52 ? 3 : ($q >= 32 ? 2 : 1));
}

/* ---- the clock ---- */

/** Open the boxes that are due, move the work along, and put up new notices. Asked on every company page; costs nothing until something is due. */
function tenders_sweep(): void
{
    global $db, $set;
    $now = time();
    if ((int)($set['engine_tenders_due'] ?? 0) > $now || !isset($set['engine_tenders_due'])) {
        return;
    }
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_tenders', '_', LEFT(MD5(DATABASE()), 16)), 0)") !== 1) {
        return;                                                   // somebody else is seeing to it
    }
    foreach ($db->all("SELECT `id` FROM `v4_tenders` WHERE `state` = 'open' AND `closes` <= ? ORDER BY `closes`, `id` LIMIT 6", [$now]) as $t) {
        tender_decide((int)$t['id']);
    }
    foreach ($db->all("SELECT `id` FROM `v4_tenders` WHERE `state` = 'work' AND `due` <= ? ORDER BY `due`, `id` LIMIT 8", [$now]) as $t) {
        tender_tick((int)$t['id']);
    }
    // a company that has been sold takes its work with it: tender_follow() does it at the signature, this sees to one that was sold while it was being asked
    $db->exec("UPDATE `v4_tender_sides` AS `s` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `s`.`firm` INNER JOIN `v4_tenders` AS `t` ON `t`.`id` = `s`.`tender` SET `s`.`userid` = `f`.`owner` WHERE `t`.`state` <> 'done' AND `f`.`state` <> 'closed' AND `f`.`owner` > 0 AND `f`.`owner` <> `s`.`userid`");
    tender_fill();
    $next = (int)$db->value("SELECT LEAST(COALESCE((SELECT MIN(`closes`) FROM `v4_tenders` WHERE `state` = 'open'), 4000000000), COALESCE((SELECT MIN(`due`) FROM `v4_tenders` WHERE `state` = 'work'), 4000000000))");
    $set['engine_tenders_due'] = (string)max($now + 5, min($now + 21600, $next));
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_tenders_due'", [$set['engine_tenders_due']]);
    $db->value("SELECT RELEASE_LOCK(CONCAT('mcc_tenders', '_', LEFT(MD5(DATABASE()), 16)))");
}

/** A company has been sold: its offers, what it put down for them and its say on the site are the new owner's from the signature. */
function tender_follow(int $firm, int $owner): void
{
    global $db;
    $db->exec("UPDATE `v4_tender_sides` AS `s` INNER JOIN `v4_tenders` AS `t` ON `t`.`id` = `s`.`tender` SET `s`.`userid` = ? WHERE `s`.`firm` = ? AND `t`.`state` <> 'done'", [$owner, $firm]);
}

/** One notice up in every group at least, and one more for every six companies that could answer it. */
function tender_fill(): void
{
    global $db;
    $words = tender_words();
    $kinds = array_column($db->all("SELECT `kind`, COUNT(*) AS `n` FROM `v4_firms` WHERE `state` = 'open' AND `npc` = 0 GROUP BY `kind`"), 'n', 'kind');
    $open = array_column($db->all("SELECT `grp`, COUNT(*) AS `n` FROM `v4_tenders` WHERE `state` = 'open' GROUP BY `grp`"), 'n', 'grp');
    $recent = array_column($db->all('SELECT `work` FROM `v4_tenders` ORDER BY `id` DESC LIMIT 24'), 'work');
    $busy = array_column($db->all("SELECT DISTINCT `client` FROM `v4_tenders` WHERE `state` = 'open'"), 'client');
    $cities = null;
    foreach ($words['groups'] as $g => $x) {
        $want = max(1, min(6, (int)ceil(array_sum(array_map(fn (string $k): int => (int)($kinds[$k] ?? 0), $x['kinds'])) / 6)));
        for ($n = (int)($open[$g] ?? 0); $n < $want; $n++) {
            $cities ??= array_map('intval', array_column($db->all('SELECT `cityid` FROM `cities` ORDER BY `cityminlevel`, `cityid` LIMIT 8'), 'cityid')) ?: [1];
            $works = array_diff(array_keys($x['works']), array_slice($recent, 0, 4 * count($words['groups']))) ?: array_keys($x['works']);
            $work = $works[array_rand($works)];
            $free = array_diff_key($words['clients'], array_flip($busy)) ?: $words['clients'];
            $busy[] = $client = array_rand($free);          // a different face on every notice, as far as they go
            tender_open($g, $work, $client, $cities[random_int(0, 1) === 0 ? 0 : random_int(0, count($cities) - 1)], time() + random_int(4 * 86400, 6 * 86400));
            $recent = [$work, ...$recent];
        }
    }
}

/** Put up a notice, and let three house companies drop their envelopes in the box. */
function tender_open(int $grp, string $work, string $client, int $city, int $closes): int
{
    global $db;
    $words = tender_words();
    $worth = (int)round(tender_worth($grp) * random_int(85, 118) / 100, -2);
    $title = strtr($words['groups'][$grp]['works'][$work][0], ['{place}' => $words['places'][array_rand($words['places'])]]);
    return $db->transaction(function () use ($db, $grp, $work, $client, $city, $closes, $worth, $title, $words): int {
        $id = $db->insert('v4_tenders', ['grp' => $grp, 'work' => $work, 'title' => $title, 'client' => $client, 'city' => $city, 'worth' => $worth, 'opened' => time(), 'closes' => $closes, 'st' => '']);
        $who = array_keys(array_filter($words['houses'], fn (array $h): bool => in_array($grp, $h[7], true)));
        shuffle($who);
        foreach (array_slice($who, 0, 3) as $key) {
            $b = tender_house_bid($key, $worth, tender_wants($client, firm_today())['word']);
            $db->insert('v4_tender_bids', ['tender' => $id, 'at' => time()] + $b);
        }
        return $id;
    });
}

/* ---- what a client remembers of a company ---- */

/** @return array firm, client, trust, clerk, done, lost, knows (an array, for this quarter) */
function tender_marks(int $firm, string $client, bool $lock = false): array
{
    global $db;
    if ($lock) {
        $db->run('INSERT INTO `v4_tender_marks` (`firm`, `client`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `firm` = `firm`', [$firm, $client]);
    }
    $m = $db->row('SELECT * FROM `v4_tender_marks` WHERE `firm` = ? AND `client` = ?' . ($lock ? ' FOR UPDATE' : ''), [$firm, $client]) ?? ['firm' => $firm, 'client' => $client, 'trust' => 0, 'clerk' => 0, 'done' => 0, 'lost' => 0, 'knows' => ''];
    return tender_marks_read($m);
}

function tender_marks_read(array $m): array
{
    $k = json_decode((string)$m['knows'], true) ?: [];
    if (($k['q'] ?? -1) !== tender_quarter(firm_today())) {        // a new quarter, and other people have been talking to them
        unset($k['top'], $k['word']);
        $k['q'] = tender_quarter(firm_today());
    }
    return ['knows' => $k, 'trust' => (int)$m['trust'], 'clerk' => (int)$m['clerk'], 'done' => (int)$m['done'], 'lost' => (int)$m['lost']] + $m;
}

function tender_marks_save(array $m): void
{
    global $db;
    foreach (['lean', 'low'] as $key) {
        if (isset($m['knows'][$key])) {
            $m['knows'][$key] = array_slice($m['knows'][$key], -3, null, true);
        }
    }
    $db->exec('UPDATE `v4_tender_marks` SET `trust` = ?, `clerk` = ?, `done` = ?, `lost` = ?, `knows` = ? WHERE `firm` = ? AND `client` = ?',
        [max(-100, min(100, $m['trust'])), max(-100, min(100, $m['clerk'])), $m['done'], $m['lost'], json_encode($m['knows']), $m['firm'], $m['client']]);
}

/** Learn the next thing there is to learn about a client. Returns it in words, or '' if there is nothing left. */
function tender_learn(array &$m, string $client): string
{
    $w = tender_words();
    $wants = tender_wants($client, firm_today());
    if (empty($m['knows']['top'])) {
        $m['knows']['top'] = 1;
        return 'Before anything else, they look at ' . $w['cares'][$wants['order'][0]][0] . '.';
    }
    if (empty($m['knows']['word'])) {
        $m['knows']['word'] = 1;
        return 'Whoever signs it ' . $w['promises'][$wants['word']][2] . '.';
    }
    return '';
}

/** Move an owner's standing with the power behind a client (engine/mods/Living.php). */
function tender_standing(int $userid, string $client, float $points, string $why): void
{
    global $db;
    $power = tender_words()['clients'][$client][4];
    if ($power === null || $points == 0.0 || !function_exists('living_lock')) {
        return;
    }
    $db->transaction(function () use ($userid, $power, $points, $why): void {
        $now = time();
        $me = living_lock($userid, $now);
        $moved = living_move($me, [$power => $points]);
        living_note($me, $why, $moved, $now);
        living_save($userid, $me, $now);
    });
}

/** Tea, a question, or an envelope. */
function tender_clerk(int $userid, int $firm, int $tender, string $how): array|string
{
    global $db;
    if (!isset(MCC_TENDER_CLERK[$how])) {
        return 'Nobody at the desk knows what you mean.';
    }
    $out = 'That company is not yours.';
    $caught = false;
    $db->attempt(function () use ($db, $userid, $firm, $tender, $how, &$out, &$caught): bool {
        $caught = false;
        $f = firm_get($firm, true);
        if ($f === null || $f['owner'] !== $userid || $f['state'] !== 'open') {
            return false;
        }
        $t = $db->row('SELECT * FROM `v4_tenders` WHERE `id` = ?', [$tender]);
        if ($t === null || $t['state'] !== 'open' || (int)$t['closes'] <= time()) {
            $out = 'The box has been taken away.';
            return false;
        }
        $m = tender_marks($firm, $t['client'], true);
        $today = firm_today();
        if ($how === 'lean' ? isset($m['knows']['lean'][$tender]) : ($m['knows']['d'][$how] ?? 0) === $today) {
            $out = $how === 'lean' ? 'You have tried that. Once is once.' : 'Not twice in a day. Tomorrow there will be another day.';
            return false;
        }
        $cost = (int)round((int)$t['worth'] * MCC_TENDER_CLERK[$how] / 100);
        if ($f['till'] < $cost) {
            $out = 'The till cannot pay for that.';
            return false;
        }
        $f['till'] -= $cost;
        firm_book($firm, ['running' => $cost]);
        $says = tender_words()['clients'][$t['client']][6];
        $say = fn (string $k): string => $says[$k][random_int(0, 1)];
        $learned = '';
        if ($how === 'tea') {
            $m['knows']['d']['tea'] = $today;
            $learned = tender_learn($m, $t['client']);
            $text = $say('tea');
            $m['clerk'] += 8;
        } elseif ($how === 'ask') {
            $m['knows']['d']['ask'] = $today;
            $good = random_int(1, 100) <= 22 + max(0, $m['clerk']) + max(0, intdiv($m['trust'], 2));
            $learned = $good ? tender_learn($m, $t['client']) : '';
            $text = $good ? $say('ask') : $say('no');
            $m['clerk'] += 2;
        } else {
            $good = random_int(1, 100) <= tender_lean_odds($m);
            $text = $says['lean'][$good ? 0 : 1];
            $m['knows']['lean'][$tender] = $good ? 8 : -12;
            if ($good) {
                $low = (int)$db->value("SELECT MIN(`price`) FROM `v4_tender_bids` WHERE `tender` = ? AND `state` = 'sealed'", [$tender], 0);
                $m['knows']['low'][$tender] = $low;
                $learned = 'The lowest in the box today is ' . money_formatter($low) . ', and yours will be read first.';
            } else {
                $m['trust'] -= 10;
                $m['clerk'] -= 15;
                $caught = true;
                $learned = 'It will be remembered when the box is opened.';
            }
        }
        tender_marks_save($m);
        firm_save($f);
        $out = ['text' => $text, 'learned' => $learned, 'good' => $how === 'lean' ? $good : ($how === 'tea' || $good), 'cost' => $cost];
        return true;
    });
    if ($caught && is_array($out)) {
        heat_add($userid, 6, 'an envelope on the wrong desk');
    }
    return $out;
}

function tender_lean_odds(array $m): int
{
    return max(25, min(85, 55 + intdiv($m['clerk'], 2)));
}

/* ---- offers ---- */

/** What each of so many must put down. */
function tender_stake(int $worth, int $hands): int
{
    return (int)ceil($worth * MCC_TENDER_STAKE / 100 / $hands);
}

/** How many tenders a company has said yes to. Being asked binds nobody. */
function tender_hands(int $firm): int
{
    global $db;
    return (int)$db->value("SELECT COUNT(*) FROM `v4_tender_sides` AS `s` INNER JOIN `v4_tenders` AS `t` ON `t`.`id` = `s`.`tender` WHERE `s`.`firm` = ? AND `s`.`said` = 1 AND `t`.`state` <> 'done' AND (`t`.`state` = 'open' OR `s`.`bid` = `t`.`bid`)", [$firm], 0);
}

/** Why a company cannot stand behind this tender, or null. $lead: it would be the one to sign. $but: offers it has been asked to share, and is about to say no to. */
function tender_unfit(array $f, array $t, bool $lead, array $but = []): ?string
{
    global $db;
    $g = tender_group($f['kind']);
    $words = tender_words()['groups'][(int)$t['grp']];
    if ($f['state'] !== 'open') {
        return 'Its shutters are down.';
    }
    if ($lead && !in_array($f['kind'], $words['kinds'], true)) {
        return 'That is not work for a ' . strtolower(MCC_FIRMS[$f['kind']]['name']) . ' to lead.';
    }
    if (!$lead && (abs($g - (int)$t['grp']) > 1 && !in_array($f['kind'], $words['help'], true))) {
        return 'Its trade is no use here.';
    }
    if ((int)$db->value("SELECT COUNT(*) FROM `v4_tender_sides` WHERE `tender` = ? AND (`firm` = ? OR `userid` = ?) AND NOT (`said` = 0 AND `bid` IN (" . implode(', ', array_map('intval', $but ?: [0])) . '))', [$t['id'], $f['id'], (int)$f['owner']], 0) > 0) {
        return 'It is behind an offer for this already.';
    }
    if (tender_hands($f['id']) >= MCC_TENDER_HANDS) {
        return 'It has its hands full: two at a time is all.';
    }
    return null;
}

/** Put an envelope in the box. $mates are the ids of companies asked to share it; it is not sealed until each has said yes and paid.
 * An offer of one's own is a no to whoever had asked this owner to share theirs. */
function tender_bid(int $userid, int $firm, int $tender, int $price, string $pace, string $promise, array $mates): array|string
{
    global $db;
    $out = 'That company is not yours.';
    $mates = array_values(array_unique(array_filter($mates, fn (int $m): bool => $m > 0 && $m !== $firm)));
    if (!isset(MCC_TENDER_PACES[$pace], tender_words()['promises'][$promise])) {
        return 'An offer needs a price, a pace and a promise.';
    }
    if (count($mates) > 2) {
        return 'Three names on one envelope is the most there is room for.';
    }
    $asked = array_map('intval', array_column($db->all('SELECT `bid`, `firm` FROM `v4_tender_sides` WHERE `tender` = ? AND `userid` = ? AND `said` = 0', [$tender, $userid]), 'firm', 'bid'));
    $lock = $asked ? array_map('intval', array_column($db->all('SELECT `firm` FROM `v4_tender_sides` WHERE `bid` IN (' . implode(', ', array_keys($asked)) . ') UNION SELECT ? ORDER BY 1', [$firm]), 'firm')) : [];
    $db->attempt(function () use ($db, $userid, $firm, $tender, $price, $pace, $promise, $mates, $asked, $lock, &$out): bool {
        foreach ($lock as $id) {                                   // whoever is about to be told no has a stake coming back: all of them now, lowest id first
            firm_get($id, true);
        }
        $f = firm_get($firm, true);
        if ($f === null || $f['owner'] !== $userid) {
            return false;
        }
        $t = $db->row('SELECT * FROM `v4_tenders` WHERE `id` = ? FOR UPDATE', [$tender]);
        if ($t === null || $t['state'] !== 'open' || (int)$t['closes'] <= time()) {
            $out = 'The box has been taken away.';
            return false;
        }
        if (firm_owed_total($firm) > 0) {
            $out = 'You owe wages. They are paid first.';
            return false;
        }
        $worth = (int)$t['worth'];
        if ($price < intdiv($worth * MCC_TENDER_PRICE[0], 100) || $price > intdiv($worth * MCC_TENDER_PRICE[1], 100)) {
            $out = 'They will only open offers between ' . money_formatter(intdiv($worth * MCC_TENDER_PRICE[0], 100)) . ' and ' . money_formatter(intdiv($worth * MCC_TENDER_PRICE[1], 100)) . '.';
            return false;
        }
        $why = tender_unfit($f, $t, true, array_keys($asked));
        if ($why !== null) {
            $out = $why;
            return false;
        }
        $names = [];
        $owners = [$userid];
        foreach ($mates as $id) {
            $x = firm_get($id);                                    // looked at, not touched: they decide for themselves
            if ($x === null || $x['npc'] || $x['state'] === 'closed' || in_array((int)$x['owner'], $owners, true)) {
                $out = 'You can only share it with companies that belong to other players, one each.';
                return false;
            }
            if (accounts_shared([...$owners, (int)$x['owner']]) !== []) {
                $out = "{$x['name']}: the clerk knows that handwriting. Whoever shares an offer has to be somebody else.";
                return false;
            }
            $why = tender_unfit($x, $t, false);
            if ($why !== null) {
                $out = "{$x['name']}: {$why}";
                return false;
            }
            $owners[] = (int)$x['owner'];
            $names[$id] = [$x['name'], (int)$x['owner']];
        }
        $stake = tender_stake($worth, 1 + count($mates));
        $fee = intdiv($worth * MCC_TENDER_FEE, 100);
        if ($f['till'] < $stake + $fee) {
            $out = 'The till has to hold ' . money_formatter($stake + $fee) . ': the stake, and ' . money_formatter($fee) . ' for drawing it up.';
            return false;
        }
        foreach ($asked as $bid => $x) {
            tender_pull($userid, $tender, $bid, $x);               // one that has gone by itself in the meantime is no matter
        }
        $f['till'] -= $stake + $fee;
        firm_book($firm, ['drawn' => $stake, 'running' => $fee]);
        firm_note($firm, ["An offer for {$t['title']}: " . money_formatter($price) . '. ' . money_formatter($stake) . ' is put down until the box is opened.']);
        firm_save($f);
        $name = $f['name'] . ($names ? ' with ' . implode(' and ', array_column($names, 0)) : '');
        $bid = $db->insert('v4_tender_bids', ['tender' => $tender, 'firm' => $firm, 'name' => substr($name, 0, 80), 'price' => $price, 'pace' => $pace, 'promise' => $promise, 'stake' => $stake, 'state' => $names ? 'waiting' : 'sealed', 'at' => time()]);
        $db->insert('v4_tender_sides', ['tender' => $tender, 'firm' => $firm, 'bid' => $bid, 'userid' => $userid, 'paid' => $stake, 'said' => 1]);
        foreach ($names as $id => [$n, $owner]) {
            $db->insert('v4_tender_sides', ['tender' => $tender, 'firm' => $id, 'bid' => $bid, 'userid' => $owner]);
            event_add($owner, e($f['name']) . ' wants ' . e($n) . ' beside it on an offer for ' . e($t['title']) . ". Your part of the stake is " . money_formatter($stake) . ". <a href='tenders.php?t={$tender}'>Read it</a>, and say yes or no.");
        }
        $out = ['waiting' => count($names), 'stake' => $stake, 'fee' => $fee];
        return true;
    });
    return $out;
}

/** Lock the companies behind an offer, or behind every offer for a tender, lowest id first. */
function tender_lock_firms(int $tender, int $bid = 0): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `firm` FROM `v4_tender_sides` WHERE `tender` = ?' . ($bid > 0 ? ' AND `bid` = ?' : '') . ' ORDER BY `firm`', $bid > 0 ? [$tender, $bid] : [$tender]) as $s) {
        $out[(int)$s['firm']] = firm_get((int)$s['firm'], true);
    }
    return $out;
}

/** Money back to one side: into the till. If the company is no more: to those it still owes wages, and then to whoever paid it. */
function tender_give(?array &$f, array $side, int $n, array $book): void
{
    global $db;
    if ($n < 1) {
        return;
    }
    if ($f === null || $f['state'] === 'closed') {
        if ($f !== null) {
            $last = ['till' => $n] + $f;
            firm_pay_owed($last);
            $n = $last['till'];
        }
        $n > 0 && wallet_give((int)$side['userid'], 'money', $n);
        return;
    }
    $f['till'] += $n;
    firm_book((int)$f['id'], $book);
}

/** A partner answers. Yes pays the stake; no takes the whole offer out of the box. */
function tender_answer(int $userid, int $firm, int $tender, bool $yes): array|string
{
    global $db;
    $side = $db->row('SELECT * FROM `v4_tender_sides` WHERE `tender` = ? AND `firm` = ?', [$tender, $firm]);
    if ($side === null || (int)$side['userid'] !== $userid || (int)$side['said'] === 1) {
        return 'Nobody is waiting for your answer to that.';
    }
    if (!$yes) {
        return tender_pull($userid, $tender, (int)$side['bid'], $firm);
    }
    $out = 'The box has been taken away.';
    $db->attempt(function () use ($db, $userid, $firm, $tender, &$out): bool {
        $f = firm_get($firm, true);
        $t = $db->row('SELECT * FROM `v4_tenders` WHERE `id` = ? FOR UPDATE', [$tender]);
        $s = $db->row('SELECT `s`.*, `b`.`stake`, `b`.`state`, `b`.`name`, `b`.`firm` AS `lead` FROM `v4_tender_sides` AS `s` INNER JOIN `v4_tender_bids` AS `b` ON `b`.`id` = `s`.`bid` WHERE `s`.`tender` = ? AND `s`.`firm` = ?', [$tender, $firm]);
        if ($t === null || $t['state'] !== 'open' || (int)$t['closes'] <= time() || $s === null || (int)$s['said'] === 1 || $s['state'] !== 'waiting') {
            return false;
        }
        if ($f === null || $f['owner'] !== $userid || $f['state'] !== 'open') {
            $out = 'That company is not yours to pledge.';
            return false;
        }
        if (firm_owed_total($firm) > 0) {
            $out = 'You owe wages. They are paid first.';
            return false;
        }
        if (tender_hands($firm) >= MCC_TENDER_HANDS) {
            $out = 'It has its hands full: two at a time is all.';
            return false;
        }
        if (array_filter(array_keys(accounts_shared(array_column($db->all('SELECT `userid` FROM `v4_tender_sides` WHERE `bid` = ?', [(int)$s['bid']]), 'userid'))), fn (string $pair): bool => in_array((string)$userid, explode('-', $pair), true))) {
            $out = 'The clerk knows that handwriting. Whoever shares an offer has to be somebody else.';
            return false;
        }
        if ($f['till'] < (int)$s['stake']) {
            $out = 'The till has to hold ' . money_formatter((int)$s['stake']) . '.';
            return false;
        }
        $f['till'] -= (int)$s['stake'];
        firm_book($firm, ['drawn' => (int)$s['stake']]);
        firm_save($f);
        $db->exec('UPDATE `v4_tender_sides` SET `paid` = ?, `said` = 1 WHERE `tender` = ? AND `firm` = ?', [$s['stake'], $tender, $firm]);
        $left = (int)$db->value('SELECT COUNT(*) FROM `v4_tender_sides` WHERE `bid` = ? AND `said` = 0', [$s['bid']], 0);
        if ($left === 0) {
            $db->exec("UPDATE `v4_tender_bids` SET `state` = 'sealed' WHERE `id` = ?", [$s['bid']]);
            $lead = (int)$db->value('SELECT `userid` FROM `v4_tender_sides` WHERE `tender` = ? AND `firm` = ?', [$tender, $s['lead']], 0);
            event_add($lead, 'Everybody has said yes: your offer for ' . e($t['title']) . " is sealed and <a href='tenders.php?t={$tender}'>in the box</a>.");
        }
        $out = ['left' => $left, 'stake' => (int)$s['stake']];
        return true;
    });
    return $out;
}

/** Take an offer out of the box while it is still open: the leader, or a partner who will not sign. Every stake goes back. */
function tender_pull(int $userid, int $tender, int $bid, int $refused = 0): array|string
{
    global $db;
    $out = 'That offer cannot be taken back now.';
    $db->attempt(function () use ($db, $userid, $tender, $bid, $refused, &$out): bool {
        $firms = tender_lock_firms($tender, $bid);
        $t = $db->row('SELECT * FROM `v4_tenders` WHERE `id` = ? FOR UPDATE', [$tender]);
        $b = $db->row('SELECT * FROM `v4_tender_bids` WHERE `id` = ? AND `tender` = ? FOR UPDATE', [$bid, $tender]);   // FOR UPDATE: the list of companies was read before the wait
        $sides = $db->all('SELECT * FROM `v4_tender_sides` WHERE `tender` = ? AND `bid` = ? ORDER BY `firm` FOR UPDATE', [$tender, $bid]);
        $mine = array_filter($sides, fn (array $s): bool => (int)$s['userid'] === $userid && (int)$s['firm'] === ($refused ?: (int)($b['firm'] ?? 0)));
        if ($t === null || $b === null || !$mine || $t['state'] !== 'open' || (int)$t['closes'] <= time() || !in_array($b['state'], $refused ? ['waiting'] : ['waiting', 'sealed'], true)) {
            return false;
        }
        foreach ($sides as $s) {
            $f = $firms[(int)$s['firm']] ?? null;
            tender_give($f, $s, (int)$s['paid'], ['put' => (int)$s['paid']]);
            if ($f !== null && (int)$s['paid'] > 0) {
                firm_save($f);
            }
            if ((int)$s['userid'] !== $userid) {
                event_add((int)$s['userid'], 'The offer for ' . e($t['title']) . ' is out of the box: ' . ($refused ? 'a partner said no' : 'its leader took it back') . '.' . ((int)$s['paid'] > 0 ? ' Your stake is in the till again.' : ''));
            }
        }
        $db->exec('DELETE FROM `v4_tender_sides` WHERE `bid` = ?', [$bid]);
        $db->exec("UPDATE `v4_tender_bids` SET `state` = 'gone' WHERE `id` = ?", [$bid]);
        $out = ['refused' => $refused > 0];
        return true;
    });
    return $out;
}

/** The box is opened. Once only, whoever asks: the best offer gets the work, everybody else their stake back and something learned. */
function tender_decide(int $id): void
{
    global $db;
    $after = [];
    $db->transaction(function () use ($db, $id, &$after): void {
        $after = [];
        $firms = tender_lock_firms($id);
        $t = $db->row('SELECT * FROM `v4_tenders` WHERE `id` = ? FOR UPDATE', [$id]);
        if ($t === null || $t['state'] !== 'open' || (int)$t['closes'] > time()) {
            return;
        }
        $words = tender_words();
        $now = time();
        $wants = tender_wants($t['client'], firm_today((int)$t['closes']));
        $sides = [];
        foreach ($db->all('SELECT * FROM `v4_tender_sides` WHERE `tender` = ? ORDER BY `firm` FOR UPDATE', [$id]) as $s) {
            if (!array_key_exists((int)$s['firm'], $firms)) {
                return;                                            // somebody came in between looking and locking; the next look finds them
            }
            $sides[(int)$s['bid']][] = $s;
        }
        $bids = $db->all("SELECT * FROM `v4_tender_bids` WHERE `tender` = ? AND `state` IN ('sealed', 'waiting') ORDER BY `id` FOR UPDATE", [$id]);
        $marks = [];
        $best = null;
        foreach ($bids as &$b) {
            $lead = $firms[(int)$b['firm']] ?? null;
            $lost = $b['house'] === '' && ($lead === null || $lead['state'] !== 'open');
            if ($b['state'] === 'waiting' || $lost) {
                $b['score'] = -1;
                continue;
            }
            if ($b['house'] !== '') {
                $who = ['name' => $words['houses'][$b['house']][5] ?? 40, 'lean' => MCC_TENDER_COLD];
            } else {
                $marks[(int)$b['id']] = $m = tender_marks((int)$b['firm'], $t['client'], true);
                $mates = array_filter($sides[(int)$b['id']], fn (array $s): bool => (int)$s['firm'] !== (int)$b['firm']);
                $who = ['stars' => $lead['stars'], 'rep' => $lead['rep'], 'fame' => (int)($lead['st']['line']['fame'] ?? 0), 'trust' => $m['trust'], 'mates' => count($mates), 'lean' => (int)($m['knows']['lean'][$id] ?? 0),
                    'help' => count(array_filter($mates, fn (array $s): bool => in_array($firms[(int)$s['firm']]['kind'] ?? '', $words['groups'][(int)$t['grp']]['help'], true))),
                    'power' => $words['clients'][$t['client']][4] !== null && function_exists('living_standing') ? living_standing((int)$lead['owner'], $words['clients'][$t['client']][4]) : 0];
            }
            $s = tender_score($b, (int)$t['worth'], $wants, $who);
            $b['score'] = $s['sum'];
            $b['by'] = $s['by'];
            $best = $best === null || $b['score'] > $best['score'] ? $b : $best;
        }
        unset($b);
        if ($best === null) {                                      // nothing worth opening: it is put up again another day
            $db->exec("UPDATE `v4_tenders` SET `state` = 'done', `ends` = ?, `result` = 'Nobody wanted it enough. The notice has been taken down.' WHERE `id` = ?", [$now, $id]);
        }
        foreach ($bids as $b) {
            $won = $best !== null && $b['id'] === $best['id'];
            $db->exec('UPDATE `v4_tender_bids` SET `state` = ?, `score` = ? WHERE `id` = ?', [$won ? 'won' : 'lost', max(0, $b['score']), $b['id']]);
            if ($won) {
                continue;
            }
            $told = '';
            if (isset($marks[(int)$b['id']])) {
                $m = $marks[(int)$b['id']];
                $m['lost']++;
                $told = tender_learn($m, $t['client']);
                tender_marks_save($m);
            }
            foreach ($sides[(int)$b['id']] ?? [] as $s) {
                $f = &$firms[(int)$s['firm']];
                tender_give($f, $s, (int)$s['paid'], ['put' => (int)$s['paid']]);
                if ($f !== null && $f['state'] !== 'closed' && (int)$s['paid'] > 0) {
                    firm_note((int)$f['id'], ["{$t['title']} went to " . ($best['name'] ?? 'nobody') . '. ' . money_formatter((int)$s['paid']) . ' is back in the till.']);
                    firm_save($f);
                }
                unset($f);
                event_add((int)$s['userid'], e($t['title']) . ' went to ' . e($best['name'] ?? 'nobody') . '. ' . ((int)$s['paid'] > 0 ? 'Your stake is back in the till. ' : '') . e($told) . " <a href='tenders.php?t={$id}'>See every offer</a>.");
            }
        }
        if ($best === null) {
            return;
        }
        $pace = $best['pace'];
        $ends = $now + MCC_TENDER_PACES[$pace][2] * 86400;
        $st = '';
        $due = $ends;
        if ($best['house'] === '') {
            $pot = 0;
            $lift = 0;
            $help = 0;
            foreach ($sides[(int)$best['id']] as $s) {
                $pot += (int)$s['paid'];
                $f = $firms[(int)$s['firm']];
                $help += (int)$s['firm'] !== (int)$best['firm'] && in_array($f['kind'] ?? '', $words['groups'][(int)$t['grp']]['help'], true) ? 5 : 0;
                event_add((int)$s['userid'], e($t['title']) . " is yours. The first cheque is in the pot, and the work has started. <a href='tenders.php?t={$id}'>To the site</a>.");
                if ($f !== null && $f['state'] !== 'closed') {
                    firm_note((int)$f['id'], ["{$t['title']} is ours, for " . money_formatter((int)$best['price']) . '.']);
                }
            }
            $lift = 2 * ((int)($firms[(int)$best['firm']]['stars'] ?? 5) - 5) + $help;
            $st = json_encode(tender_begin($pot + intdiv((int)$best['price'] * MCC_TENDER_ADVANCE, 100), $pace, $best['promise'], $now, $lift));
            $due = $now;
            $lead = array_values(array_filter($sides[(int)$best['id']], fn (array $s): bool => (int)$s['firm'] === (int)$best['firm']))[0];
            wire_post('money', (int)$lead['userid'], "won the tender for {$t['title']}, against " . (count($bids) - 1) . ' others', (int)$t['city']);
        }
        $db->exec("UPDATE `v4_tenders` SET `state` = 'work', `bid` = ?, `winner` = ?, `firm` = ?, `due` = ?, `ends` = ?, `st` = ? WHERE `id` = ?", [$best['id'], $best['name'], $best['firm'], $due, $ends, $st, $id]);
    });
}

/* ---- delivering it ---- */

/** Move the work on to where the clock says it is. */
function tender_tick(int $id): void
{
    global $db;
    $after = [];
    $db->transaction(function () use ($db, $id, &$after): void {
        $after = [];
        $now = time();
        $bid = (int)$db->value('SELECT `bid` FROM `v4_tenders` WHERE `id` = ?', [$id], 0);
        $firms = tender_lock_firms($id, $bid);
        $t = $db->row('SELECT * FROM `v4_tenders` WHERE `id` = ? FOR UPDATE', [$id]);
        if ($t === null || $t['state'] !== 'work' || (int)$t['due'] > $now) {
            return;
        }
        $b = $db->row('SELECT * FROM `v4_tender_bids` WHERE `id` = ?', [$bid]);
        if ((int)$t['firm'] === 0) {
            tender_house_end($t, $b);
            return;
        }
        $st = json_decode((string)$t['st'], true) ?: tender_begin(0, $b['pace'], $b['promise'], (int)$t['ends'] - MCC_TENDER_PACES[$b['pace']][2] * 86400, 0);
        $due = (int)$t['due'];
        $lead = (int)$db->value('SELECT `userid` FROM `v4_tender_sides` WHERE `tender` = ? AND `firm` = ?', [$id, $t['firm']], 0);
        for ($guard = 0; $guard < 12 && $due <= $now; $guard++) {
            if ($st['ask'] !== null) {                             // nobody came. The foreman does what he would do
                $can = array_values(array_filter(array_keys(tender_ways($st, (int)$t['worth'])), fn (int $i): bool => tender_can($st, (int)$t['worth'], $i)));
                [$said] = tender_take($st, (int)$t['worth'], $can[random_int(0, count($can) - 1)]);
                $st['q'] = max(0, $st['q'] - 3);
                $st['log'][] = [$due, 'The foreman decided for himself. ' . $said];
                $due = $st['i'] < 5 ? $st['start'] + $st['i'] * $st['step'] : (int)$t['ends'] + $st['late'] * 86400;
            } elseif ($st['i'] < 5) {
                tender_next($st, (int)$t['worth'], $b['pace']);
                $due = $st['start'] + ($st['i'] + 1) * $st['step'];
                if ($due > $now && $st['i'] > 0) {
                    event_add($lead, "They want you on the site of <a href='tenders.php?t={$id}'>" . e($t['title']) . '</a>.');
                }
            } else {
                $after = tender_end($t, $b, $st, $firms);
                return;
            }
        }
        $db->exec('UPDATE `v4_tenders` SET `due` = ?, `st` = ? WHERE `id` = ?', [$due, json_encode($st, JSON_INVALID_UTF8_SUBSTITUTE), $id]);
    });
    foreach ($after as [$uid, $client, $points, $why]) {
        tender_standing($uid, $client, $points, $why);
    }
}

/** A house company finishes, well or not, according to its habits. */
function tender_house_end(array $t, array $b): void
{
    global $db;
    $h = tender_words()['houses'][$b['house']] ?? ['Somebody', '', '', 100, 'usual', 40, [], [], 50];
    $good = random_int(1, 100) <= $h[8];
    $grade = $good ? (random_int(1, 4) === 1 ? 4 : 3) : (random_int(1, 3) === 1 ? 1 : 2);
    $ends = tender_words()['ends'][$grade];
    $db->exec("UPDATE `v4_tenders` SET `state` = 'done', `grade` = ?, `result` = ?, `st` = '' WHERE `id` = ?", [$grade, $ends[random_int(0, count($ends) - 1)], $t['id']]);
}

/** The ribbon. Pays everybody out, leaves the marks, and says so in public. Returns what is to be told to the city's powers afterwards. */
function tender_end(array $t, array $b, array $st, array $firms): array
{
    global $db;
    $grade = tender_grade($st);
    [$name, $share, $trust] = MCC_TENDER_GRADES[$grade];
    $price = (int)$b['price'];
    $rest = (int)round(($price - intdiv($price * MCC_TENDER_ADVANCE, 100)) * $share * max(0.7, 1 - 0.03 * $st['late']));
    $total = max(0, (int)$st['pot']) + $rest;
    $sides = $db->all('SELECT * FROM `v4_tender_sides` WHERE `tender` = ? AND `bid` = ? ORDER BY `firm` FOR UPDATE', [$t['id'], $b['id']]);
    $each = intdiv($total, max(1, count($sides)));
    $lines = tender_words()['ends'][$grade];
    $result = $lines[random_int(0, count($lines) - 1)] . ($st['late'] > 0 ? ' It was ' . ($st['late'] === 1 ? 'a day' : "{$st['late']} days") . ' late.' : '') . ($st['kept'] === 0 ? ' What had been promised was not done, and people know.' : ($st['kept'] === 1 ? ' The promise was kept.' : ''));
    $after = [];
    foreach ($sides as $s) {
        $f = $firms[(int)$s['firm']] ?? null;
        $paid = (int)$s['paid'];
        $won = $each - $paid;
        tender_give($f, $s, $each, ['put' => $paid] + ($won >= 0 ? ['other' => $won] : ['losses' => -$won]));
        if ($f !== null && $f['state'] !== 'closed') {
            $f['rep'] = max(0, min(1000, (int)$f['rep'] + [1 => -70, 2 => -20, 3 => 15, 4 => 40][$grade]));
            if ($grade === 4) {
                $f['st']['boost'][] = [3, 5];                      // people come in to see who did it
            }
            firm_note((int)$f['id'], ["{$t['title']}: " . strtolower($name) . ". {$result} " . ($won >= 0 ? 'It made us ' . money_formatter($won) : 'It cost us ' . money_formatter(-$won)) . '.']);
            firm_save($f);
            $m = tender_marks((int)$f['id'], $t['client'], true);
            $m['trust'] += $trust + ($st['kept'] === 0 ? -10 : 0);
            $m['clerk'] += $grade >= 3 ? 5 : -5;
            $m['done'] += $grade >= 3 ? 1 : 0;
            tender_marks_save($m);
        }
        event_add((int)$s['userid'], '<b>' . $name . ':</b> ' . e($t['title']) . '. ' . e($result) . ' ' . ($won >= 0 ? 'Your share came to ' . money_formatter($won) . ' over your stake.' : 'You are ' . money_formatter(-$won) . ' short of your stake.') . " <a href='tenders.php?t={$t['id']}'>The whole of it</a>");
        $after[] = [(int)$s['userid'], $t['client'], [1 => -5.0, 2 => -1.5, 3 => 2.5, 4 => 4.0][$grade] - ($st['kept'] === 0 ? 2 : 0), $t['title']];
    }
    $lead = array_values(array_filter($sides, fn (array $s): bool => (int)$s['firm'] === (int)$t['firm']))[0] ?? $sides[0];
    wire_post('money', (int)$lead['userid'], [1 => 'has made a mess of ', 2 => 'has finished, after a fashion, ', 3 => 'has finished ', 4 => 'has finished, to applause, '][$grade] . $t['title'], (int)$t['city']);
    $keep = ['log' => array_slice($st['log'], -5), 'kept' => $st['kept'], 'late' => $st['late'], 'made' => $total];
    $db->exec("UPDATE `v4_tenders` SET `state` = 'done', `grade` = ?, `result` = ?, `ends` = ?, `st` = ? WHERE `id` = ?", [$grade, substr($result, 0, 255), min(time(), (int)$t['ends'] + $st['late'] * 86400), json_encode($keep, JSON_INVALID_UTF8_SUBSTITUTE), $t['id']]);
    return $after;
}

/** Decide something on the site. The leader decides for everybody. $i: which question it was, so that no answer is given twice. */
function tender_decision(int $userid, int $tender, int $i, int $pick): array|string
{
    global $db;
    $out = 'That has been settled.';
    $db->attempt(function () use ($db, $userid, $tender, $i, $pick, &$out): bool {
        $t = $db->row('SELECT * FROM `v4_tenders` WHERE `id` = ? FOR UPDATE', [$tender]);
        if ($t === null || $t['state'] !== 'work' || (int)$t['firm'] === 0) {
            return false;
        }
        $st = json_decode((string)$t['st'], true) ?: [];
        if ((int)$db->value('SELECT `userid` FROM `v4_tender_sides` WHERE `tender` = ? AND `firm` = ?', [$tender, $t['firm']], 0) !== $userid) {
            $out = 'Whoever signed the offer decides.';
            return false;
        }
        if (($st['ask'] ?? null) === null || $st['i'] !== $i || (int)$t['due'] <= time()) {
            return false;
        }
        if (!tender_can($st, (int)$t['worth'], $pick)) {
            $out = 'There is not enough left in the pot for that.';
            return false;
        }
        $was = $st['pot'];
        [$said, $good] = tender_take($st, (int)$t['worth'], $pick);
        $st['log'][] = [time(), $said];
        $due = $st['i'] < 5 ? $st['start'] + $st['i'] * $st['step'] : (int)$t['ends'] + $st['late'] * 86400;
        $db->exec('UPDATE `v4_tenders` SET `due` = ?, `st` = ? WHERE `id` = ?', [$due, json_encode($st, JSON_INVALID_UTF8_SUBSTITUTE), $tender]);
        $out = ['text' => $said, 'good' => $good, 'cost' => $was - $st['pot']];
        return true;
    });
    return $out;
}

/* ---- for other pages ---- */

/** The plaques of a company: its finished tenders and how its clients feel. */
function tender_plaques(int $firm): array
{
    global $db;
    return ['done' => $db->all("SELECT `t`.`id`, `t`.`title`, `t`.`client`, `t`.`grade`, `t`.`ends`, `t`.`work`, `t`.`grp` FROM `v4_tender_sides` AS `s` INNER JOIN `v4_tenders` AS `t` ON `t`.`id` = `s`.`tender` AND `t`.`bid` = `s`.`bid` WHERE `s`.`firm` = ? AND `t`.`state` = 'done' AND `t`.`grade` >= 3 ORDER BY `t`.`ends` DESC LIMIT 6", [$firm]),
        'marks' => $db->all('SELECT `client`, `trust`, `done` FROM `v4_tender_marks` WHERE `firm` = ? AND `done` > 0 ORDER BY `trust` DESC, `client` LIMIT 3', [$firm])];
}
