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
 * Making and changing roles needs manage_roles; giving and taking them needs manage_staff. On top of that nobody but an
 * administrator can hand out what they do not have: a role can only be made, changed, removed, granted or revoked by somebody
 * who holds every permission in it, stands above it, and is held to limits at least as wide. Nobody else may touch their own
 * roles at all. The game always keeps at least one administrator (staff_roles_change() in engine/mods/StaffCareer.php).
 */
global $db, $h, $userid;
require_once('sglobals.php');

/** Each permission in plain words. One added later shows its own name until it is added here. */
const ROLE_WORDS = ['administrator' => 'Everything', 'credit_all_users' => 'Pay everybody at once', 'credit_item' => 'Give things to players', 'credit_user' => 'Give money and gold', 'edit_newspaper' => 'Write the newspaper', 'manage_challenge_bots' => 'Change the fighters', 'manage_cities' => 'Change cities',
    'manage_contests' => 'Run contests', 'manage_courses' => 'Change courses', 'manage_crimes' => 'Change crimes', 'manage_donator_packs' => 'Give store packs', 'manage_forums' => 'Run the forums', 'manage_gangs' => 'Change gangs', 'manage_houses' => 'Change houses', 'manage_items' => 'Change items and recipes', 'manage_jobs' => 'Change jobs',
    'manage_player_reports' => 'Answer reports', 'manage_polls' => 'Run polls', 'manage_punishments' => 'Punish players', 'manage_roles' => 'Change ranks below their own', 'manage_shops' => 'Change shops', 'manage_staff' => 'Take people on and let them go', 'manage_users' => 'Change player accounts', 'mass_mail' => 'Write to everybody',
    'use_staff_forums' => 'Read the staff forum', 'view_logs' => 'Read the logs and private mail', 'view_user_inventory' => 'Look in a player\'s bag'];
/** A new role until its form says otherwise, and what a limit can be set to: minutes, days and money people think in. */
const ROLE_NEW = ['seniority' => 10, 'tag' => 'Staff', 'about' => '', 'emblem' => 'badge', 'colour' => '#B8C4D6', 'colour2' => '#F3DFA2', 'effect' => 'plain', 'max_mute' => 60, 'max_ban' => 0, 'max_jail' => 0, 'day_money' => 0, 'day_crystals' => 0];
const ROLE_LIMITS = ['max_mute' => [0, 15, 60, 360, 1440, 4320, 10080, 43200], 'max_ban' => [0, 1, 2, 3, 7, 14, 30, 90], 'max_jail' => [0, 1, 2, 3, 7, 14, 30, 90], 'day_money' => [0, 1000, 10000, 50000, 100000, 1000000], 'day_crystals' => [0, 10, 50, 100, 500]];

match ($_GET['action'] ?? '') {
    'add' => role_edit(0),
    'edit' => role_edit(in_int('id', 0, $_GET)),
    'remove' => role_remove(in_int('id', 0, $_GET)),
    'grant' => role_grant(),
    'revoke' => role_revoke(),
    'preview' => role_preview(),
    'ladder' => role_ladder(),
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

/** Whether this role is yours to make, change or hand out (staff_role_reach()): what it may do, where it stands and how far it goes. $role is a row of staff_roles. */
function role_reach(array $role): bool
{
    $may = array_intersect_key($role, array_flip(role_permissions()));
    $rank = isset($role['id']) ? (staff_ranks()[(int)$role['id']] ?? null) : null;
    return staff_role_reach($may, (int)($role['seniority'] ?? $rank['seniority'] ?? 100), $rank ?? $role);
}

function role_words(string $permission): string
{
    return ROLE_WORDS[$permission] ?? ucfirst(str_replace('_', ' ', $permission));
}

/** What the rank part of the form says: seniority, tag, look and limits. Anything missing or odd falls back to $was. */
function role_rank_read(array $was): array
{
    $out = ['seniority' => max(1, min(99, in_int('seniority', $was['seniority'], $_POST))), 'tag' => $was['tag'], 'about' => $was['about'],
        'emblem' => in_choice('emblem', array_keys(MCC_STAFF_EMBLEMS), $was['emblem'], $_POST), 'colour' => in_choice('colour', array_keys(MCC_STAFF_COLOURS), $was['colour'], $_POST),
        'colour2' => in_choice('colour2', array_keys(MCC_STAFF_COLOURS), $was['colour2'], $_POST), 'effect' => in_choice('effect', array_keys(MCC_STAFF_EFFECTS), $was['effect'], $_POST)];
    if (is_string($_POST['tag'] ?? null)) {
        $out['tag'] = trim((string)preg_replace('/[^A-Za-z0-9 .\'-]/', '', in_str('tag', 14, '', $_POST)));
    }
    if (is_string($_POST['about'] ?? null)) {
        $out['about'] = text_cut(text_clean(strip_tags(in_str('about', 400, '', $_POST))), 150);
    }
    foreach (MCC_STAFF_LIMITS as $k => $_) {
        $typed = $_POST[$k] ?? null;
        $out[$k] = !is_string($typed) ? $was[$k] : ($typed === '' ? null : (ctype_digit($typed) ? min(2147483647, (int)$typed) : $was[$k]));
    }
    return $out;
}

/** A member of staff called Marlowe, as this rank would show in the chat and on a profile. */
function role_sample(array $rank): string
{
    $name = "<span class='sn fx-{$rank['effect']}' style='--sc:{$rank['colour']};--sd:{$rank['colour2']}'>Marlowe</span>";
    $tag = staff_tag(['tag' => $rank['tag'] !== '' ? $rank['tag'] : 'Staff'] + $rank + ['name' => 'Sample']);
    return "<p class='rs-chat'>" . art_face_img(71, 32) . "<span>{$name} {$tag} <time>21:14</time><br />Easy, both of you. Take it to the docks.</span></p><div class='rs-card' style='--rk:{$rank['colour']}'>" . art_face_img(71, 72) . "<span><b>{$name}</b>{$tag}<small>" . text_show($rank['about']) . '</small></span></div>';
}

/** The sample alone, for js/page/staff-ui.js while somebody is choosing. Changes nothing. */
function role_preview(): never
{
    staff_need('manage_roles');
    $_POST = $_GET;
    $rank = role_rank_read(['seniority' => 10, 'tag' => 'Staff', 'about' => '', 'emblem' => 'shield', 'colour' => array_key_first(MCC_STAFF_COLOURS), 'colour2' => array_key_first(MCC_STAFF_COLOURS), 'effect' => 'plain'] + array_fill_keys(array_keys(MCC_STAFF_LIMITS), null));
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: text/html; charset=windows-1252');
    exit(role_sample($rank));
}

function role_rank_save(int $role, array $rank): void
{
    global $db;
    $cols = array_keys($rank);
    $db->exec('INSERT INTO `v4_staff_ranks` (`role`, `' . implode('`, `', $cols) . '`) VALUES (?' . str_repeat(', ?', count($cols)) . ') ON DUPLICATE KEY UPDATE ' . implode(', ', array_map(fn (string $c): string => "`{$c}` = VALUES(`{$c}`)", $cols)), [$role, ...array_values($rank)]);
    staff_people(true);
}

/** Add the ready-made ranks that are not there yet. Existing roles are left exactly as they are. */
function role_ladder(): void
{
    global $db;
    staff_need('administrator');
    $said = '';
    if (staff_sent('staff_role_ladder', $said)) {
        $made = [];
        $why = staff_roles_change(function () use ($db, &$made): ?string {
            $have = array_map('strtolower', array_column($db->all('SELECT `name` FROM `staff_roles`'), 'name'));
            foreach (MCC_STAFF_LADDER as $name => [$seniority, $tag, $emblem, $colour, $colour2, $effect, $about, $limits, $may]) {
                if (in_array(strtolower($name), $have, true)) {
                    continue;
                }
                $id = $db->insert('staff_roles', ['name' => $name] + array_fill_keys(array_intersect(role_permissions(), $may), 1));
                role_rank_save($id, ['seniority' => $seniority, 'tag' => $tag, 'about' => $about, 'emblem' => $emblem, 'colour' => $colour, 'colour2' => $colour2, 'effect' => $effect] + array_combine(array_keys(MCC_STAFF_LIMITS), $limits));
                $made[] = $name;
            }
            if (!$made) {
                return 'They are all there already.';
            }
            staff_log('Added the ready-made ranks: ' . implode(', ', $made));
            return null;
        });
        $said = $why === null ? staff_done('Added: ' . implode(', ', $made) . '.') : staff_error($why);
    }
    role_index($said);
}

function role_index(string $said = ''): void
{
    global $db;
    staff_need(['manage_roles', 'manage_staff']);
    $holders = [];
    foreach (staff_people() as $id => $p) {
        foreach ($p['roles'] as $r) {
            $holders[$r][] = [$id, $p['username']];
        }
    }
    $edit = staff_can('manage_roles');
    echo staff_page_head('The ladder', 'Highest first. Somebody can act only on players and on staff below them, and only as far as their rank goes. Anything more is asked for.') . $said . "<ol class='ladder'>";
    $ranks = staff_ranks();
    $boss = staff_can('administrator');
    foreach ($ranks as $id => $r) {
        $can = $r['admin'] ? 'Everything' : (implode(', ', array_map('role_words', array_filter($r['may'], fn (string $p): bool => $p !== 'administrator'))) ?: 'Nothing yet');
        $limits = '';
        foreach ($r['admin'] ? [] : MCC_STAFF_LIMITS as $k => [$words]) {
            if (in_array(str_starts_with($k, 'day') ? 'credit_user' : 'manage_punishments', $r['may'], true)) {
                $limits .= "<div><dt>{$words}</dt><dd>" . staff_limit_words($k, $r[$k]) . '</dd></div>';
            }
        }
        $who = '';
        foreach (array_slice($holders[$id] ?? [], 0, 8) as [$u, $n]) {
            $who .= "<a href='staff_player.php?u={$u}' title='" . e($n) . "'>" . art_face_img($u, 40) . '<span>' . e($n) . '</span></a>';
        }
        $mine = $boss || staff_role_reach(array_fill_keys($r['may'], 1), $r['seniority'], $r);
        echo "<li style='--rk:{$r['colour']}'><div class='rung'><h4>" . e($r['name']) . '</h4>' . staff_tag($r) . ($r['about'] !== '' ? '<p>' . text_show($r['about']) . '</p>' : '') . "</div><div class='rung-can'><p>" . e($can) . '</p>' . ($limits !== '' ? "<dl>{$limits}</dl>" : '') . "</div><div class='rung-who'>" . ($who ?: "<span class='quiet'>Nobody</span>") . "</div><div class='rung-do'>"
            . ($mine && $edit ? "<a class='btn ghost' href='staff_roles.php?action=edit&amp;id={$id}'>Edit</a> <a class='btn ghost' href='staff_roles.php?action=remove&amp;id={$id}'>Remove</a>" : ($edit ? "<span class='quiet'>Not yours to change</span>" : '')) . '</div></li>';
    }
    $missing = array_udiff(array_keys(MCC_STAFF_LADDER), array_column($ranks, 'name'), 'strcasecmp');
    echo "</ol><p class='ladder-go'>" . (staff_can('manage_staff') ? "<a class='btn' href='staff_roles.php?action=grant'>Give somebody a rank</a> <a class='btn ghost' href='staff_roles.php?action=revoke'>Who holds what</a> " : '') . ($edit ? "<a class='btn ghost' href='staff_roles.php?action=add'>New rank</a>" : '') . '</p>'
        . ($missing && staff_can('administrator') ? '<h4>A ladder ready to use</h4><p>Adds ' . e(implode(', ', $missing)) . ', each with sensible limits. The roles you have stay exactly as they are.</p>' . staff_form('staff_roles.php?action=ladder', 'staff_role_ladder', '', 'Add them') : '');
}

/** Choices drawn as themselves: colours, emblems, effects. */
function role_picks(string $label, string $name, array $options, string $now): string
{
    $out = "<fieldset class='picks'><legend>{$label}</legend>";
    foreach ($options as $value => [$drawn, $words]) {
        $out .= "<label><input type='radio' name='{$name}' value='" . e((string)$value) . "'" . ((string)$value === $now ? ' checked' : '') . " /><span>{$drawn}" . e($words) . '</span></label>';
    }
    return $out . '</fieldset>';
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
        $rank = role_rank_read($id > 0 ? staff_ranks()[$id] : ROLE_NEW);
        $why = $name === '' ? 'Give the role a name.' : staff_roles_change(function () use ($db, $id, $name, $new, $rank): ?string {
            $old = $id > 0 ? role_get($id) : [];
            if ($old === null) {
                return 'That role is gone.';
            }
            if (($id > 0 && !role_reach($old)) || !staff_role_reach($new, $rank['seniority'], $rank)) {
                return 'You can only make or change roles below your own that hold nothing you do not hold yourself.';
            }
            // nor does a rank with a daily limit make one that gives things away, out of nothing or out of a role that did not
            if (staff_limited() !== '' && staff_role_gives($new, $rank) && ($id === 0 || !staff_role_gives(array_intersect_key($old, $new), staff_ranks()[$id]))) {
                return 'That role could give things away, and your rank has a limit on what it gives in a day. Ask an administrator to make it.';
            }
            if ((int)$db->value('SELECT COUNT(*) FROM `staff_roles` WHERE LOWER(`name`) = LOWER(?) AND `id` != ?', [$name, $id]) > 0) {
                return 'Another role has that name.';
            }
            if ($id === 0) {
                role_rank_save($db->insert('staff_roles', ['name' => $name] + $new), $rank);
                staff_log("Added the staff role: {$name} (" . (implode(', ', array_keys(array_filter($new))) ?: 'nothing') . ')');
                return null;
            }
            $db->exec('UPDATE `staff_roles` SET `name` = ?, ' . implode(', ', array_map(fn ($p) => "`{$p}` = ?", array_keys($new))) . ' WHERE `id` = ?', [$name, ...array_values($new), $id]);
            $kept = staff_ranks()[$id];
            role_rank_save($id, $rank);
            $diff = [];
            foreach (MCC_STAFF_LIMITS + ['seniority' => ['place']] as $k => [$words]) {
                if ($kept[$k] !== $rank[$k]) {
                    $diff[] = "{$words} " . ($rank[$k] ?? 'no limit');
                }
            }
            foreach ($new as $p => $on) {
                if ($on !== (int)$old[$p]) {
                    $diff[] = ($on ? '+' : '-') . $p;
                }
            }
            staff_log("Edited the staff role: {$name} (" . (implode(', ', $diff) ?: 'name or look only') . ')');
            return null;
        });
        if ($why === null) {
            role_index(staff_done($id === 0 ? "{$name} added." : "{$name} saved."));
            return;
        }
        $said = staff_error($why);
        $role = ['name' => $name] + $new;
    }
    if ($id > 0 && !role_reach($role + ['id' => $id])) {
        role_index($said !== '' ? $said : staff_error('That role is level with yours or above it.'));
        return;
    }
    $rank  = role_rank_read($id > 0 ? staff_ranks()[$id] : ROLE_NEW);
    $boxes = '';
    $mine  = staff_permissions((int)$GLOBALS['userid']);
    foreach (role_permissions() as $p) {
        if (isset($mine[$p]) || !empty($role[$p])) {
            $boxes .= staff_field(role_words($p), $p, !empty($role[$p]), 'checkbox', $p === 'administrator' ? 'Everything below, and everything added later' : '');
        }
    }
    $limits = '';
    foreach (ROLE_LIMITS as $k => $choices) {
        $choices = array_unique([...$choices, ...($rank[$k] === null ? [] : [$rank[$k]])]);
        sort($choices);
        $limits .= staff_select(MCC_STAFF_LIMITS[$k][0], $k, array_combine($choices, array_map(fn (int $n): string => staff_limit_words($k, $n), $choices)) + ['' => 'No limit'], $rank[$k] === null ? '' : $rank[$k]);
    }
    $colours = $emblems = $effects = [];
    foreach (MCC_STAFF_COLOURS as $hex => $words) {
        $colours[$hex] = ["<i class='sw' style='--c:{$hex}'></i>", $words];
    }
    foreach (MCC_STAFF_EMBLEMS as $k => [$words]) {
        $emblems[$k] = [staff_emblem($k, 22), $words];
    }
    foreach (MCC_STAFF_EFFECTS as $k => $words) {
        $effects[$k] = ['', $words];
    }
    echo staff_page_head($id > 0 ? "Edit {$role['name']}" : 'New role', $id > 0 ? 'Everybody who holds it is affected at once.' : '') . $said
        . staff_form($id > 0 ? "staff_roles.php?action=edit&id={$id}" : 'staff_roles.php?action=add', 'staff_role_edit', staff_field('Name', 'name', $role['name'] ?? '') . staff_field('Place on the ladder', 'seniority', $rank['seniority'], 'number', '1 to 99. Administrators are 100. Higher acts on lower.')
            . staff_field('What they are for', 'about', typed_back($rank['about']), 'text', 'One line, on the staff page') . "<h4>How it looks</h4><div class='rs' data-preview='staff_roles.php?action=preview'>" . role_sample($rank) . '</div>'
            . staff_field('Tag', 'tag', $rank['tag'], 'text', 'Up to 14 letters') . role_picks('Emblem', 'emblem', $emblems, $rank['emblem']) . role_picks('Colour', 'colour', $colours, $rank['colour']) . role_picks('Effect', 'effect', $effects, $rank['effect'])
            . role_picks('Second colour, for two-tone and sheen', 'colour2', $colours, $rank['colour2']) . "<h4>How far they can go alone</h4><p>Beyond this it is sent to somebody higher. On trial, it is half.</p>{$limits}<h4>May</h4>" . $boxes, $id > 0 ? 'Save the role' : 'Add the role');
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
        $why = empty($_POST['confirm']) ? 'Tick the box to confirm.' : staff_roles_change(function () use ($db, $id, $role): ?string {
            if (!role_reach($role)) {
                return 'You can only remove roles below your own whose permissions you hold yourself.';
            }
            $db->run('DELETE FROM `users_roles` WHERE `staff_role` = ?', [$id]);
            if ($db->exec('DELETE FROM `staff_roles` WHERE `id` = ?', [$id]) !== 1) {
                return 'That role is already gone.';
            }
            $db->exec('DELETE FROM `v4_staff_ranks` WHERE `role` = ?', [$id]);
            staff_log("Deleted the staff role: {$role['name']}");
            return null;
        });
        if ($why === null) {
            staff_people(true);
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
        $why    = $target === null ? 'There is no such player.' : ($role === null ? 'There is no such role.' : staff_give_role($target, (int)$role['id'], in_int('trial', 0, $_POST), !empty($_POST['instead'])));
        $said = $why === null ? staff_done("{$target['username']} [{$target['userid']}] now has the {$role['name']} role.") : staff_error($why);
    }
    $roles = [];
    foreach ($db->all('SELECT * FROM `staff_roles` ORDER BY `id`') as $r) {
        if (staff_can('administrator') || role_reach($r)) {
            $roles[$r['id']] = $r['name'];
        }
    }
    echo staff_page_head('Grant a role', 'You can give any role that stands below yours. They are told, with a notice that names the rank.') . $said
        . staff_form('staff_roles.php?action=grant', 'staff_role_grant', staff_user_field('Player', 'user', in_int('XID', 0, $_GET)) . staff_select('Role', 'role', $roles) . staff_select('On trial', 'trial', [0 => 'No, straight in'] + array_map(fn (string $w): string => "For {$w}", MCC_STAFF_TRIAL)) . staff_field('In place of the roles they have now', 'instead', false, 'checkbox', 'For a promotion or a step down'), 'Grant it') . "<p><a href='staff_roles.php?action=revoke'>Who holds what now</a></p>";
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
        $why    = $target === null ? 'There is no such player.' : ($role === null ? 'There is no such role.' : staff_roles_change(function () use ($db, $target, $role): ?string {
            $id = (int)$target['userid'];
            if ($id === (int)$GLOBALS['userid'] && !check_access('administrator')) {
                return 'You cannot change your own roles. You can step down on the team page.';
            }
            if (!role_reach($role) || !staff_may_touch($id)) {
                return 'You can only revoke from staff who stand below you.';
            }
            if ($db->exec('DELETE FROM `users_roles` WHERE `userid` = ? AND `staff_role` = ?', [$id, (int)$role['id']]) === 0) {
                return "{$target['username']} does not have the {$role['name']} role.";
            }
            staff_log("Revoked staff role {$role['name']} from {$target['username']} [{$id}]");
            if ($target['username'] !== 'Deleted player') {
                staff_left($id, (string)$role['name'], false);
                event_add($id, 'You no longer hold the staff rank <b>' . e((string)$role['name']) . '</b>.');
            }
            return null;
        }));
        $said = $why === null ? staff_done("{$target['username']} [{$target['userid']}] no longer has the {$role['name']} role.") : staff_error($why);
    }
    $token = request_csrf_code('staff_role_revoke');
    $rows  = [];
    foreach ($db->all('SELECT `ur`.`userid`, `u`.`username`, `u`.`laston`, `r`.* FROM `users_roles` AS `ur` INNER JOIN `staff_roles` AS `r` ON `r`.`id` = `ur`.`staff_role` LEFT JOIN `users` AS `u` ON `u`.`userid` = `ur`.`userid` ORDER BY `u`.`username`, `r`.`id`') as $r) {
        $rows[] = [staff_who($r['userid'], $r['username']), staff_text($r['name']), $r['laston'] ? datetime_parse($r['laston']) : 'Never',
            staff_can('administrator') || (role_reach($r) && staff_may_touch((int)$r['userid'])) ? staff_button('staff_roles.php?action=revoke', 'staff_role_revoke', 'Revoke', ['user' => $r['userid'], 'role' => $r['id']], 'danger', $token) : 'Not yours to change'];
    }
    echo staff_page_head('Who holds what', 'Taking a role away works at once.') . $said . staff_table(['Player', 'Role', 'Last seen', ''], $rows, 'Nobody holds a role.');
}
$h->endpage();
