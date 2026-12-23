<?php
declare(strict_types=1);

/**
 * LMCodes: the stages films are shown on (engine/mods/Replay.php). Each is one <svg>, 1200 by 630, in plain shapes with the
 * colours written on them, standing at the moment worth a picture: that is the film for anybody without a script, and
 * poster_draw() in ReplayPoster.php paints the same drawing for link previews. js/page/replay.js moves the pieces.
 * No userid and no name of anybody hidden may get into a stage: it is on a public page.
 */
const MCC_REPLAY_W = 1200;
const MCC_REPLAY_H = 630;
/** Joints of a fighter: front arm, front forearm, back arm, back forearm, body, then the whole figure across, down and round. js/page/replay.js has the same ones. */
const MCC_REPLAY_POSES = [
    'rest' => [55, -95, 42, -88, 0, 0, 0, 0], 'strike' => [-4, 46, 42, -88, 4, 34, 0, 4], 'heavy' => [14, 44, 30, -70, 9, 36, 0, 5], 'aim' => [-14, 62, -6, 4, 6, 32, 0, 3],
    'guard' => [8, -108, 6, -104, -4, 0, 4, 0], 'reel' => [84, -60, 70, -40, -19, -17, 0, -3], 'down' => [130, -20, 80, 10, 0, 64, -6, -90], 'stand' => [84, -14, 98, -12, 0, 0, 0, 0],
];

/** A name standing on its own: a stand-in gets its capital, a player's name stays as they wrote it. */
function replay_named(array $c): string
{
    return $c['real'] ? (string)$c['name'] : ucfirst((string)$c['name']);
}

/** A film's picture. */
function replay_stage(array $film): string
{
    $k = replay_kind((string)$film['kind']);
    $in = $k !== null && isset($k['stage']) ? ($k['stage'])($film) : replay_stage_reel($film);
    return "<svg class='stage' viewBox='0 0 " . MCC_REPLAY_W . ' ' . MCC_REPLAY_H . "' preserveAspectRatio='xMidYMid slice' aria-hidden='true'>{$in}</svg>";
}

function replay_seed(array $film): int
{
    return crc32((string)$film['code']) % 90000;
}

/** A row of buildings as one path, and its lit windows as another. */
function replay_row(int $seed, int $base, int $low, int $high, int $lit, int $to = 1200): array
{
    $r = art_random($seed);
    $d = $win = '';
    for ($x = -20; $x < $to; $x += $w) {
        $w = $r(54, 120);
        $t = $base - $r($low, $high);
        $d .= "M{$x} {$base}V{$t}h{$w}V{$base}z";
        if ($r(0, 3) === 0) {
            $c = $x + intdiv($w, 2);
            $d .= 'M' . ($c - 13) . " {$t}v-15h-4v-24l17 -12l17 12v24h-4v15z";
        }
        for ($y = $t + 14; $y < $base - 16; $y += 22) {
            for ($q = $x + 12; $q < $x + $w - 14; $q += 19) {
                $win .= $r(1, 100) <= $lit ? "M{$q} {$y}h8v11h-8z" : '';
            }
        }
    }
    return [$d, $win];
}

function replay_words(int $x, int $y, int $size, string $fill, string $text, string $more = ''): string
{
    return "<text x='{$x}' y='{$y}' font-size='{$size}' font-weight='900' font-family='Big Shoulders,Arial Narrow,sans-serif' fill='{$fill}'{$more}>" . htmlspecialchars($text, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</text>';
}

/** Where a fight is set: a wall and a lamp, the waterfront, or a roof. Drawn wider than the picture, because the camera moves. */
function replay_place(int $seed): string
{
    $r = art_random($seed);
    $o = "<path d='M-300 -200H1500V830H-300z' fill='#0B0D13'/>";
    $which = $seed % 3;
    if ($which === 0) {
        $o = "<path d='M-300 -200H1500V830H-300z' fill='#1D1916'/>";
        for ($y = 0; $y < 24; $y++) {
            $o .= "<path d='M" . ($y % 2 ? -300 : -262) . ' ' . (-180 + $y * 30) . "H1500' stroke='#100D0C' stroke-width='3' stroke-dasharray='72 4'/>";
        }
        foreach ([[96, 0], [1010, 1], [-160, 1], [1290, 0]] as [$x, $on]) {
            $o .= "<path d='M{$x} 96h116v170h-116z' fill='#0C0B0B'/><path d='M" . ($x + 8) . ' 104h46v70h-46zM' . ($x + 62) . ' 104h46v70h-46zM' . ($x + 8) . " 182h46v76h-46zM" . ($x + 62) . " 182h46v76h-46z' fill='" . ($on ? '#C99A34' : '#26211C') . "'/>" . ($on ? "<path d='M" . ($x + 30) . ' 258v-40q0 -8 6 -11q-8 -14 4 -20q14 4 6 19q8 4 8 12v40z\' fill=\'#5E4517\'/>' : '') . "<path d='M" . ($x - 8) . " 266h132v10h-132z' fill='#322B25'/>";
        }
        $o .= "<path d='M352 -200V560M366 -200V560' stroke='#0E0C0B' stroke-width='5'/><path d='M820 300h118v262H820z' fill='#0E0C0C'/><path d='M832 312h94v250h-94z' fill='#33251B'/><path d='M912 440h8v18h-8z' fill='#B98A22'/>";
    } elseif ($which === 1) {
        [$far, $win] = replay_row($seed + 3, 420, 40, 130, 34, 1500);
        $o .= "<path d='M-300 120H1500V430H-300z' fill='#141A26'/><path d='M-300 260H1500V430H-300z' fill='#232430'/><path d='M-300 350H1500V430H-300z' fill='#4A3626'/><circle cx='930' cy='178' r='46' fill='#E9E3CF'/><circle cx='948' cy='166' r='42' fill='#141A26'/><path d='{$far}' fill='#0D1018'/><path d='{$win}' fill='#E3B53A' opacity='.75'/>
<path d='M-300 420H1500V520H-300z' fill='#0F1A26'/><path d='M120 440h90M260 462h140M520 446h70M700 470h160M930 444h110M1060 474h90M40 480h110M430 486h90' stroke='#C99A34' stroke-width='3' opacity='.5'/>
<path d='M190 520V90M250 520V90M190 90L370 40M190 180L250 270M250 180L190 270M190 270L250 360M250 270L190 360M190 90H60v30M370 40v170M190 90l30 -70l30 70' fill='none' stroke='#07080C' stroke-width='12'/><path d='M340 210h60v44h-60z' fill='#07080C'/><path d='M960 500h170v-66h-170zM1000 434h170v-60h-170z' fill='#15110E'/><path d='M960 466h170M1000 404h170M1045 434v66M1085 374v60' stroke='#3A2C1E' stroke-width='4'/>";
    } else {
        [$far, $w1] = replay_row($seed + 3, 480, 120, 300, 26, 1500);
        [$near, $w2] = replay_row($seed + 4, 530, 50, 170, 44, 1500);
        $o .= "<path d='M-300 180H1500V560H-300z' fill='#151A28'/><path d='M-300 330H1500V560H-300z' fill='#2E2A36'/><path d='M-300 430H1500V560H-300z' fill='#6B4A32'/><circle cx='250' cy='236' r='40' fill='#E9E3CF'/><circle cx='266' cy='226' r='36' fill='#151A28'/><path d='{$far}' fill='#171A25'/><path d='{$w1}' fill='#D9A93F' opacity='.5'/><path d='{$near}' fill='#0A0B11'/><path d='{$w2}' fill='#F2C14E' opacity='.8'/>
<path d='M910 540V330h-14v-120l72 -46l72 46v120h-14v210h-16V330h-84v210z' fill='#06070A'/><path d='M896 250h144M896 290h144' stroke='#1C1D25' stroke-width='4'/>";
    }
    $floor = [['#131112', '#4A3A1D', '#6E5525'], ['#17130F', '#3E3122', '#594325'], ['#14141A', '#35301F', '#574522']][$which];
    return $o . ($which === 0 ? "<path d='M540 -200h120l330 750H210z' fill='#E3B53A' opacity='.12'/><path d='M570 -200h60l190 750H380z' fill='#F2CF6B' opacity='.12'/>" : '')
        . "<path d='M-300 520H1500V830H-300z' fill='{$floor[0]}'/><ellipse cx='600' cy='572' rx='520' ry='42' fill='{$floor[1]}'/><ellipse cx='600' cy='572' rx='350' ry='26' fill='{$floor[2]}'/>" . ($which === 1 ? "<path d='M-300 520H1500M-300 548H1500M-300 586H1500' stroke='#0B0907' stroke-width='3'/>" : '');
}

/** A fighter with the joints set. */
function replay_man(array $look, string $weapon, string $pose, string $class): string
{
    $p = MCC_REPLAY_POSES[$pose];
    $svg = (string)preg_replace(["/^<svg[^>]*>/", '~</svg>$~'], '', fight_drawn($look, $weapon, ''));
    return "<g class='{$class}'>" . strtr($svg, ["class='up-f'" => "class='up-f' transform='rotate({$p[0]})'", "class='lo-f'" => "class='lo-f' transform='rotate({$p[1]})'", "class='up-b'" => "class='up-b' transform='rotate({$p[2]})'", "class='lo-b'" => "class='lo-b' transform='rotate({$p[3]})'",
        "class='torso'" => "class='torso' transform='rotate({$p[4]} 84 134)'", "class='whole'" => "class='whole' transform='translate({$p[5]} {$p[6]}) rotate({$p[7]} 62 186)'"]) . '</g>';
}

/** A star where a blow lands. */
function replay_burst(int $x, int $y, int $r): string
{
    $d = '';
    for ($i = 0; $i < 20; $i++) {
        $a = $i * M_PI / 10 + .2;
        $far = $i % 2 ? $r * .42 : $r * (1 + ($i % 4 ? .25 : -.1));
        $d .= ($i ? 'L' : 'M') . round($x + cos($a) * $far, 1) . ' ' . round($y + sin($a) * $far, 1);
    }
    return "<g class='burst'><path d='{$d}z' fill='#F2CF6B'/><path d='" . "M" . ($x - $r * .22) . " {$y}L{$x} " . ($y - $r * .3) . "L" . ($x + $r * .22) . " {$y}L{$x} " . ($y + $r * .3) . "z' fill='#FFF8E2'/></g>";
}

// ---------------------------------------------------------------- a fight

const MCC_REPLAY_SHAPES = ['' => '', 'gun' => "<path d='M-3 5v-8h26v5h-17l-2 9h-6z' fill='#24262B'/>", 'blade' => "<path d='M-6 -2h9v4h-9z' fill='#4B3420'/><path d='M3 -3.5h30l7 4.5l-37 2z' fill='#C9CDD2'/>", 'club' => "<path d='M-7 -2l38 -3q6 0 6 5t-6 5l-38 -3z' fill='#8A6236'/>"];

function replay_stage_fight(array $film): string
{
    $s = $film['show'];
    $lost = $s['won'] ? 'd' : 'a';
    $by = $s['won'] ? 'a' : 'd';
    $last = 'strike';
    foreach ($s['blows'] as $b) {
        $last = $b['s'] === $by && in_array($b['m'], ['strike', 'heavy', 'aim'], true) ? $b['m'] : $last;
    }
    $arm = fn (string $side): string => MCC_REPLAY_SHAPES[$s['arms'][$side]] ?? '';
    $bar = fn (string $side, int $x, array $c): string => "<g class='bar b-{$side}'><path d='M{$x} 62h460v12h-460z' fill='#000' opacity='.6'/><rect class='was' x='{$x}' y='62' width='" . ($side === $lost ? 120 : 300) . "' height='12' fill='#EF6A62'/><rect class='has' x='" . ($side === 'd' ? $x + ($lost === 'd' ? 460 : 180) : $x) . "' y='62' width='" . ($side === $lost ? 0 : 280) . "' height='12' fill='#F1EDE2'/>"
        . replay_words($side === 'a' ? $x : $x + 460, 50, 34, '#F1EDE2', replay_named($c), $side === 'a' ? '' : " text-anchor='end'") . '</g>';
    return "<g class='cam'>" . replay_place(replay_seed($film)) . "<g class='fd' transform='translate(906 156) scale(-2.15 2.15)'>" . replay_man($film['cast'][1]['look'], $arm('d'), $lost === 'd' ? 'reel' : $last, 'man') . "</g><g class='fa' transform='translate(294 156) scale(2.15)'>" . replay_man($film['cast'][0]['look'], $arm('a'), $lost === 'a' ? 'reel' : $last, 'man') . '</g>'
        . "<g class='hit' transform='translate(" . ($lost === 'd' ? 768 : 432) . " 318)'>" . replay_burst(0, 0, 50) . "</g></g><path d='M0 0H1200V92H0z' fill='#0B0B0D' opacity='.78'/>" . $bar('a', 60, $film['cast'][0]) . $bar('d', 680, $film['cast'][1]);
}

/** One blow, in the third person. */
function replay_blow(array $b, array $arms): string
{
    if (isset($b['man'])) {                        // whoever was paid to be in the way of it
        $by = $arms['man'] ?? 'the guard';
        return (string)preg_replace('/ \{1\} goes down\.$/', '', replay_blow(array_diff_key($b, ['man' => 1]), $arms)) . " {$by} gets in the way of most of it" . (isset($b['man_hurt']) ? ', and stays down.' : '.') . ((int)$b['left'] === 0 ? ' {1} goes down all the same.' : '');
    }
    [$a, $d] = $b['side'] === 'a' ? ['{0}', '{1}'] : ['{1}', '{0}'];
    $with = $arms[$b['side']][$b['slot']] ?? '';
    $w = $with === '' ? 'both fists' : "the {$with}";
    if (isset($b['fails'])) {
        return $b['fails'] === 'jams' ? "{$a} pulls the trigger. It jams." : "{$a} loses hold of {$w}.";
    }
    $down = (int)$b['left'] === 0 && $b['move'] !== 'guard' && $b['result'] !== 'miss';
    return match (true) {
        $b['move'] === 'guard' => "{$a} covers up, and waits.",
        $down && $b['result'] === 'crit' => "{$a} finds the gap. {$d} goes down.",
        $down => "{$a}, with {$w}. {$d} goes down.",
        $b['result'] === 'miss' => ['strike' => "{$a} swings {$w} at nothing.", 'heavy' => "{$a} puts everything behind {$w}, and hits air.", 'aim' => "{$a} looks for a weak spot, and finds none."][$b['move']],
        $b['result'] === 'crit' => ['strike' => "{$a} catches {$d} clean with {$w}.", 'heavy' => "{$a} brings {$w} down. You could hear it in the next street.", 'aim' => "{$a} picks the spot, and does not miss it."][$b['move']],
        default => ['strike' => "{$a} hits {$d} with {$w}.", 'heavy' => "{$a} brings {$w} down hard on {$d}.", 'aim' => "{$a} picks a spot, and puts {$w} in it."][$b['move']],
    };
}

/** A fight row, or anything with the same fields, as a film's 'data'. */
function replay_fight_data(array $f): array
{
    $names = $shapes = [];
    foreach (['a', 'd'] as $side) {
        foreach ($f['kit'][$side]['weapons'] as $slot => $w) {
            $name = $w[2]['base'] ?? ($w[0] > 0 ? (fight_items([$w[0]])[$w[0]]['itmname'] ?? 'Weapon') : '');        // never the name a player gave it
            $names[$side][$slot] = mb_convert_encoding(html_entity_decode((string)$name, ENT_QUOTES, 'ISO-8859-1'), 'UTF-8', 'ISO-8859-1');
        }
        $slot = (string)array_key_first($f['kit'][$side]['weapons']);
        foreach ($f['log'] as $b) {
            $slot = $b['side'] === $side && $b['slot'] !== '' ? $b['slot'] : $slot;
        }
        $svg = fight_weapon_shape(['weapons' => [$slot => [$f['kit'][$side]['weapons'][$slot][0] ?? 0, 0, ['base' => $names[$side][$slot] ?? '']]]], $slot);
        $shapes[$side] = $svg === '' ? '' : (str_contains($svg, '#24262B') ? 'gun' : (str_contains($svg, '#C9CDD2') ? 'blade' : 'club'));
    }
    $hp = ['a' => $f['a_max'], 'd' => $f['d_max']];
    $start = [];
    foreach (['a' => 'd', 'd' => 'a'] as $side => $other) {               // what they walked in with, worked back from the first blow that landed
        $start[$side] = $hp[$side];
        foreach ($f['log'] as $b) {
            if ($b['side'] === $other && (int)$b['damage'] > 0) {
                $start[$side] = min($hp[$side], (int)$b['left'] > 0 ? (int)$b['left'] + (int)$b['damage'] : max((int)$b['left'] + 1, min($hp[$side], (int)$b['damage'])));
                break;
            }
        }
    }
    $share = fn (string $side, int $n): int => (int)round(1000 * max(0, min(1, $n / max(1, $hp[$side]))));
    $names['man'] = $f['kit']['d']['man']['name'] ?? null;
    $blows = [];
    foreach ($f['log'] as $b) {
        $blows[] = ['s' => $b['side'], 'm' => $b['move'], 'r' => isset($b['fails']) ? 'miss' : $b['result'], 'hp' => $share($b['side'] === 'a' ? 'd' : 'a', (int)$b['left']), 't' => (int)$b['turn'], 'say' => replay_blow($b, $names)];
    }
    return ['won' => $f['a_hp'] > 0, 'end' => ($f['a_hp'] > 0 ? '{0}' : '{1}') . ' walks away', 'from' => ['a' => $share('a', $start['a']), 'd' => $share('d', $start['d'])], 'arms' => $shapes, 'blows' => array_slice($blows, -80)];
}

replay_offer('fight', [
    'name' => 'A fight',
    'take' => function (int $userid, int $ref): array|string {
        $f = fight_get($userid, $ref);
        if ($f === null || !in_array($f['state'], ['done', 'lost'], true) || !$f['log'] || ($f['a_hp'] > 0) === ($f['d_hp'] > 0)) {
            return 'There is no film of that. It has to be a fight you started, that somebody won, in the last week.';
        }
        $won = $f['a_hp'] > 0;
        $left = $f['a_hp'] / max(1, $f['a_max']);
        $n = $f['turn'];
        return ['people' => [['u' => $userid], ['u' => $f['defender']]], 'where' => city_name($f['city']), 'at' => $f['ended'], 'data' => replay_fight_data($f),
            'titles' => $won ? array_values(array_filter(['{0} against {1}', $left < .2 ? '{0}, only just' : '', $n <= 3 ? '{1} did not last' : "{$n} rounds with {1}", '{1} should have stayed in'])) : ['{0} against {1}', '{0} picks the wrong fight', "{$n} rounds with {1}"]];
    },
    'recent' => function (int $userid): array {
        global $db;
        return array_map(fn (array $r): array => [(int)$r['id'], ($r['state'] === 'lost' ? 'You lost to ' : 'You beat ') . ($r['username'] ?? 'somebody'), (int)$r['ended']], $db->all("SELECT `f`.`id`, `f`.`state`, `f`.`ended`, `u`.`username` FROM `v4_fights` AS `f` LEFT JOIN `users` AS `u` ON `u`.`userid` = `f`.`defender` WHERE `f`.`attacker` = ? AND `f`.`state` IN ('done', 'lost') ORDER BY `f`.`id` DESC LIMIT 6", [$userid]));
    },
    'stage' => 'replay_stage_fight', 'poster' => [1.32, -192, -112],
    'tale' => fn (array $film): array => array_column($film['show']['blows'], 'say'),
]);

// ---------------------------------------------------------------- a big score

/** The score's blueprint with its colours on it, so that it can stand on any page and be painted. */
function replay_blueprint(string $job, array $show): string
{
    $ink = ['bp-grid' => "stroke='#1A3347'", 'bp-floor' => "fill='#17334A'", 'bp-no' => "fill='#132B3F'", 'bp-safe' => "fill='#1F4460'", 'bp-wall' => "stroke='#A9C4D8' stroke-width='3' stroke-linecap='square'", 'bp-thin' => "stroke='#4B6C86' stroke-width='1.2' stroke-dasharray='4 4'",
        'gap' => "stroke='#0F2233' stroke-width='5'", 'leaf' => "stroke='#A9C4D8' stroke-width='1.2'", 'lock' => "stroke='#E3B53A' stroke-width='3'", 'steel' => "stroke='#DCE7EE' stroke-width='2'", 'bolt' => "fill='#E3B53A' stroke='#0F2233'", 'go' => "fill='#4CC38A'", 'bp-crown' => "fill='#F2CF6B'", 'sees' => "fill='#EF6A62' opacity='.3'",
        'bp-desk' => "stroke='#A9C4D8' stroke-width='1.6'", 'bp-hole' => "stroke='#A9C4D8' stroke-width='1.6'", 'bp-name' => "fill='#DCE9F2' font-size='12.5' font-weight='600' font-family='Barlow,sans-serif'", 'bp-l' => "fill='#F2CF6B' font-weight='900'", 'bp-q' => "fill='#4B6C86' font-size='30' text-anchor='middle'",
        'part' => "stroke='#4CC38A' stroke-width='3'", 'bp-bag' => "fill='#C9A95A' font-size='10' font-weight='900' text-anchor='middle'", 'bp-cam' => "fill='#EF6A62'", 'bp-cam is-off' => "fill='#4B6C86'", 'bp-wheel' => "stroke='#F2CF6B' stroke-width='1.8'", 'bp-wheel is-open' => "stroke='#4CC38A' stroke-width='1.8'"];
    $svg = (string)preg_replace(["/^<svg[^>]*>/", '~</svg>$~', '~<defs>.*?</defs>~s'], '', score_blueprint($job, $show));
    $svg = (string)preg_replace_callback("/class='([^']+)'/", fn (array $m): string => ($ink[$m[1]] ?? '') === '' ? '' : ($m[1] === 'leaf' ? "class='leaf' " : '') . $ink[$m[1]], $svg);
    return "<g fill='none'>" . str_replace("<text y='5'>", "<text y='4' fill='#181204'>", $svg) . '</g>';
}

/** Where people stand in each room of a plan: room => [x, y, how wide]. */
function replay_spots(string $job): array
{
    $box = [];
    foreach (score_place($job)['map'] as $y => $row) {
        foreach (str_split($row) as $x => $r) {
            if ($r !== '.' && $r !== ' ') {
                $b = $box[$r] ?? [99, 99, 0, 0];
                $box[$r] = [min($b[0], $x), min($b[1], $y), max($b[2], $x + 1), max($b[3], $y + 1)];
            }
        }
    }
    return array_map(fn (array $b): array => [($b[0] + $b[2]) / 2 * MCC_SCORE_PX, $b[3] * MCC_SCORE_PX - 14, ($b[2] - $b[0]) * MCC_SCORE_PX], $box);
}

function replay_stage_score(array $film): string
{
    $s = $film['show'];
    $spots = replay_spots($s['job']);
    $mid = $s['film'][intdiv(count($s['film']), 2)];
    $tok = '';
    $here = [];
    foreach (['g' => $mid[4], 'm' => $mid[3]] as $sort => $all) {
        foreach ($all as $k => $x) {
            $room = $sort === 'g' ? $x[0] : ($x[0] === 'in' ? $x[1] : '');
            [$cx, $cy] = isset($spots[$room]) ? [$spots[$room][0] - 12 + 24 * ($here[$room] = ($here[$room] ?? -1) + 1), $spots[$room][1]] : [240, 300];
            $tok .= "<g class='tok' data-tok='{$sort}{$k}' transform='translate({$cx} {$cy})'" . (isset($spots[$room]) ? '' : " opacity='0'") . '>' . ($sort === 'g' ? "<path d='M0 -12L11 -3V6L0 12L-11 6V-3z' fill='#EF6A62' stroke='#0F2233' stroke-width='1.5'/>" : "<circle r='11' fill='#E3B53A' stroke='#0F2233' stroke-width='1.5'/>")
                . replay_words(0, 5, 14, '#181204', $sort === 'g' ? chr(65 + (int)$k) : (string)$k, " text-anchor='middle'") . '</g>';
        }
    }
    $crew = '';
    $y = 318;
    foreach ($s['crew'] as $k => $n) {
        $crew .= "<circle cx='944' cy='" . ($y - 8) . "' r='13' fill='#E3B53A'/>" . replay_words(944, $y - 2, 17, '#181204', (string)$k, " text-anchor='middle'") . "<text x='968' y='{$y}' font-size='22' font-weight='600' font-family='Barlow,sans-serif' fill='#F1EDE2'>" . htmlspecialchars(replay_named($film['cast'][$n] ?? ['name' => 'somebody', 'real' => false]), ENT_QUOTES | ENT_XML1, 'UTF-8') . "</text><g class='sacks' data-man='{$k}'></g>";
        $y += 40;
    }
    $m = 23 * 60 + $mid[0] * 15;
    return "<path d='M0 0H1200V630H0z' fill='#0B1824'/><path d='M34 34H888V572H34z' fill='#0F2233'/><path d='M34 34H888V572H34z' fill='none' stroke='#2A4A62' stroke-width='2'/><g class='plan' transform='translate(51 48) scale(1.708)'>" . replay_blueprint($s['job'], ['cams' => true]) . "<g class='toks'>{$tok}</g></g>"
        . "<g class='clock'>" . replay_words(928, 118, 104, '#F1EDE2', sprintf('%d:%02d', intdiv($m, 60) % 24, $m % 60), " class='time'") . "</g><path d='M930 178H1160V194H930z' fill='#1F4460'/><rect class='noise' x='930' y='178' width='" . round(2.3 * $mid[1]) . "' height='16' fill='" . ($mid[1] >= 60 ? '#EF6A62' : '#E3B53A') . "'/><text x='930' y='166' font-size='20' font-weight='600' font-family='Barlow,sans-serif' fill='#A9C4D8' class='heard'>How much they can hear</text><path d='M930 238H1160V254H930z' fill='#1F4460'/><rect class='safe' x='930' y='238' width='" . round(230 * $mid[2]) . "' height='16' fill='#4CC38A'/><text x='930' y='226' font-size='20' font-weight='600' font-family='Barlow,sans-serif' fill='#A9C4D8'>The safe</text>{$crew}";
}

replay_offer('score', [
    'name' => 'A big score',
    'take' => function (int $userid, int $ref): array|string {
        $s = score_load($ref);
        if ($s === null || $s['state'] !== 'done' || !isset(score_players($s)[$userid])) {
            return 'There is no film of that. It has to be a score you were on, once the money has been shared out.';
        }
        $n = $s['night'];
        if (empty($n['film'])) {
            return 'Nobody was filming in those days. The next one will do.';
        }
        $p = score_place($s['job']);
        $crew = $s['crew'];
        uasort($crew, fn (array $a, array $b): int => ($b['userid'] === $userid) <=> ($a['userid'] === $userid));
        $people = $names = $who = [];
        foreach ($crew as $slot => $m) {
            $who[$slot] = count($people);
            $then = (string)($n['men'][$slot]['name'] ?? '');                       // the log was written with the names of that night, whatever they are called now
            $names[$then !== '' ? $then : $m['name']] ??= '{' . count($people) . '}';
            $people[] = $m['userid'] > 0 ? ['u' => $m['userid'], 'was' => array_filter([$then])] : ['name' => $m['name']];
        }
        uksort($names, fn (string $a, string $b): int => strlen($b) <=> strlen($a));
        $swap = '/(?<![A-Za-z0-9_])(' . implode('|', array_map(fn (string|int $x): string => preg_quote((string)$x, '/'), array_keys($names))) . ')(?![A-Za-z0-9_])/';
        $lines = [];
        foreach ($n['log'] as $l) {
            $text = (string)preg_replace_callback($swap, fn (array $m): string => $names[$m[1]], (string)$l[1]);
            $lines[] = [(int)$l[0], mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1'), (string)$l[2]];
        }
        ksort($who);
        $r = $s['result'];
        $safe = max(1, $p['vault']['work']);
        $film = array_map(fn (array $f): array => [$f[0], $f[1], min(1, round($f[2] / $safe, 2)), $f[3], $f[4]], $n['film']);
        $with = count($people);
        return ['people' => $people, 'where' => $p['name'], 'at' => $s['ended'], 'data' => ['job' => $s['job'], 'crew' => $who, 'film' => $film, 'lines' => $lines, 'end' => MCC_SCORE_GRADES[$r['grade']], 'spots' => replay_spots($s['job'])],
            'titles' => array_values(array_filter([ucfirst($p['name']) . ', by night', $with > 1 ? "{$with} of them, and {$p['name']}" : "{0}, alone, at {$p['name']}", (int)$r['grade'] >= 4 ? 'Nobody heard a thing' : ((int)$r['grade'] <= 2 ? 'The plan was good' : 'The bells came late')]))];
    },
    'recent' => function (int $userid): array {
        global $db;
        return array_map(fn (array $r): array => [(int)$r['id'], score_place($r['job'])['name'], (int)$r['ended']], $db->all("SELECT `s`.`id`, `s`.`job`, `s`.`ended` FROM `v4_scores` AS `s` INNER JOIN `v4_score_crew` AS `c` ON `c`.`score` = `s`.`id` AND `c`.`userid` = ? WHERE `s`.`state` = 'done' AND `s`.`night` LIKE '%\"film\"%' ORDER BY `s`.`id` DESC LIMIT 4", [$userid]));
    },
    'stage' => 'replay_stage_score', 'poster' => [.81, 22, 0],
    'tale' => fn (array $film): array => array_column($film['show']['lines'], 1),
]);

// ---------------------------------------------------------------- a race

/** A course as a small map with its colours on it. */
function replay_map(array $course): string
{
    $t = motors_track($course);
    $o = "<path d='M0 0H640V320H0z' fill='#101013' opacity='.82'/><path d='{$t['line']}' fill='none' stroke='#3A3A41' stroke-width='22' stroke-linejoin='round'/><path class='line' d='{$t['line']}' fill='none' stroke='#A39E92' stroke-width='6' stroke-linejoin='round'/>";
    return $o . "<circle cx='" . round($t['ends'][5][0]) . "' cy='" . round($t['ends'][5][1]) . "' r='15' fill='#F1EDE2'/><circle cx='" . round($t['ends'][5][0]) . "' cy='" . round($t['ends'][5][1]) . "' r='7' fill='#17171A'/>";
}

function replay_stage_race(array $film): string
{
    $s = $film['show'];
    $seed = replay_seed($film);
    [$far, $w1] = replay_row($seed + 1, 330, 60, 210, 24, 1200);
    [$near, $w2] = replay_row($seed + 2, 372, 90, 230, 40, 1600);
    $twice = fn (string $class, string $in, int $w): string => "<g class='{$class}' data-w='{$w}'>{$in}<g transform='translate({$w} 0)'>{$in}</g></g>";
    $lamps = '';
    for ($x = 0; $x < 1600; $x += 400) {
        $lamps .= "<path d='M" . ($x + 90) . ' 396V196q0 -18 18 -18h34v10h-32q-8 0 -8 10v198z\' fill=\'#08090C\'/><path d=\'M' . ($x + 126) . " 188h26l70 208h-170z' fill='#F2CF6B' opacity='.09'/><path d='M" . ($x + 124) . " 188h30l-5 8h-20z' fill='#FFE9A8'/>";
    }
    $dash = '';
    for ($x = 0; $x < 1200; $x += 150) {
        $dash .= "M{$x} 494h84v7h-84z";
    }
    $n = count($s['rows']);
    $tot = array_map(fn (array $r): int => array_sum($r[0]), $s['rows']);
    $first = min($tot);
    $cars = '';
    $lane = replay_lanes($n);
    $back = array_keys($lane);
    usort($back, fn (int $a, int $b): int => $lane[$a][0] <=> $lane[$b][0]);
    foreach ($back as $i) {
        $x = 640 - 640 * (1 - exp(-12 * ($tot[$i] - $first) / max(1, $first)));
        [$y, $z] = $lane[$i];
        $car = (string)preg_replace(["/<svg[^>]*>/", '~</svg>~'], '', motors_car_svg($s['cars'][$i]));
        $cars .= "<g class='car' data-car='{$i}' transform='translate(" . round($x) . " {$y}) scale({$z})'><path d='M214 54L520 26V96z' fill='#F6E7B0' opacity='.13'/><g class='bob'>{$car}</g>" . replay_words(104, -8, 24, $i === 0 ? '#F2CF6B' : '#F1EDE2', replay_named($film['cast'][$i]), " text-anchor='middle'") . '</g>';
    }
    $rain = '';
    if ($s['rain']) {
        $r = art_random($seed);
        for ($i = 0; $i < 90; $i++) {
            $rain .= 'M' . $r(-20, 1220) . ' ' . $r(-10, 610) . 'l-7 26';
        }
        $rain = "<path class='rain' d='{$rain}' stroke='#A9C4D8' stroke-width='2' opacity='.35'/>";
    }
    $course = motors_courses($s['day'])[$s['no']];
    $end = motors_track($course)['ends'][5];
    $dots = '';
    foreach (array_reverse(array_keys($s['rows'])) as $i) {
        $dots .= "<circle class='dot' data-dot='{$i}' cx='" . round($end[0]) . "' cy='" . round($end[1]) . "' r='" . ($i === 0 ? 17 : 13) . "' fill='" . ($i === 0 ? '#E3B53A' : '#B9B4A8') . "' stroke='#101013' stroke-width='4'/>";
    }
    $check = '';
    for ($k = 0; $k < 12; $k++) {
        $check .= 'M' . ($k % 2 ? 0 : 16) . ' ' . (404 + $k * 16) . 'h16v16h-16z';
    }
    return "<path d='M0 0H1200V630H0z' fill='#0B0F1A'/><path d='M0 150H1200V400H0z' fill='#161B29'/><path d='M0 270H1200V400H0z' fill='#33303A'/><circle cx='860' cy='96' r='38' fill='#E9E3CF'" . ($s['rain'] ? " opacity='.25'" : '') . "/><circle cx='876' cy='86' r='35' fill='#0B0F1A'/>"
        . "<g class='tilt'>" . $twice('far', "<path d='{$far}' fill='#10131D'/><path d='{$w1}' fill='#D9A93F' opacity='.55'/>", 1200) . $twice('near', "<path d='{$near}' fill='#090A0F'/><path d='{$w2}' fill='#F2C14E' opacity='.85'/>", 1600)
        . "<path d='M-80 370H1280V398H-80z' fill='#2A2A30'/><path d='M-80 398H1280V720H-80z' fill='" . ($s['rain'] ? '#14161C' : '#17171B') . "'/>" . $twice('dash', "<path d='{$dash}' fill='#8B867A' opacity='.7'/>", 1200) . $twice('lamps', $lamps, 1600)
        . "<g class='finish' transform='translate(1010 0)'><path d='{$check}' fill='#F1EDE2'/><path d='M4 398V150h8v248z' fill='#08090C'/><path d='M12 150h96v56h-96z' fill='#E3B53A'/>" . replay_words(60, 190, 32, '#181204', 'FINISH', " text-anchor='middle'") . "</g>{$cars}</g>{$rain}"
        . "<g class='map' transform='translate(904 22) scale(.43)'>" . replay_map($course) . "{$dots}</g>" . replay_words(40, 88, 76, '#F1EDE2', sprintf('%d:%04.1f', intdiv($first, 6000), ($first % 6000) / 100), " class='time'") . "<text class='road' x='42' y='122' font-size='24' font-weight='600' font-family='Barlow,sans-serif' fill='#C9C3B4'>" . MCC_MOTORS_ROADS[$course['roads'][4]][0] . '</text>';
}

/** How far down each car runs and how big it is, nearest last: the first of the entrants is always nearest. */
function replay_lanes(int $n): array
{
    $all = $n <= 2 ? [[478, 1.3], [404, 1.12]] : [[506, 1.3], [336, .98], [386, 1.08], [442, 1.18], [350, 1]];
    return array_slice($all, 0, $n);
}

/** Two races look the same in here: against the regulars, and against another player. $rows are motors_keep()'s, the maker's first. */
function replay_race_data(array $course, array $rows, bool $rain): array
{
    $r = art_random($course['seed'] + 31);
    $models = array_keys(array_filter(MCC_MOTORS_MODELS, fn (array $m): bool => abs($m[1] - (int)$course['grade'] * 1.6) < 1.8));
    $cars = array_map(fn (array $d): array => (is_array($d[5] ?? null) && isset(MCC_MOTORS_MODELS[$d[5]['model'] ?? '']) ? $d[5] : []) + ['model' => $models[$r(0, count($models) - 1)], 'paint' => array_keys(MCC_MOTORS_PAINTS)[$r(0, 9)], 'trim' => 'plain', 'tyres' => 'stock', 'cond' => 88], $rows);
    foreach ($cars as $i => $c) {
        $cars[$i] = ['cond' => max(56, (int)$c['cond'])] + array_diff_key($c, ['id' => 1]);
    }
    return ['day' => $course['day'], 'no' => $course['no'], 'rain' => $rain, 'roads' => array_map(fn (string $x): string => MCC_MOTORS_ROADS[$x][0], $course['roads']), 'share' => motors_track($course)['share'], 'par' => array_values($course['par']), 'cut' => $course['cut_at'], 'cars' => $cars,
        'rows' => array_map(fn (array $d): array => [$d[1], $d[2], $d[3]], $rows), 'lines' => $lines = replay_race_lines($course, $rows), 'end' => rtrim($lines[5], '.')];
}

/** What there is to say as the leader comes to each road, and at the end: one line for each of six. */
function replay_race_lines(array $course, array $rows): array
{
    $sum = array_fill(0, count($rows), 0);
    $out = [];
    $was = -1;
    for ($i = 0; $i < 5; $i++) {
        foreach ($rows as $k => $d) {
            $sum[$k] += $d[1][$i];
        }
        $lead = (int)array_search(min($sum), $sum, true);
        $road = MCC_MOTORS_ROADS[$course['roads'][$i]][0];
        $line = $was === -1 ? "{{$lead}} gets away best." : ($lead === $was ? ['{%d} still in front.', '{%d} gives nothing away.', 'Nobody finds a way round {%d}.'][$i % 3] : ['{%d} goes through.', 'Now it is {%d}.', '{%d} finds a gap and takes it.'][$i % 3]);
        foreach ($rows as $k => $d) {
            if ($i === $course['cut_at'] && $d[2] !== '') {
                $line = "{{$k}} turns off for the shortcut. " . ($d[2] === 'made' ? 'It is open.' : 'It is not open.');
            }
        }
        $out[] = "{$road}. " . str_replace('%d', (string)$lead, $line);
        $was = $lead;
    }
    $all = $sum;
    sort($all);
    $out[] = $all[0] === $all[1] ? 'A dead heat.' : "{{$was}}, by " . number_format(($all[1] - $all[0]) / 100, 2) . ' seconds.';
    return $out;
}

function replay_race_tale(array $film): array
{
    $rows = [];
    foreach ($film['show']['rows'] as $i => $r) {
        $rows[] = [array_sum($r[0]), replay_named($film['cast'][$i])];
    }
    sort($rows);
    return [...$film['show']['lines'], ...array_map(fn (array $r, int $i): string => ($i + 1) . '. ' . $r[1] . ', ' . sprintf('%d:%05.2f', intdiv($r[0], 6000), ($r[0] % 6000) / 100), $rows, array_keys($rows))];
}

function replay_race_titles(array $course, array $rows, int $i = 0): array
{
    $tot = array_map(fn (array $d): int => array_sum($d[1]), $rows);
    $place = 1 + count(array_filter($tot, fn (int $t): bool => $t < $tot[$i]));
    sort($tot);
    $by = number_format(($tot[1] - $tot[0]) / 100, 2);
    return $place === 1 ? ["{0} takes {$course['name']}", "{$course['name']}, by {$by} seconds", 'Nothing in the mirror'] : ["{0} at {$course['name']}", "{$by} seconds in it", 'The car was fine. Ask the driver'];
}

replay_offer('race', [
    'name' => 'A street race',
    'take' => function (int $userid, int $ref): array|string {
        global $db;
        $r = $db->row('SELECT * FROM `v4_motor_races` WHERE `id` = ? AND `userid` = ?', [$ref, $userid]);
        $run = $r === null ? null : json_decode($r['run'], true);
        $course = $run === null ? null : (motors_courses($run['day'])[$run['no']] ?? null);
        if ($course === null || count($run['rows'] ?? []) < 2) {
            return 'There is no film of that. It has to be a race you drove in.';
        }
        $rows = $run['rows'];
        usort($rows, fn (array $a, array $b): int => $b[4] <=> $a[4]);
        return ['people' => array_map(fn (array $d): array => $d[4] ? ['u' => $userid] : (($d[6] ?? 0) > 0 ? ['u' => (int)$d[6]] : ['name' => $d[0]]), $rows), 'where' => $course['name'], 'at' => (int)$r['at'], 'data' => replay_race_data($course, $rows, (bool)$course['rain']), 'titles' => replay_race_titles($course, $rows)];
    },
    'recent' => function (int $userid): array {
        global $db;
        return array_map(fn (array $r): array => [(int)$r['id'], (motors_courses($r['day'])[(int)$r['course']]['name'] ?? 'A race') . ', ' . motors_nth((int)$r['place']), (int)$r['at']], $db->all('SELECT `id`, `day`, `course`, `place`, `at` FROM `v4_motor_races` WHERE `userid` = ? ORDER BY `id` DESC LIMIT 4', [$userid]));
    },
    'stage' => 'replay_stage_race', 'poster' => [1, 0, -148], 'tale' => 'replay_race_tale', 'film' => 'race',
]);
replay_offer('duel', [
    'name' => 'A race between two',
    'take' => function (int $userid, int $ref): array|string {
        global $db;
        $r = $db->row("SELECT * FROM `v4_motor_duels` WHERE `id` = ? AND `status` = 'done' AND (`from_user` = ? OR `to_user` = ?)", [$ref, $userid, $userid]);
        $run = $r === null ? null : json_decode((string)$r['run'], true);
        $course = $run === null ? null : (motors_courses($run['day'])[$run['no']] ?? null);
        if ($course === null || count($run['rows'] ?? []) !== 2) {
            return 'There is no film of that. It has to be a race you drove in.';
        }
        $rows = $run['rows'];                        // whoever took the challenge is first
        $people = [['u' => (int)$r['to_user']], ['u' => (int)$r['from_user']]];
        if ((int)$r['from_user'] === $userid) {
            $rows = array_reverse($rows);
            $people = array_reverse($people);
        }
        return ['people' => $people, 'where' => $course['name'], 'at' => (int)$r['closed'], 'data' => replay_race_data($course, $rows, (bool)$course['rain']), 'titles' => ['{0} against {1}', ...replay_race_titles($course, $rows)]];
    },
    'recent' => function (int $userid): array {
        global $db;
        return array_map(fn (array $r): array => [(int)$r['id'], (motors_courses($r['day'])[(int)$r['course']]['name'] ?? 'A race') . ', against ' . ($r['username'] ?? 'somebody'), (int)$r['closed']],
            $db->all("SELECT `d`.`id`, `d`.`day`, `d`.`course`, `d`.`closed`, `u`.`username` FROM `v4_motor_duels` AS `d` LEFT JOIN `users` AS `u` ON `u`.`userid` = IF(`d`.`from_user` = ?, `d`.`to_user`, `d`.`from_user`) WHERE (`d`.`from_user` = ? OR `d`.`to_user` = ?) AND `d`.`status` = 'done' ORDER BY `d`.`id` DESC LIMIT 4", [$userid, $userid, $userid]));
    },
    'stage' => 'replay_stage_race', 'poster' => [1, 0, -148], 'tale' => 'replay_race_tale', 'film' => 'race',
]);

// ---------------------------------------------------------------- anything else: words over the city

function replay_stage_reel(array $film): string
{
    $seed = replay_seed($film);
    [$far, $w1] = replay_row($seed + 1, 520, 140, 330, 26, 1500);
    [$near, $w2] = replay_row($seed + 2, 640, 120, 280, 44, 1500);
    $o = "<path d='M0 0H1200V630H0z' fill='#0B0F1A'/><path d='M0 190H1200V630H0z' fill='#171B29'/><path d='M0 330H1200V630H0z' fill='#33303A'/><path d='M0 430H1200V630H0z' fill='#6B4A32'/><circle cx='880' cy='130' r='46' fill='#E9E3CF'/><circle cx='900' cy='118' r='42' fill='#0B0F1A'/><g class='far'><path d='{$far}' fill='#171A25'/><path d='{$w1}' fill='#D9A93F' opacity='.5'/></g><g class='near'><path d='{$near}' fill='#090A0F'/><path d='{$w2}' fill='#F2C14E' opacity='.85'/></g><path d='M0 556H1200V630H0z' fill='#0D0D10'/>";
    foreach (array_slice($film['cast'], 0, 2) as $i => $c) {
        $o .= "<g class='f{$i}' transform='" . ($i ? 'translate(900 230) scale(-1.8 1.8)' : 'translate(300 230) scale(1.8)') . "'>" . replay_man($c['look'], '', 'stand', 'man') . '</g>';
    }
    return $o;
}

// ---------------------------------------------------------------- the picture house

/** The film with its controls, for replay.php. Without a script: the picture, and under it the story in words. */
function replay_player(array $film): string
{
    $k = replay_kind((string)$film['kind']) ?? [];
    $ascii = fn (string $s): string => mb_encode_numericentity($s, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8');
    $cast = implode('', array_map(fn (array $c): string => '<li>' . replay_html(replay_named($c)) . '</li>', array_slice($film['cast'], 0, 6)));
    $tale = implode('', array_map(fn (string $s): string => '<li>' . replay_html($s) . '</li>', isset($k['tale']) ? ($k['tale'])($film) : array_column($film['show']['shots'] ?? [], 'say')));
    return "<section class='cinema f-" . e((string)($k['film'] ?? $film['kind'])) . "' data-film='" . e((string)json_encode(['kind' => $k['film'] ?? $film['kind'], 'show' => $film['show']])) . "'><div class='screen'>" . $ascii(replay_stage($film))
        . "<div class='card'><h1>" . replay_html($film['title']) . '</h1><p>' . replay_html(replay_line($film)) . "</p><ul class='cast' aria-label='With'>{$cast}</ul></div><button type='button' class='go' hidden aria-label='Play the film'><svg viewBox='0 0 24 24' width='38' height='38' aria-hidden='true'><path d='M7 4l13 8-13 8z' fill='currentColor'/></svg></button>
<div class='fin' hidden><h2>" . replay_html($film['show']['end'] ?? 'The end') . "</h2><div><a class='btn cta' href='register.php'>Create a free account</a><button type='button' class='btn ghost again'>Watch again</button></div></div></div>
<p class='say'></p><div class='deck' hidden><button type='button' class='toggle' aria-label='Play'><svg viewBox='0 0 24 24' width='24' height='24' aria-hidden='true'><path class='i-play' d='M7 4l13 8-13 8z' fill='currentColor'/><path class='i-pause' d='M6 4h4v16H6zM14 4h4v16h-4z' fill='currentColor'/></svg></button>
<div class='reel'><span class='ticks' aria-hidden='true'></span><input type='range' min='0' max='1000' value='0' step='1' aria-label='Where in the film' /></div><output>0:00</output><button type='button' class='wide' aria-label='Fill the screen'><svg viewBox='0 0 24 24' width='22' height='22' aria-hidden='true'><path d='M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5' fill='none' stroke='currentColor' stroke-width='2'/></svg></button></div></section>"
        . ($tale === '' ? '' : "<details class='tale'><summary>Read it instead</summary><ol>{$tale}</ol></details>");
}
