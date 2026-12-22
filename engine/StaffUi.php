<?php
declare(strict_types=1);

/**
 * The pieces every staff page is built from: a heading, a form, a table, and the checks that go with them.
 *
 *     staff_need('manage_polls');                       // on the form AND on the submit: it is one request each
 *     $said = '';
 *     if (staff_sent('staff_poll', $said)) {            // a POST with a good token
 *         ...change it, stafflog_add('...');
 *         $said = staff_done('Poll opened.');
 *     }
 *     echo staff_page_head('Open a poll', 'Players vote once each.') . $said
 *        . staff_form('staff_polls.php?action=spoll', 'staff_poll', staff_field('Question', 'question'), 'Open it');
 *
 * Everything passed in is escaped here, except what is plainly HTML: the fields given to staff_form(), the cells given
 * to staff_table(). Put e() round anything a player typed before it goes in a cell.
 */

/** The heading of a staff page, with the way back to the panel. $title and $lede are plain text. */
function staff_page_head(string $title, string $lede = ''): string
{
    return "<nav class='staff-crumb'><a href='staff.php'>Staff panel</a></nav><h3>" . e($title) . '</h3>' . ($lede !== '' ? "<p class='lede'>" . e($lede) . '</p>' : '');
}

/**
 * One labelled field. $type is any input type (text, number, password, email, date ...), or 'textarea', or 'checkbox'
 * ($value is then whether it is ticked, and it sends 1).
 */
function staff_field(string $label, string $name, string|int|float|bool|null $value = '', string $type = 'text', string $hint = ''): string
{
    static $n = 0;
    $id   = 'sf' . ++$n . '-' . preg_replace('/[^A-Za-z0-9_-]/', '', $name);
    $says = $hint !== '' ? "<small id='{$id}-h'>" . e($hint) . '</small>' : '';
    $by   = $hint !== '' ? " aria-describedby='{$id}-h'" : '';
    $name = e($name);
    if ($type === 'checkbox') {
        return "<div class='sf sf-check'><label for='{$id}'><input type='checkbox' id='{$id}' name='{$name}' value='1'" . ($value ? ' checked' : '') . "{$by} />" . e($label) . "</label>{$says}</div>";
    }
    if (is_bool($value)) {
        $value = (int)$value;
    }
    if ($type === 'textarea') {
        return "<div class='sf sf-wide'><label for='{$id}'>" . e($label) . "</label><textarea id='{$id}' name='{$name}' rows='6'{$by}>" . e($value) . "</textarea>{$says}</div>";
    }
    return "<div class='sf'><label for='{$id}'>" . e($label) . "</label><input type='" . e($type) . "' id='{$id}' name='{$name}' value='" . e($value) . "'" . ($type === 'password' ? " autocomplete='new-password'" : '') . "{$by} />{$says}</div>";
}

/** One labelled choice. $options is value => label. */
function staff_select(string $label, string $name, array $options, string|int|null $selected = null): string
{
    static $n = 0;
    $id  = 'ss' . ++$n . '-' . preg_replace('/[^A-Za-z0-9_-]/', '', $name);
    $out = "<div class='sf'><label for='{$id}'>" . e($label) . "</label><select id='{$id}' name='" . e($name) . "'>";
    foreach ($options as $value => $text) {
        $out .= "<option value='" . e((string)$value) . "'" . ($selected !== null && (string)$value === (string)$selected ? ' selected' : '') . '>' . e((string)$text) . '</option>';
    }
    return $out . '</select></div>';
}

/**
 * A form that acts in place and carries a token. $fields_html comes from staff_field() and staff_select(). $hidden is
 * name => value; $class 'danger' gives a red button; $token reuses one made with request_csrf_code().
 */
function staff_form(string $action, string $form_id, string $fields_html, string $button, array $hidden = [], string $class = '', ?string $token = null): string
{
    return play_form($action, $form_id, "<div class='sf-grid'>{$fields_html}</div><div class='sf-go'><button" . (str_contains($class, 'danger') ? " class='danger'" : '') . '>' . e($button) . '</button></div>', $hidden, trim('staff-form ' . $class), $token);
}

/** The same form reduced to one small button, for a table row. */
function staff_button(string $action, string $form_id, string $button, array $hidden = [], string $class = 'ghost', ?string $token = null): string
{
    return play_form($action, $form_id, "<button class='" . e($class) . "'>" . e($button) . '</button>', $hidden, 'staff-row-form', $token);
}

/** It worked. $message is plain text. */
function staff_done(string $message, string $back_href = ''): string
{
    return play_outcome('win', 'Done', e($message) . ($back_href !== '' ? " <a href='" . e($back_href) . "'>Go back</a>" : ''));
}

/** It did not happen, and why. $message is plain text. */
function staff_error(string $message, string $back_href = ''): string
{
    return play_outcome('info', 'Nothing changed', e($message) . ($back_href !== '' ? " <a href='" . e($back_href) . "'>Go back</a>" : ''));
}

/** A table. $headers are plain text; $rows is a list of lists of cells that are ALREADY SAFE HTML. On a phone each row becomes a block. */
function staff_table(array $headers, array $rows, string $empty = 'Nothing here.'): string
{
    if (!$rows) {
        return "<p class='quiet'>" . e($empty) . '</p>';
    }
    $out = "<div class='staff-scroll'><table class='table staff-table'><thead><tr>";
    foreach ($headers as $th) {
        $out .= '<th scope="col">' . e((string)$th) . '</th>';
    }
    $out .= '</tr></thead><tbody>';
    $names = array_values($headers);
    foreach ($rows as $row) {
        $out .= '<tr>';
        foreach (array_values($row) as $i => $cell) {
            $out .= "<td data-th='" . e((string)($names[$i] ?? '')) . "'>" . ((string)$cell === '' ? '' : "<div>{$cell}</div>") . '</td>';
        }
        $out .= '</tr>';
    }
    return $out . '</tbody></table></div>';
}

/** Stop unless this member of staff holds the permission (or any one of a list). Call it on every action, not only on the form. */
function staff_need(string|array $permission): void
{
    foreach ((array)$permission as $one) {
        if (check_access($one)) {
            return;
        }
    }
    page_stop('Not your department', 'Your role does not cover this page.', 'lock', 'staff.php', 'Staff panel');
}

/** True when this form was posted with a good token. When it was posted with a bad one, $said gets the reason. */
function staff_sent(string $form_id, string &$said): bool
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return false;
    }
    if (!verify_csrf_code($form_id, in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
        return false;
    }
    return true;
}

/* ---- who may do what to whom ---- */

/** The permissions a player holds through their roles, as name => true. An administrator holds every one. */
function staff_permissions(int $userid): array
{
    global $db;
    $has = [];
    foreach ($db->all('SELECT `r`.* FROM `staff_roles` AS `r` INNER JOIN `users_roles` AS `ur` ON `ur`.`staff_role` = `r`.`id` WHERE `ur`.`userid` = ?', [$userid]) as $role) {
        $all = (int)$role['administrator'] === 1;
        unset($role['id'], $role['name']);
        foreach ($role as $permission => $on) {
            if ($all || $on) {
                $has[$permission] = true;
            }
        }
    }
    return $has;
}

/** For drawing menus and links: whether this member of staff holds a permission. Asked once a page. Actions use staff_need(). */
function staff_can(string|array $permission): bool
{
    global $userid;
    $has = once('staff_permissions', fn () => staff_permissions((int)$userid));
    foreach ((array)$permission as $one) {
        if (isset($has[$one])) {
            return true;
        }
    }
    return false;
}

/**
 * Whether this member of staff may act on another account (edit it, delete it, ban it). Nobody but an administrator may
 * act on an account that holds a permission they do not hold themselves, so a moderator cannot touch an administrator.
 */
function staff_may_touch(int $target): bool
{
    global $userid;
    if ($target === (int)$userid) {
        return true;
    }
    return !array_diff_key(staff_permissions($target), staff_permissions((int)$userid));
}

/** Write to the staff log. $text is plain text: it is made safe and cut to fit here. */
function staff_log(string $text): void
{
    $text = preg_replace('/\s+/', ' ', $text);
    $max = 250;
    while (strlen($safe = e(substr($text, 0, $max))) > 255) {
        $max -= 10;
    }
    stafflog_add($safe);
}

/**
 * True the first time something is done, and false if the same thing was done less than $seconds ago, whoever did it.
 * For actions that pay or send to many: the same form sent twice, or from two logins at once, happens once. Call it
 * inside the transaction that does the work, so it is forgotten if the work fails.
 */
function staff_once(string $what, int $seconds): bool
{
    global $db;
    $now = time();
    return $db->exec('INSERT INTO `v4_staff_once` (`what`, `at`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `at` = IF(`at` <= ?, VALUES(`at`), `at`)', [md5($what), $now, $now - $seconds]) > 0;
}

/** Run something while nobody else can claim a username, login name or email: registering takes the same lock. Null if the lock is not free. */
function names_locked(callable $work): mixed
{
    global $db;
    if ((int)$db->value("SELECT GET_LOCK('mcc_register', 10)") !== 1) {
        return null;
    }
    try {
        return $work();
    } finally {
        $db->run("SELECT RELEASE_LOCK('mcc_register')");
    }
}

/* ---- choosing a player ---- */

/** A field that takes a player's name or number, suggesting the most recently active. */
function staff_user_field(string $label = 'Player', string $name = 'user', int $selected = 0, string $hint = 'Name or ID number'): string
{
    global $db;
    static $list = '';
    if ($list === '') {
        $list = "<datalist id='staff-players'>";
        foreach ($db->all('SELECT `userid`, `username` FROM `users` ORDER BY `laston` DESC LIMIT 300') as $u) {
            $list .= "<option value='" . (int)$u['userid'] . "'>" . e($u['username']) . '</option>';
        }
        $list .= '</datalist>';
        $first = $list;
    }
    return str_replace("<input type='text'", "<input type='text' list='staff-players' autocomplete='off'", staff_field($label, $name, $selected > 0 ? $selected : '', 'text', $hint)) . ($first ?? '');
}

/** The player a staff_user_field() names, as userid and username, or null. */
function staff_user(string $name = 'user'): ?array
{
    global $db;
    $typed = in_str($name, 64);
    if ($typed === '') {
        return null;
    }
    return ctype_digit($typed) && strlen($typed) < 11
        ? $db->row('SELECT `userid`, `username` FROM `users` WHERE `userid` = ?', [(int)$typed])
        : $db->row('SELECT `userid`, `username` FROM `users` WHERE `username` = ? ORDER BY `userid` LIMIT 1', [$typed]);
}

/** "Name [12]" linked to the profile, safe to print. A null name is somebody who has since been deleted. */
function staff_who(int|string|null $id, ?string $name): string
{
    return $name === null ? 'Deleted [' . (int)$id . ']' : "<a href='viewuser.php?u=" . (int)$id . "'>" . staff_text($name) . '</a> [' . (int)$id . ']';
}

/* ---- text out of old tables, and long lists ---- */

/**
 * Text from a table where some rows were stored as HTML and some as typed (mail, logs, crime reports), made safe to
 * print. Markup is dropped and entities are undone first, so neither kind shows as code or runs as code.
 */
function staff_text(?string $stored, bool $lines = false): string
{
    $text = preg_replace('~<br\s*/?>~i', "\n", (string)$stored);
    $text = e(trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML401, 'ISO-8859-1')));
    return $lines ? nl2br($text) : $text;
}

/** Links to the pages of a long list. $st is the first row shown, as the staff logs have always numbered them. */
function staff_pages(string $href, int $total, int $per, int $st): string
{
    $last = max(1, (int)ceil($total / $per));
    if ($last === 1) {
        return '';
    }
    $here = intdiv($st, $per) + 1;
    $show = array_filter(array_unique([1, 2, $here - 2, $here - 1, $here, $here + 1, $here + 2, $last - 1, $last]), fn ($p) => $p >= 1 && $p <= $last);
    sort($show);
    $out = '';
    $prev = 0;
    foreach ($show as $p) {
        $out .= ($p > $prev + 1 ? '<span>&hellip;</span>' : '') . ($p === $here ? "<b aria-current='page'>{$p}</b>" : "<a href='" . e($href) . '&amp;st=' . (($p - 1) * $per) . "'>{$p}</a>");
        $prev = $p;
    }
    return "<nav class='staff-pages' aria-label='Pages'>{$out}</nav>";
}

/* ---- punishments: used by staff_punit.php, jailuser.php and mailban.php ---- */

const MCC_PUNISH_MAX_DAYS = 36500;

/** Put a player in federal jail, or ban them from mail or the forums. Null when it is done, otherwise why it was not. */
function staff_punish(string $kind, ?array $target, int $days, string $reason): ?string
{
    global $db, $userid;
    $reason = trim(strip_tags($reason));
    if ($target === null) {
        return 'There is no such player.';
    }
    if ($days < 1 || $days > MCC_PUNISH_MAX_DAYS || $reason === '') {
        return 'Give a number of days and a reason.';
    }
    $id = (int)$target['userid'];
    if ($id === (int)$userid) {
        return 'You cannot do that to yourself.';
    }
    if (check_access('administrator', $id) || !staff_may_touch($id)) {
        return 'That player holds a staff role above yours, or is an administrator. Take the role away first.';
    }
    return $db->transaction(function () use ($db, $kind, $id, $target, $days, $reason, $userid): ?string {
        if ($kind === 'fed') {
            if ($db->exec('UPDATE `users` SET `fedjail` = 1 WHERE `userid` = ? AND `fedjail` = 0', [$id]) !== 1) {
                return 'That player is already in federal jail. Edit the sentence instead.';
            }
            $db->run('DELETE FROM `fedjail` WHERE `fed_userid` = ?', [$id]);
            $db->insert('fedjail', ['fed_userid' => $id, 'fed_days' => $days, 'fed_jailedby' => (int)$userid, 'fed_reason' => $reason]);
            $db->insert('jaillogs', ['jaJAILER' => (int)$userid, 'jaJAILED' => $id, 'jaDAYS' => $days, 'jaREASON' => $reason, 'jaTIME' => time()]);
            staff_log("Fedded {$target['username']} [{$id}] for {$days} days, reason: {$reason}");
            return null;
        }
        [$col, $why, $name] = $kind === 'mail' ? ['mailban', 'mb_reason', 'mail'] : ['forumban', 'fb_reason', 'the forums'];
        if ($db->exec("UPDATE `users` SET `{$col}` = ?, `{$why}` = ? WHERE `userid` = ?", [$days, substr($reason, 0, 255), $id]) !== 1) {
            return 'That player already has exactly that ban.';
        }
        event_add($id, "You were banned from {$name} for {$days} day(s) for the following reason: " . e($reason));
        staff_log(($kind === 'mail' ? 'Mail' : 'Forum') . " banned {$target['username']} [{$id}] for {$days} days, reason: {$reason}");
        return null;
    });
}

/* ---- the staff menu: the side of every staff page, and the index on staff.php ---- */

/** Group => [address, words, permission (or a list, any of which will do; '' is every member of staff)]. */
const MCC_STAFF_MENU = [
    'General' => [['staff.php', 'Staff panel', ''], ['staff_dashboard.php', 'Dashboard', ''], ['staff_ledger.php', 'Ledger', ['administrator', 'manage_users']], ['staff_tickets.php', 'Support tickets', ''],
        ['staff.php?action=basicset', 'Settings', 'administrator'], ['staff.php?action=announce', 'Announce', 'administrator'], ['staff.php?action=fire-cron', 'Run a timed job', 'administrator'], ['staff_world.php', 'Ready-made city', 'administrator'], ['staff_look.php', 'Look of the game', 'administrator'],
        ['staff_health.php', 'Health', 'administrator']],
    'Players' => [['staff_users.php?action=edituser', 'Edit', 'manage_users'], ['staff_users.php?action=newuser', 'New', 'manage_users'], ['staff_users.php?action=deluser', 'Delete', 'manage_users'],
        ['staff_users.php?action=forcelogout', 'Force logout', 'manage_users'], ['staff_users.php?action=invbeg', 'Inventory', 'view_user_inventory'], ['staff_users.php?action=creditform', 'Credit', 'credit_user'],
        ['staff_users.php?action=masscredit', 'Mass payment', 'credit_all_users'], ['staff_users.php?action=reportsview', 'Reports', 'manage_player_reports']],
    'Punishments' => [['staff_punit.php?action=fedform', 'Jail', 'manage_punishments'], ['staff_punit.php?action=fedeform', 'Edit a sentence', 'manage_punishments'], ['staff_punit.php?action=unfedform', 'Unjail', 'manage_punishments'],
        ['staff_punit.php?action=mailform', 'Mail ban', 'manage_punishments'], ['staff_punit.php?action=unmailform', 'Lift mail ban', 'manage_punishments'], ['staff_punit.php?action=forumform', 'Forum ban', 'manage_punishments'],
        ['staff_punit.php?action=unforumform', 'Lift forum ban', 'manage_punishments'], ['staff_punit.php?action=ipform', 'IP search', 'manage_punishments'], ['staff_accounts.php', 'Shared accounts', 'manage_punishments']],
    'Staff roles' => [['staff_roles.php', 'Roles', 'manage_roles'], ['staff_roles.php?action=add', 'New role', 'manage_roles'], ['staff_roles.php?action=grant', 'Grant', 'manage_staff'], ['staff_roles.php?action=revoke', 'Revoke', 'manage_staff']],
    'Logs' => [['staff_logs.php?action=stafflogs', 'Staff', 'view_logs'], ['staff_logs.php?action=atklogs', 'Attacks', 'view_logs'], ['staff_logs.php?action=cashlogs', 'Cash', 'view_logs'], ['staff_logs.php?action=cryslogs', 'Crystals', 'view_logs'],
        ['staff_logs.php?action=banklogs', 'Bank', 'view_logs'], ['staff_logs.php?action=itmlogs', 'Items', 'view_logs'], ['staff_logs.php?action=maillogs', 'Mail', 'view_logs'], ['staff_logs.php?action=cron-fails', 'Failed jobs', 'view_logs']],
    'Store' => [['staff_store.php', 'Takings', 'administrator'], ['staff_store.php?v=orders', 'Orders', 'administrator'], ['staff_store.php?v=goods', 'What is sold', 'administrator']],
    'Messages' => [['staff_special.php?action=massmailer', 'Mass mail', 'mass_mail'], ['staff_special.php?action=editnews', 'Newspaper', 'edit_newspaper'], ['staff_special.php?action=givedpform', 'Give a donator pack', 'manage_donator_packs'],
        ['staff_polls.php?action=spoll', 'Start a poll', 'manage_polls'], ['staff_polls.php?action=endpoll', 'End a poll', 'manage_polls'], ['staff_contests.php', 'Contests', 'manage_contests']],
    'Gangs' => [['staff_gangs.php?action=gedit', 'Edit', 'manage_gangs'], ['staff_gangs.php?action=grecord', 'Record', 'manage_gangs'], ['staff_gangs.php?action=gcredit', 'Credit', 'manage_gangs'], ['staff_gangs.php?action=gwar', 'Wars', 'manage_gangs']],
    'Forums' => [['staff_forums.php?action=addforum', 'New', 'manage_forums'], ['staff_forums.php?action=editforum', 'Edit', 'manage_forums'], ['staff_forums.php?action=delforum', 'Delete', 'manage_forums']],
    'Items' => [['staff_items.php?action=newitem', 'New', 'manage_items'], ['staff_items.php?action=edititem', 'Edit', 'manage_items'], ['staff_items.php?action=killitem', 'Delete', 'manage_items'],
        ['staff_items.php?action=newitemtype', 'New type', 'manage_items'], ['staff_crafting.php', 'Recipes', 'manage_items'], ['staff_items.php?action=giveitem', 'Give to a player', ['manage_items', 'credit_item']]],
    'Shops' => [['staff_shops.php?action=newshop', 'New', 'manage_shops'], ['staff_shops.php?action=newstock', 'Add stock', 'manage_shops'], ['staff_shops.php?action=delshop', 'Delete', 'manage_shops']],
    'Jobs' => [['staff_jobs.php?action=newjob', 'New', 'manage_jobs'], ['staff_jobs.php?action=jobedit', 'Edit', 'manage_jobs'], ['staff_jobs.php?action=jobdele', 'Delete', 'manage_jobs'],
        ['staff_jobs.php?action=newjobrank', 'New rank', 'manage_jobs'], ['staff_jobs.php?action=jobrankedit', 'Edit rank', 'manage_jobs'], ['staff_jobs.php?action=jobrankdele', 'Delete rank', 'manage_jobs']],
    'Houses' => [['staff_houses.php?action=addhouse', 'New', 'manage_houses'], ['staff_houses.php?action=edithouse', 'Edit', 'manage_houses'], ['staff_houses.php?action=delhouse', 'Delete', 'manage_houses']],
    'Cities' => [['staff_cities.php?action=addcity', 'New', 'manage_cities'], ['staff_cities.php?action=editcity', 'Edit', 'manage_cities'], ['staff_cities.php?action=delcity', 'Delete', 'manage_cities']],
    'Courses' => [['staff_courses.php?action=addcourse', 'New', 'manage_courses'], ['staff_courses.php?action=editcourse', 'Edit', 'manage_courses'], ['staff_courses.php?action=delcourse', 'Delete', 'manage_courses']],
    'Crimes' => [['staff_crimes.php?action=newcrime', 'New', 'manage_crimes'], ['staff_crimes.php?action=editcrime', 'Edit', 'manage_crimes'], ['staff_crimes.php?action=delcrime', 'Delete', 'manage_crimes'],
        ['staff_crimes.php?action=newcrimegroup', 'New group', 'manage_crimes'], ['staff_crimes.php?action=editcrimegroup', 'Edit group', 'manage_crimes'], ['staff_crimes.php?action=delcrimegroup', 'Delete group', 'manage_crimes'],
        ['staff_crimes.php?action=reorder', 'Reorder groups', 'manage_crimes']],
    'Battle tent' => [['staff_battletent.php?action=addbot', 'Add a bot', 'manage_challenge_bots'], ['staff_battletent.php?action=editbot', 'Edit a bot', 'manage_challenge_bots'], ['staff_battletent.php?action=delbot', 'Remove a bot', 'manage_challenge_bots']],
];

/** The groups this member of staff can use, each with only the links they can use: group => [[address, words], ...]. */
function staff_menu(): array
{
    $out = [];
    foreach (MCC_STAFF_MENU as $group => $links) {
        foreach ($links as [$href, $words, $permission]) {
            if ($permission === '' || staff_can($permission)) {
                $out[$group][] = [$href, $words];
            }
        }
    }
    return $out;
}

/** The staff menu down the side. The group holding the page being shown is open; the rest fold away. */
function staff_side(): string
{
    $here   = ui_here();
    $action = is_string($_GET['action'] ?? null) ? $_GET['action'] : '';
    $out    = '';
    foreach (staff_menu() as $group => $links) {
        $list = '';
        $open = $group === 'General';
        foreach ($links as [$href, $words]) {
            parse_str((string)parse_url($href, PHP_URL_QUERY), $q);
            $page = strtok($href, '?') === $here;
            $on   = $page && ($q['action'] ?? '') === $action;
            $open = $open || $page;
            $list .= "<a href='" . e($href) . "' class='nav-a" . ($on ? ' on' : '') . "'" . ($on ? " aria-current='page'" : '') . '>' . e($words) . '</a>';
        }
        $out .= '<details' . ($open ? ' open' : '') . '><summary>' . e($group) . "</summary>{$list}</details>";
    }
    return $out;
}
