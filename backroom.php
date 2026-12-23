<?php
declare(strict_types=1);
/**
 * LMCodes: the Back Room. Blackjack, a draw machine, and dice between two players or with a regular (engine/mods/Backroom.php, BackroomDice.php).
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$level = (int)$ir['level'];
$t = in_choice('t', ['jack', 'draw', 'dice', 'book'], 'jack', $_GET);
$locked = (int)$ir['jail'] > 0 || (int)$ir['hospital'] > 0;       // no new games from a cell or a ward, but a game already begun can be finished
backroom_duel_sweep();

$said = '';
$new = [];                                                         // the cards this move put on the table: these are dealt, the rest just lie there
$held = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['deal', 'hit', 'stand', 'double', 'draw', 'offer', 'take', 'drop', 'claim', 'call', 'limit', 'practice', 'again'], '', $_POST);
    $id = in_int('id', 0, $_POST);
    $step = in_int('step', 0, $_POST);
    $stake = in_int('stake', 0, $_POST);
    $r = null;
    $why = null;
    if (!verify_csrf_code('backroom', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($locked && in_array($do, ['deal', 'offer', 'take', 'practice', 'again'], true)) {
        $why = 'Not until you are out.';
    } elseif ($do === 'deal' && ($t === 'jack' || $t === 'draw')) {
        $r = backroom_deal($userid, $level, $t, $stake, $id);
        $new = $t === 'jack' ? ['m0', 'd0', 'm1', 'd1'] : ['m0', 'm1', 'm2', 'm3', 'm4'];
    } elseif ($t === 'jack' && in_array($do, ['hit', 'stand', 'double'], true)) {
        $was = backroom_game($userid, 'jack');
        $r = backroom_jack($userid, $level, $id, $step, $do);
        if (isset($r['game'], $was)) {
            $new = $do === 'stand' ? [] : ['m' . strlen($was['mine']) / 2];
            if ((int)$r['game']['open'] === 0 && $r['game']['result'] !== 'bust') {
                for ($i = 1; $i < strlen($r['game']['theirs']) / 2; $i++) {
                    $new[] = "d{$i}";
                }
            }
        }
    } elseif ($t === 'draw' && $do === 'draw') {
        for ($i = 0; $i < 5; $i++) {
            in_int("k{$i}", 0, $_POST) === 1 ? $held[] = $i : $new[] = "m{$i}";
        }
        $r = backroom_draw($userid, $level, $id, $held);
    } elseif ($t === 'dice' && $do === 'offer') {
        $typed = in_str('who', 60, '', $_POST);
        $them = player_find($typed);
        $why = $typed !== '' && $them === null ? 'There is no player called ' . e($typed) . '.' : backroom_duel_offer($userid, $level, $stake, (int)($them['userid'] ?? 0));
        $said = $why === null ? play_outcome('info', 'Your dice are on the table', 'The stake is held by the house until somebody plays you for it.', ['money' => -$stake]) : '';
    } elseif ($t === 'dice' && $do === 'take') {
        $why = backroom_duel_take($userid, $level, $id);
        $said = $why === null ? play_outcome('info', 'The dice are rolled', 'You claim first.') : '';
    } elseif ($t === 'dice' && $do === 'practice') {
        $why = backroom_dice_start($userid, $level, in_int('who', 0, $_POST), $id);
    } elseif ($t === 'dice' && $do === 'again') {
        $was = $db->value('SELECT `stake` FROM `v4_backroom_duels` WHERE `id` = ?', [$id], 0);
        $got = backroom_duel_again($userid, $level, $id);
        $why = $got['why'] ?? null;
        $said = $why !== null || (int)$was === 0 ? '' : ($got['took'] ? play_outcome('info', 'They had asked for the same', 'The dice are rolled. You claim first.', ['money' => -(int)$was]) : play_outcome('info', 'You ask for the same again', 'The stake is held by the house until they answer.', ['money' => -(int)$was]));
    } elseif ($t === 'dice' && $do === 'drop') {
        $said = backroom_duel_drop($userid, $id) ? play_outcome('info', 'Offer closed', 'The stake has gone back to whoever put it up.') : '';
        $why = $said === '' ? 'That offer is no longer on the table.' : null;
    } elseif ($t === 'dice' && ($do === 'claim' || $do === 'call')) {
        $count = in_int('count', 0, $_POST);
        $why = $do === 'claim' && $count === 0 ? 'Say how many dice.' : backroom_duel_move($userid, $id, $step, $do === 'call' ? 0 : $count, in_int('face', 0, $_POST));
        $d = $why === null ? $db->row('SELECT * FROM `v4_backroom_duels` WHERE `id` = ?', [$id]) : null;
        if ($d !== null && $d['status'] === 'done') {          // called: by the player, or at once by a regular
            $claims = backroom_claims($d);
            $c = end($claims);
            $n = substr_count($d['a_dice'] . $d['b_dice'], (string)$c['face']);
            $won = (int)$d['winner'] === $userid;
            $title = $do === 'call' ? ($won ? 'You caught them' : 'They had it') : ($won ? 'They called, and you had it' : 'They caught you');
            $said = play_outcome($won ? 'win' : 'lose', $title, ($do === 'call' ? 'They' : 'You') . " claimed {$c['count']} dice showing {$c['face']}. There " . ($n === 1 ? 'is' : 'are') . " {$n}.",
                (int)$d['regular'] > 0 ? [] : ['money' => $won ? backroom_prize((int)$d['stake']) - (int)$d['stake'] : -(int)$d['stake']]);
        }
    } elseif ($t === 'book' && $do === 'limit') {
        $typed = in_str('limit', 12, '', $_POST);
        if ($typed !== '' && !ctype_digit($typed)) {
            $why = 'Write the limit as a whole number of dollars.';
        } else {
            $now = backroom_set_limit($userid, $level, $typed === '' ? null : min((int)$typed, 2000000000));
            $said = play_outcome('info', $now ? 'Your limit is lower from this moment' : 'Your new limit starts tomorrow', $now ? 'It cannot go back up today.' : 'Today&#39;s limit stays as it was.');
        }
    }
    if (isset($r['game'])) {
        $said = (int)$r['game']['open'] === 1 ? '' : backroom_said($r['game']);
    } elseif (isset($r['why'])) {
        $why = $r['why'];
        $new = [];
    }
    if ($why !== null) {
        $said = play_outcome('info', 'Nothing doing', $why);
    }
}

$me = ['money' => $_SERVER['REQUEST_METHOD'] === 'POST' ? $db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$userid], 0) : $ir['money']];
$today = backroom_today($userid, $level);
$jack = $t === 'jack' ? backroom_game($userid, 'jack') : null;
$draw = $t === 'draw' ? backroom_game($userid, 'draw') : null;
$duel = $t === 'dice' ? backroom_duel_of($userid) : null;
if ($locked && $t !== 'book' && $said === '' && (int)($jack['open'] ?? 0) === 0 && (int)($draw['open'] ?? 0) === 0 && $duel === null) {
    page_needs_freedom();
}
$token = request_csrf_code('backroom');
$here = "backroom.php?t={$t}";
$form = fn (string $do, string $inner, array $hidden = [], string $class = ''): string => play_form($here, 'backroom', $inner, ['do' => $do] + $hidden, $class, $token);

/** The box to name a stake in, under a finished or empty table. */
$stakes = function (string $game, ?array $g, string $press) use ($level, $today, $me, $locked, $form): string {
    $max = min(backroom_max_stake($level, $game), $today['left'], (int)$me['money']);
    $max -= $max % MCC_BACK_STAKE_STEP;
    if ($locked) {
        return "<p class='br-shut'>No new hands until you are out.</p>";
    }
    if ($max < MCC_BACK_STAKE_MIN) {
        return "<p class='br-shut'>" . ($today['left'] < MCC_BACK_STAKE_MIN ? 'You have reached your loss limit for today. The table opens to you again at midnight.' : 'You need at least ' . money_formatter(MCC_BACK_STAKE_MIN) . ' on you to sit down.') . '</p>';
    }
    return $form('deal', "<label for='stake'>Stake</label><input id='stake' type='number' name='stake' min='" . MCC_BACK_STAKE_MIN . "' max='{$max}' step='" . MCC_BACK_STAKE_STEP . "' value='" . max(MCC_BACK_STAKE_MIN, min($max, (int)($g['stake'] ?? 0))) . "' inputmode='numeric' required /><button class='big'>{$press}</button><small>"
        . money_formatter(MCC_BACK_STAKE_MIN) . ' to ' . money_formatter($max) . '</small>', ['id' => (int)($g['id'] ?? 0)], 'br-stake');
};

echo "<div class='br'><h3>The Back Room</h3><p class='lede'>Through the barber's, past the coats. The house always has the edge, and it is written on the wall. <a href='track.php'>There is racing today.</a></p>
<nav class='tabs' aria-label='Tables'>";
foreach (['jack' => 'Blackjack', 'draw' => 'The machine', 'dice' => 'Dice', 'book' => 'Your limits'] as $k => $name) {
    echo "<a href='backroom.php?t={$k}'" . ($k === $t ? " class='on' aria-current='page'" : '') . ">{$name}</a>";
}
echo "<a href='cardroom.php'>Card rooms</a><a href='casino.php'>The floor</a></nav>{$said}";

if ($t === 'jack') {
    $open = $jack !== null && (int)$jack['open'] === 1;
    $mine = backroom_unpack($jack['mine'] ?? '');
    $theirs = backroom_unpack($jack['theirs'] ?? '');
    $row = function (array $cards, string $side, bool $hide) use ($new): string {
        $out = '';
        foreach ($cards as $i => $c) {
            $turn = array_search("{$side}{$i}", $new, true);
            $out .= backroom_card($hide && $i === 1 ? null : $c, $turn !== false, (int)$turn);
        }
        return "<div class='hand' style='--c:" . max(1, count($cards)) . "'>{$out}</div>";
    };
    echo "<section class='felt' aria-label='The table'>";
    if ($jack === null) {
        echo "<div class='br-empty'><div class='hand' style='--c:2'>" . backroom_card(null) . backroom_card(null) . '</div><p>The dealer is waiting on your stake.</p></div>';
    } else {
        [$m, $soft] = backroom_total($mine);
        [$d] = backroom_total($open || $jack['result'] === 'bust' ? [$theirs[0]] : $theirs);
        echo "<div class='seat'><h4>Dealer <b>{$d}</b></h4>" . $row($theirs, 'd', $open || $jack['result'] === 'bust') . "</div>
        <p class='pot'>" . money_formatter(backroom_staked($jack)) . '<small>' . ($open ? 'on the table' : ($jack['doubled_on'] !== null ? 'staked, doubled' : 'staked')) . "</small></p>
        <div class='seat'><h4>You <b>{$m}</b>" . ($soft && $m < 21 ? '<small>soft</small>' : '') . '</h4>' . $row($mine, 'm', false) . '</div>';
    }
    if ($open) {
        $k = ['id' => (int)$jack['id'], 'step' => (int)$jack['step']];
        $can = count($mine) === 2 && $today['left'] >= (int)$jack['stake'] && (int)$me['money'] >= (int)$jack['stake'];
        echo "<div class='br-moves'>" . $form('hit', "<button class='big'>Hit</button>", $k) . $form('stand', "<button class='big ghost'>Stand</button>", $k)
            . (count($mine) === 2 ? $form('double', "<button class='big ghost'" . ($can ? '' : ' disabled') . '>Double</button>', $k) : '') . '</div>'
            . (count($mine) === 2 ? "<p class='br-note'>" . ($can ? 'Doubling puts down another ' . money_formatter((int)$jack['stake']) . ' and gives you one more card, no more.' : 'You cannot cover a double with what you have left.') . '</p>' : '')
            . (school_knows((int)$userid, 'cards') ? "<p class='br-note'>The book says: <b>" . school_card_book($m, $soft, $d, $can) . '</b>. You did the course. It does not beat the house, it only stops you helping it.</p>' : '');
    } else {
        echo $stakes('jack', $jack, 'Deal');
    }
    echo "</section>
    <section class='br-odds'><h4>What the house keeps</h4><p><strong>" . MCC_BACK_JACK_EDGE . "%</strong> of what you stake, on average, if you play every hand as well as it can be played. More if you guess.</p>
    <ul><li>" . MCC_BACK_DECKS . " packs, shuffled again for every hand. Counting cards gets you nowhere.</li><li>Blackjack pays 3 to 2. Any other win pays even money. A tie returns your stake.</li>
    <li>The dealer draws to 16 and to a soft 17, and looks for blackjack before you move.</li><li>Double on any first two cards. No splitting.</li></ul></section>";
} elseif ($t === 'draw') {
    $open = $draw !== null && (int)$draw['open'] === 1;
    $hand = backroom_unpack($draw['mine'] ?? '');
    $line = $hand ? backroom_hand($hand) : '';
    $cards = '';
    for ($i = 0; $i < 5; $i++) {
        $turn = array_search("m{$i}", $new, true);
        $face = backroom_card($hand[$i] ?? null, $turn !== false, (int)$turn);
        $cards .= $open ? "<label class='slot'><input type='checkbox' name='k{$i}' value='1' />{$face}<span class='on'>Keep</span><span class='off'>Swap</span></label>" : "<div class='slot'>{$face}</div>";
    }
    $stake = (int)($draw['stake'] ?? MCC_BACK_STAKE_MIN);
    echo "<div class='br-machine'><section class='felt cabinet' aria-label='The machine'>";
    if ($open) {
        echo $form('draw', "<div class='slots'>{$cards}</div><p class='br-note'>" . ($line === '' ? 'Nothing yet.' : 'You hold ' . strtolower(MCC_BACK_PAY_NAMES[$line]) . '.') . " Pick the cards to keep. The rest are swapped, once.</p><button class='big'>Draw</button>", ['id' => (int)$draw['id']], 'br-draw');
    } else {
        echo "<div class='slots'>{$cards}</div>" . $stakes('draw', $draw, 'Deal five');
    }
    echo "</section><section class='br-pays'><table><caption>Pays, for " . money_formatter($stake) . '</caption>';
    foreach (MCC_BACK_PAYS as $k => $x) {
        echo '<tr' . ($k === $line ? " class='hit'" : '') . '><th scope=\'row\'>' . MCC_BACK_PAY_NAMES[$k] . '</th><td>' . ($k === 'high' ? 'stake back' : money_formatter($x * $stake)) . '</td></tr>';
    }
    echo "</table></section></div>
    <section class='br-odds'><h4>What the machine keeps</h4><p><strong>" . MCC_BACK_DRAW_EDGE . "%</strong> of what you stake, on average, if you keep the right cards every time. That counts every one of the 2,598,960 hands it can deal.</p>
    <ul><li>One pack of 52, shuffled for each hand. The cards you will draw are already on top of it when you choose.</li><li>A pair of jacks or better is your own money coming back, not a win.</li></ul></section>";
} elseif ($t === 'dice') {
    $names = [];
    $past = $db->all("(SELECT * FROM `v4_backroom_duels` WHERE `a` = ? AND `status` = 'done' AND `winner` <> 0 ORDER BY `id` DESC LIMIT 5) UNION ALL (SELECT * FROM `v4_backroom_duels` WHERE `b` = ? AND `status` = 'done' ORDER BY `id` DESC LIMIT 5) ORDER BY `id` DESC LIMIT 5", [$userid, $userid]);
    $offers = $duel !== null && $duel['status'] === 'live' ? [] : $db->all("SELECT * FROM `v4_backroom_duels` WHERE `status` = 'offer' AND `until` > ? AND `a` <> ? AND `asked` IN (0, ?) ORDER BY `asked` DESC, `id` DESC LIMIT 15", [time(), $userid, $userid]);
    $ids = array_values(array_unique(array_map('intval', array_merge(...array_map(fn ($d) => [$d['a'], $d['b'], $d['asked']], [...$past, ...$offers, ...($duel ? [$duel] : [])]), ...[[0]]))));
    foreach ($db->all('SELECT `userid`, `username` FROM `users` WHERE `userid` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')', $ids) as $u) {
        $names[(int)$u['userid']] = "<a href='viewuser.php?u={$u['userid']}'>" . e($u['username']) . '</a>';
    }
    $who = fn (int $id): string => $names[$id] ?? 'someone';
    $game = backroom_dice_game($userid);
    // a game with a player comes first, then one with a regular, then the last one finished
    $show = $duel !== null && $duel['status'] === 'live' ? $duel : ($game ?? ($past && ($duel === null || (int)$past[0]['regular'] > 0) && time() - (int)$past[0]['made'] < 86400 ? $past[0] : null));
    $bar = '';
    if ($game === null && !$locked && ($duel === null || $duel['status'] === 'offer')) {
        $score = backroom_dice_score($userid);
        $after = backroom_dice_after($userid);
        foreach (backroom_dice_in() as $n) {
            $r = regular($n);
            [$w, $l] = $score[$n] ?? [0, 0];
            $bar .= '<li>' . tables_face(['k' => 'r', 'id' => $n], 72) . '<div><b>' . e($r['name']) . '</b><small>' . ($w + $l === 0 ? e($r['job']) : "You {$w}, them {$l}") . '</small><p>' . e($r['is']) . '</p></div>'
                . $form('practice', "<button class='ghost' aria-label='Roll dice with " . e($r['name']) . "'>Roll</button>", ['who' => $n, 'id' => $after]) . '</li>';
        }
        $bar = "<section class='br-bar'><h4>At the bar</h4><p>Regulars of the card rooms, played by the computer. They roll for nothing, at any hour. They see their own dice and hear your claims, the same as you.</p><ul>{$bar}</ul></section>";
    }
    if ($show !== null) {
        $live = $show['status'] === 'live';
        $side = (int)$show['a'] === $userid ? 'a' : 'b';
        $other = (int)$show[$side === 'a' ? 'b' : 'a'];
        $mine = $show["{$side}_dice"];
        $claims = backroom_claims($show);
        $last = $claims ? end($claims) : null;
        $my_turn = $live && (int)$show['turn'] === $userid;
        $reg = (int)$show['regular'];
        $dice = function (string $s) use ($last): string {
            $out = '';
            foreach (str_split($s) as $f) {
                $out .= backroom_die((int)$f, $last !== null && (int)$f === $last['face'] ? 'match' : '');
            }
            return "<div class='dice'>{$out}</div>";
        };
        // the other side's dice are not put in the page at all until the duel is over
        echo "<section class='felt duel'" . ($live && !$my_turn ? ' data-wait' : '') . " aria-label='Your duel'>
        <div class='seat'>" . ($reg > 0 ? "<div class='br-them'>" . tables_face(['k' => 'r', 'id' => $reg], 56) . '<h4>' . e(regular($reg)['name']) . '<small>computer</small></h4>' . ((string)$show['said'] !== '' ? '<q>' . e($show['said']) . '</q>' : '') . '</div>' : '<h4>' . $who($other) . '</h4>') . ($live ? "<div class='dice'>" . str_repeat(backroom_die(0), 5) . '</div>' : $dice($show[$side === 'a' ? 'b_dice' : 'a_dice'])) . "</div>
        <div class='claim'>";
        if ($last !== null) {
            echo '<small>' . ($last['who'] === $side ? 'You claim' : 'They claim') . ($live ? '' : 'ed') . "</small><p><b>{$last['count']}</b> of " . backroom_die($last['face']) . '</p>' . ($live ? '' : '<small>There ' . (($n = substr_count($show['a_dice'] . $show['b_dice'], (string)$last['face'])) === 1 ? 'was' : 'were') . " {$n}</small>");
        } else {
            echo '<small>' . ($live ? ($my_turn ? 'You claim first' : 'They claim first') : 'Nobody claimed anything') . '</small>';
        }
        echo "</div><div class='seat'><h4>You</h4>" . $dice($mine) . "</div><p class='pot'>" . ($reg > 0 ? 'For nothing<small>' . ($live ? 'no stake, no hurry' : ((int)$show['winner'] === $userid ? 'you win' : 'they win')) . '</small></p>' : money_formatter((int)$show['stake'] * 2) . '<small>' . ($live ? 'in the pot' : ((int)$show['winner'] === $userid ? 'pot, yours' : 'pot, theirs') . ((string)$show['ended'] === 'clock' ? ', on the clock' : '')) . '</small></p>');
        if (!$live && !$locked) {
            echo $form('again', "<button class='big'>Same again" . ($reg > 0 ? '' : ', ' . money_formatter((int)$show['stake'])) . '</button>', ['id' => (int)$show['id']], 'br-again');
        }
        if ($live && $reg === 0) {
            $left = max(0, (int)$show['until'] - time());
            echo "<p class='br-clock'>" . ($my_turn ? 'Answer in ' : 'They have ') . "<time data-left='{$left}' data-reload>" . sprintf('%d:%02d', intdiv($left, 60), $left % 60) . '</time>' . ($my_turn ? ' or the pot is theirs.' : ' to answer, or the pot is yours.') . '</p>';
        }
        if ($my_turn) {
            $k = ['id' => (int)$show['id'], 'step' => (int)$show['step']];
            $count = $last['count'] ?? 1;
            $face = ($last['face'] ?? 0) + 1;
            if ($face > 6) {
                [$count, $face] = [$count + 1, 1];
            }
            if ($last !== null) {
                $have = substr_count($mine, (string)$last['face']);
                echo "<p class='br-note'>You hold {$have} of them" . ($have >= $last['count'] ? ', so the claim is true.' : ', so they need ' . ($last['count'] - $have) . ' in their five. Blind chance of that: ' . backroom_claim_chance($mine, $last['count'], $last['face']) . '%.') . '</p>' . $form('call', "<button class='big danger'>Call it a lie</button>", $k, 'br-call');
            }
            if ($count <= 10) {
                $options = '';
                for ($i = $count; $i <= 10; $i++) {
                    $options .= "<option value='{$i}'>{$i}</option>";
                }
                $faces = '';
                for ($i = 1; $i <= 6; $i++) {
                    $faces .= "<label><input type='radio' name='face' value='{$i}'" . ($i === $face ? ' checked' : '') . ' />' . backroom_die($i) . '</label>';
                }
                echo $form('claim', "<label for='count'>I say there are at least</label><select id='count' name='count'>{$options}</select><fieldset><legend>showing</legend>{$faces}</fieldset><button class='big'>" . ($last === null ? 'Claim' : 'Raise') . '</button>', $k, 'br-claim');
            }
        }
        if (count($claims) > 1) {
            echo "<ol class='said'>";
            foreach ($claims as $c) {
                echo '<li>' . ($c['who'] === $side ? 'You' : 'Them') . ": <b>{$c['count']}</b> " . backroom_die($c['face']) . '</li>';
            }
            echo '</ol>';
        }
        echo '</section>';
    }
    if ($duel !== null && $duel['status'] === 'offer') {
        $left = max(0, (int)$duel['until'] - time());
        echo "<section class='felt offer' data-wait><p class='pot'>" . money_formatter((int)$duel['stake']) . '<small>held for your offer to ' . ((int)$duel['asked'] > 0 ? $who((int)$duel['asked']) : 'anybody') . "</small></p><p class='br-clock'>Comes back to you in <time data-left='{$left}' data-reload>" . sprintf('%d:%02d', intdiv($left, 60), $left % 60) . '</time> if nobody plays.</p>'
            . $form('drop', "<button class='ghost'>Take it back</button>", ['id' => (int)$duel['id']]) . '</section>';
    }
    if ($duel === null || $duel['status'] === 'offer') {
        echo ($duel === null && !$offers ? $bar : '') . "<div class='br-lobby'><section><h4>On the table</h4>";
        if (!$offers) {
            echo "<p class='quiet'>No player is looking for a game." . ($duel === null ? ' Put your own stake down and see who sits.' : ' Roll with a regular while you wait.') . '</p>';
        } else {
            echo "<ul class='offers'>";
            foreach ($offers as $o) {
                $asked = (int)$o['asked'] === $userid;
                $can = $duel === null && !$locked && (int)$o['stake'] <= min($today['left'], (int)$me['money'], backroom_max_stake($level, 'dice'));
                echo '<li><span>' . $who((int)$o['a']) . ($asked ? " <em class='tag gold'>asked for you</em>" : '') . '</span><b>' . money_formatter((int)$o['stake']) . '</b>'
                    . ($can ? $form('take', '<button>Play</button>', ['id' => (int)$o['id']]) : "<small class='quiet'>" . ($duel !== null ? 'one at a time' : 'too rich for you') . '</small>') . ($asked ? $form('drop', "<button class='ghost'>Turn down</button>", ['id' => (int)$o['id']]) : '') . '</li>';
            }
            echo '</ul>';
        }
        echo '</section>';
        $max = min(backroom_max_stake($level, 'dice'), $today['left'], (int)$me['money']);
        $max -= $max % MCC_BACK_STAKE_STEP;
        if ($duel === null && !$locked) {
            $known = "<datalist id='br-known'>" . implode('', array_map(fn (array $u): string => "<option value='" . e($u['username']) . "'></option>", tables_call_known($userid, (int)$ir['gang']))) . '</datalist>';
            echo '<section><h4>Offer a game</h4>' . ($max < MCC_BACK_STAKE_MIN ? "<p class='quiet'>You have nothing left to stake today.</p>"
                : $form('offer', "<label for='stake'>Stake, each</label><input id='stake' type='number' name='stake' min='" . MCC_BACK_STAKE_MIN . "' max='{$max}' step='" . MCC_BACK_STAKE_STEP . "' value='" . min($max, 500) . "' inputmode='numeric' required /><label for='who'>Who, by name, or leave it empty for anybody</label><input id='who' type='text' name='who' maxlength='60' list='br-known' autocomplete='off' />{$known}<button>Put it on the table</button>", [], 'br-offer')) . '</section>';
        }
        echo '</div>' . ($duel === null && !$offers ? '' : $bar);
    }
    echo "<section class='br-odds'><h4>How it goes</h4><ul><li>You each roll five dice and see only your own. Take turns to claim how many of all ten show one face.</li>
    <li>Every claim must beat the last: more dice, or as many of a higher face. Or call it a lie, and both sides show.</li><li>If the dice are there, the claim wins. If not, the caller does.</li>
    <li>You have " . intdiv(MCC_BACK_DICE_TURN, 60) . ' minutes a turn. Run out and you lose the pot, so sit down only if you can stay.</li><li>The house keeps ' . MCC_BACK_DICE_FEE . '% of the pot. The rest is between the two of you, up to a limit: ' . MCC_TABLE_PAIR . '% of what the lower of you may lose in a day.</li><li>With a regular there is no stake and no clock.</li></ul></section>';
    if ($past) {
        echo "<section class='br-past'><h4>Your last duels</h4><ul>";
        foreach ($past as $d) {
            $won = (int)$d['winner'] === $userid;
            if ((int)$d['regular'] > 0) {
                echo '<li>' . ($won ? 'Beat ' : 'Lost to ') . e(regular((int)$d['regular'])['name']) . ' <b>for nothing</b></li>';
                continue;
            }
            echo '<li>' . ($won ? 'Beat ' : 'Lost to ') . $who((int)((int)$d['a'] === $userid ? $d['b'] : $d['a'])) . ' <b>' . ($won ? '+' . money_formatter(backroom_prize((int)$d['stake']) - (int)$d['stake']) : '&minus;' . money_formatter((int)$d['stake'])) . '</b></li>';
        }
        echo '</ul></section>';
    }
} else {
    $week = backroom_week($userid);
    $lost = max(0, $today['limit'] - $today['left']);
    $house = backroom_level($level) * MCC_BACK_LOSS_PER_LEVEL;
    echo "<div class='br-book'><section><h4>This week</h4>";
    if (!$week) {
        echo "<p class='quiet'>You have not played since Monday.</p>";
    } else {
        $sum = 0;
        echo "<table class='table' width='100%'><tr><th>Game</th><th>Played</th><th>Staked</th><th>Came back</th><th>You are</th></tr>";
        foreach ($week as $w) {
            $net = (int)$w['returned'] - (int)$w['staked'];
            $sum += $net;
            echo '<tr><td>' . MCC_BACK_GAMES[$w['game']] . "</td><td>{$w['plays']}</td><td>" . money_formatter($w['staked']) . '</td><td>' . money_formatter($w['returned']) . '</td><td>' . ($net < 0 ? 'down ' : ($net > 0 ? 'up ' : 'level')) . ($net !== 0 ? money_formatter(abs($net)) : '') . '</td></tr>';
        }
        echo "</table><p class='sum'>" . ($sum === 0 ? 'You are level since Monday.' : 'Since Monday you are <b>' . ($sum < 0 ? 'down ' : 'up ') . money_formatter(abs($sum)) . '</b>.') . '</p>';
    }
    echo "<p class='quiet'>Money still on the table counts as lost until it comes back.</p></section>
    <section><h4>Today&#39;s limit</h4><p class='sum'><b>" . money_formatter($today['left']) . '</b> left to lose of ' . money_formatter($today['limit']) . "</p><span class='bar'><i style='--v:" . ($today['limit'] > 0 ? min(100, (int)round($lost / $today['limit'] * 100)) : 100) . "%'></i></span>
    <p>The house stops you at " . money_formatter($house) . " a day at your level, over everything: these tables, the <a href='casino.php'>slots, the roulette and the lucky boxes</a>, the card rooms and the races. You can set a lower limit of your own.</p>"
        . $form('limit', "<label for='limit'>The most I will lose in a day</label><input id='limit' type='text' inputmode='numeric' pattern='[0-9]*' maxlength='9' name='limit' value='" . ($today['own'] ?? '') . "' placeholder='No limit of my own' /><button>Set it</button>", [], 'br-limit')
        . "<p class='quiet'>A lower limit starts now. A higher one, or none, starts tomorrow. Set it to 0 to keep yourself out.</p></section></div>";
}
echo "<p class='quiet'>Rather have a house than play against one? <a href='club.php'>Open a club</a>.</p></div>";
$h->endpage();
