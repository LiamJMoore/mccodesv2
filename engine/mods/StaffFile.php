<?php
declare(strict_types=1);

/**
 * A player's file: the folder that heads staff_player.php and the pages that belong to it (staff_users.php), and what is in it.
 */
const MCC_FILE_REASONS = ['Abuse in chat', 'Abuse of new players', 'Spam', 'Begging', 'More than one account', 'Using a script', 'Selling accounts or money', 'Threats'];
const MCC_FILE_SIZES = ['mute' => [15, 60, 360, 1440, 10080], 'mail' => [1, 3, 7, 30], 'forum' => [1, 3, 7, 30], 'fed' => [1, 2, 7, 30, 365]];

/** Everything the folder's cover needs, or null. */
function staff_file(int $id): ?array
{
    global $db;
    return $id < 1 ? null : $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`money`, `u`.`crystals`, `u`.`bankmoney`, `u`.`cybermoney`, `u`.`laston`, `u`.`signedup`, `u`.`fedjail`, `u`.`mailban`, `u`.`mb_reason`, `u`.`forumban`, `u`.`fb_reason`, `u`.`user_level`, `u`.`staffnotes`, `u`.`gang`, `u`.`location`, `u`.`donatordays`,
        `u`.`hospital`, `u`.`jail`, `u`.`email`, `f`.`fed_days`, `f`.`fed_reason`, `g`.`gangNAME`, `c`.`cityname`, `m`.`until` AS `muted`, `m`.`reason` AS `mute_reason` FROM `users` AS `u` LEFT JOIN `fedjail` AS `f` ON `f`.`fed_userid` = `u`.`userid` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0
        LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` LEFT JOIN `v4_chat_mutes` AS `m` ON `m`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?', [$id]);
}

/** The parts of a file this member of staff may open: tab => [words, address]. */
function staff_file_tabs(int $id): array
{
    $out = ['about' => ['The person', "staff_player.php?u={$id}"], 'record' => ['Record', "staff_player.php?u={$id}&tab=record"]];
    if (staff_can('manage_player_reports')) {
        $out['reports'] = ['Reports', "staff_player.php?u={$id}&tab=reports"];
    }
    $out['notes'] = ['Notes', "staff_player.php?u={$id}&tab=notes"];
    if (staff_can('manage_users')) {
        $out['money'] = ['Money', "staff_player.php?u={$id}&tab=money"];
    }
    if (staff_can('view_user_inventory')) {
        $out['things'] = ['Things', "staff_player.php?u={$id}&tab=things"];
    }
    if (staff_can('view_logs')) {
        $out['mail'] = ['Mail', "staff_player.php?u={$id}&tab=mail"];
    }
    if (staff_can('manage_punishments')) {
        $out['same'] = ['Address', "staff_player.php?u={$id}&tab=same"];
    }
    if (staff_can('manage_users')) {
        $out['edit'] = ['Edit', "staff_users.php?action=edituserform&u={$id}"];
    }
    return $out;
}

/** The cover: photograph, name, what is stamped on it, and the tabs along its edge. */
function staff_file_head(array $f, string $tab): string
{
    $id = (int)$f['userid'];
    $stamps = [];
    if ((int)$f['fedjail'] > 0) {
        $stamps[] = 'Federal jail, ' . staff_count(max(1, (int)$f['fed_days']), 'day');
    }
    if ((int)$f['muted'] > time()) {
        $stamps[] = 'Muted, ' . chat_span((int)$f['muted'] - time());
    }
    if ((int)$f['mailban'] > 0) {
        $stamps[] = 'No mail, ' . staff_count((int)$f['mailban'], 'day');
    }
    if ((int)$f['forumban'] > 0) {
        $stamps[] = 'No forums, ' . staff_count((int)$f['forumban'], 'day');
    }
    $tabs = '';
    foreach (staff_file_tabs($id) as $k => [$words, $href]) {
        $tabs .= "<a href='" . e($href) . "'" . ($k === $tab ? " class='on' aria-current='page'" : '') . ">{$words}</a>";
    }
    $rank = staff_member($id);
    $was = staff_people()[$id] ?? null;
    return "<div class='folder'><nav class='folder-tabs' aria-label='Parts of the file'>{$tabs}</nav><div class='folder-in'><div class='case-pic'>" . art_face_img($id, 98) . "</div><div class='folder-id'><h3>" . e((string)$f['username']) . " <small>#{$id}</small></h3><p>Level " . number_format((int)$f['level'])
        . ((int)$f['user_level'] === 0 ? ', played by the game' : '') . ', here for ' . staff_since((int)$f['signedup']) . '. ' . ((int)$f['laston'] > time() - MCC_ONLINE_SECONDS ? 'On the streets now' : 'Last seen ' . talk_when((int)$f['laston'])) . ($f['cityname'] !== null ? ', in ' . text_show(typed_back((string)$f['cityname'])) : '') . '.</p>'
        . ($rank !== null ? "<p class='folder-rank'>" . staff_tag($rank) . ' ' . e($rank['name']) . ($rank['hidden'] ? ', playing quietly' : '') . '</p>' : ($was !== null && $was['former'] > 0 ? "<p class='folder-rank'>Was on the staff" . ($was['was'] !== '' ? ', as ' . e($was['was']) : '') . '</p>' : ''))
        . "<p class='folder-go'><a href='viewuser.php?u={$id}'>Profile</a><a href='mailbox.php?action=compose&amp;ID={$id}'>Write</a>" . ((int)$f['gang'] > 0 && $f['gangNAME'] !== null ? "<a href='gangs.php?action=view&amp;ID={$f['gang']}'>" . text_show(typed_back((string)$f['gangNAME'])) . '</a>' : '') . '</p></div>'
        . ($stamps ? "<div class='folder-stamps'>" . implode('', array_map(fn (string $s): string => "<span class='stamp'>{$s}</span>", $stamps)) . '</div>' : '') . '</div></div>';
}

/** One act as a drawer that opens: a reason, then a button for each size. Sizes beyond your limit say they have to be asked for. */
function staff_file_act(string $kind, array $f, string $token, array $reports = []): string
{
    $id = (int)$f['userid'];
    [$perms, $limit, $words, , $unit] = MCC_STAFF_ACTS[$kind];
    if (!staff_can($perms)) {
        return '';
    }
    $most = $limit === '' ? null : staff_limit($limit);
    $give = $kind === 'money' || $kind === 'crystals';
    $go = '';
    foreach (MCC_FILE_SIZES[$kind] ?? [] as $n) {
        $go .= "<button name='amount' value='{$n}'" . ($most !== null && $n > $most ? " class='ghost ask'" : '') . '>' . staff_amount($kind, $n) . ($most !== null && $n > $most ? '<small>Ask</small>' : '') . '</button>';
    }
    $open = is_string($_POST['act'] ?? null) && $_POST['act'] === $kind;
    $other = $kind === 'warn' ? "<button name='amount' value='0'>Warn them</button>" : "<span class='act-other'><label for='a-{$kind}-n'>" . ($give ? ($kind === 'money' ? 'Dollars' : 'Gold') : 'Or ' . $unit) . "</label><input type='number' min='1' id='a-{$kind}-n' name='other' inputmode='numeric' /><button" . ($give ? '' : " class='ghost'") . '>' . ($give ? 'Give it' : 'Do it') . '</button></span>';
    return "<details class='act' name='act'" . ($open ? ' open' : '') . '><summary>' . e($words) . ($most !== null ? '<small>' . staff_limit_words($limit, $most) . '</small>' : '') . "</summary><form action='staff_player.php?u={$id}' method='post' data-play><input type='hidden' name='verf' value='{$token}' /><input type='hidden' name='act' value='{$kind}' />
        <label for='a-{$kind}-r'>Why" . ($give ? '' : ' <small>They read this</small>') . "</label><input type='text' id='a-{$kind}-r' name='reason' maxlength='" . MCC_STAFF_REASON . "' required list='why' value='" . ($open ? e(in_str('reason', 1000, '', $_POST)) : '') . "' />"
        . ($reports && in_array($kind, MCC_STAFF_AGAINST, true) ? "<label class='act-why'><input type='checkbox' name='reports' value='{$reports['upto']}'" . ($open && !isset($_POST['reports']) ? '' : ' checked') . ' /> ' . ((int)$reports['n'] === 1 ? 'The report that waits is why' : "The {$reports['n']} reports that wait are why") . ' <small>Kept with the decision</small></label>' : '') . "<div class='act-go'>{$go}{$other}</div></form></details>";
}

/** The decisions about a player as rows, with a way to take each back for whoever may. */
function staff_file_record(int $id, string $token): string
{
    global $db;
    $names = staff_people();
    $rows = '';
    foreach ($db->all('SELECT `a`.*, `u`.`username`, `p`.`state` AS `appeal`, `p`.`answer`, `p`.`by` AS `heard` FROM `v4_staff_acts` AS `a` LEFT JOIN `users` AS `u` ON `u`.`userid` = `a`.`by` LEFT JOIN `v4_staff_appeals` AS `p` ON `p`.`act` = `a`.`id` WHERE `a`.`target` = ? ORDER BY `a`.`id` DESC LIMIT 60', [$id]) as $a) {
        $rows .= '<li' . ((int)$a['undone'] > 0 ? " class='gone'" : '') . "><div><b>" . e(MCC_STAFF_DID[$a['kind']] ?? $a['kind']) . ((int)$a['amount'] > 0 ? ', ' . staff_amount($a['kind'], (int)$a['amount']) : '') . '</b><p>' . text_show((string)$a['reason']) . '</p><small>' . date('j F Y, H:i', (int)$a['at']) . ', by ' . e((string)($a['username'] ?? 'somebody who has left'))
            . ((int)$a['ok'] > 0 ? ', approved by ' . e($names[(int)$a['ok']]['username'] ?? 'somebody who has left') : '') . ((int)$a['undone'] > 0 ? '. Taken back ' . talk_when((int)$a['undone']) : '') . ($a['appeal'] !== null ? '. ' . ['waiting' => 'Appeal waiting', 'won' => 'Appeal upheld', 'stands' => 'Appeal heard, it stands'][$a['appeal']] ?? '' : '') . '.</small></div>'
            . (staff_may_undo($a) ? "<form action='staff_player.php?u={$id}&amp;tab=record' method='post' data-play><input type='hidden' name='verf' value='{$token}' /><button name='undo' value='{$a['id']}' class='ghost'>Take it back</button></form>" : '') . '</li>';
    }
    // what was done before this version, or by hand, is in the old jail log
    foreach ($db->all('SELECT `j`.`jaTIME`, `j`.`jaDAYS`, `j`.`jaREASON`, `u`.`username` FROM `jaillogs` AS `j` LEFT JOIN `users` AS `u` ON `u`.`userid` = `j`.`jaJAILER` WHERE `j`.`jaJAILED` = ? AND `j`.`jaTIME` < COALESCE((SELECT MIN(`at`) FROM `v4_staff_acts` WHERE `target` = ? AND `kind` = \'fed\'), 4000000000) ORDER BY `j`.`jaTIME` DESC LIMIT 20', [$id, $id]) as $j) {
        $rows .= '<li><div><b>Federal jail, ' . staff_count((int)$j['jaDAYS'], 'day') . '</b><p>' . staff_text($j['jaREASON']) . '</p><small>' . date('j F Y, H:i', (int)$j['jaTIME']) . ', by ' . e((string)($j['username'] ?? 'somebody who has left')) . '.</small></div></li>';
    }
    return $rows === '' ? "<p class='quiet'>Nothing has ever been done to them, or for them.</p>" : "<ol class='rec'>{$rows}</ol>";
}
