<?php
declare(strict_types=1);
/**
 * LMCodes: staff, a player's file. Without ?u= it finds one. Everything a role may see about somebody and everything it may do
 * to them is here; staff_do() (engine/mods/StaffDesk.php) decides what is allowed. Reading mail or an address is written in the staff log.
 */
global $db, $h, $userid;
require_once('sglobals.php');

const FILE_SORTS = ['laston' => 'Last seen', 'userid' => 'Newest', 'level' => 'Level', 'money' => 'Cash'];
const FILE_KINDS = ['all' => 'Everybody', 'new' => 'New this week', 'trouble' => 'Punished now', 'staff' => 'Staff'];

$id = in_int('u', 0, $_GET);
$f = staff_file($id);
if ($f === null) {
    player_list($id > 0);
    $h->endpage();
    exit;
}

$said = '';
$shown = '';
if (staff_sent('staff_file', $said)) {
    if (isset($_POST['act'])) {
        $kind = in_choice('act', array_keys(MCC_STAFF_ACTS), '', $_POST);
        $n = in_int('other', 0, $_POST) ?: in_int('amount', 0, $_POST);
        $upto = in_int('reports', 0, $_POST);                             // the open reports this is for, up to the newest on the page
        $why = 'Pick something to do.';
        if ($kind !== '') {
            $why = staff_alone(function () use ($db, $userid, $f, $id, $kind, $n, $upto): ?string {
                $why = null;
                $db->attempt(function () use ($db, $userid, $f, $id, $kind, $n, $upto, &$why): bool {
                    unset($GLOBALS['mcc_staff_ask']);
                    $why = staff_do($kind, $f, $n, in_str('reason', 1000, '', $_POST));
                    if ($upto > 0 && $id !== (int)$userid && in_array($kind, MCC_STAFF_AGAINST, true) && check_access('manage_player_reports')) {
                        if ($why === null) {
                            proof_close($id, $upto, 'acted', (int)$GLOBALS['mcc_staff_act']);
                        } elseif (isset($GLOBALS['mcc_staff_ask'])) {
                            $db->exec("UPDATE `preports` SET `prASK` = ? WHERE `prREPORTED` = ? AND `prSTATE` = 'open' AND `prID` <= ?", [$GLOBALS['mcc_staff_ask'], $id, $upto]);
                        }
                    }
                    return $why === null || isset($GLOBALS['mcc_staff_ask']);
                });
                return $why;
            });
        }
        $said = $why === null ? staff_done(match ($kind) {
            'warn' => "{$f['username']} has been warned.", 'money', 'crystals' => "{$f['username']} was given " . staff_amount($kind, $n) . '.',
            default => MCC_STAFF_DID[$kind] . " for " . staff_amount($kind, $n) . '. They have been told why.'
        }) : staff_error($why);
        $_POST = $why === null ? [] : $_POST;
    } elseif (isset($_POST['undo'])) {
        $a = $db->row('SELECT * FROM `v4_staff_acts` WHERE `id` = ? AND `target` = ?', [in_int('undo', 0, $_POST), $id]);
        $why = $a === null || !staff_may_undo($a) ? 'That is not yours to take back.' : staff_undo((int)$a['id'], (int)$userid);
        $said = $why === null ? staff_done('Taken back.') : staff_error($why);
    } elseif (isset($_POST['note'])) {
        $note = text_clean(in_str('note', 8000, '', $_POST), true);
        if ($note === '' || text_length($note) > 2000 || !staff_once("note:{$id}:{$note}", 60)) {
            $said = staff_error($note === '' ? 'Write something first.' : (text_length($note) > 2000 ? 'Keep a note under 2,000 characters.' : 'That note is there already.'));
        } else {
            $db->insert('v4_staff_notes', ['userid' => $id, 'by' => (int)$userid, 'at' => time(), 'text' => $note]);
            $said = staff_done('Your note is in the file.');
        }
    } elseif (isset($_POST['read'])) {
        $what = in_choice('read', ['mail', 'address', 'things'], '', $_POST);
        if ($what === '' || !check_access(['mail' => 'view_logs', 'address' => 'manage_punishments', 'things' => 'view_user_inventory'][$what])) {
            $said = staff_error('Your role does not cover that.');
        } elseif (!staff_may_touch($id) && $id !== (int)$userid) {
            $said = staff_error('That player stands level with you or higher.');
        } else {
            staff_log(['mail' => 'Read the mail of', 'address' => 'Looked up the address of', 'things' => 'Looked through the things of'][$what] . " {$f['username']} [{$id}]");
            $shown = $what;
        }
    } elseif (isset($_POST['out'])) {
        if (!check_access('manage_users') || !staff_may_touch($id)) {
            $said = staff_error('Your role does not cover that.');
        } else {
            $db->exec('UPDATE `users` SET `force_logout` = 1 WHERE `userid` = ?', [$id]);
            staff_log("Forced {$f['username']} [{$id}] to log out");
            $said = staff_done('They will be logged out the next time they load a page.');
        }
    }
    $f = staff_file($id);
}
$tabs = staff_file_tabs($id);
$tab = in_choice('tab', array_keys($tabs), 'about', $_GET);
$token = request_csrf_code('staff_file');
$touch = staff_may_touch($id) && !($id === (int)$userid && !staff_can('administrator'));
$ask = fn (string $what, string $words, string $lede): string => "<p>{$lede}</p><form action='staff_player.php?u={$id}&amp;tab={$tab}' method='post' data-play><input type='hidden' name='verf' value='{$token}' /><button name='read' value='{$what}'>{$words}</button></form>";

$open_reports = $id !== (int)$userid && staff_can('manage_player_reports') ? $db->row("SELECT COUNT(*) AS `n`, MAX(`prID`) AS `upto` FROM `preports` WHERE `prREPORTED` = ? AND `prSTATE` = 'open' HAVING COUNT(*) > 0", [$id]) ?? [] : [];

echo staff_file_head($f, $tab) . $said . "<div class='file-body'><section class='file-main'>";
if ($tab === 'about') {
    $n = $db->row("SELECT (SELECT COUNT(*) FROM `preports` WHERE `prREPORTED` = ? AND `prSTATE` = 'open') AS `reports`, (SELECT COUNT(*) FROM `v3_tickets` WHERE `userid` = ?) AS `tickets`, (SELECT COUNT(*) FROM `v4_staff_acts` WHERE `target` = ? AND `undone` = 0 AND `kind` IN ('warn', 'mute', 'mail', 'forum', 'fed')) AS `acts`", [$id, $id, $id]);
    $facts = ['Punished' => (int)$n['acts'] === 0 ? 'Never' : ((int)$n['acts'] === 1 ? 'Once' : "{$n['acts']} times"), 'Reports waiting' => staff_can('manage_player_reports') ? number_format((int)$n['reports']) : null, 'Tickets' => number_format((int)$n['tickets'])];
    if (staff_can('manage_users')) {
        $facts += ['Cash' => money_formatter((int)$f['money']), 'Bank' => (int)$f['bankmoney'] < 0 ? 'No account' : money_formatter((int)$f['bankmoney']), 'Cyber Bank' => (int)$f['cybermoney'] < 0 ? 'No account' : money_formatter((int)$f['cybermoney']), 'Gold' => number_format((int)$f['crystals']), 'Donator' => (int)$f['donatordays'] > 0 ? staff_count((int)$f['donatordays'], 'day') . ' left' : 'No'];
    }
    echo "<dl class='file-facts'>";
    foreach (array_filter($facts, fn ($v): bool => $v !== null) as $k => $v) {
        echo "<div><dt>{$k}</dt><dd>{$v}</dd></div>";
    }
    echo '</dl>';
    foreach ([['fedjail', 'fed_reason', 'In federal jail'], ['mailban', 'mb_reason', 'Banned from mail'], ['forumban', 'fb_reason', 'Banned from the forums']] as [$col, $why, $words]) {
        echo (int)$f[$col] > 0 ? "<p><b>{$words}.</b> The reason given: " . staff_text((string)$f[$why]) . '</p>' : '';
    }
    echo '<h4>Latest</h4>' . staff_file_record($id, $token);
    foreach (staff_notes($id, 3) as $i => $x) {
        echo ($i === 0 ? '<h4>Notes</h4>' : '') . "<blockquote class='note'><p>" . text_show($x['text']) . '</p><small>' . e((string)($x['username'] ?? 'Somebody who has left')) . ', ' . talk_when((int)$x['at']) . '</small></blockquote>';
    }
} elseif ($tab === 'record') {
    echo '<h4>Every decision</h4>' . staff_file_record($id, $token);
} elseif ($tab === 'reports') {
    if ($id === (int)$userid) {
        echo "<h4>Reports about you</h4><p class='quiet'>Somebody else reads those.</p>";
    } else {
        $rows = proof_file($id, false);
        echo '<h4>Reports about them</h4>' . ($rows === '' ? "<p class='quiet'>Nobody has reported them.</p>" : $rows . ($open_reports ? "<p><a class='btn' href='staff_queue.php?kind=report#case-report-{$id}'>Decide</a></p>" : ''));
    }
    $sum = proof_sender($id);
    echo '<h4>Reports they sent</h4>' . ($sum['sent'] === 0 ? "<p class='quiet'>They have never reported anybody.</p>" : '<p>' . staff_count($sum['sent'], 'report') . ": {$sum['acted']} led to something, {$sum['closed']} did not" . ($sum['sent'] > $sum['acted'] + $sum['closed'] ? ', ' . ($sum['sent'] - $sum['acted'] - $sum['closed']) . ' still waiting' : '') . '.</p>' . proof_file($id, true))
        . "<p class='quiet'>A report is deleted " . MCC_PROOF_DAYS . ' days after it was answered.</p>';
} elseif ($tab === 'notes') {
    echo '<h4>Notes between staff</h4>' . staff_form("staff_player.php?u={$id}&tab=notes", 'staff_file', staff_field('Add a note', 'note', '', 'textarea', 'Only staff read these. Facts age better than opinions.'), 'Put it in the file', [], '', $token);
    foreach (staff_notes($id) as $x) {
        echo "<blockquote class='note'><p>" . text_show($x['text']) . '</p><small>' . e((string)($x['username'] ?? 'Somebody who has left')) . ', ' . talk_when((int)$x['at']) . '</small></blockquote>';
    }
    echo trim((string)$f['staffnotes']) !== '' && staff_can('manage_users') ? "<h4>The old notepad</h4><blockquote class='note'><p>" . staff_text($f['staffnotes'], true) . "</p><small><a href='staffnotes.php?ID={$id}'>Change it</a></small></blockquote>" : '';
} elseif ($tab === 'money') {
    $rows = [];
    foreach (ledger_lines(['userid' => $id, 'wallet' => '', 'min' => 0, 'page' => ''], 25) as $l) {
        $size = ($l['wallet'] === 'crystals' ? '' : '$') . number_format(abs((int)$l['delta']));
        $rows[] = [talk_when((int)$l['at']), e(['money' => 'Cash', 'crystals' => 'Gold', 'bankmoney' => 'Bank', 'cybermoney' => 'Cyber Bank'][$l['wallet']] ?? $l['wallet']), (int)$l['delta'] > 0 ? "<b class='amt-in'>+ {$size}</b>" : "<b class='amt-out'>&minus; {$size}</b>", e(ledger_label((string)$l['page'], (string)$l['note']))];
    }
    echo '<h4>The last 25 changes</h4>' . staff_table(['When', 'Where it is', 'Change', 'What for'], $rows, 'Nothing has moved.') . "<p><a href='staff_ledger.php?u={$id}'>The whole ledger</a></p>";
} elseif ($tab === 'things') {
    if ($shown !== 'things') {
        echo '<h4>What they carry</h4>' . $ask('things', 'Look through their things', 'Looking is written in the staff log.');
    } else {
        $rows = [];
        $may = staff_can('manage_users') && $touch;
        $bin = $may ? request_csrf_code('staff_deleinv') : '';
        foreach ($db->all('SELECT `iv`.`inv_id`, `iv`.`inv_qty`, `i`.* FROM `inventory` AS `iv` INNER JOIN `items` AS `i` ON `i`.`itmid` = `iv`.`inv_itemid` WHERE `iv`.`inv_userid` = ? ORDER BY `i`.`itmname` LIMIT 300', [$id]) as $i) {
            $rows[] = [item_icon($i, 34) . ' ' . staff_text($i['itmname']) . ((int)$i['inv_qty'] > 1 ? ' &times;' . number_format((int)$i['inv_qty']) : ''), money_formatter((int)$i['itmsellprice']), $may ? staff_button('staff_users.php?action=deleinv', 'staff_deleinv', 'Take it away', ['ID' => $i['inv_id']], 'danger', $bin) : ''];
        }
        echo '<h4>What they carry</h4>' . staff_table(['Item', 'Sells for', ''], $rows, 'Nothing.');
    }
} elseif ($tab === 'mail') {
    if ($shown !== 'mail') {
        echo '<h4>Their mail</h4>' . $ask('mail', 'Read their last 30 letters', 'It is private. Read it when a case needs it. Your name goes in the staff log, and the owner sees that.');
    } else {
        echo '<h4>Their last 30 letters</h4>';
        foreach ($db->all('SELECT `m`.`mail_subject`, `m`.`mail_text`, `m`.`mail_time`, `m`.`mail_from`, `m`.`mail_to`, `a`.`username` AS `from`, `b`.`username` AS `to` FROM `mail` AS `m` LEFT JOIN `users` AS `a` ON `a`.`userid` = `m`.`mail_from` LEFT JOIN `users` AS `b` ON `b`.`userid` = `m`.`mail_to` WHERE `m`.`mail_from` = ? OR (`m`.`mail_to` = ? AND `m`.`mail_from` > 0) ORDER BY `m`.`mail_id` DESC LIMIT 30', [$id, $id]) as $m) {
            echo "<blockquote class='note'>" . (staff_private(...array_diff([(int)$m['mail_from'], (int)$m['mail_to']], [$id])) ? '<p>Private</p>' : '<b>' . staff_text($m['mail_subject']) . '</b><p>' . staff_text($m['mail_text'], true) . '</p>') . '<small>' . e((string)($m['from'] ?? 'Somebody who has left')) . ' to ' . e((string)($m['to'] ?? 'somebody who has left')) . ', ' . talk_when((int)$m['mail_time']) . '</small></blockquote>';
        }
    }
} elseif ($tab === 'same') {
    if ($shown !== 'address') {
        echo '<h4>Where they play from</h4>' . $ask('address', 'Show their address and who shares it', 'An address is personal. Looking is written in the staff log.');
    } else {
        $ip = $db->row('SELECT `lastip`, `lastip_login`, `lastip_signup`, `email` FROM `users` WHERE `userid` = ?', [$id]);
        echo "<h4>Where they play from</h4><dl class='file-facts'><div><dt>Last page</dt><dd>" . e((string)$ip['lastip']) . '</dd></div><div><dt>Last login</dt><dd>' . e((string)$ip['lastip_login']) . '</dd></div><div><dt>Sign-up</dt><dd>' . e((string)$ip['lastip_signup']) . '</dd></div>' . (staff_can('manage_users') ? '<div><dt>Email</dt><dd>' . e((string)$ip['email']) . '</dd></div>' : '') . '</dl>';
        $rows = [];
        foreach ((string)$ip['lastip'] === '' ? [] : $db->all('SELECT `userid`, `username`, `level`, `laston` FROM `users` WHERE (`lastip` = ? OR (`lasthome` <> ? AND `lasthome` = ?)) AND `userid` <> ? ORDER BY `laston` DESC LIMIT 50', [(string)$ip['lastip'], '', accounts_home((string)$ip['lastip']), $id]) as $o) {
            if (staff_private((int)$o['userid'])) {
                continue;                              // their address would be the one shown above
            }
            $rows[] = ["<a href='staff_player.php?u={$o['userid']}'>" . e((string)$o['username']) . "</a> [{$o['userid']}]", number_format((int)$o['level']), talk_when((int)$o['laston'])];
        }
        echo '<h4>Others on the same address</h4>' . staff_table(['Player', 'Level', 'Last seen'], $rows, 'Nobody.') . "<p class='quiet'>A family or a caf&eacute; shares one too. <a href='staff_accounts.php'>Shared accounts</a> weighs more signs than this.</p>";
    }
}
echo "</section><aside class='file-do'><h4>Do something</h4>";
if (!$touch) {
    echo "<p class='quiet'>" . ($id === (int)$userid ? 'This is you. Somebody else has to.' : 'They stand level with you or higher, so this is not yours to do.') . '</p>';
} else {
    foreach (array_keys(MCC_STAFF_ACTS) as $kind) {
        echo in_array($kind, MCC_STAFF_AGAINST, true) && staff_place($id) >= 100 ? '' : staff_file_act($kind, $f, $token, $open_reports);
    }
    echo "<datalist id='why'>" . implode('', array_map(fn (string $r): string => '<option value="' . e($r) . '"></option>', MCC_FILE_REASONS)) . '</datalist>';
    echo staff_can('credit_item') ? "<p class='act-link'><a href='staff_items.php?action=giveitem&amp;XID={$id}'>Give them an item</a></p>" : '';
    echo staff_can('manage_donator_packs') ? "<p class='act-link'><a href='staff_special.php?action=givedpform&amp;XID={$id}'>Give a store pack</a></p>" : '';
    echo staff_can('manage_staff') && $id !== (int)$userid ? "<p class='act-link'><a href='staff_roles.php?action=grant&amp;XID={$id}'>" . (staff_member($id) === null ? 'Bring them onto the staff' : 'Change their rank') . '</a></p>' : '';
    if (staff_can('manage_users')) {
        echo "<form action='staff_player.php?u={$id}&amp;tab={$tab}' method='post' data-play class='act-link'><input type='hidden' name='verf' value='{$token}' /><button name='out' value='1' class='ghost'>Log them out</button></form>";
        echo $id > 1 && $id !== (int)$userid ? "<p class='act-link'><a href='staff_users.php?action=deluser&amp;XID={$id}'>Delete the account</a></p>" : '';
    }
}
echo '</aside></div>';
$h->endpage();

/** Find somebody: a search, a few kinds, and a sort. */
function player_list(bool $missing): void
{
    global $db;
    $q = in_str('q', 60, '', $_GET);
    $kind = in_choice('kind', array_keys(FILE_KINDS), 'all', $_GET);
    $sort = in_choice('sort', array_keys(FILE_SORTS), 'laston', $_GET);
    $st = in_int('st', 0, $_GET);
    $where = '`u`.`user_level` > 0';
    $vals = [];
    if ($q !== '') {
        $where .= ' AND (`u`.`username` LIKE ? OR `u`.`userid` = ?)';
        $vals = ['%' . addcslashes($q, '%_\\') . '%', ctype_digit($q) ? min((int)$q, 2147483647) : 0];
    }
    $where .= match ($kind) {
        'new' => ' AND `u`.`signedup` > ' . (time() - 7 * 86400) . cast_not_sql(),
        'trouble' => ' AND (`u`.`fedjail` > 0 OR `u`.`mailban` > 0 OR `u`.`forumban` > 0 OR `m`.`until` > ' . time() . ')',
        'staff' => ' AND EXISTS (SELECT 1 FROM `users_roles` AS `ur` WHERE `ur`.`userid` = `u`.`userid` AND `ur`.`staff_role` > 0)',
        default => '',
    };
    if ($sort === 'money' && !staff_can('manage_users')) {
        $sort = 'laston';
    }
    $from = 'FROM `users` AS `u` LEFT JOIN `v4_chat_mutes` AS `m` ON `m`.`userid` = `u`.`userid` WHERE ' . $where;
    $total = (int)$db->value("SELECT COUNT(*) {$from}", $vals);
    $st = $st >= $total ? 0 : $st - $st % 40;
    $link = fn (array $c): string => 'staff_player.php?' . http_build_query(array_filter($c + ['q' => $q, 'kind' => $kind, 'sort' => $sort], fn ($v): bool => $v !== ''));
    echo staff_page_head('Players', $missing ? 'There is nobody with that number.' : '') . "<form class='shelf-find' action='staff_player.php' method='get'><input type='search' name='q' value='" . e($q) . "' placeholder='Name or number' aria-label='Name or number' /><input type='hidden' name='kind' value='{$kind}' />" . staff_select('Sort by', 'sort', array_diff_key(FILE_SORTS, staff_can('manage_users') ? [] : ['money' => 1]), $sort) . "<button>Find</button></form><nav class='chips' aria-label='Which players'>";
    foreach (FILE_KINDS as $k => $words) {
        echo "<a href='" . e($link(['kind' => $k])) . "'" . ($k === $kind ? " class='on' aria-current='true'" : '') . ">{$words}</a>";
    }
    echo '</nav>';
    $rows = '';
    foreach ($db->all("SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`laston`, `u`.`signedup`, `u`.`money`, `u`.`fedjail`, `u`.`mailban`, `u`.`forumban`, `m`.`until` {$from} ORDER BY `u`.`{$sort}` DESC, `u`.`userid` LIMIT 40 OFFSET ?", [...$vals, $st]) as $r) {
        $marks = array_filter([(int)$r['fedjail'] > 0 ? 'Jailed' : '', (int)$r['mailban'] > 0 ? 'No mail' : '', (int)$r['forumban'] > 0 ? 'No forums' : '', (int)$r['until'] > time() ? 'Muted' : '']);
        $rows .= "<li><a href='staff_player.php?u={$r['userid']}'>" . art_face_img((int)$r['userid'], 52) . '<span><b>' . (staff_name((int)$r['userid'], (string)$r['username']) ?? e((string)$r['username'])) . '</b><small>#' . $r['userid'] . ', level ' . number_format((int)$r['level']) . ', here for ' . staff_since((int)$r['signedup']) . '</small></span><span class="who-end">'
            . implode(' ', array_map(fn (string $m): string => "<span class='tag bad'>{$m}</span>", $marks)) . '<small>' . ((int)$r['laston'] > time() - MCC_ONLINE_SECONDS ? 'On now' : ((int)$r['laston'] > 0 ? talk_when((int)$r['laston']) : 'Never seen')) . (staff_can('manage_users') ? ', ' . money_formatter((int)$r['money']) : '') . '</small></span></a></li>';
    }
    echo $rows === '' ? "<p class='quiet'>Nobody like that.</p>" : "<ul class='who-list'>{$rows}</ul>" . staff_pages($link([]), $total, 40, $st);
}
