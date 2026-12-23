<?php
declare(strict_types=1);

/**
 * LMCodes: the street map's pieces of page. turf.php puts them together; the rules are in engine/mods/Rackets.php and
 * the drawing in engine/mods/RacketsArt.php.
 */
const MCC_RACKET_SAYS = [                  // what the street thinks, and what the law thinks, in words
    'good' => [0 => 'They hate you', 18 => 'They want you gone', 28 => 'They put up with you', 45 => 'They will do business', 55 => 'They watch out for you', 75 => 'They would lie for you'],
    'eyes' => [0 => 'Nobody has noticed', 20 => 'A name on a list', 35 => 'They have a file', 50 => 'They will come, sooner or later', 70 => 'They are choosing a door'],
    'grip' => [0 => 'A push would do it', 35 => 'Shaky', 55 => 'Holding', 75 => 'Firm', 90 => 'Rock'],
];

function racket_word(string $what, float $n): string
{
    $say = '';
    foreach (MCC_RACKET_SAYS[$what] as $from => $words) {
        $say = $n >= $from ? $words : $say;
    }
    return $say;
}

function racket_gauge(string $title, string $what, float $n, string $colour, string $more = ''): string
{
    $n = (int)round($n);
    return "<div class='gauge'><span>{$title}</span><b>{$n}</b><span class='bar' style='--v:{$n}%;--c:{$colour}'><i></i></span><small>" . racket_word($what, $n) . ($more !== '' ? ". {$more}" : '') . '</small></div>';
}

/** What a street is held with, in the middle of a sentence. */
function racket_relies(string $orders): string
{
    return ['men' => 'men on the doors', 'terms' => 'good terms', 'quiet' => 'keeping it quiet'][$orders] ?? '';
}

/** Money there is in a till, whole. */
function racket_till(array $b): int
{
    return intdiv($b['till'], 100);
}

/** What the map needs to know of each block of a city, for this player. */
function racket_show(array $rows, array $x, array $me, int $on): array
{
    $now = time();
    $out = [];
    foreach ($rows as $id => $b) {
        $about = racket_block($id);
        $flag = $b['userid'] === 0 ? "mob{$about['mob']}" : ($b['userid'] === (int)$me['userid'] ? 'me' : ((int)$me['gang'] > 0 && $x[$id]['gang'] === (int)$me['gang'] ? 'gang' : 'other'));
        $marks = [];
        $say = [];
        if ($x[$id]['lean'] !== null) {
            $marks[] = 'lean';
            $say[] = "{$x[$id]['lean']['by_name']} leaning on it";
        }
        $holds = racket_hours($b, $x[$id]);
        if ($flag === 'me') {
            if ($b['inc'] !== '') {
                $marks[] = 'word';
                $say[] = 'somebody wants a word with you';
            }
            if ($b['raid_at'] > 0 && $b['raid_told'] > 0) {
                $marks[] = 'raid';
                $say[] = 'a raid is coming';
            }
            if ($x[$id]['guard'] !== null) {
                $marks[] = 'post';
            }
        }
        if ($b['shut_until'] > $now) {
            $marks[] = 'shut';
            $say[] = 'shut';
        }
        $holder = $flag === 'me' ? 'Yours' : ($b['userid'] === 0 ? $about['gangsters']['name'] : (string)$b['username']);
        $full = $flag === 'me' && $holds > 0 ? min(100, (int)round($b['filled'] / $holds * 100)) : null;
        $out[$about['cell']] = ['flag' => $flag, 'holder' => e(strlen($holder) > 17 ? substr($holder, 0, 16) . '.' : $holder), 'icon' => $b['racket'] !== '' && $flag !== 'other' ? MCC_RACKETS[$b['racket']]['icon'] : '', 'fill' => $full, 'marks' => $marks, 'on' => $id === $on,
            'says' => "{$about['name']}: {$holder}" . ($b['racket'] !== '' && $flag !== 'other' ? ', ' . MCC_RACKETS[$b['racket']]['name'] : '') . ($full !== null ? ", till {$full}% full" : '') . ($say ? '. ' . ucfirst(implode(', ', $say)) : '')];
    }
    return $out;
}

/** The three people of a block, and what they have to say today about whoever has it. */
function racket_people(array $about, float $good): string
{
    $words = racket_words()['moods'];
    $mood = $words[$good < 18 ? 0 : ($good < 35 ? 1 : ($good < 55 ? 2 : ($good < 75 ? 3 : 4)))];
    $shut = racket_shut_shops($good);
    $r = art_random($about['id'] * 11 + (int)date('z'));
    $r(0, 1);
    $from = $r(0, 5);
    $o = "<ul class='folk'>";
    foreach ($about['people'] as $i => $p) {
        $o .= '<li' . ($i < $shut ? " class='shut'" : '') . '>' . art_face_img($p['face'], 52) . '<div><b>' . e($p['name']) . '</b> <small>' . e($p['trade']) . ($i < $shut ? ', shut' : '') . "</small><q>" . e($mood[($from + $i * 2 + ($i > 0 ? 1 : 0)) % 6]) . '</q></div></li>';
    }
    return $o . '</ul>';
}

/** What an attempt on a block has come to so far. $mine: the reader holds it. */
function racket_moves(array $lean, bool $mine): string
{
    if (!$lean['log']) {
        return '';
    }
    $o = "<ol class='moves'>";
    foreach ($lean['log'] as $m) {
        $ord = MCC_LEAN_ORDERS[$m['orders']];
        $o .= '<li>' . ui_icon(MCC_LEAN_MOVES[$m['move']]['icon'], 18) . '<span><b>' . MCC_LEAN_MOVES[$m['move']]['name'] . '</b> against ' . racket_relies($m['orders']) . '</span><em>' . ($ord['stops'] === $m['move'] ? 'Stopped' : ($ord['weak'] === $m['move'] ? 'Got past' : 'Even')) . ', &minus;' . (int)$m['hit'] . '</em></li>';
    }
    return $o . '</ol>';
}

/** The first thing to say about a block: its kind, its name and whose it is. */
function racket_head(array $about, string $holder): string
{
    $by = array_map(fn (string $s): string => $s === 'precinct' ? 'beside the precinct' : 'beside ' . lcfirst(MCC_MAP_SPOTS[$s]), $about['beside']);
    return "<header><h4>" . e($about['name']) . '</h4><p>' . MCC_BLOCK_KINDS[$about['kind']] . ($by ? ', ' . implode(' and ', $by) : '') . '. ' . $holder . '</p></header>';
}

/** The panel for a block the player holds. $form makes a form: fn(string $inner, array $hidden, string $class). */
function racket_panel_mine(array $b, array $x, array $me, array $crew, callable $form): string
{
    $now = time();
    $id = $b['id'];
    $about = racket_block($id);
    $away = racket_absent($me, $b['city']);
    $unit = racket_unit($x['level'], $x['city_level']);
    $good = $b['good'] / 100;
    $clock = fn (int $t): string => city_clock($t - $now, true);
    $o = racket_head($about, "<b class='me'>Yours</b> since " . date('j F', $b['since']) . ', and worth ' . money_formatter($b['taken']) . ' so far');

    if ($x['lean'] !== null) {                       // somebody is coming
        $l = $x['lean'];
        $grip = racket_grip($b, $x, $now)['total'];
        $left = max(0, $grip - $l['dmg']);
        $o .= "<section class='alarm bad'><h5>" . ui_icon('swords', 20) . e($l['by_name']) . ' want' . ((int)$l['by_user'] > 0 ? 's' : '') . ' this block</h5><p>' . ($l['moves'] === 0 ? 'Their first move' : ($l['moves'] === 1 ? 'Their second move' : 'Their last move')) . ($l['opens'] > $now ? ' comes in ' . $clock($l['opens']) : ((int)$l['by_user'] > 0 ? ' could come any time now' : ' is due'))
            . ". They have to break your grip in three. It is at <b>{$left}</b> of {$grip}.</p>" . racket_moves($l, true)
            . ((int)$l['stood'] === $l['moves'] ? "<p class='quiet'>You have been seen on the corner. Your standing orders do the rest, awake or asleep.</p>"
                : ($away === null ? $form("<button>Stand on the corner</button><small>" . racket_energy($me, MCC_LEAN_STAND[0]) . ' energy, wins back up to ' . MCC_LEAN_STAND[1] . '</small>', ['do' => 'stand'], 'row') : "<p class='quiet'>Your standing orders hold it while you are away.</p>")) . '</section>';
    }
    if ($b['raid_at'] > 0 && $b['raid_told'] > 0) {
        $o .= "<section class='alarm law'><h5>" . ui_icon('alert', 20) . 'The police are coming</h5><p>' . ($b['raid_told'] === 1 ? 'The street has warned you' : 'You have been warned') . ': about ' . date('H:i', $b['raid_at']) . ', in ' . $clock($b['raid_at']) . '. '
            . ($b['shut_until'] > $b['raid_at'] ? 'The blinds are down. They will find a cat.</p>' : 'With the blinds down they will find nothing. With them up they take the till.</p>' . $form('<button>Pull the blinds down</button><small>Shut until they have been</small>', ['do' => 'blinds'], 'row')) . '</section>';
    }
    $e = racket_incident($b);
    if ($e !== null) {
        $o .= "<section class='alarm word'><h5>" . ui_icon('chat', 20) . e($e['title']) . '</h5><p>' . e($e['text']) . "</p><div class='answers'>";
        foreach ($e['ways'] as $i => [$label, $cost]) {
            $price = array_filter([isset($cost['money']) ? money_formatter((int)round($unit * $cost['money'] / 10)) : '', isset($cost['energy']) ? racket_energy($me, $cost['energy']) . ' energy' : '']);
            $o .= $form("<button class='ghost'><span>" . e($label) . '</span>' . ($price ? '<small>' . implode(', ', $price) . '</small>' : '') . '</button>', ['do' => 'answer', 'seq' => $b['inc_seq'], 'way' => $i]);
        }
        $o .= '</div></section>';
    }

    $rack = $b['racket'] === '' ? null : MCC_RACKETS[$b['racket']];
    if ($rack === null) {
        $o .= racket_choose($b, $x, $unit, $form, false);
    } else {
        $holds = racket_hours($b, $x);
        $full = min(100, (int)round($b['filled'] / $holds * 100));
        $till = racket_till($b);
        $ready = $b['filled'] >= 1 && $till >= 1;
        $rest = $holds - $b['filled'];
        $o .= "<section class='till'><div class='till-n'>" . ui_icon($rack['icon'], 34) . "<p><b>" . money_formatter($till) . "</b><span>{$rack['name']}, " . ($b['shut_until'] > $now ? 'shut for another ' . $clock($b['shut_until']) : ($rest > 0 ? "full in {$rest} " . ($rest === 1 ? 'hour' : 'hours') : ($b['racket'] === 'numbers' && $b['filled'] >= $holds + 12 ? 'and the runners are helping themselves' : 'full'))) . '</span></p></div>'
            . "<span class='bar' style='--v:{$full}%'><i></i></span>"
            . $form("<button class='big'" . ($ready ? '' : ' disabled') . '>' . ($away === null ? 'Collect' : 'Have it sent') . '</button><small>' . ($ready ? ($away === null ? ($b['racket'] === 'book' ? 'Give or take the last race' : 'All of it, in your hand') : MCC_RACKET_RUNNER . '% stays with whoever brings it') : 'Nothing in the till yet') . '</small>', ['do' => 'collect'], 'row') . '</section>';
        $o .= "<section class='rate'><h5>What you ask</h5><div class='seg' role='group' aria-label='What you ask'>";
        foreach (MCC_RACKET_RATES as $i => [$name, $pay]) {
            $o .= $form('<button' . ($i === $b['rate'] ? " class='on' aria-pressed='true'" : " class='ghost'") . "><b>{$name}</b><small>{$pay}%</small></button>", ['do' => 'rate', 'rate' => $i]);
        }
        $o .= "</div><p class='quiet'>" . MCC_RACKET_RATES[$b['rate']][4] . '.</p></section>';
    }

    $d = racket_drift($b, $x, $now);
    $way = fn (float $n, string $up, string $down): string => abs($n) < 0.5 ? 'Steady' : ($n > 0 ? $up : $down) . ' by about ' . max(1, (int)round(abs($n))) . ' a day';
    $grip = racket_grip($b, $x, $now);
    $o .= "<section class='gauges'>" . racket_gauge('The street', 'good', $good, $good < 28 ? 'var(--bad)' : 'var(--good)', $way($d['good'], 'Rising', 'Falling')) . racket_gauge('The law', 'eyes', $b['eyes'] / 100, $b['eyes'] >= 5000 ? 'var(--bad)' : '#6D9BE0', $b['eyes'] > 0 || $d['eyes'] > 0 ? $way($d['eyes'], 'Rising', 'Falling') : '')
        . racket_gauge('Your grip', 'grip', $grip['total'], 'var(--acc)') . '</section>' . racket_people($about, $good);

    $walked = $b['walked'] > $now - 20 * 3600;
    $treated = $b['treated'] > $now - MCC_RACKET_TREAT[2] * 86400;
    $paid = $b['beat_until'] > $now;
    $o .= "<section class='care'><h5>Look after it</h5><ul><li>" . ui_icon('lamp', 22) . '<p><b>Walk the street</b><small>' . ($walked ? 'They have seen you today' : ($away !== null ? 'You would have to be there' : 'Say hello. Once a day')) . '</small></p>' . $form("<button class='ghost'" . ($walked || $away !== null ? ' disabled' : '') . '>' . racket_energy($me, MCC_RACKET_WALK[0]) . ' energy</button>', ['do' => 'walk'])
        . '</li><li>' . ui_icon('gift', 22) . '<p><b>Do something for them</b><small>' . ($treated ? 'They are still talking about the last time' : 'Coal, a wake, a new door. Every other day') . '</small></p>' . $form("<button class='ghost'" . ($treated ? ' disabled' : '') . '>' . money_formatter(racket_treat_price($x)) . '</button>', ['do' => 'treat'])
        . '</li><li>' . ui_icon('shield', 22) . '<p><b>Pay the constable</b><small>' . ($paid ? 'He is looking the other way until ' . date('l H:i', $b['beat_until']) : 'Three days of looking the other way') . '</small></p>' . $form("<button class='ghost'" . ($b['beat_until'] > $now + 86400 ? ' disabled' : '') . '>' . money_formatter(racket_beat_price($x)) . '</button>', ['do' => 'beat']) . '</li>';
    if ($rack !== null) {
        $o .= '<li>' . ui_icon('eye', 22) . '<p><b>Pull the blinds down</b><small>' . ($b['shut_until'] > $now ? 'Shut until ' . date('H:i', $b['shut_until']) : MCC_RACKET_BLINDS . ' hours shut. Nothing comes in, and there is nothing to find') . '</small></p>' . $form("<button class='ghost'" . ($b['shut_until'] > $now ? ' disabled' : '') . '>Shut up shop</button>', ['do' => 'blinds']) . '</li>';
    }
    if ($b['racket'] === 'bar') {
        $stock = $b['stock_until'] > $now;
        $o .= '<li>' . ui_icon('barrel', 22) . '<p><b>Bring a barrel up</b><small>' . ($stock ? 'Your own drink until ' . date('l H:i', $b['stock_until']) . ': a quarter more in the till' : 'Something bottled from your <a href=\'still.php\'>cellar</a>: a quarter more for three days') . '</small></p>' . $form("<button class='ghost'" . ($b['stock_until'] > $now + 86400 ? ' disabled' : '') . '>One barrel</button>', ['do' => 'stock']) . '</li>';
    }
    $o .= '</ul></section>';

    $o .= "<section class='orders'><h5>How it is held</h5><p class='quiet'>Your grip is " . implode(', ', array_map(fn (string $k, int $n): string => (preg_match('/^(The|Your|Blocks|People) /', $k) ? lcfirst(e($k)) : e($k)) . " {$n}", array_keys($grip['from']), $grip['from'])) . ". It holds whether you are awake or not. Choose what it is ready for.</p><div class='stances'>";
    foreach (MCC_LEAN_ORDERS as $k => $or) {
        $o .= $form('<button' . ($k === $b['orders'] ? " class='on' aria-pressed='true'" : " class='ghost'") . '>' . ui_icon(['men' => 'users', 'terms' => 'heart', 'quiet' => 'lock'][$k], 20) . "<b>{$or['name']}</b><small>{$or['line']}</small></button>", ['do' => 'orders', 'orders' => $k]);
    }
    $o .= '</div><p class=\'tip\'>' . e($about['gangsters']['boss']) . ', of ' . e(racket_mob($about)) . ', likes ' . ['hot' => 'to break things', 'rich' => 'to buy people', 'sly' => 'to tell tales to the police'][$about['gangsters']['temper']] . '.</p>';
    $free = array_filter($crew, fn (array $m): bool => outfit_state($m, $now) === 'free' && (int)$m['paid_until'] > $now);
    if ($x['guard'] !== null) {
        $g = $x['guard'];
        $o .= "<div class='posted'>" . art_face_img((int)$g['face'], 52) . '<p><b>' . e($g['name']) . '</b> is on the corner.<small>' . racket_post_says($g['trade']) . '</small></p>' . $form("<button class='ghost'>Bring back</button>", ['do' => 'unpost']) . '</div>';
    } elseif ($free) {
        $o .= $form("<label for='who-{$id}'>Put somebody on the corner</label><span class='pair'><select name='who' id='who-{$id}'>" . implode('', array_map(fn (array $m): string => "<option value='{$m['id']}'>" . e($m['name']) . ', ' . lcfirst(MCC_OUTFIT_TRADES[$m['trade']]['name']) . ': ' . lcfirst(racket_post_says($m['trade'])) . '</option>', $free)) . "</select><button class='ghost'>Post them</button></span><small>They run no errands while they are there, and want their wage.</small>", ['do' => 'post'], 'post');
    } else {
        $sent = array_filter($crew, fn (array $m): bool => (int)($m['posted'] ?? 0) === $id);
        $o .= $sent ? "<p class='quiet'>" . e(reset($sent)['name']) . " should be on the corner, and is in a cell or wants paying. <a href='outfit.php'>Your outfit</a></p>" : "<p class='quiet'>There is nobody on the corner. <a href='outfit.php'>" . ($crew ? 'Your outfit is busy' : 'Hire somebody') . '</a></p>';
    }
    if ($x['watch']) {
        $o .= "<p class='quiet'>Watching it for you: " . implode(', ', array_map(fn (array $m): string => "<a href='viewuser.php?u={$m['userid']}'>" . e($m['username']) . '</a>', $x['watch'])) . '.</p>';
    }
    $o .= '</section>';
    if ($rack !== null) {
        $o .= "<details id='change'><summary>Run something else here</summary>" . racket_choose($b, $x, $unit, $form, true) . '</details>';
    }
    return $o . "<details id='leave'><summary>Give the block up</summary><p class='quiet'>You take what is in the till, and " . e(racket_mob($about)) . ' move back in tonight.</p>' . $form("<button class='danger'>Walk away from " . e($about['name']) . '</button>', ['do' => 'leave']) . '</details>';
}

function racket_post_says(string $trade): string
{
    return ['bruiser' => 'Harder to shift', 'lookout' => 'The law learns less', 'bookkeeper' => 'A tenth more in the till', 'fixer' => 'The street minds less', 'driver' => 'The till holds half as much again'][$trade] ?? 'Harder to shift';
}

/** The rackets there are, and how each would do here. */
function racket_choose(array $b, array $x, int $unit, callable $form, bool $change): string
{
    $about = racket_block($b['id']);
    $cost = money_formatter((int)round($unit * MCC_RACKET_SETUP));
    $order = ['best' => 0, 'fine' => 1, 'poor' => 2];
    $all = MCC_RACKETS;
    uksort($all, fn (string $p, string $q): int => $order[racket_suit($p, $about['kind'])] <=> $order[racket_suit($q, $about['kind'])]);
    $o = "<section class='choose'>" . ($change ? '' : '<h5>What will you run here?</h5>') . "<p class='quiet'>Setting up costs {$cost}." . ($change ? ' What is in the till is yours first.' : '') . '</p><ul>';
    foreach ($all as $k => $r) {
        if ($k === $b['racket']) {
            continue;
        }
        $suit = racket_suit($k, $about['kind']);
        $day = (int)round($unit * $r['pay'] / 100 * MCC_RACKET_SUIT[$suit] / 100 * 0.93);
        $law = $r['eyes'] < 0 ? 'none' : ($r['eyes'] < 6 ? 'little' : ($r['eyes'] < 10 ? 'some' : 'a lot'));
        $o .= '<li>' . ui_icon($r['icon'], 26) . "<div><b>{$r['name']}</b> " . ['best' => "<span class='tag good'>Suits the street</span>", 'fine' => '', 'poor' => "<span class='tag bad'>Wrong street</span>"][$suit] . "<p>{$r['line']} {$r['rule']}</p><small>Full in {$r['hours']} hours. About " . money_formatter($day) . " a day at most. Interest from the law: {$law}.</small></div>" . $form("<button class='ghost'>Set up</button>", ['do' => 'setup', 'racket' => $k]) . '</li>';
    }
    return $o . '</ul></section>';
}

/** The panel for a block somebody else has. $mine: how many the player holds. */
function racket_panel_other(array $b, array $x, array $me, array $crew, int $mine, ?array $busy, callable $form): string
{
    $now = time();
    $id = $b['id'];
    $about = racket_block($id);
    $unit = racket_unit((int)$me['level'], $x['city_level']);
    $mob = $about['gangsters'];
    $by_mob = $b['userid'] === 0;
    $ours = !$by_mob && (int)$me['gang'] > 0 && $x['gang'] === (int)$me['gang'];
    $lean = $x['lean'];
    $my_lean = $lean !== null && (int)$lean['by_user'] === (int)$me['userid'];
    $who = $by_mob ? e($mob['name']) : "<a href='viewuser.php?u={$b['userid']}'>" . e($x['name']) . '</a>';
    $o = racket_head($about, 'Held by <b>' . $who . '</b>' . (!$by_mob ? ' since ' . date('j F', $b['since']) : ''));
    if ($by_mob) {
        $o .= "<div class='boss'>" . art_face_img(MCC_OUTFIT_FACES + 200000000 + $b['city'] * 10 + $about['mob'], 76) . '<p><b>' . e($mob['boss']) . '</b> ' . e($mob['line']) . '</p></div>';
    }
    if ($ours) {
        $watching = in_array((int)$me['userid'], array_map(fn (array $m): int => (int)$m['userid'], $x['watch']), true);
        $o .= '<p>One of your own' . ($b['racket'] !== '' ? ', running ' . lcfirst(MCC_RACKETS[$b['racket']]['name']) : '') . '. On Monday it is worth ' . money_formatter(turf_block_pay($x['city_level'])) . ' to the vault.</p>'
            . $form("<button class='ghost'>" . ($watching ? 'Stop watching it' : 'Watch it for them') . '</button><small>' . ($watching ? 'You are one of the reasons nobody tries' : 'Adds ' . MCC_GRIP['mind'] . ' to its grip. You can watch one block at a time') . '</small>', ['do' => $watching ? 'unmind' : 'mind'], 'row');
    }
    $o .= racket_people($about, $by_mob ? 30 : $b['good'] / 100);
    $best = array_filter(MCC_RACKETS, fn (array $r): bool => in_array($about['kind'], $r['best'], true));
    if (!$ours) {
        $o .= "<p class='worth'>An ordinary day here is worth about <b>" . money_formatter($unit) . '</b> to you' . ($best ? '. Best for: ' . implode(', ', array_map(fn (array $r): string => lcfirst($r['name']), array_slice($best, 0, 3))) : '') . ($about['grade'] === 'heart' ? '. It is their best corner, and pays a tenth more' : '') . '.</p>';
    }
    if ($lean !== null && !$my_lean) {
        $l = e($lean['by_name']);
        $o .= "<section class='alarm bad'><h5>" . ui_icon('swords', 20) . "{$l} " . ((int)$lean['by_user'] > 0 ? 'is' : 'are') . ' leaning on it</h5>' . racket_moves($lean, false) . "<p class='quiet'>" . (3 - $lean['moves']) . ' of three moves to come.</p>' . ((int)$me['gang'] > 0 ? $form("<button class='ghost'>Stand with your own</button><small>" . racket_energy($me, MCC_LEAN_HAND[0]) . ' energy. For whichever side is your gang</small>', ['do' => 'stand'], 'row') : '') . '</section>';
        return $o;
    }
    if ($ours) {
        return $o;
    }
    $why = $my_lean ? null : racket_refusal($b, $x, $me, $mine, $now);
    $why ??= !$my_lean && $busy !== null ? 'You are leaning on ' . racket_block((int)$busy['block'])['name'] . '. One at a time.' : null;
    $why ??= racket_absent($me, $b['city']);
    $o .= "<section class='take'><h5>" . ($my_lean ? 'You are leaning on it' : 'Take it') . '</h5>';
    $dmg = $my_lean ? $lean['dmg'] : 0;
    if ($by_mob) {
        $grip = MCC_LEAN_GRIP[$about['grade']];
        $o .= "<div class='gauge'><span>Their grip: " . ['loose' => 'loose', 'firm' => 'firm', 'heart' => 'this is home to them'][$about['grade']] . '</span><b>' . max(0, $grip - $dmg) . "</b><span class='bar' style='--v:" . max(0, $grip - $dmg) . "%;--c:var(--bad)'><i></i></span><small>Three moves to break it. A move takes about " . MCC_LEAN_HIT[0] . ', half again if it gets past them, half if they are ready for it</small></div>';
    } else {
        $o .= "<p>Three moves, " . (int)(MCC_LEAN_GAP / 3600) . ' hours apart, against whatever they have put into it. They will be told before the first.' . ($my_lean && $dmg > 0 ? " You have taken {$dmg} off their grip so far." : '') . '</p>';
    }
    $o .= $my_lean ? racket_moves($lean, false) : '';
    if ($why !== null) {
        return $o . "<p class='why'>" . ui_icon('lock', 18) . '<span>' . e($why) . '</span></p></section>';
    }
    if ($by_mob) {
        $o .= racket_sign($b, $about, $my_lean ? $lean['moves'] : 0, (bool)array_filter($crew, fn (array $m): bool => $m['trade'] === 'lookout' && (int)$m['paid_until'] > $now));
    }
    if ($my_lean && $lean['opens'] > $now) {
        $o .= "<p class='wait'>" . ui_icon('clock', 20) . '<span>' . ($lean['moves'] === 0 ? 'They know. Your first move' : 'Let that sink in. The next move') . ' in <b>' . city_clock($lean['opens'] - $now, true) . '</b></span></p>';
    } elseif (!$by_mob && !$my_lean) {
        $o .= pact_warning((int)$me['gang'], (int)$x['gang']) . $form("<button class='big'>Send word</button><small>Your first move opens at " . date('H:i', $now + MCC_LEAN_GAP) . '</small>', ['do' => 'lean', 'move' => 'word'], 'row');
    } else {
        $cost = racket_move_cost($me, $unit);
        $price = ['muscle' => "{$cost['muscle']} energy", 'money' => money_formatter($cost['money']), 'whisper' => "{$cost['whisper']} brave"];
        $o .= "<div class='stances'>";
        foreach (MCC_LEAN_MOVES as $k => $m) {
            $o .= $form("<button class='ghost'>" . ui_icon($m['icon'], 22) . "<b>{$m['name']}</b><small>{$m['line']}. Gets past " . racket_relies((string)array_search($k, array_map(fn (array $o): string => $o['weak'], MCC_LEAN_ORDERS), true)) . "</small><em>{$price[$k]}</em></button>", ['do' => 'lean', 'move' => $k]);
        }
        $o .= '</div>' . ($my_lean ? '' : "<p class='quiet'>Muscle frightens the street and money pleases it. A word to the law brings the law. You will have to live with whichever it was.</p>");
    }
    return $o . ($my_lean ? $form("<button class='linkish'>Leave them to it</button>", ['do' => 'drop']) : '') . '</section>';
}

/** What can be seen of how a mob is holding a block: plainly where they are careless, or by what it is not. */
function racket_sign(array $b, array $about, int $move, bool $lookout): string
{
    $r = art_random($b['id'] * 3 + $move * 17 + crc32($b['orders']) % 997);
    $r(0, 1);
    if ($about['grade'] === 'loose' || ($about['grade'] === 'firm' && $lookout)) {
        $say = racket_words()['signs'][$b['orders']][$r(0, 3)];
        return "<p class='sign'>" . ui_icon('eye', 20) . '<span>' . ($about['grade'] === 'firm' ? '<b>Your lookout has been past.</b> ' : '<b>From across the road.</b> ') . e($say) . '</span></p>';
    }
    $not = array_values(array_diff(array_keys(MCC_LEAN_ORDERS), [$b['orders']]))[$r(0, 1)];
    return "<p class='sign'>" . ui_icon('eye', 20) . '<span><b>From across the road.</b> ' . ['men' => 'Nobody on the doors at all. They are relying on something else.', 'terms' => 'The shopkeepers look at their feet. It is not friendship that holds this street.', 'quiet' => 'A constable went by writing things down. Whatever they have, it is not the law.'][$not] . ($about['grade'] === 'firm' ? ' A lookout in your outfit could tell you more.' : '') . '</span></p>';
}

/** Everything the player holds, in every city, as a list to work down. */
function racket_book(array $mine, array $x, array $me, int $places, callable $form): string
{
    $now = time();
    $o = "<ul class='book'>";
    foreach ($mine as $id => $b) {
        $about = racket_block($id);
        $holds = racket_hours($b, $x[$id]);
        $full = $holds > 0 ? min(100, (int)round($b['filled'] / $holds * 100)) : 0;
        $tags = [];
        if ($x[$id]['lean'] !== null) {
            $tags[] = "<span class='tag bad'>" . e($x[$id]['lean']['by_name']) . '</span>';
        }
        if ($b['raid_at'] > 0 && $b['raid_told'] > 0) {
            $tags[] = "<span class='tag bad'>Raid at " . date('H:i', $b['raid_at']) . '</span>';
        }
        if ($b['inc'] !== '') {
            $tags[] = "<span class='tag gold'>Wants a word</span>";
        }
        if ($b['shut_until'] > $now) {
            $tags[] = "<span class='tag'>Shut until " . date('H:i', $b['shut_until']) . '</span>';
        }
        $o .= '<li>' . ui_icon($b['racket'] === '' ? 'flag' : MCC_RACKETS[$b['racket']]['icon'], 26) . "<p><a href='turf.php?block={$id}#block'>" . e($about['name']) . '</a><small>' . e(city_name($b['city'])) . '. ' . ($b['racket'] === '' ? 'Nothing running' : MCC_RACKETS[$b['racket']]['name']) . '</small>' . implode(' ', $tags) . "</p><div class='fill'><b>" . money_formatter(racket_till($b)) . "</b><span class='bar' style='--v:{$full}%'><i></i></span></div></li>";
    }
    $room = $places - count($mine);
    if ($room > 0) {
        $o .= "<li class='room'>" . ui_icon('flag', 26) . '<p><b>Room for ' . ($room === 1 ? 'one more' : "{$room} more") . '</b><small>Take one off somebody</small></p></li>';
    }
    return $o . '</ul>';
}

/** What came of pressing a button, as an outcome card. $out is what the function in Rackets.php returned. */
function racket_said(string $do, array|string $out, int $block): string
{
    if (is_string($out)) {
        return play_outcome('info', 'Not now', e($out));
    }
    $about = $block > 0 ? racket_block($block) : null;
    $name = e($about['name'] ?? '');
    $mob = $about !== null ? e(racket_mob($about)) : '';
    if ($do === 'collect') {
        return play_outcome($out['item'] !== '' ? 'jackpot' : 'win', count($out['lines']) === 1 ? 'Collected' : count($out['lines']) . ' tills, one coat', implode('<br>', array_map('e', $out['lines'])) . ($out['kept'] > 0 ? '<br>Whoever brought it kept ' . money_formatter($out['kept']) . '.' : '')
            . ($out['cool'] > 0 ? '<br>Some of your own heat came out in the wash.' : '') . ($out['influence'] ? '<br>Your gang has ' . array_sum($out['influence']) . ' more influence.' : ''), ['money' => $out['money'], 'item' => $out['item']]);
    }
    if ($do === 'answer') {
        return play_outcome($out['good'] < 0 ? 'lose' : 'win', e($out['title']), e($out['text']) . racket_shift($out['good'], $out['eyes'], $out['till']), $out['gains']);
    }
    if ($do === 'lean' && isset($out['sent'])) {
        return play_outcome('info', 'They know you are coming', "Your first move on {$name} opens at " . date('H:i', $out['opens']) . '. Until then they can put their house in order, and so can you.');
    }
    if ($do === 'lean') {
        $orders = racket_relies($out['orders']);
        $how = ['stopped' => "They were ready for that: {$orders}.", 'past' => 'They were relying on ' . $orders . ', and it was no use at all.', 'even' => "They had {$orders}. It was a fair fight."][$out['how']];
        $text = $how . " That took {$out['hit']} off their grip.";
        if ($out['won']) {
            return play_outcome('jackpot', "{$name} is yours", "{$how} The last of them walked off down the middle of the road. Nobody will move on you here for " . (int)(MCC_LEAN_SAFE / 3600) . ' hours. ' . (($out['war'] ?? 0) > 0 ? "{$out['war']} points in the war. " : '') . 'Now choose what to run.', $out['gains']);
        }
        return $out['over'] ? play_outcome('lose', 'They held', $text . " {$out['left']} left, and you are out of moves. " . ($out['from'] > 0 ? 'Leave it a day or two.' : 'Try again in ' . (int)(MCC_LEAN_AGAIN / 3600) . ' hours, or try next door.'), $out['gains'])
            : play_outcome($out['how'] === 'stopped' ? 'lose' : 'win', ['stopped' => 'Seen off', 'past' => 'That hurt them', 'even' => 'They felt that'][$out['how']], $text . " {$out['left']} left.", $out['gains']);
    }
    return match ($do) {
        'setup' => play_outcome('win', 'Open for business', 'The first of it is in the till within the hour. Come back before it is full.', ['money' => $out['money']]),
        'rate' => play_outcome('info', 'The word has gone round', 'They know what you want from now on.'),
        'orders' => play_outcome('info', 'Orders given', "Everybody on {$name} knows what to do, whether you are there or not."),
        'walk' => play_outcome('win', "A walk down {$name}", 'You ask after a mother, a knee and a budgerigar.' . racket_shift(MCC_RACKET_WALK[1], 0, 0), $out),
        'treat' => play_outcome('win', 'They will remember that', ['Coal for everyone, and nobody saw who sent it. Everybody saw.', 'A new door for the one who lost theirs.', 'Oranges for the whole street, in the middle of the week.', 'You paid for a wake. It was a good one.'][random_int(0, 3)] . racket_shift(MCC_RACKET_TREAT[1], 0, 0), $out),
        'beat' => play_outcome('win', 'An understanding', 'The constable has something in his eye until ' . date('l H:i', $out['until']) . '.', ['money' => $out['money']]),
        'blinds' => play_outcome('info', 'Blinds down', "There is nothing to see on {$name} until " . date('l H:i', $out['until']) . '.'),
        'stock' => play_outcome('win', 'Your own label', e($out['label']) . ' is behind the bar for three days. A quarter more in the till.'),
        'post' => play_outcome('win', 'On the corner', e($out['name']) . " has turned their collar up and is leaning on the lamp post at {$name}."),
        'unpost' => play_outcome('info', 'Off the corner', 'They are back with the rest of your outfit.'),
        'mind' => play_outcome('win', 'You are watching it', "Anybody looking at {$name} is now looking at you as well."),
        'unmind' => play_outcome('info', 'You have moved on', 'They will have to do without you.'),
        'leave' => play_outcome('info', "{$name} is not yours any more", ucfirst($mob) . ' are back by nightfall.', ['money' => $out['money']]),
        'drop' => play_outcome('info', 'Left alone', 'You had better things to do.'),
        'stand' => play_outcome('win', 'You were seen', $out['side'] === 'by' ? 'Your side looks bigger. The next move will tell more.' : "Up to {$out['worth']} points of grip won back.", ['energy' => $out['energy']]),
        default => '',
    };
}

/** What a choice did, in words: " They think better of you. The law is more interested." */
function racket_shift(int $good, int $eyes, int $till): string
{
    $o = [];
    if ($good !== 0) {
        $o[] = 'The street ' . ($good > 0 ? '+' : '&minus;') . abs($good);
    }
    if ($eyes !== 0) {
        $o[] = 'the law ' . ($eyes > 0 ? '+' : '&minus;') . abs($eyes);
    }
    if ($till !== 0) {
        $o[] = $till > 0 ? 'something in the till' : 'a little less in the till';
    }
    return $o ? ' <small>' . ucfirst(implode(', ', $o)) . '.</small>' : '';
}
