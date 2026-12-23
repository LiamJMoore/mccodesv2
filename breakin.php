<?php
declare(strict_types=1);
/**
 * LMCodes: breaking in. What there is tonight, the night itself, and, for an owner (?r=ID), what was left behind.
 * The rules are in engine/mods/EstateBreak.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom();
$now = time();
$said = '';
$ref = in_int('r', 0, $_GET);
$last = 0;                                 // the job that has just ended, to say how
if (isset($_POST['verf'])) {
    $do = in_choice('do', ['start', 'look', 'in', 'event', 'vault', 'run', 'fence', 'ask', 'back'], '', $_POST);
    $id = in_int('job', 0, $_POST);
    $what = in_str('what', 8, '', $_POST);
    $no = fn (string $why): string => play_outcome('info', 'Nothing done', e($why));
    if (!verify_csrf_code('breakin', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'start') {
        $got = break_start($userid, in_int('owner', 0, $_POST), in_int('slot', -1, $_POST));
        $said = is_int($got) ? '' : $no($got);
    } elseif ($do === 'fence') {
        $got = 0;
        $why = break_fence($userid, $id, $got);
        $said = $why === null ? play_outcome('win', 'Clean money', 'He counted it twice and kept a fifth.', ['money' => $got]) : $no($why);
    } elseif ($do === 'ask') {
        $why = break_ask($userid, $ref, in_int('which', -1, $_POST));
        $said = $why === null ? play_outcome('win', 'Somebody saw something', 'Somebody always does.') : $no($why);
    } elseif ($do === 'back') {
        $why = break_back($userid, $ref);
        $said = $why === null ? play_outcome('jackpot', 'All of it', 'They handed it over, note by note.', ['money' => (int)$db->value('SELECT `take` FROM `v4_breakins` WHERE `id` = ?', [$ref])]) : $no($why);
    } elseif ($do !== '') {
        $why = break_press($userid, $id, in_int('step', -1, $_POST), $do, $what);
        $said = $why === null ? '' : $no($why);
        $last = $id;
    }
}
$tk = request_csrf_code('breakin');
$say = fn (string $s): string => e(mb_convert_encoding($s, 'ISO-8859-1', 'UTF-8'));       // a scene is kept as JSON

// ---- what was left behind, for whoever lives there
if ($ref > 0) {
    $j = break_get($ref, 'owner', $userid);
    if ($j === null || $j['ended'] === 0 || $j['state'] === 'off') {
        page_stop('Nothing was left behind', 'There is no such night in the book.', 'moon', 'house.php', 'Your house');
    }
    [$clues, $who] = break_clues($j);
    $x = $j['scene'];
    $name = $who > 0 ? (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$who], 'somebody who has left town') : '';
    $way = MCC_BREAK_WAYS[$x['way']][0] ?? '';
    echo '<h3>The morning after</h3>' . $said . "<section class='bk-scene'>" . estate_picture($x['name'], 8, $x['def'] + [], 'dawn') . "<div class='bk-say'><h4>" . ($j['take'] > 0 ? money_formatter($j['take']) . ' gone' : ($j['state'] === 'jail' ? 'Caught' : 'Nothing gone')) . '</h4><p>' . ucfirst(talk_when($j['ended'])) . '. '
        . ($way !== '' ? 'They came by ' . e(lcfirst(str_replace('The man', 'the', $way) === $way ? $way : 'the front door, as the man about the gas')) . '.' : 'They tried ' . count($x['tried']) . (count($x['tried']) === 1 ? ' way' : ' ways') . ' in and none of them opened.') . ($j['state'] === 'back' ? ' You have it all back.' : '') . '</p></div></section>';
    echo "<div class='bk-two'><section><h4>What was left behind</h4>" . ($clues ? '<ul class="bk-clues"><li>' . implode('</li><li>', $clues) . '</li></ul>' : '<p>Very little. They wiped their feet.</p>');
    if ($who > 0) {
        echo "<div class='bk-name'>" . art_face_img($who, 84) . '<div><small>It was</small><b>' . people_name($who, $name) . "</b><p><a class='btn' href='attack.php?ID={$who}'>Go and see them</a> <a class='btn ghost' href='bounties.php?target={$who}'>Put a price on them</a></p></div></div>";
    }
    echo '</section><section><h4>' . ($who > 0 ? 'Your money' : 'Ask about it') . '</h4>';
    if ($who > 0) {
        $left = $j['ended'] + MCC_BREAK_HOT - $now;
        echo $j['state'] !== 'hot' ? '<p>' . ($j['state'] === 'back' ? 'It is back where it belongs.' : ($j['take'] > 0 ? 'It has been changed by now. What is left is the principle of the thing.' : 'They got nothing. You could still have a word.')) . '</p>'
            : ($left < 1 ? '<p>It has been changed by now. What is left is the principle of the thing.</p>' : '<p>They cannot spend it for another ' . clock_left($left) . '. Beat them in a fight before then, come back here, and it is yours again.</p>'
                . (break_beaten($j) ? play_form("breakin.php?r={$ref}", 'breakin', '<button>Take back ' . money_formatter($j['take']) . '</button>', ['do' => 'back'], '', $tk) : ''));
    } elseif ($j['ended'] < $now - 3 * 86400) {
        echo '<p>It is too long ago. Nobody remembers.</p>';
    } else {
        echo '<p>Each one takes ' . MCC_BREAK_ASK . '% of your energy. With enough, you have a name.</p>';
        foreach (['The neighbours across the street', 'A locksmith who knows everybody&rsquo;s work', 'The pawnshops'] as $i => $q) {
            echo ($j['asked'] & (1 << $i)) !== 0 ? "<p class='quiet'>{$q}: asked.</p>" : play_form("breakin.php?r={$ref}", 'breakin', "<button class='ghost'>{$q}</button>", ['do' => 'ask', 'which' => $i], '', $tk);
        }
    }
    echo "</section></div><p><a href='house.php?at=guard'>See to the locks</a></p>";
    $h->endpage();
    exit;
}

$j = break_open($userid, $now);
$form = fn (string $do, string $inner, array $more = [], string $class = ''): string => play_form('breakin.php', 'breakin', $inner, ['do' => $do] + $more, $class, $tk);

// ---- the night itself
if ($j !== null) {
    $x = $j['scene'];
    $me = $db->row('SELECT `u`.`userid`, `u`.`level`, `u`.`energy`, `u`.`maxenergy`, `s`.`strength`, `s`.`agility`, `s`.`guard`, `s`.`labour`, `s`.`IQ` FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?', [$userid]);
    $press = fn (string $do, string $what, string $label, string $line, ?int $odds = null, string $class = ''): string => $form($do, "<button class='bk-do {$class}'><b>{$label}</b><small>{$line}</small>" . ($odds !== null ? '<i>' . ($odds < 0 ? '?' : "{$odds}%") . '</i>' : '') . '</button>', ['job' => $j['id'], 'step' => $x['step'], 'what' => $what]);
    $stage = $x['stage'];
    $event = $stage === 'event' ? $x['events'][0] : '';
    // what they have seen is drawn on the house; the rest is not there as far as they know
    $on = array_intersect_key($x['def'], array_flip($x['seen']));
    $on['guards'] = isset($on['guards']) ? count($on['guards']) : 0;
    $art = match ($stage) {
        'event' => estate_inside_art($event), 'vault' => estate_vault_art($x['def']['vault'], 1 - $x['mins'] / 5), 'run' => estate_inside_art('run'), default => estate_picture($x['name'], 6, $on, 'night')
    };
    [$title, $line] = match ($stage) {
        'case' => [$say($x['name']), $x['who'] !== '' ? $x['who'] : 'Somebody lives here who has something in the cellar.'], 'way' => ['Another way in', 'You are still outside, and still nobody has come out.'],
        'event' => ['In the hall', MCC_BREAK_EVENTS[$event][0]], 'run' => ['Time to go', 'They are on the front step.'],
        default => $x['dial'] < $x['def']['vault'] ? ['The cellar', $x['dial'] === 0 ? 'Here it is. ' . e(MCC_VAULTS[$x['def']['vault']][3]) . '.' : "{$x['dial']} of {$x['def']['vault']} numbers."] : ['It is open', $x['mins'] === 0 ? 'Every shelf of it.' : 'You have ' . break_part($x) . '% of what you can carry.']
    };
    echo '<h3>Breaking in</h3>' . $said . "<section class='bk-scene s-{$stage}'>{$art}<div class='bk-say'><h4>{$title}</h4><p>{$line}</p></div></section>
<div class='bk-ear' role='img' aria-label='The house is {$x['alert']}% awake'><span>" . ($x['alert'] < 25 ? 'The house is asleep' : ($x['alert'] < 55 ? 'The house is turning over' : ($x['alert'] < 80 ? 'The house is listening' : 'The house is nearly up'))) . "</span><i style='--v:{$x['alert']}%'></i><b>{$x['alert']}%</b></div>";
    if ($x['log']) {
        echo "<ol class='bk-log' aria-live='polite'>";
        foreach (array_slice(array_reverse($x['log']), 0, 3) as [$tone, $text]) {
            echo "<li class='l-{$tone}'>" . $say($text) . '</li>';
        }
        echo '</ol>';
    }
    if ($stage === 'case') {
        echo "<h4>Look first</h4><div class='bk-dos'>";
        foreach (MCC_BREAK_LOOKS as $k => [$label, $about, $shows]) {
            if (in_array($k, $x['looked'], true)) {
                $found = [];
                foreach ($shows as $s) {
                    $g = break_grade($x['def'], $s);
                    $found[] = $s === 'guards' ? ($g > 0 ? count($x['def']['guards']) . ' on watch, the best of them grade ' . $g : 'nobody on watch') : ($s === 'vault' ? strtolower(e(MCC_VAULTS[$g][3])) . ", {$g} " . ($g === 1 ? 'number' : 'numbers') . ' to find' : ($g > 0 ? strtolower(e(MCC_ESTATE_GUARD[$s][3][$g - 1][1])) : 'no ' . strtolower(MCC_ESTATE_GUARD[$s][0])));
                }
                echo "<div class='bk-found'><b>{$label}</b><small>" . ucfirst(implode('. ', array_map('ucfirst', $found))) . '.</small></div>';
            } else {
                echo $press('look', $k, $label, "{$about} " . MCC_BREAK_LOOK . '% energy.');
            }
        }
        echo '</div>';
    }
    if ($stage === 'case' || $stage === 'way') {
        echo '<h4>' . ($stage === 'case' ? 'Then in, for ' . MCC_BREAK_ENERGY . '% energy' : 'Or try') . "</h4><div class='bk-dos four'>";
        foreach (MCC_BREAK_WAYS as $k => [$label, $about, , , , $asks]) {
            echo in_array($k, $x['tried'], true) ? "<div class='bk-found off'><b>{$label}</b><small>Not tonight.</small></div>" : $press('in', $k, $label, "{$about} It asks for {$asks}.", break_way_known($x, $k) ? break_way_odds($x, $me, $k) : -1);
        }
        echo "</div><div class='bk-go'>" . $press('vault', 'go', $stage === 'case' ? 'Walk on by' : 'Go home', $stage === 'case' ? 'Nothing has happened yet.' : 'With nothing, and nobody the wiser.', null, 'ghost') . '</div>';
    } elseif ($stage === 'event') {
        echo "<div class='bk-dos'>";
        foreach (MCC_BREAK_EVENTS[$event][1] as $k => [$label, $about]) {
            echo $press('event', $k, $label, $about, $k === 'wait' ? null : break_event_odds($x, $me, $event, $k));
        }
        echo '</div>';
    } elseif ($stage === 'vault') {
        $n = break_minute($x);
        $open = $x['dial'] >= $x['def']['vault'];
        $next = $open ? MCC_BREAK_SHELF[$x['mins']] : 0;
        echo "<div class='bk-dos'>" . ($open ? $press('vault', 'turn', 'Another minute', "Brings it to {$next}%. The house wakes by about {$n}.") : $press('vault', 'turn', 'Listen, and turn', "One number. The house wakes by about {$n}.") . ($x['def']['vault'] - $x['dial'] > 1 ? $press('vault', 'force', 'Drill it', 'Two numbers at once. The house wakes by about ' . intdiv($n * 5, 2) . '.') : ''))
            . $press('vault', 'go', $x['mins'] > 0 ? 'Leave with it' : 'Leave it', $x['mins'] > 0 ? 'Out the way you came.' : 'With nothing.', null, $x['mins'] > 0 ? '' : 'ghost') . '</div>';
    } else {
        $has = break_part($x) > 0;
        echo "<div class='bk-dos'>" . ($has ? $press('run', 'bag', 'Run, with all of it', 'It weighs what it is worth.', break_run_odds($x, $me, 'bag')) . $press('run', 'half', 'Throw half of it at them', 'People stop for money.', break_run_odds($x, $me, 'half')) : '')
            . $press('run', 'drop', $has ? 'Drop it and run' : 'Run', 'Nothing in your hands.', break_run_odds($x, $me, 'drop')) . '</div>';
    }
    $h->endpage();
    exit;
}

// ---- how it ended
echo '<h3>After dark</h3>' . $said;
if ($last > 0 && $said === '' && ($j = break_get($last, 'burglar', $userid)) !== null && $j['ended'] > 0 && $j['state'] !== 'off') {
    $x = $j['scene'];
    [, $text] = $x['log'] ? end($x['log']) : ['', ''];
    echo match (true) {
        $j['state'] === 'jail' => play_outcome('lose', 'They have you', $say($text), ['jail' => $x['minutes']]),
        $j['state'] === 'hot' => play_outcome('win', 'Away with ' . money_formatter($j['take']), $say($text) . ' Nobody will change it until tomorrow, and if its owner finds you before then they will want it back.'),
        $j['take'] > 0 => play_outcome('win', 'Away', $say($text), ['money' => $j['take']]),
        default => play_outcome('info', 'Home, with nothing', $say($text)),
    };
}
$hot = $db->all("SELECT `id`, `take`, `ended` FROM `v4_breakins` WHERE `burglar` = ? AND `state` = 'hot' ORDER BY `id`", [$userid]);
foreach ($hot as $b) {
    $left = (int)$b['ended'] + MCC_BREAK_HOT - $now;
    echo "<div class='bk-hot'>" . ui_icon('bag', 26) . '<div><b>' . money_formatter((int)$b['take']) . ' under a floorboard</b><small>' . ($left > 0 ? 'Too warm to touch for ' . clock_left($left) . '.' : 'Cold enough. The man who changes it keeps a fifth.') . '</small></div>'
        . ($left > 0 ? '' : $form('fence', '<button>Change it for ' . money_formatter(intdiv((int)$b['take'] * MCC_BREAK_FENCE, 100)) . '</button>', ['job' => (int)$b['id']])) . '</div>';
}
$level = (int)$ir['level'];
if ($level < MCC_BREAK_LEVEL) {
    echo talk_empty('moon', 'Not yet', 'They would hear you from the corner. Come back at level ' . MCC_BREAK_LEVEL . ". Until then nobody will break into <a href='house.php'>your house</a> either.");
    $h->endpage();
    exit;
}
[$rest, $rest_player] = break_rest($userid, $now);
echo "<p class='lede'>Everybody goes to bed in the end. Look the place over, pick a way in, and be out of the cellar before the house wakes.</p>" . ($rest > 0 ? "<p class='bk-rest'>" . ui_icon('clock', 20) . ' The street knows your face. ' . clock_left($rest) . ' until it does not.</p>' : '') . "<h4>Nobody home, they say</h4><ul class='bk-doors'>";
$button = fn (array $more, int $wait): string => $form('start', '<button' . ($wait > 0 ? ' disabled' : '') . '>Look it over</button>', $more);
foreach (break_city($userid, $level) as $i => $c) {
    echo '<li>' . estate_picture($c['name'], $i * 3, [], 'night') . '<div><b>' . e($c['name']) . '</b><p>' . e($c['who']) . '</p><small>' . ['Easy enough', 'Somebody has thought about it', 'A hard house'][$c['grade']] . ', worth up to ' . money_formatter((int)(ordinary_day($level) * MCC_BREAK_CITY[$c['grade']] / 100)) . '</small>' . $button(['slot' => $i], $rest) . '</div></li>';
}
echo '</ul><h4>Somebody with a vault</h4>';
$marks = break_players($ir, $now);
if (!$marks) {
    echo '<p>No player in this city has enough in a vault to get out of bed for. They change every day, and so do cities.</p>';
} else {
    people_prime(array_column($marks, 'userid'));
    echo $rest_player > $rest ? "<p class='quiet'>One of these every two days. " . ucfirst(time_left($rest_player)) . ' to go.</p>' : '', "<ul class='bk-doors'>";
    foreach ($marks as $i => $m) {
        echo '<li>' . estate_picture((string)$m['house'], 7 + $i, [], 'night') . '<div><b>' . people_name((int)$m['userid'], (string)$m['username']) . '</b><p>' . e((string)$m['house']) . "</p><small>Level {$m['level']}. The money is theirs until tomorrow, if they find you</small>" . $button(['owner' => (int)$m['userid']], $rest_player) . '</div></li>';
    }
    echo '</ul>';
}
echo "<p class='quiet'>If it goes wrong it is jail, and the owner of the house has your name. If it goes right they may still work it out. <a href='house.php?at=guard'>How is your own front door?</a></p>";
$h->endpage();
