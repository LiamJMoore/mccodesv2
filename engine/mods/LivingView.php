<?php
declare(strict_types=1);

/**
 * How the living city is shown: the pieces dossier.php is made of, and the block on the dashboard. The rule for all of
 * it: say what happened in words first, put the figure second, and keep the reason one tap behind.
 */

/** Who has the ear of whom: a leader's face, or anybody else's. */
function living_portrait(int $face, int $size, string $class = 'face'): string
{
    return art_face_img($face, $size, $class);
}

/** Where a player stands with a power: a line from -100 to 100 with a mark on it, and the word for it. */
function living_scale(float $v, bool $words = true): string
{
    $at = round(($v + 100) / 2, 1);
    return "<span class='lv-scale' role='img' aria-label='" . living_word($v) . ', ' . (int)round($v) . " from -100 to 100'><i style='--at:{$at}%'></i></span>"
        . ($words ? "<span class='lv-word" . ($v >= MCC_STANDING_FRIEND ? ' up' : ($v <= -MCC_STANDING_FRIEND ? ' down' : '')) . "'>" . living_word($v) . ' <b>' . living_signed($v) . '</b></span>' : '');
}

function living_signed(float $v, int $places = 0): string
{
    $n = number_format(abs($v), $places);
    return (float)str_replace(',', '', $n) == 0.0 ? '0' : ($v > 0 ? '+' : '&minus;') . $n;
}

/** What a percentage of a bonus kind means: "Wages 4% better". HTML. */
function living_effect(string $kind, int $by): string
{
    $n = abs($by);
    $up = $by > 0;
    return match ($kind) {
        'job_pay' => "Wages {$n}% " . ($up ? 'better' : 'worse'),
        'crime_pay' => "Crimes pay {$n}% " . ($up ? 'more' : 'less'),
        'heist_pay' => "Heists pay {$n}% " . ($up ? 'more' : 'less'),
        'heist_success' => "{$n} point" . ($n === 1 ? '' : 's') . ' ' . ($up ? 'on' : 'off') . ' the chance of a heist',
        'crime_success' => "{$n} point" . ($n === 1 ? '' : 's') . ' ' . ($up ? 'on' : 'off') . ' the chance of a crime',
        'exp_gain' => "Experience {$n}% " . ($up ? 'better' : 'worse'),
        'jail_time' => "Sentences {$n}% " . ($up ? 'shorter' : 'longer'),
        'hospital_time' => "Hospital stays {$n}% " . ($up ? 'shorter' : 'longer'),
        'fight_guard' => "Guard in fights {$n}% " . ($up ? 'better' : 'worse'),
        default => "{$kind} {$by}%",
    };
}

/** Whether a player gets to hear what a power is about to do: from its friends, or from the Courier's. */
function living_hears(array $me, string $f): bool
{
    return $me['s'][$f] >= MCC_STANDING_FRIEND * 100 || $me['s']['press'] >= MCC_STANDING_FRIEND * 100;
}

/** What a power is about to do, in words. HTML. */
function living_plan_words(array $s, string $f, array $plan): string
{
    $city = '<b>' . e($plan['city'] > 0 ? city_name($plan['city']) : 'the city') . '</b>';
    $on = $plan['on'] !== '' ? '<b>' . MCC_POWERS[$plan['on']]['name'] . '</b>' : '';
    $good = strtolower(MCC_MARKET_GOODS[MCC_POWERS[$f]['good']]['name']);
    return match ($plan['act']) {
        'squeeze' => "They will squeeze {$city}. Expect dear {$good} there.",
        'push' => "They will go for {$on} in {$city}. Arms and medicine will cost more there, and there is war work going.",
        'recruit' => "They will be hiring in {$city}. Wages go up.",
        'pact' => "They will come to an arrangement with {$on}.",
        default => ['union' => 'Ships in. Fuel and food get cheaper', 'press' => "An exposure of {$on}", 'old' => 'An attic to clear. Drink and finery get cheaper', 'law' => "A sweep, with {$on} in mind. Favours get dear", 'money' => 'Building. Hands and parts are wanted', 'street' => 'Kitchens and clinics. Food and medicine get cheaper'][$f] . ' where they hold.',
    };
}

/** The six and what is between them, as a ring of faces: a solid gold line for a pact, a red broken one for bad blood, thin ones for less. */
function living_web(array $s, array $me): string
{
    $at = [];
    $i = 0;
    foreach (array_keys(MCC_POWERS) as $f) {
        $a = deg2rad(-90 + 60 * $i++);
        $at[$f] = [round(230 + 158 * cos($a), 1), round(196 + 138 * sin($a), 1)];
    }
    $lines = '';
    $said = [];
    $keys = array_keys(MCC_POWERS);
    foreach ($keys as $x => $a) {
        foreach (array_slice($keys, $x + 1) as $b) {
            $m = living_mood($s, $a, $b);
            $pact = living_ally($s, $a) === $b;
            $kind = $pact ? 'pact' : ($m <= -50 ? 'war' : ($m <= -30 ? 'cold' : ($m >= 28 ? 'warm' : '')));
            if ($kind !== '') {
                $lines .= "<path class='{$kind}' d='M{$at[$a][0]} {$at[$a][1]}L{$at[$b][0]} {$at[$b][1]}'/>";
                $said[] = MCC_POWERS[$a]['name'] . ' and ' . MCC_POWERS[$b]['name'] . ': ' . ['pact' => 'partners', 'war' => 'bad blood', 'cold' => 'cold', 'warm' => 'on good terms'][$kind];
            }
        }
    }
    $out = "<figure class='lv-web'><svg viewBox='0 0 460 410' role='group' aria-label='The six powers. " . implode('. ', $said) . ".'><g class='lines'>{$lines}</g>";
    foreach (MCC_POWERS as $f => $p) {
        [$x, $y] = $at[$f];
        $lead = $s['f'][$f];
        $held = count(living_held($s, $f));
        $v = $me['s'][$f] / 100;
        $r = 33;
        $round = round(2 * M_PI * 37, 1);
        $out .= "<a href='dossier.php?f={$f}' aria-label='{$p['name']}, strength " . round($lead['s']) . ", holds {$held}, you: " . strtolower(living_word($v)) . "'><clipPath id='lv-{$f}'><circle cx='{$x}' cy='{$y}' r='{$r}'/></clipPath>
<circle class='plate' cx='{$x}' cy='{$y}' r='42'/><circle class='track' cx='{$x}' cy='{$y}' r='37'/><circle class='str' cx='{$x}' cy='{$y}' r='37' transform='rotate(-90 {$x} {$y})' style='stroke:{$p['color']};stroke-dasharray:" . round($round * $lead['s'] / 100, 1) . " {$round}'/>
<image href='art.php?k=face&amp;id={$lead['face']}&amp;v=" . look_version((int)$lead['face']) . "' x='" . ($x - $r) . "' y='" . ($y - $r) . "' width='66' height='66' clip-path='url(#lv-{$f})'/>
<text x='{$x}' y='" . ($y + 58) . "'>{$p['name']}</text><text class='you" . ($v >= 5 ? ' up' : ($v <= -5 ? ' down' : '')) . "' x='{$x}' y='" . ($y + 74) . "'>you " . living_signed($v) . '</text></a>';
    }
    return $out . "</svg><figcaption><span class='pact'>Partners</span><span class='warm'>Friendly</span><span class='cold'>Cold</span><span class='war'>Bad blood</span><span class='ring'>The ring is strength</span></figcaption></figure>";
}

/** Whoever is at the door: what they say, and the answers, each with its price and its dangers on it. */
function living_caller(array $c, array $ir, array $me): string
{
    $scene = folk_scenes()[$c['scene']];
    $who = folk_who((int)$ir['userid'], (int)$ir['level'], (int)$ir['gang'], $me);
    $has = folk_has($ir);
    $token = living_token();
    $out = "<section class='lv-caller' id='caller'><header>" . guest_face($c, 88) . "<div><h4>" . e($scene[2]) . '</h4><small>' . e($c['person']) . ((int)$c['came_from'] > 0 ? ', again' : '') . '. They will wait ' . living_days_left(guest_until($c) - time()) . '.</small>' . (($role = guest_role($c)) !== '' ? "<span class='lv-role'>{$role}</span>" : '') . "</div></header><p class='says'>" . folk_say($scene[3], $c) . "</p><ol>";
    foreach ($scene[4] as $i => $choice) {
        $o = folk_choice($choice, $who, $has, $c);
        $bits = [];
        if ($o['costs']) {
            $bits[] = 'Costs ' . implode(' and ', $o['costs']);
        }
        if ($o['odds'] < 100) {
            $bits[] = "<b>{$o['odds']}%</b> it works" . ($o['sum'] !== '' ? " <span class='quiet'>({$o['sum']})</span>" : '');
        }
        if ($o['sure']) {
            $bits[] = ($o['odds'] < 100 ? 'Even so: ' : 'Means ') . implode(', ', $o['sure']);
        }
        if ($o['risks']) {
            $bits[] = ($o['odds'] < 100 ? 'If not: ' : '') . implode(', ', $o['risks']);
        } elseif ($o['odds'] < 100) {
            $bits[] = 'If not, you look foolish';
        }
        $likes = array_keys(array_filter($o['minds'], fn (int $n): bool => $n > 0));
        $minds = array_keys(array_filter($o['minds'], fn (int $n): bool => $n < 0));
        $names = fn (array $f): string => implode(', ', array_map(fn (string $k): string => MCC_POWERS[$k]['name'] ?? $k, $f));
        if ($o['bond'] !== 0 && str_starts_with((string)($c['who'] ?? ''), 'res:')) {
            $o['bond'] > 0 ? array_unshift($likes, e(guest_short($c['person']))) : array_unshift($minds, e(guest_short($c['person'])));
        }
        $out .= '<li>' . play_form('dossier.php', 'dossier', "<button class='" . ($i === 0 ? '' : 'ghost') . "'" . ($o['can'] ? '' : ' disabled') . ">{$o['say']}</button>", ['do' => 'answer', 'id' => (int)$c['id'], 'pick' => $i], '', $token)
            . "<p class='terms'>" . ($o['can'] ? ($bits ? implode('. ', $bits) . '.' : 'Costs nothing, risks nothing.') : $o['why'])
            . ($likes ? " <span class='up'>" . ui_icon('check', 13) . $names($likes) . '</span>' : '') . ($minds ? " <span class='down'>" . ui_icon('ban', 13) . $names($minds) . '</span>' : '') . '</p></li>';
    }
    return $out . '</ol></section>';
}

function living_days_left(int $left): string
{
    $d = intdiv(max(0, $left), 86400);
    return $d > 1 ? "{$d} more days" : ($d === 1 ? 'one more day' : 'until tonight');
}

/** Lines from the log. HTML. Each keeps its reason behind it. */
function living_log(array $where = [], int $limit = 8): array
{
    global $db;
    $sql = ['1 = 1'];
    $with = [];
    foreach ($where as $col => $v) {
        if (in_array($col, ['power', 'big', 'city'], true)) {
            $sql[] = $col === 'power' ? '(`power` = ? OR `other` = ?)' : "`{$col}` = ?";
            array_push($with, ...($col === 'power' ? [$v, $v] : [$v]));
        }
    }
    return $db->all('SELECT * FROM `v4_living_log` WHERE ' . implode(' AND ', $sql) . ' ORDER BY `id` DESC LIMIT ' . $limit, $with);
}

function living_log_html(array $lines): string
{
    $today = living_day();
    $out = '';
    foreach ($lines as $l) {
        $d = (int)$l['day'];
        $out .= '<li class="k-' . e($l['kind']) . '"><small>' . ($d === $today ? 'Today' : ($d === $today - 1 ? 'Yesterday' : living_date($d, $d > $today - 7 ? 'l' : 'j M'))) . '</small><div><p>' . e($l['text']) . '</p>'
            . ($l['why'] !== '' ? "<details><summary>Why</summary><p>" . e($l['why']) . '</p></details>' : '') . '</div></li>';
    }
    return $out !== '' ? "<ol class='lv-log'>{$out}</ol>" : "<p class='quiet'>Nothing has been said yet.</p>";
}

/** The month's storyline: how it began and turned, who is ahead, and what a player can do about it today. */
function living_story(array $s, array $me, array $ir): string
{
    $arc = $s['arc'] ?? null;
    if ($arc === null) {
        return '';
    }
    $def = living_arcs()[$arc['key']];
    $share = living_arc_share($s, living_weights($arc['month']));
    $left = (int)gmdate('t', $s['day'] * 86400) - (int)gmdate('j', $s['day'] * 86400) + 1;
    $done = isset($me['today']['lend']);
    $out = "<section class='lv-story'><header><h4>" . e($def['title']) . '</h4><small>' . e(city_name($arc['city'])) . ", {$left} day" . ($left === 1 ? '' : 's') . ' until it is settled</small></header>';
    foreach (array_reverse($arc['text']) as $i => [$day, $text]) {
        $out .= $i === 0 ? '<p class="now">' . e($text) . '</p>' : ($i === 1 ? "<details><summary>How it got here</summary>" : '') . '<p><small>' . living_date($day) . '</small> ' . e($text) . '</p>';
    }
    $out .= count($arc['text']) > 1 ? '</details>' : '';
    $end = living_arc_end($share);
    $out .= "<div class='lv-tug' role='img' aria-label='" . MCC_POWERS[$arc['a']]['name'] . " {$share} percent, " . MCC_POWERS[$arc['b']]['name'] . ' ' . (100 - $share) . " percent'><i style='--v:{$share}%;--c:" . MCC_POWERS[$arc['a']]['color'] . ';--d:' . MCC_POWERS[$arc['b']]['color'] . "'></i></div>
<div class='lv-sides'>";
    $token = $done ? '' : living_token();
    foreach (['a', 'b'] as $side) {
        $f = $arc[$side];
        $out .= "<div><b>" . MCC_POWERS[$f]['name'] . ' <span>' . ($side === 'a' ? $share : 100 - $share) . '%</span></b>'
            . ($done ? '' : play_form('dossier.php', 'dossier', "<button class='ghost'>" . e($def['ask'][$side]) . '</button>', ['do' => 'lend', 'side' => $side], '', $token)) . '</div>';
    }
    return $out . '</div><p class="quiet">' . ($end === 'c' ? 'Too close to call. ' : MCC_POWERS[$arc[$end]]['name'] . ' would have it if the month ended tonight. ')
        . ($done ? 'You have done your bit today.' : MCC_LIVING_LEND[0] . ' energy, once a day. The other side will notice.') . ' What you do elsewhere counts too, when it pleases one of them.</p></section>';
}

/** The storyline's latest line, or what the power that moves tomorrow is after: news that needs no reading up. Plain text. */
function living_today(array $s): string
{
    $next = living_turn($s['day'] + 1);
    $last = $s['arc'] !== null ? (end($s['arc']['text']) ?: null) : null;
    return $last !== null && ($last[0] >= $s['day'] - 2 || $next === null) ? $last[1] : ($next === null ? 'Tomorrow is Sunday. Nobody moves.' : 'Tomorrow it is ' . MCC_POWERS[$next]['name'] . "'s move.");
}

/**
 * The dashboard's block. A caller comes first; otherwise what happened today and what it means where the player is.
 * One read, or two when there may be somebody at the door.
 */
function living_home(array $ir): string
{
    if (!living_on()) {
        return '';
    }
    $userid = (int)$ir['userid'];
    $me = living_me($userid);
    $s = living_state();
    $c = $me['seeded'] > 0 || $me['deeds'] > 0 || !$me['new'] ? folk_waiting($userid) : null;
    if ($c !== null) {
        $scene = folk_scenes()[$c['scene']];
        return "<section class='lv-home door'>" . guest_face($c, 72) . '<div><h4>Somebody to see you</h4><p>' . e($scene[2]) . '. ' . e($c['person']) . ((int)$c['came_from'] > 0 ? ' is back' : ' is waiting') . ", and will wait " . living_days_left(guest_until($c) - time()) . ".</p></div><a class='btn' href='dossier.php#caller'>Hear them out</a></section>";
    }
    $city = (int)$ir['location'];
    $h = $s['c'][$city]['h'] ?? null;
    if ($h === null) {
        return '';
    }
    $lead = $s['f'][$h];
    $v = $me['s'][$h] / 100;
    return "<section class='lv-home'><a href='dossier.php?f={$h}' aria-label='" . MCC_POWERS[$h]['name'] . "'>" . living_portrait($lead['face'], 72) . '</a><div><h4>' . MCC_POWERS[$h]['name'] . ' holds ' . e(city_name($city)) . '</h4><p>' . e(living_today($s)) . "</p><p class='quiet'>To them you are " . lcfirst(living_word($v)) . ".</p></div><a class='btn ghost' href='dossier.php'>Who runs what</a></section>";
}

/** The page's one token. Asking for a second would spoil the forms that carry the first. */
function living_token(): string
{
    static $token = null;
    return $token ??= request_csrf_code('dossier');
}
