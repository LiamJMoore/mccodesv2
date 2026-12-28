<?php
declare(strict_types=1);

/**
 * LMCodes: Old Man Harrow's room (staff_harrow.php), as it looks from his own chair. It only reads. What is done from there is in Harrow.php, HarrowOrders.php, HarrowVault.php, HarrowPlots.php and HarrowTales.php.
 *
 * The room is one page in four corners, so that a phone is not a mile long and no corner asks the database for more than it shows:
 *   fire   what he asks, what comes in and from whom, what they make of him, whoever has had enough, what the city says; and the mirror, last
 *   desk   the letters: what the Dons answered and what may be done about a no, and an envelope for each city
 *   box    the vault, and the three ways to spend it
 *   book   everything he did and had done to him, and those who had enough before
 *
 * The picture is of the hour and of the heat: the fire is the city (harrow_mood()), whoever plots stands outside the door, and there is a sheet over the mirror until he takes it off.
 * Only an administrator sees any of this. What it knows and his ears do not (who is in a plot) it does not show either: harrow_plot_shown() has the last word on that.
 */
const MCC_HARROW_CORNERS = ['fire' => ['The fire', 'What comes in'], 'desk' => ['The desk', 'Letters to the Dons'], 'box' => ['The strongbox', 'What goes out'], 'plans' => ['The plans', 'Good and bad'], 'hcci' => ['The HCCI', 'Who is against you'], 'book' => ['The book', 'What you did']];
const MCC_HARROW_SHOWN = [10, 6, 12, 60];  // rows: who paid most, names for each sort of payer, answers on the desk, lines of the book
/** The room by the heat: [how the fire is, what is said of it, what a step up that leads here will do, and a step down]. */
const MCC_HARROW_AIR = [
    'quiet' => ['The fire is down to its embers.', 'The house is quiet. In the city nobody says your name, which is how you like it.', 'nobody will say a word', 'they will say you are getting old, and sleep better'],
    'mutters' => ['Somebody has put another log on.', 'They mutter about you on other people\'s stairs, and stop when a door opens.', 'they will begin to mutter', 'they will go back to muttering'],
    'hides' => ['The fire is up, and the room is warm.', 'They are burying money in gardens. Some of them have had to buy a garden.', 'they will begin to hide money', 'they will only hide money'],
    'plots' => ['The fire is high, and the room is too warm.', 'Somebody in the city is counting heads, and it is not for dinner.', 'somebody will begin to count heads', 'they will still count heads, and lower their voices'],
    'strike' => ['It roars in the chimney.', 'They have stopped being afraid. With the window open you can hear them do it.', 'they will stop being afraid of you', 'it will not be enough'],
];

/* ---- what is read ---- */

/** What came in: ['kinds' => [kind => [today, seven days, not come in seven days]], 'cities' => [city => [today, seven days]], 'day', 'week', 'owed']. One query. */
function harrow_room_takes(): array
{
    global $db;
    $out = ['kinds' => array_fill_keys(array_keys(MCC_HARROW_KINDS), [0, 0, 0]), 'cities' => [], 'day' => 0, 'week' => 0, 'owed' => 0];
    foreach ($db->all('SELECT `kind`, `city`, SUM(IF(`day` = ?, `money`, 0)) AS `d`, SUM(`money`) AS `w`, SUM(`owed`) AS `o` FROM `v4_harrow_takes` WHERE `day` > ? GROUP BY `kind`, `city`', [harrow_today(), harrow_today() - 7]) as $r) {
        [$k, $c, $d, $w, $o] = [(string)$r['kind'], (int)$r['city'], (int)$r['d'], (int)$r['w'], (int)$r['o']];
        $was = $out['kinds'][$k] ?? [0, 0, 0];
        $out['kinds'][$k] = [$was[0] + $d, $was[1] + $w, $was[2] + $o];
        $out['cities'][$c] = [($out['cities'][$c][0] ?? 0) + $d, ($out['cities'][$c][1] ?? 0) + $w];
        [$out['day'], $out['week'], $out['owed']] = [$out['day'] + $d, $out['week'] + $w, $out['owed'] + $o];
    }
    uasort($out['cities'], fn (array $a, array $b): int => $b[1] <=> $a[1]);
    return $out;
}

/**
 * Who pays, in two queries: ['n' => [state => how many], 'top' => the most paid last time, 'pays' => the most loyal, 'behind', 'hides', 'refuses' => names of each]. A name is ['kind', 'id', 'name', 'city', 'loyal', 'due', 'last'].
 * Whoever plots is counted among them, and never named here.
 */
function harrow_room_payers(): array
{
    global $db;
    $out = ['n' => array_fill_keys(array_keys(MCC_HARROW_STATES), 0), 'top' => [], 'pays' => [], 'behind' => [], 'hides' => [], 'refuses' => []];
    foreach ($db->all('SELECT `state`, COUNT(*) AS `n` FROM `v4_harrow_payers` GROUP BY `kind`, `state`') as $r) {
        $out['n'][$r['state']] = ($out['n'][$r['state']] ?? 0) + (int)$r['n'];
    }
    [$top, $few] = MCC_HARROW_SHOWN;
    $parts = [];
    foreach (['man', 'gang'] as $kind) {
        $parts[] = "(SELECT 'top' AS `list`, `kind`, `id`, `city`, `loyal`, `due`, `last` FROM `v4_harrow_payers` WHERE `kind` = '{$kind}' AND `last` > 0 ORDER BY `last` DESC LIMIT {$top})";
        foreach (['pays' => '`loyal` DESC', 'behind' => '`loyal` DESC', 'hides' => '`loyal`', 'refuses' => '`loyal`'] as $state => $by) {
            $parts[] = "(SELECT '{$state}', `kind`, `id`, `city`, `loyal`, `due`, `last` FROM `v4_harrow_payers` WHERE `kind` = '{$kind}' AND `state` = '{$state}' ORDER BY {$by} LIMIT {$few})";
        }
    }
    foreach ($db->all('SELECT `p`.*, `u`.`username`, `g`.`gangNAME` FROM (' . implode(' UNION ALL ', $parts) . ") AS `p` LEFT JOIN `users` AS `u` ON `p`.`kind` = 'man' AND `u`.`userid` = `p`.`id` AND `u`.`user_level` = 0 LEFT JOIN `gangs` AS `g` ON `p`.`kind` = 'gang' AND `g`.`gangID` = `p`.`id`") as $r) {
        $name = resident_plain($r['kind'] === 'gang' ? gang_plain((string)$r['gangNAME']) : (string)$r['username']);
        if ($name !== '') {
            $out[$r['list']][] = ['kind' => $r['kind'], 'id' => (int)$r['id'], 'name' => $name, 'city' => (int)$r['city'], 'loyal' => (int)$r['loyal'], 'due' => (int)$r['due'], 'last' => (int)$r['last']];
        }
    }
    foreach (['top' => ['last', $top, -1], 'pays' => ['loyal', $few, -1], 'behind' => ['due', $few, -1], 'hides' => ['loyal', $few, 1], 'refuses' => ['loyal', $few, 1]] as $list => [$by, $n, $way]) {
        usort($out[$list], fn (array $a, array $b): int => $way * ($a[$by] <=> $b[$by]) ?: $a['id'] <=> $b['id']);
        $out[$list] = array_slice($out[$list], 0, $n);
    }
    return $out;
}

/** The answers on the desk, newest first, in one query. harrow_orders() has more to say of each, and asks a dozen things of the database for every no: here what may be done is only what the letter itself allows, and the rest is said when it is tried. */
function harrow_room_letters(int $n = MCC_HARROW_SHOWN[2]): array
{
    global $db;
    $out = [];
    $room = harrow_spend_room()['most'];
    foreach ($db->all('SELECT `o`.*, `u`.`username`, `u`.`level` FROM `v4_harrow_orders` AS `o` LEFT JOIN `users` AS `u` ON `u`.`userid` = `o`.`don` ORDER BY `o`.`id` DESC LIMIT ' . max(1, min(60, $n))) as $r) {
        $player = (int)$r['player'] === 1;
        $sweet = intdiv(min(intdiv((int)(MCC_HARROW_RISE_DAYS * ordinary_day(max(1, (int)$r['level']))), 2), $room['rise']), 100) * 100;          // harrow_sweet() for whoever may have it, without its questions
        $out[] = ['id' => (int)$r['id'], 'city' => (int)$r['city'], 'don_name' => resident_plain((string)($r['username'] ?? 'Somebody who has left')), 'player' => $player, 'what' => harrow_order_what((string)$r['kind'], (string)$r['arg']), 'state' => (string)$r['state'], 'score' => (int)$r['score'],
            'why' => $player ? [] : firm_unpack_st((string)$r['why']), 'said' => (string)$r['said'], 'after' => (string)$r['after'], 'sweet' => $sweet, 'at' => (int)$r['at'], 'due' => (int)$r['due'], 'done' => (int)$r['done'],
            'can' => $r['state'] !== 'refused' ? [] : array_keys(array_filter(MCC_HARROW_AFTER, fn (string $what): bool => harrow_after_no($r, $what) === null, ARRAY_FILTER_USE_KEY))];
    }
    return $out;
}

/**
 * Who could do with something, by way: [id => ['name', 'note', 'most' => what they would have if no sum is named]], in a handful of queries however many companies there are. A short list and no more: whether they may have it at all
 * is harrow_spend_bar()'s to say when it is tried, as it is when it is locked.
 */
function harrow_room_needy(): array
{
    global $db;
    $lately = harrow_spend_lately();
    $n = MCC_HARROW_SPEND_MENU;
    $room = harrow_spend_room()['most'];
    $out = ['gang' => [], 'firm' => [], 'rise' => []];
    foreach ($db->all("SELECT `x`.`gang`, `x`.`city`, `x`.`kitty`, `x`.`members`, `x`.`near`, `g`.`gangNAME` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `g`.`gangPRESIDENT` AND `r`.`state` = 1
        WHERE NOT EXISTS (SELECT 1 FROM `users` AS `u` WHERE `u`.`gang` = `x`.`gang` AND `u`.`user_level` <> 0) ORDER BY `x`.`broke` DESC, `x`.`kitty` LIMIT " . 2 * $n) as $g) {
        $rent = resident_gang_rent((int)$g['members'], (int)$g['near']);
        $days = intdiv((int)$g['kitty'], max(1, $rent));
        if (!isset($lately['gang'][(int)$g['gang']]) && $days < MCC_HARROW_GANG_DAYS[1]) {
            $out['gang'][(int)$g['gang']] = ['name' => resident_plain(gang_plain((string)$g['gangNAME'])), 'note' => city_name((int)$g['city']) . ', ' . ($days < 1 ? 'cannot pay the rent' : 'rent for ' . $days . ($days === 1 ? ' day' : ' days')), 'most' => min($room['gang'], MCC_HARROW_GANG_DAYS[0] * $rent)];
        }
    }
    $free = implode(' AND ', array_map(fn (string $t): string => "NOT EXISTS (SELECT 1 FROM `{$t}` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`firm` = `f`.`id` AND `u`.`user_level` <> 0)", ['v4_firm_staff', 'v4_firm_owed', 'v4_firm_asks']));
    $firms = array_map(firm_unpack(...), $db->all("SELECT `f`.*, (SELECT COALESCE(SUM(`w`.`wage`), 0) FROM `v4_firm_staff` AS `w` WHERE `w`.`firm` = `f`.`id`) AS `wages`, (SELECT COALESCE(SUM(`o`.`amount`), 0) FROM `v4_firm_owed` AS `o` WHERE `o`.`firm` = `f`.`id`) AS `behind` FROM `v4_firms` AS `f` WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' AND {$free} ORDER BY `f`.`till`, `f`.`id` LIMIT " . 2 * $n));
    $line = harrow_rich_from();
    $some = $db->all("SELECT `m`.`userid`, `m`.`worth`, `u`.`username`, `u`.`level`, `r`.`home`, `s`.`clout` FROM (SELECT `userid`, `clout` FROM `v4_resident_sway` WHERE `clout` > 0 ORDER BY `clout` DESC LIMIT " . 5 * $n . ') AS `s` INNER JOIN `v4_resident_means` AS `m` ON `m`.`userid` = `s`.`userid` AND `m`.`worth` < ?
        INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` AND `u`.`user_level` = 0 INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `m`.`userid` AND `r`.`state` = 1 ORDER BY `s`.`clout` DESC, `m`.`userid` LIMIT ' . 2 * $n, [$line]);
    $spared = $firms || $some ? harrow_spared([...array_column($firms, 'owner'), ...array_column($some, 'userid')]) : [];
    foreach ($firms as $f) {
        if (!isset($lately['firm'][$f['id']]) && !isset($spared[$f['owner']]) && empty($f['st']['down']) && isset(MCC_FIRMS[$f['kind']]) && ($needs = harrow_firm_needs($f, $f['wages'], $f['behind'])) !== null && $needs['most'] >= MCC_HARROW_SPEND_LEAST) {
            $owes = $needs['owes'];
            $out['firm'][$f['id']] = ['name' => resident_plain((string)$f['name']), 'note' => city_name((int)$f['city']) . ', ' . strtolower(MCC_FIRMS[$f['kind']]['name']) . ', ' . ($owes > 0 ? money_formatter($owes) . ' behind' : money_formatter((int)$f['till']) . ' in the till'), 'most' => min($room['firm'], $needs['most'])];
        }
    }
    foreach ($some as $u) {
        if (!isset($spared[(int)$u['userid']]) && !isset($lately['rise'][(int)$u['userid']])) {
            $out['rise'][(int)$u['userid']] = ['name' => resident_plain((string)$u['username']), 'note' => city_name((int)$u['home']) . ', level ' . (int)$u['level'] . ', worth ' . money_formatter((int)$u['worth']), 'most' => min($room['rise'], (int)(MCC_HARROW_RISE_DAYS * ordinary_day(max(1, (int)$u['level']))))];
        }
    }
    return array_map(fn (array $all): array => array_slice(array_filter($all, fn (array $x): bool => $x['most'] >= MCC_HARROW_SPEND_LEAST), 0, $n, true), $out);
}

/** From which rate on it is like that in the city: mood => percent, for as far as he may go. */
function harrow_room_steps(): array
{
    $out = [];
    for ($r = MCC_HARROW_RATES[0]; $r <= MCC_HARROW_RATES[1]; $r++) {
        $out[harrow_mood(harrow_heat_of($r))] ??= $r;
    }
    return $out;
}

/* ---- small pieces ---- */

function harrow_room_form(string $at, string $inner, array $hidden, string $token, string $class = ''): string
{
    return play_form("staff_harrow.php?at={$at}", 'staff_harrow', $inner, $hidden, $class, $token);
}

/** A list to choose from: value => words, or [value => words] under a heading. */
function harrow_room_select(string $id, string $label, string $name, array $options, string $on = ''): string
{
    $one = fn (string|int $v, string $t): string => "<option value='" . e((string)$v) . "'" . ((string)$v === $on ? ' selected' : '') . '>' . e($t) . '</option>';
    $all = '';
    foreach ($options as $v => $t) {
        $all .= is_array($t) ? "<optgroup label='" . e((string)$v) . "'>" . implode('', array_map($one, array_keys($t), $t)) . '</optgroup>' : $one($v, $t);
    }
    return "<div class='hx-f'><label for='{$id}'>" . e($label) . "</label><select id='{$id}' name='{$name}'>{$all}</select></div>";
}

function harrow_room_name(array $p): string
{
    return "<a href='" . ($p['kind'] === 'gang' ? 'gangs.php?action=view&amp;ID=' : 'viewuser.php?u=') . "{$p['id']}'>" . e($p['name']) . '</a>';
}

/** One, two and three. */
function harrow_room_and(array $names, string $last = ''): string
{
    $last === '' || $names[] = $last;
    $last = (string)array_pop($names);
    return $names ? implode(', ', $names) . " and {$last}" : $last;
}

/** A line of HarrowOrders.php that is about him, said to him. */
function harrow_room_you(string $line): string
{
    return preg_replace(['/\bHe takes\b/', '/\bHe has\b/', '/\bare his\b/', '/\bhim\b/'], ['You take', 'You have', 'are yours', 'you'], $line);
}

/** "today at 14:20", "yesterday at 09:05", or the day. */
function harrow_room_when(int $at): string
{
    $days = (int)round((strtotime('today') - strtotime('today', $at)) / 86400);
    return match (true) { $days === 0 => 'today at ', $days === 1 => 'yesterday at ', $days === -1 => 'tomorrow at ', default => date('l j F', $at) . ' at ' } . date('H:i', $at);
}

/* ---- the picture ---- */

/** The room from his chair, 1200 by 440, with everything that matters between 280 and 920 so that a phone can have the middle of it. $n: how many stand outside the door. */
function harrow_room_art(string $mood, int $n, bool $strike, bool $known, int $letters): string
{
    $hot = array_search($mood, array_keys(MCC_HARROW_AIR), true) ?: 0;
    $r = art_random(4711);
    $o = "<svg class='hx-art' viewBox='0 0 1200 440' preserveAspectRatio='xMidYMax slice' aria-hidden='true'><defs>"
        . "<radialGradient id='hxl' cx='.5' cy='.5' r='.5'><stop offset='0' stop-color='#F6C66A' stop-opacity='.62'/><stop offset='.45' stop-color='#C98A34' stop-opacity='.2'/><stop offset='1' stop-color='#C98A34' stop-opacity='0'/></radialGradient>"
        . "<radialGradient id='hxf' cx='.5' cy='.5' r='.5'><stop offset='0' stop-color='#FF8A3A' stop-opacity='.8'/><stop offset='.5' stop-color='#C2461B' stop-opacity='.26'/><stop offset='1' stop-color='#C2461B' stop-opacity='0'/></radialGradient>"
        . "<linearGradient id='hxd' x1='0' x2='0' y1='0' y2='1'><stop offset='0' stop-color='#4A2D1A'/><stop offset='1' stop-color='#24150C'/></linearGradient></defs>";
    // the wall, its panels, the skirting and the floor
    $o .= "<path fill='#1B130E' d='M0 0h1200v312H0z'/><path fill='#120C08' d='M0 312h1200v128H0z'/>";
    for ($x = 6; $x < 1200; $x += 100) {
        $o .= "<path fill='#211812' d='M{$x} 190h88v104h-88z'/><path fill='none' stroke='#2E2119' stroke-width='2' d='M{$x} 294v-104h88'/>";
    }
    $o .= "<path fill='#2A1D14' d='M0 168h1200v10H0zM0 302h1200v12H0z'/>";
    // the window: the city, and in a strike what is under it
    $o .= "<path fill='#3A281A' d='M84 26h196v222H84z'/><path fill='" . ($strike ? '#3B1D16' : '#121826') . "' d='M96 38h172v198H96z'/>" . ($strike ? '' : "<circle cx='226' cy='78' r='15' fill='#D9D2BC'/><circle cx='219' cy='74' r='14' fill='#121826'/>");
    for ($x = 96; $x < 260; $x += $w) {
        $w = min(268 - $x, $r(20, 36));
        $y = $r(118, 186);
        $o .= "<path fill='" . ($strike ? '#1E0E0B' : '#0A0D15') . "' d='M{$x} 236V{$y}h{$w}V236z'/>";
        for ($k = 0; $k < 3; $k++) {
            $o .= "<path fill='#E3B53A' opacity='.7' d='M" . ($x + $r(4, max(5, $w - 7))) . ' ' . ($y + $r(6, 44)) . "h3v4h-3z'/>";
        }
    }
    if ($strike) {
        for ($i = 0; $i < 11; $i++) {
            [$x, $y] = [104 + $i * 15, $r(206, 222)];
            $o .= "<path stroke='#0C0605' stroke-width='3' d='M{$x} 236V{$y}'/><path class='hx-torch' fill='#FFB24A' d='M" . ($x - 4) . " {$y}q-2-8 4-14 6 6 4 14z'/>";
        }
    }
    $o .= "<path fill='none' stroke='#3A281A' stroke-width='6' d='M182 38v198M96 134h172'/><path fill='#4A1D1B' d='M62 18h44q10 120-22 236H56zM258 18h44l6 236h-28q-32-116-22-236z'/><path fill='#6B4A2C' d='M50 12h264v9H50z'/>";
    // the door, the light under it, and whoever is standing in that
    $o .= "<path fill='#0E0906' d='M426 62h124v246H426z'/><path fill='#33211A' d='M434 70h108v232H434z'/><path fill='none' stroke='#1D120D' stroke-width='3' d='M446 84h38v84h-38zM492 84h38v84h-38zM446 184h38v98h-38zM492 184h38v98h-38z'/><circle cx='528' cy='178' r='5' fill='#C39A56'/><path fill='#F0B95A' opacity='" . ($n > 0 ? '.95' : '.3') . "' d='M434 302h108v6H434z'/>";
    $n > 0 && $o .= "<path fill='#F0B95A' opacity='.13' d='M434 312h108l46 40H392z'/>";
    for ($i = 0; $i < min(4, $n); $i++) {
        $x = 441 + $i * 25;
        $o .= "<path fill='#0B0705' d='M{$x} 301h7v8h-7zM" . ($x + 10) . " 301h7v8h-7z'/><path fill='#0B0705' opacity='.4' d='M{$x} 312h17l" . ($i * 4 - 2) . " 34h-23z'/>";
    }
    // the hearth: chimney breast, mantel, the clock, the mirror over it
    $o .= "<path fill='#271B14' d='M634 0h262v312H634z'/><path fill='#5B4632' d='M616 150h298v16H616z'/><path fill='#3E2E22' d='M632 166h266v146H632z'/><path fill='#080504' d='M676 312V214q0-20 20-20h138q20 0 20 20v98z'/>";
    $o .= "<path fill='#7A5A34' d='M696 14h140v124H696z'/><path fill='#2B3138' d='M704 22h124v108H704z'/>";
    $o .= $known ? "<path fill='#3A424B' d='M704 130l58-108h30l-58 108z'/><path fill='#14181C' d='M746 130v-14q2-14 14-17-7-6-7-17h-12v-4h12q1-15 13-15t13 15h12v4h-12q0 11-7 17 12 3 14 17v14z'/>"
        : "<path fill='#B9AD95' d='M688 8q78-9 156 0l5 126q-14 9-27 1-13 10-28 1-14 9-28 0-14 9-28 0-14 9-27-1-13 7-28-1z'/><path fill='none' stroke='#8F846E' stroke-width='3' d='M712 14q6 60-3 118M748 12q-4 66 3 122M792 12q8 58-1 122M826 14q-3 64 5 116'/>";
    $o .= "<path fill='#6B4A2C' d='M868 150v-34q0-14 14-14t14 14v34z'/><circle cx='882' cy='119' r='9' fill='#E9DFC6'/><path stroke='#2A2318' stroke-width='2' d='M882 119v-6M882 119l4 3'/><path fill='#C39A56' d='M644 150v-6h16v6zM649 144v-22h6v22z'/><path fill='#E9DFC6' d='M650 122v-16h4v16z'/>";
    // the fire
    $o .= "<ellipse class='hx-glow' cx='765' cy='282' rx='" . (170 + 62 * $hot) . "' ry='" . (96 + 46 * $hot) . "' fill='url(#hxf)' opacity='" . (0.5 + 0.12 * $hot) . "'/>";
    if ($hot > 0) {
        $o .= "<g transform='translate(765 300) scale(" . [0, .74, .92, 1.08, 1.3][$hot] . ' ' . [0, .46, .74, 1.02, 1.36][$hot] . ")'><g class='hx-fire'><path fill='#C2461B' d='M-58 0c-8-30 8-42 8-66 14 12 16 24 14 34 10-18 8-40 26-58 0 24 16 34 20 50 6-10 6-22 4-32 20 18 28 44 44 34 0 18-2 28-6 38z'/><path class='b' fill='#F08A2C' d='M-40 0c-6-20 6-30 8-44 10 10 12 18 10 26 10-14 8-28 20-42 2 18 14 26 16 38 6-6 6-14 6-20 12 12 16 28 14 42z'/><path fill='#FFD77A' d='M-20 0c-4-14 6-20 10-32 8 8 6 14 12 18 4-4 4-8 4-12 8 8 10 18 8 26z'/></g></g>";
    }
    $o .= "<path fill='#3A2114' d='M700 300q32-12 66-4t66-3v13H700z'/><path fill='#E0602A' opacity='.85' d='M716 301l22-4 14 4 20-3 16 3 24-4 8 6H712z'/><path fill='none' stroke='#0C0806' stroke-width='5' d='M690 312v-34M840 312v-34M690 292h150M714 292v18M740 292v18M765 292v18M790 292v18M816 292v18'/>";
    if ($hot > 2) {
        for ($i = 0; $i < 9; $i++) {
            $o .= "<circle class='hx-spark' style='animation-delay:-" . $i * 370 . "ms' cx='" . $r(706, 826) . "' cy='" . $r(204, 262) . "' r='2' fill='#FFC658'/>";
        }
    }
    // a chair for whoever is sent for, and the shelves
    $o .= "<path fill='#0F0A08' d='M936 330q-14-96 4-146 38-18 78 0 18 50 4 146zM918 330q-8-44 6-56h112q14 12 6 56zM930 330h12v46h-12zM1016 330h12v46h-12z'/><path fill='none' stroke='#B4501F' stroke-width='3' opacity='" . (0.25 + 0.15 * $hot) . "' d='M936 328q-14-94 4-144 8-4 16-7M919 328q-7-42 6-54'/>";
    $o .= "<path fill='#2A1B11' d='M1066 20h134v292h-134z'/>";
    foreach ([30, 100, 170, 240] as $y) {
        $o .= "<path fill='#120B07' d='M1076 {$y}h124v60h-124z'/>";
        for ($x = 1080; $x < 1194; $x += $w + 1) {
            $w = $r(7, 15);
            $h = $r(38, 54);
            $o .= "<path fill='" . ['#4A1D1B', '#2B3A2E', '#5B4632', '#24364F', '#3A281A'][$r(0, 4)] . "' d='M{$x} " . ($y + 60) . "v-{$h}h{$w}v{$h}z'/>";
        }
    }
    // the desk, and what is on it
    $o .= "<path fill='url(#hxd)' d='M150 352h900l150 88H0z'/><path fill='#7A4E2B' d='M150 350h900l6 5H144z'/><path fill='#1D3A2C' d='M378 366h432l36 74H336z'/><path fill='none' stroke='#8A6A2E' stroke-width='2' d='M386 371h416l32 69H348z' opacity='.6'/>";
    $o .= "<path fill='#5A3418' d='M452 386l142-9 142 9 22 54H430z'/><path fill='#E9DFC6' d='M460 382q70-14 134 0l-4 58H442zM728 382q-70-14-134 0l4 58h148z'/><path fill='none' stroke='#A8977A' stroke-width='2' d='M594 383v57M476 392l100-4M472 402l104-4M468 412l108-3M464 422l112-3M612 388l100 4M612 398l104 4M612 409l108 3M612 420l112 3'/><path stroke='#A32C22' stroke-width='2' opacity='.7' d='M556 386l-8 50M692 387l10 50'/>";
    $o .= "<path fill='#C9CDD2' d='M742 420l60-30 3 4-58 30z'/><path fill='#1C1A20' d='M764 409l38-19 3 4-37 19z'/>";
    $o .= "<path fill='#8A979E' opacity='.35' d='M848 384v-28q0-6 8-10v-12h14v12q8 4 8 10v28z'/><path fill='#8C4A1C' d='M850 384v-18h26v18z'/><path fill='#C9CDD2' opacity='.7' d='M856 334h14v-9h-14zM852 356h3v24h-3z'/><path fill='#8A979E' opacity='.4' d='M888 386v-22h20v22z'/><path fill='#8C4A1C' d='M889 385v-8h18v8z'/>";
    for ($i = 0; $i < min(6, $letters); $i++) {
        [$x, $y] = [890 + $i * 7 % 24, 410 - $i * 6];
        $o .= "<g transform='rotate(" . [-6, 5, -2, 8, -9, 3][$i] . " {$x} {$y})'><path fill='" . ($i % 2 ? '#D8C9A4' : '#E9DFC6') . "' d='M" . ($x - 36) . " {$y}h76v26h-76z'/><path fill='none' stroke='#9B8A66' stroke-width='2' d='M" . ($x - 36) . " {$y}l38 15 38-15'/><circle cx='" . ($x + 2) . "' cy='" . ($y + 14) . "' r='5' fill='#A32C22'/></g>";
    }
    // the lamp, last: it lights the lot
    $o .= "<ellipse cx='372' cy='372' rx='330' ry='230' fill='url(#hxl)'/><path fill='#C39A56' d='M356 388v-72h8v72zM332 388q28-14 56 0v6h-56z'/><path fill='#FFE9B0' d='M322 318h76l5 6h-86z'/><path fill='#2F6B4F' d='M308 320q8-44 34-50h36q26 6 34 50z'/><path fill='#5FA07E' opacity='.55' d='M322 314q8-34 24-38h8q-14 10-18 38z'/><path fill='#C39A56' d='M354 262h12v10h-12z'/>";
    return $o . '</svg>';
}

/* ---- by the fire ---- */

/** What stands before everything else when there is one: whoever has had enough. */
function harrow_room_plot(array $p, string $token): string
{
    $strike = $p['kind'] === 'strike';
    $take = intdiv(harrow()['vault'] * MCC_HARROW_LOSS, 100);              // as it stands tonight
    $o = "<section class='hx-plot" . ($strike ? ' strike' : '') . "' id='plot'><h4>" . ($strike ? 'They have stopped paying' : 'There are people at the door') . '</h4><p>' . ($strike
        ? "Since " . e(harrow_room_when($p['since'])) . " most of the city has paid you nothing. You ask {$p['rate']} in the hundred, and what they want is {$p['asks']}. You can give it to them, or you can wait and see who gets hungry."
        : "There are {$p['n']} of them left, and " . ($p['n'] >= $p['first'] ? 'none has thought again' : 'there were ' . $p['first']) . ". You ask {$p['rate']} in the hundred, and what they want is {$p['asks']}. " . e($p['strong']) . '.') . '</p>'
        . "<p class='hx-when'><b>" . e($p['when']) . '</b> ' . ($strike ? 'is as long as they can hold out. Then it is settled their way' : 'is when they mean to come, for what is downstairs. If they get in') . ', ' . ($take > 0 ? money_formatter($take) . ' of what is there goes with it' : 'there is nothing there to take')
        . ", and you ask no more than {$p['asks']} for " . intdiv(MCC_HARROW_WORD[0], 86400) . ' days.</p>';
    $in = '';
    $hcci = $strike ? null : hcci();
    foreach ($p['in'] as $seat => $m) {
        $name = $m['id'] > 0 ? harrow_room_name(['kind' => $m['kind'] === 'gang' ? 'gang' : 'man', 'id' => $m['id'], 'name' => $m['name']]) : e($m['name']);
        $in .= '<li' . ($m['out'] !== '' ? " class='out'" : '') . "><div><b>{$name}</b><span>" . e($m['what']) . '.' . ($m['mood'] !== '' ? ' ' . e($m['mood']) . '.' : '') . ($m['temper'] !== '' && !$strike ? ' ' . e(ucfirst($m['temper'])) . '.' : '') . ($m['out'] !== '' ? ' ' . e($m['out']) : '') . '</span></div>';
        if ($m['out'] === '' && !$strike && $m['id'] > 0) {
            $in .= "<div class='hx-do'>" . ($m['word'] ? harrow_room_form('fire', "<button class='ghost'>Have a word</button>", ['do' => 'deal', 'what' => 'word', 'plot' => $p['id'], 'seat' => $seat], $token) : '<small>Somebody has had a word already.</small>')
                . ($m['buy'] > 0 ? harrow_room_form('fire', '<button>Buy, for ' . money_formatter($m['buy']) . '</button>', ['do' => 'deal', 'what' => 'buy', 'plot' => $p['id'], 'seat' => $seat], $token) : ($m['why'] !== '' ? '<small>' . e($m['why']) . '</small>' : "<a class='btn ghost' href='staff_harrow.php?seat={$seat}#plot'>Ask their price</a>")) . hcci_seat($m, $p['id'], $seat, $hcci, $token) . '</div>';
        } elseif ($hcci !== null && ($do = hcci_seat($m, $p['id'], $seat, $hcci, $token)) !== '') {
            $in .= "<div class='hx-do'>{$do}</div>";
        }
        $in .= '</li>';
    }
    $o .= ($in === '' ? '' : ($strike ? "<details id='hx-began'><summary>Who began it</summary><ul class='hx-heads'>{$in}</ul></details>" : "<ul class='hx-heads'>{$in}</ul><p>A word is free, once for each of them, and it can go wrong. The nervous are glad to be asked. The proud tell the others, and that is one more thing people are talking about.</p>" . hcci_line($hcci))) . '<h5>' . ($strike ? 'How it ends' : 'What would send them home') . '</h5><ul class="hx-stops"><li>' . implode('</li><li>', array_map(e(...), $p['stops'])) . '</li></ul>' . ($strike ? '' : '<p>The heat stands at ' . number_format(harrow()['heat']) . '. It follows what you ask, within a day or two.</p>')
        . harrow_room_form('fire', '<button' . ($strike ? '' : " class='ghost'") . ">Come down to {$p['asks']}, and give your word</button><small>It costs no money. You cannot go above it for " . intdiv(MCC_HARROW_WORD[1], 86400) . ' days.</small>', ['do' => 'deal', 'what' => 'peace', 'plot' => $p['id'], 'seat' => 0], $token, 'hx-peace');
    return $o . '</section>';
}

/** What he asks: how it stands, what one step up would do, and a list in which every step says what comes of it. */
function harrow_room_cut(array $h, string $token): string
{
    $now = time();
    [$least, $most] = MCC_HARROW_RATES;
    $rate = $h['rate'];
    $steps = harrow_room_steps();
    $of = fn (int $r): string => harrow_mood(harrow_heat_of($r));
    $word = fn (int $r): string => $r < $rate ? MCC_HARROW_AIR[$of($r)][3] : ($of($r) !== $of($rate) || $of($r) === 'quiet' ? MCC_HARROW_AIR[$of($r)][2] : 'more of the same, only louder');
    $held = $h['cap_until'] > $now;
    $rest = $h['rate_at'] > $now - MCC_HARROW_REST;
    $to = min($most, $rate + MCC_HARROW_RAISE, $held ? max($rate, $h['cap']) : $most);
    // the measure along the top of it: where one mood ends and the next begins
    $bar = '';
    $from = array_values($steps);
    foreach (array_keys($steps) as $i => $mood) {
        $end = $from[$i + 1] ?? $most + 1;
        $bar .= "<i class='{$mood}' style='flex:" . ($end - $from[$i]) . "'>" . ($i > 0 ? "<span>{$from[$i]}</span>" : '') . '</i>';
    }
    // where the heat is now, on the same measure: the rate that would have brought it there
    $stands = $least;
    while ($stands < $most && harrow_heat_of($stands) < $h['heat']) {
        $stands++;
    }
    $o = "<section class='hx-cut' id='cut'><h4>What you ask</h4><div class='hx-ask'><p class='hx-big'><b>{$rate}</b> in the hundred</p><div class='hx-rule' style='--at:" . round(($rate + 0.5) * 100 / ($most + 1), 2) . '%;--now:' . round(($stands + 0.5) * 100 / ($most + 1), 2) . "%'>{$bar}<s></s><u></u></div></div>";
    if ($rate < $most) {
        $same = $of($rate + 1) === $of($rate);
        $next = current(array_filter($steps, fn (int $r): bool => $r > $rate));
        $o .= '<p>' . ($rate === 0 ? 'You ask for nothing, and they have begun to wonder what you are living on. ' : '') . 'One more, and ' . ($same && $of($rate) !== 'quiet' ? 'it will be ' : '') . $word($rate + 1) . '. It takes a day or two to get about.'
            . ($same && $next !== false ? " From {$next} on, " . $word($next) . '.' : '') . ($rate >= MCC_HARROW_FAIR ? ' Whoever is not fond of you will pay a little less of it for every step, and the fond are fewer than they say.' : ' Up to ' . MCC_HARROW_FAIR . ' is what they are used to.') . '</p>';
    } else {
        $o .= '<p>There is no more to ask for. There are ' . (100 - $most) . ' left in the hundred, and they need those for the funeral.</p>';
    }
    $o .= '<p>The dot is how it stands in the city tonight, about what ' . $stands . ' would bring. Orders, gifts and anything else you do there move it as well, so just under a line is not a safe place to stand.' . ($rate >= 20 ? ' At what you ask now, a Don will say no to nearly everything, unless they have had something from you.' : ($rate > MCC_HARROW_FAIR ? ' For every step over ' . MCC_HARROW_FAIR . ' the Dons are readier to say no, and from 20 or so they say no to nearly everything, unless they have had something from you.' : '')) . '</p>';
    $held && $o .= "<p class='hx-word'>You have given your word: they pay no more than {$h['cap']} until " . e(harrow_room_when($h['cap_until'])) . ($rate > $h['cap'] ? ", whatever it says above" : '') . '.</p>';
    $rest && !($held && $rate >= $h['cap']) && $o .= '<p>You changed it ' . e(harrow_room_when($h['rate_at'])) . '. It can go down whenever you like, and not up before ' . e(harrow_room_when($h['rate_at'] + MCC_HARROW_REST)) . '.</p>';
    $up = $down = [];
    for ($r = $least; $r <= $to; $r++) {
        $r > $rate && !$rest && $up[$r] = "{$r}: {$word($r)}";
    }
    for ($r = $rate - 1; $r >= $least; $r--) {
        $down[$r] = $r === 0 ? '0: ask for nothing' : "{$r}: {$word($r)}";
    }
    if (!$up && !$down) {
        return $o . '</section>';
    }
    return $o . harrow_room_form('fire', harrow_room_select('hx-rate', 'From tonight, ask for', 'rate', array_filter(['More' => $up, 'Less' => $down]), (string)($up ? $rate + 1 : $rate - 1)) . '<button>Send word</button>', ['do' => 'rate'], $token, 'hx-line') . '</section>';
}

/** The ledger, open: what came in on the left, and from whom on the right. */
function harrow_room_ledger(array $t, array $top, bool $asked = false): string
{
    $sum = fn (int $n): string => $n > 0 ? money_formatter($n) : '&ndash;';
    $row = fn (string $name, array $r): string => "<tr><th scope='row'>" . e($name) . "</th><td>{$sum($r[0])}</td><td>{$sum($r[1])}</td></tr>";
    $head = "<thead><tr><td></td><th scope='col'>Today</th><th scope='col'>Seven days</th></tr></thead>";
    $o = "<section class='hx-ledger' id='ledger'><div class='hx-page'><h4>Came in</h4>";
    if ($t['week'] === 0 && $t['owed'] === 0) {
        $o .= '<p>Nothing yet. The page is ruled, and the pen is full.</p>';
    } else {
        $o .= "<table>{$head}<tbody>" . implode('', array_map(fn (string $k): string => $row(MCC_HARROW_KINDS[$k] ?? $k, $t['kinds'][$k]), array_keys($t['kinds']))) . "</tbody><tfoot><tr><th scope='row'>All of it</th><td>{$sum($t['day'])}</td><td>{$sum($t['week'])}</td></tr></tfoot></table>"
            . ($t['owed'] > 0 ? '<p>' . money_formatter($t['owed']) . ' was asked for this week and did not come. You know whose it was. So do they.</p>' : '<p>Everything you asked for this week came.</p>')
            . "<details id='hx-cities'><summary>City by city</summary><table>{$head}<tbody>" . implode('', array_map(fn (int $c, array $r): string => $row($c > 0 ? city_name($c) : 'On the road', $r), array_keys($t['cities']), $t['cities'])) . '</tbody></table></details>';
    }
    $o .= "</div><div class='hx-page'><h4>Paid most, when last asked</h4>";
    if (!$top && $asked) {
        return $o . '<p>Nobody paid, when last asked.</p></div></section>';
    }
    if (!$top) {
        return $o . '<p>Nobody has been asked yet. Whoever has money put by is written down first, and asked a day later. It is only polite.</p></div></section>';
    }
    return $o . '<ol>' . implode('', array_map(fn (array $p): string => '<li><span>' . harrow_room_name($p) . ' <small>' . ($p['kind'] === 'gang' ? 'a gang, ' : '') . e(city_name($p['city'])) . '</small></span><b>' . money_formatter($p['last']) . '</b></li>', $top)) . '</ol></div></section>';
}

/** Who is loyal and who is not: a line for each sort, with a few names behind it. */
function harrow_room_minds(array $w, ?array $plot): string
{
    $n = $w['n'];
    $o = "<section class='hx-minds' id='minds'><h4>" . (($plot['kind'] ?? '') === 'strike' ? 'What they made of you, before this' : 'What they make of you') . '</h4>';
    if (array_sum($n) === 0) {
        return $o . '<p>You have not called on anybody by name yet. It takes a night or two to go round.</p></section>';
    }
    $say = ['pays' => ['pays, and says good evening', 'pay, and say good evening', 'the fondest of you'], 'behind' => ['is behind, and crosses the street', 'are behind, and cross the street', 'behind with the most'], 'hides' => ['hides some of it', 'hide some of it', 'the least fond of you'], 'refuses' => ['refuses, and says so', 'refuse, and say so', 'the least fond of you']];
    foreach ($say as $state => [$one, $many, $which]) {
        if ($n[$state] === 0) {
            continue;
        }
        $o .= "<details id='hx-{$state}' class='{$state}'><summary><b>" . number_format($n[$state]) . '</b> ' . ($n[$state] === 1 ? $one : $many) . '</summary><p>' . ($n[$state] > count($w[$state]) ? ucfirst($which) . ': ' : '') . implode(', ', array_map(fn (array $p): string => harrow_room_name($p) . ($state === 'behind' ? ' <small>' . money_formatter($p['due']) . '</small>' : ''), $w[$state])) . '.</p></details>';
    }
    $quiet = array_filter(['hides' => 'hides anything', 'refuses' => 'refuses'], fn (string $s): bool => $n[$s] === 0, ARRAY_FILTER_USE_KEY);
    $quiet && $o .= '<p>Nobody ' . implode(', and nobody ', $quiet) . '.</p>';
    return $o . '<p>' . ($plot === null ? 'Nobody is plotting that you know of, which is also what you would hear if somebody was.' : "<a href='#plot'>" . $plot['n'] . ($plot['n'] === 1 ? ' is' : ' are') . ($plot['kind'] === 'strike' ? ' behind all of it</a>.' : ' plotting</a>.')) . '</p></section>';
}

/** What the city says of him, from what was on the Wire. */
function harrow_room_talk(array $all): string
{
    return "<section class='hx-talk' id='talk'><h4>What they say in the city</h4>" . (!$all ? '<p>Nothing this month. Either they are careful, or you are losing your touch.</p>'
        : '<ul>' . implode('', array_map(fn (array $w): string => '<li>' . e($w['text']) . ' <small>' . e(ucfirst(health_ago(time() - $w['at']))) . '</small></li>', $all)) . '</ul>') . '</section>';
}

/** The mirror: the one thing here that cannot be taken back. Last, and by itself. */
function harrow_room_mirror(?array $who, string $me, string $token): string
{
    if ($who === null && harrow()['shown'] > 0) {                            // known, and the account is gone since
        return "<section class='hx-mirror' id='mirror'><h4>The mirror</h4><p>The sheet has been off it since " . date('j F', harrow()['shown']) . '. There is nobody in it any more, and the city remembers who there was.</p></section>';
    }
    if ($who !== null) {
        return "<section class='hx-mirror' id='mirror'><h4>The mirror</h4><p>The sheet has been off it since " . date('j F', $who['at']) . ". It shows <a href='viewuser.php?u={$who['userid']}'>" . e(text_from_html($who['name'])) . '</a>, and the whole city knows. They have been very polite about it, which is worse.</p></section>';
    }
    return "<section class='hx-mirror' id='mirror'><h4>The mirror</h4><p>There is a sheet over it. Nobody in the city knows who sits here, and nothing they can read will tell them.</p><details id='hx-sheet'><summary>Take the sheet off</summary>"
        . '<p>The Wire will say that <b>' . e($me) . '</b> is ' . MCC_HARROW_NAME . ', the paper will have it on the front tomorrow, and residents will use the name from then on. It happens once, and there is no putting the sheet back. Whatever your page in the game says about you, they will read it that evening: look at it first.</p>'
        . harrow_room_form('fire', "<div class='hx-f'><label for='hx-name'>If you mean it, type " . MCC_HARROW_NAME_WORD . "</label><input type='text' id='hx-name' name='word' value='' maxlength='20' autocomplete='off' autocapitalize='characters' spellcheck='false' /></div><button class='danger'>Be known</button>", ['do' => 'name'], $token, 'hx-line') . '</details></section>';
}

function harrow_room_fire(array $h, ?array $plot, array $takes, string $me, string $token): string
{
    $who = harrow_room_payers();
    return ($plot === null ? '' : harrow_room_plot($plot, $token)) . harrow_room_cut($h, $token) . harrow_room_ledger($takes, $who['top'], array_sum($who['n']) > 0) . "<div class='hx-two'>" . harrow_room_minds($who, $plot) . harrow_room_talk(harrow_whispers(5)) . '</div>' . harrow_room_mirror(harrow_shown(), $me, $token);
}

/* ---- at the desk ---- */

/** One answer: what was asked, what they said, why, and what can be done about a no. */
function harrow_room_letter(array $o, string $token, bool $open = false): string
{
    $sum = '';
    foreach ($o['why'] as [$words, $points]) {
        $sum .= '<li><span>' . e(harrow_room_you((string)$words)) . '</span><b class="' . ((int)$points < 0 ? 'no' : 'yes') . '">' . ((int)$points < 0 ? '&minus;' : '+') . abs((int)$points) . '</b></li>';
    }
    $out = "<li class='hx-letter {$o['state']}" . ($o['can'] ? ' open' : '') . "'><small>" . e(city_name($o['city'])) . ', ' . e(harrow_room_when($o['done'])) . '</small><h5>' . e($o['don_name']) . '</h5><p class="hx-re">' . e($o['what']) . '. <b>' . e(MCC_HARROW_ORDER_STATES[$o['state']] ?? $o['state']) . '</b></p>' . ($o['said'] !== '' ? '<blockquote>' . e($o['said']) . '</blockquote>' : '')
        . ($sum !== '' ? "<details id='hx-why-{$o['id']}'><summary>What went through their head</summary><ul>{$sum}<li><span>" . ($o['score'] < 0 ? 'Under nought, so no' : 'Nought or more, so yes') . '</span><b>' . ($o['score'] < 0 ? '&minus;' : '') . abs($o['score']) . '</b></li></ul></details>' : '');
    if ($o['can']) {
        $all = '';
        foreach ($o['can'] as $what) {
            [$name, $line] = MCC_HARROW_AFTER[$what];
            $all .= '<div>' . harrow_room_form('desk', "<button class='ink'>" . e($name) . ($what === 'sweeten' && $o['sweet'] > 0 ? ', ' . money_formatter($o['sweet']) : '') . '</button>', ['do' => 'after', 'order' => $o['id'], 'what' => $what], $token) . '<small>' . e($line) . '</small></div>';
        }
        $out .= "<details id='hx-after-{$o['id']}'" . ($open ? ' open' : '') . "><summary>What is to be done about it</summary><div class='hx-after'>{$all}</div></details>";
    } elseif ($o['after'] !== '') {
        $out .= "<p class='hx-seen'>Seen to: " . e(lcfirst(MCC_HARROW_AFTER[$o['after']][0] ?? $o['after'])) . '.</p>';
    }
    return $out . '</li>';
}

/** The envelope for a Don: the address on the outside, and the paper in it. */
function harrow_room_envelope(int $city, array $m, string $token): string
{
    [$ask, $not] = [[], []];
    foreach (MCC_HARROW_ORDERS as $kind => [$name, , $may]) {
        if ($m['can'][$kind] !== null) {
            $not[$m['can'][$kind]][] = lcfirst($name);
        } elseif (!$may) {
            $ask["{$kind}:"] = $name;
        } else {
            foreach ($m['args'][$kind] as $arg) {
                $ask["{$kind}:{$arg}"] = "{$name}: " . (in_array($kind, ['policy', 'build', 'project'], true) ? $may[$arg] : lcfirst($may[$arg]));
            }
        }
    }
    $o = "<details class='hx-env" . ($m['waits'] ? ' out' : '') . "' id='hx-city-{$city}'><summary><span><b>" . e($m['don_name']) . '</b><small>City Hall, ' . e($m['name']) . '</small></span><em>' . ($m['waits'] ? 'Sent' : ($m['player'] ? 'A player' : e(ucfirst($m['temper'])))) . '</em></summary><div>'
        . '<p>' . ($m['loyal_word'] !== '' ? e(harrow_room_you($m['loyal_word'])) . '. ' : '') . ($m['tax'] > 0 ? "The city asks {$m['tax']} in the hundred" . ($m['own'] < $m['tax'] ? ", and {$m['own']} of a player" . (harrow_rate() > 0 ? ': the difference is yours' : '') : '') : 'The city asks for nothing') . '. ' . ($m['fund'] > 0 ? 'There is ' . money_formatter($m['fund']) . ' in the fund' : 'The fund is empty') . ', and ' . e($m['policy']) . ' on the poster.</p>';
    if ($m['player']) {
        $o .= '<p>They are a player. You may write, without a name on it, and they may do as they like.</p>';
    }
    if ($ask) {
        $o .= harrow_room_form('desk', harrow_room_select("hx-ask-{$city}", $m['player'] ? 'Suggest' : 'Write', 'order', $ask) . "<button class='ink'>Seal it</button>", ['do' => 'order', 'city' => $city], $token, 'hx-line');
    }
    foreach ($not as $why => $names) {
        $o .= '<p class="hx-not">' . (count($names) === count(MCC_HARROW_ORDERS) ? '' : '<b>Not now: ' . e(implode(', ', $names)) . '.</b> ') . e($why) . '</p>';
    }
    return $o . '</div></details>';
}

function harrow_room_desk(array $letters, string $token): string
{
    $menu = harrow_orders_menu();
    [$out, $back] = [[], []];
    foreach ($letters as $l) {
        in_array($l['state'], ['sent', 'letter'], true) ? $out[] = $l : $back[] = $l;
    }
    usort($back, fn (array $a, array $b): int => [$b['can'] !== [], $b['done']] <=> [$a['can'] !== [], $a['done']]);
    $o = "<section class='hx-back' id='letters'><h4>What they wrote back</h4>";
    $out && $o .= '<p>' . (count($out) === 1 ? 'There is one out' : 'There are ' . count($out) . ' out') . ', with ' . e(harrow_room_and(array_map(fn (array $l): string => $l['don_name'], array_slice($out, 0, 4)), count($out) > 4 ? 'others' : '')) . '. An answer comes when they are up and about.</p>';
    if ($back) {
        $o .= "<ul class='hx-letters'>" . implode('', array_map(fn (array $l): string => harrow_room_letter($l, $token, $l === $back[0]), array_slice($back, 0, 4))) . '</ul>'
            . (count($back) > 4 ? "<details class='hx-more' id='hx-older'><summary>" . (count($back) - 4) . " more in the drawer</summary><ul class='hx-letters'>" . implode('', array_map(fn (array $l): string => harrow_room_letter($l, $token), array_slice($back, 4))) . '</ul></details>' : '');
    } elseif (!$out) {
        $o .= '<p>Nothing. You have not asked anybody for anything yet, and they are starting to like you.</p>';
    }
    $o .= "</section><section id='dons'><h4>The Dons</h4>";
    $yours = array_filter($menu, fn (array $m): bool => $m['temper'] !== '' || $m['player']);
    if (!$yours) {
        $o .= '<p>No city has a Don of flesh and blood tonight. The boilers are in charge. They vote again on Monday.</p>';
    } else {
        $still = array_values(array_unique(array_merge(...array_map(fn (array $m): array => array_values($m['can']), array_values($yours)))));
        $o .= '<p>' . (count($still) === 1 && $still[0] !== null ? e($still[0]) : 'Open one to write to them. They can say no, and some of them collect the occasions.') . '</p>'
            . "<div class='hx-rack'>" . implode('', array_map(fn (int $c, array $m): string => harrow_room_envelope($c, $m, $token), array_keys($yours), $yours)) . '</div>';
        $rest = array_diff_key($menu, $yours);
        $rest && $o .= '<p>' . e(harrow_room_and(array_column($rest, 'name'))) . (count($rest) === 1 ? ' has' : ' have') . ' nobody of yours in the office, and nobody there opens a letter.</p>';
    }
    return $o . "<details class='hx-more' id='hx-what'><summary>What can be asked of a Don</summary><dl>" . implode('', array_map(fn (array $k): string => '<dt>' . e($k[0]) . '</dt><dd>' . e($k[1]) . '</dd>', MCC_HARROW_ORDERS)) . '</dl></details></section>';
}

/* ---- the strongbox ---- */

function harrow_room_box(array $h, string $token): string
{
    global $db;
    $room = harrow_spend_room();
    $ways = ['gang' => ['A gang that is short', 'Into the kitty: rent, lawyers, and chairs if there is any left. The neighbours will talk.', 'Which gang'], 'firm' => ['A shop that is closing', 'What is owing is paid, and something is left in the till. People like a shop to stay open.', 'Which company'],
        'rise' => ['Somebody on the way up', 'To what they have put by. They will open something with it, or live well, or both. They will remember who it was, and so will whoever did not get it.', 'Who']];
    $o = "<section class='hx-vault' id='vault'><h4>What is downstairs</h4><p class='hx-big'><b>" . money_formatter($room['vault']) . '</b></p><p>' . ($h['taken'] === 0 ? 'There is a box, and a smell of box. Nothing has come in yet.'
        : money_formatter($h['taken']) . ' has gone down the stairs since you moved in, ' . money_formatter($h['spent']) . ' has come up again' . ($h['lost'] > 0 ? ', and ' . money_formatter($h['lost']) . ' was taken by people who did not ask' : '') . '. ' . ($room['left'] > 0 ? '<strong>' . money_formatter($room['left']) . ' may still leave the house today.</strong> More than a fifth in a day, and somebody would notice the cart.' : 'No more leaves the house today. Somebody would notice the cart.')) . '</p></section>';
    $o .= (rock_safe((int)$GLOBALS['userid']) ? "<p><a href='rock.php'>Send it to the island</a>, where nobody can get at it.</p>" : '') . "<section id='spend'><h4>What it is for</h4>";
    $s = resident_settings();
    if (!$s['ready'] || $s['paused']) {
        $o .= '<p>The residents are standing still, and there is nobody to give it to.</p>';
    } elseif ($room['left'] < MCC_HARROW_SPEND_LEAST) {
        $o .= '<p>' . ($room['vault'] < MCC_HARROW_SPEND_LEAST ? 'There is not enough of it to be for anything yet.' : 'Come back tomorrow. It will still be there, and so will they.') . '</p>';
    } else {
        $all = harrow_room_needy();
        $o .= "<div class='hx-ways'>";
        foreach ($ways as $kind => [$name, $line, $label]) {
            $o .= "<details id='hx-{$kind}'><summary>{$name}</summary><p>{$line}</p>";
            if (!$all[$kind]) {
                $o .= '<p>There is nobody who needs it, or they had something only just now.</p></details>';
                continue;
            }
            $o .= harrow_room_form('box', harrow_room_select("hx-to-{$kind}", $label, 'to', array_map(fn (array $x): string => "{$x['name']} ({$x['note']}), takes up to " . money_formatter($x['most']), $all[$kind])) . "<div class='hx-f'><label for='hx-sum-{$kind}'>How much</label><input type='number' id='hx-sum-{$kind}' name='sum' value='' min='" . MCC_HARROW_SPEND_LEAST . "' max='{$room['most'][$kind]}' step='1' inputmode='numeric' aria-describedby='hx-say-{$kind}' /></div><button>Have it taken over</button><small id='hx-say-{$kind}'>At most "
                . money_formatter($room['most'][$kind]) . ' at once. Leave it empty, and they get the sum behind their name.</small>', ['do' => 'spend', 'kind' => $kind], $token, 'hx-line') . '</details>';
        }
        $o .= '</div>';
    }
    $o .= '<p>Or let it be. It keeps. You may find that you like knowing it is there.</p></section>';
    $gone = $db->all("SELECT `at`, `line` FROM `v4_harrow_log` WHERE `kind` IN ('spend', 'plan') ORDER BY `id` DESC LIMIT 8");
    return $o . "<section class='hx-gone'><h4>What it was for</h4>" . ($gone ? harrow_room_lines($gone) : '<p>Nothing has gone out yet.</p>') . "<p class='hx-gap'>No player ever sees a dollar of it, in or out.</p></section>";
}

/* ---- the plans ---- */

/** Everybody at once: what is on, then the good ones and the bad ones, each with what it costs. */
function harrow_room_plans(array $h, string $token): string
{
    global $db;
    $vault = $h['vault'];
    $o = "<section class='hx-vault' id='vault'><h4>Something for everybody</h4><p class='hx-big'><b>" . money_formatter($vault) . '</b></p><p>All of it is yours to use here, in one night if you like. The rest of the house runs on what is left. Nobody is told who paid, and no player is given anything or has anything taken.</p></section>';
    foreach (harrow_plans_on() as $p) {
        $o .= "<section class='hx-on' id='plan-{$p['id']}'><h5>" . MCC_HARROW_PLANS[$p['kind']][0] . ', ' . ($p['city'] > 0 ? city_name($p['city']) : 'everywhere') . '</h5><p>' . money_formatter($p['each']) . ' each. ' . number_format($p['n']) . ' of ' . number_format($p['heads']) . " have had theirs.</p><progress max='{$p['heads']}' value='{$p['n']}' aria-label='Doors done'></progress>"
            . harrow_room_form('plans', "<button class='ghost'>Call him back</button>", ['do' => 'planoff', 'plan' => $p['id']], $token) . '</section>';
    }
    $s = resident_settings();
    if (!$s['ready'] || $s['paused']) {
        return $o . '<section><p>The residents are standing still, and nothing would come of it.</p></section>';
    }
    $cities = array_map(fn (array $c): string => (string)$c['cityname'], array_column($db->all('SELECT `cityid`, `cityname` FROM `cities` ORDER BY `cityname`'), null, 'cityid'));
    $gangs = [];
    foreach ($db->all('SELECT `x`.`gang`, `x`.`city`, `x`.`members`, `g`.`gangNAME` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE ' . MCC_HARROW_GANG_FREE . ' ORDER BY `x`.`members` DESC, `x`.`gang` LIMIT 30') as $g) {
        $gangs[(int)$g['gang']] = resident_plain(gang_plain((string)$g['gangNAME'])) . ' (' . ($cities[(int)$g['city']] ?? 'nowhere') . ", {$g['members']} strong)";
    }
    $heads = ['firms' => 0, 'gangs' => 0, 'people' => 0, 'poor' => 0, 'wards' => 0, 'cells' => 0];
    foreach ($heads as $k => $n) {
        $heads[$k] = harrow_plan_heads($k);
    }
    foreach ([true => 'Good', false => 'Bad'] as $good => $title) {
        $o .= '<section><h4>' . $title . "</h4><div class='hx-ways'>";
        foreach (MCC_HARROW_PLANS as $k => [$name, $line, $is, $how, $asks, $price]) {
            if ($is !== (bool)$good) {
                continue;
            }
            $f = '';
            if (array_intersect(['city', 'town'], $asks)) {
                $f .= harrow_room_select("hp-{$k}-city", 'Where', 'city', $how === 'string' || in_array('town', $asks, true) ? $cities : [0 => 'Everywhere'] + $cities);
            }
            foreach (['a' => 'One gang', 'b' => 'The other'] as $x => $label) {
                $f .= in_array($x, $asks, true) ? harrow_room_select("hp-{$k}-{$x}", $label, $x, $gangs, $x === 'b' ? (string)(array_keys($gangs)[1] ?? '') : '') : '';
            }
            $f .= in_array('strength', $asks, true) ? harrow_room_select("hp-{$k}-strength", 'How bad', 'strength', MCC_STRING_STRENGTHS['sick'], '2') : '';
            if (in_array('sum', $asks, true)) {
                $f .= "<div class='hx-f'><label for='hp-{$k}-sum'>" . ($k === 'pot' ? 'The prize' : 'How much altogether') . "</label><input type='number' id='hp-{$k}-sum' name='sum' min='1' max='{$vault}' step='1' inputmode='numeric' required /></div>";
            }
            $cost = match (true) {
                $how === 'door' => number_format($heads[$k]) . ' ' . MCC_HARROW_DOORS[$k][$heads[$k] === 1 ? 3 : 4] . ' everywhere. It is shared out equally, at most ' . money_formatter(MCC_HARROW_DOORS[$k][0]) . ' each' . ($heads[$k] > 0 ? ': ' . money_formatter($some = min(intdiv($vault, 10), MCC_HARROW_DOORS[$k][0] * $heads[$k])) . ' would be ' . money_formatter(intdiv($some, $heads[$k])) . ' each.' : '.'),
                $k === 'pot' => 'At most ' . money_formatter(MCC_HARROW_PLAN_POT) . '.',
                isset($heads[$k]) => money_formatter($price) . ' a head. ' . number_format($heads[$k]) . ($heads[$k] === 1 ? ' is' : ' are') . ' in there now, everywhere.',
                $how === 'string' => 'It costs ' . money_formatter(harrow_plan_price($k)) . '.',
                $k === 'wreck' => money_formatter($price) . ' a company.',
                $price > 0 => money_formatter($price) . ' a head.',
                default => 'It costs nothing, and it brings something in.',
            };
            $o .= "<details id='hx-{$k}'><summary>{$name}</summary><p>{$line}</p>" . (in_array('a', $asks, true) && count($gangs) < 2 ? '<p>There are not two gangs to be had.</p>'
                : harrow_room_form('plans', $f . '<button' . ($good ? '' : " class='danger'") . '>' . ($how === 'door' ? 'Send it round' : 'Have it done') . "</button><small>{$cost}</small>", ['do' => 'plan', 'kind' => $k], $token, 'hx-line')) . '</details>';
        }
        $o .= '</div></section>';
    }
    return $o;
}

/* ---- the book ---- */

/** Lines of his book under the day they are of. */
function harrow_room_lines(array $rows): string
{
    [$o, $day] = ['', ''];
    foreach ($rows as $r) {
        $on = date('l j F', (int)$r['at']);
        $o .= ($on === $day ? '' : ($day === '' ? '' : '</ul>') . "<h5>{$on}</h5><ul class='hx-lines'>") . '<li><time>' . date('H:i', (int)$r['at']) . '</time> <span>' . e((string)$r['line']) . '</span></li>';
        $day = $on;
    }
    return $o . '</ul>';
}

function harrow_room_book(): string
{
    global $db;
    $n = MCC_HARROW_SHOWN[3];
    $rows = $db->all("SELECT `at`, `line` FROM `v4_harrow_log` ORDER BY `id` DESC LIMIT {$n}");
    $few = array_slice($rows, 0, 14);
    $o = "<section class='hx-book' id='book'><h4>In your own hand</h4>" . (!$rows ? '<p>Nothing yet. The first line is always the hardest, and the last is usually written by somebody else.</p>' : harrow_room_lines($few)
        . (count($rows) > count($few) ? "<details id='hx-pages'><summary>Turn back a few pages</summary>" . harrow_room_lines(array_slice($rows, count($few))) . '</details>' : '')) . '</section>';
    $o .= "<section id='before'><h4>Those who had enough before</h4>";
    $past = harrow_plots_past(6);
    if (!$past) {
        return $o . '<p>Nobody has tried yet. They will want to be asked to, and then they will want to be begged not to.</p></section>';
    }
    foreach ($past as $p) {
        $o .= "<article class='hx-past'><h5>" . date('j F', $p['ended']) . '. ' . e($p['line']) . '</h5><p>' . ($p['kind'] === 'strike' ? 'Half the city, by the end. ' : "There were {$p['first']} of them. ") . "They wanted {$p['asks']} in the hundred. " . ($p['took'] > 0 ? '<strong>' . money_formatter($p['took']) . ' went with them.</strong> ' : 'Nothing went missing. ')
            . ($p['names'] ? 'You knew of ' . e(implode(', ', $p['names'])) . '.' : 'You never did find out who.') . '</p></article>';
    }
    return $o . '</section>';
}

/* ---- all of it ---- */

/** The room, from the corner he is in. $me: the name of whoever is in the chair. $said: what has just come of something, as HTML. */
function harrow_room(string $at, string $said, string $me, string $token): string
{
    $h = harrow(true);
    $now = time();
    $strike = $h['strike'] > $now;
    $mood = $strike ? 'strike' : harrow_mood($h['heat']);
    $letters = $at === 'desk' ? harrow_room_letters() : [];
    $plot = $at === 'fire' ? harrow_plot_shown(in_int('seat', -1, $_GET)) : null;     // a price costs seven queries, so it is asked for one of them at a time
    $in = $at === 'fire' ? $plot['n'] ?? 0 : (($p = harrow_plot()) === null ? 0 : count(harrow_plot_in($p)));
    [$fire, $air] = MCC_HARROW_AIR[$mood];
    $takes = $at === 'fire' ? harrow_room_takes() : null;
    $still = $at === 'fire' && resident_settings()['paused'];
    $nav = '';
    foreach (MCC_HARROW_CORNERS as $k => [$name, $line]) {
        $nav .= "<a href='staff_harrow.php" . ($k === 'fire' ? '' : "?at={$k}") . "'" . ($k === $at ? " class='on' aria-current='page'" : '') . "><b>{$name}</b><small>{$line}</small></a>";
    }
    $o = "<div class='hx hx-{$mood} at-{$at}'><header>" . harrow_room_art($mood, $strike ? 0 : $in, $strike, $h['shown'] > 0, $at === 'desk' ? count($letters) : 3) . '<h3>' . ['fire' => 'The room upstairs', 'desk' => 'The desk', 'box' => 'The strongbox', 'plans' => 'The plans', 'hcci' => 'The HCCI', 'book' => 'The book'][$at] . "</h3></header><nav aria-label='The room'>{$nav}</nav>{$said}";
    if ($at === 'fire') {
        $o .= "<section class='hx-air'><p>{$fire} " . ($still ? 'The clock on the mantel has stopped. The residents are standing still, so nobody is asked for anything, and nobody will be asked for the time they stood there. <a href="staff_residents.php">Set them going</a>.' : $air) . '</p><p class="hx-sum">'
            . ($takes['day'] > 0 ? '<b>' . money_formatter($takes['day']) . '</b> has come in today' : 'Nothing has come in today') . ($h['vault'] > 0 ? ', and there is <b>' . money_formatter($h['vault']) . '</b> downstairs.' : ', and there is nothing downstairs.') . '</p></section>';
    } elseif ($in > 0 || $strike) {
        $o .= "<p class='hx-hear'>" . ($strike ? 'The city has stopped paying you.' : 'There are people at the door.') . " <a href='staff_harrow.php#plot'>Go and look</a></p>";
    }
    if ($at !== 'desk' && ($n = city_asks_waiting()) > 0) {
        $o .= "<p class='hx-hear'>" . ($n === 1 ? 'One of the Twelve is' : "{$n} of the Twelve are") . " asking you for money. <a href='staff_harrow.php?at=desk#asks'>Read it</a></p>";
    }
    return $o . match ($at) { 'desk' => city_asks_desk($h, $token) . harrow_room_desk($letters, $token), 'box' => harrow_room_box($h, $token), 'plans' => harrow_room_plans($h, $token), 'hcci' => hcci_room($h, $token), 'book' => harrow_room_book(), default => harrow_room_fire($h, $plot, $takes, $me, $token) } . '</div>';
}
