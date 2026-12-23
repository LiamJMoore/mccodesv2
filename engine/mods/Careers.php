<?php
declare(strict_types=1);

/**
 * Careers: what goes on at work. Work.php has the jobs, the ladder and the payday; this has the shifts, the boss, and how
 * somebody gets from one rung to the next.
 *
 * Every job belongs to one of nine trades (staff choose, or it is worked out). A trade has its own happenings
 * (engine/careers/shifts.php), leans on its own stats and lends its own perk.
 *
 * A shift is two things that happen, and what you do about them. Each way of dealing with one leans on a stat, says its
 * chance, and teaches that stat, so what is chosen is also what is learned. One shift a day; the first three anybody
 * ever works can be worked one after another, because the first day in the city is when a wage and some muscle matter most.
 *
 * Standing, 0 to 100, is what the boss makes of you. Shifts raise it, missed days wear it down. It is most of the chance
 * when you ask to go up.
 *
 * Learning fades: what a shift teaches is divided by how much you know already (career_learn()). The first three shifts are
 * worth more than a bar of energy in the gym, and after a few months a shift is next to nothing beside it. tools/dev/careers_sim.php prints it.
 *
 * Money: a shift pays 5 to 35 percent of a day's wage on the spot. The wage itself comes at midnight as it always has:
 * whole for people who turn up at least every other day, half after that, nothing after ten days. Nobody loses a job
 * for being away.
 */

/** Trade => what it is called, the stats it leans on, its perk (kind, at the middle rung, at the top one, in words) and what is learned there. */
const MCC_CAREERS = [
    'docks' => ['name' => 'Dock work', 'stats' => ['strength', 'labour'], 'perk' => ['fight_damage', 2, 4, 'harder punches'], 'knack' => 'a docker&rsquo;s swing'],
    'door' => ['name' => 'Door work', 'stats' => ['guard', 'strength'], 'perk' => ['fight_guard', 3, 5, 'better guard in a fight'], 'knack' => 'how to stand'],
    'press' => ['name' => 'Newspapers', 'stats' => ['IQ', 'agility'], 'perk' => ['heist_success', 1, 2, 'on the chance of a heist'], 'knack' => 'a nose for a way in'],
    'garage' => ['name' => 'Motors', 'stats' => ['labour', 'agility'], 'perk' => ['mug_pay', 4, 8, 'more from muggings'], 'knack' => 'quick hands'],
    'ward' => ['name' => 'Medicine', 'stats' => ['IQ', 'guard'], 'perk' => ['hospital_time', 6, 12, 'less time in hospital'], 'knack' => 'a steady needle'],
    'office' => ['name' => 'Office work', 'stats' => ['IQ', 'guard'], 'perk' => ['jail_time', 6, 12, 'less time in jail'], 'knack' => 'the right form'],
    'stage' => ['name' => 'Show business', 'stats' => ['agility', 'IQ'], 'perk' => ['crime_success', 1, 2, 'on the chance of a crime'], 'knack' => 'a straight face'],
    'tables' => ['name' => 'Gambling', 'stats' => ['IQ', 'agility'], 'perk' => ['crime_pay', 3, 6, 'more from crimes'], 'knack' => 'an eye for money'],
    'pit' => ['name' => 'Mining', 'stats' => ['strength', 'labour'], 'perk' => ['gym_gain', 2, 4, 'more from the gym'], 'knack' => 'a miner&rsquo;s back'],
];
/** The ready-made city's firms, by name: trade, the boss's temper, the number their face is drawn from. */
const MCC_CAREER_FIRMS = [
    'Harbour Yard' => ['docks', 'strict', 31], 'Blue Door Club' => ['door', 'greedy', 5], 'Evening Courier' => ['press', 'dry', 57], 'Marlow Garage' => ['garage', 'greedy', 35],
    'St Brides Infirmary' => ['ward', 'strict', 46], 'City Hall' => ['office', 'vain', 47], 'Palace Variety Theatre' => ['stage', 'vain', 14], 'Municipal Morgue' => ['ward', 'dry', 22],
    'Meridian Tables' => ['tables', 'greedy', 56], 'Slagworth Colliery' => ['pit', 'strict', 29], 'Halcyon Shipyard' => ['docks', 'dry', 39], 'Ministry of Supply' => ['office', 'dry', 4],
];
/** Temper => [the word, what people say, the way of asking they like, the one they do not]. */
const MCC_CAREER_TEMPERS = [
    'strict' => ['Strict', 'Writes down when you came in. Respects a record and nothing else.', 'record', 'flatter'],
    'vain' => ['Vain', 'Keeps a mirror where the clock should be. Kind words go in and stay in.', 'flatter', 'bluff'],
    'greedy' => ['Hard-headed', 'Counts the spoons. Pays for what might walk out of the door.', 'bluff', 'record'],
    'dry' => ['Dry', 'Has heard it all, and corrected the grammar. Likes figures.', 'record', 'bluff'],
];
const MCC_CAREER_FACES = 600000000;        // their faces are drawn from numbers no player will have
/** The three ways to ask: what you say, points on the chance, standing if it fails, what comes with a yes (career_ask() gives it). */
const MCC_CAREER_ASKS = [
    'record' => ['Show your record', 'You put the dates and the figures on the desk, and stop talking.', 0, 3, ''],
    'flatter' => ['Say what you have learned from them', 'You say it to the window, as if it had only just struck you.', 0, 6, 'A yes also lifts your standing by 5.'],
    'bluff' => ['Say that somebody else is asking', 'You leave a rival&rsquo;s card where it can be seen.', -10, 15, 'A yes comes with a day&rsquo;s new wage.'],
];
const MCC_CAREER_START = 30;               // standing on the first day; what was done elsewhere adds up to 20
const MCC_CAREER_ASK_FROM = 40;            // standing under which there is no point in asking
const MCC_CAREER_SHIFTS = [2, 4, 6, 9, 12, 15];        // shifts worked at a rung before the next can be asked for
const MCC_CAREER_FREE = 3;                 // the first shifts of all, which need no night between them
const MCC_CAREER_LEVELS = [['easy', 14, 1, 0, 5.0], ['fair', 0, 2, 0, 8.0], ['bold', -16, 3, -1, 12.0]];   // the three ways: word, points on the chance, worth if it comes off, and if not, what it teaches
const MCC_CAREER_RUNGS = [1, 1.5, 2, 2.6, 3.3, 4];     // what a shift teaches, times this, at each rung
const MCC_CAREER_FADE = ['IQ' => 60, 'other' => 200];  // learning halves when a stat reaches this
/** How a shift went, from the least it takes: [word, percent of a day's wage, standing]. */
const MCC_CAREER_MARKS = [5 => ['A shift they will talk about', 35, 6], 3 => ['A good shift', 25, 4], 1 => ['A fair shift', 15, 2], -9 => ['A poor shift', 5, -2]];
const MCC_CAREER_OFFER = 6;                // one shift in this many ends with an offer
const MCC_CAREER_OFFER_PAY = 60;           // percent of a day's wage
const MCC_CAREER_OFFER_COST = 25;          // standing, if it comes out; anybody with less is sacked
const MCC_CAREER_AWAY = [2, 10];           // days away with a whole wage, then with half
const MCC_CAREER_LIKED = 80;               // standing from which the wage is...
const MCC_CAREER_LIKED_PAY = 10;           // ...this much more, in percent
const MCC_CAREER_BARRED = 7;               // days before a firm that sacked somebody will look at them

/** Today, as a number that goes up by one at midnight, by the game's own clock. */
function career_day(): int
{
    return intdiv((int)strtotime(date('Y-m-d') . ' 00:00:00 UTC'), 86400);
}

function career_book(): array
{
    static $book = null;
    return $book ??= require dirname(__DIR__) . '/careers/shifts.php';
}

/** The ranks of a job from the bottom up. */
function career_rungs(int $job): array
{
    return once("career_rungs_{$job}", fn () => array_reverse(job_ladder($job)));
}

/** Which trade a job is: what staff chose, or the firm's name, or whatever its ranks ask for most. */
function career_trade(array $job, array $rungs): string
{
    if (isset(MCC_CAREERS[$job['jTRADE'] ?? ''])) {
        return $job['jTRADE'];
    }
    if (isset(MCC_CAREER_FIRMS[$job['jNAME']])) {
        return MCC_CAREER_FIRMS[$job['jNAME']][0];
    }
    $sum = ['docks' => 0, 'garage' => 0, 'office' => 0];
    foreach ($rungs as $r) {
        $sum['docks'] += (int)$r['jrSTRN'] / 2 + 5 * (int)$r['jrSTRG'];
        $sum['garage'] += (int)$r['jrLABOURN'] / 3 + 3 * (int)$r['jrLABOURG'];
        $sum['office'] += 4 * (int)$r['jrIQN'] + 12 * (int)$r['jrIQG'];
    }
    arsort($sum);
    return (string)array_key_first($sum);
}

/** ['name', 'temper', 'face']: the name is plain text, and may be empty. */
function career_boss(array $job): array
{
    $known = MCC_CAREER_FIRMS[$job['jNAME']] ?? null;
    $seed = abs(crc32($job['jNAME'] . $job['jID']));
    return ['name' => (string)$job['jOWNER'], 'temper' => $known[1] ?? array_keys(MCC_CAREER_TEMPERS)[$seed % 4], 'face' => MCC_CAREER_FACES + ($known[2] ?? 1 + $seed % 70)];
}

/** 0, 1 from the middle rung, 2 at the top. $at counts from 0. A ladder of one or two rungs has only the lesser one, at its top. */
function career_perk_at(int $at, int $rungs): int
{
    return $rungs < 3 ? ($rungs > 0 && $at === $rungs - 1 && $rungs === 2 ? 1 : 0) : ($at >= $rungs - 1 ? 2 : ($at + 1 >= intdiv($rungs + 1, 2) ? 1 : 0));
}

/** "4% harder punches", or half of it for a trade that was left. Points and percent read the same way as in Bonus.php. */
function career_perk_text(string $trade, int $level, bool $left = false): string
{
    if ($level < 1 || !isset(MCC_CAREERS[$trade])) {
        return '';
    }
    [$kind, , , $words] = MCC_CAREERS[$trade]['perk'];
    $n = career_perk_size($trade, $level, $left);
    return in_array($kind, ['heist_success', 'crime_success'], true) ? "+{$n} {$words}" : "{$n}% {$words}";
}

function career_perk_size(string $trade, int $level, bool $left): int
{
    $n = $level < 1 || !isset(MCC_CAREERS[$trade]) ? 0 : (int)MCC_CAREERS[$trade]['perk'][min(2, $level)];
    return $left ? intdiv($n + 1, 2) : $n;
}

/** What the trade they are in, and half of what the one before it, lends. One query a page, on a primary key. */
function career_bonus(int $userid, string $kind): int
{
    global $db;
    static $kinds = null;
    $kinds ??= array_column(array_column(MCC_CAREERS, 'perk'), 0);
    if (!in_array($kind, $kinds, true)) {
        return 0;
    }
    if (!isset($GLOBALS['mcc_career_perks'][$userid])) {   // the club's tip comes with it: a page which counts bonuses asks for both
        $r = $db->row('SELECT `c`.`trade`, `c`.`perk`, `c`.`left_trade`, `c`.`left_perk`, `l`.`lead`, `l`.`lead_until` FROM (SELECT ? AS `who`) AS `w`
            LEFT JOIN `v4_career` AS `c` ON `c`.`userid` = `w`.`who` LEFT JOIN `v4_clubs` AS `l` ON `l`.`userid` = `w`.`who`', [$userid]);
        $GLOBALS['mcc_club_lead'][$userid] ??= ['lead' => (string)$r['lead'], 'lead_until' => (int)$r['lead_until']];
        $GLOBALS['mcc_career_perks'][$userid] = $r;
    }
    $c = $GLOBALS['mcc_career_perks'][$userid];
    $sum = 0;
    foreach ([['trade', 'perk', false], ['left_trade', 'left_perk', true]] as [$t, $p, $left]) {
        if (($c[$t] ?? '') !== '' && isset(MCC_CAREERS[$c[$t]]) && MCC_CAREERS[$c[$t]]['perk'][0] === $kind && !($left && $c[$t] === $c['trade'] && (int)$c['perk'] > 0)) {
            $sum += career_perk_size($c[$t], (int)$c[$p], $left);
        }
    }
    return $sum;
}
bonus_provide('career_bonus', 'Your trade', 'job.php');

/**
 * Somebody and their work, or null if they have none (or it no longer exists): their stats, 'j' the job, 'rungs', 'at' the
 * rung they are on, 'trade', and 'c' their row of v4_career. A row that is missing, or about another job, is started here:
 * somebody who has held the post since before there were shifts is taken to have worked them.
 */
function career_of(int $userid, bool $lock = false): ?array
{
    global $db;
    $u = $db->row('SELECT `u`.`userid`, `u`.`job`, `u`.`jobrank`, `u`.`jail`, `u`.`hospital`, `s`.`strength`, `s`.`agility`, `s`.`guard`, `s`.`labour`, `s`.`IQ` FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid`
                   WHERE `u`.`userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]);
    if ($u === null || (int)$u['job'] === 0) {
        return null;
    }
    $j = $db->row('SELECT * FROM `jobs` WHERE `jID` = ?', [(int)$u['job']]);
    $rungs = $j === null ? [] : career_rungs((int)$j['jID']);
    $at = array_search((int)$u['jobrank'], array_map('intval', array_column($rungs, 'jrID')), true);
    if ($j === null || $at === false) {
        return null;
    }
    $trade = career_trade($j, $rungs);
    $perk = career_perk_at($at, count($rungs));
    $c = $db->row('SELECT * FROM `v4_career` WHERE `userid` = ?', [$userid]);
    if ($c === null || (int)$c['job'] !== (int)$u['job']) {
        $c = career_begin($userid, (int)$u['job'], (int)$u['jobrank'], $trade, $perk, 55, 99);
    } elseif ((int)$c['post'] !== (int)$u['jobrank'] || $c['trade'] !== $trade || (int)$c['perk'] !== $perk) {
        $db->run('UPDATE `v4_career` SET `here` = IF(`post` = ?, `here`, 0), `post` = ?, `trade` = ?, `perk` = ? WHERE `userid` = ?', [(int)$u['jobrank'], (int)$u['jobrank'], $trade, $perk, $userid]);
        unset($GLOBALS['mcc_career_perks'][$userid]);
        $c = $db->row('SELECT * FROM `v4_career` WHERE `userid` = ?', [$userid]);
    }
    $c['shift'] = $c['shift'] !== '' ? json_decode((string)$c['shift'], true) : null;
    return $u + ['j' => $j, 'rungs' => $rungs, 'at' => $at, 'trade' => $trade, 'c' => $c];
}

/** A new row for a new job. What was left behind (shifts worked, the last trade, who has barred them) stays. */
function career_begin(int $userid, int $job, int $post, string $trade, int $perk, int $standing, int $here): array
{
    global $db;
    $db->run("INSERT INTO `v4_career` (`userid`, `job`, `post`, `trade`, `perk`, `standing`, `here`, `seen`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
              ON DUPLICATE KEY UPDATE `job` = VALUES(`job`), `post` = VALUES(`post`), `trade` = VALUES(`trade`), `perk` = VALUES(`perk`), `standing` = VALUES(`standing`), `here` = VALUES(`here`), `seen` = VALUES(`seen`), `asked` = 0, `shift` = ''",
        [$userid, $job, $post, $trade, $perk, $standing, $here, career_day()]);
    unset($GLOBALS['mcc_career_perks'][$userid]);
    return $db->row('SELECT * FROM `v4_career` WHERE `userid` = ?', [$userid]);
}

/** Out of the job, inside a transaction: what they knew is written down, and the trade goes on lending half. */
function career_end(array $me): void
{
    global $db;
    $db->run('INSERT INTO `v4_career_known` (`userid`, `job`, `best`, `shifts`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `best` = GREATEST(`best`, VALUES(`best`)), `shifts` = `shifts` + VALUES(`shifts`)',
        [$me['userid'], $me['job'], $me['at'], min(99, (int)$me['c']['here'])]);
    // set left to right: the old trade is kept only if it taught them something
    $db->run("UPDATE `v4_career` SET `left_trade` = IF(`perk` > 0, `trade`, `left_trade`), `left_perk` = IF(`perk` > 0, `perk`, `left_perk`), `job` = 0, `post` = 0, `trade` = '', `perk` = 0, `standing` = 0, `here` = 0, `shift` = '' WHERE `userid` = ?", [$me['userid']]);
    unset($GLOBALS['mcc_career_perks'][(int)$me['userid']]);
}

/** Which rung a firm would take somebody on at: the first, or for somebody it knows, the one below the best they reached, if they are still up to it. */
function career_entry(array $rungs, int $first, array $stats, int $best): int
{
    $start = (int)array_search($first, array_map('intval', array_column($rungs, 'jrID')), true);
    for ($i = min($best - 1, count($rungs) - 1); $i > $start; $i--) {
        if (job_qualified($rungs[$i], $stats)) {
            return $i;
        }
    }
    return $start;
}

/** What a rung expects in a stat, for the sums below. */
function career_expects(array $rank, string $stat): float
{
    $need = ['strength' => (int)$rank['jrSTRN'], 'labour' => (int)$rank['jrLABOURN'], 'IQ' => (int)$rank['jrIQN']][$stat] ?? 0;
    return (float)max(10, $need ?: ($stat === 'IQ' ? 10 : max((int)$rank['jrSTRN'] / 2, (int)$rank['jrLABOURN'] / 4, (int)$rank['jrIQN'] / 2)));
}

/** The chance, in percent, exactly as it is rolled and shown. $way is 0 to 2, easiest first. */
function career_chance(array $stats, array $rank, string $stat, int $way): int
{
    $better = 18 * log(max(1.0, (float)$stats[$stat]) / career_expects($rank, $stat), 2);
    return (int)max(10, min(92, round(64 + max(-30, min(20, $better)) + MCC_CAREER_LEVELS[$way][1])));
}

/** What one thing done at work adds to a stat. */
function career_learn(float $have, string $stat, int $way, bool $won, int $at): float
{
    $iq = $stat === 'IQ';
    $n = ($won ? MCC_CAREER_LEVELS[$way][4] : 2.5) * MCC_CAREER_RUNGS[min($at, count(MCC_CAREER_RUNGS) - 1)] * ($iq ? .5 : 1);
    return round($n / (1 + max(0.0, $have) / MCC_CAREER_FADE[$iq ? 'IQ' : 'other']), 2);
}

/** Do something with the player's work locked. $work returns a string (why not, and nothing changes) or what came of it. */
function career_do(int $userid, callable $work): array|string
{
    global $db;
    $out = 'You are out of work.';
    $db->attempt(function () use ($userid, $work, &$out): bool {
        $me = career_of($userid, true);
        $out = $me === null ? 'You are out of work.' : $work($me);
        return is_array($out);
    });
    return $out;
}

/** Null if a shift can be started now, or why not. */
function career_shut(array $me): ?string
{
    if ((int)$me['jail'] > 0 || (int)$me['hospital'] > 0) {
        return (int)$me['jail'] > 0 ? 'You are in a cell. They will manage without you.' : 'You are in a hospital bed. They will manage without you.';
    }
    return (int)$me['c']['shift_day'] >= career_day() && (int)$me['c']['total'] >= MCC_CAREER_FREE ? 'You have done your shift. The next one starts after midnight.' : null;
}

function career_start(int $userid): array|string
{
    return career_do($userid, function (array $me) use ($userid): array|string {
        global $db;
        if ($me['c']['shift'] !== null) {
            return 'You are in the middle of one.';
        }
        if (($why = career_shut($me)) !== null) {
            return $why;
        }
        $book = career_book()[$me['trade']];
        $two = (array)array_rand($book['happens'], 2);
        shuffle($two);
        $shift = ['step' => 0, 'what' => $two, 'offer' => random_int(1, MCC_CAREER_OFFER) === 1 && (int)$me['c']['total'] >= MCC_CAREER_FREE ? array_rand($book['offers']) : -1, 'sum' => 0, 'learned' => []];
        $db->run('UPDATE `v4_career` SET `shift` = ?, `shift_day` = ?, `seen` = ?, `total` = `total` + 1 WHERE `userid` = ?', [json_encode($shift), career_day(), career_day(), $userid]);
        return ['shift' => $shift];
    });
}

/** What is in front of somebody on a shift: ['text', 'ways' => [[words, stat, chance, word], ...]], or the offer: ['offer' => text, 'take' => words, 'pay', 'risk']. */
function career_scene(array $me): ?array
{
    $s = $me['c']['shift'];
    if ($s === null) {
        return null;
    }
    $book = career_book()[$me['trade']];
    $rank = $me['rungs'][$me['at']];
    if ($s['step'] >= 2) {
        $o = $book['offers'][$s['offer']] ?? $book['offers'][0];
        return ['offer' => $o[0], 'take' => $o[1], 'went' => $o[2], 'caught' => $o[3], 'pay' => intdiv((int)$rank['jrPAY'] * MCC_CAREER_OFFER_PAY, 100), 'risk' => career_risk($me)];
    }
    $h = $book['happens'][$s['what'][$s['step']]] ?? $book['happens'][0];     // the book may have been edited since
    $ways = [];
    foreach ($h[1] as $i => $w) {
        $ways[] = ['do' => $w[0], 'stat' => $w[1], 'chance' => career_chance($me, $rank, $w[1], $i), 'word' => MCC_CAREER_LEVELS[$i][0], 'good' => $w[2], 'bad' => $w[3]];
    }
    return ['text' => $h[0], 'ways' => $ways];
}

/** The chance that an offer comes out. The better they think of you, the closer they look. */
function career_risk(array $me): int
{
    return 25 + intdiv((int)$me['c']['standing'], 5) + (career_boss($me['j'])['temper'] === 'strict' ? 10 : 0);
}

/** Deal with what is in front of you. $step is the one the page was showing, so pressing twice does it once. */
function career_act(int $userid, int $step, int $way): array|string
{
    return career_do($userid, function (array $me) use ($userid, $step, $way): array|string {
        global $db;
        $s = $me['c']['shift'];
        if ($s === null || $s['step'] !== $step || $step > 1 || !isset(MCC_CAREER_LEVELS[$way])) {
            return 'That has been dealt with.';
        }
        $w = career_scene($me)['ways'][$way];
        $won = random_int(1, 100) <= $w['chance'];
        $gain = career_learn((float)$me[$w['stat']], $w['stat'], $way, $won, $me['at']);
        // the column is one of five names from the book, not anything that was sent
        $db->exec("UPDATE `userstats` SET `{$w['stat']}` = `{$w['stat']}` + ? WHERE `userid` = ?", [$gain, $userid]);
        $s['learned'][$w['stat']] = round(($s['learned'][$w['stat']] ?? 0) + $gain, 2);
        $s['sum'] += MCC_CAREER_LEVELS[$way][$won ? 2 : 3];
        $s['step']++;
        $out = ['won' => $won, 'text' => $won ? $w['good'] : $w['bad'], 'stat' => $w['stat'], 'gain' => $gain, 'over' => false];
        if ($s['step'] >= 2) {
            $out = career_marked($me, $s) + $out;
            $out['over'] = true;
            if ($s['offer'] < 0) {
                $db->run("UPDATE `v4_career` SET `shift` = '' WHERE `userid` = ?", [$userid]);
                return $out;
            }
        }
        $db->run('UPDATE `v4_career` SET `shift` = ? WHERE `userid` = ?', [json_encode($s), $userid]);
        return $out;
    });
}

/** The end of a shift, inside the lock: the money, and what the boss makes of it. */
function career_marked(array $me, array $s): array
{
    global $db;
    foreach (MCC_CAREER_MARKS as $from => [$word, $percent, $standing]) {
        if ($s['sum'] >= $from) {
            break;
        }
    }
    $id = (int)$me['userid'];
    $pay = max(1, (int)bonus_apply(intdiv((int)$me['rungs'][$me['at']]['jrPAY'] * $percent, 100), $id, 'job_pay'));
    wallet_give($id, 'money', $pay);
    $now = max(0, min(100, (int)$me['c']['standing'] + $standing));
    $db->run('UPDATE `v4_career` SET `standing` = ?, `here` = `here` + 1 WHERE `userid` = ?', [$now, $id]);
    return ['mark' => $word, 'pay' => $pay, 'standing' => $now - (int)$me['c']['standing'], 'learned' => $s['learned']];
}

/** Take what the stranger offers, or do not. */
function career_offered(int $userid, bool $take): array|string
{
    return career_do($userid, function (array $me) use ($userid, $take): array|string {
        global $db;
        $o = career_scene($me);
        if ($o === null || !isset($o['offer'])) {
            return 'They have gone.';
        }
        $db->run("UPDATE `v4_career` SET `shift` = '' WHERE `userid` = ?", [$userid]);
        if (!$take) {
            return ['how' => 'no'];
        }
        if (random_int(1, 100) > $o['risk']) {
            wallet_give($userid, 'money', max(1, $o['pay']));
            return ['how' => 'paid', 'text' => $o['went'], 'pay' => max(1, $o['pay'])];
        }
        if ((int)$me['c']['standing'] >= MCC_CAREER_OFFER_COST) {
            $db->run('UPDATE `v4_career` SET `standing` = `standing` - ? WHERE `userid` = ?', [MCC_CAREER_OFFER_COST, $userid]);
            return ['how' => 'caught', 'text' => $o['caught']];
        }
        career_end($me);
        $db->exec('UPDATE `users` SET `job` = 0, `jobrank` = 0 WHERE `userid` = ?', [$userid]);
        $db->run('UPDATE `v4_career` SET `barred` = ?, `barred_till` = ? WHERE `userid` = ?', [$me['job'], career_day() + MCC_CAREER_BARRED, $userid]);
        return ['how' => 'sacked', 'text' => $o['caught']];
    });
}

/** What stands between somebody and the next rung: ['rank' => it or null, 'shifts', 'worked', 'why' => null or what is missing, 'ways' => [way => chance]]. */
function career_next(array $me): array
{
    $next = $me['rungs'][$me['at'] + 1] ?? null;
    if ($next === null) {
        return ['rank' => null, 'shifts' => 0, 'worked' => 0, 'why' => 'top', 'ways' => []];
    }
    $need = MCC_CAREER_SHIFTS[min($me['at'], count(MCC_CAREER_SHIFTS) - 1)];
    $worked = (int)$me['c']['here'];
    $standing = (int)$me['c']['standing'];
    $why = !job_qualified($next, $me) ? 'stats' : ($worked < $need ? 'shifts' : ($standing < MCC_CAREER_ASK_FROM ? 'standing' : ((int)$me['c']['asked'] >= career_day() ? 'asked' : null)));
    $boss = MCC_CAREER_TEMPERS[career_boss($me['j'])['temper']];
    $ways = [];
    foreach (MCC_CAREER_ASKS as $k => $a) {
        $ways[$k] = (int)max(10, min(95, round(40 + ($me['at'] === 0 ? 25 : 0) + ($standing - 50) * .8 + min(20, max(0, $worked - $need) * 4) + $a[2] + ($boss[2] === $k ? 12 : 0) - ($boss[3] === $k ? 12 : 0))));
    }
    return ['rank' => $next, 'shifts' => $need, 'worked' => $worked, 'why' => $why, 'ways' => $ways];
}

/** Ask to go up. One rung at a time, one ask a day. */
function career_ask(int $userid, string $way): array|string
{
    return career_do($userid, function (array $me) use ($userid, $way): array|string {
        global $db;
        $n = career_next($me);
        if ($n['why'] !== null || !isset($n['ways'][$way])) {
            return match ($n['why']) {
                'top' => 'There is nowhere higher to go here.', 'stats' => 'You cannot be promoted at this time. The ladder shows what is missing.', 'shifts' => 'You have not been at this rung long enough.',
                'standing' => 'They would not hear you out. Turn up, do it well, and try again.', 'asked' => 'You asked today. Ask again after midnight.', default => 'That is not a way of asking.',
            };
        }
        if (random_int(1, 100) > $n['ways'][$way]) {
            $lost = min((int)$me['c']['standing'], MCC_CAREER_ASKS[$way][3]);
            $db->run('UPDATE `v4_career` SET `asked` = ?, `standing` = `standing` - ? WHERE `userid` = ?', [career_day(), $lost, $userid]);
            return ['up' => false, 'lost' => $lost];
        }
        $rank = $n['rank'];
        $db->exec('UPDATE `users` SET `jobrank` = ? WHERE `userid` = ?', [(int)$rank['jrID'], $userid]);
        $perk = career_perk_at($me['at'] + 1, count($me['rungs']));
        $db->run('UPDATE `v4_career` SET `post` = ?, `perk` = ?, `here` = 0, `standing` = LEAST(100, `standing` + ?) WHERE `userid` = ?', [(int)$rank['jrID'], $perk, $way === 'flatter' ? 5 : 0, $userid]);
        unset($GLOBALS['mcc_career_perks'][$userid]);
        $bonus = 0;
        if ($way === 'bluff' && (int)$rank['jrPAY'] > 0) {
            $bonus = (int)$rank['jrPAY'];
            wallet_give($userid, 'money', $bonus);
        }
        return ['up' => true, 'rank' => $rank, 'bonus' => $bonus, 'perk' => $perk > (int)$me['c']['perk'] ? career_perk_text($me['trade'], $perk) : ''];
    });
}

/** What share of the wage comes at midnight, in percent, after this many days away. */
function career_share(int $away, int $standing): int
{
    return $away <= MCC_CAREER_AWAY[0] ? 100 + ($standing >= MCC_CAREER_LIKED ? MCC_CAREER_LIKED_PAY : 0) : ($away <= MCC_CAREER_AWAY[1] ? 50 : 0);
}

/** For the home page and the menu: whether a shift is waiting for them. One query on primary keys. */
function career_waiting(int $userid): bool
{
    global $db;
    return $db->value("SELECT 1 FROM `users` AS `u` LEFT JOIN `v4_career` AS `c` ON `c`.`userid` = `u`.`userid` AND `c`.`job` = `u`.`job`
                       WHERE `u`.`userid` = ? AND `u`.`job` > 0 AND `u`.`jail` = 0 AND `u`.`hospital` = 0 AND (`c`.`userid` IS NULL OR `c`.`shift` <> '' OR `c`.`shift_day` < ? OR `c`.`total` < ?)", [$userid, career_day(), MCC_CAREER_FREE]) !== null;
}

/** For a profile card: ['rank', 'firm', 'trade', 'at', 'of', 'boss'] of anybody in work, as plain text, or null. Reads only; three short queries. */
function career_card(int $userid): ?array
{
    global $db;
    $u = $db->row('SELECT `u`.`jobrank`, `j`.* FROM `users` AS `u` INNER JOIN `jobs` AS `j` ON `j`.`jID` = `u`.`job` WHERE `u`.`userid` = ?', [$userid]);
    $rungs = $u === null ? [] : career_rungs((int)$u['jID']);
    $at = array_search((int)($u['jobrank'] ?? 0), array_map('intval', array_column($rungs, 'jrID')), true);
    return $at === false ? null : ['rank' => $rungs[$at]['jrNAME'], 'firm' => $u['jNAME'], 'trade' => career_trade($u, $rungs), 'at' => $at + 1, 'of' => count($rungs), 'boss' => (string)$u['jOWNER']];
}
