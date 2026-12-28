<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/**
 * Staff: players' accounts. Creating, editing and deleting them, their inventory, credits, reports.
 * Every action asks for its own permission each time it is requested, and an account that holds a permission the
 * member of staff does not (an administrator, seen from any lower role) cannot be touched: staff_may_touch().
 */
global $db, $h, $userid, $ir;
require_once('sglobals.php');

/** How long the same mass payment, or the same credit to one player, is refused for, in seconds. */
const MCC_MASS_PAY_AGAIN = 600;
const MCC_CREDIT_AGAIN   = 20;
/** The most a balance column can hold. */
const MCC_INT_MAX = 2147483647;

/**
 * What can be edited on a player: column => [label, kind, smallest value]. The kinds: 'name', 'text', 'long', 'int',
 * 'stat' (a decimal in userstats) and 'house'. bankmoney and cybermoney are -1 while the account is not open.
 */
const MCC_USER_FIELDS = [
    'username' => ['Username', 'name'], 'login_name' => ['Login name', 'name'], 'duties' => ['Duties', 'text'], 'staffnotes' => ['Staff notes', 'long'],
    'level' => ['Level', 'int', 1], 'money' => ['Money', 'int', 0], 'bankmoney' => ['Bank (-1: no account)', 'int', -1], 'cybermoney' => ['Cyber Bank (-1: no account)', 'int', -1],
    'crystals' => ['Gold', 'int', 0], 'maxwill' => ['House', 'house'],
    'strength' => ['Strength', 'stat'], 'agility' => ['Agility', 'stat'], 'guard' => ['Guard', 'stat'], 'labour' => ['Labour', 'stat'], 'IQ' => ['IQ', 'stat'],
    'mailban' => ['Mail ban, days', 'int', 0], 'mb_reason' => ['Mail ban reason', 'text'], 'forumban' => ['Forum ban, days', 'int', 0], 'fb_reason' => ['Forum ban reason', 'text'],
    'hospital' => ['Hospital, minutes', 'int', 0], 'hospreason' => ['Hospital reason', 'text'], 'jail' => ['Jail, minutes', 'int', 0], 'jail_reason' => ['Jail reason', 'text'],
];
const MCC_USER_GROUPS = ['Who they are' => 'username', 'What they have' => 'level', 'Stats' => 'strength', 'Bans, hospital and jail' => 'mailban'];

switch ($_GET['action'] ?? '') {
    case 'newuser':
    case 'newusersub':
        new_user();
        break;
    case 'edituser':
        edit_user_begin();
        break;
    case 'edituserform':
        edit_user_form();
        break;
    case 'editusersub':
        edit_user_sub();
        break;
    case 'invbeg':
        inv_user_begin();
        break;
    case 'invuser':
        inv_user_view();
        break;
    case 'deleinv':
        inv_delete();
        break;
    case 'creditform':
    case 'creditsub':
        credit_user();
        break;
    case 'masscredit':
    case 'masscreditsub':
        mass_credit();
        break;
    case 'reportsview':
        reports_view();
        break;
    case 'repclear':
        report_clear();
        break;
    case 'deluser':
        deluser();
        break;
    case 'forcelogout':
        forcelogout();
        break;
    default:
        page_stop('No such page', 'Pick something from the staff panel.', 'help', 'staff.php', 'Staff panel');
}

/** Whether a name is taken by another account. Call it inside names_locked(). */
function name_taken(string $column, string $name, int $except = 0): bool
{
    global $db;
    return (int)$db->value("SELECT COUNT(*) FROM `users` WHERE `{$column}` = ? AND `userid` != ?", [$name, $except]) > 0;
}

function name_ok(string $name): bool
{
    return strlen($name) >= 3 && strlen($name) < 32 && preg_match(MCC_NAME_RULE, $name) === 1;
}

function new_user(): void
{
    staff_need('manage_users');
    $said = '';
    $done = false;
    if (staff_sent('staff_newuser', $said)) {
        $said = new_user_create($done);
    }
    // after a refusal the form comes back as it was typed; after a success it comes back empty
    $was  = fn (string $k, string $default = '') => !$done && isset($_POST[$k]) ? in_str($k, 255, '', $_POST) : $default;
    $form = '<h4>Account</h4>'
        . staff_field('Username', 'username', $was('username'), 'text', '3 to 31 letters, digits, underscores and single spaces')
        . staff_field('Login name', 'login_name', $was('login_name'))
        . staff_field('Email', 'email', $was('email'), 'email')
        . staff_field('Password', 'userpass', '', 'password', 'Up to 32 characters')
        . staff_select('Type', 'user_level', ['1' => 'Regular member', '0' => 'NPC'], $was('user_level', '1'))
        . staff_select('Gender', 'gender', ['Male' => 'Male', 'Female' => 'Female'], $was('gender', 'Male'))
        . '<h4>Start with</h4>';
    foreach (['level' => ['Level', 1], 'money' => ['Money', 100], 'crystals' => ['Gold', 0], 'donatordays' => ['Donator days', 0], 'strength' => ['Strength', 10],
        'agility' => ['Agility', 10], 'guard' => ['Guard', 10], 'labour' => ['Labour', 10], 'iq' => ['IQ', 10]] as $k => [$label, $default]) {
        $form .= staff_field($label, $k, $was($k, (string)$default), 'number');
    }
    echo staff_page_head('New player', 'Make an account by hand, for a person or an NPC.') . $said . staff_form('staff_users.php?action=newusersub', 'staff_newuser', $form, 'Create the account');
}

function new_user_create(bool &$done): string
{
    global $db;
    $email = in_str('email', 255, '', $_POST);
    $pass  = is_string($_POST['userpass'] ?? null) ? $_POST['userpass'] : '';
    $name  = in_str('username', 64, '', $_POST);
    $login = in_str('login_name', 64, '', $_POST);
    $type  = in_choice('user_level', ['0', '1'], '', $_POST);
    $n     = fn (string $k, int $default, int $max = MCC_INT_MAX) => min($max, in_int($k, $default, $_POST));
    $level = $n('level', 1, 1000000);
    if (!name_ok($name) || !name_ok($login)) {
        return staff_error('The username and login name must be 3 to 31 letters, digits, underscores and single spaces.');
    }
    if ($pass === '' || strlen($pass) > 32) {
        return staff_error('Give a password of up to 32 characters.');
    }
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || $type === '' || $level < 1) {
        return staff_error('Fill in the email, the type and a level of 1 or more.');
    }
    // more than anybody starts with is a gift like any other. A level is one too: the medals for it pay money and gold. So is what others have to train for
    $strong = max(array_map(fn (string $k): int => $n($k, 10), ['strength', 'agility', 'guard', 'labour', 'iq'])) > 10;
    if (($n('money', 100) > 100 || $n('crystals', 0) > 0 || $n('donatordays', 0) > 0 || $level > 1 || $strong) && ($why = staff_limited()) !== '') {
        return staff_error($why);
    }
    $salt = generate_pass_salt();
    $id = names_locked(fn () => name_taken('username', $name) || name_taken('login_name', $login) ? 0 : $db->transaction(function () use ($db, $name, $login, $pass, $salt, $type, $level, $email, $n) {
        $energy = 10 + $level * 2;
        $brave  = 3 + $level * 2;
        $hp     = 50 + $level * 50;
        $id = $db->insert('users', ['username' => $name, 'login_name' => $login, 'userpass' => encode_password($pass, $salt), 'pass_salt' => $salt, 'email' => $email,
            'level' => $level, 'money' => $n('money', 100), 'crystals' => $n('crystals', 0), 'donatordays' => $n('donatordays', 0), 'user_level' => (int)$type,
            'energy' => $energy, 'maxenergy' => $energy, 'will' => 100, 'maxwill' => 100, 'brave' => $brave, 'maxbrave' => $brave, 'hp' => $hp, 'maxhp' => $hp,
            'location' => 1, 'gender' => in_choice('gender', ['Male', 'Female'], 'Male', $_POST), 'signedup' => time(), 'bankmoney' => -1,
            'display_pic' => '', 'staffnotes' => '', 'voted' => '', 'user_notepad' => '']);
        $db->insert('userstats', ['userid' => $id, 'strength' => $n('strength', 10), 'agility' => $n('agility', 10), 'guard' => $n('guard', 10), 'labour' => $n('labour', 10), 'IQ' => $n('iq', 10)]);
        ledger_add($id, 'money', $n('money', 100), 'account made by staff');
        ledger_add($id, 'crystals', $n('crystals', 0), 'account made by staff');
        return $id;
    }));
    if (!$id) {
        return staff_error('That username or login name is already in use.');
    }
    staff_log("Created user {$name} [{$id}]");
    $done = true;
    return staff_done("{$name} [{$id}] created.");
}

function edit_user_begin(string $said = ''): void
{
    staff_need('manage_users');
    echo staff_page_head('Edit a player', 'Find the account to change.') . $said
        . staff_form('staff_users.php?action=edituserform', 'staff_edituser1', staff_user_field('Player', 'user', in_int('XID', 0, $_GET)), 'Open the account');
}

/** The account as the form shows it: every editable column as text. Null when there is no such player. */
function user_fields(int $id, bool $lock = false): ?array
{
    global $db;
    $cols = '`' . implode('`, `', array_keys(MCC_USER_FIELDS)) . '`';
    $row  = $db->row("SELECT {$cols}, `will` FROM `users` AS `u` INNER JOIN `userstats` AS `us` ON `u`.`userid` = `us`.`userid` WHERE `u`.`userid` = ?" . ($lock ? ' FOR UPDATE' : ''), [$id]);
    return $row === null ? null : array_map(fn ($v) => user_plain((string)$v), $row);
}

/** Line endings and the spaces at the ends are not a change: browsers alter both. */
function user_plain(string $text): string
{
    return trim(str_replace(["\r\n", "\r"], "\n", $text));
}

function edit_user_form(string $said = '', int $id = 0): void
{
    global $db;
    staff_need('manage_users');
    if ($id === 0) {
        // the player's file links straight here; only looking, so no token
        $target = $_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['u']) ? $db->row('SELECT `userid` FROM `users` WHERE `userid` = ?', [in_int('u', 0, $_GET)]) : (staff_sent('staff_edituser1', $said) ? staff_user() : null);
        if ($target === null || !staff_may_touch((int)$target['userid'])) {
            edit_user_begin($said ?: staff_error($target === null ? 'There is no such player.' : 'That account holds a staff role above yours.'));
            return;
        }
        $id = (int)$target['userid'];
    }
    $now    = user_fields($id);
    $form   = '';
    $hidden = ['userid' => $id];
    if ($now === null) {
        edit_user_begin(staff_error('There is no such player.'));
        return;
    }
    foreach (MCC_USER_FIELDS as $col => $f) {
        if ($title = array_search($col, MCC_USER_GROUPS, true)) {
            $form .= '<h4>' . e($title) . '</h4>';
        }
        // what was on the form when it was opened goes with it, so only what the staff member changed is written
        $hidden["was_{$col}"] = $now[$col];
        $form .= match ($f[1]) {
            'house' => staff_select($f[0], $col, user_houses($now[$col]), $now[$col]),
            'long' => staff_field($f[0], $col, $now[$col], 'textarea'),
            'int' => staff_field($f[0], $col, $now[$col], 'number'),
            default => staff_field($f[0], $col, $now[$col]),
        };
    }
    $file = staff_file($id);
    echo ($file !== null ? staff_file_head($file, 'edit') : '') . staff_page_head("Editing {$now['username']} [{$id}]", 'Only the boxes you change are saved. Changing the level refills energy, brave and health to match it.') . $said
        . staff_form('staff_users.php?action=editusersub', 'staff_edituser2', $form, 'Save the changes', $hidden)
        . "<p><a href='viewuser.php?u={$id}'>See the profile</a> &middot; <a href='staff_users.php?action=edituser'>Edit somebody else</a></p>";
}

function user_houses(string $now): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `hWILL`, `hNAME` FROM `houses` ORDER BY `hWILL`') as $r) {
        if ((int)$r['hWILL'] === MCC_ROCK_WILL && (int)$now !== MCC_ROCK_WILL) {
            continue;                                    // it is taken, never given
        }
        $out[$r['hWILL']] = "{$r['hNAME']} ({$r['hWILL']} will)";
    }
    return isset($out[$now]) ? $out : [$now => "{$now} will (no such house)"] + $out;
}

function edit_user_sub(): void
{
    staff_need('manage_users');
    $said = '';
    $id   = in_int('userid', 0, $_POST);
    if (staff_sent('staff_edituser2', $said)) {
        $said = $id > 0 && staff_may_touch($id) ? edit_user_save($id) : staff_error('That account holds a staff role above yours, or does not exist.');
    }
    if ($id > 0 && staff_may_touch($id)) {
        edit_user_form($said, $id);
    } else {
        edit_user_begin($said);
    }
}

/** What a posted value becomes, or null when it will not do. */
function edit_user_value(string $col, string $typed): string|int|float|null
{
    global $db;
    $f = MCC_USER_FIELDS[$col];
    switch ($f[1]) {
        case 'name':
            return name_ok($typed) ? $typed : null;
        case 'text':
            return strlen($typed) <= 255 ? strip_tags($typed) : null;
        case 'long':
            return strlen($typed) <= 5000 ? strip_tags($typed) : null;
        case 'stat':
            return is_numeric($typed) && (float)$typed >= 0 && (float)$typed <= 1e15 ? (float)$typed : null;
        case 'house':
            return ctype_digit($typed) && (int)$db->value('SELECT COUNT(*) FROM `houses` WHERE `hWILL` = ?', [(int)$typed]) > 0 ? (int)$typed : null;
        default:
            // a balance can be bigger than the other numbers (engine/schema/448-purses.php)
            $most = $col === 'level' ? 1000000 : (in_array($col, MCC_WALLETS, true) ? 10 ** 15 : MCC_INT_MAX);
            return preg_match('/^-?\d{1,16}$/', $typed) && (int)$typed >= $f[2] && (int)$typed <= $most ? (int)$typed : null;
    }
}

/**
 * Save an edit. A box that still holds what it held when the form was opened is left alone, so money spent or stats
 * trained in the meantime are kept. A box that was changed, but whose value in the game has moved since, stops the
 * whole edit: the staff member decided on an old figure and should look again.
 */
function edit_user_save(int $id): string
{
    global $db, $userid;
    return names_locked(fn () => $db->transaction(function () use ($db, $userid, $id): string {
        $now = user_fields($id, true);
        if ($now === null) {
            return staff_error('There is no such player.');
        }
        $set = [];
        $bans = ['mailban' => ['mailban', 'mail'], 'mb_reason' => ['mailban', 'mail'], 'forumban' => ['forumban', 'forum'], 'fb_reason' => ['forumban', 'forum']];
        foreach (MCC_USER_FIELDS as $col => $f) {
            if (!is_string($_POST[$col] ?? null)) {
                continue;
            }
            $typed = user_plain($_POST[$col]);
            $was   = is_string($_POST["was_{$col}"] ?? null) ? user_plain($_POST["was_{$col}"]) : $now[$col];
            if ($typed === $was || $typed === $now[$col]) {
                continue;
            }
            if ($now[$col] !== $was) {
                return staff_error("{$f[0]} changed in the game while you were editing. The form now shows the new figure.");
            }
            $value = edit_user_value($col, $typed);
            if ($value === null) {
                return staff_error("{$f[0]}: that value will not do.");
            }
            if ($f[1] === 'name' && cast_is($id)) {
                return staff_error("{$f[0]}: they are one of the Twelve, and go by the name they came with. Without the mark they would pass for a person.");
            }
            if ($f[1] === 'name' && name_taken($col, (string)$value, $id)) {
                return staff_error("{$f[0]}: that name is in use, choose another.");
            }
            // a house sells for its price, the medals for a level pay money and gold, and stats win fights and open posts
            if ((in_array($col, [...MCC_WALLETS, 'maxwill', 'level'], true) || $f[1] === 'stat') && (float)$value > (float)$now[$col] && ($why = staff_limited()) !== '') {
                return staff_error($why);
            }
            if (isset($bans[$col])) {
                [$ban, $kind] = $bans[$col];
                if (!staff_can('manage_punishments')) {
                    return staff_error("{$f[0]}: your role does not cover that.");
                }
                // as on the page that lifts one: only whoever gave it, or somebody above them
                if ((int)$now[$ban] > 0 && ($col !== $ban || (int)$value < (int)$now[$ban]) && ($why = pardon_wrong($kind, $id)) !== '') {
                    return staff_error("{$f[0]}: {$why}");
                }
            }
            // letting somebody out is anybody's who edits players. Putting them in, or for longer, is a punishment
            $longer = in_array($col, ['jail', 'hospital'], true) && (int)$value > (int)$now[$col];
            if ($longer && !staff_can('manage_punishments')) {
                return staff_error("{$f[0]}: your role does not cover that.");
            }
            $most = in_array($col, ['mailban', 'forumban'], true) ? staff_limit('max_ban') : ($longer ? staff_limit('max_jail') : null);
            if ($most !== null && (int)$value > max($most * ($longer ? 1440 : 1), (int)$now[$col])) {
                return staff_error("{$f[0]}: your rank can give {$most} days at most.");
            }
            $set[$col] = $value;
        }
        if (!$set) {
            return staff_error('You did not change any of the boxes.');
        }
        $log   = [];
        $users = $stats = [];
        foreach ($set as $col => $value) {
            MCC_USER_FIELDS[$col][1] === 'stat' ? $stats[$col] = $value : $users[$col] = $value;
            $log[] = $col === 'staffnotes' ? 'staffnotes' : "{$col} {$now[$col]} -> {$value}";
        }
        if (isset($set['level'])) {
            $energy = 10 + $set['level'] * 2;
            $brave  = 3 + $set['level'] * 2;
            $hp     = 50 + $set['level'] * 50;
            $users += ['energy' => $energy, 'maxenergy' => $energy, 'brave' => $brave, 'maxbrave' => $brave, 'hp' => $hp, 'maxhp' => $hp];
        }
        if (isset($set['maxwill']) && (int)$now['will'] > $set['maxwill']) {
            $users['will'] = $set['maxwill'];
        }
        foreach (['users' => $users, 'userstats' => $stats] as $table => $cols) {
            if ($cols) {
                $db->exec("UPDATE `{$table}` SET " . implode(', ', array_map(fn ($c) => "`{$c}` = ?", array_keys($cols))) . ' WHERE `userid` = ?', [...array_values($cols), $id]);
            }
        }
        isset($set['username']) && name_was($id, (string)$now['username']);
        foreach (MCC_WALLETS as $w) {
            if (isset($set[$w])) {
                ledger_add($id, $w, max(0, $set[$w]) - max(0, (int)$now[$w]), 'edited by staff');
            }
        }
        // a ban lifted or made longer here is on the record too
        foreach (['mailban' => 'mb_reason', 'forumban' => 'fb_reason'] as $col => $because) {
            if (isset($set[$col]) && $set[$col] === 0) {
                $db->exec('UPDATE `v4_staff_acts` SET `undone` = ?, `undone_by` = ? WHERE `target` = ? AND `kind` = ? AND `undone` = 0', [time(), $userid, $id, $bans[$col][1]]);
            } elseif (isset($set[$col]) && $set[$col] > (int)$now[$col]) {
                $db->insert('v4_staff_acts', ['by' => (int)$userid, 'target' => $id, 'kind' => $bans[$col][1], 'amount' => $set[$col], 'reason' => text_cut((string)($set[$because] ?? $now[$because]), MCC_STAFF_REASON), 'at' => time()]);
            }
        }
        // the log line is short: long edits take several, so nothing changed goes unrecorded
        foreach (array_chunk($log, 3) as $part) {
            staff_log("Edited user {$now['username']} [{$id}]: " . implode(', ', $part));
        }
        return staff_done('Saved: ' . strtolower(implode(', ', array_map(fn ($c) => MCC_USER_FIELDS[$c][0], array_keys($set)))) . '.');
    })) ?? staff_error('The game is busy. Try again.');
}

function deluser(): void
{
    global $db, $userid;
    staff_need('manage_users');
    $said = '';
    $step = in_int('step', 1, $_GET);
    // user 1 is the game's owner, and nobody deletes themselves
    $check = function (?array $t) use ($userid): string {
        if ($t === null || (int)$t['userid'] === 1 || (int)$t['userid'] === (int)$userid) {
            return 'You cannot delete that player.';
        }
        return staff_may_touch((int)$t['userid']) ? '' : 'That account holds a staff role above yours.';
    };
    if ($step === 2 && staff_sent('staff_deluser1', $said)) {
        $target = staff_user();
        if (($why = $check($target)) === '') {
            echo staff_page_head("Delete {$target['username']} [{$target['userid']}]?", 'Their account, stats and inventory go for good. There is no undo.' . (cast_is((int)$target['userid']) ? ' They are one of the Twelve: while those are switched on somebody new comes under the same name, on level 1. To have one gone, send them away on the page of the Twelve.' : ''))
                . staff_form('staff_users.php?action=deluser&step=3', 'staff_deluser2', '', "Delete {$target['username']}", ['userid' => $target['userid'], 'yesorno' => 'Yes'], 'danger')
                . "<p><a href='staff_users.php?action=deluser'>No, keep them</a></p>";
            return;
        }
        $said = staff_error($why);
    } elseif ($step === 3 && staff_sent('staff_deluser2', $said)) {
        $target = staff_user('userid');
        $why    = in_str('yesorno', 5, '', $_POST) === 'Yes' ? $check($target) : 'The player was not deleted.';
        if ($why === '') {
            $id = (int)$target['userid'];
            $gone = $db->transaction(function () use ($db, $id): bool {
                marriage_gone($id);                       // first, while there is still a home to leave
                if ($db->exec('DELETE FROM `users` WHERE `userid` = ?', [$id]) !== 1) {
                    return false;
                }
                // the roles go too: a row left behind would make the next holder of this number staff
                foreach (['userstats' => 'userid', 'inventory' => 'inv_userid', 'fedjail' => 'fed_userid', 'users_roles' => 'userid'] as $table => $col) {
                    $db->run("DELETE FROM `{$table}` WHERE `{$col}` = ?", [$id]);
                }
                tables_call_forget($id);
                notebook_forget($id);
                mate_gone($id);
                foreach (['v4_showroom_plates', 'v4_showroom_list'] as $table) {            // what nobody else could have while they had it
                    $db->run("DELETE FROM `{$table}` WHERE `userid` = ?", [$id]);
                }
                door_forget($id);
                king_forget($id);
                among_forget($id);
                cast_forget($id);
                return true;
            });
            if ($gone) {
                staff_log("Deleted user {$target['username']} [{$id}]");
            }
            $said = $gone ? staff_done("{$target['username']} deleted.") : staff_error('That player is already gone.');
        } else {
            $said = staff_error($why);
        }
    }
    echo staff_page_head('Delete a player', 'You are asked once more before anything happens.') . $said
        . staff_form('staff_users.php?action=deluser&step=2', 'staff_deluser1', staff_user_field('Player', 'user', in_int('XID', 0, $_GET)), 'Find this player');
}

function inv_user_begin(string $said = ''): void
{
    staff_need('view_user_inventory');
    echo staff_page_head('A player\'s inventory', 'Looking is recorded in the staff log.') . $said
        . staff_form('staff_users.php?action=invuser', 'staff_viewinv', staff_user_field(), 'Open the inventory');
}

function inv_user_view(): void
{
    staff_need('view_user_inventory');
    $said   = '';
    $target = staff_sent('staff_viewinv', $said) ? staff_user() : null;
    if ($target === null) {
        inv_user_begin($said ?: staff_error('There is no such player.'));
        return;
    }
    if (staff_private((int)$target['userid'])) {
        inv_user_begin(staff_error('That player stands level with you or higher.'));
        return;
    }
    staff_log("Viewed user {$target['username']} [{$target['userid']}] inventory");
    inv_list($target);
}

function inv_list(array $target, string $said = ''): void
{
    global $db;
    $may   = staff_can('manage_users') && staff_may_touch((int)$target['userid']);
    $token = $may ? request_csrf_code('staff_deleinv') : '';
    $rows  = [];
    foreach ($db->all('SELECT `inv_qty`, `inv_id`, `itmname`, `itmsellprice` FROM `inventory` AS `iv` INNER JOIN `items` AS `i` ON `iv`.`inv_itemid` = `i`.`itmid` WHERE `iv`.`inv_userid` = ? ORDER BY `itmname`',
        [(int)$target['userid']]) as $i) {
        $rows[] = [staff_text($i['itmname']) . ($i['inv_qty'] > 1 ? ' &times;' . number_format((int)$i['inv_qty']) : ''), money_formatter((int)$i['itmsellprice']),
            money_formatter((int)($i['itmsellprice'] * $i['inv_qty'])), $may ? staff_button('staff_users.php?action=deleinv', 'staff_deleinv', 'Delete', ['ID' => $i['inv_id']], 'danger', $token) : ''];
    }
    echo staff_page_head("{$target['username']}'s inventory") . $said . staff_table(['Item', 'Sells for', 'In total', ''], $rows, 'They are carrying nothing.')
        . "<p><a href='staff_users.php?action=invbeg'>Look at somebody else's</a></p>";
}

function inv_delete(): void
{
    global $db;
    // v2 asked for a permission here that has never existed, so nobody could delete anything
    staff_need('manage_users');
    $said = '';
    if (!staff_sent('staff_deleinv', $said)) {
        inv_user_begin($said ?: staff_error('Open an inventory first.'));
        return;
    }
    $row = $db->row('SELECT `inv_id`, `inv_qty`, `inv_userid`, `itmname`, `username` FROM `inventory` AS `iv` LEFT JOIN `items` AS `i` ON `i`.`itmid` = `iv`.`inv_itemid`
                     LEFT JOIN `users` AS `u` ON `u`.`userid` = `iv`.`inv_userid` WHERE `inv_id` = ?', [in_int('ID', 0, $_POST)]);
    if ($row === null || !staff_may_touch((int)$row['inv_userid'])) {
        inv_user_begin(staff_error($row === null ? 'That item is already gone.' : 'That account holds a staff role above yours.'));
        return;
    }
    if ($db->exec('DELETE FROM `inventory` WHERE `inv_id` = ?', [(int)$row['inv_id']]) === 1) {
        staff_log("Deleted {$row['inv_qty']} x {$row['itmname']} (inventory ID {$row['inv_id']}) from {$row['username']} [{$row['inv_userid']}]");
        $said = staff_done("{$row['itmname']} deleted from the inventory.");
    }
    inv_list(['userid' => $row['inv_userid'], 'username' => (string)$row['username']], $said);
}

function credit_user(): void
{
    global $db;
    staff_need('credit_user');
    $said = '';
    if (staff_sent('staff_credituser', $said)) {
        $target   = staff_user();
        $money    = in_int('money', 0, $_POST);
        $crystals = in_int('crystals', 0, $_POST);
        if ($target === null || ($money === 0 && $crystals === 0) || max($money, $crystals) > MCC_INT_MAX) {
            $said = staff_error($target === null ? 'There is no such player.' : 'Give an amount of money or gold.');
        } elseif ((int)$target['userid'] === (int)$GLOBALS['userid'] && !check_access('administrator')) {
            $said = staff_error('You cannot do that to yourself.');
        } elseif (!staff_may_touch((int)$target['userid'])) {
            $said = staff_error('That player holds a staff role above yours.');
        } elseif (staff_limited() !== '') {
            // a rank with a limit: added up over the day, and what is over it is asked of somebody higher
            $why = $money > 0 && $crystals > 0 ? 'One thing at a time: money, or gold.' : staff_do($money > 0 ? 'money' : 'crystals', $target, max($money, $crystals), in_str('reason', 1000, '', $_POST));
            $said = $why === null ? staff_done("{$target['username']} [{$target['userid']}] was given " . ($money > 0 ? money_formatter($money) : number_format($crystals) . ' gold') . '.') : staff_error($why);
        } else {
            $id  = (int)$target['userid'];
            $why = $db->transaction(function () use ($db, $id, $money, $crystals): string {
                players_lock($id);
                if (!staff_once("credit:{$id}:{$money}:{$crystals}", MCC_CREDIT_AGAIN)) {
                    return 'That player was given exactly this a moment ago. Wait ' . MCC_CREDIT_AGAIN . ' seconds if you mean to do it twice.';
                }
                wallet_give($id, 'money', $money);
                wallet_give($id, 'crystals', $crystals);
                return '';
            });
            if ($why === '') {
                $what = money_formatter($money) . ' and ' . number_format($crystals) . ' gold';
                staff_log("Credited {$target['username']} [{$id}] {$what}");
                $said = staff_done("{$target['username']} [{$id}] was given {$what}.");
            } else {
                $said = staff_error($why);
            }
        }
    }
    echo staff_page_head('Credit a player', 'Money goes to their cash. It is in the ledger and the staff log.') . $said
        . staff_form('staff_users.php?action=creditsub', 'staff_credituser', staff_user_field('Player', 'user', in_int('XID', 0, $_GET)) . staff_field('Money', 'money', 0, 'number') . staff_field('Gold', 'crystals', 0, 'number') . (staff_limited() !== '' ? staff_field('Reason', 'reason', '', 'text', 'It goes in the staff log.') : ''), 'Give it');
}

function mass_credit(): void
{
    global $db;
    staff_need('credit_all_users');
    $said = '';
    if (staff_sent('staff_masscredit', $said)) {
        $money    = in_int('money', 0, $_POST);
        $crystals = in_int('crystals', 0, $_POST);
        if (($money === 0 && $crystals === 0) || max($money, $crystals) > MCC_INT_MAX) {
            $said = staff_error('Give an amount of money or gold.');
        } elseif (($why = staff_limited()) !== '') {
            $said = staff_error($why);
        } else {
            $paid = $db->transaction(function () use ($db, $money, $crystals): int {
                if (!staff_once("masscredit:{$money}:{$crystals}", MCC_MASS_PAY_AGAIN)) {
                    return 0;
                }
                $n = $db->exec('UPDATE `users` SET `money` = `money` + ?, `crystals` = `crystals` + ? WHERE `user_level` > 0', [$money, $crystals]);
                foreach (['money' => $money, 'crystals' => $crystals] as $wallet => $amount) {
                    if ($amount > 0) {
                        $db->run('INSERT INTO `v3_ledger` (`userid`, `wallet`, `delta`, `at`, `page`, `note`) SELECT `userid`, ?, ?, ?, ?, ? FROM `users` WHERE `user_level` > 0', [$wallet, $amount, time(), 'staff_users.php', 'mass payment']);
                    }
                }
                return $n;
            });
            if ($paid > 0) {
                $what = money_formatter($money) . ' and ' . number_format($crystals) . ' gold';
                staff_log("Credited all users {$what}");
                $said = play_outcome('win', 'All players credited', "Each got {$what}. Say why with <a href='staff.php?action=announce'>an announcement</a> or <a href='staff_special.php?action=massmailer'>a mass mail</a>.");
            } else {
                $said = staff_error('Everybody was given exactly this less than ' . MCC_MASS_PAY_AGAIN / 60 . ' minutes ago, so it was not paid again.');
            }
        }
    }
    echo staff_page_head('Mass payment', 'Every player gets this, at once. Residents do not. The same payment cannot be made twice in ' . MCC_MASS_PAY_AGAIN / 60 . ' minutes.') . $said
        . staff_form('staff_users.php?action=masscreditsub', 'staff_masscredit', staff_field('Money each', 'money', 0, 'number') . staff_field('Gold each', 'crystals', 0, 'number'), 'Pay everybody');
}

function reports_view(string $said = ''): void
{
    global $db;
    staff_need('manage_player_reports');
    $token = request_csrf_code('staff_clear_preport');
    $rows  = [];
    foreach ($db->all('SELECT `prID`, `prTEXT`, `prREPORTED`, `prREPORTER`, `u1`.`username` AS `reporter`, `u2`.`username` AS `offender` FROM `preports` AS `pr`
                       LEFT JOIN `users` AS `u1` ON `u1`.`userid` = `pr`.`prREPORTER` LEFT JOIN `users` AS `u2` ON `u2`.`userid` = `pr`.`prREPORTED` WHERE `pr`.`prSTATE` = \'open\' AND `pr`.`prREPORTED` <> ? ORDER BY `pr`.`prID` DESC LIMIT 200', [(int)$GLOBALS['userid']]) as $r) {
        $rows[] = [staff_who($r['prREPORTER'], $r['reporter']), staff_who($r['prREPORTED'], $r['offender']), staff_text($r['prTEXT'], true),
            staff_button('staff_users.php?action=repclear', 'staff_clear_preport', 'Clear', ['ID' => $r['prID']], 'ghost', $token)];
    }
    echo staff_page_head('Player reports', 'Newest first. Clear one when nothing has to be done about it. It stays in the player\'s file, and whoever sent it is told. To do something about it, open the <a href="staff_queue.php?kind=report">desk</a>.') . $said . staff_table(['From', 'About', 'What they said', ''], $rows, 'No reports waiting.');
}

function report_clear(): void
{
    global $db;
    staff_need('manage_player_reports');
    $said = '';
    if (staff_sent('staff_clear_preport', $said)) {
        $id = in_int('ID', 0, $_POST);
        $r  = $db->row('SELECT `prREPORTED`, `prREPORTER` FROM `preports` WHERE `prID` = ? AND `prSTATE` = \'open\'', [$id]);
        if ($r !== null && (int)$r['prREPORTED'] === (int)$GLOBALS['userid'] && !check_access('administrator')) {
            $said = staff_error('That report is about you. Somebody else has to look at it.');
        } elseif ($r !== null && $db->transaction(fn (): array => proof_close((int)$r['prREPORTED'], $id, 'closed', 0, $id))) {
            staff_log("Cleared player report ID {$id}");
            $said = staff_done('Report cleared. It is kept in their file.');
        } else {
            $said = staff_error('That report is already cleared.');
        }
    }
    reports_view($said);
}

function forcelogout(): void
{
    global $db;
    staff_need('manage_users');
    $said = '';
    if (staff_sent('staff_forcelogout', $said)) {
        $target = staff_user('userid');
        if ($target === null || !staff_may_touch((int)$target['userid'])) {
            $said = staff_error($target === null ? 'There is no such player.' : 'That account holds a staff role above yours.');
        } else {
            $db->exec('UPDATE `users` SET `force_logout` = 1 WHERE `userid` = ?', [(int)$target['userid']]);
            staff_log("Forced {$target['username']} [{$target['userid']}] to log out");
            $said = staff_done("{$target['username']} will be logged out the next time they load a page.");
        }
    }
    echo staff_page_head('Force a logout', 'They are sent to the login page the next time they load anything.') . $said
        . staff_form('staff_users.php?action=forcelogout', 'staff_forcelogout', staff_user_field('Player', 'userid'), 'Log them out');
}
$h->endpage();
