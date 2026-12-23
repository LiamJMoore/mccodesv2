<?php
declare(strict_types=1);
/**
 * LMCodes: the court. Your case and the trial, the lawyers, the public list, jury service, and your record. The rules are in
 * engine/mods/Law.php, LawCourt.php and LawRun.php; the drawings in LawArt.php; the words in engine/law/words.php.
 */
$macropage = 'court.php';
global $db, $ir, $userid, $h;
require_once('globals.php');
$id = (int)$userid;
$view = in_choice('v', ['case', 'lawyers', 'list', 'jury', 'record'], '', $_GET);
$docket = in_int('c', 0, $_GET);
$said = '';
if (isset($_POST['do'])) {
    if (!verify_csrf_code('court', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        [$do, $seq, $e, $way] = [in_str('do', 12, '', $_POST), in_int('seq', 0, $_POST), in_int('e', 0, $_POST), in_str('way', 12, '', $_POST)];
        $said = match ($do) {
            'hire', 'retain' => law_hire($id, $seq, $way, $do === 'retain'),
            'errand' => law_errand($id, $seq, $way, $e, in_str('with', 12, '', $_POST)),
            'alibi', 'friend' => law_errand($id, $seq, $do, $e, $way),
            'deal' => law_deal($id, $seq, in_int('fine', 0, $_POST)),
            'inform' => law_inform($id, $seq, $way),
            'square' => law_square($id, $seq),
            'skip' => law_skip($id, $seq),
            'run' => law_run_errand($id, $seq, $way),
            'door' => law_door($id, $seq, $way),
            'enter' => law_enter($id, $seq),
            'argue' => law_argue($id, $seq, in_int('round', 0, $_POST), $way),
            'sentence' => law_choose($id, $seq, $way),
            'visit' => law_visit($id, $seq),
            'seal' => law_seal($id, $seq),
            'serve' => law_serve($id, in_str('day', 10, '', $_POST), $way === 'guilty'),
            'stand' => ($why = law_stand($id, $e)) === null ? play_outcome('win', 'You will speak for them', 'You will need a clean collar. They have been told.') : play_outcome('info', 'Not this time', e($why)),
            default => play_outcome('info', 'Nobody knows what you mean', 'The usher looks at you, and then at the clock.'),
        };
    }
    player_refresh();
}
$p = law_row($id);
$c = $p['case_id'] > 0 && $docket === 0 && in_array($view, ['', 'case', 'lawyers', 'record'], true) ? law_case($p['case_id']) : null;
$live = $p['state'] !== '';
if ($view === '') {
    $view = $docket > 0 ? 'list' : ($live || ($c !== null && $c['closed'] > time() - 2 * 86400) ? 'case' : ($p['terms_until'] > time() || $p['owed'] ? 'record' : 'list'));
}
if (!$p['seen'] && $view === 'case') {
    $db->exec('UPDATE `v4_law` SET `seen` = 1 WHERE `userid` = ?', [$id]);
}
$level = (int)$ir['level'];
$now = time();
$token = request_csrf_code('court');
$form = fn (string $do, string $inner, array $with = [], string $class = ''): string => play_form('court.php?v=' . $view, 'court', $inner, ['do' => $do, 'seq' => $p['seq']] + $with, $class, $token);
$free = (int)$ir['jail'] <= 0 && (int)$ir['hospital'] <= 0;
$tabs = ['case' => 'Your case', 'lawyers' => 'Lawyers', 'list' => 'The list', 'jury' => 'Jury service', 'record' => 'Your record'];
$trial = $view === 'case' && in_array($p['state'], ['trial', 'guilty'], true) && $c !== null;

echo '<h3>' . ($trial ? 'The city against you' : 'The courts') . "</h3><nav class='tabs' aria-label='The courts'>";
foreach ($tabs as $k => $name) {
    echo "<a href='court.php?v={$k}'" . ($k === $view ? " class='on' aria-current='page'" : '') . ">{$name}</a>";
}
echo "</nav><div class='law'>";
$back = $view === 'case' && $c !== null ? echoes('court', $id) : '';          // who else is in the building
echo $trial ? '' : $back;
$tastes = function (array $likes): string {
    $good = $bad = [];
    foreach ($likes as $way => $n) {
        $n > 0 ? $good[] = law_words('ways')[$way] : $bad[] = law_words('ways')[$way];
    }
    return ($good ? '<b>Good for:</b> ' . implode(', ', $good) . '. ' : '') . ($bad ? '<b>Bad for:</b> ' . implode(', ', $bad) . '.' : '');
};

// ---- the case
if ($view === 'case' && $c === null) {
    echo $said . "<section class='none'>" . law_exhibit('ledger') . '<div><h4>There is a folder with your name on it</h4><p>There is nothing in it. From level ' . MCC_LAW_LEVEL . ', being caught with your heat at ' . MCC_LAW_HEAT . ' or more ends in a trial, and what is in the file is whatever you have been doing.</p><p>Until then, you could do worse than to know a lawyer, or to see how a jury thinks from the inside.</p></div></section>';
} elseif ($trial) {
    // the room. The jury is what there is to look at, so it comes straight under the bench
    $room = $c['court'];
    $stage = law_stage($c);
    $last = $room['log'] ? $room['log'][count($room['log']) - 1] : null;
    $late = $room['late'] && $room['round'] === 0;
    echo "<div class='court'>" . law_room($c, $late) . "<ol class='box'>";
    foreach ($room['jury'] as $i => $j) {
        [$trade, $likes, $hates, $tell, $hat] = law_words('jurors')[$j['j']];
        $m = $j['mood'];
        $by = $last[3][$i] ?? 0;
        echo "<li class='m" . ($m > 0 ? 'up' : ($m < 0 ? 'down' : 'mid')) . ($by ? ' moved' : '') . "'><div class='seat'>" . law_portrait(['hat' => $hat, 'coat' => ['#4B3A2C', '#33424A', '#5A2F35', '#3E4636', '#46395A', '#5B4A2A'][$j['j'] % 6]], $j['j'] * 7 + 3, 84, $m)
            . ($by ? "<em class='" . ($by > 0 ? 'nearer' : 'further') . "'>" . ($by > 0 ? '+' : '&minus;') . abs($by) . "<span class='sr'> since the last thing said</span></em>" : '') . '</div><b>' . e($trade) . '</b><strong>' . e(ucfirst(law_words('moods')[$m])) . '</strong><p>' . e($tell) . '</p>'
            . ($j['read'] ? "<p class='notes'>Likes " . law_words('ways')[$likes] . ', cannot stand ' . law_words('ways')[$hates] . '.</p>' : '') . '</li>';
    }
    echo "</ol></div>{$said}";
    if ($p['state'] === 'guilty') {
        $s = law_sentence($p, $c);
        echo "<section class='sentence'><h4 tabindex='-1' data-now>" . e(law_words('judges')[$c['judge']]['name']) . ' asks which it is to be</h4><p>' . round($room['proved'], 1) . ' proved, by weight' . ($room['truth'] ? ', and you owned up, which has been noticed' : '') . '. Either way it is a conviction, and it stays on your record for ' . intdiv(MCC_LAW_SPENT, 86400) . ' days.</p>'
            . $form('sentence', "<button name='way' value='inside' class='ghost'><b>Go inside</b><span>" . $s['minutes'] . ' minutes, less anything that shortens a stay. No fine, and then it is over.</span></button>'
                . "<button name='way' value='terms' class='ghost'><b>A week on probation</b><span>" . money_formatter($s['half']) . " now, and {$s['conditions']} conditions for {$s['days']} days. While it lasts, wages are 10% up and the gym gives 6% more.</span></button>", [], 'two') . '</section>';
    } else {
        $me = streets_player($id);
        $ev = $stage['e'] === null ? null : $c['evidence'][$stage['e']];
        $pros = law_words('prosecutors')[$c['prosecutor']];
        echo "<section class='now'><p class='round'>" . ($stage['at'] === 'open' ? 'Opening' : ($stage['at'] === 'close' ? 'Closing. The last word is yours' : 'Count ' . $room['round'] . ' of ' . count($room['plan']))) . '</p>';
        if ($ev !== null) {
            echo "<div class='count'>" . ($ev['kind'] === 'seen' ? law_witness($ev, 84) : law_exhibit($ev['draw']))
                . "<div><h4 tabindex='-1' data-now>You " . e($ev['why']) . '</h4><p>' . ($ev['kind'] === 'seen' ? e($pros['name']) . ' calls ' . e($ev['who']) . '.' . ($ev['st'] === 'shaken' ? ' The voice is not steady.' : ' They look straight at you.') : e($pros['name']) . ' holds up: ' . e(lcfirst($ev['what'])) . '.' . ($ev['st'] === 'shaken' ? ' It is not held up for long.' : '')) . '</p></div></div>';
        } else {
            echo "<h4 tabindex='-1' data-now>" . ($stage['at'] === 'open' ? 'They are all looking at you. What do they hear first?' : 'It is getting dark, and they would like to go home. What do they take with them?') . '</h4>';
        }
        $buttons = '';
        foreach (law_says($me, $p, $c) as $way => $s) {
            $why = [];
            foreach ($s['parts'] as $k => $n) {
                $why[] = $k . ' ' . ($n > 0 ? '+' : '&minus;') . abs($n);
            }
            $sure = $s['chance'] >= 100;
            $small = $sure ? ['quiet' => 'They prove it, and you gain ' . MCC_COURT_QUIET . ' points on whatever you say next', 'truth' => $room['truth'] ? 'They prove it. Own up twice and only somebody who likes you a good deal will let you go' : 'They prove it, and the judge will go easier on you'][$way] : (implode(', ', $why) ?: 'Nothing for it, and nothing against');
            if ($stage['at'] === 'open' && $way === 'quiet') {
                $small = 'Nothing gained, nothing lost, and ' . MCC_COURT_QUIET . ' points on whatever you say next';
            }
            $buttons .= "<button name='way' value='{$way}'><span><b>" . e($s['label']) . "</b><small><i>" . ucfirst(law_words('ways')[$way]) . ($way === 'law' ? ', ' . $room['law'] . ' left' : '') . '.</i> ' . $small . '</small></span><em>' . ($sure ? 'Sure' : $s['chance'] . '%') . "<i style='--v:{$s['chance']}%'></i></em></button>";
        }
        echo $form('argue', $buttons, ['round' => $room['round']], 'says') . "<p class='quiet'>The figure is how likely it is to come off. What it does to the six of them depends on who they are. Four have to be on your side, and three all is as good as going home.</p></section>";
    }
} elseif ($view === 'case' && !$live) {
    // over: the front page the next morning
    $r = $c['result'];
    [$title, $text] = law_words('verdicts')[$c['verdict']];
    echo $said . "<article class='front'><p><span>" . date('l, j F', $c['closed']) . '</span><span>Late edition</span></p><h4>' . law_front($c) . '</h4>'
        . "<div><p><b>" . e($title) . '.</b> ' . e(law_say($text, law_names($c))) . '</p>';
    if (isset($c['court']['votes'])) {
        echo "<ul class='slips' aria-label='How they voted'>";
        foreach ($c['court']['jury'] as $i => $j) {
            $yes = (int)($c['court']['votes'][$i] ?? 0);
            echo "<li class='" . ($yes ? 'yes' : 'no') . "'><b>" . ($yes ? 'Not guilty' : 'Guilty') . '</b><small>' . e(law_words('jurors')[$j['j']][0]) . '</small></li>';
        }
        echo '</ul>';
    }
    echo '</div></article>';
    $next = $p['closed_at'] + MCC_LAW_REST - $now;
    echo "<p class='quiet'>" . ($next > 0 ? 'Nobody will bring another case against you for ' . time_left($next) . ', whatever you do.' : 'You are an ordinary member of the public again. It will not last.') . " <a href='court.php?v=record'>Your record</a></p>";
} elseif ($view === 'case') {
    $people = "<ul class='people'>";
    foreach ([['On the bench', law_words('judges')[$c['judge']], $c['judge'], law_words('judges')[$c['judge']]['known']], ['For the city', law_words('prosecutors')[$c['prosecutor']], $c['prosecutor'], law_words('prosecutors')[$c['prosecutor']]['known']],
        ['For you', law_words('lawyers')[$c['lawyer']], $c['lawyer'], law_words('lawyers')[$c['lawyer']]['flaw']]] as [$as, $who, $key, $text]) {
        $people .= '<li>' . law_portrait($who, $key) . "<div><small>{$as}</small><b>" . e($who['name']) . '</b><p>' . e($text) . '</p>' . ($as === 'For you' && in_array($p['state'], ['open', 'called'], true) ? "<a href='court.php?v=lawyers'>Find somebody else</a>" : '') . '</div></li>';
    }
    $people .= '</ul>';
    $diary = "<section class='diary'><h4>So far</h4><ol>";
    foreach (array_reverse($c['prep']['diary']) as [$at, $text]) {
        $diary .= '<li><time>' . date('D H:i', (int)$at) . '</time><span>' . e($text) . '</span></li>';
    }
    $diary .= '</ol></section>';

    if ($p['state'] === 'run' || $p['state'] === 'door') {
        $me = streets_player($id);
        $run = $c['prep']['run'];
        $who = law_words('hunters')[$run['who']];
        $face = law_portrait(['hat' => ['toll' => 'bun', 'reed' => 'trilby', 'crow' => 'scarf', 'dace' => 'cap'][$run['who']], 'coat' => '#26262C'], $run['who'], 104, -1);
        if ($p['state'] === 'door') {
            echo "{$said}<section class='door'><svg viewBox='0 0 200 240' aria-hidden='true'><path d='M0 0h200v240H0z' fill='#2A211B'/><path d='M52 28h96v212H52z' fill='#3E2A1C'/><path d='M60 36h80v196H60z' fill='#5B3B22'/><path d='M70 48h60v68H70zM70 130h60v90H70z' fill='#4A2F1B'/><circle cx='131' cy='124' r='5' fill='#C9A24A'/><path d='M52 232h96v8H52z' fill='#F2D98A'/><path d='M76 232h16v8H76zM108 232h16v8h-16z' fill='#17120E'/></svg><div><h4 tabindex='-1' data-now>" . e($who['name']) . ' has found you</h4><p>' . e($who['at']) . '</p>'
                . $form('door', "<button name='way' value='fight'><span><b>Open it, and swing</b><small>On your strength and guard. See them off twice and nobody else will come</small></span><em>" . law_door_odds('fight', $me, $run) . "%<i style='--v:" . law_door_odds('fight', $me, $run) . "%'></i></em></button>"
                    . "<button name='way' value='window'><span><b>Take the window</b><small>On your agility</small></span><em>" . law_door_odds('window', $me, $run) . "%<i style='--v:" . law_door_odds('window', $me, $run) . "%'></i></em></button>"
                    . "<button name='way' value='quiet'><span><b>Get your coat</b><small>You keep the bail money and your teeth. The trial is now</small></span><em>Sure<i style='--v:100%'></i></em></button>", [], 'says') . '<p class="quiet">If it goes badly it is the bail, up to ' . money_formatter(days_share(MCC_RUN_BAIL, $level)) . ' of what is on you, and one more thing for the jury to hear about.</p></div></section>' . $diary;
        } else {
            $dots = '';
            for ($i = 0; $i < MCC_RUN_GAP + 2; $i++) {
                $dots .= '<li' . ($i < $run['gap'] ? " class='have'" : '') . '></li>';
            }
            $left = law_errands_left($c);
            $dis = $left < 1 || !$free ? ' disabled' : '';
            echo "{$said}<section class='run'><h4>{$run['gap']} " . ($run['gap'] === 1 ? 'street' : 'streets') . ' ahead of ' . e($who['name']) . "</h4><p>" . e($who['known']) . "</p><div class='streets'>{$face}<ol aria-hidden='true'>{$dots}</ol>" . art_face_img($id, 104) . "</div>
            <dl class='facts'><div><dt>until they gain a street</dt><dd>" . time_left(max(60, $run['step_at'] - $now)) . '</dd></div><div><dt>until the case goes cold</dt><dd>' . time_left(max(60, $run['cold_at'] - $now)) . "</dd></div><div><dt>moves left today</dt><dd>{$left}</dd></div></dl><ul class='moves'>
            <li><div><b>Lay a false trail</b><p>Buy a ticket and do not use it. " . min(92, MCC_RUN_TRAIL[0] + streets_skill($me['agility'], $level)) . ' times in 100 you gain ' . MCC_RUN_TRAIL[1] . ' streets, and the rest you lose one.</p></div>' . $form('run', "<button name='way' value='trail'{$dis}>" . law_energy($me) . ' energy</button>') . '</li>
            <li><div><b>Hear where they are</b><p>A boy with a bicycle, and one street more. It always works.</p></div>' . $form('run', "<button name='way' value='tip' class='ghost'{$dis}>" . money_formatter(days_share(MCC_RUN_TIP, $level)) . '</button>') . '</li>
            <li><div><b>Leave the city</b><p>Get off the train somewhere else: ' . MCC_RUN_TRIP[0] . ' streets, once in ' . MCC_RUN_TRIP[1] . " hours.</p></div><a class='btn ghost' href='monorail.php'>Travel</a></li></ul>
            <p class='quiet'>Anything loud costs you a street: a fight, a heist, a big crime. Crimes pay 5% more while they are looking for you. However long you stay away, they gain no more than two streets before you are back.</p></section>{$diary}";
        }
    } else {
        $called = $p['state'] === 'called';
        $left = law_errands_left($c);
        $extra = law_extra($id);
        $me = ['money' => (int)$ir['money'], 'maxenergy' => (int)$ir['maxenergy'], 'gang' => (int)$ir['gang']];
        $energy = law_energy($me);
        $off = $called || $left < 1 || !$free || (int)$ir['energy'] < $energy;
        $can = fn (int $cost = 0): string => $off || $cost > $me['money'] ? ' disabled' : '';
        $cost = fn (string $k): int => days_share(MCC_LAW_COSTS[$k], $level);
        $errand = fn (string $way, int $e, string $label, int $price = 0, string $class = 'ghost'): string => $form('errand', "<button name='way' value='{$way}' class='{$class}'{$can($price)}>{$label}" . ($price ? ', ' . money_formatter($price) : '') . '</button>', ['e' => $e]);
        echo $said;
        if ($called) {
            echo "<section class='called'><div><h4>They have called your name</h4><p>The court will wait until " . date('l', $c['trial_at'] + MCC_LAW_CALLED) . '. It takes a few minutes, and you can stop between one thing and the next.</p></div>' . $form('enter', "<button class='big'>Go in</button>") . '</section>';
        } else {
            $pips = str_repeat("<i class='on'></i>", $left) . str_repeat('<i></i>', max(0, MCC_LAW_ERRANDS - $left));
            echo "<dl class='facts'><div><dt>the trial, in</dt><dd>" . time_left(max(60, $c['trial_at'] - $now)) . "</dd></div><div><dt>errands left today</dt><dd>{$left}<span class='pips' aria-hidden='true'>{$pips}</span></dd></div><div><dt>energy for each</dt><dd>{$energy}</dd></div></dl>"
                . (!$free ? "<p class='quiet'>Errands need legs, and yours are " . ((int)$ir['jail'] > 0 ? 'in a cell' : 'in plaster') . '. You can still see to a lawyer, or to a bargain.</p>' : ((int)$ir['energy'] < $energy ? "<p class='quiet'>You are too tired for errands. Energy comes back every five minutes.</p>" : ''));
        }
        echo "<div class='desk'><section class='folder'><header><h4>What they have</h4><span>No. " . str_pad((string)$c['id'], 5, '0', STR_PAD_LEFT) . '</span></header><ul>';
        foreach ($c['evidence'] as $i => $e) {
            $gone = $e['st'] === 'gone';
            $seen = $e['kind'] === 'seen';
            echo "<li class='st-{$e['st']}'>" . ($seen ? law_witness($e, 68) : law_exhibit($e['draw'])) . "<div class='what'><b>You " . e($e['why']) . '</b><p>' . e($seen ? $e['who'] : $e['what']) . '. <span>' . [1 => 'It does not weigh much.', 2 => 'It matters.', 3 => 'This one could sink you.'][$e['w']] . '</span></p>'
                . ($seen && $e['found'] && !$gone ? '<q>' . e(law_words('natures')[$e['nature']][$e['clue']]) . '</q>' : '') . '</div>';
            if ($gone) {
                echo "<strong class='stamp'>" . ($seen ? 'Not coming' : 'Missing') . '</strong></li>';
                continue;
            }
            echo ($e['st'] === 'shaken' ? "<strong class='stamp soft'>Shaken</strong>" : '') . "<div class='acts'>";
            if (!$called) {
                $new = array_diff($seen ? ['talk', 'pay', 'lean'] : ($e['kind'] === 'thing' ? ['clerk', 'self', 'quill'] : ['motion', 'clerk']), $e['tries']);
                if ($seen && !$e['found']) {
                    echo $errand('find', $i, 'Find them', 0, '');
                } elseif ($seen && count($e['tries']) >= 2) {
                    echo '<small>They will not open the door to you again.</small>';
                } else {
                    foreach ($new as $do) {
                        echo match ($do) {
                            'talk' => $errand('talk', $i, 'Talk'), 'pay' => $errand('pay', $i, 'Pay', $cost('pay')), 'lean' => $errand('lean', $i, 'Lean'), 'clerk' => $errand('clerk', $i, 'Pay a clerk to lose it', $cost('clerk')), 'self' => $errand('self', $i, 'Go in and take it'),
                            'motion' => $errand('motion', $i, 'Have it struck out'), 'quill' => ($extra['trust']['quill'] ?? 0) >= MCC_LAW_QUILL + 2 ? $errand('quill', $i, 'Ask Sergeant Quill') : '' };
                    }
                }
            }
            echo '</div></li>';
        }
        echo '</ul></section><aside>' . $people . $diary . '</aside></div>';
        if (!$called) {
            echo "<section class='more'><h4>Other errands</h4><ul class='moves'>";
            if (isset($c['prep']['alibi'])) {
                $a = $c['prep']['alibi'];
                echo '<li><div><b>Your alibi</b><p>' . e(law_words('alibis')[$a['by']][0]) . ', for this: you ' . e($c['evidence'][$a['e']]['why']) . '. ' . e(law_words('alibis')[$a['by']][1]) . '</p></div></li>';
            } else {
                $pick = '';
                foreach ($c['evidence'] as $i => $e) {
                    $pick .= $e['st'] === 'gone' ? '' : "<option value='{$i}'>" . e('You ' . $e['why']) . '</option>';
                }
                $by = '';
                foreach (law_alibis(['gang' => $me['gang']], $extra) as $k => $no) {
                    $price = $k === 'bought' ? $cost('bought') : 0;
                    $by .= "<button name='way' value='{$k}' class='ghost'" . ($no !== '' ? ' disabled' : $can($price)) . '><b>' . e(law_words('alibis')[$k][0]) . '</b><small>' . ($no !== '' ? e($no) : 'Stands up ' . (MCC_LAW_ALIBI[$k] + 6) . ' times in 100' . ($price ? ', ' . money_formatter($price) : '')) . '</small></button>';
                }
                echo "<li class='wide'><div><b>Have been somewhere else</b><p>One alibi, for one thing in the file. It is used in the trial, when that thing comes up.</p></div>" . ($pick === '' ? '' : $form('alibi', "<label for='for'>For</label><select id='for' name='e'>{$pick}</select><div class='by'>{$by}</div>")) . '</li>';
            }
            echo '<li><div><b>Read the jury</b><p>' . (count(array_filter($c['court']['jury'], fn (array $j): bool => (bool)$j['read']))) . ' of the six are in your notes. An afternoon with a tray and a paper hat adds two.</p></div>' . $errand('read', 0, 'Follow them') . '</li>';
            $friends = array_filter($extra['trust'], fn (int $t): bool => $t >= 4);
            echo '<li><div><b>Somebody to speak for you</b><p>' . (isset($c['prep']['friend']) ? e(phone_book()[$c['prep']['friend']]['name']) . ' will. It is worth a little with two of the jury.' : ($friends ? 'Anybody on your phone who trusts you enough. It uses up a little of that.' : 'Nobody on your phone knows you well enough to swear to it. Work for them, and they will.')) . '</p></div>';
            if (!isset($c['prep']['friend']) && $friends) {
                $opts = '';
                foreach ($friends as $k => $t) {
                    $opts .= "<option value='{$k}'>" . e(phone_book()[$k]['name']) . '</option>';
                }
                echo $form('friend', "<select name='way' aria-label='Who'>{$opts}</select><button class='ghost'{$can()}>Ask</button>");
            }
            echo '</li><li><div><b>Send the judge an envelope</b><p>' . (isset($c['prep']['envelope']) ? ($c['prep']['envelope'] === 1 ? 'Sent, and not mentioned.' : 'Sent, and sent back, with a number on it.') : 'Read what they say about ' . e(law_words('judges')[$c['judge']]['name']) . ' first. An honest one will show it to the jury.') . '</p></div>' . (isset($c['prep']['envelope']) ? '' : $errand('envelope', 0, 'Send', $cost('envelope'))) . '</li></ul></section>';
        }
        // the other ways for it to end
        $o = law_offer($p, $c);
        echo "<section class='more'><h4>Other ways for this to end</h4><details id='deal'><summary>Make a bargain</summary><p>" . e(law_words('prosecutors')[$c['prosecutor']]['name']) . ' will take ' . money_formatter($o['fine']) . " and {$o['days']} days of probation, today, in the corridor. It is a conviction, and there is no jail in it. The less there is in the file, the less is asked.</p>" . $form('deal', '<button>Sign for ' . money_formatter($o['fine']) . '</button>', ['fine' => $o['fine']]) . "</details>
        <details id='name'><summary>Give them a name</summary><p>Somebody else&rsquo;s. The file goes in the stove: no fine, no record, no trial. Whoever you name will hear of it, will not trust you again for a long time, and in a few days will send somebody to say so. For " . MCC_LAW_GRASS[0] . ' days your crimes will come off a little less often, since nobody is telling you anything.</p>';
        $names = '';
        foreach ($extra['trust'] as $k => $t) {
            $names .= "<option value='{$k}'>" . e(phone_book()[$k]['name']) . ", who trusts you {$t}</option>";
        }
        echo ($names === '' ? "<p class='quiet'>You do not know anybody that they would want.</p>" : (law_informed_lately($p) ? "<p class='quiet'>You gave them one not long ago. They would like to see how that turns out first.</p>" : $form('inform', "<select name='way' aria-label='Who'>{$names}</select><button class='danger'>Give them up</button>"))) . "</details>
        <details id='skip'><summary>Do not turn up</summary><p>Ottoline Crabbe stood your bail, and will send somebody to fetch you. Stay ahead of them for " . MCC_RUN_COLD . ' days and it all goes cold: no trial, and no conviction. Be caught, and it is the bail money, and one more thing for the jury.</p>' . $form('skip', "<button class='danger'" . ((int)$ir['jail'] > 0 ? ' disabled' : '') . '>Pack a bag</button>') . "</details></section>
        <p class='quiet'>Other players can stand up for you: up to three, and each is worth a little with the jury. This is the page to send them: <a href='court.php?c={$c['id']}'>court.php?c={$c['id']}</a></p>";
    }
}

// ---- lawyers
if ($view === 'lawyers') {
    $can = $c !== null && in_array($p['state'], ['open', 'called'], true);
    echo "<p class='lede'>" . ($can ? 'You can change your mind until you go in. A fee that has been paid stays paid.' : 'You have no case to give them. A week&rsquo;s retainer means one of them is already yours when you do.') . "</p>{$said}<ul class='brass'>";
    foreach (law_words('lawyers') as $k => $l) {
        $fee = law_fee($k, $level, $p);
        $keep = law_retainer($k, $level);
        $mine = law_retained($p, $k);
        echo '<li>' . law_portrait($l, $k, 96, 1) . '<div><h4>' . e($l['name']) . ($mine ? " <span class='tag gold'>Yours until " . date('l', $p['retained_until']) . '</span>' : '') . ($can && $c['lawyer'] === $k ? " <span class='tag good'>Has your file</span>" : '') . '</h4><p>' . e($l['style']) . '</p><p class="flaw">' . e($l['flaw']) . '</p><p class="tastes">' . $tastes($l['likes'])
            . ($k === 'pike' ? ' ' . ($p['pike'] ? 'He has learned from ' . ($p['pike'] === 1 ? 'one trial' : $p['pike'] . ' trials') . ' of yours: +' . 2 * $p['pike'] . ' on everything.' : 'Everything he says is a little less likely to come off, until he has learned.') : '') . "</p></div><div class='fees'>"
            . ($can && $c['lawyer'] !== $k ? $form('hire', "<button name='way' value='{$k}'" . ($fee > (int)$ir['money'] ? ' disabled' : '') . '>Hire, ' . ($fee ? money_formatter($fee) : 'free') . '</button>') : ($can ? '' : '<span>' . ($fee ? money_formatter($fee) : 'Free') . '<small>a case</small></span>'))
            . ($l['fee'] > 0 ? $form('retain', "<button name='way' value='{$k}' class='ghost'" . ($keep > (int)$ir['money'] || (law_retained($p) && !$mine) ? ' disabled' : '') . '>' . ($mine ? 'Another week, ' : 'Keep for a week, ') . money_formatter($keep) . '</button>') : '') . '</div></li>';
    }
    echo "</ul><p class='quiet'>On a retainer: half price for a trial, and a tenth off any time you are given inside, whatever it is for. It runs out by itself and nothing is taken without asking.</p>";
}

// ---- the public list, or one case off it
if ($view === 'list' && $docket > 0) {
    $d = law_case($docket);
    if ($d === null) {
        echo "{$said}<section class='none'>" . law_exhibit('ledger') . "<div><h4>There is no such case</h4><p>The clerk has looked twice. <a href='court.php?v=list'>The list</a></p></div></section>";
    } else {
        $stood = $db->all('SELECT `s`.`userid`, `u`.`username` FROM `v4_law_stood` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`case_id` = ? ORDER BY `s`.`at`', [$docket]);
        $their = "<a href='viewuser.php?u={$d['userid']}'>" . e($d['username']) . '</a>';
        echo "{$said}<section class='folder public'><header><h4>The city against {$their}</h4><span>No. " . str_pad((string)$docket, 5, '0', STR_PAD_LEFT) . '</span></header><p>Before ' . e(law_words('judges')[$d['judge']]['name']) . '. For the city, ' . e(law_words('prosecutors')[$d['prosecutor']]['name']) . '. For ' . e($d['username']) . ', ' . e(law_words('lawyers')[$d['lawyer']]['name']) . '. '
            . ($d['state'] === 'done' ? 'It ended on ' . date('j F', $d['closed']) . ': ' . e(strtolower(law_words('verdicts')[$d['verdict']][0])) . '.' : ($d['state'] === 'run' ? 'Skipped bail. Nobody knows where they are, and nobody is saying.' : ($d['trial_at'] > $now ? 'The trial is on ' . date('l', $d['trial_at']) . '.' : 'The jury is in.'))) . '</p><ul>';
        foreach ($d['evidence'] as $e) {
            echo '<li>' . law_exhibit($e['kind'] === 'seen' ? 'photo' : $e['draw']) . "<div class='what'><b>That they " . e(preg_replace('/\byou were\b/', 'they were', (string)preg_replace('/^(while out on bail, )?were\b/', '$1were', $e['why']))) . '</b></div></li>';
        }
        echo '</ul>';
        if ($stood) {
            echo "<p class='stood'>Standing up for them: " . implode(', ', array_map(fn (array $w): string => "<a href='viewuser.php?u={$w['userid']}'>" . e($w['username']) . '</a>', $stood)) . '.</p>';
        }
        if ($d['state'] === 'open' && $d['userid'] !== $id && !isset($d['court']['round'])) {
            echo '<div class="stand"><p>You can tell the jury that you know them, and that they are better than this. Once a week, for one person. ' . (law_record($p) ? 'You have a record yourself, so it will count for less.' : 'You have a clean sheet, and that will count.') . '</p>' . play_form('court.php?c=' . $docket, 'court', '<button>Stand up for them</button>', ['do' => 'stand', 'e' => $docket], '', $token) . '</div>';
        }
        echo "</section><p><a href='court.php?v=list'>Back to the list</a></p>";
    }
} elseif ($view === 'list') {
    $open = $db->all("SELECT `c`.`id`, `c`.`userid`, `c`.`state`, `c`.`judge`, `c`.`trial_at`, `c`.`headline`, `u`.`username` FROM `v4_law_cases` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` WHERE `c`.`state` IN ('open', 'run') ORDER BY `c`.`trial_at` DESC LIMIT 20");
    $done = $db->all("SELECT `c`.`id`, `c`.`userid`, `c`.`verdict`, `c`.`result`, `c`.`closed`, `u`.`username` FROM `v4_law_cases` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` WHERE `c`.`state` = 'done' ORDER BY `c`.`closed` DESC LIMIT 12");
    echo "{$said}<p class='lede'>Pinned up outside, where anybody can read it.</p><div class='board'><section class='sheet'><h4>To be heard</h4><table><tbody>";
    foreach ($open as $o) {
        echo "<tr><td>" . art_face_img((int)$o['userid'], 40) . "</td><td><a href='court.php?c={$o['id']}'>The city against " . e($o['username']) . '</a><small>' . e(law_words('judges')[$o['judge']]['name']) . '</small></td><td>' . ($o['state'] === 'run' ? '<b>Skipped bail</b>' : ((int)$o['trial_at'] > $now ? date('l', (int)$o['trial_at']) : '<b>Today</b>')) . '</td></tr>';
    }
    $s = law_service(date('Y-m-d'));
    echo "<tr><td class='any'>" . ui_icon('hall', 24) . "</td><td><a href='court.php?v=jury'>" . e($s['title']) . "</a><small>There is an empty seat in the jury box</small></td><td><b>Today</b></td></tr></tbody></table>" . ($open ? '' : "<p>None of it is anybody that you know. That is rare, and it will pass.</p>") . "</section><section class='sheet over'><h4>Heard</h4><ul>";
    foreach ($done as $o) {
        echo "<li><a href='court.php?c={$o['id']}'>" . ($o['verdict'] === 'grass' ? e($o['username']) . ': the file is missing' : law_front($o)) . '</a><small>' . date('j M', (int)$o['closed']) . '</small></li>';
    }
    foreach ([1, 2, 3] as $ago) {
        $s = law_service(date('Y-m-d', $now - $ago * 86400));
        echo '<li><span>' . e($s['title']) . ': ' . ($s['others'] >= 3 ? 'guilty' : 'not guilty') . (($s['others'] >= 3) !== ($s['truth'] === 1) ? ', and the jury was wrong' : '') . '</span><small>' . date('j M', $now - $ago * 86400) . '</small></li>';
    }
    echo '</ul></section></div>';
}

// ---- jury service
if ($view === 'jury') {
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', $now - 86400);
    $votes = $db->row('SELECT SUM(`day` = ? AND `userid` = ?) AS `sat`, MAX(IF(`day` = ? AND `userid` = ?, `guilty`, NULL)) AS `mine`, SUM(`day` = ?) AS `n`, SUM(`day` = ? AND `guilty` = 1) AS `g`, SUM(`userid` = ? AND `day` < ?) AS `all_mine`, SUM(`userid` = ? AND `day` < ? AND `was_right` = 1) AS `hits` FROM `v4_law_votes` WHERE `day` IN (?, ?) OR `userid` = ?',
        [$today, $id, $yesterday, $id, $yesterday, $yesterday, $id, $today, $id, $today, $today, $yesterday, $id]) ?? [];
    $s = law_service($today);
    $y = law_service($yesterday);
    $barred = $live || law_record($p) > 0;
    echo "{$said}<div class='serve'><section class='today'><h4>" . e($s['title']) . '</h4><p>' . e($s['what']) . '</p><ol>';
    foreach ($s['facts'] as $f) {
        echo '<li>' . e($f) . '</li>';
    }
    echo '</ol>';
    if ((int)($votes['sat'] ?? 0)) {
        echo "<p class='done'><b>You have had your say.</b> What really happened is in tomorrow&rsquo;s paper, and here.</p>";
    } elseif ($barred) {
        echo "<p class='done'><b>You may not sit.</b> Nobody with a conviction, or with a trial of their own, is let into the box. A record is three weeks old before they stop asking.</p>";
    } else {
        echo $form('serve', "<button name='way' value='guilty'" . ($free ? '' : ' disabled') . ">Guilty</button><button name='way' value='not'" . ($free ? '' : ' disabled') . ">Not guilty</button>", ['day' => $today], 'vote') . "<p class='quiet'>A juror is paid " . money_formatter(days_share(MCC_LAW_COSTS['juror'], $level)) . ' for the day, right or wrong.</p>';
    }
    $n = (int)($votes['n'] ?? 0) + 5;
    $g = (int)($votes['g'] ?? 0) + $y['others'];
    $mine = $votes['mine'] ?? null;
    $hits = (int)($votes['hits'] ?? 0);
    echo "</section><aside><h4>Yesterday</h4><p><b>" . e($y['title']) . '.</b> ' . e($y['what']) . "</p><p class='truth'>" . ($y['truth'] ? 'They did it.' : 'They did not do it.') . ' ' . e($y['why']) . "</p><p>{$g} of {$n} said guilty." . ($mine === null ? '' : ' You said ' . ((int)$mine ? 'guilty' : 'not guilty') . ', and you were ' . (((int)$mine === 1) === ($y['truth'] === 1) ? 'right.' : 'wrong.')) . '</p><h4>Your eye</h4><p>' . ($hits === 0 && (int)($votes['all_mine'] ?? 0) === 0 ? 'You have not sat yet.' : "Right {$hits} " . ($hits === 1 ? 'time' : 'times') . ' in ' . (int)$votes['all_mine'] . '.') . ' People who are right five times learn what a juror looks like when they have made up their mind: one of your own jury is in your notes from the start, and two after ten. ' . ($hits >= 10 ? 'You have both.' : ($hits >= 5 ? 'You have one.' : '')) . '</p></aside></div>';
}

// ---- the record
if ($view === 'record') {
    $n = law_record($p);
    echo "{$said}<div class='record'><section class='card'><div class='mug'>" . art_face_img($id, 132) . '<span>' . str_pad((string)$id, 6, '0', STR_PAD_LEFT) . '</span></div><div><h4>' . ['Nothing known', 'Known to the police', 'Known to everybody', 'A professional'][min(3, $n)] . '</h4><p>'
        . ($n ? "{$n} " . ($n === 1 ? 'conviction that counts' : 'convictions that count') . '. The wrong sort of people trust you with more, and the right sort with less.' : 'Honest people will employ you, and dishonest ones wonder about you.') . "</p><dl class='facts'><div><dt>crimes and heists</dt><dd>" . ($n ? '+' . 2 * min(3, $n) . '%' : 'as usual') . '</dd></div><div><dt>wages</dt><dd>' . ($n ? '&minus;' . 4 * min(3, $n) . '%' : 'as usual') . '</dd></div><div><dt>jury service</dt><dd>' . ($n ? 'barred' : 'welcome') . '</dd></div></dl></div></section>';
    if ($p['terms_until'] > $now) {
        $t = $p['terms'];
        echo "<section class='terms'><h4>On probation until " . date('l', $p['terms_until']) . "</h4><p>Wages are 10% up and the gym gives 6% more, since you are home early. Break something once and it is written down; twice, and it is a fine; three times, and it is 20 minutes inside. Keep to all of it and the conviction counts for ten days less.</p><ul class='moves'>";
        foreach ($t['keep'] as $k) {
            [$name, $text] = law_words('terms')[$k];
            $visit = $k === 'book' || $k === 'work';
            $been = in_array(date('Y-m-d'), $t['done'], true);
            echo '<li><div><b>' . e($name) . '</b><p>' . e($text) . ($visit ? ' ' . count($t['done']) . ' of ' . $t['need'] . ' done.' : '') . '</p></div>' . ($visit && count($t['done']) < $t['need'] ? ($been ? "<span class='shut'>Tomorrow</span>" : $form('visit', '<button' . ($free ? '' : ' disabled') . '>' . ($k === 'book' ? 'Sign' : 'Do a shift') . '</button>')) : ($visit ? "<span class='tag good'>Done</span>" : '')) . '</li>';
        }
        echo '</ul><p>' . ['Nothing has been written down.', 'One thing has been written down.', 'Two things have been written down. There is no three.'][min(2, $t['strikes'])] . '</p></section>';
    }
    foreach ($p['owed'] as $o) {
        echo "<section class='owed'><div><h4>" . e(phone_book()[$o['who']]['name']) . ' knows it was you</h4><p>You gave them up. In a day or two, somebody will come to see you about it. Money would stop them.</p></div>' . $form('square', '<button>Square it, ' . money_formatter(days_share(MCC_LAW_GRASS[2], $level)) . '</button>') . '</section>';
    }
    echo "<section class='history'><h4>The sheet</h4>";
    if (!$p['rap']) {
        echo '<p>Blank, on both sides.</p>';
    } else {
        echo '<ol>';
        foreach ($p['rap'] as [$at, $verdict, $guilty, $case]) {
            $counts = $guilty && $at + MCC_LAW_SPENT > $now;
            echo '<li' . ($counts ? " class='counts'" : '') . '><time>' . date('j M', $at) . "</time><a href='court.php?c={$case}'>" . e(law_words('verdicts')[$verdict][0]) . '</a><small>' . ($counts ? 'counts for ' . time_left($at + MCC_LAW_SPENT - $now) . ' more' : ($guilty ? 'spent' : 'not a conviction')) . '</small></li>';
        }
        echo '</ol>';
    }
    if ($n > 0) {
        $sum = days_share(MCC_LAW_COSTS['seal'], $level);
        echo "<div class='seal'><p>A clerk in the cellar will let the damp get at one of them, the oldest, for " . money_formatter($sum) . '.</p>' . ($live || $p['terms_until'] > $now ? "<span class='shut'>Not while the court wants you</span>" : $form('seal', "<button class='ghost'" . ($sum > (int)$ir['money'] ? ' disabled' : '') . '>Pay the clerk</button>')) . '</div>';
    }
    echo '</section>';
    if ($p['habits']) {
        arsort($p['habits']);
        echo "<section class='habits'><h4>The prosecutor&rsquo;s card on you</h4><p>What you leaned on last time is expected next time. It is forgotten slowly, by not doing it.</p><ul>";
        foreach ($p['habits'] as $way => $k) {
            echo '<li>' . ucfirst(law_words('ways')[$way]) . '<b>&minus;' . min(MCC_COURT_CARD[1], MCC_COURT_CARD[0] * $k) . '</b></li>';
        }
        echo '</ul></section>';
    }
    echo "<p class='tally'>" . ($p['cases'] ? "Charged {$p['cases']} " . ($p['cases'] === 1 ? 'time' : 'times') . ". Walked free {$p['walked']}, convicted {$p['guilty']}, bail skipped {$p['skipped']}." : 'You have never been charged with anything.') . '</p></div>';
}
echo $trial ? $back : '', '</div>';
$h->endpage();
