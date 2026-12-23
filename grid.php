<?php
declare(strict_types=1);
/**
 * LMCodes: the Grid. The city's electricity as it is this half hour, the plant you own in it, and the yard where it is sold.
 * The system is in engine/mods/Grid.php, plant in engine/mods/GridMarket.php, the drawings in engine/mods/GridArt.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$id = (int)$userid;
$level = (int)$ir['level'];
$now = time();
$tab = in_choice('t', ['', 'mine', 'yard', 'how'], '', $_GET);
$said = '';
if (isset($_POST['do'])) {
    $do = in_choice('do', ['buy', 'set', 'works', 'take', 'pay', 'sell'], '', $_POST);
    $which = in_int('plant', 0, $_POST);
    if (!verify_csrf_code('grid', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'buy') {
        $size = in_int('size', -1, $_POST);
        $city = in_int('city', 0, $_POST);
        $kind = in_str('kind', 8, '', $_POST);
        $r = grid_buy($id, $level, $kind, $size, $city);
        if (is_string($r)) {
            $said = play_outcome('info', 'No sale', $r);
        } else {
            $k = MCC_GRID_KINDS[$kind];
            $said = play_outcome('win', 'It is yours', "{$k['sizes'][$size][0]}, " . e(grid_name($city)) . '. It starts with the next half hour, set the way they all come. Now tell it what you want.', ['money' => -$k['sizes'][$size][2]]);
            $tab = 'mine';
        }
    } elseif ($do === 'take') {
        $sum = grid_take($id);
        $said = $sum > 0 ? play_outcome('win', 'Paid for keeping the lights on', 'The city has settled up with you to the last half hour.', ['money' => $sum]) : play_outcome('info', 'Nothing in it yet', 'It is paid by the half hour. Come back when there has been one.');
    } elseif ($do === 'sell') {
        $r = grid_sell($id, $which);
        $said = is_string($r) ? play_outcome('info', 'Not sold', $r) : play_outcome('win', 'Sold', grid_plant_name($r[1]) . ' has a new owner, who asked fewer questions than you would have.', ['money' => $r[0]]);
    } else {
        $why = match ($do) {
            'set' => grid_set($id, $which, $_POST),
            'works' => grid_works($id, $which, in_str('when', 5, '', $_POST)),
            'pay' => grid_pay($id, $which),
            default => 'That is not a thing anybody does to a power station.',
        };
        $said = $why !== null ? play_outcome('info', 'It stays as it was', $why) : play_outcome('win', ['set' => 'Told', 'works' => 'Booked', 'pay' => 'Square again'][$do],
            ['set' => 'The gate for this half hour has closed, so it counts from ' . date('H:i', (grid_slot_of($now) + 1) * MCC_GRID_SLOT) . '.', 'works' => 'The fitters have it in the diary, in pencil.', 'pay' => 'It owes nobody, and it is running.'][$do]);
    }
} else {
    grid_tick();
}
$mine = grid_mine($id);
$due = array_sum(array_map(fn (array $p): int => intdiv(max(0, $p['due']), 100), $mine));
$token = request_csrf_code('grid');
$form = fn (string $inner, array $hidden, string $class = ''): string => play_form('grid.php' . ($tab !== '' ? "?t={$tab}" : ''), 'grid', $inner, $hidden, $class, $token);

echo '<h3>The Grid</h3><nav class="tabs" aria-label="The Grid">';
foreach (['' => 'The city', 'mine' => 'Your plant' . ($mine ? ' (' . count($mine) . ')' : ''), 'yard' => 'The yard', 'how' => 'In plain words'] as $t => $say) {
    echo "<a href='grid.php" . ($t !== '' ? "?t={$t}" : '') . "'" . ($t === $tab ? " class='on' aria-current='page'" : '') . ">{$say}</a>";
}
echo '</nav>' . $said;

if ($tab === '') {
    $rows = array_reverse(array_map(grid_unpack(...), $db->all('SELECT * FROM `v4_grid_slots` ORDER BY `slot` DESC LIMIT 48')));
    if (!$rows) {
        page_stop('The control room is locked', 'Nobody has read the meters yet. Try again in a minute.', 'bolt');
    }
    $r = end($rows);
    $ahead = [];
    for ($s = $r['slot'] + 1; $s <= $r['slot'] + 24; $s++) {
        $ahead[] = grid_work($s, [], ['guess' => true]);
    }
    $state = [['easy', 'Plenty', 'More than enough to go round.'], ['tight', 'Tight', 'It adds up, with very little over.'], ['short', 'Short', 'Some of the city is in the dark.']][$r['state']];
    $voice = function_exists('operator_say') ? (string)backstage(fn () => operator_say('grid'), '') : '';
    echo "<p class='why'>" . e($r['why']) . '</p>' . grid_picture($r, $now)
        . "<section class='board'>" . grid_dial($r, $now) . "<div class='price'><small>A megawatt hour costs</small><b>" . money_formatter($r['price']) . '</b><span>' . ($r['price'] <= 0 ? 'They pay you to take it' : 'About ' . number_format(max(1, $r['price'] / 10)) . (round($r['price'] / 10) > 1 ? ' cents' : ' cent') . ' to keep a one-bar heater on for an hour') . "</span></div>
<dl><div class='st-{$state[0]}'><dt>The city is</dt><dd>" . ui_icon(['check', 'alert', 'bolt'][$r['state']], 18) . " {$state[1]}</dd></div><div><dt>Wanted</dt><dd>" . number_format($r['demand']) . ' <i>MW</i></dd></div><div><dt>To spare</dt><dd>' . number_format(max(0, $r['room'])) . ' <i>MW</i></dd></div><div><dt>Next half hour in</dt><dd>' . city_clock(max(1, ($r['slot'] + 1) * MCC_GRID_SLOT - $now), true) . '</dd></div></dl></section>'
        . ($voice !== '' ? "<p class='voice'>" . e($voice) . '</p>' : '')
        . "<section><h4>The last day, and the next twelve hours</h4><p>What made it, and under that what it cost. The dashes are the control room&#39;s guess, going by today&#39;s sky.</p>" . grid_day($rows, $ahead, $now) . '</section>';
    $last = MCC_GRID_STATIONS[$last_key = array_key_last(array_filter(array_intersect_key($r['by'], MCC_GRID_STATIONS))) ?? 'lantern'];
    foreach ($r['by'] as $k => $mw) {                                          // the dearest one that is running
        $ask = fn (string $k): float => MCC_GRID_STATIONS[$k][1] === 'nuke' ? 0 : MCC_GRID_STATIONS[$k][4] * (MCC_GRID_STATIONS[$k][1] === 'water' ? 1 : $r['gas']);
        $last = isset(MCC_GRID_STATIONS[$k]) && $mw > 0 && $ask($k) >= $ask($last_key) ? MCC_GRID_STATIONS[$last_key = $k] : $last;
    }
    echo "<section><h4>Who is running</h4><p>Cheapest first. A block is as wide as the station is big and as high as it asks. " . ($last[1] === 'nuke' ? 'Nothing that burns is running at all.' : e($last[0]) . ' is the dearest of the cities&#39; own that is running just now.') . '</p>' . grid_ladder($r) . '</section>';
    $down = [];
    foreach (MCC_GRID_STATIONS as $k => [$name, , $city]) {
        $o = grid_out($k, $r['slot']);
        if ($o !== null && !($o['kind'] === 'trip' && $o['from'] === $r['slot'])) {
            $down[] = '<b>' . e($name) . '</b>, ' . ($o['kind'] === 'works' ? 'apart for its summer works until ' . date('j F', $o['to'] * MCC_GRID_SLOT) : 'tripped ' . date('l', $o['from'] * MCC_GRID_SLOT) . ' and still being argued over');
        }
    }
    echo $down ? "<p class='down'>Down: " . implode('. ', $down) . '.</p>' : '';
    echo "<section><h4>The ring</h4><p>Power takes every road there is, and most of it the shortest. The bright line is where it is going this half hour.</p>" . grid_ring($r, (int)$ir['location']) . '</section>';
    // whose hands are on it
    $sway = [];
    foreach (grid_sway() as $k => $by) {
        $sway[$by][] = e(MCC_GRID_STATIONS[$k][0]);
    }
    $top = $db->all('SELECT `p`.`userid`, `u`.`username`, SUM(`p`.`kw`) AS `kw`, COUNT(*) AS `n` FROM `v4_grid_plants` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` GROUP BY `p`.`userid`, `u`.`username` ORDER BY `kw` DESC, `p`.`userid` LIMIT 5');
    $deeds = array_column($db->all('SELECT `what`, SUM(`n`) AS `n` FROM `v4_grid_deeds` WHERE `day` = ? GROUP BY `what`', [intdiv($now, 86400)]), 'n', 'what');
    echo "<section class='hands'><h4>Whose hands are on it</h4><div>";
    if ($sway) {
        echo '<ul>';
        foreach ($sway as $by => $names) {
            $many = count($names);
            echo "<li><a href='dossier.php?f={$by}'>" . e(MCC_POWERS[$by]['name']) . '</a> <span>has the gate at ' . ($many > 1 ? implode(', ', array_slice($names, 0, -1)) . ' and ' . end($names) : $names[0]) . ', and takes a twentieth on top of what ' . ($many > 1 ? 'they ask' : 'it asks') . '.</span></li>';
        }
        echo '</ul>';
    }
    echo $top ? '<ol>' . implode('', array_map(fn (array $t): string => '<li>' . plate_name((int)$t['userid'], $t['username']) . ' <b>' . grid_kw((int)$t['kw']) . '</b></li>', $top)) . '</ol>' : "<p>Nobody in the city owns so much as a panel yet. The cities have all of it. <a href='grid.php?t=yard'>That could change</a>.</p>";
    $did = array_filter(['balanced' => 'kept it level', 'restored' => 'put streets back on', 'stolen' => 'helped themselves'], fn ($v, $k): bool => ($deeds[$k] ?? 0) > 0, ARRAY_FILTER_USE_BOTH);
    echo '</div>' . ($did ? '<p>Today people ' . implode(', ', array_map(fn (string $k, string $w): string => $w . ' (' . number_format((int)$deeds[$k]) . ($k === 'stolen' ? ' MWh)' : ((int)$deeds[$k] === 1 ? ' time)' : ' times)')), array_keys($did), $did)) . '. The system feels it.</p>' : '') . '</section>';
}

if ($tab === 'mine') {
    $last = grid_last();
    if (!$mine) {
        echo "<section class='none'>" . grid_plant_art('solar') . "<div><h4>Not a volt of it is yours</h4><p>The city buys power from whoever has it, every half hour, day and night. A terrace of roofs costs " . money_formatter(MCC_GRID_KINDS['solar']['sizes'][0][2]) . ".</p><a class='btn' href='grid.php?t=yard'>See what is for sale</a></div></section>";
    } else {
        $r = grid_row();
        echo "<section class='till'><div><small>Waiting for you</small><b>" . money_formatter($due) . '</b></div>' . $form("<button class='big'" . ($due < 1 ? ' disabled' : '') . '>Take it</button>', ['do' => 'take'])
            . '<p>Paid up to ' . date('H:i', ($last + 1) * MCC_GRID_SLOT) . '. What you change now counts from then too: the gate for this half hour has closed.</p></section>';
        $day = array_map(grid_unpack(...), $db->all('SELECT * FROM `v4_grid_slots` WHERE `slot` > ? ORDER BY `slot`', [$last - 48]));
        echo "<section class='plants'>";
        foreach ($mine as $p) {
            echo grid_plant_card($p, $r, $day, $last, $form);
        }
        echo '</section>';
    }
}

if ($tab === 'yard') {
    $have = array_sum(array_column($mine, 'paid'));
    $cap = grid_cap($level);
    $count = array_count_values(array_column($mine, 'kind'));
    echo "<p class='lede'>Second hand, mostly. At level {$level} you can have " . money_formatter($cap) . ' of plant' . ($have > 0 ? ', and ' . money_formatter($have) . ' of it is standing' : '') . '. Six at most, and two of a kind.</p>
<p class="quiet">These are a game&#39;s prices. Here plant earns in a month what the real thing would take two years over, or nobody would live to see it.</p><section class="yard">';
    foreach (MCC_GRID_KINDS as $kind => $k) {
        $sizes = '';
        $pick = null;
        foreach ($k['sizes'] as $i => [$name, $kw, $price]) {
            $can = $have + $price <= $cap;
            $pick = $can ? $i : $pick;
            $sizes .= "<label" . ($can ? '' : " class='no'") . "><input type='radio' name='size' value='{$i}' required" . ($can ? '' : ' disabled') . "%{$i}%/><span><b>{$name}</b><small>" . ($can ? grid_kw($kw) : 'Not at your level yet') . '</small><em>' . money_formatter($price) . '</em></span></label>';
        }
        $sizes = preg_replace_callback('/%(\d)%/', fn (array $m): string => (int)$m[1] === 0 && $pick !== null ? ' checked ' : ' ', $sizes);
        $where = '';
        $choose = in_array($kind, ['solar', 'wind', 'nuke'], true);              // for the others one place is as good as the next
        if ($choose) {
            foreach ($k['cities'] as $c => $more) {
                $where .= "<option value='{$c}'>" . ($kind === 'nuke' ? MCC_GRID_STATIONS[grid_set_of($c)][0] . ', ' : '') . e(grid_name($c)) . ($more > 104 ? ', ' . ($more - 100) . '% more of it for the money' : '') . '</option>';
            }
            $where = "<label class='where'>Where <select name='city'>{$where}</select></label>";
        }
        $full = ($count[$kind] ?? 0) >= MCC_GRID_ALIKE || count($mine) >= MCC_GRID_PLANTS;
        echo "<article id='{$kind}'><div class='head'>" . grid_plant_art($kind) . "<div><h4>{$k['name']}</h4><p>{$k['line']}</p></div></div>" . ($full ? "<p class='quiet'>" . (($count[$kind] ?? 0) >= MCC_GRID_ALIKE ? 'You have two, and that is all of these one name can hold.' : 'Not while you have six.') . '</p>'
            : $form("<fieldset class='sizes'><legend>{$k['name']}: which one</legend>{$sizes}</fieldset><div class='go'>{$where}<button" . ($pick === null ? ' disabled' : '') . '>Buy it</button></div>', ['do' => 'buy', 'kind' => $kind] + ($choose ? [] : ['city' => array_key_first($k['cities'])]))) . "<p class='quiet'>" . MCC_GRID_TIPS[$kind] . '</p></article>';
    }
    echo '</section><p class="quiet">Sold again, plant fetches ' . MCC_GRID_BACK . '% of its price, and less when it is worn. If you stay away for a fortnight it shuts itself down and waits for you, unharmed.</p>';
}

if ($tab === 'how') {
    echo grid_plain_words();
}
$h->endpage();
