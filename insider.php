<?php
declare(strict_types=1);
/**
 * LMCodes: what your job lets you know, and what you do about it. Three rooms: your locker, the big job (?see=big) and the back stairs, where
 * people ask for things (?see=asks). The work is in engine/mods/Insider.php, InsiderJob.php and InsiderAsk.php, the drawings in InsiderArt.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$id = (int)$userid;
$said = '';
$see = in_choice('see', ['big', 'asks'], '', $_GET);
$do = in_choice('do', ['use', 'spot', 'ask', 'unask', 'answer', 'unmask', 'face', 'begin', 'ready', 'plant', 'low', 'speak', 'stop', 'go', 'moment', 'leave', 'sit'], '', $_POST);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($do === '' || !verify_csrf_code('insider', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $said = locker_act($id, $do);
        player_refresh();
    }
    $see = in_choice('see', ['big', 'asks'], '', $_POST);
}

/** How the big job ended, as a card. */
function locker_end(array $e): string
{
    $firm = e($e['firm']);
    $eye = e($e['eye']);
    [$tone, $title, $text] = match ($e['how']) {
        'stay' => ['jackpot', 'Rich, and still employed', "{$eye} shuts the notebook and says that it could have been anybody. You go back to {$firm} on Monday, and are asked to look after the keys."],
        'gone' => ['win', 'Rich, and gone', "Your hook at {$firm} is empty. Somebody in a hurry does not get the best price, but they do get it in the hand. They will not have you back for a month."],
        'sacked' => ['lose', 'Shown the door', "{$eye} has it all in order, with dates. There is not quite enough for a court. There is quite enough for {$firm}." . ($e['money'] > 0 ? ' They found half of it. They did not find the other half.' : '')],
        'court' => ['lose', 'A hand on your shoulder', "It is {$eye}, and it is almost kind." . ($e['case'] ? " You are charged, and out on bail. <a href='court.php'>Your case</a>." : ' You are taken out through the front, past everybody.') . ($e['money'] > 0 ? ' Half of the money is still where you put it.' : '')],
        default => ['info', 'You think better of it', "You put back what can be put back. {$eye} has a notebook with nothing at the end of it, and will keep it."]
    };
    return play_outcome($tone, $title, $text, array_filter(['money' => $e['money'], 'exp' => $e['exp'], 'jail' => $e['jail']]));
}

function locker_act(int $id, string $do): string
{
    $seq = in_int('seq', -1, $_POST);
    $n = in_int('n', -1, $_POST);
    $r = match ($do) {
        'use' => insider_use($id, in_int('k', 0, $_POST), in_str('how', 6, '', $_POST), in_str('with', 6, '', $_POST)),
        'spot' => insider_look_at($id, $n),
        'ask' => insider_ask($id, in_str('trade', 8, '', $_POST), in_str('form', 5, '', $_POST), in_int('pay', -1, $_POST)),
        'unask' => insider_unask($id, $n), 'answer' => insider_answer($id, $n, in_int('k', 0, $_POST)), 'unmask' => insider_unmask($id, $n),
        'face' => insider_face($id, $n, in_str('how', 5, '', $_POST)),
        'begin' => insider_begin($id, $seq), 'ready' => insider_hour($id, $seq, 'ready', $n, in_str('bold', 1, '', $_POST) === '1'),
        'plant' => insider_hour($id, $seq, 'plant', $n, false), 'low' => insider_hour($id, $seq, 'low', 0, false), 'speak' => insider_speak($id, $seq, $n === 1),
        'stop' => insider_stop($id, $seq), 'go' => insider_go($id, $seq), 'moment' => insider_moment($id, $seq, $n), 'leave' => insider_leave($id, $seq), 'sit' => insider_sit($id, $seq)
    };
    if (is_string($r)) {
        return play_outcome('info', 'Not now', e($r));
    }
    $end = isset($r['end']) ? locker_end($r['end']) : '';
    $name = e($r['name'] ?? '');
    $card = match ($do) {
        'use' => locker_used($r),
        'spot' => play_outcome('info', 'You will keep an eye on it', e($r['spot']) . '. What turns up will mostly be from there.'),
        'ask' => play_outcome('info', 'The word is out', money_formatter($r['pay']) . ' is held for whoever brings it. If nobody who works there answers by tomorrow, somebody computer-run will.', ['money' => -$r['pay']]),
        'unask' => play_outcome('info', 'Taken back', 'You have your money again.', ['money' => $r['pay']]),
        'answer' => play_outcome('win', 'Left where they will find it', "You leave {$name}, and there is an envelope where you were told there would be. They do not know who you are.", ['money' => $r['gets']]),
        'unmask' => play_outcome('info', 'Now they know', 'You have told them that it was you.'),
        'face' => match ($r['how']) {
            'pay' => play_outcome('info', 'They take it', "{$name} counts it, and gives you back what is over. That is worse, somehow."),
            'place' => play_outcome('win', 'They start on Monday', "You put your own name to it. Your boss thinks a little less of you, and whatever was being said about you stops, as {$name} will not hear it."),
            default => play_outcome('lose', 'You shut the door', "{$name} stands there for a while. Then they go to the precinct, which is open.")
        },
        'begin' => play_outcome('info', 'You have started looking at doors', e($r['eye']) . ' has started looking at people. That may be nothing to do with you.'),
        'ready' => play_outcome($r['you'] ? 'lose' : 'win', e($r['of']), $r['you'] ? "It is done. It was noticed, and it is laid at your door: {$r['n']} more on you." : 'It is done. It was noticed, and it is laid at somebody else&rsquo;s.'),
        'plant' => $r['won'] ? play_outcome('win', 'It is believed', e($r['text']) . ' ' . MCC_INSIDER_PLANT[1] . ' off you.') : play_outcome('lose', 'It is not believed', e($r['who']) . ' could not have done it, and somebody has asked who could. ' . MCC_INSIDER_PLANT[0] . ' more on you.'),
        'low' => play_outcome('info', 'An honest day', $r['off'] > 0 ? "Nothing to write about. {$r['off']} off you." : 'There was nothing on you to begin with. Still, the work got done.'),
        'speak' => $r['spoke'] ? play_outcome('info', 'You say that they were with you', "{$name} does not say thank you. They find you afterwards, and stand beside you for a while. " . MCC_INSIDER_SPOKE . ' more on you, and somebody who owes you.')
            : play_outcome('lose', 'You look at your hands', "{$name} is walked out past you. {$r['off']} off you. You will have to live with that, and so will they, and they will be back."),
        'moment' => play_outcome($r['won'] ? 'win' : 'lose', e($r['do']), e($r['text']) . (isset($r['home']) ? ' <b>You are home, and it is under the floor.</b>' : '')),
        default => ''
    };
    return $card . $end;
}

/** What came of using a piece. */
function locker_used(array $r): string
{
    $k = $r['piece'];
    return match ($r['how']) {
        'heist' => play_outcome('win', 'The crew listens', "{$r['points']} points on every part of this heist that you lead. If it never happens, you have it back. <a href='heist.php'>To the crew</a>"),
        'score' => play_outcome('win', e($r['prep']) . ', in hand', e($r['does']) . " It cost you nothing but the asking. <a href='score.php'>To the plan</a>"),
        'gang' => play_outcome('win', 'You put it on the table', e($r['strand']) . " for " . e($r['op']) . " is at {$r['now']}%. Nobody asks where you work. <a href='yourgang.php?action=crimes'>The operation</a>"),
        'court' => play_outcome('win', 'It is not what it was', ucfirst(e($r['hit'])) . " still stands in the file against you, on one leg. <a href='court.php'>Your case</a>"),
        'heat' => play_outcome('win', 'They look the other way', "{$r['by']} points of heat off you."),
        'mine' => play_outcome('win', 'That will save some time', e($r['of']) . ' is further on, and nobody noticed a thing.'),
        'sell' => play_outcome($r['seen'] ? 'lose' : 'win', $r['seen'] ? 'Sold, and seen' : 'Sold', $r['seen'] ? 'He whistles. Two people from work look round. They will talk about it.' : e($r['who']) . ' does not write anything down.', ['money' => $r['pay']]),
        'warn' => play_outcome('win', 'You tell the boss', "It is dealt with, quietly, before it happens. Standing up {$r['up']}."),
        'keep' => play_outcome('info', 'You say nothing', "Somebody saw that you saw. They see that you have said nothing. Standing up {$r['up']}, and people will let you see more."),
        default => play_outcome('info', 'Into the stove', e($k['name']) . '. It was only paper, or it is now.')
    };
}

$me = insider_me($id);
if ((int)$ir['job'] > 0 && !$me['employed']) {
    career_of($id);                              // in work since before there were shifts: their row is made on the first look
    $me = insider_me($id);
}
$news = $GLOBALS['mcc_insider_news'] ?? [];                  // what was settled before the button that was pressed
if (insider_behind($me)) {
    $news = insider_arrive($id);
    $me = insider_me($id);
}
foreach ($news['found'] ?? [] as $_) {
    $said .= play_outcome('win', 'Something turned up', 'You were not looking for it. It is in your locker.');
}
if (($news['end'] ?? null) !== null) {
    $said .= locker_end($news['end']);
    $see = 'big';
}
$plan = $me['plan'];
$token = request_csrf_code('insider');
$press = fn (string $label, array $hidden, string $class = 'ghost', string $inner = ''): string => play_form('insider.php', 'insider', $inner . "<button class='{$class}'>{$label}</button>", $hidden + ['see' => $see], '', $token);
$step = $press;
$now = time();
$level = $me['level'];
$held = insider_held($id);
$tabs = '';
foreach (['' => ['Your locker', count($held)], 'big' => ['The big one', $plan ? ['prep' => 'on', 'night' => 'tonight', 'after' => 'done'][$plan['step']] : ''], 'asks' => ['The back stairs', '']] as $k => [$word, $n]) {
    $tabs .= "<a href='insider.php" . ($k !== '' ? "?see={$k}" : '') . "'" . ($see === $k ? " aria-current='page'" : '') . ">{$word}" . ($n !== '' && $n !== 0 ? " <small>{$n}</small>" : '') . '</a>';
}
echo "<h3>The insider</h3>{$said}<nav class='rooms' aria-label='Rooms'>{$tabs}</nav>";
$door = $see === '' ? insider_door($id) : null;
if ($door !== null) {
    $p = ['do' => 'face', 'n' => $door['id']];
    echo "<section class='caller'>" . art_face_img(MCC_CAREER_FACES + $door['face'], 120) . "<div><h4>{$door['name']} is at the door</h4><p>" . e($door['say']) . '</p><p class="quiet">' . e($door['line']) . "</p><div class='acts'>"
        . $press('Give them ' . money_formatter(insider_door_price($level)), $p + ['how' => 'pay']) . ($me['employed'] && $me['standing'] >= 15 ? $press('Get them a place where you work', $p + ['how' => 'place']) : '') . $press('Shut the door', $p + ['how' => 'shut'], 'danger')
        . "</div><p class='quiet'>A word with your boss costs 15 standing and ends the talk about you. A shut door is 12 points of heat.</p></div></section>";
}

// ---- your locker
if ($see === '') {
    echo "<section class='wall'>" . insider_lockers(array_column($held, 'form'), $me['firm'], (bool)$plan) . '</section>';
    if (!$held) {
        echo $me['employed'] || $me['f'] !== '' ? "<p class='bare'>There is nothing in it but your lunch. Work a shift, and keep your eyes open.</p>"
            : "<p class='bare'>It is somebody else&rsquo;s. Everybody who works in this city knows something that you do not.</p><p class='lede'><a class='btn' href='job.php'>Get a job</a> Or pay somebody who has one, on <a href='insider.php?see=asks'>the back stairs</a>.</p>";
    } else {
        $at = insider_chances($id, $me['gang']);
        echo "<ul class='pieces'>";
        $first = true;
        foreach ($held as $k) {
            $uses = insider_uses($k, $me, $at);
            $f = MCC_INSIDER_FORMS[$k['form']];
            $half = $k['small'] ? .5 : 1;
            $turn = intdiv((int)(MCC_INSIDER_TURN * $half), 10);
            $words = [
                'heist' => ['Tell your crew', insider_heist_points($k) . ' points on every part of the heist that you lead'], 'score' => ['Work it into your score', $f['prep'] !== '' ? MCC_SCORE_PREP[$f['prep']][0] . ', in hand, for nothing' : ''],
                'gang' => ['Take it to your gang', "Worth {$turn} turns at " . lcfirst(MCC_SYN_PREP[$f['strand']][0]) . '. One such thing for each operation'], 'court' => ['Take it to your lawyer', 'The heaviest thing in the file against you is shaken'],
                'heat' => ['Have them look away', (int)(MCC_INSIDER_COOL * $half) . ' points of heat off you'],
                'mine' => ['Use it on the big one', ($k['small'] ? 'One step' : 'Two steps') . ' and no trace. One such thing for each job'],
            ];
            $list = $not = '';
            foreach ($uses as $how => $why) {
                if ($how === 'mine' && $why === null) {
                    foreach (insider_book()[$plan['trade']]['job'][2] as $i => $t) {
                        $list .= $plan['pips'][$i] < MCC_INSIDER_TOP ? '<li>' . $press('<b>Use it on the big one</b><span>' . e($t[0]) . ', ' . ($k['small'] ? 'one step' : 'two steps') . ' and no trace. One such thing for each job</span>', ['do' => 'use', 'k' => $k['id'], 'how' => 'mine', 'with' => $i], 'use') . '</li>' : '';
                    }
                } elseif ($why === null) {
                    $list .= '<li>' . $press("<b>{$words[$how][0]}</b><span>{$words[$how][1]}</span>", ['do' => 'use', 'k' => $k['id'], 'how' => $how], 'use') . '</li>';
                } else {
                    $not .= "<li><b>{$words[$how][0]}</b> {$words[$how][1]}. <em>" . e($why) . '</em></li>';
                }
            }
            $sell = '';
            if (!$k['bought']) {
                foreach (MCC_INSIDER_BUYERS as $b => [$who, $face, , $talk, $seen]) {
                    $sell .= '<li>' . $press(art_face_img(MCC_CAREER_FACES + $face, 44) . "<b>{$who}: " . money_formatter(insider_price($k, $b, $level, (int)($me['folk'][$b] ?? 0))) . '</b><span>' . (insider_wants($b) === $k['form'] ? 'After one of these today. ' : '') . ($seen > 0 ? "{$seen} in 100 that you are seen together." : ($talk > 9 ? 'People at work will talk.' : 'Discreet.')) . '</span>', ['do' => 'use', 'k' => $k['id'], 'how' => 'sell', 'with' => $b], 'use face') . '</li>';
                }
                if ($me['employed'] && $me['trade'] === $k['trade']) {
                    $list .= '<li>' . $press('<b>Tell the boss</b><span>Standing up ' . MCC_INSIDER_WARN[0] . ', and less talk about you</span>', ['do' => 'use', 'k' => $k['id'], 'how' => 'warn'], 'use') . '</li><li>'
                        . $press('<b>Say nothing</b><span>Standing up ' . MCC_INSIDER_KEEP[0] . ', and the next thing turns up sooner</span>', ['do' => 'use', 'k' => $k['id'], 'how' => 'keep'], 'use') . '</li>';
                }
            }
            echo "<li><details" . ($first ? ' open' : '') . '><summary>' . insider_thing_svg($k['form']) . '<div><h4>' . e($k['name']) . '</h4><p>' . e($k['text']) . "</p><small>{$f['name']}" . ($k['bought'] ? ', left for you by somebody' : ($k['small'] ? ', from ' . e($me['company'] !== '' ? $me['company'] : 'a company') . ', worth half' : '')) . '. Good for ' . time_left($k['until'] - $now) . '.</small></div></summary>'
                . ($list !== '' ? "<h5>Use it once</h5><ul class='uses'>{$list}</ul>" : '') . ($sell !== '' ? "<h5>Or sell it</h5><ul class='uses'>{$sell}</ul>" : '') . ($not !== '' ? "<h5>Not now</h5><ul class='not'>{$not}</ul>" : '')
                . ($k['bought'] ? "<div class='acts'>" . $press('Burn it', ['do' => 'use', 'k' => $k['id'], 'how' => 'drop']) . '</div>' : '') . '</details></li>';
            $first = false;
        }
        echo '</ul>';
    }
    if ($me['employed']) {
        $per = (int)round(MCC_INSIDER_SHIFT[0] + MCC_INSIDER_SHIFT[1] * $me['standing']);
        $need = max(1, (int)ceil((100 - $me['points']) / $per));
        $spots = '';
        foreach (insider_book()[$me['trade']]['spots'] as $i => [$name, $what]) {
            $spots .= '<li>' . $press('<b>' . e($name) . '</b><span>' . e($what) . '</span>' . ($i === $me['eye'] ? '<small>You are watching this</small>' : ''), ['do' => 'spot', 'n' => $i], 'spot' . ($i === $me['eye'] ? ' on' : '')) . '</li>';
        }
        $full = count(array_filter($held, fn (array $k): bool => $k['bought'] === 0)) >= MCC_INSIDER_LOCKER;
        echo "<section class='eyes'><h4>Where you keep your eyes at " . e($me['firm']) . '</h4><p>' . ($full ? 'Your locker is full. Nothing more turns up until something has gone.' : 'Something will turn up ' . ($need === 1 ? 'with your next shift' : "in about {$need} shifts") . ', three times in four from here. The better your standing, the sooner.')
            . "</p><ul class='spots'>{$spots}</ul>" . ($me['talk'] >= 15 ? "<p class='talk'>There is talk about you at work. It dies down as you turn up, and it is where any detective would start.</p>" : '') . "<p><a class='btn' href='job.php'>To work</a></p></section>";
    } elseif ($me['f'] !== '') {
        echo "<p class='lede'>A day at " . e($me['company']) . " shows you a little. A <a href='job.php'>job of your own</a> would show you more, and what it shows you is worth twice as much.</p>";
    }
    $past = '';
    $did = ['heist' => 'Told to a crew', 'score' => 'Worked into a score', 'gang' => 'Given to your gang', 'court' => 'Shown to a court', 'heat' => 'Used on the law', 'mine' => 'Used on the big one', 'sell' => 'Sold', 'warn' => 'Told to the boss', 'keep' => 'Never mentioned', 'drop' => 'Burnt'];
    foreach (insider_past($id) as $r) {
        $past .= isset($did[$r['how']]) && ($p = insider_piece($r['what'])) !== null ? '<li><span>' . e($p['name']) . "</span><b>{$did[$r['how']]}</b></li>" : '';
    }
    echo $past !== '' ? "<section class='was'><h4>What you did with the others</h4><ul>{$past}</ul></section>" : '';
}

// ---- the big one
if ($see === 'big' && !$plan) {
    $why = insider_unready($me);
    if ($me['employed']) {
        $b = insider_book()[$me['trade']];
        $haul = insider_haul($level);
        echo "<section class='target'><div class='view'>" . career_view($me['trade']) . '</div><div class="sheet"><h4>' . e($b['job'][0]) . '</h4><p class="big">' . e($b['job'][1]) . '</p><p><b>' . money_formatter($haul) . "</b> if it all goes quietly. Eight to twelve shifts to get ready, one night, and then three shifts of looking surprised.</p>"
            . ($why === null ? $step('Start getting ready', ['do' => 'begin', 'seq' => $me['seq']], 'big') : "<p class='why'>" . e($why) . '</p>') . '</div></section>';
        echo "<section class='eye'>" . art_face_img(MCC_CAREER_FACES + $b['eye'][1], 150) . '<div><h4>' . e($b['eye'][0]) . '</h4><p>' . e($b['eye'][3]) . '</p><p><b>' . MCC_INSIDER_METHODS[$b['eye'][2]][0] . '.</b> ' . MCC_INSIDER_METHODS[$b['eye'][2]][1] . '</p></div></section>';
    } else {
        echo "<p class='bare'>" . e((string)$why) . "</p><p class='lede'><a class='btn' href='job.php'>Get a job</a> Every one of the nine trades has something in the building that it would rather not talk about.</p>";
    }
    $rows = '';
    foreach (insider_ends($id) as $r) {
        $rows .= '<li><span>' . e((string)($r['jNAME'] ?? 'A place that has closed')) . ', ' . date('j M', (int)$r['at']) . '</span><b>' . MCC_INSIDER_ENDS[$r['how']] . ((int)$r['took'] > 0 ? ', ' . money_formatter((int)$r['took']) : '') . '</b></li>';
    }
    echo $rows !== '' ? "<section class='was'><h4>Before this</h4><ul>{$rows}</ul></section>" : '';
} elseif ($see === 'big') {
    $b = insider_book()[$plan['trade']];
    $seq = ['seq' => $me['seq']];
    $method = $b['eye'][2];
    $folk = insider_folk('men');
    $faces = MCC_CAREER_FACES;
    // the cards in the rack: yours first, and what is written on each
    $marks = function (int $n): string {
        $out = '';
        for ($i = 1; $i <= 10; $i++) {
            $out .= '<i' . ($n >= $i * 10 - 5 ? " class='on'" : '') . '></i>';
        }
        return "<span class='marks' aria-hidden='true'>{$out}</span>";
    };
    $cards = "<li class='card you'>" . art_face_img($id, 72) . "<b>You</b><span class='n'>{$plan['you']} of 100</span>" . $marks($plan['you']) . '</li>';
    foreach ($plan['men'] as $i => [$m, $n, $out]) {
        $cards .= "<li class='card" . ($out ? ' out' : '') . "'>" . art_face_img($faces + $folk[$m][1], 72) . '<b>' . e($folk[$m][0]) . "</b><span class='n'>" . ($out ? 'Taken' : "{$n} of 100") . '</span>' . ($out ? '' : $marks($n)) . '<p>' . e($folk[$m][2]) . '</p></li>';
    }
    if ($plan['step'] === 'night') {
        $i = $plan['moment'];
        [$text, $quiet, $greedy] = $b['job'][3][$i];
        $ways = '';
        foreach ([$quiet, $greedy] as $w => $way) {
            [$get, $less] = insider_part($i, $w);
            $c = insider_chance($plan, $i, $w);
            $ways .= $step('<b>' . e($way[0]) . "</b><span class='odds'>{$c}%</span><span>" . money_formatter((int)(insider_haul($level) * $get / 100)) . ' if it works, ' . money_formatter((int)(insider_haul($level) * $less / 100)) . ' if it does not</span>', ['do' => 'moment', 'n' => $w] + $seq, 'way');
        }
        $lamps = '';
        for ($j = 0; $j < 3; $j++) {
            $lamps .= "<li" . (isset($plan['night'][$j]) ? " class='" . ($plan['night'][$j][1] ? 'ok' : 'bad') . "'" : ($j === $i ? " class='now'" : '')) . '>' . ['Going in', 'The money', 'Getting out'][$j] . (isset($plan['night'][$j]) ? ($plan['night'][$j][1] ? ': clean' : ': heard') : '') . '</li>';
        }
        echo "<section class='night'>" . career_view($plan['trade']) . "<div class='dark'><ol class='lamps'>{$lamps}</ol><p class='what'>" . e($text) . "</p><div class='ways'>{$ways}</div><p class='quiet'>" . ($plan['slips'] > 0 ? 'You have been heard once. Again, and it is a hand on your shoulder.' : 'One slip is a noise. Two are a hand on your shoulder.') . ' In the bag so far: ' . money_formatter((int)(insider_haul($level) * $plan['took'] / 100)) . '.</p></div></section>';
        $h->endpage();
        exit;
    }
    $prep = $plan['step'] === 'prep';
    if ($plan['ask'] !== null) {
        $m = $folk[$plan['men'][$plan['ask']][0]];
        echo "<section class='caller'>" . art_face_img($faces + $m[1], 120) . '<div><h4>They are going to take ' . e($m[0]) . '</h4><p>' . e($b['eye'][0]) . ' has asked everybody to wait where they are. ' . e($m[0]) . " is looking round for a face. Yours is the nearest.</p><p class='quiet'>" . e($m[2]) . "</p><div class='acts'>"
            . $step('Say that they were with you', ['do' => 'speak', 'n' => 1] + $seq, 'big') . $step('Say nothing', ['do' => 'speak', 'n' => 0] + $seq, 'danger') . '</div><p class="quiet">Speaking up puts ' . MCC_INSIDER_SPOKE . ' more on you, clears them, and they will stand by you after. Saying nothing takes ' . MCC_INSIDER_LET . ' off you. They lose the job, and they will want a word one day.</p></div></section>';
    }
    echo "<section class='rack'><div class='eye'>" . art_face_img($faces + $b['eye'][1], 150) . '<div><h4>' . e($b['eye'][0]) . '</h4><p><b>' . MCC_INSIDER_METHODS[$method][0] . '.</b> ' . MCC_INSIDER_METHODS[$method][1] . '</p>' . ($plan['before'] > 0 ? '<p>Remembers you from the last time.</p>' : '') . "</div></div><ul class='cards'>{$cards}</ul></section>";
    $free = $plan['hours'] > 0 && $plan['ask'] === null && $me['jail'] + $me['hospital'] === 0;
    $dis = $free ? '' : ' disabled';
    $cost = insider_energy($me);
    if ($prep) {
        $rows = '';
        foreach ($b['job'][2] as $i => [$what, $soft, $hard]) {
            $sort = insider_leaves($method, $i);
            $pips = str_repeat("<i class='on'></i>", $plan['pips'][$i]) . str_repeat('<i></i>', MCC_INSIDER_TOP - $plan['pips'][$i]);
            $two = '';
            foreach ([$soft, $hard] as $bold => $way) {
                [$w, $odds] = MCC_INSIDER_TRACE[$bold];
                $two .= $step('<b>' . e($way) . '</b><span>' . ($bold ? 'Two steps' : 'One step') . '. Leaves ' . insider_weight($w, $sort, $method) . ', and ' . insider_blame($plan, $odds) . ' in 100 that it is on you</span>', ['do' => 'ready', 'n' => $i, 'bold' => $bold] + $seq, 'way');
            }
            $two = $free ? $two : str_replace('<button ', '<button disabled ', $two);
            $rows .= '<li><h5>' . e($what) . "</h5><span class='pips' role='img' aria-label='{$plan['pips'][$i]} of " . MCC_INSIDER_TOP . "'>{$pips}</span>" . ($sort === $method ? '<small class="hot">Just what ' . e($b['eye'][0]) . ' looks for</small>' : '') . ($plan['pips'][$i] < MCC_INSIDER_TOP ? "<div class='ways'>{$two}</div>" : '<p class="quiet">As ready as it will ever be.</p>') . '</li>';
        }
        echo "<section class='ready'><h4>" . e($b['job'][0]) . '</h4><p>' . ($plan['hours'] > 0 ? 'You have ' . ($plan['hours'] === 1 ? 'one quiet hour' : 'two quiet hours') . " to use. Each takes {$cost} energy." : 'No quiet hour left. The next comes with your <a href="job.php">next shift</a>.') . "</p><ol class='three'>{$rows}</ol>";
        $go = insider_can_go($plan);
        $odds = array_map(fn (int $i): string => insider_chance($plan, $i, 0) . '%', [0, 1, 2]);
        echo "<div class='go'><p>" . ($go ? 'It could be tonight. As things stand, the quiet way: ' . implode(', ', $odds) . '. Two slips and you are caught.' : 'To go, each of the three needs a start, and all of them together ' . MCC_INSIDER_READY . ' steps. You have ' . array_sum($plan['pips']) . '.') . '</p>'
            . ($go && $plan['ask'] === null ? $step('Tonight. It takes ' . insider_brave($me) . ' brave', ['do' => 'go'] + $seq, 'big') : '') . '</div></section>';
    } else {
        $named = insider_named($plan);
        $worth = fn (int $p): string => money_formatter((int)round(insider_haul($level) * $plan['took'] / 100 * $p / 100, -1));
        echo "<section class='ready'><h4>Looking surprised</h4><p>It is under the floor. " . ($plan['left'] > 0 ? 'Turn up for ' . ($plan['left'] === 1 ? 'one more shift' : "{$plan['left']} more shifts") . ', and then ' . e($b['eye'][0]) . ' will say a name.' : e($b['eye'][0]) . ' has asked you to come in and sit down.') . "</p><div class='go'><p>As things stand it is <b>{$named} in 100</b> that the name is yours. If it is not, you keep {$worth(100)} and the job. If it is, you keep half of the money and not the job, and from " . MCC_INSIDER_COURT . " on you it is a court.</p>"
            . ($plan['ask'] !== null ? '' : ($plan['left'] === 0 ? $step('Go in and sit down', ['do' => 'sit'] + $seq, 'big') : "<a class='btn' href='job.php'>To work</a>") . $step("Leave now, with {$worth(MCC_INSIDER_GONE)}", ['do' => 'leave'] + $seq)) . '</div></section>';
    }
    $lead = '';
    foreach ($plan['men'] as $i => [$m, , $out]) {
        $lead .= $out ? '' : '<li>' . $step('<b>' . e($folk[$m][0]) . '</b>', ['do' => 'plant', 'n' => $i] + $seq, 'ghost') . '</li>';
    }
    $lead = $free ? $lead : str_replace('<button ', '<button disabled ', $lead);
    echo "<section class='or'><div><h4>Lead them elsewhere</h4><p>Put something in somebody&rsquo;s way. It is believed " . insider_plant_odds($method) . ' times in 100: ' . MCC_INSIDER_PLANT[0] . ' on them and ' . MCC_INSIDER_PLANT[1] . ' off you. If not, ' . MCC_INSIDER_PLANT[0] . ' on you. At ' . MCC_INSIDER_TAKEN . " they are taken for it.</p><ul class='names'>{$lead}</ul></div>"
        . '<div><h4>Lie low</h4><p>Spend the hour on your work. ' . MCC_INSIDER_LOW . " off you, and it takes no energy.</p><div class='acts'>" . str_replace('<button ', "<button{$dis} ", $step('Do your job', ['do' => 'low'] + $seq)) . ($prep ? $step('Give it up', ['do' => 'stop'] + $seq, 'danger') : '') . '</div></div></section>';
    $log = '';
    foreach ($plan['log'] as [$at, $text, $n]) {
        $log .= '<li' . ($n !== 0 ? " class='me'" : '') . '><span>' . e($text) . '</span>' . ($n !== 0 ? '<b>' . ($n > 0 ? "+{$n}" : '&minus;' . -$n) . '</b>' : '') . '</li>';
    }
    echo "<section class='book'><h4>What " . e($b['eye'][0]) . ' has written down</h4>' . ($log !== '' ? "<ul>{$log}</ul>" : '<p>The date, and a line under it.</p>') . '</section>';
}

// ---- the back stairs
if ($see === 'asks') {
    $trade = $me['employed'] ? $me['trade'] : '';
    $mine = '';
    foreach (insider_asked($id) as $a) {
        $what = MCC_INSIDER_FORMS[$a['form']]['name'] . ' from ' . lcfirst(MCC_CAREERS[$a['trade']]['name']);
        $mine .= '<li><div><b>' . $what . '</b><span>' . ($a['state'] === 'open' ? money_formatter((int)$a['pay']) . ' held. No answer yet' : ($a['name'] !== null ? 'Answered by ' . plate_name((int)$a['who'], $a['name']) : ((int)$a['who'] === 0 ? 'Answered, by somebody computer-run' : 'Answered. They have not said who they are'))) . '</span></div>'
            . ($a['state'] === 'open' ? $press('Take it back', ['do' => 'unask', 'n' => (int)$a['id']]) : '') . '</li>';
    }
    foreach (insider_answered($id) as $a) {
        $mine .= '<li><div><b>You answered one, for ' . lcfirst(MCC_INSIDER_FORMS[$a['form']]['name']) . '</b><span>' . notify_ago((int)$a['got']) . '. ' . ((int)$a['shown'] === 1 ? 'They know that it was you' : 'They do not know that it was you') . '</span></div>' . ((int)$a['shown'] === 0 ? $press('Say who you are', ['do' => 'unmask', 'n' => (int)$a['id']]) : '') . '</li>';
    }
    $notes = '';
    foreach (insider_board($id, $trade) as $a) {
        $fits = array_values(array_filter($held, fn (array $k): bool => $k['bought'] === 0 && $k['trade'] === $a['trade'] && $k['form'] === $a['form']))[0] ?? null;
        $sum = insider_fetches((int)$a['pay'], $level);
        $notes .= '<li>' . insider_thing_svg($a['form']) . '<div><b>Wanted: ' . lcfirst(MCC_INSIDER_FORMS[$a['form']]['name']) . '</b><span>From somebody in ' . lcfirst(MCC_CAREERS[$a['trade']]['name']) . '</span><small>' . money_formatter($sum['gets']) . ' to you, already paid in</small></div>'
            . ($fits !== null ? $press('Leave them &ldquo;' . e($fits['name']) . '&rdquo;', ['do' => 'answer', 'n' => (int)$a['id'], 'k' => $fits['id']]) : '<em>' . ($a['trade'] === $trade ? 'You work there. You have nothing like it yet.' : 'You do not work there.') . '</em>') . '</li>';
    }
    $ask = '';
    $kinds = '';
    foreach (MCC_CAREERS as $k => $c) {
        $ask .= $k === $trade ? '' : "<option value='{$k}'>{$c['name']}</option>";
    }
    foreach (MCC_INSIDER_FORMS as $k => $f) {
        $good = array_filter([$f['heist'] > 0 ? 'a heist' : '', $f['prep'] !== '' ? 'a score' : '', 'your gang', $f['court'] ? 'a trial' : '', $f['heat'] ? 'the law' : '']);
        $kinds .= "<label><input type='radio' name='form' value='{$k}' required /><span>" . insider_thing_svg($k) . "<b>{$f['name']}</b><small>For " . implode(', ', $good) . '</small></span></label>';
    }
    $pays = '';
    foreach (MCC_INSIDER_ASK_PAYS as $i => $p) {
        $pays .= "<label><input type='radio' name='pay' value='{$i}'" . ($i === 1 ? ' checked' : '') . ' /><span>' . money_formatter(days_share($p, $level)) . '</span></label>';
    }
    echo "<section class='stairs'><div class='notes'><h4>Pinned up</h4><p>Nobody signs these, and nobody signs an answer.</p>" . ($notes !== '' ? "<ul>{$notes}</ul>" : "<p class='bare'>A drawing pin, and the shape of a note.</p>") . '</div><div class="own">' . ($mine !== '' ? "<h4>Yours</h4><ul class='mine'>{$mine}</ul>" : '')
        . '<h4>Ask for something</h4><p>For what somebody else&rsquo;s job knows. You pay now, and it is held. If nobody answers in ' . intdiv(MCC_INSIDER_NPC_AFTER, 3600) . ' hours, somebody computer-run does.</p>'
        . ($level < MCC_INSIDER_ASK_LEVEL ? "<p class='why'>From level " . MCC_INSIDER_ASK_LEVEL . '.</p>' : $press('Pin it up', ['do' => 'ask'], 'big', "<label class='pick'>From somebody in <select name='trade'>{$ask}</select></label><fieldset class='kinds'><legend>What you need</legend>{$kinds}</fieldset><fieldset class='pays'><legend>What it is worth to you</legend>{$pays}</fieldset>"))
        . "<p class='quiet'>What you are brought keeps for five days at most and can be used, not sold. Whoever answers gets no more than " . MCC_INSIDER_PAY_MOST . '% of a day&rsquo;s work of their own, and the rest comes back to you.</p></div></section>';
}
$h->endpage();
