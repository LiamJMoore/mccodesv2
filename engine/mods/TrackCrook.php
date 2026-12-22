<?php
declare(strict_types=1);

/**
 * LMCodes: the crooked side of the races, and the people paid to notice.
 *
 * Three ways to know, or arrange, more than the paper says. A TIP: one of three people names a horse. Each tells the truth
 * at a rate of their own, dealt anew every racing year and never printed; what they said before, and how it ran, is. Since no
 * price returns more than MCC_TRACK_BEST, a good tip saves you the study and no tip is a way to make money. A NOBBLED
 * FAVOURITE: a handful of something in the trainers' own favourite's feed. A RINGER: a better horse, painted, in place of one of yours.
 * The last two do turn the odds, so they cost money, nerve and heat, can go wrong on the spot, and are looked into after
 * the race. The stewards keep a file on everybody: each job, and each time caught, makes the next more likely to be noticed,
 * and it fades by the day. Caught means a fine, your slips on that race void, heat, and nobody taking your bets for days.
 *
 * MONEY, from tools/dev/track_odds.php, for somebody who bets all they may on what is then the best of the rest: a nobbled favourite is
 * worth about $13 for each level a day on average, a ringer about $50 for each level once in three days in the small races and
 * a loss in the big ones, before the heat and the days warned off. That is nothing beside an ordinary day; the story is the
 * point. A player's own horse is never nobbled: somebody sleeps in its box.
 */
const MCC_TRACK_TIP = [20, 10];            // what a tip costs: so much, and so much for each level
const MCC_TRACK_TRUTH = [0.88, 0.62, 0.30];                // how often each of the three tells the truth, dealt out every racing year
const MCC_TRACK_NOBBLE = ['points' => 15, 'level' => 20, 'brave' => 0.2, 'spot' => 10, 'after' => 8, 'heat' => 7];
const MCC_TRACK_RINGER = ['points' => 10, 'level' => 40, 'purse' => 0.03, 'after' => 34, 'heat' => 9, 'days' => 3];
const MCC_TRACK_FILE = ['nobble' => 10, 'ringer' => 14, 'caught' => 30, 'fade' => 7];       // points on the file, of 100, and what goes in a day
const MCC_TRACK_FINE = 120;                // for each level, and the first prize on top for a ringer
const MCC_TRACK_WARNED = 3 * 86400;
const MCC_TRACK_BARRED = 5 * 86400;        // a horse's own punishment for having been somebody else

/** What the races know about a player, with the file as it has faded to. Takes no lock and makes no row. */
function track_person(int $userid): array
{
    global $db;
    $p = $db->row('SELECT * FROM `v4_track_people` WHERE `userid` = ?', [$userid]) ?? ['userid' => $userid, 'silks' => '', 'file' => 0, 'file_at' => 0, 'warned' => 0, 'nobbled' => '2000-01-01', 'ringer' => 0, 'fed' => '2000-01-01'];
    $p['file'] = (int)max(0, (int)$p['file'] - (time() - (int)$p['file_at']) / 86400 * MCC_TRACK_FILE['fade']);
    $p['warned'] = (int)$p['warned'];
    return $p;
}

/** Change what they know. Inside a transaction that already holds the player's own row. */
function track_person_set(int $userid, array $set): void
{
    global $db;
    $db->run("INSERT IGNORE INTO `v4_track_people` (`userid`) VALUES (?)", [$userid]);
    $db->exec('UPDATE `v4_track_people` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($set))) . ' WHERE `userid` = ?', [...array_values($set), $userid]);
}

function track_file_add(int $userid, int $points): void
{
    track_person_set($userid, ['file' => min(100, track_person($userid)['file'] + $points), 'file_at' => time()]);
}

function track_file_word(int $file): string
{
    return match (true) { $file < 5 => 'The stewards have never heard of you.', $file < 25 => 'The stewards have your name on a slip of paper.', $file < 55 => 'The stewards have a file on you, and it is not thin.', default => 'The stewards stop talking when you walk past.' };
}

/** How often one of the three tells the truth this racing year. Not for showing. */
function track_truth(int $lad, ?int $now = null): float
{
    $year = track_year($now);
    $by = [];
    foreach ([0, 1, 2] as $i) {
        $by[$i] = track_dice("lad {$year} {$i}");
    }
    asort($by);
    return MCC_TRACK_TRUTH[array_search($lad, array_keys($by), true)];
}

function track_tip_price(int $level): int
{
    return MCC_TRACK_TIP[0] + MCC_TRACK_TIP[1] * $level;
}

/** Buy a word from one of the three. ['horse' => id] or why not. */
function track_tip(int $userid, int $level, int $race, int $lad): array|string
{
    global $db;
    $out = [];
    $said = 'Nobody answers.';
    if (!isset(track_words()['lads'][$lad])) {
        return $said;
    }
    $db->attempt(function () use ($db, $userid, $level, $race, $lad, &$out, &$said): bool {
        $me = $db->row('SELECT `location`, `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $r = $db->row('SELECT * FROM `v4_track_races` WHERE `id` = ?', [$race]);
        $said = match (true) {
            $r === null || $r['state'] !== 'open' || (int)$r['off'] <= time() => 'Too late for that one.',
            (int)$me['jail'] > 0 || (int)$me['hospital'] > 0 => 'Not until you are out.',
            $lad !== 1 && (int)$me['location'] !== (int)$r['city'] => 'You have to be at the course to be whispered to.',
            $db->value('SELECT 1 FROM `v4_track_plots` WHERE `race` = ? AND `kind` = ? AND `userid` = ?', [$race, "tip{$lad}", $userid]) !== null => 'You have had that one already. It has not changed.',
            !heist_money($userid, -track_tip_price($level), 'a word at the races') => 'You do not have the price of it on you.',
            default => null,
        };
        if ($said !== null) {
            return false;
        }
        $worth = [];
        foreach ($db->all('SELECT `horse`, `p`, `win` FROM `v4_track_runners` WHERE `race` = ?', [$race]) as $x) {
            $worth[(int)$x['horse']] = (int)$x['p'] / 1e6 * (int)$x['win'] / 100 + ((int)$x['p'] < 70000 ? -0.5 : 0) + track_luck() / 1000;       // the best value that has a real chance
        }
        arsort($worth);
        $by = array_keys($worth);
        $good = track_luck() < track_truth($lad);
        $half = intdiv(count($by), 2);
        $horse = $good ? $by[0] : $by[random_int($half, count($by) - 1)];
        $db->insert('v4_track_plots', ['race' => $race, 'kind' => "tip{$lad}", 'userid' => $userid, 'horse' => $horse, 'who' => $lad, 'at' => time(), 'state' => 'done']);
        $out = ['horse' => $horse];
        return true;
    });
    return $out ?: (string)$said;
}

/** What each of the three has told a player this racing year, and how it ran: [lad => [told, won, placed]]. One query. */
function track_tip_record(int $userid): array
{
    global $db;
    $out = [[0, 0, 0], [0, 0, 0], [0, 0, 0]];
    foreach ($db->all("SELECT `p`.`who`, COUNT(*) AS `n`, SUM(`r`.`official` = 1) AS `w`, SUM(`r`.`official` BETWEEN 1 AND 3) AS `t` FROM `v4_track_plots` AS `p` INNER JOIN `v4_track_runners` AS `r` ON `r`.`race` = `p`.`race` AND `r`.`horse` = `p`.`horse` INNER JOIN `v4_track_races` AS `c` ON `c`.`id` = `p`.`race` AND `c`.`state` = 'paid'
                       WHERE `p`.`userid` = ? AND `p`.`kind` IN ('tip0', 'tip1', 'tip2') AND `p`.`at` >= ? GROUP BY `p`.`who`", [$userid, track_year_starts(track_year())]) as $r) {
        $out[(int)$r['who']] = [(int)$r['n'], (int)$r['w'], (int)$r['t']];
    }
    return $out;
}

function track_nobble_price(int $level): int
{
    return MCC_TRACK_NOBBLE['level'] * max(2, $level);
}

/** The horse a nobbler would go for: the favourite, if it belongs to a trainer. $run are the runners of the race. */
function track_favourite(array $run): ?array
{
    $f = null;
    foreach ($run as $x) {
        $f = $f === null || (int)$x['win'] < (int)$f['win'] || ((int)$x['win'] === (int)$f['win'] && (int)$x['p'] > (int)$f['p']) ? $x : $f;
    }
    return $f;
}

/** Put something in the favourite's feed. ['caught' => bool, 'jail', 'horse'] or why not. */
function track_nobble(int $userid, int $level, int $race): array|string
{
    global $db;
    $out = [];
    $said = 'Nothing happened.';
    $n = MCC_TRACK_NOBBLE;
    $db->attempt(function () use ($db, $userid, $level, $race, $n, &$out, &$said): bool {
        $me = $db->row('SELECT `location`, `jail`, `hospital`, `maxbrave` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $file = track_person($userid);
        $r = $db->row('SELECT * FROM `v4_track_races` WHERE `id` = ? FOR UPDATE', [$race]);
        $fav = $r === null ? null : track_favourite($db->all('SELECT * FROM `v4_track_runners` WHERE `race` = ?', [$race]));
        $said = match (true) {
            $fav === null || $r['state'] !== 'open' || (int)$r['off'] <= time() + 60 => 'They are being led out. Too late.',
            (int)$me['jail'] > 0 || (int)$me['hospital'] > 0 => 'Not until you are out.',
            $file['warned'] > time() => 'You are warned off. You would not get past the gate.',
            (int)$me['location'] !== (int)$r['city'] => 'You have to be at the course for that.',
            (int)$fav['owner'] > 0 => 'Somebody sleeps in that box. Its owner is not a trainer, and is not a fool.',
            $file['nobbled'] === date('Y-m-d') => 'Once a day is brave. Twice is a pattern.',
            $db->value("SELECT 1 FROM `v4_track_plots` WHERE `race` = ? AND `kind` = 'nobble' FOR UPDATE", [$race]) !== null => 'There is a guard on that box already. Somebody has been here before you.',
            !heist_money($userid, -track_nobble_price($level), 'something for a horse') => 'The chemist wants ' . money_formatter(track_nobble_price($level)) . ', in cash.',
            !bar_spend($userid, 'brave', max(2, (int)ceil((int)$me['maxbrave'] * $n['brave']))) => 'You do not have the nerve. It takes ' . max(2, (int)ceil((int)$me['maxbrave'] * $n['brave'])) . ' brave.',
            default => null,
        };
        if ($said !== null) {
            return false;
        }
        $caught = track_luck() * 100 < $n['spot'] + $file['file'] / 4;
        track_person_set($userid, ['nobbled' => date('Y-m-d')]);
        $jail = 0;
        if ($caught) {
            $jail = max(3, (int)bonus_apply(10 + intdiv($level, 3), $userid, 'jail_time'));
            track_file_add($userid, MCC_TRACK_FILE['caught']);
            $db->exec('UPDATE `users` SET `jail` = GREATEST(`jail`, ?), `jail_reason` = ? WHERE `userid` = ?', [$jail, 'Found in a stable at night', $userid]);
        } else {
            track_file_add($userid, MCC_TRACK_FILE['nobble']);
            $db->exec('UPDATE `v4_track_runners` SET `fix` = `fix` - ? WHERE `race` = ? AND `horse` = ?', [$n['points'] * 1000, $race, $fav['horse']]);
        }
        $db->insert('v4_track_plots', ['race' => $race, 'kind' => 'nobble', 'userid' => $userid, 'horse' => $fav['horse'], 'at' => time(), 'state' => $caught ? 'done' : 'on']);
        $out = ['caught' => $caught, 'jail' => $jail, 'horse' => (int)$fav['horse']];
        return true;
    });
    if ($out) {
        heat_add($userid, MCC_TRACK_NOBBLE['heat'], $out['caught'] ? 'were found in a racing stable at night' : 'were seen near the feed bins at the races');
    }
    return $out ?: (string)$said;
}

function track_ringer_price(int $level, int $purse): int
{
    return (int)round(MCC_TRACK_RINGER['level'] * max(2, $level) + MCC_TRACK_RINGER['purse'] * $purse);
}

/** Send a better horse out under the name of one of yours. ['horse'] or why not. */
function track_ringer(int $userid, int $level, int $race): array|string
{
    global $db;
    $out = [];
    $said = 'Nothing happened.';
    $db->attempt(function () use ($db, $userid, $level, $race, &$out, &$said): bool {
        $me = $db->row('SELECT `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $file = track_person($userid);
        $r = $db->row('SELECT * FROM `v4_track_races` WHERE `id` = ? FOR UPDATE', [$race]);
        $x = $db->row('SELECT * FROM `v4_track_runners` WHERE `race` = ? AND `owner` = ? FOR UPDATE', [$race, $userid]);
        $said = match (true) {
            $r === null || $x === null || $r['state'] !== 'open' || (int)$r['off'] <= time() + 60 => 'You have nothing in that race to swap.',
            (int)$me['jail'] > 0 || (int)$me['hospital'] > 0 => 'Not until you are out.',
            $r['kind'] === 'classic' => 'Not in the Classic. There are photographs.',
            (int)$file['ringer'] > time() - MCC_TRACK_RINGER['days'] * 86400 => 'The one who does the painting needs a few days between jobs.',
            !heist_money($userid, -track_ringer_price($level, (int)$r['purse']), 'a horse that looks like yours') => 'It costs ' . money_formatter(track_ringer_price($level, (int)$r['purse'])) . ', and nobody gives credit for this.',
            default => null,
        };
        if ($said !== null) {
            return false;
        }
        track_person_set($userid, ['ringer' => time()]);
        track_file_add($userid, MCC_TRACK_FILE['ringer']);
        $db->exec('UPDATE `v4_track_runners` SET `fix` = `fix` + ? WHERE `race` = ? AND `horse` = ?', [MCC_TRACK_RINGER['points'] * 1000, $race, $x['horse']]);
        $db->insert('v4_track_plots', ['race' => $race, 'kind' => 'ringer', 'userid' => $userid, 'horse' => $x['horse'], 'at' => time()]);
        $out = ['horse' => (int)$x['horse']];
        return true;
    });
    if ($out) {
        heat_add($userid, MCC_TRACK_RINGER['heat'], 'bought a horse and a tin of paint on the same day');
    }
    return $out ?: (string)$said;
}

/**
 * The stewards look at a race that has just been run. Inside the caller's transaction, which holds the race. Decides who is caught and
 * returns [horses disqualified, what they announce]; the punishment follows when the race is paid.
 */
function track_inquiry(array $r, array $run, array $home): array
{
    global $db;
    $out = [];
    $note = '';
    foreach ($db->all("SELECT * FROM `v4_track_plots` WHERE `race` = ? AND `state` = 'on' ORDER BY `kind`, `userid` FOR UPDATE", [$r['id']]) as $p) {
        $rule = $p['kind'] === 'ringer' ? MCC_TRACK_RINGER : MCC_TRACK_NOBBLE;
        // a file already opened for this very job does not count against it twice
        $file = max(0, track_person((int)$p['userid'])['file'] - MCC_TRACK_FILE[$p['kind']]);
        $caught = track_luck() * 100 < $rule['after'] + $file / 3;
        $db->exec('UPDATE `v4_track_plots` SET `state` = ? WHERE `race` = ? AND `kind` = ? AND `userid` = ?', [$caught ? 'caught' : 'clear', $r['id'], $p['kind'], $p['userid']]);
        if ($caught && $p['kind'] === 'ringer') {
            $out[] = (int)$p['horse'];
            $note = 'Stewards&#39; inquiry. The rain washed something off one of the runners. Disqualified, and placed last.';
        } elseif ($caught) {
            $note = $note ?: 'Stewards&#39; inquiry. They took a long look at the favourite&#39;s feed. The result stands. Somebody&#39;s bets do not.';
        }
    }
    return [$out, $note];
}

/** What follows for those who were caught, once each. */
function track_punish(): void
{
    global $db;
    foreach ($db->all("SELECT `p`.*, `r`.`purse`, `r`.`name` AS `race_name`, `u`.`level` FROM `v4_track_plots` AS `p` INNER JOIN `v4_track_races` AS `r` ON `r`.`id` = `p`.`race` AND `r`.`state` = 'paid' INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`state` = 'caught' AND `p`.`at` > ?", [time() - 14 * 86400]) as $p) {
        $id = (int)$p['userid'];
        $ringer = $p['kind'] === 'ringer';
        $fine = MCC_TRACK_FINE * max(2, (int)$p['level']) + ($ringer ? intdiv((int)$p['purse'] * MCC_TRACK_SPLIT[0], 100) : 0);
        $paid = 0;
        $mine = $db->attempt(function () use ($db, $p, $id, $ringer, $fine, &$paid): bool {
            $cash = (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]);
            if ($db->exec("UPDATE `v4_track_plots` SET `state` = 'done' WHERE `race` = ? AND `kind` = ? AND `userid` = ? AND `state` = 'caught'", [$p['race'], $p['kind'], $id]) !== 1) {
                return false;
            }
            $paid = min($cash, $fine);
            heist_money($id, -$paid, 'fined by the stewards');
            track_file_add($id, MCC_TRACK_FILE['caught']);
            track_person_set($id, ['warned' => time() + MCC_TRACK_WARNED]);
            if ($ringer) {
                $db->exec('UPDATE `v4_track_horses` SET `barred` = ? WHERE `id` = ?', [time() + MCC_TRACK_BARRED, $p['horse']]);
            }
            return true;
        });
        if ($mine) {
            heat_add($id, $ringer ? 14 : 12, $ringer ? 'ran a painted horse and were found out' : 'were named by the racing stewards');
            event_add($id, 'The stewards have been reading about the ' . $p['race_name'] . ', and about you. ' . ($paid > 0 ? 'Fined ' . money_formatter($paid) . '. ' : '') . 'Your slips on it are void, and nobody will take a bet or an entry from you until ' . date('l H:i', time() + MCC_TRACK_WARNED) . '.');
        }
    }
}
