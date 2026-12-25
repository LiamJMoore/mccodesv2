<?php
declare(strict_types=1);
/**
 * LMCodes: the corner. A stable of fighters: the gym, the calendar, the ladder, who is about to be signed, and the bout itself.
 * The rules are in engine/mods/Corner.php, the ring in CornerRing.php, the drawings in CornerArt.php. This page asks and shows.
 */
$macropage = 'corner.php';
global $db, $ir, $userid, $h;
require_once('globals.php');
$uid = (int)$userid;
corner_tick();
$settled = corner_settle($uid);
$said = '';
$show = in_choice('do', ['stable', 'nights', 'ranks', 'find'], 'stable', $_GET);
$fid = in_int('f', 0, $_GET);
$bid = in_int('bout', 0, $_GET);
$played = false;                          // a round was fought just now, and is waiting to be told

if (isset($_POST['act'])) {
    $act = in_choice('act', ['sign', 'focus', 'pads', 'supper', 'hang', 'book', 'note', 'fix', 'pull', 'ask', 'answer', 'bet', 'bell', 'enter', 'door'], '', $_POST);
    $id = in_int('id', 0, $_POST);
    $why = null;
    $title = '';
    $html = '';
    $gains = [];
    $tone = 'win';
    if (!verify_csrf_code('corner', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        corner_home($uid, true);
        switch ($act) {
            case 'sign':
                $new = $cost = 0;
                $why = corner_sign_up($uid, in_str('who', 8, '', $_POST), $new, $cost);
                if ($why === null) {
                    $fid = $new;
                    [$title, $html, $gains] = ['Signed', 'You shook on it, and then found a pen. Say how they are to train, and find them a fight.', ['money' => -$cost]];
                }
                break;
            case 'focus':
                $to = in_str('focus', 8, '', $_POST);
                $why = corner_routine($uid, $id, $to);
                [$title, $html, $tone] = ['That is the routine', (MCC_CORNER_CAMP[$to]['line'] ?? '') . '.', 'info'];
                break;
            case 'pads':
                $got = 0.0;
                $cost = 0;
                $stat = in_str('stat', 8, '', $_POST);
                $why = corner_pads($uid, $id, $stat, $got, $cost);
                [$title, $html, $gains] = ['Eight rounds on the pads', (MCC_RING_STATS[$stat] ?? '') . ' is up by ' . number_format($got / 10, 1) . '. You will feel it in your wrists.', ['energy' => -$cost]];
                break;
            case 'supper':
                $cost = 0;
                $why = corner_supper($uid, $id, $cost);
                [$title, $html, $gains] = ['Steak, and a second steak', 'Better spirits, and the best part of a pound.', ['money' => -$cost]];
                break;
            case 'hang':
                $as = in_str('as', 8, '', $_POST);
                $why = corner_hang_up($uid, $id, $as);
                [$title, $html, $tone] = ['The gloves are on the nail', ['trainer' => 'They will train the others. They know what it is for.', 'door' => 'They are on your door now. Fewer people feel like trying it.'][$as] ?? 'They went home, and took the long way round.', 'info'];
                $fid = $why === null ? 0 : $id;
                break;
            case 'book':
                [$card, $slot] = array_map('intval', explode('-', in_str('night', 12, '0-0', $_POST) . '-0'));
                $made = 0;
                $why = corner_book($uid, $id, $card, $slot, in_str('pick', 14, '', $_POST), $made);
                if ($why === null) {
                    $bid = $made;
                    $fid = 0;
                }
                break;
            case 'note':
                $why = corner_note($uid, [in_str('early', 8, '', $_POST), in_str('middle', 8, '', $_POST), in_str('late', 8, '', $_POST)]);
                [$title, $html, $tone] = ['Pinned to the wall', 'If you are not there, that is what will be shouted.', 'info'];
                break;
            case 'fix':
                $yes = in_str('yes', 1, '', $_POST) === '1';
                $why = corner_fix($uid, $id, $yes);
                $bid = $id;
                [$title, $html, $tone] = $yes ? ['You have an understanding', 'Mr Pym put his hat on. You would not know that he had been.', 'info'] : ['You said no', '"Then I wish you a fair fight," said Mr Pym, as if it were a kind of weather.', 'info'];
                break;
            case 'pull':
                $why = corner_pull_out($uid, $id);
                [$title, $html, $tone] = ['Called off', 'You rang round. Some people were good about it.', 'info'];
                break;
            case 'ask':
                $why = corner_ask($uid, in_int('mine', 0, $_POST), $id);
                [$title, $html, $tone] = ['You have asked', 'They have until the doors open to say yes.', 'info'];
                break;
            case 'answer':
                $yes = in_str('yes', 1, '', $_POST) === '1';
                try {
                    $why = corner_answer($uid, $id, $yes);
                } catch (DomainException $e) {
                    $why = $e->getMessage();
                }
                [$title, $html, $tone] = $yes ? ['The match is made', 'It will be fought by both of your notes. See that yours says what you mean.', 'info'] : ['You said no', 'You told them that it was a scheduling matter.', 'info'];
                break;
            case 'bet':
                $pays = 0;
                $stake = in_int('stake', 0, $_POST);
                $why = corner_bet($uid, $id, in_int('on', 0, $_POST), $stake, $pays);
                [$title, $html, $gains] = ['You have a ticket', 'It pays ' . money_formatter(intdiv($stake * $pays, 100)) . ' if you are right.', ['money' => -$stake]];
                break;
            case 'bell':
                $why = corner_bell($uid, $id, in_int('step', -1, $_POST), in_str('word', 8, '', $_POST));
                $bid = $id;
                $played = $why === null;
                break;
            case 'enter':
                $made = 0;
                $why = corner_enter($uid, in_str('style', 8, '', $_POST), $made);
                $bid = $why === null ? $made : 0;
                break;
            case 'door':
                $line = '';
                $why = corner_open_door($uid, $id, in_str('way', 1, '', $_POST), $line, $gains);
                [$title, $html, $tone] = ['So that was that', e($line), 'info'];
                break;
            default:
                $why = 'That is not something you can do here.';
        }
        player_refresh();
        if ($why !== null) {
            $said = play_outcome('info', 'No', e($why));
            $fid = in_array($act, ['focus', 'pads', 'supper', 'hang', 'book'], true) ? $id : $fid;
        } elseif ($title !== '') {
            $said = play_outcome($tone, $title, $html, $gains);
            $fid = in_array($act, ['focus', 'pads', 'supper'], true) ? $id : $fid;
        }
        if ($act === 'ask') {
            $show = 'ranks';
        } elseif ($act === 'bet') {
            $show = 'nights';
        } elseif ($act === 'sign' && $why !== null) {
            $show = 'find';
        }
    }
}

$now = time();
$level = (int)$ir['level'];
$token = request_csrf_code('corner');
$places = corner_places((int)$ir['maxwill']);
$form = fn (string $act, string $inner, array $more = [], string $class = '', string $to = 'corner.php'): string => play_form($to, 'corner', $inner, ['act' => $act] + $more, $class, $token);
$weight = fn (int $w): string => MCC_CORNER_WEIGHTS[$w][0] . 'weight';
$when = function (int $at) use ($now): string {
    $d = (int)floor((strtotime('today', $at) - strtotime('today', $now)) / 86400 + 0.5);
    return ($d === 0 ? 'tonight' : ($d === 1 ? 'tomorrow' : ($d === -1 ? 'last night' : ($d < 0 ? date('j M', $at) : date('l', $at))))) . ', ' . date('H:i', $at);
};
$bar = fn (int $v, string $c = ''): string => "<span class='bar'" . ($c !== '' ? " style='--c:{$c};--v:{$v}%'" : " style='--v:{$v}%'") . '><i></i></span>';
$tabs = function (string $on): string {
    $o = "<nav class='tabs' aria-label='The corner'>";
    foreach (['stable' => 'Your gym', 'nights' => 'Fight nights', 'ranks' => 'Rankings', 'find' => 'Find a fighter'] as $k => $word) {
        $o .= "<a href='corner.php" . ($k === 'stable' ? '' : "?do={$k}") . "'" . ($k === $on ? " class='on' aria-current='page'" : '') . ">{$word}</a>";
    }
    return $o . '</nav>';
};
/** How somebody is, in a few words. */
$state = function (array $f) use ($now): string {
    return match (true) {
        (int)$f['injury_until'] > $now => MCC_CORNER_HURT[$f['injury']][0] . ', until ' . date('D', (int)$f['injury_until']),
        (int)$f['rested_until'] > $now => 'Resting, by order, until ' . date('D H:i', (int)$f['rested_until']),
        (int)$f['fresh'] < MCC_CORNER_SPENT => 'Worn out. Sent home to bed',
        (int)$f['fresh'] < 500 => 'Tired',
        (int)$f['over'] > MCC_CORNER_BOIL * 10 => round((int)$f['over'] / 10 - MCC_CORNER_BOIL, 1) . ' lb too heavy to make the weight',
        default => 'Fit',
    };
};

// ---- one bout
if ($bid > 0 && ($b = corner_bout($bid)) !== null) {
    $people = corner_pair($b);
    $me = $b['a_user'] === $uid ? 'a' : ($b['b_user'] === $uid ? 'b' : '');
    $silks = corner_silks($people['a'], $people['b']);
    $d = $b['data'] !== null ? json_decode((string)$b['data'], true) : null;
    $log = json_decode((string)$b['log'], true) ?: [];
    $night = corner_nights((int)strtotime((string)$b['card']), 1)[$b['slot'] === 9 ? 0 : $b['slot']] ?? null;
    $hall = $d['hall'] ?? $night['hall'] ?? 'the Tin Hall';
    $call = fn (string $x): string => $people[$x]['state'] === 'self' ? 'You' : e(corner_name($people[$x]));
    $s = $d['s'] ?? null;
    $over = $s['over'] ?? null;
    $marks = fn (int $head): int => $head < 22 ? 0 : ($head < 48 ? 1 : ($head < 78 ? 2 : 3));
    // where the two of them stood when the last round began, so that it can be told from there
    $was = ['a' => [100, 0, 0], 'b' => [100, 0, 0]];
    $last = count($log) - 1;
    foreach (array_slice($log, 0, $played ? max(0, $last) : count($log)) as $r) {
        foreach ($r['lines'] as $ln) {
            $was = $ln['a'] !== null ? ['a' => $ln['a'], 'b' => $ln['b']] : $was;
        }
    }
    $is = $s === null ? $was : ['a' => [(int)$s['a']['legs'], (int)$s['a']['head'], (int)$s['a']['cut']], 'b' => [(int)$s['b']['legs'], (int)$s['b']['head'], (int)$s['b']['cut']]];
    $fell = $over !== null && in_array($over['how'], ['ko'], true) ? ($over['winner'] === 'a' ? 'b' : 'a') : '';
    $pose = $over === null ? ['guard', 'guard'] : [$over['winner'] === 'a' ? 'arms' : ($fell === 'a' ? 'down' : 'guard'), $over['winner'] === 'b' ? 'arms' : ($fell === 'b' ? 'down' : 'guard')];
    echo "<div class='cn-bout' data-bout='{$bid}'" . ($played ? ' data-told="0"' : '') . '>';
    echo "<p class='cn-back'><a href='corner.php'>Your gym</a> <span class='quiet'>" . e(ucfirst($hall)) . ', ' . e(city_name($b['city'])) . ". {$weight($b['weight'])}, {$b['rounds']} rounds" . ($b['belt'] !== '' ? ', for ' . corner_belt_name($b['belt'], $b['weight']) : '') . '</span></p>';
    echo "<div class='cn-stage'>" . corner_ring($people['a'], $people['b'], $silks, $bid, $b['tier'], $pose, $hall) . "<div class='cn-hud'>";
    foreach (['a', 'b'] as $n => $x) {
        [$legs, $head, $cut] = $is[$x];
        $came = $people[$x];                              // their record as it was when they came in, or it would give the last round away
        if ($over !== null) {
            $came[$over['winner'] === '' ? 'drawn' : ($over['winner'] === $x ? 'won' : 'lost')]--;
        }
        echo "<div class='cn-side sd-{$x}' style='--silk:{$silks[$n]}' data-side='{$x}' data-legs='{$legs}' data-head='{$head}' data-cut='{$cut}' data-was='" . implode(',', $was[$x]) . "'>" . corner_face($people[$x], $marks($head), $cut, '', $silks[$n])
            . '<div><b>' . $call($x) . "</b><small>" . corner_record($came) . ' &middot; ' . MCC_RING_STYLES[$people[$x]['style']]['name'] . "</small><span class='cn-m'><em>Legs</em>" . $bar(min(100, $legs), 'var(--good)') . "</span><span class='cn-m'><em>Hurt</em>" . $bar(min(100, $head), 'var(--bad)') . '</span></div></div>';
    }
    $r = $s['round'] ?? 0;
    echo "<div class='cn-mid'><strong>" . ($over !== null ? 'Over' : ($r === 0 ? 'v' : "Round {$r}")) . '</strong>';
    if ($log) {
        echo "<ol class='cn-pips' aria-label='The rounds, as you had them'>";
        foreach ($log as $i => $row) {
            $k = $row['mine'] ?? null;
            $won = $k === null ? '' : ($k[0] > $k[1] ? 'a' : ($k[1] > $k[0] ? 'b' : 'e'));
            echo $won === '' ? '' : "<li class='pp-{$won}' style='--silk:" . ($won === 'a' ? $silks[0] : ($won === 'b' ? $silks[1] : '#77716a')) . "'><span>" . ['a' => $me === 'a' ? 'Yours' : 'Red', 'b' => $me === 'a' ? 'Theirs' : 'Blue', 'e' => 'Even'][$won] . '</span></li>';
        }
        echo '</ol>';
    }
    echo "</div></div><p class='cn-now' aria-live='polite'></p><button type='button' class='ghost cn-skip' hidden>Skip to the bell</button></div>";

    // the last round, told
    $tell = function (array $row, bool $live) use ($silks): string {
        $o = '<ol class="cn-tell' . ($live ? ' live' : '') . '">';
        foreach ($row['lines'] as $ln) {
            $o .= "<li class='t-{$ln['t']}'" . ($ln['a'] !== null ? " data-t='{$ln['t']}' data-by='{$ln['by']}' data-n='{$ln['n']}' data-a='" . implode(',', $ln['a']) . "' data-b='" . implode(',', $ln['b']) . "'" : " data-t='{$ln['t']}'") . '>' . e($ln['say']) . '</li>';
        }
        return $o . '</ol>';
    };
    if ($said !== '') {
        echo $said;
    }
    $words = $b['state'] !== 'done' && $me === 'a' && $b['b_user'] === 0 && $b['opens'] <= $now && $b['closes'] > $now;
    $here = (int)$ir['location'] === $b['city'];
    echo "<div class='cn-floor" . ($words || $over !== null ? '' : ' cn-eve') . "'>";
    if ($log) {
        $row = $log[$last];
        $ask = $row['word'] ?? '';
        echo "<section class='cn-story'><h4>" . ($ask === 'towel' ? 'The towel' : 'Round ' . $row['r']) . '</h4>';
        if (isset(MCC_RING_PLANS[$ask]) && $people['a']['state'] !== 'self') {
            echo "<p class='quiet cn-said'>You said: " . strtolower(MCC_RING_PLANS[$ask]['name']) . '.</p>';
        }
        echo $tell($row, $played) . '</section>';
    }
    if ($over !== null) {
        $after = json_decode((string)$b['after'], true);
        $u = null;
        foreach ($after['users'] ?? [] as $one) {
            $u = $one['user'] === $uid ? $one : $u;
        }
        $title = $over['winner'] === '' ? 'A draw' : ($u !== null ? ($u['won'] ? ($u['self'] ? 'You won' : e($people[$u['side']]['last']) . ' wins') : ($u['self'] ? 'You lost' : e($people[$u['side']]['last']) . ' loses')) : $call($over['winner']) . ' wins');
        $text = e((string)($d['end'] ?? ''));
        if (isset($over['cards'])) {
            $text .= '</p><p class="cn-cards">The cards: ' . implode(', ', array_map(fn (array $c): string => $me === 'b' ? "{$c[1]}-{$c[0]}" : "{$c[0]}-{$c[1]}", $over['cards'])) . '.';
        }
        if (!empty($after['belt']) && $over['winner'] !== '') {
            $text .= '</p><p class="cn-strap">' . corner_belt_svg($b['belt']) . ' ' . e(ucfirst($after['belt_name'])) . ' ' . ($after['belt'] === 'new' ? 'has a new owner.' : 'stays where it was.');
        }
        foreach ($u['notes'] ?? [] as $n) {
            $text .= '</p><p>' . e($n);
        }
        $gain = $u === null ? [] : ['money' => (int)$u['money'] + (int)($u['fix'] ?? 0), 'exp' => (int)($u['exp'] ?? 0), 'hp' => (int)($u['hp'] ?? 0), 'hospital' => (int)($u['ward'] ?? 0)];
        $card = play_outcome($u === null || $over['winner'] === '' ? 'info' : ($u['won'] ? (($after['belt'] ?? '') === 'new' ? 'jackpot' : 'win') : 'lose'), $title, $text, $gain);
        echo "<div class='cn-end'>" . ($played ? str_replace('data-outcome=', 'data-late=', $card) : $card) . "<p><a class='btn' href='corner.php" . ($u !== null && !$u['self'] ? '?f=' . (int)$people[$u['side']]['id'] : '') . "'>" . ($u !== null && !$u['self'] ? 'The dressing room' : 'Back to the gym') . '</a></p></div>';
    } elseif ($b['state'] === 'off') {
        echo '<p class="cn-end">This one was called off.</p>';
    } elseif ($words && !$here) {
        echo "<section class='cn-end cn-words'><h4>You are in the wrong city</h4><p>It is in " . e(city_name($b['city'])) . ', until ' . date('H:i', $b['closes']) . ($b['closes'] > strtotime('tomorrow') ? ' tomorrow' : ' today') . ". If you do not get there, your trainer will do it by your note.</p><a class='btn' href='monorail.php'>Go to the station</a></section>";
    } elseif ($words) {
        // the stool: what your trainer sees, and one word
        $self = $people['a']['state'] === 'self';
        $hear = corner_listens($people['a'], $s['a'] ?? null);
        echo "<section class='cn-end cn-words'>";
        if ($b['fix'] === 'offered') {
            echo "<h4>A card from Mr Pym</h4><p>It is a plain card. On the back, in pencil: <q>Round {$b['fix_round']}.</q> There would be " . money_formatter($b['fix_pay']) . " in it for you, and your fighter would lose. " . "</p><div class='cn-two'>" . $form('fix', "<button name='yes' value='0'>Tear it up</button><button class='ghost' name='yes' value='1'>Agree to it</button>", ['id' => $bid]) . "</div><p class='quiet'>Agree, and your good name goes, the law may notice, and you will be asked again. Agree and then win, and somebody will call.</p>";
        } else {
            $read = $s === null ? '' : (string)$d['sign'];
            if ($s !== null) {
                $ahead = ring_ahead($s, 'a');
                $is_up = corner_calls($people['a'])[2];
                $is_up .= in_array($is_up, ['you', 'they'], true) ? ' are' : ' is';
                echo '<h4>' . ($s['round'] + 1 === $s['rounds'] ? 'One left' : 'A minute on the stool') . '</h4><p class="cn-sign-say">' . e($read) . '</p><p class="quiet">' . ($ahead > 0 ? "By your count {$is_up} {$ahead} up." : ($ahead < 0 ? "By your count {$is_up} " . -$ahead . ' down.' : 'By your count it is level.')) . '</p>';
            } else {
                echo '<h4>' . ($self ? 'What will you do first?' : 'What do you tell ' . e($people['a']['last']) . '?') . '</h4><p>' . $call('b') . ': ' . strtolower(MCC_RING_STYLES[$people['b']['style']]['name']) . '. ' . MCC_RING_STYLES[$people['b']['style']]['line'] . ($people['b']['habit'] !== '' ? ' ' . corner_people()['habits'][$people['b']['habit']][0] . '.' : '') . '</p>';
            }
            $fits = MCC_RING_STYLES[$people['a']['style']]['fits'];
            $list = '';
            foreach (MCC_RING_PLANS as $k => $p) {
                if ($k === 'eye' && ($s['b']['cut'] ?? 0) < 1) {
                    continue;
                }
                $fit = $fits[$k] ?? 0;
                $list .= "<button name='word' value='{$k}' class='ghost cn-word'><b>{$p['name']}</b>" . ($fit >= 5 ? "<i class='tag gold'>" . 'A strong suit' . '</i>' : ($fit <= -4 ? "<i class='tag'>" . 'A weak suit' . '</i>' : '')) . "<small>{$p['for']}</small></button>";
            }
            if ($b['fix'] === 'taken' && $s !== null) {
                $list .= "<button name='word' value='dive' class='danger cn-word'><b>Now. Go down</b><small>Mr Pym said round {$b['fix_round']}. " . ($s['round'] + 1 === $b['fix_round'] ? 'This is it.' : 'This would be round ' . ($s['round'] + 1) . ', which is half the money.') . '</small></button>';
            }
            echo $form('bell', "<div class='cn-list'>{$list}</div>" . ($s !== null ? "<button name='word' value='towel' class='ghost cn-towel'>Throw the towel in</button>" : ''), ['id' => $bid, 'step' => $b['step']], 'cn-bell', "corner.php?bout={$bid}");
            echo $self ? '' : "<p class='quiet'>{$hear} times in a hundred " . corner_calls($people['a'])[2] . ' will do as you say. The rest of the time ' . corner_calls($people['a'])[2] . ' will do what comes naturally.</p>';
        }
        echo '</section>';
    } else {
        // the poster, before the night
        $line = ucfirst($hall) . ', ' . e(city_name($b['city']));
        echo "<section class='cn-tale'><table><caption>The tale of the tape</caption><thead><tr><th scope='col'>" . $call('a') . "</th><td></td><th scope='col'>" . $call('b') . '</th></tr></thead><tbody>';
        $row = fn (string $l, string $what, string $r): string => "<tr><td>{$l}</td><th scope='row'>{$what}</th><td>{$r}</td></tr>";
        echo $row(corner_record($people['a']), 'Record', corner_record($people['b'])) . $row((string)$people['a']['kos'], 'Knockouts', (string)$people['b']['kos']) . $row((string)corner_age($people['a']), 'Age', (string)corner_age($people['b']))
            . $row(MCC_RING_STYLES[$people['a']['style']]['name'], 'Style', MCC_RING_STYLES[$people['b']['style']]['name']) . $row($people['a']['habit'] !== '' ? corner_people()['habits'][$people['a']['habit']][0] : 'Nothing known', 'Trouble', $people['b']['habit'] !== '' ? corner_people()['habits'][$people['b']['habit']][0] : 'Nothing known');
        echo '</tbody></table></section><section class="cn-words">';
        $st = (int)$people['b']['stable'];
        if ($b['b_user'] > 0) {
            echo "<h4>Two managers</h4><p>The doors open {$when($b['opens'])}. It is fought by the notes that you have both left on the wall, so see that yours is right.</p>";
        } elseif ($me === 'a') {
            echo '<h4>' . ucfirst($when($b['opens'])) . "</h4><p>{$line}. You have a day from then to stand in the corner. If you do not come, your trainer does it by your note.</p>";
            echo $b['grudge'] && $st > 0 ? '<p class="cn-vow">' . e(corner_people()['stables'][$st]['boss']) . ': <q>' . e(trim(corner_people()['stables'][$st]['vow'], '"')) . '</q></p>' : '';
            if ($b['fix'] === 'offered') {
                echo "<h4>A card from Mr Pym</h4><p>On the back, in pencil: <q>Round {$b['fix_round']}.</q> There would be " . money_formatter($b['fix_pay']) . " in it for you, and your fighter would lose.</p><div class='cn-two'>" . $form('fix', "<button name='yes' value='0'>Tear it up</button><button class='ghost' name='yes' value='1'>Agree to it</button>", ['id' => $bid]) . "</div><p class='quiet'>Agree, and your good name goes, the law may notice, and you will be asked again. Agree and then win, and somebody will call.</p>";
            }
        } else {
            echo '<h4>' . ucfirst($when($b['opens'])) . "</h4><p>{$line}. " . ($b['opens'] <= $now ? 'It is being fought.' : 'It has not been fought yet.') . '</p>';
        }
        echo $b['purse'] > 0 && $me !== '' ? "<dl class='facts'><div><dt>if you win</dt><dd>" . money_formatter($me === 'a' ? $b['purse'] : $b['b_purse']) . '</dd></div><div><dt>if you lose</dt><dd>' . money_formatter(intdiv(($me === 'a' ? $b['purse'] : $b['b_purse']) * MCC_CORNER_LOSER, 100)) . '</dd></div></dl>' : '';
        if ($b['state'] === 'booked' && $b['b_user'] === 0 && in_array($b['a_user'], [0, $uid], true) && corner_no_bet($b, $uid, $b['a']) === null) {
            $ticket = $db->row('SELECT * FROM `v4_corner_bets` WHERE `userid` = ? AND `bout` = ?', [$uid, $bid]);
            $cap = corner_units($level, MCC_CORNER_BET[$b['a_user'] === $uid ? 'own' : 'cap']);
            if ($ticket !== null) {
                echo '<p>You have ' . money_formatter((int)$ticket['stake']) . ' on ' . $call((int)$ticket['fighter'] === $b['a'] ? 'a' : 'b') . ', to come back as ' . money_formatter(intdiv((int)$ticket['stake'] * (int)$ticket['pays'], 100)) . '.</p>';
            } else {
                $pick = '';
                foreach ($b['a_user'] === $uid ? ['a'] : ['a', 'b'] as $n => $x) {
                    $ch = $b['a_user'] === $uid ? corner_own_chance($b, $people) : ($x === 'a' ? $b['chance'] : 1000 - $b['chance']);
                    $pick .= "<label class='cn-odd'><input type='radio' name='on' value='" . $b[$x] . "'" . ($n === 0 ? ' checked' : '') . ' /><span><b>' . $call($x) . '</b><small>' . round($ch / 10) . ' in 100. $100 comes back as $' . corner_pays($ch) . '</small></span></label>';
                }
                echo '<h4>The house will take a bet</h4>' . $form('bet', "<fieldset class='cn-odds'><legend class='quiet'>The house keeps about " . MCC_CORNER_BET['house'] . " in every 100. A draw gives your stake back.</legend>{$pick}</fieldset>" . amount_field('stake', min($cap, max(10, intdiv($cap, 4))), 'Stake, up to ' . money_formatter($cap), ['Half' => intdiv($cap, 2), 'Most' => $cap]) . '<button>Buy the ticket</button>', ['id' => $bid], 'cn-bet', "corner.php?bout={$bid}");
            }
        }
        if ($me !== '' && $b['opens'] > $now) {
            echo "<details class='cn-more'><summary>Call it off</summary><p>It costs a little of your good name.</p>" . $form('pull', "<button class='danger'>Call it off</button>", ['id' => $bid]) . '</details>';
        }
        echo '</section>';
    }
    echo '</div>';
    if (count($log) > 1) {
        echo "<details class='cn-more' id='cn-all'" . ($b['state'] === 'done' && !$played ? ' open' : '') . '><summary>The rounds before</summary>';
        foreach (array_reverse(array_slice($log, 0, -1)) as $row) {
            echo "<h5>Round {$row['r']}</h5>" . $tell($row, false);
        }
        echo '</details>';
    }
    echo '</div>';
    $h->endpage();
    exit;
}

$m = corner_manager($uid);
$mine = corner_stable($uid);

// ---- one fighter
if ($fid > 0) {
    $f = $mine['stable'][$fid] ?? $db->row('SELECT `f`.*, `u`.`username` FROM `v4_corner_fighters` AS `f` LEFT JOIN `users` AS `u` ON `u`.`userid` = `f`.`userid` WHERE `f`.`id` = ?', [$fid]);
    if ($f === null) {
        page_stop('Nobody by that name', 'They may have changed it. People do.', 'fist', 'corner.php', 'Your gym');
    }
    $own = isset($mine['stable'][$fid]);
    [$name, , $he, $his, $him] = corner_calls(['state' => 'own'] + $f);
    $people = corner_people();
    echo "<p class='cn-back'><a href='corner.php" . ($own ? '' : '?do=ranks&amp;w=' . (int)$f['weight']) . "'>" . ($own ? 'Your gym' : 'Rankings') . '</a></p>' . $said;
    echo "<header class='cn-head'>" . corner_face($f, (int)$f['miles'] > 60 ? 1 : 0) . '<div><h3>' . e(corner_name($f)) . '</h3><p>' . $weight((int)$f['weight']) . ', ' . corner_age($f) . '. ' . MCC_RING_STYLES[$f['style']]['name'] . '. ' . MCC_RING_STYLES[$f['style']]['line'] . "</p><p class='quiet'>" . e(corner_fill(corner_past($f), $f, $f)) . '</p>';
    echo "<ul class='cn-traits'>" . ($f['gift'] !== '' ? "<li><span class='tag good'>{$people['gifts'][$f['gift']][0]}</span> {$people['gifts'][$f['gift']][1]}</li>" : '') . ($f['habit'] !== '' ? "<li><span class='tag bad'>{$people['habits'][$f['habit']][0]}</span> {$people['habits'][$f['habit']][1]}</li>" : '') . '</ul></div>';
    echo "<dl class='facts'><div><dt>won and lost</dt><dd>" . corner_record($f) . '</dd></div><div><dt>by knockout</dt><dd>' . (int)$f['kos'] . '</dd></div><div><dt>in the town at this weight</dt><dd>' . (in_array($f['state'], ['own', 'house'], true) ? '#' . corner_rank((int)$f['weight'], (int)$f['standing']) : '&ndash;') . '</dd></div>' . ($own ? '<div><dt>earned for you</dt><dd>' . money_formatter((int)$f['earned']) . '</dd></div>' : '') . '</dl></header>';
    $quality = function (array $f, bool $own) use ($now, $bar): string {
        $o = "<dl class='cn-stats'>";
        foreach (MCC_RING_STATS as $k => $word) {
            $v = (int)$f[$k] / 10;
            $left = $own ? corner_cap($f, $k, $now) - (int)$f[$k] : 0;
            $o .= "<div><dt>{$word}</dt><dd>" . $bar((int)$v) . '<b>' . round($v) . '</b>' . ($own ? '<small>' . ($left > 200 ? 'a long way to go' : ($left > 90 ? 'more to come' : ($left > 25 ? 'nearly there' : 'as good as it gets'))) . '</small>' : '') . '</dd></div>';
        }
        return $o . '</dl>';
    };
    if (!$own) {
        echo '<section><h4>What people say</h4>' . $quality($f, false) . '<p class="quiet">' . match (true) {
            (int)$f['userid'] > 0 && $f['state'] === 'own' => "Fights for <a href='viewuser.php?u=" . (int)$f['userid'] . "'>" . e((string)$f['username']) . '</a>.',
            (int)$f['stable'] > 0 => 'Fights for ' . e($people['stables'][(int)$f['stable']]['name']) . '. ' . e($people['stables'][(int)$f['stable']]['line']),
            default => 'Fights for whoever pays the fare.',
        } . '</p></section>';
    } else {
        $booked = (int)$f['booked'] > 0 ? $db->row("SELECT * FROM `v4_corner_bouts` WHERE (`a` = ? OR `b` = ?) AND `state` IN ('booked', 'on') ORDER BY `id` DESC LIMIT 1", [$fid, $fid]) : null;
        if ($booked !== null) {
            $go = (int)$booked['opens'] <= $now && (int)$booked['b_user'] === 0;
            echo "<p class='cn-next'><span><b>" . ($go ? 'The doors are open.' : 'Boxes ' . $when((int)$booked['opens']) . '.') . '</b> ' . e(city_name((int)$booked['city'])) . ", {$booked['rounds']} rounds.</span><a class='btn' href='corner.php?bout={$booked['id']}'>" . ($go ? 'Go to the corner' : 'See the match') . '</a></p>';
        }
        echo "<div class='cn-cols'><section><h4>In the gym</h4>" . $quality($f, true);
        $lb = (int)$f['over'] / 10;
        echo "<dl class='cn-shape'><div><dt>Fresh</dt><dd>" . $bar(intdiv((int)$f['fresh'], 10), 'var(--good)') . '</dd></div><div><dt>Spirits</dt><dd>' . $bar((int)$f['morale'], 'var(--c-will)') . '</dd></div><div><dt>Trust in you</dt><dd>' . $bar((int)$f['trust']) . '</dd></div><div><dt>Wear</dt><dd>' . $bar(min(100, (int)$f['miles']), 'var(--bad)') . '</dd></div></dl>';
        echo '<p>' . $state($f) . '. ' . ($lb <= 0 ? 'Under the weight.' : ($lb <= MCC_CORNER_BOIL ? "{$lb} lb over, which can be sweated off on the day, at some cost to the legs." : "{$lb} lb over. " . MCC_CORNER_BOIL . ' can be sweated off on the day. The rest is a fine.')) . ' ' . (corner_age($f) >= MCC_CORNER_OLD[0] || (int)$f['miles'] >= MCC_CORNER_MILES[0] ? ucfirst($his) . ' best is behind ' . $him . '.' : '') . '</p></section>';
        $r = '';
        foreach (MCC_CORNER_CAMP as $k => $c) {
            $r .= "<button name='focus' value='{$k}' class='ghost cn-word" . ($f['focus'] === $k ? ' on' : '') . "'" . ($f['focus'] === $k ? " aria-pressed='true'" : " aria-pressed='false'") . "><b>{$c['name']}</b><small>{$c['line']}</small></button>";
        }
        echo "<section><h4>The routine</h4><p class='quiet'>" . ucfirst($he) . ' ' . ($he === 'they' ? 'keep' : 'keeps') . ' at it while you are away. When ' . $he . ($he === 'they' ? ' are' : ' is') . ' worn out the trainer sends ' . $him . ' home.' . ($mine['help']['gym'] > 0 ? " What you have at home makes it go {$mine['help']['gym']}% better." : '') . ($mine['trainer'] !== null ? ' ' . e(corner_name($mine['trainer'])) . " adds {$mine['help']['trainer']}%." : '') . '</p>' . $form('focus', "<div class='cn-list'>{$r}</div>", ['id' => $fid], '', "corner.php?f={$fid}");
        $today = (int)date('Ymd');
        $cost = max(1, (int)ceil((int)$ir['maxenergy'] * MCC_CORNER_PADS[0] / 100));
        echo '<h4>Today, yourself</h4>';
        if ((int)$f['pads_day'] === $today) {
            echo '<p>You have done the pads. Come back tomorrow.</p>';
        } else {
            $o = '';
            foreach (['power', 'speed', 'wind', 'craft'] as $k) {
                $o .= "<button name='stat' value='{$k}' class='ghost'>" . MCC_RING_STATS[$k] . '</button>';
            }
            echo "<p>Hold the pads, once a day, for {$cost} energy. Work on:</p>" . $form('pads', "<div class='cn-row'>{$o}</div>", ['id' => $fid], '', "corner.php?f={$fid}");
        }
        echo (int)$f['supper_day'] === $today ? '' : $form('supper', "<button class='ghost'>Take {$him} to supper, " . money_formatter(corner_units($level, MCC_CORNER_SUPPER)) . '</button>', ['id' => $fid], 'cn-sup', "corner.php?f={$fid}");
        echo '</section></div>';
        if ($booked === null) {
            // the matchmaker: one night at a time
            $nights = array_values(array_filter(corner_ahead(5), fn (array $c): bool => ($c['level'] <= $level || $c['city'] === (int)$ir['location']) && $c['closes'] > $now + 1800 && !($c['tier'] === 'hall' && (int)$f['standing'] < 300) && !($c['tier'] === 'big' && (int)$f['standing'] < 420) && corner_unfit($f, $c) === null));
            echo "<section id='match'><h4>Find a fight</h4>";
            if (!$nights) {
                $why = corner_unfit($f, corner_ahead(1)[0]);
                echo '<p>' . e($why ?? 'There is nothing for them this week.') . '</p>';
            } else {
                $want = in_str('n', 12, '', $_GET);
                $on = $nights[0];
                foreach ($nights as $c) {
                    $on = "{$c['card']}-{$c['slot']}" === $want ? $c : $on;
                }
                echo "<nav class='cn-nights' aria-label='Which night'>";
                foreach ($nights as $c) {
                    $k = "{$c['card']}-{$c['slot']}";
                    $day = $c['opens'] <= $now ? 'On now' : ucfirst(explode(',', $when($c['opens']))[0]);
                    echo "<a href='corner.php?f={$fid}&amp;n={$k}#match'" . ($c === $on ? " class='on' aria-current='true'" : '') . "><b>{$day}</b><small>" . e($c['town']) . ($c['tier'] === 'big' ? ', big night' : '') . '</small></a>';
                }
                echo '</nav><p class="quiet">' . e(ucfirst($on['hall'])) . '. ' . e($on['line']) . ($on['opens'] <= $now ? ' Coming in on the night, for ' . MCC_CORNER_SHORT . '% of the purse.' : '') . '</p>';
                echo "<ul class='cn-offers'>";
                foreach (corner_offers($f, $on, $m, corner_feuds($uid), corner_belts()) as $o) {
                    $w = $o['who'];
                    $money = corner_units($level, $o['purse']);
                    echo '<li>' . corner_face($w) . '<div><b>' . e(corner_name($w)) . '</b> <small>' . corner_record($w) . ', ' . strtolower(MCC_RING_STYLES[$w['style']]['name']) . ((int)$w['stable'] > 0 ? ', of ' . e($people['stables'][(int)$w['stable']]['name']) : ', off the train') . '</small>'
                        . ($o['belt'] !== '' ? "<span class='tag gold'>For " . corner_belt_name($o['belt'], (int)$f['weight']) . '</span> ' : '') . ($o['grudge'] ? "<span class='tag bad'>Grudge</span> " : '')
                        . "<p>The book gives " . e($name) . ' <b>' . round($o['chance'] / 10) . "</b> in 100 over {$o['rounds']} rounds. " . money_formatter($money) . ' to win, ' . money_formatter(intdiv($money * MCC_CORNER_LOSER, 100)) . ' to lose.</p></div>' . $form('book', '<button>Sign for it</button>', ['id' => $fid, 'night' => "{$on['card']}-{$on['slot']}", 'pick' => $o['pick']]) . '</li>';
                }
                echo '</ul>';
            }
            echo '</section>';
        }
        $can = (int)$f['won'] + (int)$f['lost'] + (int)$f['drawn'] >= 5;
        echo "<details class='cn-more' id='cn-hang'" . (corner_age($f) >= MCC_CORNER_OLD[1] || (int)$f['miles'] >= MCC_CORNER_MILES[1] ? ' open' : '') . '><summary>Hang the gloves up</summary><p>For good. ' . ($can ? 'A trainer makes the others learn faster and reads the other corner better. Somebody on your door makes you harder to hurt in a street fight.' : 'After five bouts people will listen: there would be work here as a trainer, or on your door.') . '</p>' . $form('hang', "<div class='cn-row'>" . ($can ? "<button name='as' value='trainer'>Train the others</button><button class='ghost' name='as' value='door'>Mind the door</button>" : '') . "<button class='danger' name='as' value='gone'>Send {$him} home</button></div>", ['id' => $fid]) . '</details>';
    }
    $past = $db->all("SELECT `b`.`id`, `b`.`a`, `b`.`winner`, `b`.`how`, `b`.`ended`, `b`.`done_at`, `b`.`belt`, `o`.`first`, `o`.`last`, `o`.`nick`, `o`.`state` FROM `v4_corner_bouts` AS `b` INNER JOIN `v4_corner_fighters` AS `o` ON `o`.`id` = IF(`b`.`a` = ?, `b`.`b`, `b`.`a`) WHERE (`b`.`a` = ? OR `b`.`b` = ?) AND `b`.`state` = 'done' ORDER BY `b`.`id` DESC LIMIT 8", [$fid, $fid, $fid]);
    if ($past) {
        echo "<section><h4>The record</h4><ul class='cn-log'>";
        foreach ($past as $p) {
            $res = (int)$p['winner'] === 0 ? 'Drew with' : ((int)$p['winner'] === $fid ? 'Beat' : 'Lost to');
            echo "<li><a href='corner.php?bout={$p['id']}'><b>{$res}</b> " . e(corner_name($p)) . ' <small>' . ['ko' => 'knockout', 'tko' => 'stopped', 'cut' => 'cut eye', 'towel' => 'towel', 'points' => 'on points', 'split' => 'split decision', 'draw' => 'on points'][$p['how']] . ", round {$p['ended']}</small></a><small>" . time_ago((int)$p['done_at']) . '</small></li>';
        }
        echo '</ul></section>';
    }
    $h->endpage();
    exit;
}

echo "<h3>The corner</h3>" . $said . $tabs($show);

// ---- the calendar
if ($show === 'nights') {
    $nights = corner_ahead(5);
    $bouts = [];
    foreach ($db->all("SELECT `b`.`id`, `b`.`card`, `b`.`slot`, `b`.`weight`, `b`.`rounds`, `b`.`a`, `b`.`b`, `b`.`a_user`, `b`.`b_user`, `b`.`state`, `b`.`belt`, `b`.`chance`, `b`.`winner`, `b`.`how`, `b`.`ended`, `a`.`first` AS `af`, `a`.`nick` AS `an`, `a`.`last` AS `al`, `a`.`state` AS `as`, `c`.`first` AS `bf`, `c`.`nick` AS `bn`, `c`.`last` AS `bl`, `c`.`state` AS `bs`
                       FROM `v4_corner_bouts` AS `b` INNER JOIN `v4_corner_fighters` AS `a` ON `a`.`id` = `b`.`a` INNER JOIN `v4_corner_fighters` AS `c` ON `c`.`id` = `b`.`b`
                       WHERE `b`.`card` >= ? AND `b`.`state` IN ('booked', 'on', 'done') AND (`b`.`a_user` IN (0, ?) OR `b`.`b_user` > 0 OR (`b`.`state` = 'done' AND `b`.`belt` <> '')) ORDER BY `b`.`belt` DESC, `b`.`id` LIMIT 80", [(int)date('Ymd', $now - 86400), $uid]) as $b) {
        $bouts[$b['card'] . '-' . ((int)$b['slot'] === 9 ? 0 : $b['slot'])][] = $b;
    }
    // your own name on the card
    $tonight = array_values(array_filter($nights, fn (array $c): bool => $c['opens'] <= $now && $c['city'] === (int)$ir['location']))[0] ?? null;
    $self = $mine['self'];
    if ($tonight !== null && ($self === null || (int)$self['booked'] !== $tonight['card'])) {
        $o = '';
        foreach (MCC_RING_STYLES as $k => $st) {
            $o .= "<label class='cn-odd'><input type='radio' name='style' value='{$k}'" . (($self['style'] ?? 'boxer') === $k ? ' checked' : '') . " /><span><b>{$st['name']}</b><small>{$st['line']}</small></span></label>";
        }
        $pay = money_formatter(corner_units($level, MCC_CORNER_SELF['win']));
        echo "<section class='cn-self'><h4>They are one short on the undercard</h4><p>" . e(ucfirst($tonight['hall'])) . ', tonight. Four rounds, and it is you in them. ' . ($self !== null ? 'You are ' . corner_record($self) . '. ' : '') . "{$pay} if you win. It takes " . max(1, (int)ceil((int)$ir['maxenergy'] * MCC_CORNER_SELF['energy'] / 100)) . " energy, and it will hurt.</p><details class='cn-more' id='cn-enter'><summary>Put your name down</summary>" . $form('enter', "<fieldset class='cn-odds'><legend>How do you fight?</legend>{$o}</fieldset><button>Get in</button>") . '</details></section>';
    }
    $day = '';
    foreach ($nights as $c) {
        $title = $c['opens'] <= $now ? 'On now' : ucfirst(explode(',', $when($c['opens']))[0]);
        if ($title !== $day) {
            echo $day === '' ? '' : '</div>';
            echo "<div class='cn-day'><h4>{$title}</h4>";
            $day = $title;
        }
        $list = '';
        foreach ($bouts["{$c['card']}-{$c['slot']}"] ?? [] as $b) {
            $own = in_array($uid, [(int)$b['a_user'], (int)$b['b_user']], true);
            $an = $b['as'] === 'self' ? 'You' : e(corner_name(['first' => $b['af'], 'nick' => $b['an'], 'last' => $b['al']]));
            $bn = e(corner_name(['first' => $b['bf'], 'nick' => $b['bn'], 'last' => $b['bl']]));
            $res = $b['state'] === 'done' ? ((int)$b['winner'] === 0 ? 'A draw' : ((int)$b['winner'] === (int)$b['a'] ? $an : $bn) . ' won, round ' . $b['ended']) : ($own ? 'Yours' : ($c['opens'] > $now ? 'The house is taking bets' : 'On now'));
            $list .= "<li" . ($own ? " class='own'" : '') . "><a href='corner.php?bout={$b['id']}'><b>{$an}</b> v <b>{$bn}</b><small>" . $weight((int)$b['weight']) . ", {$b['rounds']} rounds" . ($b['belt'] !== '' ? ', for ' . corner_belt_name($b['belt'], (int)$b['weight']) : '') . "</small></a><span class='" . ($own ? 'tag gold' : 'quiet') . "'>{$res}</span></li>";
        }
        $far = $c['city'] !== (int)$ir['location'];
        echo "<article class='cn-night tier-{$c['tier']}'><header><b>" . e(ucfirst($c['hall'])) . '</b><span>' . e($c['town']) . ($far ? '' : ', where you are') . '</span><small>' . ($c['opens'] <= $now ? 'until ' . date('H:i', $c['closes']) : date('H:i', $c['opens'])) . ($c['level'] > $level && $far ? ", from level {$c['level']}" : '') . '</small></header><p>' . e($c['line']) . '</p>' . ($list !== '' ? "<ul>{$list}</ul>" : '') . '</article>';
    }
    echo '</div>';
}

// ---- the ladder
if ($show === 'ranks') {
    $w = in_int('w', $mine['stable'] ? (int)reset($mine['stable'])['weight'] : 3, $_GET);
    $w = isset(MCC_CORNER_WEIGHTS[$w]) ? $w : 3;
    echo "<nav class='cn-nights' aria-label='Weight'>";
    foreach (MCC_CORNER_WEIGHTS as $k => [$word, $lb]) {
        echo "<a href='corner.php?do=ranks&amp;w={$k}'" . ($k === $w ? " class='on' aria-current='true'" : '') . "><b>{$word}</b><small>" . ($k === 5 ? 'over 160 lb' : "{$lb} lb") . '</small></a>';
    }
    echo '</nav>';
    $belts = corner_belts()[$w] ?? [];
    echo "<div class='cn-champs'>";
    foreach (['crown', 'tin'] as $k) {
        $c = $belts[$k] ?? null;
        echo '<div>' . corner_belt_svg($k) . ($c === null ? '<p><b>Nobody</b> has ' . corner_belt_name($k, $w) . '.</p>' : corner_face($c['row']) . '<p><small>' . ucfirst(corner_belt_name($k, $w)) . "</small><a href='corner.php?f={$c['fighter']}'><b>" . e(corner_name($c['row'])) . '</b></a><small>' . ($c['username'] !== null ? 'of ' . e($c['username']) . '\'s. ' : ((int)$c['row']['stable'] > 0 ? 'of ' . e(corner_people()['stables'][(int)$c['row']['stable']]['name']) . '. ' : '')) . 'Since ' . date('j M', $c['since']) . ", {$c['defended']} defended</small></p>") . '</div>';
    }
    echo '</div>';
    $rows = $db->all("SELECT `f`.*, `u`.`username` FROM `v4_corner_fighters` AS `f` LEFT JOIN `users` AS `u` ON `u`.`userid` = `f`.`userid` WHERE `f`.`weight` = ? AND `f`.`state` IN ('house', 'own') AND (`f`.`stable` > 0 OR `f`.`userid` > 0) ORDER BY `f`.`standing` DESC, `f`.`id` LIMIT 40", [$w]);
    $can = array_filter($mine['stable'], fn (array $f): bool => (int)$f['weight'] === $w && (int)$f['booked'] === 0);
    echo "<ol class='cn-ladder'>";
    foreach ($rows as $f) {
        $own = (int)$f['userid'] === $uid;
        $ask = '';
        if ((int)$f['userid'] > 0 && !$own && $can && (int)$f['booked'] === 0) {
            $best = null;
            foreach ($can as $x) {
                $best = $best === null || abs((int)$x['standing'] - (int)$f['standing']) < abs((int)$best['standing'] - (int)$f['standing']) ? $x : $best;
            }
            $ask = abs((int)$best['standing'] - (int)$f['standing']) <= 200 ? $form('ask', "<button class='ghost'>Offer " . e($best['last']) . '</button>', ['id' => $f['id'], 'mine' => $best['id']]) : '';
        }
        echo '<li' . ($own ? " class='own'" : '') . '>' . corner_face($f) . "<span><a href='corner.php?f={$f['id']}'><b>" . e(corner_name($f)) . '</b></a><small>' . corner_record($f) . ', ' . strtolower(MCC_RING_STYLES[$f['style']]['name']) . '. ' . ($own ? 'Yours' : ((int)$f['userid'] > 0 ? e((string)$f['username']) : e(corner_people()['stables'][(int)$f['stable']]['name']))) . "</small></span>{$ask}</li>";
    }
    echo '</ol><h4>The other stables</h4><ul class="cn-rivals">';
    $feuds = corner_feuds($uid);
    foreach (corner_people()['stables'] as $k => $st) {
        $g = $feuds[$k] ?? null;
        $n = (int)($g['grudge'] ?? 0);
        echo '<li><b>' . e($st['name']) . '</b> <small>' . e($st['boss']) . ($g !== null && (int)$g['won'] + (int)$g['lost'] > 0 ? ". You are {$g['won']}-{$g['lost']} against them" : '') . '</small><p>' . e($st['line']) . "</p><span class='tag" . ($n >= 30 ? ' bad' : ($n <= -15 ? ' good' : '')) . "'>" . ($n >= 60 ? 'Wants your head' : ($n >= 30 ? 'Holds a grudge' : ($n >= 10 ? 'Remembers you' : ($n <= -15 ? 'Thinks well of you' : 'No quarrel')))) . '</span></li>';
    }
    echo '</ul>';
}

// ---- who is about
if ($show === 'find') {
    $jailed = (int)$ir['jail'] > 0;
    $full = count($mine['stable']) >= $places;
    echo "<p class='lede'>" . ($jailed ? 'You are in a cell. So is somebody useful.' : 'Who is about in ' . e(city_name((int)$ir['location'])) . ' today. Tomorrow it will be somebody else, and so it is in the next city.') . '</p>';
    echo $full ? "<p>Your {$places} beds are taken. " . ($places < 4 ? "<a href='estate.php'>A bigger house</a> has more." : 'That is as many as anybody can feed.') . '</p>' : '';
    $have = $db->all('SELECT `seed` FROM `v4_corner_fighters` WHERE `userid` = ?', [$uid]);
    $have = array_map('intval', array_column($have, 'seed'));
    echo "<ul class='cn-finds'>";
    foreach (corner_prospects($uid, (int)$ir['location'], $m, $jailed) as $where => $f) {
        $cost = corner_units($level, $f['fee']);
        $gone = in_array((int)$f['seed'], $have, true);
        [, , $he] = corner_calls($f + ['state' => 'own']);
        echo '<li>' . corner_face($f) . "<div><small class='quiet'>" . ['gym' => 'At the gym, by the mirror', 'jail' => $jailed ? 'In the next bunk' : 'In the county jail, out tomorrow', 'street' => 'On the corner, behind the depot', 'find' => 'The kid with the bucket'][$where] . '</small><h4>' . e(corner_name($f)) . '</h4><p>' . $weight((int)$f['weight']) . ', ' . corner_age($f) . '. ' . e(corner_fill(corner_past($f), $f + ['state' => 'own'], $f + ['state' => 'own'])) . "</p><ul class='cn-seen'>";
        foreach (corner_looks($f) as $line) {
            echo '<li>' . e(corner_fill($line, $f + ['state' => 'own'], $f + ['state' => 'own'])) . '</li>';
        }
        echo '</ul>' . ($gone ? '<p class="quiet">Signed.</p>' : ($f['why'] !== '' ? '<p class="quiet">' . e($f['why']) . '</p>' : ($full || ($jailed && $where !== 'jail') ? '<p class="quiet">' . ($cost > 0 ? money_formatter($cost) . ' to sign.' : 'Nothing to sign.') . '</p>' : $form('sign', '<button>' . ($cost > 0 ? 'Sign for ' . money_formatter($cost) : 'Shake on it') . '</button>', ['who' => $where])))) . '</div></li>';
    }
    echo '</ul>';
}

// ---- the gym
if ($show === 'stable') {
    $trainer = $mine['trainer'];
    echo $settled > 0 ? "<p class='cn-next'><span><b>You were missed.</b> " . ($settled === 1 ? 'A bout was' : "{$settled} bouts were") . ' fought by your note.</span></p>' : '';
    echo "<div class='cn-room'>" . corner_gym(array_values($mine['stable']), $places, $trainer) . '</div>';
    if (!$mine['stable']) {
        echo "<section class='cn-first'><h4>A gym with nobody in it</h4><p>Find somebody who can take a punch. Train them, make the weight, pick the right fight, and stand in the corner on the night: one word between rounds, and they may even listen.</p><a class='btn big' href='corner.php?do=find'>Find a fighter</a></section>";
    }
    $knock = corner_knock($uid, $m, $mine['stable'], $level);
    if ($knock !== null) {
        $k = $knock['k'];
        echo "<section class='cn-knock'><h4>" . e(corner_knock_say($k['title'], $knock)) . '</h4><p>' . e(corner_knock_say($k['ask'], $knock)) . '</p>' . $form('door', "<div class='cn-row'><button class='ghost' name='way' value='a'>" . e(corner_knock_say($k['a'][0], $knock)) . "</button><button class='ghost' name='way' value='b'>" . e(corner_knock_say($k['b'][0], $knock)) . '</button></div>', ['id' => $knock['id']]) . '</section>';
    }
    $due = [];
    foreach ($db->all("SELECT `b`.*, `o`.`first` AS `of`, `o`.`nick` AS `on`, `o`.`last` AS `ol`, `x`.`last` AS `xl`, `x`.`nick` AS `xn`, `x`.`first` AS `xf` FROM `v4_corner_bouts` AS `b` INNER JOIN `v4_corner_fighters` AS `o` ON `o`.`id` = `b`.`b` INNER JOIN `v4_corner_fighters` AS `x` ON `x`.`id` = `b`.`a` WHERE ((`b`.`a_user` = ? AND `b`.`state` IN ('booked', 'on', 'asked')) OR (`b`.`b_user` = ? AND `b`.`state` IN ('asked', 'booked'))) ORDER BY `b`.`opens` LIMIT 8", [$uid, $uid]) as $b) {
        $theirs = (int)$b['b_user'] === $uid;
        $them = e(corner_name(['first' => $b[$theirs ? 'xf' : 'of'], 'nick' => $b[$theirs ? 'xn' : 'on'], 'last' => $b[$theirs ? 'xl' : 'ol']]));
        if ($b['state'] === 'asked') {
            if ($theirs) {
                echo "<section class='cn-knock'><h4>Another manager wants a match</h4><p>{$them} against your " . e(corner_name(['first' => $b['of'], 'nick' => $b['on'], 'last' => $b['ol']])) . ", {$b['rounds']} rounds, {$when((int)$b['opens'])}. " . money_formatter((int)$b['b_purse']) . ' to you if yours wins. Both corners go by their notes.</p>' . $form('answer', "<div class='cn-row'><button name='yes' value='1'>Make the match</button><button class='ghost' name='yes' value='0'>Say no</button></div>", ['id' => $b['id']]) . '</section>';
            }
            continue;
        }
        $due[(int)$b[$theirs ? 'b' : 'a']] = $b + ['them' => $them];
    }
    if ($mine['self'] !== null && isset($due[(int)$mine['self']['id']])) {
        $b = $due[(int)$mine['self']['id']];
        echo "<p class='cn-next'><span><b>You are on the undercard.</b> Against {$b['them']}.</span><a class='btn' href='corner.php?bout={$b['id']}'>Get in the ring</a></p>";
    }
    if ($mine['stable']) {
        echo "<ul class='cn-roll'>";
        foreach ($mine['stable'] as $f) {
            $b = $due[(int)$f['id']] ?? null;
            $go = $b !== null && (int)$b['opens'] <= $now && (int)$b['b_user'] === 0;
            echo '<li>' . corner_face($f) . "<div><a href='corner.php?f={$f['id']}'><b>" . e(corner_name($f)) . '</b></a><small>' . corner_record($f) . ', ' . strtolower($weight((int)$f['weight']) . ' ' . MCC_RING_STYLES[$f['style']]['name']) . '</small><p>' . $state($f) . '. ' . ($b === null ? (in_array(corner_doing($f), ['rest', 'hurt'], true) ? '' : MCC_CORNER_CAMP[$f['focus']]['name'] . ' today.') : ($go ? 'On tonight in ' . e(city_name((int)$b['city'])) . " against {$b['them']}." : 'Boxes ' . $b['them'] . ' ' . $when((int)$b['opens']) . ', in ' . e(city_name((int)$b['city'])) . '.')) . "</p></div><a class='btn" . ($go ? '' : ' ghost') . "' href='corner.php?" . ($b !== null ? "bout={$b['id']}'>" . ($go ? 'Go to the corner' : 'The match') : "f={$f['id']}'>" . ($state($f) === 'Fit' ? 'Find a fight' : 'Look in')) . '</a></li>';
        }
        echo '</ul>';
        $note = explode(',', (string)$m['note']);
        $o = '';
        foreach (['early' => 'Early on', 'middle' => 'In the middle', 'late' => 'Late'] as $i => $word) {
            $n = array_search($i, ['early', 'middle', 'late'], true);
            $o .= "<label>{$word}<select name='{$i}'>";
            foreach (MCC_RING_EDGE as $k => $_) {
                $o .= "<option value='{$k}'" . (($note[$n] ?? ['box', 'body', 'press'][$n]) === $k ? ' selected' : '') . '>' . MCC_RING_PLANS[$k]['name'] . '</option>';
            }
            $o .= '</select></label>';
        }
        echo "<div class='cn-cols'><section><h4>The note on the wall</h4><p class='quiet'>" . ($m['note'] === '' ? 'There is none. If you cannot be there, they will please themselves.' : 'What your trainer shouts when you cannot be there.') . '</p>' . $form('note', "<div class='cn-note'>{$o}</div><button class='ghost'>Pin it up</button>") . '</section><section><h4>Your name</h4><p>' . match (true) {
            (int)$m['honour'] >= 40 => 'Straight as a rule. The Commission nods to you, and purses are better for it.', (int)$m['honour'] >= 10 => 'People say that you are honest. They say it as if surprised.', (int)$m['honour'] > -10 => 'Nobody has made their mind up about you.', (int)$m['honour'] > -40 => 'Some people count the change after you leave.', default => 'Everybody knows what you do. Gyms shut their doors, and the crown is hard to get near.' } . '</p><p>' . match (true) {
            (int)$m['mob'] >= 25 => 'Certain gentlemen think of you as a friend. It is not the same as being one.', (int)$m['mob'] <= -20 => 'Certain gentlemen have written your name down.', default => 'Certain gentlemen have no opinion of you yet.' } . "</p><dl class='facts'><div><dt>won and lost from your corner</dt><dd>{$m['won']}-{$m['lost']}</dd></div></dl></section></div>";
    }
    if ($trainer !== null || $mine['door'] !== null) {
        echo '<h4>Who stayed on</h4><ul class="cn-roll">';
        foreach (['trainer' => 'Trains the others', 'door' => 'Minds your door'] as $k => $word) {
            echo $mine[$k] === null ? '' : '<li>' . corner_face($mine[$k], 1) . '<div><b>' . e(corner_name($mine[$k])) . '</b><small>' . corner_record($mine[$k]) . "</small><p>{$word}. " . ($k === 'trainer' ? "They learn {$mine['help']['trainer']}% faster, and the other corner is read right {$mine['help']['read']} times in a hundred." : 'You are ' . corner_bonus($uid, 'fight_guard') . '% harder to hurt in a fight.') . '</p></div></li>';
        }
        echo '</ul>';
    }
}
$h->endpage();
