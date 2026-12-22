<?php
declare(strict_types=1);

/**
 * Jobs and school. Staff write the careers and courses. Wages and finished courses are settled by the daily timed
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

/** Take a job at its first rank. The statement itself checks you are out of work and good enough. */
function job_join(int $userid, int $job): bool
{
    global $db;
    return $db->exec('UPDATE `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` INNER JOIN `jobs` AS `j` ON `j`.`jID` = ? INNER JOIN `jobranks` AS `jr` ON `jr`.`jrID` = `j`.`jFIRST`
                      SET `u`.`job` = `j`.`jID`, `u`.`jobrank` = `jr`.`jrID`
                      WHERE `u`.`userid` = ? AND `u`.`job` = 0 AND `s`.`strength` >= `jr`.`jrSTRN` AND `s`.`labour` >= `jr`.`jrLABOURN` AND `s`.`IQ` >= `jr`.`jrIQN`', [$job, $userid]) === 1;
}

/** Move up to the best-paid rank the player qualifies for. Returns that rank, or null if there is none above theirs. */
function job_promote(int $userid): ?array
{
    global $db;
    return $db->transaction(function () use ($db, $userid): ?array {
        $me = $db->row('SELECT `u`.`job`, `u`.`jobrank`, `s`.`strength`, `s`.`labour`, `s`.`IQ`, COALESCE(`jr`.`jrPAY`, -1) AS `pay` FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid`
                        LEFT JOIN `jobranks` AS `jr` ON `jr`.`jrID` = `u`.`jobrank` WHERE `u`.`userid` = ? FOR UPDATE', [$userid]);
        if ($me === null || (int)$me['job'] === 0) {
            return null;
        }
        foreach (job_ladder((int)$me['job']) as $rank) {
            if ((int)$rank['jrPAY'] > (int)$me['pay'] && job_qualified($rank, $me)) {
                $db->exec('UPDATE `users` SET `jobrank` = ? WHERE `userid` = ?', [(int)$rank['jrID'], $userid]);
                return $rank;
            }
        }
        return null;
    });
}

function job_quit(int $userid): bool
{
    global $db;
    return $db->exec('UPDATE `users` SET `job` = 0, `jobrank` = 0 WHERE `userid` = ? AND `job` > 0', [$userid]) === 1;
}

/** Pay everybody in work for $days days: the wage (with their job_pay bonus), experience and stats. Returns how many were paid. */
function work_pay_wages(int $days): int
{
    global $db;
    if ($days < 1) {
        return 0;
    }
    return $db->transaction(function () use ($db, $days): int {
        $groups = [];                      // workers by the size of their bonus, so each size is one statement
        foreach ($db->all('SELECT `u`.`userid` FROM `users` AS `u` INNER JOIN `jobranks` AS `jr` ON `jr`.`jrID` = `u`.`jobrank` WHERE `u`.`job` > 0 FOR UPDATE') as $w) {
            $groups[bonus_percent((int)$w['userid'], 'job_pay')][] = (int)$w['userid'];
        }
        $paid = 0;
        foreach ($groups as $percent => $all) {
            foreach (array_chunk($all, 500) as $ids) {
                $in = implode(', ', array_fill(0, count($ids), '?'));
                $db->run("INSERT INTO `v3_ledger` (`userid`, `wallet`, `delta`, `at`, `page`, `note`)
                          SELECT `u`.`userid`, 'money', (`jr`.`jrPAY` + ROUND(`jr`.`jrPAY` * ? / 100)) * ?, ?, 'job.php', 'wages' FROM `users` AS `u` INNER JOIN `jobranks` AS `jr` ON `jr`.`jrID` = `u`.`jobrank`
                          WHERE `jr`.`jrPAY` > 0 AND `u`.`userid` IN ({$in})", [$percent, $days, time(), ...$ids]);
                $db->run("UPDATE `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` INNER JOIN `jobranks` AS `jr` ON `jr`.`jrID` = `u`.`jobrank`
                          SET `u`.`money` = `u`.`money` + (`jr`.`jrPAY` + ROUND(`jr`.`jrPAY` * ? / 100)) * ?, `u`.`exp` = `u`.`exp` + `jr`.`jrPAY` / 20 * ?,
                          `s`.`strength` = `s`.`strength` + `jr`.`jrSTRG` * ?, `s`.`labour` = `s`.`labour` + `jr`.`jrLABOURG` * ?, `s`.`IQ` = `s`.`IQ` + `jr`.`jrIQG` * ?
                          WHERE `u`.`userid` IN ({$in})", [$percent, $days, $days, $days, $days, $days, ...$ids]);
                $paid += count($ids);
            }
        }
        return $paid;
    });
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
            event_add($uid, 'You completed the ' . e($c['crNAME']) . ' course' . ($gains !== '' ? " and gained {$gains}." : '.'));
            return true;
        });
        if ($done) {
            progress_add($uid, 'courses');
            $n++;
        }
    }
    return $n;
}
