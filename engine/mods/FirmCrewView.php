<?php
declare(strict_types=1);

/**
 * LMCodes: the people of a company, as they are seen: the photograph of the works, what is going on between them, their cards, the bench,
 * and the same place from where a player who works there stands. Rules and words come from FirmPeople.php, FirmThreads.php and FirmCrew.php.
 * Everything those say is plain text and is escaped here.
 *
 * The photograph is the crew itself: everybody hired by name, drawn from the number they were born with, the foreman in the middle, an empty chair
 * for whoever is away. It is one drawing, and the faces in the lists below are the same shapes used again.
 */
const MCC_HAND_SKIN = ['#E3BE9C', '#CF9F78', '#A97650', '#7F5439', '#EBCBB0', '#5E3D2B'];
const MCC_HAND_HAIR = ['#1B1714', '#3A2A20', '#6B4A2E', '#8E8579', '#C9C2B4', '#4A2018', '#A57B3F'];
const MCC_HAND_CLOTH = ['#33404A', '#4B3D35', '#3C4638', '#51464E', '#5C5140', '#2B313B', '#6A4B3C'];

/** Head and shoulders of one of them in a box of 80 by 120, as the inside of an SVG. Flat shapes, one light from the left. */
function hand_bust(array $h, bool $fore = false): string
{
    $r = art_random($h['s'] ^ 0x2f6e2b1);
    $r(0, 9);
    [$skin, $hair, $cloth] = [MCC_HAND_SKIN[$r(0, 5)], MCC_HAND_HAIR[$h['a'] > 52 ? $r(3, 4) : $r(0, 6)], MCC_HAND_CLOTH[$r(0, 6)]];
    [$wide, $wear, $top, $extra, $long] = [$r(0, 7), $r(0, 3), $r(0, 7), $r(0, 7), $r(0, 2) === 0];
    [$x, $y] = [12 + intdiv($wide, 2), 16 + $r(0, 3)];
    $sh = 27 + $wide;
    $scarf = ['#8C3B35', '#4F6470', '#7A6A3C', '#5B4A63'][$r(0, 3)];
    $o = '';
    if ($long && $top !== 4) {                                   // hair behind the shoulders
        $o .= "<path fill='{$hair}' d='M" . (39 - $x) . " 34Q" . (36 - $x) . " 62 " . (32 - 6) . " 66H54Q" . (44 + $x) . " 62 " . (41 + $x) . " 34Z'/>";
    }
    $o .= "<path fill='{$cloth}' d='M" . (40 - $sh) . " 120V84Q" . (40 - $sh) . " 68 30 63L40 70 50 63Q" . (40 + $sh) . " 68 " . (40 + $sh) . " 84V120Z'/><path fill='#0E1118' opacity='.28' d='M44 67L50 63Q" . (40 + $sh) . " 68 " . (40 + $sh) . " 84V120H52Z'/>";
    $o .= match ($wear) {
        0 => "<path fill='#D9D2C2' d='M31 63L40 78 49 63 45 59H35Z'/><path fill='#7D2B2B' d='M38 72h4l2 24-4 6-4-6z'/>",                                  // collar and tie
        1 => "<path fill='#B9AE98' d='M27 120V88Q40 94 53 88V120Z'/><path fill='none' stroke='#B9AE98' stroke-width='3' d='M28 90L31 64M52 90L49 64'/>",         // apron
        2 => "<path fill='#C7BCA6' d='M32 62Q40 70 48 62L46 57H34Z'/><path fill='none' stroke='#0E1118' stroke-width='1.6' opacity='.5' d='M40 74V120'/>",
        default => "<path fill='#A43E33' d='M29 62Q40 72 51 62L49 68Q40 77 31 68ZM40 72l5 12-5-3-5 3z'/>",                                                 // a neckerchief
    };
    $o .= "<path fill='{$skin}' d='M34 48H46V63Q40 69 34 63Z'/><ellipse fill='{$skin}' cx='40' cy='35' rx='{$x}' ry='{$y}'/><path fill='#0E1118' opacity='.2' d='M42 " . (35 - $y) . "A{$x} {$y} 0 0 1 42 " . (35 + $y) . "Q" . (47) . " 35 42 " . (35 - $y) . "Z'/>";
    [$l, $t] = [40 - $x, 35 - $y];
    $w = 2 * $x;
    $o .= match ($top) {
        0 => "<path fill='{$hair}' d='M" . ($l - 1) . " 34Q" . ($l - 2) . ' ' . ($t - 3) . " 40 " . ($t - 4) . "T" . (41 + $x) . " 34Q" . (36 + $x) . " 24 40 25T" . ($l - 1) . " 34Z'/>",
        1 => "<path fill='{$hair}' d='M" . ($l - 1) . " 36Q" . ($l - 3) . ' ' . ($t - 5) . " 42 " . ($t - 4) . "Q" . (43 + $x) . ' ' . $t . ' ' . (41 + $x) . " 32Q46 20 32 27 {$l} 28 " . ($l - 1) . " 36Z'/>",
        2 => "<path fill='{$cloth}' d='M" . ($l - 3) . " 27Q" . ($l - 1) . ' ' . ($t - 5) . " 40 " . ($t - 6) . "T" . (43 + $x) . " 27L" . (47 + $x) . " 31Q40 24 " . ($l - 3) . " 29Z'/><path fill='#0E1118' opacity='.35' d='M" . ($l - 3) . " 27Q40 21 " . (43 + $x) . " 27L" . (47 + $x) . " 31Q40 24 " . ($l - 3) . " 29Z'/>",          // flat cap
        3 => "<path fill='{$hair}' d='M{$l} 38Q" . ($l - 3) . " 28 " . ($l + 2) . " 25L" . ($l + 3) . " 36ZM" . (40 + $x) . " 38Q" . (43 + $x) . " 28 " . (38 + $x) . " 25L" . (37 + $x) . " 36Z'/>",             // what is left of it
        4 => "<path fill='{$scarf}' d='M" . ($l - 3) . " 42Q" . ($l - 5) . ' ' . ($t - 6) . " 40 " . ($t - 6) . "T" . (43 + $x) . " 42L" . (39 + $x) . " 40Q" . (38 + $x) . " 26 40 25T" . ($l + 1) . " 40Z'/><path fill='{$scarf}' d='M34 54h12l5 12-11-5-11 5z'/>",          // headscarf
        5 => "<path fill='{$hair}' d='M" . ($l - 1) . " 34Q" . ($l - 2) . ' ' . ($t - 1) . " 40 " . ($t - 2) . "T" . (41 + $x) . " 34Q" . (38 + $x) . " 25 40 26T" . ($l - 1) . " 34Z'/><circle fill='{$hair}' cx='40' cy='" . ($t - 6) . "' r='7'/>",             // a bun
        6 => "<path fill='#23262D' d='M" . ($l - 6) . " 26H" . (46 + $x) . "V30H" . ($l - 6) . "ZM{$l} 26V" . ($t - 2) . "Q40 " . ($t - 9) . ' ' . (40 + $x) . ' ' . ($t - 2) . "V26Z'/><path fill='#6F6250' d='M{$l} 21H" . (40 + $x) . "V26H{$l}Z'/>",               // a hat
        default => "<path fill='{$hair}' d='M" . ($l - 3) . " 40Q" . ($l - 7) . ' ' . ($t - 6) . " 40 " . ($t - 7) . "T" . (43 + $x) . " 40Q" . (41 + $x) . " 27 40 26T" . ($l - 3) . " 40Z'/>",
    };
    $eye = $h['t'] === 'hot' ? "M31 32l6 2M49 32l-6 2" : ($h['t'] === 'soft' ? 'M31 33q3-2 6 0M43 33q3-2 6 0' : 'M31 32.500h6M43 32.500h6');
    $smile = $h['m'] >= 65 ? 'M35 45q5 4 10 0' : ($h['m'] < 34 ? 'M35 47q5-4 10 0' : 'M35.500 45.500h9');
    $o .= "<path fill='none' stroke='#1A1412' stroke-width='1.500' stroke-linecap='round' d='{$eye}{$smile}M40 36l-2 5h3'/><circle cx='34' cy='36' r='1.400' fill='#1A1412'/><circle cx='46' cy='36' r='1.400' fill='#1A1412'/>";
    $o .= match (true) {
        $extra === 0 => "<path fill='{$hair}' d='M33 42Q40 39 47 42L48 45Q40 42 32 45Z'/>", $extra === 1 && !$long => "<path fill='{$hair}' d='M{$l} 38Q" . ($l + 1) . ' ' . (36 + $y) . " 40 " . (38 + $y) . "T" . (40 + $x) . " 38Q" . (38 + $x) . " 44 46 42 40 40 34 42 " . ($l + 2) . " 44 {$l} 38ZM36 45h8v1.500h-8z' fill-rule='evenodd'/>",
        $extra === 2 => "<path fill='none' stroke='#C9B682' stroke-width='1.400' d='M30 36a4 4 0 1 0 8 0 4 4 0 1 0-8 0M42 36a4 4 0 1 0 8 0 4 4 0 1 0-8 0M38 36h4'/>", $extra === 3 => "<path stroke='#E8DFC8' stroke-width='2' d='M" . (41 + $x) . " 30l-7-4'/>", default => '',
    };
    if ($fore) {                                                 // the keys
        $o .= "<path fill='none' stroke='#E0B64C' stroke-width='2.200' d='M56 92a5 5 0 1 0 .1 0M54 102l-2 11M58 102l3 12M52 109h-4M61 110h4'/>";
    }
    return $o;
}

/** The faces, once, for everything on the page that shows them. */
function hand_faces(array $f): string
{
    $o = '';
    foreach (firm_hands($f) as $h) {
        $o .= "<symbol id='hb{$h['id']}' viewBox='0 0 80 120'>" . hand_bust($h, (int)($f['st']['fore'] ?? 0) === $h['id']) . '</symbol>';
    }
    return $o;
}

function hand_face(int $id): string
{
    return "<svg class='hand-face' viewBox='4 6 72 72' aria-hidden='true'><use href='#hb{$id}' width='80' height='120'/></svg>";
}

/** Everybody in front of the works, on a card, with the names underneath as they are written on the back of such things. */
function firm_photograph(array $f, bool $links = true): string
{
    $all = firm_hands($f);
    if (!$all) {
        return '';
    }
    $fore = (int)($f['st']['fore'] ?? 0);
    usort($all, fn (array $a, array $b): int => [$b['id'] === $fore, $a['d'], $a['id']] <=> [$a['id'] === $fore, $b['d'], $b['id']]);
    $rows = count($all) > 6 ? [array_slice($all, 0, (int)floor(count($all) / 2)), array_slice($all, (int)floor(count($all) / 2))] : [$all];       // the oldest hands in front
    $strike = (int)($f['st']['strike'] ?? 0) > 0;
    $svg = '';
    $names = [];
    $tall = count($rows) > 1 ? 400 : 300;
    foreach (array_reverse($rows, true) as $n => $row) {
        $line = [];                                              // from the middle outwards: the first of them stands in the middle
        foreach ($row as $i => $h) {
            $i % 2 ? array_unshift($line, $h) : array_push($line, $h);
        }
        $step = min(148, 720 / count($line));
        $size = min(2.1, $step / 66);
        $x = 400 - $step * count($line) / 2 + (count($rows) > 1 && count($line) === count($rows[1 - $n]) ? $step * ($n ? 0.25 : -0.25) : 0);
        $base = $n === 0 ? $tall : $tall - 70 * $size;
        $said = [];
        foreach ($line as $j => $h) {
            $cx = $x + $step * ($j + 0.5);
            if ($h['o'] > 0) {
                $svg .= "<path class='chair' transform='translate(" . round($cx - 24 * $size * 0.8) . ' ' . round($base - 82 * $size) . ") scale(" . round($size * 0.8, 2) . ")' d='M8 0h32v46H8zM8 14h32M8 28h32M4 46h40v8H4zM8 54v44M40 54v44'/>";
            } else {
                $up = crc32("tall{$h['s']}") % 16 - ($h['id'] === $fore ? -6 : 0);
                $svg .= "<use href='#hb{$h['id']}' x='" . round($cx - 40 * $size, 1) . "' y='" . round($base - 104 * $size - $up, 1) . "' width='" . round(80 * $size, 1) . "' height='" . round(120 * $size, 1) . "'/>";
            }
            $name = e($h['n']) . ($h['o'] > 0 ? ' (the chair)' : '');
            $said[] = $links ? "<a href='#h{$h['id']}'>{$name}</a>" : $name;
        }
        $names[] = (count($rows) > 1 ? ($n === 0 ? 'In front: ' : 'Behind: ') : 'From the left: ') . implode(', ', $said) . '.';
    }
    $k = MCC_FIRMS[$f['kind']];
    $sign = strtoupper(substr($f['name'], 0, 26));
    $bricks = '';
    for ($i = 0; $i < 9; $i++) {
        $bricks .= 'M0 ' . (22 + $i * 34) . 'H800';
    }
    $brazier = $strike ? "<path fill='#C9562C' d='M86 " . ($tall - 62) . "q-14-20 4-44 2 14 12 16 12 14 0 28z'/><path fill='#23262D' d='M66 " . ($tall - 62) . "h52l-8 62h-36z'/><g transform='rotate(-4 690 90)'><path fill='#E9E1CF' d='M620 40h150v64H620z'/><path fill='#6B4A2E' d='M692 104h7v" . ($tall - 104) . "h-7z'/><text x='695' y='82' class='sg'>" . (firm_one_of(['NOT FOR THAT', 'A FAIR DAY', 'ASK US', 'NO TEA, NO WORK'], (int)($f['st']['thread']['n'] ?? 1))) . '</text></g>' : '';
    return "<figure class='works-photo'><svg viewBox='0 0 800 {$tall}' role='img' aria-label='" . count($all) . ' people in front of ' . e($f['name']) . "'><path fill='#4A443C' d='M0 0H800V{$tall}H0Z'/><path stroke='#3F3A33' stroke-width='3' d='{$bricks}'/><path fill='#2A2724' d='M110 0H690V{$tall}H110Z'/><path fill='#1E1C1A' d='M130 62H392V{$tall}H130ZM408 62H670V{$tall}H408Z'/><text x='400' y='42' class='nm' textLength='" . min(460, strlen($sign) * 24) . "' lengthAdjust='spacingAndGlyphs'>" . e($sign) . '</text>' . $brazier . $svg . "</svg><figcaption>" . implode(' ', array_reverse($names)) . '</figcaption></figure>';
}

/** What is going on, as something to decide. $c as everywhere in FirmView.php. */
function firm_matter_html(array $c): string
{
    ['f' => $f, 'form' => $form] = $c;
    $v = firm_thread_view($f);
    if ($v === null || $f['state'] !== 'open') {
        return '';
    }
    $v['picks'] = $c['owner'] ? $v['picks'] : array_filter($v['picks'], fn (array $p): bool => !isset($p['boss']));
    $t = $f['st']['thread'];
    $done = !empty($t['done']);
    $o = "<section class='ask matter' id='matter'><h4>" . e($v['title']) . '</h4><p>' . e($v['text']) . '</p>';
    if ($v['log']) {
        $o .= "<ol class='so-far'>";
        foreach ($v['log'] as [$day, $text]) {
            $o .= '<li><time>' . firm_date((int)$day, 'l') . '</time><span>' . e($text) . '</span></li>';
        }
        $o .= '</ol>';
    }
    $says = '';
    foreach ($t['says'] ?? [] as $uid => $s) {
        $says .= '<li>' . art_face_img((int)$uid, 32) . "<span><a href='viewuser.php?u=" . (int)$uid . "'><b>" . e((string)$s[2]) . '</b></a> ' . e(firm_said_words($f, $s)) . '</span></li>';
    }
    $o .= $says !== '' ? "<ul class='says'>{$says}</ul>" : '';
    $o .= $v['note'] !== '' ? "<p class='quiet'>" . e($v['note']) . '</p>' : '';
    if ($v['picks']) {
        $o .= "<div class='picks'>";
        foreach ($v['picks'] as $key => $p) {
            $list = '';
            if (isset($p['who'])) {
                $list = fv_select('x', array_map(fn (int $id, string $name): array => [$id, e($name), false], array_keys($p['who']), $p['who']), $key === 'offer' ? (int)ceil(count($p['who']) / 2) : '', e($p['say']));
            }
            $hint = implode('. ', array_filter([ucfirst(firm_event_hint(array_values(array_filter($p['does'] ?? [], fn (array $x): bool => $x[0] !== 'both')), firm_gross($f))), e(ucfirst($p['hint'] ?? ''))]));
            $o .= $form($list . "<button class='" . (isset($p['danger']) ? 'danger' : 'ghost') . "'>" . e($p['say']) . "</button><small>" . ($hint !== '' ? $hint : 'Nothing more') . '.</small>', ['do' => 'matter', 'k' => $key, 'n' => $t['n']]);
        }
        $o .= '</div>';
    }
    return $o . "<p class='quiet'>" . ($done ? 'You have done what can be done about it today. There is more tomorrow.' : ($t['key'] === 'strike' ? 'It goes on until somebody ends it.' : 'If you say nothing by ' . firm_date((int)$t['until'], 'l') . ' night, ' . e($v['quiet']) . '.')) . '</p></section>';
}

/** One of them, in the list under their post. */
function firm_hand_card(array $c, array $h, string $place): string
{
    ['f' => $f, 'form' => $form, 'owner' => $owner] = $c;
    $day = firm_today();
    $k = MCC_FIRMS[$f['kind']];
    $fore = (int)($f['st']['fore'] ?? 0) === $h['id'];
    $knows = fn (string $what): bool => in_array($what, $h['kn'], true);
    $away = ['ill' => 'Ill', 'hurt' => 'In hospital', 'rest' => 'Resting', 'school' => 'At school'][$h['y']] ?? 'Away';
    $tag = $h['o'] > 0 ? "<span class='tag'>{$away} until " . firm_date($h['o'] + 1, 'D') . '</span>' : ($place === 'learn' ? "<span class='tag'>Learning</span>" : '');
    $fair = hand_fair($h, $f['kind'], $fore);
    $pay = $h['w'] < $fair * 0.965 ? 'could get ' . money_formatter($fair) . ' elsewhere' : ($h['w'] > $fair * 1.08 ? 'well paid for what they do' : 'fairly paid');
    $about = [hand_age($h, $day) . ' years old, here ' . (($n = max(0, $day - $h['d'])) === 0 ? 'since this morning' : ($n === 1 ? 'since yesterday' : "{$n} days"))];
    $about[] = $knows('t') ? MCC_HAND_TEMPERS[$h['t']][0] . ' by temper' : '';
    $about[] = $knows('h') ? strtolower(MCC_HAND_HABITS[$h['h']][0]) : '';
    $about[] = $knows('x') ? 'cannot bear somebody who ' . ['drink' => 'drinks', 'cards' => 'gambles', 'late' => 'comes in late', 'talk' => 'talks', 'sing' => 'sings', 'moan' => 'complains', 'neat' => 'tidies', 'nap' => 'sleeps'][$h['x']] : '';
    $about[] = $knows('l') || ($fore && $day - (int)($f['st']['fore_day'] ?? $day) >= 7) ? ($h['l'] >= 60 ? 'people would follow them' : ($h['l'] >= 35 ? 'could lead if they had to' : 'should not be given keys')) : '';
    $friend = $h['f'] > 0 ? firm_hand($f, $h['f']) : null;
    $about[] = $friend !== null ? 'friends with ' . $friend['n'] : '';
    $o = "<li id='h{$h['id']}' class='hand'>" . hand_face($h['id']) . '<div><b>' . e($h['n']) . '</b> ' . ($fore ? "<span class='tag gold'>Foreman</span> " : '') . $tag
        . '<small>' . money_formatter($h['w']) . " a day, {$pay}. Worth " . fv_quality(hand_quality($h, firm_led($f))) . '</small>'
        . "<small class='mood m" . min(4, intdiv((int)$h['m'], 20)) . "'>" . ucfirst(hand_mood_word($h)) . ($h['e'] >= 55 ? ', and tired' : '') . '</small></div>';
    if ((int)($f['st']['talk'] ?? 0) < $day && !($h['o'] > 0 && $h['y'] === 'school') && (int)($f['st']['strike'] ?? 0) === 0) {
        $o .= $form("<button class='ghost'>" . (in_array($h['y'], ['ill', 'hurt'], true) && $h['o'] > 0 ? 'Visit' : 'A word') . '</button>', ['do' => 'hand', 'k' => 'talk', 'n' => $h['id']]);
    }
    $o .= "<details><summary>About them</summary><p>" . e(implode('. ', array_map('ucfirst', array_filter($about)))) . '.</p>';
    $skill = max(1, (int)round($h['k']));
    $o .= "<p class='skill'><span class='bar' style='--v:{$skill}%'><i></i></span><small>Knows {$skill}% of the work</small></p>";
    if ($h['c'] > 0) {
        $o .= '<ul class="told">';
        foreach (array_slice(hand_past($h), 0, $h['c']) as $line) {
            $o .= '<li>' . e($line) . '</li>';
        }
        $o .= '</ul>';
    }
    $w = firm_words()['mem'];
    $mem = array_reverse(array_filter($h['mem'], fn (array $m): bool => isset($w[$m[1]])));
    if ($mem) {
        $o .= "<h5>What they remember</h5><ul class='told mem'>";
        foreach (array_slice($mem, 0, 5) as [$at, $what]) {
            $o .= '<li><time>' . firm_date((int)$at) . '</time> ' . e($w[$what]) . '</li>';
        }
        $o .= '</ul>';
    }
    $acts = $h['o'] === 0 ? $form("<button class='ghost'>Four days off</button>", ['do' => 'hand', 'k' => 'rest', 'n' => $h['id']]) : '';
    if ($owner) {
        $acts = $form("<label>Raise to $<input type='number' name='x' min='" . ($h['w'] + 1) . "' max='" . (int)round($fair * 1.6) . "' value='" . max($h['w'] + 10, $fair) . "' inputmode='numeric' /></label><button class='ghost'>Raise</button>", ['do' => 'hand', 'k' => 'raise', 'n' => $h['id']]) . $acts;
        $acts .= $fore || $day - $h['d'] >= MCC_HAND_FORE_DAYS ? $form("<button class='ghost'>" . ($fore ? 'Take the keys back' : 'Make them foreman') . '</button>', ['do' => 'hand', 'k' => 'keys', 'n' => $h['id']]) : '';
        $acts .= $h['o'] === 0 ? $form("<button class='ghost'>Send to school, " . money_formatter($k['posts'][$h['p']][4] * MCC_HAND_SCHOOL[1]) . '</button>', ['do' => 'hand', 'k' => 'school', 'n' => $h['id']]) : '';
        if (count($k['posts']) > 1) {
            $opts = [];
            foreach (array_keys($k['posts']) as $i => $key) {
                if ($key !== $h['p']) {
                    $opts[] = [$i, $k['posts'][$key][0], false];
                }
            }
            $acts .= $form(fv_select('x', $opts, '', 'Post') . "<button class='ghost'>Move them there</button>", ['do' => 'hand', 'k' => 'post', 'n' => $h['id']]);
        }
        $acts .= $form("<button class='danger'>Let them go</button>", ['do' => 'hand', 'k' => 'sack', 'n' => $h['id']]);
    }
    return $o . "<div class='acts'>{$acts}</div></details></li>";
}

/** The people waiting to be seen. */
function firm_bench_html(array $c, int $players): string
{
    ['f' => $f, 'form' => $form] = $c;
    $day = firm_today();
    $room = firm_hands_room($f, $players);
    $k = MCC_FIRMS[$f['kind']];
    $state = firm_bench_state($f, $day);
    $bench = firm_bench($f, $day);
    $new = MCC_HAND_BENCH_DAYS - ($day + $f['id'] % MCC_HAND_BENCH_DAYS) % MCC_HAND_BENCH_DAYS;
    $o = "<section id='bench'><h4>On the bench</h4><p class='quiet'>People looking for work. Ask each of them two things. Nobody on this bench lies, but nobody volunteers anything either. Offer them less than they ask and it is " . MCC_HAND_HAGGLE[1] . ' in 100 that they take it; if not, they go. '
        . ($room > 0 ? "You have room for {$room}" . ($room > MCC_HAND_EXTRA ? '' : ' more, to learn, on half pay') . '. ' : 'There is no room for anybody else. ') . 'New faces ' . ($new === 1 ? 'tomorrow' : "in {$new} days") . '.</p>';
    if (!$bench) {
        return $o . '<p>The bench is empty, and still warm.</p></section>';
    }
    $o .= "<svg class='defs' aria-hidden='true'>";
    foreach ($bench as $slot => $one) {
        $o .= "<symbol id='hb{$slot}' viewBox='0 0 80 120'>" . hand_bust($one['hand']) . '</symbol>';
    }
    $o .= "</svg><ul class='bench'>";
    foreach ($bench as $slot => $one) {
        $h = $one['hand'];
        $asked = $state['asked'][$slot] ?? [];
        $rate = $k['posts'][$h['p']][4];
        $o .= "<li id='b{$slot}'><svg class='hand-face' viewBox='4 6 72 72' aria-hidden='true'><use href='#hb{$slot}' width='80' height='120'/></svg><div class='seat'><b>" . e($h['n']) . "</b><small>{$h['a']}. " . $k['posts'][$h['p']][0] . '. Asks ' . money_formatter($h['w']) . ' a day, where a hired hand gets ' . money_formatter($rate) . '</small><p>'
            . e($one['sent'] ? firm_words()['sent'] : ($one['was'] !== '' ? strtr(firm_one_of(firm_words()['was'], $h['s']), ['{firm}' => $one['was']]) : firm_one_of(firm_words()['look'], $h['s']))) . '</p>';
        if ($asked) {
            $o .= "<dl class='told'>";
            foreach ($asked as $a) {
                $o .= '<dt>' . e(firm_words()['asks'][$a]) . '</dt><dd>' . e(hand_answer($h, $a)) . '</dd>';
            }
            $o .= '</dl>';
        }
        $o .= "</div><div class='acts'>";
        if (count($asked) < MCC_HAND_ASKS) {
            $opts = [];
            foreach (MCC_HAND_QUESTIONS as $i => $a) {
                if (!in_array($a, $asked, true)) {
                    $opts[] = [$i, e(firm_words()['asks'][$a]), false];
                }
            }
            $o .= $form(fv_select('n', $opts, '', 'Question for ' . e($h['n'])) . "<button class='ghost'>Ask</button>", ['do' => 'sit', 'k' => $slot], 'asking');
        }
        if ($room > 0) {
            $o .= $form('<button>Hire</button>', ['do' => 'sign', 'k' => $slot, 'n' => 0]);
            $o .= $one['sent'] ? '' : $form("<button class='ghost'>Offer " . MCC_HAND_HAGGLE[0] . '% less</button>', ['do' => 'sign', 'k' => $slot, 'n' => 1], 'haggle');
        }
        $o .= '</div></li>';
    }
    return $o . '</ul></section>';
}

/** What was heard this morning. */
function hands_heard_html(array $f): string
{
    $o = '';
    foreach ((int)($f['st']['strike'] ?? 0) > 0 ? [] : ($f['st']['heard'] ?? []) as $line) {
        $o .= '<p>' . e($line) . '</p>';
    }
    return $o !== '' ? "<div class='heard'>{$o}</div>" : '';
}

/** Who used to work here, and people who work for somebody else. */
function firm_crew_rest(array $c): string
{
    ['f' => $f, 'form' => $form, 'owner' => $owner] = $c;
    $o = '';
    if ($owner && firm_hands($f)) {
        $others = firm_others($f);
        if ($others) {
            $opts = [];
            foreach ($others as $p) {
                $opts[] = [(int)$p['id'], e("{$p['name']}, " . strtolower(MCC_FIRMS[$f['kind']]['posts'][$p['post']][0] ?? '') . " at {$p['firm']}"), false];
            }
            $o .= "<section><h4>Write to somebody</h4><p class='quiet'>These people work for others in the trade. Promise one of them a wage: their employer is told, and can answer it. One letter in " . MCC_HAND_WRITE[2] . ' days.</p>'
                . $form('<label>Who ' . fv_select('n', $opts, '', 'Who') . "</label><label>A day $<input type='number' name='x' min='1' value='" . (int)round(array_values(MCC_FIRMS[$f['kind']]['posts'])[0][4] * 1.3) . "' inputmode='numeric' /></label><button class='ghost'>Post it</button>", ['do' => 'write'], 'inline') . '</section>';
        }
    }
    if ($wall = $f['st']['wall'] ?? []) {
        $o .= "<section><h4>Hooks with no coats on them</h4><ul class='wall'>";
        foreach ($wall as [$name, , $post, $days, $why, $day]) {
            $o .= '<li><b>' . e($name) . '</b><small>' . (MCC_FIRMS[$f['kind']]['posts'][$post][0] ?? 'Hand') . ', ' . number_format($days) . ($days === 1 ? ' day. ' : ' days. ') . ['left' => 'Left', 'sacked' => 'Let go', 'retired' => 'Went home for good', 'poached' => 'Went for more money', 'police' => 'Left with a sergeant'][$why] . ', ' . firm_date((int)$day) . '</small></li>';
        }
        $o .= '</ul></section>';
    }
    return $o;
}

/** The place from where a player who works there stands: who is there, what is going on, what they saw, and what they can say. */
function firm_staff_page(array $f, array $me, string $say): string
{
    $uid = $me['userid'];
    $id = $f['id'];
    $t = $f['st']['thread'] ?? null;
    $token = request_csrf_code('business');
    $form = fn (string $inner, array $hidden): string => play_form("business.php?f={$id}&t=crew", 'business', $inner, $hidden + ['f' => $id, 't' => 'crew'], '', $token);
    $o = '<h3>' . e($f['name']) . "</h3><p class='lede'>You work here. " . MCC_FIRMS[$f['kind']]['posts'][$me['post']][0] . ', ' . money_formatter($me['wage']) . " a day. <a href='firms.php?t=post#today'>" . (empty($me['waits']) ? 'Your post' : 'Something has come up at your post') . "</a></p>{$say}<div class='co co-crew'>";
    if ($f['npc']) {
        return $o . resident_firm_crew_html($f, $uid) . '</div>';
    }
    if (!firm_hands($f)) {
        return $o . '<p>The others are hired hands. They come, they do it, they go, and nobody has ever asked what they are called. That is for the owner to change.</p></div>';
    }
    $o .= "<svg class='defs' aria-hidden='true'>" . hand_faces($f) . '</svg>' . firm_photograph($f, false);
    $v = $f['state'] === 'open' ? firm_thread_view($f) : null;
    if ($v !== null && $t['key'] !== 'word' && $t['key'] !== 'caught') {
        $o .= "<section class='ask matter'><h4>" . e($v['title']) . '</h4><p>' . e(thread_text($f, $t, firm_words('threads')['staff'][$t['key']])) . '</p>';
        if (($saw = firm_witness($f, $uid)) !== null) {
            $o .= "<p class='saw'>" . ui_icon('eye', 20) . '<span>' . e($saw['text']) . ' Nobody else knows that you know.</span></p>';
        }
        $said = $t['says'][$uid] ?? null;
        $can = firm_say_can($f, $uid);
        if ($said !== null) {
            $o .= '<p>What the owner has from you: ' . e($me['username'] . ' ' . firm_said_words($f, $said)) . '</p>';
        }
        if ($can && ($said === null || ($t['key'] === 'strike' && (int)($said[4] ?? 0) !== firm_today()))) {
            $o .= "<div class='picks'>";
            foreach ($can as $key => $p) {
                if ($said !== null && $said[0] === $key || (isset($p[2]) && !$p[2])) {
                    continue;
                }
                $list = isset($p[2]) ? fv_select('x', array_map(fn (int $n, string $name): array => [$n, e($name), false], array_keys($p[2]), $p[2]), '', e($p[0])) : '';
                $o .= $form($list . "<button class='ghost'>" . e($p[0]) . '</button><small>' . e($p[1]) . '.</small>', ['do' => 'say', 'k' => $key, 'n' => $t['n']]);
            }
            $o .= "</div><p class='quiet'>Or say nothing. " . ($t['key'] === 'strike' ? 'Until you choose, you go in to work and are paid.' : 'You can speak once, and your name is on it.') . '</p>';
        }
        $o .= '</section>';
    }
    $like = (int)($f['st']['mates'][$uid] ?? 0);
    $o .= hands_heard_html($f) . "<section><h4>What they think of you</h4><p>" . ($like >= 25 ? 'They keep a chair for you.' : ($like >= 6 ? 'You are all right. Somebody has said so, out loud.' : ($like > -6 ? 'They have not made up their minds.' : ($like > -25 ? 'It goes a little quiet when you sit down.' : 'Somebody has moved your peg.')))) . '</p></section>';
    $o .= "<section><h4>Who is here</h4><ul class='people'>";
    foreach (firm_hands($f) as $h) {
        $o .= '<li>' . hand_face($h['id']) . '<div><b>' . e($h['n']) . '</b>' . ((int)($f['st']['fore'] ?? 0) === $h['id'] ? " <span class='tag gold'>Foreman</span>" : '') . '<small>' . MCC_FIRMS[$f['kind']]['posts'][$h['p']][0] . '. ' . ($h['o'] > 0 ? 'Not in today' : ucfirst(str_replace('for you', 'for the owner', hand_mood_word($h)))) . '</small></div></li>';
    }
    return $o . '</ul></section></div>';
}
