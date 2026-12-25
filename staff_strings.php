<?php
declare(strict_types=1);
/**
 * LMCodes: staff, The Strings (engine/mods/Strings.php): something happens to the residents, and the page shows what they make of it. Three pages in one:
 * what is on and what could be, the money (?v=money), and one string with the city before it and now (?s=its number).
 */
global $db, $userid, $h, $set;
require_once('sglobals.php');
staff_need('administrator');
$said = '';
$look = null;                              // [kind, its fields, string_plan()]: a heavy one, asked twice
if (staff_sent('staff_strings', $said)) {
    $do = in_choice('do', ['pull', 'stop', 'peace'], '', $_POST);
    $kind = in_choice('kind', array_keys(MCC_STRINGS), '', $_POST);
    if ($do === 'pull' && $kind !== '') {
        $args = [];
        foreach (MCC_STRINGS[$kind][4] as $k) {
            $args[$k] = in_int($k, 0, $_POST);
        }
        if (MCC_STRINGS[$kind][2] && in_int('confirm', 0, $_POST) !== 1) {
            $look = [$kind, $args, string_plan($kind, $args)];
            if ($look[2]['why'] !== null) {
                $said = staff_error($look[2]['why']);
                $look = null;
            }
        } else {
            $did = string_pull($kind, $args, (int)$userid);
            $said = $did['ok'] ? play_outcome('win', e($did['title']), "It is done, and the rest is up to them. <a href='staff_strings.php?s={$did['id']}'>Before and now</a>") : staff_error($did['why']);
        }
    } elseif ($do === 'stop' || $do === 'peace') {
        $why = $do === 'stop' ? string_stop(in_int('id', 0, $_POST)) : string_war_end(in_int('id', 0, $_POST));
        $said = $why === null ? staff_done($do === 'stop' ? 'Let go. What has happened has happened, and nobody is put back where they were.' : 'Nobody won it.') : staff_error($why);
    }
}
$token = request_csrf_code('staff_strings');
$one = in_int('s', 0, $_GET);
$story = $one > 0 ? string_story($one) : null;
$view = $story !== null ? 'story' : in_choice('v', ['money'], '', $_GET);
$stop = fn (array $s): string => $s['stop'] === '' ? '' : staff_button('staff_strings.php' . ($story !== null ? "?s={$s['id']}" : ''), 'staff_strings', $s['stop'], ['do' => 'stop', 'id' => $s['id']], 'ghost', $token);
echo staff_page_head('The Strings', 'Something happens to the residents, and then they are left to it. What they do about it is up to them and the rules they already had. No player pays for any of it.')
    . "<nav class='tabs' aria-label='The strings'><a href='staff_strings.php'" . ($view === '' ? " class='on' aria-current='page'" : '') . ">Pull one</a><a href='staff_strings.php?v=money'" . ($view === 'money' ? " class='on' aria-current='page'" : '') . '>The economy</a>' . ($view === 'story' ? "<a href='staff_strings.php?s={$one}' class='on' aria-current='page'>Before and now</a>" : '') . '</nav>' . $said;

if ($view === 'story') {
    $s = $story['string'];
    echo strings_card($s, $stop($s), false, false) . "<p class='st-when'>Pulled " . date('l j F, H:i', $s['began']) . ($story['live'] ? '. It is still on, so everything here is as it is this minute.' : ', over ' . date('l j F, H:i', $s['ended']) . '. Kept as it was then.') . ' Other things happen in a city too: not all of this need have to do with it.</p>'
        . strings_moves_html($story) . strings_story_html($story)
        . ($s['kind'] === 'flood' ? "<section><h4>What the others said</h4>" . strings_gates_html($s['gates'], !$story['live']) . '</section>' : '') . strings_lines_html($story);
    $h->endpage();
    exit;
}

if ($view === 'money') {
    $eco = strings_eco();
    $t = $eco['tiles'];
    if (!$t) {
        echo "<p class='st-none'>Nothing has been counted yet. It is done once an hour, a little at a time, while the residents are about.</p>";
        $h->endpage();
        exit;
    }
    $lines = ['res_money' => 'What residents have', 'ply_money' => 'What players have', 'tills' => 'Residents\' tills', 'vaults' => 'Residents\' gangs', 'wages' => 'Wages a day', 'folk' => 'Residents', 'staff' => 'At work', 'ill' => 'In hospital'];
    $col = in_choice('c', array_keys($lines), 'res_money', $_GET);
    $city = isset($eco['cities'][$c = in_int('city', 0, $_GET)]) ? $c : 0;
    $url = fn (string $col, int $city): string => 'staff_strings.php?v=money&amp;c=' . $col . ($city > 0 ? "&amp;city={$city}" : '') . '#line';
    $money = !in_array($col, ['folk', 'staff', 'ill'], true);
    echo strings_split_html($t);
    $n = '';
    foreach (['folk', 'staff', 'wages', 'gang', 'ten', 'ill', 'jail'] as $k) {
        [$name, $is, $as, $was] = $t[$k];
        $n .= '<li><b>' . ($as === 'money' ? worth_short($is) : number_format($is)) . '</b><span>' . e($name) . '</span>' . ($was === null || $was === $is ? '' : strings_change($was, $is, $as === 'money', $k === 'ill' || $k === 'jail')) . '</li>';
    }
    echo "<ul class='st-tiles'>{$n}</ul><section id='line'><h4>The last fortnight" . ($city > 0 ? ' in ' . e($eco['cities'][$city]['name']) : '') . '</h4>' . strings_chart(string_eco_line($col, 14, $city), $money, $lines[$col] . ($city > 0 ? ' in ' . $eco['cities'][$city]['name'] : '')) . "<nav class='st-pick' aria-label='What the line shows'>";
    foreach ($lines as $k => $name) {
        echo "<a href='" . $url($k, $city) . "'" . ($k === $col ? " class='on' aria-current='true'" : '') . '>' . e($name) . '</a>';
    }
    echo '</nav>' . ($city > 0 ? "<p><a href='" . $url($col, 0) . "'>All of the cities together</a></p>" : '') . '</section>';
    echo '<section><h4>This week</h4>' . strings_flows_html($eco['flows']) . '</section>';
    // city by city
    $most = max([1, ...array_column($eco['cities'], 'res_money')]);
    echo "<section><h4>City by city</h4><p class='quiet'>Residents are counted where they live. A city's name shows its own line above.</p><div class='st-cities' role='table'><div class='st-c st-ch' role='row'><span role='columnheader'>City</span><span role='columnheader'>Their money</span><span role='columnheader'>Residents</span><span role='columnheader'>Each has</span><span role='columnheader'>Companies</span><span role='columnheader'>At work</span><span role='columnheader'>In a gang</span><span role='columnheader'>The Hall</span></div>";
    foreach ($eco['cities'] as $id => $c) {
        echo "<div class='st-c" . ($id === $city ? ' on' : '') . "' role='row'><span role='cell'><a href='" . $url($col, $id) . "'><b>" . e($c['name']) . '</b></a>' . ($c['trade'] === 'even' ? '' : "<em class='st-{$c['trade']}'>" . ($c['trade'] === 'boom' ? 'Booming' : 'On its knees') . '</em>')
            . '<small>' . ($c['colour'] !== '' ? "<i style='background:" . e($c['colour']) . "'></i>" : '') . ($c['runs'] === '' ? 'A caretaker' : strings_who((int)$c['don'], $c['runs']) . ($c['player'] ? ', a player' : '')) . "</small></span><span role='cell' class='st-cm'><b>" . worth_short($c['res_money']) . "</b><i style='width:" . round(100 * sqrt($c['res_money'] / $most), 1) . "%'></i></span>"
            . "<span role='cell' data-th='Residents'>" . number_format($c['folk']) . ($c['folk_was'] !== null && $c['folk_was'] !== $c['folk'] ? ' ' . strings_change($c['folk_was'], $c['folk']) : '') . "</span><span role='cell' data-th='Each has'>" . worth_short($c['each']) . "</span><span role='cell' data-th='Companies'>" . number_format($c['firms']) . "</span><span role='cell' data-th='At work'>" . number_format($c['staff']) . "</span><span role='cell' data-th='In a gang'>" . number_format($c['gang']) . "</span><span role='cell' data-th='The Hall'>" . worth_short($c['fund']) . '</span></div>';
    }
    echo '</div></section>';
    // who has most of it
    $top = function (string $title, string $line, array $rows): string {
        $most = max([1, ...array_column($rows, 2)]);
        $o = '';
        foreach ($rows as [$name, $under, $n, $say]) {
            $o .= "<li><span>{$name}" . ($under === '' ? '' : "<small>{$under}</small>") . "</span><b>{$say}</b><i style='width:" . round(100 * $n / $most, 1) . "%'></i></li>";
        }
        return "<section><h4>{$title}</h4><p class='quiet'>{$line}</p>" . ($o === '' ? "<p class='quiet'>Nobody.</p>" : "<ol class='st-top'>{$o}</ol>") . '</section>';
    };
    // from the hourly count, or straight from the book when there has been none: the whole of that count is too much for a page
    $rich = ($set['resident_power'] ?? '') !== '' ? array_slice(power_counted()['rich'], 0, 8) : array_map(fn (int $id, array $r): array => [$id, $r['name'], $r['money']], array_keys($r = power_rich(8)), $r);
    echo "<div class='st-three'>" . $top('The richest', 'What they put by, and their companies.', array_map(fn (array $r): array => [strings_who((int)$r[0], (string)$r[1]), '', (int)$r[2], worth_short($r[2])], $rich))
        . $top('The biggest companies', 'By what each is worth.', array_map(fn (int $id, array $f): array => ["<a href='firms.php?f={$id}'>" . e($f['name']) . '</a>', e($f['city_name']) . ', ' . $f['staff'] . ' at work', $f['worth'], worth_short($f['worth'])], array_keys($f = power_firms(8)), $f))
        . $top('The biggest gangs', 'By respect and numbers.', array_map(fn (int $id, array $g): array => ["<a href='gangs.php?action=view&amp;ID={$id}'>" . e($g['name']) . '</a>', e($g['city_name']) . ', ' . number_format($g['respect']) . ' respect', $g['members'], $g['members'] . ' people'], array_keys($g = power_gangs(8)), $g)) . '</div>'
        . "<p class='quiet'>Counted " . health_ago(max(0, time() - $eco['at'])) . ", once an hour. What sold to whom is on <a href='staff_residents.php'>the residents' page</a>.</p>";
    $h->endpage();
    exit;
}

// ---- the second look
if ($look !== null) {
    [$kind, $args, $plan] = $look;
    $o = '';
    foreach ($plan['lines'] as $line) {
        $o .= '<li>' . e(ucfirst($line)) . '</li>';
    }
    echo "<section class='st-look' data-outcome='info'>" . ui_icon(MCC_STRING_ICONS[$kind], 40) . '<div><h4>' . e($plan['title']) . "?</h4><ul>{$o}</ul><div class='st-go'>" . staff_button('staff_strings.php', 'staff_strings', 'Do it', ['do' => 'pull', 'kind' => $kind, 'confirm' => 1] + $args, 'danger', $token) . "<a class='btn ghost' href='staff_strings.php'>Leave them be</a></div></div></section>";
}

// ---- what is on
$menu = strings_menu();
$live = strings_live();
usort($live, fn (array $a, array $b): int => [$b['kind'] === 'flood', $b['kind'] === 'sick', $b['id']] <=> [$a['kind'] === 'flood', $a['kind'] === 'sick', $a['id']]);
if ($live) {
    echo '<section><h4 class="st-sr">On now</h4>';
    foreach ($live as $s) {
        echo strings_card($s, $stop($s));
    }
    echo '</section>';
} elseif ($look === null) {
    echo "<p class='st-none'>Nothing is on. They are doing all of this to each other without any help.</p>";
}

// ---- what could be
$words = ['city' => 'Where', 'a' => 'Which gang', 'b' => 'And which', 'strength' => 'How much of it'];
echo "<section class='st-pull'><h4>Pull a string</h4><ul>";
$not = '';
foreach ($menu['kinds'] as $kind => $k) {
    $fields = '';
    $why = $k['why'];
    foreach ($why === null ? $k['fields'] : [] as $f) {
        $of = match (true) { $f === 'strength' => $k['strengths'], $f === 'city' => $menu['cities'], $f === 'b' && $kind === 'robbery' => $menu['firms'], default => $menu['gangs'] };
        if ($f !== 'strength') {
            $can = array_filter($of, fn (array $x): bool => !isset($x['not'][$kind]));
            foreach ($f === 'b' && $kind === 'war' ? [] : array_diff_key($of, $can) as $x) {
                $not .= '<li><b>' . e($x['name']) . '</b> ' . e(lcfirst($k['name']) . ': ' . lcfirst($x['not'][$kind])) . '</li>';
            }
            $of = array_map(fn (array $x): string => $x['name'] . ' (' . $x['note'] . ')', $can);
            if (count($of) < ($kind === 'war' ? 2 : 1)) {
                $why = $f === 'city' ? 'There is no city it could be done to.' : ($f === 'b' && $kind === 'robbery' ? 'There is no company it could be done to.' : 'There are not enough gangs it could be done to.');
                break;
            }
        }
        $chosen = $f === 'b' && $kind === 'war' ? array_keys($of)[1] : null;
        $fields .= staff_select($kind === 'robbery' && $f === 'b' ? 'Whose till' : ($kind === 'war' && $f === 'b' ? 'Against' : ($kind === 'trade' && $f === 'strength' ? 'Which' : ($kind === 'vote' ? 'When the votes are counted' : $words[$f]))), $f, $of, $chosen);
    }
    echo "<li class='st-k-{$kind}" . ($why !== null ? ' off' : '') . "'><span class='st-ic'>" . ui_icon(MCC_STRING_ICONS[$kind], 26) . '</span><h5>' . e($k['name']) . '</h5><p>' . e($k['line']) . '</p>'
        . ($why !== null ? "<p class='st-why-not'>" . ui_icon('clock', 16) . ' ' . e($why) . '</p>' : staff_form('staff_strings.php', 'staff_strings', $fields, $k['heavy'] ? 'See what it would come to' : 'Pull it', ['do' => 'pull', 'kind' => $kind], '', $token)) . '</li>';
}
echo '</ul>' . ($not !== '' ? "<details class='st-not'><summary>Who is not on the lists, and why</summary><ul>{$not}</ul></details>" : '') . '</section>';

$wars = string_wars_theirs();
if ($wars) {
    echo '<section><h4>Wars among residents</h4><p class="quiet">Whoever began them. Calling one off is a draw.</p><ul class="st-wars">';
    foreach ($wars as $id => [$a, $b]) {
        echo '<li><span><b>' . e($a) . '</b> against <b>' . e($b) . '</b></span>' . staff_button('staff_strings.php', 'staff_strings', 'Call it off', ['do' => 'peace', 'id' => $id], 'ghost', $token) . '</li>';
    }
    echo '</ul></section>';
}
$past = strings_past(12);
if ($past) {
    echo '<section><h4>What is over</h4><ul class="st-done">';
    foreach ($past as $s) {
        echo "<li><a href='staff_strings.php?s={$s['id']}'>" . ui_icon(MCC_STRING_ICONS[$s['kind']] ?? 'bolt', 20) . '<b>' . e($s['title']) . '</b><small>' . date('j F', $s['began']) . ' to ' . date('j F, H:i', $s['ended']) . '</small></a></li>';
    }
    echo '</ul></section>';
}
$h->endpage();
