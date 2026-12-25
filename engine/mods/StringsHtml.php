<?php
declare(strict_types=1);

/**
 * LMCodes: how The Strings look (staff_strings.php). StringsView.php says what there is to show, in plain text and numbers, and every word of it is made safe here.
 * The water, the gates, who was up and who is now, and the money. No queries, no script, and nothing drawn that is not in the figures.
 */
const MCC_STRING_ICONS = ['vote' => 'hall', 'flood' => 'rain', 'sick' => 'heat', 'war' => 'swords', 'gang' => 'users', 'hall' => 'hall', 'scandal' => 'news', 'trade' => 'chart', 'robbery' => 'mask', 'crack' => 'shield'];
const MCC_STRING_FIRST = 20;               // sentences about what moved before the rest is folded away
const MCC_STRING_FIELDS = ['hall' => 'hall', 'gang' => 'users', 'firm' => 'briefcase', 'city' => 'map', 'who' => 'user', 'money' => 'bank'];

/** A number that went up or down, with an arrow that says so in words too. $money: in dollars. $bad: more of it is worse. */
function strings_change(int $was, int $now, bool $money = false, bool $bad = false): string
{
    if ($was === $now) {
        return "<em class='st-same'>no change</em>";
    }
    $by = abs($now - $was);
    return "<em class='" . ($now > $was ? 'st-up' : 'st-down') . ($bad ? ' bad' : '') . "'><span class='st-sr'>" . ($now > $was ? 'up ' : 'down ') . '</span>' . ($money ? worth_short($by) : number_format($by)) . '</em>';
}

/** A person's name, linked where we know the number. The mark stays on it. */
function strings_who(int $id, string $name): string
{
    return $name === '' ? 'Nobody' : ($id > 0 ? "<a href='viewuser.php?u={$id}'>" . e($name) . '</a>' : e($name));
}

/** How long is left, or that it is over. */
function strings_left(array $s): string
{
    return $s['ended'] > 0 ? 'Over since ' . date('j F, H:i', $s['ended']) : ($s['ends'] > time() ? fair_left($s['ends'] - time()) . ' to go' : 'Any minute now');
}

/* ---- the water ---- */

/** How deep it stands, from 0 to 1, by the time and nothing else. $s: string_shown(). */
function strings_depth(array $s, int $now): float
{
    [$high, $falls, $gone] = $s['at'];
    if ($s['ended'] > 0 || $now >= $gone) {
        return 0.0;
    }
    return max(0.05, min(1.0, $now < $falls ? ($now - $s['began']) / max(1, $high - $s['began']) : ($gone - $now) / max(1, $gone - $falls)));
}

/** The city itself, with the water in it. Its own street, always the same one: 1200 by 300. */
function strings_water(int $city, float $deep): string
{
    $r = art_random($city * 131 + 9);
    $o = '';
    for ($x = -20, $back = ''; $x < 1210; $x += $w + $r(2, 16)) {                  // a far row, dark
        $w = $r(46, 96);
        $back .= fa_r($x, 262 - ($h = $r(70, 165)), $w, $h, '#1A1C25');
    }
    $lamp = $deep > 0.6 ? 9 : 4;                                                    // fewer windows are lit the higher it stands
    for ($x = -10; $x < 1210; $x += $w + $r(4, 22)) {
        $w = $r(62, 112);
        if ($x + $w > 470 && $x < 730) {
            $x = 730;
            continue;
        }
        $h = $r(66, 138);
        $o .= fa_r($x, 262 - $h, $w, $h, ['#2A2B33', '#302C2C', '#26303A'][$r(0, 2)]) . fa_r($x - 3, 262 - $h, $w + 6, 5, '#3C3D46');
        for ($wy = 262 - $h + 16; $wy < 240; $wy += 24) {
            for ($wx = $x + 10; $wx < $x + $w - 14; $wx += 20) {
                $o .= fa_r($wx, $wy, 9, 13, $r(0, $lamp) === 0 ? '#E9C25F' : '#17181E');
            }
        }
    }
    $hall = str_replace("<svg class='pw-hall' viewBox='0 0 96 88' aria-hidden='true'>", "<svg x='485' y='54' width='230' height='211' viewBox='0 0 96 88'>", power_hall($city, '#8C8578', true));
    $y = round(268 - $deep * 92, 1);
    $wave = fn (float $y, int $by): string => "M-80 {$y}" . str_repeat("q20 -{$by} 40 0t40 0", 17) . 'V310H-80z';
    $rain = '';
    if ($deep > 0) {
        for ($i = 0; $i < 60; $i++) {
            $rain .= 'M' . $r(0, 1200) . ' ' . $r(0, 150) . 'l-7 ' . $r(16, 30);
        }
        $rain = "<path d='{$rain}' stroke='#8FA6B4' stroke-width='1.4' opacity='.35' fill='none'/>";
    }
    $boat = $deep < 0.45 ? '' : "<g class='st-boat'><g transform='translate(300 " . ($y + 4) . ")'>" . fa_p('M-46 -8h92l-14 18h-64z', '#5B3E2B') . fa_r(-46, -11, 92, 4, '#7C5638') . fa_p('M-24 -11v-14q0 -8 8 -8t8 8v14z', '#20222A') . fa_c(-16, -38, 6.5, '#C99B78') . fa_p('M-1 -11v-10q0 -7 7 -7t7 7v10z', '#3B2A33') . fa_c(6, -33, 5.5, '#B98563') . fa_r(18, -23, 16, 12, '#8A6A3C') . "<path d='M40 -11V-44' stroke='#8A8577' stroke-width='2'/>" . fa_c(40, -46, 5, '#F2CF6B') . '</g></g>';
    return "<svg viewBox='0 0 1200 300' preserveAspectRatio='xMidYMax slice' aria-hidden='true'>" . fa_r(0, 0, 1200, 300, '#10121A') . $back . $o . $hall . fa_r(0, 262, 1200, 38, '#1D1B1C')
        . ($deep > 0 ? "<g class='st-wave'>" . fa_p($wave($y, 7), '#2C6A7C', " opacity='.72'") . '</g>' . $boat . "<g class='st-wave st-wave2'>" . fa_p($wave($y + 13, 6), '#174452', " opacity='.9'") . '</g>' : fa_p('M120 270q90 -9 190 0q-90 9 -190 0zM820 280q60 -7 150 0q-70 7 -150 0z', '#2C6A7C', " opacity='.6'")) . $rain . '</svg>';
}

/** The four stretches of it, with a mark where we are. */
function strings_tide(array $s): string
{
    $now = $s['ended'] > 0 ? PHP_INT_MAX : time();
    $o = '';
    $from = $s['began'];
    $was = 0;
    foreach (['Rising', 'High', 'Falling', 'Going home'] as $i => $name) {
        $to = $s['at'][$i];                            // sooner than usual when somebody has let it out
        $hours = intdiv(MCC_FLOOD_TIMES[$i] - $was, 3600);
        $done = $now >= $to ? 100 : max(0, min(99, (int)floor(100 * ($now - $from) / max(1, $to - $from))));
        $o .= "<li style='--w:{$hours};--d:{$done}%'" . ($now >= $from && $done < 100 ? " class='on' aria-current='step'" : '') . "><i></i>{$name} <small>{$hours} h</small></li>";
        $from = $to;
        $was = MCC_FLOOD_TIMES[$i];
    }
    return "<ol class='st-tide'>{$o}</ol>";
}

/** Somebody standing with a bag, about 26 high, feet at ($x, $y). */
function strings_folk(float $x, float $y, string $coat): string
{
    return fa_p('M' . ($x - 5) . " {$y}v-13q0 -5 5 -5t5 5v13z", $coat) . fa_c($x, $y - 22, 3.8, '#C39A78') . fa_r($x + 5.5, $y - 7, 6, 7, '#8A6A3C');
}

/** A gate as it stands: 240 by 116. $wait: how many are drawn outside it, $sign: the number on the board. */
function strings_gate(string $answer, int $wait, int $sign): string
{
    $o = fa_r(0, 0, 240, 116, '#14161F');
    if ($answer === 'guard') {
        $o .= fa_p('M66 18L0 96V116H62z', '#EBD58A', " opacity='.2'") . fa_p('M174 18L240 90V116H190z', '#EBD58A', " opacity='.2'");
    }
    $o .= fa_r(0, 44, 240, 58, '#3D3E48') . fa_r(0, 44, 240, 5, '#4C4D58');
    for ($x = 2; $x < 240; $x += 24) {
        $o .= $x > 78 && $x < 146 ? '' : fa_r($x, 36, 13, 9, '#3D3E48');
    }
    foreach ([[12, 62], [44, 78], [26, 88], [190, 60], [212, 80], [178, 90]] as [$x, $y]) {
        $o .= fa_r($x, $y, 18, 6, '#353640');
    }
    $o .= fa_r(76, 26, 15, 76, '#565763') . fa_r(149, 26, 15, 76, '#565763') . fa_r(73, 22, 21, 6, '#6A6B78') . fa_r(146, 22, 21, 6, '#6A6B78');
    $leaf = fn (float $x): string => fa_r($x, 38, 28.5, 64, '#6B4A2E') . fa_r($x + 3, 48, 22.5, 4, '#2B2320') . fa_r($x + 3, 86, 22.5, 4, '#2B2320') . fa_r($x + 13.5, 38, 1.5, 64, '#54391F');
    $lit = fa_r(91, 38, 58, 64, '#F0C860') . fa_p('M91 102h58l26 14H65z', '#8E7430') . fa_r(98, 62, 14, 40, '#C9973B') . fa_r(118, 54, 22, 48, '#D7A848');
    $o .= match ($answer) {
        'open' => $lit . fa_p('M91 38L72 46V112L91 102z', '#7C5636') . fa_p('M149 38L168 46V112L149 102z', '#7C5636') . strings_folk(110, 104, '#2F3C4E') . strings_folk(128, 101, '#4A2F38'),
        'quota' => $lit . $leaf(120.5) . strings_folk(106, 104, '#2F3C4E') . fa_r(122, 56, 26, 20, '#E6DAB9') . "<text x='135' y='71' text-anchor='middle' font-size='13' font-weight='700' fill='#221C12' font-family='sans-serif'>{$sign}</text>",
        'toll' => $lit . fa_r(82, 78, 82, 6, '#EFE7D2') . fa_p('M94 78h10l-5 6H89zM116 78h10l-5 6h-10zM138 78h10l-5 6h-10z', '#B4362C') . fa_r(156, 72, 12, 30, '#2B2C34') . fa_r(196, 58, 26, 28, '#C9A24A') . "<text x='209' y='79' text-anchor='middle' font-size='20' font-weight='700' fill='#221C12' font-family='sans-serif'>$</text>",
        'shut' => $leaf(91) . $leaf(120.5) . fa_r(88, 66, 64, 7, '#8A8577') . fa_r(100, 52, 13, 11, '#E6DAB9'),
        'guard' => $leaf(91) . $leaf(120.5) . fa_r(88, 66, 64, 7, '#8A8577') . strings_guard(56, 44, 1) . strings_guard(184, 44, -1) . fa_c(66, 18, 4, '#FFF0B8') . fa_c(174, 18, 4, '#FFF0B8'),
        default => fa_r(91, 38, 58, 64, '#0C0D12') . "<text x='120' y='80' text-anchor='middle' font-size='30' font-weight='700' fill='#6A6B78' font-family='sans-serif'>?</text>",
    };
    $o .= fa_r(0, 102, 240, 14, '#1D1B1C', $answer === 'open' || $answer === 'quota' || $answer === 'toll' ? " opacity='.45'" : '');
    foreach (array_slice([22, 40, 57, 200, 218, 184, 10, 230, 72], 0, $wait) as $i => $x) {
        $o .= strings_folk($x, 112 - $i % 3, ['#33414F', '#4D3138', '#3C4434'][$i % 3]);
    }
    return "<svg viewBox='0 0 240 116' aria-hidden='true'>{$o}</svg>";
}

/** One on the wall, with a hat, a long coat and something over the arm. */
function strings_guard(float $x, float $y, int $faces): string
{
    return fa_p('M' . ($x - 7) . " {$y}l2 -20q5 -5 10 0l2 20z", '#0B0C11') . fa_c($x, $y - 25, 4, '#B98563') . fa_r($x - 7, $y - 29, 14, 2.4, '#0B0C11') . fa_r($x - 4, $y - 34, 8, 6, '#0B0C11') . "<path d='M" . ($x - 9 * $faces) . ' ' . ($y - 10) . 'L' . ($x + 17 * $faces) . ' ' . ($y - 19) . "' stroke='#A9A79C' stroke-width='2.4'/>";
}

/** What each of the others said, and what came of it. */
function strings_gates_html(array $gates, bool $over): string
{
    $o = '';
    foreach ($gates as $c => $g) {
        $don = $g['past'] ? (string)end($g['past'])[2] : '';
        $wait = $g['turned'] > 0 ? min(9, (int)ceil(sqrt($g['turned']) / 2.5)) : 0;
        $said = [];
        foreach ($g['past'] as [$at, $answer, $who]) {
            $said[] = '<li><time>' . date('D H:i', (int)$at) . '</time> ' . e(MCC_GATES[$answer][0] ?? $answer) . '</li>';
        }
        $why = '';
        foreach ($g['why'] as [$words, $points]) {
            $why .= '<li>' . e((string)$words) . ($points === 0 ? '' : " <b class='" . ($points > 0 ? 'st-for' : 'st-against') . "'>" . ($points > 0 ? '+' : '&minus;') . abs((int)$points) . '</b>') . '</li>';
        }
        $n = [];
        foreach (['came' => ['got in', ''], 'turned' => ['sent away', ''], 'hurt' => ['hurt', 'bad'], 'jailed' => ['in a cell', 'bad'], 'stayed' => ['stayed for good', '']] as $k => [$what, $class]) {
            if ($g[$k] > 0 || $k === 'came' || $k === 'turned') {
                $n[] = "<span" . ($class !== '' ? " class='{$class}'" : '') . '><b>' . number_format($g[$k]) . "</b> {$what}</span>";
            }
        }
        $more = array_filter([$g['smuggled'] > 0 ? number_format($g['smuggled']) . ' of them by the back way, for ' . money_formatter($g['money']) : '', $g['climbed'] > 0 ? number_format($g['climbed']) . ' over the wall' : '',
            $g['worked'] > 0 ? number_format($g['worked']) . ' found work there' : '', $g['joined'] > 0 ? number_format($g['joined']) . ' joined a gang there' : '', $g['fees'] > 0 ? money_formatter($g['fees']) . ' paid at the gate' : '',
            $over && $g['clout'] !== 0 ? 'The Don ' . ($g['clout'] > 0 ? 'gained ' : 'lost ') . abs($g['clout']) . ' clout by it' : '']);
        $o .= "<li class='st-g st-a-" . ($g['answer'] ?: 'none') . ($g['came'] + $g['turned'] + $g['hurt'] + $g['jailed'] === 0 ? ' st-idle' : '') . "'><div class='st-gate'>" . strings_gate($g['answer'], $wait, $g['room']) . '</div><div class="st-gt"><h5>' . "<a href='cityhall.php?city={$c}'>" . e($g['name']) . "</a></h5><p class='st-ans'>" . e($g['says']) . '</p><p class="st-don">'
            . ($g['player'] ? strings_who($g['don'], $don) . ($don === '' ? '' : ', ') . '<b>a player is Don</b>, and it costs them nothing' : ($g['don'] > 0 ? strings_who($g['don'], $don) : 'A caretaker')) . '</p></div>'
            . "<div class='st-gn'>" . implode('', $n) . '</div>' . ($g['said'] !== '' ? "<p class='st-said'>" . e($g['said']) . '</p>' : '')
            . ($more ? "<p class='st-more'>" . e(implode('. ', $more)) . '.</p>' : '')
            . ($why !== '' || count($said) > 1 ? '<details><summary>' . (count($said) > 1 ? 'Changed their mind ' . (count($said) === 2 ? 'once' : (count($said) === 3 ? 'twice' : count($said) - 1 . ' times')) . '. Why' : 'Why') . '</summary>' . (count($said) > 1 ? "<ol class='st-past'>" . implode('', $said) . '</ol>' : '') . ($why !== '' ? "<ul class='st-why'>{$why}</ul>" : '') . '</details>' : '') . '</li>';
    }
    return "<ul class='st-gates'>{$o}</ul>";
}

/** Where everybody who had to leave is now, as one bar cut up. $people: by state. */
function strings_people_html(array $people): string
{
    $all = max(1, array_sum($people));
    $bar = $list = '';
    foreach ($people as $i => $n) {
        if ($n > 0) {
            $bar .= "<i class='st-p{$i}' style='flex-grow:" . max(0.8, round(100 * $n / $all, 2)) . "'></i>";
            $list .= "<li class='st-p{$i}'><b>" . number_format($n) . '</b> ' . e(MCC_STRING_STATES[$i]) . '</li>';
        }
    }
    return "<div class='st-people'><h5>Where the " . number_format(array_sum($people)) . " are</h5><div class='st-bar' aria-hidden='true'>{$bar}</div><ul>{$list}</ul></div>";
}

/** Who did well out of the water: the three things there were to be had. */
function strings_gained_html(array $gates, bool $over): string
{
    $best = function (string $k) use ($gates): ?array {
        $g = array_filter($gates, fn (array $g): bool => $g[$k] > 0);
        uasort($g, fn (array $a, array $b): int => $b[$k] <=> $a[$k]);
        return $g ? reset($g) : null;
    };
    $li = [];
    ($x = $best($over ? 'stayed' : 'came')) && $li[] = '<b>' . e($x['name']) . '</b> has the most new people: ' . number_format($x[$over ? 'stayed' : 'came']) . '.';
    ($x = $best('fees')) && $li[] = '<b>' . e($x['name']) . '</b> took the most at its gate: ' . money_formatter($x['fees']) . '.';
    ($x = $best('money')) && $li[] = 'Gangs in <b>' . e($x['name']) . '</b> sold the most ways round one: ' . money_formatter($x['money']) . '.';
    ($x = $best('clout')) && $li[] = '<b>' . e((string)(end($x['past'])[2] ?? '')) . '</b> of ' . e($x['name']) . ' comes out of it best, with ' . $x['clout'] . ' clout.';
    $low = array_filter($gates, fn (array $g): bool => $g['clout'] < 0);
    uasort($low, fn (array $a, array $b): int => $a['clout'] <=> $b['clout']);
    ($x = $low ? reset($low) : null) && $li[] = '<b>' . e((string)(end($x['past'])[2] ?? '')) . '</b> of ' . e($x['name']) . ' comes out of it worst: ' . abs($x['clout']) . ' clout gone.';
    return $li ? "<div class='st-gain'><h5>Who did well out of it, and who did not</h5><ul><li>" . implode('</li><li>', $li) . '</li></ul></div>' : '';
}

/* ---- one string ---- */

/** What it has come to in numbers, or in words. $some: only what there is any of. */
function strings_facts_html(array $facts, bool $some = false): string
{
    $o = '';
    foreach ($facts as [$what, $n]) {
        $o .= $some && in_array($n, [0, '$0'], true) ? '' : '<li' . (is_int($n) ? '' : " class='st-text'") . '><b>' . (is_int($n) ? number_format($n) : e((string)$n)) . '</b> ' . e($what) . '</li>';
    }
    return $o === '' ? '' : "<ul class='st-facts'>{$o}</ul>";
}

/** The city by city of a sickness: about, in bed, over it. */
function strings_towns_html(array $towns): string
{
    uasort($towns, fn (array $a, array $b): int => $b['walk'] + $b['bed'] + $b['over'] <=> $a['walk'] + $a['bed'] + $a['over']);
    $most = max([1, ...array_map(fn (array $t): int => $t['walk'] + $t['bed'] + $t['over'], $towns)]);
    $o = '';
    foreach ($towns as $t) {
        $o .= '<li><b>' . e($t['name']) . "</b><span class='st-bar' aria-hidden='true'>";
        foreach (['walk', 'bed', 'over'] as $k) {
            $o .= $t[$k] > 0 ? "<i class='st-{$k}' style='flex:0 0 " . round(100 * $t[$k] / $most, 1) . "%'></i>" : '';
        }
        $o .= '</span><small>' . number_format($t['bed']) . ' in bed' . ($t['part'] > 0 ? ", {$t['part']} in a hundred" : '') . '. ' . number_format($t['walk']) . ' have it and do not know. ' . number_format($t['over']) . ' over it.</small></li>';
    }
    return $o === '' ? '' : "<ul class='st-towns'>{$o}</ul><p class='st-key'><span class='st-walk'>About with it</span><span class='st-bed'>In bed</span><span class='st-over'>Over it</span></p>";
}

/** One that is on, or the head of one that is over. $button is HTML. $gates: with what the other cities said. */
function strings_card(array $s, string $button = '', bool $link = true, bool $gates = true): string
{
    $over = $s['ended'] > 0;
    $title = $link ? "<a href='staff_strings.php?s={$s['id']}'>" . e($s['title']) . '</a>' : e($s['title']);
    $head = "<div class='st-head'><span class='st-ic'>" . ui_icon(MCC_STRING_ICONS[$s['kind']] ?? 'bolt', 26) . "</span><div><h4>{$title}</h4><p>" . e($over ? '' : $s['phase'] . '. ') . e(strings_left($s)) . '.' . ($link ? " <a class='st-see' href='staff_strings.php?s={$s['id']}'>Before and now</a>" : '') . "</p></div>{$button}</div>";
    if ($s['kind'] === 'flood') {
        return "<article class='st-card st-flood" . ($over ? ' over' : '') . "'><div class='st-water'>" . strings_water($s['city'], strings_depth($s, time())) . "</div>{$head}" . strings_tide($s) . "<div class='st-two'>" . strings_people_html($s['people']) . strings_gained_html($s['gates'], $over) . "</div>" . strings_facts_html($s['facts'], true) . ($gates ? "<h5 class='st-h'>What the others say</h5>" . strings_gates_html($s['gates'], $over) : '') . '</article>';
    }
    return "<article class='st-card'>{$head}" . strings_facts_html($s['facts']) . strings_towns_html($s['towns'] ?? []) . '</article>';
}

/* ---- before and now ---- */

/** Two ladders of ten side by side, and a line from where somebody stood to where they stand. $rows: [['id', 'name', $k], ...], the highest first. */
function strings_ladder(string $title, array $was, array $now, string $k, bool $money, string $word): string
{
    $say = fn (int $n): string => $money ? worth_short($n) : number_format($n);
    $from = array_flip(array_column($was, 'id'));
    $to = array_flip(array_column($now, 'id'));
    $n = max(1, count($was), count($now));
    $lines = $left = $right = '';
    foreach ($was as $i => $p) {
        $at = $to[$p['id']] ?? null;
        $y = 10 * $i + 5;
        $class = $at === null ? 'gone' : ($at < $i ? 'up' : ($at > $i ? 'down' : 'same'));
        $lines .= $at === null ? "<path class='gone' d='M0 {$y}H30'/>" : "<path class='{$class}' d='M0 {$y}C45 {$y} 55 " . (10 * $at + 5) . ' 100 ' . (10 * $at + 5) . "'/>";
        $left .= "<li class='{$class}'><b>" . ($i + 1) . '</b><span>' . e((string)$p['name']) . '<small>' . $say((int)$p[$k]) . '</small></span></li>';
    }
    foreach ($now as $i => $p) {
        $at = $from[$p['id']] ?? null;
        $class = $at === null ? 'new' : ($at > $i ? 'up' : ($at < $i ? 'down' : 'same'));
        $right .= "<li class='{$class}'><b>" . ($i + 1) . '</b><span>' . strings_who((int)$p['id'], (string)$p['name']) . '<small>' . $say((int)$p[$k]) . ($at === null ? ', new here' : ($at === $i ? '' : ($at > $i ? ', up ' : ', down ') . abs($at - $i))) . '</small></span></li>';
    }
    return "<section class='st-ladder'><h5>" . e($title) . "</h5><div class='st-lad' style='--n:{$n}'><p>Before</p><p></p><p>{$word}</p><ol>{$left}</ol><svg viewBox='0 0 100 " . 10 * $n . "' preserveAspectRatio='none' aria-hidden='true'>{$lines}</svg><ol>{$right}</ol></div></section>";
}

/** The government, and the chairs by party: one side of the two. */
function strings_table_html(array $p, string $when): string
{
    $colours = array_column(hall_parties(), 'colour', 'name');
    $chairs = '';
    $by = [];
    foreach ($p['cities'] as $c) {
        $key = $c['don'] === 0 && $c['runs'] === '' ? 'Nobody' : ($c['party'] ?: ($c['player'] ? (cast_named($c['runs']) ? 'Played by an AI' : 'A player') : 'No party'));
        $by[$key] = ($by[$key] ?? 0) + 1;
    }
    arsort($by);
    foreach ($by as $name => $n) {
        $chairs .= "<li style='--p:" . ($colours[$name] ?? ($name === 'Nobody' ? '#3B3A3C' : '#8C8578')) . ";--n:{$n}'><i></i><b>{$n}</b> " . e((string)$name) . '</li>';
    }
    $sits = $p['gov']['state'] === 'sits';
    return "<div class='st-gov'><p>{$when}</p><h5>" . e($sits ? $p['gov']['head'] : 'No government') . '</h5><p>' . ($sits ? 'governs with ' . e(implode(', ', $p['gov']['parties'])) : 'Every city for itself') . "</p><ul>{$chairs}</ul></div>";
}

/** The two pictures side by side. $story: string_story(). */
function strings_story_html(array $story): string
{
    [$was, $now] = [$story['was'], $story['now']];
    if (!isset($was['sums'], $now['sums'])) {
        return "<p class='quiet'>There is no picture of how it was.</p>";
    }
    $word = $story['live'] ? 'Now' : 'When it was over';
    $o = '';
    // the sums, one line each
    $sums = '';
    foreach (['money' => ['Residents carry and bank', true], 'tills' => ['In their companies\' tills', true], 'firms' => ['Companies open', false], 'gangs' => ['Gangs of theirs', false], 'gang' => ['In a gang', false], 'wars' => ['Wars on', false], 'ill' => ['In hospital', false], 'jail' => ['In a cell', false]] as $k => [$name, $money]) {
        [$a, $b] = [(int)($was['sums'][$k] ?? 0), (int)($now['sums'][$k] ?? 0)];
        $say = fn (int $n): string => $money ? worth_short($n) : number_format($n);
        $sums .= "<li><span>{$name}</span><b>" . ($a === $b ? '' : '<i>' . $say($a) . ' to</i> ') . $say($b) . '</b>' . strings_change($a, $b, $money, in_array($k, ['wars', 'ill', 'jail'], true)) . '</li>';
    }
    $o .= "<section><h4>Before and now</h4><div class='st-govs'>" . strings_table_html($was, 'Before') . strings_table_html($now, $word) . "</div><ul class='st-sums'>{$sums}</ul></section>";
    $o .= "<div class='st-two'>" . strings_ladder('Whose word counts', $was['people'], $now['people'], 'clout', false, $word) . strings_ladder('Who is rich', $was['rich'], $now['rich'], 'money', true, $word) . '</div>';
    // the cities
    $most = max([1, ...array_map(fn (array $c): int => $c['folk'], array_merge($was['cities'], $now['cities']))]);
    $rows = '';
    foreach ($now['cities'] as $id => $c) {
        $w = $was['cities'][$id] ?? $c;
        $rows .= '<li' . ($w['runs'] !== $c['runs'] ? " class='st-new'" : '') . "><b><a href='cityhall.php?city={$id}'>" . e($c['name']) . "</a></b><span class='st-pair' aria-hidden='true'><i style='width:" . round(100 * sqrt($w['folk'] / $most), 1) . "%'></i><i style='width:" . round(100 * sqrt($c['folk'] / $most), 1) . "%'></i></span><span class='st-n'>" . ($w['folk'] === $c['folk'] ? '' : number_format($w['folk']) . ' to ') . '<b>' . number_format($c['folk']) . '</b></span>' . strings_change($w['folk'], $c['folk'])
            . '<small>' . ($w['runs'] === $c['runs'] ? ($c['runs'] === '' ? 'A caretaker' : strings_who((int)$c['don'], $c['runs'])) . ', as before' : e($w['runs'] ?: 'A caretaker') . ' out, <strong>' . ($c['runs'] === '' ? 'a caretaker' : strings_who((int)$c['don'], $c['runs'])) . '</strong> in') . ($w['trade'] !== $c['trade'] ? '. Trade was ' . MCC_STRING_TIMES[$w['trade']] . ' and is ' . MCC_STRING_TIMES[$c['trade']] : '') . '</small></li>';
    }
    $o .= "<div class='st-two'><section><h4>The cities</h4><p class='quiet'>How many residents live there, and who runs it.</p><ul class='st-rows'>{$rows}</ul></section>";
    // the gangs, those that moved first
    $most = max([1, ...array_map(fn (array $g): int => $g['members'], array_merge($was['gangs'], $now['gangs']))]);
    $gangs = [];
    foreach ($was['gangs'] + $now['gangs'] as $id => $x) {
        [$w, $c] = [$was['gangs'][$id] ?? null, $now['gangs'][$id] ?? null];
        $moved = $w === null || $c === null ? 1000 : ($w['boss'] !== $c['boss'] ? 500 : 0) + abs($w['members'] - $c['members']) * 5 + abs($w['respect'] - $c['respect']);
        $say = match (true) {
            $c === null => '<strong>Broken up.</strong> It was ' . e($w['boss_name'] ?: 'nobody') . '\'s', $w === null => '<strong>New.</strong> ' . strings_who($c['boss'], $c['boss_name']) . ' leads it',
            $w['boss'] !== $c['boss'] => e($w['boss_name'] ?: 'Nobody') . ' out, <strong>' . strings_who($c['boss'], $c['boss_name']) . '</strong> in', default => strings_who($c['boss'], $c['boss_name']) . ', as before',
        };
        $respect = $w !== null && $c !== null && $w['respect'] !== $c['respect'] ? '. Respect ' . number_format($w['respect']) . ' to ' . number_format($c['respect']) : '';
        $gangs[] = [$moved, "<li class='" . ($c === null ? 'st-gone' : ($w === null || $w['boss'] !== $c['boss'] ? 'st-new' : '')) . "'><b>" . ($c === null ? e($x['name']) : "<a href='gangs.php?action=view&amp;ID={$id}'>" . e($x['name']) . '</a>') . "</b><span class='st-pair' aria-hidden='true'><i style='width:" . round(100 * ($w['members'] ?? 0) / $most, 1) . "%'></i><i style='width:" . round(100 * ($c['members'] ?? 0) / $most, 1) . "%'></i></span><span class='st-n'>"
            . (($w['members'] ?? 0) === ($c['members'] ?? 0) ? '' : number_format($w['members'] ?? 0) . ' to ') . '<b>' . number_format($c['members'] ?? 0) . '</b></span>' . strings_change($w['members'] ?? 0, $c['members'] ?? 0) . "<small>{$say}{$respect}</small></li>"];
    }
    usort($gangs, fn (array $a, array $b): int => $b[0] <=> $a[0]);
    $more = count($gangs) - 14;
    $o .= '<section><h4>Gangs of residents</h4><p class="quiet">How many are in each, and who leads it.</p>' . ($gangs ? "<ul class='st-rows'>" . implode('', array_column(array_slice($gangs, 0, 14), 1)) . '</ul>' . ($more > 0 ? "<p class='quiet'>{$more} more, and little to say of them.</p>" : '') : "<p class='quiet'>There were none, and there are none.</p>") . '</section></div>';
    return $o;
}

/** What moved, in sentences. */
function strings_moves_html(array $story): string
{
    $o = '<section><h4>What moved</h4>';
    if ($story['moves']) {
        $li = array_map(fn (array $m): string => '<li>' . ui_icon(MCC_STRING_FIELDS[$m[0]] ?? 'flag', 20) . '<span>' . e((string)$m[1]) . '</span></li>', $story['moves']);
        $more = count($li) > MCC_STRING_FIRST + 3 ? array_splice($li, MCC_STRING_FIRST) : [];
        $o .= "<ul class='st-moves'>" . implode('', $li) . '</ul>' . ($more ? '<details class="st-rest"><summary>' . count($more) . " more, most of them in other cities</summary><ul class='st-moves'>" . implode('', $more) . '</ul></details>' : '');
    } else {
        $o .= "<p class='quiet'>" . ($story['live'] ? 'Nothing yet. Give them an hour.' : 'Nothing worth a sentence.') . '</p>';
    }
    return $o . '</section>';
}

/** The lines in the city's record since. */
function strings_lines_html(array $story): string
{
    $o = '<section><h4>On the record since</h4>';
    if (!$story['lines']) {
        return $o . "<p class='quiet'>Nothing has been written down.</p></section>";
    }
    $o .= "<ul class='st-lines'>";
    foreach ($story['lines'] as $l) {
        $o .= "<li class='w" . max(1, min(3, (int)$l['weight'])) . "'><time>" . date('D H:i', (int)$l['at']) . '</time><p>' . e((string)$l['line']) . '</p></li>';
    }
    return $o . '</ul></section>';
}

/* ---- the money ---- */

/** Whose it is, as one bar cut up. $t: the tiles of strings_eco(). */
function strings_split_html(array $t): string
{
    $parts = ['res_money' => ['Residents, on them and in the bank', '#E3B53A'], 'saved' => ['Residents, put by for a company', '#F0D9A0'], 'tills' => ['Tills of residents\' companies', '#D8793F'], 'vaults' => ['Vaults of residents\' gangs', '#B4483F'],
        'ply_money' => ['Players, on them and in the bank', '#4F9AC4'], 'ply_tills' => ['Tills of players\' companies', '#6FB58A'], 'ply_vaults' => ['Vaults of players\' gangs', '#7D7BC4']];
    $sum = fn (int $i): int => array_sum(array_map(fn (string $k): int => (int)($t[$k][$i] ?? 0), array_keys($parts)));
    $all = $sum(1);
    $bar = $list = '';
    foreach ($parts as $k => [$name, $colour]) {
        [, $n, , $was] = $t[$k];
        $bar .= $n > 0 ? "<i style='background:{$colour};flex-grow:" . max(0.4, round(100 * $n / max(1, $all), 2)) . "'></i>" : '';
        $list .= "<li style='--p:{$colour}'><b>" . worth_short($n) . '</b>' . ($was === null || $was === $n ? '' : ' ' . strings_change($was, $n, true)) . "<span>{$name}</span></li>";
    }
    return "<div class='st-split'><p class='st-all'><b>" . worth_short($all) . '</b> in the whole game' . ($t['res_money'][3] === null ? '' : ', ' . strings_change($sum(3), $all, true) . ' in a day') . "</p><div class='st-bar' aria-hidden='true'>{$bar}</div><ul>{$list}</ul></div>";
}

/** A line over the days: 1000 by 260, its lowest and highest written beside it. $points: string_eco_line(). */
function strings_chart(array $points, bool $money, string $what): string
{
    if (count($points) < 2) {
        return "<p class='st-none'>It is counted once an hour. The line begins with the second count.</p>";
    }
    $say = fn (int $n): string => $money ? worth_short($n) : number_format($n);
    $n = array_column($points, 1);
    [$low, $high] = [min($n), max($n)];
    [$from, $to] = [$points[0][0], end($points)[0]];
    $room = max(1, $high - $low);
    $x = fn (int $t): float => round(1000 * ($t - $from) / max(1, $to - $from), 1);
    $y = fn (int $v): float => round(236 - 212 * ($v - $low) / $room, 1);
    $line = implode(' ', array_map(fn (array $p): string => $x($p[0]) . ',' . $y($p[1]), $points));
    $days = $tips = '';
    for ($d = strtotime('tomorrow', $from), $each = max(1, (int)ceil(($to - $from) / 86400 / 7)); $d < $to; $d = strtotime("+{$each} days", $d)) {
        $days .= "<path class='g' d='M{$x($d)} 0V260'/>";
    }
    $wide = 1000 / count($points);
    foreach ($points as [$t, $v]) {
        $tips .= "<g><rect x='" . round($x($t) - $wide / 2, 1) . "' y='0' width='" . round($wide, 1) . "' height='260'/><title>" . date('D j M, H:i', $t) . ': ' . $say($v) . '</title></g>';
    }
    return "<figure class='st-chart'><div class='st-axis'><span>" . $say($high) . '</span><span>' . $say($low) . "</span></div><svg viewBox='0 0 1000 260' preserveAspectRatio='none' role='img' aria-label='" . e($what . ', from ' . $say($n[0]) . ' to ' . $say(end($n))) . "'>{$days}<path class='g' d='M0 24H1000M0 236H1000'/><polygon points='0,260 {$line} 1000,260'/><polyline points='{$line}'/>{$tips}</svg><figcaption><span>" . date('j F', $from) . '</span><span>' . e($what) . ': <b>' . $say(end($n)) . '</b> ' . strings_change($n[0], end($n), $money) . '</span><span>' . date('j F, H:i', $to) . '</span></figcaption></figure>';
}

/** What came and went this week, in four lists. $flows: resident_figures(). */
function strings_flows_html(array $flows): string
{
    $names = MCC_RESIDENT_BOOK;
    $o = '';
    foreach (['Made' => ['in', ['wages', 'crimes', 'contracts', 'shares', 'arrived']], 'Spent and gone' => ['out', ['gear', 'stock', 'living', 'medicine', 'fines', 'prices']], 'To players, less what was taken' => ['ply', [...MCC_RESIDENT_TO_PLAYERS, 'mugged']], 'Moved from one pocket to another' => ['mid', ['firms', 'savings', 'dues', 'deposit', 'toll', 'relief']]] as $title => [$class, $kinds]) {
        $has = [];
        foreach ($kinds as $k) {
            ($flows[$k][1] ?? 0) !== 0 && $has[$k] = $flows[$k][1];
        }
        // what the residents made or paid is above nothing in its own list; what goes the other way there is below it
        $sign = $class === 'out' ? -1 : 1;
        uasort($has, fn (int $a, int $b): int => abs($b) <=> abs($a));
        $most = max([1, ...array_map(abs(...), $has)]);
        $list = '';
        foreach ($has as $k => $n) {
            $list .= '<li><span>' . e($names[$k] ?? $k) . "</span><b>" . ($class !== 'mid' && $n * $sign < 0 ? '&minus;' : '') . worth_short(abs($n)) . "</b><i style='width:" . max(0.5, round(100 * abs($n) / $most, 1)) . "%'></i></li>";
        }
        $sum = array_sum($has) * $sign;
        $o .= "<section class='st-f-{$class}'><h5>{$title}</h5>" . ($class === 'mid' ? '' : '<p>' . ($sum < 0 ? '&minus;' : '') . worth_short(abs($sum)) . '</p>') . ($list === '' ? "<p class='quiet'>Nothing this week.</p>" : "<ul>{$list}</ul>") . '</section>';
    }
    return "<div class='st-flows'>{$o}</div>";
}
