<?php
declare(strict_types=1);

/**
 * LMCodes: residents worth the walk: who of them would give this player a real fight, told in the attack page's own words
 * before anybody spends the energy, and what a resident's profile says about how they fight. Everything here only reads.
 */
const MCC_MATCH_DRAW = [200, 60, 60];      // residents of about the right level drawn for a player each day, in this city and in the others, and in this city from further down (resident_match_steps())...
const MCC_MATCH_ASK = [10, 5, 5, 8, 3, 2]; // ...and how many of those are weighed up: in this city as strong as the player, a good deal weaker, and the weakest; in the others; and of those further down as strong, and the weakest
const MCC_MATCH_SHOW = 6;                  // ...the most of them it shows...
const MCC_MATCH_FEW = 3;                   // ...and with fewer real fights than this, foregone ones make up the number
const MCC_MATCH_REAL = [0.5, 2.2];         // a real fight: neither of the two lines at the ends of fight_read()
const MCC_MATCH_GOOD = 1.3;                // from here on the player has the better of it, by the same lines
const MCC_MATCH_KIND = 2;                  // of those are on a newcomer's list, before the rest, if they are to be had
const MCC_MATCH_LATELY = 3;                // fights a profile remembers
const MCC_MATCH_PLAYERS = [3, 7];          // players near your level: so many of them, seen in so many days

/** A few levels under the ones a player is shown, down to the first: where to look for whoever is behind for their level, and has nobody near it they could beat. A handful, so that few rows are read. */
function resident_match_steps(int $from): array
{
    return array_values(array_unique(array_filter([1, 2, intdiv($from, 4), intdiv($from, 2), intdiv($from * 3, 4), $from - 1], fn (int $n): bool => $n > 0 && $n < $from)));
}

/**
 * Residents near this player's level who could be fought now, as they are found: on their feet, in another gang, in a city the player is let into,
 * and nobody whose whereabouts are not told. This city first, then the others; in each, first those whose strength, agility and guard come to about
 * what the player's do, since somebody behind for their level is better served by that than by the nearest level. Too strong counts as further off than too weak.
 * But a weapon and a coat are not in that sum, and residents have both: so some from the bottom of the drawer are weighed up as well, for whoever has nothing on. Within an eighth or so it is
 * whoever is up, and then the day decides: the list is another one tomorrow, and the same one on the next look. With $low the last few are from further down, for resident_matches(). One query, and only the key is read for those who are not drawn.
 */
function resident_match_pool(array $me, bool $low = false): array
{
    global $db;
    [$from, $to] = resident_near_levels((int)$me['level']);
    $now = time();
    $steps = $low ? resident_match_steps($from) : [];
    $drawn = fn (string $where, int $most, string $levels = ''): string => "(SELECT `userid`, CRC32(CONCAT(`userid`, ?)) AS `turn` FROM `users` WHERE `user_level` = 0 AND " . ($levels ?: "`level` BETWEEN {$from} AND {$to}") . " AND {$where} ORDER BY `turn`, `userid` LIMIT {$most})";
    $day = date('/Y-m-d/') . (int)$me['userid'];
    $rows = $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`location`, `u`.`user_level`, `r`.`wins`, `r`.`losses`, `c`.`cityname`, `u`.`location` = ? AS `here`, ' . resident_awake_sql('r') . ' AS `up`,
            LN(GREATEST(1, `s`.`strength` + `s`.`agility` + `s`.`guard`) / GREATEST(1, `m`.`strength` + `m`.`agility` + `m`.`guard`)) AS `over`
        FROM (' . $drawn('`location` = ?', MCC_MATCH_DRAW[0]) . ' UNION ALL ' . $drawn('`location` IN (SELECT `cityid` FROM `cities` WHERE `cityid` <> ? AND `cityminlevel` <= ?)', MCC_MATCH_DRAW[1]) . ($steps ? ' UNION ALL ' . $drawn('`location` = ?', MCC_MATCH_DRAW[2], '`level` IN (' . implode(', ', $steps) . ')') : '') . ') AS `d`
            INNER JOIN `users` AS `u` ON `u`.`userid` = `d`.`userid` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1 INNER JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location`
            INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` INNER JOIN `userstats` AS `m` ON `m`.`userid` = ?
        WHERE `u`.`hospital` = 0 AND `u`.`jail` = 0 AND `u`.`hp` >= 5 AND `u`.`hp` * 2 >= `u`.`maxhp` AND (`u`.`gang` = 0 OR `u`.`gang` <> ?) AND NOT (' . seek_unseen_sql('u', $now) . ' OR ' . seek_away_sql('u', $now) . ')
        ORDER BY `up` DESC, `d`.`turn`, `u`.`userid`', [(int)$me['location'], (int)date('G'), $day, (int)$me['location'], $day, (int)$me['location'], (int)$me['level'], ...($steps ? [$day, (int)$me['location']] : []), (int)$me['userid'], (int)$me['gang']]);
    // sorting keeps the order they came in among equals: who is up, and then the day
    $by = function (array $rows, float $aim, int $most): array {
        $off = fn (array $r): int => (int)floor(max(8 * ((float)$r['over'] - $aim), -4 * ((float)$r['over'] - $aim)));
        usort($rows, fn (array $a, array $b): int => $off($a) <=> $off($b));
        return array_slice(array_column($rows, null, 'userid'), 0, $most, true);
    };
    $low = array_map(fn (array $r): array => $r + ['low' => true], array_filter($rows, fn (array $r): bool => (int)$r['level'] < $from));
    $rows = array_diff_key($rows, $low);
    $here = array_filter($rows, fn (array $r): bool => (int)$r['here'] === 1);
    $near = $by($here, 0, MCC_MATCH_ASK[0]);
    $near += $by(array_diff_key(array_column($here, null, 'userid'), $near), -0.6, MCC_MATCH_ASK[1]);
    $near += $by(array_diff_key(array_column($here, null, 'userid'), $near), -99, MCC_MATCH_ASK[2]);
    $near += $by(array_filter($rows, fn (array $r): bool => (int)$r['here'] === 0), 0, MCC_MATCH_ASK[3]);
    $near += $by($low, 0, MCC_MATCH_ASK[4]);
    return array_values($near + $by(array_diff_key(array_column($low, null, 'userid'), $near), -99, MCC_MATCH_ASK[5]));
}

/**
 * Which of these to show, in the order they came. $even: how each would go, by number; 1 is an even fight, more is the player's. When there are too few real fights, the least foregone
 * of the others make it up to MCC_MATCH_FEW, sooner one that is won than one that is lost, those in $far last: nobody should take a train to a beating. $kind: so many that the player should win come first, whatever else there is.
 */
function resident_match_pick(array $even, array $far = [], int $kind = 0): array
{
    [$real, $rest, $good] = [[], [], []];
    foreach ($even as $id => $r) {
        $off = log(max(0.000001, $r));
        $r >= MCC_MATCH_REAL[0] && $r < MCC_MATCH_REAL[1] ? $real[] = $id : $rest[$id] = ($off < 0 ? -2 * $off + ($kind > 0 ? 100 : 0) : $off) + (in_array($id, $far, true) ? 1000 : 0);
    }
    asort($rest);
    if ($kind > 0) {
        $wins = fn (int $id): bool => $even[$id] >= MCC_MATCH_GOOD && !in_array($id, $far, true);
        $good = array_slice([...array_filter($real, $wins), ...array_filter(array_keys($rest), $wins)], 0, $kind);
        $real = [...$good, ...array_diff($real, $good)];
    }
    return array_slice([...$real, ...array_slice(array_diff(array_keys($rest), $good), 0, max(0, MCC_MATCH_FEW - count($real)))], 0, MCC_MATCH_SHOW);
}

/**
 * These rows, by number, with 'kit' (fight_fighters()), 'read' (fight_read()) and 'even' (how it would go). 'even' goes by the player at full health, so that a list stays
 * put while they mend; what is said goes by how they are now. Nobody's skills or the weather are counted, on either side: that would be a dozen
 * queries more, and the attack page has them. Four queries. $bare is set to whether the player has nothing in their hands.
 */
function match_weigh(array $me, array $rows, ?bool &$bare = null): array
{
    $rows = array_column($rows, null, 'userid');
    if (!$rows) {
        return [];
    }
    $ids = [(int)$me['userid'], ...array_map('intval', array_keys($rows))];
    $who = fight_fighters($ids, false, $ids);
    $mine = $who[(int)$me['userid']];
    $bare = isset($mine['kit']['weapons']['fists']);
    $out = [];
    foreach (array_intersect_key($rows, $who) as $id => $r) {
        $kit = $who[$id]['kit'];
        $out[$id] = $r + ['kit' => $kit, 'read' => fight_read($mine['kit'], $kit, max(1, (int)$mine['hp']), max(1, (int)$who[$id]['hp'])),
            'even' => $mine['kit']['max'] / fight_worth($kit, $mine['kit']) / (max(1, (int)$who[$id]['hp']) / fight_worth($mine['kit'], $kit))];
    }
    return $out;
}

/** Whether this one is in the player's city, and a fight to be taken as both of them are now. */
function resident_match_fair(array $r): bool
{
    return (int)$r['here'] === 1 && $r['read'][1] !== 'bad';
}

/** Up to MCC_MATCH_SHOW of the residents among them, as match_weigh() returned them. */
function resident_match_best(array $me, array $weighed): array
{
    $far = array_keys(array_filter($weighed, fn (array $r): bool => (int)$r['here'] === 0));
    return array_map(fn (int $id): array => $weighed[$id], resident_match_pick(array_column($weighed, 'even', 'userid'), $far, (int)$me['level'] < MCC_RESIDENT_NEW ? MCC_MATCH_KIND : 0));
}

/** What to do first, for a player who has nobody in this city they should fight as they are: a sentence, as HTML. */
function resident_match_first(array $me): string
{
    [$from] = resident_near_levels((int)$me['level']);
    $down = $from > 1 ? ' Or look <a href="' . e(seek_url(['from' => 1, 'to' => $from - 1, 'state' => 'free', 'folk' => 'residents'])) . '">further down</a>.' : '';
    return match (true) {
        (int)$me['hp'] * 2 < (int)$me['maxhp'] => 'You are hurt, and nobody here is a fight to take like that. Give it time, or <a href="inventory.php">use what you have in the bag</a>.',
        (int)$me['equip_primary'] === 0 && (int)$me['equip_secondary'] === 0 => 'Nobody here is a fight to take with your bare hands. <a href="inventory.php">Put a weapon on</a> first; <a href="shops.php">the shops</a> have them.',
        default => 'Nobody near your level is a fight to take yet. <a href="gym.php">Train a little</a> first, or start with <a href="battletent.php">the tent</a>, where they come in every size.' . $down,
    };
}

/** Somebody to fight, for any page. Those from further down come into it only when nobody near their level in this city is to be beaten: the nearest to an even fight, before the rest. Five queries. */
function resident_matches(array $me): array
{
    $all = match_weigh($me, resident_match_pool($me, true));
    $low = array_filter($all, fn (array $r): bool => isset($r['low']));
    $best = resident_match_best($me, array_diff_key($all, $low));
    if (!array_filter($best, 'resident_match_fair')) {
        $low = array_filter($low, 'resident_match_fair');
        usort($low, fn (array $a, array $b): int => abs(log(max(0.000001, $a['even']))) <=> abs(log(max(0.000001, $b['even']))));
        $best = array_slice([...array_slice($low, 0, MCC_MATCH_KIND), ...$best], 0, MCC_MATCH_SHOW);
    }
    return $best;
}

/**
 * Players of about this level who have been in lately, for the same list: those who could be started on first, then the nearest. Nobody who has blocked this player or been blocked.
 * 'no' is why they are left alone for now, as words, or null; 'here' and the city are only told of whoever the search would tell it of. One query, and one more for whoever may be at war with them.
 */
function match_players(array $me): array
{
    global $db;
    $now = time();
    [$id, $level] = [(int)$me['userid'], (int)$me['level']];
    $near = max(3, intdiv($level, 3));
    $two = fn (string $t): string => "`{$t}`.`a` = LEAST(`u`.`userid`, {$id}) AND `{$t}`.`b` = GREATEST(`u`.`userid`, {$id}) AND `{$t}`.`until` > {$now}";
    $rows = $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`laston`, `u`.`user_level`, `u`.`signedup`, `u`.`money`, `u`.`gang`, `u`.`hospital`, `u`.`jail`, `u`.`fedjail`, `u`.`hp`, `u`.`location`, `c`.`cityname`, ' . fair_sql('u', 'f', $id, $now) . ',
            ' . seek_unseen_sql('u', $now) . ' OR ' . seek_away_sql('u', $now) . " AS `unknown`, EXISTS (SELECT 1 FROM `v4_peace` AS `p` WHERE {$two('p')} AND `p`.`state` = 'on') OR EXISTS (SELECT 1 FROM `v4_dirt_truces` AS `t` WHERE {$two('t')}) AS `truce`
        FROM `users` AS `u` LEFT JOIN `v4_fair` AS `f` ON `f`.`userid` = `u`.`userid` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location`
        WHERE `u`.`user_level` <> 0 AND `u`.`laston` > ? AND `u`.`userid` <> ? AND `u`.`level` BETWEEN ? AND ?
            AND NOT EXISTS (SELECT 1 FROM `blacklist` AS `b` WHERE (`b`.`bl_ADDER` = ? AND `b`.`bl_ADDED` = `u`.`userid`) OR (`b`.`bl_ADDER` = `u`.`userid` AND `b`.`bl_ADDED` = ?))
        ORDER BY ABS(CAST(`u`.`level` AS SIGNED) - {$level}), `u`.`laston` DESC, `u`.`userid` LIMIT 12", [$now - MCC_MATCH_PLAYERS[1] * 86400, $id, max(1, $level - $near), $level + $near, $id, $id]);
    foreach ($rows as &$r) {
        $known = (int)$r['unknown'] === 0;
        $r['here'] = $known && (int)$r['location'] === (int)$me['location'];
        $fair = fair_check($me, (int)$r['userid'], $now, $r);
        $r['no'] = match (true) {
            ($fair['kind'] ?? '') === 'new' => 'New in town. Nobody can start on them',
            $fair !== null => 'Left alone for now',
            (int)$r['hospital'] > 0 => 'In hospital',
            (int)$r['jail'] > 0 || (int)$r['fedjail'] > 0 => 'In jail',
            (int)$me['gang'] > 0 && (int)$r['gang'] === (int)$me['gang'] => 'In your gang',
            !$known => 'Not to be found',
            !$r['here'] => 'In ' . text_show($r['cityname'] ?? 'another city'),
            (int)$r['truce'] === 1 => 'There is peace between you',
            (int)$r['hp'] < 5 => 'Out cold',
            default => null,
        };
    }
    unset($r);
    usort($rows, fn (array $a, array $b): int => ($a['no'] !== null) <=> ($b['no'] !== null));
    return array_slice($rows, 0, MCC_MATCH_PLAYERS[0]);
}

/** "Revolver, Knife, Leather Coat", as HTML, from a fighter's kit. '' for bare hands and no coat. */
function resident_match_kit(array $kit): string
{
    $has = [];
    foreach ($kit['weapons'] as $slot => $w) {
        if ($w[0] > 0) {
            $has[] = fight_weapon($kit, $slot);
        }
    }
    if ($kit['armour_id'] > 0) {
        $has[] = ($kit['coat']['name'] ?? '') !== '' ? text_show($kit['coat']['name']) : e((string)(fight_items([$kit['armour_id']])[$kit['armour_id']]['itmname'] ?? 'Armour'));
    }
    return implode(', ', $has);
}

/** Somebody to fight, for whoever has nobody in mind: the players near this level, if there are any about, and then the residents. */
function resident_match_list(array $me): string
{
    $folk = match_players($me);
    $all = match_weigh($me, [...$folk, ...resident_match_pool($me)], $bare);
    $rows = resident_match_best($me, array_filter($all, fn (array $r): bool => (int)$r['user_level'] === 0));
    people_prime([...array_column($folk, 'userid'), ...array_column($rows, 'userid')]);
    $out = "<div id='near'>";
    if (!$bare && $rows && !array_filter($rows, fn (array $r): bool => $r['read'][1] !== 'bad')) {
        $out .= "<p class='tg-bare'>" . resident_match_first($me) . '</p>';
    }
    if ($bare) {
        $out .= "<p class='tg-bare'><b>There is nothing in your hands.</b> <a href='inventory.php'>Put a weapon on</a>, or <a href='shops.php'>buy one</a>, and all of this reads better.</p>";
    }
    if ($folk) {
        $out .= "<section class='tg-folk'><h4>Players near your level</h4><ul class='people'>";
        $new = fair_new_until($me, 0, time()) > 0;               // whoever is covered themselves loses that by starting on a player: here it is only a face to know
        foreach ($folk as $r) {
            $id = (int)$r['userid'];
            $hit = $r['no'] === null && !$new && isset($all[$id]);
            $out .= people_row($r, ($hit ? "<b class='t-{$all[$id]['read'][1]}'>{$all[$id]['read'][0]}.</b> " : '') . "Level {$r['level']}. " . ($r['no'] !== null ? "{$r['no']}." : seek_last((int)$r['laston']) . '.'),
                $hit ? "<a class='btn ghost' href='attack.php?ID={$id}'>Attack</a>" : "<a class='btn ghost' href='mailbox.php?action=compose&amp;ID={$id}'>Say hello</a>");
        }
        $out .= '</ul></section>';
    }
    $more = "<a href='" . e(resident_near_url((int)$me['level'])) . "'>Residents near your level, in every city</a>";
    if (!$rows) {
        return $out . "<p class='quiet'>No resident near your level is on their feet just now. {$more}. <a href='battletent.php'>The tent</a> always has somebody.</p></div>";
    }
    $out .= "<section class='tg-near'><h4>Residents worth the walk</h4><p class='quiet'>Played by the computer, and they hit back.</p><ul class='people'>";
    foreach ($rows as $r) {
        $has = resident_match_kit($r['kit']);
        $fought = (int)$r['wins'] + (int)$r['losses'] > 0 ? number_format((int)$r['wins']) . ' won, ' . number_format((int)$r['losses']) . ' lost' : 'No fights yet';
        $out .= people_row($r, "<b class='t-{$r['read'][1]}'>{$r['read'][0]}.</b> Level {$r['level']}. {$fought}. " . ($has === '' ? 'Bare hands' : $has) . '.',
            (int)$r['here'] === 1 ? "<a class='btn ghost' href='attack.php?ID={$r['userid']}'>Attack</a>" : "<small>In</small> <a href='monorail.php'>" . text_show($r['cityname']) . '</a>');
    }
    return $out . "</ul><p class='quiet'>The first " . (['none', 'one', 'two', 'three'][MCC_RESIDENT_LESSONS] ?? MCC_RESIDENT_LESSONS) . " you beat in a day teach you in full, and the rest hardly anything. {$more}.</p></section></div>";
}

/* ---- on a profile ---- */

/** SQL: the names of what somebody has on, the main weapon first, from their row of `users`. A part of the panel's own query, because a profile has none to spare. */
function resident_match_kit_sql(array $u): string
{
    $on = implode(', ', array_map('intval', [$u['equip_primary'], $u['equip_secondary'], $u['equip_armor']]));
    return "(SELECT GROUP_CONCAT(`mi`.`itmname` ORDER BY FIELD(`mi`.`itmid`, {$on}) SEPARATOR ', ') FROM `items` AS `mi` WHERE `mi`.`itmid` > 0 AND `mi`.`itmid` IN ({$on}))";
}

/** What they carry (from the SQL above) and how their last fights went, as two facts for the panel. One query. Another player is only ever "somebody": who fights whom is theirs to tell. */
function resident_match_facts(int $id, string $carries, int $viewer): string
{
    global $db;
    $side = fn (string $mine, string $theirs): string => "(SELECT `log_id`, `result`, `time`, '{$mine}' AS `was`, `{$theirs}` AS `other` FROM `attacklogs` WHERE `{$mine}` = ? ORDER BY `log_id` DESC LIMIT " . MCC_MATCH_LATELY . ')';
    $lately = '';
    foreach ($db->all("SELECT `a`.*, `u`.`username`, `u`.`user_level` FROM ({$side('attacker', 'attacked')} UNION ALL {$side('attacked', 'attacker')}) AS `a` LEFT JOIN `users` AS `u` ON `u`.`userid` = `a`.`other` ORDER BY `a`.`log_id` DESC LIMIT " . MCC_MATCH_LATELY, [$id, $id]) as $f) {
        $name = match (true) {
            (int)$f['other'] === $viewer => 'you',
            $f['username'] !== null && (int)$f['user_level'] === 0 && resident_named((string)$f['username']) => "<a href='viewuser.php?u={$f['other']}'>" . e(resident_plain((string)$f['username'])) . '</a>',
            default => 'somebody',
        };
        $lately .= '<li>' . match ($f['was'] . $f['result']) {
            'attackerwon' => "Beat {$name}",
            'attackerlost' => "Went for {$name}, and got nowhere",
            'attackedwon' => 'Beaten by ' . $name,
            default => "Saw off {$name}",
        } . '<small>' . e(ucfirst(talk_ago((int)$f['time']))) . '</small></li>';
    }
    return '<div><dt>Carries</dt><dd>' . ($carries !== '' ? e($carries) : 'Nothing but their hands') . '</dd></div>' . ($lately === '' ? '' : "<div class='rp-wide'><dt>Lately</dt><dd><ul class='rp-lately'>{$lately}</ul></dd></div>");
}
