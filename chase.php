<?php
declare(strict_types=1);
/**
 * A chase: the turning they have come to, and how it ended. The work is in engine/mods/Chase.php.
 */
$macropage = 'chase.php';
global $db, $ir, $userid, $h;
require_once('globals.php');
$id = (int)$userid;
$said = '';
if (isset($_POST['way'])) {
    if (!verify_csrf_code('chase', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $why = chase_choose($id, in_int('chase', 0, $_POST), in_int('step', 0, $_POST), in_str('way', 1, '', $_POST));
        $said = $why === null ? '' : play_outcome('info', 'Too late for that', e($why));
    }
    player_refresh();
}
$c = chase_get($id);
$last = $c ?? chase_last($id);
if ($last === null) {
    page_stop('Nobody is after you', 'You have never been chased. It takes some heat, and then something you should not have done.', 'eye', 'heat.php', 'See how hot you are');
}
$turns = chase_turns();
$over = $c === null;
$shown = $over ? count($last['log']) : $last['step'];
$prev = $last['log'] ? $last['log'][count($last['log']) - 1] : null;
$here = $over ? null : chase_here($last);
$districts = array_keys(MCC_STREETS_DISTRICTS);
echo '<h3>' . ($over ? ['clean' => 'Clean away', 'scrape' => isset($last['result']['side']) ? 'By the side door' : 'A scrape', 'caught' => 'Caught'][$last['state']] : 'Run for it') . "</h3><div class='chase'>";
$gap = $last['state'] === 'caught' ? 0 : $last['gap'];
echo "<div class='street-view" . ($over ? ' over' : '') . " end-{$last['state']}'>" . street_scene($over ? 'The street, afterwards' : "You, with the law {$gap} lengths behind you", ['weather' => weather_at($last['city'])['key'], 'district' => $districts[($last['id'] + $shown) % 6], 'seed' => $last['id'] + $shown, 'gap' => $last['state'] === 'clean' ? 14 : $gap, 'ride' => $last['ride'], 'set' => $here['set'] ?? '']) . '</div>';
if (!$over) {
    echo "<div class='gap' role='img' aria-label='" . "Your lead: {$gap} of " . MCC_CHASE_CLEAR . "'><span>Caught</span><ol>";
    for ($i = 1; $i <= MCC_CHASE_CLEAR; $i++) {
        echo '<li' . ($i <= $gap ? " class='have'" : '') . '></li>';
    }
    echo '</ol><span>Away</span></div>';
}
if ($prev !== null) {
    $w = $turns[$prev[0]]['ways'][$prev[1]] ?? null;
    if ($w !== null) {
        echo "<p class='just " . ($prev[2] ? 'came-off' : 'did-not') . "'><b>" . ($prev[2] ? 'It worked.' : 'It did not.') . '</b> ' . streets_say($prev[2] ? $w['win'] : $w['lose'], $last['city']) . '</p>';
    }
}
echo $said;
if (!$over) {
    $me = streets_player($id);
    echo $last['step'] === 0 ? ability_card($id, $ir, $last, 'chase.php') : '';
    echo "<section class='happens'><h4 tabindex='-1' data-now>" . e($here['title']) . '</h4><p>' . streets_say($here['text'], $last['city']) . '</p></section>'
        . play_form('chase.php', 'chase', street_ways($here['ways'], fn (array $w): array => chase_odds($last, $w, $me)), ['chase' => $last['id'], 'step' => $last['step']], 'ways')
        . "<p class='count'>Turning " . ($last['step'] + 1) . ' of ' . MCC_CHASE_STEPS[1] . ' at the most. ' . ($last['ride'] === '' ? 'You are on foot.' : 'You are at the wheel.') . ' If you stop here, they lose interest in about ' . max(1, (int)ceil(($last['touched'] + MCC_CHASE_WAIT - time()) / 60)) . ' minutes, and it costs you a little.</p>';
} else {
    $r = $last['result'];
    $away = !empty($r['away']);
    $text = isset($r['side']) ? ability_side_words((int)$r['side']) : ['clean' => 'You stop, and you listen, and there is only you, breathing. ' . ($r['item'] !== '' ? 'There is something in your pocket that was not there before. ' : ($r['money'] > 0 ? 'Somebody dropped some money in the confusion, and you were the confusion. ' : '')) . 'They will be telling this one at the precinct, and leaving out your name.',
        'scrape' => $away ? 'You kept your head down until they got bored. Some of what was in your pockets is still back there, somewhere.' : 'You got away, more or less. You are bruised and you have a hole in your pocket, and a good deal of it fell out.',
        'caught' => 'A hand on your collar, and a torch in your face. Nobody says anything clever. They count what is in your pockets, and then they count it again, and it is less.'][$last['state']];
    echo play_outcome(['clean' => 'win', 'scrape' => 'info', 'caught' => 'lose'][$last['state']], ['clean' => 'You lost them', 'scrape' => isset($r['side']) ? 'They missed you' : 'You are still out', 'caught' => 'They have you'][$last['state']], $text,
        ['money' => $r['money'], 'exp' => $r['exp'], 'hp' => $r['hp'], 'item' => $r['item'], 'jail' => $r['jail']]);
    echo !empty($r['case']) ? "<p class='just'><b>There will be a trial.</b> They have a file on you, and this time somebody has read it. <a href='court.php'>See what they have</a></p>" : '';
    echo "<p class='on'>" . ((int)$ir['jail'] > 0 ? "<a class='btn' href='jail.php'>To the cells</a>" : "<a class='btn' href='streets.php'>Back to the streets</a>") . " <a href='heat.php'>How hot are you now</a></p>" . (function_exists('score_after_chase') ? score_after_chase($id) : '') . (function_exists('rail_after_chase') ? rail_after_chase($id) : '');
}
echo '</div>';
$h->endpage();
