<?php
declare(strict_types=1);
/**
 * LMCodes: Crosstown, the quiet game for two at the back of the card rooms (engine/mods/Crosstown.php).
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$level = (int)$ir['level'];
$id = in_int('game', 0, $_GET);
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['offer', 'practice', 'take', 'drop', 'lay', 'give'], '', $_POST);
    $n = in_int('id', 0, $_POST);
    if (!verify_csrf_code('crosstown', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $why = null;
        if ($do === 'offer') {
            $why = crosstown_offer($ir, in_int('to', 0, $_POST), in_int('stake', 0, $_POST));
            $said = $why === null ? play_outcome('info', 'Asked', 'The offer stands for a day. You will hear.') : '';
        } elseif ($do === 'practice' || $do === 'take') {
            $got = $do === 'practice' ? crosstown_practice($ir) : crosstown_take($ir, $n);
            $why = $got['why'] ?? null;
            $id = $got['game'] ?? $id;
        } elseif ($do === 'drop') {
            $why = crosstown_drop($userid, $n);
            $said = $why === null ? play_outcome('info', 'That is that', 'The offer is gone, and any stake is back in the pocket it came from.') : '';
        } elseif ($do === 'lay') {
            $why = isset($_POST['card']) ? crosstown_move($userid, $id, in_int('step', 0, $_POST), in_int('card', -1, $_POST), in_int('at', -1, $_POST)) : 'Pick a card first, then an empty corner.';
        } elseif ($do === 'give') {
            $why = crosstown_give_up($userid, $id);
        } else {
            $why = 'Choose what to do.';
        }
        if ($why !== null) {
            $said = play_outcome('info', 'Not like that', $why);
        }
    }
}
$token = request_csrf_code('crosstown');
$form = fn (string $do, string $inner, array $hidden = [], string $class = '', string $to = 'crosstown.php'): string => play_form($to, 'crosstown', $inner, ['do' => $do] + $hidden, $class, $token);

/** The nine corners. $lay is true when the viewer may lay a card on them; $own is the way they score. */
function crosstown_grid(array $grid, string $own, bool $lay, ?array $last = null): string
{
    $score = crosstown_score($grid);
    $o = "<div class='xt'>";
    $tag = function (string $way, int $i) use ($score, $own): string {
        $got = $score[$way][$i];
        return "<span class='xt-sum" . ($way === $own ? ' mine' : '') . ($got !== null ? ' got' : '') . "' title='" . ucfirst($way) . ' ' . ($i + 1) . ($got !== null ? ': ' . MCC_CROSS_WORDS[$got[1]] : '') . "'>" . ($got !== null ? $got[0] : '') . '</span>';
    };
    foreach ($grid as $at => $card) {
        $where = 'street ' . (intdiv($at, 3) + 1) . ', avenue ' . ($at % 3 + 1);
        $o .= "<div class='xt-at'>" . ($card !== null ? crosstown_card($card, $last !== null && $last['at'] === $at ? 'last' : '') : ($lay ? "<button name='at' value='{$at}' aria-label='Lay it on {$where}'></button>" : '<i></i>')) . '</div>';
        if ($at % 3 === 2) {
            $o .= $tag('street', intdiv($at, 3));
        }
    }
    return $o . $tag('avenue', 0) . $tag('avenue', 1) . $tag('avenue', 2) . '</div>';
}

$g = $id > 0 ? crosstown_get($id, $userid) : null;
if ($id > 0 && $g === null) {
    page_stop('No such game', 'It is finished and swept up, or it was never yours.', 'cards', 'crosstown.php', 'Crosstown');
}

// ---- one game --------------------------------------------------------------------------------------------------------
if ($g !== null && $g['status'] !== 'offer') {
    $s = $g['s'];
    $me = crosstown_side($g, $userid);
    $them = $me === 'a' ? 'b' : 'a';
    if ((int)$g['regular'] > 0) {
        $r = regular((int)$g['regular']);
        $name = e($r['name']);
        $face = tables_face(['k' => 'r', 'id' => (int)$g['regular']], 44);
        $who = "<b>{$name}</b><small class='cpu'>computer</small>";
    } else {
        $name = e((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [(int)$g[$them]], 'Somebody'));
        $face = art_face_img((int)$g[$them], 44);
        $who = "<b><a href='viewuser.php?u={$g[$them]}'>{$name}</a></b>";
    }
    $sum = crosstown_totals($s);
    $live = $g['status'] === 'live';
    $mine = $live && (int)$g['turn'] === $userid;
    $own = $s['street'] === $me ? 'street' : 'avenue';
    echo "<div class='xg' id='xg' data-id='{$g['id']}' data-step='{$g['step']}'" . ($live && !$mine ? " data-wait='1'" : '') . ">{$said}<div class='xg-top'>{$face}<p>{$who}</p><p class='xg-score' aria-label='You {$sum[$me]}, them {$sum[$them]}'><b>{$sum[$me]}</b> <span>to</span> <b>{$sum[$them]}</b></p></div>";
    if (!$live) {
        $won = (int)$g['winner'] === $userid;
        $prize = 2 * (int)$g['stake'] - intdiv(2 * (int)$g['stake'] * MCC_CROSS_FEE, 100);
        $why = ['gave' => $won ? 'They gave it up.' : 'You gave it up.', 'clock' => $won ? 'Their day ran out.' : 'Your day ran out.'][$g['how']] ?? '';
        echo "<h3 class='xg-end'>" . ((int)$g['winner'] === 0 ? 'Level' : ($won ? 'Yours' : "{$name} wins")) . '</h3><p class="lede">' . $why . ((int)$g['stake'] > 0 ? ' ' . ((int)$g['winner'] === 0 ? 'Both stakes went back.' : ($won ? money_formatter($prize) . ' to you.' : 'Your ' . money_formatter($g['stake']) . ' went with it.')) : ($why === '' ? 'Nothing on it but pride.' : '')) . '</p>';
        if ((int)$g['regular'] > 0) {
            echo '<p class="xg-line">&quot;' . e(regular_line((int)$g['regular'], $won ? 'lose' : 'win')) . '&quot;</p>';
        }
    } else {
        echo "<p class='xg-turn'><b>" . ($mine ? 'Your move.' : "{$name} to move.") . '</b> Round ' . $s['round'] . ' of 2. You have the <b>' . ($own === 'street' ? 'streets, across' : 'avenues, down') . '</b>.'
            . ((int)$g['stake'] > 0 ? ' ' . money_formatter($g['stake']) . ' each.' : '') . ((int)$g['regular'] === 0 ? ' ' . ($mine ? 'You have' : 'They have') . ' ' . city_clock((int)$g['until'] - time(), true) . '.' : '') . '</p>';
        $last = $s['last'] !== null && $s['last']['round'] === $s['round'] ? $s['last'] : null;
        $hand = '';
        foreach (crosstown_hand($g, $userid) as $i => $c) {
            $hand .= $mine ? "<label class='xh'><input type='radio' name='card' value='{$c}' required" . ($i === 0 ? ' checked' : '') . ' />' . crosstown_card($c) . '</label>' : "<span class='xh'>" . crosstown_card($c) . '</span>';
        }
        $table = crosstown_grid($s['grid'], $own, $mine, $last) . "<fieldset class='xg-hand'><legend>" . ($mine ? 'Pick a card, then a corner' : 'Your cards') . "</legend>{$hand}</fieldset>";
        echo $mine ? $form('lay', $table, ['step' => (int)$g['step']], 'xg-play', "crosstown.php?game={$g['id']}") : "<div class='xg-play'>{$table}</div>";
    }
    if ($s['done']) {
        echo "<div class='xg-done'>";
        foreach ($s['done'] as $i => $d) {
            $way = $d['street'] === $me ? 'street' : 'avenue';
            echo '<section><h4>' . ['First', 'Second'][$i] . " round, {$d[$me]} to {$d[$them]}</h4><p class='quiet'>You had the {$way}s.</p>" . crosstown_grid($d['grid'], $way, false) . '</section>';
        }
        echo '</div>';
    }
    echo "<div class='xg-foot'><a href='crosstown.php'>All your games</a>" . ($live ? "<details><summary>Give it up</summary>" . $form('give', "<button class='danger'>Give up the game" . ((int)$g['stake'] > 0 ? ' and ' . money_formatter($g['stake']) : '') . '</button>', [], '', "crosstown.php?game={$g['id']}") . '</details>'
        : ((int)$g['regular'] > 0 ? $form('practice', "<button>Another</button>") : $form('offer', '<button>Ask for another' . ((int)$g['stake'] > 0 ? ', ' . money_formatter($g['stake']) : '') . '</button>', ['to' => (int)$g[$them], 'stake' => (int)$g['stake']]))) . '</div></div>';
    $h->endpage();
    exit;
}

// ---- all of them -----------------------------------------------------------------------------------------------------
$today = backroom_today($userid, $level);
$games = crosstown_games($userid);
$offers = crosstown_offers($userid);
$to = in_int('to', 0, $_GET);
echo "<div class='xl'><h3>Crosstown</h3><p class='lede'>A quiet game for two, played over a day or a week. One of you owns the streets, the other the avenues, and you share the corners.</p>{$said}<div class='xl-cols'><div>";
$open = array_filter($games, fn (array $x): bool => $x['status'] !== 'done');
$row = function (array $x) use ($userid, $form): string {
    $me = (int)$x['a'] === $userid ? 'a' : 'b';
    $who = (int)$x['regular'] > 0 ? e(regular((int)$x['regular'])['name']) . ' <small class="cpu">computer</small>' : (($n = $x[$me === 'a' ? 'b_name' : 'a_name']) !== null ? e($n) : 'Anybody');
    $face = (int)$x['regular'] > 0 ? tables_face(['k' => 'r', 'id' => (int)$x['regular']], 44) : (($o = $me === 'a' ? ((int)$x['b'] ?: (int)$x['asked']) : (int)$x['a']) > 0 ? art_face_img($o, 44) : "<span class='xl-any'>" . ui_icon('users', 22) . '</span>');
    $stake = (int)$x['stake'] > 0 ? ', ' . money_formatter($x['stake']) : '';
    $turn = (int)$x['turn'] === $userid;
    [$say, $act] = match ($x['status']) {
        'offer' => ['Waiting for an answer' . $stake, $form('drop', "<button class='ghost'>Take it back</button>", ['id' => (int)$x['id']])],
        'live' => [($turn ? 'Your move' : 'Their move') . ((int)$x['regular'] === 0 ? ', ' . city_clock((int)$x['until'] - time(), true) . ' left' : '') . $stake, "<a class='btn" . ($turn ? '' : ' ghost') . "' href='crosstown.php?game={$x['id']}'>" . ($turn ? 'Play' : 'Look') . '</a>'],
        default => [((int)$x['winner'] === 0 ? 'Level' : ((int)$x['winner'] === $userid ? 'You won' : 'You lost')) . $stake, "<a class='btn ghost' href='crosstown.php?game={$x['id']}'>See it</a>"],
    };
    return "<li>{$face}<p><b>{$who}</b><small>{$say}</small></p>{$act}</li>";
};
foreach ($offers as $x) {
    if ((int)$x['asked'] === $userid) {
        echo "<section class='xl-ask'>" . art_face_img((int)$x['a'], 56) . "<div><p><a href='viewuser.php?u={$x['a']}'>" . e($x['username']) . '</a> asks you to a game' . ((int)$x['stake'] > 0 ? ' for ' . money_formatter($x['stake']) . ' each.' : ', for nothing.') . '</p>' . $form('take', '<button>Play</button>', ['id' => (int)$x['id']]) . $form('drop', "<button class='ghost'>Say no</button>", ['id' => (int)$x['id']]) . '</div></section>';
    }
}
echo '<h4>Your games</h4>' . ($open ? "<ul class='xl-list'>" . implode('', array_map($row, $open)) . '</ul>' : "<p class='quiet'>None going.</p>");
$any = array_filter($offers, fn (array $x): bool => (int)$x['asked'] === 0);
if ($any) {
    echo "<h4>Looking for a game</h4><ul class='xl-list'>";
    foreach ($any as $x) {
        echo '<li>' . art_face_img((int)$x['a'], 44) . "<p><b><a href='viewuser.php?u={$x['a']}'>" . e($x['username']) . '</a></b><small>' . ((int)$x['stake'] > 0 ? money_formatter($x['stake']) . ' each' : 'For nothing') . '</small></p>' . $form('take', "<button class='ghost'>Play</button>", ['id' => (int)$x['id']]) . '</li>';
    }
    echo '</ul>';
}
echo "<h4>Start one</h4>" . $form('offer', "<label for='xl-to'>Player number<small>Leave it empty and anybody may answer.</small></label><input id='xl-to' type='number' name='to' min='1' inputmode='numeric'" . ($to > 0 ? " value='{$to}'" : '') . " /><label for='xl-stake'>Stake<small>0 to play for nothing. The most is " . money_formatter(crosstown_max($level)) . ', and it counts against your loss limit: ' . money_formatter($today['left']) . " left today.</small></label><input id='xl-stake' type='number' name='stake' min='0' max='" . crosstown_max($level) . "' step='" . MCC_BACK_STAKE_STEP . "' value='0' inputmode='numeric' /><button>Ask</button>", [], 'xl-new')
    . $form('practice', "<button class='ghost'>Practise with a regular</button><small class='quiet'>A computer player. For nothing, and no waiting.</small>", [], 'xl-try');
$done = array_slice(array_filter($games, fn (array $x): bool => $x['status'] === 'done'), 0, 8);
if ($done) {
    echo "<h4>Finished</h4><ul class='xl-list'>" . implode('', array_map($row, $done)) . '</ul>';
}
$eg = ['flush' => [3, 4, 5], 'three' => [6, 15, 24], 'run' => [1, 11, 21], 'line' => [18, 21, 25], 'pair' => [7, 16, 2]];
echo "</div><aside><h4>How it goes</h4><p>Twenty-seven trams: one to nine, on three lines. You hold three. Lay one on any empty corner and you draw another.</p><p>When all nine corners are full, whoever has the streets scores the three rows, and whoever has the avenues scores the three columns.</p><ul class='xl-eg'>";
foreach ($eg as $k => $cards) {
    echo '<li><span>' . implode('', array_map('crosstown_card', $cards)) . '</span><p>' . ucfirst(MCC_CROSS_WORDS[$k]) . '</p><b>' . MCC_CROSS_POINTS[$k] . '</b></li>';
}
echo '</ul><p>Then change sides and play it again. Most points over both rounds wins.</p><p class="quiet">You have a day for each move against a player, and lose if it runs out. On a staked game the house keeps ' . MCC_CROSS_FEE . "% of the two stakes. Level games give both stakes back.</p><p><a href='cardroom.php'>Back to the card rooms</a></p></aside></div></div>";
$h->endpage();
