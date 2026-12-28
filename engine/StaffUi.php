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

/** The heading of a staff page. $title and $lede are plain text. */
function staff_page_head(string $title, string $lede = ''): string
{
    return "<h3>" . e($title) . '</h3>' . ($lede !== '' ? "<p class='lede'>" . e($lede) . '</p>' : '');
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
    return play_outcome('info', $message === ($GLOBALS['mcc_staff_asked'] ?? null) ? 'Sent to somebody higher' : 'Nothing changed', e($message) . ($back_href !== '' ? " <a href='" . e($back_href) . "'>Go back</a>" : ''));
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
 * Whether this member of staff may act on another account (edit it, delete it, ban it). An administrator may act on any. Nobody else may
 * act on their own, on somebody who stands level with them or higher, or on somebody who holds a permission they do not hold.
 */
function staff_may_touch(int $target): bool
{
    global $userid;
    if (staff_can('administrator')) {
        return true;
    }
    if ($target === (int)$userid) {
        return false;
    }
    $place = staff_place($target);
    return $place === 0 || ($place < staff_place((int)$userid) && !array_diff_key(staff_permissions($target), staff_permissions((int)$userid)));
}

/** How the lines of what is done to the world from above begin: a page that lets an administrator play god writes its lines so, and puts its beginning here. No quotes, % or _ in them. */
const MCC_STAFF_LOG_ABOVE = ['Old Man Harrow:', 'Blackfin Rock:', 'The underworld:', 'The Hand:', 'Faith:', 'Acts of God:', 'Sent an act of God:', 'Ended an act of God:', 'Nations:', 'The Reserve', 'Pulled a string:', 'Ended a string:', 'Called off the war between'];

/** Which lines of the staff log (`s`) somebody who is not an administrator may read: a condition for SQL. What is done from Old Man Harrow's room, by The Hand and so on is for those who may go in, and so is that there is anybody in it: a war somebody asked for is not to be known as one. */
function staff_log_sees(): string
{
    return staff_can('administrator') ? '1 = 1' : implode(' AND ', array_map(fn (string $begins): string => "`s`.`action` NOT LIKE '{$begins}%'", MCC_STAFF_LOG_ABOVE));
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
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_register', '_', LEFT(MD5(DATABASE()), 16)), 10)") !== 1) {
        return null;
    }
    try {
        return $work();
    } finally {
        $db->run("SELECT RELEASE_LOCK(CONCAT('mcc_register', '_', LEFT(MD5(DATABASE()), 16)))");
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

/** Put a player in federal jail, or ban them from mail or the forums. Null when it is done, otherwise why it was not (engine/mods/StaffDesk.php). */
function staff_punish(string $kind, ?array $target, int $days, string $reason): ?string
{
    return staff_do($kind, $target, $days, $reason);
}

/* ---- the eight areas: the rail beside every staff page, the tabs at the top of each, and the search box ---- */

/**
 * Area => [icon, [[address, words, permission (or a list, any of which will do; '' is every member of staff), words the search
 * box also finds it by, other pages that count as this one], ...]]. Making, changing and deleting are buttons on the page of the
 * thing itself, so they are not here; the search box finds them all the same.
 */
const MCC_STAFF_MENU = [
    'Today' => ['home', [['staff.php', 'Today', '', 'home desk front panel notepad switchboard maintenance close open sign-ups double exp bonus happening']]],
    'Players' => ['users', [['staff_player.php', 'Find a player', '', 'edit credit jail mute ban inventory force logout notes warn account file', 'staff_users.php?action=edituser staff_users.php?action=edituserform staff_users.php?action=editusersub staff_users.php?action=creditform staff_users.php?action=creditsub staff_users.php?action=forcelogout staff_users.php?action=deluser staff_users.php?action=invbeg staff_users.php?action=invuser staff_users.php?action=deleinv staff_items.php?action=giveitem'],
        ['staff_punit.php?action=under', 'Punished now', 'manage_punishments', 'jail unjail lift pardon mail ban forum ban mute sentence', 'staff_punit.php'], ['staff_accounts.php', 'Shared accounts', 'manage_punishments', 'multi alt same person device address'], ['staff_tables.php', 'Card tables', 'manage_punishments', 'poker chips passed cheating pairs crosstown', 'staff_tables.php'], ['staff_punit.php?action=ipform', 'Address search', 'manage_punishments', 'ip', 'staff_punit.php?action=ipsub staff_punit.php?action=massjailip'],
        ['staff_users.php?action=newuser', 'New account', 'manage_users', 'create npc', 'staff_users.php?action=newusersub'], ['staff_legacy.php', 'Families and great works', 'manage_users', 'heir retire undo bridge refund building']]],
    'Reports' => ['alert', [['staff_queue.php', 'Everything waiting', '', 'queue reports cases appeals requests approve', 'staff_users.php?action=reportsview staff_users.php?action=repclear'], ['staff_tickets.php', 'Tickets', '', 'support help'], ['staff_door.php', 'Locked out', 'manage_users', 'password forgot reset recovery link cannot get in login'], ['staff_replies.php', 'Saved replies', '', 'canned answers']]],
    'World' => ['compass', [['staff_items.php?action=edititem', 'Items', 'manage_items', 'weapon armour new delete type', 'staff_items.php'], ['staff_shops.php?action=editshop', 'Shops', 'manage_shops', 'stock', 'staff_shops.php'], ['staff_crimes.php?action=editcrime', 'Crimes', 'manage_crimes', 'group reorder', 'staff_crimes.php'], ['staff_jobs.php?action=jobedit', 'Jobs', 'manage_jobs', 'rank', 'staff_jobs.php'],
        ['staff_houses.php?action=edithouse', 'Houses', 'manage_houses', 'estate', 'staff_houses.php'], ['staff_cities.php?action=editcity', 'Cities', 'manage_cities', 'travel', 'staff_cities.php'], ['staff_courses.php?action=editcourse', 'Courses', 'manage_courses', 'school education', 'staff_courses.php'],
        ['staff_battletent.php?action=editbot', 'Fighters', 'manage_challenge_bots', 'battle tent challenge bot', 'staff_battletent.php'], ['staff_crafting.php', 'Recipes', 'manage_items', 'crafting workshop'], ['staff_gangs.php?action=gedit', 'Gangs', 'manage_gangs', 'war credit record', 'staff_gangs.php'], ['staff_forums.php?action=editforum', 'Forums', 'manage_forums', '', 'staff_forums.php'],
        ['staff_eye.php', 'The Eye', 'administrator', 'map world live overview cities history slider big screen monitor', 'staff_eye.php'], ['staff_residents.php', 'Residents', 'administrator', 'computer players npc population target pause'], ['staff_twelve.php', 'The Twelve', 'administrator', 'ai characters claude haiku cast bots cap spend pause diary'], ['staff_strings.php', 'The Strings', 'administrator', 'war sickness disease flood economy event crackdown boom slump gang government scandal robbery police', 'staff_strings.php'], ['staff_acts.php', 'Acts of God', 'administrator', 'disaster fire earthquake quake storm heatwave winter cold harvest gold rush comet weather relief god event'], ['staff_harrow.php', 'Old Man Harrow', 'administrator', 'residents vault cut share rate dons orders plot strike reveal'], ['staff_under.php', 'The underworld', 'administrator', 'gangs residents plans aims betrayal traitor informer truce peace bureau detective raid case warrant bent coup split heir'], ['staff_god.php', 'The Hand', 'administrator', 'god bless curse chosen one resident life fate talent whisper raise world now doors', 'staff_god.php'], ['staff_nations.php', 'Nations', 'administrator', 'cities relations war front laws unrest protest coup rising deals trade embargo border pact don'], ['staff_faith.php', 'Faith', 'administrator', 'faith prayers prophet omen chapel god believers preacher sign'], ['staff_world.php', 'Ready-made city', 'administrator', 'install content'], ['staff_secrets.php', 'Secrets', 'administrator', 'hunt puzzle hidden keepsake'], ['staff_dirt.php', 'Darkroom', 'administrator', 'blackmail demand photograph void false notes counterfeit'], ['staff_spies.php', 'Spies and treaties', 'administrator', 'double agent hearing alliance pact bond dowry escrow void']]],
    'Economy' => ['chart', [['staff_dashboard.php', 'How it is doing', '', 'dashboard figures statistics chart'], ['staff_bank.php', 'The Reserve', 'administrator', 'central bank rate interest print burn money price cap bailout tax holiday savings house fail inflation wages rent strike'], ['staff_store.php', 'The store', 'administrator', 'donations packs prices orders refunds gift codes stripe paypal takings', 'staff_store.php'], ['staff_ledger.php', 'Ledger', ['administrator', 'manage_users'], 'money history'], ['staff_logs.php?action=cashlogs', 'Transfers', 'view_logs', 'cash gold bank items sent attacks', 'staff_logs.php'], ['staff_users.php?action=masscredit', 'Pay everybody', 'credit_all_users', 'mass payment', 'staff_users.php?action=masscreditsub'],
        ['staff_special.php?action=givedpform', 'Give a store pack', 'manage_donator_packs', 'give donator membership gift', 'staff_special.php?action=givedpsub']]],
    'Staff' => ['shield', [['staff_roles.php', 'The ladder', ['manage_roles', 'manage_staff'], 'ranks roles permissions limits grant revoke promote tag colour', 'staff_roles.php'], ['staff_team.php', 'The team', '', 'duty hours cases decisions counts lounge'], ['staff_apply.php', 'Applications', '', 'hire apply vote'], ['staff_benefits.php', 'Benefits', 'administrator', 'wage badge tag keepsake month lounge'],
        ['staff_logs.php?action=stafflogs', 'What staff did', 'view_logs', 'history log undo'], ['staff_names.php', 'Borrowed names', 'administrator', 'reserved impersonate']]],
    'Messages' => ['mail', [['staff.php?action=announce', 'Announce', 'administrator', 'announcement'], ['staff_special.php?action=massmailer', 'Mail everybody', 'mass_mail', 'mass mail'], ['staff_special.php?action=editnews', 'Newspaper', 'edit_newspaper', '', 'staff_special.php?action=subnews'], ['staff_polls.php?action=spoll', 'Polls', 'manage_polls', 'vote', 'staff_polls.php'], ['staff_contests.php', 'Contests', 'manage_contests', 'prize'], ['staff_crisis.php', 'Great events', 'manage_crises', 'crisis city flood strike start stop'],
        ['staff_logs.php?action=maillogs', 'Read mail', 'view_logs', 'mail log']]],
    'Settings' => ['gear', [['staff.php?action=basicset', 'Every setting', 'administrator', 'name paypal registration'], ['staff_look.php', 'Look of the game', 'administrator', 'colour logo'], ['staff_health.php', 'Health', 'administrator', 'server backup'], ['staff.php?action=fire-cron', 'Timed jobs', 'administrator', 'cron run'], ['staff_logs.php?action=cron-fails', 'Failed jobs', 'view_logs', 'cron']]],
];

/** The areas this member of staff can use, each with only the pages they can use: area => [[address, words], ...]. */
function staff_menu(): array
{
    return once('staff_menu', function (): array {
        $out = [];
        foreach (MCC_STAFF_MENU as $area => [, $links]) {
            foreach ($links as $l) {
                if ($l[2] === '' || staff_can($l[2])) {
                    $out[$area][] = [$l[0], $l[1]];
                }
            }
        }
        return $out;
    });
}

/** Where we are: [area, address of the tab]. The page and its ?action= pick it; a page on its own stands for all its actions. */
function staff_where(): array
{
    return once('staff_where', function (): array {
        $here = ui_here();
        $action = is_string($_GET['action'] ?? null) ? $_GET['action'] : '';
        $full = $action === '' ? $here : "{$here}?action={$action}";
        $loose = null;
        foreach (MCC_STAFF_MENU as $area => [, $links]) {
            foreach ($links as $l) {
                $also = array_filter(explode(' ', $l[4] ?? ''));
                if ($l[0] === $full || in_array($full, $also, true)) {
                    return [$area, $l[0]];
                }
                if ($loose === null && (in_array($here, $also, true) || strtok($l[0], '?') === $here)) {
                    $loose = [$area, $l[0]];
                }
            }
        }
        return $loose ?? [['jailuser.php' => 'Players', 'mailban.php' => 'Players', 'staffnotes.php' => 'Players', 'staff_lounge.php' => ''][$here] ?? 'Today', ''];
    });
}

/** How many things wait in each area: area => number. */
function staff_badges(): array
{
    $w = staff_waiting();
    $mine = staff_can('manage_staff') ? $w['apply'] : 0;               // whoever decides on them has them on the desk; the rest only vote
    return ['Reports' => $w['report'] + $w['ticket'] + $w['ask'] + $w['appeal'] + $w['door'] + $mine, 'Staff' => $w['apply'] - $mine];
}

/** The rail: the eight areas, and the way back to the game. */
function staff_side(): string
{
    [$now] = staff_where();
    $n = staff_badges();
    $out = '';
    foreach (staff_menu() as $area => $links) {
        $out .= "<a href='" . e($links[0][0]) . "' class='rail-a" . ($area === $now ? ' on' : '') . "'" . ($area === $now ? " aria-current='page'" : '') . '>' . ui_icon(MCC_STAFF_MENU[$area][0], 22) . "<span>{$area}</span>" . (($n[$area] ?? 0) > 0 ? "<em aria-label='{$n[$area]} waiting'>{$n[$area]}</em>" : '') . '</a>';
    }
    return $out;
}

/** The bar along the bottom of a phone: four areas, and the rest behind More. */
function staff_bar(): string
{
    [$now] = staff_where();
    $n = staff_badges();
    $out = '';
    $menu = staff_menu();
    $four = array_slice(array_keys(array_intersect_key($menu, ['Today' => 1, 'Players' => 1, 'Reports' => 1, 'World' => 1]) + $menu), 0, 4);
    foreach ($four as $area) {
        $out .= "<a href='" . e($menu[$area][0][0]) . "'" . ($area === $now ? " class='on' aria-current='page'" : '') . '>' . ui_icon(MCC_STAFF_MENU[$area][0], 22) . "<span>{$area}</span>" . (($n[$area] ?? 0) > 0 ? "<em aria-label='{$n[$area]} waiting'>{$n[$area]}</em>" : '') . '</a>';
    }
    return "<nav class='tabbar staff-bar' aria-label='Staff areas'>{$out}<label for='navt'" . (in_array($now, $four, true) ? '' : " class='on'") . '>' . ui_icon('menu', 22) . '<span>More</span></label></nav>';
}

/** The search box that heads every staff page. js/page/staff-ui.js fills the list under it as you type; without a script it opens the results as a page. */
function staff_search_box(): string
{
    return "<form class='desk-find' action='staff_find.php' method='get' role='search'>" . ui_icon('search', 20) . "<input type='search' name='q' value='" . e(ui_here() === 'staff_find.php' ? in_str('q', 60, '', $_GET) : '') . "' placeholder='Find a player, item, crime or setting' aria-label='Find a player, item, crime or setting' autocomplete='off' maxlength='60' /><kbd aria-hidden='true'>/</kbd><div class='desk-found' hidden></div></form>";
}

/** The pages of the area we are in, as tabs. '' when there is only one. */
function staff_tabs(): string
{
    [$area, $tab] = staff_where();
    $links = staff_menu()[$area] ?? [];
    if (count($links) < 2) {
        return '';
    }
    $n = staff_waiting();
    $wait = ['staff_queue.php' => staff_badges()['Reports'], 'staff_tickets.php' => $n['ticket'], 'staff_apply.php' => $n['apply'], 'staff_door.php' => $n['door']];
    $out = '';
    foreach ($links as [$href, $words]) {
        $out .= "<a href='" . e($href) . "'" . ($href === $tab ? " class='on' aria-current='page'" : '') . '>' . e($words) . (($wait[$href] ?? 0) > 0 ? " <em>{$wait[$href]}</em>" : '') . '</a>';
    }
    return "<nav class='desk-tabs' aria-label='{$area}'>{$out}</nav>";
}

/* ---- settings ---- */

/** The settings the game came with: name => [label, kind, choices or null, group, hint]. Nothing outside this list and MCC_STAFF_OPTIONS can be written from a form. */
const MCC_BASIC_SETTINGS = [
    'game_name' => ['Game name', 'name', null, 'The game', 'On the menu, the front door and in mail.'], 'game_owner' => ['Game owner', 'name', null, 'The game', 'Who players are told to turn to.'], 'game_description' => ['Description', 'long', null, 'The game', 'On the page people see before they join.'],
    'paypal' => ['PayPal address', 'email', null, 'Money from players', 'Where PayPal sends store payments. Stripe is set up on the store page.'],
    'regcap_on' => ['Picture check when registering', 'choice', ['0' => 'Off', '1' => 'On'], 'Keeping bots out', ''],
    'validate_on' => ['Gym and crime check', 'choice', ['0' => 'Off', '1' => 'On'], 'Keeping bots out', 'Players prove they are at the keyboard before training or doing crimes.'],
    'validate_period' => ['How often players are checked', 'choice', ['5' => 'Every 5 minutes', '15' => 'Every 15 minutes', '60' => 'Every hour', 'login' => 'Every login'], 'Keeping bots out', ''],
    'sendcrys_on' => ['Sending gold', 'choice', ['0' => 'Off', '1' => 'On'], 'Between players', ''], 'sendbank_on' => ['Bank transfers', 'choice', ['0' => 'Off', '1' => 'On'], 'Between players', ''],
    'ct_refillprice' => ['Energy refill, gold', 'number', null, 'Prices', ''], 'ct_iqpercrys' => ['IQ per gold', 'number', null, 'Prices', ''], 'ct_moneypercrys' => ['Money per gold', 'number', null, 'Prices', ''],
    'use_timestamps_over_crons' => ['Run timed jobs from page loads', 'choice', ['0' => 'Off (the server runs them)', '1' => 'On'], 'The engine room', 'On if your host has no cron. It can stay on beside clock.php.'],
];

/** Every setting there is, for the search box: name => [label, kind, choices, group, hint, 'page' => where it is changed]. */
function staff_settings_all(): array
{
    $out = [];
    foreach (MCC_BASIC_SETTINGS as $name => $s) {
        $out[$name] = $s + ['page' => 'staff.php?action=basicset'];
    }
    foreach (MCC_STAFF_OPTIONS as $name => $s) {
        $out[$name] = $s + ['page' => 'staff_benefits.php'];
    }
    return $out;
}
