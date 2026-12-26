<?php
declare(strict_types=1);

/**
 * LMCodes: how faith.php looks: the street of all the faiths, one faith's page and one chapel's. It reads what is so and changes nothing. The rules of a seat in a pew are in FaithPew.php,
 * the words in engine/faith/pews.php, and what preachers say in engine/faith/pulpit.php. Nothing here knows, or says, that anybody ever had a hand in anything.
 */
const MCC_FAITH_SHOWN = 10;                // lines of the record on a page
const MCC_FAITH_FEUDS = 4;                 // feuds on the front page, the player's own city first
const MCC_FAITH_OVERHEARD = 5;             // prayers on a chapel's page
const MCC_FAITH_WALLS = ['owed' => '#2E2618', 'landlord' => '#1C2C28', 'waits' => '#26233D', 'sums' => '#302426', 'tide' => '#1A2A38', 'lamp' => '#33271F', '' => '#1D1F26'];
/** The sign of each creed, in a square of 24: lines only. */
const MCC_FAITH_MARKS = ['owed' => 'M12 7c-2.500-2-5.500-2-8.500-1v12c3-1 6-1 8.500 1 2.500-2 5.500-2 8.500-1V6c-3-1-6-1-8.500 1zM12 7v12', 'landlord' => 'M2.500 12.500L12 4l9.500 8.500M5.500 10.500V20h13v-9.500M14 6l3-2.500v5M10 20v-5h4v5',
    'waits' => 'M12 3.500a8.500 8.500 0 100 17 8.500 8.500 0 000-17zM12 7.500V12l3.500 2', 'sums' => 'M6 5v14M10 5v14M14 5v14M18 5v14M3 16.500L21 7.500', 'tide' => 'M3 13h18l-3 5H6zM12 13V4l6 6h-6M3 21c2-1.500 4-1.500 6 0s4 1.500 6 0 4-1.500 6 0',
    'lamp' => 'M8.500 10h7l1.500 8H7zM9 21h6M9.500 10a2.500 2.500 0 015 0M12 13v3M12 3v1.500M5 5.500L6.200 7M19 5.500L17.800 7', '' => 'M5 12h14'];

/** A colour out of a row, or grey: it goes into a drawing as it is. */
function faith_hue(string $colour): string
{
    return preg_match('/^#[0-9a-fA-F]{6}$/D', $colour) === 1 ? $colour : '#8d8a82';
}

/** The sign of a faith in its colour. $f: a row of faiths(). */
function faith_sign(array $f, int $size = 40): string
{
    return "<svg class='fw-sign' style='--f:" . faith_hue((string)$f['colour']) . "' viewBox='0 0 24 24' width='{$size}' height='{$size}' aria-hidden='true'><path d='" . (MCC_FAITH_MARKS[$f['creed']] ?? MCC_FAITH_MARKS['']) . "'/></svg>";
}

/** What is on the roof of a faith's house, 64 wide and 34 high, standing on y = 34. */
function faith_roof_svg(string $creed, string $wall): string
{
    return match ($creed) {
        'owed' => "<path fill='{$wall}' d='M0 34v-7h9v-6h46v6h9v7z'/><path stroke='#7B6A45' stroke-width='2' d='M21 21v-6M43 21v-6'/><path fill='var(--f)' d='M32 5c-5-3.500-11-3.500-17-1.500v13c6-2 12-2 17 1.500 5-3.500 11-3.500 17-1.500v-13C43 1.500 37 1.500 32 5z'/><path stroke='{$wall}' stroke-width='1.500' d='M32 5v13M19 7.500c3-.8 6-.6 9 .8M19 11.500c3-.8 6-.6 9 .8M36 8.300c3-1.400 6-1.600 9-.8M36 12.300c3-1.400 6-1.600 9-.8'/>",
        'landlord' => "<path fill='{$wall}' d='M-3 34L32 6l35 28z'/><path fill='#0E1119' d='M39 16l8 6-5 3-7-6z'/><path stroke='var(--f)' stroke-width='1.800' d='M50 34l-7-15M56 34l-7-15M49 32h6M47.300 28h6M45.500 24h6'/><path fill='#5A4A3A' d='M12 23V11h7v7z'/>",
        'waits' => "<path fill='{$wall}' d='M6 34V18L32 3l26 15v16z'/><circle cx='32' cy='20' r='10' fill='var(--f)'/><circle cx='32' cy='20' r='7.800' fill='#F3EAD0'/><path fill='none' stroke='#1A1712' stroke-width='1.700' stroke-linecap='round' d='M32 14.500V20l4 2.500'/>",
        'sums' => "<path fill='{$wall}' d='M0 34v-5h64v5z'/><path stroke='#6B5D5E' stroke-width='2' d='M16 29v-4M48 29v-4'/><path fill='#151217' stroke='var(--f)' stroke-width='1.500' d='M10 5h44v20H10z'/><path stroke='var(--f)' stroke-width='2.200' stroke-linecap='round' d='M20 9.500v11M27 9.500v11M34 9.500v11M41 9.500v11M15.500 19.500L46 10'/>",
        'tide' => "<path fill='{$wall}' d='M0 34l9-12h46l9 12z'/><path stroke='#8C98A3' stroke-width='1.500' d='M32 22V1'/><path fill='var(--f)' d='M18 13h29l-6 6H24z'/><path fill='#DCE4E8' d='M33.500 1.500L44 11.500H33.500zM30.500 4v7.500H22z'/>",
        'lamp' => "<circle class='fw-glow' cx='32' cy='17' r='21' fill='var(--f)' opacity='.2'/><path fill='{$wall}' d='M0 34v-5h64v5z'/><path fill='var(--f)' d='M22 13h20v16H22z'/><path fill='#FFF6D8' d='M29 17h6v9h-6z'/><path stroke='{$wall}' stroke-width='1.500' d='M27 13v16M37 13v16'/><path fill='#5B4A35' d='M20 13c2-9 22-9 24 0z'/>",
        default => "<path fill='{$wall}' d='M0 34v-4h64v4z'/><path fill='#33261F' d='M8 30V17h12v13z'/><path fill='#4A372C' d='M9 17v-4h4v4zM15 17v-4h4v4z'/><path stroke='#565A66' stroke-width='1.300' d='M46 30V8M40 11h12M42 15h8'/><path fill='#0B0C10' d='M25 30c-1-6 2-8 5-8l1-3 2 2 2-2 .5 4c1 2 .5 5-.5 7h4c2-1 2-4 4-4 0 4-2 6-5 6z'/>",
    };
}

/**
 * One house of the street: a window with a light in it for every hundredth resident who holds with this. $percent: how many. $wide: windows on a floor, the same for every house, so that the tallest is the greatest.
 * Which windows are dark goes by the name, so the house looks the same tomorrow.
 */
function faith_house_svg(string $creed, string $colour, int $percent, int $wide, string $seed): string
{
    $wall = MCC_FAITH_WALLS[$creed] ?? MCC_FAITH_WALLS[''];
    $floors = max(1, (int)ceil(max(1, $percent) / $wide));
    $all = $floors * $wide;
    $rank = [];
    for ($i = 0; $i < $all; $i++) {
        $rank[$i] = crc32("{$seed}/{$i}");
    }
    asort($rank);
    $lit = array_flip(array_slice(array_keys($rank), 0, $percent));
    [$pitch, $n] = [60 / $wide, 0];
    [$w, $on, $bright, $off] = [round($pitch * 0.62, 1), '', '', ''];
    for ($i = 0; $i < $all; $i++) {
        $d = 'M' . round(2 + ($i % $wide) * $pitch + ($pitch - $w) / 2, 1) . ' ' . (39 + intdiv($i, $wide) * 13) . "h{$w}v8.500h-{$w}z";
        if (!isset($lit[$i])) {
            $off .= $d;
        } elseif ($creed !== '' && $rank[$i] % 4 === 0) {
            $bright .= $d;
        } else {
            $on .= $d;
        }
    }
    $foot = 38 + $floors * 13;
    $high = $foot + 22;
    return "<svg viewBox='0 0 64 {$high}' style='--f:" . faith_hue($colour) . "' aria-hidden='true'>" . faith_roof_svg($creed, $wall) . "<path fill='{$wall}' d='M0 34h64v" . ($high - 34) . "H0z'/><path fill='#0D0E13' d='{$off}'/><path class='fw-lit' d='{$on}'/>" . ($bright !== '' ? "<path class='fw-bright' d='{$bright}'/>" : '')
        . "<path fill='#0B0C10' d='M0 {$foot}h64v2H0z'/><path " . ($creed === '' ? "fill='#0D0E13'" : "class='fw-lit'") . " d='M26 {$high}v-12a6 6 0 0112 0v12z'/><path fill='{$wall}' d='M31.500 " . ($high - 18) . "h1v18h-1z'/></svg>";
}

/** How a number has moved since yesterday, for people who like that sort of thing. */
function faith_moved(int $souls, int $was): string
{
    $by = $souls - $was;
    return $was === 0 && $souls > 0 ? '<i>new since yesterday</i>' : ($by === 0 ? '<i>as many as yesterday</i>' : "<i class='" . ($by > 0 ? 'up' : 'down') . "'>" . number_format(abs($by)) . ($by > 0 ? ' more' : ' fewer') . ' than yesterday</i>');
}

/** Everybody in one picture: a house to a faith, and a dark one for those who hold with nothing. $none: how many they are. */
function faith_street_html(array $faiths, int $none): string
{
    $all = max(1, array_sum(array_column($faiths, 'souls')) + $none);
    $part = fn (int $n): int => (int)round($n * 100 / $all);
    $wide = max([0, $part($none), ...array_map(fn (array $f): int => $part($f['souls']), $faiths)]) > 45 ? 8 : 5;
    $say = fn (int $n): string => $n > 0 && $part($n) === 0 ? 'under 1%' : $part($n) . '%';
    $out = '';
    foreach ($faiths as $id => $f) {
        $out .= "<li><a href='faith.php?f={$id}'>" . faith_house_svg($f['creed'], $f['colour'], $part($f['souls']), $wide, $f['name']) . '<b>' . $say($f['souls']) . '</b><span>' . e($f['name']) . '</span></a></li>';
    }
    return "<figure class='fw-street'><ul>{$out}<li class='none'><div>" . faith_house_svg('', '', $part($none), $wide, 'nothing') . '<b>' . $say($none) . '</b><span>Nothing much</span></div></li></ul><figcaption>One window for every hundredth resident. In the house at the end they have drawn the curtains.</figcaption></figure>';
}

/** The faiths one by one, the greatest first. $chapels: all that are open. $names: [who => name]. */
function faith_list_html(array $faiths, array $chapels, array $names): string
{
    $has = array_count_values(array_column($chapels, 'faith'));
    $out = '';
    foreach ($faiths as $id => $f) {
        $n = $has[$id] ?? 0;
        $out .= "<li><a class='fw-badge' href='faith.php?f={$id}' tabindex='-1' aria-hidden='true'>" . faith_sign($f, 34) . "</a><div><a class='fw-name' href='faith.php?f={$id}'>" . e($f['name']) . '</a><p>' . e($f['line']) . '</p><small>' . ($n === 0 ? 'No chapel yet' : ($n === 1 ? 'One chapel' : "{$n} chapels"))
            . (isset($names[$f['prophet']]) ? '. Their prophet is ' . faith_who($f['prophet'], $names) : '') . '.</small></div><b>' . number_format($f['souls']) . faith_moved($f['souls'], $f['was']) . '</b></li>';
    }
    return "<ol class='fw-list'>{$out}</ol>";
}

/** A resident as a link. */
function faith_who(int $id, array $names): string
{
    return isset($names[$id]) ? "<a href='viewuser.php?u={$id}'>" . e(resident_plain($names[$id])) . '</a>' : 'somebody who has left';
}

/** [who => name], for a list of numbers. One query, or none. */
function faith_names(array $ids): array
{
    global $db;
    $ids = array_values(array_filter(array_unique(array_map('intval', $ids))));
    return $ids ? array_map(strval(...), array_column($db->all('SELECT `userid`, `username` FROM `users` WHERE `userid` IN (' . implode(', ', $ids) . ')'), 'username', 'userid')) : [];
}

/** Words for a number, from a list of [up to so much => words]. */
function faith_upto(string $of, int $n): string|array
{
    $all = faith_words('pews')[$of];
    foreach ($all as $most => $says) {
        if ($n <= $most) {
            return $says;
        }
    }
    return end($all);
}

/** What a player is to a chapel, by standing. */
function faith_known(int $standing): string
{
    $says = '';
    foreach (faith_words('pews')['known'] as $from => $line) {
        $says = $standing >= $from ? $line : $says;
    }
    return $says;
}

/** How full of itself a chapel is: a word and five candles, the lit ones first. */
function faith_fervour_html(int $fervour): string
{
    $n = max(1, min(5, (int)ceil($fervour / 20)));
    return "<span class='fw-heat' title='" . e(faith_upto('fervour', $fervour)[1]) . "'>" . str_repeat("<i class='on'></i>", $n) . str_repeat('<i></i>', 5 - $n) . e(faith_upto('fervour', $fervour)[0]) . '</span>';
}

/* ---- the first page ---- */

/** Where the player sits, and the candle: at the top, because it is what they came for. Or how to get a seat. */
function faith_pew_html(array $me, array $faiths, array $chapels, string $token): string
{
    $c = $chapels[$me['chapel']] ?? null;
    if ($c === null) {
        return $me['faith'] > 0 ? "<p class='fw-noseat'>Your chapel has closed. " . e($faiths[$me['faith']]['name']) . ' still know' . (str_starts_with($faiths[$me['faith']]['name'], 'The ') ? '' : 's') . ' who you are. Any other chapel of theirs will have you as you were.</p>' : '';
    }
    return "<section class='fw-pew'>" . faith_sign($faiths[$c['faith']], 46) . "<div><h4>Your seat is in <a href='faith.php?c={$c['id']}'>" . e($c['name']) . '</a></h4><p>' . e(faith_known($me['standing'])) . ($me['keeper'] ? ' You have the keys.' : '') . "</p></div><div class='fw-act'>"
        . ($me['today'] ? "<span class='fw-done'>" . ui_icon('check', 18) . 'Candle lit today</span>' : play_form('faith.php', 'faith', '<button>Light a candle</button>', ['do' => 'candle'], '', $token)) . "<small>Standing {$me['standing']}</small></div></section>";
}

/** The chapels of a city as cards, with a seat to be had if the player is there. */
function faith_here_html(array $here, array $faiths, array $names, array $me, bool $can, string $token): string
{
    $out = '';
    foreach ($here as $id => $c) {
        $mine = $me['chapel'] === $id;
        $out .= '<li' . ($mine ? " class='mine'" : '') . " style='--f:" . faith_hue($faiths[$c['faith']]['colour']) . "'>" . faith_sign($faiths[$c['faith']], 30) . "<div><a class='fw-name' href='faith.php?c={$id}'>" . e($c['name']) . "</a><p><a href='faith.php?f={$c['faith']}'>" . e($faiths[$c['faith']]['name']) . '</a>. ' . number_format($c['souls']) . ' in the pews. '
            . ($c['preacher'] > 0 ? faith_who($c['preacher'], $names) . ' preaches.' : 'Nobody is in the pulpit.') . '</p>' . faith_fervour_html($c['fervour']) . '</div>'
            . ($mine ? "<span class='fw-done'>Your seat</span>" : ($can ? play_form('faith.php', 'faith', "<button class='ghost' aria-label='Take a seat in " . e($c['name']) . "'>" . ($me['chapel'] > 0 ? 'Move here' : 'Take a seat') . '</button>', ['do' => 'join', 'c' => $id], '', $token) : '')) . '</li>';
    }
    return $out === '' ? '' : "<ul class='fw-here'>{$out}</ul>";
}

/** The chapels everywhere else, a line to a city. $cities: [number => name]. */
function faith_there_html(array $there, array $faiths, array $cities): string
{
    $out = '';
    foreach ($there as $city => $list) {
        $out .= '<div><dt>' . text_show($cities[$city] ?? 'Somewhere') . '</dt><dd>';
        foreach ($list as $id => $c) {
            $out .= "<a href='faith.php?c={$id}'>" . faith_sign($faiths[$c['faith']], 20) . '<span>' . e($c['name']) . '</span> <small>' . number_format($c['souls']) . '</small></a>';
        }
        $out .= '</dd></div>';
    }
    return $out === '' ? '' : "<dl class='fw-there'>{$out}</dl>";
}

/** The feuds that are on: two chapels, what it is about, and how it stands. Each once. */
function faith_feuds_html(array $chapels, array $faiths, array $cities, int $here): string
{
    $out = '';
    $n = 0;
    uasort($chapels, fn (array $a, array $b): int => [$b['city'] === $here, $b['foe_at'], $a['id']] <=> [$a['city'] === $here, $a['foe_at'], $b['id']]);
    foreach ($chapels as $id => $c) {
        $foe = $chapels[$c['foe']] ?? null;
        if ($foe === null || $foe['foe'] === $id && $foe['id'] < $id) {
            continue;
        }
        if (++$n > MCC_FAITH_FEUDS) {
            continue;
        }
        $side = fn (array $x): string => "<a href='faith.php?c={$x['id']}'>" . faith_sign($faiths[$x['faith']], 38) . '<span>' . e($x['name']) . '</span></a>';
        $why = faith_foe_why($c);
        $out .= '<li>' . $side($c) . '<div><b>' . number_format(max(0, $c['score'])) . '<i>to</i>' . number_format(max(0, $foe['score'])) . '</b><small>' . text_show($cities[$c['city']] ?? '') . '</small></div>' . $side($foe) . ($why !== '' ? '<p>' . e($why) . '</p>' : '') . '</li>';
    }
    return $out === '' ? '' : "<section class='fw-feuds'><h4>Not on speaking terms</h4><ul>{$out}</ul><p class='quiet'>" . ($n > MCC_FAITH_FEUDS ? 'There are ' . ($n - MCC_FAITH_FEUDS) . ' more, further off. ' : '') . "Nobody gets hurt. It is windows, benches, and who sings louder.</p></section>";
}

/** What a feud is about, in the words it began with, or ''. $c: a row of faith_chapels(). */
function faith_foe_why(array $c): string
{
    $why = "why_{$c['foe_why']}";
    return isset(faith_words('pulpit')[$why]) ? 'It is ' . faith_line('pulpit', $why, min($c['id'], $c['foe']) . '/' . max($c['id'], $c['foe']) . "/{$c['foe_at']}") . '.' : '';
}

/** The next feasts, the first one first. */
function faith_feasts_html(array $chapels, array $cities, int $now, int $most = 5): string
{
    $next = array_filter($chapels, fn (array $c): bool => $c['feast'] > $now);
    uasort($next, fn (array $a, array $b): int => [$a['feast'], $a['id']] <=> [$b['feast'], $b['id']]);
    $out = '';
    foreach (array_slice($next, 0, $most, true) as $id => $c) {
        $out .= "<li><time datetime='" . date('Y-m-d', $c['feast']) . "'><b>" . date('j', $c['feast']) . '</b>' . date('M', $c['feast']) . "</time><p><b>" . e(ucfirst(faith_feast_name($c))) . "</b><a href='faith.php?c={$id}'>" . e($c['name']) . '</a>, ' . text_show($cities[$c['city']] ?? '') . '</p></li>';
    }
    return $out === '' ? '' : "<section class='fw-feasts'><h4>Coming up</h4><ul>{$out}</ul></section>";
}

/** What has happened, as it was written down: names in it are links. $where: SQL after WHERE, ours. $town: say where, if the line does not. One query, and one for the names. */
function faith_record_html(string $where, array $with, string $title, string $none, bool $town = true): string
{
    global $db;
    $rows = $db->all("SELECT `id`, `at`, `kind`, `weight`, `city`, `who`, `other`, `line`, 0 AS `gang`, 0 AS `firm` FROM `v4_faith_log` WHERE {$where} ORDER BY `id` DESC LIMIT " . 3 * MCC_FAITH_SHOWN, $with);
    $out = '';
    $rows = array_slice(array_values(array_column(array_reverse($rows), null, 'line')), -MCC_FAITH_SHOWN);         // a preacher repeats themselves, and it is told once
    usort($rows, fn (array $a, array $b): int => [(int)$b['at'], (int)$b['id']] <=> [(int)$a['at'], (int)$a['id']]);
    foreach ($rows ? power_lines($rows) : [] as $r) {
        $out .= "<li class='w" . max(1, min(3, (int)$r['weight'])) . "'><p>{$r['html']}</p><small>" . ($town && (int)$r['city'] > 0 && !str_contains((string)$r['line'], text_from_html(city_name((int)$r['city']))) ? text_show(city_name((int)$r['city'])) . ', ' : '') . talk_when((int)$r['at']) . '</small></li>';
    }
    return "<section class='fw-record'><h4>{$title}</h4>" . ($out === '' ? "<p class='quiet'>{$none}</p>" : "<ol>{$out}</ol>") . '</section>';
}

/** faith.php as everybody finds it. $ir: the player. $me: faith_player(). */
function faith_front_html(array $ir, array $me, string $token, ?int $now = null): string
{
    global $db;
    $now ??= time();
    [$faiths, $cities, $here] = [faiths(), city_names(), (int)$ir['location']];
    $chapels = array_filter(faith_chapels(), fn (array $c): bool => isset($faiths[$c['faith']]));
    $none = (int)$db->value('SELECT COUNT(*) FROM `v4_believers` WHERE `faith` = 0', [], 0);
    $names = faith_names([...array_column($faiths, 'prophet'), ...array_column(array_filter($chapels, fn (array $c): bool => $c['city'] === $here), 'preacher')]);
    $of = [];
    foreach ($chapels as $id => $c) {
        $of[$c['city']][$id] = $c;
    }
    $count = array_sum(array_column($faiths, 'souls'));
    $out = faith_pew_html($me, $faiths, $chapels, $token);
    if ($count + $none === 0) {
        return $out . talk_empty('lamp', 'Nobody has made their mind up', 'It takes them a day or two to notice that there is somebody above them. Look in again.') . faith_list_html($faiths, $chapels, $names);
    }
    $can = (int)$ir['jail'] + (int)$ir['hospital'] === 0;
    $town = text_show($cities[$here] ?? 'Here');
    $cards = faith_here_html($of[$here] ?? [], $faiths, $names, $me, $can, $token);
    $first = $me['chapel'] === 0 && $cards !== '' ? "<p class='quiet'>Anybody may take a seat. There is a candle a day in it, and company. There is no money in it, going in or coming out.</p>" : '';
    $rest = faith_there_html(array_diff_key($of, [$here => 1]), $faiths, $cities);
    return $out . faith_street_html($faiths, $none) . faith_list_html($faiths, $chapels, $names)
        . "<section><h4>Chapels in {$town}</h4>{$first}" . ($cards !== '' ? $cards : "<p class='quiet'>There is none in this city. It takes a dozen who agree about something, and a room.</p>") . '</section>'
        . faith_feuds_html($chapels, $faiths, $cities, $here) . ($rest !== '' ? "<section><h4>In other cities</h4>{$rest}</section>" : '')
        . "<div class='fw-two'>" . faith_record_html('`weight` >= 2', [], 'What has happened', 'Nothing that anybody would admit to.') . faith_feasts_html($chapels, $cities, $now) . '</div>';
}

/* ---- one faith ---- */

/** Trades or tempers a creed suits, or does not, as words: the $n strongest. No query. */
function faith_suited(string $creed, bool $well, int $n = 4): string
{
    $trades = faith_creeds()[$creed]['trades'];
    $trades = array_filter($trades, fn (int $v): bool => $well ? $v > 0 : $v < 0);
    $well ? arsort($trades) : asort($trades);
    $names = array_map(fn (string $t): string => lcfirst(explode(',', (string)resident_words()['trades'][$t][0])[0]), array_slice(array_keys(array_intersect_key($trades, resident_words()['trades'])), 0, $n));
    $last = array_pop($names);
    return $last === null ? '' : ($names ? implode(', ', $names) . ' or ' : '') . $last;
}

function faith_faith_html(array $f, ?int $now = null): string
{
    global $db;
    $now ??= time();
    [$id, $faiths, $cities, $creed] = [$f['id'], faiths(), city_names(), faith_creeds()[$f['creed']]];
    $chapels = array_filter(faith_chapels(), fn (array $c): bool => $c['faith'] === $id);
    uasort($chapels, fn (array $a, array $b): int => [$b['souls'], $a['id']] <=> [$a['souls'], $b['id']]);
    $firm = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_believers` WHERE `faith` = ? ORDER BY `belief` DESC LIMIT 7', [$id]), 'userid'));
    $names = faith_names([$f['prophet'], ...array_column($chapels, 'preacher'), ...$firm]);
    $parent = $f['parent'] > 0 ? $faiths[$f['parent']]['name'] ?? (string)$db->value('SELECT `name` FROM `v4_faiths` WHERE `id` = ?', [$f['parent']], '') : '';
    $from = $parent === '' ? '' : ' It came out of ' . (isset($faiths[$f['parent']]) ? "<a href='faith.php?f={$f['parent']}'>" . e($parent) . '</a>' : e($parent)) . ', and does not talk about it.';
    $young = array_filter($faiths, fn (array $x): bool => $x['parent'] === $id);
    $split = $young ? '<p>Came out of it since: ' . implode(', ', array_map(fn (array $x): string => "<a href='faith.php?f={$x['id']}'>" . e($x['name']) . '</a>', $young)) . '.</p>' : '';
    $all = max(1, (int)$db->value('SELECT COUNT(*) FROM `v4_believers`', [], 1));
    $rows = '';
    foreach ($chapels as $cid => $c) {
        $rows .= "<li><div><a class='fw-name' href='faith.php?c={$cid}'>" . e($c['name']) . '</a><p>' . text_show($cities[$c['city']] ?? '') . '. ' . ($c['preacher'] > 0 ? faith_who($c['preacher'], $names) . ' preaches.' : 'Nobody is in the pulpit.') . '</p>' . faith_fervour_html($c['fervour']) . '</div><b>' . number_format($c['souls']) . '<i>in the pews</i></b></li>';
    }
    $faces = implode('', array_map(fn (int $w): string => "<li><a href='viewuser.php?u={$w}'>" . art_face_img($w, 56) . '<span>' . e(resident_plain($names[$w] ?? '')) . '</span></a></li>', array_slice(array_filter($firm, fn (int $w): bool => isset($names[$w]) && $w !== $f['prophet']), 0, 6)));
    [$yes, $no] = [faith_suited($f['creed'], true), faith_suited($f['creed'], false, 3)];
    return "<p class='fw-back'><a href='faith.php'>All the faiths</a></p><header class='fw-top' style='--f:" . faith_hue($f['colour']) . "'><div class='fw-house'>" . faith_house_svg($f['creed'], $f['colour'], max(1, (int)round($f['souls'] * 100 / $all)), 5, $f['name']) . '</div><div><h3>' . e($f['name']) . "</h3><p class='fw-line'>" . e($f['line']) . '</p><p>' . e($creed['holds'])
        . "</p><p class='fw-fig'><b>" . number_format($f['souls']) . '</b><span>' . ($f['souls'] === 1 ? 'resident holds' : 'residents hold') . " with it.<br />" . faith_moved($f['souls'], $f['was']) . '</span></p></div></header>'
        . "<div class='fw-two'><div>" . '<section><h4>Their chapels</h4>' . ($rows !== '' ? "<ul class='fw-halls'>{$rows}</ul>" : "<p class='quiet'>None. They hold with it at home, with the door shut.</p>") . '</section>'
        . faith_record_html('`faith` = ?', [$id], 'What is remembered', 'Nothing yet. Give them a flood.') . "</div><div class='fw-side'>"
        . ($f['prophet'] > 0 && isset($names[$f['prophet']]) ? "<section><h4>Their prophet</h4><p class='fw-prophet'>" . art_face_img($f['prophet'], 72) . '<span><b>' . faith_who($f['prophet'], $names) . '</b>Knows something the others do not, and is asked about it at breakfast.</span></p></section>' : '')
        . "<section><h4>Whom it suits</h4><p>" . ($yes !== '' ? "Ask a {$yes}. You will get an answer, and then the rest of it." : 'Nobody in particular.') . ($no !== '' ? " Do not ask a {$no}." : '') . '</p><p>One of them is called ' . e($creed['one']) . ". Two of them are a disagreement.{$from}</p>{$split}</section>"
        . ($faces !== '' ? "<section><h4>The front row</h4><ul class='fw-faces'>{$faces}</ul></section>" : '') . '</div></div>';
}

/* ---- one chapel ---- */

/**
 * The inside of a chapel, from the back: a window with the faith's sign, a preacher if there is one, benches as full as they are, lamps as bright as the place is, and a rack with a candle for each player who has lit
 * one today. $you: whether the player who looks has a seat.
 */
function faith_inside_svg(array $c, array $f, int $lit, bool $you): string
{
    $glow = round(0.1 + $c['fervour'] / 100 * 0.5, 2);
    $o = "<svg viewBox='0 0 900 330' preserveAspectRatio='xMidYMid slice' role='img' aria-label='Inside: " . number_format($c['souls']) . " in the pews' style='--f:" . faith_hue($f['colour']) . "'>"
        . "<defs><radialGradient id='fw-lamp'><stop offset='0' stop-color='#FFDF9A'/><stop offset='.3' stop-color='#F6C667' stop-opacity='.42'/><stop offset='1' stop-color='#F6C667' stop-opacity='0'/></radialGradient></defs>"
        . "<path fill='#1B191E' d='M0 0h900v330H0z'/><path fill='#232026' d='M0 0h120v330H0zM780 0h120v330H780z'/><path fill='#141216' d='M112 0h16v330h-16zM772 0h16v330h-16z'/><path fill='#2B211A' d='M128 176h644v70H128z'/><path stroke='#1D1611' stroke-width='3' d='M" . implode('v70M', array_map(fn (int $x): string => "{$x} 176", range(174, 726, 46))) . "v70'/><path fill='#3B2C21' d='M128 170h644v8H128z'/>";
    // the window, in eight panes, and the light that comes through it
    $o .= "<path fill='var(--f)' opacity='" . round($glow / 5, 2) . "' d='M394 92L250 330h400L506 92z'/><circle cx='450' cy='88' r='72' fill='#0F0E11'/><circle cx='450' cy='88' r='64' fill='var(--f)' opacity='.32'/>";
    for ($i = 0; $i < 8; $i++) {
        [$a, $b] = [$i * M_PI / 4 + 0.06, ($i + 1) * M_PI / 4 - 0.06];
        $o .= "<path fill='var(--f)' opacity='" . [0.55, 0.3, 0.75, 0.4, 0.6, 0.25, 0.7, 0.45][($i + $c['id']) % 8] . "' d='M" . round(450 + 34 * cos($a)) . ' ' . round(88 + 34 * sin($a)) . 'L' . round(450 + 62 * cos($a)) . ' ' . round(88 + 62 * sin($a)) . 'A62 62 0 0 1 ' . round(450 + 62 * cos($b)) . ' ' . round(88 + 62 * sin($b)) . 'L' . round(450 + 34 * cos($b)) . ' ' . round(88 + 34 * sin($b)) . "z'/>";
    }
    $o .= "<circle cx='450' cy='88' r='31' fill='#141216'/><path transform='translate(424 62) scale(2.160)' fill='none' stroke='var(--f)' stroke-width='1.700' stroke-linecap='round' stroke-linejoin='round' d='" . (MCC_FAITH_MARKS[$f['creed']] ?? MCC_FAITH_MARKS['']) . "'/>";
    foreach ([176, 292, 608, 724] as $x) {                               // four lamps on their cords
        $o .= "<path stroke='#0C0B0E' stroke-width='2' d='M{$x} 0v66'/><circle class='fw-glow' cx='{$x}' cy='84' r='78' fill='url(#fw-lamp)' opacity='" . min(1, round($glow * 1.7, 2)) . "'/><path fill='#40362A' d='M" . ($x - 17) . ' 80l9-15h16l9 15z' . "'/><path fill='#FFE9B0' d='M" . ($x - 9) . " 80a9 7 0 0018 0z' opacity='" . round(0.35 + $glow, 2) . "'/>";
    }
    // the platform, and whoever has the most to say
    $o .= "<path fill='#4A3626' d='M340 232h220v18H340z'/><path fill='#5F4631' d='M332 226h236v8H332z'/>";
    if ($c['preacher'] > 0) {
        $hat = crc32("hat/{$c['preacher']}") % 3;
        $o .= "<path fill='#0C0A0D' d='M450 140c-11 0-17 8-17 18 0 8 4 14 9 17v5c-20 4-30 14-32 32l-2 16h84l-2-16c-2-18-12-28-32-32v-5c5-3 9-9 9-17 0-10-6-18-17-18z'/>" . ['', "<path fill='#0C0A0D' d='M426 148h48l-8-4-3-14c-7-4-19-4-26 0l-3 14z'/>", "<path fill='#0C0A0D' d='M431 150c0-16 38-16 38 0l10 2-2 3h-46z'/>"][$hat]
            . "<path stroke='#0C0A0D' stroke-width='9' stroke-linecap='round' fill='none' d='M" . ($c['fervour'] >= 60 ? '478 192l22-34' : '476 194l18 14') . "'/>";
    }
    $o .= "<path fill='#6B4E35' d='M418 194h64l-7 40h-50z'/><path fill='#7F5E41' d='M410 188h80v9h-80z'/><path fill='#E8DFC8' d='M426 182l22 4v5l-24-3zM474 182l-24 4v5l26-3z'/>";
    // the rack: two rows of ten
    $o .= "<path fill='#33302F' d='M596 214h112v5H596zM604 196h96v4h-96zM600 219h5v27h-5zM699 219h5v27h-5z'/>";
    $wax = $flame = $halo = '';
    for ($i = 0; $i < 20; $i++) {
        [$x, $y] = $i < 10 ? [602 + $i * 11, 214] : [609 + ($i - 10) * 9.500, 196];
        $high = 7 + crc32("wax/{$c['id']}/{$i}") % 6;
        $wax .= "M{$x} {$y}h4v-{$high}h-4z";
        if ($i < $lit) {
            [$cx, $cy] = [$x + 2, $y - $high];
            $flame .= "M{$cx} " . ($cy - 9) . "c4 5 3 8 0 8s-4-3 0-8z";
            $halo .= "<circle cx='{$cx}' cy='" . ($cy - 4) . "' r='22'/>";
        }
    }
    $o .= "<path fill='#D8CFB8' d='{$wax}'/>" . ($flame !== '' ? "<g class='fw-glow' fill='url(#fw-lamp)' opacity='.8'>{$halo}</g><path class='fw-flame' fill='#FFD978' d='{$flame}'/>" : '');
    // three rows of benches either side of the aisle, with people in them
    $full = min(1.0, 0.12 + sqrt($c['souls'] / 260) * 0.9);
    foreach ([[256, 9, 11, 128, 772, '#0E0C10', '#3E2D20'], [282, 11, 14, 74, 826, '#0B0A0D', '#4A3626'], [312, 14, 18, 14, 886, '#080709', '#57402D']] as $row => [$y, $r, $s, $from, $to, $dark, $wood]) {
        [$heads, $step, $aisle] = ['', $r * 3.4, 34 + $row * 9];
        foreach ([[$from, 450 - $aisle], [450 + $aisle, $to]] as $side => [$a, $b]) {
            for ($n = 0, $x = $a + $step * 0.7; $x < $b - $step * 0.4; $x += $step, $n++) {
                $dice = crc32("seat/{$c['id']}/{$row}/{$side}/{$n}");
                if ($dice % 1000 >= $full * 1000 || $you && $row === 2 && $side === 0 && $x > $b - $step * 1.6) {
                    continue;
                }
                $heads .= faith_head($x + $dice % 7 - 3, $y - $r - 5 - $dice % 5, $r, $s, $dice % 4);
            }
        }
        $o .= "<path fill='{$dark}' d='{$heads}'/>";
        if ($you && $row === 2) {
            [$x, $top] = [450 - $aisle - $step * 0.8, $y - $r - 8];
            $all = faith_head($x, $top, $r, $s, 1);
            $hat = strrpos($all, 'M');                                   // the last part of it: gold, so that somebody can find themselves
            $o .= "<path fill='#241B10' d='" . substr($all, 0, $hat) . "'/><path fill='#E3B53A' d='" . substr($all, $hat) . "'/>";
        }
        foreach ([[$from - 10, 450 - $aisle + 4], [450 + $aisle - 4, $to + 10]] as [$a, $b]) {
            $o .= "<path fill='{$wood}' d='M{$a} {$y}H{$b}v" . ($row === 2 ? 30 : 22) . "H{$a}z'/><path fill='#fff' opacity='.09' d='M{$a} {$y}H{$b}v3H{$a}z'/>";
        }
    }
    return $o . '</svg>';
}

/** A head and shoulders from behind, as part of a path: $kind has no hat, a cap, a brim or a bun. */
function faith_head(float $x, float $y, int $r, int $s, int $kind): string
{
    [$x, $y] = [round($x), round($y)];
    $d = "M{$x} " . ($y - $r) . "a{$r} {$r} 0 0 1 0 " . 2 * $r . "a{$r} {$r} 0 0 1 0-" . 2 * $r . 'zM' . ($x - $s) . ' ' . ($y + $r + 12) . "c0-14 6-16 {$s}-16s{$s} 2 {$s} 16z";
    return $d . match ($kind) {
        1 => 'M' . ($x - $r - 4) . ' ' . ($y - 3) . 'h' . 2 * $r + 8 . "l-4-4-1-{$r}h-" . 2 * $r - 2 . "l-1 {$r}z",
        2 => 'M' . ($x - $r - 1) . ' ' . ($y - 2) . 'c0-' . ($r + 4) . ' ' . 2 * $r + 2 . '-' . ($r + 4) . ' ' . 2 * $r + 2 . ' 0z',
        3 => "M{$x} " . ($y - $r - 7) . 'a5 5 0 0 1 0 10a5 5 0 0 1 0-10z',
        default => '',
    };
}

/** What a player can do on a chapel's page: take a seat, light today's candle, and what a keeper settles. */
function faith_seat_html(array $c, array $ir, array $me, int $keeper, string $token): string
{
    $id = $c['id'];
    $form = fn (string $inner, array $with, string $class = ''): string => play_form("faith.php?c={$id}", 'faith', $inner, $with + ['c' => $id], $class, $token);
    if ($me['chapel'] !== $id) {
        $why = match (true) {
            (int)$ir['location'] !== $c['city'] => 'You would have to be in ' . text_show(city_name($c['city'])) . ' to sit down in it.',
            (int)$ir['jail'] > 0 => 'You are in jail, and they do not deliver.',
            (int)$ir['hospital'] > 0 => 'You are in hospital. The benches here are worse than the beds.',
            default => '',
        };
        $moves = $me['chapel'] === 0 ? 'Anybody may have a seat. It costs nothing, and it pays nothing.' : ($me['faith'] === $c['faith'] ? 'You would give up your seat in the other chapel. They know half as much about you here.' : 'You would give up your seat, and what they know you for: this is another faith.');
        return "<section class='fw-seat'><div><h4>There is room on the bench</h4><p>" . ($why !== '' ? $why : $moves) . '</p></div>' . ($why === '' ? $form('<button>' . ($me['chapel'] > 0 ? 'Move here' : 'Take a seat') . '</button>', ['do' => 'join']) : '') . '</section>';
    }
    $out = "<section class='fw-seat'><div><h4>This is your seat</h4><p>" . e(faith_known($me['standing'])) . "</p><p class='fw-standing'><b>{$me['standing']}</b> standing<span class='bar' style='--v:{$me['standing']}%'><i></i></span><small>One a day, for a candle. After " . (MCC_PEW_GRACE + 1) . " days without one it starts to wear off.</small></p></div><div class='fw-act'>"
        . ($me['today'] ? "<span class='fw-done'>" . ui_icon('check', 18) . 'Candle lit today</span>' : $form('<button>Light a candle</button>', ['do' => 'candle'])) . $form("<button class='ghost'>Give up the seat</button>", ['do' => 'leave']) . '</div></section>';
    if ($me['keeper']) {
        $words = faith_words('pews');
        $pick = fn (string $name, array $all, string $is): string => "<select id='fw-{$name}' name='{$name}'>" . implode('', array_map(fn (string $k, string $w): string => "<option value='{$k}'" . ($k === $is ? ' selected' : '') . '>' . e($w) . '</option>', array_keys($all), $all)) . '</select>';
        $day = living_day();
        $out .= "<section class='fw-keys'><h4>" . ui_icon('key', 22) . "You have the keys</h4><p>You say what the sermon is about and where the plate goes, once a day each. You never see a dollar of it, and neither does the preacher while you have them. A week without a candle, and somebody else has them.</p><div class='fw-says'>"
            . ($me['spoke'] >= $day ? '<p>The sermon is settled for today.</p>' : $form("<label for='fw-theme'>The next sermon</label>" . $pick('theme', array_map(fn (array $t): string => $t[0], pew_themes()), $c['theme']) . '<button>Tell the preacher</button>', ['do' => 'sermon']))
            . ($me['passed'] >= $day ? '<p>The plate is settled for today.</p>' : $form("<label for='fw-goes'>The plate goes to</label>" . $pick('goes', array_map(fn (string $k): string => $words['goes'][$k][0], array_combine(MCC_PEW_GOES, MCC_PEW_GOES)), $c['goes']) . '<button>Settle it</button>', ['do' => 'plate']))
            . '</div>' . $form("<button class='ghost'>Hang the keys up</button>", ['do' => 'hand']) . '</section>';
    } elseif ($keeper === 0 && $me['standing'] >= MCC_PEW_KEEPER && !cast_is($me['userid'])) {
        $out .= "<section class='fw-seat'><div><h4>The keys are on the hook</h4><p>This chapel has no keeper, and they know you. A keeper says what the sermon is about and where the plate goes. There is nothing in it for you but the keys.</p></div>" . $form("<button class='ghost'>Take the keys</button>", ['do' => 'keep']) . '</section>';
    } elseif ($keeper === 0 && !cast_is($me['userid'])) {
        $out .= "<p class='quiet'>This chapel has no keeper. At a standing of " . MCC_PEW_KEEPER . ' they would trust you with the keys.</p>';
    }
    return $out;
}

/** One prayer somebody can be heard saying. */
function faith_prayer_html(array $p, bool $can, int $chapel, string $token, int $now): string
{
    $n = (int)$p['candles'];
    return "<li><blockquote>" . e((string)$p['line']) . "</blockquote><p><a href='viewuser.php?u={$p['userid']}'>" . art_face_img((int)$p['userid'], 28) . e(resident_plain((string)$p['username'])) . '</a><small>' . ($n > 0 ? ($n === 1 ? 'One candle' : number_format($n) . ' candles') . ' lit for it. ' : '') . ucfirst(faith_waits((int)$p['ends'] - $now)) . '.</small></p>'
        . ($can ? play_form("faith.php?c={$chapel}", 'faith', "<button class='ghost' aria-label='Light a candle for " . e(resident_plain((string)$p['username'])) . "'>" . ui_icon('lamp', 18) . 'Light one for it</button>', ['do' => 'candle', 'c' => $chapel, 'prayer' => (int)$p['id']], '', $token) : '') . '</li>';
}

/** How long somebody will go on waiting for an answer. */
function faith_waits(int $left): string
{
    return $left < 7200 ? 'they are about to give up' : 'they will give it ' . ($left < 2 * 86400 ? intdiv($left, 3600) . ' more hours' : intdiv($left, 86400) . ' more days');
}

/** faith.php?c= : $c is a row of faith_chapels(). */
function faith_chapel_html(array $c, array $ir, array $me, string $token, ?int $now = null): string
{
    global $db;
    $now ??= time();
    [$id, $faiths, $words, $day] = [$c['id'], faiths(), faith_words('pews'), living_day($now)];
    [$f, $foe] = [$faiths[$c['faith']], faith_chapels()[$c['foe']] ?? null];
    $here = $db->all('SELECT `f`.`userid`, `f`.`standing`, `f`.`lit`, `u`.`username`, ' . '(' . real_shown_sql('u', (int)$ir['userid']) . ') AND NOT ' . seek_unseen_sql('u', $now) . ' AND NOT ' . seek_away_sql('u', $now) . ' AS `shown` FROM `v4_faith_players` AS `f` INNER JOIN `users` AS `u` ON `u`.`userid` = `f`.`userid` WHERE `f`.`chapel` = ? ORDER BY `f`.`standing` DESC, `f`.`userid` LIMIT 60', [$id]);
    $lit = array_column($here, 'lit', 'userid');
    $rack = count(array_filter($here, fn (array $p): bool => ((int)$p['shown'] === 1 || (int)$p['userid'] === (int)$ir['userid']) && (int)$p['lit'] >= $day));      // no more candles than people below
    $keeper = faith_keeper($c, $now, isset($lit[$c['keeper']]) ? (int)$lit[$c['keeper']] : null);
    $waiting = $db->all('SELECT `p`.*, `u`.`username` FROM `v4_prayers` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`chapel` = ? AND `p`.`state` = 0 AND `p`.`ends` > ? ORDER BY `p`.`candles` DESC, `p`.`ends`, `p`.`id` LIMIT ' . MCC_FAITH_OVERHEARD, [$id, faith_prayers_clock($now)]);
    $names = faith_names([$c['preacher']]);
    $mine = $me['chapel'] === $id;
    $overheard = implode('', array_map(fn (array $p): string => faith_prayer_html($p, $mine && !$me['today'], $id, $token, faith_prayers_clock($now)), $waiting));
    $players = '';
    foreach ($here as $p) {
        $who = (int)$p['userid'];
        $left = pew_standing((int)$p['standing'], (int)$p['lit'], $day);
        if ((int)$p['shown'] === 1 || $who === (int)$ir['userid']) {
            $players .= "<li><a href='viewuser.php?u={$who}'>" . art_face_img($who, 40) . '<span>' . e((string)$p['username']) . '</span></a><small>' . ($who === $keeper ? 'Has the keys' : ($who === (int)$ir['userid'] ? 'You' : ($left >= 45 ? 'Has a cup here' : ($left >= 7 ? 'Has a place on the bench' : 'Newish')))) . '</small></li>';
        }
    }
    $theme = pew_themes()[$c['theme']] ?? null;
    $goes = $words['goes'][$c['goes']] ?? $words['goes']['poor'];
    [, $heat] = faith_upto('fervour', $c['fervour']);
    $feast = $c['feast'] > $now ? '<div><dt>Next</dt><dd>' . e(ucfirst(faith_feast_name($c))) . '<small>' . date('l j F', $c['feast']) . '</small></dd></div>' : '';
    $why = $foe === null ? '' : faith_foe_why($c);
    return "<p class='fw-back'><a href='faith.php'>All the faiths</a></p><header class='fw-inside'>" . faith_inside_svg($c, $f, $rack, $mine) . '<div>' . faith_sign($f, 48) . '<div><h3>' . e($c['name']) . "</h3><p><a href='faith.php?f={$f['id']}'>" . e($f['name']) . '</a>, ' . text_show(city_name($c['city'])) . '. ' . number_format($c['souls']) . ' in the pews.</p></div></div></header>'
        . faith_seat_html($c, $ir, $me, $keeper, $token)
        . "<div class='fw-two'><div><section class='fw-overheard'><h4>Overheard in the pews</h4>" . ($overheard !== '' ? "<ul>{$overheard}</ul>" . ($mine ? '' : "<p class='quiet'>Whoever has a seat here can light a candle for one of them.</p>") : "<p class='quiet'>" . e(faith_line('pews', 'quiet', "quiet/{$id}/{$day}")) . '</p>') . '</section>'
        . faith_record_html('`chapel` = ?', [$id], 'What is remembered', 'It has a short memory so far.', false) . "</div><div class='fw-side'>"
        . "<section><h4>The pulpit</h4>" . ($c['preacher'] > 0 ? "<p class='fw-prophet'>" . art_face_img($c['preacher'], 72) . '<span><b>' . faith_who($c['preacher'], $names) . '</b>' . ($f['prophet'] === $c['preacher'] ? 'Preaches here, and is their prophet, and has told you so.' : 'Preaches here.') . '</span></p>' : '<p>Empty, for now. Somebody in the front row has started to clear their throat.</p>')
        . "<dl class='fw-facts'>" . ($theme !== null ? '<div><dt>The sermon</dt><dd>' . e($theme[1]) . '</dd></div>' : '') . '<div><dt>The room</dt><dd>' . faith_fervour_html($c['fervour']) . '<small>' . e($heat) . '</small></dd></div><div><dt>The plate</dt><dd>' . e($goes[1]) . '</dd></div>'
        . '<div><dt>Among themselves</dt><dd>' . e(faith_upto('strain', $c['strain'])) . '</dd></div>'
        . ($foe !== null && isset($faiths[$foe['faith']]) ? "<div class='fw-foe'><dt>Not speaking to</dt><dd><a href='faith.php?c={$foe['id']}'>" . e($foe['name']) . '</a>' . ($why !== '' ? '<small>' . e($why) . '</small>' : '') . '<small>It stands at ' . max(0, $c['score']) . ' to ' . max(0, $foe['score']) . '.</small></dd></div>' : '') . $feast
        . '<div><dt>Open since</dt><dd>' . date('j F Y', $c['began']) . '</dd></div></dl></section>'
        . '<section><h4>Players in the pews</h4>' . ($players !== '' ? "<ul class='fw-players'>{$players}</ul>" : "<p class='quiet'>None yet. The rest of them are residents, and played by the computer.</p>") . '</section></div></div>';
}
