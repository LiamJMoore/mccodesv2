<?php
declare(strict_types=1);

/**
 * Catching up, and ladders a newcomer can win.
 *
 * Catching up. The middle active player (as many above as below) is worked out every few hours. A player well short of that
 * level gets more EXP, and a player well short of those stats gets more from the gym: up to 25% and 15%, less with every step,
 * nothing at all from four fifths of the way. The two are measured apart, so sitting on a low level does not buy cheap stats.
 * Nothing is taken from anybody: the veterans' numbers stand, there is only less road between them and the next player.
 * It goes through bonus_provide(), so the game's own caps on bonuses hold.
 *
 * Ladders. Three of them: the week's work, which starts at nothing every Monday; the week's work among players of about your
 * level; and everybody who came to town in the same month as you. Places are honour only. Prize money would make them
 * worth cheating at. The points of a week are swept away after MCC_LADDER_KEEP weeks; who won it is kept for good
 * (v4_ladder_wins), with a line in the city's book.
 */
const MCC_CATCH_EXP = 25;                  // percent more EXP, at the most
const MCC_CATCH_GYM = 15;                  // percent more from the gym, at the most
const MCC_CATCH_FULL = 0.3;                // up to this share of the middle, the whole boost...
const MCC_CATCH_NONE = 0.8;                // ...and from this share on, none
const MCC_CATCH_FROM = 5;                  // no boost while the middle level is under this: a young game has nobody to catch
const MCC_CATCH_PLAYERS = 3;               // nor with fewer active players than this
const MCC_CATCH_ACTIVE = 14 * 86400;
const MCC_CATCH_AGAIN = 6 * 3600;          // how often the middle is worked out
/** Ladder points for one of each thing (counters from engine/Progress.php). */
const MCC_LADDER_POINTS = ['crimes' => 5, 'gym' => 1, 'fights_won' => 25, 'missions' => 40, 'daily' => 20, 'bounties' => 30, 'crafted' => 5, 'heists' => 60, 'courses' => 40, 'story' => 40, 'races_won' => 25,
    'barrels' => 15, 'errands' => 10, 'relics' => 15, 'cases' => 40, 'cars_stolen' => 10,
    'prowls' => 40, 'hunts' => 40, 'nights' => 45, 'roads' => 35, 'sprung' => 90, 'sittings' => 10, 'cons' => 60, 'lessons' => 10, 'insides' => 15, 'inside_jobs' => 90];
const MCC_LADDER_SHUT = 120;               // seconds into Monday before last week is closed, for what was under way at midnight
/** The levels each band starts at. A player stays all week in the band they started it in. */
const MCC_LADDER_BANDS = [1, 5, 10, 20, 35, 60];
const MCC_LADDER_KEEP = 8;                 // weeks kept

// ---- catching up

/** The middle active player: ['level' => , 'stats' => , 'n' => active players, 'at' => when this was worked out]. */
function catchup_middle(bool $fresh = false): array
{
    global $db, $set;
    static $kept = null;
    if ($kept === null || $fresh) {
        $stored = $fresh || !isset($set['engine_middle']) ? (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_middle'", [], '') : (string)$set['engine_middle'];
        [$level, $stats, $n, $at] = array_map('intval', explode(':', $stored)) + [0, 0, 0, 0];
        $kept = ['level' => $level, 'stats' => $stats, 'n' => $n, 'at' => $at];
    }
    return $kept;
}

/** Work the middle out again. Four short queries, by one request every few hours. */
function catchup_measure(?int $now = null): array
{
    global $db;
    $now ??= time();
    $who = '`u`.`user_level` = 1 AND `u`.`laston` > ?' . cast_not_sql();
    $n = (int)$db->value("SELECT COUNT(*) FROM `users` AS `u` WHERE {$who}", [$now - MCC_CATCH_ACTIVE]);
    $mid = max(0, intdiv($n - 1, 2));
    $level = (int)$db->value("SELECT `u`.`level` FROM `users` AS `u` WHERE {$who} ORDER BY `u`.`level` LIMIT 1 OFFSET {$mid}", [$now - MCC_CATCH_ACTIVE], 0);
    $stats = (int)$db->value("SELECT `s`.`strength` + `s`.`agility` + `s`.`guard` + `s`.`labour` + `s`.`IQ` AS `sum` FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid`
                              WHERE {$who} ORDER BY `sum` LIMIT 1 OFFSET {$mid}", [$now - MCC_CATCH_ACTIVE], 0);
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_middle'", ["{$level}:{$stats}:{$n}:{$now}"]);
    return catchup_middle(true);
}

/** The boost for somebody who has $mine of the $middle, in percent, up to $most. */
function catchup_percent(float $mine, float $middle, int $most): int
{
    if ($middle <= 0) {
        return 0;
    }
    return (int)round($most * max(0.0, min(1.0, (MCC_CATCH_NONE - $mine / $middle) / (MCC_CATCH_NONE - MCC_CATCH_FULL))));
}

/** ['exp' => percent, 'gym' => percent, 'middle' => as catchup_middle()] for somebody with this level and these stats. */
function catchup_for(int $level, float $stats): array
{
    $m = catchup_middle();
    $on = $m['n'] >= MCC_CATCH_PLAYERS && $m['level'] >= MCC_CATCH_FROM;
    return ['exp' => $on ? catchup_percent($level, $m['level'], MCC_CATCH_EXP) : 0, 'gym' => $on ? catchup_percent($stats, $m['stats'], MCC_CATCH_GYM) : 0, 'middle' => $m];
}

/** What bonus_provide() asks. No query for the player whose page this is; one for anybody else. */
function catchup_bonus(int $userid, string $kind): int
{
    global $db, $ir;
    static $known = [];
    if ($kind !== 'exp_gain' && $kind !== 'gym_gain') {
        return 0;
    }
    $m = catchup_middle();
    if ($m['n'] < MCC_CATCH_PLAYERS || $m['level'] < MCC_CATCH_FROM) {
        return 0;
    }
    if (isset($ir['userid'], $ir['strength'], $ir['IQ']) && (int)$ir['userid'] === $userid) {
        $r = $ir;                          // never kept: the row moves on as the player does
    } else {
        $r = $known[$userid] ??= $db->row('SELECT `u`.`level`, `s`.`strength`, `s`.`agility`, `s`.`guard`, `s`.`labour`, `s`.`IQ` FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?', [$userid]) ?? [];
    }
    return $r ? catchup_for((int)$r['level'], (float)$r['strength'] + (float)$r['agility'] + (float)$r['guard'] + (float)$r['labour'] + (float)$r['IQ'])[$kind === 'exp_gain' ? 'exp' : 'gym'] : 0;
}

// ---- the ladders

/** Which band a level is in: its number in MCC_LADDER_BANDS. */
function ladder_band(int $level): int
{
    $band = 0;
    foreach (MCC_LADDER_BANDS as $i => $from) {
        $band = $level >= $from ? $i : $band;
    }
    return $band;
}

/** "Levels 5 to 9". */
function ladder_band_name(int $band): string
{
    $from = MCC_LADDER_BANDS[$band] ?? 1;
    return isset(MCC_LADDER_BANDS[$band + 1]) ? "Levels {$from} to " . (MCC_LADDER_BANDS[$band + 1] - 1) : "Level {$from} and up";
}

/** A counter moved: the week's ladder. */
function ladder_progress(int $userid, string $stat, int $added, int $total, ?int $counts = null): void
{
    global $db, $ir;
    $added = $counts ?? $added;
    if (!isset(MCC_LADDER_POINTS[$stat]) || $added <= 0) {
        return;
    }
    $level = isset($ir['userid'], $ir['level']) && (int)$ir['userid'] === $userid ? (int)$ir['level'] : (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$userid], 1);
    $db->run('INSERT INTO `v4_week_ladder` (`week`, `userid`, `band`, `points`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `points` = `points` + VALUES(`points`)',
        [turf_week(), $userid, ladder_band($level), MCC_LADDER_POINTS[$stat] * $added]);
}

/** The top of a week, whole or for one band: rows with userid, username, level, gangPREF and points. */
function ladder_week(int $limit = 10, ?int $band = null, ?string $week = null): array
{
    global $db;
    return $db->all('SELECT `l`.`userid`, `l`.`band`, `l`.`points`, `u`.`username`, `u`.`level`, `g`.`gangPREF` FROM `v4_week_ladder` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0
                     WHERE `l`.`week` = ? AND `l`.`points` > 0 AND `u`.`user_level` = 1' . cast_not_sql() . ($band !== null ? ' AND `l`.`band` = ?' : '') . ' ORDER BY `l`.`points` DESC, `l`.`userid` LIMIT ' . max(1, min($limit, 50)),
        $band !== null ? [$week ?? turf_week(), $band] : [$week ?? turf_week()]);
}

/** Where a player stands this week: ['points', 'band', 'place', 'of', 'band_place', 'band_of']. A place is 0 with no points yet. Two queries. */
function ladder_place(int $userid, int $level): array
{
    global $db;
    $week = turf_week();
    $mine = $db->row('SELECT `points`, `band` FROM `v4_week_ladder` WHERE `week` = ? AND `userid` = ?', [$week, $userid]);
    $points = (int)($mine['points'] ?? 0);
    $band = (int)($mine['band'] ?? ladder_band($level));
    $r = $db->row('SELECT COUNT(*) AS `of`, COALESCE(SUM(`l`.`points` > ? OR (`l`.`points` = ? AND `l`.`userid` < ?)), 0) AS `over`, COALESCE(SUM(`l`.`band` = ?), 0) AS `band_of`,
                          COALESCE(SUM(`l`.`band` = ? AND (`l`.`points` > ? OR (`l`.`points` = ? AND `l`.`userid` < ?))), 0) AS `band_over`
                   FROM `v4_week_ladder` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` WHERE `l`.`week` = ? AND `l`.`points` > 0 AND `u`.`user_level` = 1' . cast_not_sql(), [$points, $points, $userid, $band, $band, $points, $points, $userid, $week]);
    return ['points' => $points, 'band' => $band, 'place' => $points > 0 ? (int)$r['over'] + 1 : 0, 'of' => (int)$r['of'], 'band_place' => $points > 0 ? (int)$r['band_over'] + 1 : 0, 'band_of' => (int)$r['band_of']];
}

/** Everybody who came to town in the same calendar month as somebody who joined at $joined, the furthest on first. */
function ladder_class(int $joined, int $limit = 10): array
{
    global $db;
    [$from, $to] = ladder_month($joined);
    return $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `g`.`gangPREF` FROM `users` AS `u` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0
                     WHERE `u`.`signedup` >= ? AND `u`.`signedup` < ? AND `u`.`user_level` = 1' . cast_not_sql() . ' ORDER BY `u`.`level` DESC, `u`.`exp` DESC, `u`.`userid` LIMIT ' . max(1, min($limit, 50)), [$from, $to]);
}

/** ['place', 'of'] among those who joined in the same month. */
function ladder_class_place(array $ir): array
{
    global $db;
    [$from, $to] = ladder_month((int)$ir['signedup']);
    $r = $db->row('SELECT COUNT(*) AS `of`, COALESCE(SUM(`level` > ? OR (`level` = ? AND `exp` > ?) OR (`level` = ? AND `exp` = ? AND `userid` < ?)), 0) AS `over` FROM `users` WHERE `signedup` >= ? AND `signedup` < ? AND `user_level` = 1' . cast_not_sql('`userid`'),
        [(int)$ir['level'], (int)$ir['level'], (float)$ir['exp'], (int)$ir['level'], (float)$ir['exp'], (int)$ir['userid'], $from, $to]);
    return ['place' => (int)$r['over'] + 1, 'of' => (int)$r['of']];
}

/** The first second of the month a moment falls in, and of the month after. */
function ladder_month(int $at): array
{
    $from = (int)strtotime(date('Y-m-01', $at));
    return [$from, (int)strtotime('+1 month', $from)];
}

/** Last week's best in each band, for the page and the paper: [band => row]. One query. */
function ladder_winners(?string $week = null): array
{
    global $db;
    $week ??= turf_week(time() - 7 * 86400);
    $out = [];
    foreach ($db->all('SELECT `l`.`userid`, `l`.`band`, `l`.`points`, `u`.`username`, `u`.`level` FROM `v4_week_ladder` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid`
                       INNER JOIN (SELECT `x`.`band`, MAX(`x`.`points`) AS `best` FROM `v4_week_ladder` AS `x` INNER JOIN `users` AS `y` ON `y`.`userid` = `x`.`userid` WHERE `x`.`week` = ? AND `y`.`user_level` = 1' . cast_not_sql('`y`.`userid`') . ' GROUP BY `x`.`band`) AS `b` ON `b`.`band` = `l`.`band` AND `b`.`best` = `l`.`points`
                       WHERE `l`.`week` = ? AND `u`.`user_level` = 1' . cast_not_sql() . ' ORDER BY `l`.`band`, `l`.`userid`', [$week, $week]) as $r) {
        $out[(int)$r['band']] ??= $r;
    }
    return $out;
}

/** The first second of a week written like 2026-W52, and of the one after it. */
function ladder_week_ends(string $week): array
{
    $from = (int)strtotime($week);
    return [$from, (int)strtotime('+7 days', $from)];
}

/**
 * Write down who won the weeks that are over, once and for good. Whoever asks first does it; the table takes each band of a week
 * once, so any number may ask together, and a week that was missed is found the next time. The winners of the week just gone are told.
 * Returns the weeks written now. One short query when there is nothing to do.
 */
function ladder_keep(?int $now = null): array
{
    global $db;
    $now ??= time();
    $weeks = array_column($db->all('SELECT DISTINCT `l`.`week` FROM `v4_week_ladder` AS `l` LEFT JOIN `v4_ladder_wins` AS `w` ON `w`.`week` = `l`.`week` WHERE `l`.`week` < ? AND `w`.`week` IS NULL ORDER BY `l`.`week`', [turf_week($now - MCC_LADDER_SHUT)]), 'week');
    $done = [];
    foreach ($weeks as $week) {
        $best = ladder_winners($week);
        if ($best === []) {
            continue;
        }
        $order = $best;
        uasort($order, fn (array $a, array $b): int => [(int)$b['points'], (int)$a['userid']] <=> [(int)$a['points'], (int)$b['userid']]);
        $top = array_key_first($order);
        $rows = [];
        foreach ($best as $band => $r) {
            array_push($rows, $week, $band, (int)$r['userid'], (int)$r['points'], $band === $top ? 1 : 0, $now);
        }
        // all of a week in one statement: it is there whole, or not at all
        if ($db->exec('INSERT IGNORE INTO `v4_ladder_wins` (`week`, `band`, `userid`, `points`, `top`, `kept`) VALUES ' . implode(', ', array_fill(0, count($best), '(?, ?, ?, ?, ?, ?)')), $rows) !== count($best)) {
            continue;
        }
        $done[] = $week;
        foreach (ladder_week_ends($week)[1] > $now - 7 * 86400 ? $best : [] as $band => $r) {
            event_add((int)$r['userid'], 'You won the week' . ($band === $top ? ', over the whole town,' : '') . ' among ' . lcfirst(ladder_band_name($band)) . ', with ' . number_format((int)$r['points']) . " points. Your name is <a href='ladders.php#roll'>on the roll</a>, and it stays there.");
        }
    }
    return $done;
}

/** Weeks and who won them, the newest first: [week => [band => ['userid', 'username' (null if they have gone), 'points', 'top']]]. */
function ladder_roll(int $weeks = 8, int $skip = 0): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `w`.*, `u`.`username` FROM (SELECT DISTINCT `week` FROM `v4_ladder_wins` ORDER BY `week` DESC LIMIT ' . max(0, $skip) . ', ' . max(1, min(60, $weeks)) . ') AS `k`
                       INNER JOIN `v4_ladder_wins` AS `w` ON `w`.`week` = `k`.`week` LEFT JOIN `users` AS `u` ON `u`.`userid` = `w`.`userid` ORDER BY `w`.`week` DESC, `w`.`band`') as $r) {
        $out[$r['week']][(int)$r['band']] = $r;
    }
    return $out;
}

/** Who has won the most weeks: userid, username, weeks, tops. */
function ladder_most(int $limit = 5): array
{
    global $db;
    return $db->all('SELECT `w`.`userid`, `u`.`username`, COUNT(*) AS `weeks`, SUM(`w`.`top`) AS `tops` FROM `v4_ladder_wins` AS `w` INNER JOIN `users` AS `u` ON `u`.`userid` = `w`.`userid`
                     GROUP BY `w`.`userid`, `u`.`username` ORDER BY `weeks` DESC, `tops` DESC, MAX(`w`.`week`), `w`.`userid` LIMIT ' . max(1, min(50, $limit)));
}

/**
 * Runs as each page draws its skyline; almost always two comparisons. A new week: last week's best are news, and old weeks are
 * cleared away. Every few hours: the middle player is found again. One request does either,
 * and the finding happens after its page is done.
 */
function ladder_week_tick(array $ir): string
{
    global $db, $set;
    $week = turf_week(time() - MCC_LADDER_SHUT);
    $was = (string)($set['engine_week_ladder'] ?? $week);
    if ($was !== $week && $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_week_ladder' AND `conf_value` = ?", [$week, $was]) === 1) {
        foreach ($was === '' ? [] : ladder_winners($was) as $band => $r) {
            wire_post('level', (int)$r['userid'], 'had the best week in town among ' . lcfirst(ladder_band_name($band)));
        }
        ladder_keep();                                          // before anything is swept away
        $db->exec('DELETE FROM `v4_week_ladder` WHERE `week` < ?', [turf_week(time() - MCC_LADDER_KEEP * 7 * 86400)]);
    }
    $stored = (string)($set['engine_middle'] ?? '-');
    if ($stored !== '-' && (int)(explode(':', $stored)[3] ?? 0) < time() - MCC_CATCH_AGAIN
        && $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_middle' AND `conf_value` = ?", [implode(':', array_slice(explode(':', $stored) + [0, 0, 0], 0, 3)) . ':' . time(), $stored]) === 1) {
        register_shutdown_function('catchup_measure');         // when the page has been sent: nobody waits for it
    }
    return '';
}

/** One line for another page to show (the gym, crimes, home): what the boost is just now, or ''. No query. */
function catchup_line(array $ir): string
{
    $c = catchup_for((int)$ir['level'], (float)$ir['strength'] + (float)$ir['agility'] + (float)$ir['guard'] + (float)$ir['labour'] + (float)$ir['IQ']);
    $what = array_filter([$c['exp'] > 0 ? "{$c['exp']}% more EXP" : '', $c['gym'] > 0 ? "{$c['gym']}% more from the gym" : '']);
    return $what ? "Catching up: <a href='ladders.php'>" . implode(' and ', $what) . '</a>.' : '';
}

bonus_provide('catchup_bonus', 'Catching up', 'ladders.php');
progress_listen('ladder_progress');
$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'ladder_week_tick');
