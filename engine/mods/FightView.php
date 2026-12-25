<?php
declare(strict_types=1);

/**
 * How a fight looks: the two fighters under the lamp, their health, and what happened in words. The rules are in
 * Fight.php. css/page/attack.css moves the figures and js/page/attack.js plays a turn back blow by blow; without
 * either, everything here still reads as a page.
 */

/** What the defender's stance gives away, and what to do about it. */
const MCC_FIGHT_TELLS = [
    'strike' => ['%s squares up for a straight strike.', 'Nothing to exploit. Pick what suits you.'],
    'heavy' => ['%s draws right back for a heavy one.', 'Guard, and they leave themselves wide open.'],
    'aim' => ['%s is studying you for a weak spot.', 'Land a plain strike and you spoil it.'],
    'guard' => ['%s covers up.', 'Hits count half, but a found weak spot goes round it.'],
];

/** The words for a slot's weapon, as HTML. */
function fight_weapon(array $kit, string $slot): string
{
    $id = $kit['weapons'][$slot][0] ?? 0;
    if (($kit['weapons'][$slot][2]['name'] ?? '') !== '') {
        return text_show($kit['weapons'][$slot][2]['name']);           // it has papers, and a name on them
    }
    return $id > 0 ? e((string)(fight_items([$id])[$id]['itmname'] ?? 'Weapon')) : 'Fists';
}

/**
 * One blow in plain words, as HTML, for the log staff read. $attacker and $defender are names already made safe. What players
 * read is told by fight_told() in FightText.php.
 */
function fight_line(array $b, array $kits, string $attacker, string $defender): string
{
    $mine = $b['side'] === 'a';
    [$who, $whom] = $mine ? [$attacker, $defender] : [$defender, $attacker];
    $you = $who === 'you';
    $who = $you ? 'You' : $who;
    $s = $you ? '' : 's';
    $weapon = ($you ? 'your ' : 'their ') . ($b['slot'] === 'fists' ? 'fists' : fight_weapon($kits[$b['side']], $b['slot']));
    if ($b['move'] === 'guard') {
        return "{$who} cover{$s} up and wait{$s} for an opening.";
    }
    $how = ['strike' => "hit{$s} {$whom} with {$weapon}", 'heavy' => "bring{$s} {$weapon} down hard on {$whom}", 'aim' => "pick{$s} a spot and put{$s} {$weapon} into {$whom}"][$b['move']];
    if (isset($b['fails'])) {
        return ucfirst($weapon) . ($b['fails'] === 'jams' ? ' jams, and ' . lcfirst($who) . " lose{$s} the moment." : ' slips, and ' . lcfirst($who) . " lose{$s} the moment.");
    }
    if ($b['result'] === 'miss') {
        return "{$who} " . ['strike' => "swing{$s} {$weapon} and miss" . ($you ? '' : 'es'), 'heavy' => "throw{$s} everything into {$weapon} and hit{$s} air", 'aim' => "go" . ($you ? '' : 'es') . " for a weak spot and find{$s} none"][$b['move']] . '.';
    }
    return "{$who} {$how}: <b>" . number_format($b['damage']) . '</b>' . ($b['result'] === 'crit' ? ' <em>critical</em>' : '') . '.' . minder_line($b, $kits, $defender)
        . (isset($b['rise']) ? ' <b>' . ($whom === 'you' ? 'You go down, and get up again.' : "{$whom} goes down, and gets up again.") . '</b>' : '');
}

/** The whole fight as staff see it in the attack logs. */
function fight_log_html(array $f, string $attacker, string $defender): string
{
    if (resident_named($attacker) && resident_named($defender)) {
        return '';                     // hundreds a day, and nobody asks how they went
    }
    $out = '';
    foreach ($f['log'] as $b) {
        $out .= "{$b['turn']}. " . (isset($b['feint']) ? 'A feint. ' : '') . fight_line($b, $f['kit'], e($attacker), e($defender)) . ($b['move'] === 'guard' ? '' : ' (' . number_format($b['left']) . ' left)') . "<br />\n";
    }
    return $out;
}

/** The fight round by round, newest first, for the player who is in it. The names are made safe already; 'you' is whoever is reading. $first: from the first round down instead. */
function fight_rounds(array $f, string $defender, string $attacker = 'you', bool $first = false): string
{
    $rounds = [];
    $told = fight_told($f, resident_plain($attacker), resident_plain($defender));             // the ring above has the mark, and here it would be in every line
    foreach ($f['log'] as $i => $b) {
        $rounds[$b['turn']][] = "<p class='rl-{$b['side']}" . ($b['result'] === 'crit' ? ' crit' : '') . "'>" . (isset($b['feint']) ? '<em>A feint.</em> ' : '') . "{$told[$i]}</p>";
    }
    if (!$rounds) {
        return '';
    }
    $out = '';
    foreach ($first ? $rounds : array_reverse($rounds, true) as $n => $lines) {
        $out .= "<li><b>{$n}</b><div>" . implode('', $lines) . '</div></li>';
    }
    return "<section class='rounds'><h4>Round by round</h4><ol>{$out}</ol></section>";
}

/** The line in the header while a fight waits, or once it has run out. $fight is what fight_waiting() returned. */
function fight_notice(array $fight): string
{
    [$on, $over] = $fight;
    if ($on !== null) {
        $name = e((string)(fight_name($on['defender'])));
        return "<div class='notice n-fight'><b>" . ($on['state'] === 'won' ? "{$name} is down" : "Fight with {$name}") . '</b> <span>' . ($on['state'] === 'won' ? 'and waiting on you.' : 'is waiting.')
            . " <a href='attack.php?ID={$on['defender']}'>Go back</a> within <span data-left='" . max(1, $on['acted'] + MCC_FIGHT_IDLE - time()) . "'>" . travel_clock(max(1, $on['acted'] + MCC_FIGHT_IDLE - time())) . '</span></span></div>';
    }
    if ($over !== null) {
        $name = e((string)(fight_name($over['defender'])));
        return "<div class='notice n-fight'>" . match ($over['state']) {
            'walked' => "You left the fight with <b>{$name}</b> hanging, so it counts as walking away. It cost you " . number_format($over['exp']) . ' EXP.',
            'lapsed' => "<b>{$name}</b> came round and left before you decided what to do with them.",
            default => "Your fight with <b>{$name}</b> is off.",
        } . '</div>';
    }
    return '';
}

function fight_name(int $userid): string
{
    global $db;
    return once("fight_name_{$userid}", fn () => (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid], 'someone'));
}

/** What a weapon is shaped like, from its name: something to swing, something with an edge, or something that fires. */
function fight_weapon_shape(array $kit, string $slot): string
{
    $name = strtolower(html_entity_decode($kit['weapons'][$slot][2]['base'] ?? fight_weapon($kit, $slot)));
    return match (true) {
        ($kit['weapons'][$slot][0] ?? 0) === 0 => '',
        preg_match('/gun|pistol|revolver|rifle|uzi|magnum|glock|colt|luger|ak-?47|m16|musket|launcher/', $name) === 1 => "<path d='M-3 5v-8h26v5h-17l-2 9h-6z' fill='#24262B'/>",
        preg_match('/knife|blade|dagger|sword|katana|machete|razor|axe|shiv|cleaver|scythe/', $name) === 1 => "<path d='M-6 -2h9v4h-9z' fill='#4B3420'/><path d='M3 -3.500h30l7 4.500l-37 2z' fill='#C9CDD2'/>",
        default => "<path d='M-7 -2l38 -3q6 0 6 5t-6 5l-38 -3z' fill='#8A6236'/>",
    };
}

/**
 * A fighter, standing side on and facing right, in the hat and coat of their portrait: the colours come from
 * look_colours(). Arms and body turn on their joints, which css/page/attack.css moves.
 */
function fight_figure(int $userid, array $kit, string $slot, string $class): string
{
    return fight_drawn(look_colours($userid), fight_weapon_shape($kit, $slot), $class);
}

/** The drawing itself, from colours as look_colours() gives them and the shape in the front hand. */
function fight_drawn(array $look, string $weapon, string $class): string
{
    ['band' => $band, 'skin' => $skin, 'hair' => $hair, 'coat' => $coat, 'dark' => $dark, 'hat' => $hat, 'kind' => $head] = $look;
    $top = in_array($head, [0, 1, 5], true)
        ? "<path d='M-17 -9q17 -5 35 1l-1 3q-18 -4 -34 -1z' fill='{$hat}'/><path d='M-11 -9l1 -11q9 -7 19 -1l3 12q-12 -3 -23 0z' fill='{$hat}'/><path d='M-11 -12q11 -3 22 0l.6 3.500q-12 -3 -23 0z' fill='{$band}'/>"
        : ($head === 2 ? "<path d='M-13 -7q1 -12 13 -12q10 0 12 9q8 1 9 4q-16 -4 -34 -1z' fill='{$hat}'/>"
            : ($head === 3 ? "<path d='M-13 15q-6 -34 13 -33q12 1 11 13q-8 -5 -13 -4q-3 14 -11 24z' fill='{$hair}'/>" : "<path d='M-13 3q-3 -21 12 -21q14 1 12 12q-9 -4 -14 -2q-3 5 -10 11z' fill='{$hair}'/>"));
    $arm = fn (string $which, string $fill, string $held): string =>
        "<g transform='translate(" . ($which === 'f' ? '80 78' : '90 80') . ")'><g class='up-{$which}'><path d='M0 0h25' stroke='{$fill}' stroke-width='15' stroke-linecap='round'/>
<g transform='translate(25 0)'><g class='lo-{$which}'><path d='M0 0h19' stroke='{$fill}' stroke-width='12.500' stroke-linecap='round'/><g transform='translate(29 0)'>" . ($held === '' ? '' : "<g transform='rotate(-62)'>{$held}</g>") . "<circle r='6.500' fill='{$skin}'/></g></g></g></g></g>";
    return "<svg class='fig {$class}' viewBox='-20 0 220 200' aria-hidden='true'><ellipse class='shade' cx='82' cy='190' rx='56' ry='6' fill='#000' opacity='.45'/><g class='whole'>
<path d='M76 128L56 160L50 188M50 188h13' fill='none' stroke='#15151A' stroke-width='16' stroke-linejoin='round'/><path d='M88 128L104 158L108 188M108 188h13' fill='none' stroke='#1E1E24' stroke-width='16' stroke-linejoin='round'/>
<g class='torso'>" . $arm('b', $dark, '') . "<path d='M66 74q16 -14 34 0l5 40l9 38q-28 10 -58 0l7 -40z' fill='{$coat}'/><path d='M92 70l6 42l5 43q6 -1 11 -3l-9 -38l-5 -40z' fill='{$dark}'/><path d='M65 112q20 6 40 0l1 7q-21 6 -42 0z' fill='{$dark}'/>
<path d='M80 60h16v12l-7 5l-9 -5z' fill='{$skin}'/><g transform='translate(90 47)'><path d='M-12 -8q12 -9 23 0l1 8l4 5l-4 2q0 9 -9 10q-14 -1 -15 -14z' fill='{$skin}'/><path d='M5 -1h4' stroke='#17120E' stroke-width='3'/>{$top}</g>
<path d='M78 68l12 12l10 -10l2 6l-11 12l-16 -14z' fill='{$coat}'/>" . $arm('f', $coat, $weapon) . '</g></g></svg>';
}

/** One side's name, portrait and health. */
function fight_plate(string $side, int $userid, string $name, array $kit, int $hp, int $max, ?int $from, int $edge): string
{
    $pc = fn (int $n): string => number_format(max(0, min(100, $n / max(1, $max) * 100)), 1, '.', '');
    return "<div class='plate pl-{$side}'><a href='viewuser.php?u={$userid}'>" . art_face_img($userid, 54) . "</a><div><b class='pl-name'>" . e($name) . "</b><small>Level {$kit['level']}" . ['', " <span class='tag'>Has an edge</span>", " <span class='tag gold'>Big edge</span>"][$edge] . "</small></div>
<div class='hp' role='img' aria-label='" . number_format($hp) . ' of ' . number_format($max) . " health' data-side='{$side}' data-max='{$max}' data-hp='{$hp}'" . ($from === null ? '' : " data-from='{$from}'") . "><i class='lost' style='width:{$pc($hp)}%'></i><i class='have' style='width:{$pc($hp)}%'></i><span><b>" . number_format($hp) . '</b> / ' . number_format($max) . '</span></div></div>';
}

/**
 * The scene: both plates, and both fighters under the lamp. $f is a fight; before one starts, pass its shape with a
 * turn of 0. $played adds what js/page/attack.js needs to play the last turn back; pass what both had at the start, ['a' => health,
 * 'd' => health], and it is the whole fight (stance.php).
 */
function fight_ring(array $f, string $mine, string $theirs, bool|array $played = false): string
{
    looks_prime([$f['attacker'], $f['defender']]);
    $last = is_array($played) ? $f['log'] : ($played ? array_values(array_filter($f['log'], fn ($b) => $b['turn'] === $f['turn'])) : []);
    $from = is_array($played) ? $played : ['a' => null, 'd' => null];
    foreach (is_array($played) ? [] : $last as $b) {
        $hurt = $b['side'] === 'a' ? 'd' : 'a';
        $from[$hurt] = (int)$b['left'] + ($b['left'] === 0 ? 0 : (int)$b['damage']);
        if ($b['left'] === 0 || isset($b['rise'])) {                       // the last blow may do far more than was left: take what was left from the blow before
            $was = $hurt === 'a' ? (int)$f['kit']['a']['max'] : (int)$f['kit']['d']['max'];
            foreach ($f['log'] as $earlier) {
                if ($earlier['turn'] < $f['turn'] && $earlier['side'] === $b['side']) {
                    $was = (int)$earlier['left'];
                }
            }
            $from[$hurt] = $was;
        }
    }
    $slot = ['a' => $f['slot'] !== '' ? $f['slot'] : (string)array_key_first($f['kit']['a']['weapons']), 'd' => fight_best_slot($f['kit']['d'], $f['kit']['a'])];
    $pose = ['a' => $f['a_hp'] <= 0 ? 'down' : '', 'd' => $f['d_hp'] <= 0 ? 'down' : ($f['state'] === 'on' && $f['tell'] !== '' ? "tell-{$f['tell']}" : '')];
    $blows = array_map(fn ($b) => ['s' => $b['side'], 'm' => $b['move'], 'r' => $b['result'], 'd' => (int)$b['damage'], 'hp' => (int)$b['left']] + (isset($b['rise']) ? ['up' => 1] : []) + (isset($b['man']) ? ['k' => (int)$b['man']] : []) + (isset($b['man_hurt']) ? ['kh' => 1] : []) + (isset($b['man_away']) ? ['away' => 1] : []), $last);
    $man = $f['kit']['d']['man'] ?? null;
    $guard = $man === null ? '' : "<div class='corner c-m'" . (($gone = minder_did($f))[2] ? " data-away='1'" : '') . '>' . fight_drawn(look_inks(minder_look($man['seed'], $man['trade'])), '', $gone[1] ? 'down' : '') . '</div>';
    $mid = match ($f['state']) {
        'face' => '<b>vs</b>',
        'on' => '<small>Round</small><b>' . ($f['turn'] + 1) . '</b>',
        default => '<small>Over in</small><b>' . $f['turn'] . '</b>',
    };
    return "<section class='ring' id='" . (is_array($played) ? 'film' : 'ring') . "' data-state='{$f['state']}' data-blows='" . e((string)json_encode($blows)) . "'>
<header>" . fight_plate('a', $f['attacker'], $mine, $f['kit']['a'], $f['a_hp'], $f['a_max'], $from['a'], $f['state'] === 'on' ? $f['a_edge'] : 0) . "<div class='round'>{$mid}</div>"
        . fight_plate('d', $f['defender'], $theirs, $f['kit']['d'], $f['d_hp'], $f['d_max'], $from['d'], $f['state'] === 'on' ? $f['d_edge'] : 0) . "</header>
<div class='alley'><svg class='wall' viewBox='0 0 900 300' preserveAspectRatio='xMidYMax slice' aria-hidden='true'>" . fight_alley() . '</svg>'
        . "<div class='corner c-a'>" . fight_figure($f['attacker'], $f['kit']['a'], $slot['a'], $pose['a']) . "</div>{$guard}<div class='corner c-d'>" . fight_figure($f['defender'], $f['kit']['d'], $slot['d'], $pose['d']) . '</div></div></section>';
}

/** Where fights happen: a brick wall, a lamp, wet ground. */
function fight_alley(): string
{
    $o = "<path d='M0 0h900v300H0z' fill='#1A1715'/>";
    for ($y = 0; $y < 9; $y++) {
        $o .= "<path d='M" . ($y % 2 ? -30 : 0) . ' ' . (12 + $y * 26) . "h960' stroke='#0F0D0C' stroke-width='2.500' stroke-dasharray='57 3'/>";
    }
    return $o . "<path d='M405 0h90l250 252H155z' fill='#E3B53A' opacity='.13'/><path d='M428 0h44l130 252H298z' fill='#F2CF6B' opacity='.11'/>
<path d='M40 40h92v128H40z' fill='#0E0D0D'/><path d='M46 46h38v54H46zM90 46h36v54H90zM46 106h38v56H46z' fill='#2B2620'/><path d='M90 106h36v56H90z' fill='#C79A36'/><path d='M34 168h104v7H34z' fill='#2D2823'/>
<path d='M752 60h104v192H752z' fill='#100E0E'/><path d='M761 69h86v183h-86z' fill='#2A221B'/><path d='M828 160h9v14h-9z' fill='#B98A22'/>
<path d='M0 250h900v50H0z' fill='#0F0E0F'/><ellipse cx='450' cy='268' rx='330' ry='24' fill='#3B301A'/><ellipse cx='450' cy='268' rx='230' ry='15' fill='#574522'/><path d='M418 0h64l12 16h-88z' fill='#08080A'/><path d='M424 16h52q-4 9 -26 9t-26 -9z' fill='#FFE9A8'/>";
}

/** The four moves and the weapons: one form, so a turn is one tap. */
function fight_controls(array $f, string $name): string
{
    $a = $f['kit']['a'];
    $d = $f['kit']['d'];
    $weapons = '';
    if (count($a['weapons']) > 1) {
        foreach (['primary' => 'full weight', 'secondary' => 'quicker, lighter'] as $slot => $words) {
            $weapons .= "<label><input type='radio' name='slot' value='{$slot}' id='slot-{$slot}'" . ($f['slot'] === $slot ? ' checked' : '') . ' /><span><b>' . fight_weapon($a, $slot) . "</b> <small>{$words}</small></span></label>";
        }
        $weapons = "<fieldset class='arms'><legend>Weapon</legend>{$weapons}</fieldset>";
    } else {
        $slot = (string)array_key_first($a['weapons']);
        $weapons = "<p class='arms-one'>Fighting with <b>" . fight_weapon($a, $slot) . '</b>' . ($slot === 'fists' ? ". <a href='inventory.php'>A weapon</a> would help next time." : '.') . "</p><input type='hidden' name='slot' value='{$slot}' />";
    }
    $moves = '';
    $half = fight_taken($a, 'guard') === MCC_FIGHT_MOVES['guard']['taken'] ? 'half' : round(100 * fight_taken($a, 'guard')) . '%';
    foreach (MCC_FIGHT_MOVES as $move => $m) {
        $odds = '';
        foreach ($move === 'guard' ? [] : array_keys($a['weapons']) as $slot) {
            $o = fight_odds($a, $d, $move, $slot, $f['a_edge'], $f['tell']);
            $odds .= "<span class='od od-{$slot}'>" . round($o['hit']) . '% to land, about ' . number_format(fight_damage($o, 1.0, false, $move, $f['tell'], $f['pace'])) . '</span>';
            $crit = round($o['crit']);
        }
        $words = ['strike' => 'Steady and quick.', 'heavy' => 'Leaves you open: you take ' . round(100 * fight_taken($a, 'heavy') - 100) . '% more.', 'aim' => $move === 'aim' ? "{$crit}% of those find it, for double." : '', 'guard' => ($f['tell'] === 'heavy' ? 'You take ' . $half . ', and your next hit does more than double.' : 'You take ' . $half . ', and your next hit is a little better.')][$move];
        $moves .= "<button type='submit' name='move' value='{$move}' id='mv-{$move}' class='move'>" . ui_icon($m['icon'], 26) . "<span><b>{$m['name']}</b>{$odds}<small>{$words}</small></span></button>";
    }
    $tell = MCC_FIGHT_TELLS[$f['tell']];
    return "<p class='tell' id='tell'><b>" . sprintf($tell[0], e($name)) . "</b> {$tell[1]}</p>"
        . play_form("attack.php?ID={$f['defender']}", 'fight', $weapons . ability_feint_box($f) . "<div class='moves'>{$moves}</div>", ['do' => 'turn', 'fight' => $f['id'], 'turn' => $f['turn']], 'corner-form', fight_token())
        . play_form("attack.php?ID={$f['defender']}", 'fight', "<button type='submit' class='ghost'>Walk away</button> <small>" . (school_degree((int)$f['attacker']) === 'arms' ? 'Your first today costs nothing. After that it is ' : 'It costs ') . number_format(fight_walk_cost($a['level'])) . ' EXP. Or leave the page: the fight waits ten minutes.</small>', ['do' => 'walk', 'fight' => $f['id']], 'walk', fight_token());
}

/** What to do with somebody who is down. */
function fight_endings(array $f, string $name, array $me, array $them): string
{
    $name = e($name);
    $war = fight_at_war((int)$me['gang'], (int)$them['gang']);
    $share = fair_share($me, $them);
    $less = fair_share_words($share, $name, (int)$me['level'], (int)$them['level']);
    $stay = function (string $how) use ($me, $share): string {
        $more = ['mug' => intdiv((int)$me['level'], 8), 'hospitalise' => intdiv((int)$me['level'], 2), 'leave' => 0][$how];
        return fair_stay(MCC_FIGHT_STAY[$how][0] + $more, $share) . ' to ' . fair_stay(MCC_FIGHT_STAY[$how][1] + $more, $share) . ' minutes in hospital';
    };
    $exp = (int)round($share * (int)$them['level'] ** 3);
    $head = function_exists('bounty_on') ? bounty_on($f['defender']) : 0;
    $price = $head > 0 ? "<em>Collects the " . money_formatter($head) . ' on their head</em>' : '';
    $respect = fn (string $how): string => $war ? '<em>' . MCC_FIGHT_RESPECT[$how] . ' respect for your gang</em>' : '';
    $choices = '';
    foreach ([
        'mug' => ['bank', 'Mug them', 'Up to a ' . ($share >= 1 ? 'twentieth' : ($share >= .5 ? 'fortieth' : 'small part')) . ' of the cash in their pocket.', $price],
        'hospitalise' => ['cross', 'Hospitalise them', 'Nothing for you. They will feel it for ' . ($share >= .5 ? 'hours' : 'a while') . '.', $price],
        'leave' => ['star', 'Leave them', 'You learn from it: ' . number_format(max(1, intdiv($exp, 2))) . ($exp > 1 ? ' to ' . number_format($exp) : '') . ' EXP.', ''],
    ] as $how => [$icon, $title, $gives, $extra]) {
        $choices .= "<button type='submit' name='how' value='{$how}' id='end-{$how}' class='ending'>" . ui_icon($icon, 28) . "<span><b>{$title}</b><span>{$gives}</span>{$extra}{$respect($how)}<small>" . ucfirst($stay($how)) . '</small></span></button>';
    }
    return "<section class='after' id='after'><h4>{$name} is down. What now?</h4>" . "<p class='less'>" . ($less !== '' ? $less : 'It is not a win until you choose.') . '</p>' . play_form("attack.php?ID={$f['defender']}", 'fight', "<div class='endings'>{$choices}</div>", ['do' => 'finish', 'fight' => $f['id']], '', fight_token()) . '</section>';
}

/** One token for whichever forms this page shows. */
function fight_token(): string
{
    return once('fight_token', fn () => request_csrf_code('fight'));
}

/** The two side by side before it starts. */
function fight_tape(array $a, array $d): string
{
    $rows = '';
    $arms = fn (array $k): string => implode('<br />', array_map(fn ($s) => fight_weapon($k, $s), array_keys($k['weapons'])));
    $wears = fn (array $k): string => ($k['coat']['name'] ?? '') !== '' ? text_show($k['coat']['name']) : ($k['armour_id'] > 0 ? e((string)(fight_items([$k['armour_id']])[$k['armour_id']]['itmname'] ?? 'Armour')) : 'None');
    foreach (['Level' => [$a['level'], $d['level']], 'Weapon' => [$arms($a), $arms($d)], 'Armour' => [$wears($a), $wears($d)]] + (($a['who'] ?? '') . ($d['who'] ?? '') !== '' ? ['Dressed as' => [arms_who($a), arms_who($d)]] : []) as $what => [$x, $y]) {
        $rows .= "<tr><td>{$x}</td><th scope='row'>{$what}</th><td>{$y}</td></tr>";
    }
    return "<table class='tape'><tbody>{$rows}</tbody></table>";
}

/** Why a fight that nobody won is over. */
function fight_over_words(array $f): string
{
    $name = e(fight_name($f['defender']));
    return match (true) {
        $f['state'] === 'walked' => "{$name} will tell everyone about it.",
        $f['state'] === 'lapsed' => "{$name} came round and left before you decided what to do with them.",
        $f['ending'] === 'hurt' => 'Somebody else put you down while you were busy with ' . $name . '.',
        $f['ending'] === 'away' => '<b>' . e((string)($f['kit']['d']['man']['name'] ?? 'Somebody')) . "</b> had {$name} out of there before you could finish it. You have kept your health, and lost the energy.",
        $f['ending'] === 'beaten' => "Somebody else got to {$name} first.",
        default => "{$name} got away.",
    };
}

/** What the winner got, from fight_win()'s answer. */
function fight_won_words(array $won, string $how): string
{
    $name = e($won['loser']['username']);
    $html = match ($how) {
        'mug' => $won['stole'] > 0 ? "You go through {$name}'s pockets and leave the wallet, lighter, on their chest." : "You go through {$name}'s pockets. There is nothing in them.",
        'hospitalise' => "You make sure {$name} remembers this. They are looking at a ceiling for {$won['hospital']} minutes.",
        default => "You put your weapon away and leave {$name} outside the hospital. A lesson for both of you.",
    };
    if ($won['bot_money'] > 0) {
        $html .= "<br />The Battle Tent pays you <b>" . money_formatter($won['bot_money']) . "</b> for beating {$name} the first time.";
    }
    foreach ($won['notes'] as $note) {
        $html .= '<br />' . $note;
    }
    return play_outcome($won['bot_money'] > 0 ? 'jackpot' : 'win', ['mug' => 'Pockets emptied', 'hospitalise' => 'Message delivered', 'leave' => 'Lesson learned'][$how], $html,
        ['money' => $won['stole'] + $won['bot_money'], 'exp' => $won['exp'], 'respect' => $won['respect']]);
}
