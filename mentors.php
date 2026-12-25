<?php
declare(strict_types=1);
/**
 * LMCodes: mentors. A newcomer finds one here; somebody who has been around offers to be one, and sees how
 * the people they took on are doing.
 */
global $db, $h, $ir, $userid;
require_once('globals.php');
$new = kin_is_new($ir);
$staff = is_staff() && check_access('manage_punishments');
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['take', 'any', 'end', 'offer', 'stop', 'ignore', 'bar'], '', $_POST);
    $who = in_int('who', 0, $_POST);
    if ($do === '' || !link_token_ok()) {
        $said = play_expired();
    } elseif ($do === 'take' || $do === 'any') {
        $who = $do === 'any' ? (int)(mentors_for($userid, 1)[0]['userid'] ?? 0) : $who;
        $why = $who > 0 ? mentor_take($ir, $who) : 'Nobody has a free place just now.';
        $said = $why === null ? play_outcome('win', 'You have a mentor', "They have been told. <a href='mailbox.php?with={$who}'>Write to them</a> when you want to ask something. You do not have to.") : play_outcome('info', 'Not this time', $why);
    } elseif ($do === 'end') {
        $said = mentor_end(in_int('id', 0, $_POST), $userid, (string)$ir['username']) ? play_outcome('info', 'That is over', 'They have been told that it ended, and nothing more.') : play_outcome('info', 'Nothing changed', 'That had already ended.');
    } elseif ($do === 'offer') {
        $why = mentor_offer($ir, text_clean(in_str('words', 2000, '', $_POST)), in_int('places', 0, $_POST), true);
        $said = $why === null ? play_outcome('win', 'Your name is on the list', 'You will hear when somebody picks you.') : play_outcome('info', 'Not listed', $why);
    } elseif ($do === 'stop') {
        $db->exec('UPDATE `v4_mentors` SET `open` = 0 WHERE `userid` = ?', [$userid]);
        $said = play_outcome('info', 'Off the list', 'Nobody new will be sent to you. The ones you have can stay.');
    } elseif ($do === 'ignore') {
        $why = contact_add('enemies', $userid, $who, 'Ignored from the mentors page');
        $live = (int)$db->value('SELECT `id` FROM `v4_mentoring` WHERE `live` IS NOT NULL AND ((`mentor` = ? AND `newcomer` = ?) OR (`mentor` = ? AND `newcomer` = ?))', [$userid, $who, $who, $userid], 0);
        if ($live > 0) {
            mentor_end($live, $userid, (string)$ir['username']);
        }
        $said = play_outcome('info', $why === null || str_contains($why, 'already') ? 'Ignored' : 'Nothing changed', $why === null || str_contains($why, 'already') ? 'They cannot write to you, and you will not see them in the chat' . ($live > 0 ? '. The mentoring is over.' : '.') : e($why));
    } elseif ($staff) {
        $bar = in_int('on', 1, $_POST) === 1 ? 1 : 0;
        $db->run('INSERT INTO `v4_mentors` (`userid`, `words`, `places`, `open`, `barred`, `since`) SELECT `userid`, \'\', 1, 0, ?, ? FROM `users` WHERE `userid` = ? ON DUPLICATE KEY UPDATE `barred` = VALUES(`barred`)', [$bar, time(), $who]);
        if ($bar === 1) {
            $db->exec('UPDATE `v4_mentoring` SET `live` = NULL, `ended` = ? WHERE `mentor` = ? AND `live` IS NOT NULL', [time(), $who]);
        }
        stafflog_add(($bar ? 'Barred' : 'Allowed') . " player {$who} " . ($bar ? 'from mentoring' : 'to mentor again'));
        $said = play_outcome('info', $bar ? 'Barred from mentoring' : 'May mentor again', $bar ? 'Everybody they had is free to pick somebody else.' : '');
    } else {
        $said = play_outcome('info', 'That is for staff', '');
    }
}
$offer = $db->row('SELECT * FROM `v4_mentors` WHERE `userid` = ?', [$userid]);
if ($offer !== null) {
    mentor_settle($userid);
}
$mentor = mentor_of($userid);
$mine = $offer === null ? [] : mentor_newcomers($userid);
$left = fn (int $until): string => kin_span(max(86400, $until - time()));
$end = fn (int $id, string $words): string => talk_form('mentors.php', "<button class='ghost'>{$words}</button>", ['do' => 'end', 'id' => $id]);

echo "<h3>Mentors</h3>{$said}<p class='lede'>For the first " . MCC_KIN_NEW_DAYS . ' days you can have somebody who knows the place. When a newcomer gets somewhere, both are paid.</p>';

if ($mentor !== null) {
    $steps = array_column($db->all('SELECT `step`, `at` FROM `v4_mentor_steps` WHERE `newcomer` = ?', [$userid]), 'at', 'step');
    echo "<section class='pair'><div class='pair-who'>" . art_face_img((int)$mentor['mentor'], 120) . "<div><h4><a href='viewuser.php?u={$mentor['mentor']}'>" . e((string)$mentor['username']) . '</a></h4><p>Level ' . number_format((int)$mentor['level']) . '. ' . people_status($mentor) . '</p>'
        . ((string)$mentor['words'] !== '' ? '<blockquote>' . text_show($mentor['words']) . '</blockquote>' : '') . kin_links((int)$mentor['mentor']) . '</div></div><div><h5>What pays, and what it pays you</h5>' . mentor_steps_html($steps, 'new')
        . "<p class='quiet'>Another " . $left((int)$mentor['until']) . '. Ending it sooner costs neither of you anything.</p>' . $end((int)$mentor['id'], 'End it') . '</div></section>';
} elseif ($new) {
    $list = mentors_for($userid, 12);
    echo "<section><h4>Who has a place free</h4>";
    if ($list) {
        echo "<p>Nobody has to talk to anybody. If it does not suit you, end it and pick another.</p>" . (count($list) > 1 ? talk_form('mentors.php', '<button>Pick one for me</button>', ['do' => 'any'], 'any') : '') . "<ul class='people'>";
        foreach ($list as $m) {
            $helped = (int)$m['helped'];
            echo people_row($m, ($m['words'] !== '' ? '<q>' . text_show($m['words']) . '</q><br />' : '') . people_status($m) . ' Level ' . number_format((int)$m['level']) . ($helped > 0 ? ', has helped ' . number_format($helped) : ''),
                talk_form('mentors.php', '<button class="ghost">Pick them</button>', ['do' => 'take', 'who' => $m['userid']]));
        }
        echo '</ul>';
    } else {
        // nobody has offered: these are at least people, have been here for a while themselves, and may well answer
        $some = array_filter(players_to_greet($userid, MCC_FACES_LATELY), fn (array $r): bool => !kin_is_new($r));
        usort($some, fn (array $a, array $b): int => [(int)$b['level'], (int)$b['laston']] <=> [(int)$a['level'], (int)$a['laston']]);
        $some = array_slice($some, 0, 3);
        echo $some ? '<p>Nobody has put their name down just now, and places open up most days. These players were here lately, and a question costs nothing.</p><ul class="people">' : talk_empty('users', 'Nobody just now', 'Places open up most days. Until then, <a href="chat.php?room=all">ask in the chat</a> or <a href="helptutorial.php">read the guide</a>.');
        people_prime(array_column($some, 'userid'));
        foreach ($some as $m) {
            echo people_row($m, people_status($m) . ' Level ' . number_format((int)$m['level']), "<a class='btn ghost' href='mailbox.php?with={$m['userid']}'>Say hello</a>");
        }
        echo $some ? '</ul>' : '';
    }
    echo '<h4>What it pays</h4>' . mentor_steps_html(array_column($db->all('SELECT `step`, `at` FROM `v4_mentor_steps` WHERE `newcomer` = ?', [$userid]), 'at', 'step'), 'new') . '</section>';
}

if ($mine) {
    echo '<section><h4>' . (count($mine) === 1 ? 'Your newcomer' : 'Your newcomers') . "</h4><ul class='kids'>";
    foreach ($mine as $id => $n) {
        echo "<li><div class='pair-who'>" . art_face_img($id, 64) . "<div><h5><a href='viewuser.php?u={$id}'>" . e((string)$n['username']) . '</a></h5><p>Level ' . number_format((int)$n['level']) . '. ' . people_status($n) . ((int)$n['gang'] === 0 ? ' No gang yet.' : '') . '</p>' . kin_links($id) . '</div></div>'
            . mentor_steps_html($n['steps'], 'mentor') . "<div class='kid-end'><small>" . $left((int)$n['until']) . ' left</small>' . $end((int)$n['id'], 'End it') . '</div></li>';
    }
    echo '</ul></section>';
}

if (!$new) {
    $open = $offer !== null && (int)$offer['open'] === 1;
    $why = $offer !== null && (int)$offer['barred'] === 1 ? 'Staff have asked you to stop mentoring. If you think that is a mistake, <a href="tickets.php">open a support ticket</a>.' : mentor_bar($ir);
    echo "<section class='offer'><div><h4>" . ($open ? 'You are on the list' : 'Take somebody on') . '</h4>';
    if ($why !== null) {
        echo "<p>{$why}</p>";
    } else {
        $opts = '';
        for ($i = 1; $i <= MCC_MENTOR_PLACES; $i++) {
            $opts .= "<option value='{$i}'" . ($i === (int)($offer['places'] ?? 1) ? ' selected' : '') . ">{$i} at a time</option>";
        }
        echo talk_form('mentors.php', "<label for='m-words'>What should they know about you?</label><textarea id='m-words' name='words' rows='3' maxlength='" . MCC_MENTOR_WORDS . "' placeholder='On most evenings. Ask me about crafting.'>" . text_show($offer['words'] ?? '') . "</textarea>
            <label for='m-places'>How many?</label><select id='m-places' name='places'>{$opts}</select><button>" . ($open ? 'Save' : 'Put me on the list') . '</button>', ['do' => 'offer'], 'offer-form')
            . ($open ? talk_form('mentors.php', "<button class='ghost'>Take me off</button>", ['do' => 'stop']) : '');
    }
    echo "</div><div><h5>What it asks of you</h5><p>Answer questions when you feel like it. Nothing is counted against you.</p><h5>What it pays you</h5>" . mentor_steps_html([], 'mentor')
        . '<p class="quiet">Up to ' . MCC_MENTOR_MONTH . ' of these in any 30 days. You are only suggested while you have been in town in the last three days. Two accounts of one person cannot be paired.</p></div></section>';
}
if ($staff && !isset($_GET['staff'])) {
    echo "<p><a href='mentors.php?staff=1'>For staff: everybody who mentors</a></p>";
} elseif ($staff) {
    $all = $db->all('SELECT `m`.`userid`, `m`.`open`, `m`.`barred`, `u`.`username`, `u`.`level`, `u`.`laston`, `u`.`hospital`, `u`.`jail`, COUNT(`a`.`id`) AS `had`, COALESCE(SUM(`a`.`live` IS NOT NULL), 0) AS `has` FROM `v4_mentors` AS `m`
        INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` LEFT JOIN `v4_mentoring` AS `a` ON `a`.`mentor` = `m`.`userid` GROUP BY `m`.`userid` ORDER BY `m`.`barred`, `u`.`laston` DESC LIMIT 50');
    echo "<section><h4>For staff: everybody who mentors</h4>" . ($all ? "<ul class='people'>" : '<p>Nobody yet.</p>');
    foreach ($all as $m) {
        $barred = (int)$m['barred'] === 1;
        echo people_row($m, ($barred ? 'Barred' : ((int)$m['open'] ? 'On the list' : 'Off the list')) . ', has ' . (int)$m['has'] . ', has had ' . (int)$m['had'],
            talk_form('mentors.php?staff=1', "<button class='ghost'>" . ($barred ? 'Let them mentor' : 'Bar them') . '</button>', ['do' => 'bar', 'who' => $m['userid'], 'on' => $barred ? 0 : 1]));
    }
    echo ($all ? '</ul>' : '') . '</section>';
}
$h->endpage();
