<?php
declare(strict_types=1);
/**
 * LMCodes: The Fourth Column, the long story. The scene and what can be done about it; the journal; the post; the people;
 * and what there is to show for it. Rules in engine/mods/Saga.php, every word in engine/saga/.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');

$uid = (int)$userid;
$view = in_str('v', 10, '', $_GET);
$view = in_array($view, ['journal', 'post', 'people', 'shelf'], true) ? $view : '';
$said = $crowd = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_str('do', 10, '', $_POST);
    if (!verify_csrf_code('saga', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'answer') {
        $r = saga_answer($uid, in_int('id', 0, $_POST), in_int('pick', 99, $_POST));
        $said = is_array($r) ? play_outcome('info', 'Posted', saga_words($r['note'])) : play_outcome('info', 'Not sent', e($r));
        $crowd = is_array($r) ? saga_crowd($r['does']) : '';
    } elseif ($do === 'again') {
        $r = saga_again($uid, in_int('act', 0, $_POST));
        $said = $r === null ? play_outcome('info', 'By another road', 'You are back where the act began, with everything you had to show and nothing yet decided.') : play_outcome('info', 'Not yet', e($r));
    } else {
        $n = in_int('chapter', 0, $_POST);
        $r = saga_choose($uid, max(1, min(MCC_SAGA_LAST, $n)), in_str('node', 20, '', $_POST), in_int('pick', 99, $_POST));
        if (is_array($r)) {
            $gains = [];
            $also = [];
            foreach ($r['later'] as [$what, $much]) {
                if (in_array($what, ['jail', 'hosp', 'cash'], true)) {
                    $gains[['jail' => 'jail', 'hosp' => 'hospital', 'cash' => 'money'][$what]] = $much;
                } else {
                    $also[] = $what === 'heat' ? 'The law will have heard about this.' : 'The law has lost some of its interest in you.';
                }
            }
            if ($r['closed'] !== null) {
                $last = $n === MCC_SAGA_LAST;
                $thing = $r['closed']['thing'] !== '' ? saga_file_things()[$r['closed']['thing']][0] : '';
                foreach ($r['closed']['pay'] as $what => $much) {
                    $gains[$what] = ($gains[$what] ?? 0) + $much;
                }
                $said = play_outcome($last ? 'jackpot' : 'win', $last ? MCC_SAGA_ENDINGS[$r['marks']['ending']] : saga_words(saga_head($n)['title']) . ' is closed',
                    $thing !== '' ? "For your <a href='saga.php?v=shelf'>shelf</a>: " . lcfirst(saga_words($thing)) . '.' : ($last ? 'That is how it went, this time.' : ''), array_filter($gains));
            } elseif ($r['won'] !== null) {
                $said = play_outcome($r['won'] ? 'win' : 'lose', $r['won'] ? 'It comes off' : 'It does not come off', implode(' ', ["You had {$r['chance']} chances in a hundred.", ...$also]), $gains);
            } elseif ($gains || $also) {
                $said = play_outcome('info', isset($gains['money']) ? 'Paid' : 'Noticed', implode(' ', $also), $gains);
            }
            $crowd = saga_crowd($r['does']);
        } else {
            $said = play_outcome('info', 'Not yet', e($r));
        }
    }
    $ir = array_merge($ir, $db->row('SELECT `money`, `crystals`, `exp`, `hospital`, `hospreason`, `jail`, `jail_reason` FROM `users` WHERE `userid` = ?', [$uid]));
}

$row = saga_row($uid, true);
if ($row === null) {
    page_stop('Another story first', 'This one begins where the harbour books end. Finish the ten short chapters, and something will come under your door.', 'book', 'story.php', 'Read those');
}
$_SESSION['saga'] = 1;
$marks = $row['marks'];
$level = (int)$ir['level'];
$at = saga_head($row['chapter']);
$over = $row['finished'] > 0;
$open = !$over && $level >= $at['level'];
$post = saga_post($uid);
$unread = count(array_filter($post, fn (array $l): bool => (int)$l['seen'] === 0));
if (array_filter($post, fn (array $l): bool => (int)$l['told'] === 0)) {
    $db->exec('UPDATE `v4_saga_post` SET `told` = 1 WHERE `userid` = ? AND `told` = 0 AND `at` <= ?', [$uid, time()]);  // they are looking at it
}
$token = request_csrf_code('saga');
$people = saga_people();
$who = fn (string $k): string => saga_words($people[$k]['name'] ?? '');

echo "<nav class='sg-tabs' aria-label='Your story'>";
foreach (['' => 'The story', 'journal' => 'Journal', 'post' => 'Post', 'people' => 'People', 'shelf' => 'Shelf'] as $v => $name) {
    echo "<a href='saga.php" . ($v !== '' ? "?v={$v}" : '') . "'" . ($v === $view ? " aria-current='page'" : '') . ">{$name}" . ($v === 'post' && $unread > 0 && $view !== 'post' ? " <b>{$unread}<span class='sr'> new</span></b>" : '') . '</a>';
}
echo "</nav>{$said}" . ($crowd !== '' ? "<p class='sg-crowd'>{$crowd}</p>" : '');

if ($view === '') {
    $scene = $over ? null : saga_scenes($row['chapter'])[$row['node']];
    $pic = $over ? 'end_' . $marks['ending'] : ($open ? $scene['pic'] : 'rain');
    echo "<article class='sg-page'><header class='sg-head'>" . saga_scene_svg($pic) . "</header><div class='sg-cols'><div class='sg-main'><div class='sg-title'>";
    if ($over) {
        echo '<p>The end</p><h3>' . MCC_SAGA_ENDINGS[$marks['ending']] . '</h3></div>';
        $told = saga_journal($uid, $row['run']);
        echo "<div class='sg-text'>";
        foreach (array_slice(end($told) ?: [], -4) as $t) {
            echo '<p>' . saga_words($t) . '</p>';
        }
        $ends = count(array_filter(array_keys(saga_things($uid)), fn (string $k): bool => str_starts_with($k, 'end_')));
        echo "</div><p class='sg-aside'>It can end in " . count(MCC_SAGA_ENDINGS) . " ways. You have seen " . ($ends === 1 ? 'one' : $ends) . ". The rest of it is in your <a href='saga.php?v=journal'>journal</a>, and so is the way back, if you would like to take another road.</p>";
    } else {
        echo '<p>' . saga_words($at['town']) . '</p><h3>' . saga_words($at['title']) . '</h3></div>';
        if (!$open) {
            echo "<div class='sg-text'><p>" . saga_words($at['is']) . "</p></div><p class='sg-aside'>This happens to somebody of level {$at['level']}. You are level {$level}. There may be post in the meantime.</p>";
        } else {
            if ($row['trail']) {
                echo "<details class='sg-before' id='sg-before'><summary>Earlier in this chapter</summary>";
                foreach ($row['trail'] as [$node, $pick, $won]) {
                    $was = saga_scenes($row['chapter'])[$node] ?? null;
                    if ($was !== null) {
                        echo "<div class='sg-text'>" . saga_html($was['text'], $marks) . "<p class='sg-did'>" . saga_words($was['options'][$pick]['say'] ?? '') . ($won === null ? '' : ($won ? '. It came off.' : '. It did not come off.')) . '</p></div>';
                    }
                }
                echo '</details>';
            }
            $face = saga_face($people[$scene['who']]['face'], 88);
            echo "<div class='sg-text'>" . ($face !== '' ? "<figure>{$face}<figcaption>{$who($scene['who'])}</figcaption></figure>" : '') . saga_html($scene['text'], $marks) . "</div><div class='sg-ways'>";
            $held = (int)$ir['hospital'] > 0 ? 'You are in hospital. This will keep until they let you up.' : ((int)$ir['jail'] > 0 ? 'You are in jail. This will keep until they let you out.' : '');
            $options = array_filter($scene['options'], fn (array $o): bool => saga_holds($o['if'], $marks));
            if ($held !== '') {
                echo "<p class='sg-aside'>{$held}</p>";
            }
            foreach ($options as $i => $o) {
                [$ways, $ok] = saga_needs($o['need'], $ir, $row);
                $cost = [];
                foreach (array_filter(explode('|', $o['give'])) as $g) {
                    [$what, $much] = explode(':', $g);
                    $cost[] = match ($what) { 'cash' => money_formatter(saga_cash((int)$much, $level)), 'car' => 'a car', 'barrel' => 'a barrel', 'relic' => 'a relic' };
                }
                $small = [];
                if ($cost) {
                    $small[] = 'Costs you ' . implode(', or ', $cost);
                }
                if ($o['lend'] !== '') {
                    $small[] = 'Borrows your best car, and brings it back scratched and hot';
                }
                $chance = '';
                if ($o['test'] !== null) {
                    $odds = saga_odds($o['test'], $ir, $row);
                    $chance = "<span class='sg-odds'><b>{$odds['chance']}</b><small>in 100</small></span>";
                    $parts = [];
                    foreach ($odds['parts'] as [$what, $much]) {
                        if ($much !== 0) {
                            $parts[] = $what . ' ' . ($much > 0 ? '+' : '&minus;') . abs($much);
                        }
                    }
                    $small[] = MCC_SAGA_TESTS[$o['test'][0]][0] . ($parts ? ': ' . implode(', ', $parts) : '');
                }
                $inner = "<span class='sg-say'>" . saga_words($o['say']) . ($small ? '<small>' . implode('. ', $small) . '</small>' : '') . "</span>{$chance}";
                if ($ok && $held === '') {
                    echo play_form('saga.php', 'saga', '<button' . (count($options) === 1 ? " class='sg-only'" : '') . ">{$inner}</button>", ['do' => 'choose', 'chapter' => $row['chapter'], 'node' => $row['node'], 'pick' => $i], 'sg-way', $token);
                    continue;
                }
                echo "<div class='sg-way sg-shut'><div>{$inner}</div>";
                foreach ($ok ? [] : $ways as $k => $w) {
                    echo ($k > 0 ? "<p class='sg-or'>or</p>" : '') . "<ul class='sg-asks'>";
                    foreach ($w as $m) {
                        echo '<li' . ($m['done'] ? " class='done'" : '') . '>' . ($m['done'] ? ui_icon('check', 16) . "<span>{$m['text']}<span class='sr'>, done</span></span>" : "<i></i><a href='{$m['href']}'>{$m['text']}</a>")
                            . ($m['need'] > 1 ? '<b>' . number_format($m['have']) . ' of ' . number_format($m['need']) . '</b>' : '') . '</li>';
                    }
                    echo '</ul>';
                }
                echo '</div>';
            }
            echo '</div>';
        }
    }
    // the line: fourteen stops, and which of them have been called at
    echo "</div><aside class='sg-line' aria-label='The chapters'>";
    foreach (MCC_SAGA_ACTS as $a => [$from, $to, $name]) {
        echo "<h4><small>Act {$a}</small> " . saga_words($name) . '</h4><ol>';
        for ($i = $from; $i <= $to; $i++) {
            $c = saga_head($i);
            $state = $i <= $marks['ch'] ? 'past' : ($i === $row['chapter'] ? 'here' : 'next');
            echo "<li class='{$state}'" . ($state === 'here' ? " aria-current='step'" : '') . "><i></i><span>" . ($state === 'next' ? saga_words($c['town']) : saga_words($c['title']) . '<small>' . saga_words($c['town']) . '</small>') . '</span><b>' . ($state === 'past' ? ui_icon('check', 15) . "<span class='sr'>Closed</span>" : ($level < $c['level'] ? "Level {$c['level']}" : '')) . '</b></li>';
        }
        echo '</ol>';
    }
    echo '</aside></div></article>';
} elseif ($view === 'journal') {
    $run = in_int('run', $row['run'], $_GET);
    $run = $run >= 1 && $run <= $row['run'] ? $run : $row['run'];
    echo "<article class='sg-book'><h3>The story so far, as you would tell it</h3>";
    if ($row['run'] > 1) {
        echo "<nav class='sg-runs' aria-label='Tellings'>";
        for ($i = max(1, $row['run'] - 7); $i <= $row['run']; $i++) {
            echo "<a href='saga.php?v=journal&amp;run={$i}'" . ($i === $run ? " aria-current='page'" : '') . '>' . ($i === 1 ? 'The first time' : ($i === $row['run'] ? 'This time' : "Telling {$i}")) . '</a>';
        }
        echo '</nav>';
    }
    $told = saga_journal($uid, $run);
    if (!$told) {
        echo "<p>Nothing is written here yet. It fills in as you go.</p>";
    }
    foreach ($told as $n => $lines) {
        echo '<h4>' . saga_words(saga_head($n)['title']) . '<small>' . saga_words(saga_head($n)['town']) . '</small></h4><p>' . implode(' ', array_map('saga_words', $lines)) . '</p>';
    }
    echo '</article>';
    $again = array_filter(array_keys(MCC_SAGA_ACTS), fn (int $a): bool => saga_can_again($row, $a));
    if ($again) {
        echo "<section class='sg-again'><h4>By another road</h4><p>Go back to the beginning of an act and do it differently. Everything on your shelf stays, and other people remember the last thing you did. Chapters pay only the first time.</p>";
        foreach ($again as $a) {
            [$from, , $name] = MCC_SAGA_ACTS[$a];
            $to = $marks['ch'];
            echo "<details id='sg-again-{$a}'><summary>Act {$a}, " . saga_words($name) . "</summary><p>You would be back at chapter {$from}, and would have " . ($to > $from ? "chapters {$from} to {$to}" : "chapter {$from}") . ' to play again before going on.</p>'
                . play_form('saga.php', 'saga', "<button class='ghost'>Go back to chapter {$from}</button>", ['do' => 'again', 'act' => $a], '', $token) . '</details>';
        }
        echo '</section>';
    }
} elseif ($view === 'post') {
    if (!$post) {
        echo "<p class='sg-none'>Nothing under the door today. People write when they have had time to think, which is usually a few days after you have gone.</p>";
    }
    echo "<div class='sg-post'>";
    foreach ($post as $l) {
        $letter = saga_letters()[$l['letter']] ?? null;
        if ($letter === null) {
            continue;
        }
        $answer = (int)$l['answer'];
        $face = saga_face($people[$letter['who']]['face'], 52);
        $from = $letter['who'] === 'nobody' ? 'No sender' : $who($letter['who']);
        echo "<article class='sg-letter" . ($letter['who'] === 'nobody' ? ' grey' : '') . "'><header>{$face}<div><h4>{$from}</h4><small>" . date('j F', (int)$l['at']) . ((int)$l['seen'] === 0 ? ', new' : '') . '</small></div></header>' . saga_html($letter['text'], $marks);
        if ($answer > 0) {
            echo "<p class='sg-sent'>" . saga_words($letter['options'][$answer - 1]['ways'][0]['note'] ?? '') . '</p>';
        } elseif ($letter['options'] && (int)$l['run'] === $row['run']) {
            echo "<div class='sg-reply'>";
            foreach ($letter['options'] as $i => $o) {
                echo play_form('saga.php?v=post', 'saga', "<button class='ghost'>" . saga_words($o['say']) . '</button>', ['do' => 'answer', 'id' => $l['id'], 'pick' => $i], '', $token);
            }
            echo '</div>';
        }
        echo '</article>';
    }
    echo '</div>';
    if ($unread > 0) {
        $db->exec('UPDATE `v4_saga_post` SET `seen` = 1 WHERE `userid` = ? AND `seen` = 0 AND `at` <= ?', [$uid, time()]);
    }
} elseif ($view === 'people') {
    echo "<div class='sg-people'>";
    foreach ($people as $p) {
        $line = '';
        foreach ($p['lines'] as [$if, $words]) {
            $line = saga_holds($if, $marks) ? $words : $line;
        }
        if ($line !== '' && $p['face'] !== '0') {
            echo '<div>' . saga_face($p['face'], 76) . '<div><h4>' . saga_words($p['name']) . '</h4><small>' . saga_words($p['trade']) . '</small><p>' . saga_words($line) . '</p></div></div>';
        }
    }
    echo '</div>';
} else {
    $have = saga_things($uid);
    echo "<div class='sg-shelf'>";
    foreach (saga_file_things() as $k => [$name, $about]) {
        if (isset($have[$k]) && !str_starts_with($k, 'end_')) {
            echo '<figure>' . saga_thing_svg($k, 104) . '<figcaption><b>' . saga_words($name) . '</b>' . saga_words($about) . '</figcaption></figure>';
        }
    }
    $left = 15 - count(array_filter(array_keys($have), fn (string $k): bool => !str_starts_with($k, 'end_')));
    echo '</div>' . ($left > 0 ? "<p class='sg-aside'>" . ($have ? "There is room for {$left} more." : 'An empty shelf. Every chapter leaves you with something.') . '</p>' : '');
    echo "<h3 class='sg-endings'>How it ended</h3><div class='sg-shelf sg-six'>";
    foreach (MCC_SAGA_ENDINGS as $k => $name) {
        $got = isset($have["end_{$k}"]);
        echo '<figure' . ($got ? '' : " class='none'") . '>' . saga_thing_svg($got ? "end_{$k}" : 'none', 104) . '<figcaption><b>' . ($got ? $name : 'Not seen') . '</b>' . ($got ? saga_words(saga_file_things()["end_{$k}"][1]) : '') . '</figcaption></figure>';
    }
    echo '</div>';
}
$h->endpage();
