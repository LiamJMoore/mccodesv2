<?php
declare(strict_types=1);

/**
 * LMCodes: what con.php puts on the page: the lobby, one mark across a table, the company, the afternoon, and other people's parts.
 * Nothing here says what a tell meant, or what the player has told anybody. If it is wanted, it goes on the cuff.
 */

/** A form of this page. $token is asked for once and used for all of them. */
function con_form(string $inner, array $hidden, string $class = ''): string
{
    static $token = null;
    $token ??= request_csrf_code('con');
    return play_form('con.php', 'con', $inner, $hidden, $class, $token);
}

function con_dollars(float $percent, int $level): string
{
    return money_formatter(con_sum($percent, $level));
}

/** How they feel about you, to look at. */
function con_mood(array $c): string
{
    return $c['doubt'] >= 60 ? 'sore' : ($c['doubt'] >= 36 ? 'worried' : ($c['trust'] >= 40 ? 'good' : 'plain'));
}

/** A step from 0 to one less than there are words. */
function con_step(int $n, int $steps): int
{
    return max(0, min($steps - 1, intdiv($n * $steps, 100)));
}

/** The two or three things that can be read off their face. */
function con_stands(array $c): string
{
    $row = function (string $what, string $list, int $n): string {
        $words = con_words($list);
        $i = con_step($n, count($words));
        return "<li><small>{$what}</small><b>" . souls_e($words[$i]) . '</b>' . con_pips($i, count($words) - 1) . '</li>';
    };
    return "<ul class='con-stands'>" . $row('Likes you', 'trust', $c['trust']) . $row('Doubts you', 'doubt', $c['doubt']) . ($c['state'] === 'sting' ? $row('Wants it', 'pull', (int)$c['data']['s']['pull']) : '') . '</ul>';
}

/** The shirt cuff. */
function con_cuff_box(array $c): string
{
    return "<div class='con-cuff'><label for='con-cuff'>Your cuff</label><textarea id='con-cuff' name='cuff' rows='6' maxlength='" . ($room = con_cuff_room((int)$c['userid'])) . "' placeholder='Father: a judge?' spellcheck='false' aria-describedby='con-cuff-help'>" . e($c['cuff']) . "</textarea><button name='note' value='1'>Write it down</button></div>"
        . "<p class='con-small' id='con-cuff-help'>" . $room . ' letters, and nobody sees it but you. Nothing else here keeps your story for you.</p>';
}

/** Who you are being. */
function con_card(array $c): string
{
    $p = con_persona($c['persona']);
    return "<div class='con-card'><small>You are</small><b>" . souls_e($p['name']) . '</b><p>' . souls_e($p['card']) . '</p></div>';
}

/** What came of the last thing that was said. */
function con_after(array $c): string
{
    $a = $c['data']['after'];
    if ($a === null || ($a['text'] ?? '') === '') {
        return '';
    }
    $mark = ['good' => 'It went in', 'bad' => 'It did not go in'][$a['tone']] ?? '';
    return "<div class='con-after " . e($a['tone']) . "' role='status'>" . ($a['said'] !== '' ? '<p class="you">' . souls_e($a['said']) . '</p>' : '') . '<p>' . souls_e($a['text']) . '</p>' . ($mark !== '' ? "<small>{$mark}.</small>" : '') . (($a['got'] ?? 0) > 0 ? '<b class="got">' . money_formatter((int)$a['got']) . '</b>' : '') . '</div>';
}

// ---- the lobby

function con_view_lobby(int $id, array $open, array $known, array $me, int $level): string
{
    $o = "<div class='con-lobby'><p class='lead'>You pick somebody rich and pleased with themselves, and are somebody else at them for a few days. Then there is one afternoon. They will ask about you, and ask again, and the page will not remind you what you said.</p>";
    $asked = con_asked($id);
    foreach ($asked as $p) {
        $m = con_mark($p['mark'], (int)$p['hat'] === 1);
        $o .= "<a class='con-asked' href='con.php?part=" . (int)$p['con'] . "'>" . con_face($m['key'], 64, $m['hat']) . '<span><b>' . e((string)$p['boss_name']) . ($p['state'] === 'asked' ? ' has a part for you' : ($p['state'] === 'in' ? ' is waiting for you to do your bit' : ' has you in the company')) . '</b><small>' . e(MCC_CON_ROLES[$p['role']]) . ', for ' . souls_e($m['short']) . '</small></span></a>';
    }
    if ($open) {
        $o .= '<h4>In hand</h4><ul class="con-hand">';
        foreach ($open as $c) {
            $m = con_mark($c['mark'], $c['hat'] === 1);
            $today = $c['last_day'] >= date('Y-m-d');
            $say = match (true) { $c['state'] === 'visit' => 'There is somebody on your stairs', $c['state'] === 'sting' => 'You are in the middle of it', $c['data']['now'] !== null => 'Waiting for you to answer', $today => 'Seen today', default => 'Can be seen today' };
            $o .= "<li><a href='con.php?m={$c['id']}'>" . con_face($m['key'], 120, $m['hat'], con_mood($c)) . '<span><b>' . souls_e($m['short']) . '</b><em>' . $say . '</em><small>' . ($c['days'] === 1 ? 'Met once' : "Met {$c['days']} times") . ', as ' . souls_e(con_persona($c['persona'])['name']) . '</small></span></a></li>';
        }
        $o .= '</ul>';
    }
    $o .= '<h4>In town this week</h4>' . (count($open) >= MCC_CON_AT_ONCE ? '<p class="con-small">You have ' . MCC_CON_AT_ONCE . ' on the go, and cannot keep up a third.</p>' : '') . '<ul class="con-marks">';
    foreach (con_lobby($known, array_column($open, null, 'mark')) as $x) {
        $m = con_mark($x['mark'], $x['hat']);
        $k = $x['hat'] ? null : ($known[$x['mark']] ?? null);
        if ($x['why'] === 'busy') {
            continue;
        }
        $in = con_face($m['key'], 220, $m['hat'], 'plain', $x['why'] === 'away') . '<span><b>' . souls_e($m['name']) . '</b>'
            . ($x['why'] === 'away' ? '<small>' . (in_array($k['end'], MCC_CON_HATS, true) ? 'Left town, on account of you.' : 'Not at home to you just now.') . '</small>' : '<span>' . souls_e($m['line']) . '</span><small>' . souls_e($m['at']) . ($k !== null && $k['persona'] !== '' ? '. Remembers you as ' . souls_e(con_persona($k['persona'])['name']) : '') . '.</small>') . '</span>';
        $o .= $x['why'] === 'away' ? "<li class='off'><div>{$in}</div></li>" : "<li><a href='con.php?new=" . con_slug($m) . "'>{$in}</a></li>";
    }
    $o .= '</ul>';
    $o .= "<div class='con-foot'><section><h4>" . souls_e($me['title']) . '</h4><p>' . ($me['next'] !== null ? "{$me['points']} of {$me['next']} points towards the next step. A clean afternoon is " . MCC_CON_POINTS['clean'] . ', one that they never find out about is ' . MCC_CON_POINTS['never'] . '. New people to be, and new plays, come with it.' : 'There is nobody left to impress.') . '</p>'
        . ($me['jobs'] > 0 ? '<p>' . ($me['jobs'] === 1 ? 'One brought off' : "{$me['jobs']} brought off") . '. The best was ' . money_formatter($me['best']) . '.</p>' : '') . '</section>';
    if ($known) {
        uasort($known, fn (array $a, array $b): int => (int)$b['at'] <=> (int)$a['at']);
        $o .= '<section><h4>How it ended</h4><ul class="con-ends">';
        foreach (array_slice($known, 0, 6, true) as $key => $k) {
            $m = con_mark($key);
            if ($m === null) {
                continue;
            }
            $o .= '<li>' . con_face($key, 44) . '<span><b>' . souls_e($m['short']) . '</b><small>' . e(MCC_CON_ENDS[$k['end']] ?? '') . ', ' . time_ago((int)$k['at']) . '</small></span></li>';
            if ($k['end'] === 'never' && ($m['letter'] ?? '') !== '' && !isset($letter)) {
                $letter = $m['letter'];
                $o .= '<li class="letter">' . souls_e($letter) . '</li>';
            }
        }
        $o .= '</ul></section>';
    }
    return $o . '</div></div>';
}

/** Who to be for somebody new. */
function con_view_new(array $m, ?array $k, array $me, int $level, int $energy): string
{
    $only = $k !== null && !$m['hat'] ? $k['persona'] : '';
    $o = "<p class='back-to'><a href='con.php'>The lobby</a></p><div class='con-stage'>" . con_room($m['room'], $m['key'], $m['hat']) . "<div class='con-title'><h3>" . souls_e($m['name']) . '</h3><p>' . souls_e($m['at']) . '</p></div></div>';
    $o .= '<p class="lead">' . souls_e($m['line']) . '</p>';
    $o .= '<h4>' . ($only !== '' ? 'They remember somebody' : 'Who are you going to be?') . '</h4>' . ($only !== '' ? '<p>Whatever you told them the last time, they still believe it.</p>' : '') . "<ul class='con-people'>";
    foreach (con_personas() as $key => $p) {
        if ($only !== '' && $only !== $key) {
            continue;
        }
        $can = $p['rank'] <= $me['rank'];
        $in = '<b>' . souls_e($p['name']) . '</b><small>' . souls_e($p['is']) . '</small><span>' . souls_e($p['line']) . '</span>';
        $o .= $can ? '<li>' . con_form("<button name='as' value='{$key}'>{$in}</button>", ['do' => 'begin', 'who' => con_slug($m)]) . '</li>' : "<li class='off'><div><b>" . souls_e($p['name']) . '</b><small>When you are known as: ' . e(array_values(MCC_CON_RANKS)[$p['rank']]) . '</small></div></li>';
    }
    return $o . "</ul><p class='con-small'>Meeting them takes {$energy} energy. You can see each of them once a day.</p>";
}

// ---- one of them

/** The answers, and the cuff beside them, in one form, so that nothing written on it is lost by answering. */
function con_exchange(array $c, array $u, string $foot = ''): string
{
    $now = $c['data']['now'];
    $sting = $c['state'] === 'sting';
    $level = (int)$u['level'];
    $ways = '';
    foreach ($now['ways'] as $i => $w) {
        $cost = in_array($now['k'], ['event', 'act'], true) ? (float)(con_tags($w[1])['cost'] ?? 0) : 0.0;
        $role = $now['k'] === 'act' ? (con_tags($w[1])['role'] ?? '') : '';
        $a = $role !== '' ? ($c['data']['s']['crew'][$role] ?? null) : null;
        $ways .= "<button name='way' value='{$i}'><span>" . souls_e($w[0]) . '</span>' . ($cost > 0 ? '<small>' . con_dollars($cost, $level) . '</small>' : '') . ($a !== null ? '<small>' . souls_e($a['name']) . '</small>' : '') . '</button>';
    }
    $n = count($sting ? $c['data']['s']['beats'] : $c['data']['day']);
    $at = $c['data']['i'] + 1;
    $head = ['look' => 'What do you watch?', 'lie' => 'What do you say?', 'recall' => 'What was it that you said?', 'quote' => 'Is that what you said?', 'lever' => 'Which of these is for them?', 'fault' => 'What do you do?', 'double' => 'What do you say to that?', 'close' => 'This is it', 'after' => 'How do you leave them?'][$now['k']] ?? ($now['title'] ?? 'What do you do?');
    $talk = "<div class='con-talk'>" . con_after($c) . "<section class='con-now'><p class='con-small'>" . ($sting ? 'The afternoon' : "Day {$c['days']}") . ", {$at} of {$n}</p><p class='said'>" . souls_e($now['text']) . "</p><h4 tabindex='-1' data-now>" . e($head) . "</h4><div class='con-ways'>{$ways}</div></section>{$foot}</div>";
    return con_form("<div class='con-two'>{$talk}<aside>" . con_stands($c) . con_cuff_box($c) . con_card($c) . '</aside></div>', ['do' => $sting ? 'play' : 'say', 'm' => $c['id'], 'seq' => $c['seq']]);
}

function con_view_mark(array $c, array $u, array $me): string
{
    $m = con_mark($c['mark'], $c['hat'] === 1);
    $level = (int)$u['level'];
    $sting = $c['state'] === 'sting';
    $room = $sting ? con_plays()[$c['play']]['room'] : $m['room'];
    $o = "<p class='back-to'><a href='con.php'>The lobby</a></p>";
    if ($c['state'] === 'done' || $c['state'] === 'visit') {
        return $o . con_view_end($c, $m, $u);
    }
    $o .= "<div class='con-stage" . ($sting ? ' high' : '') . "'>" . con_room($room, $m['key'], $m['hat'], con_mood($c), !$sting) . "<div class='con-title'><h3>" . souls_e($sting ? con_plays()[$c['play']]['name'] : $m['name']) . '</h3><p>' . souls_e($sting ? 'With ' . $m['short'] : $m['at']) . '</p></div></div>';
    $hidden = ['m' => $c['id'], 'seq' => $c['seq']];
    if ($sting) {
        $o .= con_exchange($c, $u);
        if ($c['data']['now']['k'] !== 'after' && $c['data']['i'] > 0) {
            $early = con_early($c, $level, $me['rank']);
            $o .= "<div class='con-walk'><p>" . ($early > 0 ? 'There is ' . money_formatter($early) . ' on the table now, and nobody would stop you.' : 'You could still remember a train.') . '</p>' . con_form("<button>Walk away" . ($early > 0 ? ' with ' . money_formatter($early) : '') . '</button>', ['do' => 'walk'] + $hidden) . '</div>';
        }
        return $o . '<p class="con-small">They will wait ' . intdiv(MCC_CON_LATE, 3600) . ' hours for your next word, and then go home.</p>';
    }
    if ($c['data']['now'] !== null) {
        $o .= con_exchange($c, $u);
        if ($c['days'] >= 2) {
            $list = '';
            foreach (array_keys(con_book('marks')) as $k) {
                $list .= "<option value='{$k}'>" . souls_e(con_mark($k)['name']) . '</option>';
            }
            $o .= "<details class='con-know'><summary>\"I know who you are\"</summary><p>If somebody you have had before is sitting there in a hat, you can say so. If they are not, it is a very odd thing to have said.</p>" . con_form("<label for='guess'>You are</label> <select id='guess' name='guess'>{$list}</select> <button>Say it</button>", ['do' => 'unhat'] + $hidden) . '</details>';
        }
        return $o;
    }
    return $o . "<div class='con-two'><div class='con-talk'>" . con_after($c) . con_view_plan($c, $m, $u, $me) . '</div><aside>' . con_stands($c) . con_form(con_cuff_box($c), ['do' => 'cuff'] + $hidden) . con_card($c)
        . con_form('<button class="plain">Leave ' . souls_e($m['short']) . ' be</button>', ['do' => 'drop'] + $hidden, 'con-drop') . '</aside></div>';
}

/** Between meetings: what it is to be, who is in it, and when. */
function con_view_plan(array $c, array $m, array $u, array $me): string
{
    $level = (int)$u['level'];
    $hidden = ['m' => $c['id'], 'seq' => $c['seq']];
    $today = $c['last_day'] >= date('Y-m-d');
    $o = "<section class='con-next'><h4 tabindex='-1' data-now>" . ($today ? 'That is all for today' : 'Go and see ' . souls_e($m['short'])) . '</h4>' . ($today ? '<p>You can see ' . souls_e($m['short']) . ' again tomorrow. Anybody who comes twice in a day wants something.</p>'
        : con_form("<button class='gold'>Sit down with " . souls_e($m['short']) . '</button><small>' . con_energy((int)$u['maxenergy'], MCC_CON_MEET[0]) . ' energy, and ' . con_dollars(MCC_CON_MEET[1], $level) . ' on the bill</small>', ['do' => 'call'] + $hidden, 'con-go')) . '</section>';
    if ($c['play'] === '') {
        if ($c['days'] < 2) {
            return $o . "<p class='con-small'>When you have met twice you can decide what it is going to be.</p>";
        }
        $o .= "<section class='con-plays'><h4>What is it going to be?</h4><ul>";
        foreach (con_plays() as $key => $p) {
            $can = $p['rank'] <= $me['rank'];
            $own = in_array($key, con_persona($c['persona'])['play'], true);
            $o .= '<li' . ($can ? '' : " class='off'") . "><div class='pic'>" . "<svg viewBox='0 0 720 300' preserveAspectRatio='xMidYMid slice' aria-hidden='true' focusable='false'>" . con_backcloth($p['room']) . '</svg></div><div><b>' . souls_e($p['name']) . '</b>';
            $o .= $can ? '<p>' . souls_e($p['line']) . ' ' . souls_e($p['shape']) . '</p><p class="for">' . souls_e($p['suits']) . ($own ? ' It suits who you are.' : '') . '</p>' . con_form('<button>Set it up, ' . con_dollars($p['cost'], $level) . '</button><small>' . (count($p['parts']) === 1 ? 'One part' : count($p['parts']) . ' parts') . ' to fill</small>', ['do' => 'plan', 'play' => $key] + $hidden, 'con-go')
                : '<p>When you are known as: ' . e(array_values(MCC_CON_RANKS)[$p['rank']]) . '.</p>';
            $o .= '</div></li>';
        }
        return $o . '</ul></section>';
    }
    // the company
    $p = con_plays()[$c['play']];
    $parts = con_parts($c['id']);
    $o .= "<section class='con-company'><h4>" . souls_e($p['name']) . '</h4><p>' . souls_e($p['shape']) . '</p><ul>';
    $friends = null;
    $taken = array_column($parts, 'npc');
    foreach ($p['parts'] as $role) {
        $a = $parts[$role] ?? null;
        $o .= '<li><b>' . MCC_CON_ROLES[$role] . '</b><p>' . souls_e($p[$role] ?? '') . '</p>';
        if (con_filled($a)) {
            $who = con_cast()[$a['npc']] ?? null;
            $o .= '<p class="has"><strong>' . souls_e(con_part_name($a)) . '</strong> ' . ($who !== null ? souls_e($who['line']) : ($a['state'] === 'done' ? 'Has been to see them.' : 'Is in, and has not been to see them yet.')) . '</p>' . ($a['said'] !== '' ? '<p class="note">' . souls_e(MCC_CON_NOTICED[$a['look']] ?? '') . ' ' . souls_e($a['said']) . '</p>' : '');
        } else {
            $friends ??= con_company($c['userid']);
            $list = '';
            $cast = con_cast();
            uksort($cast, fn (string $x, string $y): int => con_skill($y, $role, $me) <=> con_skill($x, $role, $me));
            foreach ($cast as $k => $x) {
                $q = con_skill($k, $role, $me);
                $list .= in_array($k, $taken, true) ? '' : "<option value='{$k}'>" . souls_e($x['name']) . ', ' . ($q >= 78 ? 'born to it' : ($q >= 66 ? 'good' : ($q >= 54 ? 'will do' : 'a risk'))) . ', ' . con_dollars($x['cost'], $level) . '</option>';
            }
            if ($a !== null && $a['state'] === 'asked') {
                $o .= '<p class="has">You have asked <strong>' . e((string)$a['username']) . '</strong>, ' . time_ago((int)$a['at']) . '. You can still hire somebody.</p>';
            } elseif ($a !== null && $a['state'] === 'no') {
                $o .= '<p class="has">' . e((string)$a['username']) . ' would rather not.</p>';
            }
            $o .= con_form("<label for='h-{$role}'>Hire</label><select id='h-{$role}' name='npc'>{$list}</select><button>Hire</button>", ['do' => 'hire', 'role' => $role] + $hidden, 'con-pick');
            if ($friends) {
                $o .= con_form("<label for='f-{$role}'>Or ask</label><select id='f-{$role}' name='who'>" . implode('', array_map(fn (int $n, string $s): string => "<option value='{$n}'>" . e($s) . '</option>', array_keys($friends), $friends)) . '</select><button>Ask</button>', ['do' => 'ask', 'role' => $role] + $hidden, 'con-pick');
            }
        }
        $o .= '</li>';
    }
    $o .= '</ul>' . ($friends === [] ? '<p class="con-small">Friends, and people in your gang, can take a part, and are better at it than anybody you can hire.</p>' : '') . '</section>';
    // making ready
    $d = $c['data'];
    $done = $c['prep_day'] === date('Y-m-d');
    $o .= "<section class='con-prep'><h4>Making ready</h4>" . (($d['ready'] ?? '') !== '' ? '<p class="note">' . souls_e($d['ready']) . '</p>' : '') . '<ul>';
    foreach (MCC_CON_PREPS as $key => [$name, $cost, $line]) {
        $o .= "<li><div><b>{$name}</b><small>{$line}</small></div>";
        if (isset($d['prep'][$key])) {
            $o .= '<em>Done</em>';
        } elseif (!$done) {
            $pick = '';
            if ($key === 'square') {
                foreach (con_book('tells')['t']['subs'] as $s) {
                    $pick .= $s['mark'] === '=' ? "<option value='{$s['key']}'>" . souls_e($s['f'][0]) . '</option>' : '';
                }
                $pick = "<select name='who' aria-label='Who they trust'>{$pick}</select>";
            }
            $o .= con_form($pick . '<button>' . con_dollars($cost, $level) . '</button>', ['do' => 'prep', 'what' => $key] + $hidden);
        }
        $o .= '</li>';
    }
    $o .= '</ul><p class="con-small">' . ($done ? 'One thing is ready today. There is always tomorrow.' : 'One thing a day.') . '</p></section>';
    $why = con_unready($c, $parts);
    return $o . "<section class='con-begin'><h4>The afternoon</h4>" . ($why !== null ? '<p>' . souls_e($why) . '</p>' : '<p>Everybody knows what they are doing, or has said so.</p>' . con_form("<button class='gold'>Bring " . souls_e($m['short']) . ' in</button><small>' . con_energy((int)$u['maxenergy'], MCC_CON_STING[0]) . ' energy and ' . con_energy((int)$u['maxbrave'], MCC_CON_STING[1]) . ' brave</small>', ['do' => 'sting'] + $hidden, 'con-go')) . '</section>';
}

const MCC_CON_NOTICED = ['g' => 'What they want, was the errand:', 'f' => 'What frightens them, was the errand:', 't' => 'Who they came with, was the errand:', 'h' => 'What does not add up, was the errand:'];

/** The last page of it. */
function con_view_end(array $c, array $m, array $u): string
{
    $a = $c['data']['after'];
    $end = $c['end'];
    $visit = $c['state'] === 'visit';
    $gone = in_array($end, ['gone', 'cold', 'early'], true);
    $o = "<div class='con-stage'>" . con_room($c['play'] !== '' && $end !== 'gone' ? con_plays()[$c['play']]['room'] : $m['room'], $m['key'], $m['hat'] && !in_array($end, ['known', 'turned'], true), in_array($end, ['never', 'clean', 'known', 'turned'], true) ? 'good' : ($gone ? 'plain' : 'sore'), $c['play'] === '') . "<div class='con-title'><h3>" . e(MCC_CON_ENDS[$end] ?? 'Over') . '</h3><p>' . souls_e($m['name']) . '</p></div></div>';
    $gains = array_filter(['money' => (int)$a['take'], 'exp' => (int)$a['exp'], 'hospital' => (int)($a['hurt'] ?? 0)]);
    $o .= play_outcome($a['tone'] === 'good' ? ($end === 'never' ? 'jackpot' : 'win') : ($a['tone'] === 'bad' ? 'lose' : 'info'), souls_e($m['short']) . ($gone ? ', and nothing said' : ''), souls_e($a['text']) . ((int)$a['shares'] > 0 ? ' The company had ' . money_formatter((int)$a['shares']) . ' of it.' : ''), $gains);
    if ($visit) {
        $odds = con_nerve($c['userid'], $c);
        $half = MCC_CON_SENT;
        $way = fn (string $how, string $label, string $small): string => '<li>' . con_form("<button><b>{$label}</b><small>{$small}</small></button>", ['do' => 'stairs', 'how' => $how, 'm' => $c['id'], 'seq' => $c['seq']]) . '</li>';
        $o .= "<section class='con-stairs'><h4 tabindex='-1' data-now>Somebody has been sent</h4><p>" . souls_e((string)($c['data']['heavy'] ?? '')) . '</p><ul>'
            . $way('pay', 'Give some of it back', money_formatter(intdiv($c['take'] * $half['pay'], 100)) . ', and that is the end of it')
            . $way('window', 'Try the window', MCC_CON_ODDS['window'] . ' in 100. If not, ' . money_formatter(intdiv($c['take'] * $half['hurt'], 100)) . ' and ' . MCC_CON_HURT['window'] . ' minutes in hospital')
            . $way('stand', 'Stand there and talk', $odds . ' in 100, more with company or a bodyguard beside you. If not, ' . money_formatter(intdiv($c['take'] * $half['hurt'], 100)) . ' and ' . MCC_CON_HURT['stand'] . ' minutes in hospital') . '</ul><p class="con-small">They will wait. Nothing more is taken while you are away.</p></section>';
    } else {
        $o .= '<p class="con-small">' . ($end === 'never' ? 'They will be back, and will want to know how you are. Remember who you were.' : (in_array($end, MCC_CON_HATS, true) ? 'They have left town. People come back, in one hat or another.' : 'It takes some time before anybody can be met again.')) . '</p><p><a class="con-link" href="con.php">Who else is in town</a></p>';
    }
    return $o;
}

// ---- a part in somebody else's

function con_view_part(array $p): string
{
    $m = con_mark($p['mark'], (int)$p['hat'] === 1);
    $play = con_plays()[$p['play']];
    $boss = e((string)$p['boss_name']);
    $hid = ['part' => (int)$p['con']];
    $o = "<p class='back-to'><a href='con.php'>The lobby</a></p><div class='con-stage'>" . con_room($m['room'], $m['key'], $m['hat']) . "<div class='con-title'><h3>" . MCC_CON_ROLES[$p['role']] . '</h3><p>' . souls_e($play['name']) . ', with ' . $boss . '</p></div></div>';
    $o .= '<p class="lead">' . souls_e($m['name']) . '. ' . souls_e($m['line']) . '</p><p>Your part: ' . souls_e($play[$p['role']] ?? '') . '</p>';
    if ($p['state'] === 'asked') {
        return $o . '<p>If it comes off you have ' . MCC_CON_SHARE['done'] . ' in the 100 of what is taken, up to ' . MCC_CON_SHARE_CAP . ' in the 100 of an ordinary day of yours, out of the mark\'s pocket. It costs you nothing but one conversation. ' . (con_paid_lately((int)$p['userid']) >= MCC_CON_PAID[0] ? '<b>You have been paid for ' . MCC_CON_PAID[0] . ' in the last ' . MCC_CON_PAID[1] . ' days, so there would be no money in this one.</b>' : 'It is paid ' . MCC_CON_PAID[0] . ' times in ' . MCC_CON_PAID[1] . ' days at most.') . '</p>'
            . "<div class='con-yes'>" . con_form("<button class='gold'>I am in</button>", ['do' => 'part', 'say' => 'yes'] + $hid) . con_form('<button class="plain">I would rather not</button>', ['do' => 'part', 'say' => 'no'] + $hid) . '</div>';
    }
    if ($p['state'] === 'done') {
        return $o . '<p>' . ((int)$p['quality'] >= MCC_CON_ACT['right'] ? souls_e($m['short']) . ' has mentioned you since, twice.' : souls_e($m['short']) . ' could not have told you your name afterwards. It will have to do.') . ' ' . $boss . ' knows what you noticed. The rest is not up to you.</p>';
    }
    $s = con_part_scene($p);
    foreach ($s['tells'] as $t) {
        $o .= '<p>' . souls_e($t) . '</p>';
    }
    $ways = $look = '';
    foreach ($s['ways'] as $i => $w) {
        $ways .= "<button name='way' value='{$i}'><span>" . souls_e($w[0]) . '</span></button>';
    }
    foreach (['g' => 'what they want', 'f' => 'what they are afraid of', 't' => 'who they came with', 'h' => 'what does not add up'] as $k => $w) {
        $look .= "<label><input type='radio' name='look' value='{$k}'" . ($k === 'g' ? ' checked' : '') . "><span>{$w}</span></label>";
    }
    return $o . con_form("<fieldset><legend>Keep an eye, for {$boss}, on</legend><div class='con-look'>{$look}</div></fieldset><h4 tabindex='-1' data-now>You have one line. Which is it?</h4><div class='con-ways'>{$ways}</div>", ['do' => 'part', 'say' => 'play'] + $hid)
        . con_form('<button class="plain">I would rather not</button>', ['do' => 'part', 'say' => 'no'] + $hid, 'con-drop');
}
