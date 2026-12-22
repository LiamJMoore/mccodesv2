<?php
declare(strict_types=1);

/**
 * LMCodes: the pieces of the control room (crisis.php), and what the great events show on the home page, in the paper
 * and on profiles. The rules are in engine/mods/Crisis.php and the maps in engine/mods/CrisisArt.php.
 */

/** How a front stands: [class, words]. $time is how much of the phase has gone, 0 to 1. */
function crisis_stand(array $f, float $time): array
{
    $off = $f['done'] / max(1, $f['need']) - $time;
    return match (true) {
        $f['held_at'] > 0 => ['held', 'Held'],
        $time >= 1 => ['bad', 'Lost'],
        $off > .12 => ['good', 'Ahead'],
        $off > -.12 => ['even', 'Holding'],
        $off > -.35 => ['bad', 'Falling behind'],
        default => ['bad', 'Nearly lost'],
    };
}

function crisis_gone(array $c, int $now): float
{
    return max(0.0, min(1.0, ($now - (int)$c['phase_began']) / max(1, (int)$c['phase_ends'] - (int)$c['phase_began'])));
}

function crisis_percent(array $f): int
{
    return $f['held_at'] > 0 ? 100 : min(99, intdiv(100 * $f['done'], max(1, $f['need'])));
}

/** The map with a lamp on each front. */
function crisis_wall(array $c, array $fronts, int $now): string
{
    $over = $c['status'] !== 'on';
    $good = $fronts ? array_sum(array_map(crisis_percent(...), $fronts)) / 300 : 0;
    $out = "<div class='cr-wall'>" . crisis_map($c['what'], ['good' => $over ? 1.0 : $good, 'phase' => (int)$c['phase'], 'branch' => $c['branch'], 'ending' => $over ? $c['ending'] : '']);
    foreach ($over ? [] : crisis_phase($c['what'], (int)$c['phase'], $c['branch'])[2] as $i => $def) {
        $n = $i + 1;
        [$tone, $word] = crisis_stand($fronts[$n], crisis_gone($c, $now));
        $p = crisis_percent($fronts[$n]);
        $out .= "<a class='cr-pin s-{$tone}" . ($def[1] > 520 ? ' west' : '') . "' data-front='{$n}' href='#front-{$n}' style='left:" . round($def[1] / 8, 2) . '%;top:' . round($def[2] / 4.6, 2) . "%'><svg viewBox='0 0 40 40' aria-hidden='true'><circle cx='20' cy='20' r='17'/><circle class='cr-arc' cx='20' cy='20' r='17' pathLength='100' style='--v:{$p}'/></svg><b>{$n}</b><span>" . e($def[0]) . "<small><i data-is='word'>{$word}</i>, <i data-is='share'>{$p}%</i></small></span></a>";
    }
    return $out . '</div>';
}

/** The three steps, and which one this is. */
function crisis_steps(array $c): string
{
    $book = crisis_book()[$c['what']];
    $out = "<ol class='cr-steps'>";
    foreach ([1, 2, 3] as $p) {
        $now = $p === (int)$c['phase'];
        $title = $p === 3 && $c['branch'] === '' ? ($book['turn'] === 'vote' ? 'Whatever the city votes for' : 'Whatever people make of it') : ($p > (int)$c['phase'] ? 'Not yet' : crisis_phase($c['what'], $p, $c['branch'])[0]);
        $out .= '<li' . ($now ? " class='on' aria-current='step'" : ($p < (int)$c['phase'] ? " class='past'" : '')) . "><b>{$p}</b><span>" . e($title) . '</span></li>';
    }
    return $out . '</ol>';
}

/** The needle: how the whole city is doing against the clock. [angle, words]. */
function crisis_needle(array $c, array $fronts, int $now): array
{
    $off = array_sum(array_map(crisis_percent(...), $fronts)) / 300 - crisis_gone($c, $now);
    return [(int)round(max(-1, min(1, $off * 2.2)) * 78), $off > .12 ? 'The city is winning' : ($off > -.12 ? 'It could go either way' : 'The city is losing')];
}

function crisis_gauge(array $needle): string
{
    return "<div class='cr-gauge'><svg viewBox='0 0 120 68' aria-hidden='true'><path class='g1' d='M12 62A48 48 0 0135 20.700'/><path class='g2' d='M39.500 18.300A48 48 0 0180.500 18.300'/><path class='g3' d='M85 20.700A48 48 0 01108 62'/><path class='cr-hand' d='M57 62L60 20 63 62z' style='--a:{$needle[0]}deg'/><circle cx='60' cy='62' r='6'/></svg><p data-is='needle'>{$needle[1]}</p></div>";
}

/** One front on the switchboard: how it stands, what it is crying out for, and two jobs with two ways to do each. */
function crisis_switch(array $c, array $fronts, int $n, array $kit, array $ir, string $why, int $now): string
{
    $def = crisis_phase($c['what'], (int)$c['phase'], $c['branch'])[2][$n - 1];
    $f = $fronts[$n];
    $near = crisis_near($fronts);
    [$tone, $word] = crisis_stand($f, crisis_gone($c, $now));
    $p = crisis_percent($f);
    $held = $f['held_at'] > 0;
    $wants = $held ? null : crisis_wants($c, $n, $now);
    $out = "<section class='cr-front s-{$tone}' id='front-{$n}' data-front='{$n}'><header><b class='cr-no'>{$n}</b><div><h4>" . e($def[0]) . '</h4><p>' . e($def[3]) . "</p></div>
        <p class='cr-is'><b data-is='share'>{$p}%</b><small data-is='word'>{$word}</small></p></header>
        <div class='cr-bar' role='progressbar' aria-label='" . e($def[0]) . "' aria-valuemin='0' aria-valuemax='100' aria-valuenow='{$p}'><i style='--v:{$p}%'></i>" . ($held ? '' : "<s style='--t:" . round(100 * crisis_gone($c, $now), 1) . "%' title='where it ought to be by now'></s>") . '</div>';
    if ($held && $near > 0) {
        return $out . '</section>';
    }
    if ($wants !== null || ($n === $near && !$held && $f['done'] > 0)) {
        $out .= "<p class='cr-cry'>" . ($wants !== null ? e($wants['text']) . ' ' . MCC_CRISIS_KINDS[$wants['kind']][0] . ' are worth half as much again here until ' . date('H:i', $wants['until']) . '.' : '') . ($n === $near && $f['done'] > 0 ? ' This one is nearest to being held: any work here counts for a quarter more.' : '') . '</p>';
    }
    $times = ($n === $near && !$held ? MCC_CRISIS_NEAR : 1);
    foreach ([0, 1] as $j) {
        [$kind, $do] = $def[4 + $j];
        [$who, $bar, $icon] = MCC_CRISIS_KINDS[$kind];
        $wanted = $wants !== null && $wants['job'] === $j;
        $m = $times * ($wanted ? MCC_CRISIS_WANTED : 1);
        $cost = crisis_cost((int)$ir["max{$bar}"]);
        $short = (int)$ir[$bar] < $cost;
        $off = $why !== '' || $short ? ' disabled' : '';
        $about = array_sum(MCC_CRISIS_BOLD) / 2;
        $out .= "<div class='cr-job" . ($wanted ? ' wanted' : '') . "'>" . ui_icon($icon, 26) . '<div><b>' . e($do) . '</b><small>' . $who . ". <span" . ($short ? " class='bad'" : '') . ">{$cost} {$bar}" . ($short ? ", and you have {$ir[$bar]}" : '') . '</span>' . ($wanted ? " <i class='tag gold'>Wanted now</i>" : '') . "</small></div>
            <button name='go' value='{$n}.{$j}.steady'{$off}><span class='vh'>" . e($do) . ': </span>Steady<small>+' . (int)round(MCC_CRISIS_STEADY * $m) . "</small></button>
            <button name='go' value='{$n}.{$j}.bold'{$off}><span class='vh'>" . e($do) . ': </span>Bold, ' . crisis_chance($kit[$kind], $wanted) . '%<small>about +' . (int)round($about * $m) . '</small></button></div>';
    }
    return $out . '</section>';
}

/** The turning point: what it is, how it stands, and the ballot if there is one and you have not used it. */
function crisis_ask(array $c, array $fronts, array $mine): string
{
    $book = crisis_book()[$c['what']];
    [$q, $a, $a_text, $b, $b_text] = array_map(e(...), $book['ask']);
    $phase = (int)$c['phase'];
    $vote = $book['turn'] === 'vote';
    if ($phase === 1) {
        return "<section class='cr-turn'><h4>The turning point</h4><p>" . ($vote ? 'At the end of the second act the city votes on what to do. Anybody with ' . MCC_CRISIS_VOTE . ' effort has a vote.' : 'At the end of the second act it goes one of two ways, and nobody votes. It goes the way people work.') . '</p></section>';
    }
    if ($phase === 3) {
        return "<section class='cr-turn'><h4>" . ($vote ? 'The city voted' : 'The city chose') . '</h4><p><b>' . ($c['branch'] === 'b' ? $b : $a) . '.</b> ' . ($c['branch'] === 'b' ? $b_text : $a_text) . ' It might have been: ' . lcfirst($c['branch'] === 'b' ? $a : $b) . '.</p></section>';
    }
    $s = crisis_balance($c, $fronts);
    $say = fn (int $n, int $p): string => $vote ? number_format($n) . ' vote' . ($n === 1 ? '' : 's') : "{$p}% of the work";
    $out = "<section class='cr-turn big'><h4>" . ($vote ? 'The vote' : 'Which way it goes') . "</h4><p>{$q}</p><div class='cr-scale' aria-hidden='true'><i style='--v:{$s['share']}%'></i></div><div class='cr-sides'>";
    foreach (['a' => [$a, $a_text, $s['share']], 'b' => [$b, $b_text, 100 - $s['share']]] as $side => [$name, $text, $p]) {
        $out .= "<div class='side-{$side}'><b>{$name}</b><p>{$text}</p><small>" . $say($s[$side], $s['a'] + $s['b'] > 0 ? $p : 0) . '</small>'
            . ($vote ? ($mine['vote'] === $side ? "<p class='cr-voted'>" . ui_icon('check', 18) . ' Your vote</p>' : ($mine['vote'] === '' && $mine['effort'] >= MCC_CRISIS_VOTE ? "<button name='side' value='{$side}'>Vote for this</button>" : '')) : '<small>The ' . ($side === 'a' ? 'first' : 'second') . ' job at each front pulls this way.</small>') . '</div>';
    }
    $out .= '</div>' . ($vote && $mine['effort'] < MCC_CRISIS_VOTE ? "<p class='quiet'>You need " . MCC_CRISIS_VOTE . ' effort before you have a vote. One steady shift is enough.</p>' : '');
    return ($vote ? play_form('crisis.php', 'crisis_vote', $out, ['id' => $c['id']], 'cr-ballot') : $out) . '</section>';
}

/** What has been said, newest first. */
function crisis_log_html(int $id, int $limit = 9): string
{
    global $db;
    $out = "<ol class='cr-log'>";
    foreach ($db->all('SELECT `l`.*, `u`.`username` FROM `v4_crisis_log` AS `l` LEFT JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` WHERE `l`.`crisis` = ? ORDER BY `l`.`id` DESC LIMIT ' . $limit, [$id]) as $l) {
        $out .= "<li class='t-{$l['tone']}'>" . ui_icon(['good' => 'check', 'bad' => 'alert', 'turn' => 'megaphone'][$l['tone']] ?? 'chat', 18) . '<p>' . ($l['userid'] > 0 ? "<a href='viewuser.php?u={$l['userid']}'>" . ($l['username'] !== null ? e($l['username']) : 'Somebody') . '</a> ' : '') . ($l['tone'] === 'turn' ? '<b>' . implode('.</b> ', array_map(e(...), explode('. ', $l['text'], 2))) : e($l['text'])) . ($l['userid'] > 0 ? '.' : '') . ' <small>' . (($ago = notify_ago((int)$l['at'])) === 'just now' ? $ago : "{$ago} ago") . '</small></p></li>';
    }
    return $out . '</ol>';
}

/** What somebody mostly did: 'fight', 'drive'... or '' for nothing in particular. */
function crisis_trade(array $r): string
{
    $most = '';
    foreach (array_keys(MCC_CRISIS_KINDS) as $k) {
        $most = (int)$r[$k] > ($most === '' ? 0 : (int)$r[$most]) ? $k : $most;
    }
    return $most;
}

function crisis_role(string $kind): string
{
    return $kind === '' ? 'On watch' : ($kind === 'steal' ? 'Thief' : substr(MCC_CRISIS_KINDS[$kind][0], 0, -1));
}

/** Who has done what. */
function crisis_board(array $c, int $userid, array $mine, int $limit = 8): string
{
    global $db;
    $rows = $db->all('SELECT `h`.*, `u`.`username`, `g`.`gangID`, `g`.`gangNAME` FROM `v4_crisis_help` AS `h` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`userid` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0
                      WHERE `h`.`crisis` = ? ORDER BY `h`.`effort` DESC, `h`.`last_at` LIMIT ' . $limit, [$c['id']]);
    if (!$rows) {
        return "<p class='quiet'>Nobody has lifted a finger yet. Somebody has to be first.</p>";
    }
    $out = "<ol class='cr-board'>";
    $there = false;
    foreach ($rows as $i => $r) {
        $me = (int)$r['userid'] === $userid;
        $there = $there || $me;
        $kind = crisis_trade($r);
        $out .= '<li' . ($me ? " class='me'" : '') . '><b>' . ($i + 1) . '</b>' . art_face_img((int)$r['userid'], 40) . "<span><a href='viewuser.php?u={$r['userid']}'>" . e($r['username']) . '</a>' . ($me ? ' (you)' : '')
            . '<small>' . ui_icon($kind === '' ? 'eye' : MCC_CRISIS_KINDS[$kind][2], 14) . ' ' . crisis_role($kind) . ($r['gangID'] !== null ? ", {$r['gangNAME']}" : '') . '</small></span><em>' . number_format((int)$r['effort']) . '</em></li>';
    }
    $out .= '</ol>';
    if (!$there && $mine['effort'] > 0) {
        $out .= '<p>You are number <b>' . number_format(1 + (int)$db->value('SELECT COUNT(*) FROM `v4_crisis_help` WHERE `crisis` = ? AND `effort` > ?', [$c['id'], $mine['effort']])) . '</b> with ' . number_format((int)$mine['effort']) . ' effort.</p>';
    }
    return $out;
}

/** What there is to be paid, and what you have coming as things stand. */
function crisis_terms(array $mine, int $level): string
{
    $full = crisis_share(MCC_CRISIS_FULL, $level, 'a');
    $lost = crisis_share(MCC_CRISIS_FULL, $level, 'lost');
    $now = crisis_share((int)$mine['effort'], $level, 'a');
    return "<section class='cr-terms'><h4>What you get</h4><ul>
        <li><b>" . MCC_CRISIS_FULL . ' effort</b> is a whole share: ' . money_formatter($full['money']) . " and {$full['crystals']} crystals at your level if the city wins, " . money_formatter($lost['money']) . ' if it does not.</li>
        <li><b>' . MCC_CRISIS_REAL . ' effort</b> gets you ' . (int)(MCC_CRISIS_EVEN * 100) . '% of a share at once, all the crystals, and something to keep that says you were there.</li>
        <li><b>You have ' . number_format((int)$mine['effort']) . '</b>, worth ' . money_formatter($now['money']) . ($now['crystals'] ? " and {$now['crystals']} crystals" : '') . ' if it is won.</li></ul>
        <p class="quiet">Paid by itself when it is over. What you do elsewhere counts too, up to ' . MCC_CRISIS_OWN_DAY . ' effort a day: fights won, cars stolen, runs, crafting, cases, crimes.</p></section>';
}

/** What makes your bold work likelier to come off. */
function crisis_kit_html(array $kit): string
{
    $out = "<section class='cr-kit'><h4>What you bring</h4><p class='quiet'>Bold work comes off " . MCC_CRISIS_CHANCE[0] . ' times in a hundred. Everything you have here adds ' . MCC_CRISIS_CHANCE[1] . '.</p><ul>';
    foreach ($kit as $kind => $has) {
        $out .= '<li>' . ui_icon(MCC_CRISIS_KINDS[$kind][2], 20) . '<b>' . MCC_CRISIS_KINDS[$kind][3] . '</b><span>';
        foreach ($has as [$words, $yes, $href]) {
            $out .= $yes ? "<i class='has'>" . ui_icon('check', 14) . " {$words}</i>" : "<a href='{$href}'>{$words}</a>";
        }
        $out .= '</span></li>';
    }
    return $out . '</ul></section>';
}

/** The shelf of the ones before: what each left, and what you brought home if you were there. */
function crisis_before(int $userid, int $not = 0): string
{
    global $db;
    $rows = $db->all("SELECT `c`.`id`, `c`.`what`, `c`.`ending`, `c`.`closed_at`, `h`.`effort`, `h`.`fight`, `h`.`drive`, `h`.`run`, `h`.`build`, `h`.`think`, `h`.`steal`, `h`.`money`, (SELECT COUNT(*) FROM `v4_crisis_help` WHERE `crisis` = `c`.`id`) AS `n`
        FROM `v4_crises` AS `c` LEFT JOIN `v4_crisis_help` AS `h` ON `h`.`crisis` = `c`.`id` AND `h`.`userid` = ? WHERE `c`.`status` = 'over' AND `c`.`id` <> ? ORDER BY `c`.`id` DESC LIMIT 9", [$userid, $not]);
    if (!$rows) {
        return '';
    }
    $out = "<section class='cr-before'><h4>The ones before</h4><ul>";
    foreach ($rows as $r) {
        $book = crisis_book()[$r['what']] ?? null;
        if ($book === null) {
            continue;
        }
        $kept = (int)$r['effort'] >= MCC_CRISIS_REAL;
        $out .= '<li' . ($kept ? '' : " class='missed'") . '>' . crisis_keep_svg($r['what'], $r['ending'], 64) . '<div><b>' . e($book['name']) . '</b><p>' . e($book['ends'][$r['ending']][0] ?? '') . ', ' . date('j M Y', (int)$r['closed_at']) . '. ' . number_format((int)$r['n']) . ' helped.</p><small>'
            . ($kept ? e($book['keep'][0]) . '. ' . crisis_role(crisis_trade($r)) . ', ' . number_format((int)$r['effort']) . ' effort' : ((int)$r['effort'] > 0 ? 'You lent a hand' : 'You were not there')) . '.</small></div></li>';
    }
    return $out . '</ul></section>';
}

/** A player's keepsakes from the great events, for a profile or a shelf; '' if there are none. One query. */
function crisis_shelf(int $userid, int $limit = 9): string
{
    global $db;
    $out = '';
    foreach ($db->all("SELECT `h`.*, `c`.`what`, `c`.`ending`, `c`.`closed_at` FROM `v4_crisis_help` AS `h` INNER JOIN `v4_crises` AS `c` ON `c`.`id` = `h`.`crisis` WHERE `h`.`userid` = ? AND `h`.`effort` >= ? AND `c`.`status` = 'over' ORDER BY `c`.`id` DESC LIMIT " . max(1, min(30, $limit)), [$userid, MCC_CRISIS_REAL]) as $r) {
        $book = crisis_book()[$r['what']] ?? null;
        $out .= $book === null ? '' : "<li title='" . e("{$book['name']}, " . date('F Y', (int)$r['closed_at']) . '. ' . crisis_role(crisis_trade($r))) . "'>" . crisis_keep_svg($r['what'], $r['ending'], 56) . '<span>' . e($book['keep'][0]) . '</span></li>';
    }
    return $out === '' ? '' : "<ul class='cr-shelf'>{$out}</ul>";
}

/** On the home page: what is on, how it stands and what is left of your day, or that something is coming. No query when nothing is on, two when something is. */
function crisis_home(array $ir): string
{
    $now = time();
    $on = crisis_on();
    if ($on === null) {
        $next = crisis_coming();
        return $next === null || !$next['told'] ? '' : "<section class='hap' aria-label='A rumour'><div class='hap-next'>" . ui_icon('eye', 20) . '<p><b>Something is coming</b> <small>' . e($next['rumour']) . " <a href='crisis.php'>Fill the stores while there is time</a>.</small></p><p class='hap-clock'></p></div></section>";
    }
    [$title, , $defs] = crisis_phase($on['what'], $on['phase'], $on['branch']);
    $left = MCC_CRISIS_SHIFTS - (int)crisis_mine($on['id'], (int)$ir['userid'])['today'];
    $stand = [];
    foreach (crisis_fronts($on['id'], $on['phase']) as $n => $f) {
        $stand[] = e($defs[$n - 1][0]) . ' ' . ($f['held_at'] > 0 ? 'held' : crisis_percent($f) . '%');
    }
    return "<section class='hap on' aria-label='The crisis'><div class='hap-now'>" . ui_icon('alert', 34) . '<div><h4>' . e($on['book']['name']) . '</h4><p>' . e($title) . ". Every hand counts.</p><ul class='hap-rules'><li>" . implode(', ', $stand) . "</li></ul><p class='mw-go'><a class='btn' href='crisis.php'>" . ($left > 0 ? 'Lend a hand' : 'The control room') . '</a> <small>' . ($left > 0 ? "{$left} shift" . ($left === 1 ? '' : 's') . ' left today' : 'No shifts left today') . "</small></p></div><p class='hap-clock'><b>" . city_clock($on['ends'] - $now, true) . '</b><small>left</small></p></div></section>';
}

/** For the front page of the paper: the story, or what the last one left behind. No query. */
function crisis_paper(): string
{
    $on = crisis_on();
    if ($on !== null) {
        [$title, $text] = crisis_phase($on['what'], $on['phase'], $on['branch']);
        return "<section class='pp-lead pp-crisis'><h4>" . e($title) . '</h4><div>' . e($text) . " <a href='crisis.php'>What you can do</a></div></section>";
    }
    $s = crisis_scars()[0] ?? null;
    return $s === null ? '' : "<section class='pp-lead pp-crisis'><h4>" . e($s['title']) . '</h4><div>' . e(crisis_book()[$s['what']]['ends'][$s['ending']][1]) . " <a href='crisis.php'>What is left of it</a></div></section>";
}
