<?php
declare(strict_types=1);
/**
 * Trench Wars, engine v4: staff, what the staff get and how they show, all on one page (MCC_STAFF_OPTIONS in engine/mods/StaffRanks.php).
 */
global $db, $h;
require_once('sglobals.php');
staff_need('administrator');

$said = '';
if (staff_sent('staff_benefits', $said)) {
    $new = [];
    $why = null;
    foreach (MCC_STAFF_OPTIONS as $name => [$words, $kind]) {
        if (!isset($_POST["has_{$name}"])) {
            continue;                              // not on the form that was sent
        }
        $typed = in_str($name, 6000, '', $_POST);
        if ($kind === 'check') {
            $new[$name] = $typed === '1' ? '1' : '0';
        } elseif ($kind === 'number') {
            if (!preg_match('/^\d{1,9}$/', $typed)) {
                $why ??= "{$words}: give a whole number, 0 or more.";
            }
            $new[$name] = (string)(int)$typed;
        } else {
            $new[$name] = typed_keep(text_clean($typed, true));
            $why ??= $new[$name] === '' ? "{$words}: write at least one." : null;
        }
    }
    foreach ($new as $name => $v) {                // a choice left at its default stays a default, and is no change
        if (($GLOBALS['set'][$name] ?? '') === '' && (string)staff_opt($name) === ($name === 'staff_apply_ask' ? typed_back($v) : $v)) {
            unset($new[$name]);
        }
    }
    $said = $why !== null ? staff_error($why) : ($new && staff_settings($new, 'Changed the staff settings: ' . implode(', ', array_map(fn (string $n): string => lcfirst(MCC_STAFF_OPTIONS[$n][0]), array_keys($new)))) ? staff_done('Saved.') : staff_error('You did not change anything.'));
}
$form = $group = '';
foreach (MCC_STAFF_OPTIONS as $name => [$words, $kind, , $in, $hint]) {
    $form .= $in === $group ? '' : ($group === '' ? '' : '</section>') . "<section class='set-group'><h4>" . e($group = $in) . '</h4>' . ($in === 'The wage' ? '<p>Closing a report pays the same whichever way it goes, so nobody earns by punishing.</p>' : '');
    $form .= "<div class='set-row' id='set-{$name}'><input type='hidden' name='has_{$name}' value='1' />" . staff_field($words, $name, staff_opt($name), $kind === 'check' ? 'checkbox' : ($kind === 'long' ? 'textarea' : 'number'), $hint) . '</div>';
}
echo staff_page_head('What staff get', 'None of it makes anybody stronger in a fight, richer than a player or higher on a board. Being staff is worth it for the work and the name.') . $said . staff_form('staff_benefits.php', 'staff_benefits', $form . '</section>', 'Save', [], 'set-form');
$paid = $db->all('SELECT `w`.*, `u`.`username` FROM `v4_staff_wages` AS `w` LEFT JOIN `users` AS `u` ON `u`.`userid` = `w`.`userid` ORDER BY `w`.`week` DESC, `w`.`amount` DESC LIMIT 20');
$rows = array_map(fn (array $r): array => [date('j M', strtotime((string)$r['week'])), staff_who($r['userid'], $r['username']), e((string)$r['work']), money_formatter((int)$r['amount'])], $paid);
echo '<h4>Wages paid</h4>' . staff_table(['Week of', 'Who', 'Work', 'Paid'], $rows, 'None yet. The first are paid on the next Monday after somebody works.');
$h->endpage();
