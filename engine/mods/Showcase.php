<?php
declare(strict_types=1);

/**
 * The showcase: what a player's profile says about them. Every part of the game somebody can have a place in gives a
 * card here: their gang, their companies, the club, the island, the rooms, the car, the horse, the dog.
 *
 *     showcase($r)                 everything one player has to show, as cards. $r is their row of `users` with gangNAME
 *     showcase_hero($r, $case)     them, at full length, in front of the city or of something they own
 *     showcase_wall($case)         the cards
 *     showcase_ranks($r, $case)    where they stand in the city, and how few people hold their medals
 *     showcase_save($userid, ...)  what they stand in front of, which card is first, and which are nobody's business
 *
 * Only what the city could find out anyway is ever a card. A night's work, a photograph somebody would rather not have
 * taken, a second loyalty, a plate for printing money, a train that was robbed: none of them is asked for here, not even
 * for the player's own eyes, so none can be given away by a mistake on this page.
 */

/** Every kind of card: its icon, and what it is called where a player chooses what to show. */
const MCC_SHOWCASE = [
    'ride' => ['car', 'The car you show people'],
    'founder' => ['star', 'Your stone in the founders&rsquo; wall'],
    'office' => ['hall', 'Your seat at City Hall'], 'gang' => ['users', 'Your gang'], 'firm' => ['briefcase', 'Your companies'], 'post' => ['key', 'The company you work for'], 'job' => ['hammer', 'Your job'], 'coins' => ['chart', 'Coins held openly'], 'craft' => ['mask', 'Your best criminal trade'], 'known' => ['star', 'What you are known for'], 'house' => ['home', 'Your house'], 'minder' => ['shield', 'Who walks beside you'],
    'club' => ['star', 'Your club'], 'island' => ['anchor', 'Your island'], 'loft' => ['home', 'Your rooms'], 'car' => ['car', 'Your racing car'], 'horse' => ['trophy', 'Your horses'],
    'pet' => ['paw', 'Your pet'], 'boat' => ['crate', 'Your boat'], 'hunter' => ['crosshair', 'Your hunter&rsquo;s licence'], 'drafts' => ['map', 'Your drawings'], 'cards' => ['cards', 'Your name at the card tables'],
    'school' => ['cap', 'What you did at school'],
    'stall' => ['cart', 'Your stall'], 'rail' => ['ticket', 'Trains you brought in'], 'screen' => ['star', 'Your pictures'],
];

/** How they have arranged it: ['back', 'lead', 'hide' => [kind, ...]]. */
function showcase_choice(array $x): array
{
    return ['back' => (string)($x['s_back'] ?? ''), 'lead' => (string)($x['s_lead'] ?? ''), 'title' => (string)($x['s_title'] ?? ''), 'ranks' => (string)($x['s_ranks'] ?? ''), 'ranked' => (int)($x['s_ranked'] ?? 0), 'hide' => array_values(array_intersect(explode(',', (string)($x['s_hide'] ?? '')), array_keys(MCC_SHOWCASE)))];
}

/** Everything that hangs on one row a player, in one query. Every join is on a primary key, and every count has a key of its own. */
function showcase_facts(int $userid): array
{
    global $db;
    return $db->row("SELECT `s`.`back` AS `s_back`, `s`.`lead` AS `s_lead`, `s`.`hide` AS `s_hide`, `s`.`title` AS `s_title`, `s`.`ranks` AS `s_ranks`, `s`.`ranked` AS `s_ranked`,
            `cl`.`name` AS `cl_name`, `cl`.`sign` AS `cl_sign`, `cl`.`city` AS `cl_city`, `cl`.`tier` AS `cl_tier`, `cl`.`nights` AS `cl_nights`, `cl`.`best` AS `cl_best`,
            `i`.`name` AS `i_name`, `i`.`seed` AS `i_seed`, `i`.`jetty` AS `i_jetty`, `i`.`airstrip` AS `i_airstrip`, `i`.`ground` AS `i_ground`, `i`.`house` AS `i_house`, `i`.`safe` AS `i_safe`, `i`.`store` AS `i_store`, `i`.`guards` AS `i_guards`, `i`.`garden` AS `i_garden`, `i`.`pool` AS `i_pool`, `i`.`bar` AS `i_bar`, `i`.`shoot` AS `i_shoot`, `i`.`yacht` AS `i_yacht`, `i`.`closed` AS `i_closed`,
            `l`.`shape` AS `l_shape`, `l`.`name` AS `l_name`, `l`.`city` AS `l_city`, `l`.`stars` AS `l_stars`, `l`.`votes` AS `l_votes`,
            `m`.`races` AS `m_races`, `m`.`wins` AS `m_wins`, `m`.`rating` AS `m_rating`,
            `h`.`standing` AS `h_standing`, `h`.`brought` AS `h_brought`,
            `p`.`name` AS `p_name`, `p`.`type` AS `p_type`, `p`.`level` AS `p_level`, `p`.`races` AS `p_races`, `p`.`wins` AS `p_wins`,
            `b`.`type` AS `b_type`, `b`.`name` AS `b_name`, `b`.`paint` AS `b_paint`, `b`.`hull` AS `b_hull`, `b`.`trips` AS `b_trips`,
            `d`.`rep` AS `d_rep`, `d`.`beaten` AS `d_beaten`, `d`.`firsts` AS `d_firsts`, (SELECT COUNT(*) FROM `v4_drafts` WHERE `userid` = `me`.`id` AND `state` = 'out') AS `d_out`,
            (SELECT COUNT(*) FROM `houses` WHERE `hWILL` < `u`.`maxwill`) AS `x_rank`, (SELECT `hNAME` FROM `houses` WHERE `hWILL` = `u`.`maxwill` LIMIT 1) AS `x_house`,
            (SELECT COUNT(*) FROM `v4_deeds` WHERE `owner` = `me`.`id`) AS `x_deeds`, (SELECT COUNT(*) FROM `v4_guard_men` WHERE `userid` = `me`.`id` AND `gone` = 0 AND `post` = 'street') AS `x_guards`,
            (SELECT `skill` FROM `v4_craft` WHERE `userid` = `me`.`id`) AS `x_craft`, (SELECT GROUP_CONCAT(`skill`, ':', `ranks`) FROM `v4_skills` WHERE `userid` = `me`.`id`) AS `x_skills`, (SELECT `life` FROM `v4_craft` WHERE `userid` = `me`.`id`) AS `x_life`,
            (SELECT COALESCE(FLOOR(SUM(`k`.`qty` * `c`.`price`) / " . MCC_COIN_ONE . "), 0) FROM `v4_coin_held` AS `k` INNER JOIN `v4_coins` AS `c` ON `c`.`id` = `k`.`coin` AND `c`.`state` = 'live' WHERE `k`.`userid` = `me`.`id`) AS `x_coins`,
            `t`.`rep` AS `t_rep`, `t`.`hands` AS `t_hands`, (SELECT COUNT(*) FROM `v4_track_cups` WHERE `owner` = `me`.`id`) AS `k_cups`,
            `j`.`jID` AS `j_id`, `j`.`jNAME` AS `j_name`, `j`.`jTRADE` AS `j_trade`, `jr`.`jrNAME` AS `j_rank`, `jr`.`jrPAY` AS `j_pay`, `st`.`name` AS `st_name`, `r`.`safe` AS `r_safe`,
            `gr`.`name` AS `g_rank`, `gh`.`emblem` AS `g_emblem`, `gh`.`grade` AS `g_grade`, `gm`.`made` AS `g_made`, `gs`.`username` AS `g_sponsor`, `g`.`gangPRESIDENT` AS `g_boss`, `g`.`gangVICEPRES` AS `g_vice`, `g`.`gangRESPECT` AS `g_respect`, `g`.`gangPREF` AS `g_tag`,
            (SELECT COUNT(*) FROM `users` WHERE `gang` = `g`.`gangID`) AS `g_people`,
            EXISTS (SELECT 1 FROM `v4_firms` WHERE `owner` = `me`.`id`) OR EXISTS (SELECT 1 FROM `v4_firms` WHERE `manager` = `me`.`id`) OR EXISTS (SELECT 1 FROM `v4_firm_staff` WHERE `userid` = `me`.`id`) AS `f_any`, (SELECT `sky` FROM `v4_firm_days` WHERE `day` = " . firm_today() . ") AS `f_sky`,
            (SELECT GROUP_CONCAT(`model`, '|', `paint`, '|', `trim`, '|', `cond` ORDER BY `cond` DESC, `id`) FROM `v4_motor_cars` WHERE `userid` = `me`.`id` AND `hot_until` <= ?) AS `m_cars`,
            `ho`.`name` AS `ho_name`, `ho`.`coat` AS `ho_coat`, `ho`.`looks` AS `ho_looks`, `ho`.`runs` AS `ho_runs`, `ho`.`wins` AS `ho_wins`, (SELECT COUNT(*) FROM `v4_track_horses` WHERE `owner` = `me`.`id`) AS `ho_yard`,
            (SELECT `city` FROM `v4_hall_terms` WHERE `closed` = 0 AND `ousted` = 0 AND `userid` = `me`.`id` ORDER BY `week` DESC LIMIT 1) AS `o_city`, " . MCC_CINEMA_WON . " AS `y_ushers`,
            `sch`.`degree` AS `sch_degree`, `sch`.`firsts` AS `sch_firsts`, `sch`.`merits` AS `sch_merits`, `sch`.`passes` AS `sch_passes`, `sch`.`caught` AS `sch_caught`, " . showroom_columns() . "
        FROM (SELECT ? AS `id`) AS `me` INNER JOIN `users` AS `u` ON `u`.`userid` = `me`.`id`
            LEFT JOIN `v4_showcase` AS `s` ON `s`.`userid` = `me`.`id` LEFT JOIN `v4_clubs` AS `cl` ON `cl`.`userid` = `me`.`id` LEFT JOIN `v4_islands` AS `i` ON `i`.`userid` = `me`.`id`
            LEFT JOIN `v4_lofts` AS `l` ON `l`.`userid` = `me`.`id` LEFT JOIN `v4_motor_garage` AS `m` ON `m`.`userid` = `me`.`id` LEFT JOIN `v4_hunters` AS `h` ON `h`.`userid` = `me`.`id`
            LEFT JOIN `v3_pets` AS `p` ON `p`.`userid` = `me`.`id` LEFT JOIN `v4_port_boats` AS `b` ON `b`.`userid` = `me`.`id` LEFT JOIN `v4_draft_people` AS `d` ON `d`.`userid` = `me`.`id`
            LEFT JOIN `v4_table_people` AS `t` ON `t`.`userid` = `me`.`id` LEFT JOIN `v3_stalls` AS `st` ON `st`.`userid` = `me`.`id` LEFT JOIN `v4_rail_players` AS `r` ON `r`.`userid` = `me`.`id`
            LEFT JOIN `v4_track_horses` AS `ho` ON `ho`.`id` = (SELECT `id` FROM `v4_track_horses` WHERE `owner` = `me`.`id` ORDER BY `won` DESC, `id` LIMIT 1)
            LEFT JOIN `v4_scholars` AS `sch` ON `sch`.`userid` = `me`.`id`
            LEFT JOIN `jobs` AS `j` ON `j`.`jID` = `u`.`job` LEFT JOIN `jobranks` AS `jr` ON `jr`.`jrID` = `u`.`jobrank` AND `jr`.`jrJOB` = `j`.`jID`
            LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0 LEFT JOIN `v4_gang` AS `gh` ON `gh`.`gang` = `g`.`gangID`
            LEFT JOIN `v4_gang_posts` AS `gp` ON `gp`.`userid` = `me`.`id` AND `gp`.`gang` = `g`.`gangID` LEFT JOIN `v4_gang_ranks` AS `gr` ON `gr`.`id` = `gp`.`rank`
            LEFT JOIN `v4_gang_made` AS `gm` ON `gm`.`gang` = `g`.`gangID` AND `gm`.`userid` = `me`.`id` AND `gm`.`state` = 'made' LEFT JOIN `users` AS `gs` ON `gs`.`userid` = `gm`.`sponsor`" . showroom_joins('`me`.`id`'), [time(), $userid]) ?? [];
}

/** One card: what it is called, a line under it, where it leads, and its picture. */
function showcase_card(string $kind, string $label, string $title, string $line, string $to = '', string $art = '', string $tone = ''): array
{
    return ['kind' => $kind, 'icon' => MCC_SHOWCASE[$kind][0], 'label' => $label, 'title' => $title, 'line' => $line, 'to' => $to, 'art' => $art, 'tone' => $tone];
}

/** Everything one player has to show: ['cards' => [...], 'choice' => [...], 'backs' => [key => [name, html]]]. Text in a card is ready to print. */
function showcase(array $r): array
{
    global $db;
    $id = (int)$r['userid'];
    $x = showcase_facts($id);
    $n = fn (string $k): int => (int)($x[$k] ?? 0);
    $many = fn (int $c, string $one, string $more = ''): string => number_format($c) . ' ' . ($c === 1 ? $one : ($more !== '' ? $more : $one . 's'));
    $phase = art_phase();
    $cards = $backs = [];

    if (($ride = showroom_shown($x)) !== null) {
        $cards[] = showcase_card('ride', 'Seen in', e(showroom_spec($ride['model'])['name']), $n('z_nods') > 0 ? $many($n('z_nods'), 'nod') . ' at the Sunday meet' : 'Parked where you cannot miss it', 'showroom.php?v=meet', "<div class='sc-kerb'>" . showroom_any($ride, 'car') . showroom_plate((string)$ride['plate']) . '</div>', 'large');
    }
    if (isset(founders_worn()[$id])) {
        $stone = founders_worn()[$id];
        $cards[] = showcase_card('founder', 'Here first', "Founder, number {$stone}", 'Of ' . MCC_FOUNDERS . ', and there will be no more', 'founders.php', "<div class='sc-plain'>" . founder_stone($stone, 76) . '</div>');
    }

    if (isset($x['o_city'])) {
        $city = $n('o_city');
        $head = (int)($GLOBALS['set']['engine_hall_head'] ?? 0) === $id;
        $cards[] = showcase_card('office', $head ? MCC_DONS_HEAD : 'In office', 'The Don of ' . e(city_name($city)), $head ? 'And at the head of the government' : 'Sets the tax and signs the works', "cityhall.php?city={$city}", hall_building($city, 0, 0, $phase !== 'day'), 'wide');
    }
    if ((int)$r['gang'] > 0 && ($r['gangNAME'] ?? null) !== null) {
        $known = [$GLOBALS['mcc_emblems'] ?? null, $GLOBALS['mcc_grades'] ?? null];             // drawing a crest reads every gang's emblem, and one is enough here
        if ($known[0] === null) {
            [$GLOBALS['mcc_emblems'], $GLOBALS['mcc_grades']] = [[(int)$r['gang'] => (string)$x['g_emblem']], [(int)$r['gang'] => $n('g_grade')]];
        }
        [$field, $mark] = gang_colours((int)$r['gang']);
        $role = $n('g_boss') === $id ? 'President' : ($n('g_vice') === $id ? 'Vice president' : ($x['g_rank'] !== null ? e((string)$x['g_rank']) : 'Member'));
        $cards[] = showcase_card('gang', $role, gang_show($r['gangNAME']), ($n('g_grade') > 0 ? MCC_GANG_GRADES[$n('g_grade')][0] . ', ' : '') . $many($n('g_people'), 'member') . ', ' . number_format($n('g_respect')) . ' respect' . ($n('g_made') > 0 ? '. Made ' . date('j F Y', $n('g_made')) . (($x['g_sponsor'] ?? null) !== null ? ', vouched for by ' . e((string)$x['g_sponsor']) : '') : ''), "gangs.php?action=view&amp;ID={$r['gang']}",
            "<div class='sc-crest' style='--f:{$field};--m:{$mark}'>" . gang_crest((int)$r['gang'], (string)$r['gangNAME'], (string)$x['g_tag'], 96) . '</div>');
        [$GLOBALS['mcc_emblems'], $GLOBALS['mcc_grades']] = $known;
    }
    $sky = null;
    foreach ($n('f_any') === 0 ? [] : array_map('firm_unpack', $db->all("SELECT * FROM `v4_firms` WHERE `owner` = ? AND `state` <> 'closed' UNION SELECT * FROM `v4_firms` WHERE `manager` = ? AND `state` <> 'closed'
                       UNION SELECT `f`.* FROM `v4_firm_staff` AS `p` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `p`.`firm` AND `f`.`state` <> 'closed' WHERE `p`.`userid` = ? ORDER BY `class` DESC, `id`", [$id, $id, $id])) as $f) {
        $sky ??= $x['f_sky'] ?? firm_world()[firm_today()]['sky'] ?? 'clear';
        $owns = (int)$f['owner'] === $id;
        $art = firm_scene($f, $sky, $phase);
        $cards[] = showcase_card($owns ? 'firm' : 'post', $owns ? 'Owner' : ((int)$f['manager'] === $id ? 'Manager' : 'Works at'), e((string)$f['name']),
            e(MCC_FIRMS[$f['kind']]['name']) . ' in ' . e(city_name((int)$f['city'])) . ', standing ' . (int)$f['stars'] . ' of 10' . (($line = group_line($f)) !== '' ? '. A ' . $line : '') . e($owns ? line_card($f) : ''), "firms.php?f={$f['id']}", $art, 'wide');
        if ($owns) {
            $backs['firm'] ??= [e((string)$f['name']), $art];
        }
    }
    if (isset($x['j_rank'])) {
        $job = ['jTRADE' => $x['j_trade'], 'jNAME' => $x['j_name']];
        $trade = career_trade($job, isset(MCC_CAREERS[$x['j_trade']]) || isset(MCC_CAREER_FIRMS[$x['j_name']]) ? [] : career_rungs($n('j_id')));
        $cards[] = showcase_card('job', 'Works for a living', e((string)$x['j_rank']), 'At ' . e((string)$x['j_name']) . ', ' . money_formatter($n('j_pay')) . ' a day', '', career_view($trade));
    }
    if (isset($x['cl_name'])) {
        $sign = json_decode((string)$x['cl_sign'], true) ?: [];
        $cards[] = showcase_card('club', 'Their club', e((string)$x['cl_name']), MCC_CLUB_TIERS[$n('cl_tier')]['name'] . ' in ' . e(city_name($n('cl_city'))) . ', ' . $many($n('cl_nights'), 'night') . ' open', "club.php?u={$id}",
            "<div class='sc-neon'>" . club_sign((string)$x['cl_name'], $sign) . '</div>');
    }
    if (isset($x['i_name'])) {
        $isle = ['seed' => $n('i_seed'), 'name' => (string)$x['i_name']];
        foreach (['jetty', 'airstrip', 'ground', 'house', 'safe', 'store', 'guards', 'garden', 'pool', 'bar', 'shoot', 'yacht'] as $part) {
            $isle[$part] = in_array($part, ['safe', 'store', 'guards'], true) ? 0 : $n("i_{$part}");           // the vault, the stores and the guards are not on the postcard
        }
        $art = island_scene($isle, $phase);
        $cards[] = showcase_card('island', 'Private island', e((string)$x['i_name']), $isle['house'] > 0 ? 'A house, a beach, and nobody else' : 'Sand, trees and nobody&rsquo;s opinion', $n('i_closed') ? '' : "island.php?u={$id}", $art, 'wide');
        $backs['island'] = [e((string)$x['i_name']), $art];
    }
    if (isset($x['l_shape'], MCC_LOFT_SHAPES[$x['l_shape']])) {
        $s = MCC_LOFT_SHAPES[$x['l_shape']];
        $cards[] = showcase_card('loft', 'Lives high up', $x['l_name'] !== '' ? e((string)$x['l_name']) : e($s['name']), "{$s['up']} metres over " . e(city_name($n('l_city'))) . ($n('l_votes') > 0 ? ', ' . round($n('l_stars') / $n('l_votes'), 1) . ' stars' : ''), "loft.php?u={$id}", showcase_tower($s['up'], $id));
    }
    if ($n('m_races') > 0) {                    // somebody who races has shown the car already. One the police are still looking for stays under its sheet
        $cars = array_map(fn (string $c): array => array_combine(['model', 'paint', 'trim', 'cond'], explode('|', $c)), array_filter(explode(',', (string)$x['m_cars'])));
        usort($cars, fn (array $a, array $b): int => showroom_spec($b['model'])['price'] <=> showroom_spec($a['model'])['price']);
        $car = $cars[0] ?? null;
        $cards[] = showcase_card('car', 'Street racer', $car !== null ? e(showroom_spec($car['model'])['name']) : 'Between cars', $many($n('m_wins'), 'win') . ' in ' . $many($n('m_races'), 'race') . ', rated ' . number_format($n('m_rating')), '',
            "<div class='sc-road'>" . ($car !== null ? showroom_any($car, 'car') : ui_icon('car', 72)) . '</div>');
    }
    if (isset($x['ho_name'])) {
        $cards[] = showcase_card('horse', $n('ho_yard') > 1 ? 'Best of ' . $n('ho_yard') . ' horses' : 'Owns a racehorse', e((string)$x['ho_name']), $many($n('ho_wins'), 'win') . ' in ' . $many($n('ho_runs'), 'run')
            . ($n('k_cups') > 0 ? ', ' . $many($n('k_cups'), 'cup') : ''), 'track.php', "<div class='sc-turf'>" . track_horse_svg((string)$x['ho_coat'], $n('ho_looks'), 200) . '</div>');
    }
    if (isset($x['p_name'], MCC_PET_TYPES[$x['p_type']])) {
        $cards[] = showcase_card('pet', 'Goes nowhere without', e((string)$x['p_name']), MCC_PET_TYPES[$x['p_type']] . ', level ' . $n('p_level') . ($n('p_races') > 0 ? ', ' . $many($n('p_wins'), 'win') : ''), '',
            "<div class='sc-rug'>" . pet_svg((string)$x['p_type'], $id, $n('p_level'), 100, $n('p_wins')) . '</div>');
    }
    if (isset($x['b_type'], MCC_PORT_BOATS[$x['b_type']])) {
        $cards[] = showcase_card('boat', 'Out of the harbour', $x['b_name'] !== '' ? e((string)$x['b_name']) : MCC_PORT_BOATS[$x['b_type']][0], MCC_PORT_BOATS[$x['b_type']][0], '', "<div class='sc-sea'>" . port_boat_svg((string)$x['b_type'], (string)$x['b_paint'], (string)$x['b_name'], $n('b_hull')) . '</div>');
    }
    $plain = fn (string $icon): string => "<div class='sc-plain'>" . ui_icon($icon, 76) . '</div>';
    if ($n('h_brought') > 0) {
        $cards[] = showcase_card('hunter', 'Bounty hunter', MCC_HUNT_RANKS[hunter_rank_at($n('h_standing'))][1], $many($n('h_brought'), 'person', 'people') . ' brought in', '', $plain('crosshair'));
    }
    if ($n('d_out') > 0 || $n('d_beaten') > 0) {
        $cards[] = showcase_card('drafts', 'The Drafting Room', drafts_title($n('d_rep')), implode(', ', array_filter([$n('d_out') > 0 ? $many($n('d_out'), 'drawing') . ' on the board' : '', $n('d_beaten') > 0 ? $many($n('d_beaten'), 'place') . ' got out of' : ''])), 'vaults.php', $plain('map'));
    }
    if ($n('t_hands') >= 50) {
        $cards[] = showcase_card('cards', 'At the card tables', tables_rep_title($n('t_rep')), $many($n('t_hands'), 'hand') . ' played', 'cardroom.php?t=name', $plain('cards'));
    }
    if (isset($x['st_name'])) {
        $cards[] = showcase_card('stall', 'Runs a stall', e((string)$x['st_name']), 'Open for business', "stall.php?u={$id}", $plain('cart'));
    }
    if ($n('r_safe') > 0) {
        $cards[] = showcase_card('rail', 'The Night Mail', 'Guard', $many($n('r_safe'), 'train') . ' brought in safe', 'train.php', $plain('ticket'));
    }
    if (($school = school_card($x)) !== null) {
        $cards[] = showcase_card('school', $school[0], $school[1], $school[2], 'education.php', $plain('cap'));
    }
    if ($n('y_ushers') > 0) {
        $cards[] = showcase_card('screen', 'At the Picture House', $many($n('y_ushers'), 'brass usher'), 'In the city\'s favourite picture of the week', 'cinema.php', "<div class='sc-man'>" . cinema_usher(96) . '</div>');
    }
    if ($n('x_rank') > 0 && isset($x['x_house'])) {              // what is in the vault, and what guards it, is for a burglar to find out
        $home = text_show(text_from_html((string)$x['x_house']));
        $cards[] = showcase_card('house', 'Lives in', $home, $n('x_deeds') > 0 ? 'And owns ' . $many($n('x_deeds'), 'other house', 'other houses') : 'With the lights on', '', estate_picture((string)$x['x_house'], $n('x_rank'), [], 'dusk'));
    }
    if ($n('x_guards') > 0 && ($g = minders_with($id)) !== null) {
        $cards[] = showcase_card('minder', 'Never walks alone', e($g['name']), e(minder_title($g)) . ', ' . $many((int)$g['days'], 'day') . ' beside them', '', "<div class='sc-man'>" . minder_figure($g, 170) . '</div>');
    }
    if (($known = ability_read((string)($x['x_skills'] ?? ''))) !== null) {
        $cards[] = showcase_card('known', 'Known for', MCC_ABILITIES[$known['key']]['name'], MCC_ABILITIES[$known['key']]['known'], 'skills.php#end', "<div class='sc-plain'>" . ability_mark($known['key'], 84) . '</div>');
    }
    if (($x['x_craft'] ?? '') !== '' && ($craft = caper_best(json_decode((string)$x['x_craft'], true) ?: [])) !== null) {
        $cards[] = showcase_card('craft', 'Criminal trade', e($craft['name']), "Level {$craft['level']} of 100" . (($called = wake_called(['life' => json_decode((string)($x['x_life'] ?? ''), true) ?: []])) !== null ? ". Known as {$called['name']}" : ''), 'criminal.php', $plain('mask'));
    }
    if ($n('x_coins') > 0) {                                  // only what the exchange's own list shows; a wallet of their own is never mentioned
        $cards[] = showcase_card('coins', 'Trades coins', money_formatter($n('x_coins')), 'Held at the exchange', 'crypto.php', $plain('chart'));
    }
    $choice = showcase_choice($x);
    // the card they put first, then the rest as they come
    usort($cards, fn (array $a, array $b): int => ($b['kind'] === $choice['lead']) <=> ($a['kind'] === $choice['lead']));
    return ['cards' => $cards, 'choice' => $choice, 'backs' => $backs];
}

/** What the hall of fame measures: the SQL, what the best of them is called, and what the rest are placed by. */
const MCC_SHOWCASE_RANKS = [
    'level' => ['`u`.`level`', 'Highest level in the city', 'highest level'], 'total' => ['(`s`.`strength` + `s`.`agility` + `s`.`guard` + `s`.`labour` + `s`.`IQ`)', 'Best all round', 'best all round'],
    'strength' => ['`s`.`strength`', 'Strongest in the city', 'strongest'], 'agility' => ['`s`.`agility`', 'Fastest in the city', 'fastest'], 'guard' => ['`s`.`guard`', 'Hardest to hurt', 'hardest to hurt'],
    'labour' => ['`s`.`labour`', 'Hardest worker in the city', 'hardest worker'], 'iq' => ['`s`.`IQ`', 'Sharpest mind in the city', 'sharpest'], 'money' => ['`u`.`money`', 'Most cash in the city', 'most cash'],
];
/** How long a place in the city is good for before it is counted again. */
const MCC_SHOWCASE_RANKED = 600;

/**
 * Where a player stands: ['of' => how many are counted, 'at' => [board => [place, how many are behind them]], 'up' => the next one above them by level,
 * 'rare' => [medal => how many hold it], rarest first]. It means reading everybody, so that is kept for ten minutes. 'earned' and 'fame' are read now.
 */
function showcase_ranks(array $r, array $case): array
{
    global $db;
    $id = (int)$r['userid'];
    $kept = json_decode($case['choice']['ranks'], true);
    $earned = achievements_public(achievements_earned($id));
    $now = ['earned' => $earned, 'fame' => fame_of($id, $earned)];
    if (is_array($kept) && $case['choice']['ranked'] > time() - MCC_SHOWCASE_RANKED && count($kept['rare']) === count($earned)) {
        return $kept + $now;
    }
    $mine = $db->row('SELECT ' . implode(', ', array_map(fn (string $k, array $b): string => "{$b[0]} AS `{$k}`", array_keys(MCC_SHOWCASE_RANKS), MCC_SHOWCASE_RANKS)) . ' FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`userid` = ?', [$id]);
    $out = ['of' => 0, 'at' => [], 'up' => null, 'rare' => []];
    if ($mine !== null) {
        $sql = $with = [];
        foreach (MCC_SHOWCASE_RANKS as $k => [$by]) {
            $sql[] = "SUM({$by} > ? OR ({$by} = ? AND `u`.`userid` < ?)) AS `{$k}_a`, SUM({$by} < ?) AS `{$k}_b`";
            array_push($with, $mine[$k], $mine[$k], $id, $mine[$k]);
        }
        $n = $db->row('SELECT COUNT(*) AS `of`, SUM(`u`.`userid` = ?) AS `listed`, ' . implode(', ', $sql) . ' FROM `users` AS `u` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`user_level` <> 0' . staff_off_boards('u'), array_merge([$id], $with));
        $out['of'] = (int)$n['of'];
        if ((int)$n['listed'] === 1) {                   // the hall of fame leaves some people out, and so does this
            foreach (MCC_SHOWCASE_RANKS as $k => $b) {
                $out['at'][$k] = [(int)$n["{$k}_a"] + 1, (int)$n["{$k}_b"]];
            }
            $up = $db->row('SELECT `u`.`userid`, `u`.`level` FROM `users` AS `u` WHERE `u`.`user_level` <> 0 AND `u`.`level` > ?' . staff_off_boards('u') . ' ORDER BY `u`.`level`, `u`.`userid` LIMIT 1', [(int)$mine['level']]);
            $out['up'] = $up === null ? null : [(int)$up['userid'], (int)$up['level']];
        }
    }
    if ($earned) {
        $keys = array_map('strval', array_keys($earned));
        $out['rare'] = array_map('intval', array_column($db->all('SELECT `ach`, COUNT(*) AS `n` FROM `v3_achievements` WHERE `ach` IN (' . implode(', ', array_fill(0, count($keys), '?')) . ')' . cast_not_sql('`userid`') . ' GROUP BY `ach` ORDER BY `n`, `ach`', $keys), 'n', 'ach'));
    }
    $db->run('INSERT INTO `v4_showcase` (`userid`, `ranks`, `ranked`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `ranks` = VALUES(`ranks`), `ranked` = VALUES(`ranked`)', [$id, json_encode($out), time()]);
    return $out + $now;
}

/** What they can say about themselves, best first: [[place, words, link], ...]. A place counts only near the top of a wall, and only ahead of three quarters of the city. */
function showcase_claims(array $ranks): array
{
    $out = [];
    foreach ($ranks['at'] as $k => [$place, $behind]) {
        if ($place <= 20 && $behind > 0 && $behind * 4 >= ($ranks['of'] - 1) * 3) {
            $out[] = [$place, $place === 1 ? MCC_SHOWCASE_RANKS[$k][1] : ucfirst(MCC_SHOWCASE_RANKS[$k][2]), "halloffame.php?action={$k}"];
        }
    }
    usort($out, fn (array $a, array $b): int => $a[0] <=> $b[0]);
    [$place, $behind] = $ranks['at']['level'] ?? [0, 0];
    $over = $ranks['of'] > 1 ? intdiv($behind * 100, $ranks['of'] - 1) : 0;
    if ($over >= 50 && $place > 20) {
        $out[] = [0, "Higher level than {$over}% of the city", 'halloffame.php?action=level'];
    }
    return array_slice($out, 0, 3);
}

function showcase_claims_html(array $ranks): string
{
    $o = '';
    foreach (showcase_claims($ranks) as [$place, $words, $to]) {
        $o .= "<li class='c" . min($place, 4) . "'><a href='{$to}'>" . ($place > 0 ? "<b>{$place}</b>" : ui_icon('trophy', 20)) . "<span>{$words}</span></a></li>";
    }
    return $o === '' ? '' : "<ul class='sc-claims'>{$o}</ul>";
}

/** The medal somebody goes by, or ''. */
function showcase_title(array $case, array $ranks): string
{
    $t = $case['choice']['title'];
    $t = $t === '' || ($t !== 'none' && !isset($ranks['rare'][$t])) ? (string)array_key_first($ranks['rare']) : $t;
    return $t === 'none' || !isset(MCC_ACHIEVEMENTS[$t]) ? '' : "<p class='sc-title'>" . medal_svg($t, true, 30) . 'Known as <b>' . e(MCC_ACHIEVEMENTS[$t]['name']) . '</b></p>';
}

/** For their own eyes: who is next above them, and what the city would call them after that. */
function showcase_next(array $r, array $ranks): string
{
    global $db;
    $o = '';
    if ($ranks['up'] !== null && $ranks['up'][1] > (int)$r['level']) {
        $more = $ranks['up'][1] - (int)$r['level'];
        $who = $db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$ranks['up'][0]]);
        $o .= $who === null ? '' : "<li>" . art_face_img($ranks['up'][0], 40) . "<span><a href='viewuser.php?u={$ranks['up'][0]}'>" . e((string)$who) . "</a> is the next one above you, by {$more} level" . ($more === 1 ? '' : 's') . '.</span></li>';
    }
    $next = fame_next($ranks['fame']['total']);
    $o .= $next === null ? '' : '<li>' . ui_icon('star', 24) . '<span>' . number_format($next['need']) . " more fame and the city calls you <a href='fame.php'>{$next['name']}</a>.</span></li>";
    return $o === '' ? '' : "<ul class='sc-next'>{$o}</ul>";
}

/** The cards everybody is shown. */
function showcase_open(array $case): array
{
    return array_values(array_filter($case['cards'], fn (array $c): bool => !in_array($c['kind'], $case['choice']['hide'], true)));
}

/** A tower at night with one window lit, as tall as the rooms are high. */
function showcase_tower(int $up, int $seed): string
{
    $r = art_random($seed * 17 + 5);
    $h = (int)round(60 + 150 * min(1, log(max(1, $up / 9)) / log(175 / 9)));
    $o = "<svg class='sc-tower' viewBox='0 0 400 240' preserveAspectRatio='xMidYMax slice' aria-hidden='true'><path d='M0 0h400v240H0z' fill='#141B2B'/><circle cx='318' cy='46' r='19' fill='#E6E0CC'/>";
    for ($x = -6; $x < 400; $x += 38) {
        $t = $r(24, 74);
        $o .= "<path d='M{$x} 240v-{$t}h34v{$t}z' fill='#0C111C'/>";
    }
    $top = 240 - $h;
    $o .= "<path d='M152 240V{$top}h96V240z' fill='#262B38'/><path d='M152 {$top}h22V240h-22z' fill='#1B1F2A'/><path d='M196 {$top}v-16h8v16z' fill='#262B38'/>";
    for ($y = $top + 10, $row = 0; $y < 228; $y += 17, $row++) {
        for ($c = 0; $c < 4; $c++) {
            $lit = $row === 0 || $r(0, 9) < 2;
            $o .= "<path d='M" . (180 + $c * 16) . " {$y}h10v9h-10z' fill='" . ($row === 0 ? '#FFC857' : ($lit ? '#8A6B33' : '#141822')) . "'/>";
        }
    }
    return $o . '</svg>';
}

/** Them, at full length, in front of what they chose. $words is what stands beside them; $band their rank's colours when they are staff. */
function showcase_hero(array $r, array $case, string $words): string
{
    $id = (int)$r['userid'];
    $back = $case['choice']['back'];
    $kind = $back === 'firm' || $back === 'island' ? $back : '';
    $scene = $kind !== '' && !in_array($kind, $case['choice']['hide'], true) ? ($case['backs'][$kind][1] ?? null) : null;
    // the same drawing is on its card further down: ids inside it must not be there twice
    $scene = $scene === null ? null : preg_replace(["/ id='([^']+)'/", '/url\(#([^)]+)\)/', "/href='#([^']+)'/"], [" id='hero-$1'", 'url(#hero-$1)', "href='#hero-$1'"], $scene);
    $icons = '';
    $seen = [];
    foreach (showcase_open($case) as $c) {
        if (!isset($seen[$c['kind']])) {
            $seen[$c['kind']] = true;
            $icons .= "<li><a href='#sc-{$c['kind']}' title='" . "{$c['label']}: {$c['title']}" . "' aria-label='" . "{$c['label']}: {$c['title']}" . "'>" . ui_icon($c['icon'], 20) . '</a></li>';
        }
    }
    return "<section class='sc-hero" . ($scene !== null ? ' own' : '') . "'><div class='sc-back'" . ($scene === null ? ' style="background-image:url(\'' . art_city_url((int)$r['location']) . '\')"' : '') . '>' . ($scene ?? '') . '</div>'
        . "<img class='sc-self' src='" . str_replace('k=face', 'k=figure&amp;bare=1', art_face_url($id)) . "' width='300' height='480' alt='" . e((string)$r['username']) . " at full length' />"
        . "<div class='sc-words'>{$words}" . ($icons !== '' ? "<ul class='sc-icons'>{$icons}</ul>" : '') . '</div></section>';
}

/** The wall of cards. */
function showcase_wall(array $case, bool $mine): string
{
    $cards = showcase_open($case);
    if (!$cards) {
        return $mine ? "<p class='sc-none'>Nothing to show yet. <a href='gangcentral.php'>Join a gang</a>, <a href='business.php'>open a company</a> or <a href='pet.php'>take in a stray</a>, and it goes up here for everybody to see.</p>" : '';
    }
    $o = '';
    $seen = [];
    foreach ($cards as $c) {
        $at = isset($seen[$c['kind']]) ? '' : " id='sc-{$c['kind']}'";
        $seen[$c['kind']] = true;
        $in = "<div class='sc-art'>{$c['art']}</div><div class='sc-say'><small>" . ui_icon($c['icon'], 16) . "{$c['label']}</small><b>{$c['title']}</b><span>{$c['line']}</span></div>";
        $o .= "<li{$at} class='sc-{$c['kind']}" . ($c['tone'] !== '' ? " {$c['tone']}" : '') . "'>" . ($c['to'] !== '' ? "<a href='{$c['to']}'>{$in}</a>" : "<div>{$in}</div>") . '</li>';
    }
    return "<ul class='sc-wall'>{$o}</ul>";
}

/** Null when it is kept, or why not. $title is a medal they hold, '' for their rarest, or 'none'. */
function showcase_save(int $userid, string $back, string $lead, string $title, array $show): ?string
{
    global $db;
    if (!in_array($back, ['', 'firm', 'island'], true) || ($lead !== '' && !isset(MCC_SHOWCASE[$lead])) || ($title !== '' && $title !== 'none' && !isset(achievements_public(achievements_earned($userid))[$title]))) {
        return 'Pick one of the things on the list.';
    }
    $hide = implode(',', array_diff(array_keys(MCC_SHOWCASE), array_filter($show, 'is_string')));
    $db->run('INSERT INTO `v4_showcase` (`userid`, `back`, `lead`, `title`, `hide`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `back` = VALUES(`back`), `lead` = VALUES(`lead`), `title` = VALUES(`title`), `hide` = VALUES(`hide`)', [$userid, $back, $lead, $title, $hide]);
    return null;
}

/** Where a player says how it is hung. A kind they do not have yet is not listed, and stays as it is. */
function showcase_form(int $userid, array $case, array $ranks): string
{
    if (!$case['cards'] && !$ranks['rare']) {
        return '';
    }
    $c = $case['choice'];
    $have = array_values(array_unique(array_column($case['cards'], 'kind')));
    $o = '';
    foreach (array_intersect(array_keys(MCC_SHOWCASE), $have) as $k) {
        $o .= "<label><input type='checkbox' name='show[]' value='{$k}'" . (in_array($k, $c['hide'], true) ? '' : ' checked') . ' /> ' . MCC_SHOWCASE[$k][1] . '</label>';
    }
    foreach (array_diff(array_keys(MCC_SHOWCASE), $have, $c['hide']) as $k) {
        $o .= "<input type='hidden' name='show[]' value='{$k}' />";
    }
    $backs = "<option value=''>The city I am in</option>";
    foreach ($case['backs'] as $k => [$name]) {
        $backs .= "<option value='{$k}'" . ($c['back'] === $k ? ' selected' : '') . ">{$name}</option>";
    }
    $first = "<option value=''>As they come</option>";
    foreach (array_intersect(array_keys(MCC_SHOWCASE), $have) as $k) {
        $first .= "<option value='{$k}'" . ($c['lead'] === $k ? ' selected' : '') . '>' . MCC_SHOWCASE[$k][1] . '</option>';
    }
    $names = "<option value=''>Your rarest medal</option>";
    foreach (array_keys($ranks['rare']) as $k) {
        $names .= "<option value='{$k}'" . ($c['title'] === $k ? ' selected' : '') . '>' . e(MCC_ACHIEVEMENTS[$k]['name']) . '</option>';
    }
    $names .= "<option value='none'" . ($c['title'] === 'none' ? ' selected' : '') . '>Just your name</option>';
    return "<details class='sc-hang'><summary class='btn ghost'>Arrange your profile</summary><form action='viewuser.php?u={$userid}' method='post' data-play>" . request_csrf_html('showcase') . "<input type='hidden' name='showcase' value='1' />
<p><label for='sc-title'>Be known as</label><select name='title' id='sc-title'>{$names}</select></p><p><label for='sc-back'>Stand in front of</label><select name='back' id='sc-back'>{$backs}</select></p><p><label for='sc-lead'>Put first</label><select name='lead' id='sc-lead'>{$first}</select></p>
" . ($o !== '' ? "<fieldset><legend>Show people</legend>{$o}</fieldset>" : '') . "<button type='submit'>Hang it like that</button></form></details>";
}
