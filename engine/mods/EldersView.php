<?php
declare(strict_types=1);

/**
 * LMCodes: what criminal.php shows of the old hands, of what a job left behind, and of a name. The rules are in Elders.php and Wake.php, the rooms are
 * drawn by tools/dev/elder_art.php. criminal.php?see= a trade is a room, see=name is what they call you and all eight of them, see=after is what has turned up.
 */

/** What a way does, for its button: the price first, then what it will do if it goes well. */
function wake_does(array $way, array $me, array $odds): string
{
    $out = [];
    $price = wake_price($way, (int)$me['level']);
    if ($price > 0) {
        $out[] = '<strong>' . money_formatter($price) . '</strong>';
    }
    if ($way['stat'] !== '') {
        $out[] = ($way['stat'] === 'IQ' ? 'IQ' : ucfirst($way['stat'])) . ($odds['stat'] !== 0 ? ' ' . caper_signed($odds['stat']) : '') . ($odds['name'] > 0 ? ', your name ' . caper_signed($odds['name']) : '');
    }
    foreach ($way['fx'] as [$what, $n]) {
        $out[] = match ($what) {
            'heat' => ((int)$n < 0 ? 'less heat' : 'more heat'), 'cash' => 'brings in ' . money_formatter(days_share((float)$n, (int)$me['level'])), 'gone' => 'their chair will be empty for a year, and what they taught you goes with them',
            'mark' => 'moves your chance there by ' . caper_signed((int)$n) . ' for ' . explode('/', $n)[1] . ' days', 'hp' => 'hurts', default => '',
        };
    }
    return ucfirst(implode(', ', array_filter($out)));
}

/** The buttons of a choice. $say makes HTML of a label. */
function wake_buttons(array $ways, array $me, array $row, callable $say): string
{
    $o = '';
    foreach ($ways as $k => $w) {
        $odds = wake_odds($w, $me, $row);
        $does = wake_does($w, $me, $odds);
        $o .= "<button name='way' value='{$k}'" . ((int)$me['money'] < wake_price($w, (int)$me['level']) ? ' disabled' : '') . '><span><b>' . $say($w['label']) . '</b>' . ($does !== '' ? "<small>{$does}</small>" : '') . '</span><em>'
            . ($w['stat'] === '' ? '' : "{$odds['chance']}%<i style='--v:{$odds['chance']}%'></i>") . '</em></button>';
    }
    return $o;
}

/** A line at the top of the crimes: something has turned up. */
function wake_banner(array $row): string
{
    $due = wake_due($row, time());
    if (!$due) {
        return '';
    }
    $w = $due[0];
    return "<a class='turned-up' href='criminal.php?see=after'>" . ui_icon('eye', 22) . '<span><b>' . wake_say(wake_book()[$w['sc']]['title'], $w) . '</b><small>Something from an earlier job. ' . (count($due) > 1 ? count($due) . ' of them are waiting' : ucfirst(time_left($w['by'] - time())) . ' to do something about it') . '</small></span></a>';
}

/** What has turned up, and what can be done about it. */
function wake_page(array $me, array $row, string $said, string $token): string
{
    $due = wake_due($row, time());
    $back = "<p class='elder-back'><a href='criminal.php'>Back to the crimes</a></p>";
    if (!$due) {
        return "<div class='caper'>{$back}{$said}" . ($said === '' ? "<section class='happens'><h4>Nothing has turned up</h4><p>Jobs leave things behind them now and then, and more often when you were seen. When one of them comes looking for you, it will be here.</p></section>" : '') . '</div>';
    }
    $w = $due[0];
    $s = wake_book()[$w['sc']];
    $light = crime_light((int)$me['location']);
    $c = caper_crime((int)$w['c']);
    $place = crime_place((string)($c['cgNAME'] ?? ''), (string)$w['t']);
    $was = $c === null ? 'Something you did' : 'After <b>' . e(text_from_html((string)$c['crimeNAME'])) . '</b>';
    return "<div class='caper' style='{$light['style']}'>{$back}{$said}<div class='street-view'>" . crime_scene($place, $light, crime_tier(caper_level((int)($row['skill'][$w['t']] ?? 0))), '', $s['fig']) . "</div>
<p class='caper-at'><span>{$was}, " . date('l', (int)$w['made']) . "</span><span class='hand'>" . ucfirst(time_left($w['by'] - time())) . " to decide</span></p>
<section class='happens'><h4 tabindex='-1' data-now>" . wake_say($s['title'], $w) . '</h4><p>' . wake_say($s['text'], $w) . '</p></section>'
        . play_form('criminal.php?see=after', 'crime', wake_buttons($s['ways'], $me, $row, fn (string $t): string => wake_say($t, $w)), ['do' => 'after', 'id' => $w['id']], 'ways', $token)
        . "<p class='fine'>If you do nothing, the last one happens by itself." . (($is = wake_called($row)) !== null ? " They call you {$is['name']}, and where that suits what you do it helps." : '') . '</p></div>';
}

/** In the strip of a trade: who there is to learn it from. */
function elder_chip(string $trade, array $row): string
{
    $e = MCC_ELDERS[$trade];
    $at = elder_stand($row, $trade, time());
    $turn = $at['do'] === 'use' || $at['do'] === 'sat' || $at['do'] === 'lesson' ? elder_turn($row, $trade, time()) : null;
    $new = in_array($at['do'], ['meet', 'proved', 'beat'], true) || ($at['do'] === 'lesson' && !$at['miss']) || ($at['do'] === 'use' && $at['job']['n'] >= $at['job']['of']) || ($turn['do'] ?? '') === 'done';
    $say = match (true) {
        $at['do'] === 'far' => 'Somebody to meet at level ' . MCC_ELDER_FROM, $at['do'] === 'full' => 'Teaches this. You follow two already', $at['do'] === 'meet' => 'Would see you now', $at['do'] === 'left' => 'You left', $at['do'] === 'gone' => 'Gone',
        $at['do'] === 'cold' => 'Is not speaking to you', $at['do'] === 'proved' => 'Is waiting to hear', $at['do'] === 'beat' => 'Wants to see you',
        $at['do'] === 'prove', $at['do'] === 'use' && !$new => "{$at['job']['n']} of {$at['job']['of']} done", ($turn['do'] ?? '') === 'done' => 'Owes you for a job', $new => 'Has something to teach you',
        ($turn['do'] ?? '') === 'on' => "{$turn['job']['n']} of {$turn['job']['of']} done this week", ($turn['do'] ?? '') === 'offer' => 'Has a job for the week', default => $at['do'] === 'sat' ? 'Has taught you everything' : 'You follow ' . $e['they'][1],
    };
    return "<a class='elder-chip" . ($new ? ' new' : '') . "' href='criminal.php?see={$trade}'>" . ($at['do'] === 'far' ? ui_icon('user', 26) : elder_face($trade, 36)) . '<span><b>' . ($at['do'] === 'far' ? 'An old hand' : e($e['name'])) . "</b><small>{$say}</small></span></a>";
}

/** A job for one of them, and how far it has got. */
function elder_job(array $job): string
{
    $rule = MCC_ELDER_RULES[$job['rule']];
    $o = '<p class="job"><b>' . ($job['of'] === 1 ? $rule[0] : sprintf($rule[1], $job['of'])) . "</b><span class='notches' role='img' aria-label='" . $job['n'] . " of {$job['of']}'>";
    for ($i = 0; $i < $job['of']; $i++) {
        $o .= $i < $job['n'] ? "<i class='on'></i>" : '<i></i>';
    }
    return $o . '</span></p>';
}

/** What a technique is, for somebody who has it or is about to: what it does and what it costs, at home and elsewhere. */
function elder_what(string $trade, int $n): string
{
    [$kind, , $by] = MCC_ELDERS[$trade]['learn'][$n - 1] + [2 => ''];
    $w = MCC_ELDER_WAYS[$kind];
    $two = fn (string $k, string $of): string => "{$w[$k][0]}% {$of}, or {$w[$k][1]}% in another trade";
    return e($w['says']) . '. ' . match ($kind) {
        'door' => '+' . $w['odds'][0] . ' points on it, or +' . $w['odds'][1] . ' in another trade', 'note', 'more' => 'Pays ' . $two('pay', 'more'), 'tidy' => 'Costs ' . $two('pot', 'of the take'),
        default => match ($by) { 'hp' => 'Costs ' . $two('hp', 'of your health') . ', and most of the take', 'heat' => 'Costs some heat, and most of the take', 'brave' => 'Costs a little more brave', 'keep' => 'You keep ' . $two('keep', 'of it'), default => 'Costs ' . $two('pot', 'of the take') },
    } . '.';
}

/** The room of one of them. */
function elder_page(int $userid, array $me, array $row, string $trade, string $said, string $token): string
{
    $now = time();
    $e = MCC_ELDERS[$trade];
    $w = elder_words($trade);
    $at = elder_stand($row, $trade, $now);
    $m = $row['life']['m'][$trade] ?? null;
    $mine = isset(elder_mine($row)[$trade]);
    $level = (int)$me['level'];
    $name = e($e['name']);
    $they = $e['they'][0];
    $them = $e['they'][1];
    $form = fn (string $act, string $inner, string $class = ''): string => play_form("criminal.php?see={$trade}", 'crime', $inner, ['do' => 'elder', 'act' => $act], $class, $token);
    $pay = function (string $act, string $label, int $percent) use ($form, $level, $me): string {
        $sum = days_share($percent, $level);
        return $form($act, "<button class='btn'" . ((int)$me['money'] < $sum ? ' disabled' : '') . ">{$label} for " . money_formatter($sum) . '</button>') . ((int)$me['money'] < $sum ? "<p class='quiet'>You do not have it on you.</p>" : '');
    };
    $choice = fn (array $s, string $act): string => "<section class='happens'><h4>" . e($s['title']) . '</h4><p>' . e($s['text']) . '</p></section>' . $form($act, wake_buttons($s['ways'], $me, $row, e(...)), 'ways');
    $far = $at['do'] === 'far';
    $gone = $at['do'] === 'gone';

    $o = "<div class='elder'><p class='elder-back'><a href='criminal.php'>Back to the crimes</a><a href='criminal.php?see=name'>All eight of them</a></p>
<figure class='room" . ($far || $gone ? ' dark' : '') . "'><img src='" . ui_file("images/elders/{$trade}.svg") . "' width='960' height='400' alt='" . e($far ? 'Somebody you have not met' : "{$e['name']}. {$e['at']}") . "'><figcaption><h3>{$name}</h3><p>" . e($e['who']) . "</p></figcaption></figure>{$said}<div class='elder-cols'><div>";
    // ---- what there is to do
    if ($mine && $at['do'] !== 'beat') {
        $o .= "<blockquote class='says'>" . e(elder_line($userid, $trade, $m, $now)) . '</blockquote>';
    }
    $what = $trade === 'odd' ? 'all of your trades together' : lcfirst(MCC_CAPER_TRADES[$trade]['name']);
    switch ($at['do']) {
        case 'far':
            $o .= '<p>' . e($w['hear']) . '</p><p>Nobody will take you there until they have heard of you. That is level ' . MCC_ELDER_FROM . " in {$what}. You are at {$at['level']}.</p>";
            break;
        case 'full':
            $two = array_map(fn (string $t): string => "<a href='criminal.php?see={$t}'>" . e(MCC_ELDERS[$t]['name']) . '</a>', array_keys(elder_mine($row)));
            $o .= '<p>' . e($w['hear']) . '</p><p>You follow ' . implode(' and ', $two) . '. Nobody can listen to three people. To be taught here you would have to leave one of them.</p>';
            break;
        case 'left':
            $o .= '<p>' . e($w['left']) . '</p><p>' . ucfirst($they) . ' will hear you out in ' . time_left($at['until'] - $now) . '. It will be the proving job over again, and after that everything you learned here comes back.</p>';
            break;
        case 'gone':
            $o .= "<p>Nobody is there. You know why. In " . time_left($at['until'] - $now) . ' somebody may have forgotten, though it will not be you.</p>';
            break;
        case 'meet':
            $o .= '<p>' . e($w['hear']) . '</p>' . $choice($w['meet'], 'meet');
            $o .= "<p class='fine'>You can follow two of the eight, and this would be your " . (elder_mine($row) ? 'second' : 'first') . '. You can leave whenever you like. What ' . $they . ' taught you sleeps until you are taken back, ' . MCC_ELDER_LEFT . ' days later at the least. Your skill is never touched.</p>';
            break;
        case 'prove':
            $o .= "<section class='happens'><h4>The proving job</h4><p>" . e($w['prove']['text']) . '</p>' . elder_job($at['job']) . '</section>';
            break;
        case 'proved':
            $o .= "<section class='happens'><h4>It is done</h4><p>You did what {$they} asked. Say so.</p></section>" . $form('tell', "<button class='btn'>Tell {$them}</button>");
            break;
        case 'cold':
            $o .= '<p>Put money in an envelope, or do one job in ' . $what . ' that nobody could find a fault with.</p>' . ($at['job'] === null ? $form('work', "<button class='ghost'>Show {$them}</button>")
                : elder_job($at['job']) . ($at['job']['n'] >= $at['job']['of'] ? $form('work', "<button class='btn'>Tell {$them}</button>") : '')) . $pay('amend', 'Leave an envelope', MCC_ELDER_AMENDS);
            break;
        case 'beat':
            $o .= $choice($w[$at['beat']], 'beat');
            break;
        case 'use':
            $o .= "<section class='happens'><h4>Now use it</h4><p>" . e($e['learn'][(int)$m['k'] - 1][1]) . '. Take your time over a crime in any trade, and you will find it among the choices.</p>' . elder_job($at['job']) . '</section>'
                . ($at['job']['n'] >= $at['job']['of'] ? $form('learn', "<button class='btn'>Show {$them}</button>") : '');
            break;
        case 'lesson':
            $miss = $at['miss'];
            $o .= "<section class='happens'><h4>The next thing: " . e($e['learn'][$at['n'] - 1][1]) . '</h4><p>' . elder_what($trade, $at['n']) . '</p>';
            if ($miss) {
                $o .= "<ul class='wants'>" . (isset($miss['level']) ? "<li>Level {$miss['level'][1]} in {$what}. You are at {$miss['level'][0]}</li>" : '') . (isset($miss['regard']) ? '<li>' . ucfirst($they) . ' would have to think more of you</li>' : '')
                    . (isset($miss['days']) ? '<li>' . ($miss['days'][1] - $miss['days'][0] === 1 ? 'One more day' : $miss['days'][1] - $miss['days'][0] . ' more days') . ' for the last one to sink in</li>' : '') . (isset($miss['beat']) && !isset($miss['days']) ? '<li>There is something else on ' . ($they === 'they' ? 'their' : ($they === 'she' ? 'her' : 'his')) . ' mind first</li>' : '') . '</ul></section>';
            } else {
                $o .= '</section>' . $pay('learn', 'Learn it', MCC_ELDER_FEE[$at['n']]);
            }
            break;
        case 'sat':
            $o .= '<p>' . (isset($m['b']['chair']) ? 'There is nothing left to teach you. You come anyway.' : ucfirst($they) . ' has taught you everything there is. There is one thing more, and it is not a technique: level ' . MCC_ELDER_CHAIR[0] . ' in ' . $what . ', and to be thought the world of.') . '</p>';
            break;
    }
    // ---- the week's job
    $turn = $at['do'] === 'beat' ? null : elder_turn($row, $trade, $now);
    if ($turn !== null) {
        $sum = money_formatter(days_share(MCC_ELDER_TURN, $level));
        $o .= "<section class='turn'><h4>This week</h4><p>" . match ($turn['do']) {
            'later' => 'That was this week\'s. There will be another on Monday.', default => e($turn['job']['text']) } . '</p>'
            . match ($turn['do']) {
                'offer' => '<p class="job"><b>' . ($turn['job']['of'] === 1 ? MCC_ELDER_RULES[$turn['job']['rule']][0] : sprintf(MCC_ELDER_RULES[$turn['job']['rule']][1], $turn['job']['of'])) . "</b><span>{$sum}</span></p>" . $form('turn', "<button class='ghost'>I will see to it</button>"),
                'on' => elder_job($turn['job']), 'done' => elder_job($turn['job']) . $form('paid', "<button class='btn'>Collect {$sum}</button>"), default => '' } . '</section>';
    }
    $o .= '</div><div>';
    // ---- who they are to you
    if ($mine) {
        $o .= "<div class='regard'><p>" . elder_regard((int)$m['r']) . "</p><span class='bar' style='--v:{$m['r']}%'><i></i></span></div>";
    }
    if (!$far) {
        $o .= '<p>' . e($w['is']) . "</p><dl class='temper'><div><dt>Likes</dt><dd>" . MCC_ELDER_TEMPER[$e['sees']][0] . "</dd></div><div><dt>Cannot stand</dt><dd>" . MCC_ELDER_TEMPER[$e['spits']][0] . '</dd></div></dl>';
    }
    $k = $mine && $m['s'] !== 'prove' ? (int)$m['k'] : 0;
    $o .= "<h4>What {$they} " . ($they === 'they' ? 'teach' : 'teaches') . "</h4><ol class='learn'>";
    foreach ($e['learn'] as $i => [$kind, $title]) {
        $n = $i + 1;
        $o .= '<li' . ($n <= $k ? " class='known'" : '') . '><b>' . e($title) . '</b>' . ($n <= $k ? '' : '<span>level ' . MCC_ELDER_SKILL[$n] . '</span>') . '<small>' . ($n <= $k ? elder_what($trade, $n) : e(MCC_ELDER_WAYS[$kind]['says']) . '.') . '</small></li>';
    }
    $o .= '</ol>';
    if ($mine) {
        $o .= "<details class='how'><summary>Leave {$them}</summary><p>You would lose the use of what {$they} taught you, and {$they} would not see you for " . MCC_ELDER_LEFT . ' days. After that it is the proving job again, and it all comes back. Your skill in the trade stays as it is.</p>' . $form('leave', "<button class='ghost'>Yes, leave</button>") . '</details>';
    }
    return $o . '</div></div></div>';
}

/** What they call you, the eight of them, and what has happened. */
function wake_card(array $row): string
{
    $is = wake_called($row);
    $all = array_intersect_key($row['life']['name'] ?? [], MCC_WAKE_NAMES);
    arsort($all);
    $for = ['quick' => 'in and out', 'quiet' => 'never seen', 'bold' => 'the front door', 'seen' => 'being seen', 'left' => 'leaving early', 'caught' => 'being caught', 'kind' => 'giving back', 'hard' => 'leaning on people', 'purse' => 'paying for silence', 'true' => 'standing by people', 'sold' => 'selling people'];
    $top = max(1, ...array_values($all) ?: [1]);
    $o = "<div class='elder'><p class='elder-back'><a href='criminal.php'>Back to the crimes</a></p><header class='called g" . ($is['grade'] ?? 0) . "'><p>In the trade they call you</p><h3>" . e(ucfirst($is['name'] ?? 'nothing yet')) . '</h3><p>' . e($is['why'] ?? 'Nobody has noticed you enough to be rude about it. A name comes from what you do, and you do not get to choose it.') . '</p></header>';
    if ($all) {
        $o .= "<ul class='known-for'>";
        foreach (array_slice($all, 0, 5, true) as $t => $n) {
            $o .= '<li><span>' . ucfirst($for[$t]) . "</span><span class='bar' style='--v:" . (int)round($n * 100 / $top) . "%'><i></i></span></li>";
        }
        $o .= '</ul>';
    }
    $o .= "<h4>The old hands</h4><p class='quiet'>Each of them knows one trade to the bottom. You can follow two.</p><ul class='eight'>";
    foreach (MCC_ELDERS as $trade => $e) {
        $m = $row['life']['m'][$trade] ?? null;
        $s = $m['s'] ?? '';
        $far = $s === '' && elder_level($row, $trade) < MCC_ELDER_FROM;
        $o .= "<li class='" . ($far ? 'far' : (isset(elder_mine($row)[$trade]) ? 'mine' : ($s === 'gone' ? 'far' : ''))) . "'><a href='criminal.php?see={$trade}'>" . elder_face($trade, 64) . '<span><b>' . e($e['name']) . '</b><small>' . e(MCC_CAPER_TRADES[$trade]['name']) . '. '
            . match ($s) { '' => $far ? 'Has not heard of you' : 'Would see you', 'prove' => 'Trying you out', 'in' => (isset($m['b']['chair']) ? 'You have the chair' : (int)$m['k'] . ' of 4 learned'), 'cold' => 'Not speaking to you', 'left' => 'You left', default => 'Gone' } . '</small></span></a></li>';
    }
    $o .= '</ul>';
    $log = array_reverse($row['life']['log'] ?? []);
    $lines = '';
    foreach ($log as $l) {
        [$when, $what] = $l;
        if (str_starts_with($what, 'w:')) {
            $s = wake_book()[substr($what, 2)] ?? null;
            $w = $s['ways'][$l[2]] ?? null;
            $say = $w === null ? '' : '<b>' . wake_say($s['title'], ['w' => $l[4], 'p' => $l[5]]) . '.</b> ' . wake_say($l[3] ? $w['good'] : $w['bad'], ['w' => $l[4], 'p' => $l[5]]);
        } else {
            $e = MCC_ELDERS[$l[2]] ?? null;
            $beat = $e === null ? null : elder_words($l[2])[rtrim($what, '0123456789')] ?? null;
            $say = $e === null ? '' : (is_array($beat) ? '<b>' . e($beat['title']) . '.</b> ' . e($e['name'] . '. ' . $beat['ways'][(int)substr($what, -1)]['label']) . '.' : '<b>' . e(elder_name($l[2])) . ' took you on.</b>');
        }
        $lines .= $say === '' ? '' : '<li><time>' . date('j M', (int)$when) . "</time><p>{$say}</p></li>";
    }
    return $o . ($lines !== '' ? "<h4>What came of it</h4><ol class='came-of'>{$lines}</ol>" : '') . '</div>';
}
