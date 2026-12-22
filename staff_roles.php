<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/**
 * Staff roles: what each may do, and who holds them.
 *
 * Making and changing roles needs manage_roles; giving and taking them needs manage_staff. On top of that nobody can
 * hand out what they do not have: a role can only be made, changed, removed, granted or revoked by somebody who holds
 * every permission in it. The game always keeps at least one administrator.
 */
global $db, $h, $userid;
require_once('sglobals.php');

match ($_GET['action'] ?? '') {
    'add' => role_edit(0),
    'edit' => role_edit(in_int('id', 0, $_GET)),
    'remove' => role_remove(in_int('id', 0, $_GET)),
    'grant' => role_grant(),
    'revoke' => role_revoke(),
    default => role_index(),
};

/** The permissions there are: the columns of staff_roles. */
function role_permissions(): array
{
    global $db;
    return once('role_permissions', fn () => array_values(array_diff(array_column($db->all('SHOW COLUMNS FROM `staff_roles`'), 'Field'), ['id', 'name'])));
}

function role_get(int $id): ?array
{
    global $db;
    return $db->row('SELECT * FROM `staff_roles` WHERE `id` = ?', [$id]);
}

/** Whether you hold everything in this list of permission => on. An administrator role counts as holding everything. */
function role_within_mine(array $role): bool
{
    global $userid;
    $mine = staff_permissions((int)$userid);
    if (isset($mine['administrator'])) {
        return true;
    }
    foreach (role_permissions() as $p) {
        if (!empty($role[$p]) && !isset($mine[$p])) {
            return false;
        }
    }
    return true;
}

/**
 * Change roles or who holds them. $work returns why not, or null when it is done. Changes are made one at a time, and
 * one that would leave the game with no administrator is undone.
 */
function role_change(callable $work): ?string
{
    global $db;
    try {
        return $db->transaction(function () use ($db, $work): ?string {
            $db->all('SELECT `id` FROM `staff_roles` FOR UPDATE');
            $why = $work();
            if ($why !== null) {
                throw new DomainException($why);
            }
            if ((int)$db->value('SELECT COUNT(*) FROM `users_roles` AS `ur` INNER JOIN `staff_roles` AS `r` ON `r`.`id` = `ur`.`staff_role` INNER JOIN `users` AS `u` ON `u`.`userid` = `ur`.`userid` WHERE `r`.`administrator` = 1') === 0) {
                throw new DomainException('That would leave the game with no administrator.');
            }
            return null;
        });
    } catch (DomainException $e) {
        return $e->getMessage();
    }
}

function role_words(string $permission): string
{
    return ucfirst(str_replace('_', ' ', $permission));
}

function role_index(string $said = ''): void
{
    global $db;
    staff_need('manage_roles');
    $holders = array_column($db->all('SELECT `staff_role`, COUNT(*) AS `n` FROM `users_roles` GROUP BY `staff_role`'), 'n', 'staff_role');
    $rows    = [];
    foreach ($db->all('SELECT * FROM `staff_roles` ORDER BY `id`') as $r) {
        $can    = array_map('role_words', array_filter(role_permissions(), fn ($p) => (int)$r[$p] === 1));
        $rows[] = ['<b>' . staff_text($r['name']) . '</b>', (int)$r['administrator'] === 1 ? 'Everything' : ($can ? e(implode(', ', $can)) : 'Nothing'), number_format((int)($holders[$r['id']] ?? 0)),
            role_within_mine($r) ? "<a class='btn ghost' href='staff_roles.php?action=edit&amp;id={$r['id']}'>Edit</a> <a class='btn ghost' href='staff_roles.php?action=remove&amp;id={$r['id']}'>Remove</a>" : 'Above your own role'];
    }
    echo staff_page_head('Staff roles', 'A role is a set of permissions. Somebody with several roles has all of their permissions.') . $said
        . "<p><a class='btn' href='staff_roles.php?action=add'>New role</a></p>" . staff_table(['Role', 'May', 'Held by', ''], $rows, 'There are no roles.');
}

function role_edit(int $id): void
{
    global $db;
    staff_need('manage_roles');
    $said = '';
    $role = $id > 0 ? role_get($id) : [];
    if ($role === null || (($_GET['action'] ?? '') === 'edit' && $id === 0)) {
        role_index(staff_error('Choose a role to edit.'));
        return;
    }
    if (staff_sent('staff_role_edit', $said)) {
        $name = strip_tags(in_str('name', 60, '', $_POST));
        $new  = [];
        foreach (role_permissions() as $p) {
            $new[$p] = empty($_POST[$p]) ? 0 : 1;
        }
        $why = $name === '' ? 'Give the role a name.' : role_change(function () use ($db, $id, $name, $new): ?string {
            $old = $id > 0 ? role_get($id) : [];
            if ($old === null) {
                return 'That role is gone.';
            }
            if (!role_within_mine($old) || !role_within_mine($new)) {
                return 'You can only make or change roles whose permissions you hold yourself.';
            }
            if ((int)$db->value('SELECT COUNT(*) FROM `staff_roles` WHERE LOWER(`name`) = LOWER(?) AND `id` != ?', [$name, $id]) > 0) {
                return 'Another role has that name.';
            }
            if ($id === 0) {
                $db->insert('staff_roles', ['name' => $name] + $new);
                staff_log("Added the staff role: {$name} (" . (implode(', ', array_keys(array_filter($new))) ?: 'nothing') . ')');
                return null;
            }
            $db->exec('UPDATE `staff_roles` SET `name` = ?, ' . implode(', ', array_map(fn ($p) => "`{$p}` = ?", array_keys($new))) . ' WHERE `id` = ?', [$name, ...array_values($new), $id]);
            $diff = [];
            foreach ($new as $p => $on) {
                if ($on !== (int)$old[$p]) {
                    $diff[] = ($on ? '+' : '-') . $p;
                }
            }
            staff_log("Edited the staff role: {$name} (" . (implode(', ', $diff) ?: 'name only') . ')');
            return null;
        });
        if ($why === null) {
            role_index(staff_done($id === 0 ? "{$name} added." : "{$name} saved."));
            return;
        }
        $said = staff_error($why);
        $role = ['name' => $name] + $new;
    }
    $boxes = '';
    $mine  = staff_permissions((int)$GLOBALS['userid']);
    foreach (role_permissions() as $p) {
        if (isset($mine[$p]) || !empty($role[$p])) {
            $boxes .= staff_field(role_words($p), $p, !empty($role[$p]), 'checkbox', $p === 'administrator' ? 'Everything below, and everything added later' : '');
        }
    }
    echo staff_page_head($id > 0 ? "Edit {$role['name']}" : 'New role', $id > 0 ? 'Everybody who holds it is affected at once.' : '') . $said
        . staff_form($id > 0 ? "staff_roles.php?action=edit&id={$id}" : 'staff_roles.php?action=add', 'staff_role_edit', staff_field('Name', 'name', $role['name'] ?? '') . '<h4>May</h4>' . $boxes, $id > 0 ? 'Save the role' : 'Add the role');
}

function role_remove(int $id): void
{
    global $db;
    staff_need('manage_roles');
    $said = '';
    $role = role_get($id);
    if ($role === null) {
        role_index(staff_error('Choose a role to remove.'));
        return;
    }
    if (staff_sent('staff_role_remove', $said)) {
        $why = empty($_POST['confirm']) ? 'Tick the box to confirm.' : role_change(function () use ($db, $id, $role): ?string {
            if (!role_within_mine($role)) {
                return 'You can only remove roles whose permissions you hold yourself.';
            }
            $db->run('DELETE FROM `users_roles` WHERE `staff_role` = ?', [$id]);
            if ($db->exec('DELETE FROM `staff_roles` WHERE `id` = ?', [$id]) !== 1) {
                return 'That role is already gone.';
            }
            staff_log("Deleted the staff role: {$role['name']}");
            return null;
        });
        if ($why === null) {
            role_index(staff_done("{$role['name']} removed."));
            return;
        }
        $said = staff_error($why);
    }
    echo staff_page_head("Remove {$role['name']}?", 'Everybody who holds it loses it.') . $said
        . staff_form("staff_roles.php?action=remove&id={$id}", 'staff_role_remove', staff_field("Yes, remove {$role['name']}", 'confirm', false, 'checkbox'), 'Remove the role', [], 'danger')
        . "<p><a href='staff_roles.php'>No, keep it</a></p>";
}

function role_grant(): void
{
    global $db;
    staff_need('manage_staff');
    $said = '';
    if (staff_sent('staff_role_grant', $said)) {
        $target = staff_user();
        $role   = role_get(in_int('role', 0, $_POST));
        $why    = $target === null ? 'There is no such player.' : ($role === null ? 'There is no such role.' : role_change(function () use ($db, $target, $role): ?string {
            $id = (int)$target['userid'];
            if (!role_within_mine($role)) {
                return 'You can only grant roles whose permissions you hold yourself.';
            }
            if ((int)$db->value('SELECT COUNT(*) FROM `users_roles` WHERE `userid` = ? AND `staff_role` = ?', [$id, (int)$role['id']]) > 0) {
                return "{$target['username']} already has the {$role['name']} role.";
            }
            $db->insert('users_roles', ['userid' => $id, 'staff_role' => (int)$role['id']]);
            staff_log("Granted staff role {$role['name']} to {$target['username']} [{$id}]");
            return null;
        }));
        $said = $why === null ? staff_done("{$target['username']} [{$target['userid']}] now has the {$role['name']} role.") : staff_error($why);
    }
    $roles = [];
    foreach ($db->all('SELECT * FROM `staff_roles` ORDER BY `id`') as $r) {
        if (role_within_mine($r)) {
            $roles[$r['id']] = $r['name'];
        }
    }
    echo staff_page_head('Grant a role', 'You can give any role that holds no more than your own.') . $said
        . staff_form('staff_roles.php?action=grant', 'staff_role_grant', staff_user_field() . staff_select('Role', 'role', $roles), 'Grant it') . "<p><a href='staff_roles.php?action=revoke'>Who holds what now</a></p>";
}

function role_revoke(): void
{
    global $db;
    staff_need('manage_staff');
    $said = '';
    if (staff_sent('staff_role_revoke', $said)) {
        // a role can outlive the account that held it, and must still be removable
        $target = staff_user() ?? (in_int('user', 0, $_POST) > 0 ? ['userid' => in_int('user', 0, $_POST), 'username' => 'Deleted player'] : null);
        $role   = role_get(in_int('role', 0, $_POST));
        $why    = $target === null ? 'There is no such player.' : ($role === null ? 'There is no such role.' : role_change(function () use ($db, $target, $role): ?string {
            $id = (int)$target['userid'];
            if (!role_within_mine($role) || !staff_may_touch($id)) {
                return 'You can only revoke from staff whose permissions you hold yourself.';
            }
            if ($db->exec('DELETE FROM `users_roles` WHERE `userid` = ? AND `staff_role` = ?', [$id, (int)$role['id']]) === 0) {
                return "{$target['username']} does not have the {$role['name']} role.";
            }
            staff_log("Revoked staff role {$role['name']} from {$target['username']} [{$id}]");
            return null;
        }));
        $said = $why === null ? staff_done("{$target['username']} [{$target['userid']}] no longer has the {$role['name']} role.") : staff_error($why);
    }
    $token = request_csrf_code('staff_role_revoke');
    $rows  = [];
    foreach ($db->all('SELECT `ur`.`userid`, `u`.`username`, `u`.`laston`, `r`.* FROM `users_roles` AS `ur` INNER JOIN `staff_roles` AS `r` ON `r`.`id` = `ur`.`staff_role` LEFT JOIN `users` AS `u` ON `u`.`userid` = `ur`.`userid` ORDER BY `u`.`username`, `r`.`id`') as $r) {
        $rows[] = [staff_who($r['userid'], $r['username']), staff_text($r['name']), $r['laston'] ? datetime_parse($r['laston']) : 'Never',
            role_within_mine($r) ? staff_button('staff_roles.php?action=revoke', 'staff_role_revoke', 'Revoke', ['user' => $r['userid'], 'role' => $r['id']], 'danger', $token) : 'Above your own role'];
    }
    echo staff_page_head('Who holds what', 'Taking a role away works at once.') . $said . staff_table(['Player', 'Role', 'Last seen', ''], $rows, 'Nobody holds a role.');
}
$h->endpage();
