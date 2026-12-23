<?php
declare(strict_types=1);

/** LMCodes: the pages about Blackmoor. inside.php shows one of these at a time; what is done on them goes to yard_post(). */
const MCC_YARD_TABS = ['wing' => 'The wing', 'people' => 'People', 'cell' => 'Your cell', 'trade' => 'The trade', 'with' => 'Together', 'wall' => 'The way out'];

/** A form on inside.php that carries the turn, so that a second press is known for one. */
function yard_form(array $p, string $tab, string $do, string $inner, array $hidden = [], string $class = ''): string
{
    static $token = null;
    $token ??= request_csrf_code('inside');
    return play_form("inside.php?t={$tab}", 'inside', $inner, ['do' => $do, 'turn' => (int)$p['turn']] + $hidden, $class, $token);
}

/** Whatever was pressed on one of these pages. Null when it is one of the older things, which inside_do() sees to. */
function yard_post(int $userid): ?string
{
    $do = in_str('do', 12, '', $_POST);
    $s = fn (string $k, int $max = 12): string => in_str($k, $max, '', $_POST);
    $n = fn (string $k): int => in_int($k, 0, $_POST);
    $work = match ($do) {
        'go' => fn (array &$p, array &$y): string => yard_go($p, $y, $s('place')),
        'take' => fn (array &$p, array &$y): string => yard_take($p, $y, $s('scene', 20), $n('way')),
        'dine' => fn (array &$p, array &$y): string => yard_dine($p, $y, $s('table')),
        'answer' => fn (array &$p, array &$y): string => yard_answer($p, $y, $s('how')),
        'talk' => fn (array &$p, array &$y): string => yard_talk($p, $y, $s('who'), $n('step'), $n('way')),
        'fit' => fn (array &$p, array &$y): string => yard_fit($p, $y, $s('what'), $s('which')),
        'name' => fn (array &$p, array &$y): string => yard_christen($y, $s('name', 20)),
        'get' => fn (array &$p, array &$y): string => yard_buy($p, $y, $s('good'), $n('n')),
        'sell' => fn (array &$p, array &$y): string => yard_sell($p, $y, $s('to'), $s('good'), $n('n')),
        'sit' => fn (array &$p, array &$y): string => yard_sit($p, $y, $n('n'), $n('table')),
        'lay' => fn (array &$p, array &$y): string => yard_put_down($p, $y, $n('table'), $s('l0', 1) . $s('l1', 1) . $s('l2', 1)),
        'plan' => fn (array &$p, array &$y): string => yard_plan($p, $y, $s('what'), $s('watch'), $s('with')),
        'join' => fn (array &$p, array &$y): string => yard_join($p, $y, $n('table'), $s('hands')),
        'stand' => fn (array &$p, array &$y): string => yard_stand_by($p, $y, $n('who')),
        default => null,
    };
    return $work === null ? null : yard_do($userid, $n('turn'), $work);
}

/** "in 6 minutes", to the next bell. */
function yard_next_bell(): string
{
    $m = (int)ceil(((yard_bell() + 1) * MCC_YARD_BELL - time()) / 60);
    return $m <= 1 ? 'in a minute' : "in {$m} minutes";
}

/** The guard at a post, if this player has learned it: a small line with a face, or that they do not know. */
function yard_post_html(array $y, int $bell, string $post): string
{
    if (!yard_knows($y, $bell, $post)) {
        return "<span class='post'><i aria-hidden='true'>?</i>You do not know who has this post</span>";
    }
    $g = yard_guard($bell, $post);
    return $g === '' ? "<span class='post none'>Nobody has this post</span>" : "<span class='post'>" . yard_face($g, 26) . e(yard_person($g)['name']) . ' is on</span>';
}

// ---- the wing

function yard_wing_html(array $p, array $y): string
{
    $words = '';
    foreach ($y['note'] as $l) {
        $words .= is_array($l) ? "<p class='hail'>" . yard_face($l[0], 44) . '<span>' . e($l[1]) . '</span></p>' : '<p>' . e($l) . '</p>';
    }
    $out = $words !== '' ? "<div class='arrive'>{$words}</div>" : '';
    if ($y['trouble'] !== '') {
        $out .= yard_trouble_html($p, $y);
    }
    $out .= $y['scene'] !== '' ? yard_scene_html($p, $y) : yard_plan_html($p, $y);
    return $out . yard_dinner_html($p, $y);
}

function yard_trouble_html(array $p, array $y, string $tab = 'wing'): string
{
    $c = $y['trouble'];
    $faces = '';
    foreach (yard_words('folk') as $who => $f) {
        $faces .= $f['crowd'] === $c && !yard_out($y, $who) ? yard_face($who, 56) : '';
    }
    return "<section class='trouble'><div>{$faces}</div><h4>" . MCC_YARD_CROWDS[$c][0] . ' ' . ($c === 'window' ? 'has' : 'have') . ' something to say to you</h4><p>A smoke every time that you go anywhere, until it is settled. Somebody else can settle it for you, if they will stand there.</p><div class=\'row\'>'
        . yard_form($p, $tab, 'answer', "<button name='how' value='stand'" . ((int)$p['nerve'] < 2 ? ' disabled' : '') . '>Stand up to them, 2 nerve <small>' . yard_stand_odds($y) . " in 100</small></button><button class='ghost' name='how' value='pay'" . ((int)$p['smokes'] < MCC_YARD_LEAN[2] ? ' disabled' : '') . '>Give them ' . MCC_YARD_LEAN[2] . ' smokes</button>') . '</div></section>';
}

/** The scene a player has walked into, and the ways to take it. */
function yard_scene_html(array $p, array $y, string $tab = 'wing'): string
{
    $key = $y['scene'];
    [$place, $who, $text, $ways] = yard_words('scenes')[$key] ?? [null, [], '', []];
    if ($place === null) {
        return '';
    }
    $faces = implode('', array_map(fn (string $w): string => '<figure>' . yard_face($w, 104) . '<figcaption>' . e(yard_person($w)['name']) . '</figcaption></figure>', $who));
    $do = '';
    foreach ($ways as $i => $w) {
        $no = $w[1] === 0 ? yard_short($p, $y, $w[4]) : null;
        [$odds, $why] = yard_odds($y, $w);
        $do .= "<button name='way' value='{$i}'" . ($no !== null ? ' disabled' : ($i === 0 ? '' : " class='ghost'")) . '><b>' . e($w[0]) . '</b><small>' . ($no !== null ? e($no) : ($w[1] === 0 ? 'That will be that' . yard_cost_words($w[4]) : "{$odds} in 100" . ($why !== '' ? ", {$why}" : ''))) . '</small></button>';
    }
    return "<section class='moment' id='here'><div class='stage'>" . yard_place_art($place) . "<div class='cast'>{$faces}</div></div><h4>" . MCC_YARD_PLACES[$place] . "</h4><p class='tell'>" . e($text) . '</p>'
        . yard_form($p, $tab, 'take', "<div class='takes'>{$do}</div>", ['scene' => $key]) . '</section>';
}

/** What a certain way takes, said beside it: ", for 3 smokes". */
function yard_cost_words(string $fx): string
{
    $out = [];
    foreach (yard_fx($fx) as [$k, $of, $n]) {
        if ($n < 0 && in_array($k, ['sm', 'nv', 'g'], true)) {
            $out[] = -$n . ' ' . ($k === 'sm' ? ($n === -1 ? 'smoke' : 'smokes') : ($k === 'nv' ? 'nerve' : $of));
        }
    }
    return $out ? ', for ' . implode(' and ', $out) : '';
}

/** The four places as rooms on a plan, with whoever is standing in them. */
function yard_plan_html(array $p, array $y): string
{
    $bell = yard_bell();
    $been = $y['bell'] >= $bell || $y['at_bell'] === $bell;
    $deal = yard_deal($y, $bell);
    $rooms = '';
    foreach (yard_about($y, $bell, $deal) as $place => $who) {
        $faces = implode('', array_map(fn (string $w): string => yard_face($w, 46), $who));
        $names = implode(', ', array_map(fn (string $w): string => yard_person($w)['name'], $who));
        $rooms .= "<li class='room {$place}'>" . yard_place_art($place) . "<div class='in'><b>" . MCC_YARD_PLACES[$place] . "</b><span class='faces'>{$faces}</span><small>" . ($names !== '' ? e($names) : 'Nobody you can see') . '</small>' . yard_post_html($y, $bell, $place)
            . ($been ? '' : yard_form($p, 'wing', 'go', "<button aria-label='Go to " . lcfirst(MCC_YARD_PLACES[$place]) . "'>Go</button>", ['place' => $place])) . '</div></li>';
    }
    return "<section class='plan-of'><h4>" . ($been ? 'The next bell goes ' . yard_next_bell() : 'The bell has gone') . "</h4><p class='quiet'>" . ($been ? 'You have been somewhere this bell. Eat, talk to somebody, or see to your cell.' : 'You can be in one place until the next, ' . yard_next_bell() . '. Something is going on in all of them. The laundry shift, the weights and the hole in the floor are under The way out.') . "</p><ul class='rooms'>{$rooms}</ul></section>";
}

function yard_dinner_html(array $p, array $y): string
{
    $hungry = yard_hungry($y);
    $sat = ['w' => 'window', 's' => 'steam', 'c' => 'choir', 'a' => 'alone'][substr($y['sat'], -1)] ?? '';
    $seat = yard_seat($y);
    if (!$hungry) {
        return "<section class='dinner'><h4>Dinner</h4><p class='quiet'>You sat " . ($sat === 'alone' ? 'by yourself' : 'with ' . lcfirst(MCC_YARD_CROWDS[$sat][0] ?? 'nobody')) . '. They ring again at ' . date('H:i', $y['dined'] + MCC_YARD_DINNER) . ', if you are still here.</p></section>';
    }
    $rows = '';
    $offer = yard_tonight(yard_bell());
    foreach (MCC_YARD_CROWDS as $c => [$name, , $worth, $what]) {
        $faces = '';
        foreach (yard_words('folk') as $who => $f) {
            $faces .= $f['crowd'] === $c && !yard_out($y, $who) ? yard_face($who, 64) : '';
        }
        $rows .= "<li><div class='table'><span class='faces'>{$faces}</span></div><div><b>{$name}</b>" . ($seat === $c ? "<span class='tag good'>Your place</span>" : ($sat === $c ? "<span class='tag'>Last time</span>" : '')) . "<p>{$what} " . yard_likes_crowd($y["c_{$c}"]) . "</p><p class='tonight'>Tonight " . e($offer[$c][0]) . ".</p><small>Four dinners in six makes a place here. {$worth}</small></div>"
            . ($y['trouble'] === $c ? "<span class='quiet'>Not tonight</span>" : yard_form($p, 'wing', 'dine', "<button class='ghost' name='table' value='{$c}' aria-label='Sit with " . lcfirst($name) . "'>Sit here</button>")) . '</li>';
    }
    return "<section class='dinner'><h4>Dinner</h4><p class='quiet'>Where will you sit? The other two tables will see.</p><ul>{$rows}</ul>" . yard_form($p, 'wing', 'dine', "<button class='ghost' name='table' value='alone'>Eat by yourself</button><small>Nobody minds. Nobody notices, except for something small, behind the pipe.</small>") . '</section>';
}

// ---- the people

function yard_people_html(array $p, array $y): string
{
    $bell = yard_bell();
    $out = '';
    foreach (['window', 'steam', 'choir', ''] as $c) {
        $rows = '';
        foreach (yard_words('folk') as $who => $f) {
            if ($f['crowd'] !== $c) {
                continue;
            }
            $mine = $y['folk'][$who] ?? [];
            $arc = yard_arc($y, $who);
            $did = yard_memory($mine);
            $did = str_starts_with((string)($mine['m'] ?? ''), 'b.') ? str_replace(' them', ' ' . $f['he'][1], $did) : $did;
            $has = $f['he'][0] === 'they' ? 'have' : 'has';
            $talk = '';
            if ($arc['why'] === '') {
                [$ask, $one, $two] = $f['arc'][$arc['step']];
                foreach ([$one, $two] as $i => $w) {
                    $no = yard_short($p, $y, $w[1]);
                    $talk .= yard_form($p, 'people', 'talk', "<button class='ghost'" . ($no !== null ? ' disabled' : '') . '>' . e($w[0]) . '<small>' . ($no !== null ? e($no) : ltrim(yard_cost_words($w[1]), ', ')) . '</small></button>', ['who' => $who, 'step' => $arc['step'], 'way' => $i]);
                }
                $talk = "<div class='ask'><p>" . e($ask) . "</p><div class='row'>{$talk}</div></div>";
            }
            $steps = '';
            for ($i = 0; $i < $arc['of']; $i++) {
                $steps .= '<i' . ($i < $arc['step'] ? " class='on'" : '') . '></i>';
            }
            $rows .= "<li" . (yard_out($y, $who) ? " class='gone'" : '') . '>' . yard_face($who, 88) . '<div><b>' . e($f['name']) . "</b><span class='steps' role='img' aria-label='{$arc['step']} of {$arc['of']} conversations'>{$steps}</span><p>" . e($f['who']) . '</p><p class=\'said\'>' . ucfirst($f['he'][0]) . ' ' . ($f['he'][0] === 'they' ? str_replace(['would like', 'is ', 'has '], ['would like', 'are ', 'have '], yard_likes((int)($mine['s'] ?? 0))) : yard_likes((int)($mine['s'] ?? 0))) . ($did !== '' ? ', and ' . ($has === 'have' ? 'remember' : 'remembers') . ' that you ' . e($did) : '') . '.'
                . ($arc['step'] > 0 || ($mine['s'] ?? 0) >= 8 ? ' ' . ucfirst($f['he'][0]) . ' ' . ($has === 'have' ? 'want' : 'wants') . ' ' . e(lcfirst($f['want'])) : '') . '</p>'
                . ($talk !== '' ? $talk : "<p class='quiet'>" . e($arc['why']) . '</p>') . '</div></li>';
        }
        $out .= "<section class='crowd'><h4>" . ($c === '' ? 'The guards' : MCC_YARD_CROWDS[$c][0]) . "</h4><p class='quiet'>" . ($c === '' ? 'Four of them, for five posts.' : MCC_YARD_CROWDS[$c][3] . ' ' . yard_likes_crowd($y["c_{$c}"])) . "</p><ul>{$rows}</ul></section>";
    }
    return "<p class='quiet'>You can hear somebody out " . max(0, MCC_YARD_TALKS - $y['talks']) . ' more ' . (MCC_YARD_TALKS - $y['talks'] === 1 ? 'time' : 'times') . " this sentence. They will know you next time.</p>{$out}";
}

// ---- the cell

function yard_cell_html(array $p, array $y, bool $in): string
{
    $out = yard_cell_art($y, (int)$p['sentences']) . "<h4 class='cell-name'>" . yard_cell_name(yard_kept($y)) . "</h4><p class='quiet'>Whoever has it while you are away leaves it as they found it. Gussie sees to that.</p>";
    if ($in && $y['mouse'] === '?') {
        $out .= "<div class='mouse-is'><p><b>There is a mouse.</b> It came for the crumbs, and has stayed for the company. It has no name.</p>" . yard_form($p, 'cell', 'name', "<label for='mouse'>Call it</label><input id='mouse' name='name' maxlength='14' autocomplete='off' required /><button>That is its name</button>") . "<small>Only you will ever see it.</small></div>";
    }
    if ($in) {
        $rows = '';
        foreach (MCC_YARD_THINGS as $k => [$cost, $name, $what, $does]) {
            $has = $y['cell'][$k] ?? null;
            $no = (int)$p['smokes'] < $cost ? ' disabled' : '';
            $pick = '';
            if ($k === 'poster') {
                foreach (MCC_YARD_POSTERS as $w => $n) {
                    $pick .= $has === $w ? '' : "<button class='ghost' name='which' value='{$w}'{$no}>{$n}</button>";
                }
            }
            $rows .= "<li><div><b>{$name}</b><span class='cost'>{$cost} smokes</span><p>{$what} {$does}</p></div>" . ($has !== null && $k !== 'poster' ? "<span class='tag good'>Yours</span>" : yard_form($p, 'cell', 'fit', $pick !== '' ? $pick : "<button class='ghost'{$no} aria-label='Get " . lcfirst($name) . "'>Get it</button>", ['what' => $k])) . '</li>';
        }
        $out .= "<section class='fit'><h4>What can be had</h4><ul>{$rows}</ul></section>";
    }
    $keeps = '';
    foreach (array_keys($y['cell']) as $k) {
        $who = substr($k, 2);
        if (str_starts_with($k, 'k_') || str_starts_with($k, 'f_')) {      // finished with somebody; or from the first time (Arrest.php)
            [$name, $words] = $k[0] === 'k' ? yard_person($who)['keep'] : (yard_words('first')['who'][$who]['ways'][0][3] ?? ['Something small', '']);
            $keeps .= '<li><b>' . e($name) . '</b><p>' . e($words) . '</p></li>';
        } elseif (str_starts_with($k, 'o_')) {
            $keeps .= '<li><b>A photograph of ' . e(yard_person($who)['name']) . '</b><p>' . 'Outside, in daylight, squinting.' . '</p></li>';
        }
    }
    return $out . "<section class='keeps'><h4>Given to you</h4>" . ($keeps !== '' ? "<ul>{$keeps}</ul>" : "<p class='quiet'>Nothing yet. All twelve of them have something that they would give to the right person.</p>") . '</section>';
}

// ---- the trade

/** The hour's six bells and five posts, as far as this player knows them. */
function yard_rounds_html(array $y): string
{
    $bell = yard_bell();
    $head = '';
    foreach (MCC_YARD_POSTS as $post) {
        $head .= '<th scope=\'col\'>' . ['yard' => 'Yard', 'laundry' => 'Laundry', 'library' => 'Library', 'pen' => 'Pen', 'gate' => 'Gate'][$post] . '</th>';
    }
    $rows = '';
    for ($i = 0; $i < 6; $i++) {
        $b = $bell + $i;
        $cells = '';
        foreach (MCC_YARD_POSTS as $post) {
            $told = $i === 1 && yard_seat($y) === 'choir' || $post === 'gate' && isset($y['cell']['mirror']);
            $g = yard_guard($b, $post);
            $cells .= yard_knows($y, $b, $post) || $told && yard_week($b) === yard_week($bell) ? ($g === '' ? "<td class='free'>nobody</td>" : '<td>' . yard_face($g, 30, true) . '</td>') : "<td class='q'><span aria-label='not known'>?</span></td>";
        }
        $rows .= '<tr' . ($i === 0 ? " class='now'" : '') . '><th scope=\'row\'>' . ($i === 0 ? 'Now' : date('H:i', $b * MCC_YARD_BELL)) . "</th>{$cells}</tr>";
    }
    return "<table class='rounds'><tr><td></td>{$head}</tr>{$rows}</table>";
}

function yard_trade_html(array $p, array $y): string
{
    $bell = yard_bell();
    $have = $y['goods'];
    $trouble = $y['trouble'];
    $n = fn (int $most, string $label): string => "<select name='n' aria-label='{$label}'>" . implode('', array_map(fn (int $i): string => "<option>{$i}</option>", range(1, max(1, min(MCC_YARD_LOT, $most))))) . '</select>';
    $rows = '';
    $room = yard_room($y);
    foreach (MCC_YARD_GOODS as $k => [, $name]) {
        $ask = yard_ask($y, $k, $bell);
        $next = yard_seat($y) === 'steam' ? yard_ask($y, $k, (intdiv($bell, MCC_YARD_PRICE) + 1) * MCC_YARD_PRICE) : 0;
        $bids = '';
        foreach (MCC_YARD_CROWDS as $c => [$cname]) {
            [$mad, $tired] = yard_taste($c, yard_week($bell));
            $bids .= "<td class='" . ($k === $mad ? 'mad' : ($k === $tired ? 'tired' : '')) . "'>" . yard_bid($c, $k, $bell) . '</td>';
        }
        $rows .= "<tr><th scope='row'>{$name}" . (isset($have[$k]) ? "<small>you have {$have[$k]}</small>" : '') . "</th><td class='ask'>{$ask}" . ($next > 0 ? "<small>then {$next}</small>" : '') . "</td>{$bids}<td class='do'>" . ($y['bought_bell'] === $bell || $room < 1 ? '' : yard_form($p, 'trade', 'get', $n($room, 'How many') . "<button class='ghost' aria-label='Buy " . lcfirst($name) . "'" . ((int)$p['smokes'] < $ask ? ' disabled' : '') . '>Buy</button>', ['good' => $k])) . '</td></tr>';
    }
    $heads = implode('', array_map(fn (array $c): string => "<th scope='col'>" . str_replace(['The ', ' Table'], '', $c[0]) . '</th>', MCC_YARD_CROWDS));
    $sell = '';
    foreach ($have as $k => $many) {
        $to = '';
        foreach (MCC_YARD_CROWDS as $c => [$cname, $place]) {
            $to .= $trouble === $c ? '' : "<button class='ghost' name='to' value='{$c}'>" . str_replace(['The ', ' Table'], '', $cname) . ', ' . yard_bid($c, $k, $bell) . ' each</button>';
        }
        $sell .= "<li><b>{$many} " . lcfirst(MCC_YARD_GOODS[$k][1]) . '</b>' . ($y['bought_bell'] === $bell || $y['sold_bell'] === $bell ? "<span class='quiet'>At the next bell</span>" : yard_form($p, 'trade', 'sell', $n($many, 'How many to sell') . $to, ['good' => $k])) . '</li>';
    }
    $where = '';
    foreach (['yard' => 'The hatch, in the yard', 'library' => 'The Window Table, in the library', 'laundry' => 'The Steam, in the laundry', 'pen' => 'The Choir, in the pen'] as $post => $name) {
        $where .= "<li><b>{$name}</b>" . yard_post_html($y, $bell, $post) . (yard_knows($y, $bell, $post) ? "<span class='risk'>" . yard_search($y, $bell, $post) . ' in 100 of a search</span>' : '') . '</li>';
    }
    return "<div class='trade'><section><h4>The hatch</h4><p class='quiet'>What it asks for one, and what each table gives. Gold is what they are mad about this week; grey is what they have too much of. Prices move every half hour. In smokes.</p>
<div class='wide'><table class='prices'><tr><td></td><th scope='col'>Asks</th>{$heads}<td></td></tr>{$rows}</table></div>" . ($y['bought_bell'] === $bell ? "<p class='quiet'>The hatch is shut until the next bell, " . yard_next_bell() . '.</p>' : ($room < 1 ? "<p class='quiet'>Your pockets are full.</p>" : ''))
        . "</section><section class='pockets'><h4>In your pockets</h4>" . ($sell !== '' ? "<ul>{$sell}</ul>" : "<p class='quiet'>Lint.</p>") . "<p class='quiet'>Room for {$room} more." . (isset($y['cell']['brick']) ? ' Four can stay behind the brick when you go.' : ' Pockets are emptied when you go home. A loose brick would see to that.') . "</p></section>
<section><h4>Who is looking</h4><ul class='where'>{$where}</ul><p class='quiet'>A guard who searches you takes it all, writes it down, and the heat goes up. Mr Colley takes half, and writes nothing down.</p></section>
<section><h4>The rounds</h4><p class='quiet'>The same every hour, until Monday. You learn a post by being there" . (yard_seat($y) === 'choir' ? ', and the Choir tell you the next bell' : '') . '.</p>' . yard_rounds_html($y) . '</section></div>';
}

// ---- together

function yard_with_html(array $p, array $y): string
{
    $me = (int)$y['userid'];
    $t = yard_tables($me);
    $w = yard_words('words');
    $others = yard_others($me);
    $c = MCC_YARD_CARDS;
    people_prime(array_column($others, 'userid'));
    $who = fn (int $id, string $name): string => "<a href='viewuser.php?u={$id}'>" . e($name) . '</a>';
    // who else is here
    $list = '';
    foreach ($others as $o) {
        $o['sat'] = (string)$o['sat'];
        $seat = yard_seat($o);
        $list .= '<li>' . art_face_img((int)$o['userid'], 52) . '<div><b>' . $who((int)$o['userid'], (string)$o['username']) . '</b><small>' . "{$o['jail']} " . ((int)$o['jail'] === 1 ? 'minute' : 'minutes') . ' to go' . ($seat !== '' ? ', eats with ' . lcfirst(MCC_YARD_CROWDS[$seat][0]) : '') . '</small></div>'
            . ($o['trouble'] !== '' ? yard_form($p, 'with', 'stand', "<button" . ((int)$p['nerve'] < MCC_YARD_STAND_NERVE ? ' disabled' : '') . '>Stand by them, ' . MCC_YARD_STAND_NERVE . ' nerve<small>' . MCC_YARD_CROWDS[$o['trouble']][0] . ' will not like it</small></button>', ['who' => $o['userid']]) : '') . '</li>';
    }
    $out = "<section class='others'><h4>Who else is in</h4>" . ($list !== '' ? "<ul>{$list}</ul>" : "<p class='quiet'>No other players, just now. The regulars will play cards with you, and one who likes you will do a job.</p>") . '</section>';
    // cards
    $game = null;
    $job = null;
    foreach ($t['mine'] as $r) {
        $r['kind'] === 'cards' ? $game ??= $r : ($job ??= $r);
    }
    $cards = '';
    if ($game !== null && ($game['state'] === 'deal' || $game['state'] === 'play' && (int)$game['with_id'] === $me)) {
        $hand = $game['state'] === 'deal' ? $game['a'] : $game['b'];
        $lines = '';
        foreach (['First', 'Middle, counts double', 'Last'] as $i => $name) {
            $five = '';
            for ($j = 0; $j < 5; $j++) {
                $five .= "<label><input type='radio' name='l{$i}' value='{$j}' required /><span>{$hand[$j]}</span></label>";
            }
            $lines .= "<fieldset><legend>{$name}</legend>{$five}</fieldset>";
        }
        $cards = '<p>' . ($game['state'] === 'play' ? 'Across from ' . $who((int)$game['made_by'], (string)$game['username']) . ', who has laid theirs.' : 'Your five cards. Lay three.') . " {$game['stake']} smokes each. If you say nothing by " . date('H:i', (int)$game['until']) . ', they are laid for you.</p>' . yard_form($p, 'with', 'lay', "{$lines}<button>Lay them down</button>", ['table' => $game['id']], 'lay');
    } elseif ($game !== null) {
        $cards = '<p>' . ($game['state'] === 'open' ? "Your cards are down for {$game['stake']} smokes, and the chair across from you is empty. A regular takes it at " . date('H:i', (int)$game['until']) . ' if nobody else has.' : e((string)$game['with_name']) . ' has sat down, and is thinking.') . '</p>';
    } else {
        foreach ($t['open'] as $r) {
            $cards .= $r['kind'] === 'cards' ? '<li><b>' . $who((int)$r['made_by'], (string)$r['username']) . "</b><span class='cost'>{$r['stake']} smokes</span>" . yard_form($p, 'with', 'sit', "<button" . ((int)$p['smokes'] < (int)$r['stake'] ? ' disabled' : '') . '>Sit down</button>', ['table' => $r['id'], 'n' => $r['stake']]) . '</li>' : '';
        }
        $cards = ($cards !== '' ? "<ul>{$cards}</ul>" : '') . ((int)$p['smokes'] < $c['min'] ? "<p class='quiet'>You need {$c['min']} smokes to sit down.</p>" : yard_form($p, 'with', 'sit', "<label for='stake'>Smokes</label><input id='stake' type='number' name='n' min='{$c['min']}' max='" . min($c['max'], (int)$p['smokes']) . "' value='" . min(4, (int)$p['smokes']) . "' inputmode='numeric' /><button class='ghost'>Start a table</button>"));
    }
    $out .= "<section class='cards2'><h4>Middle counts double</h4><p class='quiet'>Five cards each, one to nine. Lay three in order. The high card takes each pair, and the middle pair is worth two. {$c['day']} games a day.</p>{$cards}</section>";
    // jobs
    $jobs = '';
    if ($job !== null) {
        $j = $w['jobs'][$job['what']];
        $jobs = "<p><b>{$j[0]}.</b> You are on watch, with " . e($w['watch'][$job['a']][3]) . '. Anybody can take the other half until ' . date('H:i', (int)$job['until']) . '.</p>';
    } else {
        $what = $watch = '';
        $n = 0;
        foreach ($w['jobs'] as $k => $j) {
            $what .= "<label><input type='radio' name='what' value='{$k}'" . ($n++ === 0 ? ' checked' : '') . "/><span><b>{$j[0]}</b>{$j[2]}" . yard_post_html($y, yard_bell(), $j[1]) . '</span></label>';
        }
        foreach ($w['watch'] as $k => $v) {
            $watch .= "<option value='{$k}'>{$v[0]}</option>";
        }
        $with = "<option value=''>any player who will</option>";
        foreach (yard_words('folk') as $k => $f) {
            $with .= $f['crowd'] !== '' && ($y['folk'][$k]['s'] ?? 0) >= MCC_YARD_JOB['likes'] && !yard_out($y, $k) ? "<option value='{$k}'>" . e($f['name']) . ', ' . $w['hands'][yard_habit($k)][3] . '</option>' : '';
        }
        $jobs = yard_form($p, 'with', 'plan', "<div class='pick'>{$what}</div><p class='two'><label>Your watch <select name='watch'>{$watch}</select></label><label>Hands <select name='with'>{$with}</select></label></p><button" . ((int)$p['nerve'] < MCC_YARD_JOB['nerve'] ? ' disabled' : '') . '>Set it up, ' . MCC_YARD_JOB['nerve'] . ' nerve</button>', [], 'job');
    }
    $open = '';
    foreach ($t['open'] as $r) {
        if ($r['kind'] !== 'job') {
            continue;
        }
        $j = $w['jobs'][$r['what']];
        $hands = '';
        foreach ($w['hands'] as $k => $h) {
            $hands .= "<button class='ghost' name='hands' value='{$k}'" . ((int)$p['nerve'] < MCC_YARD_JOB['nerve'] ? ' disabled' : '') . ">{$h[0]}</button>";
        }
        $open .= "<li><b>{$j[0]}</b> with " . $who((int)$r['made_by'], (string)$r['username']) . "<span class='cost'>" . MCC_YARD_JOB['nerve'] . ' nerve</span><p>' . e($j[2]) . ' They have the watch: ' . e($w['watch'][$r['a']][3]) . '. How will you do the hands?</p>' . yard_form($p, 'with', 'join', $hands, ['table' => $r['id']]) . '</li>';
    }
    $o = MCC_YARD_JOB;
    $out .= "<section class='jobs'><h4>A job for two</h4>" . ($open !== '' ? "<ul>{$open}</ul>" : '') . "{$jobs}<p class='quiet'>{$o['base']} in 100 to begin with. {$o['right']} more if the watch suits the guard, {$o['right']} more if the hands suit the watch, and " . -$o['wrong'] . " off for either that is quite wrong. An empty post is as good as the right watch. The one who sleeps standing likes a hymn; work out the others. If it goes wrong it is one more heat each, and no more time. {$o['day']} a day.</p></section>";
    // what happened
    $done = '';
    foreach ($t['done'] as $r) {
        $first = (int)$r['made_by'] === $me;
        $them = $first ? ((int)$r['with_id'] > 0 ? $who((int)$r['with_id'], (string)$r['with_name']) : 'a regular') : $who((int)$r['made_by'], (string)$r['username']);
        $done .= '<li>' . ($r['kind'] === 'cards' ? '<p>' . ($r['result'] === 'level' ? 'Level' : (($r['result'] === 'a') === $first ? 'You won' : 'You lost')) . ", {$r['stake']} smokes, against {$them}</p>" . yard_cards_html($first ? $r['a'] : $r['b'], $first ? $r['b'] : $r['a'], (int)$r['with_id'] > 0 ? e($first ? (string)$r['with_name'] : (string)$r['username']) : 'Regular')
            : "<p>{$w['jobs'][$r['what']][0]}, with {$them}. " . ($r['result'] === 'won' ? 'It came off.' : 'It did not.') . '</p>') . '</li>';
    }
    return $out . ($done !== '' ? "<section class='done2'><h4>Lately</h4><ul>{$done}</ul></section>" : '');
}

// ---- the gate, from outside

function yard_gate_html(array $ir, int $to, string $said): string
{
    $me = (int)$ir['userid'];
    $r = $to > 0 ? yard_prisoner($to) : null;
    $bell = yard_bell();
    $guard = yard_guard($bell, 'gate');
    $out = "<section class='gate'><h4>The hatch in the gate</h4>{$said}<p class='who-on'>" . ($guard === '' ? 'There is nobody on the gate until ' . date('H:i', ($bell + 1) * MCC_YARD_BELL) . '. The hatch is open, and the parcels go in by themselves.'
        : yard_face($guard, 60) . '<span>' . e(yard_person($guard)['name']) . ' has the gate until ' . date('H:i', ($bell + 1) * MCC_YARD_BELL) . '. What is hidden is found ' . yard_gate_odds($guard) . ' times in 100.</span>') . '</p>';
    $no = $to > 0 ? yard_gate_no($ir, $r) : null;
    if ($r === null || $no !== null) {
        $rows = '';
        $in = yard_others($me, 12);
        people_prime(array_column($in, 'userid'));
        foreach ($in as $o) {
            $rows .= '<li>' . art_face_img((int)$o['userid'], 44) . "<a href='inside.php?t=gate&amp;u={$o['userid']}'>" . e($o['username']) . "</a><small>{$o['jail']} min</small></li>";
        }
        return $out . ($no !== null ? "<p class='quiet'>" . e($no) . '</p>' : '') . ($rows !== '' ? "<p>Who is it for?</p><ul class='pick-one'>{$rows}</ul>" : "<p class='quiet'>There are no players in there to send anything to.</p>") . '</section>';
    }
    $token = request_csrf_code('gate');
    $level = (int)$r['level'];
    $rows = '';
    foreach (MCC_YARD_PARCELS as $k => [$name, , $hidden, $what]) {
        $rows .= "<label><input type='radio' name='kind' value='{$k}'" . ($k === 'tin' ? ' checked' : '') . "/><span><b>{$name}</b><em>" . money_formatter(yard_parcel_price($k, $level)) . "</em>{$what}" . ($hidden ? ' <u>Not allowed: searched for.</u>' : '') . '</span></label>';
    }
    $notes = '';
    foreach (yard_words('words')['notes'] as $k => $n) {
        $notes .= "<option value='{$k}'>" . e($n) . '</option>';
    }
    $full = (int)$r['had'] >= MCC_YARD_POST_DAY['to'];
    return $out . "<p class='for'>" . art_face_img((int)$r['userid'], 72) . "<span>For <a href='viewuser.php?u={$r['userid']}'>" . e($r['username']) . "</a>, who has {$r['jail']} " . ((int)$r['jail'] === 1 ? 'minute' : 'minutes') . ' to go.</span></p>'
        . ($full ? "<p class='quiet'>They have had two parcels today, and that is the rule.</p>" : play_form("inside.php?t=gate&u={$r['userid']}", 'gate', "<div class='pick'>{$rows}</div><p class='two'><label>And a note <select name='note'>{$notes}</select></label></p><button>Send it in</button>", ['do' => 'send'], 'job', $token)
        . "<p class='quiet'>A parcel that is found costs you the parcel. It never costs them anything.</p>")
        . "<div class='mind'><h4>Have them looked after</h4><p>A word with Gussie Hale, for this one sentence. Nobody leans on them, and the guards look a little less hard. It does not take a minute off.</p>" . ((int)$r['minder'] ? "<p class='quiet'>Somebody has seen to that.</p>" : play_form("inside.php?t=gate&u={$r['userid']}", 'gate', "<button class='ghost'>Speak to Gussie, " . money_formatter(yard_mind_price($level)) . '</button>', ['do' => 'mind'], '', $token)) . '</div></section>';
}
