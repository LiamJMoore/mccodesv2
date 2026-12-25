<?php
declare(strict_types=1);

/**
 * LMCodes: how power looks. The drawing and the words of power.php, the line on a resident's profile, and the teaser other pages carry.
 * What is shown is worked out in ResidentPower.php. Names of people, gangs, companies and parties are plain text until they are printed here.
 */

/** A small city hall, its own shape in every city: the flag is the party's, the windows are lit when somebody runs the place. A field of 96 by 88. */
function power_hall(int $city, string $colour, bool $held): string
{
    $r = art_random($city * 389 + 71);
    [$stone, $shade] = [['#8E8571', '#5F584A'], ['#7E8582', '#535957'], ['#9A7F63', '#664F3E'], ['#85808C', '#585360']][$r(0, 3)];
    if (!$held) {
        [$stone, $shade] = ['#47464A', '#313035'];
    }
    [$dark, $lamp] = ['#17151A', $held ? '#F2CF6B' : '#211F24'];
    $half = $r(26, 34);
    $roof = $r(0, 3);
    [$l, $w] = [48 - $half, $half * 2];
    $top = match ($roof) {                                         // dome, tower, stepped tower, twin turrets
        0 => fa_p('M36 40c0 -21 24 -21 24 0z', $stone) . fa_r(34, 40, 28, 4, $shade),
        1 => fa_r(41, 22, 14, 24, $stone) . fa_p('M39 22l9 -8l9 8z', $shade),
        2 => fa_r(37, 34, 22, 12, $shade) . fa_r(42, 22, 12, 12, $stone),
        default => fa_r($l, 34, 9, 16, $stone) . fa_r($l + $w - 9, 34, 9, 16, $stone) . fa_p("M{$l} 34l4.500 -8l4.500 8zM" . ($l + $w - 9) . ' 34l4.500 -8l4.500 8z', $shade),
    };
    $pole = [24, 14, 22, 42][$roof];
    $o = "<svg class='pw-hall' viewBox='0 0 96 88' aria-hidden='true'>" . $top . fa_p('M' . ($l - 3) . ' 54L48 41L' . ($l + $w + 3) . ' 54z', $stone) . fa_r($l, 54, $w, 26, $shade);
    for ($i = 0, $n = intdiv($w, 11); $i < $n; $i++) {
        $x = $l + 3 + $i * ($w - 6) / $n + ($w / $n - 9) / 2;
        $o .= fa_r(round($x, 1), 58, 5, 9, $r(0, 3) > 0 ? $lamp : $dark, $held && $r(0, 4) === 0 ? " class='pw-lamp'" : '');
    }
    $o .= fa_r(44, 66, 8, 14, $lamp) . fa_r($l - 5, 80, $w + 10, 3, $stone) . fa_r($l - 9, 83, $w + 18, 5, $shade) . "<path d='M48 {$pole}V" . ($pole - 13) . "' stroke='#C9C1AE' stroke-width='1.300'/>";
    return $o . ($held ? "<path class='pw-flag' d='M48 " . ($pole - 13) . "q6 -2 11 0t11 0v8q-6 2 -11 0t-11 0z' fill='{$colour}'/>" : '') . '</svg>';
}

/** Whether they went up or down since Monday, in one small mark that says it in words too. */
function power_arrow(int $place, int $was): string
{
    if ($place < 1) {
        return '';
    }
    if ($was < 1) {
        return "<em class='pw-new'>New</em>";
    }
    $by = $was - $place;
    return $by === 0 ? "<em class='pw-still'>Holding</em>" : "<em class='" . ($by > 0 ? 'pw-up' : 'pw-down') . "'><span class='sr'>" . ($by > 0 ? 'Up' : 'Down') . '</span> ' . number_format(abs($by)) . '</em>';
}

/** What somebody runs, as links, with the first letter large. $most: how many of it. */
function power_holds_html(array $holds, int $most = 3): string
{
    $more = count($holds) - $most;
    $bits = array_map(fn (array $h, int $i): string => "<a href='" . e($h[2]) . "'>" . e($i === 0 ? ucfirst($h[1]) : $h[1]) . '</a>', array_slice($holds, 0, $most), range(0, min($most, max(1, count($holds))) - 1));
    return implode(', ', $bits) . ($more > 0 ? ", and {$more} more" : '');
}

/** The government: whoever leads it in a frame, the parties, and every city hall in a row. */
function power_government_html(array $g): string
{
    $held = count(array_filter($g['seats'], fn (array $s): bool => $s['runs'] !== ''));
    $out = "<section class='pw-gov'><h4 class='sr'>The government</h4>";
    if ($g['head'] > 0 || $g['name'] !== '') {
        $face = $g['head'] > 0 ? "<a class='pw-frame' href='viewuser.php?u={$g['head']}' tabindex='-1' aria-hidden='true'>" . art_face_img($g['head'], 128) . '</a>' : '';
        $name = $g['head'] > 0 ? "<a href='viewuser.php?u={$g['head']}'>" . e($g['name']) . '</a>' : e($g['name']);
        $say = ($g['party'] !== '' ? "<i class='pw-dot' style='--p:{$g['colour']}'></i>" . e($g['party']) : 'Belongs to no party') . ($g['coalition'] ? ', with ' . e(implode(' and ', $g['coalition'])) : '');
        $out .= "<div class='pw-head'>{$face}<div><p>Leads the government</p><b>{$name}</b><p>{$say}" . ($g['since'] > 0 ? '. In since ' . date('j F', $g['since']) : '') . '</p></div></div>';
    } else {
        $out .= "<div class='pw-head none'><span class='pw-frame'>" . ui_icon('hall', 64) . '</span><div><p>Leads the government</p><b>Nobody</b><p>' . ($held === 0 ? 'Every chair is empty, and there is a draught. The next count is on Monday.' : 'Every city for itself. No party has enough of them to speak for the rest.') . '</p></div></div>';
    }
    if ($g['parties']) {
        $out .= "<ul class='pw-parties'>";
        foreach ($g['parties'] as $name => $n) {
            $colour = array_column(array_filter($g['seats'], fn (array $s): bool => $s['party'] === (string)$name), 'colour')[0] ?? '#E3B53A';
            $out .= "<li style='--p:{$colour};--n:{$n}'><b>{$n}</b> " . e((string)$name) . '</li>';
        }
        $out .= '</ul>';
    }
    $out .= "<ul class='pw-cities'>";
    foreach ($g['seats'] as $city => $s) {
        $who = $s['runs'] === '' ? 'Nobody' : $s['runs'];
        $out .= "<li class='" . ($s['runs'] === '' ? 'dark' : ($s['player'] ? 'ours' : '')) . "'><a href='cityhall.php?city={$city}'>" . power_hall($city, $s['colour'], $s['runs'] !== '') . '<b>' . e($s['name']) . '</b><span>' . e($who) . '</span>' . ($s['player'] ? '<small>' . (cast_named($s['runs']) ? 'Played by an AI' : 'A player') . '</small>' : ($s['party'] !== '' ? '<small>' . e($s['party']) . '</small>' : '')) . '</a></li>';
    }
    return $out . '</ul></section>';
}

/** What became of all of them, as one line cut in four. */
function power_split_html(array $c): string
{
    $all = max(1, $c['here']);
    $parts = ['heads' => ['run something', 'A city, a gang or a company', 'residents.php'], 'gang' => ['answer to somebody', 'In a gang that is not theirs', 'gangs.php'], 'staff' => ['work for somebody', 'At a post or on a payroll', 'firms.php'], 'rest' => ['keep to themselves', 'A room, a job, and no meetings', 'residents.php']];
    $bar = $list = '';
    foreach ($parts as $k => [$what, $line, $href]) {
        $pc = $c[$k] * 100 / $all;
        $bar .= $c[$k] > 0 ? "<i class='s-{$k}' style='flex-grow:" . max(0.6, round($pc, 2)) . "'></i>" : '';
        $list .= "<li class='s-{$k}'><b>" . number_format($c[$k]) . "</b> {$what}<small>" . e($line) . '</small></li>';
    }
    return "<section class='pw-split'><div aria-hidden='true'>{$bar}</div><ul>{$list}</ul></section>";
}

/** The ten with most to say, on four steps: one, two, three and four of them. */
function power_steps_html(array $people): string
{
    if (!$people) {
        return talk_empty('users', 'Nobody has got anywhere yet', 'Give them a week. Somebody always wants to run things.');
    }
    $most = max(1, $people[0]['clout']);
    $out = "<ol class='pw-steps'>";
    foreach ($people as $p) {
        $size = [1 => 116, 2 => 84, 3 => 84][$p['place']] ?? 60;
        $out .= "<li class='k{$p['place']}'><a class='pw-face' href='viewuser.php?u={$p['userid']}' tabindex='-1' aria-hidden='true'>" . art_face_img($p['userid'], $size) . "</a><div><span class='pw-n'>{$p['place']}</span><a class='pw-who' href='viewuser.php?u={$p['userid']}'>" . e($p['name']) . '</a>'
            . '<p>' . ($p['holds'] ? power_holds_html($p['holds'], $p['place'] < 4 ? 3 : 2) : 'Holds nothing on paper') . "</p><p class='pw-clout'><span class='bar' style='--v:" . max(2, (int)round($p['clout'] * 100 / $most)) . "%'><i></i></span><small>" . ($p['clout'] > 0 ? number_format($p['clout']) . ' clout' : 'Level ' . $p['level']) . '</small>'
            . ($p['clout'] > 0 ? power_arrow($p['place'], $p['was']) : '') . '</p></div></li>';
    }
    return $out . '</ol>';
}

function power_gangs_html(array $gangs): string
{
    if (!$gangs) {
        return "<p class='quiet'>None yet. It takes one of them with money and a grievance.</p>";
    }
    $most = max(1, ...array_column($gangs, 'members'));
    $out = "<ol class='pw-list'>";
    foreach ($gangs as $id => $g) {
        $out .= "<li><a class='pw-crest' href='gangs.php?action=view&amp;ID={$id}' tabindex='-1' aria-hidden='true'>" . gang_crest($id, $g['name'], $g['pref'], 44, true) . "</a><div><a class='pw-who' href='gangs.php?action=view&amp;ID={$id}'>" . e($g['name']) . '</a><p>'
            . ($g['boss'] > 0 ? "Under <a href='viewuser.php?u={$g['boss']}'>" . e($g['boss_name']) . '</a>' : 'Nobody is in charge') . ($g['city_name'] !== '' ? ", in {$g['city_name']}" : '') . '. ' . number_format($g['respect']) . ' respect' . ($g['turf'] > 0 ? ', and ' . ($g['turf'] === 1 ? 'a city' : "{$g['turf']} cities") . ' this week' : '')
            . ".</p><span class='bar' style='--v:" . max(2, (int)round($g['members'] * 100 / $most)) . "%'><i></i></span></div><b>" . number_format($g['members']) . '<small>' . ($g['members'] === 1 ? 'member' : 'members') . '</small></b></li>';
    }
    return $out . '</ol>';
}

/** The companies, with the first of them drawn as it stands today. */
function power_firms_html(array $firms): string
{
    if (!$firms) {
        return "<p class='quiet'>None yet. A newsstand is $" . number_format(MCC_FIRMS['stand']['price']) . ', and they are saving.</p>';
    }
    $first = reset($firms)['row'];
    $out = "<a class='pw-scene' href='firms.php?f={$first['id']}' tabindex='-1' aria-hidden='true'>" . firm_scene(firm_unpack($first), firm_world()[firm_today()]['sky'] ?? 'clear', art_phase()) . '</a>';
    $out .= "<ol class='pw-list firms'>";
    foreach ($firms as $id => $f) {
        $out .= "<li><div><a class='pw-who' href='firms.php?f={$id}'>" . e(resident_plain($f['name'])) . '</a><p>' . e($f['kind_name']) . ($f['city_name'] !== '' ? " in {$f['city_name']}" : '') . ". <a href='viewuser.php?u={$f['owner']}'>" . e($f['owner_name']) . '</a> owns it. ' . ($f['staff'] === 0 ? 'No staff' : ($f['staff'] === 1 ? 'One on the books' : number_format($f['staff']) . ' on the books'))
            . ", {$f['stars']} of 10 for its name.</p></div><b>" . money_formatter($f['worth']) . '<small>put into it</small></b></li>';
    }
    return $out . '</ol>';
}

function power_feuds_html(array $feuds): string
{
    $out = '';
    foreach ($feuds as $f) {
        $side = fn (string $k): string => "<a href='viewuser.php?u={$f[$k]}'>" . art_face_img((int)$f[$k], 52) . '<span>' . e((string)$f["{$k}_name"]) . '</span></a>';
        $out .= '<li>' . $side('a') . "<b>{$f['won_a']}<small>to</small>{$f['won_b']}</b>" . $side('b') . '</li>';
    }
    return $out === '' ? '' : "<section class='pw-feuds'><h4>Not on speaking terms</h4><ul>{$out}</ul></section>";
}

/** Where the player reading this stands among them, and where a player starts. At most one query. */
function power_you_html(array $ir): string
{
    global $db;
    $id = (int)$ir['userid'];
    $say = [];
    foreach (power_government()['seats'] as $s) {
        if ($s['don'] === $id) {
            $say[] = 'You run ' . e($s['name']) . '. They all want it';
        }
    }
    $gang = (int)$ir['gang'] === 0 ? null : $db->row('SELECT `g`.`gangNAME`, `g`.`gangRESPECT`, (SELECT COUNT(*) FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `o` ON `o`.`gangID` = `x`.`gang` WHERE `o`.`gangRESPECT` > `g`.`gangRESPECT`) AS `above` FROM `gangs` AS `g` WHERE `g`.`gangID` = ?', [(int)$ir['gang']]);
    if ($gang !== null) {
        $say[] = gang_show($gang['gangNAME']) . ' has ' . number_format((int)$gang['gangRESPECT']) . ' respect, which would put it ' . power_th((int)$gang['above'] + 1) . ' among theirs';
    }
    return "<p class='pw-you'><b>And you?</b> " . ($say ? implode('. ', $say) . '.' : 'You are not on this page yet.') . " Everybody on it plays by your rules. <a href='cityhall.php'>Stand against them</a>, <a href='turf.php'>take their streets</a>, or <a href='business.php'>outsell them</a>.</p>";
}

/**
 * Lines of the record, with the names in them as links. $rows: from power_record(). One query, for people, gangs and companies together.
 */
function power_lines(array $rows): array
{
    global $db;
    $in = fn (string ...$cols): string => implode(',', array_unique([0, ...array_map('intval', array_merge(...array_map(fn (string $c): array => array_column($rows, $c), $cols)))]));
    $who = $gangs = $firms = [];
    foreach ($db->all("SELECT 'who' AS `what`, `userid` AS `id`, `username` AS `name` FROM `users` WHERE `userid` IN ({$in('who', 'other')}) UNION ALL SELECT 'gang', `gangID`, CONVERT(`gangNAME` USING latin1) FROM `gangs` WHERE `gangID` IN ({$in('gang')})
        UNION ALL SELECT 'firm', `id`, `name` FROM `v4_firms` WHERE `id` IN ({$in('firm')})") as $n) {
        match ($n['what']) {
            'who' => $who[(int)$n['id']] = (string)$n['name'],
            'gang' => $gangs[(int)$n['id']] = gang_plain($n['name']),
            default => $firms[(int)$n['id']] = (string)$n['name'],
        };
    }
    foreach ($rows as &$r) {
        $line = e((string)$r['line']);
        $put = [];
        foreach ([['viewuser.php?u=', (int)$r['who'], $who], ['viewuser.php?u=', (int)$r['other'], $who], ['gangs.php?action=view&amp;ID=', (int)$r['gang'], $gangs], ['firms.php?f=', (int)$r['firm'], $firms]] as $i => [$href, $id, $of]) {
            $name = e((string)($of[$id] ?? ''));
            // the whole name, or without the mark: a line may leave it off
            foreach ($name === '' ? [] : array_unique([$name, e(resident_plain((string)$of[$id]))]) as $as) {
                $at = $as === '' ? false : strpos($line, $as);
                if ($at !== false) {
                    $line = substr_replace($line, "\x01{$i}\x02", $at, strlen($as));       // links go in at the end, so that a name is never looked for inside one
                    $put["\x01{$i}\x02"] = "<a href='{$href}{$id}'>{$as}</a>";
                    break;
                }
            }
        }
        $r['html'] = strtr($line, $put);
    }
    return $rows;
}

/** The record: tabs by field, a day at a time, and the pages. */
function power_record_html(string $field, bool $all, int $page): string
{
    $got = power_record($field, $all, $page);
    $url = fn (string $f, bool $a, int $p = 1): string => 'power.php?' . http_build_query(array_filter(['f' => $f, 'all' => $a ? 1 : 0, 'p' => $p > 1 ? $p : 0])) . '#record';
    $icons = ['hall' => 'hall', 'gang' => 'users', 'firm' => 'briefcase', 'city' => 'map'];
    $out = "<section class='pw-record' id='record'><h4>The record</h4><nav class='tabs' aria-label='What about'>";
    foreach (['' => 'Everything'] + MCC_POWER_FIELDS as $k => $name) {
        $out .= "<a href='" . e($url($k, $all)) . "'" . ($k === $field ? " class='on' aria-current='page'" : '') . '>' . e($name) . '</a>';
    }
    $out .= '</nav>';
    if (!$got['rows']) {
        return $out . "<p class='quiet'>" . ($field === '' ? 'Nothing has changed hands yet. It will be written here when it does.' : 'Nothing of that kind has changed hands lately.') . ($all ? '' : " <a href='" . e($url($field, true)) . "'>Look at the small things too</a>.") . '</p></section>';
    }
    $day = '';
    foreach (power_lines($got['rows']) as $r) {
        $on = date('Y-m-d', (int)$r['at']);
        if ($on !== $day) {
            $out .= ($day === '' ? '' : '</ul>') . '<h5>' . ($on === date('Y-m-d') ? 'Today' : ($on === date('Y-m-d', strtotime('yesterday')) ? 'Yesterday' : date('l j F', (int)$r['at']))) . '</h5><ul>';
            $day = $on;
        }
        $city = (int)$r['city'] > 0 ? city_name((int)$r['city']) : '';
        $out .= "<li class='w" . max(1, min(3, (int)$r['weight'])) . " f-" . e((string)$r['field']) . "'>" . ui_icon($icons[$r['field']] ?? 'flag', 20) . "<p>{$r['html']}</p><small>" . ($city !== '' ? "<a href='cityhall.php?city={$r['city']}'>" . e($city) . '</a> ' : '') . date('G:i', (int)$r['at']) . '</small></li>';
    }
    return $out . '</ul>' . talk_pager($got['page'], $got['pages'], fn (int $n): string => $url($field, $all, $n))
        . ($got['from'] === 'power' ? "<p class='quiet'><a href='" . e($url($field, !$all)) . "'>" . ($all ? 'Leave out the small things' : 'Show the small things too') . '</a>. What is history is kept for ever. The rest goes after ' . (MCC_POWER_KEEP / 86400) . ' days.</p>' : '') . '</section>';
}

/** For a resident's profile: how much they count for, as one more line of its facts. '' for the great many who do not. One query. */
function power_panel(int $id): string
{
    $p = power_of($id);
    if ($p === null) {
        return '';
    }
    return "<div class='rp-wide'><dt>Power</dt><dd>" . ($p['holds'] ? power_holds_html($p['holds']) : 'Holds nothing on paper') . '<small>' . ($p['clout'] > 0 ? number_format($p['clout']) . ' clout, ' . power_th($p['place']) . " in <a href='power.php'>the pecking order</a>" . ($p['was'] > 0 && $p['was'] !== $p['place'] ? '. It was ' . power_th($p['was']) . ' on Monday' : '') : "<a href='power.php'>The pecking order</a> has not heard of them") . '.</small></dd></div>';
}

/** One line for another page, from the last count: no query. */
function power_teaser(): string
{
    $c = json_decode((string)($GLOBALS['set']['resident_power'] ?? ''), true);
    $bits = !is_array($c) ? [] : array_filter([($c['head'] ?? '') !== '' ? e($c['head']) . ' leads the government' : '', ($c['top'] ?? '') !== '' && $c['top'] !== ($c['head'] ?? '') ? e($c['top']) . ' has the most to say' : '', ($c['top_gang'] ?? '') !== '' ? e(resident_plain($c['top_gang'])) . ' is the gang to beat' : '']);
    return "<p class='quiet pw-tease'>" . ($bits ? implode(', ', $bits) . '.' : 'They all started with nothing, and some of them want more.') . " <a href='power.php'>The pecking order</a></p>";
}
