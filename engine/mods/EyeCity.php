<?php
declare(strict_types=1);

/**
 * LMCodes: the Eye (Eye.php), gone down into one city: who runs it and who holds it, and then its blocks, its companies, its gangs or its people, one of the four at a time.
 * staff_eye.php and world.php both show it, and world.php shows less. It is read when somebody asks, and it only reads: at most seven queries, none of which counts anybody.
 *
 * WHAT A PLAYER SEES is what they could find on another page. Of a block, who holds it, and not what it earns or how it is guarded (turf.php). Of a company, no till
 * (firms.php). Of people, nobody whose whereabouts are not for sale: with a price on their head, lying low, with a false trail out, on the road or on their island (Seek.php),
 * and nobody who is not to be named to them (real_shown_sql()). Nor are they told that somebody was left out, or how many players there are. Administrators see everybody,
 * with the reason beside each of those a player would not find here.
 */
const MCC_EYE_IN = ['blocks' => 'Blocks', 'firms' => 'Companies', 'gangs' => 'Gangs', 'people' => 'People'];
const MCC_EYE_CITY_MOST = 20;              // companies, residents and players shown
const MCC_EYE_CITY_GANGS = 10;             // gangs in each of the two lists
const MCC_EYE_CITY_SEEN = 30 * 86400;      // a player who has not been seen for this long is nobody's news

/** The city, as HTML. $in is a key of MCC_EYE_IN, $now its line of the hour from eye_at() or null, $staff whether an administrator is reading, $me who is, $page the page this stands on. */
function eye_city_html(int $city, string $in, ?array $now, bool $staff, int $me, string $page): string
{
    $c = hall_state()[$city] ?? null;
    if ($c === null) {
        return "<section class='ey-city' id='city'><p class='quiet'>There is no such city on this map. Somebody may have sold you a ticket.</p></section>";
    }
    $in = isset(MCC_EYE_IN[$in]) ? $in : 'blocks';
    $turf = eye_city_turf($city);
    $rows = match ($in) {
        'blocks' => eye_city_blocks($city),
        'firms' => eye_city_firms($city),
        'gangs' => eye_city_gangs($city),
        'people' => [...eye_city_people($city, false, $staff, $me), ...eye_city_people($city, true, $staff, $me)],
    };
    people_prime([$c['don'], ...array_column($rows, $in === 'firms' ? 'owner' : ($in === 'gangs' ? 'gangPRESIDENT' : 'userid'))]);       // everybody on the page at once
    $tabs = '';
    foreach (MCC_EYE_IN as $k => $word) {
        $tabs .= "<a href='{$page}?city={$city}&amp;in={$k}#city'" . ($k === $in ? " class='on' aria-current='page'" : '') . ">{$word}</a>";
    }
    return "<section class='ey-city' id='city' aria-labelledby='ey-name'>" . eye_city_top($city, $c, $turf[0] ?? null, $staff) . eye_city_facts($now)
        . "<p class='ey-go'><a href='cityhall.php?city={$city}'>City Hall</a><a href='turf.php?city={$city}'>The streets</a><a href='residents.php?city={$city}'>Who lives here</a></p><nav class='tabs' aria-label='What to look at'>{$tabs}</nav>"
        . match ($in) {
            'blocks' => eye_city_blocks_html($city, $rows, $staff, $me),
            'firms' => eye_city_firms_html($rows, $staff),
            'gangs' => eye_city_gangs_html($rows, $turf),
            'people' => eye_city_people_html($rows, $staff, $me),
        } . '</section>';
}

/* ---- the city itself ---- */

/** The gangs with influence here this week, the most first. One query, by key. */
function eye_city_turf(int $city): array
{
    global $db;
    return $db->all('SELECT `t`.`gang` AS `gangID`, `t`.`points`, `g`.`gangNAME` FROM `v3_turf` AS `t` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `t`.`gang` WHERE `t`.`week` = ? AND `t`.`city` = ? ORDER BY `t`.`points` DESC, `t`.`gang` LIMIT ' . MCC_EYE_CITY_GANGS, [turf_week(), $city]);
}

/** Its picture, its name, who runs it and who holds it. $c is from hall_state(), $first the gang with the most influence, or null. */
function eye_city_top(int $city, array $c, ?array $first, bool $staff): string
{
    $party = (string)($c['term']['party'] ?? '');
    $don = $c['don'] > 0 ? "<a href='viewuser.php?u={$c['don']}'>" . plate_name($c['don'], $c['don_name']) . '</a>' : e($c['runs']);
    $runs = $c['runs'] === '' ? 'Nobody runs it this week. The caretaker has the keys.' : "The Don is {$don}" . ($party !== '' ? ', ' . e(hall_party($party)['name']) : '') . '.';
    // players are shown what is true for them; that residents may be going by something else is for administrators to read here
    $law = 'The policy is ' . e(hall_policy($c['own_policy'])['name']) . ', and the city ' . ($c['own'] > 0 ? "takes {$c['own']}% of what crime pays." : 'takes nothing of what crime pays.');
    if ($staff && ($c['policy'] !== $c['own_policy'] || $c['tax'] !== $c['own'])) {
        $law .= ' For residents it is ' . e(hall_policy($c['policy'])['name']) . " and {$c['tax']}%: somebody has had a word with the Don.";
    }
    $holds = $first !== null && (int)$first['points'] >= MCC_TURF_MIN_POINTS ? gang_link($first) . ' holds it this week.' : 'No gang holds it this week. It has been noticed.';
    return "<div class='ey-top'><img src='" . art_city_url($city) . "' width='1600' height='420' alt='' loading='lazy' /><h4 id='ey-name'>" . text_show($c['name']) . "</h4></div><p>{$runs} {$holds}</p><p class='quiet'>{$law}</p>";
}

/** What the hour says of it. What a player may not know is not in $now, and what did not happen is not mentioned. */
function eye_city_facts(?array $now): string
{
    if ($now === null) {
        return "<p class='quiet'>Nobody has counted this city yet. The clerk comes by once an hour, and has a cough.</p>";
    }
    $facts = [];
    foreach (['folk' => 'Residents', 'players' => 'Players', 'ward' => 'Residents in hospital', 'cells' => 'Residents in the cells', 'sick' => 'Carrying a sickness', 'arrived' => 'Residents arrived', 'fights' => 'Fights', 'hits' => 'Blows in a war', 'opened' => 'Companies opened', 'closed' => 'Companies shut', 'moved' => 'Changed hands behind doors'] as $k => $word) {
        if (isset($now[$k]) && ((int)$now[$k] !== 0 || in_array($k, ['folk', 'players', 'fights'], true))) {
            $facts[$word] = $k === 'moved' ? worth_short((int)$now[$k]) : number_format((int)$now[$k]);
        }
    }
    if (isset($now['mood'])) {
        $facts['Trade'] = ucfirst(eye_trade((int)$now['mood']));
    }
    return "<dl class='facts'>" . implode('', array_map(fn (string $word, string $n): string => "<div><dt>{$word}</dt><dd>{$n}</dd></div>", array_keys($facts), $facts)) . '</dl>';
}

/** "One", "one and two", "one, two and three". What goes in is HTML already. */
function eye_city_and(array $html): string
{
    $last = (string)array_pop($html);
    return $html ? implode(', ', $html) . ' and ' . $last : $last;
}

/* ---- blocks ---- */

/** Whoever holds the blocks: [id => row], those no player holds left out. Not racket_rows(), which writes down a city nobody has been to: looking on from above is not a visit. */
function eye_city_blocks(int $city): array
{
    global $db;
    return array_column($db->all('SELECT `b`.`id`, `b`.`userid`, `b`.`racket`, `b`.`till`, `u`.`username`, `g`.`gangNAME` FROM `v4_blocks` AS `b` LEFT JOIN `users` AS `u` ON `u`.`userid` = `b`.`userid` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0
        WHERE `b`.`city` = ? AND `b`.`userid` > 0', [$city]), null, 'id');
}

/** The ten of them where they stand, three across, with the precinct and the landmark in their places. The drawn map is ten times as heavy and is one press away. */
function eye_city_blocks_html(int $city, array $rows, bool $staff, int $me): string
{
    $town = racket_city($city);
    $held = count(array_intersect(array_column($town['blocks'], 'id'), array_keys($rows)));
    $out = '';
    for ($cell = 1; $cell <= 12; $cell++) {
        if (isset($town['spots'][$cell])) {
            $out .= "<li class='ey-spot'><span>" . ($town['spots'][$cell] === 'precinct' ? 'The precinct' : e(MCC_MAP_SPOTS[$town['spots'][$cell]])) . '</span></li>';
            continue;
        }
        $b = $town['blocks'][$cell];
        $r = $rows[$b['id']] ?? null;
        $who = $r === null ? e($town['mobs'][$b['mob']]['name']) . ' <i>(mob)</i>' : ((int)$r['userid'] === $me ? 'You' : plate_name((int)$r['userid'], $r['username'])) . ($r['gangNAME'] !== null ? ', ' . gang_show($r['gangNAME']) : '');
        $more = !$staff || $r === null ? '' : '<small>' . (isset(MCC_RACKETS[$r['racket']]) ? e(MCC_RACKETS[$r['racket']]['name']) : 'No racket') . ', ' . money_formatter(intdiv((int)$r['till'], 100)) . ' in the till</small>';
        $out .= '<li' . ($r !== null ? " class='held'" : '') . "><a href='turf.php?block={$b['id']}#block'><b>" . e($b['name']) . '</b><small>' . e(MCC_BLOCK_KINDS[$b['kind']]) . "</small><span>{$who}</span>{$more}</a></li>";
    }
    $mobs = e($town['mobs'][0]['name']) . ' and ' . e($town['mobs'][1]['name']);
    $say = $held === 0 ? "All ten blocks are the mobs': {$mobs}. Nobody has asked them to leave." : ($held === 10 ? 'The mobs have not a block left here. They will have views on that.' : "The mobs, {$mobs}, have " . (10 - $held) . " of the ten blocks. The other {$held} " . ($held === 1 ? 'is' : 'are') . ' in other hands.');
    return "<p class='quiet'>{$say}</p><ol class='ey-blocks'>{$out}</ol>";
}

/* ---- companies ---- */

/** The best of the open companies here, players' before residents'. There is no key on the city, and there are a few hundred companies in all: they are read, the twenty chosen, and only those have their people counted. */
function eye_city_firms(int $city): array
{
    global $db;
    return $db->all("SELECT `f`.`id`, `f`.`name`, `f`.`kind`, `f`.`size`, `f`.`stars`, `f`.`npc`, `f`.`till`, `f`.`owner`, `u`.`username`, (SELECT COUNT(*) FROM `v4_firm_staff` AS `s` WHERE `s`.`firm` = `f`.`id`) + (SELECT COUNT(*) FROM `v4_resident_hands` AS `h` WHERE `h`.`firm` = `f`.`id`) AS `staff`
        FROM (SELECT `id`, `name`, `kind`, `size`, `stars`, `npc`, `till`, `owner` FROM `v4_firms` WHERE `state` = 'open' AND `city` = ? ORDER BY `npc`, `stars` DESC, `size` DESC, `id` LIMIT " . MCC_EYE_CITY_MOST . ') AS `f` LEFT JOIN `users` AS `u` ON `u`.`userid` = `f`.`owner` ORDER BY `f`.`npc`, `f`.`stars` DESC, `f`.`size` DESC, `f`.`id`', [$city]);
}

function eye_city_firms_html(array $rows, bool $staff): string
{
    if (!$rows) {
        return talk_empty('briefcase', 'No company has its door open here', "Either there is no money in it or nobody has noticed. <a href='firms.php'>Companies</a> is where one is started.");
    }
    $out = '';
    foreach ($rows as $f) {
        $npc = (int)$f['npc'] === 1;                       // the tag says that it is a resident's, so the two names need not
        $staffed = (int)$f['staff'];
        $boss = $f['username'] === null ? 'nobody you could find' : ($npc ? e(resident_plain($f['username'])) : plate_name((int)$f['owner'], $f['username']));
        $out .= "<li><a href='firms.php?f={$f['id']}'><b>" . e($npc ? resident_plain($f['name']) : $f['name']) . '</b>' . ($npc ? " <span class='tag'>Residents'</span>" : '') . '<small>' . e(MCC_FIRMS[$f['kind']]['name'] ?? 'Something or other') . ", run by {$boss}. Standing {$f['stars']} of 10, size {$f['size']}, "
            . ($staffed === 0 ? 'nobody on the books' : number_format($staffed) . ' on the books') . '.' . ($staff ? ' Till: ' . money_formatter((int)$f['till']) . '.' : '') . '</small></a></li>';
    }
    return (count($rows) === MCC_EYE_CITY_MOST ? "<p class='quiet'>The first twenty, by their standing. The rest are hoping to be overlooked.</p>" : '') . "<ul class='ey-list'>{$out}</ul>";
}

/* ---- gangs ---- */

/** The residents' gangs at home here, the biggest first, with whom each is at war with under 'foes'. Two queries, or one where there are none. */
function eye_city_gangs(int $city): array
{
    global $db;
    $rows = array_column($db->all('SELECT `x`.`gang` AS `gangID`, `x`.`members`, `g`.`gangNAME`, `g`.`gangPRESIDENT`, `u`.`username` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` LEFT JOIN `users` AS `u` ON `u`.`userid` = `g`.`gangPRESIDENT`
        WHERE `x`.`city` = ? ORDER BY `x`.`members` DESC, `x`.`gang` LIMIT ' . MCC_EYE_CITY_GANGS, [$city]), null, 'gangID');
    if ($rows) {
        $in = implode(', ', array_map(intval(...), array_keys($rows)));
        foreach ($db->all("SELECT `w`.`warDECLARER` AS `a`, `w`.`warDECLARED` AS `b`, `ga`.`gangNAME` AS `an`, `gb`.`gangNAME` AS `bn` FROM `gangwars` AS `w` INNER JOIN `gangs` AS `ga` ON `ga`.`gangID` = `w`.`warDECLARER` INNER JOIN `gangs` AS `gb` ON `gb`.`gangID` = `w`.`warDECLARED`
            WHERE `w`.`warDECLARER` IN ({$in}) OR `w`.`warDECLARED` IN ({$in}) ORDER BY `w`.`warID`") as $w) {
            foreach ([['a', 'bn'], ['b', 'an']] as [$us, $them]) {
                if (isset($rows[(int)$w[$us]])) {
                    $rows[(int)$w[$us]]['foes'][] = gang_show($w[$them]);
                }
            }
        }
    }
    return $rows;
}

function eye_city_gangs_html(array $rows, array $turf): string
{
    $line = fn (array $g, string $small): string => "<li><a href='gangs.php?action=view&amp;ID={$g['gangID']}'><b>" . gang_show($g['gangNAME']) . "</b><small>{$small}</small></a></li>";
    $home = $sway = '';
    foreach ($rows as $g) {
        $n = (int)$g['members'];
        $home .= $line($g, number_format($n) . ($n === 1 ? ' member' : ' members') . ((int)$g['gangPRESIDENT'] > 0 && $g['username'] !== null ? ', with ' . plate_name((int)$g['gangPRESIDENT'], $g['username']) . ' in the chair' : ', and an empty chair') . '. ' . (isset($g['foes']) ? 'At war with ' . eye_city_and($g['foes']) . '.' : 'At war with nobody, for now.'));
    }
    foreach ($turf as $i => $g) {
        $sway .= $line($g, number_format((int)$g['points']) . ' influence this week' . ($i > 0 ? '.' : ((int)$g['points'] >= MCC_TURF_MIN_POINTS ? '. The city is theirs until somebody does more.' : '. It takes ' . MCC_TURF_MIN_POINTS . ' to hold the place.')));
    }
    return '<h5>At home here</h5>' . ($home !== '' ? "<ul class='ey-list'>{$home}</ul>" : "<p class='quiet'>None of the residents' gangs lives here. The neighbours have not complained.</p>")
        . '<h5>With influence this week</h5>' . ($sway !== '' ? "<ul class='ey-list'>{$sway}</ul>" : "<p class='quiet'>Nobody has done a thing for their gang here since Monday. <a href='turf.php'>How a city is won.</a></p>");
}

/* ---- people ---- */

/**
 * People here: residents by their level, or players by when they were last seen. One query, by the key on the city, which gives the residents in order so that it stops at the twentieth.
 * For a player the question itself leaves out whoever is not to be found; an administrator gets everybody, and what eye_city_hidden() needs to say why a player would not.
 */
function eye_city_people(int $city, bool $residents, bool $staff, int $me): array
{
    global $db;
    $now = time();
    $may = $more = $join = '';
    if ($staff) {
        $more = ", (SELECT COUNT(*) FROM `v3_bounties` AS `b` WHERE `b`.`status` = 'open' AND `b`.`target` = `u`.`userid`) AS `price`, `he`.`low_until`, `co`.`trail_until`, `co`.`trail_city`, `co`.`double_until`, `tr`.`dest`, `tr`.`arrives`, `il`.`there`, `u`.`fedjail`, (" . follow_open('u') . ') AS `named`';
        $join = ' LEFT JOIN `v4_heat` AS `he` ON `he`.`userid` = `u`.`userid` LEFT JOIN `v4_covers` AS `co` ON `co`.`userid` = `u`.`userid` LEFT JOIN `v3_travel` AS `tr` ON `tr`.`userid` = `u`.`userid` LEFT JOIN `v4_islands` AS `il` ON `il`.`userid` = `u`.`userid`';
    } else {
        $may = ' AND ' . real_shown_sql('u', $me) . ' AND NOT (' . seek_unseen_sql('u', $now) . ' OR ' . seek_away_sql('u', $now) . ')';
    }
    $cols = '`u`.`userid`, `u`.`username`, `u`.`user_level`, `u`.`level`, `u`.`laston`, `u`.`hospital`, `u`.`jail`';
    return $residents
        ? $db->all("SELECT STRAIGHT_JOIN {$cols}, `r`.`trade`, `r`.`doing`, `r`.`did_at`, `r`.`starts`{$more} FROM `users` AS `u` FORCE INDEX (`v8_town`) INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1{$join}
            WHERE `u`.`location` = ? AND `u`.`user_level` = 0{$may} ORDER BY `u`.`level` DESC, `u`.`userid` DESC LIMIT " . MCC_EYE_CITY_MOST, [$city])
        : $db->all("SELECT {$cols}{$more} FROM `users` AS `u` FORCE INDEX (`v8_town`){$join} WHERE `u`.`location` = ? AND `u`.`user_level` > 0 AND `u`.`laston` > ?" . cast_gone_sql() . "{$may} ORDER BY `u`.`laston` DESC, `u`.`userid` LIMIT " . MCC_EYE_CITY_MOST, [$city, $now - MCC_EYE_CITY_SEEN]);
}

/** Why a player would not find this one here, in words for administrators, or ''. $r is a row of theirs. HTML. */
function eye_city_hidden(array $r, int $now): string
{
    $city = fn (int $id): string => text_show(city_name($id) ?: 'nowhere on the map');
    $why = [];
    if ((int)$r['arrives'] > $now) {
        $why[] = 'travelling to ' . ((int)$r['dest'] === MCC_TRAVEL_ISLAND ? 'their island' : $city((int)$r['dest']));
    }
    if ((int)$r['there'] > $now - MCC_ISLAND_STAY) {
        $why[] = 'on their island';
    }
    if ((int)$r['low_until'] > $now) {
        $why[] = 'lying low';
    }
    if ((int)$r['trail_until'] > $now) {
        $why[] = 'with a false trail to ' . $city((int)$r['trail_city']);
    }
    if ((int)$r['double_until'] > $now) {
        $why[] = 'with a double about';
    }
    if ((int)$r['price'] > 0) {
        $why[] = 'with a price on their head';
    }
    if ((int)$r['fedjail'] > 0) {
        $why[] = 'in federal jail';
    } elseif ((int)$r['named'] === 0) {
        $why[] = 'not to be named on lists';
    }
    if (cast_is((int)$r['userid'])) {
        $why[] = 'one of the Twelve, who have a page of their own';
    }
    return eye_city_and($why);
}

function eye_city_people_html(array $rows, bool $staff, int $me): string
{
    $now = time();
    $trades = resident_words()['trades'];
    $lists = ['', ''];
    foreach ($rows as $r) {
        $npc = (int)$r['user_level'] === 0;
        $under = "Level {$r['level']}" . ($npc ? ', ' . e(lcfirst($trades[$r['trade']][0] ?? 'between jobs')) . '. ' . e(resident_doing($r)) : ', seen ' . e(talk_ago((int)$r['laston'], $now))) . '.';
        $why = $staff ? eye_city_hidden($r, $now) : '';
        $lists[(int)$npc] .= people_row($r, $under . ($why !== '' ? "<br /><b class='ey-hid'>Hidden from players:</b> {$why}." : ''), ($npc ? '' : people_state($r)) . ($staff ? "<a class='ey-file' href='staff_player.php?u={$r['userid']}'>File</a>" : ''), '', (int)$r['userid'] === $me);
    }
    // to a player an empty list says that nobody can be seen, and not that nobody is there
    return '<h5>Players seen lately</h5>' . ($lists[0] !== '' ? "<ul class='people'>{$lists[0]}</ul>" : "<p class='quiet'>" . ($staff ? 'No player here has been seen for a month.' : 'Nobody anybody will name. That is not the same as nobody.') . '</p>')
        . '<h5>Residents, from the top</h5>' . ($lists[1] !== '' ? "<ul class='people'>{$lists[1]}</ul>" : "<p class='quiet'>" . ($staff ? 'Not one resident. The rooms are to let.' : 'No resident who cares to be found. The curtains moved, though.') . '</p>');
}
