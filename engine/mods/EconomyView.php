<?php
declare(strict_types=1);

/**
 * LMCodes: the cost of living, as everybody may read it (economy.php). It only reads: the day is worked out in EconomyDay.php, and what the figures mean is said at the head of Economy.php.
 *
 * A figure of 1000 is shown as $100: what a hundred dollars' worth of living costs now, and what a hundred dollars' worth of work fetches. Nothing on the page is a price a player pays.
 */
const MCC_ECON_VIEW = ['now' => 'Today', 'cities' => 'Cities', 'reserve' => 'Reserve', 'record' => 'Record', 'how' => 'How it works'];
const MCC_ECON_VIEW_DAYS = 30;             // what a line goes back
const MCC_ECON_VIEW_LINES = 40;            // of the record, on a page
const MCC_ECON_VIEW_ICONS = ['bread' => 'leaf', 'rent' => 'home', 'fuel' => 'barrel', 'medicine' => 'cross'];
const MCC_ECON_VIEW_SOUND = ['open' => ['Open', 'good'], 'shaky' => ['Shaky', 'gold'], 'run' => ['A run on it', 'bad'], 'failed' => ['Failed', 'bad']];
const MCC_ECON_VIEW_FEW = 25;              // under so many who want work, a hundredth is nobody
const MCC_ECON_VIEW_LOADS = 4;             // short cities that are named to somebody with freight to sell

/** 1120 as $112. */
function econ_view_hundred(int $n): string
{
    return '$' . number_format($n / 10);
}

/** How far from the usual a figure is, in words: "12% above the usual". */
function econ_view_usual(int $n, string $up = 'above the usual', string $down = 'below the usual'): string
{
    $by = (int)round($n / 10) - 100;                  // of the figure as it is shown, so that the two agree
    return $by === 0 ? 'as usual' : abs($by) . '% ' . ($by > 0 ? $up : $down);
}

/** A great deal of money, short: $10.4bn. */
function econ_view_money(int|float $n): string
{
    return abs($n) >= 1e7 ? worth_short(round($n, 2 - (int)floor(log10(abs($n))))) : worth_short($n);
}

/** What has changed between two figures, as a small line under one of them. */
function econ_view_since(int|float $now, int|float|null $was, string $unit = ''): string
{
    if ($was === null) {
        return '';
    }
    $by = round($now - $was, 1);
    return '<small>' . ($by == 0 ? 'as it was a week ago' : ($by > 0 ? 'up ' : 'down ') . (string)abs($by) . "{$unit} in a week") . '</small>';
}

/** Out of a hundred who want work, how many have none. */
function econ_view_idle(array $row): float
{
    return function_exists('econ_idle') ? econ_idle($row) : ((int)($row['able'] ?? 0) > 0 ? max(0.0, 100 - 100 * (int)$row['jobs'] / (int)$row['able']) : 0.0);
}

/** The same as it is written: in the hundred, or by heads where there are too few of them for that to mean anything. */
function econ_view_idle_said(array $row): string
{
    $able = (int)$row['able'];
    return $able < MCC_ECON_VIEW_FEW ? max(0, $able - (int)$row['jobs']) . " of {$able}" : round(econ_view_idle($row)) . '%';
}

/** The days of one city, oldest first, no later than the last that is finished. One query for every line on the page. */
function econ_view_days(int $city, int $last, int $days = MCC_ECON_VIEW_DAYS): array
{
    global $db;
    return $db->all('SELECT `day`, `cost`, `wage`, `rent`, `folk`, `able`, `jobs`, `came`, `went`, `homes`, `money`, `rate` FROM `v4_econ_days` WHERE `city` = ? AND `day` > ? AND `day` <= ? ORDER BY `day`', [$city, $last - $days, $last]);
}

/** One thing out of econ_view_days(), ready for a line: [[day, figure], ...]. */
function econ_view_line(array $days, string|callable $what): array
{
    return array_map(fn (array $d): array => [(int)$d['day'], is_string($what) ? (int)$d[$what] : $what($d)], $days);
}

function econ_view_date(int $day, string $how = 'j M'): string
{
    return gmdate($how, $day * 86400);
}

/**
 * Lines over the days, against one scale. $lines: [['name' =>, 'points' => [[day, n], ...]], ...], two at most, over the same days. $say: fn (n): string. $o: 'usual' a figure to rule a line at,
 * 'gap' true to shade what lies between the two lines, 'step' true for what moves in jumps, 'low' a figure the scale goes down to, 'small' for one of two side by side.
 */
function econ_view_chart(string $title, array $lines, callable $say, array $o = []): string
{
    $main = $lines[0]['points'];
    if (count($main) < 2) {
        return "<figure class='ec-chart'><h4>{$title}</h4><p class='quiet'>A figure is put down once a day. The line begins with the second one.</p></figure>";
    }
    $all = array_merge(...array_map(fn (array $l): array => array_column($l['points'], 1), $lines));
    $all[] = $o['usual'] ?? $all[0];
    $all[] = $o['low'] ?? $all[0];
    [$low, $high] = [min($all), max($all)];
    $room = max(($high - $low) * .1, abs($high) * .01, .5);
    [$min, $max] = [$low >= 0 ? max(0, $low - $room) : $low - $room, $high + $room];
    [$x0, $x1] = [$main[0][0], end($main)[0]];
    $x = fn (float $d): float => round(1000 * ($d - $x0) / ($x1 - $x0), 1);
    $y = fn (float $v): float => round(300 * (1 - ($v - $min) / ($max - $min)), 1);
    $axis = $g = '';
    foreach (worth_ruling($min, $max) as $v) {
        $axis .= "<span style='top:" . round($y($v) / 3, 1) . "%'>" . $say($v) . '</span>';
        $g .= "<path class='r' d='M0 {$y($v)}H1000'/>";
    }
    if (isset($o['usual'])) {
        $g .= "<path class='u' d='M0 {$y($o['usual'])}H1000'/>";
    }
    if (($o['gap'] ?? false) && count($lines) === 2) {
        $sides = ['over' => '', 'under' => ''];
        foreach ($main as $i => [$d, $a]) {
            $b = $lines[1]['points'][$i][1];
            if ($i > 0) {
                [$pd, $pa, $pb] = $was;
                if (($pa - $pb) * ($a - $b) < 0) {                      // they cross in between: a corner for each side
                    $t = ($pa - $pb) / (($pa - $pb) - ($a - $b));
                    [$cd, $cv] = [$pd + ($d - $pd) * $t, $pa + ($a - $pa) * $t];
                    $sides[$pa > $pb ? 'over' : 'under'] .= "M{$x($pd)} {$y($pa)}L{$x($cd)} {$y($cv)} {$x($pd)} {$y($pb)}z";
                    $sides[$a > $b ? 'over' : 'under'] .= "M{$x($d)} {$y($a)}L{$x($cd)} {$y($cv)} {$x($d)} {$y($b)}z";
                } elseif ($pa !== $pb || $a !== $b) {
                    $sides[$pa + $a > $pb + $b ? 'over' : 'under'] .= "M{$x($pd)} {$y($pa)}L{$x($d)} {$y($a)} {$x($d)} {$y($b)} {$x($pd)} {$y($pb)}z";
                }
            }
            $was = [$d, $a, $b];
        }
        foreach ($sides as $side => $path) {
            $g .= $path === '' ? '' : "<path class='{$side}' d='{$path}'/>";
        }
    }
    $ends = [];
    foreach ($lines as $i => $l) {
        $d = '';
        foreach ($l['points'] as $n => [$day, $v]) {
            $d .= $n === 0 ? "M{$x($day)} {$y($v)}" : (($o['step'] ?? false) ? "H{$x($day)}V{$y($v)}" : "L{$x($day)} {$y($v)}");
        }
        $g .= "<path class='l l{$i}' d='{$d}'/>";
        $ends[$i] = $y(end($l['points'])[1]) / 3;
    }
    // what each comes to is written at its end; two that end close together are moved apart
    $at = $ends;
    $half = ($o['small'] ?? false) ? 11.5 : 8.5;
    if (count($at) === 2 && abs($at[0] - $at[1]) < 2 * $half) {
        $mid = max($half, min(100 - $half, array_sum($at) / 2));
        $up = $at[0] <= $at[1] ? 0 : 1;
        $at = [$up => $mid - $half, 1 - $up => $mid + $half];
    }
    $said = $names = '';
    foreach ($lines as $i => $l) {
        $said .= "<b class='n{$i}' style='top:" . round(max(4, min(96, $at[$i])), 1) . "%'>" . $say(end($l['points'])[1]) . (count($lines) > 1 ? "<small>{$l['name']}</small>" : '') . "</b><i class='n{$i}' style='top:" . round($ends[$i], 1) . "%'></i>";
        $names .= ($i ? '; ' : '') . $l['name'] . ' from ' . $say($l['points'][0][1]) . ' to ' . $say(end($l['points'])[1]);
    }
    $wide = 1000 / count($main);
    foreach ($main as $i => [$day, $v]) {
        $tip = econ_view_date($day, 'D j M');
        foreach ($lines as $l) {
            $tip .= "\n{$l['name']}: " . $say($l['points'][$i][1]);
        }
        $g .= "<g><rect x='" . round($x($day) - $wide / 2, 1) . "' y='0' width='" . round($wide, 1) . "' height='300'/><path d='M{$x($day)} 0V300'/><title>" . $tip . '</title></g>';
    }
    $rows = array_map(fn (int $i): array => [econ_view_date($main[$i][0], 'j M'), ...array_map(fn (array $l): string => $say($l['points'][$i][1]), $lines)], array_reverse(array_keys($main)));
    return "<figure class='ec-chart" . (($o['small'] ?? false) ? ' small' : '') . "'><h4>{$title}</h4><div class='plot'><div class='ax'>{$axis}</div><svg viewBox='0 0 1000 300' preserveAspectRatio='none' role='img' aria-label='" . $names . ', from ' . econ_view_date($x0, 'j F') . ' to ' . econ_view_date($x1, 'j F') . "'>{$g}</svg><div class='ends' aria-hidden='true'>{$said}</div></div><div class='days'><span>" . econ_view_date($x0) . '</span><span>' . econ_view_date($x1) . '</span></div>'
        . (isset($o['note']) ? "<figcaption>{$o['note']}</figcaption>" : '') . worth_table('The same in figures', ['Day', ...array_column($lines, 'name')], $rows) . '</figure>';
}

/** Prices against pay, the line that matters most. */
function econ_view_gap(array $days, string $where, bool $first = true): string
{
    return econ_view_chart($first ? "Prices against pay, {$where}" : $where, [['name' => 'Living', 'points' => econ_view_line($days, 'cost')], ['name' => 'Pay', 'points' => econ_view_line($days, 'wage')]], fn (float $n): string => '$' . number_format($n / 10),
        ['usual' => 1000, 'gap' => true, 'note' => "What was \$100 of living, and what was \$100 of work. The dotted rule is the usual for both. <span class='k-over'>Shaded red</span> when living costs more than pay will buy, <span class='k-under'>green</span> when pay is ahead."]);
}

/** The four things a day of living is made of, each on a rule with the usual marked on it, and under it what moves it, the weightiest first. */
function econ_view_goods(array $row): string
{
    $why = [];
    foreach ((array)($row['st']['why'] ?? []) as [$words, $much, $good]) {
        $why[(string)$good][(string)$words] = (int)$much;
    }
    foreach ($why as &$of) {
        uasort($of, fn (int $a, int $b): int => abs($b) <=> abs($a));
    }
    unset($of);
    $at = fn (int $v): float => round(100 * (max(MCC_ECON_LOW, min(MCC_ECON_HIGH, $v)) - MCC_ECON_LOW) / (MCC_ECON_HIGH - MCC_ECON_LOW), 1);
    $o = "<ul class='ec-goods'>";
    foreach (MCC_ECON_NAMES as $good => $name) {
        $n = (int)$row[$good];
        [$from, $to] = [min($at($n), $at(1000)), max($at($n), $at(1000))];
        $o .= "<li class='" . ($n > 1004 ? 'dear' : ($n < 996 ? 'cheap' : 'even')) . "'>" . ui_icon(MCC_ECON_VIEW_ICONS[$good], 22) . "<span>{$name}</span><b>" . econ_view_hundred($n) . "</b><i class='rail' aria-hidden='true'><i style='left:{$from}%;width:" . max(.8, $to - $from) . "%'></i><u style='left:" . $at(1000) . "%'></u></i><small>" . ucfirst(econ_view_usual($n, 'dearer than usual', 'cheaper than usual')) . '</small>';
        foreach (array_slice($why[$good] ?? [], 0, 3, true) as $words => $much) {
            $o .= "<em class='" . ($much > 0 ? 'up' : 'down') . "'>" . text_show($words) . "<span class='vh'>" . ($much > 0 ? ', which makes it dearer' : ', which makes it cheaper') . '</span></em>';
        }
        $o .= '</li>';
    }
    return $o . '</ul>' . ($why ? "<p class='quiet'>A plus pushes the price up and a minus brings it down, the strongest first.</p>" : '');
}

/** In a sentence, how living is. */
function econ_view_headline(array $row, ?float $week, string $where = ''): string
{
    $n = (int)$row['cost'];
    $is = match (true) {
        $n >= 1250 => 'very dear', $n >= 1040 => 'dear', $n <= 850 => 'very cheap', $n <= 960 => 'cheap', default => '',
    };
    $goes = $week === null ? '' : ($week >= .3 ? 'getting dearer' : ($week <= -.3 ? 'getting cheaper' : 'holding still'));
    $head = $is === '' ? "Living{$where} costs about what it always has" : "Living{$where} is {$is}";
    return $head . ($goes === '' ? '' : ($is === '' && $goes !== 'holding still' ? ', but it is ' : ($is === '' ? ', and it is ' : ' and ')) . $goes) . '.';
}

/** What a hundred dollars and a day's work come to, in the next sentence. */
function econ_view_second(array $row): string
{
    [$cost, $wage] = [(int)$row['cost'], (int)$row['wage']];
    $buys = (int)round(100 * $wage / max(1, $cost));
    return 'What residents usually get for $100 costs them <b>' . econ_view_hundred($cost) . '</b> now. Work that usually pays $100 pays <b>' . econ_view_hundred($wage) . '</b>. '
        . ($buys >= 102 ? 'So a day\'s pay buys ' . ($buys - 100) . '% more than usual.' : ($buys <= 98 ? 'So a day\'s pay buys ' . (100 - $buys) . '% less than usual.' : 'So a day\'s pay goes about as far as ever.'));
}

/** The figures beside the headline. $was: the same row a week before, or null. */
function econ_view_figures(array $row, ?array $was, ?float $week, bool $all = true): string
{
    $idle = econ_view_idle($row);
    $list = [
        ['Prices, in a week', $week === null ? '<b>Not yet</b><small>it takes a week to say</small>' : '<b>' . ($week > 0 ? '+' : ($week < 0 ? '&minus;' : '')) . number_format(abs($week), 1) . '%</b><small>' . (abs($week) < .05 ? 'no change' : ($week > 0 ? 'dearer' : 'cheaper')) . '</small>'],
        ['Out of work', (int)$row['able'] < 1 ? '<b>None</b><small>nobody is looking</small>' : '<b>' . econ_view_idle_said($row) . '</b>' . ((int)$row['able'] < MCC_ECON_VIEW_FEW ? '<small>who want it</small>' : econ_view_since(round($idle, 1), $was ? round(econ_view_idle($was), 1) : null, ' points'))],
        $all ? ['The Reserve\'s rate', '<b>' . ($rate = (int)econ_bank()['rate'] / 10) . '%</b>' . econ_view_since($rate, $was ? (int)$was['rate'] / 10 : null, ' points')] : ['Rent', '<b>' . econ_view_hundred((int)$row['rent']) . '</b><small>' . econ_view_usual((int)$row['rent']) . '</small>'],
        ['Trades on strike', '<b>' . ((int)$row['strikes'] ?: 'None') . '</b>' . ((int)$row['strikes'] ? '<small>' . ($all ? 'in all the cities' : 'here') . '</small>' : '')],
    ];
    return "<dl class='ec-figures'>" . implode('', array_map(fn (array $f): string => "<div><dt>{$f[0]}</dt><dd>{$f[1]}</dd></div>", $list)) . '</dl>';
}

/**
 * Where a crate earns more today because the city is short of what is in it: [[city, percent, [names of crates]], ...], the best first. What may be carried there is for trade.php to say. $level: whose
 * crates; what they cannot buy yet is not named. No query.
 */
function econ_view_freight(array $names, int $level): array
{
    $kinds = [];
    foreach (defined('MCC_ECON_LOADS') ? MCC_ECON_LOADS : [] as $crate => $good) {
        if (isset(MCC_TRADE_GOODS[$crate]) && (MCC_TRADE_GOODS[$crate][3] <= max($level, 1) || !isset($kinds[$good]))) {
            $kinds[$good][$crate] = strtolower(MCC_TRADE_GOODS[$crate][0]);
        }
    }
    $out = [];
    $homes = trade_homes();
    foreach (array_keys($names) as $id) {
        foreach ($kinds as $good => $crates) {
            $by = round((econ_freight($good, $id) - 1) * 100, 1);
            $crates = array_values(array_filter($crates, fn (string $c): bool => ($homes[$c] ?? 0) !== $id, ARRAY_FILTER_USE_KEY));       // where it is made nobody pays extra for it
            if ($by >= 1 && $crates) {
                $out[] = [$id, $by, $crates];
            }
        }
    }
    usort($out, fn (array $a, array $b): int => $b[1] <=> $a[1]);
    return $out;
}

/** What it means for whoever is reading. $city: only that one, or 0. */
function econ_view_you(array $names, int $level, int $city = 0): string
{
    $loads = econ_view_freight($city > 0 ? [$city => $names[$city]] : $names, $level);
    if ($loads) {
        $say = '';
        foreach (array_slice($loads, 0, MCC_ECON_VIEW_LOADS) as [$id, $by, $crates]) {
            $say .= '<li><span>' . ($city > 0 ? '' : '<b>' . text_show($names[$id]) . '</b>, ') . econ_view_and(array_map(e(...), array_slice($crates, 0, 3)), 'or') . "</span><b>+{$by}%</b></li>";
        }
        $li[] = ['crate', $city > 0 ? text_show($names[$city]) . ' pays more for freight today' : 'Short cities pay more for freight', "What you make on a crate there, over what it usually costs, is up by this much. A city that has plenty takes nothing off.<ul>{$say}</ul>The port and the night roads pay it too. <a href='trade.php'>Freight</a>" . ($level < (MCC_PLACE_LEVELS['trade.php'] ?? 1) ? ', from level ' . MCC_PLACE_LEVELS['trade.php'] : '') . '.'];
    } else {
        $li[] = ['crate', $city > 0 ? 'Nothing extra for freight here today' : 'No city is short enough to pay extra', "When one runs short of bread, fuel or medicine, <a href='trade.php'>freight</a> of that sort makes you up to " . MCC_ECON_FREIGHT / 10 . '% more there, over what the crate usually costs. Look again tomorrow.'];
    }
    $booms = $slumps = [];
    foreach (function_exists('big_pulses') ? big_pulses() : [] as $id => $p) {
        if (isset($names[$id]) && ($city === 0 || $id === $city)) {
            $p['state'] === 'boom' && $booms[] = "<a href='follow.php?city={$id}'>" . text_show($names[$id]) . '</a>';
            $p['state'] === 'slump' && $slumps[] = "<a href='follow.php?city={$id}'>" . text_show($names[$id]) . '</a>';
        }
    }
    if ($booms) {
        $li[] = ['briefcase', 'Trade is booming in ' . econ_view_and($booms), 'A shift at a job there pays you ' . MCC_BIG_BOOM_PAY . '% more while it lasts.'];
    }
    if ($slumps) {
        $li[] = ['briefcase', 'Trade is bad in ' . econ_view_and($slumps), 'There is a slump on, and it takes something off whatever residents\' companies would have made. Your own shift pays what it always did.'];
    }
    $li[] = ['shield', 'You are never charged for any of it', 'The bread, the rent and the losses are the residents\'. Your money, your company, your bank and what the shops ask of you are not in these figures.'];
    return "<section class='ec-you'><h4>What it means for you</h4><ul>" . implode('', array_map(fn (array $l): string => '<li>' . ui_icon($l[0], 22) . "<div><b>{$l[1]}</b><div>{$l[2]}</div></div></li>", $li)) . '</ul></section>';
}

/** "a, b and c", and no more than four by name. */
function econ_view_and(array $words, string $and = 'and'): string
{
    $more = count($words) - 4;
    $words = array_slice($words, 0, 4);
    if ($more > 0) {
        return implode(', ', $words) . " and {$more} more";
    }
    $last = array_pop($words);
    return $words ? implode(', ', $words) . " {$and} {$last}" : (string)$last;
}

/** The public record, newest first. $city: 0 for all of it. */
function econ_view_log(int $city = 0, int $n = 6, int $before = 0): array
{
    global $db;
    [$where, $with] = [$city > 0 ? '`city` = ?' : '1 = 1', $city > 0 ? [$city] : []];
    if ($before > 0) {
        $where .= ' AND `id` < ?';
        $with[] = $before;
    }
    return $db->all("SELECT `id`, `at`, `city`, `line` FROM `v4_econ_log` WHERE {$where} ORDER BY " . ($city > 0 ? '`at` DESC, ' : '') . "`id` DESC LIMIT {$n}", $with);
}

function econ_view_log_html(array $lines, array $names, int $in = 0, int $h = 5): string
{
    $o = '';
    $day = '';
    foreach ($lines as $l) {
        $on = date('j F', (int)$l['at']);
        if ($on !== $day) {
            $o .= ($day === '' ? '' : '</ul></div>') . "<div class='ec-day'><h{$h}>" . ($on === date('j F') ? 'Today' : ($on === date('j F', strtotime('yesterday')) ? 'Yesterday' : $on)) . "</h{$h}><ul>";
            $day = $on;
        }
        $city = (int)$l['city'];
        $o .= '<li>' . text_show($l['line']) . (isset($names[$city]) && $city !== $in && !str_contains((string)$l['line'], (string)$names[$city]) ? ' <small>' . text_show($names[$city]) . '</small>' : '') . '</li>';
    }
    return $day === '' ? "<p class='quiet'>Nothing worth writing down has happened yet.</p>" : "<div class='ec-log'>{$o}</ul></div></div>";
}

/** All the cities side by side. $rows, $was: city => row, now and a week before. */
function econ_view_cities(array $rows, array $was, array $names, int $here): string
{
    $rows = array_intersect_key($rows, $names);
    $pick = fn (callable $of, callable $which): int => (int)array_search($which($m = array_map($of, $rows)), $m, true);
    $cost = fn (array $r): int => (int)$r['cost'];
    $link = fn (int $id): string => "<a href='economy.php?city={$id}'>" . text_show($names[$id]) . '</a>';
    [$dear, $cheap, $idle] = [$pick($cost, max(...)), $pick($cost, min(...)), $pick(fn (array $r): float => (int)$r['able'] >= MCC_ECON_VIEW_FEW ? econ_view_idle($r) : 101.0, min(...))];
    $o = "<p class='lede'>Living is dearest in {$link($dear)} and cheapest in {$link($cheap)}. " . ((int)$rows[$idle]['able'] >= MCC_ECON_VIEW_FEW ? "Work is easiest to find in {$link($idle)}." : '') . '</p>'
        . "<p class='ec-key'><span class='c'>Living</span><span class='w'>Pay</span> <span>A red bar is what pay does not cover. The rule marks the usual \$100.</span></p>"
        . "<table class='ec-cities'><thead><tr><th scope='col'>City</th><th scope='col'>Living against pay</th><th scope='col'>Living</th><th scope='col'>Pay</th><th scope='col'>No work</th><th scope='col'>Rent</th><th scope='col'>Moved</th><th scope='col'>Strikes</th></tr></thead><tbody>";
    $ends = [1000, ...array_map($cost, $rows), ...array_map(fn (array $r): int => (int)$r['wage'], $rows)];          // the rule is as long as today needs it to be
    [$low, $long] = [min($ends) - 15, max(120, max($ends) - min($ends) + 30)];
    $at = fn (int $v): float => round(100 * ($v - $low) / $long, 1);
    foreach ($names as $id => $name) {
        if (!isset($rows[$id])) {
            continue;
        }
        $r = $rows[$id];
        [$c, $w] = [$at((int)$r['cost']), $at((int)$r['wage'])];
        $moved = (int)$r['came'] - (int)$r['went'];
        $by = isset($was[$id]) ? (int)round(((int)$r['cost'] - (int)$was[$id]['cost']) / 10) : 0;
        $o .= '<tr' . ($id === $here ? " class='here'" : '') . "><th scope='row'>{$link($id)}" . ($id === $here ? '<small>you are here</small>' : '') . "</th><td class='span'><span aria-hidden='true' class='" . ($c > $w ? 'over' : 'under') . "'><u style='left:" . $at(1000) . "%'></u><i style='left:" . min($c, $w) . '%;width:' . round(abs($c - $w), 1) . "%'></i><b class='c' style='left:{$c}%'></b><b class='w' style='left:{$w}%'></b></span></td>"
            . "<td data-th='Living'>" . econ_view_hundred((int)$r['cost']) . ($by === 0 ? '' : ' <small>' . ($by > 0 ? 'up' : 'down') . ' $' . abs($by) . '</small>') . "</td><td data-th='Pay'>" . econ_view_hundred((int)$r['wage']) . "</td><td data-th='No work'>" . ((int)$r['able'] < 1 ? "<span class='quiet'>none</span>" : econ_view_idle_said($r)) . "</td><td data-th='Rent'>" . econ_view_hundred((int)$r['rent']) . "</td><td data-th='Moved'>" . ($moved === 0 ? '0' : ($moved > 0 ? '+' : '&minus;') . abs($moved)) . "</td><td data-th='Strikes'>" . ((int)$r['strikes'] ?: '<span class="quiet">none</span>') . '</td></tr>';
    }
    return $o . "</tbody></table><p class='quiet'>Living and pay are out of a usual \$100, with the change in a week. No work: out of a hundred who want a day's work on a payroll. Moved: who came to live there today, less who left. Press a city for all of it.</p>";
}

/** Strikes, newest first. */
function econ_view_strikes(array $strikes, int $city = 0): string
{
    $o = '';
    foreach (array_slice($strikes, 0, 8) as $s) {
        $kind = 'The ' . ((defined('MCC_ECON_HANDS') ? MCC_ECON_HANDS : [])[$s['kind']] ?? 'hands');
        $on = $s['state'] === 'on';
        $o .= '<li><b>' . e($kind) . '</b>' . " <span class='tag" . ($on ? ' bad' : '') . "'>" . ($on ? 'out now' : 'over') . '</span><small>'
            . number_format((int)$s['hands']) . ((int)$s['hands'] === 1 ? ' person' : ' people') . ' at ' . number_format((int)$s['firms']) . ((int)$s['firms'] === 1 ? ' company' : ' companies') . ', since ' . econ_view_date((int)$s['from']) . '. They asked for ' . (int)$s['asked'] . '% more' . ($on ? '.' : ((int)$s['got'] > 0 ? ' and got ' . (int)$s['got'] . '%.' : ' and went back with nothing.')) . '</small></li>';
    }
    if ($city > 0 && (nation_unrest_told()['strike'][$city] ?? 0) > time() && !nation_player($city)) {
        $o = "<li><b>Everybody</b> <span class='tag bad'>out now</span><small>It is a general strike, and it is about the Don and not about the price of bread. <a href='nations.php'>Foreign Affairs</a></small></li>" . $o;
    }
    return $o === '' ? "<p class='quiet'>No trade has walked out here in the last fortnight.</p>" : "<ul class='ec-list'>{$o}</ul>";
}

/** One city, all of it. */
function econ_view_city(int $city, array $row, ?array $was, ?float $week, array $names, int $level): string
{
    $name = text_show($names[$city]);
    $days = econ_view_days($city, (int)$row['day']);
    $only = count($names) === 1;
    $ids = array_keys($names);
    $n = (int)array_search($city, $ids, true);
    $o = $only ? '' : "<nav class='ec-near' aria-label='Other cities'><a href='economy.php?v=cities'>All cities</a><span><a href='economy.php?city=" . ($p = $ids[($n + count($ids) - 1) % count($ids)]) . "'>" . text_show($names[$p]) . "</a><a href='economy.php?city=" . ($p = $ids[($n + 1) % count($ids)]) . "'>" . text_show($names[$p]) . '</a></span></nav>';
    $o .= "<section class='ec-head'><p class='h'>" . econ_view_headline($row, $week, " in {$name}") . '</p><p>' . econ_view_second($row) . '</p>' . econ_view_figures($row, $was, $week, false) . '</section>'
        . econ_view_gap($days, "in {$name}");
    $trade = (int)$row['trade'];
    $pulse = function_exists('big_pulse') ? big_pulse($city)['state'] : 'even';
    $o .= "<div class='ec-two'><section><h4>Four prices, and why</h4>" . econ_view_goods($row) . '</section><div><section><h4>How companies do</h4><p>Residents\' companies take ' . ((int)round($trade / 10) === 100 ? 'what they usually would' : '<b>' . econ_view_usual($trade, 'more than usual', 'less than usual') . '</b>') . ' for the times they live in. '
        . match ($pulse) {
            'boom' => 'Trade is booming on top of it.', 'slump' => 'Trade is in a slump as well.', default => 'Trade is neither booming nor in a slump.',
        } . " <a href='follow.php?city={$city}'>Who pays whom there</a>.</p><p class='quiet'>A company with a player in it is left out of this, good or bad.</p></section><section><h4>Strikes</h4>" . econ_view_strikes(function_exists('econ_strikes') ? econ_strikes($city) : [], $city) . '</section></div></div>';
    // homes, and who comes and goes
    [$folk, $homes, $building] = [(int)$row['folk'], (int)$row['homes'], (int)$row['building']];
    $spare = $homes - $folk;
    $since = array_slice($days, -7);
    [$came, $went] = [array_sum(array_column($since, 'came')), array_sum(array_column($since, 'went'))];
    $o .= "<div class='ec-two'><section>" . econ_view_chart('Room to live', [['name' => 'Homes', 'points' => econ_view_line($days, 'homes')], ['name' => 'People', 'points' => econ_view_line($days, 'folk')]], fn (float $n): string => number_format($n), ['small' => true])
        . '<p>' . ($spare >= 0 ? number_format($spare) . ' of ' . number_format($homes) . ' homes stand empty' . (defined('MCC_ECON_FULL') ? ', where ' . round(100 - 100 * MCC_ECON_FULL) . ' in the hundred is ordinary' : '') : number_format(-$spare) . ' more people than homes, so somebody is on a sofa') . ($building > 0 ? '. ' . number_format($building) . ' more are being built.' : '. Nothing is being built.') . '</p><p>' . ($came + $went === 0 ? 'Nobody has moved here or away in the last ' . (count($since) === 1 ? 'day' : count($since) . ' days') : 'In the last ' . (count($since) === 1 ? 'day' : count($since) . ' days') . ' <b>' . number_format($came) . '</b> came here to live and <b>' . number_format($went) . '</b> left') . ($came === $went ? '.' : ($came > $went ? '. A place people move to sees its rents go up.' : '. Empty rooms bring rents down.')) . '</p></section>'
        . '<section>' . ((int)$row['able'] < 1 ? "<h4>Out of work</h4><p>No company of the residents' keeps a payroll here, so nobody is looking for a place on one.</p>" : econ_view_chart('Out of work', [['name' => 'Out of work', 'points' => econ_view_line($days, econ_view_idle(...))]], fn (float $n): string => round($n, 1) . '%', ['small' => true, 'low' => 0])
        . '<p>' . number_format(max(0, (int)$row['able'] - (int)$row['jobs'])) . ' of the ' . number_format((int)$row['able']) . ' who want a day\'s work have none. The other ' . number_format((int)$row['jobs']) . ' are on a payroll.</p>') . '</section></div>';
    return $o . econ_view_you($names, $level, $city) . "<section><h4>Lately in {$name}</h4>" . econ_view_log_html(econ_view_log($city), $names, $city) . '</section>';
}

/** How sound a savings house is, in a word. */
function econ_view_health(int $n): string
{
    return $n >= 75 ? 'Sound' : ($n >= 55 ? 'Sound enough' : ($n >= 35 ? 'Not very sound' : 'Not sound'));
}

/** The Reserve, and the houses residents save with. */
function econ_view_reserve(array $row): string
{
    $r = function_exists('econ_bank') ? econ_bank() : [];
    [$rate, $want] = [(int)($r['rate'] ?? $row['rate']), (int)($r['want'] ?? $row['rate'])];
    $calm = (int)($r['calm'] ?? 70);
    $days = econ_view_days(0, (int)$row['day']);
    $o = "<section class='ec-head'><p class='h'>The Reserve's rate is " . $rate / 10 . '%.</p><p>' . match (true) {
        $want > $rate => 'It is on its way up to ' . $want / 10 . '%, a little each day.', $want < $rate => 'It is on its way down to ' . $want / 10 . '%, a little each day.',
        $rate > MCC_ECON_RATE[2] => 'That is dear money. Residents save more, companies build less, and prices are slow to climb.', $rate < MCC_ECON_RATE[2] => 'That is cheap money. Residents spend, companies build, and sooner or later prices notice.',
        default => 'That is the ordinary rate. It does nothing in particular, which is what it is for.',
    } . ' It is what residents\' companies pay to borrow. Your bank and your loans take no notice of it.</p>'
        . "<dl class='ec-figures'><div><dt>Trust in money</dt><dd><b>" . ($calm >= 65 ? 'Good' : ($calm >= 45 ? 'Fair' : ($calm >= 25 ? 'Low' : 'Very low'))) . "</b><small>{$calm} out of 100</small></dd></div><div><dt>Money about</dt><dd><b>" . ((int)$row['money'] > 0 ? econ_view_money((int)$row['money']) : 'Not counted') . '</b><small>residents and their companies</small></dd></div>'
        . '<div><dt>Printed, ever</dt><dd><b>' . econ_view_money((int)($r['printed'] ?? 0)) . '</b></dd></div><div><dt>Burnt, ever</dt><dd><b>' . econ_view_money((int)($r['burnt'] ?? 0)) . '</b></dd></div></dl></section>'
        . "<div class='ec-two'><section>" . econ_view_chart('The rate', [['name' => 'Rate', 'points' => econ_view_line($days, 'rate')]], fn (float $n): string => round($n / 10, 1) . '%', ['small' => true, 'step' => true, 'low' => 0]) . '</section><section>' . ((int)$row['money'] < 1 ? "<h4>Money about</h4><p class='quiet'>Nobody has been round to count it yet.</p>" : econ_view_chart('Money about', [['name' => 'Money', 'points' => econ_view_line($days, 'money')]], fn (float $n): string => econ_view_money($n), ['small' => true])) . '</section></div>'
        . "<section><h4>The savings houses</h4><p>Residents put by what they do not spend, each with one of these. No player has a dollar in any of them.</p><ul class='ec-banks'>";
    foreach (function_exists('econ_banks') ? econ_banks() : [] as $b) {
        [$word, $tone] = MCC_ECON_VIEW_SOUND[$b['state']] ?? ['Open', 'good'];
        $health = max(0, min(100, (int)$b['health']));
        $o .= "<li class='s-" . e((string)$b['state']) . "'><b>" . e((string)$b['name']) . "</b><span class='tag {$tone}'>{$word}</span><div class='sound' role='img' aria-label='{$health} out of 100'><i style='width:{$health}%'></i></div><small>" . ($b['state'] === 'failed' ? 'The doors are shut' : econ_view_health($health) . ", {$health} out of 100")
            . '. ' . ((int)$b['savers'] > 0 ? number_format((int)$b['savers']) . ' savers with ' . econ_view_money((int)$b['deposits']) . ' between them.' : 'Its savers have not been counted yet.')
            . ((int)$b['cut'] > 0 ? ' They stand to lose another ' . (int)$b['cut'] / 10 . '% of it, a part each day.' : '') . ((int)$b['lost'] > 0 ? ' Savers have lost ' . econ_view_money((int)$b['lost']) . ' here.' : '') . ((int)($b['rescued'] ?? 0) > 0 ? ' It has been rescued ' . ((int)$b['rescued'] === 1 ? 'once.' : (int)$b['rescued'] . ' times.') : '') . '</small></li>';
    }
    return $o . '</ul></section>';
}

/** The one city worth a look today: whichever is shortest of something, what it is short of and why, and what to do about it. '' when nothing is dear enough to talk about. No query. */
function econ_view_watch(array $rows, array $names, int $level): string
{
    [$best, $at, $what] = [1040, 0, []];
    foreach (array_intersect_key($rows, $names) as $id => $r) {
        $short = (array)($r['st']['short'] ?? []);
        if (isset($short[0], MCC_ECON_NAMES[$short[0]]) && (int)$r[$short[0]] >= $best && (int)$r['folk'] >= MCC_ECON_FLOOR) {
            [$best, $at, $what] = [(int)$r[$short[0]] + 1, $id, $short];
        }
    }
    if ($at === 0) {
        return '';
    }
    $loads = array_values(array_filter(econ_view_freight([$at => $names[$at]], $level), fn (array $l): bool => ($l[2] ?? []) !== []));
    return "<p class='ec-watch'><b>Watch <a href='economy.php?city={$at}'>" . text_show($names[$at]) . '</a>.</b> ' . MCC_ECON_NAMES[$what[0]] . ' is at ' . econ_view_hundred($best - 1) . ' there' . (($what[1] ?? '') !== '' ? ': ' . text_show(lcfirst((string)$what[1])) : '') . '.'
        . ($loads ? " <a href='trade.php'>Freight</a> of " . econ_view_and(array_map(e(...), array_slice($loads[0][2], 0, 2)), 'or') . " makes {$loads[0][1]}% more there today." : '') . '</p>';
}

/** For whoever wants the whole of it. */
function econ_view_how(): string
{
    $parts = [];
    foreach (MCC_ECON_GOODS as $good => $n) {
        $parts[] = strtolower(MCC_ECON_NAMES[$good]) . " {$n}";
    }
    $say = fn (array|int $n): string => econ_view_hundred((int)$n);
    $list = [
        'What is in a day of living' => 'Every resident pays for a day of living out of savings that nobody else can touch. Of a usual $100, it goes like this: ' . implode(', ', $parts) . '. The four prices are added up in those shares, and that is the price of living in a city.',
        'Why a price moves' => 'Bread, fuel and medicine are brought by residents\' companies that are really there. A city is short when they bring each mouth less than it is used to: one has closed, a trade is on strike, or a crowd has moved in. Prices lean on those of the cities next door, and crates that players bring in help for a while. A bad harvest, a hard winter, high water or a war is on the price while it lasts, and an embargo keeps one city\'s prices from reaching the other. Rent is people against homes. A price moves a little each day and hardly ever jumps. None of the four goes under ' . $say(MCC_ECON_LOW) . ' or over ' . $say(MCC_ECON_HIGH) . '.',
        'Pay runs after prices' => 'When living goes up, people ask for more, and some days later they get part of it. Until then they are worse off, which is the red on the line. When many are out of work, nobody asks for much. When few are, everybody does.',
        'Work, and none of it' => 'Residents\' companies take people on when trade is good and let them go when it is not. Out of work means somebody who wants a day on a payroll and has not got one. Most residents never look for one: they have a corner, a gang, a company of their own or an uncle. Players are not counted.',
        'Moving' => 'Some of those without work go where there is some. They need a room when they get there. That is how a good year in one city ends up as a dear one.',
        'Strikes' => 'When pay has been behind prices for long enough, one trade in one city may walk out, and now and then a trade does because the same work pays better elsewhere. Its companies bring nothing until it is settled. A strike never touches a company with a player in it, or a player\'s wage.',
        'Homes' => 'Where rents are high, homes are built, and that takes about a fortnight. Where homes stand empty, building stops and rents come down.',
        'Where inflation comes from' => 'From money that is really there. The residents\' money and their companies\' tills are counted. When each of them has more than people are used to, and there is no more bread than before, bread goes up about a week later. When money is lost or burnt, it goes the other way.',
        'What the Reserve does' => 'It sets a rate between ' . MCC_ECON_RATE[0] / 10 . '% and ' . MCC_ECON_RATE[1] / 10 . '%. It can also print money or burn it, hold a price down, help companies through a bad spell, let them off what they owe the city, and stand by while a savings house fails. All of it takes days to work, and all of it is paid for later by somebody.',
        'How to profit by it' => 'Read which city is short, and of what. Freight of that sort, coffee or lamps or whatever it is, makes you up to ' . MCC_ECON_FREIGHT / 10 . '% more there, reckoned on what you make and not on the whole price, and never less for a city that has plenty. In a boom a shift at a job pays ' . MCC_BIG_BOOM_PAY . '% more. Shares and coins take no orders from any of this, so there is nothing here to tell you what they will do.',
        'What it costs you' => 'Nothing. A dear city does not raise what a shop asks of you. If a savings house fails, it was not your money. If companies are let off what they owe the city, you do not make up the difference.',
    ];
    $o = "<div class='ec-how'>";
    foreach ($list as $title => $text) {
        $o .= "<section><h4>{$title}</h4><p>{$text}</p></section>";
    }
    return $o . '</div>';
}

/** Whether the residents are about at all. econ_on() asks for a day that is done as well, and there is none in a game on its first. */
function econ_view_about(): bool
{
    global $set;
    return (int)($set['resident_target'] ?? 0) > 0 && (int)($set['resident_paused'] ?? 0) !== 1;
}

/** Which day the figures are of, when it is not today's, and whether the residents are about at all. */
function econ_view_stale(int $day): string
{
    $on = econ_view_about();
    $old = econ_day() - $day;
    if ($on && $old < 1) {
        return '';
    }
    return "<p class='ec-old'>" . ui_icon('clock', 18) . '<span>' . ($on ? ($old === 1 ? 'Today is still being added up. These are yesterday\'s figures.' : 'These are the figures of ' . econ_view_date($day, 'j F') . '. The clerks are behind.') : 'The residents are not about, so nothing is moving. These are the figures of ' . econ_view_date($day, 'j F') . '.') . '</span></p>';
}

/** The page. */
function econ_page(array $ir): string
{
    $names = city_names();
    $here = (int)$ir['location'];
    $city = in_int('city', 0, $_GET);
    $city = isset($names[$city]) ? $city : 0;
    $v = $city > 0 ? 'cities' : in_choice('v', array_keys(MCC_ECON_VIEW), 'now', $_GET);
    $only = count($names) === 1 ? (int)array_key_first($names) : 0;
    $o = "<h3>The Cost of Living</h3><nav class='tabs' aria-label='The cost of living'>";
    foreach (MCC_ECON_VIEW as $k => $name) {
        $o .= '<a href=\'economy.php' . ($k === 'now' ? '' : "?v={$k}") . "'" . ($k === $v ? " class='on' aria-current='page'" : '') . '>' . ($k === 'cities' && $only ? 'The city' : $name) . '</a>';
    }
    $o .= '</nav>';
    if ($v === 'how') {
        return $o . econ_view_how();
    }
    if ($v === 'record') {
        $lines = econ_view_log(0, MCC_ECON_VIEW_LINES, in_int('before', 0, $_GET));
        return $o . "<p class='lede'>What happened to prices, pay and money, as it was written down at the time.</p>" . econ_view_log_html($lines, $names, 0, 4) . (count($lines) === MCC_ECON_VIEW_LINES ? "<p><a class='btn ghost' href='economy.php?v=record&amp;before=" . (int)end($lines)['id'] . "'>Further back</a></p>" : '');
    }
    $o .= $v === 'now' ? econ_money_html() : '';
    $rows = function_exists('econ_rows') ? econ_rows() : [];
    $all = $rows[0] ?? null;
    if ($all === null || (int)$all['folk'] < 1) {
        $on = econ_view_about();
        return $o . talk_empty('chart', $on ? 'The first day is not over' : 'Nobody is buying bread', ($on ? 'What it costs residents to live is worked out once a day, and this will be the first time. Come back tomorrow.' : 'It is the residents who pay for bread and rent here, and there are none about at the moment. The page fills up a day after they arrive.') . " Until then, <a href='economy.php?v=how'>how it works</a>. You are never charged for any of it.");
    }
    $o .= econ_view_stale((int)$all['day']);
    if ($v === 'reserve') {
        return $o . econ_view_reserve($all);
    }
    $was = econ_rows(7);
    if ($v === 'cities' && $only) {
        $city = $only;
    }
    if ($city > 0) {
        if (!isset($rows[$city])) {
            return $o . talk_empty('home', 'No figures for ' . text_show($names[$city]), "Nobody has lived there long enough to complain about the rent. <a href='economy.php?v=cities'>All cities</a>.");
        }
        return $o . econ_view_city($city, $rows[$city], $was[$city] ?? null, function_exists('econ_inflation') ? econ_inflation($city) : null, $names, (int)$ir['level']);
    }
    if ($v === 'cities') {
        return $o . econ_view_cities($rows, $was, $names, $here);
    }
    $week = function_exists('econ_inflation') ? econ_inflation() : null;
    return $o . "<section class='ec-head'><p class='h'>" . econ_view_headline($all, $week) . '</p><p>' . econ_view_second($all) . '</p>' . econ_view_watch($rows, $names, (int)$ir['level']) . econ_view_figures($all, $was[0] ?? null, $week) . '</section>'
        . econ_view_gap(econ_view_days(0, (int)$all['day']), $only ? 'in ' . text_show($names[$only]) : 'all cities') . econ_view_you($names, (int)$ir['level'])
        . "<div class='ec-two'><section><h4>Four prices</h4>" . econ_view_goods($all) . '</section><section><h4>Lately</h4>' . econ_view_log_html(econ_view_log(), $names) . "<p><a href='economy.php?v=record'>The whole record</a></p></section></div>";
}
