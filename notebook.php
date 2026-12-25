<?php
declare(strict_types=1);
/**
 * LMCodes: a player's own notebook. The work, and who may read it (its writer, and nobody else), is in engine/mods/Notebook.php.
 * Its forms carry the login's lasting token: a page may be written on for longer than a single-use one lives.
 */
global $db, $userid, $h;
require_once('globals.php');
$said = '';
$about = in_int('about', 0, $_GET);
$at = in_str('page', 10, '', $_GET);
$at = $at === 'new' ? 0 : ($at !== '' ? in_int('page', 0, $_GET) : null);         // 0 is a clean page, null the lines about people
$typed = null;                                                                      // what was sent and not kept, to be put back in the form
$do = in_choice('do', ['note', 'leaf', 'tear'], '', $_GET);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $do !== '') {
    $ok = link_token_ok();
    if ($do === 'note') {
        $about = in_int('about', 0, $_POST);
        $typed = ['text' => in_str('text', 3000, '', $_POST), 'colour' => in_int('colour', 0, $_POST)];
        $why = $ok ? note_save($userid, $about, isset($_POST['out']) ? '' : $typed['text'], $typed['colour']) : 'The page had expired. Try again.';
        $gone = isset($_POST['out']) || trim($typed['text']) === '';
        $said = $why !== null ? play_outcome('info', 'Not written', e($why)) : play_outcome('info', $gone ? 'Rubbed out' : 'Written down', "Back to <a href='viewuser.php?u={$about}'>their profile</a>.");
        if ($why === null) {
            [$typed, $about] = [null, 0];
        }
    } elseif ($do === 'leaf') {
        $at = in_int('id', 0, $_POST);
        $typed = ['id' => $at, 'title' => in_str('title', 600, '', $_POST), 'text' => in_str('text', 60000, '', $_POST), 'rev' => in_int('rev', 0, $_POST), 'mark' => (string)preg_replace('/[^a-f0-9]/', '', in_str('mark', 16, '', $_POST))];
        $r = $ok ? leaf_save($userid, $at, str_pad($typed['mark'], 16, '0'), $typed['rev'], $typed['title'], $typed['text']) : 'The page had expired. What you typed is still below: save it again.';
        if (is_int($r)) {
            [$at, $typed] = [$r, null];
            $said = play_outcome('info', 'Kept', 'Saved at ' . date('g:i a') . '.');
        } else {
            $said = play_outcome('info', 'Not kept', e($r));
            $now = $at > 0 ? leaf_get($userid, $at) : null;
            if ($now !== null && (int)$now['rev'] !== $typed['rev']) {
                $typed['rev'] = (int)$now['rev'];                   // they have been told: saving again is a decision
                $said = play_outcome('info', 'Not kept yet', 'You have written on this page somewhere else since you opened it here. What you typed just now is below: save it again to put it in place of the other, or <a href="notebook.php?page=' . $at . '">read the other</a>.');
            } elseif ($at > 0 && $now === null) {
                $typed['id'] = $at = 0;                             // torn out meanwhile: what they typed becomes a new page
                $typed['mark'] = bin2hex(random_bytes(8));
                $said = play_outcome('info', 'Not kept yet', 'That page has been torn out. What you typed is below: save it to begin a new one.');
            }
        }
    } elseif ($ok && leaf_tear($userid, in_int('id', 0, $_POST))) {
        $said = play_outcome('info', 'Torn out', 'It burns with a small yellow flame.');
        $at = null;
    } else {
        $said = play_outcome('info', 'Not there', 'That page is not in your book.');
    }
}

$leaves = leaves_of($userid);
echo '<h3>Little black book</h3>' . people_tabs('notebook.php') . $said . "<div class='nb'><nav class='nb-tabs' aria-label='In the notebook'><a href='notebook.php'" . ($at === null ? " class='on' aria-current='page'" : '') . '>People</a>';
foreach ($leaves as $l) {
    echo "<a href='notebook.php?page={$l['id']}'" . ($at === (int)$l['id'] ? " class='on' aria-current='page'" : '') . '>' . text_show($l['title']) . '</a>';
}
echo (count($leaves) < MCC_LEAVES_MOST ? "<a class='new" . ($at === 0 ? " on' aria-current='page" : '') . "' href='notebook.php?page=new'>A clean page</a>" : '') . "</nav><section class='nb-leaf'>";

if ($at !== null) {
    $leaf = $typed ?? ($at === 0 ? ['id' => 0, 'title' => '', 'text' => '', 'rev' => 0, 'mark' => bin2hex(random_bytes(8))] : leaf_get($userid, $at));
    if ($leaf === null) {
        echo talk_empty('book', 'No such page', "It is not in your book. <a href='notebook.php'>Turn back</a>.");
    } else {
        $show = fn (string $s): string => text_show(text_clean($s, true));
        echo talk_form('notebook.php?do=leaf', "<label class='sr' for='nb-title'>Heading</label><input type='text' id='nb-title' name='title' value='" . $show($leaf['title']) . "' maxlength='" . MCC_LEAF_TITLE . "' placeholder='Heading' autocomplete='off' /><label class='sr' for='nb-text'>What is on the page</label><textarea id='nb-text' name='text' rows='16' maxlength='" . MCC_LEAF_MAX . "' placeholder='Prices, debts, who said what to whom.'>\n" . $show($leaf['text'])
            . "</textarea><p class='nb-go'><button type='submit'>Keep it</button><small>Room for " . number_format(MCC_LEAF_MAX) . ' characters' . (isset($leaf['at']) ? '. Last written ' . talk_ago((int)$leaf['at']) : '') . '.</small></p>', ['id' => (int)$leaf['id'], 'rev' => (int)$leaf['rev'], 'mark' => (string)$leaf['mark']], 'nb-write');
        if ((int)$leaf['id'] > 0) {
            echo "<details class='nb-tear'><summary>Tear it out</summary>" . talk_form('notebook.php?do=tear', '<p>There is no getting it back.</p><button type="submit">Tear out this page</button>', ['id' => (int)$leaf['id']]) . '</details>';
        }
    }
} else {
    if ($about > 0) {
        $who = $db->row('SELECT `userid`, `username`, `level` FROM `users` WHERE `userid` = ?', [$about]);
        if ($who === null || $about === $userid) {
            echo $typed === null ? "<p class='nb-none'>" . ($who === null ? 'There is nobody by that number.' : 'That is you.') . '</p>' : '';
        } else {
            $have = notes_about($userid, [$about])[$about] ?? null;
            $now = $typed ?? $have ?? ['text' => '', 'colour' => 0];
            $dots = '';
            foreach (MCC_NOTE_COLOURS as $c => $word) {
                $dots .= "<label class='n{$c}'><input type='radio' name='colour' value='{$c}'" . ($c === (int)$now['colour'] ? " checked='checked'" : '') . " /><span>{$word}</span></label>";
            }
            echo "<div class='nb-one'>" . art_face_img($about, 72) . "<div><h4><a href='viewuser.php?u={$about}'>" . e((string)$who['username']) . "</a></h4><small>Level {$who['level']}, #{$about}</small></div>"
                . talk_form('notebook.php?do=note', "<label for='nb-line'>A line about them</label><input type='text' id='nb-line' name='text' value='" . text_show(text_clean((string)$now['text'])) . "' maxlength='" . MCC_NOTE_MAX . "' autocomplete='off' autofocus='autofocus' /><fieldset><legend>In</legend>{$dots}</fieldset><p class='nb-go'><button type='submit'>Write it down</button>"
                    . ($have !== null ? "<button type='submit' name='out' value='1' class='nb-out'>Rub it out</button>" : '') . '</p>', ['about' => $about]) . '</div>';
        }
    }
    $colour = in_str('c', 1, '', $_GET);
    $colour = ctype_digit($colour) && isset(MCC_NOTE_COLOURS[(int)$colour]) ? (int)$colour : null;
    $by = array_map('intval', array_column($db->all('SELECT `colour`, COUNT(*) AS `n` FROM `v4_notes` WHERE `userid` = ? GROUP BY `colour`', [$userid]), 'n', 'colour'));
    $total = $colour === null ? array_sum($by) : $by[$colour] ?? 0;
    $pages = max(1, (int)ceil($total / MCC_NOTES_PAGE));
    $page = min($pages, max(1, in_int('p', 1, $_GET)));
    $rows = $total === 0 ? [] : $db->all('SELECT `n`.`about`, `n`.`text`, `n`.`colour`, `n`.`at`, `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`user_level` FROM `v4_notes` AS `n` INNER JOIN `users` AS `u` ON `u`.`userid` = `n`.`about` WHERE `n`.`userid` = ?' . ($colour === null ? '' : ' AND `n`.`colour` = ' . $colour)
        . ' ORDER BY ' . real_first_sql('u') . ', `n`.`at` DESC, `n`.`about` LIMIT ' . MCC_NOTES_PAGE . ' OFFSET ' . ($page - 1) * MCC_NOTES_PAGE, [$userid]);
    if (count($by) > 1) {
        echo "<ul class='nb-by'><li><a href='notebook.php'" . ($colour === null ? " class='on' aria-current='true'" : '') . '>All ' . array_sum($by) . '</a></li>';
        ksort($by);
        foreach ($by as $c => $n) {
            echo "<li class='n{$c}'><a href='notebook.php?c={$c}'" . ($colour === $c ? " class='on' aria-current='true'" : '') . '>' . (MCC_NOTE_COLOURS[$c] ?? 'Plain') . " {$n}</a></li>";
        }
        echo '</ul>';
    }
    if (!$rows) {
        echo $about > 0 ? '' : "<div class='nb-none'><h4>Nothing about anybody</h4><p>Open somebody's profile and choose <b>Write a note about them</b>. You will see it there every time you go back, and in every search that finds them.</p><p><a href='search.php'>Find somebody</a></p></div>";
    } else {
        people_prime(array_column($rows, 'userid'));
        echo real_list($rows, fn (array $r): string => "<li class='n{$r['colour']} " . (real_person($r) ? 'real' : 'npc') . "'>" . art_face_img((int)$r['userid'], 44) . "<div><a href='viewuser.php?u={$r['userid']}'>" . e((string)$r['username']) . "</a> <small>level {$r['level']}</small><p>" . text_show($r['text']) . '</p>' . ((int)$r['colour'] > 0 ? "<span class='sr'>In " . strtolower(MCC_NOTE_COLOURS[$r['colour']] ?? 'plain') . '.</span>' : '') . "</div><a class='nb-change' href='notebook.php?about={$r['userid']}'>Change<span class='sr'> the note about " . e((string)$r['username']) . '</span></a></li>', "<ul class='nb-lines'>") . talk_pager($page, $pages, fn (int $n): string => 'notebook.php?p=' . $n . ($colour === null ? '' : "&c={$colour}"));
    }
}
echo "</section></div><section class='nb-who'>" . ui_icon('lock', 22) . '<div><b>Who can read this</b><p>You. No other player can see it, and there is no page where staff can. It is kept in the game&#39;s database as you typed it, so the person who runs the server could read it there: do not write a password in it. If your account is deleted, it goes too.</p></div></section>';
$h->endpage();
