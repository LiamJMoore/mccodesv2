<?php
declare(strict_types=1);
/**
 * LMCodes: funny money. The cellar with the press in it, the counters of this city as they look from the door, and the odd note in
 * your change (?at=change). The work is in engine/mods/Funny.php, the pictures in FunnyArt.php. Nothing here is how it is done.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$id = (int)$userid;
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['plate', 'proof', 'paper', 'run', 'collect', 'move', 'melt', 'pass', 'look', 'spend', 'hand'], '', $_POST);
    if ($do === '' || !verify_csrf_code('funny', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $said = funny_act($id, $do);
        player_refresh();
    }
}

/** Do what was pressed, and say what came of it. */
function funny_act(int $id, string $do): string
{
    $marks = array_values(array_filter((array)($_POST['mark'] ?? []), 'is_string'));
    $k = in_int('k', 0, $_POST);
    $r = match ($do) {
        'plate' => funny_plate($id, in_str('hand', 8, '', $_POST)), 'proof' => funny_proof($id, $marks), 'paper' => funny_paper_buy($id), 'run' => funny_run($id, in_int('n', 0, $_POST), in_str('pace', 6, '', $_POST) === 'brisk'),
        'collect' => funny_collect($id), 'move', 'melt' => funny_move($id, $do === 'melt'), 'pass' => funny_pass($id, in_str('place', 8, '', $_POST), in_int('n', 0, $_POST), in_str('sign', 8, '', $_POST)),
        'look' => funny_look($id, $k, $marks), 'spend', 'hand' => funny_stray_do($id, $k, $do)
    };
    if (is_string($r)) {
        return play_outcome('info', 'No', e($r));
    }
    $cash = isset($r['money']) && $r['money'] !== 0 ? ['money' => $r['money']] : [];
    $names = fn (array $x): string => implode(', ', array_map(fn (string $t): string => lcfirst(FUNNY_TELLS[$t][0]), $x));
    if ($do === 'pass') {
        $who = ucfirst(e($r['who']));
        $jail = (int)($GLOBALS['mcc_funny_jail'] ?? 0);
        return match ($r['state']) {
            'passed' => play_outcome('win', 'Taken', [$who . ' does not so much as look up. ' . $r['n'] . ' notes lighter, you walk out at the speed of an honest person.', $who . ' says "Lovely", and means the weather.', $who . ' counts them twice, which is once more than they looked at them.'][random_int(0, 2)], $cash),
            'back' => play_outcome('lose', 'Handed back', "{$who} holds one up, and then holds you up beside it. \"Not this one,\" they say. You leave " . ($r['lost'] === 1 ? 'one' : $r['lost']) . ' behind in the hurry.'),
            default => play_outcome('lose', 'Caught', "{$who} rings a bell you had not noticed. All of them are gone, and there is heat." . ($r['home'] ? ' Then somebody follows you home: half of what was under the floorboard goes with them, and the plate has been sat on.' : '') . ($jail > 0 ? " The police knew the face already. You are inside for {$jail} minutes." : ''))
        };
    }
    return match ($do) {
        'plate' => play_outcome('win', 'A plate', e($r['name']) . ' hands it over in a tea towel. Pull a proof and look at it before you do anything else: there is always something.', $cash),
        'proof' => play_outcome($r['right'] > 0 ? 'win' : 'lose', $r['right'] === FUNNY_FLAWS ? 'All ' . FUNNY_FLAWS : "{$r['right']} of " . FUNNY_FLAWS, ($r['missed'] ? 'You missed ' . $names($r['missed']) . '. ' : 'Nothing got past you. ') . ($r['by'] >= 0 ? "The plate is {$r['by']} points the better for it." : 'You have scraped at things that were right, and the plate is ' . -$r['by'] . ' points the worse.')),
        'paper' => play_outcome('info', 'A parcel', FUNNY_PAPER[0] . ' sheets, labelled "Hymns".', $cash),
        'run' => play_outcome('info', 'It goes round', "It thumps, and goes round, and thumps. {$r['n']} notes will be dry in " . time_left($r['due'] - time()) . '.'),
        'collect' => play_outcome('win', "{$r['n']} notes", funny_quality_word($r['quality']) . '. They go under the loose floorboard.'),
        'move' => play_outcome('info', 'Moved', 'Four men, a van, and no questions.', $cash), 'melt' => play_outcome('info', 'Melted', 'It makes a small, dull lump. You keep it as a paperweight, and tell nobody what it was.'),
        'look' => $r['right'] ? play_outcome('win', 'You are right', $r['false'] ? 'It is as false as a promise. Hand it in like this and the bank pays for the lesson.' : 'It is perfectly good. It has just had a hard life.') : play_outcome('lose', 'You are not sure', 'You look until all of it looks wrong. That was not it, whatever it was.'),
        'spend' => $r['did'] === 'refused' ? play_outcome('lose', 'They do not want it', 'It is torn across, in front of the whole queue.' . ($r['knew'] ? ' You did know, and it shows: a little heat.' : '')) : play_outcome('win', 'Spent', 'It is somebody else\'s note now.', $cash),
        default => play_outcome('info', 'Handed in', !$r['false'] ? 'The bank looks at it, and at you, and gives you another just like it. It was good.' : ($r['knew'] ? 'You show them where. They pay you for it, and write your name down in the pleasant book.' : 'It is false, they say, and thank you, and good day. They do not pay for thinking so.'), $cash)
    };
}

/** A note to mark, over a good one to compare it with. $most is how many may be marked. */
function funny_marks(array $wrong, int $seed, string $title): string
{
    $tag = funny_tag($seed);
    $zones = $list = '';
    foreach (FUNNY_ZONES as $k => [$x, $y, $w, $hh]) {
        $zones .= "<label for='m{$tag}-{$k}' title='" . e(FUNNY_TELLS[$k][0]) . "' style='left:" . round($x / 6, 2) . '%;top:' . round($y / 2.6, 2) . '%;width:' . round($w / 6, 2) . '%;height:' . round($hh / 2.6, 2) . "%' class='z-{$k}'></label>";
        $list .= "<label><input type='checkbox' id='m{$tag}-{$k}' name='mark[]' value='{$k}' /><span>" . e(FUNNY_TELLS[$k][0]) . '</span></label>';
    }
    return "<div class='compare' tabindex='0' role='group' aria-label='The two notes'><figure>" . funny_note([], 7, 'A good note, to compare') . "<figcaption>A good one</figcaption></figure><figure class='this'><div class='zones'>" . funny_note($wrong, $seed, $title) . $zones . "</div><figcaption>{$title}</figcaption></figure></div><fieldset class='tells'><legend>What is wrong with it?</legend>{$list}</fieldset>";
}

$token = request_csrf_code('funny');
$press = fn (string $do, string $label, array $more = [], string $class = 'ghost', string $inner = ''): string => play_form('funny.php', 'funny', $inner . "<button class='{$class}'>{$label}</button>", ['do' => $do] + $more, '', $token);
$level = (int)$ir['level'];
$city = (int)$ir['location'];
$now = time();
$f = funny_get($id);
$face = funny_face($level);
$has = $f['quality'] > 0;
$here = $f['city'] === $city;
$q = funny_quality($f, $now);
$wet = $f['run_n'] > 0 && $f['run_due'] > $now;
$about = funny_about($city, $now);

echo "<h3>Funny money</h3>{$said}<section class='cellar-view'>" . funny_cellar($has, $f['run_n'], $wet, $f['paper'], $f['notes']) . '</section>';
if ($level < FUNNY_DOOR && !$f['strays']) {
    echo '<p class="lede">There is a cellar, and there is a man who knows a man. Neither will see you before level ' . FUNNY_DOOR . '.</p>';
    $h->endpage();
    exit;
}

// ---- the odd note in the change: first, when that is what they came for or there is nothing else to show
$change = '';
foreach ($f['strays'] as $s) {
    $what = $s['l'] === 0 ? '' : ($s['l'] === 1 ? ($s['f'] === 1 ? 'You know what is wrong with it.' : 'You know it is good.') : 'You have looked, and you are not sure.');
    $k = ['k' => funny_tag($s['k'])];
    $change .= "<div class='stray'>" . ($s['l'] === 0
        ? $press('look', 'That is what is wrong', $k, 'big', funny_marks(funny_stray_wrong($s), $s['k'], 'Yours') . "<p class='quiet'>Mark two things if it is false, or nothing if you think it is good. One look.</p>")
        : funny_note(funny_stray_wrong($s), $s['k'], 'The odd note'))
        . "<p>{$what} It says it is worth " . money_formatter($s['v']) . '.</p><div class="acts">' . $press('spend', 'Spend it', $k) . $press('hand', 'Hand it in at the bank', $k) . '</div></div>';
}
if ($change !== '') {
    $change = "<section class='change' id='change'><h4>In your change</h4><p>Somebody gave you this, and is a long way off by now. Three in four are false.</p>{$change}</section>";
}
$first = in_str('at', 8, '', $_GET) === 'change' || $level < FUNNY_DOOR;
echo $first ? $change : '';
if ($level < FUNNY_DOOR) {
    $h->endpage();
    exit;
}

// ---- the press
$hands = '';
foreach (FUNNY_HANDS as $k => [$name, $good, $price, $from, $about_them]) {
    $hands .= "<li><div><b>{$name}</b><p>{$about_them}</p><small>" . funny_quality_word($good) . '.</small></div>' . ($level < $from ? "<small>From level {$from}</small>" : $press('plate', money_formatter(funny_price($price, $level)), ['hand' => $k], $has ? 'ghost' : 'gold')) . '</li>';
}
$engravers = "<ul class='hands'>{$hands}</ul>";
if (!$has) {
    echo "<section class='begin'><div><h4>First, a plate</h4><p>Somebody cuts it, you pull notes off it, and you get rid of them, a few at a time, in places where nobody looks. The notes are only ever notes: nobody will take them off you as money, no bank and no friend.</p><p class='quiet'>A plate goes out of date in a few weeks. Being caught costs notes, heat, and a night in a cell if you were wanted already.</p></div>{$engravers}</section>";
} else {
    $where = e(city_name($f['city']));
    echo "<section class='press'><div class='plate'><h4>The press</h4><p class='grade'>" . funny_quality_word($q) . '.</p><dl class="about"><div><dt>Cut by</dt><dd>' . (FUNNY_HANDS[$f['hand']][0] ?? 'Nobody knows') . '</dd></div><div><dt>The plate</dt><dd>' . (int)round($q) . ' of 100</dd></div><div><dt>Where</dt><dd>' . $where . "</dd></div><div><dt>Paper</dt><dd>{$f['paper']} sheets</dd></div><div><dt>Under the floorboard</dt><dd>{$f['notes']} notes" . ($f['notes'] > 0 ? ", {$f['notes_quality']} of 100" : '') . '</dd></div></dl></div><div class="work">';
    if ($f['proofed'] === 0) {
        echo '<h4>Pull a proof</h4><p>' . FUNNY_FLAWS . ' things are wrong with it. Each one you find is ' . FUNNY_PROOF[0] . ' points; each thing you correct that was right costs ' . -FUNNY_PROOF[1] . '. Copper forgives once.</p>';
    } elseif ($f['run_n'] > 0) {
        echo $wet ? "<h4>The ink is wet</h4><p>{$f['run_n']} notes on the line. " . time_left($f['run_due'] - $now) . ' to go.</p>' : "<h4>Dry</h4><p>{$f['run_n']} notes on the line in {$where}.</p>" . ($here ? $press('collect', 'Take them down', [], 'big') : "<p class='quiet'>They will wait until you are there.</p>");
    } elseif (!$here) {
        echo "<h4>It is in {$where}</h4><p>You are not. Go there, or have it brought.</p>";
    } else {
        $opts = '';
        foreach (FUNNY_RUNS as $n => $hours) {
            $ok = $f['paper'] >= $n && $f['notes'] + $n <= FUNNY_SHELF;
            $opts .= "<label" . ($ok ? '' : " class='shut'") . "><input type='radio' name='n' value='{$n}' required" . ($ok ? '' : ' disabled') . ($ok && $n === 12 ? ' checked' : '') . " /><span><b>{$n} notes</b><small>{$hours} hours</small></span></label>";
        }
        echo '<h4>A run</h4>' . $press('run', 'Turn the handle', [], 'big', "<fieldset class='runs'><legend>How many</legend>{$opts}</fieldset><fieldset class='runs two'><legend>How</legend><label><input type='radio' name='pace' value='slow' checked /><span><b>With care</b><small>As good as the plate</small></span></label><label><input type='radio' name='pace' value='brisk' /><span><b>In a hurry</b><small>Half the time, " . FUNNY_BRISK[1] . ' points worse</small></span></label></fieldset>');
    }
    echo '<div class="acts">' . $press('paper', FUNNY_PAPER[0] . ' sheets of paper, ' . money_formatter(funny_paper_price($level))) . (!$here && $f['run_n'] === 0 ? $press('move', 'Bring the press here, ' . money_formatter(funny_price(FUNNY_MOVE, $level))) : '') . '</div></div></section>';
    if ($f['proofed'] === 0) {
        echo "<section class='proof'>" . $press('proof', 'Correct the plate', [], 'big', funny_marks(funny_wrong($f['seed'], FUNNY_FLAWS), $f['seed'], 'Your proof')) . '</section>';
    }
}

// ---- the counters
$left = FUNNY_PASSES - count($f['passes']);
echo "<section class='town'><h4>Who looks closely today, in " . e(city_name($city)) . "</h4><p><b>" . funny_word($about) . '</b> in this city: a note buys ' . money_formatter((int)round($face * funny_rate($about))) . ', where a good one buys ' . money_formatter($face) . '. The more there are, the harder everybody looks. Half of them are found out in a day.</p><p class="quiet">'
    . ($f['notes'] > 0 ? ($left > 0 ? "{$left} more " . ($left === 1 ? 'counter' : 'counters') . ' today. What you see from the door is true, and changes at noon and at midnight.' : 'That is ' . FUNNY_PASSES . ' counters today, and your hands have started to look guilty. Tomorrow.') : 'You have no notes to pass. It costs nothing to look.') . '</p><ul class="tills">';
foreach (funny_places($city, $about, $now) as $k => $p) {
    $been = $f['passes'][$k] ?? 0;
    $form = '';
    if ($been > 0) {
        $form = "<p class='been'>" . ['', 'Taken, today.', 'Handed back, today.', 'Caught here, today.'][$been] . '</p>';
    } elseif ($f['notes'] >= min(FUNNY_SIZES) && $left > 0) {
        foreach (FUNNY_SIZES as $word => $n) {
            if ($n <= $p['most'] && $n <= $f['notes']) {
                $form .= "<button name='n' value='{$n}' class='ghost'>" . ucfirst($word) . "<small>{$n}, for " . money_formatter((int)round($n * $face * funny_rate($about) * $p['share'])) . '</small></button>';
            }
        }
        $form = play_form('funny.php', 'funny', $form, ['do' => 'pass', 'place' => $k, 'sign' => funny_sign_key($p)], 'sizes', $token);
    }
    $name = $p['resident'] > 0 ? "<a href='viewuser.php?u={$p['resident']}'>" . e($p['name']) . '</a>' : e($p['name']);
    echo '<li>' . funny_counter($k) . "<div><b>{$name}</b><p class='sign'>" . e($p['sign']) . "</p><small>{$p['buys']}</small></div>{$form}</li>";
}
echo '</ul></section>' . ($first ? '' : $change);
if ($has) {
    echo '<details class="more"><summary>Another plate</summary><p>The old one is melted down for it. A better one is no use to somebody who is not careful, and every use to somebody who is.</p>' . $engravers . '<div class="acts">' . $press('melt', 'Melt this one, and have done with it', [], 'danger') . '</div></details>';
}
echo "<section class='last'><p class='quiet'>" . ($f['passed'] > 0 ? "You have passed {$f['passed']} notes in your time, for " . money_formatter($f['made']) . ', and been caught ' . ($f['caught'] === 1 ? 'once' : "{$f['caught']} times") . '. ' : '') . "A press in a cellar makes a splendid photograph. Somebody may be <a href='dirt.php'>standing at the window</a>.</p></section>";
$h->endpage();
