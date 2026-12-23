<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: tell the staff about a player.
 */
global $db, $userid, $h;
require_once('globals.php');
const REPORT_WAIT = 600;                  // seconds before the same player can be reported again by the same player
const REPORTS_HOUR = 10;                  // reports one player may send in an hour
$said = '';
$about = $_SERVER['REQUEST_METHOD'] === 'POST' ? in_str('player', 40, '', $_POST) : (in_int('ID', 0, $_GET) ?: '');
$text = text_clean(in_str('report', 20000), true);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $who = mailbox_who((string)$about);
    if (!link_token_ok()) {
        $said = play_expired();
    } elseif ($who === null) {
        $said = play_outcome('info', 'Not sent', 'There is no such player. Give their name, or the number on their profile.');
    } elseif ((int)$who['userid'] === $userid) {
        $said = play_outcome('info', 'Not sent', 'Turning yourself in? Nobody here has the paperwork for that.');
    } elseif ($text === '' || text_length($text) > MCC_REPORT_MAX) {
        $said = play_outcome('info', 'Not sent', $text === '' ? 'Say what they did.' : 'That is ' . text_length($text) . ' characters. ' . MCC_REPORT_MAX . ' is the most.');
    } else {
        $why = 'That did not go through.';
        $sent = $db->attempt(function () use ($db, $userid, $who, $text, &$why) {
            $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);          // one report at a time from one player
            $now = time();
            if ((int)$db->value("SELECT `at` FROM `v4_talk_reports` WHERE `kind` = 'player' AND `ref` = ? AND `userid` = ?", [$who['userid'], $userid], 0) > $now - REPORT_WAIT) {
                $why = 'You reported them a moment ago. Staff have it.';
                return false;
            }
            if ((int)$db->value("SELECT COUNT(*) FROM `v4_talk_reports` WHERE `kind` = 'player' AND `at` > ? AND `userid` = ?", [$now - 3600, $userid]) >= REPORTS_HOUR) {
                $why = 'That is a lot of reports in an hour. Give staff time to read them.';
                return false;
            }
            $db->exec("INSERT INTO `v4_talk_reports` (`kind`, `ref`, `userid`, `at`) VALUES ('player', ?, ?, ?) ON DUPLICATE KEY UPDATE `at` = VALUES(`at`)", [$who['userid'], $userid, $now]);
            $db->insert('preports', ['prREPORTER' => $userid, 'prREPORTED' => $who['userid'], 'prTEXT' => $text, 'prKIND' => 'player']);
            return true;
        });
        $said = $sent ? play_outcome('info', 'Report sent', 'Staff will read it, and you will hear whether something was done. ' . e((string)$who['username']) . ' is not told.') : play_outcome('info', 'Not sent', $why);
        if ($sent) {
            $about = $text = '';
        }
    }
}
echo "<h3>Report a player</h3>{$said}<div class='rp'>" . talk_form('preport.php', "<label for='rp-who'>Who</label><input type='text' id='rp-who' name='player' value='" . text_show((string)$about) . "' maxlength='40' placeholder='Name, or player number' required />
    <label for='rp-what'>What they did</label><textarea id='rp-what' name='report' rows='7' maxlength='" . MCC_REPORT_MAX . "' placeholder='When, where, and what you saw' required>" . text_show($text) . "</textarea><button type='submit'>Send report</button>")
    . "<aside><h4>Worth knowing</h4><p>Only staff see a report, and nobody tells the player. You hear whether something was done. It is kept for a year after that, in case of an appeal, and then deleted.</p><p>Want to be left alone? <a href='blacklist.php'>Block them</a>. It is free.</p><p>For something said in the chat or in the mail, press Report beside the message instead. That sends the words with it, and in the chat the lines around them.</p><p>Robbing you is not against the rules. <a href='bounties.php'>Put a price on them</a>.</p></aside></div>";
$h->endpage();
