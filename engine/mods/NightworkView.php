<?php
declare(strict_types=1);

/**
 * LMCodes: what nightwork.php shows. The page keeps to four rooms: the work, hiring somebody, the names, and your own back.
 * Nothing here decides anything; the rules are in Nightwork.php and NightworkWall.php.
 */

/** The people of the city's own contracts look the same every time. */
function nw_figure_look(int $figure): array
{
    $want = str_contains('Lottie Brand Ina Farrow Hettie Cole Maud Tilling Vera Lisle Nettie Shaw', MCC_NW_FIGURES[$figure][0]);
    for ($n = 7000 + $figure * 40; ; $n++) {                       // the first face in their forty that suits the name
        $p = person_from($n);
        if ((str_contains((string)($p['paint'] ?? 'none'), 'none') ? isset(MCC_CLOTHES[$p['wear']['coat'] ?? '']) && !str_contains($p['wear']['coat'], 'dress') && !str_contains($p['wear']['coat'], 'gown') && in_array($p['hair'], ['slick', 'side', 'pomp', 'quiff', 'receding', 'crop', 'shag', 'curls', 'bald', 'shaved', 'fringe'], true) : false) !== $want
            && ($want ? in_array($p['hair'], ['waves', 'bob', 'veil', 'long', 'ripple', 'rolls', 'bun', 'tail', 'braid', 'cloud', 'afro', 'braids'], true) : true)) {
            return $p;
        }
    }
}

/** Colours for fight_drawn() from a look that belongs to nobody in the database. */
function nw_colours(array $p): array
{
    $hat = clothes_piece($p['wear']['hat'] ?? '');
    $coat = clothes_piece($p['wear']['coat'] ?? 'braces') ?? clothes_piece('braces');
    $c = px_mix($coat['col'][0], '#FFFFFF', .07);
    $long = in_array($p['hair'], ['locs', 'waves', 'bob', 'veil', 'long', 'ripple', 'cloud', 'rolls', 'tail', 'braid', 'braids', 'afro'], true);
    return ['band' => $hat['col'][1] ?? '#D4AF37', 'skin' => MCC_PERSON_SKIN[$p['skin']], 'hair' => MCC_PERSON_TINT[$p['tint']], 'coat' => $c, 'dark' => px_mix($c, MCC_INK, .4), 'hat' => $hat['col'][0] ?? '#141416', 'kind' => $hat === null ? ($long ? 3 : 4) : 0];
}

/** Whoever goes by a working name, as everybody else sees them: a coat, a collar, a brim. */
const MCC_NW_MASKED = ['band' => '#6D1F24', 'skin' => '#5A4A40', 'hair' => '#121216', 'coat' => '#1D2029', 'dark' => '#121419', 'hat' => '#101218', 'kind' => 0];

/** Who a contract is on: ['name' (safe HTML), 'plain', 'line', 'pic', 'href']. $u is their row of `users`, for a player. */
function nw_target(array $j, ?array $u): array
{
    if ($j['target'] > 0) {
        $n = (string)($u['username'] ?? 'Somebody who left town');
        return ['name' => e($n), 'plain' => $n, 'line' => 'Level ' . (int)($u['level'] ?? 1) . ', in ' . e(city_name($j['city'])) . '.', 'pic' => art_face_img($j['target'], 96), 'href' => "viewuser.php?u={$j['target']}"];
    }
    [$n, $does, $why] = MCC_NW_FIGURES[$j['figure']];
    return ['name' => e($n), 'plain' => $n, 'line' => ucfirst($does) . '. ' . e($why), 'pic' => person_svg(nw_figure_look($j['figure']), "nw{$j['figure']}"), 'href' => ''];
}

function nw_until(int $at): string
{
    return gang_clock($at);
}

function nw_tabs(string $view, bool $danger): string
{
    $o = '';
    foreach (['' => 'The work', 'hire' => 'Hire', 'names' => 'The names', 'me' => 'Behind you'] as $k => $name) {
        $o .= "<a href='nightwork.php" . ($k === '' ? '' : "?v={$k}") . "'" . ($view === $k ? " aria-current='page' class='on'" : '') . '>' . $name . ($k === 'me' && $danger ? " <b class='nw-dot'>somebody is there</b>" : '') . '</a>';
    }
    return "<nav class='tabs' aria-label='Night work'>{$o}</nav>";
}

// ---------------------------------------------------------------- a name to go by

function nw_name_form(int $userid, int $deal): string
{
    $names = nw_deal($userid, $deal);
    if (!$names) {
        $names = nw_deal($userid, $deal + 1);
    }
    $cards = $marks = $pick = '';
    foreach (MCC_NW_CARDS as $i => [$n, $paper, , , $motif]) {
        $cards .= "<label title='{$n}'><input type='radio' name='card' value='{$i}'" . ($i === 0 ? ' checked' : '') . " /><svg viewBox='0 0 300 180' aria-hidden='true'><path d='M0 0h300v180H0z' fill='{$paper}'/>{$motif}</svg><span class='sr'>{$n}</span></label>";
    }
    foreach (MCC_NW_MARKS as $i => [$n]) {
        $marks .= "<label><input type='radio' name='mark' value='{$i}'" . ($i === 0 ? ' checked' : '') . ' />' . nw_mark($i) . '<span>' . ucfirst($n) . '</span></label>';
    }
    foreach ($names as $i => $n) {
        $pick .= "<label><input type='radio' name='name' value='" . e($n) . "'" . ($i === 0 ? ' checked' : '') . ' /><span>' . e($n) . '</span></label>';
    }
    $all = [];
    foreach (MCC_NW_CARDS as $i => $_) {
        $all[] = nw_card('~a ~b', $i, 0);
    }
    return "<div class='nw-make' data-cards='" . e((string)json_encode($all)) . "'><div class='nw-made'>" . nw_card($names[0] ?? 'Old Moth', 0, 0) . "<p>This is all anybody will know of you.</p></div>"
        . talk_form('nightwork.php', "<fieldset><legend>What they call you</legend><div class='nw-pick'>{$pick}</div><a class='nw-again' href='nightwork.php?deal=" . ($deal + 1) . "'>None of those</a></fieldset>
<fieldset><legend>Your card</legend><div class='nw-cards'>{$cards}</div></fieldset><fieldset><legend>What you leave behind</legend><div class='nw-marks'>{$marks}</div></fieldset><button type='submit' class='big'>Go by that name</button>", ['do' => 'name', 'deal' => $deal])
        . '</div>';
}

// ---------------------------------------------------------------- a job

/** Six parts of town by four parts of the day, as the windows of one house. The ones that have been watched are lit by what was seen. */
function nw_house(array $j): string
{
    $turn = $j['truth']['turn'] ?? 0;
    $seen = [];
    $place = $hour = null;
    foreach ($j['study']['w'] as [$s, $t, $r, $when]) {
        $seen[$s][$t] = $when === $turn ? $r : -1;
        if ($when === $turn) {
            $place = ($r & 1) ? $s : $place;
            $hour = ($r & 2) ? $t : $hour;
        }
    }
    $left = $place !== null && $hour !== null ? 0 : MCC_NW_WATCHES - count($j['study']['w']);          // nothing more to learn
    $rows = '';
    foreach (array_values(MCC_NW_SPOTS) as $s => $spot) {
        $cells = '';
        foreach (MCC_NW_HOURS as $t => $part) {
            $r = $seen[$s][$t] ?? null;
            [$class, $word] = match ($r) { null => ['', ''], -1 => ['old', 'They have changed their ways since'], 0 => ['no', 'Nobody'], 1 => ['half', 'Right place'], 2 => ['half', 'Right hour'], default => ['yes', 'There they are'] };
            $cells .= $r === null && $left > 0
                ? "<td><button type='submit' name='at' value='{$s}-{$t}' aria-label='Watch {$spot}, {$part}'><i></i></button></td>"
                : "<td class='{$class}'><span>" . ($word === '' ? '<i></i>' : $word) . '</span></td>';
        }
        $rows .= "<tr" . ($place === $s ? " class='on'" : '') . "><th scope='row'>" . ucfirst($spot) . "</th>{$cells}</tr>";
    }
    $heads = '';
    foreach (MCC_NW_HOURS as $t => $part) {
        $heads .= "<th scope='col'" . ($hour === $t ? " class='on'" : '') . '>' . ucfirst($part) . '</th>';
    }
    return "<table class='nw-house'><thead><tr><td></td>{$heads}</tr></thead><tbody>{$rows}</tbody></table>";
}

function nw_job_view(array $j, array $ir, array $t): string
{
    $id = $j['id'];
    $known = nw_known($j);
    $left = MCC_NW_WATCHES - count($j['study']['w']);
    $energy = max(1, (int)ceil((int)$ir['maxenergy'] * MCC_NW_WATCH_ENERGY / 100));
    $here = (int)$ir['location'] === $j['city'];
    $facts = '';
    foreach (MCC_NW_FACTS as $k => [$yes, $no]) {
        $facts .= '<li>' . ($j['study']['facts'] ? (!empty($j['truth'][$k]) ? $yes : $no) : '<span class="nw-blank">' . ['guard' => 'Who walks with them', 'dog' => 'What barks', 'car' => 'How they get home'][$k] . '?</span>') . '</li>';
    }
    $ways = '';
    $first = true;
    foreach (MCC_NW_WAYS as $k => [$name, $line]) {
        $s = nw_suits($k, $j['truth']);
        $say = !$j['study']['facts'] ? '' : [-1 => "<em class='bad'>Bad for this one</em>", 0 => '<em>It could work</em>', 1 => "<em class='good'>Good for this one</em>"][$s];
        $ways .= "<label><input type='radio' name='way' value='{$k}'" . ($first ? ' checked' : '') . " />" . nw_way_art($k) . "<span><b>{$name}</b><small>{$line}</small>{$say}</span></label>";
        $first = false;
    }
    $wait = $j['ready_at'] > time();
    $o = "<section class='nw-file'><div class='nw-face'>{$t['pic']}</div><div><h4>" . ($t['href'] === '' ? $t['name'] : "<a href='{$t['href']}'>{$t['name']}</a>") . "</h4><p>{$t['line']}</p><p class='nw-pay'><b>" . money_formatter($j['price']) . '</b> when it is done. You have ' . nw_until($j['until']) . '.</p></div></section>';
    if (!$here) {
        $o .= "<p class='nw-far'>" . ui_icon('alert', 20) . '<span>They are in ' . e(city_name($j['city'])) . ". You are not. <a href='monorail.php'>Get on a train</a></span></p>";
    }
    $o .= "<section class='nw-step'><h4>Find out when and where</h4><p>" . ($known === 2 ? 'You know where, and you know when. They will not see you coming.' : 'Pick a window and stand under it. ' . ($left > 0 ? "You can risk {$left} more, at {$energy} energy each" . ($left <= 3 ? '. From here on somebody may notice your coat.' : '.') : 'Any more and they will know your coat.')) . '</p>'
        . talk_form('nightwork.php', nw_house($j), ['do' => 'watch', 'job' => $id], 'nw-watch') . '</section>'
        . "<section class='nw-step nw-two'><div><h4>What goes about with them</h4><ul class='nw-facts'>{$facts}</ul>" . ($j['study']['facts'] ? '' : talk_form('nightwork.php', "<button type='submit' class='ghost'>Buy the barmaid a drink, " . money_formatter(nw_price((int)$ir['level'], .3)) . '</button>', ['do' => 'ask', 'job' => $id])) . '</div>'
        . "<div><h4>How you will go about it</h4>" . talk_form('nightwork.php', "<div class='nw-ways'>{$ways}</div>" . ($wait ? "<p class='nw-far'>" . ui_icon('clock', 20) . '<span>They have been warned that somebody is about, and they are watching the door. You can go in ' . nw_until($j['ready_at']) . '.</span></p>'
            : "<button type='submit' class='big'>Do it</button> <small class='nw-cost'>" . max(1, (int)ceil((int)$ir['maxenergy'] * MCC_NW_STRIKE_ENERGY / 100)) . ' energy</small>'), ['do' => 'strike', 'job' => $id]) . '</div></section>'
        . talk_form('nightwork.php', "<button type='submit' class='ghost'>Hand the envelope back</button> <small>It costs your name some of its weight.</small>", ['do' => 'drop', 'job' => $id], 'nw-drop');
    return $o;
}

/** The four ways as four small pictures. */
function nw_way_art(string $way): string
{
    $in = ['close' => "<path d='M0 0h84v84H0z' fill='#1A1715'/><path d='M22 10h40v74H22z' fill='#3A2F1B'/><path d='M28 16h28v68H28z' fill='#C98F3D'/><path d='M46 84V44q0 -4 4 -5v-6h-3l2 -8h14l2 8h-3v6q7 1 7 7v38z' fill='#0A0A0C'/>",
        'roof' => "<path d='M0 0h84v84H0z' fill='#151B2A'/><circle cx='62' cy='22' r='12' fill='#C9D3E2'/><path d='M0 46h46v38H0z' fill='#0A0A0C'/><path d='M14 46q2 -14 12 -14l2 -7h9l1 7q8 1 10 14z' fill='#050506'/><path d='M46 54h12M46 66h12M46 78h12M52 46v38' stroke='#4B5468' stroke-width='3'/>",
        'friend' => "<path d='M0 0h84v84H0z' fill='#2A1D16'/><path d='M8 12h30v72H8z' fill='#6A4A2C'/><circle cx='32' cy='50' r='3' fill='#E3B53A'/><path d='M46 84V48q2 -7 10 -8v-6h-6l2 -5h20l2 5h-6v6q8 1 10 8v36z' fill='#0A0A0C'/><path d='M40 60h12v14H40z' fill='#A33A35'/>",
        'road' => "<path d='M0 0h84v84H0z' fill='#14181D'/><path d='M0 62h84v22H0z' fill='#24262B'/><path d='M8 62V50q2 -5 12 -6l8 -12h26l10 12q12 1 13 7v11z' fill='#050506'/><path d='M31 36h10v8H26zM44 36h9l6 8H44z' fill='#4B5468'/><circle cx='22' cy='63' r='8' fill='#050506'/><circle cx='64' cy='63' r='8' fill='#050506'/><circle cx='22' cy='63' r='3' fill='#6D6F78'/><circle cx='64' cy='63' r='3' fill='#6D6F78'/>"][$way];
    return "<svg viewBox='0 0 84 84' aria-hidden='true'>{$in}</svg>";
}

// ---------------------------------------------------------------- the bout

function nw_bout_view(array $j, array $name, array $t, bool $played): string
{
    $f = $j['bout'];
    $on = $j['state'] === 'bout';
    $you = nw_colours_of($j);
    $slot = $f['slot'] !== '' ? $f['slot'] : (string)array_key_first($f['kit']['a']['weapons']);
    $last = $played ? array_values(array_filter($f['log'], fn (array $b): bool => $b['turn'] === $f['turn'])) : [];
    $bar = function (string $side) use ($f, $last): string {
        $max = max(1, $f["{$side}_max"]);
        $now = $f["{$side}_hp"];
        $was = $now;
        foreach ($last as $b) {
            $was += $b['side'] !== $side ? min((int)$b['damage'], $max) : 0;
        }
        return "<div class='nw-hp' role='img' aria-label='" . number_format($now) . ' of ' . number_format($max) . " health'><i class='was' style='width:" . round(min(100, 100 * $was / $max), 1) . "%'></i><i style='width:" . round(100 * $now / $max, 1) . "%'></i><span>" . number_format($now) . '</span></div>';
    };
    $pose = ['a' => $f['a_hp'] <= 0 ? 'down' : '', 'd' => $f['d_hp'] <= 0 ? 'down' : ($on ? "tell-{$f['tell']}" : '')];
    $said = '';
    foreach ($last as $b) {
        $who = $b['side'] === 'a' ? 'You' : 'They';
        $said .= '<li>' . match (true) {
            $b['move'] === 'guard' => $who . ($b['side'] === 'a' ? ' keep your hands up.' : ' cover up.'), isset($b['fails']) => "{$who} " . ($b['side'] === 'a' ? 'pull' : 'reach') . ' and it jams.', $b['result'] === 'miss' => "{$who} hit the wall.",
            default => "{$who} land" . ($b['result'] === 'crit' ? ' exactly where it counts' : ($b['move'] === 'heavy' ? ' a heavy one' : ' one')) . ', for <b>' . number_format((int)$b['damage']) . '</b>.' } . '</li>';
    }
    $o = "<section class='nw-ring' data-hit='" . ($said !== '' ? 1 : 0) . "'><header><div><b>" . e($name['name']) . '</b>' . $bar('a') . "</div><div class='nw-round'><small>" . ($on ? 'Turn' : 'Over in') . '</small><b>' . ($on ? $f['turn'] + 1 : $f['turn']) . "</b><small>of " . MCC_NW_ROUNDS . "</small></div><div class='r'><b>{$t['name']}</b>" . $bar('d') . "</div></header>
<div class='nw-alley'>" . nw_place($j['study']['way']) . "<div class='c-a'>" . fight_drawn(MCC_NW_MASKED, fight_weapon_shape($f['kit']['a'], $slot), $pose['a']) . "</div><div class='c-d'>" . fight_drawn($you, fight_weapon_shape($f['kit']['d'], (string)array_key_first($f['kit']['d']['weapons'])), $pose['d']) . '</div></div>'
        . ($said === '' ? '' : "<ul class='nw-said'>{$said}</ul>") . '</section>';
    if (!$on) {
        return $o;
    }
    $a = $f['kit']['a'];
    $slots = '';
    foreach (count($a['weapons']) > 1 ? array_keys($a['weapons']) : [] as $s) {
        $slots .= "<label><input type='radio' name='slot' value='{$s}'" . ($s === $slot ? ' checked' : '') . ' /><span>' . fight_weapon($a, $s) . '</span></label>';
    }
    $moves = '';
    foreach (MCC_FIGHT_MOVES as $m => $x) {
        $odds = fight_odds($a, $f['kit']['d'], $m, $slot, $f['a_edge'], $f['tell']);
        $moves .= "<button type='submit' name='move' value='{$m}' class='" . ($m === 'strike' ? '' : 'ghost') . "'>" . ui_icon($x['icon'], 24) . "<span><b>{$x['name']}</b><small>" . ($m === 'guard' ? 'Half the harm, and an edge after' : round($odds['hit']) . '% to land, about ' . number_format(fight_damage($odds, 1.0, false, $m, $f['tell'], (float)$f['pace']))) . '</small></span></button>';
    }
    $tell = MCC_FIGHT_TELLS[$f['tell']];
    return $o . "<p class='nw-tell'><b>" . sprintf($tell[0], $t['name']) . "</b> {$tell[1]}" . ($f['turn'] === 0 ? (!empty($j['study']['sprung']) ? ' They were waiting for you.' : (nw_known($j) === 2 ? ' You came out of nowhere.' : '')) : '') . '</p>'
        . talk_form('nightwork.php', ($slots === '' ? "<input type='hidden' name='slot' value='{$slot}' />" : "<fieldset class='nw-pick'><legend class='sr'>Weapon</legend>{$slots}</fieldset>") . "<div class='nw-moves'>{$moves}</div>", ['do' => 'turn', 'job' => $j['id'], 'turn' => $f['turn']], 'nw-turn');
}

/** The colours of whoever the job is on. */
function nw_colours_of(array $j): array
{
    return $j['target'] > 0 ? look_colours($j['target']) : nw_colours(nw_figure_look($j['figure']));
}

/** Where it happens depends on how you went about it. */
function nw_place(string $way): string
{
    $in = ['close' => "<path d='M0 0h900v300H0z' fill='#171513'/><path d='M330 20h240v232H330z' fill='#2A2015'/><path d='M350 40h200v212H350z' fill='#8A6226'/><path d='M446 40h8v212h-8zM350 130h200v8H350z' fill='#2A2015'/><path d='M350 252h200l130 48H220z' fill='#4B3A1C'/><path d='M60 40h110v130H60zM730 40h110v130H730z' fill='#0C0B0B'/>",
        'roof' => "<path d='M0 0h900v300H0z' fill='#121A2A'/><circle cx='690' cy='74' r='42' fill='#C9D3E2'/><path d='M0 170h90v-50h70v50h100v-90h60v90h180v-40h110v40h290v130H0z' fill='#0B101A'/><path d='M280 96h12v10h-12zM300 120h12v10h-12zM520 146h12v10h-12z' fill='#C98F3D'/><path d='M0 236h900v64H0z' fill='#22262E'/><path d='M0 232h900v8H0z' fill='#3A404B'/><path d='M96 236v-70h54v70z' fill='#1B1E25'/><path d='M88 158h70v10H88z' fill='#3A404B'/>",
        'friend' => "<path d='M0 0h900v300H0z' fill='#2B1D19'/><path d='M0 40h900M0 190h900' stroke='#3C2923' stroke-width='6'/><path d='M80 60h130v190H80z' fill='#4E3420'/><circle cx='192' cy='160' r='7' fill='#E3B53A'/><path d='M640 70h170v110H640z' fill='#5B3B24'/><path d='M652 82h146v86H652z' fill='#1F3A3B'/><path d='M0 250h900v50H0z' fill='#19110E'/><path d='M200 252h500l60 30H140z' fill='#6D2A2A'/><path d='M446 0h8v40h-8z' fill='#120C0A'/><path d='M410 40h80l18 34H392z' fill='#D9A038'/>",
        'road' => "<path d='M0 0h900v300H0z' fill='#14181D'/><path d='M0 30h220v190H0zM240 60h200v160H240zM700 20h200v200H700z' fill='#0D1014'/><path d='M40 70h40v44H40zM290 100h36v40h-36z' fill='#C98F3D'/><path d='M0 220h900v80H0z' fill='#1E2126'/><path d='M0 216h900v6H0z' fill='#3A3D44'/><path d='M470 224v-52q8 -26 50 -32l40 -56h130l52 56q74 6 78 36v48z' fill='#07080A'/><path d='M572 96h52v44h-86zM634 96h50l40 44H634z' fill='#33404F'/><circle cx='548' cy='226' r='32' fill='#07080A'/><circle cx='746' cy='226' r='32' fill='#07080A'/><circle cx='548' cy='226' r='13' fill='#5B5E68'/><circle cx='746' cy='226' r='13' fill='#5B5E68'/><path d='M470 184l-330 70h330z' fill='#F2CF6B' opacity='.16'/>"][$way] ?? '';
    return "<svg class='wall' viewBox='0 0 900 300' preserveAspectRatio='xMidYMax slice' aria-hidden='true'>{$in}</svg>";
}

/** How it ended. */
function nw_end_view(array $j, array $name, array $t): string
{
    [$title, $words] = match ($j['state']) {
        'done' => ['It is done', "{$t['name']} will be found at the kerb in the morning, holding " . MCC_NW_MARKS[$name['mark']][0] . '.'],
        'spared' => ['You let them go', "{$t['name']} runs without a hat. You say it is done, and are paid for the trouble of saying it. In two days there will be an envelope, or there will be talk."],
        default => (($j['bout']['state'] ?? '') === 'late' ? ['Somebody has called a constable', 'It took too long. You are over a wall before the whistle stops.'] : ['It went badly', 'A doctor over a fish shop sews you up and asks for cash. The hospital keeps a list, and people read it.']),
    };
    $left = (int)($j['study']['left'] ?? 0);
    $figure = $j['state'] === 'lost' ? '' : ($j['state'] === 'done' ? "<g transform='translate(706 178) scale(.9)'>" . strtr((string)preg_replace(["/^<svg[^>]*>/", '~</svg>$~'], '', fight_drawn(nw_colours_of($j), '', '')), ["class='whole'" => "transform='translate(40 -6) rotate(-90 62 186)'"]) . '</g>' : '');
    return "<section class='nw-end'>" . str_replace("viewBox='0 0 1200 420'", "viewBox='610 0 570 420'", nw_street('kerb', $name['mark'], $figure)) . "<div><h3>{$title}</h3><p>{$words}</p><ul>" . ($j['study']['paid'] > 0 ? "<li><b class='good'>" . money_formatter((int)$j['study']['paid']) . '</b> in the envelope</li>' : '')
        . (($j['study']['bill'] ?? 0) > 0 ? '<li><b>' . money_formatter((int)$j['study']['bill']) . '</b> to the doctor</li>' : '') . '<li>' . ($left === 0 ? 'You left nothing that anybody could use.' : 'You left <b>' . ($left === 1 ? 'one thing' : ['', '', 'two things', 'three things'][$left]) . '</b> besides the card.') . '</li><li>You can work again in ' . nw_until($j['ended'] + ($j['state'] === 'lost' ? MCC_NW_REST_LOST : MCC_NW_REST)) . '.</li></ul><p class="nw-row"><a class="btn" href="nightwork.php">Go home the long way</a> '
        . (in_array($j['bout']['state'] ?? '', ['won', 'lost'], true) ? replay_link('job', $j['id']) : '') . '</p></div></section>';
}

// ---------------------------------------------------------------- names and walls

/** The wall of one name: who it could be, what is known, and saying so. */
function nw_wall_view(array $n, array $ir, array $found, array $jobs, array $me, bool $mine, int $rank): string
{
    $id = $n['id'];
    $on = $n['state'] === 'on';
    $who = [];
    $faces = '';
    foreach ($n['lineup'] as $i => $p) {
        $f = nw_face($p);
        $who[] = $f;
        $is = !$on && $f['id'] === $n['userid'];
        $faces .= "<li" . ($is ? " class='it'" : '') . "><button type='button' data-rule='{$f['id']}' aria-pressed='false'>" . person_svg($f['look'], "w{$i}") . '<b>' . e(resident_plain($f['name'])) . '</b><small>' . (str_contains($f['name'], MCC_RESIDENT_MARK) ? 'resident, ' : '') . MCC_NW_BANDS[$f['band']][1] . ', ' . ($f['gang'] ? 'in a gang' : 'no gang') . '</small></button></li>';
    }
    $o = "<div class='nw-top'>" . nw_card($n['name'], $n['card'], $n['mark']) . "<div><h3>" . e($n['name']) . '</h3><p>' . MCC_NW_RANKS[nw_rank($n['rep'])][1] . '. ' . ($n['jobs'] === 1 ? 'One job' : number_format($n['jobs']) . ' jobs') . ', since ' . date('j F', $n['made']) . '. Leaves ' . MCC_NW_MARKS[$n['mark']][0] . '.</p>';
    if (!$on) {
        return $o . '</div></div>' . nw_unmasked($n, $who) . "<h4>The wall, as it was</h4><ul class='nw-wall still'>{$faces}</ul>";
    }
    $o .= $mine ? '<p>This is you. Look at it as they do.</p></div></div>' : '<p>One of the people below goes by this name. Everything that is found is true.</p></div></div>';
    if (!$mine) {
        $clues = '';
        foreach ($found as $c) {
            $clues .= '<li>' . nw_clue_words($c['kind'], $c['val']) . '</li>';
        }
        $places = '';
        $energy = max(1, (int)ceil((int)$ir['maxenergy'] * MCC_NW_LOOK_ENERGY / 100));
        foreach ($jobs as $j) {
            $what = (int)$j['target'] > 0 ? e(resident_plain((string)$j['username'])) : e(MCC_NW_FIGURES[(int)$j['figure']][0]);
            $b = '';
            if ((int)$j['more'] > 0) {
                $b = ((int)$j['city'] === (int)$ir['location'] ? talk_form('nightwork.php', "<button type='submit'>Look round, {$energy} energy</button>", ['do' => 'look', 'job' => $j['id'], 'n' => $id]) : '')
                    . ((int)$j['ended'] < time() - MCC_NW_WIRE_AFTER ? talk_form('nightwork.php', "<button type='submit' class='ghost'>Send the Agency, " . money_formatter(nw_wire_price((int)$ir['level'], $rank)) . '</button>', ['do' => 'wire', 'job' => $j['id'], 'n' => $id]) : '');
                $b = $b === '' ? '<small>You would have to be there. The Agency goes in after ' . intdiv(MCC_NW_WIRE_AFTER, 3600) . ' hours.</small>' : $b;
            }
            $places .= "<li><div><b>{$what}</b><small>" . e(city_name((int)$j['city'])) . ', ' . date('j F', (int)$j['ended']) . ($j['state'] === 'lost' ? '. It went wrong.' : '') . "</small></div><div class='nw-row'>" . ($b === '' ? '<small>Nothing more there</small>' : $b) . '</div></li>';
        }
        $o .= "<div class='nw-two nw-known'><section><h4>What you know</h4>" . ($clues === '' ? '<p>Nothing yet. Go and look where they have been.</p>' : "<ul class='nw-clues'>{$clues}</ul>") . "</section><section><h4>Where they have been</h4><ul class='nw-places'>{$places}</ul></section></div>";
    }
    $o .= "<h4>Who it could be</h4>" . ($mine ? '' : "<p>Press a face to cross it off. Only you can see the crosses.</p>") . "<ul class='nw-wall' data-wall='{$id}'>{$faces}</ul>";
    if (!$mine) {
        $opts = "<option value=''>Pick a face</option>";
        foreach ($who as $f) {
            $opts .= $f['id'] === (int)$ir['userid'] ? '' : "<option value='{$f['id']}'>" . e(resident_plain($f['name'])) . '</option>';
        }
        $o .= "<section class='nw-say'><h4>Say it out loud</h4><p>In a full bar. If you are right, " . e($n['name']) . ' is finished' . ($n['jobs'] >= MCC_NW_REWARD_JOBS && $me['paid_at'] <= time() ? ', and the people it was done to have put up <b>' . money_formatter(nw_price((int)$ir['level'], MCC_NW_REWARD)) . '</b>' : '') . '. If you are wrong, you pay for the round: <b>' . money_formatter(nw_price((int)$ir['level'], MCC_NW_STAKE)) . '</b>, and nobody listens to you for a day.</p>'
            . ($me['say_at'] > time() ? "<p class='nw-far'>" . ui_icon('clock', 20) . '<span>You were wrong lately. They will listen again in ' . nw_until($me['say_at']) . '.</span></p>'
                : talk_form('nightwork.php', "<label for='nw-who'>It is</label><select name='who' id='nw-who' required>{$opts}</select><button type='submit' class='big'>Say the name</button>", ['do' => 'say', 'n' => $id], 'nw-sayit')) . '</section>';
    }
    return $o;
}

/** The card turned over. */
function nw_unmasked(array $n, array $who): string
{
    $it = array_values(array_filter($who, fn (array $f): bool => $f['id'] === $n['userid']))[0] ?? null;
    if ($it === null) {
        return '';
    }
    global $db;
    $by = $db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$n['out_by']]);
    $by = $by === null ? 'somebody who has left town' : '<a href="viewuser.php?u=' . $n['out_by'] . '">' . e((string)$by) . '</a>';
    return "<section class='nw-out'><div class='nw-turn-card'><div class='front'>" . nw_card($n['name'], $n['card'], $n['mark']) . "</div><div class='back'>" . person_svg($it['look'], 'out') . "</div></div><div><p>" . e($n['name']) . " was</p><h3>" . e(resident_plain($it['name'])) . '</h3><p>' . (str_contains($it['name'], MCC_RESIDENT_MARK) ? 'A resident. ' : '') . 'Said by ' . $by . ' on ' . date('j F', $n['out_at']) . ', in front of everybody. The name will not be used again.</p></div></section>';
}

// a film of a job, with the working name on it and nobody's own
$GLOBALS['mcc_replay_kinds']['job'] = [
    'name' => 'A night\'s work',
    'take' => function (int $userid, int $ref): array|string {
        global $db;
        $j = nw_job($db->row("SELECT * FROM `v4_nw_jobs` WHERE `id` = ? AND `killer` = ? AND `state` IN ('done', 'spared', 'lost')", [$ref, $userid]));
        if ($j === null || !in_array($j['bout']['state'] ?? '', ['won', 'lost'], true)) {
            return 'There is no film of that.';
        }
        $n = nw_name($j['name_id']);
        $utf = fn (string $s): string => mb_convert_encoding($s, 'UTF-8', 'ISO-8859-1');
        $them = $j['target'] > 0 ? ['u' => $j['target']] : ['name' => MCC_NW_FIGURES[$j['figure']][0], 'look' => nw_colours_of($j)];
        $show = replay_fight_data($j['bout'] + ['id' => $ref]);
        return ['people' => [['name' => $n['name'], 'maker' => $userid, 'look' => MCC_NW_MASKED], $them], 'where' => $utf(city_name($j['city'])), 'at' => $j['ended'], 'data' => $show,
            'titles' => $show['won'] ? ['{0}, at night', 'A word with {1}', '{1} should have gone home', '{0} leaves ' . MCC_NW_MARKS[$n['mark']][0]] : ['{1} was ready', '{0} has a bad night']];
    },
    'recent' => function (int $userid): array {
        global $db;
        return array_map(fn (array $r): array => [(int)$r['id'], $r['name'] . ' and ' . ((int)$r['target'] > 0 ? ($r['username'] ?? 'somebody') : MCC_NW_FIGURES[(int)$r['figure']][0]), (int)$r['ended']],
            $db->all("SELECT `j`.`id`, `j`.`target`, `j`.`figure`, `j`.`ended`, `n`.`name`, `u`.`username` FROM `v4_nw_jobs` AS `j` INNER JOIN `v4_nw_names` AS `n` ON `n`.`id` = `j`.`name_id` LEFT JOIN `users` AS `u` ON `u`.`userid` = `j`.`target`
                WHERE `j`.`killer` = ? AND `j`.`state` IN ('done', 'spared', 'lost') AND (`j`.`bout` LIKE '%\"state\":\"won\"%' OR `j`.`bout` LIKE '%\"state\":\"lost\"%') ORDER BY `j`.`ended` DESC LIMIT 5", [$userid]));
    },
    'stage' => 'replay_stage_fight', 'poster' => [1.32, -192, -112], 'film' => 'fight',
    'tale' => fn (array $film): array => array_column($film['show']['blows'], 'say'),
];
