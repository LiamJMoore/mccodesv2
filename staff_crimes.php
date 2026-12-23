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
staff_need('manage_crimes');

/** What a crime's success formula may use. */
const MCC_CRIME_NAMES = ['LEVEL', 'CRIMEXP', 'EXP', 'WILL', 'IQ'];

$action = in_str('action', 20, '', $_GET);
if ($action === 'reorder')
{
    $said = '';
    if (staff_sent('crime_order', $said))
    {
        $move = in_int('group', 0, $_POST);
        $up = in_choice('way', ['up', 'down'], 'up', $_POST) === 'up';
        $moved = $db->attempt(function () use ($db, $move, $up): bool {
            $ids = array_map(intval(...), array_column($db->all('SELECT `cgID` FROM `crimegroups` ORDER BY `cgORDER`, `cgID` FOR UPDATE'), 'cgID'));
            $at = array_search($move, $ids, true);
            $to = $at === false ? -1 : $at + ($up ? -1 : 1);
            if ($at === false || !isset($ids[$to]))
            {
                return false;
            }
            [$ids[$at], $ids[$to]] = [$ids[$to], $ids[$at]];
            foreach ($ids as $n => $id)
            {
                $db->run('UPDATE `crimegroups` SET `cgORDER` = ? WHERE `cgID` = ?', [$n + 1, $id]);
            }
            stafflog_add('Reordered crime groups');
            return true;
        });
        $said = $moved ? staff_done('Crime group order updated.') : staff_error('It cannot move any further that way.');
    }
    $token = request_csrf_code('crime_order');
    $rows = [];
    $groups = $db->all('SELECT `cgID`, `cgNAME` FROM `crimegroups` ORDER BY `cgORDER`, `cgID`');
    foreach ($groups as $n => $r)
    {
        $go = fn (string $way, string $words): string => staff_button('staff_crimes.php?action=reorder', 'crime_order', $words, ['group' => $r['cgID'], 'way' => $way], 'ghost', $token);
        $rows[] = [(string) ($n + 1), e($r['cgNAME']), ($n > 0 ? $go('up', 'Move up') : '') . ' ' . ($n < count($groups) - 1 ? $go('down', 'Move down') : '')];
    }
    echo staff_page_head('Order of the crime groups', 'Players see them in this order.') . $said . staff_table(['Place', 'Group', ''], $rows, 'No groups yet.');
    $h->endpage();
    exit;
}
$groups = array_column($db->all('SELECT `cgID`, `cgNAME` FROM `crimegroups` ORDER BY `cgORDER`, `cgID`'), 'cgNAME', 'cgID');
if (in_array($action, ['newcrimegroup', 'editcrimegroup', 'delcrimegroup'], true))
{
    $crimes = fn (array $r): int => (int) $db->value('SELECT COUNT(*) FROM `crimes` WHERE `crimeGROUP` = ?', [$r['cgID']]);
    staff_records('staff_crimes.php', $action, [
        'one' => 'crime group', 'title' => 'Crime groups', 'table' => 'crimegroups', 'key' => 'cgID', 'name' => 'cgNAME', 'order' => '`cgORDER`, `cgID`',
        'add' => 'newcrimegroup', 'edit' => 'editcrimegroup', 'delete' => 'delcrimegroup',
        'fields' => ['cgNAME' => ['Name', 'text'], 'cgORDER' => ['Place in the list', 'number', 0, 1000000, 'value' => count($groups) + 1],
            'craft' => ['Trade', 'select', ['' => 'Go by its name'] + array_column(array_map(fn ($k, $t) => [$k, $t['name']], array_keys(MCC_CAPER_TRADES), MCC_CAPER_TRADES), 1, 0), 'value' => '']],
        'heads' => ['Place', 'Crimes'],
        'cells' => fn ($r) => [number_format($r['cgORDER']), number_format((int) (once('crimes_in_groups', fn () => array_column($db->all('SELECT `crimeGROUP`, COUNT(*) AS `n` FROM `crimes` GROUP BY `crimeGROUP`'), 'n', 'crimeGROUP'))[$r['cgID']] ?? 0))],
        'impact' => fn ($r) => $crimes($r) > 0 ? staff_count($crimes($r), 'crime') . ' in it move to the group you choose.' : 'It has no crimes in it.',
        'more_delete' => fn ($r) => staff_select('Move its crimes to', 'crimeGROUP2', array_diff_key($groups, [$r['cgID'] => 1])),
        'deleting' => function (array $r) use ($db, $crimes): ?string {
            $to = in_int('crimeGROUP2', 0, $_POST);
            if ($crimes($r) > 0)
            {
                if ($to === (int) $r['cgID'] || $db->value('SELECT `cgID` FROM `crimegroups` WHERE `cgID` = ? FOR UPDATE', [$to]) === null)
                {
                    return 'Choose another group to move its crimes to.';
                }
                $db->run('UPDATE `crimes` SET `crimeGROUP` = ? WHERE `crimeGROUP` = ?', [$to, $r['cgID']]);
            }
            return null;
        },
    ]);
    $h->endpage();
    exit;
}
$items = [0 => 'Nothing'] + staff_options('items', 'itmid', 'itmname');
staff_records('staff_crimes.php', $action, [
    'one' => 'crime', 'title' => 'Crimes', 'table' => 'crimes', 'key' => 'crimeID', 'name' => 'crimeNAME', 'order' => '`crimeGROUP`, `crimeBRAVE`, `crimeID`',
    'add' => 'newcrime', 'edit' => 'editcrime', 'delete' => 'delcrime',
    'fields' => [
        'crimeNAME' => ['Name', 'text'],
        'crimeGROUP' => ['Group', 'select', $groups],
        'crimeBRAVE' => ['Brave it takes', 'number', 1, 1000000],
        'crimePERCFORM' => ['Chance of success, in 100', 'text', 1000, 'value' => '((WILL*0.8)/2.5)+(LEVEL/4)', 'hint' => 'A sum with ' . implode(', ', MCC_CRIME_NAMES) . ', + - * / and brackets.'],
        'crimeSUCCESSMUNY' => ['Money for it', 'number', 0, 2000000000, 'value' => 0],
        'crimeSUCCESSCRYS' => ['Gold for it', 'number', 0, 1000000, 'value' => 0],
        'crimeSUCCESSITEM' => ['Item for it', 'select', $items],
        'crimeXP' => ['Crime EXP for it', 'number', 0, 1000000000, 'value' => 0],
        'crimeJAILTIME' => ['Minutes in jail if caught', 'number', 0, 100000, 'value' => 5],
        'crimeHOURS' => ['When it can be done', 'select', ['' => 'Any time', 'dark' => 'After dark', 'light' => 'By daylight'], 'value' => ''],
        'crimeJREASON' => ['Reason shown in jail', 'text', 200],
        'crimeITEXT' => ['What the player reads first', 'textarea'],
        'crimeSTEXT' => ['When it works', 'textarea', 'hint' => '{money} becomes the amount. For more than one way to tell it, put --- on a line of its own between them: players get a different one each time. The ready-made crimes have more of their own for as long as their words are left as they are.'],
        'crimeFTEXT' => ['When it fails', 'textarea', 'hint' => '--- between several, as above.'],
        'crimeJTEXT' => ['When they are caught', 'textarea', 'hint' => '--- between several, as above.'],
    ],
    'icon' => fn ($r) => ui_icon('mask', 30),
    'preview' => function (array $v, int $id) use ($db): string {
        $n = fn (string $k): int => (int) ($v[$k] ?? 0);
        $sum = (string) ($v['crimePERCFORM'] ?? '');
        $why = $sum === '' ? 'Give a sum for the chance.' : formula_check($sum, MCC_CRIME_NAMES);
        $odd = $why === null ? [] : [$why];
        $chances = '';
        $will = [1 => 100, 10 => 200, 25 => 500, 50 => 1500];
        $at = [];
        foreach ($why === null ? $will : [] as $level => $w) {
            $at[$level] = crime_odds($sum, ['level' => $level, 'crimexp' => $level * 20, 'exp' => 0, 'will' => $w, 'IQ' => 10 + $level * 10])['chance'];
            $chances .= "<li><span>Level {$level}</span><i style='--w:{$at[$level]}%'></i><b>{$at[$level]}%</b></li>";
        }
        if ($at && max($at) === 0) {
            $odd[] = 'Nobody at any of these levels can do it.';
        } elseif ($at && min($at) === 100) {
            $odd[] = 'It never fails, for anybody.';
        }
        // money for each point of brave, against the other crimes that take about as much
        $brave = max(1, $n('crimeBRAVE'));
        $rate = $n('crimeSUCCESSMUNY') / $brave;
        $like = array_map(floatval(...), array_column($db->all('SELECT `crimeSUCCESSMUNY` / GREATEST(1, `crimeBRAVE`) AS `r` FROM `crimes` WHERE `crimeID` <> ? AND `crimeSUCCESSMUNY` > 0 AND `crimeBRAVE` BETWEEN ? AND ? ORDER BY `r`', [$id, (int) floor($brave * 0.6), (int) ceil($brave * 1.6)]), 'r'));
        $mid = $like ? $like[intdiv(count($like), 2)] : 0;
        if ($mid > 0 && $rate > 2.5 * $mid) {
            $odd[] = 'It pays ' . money_formatter((int) $rate) . ' for each point of brave. Crimes like it pay about ' . money_formatter((int) $mid) . '.';
        } elseif ($mid > 0 && $rate > 0 && $rate < $mid / 4 && !$n('crimeSUCCESSITEM') && !$n('crimeSUCCESSCRYS')) {
            $odd[] = 'It pays far less for its brave than crimes like it, so nobody will do it twice.';
        }
        if ($n('crimeJAILTIME') > 600) {
            $odd[] = 'More than ten hours in jail for one mistake. Most would leave rather than wait.';
        }
        return "<p class='pv-h'>What players see</p><div class='pv-card'><span class='shelf-pic'>" . ui_icon('mask', 34) . '</span><div><b>' . e((string) (($v['crimeNAME'] ?? '') !== '' ? $v['crimeNAME'] : 'No name yet')) . '</b><small>' . number_format($n('crimeBRAVE')) . ' brave</small><p>' . e((string) ($v['crimeITEXT'] ?? '')) . '</p><p>When it works: ' . e(str_replace('{money}', number_format($n('crimeSUCCESSMUNY')), crime_versions((string) ($v['crimeSTEXT'] ?? ''))[0])) . "</p></div></div><ol class='pv-odds'>{$chances}</ol><p class='quiet'>The chance for somebody of ordinary will and IQ at that level.</p>" . staff_odd($odd);
    },
    'heads' => ['Group', 'Brave', 'Pays', 'Chance'],
    'cells' => fn ($r) => [e($groups[$r['crimeGROUP']] ?? 'None'), number_format($r['crimeBRAVE']), money_formatter($r['crimeSUCCESSMUNY']) . ($r['crimeSUCCESSCRYS'] > 0 ? ' and ' . number_format($r['crimeSUCCESSCRYS']) . ' gold' : ''), e($r['crimePERCFORM'])],
    'check' => function (array $new): ?string {
        $why = formula_check($new['crimePERCFORM'], MCC_CRIME_NAMES);
        return $why === null ? null : "The success formula cannot be used. {$why}";
    },
    'impact' => fn ($r) => 'Players can no longer commit it. What they earned from it stays theirs.',
]);
$h->endpage();
