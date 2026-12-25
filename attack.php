<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: a fight, from the face-off to what you do with the loser, on one page.
 * The rules and the state are in engine/mods/Fight.php, the drawing in engine/mods/FightView.php.
 */
$atkpage = 1;                  // the header leaves the "your fight is waiting" line out here
global $db, $ir, $userid, $h;
require_once('globals.php');
[$open, $over] = $ir['attacking'] ? fight_waiting($userid) : [null, null];
$target = in_int('ID', 0, $_GET);
if ($target === 0 && $open !== null) {
    $target = $open['defender'];
}
$said = $over !== null ? play_outcome('info', 'You left it too long', fight_over_words($over)) : '';
$fight = $open;
$again = isset($_GET['again']);          // the return match a house fighter has asked for (engine/mods/Tent.php)
$played = false;
$won = null;

if (isset($_POST['do'])) {
    if (!verify_csrf_code('fight', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif (in_str('do', 10, '', $_POST) === 'start') {
        $got = fight_start($userid, $target, $again);
        if (is_array($got)) {
            $fight = $got;
        } else {
            $said = play_outcome('info', 'No fight', $got);
        }
    } else {
        $id = in_int('fight', 0, $_POST);
        switch (in_choice('do', ['turn', 'walk', 'finish'], '', $_POST)) {
            case 'turn':
                ['fight' => $fight, 'played' => $played] = fight_turn($userid, $id, in_int('turn', -1, $_POST), in_str('move', 10, '', $_POST), in_str('slot', 10, '', $_POST), isset($_POST['feint']));
                break;
            case 'walk':
                $seen = fight_get($userid, $id);
                $fight = $seen === null ? null : fight_walk($seen) ?? fight_get($userid, $id);
                break;
            case 'finish':
                $done = fight_finish($ir, $id, in_str('how', 12, '', $_POST));
                [$fight, $won] = $done === null ? [fight_get($userid, $id), null] : [$done['fight'], $done['won']];
                break;
        }
        if ($fight === null) {
            $said = play_outcome('info', 'There is no such fight', 'It is over, or it was never yours.');
        }
    }
}
if ($fight !== null && in_array($fight['state'], ['on', 'won'], true) && $target !== $fight['defender']) {
    page_stop('One fight at a time', 'You still have business with ' . e(fight_name($fight['defender'])) . '.', 'swords', "attack.php?ID={$fight['defender']}", 'Back to it');
}
if ($played && isset($fight['prize'])) {
    $said = tent_won_words($fight, e(fight_name($fight['defender'])));
} elseif ($fight !== null && $fight['state'] === 'done' && $won === null) {     // a request that lost the race for a finished fight has nothing to add to what the other one said
    $said = play_outcome('info', 'That fight is finished', 'You have already dealt with ' . e(fight_name($fight['defender'])) . '.');
}

if ($target === $userid) {
    page_stop('You cannot fight yourself', 'Take it out on the bags instead.', 'dumbbell', 'gym.php', 'The gym');
}
$both = $target > 0 ? fight_fighters([$userid, $target]) : [];
if (!isset($both[$target])) {
    page_stop('Nobody there', "Pick somebody to fight. The Battle Tent always has takers, and <a href='targets.php#near'>your targets</a> has people near your level.", 'swords', 'battletent.php', 'Battle Tent');
}
$me = $both[$userid];
$them = $both[$target];
$name = (string)$them['username'];
$tent = $fight === null ? tent_habit_of($them) : null;
if ($fight === null && $again) {
    if ($tent === null || !tent_asks($userid, $target)) {
        page_stop('Nobody is asking', 'A return match is had once, in the week that it was asked for.', 'swords', 'battletent.php', 'Battle Tent');
    }
    $them = tent_fit($me, $them);
}

if ($fight === null) {
    if ($said === '') {
        page_needs_freedom();
    }
    // the face-off
    $why = fight_refusal($me, $them);
    $shape = ['attacker' => $userid, 'defender' => $target, 'state' => 'face', 'turn' => 0, 'tell' => '', 'slot' => '', 'a_hp' => (int)$me['hp'], 'a_max' => $me['kit']['max'], 'a_edge' => 0,
        'd_hp' => (int)$them['hp'], 'd_max' => $them['kit']['max'], 'd_edge' => 0, 'kit' => ['a' => $me['kit'], 'd' => $them['kit']], 'log' => []];
    $man = $why === null ? minder_beside($target, time()) : null;
    if ($man !== null) {
        $shape['kit']['d']['man'] = minder_kit($man);
    }
    [$words, $tone, $detail] = fight_read($me['kit'], $them['kit'], (int)$me['hp'], (int)$them['hp']);
    echo "<div class='bout'>{$said}<h3 class='sr'>You against " . e($name) . '</h3>' . fight_ring($shape, (string)$me['username'], $name) . "<div class='faceoff'>" . fight_tape($me['kit'], $them['kit']);
    if ($why !== null) {
        echo "<div class='verdict v-no'><h4>Not now</h4><p>{$why}</p><a class='btn ghost' href='viewuser.php?u={$target}'>Their profile</a></div>";
    } else {
        echo ability_warning($target, e($name)) . "<div class='verdict v-{$tone}'><h4>{$words}</h4><p>{$detail}" . ($me['hp'] < $me['maxhp'] / 2 ? ' You are hurt, which does not help.' : '') . '</p>' . ($again ? '' : fair_warning($me, $them)) . school_turns($userid, $me, $them, $shape['kit'])
            . play_form("attack.php?ID={$target}" . ($again ? '&again=1' : ''), 'fight', "<button type='submit' class='big'>" . ($again ? 'Start the return match' : 'Start the fight') . "</button><small>" . ui_icon('bolt', 16) . ' Costs ' . number_format(fight_cost($me)) . ' of your ' . number_format((int)$me['energy']) . ' energy</small>', ['do' => 'start'], 'start', fight_token()) . '</div>';
    }
    echo '</div>' . ($man !== null ? minder_warning($man, $target, $name) : '') . ($tent !== null ? tent_note($userid, $target, $tent, $again ? tent_prize((int)$me['level']) : 0) : '') . '</div>';
} else {
    $n = $fight['turn'];
    echo "<div class='bout'>{$said}<h3 class='sr'>Your fight with " . e($name) . '</h3>' . fight_ring($fight, (string)$me['username'], $name, $played);
    if ($won !== null) {
        echo fight_won_words($won, $fight['ending']);
    } elseif ($fight['state'] === 'on') {
        echo fight_controls($fight, $name);
    } elseif ($fight['state'] === 'won') {
        echo fight_endings($fight, $name, $me, $them);
    } elseif ($fight['state'] === 'lost') {
        echo play_outcome('lose', e($name) . ' put you down', 'You wake up on the pavement with a headache. ' . e($name) . ' will hear that you tried.'
            . (($fight['respect'] ?? 0) < 0 ? ' Your gang loses 1 respect to theirs.' : ''), ['exp' => -(int)($fight['exp'] ?? 0)]);
    } elseif ($fight['state'] !== 'done') {
        echo play_outcome('info', ['walked' => 'You walked away', 'lapsed' => 'They are gone'][$fight['state']] ?? 'The fight is off', fight_over_words($fight), ['exp' => -(int)($fight['exp'] ?? 0)]);
    }
    if (!in_array($fight['state'], ['on', 'won'], true)) {
        echo "<p class='onward'><a class='btn ghost' href='" . ((int)$them['user_level'] === 0 && !resident_named($name) ? "battletent.php'>Battle Tent" : "viewuser.php?u={$target}'>Their profile") . '</a> ' . (in_array($fight['state'], ['done', 'lost'], true) ? replay_link('fight', $fight['id']) . ' ' : '') . ($fight['state'] === 'lost' ? "<a class='btn ghost' href='targets.php#near'>Somebody easier</a></p>" : "<a class='btn ghost' href='index.php'>Home</a></p>");
    }
    echo fight_rounds($fight, e($name)) . '</div>';
}
if (isset($_POST['do'])) {     // the header was printed before the turn was played: give js/live.js the numbers as they are now
    $live = api_live($userid);
    unset($live['notifications']);
    echo "<span id='fight-live' hidden data-live-now='" . e((string)json_encode($live)) . "'></span>";
}
$h->endpage();
