<?php
declare(strict_types=1);
/**
 * LMCodes: tenders. The notice board of what the city wants done, one notice up close with its clerk and its box, and the
 * site once somebody has won it. The rules are in engine/mods/FirmTender.php, what is drawn in FirmTenderView.php and FirmTenderArt.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$say = '';
$see = in_int('t', 0, $_GET);
$do = in_str('do', 12, '', $_POST);
if ($do !== '') {
    if (!verify_csrf_code('tenders', in_str('verf', 64, '', $_POST))) {
        $say = play_expired();
    } else {
        $with = in_int('f', 0, $_POST);
        [$r, $good] = match ($do) {
            'clerk' => [tender_clerk($userid, $with, $see, in_str('how', 6, '', $_POST)), fn (array $r): string => play_outcome($r['good'] ? 'win' : 'lose', $r['good'] ? 'At the desk' : 'Not today', e(trim($r['text'] . ' ' . $r['learned'])) . ($r['cost'] > 0 ? ' ' . money_formatter($r['cost']) . ' from the till.' : ''))],
            'bid' => [tender_bid($userid, $with, $see, str_starts_with(in_str('price', 20, '', $_POST), '-') ? 0 : in_int('price', 0, $_POST), in_str('pace', 8, '', $_POST), in_str('promise', 8, '', $_POST), [in_int('m1', 0, $_POST), in_int('m2', 0, $_POST)]),
                fn (array $r): string => play_outcome('win', $r['waiting'] ? 'Drawn up' : 'Sealed', $r['waiting'] ? 'It goes into the box when ' . ($r['waiting'] === 1 ? 'your partner has' : 'both partners have') . ' said yes. ' . money_formatter($r['stake']) . ' is put down.' : 'It makes a small sound as it lands on the others. ' . money_formatter($r['stake']) . ' is put down until the box is opened.')],
            'yes' => [tender_answer($userid, $with, $see, true), fn (array $r): string => play_outcome('win', 'You are in', money_formatter($r['stake']) . ' is put down. ' . ($r['left'] > 0 ? 'One more has to say yes.' : 'The offer is sealed.'))],
            'no' => [tender_answer($userid, $with, $see, false), fn (array $r): string => play_outcome('info', 'No, then', 'The offer is torn up. Whoever had put money down has it back.')],
            'pull' => [tender_pull($userid, $see, in_int('b', 0, $_POST)), fn (array $r): string => play_outcome('info', 'Taken back', 'The stake is in the till again. What it cost to draw up is not.')],
            'site' => [tender_decision($userid, $see, in_int('i', 9, $_POST), in_int('p', 9, $_POST)), fn (array $r): string => play_outcome($r['good'] ? 'win' : 'lose', $r['good'] ? 'So be it' : 'It will show', e($r['text']))],
            default => ['Nobody here knows how to do that.', null],
        };
        $say = is_string($r) ? play_outcome('info', 'No', e($r)) : $good($r);
    }
}
tenders_sweep();
$words = tender_words();
$mine = array_values(array_filter(firm_mine($userid), fn (array $f): bool => $f['owner'] === $userid && $f['state'] !== 'closed'));
$groups = [];
foreach ($mine as $f) {
    if ($f['state'] === 'open') {
        $groups[tender_group($f['kind'])] = $f;
    }
}
$token = request_csrf_code('tenders');

if ($see > 0) {
    $t = $db->row('SELECT * FROM `v4_tenders` WHERE `id` = ?', [$see]);
    if ($t === null) {
        page_stop('No such notice', 'There is a pin, and a corner of paper.', 'megaphone', 'tenders.php', 'To the board');
    }
    if (($t['state'] === 'open' && (int)$t['closes'] <= time()) || ($t['state'] === 'work' && (int)$t['due'] <= time())) {
        $t['state'] === 'open' ? tender_decide($see) : tender_tick($see);       // nobody should look at a box that ought to be open
        $t = $db->row('SELECT * FROM `v4_tenders` WHERE `id` = ?', [$see]);
    }
    $form = fn (string $inner, array $hidden, string $class = ''): string => play_form("tenders.php?t={$see}", 'tenders', $inner, $hidden, $class, $token);
    $x = $words['clients'][$t['client']];
    $g = $words['groups'][(int)$t['grp']];
    $st = $t['state'] === 'work' ? (json_decode((string)$t['st'], true) ?: []) : [];
    $bids = $db->all("SELECT * FROM `v4_tender_bids` WHERE `tender` = ? AND `state` <> 'gone' ORDER BY `score` DESC, `id`", [$see]);
    $sides = $db->all('SELECT `s`.*, `f`.`name` FROM `v4_tender_sides` AS `s` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `s`.`firm` WHERE `s`.`tender` = ? AND `s`.`bid` IN (SELECT `bid` FROM `v4_tender_sides` WHERE `tender` = ? AND `userid` = ?) ORDER BY `s`.`firm`', [$see, $see, $userid]);
    $ours = array_values(array_unique(array_map(fn (array $s): int => (int)$s['bid'], $sides)));
    $me = array_values(array_filter($sides, fn (array $s): bool => (int)$s['userid'] === $userid))[0] ?? null;
    $my_bid = array_values(array_filter($bids, fn (array $b): bool => (int)$b['id'] === ($ours[0] ?? -1)))[0] ?? null;
    $far = $t['state'] === 'open' ? 0 : ($t['state'] === 'done' ? 5 : ($st ? min(5, (int)$st['i'] + 1) : (int)min(4, 1 + floor(4 * (time() - (int)$t['closes']) / max(1, (int)$t['ends'] - (int)$t['closes'])))));
    echo "<p class='back'><a href='tenders.php'>The board</a></p><h3>" . e($t['title']) . "</h3>{$say}<div class='co-scene'>" . tender_picture($t, $far, $t['state'] === 'done') . "</div><p class='lede under'>" . e($g['works'][$t['work']][1]) . ' ' . e($x[0]) . ', ' . e($x[1]) . ', in ' . e(city_name((int)$t['city'])) . ($t['state'] === 'open' ? ', wants it done' : '') . ".</p><dl class='facts'><div><dt>reckoned at</dt><dd>" . money_formatter((int)$t['worth']) . '</dd></div>';
    if ($t['state'] === 'open') {
        $in = array_filter($bids, fn (array $b): bool => $b['state'] === 'sealed');
        echo '<div><dt>the box is opened in</dt><dd>' . tender_left((int)$t['closes']) . '</dd></div><div><dt>in the box</dt><dd>' . count($in) . '<small> ' . (count($in) === 1 ? 'offer' : 'offers') . "</small></dd></div></dl><p class='quiet'>Seen at the box: " . e(implode(', ', array_map(fn (array $b): string => $b['name'], $in))) . '. For ' . implode(' or ', array_map(fn (string $k): string => 'a ' . strtolower(MCC_FIRMS[$k]['name']), $g['kinds'])) . ' to lead.</p>';
        $f = $groups[(int)$t['grp']] ?? null;
        if ($me !== null && $my_bid !== null) {
            $leads = (int)$my_bid['firm'] === (int)$me['firm'];
            echo "<section class='ask'><h4>" . ($my_bid['state'] === 'sealed' ? 'Your offer is in the box' : ((int)$me['said'] === 1 ? 'Waiting for a yes' : e($my_bid['name']))) . '</h4><p>' . money_formatter((int)$my_bid['price']) . ', ' . strtolower(MCC_TENDER_PACES[$my_bid['pace']][0]) . ', and the promise is &ldquo;' . strtolower($words['promises'][$my_bid['promise']][0]) . '&rdquo;. Each side puts down ' . money_formatter((int)$my_bid['stake']) . '.</p>';
            if (count($sides) > 1) {
                echo "<ul class='plain'>";
                foreach ($sides as $s) {
                    echo '<li>' . e($s['name']) . ': ' . ((int)$s['said'] === 1 ? 'yes' : 'has not said') . '</li>';
                }
                echo '</ul>';
            }
            echo (int)$me['said'] !== 1 ? "<div class='acts'>" . $form('<button>Yes, put down ' . money_formatter((int)$my_bid['stake']) . '</button>', ['do' => 'yes', 'f' => $me['firm']]) . $form("<button class='ghost'>No</button>", ['do' => 'no', 'f' => $me['firm']]) . '</div>' . ($f !== null ? "<p class='quiet'>An offer of your own is a no to this one.</p>" : '')
                : ($leads ? $form("<button class='ghost'>Take it back</button>", ['do' => 'pull', 'b' => $my_bid['id']]) : '');
            echo '</section>';
        }
        if ($f !== null) {
            echo tender_desk_html($t, tender_marks($f['id'], $t['client']), $f, $form) . ($me === null || (int)$me['said'] !== 1 ? tender_form_html($t, $f, $form) : '');
        } elseif ($me === null) {
            echo "<p class='note'>" . ui_icon('briefcase') . '<span>' . ($mine ? 'This is not your trade to lead. Somebody who is in it can ask you to stand beside them.' : "Only companies are asked. <a href='business.php'>Open one</a>, or <a href='firms.php'>work for one</a>.") . '</span></p>';
        }
    } else {
        $won = array_values(array_filter($bids, fn (array $b): bool => $b['state'] === 'won'))[0] ?? null;
        echo $won !== null ? '<div><dt>won at</dt><dd>' . money_formatter((int)$won['price']) . '</dd></div>' . ($t['state'] === 'done' ? "<div><dt>how it ended</dt><dd class='word'>" . MCC_TENDER_GRADES[max(1, (int)$t['grade'])][0] . '</dd></div>' : '') : '';
        echo '</dl>';
        if ($t['state'] === 'done') {
            echo "<blockquote class='end-of-it'>" . e($t['result']) . '</blockquote>' . ($won !== null ? '<p>Done by ' . ($won['house'] === '' ? "<a href='firms.php?f={$won['firm']}'>" . e($won['name']) . '</a>' : e($won['name'])) . ', ' . date('j F Y', (int)$t['ends']) . '.</p>' : '');
            echo $me !== null && in_array((int)$won['id'], $ours, true) ? tender_diary_html(json_decode((string)$t['st'], true) ?: []) : '';
        } elseif ($me !== null && (int)$t['bid'] === (int)$me['bid']) {
            echo tender_site_html($t, $won, (int)$me['firm'] === (int)$t['firm'], $form);
        } else {
            echo "<p>" . e($t['winner']) . ' has it, and is on the site now. The ribbon is ' . ($st && $st['late'] > 0 ? 'late, and is now ' : '') . 'promised for ' . date('l j F', (int)$t['ends'] + (int)($st['late'] ?? 0) * 86400) . '.</p>';
        }
        if ($won !== null) {
            echo ($my_bid !== null && $my_bid['state'] === 'lost' ? "<section class='ask'><h4>Why it was not you</h4><p>" . e(tender_lesson($t, $won, $my_bid)) . '</p></section>' : '') . tender_offers_html($t, $bids, $ours);
        }
    }
    $h->endpage();
    exit;
}

$open = $db->all("SELECT `t`.*, (SELECT COUNT(*) FROM `v4_tender_bids` AS `b` WHERE `b`.`tender` = `t`.`id` AND `b`.`state` = 'sealed') AS `n` FROM `v4_tenders` AS `t` WHERE `t`.`state` = 'open' ORDER BY `t`.`closes` LIMIT 40");
$sides = $db->all("SELECT `s`.`tender`, `s`.`said`, `s`.`firm`, `t`.`title`, `t`.`state`, `t`.`firm` AS `lead`, `t`.`due`, `t`.`st`, `t`.`closes`, `b`.`state` AS `offer` FROM `v4_tender_sides` AS `s` INNER JOIN `v4_tenders` AS `t` ON `t`.`id` = `s`.`tender` INNER JOIN `v4_tender_bids` AS `b` ON `b`.`id` = `s`.`bid`
    WHERE `s`.`userid` = ? AND `t`.`state` <> 'done' AND (`t`.`state` = 'open' OR `t`.`bid` = `s`.`bid`) ORDER BY `t`.`state` DESC, `t`.`due`, `t`.`closes`", [$userid]);
$work = $db->all("SELECT * FROM `v4_tenders` WHERE `state` = 'work' ORDER BY `ends` LIMIT 12");
$done = $db->all("SELECT * FROM `v4_tenders` WHERE `state` = 'done' AND `grade` > 0 ORDER BY `ends` DESC LIMIT 9");
$fits = array_map(fn (array $t): int => (int)$t['id'], array_filter($open, fn (array $t): bool => isset($groups[(int)$t['grp']])));
usort($open, fn (array $a, array $b): int => [!in_array((int)$a['id'], $fits, true), (int)$a['closes']] <=> [!in_array((int)$b['id'], $fits, true), (int)$b['closes']]);
echo "<h3>Tenders</h3>{$say}<div class='co-scene'>" . tender_board(array_slice($open, 0, 9), $fits) . "</div><p class='lede under'>The city wants things done, and takes its prices in sealed envelopes. Put in yours, with a promise. " . ($groups ? 'The gold ribbons are work for a company of yours.' : ($mine ? '' : "Only companies are asked: <a href='business.php'>open one</a>.")) . '</p>';
if ($sides) {
    echo "<section><h4>Yours</h4><ul class='waits'>";
    foreach ($sides as $s) {
        $st = $s['state'] === 'work' ? (json_decode((string)$s['st'], true) ?: []) : [];
        [$text, $act] = match (true) {
            $s['state'] === 'open' && (int)$s['said'] !== 1 => ['A partner wants your yes or no', 'Read it'], $s['state'] === 'open' && $s['offer'] === 'waiting' => ['Waiting for a partner to say yes', 'Look'],
            $s['state'] === 'open' => ['Sealed. The box is opened in ' . tender_left((int)$s['closes']), 'Look'], ($st['ask'] ?? null) !== null && (int)$s['lead'] === (int)$s['firm'] => ['They want you on the site, within ' . tender_left((int)$s['due']), 'Go'], default => ['The work goes on', 'Look'],
        };
        echo '<li>' . ui_icon($s['state'] === 'work' ? 'hammer' : 'mail', 20) . '<span><b>' . e($s['title']) . "</b><small>{$text}</small></span><a class='btn" . ($act === 'Look' ? ' ghost' : '') . "' href='tenders.php?t={$s['tender']}'>{$act}</a></li>";
    }
    echo '</ul></section>';
}
echo "<section><h4>On the board</h4><ul class='board-list'>";
foreach ($open as $t) {
    $g = $words['groups'][(int)$t['grp']];
    $fit = in_array((int)$t['id'], $fits, true);
    echo '<li' . ($fit ? " class='fit'" : '') . ">" . tender_face($t['client'], 52) . "<a href='tenders.php?t={$t['id']}'><b>" . e($t['title']) . '</b><small>' . e($g['works'][$t['work']][1]) . '</small></a><div><strong>' . money_formatter((int)$t['worth']) . '</strong><small>' . e($words['clients'][$t['client']][0]) . '</small></div><div>' . ($fit ? "<span class='tag gold'>Your trade</span>" : '<small>For ' . strtolower(implode(', ', array_map(fn (string $k): string => MCC_FIRMS[$k]['name'], $g['kinds']))) . '</small>') . "<small>{$t['n']} in the box, " . tender_left((int)$t['closes']) . ' left</small></div></li>';
}
echo '</ul></section>';
if ($work) {
    echo "<section><h4>Behind the hoardings</h4><ul class='going'>";
    foreach ($work as $t) {
        $far = max(4, min(100, (int)(100 * (time() - (int)$t['closes']) / max(1, (int)$t['ends'] - (int)$t['closes']))));
        echo "<li><a href='tenders.php?t={$t['id']}'><b>" . e($t['title']) . '</b><small>' . e($t['winner']) . "</small></a><span class='bar' role='img' aria-label='{$far}% of the time gone' style='--v:{$far}%'><i></i></span><small>" . date('j M', (int)$t['ends']) . '</small></li>';
    }
    echo '</ul></section>';
}
if ($done) {
    echo "<section class='by-tender'><h4>Finished, one way or another</h4><ul>";
    foreach ($done as $t) {
        echo "<li><a href='tenders.php?t={$t['id']}'>" . tender_picture($t, 5, true) . '<b>' . e($t['title']) . '</b></a><small>' . e($t['winner']) . '. ' . MCC_TENDER_GRADES[(int)$t['grade']][0] . '.</small></li>';
    }
    echo '</ul></section>';
}
echo "<details class='end'><summary>Who else bids, and what is known about them</summary><ul class='plain'>";
foreach ($words['houses'] as $x) {
    echo '<li><b>' . e($x[0]) . '</b> (' . e($x[1]) . '). ' . e($x[2]) . '</li>';
}
echo '</ul></details>';
$h->endpage();
