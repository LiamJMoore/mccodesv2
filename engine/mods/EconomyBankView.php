<?php
declare(strict_types=1);

/**
 * LMCodes: the room the Reserve is run from (staff_bank.php): dials, levers, what is running, and what came of the last ones. It only draws and asks. What a lever does, when, and what it
 * costs is worked out in EconomyBank.php, which checks everything again when one is pulled.
 */
const MCC_RESERVE_DESK_DAYS = 45;               // days on the charts
const MCC_RESERVE_DESK_PAST = 12;               // levers of before that are shown
const MCC_RESERVE_DESK_AFTER = 7;               // days after a lever ended that its "since" is read. Later than that, it was something else
// what the dials call ordinary: [lowest it shows, highest, [[up to here, class, word], ...]]
const MCC_RESERVE_DESK_DIALS = [
    'inflation' => [-6, 10, [[-1, 'warn', 'Falling'], [2, 'fine', 'Steady'], [4, 'warn', 'Rising'], [10, 'bad', 'Running away']]],
    'cost' => [70, 160, [[92, 'warn', 'Cheap'], [112, 'fine', 'Ordinary'], [130, 'warn', 'Dear'], [160, 'bad', 'Very dear']]],
    'rent' => [70, 160, [[92, 'warn', 'Cheap'], [112, 'fine', 'Ordinary'], [130, 'warn', 'Dear'], [160, 'bad', 'Very dear']]],
    'idle' => [0, 40, [[14, 'fine', 'Ordinary'], [20, 'warn', 'High'], [40, 'bad', 'Very high']]],
    'calm' => [0, 100, [[30, 'bad', 'Nearly gone'], [50, 'warn', 'Thin'], [100, 'fine', 'Sound']]],
];
const MCC_RESERVE_DESK_STATES = ['open' => ['fine', 'Open'], 'shaky' => ['warn', 'Shaky'], 'run' => ['bad', 'A run on it'], 'failed' => ['bad', 'Failed']];

/** How a price stands against the usual: 1180 is "18% up". */
function reserve_price(int $n): string
{
    $by = (int)round(($n - 1000) / 10);
    return $by === 0 ? 'as usual' : abs($by) . '% ' . ($by > 0 ? 'up' : 'down');
}

/** A rate in tenths of a percent, as people say it. */
function reserve_rate(int $n): string
{
    return rtrim(rtrim(number_format($n / 10, 1), '0'), '.') . '%';
}

/** A day by its number, as a date. */
function reserve_date(int $day, string $as = 'j F'): string
{
    return gmdate($as, $day * 86400);
}

/** A dial with a needle, and a thin one where it stood a week ago. $is null: nothing counted yet, and no needle. */
function reserve_dial(string $which, string $name, ?float $is, string $says, ?float $was = null, string $note = ''): string
{
    [$low, $high, $zones] = MCC_RESERVE_DESK_DIALS[$which];
    $turn = fn (float $v): float => 180 * (max($low, min($high, $v)) - $low) / ($high - $low);
    $at = fn (float $deg, float $r): string => round(100 - $r * cos(deg2rad($deg)), 1) . ' ' . round(98 - $r * sin(deg2rad($deg)), 1);
    $art = '';
    $from = 0.0;
    $word = ['', 'Not counted yet'];
    foreach ($zones as [$to, $class, $said]) {
        $end = $turn($to);
        $art .= "<path class='z {$class}' d='M" . $at($from + ($from > 0 ? 1 : 0), 80) . 'A80 80 0 0 1 ' . $at($end, 80) . "'/>";
        if ($is !== null && $word[0] === '' && ($is <= $to || $to === $high)) {
            $word = [$class, $said];
        }
        $from = $end;
    }
    for ($i = 0; $i <= 10; $i++) {
        $art .= "<path class='t' d='M" . $at(18 * $i, $i % 5 === 0 ? 62 : 67) . 'L' . $at(18 * $i, 72) . "'/>";
    }
    if ($was !== null && $is !== null && abs($turn($was) - $turn($is)) > 1.5) {
        $art .= "<path class='was' d='M100 98L" . $at($turn($was), 66) . "'/>";
    }
    if ($is !== null) {
        $art .= "<path class='n' d='M" . $at($turn($is) - 90, 3.5) . 'L' . $at($turn($is), 74) . 'L' . $at($turn($is) + 90, 3.5) . "Z'/>";
    }
    return "<li><h5>{$name}</h5><svg viewBox='0 0 200 118' aria-hidden='true'>{$art}<circle cx='100' cy='98' r='8'/><text x='20' y='115' text-anchor='middle'>{$low}</text><text x='180' y='115' text-anchor='middle'>{$high}</text></svg>"
        . "<p><b>{$says}</b> <em class='rv-w {$word[0]}'>{$word[1]}</em></p><small>{$note}</small></li>";
}

/** Everything the board and the charts are drawn from: v4_econ_days of one city, [day => row], oldest first. One query for all of it. */
function reserve_past(int $city, int $days): array
{
    global $db;
    return array_map(fn (array $r): array => array_map(intval(...), $r), array_column($db->all('SELECT `day`, `bread`, `rent`, `fuel`, `medicine`, `cost`, `wage`, `trade`, `able`, `jobs`, `money` FROM `v4_econ_days` WHERE `city` = ? AND `day` > ? ORDER BY `day`', [$city, econ_day() - $days]), null, 'day'));
}

/** How much dearer living got in the week up to this day, in percent, as econ_inflation() has it, from rows that are here already. Null when there is not a week to go by. */
function reserve_week(array $past, int $day): ?float
{
    for ($back = 7; $back <= 10; $back++) {
        if (isset($past[$day], $past[$day - $back])) {
            return round(100 * (($past[$day]['cost'] / max(1, $past[$day - $back]['cost'])) ** (7 / $back) - 1), 1);
        }
    }
    return null;
}

/** The share of those who want work and have none, in tenths of a percent. */
function reserve_idle(array $row): int
{
    return $row['able'] > 0 ? (int)round(1000 * max(0, $row['able'] - $row['jobs']) / $row['able']) : 0;
}

/**
 * A strip of recorder paper. $lines: [[name, class, [day => n]], ...], the first two in different ink. $say: fn (n): string. $marks: [day => number], a line down the paper where a lever was pulled.
 * $least: the paper is never opened less than this, so that a small thing does not look like a big one. $usual: a figure to rule across in a heavier line.
 */
function reserve_strip(string $title, array $lines, callable $say, array $marks, int $least, ?int $usual = null): string
{
    $all = array_merge(...array_map(fn (array $l): array => array_values($l[2]), $lines));
    $days = array_keys($lines[0][2]);
    [$from, $to] = [$days[0], end($days)];
    [$low, $high] = [min($usual ?? INF, ...$all), max($usual ?? -INF, ...$all)];
    $room = max(1, $least, $high - $low);
    $spare = ($room - ($high - $low)) / 2 + $room * .15;
    [$min, $max] = [max($low >= 0 ? 0 : -INF, $low - $spare), $high + $spare];
    $x = fn (int $day): float => round(1000 * ($day - $from) / max(1, $to - $from), 1);
    $y = fn (float $n): float => round(100 * (1 - ($n - $min) / ($max - $min)), 2);
    $rules = $axis = $ink = $key = $tips = $flags = '';
    foreach (worth_ruling($min, $max) as $n) {
        $rules .= "<path d='M0 {$y($n)}H1000'" . ($usual !== null && (int)$n === $usual ? " class='u'" : '') . '/>';
        $axis .= "<span style='top:{$y($n)}%'>" . $say((int)$n) . '</span>';
    }
    if ($usual !== null && !str_contains($rules, "class='u'")) {
        $rules .= "<path class='u' d='M0 {$y($usual)}H1000'/>";
    }
    foreach (array_reverse($lines) as [$name, $class, $points]) {
        $d = '';
        $last = null;
        foreach ($points as $day => $n) {
            $d .= ($last === null || $day - $last > 2 ? 'M' : 'L') . $x($day) . ' ' . $y($n);
            $last = $day;
        }
        $ink .= "<path class='l {$class}' d='{$d}'/>";
    }
    foreach ($lines as [$name, $class, $points]) {
        $key .= "<span class='{$class}'>" . (count($lines) > 1 ? "{$name} " : '') . '<b>' . $say(end($points)) . '</b></span>';
    }
    $wide = 1000 / count($days);
    foreach ($days as $day) {
        $tips .= "<g><rect x='" . round($x($day) - $wide / 2, 1) . "' width='" . round($wide, 1) . "' height='100'/><title>" . reserve_date($day, 'D j M') . ': ' . implode(', ', array_map(fn (array $l): string => (count($lines) > 1 ? lcfirst($l[0]) . ' ' : '') . $say($l[2][$day]), $lines)) . '</title></g>';
    }
    $busy = [];                                                    // the last day a flag was put on each of the rows, so that two do not lie on top of each other
    foreach ($marks as $day => $n) {
        if ($day < $from || $day > $to) {
            continue;
        }
        for ($row = 0; $row < 2 && $day - ($busy[$row] ?? -99) < max(2, ($to - $from) / 9); $row++);
        $busy[$row] = $day;
        $flags .= "<i style='left:" . $x($day) / 10 . '%;--r:' . $row . "'><b>{$n}</b></i>";
    }
    $first = fn (array $l): string => $l[0] . ' from ' . $say(reset($l[2])) . ' to ' . $say(end($l[2]));
    return "<figure class='rv-strip'><figcaption><h5>{$title}</h5><p>{$key}</p></figcaption><div class='rv-paper'><div class='rv-axis' aria-hidden='true'>{$axis}</div><div class='rv-plot'><svg viewBox='0 0 1000 100' preserveAspectRatio='none' role='img' aria-label='" . e("{$title}, " . reserve_date($from) . ' to ' . reserve_date($to) . ': ' . implode('; ', array_map($first, $lines))) . "'>{$rules}{$ink}{$tips}</svg><div aria-hidden='true'>{$flags}</div></div></div><p class='rv-x' aria-hidden='true'><span>" . reserve_date($from) . '</span><span>' . reserve_date($to) . '</span></p></figure>';
}

/** The three things that move prices most, all the cities together. */
function reserve_whys(array $why): string
{
    $o = '';
    $sum = $of = [];
    foreach ($why as [$words, $much, $good]) {
        $sum[$words] = ($sum[$words] ?? 0) + (int)$much;
        $of[$words][$good] = MCC_ECON_NAMES[$good] ?? '';
    }
    uasort($sum, fn (int $a, int $b): int => abs($b) <=> abs($a));
    foreach (array_slice(array_filter($sum, fn (int $n): bool => $n !== 0), 0, 3, true) as $words => $much) {
        $words = (count($of[$words]) < count(MCC_ECON_GOODS) ? implode(', ', array_filter($of[$words])) . ': ' . lcfirst((string)$words) : $words);       // 'it' is one thing or another
        $by = number_format(abs($much) / 10, 1) . '%';
        $o .= '<li><span>' . e(ucfirst($words)) . '</span><b>' . ($much > 0 ? "adds {$by}" : "takes off {$by}") . '</b></li>';
    }
    return $o === '' ? '' : "<div class='rv-why'><h5>What moves prices most</h5><ul>{$o}</ul></div>";
}

/** The savings houses, each with how it stands. */
function reserve_houses(array $banks): string
{
    $o = '';
    foreach ($banks as $b) {
        [$class, $word] = MCC_RESERVE_DESK_STATES[$b['state']] ?? MCC_RESERVE_DESK_STATES['open'];
        $class = $class === 'fine' && (int)$b['health'] < 40 ? 'warn' : $class;
        $note = (int)$b['savers'] > 0 ? worth_short((int)$b['deposits']) . ' for ' . number_format((int)$b['savers']) . ' savers' : 'Its savers are not counted yet';
        $note .= (int)$b['cut'] > 0 ? '. They still have ' . reserve_rate((int)$b['cut']) . ' of it to lose' : '';
        $note .= (int)$b['lost'] > 0 ? '. ' . worth_short((int)$b['lost']) . ' lost so far' : '';
        $note .= (int)$b['rescued'] > 0 ? '. Rescued ' . ((int)$b['rescued'] === 1 ? 'once' : (int)$b['rescued'] . ' times') : '';
        $o .= '<li><b>' . e($b['name']) . "</b><em class='rv-w {$class}'>{$word}</em><span class='rv-tube' aria-hidden='true'><i class='{$class}' style='width:" . min(100, (int)$b['health']) . "%'></i></span><strong>" . (int)$b['health'] . "<small> of 100</small></strong><small class='rv-n'>{$note}.</small></li>";
    }
    return "<ul class='rv-houses'>{$o}</ul>";
}

/** What a card says of its lever before anybody has typed anything: [how long it takes, who pays]. */
function reserve_slip(string $lever): array
{
    $days = MCC_ECON_LEVERS[$lever]['args']['days'] ?? null;
    $long = $days === null ? '' : "{$days[2]} to {$days[3]} days";
    return match ($lever) {
        'rate' => ['Half a point a day, and a week or two to be felt', 'Dearer money: less work. Cheaper: prices rise'],
        'print' => [MCC_RESERVE_OVER['print'] . ' days, and prices a week or two later', 'Dearer living, and wages come after it'],
        'burn' => [MCC_RESERVE_OVER['burn'] . ' days, and prices a week or two later', 'Trade slows, and there is less work'],
        'cap' => [$long, 'Empty shelves, and a jump when it ends'],
        'bailout' => [MCC_RESERVE_OVER['bailout'] . ' days', 'New money, and people who have learnt that somebody pays'],
        'holiday' => [$long, 'Dues ' . (MCC_RESERVE_DUES[2] - 1000) / 10 . '% over the usual, for as long again'],
        'fail' => ['Five days, and two weeks to get over', 'Savers lose ' . MCC_RESERVE_LOSE[0] . ' to ' . MCC_RESERVE_LOSE[1] . '% of it, and the next house is shaken'],
        default => ['Some days', 'There is one'],
    };
}

/**
 * What was typed for a lever, as econ_bank_plan() wants it, and why not if it can be told already: [arguments, ?string]. A person types a rate in percent (7 or 7.5), and picks whom to bail out from one list ("house:3", "firms:2").
 * Everything else goes through as it came: the Reserve checks it.
 */
function reserve_typed(string $lever, array $from): array
{
    $args = [];
    foreach (array_keys(MCC_ECON_LEVERS[$lever]['args']) as $k) {
        $args[$k] = in_str($k, 12, '', $from);
    }
    if ($lever === 'rate') {
        [$whole, $tenth] = explode('.', $args['rate'], 2) + ['', '0'];
        if (!ctype_digit($whole) || strlen($whole) > 3 || !ctype_digit($tenth) || strlen($tenth) > 1 || 10 * (int)$whole + (int)$tenth > MCC_ECON_RATE[1]) {
            return [$args, 'The rate is a number from ' . MCC_ECON_RATE[0] / 10 . ' to ' . MCC_ECON_RATE[1] / 10 . ', such as 7 or 7.5.'];
        }
        $args['rate'] = (string)(10 * (int)$whole + (int)$tenth);
    } elseif ($lever === 'bailout') {
        [$whom, $n] = explode(':', in_str('to', 24, '', $from), 2) + ['', ''];
        $args = ['whom' => $whom, 'bank' => $whom === 'house' ? $n : '0', 'city' => $whom === 'firms' ? $n : '1'];
    }
    return [$args, null];
}

/** The cities to choose from, each with what living costs there now. */
function reserve_towns(array $cities, array $rows): array
{
    foreach ($cities as $id => $name) {
        $cities[$id] = $name . (isset($rows[$id]) ? ' (living ' . reserve_price((int)$rows[$id]['cost']) . ')' : '');
    }
    return $cities;
}

/** A list to pick from that is in two parts. $parts: heading => [value => words]. */
function reserve_pick(string $label, string $name, array $parts, string $was): string
{
    $o = '';
    foreach ($parts as $head => $list) {
        $o .= "<optgroup label='" . e($head) . "'>";
        foreach ($list as $v => $words) {
            $o .= "<option value='" . e($v) . "'" . ($v === $was ? ' selected' : '') . '>' . e($words) . '</option>';
        }
        $o .= '</optgroup>';
    }
    return "<div class='sf'><label for='rv-{$name}'>{$label}</label><select id='rv-{$name}' name='{$name}'>{$o}</select></div>";
}

/** The form of one lever. It is a GET: it changes nothing, and only shows what would come of it. $from: what was typed, or []. */
function reserve_form(string $lever, array $from, array $cities, array $rows, array $banks, string $button): string
{
    $towns = $rows === [] ? $cities : reserve_towns($cities, $rows);
    $houses = array_map(fn (array $b): string => $b['name'] . ' (' . ($b['state'] === 'failed' ? 'shut' : $b['health'] . ' of 100') . ')', $banks);
    $o = '';
    if ($lever === 'bailout') {
        $list = [];
        foreach ($houses as $id => $name) {
            $list['A savings house']["house:{$id}"] = $name;
        }
        foreach ($cities as $id => $name) {
            $list['Companies that cannot pay their way']["firms:{$id}"] = "Companies in {$name}";
        }
        $o = reserve_pick('Whom', 'to', $list, in_str('to', 24, '', $from));
    }
    foreach ($lever === 'bailout' ? [] : MCC_ECON_LEVERS[$lever]['args'] as $k => [$label, $kind, $low, $high, $first]) {
        $was = in_str($k, 12, (string)$first, $from);
        $label = ['percent' => 'Percent of all they have', 'max' => 'Percent of the usual', 'days' => 'Days'][$k] ?? $label;
        $o .= match (true) {
            $k === 'rate' => staff_field('The rate, in percent', $k, $from === [] ? '' : $was, 'text', MCC_ECON_RATE[0] / 10 . ' to ' . MCC_ECON_RATE[1] / 10 . ', in tenths if you like. ' . MCC_ECON_RATE[2] / 10 . ' is ordinary.'),
            $kind === 'city' => staff_select($label, $k, ($low === 0 ? [0 => 'Every city'] : []) + $towns, $was),
            $kind === 'good' => staff_select($label, $k, MCC_ECON_NAMES, $was),
            $kind === 'house' => staff_select($label, $k, $houses, $was),
            default => staff_field($label, $k, $was, 'text', "{$low} to {$high}." . ($k === 'percent' && ($rows[0]['money'] ?? 0) > 0 ? ' 1% is ' . worth_short(intdiv((int)$rows[0]['money'], 100)) . ' now.' : '')),
        };
    }
    $o = str_replace("<input type='text'", "<input type='text' inputmode='" . ($lever === 'rate' ? 'decimal' : 'numeric') . "' autocomplete='off'", $o);
    return "<form action='staff_bank.php#docket' method='get' class='staff-form'><input type='hidden' name='pull' value='{$lever}' /><div class='sf-grid'>{$o}</div><div class='sf-go'><button class='ghost'>{$button}</button></div></form>";
}

/** The levers, or one of them ($only). $running: lever => how many are at work. $open: the one just asked about, with what was typed for it ($typed) and why it was refused ($why). */
function reserve_levers(array $running, string $open, array $typed, ?string $why, array $cities, array $rows, array $banks, bool $only = false): string
{
    $o = '';
    foreach ($only ? [$open => MCC_ECON_LEVERS[$open]] : MCC_ECON_LEVERS as $lever => $l) {
        [$takes, $bill] = reserve_slip($lever);
        $n = $running[$lever] ?? 0;
        $o .= "<li id='l-{$lever}' class='rv-lever" . ($n > 0 ? ' on' : '') . "'><span class='rv-throw' aria-hidden='true'><i></i></span><div><div class='rv-name'>" . ui_icon($l['icon'], 26) . '<h5>' . e($l['name']) . '</h5>' . ($n > 0 ? "<a class='rv-on' href='#now'>" . ($n === 1 ? 'Running' : "{$n} running") . '</a>' : '') . '</div><p>' . e($l['line']) . "</p><dl><div><dt>Takes</dt><dd>{$takes}</dd></div><div><dt>Costs</dt><dd>{$bill}</dd></div></dl>"
            . ($open === $lever && $why !== null ? "<p class='rv-no' id='docket' role='alert'>" . e($why) . '</p>' : '')
            . reserve_form($lever, $open === $lever ? $typed : [], $cities, $rows, $banks, 'See what it would do') . '</div></li>';
    }
    return "<ul class='rv-levers" . ($only ? ' one' : '') . "'>{$o}</ul>";
}

/** The second look: what it will do, when, and the bill, with the button that does it. */
function reserve_docket(string $lever, array $args, array $plan, string $token): string
{
    $list = fn (array $lines): string => '<ul><li>' . implode('</li><li>', array_map(fn (string $l): string => e(ucfirst($l)), $lines)) . '</li></ul>';
    return "<section class='rv-docket' id='docket'><header>" . ui_icon(MCC_ECON_LEVERS[$lever]['icon'], 34) . '<div><p>Nothing has been done yet</p><h4>' . e($plan['title']) . "</h4></div></header><div class='rv-both'><div><h5>What it does</h5>" . $list($plan['does']) . "</div><div class='rv-bill'><h5>The bill</h5>" . $list($plan['bill']) . "</div></div><p class='rv-when'><b>When.</b> " . e($plan['when']) . "</p><div class='rv-go'>"
        . staff_button('staff_bank.php', 'staff_bank', 'Pull it', ['do' => 'pull', 'lever' => $lever] + $args, 'big', $token) . "<a class='btn ghost' href='staff_bank.php#l-{$lever}'>Leave it alone</a></div></section>";
}

/** A bill as it was kept. There is room for 255 letters: when it was longer it ends with its last whole sentence. */
function reserve_bill(string $kept): string
{
    $end = strrpos($kept, '. ');
    return strlen($kept) < 250 || str_ends_with($kept, '.') || $end === false ? $kept : substr($kept, 0, $end + 1);
}

/** How far an act has got, 0 to 1, and whether it can still be stopped: [float, bool]. */
function reserve_far(array $a): array
{
    $today = econ_day();
    $n = (int)($a['st']['n'] ?? 0);
    $part = fn (int $from, int $to): float => max(0, min(1, ($today - $from + 1) / max(1, $to - $from + 1)));
    if (isset(MCC_RESERVE_OVER[$a['lever']])) {                       // by the doses it has had
        return [min(1, $n / MCC_RESERVE_OVER[$a['lever']]), true];
    }
    if (in_array($a['lever'], ['cap', 'holiday'], true) && $today > $a['until']) {      // the bill is being paid
        return [$a['lever'] === 'holiday' ? $part($a['until'] + 1, (int)($a['st']['back'] ?? $a['until'])) : 1.0, false];
    }
    return [$part($a['from'], $a['until']), $a['lever'] !== 'fail' || $n < 5];
}

/** What is at work now, each with how far it has got and a button that stops it. */
function reserve_running(array $acts, array $bank, string $token): string
{
    $o = '';
    $today = econ_day();
    foreach ($acts as $a) {
        [$part, $can] = reserve_far($a);
        $says = $a['from'] > $today ? 'It begins ' . ($a['from'] === $today + 1 ? 'tomorrow' : 'on ' . reserve_date($a['from'])) . '.' : ucfirst($a['stage']) . '.';
        if ($a['lever'] === 'rate') {
            $says = 'It stands at ' . reserve_rate((int)$bank['rate']) . '. ' . $says;
        }
        if ($a['until'] > $today) {
            $says .= ' The last day of it is ' . reserve_date($a['until'], 'l j F') . '.';
        }
        $o .= '<li>' . ui_icon(MCC_ECON_LEVERS[$a['lever']]['icon'] ?? 'gear', 26) . '<div><h5>' . e($a['title']) . '</h5><p>' . e($says) . "</p><span class='rv-tube' role='img' aria-label='" . round(100 * $part) . "% of the way'><i" . (!$can ? " class='bad'" : '') . " style='width:" . round(100 * $part, 1) . "%'></i></span>" . ($a['bill'] !== '' ? "<p class='rv-owe'><b>The bill.</b> " . e(reserve_bill($a['bill'])) . '</p>' : '') . '</div>' . ($can ? staff_button('staff_bank.php', 'staff_bank', 'Stop it', ['do' => 'stop', 'id' => $a['id']], 'ghost', $token) : '') . '</li>';
    }
    return $o === '' ? "<p class='rv-still'>No lever is down. The economy is making its own mistakes.</p>" : "<ul class='rv-now'>{$o}</ul><p class='quiet'>Stopping one stops what is still to come. What it has done stays done, and so does the bill for that.</p>";
}

/** What was done before, with the figures of the day before it began and those a week after it ended. $past: city => reserve_past(), for every city the acts are about. */
function reserve_record(array $acts, array $past): string
{
    $o = '';
    foreach ($acts as $a) {
        [$was, $is, $on] = [null, null, 0];
        foreach ($past[$a['city']] ?? [] as $day => $r) {
            if ($day < $a['from']) {
                $was = $r;
            } elseif ($day <= $a['until'] + MCC_RESERVE_DESK_AFTER) {
                [$is, $on] = [$r, $day];
            }
        }
        $rows = '';
        if ($was !== null && $is !== null) {
            $what = $a['lever'] === 'cap' && isset(MCC_ECON_GOODS[$a['what']]) ? [MCC_ECON_NAMES[$a['what']] => [reserve_price($was[$a['what']]), reserve_price($is[$a['what']])]] : [];
            $what += ['Living' => [reserve_price($was['cost']), reserve_price($is['cost'])], 'Out of work' => [reserve_rate(reserve_idle($was)), reserve_rate(reserve_idle($is))], 'Money' => [worth_short($was['money']), worth_short($is['money'])]];
            foreach ($what as $name => [$before, $since]) {
                $rows .= "<tr><th scope='row'>{$name}</th><td>{$before}</td><td>{$since}</td></tr>";
            }
        }
        $sum = $a['done'] > 0 ? match ($a['lever']) { 'print', 'bailout' => ' It came to ' . worth_short($a['done']) . ' of new money.', 'burn' => ' ' . worth_short($a['done']) . ' is gone.', 'fail' => ' Savers lost ' . worth_short($a['done']) . '.', default => '' } : '';
        $o .= '<li><div>' . ui_icon(MCC_ECON_LEVERS[$a['lever']]['icon'] ?? 'gear', 22) . '<h5>' . e($a['title']) . '</h5><p>' . ($a['until'] > $a['from'] ? reserve_date($a['from']) . ' to ' . reserve_date($a['until']) : reserve_date($a['from'])) . ($a['state'] === 'stopped' ? ', stopped early.' : '.') . $sum . '</p>' . ($a['bill'] !== '' ? '<p>Reckoned at the time: ' . e(lcfirst(reserve_bill($a['bill']))) . '</p>' : '') . '</div>'
            . ($rows === '' ? "<p class='quiet'>" . ($was === null ? 'There are no figures from before it to set beside it.' : 'No day has been counted since.') . '</p>' : "<table><thead><tr><th scope='col'><span class='rv-sr'>What</span></th><th scope='col'>Before</th><th scope='col'>" . reserve_date($on) . "</th></tr></thead><tbody>{$rows}</tbody></table>") . '</li>';
    }
    return "<ol class='rv-record'>{$o}</ol>";
}

/** How it stands in one line, for whoever keeps a door to this room. */
function reserve_now(): string
{
    $row = econ_on() ? (econ_rows()[0] ?? null) : null;
    if ($row === null) {
        return 'Nothing has been counted yet.';
    }
    $up = econ_inflation();
    $n = count(econ_acts());
    return ($up === null ? 'Living is ' . reserve_price((int)$row['cost']) : 'Prices ' . ($up >= .05 ? 'up ' . number_format($up, 1) . '%' : ($up <= -.05 ? 'down ' . number_format(-$up, 1) . '%' : 'level')) . ' on the week') . ', ' . number_format(econ_idle($row), 1) . '% out of work, ' . ($n === 0 ? 'no lever down' : ($n === 1 ? 'one lever down' : "{$n} levers down")) . '.';
}

$GLOBALS['mcc_god_doors']['bank'] = ['name' => 'The Reserve', 'line' => 'Set the rate, print money, burn it, cap a price, or let a savings house go.', 'page' => 'staff_bank.php', 'icon' => 'bank', 'now' => fn (): string => reserve_now()];

/** Where the flags go on the charts, and what each stands for: [[day => number], the key as HTML]. In one city: what was done there and what was done everywhere. */
function reserve_marks(array $acts, int $city, int $from, int $to): array
{
    $by = [];
    foreach (array_reverse($acts) as $a) {
        if ($a['from'] >= $from && $a['from'] <= $to && ($city === 0 || in_array($a['city'], [0, $city], true))) {
            $by[$a['from']][] = $a['title'];
        }
    }
    ksort($by);
    $marks = array_combine(array_keys($by), $by === [] ? [] : range(1, count($by)));
    $key = '';
    foreach ($by as $day => $what) {
        $key .= "<li><i>{$marks[$day]}</i> " . e(implode(', ', $what)) . ' <small>' . reserve_date($day) . '</small></li>';
    }
    return [$marks, $key === '' ? '' : "<ol class='rv-key' aria-label='Where levers were pulled'>{$key}</ol>"];
}

/** The figures under the charts, newest first, closed until asked for. */
function reserve_figures(array $line): string
{
    $o = '';
    foreach (array_reverse($line, true) as $day => $r) {
        $o .= "<tr><th scope='row'>" . reserve_date($day, 'j M') . '</th><td>' . round($r['cost'] / 10) . '%</td><td>' . round($r['wage'] / 10) . '%</td><td>' . round($r['rent'] / 10) . '%</td><td>' . reserve_rate(reserve_idle($r)) . '</td><td>' . worth_short($r['money']) . '</td></tr>';
    }
    return "<details class='rv-figures'><summary>The same in figures</summary><div tabindex='0' role='region' aria-label='The figures'><table><thead><tr><th scope='col'>Day</th><th scope='col'>Living</th><th scope='col'>Wages</th><th scope='col'>Rent</th><th scope='col'>No work</th><th scope='col'>Money</th></tr></thead><tbody>{$o}</tbody></table></div></details>";
}

/** Every city as it was last counted, dearest first. A name puts that city on the charts. */
function reserve_cities(array $rows, array $cities, array $on, int $here): string
{
    $rows = array_intersect_key($rows, $cities);
    uasort($rows, fn (array $a, array $b): int => $b['cost'] <=> $a['cost']);
    $o = '';
    foreach ($rows as $id => $r) {
        $goods = array_intersect_key($r, MCC_ECON_GOODS);
        arsort($goods);
        $top = array_key_first($goods);
        $under = array_unique(array_map(fn (array $a): string => $a['lever'] === 'cap' ? (MCC_ECON_NAMES[$a['what']] ?? 'price') . ' capped' : 'tax holiday', array_filter($on, fn (array $a): bool => in_array($a['lever'], ['cap', 'holiday'], true) && in_array($a['city'], [0, $id], true))));
        $under = [...$under, ...((int)$r['strikes'] > 0 ? [(int)$r['strikes'] === 1 ? 'a strike' : (int)$r['strikes'] . ' strikes'] : [])];
        $dear = $goods[$top] > 1010 ? MCC_ECON_NAMES[$top] . ', ' . reserve_price((int)$goods[$top]) : 'Nothing much';
        $o .= "<tr><th scope='row'><a href='staff_bank.php?city={$id}#line'" . ($id === $here ? " aria-current='true'" : '') . '>' . e($cities[$id]) . '</a>' . ($under ? '<small>' . e(ucfirst(implode(', ', $under))) . '</small>' : '') . "</th><td data-th='Living'>" . reserve_price((int)$r['cost']) . "</td><td data-th='Dearest'>{$dear}</td><td data-th='Wages'>" . reserve_price((int)$r['wage']) . "</td><td data-th='Out of work'>" . number_format(econ_idle($r), 1) . "%</td><td data-th='Residents'>" . number_format((int)$r['folk']) . "</td><td data-th='Money'>" . worth_short((int)$r['money']) . '</td></tr>';
    }
    return "<table class='rv-cities'><thead><tr><th scope='col'>City</th><th scope='col'>Living</th><th scope='col'>Dearest</th><th scope='col'>Wages</th><th scope='col'>Out of work</th><th scope='col'>Residents</th><th scope='col'>Money</th></tr></thead><tbody>{$o}</tbody></table>";
}

/** reserve_past() for every city that has null in it, with one query for all of them. */
function reserve_towns_past(array $past): array
{
    global $db;
    $want = array_keys(array_filter($past, is_null(...)));
    if ($want) {
        foreach ($db->all('SELECT `city`, `day`, `bread`, `rent`, `fuel`, `medicine`, `cost`, `able`, `jobs`, `money` FROM `v4_econ_days` WHERE `day` > ? AND `city` IN (' . implode(',', array_fill(0, count($want), '?')) . ') ORDER BY `city`, `day`', [econ_day() - MCC_ECON_KEEP, ...$want]) as $r) {
            $past[(int)$r['city']][(int)$r['day']] = array_map(intval(...), $r);
        }
    }
    return $past;
}
