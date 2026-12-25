<?php
declare(strict_types=1);
/**
 * The phone: who you know, what they have said, and what they want doing. The work is in engine/mods/Phone.php.
 */
$macropage = 'phone.php';
global $db, $ir, $userid, $h;
require_once('globals.php');
$id = (int)$userid;
$said = '';
if (($_GET['do'] ?? '') === 'press' && isset($_POST['say'])) {
    $said = verify_csrf_code('press', in_str('verf', 64, '', $_POST)) ? press_answer($id, in_str('day', 10, '', $_POST), in_str('say', 5, '', $_POST)) : play_expired();
} elseif (isset($_POST['do'])) {
    if (!verify_csrf_code('phone', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $job = in_int('job', 0, $_POST);
        $why = null;
        switch (in_str('do', 12, '', $_POST)) {
            case 'take':
                $why = phone_take($id, $job, in_str('way', 1, '', $_POST));
                break;
            case 'swap':
                $why = phone_swap($id, $job);
                break;
            case 'done':
                $r = phone_collect($id, $job);
                $why = $r['why'];
                if ($why === null) {
                    player_refresh();
                    $said = play_outcome($r['job']['kind'] === 'chain' && $r['job']['step'] === 6 ? 'jackpot' : 'win', e(phone_book()[$r['job']['who']]['name']) . ' is as good as their word', '', ['money' => $r['money'], 'exp' => $r['exp']]);
                }
                break;
            case 'favour':
                $who = in_choice('who', array_keys(phone_book()), '', $_POST);
                $r = $who === '' ? ['why' => 'Wrong number.'] : phone_favour($id, $who);
                $why = $r['why'];
                if ($why === null) {
                    player_refresh();
                    $said = play_outcome('win', e(phone_book()[$who]['favour']['name']), e(phone_book()[$who]['favour']['does']), ['item' => $r['item']]);
                }
                break;
            default:
                $why = 'Wrong number.';
        }
        if ($why !== null) {
            $said = play_outcome('info', 'Not now', e($why));
        }
    }
}
$boons = heat_facts($id)['boons'];
phone_tend($id);
$book = phone_book();
$mine = phone_contacts($id);
$unread = phone_unread($id);
$press = press_line($id, isset($unread['press']), isset($unread['paper']));      // the night desk of the paper (engine/mods/Cuttings.php)
unset($unread['press'], $unread['paper']);
$jobs = phone_jobs($id);
$by = [];
foreach ($jobs as $j) {
    $by[$j['who']][] = $j;
}
$souls = souls_lines_on($id, array_keys($mine));        // the people of souls.php who have rung
$open = in_choice('who', [...array_keys($mine), ...array_keys($souls)], '', isset($_POST['who']) ? $_POST : null);
$picked = $open !== '';
if (!$picked) {                                      // on a wide screen somebody is always on the line: whoever rang, or whoever has work
    $open = array_key_first(array_intersect_key($unread, $mine + $souls)) ?? ($jobs[0]['who'] ?? array_key_first($mine));
}
if ($picked) {
    unset($unread[$open]);                           // it is being read now
}
$total = array_sum($unread);
$token = request_csrf_code('phone');

echo "<h3>Phone</h3>{$said}{$press}" . feed_door($id) . "<div class='exchange" . ($picked ? ' talking' : '') . "'>";
echo "<section class='people'><div class='table-top'>" . phone_drawing($total > 0) . '<p>' . ($total === 0 ? 'Quiet.' : ($total === 1 ? 'One message.' : "{$total} messages.")) . "</p></div><ul>";
$order = array_keys($mine);
usort($order, fn (string $a, string $b): int => [$unread[$b] ?? 0, count($by[$b] ?? [])] <=> [$unread[$a] ?? 0, count($by[$a] ?? [])]);
foreach ($order as $who) {
    $p = $book[$who];
    $n = $unread[$who] ?? 0;
    $first = $by[$who][0] ?? null;
    $state = $first === null ? $p['trade'] : ['done' => 'Tell them it is done', 'open' => $first['kind'] === 'chain' ? $first['title'] : ($first['kind'] === 'day' ? 'Job for today' : 'Job for the week'), 'offer' => 'Has work for you'][$first['state']];
    echo "<li><a href='phone.php?who={$who}'" . ($who === $open ? " aria-current='true'" : '') . '>' . phone_face($who, 48) . '<span><b>' . e($p['name']) . '</b><small>' . e($state) . ($first !== null && $first['state'] === 'open' ? ", {$first['progress']} of {$first['target']}" : '') . '</small></span>' . ($n ? "<em aria-label='{$n} not read'>{$n}</em>" : '') . '</a></li>';
}
echo souls_line_list($souls, $unread, $open) . '</ul>';
$rest = count($book) - count($mine);
echo $rest > 0 ? "<p class='rest'>" . ($rest === 1 ? 'There is one line' : 'There are ' . ['', '', 'two', 'three', 'four', 'five', 'six', 'seven'][$rest] . ' lines') . " in the book with nobody's name on " . ($rest === 1 ? 'it' : 'them') . ". You meet people by <a href='streets.php'>walking about</a>.</p>" : '';
echo '</section>';

if (isset($souls[$open])) {
    echo souls_line($id, $open, $picked) . '</div>';
    $h->endpage();
    exit;
}
$p = $book[$open];
$trust = $mine[$open]['trust'];
$msgs = phone_thread($id, $open, $picked);           // read now, if somebody was picked
echo "<section class='line' id='line'><a class='back' href='phone.php'>Everybody</a><header>" . phone_face($open, 72) . '<div><h4>' . e($p['name']) . '</h4><p>' . streets_say($p['is'], (int)$ir['location']) . "</p><small>" . e($p['trade']) . '. ' . e($p['line']) . '.</small></div></header>';
foreach ($by[$open] ?? [] as $j) {
    $share = $j['target'] > 0 ? (int)round(100 * $j['progress'] / $j['target']) : 0;
    $kind = ['chain' => "Job {$j['step']} of 6", 'day' => 'For today', 'week' => 'For this week'][$j['kind']];
    echo "<div class='job is-{$j['state']}'><div class='job-top'><b>" . ($j['kind'] === 'chain' ? e($j['title']) : ($j['kind'] === 'day' ? 'A small job' : 'A bigger job')) . "</b><small>{$kind}</small></div>";
    $post = fn (string $inner, array $more): string => play_form('phone.php', 'phone', $inner, ['job' => $j['id'], 'who' => $open] + $more, '', $token);
    if ($j['state'] === 'offer' && $j['ways']) {
        echo '<p>It is up to you, and they will remember which.</p>';
        foreach ($j['ways'] as $k => $w) {
            $other = $book[$p['rival']]['name'];
            echo $post("<button class='fork'><span><b>" . e($w['label']) . '</b><small>' . phone_target($w['stat'], $w['target']) . '. ' . ($k === 'a' ? "{$p['name']} will like it. {$other} will not." : "{$other} will like it better than {$p['name']}.") . '</small></span></button>', ['do' => 'take', 'way' => $k]);
        }
    } elseif ($j['state'] === 'offer') {
        echo '<p>' . phone_target($j['stat'], $j['target']) . '. Pays ' . money_formatter($j['pay']) . '.</p>' . $post("<button class='gold'>I will do it</button>", ['do' => 'take']);
    } elseif ($j['state'] === 'done') {
        echo '<p>All done. ' . money_formatter($j['pay']) . ' is waiting.</p>' . $post("<button class='gold'>Tell them it is done</button>", ['do' => 'done']);
    } else {
        [, , $href] = MCC_PHONE_COUNTS[$j['stat']];
        echo "<p>{$j['progress']} of " . phone_target($j['stat'], $j['target']) . ', for ' . money_formatter($j['pay']) . ".</p><div class='bar'><i style='--v:{$share}%'></i></div><p class='job-go'><a class='btn' href='{$href}'>Get on with it</a>"
            . ($j['kind'] === 'chain' && !$j['swapped'] && $j['stat'] !== 'encounters' ? '</p>' . $post('<button class="plain">Ask for another way of doing it</button>', ['do' => 'swap']) : '</p>');
    }
    echo '</div>';
}
if (empty($by[$open])) {
    $done = $mine[$open]['done'];
    echo "<p class='hush'>" . ($done >= 6 ? 'Everything they had to ask of you is done. They ring now and then with a small job.' : 'Nothing to be done for them just now. They will ring.') . '</p>';
}
echo "<ol class='talk' aria-label='What has been said' tabindex='0'>";
$day = '';
foreach ($msgs as $m) {
    $d = date('Y-m-d', (int)$m['at']);
    if ($d !== $day) {
        $day = $d;
        echo "<li class='day'>" . ($d === date('Y-m-d') ? 'Today' : ($d === date('Y-m-d', strtotime('yesterday')) ? 'Yesterday' : date('l, j F', (int)$m['at']))) . '</li>';
    }
    echo '<li' . ($m['me'] ? " class='me'" : ($m['seen'] ? '' : " class='new'")) . '><p>' . streets_say((string)$m['text'], (int)$ir['location']) . '</p><time>' . date('H:i', (int)$m['at']) . '</time></li>';
}
echo '</ol>';
$f = $p['favour'];
$boon = $boons[$open] ?? 0;
$need = MCC_PHONE_FAVOUR[0];
echo "<section class='owed'><div class='trust' role='img' aria-label='Trust: {$trust}. A favour takes {$need}.'>";
for ($i = 1; $i <= max($need, min($trust, 10)); $i++) {
    echo '<i' . ($i <= $trust ? " class='on'" : '') . '></i>';
}
echo '</div><div><h4>' . e($f['name']) . '</h4><p>' . e($f['does']) . '</p>';
if ($boon > time()) {
    echo "<p class='works'>Working until " . date('H:i', $boon) . '.</p>';
} elseif ($trust >= $need) {
    echo play_form('phone.php', 'phone', '<button>Ask for the favour<small>uses ' . MCC_PHONE_FAVOUR[1] . ' trust</small></button>', ['do' => 'favour', 'who' => $open], '', $token);
} else {
    echo "<p class='works'>A favour takes a trust of {$need}. You have {$trust}. Jobs earn it.</p>";
}
echo '</div></section></section></div>';
$h->endpage();
