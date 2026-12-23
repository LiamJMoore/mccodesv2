<?php
declare(strict_types=1);

/**
 * LMCodes: the pieces of siege.php: the bill at the top, the plan with a place in hand beside it, orders, getting ready, what is known, and the story afterwards.
 * Everything about a side is shown to that side only; what both sides saw (who has which place, and what happened) is shown to anybody.
 */
function siege_form(string $do, string $inner, array $hidden = [], string $class = ''): string
{
    static $token = null;
    $token ??= request_csrf_code('siege');
    return play_form('siege.php', 'siege', $inner, ['do' => $do] + $hidden, $class, $token);
}

/** A list to choose from: value => words. */
function siege_select(string $name, array $of, string $on, string $label, bool $hide = false): string
{
    $o = "<label class='pick'><span" . ($hide ? " class='vh'" : '') . '>' . $label . "</span><select name='{$name}'>";
    foreach ($of as $k => $words) {
        $o .= "<option value='" . e((string)$k) . "'" . ((string)$k === $on ? ' selected' : '') . '>' . e($words) . '</option>';
    }
    return $o . '</select></label>';
}

/** What came of a button, for the top of the page. */
function siege_said(string $do, array|string $out): string
{
    if (is_string($out)) {
        return play_outcome('info', 'Not tonight', e($out));
    }
    return match ($do) {
        'call' => play_outcome('win', 'It is called', e($out['name']) . ' have been told: ' . e($out['ground']) . ', ' . date('l \a\t H:i', $out['starts']) . '. Now find people to stand in it.'),
        'meet' => play_outcome('win', 'You met the stake', money_formatter($out['pot']) . ' goes to whoever wins, less a tenth for the glass.'),
        'sign' => play_outcome('win', 'Your name is down', 'You have a post and orders. They will be carried out whether you are here or in bed.', ['energy' => -$out['energy']]),
        'leave' => play_outcome('info', 'Your name is off the list', 'Nobody said anything. That is how you know they noticed.'),
        'orders' => play_outcome('info', 'Orders given', e($out['name']) . ' knows where to be.' . ($out['far'] ? ' It is a long way round, so they will arrive out of breath.' : '')),
        'all', 'auto' => play_outcome('info', $out['n'] > 0 ? 'Orders given' : 'Nothing changed', $out['n'] > 0 ? ($out['n'] === 1 ? 'One person has' : "{$out['n']} people have") . ' new orders.' : 'They were there already.'),
        'name' => play_outcome('win', 'Ground chosen', 'Nobody outside your gang will know until the flags go up.'),
        'prep' => play_outcome('win', 'Seen to', 'That came to ' . money_formatter($out['price']) . ', from ' . ($out['vault'] ? 'the vault' : 'your own pocket') . '.'),
        'look' => play_outcome('info', 'You went and looked', e($out['text']), ['energy' => -$out['energy']]),
        'letter' => play_outcome('info', 'Posted', 'It went in the box with everybody else\'s. A letter always leaves something behind.'),
        'brave' => play_outcome('win', 'So be it', 'You will do it in the next round, wherever you are, if there is anybody there to do it to.', ['brave' => -$out['brave']]),
        'drag' => play_outcome('win', 'You have them by the collar', e($out['name']) . ' will be out of hospital the sooner for it. You are no use to anybody else until the next round is over.'),
        default => '',
    };
}

/** The bill at the top: who, where, when and for what. */
function siege_bill(array $row, string $mine): string
{
    $ground = siege_ground((int)$row['precinct']);
    $w = siege_words()['reasons'][$row['reason']] ?? ['', ''];
    $side = function (string $x) use ($row, $mine): string {
        $name = gang_plain($row["{$x}_name"]);
        $gang = (int)$row[$x];
        return "<div class='camp'>" . ($gang > 0 ? gang_crest($gang, $name, '', 58) : "<span class='nob'>" . ui_icon('fist', 34) . '</span>') . '<p>' . ($gang > 0 ? "<a href='gangs.php?action=view&amp;ID={$gang}'>" . e($name) . '</a>' : '<b>' . e($name) . '</b>')
            . '<small>' . ($x === $mine ? 'Your side' : ($x === 'a' ? 'They called it' : 'It is their ground')) . '</small></p></div>';
    };
    $pot = (int)$row['stake'] * (1 + (int)$row['met']);
    $o = "<header class='bill'>" . $side('a') . "<div class='mid'><h3>" . e($ground['name']) . '</h3><p>' . e(city_name((int)$row['city'])) . '. ';
    if ($row['state'] === 'over') {
        $o .= date('j F, H:i', (int)$row['starts']) . "</p><p class='score' aria-label='" . $row['a_score'] . ' to ' . $row['b_score'] . "'><b>{$row['a_score']}</b><i>to</i><b>{$row['b_score']}</b></p>";
    } elseif ($row['state'] === 'on') {
        $s = json_decode((string)$row['night'], true);
        $o .= 'Round ' . ((int)$s['round'] + 1) . ' of ' . MCC_SIEGE_ROUNDS . ' is over in ' . gang_clock((int)$row['next_at']) . "</p><p class='score' aria-label='{$s['score']['a']} to {$s['score']['b']}'><b>{$s['score']['a']}</b><i>to</i><b>{$s['score']['b']}</b></p>";
    } elseif ($row['state'] === 'off') {
        $o .= 'It never happened.</p>';
    } else {
        $o .= '<b>' . date('l, H:i', (int)$row['starts']) . '</b>, in ' . gang_clock((int)$row['starts']) . '. ' . ((int)$row['every'] > 600 ? 'It will take the evening' : 'It will take an hour') . ".</p><q class='why'>" . e($w[0]) . '</q>';
    }
    return $o . ($pot > 0 ? "<p class='pot'>" . money_formatter($pot) . ((int)$row['met'] === 1 ? ' on it, half from each' : ' on it, all of it theirs who called') . '</p>' : '') . '</div>' . $side('b') . '</header>';
}

/** What the plan shows somebody. $mine: their side, or '' for a bystander, who sees the side that called it as the pennant. */
function siege_plan_show(array $row, ?array $s, array $men, string $mine, array $marks): array
{
    $ground = siege_ground((int)$row['precinct']);
    $us = $mine ?: 'a';
    $them = siege_other($us);
    $live = in_array($row['state'], ['on', 'over'], true) && $s !== null;
    $named = [$us => $live || $mine !== '' ? siege_named($row, $s, $us) : [], $them => $live ? siege_named($row, $s, $them) : []];
    $sees = $live && $row['state'] === 'on' && $mine !== '' && ($s['hold']['signal'] ?? '') === $mine;
    $show = [];
    $old = [];
    foreach ($marks as $m) {
        $old[$m['place']] ??= (int)$m['until'] > time() ? $m['kind'] : '';
    }
    foreach (array_keys($ground['places']) as $p) {
        $n = ['a' => 0, 'b' => 0];
        foreach ($live ? $s['men'] : $men as $m) {
            $n[$m['side']] += $m['post'] === $p && ($live ? $m['out'] === '' : $m['state'] === '') ? 1 : 0;
        }
        $hold = $live ? ($s['hold'][$p] ?? '') : ($mine === '' ? '' : (in_array($p, $named[$us], true) ? 'us' : ''));
        $show[$p] = ['flag' => $live ? ($hold === '' ? '' : ($hold === $us ? 'us' : 'them')) : $hold, 'ours' => in_array($p, $named[$us], true), 'theirs' => in_array($p, $named[$them], true), 'men' => $mine !== '' || $row['state'] === 'over' ? $n[$us] : 0,
            'foes' => $sees || $row['state'] === 'over' ? $n[$them] : null, 'mark' => $old[$p] ?? '', 'wall' => $mine !== '' && in_array(['block', $p], $live ? $s[$us]['prep'] : siege_plan_of($row, $us)['prep'], true)];
    }
    return $show;
}

function siege_named(array $row, ?array $s, string $side): array
{
    return $s !== null ? (array)($s[$side]['ground'] ?? []) : siege_plan_of($row, $side)['ground'];
}

/** What the marks on the plan mean. */
function siege_key(array $show, string $mine, array $row): string
{
    $names = $mine !== '' ? ['Yours', 'Theirs'] : [gang_plain($row['a_name']), gang_plain($row['b_name'])];
    $flag = fn (string $w): string => "<svg viewBox='-1 -1 44 24' width='30' height='16' aria-hidden='true'>" . px_path(MCC_SIEGE_FLAGS[$w][1], MCC_SIEGE_FLAGS[$w][0]) . '</svg>';
    $o = "<ul class='key'><li>" . $flag('us') . e($names[0]) . '</li><li>' . $flag('them') . e($names[1]) . '</li>';
    $o .= array_filter($show, fn (array $x): bool => $x['ours']) ? "<li><i class='r1'></i>Named by " . ($mine !== '' ? 'you' : 'them') . ', and scores</li>' : '';
    $o .= array_filter($show, fn (array $x): bool => $x['theirs']) ? "<li><i class='r2'></i>Named by " . ($mine !== '' ? 'them' : 'the others') . ', and scores</li>' : '';
    return $o . (array_filter($show, fn (array $x): bool => $x['men'] > 0) ? "<li><i class='n1'>2</i>How many" . ($mine !== '' ? ' of you' : '') . ' are there</li>' : '') . '</ul>';
}

/** The orders somebody has, or could have, as controls. */
function siege_order_fields(array $ground, array $o, bool $post = true): string
{
    $in = "<fieldset class='ways'><legend>How you fight</legend>";
    foreach (MCC_SIEGE_STANCES as $k => [$name, $what, , $icon]) {
        $in .= "<label><input type='radio' name='stance' value='{$k}'" . (($o['stance'] ?? 'hold') === $k ? ' checked' : '') . '><span>' . ui_icon($icon, 20) . "<b>{$name}</b><small>{$what}</small></span></label>";
    }
    $places = array_map(fn (array $p): string => $p['title'], $ground['places']);
    return ($post ? siege_select('post', (($o['post'] ?? '') === '' ? ['' => 'Wherever I am needed'] : []) + $places, (string)($o['post'] ?? ''), 'Your post') : '') . $in . "</fieldset><div class='two'>"
        . siege_select('fall', ['back' => 'Fall back', 'stand' => 'Stand there'], (string)($o['fall'] ?? 'back'), 'If it goes badly') . siege_select('quiet', ['help' => 'Go and help', 'stay' => 'Stay put'], (string)($o['quiet'] ?? 'help'), 'If nobody comes') . '</div>';
}

/** The place in hand: its rule, what is on it, and what you can do there. $v is the page's bag of facts. */
function siege_place(array $v, string $key): string
{
    [$row, $ground, $mine, $me, $s] = [$v['row'], $v['ground'], $v['mine'], $v['me'], $v['s']];
    $p = $ground['places'][$key];
    $flag = $v['show'][$key];
    $at = ['night' => (int)($row['id'] ?? 0), 'at' => $key];
    $state = (string)($row['state'] ?? '');
    $o = "<article class='place' id='place'><h4>" . e($p['title']) . '</h4>';
    if (in_array($state, ['on', 'over'], true) && $s !== null) {
        $hold = $s['hold'][$key] ?? '';
        $worth = siege_worth($s)[$key] ?? 0;
        $o .= "<p class='tags'><span class='tag" . ($hold === $mine && $mine !== '' ? ' gold' : '') . "'>" . ($hold === '' ? 'Nobody has it' : ($hold === $mine ? 'You have it' : e(gang_plain($row["{$hold}_name"])) . ($state === 'on' ? ' have it' : ' had it at the end'))) . "</span><span class='tag'>" . ($worth === 0 ? 'Scores nothing' : ($worth === 1 ? 'A point a round' : 'Two points a round')) . '</span></p>';
    }
    $o .= '<p>' . e($p['rule']) . "</p><p class='quiet'>Room for {$p['room']} from each side. Next door: " . implode(', ', array_map(fn (string $n): string => "<a href='" . e(($v['link'])($n)) . "'>" . e(siege_short($ground['places'][$n]['title'])) . '</a>', $p['near'])) . '.</p>';
    foreach ($v['marks'] as $m) {
        if ($m['place'] === $key) {
            $o .= "<p class='mark m-{$m['kind']}'>" . e($m['text']) . ((int)$m['until'] > time() ? ' <small>' . ($m['kind'] === 'burned' ? 'There is room for one fewer in it until ' : 'They fight a tenth harder here until ') . date('j F', (int)$m['until']) . '.</small>' : '') . '</p>';
        }
    }
    $street = $v['streets'][$key] ?? null;
    if ($street !== null && $street['gang'] > 0 && $street['gang'] === (int)$me['gang']) {
        $o .= "<p class='good'>" . ui_icon('home', 18) . "One of yours runs <a href='turf.php?block={$street['block']}'>" . e($street['name']) . '</a>, which this is on. Your side is a tenth stronger here.</p>';
    }
    if ($mine === '' || !in_array($state, ['called', 'on'], true)) {
        return $o . '</article>';
    }
    $man = $v['man'];
    $acts = '';
    if ($man !== null && $man['post'] !== $key && ($man['out'] ?? '') === '') {
        $acts .= siege_form('orders', "<button class='ghost'>Post me here</button>", $at + ['who' => (int)$me['userid'], 'post' => $key]);
    }
    if ($state === 'called' && $man !== null && $man['looks'] < MCC_SIEGE_LOOKS) {
        $n = racket_energy($me, MCC_SIEGE_ENERGY[1]);
        $acts .= siege_form('look', "<button class='ghost'" . ((int)$me['energy'] < $n ? ' disabled' : '') . '>' . ui_icon('eye', 18) . "Go and look, {$n} energy</button>", $at);
    }
    if ($state === 'called' && $v['leads'] && $v['left'] > 0) {
        foreach (['block' => 'Barricade it', 'feint' => 'Feint here', 'law' => 'Have the constable close it'] as $k => $words) {
            $has = array_filter($v['plan']['prep'], fn (array $x): bool => $x[0] === $k && ($k !== 'block' || $x[1] === $key));
            $acts .= $has ? '' : siege_form('prep', "<button class='ghost'>" . ui_icon(MCC_SIEGE_PREPS[$k][3], 18) . "{$words}, " . money_formatter($v['price']) . '</button>', $at + ['kind' => $k]);
        }
    }
    return $o . ($acts !== '' ? "<div class='acts'>{$acts}</div>" : '') . '</article>';
}

/** Your part in it: sign on, or your orders, or lie still. */
function siege_mine(array $v): string
{
    [$row, $ground, $me, $man, $s] = [$v['row'], $v['ground'], $v['me'], $v['man'], $v['s']];
    $at = ['night' => (int)$row['id'], 'at' => $v['at']];
    $n = racket_energy($me, MCC_SIEGE_ENERGY[0]);
    if ($row['state'] === 'called' && $man === null) {
        return "<section class='mine' id='you'><h4>Stand with them</h4><p>Leave orders and go to bed, if you like. The orders turn up whether you do or not.</p>" . siege_form('sign', siege_order_fields($ground, [])
            . "<button class='big'" . ((int)$me['energy'] < $n ? ' disabled' : '') . ">Sign on, {$n} energy</button>" . "<p class='quiet'>If you are carried off it is " . MCC_SIEGE_WARD[0] . ' minutes in hospital, ' . MCC_SIEGE_WARD[1] . ' if a friend drags you out, and ' . MCC_SIEGE_WARD[2] . ' if you are new. You lose nothing else.</p>', $at) . '</section>';
    }
    if ($man === null) {
        return "<section class='mine' id='you'><h4>You are not in it</h4><p>It began without you. You can watch.</p></section>";
    }
    $o = "<section class='mine' id='you'><h4>Your orders</h4>";
    if (($man['out'] ?? '') !== '') {
        return $o . '<p>' . ($man['out'] === 'dragged' ? 'Somebody has you by the collar. You are on your way out of it.' : 'You are out of it. Lie still.') . ' Your side goes on without you.</p></section>';
    }
    if ($row['state'] === 'on') {
        $o .= "<p class='tags'><span class='tag gold'>You are at " . e($ground['places'][$man['post']]['name'] ?? 'nowhere') . '</span>' . ($man['wounds'] > 0 ? "<span class='tag bad'>Hurt. Once more and you are carried off</span>" : '') . ($man['tired'] ? "<span class='tag'>Out of breath for a round</span>" : '') . ($man['idle'] ? "<span class='tag'>Out of the next round</span>" : '') . '</p>';
    }
    $o .= siege_form('orders', siege_order_fields($ground, $man) . '<button>Leave these orders</button>', $at + ['who' => (int)$me['userid']]);
    if ($row['state'] === 'on') {
        $friends = '';
        foreach ($s['men'] as $id => $m) {
            $friends .= $m['side'] === $v['mine'] && $m['out'] === 'hurt' && !$man['idle'] ? siege_form('drag', "<button class='ghost'>Drag " . e($m['name']) . ' out</button>', $at + ['who' => $id]) : '';
        }
        $o .= $friends !== '' ? "<h5>Somebody is down</h5><p>It halves their time in hospital, and you miss a round.</p><div class='acts'>{$friends}</div>" : '';
        $brave = max(1, (int)ceil((int)$me['maxbrave'] * MCC_SIEGE_COURAGE / 100));
        $o .= '<h5>One brave thing</h5>';
        if (!empty($man['braved'])) {
            $o .= '<p>' . ($man['act'] !== '' ? 'You are going to: ' . lcfirst(MCC_SIEGE_BRAVE[$man['act']][0]) . '.' : 'You have had your moment.') . '</p>';
        } else {
            $o .= "<p>Once in a night, for {$brave} brave.</p><ul class='brave'>";
            foreach (MCC_SIEGE_BRAVE as $k => [$name, $what, $icon]) {
                $o .= '<li>' . siege_form('brave', "<button class='ghost'" . ((int)$me['brave'] < $brave ? ' disabled' : '') . '>' . ui_icon($icon, 18) . "{$name}</button>", $at + ['what' => $k]) . "<small>{$what}</small></li>";
            }
            $o .= '</ul>';
        }
    } elseif ((int)$row['starts'] - 3600 > time()) {
        $o .= "<details><summary>Take my name off</summary><p>The energy has gone on the walking, and does not come back.</p>" . siege_form('leave', "<button class='danger'>Take it off</button>", $at) . '</details>';
    }
    return $o . '</section>';
}

/** The three places and the preparations: for whoever leads, and to read for the rest. */
function siege_ready(array $v): string
{
    [$row, $ground, $plan] = [$v['row'], $v['ground'], $v['plan']];
    $at = ['night' => (int)$row['id'], 'at' => $v['at']];
    $o = "<section class='ready' id='ready'><h4>Getting ready</h4><div class='halves'><div><h5>The ground you want</h5>";
    $titles = array_map(fn (array $p): string => siege_short($p['title']), $ground['places']);
    if ($v['leads']) {
        $in = '';
        foreach ([0, 1, 2] as $i) {
            $in .= siege_select('g' . $i, ($plan['ground'] ? [] : ['' => 'Choose a place']) + $titles, $plan['ground'][$i] ?? '', ['First', 'Second', 'Third'][$i] . ' place', true);
        }
        $o .= "<p>Only named places score: a point a round, or two if they named it as well. You start in the ones only you named.</p>" . siege_form('name', "<div class='three'>{$in}</div><button" . ($plan['ground'] ? " class='ghost'" : '') . '>' . ($plan['ground'] ? 'Change the ground' : 'Name these three') . '</button>', $at);
    } else {
        $o .= '<p>' . ($plan['ground'] ? e(ucfirst(implode(', ', array_map(fn (string $p): string => $ground['places'][$p]['name'], $plan['ground'])))) . '. Keep it to yourself.' : 'Whoever leads has not said. If they never do, somebody will choose on the night.') . '</p>';
    }
    $o .= '</div><div><h5>Preparations: ' . count($plan['prep']) . ' of ' . MCC_SIEGE_READY[$v['mine']] . "</h5><ul class='preps'>";
    foreach (MCC_SIEGE_PREPS as $k => [$name, $what, $place, $icon]) {
        $where = array_map(fn (array $x): string => $x[1] !== '' ? $ground['places'][$x[1]]['title'] : 'Done', array_values(array_filter($plan['prep'], fn (array $x): bool => $x[0] === $k)));
        $can = $v['leads'] && $v['left'] > 0 && (!$where || $k === 'block');
        $o .= '<li' . ($where ? " class='on'" : '') . '>' . ui_icon($icon, 22) . "<p><b>{$name}</b><small>{$what}</small></p>" . ($where ? "<span class='tag gold'>" . e(implode(', ', $where)) . '</span>' : ($can ? ($place ? "<small class='how'>Pick the place on the plan</small>" : siege_form('prep', "<button class='ghost'>" . money_formatter($v['price']) . "<span class='vh'> for: {$name}</span></button>", $at + ['kind' => $k])) : '')) . '</li>';
    }
    return $o . '</ul></div></div></section>';
}

/** Who is down, and where. Whoever leads can change it, all in one go. */
function siege_roll(array $v): string
{
    global $db;
    [$row, $ground, $mine, $s] = [$v['row'], $v['ground'], $v['mine'], $v['s']];
    $at = ['night' => (int)$row['id'], 'at' => $v['at']];
    $of = $row['state'] === 'on' ? array_filter($s['men'], fn (array $m): bool => $m['side'] === $mine) : array_filter($v['men'], fn (array $m): bool => $m['side'] === $mine);
    $o = "<section class='roll' id='roll'><h4>Who is standing <small>" . count($of) . ' of ' . MCC_SIEGE_FIELD . '</small></h4>';
    if (!$of) {
        return $o . "<p class='quiet'>Nobody yet. If nobody signs on, nobody turns up, and the precinct is theirs. That is all that would happen.</p></section>";
    }
    $titles = array_map(fn (array $p): string => siege_short($p['title']), $ground['places']);
    $ways = array_map(fn (array $x): string => $x[0], MCC_SIEGE_STANCES);
    $rows = '';
    foreach ($of as $id => $m) {
        $down = ($m['out'] ?? '') !== '';
        $rows .= "<li" . ($down ? " class='down'" : '') . '>' . ((int)$id > 0 ? art_face_img((int)$id, 40) : '') . '<p><b>' . e($m['name']) . '</b><small>Level ' . $m['level'] . (($m['wounds'] ?? 0) > 0 && !$down ? ', hurt' : '') . '</small></p>';
        $rows .= $down ? "<span class='tag bad'>Carried off</span>" : ($v['leads'] ? siege_select("post[{$id}]", $titles, $m['post'], 'Where ' . e($m['name']) . ' goes', true) . siege_select("way[{$id}]", $ways, $m['stance'], 'How ' . e($m['name']) . ' fights', true)
            : "<span class='at'>" . e($titles[$m['post']] ?? 'No post') . "<small>{$ways[$m['stance']]}</small></span>");
        $rows .= '</li>';
    }
    if (!$v['leads']) {
        return $o . "<ul>{$rows}</ul></section>";
    }
    $o .= siege_form('all', "<ul>{$rows}</ul><button>Give these orders</button>", $at);
    return $o . ($row['state'] === 'called' ? siege_form('auto', "<button class='ghost'" . (count($v['plan']['ground']) === MCC_SIEGE_NAMED ? '' : ' disabled') . '>Let somebody else place them</button>', $at) : '') . '</section>';
}

/** What your side knows of theirs. */
function siege_known(array $v): string
{
    global $db;
    [$row, $ground, $mine] = [$v['row'], $v['ground'], $v['mine']];
    $o = "<section class='known' id='known'><h4>What is known of them</h4><ul>";
    $them = siege_other($mine);
    if ((string)$row['bot'] === $them) {
        $n = count(array_filter($v['men'], fn (array $m): bool => $m['side'] === $mine));
        $o .= '<li><p>' . e(MCC_SIEGE_TEMPERS[$row['temper']][3]) . '</p></li><li><p>' . ($n > 0 ? 'They bring as many as you do' . ($n > 3 ? ', and one or two over' : '') . ': ' . siege_mob_size($n) . ' as things stand, and about your level.' : 'They bring as many as you do, about your level. Two at the least.') . '</p></li>';
        if ((int)$row[$them] === 0) {
            $says = siege_words()['mob'][$row['temper']] ?? [];
            $o .= $says ? '<li><q>' . e(strtr($says[(int)$row['id'] % count($says)], ['{ground}' => $ground['name']])) . '</q></li>' : '';
        }
    } else {
        $able = siege_able((int)$row[$them]);
        $o .= "<li><p>{$able['n']} of them could turn out. The best is level {$able['top']}. How many have signed on is theirs to know.</p></li>";
    }
    foreach ($v['looks'] as $l) {
        $o .= '<li><p>' . e($l['text']) . '<small>' . e($l['name']) . ', ' . notify_ago((int)$l['at']) . ((int)$l['at'] > time() - 60 ? '' : ' ago') . '. True then.</small></p></li>';
    }
    return $o . '</ul>' . ($v['looks'] ? '' : "<p class='quiet'>Nobody has been to look. Somebody who has signed on can: pick a place on the plan.</p>") . '</section>';
}

/** The story. While it is going on, the last round first; afterwards place by place, with who had what and for how long. */
function siege_story(array $row, ?array $s, array $log, string $mine): string
{
    $ground = siege_ground((int)$row['precinct']);
    $line = fn (array $l): string => "<p class='k-{$l['kind']}'>" . e($l['text']) . '</p>';
    if ($row['state'] === 'on') {
        $by = [];
        foreach ($log as $l) {
            $by[(int)$l['n']][] = $l;
        }
        krsort($by);
        $o = "<section class='story' id='story'><h4>So far</h4>";
        foreach ($by as $n => $lines) {
            $o .= '<h5>' . ($n === 0 ? 'How it began' : "Round {$n}") . '</h5>' . implode('', array_map($line, $lines));
        }
        return $o . '</section>';
    }
    $us = $mine ?: 'a';
    $name = ['a' => gang_plain($row['a_name']), 'b' => gang_plain($row['b_name'])];
    $lead = $end = '';
    $by = [];
    foreach ($log as $l) {
        if ($l['place'] !== '') {
            $by[$l['place']][] = $l;
        } elseif ((int)$l['n'] === 0) {
            $lead .= $line($l);
        } else {
            $end .= $line($l);
        }
    }
    $o = "<section class='story told' id='story'><div class='lead'>{$lead}</div>";
    $worth = $s !== null ? siege_worth($s) : [];
    $loud = fn (string $p): int => 10 * ($worth[$p] ?? 0) + count(array_filter($by[$p], fn (array $l): bool => !in_array($l['kind'], ['quiet', 'help', 'walkin'], true)));
    uksort($by, fn (string $x, string $y): int => $loud($y) <=> $loud($x));
    $still = '';
    foreach ($by as $p => $lines) {
        $hist = $s['hist'][$p] ?? [];
        $part = "<article><header><h5>" . e($ground['places'][$p]['title'] ?? $p) . '</h5>' . siege_strip($hist, $us) . '<small>' . e(siege_held($hist, $name)) . '</small></header>' . implode('', array_map($line, $lines)) . '</article>';
        if ($loud($p) === 0) {
            $still .= $part;
        } else {
            $o .= $part;
        }
    }
    return $o . ($still !== '' ? "<details><summary>Where nothing much happened</summary>{$still}</details>" : '') . "<div class='lead'>{$end}</div></section>";
}

/** "The Lamps held it from first to last." */
function siege_held(array $hist, array $name): string
{
    $n = array_count_values(array_filter($hist));
    $all = count($hist);
    if (!$n) {
        return 'Nobody had it.';
    }
    arsort($n);
    $top = (string)array_key_first($n);
    $words = ['', 'one round', 'two rounds', 'three rounds', 'four rounds', 'five rounds', 'six rounds'];
    if ($n[$top] === $all) {
        return "{$name[$top]} had it from first to last.";
    }
    $other = siege_other($top);
    return "{$name[$top]} had it for {$words[$n[$top]]}" . (isset($n[$other]) ? ", {$name[$other]} for {$words[$n[$other]]}" : '') . '.';
}

/** Who stood, afterwards, best first. */
function siege_stood(array $row, array $s): string
{
    $o = "<section class='stood'><h4>Who stood</h4><div>";
    foreach (['a', 'b'] as $side) {
        $men = array_filter($s['men'], fn (array $m): bool => $m['side'] === $side);
        uasort($men, fn (array $x, array $y): int => $y['feats'] <=> $x['feats']);
        $o .= '<div><h5>' . e(gang_plain($row["{$side}_name"])) . '</h5><ol>';
        foreach ($men as $id => $m) {
            $o .= '<li>' . ((int)$id > 0 ? art_face_img((int)$id, 32) . "<a href='viewuser.php?u={$id}'>" . e($m['name']) . '</a>' : "<i class='nof'></i><span>" . e($m['name']) . '</span>') . '<small>' . ($m['out'] === 'dragged' ? 'dragged out by a friend' : ($m['out'] !== '' ? 'carried off' : ($m['wounds'] > 0 ? 'hurt, on their feet' : 'on their feet'))) . '</small><b>' . $m['feats'] . '</b></li>';
        }
        $o .= '</ol></div>';
    }
    return $o . "</div><p class='quiet'>A point for every round won where they stood, two for taking a place, and two for dragging a friend out of one.</p></section>";
}

/** A night in one line, for a list. $row has the columns of `v4_sieges` but not the big ones. */
function siege_item(array $row): string
{
    $g = siege_ground((int)$row['precinct']);
    [$a, $b] = [e(gang_plain($row['a_name'])), e(gang_plain($row['b_name']))];
    $when = $row['state'] === 'over' ? notify_ago((int)$row['ended']) . ((int)$row['ended'] > time() - 60 ? '' : ' ago') : ($row['state'] === 'on' ? 'Now' : date('D H:i', (int)$row['starts']));
    $what = $row['state'] === 'over' ? ($row['winner'] === 'a' ? "{$a} took it from {$b}" : "{$b} kept it from {$a}") . ($row['how'] === 'walk' ? ', and nobody came to stop them' : ", {$row['a_score']} to {$row['b_score']}") : "{$a} against {$b}" . ((int)$row['stake'] > 0 ? ', ' . money_formatter((int)$row['stake'] * (1 + (int)$row['met'])) . ' on it' : '');
    return "<li><a href='siege.php?night={$row['id']}'><b>" . e($g['name']) . "</b><span>{$what}</span><small>{$when}</small></a></li>";
}

/** For other pages: the nights coming, going on and lately over, in a city or in all of them, as a list, or '' if there have been none. */
function siege_list(int $limit = 6, int $city = 0): string
{
    global $db;
    $rows = $db->all("SELECT `id`, `precinct`, `a_name`, `b_name`, `stake`, `met`, `state`, `starts`, `ended`, `winner`, `how`, `a_score`, `b_score` FROM `v4_sieges` WHERE `state` <> 'off'" . ($city > 0 ? ' AND `city` = ?' : '') . " ORDER BY `state` = 'over', `id` DESC LIMIT " . max(1, min(20, $limit)), $city > 0 ? [$city] : []);
    return $rows ? "<ul class='nights'>" . implode('', array_map('siege_item', $rows)) . '</ul>' : '';
}

/** For turf.php: who has the two precincts of a city, and what is on the walls. */
function siege_precincts(int $city): string
{
    global $db;
    $rows = array_column($db->all('SELECT * FROM `v4_precincts` WHERE `id` IN (?, ?)', [$city * 10, $city * 10 + 1]), null, 'id');
    $o = "<section class='whole precincts'><h4>The two precincts</h4><p class='lede'>Five blocks each. A gang can call out whoever has one: a night, a day or more ahead, over ten places on a plan.</p><ul class='nights'>";
    foreach ([0, 1] as $mob) {
        $id = $city * 10 + $mob;
        $x = siege_holder($id, $rows[$id] ?? null);
        $o .= "<li><a href='siege.php?ground={$id}'><b>" . e(siege_ground($id)['name']) . '</b><span>' . e($x['name']) . ($x['gang'] > 0 ? ' have it, since ' . date('j F', $x['since']) : ', as always') . '</span><small>The plan</small></a></li>';
    }
    return $o . '</ul>' . siege_list(4, $city) . '</section>';
}
