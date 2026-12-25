<?php
declare(strict_types=1);

/**
 * Staff ranks: who outranks whom, how far each rank reaches, and how a member of staff looks wherever a name is shown.
 *
 * A role (staff_roles) is what somebody may do. A rank (v4_staff_ranks, one row for each role) is where the role stands, how it
 * looks and its limits. A role without a row keeps working as it always did: its place is worked out from its permissions
 * and it has no limits. Somebody with several roles has every permission of all of them, the highest place and the widest limits.
 *
 * The one rule everything here serves: nobody acts on their own account, or on somebody who stands level with them or higher.
 * Administrators are outside it; that they cannot lock the last of themselves out is role_change()'s business.
 */
const MCC_STAFF_AWAY = 1800;               // seconds without a page before somebody on duty counts as away
const MCC_STAFF_BEAT = 60;                 // seconds between two marks of time on duty; a gap longer than five of these does not count
/** Name colours for staff: each reads on the game's panels, and none can be mistaken for one a player can buy. */
const MCC_STAFF_COLOURS = ['#FF7A5C' => 'Signal red', '#F3DFA2' => 'Champagne', '#7FA6FF' => 'Steel blue', '#5FEFE0' => 'Aqua', '#F57CE6' => 'Magenta', '#B8C4D6' => 'Silver', '#D99A78' => 'Copper', '#B6F5C8' => 'Mint'];
const MCC_STAFF_EFFECTS = ['plain' => 'Plain', 'two' => 'Two-tone', 'sheen' => 'Slow sheen', 'glow' => 'Glow'];
/** The emblems, drawn on a 24 by 24 square. Filled shapes, so they read at 12 pixels. */
const MCC_STAFF_EMBLEMS = [
    'shield' => ['Shield', 'M12 2l8 3v6c0 5.5-3.5 9-8 11-4.5-2-8-5.5-8-11V5z'],
    'star' => ['Star', 'M12 2l3 6.6 7 .8-5.2 4.8 1.4 7L12 17.7 5.8 21.200l1.4-7L2 9.400l7-.8z'],
    'crown' => ['Crown', 'M3 7l4.5 4L12 4l4.5 7L21 7l-2 11H5zM5 20h14v2H5z'],
    'key' => ['Key', 'M8 6a5 5 0 104.6 7H16v3h3v-3h3v-3h-9.400A5 5 0 008 6zm0 3a2 2 0 110 4 2 2 0 010-4z'],
    'eye' => ['Eye', 'M12 5C6.5 5 3 9 1.5 12 3 15 6.5 19 12 19s9-4 10.5-7C21 9 17.5 5 12 5zm0 3a4 4 0 110 8 4 4 0 010-8zm0 2.200a1.8 1.8 0 100 3.6 1.8 1.8 0 000-3.600z'],
    'scales' => ['Scales', 'M11 2h2v2.200l6 1.3 3 7.500c0 2-1.6 3-3.5 3S15 15 15 13l2.5-6L13 6.200V19h4v2H7v-2h4V6.200L6.5 7 9 13c0 2-1.6 3-3.5 3S2 15 2 13l3-7.5 6-1.300z'],
    'lantern' => ['Lantern', 'M9 2h6v2h-2v2h4l1 3-1 9H7L6 9l1-3h4V4H9zm3 7c-2 2-2.5 3.3-2.5 4.500a2.5 2.5 0 005 0C14.5 12.3 14 11 12 9zM6 20h12v2H6z'],
    'badge' => ['Badge', 'M12 1l2.6 2.7 3.7-.6.5 3.7 3.4 1.600L20.5 12l1.7 3.6-3.4 1.6-.5 3.7-3.7-.6L12 23l-2.6-2.7-3.7.6-.5-3.7-3.4-1.600L3.5 12 1.8 8.400l3.4-1.6.5-3.7 3.7.6zm0 6.500a4.5 4.5 0 100 9 4.5 4.5 0 000-9z'],
];
/** What a rank can be held to: column => [words, unit, how the number is read]. */
const MCC_STAFF_LIMITS = ['max_mute' => ['Longest mute', 'minutes'], 'max_ban' => ['Longest mail or forum ban', 'days'], 'max_jail' => ['Longest federal jail', 'days'],
    'day_money' => ['Money to give away in a day', 'dollars'], 'day_crystals' => ['Gold to give away in a day', 'gold']];
/** The ladder a game can start from: name => [place, tag, emblem, colour, second colour, effect, about, limits in the order above, permissions]. */
const MCC_STAFF_LADDER = [
    'Helper' => [20, 'Helper', 'lantern', '#B6F5C8', '#5FEFE0', 'plain', 'Answers questions and keeps the chat civil.', [60, 0, 0, 0, 0], ['use_staff_forums', 'manage_player_reports', 'manage_punishments']],
    'Moderator' => [40, 'Mod', 'shield', '#5FEFE0', '#B8C4D6', 'plain', 'Keeps the peace.', [1440, 3, 2, 0, 0], ['use_staff_forums', 'manage_player_reports', 'manage_punishments', 'view_logs']],
    'Senior Moderator' => [50, 'Senior Mod', 'scales', '#7FA6FF', '#B8C4D6', 'two', 'Hears appeals and signs off what Moderators cannot.', [10080, 14, 14, 0, 0], ['use_staff_forums', 'manage_player_reports', 'manage_punishments', 'view_logs', 'view_user_inventory', 'manage_forums']],
    'Game Master' => [60, 'GM', 'star', '#F57CE6', '#F3DFA2', 'two', 'Runs contests, polls and the paper, and puts right what the game got wrong.', [10080, 14, 14, 25000, 10], ['use_staff_forums', 'manage_player_reports', 'manage_punishments', 'view_logs', 'view_user_inventory', 'manage_forums', 'credit_user', 'credit_item', 'manage_contests', 'manage_polls', 'edit_newspaper']],
    'Head of Staff' => [80, 'Head', 'key', '#F3DFA2', '#D99A78', 'sheen', 'Looks after the team.', [null, null, null, 100000, 50], ['use_staff_forums', 'manage_player_reports', 'manage_punishments', 'view_logs', 'view_user_inventory', 'manage_forums', 'credit_user', 'credit_item', 'manage_contests', 'manage_polls', 'edit_newspaper', 'mass_mail', 'manage_gangs', 'manage_users', 'manage_staff', 'manage_roles']],
];

/* ---- ranks and the people in them ---- */

/** A role's rank from its row joined to v4_staff_ranks (staff_rank_sql()), with what stands in for a missing row. */
function staff_rank_from(array $r): array
{
    $admin = (int)$r['administrator'] === 1;
    $holds = 0;
    foreach ($r as $k => $v) {
        $holds += !str_starts_with($k, 'k_') && !str_starts_with($k, 'p_') && !in_array($k, ['id', 'name', 'userid', 'administrator', 'username'], true) && $v ? 1 : 0;
    }
    $row = $r['k_role'] !== null;
    $rank = ['role' => (int)$r['id'], 'name' => (string)$r['name'], 'admin' => $admin, 'set' => $row,
        'seniority' => $admin ? 100 : ($row ? min(99, (int)$r['k_seniority']) : min(90, 10 + 3 * $holds)),
        'tag' => $row && $r['k_tag'] !== '' ? (string)$r['k_tag'] : ($admin ? 'Admin' : substr(html_entity_decode((string)$r['name'], ENT_QUOTES, 'ISO-8859-1'), 0, 16)),
        'emblem' => isset(MCC_STAFF_EMBLEMS[$r['k_emblem'] ?? '']) ? $r['k_emblem'] : ($admin ? 'crown' : 'shield'),
        'colour' => isset(MCC_STAFF_COLOURS[$r['k_colour'] ?? '']) ? $r['k_colour'] : ($admin ? '#FF7A5C' : '#7FA6FF'),
        'colour2' => isset(MCC_STAFF_COLOURS[$r['k_colour2'] ?? '']) ? $r['k_colour2'] : '#F3DFA2',
        'effect' => isset(MCC_STAFF_EFFECTS[$r['k_effect'] ?? '']) ? $r['k_effect'] : 'plain', 'about' => (string)($r['k_about'] ?? '')];
    foreach (MCC_STAFF_LIMITS as $k => $_) {
        $rank[$k] = $admin || !$row || $r["k_{$k}"] === null ? null : (int)$r["k_{$k}"];
    }
    return $rank;
}

const MCC_STAFF_RANK_SQL = '`r`.*, `k`.`role` AS `k_role`, `k`.`seniority` AS `k_seniority`, `k`.`tag` AS `k_tag`, `k`.`emblem` AS `k_emblem`, `k`.`colour` AS `k_colour`, `k`.`colour2` AS `k_colour2`, `k`.`effect` AS `k_effect`,
    `k`.`about` AS `k_about`, `k`.`max_mute` AS `k_max_mute`, `k`.`max_ban` AS `k_max_ban`, `k`.`max_jail` AS `k_max_jail`, `k`.`day_money` AS `k_day_money`, `k`.`day_crystals` AS `k_day_crystals`';

/** Every rank there is, highest first: role number => rank. */
function staff_ranks(): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT ' . MCC_STAFF_RANK_SQL . ' FROM `staff_roles` AS `r` LEFT JOIN `v4_staff_ranks` AS `k` ON `k`.`role` = `r`.`id`') as $r) {
        $out[(int)$r['id']] = staff_rank_from($r) + ['may' => array_keys(array_filter(array_diff_key($r, ['id' => 1, 'name' => 1]), fn ($v, $k) => $v && !str_starts_with($k, 'k_'), ARRAY_FILTER_USE_BOTH))];
    }
    uasort($out, fn (array $a, array $b): int => [$b['seniority'], $a['role']] <=> [$a['seniority'], $b['role']]);
    return $out;
}

/**
 * Everybody who is, or was, on the staff: userid => their rank and what is remembered of them. One query a page however
 * many names are shown; $again asks afresh after a change.
 */
function staff_people(bool $again = false): array
{
    global $db;
    if (!$again && isset($GLOBALS['mcc_staff_people'])) {
        return $GLOBALS['mcc_staff_people'];
    }
    $out = [];
    $mind = '`p`.`motto` AS `p_motto`, `p`.`hidden` AS `p_hidden`, `p`.`duty` AS `p_duty`, `p`.`seen` AS `p_seen`, `p`.`since` AS `p_since`, `p`.`trial` AS `p_trial`, `p`.`former` AS `p_former`, `p`.`was` AS `p_was`';
    foreach ($db->all('SELECT `x`.`userid`, `x`.`username`, ' . MCC_STAFF_RANK_SQL . ", {$mind} FROM (SELECT `userid`, `staff_role` FROM `users_roles` WHERE `staff_role` > 0 UNION SELECT `userid`, 0 FROM `v4_staff_people` WHERE `former` > 0) AS `h`
        INNER JOIN `users` AS `x` ON `x`.`userid` = `h`.`userid` LEFT JOIN `staff_roles` AS `r` ON `r`.`id` = `h`.`staff_role` LEFT JOIN `v4_staff_ranks` AS `k` ON `k`.`role` = `r`.`id` LEFT JOIN `v4_staff_people` AS `p` ON `p`.`userid` = `h`.`userid`") as $r) {
        $id = (int)$r['userid'];
        $on = $r['id'] !== null;
        if (!$on && isset($out[$id])) {
            continue;
        }
        $rank = $on ? staff_rank_from($r) : null;
        $was = $out[$id] ?? null;
        if ($rank !== null && $was !== null && $was['staff']) {              // a second role: the higher one shows, and the wider limit counts
            foreach (MCC_STAFF_LIMITS as $k => $_) {
                $rank[$k] = $was[$k] = $rank[$k] === null || $was[$k] === null ? null : max($rank[$k], $was[$k]);
            }
            $out[$id] = array_merge($was, $rank['seniority'] > $was['seniority'] ? $rank : array_intersect_key($rank, MCC_STAFF_LIMITS), ['admin' => $was['admin'] || $rank['admin'], 'roles' => [...$was['roles'], $rank['role']]]);
            continue;
        }
        $duty = (int)$r['p_duty'] > 0 && (int)$r['p_seen'] > time() - MCC_STAFF_AWAY;
        $out[$id] = ($rank ?? []) + ['id' => $id, 'username' => (string)$r['username'], 'staff' => $on, 'roles' => $on ? [$rank['role']] : [], 'motto' => (string)$r['p_motto'], 'hidden' => (int)$r['p_hidden'] === 1, 'duty' => $on && $duty,
            'seen' => (int)$r['p_seen'], 'since' => (int)$r['p_since'], 'trial' => (int)$r['p_trial'], 'former' => $on ? 0 : (int)$r['p_former'], 'was' => (string)$r['p_was']];
    }
    return $GLOBALS['mcc_staff_people'] = $out;
}

/** Somebody on the staff now, or null. */
function staff_member(int $userid): ?array
{
    $p = staff_people()[$userid] ?? null;
    return $p !== null && $p['staff'] ? $p : null;
}

/** Where somebody stands: 0 for a player, 100 for an administrator. Always from the database: this decides what is allowed. */
function staff_place(int $userid): int
{
    global $db;
    $best = 0;
    foreach ($db->all('SELECT ' . MCC_STAFF_RANK_SQL . ' FROM `users_roles` AS `ur` INNER JOIN `staff_roles` AS `r` ON `r`.`id` = `ur`.`staff_role` LEFT JOIN `v4_staff_ranks` AS `k` ON `k`.`role` = `r`.`id` WHERE `ur`.`userid` = ?', [$userid]) as $r) {
        $best = max($best, staff_rank_from($r)['seniority']);
    }
    return $best;
}

/** How far this member of staff may go with something, or null for as far as they like. On trial it is half. $what is a key of MCC_STAFF_LIMITS. */
function staff_limit(string $what, ?int $who = null): ?int
{
    global $userid;
    $me = staff_member($who ?? (int)$userid);
    if ($me === null) {
        return 0;
    }
    if ($me['admin'] || $me[$what] === null) {
        return null;
    }
    return $me['trial'] > time() ? intdiv($me[$what], 2) : $me[$what];
}

/** A limit in words: "2 days", "No limit", "Has to ask". */
function staff_limit_words(string $what, ?int $n): string
{
    return match (true) {
        $n === null => 'No limit',
        $n === 0 => 'Has to ask',
        $what === 'max_mute' => staff_minutes($n),
        $what === 'day_money' => money_formatter($n) . ' a day',
        $what === 'day_crystals' => number_format($n) . ' a day',
        default => staff_count($n, 'day'),
    };
}

function staff_minutes(int $n): string
{
    return $n % 1440 === 0 ? staff_count(intdiv($n, 1440), 'day') : ($n % 60 === 0 ? staff_count(intdiv($n, 60), 'hour') : staff_count($n, 'minute'));
}

/**
 * Whether you may make, change, hand out or take away a role. An administrator may. Anybody else only when it stands below their
 * own, holds nothing they do not hold, and is held to limits no wider than theirs.
 */
function staff_role_reach(array $may, int $seniority, array $limits): bool
{
    global $userid;
    $mine = staff_permissions((int)$userid);
    if (isset($mine['administrator'])) {
        return true;
    }
    foreach (array_keys(array_filter($may)) as $p) {
        if (!isset($mine[$p])) {
            return false;
        }
    }
    foreach (MCC_STAFF_LIMITS as $k => $_) {
        $my = staff_limit($k);
        if ($my !== null && (($limits[$k] ?? null) === null || $limits[$k] > $my)) {
            return false;
        }
    }
    return $seniority < staff_place((int)$userid);
}

/** Whether a role can give things to players, or has something to give away in a day. */
function staff_role_gives(array $may, array $limits): bool
{
    return array_intersect(['credit_user', 'credit_item', 'manage_contests'], array_keys(array_filter($may))) !== [] || ($limits['day_money'] ?? null) !== 0 || ($limits['day_crystals'] ?? null) !== 0;
}

/* ---- what the owner can choose ---- */

/**
 * Every choice about staff, on staff_benefits.php and in the settings search: name => [words, kind, default, group, hint].
 * Stored in the settings table, where '' is the default here.
 */
const MCC_STAFF_OPTIONS = [
    'staff_mark' => ['Coloured names and tags', 'check', 1, 'How they show', 'Everywhere a name is shown.'],
    'staff_frame' => ['A frame round their portrait on their profile', 'check', 1, 'How they show', ''],
    'staff_hide_ok' => ['Staff may hide their tag while off duty', 'check', 1, 'How they show', 'For playing in peace. You still see who is who.'],
    'staff_former' => ['Former staff keep a small mark', 'check', 1, 'How they show', ''],
    'staff_page' => ['The page players can meet the staff on', 'check', 1, 'What they get', ''],
    'staff_lounge' => ['The staff lounge', 'check', 1, 'What they get', 'A back room with its own chat. It changes nothing in the game.'],
    'staff_keeps' => ['A keepsake for each year served', 'check', 1, 'What they get', 'Shown on their profile. It cannot be sold.'],
    'staff_month' => ['Member of the month, by players\' votes', 'check', 1, 'What they get', ''],
    'staff_wage' => ['A weekly wage for work done', 'check', 1, 'The wage', 'Paid each Monday for the week before. It never counts punishments.'],
    'staff_wage_case' => ['For each case closed', 'number', 250, 'The wage', ''],
    'staff_wage_ticket' => ['For each ticket answered', 'number', 250, 'The wage', ''],
    'staff_wage_hour' => ['For each hour on duty', 'number', 100, 'The wage', ''],
    'staff_wage_cap' => ['The most in a week', 'number', 5000, 'The wage', ''],
    'staff_boards' => ['Leave staff off the leaderboards', 'check', 0, 'Fair play', 'Staff never win contest prizes, whatever you tick here.'],
    'staff_apply_open' => ['Applications are open', 'check', 0, 'Applying', ''],
    'staff_apply_ask' => ['Your questions, one on each line', 'long', "Why do you want to help here?\nWhat hours are you usually on?\nTwo players accuse each other and neither has proof. What do you do?", 'Applying', 'Up to eight.'],
    'staff_apply_level' => ['Lowest level', 'number', 10, 'Applying', ''],
    'staff_apply_days' => ['Days since they joined', 'number', 30, 'Applying', ''],
    'staff_apply_clean' => ['Days without a punishment', 'number', 60, 'Applying', ''],
    'staff_apply_wait' => ['Days before trying again', 'number', 30, 'Applying', ''],
];

/** What the owner chose, or the default. Numbers and ticks come back as int. */
function staff_opt(string $name): int|string
{
    global $set;
    $kept = (string)($set[$name] ?? '');
    $kind = MCC_STAFF_OPTIONS[$name][1];
    return $kind === 'long' ? ($kept === '' ? MCC_STAFF_OPTIONS[$name][2] : typed_back($kept)) : (int)($kept === '' ? MCC_STAFF_OPTIONS[$name][2] : $kept);
}

/** Write one setting, for this page as well. */
function setting_put(string $name, string $value): void
{
    global $db, $set;
    if ($db->exec('UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = ?', [$value, $name]) < 1 && $db->value('SELECT 1 FROM `settings` WHERE `conf_name` = ?', [$name]) === null) {
        $db->insert('settings', ['conf_name' => $name, 'conf_value' => $value, 'data_type' => 'string']);
    }
    $set[$name] = $value;
}

/* ---- how they look ---- */

function staff_emblem(string $emblem, int $size = 12): string
{
    return "<svg class='em' viewBox='0 0 24 24' width='{$size}' height='{$size}' fill='currentColor' fill-rule='evenodd' aria-hidden='true'><path d='" . (MCC_STAFF_EMBLEMS[$emblem] ?? MCC_STAFF_EMBLEMS['shield'])[1] . "'/></svg>";
}

/** A rank's tag: its emblem and its word in its colour. */
function staff_tag(array $rank, string $more = ''): string
{
    return "<span class='sg{$more}' style='--sc:{$rank['colour']}' title='" . e($rank['name']) . ", on the staff'>" . staff_emblem($rank['emblem']) . e($rank['tag']) . '</span>';
}

/** The mark of somebody who has left the staff. */
function staff_former_tag(array $p): string
{
    return "<span class='sg was' title='Was on the staff" . ($p['was'] !== '' ? ': ' . e($p['was']) : '') . "'>" . staff_emblem('shield') . 'Former staff</span>';
}

/** The record of a member of staff whose mark shows to whoever is looking now, or null. An administrator sees through a hidden one. */
function staff_shown(int $userid): ?array
{
    $p = staff_member($userid);
    if ($p === null || !staff_opt('staff_mark')) {
        return null;
    }
    $quiet = $p['hidden'] && !$p['duty'] && staff_opt('staff_hide_ok');
    return !$quiet || (staff_member((int)($GLOBALS['userid'] ?? 0))['admin'] ?? false) ? $p + ['quiet' => $quiet] : null;
}

/**
 * A name as staff wear it, or null when it should be shown as any other. $name is HTML. perk_name(), people_name() and the
 * chat ask this; staff_dress() does the pages that print a plain name in a link to a profile.
 */
function staff_name(int $userid, string $name, bool $tag = true): ?string
{
    $p = staff_shown($userid);
    if ($p !== null) {
        return "<span class='sn fx-{$p['effect']}' style='--sc:{$p['colour']};--sd:{$p['colour2']}'>{$name}</span>" . ($tag ? ' ' . staff_tag($p, $p['quiet'] ? ' quiet' : '') : '');
    }
    $was = staff_people()[$userid] ?? null;
    return $tag && $was !== null && $was['former'] > 0 && staff_opt('staff_mark') && staff_opt('staff_former') ? "{$name} " . staff_former_tag($was) : null;
}

/**
 * The page on its way out: a plain link to the profile of somebody on the staff gets their colour and tag, so a page that
 * prints names itself needs no change. It only touches <a href='viewuser.php?u=ID'>exactly their name</a>.
 */
function staff_dress(string $page): string
{
    if (empty($GLOBALS['mcc_staff_people']) || !str_contains($page, 'viewuser.php?u=')) {
        return $page;
    }
    return preg_replace_callback('~(<a\b[^>]*\bhref=(["\'])viewuser\.php\?u=(\d{1,10})\2[^>]*>)([^<]{1,200})</a>~', function (array $m): string {
        $p = $GLOBALS['mcc_staff_people'][(int)$m[3]] ?? null;
        $worn = $p !== null && html_entity_decode($m[4], ENT_QUOTES, 'ISO-8859-1') === $p['username'] ? staff_name((int)$m[3], $m[4]) : null;
        return $worn === null ? $m[0] : "{$m[1]}{$worn}</a>";
    }, $page) ?? $page;
}

/** ' AND ...' for whatever puts players in order or speaks of them: none of the Twelve (Cast.php), who have a table of their own, and no staff, when the owner has ticked that. $u is the users table's name in the query; it may have been joined and not found. */
function staff_off_boards(string $u = 'u'): string
{
    return cast_not_sql("COALESCE(`{$u}`.`userid`, 0)") . staff_off_boards_only($u);
}

/** The same for staff alone: the Twelve may be followed, and stand on a wall they raced for. */
function staff_off_boards_only(string $u = 'u'): string
{
    return staff_opt('staff_boards') ? " AND NOT EXISTS (SELECT 1 FROM `users_roles` AS `sx` WHERE `sx`.`userid` = `{$u}`.`userid` AND `sx`.`staff_role` > 0)" : '';
}

/* ---- names nobody may borrow ---- */

/** Refused anywhere in a name, and refused as a whole word. */
const MCC_STAFF_WORDS = ['administrator', 'administration', 'admin', 'moderator', 'gamemaster', 'gamestaff', 'staffmember', 'headofstaff', 'officialstaff', 'support team', 'webmaster', 'sysop'];
const MCC_STAFF_WHOLE = ['staff', 'mod', 'mods', 'gm', 'owner', 'helper', 'support', 'system', 'official', 'developer'];

/** A name with its disguises off: letters written as digits or signs, letters of another alphabet, and doubled letters. Words stay apart. */
function staff_unmask(string $name): string
{
    $s = html_entity_decode(html_entity_decode($name, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $s = mb_check_encoding($s, 'UTF-8') ? $s : mb_convert_encoding($s, 'UTF-8', 'Windows-1252');
    $s = mb_strtolower(preg_replace('/[\x{200B}-\x{200F}\x{2060}\x{FEFF}\x{00AD}\x{0300}-\x{036F}]/u', '', $s) ?? $s, 'UTF-8');
    // full-width letters are plain ones moved along by a fixed distance
    $s = preg_replace_callback('/[\x{FF01}-\x{FF5E}]/u', fn (array $m): string => mb_chr(mb_ord($m[0], 'UTF-8') - 0xFEE0, 'UTF-8'), $s) ?? $s;
    $s = strtr($s, ["\u{E0}" => 'a', "\u{E1}" => 'a', "\u{E2}" => 'a', "\u{E3}" => 'a', "\u{E4}" => 'a', "\u{E5}" => 'a', "\u{E8}" => 'e', "\u{E9}" => 'e', "\u{EA}" => 'e', "\u{EB}" => 'e', "\u{EC}" => 'i', "\u{ED}" => 'i', "\u{EE}" => 'i', "\u{EF}" => 'i', "\u{F1}" => 'n', "\u{F2}" => 'o', "\u{F3}" => 'o', "\u{F4}" => 'o', "\u{F5}" => 'o', "\u{F6}" => 'o', "\u{F8}" => 'o',
        "\u{F9}" => 'u', "\u{FA}" => 'u', "\u{FB}" => 'u', "\u{FC}" => 'u', "\u{161}" => 's', "\u{DF}" => 's',
        "\u{430}" => 'a', "\u{435}" => 'e', "\u{43E}" => 'o', "\u{440}" => 'p', "\u{441}" => 'c', "\u{443}" => 'y', "\u{445}" => 'x', "\u{456}" => 'i', "\u{455}" => 's', "\u{442}" => 't', "\u{43C}" => 'm', "\u{43D}" => 'h', "\u{43A}" => 'k', "\u{501}" => 'd', "\u{578}" => 'n', "\u{43F}" => 'n', "\u{3B1}" => 'a', "\u{3BF}" => 'o', "\u{3B5}" => 'e', "\u{3B9}" => 'i', "\u{3BD}" => 'n', "\u{3C4}" => 't', "\u{3C3}" => 'o', "\u{3B4}" => 'd', "\u{131}" => 'i',
        '0' => 'o', '1' => 'i', '!' => 'i', '|' => 'i', '3' => 'e', '4' => 'a', '@' => 'a', '5' => 's', '$' => 's', '7' => 't', '+' => 't', '8' => 'b', '(' => 'c', 'vv' => 'w', 'ph' => 'f']);
    $s = trim((string)preg_replace('/[^a-z]+/', ' ', $s));
    return (string)preg_replace('/([a-z])\1+/', '$1', $s);
}

/** Whether a name is meant to be read as Old Man Harrow's (Harrow.php), however it is spelt. The city is called Harrow Cross, so his last name by itself has to be all of it. */
function staff_name_harrow(string $name): bool
{
    $tight = str_replace(' ', '', staff_unmask($name));
    foreach ([$tight, str_replace('l', 'i', $tight), str_replace('rn', 'm', $tight)] as $l) {
        if (str_contains($l, 'oldmanharow') || str_contains($l, 'oidmanharow') || in_array($l, ['harow', 'mrharow', 'misterharow', 'oldharow', 'oidharow'], true)) {
            return true;
        }
    }
    return false;
}

/** Why a name, gang name or gang tag may not be used, or ''. The words, the ranks of this game, and any spelling meant to look like them. */
function staff_name_taken(string $name): string
{
    $why = 'That name belongs to the staff of this game. Choose another.';
    if (staff_name_harrow($name)) {
        return 'That name is somebody else\'s. Choose another.';
    }
    $plain = staff_unmask($name);
    $tight = str_replace(' ', '', $plain);
    // l and I look alike in most letters, and so do rn and m
    $looks = array_unique([$tight, str_replace('l', 'i', $tight), str_replace('rn', 'm', $tight), str_replace('l', 'i', str_replace('rn', 'm', $tight))]);
    $squeeze = fn (string $w): string => (string)preg_replace('/([a-z])\1+/', '$1', str_replace(' ', '', $w));
    foreach (MCC_STAFF_WORDS as $w) {
        foreach ($looks as $l) {
            if (str_contains($l, $squeeze($w))) {
                // "badminton" holds the letters of admin and means no harm
                if ($w === 'admin' && !str_contains(str_replace('badminton', '', $l), 'admin')) {
                    continue;
                }
                return $why;
            }
        }
    }
    $whole = array_map($squeeze, MCC_STAFF_WHOLE);
    foreach (once('staff_rank_words', fn () => isset($GLOBALS['db']) ? $GLOBALS['db']->all('SELECT `r`.`name`, COALESCE(`k`.`tag`, \'\') AS `tag` FROM `staff_roles` AS `r` LEFT JOIN `v4_staff_ranks` AS `k` ON `k`.`role` = `r`.`id`') : []) as $r) {
        foreach ([$r['name'], $r['tag']] as $word) {
            $word = $squeeze(staff_unmask((string)$word));
            if (strlen($word) > 1) {
                $whole[] = $word;
            }
        }
    }
    foreach ($looks as $l) {
        if (in_array($l, $whole, true)) {
            return $why;
        }
    }
    foreach (preg_split('/\s+/', $plain) ?: [] as $word) {                 // "Staff Tony" and "GM_Tony"
        if (in_array($word, $whole, true) || in_array(str_replace('l', 'i', $word), $whole, true)) {
            return $why;
        }
    }
    // [StaffTony]: "staff" run into a name, but not Stafford, Falstaff or a flagstaff
    foreach ($looks as $l) {
        if (preg_match('/^staf(?!or|s?$)|staf$/', $l) && !preg_match('/(fa[li]|f[li]ag|pike|quarter|ha[li]f)staf$/', $l)) {
            return $why;
        }
    }
    return '';
}

/** Accounts and gangs that already have such a name, for administrators to look at. Nothing happens to them. */
function staff_name_borrowers(int $limit = 50): array
{
    global $db;
    $out = [];
    $staff = staff_people();
    $like = "REGEXP 'adm|harr|mod|staf|gam|sup|own|help|sys|off|dev|gm|web|[0-9@\$!|]'";
    foreach ($db->all("SELECT `userid`, `username` FROM `users` WHERE `user_level` > 0 AND `username` {$like} ORDER BY `laston` DESC LIMIT 5000") as $r) {
        if (count($out) < $limit && !($staff[(int)$r['userid']]['staff'] ?? false) && staff_name_taken((string)$r['username']) !== '') {
            $out[] = ['href' => "staff_player.php?u={$r['userid']}", 'name' => (string)$r['username'], 'what' => 'Player'];
        }
    }
    foreach ($db->all("SELECT `gangID`, `gangNAME`, `gangPREF` FROM `gangs` LIMIT 2000") as $r) {
        if (count($out) < $limit && (staff_name_taken((string)$r['gangNAME']) !== '' || ((string)$r['gangPREF'] !== '' && staff_name_taken((string)$r['gangPREF']) !== ''))) {
            $out[] = ['href' => "staff_gangs.php?action=gedit&gang={$r['gangID']}", 'name' => typed_back($r['gangNAME']) . ' [' . typed_back($r['gangPREF']) . ']', 'what' => 'Gang'];
        }
    }
    return $out;
}

/* ---- duty ---- */

/** Go on or off duty. */
function staff_duty(int $userid, bool $on): void
{
    global $db;
    $now = time();
    $db->exec('INSERT INTO `v4_staff_people` (`userid`, `duty`, `seen`, `since`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `duty` = VALUES(`duty`), `seen` = VALUES(`seen`), `since` = IF(`since` = 0, VALUES(`since`), `since`)', [$userid, $on ? $now : 0, $now, $now]);
    staff_people(true);
}

/** Count the time of somebody on duty while they are about. engine/boot.php calls it for staff; it writes once a minute at most. */
function staff_beat(int $userid): void
{
    global $db;
    $me = staff_member($userid);
    $now = time();
    if ($me === null || !$me['duty'] || $me['seen'] > $now - MCC_STAFF_BEAT) {
        return;
    }
    // whoever moves the mark counts the seconds, so two pages at once count them once
    if ($db->exec('UPDATE `v4_staff_people` SET `seen` = ? WHERE `userid` = ? AND `seen` = ?', [$now, $userid, $me['seen']]) === 1 && $now - $me['seen'] <= 5 * MCC_STAFF_BEAT) {
        $db->exec('INSERT INTO `v4_staff_hours` (`userid`, `day`, `seconds`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `seconds` = `seconds` + VALUES(`seconds`)', [$userid, date('Y-m-d', $now), $now - $me['seen']]);
    }
}
