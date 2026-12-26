<?php
declare(strict_types=1);

/**
 * LMCodes: the desk of whoever they pray to (staff_faith.php), as it looks from behind it. It only reads. What is done from there is in FaithPrayers.php and FaithHand.php, and only an administrator ever sees any of this.
 *
 *   ''        the tray: what they ask for, each with a candle that has burnt down as far as its time has, what is really so, and what an answer would do     faith_room_tray()
 *   faiths    who believes what, whose prophet is whose, and the paper to found another on                                                                 faith_room_faiths()
 *   chapels   every pulpit, how full it is, and where its plate really goes                                                                                 faith_room_chapels()
 *   omens     what can be sent, and where                                                                                                                   faith_room_omens()
 *   done      what was done from here, and what came of it                                                                                                  faith_room_done()
 *
 * The picture is the residents' city from above, at night, through a gap in the cloud: a patch of lamps for every city, and one bright light for each prayer that waits there, in the colour of its faith.
 * Whether a prayer is still true, and what an answer comes to, is faith_prayers_can()'s to say, for a whole page of them at once.
 */
const MCC_FAITH_ROOM = ['' => 'The tray', 'faiths' => 'Faiths', 'chapels' => 'Chapels', 'omens' => 'Omens', 'done' => 'What you did'];
const MCC_FAITH_ROOM_SHOWN = [12, 15];     // prayers on a page, and things done
const MCC_FAITH_ROOM_AFTER = 3;            // lines of what came of each
/** What was done from here, as the list of it says it: [in a word, icon]. */
const MCC_FAITH_ROOM_ACTS = ['answer' => ['Answered', 'check'], 'refuse' => ['Refused', 'ban'], 'sign' => ['A sign', 'eye'], 'found' => ['Founded', 'flag'], 'prophet' => ['A prophet', 'megaphone'], 'omen' => ['An omen', 'moon']];

/* ---- small pieces ---- */

/** A faith's colour, and never anything but a colour. */
function faith_room_colour(string $c): string
{
    return preg_match('/^#[0-9a-fA-F]{6}$/', $c) === 1 ? $c : '#A39E92';
}

/** The name of a faith with its colour before it. */
function faith_room_faith(?array $f, bool $link = true): string
{
    if ($f === null) {
        return "<span class='fr-of'>Nothing in particular</span>";
    }
    $name = "<i style='background:" . faith_room_colour((string)$f['colour']) . "'></i>" . e((string)$f['name']);
    return $link ? "<a class='fr-of' href='faith.php?f={$f['id']}'>{$name}</a>" : "<span class='fr-of'>{$name}</span>";
}

/** Somebody by name, linked, or a word for nobody. */
function faith_room_who(int $id, ?string $name, string $none = 'Nobody'): string
{
    return $id > 0 && $name !== null && $name !== '' ? "<a href='viewuser.php?u={$id}'>" . e(resident_plain($name)) . '</a>' : $none;
}

/** How firmly. */
function faith_room_firm(int $belief): string
{
    return match (true) { $belief >= 85 => 'would walk into the river for it', $belief >= 65 => 'firmly', $belief >= 45 => 'on the whole', $belief >= 25 => 'when it rains', default => 'hardly' };
}

/** How full of itself a chapel is. */
function faith_room_fervour(int $n): string
{
    return match (true) { $n >= 85 => 'They can be heard from the bridge', $n >= 65 => 'Singing in the right key', $n >= 45 => 'Warm enough', $n >= 25 => 'Mostly coughing', default => 'Six people and a draught' };
}

/** How near a chapel or a faith is to falling out with itself. */
function faith_room_strain(int $n): string
{
    return match (true) { $n >= 80 => 'About to split', $n >= 55 => 'Two sides of the aisle', $n >= 30 => 'Muttering', $n >= 10 => 'A raised eyebrow', default => 'Of one mind' };
}

/** How long there is left, short. */
function faith_room_left(int $s): string
{
    return match (true) { $s <= 0 => 'going out now', $s < 5400 => max(1, intdiv($s, 60)) . ' min left', $s < 172800 => (int)round($s / 3600) . ' hours left', default => (int)round($s / 86400) . ' days left' };
}

/** A strength from nought to a hundred, as a short bar with words under it. $bad: more of it is worse. */
function faith_room_bar(string $label, int $n, string $words, bool $bad = false): string
{
    $n = max(0, min(100, $n));
    return "<div class='fr-bar" . ($bad ? ' bad' : '') . "'><span>{$label}</span><b>" . e($words) . "</b><i><u style='width:{$n}%'></u></i></div>";
}

/** A candle that has burnt down as far as the time has. $left: percent of it. */
function faith_room_candle(int $left, string $colour): string
{
    $h = 8 + (int)round(max(0, min(100, $left)) * .62);
    $y = 96 - $h;
    return "<svg class='fr-candle' viewBox='0 0 36 104' width='36' height='104' aria-hidden='true'><circle class='fr-halo' cx='18' cy='" . ($y - 9) . "' r='17' fill='#FFC861' opacity='.16'/>"
        . "<path class='fr-flame' fill='#FFC861' d='M18 " . ($y - 23) . "c8 10 7 17 0 19-7-2-8-9 0-19z'/><path fill='#FFF1C4' d='M18 " . ($y - 14) . "c3 5 3 8 0 9-3-1-3-4 0-9z'/><path stroke='#2A2318' stroke-width='1.500' d='M18 " . ($y - 5) . "v6'/>"
        . "<path fill='#E9DFC6' d='M11 {$y}q7-3 14 0V97H11z'/><path fill='#CDBE9A' d='M20 {$y}q3 0 5 0V97h-5z'/><path fill='#E9DFC6' d='M11 " . ($y + 1) . 'q-3 5-1 ' . min(12, $h - 3) . "q2 2 3-2z'/><path fill='{$colour}' d='M4 96h28l-4 7H8z'/></svg>";
}

/* ---- the picture ---- */

/** The residents' city from above, 1200 by 360, with everything that matters between 290 and 910 so that a phone can have the middle of it. $lights: [city => [a colour for each prayer that waits there]]. */
function faith_room_art(array $lights): string
{
    $r = art_random(7741);
    $o = "<svg class='fr-art' viewBox='0 0 1200 360' preserveAspectRatio='xMidYMid slice' aria-hidden='true'><defs><radialGradient id='frg'><stop offset='0' stop-color='#FFD98A' stop-opacity='.34'/><stop offset='1' stop-color='#FFD98A' stop-opacity='0'/></radialGradient>"
        . "<radialGradient id='frc' cx='.5' cy='.36' r='.62'><stop offset='0' stop-color='#6E7D9E' stop-opacity='.62'/><stop offset='.5' stop-color='#46536F' stop-opacity='.42'/><stop offset='1' stop-color='#222C42' stop-opacity='0'/></radialGradient></defs><path fill='#0A0F1B' d='M0 0h1200v360H0z'/>";
    // the river, and the line the trains run on
    $o .= "<path fill='none' stroke='#16243A' stroke-width='30' stroke-linecap='round' d='M180 380C330 300 420 330 520 236S700 190 760 120 900 60 1040-30'/><path fill='none' stroke='#22385A' stroke-width='4' d='M190 372C340 292 424 322 522 230S704 184 764 114 900 56 1030-30' opacity='.8'/>";
    $cities = array_slice(city_names(), 0, 16, true);
    $at = [];
    $n = max(1, count($cities));
    $rows = max(1, (int)ceil($n / 5));
    foreach (array_keys($cities) as $i => $id) {
        $row = intdiv($i, 5);
        $in = min(5, $n - 5 * $row);
        $at[$id] = [(int)(600 + ($i % 5 - ($in - 1) / 2) * 122 + $r(-14, 14)), (int)(78 + $row * (218 / max(1, $rows - 1)) * ($rows > 1 ? 1 : 0) + $r(-12, 12))];
    }
    $road = '';
    $was = null;
    foreach ($at as [$x, $y]) {
        $road .= $was === null ? "M{$x} {$y}" : "L{$x} {$y}";
        $was = $x;
    }
    $o .= "<path fill='none' stroke='#3A3550' stroke-width='1.500' stroke-dasharray='2 7' d='{$road}'/>";
    $dim = $warm = '';
    foreach ($at as [$x, $y]) {
        $o .= "<ellipse cx='{$x}' cy='{$y}' rx='56' ry='34' fill='url(#frg)'/>";
        for ($k = 0; $k < 34; $k++) {
            $far = $r(4, 46);
            $a = $r(0, 628) / 100;
            $p = 'M' . (int)($x + $far * cos($a)) . ' ' . (int)($y + .58 * $far * sin($a)) . 'h0';
            $k % 3 === 0 ? $warm .= $p : $dim .= $p;
        }
    }
    $o .= "<g fill='none' stroke-linecap='round'><path stroke='#8A6E3C' stroke-width='2.400' d='{$dim}'/><path stroke='#E6B95E' stroke-width='3' d='{$warm}'/></g>";
    foreach ($at as $id => [$x, $y]) {
        $all = $lights[$id] ?? [];
        foreach (array_slice($all, 0, 7) as $k => $colour) {
            [$lx, $ly] = [$x + [0, -20, 21, -9, 11, -31, 32][$k], $y + [0, -5, 4, 13, -14, 9, -11][$k]];
            $o .= "<circle cx='{$lx}' cy='{$ly}' r='12' fill='{$colour}' opacity='.3'/><circle class='fr-lit' style='animation-delay:-" . $r(0, 40) * 100 . "ms' cx='{$lx}' cy='{$ly}' r='5' fill='{$colour}' stroke='#FFF6DC' stroke-width='1.500'/>";
        }
        $all && $o .= "<text x='{$x}' y='" . ($y + 40) . "'>" . e((string)$cities[$id]) . '</text>';
    }
    // the cloud that is in the way
    $puff = function (int $x, int $y, int $w, string $class) use ($r): string {
        $o = '';
        for ($i = 0, $n = intdiv($w, 34); $i < $n; $i++) {
            $mid = 1 - abs(2 * $i / max(1, $n - 1) - 1);              // full in the middle, thin at the ends
            $rx = $r(60, 84) + (int)(34 * $mid);
            $o .= "<ellipse cx='" . ($x + $i * 34) . "' cy='" . ($y + $r(-14, 14) - (int)(26 * $mid)) . "' rx='{$rx}' ry='" . (int)($rx * $r(48, 62) / 100) . "'/>";
        }
        return "<g class='{$class}' fill='url(#frc)'>{$o}</g>";
    };
    $o .= "<g opacity='.75'>" . $puff(-40, 216, 330, 'fr-slow') . $puff(920, 190, 330, 'fr-slow') . '</g>' . $puff(-70, 312, 350, 'fr-drift') . $puff(910, 296, 380, 'fr-drift') . "<g opacity='.8'>" . $puff(-60, 20, 330, 'fr-drift') . $puff(930, 14, 340, 'fr-slow') . '</g>';
    return $o . '</svg>';
}

/* ---- what waits ---- */

/** How many wait, by kind, faith and city: ['n', 'kind' => [k => n], 'faith' => ..., 'city' => ..., 'lights' => [city => [colour, ...]]]. One query, out of the tray alone. */
function faith_room_waiting(): array
{
    global $db;
    $out = ['n' => 0, 'kind' => [], 'faith' => [], 'city' => [], 'lights' => []];
    foreach ($db->all('SELECT `kind`, `faith`, `city`, COUNT(*) AS `n` FROM `v4_prayers` WHERE `state` = 0 AND `ends` > ? GROUP BY `kind`, `faith`, `city`', [faith_prayers_clock()]) as $p) {
        $n = (int)$p['n'];
        $out['n'] += $n;
        foreach (['kind', 'faith', 'city'] as $k) {
            $out[$k][$p[$k]] = ($out[$k][$p[$k]] ?? 0) + $n;
        }
        for ($i = 0; $i < min(7, $n); $i++) {
            $out['lights'][(int)$p['city']][] = faith_room_colour((string)(faiths()[(int)$p['faith']]['colour'] ?? ''));
        }
    }
    return $out;
}

/** One page of the tray, those with the least time left first. $by: kind, faith, city, '' and 0 for any. One query. */
function faith_room_prayers(array $by, int $st): array
{
    global $db;
    [$where, $with] = ['`state` = 0 AND `ends` > ?', [faith_prayers_clock()]];
    foreach (['kind', 'faith', 'city'] as $k) {
        if ($by[$k]) {
            $where .= " AND `{$k}` = ?";
            $with[] = $by[$k];
        }
    }
    return $db->all("SELECT `p`.*, `u`.`username`, `u`.`level`, `r`.`trade`, `r`.`temper`, `b`.`belief` FROM (SELECT * FROM `v4_prayers` WHERE {$where} ORDER BY `ends`, `id` LIMIT " . MCC_FAITH_ROOM_SHOWN[0] . ' OFFSET ' . max(0, $st) . ') AS `p`
        INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` AND `u`.`user_level` = 0 INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `p`.`userid` LEFT JOIN `v4_believers` AS `b` ON `b`.`userid` = `p`.`userid` ORDER BY `p`.`ends`, `p`.`id`', $with);
}

/** The address of the tray as it is sifted now. */
function faith_room_url(array $by, int $st = 0): string
{
    return 'staff_faith.php?' . http_build_query(array_filter($by) + ($st > 0 ? ['st' => $st] : []));
}

/** One prayer: who, what they say, what is so, and what may be done about it. $can: faith_prayers_can() of it. */
function faith_room_slip(array $p, array $can, string $url, string $signs, string $token): string
{
    $w = resident_words();
    $id = (int)$p['id'];
    $f = faiths()[(int)$p['faith']] ?? null;
    $colour = faith_room_colour((string)($f['colour'] ?? ''));
    $kind = MCC_PRAYERS[$p['kind']] ?? ['Something else', 'chat'];
    $left = (int)$p['ends'] - faith_prayers_clock();
    $n = (int)$p['candles'];
    $chapel = faith_chapels()[(int)$p['chapel']] ?? null;
    $bits = ['level ' . (int)$p['level'], lcfirst($w['trades'][$p['trade']][0] ?? 'no trade'), lcfirst($w['tempers'][$p['temper']][0] ?? 'hard to read')];
    $o = "<li class='fr-one' id='p{$id}'>" . faith_room_candle((int)round(100 * $left / 259200), $colour) . "<article style='--c:{$colour}'><header>" . art_face_img((int)$p['userid'], 52, 'fr-face')
        . '<div><h4>' . faith_room_who((int)$p['userid'], (string)$p['username']) . '</h4><p>' . e(ucfirst(implode(', ', $bits))) . '. ' . e(city_name((int)$p['city'])) . ".</p></div><span class='fr-kind'>" . ui_icon((string)$kind[1], 17) . e((string)$kind[0]) . "</span></header><blockquote>" . e((string)$p['line']) . '</blockquote>'
        . "<p class='fr-with'>" . faith_room_faith($f) . ', ' . faith_room_firm((int)$p['belief']) . ($chapel !== null ? ". <a href='faith.php?c={$chapel['id']}'>" . e($chapel['name']) . '</a>' : '') . '</p>'
        . "<dl><div><dt>What is so</dt><dd>" . e((string)($can['facts'] ?? '')) . '</dd></div>';
    $why = $can['why'] ?? null;
    $cost = (int)($can['cost'] ?? 0);
    $o .= $why === null ? '<div><dt>If you answer</dt><dd>' . e((string)($can['answer'] ?? '')) . ($cost > 0 ? ' <b>' . money_formatter($cost) . ' from the old man\'s vault.</b>' : ' Nothing comes out of the vault.') . '</dd></div></dl>' : "<div class='fr-not'><dt>Out of your hands</dt><dd>" . e((string)$why) . '</dd></div></dl>';
    return $o . play_form($url, 'staff_faith', "<div class='fr-do'>" . ($why === null ? "<button name='do' value='answer'>Answer it</button>" : '') . "" . ($p['kind'] === 'thanks' ? '' : "<button name='do' value='refuse' class='fr-line'>Refuse</button>") . "<details><summary>Send a sign</summary><div><label for='fr-s{$id}'>Which</label><select id='fr-s{$id}' name='sign'>{$signs}</select><button name='do' value='sign' class='fr-line'>Send it</button></div></details></div>", ['id' => $id], '', $token)
        . "<footer><span>" . faith_room_left($left) . '</span><span>' . ($n === 0 ? 'No candles lit for it' : ($n === 1 ? 'One player has lit a candle for it' : number_format($n) . ' players have lit a candle for it')) . '</span></footer></article></li>';
}

function faith_room_tray(array $by, int $st, array $waiting, string $token): string
{
    $pick = function (string $k, string $label, string $any, array $names) use ($by, $waiting): string {
        $o = "<div><label for='fr-{$k}'>{$label}</label><select id='fr-{$k}' name='{$k}'><option value=''>{$any}</option>";
        foreach ($names as $v => $name) {
            if (isset($waiting[$k][$v]) || (string)$by[$k] === (string)$v) {
                $o .= "<option value='" . e((string)$v) . "'" . ((string)$by[$k] === (string)$v ? ' selected' : '') . '>' . e((string)$name) . ' (' . ($waiting[$k][$v] ?? 0) . ')</option>';
            }
        }
        return $o . '</select></div>';
    };
    $sifted = array_filter($by) !== [];
    if ($waiting['n'] === 0) {
        return "<div class='fr-none'>" . faith_room_candle(0, '#6B7690') . "<div><h4>Nobody is asking for anything</h4><p>Either they are all content or they have stopped expecting it. Prayers come in by themselves, while the residents are about.</p></div></div>";
    }
    $o = "<form class='fr-sift' method='get' action='staff_faith.php'>" . $pick('kind', 'About', 'Anything', array_map(fn (array $k): string => (string)$k[0], MCC_PRAYERS)) . $pick('faith', 'Faith', 'Any of them', array_column(faiths(), 'name', 'id')) . $pick('city', 'From', 'Everywhere', city_names()) . '<button class="ghost">Show</button>' . ($sifted ? "<a href='staff_faith.php'>All of them</a>" : '') . '</form>';
    $total = $sifted ? faith_room_total($by) : $waiting['n'];
    $st = min($st, intdiv(max(0, $total - 1), MCC_FAITH_ROOM_SHOWN[0]) * MCC_FAITH_ROOM_SHOWN[0]);          // the last of a page has been seen to: the one before it, then
    $rows = faith_room_prayers($by, $st);
    if (!$rows) {
        return $o . "<p class='fr-empty'>None of that sort is waiting.</p>";
    }
    $can = faith_prayers_can($rows);
    $signs = '';
    foreach (MCC_FAITH_SIGNS as $key => $name) {
        $signs .= "<option value='" . e((string)$key) . "'>" . e($name) . '</option>';
    }
    $o .= "<ul class='fr-tray'>";
    foreach ($rows as $p) {
        $o .= faith_room_slip($p, $can[(int)$p['id']] ?? ['why' => 'Nobody knows any more what this was about.'], faith_room_url($by, $st), $signs, $token);
    }
    return $o . '</ul>' . staff_pages(faith_room_url($by), $total, MCC_FAITH_ROOM_SHOWN[0], $st);
}

/** How many of this sort wait. One query, and only when the tray is sifted. */
function faith_room_total(array $by): int
{
    global $db;
    $by = array_filter($by);
    return (int)$db->value('SELECT COUNT(*) FROM `v4_prayers` WHERE `state` = 0 AND `ends` > ?' . implode('', array_map(fn (string $k): string => " AND `{$k}` = ?", array_keys($by))), [faith_prayers_clock(), ...array_values($by)], 0);
}

/* ---- who believes what ---- */

/** Everybody at once: a band as wide as the residents, in the colours of what they hold with. */
function faith_room_split(array $faiths, int $none): string
{
    $all = max(1, $none + array_sum(array_column($faiths, 'souls')));
    $o = $say = '';
    foreach ([...$faiths, ['id' => 0, 'name' => 'Nothing', 'colour' => '#4A5468', 'souls' => $none]] as $f) {
        if ($f['souls'] > 0) {
            $c = faith_room_colour((string)$f['colour']);
            $part = 100 * $f['souls'] / $all;
            $o .= "<i style='flex:{$f['souls']} 1 0;background:{$c}'></i>";
            $say .= "<li><i style='background:{$c}'></i>" . e((string)$f['name']) . ' <b>' . ($part < 1 ? 'under 1' : (int)round($part)) . '%</b></li>';
        }
    }
    return $o === '' ? '' : "<div class='fr-split' aria-hidden='true'>{$o}</div><ul class='fr-key'>{$say}</ul>";
}

function faith_room_faiths(int $open, int $none, string $token): string
{
    global $db;
    $all = faiths();
    $chapels = [];
    foreach (faith_chapels() as $c) {
        $chapels[$c['faith']][] = $c;
    }
    $names = faith_room_names(array_column($all, 'prophet'));
    $o = faith_room_split($all, $none);
    $likely = isset($all[$open]) ? faith_prophets_likely($open) : [];
    foreach ($all as $id => $f) {
        $mine = $chapels[$id] ?? [];
        $creed = faith_creeds()[$f['creed']];
        $fervour = $mine ? (int)round(array_sum(array_column($mine, 'fervour')) / count($mine)) : 0;
        $strain = max([$f['strain'], 0, ...array_column($mine, 'strain')]);
        $by = $f['souls'] - $f['was'];
        $o .= "<section class='fr-faith' id='f{$id}' style='--c:" . faith_room_colour((string)$f['colour']) . "'><div class='fr-top'><div><h4><a href='faith.php?f={$id}'>" . e((string)$f['name']) . '</a></h4><p>' . e((string)$f['line']) . "</p><small>" . e(implode('. ', array_filter([stripos((string)$f['line'], rtrim($creed['name'], '.')) === false ? $creed['name'] : '', isset($all[$f['parent']]) ? 'Broke away from ' . $all[$f['parent']]['name'] : '', $id <= MCC_FAITH_FIRST ? 'Nobody can say who began it' : 'Since ' . date('j F Y', $f['began'])]))) . "</small></div><p class='fr-souls'><b>" . number_format($f['souls']) . '</b> ' . ($f['souls'] === 1 ? 'soul' : 'souls')
            . "<small class='" . ($by > 0 ? 'up' : ($by < 0 ? 'down' : '')) . "'>" . ($by === 0 ? 'As many as yesterday' : number_format(abs($by)) . ($by > 0 ? ' more' : ' fewer') . ' since yesterday') . '</small></p></div>'
            . "<div class='fr-bars'>" . ($mine ? faith_room_bar('In the pews', $fervour, faith_room_fervour($fervour)) : "<div class='fr-bar'><span>In the pews</span><b>They have no chapel yet</b></div>") . faith_room_bar('Between themselves', $strain, faith_room_strain($strain), true)
            . "<div class='fr-bar'><span>Prophet</span><b>" . faith_room_who($f['prophet'], $names[$f['prophet']] ?? null, 'Nobody yet') . "</b></div><div class='fr-bar'><span>Chapels</span><b>" . ($mine ? "<a href='staff_faith.php?v=chapels#c{$mine[0]['id']}'>" . count($mine) . (count($mine) === 1 ? ' chapel' : ' chapels') . '</a>' : 'None') . '</b></div></div>';
        if ($open === $id) {
            $options = [];
            foreach ($likely as $who) {
                $options[$who['userid']] = resident_plain($who['username']) . ', ' . lcfirst(resident_words()['tempers'][$who['temper']][0] ?? 'hard to read') . ', ' . ($who['preaches'] ? 'preaches in ' : 'lives in ') . city_name($who['home']) . ', level ' . $who['level'];
            }
            $o .= $options ? staff_form("staff_faith.php?v=faiths&f={$id}#f{$id}", 'staff_faith', staff_select('Who it falls on', 'who', $options), 'Let them know', ['do' => 'prophet', 'faith' => $id], 'fr-form', $token) . "<p class='fr-hint'>They will be sure of it by the morning, and they will not keep it to themselves. " . ($f['prophet'] > 0 ? 'Whoever it was before steps down. ' : '') . 'The other faiths will not like it.</p>'
                : "<p class='fr-hint'>Nobody in it has what that takes just now.</p>";
        } else {
            $o .= "<p class='fr-more'><a href='staff_faith.php?v=faiths&amp;f={$id}#f{$id}'>" . ($f['prophet'] > 0 ? 'Name another prophet' : 'Name a prophet') . '</a></p>';
        }
        $o .= '</section>';
    }
    if (count($all) >= MCC_FAITH_MOST) {
        return $o . "<section class='fr-found' id='found'><h4>Found a faith</h4><p class='fr-hint'>There are " . count($all) . ' already, and nobody can remember more than that. One has to die out first.</p></section>';
    }
    $last = (int)$db->value("SELECT MAX(`at`) FROM `v4_faith_acts` WHERE `kind` = 'found'", [], 0);
    $wait = $last + 86400 - time();
    if ($wait > 0) {
        return $o . "<section class='fr-found' id='found'><h4>Found a faith</h4><p class='fr-hint'>One a day is plenty. The next can be founded in " . fair_left($wait) . '.</p></section>';
    }
    $creeds = array_map(fn (array $c): string => $c['name'], faith_creeds());
    $holds = '';
    foreach (faith_creeds() as $c) {
        $holds .= '<li><b>' . e($c['name']) . '.</b> ' . e($c['holds']) . '</li>';
    }
    return $o . "<section class='fr-found' id='found'><h4>Found a faith</h4><p class='fr-hint'>It opens one chapel, with a preacher who suits it and a few dozen people who believed in nothing much. After that it lives or dies by itself.</p>"
        . staff_form('staff_faith.php?v=faiths#found', 'staff_faith', staff_field('What it is called', 'name', in_str('name', 40, '', $_POST), 'text', 'Letters and spaces, 3 to 40') . staff_select('What they hold', 'creed', $creeds, in_str('creed', 10, '', $_POST)) . staff_field('In their own words', 'line', in_str('line', 190, '', $_POST), 'text', 'One sentence, as they would say it at a bus stop') . staff_select('Where it begins', 'city', city_names(), in_int('city', 0, $_POST)), 'Found it', ['do' => 'found'], 'fr-form', $token)
        . "<details class='fr-creeds'><summary>What each of those means</summary><ul>{$holds}</ul></details></section>";
}

/** Their names, as they are in the table: id => name. One query, or none. */
function faith_room_names(array $ids): array
{
    global $db;
    $ids = array_unique(array_filter(array_map('intval', $ids)));
    return $ids ? array_column($db->all('SELECT `userid`, `username` FROM `users` WHERE `userid` IN (' . implode(', ', $ids) . ') AND `user_level` = 0'), 'username', 'userid') : [];
}

/* ---- the chapels ---- */

function faith_room_chapels(): string
{
    $all = faith_chapels();
    if (!$all) {
        return "<div class='fr-none'><div><h4>There is not a chapel in the city</h4><p>One opens when a dozen people of one faith live near each other and somebody among them cannot stop talking.</p></div></div>";
    }
    $faiths = faiths();
    $names = faith_room_names(array_column($all, 'preacher'));
    $purses = count(array_filter($all, fn (array $c): bool => $c['goes'] === 'purse'));
    $o = "<p class='fr-lead'>" . count($all) . (count($all) === 1 ? ' chapel' : ' chapels') . ', ' . money_formatter(array_sum(array_column($all, 'plate'))) . ' on the plates. ' . ($purses === 0 ? 'As far as you can see, and that is quite far, it all goes where they say it does.' : ($purses === 1 ? 'One preacher has a hand in the plate, and the flock does not know.' : "{$purses} preachers have a hand in the plate, and their flocks do not know.")) . '</p>';
    $city = 0;
    foreach ($all as $id => $c) {
        if ($c['city'] !== $city) {
            $o .= ($city > 0 ? '</ul></section>' : '') . "<section class='fr-town'><h4>" . e(city_name($city = $c['city'])) . '</h4><ul>';
        }
        $f = $faiths[$c['faith']] ?? null;
        $foe = $all[$c['foe']] ?? null;
        [$goes, $shame] = [MCC_CHAPEL_GOES[$c['goes']] ?? 'Nobody knows', $c['goes'] === 'purse'];
        $o .= "<li id='c{$id}' style='--c:" . faith_room_colour((string)($f['colour'] ?? '')) . "'><div class='fr-ch'><h5><a href='faith.php?c={$id}'>" . e($c['name']) . '</a></h5><p>' . faith_room_faith($f) . '</p><p>' . faith_room_who($c['preacher'], $names[$c['preacher']] ?? null, 'Nobody') . " preaches</p></div><dl><div><dt>In the flock</dt><dd><b>" . number_format($c['souls']) . '</b></dd></div><div><dt>On the plate</dt><dd><b>' . money_formatter($c['plate']) . '</b></dd></div><div' . ($shame ? " class='fr-shame'" : '') . '><dt>Where it really goes</dt><dd>' . e($goes) . '</dd></div></dl><div class="fr-bars">'
            . faith_room_bar('In the pews', $c['fervour'], faith_room_fervour($c['fervour'])) . faith_room_bar('Between themselves', $c['strain'], faith_room_strain($c['strain']), true) . '</div>'
            . ($foe !== null ? "<p class='fr-feud'>" . ui_icon('swords', 17) . " At odds with <a href='#c{$foe['id']}'>" . e($foe['name']) . '</a>' . (isset(MCC_CHAPEL_WHYS[$c['foe_why']]) ? ' over ' . MCC_CHAPEL_WHYS[$c['foe_why']] : '') . ', ' . ($c['score'] === $foe['score'] ? "and it is {$c['score']} all" : ($c['score'] > $foe['score'] ? "and ahead {$c['score']} to {$foe['score']}" : "and behind {$c['score']} to {$foe['score']}")) . '.</p>' : '') . '</li>';
    }
    return $o . '</ul></section>';
}

/* ---- omens ---- */

function faith_room_omen_list(string $token): string
{
    global $db;
    $sent = $db->all("SELECT `at`, `city`, `line` FROM `v4_faith_acts` WHERE `kind` = 'omen' AND `at` > ? ORDER BY `at` DESC", [time() - 86400]);
    $left = max(0, MCC_FAITH_OMENS_DAY - count($sent));
    $cities = '';
    foreach ([0 => 'Everywhere'] + city_names() as $id => $name) {
        $cities .= "<option value='{$id}'" . (in_int('city', 0, $_POST) === $id ? ' selected' : '') . '>' . e((string)$name) . '</option>';
    }
    $o = "<p class='fr-lead'>" . ($left === 0 ? 'Three in a day is enough: a fourth would only be weather. Come back tomorrow.' : 'Nobody will know that it was you. They will argue about what it means, and that is the point of it. ' . ($left === 1 ? 'One more' : ucfirst(['', '', 'two', 'three'][$left] ?? (string)$left) . ' more') . ' can go out today.') . '</p>';
    $cards = '';
    foreach (MCC_FAITH_OMENS as $key => [$name, $tone]) {
        $word = ['good' => 'They will take it well', 'bad' => 'They will take it badly', '' => 'No two of them will agree'][$tone];
        $cards .= "<li class='fr-o-" . ($tone ?: 'odd') . "'><label><input type='radio' name='omen' value='" . e((string)$key) . "' required /><span>" . faith_room_omen_art($tone) . '<b>' . e($name) . "</b><small>{$word}</small></span></label></li>";
    }
    if ($left > 0) {
        $o .= play_form('staff_faith.php?v=omens', 'staff_faith', "<ul class='fr-omens'>{$cards}</ul><div class='fr-send'><div><label for='fr-where'>Over which city</label><select id='fr-where' name='city'>{$cities}</select></div><button name='do' value='omen'>Send it</button></div>", [], '', $token);
    }
    $lines = '';
    foreach ($sent as $s) {
        $lines .= '<li><time>' . date('H:i', (int)$s['at']) . '</time><span>' . e((string)$s['line']) . '</span></li>';
    }
    return $o . ($lines !== '' ? "<section><h4>Sent since this time yesterday</h4><ul class='fr-lines'>{$lines}</ul></section>" : '');
}

/** What sort of thing it is, drawn small: a light, a cloud, or half of each. */
function faith_room_omen_art(string $tone): string
{
    $sun = "<circle cx='20' cy='20' r='8' fill='#FFC861'/><path stroke='#FFC861' stroke-width='2.500' stroke-linecap='round' d='M20 4v4M20 32v4M4 20h4M32 20h4M9 9l3 3M28 28l3 3M31 9l-3 3M12 28l-3 3'/>";
    $cloud = "<path fill='#8C9AB8' d='M10 26a7 7 0 0 1 2-13 9 9 0 0 1 17-1 7 7 0 0 1 2 14z'/><path stroke='#E07A5F' stroke-width='2.500' stroke-linecap='round' d='M14 30l-2 5M21 30l-2 5M28 30l-2 5'/>";
    $odd = "<path fill='#FFC861' d='M20 6a14 14 0 0 0 0 28z'/><path fill='#8C9AB8' d='M20 6a14 14 0 0 1 0 28z'/><circle cx='20' cy='13' r='3.500' fill='#8C9AB8'/><circle cx='20' cy='27' r='3.500' fill='#FFC861'/>";
    return "<svg viewBox='0 0 40 40' width='40' height='40' aria-hidden='true'>" . (['good' => $sun, 'bad' => $cloud][$tone] ?? $odd) . '</svg>';
}

/* ---- what was done ---- */

/** What was done from here, newest first, each with what came of it: ['total', 'acts' => [row + 'after' => [[at, line], ...]]]. Five queries at the most. */
function faith_room_acts(int $st): array
{
    global $db;
    $acts = $db->all('SELECT `a`.*, `p`.`userid` AS `who`, `p`.`chapel`, `p`.`faith`, `p`.`said`, `u`.`username`, `s`.`username` AS `by` FROM (SELECT * FROM `v4_faith_acts` ORDER BY `id` DESC LIMIT ' . MCC_FAITH_ROOM_SHOWN[1] . ' OFFSET ' . max(0, $st) . ") AS `a`
        LEFT JOIN `v4_prayers` AS `p` ON `p`.`id` = `a`.`ref` AND `a`.`kind` IN ('answer', 'refuse', 'sign') LEFT JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` LEFT JOIN `users` AS `s` ON `s`.`userid` = `a`.`staff` ORDER BY `a`.`id` DESC");
    $out = ['total' => (int)$db->value('SELECT COUNT(*) FROM `v4_faith_acts`', [], 0), 'acts' => $acts];
    if (!$acts) {
        return $out;
    }
    $from = min(array_map('intval', array_column($acts, 'at')));
    $in = fn (string $k): string => implode(', ', array_unique(array_filter(array_map('intval', array_column($acts, $k)))));
    $log = [];
    if (($chapels = $in('chapel')) !== '') {
        foreach ($db->all("SELECT `at`, `who`, `other`, `chapel`, `line` FROM `v4_faith_log` WHERE `chapel` IN ({$chapels}) AND `at` >= ? ORDER BY `id` LIMIT 400", [$from]) as $l) {
            $log[] = $l;
        }
    }
    $of = implode(', ', array_unique(array_map('intval', array_column(array_filter($acts, fn (array $a): bool => in_array($a['kind'], ['found', 'prophet'], true)), 'ref'))));
    if ($of !== '') {
        foreach ($db->all("SELECT `at`, `faith`, `line` FROM `v4_faith_log` WHERE `faith` IN ({$of}) AND `at` >= ? AND `weight` > 1 ORDER BY `id` LIMIT 200", [$from]) as $l) {
            $log[] = $l + ['who' => 0, 'other' => 0, 'chapel' => 0, 'of' => (int)$l['faith']];
        }
    }
    $lives = [];
    if (($who = $in('who')) !== '') {
        foreach ($db->all("SELECT `userid`, `at`, `text` FROM `v4_life_lines` WHERE `userid` IN ({$who}) AND `at` >= ? ORDER BY `id` LIMIT 200", [$from]) as $l) {
            $lives[(int)$l['userid']][] = [(int)$l['at'], (string)$l['text']];
        }
    }
    foreach ($out['acts'] as &$a) {
        $after = [];
        foreach ($log as $l) {
            $own = isset($l['of']) ? in_array($a['kind'], ['found', 'prophet'], true) && $l['of'] === (int)$a['ref'] : (int)$a['chapel'] > 0 && ((int)$l['who'] === (int)$a['who'] || (int)$l['other'] === (int)$a['who'] || $a['kind'] === 'sign' && (int)$l['chapel'] === (int)$a['chapel'] && (int)$l['who'] === 0 && (int)$l['at'] <= (int)$a['at'] + 1);
            if ($own && (int)$l['at'] >= (int)$a['at']) {
                $after[] = [(int)$l['at'], (string)$l['line']];
            }
        }
        foreach ($lives[(int)$a['who']] ?? [] as [$at, $text]) {
            $at >= (int)$a['at'] && $after[] = [$at, resident_plain((string)$a['username']) . ' ' . $text . '.'];
        }
        usort($after, fn (array $x, array $y): int => $x[0] <=> $y[0]);
        $a['after'] = $after || (string)$a['said'] === '' ? array_slice($after, 0, MCC_FAITH_ROOM_AFTER) : [[(int)$a['at'], (string)$a['said']]];
    }
    return $out;
}

function faith_room_done(int $st): string
{
    $all = faith_room_acts($st);
    if (!$all['acts']) {
        return "<div class='fr-none'><div><h4>You have not lifted a finger</h4><p>They have put that down to patience. Whatever you do from here is written down on this page, and nowhere that anybody else can read it.</p></div></div>";
    }
    $o = "<ol class='fr-acts'>";
    foreach ($all['acts'] as $a) {
        [$word, $icon] = MCC_FAITH_ROOM_ACTS[$a['kind']] ?? [ucfirst((string)$a['kind']), 'star'];
        $after = '';
        foreach ($a['after'] as [$at, $line]) {
            $after .= '<li><time>' . date('j M, H:i', $at) . '</time><span>' . e($line) . '</span></li>';
        }
        $o .= "<li><span class='fr-ic'>" . ui_icon($icon, 20) . '</span><div><h4>' . e($word) . ((int)$a['city'] > 0 ? ' in ' . e(city_name((int)$a['city'])) : '') . '<small>' . date('j F, H:i', (int)$a['at']) . ', by ' . e((string)($a['by'] ?? 'somebody who has left')) . '</small></h4><p>' . e((string)$a['line']) . '</p>' . ($after !== '' ? "<h5>What came of it</h5><ul class='fr-lines'>{$after}</ul>" : '') . '</div></li>';
    }
    return $o . '</ol>' . staff_pages('staff_faith.php?v=done', $all['total'], MCC_FAITH_ROOM_SHOWN[1], $st);
}

/* ---- the desk ---- */

/** The whole of it. $v: a key of MCC_FAITH_ROOM. $said: what came of the last thing, already HTML. $by: how the tray is sifted. */
function faith_room(string $v, string $said, array $by, int $st, int $open, string $token): string
{
    $waiting = faith_room_waiting();
    $s = resident_settings();
    $n = $waiting['n'];
    $o = "<div class='fr" . ($v === '' ? '' : ' fr-low') . "'><div class='fr-sky'>" . faith_room_art($waiting['lights']) . '<div><h3>Faith</h3><p>' . match (true) { $n === 0 => 'It is very quiet up here.', $n === 1 => 'One prayer is waiting. Nobody knows that it is you.', default => number_format($n) . ' prayers are waiting. Nobody knows that it is you.' } . "</p></div></div><nav class='tabs' aria-label='The desk'>";
    foreach (MCC_FAITH_ROOM as $k => $name) {
        $o .= "<a href='staff_faith.php" . ($k === '' ? '' : "?v={$k}") . "'" . ($k === $v ? " class='on' aria-current='page'" : '') . ">{$name}" . ($k === '' && $n > 0 ? " <em>{$n}</em>" : '') . '</a>';
    }
    return $o . '</nav>' . ($s['paused'] ? "<p class='fr-still'>" . ui_icon('clock', 18) . "<span>The residents are standing still, so nothing can be done from here. <a href='staff_residents.php'>Set them going</a></span></p>" : '') . $said . match ($v) { 'faiths' => faith_room_faiths($open, (int)($s['marks']['faith']['none'] ?? 0), $token), 'chapels' => faith_room_chapels(), 'omens' => faith_room_omen_list($token), 'done' => faith_room_done($st), default => faith_room_tray($by, $st, $waiting, $token) } . '</div>';
}
