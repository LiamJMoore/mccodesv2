<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: the polling booth.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!link_token_ok()) {
        $said = play_expired();
    } else {
        $why = poll_vote($userid, in_int('poll', 0, $_POST), in_int('choice', 0, $_POST), $ir['voted']);
        $said = $why === null ? play_outcome('win', 'Vote cast', 'One player, one vote. Even here.') : play_outcome('info', 'Not counted', $why);
    }
}
$polls = $db->all("SELECT * FROM `polls` WHERE `active` = '1' ORDER BY `id` DESC");
$mine = poll_ballots($userid, $ir['voted']);
echo "<h3>Polling booth</h3>{$said}<nav class='tabs'><a class='on' aria-current='page' href='polling.php'>Open</a><a href='polls_view.php'>Finished</a></nav>";
if (!$polls) {
    echo talk_empty('poll', 'Nothing to vote on', "The staff open a poll when they want to know what you think. <a href='polls_view.php'>See how the old ones went</a>.");
}
foreach ($polls as $p) {
    $id = (int)$p['id'];
    echo "<section class='poll'><h4>" . text_show(text_from_html($p['question'])) . '</h4>';
    if (isset($mine[$id])) {
        $choices = poll_choices($p);
        echo (int)$p['hidden'] ? '<p>You voted for <b>' . ($choices[$mine[$id]]['text'] ?? 'something') . '</b>. The count stays sealed until the poll closes.</p>' : poll_result($p, $mine[$id], false);
    } else {
        $rows = '';
        foreach (poll_choices($p) as $i => $c) {
            $rows .= "<label><input type='radio' name='choice' value='{$i}' required /><span>{$c['text']}</span></label>";
        }
        echo talk_form('polling.php', "<fieldset><legend class='poll-legend'>Your answer</legend>{$rows}</fieldset><button type='submit'>Vote</button>", ['poll' => $id], 'poll-form') . ((int)$p['hidden'] ? "<p class='quiet'>The count is sealed until the poll closes.</p>" : '');
    }
    echo "<p class='quiet'>" . number_format((int)$p['votes']) . ((int)$p['votes'] === 1 ? ' vote' : ' votes') . ' so far</p></section>';
}
$h->endpage();
