<?php
declare(strict_types=1);

/**
 * LMCodes: being in the paper. Courier.php writes the editions; this is what one means to the people who are in it.
 *
 * The cuttings. When an edition has been made, everybody whose name is on its front page is told, once, in the same step that keeps
 * it: cuttings_file(). The page they open next shows them the piece (Moments.php), and it is in newspaper.php?see=cuttings from then
 * on. One of them may be pinned to a profile. A cutting is only a day and a place on that day's front page. The words are always read
 * from the edition, so what staff strike out of it is gone from the cutting as well.
 *
 * The call. When the Wire carries something big that a player did, press_ring() has Nell Osgood of the night desk ring them, once
 * a day at most. phone.php shows her question and three answers. All of them are in engine/courier/quotes.php: nothing is typed. The
 * one that is chosen is printed with the story in the next edition, or in a short list of its own if the story did not get a place.
 *
 * Residents, people in federal jail, and whoever has asked to be left out of the paper get neither.
 */
const MCC_PRESS_BIG = 40;                  // what a story has to weigh before she rings, by the weights in CourierNews.php
const MCC_PRESS_VOICE = 6;                 // and what it weighs more for having a voice in it
const MCC_PRESS_LIST = 12;                 // answers printed without their story, in one edition
const MCC_PRESS_SAYS = ['proud' => 'Proud', 'sly' => 'Sly', 'none' => 'No comment'];
const MCC_CUTTINGS_PAGE = 8;
/** Which answers suit which kind of news. Anything else is asked as a winner is. */
const MCC_PRESS_SETS = [
    'heist' => 'robbery', 'first' => 'robbery', 'score' => 'robbery', 'rail' => 'robbery', 'smug' => 'robbery', 'racket' => 'gang',
    'heistbad' => 'blunder', 'scorebad' => 'blunder', 'sprungbad' => 'blunder', 'botch' => 'blunder', 'ousted' => 'blunder',
    'war' => 'gang', 'warwon' => 'gang', 'treaty' => 'gang', 'broken' => 'gang', 'gang' => 'gang',
    'don' => 'office', 'standing' => 'office',
    'opened' => 'money', 'island' => 'money', 'bought' => 'money', 'works' => 'money', 'ribbon' => 'money', 'tender' => 'money',
    'jailbreak' => 'escape', 'sprung' => 'escape', 'chase' => 'escape', 'hot' => 'escape',
];

/* ---- the cuttings ---- */

/** Whose names are on the front page of an edition, residents left out: player => the first story they are in, 0 for the lead. */
function cuttings_named(array $data): array
{
    $out = [];
    foreach ([$data['lead'], ...$data['seconds']] as $slot => $s) {
        foreach (courier_names_in([$s['h'], ...$s['p']]) as $id) {
            if (($data['people'][$id][0] ?? '') !== '' && !$data['people'][$id][1]) {
                $out[$id] ??= $slot;
            }
        }
    }
    ksort($out);                                                 // everybody's rows are taken in one order
    return $out;
}

/** An edition has just been kept: file a cutting for each of them and tell them. In the same transaction, so it is done once or not at all. */
function cuttings_file(string $day, array $data): void
{
    global $db;
    foreach (cuttings_named($data) as $id => $slot) {
        if ($db->exec("INSERT IGNORE INTO `v4_courier_cuts` (`userid`, `day`, `slot`) SELECT `userid`, ?, ? FROM `users` WHERE `userid` = ? AND `fedjail` = 0", [$day, $slot, $id]) === 1) {
            event_add($id, ($slot === 0 ? 'You are the story of the day in <b>' : 'You are on the front page of <b>') . text_show(courier_name()) . "</b>. <a href='newspaper.php'>Read it</a>, or see <a href='newspaper.php?see=cuttings'>your cuttings</a>.");
        }
    }
}

/** The story a cutting is of, or null if the edition has gone or the name has been struck out of it. */
function cutting_story(array $data, int $slot, int $userid): ?array
{
    $s = $slot === 0 ? $data['lead'] : ($data['seconds'][$slot - 1] ?? null);
    return $s !== null && ($data['people'][$userid][0] ?? '') !== '' && in_array($userid, courier_names_in([$s['h'], ...$s['p']]), true) ? $s : null;
}

/** A piece of newspaper with the scissor marks still on it. $e is the edition's row, unpacked. $under: what goes below the piece. */
function cutting_html(array $e, int $slot, int $userid, string $under = '', bool $art = true): string
{
    $s = cutting_story($e['data'], $slot, $userid);
    if ($s === null) {
        return '';
    }
    $people = $e['data']['people'];
    $pic = $art ? (string)($e['art'][[0 => 'lead', 1 => 'second'][$slot] ?? ''] ?? '') : '';
    $body = implode(' ', array_map(fn (string $t): string => courier_html($t, $people), $s['p']));
    return "<article class='cut'><p class='cut-top'><b>" . text_show($e['name'] !== '' ? $e['name'] : courier_name()) . "</b><time datetime='{$e['day']}'>" . date('j F Y', (int)strtotime($e['day'])) . '</time></p>'
        . "<h4><a href='newspaper.php?day={$e['day']}'>" . courier_html($s['h'], $people, false) . '</a></h4>' . ($pic !== '' ? "<figure>{$pic}</figure>" : '') . "<p>{$body}</p>" . courier_ai_mark($s) . "{$under}</article>";
}

/** The card for being on the front page today, or ''. Every day in $fronts (20260131) is told by this, and only today's is shown. */
function cutting_moment(int $userid, array $fronts): string
{
    global $db;
    $today = date('Y-m-d');
    if ($db->exec('UPDATE `v4_courier_cuts` SET `told` = 1 WHERE `userid` = ? AND `told` = 0', [$userid]) < 1 || !in_array((int)str_replace('-', '', $today), $fronts, true) || ui_here() === 'newspaper.php') {
        return '';
    }
    $e = courier_open($today);
    $slot = (int)$db->value('SELECT `slot` FROM `v4_courier_cuts` WHERE `userid` = ? AND `day` = ?', [$userid, $today], 0);
    $cut = $e === null ? '' : cutting_html($e, $slot, $userid);
    return $cut === '' ? '' : "<section class='moment mo-front' data-outcome='stamp'>{$cut}<div class='mo-say'><p class='mo-over'>This morning&rsquo;s paper</p><h4>" . ($slot === 0 ? 'You are the story of the day' : 'You made the front page')
        . "</h4><p>Everybody in the city can read it. We have cut it out for you.</p><p class='mo-do'><a class='btn' href='newspaper.php'>Read the paper</a><a href='newspaper.php?see=cuttings'>Your cuttings</a></p></div></section>";
}

/** On the paper itself: a line for a reader who is on this front page. $data is the edition's, so it asks nobody. */
function cutting_strip(int $userid, array $data): string
{
    $slot = cuttings_named($data)[$userid] ?? null;
    return $slot === null ? '' : "<p class='np-you'>" . ($slot === 0 ? 'The lead story is about you.' : 'You are on this front page.') . " <a href='newspaper.php?see=cuttings'>It is with your cuttings</a>.</p>";
}

/** Pin one to the profile, or, with '', take down the one that is there. False if they have no cutting of that day. */
function cutting_pin(int $userid, string $day): bool
{
    global $db;
    return $db->attempt(function () use ($db, $userid, $day): bool {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $db->exec('UPDATE `v4_courier_cuts` SET `pinned` = 0 WHERE `userid` = ? AND `pinned` = 1', [$userid]);
        return $day === '' || $db->exec('UPDATE `v4_courier_cuts` SET `pinned` = 1 WHERE `userid` = ? AND `day` = ?', [$userid, $day]) === 1;
    });
}

/** The one on a profile, for anybody to read, or ''. Not while its owner has asked to be left out of the paper; and nobody else in it who has is named. */
function cutting_pinned(int $userid): string
{
    global $db;
    $r = $db->row('SELECT `c`.`slot`, `e`.* FROM `v4_courier_cuts` AS `c` INNER JOIN `v4_courier` AS `e` ON `e`.`day` = `c`.`day` WHERE `c`.`userid` = ? AND `c`.`pinned` = 1', [$userid]);
    if ($r === null) {
        return '';
    }
    $e = ['data' => courier_unpack($r['data']), 'art' => json_decode((string)$r['art'], true) ?: []] + $r;
    foreach (courier_hush() as $id => $_) {
        isset($e['data']['people'][$id]) ? $e['data']['people'][$id] = ['', false] : null;
    }
    $cut = cutting_html($e, (int)$r['slot'], $userid);
    return $cut === '' ? '' : "<link href='" . ui_file('css/moment.css') . "' rel='stylesheet' /><section class='cut-pinned'>{$cut}</section>";
}

/** The reader's own cuttings, newest first: newspaper.php?see=cuttings. Two queries. */
function cuttings_page(int $userid, int $page): string
{
    global $db;
    $n = (int)$db->value('SELECT COUNT(*) FROM `v4_courier_cuts` WHERE `userid` = ?', [$userid]);
    $out = "<link href='" . ui_file('css/moment.css') . "' rel='stylesheet' /><section class='np-cuts'><h4>Your cuttings</h4>";
    if ($n === 0) {
        return $out . '<p>There is nothing in the envelope yet. Every front page with your name on it is kept here, from the first one. Pull off something that people talk about, and see what is on the mat in the morning.</p>' . (isset(perks_of($userid)['unnamed']) ? '<p>You have asked to be left out of the paper, so this will stay empty. You can change that at the foot of the front page.</p>' : '') . '</section>';
    }
    $pages = (int)ceil($n / MCC_CUTTINGS_PAGE);
    $page = max(1, min($pages, $page));
    $out .= '<p>Every front page with your name on it. ' . ($n === 1 ? 'One so far.' : number_format($n) . ' so far.') . ' Pin the one you like best to your profile, and anybody who looks you up can read it.</p><div>';
    foreach ($db->all('SELECT `c`.`slot`, `c`.`pinned`, `e`.`day`, `e`.`name`, `e`.`data` FROM `v4_courier_cuts` AS `c` INNER JOIN `v4_courier` AS `e` ON `e`.`day` = `c`.`day` WHERE `c`.`userid` = ? ORDER BY `c`.`day` DESC LIMIT ' . MCC_CUTTINGS_PAGE . ' OFFSET ' . ($page - 1) * MCC_CUTTINGS_PAGE, [$userid]) as $r) {
        $on = (int)$r['pinned'] === 1;
        $under = talk_form('newspaper.php?see=cuttings' . ($page > 1 ? "&p={$page}" : ''), $on ? '<button>Take it off my profile</button>' : '<button>Pin it to my profile</button>', ['do' => 'pin', 'day' => $on ? '' : $r['day']]);
        $out .= cutting_html(['data' => courier_unpack($r['data'])] + $r, (int)$r['slot'], $userid, ($on ? "<p class='cut-on'>On your profile now</p>" : '') . $under, false)
            ?: "<article class='cut gone'><p class='cut-top'><b>" . text_show($r['name']) . "</b><time datetime='{$r['day']}'>" . date('j F Y', (int)strtotime($r['day'])) . '</time></p><p>There was a piece here with your name in it. The editor has taken the name out.</p></article>';
    }
    return $out . '</div>' . talk_pager($page, $pages, fn (int $p): string => "newspaper.php?see=cuttings&amp;p={$p}") . '</section>';
}

/* ---- the call ---- */

/** Something of theirs is on the Wire. If the paper will want it and nobody has rung them today, the night desk rings. From wire_post(). */
function press_ring(int $userid, string $text, ?int $now = null): bool
{
    global $db;
    $s = courier_tell($text = substr($text, 0, 200));
    if ($userid < 1 || $s === null || $s['w'] < MCC_PRESS_BIG) {
        return false;
    }
    $now ??= time();
    $day = date('Y-m-d', (int)strtotime('tomorrow', $now));                  // the paper that will have it
    $name = $db->value("SELECT `u`.`username` FROM `users` AS `u` WHERE `u`.`userid` = ? AND `u`.`fedjail` = 0 AND `u`.`user_level` <> 0" . staff_off_boards('u') . "
        AND NOT EXISTS (SELECT 1 FROM `v3_perks` AS `p` WHERE `p`.`userid` = `u`.`userid` AND `p`.`perk` = 'unnamed') AND NOT EXISTS (SELECT 1 FROM `v4_courier_calls` AS `c` WHERE `c`.`userid` = `u`.`userid` AND `c`.`day` = ?)", [$userid, $day]);
    if ($name === null || resident_named((string)$name)
        || $db->exec('INSERT IGNORE INTO `v4_courier_calls` (`userid`, `day`, `kind`, `weight`, `text`, `at`) VALUES (?, ?, ?, ?, ?, ?)', [$userid, $day, $s['t'], (int)$s['w'], $text, $now]) !== 1) {
        return false;
    }
    phone_say($userid, 'press', 'The night desk rang.', $now);
    return true;
}

/** Her question and the three answers for one call: ['ask', 'proud', 'sly']. The same whenever it is asked for. */
function press_words(array $c): array
{
    $set = courier_words('quotes')['sets'][MCC_PRESS_SETS[$c['kind']] ?? 'winner'];
    $n = crc32("{$c['userid']}|{$c['day']}|{$c['kind']}") & 0x3fffffff;
    return ['ask' => $set['ask'][$n % count($set['ask'])], 'proud' => $set['proud'][intdiv($n, 7) % count($set['proud'])], 'sly' => $set['sly'][intdiv($n, 41) % count($set['sly'])], 'none' => ''];
}

/** The call for the next paper, or null. One query. */
function press_call(int $userid): ?array
{
    global $db;
    return $db->row('SELECT * FROM `v4_courier_calls` WHERE `userid` = ? AND `day` = ?', [$userid, date('Y-m-d', (int)strtotime('tomorrow'))]);
}

/** Give her an answer. $day is the paper it was asked for. The first one given stands. Returns the card. */
function press_answer(int $userid, string $day, string $say): string
{
    global $db;
    $c = press_call($userid);
    if ($c === null || $c['day'] !== $day) {
        return play_outcome('info', 'They have gone to print', 'She waited as long as she could. She will ring again when you have done something else.');
    }
    if (!isset(MCC_PRESS_SAYS[$say]) || isset(perks_of($userid)['unnamed'])
        || $db->exec("UPDATE `v4_courier_calls` SET `said` = ? WHERE `userid` = ? AND `day` = ? AND `said` = ''", [$say, $userid, $day]) !== 1) {
        return play_outcome('info', 'She has her answer', 'What you said first is what will be printed.');
    }
    return play_outcome('info', 'She writes it down', e(courier_words('quotes')['thanks'][$say]));
}

/** At the top of phone.php: the call, what was answered, or, once, that she rang and went to print. $missed: a message of hers is unread. $rang: there is a call for the next paper. */
function press_line(int $userid, bool $missed, bool $rang): string
{
    global $db;
    if ($missed) {
        $db->exec("UPDATE `v4_phone_msgs` SET `seen` = 1 WHERE `userid` = ? AND `who` = 'press' AND `seen` = 0 AND `at` <= ?", [$userid, time()]);
        phone_forget($userid);
    }
    $c = $rang ? press_call($userid) : null;
    if (isset(perks_of($userid)['unnamed']) || ($c === null && !$missed)) {
        return '';
    }
    $css = "<link href='" . ui_file('css/moment.css') . "' rel='stylesheet' />";
    $face = phone_face('nib', 72);
    if ($c === null) {
        return "{$css}<section class='press done'>{$face}<div><h4>You missed the night desk</h4><p>Nell Osgood rang about something you had done, and could not wait. The paper has gone to print without a word from you.</p></div></section>";
    }
    $w = press_words($c);
    $name = resident_plain((string)($GLOBALS['ir']['username'] ?? ''));
    $line = '&ldquo;' . text_show($name) . ' ' . text_show(rtrim($c['text'], '.')) . '.&rdquo;';
    if ($c['said'] !== '') {
        return "{$css}<section class='press done'>{$face}<div><h4>For tomorrow&rsquo;s paper</h4><p>{$line}</p><p>" . ($c['said'] === 'none' ? 'You had no comment. She will say so.' : 'You said: &ldquo;' . e($w[$c['said']]) . '&rdquo;') . ' It is printed at midnight, if there is room for it.</p></div></section>';
    }
    $do = '';
    foreach (MCC_PRESS_SAYS as $k => $label) {
        $do .= "<button name='say' value='{$k}'><small>{$label}</small><span>" . ($k === 'none' ? 'Say nothing. She will print that you did.' : '&ldquo;' . e($w[$k]) . '&rdquo;') . '</span></button>';
    }
    return "{$css}<section class='press'>{$face}<div><h4>The night desk is on the line</h4><p>Nell Osgood, " . text_show(courier_name()) . ". She has a line in front of her, and reads it out: {$line}</p><p class='press-ask'>" . e($w['ask']) . '</p>' . play_form('phone.php?do=press', 'press', "<fieldset><legend>What do you tell her?</legend>{$do}</fieldset>", ['day' => $c['day']]) . '<p class="press-foot">Your answer goes into tomorrow&rsquo;s paper with the story. She will not wait past midnight.</p></div></section>';
}

/** What was said for the paper of a day: player => ['text' => the line of the Wire, 'q' => the sentence that is printed]. One query. */
function press_said(string $day): array
{
    global $db;
    $book = courier_words('quotes');
    $out = [];
    foreach ($db->all("SELECT * FROM `v4_courier_calls` WHERE `day` = ? AND `said` <> ''", [$day]) as $c) {
        $n = crc32("{$c['day']}|{$c['userid']}") & 0x3fffffff;
        $from = $book[$c['said'] === 'none' ? 'none' : 'said'];
        $out[(int)$c['userid']] = ['text' => (string)$c['text'], 'q' => strtr($from[$n % count($from)], ['{who}' => "[[p:{$c['userid']}]]", '{quote}' => "\x93" . (press_words($c)[$c['said']] ?? '') . "\x94"])];
    }
    return $out;
}
