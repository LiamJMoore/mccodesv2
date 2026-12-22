<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/** Staff: starting and ending polls. */
global $db, $h;
require_once('sglobals.php');
// v2 had this test the wrong way round: everybody on the staff could run polls except those given the permission
staff_need('manage_polls');

match ($_GET['action'] ?? '') {
    'spoll', 'startpoll' => startpoll(),
    'endpoll' => endpoll(),
    default => page_stop('No such page', 'Pick something from the staff panel.', 'help', 'staff.php', 'Staff panel'),
};

function startpoll(): void
{
    global $db;
    $said    = '';
    $was     = fn (string $k): string => strip_tags(in_str($k, 255, '', $_POST));
    $fresh   = true;
    if (staff_sent('staff_startpoll', $said)) {
        $question = $was('question');
        $choices  = array_values(array_filter(array_map(fn (int $i): string => $was("choice{$i}"), range(1, 10)), fn (string $c): bool => $c !== ''));
        $fresh    = false;
        if ($question === '' || count($choices) < 2) {
            $said = staff_error('Give a question and at least two answers.');
        } else {
            $row = ['active' => '1', 'question' => $question, 'hidden' => in_choice('hidden', ['0', '1'], '0', $_POST) === '1' ? 1 : 0];
            foreach (range(1, 10) as $i) {
                $row["choice{$i}"] = $choices[$i - 1] ?? '';
            }
            $id = $db->transaction(fn (): int => staff_once('poll:' . serialize($row), 60) ? $db->insert('polls', $row) : 0);
            if ($id > 0) {
                staff_log("Started poll ID {$id}: {$question}");
                $said  = staff_done('The poll is open.');
                $fresh = true;
            } else {
                $said = staff_error('That poll has just been started.');
            }
        }
    }
    $form = staff_field('Question', 'question', $fresh ? '' : $was('question')) . staff_select('Results', 'hidden', ['0' => 'Shown after voting', '1' => 'Hidden until it ends'], $fresh ? '0' : $was('hidden')) . '<h4>Answers</h4>';
    foreach (range(1, 10) as $i) {
        $form .= staff_field("Answer {$i}", "choice{$i}", $fresh ? '' : $was("choice{$i}"));
    }
    echo staff_page_head('Start a poll', 'Two to ten answers. Leave the rest empty.') . $said . staff_form('staff_polls.php?action=startpoll', 'staff_startpoll', $form, 'Open the poll');
}

function endpoll(): void
{
    global $db;
    $said = '';
    if (staff_sent('staff_endpoll', $said)) {
        $id = in_int('poll', 0, $_POST);
        if ($db->exec("UPDATE `polls` SET `active` = '0' WHERE `id` = ? AND `active` = '1'", [$id]) === 1) {
            staff_log("Ended poll ID {$id}");
            $said = staff_done('The poll is closed.');
        } else {
            $said = staff_error('That poll is not open.');
        }
    }
    $token = request_csrf_code('staff_endpoll');
    $rows  = [];
    foreach ($db->all("SELECT `id`, `question`, `votes` FROM `polls` WHERE `active` = '1' ORDER BY `id` DESC") as $r) {
        $rows[] = [staff_text($r['question']), number_format((int)$r['votes']), staff_button('staff_polls.php?action=endpoll', 'staff_endpoll', 'End it', ['poll' => $r['id']], 'danger', $token)];
    }
    echo staff_page_head('End a poll', 'Nobody can vote once it is closed, and the results are shown.') . $said . staff_table(['Question', 'Votes', ''], $rows, 'No polls are open.');
}
$h->endpage();
