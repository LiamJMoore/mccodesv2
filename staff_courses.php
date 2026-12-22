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
staff_need('manage_courses');
$gain = fn (string $words): array => [$words, 'number', 0, 1000000, 'value' => 0];
staff_records('staff_courses.php', in_str('action', 20, '', $_GET), [
    'one' => 'course', 'title' => 'Courses', 'table' => 'courses', 'key' => 'crID', 'name' => 'crNAME', 'order' => '`crCOST`, `crID`',
    'add' => 'addcourse', 'edit' => 'editcourse', 'delete' => 'delcourse',
    'fields' => [
        'crNAME' => ['Name', 'text'],
        'crDESC' => ['Description', 'textarea'],
        'crCOST' => ['Cost in money', 'number', 0, 2000000000],
        'crENERGY' => ['Cost in energy', 'number', 0, 1000000, 'value' => 0],
        'crDAYS' => ['Length in days', 'number', 1, 3650],
        'crSTR' => $gain('Strength gained'), 'crAGIL' => $gain('Agility gained'), 'crGUARD' => $gain('Guard gained'), 'crLABOUR' => $gain('Labour gained'), 'crIQ' => $gain('IQ gained'),
    ],
    'icon' => fn ($r) => ui_icon('cap', 30),
    'heads' => ['Cost', 'Days', 'Gains'],
    'cells' => fn ($r) => [money_formatter($r['crCOST']), number_format($r['crDAYS']), implode(', ', array_filter(array_map(fn ($c, $w) => $r[$c] > 0 ? '+' . number_format($r[$c]) . " {$w}" : '',
        ['crSTR', 'crAGIL', 'crGUARD', 'crLABOUR', 'crIQ'], ['strength', 'agility', 'guard', 'labour', 'IQ']))) ?: 'None'],
    'impact' => fn ($r) => staff_count((int) $db->value('SELECT COUNT(*) FROM `users` WHERE `course` = ?', [$r['crID']]), 'player') . ' studying it are sent home without the gains. Nobody is refunded. Those who finished it keep what they learned.',
    'deleting' => function (array $r) use ($db): ?string {
        $db->run('UPDATE `users` SET `course` = 0, `cdays` = 0 WHERE `course` = ?', [$r['crID']]);
        return null;
    },
]);
$h->endpage();
