<?php
declare(strict_types=1);

/**
 * LMCodes: a resident's day. Each turn is one thing done, through the function a player's page would call: a shift at
 * work, training, a train, a deal, a fight. Also what they remember of players, and the small jobs they hand out.
 *
 * Money: they are paid for shifts and spend it on stock and living; what is over resident_pocket() is gone. Jobs pay
 * players MCC_RESIDENT_JOB_PAY percent of an ordinary day (phone_day), one job a day: about $650 at level 5, $2,800 at
 * level 20, $8,400 at level 50, plus the shop price of what was fetched or of what went into making it. A race with one of them is for at most
 * resident_race_most(), one a day.
 */
const MCC_RESIDENT_FAIR_LEVEL = 5;         // they do not attack anybody below this level...
const MCC_RESIDENT_FAIR_DAYS = 5;          // ...or who joined less than this many days ago...
const MCC_RESIDENT_FAIR_SEEN = 900;        // ...or has not been about for this many seconds...
const MCC_RESIDENT_FAIR_ODDS = [0.6, 1.5]; // ...or where it is not near an even fight (see fight_read)...
const MCC_RESIDENT_MUG_LEVEL = 10;         // ...and below this one they take nothing from anybody they beat...
const MCC_RESIDENT_REST = 48 * 3600;       // ...or whom any resident has attacked in the last two days...
const MCC_RESIDENT_REST_REVENGE = 24 * 3600;     // ...one if it is somebody they hurt who comes for them
const MCC_RESIDENT_REVENGE = [86400, 4 * 86400]; // how long a grudge is nursed
const MCC_RESIDENT_LESSONS = 2;            // wins against residents that teach a player in full in a day; the rest are worth a tenth
const MCC_RESIDENT_JOB_PAY = 3;            // percent of an ordinary day
const MCC_RESIDENT_JOB_HOURS = 24;
const MCC_RESIDENT_LINES = 5400;           // seconds between one line about residents on the Wire and the next...
const MCC_RESIDENT_LINES_BUSY = [8, 10800];      // ...or this many, when players have made so many in a day
const MCC_RESIDENT_DUEL_HOURS = [1, 12, 86400];       // a player's race against anybody is left to players for the first so many hours, or for the second if another has been here in the last so many seconds
const MCC_RESIDENT_NEWS_KEEP = [30000, 30 * 86400];     // so many stories stay in the book, whatever they are, and news for this long: ten thousand residents have some six thousand a day, and up to two and a half times that on a quick host (MCC_RESIDENT_PACE)
const MCC_RESIDENT_NEWS_OLD = 6 * 3600;    // older than this is no news for the Wire

/**
 * One turn, as one piece of work: written to the disk once, and undone whole if anything in it goes wrong. It never waits
 * for a row somebody else holds (resident_quietly), so holding its own to the end cannot leave two requests waiting for
 * each other. A turn that failed is put off like any other, so it does not come straight back.
 */
function resident_turn(int $id): void
{
    global $db;
    try {
        $db->transaction(function () use ($id): void {
            $GLOBALS['mcc_resident_word'] = [];
            resident_live($id);
            resident_words_out();
        });
    } catch (Throwable $e) {
        $db->exec('UPDATE `v4_residents` SET `due` = ? WHERE `userid` = ?', [time() + resident_gap(), $id]);
        throw $e;
    }
}

/** Whether a player is in the middle of a fight with somebody. Whatever else happens to them would end it for nothing. */
function resident_held(int $id): bool
{
    global $db;
    return $db->value("SELECT 1 FROM `v4_fights` WHERE `defender` = ? AND `ended` = 0 AND `state` IN ('on', 'won') AND `acted` > ? LIMIT 1", [$id, time() - MCC_FIGHT_IDLE]) !== null;
}

function resident_live(int $id): void
{
    global $db;
    $now = time();
    $r = $db->row('SELECT * FROM `v4_residents` WHERE `userid` = ? AND `state` = 1', [$id]);
    $u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]);
    if ($r === null || $u === null) {
        return;
    }
    $awake = resident_awake((int)$r['starts'], $now);
    $db->exec('UPDATE `v4_residents` SET `due` = ? WHERE `userid` = ?', [$now + resident_gap(resident_at_war((int)$u['gang'])) * ($awake ? 1 : 2), $id]);
    if (resident_held($id)) {
        return;                                                      // walking off to the station now would cost the player the fight and the energy
    }
    resident_as($u, function () use ($db, $r, $u, $id, $now, $awake): void {
        if ((int)$u['new_events'] > 0) {
            resident_remember($r, $u);
        }
        $trip = $db->row('SELECT `arrives` FROM `v3_travel` WHERE `userid` = ?', [$id]);
        if ($trip !== null) {
            travel_arrive($id, $now);
            return;
        }
        if ((int)$u['hospital'] > 0 || (int)$u['jail'] > 0) {
            if ($awake && (int)$u['jail'] === 0 && (int)$u['hospital'] >= MCC_RESIDENT_WARD && random_int(1, MCC_RESIDENT_WARD_ODDS) === 1) {
                resident_ward($u, resident_settings()['marks']);
            }
            return;
        }
        if (!$awake) {
            $db->exec('UPDATE `v4_residents` SET `due` = ? WHERE `userid` = ?', [resident_up_at((int)$r['starts'], $now), $id]);
            resident_did($id, 'rest');
            return;
        }
        if (random_int(1, 12) === 1) {                               // about once a day
            $db->exec('DELETE FROM `v3_ledger` WHERE `userid` = ? AND `at` < ? LIMIT 400', [$id, $now - 3 * 86400]);
            $db->exec('DELETE FROM `v4_gym_weeks` WHERE `userid` = ? AND `week` < ?', [$id, gym_week($now) - MCC_GYM_DIARY]);         // the page shows no more
        }
        if ((int)$u['level'] < 100 && (int)$u['exp'] >= resident_exp_need((int)$u['level'])) {
            resident_level($u);
        }
        $marks = resident_settings()['marks'];
        if (resident_grudge($r, $u, $marks) || resident_war_turn($u) || resident_duels($id, $u)) {
            return;
        }
        foreach ($GLOBALS['mcc_resident_leads'] as $lead) {                       // what another module has put in their head
            if (($did = $lead($r, $u, $marks)) !== '') {
                resident_did($id, $did);
                return;
            }
        }
        $w = resident_words()['trades'][$r['trade']][2] ?? [];
        $does = ['work' => 1 + ($w['work'] ?? 0), 'train' => 2, 'market' => 2 + ($w['market'] ?? 0), 'auction' => $w['auction'] ?? 0, 'stocks' => $w['stocks'] ?? 0, 'street' => 1 + ($w['street'] ?? 0), 'travel' => $w['travel'] ?? 1];
        foreach ($GLOBALS['mcc_resident_does'] as $what => $more) {              // what other modules have added
            $does += [$what => max(0, (int)(is_array($more['odds']) ? $more['odds'][$r['trade']] ?? $more['odds'][''] ?? 0 : $more['odds']))];
        }
        for ($try = 0; $try < 2; $try++) {
            $n = random_int(1, array_sum($does));
            foreach ($does as $what => $odds) {
                if (($n -= $odds) <= 0) {
                    break;
                }
            }
            $did = match ($what) {
                'work' => resident_shift($u),
                'train' => resident_train($r, $u),
                'market' => resident_market($u, $marks),
                'auction' => resident_auction($u),
                'stocks' => resident_stocks($u),
                'street' => resident_street($r, $u, $marks),
                'travel' => resident_journey($r, $u),
                default => ($GLOBALS['mcc_resident_does'][$what]['do'])($r, $u, $marks),
            };
            if ($did) {
                resident_did($id, $what);
                return;
            }
            $does[$what] = 0;
        }
        resident_shift($u);
        resident_did($id, 'work');
    });
}

/** What they were last seen doing, and a step nearer to what they want, if that was it. */
function resident_did(int $id, string $what): void
{
    global $db;
    $db->exec('UPDATE `v4_residents` SET `doing` = ?, `did_at` = ? WHERE `userid` = ?', [$what, time(), $id]);
    $for = ['work' => 'job', 'train' => 'iron', 'travel' => 'world', 'auction' => 'lots', 'stocks' => 'fat'][$what] ?? '';
    if ($for !== '') {
        resident_got($id, $for);
    }
}

/** Count towards an ambition. When it is reached the city hears of it, and they find something else to want. */
function resident_got(int $id, string $ambition): void
{
    global $db;
    if ($db->exec('UPDATE `v4_residents` SET `got` = `got` + 1 WHERE `userid` = ? AND `ambition` = ?', [$id, $ambition]) !== 1 || $db->value('SELECT 1 FROM `v4_residents` WHERE `userid` = ? AND `got` >= `goal`', [$id]) === null) {
        return;
    }
    $all = resident_words()['ambitions'];
    $next = array_values(array_diff(array_keys($all), [$ambition]))[random_int(0, count($all) - 2)];
    $db->exec('UPDATE `v4_residents` SET `ambition` = ?, `goal` = ?, `got` = 0 WHERE `userid` = ?', [$next, random_int($all[$next][2], $all[$next][3]), $id]);
    $said = ['shop' => 'has their name over a shop at last', 'name' => 'is known for their fists, as they always wanted', 'world' => 'has been to the end of every line and come back', 'fat' => 'says the dividends will do, from now on', 'job' => 'got the foreman\'s job, and the chair',
        'iron' => 'lifted the anvil outside the smithy', 'lots' => 'was nodded at by the man with the hammer'];
    resident_news('want', $id, $said[$ambition], 0, 2);
}

/**
 * Write something residents have done in their story book (v4_resident_news). Nothing else: resident_news_out() chooses what the Wire hears of. Plain
 * text that follows the name of $id. $kind: see resident_news_kind(). $big: 1 for the book alone, 2 for news,
 * 3 for news that goes first. $b: whom they did it to. In a turn's transaction, so a turn that is undone leaves no story.
 */
function resident_news(string $kind, int $id, string $text, int $city = 0, int $big = 1, int $b = 0, int $gang = 0): void
{
    global $db;
    $n = $db->insert('v4_resident_news', ['at' => time(), 'kind' => $kind, 'a' => $id, 'b' => $b, 'gang' => $gang, 'city' => $city, 'big' => $big, 'text' => substr($text, 0, 200)]);
    life_heard($kind, $id, $text, $big, $b);                             // it may be a line of their life (engine/mods/ResidentLives.php)
    if ($n % 200 === 0) {
        $db->exec('DELETE FROM `v4_resident_news` WHERE `id` < ? AND (`big` < 2 OR `at` < ?) ORDER BY `id` LIMIT 1000', [$n - MCC_RESIDENT_NEWS_KEEP[0], time() - MCC_RESIDENT_NEWS_KEEP[1]]);
    }
}

/** The kind of news the Wire has a story of this kind as. */
function resident_news_kind(string $kind): string
{
    return ['fight' => 'fight', 'feud' => 'fight', 'gang' => 'gang', 'hot' => 'crime', 'jail' => 'crime', 'robbery' => 'crime', 'contract' => 'money', 'trade' => 'money', 'fell' => 'crime'][$kind] ?? 'event';
}

/** Put the best story of the last hours on the Wire, if residents have not had a line lately: the front page belongs to players. $m: the marks, which it keeps. Whether it posted one. */
function resident_news_out(array &$m): bool
{
    global $db;
    $now = time();
    $last = (int)($m['news'] ?? 0);
    if ($last >= $now - MCC_RESIDENT_LINES) {
        return false;
    }
    $n = $db->row('SELECT * FROM `v4_resident_news` WHERE `wired` = 0 AND `at` > ? AND `big` >= 2 AND NOT (`kind` = \'jail\' AND EXISTS (SELECT 1 FROM `v4_resident_news` AS `o` WHERE `o`.`kind` = \'jail\' AND `o`.`wired` = 1 AND `o`.`at` > ?))
        ORDER BY `kind` = ?, `big` DESC, `id` DESC LIMIT 1', [$now - MCC_RESIDENT_NEWS_OLD, $now - MCC_RESIDENT_CRIME_REST, (string)($m['news_kind'] ?? '')]);       // not the same kind twice running, if there is another
    if ($n === null) {
        return false;
    }
    [$busy, $gap] = MCC_RESIDENT_LINES_BUSY;
    if ($last >= $now - $gap && (int)$db->value('SELECT COUNT(*) FROM `v4_wire` AS `w` INNER JOIN `users` AS `u` ON `u`.`userid` = `w`.`userid` WHERE `w`.`at` > ? AND `u`.`user_level` <> 0' . cast_not_sql(), [$now - 86400]) >= $busy) {
        return false;
    }
    $db->transaction(function () use ($db, $n): void {
        if ($db->exec('UPDATE `v4_resident_news` SET `wired` = 1 WHERE `id` = ? AND `wired` = 0', [(int)$n['id']]) === 1) {
            wire_post(resident_news_kind((string)$n['kind']), (int)$n['a'], (string)$n['text'], (int)$n['city']);
        }
    });
    $m['news'] = $now;
    $m['news_kind'] = (string)$n['kind'];
    resident_marks_keep($m);
    return true;
}

function resident_exp_need(int $level): int
{
    return (int)(($level + 1) ** 3 * 2.2);
}

/** What a turn's work teaches: at four or so a day, a level a fortnight low down, and a month a level at the top. As many arrive as retire, so there is somebody at every level all the same. */
function resident_exp_turn(int $level): float
{
    return round(resident_exp_need($level) / ($level < 15 ? 60 : ($level < 40 ? 90 : 130)), 2);
}

/** Up a level, on the terms check_level() gives players. */
function resident_level(array $u): void
{
    global $db;
    $need = resident_exp_need((int)$u['level']);
    $up = $db->exec('UPDATE `users` SET `level` = `level` + 1, `exp` = `exp` - ?, `energy` = `energy` + 2, `brave` = `brave` + 2, `maxenergy` = `maxenergy` + 2, `maxbrave` = `maxbrave` + 2, `hp` = `hp` + 50, `maxhp` = `maxhp` + 50 WHERE `userid` = ? AND `level` = ? AND `exp` >= ?',
        [$need, (int)$u['userid'], (int)$u['level'], $need]);
    $now = (int)$u['level'] + 1;
    if ($up === 1 && $now % 10 === 0) {
        resident_news('rose', (int)$u['userid'], "is somebody to step aside for now: level {$now}", (int)$u['location'], $now % 50 === 0 ? 3 : 2);
    }
}

/** A shift: the pay, a little experience, and what living costs. */
function resident_shift(array $u): bool
{
    global $db;
    [$id, $level] = [(int)$u['userid'], (int)$u['level']];
    $db->transaction(function () use ($db, $id, $level): void {
        resident_earns($id, $level, (int)round(resident_pocket($level) / 6), 'wages');
    });
    return true;
}

/** What a turn's work brings in: the money, less what is over the top of their pocket, which is spent, and a little experience. In a transaction. */
function resident_earns(int $id, int $level, int $amount, string $kind): void
{
    global $db;
    ['money' => $has, 'location' => $city, 'gang' => $gang] = $db->row('SELECT `money`, `location`, `gang` FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]) ?? ['money' => 0, 'location' => 0, 'gang' => 0];
    $over = max(0, (int)$has - resident_pocket($level));
    $pay = $amount - $over;
    resident_pay($id, $pay, $pay > 0 ? $kind : 'living');
    $over > 0 && harrow_street((int)$city, $over);                       // of what is gone on living, somebody has a part (engine/mods/Harrow.php)
    $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [resident_exp_turn($level) / resident_quicker(resident_at_war((int)$gang)), $id]);         // a day teaches what a day does, however many turns there are in it
}

/** At the gym, until they are as strong as somebody of their level and grade gets (resident_grade); after that they only keep warm. */
function resident_train(array $r, array $u): bool
{
    global $db;
    $id = (int)$u['userid'];
    $s = $db->row('SELECT `strength`, `agility`, `guard` FROM `userstats` WHERE `userid` = ?', [$id]);
    $likes = resident_words()['tempers'][$r['temper']][2] ?? 'strength';
    $stat = random_int(1, 2) === 1 ? $likes : ['strength', 'agility', 'guard'][random_int(0, 2)];
    $times = min((int)$u['energy'] - fight_cost($u), 12);
    $most = resident_stat_most($id, (int)$u['level']);
    if ($s === null || $times < 1 || (float)$s[$stat] >= $most) {
        return false;
    }
    gym_resident($id, $stat);
    $gain = gym_train($id, $stat, $times);
    if ($gain !== null && (float)$s[$stat] + $gain > $most) {        // at a low level one good morning is more than all they should have
        $db->exec("UPDATE `userstats` SET `{$stat}` = ? WHERE `userid` = ?", [round($most, 4), $id]);
    }
    return $gain !== null;
}

/** Off somewhere by the monorail, home again more often than not. */
function resident_journey(array $r, array $u): bool
{
    global $db;
    [$at, $home] = [(int)$u['location'], (int)$r['home']];
    $to = $at !== $home && random_int(1, 3) > 1 ? $home : (int)$db->value('SELECT `cityid` FROM `cities` WHERE `cityminlevel` <= ? AND `cityid` <> ? ORDER BY RAND() LIMIT 1', [(int)$u['level'], $at], 0);
    if ($to !== $home && random_int(1, 30) <= nation_border_weighs($home, $to)) {
        return false;                                                // the border is shut to people from there, or there is a man with a tin (NationTies.php)
    }
    return $to > 0 && random_int(1, 2) === 1 && travel_start((int)$u['userid'], $to) === null;
}

/* ---- fights ---- */

/** Out looking for trouble: with their rival, somebody else's, or, now and then, a player who can take it. */
function resident_street(array $r, array $u, array $marks): bool
{
    global $db;
    $id = (int)$u['userid'];
    if ((int)$u['hp'] < (int)$u['maxhp'] * 0.6 || (int)$u['energy'] < (int)$u['maxenergy'] * MCC_FIGHT_ENERGY) {
        return false;
    }
    if (random_int(1, 100) <= (resident_words()['tempers'][$r['temper']][3] ?? 0)) {
        $level = (int)$u['level'];
        $them = (int)$db->value('SELECT `u`.`userid` FROM `users` AS `u` WHERE ' . MCC_RESIDENT_FAIR_SQL . ' AND `u`.`location` = ? AND `u`.`level` BETWEEN ? AND ?
            AND NOT EXISTS (SELECT 1 FROM `v4_resident_bonds` AS `b` WHERE `b`.`userid` = `u`.`userid` AND `b`.`hit` > ?) AND NOT EXISTS (SELECT 1 FROM `v4_resident_bonds` AS `f` WHERE `f`.`userid` = `u`.`userid` AND `f`.`resident` = ? AND `f`.`standing` > 0) ORDER BY RAND() LIMIT 1',
            [...resident_fair_bounds(), (int)$u['location'], (int)floor($level * 0.8), (int)ceil($level * 1.3), time() - MCC_RESIDENT_REST, $id], 0);
        if ($them > 0) {
            return resident_fight($id, $them, 'leave') !== '';
        }
    }
    // their rival, when they are in the same city; or else somebody of about their own level, and not the same one for everybody
    $fit = 'SELECT `u`.`userid`, `u`.`level` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1 WHERE `u`.`location` = ? AND `u`.`user_level` = 0 AND `u`.`userid` <> ? AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AND `u`.`hp` > `u`.`maxhp` / 2 AND (`u`.`gang` = 0 OR `u`.`gang` <> ?) AND ';
    $with = [(int)$u['location'], $id, (int)$u['gang']];
    $level = (int)$u['level'];
    $them = (int)$r['rival'] > 0 ? (int)$db->value($fit . '`u`.`userid` = ?', [...$with, (int)$r['rival']], 0) : 0;
    $them = $them ?: (int)(resident_nearest($level, 1, fn (int $a, int $b): array => $db->all($fit . '`u`.`level` BETWEEN ? AND ? ORDER BY ABS(CAST(`u`.`level` AS SIGNED) - ?) DIV 2, RAND() LIMIT 1', [...$with, $a, $b, $level]))[0]['userid'] ?? 0);
    return $them > 0 && resident_fight($id, $them, ['leave', 'leave', 'hospitalise'][random_int(0, 2)]) !== '';
}

/** Players a resident may attack at all. The values are resident_fair_bounds(). */
const MCC_RESIDENT_FAIR_SQL = '`u`.`user_level` <> 0 AND `u`.`laston` > ? AND `u`.`signedup` < ? AND `u`.`level` >= ? AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AND `u`.`fedjail` = 0 AND `u`.`hp` >= `u`.`maxhp` * 0.6';

function resident_fair_bounds(): array
{
    return [time() - MCC_RESIDENT_FAIR_SEEN, time() - MCC_RESIDENT_FAIR_DAYS * 86400, MCC_RESIDENT_FAIR_LEVEL];
}

/** Somebody they mean to have a word with, if the time has come and it can be done fairly. */
function resident_grudge(array $r, array $u, array $marks): bool
{
    global $db;
    $id = (int)$u['userid'];
    $b = $db->row('SELECT `userid`, `revenge`, `note` FROM `v4_resident_bonds` WHERE `resident` = ? AND `revenge` BETWEEN 1 AND ? ORDER BY `revenge` LIMIT 1', [$id, time()]);
    if ($b === null || (int)$u['energy'] < (int)$u['maxenergy'] * MCC_FIGHT_ENERGY || (int)$u['hp'] < (int)$u['maxhp'] * 0.6) {
        return false;
    }
    $them = (int)$b['userid'];
    if ((int)$b['revenge'] < time() - 7 * 86400) {                   // a week of looking is enough
        $db->exec('UPDATE `v4_resident_bonds` SET `revenge` = 0 WHERE `resident` = ? AND `userid` = ?', [$id, $them]);
        return false;
    }
    $p = $db->row('SELECT `u`.`location`, `u`.`level` FROM `users` AS `u` WHERE ' . MCC_RESIDENT_FAIR_SQL . ' AND `u`.`userid` = ? AND NOT EXISTS (SELECT 1 FROM `v4_resident_bonds` AS `b` WHERE `b`.`userid` = `u`.`userid` AND `b`.`hit` > ?)',
        [...resident_fair_bounds(), $them, time() - MCC_RESIDENT_REST_REVENGE]);
    if ($p === null) {
        return false;
    }
    if ((int)$p['location'] !== (int)$u['location']) {
        return travel_start($id, (int)$p['location']) === null;
    }
    if (resident_fight($id, $them, $b['note'] === 'mugged' && (int)$p['level'] >= MCC_RESIDENT_MUG_LEVEL ? 'mug' : 'leave') === '') {
        return false;
    }
    resident_did($id, 'street');
    return true;
}

/**
 * A whole fight at once: the attacker is a resident, and nobody is waiting to choose a move. The rules, the locks and
 * the endings are the ones every fight has (engine/mods/Fight.php, engine/Combat.php). A player's standing orders count, and
 * the fight is written down for them to see on stance.php, finished: nothing about it is ever left to decide. Returns 'won',
 * 'lost', 'drawn', or '' if it never began.
 */
function resident_fight(int $id, int $target, string $how): string
{
    global $db;
    return $db->transaction(function () use ($db, $id, $target, $how): string {
        $two = fight_fighters([$id, $target], true);
        [$me, $them] = [$two[$id] ?? null, $two[$target] ?? null];
        if ($me === null || $them === null || fight_refusal($me, $them) !== null) {
            return '';
        }
        if (resident_held($target)) {
            return '';                      // whoever is on them has paid for it
        }
        $player = (int)$them['user_level'] !== 0;
        if ($player) {
            $odds = ((int)$me['hp'] / fight_worth($them['kit'], $me['kit'])) / max(0.0001, (int)$them['hp'] / fight_worth($me['kit'], $them['kit']));
            if ($odds < MCC_RESIDENT_FAIR_ODDS[0] || $odds > MCC_RESIDENT_FAIR_ODDS[1] || $db->value("SELECT 1 FROM `v4_fights` WHERE `attacker` = ? AND `state` IN ('on', 'won') LIMIT 1", [$target]) !== null) {
                return '';                  // not a fair one, or they have their hands full
            }
        }
        if (!bar_spend($id, 'energy', fight_cost($me))) {
            return '';
        }
        [$me['kit'], $them['kit']] = ability_arm($id, $target, $me['kit'], $them['kit']);
        $man = $player ? minder_claim($target, $id, time(), false) : null;
        if ($man !== null) {
            $them['kit']['man'] = $man;
        }
        $them['kit'] += $player ? array_filter(['orders' => orders_of($target)]) : [];
        $f = ['id' => 0, 'attacker' => $id, 'defender' => $target, 'city' => (int)$me['location'], 'state' => 'on', 'turn' => 0, 'a_hp' => (int)$me['hp'], 'a_max' => $me['kit']['max'], 'a_edge' => 0, 'd_hp' => (int)$them['hp'], 'd_max' => $them['kit']['max'], 'd_edge' => 0,
            'tell' => '', 'slot' => '', 'pace' => fight_pace($me['kit'], $them['kit']), 'kit' => ['a' => $me['kit'], 'd' => $them['kit'], 'from' => [(int)$me['hp'], (int)$them['hp']], 'place' => arms_where([$me, $them])], 'log' => []];
        $f['tell'] = fight_policy($f);
        $f['slot'] = $slot = fight_best_slot($me['kit'], $them['kit']);
        while ($f['state'] === 'on' && $f['turn'] < 40) {
            $n = random_int(1, 100);
            $f = fight_round($f, $f['tell'] === 'heavy' && $n <= 45 ? 'guard' : ($n <= 60 ? 'strike' : ($n <= 80 ? 'heavy' : 'aim')), $slot);
        }
        $db->exec('UPDATE `users` SET `hp` = ? WHERE `userid` = ?', [$f['a_hp'], $id]);
        $db->exec('UPDATE `users` SET `hp` = ? WHERE `userid` = ?', [$f['d_hp'], $target]);
        $out = in_array($f['state'], ['on', 'away'], true) ? 'drawn' : $f['state'];
        if ($player) {
            $now = time();
            $f['id'] = $db->insert('v4_fights', ['id' => null, 'state' => ['won' => 'done', 'lost' => 'lost'][$out] ?? 'void', 'ending' => $out === 'won' ? $how : '', 'kit' => json_encode($f['kit']), 'log' => json_encode($f['log']), 'started' => $now, 'acted' => $now, 'ended' => $now] + $f);
        }
        if ($out === 'won') {
            minder_after($f);                // the other endings go through fight_close(), which sees to it
            $did = fight_win($GLOBALS['ir'], $target, $how, fight_log_html($f, (string)$me['username'], (string)$them['username']), $player ? orders_alert($f) : '');
            if ($did === null && $player) {
                $db->exec("UPDATE `v4_fights` SET `state` = 'void', `ending` = 'beaten' WHERE `id` = ?", [$f['id']]);
            }
            if ($did !== null && $did['stole'] > 0) {
                resident_book('mugged', -$did['stole']);
            }
        } elseif ($player && $out === 'drawn') {
            if ($f['state'] === 'away') {    // their guard got them out of it, and has told them so
                fight_slip($f, $me, $them);
            } else {
                fight_close($f, 'void');
                event_add($target, "<a href='viewuser.php?u={$id}'>" . e($me['username']) . '</a> attacked you, and gave up on it.' . orders_alert($f));
                $db->insert('attacklogs', ['attacker' => $id, 'attacked' => $target, 'result' => 'lost', 'time' => $now, 'stole' => 0, 'attacklog' => fight_log_html($f, (string)$me['username'], (string)$them['username'])]);
            }
        } else {
            fight_lose($f, $me, $them);
        }
        if ($out === 'won' || $out === 'lost') {
            [$w, $l] = $out === 'won' ? [$id, $target] : [$target, $id];
            $db->exec('UPDATE `v4_residents` SET `wins` = `wins` + (`userid` = ?), `losses` = `losses` + (`userid` = ?) WHERE `userid` IN (?, ?)', [$w, $l, $id, $target]);
            resident_got($w, 'name');
        }
        if ($player) {
            resident_book('attacks');
            resident_bond($id, $target, $out === 'won' ? 1 : -1, $out === 'won' ? 'gotback' : 'missed', ['hit' => time(), 'revenge' => 0]);
        } else {
            resident_book('fights');
            if ($out !== 'drawn') {
                $loser = (string)($out === 'won' ? $them : $me)['username'];
                resident_news('fight', $w, "got the better of {$loser}", (int)$me['location'], 1, $l);
                resident_ties_fought($w, $l, $loser, (int)$me['location']);
            }
        }
        return $out;
    });
}

/** Whether another win against this resident is worth less to a player: after a few in a day, or the same one again. For fight_win(). */
function resident_taught(int $player, int $loser): bool
{
    global $db;
    $r = $db->row("SELECT COUNT(*) AS `n`, COALESCE(SUM(`a`.`attacked` = ?), 0) AS `same` FROM `attacklogs` AS `a` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `a`.`attacked` WHERE `a`.`attacker` = ? AND `a`.`result` = 'won' AND `a`.`time` > ?", [$loser, $player, time() - 86400]);
    return (int)$r['n'] >= MCC_RESIDENT_LESSONS || (int)$r['same'] > 0;
}

/* ---- memory ---- */

/** Move what a resident thinks of a player, and what they remember it for. $more: other columns to set. */
function resident_bond(int $id, int $player, int $by, string $note, array $more = []): void
{
    global $db;
    $now = time();
    $db->run('INSERT INTO `v4_resident_bonds` (`resident`, `userid`, `standing`, `note`, `hit`, `revenge`, `at`) VALUES (?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE `standing` = GREATEST(-10, LEAST(10, `standing` + VALUES(`standing`))), `note` = VALUES(`note`), `at` = VALUES(`at`)' . (isset($more['hit']) ? ', `hit` = VALUES(`hit`)' : '') . (isset($more['revenge']) ? ', `revenge` = VALUES(`revenge`)' : ''),
        [$id, $player, $by, $note, $more['hit'] ?? 0, $more['revenge'] ?? 0, $now]);
}

/**
 * Read what has happened to them since their last turn, in the same lines a player reads on the events page, and take it
 * personally. So nothing else in the game has to tell a resident anything.
 */
function resident_remember(array $r, array $u): void
{
    global $db;
    $id = (int)$u['userid'];
    $rows = $db->all('SELECT `evID`, `evTEXT` FROM `events` WHERE `evUSER` = ? ORDER BY `evID` LIMIT 30', [$id]);
    $odds = resident_words()['tempers'][$r['temper']][4] ?? 0;
    foreach ($rows as $e) {
        $text = (string)$e['evTEXT'];
        if (!preg_match('/viewuser\.php\?u=(\d+)["\'][^>]*>([^<]*)</', $text, $m) || resident_named(html_entity_decode($m[2], ENT_QUOTES, 'ISO-8859-1'))) {
            continue;
        }
        $who = (int)$m[1];
        [$by, $note] = match (true) {
            str_contains($text, 'mugged you') => [-3, 'mugged'],
            str_contains($text, 'beat you up') => [-3, 'beat'],
            str_contains($text, 'left you lying') => [-2, 'beat'],
            str_contains($text, 'attacked you and lost') => [-1, 'held'],
            str_contains($text, 'bought your') || str_contains($text, 'from your stall') => [0, 'bought'],
            str_contains($text, 'caught trying') => [1, 'freed'],
            str_contains($text, 'signed for you') => [2, 'freed'],
            str_contains($text, 'bust') || str_contains($text, 'bail') => [3, 'freed'],
            str_contains($text, 'bought you') || str_contains($text, 'You received') => [1, 'gift'],
            default => [0, ''],
        };
        if ($note === '') {
            continue;
        }
        $hurt = in_array($note, ['mugged', 'beat'], true);
        $when = $hurt && random_int(1, 100) <= $odds ? time() + random_int(...MCC_RESIDENT_REVENGE) : 0;
        $was = $by > 0 ? (int)resident_bond_of($id, $who)['standing'] : 0;
        resident_bond($id, $who, $by, $note, $hurt ? ['revenge' => $when] : []);
        if ($when > 0 || resident_warms($was, $by)) {
            resident_word($id, $who, $when > 0 ? 'sore' : 'friend');
        }
        if ($hurt) {
            $db->exec('UPDATE `v4_resident_bonds` SET `beaten` = `beaten` + 1 WHERE `resident` = ? AND `userid` = ?', [$id, $who]);
            $db->exec('UPDATE `v4_residents` SET `losses` = `losses` + 1 WHERE `userid` = ?', [$id]);
        }
    }
    if ($rows) {
        $db->exec('DELETE FROM `events` WHERE `evUSER` = ? AND `evID` <= ?', [$id, (int)end($rows)['evID']]);
    }
    $db->exec('UPDATE `users` SET `new_events` = 0 WHERE `userid` = ?', [$id]);
}

/** What this resident is to this player: the bond's row, or a blank one. */
function resident_bond_of(int $id, int $player): array
{
    global $db;
    return $db->row('SELECT * FROM `v4_resident_bonds` WHERE `resident` = ? AND `userid` = ?', [$id, $player]) ?? ['resident' => $id, 'userid' => $player, 'standing' => 0, 'note' => '', 'beaten' => 0, 'revenge' => 0, 'hit' => 0, 'at' => 0];
}

/* ---- races ---- */

/** One in three has a car. Better ones for higher levels, never one of the best. */
function resident_car(int $id, int $level): void
{
    global $db;
    $class = 1;
    foreach (MCC_MOTORS_CLASS_LEVEL as $c => $from) {
        $class = $level >= $from ? $c : $class;
    }
    $class = max(1, $class - random_int(0, 1));
    $models = array_keys(array_filter(MCC_MOTORS_MODELS, fn (array $m): bool => $m[1] === $class));
    motors_garage($id);
    $db->insert('v4_motor_cars', ['userid' => $id, 'model' => $models[random_int(0, count($models) - 1)], 'paint' => array_rand(MCC_MOTORS_PAINTS), 'trim' => array_rand(MCC_MOTORS_TRIMS), 'cond' => random_int(60, 95), 'taken' => time()]);
}

/** The most they race a player for. */
function resident_race_most(int $level): int
{
    return 150 + 40 * $level;
}

/**
 * Answer a challenge to race: yes if the stake is small and that player has not raced a resident today, or else no. One put up for anybody is theirs to
 * take once other players have had their time with it (MCC_RESIDENT_DUEL_HOURS), and another resident's once players have had most of its day (ResidentRaces.php).
 */
function resident_duels(int $id, array $u): bool
{
    global $db;
    $now = time();
    $d = $db->row("SELECT `d`.*, `u`.`level`, `u`.`user_level` FROM `v4_motor_duels` AS `d` INNER JOIN `users` AS `u` ON `u`.`userid` = `d`.`from_user` WHERE `d`.`to_user` = ? AND `d`.`status` = 'open' ORDER BY `d`.`id` LIMIT 1", [$id]);
    $asked = $d !== null;
    [$alone, $others, $seen] = MCC_RESIDENT_DUEL_HOURS;
    $fits = fn (array $d): bool => (int)$d['stake'] <= (int)$u['money'] && ((int)$d['user_level'] === 0 ? (int)$d['stake'] <= resident_race_most((int)$u['level']) : resident_race_refusal((int)$d['from_user'], (int)$d['level'], (int)$d['stake']) === null);
    if (!$asked) {
        $up = $db->all("SELECT `d`.*, `u`.`level`, `u`.`user_level` FROM `v4_motor_duels` AS `d` INNER JOIN `users` AS `u` ON `u`.`userid` = `d`.`from_user` WHERE `d`.`to_user` = 0 AND `d`.`status` = 'open' AND `d`.`from_user` <> ? AND `d`.`expires` BETWEEN ? AND IF(`u`.`user_level` = 0, ?, IF(EXISTS (SELECT 1 FROM `users` AS `o` WHERE `o`.`laston` > ? AND `o`.`user_level` <> 0 AND `o`.`userid` <> `d`.`from_user`), ?, ?))
            AND `d`.`stake` <= 150 + 40 * `u`.`level` ORDER BY `u`.`user_level` = 0, `d`.`id` LIMIT 5", [$id, $now + 60, $now + (MCC_MOTORS_DUEL_HOURS - MCC_RESIDENT_WALL_HOURS) * 3600, $now - $seen, $now + (MCC_MOTORS_DUEL_HOURS - $others) * 3600, $now + (MCC_MOTORS_DUEL_HOURS - $alone) * 3600]);
        foreach ($up as $one) {
            if ($fits($one)) {
                $d = $one;
                break;
            }
        }
        if ($d === null) {
            return false;
        }
    }
    $car = null;
    if (!$asked || $fits($d)) {
        $car = resident_race_car($id);
        if ($car === null && $asked && ($own = $db->value("SELECT `id` FROM `v4_motor_duels` WHERE `from_user` = ? AND `status` = 'open' LIMIT 1", [$id])) !== null) {
            motors_decline($id, (int)$own);                  // somebody who asks them by name comes before anybody
            $car = resident_race_car($id);
        }
    }
    if ($car !== null && is_array($did = motors_accept($id, (int)$d['id'], $car, array_rand(MCC_MOTORS_PLANS)))) {
        $player = (int)$d['user_level'] !== 0;               // what two residents win from each other is nobody's income
        resident_book('races', $player && $did['winner'] === (int)$d['from_user'] ? (int)$d['stake'] : 0);
        if ($player) {
            resident_bond($id, (int)$d['from_user'], 1, 'raced');
        }
    } elseif (!$asked) {
        return false;                                        // it was not put to them in particular
    } else {
        motors_decline($id, (int)$d['id']);
    }
    resident_did($id, 'race');
    return true;
}

/* ---- a small job for a player ---- */

/** What this resident would ask of this player today, or null. The same answer all day, so asking again changes nothing. */
function resident_offer(array $r, array $u, array $me): ?array
{
    global $db;
    [$id, $level, $player] = [(int)$r['userid'], (int)$me['level'], (int)$me['userid']];
    $n = hexdec(substr(hash('sha256', date('Y-m-d') . "/{$id}/" . (int)$me['userid']), 0, 7));
    if ((int)$r['state'] !== 1 || (int)($r['standing'] ?? resident_bond_of($id, $player)['standing']) < -2) {
        return null;
    }
    $pay = (int)round(phone_day($level) * MCC_RESIDENT_JOB_PAY / 100 / 5) * 5;
    $kind = MCC_RESIDENT_WORK_KINDS[$n % count(MCC_RESIDENT_WORK_KINDS)];
    $n = intdiv($n, count(MCC_RESIDENT_WORK_KINDS));             // the rest of the number says which of its kind
    $lines = resident_words()['jobs'];
    $offer = fn (string $kind, int $ref, int $qty, int $pay, string $what): array => ['kind' => $kind, 'ref' => $ref, 'qty' => $qty, 'pay' => $pay, 'what' => $what, 'said' => $lines[$kind][$n % count($lines[$kind])], 'is' => "{$kind}-{$ref}-{$qty}"];
    if ($kind === 'settle') {
        $them = array_key_exists('rival_name', $r) ? ($r['rival_name'] === null ? null : ['userid' => $r['rival'], 'username' => $r['rival_name'], 'level' => $r['rival_level']])
            : $db->row('SELECT `r`.`userid`, `u`.`username`, `u`.`level` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` = ? AND `r`.`state` = 1', [(int)$r['rival']]);
        if ($them !== null && (int)$them['level'] <= $level * 1.15 + 1) {
            return $offer('settle', (int)$them['userid'], 1, $pay, resident_plain((string)$them['username']));
        }
    }
    if ($kind === 'carry') {
        $to = array_values(array_filter(resident_work_cities($level), fn (array $c): bool => !in_array((int)$c['cityid'], [(int)$u['location'], (int)($me['location'] ?? 0)], true)));      // not where either of them is standing
        if ($to) {
            $c = $to[$n % count($to)];
            return $offer('carry', (int)$c['cityid'], 1, $pay + ($level > 2 ? MCC_TRAVEL_FARE : 0), text_from_html($c['cityname']));
        }
    }
    if ($kind === 'make' && ($makes = resident_work_makes($level))) {
        $g = $makes[$n % count($makes)];
        return $offer('make', (int)$g['item'], 1, $pay + (int)$g['making'], (string)$g['itmname']);
    }
    if (($kind === 'race' || $kind === 'house') && resident_work_can($player, $level)[$kind]) {
        return $offer($kind, 0, 1, $pay, '');
    }
    $goods = resident_work_goods($level);
    if (!$goods) {
        return null;
    }
    $g = $goods[$n % count($goods)];
    $qty = 1 + $n % 3;
    return $offer('fetch', (int)$g['item'], $qty, $pay + $qty * (int)$g['cost'], $qty === 1 ? "one {$g['itmname']}" : "{$qty} x {$g['itmname']}");
}

/** Say yes. One job a day, whoever it is from: the table's key sees to that however many times it is sent. Null when taken, or why not. $is is the offer the player was looking at ('is' of resident_offer), so that nobody says yes to another one. */
function resident_job_take(array $me, int $id, string $is = ''): ?string
{
    global $db;
    $r = $db->row('SELECT `r`.*, `u`.`location` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` = ? AND `r`.`state` = 1', [$id]);
    $o = $r === null ? null : resident_offer($r, $r, $me);
    if ($o === null) {
        return 'They have nothing for you.';
    }
    if ($is !== '' && $is !== $o['is']) {
        return 'They want something else by now. Look again before you say yes.';
    }
    $player = (int)$me['userid'];
    return $db->transaction(function () use ($db, $player, $id, $o): ?string {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$player]);
        $db->exec("UPDATE `v4_resident_jobs` SET `state` = 'late' WHERE `userid` = ? AND `state` = 'open' AND `ends` < ?", [$player, time()]);
        if (resident_job($player) !== null) {
            return 'You have a job on already. Finish that one, or let it go.';
        }
        if ($db->exec("INSERT IGNORE INTO `v4_resident_jobs` (`userid`, `day`, `resident`, `kind`, `ref`, `qty`, `pay`, `state`, `taken`, `ends`) VALUES (?, ?, ?, ?, ?, ?, ?, 'open', ?, ?)",
                [$player, date('Y-m-d'), $id, $o['kind'], $o['ref'], $o['qty'], $o['pay'], time(), time() + MCC_RESIDENT_JOB_HOURS * 3600]) !== 1) {
            return 'You have had your job for today. Word gets round. Come back tomorrow.';
        }
        return null;
    });
}

/** The job this player has on, with who it is for and what it is about, or null. */
function resident_job(int $player): ?array
{
    global $db;
    return $db->row("SELECT `j`.*, `u`.`username`, `i`.`itmname`, `c`.`cityname`, `t`.`username` AS `target`, (SELECT COALESCE(SUM(`v`.`inv_qty`), 0) FROM `inventory` AS `v` WHERE `j`.`kind` IN ('fetch', 'make') AND `v`.`inv_userid` = `j`.`userid` AND `v`.`inv_itemid` = `j`.`ref`) AS `has`
        FROM `v4_resident_jobs` AS `j` INNER JOIN `users` AS `u` ON `u`.`userid` = `j`.`resident` LEFT JOIN `items` AS `i` ON `j`.`kind` IN ('fetch', 'make') AND `i`.`itmid` = `j`.`ref` LEFT JOIN `cities` AS `c` ON `j`.`kind` = 'carry' AND `c`.`cityid` = `j`.`ref`
        LEFT JOIN `users` AS `t` ON `j`.`kind` = 'settle' AND `t`.`userid` = `j`.`ref` WHERE `j`.`userid` = ? AND `j`.`state` = 'open' AND `j`.`ends` >= ? ORDER BY `j`.`day` DESC LIMIT 1", [$player, time()]);
}

/** Whether what was asked has been done: '' if so, or what is missing. */
function resident_job_missing(array $j): string
{
    global $db;
    $player = (int)$j['userid'];
    return match ($j['kind']) {
        'fetch', 'make' => (int)$j['has'] >= (int)$j['qty'] ? '' : 'You do not have it yet.',
        'race' => resident_work_done($j) ? '' : 'Nobody has seen you on a start line since.',
        'house' => resident_work_done($j) ? '' : 'No house has been done since. A night that ended with the law, or with nothing in the bag, was not one.',
        'carry' => (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = ?', [$player], 0) === (int)$j['ref'] && travel_of($player) === null && !island_there($player) ? '' : 'You have to be there.',
        default => $db->value("SELECT 1 FROM `attacklogs` WHERE `attacker` = ? AND `attacked` = ? AND `result` = 'won' AND `time` >= ? LIMIT 1", [$player, (int)$j['ref'], (int)$j['taken']]) !== null ? '' : 'They are still on their feet.',
    };
}

/** Hand it in. The job is claimed by one statement, so it is paid once. Returns what was paid, or why not. */
function resident_job_done(int $player): int|string
{
    global $db;
    $why = 'You have no job on.';
    $paid = 0;
    $db->attempt(function () use ($db, $player, &$why, &$paid): bool {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$player]);
        $j = resident_job($player);
        if ($j === null) {
            return false;
        }
        $why = resident_job_missing($j);
        if ($why !== '') {
            return false;
        }
        $why = 'You have been paid for that.';
        if ($db->exec("UPDATE `v4_resident_jobs` SET `state` = 'done' WHERE `userid` = ? AND `day` = ? AND `state` = 'open'", [$player, $j['day']]) !== 1) {
            return false;
        }
        if (in_array($j['kind'], ['fetch', 'make'], true) && !item_take($player, (int)$j['ref'], (int)$j['qty'])) {
            $why = 'You do not have it yet.';
            return false;
        }
        $paid = (int)$j['pay'];
        wallet_give($player, 'money', $paid);
        resident_book('jobs', $paid);
        $was = (int)resident_bond_of((int)$j['resident'], $player)['standing'];
        resident_bond((int)$j['resident'], $player, 2, 'job', ['revenge' => 0]);
        if (resident_warms($was, 2)) {
            resident_word_out((int)$j['resident'], $player, 'friend');
        }
        return true;
    });
    return $paid > 0 && $why === 'You have been paid for that.' ? $paid : $why;
}

/** Let a job go. They think a little less of you for it. */
function resident_job_drop(int $player): bool
{
    global $db;
    return $db->attempt(function () use ($db, $player): bool {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$player]);
        $j = resident_job($player);
        if ($j === null || $db->exec("UPDATE `v4_resident_jobs` SET `state` = 'late' WHERE `userid` = ? AND `day` = ? AND `state` = 'open'", [$player, $j['day']]) !== 1) {
            return false;
        }
        resident_bond((int)$j['resident'], $player, -1, 'late');
        return true;
    });
}
