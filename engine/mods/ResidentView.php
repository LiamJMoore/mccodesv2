<?php
declare(strict_types=1);

/**
 * LMCodes: what is shown of residents: the panel on their profile, the lodging house on residents.php, and a line for
 * other pages (resident_strip).
 */

/** The words for how they feel about you. */
function resident_feels(int $standing): string
{
    return match (true) {
        $standing <= -6 => 'Would cross the street to hurt you',
        $standing <= -3 => 'Holds a grudge',
        $standing < 0 => 'Has their doubts about you',
        $standing === 0 => 'Has no opinion of you',
        $standing < 4 => 'Nods when you pass',
        $standing < 8 => 'Speaks well of you',
        default => 'Would lie to a judge for you',
    };
}

/** Text from words.php, filled in and made safe. */
function resident_say(string $line, string $name, string $rival, string $city): string
{
    return e(strtr($line, ['{name}' => explode(' ', $name)[0], '{rival}' => $rival !== '' ? $rival : 'the one upstairs', '{city}' => $city]));
}

/** What they say to this player today: it depends on what has been between them, on their temper, and on the day. */
function resident_line(array $r, array $bond, string $name, string $rival, string $city): string
{
    $says = resident_words()['says'];
    $s = (int)$bond['standing'];
    $of = match (true) {
        $bond['note'] === 'gotback' => 'won',
        $s <= -2 => 'sore',
        $s >= 3 => 'friend',
        $bond['note'] === 'sold' || $bond['note'] === 'bought' => 'trade',
        default => '',
    };
    $lines = $of !== '' ? $says[$of] : [...$says['new'], ...$says[$r['temper']] ?? [], ...$says[$r['temper']] ?? []];
    return harrow_says($r, (int)$bond['userid'], resident_say($lines[hexdec(substr(hash('sha256', date('Y-m-d') . $r['userid'] . '/' . $bond['userid']), 0, 6)) % count($lines)], $name, $rival, $city));       // and now and then something about somebody else (HarrowTales.php)
}

function resident_hours(int $starts): string
{
    $h = fn (int $n): string => ($n % 12 ?: 12) . ($n < 12 ? ' am' : ' pm');
    return $h($starts) . ' to ' . $h(($starts + MCC_RESIDENT_AWAKE) % 24);
}

/** Where they are, in words, from the turn they last took. Give it `did_at` too, so that nothing old is told as if it were now. */
function resident_doing(array $r): string
{
    if ((int)($r['hospital'] ?? 0) > 0) {
        return 'In hospital for another ' . fair_left(60 * (int)$r['hospital']);
    }
    if ((int)($r['jail'] ?? 0) > 0) {
        return 'In jail for another ' . fair_left(60 * (int)$r['jail']);
    }
    $w = resident_words();
    if (!resident_awake((int)$r['starts'])) {
        return $w['doing']['rest'];
    }
    if (isset($r['did_at']) && $r['doing'] !== '' && (int)$r['did_at'] < time() - MCC_RESIDENT_FRESH) {      // up by the clock, but it is a while since anybody looked
        return 'Up and about';
    }
    $more = $GLOBALS['mcc_resident_does'][$r['doing']]['words'] ?? '';
    if ($more !== '' && !isset($w['doing'][$r['doing']])) {
        return $more;
    }
    return $r['doing'] === 'work' ? $w['trades'][$r['trade']][1] ?? 'At work' : ($r['doing'] === 'rest' ? 'Up, and looking for their other shoe' : $w['doing'][$r['doing']] ?? $w['doing']['']);
}

/** The panel on a resident's profile. $u is the profile's row. Seven queries. '' when they are not a resident. */
function resident_panel(array $u, array $me): string
{
    global $db;
    $id = (int)$u['userid'];
    $r = $db->row('SELECT `r`.*, `v`.`username` AS `rname`, IF(`vr`.`state` = 1, `v`.`username`, NULL) AS `rival_name`, `v`.`level` AS `rival_level`, `b`.`standing` AS `b_standing`, `b`.`note` AS `b_note`, `b`.`beaten` AS `b_beaten`, `b`.`revenge` AS `b_revenge`, `b`.`hit` AS `b_hit`, `b`.`at` AS `b_at`, IF(`t`.`a` = `r`.`userid`, `t`.`won_a`, `t`.`won_b`) AS `feud_won`, IF(`t`.`a` = `r`.`userid`, `t`.`won_b`, `t`.`won_a`) AS `feud_lost`, (SELECT COUNT(*) FROM `v4_motor_cars` AS `c` WHERE `c`.`userid` = `r`.`userid`) AS `cars`, ' . resident_match_kit_sql($u) . ' AS `carries`,
        `wf`.`id` AS `w_firm`, `wf`.`name` AS `w_name`, `wf`.`kind` AS `w_kind`, `ws`.`post` AS `w_post`, COALESCE(`ws`.`wage`, `wh`.`wage`) AS `w_wage`, ' . among_view_sql((int)$me['userid']) . ', ' . MCC_PEW_COLUMNS . ' FROM `v4_residents` AS `r` ' . MCC_PEW_JOIN . '
        LEFT JOIN `v4_firm_staff` AS `ws` ON `ws`.`userid` = `r`.`userid` LEFT JOIN `v4_resident_hands` AS `wh` ON `wh`.`userid` = `r`.`userid` LEFT JOIN `v4_firms` AS `wf` ON `wf`.`id` = COALESCE(`ws`.`firm`, `wh`.`firm`)
        LEFT JOIN `users` AS `v` ON `v`.`userid` = `r`.`rival` LEFT JOIN `v4_residents` AS `vr` ON `vr`.`userid` = `r`.`rival` LEFT JOIN `v4_resident_bonds` AS `b` ON `b`.`resident` = `r`.`userid` AND `b`.`userid` = ?
        LEFT JOIN `v4_resident_ties` AS `t` ON `t`.`a` = LEAST(`r`.`userid`, `r`.`rival`) AND `t`.`b` = GREATEST(`r`.`userid`, `r`.`rival`) AND `t`.`kind` = \'feud\' WHERE `r`.`userid` = ?', [(int)$me['userid'], $id]);
    if ($r === null) {
        return '';
    }
    $w = resident_words();
    $r += ['hospital' => $u['hospital'], 'jail' => $u['jail'], 'location' => $u['location']];
    $bond = ['resident' => $id, 'userid' => (int)$me['userid']];           // resident_bond_of(), without a query of its own: this page has none to spare
    foreach (['standing', 'note', 'beaten', 'revenge', 'hit', 'at'] as $k) {
        $bond[$k] = $r["b_{$k}"] ?? ($k === 'note' ? '' : 0);
    }
    [$name, $rival] = [resident_plain((string)$u['username']), resident_plain((string)$r['rname'])];
    $want = $w['ambitions'][$r['ambition']];
    $temper = $w['tempers'][$r['temper']];
    $far = min(100, (int)round((int)$r['got'] * 100 / max(1, (int)$r['goal'])));
    $out = "<section class='rp'><p class='rp-what'>A resident: a character played by the computer, not a person. They never write or chat.</p>";
    if ((int)$r['state'] === 2) {
        return $out . '<p>They hung up their coat on ' . date('j F Y', (int)$r['due']) . ' and will not be back.</p></section>' . life_panel($id, (int)$r['came']);
    }
    if ((int)$r['state'] !== 1) {
        return $out . '<p>They have left the city, for now. Residents make way as players arrive.</p></section>' . life_panel($id, (int)$r['came']);
    }
    $out .= "<blockquote class='rp-says'>" . among_say($r, $me, resident_line($r, $bond, $name, $rival, text_from_html((string)($u['cityname'] ?? 'this city')))) . "</blockquote><dl class='rp-facts'><div><dt>Trade</dt><dd>" . e($w['trades'][$r['trade']][0]) . '</dd></div><div><dt>Now</dt><dd>' . e(resident_doing($r))
        . '</dd></div><div><dt>Temper</dt><dd>' . e($temper[0]) . '<small>' . e($temper[1]) . '</small></dd></div><div><dt>About from</dt><dd>' . resident_hours((int)$r['starts']) . "<small>City time. It is " . date('g:i a') . '.</small></dd></div>' . resident_works_html($r) . faith_believes_html($r)
        . ($rival !== '' ? '<div><dt>' . ($r['feud_won'] !== null ? 'Feud with' : 'Cannot stand') . "</dt><dd><a href='viewuser.php?u={$r['rival']}'>" . e($rival) . '</a>' . ($r['feud_won'] !== null ? "<small>{$r['feud_won']} won, {$r['feud_lost']} lost</small>" : '') . '</dd></div>' : '')
        . '<div><dt>Fights</dt><dd>' . number_format((int)$r['wins']) . ' won, ' . number_format((int)$r['losses']) . " lost</dd></div>" . resident_match_facts($id, (string)$r['carries'], (int)$me['userid']) . power_panel($id) . "<div class='rp-wide'><dt>Ambition</dt><dd>" . e(ucfirst($want[0])) . "<span class='bar' style='--v:{$far}%'><i></i></span><small>" . number_format((int)$r['got']) . ' of ' . number_format((int)$r['goal']) . ' ' . e($want[1]) . '</small></dd></div>'
        . "<div class='rp-wide'><dt>You</dt><dd>" . e(resident_feels((int)$bond['standing'])) . '<small>' . e($w['notes'][$bond['note']] ?? 'You have not had dealings.') . ((int)$bond['beaten'] > 1 ? ' You have put them down ' . number_format((int)$bond['beaten']) . ' times.' : '')
        . ((int)$bond['revenge'] > 0 && resident_covered($me) === '' ? ' Keep an eye on the door.' : '') . '</small></dd></div></dl>';
    $out .= king_panel($id, $me) . among_panel($r, $me);
    $offer = resident_offer($r + ['standing' => $bond['standing']], $u, $me);
    if ($offer !== null) {
        $out .= "<div class='rp-job'><h4>They have a job for somebody</h4><p>" . resident_offer_text($offer) . '</p>' . play_form('residents.php', 'residents', '<button>Take it, for ' . money_formatter($offer['pay']) . '</button>', ['do' => 'take', 'who' => $id, 'job' => $offer['is']])
            . '<small>One job a day, whoever it is for. You have ' . MCC_RESIDENT_JOB_HOURS . ' hours.</small></div>';
    }
    if ((int)$r['cars'] > 0) {
        $out .= "<p class='quiet'>Has a car, and will race it for up to " . money_formatter(resident_race_most((int)$me['level'])) . ", once a day. <a href='motors.php?v=race'>Challenge them</a> by their full name: " . e((string)$u['username']) . '.</p>';
    }
    return $out . '</section>' . life_panel($id, (int)$r['came']);        // their family, and what has become of them (engine/mods/ResidentHousesView.php)
}

/** What they say about the job they have, made safe. */
function resident_offer_text(array $offer): string
{
    return e(str_replace('{what}', $offer['what'], $offer['said']));
}

/** The job this player has on, as a card with its buttons. */
function resident_job_card(array $j, string $token): string
{
    $what = match ($j['kind']) {
        'fetch' => 'Bring ' . number_format((int)$j['qty']) . ' &times; ' . e((string)$j['itmname']) . '. You have ' . number_format(min((int)$j['has'], (int)$j['qty'])) . '.',
        'carry' => 'Go to ' . text_show($j['cityname']) . '. Be there when you say it is done.',
        'make' => 'Make ' . e((string)$j['itmname']) . " at the <a href='craft.php'>workbench</a>, and bring it here. You have " . number_format(min((int)$j['has'], (int)$j['qty'])) . '.',
        'race' => "Run one of the day's courses at the <a href='motors.php?v=race'>lock-ups</a>. Any of them, and any place.",
        'house' => "Do a house on <a href='prowl.php'>your street</a>. Come away with something, and not with a policeman.",
        default => "Win a fight with <a href='viewuser.php?u={$j['ref']}'>" . e(resident_plain((string)$j['target'])) . '</a>.',
    };
    $left = max(0, (int)$j['ends'] - time());
    return "<section class='rs-job'><h4>The job you have on</h4><p><b>{$what}</b></p><p class='quiet'>For <a href='viewuser.php?u={$j['resident']}'>" . e((string)$j['username']) . '</a>. Pays ' . money_formatter((int)$j['pay']) . '. ' . intdiv($left, 3600) . ' hours ' . intdiv($left % 3600, 60) . " minutes left.</p><div class='rs-do'>"
        . play_form('residents.php', 'residents', '<button>It is done</button>', ['do' => 'done'], '', $token) . play_form('residents.php', 'residents', "<button class='ghost'>Let it go</button>", ['do' => 'drop'], '', $token) . '</div></section>';
}

/** One lodging house: a lit window for everybody who is up. $people: rows with userid, username, starts, doing, trade, hospital, jail. */
function resident_house(array $people, string $name): string
{
    $out = "<div class='rs-house'><p class='rs-sign'>Rooms, " . text_show($name) . "</p><ul>";
    foreach ($people as $p) {
        $up = resident_awake((int)$p['starts']) && (int)$p['hospital'] === 0 && (int)$p['jail'] === 0;
        $plain = resident_plain((string)$p['username']);
        $out .= '<li' . ($up ? " class='up'" : '') . "><a href='viewuser.php?u={$p['userid']}' title='" . e($plain . ', ' . resident_words()['trades'][$p['trade']][0] . '. ' . resident_doing($p)) . "'>" . art_face_img((int)$p['userid'], 48) . '<span>' . e($plain) . '</span></a></li>';
    }
    return $out . '</ul></div>';
}

/** One line for another page about what residents are doing there: 'market', 'auction', 'stocks', 'train', 'street', 'race'. '' when there is nobody.
 * Where people deal with each other it names the players who have been about instead, and one resident only when none has. */
function resident_strip(string $what, int $city = 0): string
{
    global $db;
    $deal = in_array($what, ['market', 'auction', 'stocks'], true);
    if ($deal && ($folk = players_lately((int)($GLOBALS['userid'] ?? 0), 3, 86400)) !== []) {
        $names = array_map(fn (array $r): string => "<a href='viewuser.php?u={$r['userid']}'>" . e((string)$r['username']) . '</a>', $folk);
        $last = array_pop($names);
        return "<p class='quiet rs-strip'>" . ($names ? implode(', ', $names) . ' and ' : '') . $last . (count($folk) === 1 ? ' has' : ' have') . ' been about today.</p>';
    }
    // from whoever was here last backwards, until there are three: not through everybody who was
    $rows = $db->all('SELECT STRAIGHT_JOIN `u`.`userid`, `u`.`username` FROM `v4_residents` AS `r` FORCE INDEX (`busy`) INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `r`.`doing` = ? AND `r`.`did_at` > ?' . ($city > 0 ? ' AND `u`.`location` = ? AND NOT ' . seek_unseen_sql('u', time()) : '') . ' ORDER BY `r`.`did_at` DESC LIMIT ' . ($deal ? 1 : 3), [$what, time() - MCC_RESIDENT_LATELY, ...($city > 0 ? [$city] : [])]);
    if (!$rows) {
        return '';
    }
    $names = array_map(fn (array $r): string => "<a href='viewuser.php?u={$r['userid']}'>" . e((string)$r['username']) . '</a>', $rows);
    $last = array_pop($names);
    return "<p class='quiet rs-strip'>" . ($names ? implode(', ', $names) . ' and ' : '') . $last . (count($rows) === 1 ? ' was' : ' were') . ' in here lately.</p>';
}

/** What each kind of line in their book is called on the staff pages. */
const MCC_RESIDENT_BOOK = ['wages' => 'Wages made for them', 'living' => 'Spent on living', 'gift' => 'Out of envelopes from nobody', 'rent' => 'Rent paid to players', 'toll' => 'Paid at a gate, or for a way round one', 'stock' => 'Paid to shops and finders for stock', 'bought' => 'Bought from players at the market', 'bids' => 'Bid on players\' lots', 'jobs' => 'Paid to players for jobs', 'trouble' => 'Paid to players who helped them', 'helped' => 'Had from players, for their trouble', 'posts' => 'Wages to players in residents\' companies', 'firms' => 'Drawn from their companies', 'races' => 'Lost to players in races', 'mugged' => 'Taken from players', 'bounties' => 'Paid to players for prices on heads',
    'shares' => 'Made or lost on shares', 'listed' => 'Things put on the market', 'brought' => 'Things brought for players\' buying orders', 'asked' => 'Things they asked for on buying orders', 'lots' => 'Lots put up', 'between' => 'Deals among themselves', 'fights' => 'Fights among themselves', 'attacks' => 'Attacks on players', 'crimes' => 'Made from crimes', 'jailed' => 'Put in a cell', 'sprung' => 'Got out by a friend', 'prices' => 'Fees for prices on each other', 'opened' => 'Companies opened', 'closed' => 'Companies closed', 'gear' => 'Spent on weapons and coats', 'medicine' => 'Spent on medicine', 'hired' => 'Players taken on at a company of theirs', 'taken' => 'Residents taken on, at a post or as hands', 'letgo' => 'Hands let go, or gone unpaid', 'stall' => 'Stalls stocked', 'sides' => 'Paid to players for a side in a robbery', 'contracts' => 'Paid to their companies by the Hall', 'fines' => 'Taken from their gangs by the police', 'savings' => 'Put by for a company', 'dues' => 'Dues to their gangs', 'deposit' => 'Deposits to stand for Don', 'arrived' => 'Arrived', 'left' => 'Left', 'weddings' => 'Weddings', 'partings' => 'Partings', 'houses' => 'Houses founded', 'hands' => 'Whole days worked by hands on a payroll (the first is counted at their second midnight)', 'relief' => 'Paid by the relief, or given to it', 'strike' => 'Days on strike', 'moved' => 'Moved to another city for work'];

/** For the staff page: what they have done to the economy in the last $days days, by kind: kind => [n, money]. */
function resident_figures(int $days): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `kind`, SUM(`n`) AS `n`, SUM(`money`) AS `money` FROM `v4_resident_book` WHERE `day` > ? GROUP BY `kind`', [date('Y-m-d', time() - $days * 86400)]) as $r) {
        $out[$r['kind']] = [(int)$r['n'], (int)$r['money']];
    }
    return $out;
}
