<?php
declare(strict_types=1);

/**
 * Jobs and school. Staff write the jobs and courses; what goes on at work is in Careers.php. Wages and finished courses are settled by the daily timed
 * job (crons/classes/CronOneDay.php), which calls work_pay_wages() and course_finish_due().
 */
const MCC_JOB_NEEDS = ['jrSTRN' => ['strength', 'strength'], 'jrLABOURN' => ['labour', 'labour'], 'jrIQN' => ['IQ', 'IQ']];
const MCC_JOB_GAINS = ['jrSTRG' => 'strength', 'jrLABOURG' => 'labour', 'jrIQG' => 'IQ'];
const MCC_COURSE_GAINS = ['crSTR' => 'strength', 'crAGIL' => 'agility', 'crGUARD' => 'guard', 'crLABOUR' => 'labour', 'crIQ' => 'IQ'];

/** What a rank asks for: [['name', 'need', 'have', 'met'], ...]. Nothing asked for is left out. */
function job_needs(array $rank, array $me): array
{
    $out = [];
    foreach (MCC_JOB_NEEDS as $col => [$stat, $word]) {
        if ((int)$rank[$col] > 0) {
            $out[] = ['name' => $word, 'need' => (int)$rank[$col], 'have' => (float)$me[$stat], 'met' => (float)$me[$stat] >= (int)$rank[$col]];
        }
    }
    return $out;
}

function job_qualified(array $rank, array $me): bool
{
    return !in_array(false, array_column(job_needs($rank, $me), 'met'), true);
}

/** "2 strength, 1 IQ": the stats a rank or a course adds. $cols is one of the lists above. */
function work_gains(array $row, array $cols): string
{
    $out = [];
    foreach ($cols as $col => $word) {
        if ((int)$row[$col] > 0) {
            $out[] = number_format((int)$row[$col]) . " {$word}";
        }
    }
    return implode(', ', $out);
}

/** Every job with its first rank and the best wage it leads to. */
function job_openings(): array
{
    global $db;
    return $db->all('SELECT `j`.*, `jr`.*, (SELECT MAX(`t`.`jrPAY`) FROM `jobranks` AS `t` WHERE `t`.`jrJOB` = `j`.`jID`) AS `top`, (SELECT COUNT(*) FROM `jobranks` AS `t` WHERE `t`.`jrJOB` = `j`.`jID`) AS `ranks`
                     FROM `jobs` AS `j` INNER JOIN `jobranks` AS `jr` ON `jr`.`jrID` = `j`.`jFIRST` ORDER BY `jr`.`jrPAY`, `j`.`jID`');
}

/** The ranks of a job, best paid first. */
function job_ladder(int $job): array
{
    global $db;
    return $db->all('SELECT * FROM `jobranks` WHERE `jrJOB` = ? ORDER BY `jrPAY` DESC, `jrID` DESC', [$job]);
}

/** Take a job. The first rank, or for somebody the firm knows the one below the best they reached there. Returns the rank, or null: not good enough, in work already, or barred. */
function job_join(int $userid, int $job): ?array
{
    global $db;
    $got = null;
    $db->attempt(function () use ($db, $userid, $job, &$got): bool {
        $got = null;
        $me = $db->row('SELECT `u`.`job`, `s`.`strength`, `s`.`labour`, `s`.`IQ`, `c`.`barred`, `c`.`barred_till`, COALESCE(`c`.`total`, 0) AS `total`, COALESCE(`k`.`best`, 0) AS `best` FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid`
                        LEFT JOIN `v4_career` AS `c` ON `c`.`userid` = `u`.`userid` LEFT JOIN `v4_career_known` AS `k` ON `k`.`userid` = `u`.`userid` AND `k`.`job` = ? WHERE `u`.`userid` = ? FOR UPDATE', [$job, $userid]);
        $j = $db->row('SELECT * FROM `jobs` WHERE `jID` = ?', [$job]);
        $rungs = $j === null ? [] : job_ladder($job);
        if ($me === null || !$rungs || (int)$me['job'] !== 0 || ((int)$me['barred'] === $job && (int)$me['barred_till'] > career_day())) {
            return false;
        }
        $rungs = array_reverse($rungs);
        $at = career_entry($rungs, (int)$j['jFIRST'], $me, (int)$me['best']);
        if (!job_qualified($rungs[$at], $me)) {
            return false;
        }
        $db->exec('UPDATE `users` SET `job` = ?, `jobrank` = ? WHERE `userid` = ?', [$job, (int)$rungs[$at]['jrID'], $userid]);
        career_begin($userid, $job, (int)$rungs[$at]['jrID'], career_trade($j, $rungs), career_perk_at($at, count($rungs)), max(5, MCC_CAREER_START + min(20, intdiv((int)$me['total'], 2)) + (int)(career_reference($userid)['ref'] ?? 0)), 0);
        career_life_start($userid, $job);
        $got = $rungs[$at];
        return true;
    });
    return $got;
}

/** Walk out. $bye is then what career_goodbye() says about it: the scene, and what they wrote. */
function job_quit(int $userid, ?array &$bye = null): bool
{
    global $db;
    return $db->attempt(function () use ($db, $userid, &$bye): bool {
        $me = career_of($userid, true);
        if ($me !== null) {
            $bye = career_end($me, career_leaving($me));
        } else {
            career_drop($userid);              // the firm or the rung is not there any more
        }
        return $db->exec('UPDATE `users` SET `job` = 0, `jobrank` = 0 WHERE `userid` = ? AND `job` > 0', [$userid]) === 1;
    });
}

/**
 * Pay everybody in work for $days days: the wage (with their job_pay bonus), experience and stats. Whole for people who
 * have been in lately, less for people who have not (career_share()), and those days cost them standing. Somebody with no
 * row of their own yet is paid in full. Returns how many were paid. $after: only those with a higher number. $mark is told, inside the
 * same transaction, the last one of each lot that has been paid. $today: the day it is for, when it is paid late.
 */
function work_pay_wages(int $days, int $after = 0, ?callable $mark = null, int $today = 0): int
{
    global $db;
    if ($days < 1) {
        return 0;
    }
    $total = 0;
    // read without holding anybody, and then paid two hundred at a time: a player pressing a button never waits for the whole payroll
    foreach (array_chunk(array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `job` > 0 AND `userid` > ? ORDER BY `userid`', [$after]), 'userid')), 200) as $some) {
        $total += $db->transaction(function () use ($days, $some, $mark, $today): int {
            $paid = work_pay_some($days, $some, $today ?: career_day());
            if ($mark !== null) {
                $mark($some[count($some) - 1]);
            }
            return $paid;
        });
    }
    return $total;
}

/** These workers, inside the caller's transaction. */
function work_pay_some(int $days, array $some, int $today): int
{
    global $db;
    $groups = $gone = [];              // workers by the size of their bonus and their share of the wage, so each pair is one statement
    foreach ($db->all('SELECT `u`.`userid`, `c`.`seen`, COALESCE(`c`.`standing`, 0) AS `standing`, `c`.`trade`, `c`.`way`, `c`.`perk`, `c`.`left_trade`, `c`.`left_perk` FROM `users` AS `u` INNER JOIN `jobranks` AS `jr` ON `jr`.`jrID` = `u`.`jobrank`
                       LEFT JOIN `v4_career` AS `c` ON `c`.`userid` = `u`.`userid` AND `c`.`job` = `u`.`job` WHERE `u`.`job` > 0 AND `u`.`userid` IN (' . implode(', ', array_map('intval', $some)) . ') ORDER BY `u`.`userid` FOR UPDATE') as $w) {
        $id = (int)$w['userid'];
        $away = $w['seen'] === null ? 0 : max(0, $today - (int)$w['seen'] - $days + 1);
        $share = career_share($away, (int)$w['standing']);
        if ($w['seen'] !== null) {
            $GLOBALS['mcc_career_perks'][$id] ??= $w;       // it is all here: no need to ask again for each of them
        }
        if ($share > 0) {
            $groups[bonus_percent($id, 'job_pay') . ':' . $share][] = $id;
        }
        if ($away > MCC_CAREER_AWAY[0]) {
            $gone[] = $id;
            if ($away - $days <= MCC_CAREER_AWAY[0]) {
                event_add($id, "You have not been to work for a while. Your wage is halved until you <a href='job.php'>do a shift</a>.");
            }
        }
    }
    foreach (array_chunk($gone, 500) as $ids) {
        $db->run('UPDATE `v4_career` SET `standing` = `standing` - LEAST(`standing`, ?) WHERE `userid` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')', [2 * $days, ...$ids]);
    }
    $paid = 0;
    $pay = 'ROUND((`jr`.`jrPAY` + ROUND(`jr`.`jrPAY` * ? / 100)) * ? / 100) * ?';
    foreach ($groups as $key => $all) {
        [$percent, $share] = array_map('intval', explode(':', (string)$key));
        $worked = $days * min(100, $share) / 100;             // standing pays in money, not in muscle
        foreach (array_chunk($all, 500) as $ids) {
            $in = implode(', ', array_fill(0, count($ids), '?'));
            $db->run("INSERT INTO `v3_ledger` (`userid`, `wallet`, `delta`, `at`, `page`, `note`)
                      SELECT `u`.`userid`, 'money', {$pay}, ?, 'job.php', 'wages' FROM `users` AS `u` INNER JOIN `jobranks` AS `jr` ON `jr`.`jrID` = `u`.`jobrank`
                      WHERE `jr`.`jrPAY` > 0 AND `u`.`userid` IN ({$in})", [$percent, $share, $days, time(), ...$ids]);
            $db->run("UPDATE `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` INNER JOIN `jobranks` AS `jr` ON `jr`.`jrID` = `u`.`jobrank`
                      SET `u`.`money` = `u`.`money` + {$pay}, `u`.`exp` = `u`.`exp` + `jr`.`jrPAY` / 20 * ?,
                      `s`.`strength` = `s`.`strength` + `jr`.`jrSTRG` * ?, `s`.`labour` = `s`.`labour` + `jr`.`jrLABOURG` * ?, `s`.`IQ` = `s`.`IQ` + `jr`.`jrIQG` * ?
                      WHERE `u`.`userid` IN ({$in})", [$percent, $share, $days, $worked, $worked, $worked, $worked, ...$ids]);
            $paid += count($ids);
        }
    }
    return $paid;
}

/** The courses, cheapest first, each with 'done' for this player. */
function course_list(int $userid): array
{
    global $db;
    return $db->all('SELECT `c`.*, EXISTS (SELECT 1 FROM `coursesdone` AS `d` WHERE `d`.`userid` = ? AND `d`.`courseid` = `c`.`crID`) AS `done` FROM `courses` AS `c` ORDER BY `c`.`crCOST`, `c`.`crID`', [$userid]);
}

/** Enrol: the fee is taken and the course begun together, once. Null when it worked, or why not. */
function course_start(int $userid, int $course): ?string
{
    global $db;
    $c = $db->row('SELECT `crNAME`, `crCOST`, `crDAYS` FROM `courses` WHERE `crID` = ?', [$course]);
    if ($c === null) {
        return 'There is no such course.';
    }
    $ok = $db->attempt(function () use ($db, $userid, $course, $c): bool {
        if ($db->exec('UPDATE `users` SET `course` = ?, `cdays` = ?, `money` = `money` - ? WHERE `userid` = ? AND `course` = 0 AND `money` >= ?
                       AND NOT EXISTS (SELECT 1 FROM `coursesdone` WHERE `userid` = ? AND `courseid` = ?)', [$course, (int)$c['crDAYS'], (int)$c['crCOST'], $userid, (int)$c['crCOST'], $userid, $course]) !== 1) {
            return false;
        }
        ledger_add($userid, 'money', -(int)$c['crCOST'], (string)$c['crNAME']);
        return true;
    });
    if ($ok) {
        return null;
    }
    if ((int)$db->value('SELECT `course` FROM `users` WHERE `userid` = ?', [$userid], 0) > 0) {
        return 'You are already on a course. One at a time.';
    }
    return (int)$db->value('SELECT COUNT(*) FROM `coursesdone` WHERE `userid` = ? AND `courseid` = ?', [$userid, $course]) > 0
        ? 'You have already done this course.' : 'You do not have enough money for this course.';
}

/** Finish every course whose days are up: the certificate, the stats and the news, once each. Returns how many finished. */
function course_finish_due(): int
{
    global $db;
    $n = 0;
    foreach ($db->all('SELECT `userid`, `course` FROM `users` WHERE `cdays` <= 0 AND `course` > 0') as $u) {
        $uid = (int)$u['userid'];
        $course = (int)$u['course'];
        $c = once("course_{$course}", fn () => $db->row('SELECT * FROM `courses` WHERE `crID` = ?', [$course]));
        $done = $db->transaction(function () use ($db, $uid, $course, $c): bool {
            if ($db->exec('UPDATE `users` SET `course` = 0, `cdays` = 0 WHERE `userid` = ? AND `course` = ? AND `cdays` <= 0', [$uid, $course]) !== 1) {
                return false;              // somebody else has just finished it
            }
            if ($c === null) {
                event_add($uid, 'The school has dropped the course you were on. You are free to start another.');
                return false;
            }
            $db->insert('coursesdone', ['userid' => $uid, 'courseid' => $course]);
            $db->exec('UPDATE `userstats` SET `strength` = `strength` + ?, `agility` = `agility` + ?, `guard` = `guard` + ?, `labour` = `labour` + ?, `IQ` = `IQ` + ? WHERE `userid` = ?',
                [...array_map(fn (string $col) => max(0, (int)$c[$col]), array_keys(MCC_COURSE_GAINS)), $uid]);
            $gains = work_gains($c, MCC_COURSE_GAINS);
            event_add($uid, 'You completed the ' . e($c['crNAME']) . ' course' . ($gains !== '' ? " and gained {$gains}." : '.') . school_leaves((string)$c['crNAME']));
            return true;
        });
        if ($done) {
            progress_add($uid, 'courses');
            school_mark($uid);
            $n++;
        }
    }
    return $n;
}
