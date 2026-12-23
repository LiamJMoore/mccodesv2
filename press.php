<?php
declare(strict_types=1);
/**
 * LMCodes: the pages of the paper that players write. This week's edition and the old ones, a form to send a piece
 * in, your own pieces, and the editors' desk.
 */
global $db, $h, $ir, $userid;
require_once('globals.php');
$editor = paper_editor($ir);
$chief = is_staff() && check_access('edit_newspaper');
$see = in_choice('see', ['write', 'mine', 'desk'], '', $_GET);
$draft = ['kind' => 'report', 'title' => '', 'body' => ''];
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['send', 'withdraw', 'yes', 'no', 'pull', 'tip', 'report', 'hire', 'fire'], '', $_POST);
    $id = in_int('id', 0, $_POST);
    if ($do === 'send') {
        $draft = ['kind' => in_str('kind', 10, '', $_POST), 'title' => text_clean(in_str('title', 800, '', $_POST)), 'body' => text_clean(in_str('body', 60000, '', $_POST), true)];
    }
    if ($do === '' || !link_token_ok()) {
        $said = play_expired();
    } elseif ($do === 'send') {
        $why = paper_send($ir, $draft['kind'], $draft['title'], $draft['body']);
        $said = $why === null ? play_outcome('win', 'On the editor&#39;s desk', 'You will hear what they decide. Nobody else sees it until then.') : play_outcome('info', 'Not sent', $why);
        if ($why === null) {
            $draft = ['kind' => 'report', 'title' => '', 'body' => ''];
            $see = 'mine';
        }
    } elseif ($do === 'withdraw') {
        $said = paper_withdraw($userid, $id) ? play_outcome('info', 'Taken back', 'It will not be printed.') : play_outcome('info', 'Nothing changed', 'It is too late to take that one back.');
    } elseif ($do === 'yes' || $do === 'no') {
        $why = paper_decide($ir, $id, $do === 'yes', in_str('seen', 32, '', $_POST), text_clean(in_str('why', 1200, '', $_POST)));
        $said = $why === null ? play_outcome('info', $do === 'yes' ? 'It will be printed' : 'Sent back', $do === 'yes' ? 'On Monday, or the first Monday with room.' : 'The writer can read your reason.') : play_outcome('info', 'Not done', $why);
    } elseif ($do === 'pull') {
        $said = paper_pull($ir, $id) ? play_outcome('info', 'Taken out', 'It is gone from the edition.') : play_outcome('info', 'Nothing changed', 'That is for editors, or it is gone already.');
    } elseif ($do === 'tip') {
        $amount = in_int('amount', 0, $_POST);
        $why = paper_tip($userid, $id, $amount);
        $said = $why === null ? play_outcome('win', 'Tipped', 'All of it goes to the writer.', ['money' => -$amount]) : play_outcome('info', 'No tip', $why);
    } elseif ($do === 'report') {
        $p = $db->row("SELECT `userid`, `title`, `body` FROM `v4_paper` WHERE `id` = ? AND `state` = 'printed'", [$id]);
        $said = $p !== null && (int)$p['userid'] !== $userid && talk_report('paper', $id, $userid, (int)$p['userid'], "Piece {$id} in the paper, \"{$p['title']}\": " . text_cut($p['body'], 400))
            ? play_outcome('info', 'Reported', 'Staff will read it. The writer is not told.') : play_outcome('info', 'Nothing sent', 'You have already reported that, or it is your own.');
    } elseif ($chief) {
        $who = in_int('who', 0, $_POST);
        $name = $db->value('SELECT `username` FROM `users` WHERE `userid` = ? AND `user_level` > 0', [$who]);
        if ($name === null) {
            $said = play_outcome('info', 'No such player', 'Use the number on their profile.');
        } elseif ($do === 'hire') {
            if ($db->exec('INSERT IGNORE INTO `v4_paper_editors` (`userid`, `chosen_by`, `since`) VALUES (?, ?, ?)', [$who, $userid, time()]) === 1) {
                event_add($who, "You are an editor of the paper now. <a href='press.php?see=desk'>Your desk</a>.");
                stafflog_add("Made player {$who} an editor of the paper");
            }
            $said = play_outcome('info', e((string)$name) . ' is an editor', 'They can read what is sent in, and decide.');
        } else {
            if ($db->exec('DELETE FROM `v4_paper_editors` WHERE `userid` = ?', [$who]) === 1) {
                stafflog_add("Player {$who} is no longer an editor of the paper");
            }
            $said = play_outcome('info', e((string)$name) . ' is no longer an editor', '');
        }
    } else {
        $said = play_outcome('info', 'That is for staff', '');
    }
}
$waiting = $editor ? (int)$db->value("SELECT COUNT(*) FROM `v4_paper` WHERE `state` = 'sent'") : 0;
$tabs = ['' => 'Read', 'write' => 'Write', 'mine' => 'Your pieces'] + ($editor ? ['desk' => 'Editors&#39; desk' . ($waiting > 0 ? " <span class='tag gold'>{$waiting}</span>" : '')] : []);
echo "<h3>The city writes</h3>{$said}<nav class='tabs' aria-label='The paper'>";
foreach ($tabs as $k => $name) {
    echo "<a href='press.php" . ($k === '' ? '' : "?see={$k}") . "'" . ($k === $see ? " class='on' aria-current='page'" : '') . ">{$name}</a>";
}
echo '</nav>';
$prose = fn (string $body): string => '<p>' . implode('</p><p>', array_map(fn ($p) => nl2br(text_show($p)), explode("\n\n", $body))) . '</p>';

if ($see === 'write') {
    $why = paper_bar($ir);
    if ($why !== null) {
        echo talk_empty('news', 'Not now', $why);
    } else {
        $kinds = '';
        foreach (MCC_PAPER_KINDS as $k => $name) {
            $kinds .= "<option value='{$k}'" . ($k === $draft['kind'] ? ' selected' : '') . ">{$name}</option>";
        }
        echo "<div class='desk'>" . talk_form('press.php?see=write', "<label for='p-kind'>What is it?</label><select id='p-kind' name='kind'>{$kinds}</select>
            <label for='p-title'>Headline</label><input type='text' id='p-title' name='title' maxlength='" . MCC_PAPER_TITLE . "' value='" . text_show($draft['title']) . "' required />
            <label for='p-body'>The piece</label><textarea id='p-body' name='body' rows='16' minlength='" . MCC_PAPER_LEAST . "' maxlength='" . MCC_PAPER_MOST . "' required>" . text_show($draft['body']) . '</textarea><button>Send it in</button>', ['do' => 'send'], 'piece')
            . '<aside><h5>How it works</h5><p>Between ' . MCC_PAPER_LEAST . ' and ' . number_format(MCC_PAPER_MOST) . ' characters of plain text. Leave an empty line between paragraphs.</p><p>An editor reads it first. What they approve goes to print on a Monday, with your name on it. You get '
            . money_formatter(MCC_PAPER_FEE) . ', and whatever readers tip.</p><p>Write about the city, its people as players, or something you made up. Nothing about who anybody is outside the game.</p></aside></div>';
    }
} elseif ($see === 'mine') {
    $mine = $db->all('SELECT `p`.*, (SELECT COALESCE(SUM(`amount`), 0) FROM `v4_paper_tips` WHERE `piece` = `p`.`id`) AS `tips` FROM `v4_paper` AS `p` WHERE `p`.`userid` = ? ORDER BY `p`.`id` DESC LIMIT 30', [$userid]);
    if (!$mine) {
        echo talk_empty('news', 'You have not written anything', '<a href="press.php?see=write">Send a piece in</a>. The city has opinions; somebody should have yours.');
    }
    echo $mine ? "<ul class='mine'>" : '';
    foreach ($mine as $p) {
        $state = ['sent' => 'Waiting for an editor', 'approved' => 'Approved. It prints on a Monday', 'returned' => 'Sent back', 'withdrawn' => 'You took it back', 'printed' => 'Printed ' . ((int)$p['decided'] > 0 ? date('j M Y', (int)$p['decided']) : ''), 'pulled' => 'Taken out by an editor'][$p['state']];
        echo '<li><div><h5>' . text_show($p['title']) . "</h5><p>{$state}. " . ((int)$p['tips'] > 0 ? money_formatter((int)$p['tips']) . ' in tips.' : '') . '</p>' . ($p['state'] === 'returned' ? '<p class="why">The editor wrote: ' . text_show($p['why']) . '</p>' : '')
            . "<details id='mine-{$p['id']}'><summary>Read it</summary><div class='prose'>" . $prose($p['body']) . '</div></details></div>' . (in_array($p['state'], ['sent', 'approved'], true) ? talk_form('press.php?see=mine', "<button class='ghost'>Take it back</button>", ['do' => 'withdraw', 'id' => $p['id']]) : '') . '</li>';
    }
    echo $mine ? '</ul>' : '';
} elseif ($see === 'desk') {
    if (!$editor) {
        echo talk_empty('lock', 'The desk is for editors', 'Staff choose them. If you would like to be one, <a href="tickets.php">ask</a>.');
    } else {
        $queue = $db->all("SELECT `p`.*, `u`.`username` FROM `v4_paper` AS `p` LEFT JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`state` = 'sent' ORDER BY `p`.`id` LIMIT 10");
        $next = $db->all("SELECT `p`.`id`, `p`.`title`, `p`.`userid`, `u`.`username` FROM `v4_paper` AS `p` LEFT JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`state` = 'approved' ORDER BY `p`.`id` LIMIT 30");
        if (!$queue) {
            echo talk_empty('check', 'Nothing to read', 'The desk is clear.');
        }
        foreach ($queue as $p) {
            $own = (int)$p['userid'] === $userid;
            echo "<article class='galley'><header><h4>" . text_show($p['title']) . '</h4><p>' . MCC_PAPER_KINDS[$p['kind']] . " by <a href='viewuser.php?u={$p['userid']}'>" . e((string)$p['username']) . '</a>, sent ' . talk_ago((int)$p['sent']) . "</p></header><div class='prose'>" . $prose($p['body']) . '</div>'
                . ($own ? "<p class='quiet'>You wrote this one. Another editor has to read it.</p>" : "<div class='verdict'>" . talk_form('press.php?see=desk', '<button>Print it</button>', ['do' => 'yes', 'id' => $p['id'], 'seen' => paper_seal($p)])
                . talk_form('press.php?see=desk', "<label for='why-{$p['id']}'>Or send it back, and say why</label><input type='text' id='why-{$p['id']}' name='why' maxlength='" . MCC_PAPER_WHY . "' required /><button class='ghost'>Send it back</button>", ['do' => 'no', 'id' => $p['id'], 'seen' => paper_seal($p)], 'back-form') . '</div>') . '</article>';
        }
        echo "<section class='next-up'><h4>Next edition</h4>" . ($next ? '<ol>' : "<p class='quiet'>Nothing approved yet. The week in figures is printed whatever happens.</p>");
        foreach ($next as $p) {
            echo '<li>' . text_show($p['title']) . ' <small>by ' . e((string)$p['username']) . '</small></li>';
        }
        echo ($next ? '</ol><p class="quiet">Up to ' . MCC_PAPER_PIECES . ' in one edition, one from each writer, first approved first.</p>' : '') . '</section>';
    }
    if ($chief) {
        echo "<section class='staff-box'><h4>For staff: who edits</h4><ul class='people'>";
        foreach ($db->all('SELECT `e`.`since`, `u`.`userid`, `u`.`username`, `u`.`level` FROM `v4_paper_editors` AS `e` INNER JOIN `users` AS `u` ON `u`.`userid` = `e`.`userid` ORDER BY `u`.`username`') as $p) {
            echo people_row($p, 'Since ' . date('j M Y', (int)$p['since']), talk_form('press.php?see=desk', "<button class='ghost'>Remove</button>", ['do' => 'fire', 'who' => $p['userid']]));
        }
        echo '</ul>' . talk_form('press.php?see=desk', "<label for='hire'>Player number</label><input type='text' id='hire' name='who' inputmode='numeric' maxlength='10' required /><button class='ghost'>Make them an editor</button>", ['do' => 'hire'], 'back-form') . '</section>';
    }
} else {
    $editions = paper_editions();
    $week = in_str('week', 8, turf_week(), $_GET);
    $start = paper_week_start($week);
    if ($start === 0 || $start > time() || !in_array($week, array_column($editions, 'week'), true) && paper_edition($week) === []) {
        $week = turf_week();
        $start = paper_week_start($week);
    }
    $pieces = paper_edition($week, $userid);
    echo "<article class='sheet'><header><p><span>Monday, " . date('j F Y', $start) . '</span><span>Folded into ' . text_show(courier_name()) . ', and written by whoever turned up</span></p></header>';
    foreach ($pieces as $i => $p) {
        $own = (int)$p['userid'] === $userid;
        $tips = '';
        foreach (MCC_PAPER_TIPS as $n) {
            $tips .= "<button class='ghost' name='amount' value='{$n}'>" . money_formatter($n) . '</button>';
        }
        echo "<section class='item" . ($i === 0 ? ' lead' : '') . "' id='p{$p['id']}'><p class='kind'>" . MCC_PAPER_KINDS[$p['kind']] . '</p><h4>' . text_show($p['title']) . '</h4><p class="by">By ' . ($p['username'] !== null ? "<a href='viewuser.php?u={$p['userid']}'>" . e($p['username']) . '</a>' : 'somebody who has left town') . "</p><div class='prose'>" . $prose($p['body'])
            . "</div><footer>" . ((int)$p['tippers'] > 0 ? '<p>' . money_formatter((int)$p['tips']) . ' from ' . number_format((int)$p['tippers']) . ((int)$p['tippers'] === 1 ? ' reader' : ' readers') . '</p>' : '')
            . ($own ? '' : ((int)$p['tipped'] === 1 ? '<p>You tipped them.</p>' : talk_form("press.php?week={$week}", "<span>Tip the writer</span>{$tips}", ['do' => 'tip', 'id' => $p['id']], 'tips')) . talk_form("press.php?week={$week}", "<button class='linkish'>Report it</button>", ['do' => 'report', 'id' => $p['id']]))
            . ($editor ? talk_form("press.php?week={$week}", "<button class='linkish'>Take it out</button>", ['do' => 'pull', 'id' => $p['id']]) : '') . '</footer></section>';
    }
    echo "<section class='item figures'><p class='kind'>From the desk</p><h4>The week in figures</h4><ul><li>" . implode('</li><li>', paper_column($week)) . '</li></ul></section>'
        . ($pieces ? '' : "<section class='item gap'><h4>This space is empty</h4><p>Nobody has written for this edition. <a href='press.php?see=write'>Write for the next one</a>. The paper pays " . money_formatter(MCC_PAPER_FEE) . ' a piece.</p></section>') . '</article>';
    echo "<nav class='olds' aria-label='Editions'><h4>Editions</h4><ul>";
    foreach ($editions as $x) {
        $n = (int)$x['pieces'];
        echo "<li><a href='press.php?week={$x['week']}'" . ($x['week'] === $week ? " aria-current='page'" : '') . '>' . date('j M Y', paper_week_start($x['week'])) . '</a> <small>' . ($n === 0 ? 'figures only' : ($n === 1 ? '1 piece' : "{$n} pieces")) . '</small></li>';
    }
    echo "</ul><p><a href='newspaper.php'>The front page</a></p></nav>";
}
$h->endpage();
