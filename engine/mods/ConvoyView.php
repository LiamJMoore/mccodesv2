<?php
declare(strict_types=1);

/**
 * LMCodes: the pieces of convoy.php. Every fact about a run that is not one's own comes from the board, from convoy_signs() or from a hold-up
 * one is in; nothing else about it is in the page.
 */
const MCC_CONVOY_PAINTS = ['#7A4B2E', '#3E5A4C', '#4B5A6B', '#7A2F2A', '#6E6544', '#55435F', '#2F5561', '#5F5E58'];

/** One token for every form on the page, and the same one for ten minutes: the page looks again by itself while somebody is filling something in. */
function convoy_token(): string
{
    $has = $_SESSION['csrf_convoy'] ?? null;
    return is_array($has) && $has['issued'] > time() - 600 ? $has['token'] : request_csrf_code('convoy');
}

function convoy_paint(string $name): string
{
    return MCC_CONVOY_PAINTS[crc32($name) % count(MCC_CONVOY_PAINTS)];
}

/** A clock that counts down by itself (js/play.js), and has the page look again when it is out. */
function convoy_left(int $seconds, bool $reload = false): string
{
    $s = max(0, $seconds);
    return "<time data-left='{$s}'" . ($reload ? ' data-reload' : '') . '>' . ($s >= 3600 ? intdiv($s, 3600) . ':' . sprintf('%02d', intdiv($s % 3600, 60)) : intdiv($s, 60)) . ':' . sprintf('%02d', $s % 60) . '</time>';
}

/** So many minutes, as somebody would say it. */
function convoy_span(int $seconds): string
{
    $m = max(1, (int)round($seconds / 60));
    return $m < 60 ? "{$m} minute" . ($m === 1 ? '' : 's') : intdiv($m, 60) . ' h' . ($m % 60 ? ' ' . ($m % 60) . ' min' : '');
}

function convoy_tabs_html(string $see): string
{
    $o = "<nav class='cv-tabs' aria-label='The night roads'>";
    foreach (['road' => ['convoy.php', 'The roads'], 'send' => ['convoy.php?see=send', 'Send a load'], 'yard' => ['convoy.php?see=yard', 'The yard']] as $k => [$href, $name]) {
        $o .= "<a href='{$href}'" . ($see === $k ? " aria-current='page'" : '') . ">{$name}</a>";
    }
    return $o . '</nav>';
}

/** Dots for a number from 1 to 5 or 6, with the number for whoever cannot see them. */
function convoy_pips(int $n, int $of, string $what): string
{
    $o = "<span class='cv-pips' role='img' aria-label='{$what}: {$n} of {$of}'>";
    for ($i = 1; $i <= $of; $i++) {
        $o .= '<i' . ($i <= $n ? " class='on'" : '') . '></i>';
    }
    return $o . '</span>';
}

/** Where people think the characters are: road => how many. */
function convoy_talk(): array
{
    $out = [];
    foreach (convoy_tonight() as $w) {
        foreach ($w['heard'] ? $w['says'] : [] as $road) {
            $out[$road] = ($out[$road] ?? 0) + 1;
        }
    }
    return $out;
}

function convoy_talk_html(array $me): string
{
    $o = '';
    foreach (convoy_tonight() as $k => $w) {
        if (!$w['heard']) {
            continue;
        }
        $x = convoy_words()['waiters'][$k];
        $met = $me['known'][$k] ?? null;
        $o .= '<li><b>' . e($x[0]) . '</b> is out, at ' . e(convoy_place($w['says'][0])) . ' or ' . e(convoy_place($w['says'][1])) . '. <span>' . e($met !== null ? $x[10] : $x[9])
            . ($met !== null ? ' You have met ' . ($met[0] === 1 ? 'once' : "{$met[0]} times") . '.' . ($met[1] % 2 === 1 ? ' Since you got the better of it, expect them on the other side of you.' : '') : '') . '</span></li>';
    }
    $ends = 21600 - (time() + (int)date('Z')) % 21600;
    return "<section class='cv-talk-list'><h4>What they say at Bette's</h4>" . ($o === '' ? '<p>Nobody has been seen out there tonight. That is not the same as nobody.</p>' : "<ul>{$o}</ul><p class='quiet'>What they say is true, and not all of it. The watch changes in " . convoy_span($ends) . '.</p>') . '</section>';
}

/** What the board says about a run: no more than anybody could see. */
function convoy_public(array $r, int $now): string
{
    $gone = $r['state'] !== 'plan' || $r['leaves'] <= $now;
    $o = $gone ? 'left ' . e(convoy_town($r['origin'])) . ' ' . convoy_span($now - $r['leaves']) . ' ago' : 'loading in ' . e(convoy_town($r['origin'])) . ', leaves at ' . date('H:i', $r['leaves']);
    if ($r['state'] === 'hold') {
        return $o . '. Somebody has stopped it';
    }
    if ($r['luck']['hit'] ?? 0) {
        return $o . '. It has been stopped once tonight, and nobody will bother again';
    }
    if (in_array('cafe', [...$r['plan']['way'], ...$r['plan']['decoy']], true)) {
        $o .= '. Bette has been asked to keep a pie warm';
    }
    if (($r['luck']['leak'] ?? 0) > 0 && isset($r['plan']['way'][$r['luck']['leak'] - 1])) {
        $o .= '. It was seen at ' . e(convoy_place($r['plan']['way'][$r['luck']['leak'] - 1]));
    }
    return $o;
}

/** Everybody else's lorries. */
function convoy_board_html(array $board, array $me, array $ir): string
{
    $now = time();
    $o = '';
    foreach ($board as $r) {
        $them = $r['slot'] !== null;
        $h = $them ? convoy_words()['hauliers'][$r['haulier']] : null;
        $ours = $r['gang'] > 0 && $r['gang'] === (int)$ir['gang'];
        $good = convoy_words()['goods'][$r['good']];
        $o .= "<li><span class='paint' style='background:" . ($them ? $h[1] : convoy_paint(convoy_sender($r))) . "' aria-hidden='true'></span><div><b>" . e(convoy_sender($r)) . '</b>' . ($them ? " <span class='run-by'>run by the game</span>" : '') . '<p>' . ucfirst($good[($r['slot'] ?? $r['id']) % count($good)]) . ', ' . convoy_public($r, $now) . '.</p></div>'
            . ($ours ? ($r['state'] === 'plan' && $r['share'] === 'gang' ? "<a class='btn ghost' href='convoy.php?r=" . convoy_key($r) . "'>Put money on it</a>" : "<span class='quiet'>Yours</span>")
                : ($r['luck']['hit'] ?? 0 || $r['state'] === 'hold' ? '' : "<a class='btn ghost' href='convoy.php?r=" . convoy_key($r) . "'>Look into it</a>")) . '</li>';
    }
    return "<section class='cv-board'><h4>Tonight's loads</h4><ul>{$o}</ul></section>";
}

/** The story of a run, for those who were on it. */
function convoy_story_html(array $r, int $most = 0): string
{
    $kinds = ['road' => 'map', 'ask' => 'eye', 'did' => 'clock', 'met' => 'alert', 'hold' => 'swords', 'end' => 'flag'];
    $lines = $most > 0 ? array_slice(array_reverse($r['story']), 0, $most) : $r['story'];
    $o = '';
    foreach ($lines as [$at, $kind, $text]) {
        $o .= "<li class='k-{$kind}'><time>" . date('H:i', $at) . '</time><p>' . e($text) . '</p></li>';
    }
    return $o === '' ? '' : "<ol class='cv-story'>{$o}</ol>";
}

/** A hold-up as one side saw it, moment by moment. */
function convoy_log_html(array $r, string $side, bool $last = false): string
{
    $s = $r['fight'];
    $by = [];
    foreach ($s['log'] as $l) {
        $t = convoy_told($l, $side, $r);
        if ($t !== '') {
            $by[$l[0]][] = e($t);
        }
    }
    if ($last && $by) {
        $by = array_slice($by, -2, null, true);
    }
    $o = '';
    foreach ($by as $n => $lines) {
        $o .= '<li>' . implode(' ', $lines) . '</li>';
    }
    return "<ol class='cv-log'>{$o}</ol>";
}

function convoy_buttons(array $moves, string $name): string
{
    $o = '';
    foreach ($moves as $k => [$label, $what]) {
        $o .= "<button class='cv-move' name='{$name}' value='{$k}'><b>" . e($label) . '</b>' . ($what !== '' ? '<small>' . e($what) . '</small>' : '') . '</button>';
    }
    return "<div class='cv-moves'>{$o}</div>";
}

/** A hold-up that is going on, for somebody who is in it. */
function convoy_hold_html(array $r, string $side, string $token): string
{
    $s = $r['fight'];
    $w = $r['waits'][$r['wait']];
    $left = max(0, $r['due'] - time());
    $cars = array_map(fn (array $c): array => ['sort' => $c['sort'], 'paint' => $r['slot'] !== null ? convoy_words()['hauliers'][$r['haulier']][1] : convoy_paint($c['name'])], $r['plan']['cars']);
    $said = $r["{$side}_move"];
    $moves = $side === 'c' ? convoy_moves_c($s) : convoy_moves_r($s);
    $what = ['stop' => ['They want you to stop', 'Here they come'], 'look' => ['They want to look inside', 'They have stopped. Which one?'], 'take' => ['They have found it', 'You have found it']][$s['k']][$side === 'c' ? 0 : 1];
    $o = "<section class='cv-hold' id='cv-hold' data-turn='{$s['turn']}'><div class='cv-pic'>" . convoy_hold_art(['fight' => $s, 'cars' => $cars, 'side' => $side, 'label' => 'Lorries stopped at ' . convoy_place($s['road'])]) . "</div>
        <div class='cv-hold-head'><h3>{$what}</h3><p>" . ucfirst(e(convoy_place($s['road']))) . ', ' . ($side === 'c' ? ($w['leader'] === 0 ? e(convoy_words()['waiters'][$w['waiter']][0]) . ' <span class=\'run-by\'>played by the game</span>' : 'and nobody has given a name') : e(convoy_sender($r)) . ($r['slot'] !== null ? " <span class='run-by'>played by the game</span>" : '')) . "</p></div>
        <dl class='cv-facts'><div><dt>Your nerve</dt><dd>" . convoy_pips(max(0, $side === 'c' ? $s['nc'] : $s['nr']), 6, 'Your nerve') . '</dd></div><div><dt>Theirs</dt><dd>' . convoy_pips(max(0, $side === 'c' ? $s['nr'] : $s['nc']), 6, 'Their nerve') . "</dd></div><div><dt>Somebody comes along</dt><dd>in {$s['clock']} turn" . ($s['clock'] === 1 ? '' : 's') . '</dd></div>'
        . '<div><dt>' . ($said !== '' ? 'They have' : 'You have') . '</dt><dd>' . convoy_left($left + 1, true) . '</dd></div></dl>' . convoy_log_html($r, $side, true);
    if ($said !== '') {
        return $o . "<p class='cv-said'><b>" . e($moves[$said][0] ?? 'It is said') . '.</b> Now it depends on them. You will both know at the same moment.</p></section>';
    }
    $dull = $side === 'c' ? convoy_think_c($s, $r['plan']['orders']) : convoy_think_r($s, $w['plan']);
    return $o . play_form('convoy.php', 'convoy', convoy_buttons($moves, 'move') . "<p class='quiet'>If nobody says anything it will be: " . e(lcfirst($moves[$dull][0] ?? 'nothing')) . '. That was the plan.</p>', ['do' => 'press', 'r' => convoy_key($r), 'turn' => $s['turn']], 'cv-press', $token) . '</section>';
}

/** Choices in a row, with a line under each. $list: value => [name, what it means] or name. */
function convoy_pick(string $name, string $legend, array $list, string $at, string $class = ''): string
{
    $o = '';
    foreach ($list as $v => $x) {
        [$label, $what] = is_array($x) ? $x + [1 => ''] : [$x, ''];
        $o .= "<label><input type='radio' name='{$name}' value='" . e((string)$v) . "'" . ((string)$v === $at ? ' checked' : '') . '><span><b>' . e($label) . '</b>' . ($what !== '' ? '<small>' . e($what) . '</small>' : '') . '</span></label>';
    }
    return "<fieldset class='cv-pick {$class}'><legend>{$legend}</legend><div>{$o}</div></fieldset>";
}

function convoy_select(string $name, string $label, array $list, string $at, string $more = ''): string
{
    $o = '';
    foreach ($list as $v => $x) {
        $o .= "<option value='" . e((string)$v) . "'" . ((string)$v === $at ? ' selected' : '') . '>' . e($x) . '</option>';
    }
    return "<label class='cv-sel'><span>{$label}</span><select name='{$name}'{$more}>{$o}</select></label>";
}

/** The standing orders of a run, as fields. */
function convoy_orders_html(array $at, bool $ask, int $cars): string
{
    $o = convoy_pick('stop', 'If somebody stops them', MCC_CONVOY_STOPS, $at['stop']) . convoy_pick('look', 'If somebody looks inside', MCC_CONVOY_LOOKS, $at['look']) . convoy_pick('take', 'If somebody finds it', MCC_CONVOY_TAKES, $at['take']);
    if ($cars < 2) {
        $o .= "<input type='hidden' name='lie' value='1'>";
    } else {
        $o .= convoy_pick('lie', 'If a driver is asked where it is, they point to', [1 => 'The first', 2 => 'The second', 3 => 'The third'], (string)$at['lie'], 'cv-row');
    }
    foreach (MCC_CONVOY_ORDERS as $k => [$name, $ways]) {
        $o .= convoy_pick($k, $name, $ways, $at[$k], 'cv-row');
    }
    return "<div class='cv-orders'>{$o}<label class='cv-check'><input type='checkbox' name='ask' value='1'" . ($ask ? ' checked' : '') . "><span><b>Ask me first</b><small>They wait a quarter of an hour for an answer on the road, and four minutes when somebody has a gun. Then they do as it says here. Without this they do so at once.</small></span></label></div>";
}

/** What the lorries of a run are and what is in them, for those aboard. */
function convoy_column_html(array $r): string
{
    $o = '';
    foreach ($r['plan']['cars'] as $i => $c) {
        $o .= "<li><svg viewBox='-4 -58 158 64' aria-hidden='true'>" . convoy_lorry_art(['sort' => $c['sort'], 'paint' => convoy_paint($c['name']), 'low' => $c['load'] > 0]) . '</svg><span><b>' . e($c['name']) . '</b>' . e($c['who']) . ' drives. ' . ($c['load'] > 0 ? "{$c['load']}% of the load" : 'Stones') . ($c['man'] ? ', and a man in the back' : '') . '</span></li>';
    }
    return "<ol class='cv-column'>{$o}</ol>";
}

/** Somebody's own run while it is going on. */
function convoy_run_html(array $r, int $userid, string $token, ?float $was): string
{
    $now = time();
    $w = convoy_where($r, $now);
    $lead = $r['leader'] === $userid;
    $key = convoy_key($r);
    $me = $r['crew'][$userid];
    $kept = array_sum(array_column($r['plan']['cars'], 'load'));
    $place = e(convoy_place($w['road']));
    $line = match ($r['state']) {
        'plan' => 'Leaves in ' . convoy_left($r['leaves'] - $now, true) . '.',
        'ask' => "Stopped near {$place}. They want to know what to do.",
        'hold' => "Stopped at {$place}, by people with guns.",
        default => $w['rolls'] ? ucfirst($w['part'] < .42 ? "on the way to {$place}" : ($w['part'] < .6 ? "at {$place}" : "past {$place}")) . '. ' . convoy_span($w['left']) . ' to go.' : "Standing still, near {$place}. " . convoy_span($w['left']) . ' to go.',
    };
    $miles = (int)round(convoy_minutes($r['plan']['way']) / 2 * max(0, $w['pos'] - ($was ?? $w['pos'])));
    $o = '<h3>' . e(convoy_town($r['origin'])) . ' to ' . e(convoy_town($r['dest'])) . "</h3><p class='cv-now'>{$line}</p>" . ($miles > 0 ? "<p class='cv-miles'>{$miles} mile" . ($miles === 1 ? '' : 's') . ' further on than when you last looked.</p>' : '');
    if ($r['state'] === 'ask') {
        $ev = $r['ev'];
        $h = convoy_happenings()[$ev['key']];
        $btn = [];
        foreach ($h['ways'] as $k => $label) {
            $btn[$k] = [$label, ''];
        }
        $o .= "<section class='cv-ask'><h4>" . e(convoy_fill($h['title'], $r, $ev['car'])) . '</h4><p>' . e(convoy_fill($h['say'], $r, $ev['car'])) . '</p><p><b>' . e(convoy_fill($h[$ev['v']]['tell'][$ev['tell']], $r, $ev['car'])) . '</b></p>'
            . play_form('convoy.php', 'convoy', convoy_buttons($btn, 'way') . "<p class='quiet'>Their orders are: " . e(lcfirst($h['ways'][$r['plan']['orders'][$h['order']]])) . '. They will do that in ' . convoy_left($r['due'] - $now + 1, true) . '.</p>', ['do' => 'answer', 'r' => $key, 'ev' => $ev['key']], '', $token) . '</section>';
    }
    $o .= "<dl class='cv-facts'><div><dt>Still aboard</dt><dd>{$kept}%</dd></div><div><dt>You put in</dt><dd>" . money_formatter($me['put'] + $me['costs']) . '</dd></div><div><dt>It fetches</dt><dd>' . $r['margin'] . '% more there</dd></div>' . ($r['luck']['late'] ? "<div><dt>Late</dt><dd>{$r['luck']['late']} min</dd></div>" : '') . '</dl>'
        . (($r['state'] === 'plan' && !$r['listed']) || !$r['listed'] ? "<p class='quiet'>Nobody has got wind of this one: it is not on the board, and only the characters could meet it.</p>" : '');
    $o .= convoy_column_html($r) . (count($r['crew']) > 1 ? '<p>With money on it: ' . implode(', ', array_map(fn (array $c): string => "<a href='viewuser.php?u={$c['userid']}'>" . e($c['username']) . '</a>', $r['crew'])) . '.</p>' : '');
    $o .= convoy_story_html($r, 6);
    if ($lead && in_array($r['state'], ['plan', 'road', 'ask'], true)) {
        $o .= "<details class='cv-more'><summary>Their orders</summary>" . play_form('convoy.php', 'convoy', convoy_orders_html($r['plan']['orders'], (bool)$r['plan']['ask'], count($r['plan']['cars'])) . "<button class='btn'>Send word to them</button>", ['do' => 'orders', 'r' => $key], '', $token) . '</details>';
    }
    if ($r['state'] === 'plan') {
        $o .= play_form('convoy.php', 'convoy', "<button class='btn ghost'>" . ($lead ? 'Call it off' : 'Take your money off it') . "</button><p class='quiet'>Until it leaves you get all of your money back, and half the energy.</p>", ['do' => 'unload', 'r' => $key], '', $token);
    }
    return $o;
}

/** The plan of a party, as fields. $road false when it is fixed already. */
function convoy_party_html(array $at, array $r, bool $road, array $signs): string
{
    $tricks = array_map(fn (array $t): array => [$t[0], $t[2]], MCC_CONVOY_TRICKS);
    $o = '';
    if ($road) {
        $list = [];
        foreach (MCC_CONVOY_ROADS as $k => $x) {
            $ends = e(convoy_town($x['ends'][0])) . ' to ' . e(convoy_town($x['ends'][1]));
            $known = isset($signs["watch_{$k}"]) ? (str_starts_with($signs["watch_{$k}"], 'Yes') ? ' They know this road.' : ' They have no business here.') : '';
            $list[] = "<label data-roads='{$k}'><input type='radio' name='road' value='{$k}' required><span><b>" . e(ucfirst($x['name'])) . "</b><small>{$ends}. " . e($x['line']) . $known . '</small></span></label>';
        }
        $o = "<fieldset class='cv-pick cv-where'><legend>Where will you be?</legend><div>" . implode('', $list) . '</div></fieldset>';
    }
    return $o . convoy_pick('trick', 'How will you stop them?', $tricks, $at['trick']) . convoy_pick('post', 'Where do the rest of you stand?', MCC_CONVOY_POSTS, $at['post'], 'cv-row')
        . convoy_pick('cut', 'If there is more than one, stop', [1 => ['The first', 'And so all of them'], 2 => ['The second', 'The first goes by'], 3 => ['The third', 'The first two go by']], (string)$at['cut'], 'cv-row')
        . convoy_pick('read', 'Which do you open?', MCC_CONVOY_READS, $at['read'], 'cv-row') . convoy_pick('end', 'And when you have found it?', MCC_CONVOY_ENDS, $at['end'], 'cv-row');
}

const MCC_CONVOY_PARTY_AT = ['trick' => 'tree', 'post' => 'ahead', 'cut' => 1, 'read' => 'low', 'end' => 'bag'];

/** Somebody else's run: what can be found out about it, and a hedge to lie behind. */
function convoy_target_html(array $r, array $ir, array $me, array $signs, string $token): string
{
    $now = time();
    $key = convoy_key($r);
    $them = $r['slot'] !== null;
    $level = (int)$ir['level'];
    $good = convoy_words()['goods'][$r['good']];
    $o = "<p class='back'><a href='convoy.php'>All the roads</a></p><h3>" . e(convoy_sender($r)) . '</h3>' . ($them ? "<p><span class='run-by'>run by the game</span> " . e(convoy_words()['hauliers'][$r['haulier']][9]) . '</p>' : '')
        . "<p class='cv-now'>" . ucfirst($good[($r['slot'] ?? $r['id']) % count($good)]) . ', ' . convoy_public($r, $now) . '.</p>';
    if (in_array($r['state'], ['done', 'off'], true) || ($r['luck']['hit'] ?? 0) || !$r['listed']) {
        return $o . '<p>There is nothing to be done about that one any more.</p>';
    }
    if ($them && isset($me['known'][$r['haulier']]) && $me['known'][$r['haulier']][0] > 0) {
        $o .= '<p>' . e(convoy_words()['hauliers'][$r['haulier']][10]) . ' ' . e(convoy_words()['hauliers'][$r['haulier']][11]) . '</p>';
    }
    $facts = '';
    foreach ($signs as $what => $said) {
        $facts .= '<li>' . e($said) . '</li>';
    }
    $asked = count(array_diff_key($signs, ['spy' => 1]));
    $o .= "<section class='cv-signs'><h4>What you know</h4>" . ($facts === '' ? '<p>The town it leaves from, and what is in it. The rest has to be found out.</p>' : "<ul>{$facts}</ul>");
    if ($level >= MCC_CONVOY_LEVEL && $asked < MCC_CONVOY_SIGNS) {
        $btn = '';
        foreach (MCC_CONVOY_SIGN as $k => [$name]) {
            if (!isset($signs[$k])) {
                $btn .= "<button class='btn ghost' name='what' value='{$k}'>{$name}</button>";
            }
        }
        $watch = [];
        foreach (MCC_CONVOY_ROADS as $k => $x) {
            if (!isset($signs["watch_{$k}"])) {
                $watch["watch_{$k}"] = ucfirst($x['name']);
            }
        }
        $left = MCC_CONVOY_SIGNS - $asked;
        $o .= '<p>You can ask ' . ($left === 1 ? 'one more thing' : "{$left} " . ($asked ? 'more ' : '') . 'things') . ' before they hear that somebody is asking. All of it will be true.</p>'
            . play_form('convoy.php', 'convoy', "<div class='cv-asks'>{$btn}</div><p class='quiet'>At Bette's, " . money_formatter(max(10, intdiv(convoy_haul($level) * MCC_CONVOY_TELL, 100))) . ' each.</p>', ['do' => 'ask', 'r' => $key], '', $token)
            . play_form('convoy.php', 'convoy', convoy_select('what', 'Or sit by a road for an afternoon', $watch, '') . "<button class='btn ghost'>Watch it</button><p class='quiet'>" . max(1, intdiv((int)$ir['maxenergy'] * MCC_CONVOY_LOOK, 100)) . ' energy. It tells you whether they mean to use it.</p>', ['do' => 'ask', 'r' => $key], 'cv-inline', $token);
    }
    $spy = $r['gang'] > 0 && !isset($signs['spy']) ? spy_live((int)$ir['userid']) : null;
    if ($spy !== null && (int)$spy['target'] === $r['gang']) {
        $o .= play_form('convoy.php', 'convoy', "<button class='btn ghost' name='what' value='spy'>Look at the wall of their yard</button><p class='quiet'>You are in that gang under another name. It leaves a trace.</p>", ['do' => 'ask', 'r' => $key], '', $token);
    }
    $o .= '</section>';
    foreach ($r['waits'] as $w) {
        if ($w['state'] === 'wait' && $w['share'] === 'gang' && $w['gang'] > 0 && $w['gang'] === (int)$ir['gang'] && count($w['crew']) < MCC_CONVOY_PARTY) {
            $o .= '<section><h4>Your own people are waiting for this</h4><p>' . e($w['crew'][$w['leader']]['username'] ?? 'Somebody') . ' is at ' . e(convoy_place($w['road'])) . '. A second pair of hands makes everybody braver, and the shares smaller.</p>' . play_form('convoy.php', 'convoy', "<button class='btn'>Go and lie down beside them</button>", ['do' => 'waitjoin', 'r' => $key, 'wait' => $w['id']], '', $token) . '</section>';
        }
    }
    if ($level < MCC_CONVOY_LEVEL) {
        return $o . '<p>At level ' . MCC_CONVOY_LEVEL . ' you can wait for it by the road.</p>';
    }
    if ($me['free_at'] > $now || $me['run'] || $me['wait']) {
        return $o . "<p class='quiet'>" . ($me['run'] || $me['wait'] ? 'You have something on tonight already.' : 'You have had your night on the road. You are fit for another at ' . date('H:i', $me['free_at']) . '.') . '</p>';
    }
    $brave = max(1, intdiv((int)$ir['maxbrave'] * MCC_CONVOY_BRAVE, 100));
    return $o . '<section><h4>Wait for it</h4>' . play_form('convoy.php', 'convoy', convoy_party_html(MCC_CONVOY_PARTY_AT, $r, true, $signs)
        . ((int)$ir['gang'] > 0 ? "<label class='cv-check'><input type='checkbox' name='share' value='gang'><span><b>Two of your gang may join you</b><small>More nerve between you, and a smaller share each.</small></span></label>" : '')
        . "<p class='on'><button class='btn big'>Go and lie down</button></p><p class='quiet'>It takes {$brave} brave. The whole load would be worth " . ($r['crew'] ? 'half of what they paid for it, and never more than ' : '') . money_formatter(convoy_haul($level)) . ' to you. If they go another way you have half the brave back, and wet knees.</p>', ['do' => 'wait', 'r' => $key], 'cv-plan', $token) . '</section>';
}

/** Lying behind a hedge. */
function convoy_waiting_html(array $r, array $w, int $userid, array $signs, string $token): string
{
    $now = time();
    $key = convoy_key($r);
    $lead = $w['leader'] === $userid;
    $p = $w['plan'];
    $line = MCC_CONVOY_ROADS[$w['road']];
    $o = '<h3>' . ucfirst(e(convoy_place($w['road']))) . "</h3><p class='cv-now'>You are lying in the wet, waiting for " . e(convoy_sender($r)) . ', who ' . convoy_public($r, $now) . '.</p><p>' . e($line['line']) . '</p>';
    $o .= "<ul class='cv-planned'><li><b>" . e(MCC_CONVOY_TRICKS[$p['trick']][0]) . '</b>, and the rest of you stand ' . ($p['post'] === 'ahead' ? 'ahead of them' : 'behind them') . '.</li><li>Stop the ' . convoy_nth($p['cut']) . '. Then: ' . e(lcfirst(MCC_CONVOY_READS[$p['read']])) . '. Then: ' . e(lcfirst(MCC_CONVOY_ENDS[$p['end']])) . '.</li></ul>';
    if (count($w['crew']) > 1) {
        $o .= '<p>With you: ' . implode(', ', array_map(fn (array $c): string => e($c['username']), array_diff_key($w['crew'], [$userid => 1]))) . '.</p>';
    }
    if ($signs) {
        $o .= "<section class='cv-signs'><h4>What you know</h4><ul>" . implode('', array_map(fn (string $s): string => '<li>' . e($s) . '</li>', $signs)) . '</ul></section>';
    }
    $o .= "<p class='quiet'>If they come, you will be told, and have four minutes to be there yourself. If you are not, it goes as you planned it.</p>";
    if ($lead) {
        $o .= "<details class='cv-more'><summary>Change the plan</summary>" . play_form('convoy.php', 'convoy', convoy_party_html($p, $r, false, $signs) . "<button class='btn'>Whisper it to the others</button>", ['do' => 'waitplan', 'r' => $key], 'cv-plan', $token) . '</details>';
    }
    return $o . play_form('convoy.php', 'convoy', "<button class='btn ghost'>Get up and go home</button>", ['do' => 'waitleave', 'r' => $key], '', $token);
}

/** The first page of sending something: from where to where, and what. */
function convoy_choose_html(array $ir, int $from, int $to, string $good): string
{
    $towns = array_map(fn (array $t): string => $t['name'], convoy_towns());
    $goods = [];
    foreach (array_keys(convoy_words()['goods']) as $g) {
        $goods[$g] = MCC_MARKET_GOODS[$g]['name'];
    }
    $all = [];
    foreach ($goods as $g => $_) {
        foreach ($towns as $a => $_) {
            foreach ($towns as $b => $_) {
                if ($a !== $b) {
                    $all["{$a}|{$b}|{$g}"] = convoy_margin($a, $b, convoy_price($g, $a), convoy_price($g, $b, true)) * 100 - convoy_minutes(convoy_ways($a, $b)[0]);
                }
            }
        }
    }
    arsort($all);
    $o = '';
    $seen = [];
    foreach ($all as $k => $_) {
        [$a, $b, $g] = explode('|', (string)$k);
        if (isset($seen[$g]) || isset($seen["{$a}|{$b}"])) {
            continue;
        }
        $seen[$g] = $seen["{$a}|{$b}"] = 1;
        $o .= "<li><a href='convoy.php?see=send&amp;from={$a}&amp;to={$b}&amp;good={$g}'><b>{$goods[$g]}</b> " . e($towns[(int)$a]) . ' to ' . e($towns[(int)$b]) . '<small>' . convoy_margin((int)$a, (int)$b, convoy_price($g, (int)$a), convoy_price($g, (int)$b, true)) . '% more there, ' . convoy_span(convoy_minutes(convoy_ways((int)$a, (int)$b)[0]) * 60) . ' by the quickest way</small></a></li>';
        if (count($seen) >= 8) {
            break;
        }
    }
    return "<h3>Send a load</h3><p>Buy it where it is cheap and have it driven in the dark to where it is not. You do not have to be there, or go with it.</p><form action='convoy.php' method='get' class='cv-first'><input type='hidden' name='see' value='send'>" . convoy_select('from', 'From', $towns, (string)$from) . convoy_select('to', 'To', $towns, (string)$to) . convoy_select('good', 'A load of', $goods, $good)
        . "<button class='btn'>Look at the ways</button></form><h4>Worth driving tonight</h4><ul class='cv-worth'>{$o}</ul>";
}

/** The second: which way, in what, and what if. */
function convoy_send_html(array $ir, array $me, string $yard, int $from, int $to, string $good, array $have, string $token, array $was = []): string
{
    $now = time();
    $level = (int)$ir['level'];
    $ways = convoy_ways($from, $to);
    $goods = convoy_words()['goods'][$good];
    $margin = convoy_margin($from, $to, convoy_price($good, $from), convoy_price($good, $to, true));
    $talk = convoy_talk();
    $list = '';
    foreach ($ways as $i => $way) {
        $names = array_map(fn (string $r): string => convoy_place($r), $way);
        $risk = array_values(array_filter($way, fn (string $r): bool => isset($talk[$r])));
        $list .= "<label data-roads='" . implode(',', $way) . "'><input type='radio' name='way' value='{$i}'" . ($i === (int)($was['way'] ?? 0) ? ' checked' : '') . '><span><b>By ' . e(implode(', then ', $names)) . '</b><small>' . convoy_span(convoy_minutes($way) * 60) . '. ' . e(count($way) === 1 ? MCC_CONVOY_ROADS[$way[0]]['line'] . ' ' . MCC_CONVOY_ROADS[$way[0]]['for'] . ' ' . MCC_CONVOY_ROADS[$way[0]]['against'] : implode(' ', array_map(fn (string $r): string => MCC_CONVOY_ROADS[$r]['against'], $way)))
            . ($risk ? ' <em>Somebody may be out at ' . e(implode(' and ', array_map(fn (string $r): string => convoy_place($r), $risk))) . '.</em>' : '') . '</small></span></label>';
    }
    $o = "<p class='back'><a href='convoy.php?see=send&amp;from={$from}&amp;to={$to}&amp;good={$good}&amp;again=1'>Something else</a></p><h3>" . ucfirst($goods[($from + $to) % count($goods)]) . ', ' . e(convoy_town($from)) . ' to ' . e(convoy_town($to)) . "</h3><p class='cv-now'>It fetches {$margin}% more there than it costs here.</p>";
    if ((int)$ir['gang'] > 0) {
        $o .= "<p class='cv-yards'>" . ($yard === 'gang' ? "Out of your gang's yard. <a href='convoy.php?see=send&amp;from={$from}&amp;to={$to}&amp;good={$good}&amp;yard=own'>Use your own van</a>" : "Your own van. <a href='convoy.php?see=send&amp;from={$from}&amp;to={$to}&amp;good={$good}&amp;yard=gang'>Use the gang's lorries</a>") . '</p>';
    }
    $lorries = $drivers = [0 => 'Nothing'];
    foreach ($have['lorries'] as $id => $l) {
        if ($l['run'] === 0 && $l['out_until'] <= $now && $l['sound'] >= MCC_CONVOY_WORN) {
            $lorries[$id] = $l['name'] . ', ' . strtolower(MCC_CONVOY_SORTS[$l['sort']][0]) . ', ' . $l['sound'] . '% sound';
        }
    }
    $drivers[0] = 'Nobody';
    foreach ($have['drivers'] as $id => $d) {
        if ($d['run'] === 0 && $d['out_until'] <= $now) {
            $drivers[$id] = $d['name'] . ', road ' . $d['road'] . ', nerve ' . $d['nerve'];
        }
    }
    if (count($lorries) < 2 || count($drivers) < 2) {
        return $o . "<p>There is nothing in the yard that could go tonight. <a href='convoy.php?see=yard&amp;yard={$yard}'>Go and look</a>.</p>";
    }
    $rows = '';
    $n = min(3, count($lorries) - 1, count($drivers) - 1);
    [$lk, $dk] = [array_keys($lorries), array_keys($drivers)];
    foreach (range(1, $n) as $i) {
        $name = ['', 'In front', 'Second', 'Third'][$i];
        $rows .= "<fieldset class='cv-car-row'><legend>{$name}</legend>" . convoy_select("lorry[{$i}]", 'Lorry', $i === 1 ? array_slice($lorries, 1, null, true) : $lorries, (string)($i === 1 ? $lk[1] : 0)) . convoy_select("driver[{$i}]", 'Driver', $drivers, (string)($dk[$i] ?? 0))
            . convoy_select("load[{$i}]", 'Under the sheet', ['goods' => 'Goods', 'stones' => 'Stones'], 'goods') . "<label class='cv-check'><input type='radio' name='man' value='{$i}'><span>A man in the back</span></label></fieldset>";
    }
    $rows .= "<label class='cv-check'><input type='radio' name='man' value='0' checked><span>Nobody rides in the back of any</span></label>";
    $c = MCC_CONVOY_COSTS;
    $put = [convoy_put($level, 'full'), convoy_put($level, 'half')];
    $pc = fn (int $p): string => money_formatter(intdiv($put[0] * $p, 100));
    $decoys = ['' => 'No'];
    foreach ($ways as $i => $way) {
        $decoys[(string)$i] = 'By ' . implode(', ', array_map(fn (string $r): string => convoy_place($r), $way));
    }
    $energy = max(1, intdiv((int)$ir['maxenergy'] * MCC_CONVOY_ENERGY, 100));
    $form = "<fieldset class='cv-pick cv-where'><legend>Which way?</legend><div>{$list}</div></fieldset><h4>In what, and with whom</h4><div class='cv-cars'>{$rows}</div>"
        . "<h4>What else</h4><div class='cv-extras'><label class='cv-check'><input type='checkbox' name='ahead' value='1'><span><b>Somebody rides ahead</b><small>" . $pc($c['ahead']) . '. Sees some of them in time, and gives a lorry room to turn round.</small></span></label>'
        . "<label class='cv-check'><input type='checkbox' name='insured' value='1'><span><b>Insure it, with somebody who does not ask</b><small>" . $pc($c['insured']) . '. Pays ' . MCC_CONVOY_COVER . '% of whatever is lost.</small></span></label>'
        . (count($ways) > 1 ? convoy_select('decoy', 'An empty one by another road, ' . $pc($c['decoy']), $decoys, '') : '') . "</div><p class='quiet'>A man in the back is " . $pc($c['man']) . ', and each lorry full of stones ' . $pc($c['stones']) . '.</p>'
        . "<details class='cv-more'><summary>What they are to do without you</summary>" . convoy_orders_html(['stop' => 'brake', 'look' => 'calm', 'take' => 'keys', 'lie' => 1, 'law' => 'papers', 'strangers' => 'pass', 'trouble' => 'careful'], true, $n) . '</details>'
        . convoy_pick('size', 'Your share of the load', ['full' => ['A whole share', money_formatter($put[0]) . ', and what the extras cost'], 'half' => ['Half of one', money_formatter($put[1]) . ', and half of what the extras cost']], 'full', 'cv-row')
        . convoy_pick('delay', 'When does it leave?', MCC_CONVOY_WAITS, '3600', 'cv-row')
        . ($yard === 'gang' ? "<label class='cv-check'><input type='checkbox' name='share' value='gang' checked><span><b>The gang may put money on it</b><small>One share for a van, two for a lorry, three for a heavy one, four in all. The vault gets " . MCC_CONVOY_VAULT . '% of what it earns.</small></span></label>' : '')
        . "<p class='on'><button class='btn big'>Load up</button></p><p class='quiet'>It takes {$energy} energy. You can lose what you put in, and nothing more than that. " . ($me['runs'] === 0 ? 'Nobody will hear about your first one, so nobody but the characters can wait for it.' : 'It will be on the board, with the town it leaves from and what is in it.') . '</p>';
    return $o . play_form('convoy.php', 'convoy', $form, ['do' => 'send', 'yard' => $yard, 'from' => $from, 'to' => $to, 'good' => $good], 'cv-plan', $token);
}

/** The yard: lorries, and who drives them. */
function convoy_yard_html(array $ir, string $yard, array $have, string $token): string
{
    $now = time();
    $gang = $yard === 'gang';
    [$g, $owner] = convoy_yard_of($yard, (int)$ir['gang'], (int)$ir['userid']);
    $o = '<h3>' . ($gang ? "Your gang's yard" : 'Your own yard') . '</h3>' . ((int)$ir['gang'] > 0 ? '<p>' . ($gang ? "Everybody in the gang can mend, and put money on a run. <a href='convoy.php?see=yard&amp;yard=own'>Your own van</a> is round the corner." : "<a href='convoy.php?see=yard&amp;yard=gang'>The gang's lorries</a> are up the road.") . '</p>' : '');
    $o .= "<ul class='cv-lorries'>";
    foreach ($have['lorries'] as $id => $l) {
        [$sort, $holds] = MCC_CONVOY_SORTS[$l['sort']];
        $where = $l['run'] > 0 ? 'On the road.' : ($l['out_until'] > $now ? 'Being fetched home. Back in ' . convoy_span($l['out_until'] - $now) . '.' : ($l['sound'] < MCC_CONVOY_WORN ? 'It will not start.' : 'In the yard.'));
        $tale = '';
        foreach (array_slice($l['tale'], 0, 3) as [$at, $line]) {
            $tale .= '<li><time>' . date('j M', $at) . '</time> ' . e($line) . '</li>';
        }
        $o .= "<li><svg viewBox='-6 -60 162 68' aria-hidden='true'>" . convoy_lorry_art(['sort' => $l['sort'], 'paint' => convoy_paint($l['name']), 'lamps' => $l['run'] > 0]) . "<path d='M-6 1H156' stroke='#3B3A3C' stroke-width='2'/></svg><div><h4>" . e($l['name']) . "</h4><p>{$sort}, holds " . ($holds === 1 ? 'one share' : "{$holds} shares") . '. ' . number_format($l['miles']) . " miles. {$where}</p><p class='cv-sound'><span role='img' aria-label='{$l['sound']}% sound' style='--p:{$l['sound']}'></span>{$l['sound']}% sound"
            . ($l['stopped'] > 0 ? ', stopped ' . ($l['stopped'] === 1 ? 'once' : "{$l['stopped']} times") . ' on ' . max($l['runs'], 1) . ' run' . ($l['runs'] > 1 ? 's' : '') : '') . '</p>' . ($tale !== '' ? "<ul class='cv-tale'>{$tale}</ul>" : '')
            . ($l['sound'] < 100 && $l['run'] === 0 && $l['out_until'] <= $now ? play_form('convoy.php', 'convoy', "<button class='btn ghost'>Put it right, " . money_formatter(convoy_mend_cost($l)) . '</button>', ['do' => 'mend', 'yard' => $yard, 'id' => $id], '', $token) : '') . '</div></li>';
    }
    $o .= '</ul>';
    if (count($have['lorries']) < MCC_CONVOY_YARD[$yard][0]) {
        $buy = '';
        foreach (MCC_CONVOY_SORTS as $k => [$name, , $price, , $what]) {
            $buy .= "<button class='cv-move' name='sort' value='{$k}'><b>{$name}, " . money_formatter($price) . '</b><small>' . e($what) . '</small></button>';
        }
        $o .= "<details class='cv-more'><summary>Buy another</summary>" . play_form('convoy.php', 'convoy', "<div class='cv-moves'>{$buy}</div>" . ($gang ? "<p class='quiet'>Out of the vault, by somebody whose rank covers that.</p>" : ''), ['do' => 'buy', 'yard' => $yard], '', $token) . '</details>';
    }
    $o .= "<h3>Who drives</h3><ul class='cv-drivers'>";
    foreach ($have['drivers'] as $id => $d) {
        $t = convoy_words()['tempers'][$d['temper']];
        $tale = '';
        foreach (array_slice($d['tale'], 0, 4) as [$at, $line]) {
            $tale .= '<li><time>' . date('j M', $at) . '</time> ' . e($line) . '</li>';
        }
        $o .= '<li><div><h4>' . e($d['name']) . '</h4><p>' . e($t[1]) . ' <b>' . e($t[0]) . '.</b> ' . e($t[2]) . "</p><dl class='cv-facts'><div><dt>Road</dt><dd>" . convoy_pips($d['road'], 5, 'Road') . '</dd></div><div><dt>Nerve</dt><dd>' . convoy_pips($d['nerve'], 5, 'Nerve') . "</dd></div><div><dt>Runs</dt><dd>{$d['runs']}</dd></div></dl>"
            . '<p>' . ($d['run'] > 0 ? 'On the road.' : ($d['out_until'] > $now ? 'In bed for another ' . convoy_span($d['out_until'] - $now) . '.' : 'By the stove.')) . '</p></div><div>' . ($tale !== '' ? "<ul class='cv-tale'>{$tale}</ul>" : '') . (count($have['drivers']) > 1 && $d['run'] === 0 ? play_form('convoy.php', 'convoy', "<button class='btn ghost'>Let " . e(explode(' ', $d['name'])[0]) . ' go</button>', ['do' => 'sack', 'yard' => $yard, 'id' => $id], '', $token) : '') . '</div></li>';
    }
    $o .= '</ul>';
    if (count($have['drivers']) < MCC_CONVOY_YARD[$yard][1]) {
        $ask = '';
        foreach (convoy_asking($g, $owner) as $i => $d) {
            if (in_array($d['name'], array_column($have['drivers'], 'name'), true)) {
                continue;
            }
            $t = convoy_words()['tempers'][$d['temper']];
            $ask .= "<button class='cv-move' name='which' value='{$i}'><b>" . e($d['name']) . '</b><small>' . e($t[1]) . ' ' . e($t[0]) . ". Road {$d['road']}, nerve {$d['nerve']}.</small></button>";
        }
        $o .= '<h4>Asking for work today</h4>' . play_form('convoy.php', 'convoy', "<div class='cv-moves'>{$ask}</div><p class='quiet'>They are paid out of the load. Everybody learns the road by driving it, and nerve by needing it.</p>", ['do' => 'hire', 'yard' => $yard], '', $token);
    }
    return $o;
}

/** Nights that are over. */
function convoy_past_html(array $past, int $userid): string
{
    $o = '';
    foreach ($past as $r) {
        [$side, $w] = convoy_side($r, $userid);
        $c = $side === 'c' ? $r['crew'][$userid] : ($w['crew'][$userid] ?? null);
        if ($c === null) {
            continue;
        }
        $what = $side === 'c' ? e(convoy_called($r)) . ', ' . ($r['result']['kept'] ?? 100) . '% of it' : ucfirst(e(convoy_place($w['road']))) . (($w['result']['over'] ?? '') === 'vain' || ($w['result']['over'] ?? '') === 'decoy' ? ', in vain' : ', ' . ($w['result']['pct'] ?? 0) . '% of a load');
        $o .= "<li><a href='convoy.php?r=" . convoy_key($r) . "'><time>" . date('j M', $r['ended'] ?: $r['leaves']) . "</time><span>{$what}</span><b>" . ($c['paid'] < 0 ? '&minus;' . money_formatter(-$c['paid']) : money_formatter($c['paid'])) . '</b></a></li>';
    }
    return $o === '' ? '' : "<section class='cv-past'><h4>Your nights so far</h4><ul>{$o}</ul></section>";
}

/** A night that is over, for somebody who was there. */
function convoy_over_html(array $r, int $userid): string
{
    [$side, $w] = convoy_side($r, $userid);
    if ($side === 'r') {
        $over = $w['result']['over'] ?? '';
        $o = '<h3>' . ucfirst(e(convoy_place($w['road']))) . "</h3><p class='cv-now'>" . match (true) {
            $over === 'vain' => 'You lay there until it got light. They went by ' . e(implode(', ', array_map(fn (string $x): string => convoy_place($x), $r['plan']['way']))) . '.',
            $over === 'decoy' => 'The one that came by was empty. The real ones went by ' . e(implode(', ', array_map(fn (string $x): string => convoy_place($x), $r['plan']['way']))) . '.',
            default => ($w['result']['pct'] ?? 0) > 0 ? "You had {$w['result']['pct']}% of it, worth " . money_formatter($w['crew'][$userid]['paid']) . ' to you.' : 'You went home with nothing.',
        } . ($w['named'] ? ' Somebody knew your face.' : '') . '</p>';
        return $o . ($w['id'] === $r['wait'] ? convoy_log_html($r, 'r') . '<h4>What was in what</h4>' . convoy_column_html(['plan' => ['cars' => array_map(fn (array $c, int $i): array => ['load' => $r['fight']['cars'][$i]['load'], 'man' => 0] + $c, $r['plan']['cars'], array_keys($r['plan']['cars']))] + $r['plan']] + $r) . "<p class='quiet'>That is what was left in them when you had gone.</p>" : '');
    }
    $p = $r['result']['players'][$userid] ?? null;
    $kept = $r['result']['kept'] ?? 0;
    $o = '<h3>' . e(convoy_town($r['origin'])) . ' to ' . e(convoy_town($r['dest'])) . "</h3><p class='cv-now'>" . ($kept === 100 ? 'All of it arrived.' : "{$kept}% of it arrived.") . '</p>';
    if ($p !== null) {
        $o .= "<dl class='cv-bill'><div><dt>Sold for</dt><dd>" . money_formatter($p['sale']) . '</dd></div>' . ($p['cover'] ? '<div><dt>The insurance</dt><dd>' . money_formatter($p['cover']) . '</dd></div>' : '') . ($p['extra'] ? '<div><dt>On the way</dt><dd>' . ($p['extra'] < 0 ? '&minus;' : '') . money_formatter(abs($p['extra'])) . '</dd></div>' : '')
            . '<div><dt>You put in</dt><dd>&minus;' . money_formatter($r['crew'][$userid]['put'] + $r['crew'][$userid]['costs']) . '</dd></div>' . ($p['vault'] ? '<div><dt>For the gang\'s vault</dt><dd>&minus;' . money_formatter($p['vault']) . '</dd></div>' : '') . "<div class='sum'><dt>In the end</dt><dd>" . ($p['won'] < 0 ? '&minus;' : '') . money_formatter(abs($p['won'])) . "</dd></div></dl><p class='quiet'>And {$p['exp']} experience.</p>";
    }
    return $o . convoy_story_html($r) . ($r['fight'] ? '<h4>At ' . e(convoy_place($r['fight']['road'])) . '</h4>' . convoy_log_html($r, 'c') : '');
}

function convoy_how_html(array $ir): string
{
    $lv = max(MCC_CONVOY_LEVEL, (int)$ir['level']);
    return "<details class='cv-how'><summary>How it works</summary><ul>
<li>You have one night on the road every 20 hours: send a load, or wait for somebody else's. You need not be in the town, or awake. Whatever you do not answer goes by your orders.</li>
<li>A load is a share of an ordinary day at your level, " . money_formatter(convoy_put($lv, 'full')) . ' or ' . money_formatter(convoy_put($lv, 'half')) . ". That and the extras are all that you can lose. If you call it off before it leaves you get all of the money back.</li>
<li>Six characters wait by the roads, and six hauliers send a load every hour and a half. They are run by the game, and play by the same rules. They have habits, and they remember you.</li>
<li>When lorries are stopped both sides choose at the same moment: whether to stop, then which to open, then what to do with it. Nobody's level or strength counts. A side that loses its nerve has lost, and after a few turns somebody comes along. A run is stopped once in a night, and no more.</li>
<li>People who rob players share at most " . MCC_CONVOY_POOL . '% of what was lost. The insurance gives back ' . MCC_CONVOY_COVER . "%. Doing it with a friend loses money for the two of you.</li>
<li>Your first run is not on the board, nor is any for two days after players have robbed you. Nobody much above your level can wait for you. People of one gang, of gangs with a treaty, or of one household cannot be on opposite sides.</li>
<li>A taken lorry is found again the next day, a little the worse. Drivers who have been hurt come back too, with more nerve or less.</li></ul></details>";
}
