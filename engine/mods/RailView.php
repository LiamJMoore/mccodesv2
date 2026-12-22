<?php
declare(strict_types=1);

/**
 * LMCodes: how the Night Mail is shown. rail_live_html() is the part that follows the train and is asked for again whenever
 * something has happened (train_live.php); the rest are the pieces of train.php. What one side does not know is not in the
 * other side's page: everything about a robbery that is going on comes through rail_see().
 */
function rail_token(): string
{
    $has = $_SESSION['csrf_train'] ?? null;
    return is_array($has) && $has['issued'] > time() - 600 ? $has['token'] : request_csrf_code('train');
}

/** A clock that counts down by itself (js/play.js). */
function rail_left(int $seconds): string
{
    $s = max(0, $seconds);
    return "<time data-left='{$s}'>" . ($s >= 3600 ? intdiv($s, 3600) . ':' . sprintf('%02d', intdiv($s % 3600, 60)) : intdiv($s, 60)) . ':' . sprintf('%02d', $s % 60) . '</time>';
}

/** Which side of a train a player is on: ['g' or 'r' or '', band or null]. */
function rail_side(array $t, int $userid): array
{
    if (isset($t['guards'][$userid])) {
        return ['g', null];
    }
    foreach ($t['bands'] as $b) {
        if (isset($b['crew'][$userid])) {
            return ['r', $b];
        }
    }
    return ['', null];
}

/**
 * The train to look at when nobody has asked for one: the player's own while it is being robbed or has just been, then any
 * other that is, then any that has just been, then the one on the line.
 */
function rail_pick(array $all, int $userid): int
{
    $time = time();
    $slot = rail_slot();
    $best = [0, $slot];
    foreach ($all as $n => $t) {
        $mine = rail_side($t, $userid)[0] !== '';
        $rank = $n === $slot - 1 && !$t['done'] && $t['row'] !== null && $time < $all[$slot]['dep'] ? 1 : 0;       // late, and still out there
        foreach ($t['bands'] as $b) {
            $just = in_array($b['state'], ['away', 'done'], true) && $b['since'] > $time - ($mine ? 900 : 300);
            $rank = max($rank, $b['state'] === 'run' ? ($mine ? 5 : 3) : ($just ? ($mine ? 4 : 2) : 0));
        }
        $best = $rank > $best[0] ? [$rank, $n] : $best;
    }
    return $best[1];
}

/** Where a train is and what it is doing: ['mode' => platform, run, stop, in or wait, 'place', 'part', 'band' => being robbed, 'head', 'text' => HTML]. */
function rail_where(array $t, int $now): array
{
    $cities = rail_cities();
    $from = e($cities[$t['from']] ?? 'somewhere');
    $to = e($cities[$t['to']] ?? 'nowhere');
    $band = null;
    $before = 0;                                            // of the time it has lost, what it had lost already when this one began
    foreach ($t['bands'] as $b) {
        $band = $b['state'] === 'run' ? $b : $band;
    }
    $out = ['mode' => 'run', 'place' => '', 'part' => 0.0, 'band' => $band, 'text' => ''];
    if ($band !== null) {
        $spot = $t['spots'][$band['place']];
        return ['mode' => 'stop', 'place' => $band['place'], 'part' => $spot['part'], 'head' => 'Stopped at ' . e($spot['name']), 'text' => $band['run']['alarm'] ? 'The whistle has not let up. The law is on its way.' : 'Nobody aboard seems to know why. Not yet.'] + $out;
    }
    if ($now < $t['loads']) {
        return ['mode' => 'wait', 'head' => 'Not yet in', 'text' => "It comes to the platform in {$from} at " . date('H:i', $t['loads']) . '.'] + $out;
    }
    if ($now < $t['dep']) {
        return ['mode' => 'platform', 'head' => "At the platform in {$from}", 'text' => 'Doors open. It leaves in ' . rail_left($t['dep'] - $now) . '.'] + $out;
    }
    if ($t['done'] || $now >= $t['arr'] + $t['late']) {
        return ['mode' => 'in', 'part' => 1.0, 'head' => "In at {$to}", 'text' => $t['left'] >= 100 ? 'With everything it left with.' : ($t['left'] > 0 ? "With {$t['left']}% of what it left with." : 'With the lamps lit, and nothing in it.')] + $out;
    }
    $part = rail_part($t, $now, $t['late']);
    $water = $t['spots']['water'];
    if ($now >= $water['at'] + $t['late'] && $now < $water['at'] + $t['late'] + MCC_RAIL_WATER) {
        return ['mode' => 'stop', 'place' => 'water', 'part' => $water['part'], 'head' => 'Taking on water at ' . e($water['name']), 'text' => 'Away again in ' . rail_left($water['at'] + $t['late'] + MCC_RAIL_WATER - $now) . '.'] + $out;
    }
    $next = null;
    foreach ($t['spots'] as $s) {
        $next ??= $s['at'] + $t['late'] > $now ? $s : null;
    }
    $gone = array_filter($t['bands'], fn (array $b): bool => in_array($b['state'], ['away', 'done'], true));
    return ['mode' => 'run', 'part' => $part, 'head' => "Between {$from} and {$to}", 'text' => ($next !== null ? ucfirst(e($next['name'])) . ' in ' . rail_left($next['at'] + $t['late'] - $now) : "In at {$to} in " . rail_left($t['arr'] + $t['late'] - $now)) . '.'
        . ($gone && $t['left'] < 100 ? ' ' . ($t['left'] > 0 ? "It carries {$t['left']}% of what it left with" : 'There is nothing left aboard') . ', and is ' . max(1, intdiv($t['late'], 60)) . ' min late.' : '')] + $out;
}

/** Everything that follows the train. $t: from rail_trains(). */
function rail_live_html(array $t, int $userid, string $token, int $rev): string
{
    $now = time();
    $w = rail_where($t, $now);
    $b = $w['band'];
    [$side, $mine] = rail_side($t, $userid);
    if ($b !== null && $side === 'r' && ($mine['id'] !== $b['id'] || !$mine['crew'][$userid]['there'])) {
        $side = '';                                         // another band's business
    }
    $last = null;
    foreach ($t['bands'] as $x) {
        $last = in_array($x['state'], ['away', 'done'], true) && $x['since'] > $now - 900 ? $x : $last;
    }
    $sky = in_array($w['mode'], ['in', 'platform'], true) ? weather_at($w['mode'] === 'in' ? $t['to'] : $t['from']) : weather_at($w['part'] > 0.5 ? $t['to'] : $t['from']);
    $scene = ['mode' => ['wait' => 'platform', 'in' => 'platform'][$w['mode']] ?? $w['mode'], 'place' => $w['place'], 'phase' => art_phase($now), 'weather' => (string)($sky['as'] ?? ''), 'city' => $w['mode'] === 'in' ? $t['to'] : $t['from'], 'strong' => $t['plan']['strong'] ?? 0, 'say' => strip_tags($w['head'])];
    $see = null;
    if ($b !== null) {
        $see = rail_see($b['run'], $side === '' ? 'p' : $side);
        $scene = ['cars' => $see['cars'], 'real' => $see['real'], 'at' => $see['at'], 'hands' => $see['hands'] ?? 3, 'roof' => $see['roof'], 'engine' => $see['engine'], 'cut' => $see['cut'], 'alarm' => $see['alarm'], 'open' => true, 'strong' => $see['strong']] + $scene;
        if ($side === 'r') {
            foreach ($see['cars'] as $c => $car) {
                $scene['real'] = ($car['know'] ?? 0) === 1 && $b['run']['left'] > 0 ? $c : $scene['real'];
            }
        }
    }
    if ($b === null && !$t['done'] && $side !== '') {       // one's own train, with the side off: what one knows of it
        $men = $side === 'g' ? $t['plan']['men'] : ($mine['state'] === 'plan' ? $mine['looks']['canteen']['posts'] ?? [] : null);
        if ($men !== null) {
            foreach (array_keys(MCC_RAIL_CARS) as $c) {
                $scene['cars'][$c] = ['men' => $men[$c] ?? null, 'open' => 0];
            }
            $scene = ['open' => true, 'roof' => $men['r'] ?? null, 'engine' => $men['e'] ?? null, 'real' => $side === 'g' ? $t['plan']['real'] : null] + $scene;
        }
    }
    $due = $b !== null ? max(1, $b['due'] - $now) : 0;
    $o = "<section id='rl' data-live-key='rail' data-n='{$t['n']}' data-rev='{$rev}' data-due='{$due}' data-beat='" . ($b !== null ? $b['id'] . '.' . $b['run']['beat'] : '') . "'>"
        . "<div class='rl-top'><div><h3>" . ucfirst(e(rail_name($t))) . "</h3><p class='rl-where'><b>{$w['head']}.</b> {$w['text']}</p></div><p class='rl-load'>" . ui_icon(rail_words()['cargo'][$t['cargo']][3], 20) . '<span>' . e($t['what']) . '<small>Guarded by ' . rail_guards_name($t) . '</small></span></p></div>'
        . "<div class='rl-scene" . ($w['mode'] === 'run' ? ' moving' : '') . "' id='rl-scene' tabindex='0' data-at='" . ($see['at'] ?? 0) . "'>" . rail_scene_art($scene) . '</div>' . rail_strip_html($t, $w);
    if ($b !== null) {
        $o .= rail_fight_html($t, $b, $side, $see, $userid, $token, $now);
    } elseif ($last !== null) {
        $mineToo = isset($last['crew'][$userid]);
        $o .= "<div class='rl-after' id='rl-after'><h4>" . ucfirst(e($t['spots'][$last['place']]['name'])) . ', just now</h4>' . rail_log_html($last['run'], $mineToo ? 'r' : ($side === 'g' ? 'g' : 'p'), 3)
            . ($last['state'] === 'away' && $last['leader'] === $userid ? "<p class='on'><a class='btn big' href='chase.php'>They are behind you</a></p>" : ($last['state'] === 'away' && $mineToo ? '<p>The bags are still on the road, with somebody driving. You will hear.</p>' : ($last['state'] === 'done' ? '<p>' . ($mineToo ? rail_took($last, $userid) . ' ' : '') . "<a href='train.php?band={$last['id']}'>The whole story</a></p>" : ''))) . '</div>';
    }
    return $o . '</section>';
}

/** What a robber came away with, in a few words. */
function rail_took(array $b, int $userid): string
{
    $p = $b['result']['players'][$userid] ?? null;
    return match (true) {
        $p === null => '',
        $p['jail'] > 0 => 'They have you, and will for ' . $p['jail'] . ' minutes.',
        $p['pay'] === 0 => 'You have nothing to show for it but your boots.',
        $p['piece'] !== '' => 'In your bag: ' . e($p['piece']) . ', worth <b>' . money_formatter($p['pay']) . "</b> when it has cooled. <a href='score.php?see=take'>The fence</a>.",
        default => 'Your share is <b>' . money_formatter($p['pay']) . '</b>.',
    };
}

/** The line, from right to left as the picture runs, with the four places on it. */
function rail_strip_html(array $t, array $w): string
{
    $cities = rail_cities();
    $o = "<div class='rl-strip' style='--p:" . round($w['part'] * 100, 1) . "'" . ($w['mode'] === 'run' ? " data-run='" . MCC_RAIL_RUN . "'" : '') . "><b class='to'>" . e($cities[$t['to']] ?? '') . '<small>' . date('H:i', $t['arr'] + $t['late']) . "</small></b><ol><li class='me' aria-hidden='true'></li>";
    $robbed = array_filter($t['bands'], fn (array $b): bool => in_array($b['state'], ['run', 'away', 'done'], true));
    foreach ($t['spots'] as $place => $s) {
        $hit = in_array($place, array_column($robbed, 'place'), true);
        $o .= "<li class='" . ($hit ? 'hit' : ($s['part'] <= $w['part'] ? 'past' : '')) . "' style='--p:" . round($s['part'] * 100) . "'><i></i><span>" . e(ucfirst($s['name'])) . '<small>' . ($hit ? ($w['place'] === $place && $w['band'] !== null ? 'stopped here' : 'robbed') : date('H:i', $s['at'] + $t['late'])) . '</small></span></li>';
    }
    return $o . "</ol><b class='from'>" . e($cities[$t['from']] ?? '') . '<small>' . date('H:i', $t['dep']) . '</small></b></div>';
}

/** What happened, newest minute first, as one side saw it. $minutes: how many to show, 0 for all, and then from the beginning. */
function rail_log_html(array $s, string $side, int $minutes = 0): string
{
    $by = [];
    foreach ($s['log'] as $l) {
        $line = $l[$side] ?? null;
        if ($line !== null) {
            $by[$l['b']][] = $line;
        }
    }
    $minutes > 0 ? krsort($by) : ksort($by);
    $o = '';
    foreach ($minutes > 0 ? array_slice($by, 0, $minutes, true) : $by as $beat => $lines) {
        $o .= '<li><b>' . ($beat === 0 ? 'It stops' : "Minute {$beat}") . '</b><span>' . implode('</span><span>', array_map(fn (string $x): string => e($x), $lines)) . '</span></li>';
    }
    return $o === '' ? "<p class='quiet'>Nothing to see from here, yet.</p>" : "<ol class='rl-log'>{$o}</ol>";
}

/** A robbery while it is going on. */
function rail_fight_html(array $t, array $b, string $side, array $see, int $userid, string $token, int $now): string
{
    $s = $b['run'];
    $len = max(1, $b['due'] - $b['since']);
    $facts = [];
    if ($side === 'r') {
        $facts = [['With you', $s['hands'] . ' of you'], ['In the bags', $s['bag'] . '%'], [$s['alarm'] ? 'The law, in' : 'Before anybody comes', max(0, $s['clock']) . ' min']];
    } elseif ($side === 'g') {
        $facts = [['Alarm', $s['alarm'] ? 'Given' : 'Not given'], ['Still aboard', $see['left'] === null ? 'All of it, you think' : $see['left'] . '%'], ['The law, in', $see['clock'] === null ? 'Nobody has sent for it' : $see['clock'] . ' min']];
    }
    $o = "<div class='rl-fight' id='rl-fight'><div class='rl-now'><h4>" . ['r' => 'You are on it', 'g' => 'Your train', '' => 'What can be seen from the road'][$side] . '</h4>' . rail_log_html($s, $side === '' ? 'p' : $side, $side === '' ? 6 : 3) . "</div><div class='rl-do'>";
    if ($facts) {
        $o .= "<dl class='rl-facts'>" . implode('', array_map(fn (array $f): string => "<div><dt>{$f[0]}</dt><dd>{$f[1]}</dd></div>", $facts)) . '</dl>';
    }
    if ($side === '') {
        return $o . "<p class='rl-watch'>" . ($s['alarm'] ? ($see['clock'] === 1 ? 'The law is one minute away.' : "The law is {$see['clock']} minutes away.") : 'No alarm has been given.') . " Whoever is on the train, on either side, knows more than you do.</p><p class='rl-tick'>The next minute begins in " . rail_left($b['due'] - $now) . "</p></div></div>";
    }
    $leads = $userid === ($side === 'r' ? $b['leader'] : $t['player']);
    $moves = $side === 'r' ? rail_choices($s) : rail_orders($s);
    $wait = $leads || $b["{$side}_miss"] > 0 ? 0 : $b['since'] + MCC_RAIL_LEAD - $now;
    $o .= "<p class='rl-tick'><span>" . ($b["{$side}_move"] !== '' ? 'The minute ends in ' : 'Your people decide for themselves in ') . rail_left($b['due'] - $now) . "</span><i class='rl-bar' style='--len:{$len}s;--gone:-" . max(0, $now - $b['since']) . "s'></i></p>";
    if ($b["{$side}_move"] !== '') {
        return $o . "<p class='rl-said'><b>" . e($moves[$b["{$side}_move"]][0] ?? 'It is said') . '.</b> They are doing it. So are the others, whatever that is.</p></div></div>';
    }
    if ($wait > 0) {
        return $o . "<p class='rl-said'>" . e((($side === 'r' ? $b['crew'][$b['leader']] ?? null : $t['guards'][$t['player']] ?? null)['username'] ?? 'Your leader')) . ' has first say, for ' . rail_left($wait) . ". After that it is anybody's.</p><span data-again='" . ($wait + 1) . "'></span></div></div>";
    }
    $first = $side === 'r' ? rail_think_robber($s, $b['plan']) : rail_think_guard($s, $t['plan']);
    $btn = '';
    foreach ($moves as $key => [$label, $note]) {
        $btn .= "<button name='key' value='{$key}' class='rl-go" . ($key === 'leave' ? ' out' : '') . "'><b>" . e($label) . '</b><small>' . e($note) . ($key === $first ? ($note !== '' ? '. ' : '') . 'Your standing orders' : '') . '</small></button>';
    }
    if ($side === 'g' && !$s['alarm']) {
        $o .= '<p>It has stopped, and nobody has told you why. Send somebody to look: if they are in there, or have been, the alarm goes up.</p>';
    }
    return $o . play_form("train.php?n={$t['n']}", 'train', "<div class='rl-moves'>{$btn}</div>", ['do' => 'move', 'n' => $t['n'], 'band' => $b['id'], 'beat' => $s['beat']], '', $token) . '</div></div>';
}

// ---------------------------------------------------------------- before it leaves

function rail_radio(string $name, string $value, string $label, string $note, bool $on, bool $off = false, string $type = 'radio'): string
{
    return "<label class='rl-pick" . ($off ? ' off' : '') . "'><input type='{$type}' name='{$name}' value='{$value}'" . ($on ? ' checked' : '') . ($off ? ' disabled' : '') . "><span><b>{$label}</b>" . ($note !== '' ? "<small>{$note}</small>" : '') . '</span></label>';
}

/** The captain's desk: who sits where, and what is behind which door. */
function rail_guard_desk(array $t, int $userid, string $token, array $me): string
{
    $plan = $t['plan'];
    $leads = $t['player'] === $userid;
    $now = time();
    $shut = $now >= $t['dep'] - MCC_RAIL_SHUT;
    $wares = $me['safe'] >= MCC_RAIL_KNOWN ? 3 : 2;
    $c = $t['guards'][$userid];
    $crew = implode(', ', array_map(fn (array $g): string => e($g['username']), $t['guards']));
    $o = "<section class='rl-desk'><h4>Your orders</h4><p class='lead'>You are paid " . money_formatter(rail_fee($c['level'])) . ' when it comes in whole, and get back your bond of ' . money_formatter($c['bond']) . '. Both shrink with whatever is taken. Beat somebody off, and there is a little more.</p>';
    if (count($t['guards']) > 1) {
        $o .= "<p class='rl-crew'>On the train: {$crew}. " . ($leads ? '' : 'The captain gives the orders; if the captain is slow, you can.') . '</p>';
    }
    if (!$leads || $shut) {
        $rows = '';
        foreach ($plan['men'] as $p => $n) {
            $rows .= '<li><b>' . rail_post($p) . '</b> ' . rail_count($n) . '</li>';
        }
        return $o . "<ul class='rl-posts'>{$rows}</ul><p>It is in " . MCC_RAIL_CARS[$plan['real']] . '. The armour is on ' . MCC_RAIL_CARS[$plan['strong']] . ', and people have been told it is in ' . MCC_RAIL_CARS[$plan['story']] . '.</p>' . ($leads || $shut ? '' : rail_leave_form($t, 'g', $token)) . '</section>';
    }
    $rows = '';
    foreach ($plan['men'] as $p => $n) {
        $p = (string)$p;
        $rows .= "<div class='rl-post' role='group' aria-label='" . e(rail_post($p)) . "'><b>" . rail_post($p) . "</b><span class='rl-num'><button type='button' data-step='-1' hidden aria-label='One fewer'>&minus;</button><input type='number' name='men[{$p}]' value='{$n}' min='0' max='3' inputmode='numeric' aria-label='Men: " . e(rail_post($p)) . "'><button type='button' data-step='1' hidden aria-label='One more'>+</button></span>";
        if (is_numeric($p)) {
            foreach (['real' => 'The cargo', 'strong' => 'The armour', 'story' => 'The story'] as $k => $label) {
                $rows .= "<label class='rl-tag t-{$k}'><input type='radio' name='{$k}' value='{$p}'" . ($plan[$k] === (int)$p ? ' checked' : '') . "><span>{$label}</span></label>";
            }
        } else {
            $rows .= "<small>" . ($p === 'e' ? 'Knows a red lamp from a real one. Can get up steam.' : 'Sees who climbs on, except in fog or a tunnel.') . '</small>';
        }
        $rows .= '</div>';
    }
    $kit = $alarm = '';
    foreach (MCC_RAIL_WARES as $k => [$name, $what]) {
        $kit .= rail_radio('kit[]', $k, e($name), e($what), in_array($k, $plan['kit'], true), false, 'checkbox');
    }
    foreach (MCC_RAIL_ALARMS as $k => $name) {
        $alarm .= rail_radio('alarm', $k, e($name), '', $plan['alarm'] === $k);
    }
    $look = '';
    foreach (MCC_RAIL_CARS as $k => $name) {
        $look .= "<option value='{$k}'" . ($plan['look'] === $k ? ' selected' : '') . '>' . ucfirst($name) . '</option>';
    }
    $word = $t['word'];
    $o .= play_form("train.php?n={$t['n']}", 'train', "<div class='rl-table' data-men='6' data-extra='" . (count($t['guards']) - 1) . "'>{$rows}</div><p class='rl-sum' aria-live='polite'>You have " . rail_men($plan['kit'], count($t['guards'])) . " men to place, three to a post at the most.</p>"
        . "<p class='rl-key'><b>The cargo</b> is where it really is. <b>The armour</b> is a door that takes three minutes instead of one, and anybody can see it from the platform. <b>The story</b> is what the loaders have been told, and what they will tell.</p>"
        . "<div class='rl-two'><fieldset data-max='{$wares}'><legend>Bring " . ($wares === 3 ? 'three' : 'two') . " of these</legend>{$kit}</fieldset><div><fieldset><legend>When the alarm goes, if you say nothing</legend>{$alarm}</fieldset><label class='rl-field'><span>Until then somebody walks through, every other minute, beginning with</span><select name='look'>{$look}</select></label></div></div><button class='big'>Give the orders</button>",
        ['do' => 'plan', 'n' => $t['n']], 'rl-form', $token)
        . "<div class='rl-word'>" . ($word === null
            ? play_form("train.php?n={$t['n']}", 'train', "<button class='ghost'>Ask along the line</button><small>The signalmen see who has been standing about. Once a train, and they are right two times in three.</small>", ['do' => 'word', 'n' => $t['n']], '', $token)
            : '<p><b>Word along the line:</b> ' . ($word['place'] === '' ? 'nobody has seen anybody.' : 'there have been strangers at ' . e($t['spots'][$word['place']]['name']) . ', ' . MCC_RAIL_PLACES[$word['place']][0] . '.') . ' <small>Heard at ' . date('H:i', $word['at']) . '. Right two times in three.</small></p>') . '</div>';
    return $o . rail_leave_form($t, 'g', $token) . '</section>';
}

function rail_post(string|int $p): string
{
    return $p === 'e' ? 'Footplate' : ($p === 'r' ? 'Roof' : rail_plate((int)$p));
}

function rail_leave_form(array $t, string $side, string $token): string
{
    return play_form('train.php', 'train', "<button class='ghost'>" . ($side === 'g' ? 'Hand back the contract' : 'Go home') . '</button><small>' . ($side === 'g' ? 'You get the whole bond back, until a minute before it leaves.' : 'What it cost you is spent.') . '</small>', ['do' => $side === 'g' ? 'unguard' : 'unband', 'n' => $t['n']], 'rl-leave', $token);
}

/** What a scout came back with, in a sentence. */
function rail_look_words(string $what, array $l): string
{
    $car = MCC_RAIL_CARS;
    return match ($what) {
        'yard' => 'Four men and a handcart, and it went into <b>' . $car[$l['car']] . '</b>.',
        'canteen' => 'Most of them drew places ' . implode(' and ', array_map(fn ($p, int $n): string => ['e' => 'on the footplate', 'r' => 'on the roof'][$p] ?? 'in ' . $car[(int)$p], array_keys($l['posts']), $l['posts'])) . ': <b>' . implode('</b> and <b>', array_map(rail_count(...), $l['posts'])) . '</b>.',
        'box' => 'They have brought <b>' . (isset(MCC_RAIL_WARES[$l['ware']]) ? lcfirst(MCC_RAIL_WARES[$l['ware']][0]) : 'nothing at all') . '</b>, and there is ' . ($l['engine'] ? '<b>a man on the footplate</b>.' : '<b>nobody on the footplate</b> but the driver.'),
        default => 'It is not in <b>' . $car[$l['not'][0]] . '</b>, and not in <b>' . $car[$l['not'][1]] . '</b>. He would swear to it.',
    };
}

/** The robbers' table: what they know, and what they mean to do. */
function rail_band_desk(array $t, array $b, int $userid, string $token, array $me): string
{
    $plan = $b['plan'];
    $leads = $b['leader'] === $userid;
    $now = time();
    $shut = $now >= $b['starts'] - MCC_RAIL_SHUT;
    $spot = $t['spots'][$b['place']];
    [$kind, , $good, $bad] = MCC_RAIL_PLACES[$b['place']];
    $o = "<section class='rl-desk'><h4>" . ucfirst(e($spot['name'])) . ", at " . date('H:i', $b['starts']) . "</h4><p class='lead'>" . e(ucfirst($kind)) . '. ' . e($good) . ' ' . e($bad) . '</p>';
    if (count($b['crew']) > 1) {
        $o .= "<p class='rl-crew'>In on it: " . implode(', ', array_map(fn (array $c): string => e($c['username']), $b['crew'])) . '.</p>';
    }
    $max = $me['robbed'] >= MCC_RAIL_KNOWN ? 3 : 2;
    $left = $max - count($b['looks']);
    $o .= "<h5>What you know</h5><ul class='rl-looks'><li><b>From the platform</b> Anybody can see it: the plates and rivets are on <b>" . MCC_RAIL_CARS[$t['plan']['strong']] . '</b>' . ($now < $t['dep'] ? ', unless they move them' : '') . '.</li>';
    foreach ($b['looks'] as $what => $l) {
        $o .= '<li><b>' . e(MCC_RAIL_LOOKS[$what][0]) . '</b> ' . rail_look_words($what, $l) . ' <small>Right ' . (MCC_RAIL_LOOKS[$what][2] + ($what === 'yard' && $t['cargo'] === 'bullion' ? 20 : 0)) . ' times in 100' . ($now < $t['dep'] ? ', and they can still change it' : '') . '</small></li>';
    }
    $o .= '</ul>';
    if ($left > 0 && !$shut) {
        $btn = '';
        foreach (MCC_RAIL_LOOKS as $what => [$name, $tells, , $yard]) {
            if (!isset($b['looks'][$what]) && (!$yard || $now < $t['dep'])) {
                $btn .= "<button name='what' value='{$what}' class='rl-go'><b>" . e($name) . '</b><small>' . e($tells) . ($what === 'porter' ? '. ' . money_formatter(intdiv(rail_haul($b['crew'][$userid]['level']) * MCC_RAIL_PORTER, 100)) : '') . '</small></button>';
            }
        }
        $o .= $btn === '' ? '' : "<p>You can ask about " . ($left === 1 ? 'one more thing' : ['', '', 'two things', 'three things'][$left]) . " before somebody asks about you. Each is a long walk.</p>" . play_form("train.php?n={$t['n']}", 'train', "<div class='rl-moves'>{$btn}</div>", ['do' => 'look', 'n' => $t['n']], '', $token);
    }
    if (!$leads || $shut) {
        return $o . '<h5>The plan</h5><p>' . e(MCC_RAIL_HOWS[$plan['how']][0]) . ', then ' . ($plan['how'] === 'inside' ? 'from third class' : 'on at ' . MCC_RAIL_CARS[$plan['door']]) . ($plan['aims'] ? ', and to ' . implode(', then ', array_map(fn (int $c): string => MCC_RAIL_CARS[$c], $plan['aims'])) : '') . '. With you: ' . strtolower(implode(', ', array_map(fn (string $k): string => MCC_RAIL_KIT[$k][0], $plan['kit']))) . '.</p>' . ($shut ? '<p><b>You can hear it coming.</b></p>' : rail_leave_form($t, 'r', $token)) . '</section>';
    }
    $how = $kit = $style = '';
    foreach (MCC_RAIL_HOWS as $k => [$name, $where, $what]) {
        $how .= in_array($b['place'], $where, true) ? rail_radio('how', $k, e($name), e($what), $plan['how'] === $k) : '';
    }
    foreach (MCC_RAIL_KIT as $k => [$name, $what]) {
        $kit .= rail_radio('kit[]', $k, e($name), e($what), in_array($k, $plan['kit'], true), false, 'checkbox');
    }
    foreach (MCC_RAIL_STYLES as $k => $name) {
        $style .= rail_radio('style', $k, e($name), '', $plan['style'] === $k);
    }
    $sel = function (string $name, ?int $on, string $none = '') : string {
        $x = $none === '' ? '' : "<option value='0'>{$none}</option>";
        foreach (MCC_RAIL_CARS as $c => $n) {
            $x .= "<option value='{$c}'" . ($on === $c ? ' selected' : '') . '>' . ucfirst($n) . '</option>';
        }
        return "<select name='{$name}'>{$x}</select>";
    };
    $spare = '';
    foreach (['Stay to the last', 'Leave with a minute left', 'Leave with two left', 'Leave when it gets loud'] as $k => $name) {
        $spare .= "<option value='{$k}'" . ($plan['spare'] === $k ? ' selected' : '') . ">{$name}</option>";
    }
    return $o . '<h5>The plan</h5>' . play_form("train.php?n={$t['n']}", 'train', "<div class='rl-two'><fieldset><legend>How it stops</legend>{$how}</fieldset><fieldset data-max='2'><legend>Carry two of these</legend>{$kit}</fieldset></div>"
        . "<div class='rl-orders'><label class='rl-field'><span>Climb on at</span>" . $sel('door', $plan['door']) . "</label><label class='rl-field'><span>Go first to</span>" . $sel('aim[]', $plan['aims'][0] ?? null, 'The armour') . "</label><label class='rl-field'><span>If it is not there</span>" . $sel('aim[]', $plan['aims'][1] ?? null, 'Whatever is nearest') . "</label><label class='rl-field'><span>With something in the bags</span><select name='spare'>{$spare}</select></label></div>"
        . "<fieldset class='rl-style'><legend>If nobody is there to say</legend>{$style}</fieldset><button class='big'>That is the plan</button>", ['do' => 'bandplan', 'n' => $t['n']], 'rl-form', $token) . rail_leave_form($t, 'r', $token) . '</section>';
}

/** For somebody who has nothing to do with a train yet: both ways into it. */
function rail_offer_html(array $t, array $ir, string $token, array $me): string
{
    $now = time();
    $level = (int)$ir['level'];
    $haul = rail_haul(max(MCC_RAIL_LEVEL, $level));
    $why = match (true) {
        $level < MCC_RAIL_LEVEL => 'From level ' . MCC_RAIL_LEVEL . ' you can take a side. Until then the view is free.',
        $me['train'] > 0 => "You have a train already. <a href='train.php?n={$me['train']}'>Go to it</a>",
        $me['free_at'] > $now => 'You have had your train for today. You are fit for another at ' . date($me['free_at'] - $now > 43200 ? 'H:i, D' : 'H:i', $me['free_at']) . '.',
        default => '',
    };
    $n = $t['n'];
    $share = "<label class='rl-field'><span>Who can join you, up to four</span><select name='share'><option value='open'>Anybody</option>" . ((int)$ir['gang'] > 0 ? "<option value='gang'>Your gang</option>" : '') . "<option value='none'>Nobody</option></select></label>";
    $o = "<div class='rl-sides'><section><h4>Guard it</h4>";
    if ($t['player'] === 0) {
        [$name, $says] = rail_words()['captains'][$t['captain']];
        $gone = $now >= $t['dep'] - MCC_RAIL_SHUT;
        $o .= $gone ? '<p>Nobody took the contract, so the company sent <b>' . e($name) . '</b> and six men, played by the computer. ' . e($says) . "</p><p class='quiet'>Take the next one: it is on the board.</p>" : '<p>Nobody has the contract. If it stays that way the company sends <b>' . e($name) . "</b> and six men, played by the computer. " . e($says) . "</p><ul class='rl-terms'><li><b>" . money_formatter(rail_fee($level)) . '</b> if it all arrives</li><li><b>' . money_formatter(rail_bond($level)) . '</b> put down as a bond, and lost in the same measure as the cargo</li><li><b>' . MCC_RAIL_ENERGY . '%</b> of a full bar of energy</li></ul>';
        $o .= $gone ? '' : ($why !== '' ? "<p class='quiet'>{$why}</p>" : play_form("train.php?n={$n}", 'train', $share . '<button>Take the contract</button>', ['do' => 'guard', 'n' => $n], 'rl-form', $token));
    } else {
        $o .= '<p>' . rail_guards_name($t) . ' ' . (count($t['guards']) === 1 ? 'has' : 'have') . ' the contract.</p>';
        $open = $t['share'] === 'open' || ($t['share'] === 'gang' && $t['gang'] > 0 && $t['gang'] === (int)$ir['gang']);
        $o .= !$open || count($t['guards']) >= MCC_RAIL_CREW || $now >= $t['dep'] - MCC_RAIL_SHUT ? '' : ($why !== '' ? "<p class='quiet'>{$why}</p>" : '<p>There is room for you, for ' . money_formatter(rail_fee($level)) . ' if it all arrives, and a bond of ' . money_formatter(rail_bond($level)) . '.</p>' . play_form("train.php?n={$n}", 'train', '<button>Join them</button>', ['do' => 'guard', 'n' => $n, 'share' => 'none'], '', $token));
    }
    $o .= '</section><section><h4>Rob it</h4>';
    $spots = '';
    foreach ($t['spots'] as $place => $s) {
        if ($now >= $s['at'] + $t['late'] - MCC_RAIL_SHUT) {
            continue;
        }
        [$kind, , $good, $bad] = MCC_RAIL_PLACES[$place];
        $spots .= rail_radio('place', $place, ucfirst(e($s['name'])) . ', ' . date('H:i', $s['at'] + $t['late']), e($good) . ' ' . e($bad), $spots === '');
    }
    $o .= '<p>' . e(rail_words()['cargo'][$t['cargo']][2]) . ' All of it, to you alone, would be about <b>' . money_formatter((int)round(rail_take($level, $t['cargo'], 100, 0, 0, 1, $t['player'] > 0 ? $t['guards'][$t['player']]['level'] : 0, false), -2)) . '</b>. Planning it takes ' . MCC_RAIL_BRAVE . '% of a full bar of brave.</p>';
    $o .= $spots === '' || $t['done'] ? "<p class='quiet'>It is past every place worth stopping it.</p>" : ($why !== '' ? "<p class='quiet'>{$why}</p>" : play_form("train.php?n={$n}", 'train', "<fieldset><legend>Where will you stop it?</legend>{$spots}</fieldset>{$share}<button>Lie in wait</button>", ['do' => 'band', 'n' => $n], 'rl-form', $token));
    foreach ($t['bands'] as $b) {                             // only a crew that has asked for company is shown, and only to those who could join
        $can = $b['state'] === 'plan' && $now < $b['starts'] - MCC_RAIL_SHUT && count($b['crew']) < MCC_RAIL_CREW && $why === '' && $b['share'] === 'gang' && $b['gang'] > 0 && $b['gang'] === (int)$ir['gang'];
        $o .= $can ? "<p class='rl-join'>" . e($b['crew'][$b['leader']]['username'] ?? 'Somebody') . ' of your gang means to be at ' . e($t['spots'][$b['place']]['name']) . '.</p>' . play_form("train.php?n={$n}", 'train', '<button>Go with them</button>', ['do' => 'joinband', 'n' => $n, 'band' => $b['id']], '', $token) : '';
    }
    return $o . '</section></div>';
}

/** The board: the train that is out, and the next ones. */
function rail_board_html(array $all, int $on, array $me): string
{
    $now = time();
    $cities = rail_cities();
    $o = "<div class='rl-board'><h4>Departures</h4><ul>";
    foreach ($all as $n => $t) {
        if ($n < rail_slot()) {
            continue;
        }
        $w = rail_where($t, $now);
        $o .= "<li" . ($n === $on ? " class='on'" : '') . "><a href='train.php?n={$n}'><b class='h'>" . date('H:i', $t['dep']) . '</b><span class=\'to\'>' . e($cities[$t['to']] ?? '') . '<small>from ' . e($cities[$t['from']] ?? '') . "</small></span><span class='c'>" . ui_icon(rail_words()['cargo'][$t['cargo']][3], 18) . e(rail_words()['cargo'][$t['cargo']][0]) . "</span><span class='g'>" . ($t['player'] > 0 ? e($t['guards'][$t['player']]['username'] ?? 'Somebody') : ($now < $t['dep'] - MCC_RAIL_SHUT ? 'Contract open' : 'The company')) . "</span><span class='s'>" . ($me['train'] === $n ? 'Yours' : ['platform' => 'Boarding', 'run' => 'On the line', 'stop' => $w['band'] !== null ? 'Stopped' : 'On the line', 'in' => 'In', 'wait' => ''][$w['mode']]) . '</span></a></li>';
    }
    return $o . '</ul></div>';
}

/** How a robbery went, all of it, now that it is over. $side: whose eyes to see it with. $staff: names behind "persons unknown". */
function rail_report_html(array $t, array $b, int $userid, bool $staff): string
{
    [$side] = rail_side($t, $userid);
    $mine = isset($b['crew'][$userid]) && $b['crew'][$userid]['there'];
    $s = $b['run'];
    $spot = $t['spots'][$b['place']];
    $o = '';
    if ($mine) {
        $p = $b['result']['players'][$userid] ?? ['pay' => 0, 'exp' => 0, 'jail' => 0, 'piece' => ''];
        $home = (int)$b['result']['home'];
        $o .= play_outcome($p['jail'] > 0 ? 'lose' : ($home >= 90 ? 'jackpot' : ($home > 0 ? 'win' : 'lose')), $p['jail'] > 0 ? 'They had you before you were off it' : ($home >= 90 ? 'All of it' : ($home > 0 ? "{$home}% of it, home" : 'Nothing to show for it')),
            ($p['piece'] !== '' ? e($p['piece']) . ', worth ' . money_formatter($p['pay']) . ". It is hot. <a href='score.php?see=take'>Keep it, hang it or sell it</a>" : ($s['bag'] > 0 && $b['lose'] > 0 && $p['jail'] === 0 ? "You had {$s['bag']}% in the bags, and lost some of it on the road." : '')), ['money' => $p['piece'] === '' ? $p['pay'] : 0, 'exp' => $p['exp'], 'jail' => $p['jail']]);
    }
    $o .= "<div class='rl-story'><div><h4>" . ucfirst(e(rail_name($t))) . ', at ' . e($spot['name']) . '</h4><p>' . e(ucfirst(rail_band_name($b))) . ' against ' . rail_guards_name($t) . ', ' . date('j F, H:i', $b['starts']) . '.' . ($mine && !$b['named'] ? ' Nobody has your name.' : '')
        . ($staff && $b['leader'] > 0 ? " <small class='rl-staff'>Staff see: " . implode(', ', array_map(fn (array $c): string => "<a href='viewuser.php?u={$c['userid']}'>" . e($c['username']) . '</a>', $b['crew'])) . '</small>' : '') . '</p>'
        . (!$t['done'] && !$mine && $side !== 'g' ? '<p>The company says no more until the train is in. There may be others waiting for it.</p>' : "<h5>What decided it</h5><ul class='rl-why'>" . implode('', array_map(fn (string $x): string => '<li>' . e($x) . '</li>', rail_verdict($s, $b['plan']))) . '</ul>') . '</div>';
    $tell = $t['done'] || $mine || $side === 'g';
    $men = '';
    foreach ($t['row'] !== null ? $s['post'] : [] as $p => $n) {
        $men .= $n > 0 ? '<li>' . rail_post($p) . ': ' . rail_count($n) . '</li>' : '';
    }
    $o .= !$tell ? '</div>' : "<div class='rl-both'><div><h5>The guards had</h5><ul>{$men}<li>" . (ucfirst(implode(', ', array_map(fn (string $k): string => lcfirst(MCC_RAIL_WARES[$k][0]), $s['gk']))) ?: 'Nothing else') . '</li></ul></div><div><h5>The robbers had</h5><ul><li>' . e(MCC_RAIL_HOWS[$b['plan']['how']][0]) . '</li><li>' . (ucfirst(implode(', ', array_map(fn (string $k): string => lcfirst(MCC_RAIL_KIT[$k][0]), $s['rk']))) ?: 'Bare hands') . '</li></ul></div></div></div>';
    $o .= '<h4>Minute by minute' . ($mine ? ', as you saw it' : ($side === 'g' ? ', from your side' : ', from the road')) . '</h4>' . rail_log_html($s, $mine ? 'r' : ($side === 'g' ? 'g' : 'p'));
    if ($mine || $side === 'g') {
        $o .= $t['done'] ? '<p>' . replay_link('train', $b['id'], 'Make a film') . '</p>' : "<p class='quiet'>You can make a film of it when the train is in.</p>";
    }
    return $o;
}

/** What became of the trains before this one. */
function rail_past_html(int $userid): string
{
    global $db;
    $rows = $db->all("SELECT DISTINCT `train` FROM `v4_rail_bands` WHERE `state` = 'done' ORDER BY `train` DESC LIMIT 6");
    if (!$rows) {
        return "<p class='quiet'>Nobody has touched the Night Mail yet. The company would like it to stay that way.</p>";
    }
    $o = "<ul class='rl-past'>";
    foreach (rail_trains(array_map(fn (array $r): int => (int)$r['train'], $rows)) as $t) {
        foreach (array_reverse($t['bands']) as $b) {
            if ($b['state'] !== 'done') {
                continue;
            }
            $home = (int)($b['result']['home'] ?? 0);
            $what = strtolower(rail_words()['cargo'][$t['cargo']][0]);
            $o .= "<li><a href='train.php?band={$b['id']}'><b>" . ($b['run']['over'] === 'caught' ? 'Caught' : ($home > 0 ? "{$home}% gone" : 'Beaten off')) . '</b><span>' . e(ucfirst(rail_band_name($b))) . ' at ' . e($t['spots'][$b['place']]['name']) . '<small>' . ucfirst($what) . ', ' . e(rail_name($t)) . ', ' . date('j M', $t['dep']) . '. Guards: ' . strip_tags(rail_guards_name($t)) . '</small></span></a></li>';
        }
    }
    return $o . '</ul>';
}
