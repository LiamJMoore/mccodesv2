<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: your gang. What the gang can do is in engine/mods/Gang.php; this page shows it and takes the orders.
 * The rooms that came with the headquarters are in engine/mods/GangView.php.
 *
 * The addresses are the ones v2 used (?action=members, ?action=staff&act2=vault), so old links still open the right
 * room, and each form posts to the address v2's form did.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');

/** Every order: its key (action, or act2 in the staff room) => [address, token id, what it takes (as for gang_can()), what carries it out]. */
const YG_ORDERS = [
    'donate2' => ['action=donate2', 'yourgang_donate', 'member', 'yg_do_donate'],
    'leave' => ['action=leave', 'yourgang_leave', 'member', 'yg_do_leave'],
    'kick' => ['action=kick', 'yourgang_kickuser', 'kick', 'yg_do_kick'],
    'apps' => ['action=staff&act2=apps', 'yourgang_staff_apps', 'invite', 'yg_do_apps'],
    'vault' => ['action=staff&act2=vault', 'yourgang_staff_vault', 'vault', 'yg_do_pay'],
    'masspayment' => ['action=staff&act2=masspayment', 'yourgang_staff_masspayment', 'vault', 'yg_do_pay_all'],
    'upgrade' => ['action=staff&act2=upgrade', 'yourgang_staff_capacity', 'build', 'yg_do_room'],
    'vicepres' => ['action=staff&act2=vicepres', 'gang_staff_vicepres', 'staff', 'yg_do_vice'],
    'crimes' => ['action=staff&act2=crimes', 'yourgang_staff_orgcrimes', 'jobs', 'yg_do_job'],
    'op_join' => ['action=op_join', 'yourgang_op_join', 'member', 'yg_do_op_join'],
    'op_out' => ['action=op_out', 'yourgang_op_out', 'member', 'yg_do_op_out'],
    'op_go' => ['action=op_go', 'yourgang_op_go', 'jobs', 'yg_do_op_go'],
    'op_off' => ['action=op_off', 'yourgang_op_off', 'jobs', 'yg_do_op_off'],
    'op_drop' => ['action=op_drop', 'yourgang_op_drop', 'jobs', 'yg_do_op_drop'],
    'op_turn' => ['action=op_turn', 'yourgang_op_turn', 'member', 'yg_do_op_turn'],
    'op_vote' => ['action=op_vote', 'yourgang_op_vote', 'member', 'yg_do_op_vote'],
    'loan_ask' => ['action=loan_ask', 'yourgang_loan_ask', 'member', 'yg_do_loan_ask'],
    'loan_unask' => ['action=loan_unask', 'yourgang_loan_unask', 'member', 'yg_do_loan_unask'],
    'loan_answer' => ['action=loan_answer', 'yourgang_loan_answer', 'lend', 'yg_do_loan_answer'],
    'loan_strike' => ['action=loan_strike', 'yourgang_loan_strike', 'lend', 'yg_do_loan_strike'],
    'loan_terms' => ['action=loan_terms', 'yourgang_loan_terms', 'president', 'yg_do_loan_terms'],
    'repay' => ['action=repay', 'yourgang_repay', 'member', 'yg_do_repay'],
    'pres' => ['action=staff&act2=pres', 'yourgang_staff_president', 'president', 'yg_do_president'],
    'declare' => ['action=staff&act2=declare', 'yourgang_staff_declare', 'war', 'yg_do_declare'],
    'war_ask' => ['action=staff&act2=war_ask', 'yourgang_staff_war_ask', 'war', 'yg_do_war_ask'],
    'war_answer' => ['action=staff&act2=war_answer', 'yourgang_staff_war_answer', 'war', 'yg_do_war_answer'],
    'surrender' => ['action=staff&act2=surrender', 'yourgang_staff_surrender', 'war', 'yg_do_surrender'],
    'viewsurrenders' => ['action=staff&act2=viewsurrenders', 'yourgang_staff_acceptsurrender', 'war', 'yg_do_answer'],
    'massmailer' => ['action=staff&act2=massmailer', 'yourgang_staff_massmailer', 'president', 'yg_do_letter'],
    'desc' => ['action=staff&act2=desc', 'yourgang_staff_desc', 'president', 'yg_do_desc'],
    'ament' => ['action=staff&act2=ament', 'yourgang_staff_ament', 'board', 'yg_do_ament'],
    'name' => ['action=staff&act2=name', 'yourgang_staff_name', 'president', 'yg_do_name'],
    'tag' => ['action=staff&act2=tag', 'yourgang_staff_tag', 'president', 'yg_do_tag'],
    'disband' => ['action=staff&act2=disband', 'yourgang_staff_disband', 'president', 'yg_do_disband'],
    'shift' => ['action=shift', 'yourgang_shift', 'member', 'yg_do_shift'],
    'goods' => ['action=goods', 'yourgang_goods', 'member', 'yg_do_goods'],
    'works_start' => ['action=works_start', 'yourgang_works', 'build', 'yg_do_works'],
    'works_stop' => ['action=works_stop', 'yourgang_works_stop', 'build', 'yg_do_works_stop'],
    'knock' => ['action=knock', 'yourgang_knock', 'build', 'yg_do_knock'],
    'arm_put' => ['action=arm_put', 'yourgang_arm_put', 'member', 'yg_do_arm_put'],
    'borrow' => ['action=borrow', 'yourgang_borrow', 'member', 'yg_do_borrow'],
    'loan_end' => ['action=loan_end', 'yourgang_loan_end', 'member', 'yg_do_loan_end'],
    'dose' => ['action=dose', 'yourgang_dose', 'member', 'yg_do_dose'],
    'arm_give' => ['action=arm_give', 'yourgang_arm_give', 'armoury', 'yg_do_arm_give'],
    'arm_issue' => ['action=arm_issue', 'yourgang_arm_issue', 'armoury', 'yg_do_arm_issue'],
    'arm_want' => ['action=arm_want', 'yourgang_arm_want', 'member', 'yg_do_arm_want'],
    'arm_unwant' => ['action=arm_unwant', 'yourgang_arm_unwant', 'member', 'yg_do_arm_unwant'],
    'meet' => ['action=staff&act2=meet', 'yourgang_staff_meet', 'war', 'yg_do_meet'],
    'rank_save' => ['action=staff&act2=rank_save', 'yourgang_staff_rank', 'president', 'yg_do_rank'],
    'rank_drop' => ['action=staff&act2=rank_drop', 'yourgang_staff_rank_drop', 'president', 'yg_do_rank_drop'],
    'rank_give' => ['action=staff&act2=rank_give', 'yourgang_staff_rank_give', 'president', 'yg_do_rank_give'],
    'emblem' => ['action=staff&act2=emblem', 'yourgang_staff_emblem', 'president', 'yg_do_emblem'],
    'banner' => ['action=staff&act2=banner', 'yourgang_staff_banner', 'president', 'yg_do_banner'],
    'open' => ['action=staff&act2=open', 'yourgang_staff_open', 'invite', 'yg_do_open'],
    // the house (engine/mods/GangHouseView.php)
    'say' => ['action=say', 'yourgang_say', 'member', 'yh_do_say'],
    'slate' => ['action=slate', 'yourgang_slate', 'member', 'yh_do_slate'],
    'order_set' => ['action=order_set', 'yourgang_order_set', 'vault', 'yh_do_order'],
    'order_done' => ['action=order_done', 'yourgang_order_done', 'member', 'yh_do_order_done'],
    'order_drop' => ['action=order_drop', 'yourgang_order_drop', 'member', 'yh_do_order_drop'],
    'made_ask' => ['action=made_ask', 'yourgang_made_ask', 'member', 'yh_do_ask'],
    'made_vouch' => ['action=made_vouch', 'yourgang_made_vouch', 'member', 'yh_do_vouch'],
    'made_no' => ['action=made_no', 'yourgang_made_no', 'member', 'yh_do_no'],
    'made_answer' => ['action=made_answer', 'yourgang_made_answer', 'member', 'yh_do_answer'],
    'made_call' => ['action=made_call', 'yourgang_made_call', 'member', 'yh_do_call'],
    'made_stand' => ['action=made_stand', 'yourgang_made_stand', 'member', 'yh_do_stand'],
    'made_swear' => ['action=made_swear', 'yourgang_made_swear', 'member', 'yh_do_swear'],
    'oath' => ['action=oath', 'yourgang_oath', 'president', 'yh_do_oath'],
    'frame' => ['action=frame', 'yourgang_frame', 'president', 'yh_do_frame'],
    // the president's chair, when it is being minded (engine/mods/GangChairView.php)
    'chair_say' => ['action=chair_say', 'yourgang_chair', 'member', 'yc_do_say'],
    'chair_up' => ['action=chair_up', 'yourgang_chair_up', 'member', 'yc_do_up'],
];
/** Which room each address opens. */
const YG_ROOMS = ['summary' => 'home', 'members' => 'members', 'kick' => 'members', 'leave' => 'members', 'apps' => 'members', 'donate' => 'vault', 'donate2' => 'vault', 'vault' => 'vault', 'masspayment' => 'vault', 'upgrade' => 'vault',
    'warview' => 'war', 'declare' => 'war', 'war_ask' => 'war', 'war_answer' => 'war', 'surrender' => 'war', 'viewsurrenders' => 'war', 'crimes' => 'jobs', 'log' => 'log', 'atklogs' => 'log', 'meet' => 'war', 'ladder' => 'ladder',
    'building' => 'building', 'shift' => 'building', 'goods' => 'building', 'works_start' => 'building', 'works_stop' => 'building', 'knock' => 'building',
    'armoury' => 'armoury', 'arm_put' => 'armoury', 'borrow' => 'armoury', 'loan_end' => 'armoury', 'dose' => 'armoury', 'arm_give' => 'armoury', 'arm_issue' => 'armoury', 'arm_want' => 'armoury', 'arm_unwant' => 'armoury',
    'op_join' => 'jobs', 'op_out' => 'jobs', 'op_go' => 'jobs', 'op_off' => 'jobs', 'op_drop' => 'jobs', 'op_turn' => 'jobs', 'op_vote' => 'jobs',
    'loans' => 'loans', 'loan_ask' => 'loans', 'loan_unask' => 'loans', 'loan_answer' => 'loans', 'loan_strike' => 'loans', 'loan_terms' => 'loans', 'repay' => 'loans', 'book' => 'book',
    'rank_save' => 'run', 'rank_drop' => 'run', 'rank_give' => 'run', 'emblem' => 'run', 'banner' => 'run', 'open' => 'run',
    'table' => 'table', 'say' => 'table', 'orders' => 'orders', 'slate' => 'orders', 'order_set' => 'orders', 'order_done' => 'orders', 'order_drop' => 'orders', 'made' => 'made', 'made_ask' => 'made', 'made_vouch' => 'made', 'made_no' => 'made', 'made_answer' => 'made', 'made_call' => 'made', 'made_stand' => 'made', 'made_swear' => 'made', 'oath' => 'made',
    'chair' => 'chair', 'chair_say' => 'chair', 'chair_up' => 'chair',
    'black' => 'black', 'past' => 'past', 'frame' => 'past',
    'staff' => 'run', 'idx' => 'run', 'vicepres' => 'run', 'pres' => 'run', 'massmailer' => 'run', 'desc' => 'run', 'ament' => 'run', 'name' => 'run', 'tag' => 'run', 'disband' => 'run'];

syn_watch($ir);
$gang = gang_get((int)$ir['gang']);
$key = in_str('action', 32, '', $_GET);
if ($gang === null) {
    yg_none(false, $key);
}
if ($key === 'staff') {
    $key = in_str('act2', 32, 'idx', $_GET);
    $key = in_array($key, ['summary', 'members', 'kick', 'leave', 'donate', 'donate2', 'warview', 'log', 'atklogs', 'staff'], true) ? 'idx' : $key;
}
if ($key === 'forums') {
    $forum = gang_forum($gang);
    ob_end_clean();
    header("Location: forums.php?viewforum={$forum}");
    exit;
}

$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset(YG_ORDERS[$key])) {
    [, $token, $need, $do] = YG_ORDERS[$key];
    if (!gang_can(gang_powers($gang, $userid), $need)) {
        $said = play_outcome('info', 'Not your call', e(gang_no($need)));
    } elseif (!verify_csrf_code($token, in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $said = $do((int)$gang['gangID'], $userid);
        $gang = gang_get((int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$userid], 0));      // as it is now
    }
    if ($gang === null) {
        echo $said;
        yg_none(true, '');
    }
}

$gid = (int)$gang['gangID'];
ladder_tick();
if (gang_week_turn($gang)) {
    $gang = gang_get($gid);
}
$wars = gang_wars($gid);
if (array_filter($wars, fn (array $w): bool => $w['ends'] > 0 && $w['ends'] <= time())) {
    gang_wars_settle([$gid]);
    [$wars, $gang] = [gang_wars($gid), gang_get($gid)];
}
$house = house_glance($gid, $userid);                  // and the wars it has won, while it is asking
$won = (int)$house['won'];
$gang['won'] = $won;
$gang['grade'] = gang_grade_turn($gid, [(int)$gang['gangRESPECT'], $won, (int)$gang['grade']]);
$members = gang_members($gid);
$me = array_column($members, null, 'userid')[$userid] ?? null;
$powers = gang_powers($gang, $userid, $me === null || $me['rank'] === null ? null : ['id' => $me['rank'], 'name' => $me['rank_name'], 'can' => $me['can'], 'money' => $me['rank_money'], 'crystals' => $me['rank_crystals']]);
$role = $powers['role'];
$room = YG_ROOMS[$key] ?? 'home';
$back = $role !== 'member' || gang_can($powers, 'board');            // who has something to do in the back room
if ($said === '' && $key !== 'crimes' && isset(YG_ORDERS[$key]) && !gang_can($powers, YG_ORDERS[$key][2])) {
    $said = play_outcome('info', 'That door is locked', e(gang_no(YG_ORDERS[$key][2])));
}
if ($room === 'run' && !$back) {
    $said = $said ?: play_outcome('info', 'That door is locked', 'The back room is for the president and the vice-president.');
    $room = 'home';
}
$board = gang_board($gid);
$y = ['gang' => $gang, 'role' => $role, 'powers' => $powers, 'members' => $members, 'wars' => $wars, 'board' => $board, 'level' => gang_level((int)$gang['xp'] + array_sum(array_column($board, 'points')))];
$y['house'] = $house;
$waiting = gang_can($powers, 'invite') ? (int)$gang['asking'] : 0;

echo "<div class='yg'>" . yg_head($y) . yg_tabs($room, $powers, $wars, $waiting, $back, house_waiting($y['house']), (int)$gang['chat_last'] > (int)($me['chat_seen'] ?? 0)) . ($room === 'chair' ? '' : chair_line($gang, $userid)) . $said;
match ($room) {
    'building' => yg_building($y, in_choice('room', array_keys(MCC_HQ_ROOMS), '', $_GET)),
    'armoury' => yg_armoury($y),
    'members' => yg_members($y, $waiting, $key),
    'vault' => yg_vault($y),
    'loans' => yg_loans($y),
    'book' => yg_vault_book($y),
    'war' => yg_war($y),
    'ladder' => yg_ladder($y),
    'jobs' => yg_ops($y),
    'log' => yg_log($gang, $key),
    'run' => yg_run($y),
    'table' => yh_table($y),
    'orders' => yh_orders($y),
    'made' => yh_made($y),
    'black' => yh_black($y),
    'past' => yh_past($y),
    'chair' => yc_room($y),
    default => yg_home($y),
};
echo '</div>';
$h->endpage();

/* ---- the frame ---- */

/** The page for a player with no gang: how to get into one, and what they still owe the one they left. */
function yg_none(bool $just_left, string $key): never
{
    global $h, $userid;
    if ($key === 'repay' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        echo verify_csrf_code(YG_ORDERS['repay'][1], in_str('verf', 64, '', $_POST)) ? yg_do_repay(0, $userid) : play_expired();
    }
    $debt = debt_of($userid);
    if ($debt !== null && $debt['state'] === 'owed') {
        echo "<div class='yg'>" . yg_debt_mine($debt, 0) . '</div>';
    }
    echo "<section class='stop yg-none'>" . ui_icon('users', 44) . '<h3>' . ($just_left ? 'On your own again' : 'You are not in a gang') . "</h3><p>A gang shares a vault, pulls bigger jobs and holds cities. Ask to join one, or start your own.</p>
<p class='yg-row'><a class='btn' href='gangcentral.php'>Find a gang</a><a class='btn ghost' href='creategang.php'>Start one</a></p></section>";
    $h->endpage();
    exit;
}

/** A form for one of the orders in YG_ORDERS. Several forms for the same order share one token. */
function yg_form(string $order, string $inner, array $hidden = [], string $class = ''): string
{
    static $tokens = [];
    [$address, $id] = YG_ORDERS[$order];
    $tokens[$id] ??= request_csrf_code($id);
    return play_form('yourgang.php?' . $address, $id, $inner, $hidden, $class, $tokens[$id]);
}

/** What to say about an order: the reason if it was refused, or what happened. */
function yg_said(array $r, string $title, string $html, string $tone = 'win', array $gains = []): string
{
    return $r['ok'] ? play_outcome($tone, $title, $html, $gains) : play_outcome('info', 'No deal', e($r['why']));
}

function yg_head(array $y): string
{
    [$g, $role, $members, [$level, $into, $takes]] = [$y['gang'], $y['role'], $y['members'], $y['level']];
    $rank = gang_grade_words((int)$g['grade'], (int)$g['gangRESPECT'], (int)$g['won']);
    $here = count(array_filter($members, 'yg_is_here'));
    return gang_banner($g + ['charter' => null], '<p>' . gang_grade_show((int)$g['grade']) . " <span class='quiet'>{$rank['says']}." . ($rank['next'] !== '' ? " Next, {$rank['next']}." : '') . '</span></p>') . "<div class='yg-head'><div>
<p class='yg-you'>You are " . ['president' => 'the president', 'vice' => 'the vice-president', 'member' => $y['powers']['rank'] !== null ? 'in it as ' . e($y['powers']['rank']['name']) : 'a member'][$role] . (!empty($y['powers']['acting']) ? ", and you are <a href='yourgang.php?action=chair'>minding the president&#039;s chair</a>" : '') . ". {$here} of " . count($members) . " here now.</p>
<dl class='facts'><div title='" . number_format($into) . ' of ' . number_format($takes) . " points to the next'><dt>Gang level</dt><dd>{$level}</dd></div><div><dt>In the vault</dt><dd>" . money_formatter((int)$g['gangMONEY']) . '</dd></div><div><dt>Gold</dt><dd>' . number_format((int)$g['gangCRYSTALS']) . '</dd></div><div><dt>Respect</dt><dd>' . number_format((int)$g['gangRESPECT'])
        . '</dd></div><div><dt>Members</dt><dd>' . count($members) . '<small>/' . (int)$g['gangCAPACITY'] . '</small></dd></div></dl></div></div>';
}

function yg_tabs(string $room, array $powers, array $wars, int $waiting, bool $back, int $house = 0, bool $news = false): string
{
    $offers = count(array_filter($wars, fn (array $w): bool => $w['offered'] !== null));
    $tabs = ['home' => ['yourgang.php', 'Home', ''], 'table' => ['yourgang.php?action=table', 'The house', $house > 0 ? (string)$house : ''], 'building' => ['yourgang.php?action=building', 'Building', ''], 'armoury' => ['yourgang.php?action=armoury', 'Armoury', ''], 'members' => ['yourgang.php?action=members', 'Members', $waiting > 0 ? "{$waiting} asking" : ''], 'vault' => ['yourgang.php?action=donate', 'Vault', ''],
        'war' => ['yourgang.php?action=warview', 'War', $offers > 0 && gang_can($powers, 'war') ? 'offer' : (string)(count($wars) ?: '')], 'ladder' => ['yourgang.php?action=ladder', 'Ladder', ''], 'jobs' => ['yourgang.php?action=crimes', 'Operations', ''], 'log' => ['yourgang.php?action=log', 'Log', '']];
    if ($room === 'loans' || $room === 'book') {
        $room = 'vault';
    } elseif ($room === 'chair') {
        $room = 'members';
    } elseif (isset(YH_ROOMS[$room])) {
        $room = 'table';
    }
    if ($back) {
        $tabs['run'] = ['yourgang.php?action=staff', 'Back room', ''];
    }
    $out = "<nav class='tabs' aria-label='Gang'>";
    foreach ($tabs as $key => [$href, $label, $note]) {
        $out .= "<a href='{$href}'" . ($key === $room ? " class='on' aria-current='page'" : '') . ">{$label}" . ($note !== '' ? " <span class='tag'>{$note}</span>" : '') . '</a>';
    }
    return $out . "<a href='chat.php?room=gang'>Chat" . ($news ? " <span class='tag'>new</span>" : '') . "</a><a href='yourgang.php?action=forums'>Forum</a></nav>";
}

/* ---- the rooms ---- */

function yg_is_here(array $m): bool
{
    return (int)$m['laston'] >= time() - 900;
}

function yg_seen(int $laston): string
{
    if ($laston >= time() - 900) {
        return "<span class='yg-seen on'>Here now</span>";
    }
    return "<span class='yg-seen'>" . ($laston > 0 ? 'Seen ' . notify_ago($laston) . ' ago' : 'Never seen') . '</span>';
}

function yg_members(array $y, int $waiting, string $key): void
{
    [$g, $role, $members, $board, $powers] = [$y['gang'], $y['role'], $y['members'], $y['board'], $y['powers']];
    if (gang_can($powers, 'invite') && ($waiting > 0 || $key === 'apps')) {
        echo '<h4>Asking to join</h4>' . yg_applications($g, count($members));
    }
    if (gang_can($powers, 'invite')) {
        echo "<p class='yg-row'><a class='btn ghost' href='gangcentral.php?view=desk'>The card on your door, and people looking</a></p>";
    }
    // whoever has brought the most is first, and everybody's best thing is said, however small. Where residents run it: the two in office, then the players, then the rest
    $theirs = array_filter($members, fn (array $m): bool => !real_person($m));
    $at = fn (array $m): int => !$theirs ? 0 : ((int)$m['userid'] === (int)$g['gangPRESIDENT'] ? 0 : ((int)$m['userid'] === (int)$g['gangVICEPRES'] ? 1 : (real_person($m) ? 2 : 3)));
    usort($members, fn (array $a, array $b): int => $at($a) <=> $at($b) ?: ($board[$b['userid']]['points'] ?? 0) <=> ($board[$a['userid']]['points'] ?? 0));
    $ai = count(array_filter($members, fn (array $m): bool => folk_kind($m) === 'ai'));
    $n = count($members) - count($theirs) - $ai;
    echo "<p class='lede'>" . ($theirs || $ai ? count($members) . ' of you, ' . ($n === 1 ? 'one a player' : "{$n} of them players") . '. ' : '') . number_format(array_sum(array_column($board, 'points'))) . ' points between you this week. Crimes, training, missions, shifts, a dollar in the vault: ' . MCC_GANG_WEEK_CAP . " each is the most that counts.</p><ul class='yg-people'>";
    people_prime(array_column($members, 'userid'));
    $old = chair_old_bosses((int)$g['gangID']);
    $doing = $theirs ? array_column($GLOBALS['db']->all('SELECT * FROM `v4_residents` WHERE `userid` IN (' . implode(', ', array_map('intval', array_column($theirs, 'userid'))) . ')'), null, 'userid') : [];
    foreach ($members as $m) {
        $id = (int)$m['userid'];
        $their = gang_role($g, $id);
        $where = (int)$m['hospital'] > 0 ? 'in hospital' : ((int)$m['jail'] > 0 ? 'in jail' : 'in ' . e($m['cityname'] ?? 'the city'));
        $days = (int)$m['daysingang'];
        echo "<li class='" . folk_kind($m) . "'>" . art_face_img($id, 48) . "<div class='yg-who'><b><a href='viewuser.php?u={$id}'>" . plate_name($id, $m['username']) . '</a></b>' . ($their !== 'member' ? " <span class='tag gold'>" . ($their === 'president' ? 'President' : 'Vice-president') . '</span>' : ($m['rank'] !== null ? " <span class='tag'>" . e($m['rank_name']) . '</span>' : '')) . ((int)$g['gangACTING'] === $id ? " <a class='tag gold' href='yourgang.php?action=chair'>Minding the chair</a>" : ($their !== 'president' && in_array($id, $old, true) ? " <a class='tag' href='yourgang.php?action=chair'>Old boss</a>" : ''))
            . "<small>Level {$m['level']}, {$where}. " . ($days === 0 ? 'Joined today.' : ($days === 1 ? '1 day' : "{$days} days") . ' in the gang.') . (isset($doing[$id]) && (int)$m['hospital'] === 0 && (int)$m['jail'] === 0 ? ' ' . e(resident_doing($doing[$id])) . '.' : '') . '</small>' . (($brought = yg_brought($board, $id)) !== '' ? "<small class='yg-did'>{$brought}</small>" : '') . '</div>' . (isset($doing[$id]) ? '' : yg_seen((int)$m['laston']));
        if (gang_can($powers, 'kick') && $their !== 'president' && ($role !== 'member' || $their === 'member' && $m['rank'] === null) && $id !== (int)$GLOBALS['userid']) {
            echo "<details class='yg-kick'><summary>Kick</summary>" . yg_form('kick', '<button class="danger">Throw ' . e($m['username']) . ' out</button>', ['ID' => $id]) . '</details>';
        }
        echo '</li>';
    }
    echo '</ul>';
    echo $role === 'member'
        ? "<details class='yg-leave' id='yg-leave'" . ($key === 'leave' ? ' open' : '') . '><summary>Leave the gang</summary><p>You lose your place and your days in the gang. What you put in the vault stays there.</p>' . yg_form('leave', "<button class='danger' name='submit' value='Yes, leave!'>Leave for good</button>") . '</details>'
        : ($key === 'leave' ? "<p class='quiet'>You hold office, so you cannot walk out. Hand it over in the <a href='yourgang.php?action=staff'>back room</a> first.</p>" : '');
}

function yg_applications(array $g, int $count): string
{
    $out = '';
    foreach (gang_applications((int)$g['gangID']) as $a) {
        $id = (int)$a['userid'];
        $taken = (int)$a['gang'] !== 0;
        $buttons = ($taken ? '' : "<button name='what' value='accept'" . ($count >= (int)$g['gangCAPACITY'] ? ' disabled' : '') . '>Let them in</button>') . "<button class='ghost' name='what' value='decline'>Turn away</button><label class='yg-hide' for='why-{$a['appID']}'>If you turn them away, say</label><select id='why-{$a['appID']}' name='why'>" . crew_options(MCC_CREW_NO, '') . '</select>';
        $out .= '<li>' . art_face_img($id, 48) . "<div class='yg-who'><b>" . gang_player_link($id, $a['username']) . "</b><small>Level {$a['level']}, " . money_formatter((int)$a['money']) . ' in hand. ' . ((int)$a['appTIME'] > 0 ? 'Asked ' . talk_ago((int)$a['appTIME']) . '. ' : '') . ($taken ? 'Has joined another gang since.' : '') . "</small>
<blockquote>" . (gang_text($a['appTEXT']) ?: "<span class='quiet'>Gave no reason.</span>") . '</blockquote></div>' . yg_form('apps', $buttons, ['app' => (int)$a['appID']], 'yg-row') . '</li>';
    }
    $full = $count >= (int)$g['gangCAPACITY'] ? "<p>The gang is full. <a href='yourgang.php?action=staff&amp;act2=upgrade'>Buy more room</a> before you let anybody in.</p>" : '';
    return $out !== '' ? $full . "<ul class='yg-people yg-asking'>{$out}</ul>" : "<p class='quiet'>Nobody is waiting for an answer.</p>";
}

function yg_vault(array $y): void
{
    global $db, $userid;
    [$g, $members, $powers] = [$y['gang'], $y['members'], $y['powers']];
    $me = $db->row('SELECT `money`, `crystals` FROM `users` WHERE `userid` = ?', [$userid]);
    $sum = fn (string $id): string => "<label for='{$id}-m'>Money</label><input type='text' inputmode='numeric' id='{$id}-m' name='money' placeholder='0' autocomplete='off' />
<label for='{$id}-c'>Gold</label><input type='text' inputmode='numeric' id='{$id}-c' name='crystals' placeholder='0' autocomplete='off' />";
    echo yg_vault_nav('vault', gang_can($powers, 'lend') ? (int)$db->value("SELECT COUNT(*) FROM `v4_gang_debts` WHERE `gang` = ? AND `live` = 1 AND `state` = 'asked'", [(int)$g['gangID']], 0) : 0) . "<div class='yg-vault'><div class='yg-door'>" . yg_vault_door() . '<p><b>' . money_formatter((int)$g['gangMONEY']) . '</b><span>and ' . number_format((int)$g['gangCRYSTALS']) . " gold behind the door</span></p></div>
<section><h4>Put something in</h4><p>You carry " . money_formatter((int)$me['money']) . ' and ' . number_format((int)$me['crystals']) . ' gold. What goes in belongs to the gang.</p>' . yg_form('donate2', $sum('give') . '<button>Donate</button>', [], 'yg-fields') . '</section>';
    if (gang_can($powers, 'vault')) {
        $list = '';
        foreach ($members as $m) {
            $list .= "<option value='{$m['userid']}'>" . e($m['username']) . '</option>';
        }
        $n = count($members);
        $today = $powers['money'] === null ? null : ($db->row('SELECT `money`, `crystals` FROM `v4_gang_paid` WHERE `gang` = ? AND `userid` = ? AND `day` = ?', [(int)$g['gangID'], $userid, date('Y-m-d')]) ?? ['money' => 0, 'crystals' => 0]);
        $limit = $today === null ? '' : '<p>Your rank can pay out ' . gang_sum($powers['money'], $powers['crystals']) . ' a day, loans included. Left today: ' . (gang_sum(max(0, $powers['money'] - (int)$today['money']), max(0, $powers['crystals'] - (int)$today['crystals'])) ?: 'nothing') . '.</p>';
        echo "<section><h4>Pay a member</h4>{$limit}" . yg_form('vault', "<label for='pay-who'>To</label><select id='pay-who' name='who'>{$list}</select>" . $sum('pay') . '<button class="ghost">Pay them</button>', [], 'yg-fields') . "</section>
<section><h4>Pay everybody</h4><p>The same to each of the {$n}, you included. If the vault cannot cover all of them, nobody is paid.</p>"
            . yg_form('masspayment', "<label for='all-m'>Each</label><input type='text' inputmode='numeric' id='all-m' name='amt' placeholder='0' autocomplete='off' /><button class='ghost'>Pay all {$n}</button>", [], 'yg-fields') . '</section>';
    }
    if (gang_can($powers, 'build')) {
        echo "<section><h4>More room</h4><p>The gang holds {$g['gangCAPACITY']}. Each extra place costs " . money_formatter(MCC_GANG_ROOM_PRICE) . ' from the vault.</p>'
            . yg_form('upgrade', "<label for='room-n'>Places</label><input type='number' id='room-n' name='membs' value='1' min='1' max='" . MCC_GANG_ROOM_AT_ONCE . "' /><button class='ghost'>Buy room</button>", [], 'yg-fields') . '</section>';
    }
    echo '</div>';
}

function yg_vault_door(): string
{
    $spokes = '';
    $bolts = '';
    for ($i = 0; $i < 12; $i++) {
        $a = $i * M_PI / 6;
        $bolts .= sprintf("<circle cx='%.1f' cy='%.1f' r='2.6'/>", 60 + 45 * cos($a), 60 + 45 * sin($a));
        $spokes .= $i % 4 === 0 ? sprintf("<path d='M60 60L%.1f %.1f'/>", 60 + 24 * cos($a + .5), 60 + 24 * sin($a + .5)) : '';
    }
    return "<svg viewBox='0 0 120 120' width='120' height='120' aria-hidden='true'><circle cx='60' cy='60' r='57' fill='#26262B' stroke='#3B3A3C' stroke-width='3'/><circle cx='60' cy='60' r='36' fill='#1B1B1F' stroke='#4A484A' stroke-width='2'/><g fill='#5C5956'>{$bolts}</g>
<g stroke='#E3B53A' stroke-width='5' stroke-linecap='round'>{$spokes}</g><circle cx='60' cy='60' r='9' fill='#E3B53A'/></svg>";
}

function yg_planning(array $g): string
{
    $left = (int)$g['gangCHOURS'];
    $done = max(0, min(100, (int)round(100 * (MCC_GANG_JOB_HOURS - $left) / MCC_GANG_JOB_HOURS)));
    return '<p><b>' . e(gang_plain($g['ocNAME'])) . '</b>, ' . ($left > 0 ? $left . ($left === 1 ? ' hour' : ' hours') . ' to go' : 'any minute now') . ".</p><span class='bar' role='img' aria-label='{$done}% planned'><i style='--v:{$done}%'></i></span>";
}

function yg_when(int $time): string
{
    $ago = $time < time() - 7 * 86400 ? date('j M Y', $time) : notify_ago($time);
    return "<time datetime='" . date('c', $time) . "' title='" . date('j F Y, H:i', $time) . "'>{$ago}</time>";
}

function yg_events(array $events): string
{
    if (!$events) {
        return "<p class='quiet'>Nothing has happened yet.</p>";
    }
    $out = "<ul class='yg-log'>";
    foreach ($events as $e) {
        $out .= "<li><span>{$e['gevTEXT']}</span><small>" . yg_when((int)$e['gevTIME']) . '</small></li>';
    }
    return $out . '</ul>';
}

function yg_log(array $g, string $key): void
{
    $gid = (int)$g['gangID'];
    $fights = $key === 'atklogs';
    echo "<p class='yg-switch'><a href='yourgang.php?action=log'" . ($fights ? '' : " aria-current='page'") . ">What happened</a><a href='yourgang.php?action=atklogs'" . ($fights ? " aria-current='page'" : '') . '>Who fought whom</a></p>';
    if ($fights) {
        $rows = '';
        foreach (gang_fights($gid) as $f) {
            $won = (int)$f['attacker_gang'] === $gid;
            $rows .= "<li><span><span class='tag " . ($won ? 'good' : 'bad') . "'>" . ($won ? 'Won' : 'Lost') . '</span> ' . gang_player_link((int)$f['attacker'], $f['attackern']) . ' beat ' . gang_player_link((int)$f['attacked'], $f['attackedn']) . '</span><small>' . yg_when((int)$f['time']) . '</small></li>';
        }
        echo $rows !== '' ? "<ul class='yg-log'>{$rows}</ul>" : "<p class='quiet'>Nobody in the gang has been in a fight.</p>";
        return;
    }
    $each = 40;
    $page = max(1, min(500, in_int('p', 1, $_GET)));
    $events = gang_events($gid, $each + 1, ($page - 1) * $each);
    echo yg_events(array_slice($events, 0, $each));
    echo "<p class='yg-row'>" . ($page > 1 ? "<a class='btn ghost' href='yourgang.php?action=log&amp;p=" . ($page - 1) . "'>Newer</a>" : '') . (count($events) > $each ? "<a class='btn ghost' href='yourgang.php?action=log&amp;p=" . ($page + 1) . "'>Older</a>" : '') . '</p>';
}

/** The back room: things done once in a while. */
function yg_run(array $y): void
{
    [$g, $role, $members] = [$y['gang'], $y['role'], $y['members']];
    $people = function (int ...$not) use ($members): string {
        $out = '';
        foreach ($members as $m) {
            $out .= in_array((int)$m['userid'], $not, true) ? '' : "<option value='{$m['userid']}'>" . e($m['username']) . '</option>';
        }
        return $out;
    };
    $names = array_column($members, 'username', 'userid');
    $item = fn (string $title, string $about, string $form): string => "<section><div><h4>{$title}</h4><p>{$about}</p></div>{$form}</section>";
    $area = fn (string $order, string $name, string $label, string $words, int $max, string $button, string $class = 'ghost'): string => yg_form($order, "<label class='yg-hide' for='run-{$name}'>{$label}</label><textarea id='run-{$name}' name='{$name}' rows='4' maxlength='{$max}'>" . e($words) . "</textarea><button class='{$class}'>{$button}</button>");
    $line = fn (string $order, string $name, string $label, string $words, int $max, string $button): string => yg_form($order, "<label class='yg-hide' for='run-{$name}'>{$label}</label><input type='text' id='run-{$name}' name='{$name}' value='" . e($words) . "' maxlength='{$max}' /><button class='ghost'>{$button}</button>", [], 'yg-row');
    $pick = fn (string $order, string $name, string $list, string $button, string $class = 'ghost'): string => $list === '' ? "<p class='quiet'>There is nobody else in the gang.</p>"
        : yg_form($order, "<label class='yg-hide' for='run-{$name}'>Member</label><select id='run-{$name}' name='{$name}'>{$list}</select><button class='{$class}'>{$button}</button>", [], 'yg-row');
    echo "<div class='yg-run'>";
    if (gang_can($y['powers'], 'board')) {
        echo $item('The wall', 'Everybody in the gang sees this.', $area('ament', 'ament', 'Announcement', gang_plain($g['gangAMENT']), MCC_GANG_TEXT_MAX, 'Pin it up', ''));
    }
    if ($role === 'member') {
        echo '</div>';
        return;
    }
    if ($role === 'president') {
        echo $item('Ranks', 'Give people a title and only as much say as you mean them to have.', yg_ranks($y))
            . $item('Newcomers', "The card on your door. Everybody without a gang reads it. <a href='gangcentral.php?view=desk'>See how it looks</a>", yg_form('open', crew_card_fields($g, 'run'), [], 'yg-fields'))
            . $item('Emblem', 'Shown wherever the gang is. The headquarters takes its colours.', yg_emblem($g))
            . $item('Banner', 'Over the door, here and on your public page. The game draws it: you choose.', yg_banner($g))
            . $item('A letter to everybody', 'Goes to the mailbox of every other member.', $area('massmailer', 'text', 'Letter', '', MCC_GANG_LETTER_MAX - 1, 'Send it'));
    }
    // a president who is also vice-president has nobody in the job: that is how a new gang starts, and how a vice-president is dismissed
    [$boss, $second] = [(int)$g['gangPRESIDENT'], (int)$g['gangVICEPRES']];
    $vice = $second === $boss ? '' : ($names[$second] ?? '');
    $choices = $people($boss, $second) . ($vice !== '' ? "<option value='{$boss}'>Nobody</option>" : '');
    echo $item('Vice-president', ($vice !== '' ? e($vice) . ' has the job.' : 'Nobody has the job.') . ' They can pay and lend from the vault, take people in, throw them out, run operations, build, and run the armoury.', $pick('vicepres', 'vp', $choices, 'Appoint'));
    if ($role === 'president') {
        echo $item('What people outside read', 'Shown on the gang&#039;s public page, where they ask to join.', $area('desc', 'desc', 'Description', gang_plain($g['gangDESC']), MCC_GANG_TEXT_MAX, 'Save'))
            . $item('Name', 'No two gangs can share one.', $line('name', 'name', 'Name', gang_plain($g['gangNAME']), MCC_GANG_NAME[1], 'Rename'))
            . $item('Tag', 'A few letters, for the crest.', $line('tag', 'tag', 'Tag', gang_plain($g['gangPREF']), MCC_GANG_TAG_MAX, 'Save'))
            . $item('Hand over the gang', 'The new president takes over at once. You cannot take it back.', $pick('pres', 'pres', $people($boss), 'Hand it over', 'danger'))
            . $item('Close the gang', count($members) > 1 ? 'Only when you are the last one in it.' : 'The name, the log and the wars all go. The vault has to be empty.',
                count($members) > 1 ? '' : "<details class='yg-give'><summary>Close it</summary>" . yg_form('disband', "<button class='danger'>Close the gang for good</button>") . '</details>');
    }
    echo '</div>';
}

/* ---- the orders: read the form, give the order, say what happened ---- */

function yg_do_donate(int $gang, int $me): string
{
    $m = gang_amount(in_str('money', 20, '', $_POST));
    $c = gang_amount(in_str('crystals', 20, '', $_POST));
    $r = gang_donate($gang, $me, $m, $c);
    return yg_said($r, 'In the vault', 'You donated ' . gang_sum($m, $c) . ' to the gang.', 'win', ['money' => -$m, 'crystals' => -$c]);
}

function yg_do_leave(int $gang, int $me): string
{
    if (in_str('submit', 20, '', $_POST) !== 'Yes, leave!') {
        return play_outcome('info', 'You stay', 'Nothing has changed.');
    }
    return yg_said(gang_leave($gang, $me), 'You walk', 'You have left the gang.', 'info');
}

function yg_do_kick(int $gang, int $me): string
{
    $r = gang_kick($gang, $me, in_int('ID', 0, $_POST));
    return yg_said($r, 'Out', '<b>' . e($r['name'] ?? '') . '</b> was kicked out of the gang.', 'info');
}

function yg_do_apps(int $gang, int $me): string
{
    $what = in_choice('what', ['accept', 'decline'], '', $_POST);
    if ($what === '') {
        return play_outcome('info', 'Yes or no?', 'Let them in or turn them away.');
    }
    $r = gang_answer_application($gang, $me, in_int('app', 0, $_POST), $what === 'accept', in_choice('why', array_keys(MCC_CREW_NO), '', $_POST));
    $name = e($r['name'] ?? '');
    return $what === 'accept' ? yg_said($r, 'One more', "{$name} is in the gang.") : yg_said($r, 'Turned away', "{$name} has been told no, and can ask again in " . MCC_CREW_AGAIN['no'] . ' days.', 'info');
}

function yg_do_pay(int $gang, int $me): string
{
    $r = gang_pay($gang, $me, in_int('who', 0, $_POST), gang_amount(in_str('money', 20, '', $_POST)), gang_amount(in_str('crystals', 20, '', $_POST)));
    return yg_said($r, 'Paid', e($r['name'] ?? '') . ' was given ' . ($r['sum'] ?? '') . ' from the vault.');
}

function yg_do_pay_all(int $gang, int $me): string
{
    $each = gang_amount(in_str('amt', 20, '', $_POST));
    $r = gang_pay_all($gang, $me, $each);
    return yg_said($r, 'Pay day', (($r['count'] ?? 0) === 1 ? '1 person was' : ($r['count'] ?? 0) . ' people were') . ' paid ' . money_formatter($each) . ' each, ' . money_formatter($r['total'] ?? 0) . ' in all.');
}

function yg_do_room(int $gang, int $me): string
{
    $n = gang_amount(in_str('membs', 12, '', $_POST));
    $r = gang_buy_room($gang, $me, $n);
    return yg_said($r, 'More room', 'You paid ' . money_formatter($r['cost'] ?? 0) . ' from the vault. The gang now holds ' . ($r['room'] ?? 0) . '.');
}

function yg_do_vice(int $gang, int $me): string
{
    $r = gang_appoint($gang, $me, in_int('vp', 0, $_POST), 'vice');
    return yg_said($r, 'A new second', e($r['name'] ?? '') . ' is vice-president.');
}

function yg_do_president(int $gang, int $me): string
{
    $r = gang_appoint($gang, $me, in_int('pres', 0, $_POST), 'president');
    return yg_said($r, 'The gang changes hands', e($r['name'] ?? '') . ' is president now.', 'info');
}

function yg_do_job(int $gang, int $me): string
{
    $written = in_int('crime', 0, $_POST);               // the old form's field: a job from the staff panel, by its number
    $r = syn_start($gang, $me, $written > 0 ? "oc{$written}" : in_str('plan', 16, '', $_POST), in_int('cut', MCC_SYN_CUT[2], $_POST));
    return yg_said($r, 'On the table', e($r['name'] ?? '') . '. ' . money_formatter($r['cost'] ?? 0) . ' left the vault for what it needs. Now it wants a crew.');
}

function yg_do_op_join(int $gang, int $me): string
{
    $r = syn_join($gang, $me, in_int('seat', -1, $_POST));
    return yg_said($r, 'You are in', 'You are the ' . lcfirst($r['role'] ?? '') . '. ' . (($r['full'] ?? false) ? 'That was the last place: it begins now.' : 'It begins when every place is taken.'));
}

function yg_do_op_out(int $gang, int $me): string
{
    $r = syn_step_out($gang, $me);
    return yg_said($r, 'You step out', 'Your place in ' . e($r['name'] ?? '') . ' is free again.', 'info');
}

function yg_do_op_go(int $gang, int $me): string
{
    $r = syn_go($gang, $me);
    return yg_said($r, 'It begins', (($r['fee'] ?? 0) > 0 ? money_formatter($r['fee']) . ' left the vault for the people you hired. ' : '') . 'The clock is running.');
}

function yg_do_op_off(int $gang, int $me): string
{
    $r = syn_off($gang, $me);
    return yg_said($r, 'Called off', e($r['name'] ?? '') . ' is off. ' . money_formatter($r['back'] ?? 0) . ' went back in the vault.', 'info');
}

function yg_do_op_drop(int $gang, int $me): string
{
    $r = syn_drop($gang, $me, in_int('seat', -1, $_POST));
    return yg_said($r, 'Their place is gone', e($r['who'] ?? '') . ' is not in it any more.' . (($r['fee'] ?? 0) > 0 ? ' Somebody was hired for ' . money_formatter($r['fee']) . '.' : ''), 'info');
}

function yg_do_op_turn(int $gang, int $me): string
{
    $strand = in_str('strand', 8, '', $_POST);
    $r = syn_turn($gang, $me, $strand);
    return yg_said($r, ['tools' => 'It fits now', 'scout' => 'You saw how they do it', 'away' => 'You know every corner'][$strand] ?? 'Done', (MCC_SYN_PREP[$strand][0] ?? '') . ': ' . ($r['now'] ?? 0) . '% done.' . (($r['good'] ?? false) ? ' This is what you are here for, and it counted double.' : ''), 'win', ['energy' => -MCC_SYN_TURN_ENERGY]);
}

function yg_do_op_vote(int $gang, int $me): string
{
    $r = syn_vote($gang, $me, in_int('beat', -1, $_POST), in_int('way', -1, $_POST));
    $went = $r['went'] ?? null;
    if (!$r['ok'] || $went === null) {
        $n = (int)($r['waiting'] ?? 0);
        return yg_said($r, 'You have said it', e($r['way'] ?? '') . '. ' . ($n === 1 ? 'One more has' : "{$n} more have") . ' to speak.', 'info');
    }
    if (isset($went['end'])) {
        return play_outcome(['clean' => 'jackpot', 'rough' => 'win', 'thin' => 'info', 'bust' => 'lose'][$went['end']], MCC_SYN_ENDS[$went['end']][0], 'It is over.') . yg_op_report($GLOBALS['db']->row('SELECT * FROM `v4_gang_ops` WHERE `gang` = ? AND `live` IS NULL ORDER BY `ended` DESC, `id` DESC LIMIT 1', [$gang]));
    }
    return play_outcome(['ok' => 'win', 'near' => 'info', 'bad' => 'lose'][$went['went']], ['ok' => 'It works', 'near' => 'That was close', 'bad' => 'It goes wrong'][$went['went']], 'And there is more to come.');
}

function yg_do_loan_ask(int $gang, int $me): string
{
    $r = debt_ask($gang, $me, gang_amount(in_str('sum', 20, '', $_POST)), in_int('cut', 0, $_POST), trim(in_str('why', 200, '', $_POST)));
    return yg_said($r, 'You have asked', 'For ' . money_formatter($r['sum'] ?? 0) . '. Whoever can say yes has been told.', 'info');
}

function yg_do_loan_unask(int $gang, int $me): string
{
    return yg_said(debt_unask($gang, $me), 'Never mind', 'You have taken it back.', 'info');
}

function yg_do_loan_answer(int $gang, int $me): string
{
    $yes = in_choice('what', ['yes', 'no'], 'no', $_POST) === 'yes';
    $r = debt_answer($gang, $me, in_int('loan', 0, $_POST), $yes);
    $who = e($r['who'] ?? '');
    return $yes ? yg_said($r, 'Lent', "{$who} has " . money_formatter($r['sum'] ?? 0) . ' from the vault, until ' . date('l j F', $r['due'] ?? 0) . '.') : yg_said($r, 'Not this time', "{$who} has been told no.", 'info');
}

function yg_do_loan_strike(int $gang, int $me): string
{
    $r = debt_strike($gang, $me, in_int('loan', 0, $_POST));
    return yg_said($r, 'Forgiven', e($r['who'] ?? '') . ' owes ' . money_formatter($r['left'] ?? 0) . ' less, which is to say nothing.', 'info');
}

function yg_do_loan_terms(int $gang, int $me): string
{
    $r = lending_set($gang, $me, ['open' => in_int('open', 0, $_POST), 'each' => gang_amount(in_str('each', 20, '', $_POST)), 'total' => gang_amount(in_str('total', 20, '', $_POST)), 'days' => in_int('days', 0, $_POST), 'rate' => in_int('rate', 0, $_POST), 'late' => in_int('late', 0, $_POST), 'wait' => in_int('wait', 0, $_POST)]);
    return yg_said($r, 'Written down', 'Those are the terms from now on.', 'info');
}

function yg_do_repay(int $gang, int $me): string
{
    $r = debt_pay($me, gang_amount(in_str('sum', 20, '', $_POST)));
    return yg_said($r, ($r['left'] ?? 1) <= 0 ? 'Settled' : 'Towards it', ($r['left'] ?? 1) <= 0 ? 'You owe nobody anything.' : money_formatter($r['left'] ?? 0) . ' to go.', 'win', ['money' => -(int)($r['sum'] ?? 0)]);
}

function yg_do_arm_issue(int $gang, int $me): string
{
    $why = in_str('why', 4, '', $_POST);
    $r = armoury_issue($gang, $me, in_int('who', 0, $_POST), in_int('item', 0, $_POST), $why);
    return yg_said($r, 'Issued', e($r['who'] ?? '') . ' has ' . ($r['name'] ?? '') . ' ' . (MCC_ARMOURY_KIT[$why] ?? '') . '.');
}

function yg_do_arm_want(int $gang, int $me): string
{
    $r = armoury_want($gang, $me, in_int('item', 0, $_POST));
    return yg_said($r, 'You are next', 'When ' . ($r['name'] ?? '') . ' comes back it is kept for you for half a day, and you will hear about it.', 'info');
}

function yg_do_arm_unwant(int $gang, int $me): string
{
    return yg_said(armoury_unwant($gang, $me, in_int('item', 0, $_POST)), 'Never mind', 'You are not waiting for it any more.', 'info');
}

function yg_do_declare(int $gang, int $me): string
{
    $r = gang_declare($gang, $me, in_int('gang', 0, $_POST), gang_amount(in_str('stake', 20, '', $_POST)));
    return yg_said($r, 'It is war', 'You have declared war on ' . e($r['name'] ?? '') . '.' . (($r['stake'] ?? 0) > 0 ? ' ' . money_formatter($r['stake']) . ' of the vault is on it.' : ''), 'lose');
}

function yg_do_surrender(int $gang, int $me): string
{
    $r = gang_offer_surrender($gang, $me, in_int('war', 0, $_POST), in_str('msg', 200, '', $_POST));
    return yg_said($r, 'The white flag', 'You have offered to surrender to ' . e($r['name'] ?? '') . '. The war goes on until they accept.', 'info');
}

function yg_do_answer(int $gang, int $me): string
{
    $accept = in_choice('what', ['accept', 'refuse'], 'accept', $_POST) === 'accept';        // v2's form had no other answer
    $r = gang_answer_surrender($gang, $me, in_int('sur', 0, $_POST), $accept);
    $name = e($r['name'] ?? '');
    return $accept ? yg_said($r, 'The war is over', "You have accepted the surrender from {$name}." . (($r['pot'] ?? 0) > 0 ? ' ' . money_formatter($r['pot']) . ' goes in the vault.' : '')) : yg_said($r, 'No mercy', "You refused {$name}. The war goes on.", 'info');
}

function yg_do_letter(int $gang, int $me): string
{
    $r = gang_write_all($gang, $me, in_str('text', 5000, '', $_POST));
    return yg_said($r, 'Sent', 'Your letter went to ' . ($r['count'] ?? 0) . (($r['count'] ?? 0) === 1 ? ' mailbox.' : ' mailboxes.'), 'info');
}

function yg_do_desc(int $gang, int $me): string
{
    return yg_said(gang_write($gang, $me, 'desc', in_str('desc', 65000, '', $_POST)), 'Saved', 'That is what people outside read now.', 'info');
}

function yg_do_ament(int $gang, int $me): string
{
    return yg_said(gang_write($gang, $me, 'ament', in_str('ament', 65000, '', $_POST)), 'Pinned up', 'Everybody in the gang sees it on the way in.', 'info');
}

function yg_do_name(int $gang, int $me): string
{
    return yg_said(gang_rename($gang, $me, in_str('name', 255, '', $_POST)), 'Renamed', 'The gang has a new name.', 'info');
}

function yg_do_tag(int $gang, int $me): string
{
    return yg_said(gang_write($gang, $me, 'tag', in_str('tag', 64, '', $_POST)), 'Saved', 'The gang has a new tag.', 'info');
}

function yg_do_disband(int $gang, int $me): string
{
    $r = gang_disband($gang, $me);
    return yg_said($r, 'Closed', e($r['name'] ?? '') . ' is no more.', 'info');
}

function yg_finished(array $r): string
{
    return ($r['done'] ?? null) !== null ? " That was the last of it: the {$r['done'][0]} is at level {$r['done'][1]}." : '';
}

function yg_do_shift(int $gang, int $me): string
{
    $r = hq_shift($gang, $me, in_int('n', 0, $_POST));
    return yg_said($r, 'An honest day', 'You put in ' . yg_plural($r['n'] ?? 0, 'shift', 'shifts') . '.' . yg_finished($r), 'win', ['energy' => -($r['energy'] ?? 0)]);
}

function yg_do_goods(int $gang, int $me): string
{
    $r = hq_goods($gang, $me, in_int('item', 0, $_POST), in_int('n', 0, $_POST));
    return yg_said($r, 'They can use that', 'You gave the builders ' . ($r['what'] ?? '') . ', worth ' . money_formatter($r['worth'] ?? 0) . ' to them.' . yg_finished($r));
}

function yg_do_works(int $gang, int $me): string
{
    $r = hq_start($gang, $me, in_str('room', 12, '', $_POST));
    return yg_said($r, 'The builders are in', money_formatter($r['cost'] ?? 0) . ' left the vault for the ' . ($r['name'] ?? '') . '. Now it wants hands and goods.');
}

function yg_do_works_stop(int $gang, int $me): string
{
    $r = hq_stop($gang, $me);
    return yg_said($r, 'Called off', money_formatter($r['cost'] ?? 0) . ' went back in the vault.', 'info');
}

function yg_do_knock(int $gang, int $me): string
{
    $r = hq_knock($gang, $me, in_str('room', 12, '', $_POST), in_int('from', 0, $_POST));
    return yg_said($r, 'Rubble', 'The ' . ($r['name'] ?? '') . ' is ' . (($r['level'] ?? 0) > 0 ? "at level {$r['level']} now." : 'gone.'), 'info');
}

function yg_do_arm_put(int $gang, int $me): string
{
    $r = armoury_put($gang, $me, in_int('item', 0, $_POST), in_int('n', 0, $_POST));
    return yg_said($r, 'On the rack', (($r['qty'] ?? 0) > 1 ? "{$r['qty']} x " : '') . ($r['name'] ?? '') . ' went into the armoury.');
}

function yg_do_borrow(int $gang, int $me): string
{
    $r = armoury_borrow($gang, $me, in_int('item', 0, $_POST), in_int('hours', 0, $_POST));
    return yg_said($r, 'Signed out', ($r['name'] ?? '') . ' is yours until ' . date('l, H:i', $r['until'] ?? 0) . '. ' . (($r['kind'] ?? '') === 'weapon' ? 'It is in your hands in every fight until then.' : 'You wear it in every fight until then.'));
}

function yg_do_loan_end(int $gang, int $me): string
{
    $r = armoury_return($gang, $me, in_int('loan', 0, $_POST));
    return yg_said($r, 'Back on the shelf', ($r['name'] ?? '') . ' is back.', 'info');
}

function yg_do_dose(int $gang, int $me): string
{
    $r = armoury_dose($gang, $me, in_int('item', 0, $_POST));
    return yg_said($r, 'That helps', 'The doctor gave you ' . ($r['name'] ?? '') . '.' . (isset($r['did']['hp']) ? " +{$r['did']['hp']} health." : ''), 'win', isset($r['did']['hospital']) ? ['hospital' => $r['did']['hospital']] : []);
}

function yg_do_arm_give(int $gang, int $me): string
{
    $r = armoury_give($gang, $me, in_int('who', 0, $_POST), in_int('item', 0, $_POST));
    return yg_said($r, 'Given away', e($r['who'] ?? '') . ' has ' . ($r['name'] ?? '') . ' for good.', 'info');
}

function yg_do_meet(int $gang, int $me): string
{
    $r = gang_meet_stake($gang, $me, in_int('war', 0, $_POST));
    return yg_said($r, 'Matched', money_formatter($r['pot'] ?? 0) . ' goes to the winner.');
}

function yg_do_rank(int $gang, int $me): string
{
    $can = is_array($_POST['can'] ?? null) ? array_filter($_POST['can'], 'is_string') : [];
    $r = gang_set_rank($gang, $me, in_int('rank', 0, $_POST), trim(in_str('name', 60, '', $_POST)), $can, gang_amount(in_str('money', 20, '', $_POST)), gang_amount(in_str('crystals', 20, '', $_POST)));
    return yg_said($r, 'Written down', 'The rank is as you want it.', 'info');
}

function yg_do_rank_drop(int $gang, int $me): string
{
    $r = gang_drop_rank($gang, $me, in_int('rank', 0, $_POST));
    return yg_said($r, 'Struck off', 'Nobody is ' . e($r['name'] ?? '') . ' any more.', 'info');
}

function yg_do_rank_give(int $gang, int $me): string
{
    $r = gang_give_rank($gang, $me, in_int('who', 0, $_POST), in_int('rank', 0, $_POST));
    return yg_said($r, ($r['rank'] ?? '') !== '' ? 'A step up' : 'A step down', e($r['name'] ?? '') . (($r['rank'] ?? '') !== '' ? ' is ' . e($r['rank']) . ' now.' : ' is an ordinary member again.'), 'info');
}

function yg_do_banner(int $gang, int $me): string
{
    return yg_said(gang_set_banner($gang, $me, in_str('scene', 12, '', $_POST), in_str('light', 12, '', $_POST), in_str('motto', 400, '', $_POST)), 'Over the door', 'The new banner is up. Everybody who looks you up sees it.');
}

function yg_do_emblem(int $gang, int $me): string
{
    return yg_said(gang_set_emblem($gang, $me, in_str('shape', 12, '', $_POST), in_str('field', 12, '', $_POST), in_str('mark', 12, '', $_POST), in_str('charge', 12, '', $_POST)), 'Up it goes', 'The gang has a new emblem.', 'info');
}

function yg_do_open(int $gang, int $me): string
{
    return crew_do_card($gang, $me);
}
