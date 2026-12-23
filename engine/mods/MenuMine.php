<?php
declare(strict_types=1);
/**
 * The part of the menu that follows the player: "Going on" (what is under way, or waiting for them), "Yours" (what they
 * have, by its own name) and "Start something" (what they do not have yet). mainmenu.php prints it.
 *
 * All of it is one query, menu_facts(): one row, found by primary keys and indexes that start with the player's number. The
 * row carries today's reward as well, which the menu used to ask for by itself, so the menu costs no more than it did.
 * If the query fails, the fault goes to the health page and the menu shows the plain list of places.
 *
 * The menu is the player's own, but it must not say more than the game has told them. So it does not show that somebody
 * has taken a contract on them, holds a picture of them, or is writing home about their gang. A demand is shown, because
 * the envelope is on their mat, and so is a hearing, because everybody in the gang has been told of it.
 *
 * To add something of a new mod's: a column or a join in menu_facts(), and a line in menu_going() or menu_yours().
 */

/** What the menu needs to know about a player, or null. */
function menu_facts(int $me, ?int $now = null): ?array
{
    global $db;
    $now ??= time();
    $train = rail_slot($now);
    $offered = $now - MCC_PACT_OFFER_DAYS * 86400;
    $asked = $now - MCC_SPY_ASK_DAYS * 86400;
    $free = MCC_TRACK_MENU_STATES;
    // every value put into the text is a whole number; single rows that need sorting out first are small tables of their own
    return $db->row("SELECT `u`.`gang`, `u`.`level`, `g`.`gangID`, `g`.`gangNAME`, `g`.`gangPRESIDENT`, `g`.`gangVICEPRES`, `ge`.`emblem`, `gr`.`can`, `gr`.`id` AS `rank`, `gr`.`money` AS `rank_money`, `gr`.`crystals` AS `rank_crystals`,
        `day`.`last_claim`, `day`.`streak`, `day`.`best`, `day`.`claims`, `day`.`spares`,
        `f`.`name` AS `firm`, `f`.`state` AS `firm_state`, `wf`.`id` AS `work`, `wf`.`name` AS `work_name`,
        `cl`.`name` AS `club`, `isle`.`name` AS `island`, `lo`.`name` AS `rooms`, `pet`.`name` AS `pet`, `pet`.`last_fed`, `fam`.`name` AS `family`, `st`.`name` AS `stall`, `boat`.`name` AS `boat`, `car`.`vehicle`, `hu`.`licence`,
        `crew`.`n` AS `crew`, `crew`.`back` AS `crew_back`, `crew`.`asks` AS `crew_asks`, `ho`.`n` AS `horses`, `ho`.`name` AS `horse`, `ho`.`off` AS `race`,
        `rp`.`free_at` AS `rail_free`, `nw`.`state` AS `night`, `nw`.`ready_at` AS `night_ready`, `nw`.`until` AS `night_until`, `sp`.`report` AS `score_report`, `sc`.`state` AS `score`, `dr`.`state` AS `drafting`,
        `fm`.`hand`, `fm`.`proofed`, `fm`.`run_n`, `fm`.`run_due`, `fm`.`notes`, `port`.`state` AS `port`, `lc`.`trial_at`,
        `spy`.`state` AS `spy`, `spy`.`asked` AS `spy_asked`, `spy`.`report_at` AS `spy_report`, `he`.`ends` AS `hearing`, `he`.`accused`, `he`.`answer`, `vo`.`guilty` AS `voted`,
        `own`.`starts` AS `own_starts`, `own`.`ends` AS `own_ends`, `ev`.`host`, `ev`.`starts`, `ev`.`ends`, `hs`.`username` AS `host_name`,
        `cg`.`host` AS `game_host`, `cg`.`starts` AS `game_starts`, `cg`.`state` AS `game_state`, `cg`.`said` AS `game_said`, `cg`.`username` AS `game_name`,
        (SELECT COUNT(*) FROM `v4_motor_cars` WHERE `userid` = {$me}) AS `motors`,
        (SELECT COUNT(*) FROM `v4_blocks` WHERE `userid` = {$me}) AS `blocks`,
        (SELECT COUNT(*) FROM `v4_guard_men` WHERE `userid` = {$me} AND `gone` = 0) AS `guards`,
        (SELECT COUNT(*) FROM `v4_deeds` WHERE `owner` = {$me}) AS `deeds`,
        `go`.`state` AS `op`, `go`.`at` AS `op_at`, (SELECT 1 FROM `v4_op_votes` WHERE `op` = `go`.`id` AND `beat` = `go`.`beat` AND `userid` = {$me}) AS `op_voted`,
        `debt`.`due` AS `debt_due`,
        (SELECT COUNT(*) FROM `v3_stock_holdings` WHERE `userid` = {$me} AND `shares` > 0) AS `shares`,
        (SELECT COALESCE(SUM(`due`), 0) FROM `v3_stock_holdings` WHERE `userid` = {$me}) AS `dividend`,
        (SELECT COUNT(*) FROM `v4_coin_held` WHERE `userid` = {$me} AND `qty` + `cold` + `way` > 0) AS `coins`,
        (SELECT COUNT(*) FROM `v4_corner_fighters` WHERE `userid` = {$me} AND `state` = 'own') AS `fighters`,
        (SELECT MIN(`until`) FROM `v4_hunts` WHERE `userid` = {$me} AND `state` = 'on' AND `until` > {$now}) AS `hunt`,
        (SELECT MIN(`train`) FROM `v4_rail_crew` WHERE `userid` = {$me} AND `train` >= {$train}) AS `train`,
        (SELECT COUNT(*) FROM `v4_dirt` WHERE `holder` = {$me} AND `state` = 'held' AND `stale` > {$now}) AS `pictures`,
        (SELECT COUNT(*) FROM `v4_dirt` WHERE `holder` = {$me} AND `state` = 'out') AS `sent`,
        (SELECT MIN(`due`) FROM `v4_dirt_asks` WHERE `target` = {$me} AND `state` IN ('open', 'doing')) AS `demand`,
        (SELECT COUNT(*) FROM `v4_pacts` WHERE `b` = `u`.`gang` AND `u`.`gang` > 0 AND `state` = 'offer' AND `offered` > {$offered}) AS `offers`,
        (SELECT MIN(`due`) FROM `v4_pact_calls` WHERE `called` = `u`.`gang` AND `u`.`gang` > 0 AND `state` = 'open' AND `due` > {$now}) AS `called`,
        EXISTS (SELECT 1 FROM `v4_rolls` WHERE `gang` = `u`.`gang` AND `u`.`gang` > 0 AND `until` > {$now}) AS `roll`
        FROM `users` AS `u`
        LEFT JOIN `v3_daily` AS `day` ON `day`.`userid` = `u`.`userid`
        LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang`
        LEFT JOIN `v4_gang` AS `ge` ON `ge`.`gang` = `u`.`gang`
        LEFT JOIN `v4_gang_posts` AS `gp` ON `gp`.`userid` = `u`.`userid` AND `gp`.`gang` = `u`.`gang`
        LEFT JOIN `v4_gang_ranks` AS `gr` ON `gr`.`id` = `gp`.`rank` AND `gr`.`gang` = `gp`.`gang`
        LEFT JOIN `v4_firms` AS `f` ON `f`.`id` = COALESCE((SELECT `id` FROM `v4_firms` WHERE `owner` = {$me} ORDER BY `class` LIMIT 1), (SELECT `id` FROM `v4_firms` WHERE `manager` = {$me} AND `state` <> 'closed' ORDER BY `class`, `id` LIMIT 1))
        LEFT JOIN `v4_firm_staff` AS `w` ON `w`.`userid` = `u`.`userid`
        LEFT JOIN `v4_firms` AS `wf` ON `wf`.`id` = `w`.`firm`
        LEFT JOIN `v4_clubs` AS `cl` ON `cl`.`userid` = `u`.`userid`
        LEFT JOIN `v4_islands` AS `isle` ON `isle`.`userid` = `u`.`userid`
        LEFT JOIN `v4_lofts` AS `lo` ON `lo`.`userid` = `u`.`userid`
        LEFT JOIN `v3_pets` AS `pet` ON `pet`.`userid` = `u`.`userid`
        LEFT JOIN `v4_families` AS `fam` ON `fam`.`userid` = `u`.`userid`
        LEFT JOIN `v3_stalls` AS `st` ON `st`.`userid` = `u`.`userid`
        LEFT JOIN `v4_port_boats` AS `boat` ON `boat`.`userid` = `u`.`userid`
        LEFT JOIN `v3_vehicles` AS `car` ON `car`.`userid` = `u`.`userid`
        LEFT JOIN `v4_hunters` AS `hu` ON `hu`.`userid` = `u`.`userid`
        LEFT JOIN `v4_op_crew` AS `oc` ON `oc`.`userid` = `u`.`userid` AND `oc`.`live` = 1
        LEFT JOIN `v4_gang_ops` AS `go` ON `go`.`id` = `oc`.`op` AND `go`.`live` = 1
        LEFT JOIN `v4_gang_debts` AS `debt` ON `debt`.`userid` = `u`.`userid` AND `debt`.`live` = 1 AND `debt`.`state` = 'owed'
        LEFT JOIN `v4_rail_players` AS `rp` ON `rp`.`userid` = `u`.`userid`
        LEFT JOIN `v4_score_players` AS `sp` ON `sp`.`userid` = `u`.`userid`
        LEFT JOIN `v4_scores` AS `sc` ON `sc`.`id` = `sp`.`score`
        LEFT JOIN `v4_draft_runs` AS `dr` ON `dr`.`userid` = `u`.`userid` AND `dr`.`state` = 'on'
        LEFT JOIN `v4_funny` AS `fm` ON `fm`.`userid` = `u`.`userid`
        LEFT JOIN `v4_port_jobs` AS `port` ON `port`.`userid` = `u`.`userid` AND `port`.`state` = 'on'
        LEFT JOIN `v4_law` AS `law` ON `law`.`userid` = `u`.`userid`
        LEFT JOIN `v4_law_cases` AS `lc` ON `lc`.`id` = `law`.`case_id`
        LEFT JOIN `v4_spies` AS `spy` ON `spy`.`userid` = `u`.`userid` AND `spy`.`live` = 1 AND `spy`.`role` = 'spy' AND (`spy`.`state` <> 'asked' OR `spy`.`asked` > {$asked})
        LEFT JOIN `v4_spy_hearings` AS `he` ON `he`.`gang` = `u`.`gang` AND `he`.`live` = 1 AND `he`.`ends` > {$now}
        LEFT JOIN `v4_spy_votes` AS `vo` ON `vo`.`hearing` = `he`.`id` AND `vo`.`userid` = `u`.`userid`
        LEFT JOIN (SELECT COUNT(*) AS `n`, SUM(`errand` <> '' AND `ends` <= {$now}) AS `back`, SUM(`ask` <> '' AND `answer` = 0 AND `ask_at` <= {$now} AND `ends` > {$now}) AS `asks` FROM `v4_outfit` WHERE `userid` = {$me}) AS `crew` ON 1 = 1
        LEFT JOIN (SELECT COUNT(*) AS `n`, MIN(`h`.`name`) AS `name`, MIN(`r`.`off`) AS `off` FROM `v4_track_horses` AS `h` LEFT JOIN `v4_track_races` AS `r` ON `r`.`id` = `h`.`entered` AND `r`.`state` IN ('card', 'open')
            WHERE `h`.`owner` = {$me} AND `h`.`state` IN ({$free})) AS `ho` ON 1 = 1
        LEFT JOIN (SELECT `state`, `ready_at`, `until` FROM `v4_nw_jobs` WHERE `killer` = {$me} AND `state` IN ('work', 'bout', 'choose') ORDER BY `until` LIMIT 1) AS `nw` ON 1 = 1
        LEFT JOIN (SELECT `starts`, `ends` FROM `v4_loft_parties` WHERE `host` = {$me} AND `told` = 0 AND `ends` > {$now} ORDER BY `starts` LIMIT 1) AS `own` ON 1 = 1
        LEFT JOIN (SELECT `p`.`host`, `p`.`starts`, `p`.`ends` FROM `v4_loft_parties` AS `p` WHERE `p`.`ends` > {$now} AND `p`.`told` = 0 AND `p`.`host` <> {$me}
            AND (EXISTS (SELECT 1 FROM `v4_loft_keys` WHERE `home` = `p`.`host` AND `guest` = {$me})
                OR (`p`.`list` <> 'shut' AND EXISTS (SELECT 1 FROM `friendslist` WHERE `fl_ADDER` = {$me} AND `fl_ADDED` = `p`.`host`) AND EXISTS (SELECT 1 FROM `friendslist` WHERE `fl_ADDER` = `p`.`host` AND `fl_ADDED` = {$me})))
            AND NOT EXISTS (SELECT 1 FROM `blacklist` WHERE `bl_ADDER` = {$me} AND `bl_ADDED` = `p`.`host`) AND NOT EXISTS (SELECT 1 FROM `blacklist` WHERE `bl_ADDER` = `p`.`host` AND `bl_ADDED` = {$me})
            ORDER BY `p`.`starts` LIMIT 1) AS `ev` ON 1 = 1
        LEFT JOIN `users` AS `hs` ON `hs`.`userid` = `ev`.`host`
        LEFT JOIN (SELECT `c`.`host`, `c`.`starts`, `c`.`state`, COALESCE(`cq`.`state`, 'asked') AS `said`, `ch`.`username` FROM `v4_table_calls` AS `c` INNER JOIN `users` AS `ch` ON `ch`.`userid` = `c`.`host` LEFT JOIN `v4_table_guests` AS `cq` ON `cq`.`game` = `c`.`id` AND `cq`.`userid` = {$me}
            WHERE `c`.`state` IN ('open', 'door') AND `c`.`starts` > {$now} AND (`cq`.`state` IN ('asked', 'yes') OR (`cq`.`state` IS NULL AND `c`.`gang` > 0 AND `c`.`gang` = (SELECT `gang` FROM `users` WHERE `userid` = {$me})))
            AND (`cq`.`state` = 'yes' OR NOT EXISTS (SELECT 1 FROM `blacklist` WHERE (`bl_ADDER` = {$me} AND `bl_ADDED` = `c`.`host`) OR (`bl_ADDER` = `c`.`host` AND `bl_ADDED` = {$me})))
            ORDER BY COALESCE(`cq`.`state`, '') = 'yes' DESC, `c`.`starts` LIMIT 1) AS `cg` ON 1 = 1
        WHERE `u`.`userid` = {$me}");
}

/** A horse of the player's that is alive and theirs, whatever it is doing. */
const MCC_TRACK_MENU_STATES = "'in', 'stud', 'foal', 'mare'";

/** How long until a moment, short enough for a badge: 12m, 5h, 3d. */
function menu_left(int $at, int $now): string
{
    $s = max(60, $at - $now);
    return $s < 5400 ? intdiv($s, 60) . 'm' : ($s < 172800 ? (int)round($s / 3600) . 'h' : intdiv($s, 86400) . 'd');
}

/** The gang's own emblem, small, or the usual mark for one that has not drawn one. */
function menu_crest(?string $emblem): string
{
    $p = emblem_read((string)$emblem);
    if ($p === null) {
        return 'users';
    }
    $charge = MCC_EMBLEM_CHARGES[$p[3]][1];
    $mark = MCC_EMBLEM_MARKS[$p[2]][1];
    return "<svg class='ic crest' viewBox='0 0 64 72' width='18' height='20' aria-hidden='true'><path d='" . MCC_EMBLEM_SHAPES[$p[0]][1] . "' fill='" . MCC_EMBLEM_FIELDS[$p[1]][1] . "' stroke='{$mark}' stroke-width='4'/>" . ($charge === '' ? '' : "<path d='{$charge}' fill='{$mark}' fill-rule='evenodd'/>") . '</svg>';
}

/** What is under way or waiting, what wants something now before what only takes time: [[href, icon, label, badge, hot, what the place is called], ...]. Text is HTML. $law: heat_facts()['law']. */
function menu_going(array $m, array $law, int $me, int $now): array
{
    $out = [];
    $left = fn (mixed $at): string => menu_left((int)$at, $now);
    $trial = (int)$m['trial_at'];
    if (in_array($law['state'], ['open', 'called', 'trial', 'guilty', 'run', 'door'], true)) {
        [$word, $hot] = match ($law['state']) {
            'open' => [$trial > $now ? $left($trial) : 'today', $trial < $now + 86400],
            'run' => ['running', false],
            'guilty' => ['sentence', true],
            default => ['now', true],
        };
        $out[] = ['court.php', 'hall', 'Court Date', $word, $hot, 'The Courts'];
    }
    if ($m['op'] !== null) {
        $vote = $m['op'] === 'night' && $m['op_voted'] === null;
        $out[] = ['yourgang.php?action=crimes', 'users', 'Gang Operation', $m['op'] === 'night' ? ($vote ? 'vote' : 'tonight') : ($m['op'] === 'crew' ? 'crew' : $left($m['op_at'])), $vote, 'Your gang is on a job'];
    }
    if ($m['debt_due'] !== null && (int)$m['debt_due'] < $now + 86400) {
        $out[] = ['yourgang.php?action=loans', 'bank', 'Gang Loan', (int)$m['debt_due'] < $now ? 'late' : $left($m['debt_due']), true, 'What you owe the vault'];
    }
    if ($m['demand'] !== null) {
        $out[] = ['dirt.php', 'eye', 'An Envelope', $left($m['demand']), true, 'The Darkroom'];
    } elseif ((int)$m['pictures'] > 0 || (int)$m['sent'] > 0) {
        $out[] = ['dirt.php', 'eye', 'The Darkroom', (int)$m['pictures'] > 0 ? (int)$m['pictures'] : 'sent', false];
    }
    // the train they are on, or one that is loading now, for somebody who has worked the line before and may again
    $n = (int)$m['train'] ?: ($m['rail_free'] !== null && (int)$m['rail_free'] <= $now && (int)$m['level'] >= MCC_RAIL_LEVEL ? rail_slot($now) : 0);
    $leaves = MCC_RAIL_EPOCH + $n * MCC_RAIL_SLOT + MCC_RAIL_LOADING;
    if ($n > 0 && ($now < $leaves - MCC_RAIL_SHUT || ((int)$m['train'] > 0 && $now < $leaves + MCC_RAIL_RUN))) {
        $out[] = ['train.php', 'ticket', (int)$m['train'] > 0 ? 'Your Train' : 'Train Boarding', $now < $leaves ? $left($leaves) : 'moving', (int)$m['train'] > 0 && $now > $leaves - MCC_RAIL_LOADING, 'The Night Mail'];
    }
    if ($m['score'] !== null && in_array($m['score'], ['plan', 'night', 'away', 'count'], true)) {
        $out[] = ['score.php', 'vault', 'Big Score', ['plan' => 'plan', 'night' => 'tonight', 'away' => 'get away', 'count' => 'cut'][$m['score']], $m['score'] !== 'plan', 'Big Scores'];
    } elseif ((int)$m['score_report'] > 0) {
        $out[] = ['score.php', 'vault', 'Big Score', 'done', true, 'Big Scores'];
    }
    if ($m['drafting'] !== null) {
        $out[] = ['vaults.php', 'map', 'Drafting', 'inside', false, 'The Drafting Room'];
    }
    if ($m['night'] !== null) {
        $ready = $m['night'] !== 'work' || (int)$m['night_ready'] <= $now;
        $out[] = ['nightwork.php', 'moon', 'Night Work', $left($m[$ready ? 'night_until' : 'night_ready']), $ready && ($m['night'] !== 'work' || (int)$m['night_until'] < $now + 10800)];
    }
    if ($m['port'] !== null) {
        $out[] = ['port.php', 'anchor', 'A Job at the Port', 'on', true, 'The Port'];
    }
    if ($m['hunt'] !== null) {
        $out[] = ['hunter.php', 'crosshair', 'Your Contract', $left($m['hunt']), (int)$m['hunt'] < $now + 10800, 'The Agency'];
    }
    if ($m['race'] !== null) {
        $out[] = ['track.php', 'trophy', 'Your Race', (int)$m['race'] > $now ? $left($m['race']) : 'now', (int)$m['race'] < $now + 1800, 'The Races'];
    }
    if ((int)$m['run_n'] > 0) {
        $wet = (int)$m['run_due'] > $now;
        $out[] = ['funny.php', 'news', 'Funny Money', $wet ? $left($m['run_due']) : 'dry', !$wet];
    } elseif ((int)$m['notes'] > 0 || (string)$m['hand'] !== '') {
        $out[] = ['funny.php', 'news', 'Funny Money', (int)$m['notes'] > 0 ? number_format((int)$m['notes']) : 'plate', false];
    }
    if ($m['spy'] !== null) {
        $due = $m['spy'] === 'in' && (int)$m['spy_report'] <= $now;
        $out[] = ['spy.php', 'eye', 'A Quiet Job', $m['spy'] === 'asked' ? 'asked' : ($due ? 'report' : ''), $m['spy'] === 'asked' || $due, 'Ambler, Stationer'];
    }
    if ($m['hearing'] !== null && ((int)$m['accused'] === $me || $m['voted'] === null)) {
        $mine = (int)$m['accused'] === $me;
        $out[] = ['spy.php#hearing', 'hall', $mine ? 'Your Hearing' : 'A Hearing', $mine ? ((string)$m['answer'] === '' ? 'answer' : $left($m['hearing'])) : 'vote', !$mine || (string)$m['answer'] === '', 'Your Gang'];
    }
    if ($m['gangID'] !== null) {
        $post = $m['rank'] === null ? null : ['id' => $m['rank'], 'can' => $m['can'], 'money' => $m['rank_money'], 'crystals' => $m['rank_crystals']];
        $may = gang_powers($m, $me, $post);
        if ($m['called'] !== null && gang_can($may, 'war')) {
            $out[] = ['pacts.php', 'swords', 'A Call to Arms', $left($m['called']), true, 'The Treaty Table'];
        } elseif ((int)$m['offers'] > 0 && $may['role'] === 'president') {
            $out[] = ['pacts.php#offers', 'news', 'A Treaty', (int)$m['offers'], true, 'The Treaty Table'];
        }
    }
    if ($m['own_ends'] !== null) {
        $out[] = ['loft.php', 'cards', 'Your Evening', (int)$m['own_starts'] > $now ? $left($m['own_starts']) : 'now', (int)$m['own_starts'] <= $now, 'Your Rooms'];
    }
    if ($m['host_name'] !== null) {
        $out[] = ['loft.php?u=' . (int)$m['host'], 'cards', e($m['host_name']) . '&rsquo;s Evening', (int)$m['starts'] > $now ? $left($m['starts']) : 'now', (int)$m['starts'] <= $now, 'An Evening'];
    }
    if ($m['game_name'] !== null) {
        $sit = $m['game_state'] === 'door' && $m['game_said'] === 'yes';
        $out[] = ['cardroom.php?t=call', 'cards', (int)$m['game_host'] === $me ? 'Your Card Game' : e($m['game_name']) . '&rsquo;s Card Game', $m['game_said'] === 'yes' ? ($sit ? 'sit down' : $left($m['game_starts'])) : 'asked', $sit || $m['game_said'] !== 'yes', 'The Card Rooms'];
    }
    usort($out, fn (array $a, array $b): int => $b[4] <=> $a[4]);
    return menu_open_only($out);
}

/**
 * What stands between a player and something they could start, for the badge beside it: "level 5", or else the least it costs when that is
 * more than they carry, or '' when nothing does. The figures are those the pages themselves go by. What has no fixed price has no badge.
 */
function menu_wants(string $page, int $level, int $money): string
{
    [$from, $price] = match ($page) {
        'business.php' => [min(array_column(MCC_FIRMS, 'level')), min(array_column(MCC_FIRMS, 'price'))],
        'club.php' => [MCC_CLUB_LEVEL, MCC_CLUB_TIERS[1]['price']],
        'outfit.php' => [MCC_OUTFIT_LEVEL, 0],
        'island.php' => [MCC_ISLAND_LEVEL, MCC_ISLAND_PRICE],
        'bodyguards.php' => [MCC_MINDER_LEVEL, MCC_MINDER_WAGES[1]],
        'vehicles.php' => [0, min(array_column(MCC_VEHICLES, 'price'))],
        'pet.php' => [0, MCC_PET_PRICE],
        'family.php' => [MCC_FAMILY_FOUND_LEVEL, MCC_FAMILY_FOUND_PRICE],
        'hunter.php' => [MCC_HUNT_LEVEL, 0],                                   // the licence is for later, once they know you; the first job costs nothing
        'stall.php' => [0, MCC_STALL_FEE],
        'port.php' => [0, min(array_column(MCC_PORT_BOATS, 1))],
        default => [0, 0],
    };
    return $level < $from ? "level {$from}" : ($money < $price ? '$' . dash_short($price) : '');
}

/** What they have, by its own name, and what they could start: [yours, start], in the same form. $money: what they carry. */
function menu_yours(array $m, int $now, int $money = PHP_INT_MAX): array
{
    $named = fn (mixed $name, string $or): string => trim((string)$name) === '' ? $or : e($name);
    $all = [
        // [they have one, how it is shown, how to begin]
        [$m['gangID'] !== null, ['yourgang.php', menu_crest($m['emblem']), $m['gangID'] === null ? '' : gang_show($m['gangNAME']), '', false, 'Your Gang'], ['gangcentral.php', 'users', 'Find a Gang']],
        [$m['firm'] !== null, ['business.php', 'briefcase', $named($m['firm'], 'Your Company'), $m['firm_state'] === 'open' ? '' : 'shut', false, 'Your Company'], ['business.php', 'briefcase', 'Open a Company', '', false, 'Your Company']],
        [$m['work'] !== null, ['firms.php?see=' . (int)$m['work'], 'users', $named($m['work_name'], 'Where You Work'), 'work', false, 'Where You Work'], ['firms.php', 'users', 'Work for a Company', '', false, 'Companies']],
        [$m['club'] !== null, ['club.php', 'star', $named($m['club'], 'Your Club'), '', false, 'Your Club'], ['club.php', 'star', 'Open a Club', '', false, 'Your Club']],
        [(int)$m['crew'] > 0, ['outfit.php', 'users', 'Your Outfit', (int)$m['crew_asks'] > 0 ? 'asks' : ((int)$m['crew_back'] > 0 ? 'back' : (int)$m['crew']), (int)$m['crew_back'] + (int)$m['crew_asks'] > 0], ['outfit.php', 'users', 'Hire an Outfit', '', false, 'Your Outfit']],
        [(int)$m['blocks'] > 0, ['turf.php', 'flag', 'Your Blocks', (int)$m['blocks'], false, 'Territory'], null],
        [(int)$m['shares'] > 0 || (int)$m['dividend'] > 0, ['stocks.php?v=own', 'chart', 'Your Shares', (int)$m['dividend'] > 0 ? 'dividend' : (int)$m['shares'], (int)$m['dividend'] > 0, 'Stock Market'], ['stocks.php', 'chart', 'Buy Some Shares', '', false, 'Stock Market']],
        [(int)$m['coins'] > 0, ['crypto.php', 'chart', 'Your Coins', (int)$m['coins'], false, 'Crypto'], ['crypto.php', 'chart', 'Buy Some Coins', '', false, 'Crypto']],
        [$m['island'] !== null, ['island.php', 'anchor', $named($m['island'], 'Private Island'), '', false, 'Private Island'], ['island.php', 'anchor', 'Buy an Island', '', false, 'Private Island']],
        [true, ['house.php', 'home', 'Your House', (int)$m['deeds'] > 0 ? 1 + (int)$m['deeds'] : ''], null],
        [(int)$m['guards'] > 0, ['bodyguards.php', 'shield', 'Your Bodyguards', (int)$m['guards'], false, 'Bodyguards'], ['bodyguards.php', 'shield', 'Hire a Bodyguard', '', false, 'Bodyguards']],
        [$m['rooms'] !== null, ['loft.php', 'key', $named($m['rooms'], 'Your Rooms'), '', false, 'Your Rooms'], ['loft.php', 'key', 'Take Some Rooms', '', false, 'Your Rooms']],
        [isset(MCC_VEHICLES[(string)$m['vehicle']]), ['vehicles.php', vehicle_flies((string)$m['vehicle']) ? 'plane' : 'car', 'Your ' . (MCC_VEHICLES[(string)$m['vehicle']]['name'] ?? ''), '', false, 'Garage and Hangar'], ['vehicles.php', 'plane', 'Buy a Car or Plane', '', false, 'Garage and Hangar']],
        [(int)$m['motors'] > 0, ['motors.php', 'car', 'The Lock-up', (int)$m['motors']], ['motors.php', 'car', 'Fill a Lock-up', '', false, 'The Lock-up']],
        [$m['pet'] !== null, ['pet.php', 'paw', $named($m['pet'], 'Your Pet'), max(0, $now - (int)$m['last_fed']) * MCC_PET_HUNGER_PER_HOUR / 3600 > 70 ? 'hungry' : '', false, 'Your Pet'], ['pet.php', 'paw', 'Get a Pet', '', false, 'Your Pet']],
        [$m['family'] !== null, ['family.php', 'tree', 'The ' . e($m['family']) . ' family', '', false, 'Your Family'], ['family.php', 'tree', 'Start a Family', '', false, 'Your Family']],
        [(int)$m['horses'] > 0, ['track.php', 'trophy', (int)$m['horses'] === 1 ? $named($m['horse'], 'Your Horse') : 'Your Horses', (int)$m['horses'] === 1 ? '' : (int)$m['horses'], false, 'The Races'], ['track.php', 'trophy', 'Own a Horse', '', false, 'The Races']],
        [(int)$m['fighters'] > 0, ['corner.php', 'fist', 'Your Fighters', (int)$m['fighters'], false, 'The Corner'], ['corner.php', 'fist', 'Run Fighters', '', false, 'The Corner']],
        [(int)$m['licence'] > $now, ['hunter.php', 'crosshair', 'Hunter&rsquo;s Licence', menu_left((int)$m['licence'], $now), false, 'The Agency'], ['hunter.php', 'crosshair', 'Hunt for Bounties', '', false, 'The Agency']],
        [$m['stall'] !== null, ['stall.php?mine', 'crate', $named($m['stall'], 'Your Stall'), '', false, 'Your Stall'], ['stall.php', 'crate', 'Take a Stall', '', false, 'Market Stalls']],
        [$m['boat'] !== null, ['port.php', 'anchor', $m['boat'] === null ? '' : 'The ' . e($m['boat']), '', false, 'The Port'], ['port.php', 'anchor', 'Buy a Boat', '', false, 'The Port']],
    ];
    $yours = $start = [];
    foreach ($all as [$has, $it, $begin]) {
        if ($has) {
            $yours[] = $it;
        } elseif ($begin !== null) {
            $begin[3] = menu_wants($begin[0], (int)$m['level'], $money);
            $start[] = $begin + [4 => false];
        }
    }
    return [menu_open_only($yours), menu_open_only($start)];
}

/** Without the places staff have shut, and any whose page is not in this copy of the game. */
function menu_open_only(array $links): array
{
    return array_values(array_filter($links, function (array $l): bool {
        $page = (string)strtok($l[0], '?#');
        return is_file(dirname(__DIR__, 2) . '/' . $page) && city_shut_page($page) === '';
    }));
}

/** The three parts of the menu as ui_link() strings, ['going', 'yours', 'start', 'pages' => pages they lead to], or null if it could not be worked out. */
function menu_mine(int $me): ?array
{
    global $ir;
    $money = (int)($ir['money'] ?? 0);
    return backstage(function () use ($me, $money): ?array {
        $m = once('menu_facts', fn (): ?array => menu_facts($me));
        if ($m === null) {
            return null;
        }
        $now = time();
        if ((int)$m['roll'] === 0) {
            $GLOBALS['mcc_rolls'][(int)$m['gang']] ??= [null];             // no roll is on: gang_roll() need not ask again
        }
        $going = menu_going($m, heat_facts($me)['law'], $me, $now);
        [$yours, $start] = menu_yours($m, $now, $money);
        $busy = array_column($going, 0);
        $yours = array_filter($yours, fn (array $l): bool => !in_array($l[0], $busy, true));        // once each: what is going on there says more
        $start = array_filter($start, fn (array $l): bool => !in_array($l[0], $busy, true));
        $link = fn (array $l): string => ui_link(...$l);
        $page = fn (array $l): string => (string)strtok($l[0], '?#');
        return ['going' => array_map($link, $going), 'yours' => array_map($link, $yours), 'start' => array_map($link, $start), 'pages' => array_map($page, [...$going, ...$yours]), 'begin' => array_map($page, $start)];
    });
}
