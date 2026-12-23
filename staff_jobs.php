<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

global $db, $h;
require_once('sglobals.php');
staff_need('manage_jobs');
$action = in_str('action', 20, '', $_GET);
$jobs = staff_options('jobs', 'jID', 'jNAME');
$n = fn (string $words, int $most, int $value): array => [$words, 'number', 0, $most, 'value' => $value];
$rank = [
    'jrNAME' => ['Rank name', 'text'],
    'jrPAY' => $n('Pay', 2000000000, 10),
    'jrSTRG' => $n('Strength gained', 1000000, 0), 'jrLABOURG' => $n('Labour gained', 1000000, 0), 'jrIQG' => $n('IQ gained', 1000000, 0),
    'jrSTRN' => $n('Strength needed', 2000000000, 1), 'jrLABOURN' => $n('Labour needed', 2000000000, 1), 'jrIQN' => $n('IQ needed', 2000000000, 1),
];
if (in_array($action, ['newjobrank', 'jobrankedit', 'jobrankdele'], true))
{
    $holders = fn (int $id): int => (int) $db->value('SELECT COUNT(*) FROM `users` WHERE `jobrank` = ?', [$id]);
    staff_records('staff_jobs.php', $action, [
        'one' => 'job rank', 'title' => 'Job ranks', 'table' => 'jobranks', 'key' => 'jrID', 'name' => 'jrNAME', 'order' => '`jrJOB`, `jrPAY`, `jrID`',
        'add' => 'newjobrank', 'edit' => 'jobrankedit', 'delete' => 'jobrankdele',
        'fields' => ['jrJOB' => ['Job', 'select', $jobs]] + $rank,
        'heads' => ['Job', 'Pay', 'Needs strength, labour, IQ'],
        'cells' => fn ($r) => [e($jobs[$r['jrJOB']] ?? 'A deleted job'), money_formatter($r['jrPAY']), number_format($r['jrSTRN']) . ', ' . number_format($r['jrLABOURN']) . ', ' . number_format($r['jrIQN'])],
        'check' => function (array $new, ?array $old) use ($db, $holders): ?string {
            if ($db->value('SELECT `jID` FROM `jobs` WHERE `jID` = ? FOR UPDATE', [$new['jrJOB']]) === null)
            {
                return 'There is no such job.';
            }
            if ($old === null || (int) $old['jrJOB'] === $new['jrJOB'])
            {
                return null;
            }
            return $db->value('SELECT `jID` FROM `jobs` WHERE `jFIRST` = ? LIMIT 1', [$old['jrID']]) !== null ? 'This is the first rank of its job. Give that job another first rank before you move it.'
                : ($holders((int) $old['jrID']) > 0 ? 'Players hold this rank, so it cannot move to another job.' : null);
        },
        'impact' => fn ($r) => staff_count($holders((int) $r['jrID']), 'player') . ' holding it go back to the first rank of the job.',
        'deleting' => function (array $r) use ($db): ?string {
            if ($db->value('SELECT `jID` FROM `jobs` WHERE `jFIRST` = ? LIMIT 1', [$r['jrID']]) !== null)
            {
                return 'This is the first rank of its job, where everybody starts. Edit the job and choose another first rank, then delete this one.';
            }
            $db->run('UPDATE `users` AS u INNER JOIN `jobs` AS j ON j.`jID` = u.`job` SET u.`jobrank` = j.`jFIRST` WHERE u.`jobrank` = ?', [$r['jrID']]);
            $db->run('UPDATE `v4_career` AS c INNER JOIN `users` AS u ON u.`userid` = c.`userid` AND u.`job` = c.`job` SET c.`post` = u.`jobrank`, c.`perk` = 0, c.`here` = 0 WHERE c.`post` = ? AND u.`jobrank` <> c.`post`', [$r['jrID']]);     // what the lower rung lends is worked out on their next look
            $db->run('UPDATE `users` SET `job` = 0, `jobrank` = 0 WHERE `jobrank` = ?', [$r['jrID']]);
            career_drop();
            return null;
        },
    ]);
    $h->endpage();
    exit;
}
$fields = ['jNAME' => ['Name', 'text'], 'jDESC' => ['Description', 'text', 255], 'jOWNER' => ['Who runs it', 'text'],
    'jTRADE' => ['Kind of work', 'select', ['' => 'Work it out from its ranks'] + array_column(array_map(fn (string $k, array $t): array => [$k, $t['name']], array_keys(MCC_CAREERS), MCC_CAREERS), 1, 0), 'value' => '', 'hint' => 'Decides what happens on a shift and what the job lends whoever climbs it.']];
if ($action === 'newjob')
{
    // a job is no use without a rank to start at, so both are made together
    $fields += array_map(function ($f) { $f[0] = 'First rank: ' . lcfirst($f[0]); return $f; }, ['jrNAME' => ['Name', 'text']] + $rank);
}
else
{
    $id = in_int('ID', 0, $_GET);
    $fields['jFIRST'] = ['First rank', 'select', staff_options('jobranks', 'jrID', 'jrNAME', '`jrJOB` = ?', [$id]), 'hint' => 'Everybody starts here.'];
}
$first = [];
staff_records('staff_jobs.php', $action, [
    'one' => 'job', 'title' => 'Jobs', 'table' => 'jobs', 'key' => 'jID', 'name' => 'jNAME', 'order' => '`jNAME`, `jID`',
    'add' => 'newjob', 'edit' => 'jobedit', 'delete' => 'jobdele',
    'fields' => $fields,
    'icon' => fn ($r) => ui_icon('briefcase', 30),
    'heads' => ['Who runs it', 'Description'],
    'cells' => fn ($r) => [e($r['jOWNER']), e($r['jDESC'])],
    'check' => function (array &$new, ?array $old) use (&$first): ?string {
        $first = array_filter($new, fn ($c) => str_starts_with($c, 'jr'), ARRAY_FILTER_USE_KEY);
        $new = array_diff_key($new, $first);
        return null;
    },
    'saved' => function (int $id, array $new, ?array $old) use ($db, &$first): void {
        if ($old === null)
        {
            $db->run('UPDATE `jobs` SET `jFIRST` = ? WHERE `jID` = ?', [(int) $db->insert('jobranks', $first + ['jrJOB' => $id]), $id]);
        }
    },
    'below' => fn ($r) => "<p><a href='staff_jobs.php?action=jobrankedit'>All ranks</a></p>",
    'impact' => fn ($r) => staff_count((int) $db->value('SELECT COUNT(*) FROM `users` WHERE `job` = ?', [$r['jID']]), 'player') . ' lose their job, and its ' . staff_count((int) $db->value('SELECT COUNT(*) FROM `jobranks` WHERE `jrJOB` = ?', [$r['jID']]), 'rank') . ' go with it.',
    'deleting' => function (array $r) use ($db): ?string {
        foreach ($db->all('SELECT `userid` FROM `users` WHERE `job` = ? ORDER BY `userid` FOR UPDATE', [$r['jID']]) as $u)
        {
            job_quit((int) $u['userid']);
        }
        $db->run('DELETE FROM `jobranks` WHERE `jrJOB` = ?', [$r['jID']]);
        return null;
    },
]);
$h->endpage();
