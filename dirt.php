<?php
declare(strict_types=1);
/**
 * LMCodes: the darkroom. The prints on the line, what to do with each, the envelope on your own mat, and where to stand with a
 * camera. The work is in engine/mods/Dirt.php and DirtAsk.php, the pictures in DirtArt.php. ?p=<id> takes one down to look at.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$id = (int)$userid;
$said = '';
$pick = in_int('p', 0, $_GET);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['look', 'closer', 'take', 'leave', 'send', 'paper', 'up', 'down', 'give', 'burn', 'buy', 'counter', 'yes', 'done', 'no', 'ask', 'steal', 'square', 'report'], '', $_POST);
    $pick = in_int('p', 0, $_POST);
    if ($do === '' || !verify_csrf_code('dirt', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        [$said, $pick] = darkroom_act($id, $do, $pick);
        player_refresh();
    }
}

/** Do what was pressed. [what to say, the print to show] */
function darkroom_act(int $id, string $do, int $p): array
{
    $a = in_int('a', 0, $_POST);
    if ($do === 'send') {
        $want = in_str('want', 8, '', $_POST);
        $step = preg_match('/^money([123])$/', $want, $m) ? (int)$m[1] : 0;
        $r = dirt_send($id, $p, $step > 0 ? 'money' : $want, $step, in_int('line', -1, $_POST), in_int('hide', -1, $_POST));
    } else {
        $r = match ($do) {
            'look' => dirt_look($id, in_str('spot', 8, '', $_POST)),
            'closer', 'take', 'leave' => dirt_step($id, in_int('s', 0, $_POST), in_int('step', 0, $_POST), $do),
            'paper' => dirt_paper($id, $p), 'up', 'down' => dirt_counter($id, $p, $do === 'up'), 'give' => dirt_give($id, $p), 'burn' => dirt_burn($id, $p),
            'buy' => dirt_print_buy($id, in_int('slot', -1, $_POST), in_str('seen', 10, '', $_POST)), 'counter' => dirt_counter_buy($id, $p),
            'yes' => dirt_yes($id, $a), 'done' => dirt_favour_done($id, $a), 'no' => dirt_no($id, $a), 'ask' => dirt_ask_about($id, $a, in_str('what', 5, '', $_POST)),
            'steal' => dirt_steal($id, $a, in_int('hide', -1, $_POST)), 'square' => dirt_square($id, $a), 'report' => dirt_report($id, $a)
        };
    }
    if (is_string($r)) {
        return [play_outcome('info', 'No', $r), $p];
    }
    $name = e($r['name'] ?? '');
    $cash = isset($r['money']) && $r['money'] !== 0 ? ['money' => $r['money']] : [];
    $one = fn (string $tone, string $title, string $text, array $gains = []): array => [play_outcome($tone, $title, $text, $gains), 0];
    return match ($do) {
        'look' => isset($r['nothing']) ? $one('info', 'Nothing', e($r['nothing'])) : ['', 0],
        'closer', 'take', 'leave' => match (true) {
            isset($r['spotted']) => $one('lose', 'Gone', e($r['spotted'])),
            isset($r['took']) => [play_outcome('win', 'You have it', 'It comes up in the tray, slowly, and then all at once. There is only the one.'), $r['took']],
            isset($r['left']) => $one('info', 'You go home', 'Whatever it was, it was none of your business. That is one way to look at it.'),
            default => ['', 0]
        },
        'send' => $one('win', 'It is on its way', $r['alone'] ? "A boy on a bicycle has it. {$name} will want a few hours to think." : "It is on {$name}'s mat, and there is no name on it. They have at least " . DIRT_SEEN . ' hours from when they next look in. They may pay. They may come looking.'),
        'paper' => $one('win', 'Sold to the picture desk', "{$name} will be in the next edition.", $cash),
        'up' => [play_outcome('info', 'On the counter', 'It will be there until somebody wants it, at ' . money_formatter($r['price']) . '. You can take it down again.'), $p],
        'down' => [play_outcome('info', 'Back on the line', 'Nobody saw. Well, some people saw.'), $p],
        'give' => $one('win', 'Given back', $r['alone'] ? "{$name} looks at it, and at you, and puts it in the stove. They will remember that." : "{$name} will know it came from you, and that you did not ask for anything."),
        'burn' => $one('info', 'Burnt', "It curls up from one corner. {$name} will never know how close that was."),
        'buy' => $one('win', 'Yours', "{$name}, " . e($r['caption'] ?? '') . '. She wraps it in yesterday\'s paper.', $cash),
        'counter' => $one('win', $r['own'] ? 'That is that' : 'Yours', $r['own'] ? 'You bought yourself, and burned yourself in the sink. It was not even a bad picture.' : "{$name}, for the price on the back.", $cash),
        'yes' => $one($r['did'] === 'money' ? 'lose' : 'info', ['money' => 'Paid', 'truce' => 'A promise', 'blame' => 'It was you, then', 'doing' => 'Very well'][$r['did']], [
            'money' => 'The print comes back the same evening, with a pressed flower in it. It is over.',
            'truce' => 'The other half of the promise has a name on it: <b>' . $name . '</b>. For ' . DIRT_TRUCE_DAYS . ' days neither of you can start a fight with the other.',
            'blame' => 'You tell a sergeant that it was you. He does not ask what. ' . DIRT_BLAME[0] . ' points of heat, and it is over.',
            'doing' => 'You have ' . intdiv(DIRT_FAVOUR, 24) . ' days to do it. The game keeps count.'][$r['did']], $cash),
        'done' => $one('win', 'Done, and seen to be done', 'The print comes back in the morning, wrapped in the sports pages. It is over.'),
        'no' => $one('info', 'You said no', 'It is in the paper, and they have nothing left to ask with. By Thursday somebody else will be in it.'),
        'ask' => $one($r['did'] === 'silence' ? 'info' : 'win', ['silence' => 'Nobody knows', 'where' => 'Somebody knows something', 'who' => ($r['known'] ?? 1) >= 2 ? 'You have a name' : 'Somebody knows something'][$r['did']], $r['did'] === 'silence' ? 'Everybody is very interested in their drinks.' : ($r['did'] === 'where' ? e($r['clue']) : 'It is written on the back of the envelope now, in your hand.')),
        'steal' => $r['did'] === 'got' ? $one('win', 'You have it back', e(DIRT_HIDES[$r['where']][0]) . ', just where you thought. You leave a thank-you card. It is over.')
            : $one('lose', 'Not there', $r['right'] ? 'It was there. You had it between two fingers when the light came on. You had one try, and that was it.' : 'You find ' . e(DIRT_HIDES[$r['where']][4]) . '. You had one try, and that was it.'),
        'square' => $one('win', 'Quits', 'You put yours on the table. They put theirs beside it. Nobody says anything until the second match.'),
        'report' => $one('info', 'Reported', 'Staff have the number of it. They can see who sent it, and take it away.')
    };
}

$token = request_csrf_code('dirt');
/** One small form with one button. */
$press = fn (string $do, string $label, array $more = [], string $class = 'ghost', string $inner = ''): string => play_form('dirt.php', 'dirt', $inner . "<button class='{$class}'>{$label}</button>", ['do' => $do] + $more, '', $token);
$level = (int)$ir['level'];
$city = (int)$ir['location'];
$me = dirt_me($id);
$held = dirt_held($id);
$mat = dirt_mat($id);
$watch = $me['watch'];
$now = time();
$beginner = $level < DIRT_DOOR;
$prints = $watch !== null || $beginner ? [] : dirt_prints($id, $city, $level);
$counter = $watch !== null || $beginner ? [] : dirt_counter_list($id, 4);
looks_prime([...array_column($held, 'target'), $id, $watch['target'] ?? 0, $prints[2]['target'] ?? 0, ...array_column($counter, 'target'), ...array_map(fn (array $d): int => dirt_folk($d['who'] ?? ''), [...$held, ...$counter, $watch ?? []])]);

// ---- the room, and the line
$line = '';
foreach (array_slice($held, 0, DIRT_HOLD) as $d) {
    $state = ['held' => 'goes stale in ' . time_left($d['stale'] - $now), 'out' => 'waiting for an answer', 'sale' => 'on the counter'][$d['state']];
    $line .= "<li><a href='dirt.php?p={$d['id']}#print'" . ($d['id'] === $pick ? " aria-current='true'" : '') . '>' . dirt_print($d) . '<b>' . e(dirt_name($d)) . "</b><small>{$state}</small></a></li>";
}
echo "<h3>The darkroom</h3>{$said}";
if ($watch !== null) {
    $step = $watch['step'];
    $hide = ['s' => $me['serial'], 'step' => $step];
    $risk = $step < 3 ? dirt_risk($step, (int)$watch['city']) : 0;
    echo "<section class='lookout'>" . dirt_finder($watch) . "<div class='seen'><h4>" . DIRT_SPOTS[$watch['spot']][0] . '</h4><p>' . e(dirt_sight($watch)) . "</p><p class='quiet'>If you press now: " . lcfirst(DIRT_SHARP[$step]) . '. '
        . ($step < 3 ? "Closer is sharper, and a sharper one can ask for more. The chance that they see you is {$risk} in a hundred." : 'You could count their eyelashes.') . "</p><div class='acts'>"
        . $press('take', 'Take the picture', $hide, 'big') . ($step < 3 ? $press('closer', 'Go closer', $hide) : '') . $press('leave', 'Leave them to it', $hide) . '</div></div></section>';
    $h->endpage();
    exit;
}
echo "<section class='darkroom" . ($held ? '' : ' bare') . "'>" . dirt_room() . ($held ? "<ul class='pegs'>{$line}</ul>" : "<p class='nothing'>Nothing on the line. Somewhere out there, somebody is doing something they would rather you did not see.</p>") . '</section>';
if ($beginner) {
    echo '<p class="lede">The door says <i>do not open</i>, and means it. Come back at level ' . DIRT_DOOR . '. Until you are level ' . DIRT_LEVEL . ', nobody can have anything on you either.</p>';
    $h->endpage();
    exit;
}

// ---- the envelope on the mat
if ($mat !== null) {
    $ids = ['a' => $mat['id']];
    $due = time_left(max(0, $mat['due'] - $now));
    $asks = match ($mat['want']) {
        'money' => 'Leave <b>' . money_formatter($mat['sum']) . '</b> under the third step.',
        'noise' => 'Commit <b>' . DIRT_NOISE . ' crimes</b> in the next ' . intdiv(DIRT_FAVOUR, 24) . ' days, and be noticed. I need them looking the other way.',
        'carry' => 'Go to <b>another city</b>, any city, in the next ' . intdiv(DIRT_FAVOUR, 24) . ' days. Somebody will put a parcel in your hands.',
        'blame' => 'Go to the precinct and say <b>it was you</b>. That is ' . DIRT_BLAME[0] . ' points of heat for you, and fewer for me.',
        default => 'Your word, for <b>' . DIRT_TRUCE_DAYS . ' days</b>: we do not start a fight with each other.'
    };
    $clues = implode(' ', array_map(fn (int $i): string => DIRT_CLUES[$i][DIRT_HIDES[$mat['hide']][$i + 1]], array_values(array_filter([0, 1, 2], fn (int $i): bool => ($mat['clues'] & (1 << $i)) > 0))));
    $picture = ['who' => '', 'target' => $id] + $mat;
    echo "<section class='mat'><div class='letter'>" . dirt_print($picture, 'A photograph of you') . '<div><p class="hand">' . e(dirt_words('lines')[$mat['line']] ?? dirt_words('lines')[0]) . "</p><p>You, " . e(dirt_caption($picture)) . ", in " . e(city_name($mat['city'])) . ".</p><p>{$asks}</p><p class='sign'>A friend</p></div></div><div class='answer'>";
    if ($mat['state'] === 'doing') {
        [$has, $need] = dirt_favour_at($mat);
        echo "<h4>You said yes</h4><p>" . ($mat['want'] === 'noise' ? "{$has} of {$need} crimes done." : ($has >= $need ? 'You have been, and you have the parcel.' : 'You have not been anywhere yet.')) . " {$due} left.</p><div class='acts'>" . ($has >= $need ? $press('done', 'Hand it over', $ids, 'big') : '') . $press('no', 'No, after all', $ids, 'danger') . '</div>';
    } else {
        $yes = ['money' => 'Pay ' . money_formatter($mat['sum']), 'noise' => 'All right, I will', 'carry' => 'All right, I will', 'blame' => 'Take the blame', 'truce' => 'Give your word'][$mat['want']];
        echo "<h4>What do you say?</h4><p>{$due} to answer. After that, silence is a no.</p><div class='acts'>" . $press('yes', $yes, $ids, 'big') . $press('no', 'Print it, then', $ids, 'danger') . '</div>';
    }
    echo "<p class='quiet'>A no costs you " . dirt_threat($mat) . '. That is all it can ever cost, and no is a perfectly good answer.</p></div>';
    echo "<div class='back'><h4>Or get it back</h4>";
    $known = dirt_known($mat);
    echo "<p>{$clues}" . ($known !== '' ? "<br />{$known}" : '') . '</p>';
    if ($mat['asked'] < DIRT_ASKABOUT) {
        echo "<div class='acts'>" . ($mat['clues'] !== 7 ? $press('ask', 'Ask where', $ids + ['what' => 'where']) : '') . ($mat['known'] < 2 ? $press('ask', 'Ask who', $ids + ['what' => 'who']) : '') . "</div><p class='quiet'>" . dirt_energy($ir) . ' energy each time, ' . (DIRT_ASKABOUT - $mat['asked']) . ' left. It works about half the time.</p>';
    }
    if ($mat['tried'] === 0) {
        $opts = implode('', array_map(fn (int $i, array $x): string => "<label><input type='radio' name='hide' value='{$i}' required /><span>{$x[0]}</span></label>", array_keys(DIRT_HIDES), DIRT_HIDES));
        echo $press('steal', 'Go in and take it', $ids, 'ghost', "<fieldset class='hides'><legend>It is in one of these. You have one try, and it takes " . max(1, (int)ceil((int)$ir['maxbrave'] * DIRT_BRAVE)) . " brave.</legend>{$opts}</fieldset>");
    } else {
        echo "<p class='quiet'>You have had your try.</p>";
    }
    if ($mat['known'] >= 2 && $mat['holder'] > 0) {
        echo dirt_has_on($id, $mat['holder']) ? $press('square', 'Put yours on the table') . "<p class='quiet'>You have one of them. Both get burned, and nobody owes anybody.</p>" : "<p class='quiet'>If you had something on them, you could put it on the table and be quits.</p>";
    }
    echo '</div><div class="staffline">' . $press('report', 'This is not right: tell staff', $ids, 'ghost small') . '</div></section>';
}

// ---- one print, and what to do with it
$d = array_values(array_filter($held, fn (array $x): bool => $x['id'] === $pick))[0] ?? ($mat === null ? ($held[0] ?? null) : null);
if ($d !== null) {
    $p = ['p' => $d['id']];
    $alone = dirt_alone($d);
    $name = e(dirt_name($d));
    $link = $alone ? dirt_npc($d['who'])['link'] : "viewuser.php?u={$d['target']}";
    $most = dirt_most($d);
    $lower = $alone ? $level : min($level, (int)$d['t_level']);
    echo "<section class='one' id='print'><div class='big-print'>" . dirt_print($d, dirt_name($d) . ', ' . dirt_caption($d)) . "</div><div><h4>" . ($link !== '' ? "<a href='" . e($link) . "'>{$name}</a>" : $name) . '</h4><p class="cap">' . ucfirst(e(dirt_caption($d))) . '. ' . e(city_name($d['city'])) . ', ' . time_ago($d['at']) . '.</p>'
        . "<p class='quiet'>" . DIRT_SHARP[$d['sharp']] . ', ' . ['', 'a small thing', 'not a small thing', 'a bad business'][dirt_weight($d)] . '. ' . ($alone ? 'They are computer-run, and have feelings all the same.' : (cast_is((int)$d['target']) ? 'Played by an AI. They' : 'A player. They') . ' can pay, refuse, or come and get it.') . '</p>';
    if ($d['state'] === 'out') {
        echo '<p>You have asked. There is nothing to do but wait, and not walk past their window.</p>';
    } elseif ($d['state'] === 'sale') {
        echo '<p>It is on the counter at ' . money_formatter($d['price']) . ".</p><div class='acts'>" . $press('down', 'Take it down', $p) . $press('burn', 'Burn it', $p, 'danger') . '</div>';
    } else {
        $wants = '';
        foreach (DIRT_PRICES as $s => $x) {
            $sum = money_formatter(dirt_sum($alone ? DIRT_NPC_PRICES[$s] : $x, $lower));
            $note = $s > $most ? 'It would take a sharper picture, or a worse deed.' : ($alone ? 'They pay ' . dirt_npc_odds($d, $s) . ' times in a hundred.' : 'You get ' . (100 - DIRT_CUT) . ' in the hundred of it.');
            $wants .= "<label" . ($s > $most ? " class='shut'" : '') . "><input type='radio' name='want' value='money{$s}'" . ($s === min(2, $most) ? ' checked' : '') . ($s > $most ? ' disabled' : '') . " /><span><b>" . DIRT_PRICE_WORDS[$s] . ", {$sum}</b><small>{$note}</small></span></label>";
        }
        if (!$alone) {
            foreach (['noise' => 'Twelve crimes in three days. ' . DIRT_COOL . ' points of heat off you.', 'carry' => 'One trip to another city. ' . DIRT_CARRIED . ' sheets of paper for your press.', 'blame' => DIRT_BLAME[0] . ' points of heat on them, ' . DIRT_BLAME[1] . ' off you.', 'truce' => DIRT_TRUCE_DAYS . ' days without a fight between you, either way.'] as $k => $say) {
                $wants .= "<label><input type='radio' name='want' value='{$k}' /><span><b>" . DIRT_WANTS[$k] . "</b><small>{$say}</small></span></label>";
            }
        }
        $lines = implode('', array_map(fn (int $i, string $x): string => "<option value='{$i}'>" . e($x) . '</option>', array_keys(dirt_words('lines')), dirt_words('lines')));
        $hides = implode('', array_map(fn (int $i, array $x): string => "<option value='{$i}'>{$x[0]}</option>", array_keys(DIRT_HIDES), DIRT_HIDES));
        echo $press('send', 'Send the envelope', $p, 'big', "<fieldset class='wants'><legend>Ask for something</legend>{$wants}</fieldset><label class='pick'>What it says <select name='line'>{$lines}</select></label>" . ($alone ? "<input type='hidden' name='hide' value='0' />" : "<label class='pick'>Where you keep the print meanwhile <select name='hide'>{$hides}</select></label>"));
        echo "<h5>Or</h5><div class='acts quietly'>" . $press('paper', 'Sell to the paper, ' . money_formatter(dirt_paper_price($d, $lower)), $p) . $press('up', 'Put on the counter, ' . money_formatter(dirt_counter_price($d, $level)), $p) . $press('give', 'Give it back', $p) . $press('burn', 'Burn it', $p, 'danger') . '</div>';
    }
    echo '</div></section>';
}

// ---- out with the camera
$left = DIRT_LOOKS - $me['looks'];
$frames = '';
foreach (DIRT_SPOTS as $k => [$title, $there, $kind]) {
    $frames .= '<li>' . play_form('dirt.php', 'dirt', "<button" . ($left < 1 ? ' disabled' : '') . ">" . dirt_frame($k) . "<b>{$title}</b><span>{$there}</span><small>Good for {$kind}</small></button>", ['do' => 'look', 'spot' => $k], '', $token) . '</li>';
}
$after = $me['after'] > 0 && $me['after_to'] > $now ? ' You are hoping to see <b>' . e(dirt_name(['target' => $me['after'], 'who' => ''])) . '</b>.' : '';
echo "<section class='out'><h4>Out with the camera</h4><p>" . ($left > 0 ? "Pick a doorway and wait. {$left} more " . ($left === 1 ? 'time' : 'times') . ' today, ' . dirt_energy($ir) . " energy each.{$after}" : 'You have been out ' . DIRT_LOOKS . ' times today, and your feet know it. Tomorrow.') . "</p><ul class='film'>{$frames}</ul></section>";

// ---- Orla Wick, and the counter
$shop = '';
foreach ($prints as $slot => $x) {
    $shop .= "<li" . ($x['gone'] ? " class='gone'" : '') . '>' . dirt_print(['sharp' => $x['target'] > 0 ? 1 : $x['sharp']] + $x + ['seed' => $slot + 4]) . '<div><b>' . e($x['name'] ?? dirt_name($x)) . '</b><p>' . ($x['target'] > 0 ? 'A player, at something. She will not say what until you have paid.' : ucfirst(e(dirt_caption($x))) . '.') . '</p>'
        . ($x['gone'] ? '<small>Sold</small>' : ($me['prints'] > 0 ? '<small>One a day</small>' : $press('buy', money_formatter($x['price']), ['slot' => $slot, 'seen' => dirt_print_key($x)]))) . '</div></li>';
}
foreach ($counter as $x) {
    $own = $x['target'] === $id;
    $shop .= '<li>' . dirt_print(($own ? [] : ['sharp' => 1]) + $x) . '<div><b>' . ($own ? 'You' : e(dirt_name($x))) . '</b><p>' . ($own ? ucfirst(e(dirt_caption($x))) . '. Buy it and it is burnt.' : 'Left by somebody, on the counter.') . '</p>' . (!$own && $me['prints'] > 0 ? '<small>One a day</small>' : $press('counter', money_formatter($x['price']), ['p' => $x['id']])) . '</div></li>';
}
echo "<section class='orla'><h4>Orla Wick, photographer</h4><p>Weddings, christenings, and whatever was going on behind them. She sells each print once, and you one a day.</p><ul class='shop'>{$shop}</ul></section>";

// ---- what came of it, and the rules
$ends = ['paid' => 'paid', 'done' => 'did as asked', 'refused' => 'refused', 'taken' => 'took it back', 'square' => 'quits', 'lapsed' => 'nobody home', 'void' => 'taken away by staff'];
$past = '';
foreach (dirt_past($id, 6) as $a) {
    if (isset($ends[$a['state']])) {
        $mine = $a['holder'] === $id;
        $past .= '<li><span>' . ($mine ? 'You asked ' . e($a['target'] > 0 ? (string)$a['username'] : dirt_npc($a['who'])['name']) : 'Somebody asked you') . ', ' . ($a['want'] === 'money' ? money_formatter($a['sum']) : lcfirst(DIRT_WANTS[$a['want']])) . '</span><b>' . ($mine || $a['state'] === 'void' ? ucfirst($ends[$a['state']]) : ['paid' => 'You paid', 'done' => 'You did it', 'refused' => 'You refused', 'taken' => 'You took it back', 'square' => 'Quits', 'lapsed' => 'It lapsed'][$a['state']]) . '</b><time>' . time_ago($a['ended']) . '</time></li>';
    }
}
echo '<section class="after">' . ($past !== '' ? "<div><h4>What came of it</h4><ul class='past'>{$past}</ul></div>" : '') . "<div><h4>How it is done here</h4><ul class='rules'><li>Only what happened in the game, and only what the game saw. Nobody can write a word of their own.</li><li>Nobody under level " . DIRT_LEVEL . ', in their first week, away for three days, on a black list or on the staff can be asked for anything.</li><li>One person gets one envelope in ' . DIRT_REST_DAYS . ' days, from whoever it is. Refusing costs what the page says and no more.</li><li>You can send ' . DIRT_ASKS . ' a day, one at a time, and sell ' . DIRT_PAPERS . " to the paper.</li></ul><p class='quiet'>What makes a good secret? A <a href='funny.php'>printing press in a cellar</a>, for one.</p></div></section>";
$h->endpage();
