<?php
declare(strict_types=1);
/**
 * LMCodes: staff, families and great works. Put a retirement back as it was, rename or take down a great work, return a payment.
 */
global $db, $h;
require_once('sglobals.php');
staff_need('manage_users');
$said = '';
if (staff_sent('legacy', $said)) {
    $do = in_choice('do', ['undo', 'name', 'remove', 'refund'], '', $_POST);
    $id = in_int('id', 0, $_POST);
    if (in_array($do, ['undo', 'remove'], true) && in_int('sure', 0, $_POST) !== 1) {
        $said = staff_error('Tick the box beside it first. This one is not small.');
    } elseif ($do === 'undo') {
        $who = $db->row('SELECT `e`.`userid`, `e`.`name` FROM `v4_family_elders` AS `e` WHERE `e`.`id` = ?', [$id]);
        $why = $who === null || !staff_may_touch((int)$who['userid']) ? 'That account is not yours to touch.' : family_undo($id);
        $why === null && staff_log("Put the retirement of {$who['name']} [{$who['userid']}] back as it was");
        $said = $why === null ? staff_done('Their level, stats, skills, certificates and money are back. What the heir earned since has been left with them.') : staff_error($why);
    } elseif ($do === 'name') {
        $name = family_name(in_str('name', 40, '', $_POST));
        $w = $db->row('SELECT `name`, `kind` FROM `v4_works` WHERE `id` = ?', [$id]);
        $ok = $w !== null && $name !== '' && $db->exec('UPDATE `v4_works` SET `name` = ? WHERE `id` = ?', [$new = "{$name} " . MCC_WORKS[$w['kind']]['name'], $id]) === 1;
        $ok && staff_log("Renamed the {$w['name']} to {$new}");
        $said = $ok ? staff_done("It is the {$new} now.") : staff_error('A name is 2 to 20 letters, and has to be a new one.');
    } elseif ($do === 'remove') {
        $w = (string)$db->value('SELECT `name` FROM `v4_works` WHERE `id` = ?', [$id], '');
        $r = works_remove($id);
        is_int($r) && staff_log("Took down the {$w} and returned {$r} payments");
        $said = is_int($r) ? staff_done("The {$w} is gone and {$r} payments have been returned.") : staff_error($r);
    } elseif ($do === 'refund') {
        $why = works_refund($id);
        $why === null && staff_log("Returned payment {$id} towards a great work");
        $said = $why === null ? staff_done('Returned. If that stage is still being raised, it is short by as much again.') : staff_error($why);
    }
}
$token = request_csrf_code('legacy');
$sure = fn (string $button, array $hidden): string => play_form('staff_legacy.php', 'legacy', "<label class='sure'><input type='checkbox' name='sure' value='1' required /> Sure</label><button class='danger'>{$button}</button>", $hidden, 'staff-row-form', $token);
$user = staff_user('u');
$f = (int)($user['userid'] ?? 0);
echo staff_page_head('Families and great works', 'Put a retirement back, or see to a building.') . $said . "<form action='staff_legacy.php' method='get' class='lg-find'>" . staff_user_field('Player', 'u', $f) . "<div class='sf-go'><button class='ghost'>Show only theirs</button></div></form>";
$rows = [];
foreach ($db->all('SELECT `e`.`id`, `e`.`userid`, `e`.`generation`, `e`.`name`, `e`.`level`, `e`.`retired`, `e`.`undone`, `f`.`generation` AS `now`, `f`.`name` AS `family`, `u`.`username`, `u`.`level` AS `heir` FROM `v4_family_elders` AS `e` INNER JOIN `v4_families` AS `f` ON `f`.`userid` = `e`.`userid`
                   LEFT JOIN `users` AS `u` ON `u`.`userid` = `e`.`userid`' . ($f > 0 ? ' WHERE `e`.`userid` = ?' : '') . ' ORDER BY `e`.`id` DESC LIMIT 50', $f > 0 ? [$f] : []) as $e) {
    $rows[] = [date('j M Y, H:i', (int)$e['retired']), e((string)$e['name']) . ', level ' . (int)$e['level'], staff_who($e['userid'], $e['username']) . ', level ' . (int)$e['heir'], 'The ' . e((string)$e['family']) . ' family',
        (int)$e['undone'] > 0 ? 'Put back ' . date('j M Y', (int)$e['undone']) : ((int)$e['generation'] === (int)$e['now'] - 1 ? $sure('Put back', ['do' => 'undo', 'id' => $e['id']]) : 'Not the latest')];
}
echo '<h4>Retirements</h4>' . staff_table(['When', 'Who retired', 'The heir', 'Family', ''], $rows, 'Nobody has retired.');
$rows = [];
foreach ($db->all('SELECT `w`.*, `c`.`cityname`, `u`.`username` FROM `v4_works` AS `w` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `w`.`city` LEFT JOIN `users` AS `u` ON `u`.`userid` = `w`.`founder` ORDER BY `w`.`city`, `w`.`site`') as $w) {
    $rows[] = [e((string)$w['name']) . '<br>' . e((string)$w['cityname']), staff_who($w['founder'], $w['username']), money_formatter((int)$w['total']), $w['state'] === 'open' ? ((int)$w['shut'] ? 'Shut' : 'Open') : 'Stage ' . (int)$w['stage'] . ', ' . ($w['state'] === 'raising' ? 'raising money' : 'being built'),
        play_form('staff_legacy.php', 'legacy', "<input type='text' name='name' maxlength='20' placeholder='New name' aria-label='New name for the " . e((string)$w['name']) . "' required /><button class='ghost'>Rename</button>", ['do' => 'name', 'id' => $w['id']], 'staff-row-form', $token)
        . $sure('Take down, return all', ['do' => 'remove', 'id' => $w['id']])];
}
echo '<h4>Great works</h4>' . staff_table(['Work', 'Begun by', 'Paid in', 'Now', ''], $rows, 'Nothing has been started.');
$rows = [];
foreach ($db->all('SELECT `g`.*, `w`.`name`, `u`.`username` FROM `v4_work_gifts` AS `g` INNER JOIN `v4_works` AS `w` ON `w`.`id` = `g`.`work` LEFT JOIN `users` AS `u` ON `u`.`userid` = `g`.`userid`' . ($f > 0 ? ' WHERE `g`.`userid` = ?' : '') . ' ORDER BY `g`.`id` DESC LIMIT 50', $f > 0 ? [$f] : []) as $g) {
    $rows[] = [date('j M, H:i', (int)$g['at']), staff_who($g['userid'], $g['username']), e((string)$g['name']), money_formatter((int)$g['amount']) . ((int)$g['stage'] === 0 ? ', upkeep' : ['shift' => ', as a shift', 'goods' => ', in materials'][$g['kind']] ?? ''), (int)$g['gone'] ? 'Returned' : staff_button('staff_legacy.php', 'legacy', $g['kind'] === 'shift' ? 'Cross it out' : 'Return it', ['do' => 'refund', 'id' => $g['id']], 'ghost', $token)];
}
echo '<h4>Payments</h4>' . staff_table(['When', 'Who', 'Towards', 'How much', ''], $rows, 'Nobody has paid anything.');
$h->endpage();
