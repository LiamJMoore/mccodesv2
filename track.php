<?php
declare(strict_types=1);
/**
 * LMCodes: the races. Today's cards, a race and its paper, your stable, the sales, the stud and the hall of champions
 * (engine/mods/Track*.php).
 */
global $db, $ir, $userid, $h, $set;
require_once('globals.php');
$now = time();
if ($now >= (int)($set['engine_track_due'] ?? 0)) {
    track_tick($now);
}
$level = (int)$ir['level'];
$t = in_choice('t', ['card', 'race', 'stable', 'horse', 'sales', 'stud', 'hall'], 'card', $_GET);
$id = in_int('r', 0, $_GET);
$hid = in_int('h', 0, $_GET);
$here = "track.php?t={$t}" . ($t === 'race' ? "&r={$id}" : ($t === 'horse' ? "&h={$hid}" : ''));
$locked = (int)$ir['jail'] > 0 || (int)$ir['hospital'] > 0;
$w = track_words();
$said = '';
$ask = null;                                                       // a first-and-second waiting for a yes to its price

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_str('do', 12, '', $_POST);
    $horse = in_int('horse', 0, $_POST);
    $r = null;
    if (!verify_csrf_code('track', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'bet' || $do === 'sure') {
        $kind = in_choice('kind', array_keys(MCC_TRACK_BETS), '', $_POST);
        $second = $kind === 'two' ? in_int('second', 0, $_POST) : 0;
        $stake = in_int('stake', 0, $_POST);
        if ($kind === 'two' && $do === 'bet') {
            $pair = array_column($db->all('SELECT * FROM `v4_track_runners` WHERE `race` = ? AND `horse` IN (?, ?)', [$id, $horse, $second]), null, 'horse');
            if (count($pair) !== 2) {
                $r = 'Pick two different horses, the winner first.';
            } else {
                $ask = ['horse' => $horse, 'second' => $second, 'stake' => $stake, 'price' => track_quote('two', $pair[$horse], $pair[$second])];
            }
        } else {
            $r = track_bet($userid, $level, $id, $kind, $horse, $second, $stake, in_int($do === 'sure' ? 'seen' : ($kind === 'place' ? "p{$horse}" : "w{$horse}"), 0, $_POST));
            if (is_array($r)) {
                $said = play_outcome('info', 'The slip is written', money_formatter($stake) . ' at ' . track_odds($r['price']) . '. If it comes in you get ' . money_formatter($r['back']) . '. They do not give it back otherwise.', ['money' => -$stake]);
            }
        }
    } elseif ($do === 'tip') {
        $lad = in_int('lad', 9, $_POST);
        $r = track_tip($userid, $level, $id, $lad);
        if (is_array($r)) {
            $said = play_outcome('info', $w['lads'][$lad][0] . ' leans in', '&ldquo;' . $w['lads'][$lad][2][random_int(0, 3)] . '&rdquo; The name is <b>' . e((string)$db->value('SELECT `name` FROM `v4_track_horses` WHERE `id` = ?', [$r['horse']], '')) . '</b>.', ['money' => -track_tip_price($level)]);
        }
    } elseif ($do === 'nobble') {
        $r = track_nobble($userid, $level, $id);
        if (is_array($r)) {
            $said = $r['caught'] ? play_outcome('lose', 'A lantern, and a voice behind it', 'The groom was not asleep. The groom was not even tired. Your slips on this race are void.', ['money' => -track_nobble_price($level), 'jail' => $r['jail']])
                : play_outcome('info', 'It ate the lot', 'The favourite looked at you with great trust. It will not be running its best. The stewards may wonder why, after.', ['money' => -track_nobble_price($level)]);
        }
    } elseif ($do === 'ringer') {
        $price = track_ringer_price($level, (int)$db->value('SELECT `purse` FROM `v4_track_races` WHERE `id` = ?', [$id], 0));
        $r = track_ringer($userid, $level, $id);
        if (is_array($r)) {
            $said = play_outcome('info', 'The paint is nearly dry', 'Same height, same socks, and a good deal faster. Keep it out of the rain, and away from anybody with a sponge.', ['money' => -$price]);
        }
    } elseif ($do === 'buy') {
        $r = track_buy($userid, $horse, in_int('seen', 0, $_POST));
        if (is_array($r)) {
            $said = play_outcome('win', 'Sold, to you', e($r['name']) . " is in your colours. <a href='track.php?t=horse&amp;h={$horse}'>Go and introduce yourself</a>.", ['money' => -$r['price']]);
        }
    } elseif ($do === 'shares') {
        $r = track_buy_shares($userid, $horse, $n = in_int('n', 0, $_POST), in_int('seen' . $n, in_int('seen', 0, $_POST), $_POST));
        if (is_array($r)) {
            $said = play_outcome('win', 'You own part of a horse', ($r['n'] === 1 ? 'A tenth' : "{$r['n']} tenths") . ' of ' . e($r['name']) . '. Which tenth is a matter for you and the trainer.', ['money' => -$r['price']]);
        }
    } elseif ($do === 'cashout') {
        $r = track_cash_out($userid, $horse, in_int('seen', 0, $_POST));
        if (is_array($r)) {
            $said = play_outcome('info', 'You are out', 'Your part of ' . e($r['name']) . ' has gone back to the trainers.', ['money' => $r['price']]);
        }
    } elseif ($do === 'offer') {
        $r = track_offer($userid, $horse, in_str('who', 25, '', $_POST), in_int('n', 0, $_POST));
        if (is_array($r)) {
            $said = $r['n'] > 0 ? play_outcome('info', 'The offer is on the table', e($r['who']) . " can buy {$r['n']} " . ($r['n'] === 1 ? 'share' : 'shares') . ' of ' . e($r['name']) . ' at the price on its page. The money comes to you if they do.') : play_outcome('info', 'Offer withdrawn', e($r['who']) . ' has nothing to answer now.');
        }
    } elseif ($do === 'sell') {
        $r = track_sell($userid, $horse, in_int('seen', 0, $_POST));
        if (is_array($r)) {
            $said = play_outcome('info', 'Led away', e($r['name']) . ' went without looking back.' . ($r['others'] ? ' Everybody with a share has been paid theirs.' : ''), ['money' => $r['price']]);
        }
    } elseif ($do === 'work') {
        $work = in_str('work', 8, '', $_POST);
        $r = track_work($userid, $horse, $work);
        if (is_array($r)) {
            $say = $r['strain'] ? 'It was tired, you pushed, and it pulled up lame. Nothing broken. It needs days, not hours.' : match ($work) {
                'gallop' => $r['gain'] >= 0.35 ? 'It found another gear and looked surprised. ' . track_more($r['left']) : track_more($r['left']) . ' It blew hard and enjoyed itself.',
                'hill' => 'Up, down, and up again. It will get a little further now.', 'gate' => 'In and out of the gate until it was bored, which is the idea.', default => 'It walked down to the water, thought about it, and swam.' };
            $said = play_outcome($r['strain'] ? 'lose' : 'info', e($r['name']) . ($r['strain'] ? ' is lame' : ': ' . strtolower(MCC_TRACK_WORKS[$work][0])), $say, ['money' => -$r['price']]);
        }
    } elseif ($do === 'enter') {
        $r = track_enter($userid, $horse, in_int('race', 0, $_POST), in_int('jockey', 99, $_POST), in_choice('orders', array_keys(MCC_TRACK_STYLES), '', $_POST));
        if (is_array($r)) {
            $said = play_outcome('win', 'It is in the paper', e($r['name']) . " is entered for the <a href='track.php?t=race&amp;r={$r['race']['id']}'>{$r['race']['name']}</a>, " . date('D H:i', (int)$r['race']['off']) . ' at ' . e(track_cities()[(int)$r['race']['city']] ?? '') . '.', ['money' => -$r['price']]);
        }
    } elseif ($do === 'scratch') {
        $r = track_scratch($userid, $horse);
        if (is_array($r)) {
            $said = play_outcome('info', 'Taken out', e($r['name']) . ' stays at home. The course keeps the fee.');
        }
    } elseif ($do === 'name') {
        $r = track_rename($userid, $horse, in_str('name', 40, '', $_POST));
        if (is_array($r)) {
            $said = play_outcome('win', 'Painted on the door', e($r['was']) . ' is ' . e($r['name']) . ' from today. It will answer to neither.');
        }
    } elseif ($do === 'retire') {
        $to = in_choice('to', ['stud', 'island'], '', $_POST);
        $r = track_retire($userid, $horse, $to);
        if (is_array($r)) {
            $said = play_outcome('win', 'The last box is swept', e($r['name']) . ($to === 'island' ? ' has gone over on the launch. The first thing it did was roll.' : ' has done with racing. The paddock gate is open.'));
        }
    } elseif ($do === 'breed') {
        $r = track_breed($userid, $horse, in_int('stud', 0, $_POST), in_int('seen', 0, $_POST));
        if (is_array($r)) {
            $said = play_outcome('win', 'Seven days', e($r['name']) . ' to ' . e($r['sire']) . '. Now there is nothing to do but wait, and think of names.', ['money' => -$r['price']]);
        }
    } elseif ($do === 'breakin') {
        $r = track_break_in($userid, $horse);
        if (is_array($r)) {
            $said = play_outcome('win', 'First saddle', e($r['name']) . ' threw two riders and forgave the third. It is in training.');
        }
    } elseif ($do === 'apple') {
        $r = track_apple($userid, $horse);
        if (is_array($r)) {
            $said = play_outcome('win', 'It remembered you', e($r['name']) . ' came across the whole field for one apple.', ['will' => $r['will']]);
        }
    } elseif ($do === 'silks') {
        $r = track_silks_set($userid, in_int('a', 99, $_POST), in_int('b', 99, $_POST), in_int('c', 99, $_POST)) ?? [];
        $said = is_array($r) ? play_outcome('info', 'New colours', 'The tailor says they will show up in fog.') : '';
    } elseif ($do === 'collect') {
        $n = track_collect($userid);
        $said = $n > 0 ? play_outcome('win', 'Prize money', 'Counted twice, by two people who do not trust each other.', ['money' => $n]) : play_outcome('info', 'Nothing waiting', 'Win something first.');
    }
    if (is_string($r)) {
        $said = play_outcome('info', 'Nothing doing', $r);
    }
}

$token = request_csrf_code('track');
$form = fn (string $do, string $inner, array $hidden = [], string $class = ''): string => play_form($here, 'track', $inner, ['do' => $do] + $hidden, $class, $token);
$cities = track_cities();
$city = fn (int $c): string => e($cities[$c] ?? 'Elsewhere');
$person = track_person($userid);

echo "<div class='tk'><h3>The Races</h3><nav class='tabs' aria-label='The races'>";
foreach (['card' => 'The card', 'stable' => 'Your stable', 'sales' => 'The sales', 'stud' => 'The stud', 'hall' => 'Champions'] as $k => $name) {
    $on = $k === $t || ($k === 'card' && $t === 'race');
    echo "<a href='track.php?t={$k}'" . ($on ? " class='on' aria-current='page'" : '') . ">{$name}</a>";
}
echo "</nav>{$said}";
if ($person['warned'] > $now && in_array($t, ['card', 'race', 'stable'], true)) {
    echo "<p class='tk-warned'>" . ui_icon('ban', 20) . ' You are warned off every course until ' . date('l H:i', $person['warned']) . '. No bets, no entries. Your horses still eat.</p>';
}
/** What is left for owners in a race whose entries are open. The trainers' horses are only named when they close, so an empty race is not one that nobody wants. */
$room = fn (array $r): string => ($left = MCC_TRACK_OWNED - (int)$r['field']) > 0 ? "Entries open, {$left} " . ($left === 1 ? 'place' : 'places') . ' for players&rsquo; horses' : 'No more places for players&rsquo; horses';
/** One line of a card. */
$line = function (array $r) use ($now): string {
    $off = (int)$r['off'];
    $what = match (true) { $r['state'] === 'paid' => 'Result', $off <= $now => 'Running', $r['state'] === 'open' => "{$r['field']} run", (int)$r['field'] >= MCC_TRACK_OWNED => "{$r['field']} entered", (int)$r['field'] > 0 => "{$r['field']} entered, room for " . (MCC_TRACK_OWNED - (int)$r['field']), default => 'Entries open' };
    return "<li" . ($r['class'] <= 1 ? " class='big'" : '') . "><a href='track.php?t=race&amp;r={$r['id']}'><time>" . date('H:i', $off) . "</time><span><b>{$r['name']}</b><small>" . track_kind_name($r) . ', ' . track_dist_name((int)$r['dist']) . '. ' . money_formatter((int)$r['purse']) . "</small></span><em>{$what}</em></a></li>";
};

if ($t === 'card') {
    $board = track_board($now);
    $next = track_next($board, $now);
    $classic = track_classic_off(track_year($now));
    if ($next !== null) {
        $left = (int)$next['off'] - $now;
        $c = track_course((int)$next['city']);
        echo "<section class='tk-next'><div class='tk-lawn' aria-hidden='true'>" . track_horse_svg(array_keys(MCC_TRACK_COATS)[(int)$next['id'] % 8], (int)$next['id'] * 977, 250, $w['trainers'][(int)$next['id'] % 12][4]) . "</div><div class='tk-say'><p>" . ($left > 0 ? 'Next off, at ' : 'Running now, at ') . $city((int)$next['city']) . "</p><h4>{$next['name']}</h4>
        <p class='tk-cond'>" . ucfirst(track_dist_name((int)$next['dist'])) . ', ' . ((int)$next['ground'] >= 0 ? 'ground ' . strtolower(MCC_TRACK_GOING[(int)$next['ground']]) : 'ground to be named') . ', ' . ($next['state'] === 'card' ? '' : (int)$next['field'] . ' runners, ') . money_formatter((int)$next['purse']) . ($next['state'] === 'card' ? '. ' . $room($next) : '') . "</p>
        <p class='tk-clock'>" . ($left > 0 ? city_clock($left, true) : 'They&#39;re off') . "</p><a class='btn big' href='track.php?t=race&amp;r={$next['id']}'>" . ($left > 0 ? 'Read the paper' : 'Watch it') . '</a></div></section>';
    }
    $slips = track_slips($userid, 8);
    echo "<div class='tk-cols'><div class='tk-meets'>";
    $i = 0;
    foreach ($board as $m) {
        $starts = (int)$m['starts'];
        $going = (int)$m['ground'] >= 0 ? 'Ground: ' . strtolower(MCC_TRACK_GOING[(int)$m['ground']]) : 'Likely ground: ' . lcfirst(track_forecast((int)$m['slot'], (int)$m['city']));
        $head = '<b>' . $city((int)$m['city']) . '</b><span>' . ($starts < $now ? 'on now' : (date('Y-m-d', $starts) === date('Y-m-d', $now) ? 'today ' : 'tomorrow ') . date('H:i', $starts)) . "</span><small>{$going}</small>";
        $list = '<ol>' . implode('', array_map($line, $m['races'])) . '</ol>';
        echo $i++ < 2 ? "<section class='tk-meet'><h4>{$head}</h4><p class='tk-course-line'>" . ucfirst(track_course((int)$m['city'])[0]) . ". {$list}</section>" : "<details class='tk-meet' id='m{$m['slot']}'><summary>{$head}</summary>{$list}</details>";
    }
    echo "</div><aside><section class='tk-classic'><h4>" . MCC_TRACK_CLASSIC . '</h4><p>' . (int)ceil(($classic - $now) / 86400) . ' days to the ' . track_year_name(track_year($now)) . ' running. ' . money_formatter(MCC_TRACK_CLASSES[0][1]) . ", a mile and a half, level weights. A win this racing year gets a horse in.</p><p class='tk-lamps' aria-hidden='true'>" . str_repeat('<i></i>', 24) . '</p></section>';
    echo "<section><h4>Your slips</h4>";
    if (!$slips) {
        echo "<p class='quiet'>None. The pencil is behind his ear, waiting.</p>";
    } else {
        echo "<ul class='tk-slips'>";
        foreach ($slips as $b) {
            $wait = $b['state'] === 'open';
            echo "<li class='s-{$b['state']}'><a href='track.php?t=race&amp;r={$b['race']}'>" . e($b['name']) . ($b['second_name'] !== null ? ', ' . e($b['second_name']) : '') . '</a><span>' . MCC_TRACK_BETS[$b['kind']] . ', ' . money_formatter((int)$b['stake']) . ' at ' . track_odds((int)$b['price']) . '</span><b>' . match ($b['state']) { 'won' => '+' . money_formatter((int)$b['paid']), 'lost' => 'Lost', 'void' => 'Void', default => date('H:i', (int)$b['off']) } . '</b></li>';
        }
        echo '</ul>';
    }
    $today = backroom_today($userid, $level);
    echo "<p class='quiet'>You can lose " . money_formatter($today['left']) . " more today, here and in the Back Room together. <a href='backroom.php?t=book'>Set a lower limit</a>.</p></section></aside></div>";
} elseif ($t === 'race') {
    $r = $db->row('SELECT * FROM `v4_track_races` WHERE `id` = ?', [$id]);
    if ($r === null) {
        page_stop('No such race', 'It was run long ago, or never. The paper only keeps three weeks.', 'flag', 'track.php', 'Today&#39;s card');
    }
    $run = track_field($id);
    $off = (int)$r['off'];
    $open = $r['state'] === 'open' && $off > $now;
    $done = in_array($r['state'], ['run', 'paid'], true);
    $course = track_course((int)$r['city']);
    $there = (int)$ir['location'] === (int)$r['city'];
    $strikes = $done ? [[], []] : track_strikes($now);
    $head = "<section class='tk-head'><div>" . track_course_svg($course[4], (int)$r['dist'], 'The course: ' . $course[0]) . "</div><div><p>" . $city((int)$r['city']) . ', ' . date('D j M, H:i', $off) . "</p><h4>{$r['name']}</h4><p class='tk-cond'>" . track_kind_name($r) . '. ' . ucfirst(track_dist_name((int)$r['dist'])) . '. ' . money_formatter((int)$r['purse']) . " in prizes.</p>
    <p>Ground: <b>" . ((int)$r['ground'] >= 0 ? MCC_TRACK_GOING[(int)$r['ground']] : track_forecast((int)$r['slot'], (int)$r['city'])) . '</b>. ' . $course[3] . '</p>' . ($off > $now ? "<p class='tk-clock'><small>Off in</small> " . city_clock($off - $now, true) . '</p>' : '') . '</div></section>';
    echo $done ? "<h4 class='tk-title'>{$r['name']} <small>" . $city((int)$r['city']) . ', ' . date('D j M, H:i', $off) . '</small></h4>' : $head;
    if ($done) {
        $order = $run;
        uasort($order, fn (array $a, array $b): int => $a['pos'] <=> $b['pos']);
        $data = json_encode(track_replay($r, array_map(fn (array $x): array => ['mine' => (int)$x['owner'] === $userid, 'name' => e($x['name'])] + $x, $run)), JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT);
        $pays = $r['state'] === 'run' ? max(1, $off + MCC_TRACK_PAY + 1 - $now) : 0;
        $talk = track_commentary($r, array_map(fn (array $x): array => ['name' => e($x['name'])] + $x, $run));
        echo "<section class='tk-play' data-race='{$data}'" . ($pays ? " data-pays='{$pays}'" : '') . " aria-label='The race'><div class='tk-screen'><canvas aria-hidden='true'></canvas><ol data-order aria-hidden='true'></ol><div class='tk-line' data-bar aria-hidden='true'></div></div>
        <div class='tk-under'><p data-talk aria-live='polite'>&nbsp;</p><button class='ghost' type='button' data-skip hidden>Skip to the result</button><button type='button' data-go hidden>Watch the race</button></div></section>
        <details class='tk-result' id='tk-result'><summary>The result</summary>";
        if ($r['note'] !== '') {
            echo "<p class='tk-warned'>" . ui_icon('eye', 20) . " {$r['note']}</p>";
        }
        echo '<ol class=\'tk-home\'>';
        uasort($order, fn (array $a, array $b): int => [(int)$a['official'], $a['pos']] <=> [(int)$b['official'], $b['pos']]);
        foreach ($order as $x) {
            $at = (int)$x['official'];
            $prize = $at <= 3 && track_kept($x) ? intdiv((int)$r['purse'] * MCC_TRACK_SPLIT[$at - 1], 100) : 0;
            echo '<li' . ((int)$x['owner'] === $userid ? " class='me'" : '') . "><b class='n'>{$at}</b>" . track_silk($x['silk'], 28) . "<span><a href='track.php?t=horse&amp;h={$x['horse']}'>" . e($x['name']) . '</a><small>' . ((int)$x['owner'] > 0 ? e((string)$x['username']) : $w['trainers'][(int)$x['trainer']][0]) . '. ' . $w['jockeys'][(int)$x['jockey']][0] . '</small></span><span class=\'far\'>'
                . (!track_kept($x) ? 'Disqualified' : ((int)$x['pos'] === 1 ? 'Won' : track_lengths((int)$x['behind'] / 10) . ' back')) . '</span><span class=\'od\'>' . track_odds((int)$x['win']) . '</span><em>' . ($prize ? money_formatter($prize) : '') . '</em></li>';
        }
        echo '</ol>';
        $slips = track_slips($userid, 10, $id);
        if ($slips) {
            echo "<h4>Your slips on it</h4><ul class='tk-slips'>";
            foreach ($slips as $b) {
                $won = track_bet_won($b, $run);
                echo "<li class='s-" . ($b['state'] === 'open' ? ($won ? 'won' : 'lost') : $b['state']) . "'><span class='nm'>" . e($b['name']) . ($b['second_name'] !== null ? ', ' . e($b['second_name']) : '') . '</span><span>' . MCC_TRACK_BETS[$b['kind']] . ', ' . money_formatter((int)$b['stake']) . ' at ' . track_odds((int)$b['price']) . '</span><b>'
                    . ($b['state'] === 'void' ? 'Void' : ($won ? '+' . money_formatter(intdiv((int)$b['stake'] * (int)$b['price'], 100)) . ($b['state'] === 'open' ? ', being counted' : '') : 'Lost')) . '</b></li>';
            }
            echo '</ul>';
        }
        echo "<h4>As it was called</h4><ol class='tk-talk'>";
        foreach ($talk as [, $words]) {
            echo "<li>{$words}</li>";
        }
        echo '</ol></details>' . $head;
    } elseif ($r['state'] === 'card') {
        $closes = $off - ((int)$r['no'] - 1) * MCC_TRACK_GAP - MCC_TRACK_OPEN;
        echo "<section class='tk-early'><h4>The field is not known yet</h4><p>Entries close at " . date('H:i', $closes) . '. The trainers fill what is left, the ground is walked, and the bookmakers open their windows.</p>';
        if ($run) {
            echo '<p>Entered by their owners so far: ' . implode(', ', array_map(fn (array $x): string => "<a href='track.php?t=horse&amp;h={$x['horse']}'>" . e($x['name']) . '</a>, for ' . e((string)$x['username']), $run)) . '.</p>';
        }
        echo "<p><a class='btn ghost' href='track.php?t=stable'>Enter one of yours</a></p></section>";
    } elseif (!$open) {
        echo "<section class='tk-early'><h4>They are going into the gate</h4><p>One of them would rather not. " . city_clock(2, true) . '</p></section>';
    } else {
        $today = backroom_today($userid, $level);
        $slips = track_slips($userid, 10, $id);
        $on = array_sum(array_column($slips, 'stake'));
        $max = max(0, min(backroom_max_stake($level, 'race') - $on, $today['left'], (int)$ir['money']));
        $max -= $max % MCC_BACK_STAKE_STEP;
        $fav = track_favourite($run);
        $leaders = count(array_filter($run, fn (array $x): bool => $x['orders'] === 'f'));
        if ($ask !== null && $open) {
            echo "<section class='tk-ask'><h4>" . e($run[$ask['horse']]['name']) . ' to beat ' . e($run[$ask['second']]['name']) . '</h4>' . ($ask['price'] > 0 ? '<p>He looks at the sky for a moment. &ldquo;' . track_odds($ask['price']) . '. ' . money_formatter($ask['stake']) . ' gets you ' . money_formatter(intdiv($ask['stake'] * $ask['price'], 100)) . '.&rdquo;</p>'
                . $form('sure', '<button>Take it</button>', ['kind' => 'two', 'horse' => $ask['horse'], 'second' => $ask['second'], 'stake' => $ask['stake'], 'seen' => $ask['price']]) : '<p>He will not give you a price on that.</p>') . '</section>';
        }
        $ladder = [];
        $hidden = '';
        $rows = '';
        foreach ($run as $hh => $x) {
            $win = track_price_now((int)$x['win'], (int)$x['backed']);
            $place = track_price_now((int)$x['place'], (int)$x['backed']);
            $ladder += [$win => track_odds($win), $place => track_odds($place)];
            $hidden .= "<input type='hidden' name='w{$hh}' value='{$win}' /><input type='hidden' name='p{$hh}' value='{$place}' />";
            $tr = $w['trainers'][(int)$x['trainer']];
            $jo = $w['jockeys'][(int)$x['jockey']];
            $age = track_age((int)$x['foaled'], $now);
            $h2 = ['age' => $age] + $x;
            $rows .= "<li class='tk-run" . ((int)$x['owner'] === $userid ? ' me' : '') . "'><label><input type='radio' name='horse' value='{$hh}' data-name='" . e($x['name']) . "' data-win='{$win}' data-place='{$place}' /><b class='n'>{$x['no']}</b>" . track_silk($x['silk'], 30)
                . "<span class='nm'><b>" . e($x['name']) . "</b><small>{$age}yo " . track_sex($h2) . ", {$x['weight']} lb. " . $jo[0] . track_strike($strikes[1], (int)$x['jockey']) . "</small></span><span class='fg' title='Its last races, the latest on the right'>" . track_figures($x['form']) . "</span><span class='od'><b class='w'>" . track_odds($win) . "</b><b class='p'>" . track_odds($place) . '</b></span></label>
                <details id=\'d' . $hh . '\'><summary>Form</summary><div class=\'tk-more\'><p>' . track_likes($x) . ' ' . MCC_TRACK_STYLES[$x['orders']] . '. Mark ' . $x['mark'] . '.</p><p>Trained by ' . $tr[0] . track_strike($strikes[0], (int)$x['trainer']) . ', best with ' . MCC_TRACK_GOOD[$tr[3]] . ((int)$x['owner'] > 0 ? ', for ' . e((string)$x['username']) : '') . '. ' . $jo[0] . ' is best with ' . MCC_TRACK_GOOD[$jo[2]] . '.</p>'
                . ($there ? '<p class=\'tk-ring\'>' . ui_icon('eye', 16) . ' In the ring: ' . track_looks(...array_map('intval', explode(',', $x['look']))) . '</p>' : '') . track_form_html($x['form']) . "<p><a href='track.php?t=horse&amp;h={$hh}'>All about it</a></p></div></details></li>";
        }
        $second = '';
        foreach ($run as $hh => $x) {
            $second .= "<option value='{$hh}'>{$x['no']} " . e($x['name']) . '</option>';
        }
        $kinds = '';
        foreach (MCC_TRACK_BETS as $k => $name) {
            $kinds .= "<label><input type='radio' name='kind' value='{$k}'" . ($k === 'win' ? ' checked' : '') . " /><span>{$name}</span></label>";
        }
        $can = $open && !$locked && $max >= MCC_BACK_STAKE_MIN && $person['warned'] <= $now;
        echo "<p class='tk-pace'>" . ($leaders === 0 ? 'Nobody here wants to lead. Whoever sits close gets first run.' : ($leaders === 1 ? 'Only one of them likes to lead, and may get it easy.' : ($leaders >= 3 ? "{$leaders} of them want to lead. That usually suits one that comes late." : 'Two of them like to lead.')))
            . ($there ? ' You are at the course: you can see them in the ring.' : ' Be in ' . $city((int)$r['city']) . ' to see them in the ring.') . '</p>'
            . $form('bet', $hidden . "<ol class='tk-field'>{$rows}</ol><div class='tk-desk' data-ladder='" . e((string)json_encode($ladder)) . "'><h4>The window</h4>" . ($can ? "<fieldset class='tk-kinds'><legend>What will it do?</legend>{$kinds}</fieldset><p class='tk-second' data-second><label for='second'>And behind it</label><select id='second' name='second'>{$second}</select></p>
            <p class='tk-stake'><label for='stake'>Stake</label><input id='stake' type='number' name='stake' min='" . MCC_BACK_STAKE_MIN . "' max='{$max}' step='" . MCC_BACK_STAKE_STEP . "' value='" . min($max, max(MCC_BACK_STAKE_MIN, intdiv($max, 40) * 10)) . "' inputmode='numeric' required /><button class='big' data-press>Write the slip</button></p><p data-back aria-live='polite'>Pick a horse, a bet and a stake.</p>"
                : "<p class='quiet'>" . ($locked ? 'Not until you are out.' : ($person['warned'] > $now ? 'Nobody will take your money.' : ($today['left'] < MCC_BACK_STAKE_MIN ? 'You have reached your loss limit for today. The windows open to you again at midnight.' : ($on > 0 ? 'You have as much on this race as they will let you, or as you have on you.' : 'You need at least ' . money_formatter(MCC_BACK_STAKE_MIN) . ' on you.')))) . '</p>')
            . "<p class='quiet'>Up to " . money_formatter(backroom_max_stake($level, 'race')) . ' on a race. A place is the first ' . track_places(count($run)) . '. The price you are given is the price you are paid, and on average the house keeps from 4% to 25% of it, less the better you read.</p></div>', [], 'tk-slip');
        if ($slips) {
            echo "<h4>Your slips on it</h4><ul class='tk-slips'>";
            foreach ($slips as $b) {
                echo "<li class='s-open'><span class='nm'>" . e($b['name']) . ($b['second_name'] !== null ? ', ' . e($b['second_name']) : '') . '</span><span>' . MCC_TRACK_BETS[$b['kind']] . ', ' . money_formatter((int)$b['stake']) . ' at ' . track_odds((int)$b['price']) . '</span><b>' . money_formatter(intdiv((int)$b['stake'] * (int)$b['price'], 100)) . ' if it does</b></li>';
            }
            echo '</ul>';
        }
        if ($open) {
            $record = track_tip_record($userid);
            $plots = array_column($db->all('SELECT `p`.`kind`, `p`.`state`, `h`.`name` FROM `v4_track_plots` AS `p` INNER JOIN `v4_track_horses` AS `h` ON `h`.`id` = `p`.`horse` WHERE `p`.`race` = ? AND `p`.`userid` = ?', [$id, $userid]), null, 'kind');
            echo "<section class='tk-behind'><h4>Behind the stands</h4><p>" . track_file_word($person['file']) . "</p><ul class='tk-lads'>";
            foreach ($w['lads'] as $i => [$name, $who]) {
                [$n, $first, $near] = $record[$i];
                echo "<li><b>{$name}</b><span>{$who} <small>" . ($n === 0 ? 'Has told you nothing yet this racing year.' : "Told you {$n} " . ($n === 1 ? 'horse' : 'horses') . " this racing year. {$first} won, {$near} made the first three.") . '</small></span>'
                    . (isset($plots["tip{$i}"]) ? '<em>Said: ' . e($plots["tip{$i}"]['name']) . '</em>' : ($i === 1 || $there ? $form('tip', "<button class='ghost'>Ask, " . money_formatter(track_tip_price($level)) . '</button>', ['lad' => $i]) : '<em>Only at the course</em>')) . '</li>';
            }
            echo '</ul>';
            $mine = array_filter($run, fn (array $x): bool => (int)$x['owner'] === $userid);
            echo "<div class='tk-jobs'><div><h5>The favourite&#39;s supper</h5>";
            if (isset($plots['nobble'])) {
                echo '<p>' . ($plots['nobble']['state'] === 'on' ? e($plots['nobble']['name']) . ' has eaten. Try to look surprised.' : 'You have been seen here. Best not to stand about.') . '</p>';
            } elseif ((int)$fav['owner'] > 0) {
                echo '<p>The favourite belongs to a player, and somebody sleeps in its box.</p>';
            } else {
                echo '<p>Something in the feed, and ' . e($fav['name']) . ' runs like a sofa. You might be caught at it, or after it.</p>' . ($there ? $form('nobble', "<button class='danger'>Do it: " . money_formatter(track_nobble_price($level)) . ' and ' . max(2, (int)ceil((int)$ir['maxbrave'] * MCC_TRACK_NOBBLE['brave'])) . ' brave</button>') : "<p class='quiet'>You have to be at the course.</p>");
            }
            echo '</div>';
            if ($mine) {
                echo '<div><h5>A horse of another colour</h5>' . (isset($plots['ringer']) ? '<p>The paint is on. Hope it does not rain.</p>' : '<p>A faster horse goes out under the name of ' . e(reset($mine)['name']) . '. About one in three is found out: no prize, a fine, slips void, and days off the course for both of you.</p>' . $form('ringer', "<button class='danger'>Paint one: " . money_formatter(track_ringer_price($level, (int)$r['purse'])) . '</button>')) . '</div>';
            }
            echo '</div></section>';
        }
    }
} elseif ($t === 'horse') {
    $x = $db->row('SELECT * FROM `v4_track_horses` WHERE `id` = ?', [$hid]);
    if ($x === null) {
        page_stop('No such horse', 'It has gone, or it never was.', 'flag', 'track.php', 'Today&#39;s card');
    }
    $x = track_horse($x, $now);
    $mine = $x['owner'] === $userid;
    $holders = $db->all('SELECT `s`.*, `u`.`username`, `p`.`silks` FROM `v4_track_shares` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` LEFT JOIN `v4_track_people` AS `p` ON `p`.`userid` = `s`.`userid` WHERE `s`.`horse` = ? AND (`s`.`n` > 0 OR `s`.`offered` > 0) ORDER BY `s`.`n` DESC, `s`.`userid`', [$hid]);
    $by = array_column($holders, null, 'userid');
    $me = $by[$userid] ?? ['n' => 0, 'offered' => 0];
    $held = array_sum(array_column($holders, 'n'));
    $kin = array_column($db->all('SELECT `id`, `name`, `line`, `state`, `sire` FROM `v4_track_horses` WHERE `id` IN (?, ?)', [$x['sire'], $x['dam']]), null, 'id');
    $kids = in_array($x['state'], ['stud', 'mare'], true) ? $db->all('SELECT `id`, `name`, `wins`, `runs` FROM `v4_track_horses` WHERE `sire` = ? OR `dam` = ? ORDER BY `won` DESC LIMIT 6', [$hid, $hid]) : [];
    $cups = $db->all('SELECT * FROM `v4_track_cups` WHERE `horse` = ? ORDER BY `id` DESC LIMIT 12', [$hid]);
    $silk = $x['owner'] > 0 ? track_silks($x['owner'], (string)($by[$x['owner']]['silks'] ?? '')) : $w['trainers'][$x['trainer']][4];
    $value = track_value($x);
    $where = match ($x['state']) { 'in' => 'In training with ' . $w['trainers'][$x['trainer']][0] . ' at ' . $w['trainers'][$x['trainer']][1], 'foal' => 'In the paddock, growing', 'stud' => 'At stud', 'mare' => $x['due'] > 0 ? 'In foal. ' . max(1, (int)ceil(($x['due'] - $now) / 86400)) . ' days to go' : 'In the paddock', 'island' => 'Retired to an island', default => 'Gone to grass' };
    echo "<section class='tk-portrait'><div class='tk-lawn'>" . track_horse_svg($x['coat'], $x['looks'], 340, $x['state'] === 'in' ? $silk : null, $x['age'] < 2, track_describe($x)) . '</div><div><h4>' . e($x['name']) . '</h4><p>' . track_describe($x) . ". {$where}.</p>
    <dl class='facts'><div><dt>Runs</dt><dd>{$x['runs']}</dd></div><div><dt>Wins</dt><dd>{$x['wins']}</dd></div><div><dt>Second or third</dt><dd>{$x['places']}</dd></div><div><dt>Prizes</dt><dd>" . money_formatter($x['won']) . "</dd></div><div><dt>Mark</dt><dd>{$x['mark']}</dd></div></dl>
    <p>" . track_likes($x) . ' ' . MCC_TRACK_STYLES[$x['style']] . '.</p><p class=\'quiet\'>By ' . (isset($kin[$x['sire']]) ? "<a href='track.php?t=horse&amp;h={$x['sire']}'>" . e($kin[$x['sire']]['name']) . '</a>' : ($x['sire'] === 0 ? 'nobody they wrote down' : 'a stallion long gone')) . ' out of ' . (isset($kin[$x['dam']]) ? "<a href='track.php?t=horse&amp;h={$x['dam']}'>" . e($kin[$x['dam']]['name']) . '</a>' : ($x['dam_name'] !== '' ? e($x['dam_name']) : 'a mare without papers')) . ', of the family of ' . $w['lines'][$x['line']][0] . '. ' . $w['lines'][$x['line']][1] . '</p></div></section>';
    if ($x['entered'] > 1) {
        $e = $db->row('SELECT * FROM `v4_track_races` WHERE `id` = ?', [$x['entered']]);
        echo $e === null ? '' : "<p class='tk-entered'>" . ui_icon('flag', 20) . " Down to run in the <a href='track.php?t=race&amp;r={$e['id']}'>{$e['name']}</a>, " . date('D H:i', (int)$e['off']) . ' at ' . $city((int)$e['city']) . '.' . ($mine && $e['state'] === 'card' ? $form('scratch', "<button class='ghost'>Take it out</button>", ['horse' => $hid]) : '') . '</p>';
    }
    if ($mine && $x['state'] === 'in') {
        echo "<section class='tk-yard'><h4>Today&#39;s work</h4>" . track_bars($x) . '<p>' . track_more($x['pot'] - $x['speed']) . ($x['barred'] > $now ? ' It cannot run before ' . date('D H:i', $x['barred']) . '.' : '') . '</p>';
        if ($x['worked'] === date('Y-m-d')) {
            echo "<p class='quiet'>It has done its work for today. Come back tomorrow, or leave it to the trainer. It will not suffer for it.</p>";
        } else {
            echo "<div class='tk-works'>";
            foreach (MCC_TRACK_WORKS as $k => [$name, $f, $ti, $why]) {
                echo $form('work', "<button class='ghost'><b>{$name}</b><small>{$why} " . ($ti < 0 ? 'Tiredness ' . $ti : 'Fitness +' . $f . ', tiredness +' . $ti) . '</small></button>', ['horse' => $hid, 'work' => $k]);
            }
            echo "</div><p class='quiet'>One thing a day, " . money_formatter(track_work_price($x)) . '. Working it hard when it is over 55 tired is asking for a strain.</p>';
        }
        echo '</section>';
        if ($x['entered'] === 0 && $x['age'] < MCC_TRACK_OLD) {
            $can = [];
            foreach (track_board($now) as $m) {
                foreach ($m['races'] as $r) {
                    if ($r['state'] === 'card' && (int)$m['starts'] > $now + MCC_TRACK_OPEN && (int)$r['field'] < MCC_TRACK_OWNED && track_barred($x, $r) === null) {
                        $can[] = $r + ['say' => track_forecast((int)$m['slot'], (int)$m['city'])];
                    }
                }
            }
            echo "<section class='tk-enter'><h4>Put it in a race</h4>";
            if (!$can) {
                echo "<p class='quiet'>Nothing on the next cards takes a horse like this one. New cards go up every four hours.</p>";
            } else {
                $rs = $js = $os = '';
                foreach (array_slice($can, 0, 14) as $i => $r) {
                    $fits = abs(log($r['dist'] / $x['trip'], 2)) < 0.24 || $x['runs'] < MCC_TRACK_KNOWN;
                    $rs .= "<li><label><input type='radio' name='race' value='{$r['id']}'" . ($i === 0 ? ' checked' : '') . ' /><span><b>' . date('D H:i', (int)$r['off']) . ' ' . $city((int)$r['city']) . "</b> {$r['name']}<small>" . track_kind_name($r) . ', ' . track_dist_name((int)$r['dist']) . '. Likely ground ' . lcfirst($r['say']) . '. ' . money_formatter((int)$r['purse']) . '. ' . ((int)$r['field'] > 0 ? "{$r['field']} entered. " : '') . ($fits ? '' : 'Not its trip.') . '</small></span></label></li>';
                }
                foreach ($w['jockeys'] as $i => [$name, $skill, $good]) {
                    $js .= "<option value='{$i}'" . ($i === 7 ? ' selected' : '') . ">{$name}, " . ['learning', 'steady', 'good', 'very good', 'the best'][$skill] . ', for ' . MCC_TRACK_GOOD[$good] . '</option>';
                }
                foreach (MCC_TRACK_STYLES as $k => $name) {
                    $os .= "<option value='{$k}'" . ($k === $x['style'] ? ' selected' : '') . '>' . ['f' => 'Go to the front', 's' => 'Sit handy', 'h' => 'Wait, and come late'][$k] . ($k === $x['style'] ? ' (its own way)' : '') . '</option>';
                }
                echo $form('enter', "<ol class='tk-races'>{$rs}</ol><div class='tk-book'><p><label for='jockey'>Rider</label><select id='jockey' name='jockey'>{$js}</select></p><p><label for='orders'>Orders</label><select id='orders' name='orders'>{$os}</select></p><button>Enter it</button></div><p class='quiet'>The course takes 1% of the purse and $40, and the rider up to 2.4% more, the better they are. Once the entries close it has to run.</p>", ['horse' => $hid]);
            }
            echo '</section>';
        }
    }
    if ($mine && $x['state'] === 'foal') {
        $ready = $x['foaled'] + MCC_TRACK_BREAK * 86400;
        echo "<section class='tk-yard'><h4>Growing up</h4><p>" . ($x['age'] >= 2 ? 'Two years old, and it has started looking over the fence.' : 'It will be two, and old enough for a saddle, on ' . date('l j F', $ready) . '. A racing year goes by in four weeks, and the first two in two.') . '</p>' . ($x['age'] >= 2 ? $form('breakin', '<button>Bring it into training</button>', ['horse' => $hid]) : '') . '</section>';
    }
    if ($mine && $x['state'] === 'mare' && $x['due'] === 0) {
        echo "<p><a class='btn' href='track.php?t=stud&amp;h={$hid}'>Find her a stallion</a></p>";
    }
    if ($mine && $x['state'] === 'island') {
        echo "<section class='tk-yard'><h4>Out to grass</h4><p>It has the whole island and uses one corner.</p>" . (island_there($userid) ? $form('apple', '<button>Take it an apple</button>', ['horse' => $hid]) : "<p class='quiet'><a href='island.php'>Go over</a> and take it an apple. It is good for you.</p>") . '</section>';
    }
    echo "<div class='tk-cols'><div><h4>Its last races</h4>" . track_form_html($x['form']);
    if ($cups) {
        echo "<h4>Won</h4><ul class='tk-cups'>";
        foreach ($cups as $c) {
            echo '<li>' . ui_icon('trophy', 20) . "<span><b>{$c['name']}</b><small>" . $city((int)$c['city']) . ', ' . date('j F Y', (int)$c['at']) . ', ' . $w['jockeys'][(int)$c['jockey']][0] . ' up</small></span></li>';
        }
        echo '</ul>';
    }
    if ($kids) {
        echo '<h4>Its children</h4><p>' . implode(', ', array_map(fn (array $k): string => "<a href='track.php?t=horse&amp;h={$k['id']}'>" . e($k['name']) . "</a> ({$k['wins']} from {$k['runs']})", $kids)) . '.</p>';
    }
    echo "</div><aside><section><h4>Who owns it</h4><div class='tk-tenths' role='img' aria-label='{$held} of 10 shares are held by players'>";
    $n = 0;
    foreach ($holders as $i => $s) {
        for ($k = 0; $k < (int)$s['n']; $k++, $n++) {
            echo "<i class='o" . ($i % 5) . "'></i>";
        }
    }
    echo str_repeat('<i></i>', max(0, 10 - $n)) . '</div><ul class=\'tk-owners\'>';
    foreach ($holders as $i => $s) {
        if ((int)$s['n'] > 0) {
            echo "<li><i class='o" . ($i % 5) . "'></i><a href='viewuser.php?u={$s['userid']}'>" . e($s['username']) . "</a><b>{$s['n']} of 10</b></li>";
        }
    }
    echo ($held < 10 ? '<li><i></i>' . $w['trainers'][$x['trainer']][0] . '<b>' . (10 - $held) . ' of 10</b></li>' : '') . '</ul>';
    $share = track_share_price($x);
    if ($x['state'] === 'in') {
        echo '<p>Worth ' . money_formatter($value) . " whole, by its mark and age. A share is " . money_formatter($share) . '. The house buys one back for ' . money_formatter(track_back_price($x, 1)) . ($x['runs'] === 0 ? ', which is little, because it has never run' : '') . '.</p>';
        $free = $x['owner'] === 0 ? min(MCC_TRACK_SHARES - (int)$me['n'], 8 - $held) : ($mine ? 10 - $held : 0);
        if ($x['entered'] > 0) {
            echo "<p class='quiet'>It is down to run. Shares change hands when it is home.</p>";
        } elseif ($x['lot'] > 0) {
            echo "<p>It is in the ring today, whole, for " . money_formatter(track_lot_price($x)) . '.</p>' . $form('buy', '<button>Buy it</button>', ['horse' => $hid, 'seen' => track_lot_price($x)]);
        } elseif ($free > 0) {
            $opts = $seen = '';
            for ($k = 1; $k <= $free; $k++) {
                $opts .= "<option value='{$k}'>{$k}: " . money_formatter($k * $share) . '</option>';
                $seen .= "<input type='hidden' name='seen{$k}' value='" . $k * $share . "' />";
            }
            echo $form('shares', "{$seen}<label for='n'>" . ($mine ? 'Buy back from the trainer' : 'Buy shares') . "</label><select id='n' name='n'>{$opts}</select><button>Buy</button>", ['horse' => $hid], 'tk-inline')
                . ($mine ? '' : "<p class='quiet'>The trainer runs it and keeps " . MCC_TRACK_KEEP . '% of the prizes for its feed. The rest is divided the moment it is won.</p>');
        }
        if ((int)$me['offered'] > 0 && !$mine) {
            echo "<p><b>You have been offered {$me['offered']}.</b></p>" . $form('shares', '<button>Buy ' . $me['offered'] . ' for ' . money_formatter($me['offered'] * $share) . '</button>', ['horse' => $hid, 'n' => $me['offered'], 'seen' => $me['offered'] * $share]);
        }
        if ((int)$me['n'] > 0 && !$mine && $x['entered'] === 0) {
            echo $form('cashout', "<button class='ghost'>Sell your part for " . money_formatter(track_back_price($x, (int)$me['n'])) . '</button>', ['horse' => $hid, 'seen' => track_back_price($x, (int)$me['n'])]);
        }
    }
    echo '</section>';
    if ($mine) {
        echo "<section><h4>Its papers</h4>" . $form('name', "<label for='name'>Name</label><input id='name' type='text' name='name' maxlength='22' value='" . e($x['name']) . "' required /><button class='ghost'>Rename</button>", ['horse' => $hid], 'tk-inline');
        if ($x['state'] === 'in') {
            echo $form('offer', "<label for='who'>Offer shares to</label><input id='who' type='text' name='who' maxlength='25' placeholder='Their name' required /><select name='n' aria-label='How many'>" . implode('', array_map(fn (int $k): string => "<option value='{$k}'>{$k}</option>", range(1, 7))) . "<option value='0'>none: withdraw</option></select><button class='ghost'>Offer</button>", ['horse' => $hid], 'tk-inline')
                . "<p class='quiet'>They pay the price above, no more and no less, and it comes to you. You keep the reins, and at least " . MCC_TRACK_REINS . '. What you spend on the horse comes back to you first when it wins' . ($x['owed'] > 0 ? ': ' . money_formatter($x['owed']) . ' so far' : '') . '.</p>';
            foreach ($holders as $s) {
                echo (int)$s['offered'] > 0 ? "<p class='quiet'>" . e($s['username']) . " has not answered yet: {$s['offered']} offered.</p>" : '';
            }
        }
        if ($x['entered'] === 0 && $x['due'] === 0 && $x['state'] !== 'island') {
            $sell = track_back_price($x, (int)$me['n']);
            echo "<details id='leave'><summary>Its last race?</summary>" . ($x['state'] === 'in' && $x['sex'] !== 'g' && $x['age'] >= 3 ? $form('retire', "<button class='ghost'>Retire " . ($x['sex'] === 'f' ? 'her to breed' : 'him to stud') . '</button>', ['horse' => $hid, 'to' => 'stud']) : '')
                . $form('retire', "<button class='ghost'>Retire it to your island</button>", ['horse' => $hid, 'to' => 'island']) . $form('sell', "<button class='danger'>Sell it for " . money_formatter($sell) . '</button>', ['horse' => $hid, 'seen' => $sell]) . "<p class='quiet'>Retired horses do not come back to racing.</p></details>";
        }
        echo '</section>';
    }
    echo '</aside></div>';
} elseif ($t === 'stable') {
    $all = array_map(fn (array $x): array => track_horse($x, $now), $db->all("SELECT * FROM `v4_track_horses` WHERE `owner` = ? ORDER BY `state` = 'in' DESC, `won` DESC", [$userid]));
    $parts = $db->all('SELECT `s`.`n`, `s`.`due`, `s`.`had`, `s`.`offered`, `h`.* FROM `v4_track_shares` AS `s` INNER JOIN `v4_track_horses` AS `h` ON `h`.`id` = `s`.`horse` WHERE `s`.`userid` = ? AND (`s`.`n` > 0 OR `s`.`due` > 0 OR `s`.`offered` > 0) ORDER BY `h`.`won` DESC LIMIT 40', [$userid]);
    $due = array_sum(array_map(fn (array $p): int => (int)$p['due'], $parts));
    $silk = track_silks($userid, (string)$person['silks']);
    if ($due > 0) {
        echo "<section class='tk-due'><p><b>" . money_formatter($due) . '</b> is waiting for you.</p>' . $form('collect', "<button class='big'>Collect it</button>") . '</section>';
    }
    $in = array_filter($all, fn (array $x): bool => $x['state'] === 'in');
    $out = array_filter($all, fn (array $x): bool => $x['state'] !== 'in');
    if (!$in) {
        echo "<section class='tk-none'><div class='tk-lawn'>" . track_horse_svg('grey', 0, 230) . "</div><div><h4>" . MCC_TRACK_BOXES . " empty boxes</h4><p>A horse of your own runs in your colours, under a name you give it. The cheapest in the ring cost about what a good week pays a beginner. A share in somebody else&#39;s costs a tenth of that and asks nothing of you.</p><p><a class='btn' href='track.php?t=sales'>See what is for sale</a></p></div></section>";
    }
    echo "<div class='tk-boxes'>";
    $racing = array_values(array_unique(array_filter(array_map(fn (array $x): int => $x['entered'], $in))));
    $races = $racing ? array_column($db->all('SELECT * FROM `v4_track_races` WHERE `id` IN (' . implode(', ', array_fill(0, count($racing), '?')) . ')', $racing), null, 'id') : [];
    foreach ($in as $x) {
        $r = $races[$x['entered']] ?? null;
        echo "<article><a class='tk-lawn' href='track.php?t=horse&amp;h={$x['id']}' tabindex='-1' aria-hidden='true'>" . track_horse_svg($x['coat'], $x['looks'], 230, $silk) . "</a><h4><a href='track.php?t=horse&amp;h={$x['id']}'>" . e($x['name']) . '</a></h4><p>' . track_describe($x) . ". Mark {$x['mark']}. {$x['wins']} from {$x['runs']}.</p>" . track_bars($x)
            . ($r !== null ? "<p class='tk-entered'><a href='track.php?t=race&amp;r={$r['id']}'>{$r['name']}</a>, " . date('D H:i', (int)$r['off']) . '</p>' : ($x['age'] >= MCC_TRACK_OLD ? "<p class='quiet'>Eight. It is time to find it a field.</p>" : "<p class='quiet'>Not entered for anything.</p>"));
        if ($x['worked'] !== date('Y-m-d')) {
            $best = $x['tired'] >= 40 ? 'easy' : 'gallop';
            echo $form('work', "<button class='ghost'>" . MCC_TRACK_WORKS[$best][0] . ', ' . money_formatter(track_work_price($x)) . '</button>', ['horse' => $x['id'], 'work' => $best]);
        }
        echo '</article>';
    }
    echo '</div>';
    if ($out) {
        echo "<h4>In the paddocks</h4><ul class='tk-list'>";
        foreach ($out as $x) {
            echo "<li><a href='track.php?t=horse&amp;h={$x['id']}' tabindex='-1' aria-hidden='true'>" . track_horse_svg($x['coat'], $x['looks'], 84, null, $x['age'] < 2) . "</a><span><a href='track.php?t=horse&amp;h={$x['id']}'>" . e($x['name']) . '</a><small>' . track_describe($x) . '. ' . match (true) { $x['due'] > 0 => 'In foal, ' . max(1, (int)ceil(($x['due'] - $now) / 86400)) . ' days to go.', $x['state'] === 'foal' => $x['age'] >= 2 ? '<b>Ready for a saddle.</b>' : 'Growing.', $x['state'] === 'island' => 'On your island.', $x['state'] === 'stud' => 'Standing at stud.', default => 'Waiting for a stallion.' } . '</small></span></li>';
        }
        echo '</ul>';
    }
    $others = array_filter($parts, fn (array $p): bool => (int)$p['owner'] !== $userid && ((int)$p['n'] > 0 || (int)$p['offered'] > 0));
    echo '<h4>Shares in other horses</h4>';
    if (!$others) {
        echo "<p class='quiet'>None. Any trainer will sell you a tenth of a horse, and take all of the credit.</p>";
    } else {
        echo "<ul class='tk-list'>";
        foreach ($others as $p) {
            $x = track_horse($p, $now);
            echo "<li><a href='track.php?t=horse&amp;h={$x['id']}' tabindex='-1' aria-hidden='true'>" . track_horse_svg($x['coat'], $x['looks'], 84) . "</a><span><a href='track.php?t=horse&amp;h={$x['id']}'>" . e($x['name']) . "</a><small>Mark {$x['mark']}, {$x['wins']} from {$x['runs']}. " . track_figures($x['form']) . '</small></span><span>' . ((int)$p['n'] > 0 ? "{$p['n']} of 10<small>paid you " . money_formatter((int)$p['had'] + (int)$p['due']) . '</small>' : "<b>{$p['offered']} offered to you</b>") . '</span></li>';
        }
        echo '</ul>';
    }
    $cs = array_values(MCC_TRACK_COLOURS);
    $ck = array_keys(MCC_TRACK_COLOURS);
    $pk = array_keys(MCC_TRACK_PATTERNS);
    $sel = function (string $name, array $words, int $on, string $label): string {
        $o = '';
        foreach ($words as $i => $wd) {
            $o .= "<option value='{$i}'" . ($i === $on ? ' selected' : '') . ">{$wd}</option>";
        }
        return "<label for='s{$name}'>{$label}</label><select id='s{$name}' name='{$name}'>{$o}</select>";
    };
    echo "<section class='tk-colours'>" . track_silk($silk, 78) . '<div><h4>Your colours</h4>' . $form('silks', $sel('a', $cs, (int)array_search($silk[0], $ck, true), 'Body') . $sel('b', $cs, (int)array_search($silk[1], $ck, true), 'Second') . $sel('c', array_values(MCC_TRACK_PATTERNS), (int)array_search($silk[2], $pk, true), 'Pattern') . "<button class='ghost'>Have them made</button>", [], 'tk-inline') . '</div></section>';
} elseif ($t === 'sales') {
    $lots = $db->all("SELECT * FROM `v4_track_horses` WHERE `lot` > 0 AND `owner` = 0 AND `state` = 'in' ORDER BY `mark` DESC");
    echo "<p class='lede'>Eight lots a day, new at midnight. The price is what the mark and the age say, and a quarter more for one with its best years to come. What it might become, nobody will tell you.</p><div class='tk-boxes lots'>";
    $n = 0;
    foreach ($lots as $x) {
        $x = track_horse($x, $now);
        $price = track_lot_price($x);
        echo "<article><p class='lot'>Lot " . ++$n . "</p><a class='tk-lawn' href='track.php?t=horse&amp;h={$x['id']}' tabindex='-1' aria-hidden='true'>" . track_horse_svg($x['coat'], $x['looks'], 230) . "</a><h4><a href='track.php?t=horse&amp;h={$x['id']}'>" . e($x['name']) . '</a></h4><p>' . track_describe($x) . ", from {$w['trainers'][$x['trainer']][1]}. Mark {$x['mark']}, " . MCC_TRACK_CLASSES[track_class_of($x['mark'])][2] . ". {$x['wins']} from {$x['runs']}, form " . track_figures($x['form']) . '.</p><p>' . track_likes($x) . '</p>'
            . $form('buy', "<button" . ((int)$ir['money'] < $price ? " class='ghost'" : '') . '>Buy for ' . money_formatter($price) . '</button>', ['horse' => $x['id'], 'seen' => $price]) . '</article>';
    }
    echo '</div>' . ($n === 0 ? "<p class='quiet'>All sold. The next eight are led in at midnight.</p>" : '');
    $top = $db->all("SELECT `h`.*, (SELECT COALESCE(SUM(`n`), 0) FROM `v4_track_shares` AS `s` WHERE `s`.`horse` = `h`.`id`) AS `held` FROM `v4_track_horses` AS `h` WHERE `h`.`owner` = 0 AND `h`.`state` = 'in' AND `h`.`lot` = 0 AND `h`.`entered` = 0 AND `h`.`foaled` > ? ORDER BY `h`.`yr` = ? DESC, `h`.`yr_won` / EXP(`h`.`mark` * 0.092) DESC LIMIT 12", [$now - (MCC_TRACK_BREAK + 5 * MCC_TRACK_YEAR) * 86400, track_year($now)]);
    echo "<h4>Shares, in trainers&#39; horses that are earning their hay</h4><p class='quiet'>A tenth at a time, up to " . MCC_TRACK_SHARES . " of one horse and " . MCC_TRACK_SHARES_ALL . " in all. The trainer does the work.</p><ul class='tk-list'>";
    foreach ($top as $x) {
        $x = track_horse($x, $now);
        echo "<li><a href='track.php?t=horse&amp;h={$x['id']}' tabindex='-1' aria-hidden='true'>" . track_horse_svg($x['coat'], $x['looks'], 84) . "</a><span><a href='track.php?t=horse&amp;h={$x['id']}'>" . e($x['name']) . '</a><small>' . track_describe($x) . ". Mark {$x['mark']}. " . ($x['yr_won'] > 0 ? money_formatter($x['yr_won']) . ' this racing year. ' : '') . track_figures($x['form']) . '</small></span><span>' . money_formatter(track_share_price($x)) . '<small>a share</small></span></li>';
    }
    echo '</ul>';
} elseif ($t === 'stud') {
    $studs = array_map(fn (array $x): array => track_horse($x, $now), $db->all("SELECT * FROM `v4_track_horses` WHERE `state` = 'stud' AND `owner` IN (0, ?) ORDER BY `owner` DESC, `mark` DESC LIMIT 24", [$userid]));
    $mares = array_map(fn (array $x): array => track_horse($x, $now), $db->all("SELECT * FROM `v4_track_horses` WHERE `state` = 'mare' AND `owner` = ? ORDER BY `won` DESC", [$userid]));
    $free = array_values(array_filter($mares, fn (array $m): bool => $m['due'] === 0));
    $busy = array_values(array_filter($mares, fn (array $m): bool => $m['due'] > 0));
    echo "<p class='lede'>A foal takes after its parents about two parts in three. The rest is weather. Seven days to be born, two weeks to be two years old, and then you find out.</p>";
    if ($busy) {
        echo "<p class='tk-entered'>" . ui_icon('clock', 20) . ' ' . e($busy[0]['name']) . ' foals in ' . max(1, (int)ceil(($busy[0]['due'] - $now) / 86400)) . ' days.</p>';
    } elseif (!$mares) {
        echo "<p>You need a mare: one of your own, three or older, with no partners, retired to breed from her page. A good one is worth more here than she ever was on the course.</p>";
    }
    $opts = '';
    foreach ($free as $m) {
        $opts .= "<option value='{$m['id']}'" . ($m['id'] === $hid ? ' selected' : '') . '>' . e($m['name']) . ', mark ' . $m['mark'] . '</option>';
    }
    echo "<ul class='tk-studs'>";
    foreach ($studs as $s) {
        $fee = track_stud_fee($s, $userid);
        $l = $w['lines'][$s['line']];
        echo '<li>' . track_horse_svg($s['coat'], $s['looks'], 132) . "<div><h4><a href='track.php?t=horse&amp;h={$s['id']}'>" . e($s['name']) . '</a></h4><p>' . ($l[0] !== $s['name'] ? 'Of the family of ' . $l[0] . '. ' : 'The head of the family. ') . $l[1] . "</p><p class='quiet'>{$s['wins']} wins from {$s['runs']}, best mark {$s['mark']}. " . ucfirst(track_dist_name((int)round($s['trip']))) . '. ' . MCC_TRACK_COATS[$s['coat']] . '.</p></div><div><b>' . ($fee === 0 ? 'Yours' : money_formatter($fee)) . '</b>'
            . ($opts !== '' && !$busy ? $form('breed', "<label class='vh' for='m{$s['id']}'>Mare</label><select id='m{$s['id']}' name='horse'>{$opts}</select><button class='ghost'>Send her</button>", ['stud' => $s['id'], 'seen' => $fee]) : '') . '</div></li>';
    }
    echo '</ul>';
} else {
    $classics = $db->all('SELECT `c`.*, `h`.`name` AS `horse_name`, `h`.`coat`, `h`.`looks`, `u`.`username` FROM `v4_track_cups` AS `c` LEFT JOIN `v4_track_horses` AS `h` ON `h`.`id` = `c`.`horse` LEFT JOIN `users` AS `u` ON `u`.`userid` = `c`.`owner` AND `c`.`owner` > 0 WHERE `c`.`class` = 0 ORDER BY `c`.`id` DESC LIMIT 12');
    $cups = $db->all('SELECT `c`.*, `h`.`name` AS `horse_name`, `u`.`username` FROM `v4_track_cups` AS `c` LEFT JOIN `v4_track_horses` AS `h` ON `h`.`id` = `c`.`horse` LEFT JOIN `users` AS `u` ON `u`.`userid` = `c`.`owner` AND `c`.`owner` > 0 WHERE `c`.`class` = 1 ORDER BY `c`.`id` DESC LIMIT 10');
    $year = track_year($now);
    $best = $db->all("SELECT `h`.*, `u`.`username` FROM `v4_track_horses` AS `h` LEFT JOIN `users` AS `u` ON `u`.`userid` = `h`.`owner` AND `h`.`owner` > 0 WHERE `h`.`yr` = ? AND `h`.`yr_won` > 0 ORDER BY `h`.`yr_won` DESC LIMIT 10", [$year]);
    $owners = $db->all("SELECT `h`.`owner`, `u`.`username`, SUM(`h`.`yr_won`) AS `won`, SUM(`h`.`yr_wins`) AS `wins` FROM `v4_track_horses` AS `h` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`owner` WHERE `h`.`owner` > 0 AND `h`.`yr` = ? GROUP BY `h`.`owner`, `u`.`username` HAVING `won` > 0 ORDER BY `won` DESC LIMIT 10", [$year]);
    $who = fn (array $c): string => (int)$c['owner'] > 0 && $c['username'] !== null ? "<a href='viewuser.php?u={$c['owner']}'>" . e($c['username']) . '</a>' : 'a trainer';
    echo "<section class='tk-roll'><p class='tk-lamps' aria-hidden='true'>" . str_repeat('<i></i>', 24) . '</p><h4>' . MCC_TRACK_CLASSIC . '</h4>';
    if (!$classics) {
        echo '<p>Nobody has won it yet. The board has been painted and left empty. The ' . track_year_name($year) . ' running is on ' . date('l j F, H:i', track_classic_off($year)) . '.</p>';
    } else {
        $c = $classics[0];
        echo "<div class='tk-champ'>" . ($c['coat'] !== null ? track_horse_svg($c['coat'], (int)$c['looks'], 280, ['#E3B53A', '#101013']) : '') . '<p><b>' . e((string)$c['horse_name']) . '</b>won the ' . track_year_name((int)$c['yr']) . ' running, for ' . $who($c) . ', with ' . $w['jockeys'][(int)$c['jockey']][0] . ' up.</p></div><ol class=\'tk-names\'>';
        foreach (array_slice($classics, 1) as $c) {
            echo '<li>' . track_year_name((int)$c['yr']) . ' <b>' . e((string)$c['horse_name']) . '</b> <small>for ' . $who($c) . '</small></li>';
        }
        echo '</ol>';
    }
    echo "</section><div class='tk-cols'><div><h4>Horses, this racing year</h4>";
    if (!$best) {
        echo "<p class='quiet'>A new year. Nothing has been won yet.</p>";
    } else {
        echo "<ol class='tk-board'>";
        foreach ($best as $x) {
            echo "<li><a href='track.php?t=horse&amp;h={$x['id']}'>" . e($x['name']) . '</a><small>' . ((int)$x['owner'] > 0 ? e((string)$x['username']) : $w['trainers'][(int)$x['trainer']][0]) . ", {$x['yr_wins']} won</small><b>" . money_formatter((int)$x['yr_won']) . '</b></li>';
        }
        echo '</ol>';
    }
    echo '</div><div><h4>Owners</h4>';
    if (!$owners) {
        echo "<p class='quiet'>No player&#39;s horse has won a dollar this year. The first one goes here.</p>";
    } else {
        echo "<ol class='tk-board'>";
        foreach ($owners as $x) {
            echo "<li><a href='viewuser.php?u={$x['owner']}'>" . e($x['username']) . "</a><small>{$x['wins']} won</small><b>" . money_formatter((int)$x['won']) . '</b></li>';
        }
        echo '</ol>';
    }
    echo '<h4>Big races lately</h4>';
    if (!$cups) {
        echo "<p class='quiet'>None run yet.</p>";
    } else {
        echo "<ul class='tk-cups'>";
        foreach ($cups as $c) {
            echo '<li>' . ui_icon('trophy', 20) . "<span><b>{$c['name']}</b><small>" . e((string)$c['horse_name']) . ' for ' . $who($c) . ', ' . $city((int)$c['city']) . ', ' . date('j M', (int)$c['at']) . '</small></span></li>';
        }
        echo '</ul>';
    }
    echo '</div></div>';
}
echo '</div>';
$h->endpage();
