<?php
declare(strict_types=1);

/** Handing cash, gold or bank money to another player. The four send pages are this one page. */

/** wallet => [page, its form field, words for what is sent, log table, the setting that can turn it off] */
const MCC_SENDS = [
    'money' => ['sendcash.php', 'money', 'cash', 'cashxferlogs', null],
    'crystals' => ['sendcrys.php', 'crystals', 'crystals', 'crystalxferlogs', 'sendcrys_on'],
    'bankmoney' => ['sendbank.php', 'xfer', 'bank money', 'bankxferlogs', 'sendbank_on'],
    'cybermoney' => ['sendcyber.php', 'xfer', 'cyber bank money', 'bankxferlogs', 'sendbank_on'],
];

function send_page(string $wallet): void
{
    global $db, $userid, $set;
    [$page, $field, $words, $log, $switch] = MCC_SENDS[$wallet];
    if ($switch !== null && empty($set[$switch])) {
        page_stop('Closed', 'Sorry, the game owner has disabled this feature.', 'lock');
    }
    $id = in_int('ID', 0, $_GET);
    $to = $id > 0 ? $db->row("SELECT `userid`, `username`, `level`, `lastip`, `{$wallet}` AS balance FROM `users` WHERE `userid` = ?", [$id]) : null;
    if ($to === null) {
        page_stop('Nobody there', "That user doesn't exist.", 'user', 'userlist.php', 'Find a player');
    }
    if ($id === $userid) {
        page_stop('That is you', "You move {$words} from one hand to the other. Nothing changes.", 'user');
    }
    $mine = (int)$db->value("SELECT `{$wallet}` FROM `users` WHERE `userid` = ?", [$userid]);
    if ($mine < 0 || $to['balance'] < 0) {
        page_stop('No account', ($mine < 0 ? 'You do' : e($to['username']) . ' does') . ' not have ' . ($wallet === 'cybermoney' ? 'a cyber bank account' : 'a bank account') . '.', 'bank', $wallet === 'cybermoney' ? 'cyberbank.php' : 'bank.php', 'The bank');
    }
    $said = '';
    $name = e($to['username']);
    $say = fn (int $n): string => $wallet === 'crystals' ? number_format($n) . ' gold' : money_formatter($n);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $amount = in_int($field, 0, $_POST);
        if (!verify_csrf_code("send_{$wallet}_{$id}", in_str('verf', 64, '', $_POST))) {
            $said = play_expired();
        } elseif ($amount < 1) {
            $said = play_outcome('info', 'How much?', 'Say how much you want to send.');
        } elseif (!send_wallet($userid, $to, $wallet, $amount, $say($amount), $why)) {
            $said = $why !== null ? play_outcome('info', 'Not sent', $why) : play_outcome('info', 'Not enough', "Not enough {$words} to send. You have " . $say($mine) . '.');
        } else {
            $said = play_outcome('win', 'You sent ' . $say($amount), "{$name} has it already.", $wallet === 'money' || $wallet === 'crystals' ? [$wallet => -$amount] : []);
            $mine -= $amount;
        }
    }
    $who = "<a href='viewuser.php?u={$id}'>{$name}</a>";
    echo "<h3>Send {$words}</h3>{$said}<div class='hand'>" . art_face_img($id, 96) . "<div><p>To <b>{$who}</b>, level " . number_format($to['level']) . '. You have ' . $say($mine) . '.</p>'
        . play_form("{$page}?ID={$id}", "send_{$wallet}_{$id}", "<label>How much<input type='number' name='{$field}' id='much' min='1' max='" . max(1, $mine) . "' inputmode='numeric' required /></label><button>Send</button>")
        . "<p class='quiet'>There is no way to call it back. Is it for something of theirs? <a href='deal.php?with={$id}'>Make a deal</a>, and both change hands at once.</p></div></div>";
    $bank = $log === 'bankxferlogs';
    $last = $db->all("SELECT x.`cxTO`, x.`cxTIME`, x.`cxAMOUNT`, u.`username` FROM `{$log}` AS x INNER JOIN `users` AS u ON x.`cxTO` = u.`userid` WHERE x.`cxFROM` = ?" . ($bank ? ' AND x.`cxBANK` = ?' : '') . ' ORDER BY x.`cxID` DESC LIMIT 5',
        $bank ? [$userid, $wallet === 'cybermoney' ? 'cyber' : 'bank'] : [$userid]);
    if ($last) {
        echo "<h4>What you sent before</h4><table class='table'><thead><tr><th>To</th><th>How much</th><th>When</th></tr></thead><tbody>";
        foreach ($last as $r) {
            echo "<tr><td><a href='viewuser.php?u={$r['cxTO']}'>" . e($r['username']) . '</a></td><td>' . $say((int)$r['cxAMOUNT']) . '</td><td>' . date('j M, H:i', (int)$r['cxTIME']) . '</td></tr>';
        }
        echo '</tbody></table>';
    }
}

/** The transfer itself, with its event and its log line: all of it or none of it. */
function send_wallet(int $from, array $to, string $wallet, int $amount, string $what, ?string &$why = null): bool
{
    global $db, $ir;
    return $db->attempt(function () use ($from, $to, $wallet, $amount, $what, $ir, &$why): bool {
        $id = (int)$to['userid'];
        players_lock($from, $id);
        if (($why = talk_blocks($from, $id)) !== null) {
            return false;
        }
        if (!wallet_send($from, $id, $wallet, $amount)) {
            return false;
        }
        $where = ['bankmoney' => ' into your bank account', 'cybermoney' => ' into your cyber bank account'][$wallet] ?? '';
        event_add($id, "You received {$what}{$where} from <a href='viewuser.php?u={$from}'>" . e($ir['username']) . '</a>.');
        $line = [$from, $id, $amount, time(), $ir['lastip'], $to['lastip']];
        if ($where !== '') {
            $line[] = $wallet === 'cybermoney' ? 'cyber' : 'bank';
        }
        trade_log(MCC_SENDS[$wallet][3], $line);
        return true;
    });
}
