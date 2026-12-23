<?php
declare(strict_types=1);
/**
 * LMCodes: Inside. What there is to do in jail, and the record of a player's time there (engine/mods/Inside.php). The wing, its people,
 * the cell, the trade and what prisoners do together are in engine/mods/Yard*.php; ?t=gate&u=<player> is the hatch for people outside.
 * The first arrest of all, and the plain page for a first or a short stay, are in engine/mods/Arrest.php: ?t=wing is the wing with its tabs.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
if ((int)$ir['jail'] > 0) {
    page_needs_freedom(['hospital']);
}
$said = '';
$tab = in_str('t', 6);
$to = in_int('u');
$freed = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($tab === 'gate') {
        $said = !verify_csrf_code('gate', in_str('verf', 64, '', $_POST)) ? play_expired() : (in_str('do', 12, '', $_POST) === 'mind' ? yard_mind($ir, $to) : yard_send($ir, $to, in_str('kind', 8, '', $_POST), in_str('note', 8, '', $_POST)));
    } elseif (isset($_POST['guide'])) {
        $said = guide_act($ir);                                   // the list of the first hour, which comes in here with them
    } elseif (in_str('do', 12, '', $_POST) === 'first') {
        $said = verify_csrf_code('inside', in_str('verf', 64, '', $_POST)) ? arrest_answer($userid, in_int('way', -1, $_POST)) : play_expired();
        $freed = str_contains($said, "data-outcome='win'");
    } else {
        $said = verify_csrf_code('inside', in_str('verf', 64, '', $_POST))
            ? yard_post($userid) ?? inside_do($userid, in_int('turn', 0, $_POST), in_str('do', 12, '', $_POST), in_str('pick', 12, '', $_POST), in_int('n', 0, $_POST))
            : play_expired();
    }
}
yard_settle($userid);
[$p, $y] = yard_look($userid);
$in = (int)$p['jail'] > 0;
$ir['jail'] = (int)$p['jail'];
$said .= $in && !$freed ? ability_card($userid, $ir, null, 'jail.php') : '';           // somebody known for talking may still talk their way out (Ability.php)
if ($freed) {
    echo "<div class='inside'><h3>Inside</h3>{$said}" . arrest_after_html($ir) . '</div>';
    $h->endpage();
    exit;
}
// a first stay, a very short one, or somebody still at the start: one plain page, and the wing with its six tabs a link away
$short = $in && ($tab === 'now' || $tab === '' && ((int)$p['sentences'] <= 1 || (int)$p['jail'] <= MCC_HELD_SHORT || (int)$ir['level'] <= MCC_GUIDE_BEGIN));
$first = in_array($tab, ['', 'now'], true) && (int)$p['sentences'] <= 1 ? arrest_of($userid, (int)$p['jail']) : null;
$guide = $in ? guide_held($ir, 'inside.php') : '';
if ($first !== null) {
    echo "<div class='inside'><h3>Inside</h3><p class='lede'>" . ($in ? 'A cell for two, on the second landing. You have never been here before.' : 'You were in and out before anybody had finished a sentence.') . "</p>{$said}" . arrest_html($p) . ($in ? $guide . held_places_html($ir, 'Also open from in here', 'inside.php', $guide) . held_more(false) : '') . '</div>';
    $h->endpage();
    exit;
}
if ($short) {
    echo "<div class='inside'><h3>Inside</h3>{$said}" . held_short_html($p, $y, $ir) . $guide . held_places_html($ir, 'Also open from in here', 'inside.php', $guide) . held_more(true) . '</div>';
    $h->endpage();
    exit;
}
if ($in && !isset(MCC_YARD_TABS[$tab])) {
    $tab = 'wing';
}
$token = $in && $tab === 'wall' ? request_csrf_code('inside') : '';
$form = fn (string $do, string $inner, array $hidden = [], string $class = ''): string => play_form('inside.php?t=wall', 'inside', $inner, ['do' => $do, 'turn' => (int)$p['turn']] + $hidden, $class, $token);
$nerve = fn (int $n): string => "<span class='cost'>{$n} nerve</span>";
$off = fn (int $need, int $smokes = 0): string => (int)$p['nerve'] < $need || (int)$p['smokes'] < $smokes ? ' disabled' : '';

echo "<div class='inside'><h3>Inside</h3><p class='lede'>" . ($in ? held_waits($p, $y) : 'You are out. Keep it that way: the yard is closed to you until you are back in it.') . '</p>';
if ($in) {
    echo "<nav class='tabs' aria-label='Inside'>";
    foreach (MCC_YARD_TABS as $k => $name) {
        echo "<a href='inside.php?t={$k}'" . ($k === $tab ? " class='on' aria-current='page'" : '') . ">{$name}</a>";
    }
    echo '</nav>';
}
if (!$in && $tab === 'gate') {                                     // somebody at the hatch, who did not come to look at their own record
    echo yard_gate_html($ir, $to, $said) . "<p class='row'><a class='btn ghost' href='inside.php'>Your record</a><a class='btn ghost' href='jail.php'>See who is in the cells</a></p></div>";
    $h->endpage();
    exit;
}
echo $said, $in && $tab !== 'wall' ? '' : inside_scene($p);

if ($in) {
    $pips = '';
    $full = max((int)$p['nerve'], inside_nerve((int)$p['sentence']));
    for ($i = 0; $i < $full; $i++) {
        $pips .= '<i' . ($i < (int)$p['nerve'] ? " class='on'" : '') . '></i>';
    }
    echo "<dl class='facts in-facts'><div><dt>minutes left</dt><dd>{$p['jail']}</dd></div><div><dt>nerve</dt><dd>{$p['nerve']}<span class='pips' aria-hidden='true'>{$pips}</span></dd></div>
    <div><dt>smokes</dt><dd>{$p['smokes']}</dd></div><div><dt>heat, of " . MCC_INSIDE_HEAT_MAX . "</dt><dd>{$p['heat']}</dd></div></dl>";
    if ((int)$p['nerve'] < 2) {
        echo "<p class='quiet'>Your nerve is gone. It comes back with another sentence, but not within half an hour of the last time. Better not to need it.</p>";
    }
    if ($tab !== 'wall') {
        echo match ($tab) { 'people' => yard_people_html($p, $y), 'cell' => yard_cell_html($p, $y, true), 'trade' => yard_trade_html($p, $y), 'with' => yard_with_html($p, $y), default => yard_wing_html($p, $y) . held_more(false) } . '</div>';
        $h->endpage();
        exit;
    }
    $w = MCC_INSIDE_WORK;
    $c = MCC_INSIDE_CARDS;
    $most = max(1, intdiv((int)$p['sentence'] * $w['most'], 100));
    $take = min($most - (int)$p['off'], max(1, intdiv((int)$p['sentence'] * $w['percent'], 100)), (int)$p['jail'] - 1);
    echo "<div class='in-two'><section class='yard'><h4>The yard</h4><ul>
    <li><b>Work detail</b>{$nerve($w['nerve'])}<p>" . ($take > 0 ? "Takes {$take} " . ($take === 1 ? 'minute' : 'minutes') . " off, and {$w['smokes']} smokes turn up in the pockets. Good behaviour is worth {$most} minutes a sentence, and you have had {$p['off']}." : "No more time to come off this sentence, but the pockets still hold {$w['smokes']} smokes.") . '</p>'
        . $form('work', "<button class='ghost'{$off($w['nerve'])}>Do a shift</button>") . "</li>
    <li><b>Lift</b>{$nerve(MCC_INSIDE_LIFT['nerve'])}<p>Bent bars and a bucket of sand. A little of whichever you choose.</p>"
        . $form('lift', "<select name='pick' aria-label='What to work on'><option value='strength'>Strength</option><option value='agility'>Agility</option><option value='guard'>Guard</option></select><button class='ghost'{$off(MCC_INSIDE_LIFT['nerve'])}>Lift</button>") . "</li>
    <li><b>A card game</b>{$nerve($c['nerve'])}<p>Double your smokes or lose them. Play straight and you win {$c['straight']} in 100. Palm a card and it is {$c['palm']}, but half the times you lose you are seen: {$c['minutes']} more minutes, and more heat.</p>"
        . ((int)$p['smokes'] < $c['min'] ? "<p class='quiet'>You need {$c['min']} smokes to sit down.</p>" : $form('cards', "<label for='smokes'>Smokes</label><input id='smokes' type='number' name='n' min='{$c['min']}' max='" . min($c['max'], (int)$p['smokes']) . "' value='" . min(4, (int)$p['smokes']) . "' inputmode='numeric' /><button class='ghost' name='pick' value='straight'{$off($c['nerve'])}>Play straight</button><button class='ghost' name='pick' value='palm'{$off($c['nerve'])}>Palm a card</button>")) . '</li>';
    $ally = MCC_INSIDE_ALLIES[(int)$p['allies']] ?? null;
    echo '<li><b>Make a friend</b>' . ($ally ? $nerve(MCC_INSIDE_ALLY_NERVE) . "<span class='cost'>{$ally[1]} smokes</span><p>{$ally[0]} {$ally[2]}. Worth " . MCC_INSIDE_BREAK['ally'] . ' points on the night you go.</p>' . $form('ally', "<button class='ghost'" . $off(MCC_INSIDE_ALLY_NERVE, $ally[1]) . ">Talk to {$ally[0]}</button>")
        : '<p>' . implode(', ', array_column(MCC_INSIDE_ALLIES, 0)) . '. That is everybody worth knowing.</p>') . '</li></ul></section>';
}

// the way out: shown to a player outside too, as what is waiting for them
$b = MCC_INSIDE_BREAK;
if ($in || (int)$p['dug'] > 0) {
    echo "<section class='way'><h4>The way out</h4><ol>";
    foreach (MCC_INSIDE_PLAN as $i => [$name, $cost, $text]) {
        $now = $in && $i === (int)$p['dug'];
        echo "<li class='" . ($i < (int)$p['dug'] ? 'done' : ($now ? 'now' : 'later')) . "'><b>{$name}</b>" . ($i < (int)$p['dug'] ? "<span class='tag good'>Done</span>" : ($cost > 0 ? "<span class='cost'>{$cost} smokes</span>" : ''));
        if ($now) {
            $d = MCC_INSIDE_DIG;
            echo "<p>{$text}</p>" . $form('dig', "<button class='ghost' name='pick' value='careful'{$off($d['careful'], $cost)}>Carefully, {$d['careful']} nerve</button><button class='ghost' name='pick' value='quick'{$off($d['quick'], $cost)}>Quickly, {$d['quick']} nerve</button><small>Quick work is heard {$d['noise']} times in 100, and adds to the heat.</small>");
        }
        echo '</li>';
    }
    echo '</ol>';
    if ($in && (int)$p['dug'] >= $b['from']) {
        $parts = '';
        foreach (inside_odds_parts($p) as $k => $v) {
            $parts .= $v !== 0 ? "<li><span>{$k}</span><b>" . ($v > 0 ? '+' : '&minus;') . abs($v) . '</b></li>' : '';
        }
        $sum = array_sum(inside_odds_parts($p));
        echo "<div class='night'><p class='odds'><b>" . inside_odds($p) . "</b> in 100</p><ul>{$parts}" . ($sum > $b['most'] ? "<li><span>Never better than</span><b>{$b['most']}</b></li>" : '') . "</ul>
        <p>Get out and you are free. Get caught and it is " . inside_caught_minutes((int)$p['sentence']) . " more minutes and most of the hole. Either way, the friend who knows most is gone. One try a sentence.</p>"
            . ((int)$p['tried'] === 1 ? "<p class='quiet'>You have had your try this sentence.</p>" : $form('break', "<button class='big'{$off($b['nerve'])}>Go tonight, {$b['nerve']} nerve</button>")) . '</div>';
    } elseif ($in) {
        echo "<p class='quiet'>You can go once {$b['from']} stages are done. Each one adds {$b['stage']} points to your odds, and it all keeps between sentences.</p>";
    }
    echo '</section>';
}
if ($in) {
    echo "</div><section class='goods'><h4>Under the counter</h4><table>";
    foreach (MCC_INSIDE_GOODS as $k => [$cost, $name, $text]) {
        $no = $k === 'rope' && (int)$p['rope'] ? 'You have it' : ($k === 'guard' && (int)$p['heat'] === 0 ? 'No need' : (!in_array($k, ['rope', 'guard'], true) && (int)$p['day_buys'] >= MCC_INSIDE_BUYS_A_DAY ? 'Tomorrow' : ''));
        echo "<tr><td><b>{$name}</b><small>{$text}</small></td><td>{$cost} smokes</td><td>" . ($no !== '' ? "<span class='quiet'>{$no}</span>" : $form('buy', "<button class='ghost'{$off(0, $cost)} aria-label='Buy " . e(strtolower($name)) . "'>Buy</button>", ['pick' => $k])) . '</td></tr>';
    }
    $m = MCC_INSIDE_COMMISSARY['smokes'];
    $room = (int)$p['day_smokes'] + $m <= MCC_INSIDE_SMOKES_A_DAY;
    echo "<tr><td><b>{$m} smokes</b><small>From the guard who runs the commissary. At his price.</small></td><td>" . money_formatter(inside_price((int)$ir['level'])) . '</td><td>' . ($room ? $form('commissary', "<button class='ghost' aria-label='Buy {$m} smokes'>Buy</button>") : "<span class='quiet'>Tomorrow</span>") . "</td></tr>
    </table><p class='quiet'>Smokes keep between sentences. No more than " . MCC_INSIDE_SMOKES_A_DAY . " can come in a day: {$p['day_smokes']} so far. Coffee, books and tape: " . MCC_INSIDE_BUYS_A_DAY . ' a day in all.</p></section>';
}
$friends = array_slice(array_column(MCC_INSIDE_ALLIES, 0), 0, (int)$p['allies']);
echo "<section class='rec'><h4>Your record</h4>" . ((int)$p['sentences'] === 0 ? "<p class='quiet'>Clean, as far as this place knows.</p>" : "<dl class='facts'><div><dt>sentences</dt><dd>{$p['sentences']}</dd></div><div><dt>minutes worked off</dt><dd>{$p['minutes_off']}</dd></div>
<div><dt>card games won</dt><dd>{$p['hands_won']}</dd></div><div><dt>breaks</dt><dd>{$p['escapes']}</dd></div><div><dt>times caught trying</dt><dd>{$p['caught']}</dd></div>" . ($in ? '' : "<div><dt>smokes put by</dt><dd>{$p['smokes']}</dd></div>") . '</dl>'
    . ($friends ? '<p>Friends inside: ' . implode(', ', $friends) . '.</p>' : '')) . '</section>';
if (!$in) {
    if ($y['sentence'] > 0) {
        echo "<section class='rec'><h4>Your cell</h4>" . yard_cell_html($p, $y, false) . '</section>';
    }
    echo yard_gate_html($ir, 0, '') . "<p class='row'><a class='btn ghost' href='breakout.php'>Get somebody out for good</a><a class='btn ghost' href='jail.php'>See who is in the cells</a></p>";
}
echo '</div>';
$h->endpage();
