<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/**
 * Staff: the logs. Everything in them was typed by a player or carries a player's name, so every cell goes through
 * staff_text(), staff_who() or e(). Reading a log is itself recorded.
 */
global $db, $h;
require_once('sglobals.php');
staff_need('view_logs');

const MCC_LOG_PAGE = 100;

/** The three kinds of transfer share a table shape: table, title, words for the log line. */
const MCC_XFER_LOGS = ['cashlogs' => ['cashxferlogs', 'Cash sent', 'Cash Xfer Logs'], 'cryslogs' => ['crystalxferlogs', 'Crystals sent', 'Crystal Xfer Logs'], 'banklogs' => ['bankxferlogs', 'Bank transfers', 'Bank Xfer Logs']];

const MCC_LOG_TABS = ['staff_logs.php?action=cashlogs' => 'Cash', 'staff_logs.php?action=cryslogs' => 'Crystals', 'staff_logs.php?action=banklogs' => 'Banks', 'staff_logs.php?action=itmlogs' => 'Items', 'staff_logs.php?action=atklogs' => 'Attacks'];

match ($action = (string)in_str('action', 20, '', $_GET)) {
    'atklogs' => view_attack_logs(),
    'itmlogs' => view_itm_logs(),
    'cashlogs', 'cryslogs', 'banklogs' => view_xfer_logs($action),
    'maillogs' => view_mail_logs(),
    'stafflogs' => view_staff_logs(),
    'cron-fails' => view_cron_fail_logs(),
    default => page_stop('No such log', 'Pick one from the staff panel.', 'help', 'staff.php', 'Staff panel'),
};

/** The heading, the pages and the table of one log. $sql is given its LIMIT here; $line turns a row into cells. */
function log_page(string $action, string $title, string $count_sql, string $sql, array $headers, callable $line, string $record = '', string $said = ''): void
{
    global $db;
    $total = (int)$db->value($count_sql);
    $st    = in_int('st', 0, $_GET);
    $st    = $st >= $total ? 0 : $st - $st % MCC_LOG_PAGE;
    $rows  = array_map($line, $db->all("{$sql} LIMIT ? OFFSET ?", [MCC_LOG_PAGE, $st]));
    $pages = staff_pages("staff_logs.php?action={$action}", $total, MCC_LOG_PAGE, $st);
    $tabs  = '';
    // the staff's own record is under Staff, private mail under Messages, failed jobs under Settings; the rest are what players sent each other
    foreach (in_array($action, ['stafflogs', 'maillogs', 'cron-fails'], true) ? [] : MCC_LOG_TABS as $href => $words) {
        $tabs .= "<a href='" . e($href) . "'" . (str_ends_with($href, "action={$action}") ? " class='on' aria-current='page'" : '') . '>' . e($words) . '</a>';
    }
    echo staff_page_head($title, number_format($total) . ($total === 1 ? ' line' : ' lines') . ', newest first.') . ($tabs !== '' ? "<nav class='chips' aria-label='Kinds'>{$tabs}</nav>" : '') . "{$said}{$pages}"
        . staff_table($headers, $rows, 'Nothing has been recorded yet.') . $pages;
    if ($record !== '') {
        staff_log($record . ' (Page ' . (intdiv($st, MCC_LOG_PAGE) + 1) . ')');
    }
}

function log_time(int|string $at): string
{
    return date('j M Y, g:i:s a', (int)$at);
}

/** A link to punish the two players on a line. Only for staff who may. */
function log_punish(string $form, string $word, int|string $from, int|string $to): string
{
    return staff_can('manage_punishments')
        ? "<a href='staff_punit.php?action={$form}&amp;XID=" . (int)$from . "'>{$word} sender</a><br /><a href='staff_punit.php?action={$form}&amp;XID=" . (int)$to . "'>{$word} receiver</a>" : '';
}

function view_attack_logs(): void
{
    log_page('atklogs', 'Attacks', 'SELECT COUNT(*) FROM `attacklogs`',
        'SELECT `stole`, `result`, `attacked`, `attacker`, `time`, `u1`.`username` AS `un_attacker`, `u2`.`username` AS `un_attacked` FROM `attacklogs` AS `a`
         LEFT JOIN `users` AS `u1` ON `a`.`attacker` = `u1`.`userid` LEFT JOIN `users` AS `u2` ON `a`.`attacked` = `u2`.`userid` ORDER BY `a`.`time` DESC, `a`.`log_id` DESC',
        ['When', 'Attacker', 'Attacked', 'Winner', 'What happened'], function (array $r): array {
            $won  = $r['result'] === 'won';
            $what = !$won ? 'Nothing' : match ((int)$r['stole']) {
                -1 => 'Put in hospital',
                -2 => 'Attacked and left',
                default => 'Mugged for ' . money_formatter((int)$r['stole']),
            };
            return [log_time($r['time']), staff_who($r['attacker'], $r['un_attacker']), staff_who($r['attacked'], $r['un_attacked']), staff_text((string)($won ? $r['un_attacker'] : $r['un_attacked'])), $what];
        }, 'Looked at the attack logs');
}

function view_itm_logs(): void
{
    log_page('itmlogs', 'Items sent', 'SELECT COUNT(*) FROM `itemxferlogs`',
        'SELECT `ixTO`, `ixFROM`, `ixQTY`, `ixTIME`, `ixTOIP`, `ixFROMIP`, `u1`.`username` AS `sender`, `u2`.`username` AS `sent`, `i`.`itmname` AS `item` FROM `itemxferlogs` AS `ix`
         LEFT JOIN `users` AS `u1` ON `ix`.`ixFROM` = `u1`.`userid` LEFT JOIN `users` AS `u2` ON `ix`.`ixTO` = `u2`.`userid` LEFT JOIN `items` AS `i` ON `i`.`itmid` = `ix`.`ixITEM` ORDER BY `ix`.`ixTIME` DESC, `ix`.`ixID` DESC',
        ['When', 'From', 'To', 'From IP', 'To IP', 'Same IP', 'Item'], fn (array $r): array => [log_time($r['ixTIME']), staff_who($r['ixFROM'], $r['sender']), staff_who($r['ixTO'], $r['sent']),
            e($r['ixFROMIP']), e($r['ixTOIP']), $r['ixFROMIP'] === $r['ixTOIP'] ? "<span class='tag bad'>Same IP</span>" : 'No', staff_text($r['item'] ?? 'Deleted item') . ' &times;' . number_format((int)$r['ixQTY'])],
        'Looked at the Item Xfer Logs');
}

function view_xfer_logs(string $which): void
{
    [$table, $title, $words] = MCC_XFER_LOGS[$which];
    $bank = $which === 'banklogs';
    log_page($which, $title, "SELECT COUNT(*) FROM `{$table}`",
        'SELECT `cxAMOUNT`, `cxTO`, `cxFROM`, `cxTIME`, `cxID`, `cxTOIP`, `cxFROMIP`, ' . ($bank ? '`cxBANK`, ' : '') . "`u1`.`username` AS `sender`, `u2`.`username` AS `sent` FROM `{$table}` AS `cx`
         LEFT JOIN `users` AS `u1` ON `cx`.`cxFROM` = `u1`.`userid` LEFT JOIN `users` AS `u2` ON `cx`.`cxTO` = `u2`.`userid` ORDER BY `cx`.`cxTIME` DESC, `cx`.`cxID` DESC",
        ['When', 'From', 'To', 'Same IP', $bank ? 'Amount and bank' : 'Amount', 'Punish'], function (array $r) use ($which, $bank): array {
            $amount = $which === 'cryslogs' ? number_format((int)$r['cxAMOUNT']) . ' crystals' : money_formatter((int)$r['cxAMOUNT']);
            return [log_time($r['cxTIME']) . '<br /><small>#' . (int)$r['cxID'] . '</small>', staff_who($r['cxFROM'], $r['sender']) . '<br /><small>' . e($r['cxFROMIP']) . '</small>',
                staff_who($r['cxTO'], $r['sent']) . '<br /><small>' . e($r['cxTOIP']) . '</small>', $r['cxFROMIP'] === $r['cxTOIP'] ? "<span class='tag bad'>Same IP</span>" : 'No',
                $amount . ($bank ? '<br /><small>' . ($r['cxBANK'] === 'cyber' ? 'Cyber Bank' : 'City Bank') . '</small>' : ''), log_punish('fedform', 'Jail', $r['cxFROM'], $r['cxTO'])];
        }, "Viewed the {$words}");
}

function view_mail_logs(): void
{
    log_page('maillogs', 'Mail', 'SELECT COUNT(*) FROM `mail` WHERE `mail_from` != 0',
        'SELECT `mail_text`, `mail_subject`, `mail_to`, `mail_from`, `mail_time`, `mail_id`, `u1`.`username` AS `sender`, `u2`.`username` AS `sent` FROM `mail` AS `m`
         LEFT JOIN `users` AS `u1` ON `m`.`mail_from` = `u1`.`userid` LEFT JOIN `users` AS `u2` ON `m`.`mail_to` = `u2`.`userid` WHERE `m`.`mail_from` != 0 ORDER BY `m`.`mail_time` DESC, `m`.`mail_id` DESC',
        ['When', 'From', 'To', 'Message', 'Punish'], fn (array $r): array => [log_time($r['mail_time']) . '<br /><small>#' . (int)$r['mail_id'] . '</small>', staff_who($r['mail_from'], $r['sender']),
            staff_who($r['mail_to'], $r['sent']), '<b>' . staff_text($r['mail_subject']) . '</b><br />' . staff_text($r['mail_text'], true), log_punish('mailform', 'Mail ban', $r['mail_from'], $r['mail_to'])],
        'Viewed the Mail Logs');
}

/** What staff did, as a typed record: who, what, and a way back where one is safe (staff_undo() in engine/mods/StaffDesk.php). */
function view_staff_logs(): void
{
    global $db, $userid;
    $said = '';
    if (staff_sent('staff_undo', $said)) {
        $a = $db->row('SELECT * FROM `v4_staff_acts` WHERE `id` = ?', [in_int('undo', 0, $_POST)]);
        $why = $a === null || !staff_may_undo($a) ? 'That is not yours to take back.' : staff_undo((int)$a['id'], (int)$userid);
        $said = $why === null ? staff_done('Taken back. The record keeps both lines.') : staff_error($why);
    }
    $who = in_int('who', 0, $_GET);
    $q = in_str('q', 60, '', $_GET);
    $where = '1 = 1' . ($who > 0 ? ' AND `s`.`user` = ' . $who : '') . ($q !== '' ? ' AND `s`.`action` LIKE ?' : '');
    $vals = $q !== '' ? ['%' . addcslashes($q, '%_\\') . '%'] : [];
    $total = (int)$db->value("SELECT COUNT(*) FROM `stafflog` AS `s` WHERE {$where}", $vals);
    $st = in_int('st', 0, $_GET);
    $st = $st >= $total ? 0 : $st - $st % MCC_LOG_PAGE;
    $names = [0 => 'Everybody'];
    foreach ($db->all('SELECT `u`.`userid`, `u`.`username` FROM `users` AS `u` WHERE `u`.`userid` IN (SELECT DISTINCT `user` FROM `stafflog`) ORDER BY `u`.`username` LIMIT 200') as $r) {
        $names[(int)$r['userid']] = $r['username'];
    }
    $token = request_csrf_code('staff_undo');
    $rows = '';
    $day = '';
    $ips = staff_can('administrator');
    foreach ($db->all("SELECT `s`.`id` AS `line`, `s`.`ip`, `s`.`time`, `s`.`action`, `s`.`user`, `u`.`username`, `a`.* FROM `stafflog` AS `s` LEFT JOIN `users` AS `u` ON `s`.`user` = `u`.`userid` LEFT JOIN `v4_staff_acts` AS `a` ON `a`.`log` = `s`.`id` AND `a`.`log` > 0 WHERE {$where} ORDER BY `s`.`id` DESC LIMIT ? OFFSET ?", [...$vals, MCC_LOG_PAGE, $st]) as $r) {
        $on = date('l j F Y', (int)$r['time']);
        if ($on !== $day) {
            $rows .= "<li class='day'>" . ($day = $on) . '</li>';
        }
        $undo = $r['id'] !== null && staff_may_undo($r);
        $rows .= '<li' . ((int)$r['undone'] > 0 ? " class='gone'" : '') . '><time>' . date('H:i', (int)$r['time']) . '</time> <b>' . e((string)($r['username'] ?? 'Somebody who has left')) . '</b> <span>' . staff_text($r['action']) . '</span>' . ($ips ? ' <small>' . e($r['ip']) . '</small>' : '')
            . ((int)$r['undone'] > 0 ? ' <em>taken back</em>' : '') . ($undo ? "<form action='staff_logs.php?action=stafflogs&amp;st={$st}" . ($who ? "&amp;who={$who}" : '') . "' method='post' data-play><input type='hidden' name='verf' value='{$token}' /><button name='undo' value='{$r['id']}'>Take it back</button></form>" : '') . '</li>';
    }
    $pages = staff_pages('staff_logs.php?' . http_build_query(array_filter(['action' => 'stafflogs', 'who' => $who, 'q' => $q])), $total, MCC_LOG_PAGE, $st);
    echo staff_page_head('What staff did', 'Nothing here can be edited or removed. What can safely be taken back has a button.') . $said . "<form class='shelf-find' action='staff_logs.php' method='get'><input type='hidden' name='action' value='stafflogs' /><input type='search' name='q' value='" . e($q) . "' placeholder='A name or a word' aria-label='A name or a word' />" . staff_select('Who', 'who', $names, $who) . '<button>Show</button></form>'
        . ($rows === '' ? "<p class='quiet'>Nothing has been recorded yet.</p>" : "{$pages}<ol class='typed'>{$rows}</ol>{$pages}");
}

function view_cron_fail_logs(): void
{
    global $db;
    $said = '';
    if (staff_sent('staff_cronfail', $said)) {
        $id = in_int('id', 0, $_POST);
        if ($db->exec('UPDATE `logs_cron_fails` SET `handled` = 1 WHERE `id` = ? AND `handled` = 0', [$id]) === 1) {
            staff_log("Flagged failed cron ID {$id} as handled");
            $said = staff_done('Marked as handled.');
        } else {
            $said = staff_error('That one is already handled.');
        }
    }
    $token = request_csrf_code('staff_cronfail');
    log_page('cron-fails', 'Failed timed jobs', 'SELECT COUNT(*) FROM `logs_cron_fails`', 'SELECT `id`, `cron`, `method`, `message`, `time_logged`, `handled` FROM `logs_cron_fails` ORDER BY `handled`, `id` DESC',
        ['When', 'Job', 'Step', 'What went wrong', ''], fn (array $r): array => [log_time((int)strtotime((string)$r['time_logged'])), e($r['cron']), e($r['method']), staff_text($r['message'], true),
            $r['handled'] ? 'Handled' : staff_button('staff_logs.php?action=cron-fails', 'staff_cronfail', 'Mark as handled', ['id' => $r['id']], 'ghost', $token)], '', $said);
}
$h->endpage();
